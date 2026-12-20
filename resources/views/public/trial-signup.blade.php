<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
    @include('components.google-tag')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Começar Grátis por {{ $trialDays }} Dias — AuroBarber</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @if (! empty($turnstileSiteKey))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <div class="min-h-screen flex flex-col lg:flex-row">
        {{-- Lateral Editorial --}}
        <aside class="hidden lg:flex lg:w-[44%] flex-col justify-between bg-slate-950 border-r border-slate-800/80 p-12 relative overflow-hidden">
            <div class="pointer-events-none absolute -top-24 -left-24 h-80 w-80 rounded-full bg-amber-500/15 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -right-24 h-80 w-80 rounded-full bg-amber-600/10 blur-3xl"></div>

            <div class="relative z-10 flex items-center justify-between">
                <a href="{{ route('home') }}" class="inline-flex items-center">
                    <x-brand-logo variant="product" size="md" theme="dark" :showSubtitle="true" />
                </a>
                <span class="rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-300">
                    {{ $trialDays }} dias grátis
                </span>
            </div>

            <div class="relative z-10 my-auto space-y-6 max-w-md">
                <h1 class="text-3xl font-extrabold tracking-tight text-white leading-tight">
                    Sua barbearia com link de agendamento no ar em <span class="text-amber-400">menos de 3 minutos</span>.
                </h1>
                <p class="text-sm text-slate-400 leading-relaxed">
                    Sem cartão de crédito para testar. Você já entra com serviços pré-configurados, agenda diária, controle de caixa/comissões e automação de WhatsApp pronta para conectar.
                </p>

                <ul class="space-y-3 text-sm text-slate-300">
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-500/20 text-amber-400 text-xs font-bold">1</span>
                        <span>Crie sua conta e escolha o nome da barbearia.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-500/20 text-amber-400 text-xs font-bold">2</span>
                        <span>Ajuste horários e preços dos seus serviços em 1 minuto.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-500/20 text-amber-400 text-xs font-bold">3</span>
                        <span>Copie seu link exclusivo para a bio do Instagram e conecte seu WhatsApp.</span>
                    </li>
                </ul>
            </div>

            <div class="relative z-10 text-xs text-slate-500 flex items-center justify-between">
                <span>&copy; {{ date('Y') }} Aurosoft Tecnologia</span>
                <div class="flex gap-4">
                    <a href="{{ route('terms') }}" class="hover:text-slate-300">Termos</a>
                    <a href="{{ route('privacy') }}" class="hover:text-slate-300">Privacidade</a>
                </div>
            </div>
        </aside>

        {{-- Formulário de Cadastro Grátis --}}
        <main class="flex-1 flex items-center justify-center p-6 sm:p-10">
            <div class="w-full max-w-lg space-y-6">
                <div class="lg:hidden flex items-center justify-between">
                    <a href="{{ route('home') }}" class="text-lg font-black text-white">Auro<span class="text-amber-400">Barber</span></a>
                    <span class="rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-300">
                        {{ $trialDays }} dias grátis
                    </span>
                </div>

                <div class="space-y-1">
                    <h2 class="text-2xl font-bold text-white">Criar conta grátis</h2>
                    <p class="text-sm text-slate-400">
                        Teste completo por {{ $trialDays }} dias sem compromisso. Já tem conta?
                        <a href="{{ url('/admin/login') }}" class="font-semibold text-amber-400 hover:text-amber-300">Entrar no painel</a>
                    </p>
                </div>

                @if ($errors->any())
                    <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-300">
                        <ul class="list-disc pl-4 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('trial.signup.store') }}" class="space-y-4 rounded-2xl border border-slate-800 bg-slate-900/80 p-6 shadow-xl">
                    @csrf

                    @if (!empty($selectedPlan))
                        <input type="hidden" name="saas_plan_id" value="{{ old('saas_plan_id', $selectedPlan->id) }}" />
                        <div class="rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-amber-400">Plano selecionado</p>
                                <p class="text-sm font-bold text-white">{{ $selectedPlan->name }}</p>
                            </div>
                            <div class="text-right">
                                <span class="text-sm font-black text-amber-400">
                                    R$ {{ number_format((float) $selectedPlan->monthly_price, 2, ',', '.') }}/mês
                                </span>
                                <p class="text-[10px] text-slate-400">{{ $trialDays }} dias grátis</p>
                            </div>
                        </div>
                    @endif

                    {{-- Honeypot --}}
                    <div class="hidden" aria-hidden="true">
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off" value="" />
                    </div>

                    <div>
                        <label for="barbershop_name" class="block text-xs font-medium text-slate-300 mb-1">Nome da Barbearia</label>
                        <input
                            id="barbershop_name"
                            name="barbershop_name"
                            type="text"
                            value="{{ old('barbershop_name') }}"
                            placeholder="Ex: Barbearia Vintage"
                            required
                            class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"
                        />
                        <p class="mt-1.5 text-xs text-slate-400">
                            Seu link de agendamento ficará parecido com:
                            <span id="slug-preview" class="font-mono text-amber-400">{{ rtrim(url('/'), '/') }}/sua-barbearia</span>
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="owner_name" class="block text-xs font-medium text-slate-300 mb-1">Seu Nome</label>
                            <input
                                id="owner_name"
                                name="owner_name"
                                type="text"
                                value="{{ old('owner_name') }}"
                                placeholder="Ex: João Silva"
                                required
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label for="whatsapp" class="block text-xs font-medium text-slate-300 mb-1">WhatsApp com DDD</label>
                            <input
                                id="whatsapp"
                                name="whatsapp"
                                type="tel"
                                value="{{ old('whatsapp') }}"
                                placeholder="(11) 99999-9999"
                                required
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="owner_email" class="block text-xs font-medium text-slate-300 mb-1">E-mail de acesso</label>
                            <input
                                id="owner_email"
                                name="owner_email"
                                type="email"
                                value="{{ old('owner_email') }}"
                                placeholder="voce@barbearia.com"
                                required
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label for="city" class="block text-xs font-medium text-slate-300 mb-1">Cidade / UF (opcional)</label>
                            <input
                                id="city"
                                name="city"
                                type="text"
                                value="{{ old('city') }}"
                                placeholder="Ex: Fortaleza / CE"
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-xs font-medium text-slate-300 mb-1">Crie uma senha</label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                placeholder="Mín. 8 caracteres, letra, número e símbolo"
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-medium text-slate-300 mb-1">Confirmar senha</label>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                required
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    <label class="flex items-start gap-2.5 text-xs text-slate-400 cursor-pointer pt-1">
                        <input
                            type="checkbox"
                            name="accept_terms"
                            value="1"
                            {{ old('accept_terms') ? 'checked' : '' }}
                            required
                            class="mt-0.5 rounded border-slate-700 bg-slate-950 text-amber-500 focus:ring-amber-500"
                        />
                        <span>
                            Li e concordo com os
                            <a href="{{ route('terms') }}" target="_blank" class="text-amber-400 hover:underline">Termos de Uso</a>
                            e a
                            <a href="{{ route('privacy') }}" target="_blank" class="text-amber-400 hover:underline">Política de Privacidade</a>.
                        </span>
                    </label>

                    @if (! empty($turnstileSiteKey))
                        <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-action="trial_signup" data-theme="dark"></div>
                    @endif

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-amber-500 px-4 py-3 text-sm font-bold text-slate-950 hover:bg-amber-400 transition shadow-lg shadow-amber-500/20"
                    >
                        Começar meus {{ $trialDays }} dias grátis agora
                    </button>
                </form>
            </div>
        </main>
    </div>

    <script>
        (function () {
            const nameInput = document.getElementById('barbershop_name');
            const preview = document.getElementById('slug-preview');
            const baseUrl = @json(rtrim(url('/'), '/'));

            function slugify(value) {
                return (value || '')
                    .toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '')
                    .slice(0, 60) || 'sua-barbearia';
            }

            function updatePreview() {
                preview.textContent = `${baseUrl}/${slugify(nameInput.value)}`;
            }

            nameInput.addEventListener('input', updatePreview);
            updatePreview();
        })();
    </script>
</body>
</html>
