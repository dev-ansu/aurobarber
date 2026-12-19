<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\UsesTenantSchema;
use App\Services\SensitiveClientData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaitlistEntry extends Model
{
    use HasFactory;
    use UsesTenantSchema;

    protected $fillable = [
        'barbershop_id',
        'professional_id',
        'service_id',
        'desired_date',
        'preferred_period',
        'client_name',
        'client_phone',
        'client_phone_hash',
        'status',
        'notified_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'desired_date' => 'date',
            'notified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (WaitlistEntry $entry): void {
            $plainPhone = $entry->client_phone;
            $entry->client_phone_hash = SensitiveClientData::phoneHash($plainPhone);

            if (! SensitiveClientData::isEncrypted($entry->getRawOriginal('client_phone'))) {
                $entry->client_phone = SensitiveClientData::encrypt($plainPhone);
            }
        });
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

    public function getClientPhoneAttribute(?string $value): ?string
    {
        return SensitiveClientData::decrypt($value);
    }

    public function setClientPhoneAttribute(?string $value): void
    {
        $this->attributes['client_phone'] = SensitiveClientData::encrypt($value);
    }

    public function maskedPhone(): string
    {
        return SensitiveClientData::maskPhone($this->client_phone);
    }

    public function periodLabel(): string
    {
        return match ($this->preferred_period) {
            'morning' => 'Manhã',
            'afternoon' => 'Tarde',
            'evening' => 'Noite',
            default => 'Qualquer horário',
        };
    }
}
