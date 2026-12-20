@props([
    'activeBarbershops' => collect(),
])

<header
    x-data="{
        scrolled: false,
        progress: 0,
        mobileMenuOpen: false,
        onScroll() {
            const top = window.scrollY || 0;
            this.scrolled = top > 16;
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            this.progress = docHeight > 0 ? Math.min(1, Math.max(0, top / docHeight)) : 0;
        }
    }"
    x-init="onScroll()"
    @scroll.window.passive="onScroll()"
    :class="scrolled ? 'bg-zinc-950/92 backdrop-blur-md border-white/[0.08] shadow-lg shadow-black/30' : 'bg-zinc-950/60 backdrop-blur-sm border-white/[0.05]'"
    class="sticky top-0 z-40 border-b transition-colors duration-300"
>
    {{-- Linha sutil dourada de progresso de leitura (GPU transform scaleX) --}}
    <div
        class="pointer-events-none absolute inset-x-0 bottom-0 h-[1.5px] origin-left bg-gradient-to-r from-amber-600 via-amber-400 to-amber-300 transition-transform duration-150 ease-out"
        :style="`transform: scaleX(${progress})`"
    ></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-[72px] flex items-center justify-between gap-4">
        {{-- Logo --}}
        <a href="/" class="inline-flex items-center group shrink-0">
            <x-brand-logo
                variant="product"
                size="md"
                theme="dark"
                :showSubtitle="true"
                class="group-hover:opacity-90 transition-opacity"
            />
        </a>

        {{-- Links de Navegação Desktop --}}
        <nav class="hidden lg:flex items-center gap-7 text-[13px] font-medium text-zinc-400 whitespace-nowrap">
            <a href="/#recursos" class="hover:text-zinc-100 transition-colors">Sistema</a>
            <a href="/#modulos" class="hover:text-zinc-100 transition-colors">Módulos</a>
            <a href="/#calculadora" class="hover:text-zinc-100 transition-colors">Simulador</a>
            <a href="/#planos" class="hover:text-zinc-100 transition-colors">Planos</a>
            <a href="/#faq" class="hover:text-zinc-100 transition-colors">Dúvidas</a>
        </nav>

        {{-- Ações Direitas Desktop --}}
        <div class="hidden sm:flex items-center gap-3 shrink-0">
            <button
                type="button"
                @click="tenantModalOpen = true"
                class="text-[13px] font-medium text-zinc-400 hover:text-zinc-100 transition-colors px-2 py-1.5 cursor-pointer whitespace-nowrap"
            >
                Barbearias
            </button>

            <span class="h-4 w-px bg-white/10" aria-hidden="true"></span>

            <a
                href="{{ url('/login') }}"
                class="text-[13px] font-semibold text-zinc-200 hover:text-amber-400 transition-colors px-2.5 py-1.5 whitespace-nowrap"
            >
                Entrar
            </a>

            <a
                href="{{ route('trial.signup.show') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-zinc-950 text-[13px] font-bold transition-all active:scale-[0.98] whitespace-nowrap shadow-sm shadow-amber-500/20"
            >
                <span>Testar {{ config('services.saas_master.trial_days', 14) }} dias grátis</span>
                <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M3.5 8h9m0 0-3.5-3.5M12.5 8 9 11.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
        </div>

        {{-- Ações Mobile --}}
        <div class="flex sm:hidden items-center gap-2">
            <a
                href="{{ url('/login') }}"
                class="px-3 py-1.5 rounded-lg border border-white/10 bg-zinc-900 text-zinc-200 font-semibold text-xs"
            >
                Entrar
            </a>
            <a
                href="{{ route('trial.signup.show') }}"
                class="px-3 py-1.5 rounded-lg bg-amber-500 text-zinc-950 font-bold text-xs"
            >
                Testar grátis
            </a>
        </div>
    </div>
</header>
