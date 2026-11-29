<?php

namespace App\Models;

use App\Models\Concerns\UsesTenantSchema;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashMovement extends Model
{
    use HasFactory;
    use UsesTenantSchema;

    protected $fillable = [
        'barbershop_id',
        'user_id',
        'type',
        'amount',
        'description',
        'date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'date' => 'date',
    ];

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'opening' => 'Fundo de Troco (Abertura)',
            'inflow' => 'Suprimento (Entrada)',
            'outflow' => 'Sangria (Retirada)',
            default => ucfirst($this->type),
        };
    }
}
