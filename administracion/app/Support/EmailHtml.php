<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * HTML de los correos de novedades: se limpia lo que produce el editor (Jodit)
 * y se reemplazan las variables de personalización por destinatario.
 */
final class EmailHtml
{
    public const MAX_LENGTH = 200000;

    /** Variables disponibles en asunto y cuerpo. */
    public const VARIABLES = [
        '{primer_nombre}' => 'Primer nombre del propietario (si no está registrado: «equipo de» + empresa)',
        '{nombre}' => 'Nombre completo del propietario',
        '{empresa}' => 'Empresa(s) del propietario',
        '{correo}' => 'Correo del propietario',
    ];

    private static ?HtmlSanitizer $sanitizer = null;

    public static function sanitize(?string $html): string
    {
        self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig())
                ->allowSafeElements()
                ->allowAttribute('style', '*')
                ->allowAttribute('align', ['p', 'div', 'td', 'th', 'table', 'img', 'h1', 'h2', 'h3', 'h4'])
                ->allowAttribute('width', ['img', 'table', 'td', 'th', 'col'])
                ->allowAttribute('height', ['img', 'td', 'th'])
                ->allowAttribute('target', 'a')
                ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
                ->allowMediaSchemes(['https', 'http'])
                ->allowRelativeLinks(false)
                ->allowRelativeMedias(false)
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->withMaxInputLength(self::MAX_LENGTH)
        );

        return trim(self::$sanitizer->sanitize((string) $html));
    }

    /** Indica si el HTML tiene contenido visible (texto o imágenes). */
    public static function hasContent(?string $html): bool
    {
        $html = (string) $html;

        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\u{A0}") !== ''
            || stripos($html, '<img') !== false;
    }

    /** @param  array{name?: ?string, email?: ?string, companies?: array<int, string>}  $recipient */
    public static function personalize(string $text, array $recipient, bool $escape = true): string
    {
        $values = [
            '{primer_nombre}' => self::greetingName($recipient),
            '{nombre}' => (string) ($recipient['name'] ?? ''),
            '{empresa}' => implode(', ', $recipient['companies'] ?? []),
            '{correo}' => (string) ($recipient['email'] ?? ''),
        ];

        if ($escape) {
            $values = array_map(fn (string $value) => e($value), $values);
        }

        return strtr($text, $values);
    }

    /**
     * Nombre para el saludo: el primer nombre del propietario con mayúscula inicial
     * («nadia romero» → «Nadia»). Si no hay nombre o es uno genérico como
     * «Administrador Libimar», se saluda al equipo de la empresa.
     */
    public static function greetingName(array $recipient): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', (string) ($recipient['name'] ?? '')));
        $first = $name === '' ? '' : explode(' ', $name)[0];
        $generic = ['administrador', 'administradora', 'admin', 'propietario', 'propietaria', 'gerente', 'usuario', 'dueño', 'dueña'];

        if ($first !== '' && ! in_array(mb_strtolower($first), $generic, true) && preg_match('/^\p{L}[\p{L}\'-]*$/u', $first)) {
            return mb_convert_case(mb_strtolower($first), MB_CASE_TITLE);
        }

        $companies = array_values(array_filter($recipient['companies'] ?? []));

        return $companies === [] ? 'equipo' : 'equipo de '.implode(', ', $companies);
    }

    public static function toText(string $html): string
    {
        $html = preg_replace('#<a\s[^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', '$2 ($1)', $html) ?? $html;
        $html = preg_replace('#<li[^>]*>#i', '- ', $html) ?? $html;
        $html = preg_replace('#<br\s*/?>#i', "\n", $html) ?? $html;
        $html = preg_replace('#</(p|div|h[1-6]|li|tr|table|blockquote)>#i', "$0\n", $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+\n/", "\n", $text) ?? $text;

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
    }
}
