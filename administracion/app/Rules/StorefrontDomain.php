<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StorefrontDomain implements ValidationRule
{
    private const RESERVED = [
        'visionatiempo.com',
        'www.visionatiempo.com',
        'administrador.visionatiempo.com',
        'admin.visionatiempo.com',
        'pos.visionatiempo.com',
        'mail.visionatiempo.com',
        'webmail.visionatiempo.com',
        'cpanel.visionatiempo.com',
        'whm.visionatiempo.com',
        'webdisk.visionatiempo.com',
        'cpcontacts.visionatiempo.com',
        'cpcalendars.visionatiempo.com',
        'autoconfig.visionatiempo.com',
        'autodiscover.visionatiempo.com',
    ];

    public function __construct(private readonly ?string $current = null) {}

    public static function normalize(string $domain): string
    {
        return rtrim(mb_strtolower(trim($domain)), '.');
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! str_contains($value, '.') ||
            ! filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || filter_var($value, FILTER_VALIDATE_IP)) {
            $fail('Escribe un dominio válido para la tienda, sin protocolo ni ruta.');

            return;
        }

        if ($value !== $this->current && in_array($value, self::RESERVED, true)) {
            $fail('Este dominio está reservado para la plataforma.');
        }
    }
}
