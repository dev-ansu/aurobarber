<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\UsesTenantSchema;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientSubscription extends Model
{
    use HasFactory;
    use UsesTenantSchema;

    protected $fillable = [
        'barbershop_id',
        'barbershop_client_id',
        'club_plan_id',
        'status',
        'started_at',
        'expires_at',
        'last_paid_at',
        'payment_method',
        'notes',
    ];

    protected $casts = [
        'started_at' => 'date',
        'expires_at' => 'date',
        'last_paid_at' => 'datetime',
    ];

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(BarbershopClient::class, 'barbershop_client_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(ClubPlan::class, 'club_plan_id');
    }

    public function isCurrentlyActive(): bool
    {
        return $this->status === 'active'
            && $this->expires_at !== null
            && $this->expires_at->endOfDay()->gte(now());
    }

    public function usedVisitsInCurrentCycle(): int
    {
        $cycleDays = max(1, (int) ($this->plan?->billing_cycle_days ?: 30));
        $cycleStart = $this->expires_at
            ? $this->expires_at->copy()->subDays($cycleDays)->startOfDay()
            : now()->startOfMonth();

        return Appointment::query()
            ->where('barbershop_id', $this->barbershop_id)
            ->where('client_subscription_id', $this->id)
            ->where('covered_by_club', true)
            ->where('status', 'completed')
            ->where('paid_at', '>=', $cycleStart)
            ->count();
    }

    public function hasRemainingQuota(): bool
    {
        $limit = $this->plan?->monthly_limit;
        if ($limit === null || $limit <= 0) {
            return true;
        }

        return $this->usedVisitsInCurrentCycle() < $limit;
    }

    /**
     * Busca assinatura ativa do clube para o telefone de um agendamento.
     */
    public static function findActiveForAppointment(Appointment $appointment): ?self
    {
        if (empty($appointment->client_phone_hash)) {
            return null;
        }

        $client = BarbershopClient::query()
            ->where('barbershop_id', $appointment->barbershop_id)
            ->where('phone_hash', $appointment->client_phone_hash)
            ->first();

        if (! $client) {
            return null;
        }

        $subscription = self::query()
            ->with('plan')
            ->where('barbershop_id', $appointment->barbershop_id)
            ->where('barbershop_client_id', $client->id)
            ->where('status', 'active')
            ->whereDate('expires_at', '>=', now()->toDateString())
            ->orderByDesc('expires_at')
            ->first();

        if (! $subscription || ! $subscription->plan || ! $subscription->plan->is_active) {
            return null;
        }

        $serviceIds = $appointment->services()->pluck('services.id')->all();
        if ($serviceIds === [] && $appointment->service_id) {
            $serviceIds = [(int) $appointment->service_id];
        }

        if (! $subscription->plan->coversServices($serviceIds)) {
            return null;
        }

        if (! $subscription->hasRemainingQuota()) {
            return null;
        }

        return $subscription;
    }
}
