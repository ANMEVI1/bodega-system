<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class InputGuard
{
    /**
     * Escape SQL LIKE wildcards (%, _, \) so user search terms cannot trigger wildcard abuse.
     */
    public static function escapeLike(string $value): string
    {
        return addcslashes(self::cleanText($value), '\\%_');
    }

    /**
     * Strip null bytes and dangerous ASCII control characters while preserving valid newlines/tabs.
     */
    public static function cleanText(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';

        return trim($cleaned);
    }

    /**
     * Neutralize HTML/JavaScript/XSS payloads from any textbox input while preserving valid Spanish text.
     */
    public static function sanitizeHtml(?string $value): string
    {
        $cleaned = self::cleanText($value);
        if ($cleaned === '') {
            return '';
        }

        // Decode obfuscated angle-bracket HTML entities (e.g. &lt;script&gt;, &#60;img) before stripping tags.
        $cleaned = preg_replace_callback(
            '/&(?:#0*60|#x0*3c|lt);/i',
            fn (): string => '<',
            $cleaned
        ) ?? $cleaned;
        $cleaned = preg_replace_callback(
            '/&(?:#0*62|#x0*3e|gt);/i',
            fn (): string => '>',
            $cleaned
        ) ?? $cleaned;

        // Remove executable or embedded HTML blocks including their inner body.
        $cleaned = preg_replace(
            '/<(script|style|iframe|object|embed|svg|math|applet|form|template)\b[^>]*>[\s\S]*?<\/\1\s*>/iu',
            '',
            $cleaned
        ) ?? $cleaned;

        // Remove remaining HTML tags (including malformed/unclosed opening tags like <img src=x onerror=...).
        $cleaned = strip_tags($cleaned);
        $cleaned = preg_replace('/<\s*\/?\s*[a-z!][a-z0-9:-]*\b[^>]*>?/iu', '', $cleaned) ?? $cleaned;

        // Strip dangerous URI schemes and inline JS event handlers if passed outside tags.
        $cleaned = preg_replace('/\b(?:javascript|vbscript)\s*:[^\s]*/iu', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\bdata\s*:\s*text\/html[^\s]*/iu', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace(
            '/\bon(?:abort|animationstart|blur|change|click|dblclick|error|focus|input|keydown|keypress|keyup|load|mousedown|mouseenter|mouseleave|mousemove|mouseout|mouseover|mouseup|pointerenter|reset|resize|scroll|select|submit|transitionend|unload)\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/iu',
            '',
            $cleaned
        ) ?? $cleaned;

        return trim($cleaned);
    }

    /**
     * Detect whether a text input contains raw or obfuscated HTML/XSS injection markup.
     */
    public static function containsHtmlInjection(?string $value): bool
    {
        if ($value === null || trim($value) === '') {
            return false;
        }

        return preg_match('/<\s*\/?\s*[a-z!][a-z0-9:-]*\b|&(?:#0*60|#x0*3c|lt);\s*\/?\s*[a-z!]|\b(?:javascript|vbscript)\s*:|\bdata\s*:\s*text\/html|\bon(?:click|error|load|mouseover|focus|submit|input)\s*=/iu', $value) === 1;
    }

    /**
     * Detect high-confidence SQL injection attack patterns in textbox inputs without false positives on Spanish prose.
     */
    public static function containsSqlInjection(?string $value): bool
    {
        if ($value === null || trim($value) === '') {
            return false;
        }

        $text = self::cleanText($value);

        $patterns = [
            // Quoted boolean tautologies: ' OR '1'='1, ' OR 1=1, " OR "a"="a
            '/[\'"`]\s*(?:or|and)\s+[\'"`]?\d+[\'"`]?\s*=\s*[\'"`]?\d+[\'"`]?/iu',
            '/[\'"`]\s*(?:or|and)\s+[\'"`]?[a-z_]{1,30}[\'"`]?\s*=\s*[\'"`]?[a-z_]{1,30}[\'"`]?/iu',
            '/\b(?:or|and)\s+1\s*=\s*1\b/iu',
            '/[\'"`]\s*or\s+true\b/iu',
            // Stacked SQL DDL/DML commands after semicolon: '; DROP TABLE users;--
            '/;\s*(?:drop|delete|truncate|alter|insert|update|create|replace|grant|revoke|exec|execute|shutdown)\s+(?:table|database|schema|from|into|user|all|[a-z_]+)/iu',
            // UNION SELECT and schema enumeration
            '/\bunion\s+(?:all\s+)?select\b/iu',
            '/\bselect\b[\s\S]{1,100}\bfrom\s+(?:information_schema|mysql\.|sys\.|users|products|clients|sales|roles|permissions)\b/iu',
            // Time-based blind SQLi and file read/write functions
            '/\b(?:sleep|benchmark|pg_sleep|load_file)\s*\(/iu',
            '/\bwaitfor\s+delay\b/iu',
            '/\binto\s+(?:outfile|dumpfile)\b/iu',
            // SQL comment terminators after quote/semicolon or inline block comments
            '/[\'";]\s*--(?:\s|$)/u',
            '/\/\*[\s\S]*?\*\//u',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Validate a person's name: allows letters (including Spanish accents/ñ), spaces, dots, hyphens, and apostrophes.
     * Blocks digits and SQL/script characters.
     */
    public static function normalizePersonName(?string $raw, string $field = 'name'): string
    {
        $cleaned = preg_replace('/\s+/u', ' ', self::cleanText($raw)) ?? '';

        if ($cleaned === '') {
            throw ValidationException::withMessages([
                $field => 'Ingresa un nombre válido.',
            ]);
        }

        if (preg_match('/\d/u', $cleaned) === 1) {
            throw ValidationException::withMessages([
                $field => 'El nombre no puede contener números.',
            ]);
        }

        if (preg_match('/\A\p{L}[\p{L}\s\.\-\']*\z/u', $cleaned) !== 1 || str_contains($cleaned, '--')) {
            throw ValidationException::withMessages([
                $field => 'El nombre solo admite letras y espacios (sin números ni símbolos especiales).',
            ]);
        }

        return $cleaned;
    }

    /**
     * Validate and normalize a Peruvian mobile number into 519XXXXXXXX (11 digits).
     * Blocks letters, SQL injection tokens, and incorrect lengths.
     */
    public static function normalizePeruPhone(?string $raw, bool $required = true, string $field = 'phone'): ?string
    {
        $trimmed = self::cleanText($raw);

        if ($trimmed === '' || $trimmed === '+51' || $trimmed === '51') {
            if (! $required) {
                return null;
            }

            throw ValidationException::withMessages([
                $field => 'Ingresa un número celular válido de Perú de 9 dígitos después del +51 (ej. +51987654321).',
            ]);
        }

        if (preg_match('/\A(?:\+?\s*51)?[\s\-()]*[0-9\s\-()]+\z/', $trimmed) !== 1) {
            throw ValidationException::withMessages([
                $field => 'El campo teléfono solo permite números y el prefijo +51 (sin letras ni símbolos especiales).',
            ]);
        }

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if (strlen($digits) === 11 && str_starts_with($digits, '51')) {
            $local = substr($digits, 2);
        } elseif (strlen($digits) === 9) {
            $local = $digits;
        } else {
            throw ValidationException::withMessages([
                $field => 'El teléfono de Perú debe tener exactamente 9 dígitos después de +51 (ej. +51987654321).',
            ]);
        }

        if (preg_match('/\A9[0-9]{8}\z/', $local) !== 1) {
            throw ValidationException::withMessages([
                $field => 'El celular peruano debe iniciar con 9 y tener 9 dígitos (+519XXXXXXXX).',
            ]);
        }

        return '51'.$local;
    }
}
