<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** CPF (11 dígitos) ou CNPJ (14 dígitos) com dígitos verificadores válidos. Aceita com ou sem máscara. */
class CpfCnpj implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = self::digits((string) $value);
        $ok = match (strlen($digits)) {
            11 => self::validCpf($digits),
            14 => self::validCnpj($digits),
            default => false,
        };
        if (! $ok) {
            $fail('Informe um CPF ou CNPJ válido.');
        }
    }

    public static function digits(string $value): string
    {
        return preg_replace('/\D/', '', $value);
    }

    private static function validCpf(string $d): bool
    {
        if (preg_match('/^(\d)\1{10}$/', $d)) {
            return false;
        }
        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $d[$i] * (($t + 1) - $i);
            }
            if ((int) $d[$t] !== ((10 * $sum) % 11) % 10) {
                return false;
            }
        }

        return true;
    }

    private static function validCnpj(string $d): bool
    {
        if (preg_match('/^(\d)\1{13}$/', $d)) {
            return false;
        }
        foreach ([12 => [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2], 13 => [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]] as $pos => $weights) {
            $sum = 0;
            foreach ($weights as $i => $w) {
                $sum += (int) $d[$i] * $w;
            }
            $check = $sum % 11 < 2 ? 0 : 11 - $sum % 11;
            if ((int) $d[$pos] !== $check) {
                return false;
            }
        }

        return true;
    }
}
