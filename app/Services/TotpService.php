<?php

namespace App\Services;

class TotpService
{
    public function generateSecret(): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < 16; $i++) {
            $secret .= $chars[random_int(0, 31)];
        }
        return $secret;
    }

    public function getQrCodeUrl(string $company, string $email, string $secret): string
    {
        $data = sprintf('otpauth://totp/%s:%s?secret=%s&issuer=%s&digits=6', rawurlencode($company), rawurlencode($email), $secret, rawurlencode($company));
        return 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data='.rawurlencode($data);
    }

    public function getOtpAuthUrl(string $company, string $email, string $secret): string
    {
        return sprintf('otpauth://totp/%s:%s?secret=%s&issuer=%s&digits=6', rawurlencode($company), rawurlencode($email), $secret, rawurlencode($company));
    }

    public function verify(string $secret, string $code, int $window = 1): bool
    {
        if (! preg_match('/^\d{6}$/', $code)) return false;
        $counter = intdiv(time(), 30);
        for ($offset = -$window; $offset <= $window; $offset++) {
            if (hash_equals($this->code($secret, $counter + $offset), $code)) return true;
        }
        return false;
    }

    private function code(string $secret, int $counter): string
    {
        $key = $this->base32Decode($secret);
        if ($key === '') return '000000';
        $hash = hash_hmac('sha1', pack('N*', 0, $counter), $key, true);
        $offset = ord($hash[19]) & 15;
        $value = ((ord($hash[$offset]) & 127) << 24) | (ord($hash[$offset + 1]) << 16) | (ord($hash[$offset + 2]) << 8) | ord($hash[$offset + 3]);
        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $secret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret)); $bits = ''; 
        foreach (str_split($secret) as $char) { $position = strpos($alphabet, $char); if ($position === false) return ''; $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT); }
        $output = ''; foreach (str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8) as $chunk) $output .= chr(bindec($chunk)); return $output;
    }

    private function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($data) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }
        $output = '';
        foreach (str_split($bits, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $output .= $alphabet[bindec($chunk)];
        }
        return $output;
    }
}
