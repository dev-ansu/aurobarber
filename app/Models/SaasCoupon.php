<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\UsesPublicSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaasCoupon extends Model
{
    use UsesPublicSchema;

    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    public const TYPE_TRIAL_DAYS = 'trial_days';

    protected $table = 'saas_coupons';

    protected $fillable = [
        'code',
        'name',
        'description',
        'discount_type',
        'discount_value',
        'duration_months',
        'max_uses',
        'uses_count',
        'valid_from',
        'valid_until',
        'is_active',
        'saas_plan_id',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'duration_months' => 'integer',
            'max_uses' => 'integer',
            'uses_count' => 'integer',
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $coupon): void {
            $coupon->code = strtoupper(preg_replace('/\s+/', '', trim((string) $coupon->code)) ?? '');
        });
    }

    public function saasPlan(): BelongsTo
    {
        return $this->belongsTo(SaasPlan::class);
    }

    public function isValidNow(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->valid_from !== null && $this->valid_from->isFuture()) {
            return false;
        }

        if ($this->valid_until !== null && $this->valid_until->isPast()) {
            return false;
        }

        if ($this->max_uses !== null && $this->uses_count >= $this->max_uses) {
            return false;
        }

        return true;
    }

    public function calculateDiscountedPrice(float $basePrice): float
    {
        $basePrice = max(0.0, $basePrice);

        return match ($this->discount_type) {
            self::TYPE_PERCENT => round(max(0.0, $basePrice * (1 - min(100.0, max(0.0, (float) $this->discount_value)) / 100)), 2),
            self::TYPE_FIXED => round(max(0.0, $basePrice - max(0.0, (float) $this->discount_value)), 2),
            default => $basePrice,
        };
    }

    public function formattedBenefit(): string
    {
        return match ($this->discount_type) {
            self::TYPE_PERCENT => rtrim(rtrim(number_format((float) $this->discount_value, 2, ',', '.'), '0'), ',').'% OFF',
            self::TYPE_FIXED => 'R$ '.number_format((float) $this->discount_value, 2, ',', '.').' OFF',
            self::TYPE_TRIAL_DAYS => '+'.(int) $this->discount_value.' dias grátis',
            default => (string) $this->discount_value,
        };
    }

    public function applyToBarbershop(Barbershop $barbershop): string
    {
        $noteLines = [];
        $today = now()->format('d/m/Y');

        if ($this->discount_type === self::TYPE_TRIAL_DAYS) {
            $days = max(1, (int) $this->discount_value);
            $baseDate = ($barbershop->license_expires_at && $barbershop->license_expires_at->isFuture())
                ? $barbershop->license_expires_at->copy()
                : now();
            $barbershop->license_expires_at = $baseDate->addDays($days)->endOfDay();
            $noteLines[] = "[{$today}] Cupom {$this->code} aplicado: +{$days} dias (novo vencimento {$barbershop->license_expires_at->format('d/m/Y')}).";
            $summary = "Vencimento estendido em +{$days} dias (para {$barbershop->license_expires_at->format('d/m/Y')}).";
        } else {
            $originalPrice = (float) ($barbershop->monthly_price ?: ($barbershop->saasPlan?->monthly_price ?? 0));
            $newPrice = $this->calculateDiscountedPrice($originalPrice);
            $barbershop->monthly_price = $newPrice;
            $durationText = $this->duration_months ? " por {$this->duration_months} mês(es)" : '';
            $noteLines[] = "[{$today}] Cupom {$this->code} ({$this->formattedBenefit()}{$durationText}) aplicado: mensalidade de R$ ".number_format($originalPrice, 2, ',', '.').' para R$ '.number_format($newPrice, 2, ',', '.').'.';
            $summary = 'Mensalidade ajustada para R$ '.number_format($newPrice, 2, ',', '.')." ({$this->formattedBenefit()}).";
        }

        $existingNotes = trim((string) ($barbershop->license_notes ?? ''));
        $barbershop->license_notes = trim($existingNotes."\n".implode("\n", $noteLines));
        $barbershop->save();

        $this->increment('uses_count');

        return $summary;
    }
}
