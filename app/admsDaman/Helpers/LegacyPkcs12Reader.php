<?php

declare(strict_types=1);

namespace App\admsDaman\Helpers;

use RuntimeException;

/**
 * ============================================================
 * LEITOR DE CERTIFICADO .PFX NO FORMATO ANTIGO (PHP PURO)
 * ============================================================
 *
 * O OpenSSL 3 recusa PFX criptografados com os algoritmos
 * antigos do PKCS#12 (principalmente RC2-40, usado por muitas
 * certificadoras e pelo Windows), com o erro
 * "digital envelope routines::unsupported".
 *
 * Esta classe lê esses arquivos sem depender do OpenSSL para
 * as partes antigas, então funciona em qualquer hospedagem
 * (sem proc_open, sem programa openssl instalado).
 *
 * Suporta (RFC 7292, pkcs-12PbeIds):
 *   pbeWithSHAAnd128BitRC4, pbeWithSHAAnd40BitRC4,
 *   pbeWithSHAAnd3-KeyTripleDES-CBC, pbeWithSHAAnd2-KeyTripleDES-CBC,
 *   pbeWithSHAAnd128BitRC2-CBC, pbeWithSHAAnd40BitRC2-CBC
 * e verifica o MAC (HMAC-SHA1/SHA-256) para detectar senha errada.
 *
 * Partes modernas (PBES2/AES) não são tratadas aqui: o
 * openssl_pkcs12_read() nativo já lê esses arquivos.
 */
class LegacyPkcs12Reader
{
    private const OID_DATA = '1.2.840.113549.1.7.1';
    private const OID_ENCRYPTED_DATA = '1.2.840.113549.1.7.6';

    private const OID_KEY_BAG = '1.2.840.113549.1.12.10.1.1';
    private const OID_SHROUDED_KEY_BAG = '1.2.840.113549.1.12.10.1.2';
    private const OID_CERT_BAG = '1.2.840.113549.1.12.10.1.3';
    private const OID_X509_CERT = '1.2.840.113549.1.9.22.1';

    /** OID => [cifra, tamanho da chave em bytes, bits efetivos RC2] */
    private const PBE_ALGORITHMS = [
        '1.2.840.113549.1.12.1.1' => ['rc4', 16, 0],
        '1.2.840.113549.1.12.1.2' => ['rc4', 5, 0],
        '1.2.840.113549.1.12.1.3' => ['3des', 24, 0],
        '1.2.840.113549.1.12.1.4' => ['2des', 16, 0],
        '1.2.840.113549.1.12.1.5' => ['rc2', 16, 128],
        '1.2.840.113549.1.12.1.6' => ['rc2', 5, 40],
    ];

    private const HASH_OIDS = [
        '1.3.14.3.2.26' => 'sha1',
        '2.16.840.1.101.3.4.2.1' => 'sha256',
        '2.16.840.1.101.3.4.2.2' => 'sha384',
        '2.16.840.1.101.3.4.2.3' => 'sha512',
    ];


    /**
     * @return array{cert: string, key: string, extracerts: string[]}
     *
     * @throws LegacyPkcs12PasswordException senha incorreta
     * @throws RuntimeException formato não suportado / arquivo inválido
     */
    public static function read(string $pfx, string $password): array
    {
        $pfxNode = self::parse($pfx);

        if ($pfxNode['tag'] !== 0x30 || count($pfxNode['children']) < 2) {
            throw new RuntimeException('Arquivo PFX inválido.');
        }

        [, $authSafe] = $pfxNode['children'];

        $macData = $pfxNode['children'][2] ?? null;

        if (self::oid($authSafe['children'][0]) !== self::OID_DATA) {
            throw new RuntimeException('PFX assinado com chave pública não é suportado.');
        }

        $authSafeOctets = self::octets(self::explicit($authSafe['children'][1]));


        /*
         * MAC: confirma a senha antes de decifrar qualquer coisa.
         */
        if ($macData !== null) {
            self::verifyMac($macData, $authSafeOctets, $password);
        }


        $privateKey = null;

        $certificates = [];

        $contents = self::parse($authSafeOctets);

        foreach ($contents['children'] as $contentInfo) {

            $type = self::oid($contentInfo['children'][0]);

            $inner = self::explicit($contentInfo['children'][1]);

            if ($type === self::OID_DATA) {

                $safeContents = self::octets($inner);

            } elseif ($type === self::OID_ENCRYPTED_DATA) {

                /*
                 * EncryptedData ::= SEQUENCE { version, EncryptedContentInfo }
                 * EncryptedContentInfo ::= SEQUENCE {
                 *   contentType, contentEncryptionAlgorithm,
                 *   encryptedContent [0] IMPLICIT OCTET STRING }
                 */
                $encryptedContentInfo = $inner['children'][1];

                $safeContents = self::decryptWithPbe(
                    $encryptedContentInfo['children'][1],
                    self::octets($encryptedContentInfo['children'][2]),
                    $password
                );

            } else {
                continue;
            }

            foreach (self::parse($safeContents)['children'] as $bag) {

                $bagType = self::oid($bag['children'][0]);

                $bagValue = self::explicit($bag['children'][1]);

                if ($bagType === self::OID_KEY_BAG) {

                    $privateKey = $bagValue['raw'];

                } elseif ($bagType === self::OID_SHROUDED_KEY_BAG) {

                    // EncryptedPrivateKeyInfo ::= SEQUENCE { algorithm, encryptedData }
                    $privateKey = self::decryptWithPbe(
                        $bagValue['children'][0],
                        self::octets($bagValue['children'][1]),
                        $password
                    );

                } elseif ($bagType === self::OID_CERT_BAG) {

                    if (self::oid($bagValue['children'][0]) === self::OID_X509_CERT) {
                        $certificates[] = self::toPem(
                            self::octets(self::explicit($bagValue['children'][1])),
                            'CERTIFICATE'
                        );
                    }
                }
            }
        }


        if ($privateKey === null || empty($certificates)) {
            throw new RuntimeException('O arquivo não contém chave privada e certificado.');
        }

        $keyPem = self::toPem($privateKey, 'PRIVATE KEY');

        if (openssl_pkey_get_private($keyPem) === false) {
            throw new RuntimeException('Não foi possível abrir a chave privada do arquivo.');
        }


        /*
         * O certificado da empresa é o que casa com a chave;
         * os outros são a cadeia da certificadora.
         */
        $leaf = null;

        $chain = [];

        foreach ($certificates as $certificate) {

            if ($leaf === null && openssl_x509_check_private_key($certificate, $keyPem)) {
                $leaf = $certificate;
            } else {
                $chain[] = $certificate;
            }
        }

        if ($leaf === null) {
            throw new RuntimeException('A chave privada não corresponde a nenhum certificado do arquivo.');
        }

        return [
            'cert' => $leaf,
            'key' => $keyPem,
            'extracerts' => $chain,
        ];
    }


    /*
     * =========================================================
     * MAC
     * =========================================================
     */

    private static function verifyMac(array $macData, string $content, string $password): void
    {
        // MacData ::= SEQUENCE { mac DigestInfo, macSalt OCTET STRING, iterations INTEGER DEFAULT 1 }
        $digestInfo = $macData['children'][0];

        $hashOid = self::oid($digestInfo['children'][0]['children'][0]);

        $expected = self::octets($digestInfo['children'][1]);

        $salt = self::octets($macData['children'][1]);

        $iterations = isset($macData['children'][2])
            ? self::integer($macData['children'][2])
            : 1;

        $hash = self::HASH_OIDS[$hashOid] ?? null;

        if ($hash === null) {
            throw new RuntimeException('Algoritmo de MAC do certificado não suportado.');
        }

        $passwordVariants = [self::bmpPassword($password)];

        // Algumas ferramentas usam senha vazia sem os dois zeros finais.
        if ($password === '') {
            $passwordVariants[] = '';
        }

        foreach ($passwordVariants as $bmpPassword) {

            $macKey = self::deriveKey($hash, $bmpPassword, $salt, $iterations, 3, strlen(hash($hash, '', true)));

            if (hash_equals($expected, hash_hmac($hash, $content, $macKey, true))) {
                return;
            }
        }

        throw new LegacyPkcs12PasswordException('Senha do certificado incorreta.');
    }


    /*
     * =========================================================
     * DECIFRAR (PBE do PKCS#12)
     * =========================================================
     */

    private static function decryptWithPbe(array $algorithm, string $data, string $password): string
    {
        $oid = self::oid($algorithm['children'][0]);

        if (!isset(self::PBE_ALGORITHMS[$oid])) {
            throw new RuntimeException('Algoritmo de criptografia do certificado não suportado (' . $oid . ').');
        }

        [$cipher, $keyLength, $effectiveBits] = self::PBE_ALGORITHMS[$oid];

        // pkcs-12PbeParams ::= SEQUENCE { salt OCTET STRING, iterations INTEGER }
        $params = $algorithm['children'][1];

        $salt = self::octets($params['children'][0]);

        $iterations = self::integer($params['children'][1]);

        $bmpPassword = self::bmpPassword($password);

        $key = self::deriveKey('sha1', $bmpPassword, $salt, $iterations, 1, $keyLength);

        $iv = $cipher === 'rc4'
            ? ''
            : self::deriveKey('sha1', $bmpPassword, $salt, $iterations, 2, 8);

        $plain = match ($cipher) {
            '3des' => openssl_decrypt($data, 'des-ede3-cbc', $key, OPENSSL_RAW_DATA, $iv),
            '2des' => openssl_decrypt($data, 'des-ede3-cbc', $key . substr($key, 0, 8), OPENSSL_RAW_DATA, $iv),
            'rc2' => self::removePadding(self::rc2CbcDecrypt($data, $key, $effectiveBits, $iv)),
            'rc4' => self::rc4($data, $key),
        };

        if ($plain === false || $plain === '') {
            throw new RuntimeException('Não foi possível decifrar o conteúdo do certificado.');
        }

        return $plain;
    }


    /**
     * Derivação de chave do PKCS#12 (RFC 7292, apêndice B.2).
     *
     * @param int $id 1 = chave, 2 = IV, 3 = MAC
     */
    private static function deriveKey(
        string $hash,
        string $bmpPassword,
        string $salt,
        int $iterations,
        int $id,
        int $length
    ): string {

        $u = strlen(hash($hash, '', true));

        $v = in_array($hash, ['sha384', 'sha512'], true) ? 128 : 64;

        $d = str_repeat(chr($id), $v);

        $repeatTo = static function (string $data) use ($v): string {

            if ($data === '') {
                return '';
            }

            $size = $v * (int) ceil(strlen($data) / $v);

            return substr(str_repeat($data, (int) ceil($size / strlen($data))), 0, $size);
        };

        $i = $repeatTo($salt) . $repeatTo($bmpPassword);

        $result = '';

        while (strlen($result) < $length) {

            $a = hash($hash, $d . $i, true);

            for ($round = 1; $round < $iterations; $round++) {
                $a = hash($hash, $a, true);
            }

            $result .= $a;

            if (strlen($result) >= $length) {
                break;
            }

            /*
             * I_j = (I_j + B + 1) mod 2^(v*8), em blocos de v bytes.
             */
            $b = substr(str_repeat($a, (int) ceil($v / $u)), 0, $v);

            $newI = '';

            foreach (str_split($i, $v) as $block) {

                $carry = 1;

                $sum = '';

                for ($k = $v - 1; $k >= 0; $k--) {
                    $value = ord($block[$k]) + ord($b[$k]) + $carry;
                    $sum = chr($value & 0xFF) . $sum;
                    $carry = $value >> 8;
                }

                $newI .= $sum;
            }

            $i = $newI;
        }

        return substr($result, 0, $length);
    }


    /**
     * Senha em BMPString (UTF-16BE) + terminador de 2 bytes.
     */
    private static function bmpPassword(string $password): string
    {
        $utf16 = function_exists('mb_convert_encoding')
            ? mb_convert_encoding($password, 'UTF-16BE', 'UTF-8')
            : implode('', array_map(static fn(string $c): string => "\0" . $c, str_split($password)));

        return $utf16 . "\0\0";
    }


    /*
     * =========================================================
     * RC2 (RFC 2268) e RC4 em PHP puro
     * =========================================================
     */

    private const RC2_PITABLE = [
        0xd9, 0x78, 0xf9, 0xc4, 0x19, 0xdd, 0xb5, 0xed, 0x28, 0xe9, 0xfd, 0x79, 0x4a, 0xa0, 0xd8, 0x9d,
        0xc6, 0x7e, 0x37, 0x83, 0x2b, 0x76, 0x53, 0x8e, 0x62, 0x4c, 0x64, 0x88, 0x44, 0x8b, 0xfb, 0xa2,
        0x17, 0x9a, 0x59, 0xf5, 0x87, 0xb3, 0x4f, 0x13, 0x61, 0x45, 0x6d, 0x8d, 0x09, 0x81, 0x7d, 0x32,
        0xbd, 0x8f, 0x40, 0xeb, 0x86, 0xb7, 0x7b, 0x0b, 0xf0, 0x95, 0x21, 0x22, 0x5c, 0x6b, 0x4e, 0x82,
        0x54, 0xd6, 0x65, 0x93, 0xce, 0x60, 0xb2, 0x1c, 0x73, 0x56, 0xc0, 0x14, 0xa7, 0x8c, 0xf1, 0xdc,
        0x12, 0x75, 0xca, 0x1f, 0x3b, 0xbe, 0xe4, 0xd1, 0x42, 0x3d, 0xd4, 0x30, 0xa3, 0x3c, 0xb6, 0x26,
        0x6f, 0xbf, 0x0e, 0xda, 0x46, 0x69, 0x07, 0x57, 0x27, 0xf2, 0x1d, 0x9b, 0xbc, 0x94, 0x43, 0x03,
        0xf8, 0x11, 0xc7, 0xf6, 0x90, 0xef, 0x3e, 0xe7, 0x06, 0xc3, 0xd5, 0x2f, 0xc8, 0x66, 0x1e, 0xd7,
        0x08, 0xe8, 0xea, 0xde, 0x80, 0x52, 0xee, 0xf7, 0x84, 0xaa, 0x72, 0xac, 0x35, 0x4d, 0x6a, 0x2a,
        0x96, 0x1a, 0xd2, 0x71, 0x5a, 0x15, 0x49, 0x74, 0x4b, 0x9f, 0xd0, 0x5e, 0x04, 0x18, 0xa4, 0xec,
        0xc2, 0xe0, 0x41, 0x6e, 0x0f, 0x51, 0xcb, 0xcc, 0x24, 0x91, 0xaf, 0x50, 0xa1, 0xf4, 0x70, 0x39,
        0x99, 0x7c, 0x3a, 0x85, 0x23, 0xb8, 0xb4, 0x7a, 0xfc, 0x02, 0x36, 0x5b, 0x25, 0x55, 0x97, 0x31,
        0x2d, 0x5d, 0xfa, 0x98, 0xe3, 0x8a, 0x92, 0xae, 0x05, 0xdf, 0x29, 0x10, 0x67, 0x6c, 0xba, 0xc9,
        0xd3, 0x00, 0xe6, 0xcf, 0xe1, 0x9e, 0xa8, 0x2c, 0x63, 0x16, 0x01, 0x3f, 0x58, 0xe2, 0x89, 0xa9,
        0x0d, 0x38, 0x34, 0x1b, 0xab, 0x33, 0xff, 0xb0, 0xbb, 0x48, 0x0c, 0x5f, 0xb9, 0xb1, 0xcd, 0x2e,
        0xc5, 0xf3, 0xdb, 0x47, 0xe5, 0xa5, 0x9c, 0x77, 0x0a, 0xa6, 0x20, 0x68, 0xfe, 0x7f, 0xc1, 0xad,
    ];


    private static function rc2CbcDecrypt(string $data, string $key, int $effectiveBits, string $iv): string
    {
        if ($data === '' || strlen($data) % 8 !== 0) {
            throw new RuntimeException('Conteúdo RC2 com tamanho inválido.');
        }

        $k = self::rc2ExpandKey($key, $effectiveBits);

        $previous = $iv;

        $output = '';

        foreach (str_split($data, 8) as $block) {
            $output .= self::rc2DecryptBlock($block, $k) ^ $previous;
            $previous = $block;
        }

        return $output;
    }


    /**
     * @return int[] 64 palavras de 16 bits
     */
    private static function rc2ExpandKey(string $key, int $effectiveBits): array
    {
        $t = strlen($key);

        $l = array_values(unpack('C*', $key));

        $t8 = intdiv($effectiveBits + 7, 8);

        $tm = 0xFF >> (8 * $t8 - $effectiveBits);

        for ($i = $t; $i < 128; $i++) {
            $l[$i] = self::RC2_PITABLE[($l[$i - 1] + $l[$i - $t]) & 0xFF];
        }

        $l[128 - $t8] = self::RC2_PITABLE[$l[128 - $t8] & $tm];

        for ($i = 127 - $t8; $i >= 0; $i--) {
            $l[$i] = self::RC2_PITABLE[$l[$i + 1] ^ $l[$i + $t8]];
        }

        $k = [];

        for ($i = 0; $i < 64; $i++) {
            $k[$i] = $l[2 * $i] | ($l[2 * $i + 1] << 8);
        }

        return $k;
    }


    private static function rc2DecryptBlock(string $block, array $k): string
    {
        $r = array_values(unpack('v4', $block));

        $shifts = [1, 2, 3, 5];

        $j = 63;

        $mixRounds = static function (int $count) use (&$r, &$j, $k, $shifts): void {

            for ($round = 0; $round < $count; $round++) {

                for ($i = 3; $i >= 0; $i--) {

                    $s = $shifts[$i];

                    $r[$i] = (($r[$i] >> $s) | ($r[$i] << (16 - $s))) & 0xFFFF;

                    $r[$i] = (
                        $r[$i]
                        - $k[$j]
                        - ($r[($i + 3) % 4] & $r[($i + 2) % 4])
                        - ((~$r[($i + 3) % 4]) & 0xFFFF & $r[($i + 1) % 4])
                    ) & 0xFFFF;

                    $j--;
                }
            }
        };

        $mash = static function () use (&$r, $k): void {

            for ($i = 3; $i >= 0; $i--) {
                $r[$i] = ($r[$i] - $k[$r[($i + 3) % 4] & 63]) & 0xFFFF;
            }
        };

        $mixRounds(5);
        $mash();
        $mixRounds(6);
        $mash();
        $mixRounds(5);

        return pack('v4', $r[0], $r[1], $r[2], $r[3]);
    }


    private static function rc4(string $data, string $key): string
    {
        $s = range(0, 255);

        $j = 0;

        $keyLength = strlen($key);

        for ($i = 0; $i < 256; $i++) {
            $j = ($j + $s[$i] + ord($key[$i % $keyLength])) & 0xFF;
            [$s[$i], $s[$j]] = [$s[$j], $s[$i]];
        }

        $i = $j = 0;

        $output = '';

        $length = strlen($data);

        for ($n = 0; $n < $length; $n++) {
            $i = ($i + 1) & 0xFF;
            $j = ($j + $s[$i]) & 0xFF;
            [$s[$i], $s[$j]] = [$s[$j], $s[$i]];
            $output .= chr(ord($data[$n]) ^ $s[($s[$i] + $s[$j]) & 0xFF]);
        }

        return $output;
    }


    private static function removePadding(string $data): string
    {
        $pad = ord(substr($data, -1));

        if ($pad < 1 || $pad > 8 || substr($data, -$pad) !== str_repeat(chr($pad), $pad)) {
            throw new RuntimeException('Não foi possível decifrar o conteúdo do certificado.');
        }

        return substr($data, 0, -$pad);
    }


    /*
     * =========================================================
     * ASN.1 (DER/BER) MÍNIMO
     * =========================================================
     */

    /**
     * @return array{tag: int, constructed: bool, content: string, raw: string, children: array}
     */
    private static function parse(string $data): array
    {
        $offset = 0;

        $node = self::parseNode($data, $offset);

        return $node;
    }


    private static function parseNode(string $data, int &$offset): array
    {
        $start = $offset;

        if ($offset + 2 > strlen($data)) {
            throw new RuntimeException('Estrutura do certificado inválida.');
        }

        $tag = ord($data[$offset++]);

        if (($tag & 0x1F) === 0x1F) {
            throw new RuntimeException('Estrutura do certificado não suportada.');
        }

        $constructed = (bool) ($tag & 0x20);

        $lengthByte = ord($data[$offset++]);

        $children = [];

        if ($lengthByte === 0x80) {

            // Comprimento indefinido (BER): filhos até 00 00.
            if (!$constructed) {
                throw new RuntimeException('Estrutura do certificado inválida.');
            }

            $contentStart = $offset;

            while (substr($data, $offset, 2) !== "\0\0") {
                $children[] = self::parseNode($data, $offset);
            }

            $content = substr($data, $contentStart, $offset - $contentStart);

            $offset += 2;

        } else {

            if ($lengthByte & 0x80) {

                $count = $lengthByte & 0x7F;

                if ($count > 4) {
                    throw new RuntimeException('Estrutura do certificado inválida.');
                }

                $length = 0;

                for ($n = 0; $n < $count; $n++) {
                    $length = ($length << 8) | ord($data[$offset++]);
                }

            } else {
                $length = $lengthByte;
            }

            if ($offset + $length > strlen($data)) {
                throw new RuntimeException('Estrutura do certificado inválida.');
            }

            $content = substr($data, $offset, $length);

            if ($constructed) {

                $childOffset = 0;

                while ($childOffset < $length) {
                    $children[] = self::parseNode($content, $childOffset);
                }
            }

            $offset += $length;
        }

        return [
            'tag' => $tag,
            'constructed' => $constructed,
            'content' => $content,
            'raw' => substr($data, $start, $offset - $start),
            'children' => $children,
        ];
    }


    /** Conteúdo de [0] EXPLICIT. */
    private static function explicit(array $node): array
    {
        if (!isset($node['children'][0])) {
            throw new RuntimeException('Estrutura do certificado inválida.');
        }

        return $node['children'][0];
    }


    /**
     * Bytes de um OCTET STRING (ou [0] IMPLICIT), inclusive na
     * forma construída do BER (pedaços concatenados).
     */
    private static function octets(array $node): string
    {
        if (!$node['constructed']) {
            return $node['content'];
        }

        return implode('', array_map([self::class, 'octets'], $node['children']));
    }


    private static function integer(array $node): int
    {
        $value = 0;

        foreach (str_split($node['content']) as $byte) {
            $value = ($value << 8) | ord($byte);
        }

        return $value;
    }


    private static function oid(array $node): string
    {
        if ($node['tag'] !== 0x06) {
            throw new RuntimeException('Estrutura do certificado inválida.');
        }

        $bytes = array_values(unpack('C*', $node['content']));

        $first = array_shift($bytes);

        $parts = [intdiv($first, 40) > 2 ? 2 : intdiv($first, 40), $first >= 80 ? $first - 80 : $first % 40];

        $value = 0;

        foreach ($bytes as $byte) {

            $value = ($value << 7) | ($byte & 0x7F);

            if (!($byte & 0x80)) {
                $parts[] = $value;
                $value = 0;
            }
        }

        return implode('.', $parts);
    }


    private static function toPem(string $der, string $label): string
    {
        return "-----BEGIN {$label}-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END {$label}-----\n";
    }
}
