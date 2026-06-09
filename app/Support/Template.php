<?php

namespace App\Support;

class Template
{
    /**
     * Render a message template by substituting {placeholder} tokens.
     *
     * Tokens are matched case-insensitively against the given variables, e.g.
     *   "Halo {name}, kode kamu {otp}"  +  ['name' => 'Budi', 'otp' => '123']
     *   => "Halo Budi, kode kamu 123"
     *
     * Unknown tokens are left untouched so typos are visible while testing.
     */
    public static function render(string $template, array $vars): string
    {
        if ($vars === []) {
            return $template;
        }

        // Build a case-insensitive lookup of placeholder => value.
        $lookup = [];
        foreach ($vars as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $lookup[strtolower((string) $key)] = (string) $value;
            }
        }

        return preg_replace_callback('/\{([a-zA-Z0-9_]+)\}/', function ($m) use ($lookup) {
            $key = strtolower($m[1]);

            return array_key_exists($key, $lookup) ? $lookup[$key] : $m[0];
        }, $template) ?? $template;
    }

    /** Return the list of {placeholder} names referenced in a template. */
    public static function placeholders(string $template): array
    {
        preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $template, $m);

        return array_values(array_unique($m[1] ?? []));
    }
}
