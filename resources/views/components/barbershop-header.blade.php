@props([
    'barbershop',
])

@php
    $resolvedLogoUrl = $barbershop->logo_url
        ? (str_starts_with($barbershop->logo_url, 'http') ? $barbershop->logo_url : asset('storage/' . $barbershop->logo_url))
        : null;
    $fallbackIconUrl = asset(config('brand.assets.icon_svg', 'brand/icon.svg')).'?v='.config('brand.asset_version', '1');
    $isPortalLoggedIn = is_array(session("client_portal.{$barbershop->id}"));
@endphp

<header class="sticky top-0 z-40 border-b border-slate-800/80 bg-slate-950/88 backdrop-blur-xl"
        style="padding-top: env(safe-area-inset-top, 0px);"
        x-data="{
            pwaModalOpen: false,
            async installPwa() {
                if (window.deferredPwaPrompt) {
                    window.deferredPwaPrompt.prompt();
                    const { outcome } = await window.deferredPwaPrompt.userChoice;
                    if (outcome === 'accepted') {
                        window.deferredPwaPrompt = null;
                        this.pwaModalOpen = false;
                    }
                } else {
                    this.pwaModalOpen = true;
                }
            }
        }">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-3.5 py-2.5 sm:px-4 sm:py-3">
        {{-- Marca da Barbearia (com espaço real para leitura no mobile) --}}
        <a href="{{ route('barbershop.show', ['slug' => $barbershop->slug]) }}" class="group flex min-w-0 flex-1 items-center gap-2.5 sm:gap-3">
            @if ($resolvedLogoUrl)
                <img src="{{ $resolvedLogoUrl }}" alt="{{ $barbershop->name }}" class="h-9 w-9 shrink-0 rounded-xl border border-slate-700/80 object-cover shadow-sm sm:h-11 sm:w-11 sm:rounded-2xl" />
            @else
                <img src="{{ $fallbackIconUrl }}" alt="{{ $barbershop->name }}" class="h-9 w-9 shrink-0 rounded-xl object-cover shadow-sm sm:h-11 sm:w-11 sm:rounded-2xl" />
            @endif
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-sm font-black leading-tight tracking-tight text-white transition group-hover:text-brand sm:text-lg">{{ $barbershop->name }}</h1>
                @if ($barbershop->isBranch() && $barbershop->parent)
                    <div class="flex items-center gap-1.5 truncate">
                        <span class="truncate text-[11px] font-semibold text-amber-400">Filial de {{ $barbershop->parent->name }}</span>
                        @if ($barbershop->city)
                            <span class="hidden text-xs text-slate-400 sm:inline">&bull; {{ $barbershop->city }}</span>
                        @endif
                    </div>
                @elseif ($barbershop->city)
                    <span class="block truncate text-[11px] text-slate-400 sm:text-xs">{{ $barbershop->city }}</span>
                @endif
            </div>
        </a>

        {{-- Ações compactas e limpas no mobile / completas no desktop --}}
        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
            @if (Route::has('client.portal.index'))
                <a href="{{ route('client.portal.index', ['slug' => $barbershop->slug]) }}"
                   class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xl border px-2.5 text-xs font-bold transition active:scale-95 sm:px-3 {{ $isPortalLoggedIn ? 'border-brand/50 bg-brand/15 text-brand hover:bg-brand/25' : 'border-slate-700/90 bg-slate-900/90 text-slate-200 hover:bg-slate-800' }}"
                   title="{{ $isPortalLoggedIn ? 'Minha Conta' : 'Meus Agendamentos' }}">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span class="hidden md:inline">{{ $isPortalLoggedIn ? 'Minha Conta' : 'Meus Agendamentos' }}</span>
                    <span class="md:hidden">Horários</span>
                </a>
            @endif

            @if (Route::has('app.barbershop'))
                <a href="{{ route('app.barbershop', ['slug' => $barbershop->slug]) }}"
                   class="hidden h-9 items-center justify-center gap-1.5 rounded-xl border border-slate-700/90 bg-slate-900/90 px-3 text-xs font-bold text-amber-400 transition hover:bg-slate-800 active:scale-95 sm:inline-flex">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>Abrir App</span>
                </a>
            @endif

            @if ($barbershop->formatted_whatsapp)
                <a href="https://api.whatsapp.com/send?phone={{ $barbershop->formatted_whatsapp }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="Falar no WhatsApp"
                   title="Falar no WhatsApp"
                   class="inline-flex h-9 w-9 items-center justify-center gap-1.5 rounded-xl bg-emerald-600 text-xs font-bold text-white shadow-lg shadow-emerald-900/20 transition hover:bg-emerald-500 active:scale-95 sm:w-auto sm:px-3.5">
                    <svg class="h-4 w-4 shrink-0 fill-current" viewBox="0 0 24 24"><path d="M20.52 3.48A11.86 11.86 0 0012.05 0C5.5 0 .16 5.33.16 11.89c0 2.1.55 4.14 1.59 5.95L0 24l6.33-1.66a11.84 11.84 0 005.72 1.46h.01c6.55 0 11.89-5.34 11.89-11.89 0-3.18-1.24-6.16-3.43-8.43zM12.06 21.8a9.87 9.87 0 01-5.04-1.38l-.36-.21-3.76.99 1-3.66-.24-.38a9.84 9.84 0 01-1.51-5.27c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.13 1.03 7 2.9a9.82 9.82 0 012.89 7c0 5.46-4.44 9.9-9.88 9.9zm5.42-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.08-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35z"/></svg>
                    <span class="hidden sm:inline">WhatsApp</span>
                </a>
            @endif
        </div>
    </div>

    {{-- MODAL DE INSTALAÇÃO DO APP DA BARBEARIA --}}
    <div x-show="pwaModalOpen"
         x-cloak
         @click.self="pwaModalOpen = false"
         class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/85 p-0 backdrop-blur-sm sm:items-center sm:p-4">
        <div class="w-full max-w-md rounded-t-3xl border-t border-slate-800 bg-slate-900 p-6 shadow-2xl sm:rounded-3xl sm:border" style="padding-bottom: max(1.5rem, env(safe-area-inset-bottom, 0px));">
            <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-slate-700 sm:hidden"></div>
            <div class="mb-4 flex items-center justify-between border-b border-slate-800 pb-4">
                <div class="flex items-center gap-3">
                    <img src="{{ $resolvedLogoUrl ?: $fallbackIconUrl }}" alt="{{ $barbershop->name }}" class="h-10 w-10 rounded-xl object-cover ring-1 ring-white/15" />
                    <div>
                        <h3 class="text-base font-black text-white">Instalar App • {{ $barbershop->name }}</h3>
                        <p class="text-xs text-slate-400">Agende em 1 toque direto da tela inicial</p>
                    </div>
                </div>
                <button type="button" @click="pwaModalOpen = false" class="text-2xl leading-none text-slate-400 hover:text-white">&times;</button>
            </div>

            <div class="space-y-3 text-xs text-slate-300">
                <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4">
                    <div class="mb-1.5 font-extrabold text-amber-400">🤖 No Android (Chrome / Samsung)</div>
                    <ol class="list-inside list-decimal space-y-1">
                        <li>Toque nos <strong>3 pontinhos (⋮)</strong> no canto superior do navegador.</li>
                        <li>Toque em <strong>"Instalar aplicativo"</strong> ou <strong>"Adicionar à tela inicial"</strong>.</li>
                    </ol>
                </div>

                <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4">
                    <div class="mb-1.5 font-extrabold text-sky-400">🍎 No iPhone / iOS (Safari)</div>
                    <ol class="list-inside list-decimal space-y-1">
                        <li>Toque no ícone de <strong>Compartilhar (quadrado com seta ↑)</strong> na barra inferior.</li>
                        <li>Role para baixo e toque em <strong>"Adicionar à Tela de Início"</strong>.</li>
                    </ol>
                </div>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="button" @click="pwaModalOpen = false" class="w-full rounded-xl bg-brand px-5 py-3 text-xs font-black text-slate-950 sm:w-auto sm:py-2.5">
                    Entendi, Fechar
                </button>
            </div>
        </div>
    </div>
</header>
