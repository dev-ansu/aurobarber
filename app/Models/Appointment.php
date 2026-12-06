<?php

namespace App\Models;

use App\Models\Concerns\UsesTenantSchema;
use App\Services\SensitiveClientData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Appointment extends Model
{
    use HasFactory;
    use UsesTenantSchema;

    protected $fillable = [
        'barbershop_id',
        'client_subscription_id',
        'covered_by_club',
        'professional_id',
        'service_id',
        'client_name',
        'client_phone',
        'client_email',
        'scheduled_at',
        'ends_at',
        'status',
        'is_blocked_slot',
        'block_group_id',
        'service_price',
        'products_total',
        'tab_product_ids',
        'loyalty_redeemed',
        'commission_rate',
        'commission_amount',
        'payment_method',
        'payment_details',
        'payment_status',
        'paid_at',
        'commission_status',
        'commission_payout_id',
        'commission_paid_at',
        'notes',
        'public_token',
        'confirmation_sent_at',
        'reminder_sent_at',
        'rating_sent_at',
        'rating',
        'rating_comment',
        'rated_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'ends_at' => 'datetime',
        'paid_at' => 'datetime',
        'commission_paid_at' => 'datetime',
        'confirmation_sent_at' => 'datetime',
        'reminder_sent_at' => 'datetime',
        'rating_sent_at' => 'datetime',
        'rated_at' => 'datetime',
        'payment_details' => 'array',
        'is_blocked_slot' => 'boolean',
        'covered_by_club' => 'boolean',
        'loyalty_redeemed' => 'boolean',
        'tab_product_ids' => 'array',
        'service_price' => 'decimal:2',
        'products_total' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Appointment $appointment): void {
            if (! $appointment->is_blocked_slot && empty($appointment->public_token)) {
                $appointment->public_token = Str::random(40);
            }
        });

        static::saving(function (Appointment $appointment): void {
            $plainPhone = $appointment->client_phone;
            $plainEmail = $appointment->client_email;
            $appointment->client_phone_hash = SensitiveClientData::phoneHash($plainPhone);
            $appointment->client_email_hash = SensitiveClientData::emailHash($plainEmail);

            if (! SensitiveClientData::isEncrypted($appointment->getRawOriginal('client_phone'))) {
                $appointment->client_phone = SensitiveClientData::encrypt($plainPhone);
            }

            if (! SensitiveClientData::isEncrypted($appointment->getRawOriginal('client_email'))) {
                $appointment->client_email = SensitiveClientData::encrypt($plainEmail);
            }
        });

        static::saved(function (Appointment $appointment) {
            if ($appointment->is_blocked_slot || empty($appointment->client_phone) || empty($appointment->barbershop_id)) {
                return;
            }

            $cleanPhone = preg_replace('/\D/', '', $appointment->client_phone);
            if (strlen($cleanPhone) < 8) {
                return;
            }

            $phoneHash = $appointment->client_phone_hash ?: SensitiveClientData::phoneHash($cleanPhone);
            if (empty($phoneHash)) {
                return;
            }

            $client = BarbershopClient::query()
                ->where('barbershop_id', $appointment->barbershop_id)
                ->where('phone_hash', $phoneHash)
                ->orderBy('id')
                ->first();

            // Fallback para registros legados salvos sem phone_hash: reutiliza e corrige o hash em vez de duplicar
            if (! $client) {
                $client = BarbershopClient::query()
                    ->where('barbershop_id', $appointment->barbershop_id)
                    ->whereNull('phone_hash')
                    ->orderBy('id')
                    ->get()
                    ->first(fn (BarbershopClient $candidate): bool => SensitiveClientData::phoneHash($candidate->phone) === $phoneHash);
            }

            if (! $client) {
                $client = new BarbershopClient([
                    'barbershop_id' => $appointment->barbershop_id,
                ]);
            }

            $client->phone = $cleanPhone;
            $client->phone_hash = $phoneHash;
            $client->name = ($client->exists && filled($client->name))
                ? $client->name
                : ($appointment->client_name ?: 'Cliente');

            // Recalcula métricas baseadas nos agendamentos concluídos
            $completedQuery = static::where('barbershop_id', $appointment->barbershop_id)
                ->where('is_blocked_slot', false)
                ->where('status', 'completed')
                ->where('client_phone_hash', $phoneHash);

            $completedCount = (int) $completedQuery->count();
            $earnedStampsCount = (int) (clone $completedQuery)
                ->where(fn ($q) => $q->whereNull('loyalty_redeemed')->orWhere('loyalty_redeemed', false))
                ->count();
            $totalServiceSpent = (float) $completedQuery->sum('service_price');
            $totalProductsSpent = (float) $completedQuery->sum('products_total');
            $lastVisit = $completedQuery->max('scheduled_at');

            $targetCuts = (int) ($appointment->barbershop?->loyalty_target_cuts ?: 10);
            $redeemed = (int) ($client->loyalty_rewards_redeemed ?? 0);
            $availableStamps = max(0, $earnedStampsCount - ($redeemed * $targetCuts));

            $client->total_visits = $completedCount;
            $client->total_spent = $totalServiceSpent + $totalProductsSpent;
            $client->loyalty_stamps = $availableStamps;
            if ($lastVisit) {
                $client->last_visit_at = $lastVisit;
            }
            $client->saveQuietly();
        });
    }

    public function getClientPhoneAttribute(?string $value): ?string
    {
        return SensitiveClientData::decrypt($value);
    }

    public function setClientPhoneAttribute(?string $value): void
    {
        $this->attributes['client_phone'] = SensitiveClientData::encrypt($value);
    }

    public function getClientEmailAttribute(?string $value): ?string
    {
        return SensitiveClientData::decrypt($value);
    }

    public function setClientEmailAttribute(?string $value): void
    {
        $this->attributes['client_email'] = SensitiveClientData::encrypt($value);
    }

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'appointment_services')
            ->withPivot('price', 'duration_minutes')
            ->withTimestamps();
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'appointment_products')
            ->withPivot('quantity', 'unit_price', 'total_price')
            ->withTimestamps();
    }

    public function getTotalAmountAttribute(): float
    {
        return (float) $this->service_price + (float) $this->products_total;
    }

    public function commissionPayout(): BelongsTo
    {
        return $this->belongsTo(CommissionPayout::class);
    }

    public function getServicesSummaryAttribute(): string
    {
        if ($this->relationLoaded('services') && $this->services->isNotEmpty()) {
            return $this->services->pluck('name')->join(' + ');
        }

        return $this->service?->name ?? 'Serviço';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'scheduled' => 'Agendado',
            'confirmed' => 'Confirmado',
            'in_progress' => 'Em Atendimento',
            'completed' => 'Concluído',
            'cancelled' => 'Cancelado',
            'no_show' => 'Não Compareceu',
            default => ucfirst($this->status),
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'scheduled' => 'warning',
            'confirmed' => 'info',
            'in_progress' => 'primary',
            'completed' => 'success',
            'cancelled' => 'danger',
            'no_show' => 'gray',
            default => 'gray',
        };
    }
}
