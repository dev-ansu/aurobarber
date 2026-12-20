<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\UsesPublicSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SaasSatisfactionSurvey extends Model
{
    use UsesPublicSchema;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ANSWERED = 'answered';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    protected $table = 'saas_satisfaction_surveys';

    protected $fillable = [
        'barbershop_id',
        'token',
        'title',
        'respondent_name',
        'respondent_role',
        'barbershop_name',
        'city',
        'rating',
        'comment',
        'allow_public_display',
        'status',
        'is_featured',
        'answered_at',
        'published_at',
        'expires_at',
    ];

    protected $casts = [
        'rating' => 'integer',
        'allow_public_display' => 'boolean',
        'is_featured' => 'boolean',
        'answered_at' => 'datetime',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $survey): void {
            if (empty($survey->token)) {
                $survey->token = Str::random(40);
            }

            if (empty($survey->title)) {
                $survey->title = 'Como está sua experiência com o AuroBarber?';
            }

            if (empty($survey->status)) {
                $survey->status = self::STATUS_PENDING;
            }
        });
    }

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }

    public function scopePublishedForLanding(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->where('allow_public_display', true)
            ->whereNotNull('rating')
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isAnswered(): bool
    {
        return $this->answered_at !== null || in_array($this->status, [self::STATUS_ANSWERED, self::STATUS_PUBLISHED, self::STATUS_ARCHIVED], true);
    }

    public function canBePublished(): bool
    {
        return $this->isAnswered()
            && $this->allow_public_display
            && $this->rating !== null
            && $this->status !== self::STATUS_PUBLISHED;
    }

    public function publicSurveyUrl(): string
    {
        $baseUrl = rtrim((string) config('app.url', url('/')), '/');

        return $baseUrl.'/avaliar-aurobarber/'.$this->token;
    }

    public function whatsappInviteUrl(): ?string
    {
        $phone = $this->barbershop?->formatted_whatsapp;
        if (empty($phone)) {
            return null;
        }

        $name = trim((string) ($this->respondent_name ?: $this->barbershop?->name ?: 'tudo bem'));
        $msg = "Olá, {$name}! 💈 Tudo bem?\n\n"
            .'Sua opinião é muito importante para continuarmos evoluindo o *AuroBarber*. '
            ."Pode responder rapidinho (leva 15 segundos) como está sendo sua experiência?\n\n"
            .$this->publicSurveyUrl();

        return 'https://api.whatsapp.com/send?phone='.$phone.'&text='.urlencode($msg);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Aguardando',
            self::STATUS_ANSWERED => 'Respondida',
            self::STATUS_PUBLISHED => 'Publicada',
            self::STATUS_ARCHIVED => 'Arquivada',
            default => ucfirst((string) $this->status),
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'warning',
            self::STATUS_ANSWERED => 'info',
            self::STATUS_PUBLISHED => 'success',
            default => 'gray',
        };
    }

    public function resolvedLogoUrl(): ?string
    {
        $logo = $this->barbershop?->logo_url;
        if (empty($logo)) {
            return null;
        }

        return str_starts_with($logo, 'http') ? $logo : asset('storage/'.$logo);
    }
}
