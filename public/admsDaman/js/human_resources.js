// Somente os campos do RH; não altera scripts compartilhados.
document.addEventListener('DOMContentLoaded', () => {
    const cpf = document.getElementById('rh_cpf');
    cpf?.addEventListener('input', () => {
        const value = cpf.value.replace(/\D/g, '').slice(0, 11);
        cpf.value = value.replace(/^(\d{3})(\d)/, '$1.$2').replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3').replace(/(\d{3})\.(\d{3})\.(\d{3})(\d)/, '$1.$2.$3-$4');
    });
    const cep = document.getElementById('rh_zip_code');
    cep?.addEventListener('input', () => { cep.value = cep.value.replace(/\D/g, '').slice(0, 8).replace(/^(\d{5})(\d)/, '$1-$2'); });
});
