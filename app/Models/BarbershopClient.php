<?php

namespace App\Models;

use App\Models\Concerns\UsesTenantSchema;
use App\Services\SensitiveClientData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarbershopClient extends Model
{
    use HasFactory;
    use UsesTenantSchema;

    protected $fillable = [
        'barbershop_id',
        'name',
        'phone',
        'phone_hash',
        'birth_date',
        'notes',
        'loyalty_stamps',
        'loyalty_rewards_redeemed',
        'total_visits',
        'total_spent',
        'last_visit_at',
        'last_retention_contact_at',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'total_spent' => 'decimal:2',
        'last_visit_at' => 'datetime',
        'last_retention_contact_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (BarbershopClient $client): void {
            $plainPhone = $client->phone;
            $client->phone_hash = SensitiveClientData::phoneHash($plainPhone);

            if (! SensitiveClientData::isEncrypted($client->getRawOriginal('phone'))) {
                $client->phone = SensitiveClientData::encrypt($plainPhone);
            }
        });
    }

    public function getPhoneAttribute(?string $value): ?string
    {
        return SensitiveClientData::decrypt($value);
    }

    public function setPhoneAttribute(?string $value): void
    {
        $plain = SensitiveClientData::decrypt($value);
        $this->attributes['phone'] = SensitiveClientData::encrypt($plain);
        $this->attributes['phone_hash'] = SensitiveClientData::phoneHash($plain);
    }

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }

    public function daysSinceLastVisit(): ?int
    {
        if (! $this->last_visit_at) {
            return null;
        }

        return (int) $this->last_visit_at->startOfDay()->diffInDays(now()->startOfDay());
    }

    public static function findForAppointment(Appointment $appointment): ?self
    {
        $phoneHash = $appointment->client_phone_hash ?: SensitiveClientData::phoneHash($appointment->client_phone);
        if (blank($phoneHash) || ! $appointment->barbershop_id) {
            return null;
        }

        return static::query()
            ->where('barbershop_id', $appointment->barbershop_id)
            ->where('phone_hash', $phoneHash)
            ->orderBy('id')
            ->first();
    }

    public function isEligibleForLoyaltyReward(?Barbershop $barbershop = null): bool
    {
        $shop = $barbershop ?? $this->barbershop;
        if (! $shop || ! $shop->loyalty_enabled) {
            return false;
        }

        $target = max(1, (int) ($shop->loyalty_target_cuts ?: 10));

        return (int) ($this->loyalty_stamps ?? 0) >= $target;
    }
}
