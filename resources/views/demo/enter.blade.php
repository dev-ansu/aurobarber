<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
    @include('components.google-tag')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ambiente de Demonstração — AuroBarber</title>
    <meta name="robots" content="noindex,nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased flex flex-col justify-between">
    <main class="flex-1 flex items-center justify-center p-6">
        <div class="w-full max-w-2xl rounded-3xl border border-slate-800 bg-slate-900/80 p-8 sm:p-10 shadow-2xl">
            <div class="flex items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                    <div class="h-10 w-10 rounded-xl bg-gradient-to-tr from-amber-600 via-amber-500 to-amber-300 flex items-center justify-center shadow-lg shadow-amber-500/25">
                        <svg class="h-5 w-5 text-slate-950" viewBox="0 0 128 128" fill="currentColor" aria-hidden="true">
                            <path d="M 64 20 L 98 104 L 80 104 L 73 85 L 55 85 L 48 104 L 30 104 Z M 64 44 L 58 70 L 70 70 Z" />
                        </svg>
                    </div>
                    <span class="text-lg font-black tracking-tight text-white">
                        Auro<span class="text-amber-400">Barber</span>
                    </span>
                </a>

                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1 text-xs font-semibold text-amber-300">
                    Demonstração Interativa
                </span>
            </div>

            <div class="mt-7">
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">
                    Explore o painel da {{ $barbershop->name }}
                </h1>
                <p class="mt-2 text-sm text-slate-400 leading-relaxed">
                    Entre com 1 clique sem precisar digitar senha. Os dados são resetados automaticamente a cada
                    <strong class="text-slate-200">{{ $resetIntervalHours }} horas</strong> e disparos reais de WhatsApp permanecem simulados.
                </p>
            </div>

            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <form method="POST" action="{{ route('demo.autologin') }}" class="flex">
                    @csrf
                    <input type="hidden" name="perfil" value="owner">
                    <button
                        type="submit"
                        class="w-full text-left rounded-2xl border border-amber-500/40 bg-amber-500/10 hover:bg-amber-500/20 p-5 transition group cursor-pointer"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-amber-300">Acesso Completo</span>
                            <span class="text-amber-300 group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                        </div>
                        <p class="mt-2 text-lg font-bold text-white">Entrar como Proprietário</p>
                        <p class="mt-1 text-xs text-slate-400">
                            Agenda diária, PDV, Caixa, Comissões, Clube de Assinatura, Retenção e Relatórios.
                        </p>
                    </button>
                </form>

                <form method="POST" action="{{ route('demo.autologin') }}" class="flex">
                    @csrf
                    <input type="hidden" name="perfil" value="barber">
                    <button
                        type="submit"
                        class="w-full text-left rounded-2xl border border-slate-700 bg-slate-800/60 hover:bg-slate-800 p-5 transition group cursor-pointer"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-300">Visão da Equipe</span>
                            <span class="text-slate-300 group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                        </div>
                        <p class="mt-2 text-lg font-bold text-white">Entrar como Barbeiro</p>
                        <p class="mt-1 text-xs text-slate-400">
                            Veja a visão restrita do profissional: somente a própria agenda e comissões.
                        </p>
                    </button>
                </form>
            </div>

            <div class="mt-8 pt-6 border-t border-slate-800 flex flex-wrap items-center justify-between gap-4 text-xs text-slate-400">
                <a href="{{ url('/'.$barbershop->slug) }}" class="hover:text-amber-400 transition-colors">
                    &larr; Ver vitrine pública de agendamento (/{{ $barbershop->slug }})
                </a>
                <a href="{{ route('trial.signup.show') }}" class="font-semibold text-amber-400 hover:underline">
                    Criar minha barbearia grátis por {{ config('services.saas_master.trial_days', 14) }} dias &rarr;
                </a>
            </div>
        </div>
    </main>
</body>
</html>
