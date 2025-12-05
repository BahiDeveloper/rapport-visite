<?php

declare(strict_types=1);

final class ClientIdentityHelper
{
    private function __construct()
    {
    }

    public static function sanitiseNameForStorage(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/\s+/u', ' ', $name) ?? '';

        return $name;
    }

    public static function normaliseNameKey(string $name): string
    {
        $sanitised = self::sanitiseNameForStorage($name);
        if ($sanitised === '') {
            return '';
        }

        return function_exists('mb_strtolower')
            ? mb_strtolower($sanitised, 'UTF-8')
            : strtolower($sanitised);
    }

    public static function sanitiseTelephoneForStorage(string $telephone): string
    {
        $telephone = trim($telephone);
        if ($telephone === '') {
            return '';
        }

        $hasLeadingPlus = strpos($telephone, '+') === 0;
        $digits = preg_replace('/\D+/', '', $telephone);
        if ($digits === null || $digits === '') {
            return '';
        }

        return $hasLeadingPlus ? '+' . $digits : $digits;
    }

    private const CANONICAL_TELEPHONE_LENGTHS = [10, 8];

    public static function normaliseTelephoneKeys(string $telephone): array
    {
        $telephone = trim($telephone);
        if ($telephone === '') {
            return [];
        }

        $cleaned = preg_replace('/[\s\.\-\(\)]+/', '', $telephone);
        if ($cleaned === null || $cleaned === '') {
            return [];
        }

        if (strpos($cleaned, '+') === 0) {
            $cleaned = '00' . substr($cleaned, 1);
        }

        $digits = preg_replace('/\D+/', '', $cleaned);
        if ($digits === null || $digits === '') {
            return [];
        }

        $keys = [$digits];
        $trimmed = ltrim($digits, '0');
        if ($trimmed !== '' && $trimmed !== $digits) {
            $keys[] = $trimmed;
        }

        if (strlen($digits) > 3 && strncmp($digits, '00', 2) === 0) {
            $keys[] = substr($digits, 2);
        }

        $canonical = self::canonicalTelephoneKeyFromDigits($digits);
        if ($canonical !== '') {
            $keys[] = $canonical;
        }

        $keys = array_values(array_unique(array_filter($keys, static fn (string $value): bool => $value !== '')));
        usort($keys, static function (string $a, string $b): int {
            $lengthComparison = strlen($a) <=> strlen($b);
            if ($lengthComparison !== 0) {
                return $lengthComparison;
            }

            return strcmp($a, $b);
        });

        return $keys;
    }

    public static function canonicalTelephoneKey(string $telephone): string
    {
        $telephone = trim($telephone);
        if ($telephone === '') {
            return '';
        }

        $cleaned = preg_replace('/[\s\.\-\(\)]+/', '', $telephone);
        if ($cleaned === null || $cleaned === '') {
            return '';
        }

        if (strpos($cleaned, '+') === 0) {
            $cleaned = '00' . substr($cleaned, 1);
        }

        $digits = preg_replace('/\D+/', '', $cleaned);
        if ($digits === null || $digits === '') {
            return '';
        }

        return self::canonicalTelephoneKeyFromDigits($digits);
    }

    private static function canonicalTelephoneKeyFromDigits(string $digits): string
    {
        $digits = trim($digits);
        if ($digits === '') {
            return '';
        }

        foreach (self::CANONICAL_TELEPHONE_LENGTHS as $length) {
            if (strlen($digits) >= $length) {
                return substr($digits, -$length);
            }
        }

        return $digits;
    }

    public static function buildIdentityKey(string $name, string $telephone): string
    {
        $nameKey = self::normaliseNameKey($name);
        $phoneKey = self::canonicalTelephoneKey($telephone);

        return $nameKey . '|' . $phoneKey;
    }

    public static function telephoneMatches(string $telephone, array $targetKeys): bool
    {
        if (empty($targetKeys)) {
            return false;
        }

        $candidateKeys = self::normaliseTelephoneKeys($telephone);

        return !empty(array_intersect($candidateKeys, $targetKeys));
    }

    public static function normalizedTelephoneSqlExpression(string $column = 'telephone'): string
    {
        return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE($column, ' ', ''), '.', ''), '-', ''), '(', ''), ')', ''), '+', '')";
    }
}
