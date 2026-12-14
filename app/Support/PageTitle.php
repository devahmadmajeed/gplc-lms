<?php

namespace App\Support;

class PageTitle
{
    public static function brand(): string
    {
        return (string) config('lms.page_title_brand', 'Premier Law College');
    }

    public static function format(?string $pageTitle): string
    {
        $pageTitle = trim((string) $pageTitle);

        if ($pageTitle === '') {
            return self::brand();
        }

        $pageTitle = self::stripLegacySuffix($pageTitle);

        if ($pageTitle === '') {
            return self::brand();
        }

        return $pageTitle;
    }

    private static function stripLegacySuffix(string $pageTitle): string
    {
        $suffixes = array_filter([
            (string) config('app.name'),
            self::brand(),
        ]);

        foreach ($suffixes as $suffix) {
            if (strcasecmp($pageTitle, $suffix) === 0) {
                return '';
            }

            $quoted = preg_quote($suffix, '/');
            $pageTitle = preg_replace('/\s*[—–-]\s*'.$quoted.'\s*$/u', '', $pageTitle) ?? $pageTitle;
        }

        return trim($pageTitle);
    }
}
