<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * تطبيع النص العربي حتى تتطابق صيغ الكتابة المختلفة:
 * (أ إ آ ٱ → ا)، (ة → ه)، (ى → ي)، (ؤ → و)، (ئ → ي)،
 * مع حذف التشكيل والتطويل.
 */
final class ArabicNormalizer
{
    /** @var array<string, string> */
    private const LETTER_MAP = [
        'أ' => 'ا',
        'إ' => 'ا',
        'آ' => 'ا',
        'ٱ' => 'ا',
        'ة' => 'ه',
        'ى' => 'ي',
        'ؤ' => 'و',
        'ئ' => 'ي',
        'ـ' => '',
    ];

    public static function normalize(string $value): string
    {
        $value = Str::lower(trim($value));

        if ($value === '') {
            return '';
        }

        $value = strtr($value, self::LETTER_MAP);

        return (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $value);
    }

    /**
     * تعبير SQL يطبّق نفس قواعد التطبيع على عمود معيّن، للبحث من جهة الخادم.
     */
    public static function sqlExpression(string $column): string
    {
        $expression = $column;

        foreach (self::LETTER_MAP as $from => $to) {
            $expression = sprintf("REPLACE(%s, '%s', '%s')", $expression, $from, $to);
        }

        return $expression;
    }
}
