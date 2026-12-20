<x-filament-widgets::widget>
    @if ($tenant)
        <div
            x-data="{
                copied: false,
                async sharePublicLink() {
                    const url = @js($publicUrl);
                    const name = @js($tenant->name);
                    if (navigator.share) {
                        try {
                            await navigator.share({
                                title: name + ' • Agendamento Online',
                                text: 'Agende seu horário na ' + name + ':',
                                url: url,
                            });
                            return;
                        } catch (e) {
                            if (e && e.name === 'AbortError') return;
                        }
                    }
                    try {
                        await navigator.clipboard.writeText(url);
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2200);
                    } catch (e) {}
                }
            }"
            class="overflow-hidden rounded-2xl border border-gray-200/90 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900 sm:p-5"
        >
            {{-- Cabeçalho compacto estilo App Nativo --}}
            <div class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <img
                        src="{{ $logoUrl }}"
                        alt="{{ $tenant->name }}"
                        class="h-11 w-11 shrink-0 rounded-2xl object-cover ring-1 ring-gray-950/10 dark:ring-white/15"
                    />
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-gray-500 dark:text-gray-400">
                            {{ $todayLabel }}
                        </p>
                        <h2 class="truncate text-base font-bold tracking-tight text-gray-950 dark:text-white sm:text-lg">
                            {{ $greeting }}{{ $firstName ? ', '.$firstName : '' }}
                        </h2>
                        <p class="truncate text-xs font-medium text-primary-600 dark:text-primary-400">
                            {{ $tenant->name }}
                        </p>
                    </div>
                </div>

                @if ($scheduleUrl)
                    <a
                        href="{{ $scheduleUrl }}"
                        wire:navigate
                        class="auro-quick-tile inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-primary-500 px-3.5 py-2.5 text-xs font-bold text-slate-950 shadow-sm shadow-primary-500/25 transition hover:bg-primary-400 active:scale-95 sm:text-sm"
                    >
                        <x-filament::icon icon="heroicon-m-calendar-days" class="h-4 w-4 shrink-0" />
                        <span>Agenda</span>
                    </a>
                @endif
            </div>

            {{-- Grade de atalhos rápidos 2x2 no celular / 4 colunas no desktop --}}
            @if (count($actions) > 0)
                <div class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-3">
                    @foreach ($actions as $action)
                        @php
                            $toneClasses = match ($action['tone']) {
                                'amber' => 'bg-amber-500/12 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400',
                                'emerald' => 'bg-emerald-500/12 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400',
                                'sky' => 'bg-sky-500/12 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400',
                                'violet' => 'bg-violet-500/12 text-violet-600 dark:bg-violet-500/15 dark:text-violet-400',
                                default => 'bg-gray-500/12 text-gray-600 dark:bg-white/10 dark:text-gray-300',
                            };
                        @endphp

                        @if (($action['action'] ?? null) === 'share')
                            <button
                                type="button"
                                @click="sharePublicLink()"
                                class="auro-quick-tile group flex items-center gap-2.5 rounded-xl border border-gray-200/80 bg-gray-50/70 p-3 text-left transition hover:border-primary-500/40 hover:bg-gray-50 active:scale-[0.97] dark:border-white/10 dark:bg-white/[0.03] dark:hover:bg-white/[0.06]"
                            >
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $toneClasses }}">
                                    <x-filament::icon :icon="$action['icon']" class="h-5 w-5" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-xs font-bold text-gray-900 dark:text-white" x-text="copied ? 'Link copiado!' : @js($action['label'])"></span>
                                    <span class="block truncate text-[11px] text-gray-500 dark:text-gray-400">{{ $action['subtitle'] }}</span>
                                </span>
                            </button>
                        @else
                            <a
                                href="{{ $action['url'] }}"
                                @if ($action['navigate']) wire:navigate @endif
                                class="auro-quick-tile group flex items-center gap-2.5 rounded-xl border border-gray-200/80 bg-gray-50/70 p-3 text-left transition hover:border-primary-500/40 hover:bg-gray-50 active:scale-[0.97] dark:border-white/10 dark:bg-white/[0.03] dark:hover:bg-white/[0.06]"
                            >
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $toneClasses }}">
                                    <x-filament::icon :icon="$action['icon']" class="h-5 w-5" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-xs font-bold text-gray-900 dark:text-white">{{ $action['label'] }}</span>
                                    <span class="block truncate text-[11px] text-gray-500 dark:text-gray-400">{{ $action['subtitle'] }}</span>
                                </span>
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</x-filament-widgets::widget>
