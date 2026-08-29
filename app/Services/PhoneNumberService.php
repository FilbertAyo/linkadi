<?php

namespace App\Services;

class PhoneNumberService
{
    /**
     * Normalize a phone number to E.164 (e.g. +255712345678).
     */
    public function normalize(string $phone, ?string $country = null): ?string
    {
        $country = strtoupper($country ?: (string) config('phone.default_country', 'TZ'));
        $rules = config('phone.countries.'.$country);

        if (! is_array($rules)) {
            return null;
        }

        $callingCode = (string) $rules['calling_code'];
        $mobilePrefixes = $rules['mobile_prefixes'] ?? [];
        $nationalLength = (int) $rules['national_length'];

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        $national = $this->extractNationalDigits($digits, $callingCode, $nationalLength);

        if ($national === null) {
            return null;
        }

        $first = $national[0] ?? '';
        if ($mobilePrefixes !== [] && ! in_array($first, $mobilePrefixes, true)) {
            return null;
        }

        return '+'.$callingCode.$national;
    }

    /**
     * Convert to the provider SMS format (E.164 without the plus), e.g. 255712345678.
     */
    public function toSms(string $phone, ?string $country = null): ?string
    {
        $e164 = $this->normalize($phone, $country);

        return $e164 === null ? null : ltrim($e164, '+');
    }

    public function isValid(string $phone, ?string $country = null): bool
    {
        return $this->normalize($phone, $country) !== null;
    }

    /**
     * Mask for UI: +255 *** *** 678
     */
    public function mask(string $phone, ?string $country = null): string
    {
        $e164 = $this->normalize($phone, $country) ?? $phone;
        $digits = preg_replace('/\D+/', '', $e164) ?? '';

        if (strlen($digits) < 6) {
            return $e164;
        }

        $visible = substr($digits, -3);
        $prefix = '+'.substr($digits, 0, strlen($digits) - 9);

        return trim($prefix.' *** *** '.$visible);
    }

    public function displayPrefix(?string $country = null): string
    {
        $country = strtoupper($country ?: (string) config('phone.default_country', 'TZ'));

        return (string) config('phone.countries.'.$country.'.e164_prefix', '+255');
    }

    protected function extractNationalDigits(string $digits, string $callingCode, int $nationalLength): ?string
    {
        if (str_starts_with($digits, '0') && strlen($digits) === $nationalLength + 1) {
            return substr($digits, 1);
        }

        if (str_starts_with($digits, $callingCode) && strlen($digits) === strlen($callingCode) + $nationalLength) {
            return substr($digits, strlen($callingCode));
        }

        if (strlen($digits) === $nationalLength) {
            return $digits;
        }

        return null;
    }
}
