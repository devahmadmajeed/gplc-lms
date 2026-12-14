<?php

namespace App\Support;

final class StudentContactPhones
{
    /**
     * @return list<string>
     */
    public static function parse(?string $stored): array
    {
        if ($stored === null || trim($stored) === '') {
            return [];
        }

        $parts = preg_split('/[,;\n\r]+/', $stored) ?: [];

        return array_values(array_unique(array_filter(array_map(
            static fn (string $part): string => trim($part),
            $parts,
        ))));
    }

    /**
     * @param  array<int, mixed>|string|null  $input
     */
    public static function store(mixed $input): ?string
    {
        if (is_string($input)) {
            $numbers = self::parse($input);
        } elseif (is_array($input)) {
            $numbers = [];
            foreach ($input as $row) {
                $number = is_array($row)
                    ? trim((string) ($row['number'] ?? ''))
                    : trim((string) $row);
                if ($number !== '') {
                    $numbers[] = $number;
                }
            }
            $numbers = array_values(array_unique($numbers));
        } else {
            return null;
        }

        return $numbers === [] ? null : implode(', ', $numbers);
    }

    public static function display(?string $stored): string
    {
        $numbers = array_map(
            static fn (string $number): string => self::formatForDisplay($number),
            self::parse($stored),
        );

        return $numbers === [] ? '—' : implode(', ', $numbers);
    }

    public static function formatForDisplay(string $number): string
    {
        $trimmed = trim($number);
        if ($trimmed === '') {
            return '';
        }

        if (str_starts_with($trimmed, '0') || str_starts_with($trimmed, '+')) {
            return $trimmed;
        }

        return '0'.$trimmed;
    }

    public static function first(?string $stored): ?string
    {
        return self::parse($stored)[0] ?? null;
    }

    /**
     * @return list<array{number: string}>
     */
    public static function rowsForWizard(mixed $oldRows, mixed $fallbackStored = null): array
    {
        if (is_array($oldRows) && $oldRows !== []) {
            $numbers = [];
            foreach ($oldRows as $row) {
                $number = is_array($row)
                    ? trim((string) ($row['number'] ?? ''))
                    : trim((string) $row);
                if ($number !== '') {
                    $numbers[] = $number;
                }
            }

            if ($numbers !== []) {
                return array_map(
                    static fn (string $number): array => ['number' => $number],
                    $numbers,
                );
            }
        }

        $parsed = self::parse(is_string($fallbackStored) ? $fallbackStored : null);
        if ($parsed === []) {
            return [['number' => '']];
        }

        return array_map(
            static fn (string $number): array => ['number' => $number],
            $parsed,
        );
    }
}
