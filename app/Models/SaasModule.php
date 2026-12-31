<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\UsesPublicSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaasModule extends Model
{
    use UsesPublicSchema;

    public const CODE_WHATSAPP = 'whatsapp';

    protected $table = 'saas_modules';

    protected $fillable = [
        'code',
        'name',
        'description',
        'monthly_price',
        'is_active',
    ];

    protected $casts = [
        'monthly_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function barbershopModules(): HasMany
    {
        return $this->hasMany(BarbershopModule::class, 'saas_module_id');
    }

    public static function whatsapp(): ?self
    {
        return static::query()->where('code', self::CODE_WHATSAPP)->first();
    }
}
