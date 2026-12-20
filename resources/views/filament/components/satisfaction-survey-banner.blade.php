@php
    use App\Models\SaasSatisfactionSurvey;

    $tenant = function_exists('filament') ? filament()->getTenant() : null;
    $user = auth()->user();

    $pendingSurvey = null;
    if (
        $tenant
        && $user
        && ! $tenant->isDemo()
        && ! (method_exists($user, 'isRestrictedBarber') && $user->isRestrictedBarber())
    ) {
        try {
            $pendingSurvey = SaasSatisfactionSurvey::query()
                ->where('barbershop_id', $tenant->getKey())
                ->where('status', SaasSatisfactionSurvey::STATUS_PENDING)
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->latest('id')
                ->first();
        } catch (\Throwable) {
            $pendingSurvey = null;
        }
    }
@endphp

@if ($pendingSurvey)
    @php
        $dismissKey = 'auro_survey_dismissed_'.$pendingSurvey->id;
    @endphp
    <div
        x-data="{
            visible: false,
            init() {
                const until = Number(localStorage.getItem(@js($dismissKey)) || 0);
                if (Date.now() >= until) {
                    this.visible = true;
                }
            },
            dismiss() {
                localStorage.setItem(@js($dismissKey), String(Date.now() + 24 * 60 * 60 * 1000));
                this.visible = false;
            }
        }"
        x-show="visible"
        x-cloak
        class="mb-4 rounded-2xl border border-amber-500/25 bg-amber-50/80 px-3.5 py-2.5 text-amber-950 shadow-sm dark:border-amber-500/25 dark:bg-amber-500/10 dark:text-amber-100"
    >
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex min-w-0 flex-1 items-center gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-500/20 text-base">⭐</span>
                <div class="min-w-0">
                    <p class="truncate text-xs font-bold leading-tight sm:text-sm">
                        {{ $pendingSurvey->title ?: 'Como está sua experiência com o AuroBarber?' }}
                    </p>
                    <p class="mt-0.5 truncate text-[11px] text-amber-800/80 dark:text-amber-200/75">
                        Avaliação rápida (15 segundos) — sua opinião ajuda a melhorar o sistema.
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
                <a
                    href="{{ $pendingSurvey->publicSurveyUrl() }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 rounded-xl bg-amber-500 px-3 py-1.5 text-xs font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 active:scale-95"
                >
                    <span>Avaliar agora</span>
                </a>
                <button
                    type="button"
                    @click="dismiss()"
                    title="Lembrar depois"
                    aria-label="Fechar aviso de pesquisa"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-amber-700/70 transition hover:bg-amber-500/15 hover:text-amber-950 dark:text-amber-200/70 dark:hover:text-white"
                >
                    &times;
                </button>
            </div>
        </div>
    </div>
@endif
