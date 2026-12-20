@props([
    'activeBarbershops' => collect(),
])

<header class="sticky top-0 z-40 bg-slate-950/90 backdrop-blur-md border-b border-slate-800/80 transition">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-3 xl:gap-6">
        {{-- Logo --}}
        <a href="/" class="inline-flex items-center group shrink-0">
            <x-brand-logo
                variant="product"
                size="md"
                theme="dark"
                badge="PRO"
                :showSubtitle="true"
                class="group-hover:opacity-95 transition"
            />
        </a>

        {{-- Links de Navegação Desktop --}}
        <nav class="hidden xl:flex items-center gap-5 xl:gap-6 text-xs font-bold text-slate-300 whitespace-nowrap">
            <a href="/#recursos" class="hover:text-amber-400 transition">Tour pelo Sistema</a>
            <a href="/#modulos" class="hover:text-amber-400 transition">Módulos</a>
            <a href="/#calculadora" class="hover:text-amber-400 transition flex items-center gap-1">
                <span>Simulador de Lucro</span>
                <span class="text-[9px] bg-emerald-500/20 text-emerald-400 px-1.5 py-0.5 rounded-full font-black">NOVO</span>
            </a>
            <a href="/#comparativo" class="hover:text-amber-400 transition">Por que o AuroBarber?</a>
            <a href="/#planos" class="hover:text-amber-400 transition">Planos</a>
            <a href="/#faq" class="hover:text-amber-400 transition">Dúvidas</a>
        </nav>

        {{-- Ações Direitas --}}
        <div class="hidden sm:flex items-center gap-2 xl:gap-3 shrink-0">
            <button
                type="button"
                @click="tenantModalOpen = true"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-600 hover:border-amber-400/80 bg-slate-800/90 hover:bg-slate-700/90 text-white hover:text-amber-300 text-xs font-bold transition shadow-sm hover:shadow-amber-500/10 whitespace-nowrap shrink-0 cursor-pointer"
            >
                <span>💈</span>
                <span>Acessar Barbearia</span>
            </button>

            <a
                href="{{ url('/admin') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-amber-500/50 bg-amber-950/40 hover:bg-amber-900/60 text-amber-300 hover:text-amber-200 text-xs font-bold transition shadow-sm whitespace-nowrap shrink-0"
            >
                <span>🔑</span>
                <span>Login do Painel</span>
            </a>

            <a
                href="{{ route('trial.signup.show') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-500 bg-gradient-to-r from-amber-500 via-amber-400 to-amber-500 hover:from-amber-400 hover:to-amber-300 text-slate-950 text-xs font-black transition shadow-lg shadow-amber-500/25 active:scale-95 whitespace-nowrap shrink-0"
            >
                <span>🚀</span>
                <span>Testar Grátis ({{ config('services.saas_master.trial_days', 14) }}d)</span>
            </a>
        </div>

        {{-- Botões Mobile --}}
        <div class="flex sm:hidden items-center gap-2">
            <a
                href="{{ url('/admin') }}"
                class="px-3 py-2 rounded-xl border border-slate-700 bg-slate-900 text-slate-200 font-bold text-xs"
            >
                Entrar
            </a>
            <a
                href="{{ route('trial.signup.show') }}"
                class="px-3 py-2 rounded-xl bg-amber-500 text-slate-950 font-black text-xs shadow-md shadow-amber-500/20"
            >
                Testar Grátis
            </a>
        </div>
    </div>
</header>
