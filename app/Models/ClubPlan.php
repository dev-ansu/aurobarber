<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\UsesTenantSchema;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClubPlan extends Model
{
    use HasFactory;
    use UsesTenantSchema;

    protected $fillable = [
        'barbershop_id',
        'name',
        'description',
        'monthly_price',
        'billing_cycle_days',
        'monthly_limit',
        'included_service_ids',
        'commission_service_value',
        'is_active',
    ];

    protected $casts = [
        'monthly_price' => 'decimal:2',
        'billing_cycle_days' => 'integer',
        'monthly_limit' => 'integer',
        'included_service_ids' => 'array',
        'commission_service_value' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(ClientSubscription::class);
    }

    /**
     * Verifica se o plano cobre um determinado conjunto de serviços.
     *
     * @param  array<int, int>  $serviceIds
     */
    public function coversServices(array $serviceIds): bool
    {
        $included = array_values(array_filter(array_map('intval', (array) ($this->included_service_ids ?? []))));

        // Se nenhum serviço específico foi marcado, o plano cobre todos os serviços da barbearia
        if ($included === []) {
            return true;
        }

        if ($serviceIds === []) {
            return true;
        }

        foreach ($serviceIds as $id) {
            if (! in_array((int) $id, $included, true)) {
                return false;
            }
        }

        return true;
    }

    public function getLimitLabelAttribute(): string
    {
        return $this->monthly_limit ? "Até {$this->monthly_limit} atendimento(s)/ciclo" : 'Ilimitado';
    }
}
