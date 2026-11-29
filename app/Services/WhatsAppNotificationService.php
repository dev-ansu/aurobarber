<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Appointment;
use App\Models\Barbershop;
use Illuminate\Support\Str;

class WhatsAppNotificationService
{
    public const TYPE_CONFIRMATION = 'confirmation';

    public const TYPE_REMINDER = 'reminder';

    public const TYPE_RATING = 'rating';

    public function __construct(
        private readonly EvolutionApiService $evolution,
    ) {}

    public function sendAppointmentMessage(Barbershop $barbershop, Appointment $appointment, string $type): bool
    {
        if (! $this->evolution->isConfigured()) {
            return false;
        }

        if (! $barbershop->canUseWhatsAppAutomation() || ! $barbershop->isWhatsAppConnected()) {
            return false;
        }

        if (! $this->isTypeEnabled($barbershop, $type)) {
            return false;
        }

        if ($appointment->is_blocked_slot) {
            return false;
        }

        $sentColumn = $this->sentColumnForType($type);
        if ($sentColumn === null || $appointment->{$sentColumn} !== null) {
            return false;
        }

        $clientPhone = $appointment->client_phone;
        if (empty($clientPhone)) {
            return false;
        }

        if (empty($appointment->public_token)) {
            $appointment->public_token = Str::random(40);
            $appointment->saveQuietly();
        }

        $message = $this->renderTemplate($barbershop, $appointment, $type);
        $result = $this->evolution->sendText($barbershop->whatsappInstanceName(), $clientPhone, $message);

        if (! $result['ok']) {
            return false;
        }

        $appointment->forceFill([
            $sentColumn => now(),
        ])->saveQuietly();

        return true;
    }

    public function renderTemplate(Barbershop $barbershop, Appointment $appointment, string $type): string
    {
        $appointment->loadMissing(['professional', 'service', 'services']);

        $template = match ($type) {
            self::TYPE_CONFIRMATION => $barbershop->whatsapp_confirmation_template ?: Barbershop::defaultConfirmationTemplate(),
            self::TYPE_REMINDER => $barbershop->whatsapp_reminder_template ?: Barbershop::defaultReminderTemplate(),
            self::TYPE_RATING => $barbershop->whatsapp_rating_template ?: Barbershop::defaultRatingTemplate(),
            default => Barbershop::defaultConfirmationTemplate(),
        };

        $servicesSummary = $appointment->services->isNotEmpty()
            ? $appointment->services->pluck('name')->join(' + ')
            : ($appointment->service?->name ?? 'Atendimento');

        $manageUrl = $appointment->public_token
            ? route('appointment.manage.show', ['slug' => $barbershop->slug, 'token' => $appointment->public_token])
            : url('/'.$barbershop->slug);

        $ratingUrl = $appointment->public_token
            ? route('appointment.rate.show', ['slug' => $barbershop->slug, 'token' => $appointment->public_token])
            : url('/'.$barbershop->slug);

        return strtr($template, [
            '{cliente}' => $appointment->client_name ?: 'Cliente',
            '{barbearia}' => $barbershop->name,
            '{servico}' => $servicesSummary,
            '{profissional}' => $appointment->professional?->display_name ?? 'Equipe',
            '{data}' => $appointment->scheduled_at?->format('d/m/Y') ?? '',
            '{hora}' => $appointment->scheduled_at?->format('H:i') ?? '',
            '{link}' => $manageUrl,
            '{link_avaliacao}' => $ratingUrl,
        ]);
    }

    private function isTypeEnabled(Barbershop $barbershop, string $type): bool
    {
        return match ($type) {
            self::TYPE_CONFIRMATION => (bool) $barbershop->whatsapp_send_confirmation,
            self::TYPE_REMINDER => (bool) $barbershop->whatsapp_send_reminder,
            self::TYPE_RATING => (bool) $barbershop->whatsapp_send_rating,
            default => false,
        };
    }

    private function sentColumnForType(string $type): ?string
    {
        return match ($type) {
            self::TYPE_CONFIRMATION => 'confirmation_sent_at',
            self::TYPE_REMINDER => 'reminder_sent_at',
            self::TYPE_RATING => 'rating_sent_at',
            default => null,
        };
    }
}
