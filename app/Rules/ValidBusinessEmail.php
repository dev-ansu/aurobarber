<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidBusinessEmail implements ValidationRule
{
    /** @var array<int, string> */
    public const DISPOSABLE_DOMAINS = [
        '10minutemail.com',
        '10minutemail.net',
        '20minutemail.com',
        'anonymbox.com',
        'burnermail.io',
        'byom.de',
        'crazymailing.com',
        'discard.email',
        'dispostable.com',
        'dropmail.me',
        'emailfake.com',
        'emailondeck.com',
        'fakeinbox.com',
        'fakemail.net',
        'generator.email',
        'getairmail.com',
        'getnada.com',
        'guerrillamail.biz',
        'guerrillamail.com',
        'guerrillamail.de',
        'guerrillamail.net',
        'guerrillamail.org',
        'guerrillamailblock.com',
        'harakirimail.com',
        'inboxbear.com',
        'jetable.org',
        'mail-temporaire.fr',
        'mailcatch.com',
        'maildrop.cc',
        'mailexpire.com',
        'mailinator.com',
        'mailinator.net',
        'mailnesia.com',
        'mailnull.com',
        'mailsac.com',
        'mailtemp.net',
        'mintemail.com',
        'moakt.com',
        'mohmal.com',
        'mytemp.email',
        'nada.email',
        'sharklasers.com',
        'spam4.me',
        'spamgourmet.com',
        'temp-mail.io',
        'temp-mail.org',
        'tempail.com',
        'tempemail.net',
        'tempinbox.com',
        'tempmail.com',
        'tempmail.net',
        'tempmailo.com',
        'tempr.email',
        'throwawaymail.com',
        'tmpmail.net',
        'tmpmail.org',
        'trashmail.com',
        'trashmail.net',
        'wegwerfmail.de',
        'yopmail.com',
        'yopmail.fr',
        'yopmail.net',
    ];

    public function __construct(
        private readonly bool $checkDns = true,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! str_contains($value, '@')) {
            $fail('Informe um endereço de e-mail válido.');

            return;
        }

        $domain = strtolower(trim((string) substr(strrchr($value, '@') ?: '', 1)));
        if ($domain === '' || ! str_contains($domain, '.')) {
            $fail('Informe um domínio de e-mail válido.');

            return;
        }

        foreach (self::DISPOSABLE_DOMAINS as $blocked) {
            if ($domain === $blocked || str_ends_with($domain, '.'.$blocked)) {
                $fail('E-mails temporários ou descartáveis não são permitidos. Use um e-mail real.');

                return;
            }
        }

        if ($this->checkDns && ! app()->runningUnitTests() && ! app()->environment('testing')) {
            $hasRecords = @checkdnsrr($domain, 'MX') || @checkdnsrr($domain, 'A');
            if (! $hasRecords) {
                $fail('Não foi possível validar o domínio deste e-mail. Verifique se foi digitado corretamente.');
            }
        }
    }
}
