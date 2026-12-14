<?php

namespace App\Support;

/** Prints Roman numbers as “Semester-Ⅱ”, including a “-||” suffix stored as pipes. */
final class RomanNumeral
{
    /** @var array<string, string> */
    private const GLYPHS = [
        'I' => 'Ⅰ',
        'II' => 'Ⅱ',
        'III' => 'Ⅲ',
        'IV' => 'Ⅳ',
        'V' => 'Ⅴ',
        'VI' => 'Ⅵ',
        'VII' => 'Ⅶ',
        'VIII' => 'Ⅷ',
        'IX' => 'Ⅸ',
        'X' => 'Ⅹ',
        'XI' => 'Ⅺ',
        'XII' => 'Ⅻ',
    ];

    public static function readable(string $text): string
    {
        $text = preg_replace_callback(
            '/\s*[-–—]?\s*(\|{1,4})(?![|A-Za-z])/u',
            static function (array $matches): string {
                $ascii = str_repeat('I', strlen($matches[1]));

                return '-'.(self::GLYPHS[$ascii] ?? $ascii);
            },
            $text,
        ) ?? $text;

        $glyphs = implode('|', array_map(
            static fn (string $glyph): string => preg_quote($glyph, '/'),
            array_values(self::GLYPHS),
        ));

        return preg_replace_callback(
            '/\s*[-–—]?\s*(?<![.A-Za-z])(XII|XI|IX|VIII|VII|VI|IV|III|II|X|V|I|'.$glyphs.')(?![.A-Za-z])/u',
            static function (array $matches): string {
                $token = $matches[1];

                return '-'.(self::GLYPHS[$token] ?? $token);
            },
            $text,
        ) ?? $text;
    }
}
