<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Wspólny wygląd wiadomości e-mail: nagłówek, akapity, przycisk i stopka.
 * Wszystkie teksty są kodowane, więc dane użytkownika nie zostaną potraktowane jak HTML.
 */
final class MailLayout
{
    /**
     * @param list<string> $paragraphs
     * @param list<string> $footer drobny tekst pod przyciskiem
     */
    public static function html(
        string $locale,
        string $heading,
        array $paragraphs,
        ?string $buttonLabel,
        ?string $buttonUrl,
        array $footer,
    ): string {
        $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        $body = implode('', array_map(
            static fn (string $paragraph): string => '<p style="line-height:1.5;">' . nl2br($escape($paragraph)) . '</p>',
            $paragraphs,
        ));

        if ($buttonLabel !== null && $buttonUrl !== null) {
            $body .= '<p style="margin:28px 0;"><a href="' . $escape($buttonUrl) . '" style="background:#059669;color:#ffffff;'
                . 'padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;">' . $escape($buttonLabel) . '</a></p>';
        }

        $body .= implode('', array_map(
            static fn (string $line): string => '<p style="font-size:13px;color:#64748b;">' . $escape($line) . '</p>',
            $footer,
        ));

        $lang = $escape($locale);
        $title = $escape($heading);

        return <<<HTML
            <!doctype html>
            <html lang="{$lang}">
            <body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,sans-serif;color:#0f172a;">
                <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:12px;padding:32px;">
                    <h1 style="margin-top:0;font-size:22px;">🎯 {$title}</h1>
                    {$body}
                </div>
            </body>
            </html>
            HTML;
    }

    /**
     * Wersja tekstowa tej samej wiadomości (dla klientów bez HTML).
     *
     * @param list<string> $paragraphs
     * @param list<string> $footer
     */
    public static function text(string $heading, array $paragraphs, ?string $buttonLabel, ?string $buttonUrl, array $footer): string
    {
        $parts = [$heading, ...$paragraphs];

        if ($buttonLabel !== null && $buttonUrl !== null) {
            $parts[] = $buttonLabel . ': ' . $buttonUrl;
        }

        return implode("\n\n", [...$parts, ...$footer]);
    }
}
