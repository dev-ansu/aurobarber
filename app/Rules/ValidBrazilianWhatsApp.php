<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Barbershop;
use App\Services\EvolutionApiService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidBrazilianWhatsApp implements ValidationRule
{
    /** @var array<int, string> */
    private const VALID_DDDS = [
        '11', '12', '13', '14', '15', '16', '17', '18', '19',
        '21', '22', '24', '27', '28',
        '31', '32', '33', '34', '35', '37', '38',
        '41', '42', '43', '44', '45', '46', '47', '48', '49',
        '51', '53', '54', '55',
        '61', '62', '63', '64', '65', '66', '67', '68', '69',
        '71', '73', '74', '75', '77', '79',
        '81', '82', '83', '84', '85', '86', '87', '88', '89',
        '91', '92', '93', '94', '95', '96', '97', '98', '99',
    ];

    public function __construct(
        private readonly bool $checkUnique = true,
        private readonly bool $checkEvolution = true,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = preg_replace('/\D/', '', (string) $value) ?? '';

        if (str_starts_with($digits, '55') && in_array(strlen($digits), [12, 13], true)) {
            $digits = substr($digits, 2);
        }

        if (! in_array(strlen($digits), [10, 11], true)) {
            $fail('Informe um WhatsApp válido com DDD (ex: (85) 99999-9999).');

            return;
        }

        $ddd = substr($digits, 0, 2);
        $local = substr($digits, 2);

        if (! in_array($ddd, self::VALID_DDDS, true)) {
            $fail('O DDD informado não é válido no Brasil.');

            return;
        }

        if (strlen($digits) === 11 && ($local[0] !== '9' || in_array($local[1], ['0', '1'], true))) {
            $fail('Informe um número de celular válido com 9 dígitos após o DDD.');

            return;
        }

        if ($this->isObviouslyFake($local)) {
            $fail('Informe um número de WhatsApp real.');

            return;
        }

        if ($this->checkUnique) {
            $alreadyUsed = Barbershop::query()
                ->whereNotNull('whatsapp')
                ->pluck('whatsapp')
                ->contains(function (?string $existing) use ($digits): bool {
                    $clean = preg_replace('/\D/', '', (string) $existing) ?? '';
                    if (str_starts_with($clean, '55') && in_array(strlen($clean), [12, 13], true)) {
                        $clean = substr($clean, 2);
                    }

                    return $clean === $digits;
                });

            if ($alreadyUsed) {
                $fail('Este número de WhatsApp já está vinculado a uma barbearia cadastrada.');

                return;
            }
        }

        if ($this->checkEvolution) {
            $evolution = app(EvolutionApiService::class);
            $systemInstance = $evolution->resolveSystemInstance();
            if ($systemInstance !== null) {
                $exists = $evolution->checkWhatsAppNumber($systemInstance, $digits);
                if ($exists === false) {
                    $fail('Este número não possui conta ativa no WhatsApp. Verifique e tente novamente.');
                }
            }
        }
    }

    private function isObviouslyFake(string $local): bool
    {
        // Todos os dígitos iguais (ex: 999999999)
        if (preg_match('/^(\d)\1+$/', $local) === 1) {
            return true;
        }

        // Após o 9 inicial, todos iguais (ex: 988888888 ou 900000000)
        if (strlen($local) === 9 && preg_match('/^9(\d)\1{7}$/', $local) === 1) {
            return true;
        }

        $sequential = ['12345678', '912345678', '987654321', '87654321', '012345678'];

        return in_array($local, $sequential, true);
    }
}
