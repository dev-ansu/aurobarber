<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Appointment;
use App\Models\Barbershop;
use App\Services\TenantService;
use App\Services\WhatsAppNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendAppointmentWhatsAppJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public readonly int $barbershopId,
        public readonly int $appointmentId,
        public readonly string $type,
        public readonly ?string $schemaName = null,
    ) {}

    public function handle(TenantService $tenantService, WhatsAppNotificationService $notificationService): void
    {
        $barbershop = Barbershop::query()
            ->with('saasPlan')
            ->find($this->barbershopId);

        if (! $barbershop || ! (bool) $barbershop->is_active) {
            return;
        }

        $targetSchema = $this->schemaName ?: $barbershop->schema_name;

        try {
            if (! empty($targetSchema)) {
                $tenantService->switchToTenant($targetSchema);
            }

            $appointment = Appointment::query()
                ->where('barbershop_id', $barbershop->id)
                ->find($this->appointmentId);

            if (! $appointment) {
                return;
            }

            if ($this->type !== WhatsAppNotificationService::TYPE_RATING
                && in_array($appointment->status, ['cancelled', 'no_show'], true)) {
                return;
            }

            $notificationService->sendAppointmentMessage($barbershop, $appointment, $this->type);
        } finally {
            if (! empty($targetSchema)) {
                $tenantService->switchToPublic();
            }
        }
    }
}
