@php
    $tenant = filament()->getTenant();
@endphp

@if ($tenant instanceof \App\Models\Barbershop && $tenant->isDemo())
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-500/35 bg-amber-500/10 px-4 py-3 text-xs sm:text-sm text-amber-200">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex h-2 w-2 rounded-full bg-amber-400 shrink-0"></span>
            <p>
                <strong class="text-amber-300">Modo Demonstração:</strong>
                os dados são resetados automaticamente a cada {{ config('demo.reset_interval_hours', 3) }}h e disparos reais de WhatsApp estão desativados.
            </p>
        </div>

        <a
            href="{{ route('trial.signup.show') }}"
            target="_blank"
            class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-bold text-slate-950 hover:bg-amber-400 transition shrink-0"
        >
            Testar grátis 14 dias &rarr;
        </a>
    </div>
@endif
