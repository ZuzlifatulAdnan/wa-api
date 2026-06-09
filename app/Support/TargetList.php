<?php

namespace App\Support;

class TargetList
{
    /**
     * Parse a Fonnte-style target list (one entry per line) into recipients.
     *
     * Each line: number[|name[|var1[|var2 ...]]]
     *   081234|Budi|Gold|Jakarta
     *   082345
     *
     * Produces variables {name}, {var1}, {var2}, … (and {var3} = name alias of
     * the 2nd column) usable in the message template.
     *
     * @return array<int, array{target: string, name: ?string, vars: array}>
     */
    public static function parse(string $raw, ?string $countryCode = null): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];

        $recipients = [];
        $seen = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parts = array_map('trim', explode('|', $line));
            $target = PhoneNumber::normalize($parts[0], $countryCode);
            if ($target === '' || isset($seen[$target])) {
                continue;
            }
            $seen[$target] = true;

            $name = $parts[1] ?? null;

            // Columns after the name become {var1}, {var2}, …
            $vars = [];
            $extra = array_slice($parts, 2);
            foreach ($extra as $i => $value) {
                $vars['var'.($i + 1)] = $value;
            }

            $recipients[] = ['target' => $target, 'name' => $name, 'vars' => $vars];
        }

        return $recipients;
    }
}
