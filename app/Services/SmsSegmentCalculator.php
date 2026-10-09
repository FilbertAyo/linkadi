<?php

namespace App\Services;

class SmsSegmentCalculator
{
    protected const GSM_BASIC = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    protected const GSM_EXTENDED = "^{}\\[~]|€\f";

    /**
     * Credits (SMS parts) a message uses. GSM: 160, then 153 per part.
     * Unicode: 70, then 63 per part (SOSCOM billing).
     *
     * @return array{characters: int, credits: int, encoding: string}
     */
    public function calculate(string $message): array
    {
        $characters = mb_strlen($message);

        if ($message === '') {
            return ['characters' => 0, 'credits' => 1, 'encoding' => 'gsm'];
        }

        $gsmUnits = $this->gsmUnits($message);

        if ($gsmUnits !== null) {
            return [
                'characters' => $characters,
                'credits' => $gsmUnits <= 160 ? 1 : (int) ceil($gsmUnits / 153),
                'encoding' => 'gsm',
            ];
        }

        $utf16Units = intdiv(strlen((string) mb_convert_encoding($message, 'UTF-16BE', 'UTF-8')), 2);

        return [
            'characters' => $characters,
            'credits' => $utf16Units <= 70 ? 1 : (int) ceil($utf16Units / 63),
            'encoding' => 'unicode',
        ];
    }

    public function credits(string $message): int
    {
        return $this->calculate($message)['credits'];
    }

    /**
     * GSM-7 length (extended characters count as 2), or null if the message needs Unicode.
     */
    protected function gsmUnits(string $message): ?int
    {
        $units = 0;

        foreach (mb_str_split($message) as $char) {
            if (mb_strpos(self::GSM_BASIC, $char) !== false) {
                $units++;
            } elseif (mb_strpos(self::GSM_EXTENDED, $char) !== false) {
                $units += 2;
            } else {
                return null;
            }
        }

        return $units;
    }
}
