<?php

declare(strict_types=1);

/**
 * US phone display / tel helpers for directory front-end.
 */
final class Powr_Dir_Phone
{
    /**
     * Visible format: "608-825-6477". Falls back to trimmed raw input.
     */
    public static function display(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }

        $digits = self::digits($raw);
        $national = self::national_ten($digits);

        if ($national === null) {
            return $raw;
        }

        return sprintf(
            '%s-%s-%s',
            substr($national, 0, 3),
            substr($national, 3, 3),
            substr($national, 6, 4)
        );
    }

    /**
     * tel: href digits: "16088256477".
     */
    public static function tel(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }

        $digits = self::digits($raw);
        $national = self::national_ten($digits);

        if ($national === null) {
            return $digits;
        }

        return '1' . $national;
    }

    /**
     * Wrap a note in parentheses when missing.
     */
    public static function note_display(?string $note): string
    {
        $note = trim((string) $note);
        if ($note === '') {
            return '';
        }

        if (0 === strncmp($note, '(', 1) && ')' === substr($note, -1)) {
            return $note;
        }

        return '(' . $note . ')';
    }

    /**
     * Normalize API phones payload; falls back to a single legacy phone string.
     *
     * @param mixed $phones
     * @return list<array{number: string, note: string}>
     */
    public static function normalize_list($phones, ?string $legacy_phone = null): array
    {
        $out = [];

        if (is_array($phones)) {
            foreach ($phones as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $number = trim((string) ($row['number'] ?? ''));
                if ($number === '') {
                    continue;
                }

                $out[] = [
                    'number' => $number,
                    'note' => trim((string) ($row['note'] ?? '')),
                ];
            }
        }

        if ($out === [] && $legacy_phone !== null && trim((string) $legacy_phone) !== '') {
            $out[] = [
                'number' => trim((string) $legacy_phone),
                'note' => '',
            ];
        }

        return $out;
    }

    private static function digits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }

    private static function national_ten(string $digits): ?string
    {
        if (strlen($digits) === 10) {
            return $digits;
        }

        if (strlen($digits) === 11 && 0 === strncmp($digits, '1', 1)) {
            return substr($digits, 1);
        }

        return null;
    }
}
