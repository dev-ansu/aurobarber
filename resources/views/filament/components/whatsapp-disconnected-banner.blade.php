@php
    $tenant = filament()->getTenant();
    $user = auth()->user();
    $showAlert = $tenant instanceof \App\Models\Barbershop
        && ! $tenant->isDemo()
        && $user !== null
        && ! $user->isRestrictedBarber()
        && $tenant->whatsapp_connected_at !== null
        && $tenant->whatsapp_status !== 'open'
        && $tenant->whatsapp_disconnected_alerted_at !== null
        && ! request()->is('admin/*/whatsapp-automacoes*');
@endphp

@if ($showAlert)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-danger-500/35 bg-danger-500/10 px-4 py-3 text-xs sm:text-sm text-danger-700 dark:text-danger-200 print:hidden">
        <div class="flex items-center gap-2.5">
            <span class="inline-flex h-2 w-2 rounded-full bg-danger-500 shrink-0"></span>
            <p>
                <strong class="font-semibold text-danger-800 dark:text-danger-100">WhatsApp desconectado:</strong>
                os lembretes e confirmações automáticas estão pausados até você reconectar o aparelho.
            </p>
        </div>

        <a
            href="{{ url("/admin/{$tenant->slug}/whatsapp-automacoes") }}"
            class="inline-flex items-center gap-1.5 rounded-lg bg-danger-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-danger-500 transition shrink-0"
        >
            Reconectar WhatsApp &rarr;
        </a>
    </div>
@endif
