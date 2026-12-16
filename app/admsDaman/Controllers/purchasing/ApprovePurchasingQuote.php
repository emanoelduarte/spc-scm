<?php

namespace App\admsDaman\Controllers\purchasing;

use App\admsDaman\Controllers\Services\OrderPurchaseStatusService;
use App\admsDaman\Controllers\Services\PurchaseOrderSignatureService;
use App\admsDaman\Helpers\CSRFHelper;
use App\admsDaman\Helpers\GenerateLog;
use App\admsDaman\Helpers\SeasonalAnimation;
use App\admsDaman\Models\Repository\LoginRepository;
use App\admsDaman\Models\Repository\OrderCommentsRepository;
use App\admsDaman\Models\Repository\PurchasingQuoteRepository;
use App\admsDaman\Models\Repository\PurchasingRepository;
use App\admsDaman\Models\Services\LoginThrottleService;

/**
 * Aprovar a cotação: vira compra (OC) e o PDF é assinado digitalmente
 * com o certificado da empresa.
 *
 * Quem aprova confirma com a PRÓPRIA senha de acesso ao sistema (não a do
 * certificado): é o que comprova que é mesmo essa pessoa aprovando, e não
 * alguém usando o computador dela aberto. Tentativas erradas entram no
 * mesmo controle do login (LoginThrottleService, ação 'sign_purchasing').
 */
class ApprovePurchasingQuote
{
    /** @var array $data Dados recebidos/enviados */
    private array $data = [];

    private int $idPurchasingQuote;

    public function index(int|string $idPurchasingQuote): void
    {
        $this->idPurchasingQuote = (int) $idPurchasingQuote;
        $this->data['form'] = filter_input_array(INPUT_POST, FILTER_UNSAFE_RAW) ?? [];

        $backToQuote = "Location: {$_ENV['URL_ADM']}view-purchasing-quote/{$this->idPurchasingQuote}";

        if (!isset($this->data['form']['csrf_token']) || !CSRFHelper::validateCSRFToken('form_aprovation_quote', $this->data['form']['csrf_token'])) {
            GenerateLog::generateLog("error", "Aprovação de compra com CSRF inválido", ['quote_id' => $this->idPurchasingQuote]);
            $_SESSION['error'] = "Não foi possível aprovar: a página expirou. Abra a cotação de novo e tente outra vez.";
            header($backToQuote);
            return;
        }

        // Só cotação PENDENTE pode ser aprovada (evita OC duplicada por clique duplo ou "voltar")
        $quote = (new PurchasingQuoteRepository())->getPurchasingQuote($this->idPurchasingQuote);

        if (!$quote) {
            $_SESSION['error'] = "Cotação não encontrada!";
            header("Location: {$_ENV['URL_ADM']}list-purchasing-quotes");
            return;
        }

        if (($quote['status'] ?? '') !== 'pending') {
            $_SESSION['error'] = "Esta cotação já foi " . (($quote['status'] ?? '') === 'approved' ? 'aprovada' : 'rejeitada') . ".";
            header($backToQuote);
            return;
        }

        // Confirmação com a senha de quem está aprovando
        $passwordError = $this->confirmPassword((string) ($this->data['form']['approval_password'] ?? ''));

        if ($passwordError !== null) {
            $_SESSION['error'] = $passwordError;
            header($backToQuote);
            return;
        }

        $this->addPurchasing($quote);
    }

    /**
     * Conferir a senha do usuário logado.
     *
     * @return string|null Mensagem de erro, ou null se a senha está certa
     */
    private function confirmPassword(string $password): ?string
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $throttleKey = 'user:' . $userId;

        $throttle = new LoginThrottleService('sign_purchasing');
        $status = $throttle->check($throttleKey, $ip);

        if ($status['blocked']) {
            return "Muitas tentativas com senha errada. Tente de novo em {$status['minutes']} minuto(s).";
        }

        if ($password === '') {
            return "Informe a sua senha para aprovar e assinar a compra.";
        }

        $hash = (new LoginRepository())->getPasswordHashById($userId);

        if ($hash === null || !password_verify($password, $hash)) {

            $throttle->registerFailure($throttleKey, $ip);

            GenerateLog::generateLog("warning", "Senha errada ao aprovar compra", [
                'user_id' => $userId,
                'quote_id' => $this->idPurchasingQuote,
                'ip' => $ip,
            ]);

            return "Senha incorreta. A compra não foi aprovada.";
        }

        $throttle->clear($throttleKey);

        return null;
    }

    private function addPurchasing(array $quote): void
    {
        $userId = (int) $_SESSION['user_id'];
        $userName = (string) ($_SESSION['user_name'] ?? '');

        // Dados da cotação + itens
        $this->data['form'] = array_merge($this->data['form'], $quote);
        $this->data['form']['items'] = (new PurchasingQuoteRepository())->getItemsQuote($this->idPurchasingQuote);

        // Quem aprovou: sempre o usuário logado (antes vinha de um campo oculto do formulário)
        $this->data['form']['approveUser'] = $userId;

        unset($this->data['form']['approval_password']);

        (new PurchasingQuoteRepository())->updateStatusPurchasingQuote($this->data['form']);

        $result = (new PurchasingRepository())->generatePurchasing($this->data['form']);

        if (!$result) {
            $_SESSION['error'] = "Compra não cadastrada!";
            header("Location: {$_ENV['URL_ADM']}view-purchasing-quote/{$this->idPurchasingQuote}");
            return;
        }

        // Status do pedido conforme os itens já comprados: todos -> COMPRADO; parte -> COMPRA PARCIAL
        (new OrderPurchaseStatusService())->recalculate((int) $this->data['form']['adms_daman_order_id'], true);

        // Comentário no pedido com a data da compra
        (new OrderCommentsRepository())->createAutomaticOrderPurchased($this->data['form']);

        // Assinar o PDF da OC (falha aqui não desfaz a aprovação: avisa e segue)
        $signature = (new PurchaseOrderSignatureService())->signAndStore((int) $result, $userId, $userName);

        if ($signature['success']) {
            $_SESSION['success'] = "Compra autorizada e PDF assinado digitalmente!";
        } else {
            $_SESSION['success'] = "Compra autorizada com sucesso!";
            $_SESSION['warning'] = "O PDF da OC não foi assinado: " . $signature['message'];
        }

        // No período de Natal, a próxima página solta confete
        SeasonalAnimation::celebrateApproval();

        header("Location: {$_ENV['URL_ADM']}view-purchasing/{$result}");
    }
}
