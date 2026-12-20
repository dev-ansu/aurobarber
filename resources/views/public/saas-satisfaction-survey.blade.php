<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <meta name="robots" content="noindex, nofollow" />
    <title>Avalie sua experiência • AuroBarber</title>
    <meta name="theme-color" content="#020617" />
    <link rel="icon" type="image/svg+xml" href="{{ asset(config('brand.assets.icon_svg', 'brand/icon.svg')).'?v='.config('brand.asset_version', '1') }}" />
    <link rel="apple-touch-icon" href="{{ asset(config('brand.assets.apple_touch_icon', 'apple-touch-icon.png')).'?v='.config('brand.asset_version', '1') }}" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        html, body { -webkit-tap-highlight-color: transparent; }
    </style>
</head>
<body class="min-h-[100dvh] bg-slate-950 text-slate-100 antialiased flex flex-col justify-center px-4 py-6 sm:py-10"
      style="background-image: radial-gradient(circle at top, rgba(245, 158, 11, 0.14), transparent 50%);">

    <main class="mx-auto w-full max-w-md">
        {{-- Topo com ícone oficial --}}
        <div class="mb-5 flex flex-col items-center text-center">
            <x-brand-logo variant="icon" size="lg" class="drop-shadow-[0_12px_24px_rgba(245,158,11,0.35)]" />
            <div class="mt-2.5 text-lg font-black tracking-tight text-white">
                {{ config('brand.product_prefix', 'Auro') }}<span class="text-amber-400">{{ config('brand.product_suffix', 'Barber') }}</span>
            </div>
            @if ($survey->barbershop_name)
                <span class="mt-1 inline-flex items-center gap-1.5 rounded-full border border-amber-500/25 bg-amber-500/10 px-3 py-0.5 text-xs font-bold text-amber-300">
                    💈 {{ $survey->barbershop_name }}
                </span>
            @endif
        </div>

        <div class="rounded-3xl border border-slate-800/90 bg-slate-900/90 p-5 shadow-2xl shadow-black/60 backdrop-blur sm:p-7">
            @if (session('survey_submitted'))
                <div class="py-4 text-center space-y-3">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-500/15 text-3xl ring-1 ring-emerald-500/30">
                        🎉
                    </div>
                    <h1 class="text-xl font-black text-white">Muito obrigado pela sua avaliação!</h1>
                    <p class="text-sm text-slate-300 leading-relaxed">
                        Seu retorno ajuda a deixar o AuroBarber cada vez melhor para a rotina da sua barbearia.
                    </p>
                    <a href="{{ route('home') }}" class="mt-2 inline-flex items-center justify-center rounded-2xl bg-amber-500 px-5 py-3 text-xs font-black uppercase tracking-wider text-slate-950 transition hover:bg-amber-400">
                        Conhecer a página do AuroBarber
                    </a>
                </div>
            @elseif ($isAnswered || session('survey_already_answered'))
                <div class="py-4 text-center space-y-3">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-500/15 text-3xl ring-1 ring-amber-500/30">
                        ⭐
                    </div>
                    <h1 class="text-lg font-black text-white">Esta pesquisa já foi respondida!</h1>
                    <p class="text-sm text-slate-400 leading-relaxed">
                        Já recebemos sua nota ({{ $survey->rating }}/5). Agradecemos muito pela parceria com o AuroBarber.
                    </p>
                </div>
            @elseif ($isExpired || session('survey_expired'))
                <div class="py-4 text-center space-y-3">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-800 text-3xl">
                        ⏰
                    </div>
                    <h1 class="text-lg font-black text-white">Link de avaliação expirado</h1>
                    <p class="text-sm text-slate-400 leading-relaxed">
                        Peça um novo link de pesquisa para a equipe do AuroBarber se desejar enviar sua avaliação.
                    </p>
                </div>
            @else
                <div class="mb-5 text-center">
                    <h1 class="text-lg font-black leading-snug text-white sm:text-xl">
                        {{ $survey->title ?: 'Como está sua experiência com o AuroBarber?' }}
                    </h1>
                    <p class="mt-1 text-xs text-slate-400">Leva menos de 15 segundos para responder.</p>
                </div>

                @if ($errors->any())
                    <div class="mb-4 rounded-2xl border border-red-500/30 bg-red-500/10 p-3 text-xs text-red-200">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form
                    method="POST"
                    action="{{ route('saas.survey.submit', ['token' => $survey->token]) }}"
                    x-data="{
                        rating: {{ (int) old('rating', 5) }},
                        labels: {
                            1: 'Precisa melhorar muito',
                            2: 'Abaixo do esperado',
                            3: 'Bom, mas pode melhorar',
                            4: 'Muito bom!',
                            5: 'Excelente! Recomendo muito'
                        }
                    }"
                    class="space-y-4"
                >
                    @csrf
                    {{-- Honeypot anti-spam --}}
                    <input type="text" name="website_url" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />
                    <input type="hidden" name="rating" :value="rating" />

                    {{-- Estrelas grandes táteis (1 a 5) --}}
                    <div class="rounded-2xl border border-slate-800 bg-slate-950/70 p-4 text-center">
                        <div class="flex items-center justify-center gap-2">
                            @for ($star = 1; $star <= 5; $star++)
                                <button
                                    type="button"
                                    @click="rating = {{ $star }}"
                                    class="flex h-12 w-12 items-center justify-center rounded-2xl text-3xl transition active:scale-90 focus:outline-none"
                                    :class="rating >= {{ $star }} ? 'bg-amber-500/15 text-amber-400 ring-1 ring-amber-500/40' : 'bg-slate-900 text-slate-600'"
                                    aria-label="{{ $star }} estrelas"
                                >
                                    ★
                                </button>
                            @endfor
                        </div>
                        <p class="mt-2.5 text-xs font-bold text-amber-300" x-text="labels[rating] || ''"></p>
                    </div>

                    {{-- Comentário curto --}}
                    <div>
                        <label for="comment" class="mb-1 block text-xs font-bold text-slate-300">
                            O que mais melhorou na sua barbearia com o AuroBarber?
                        </label>
                        <textarea
                            id="comment"
                            name="comment"
                            rows="3"
                            maxlength="500"
                            placeholder="Ex: Agora controlo agenda, caixa e comissões direto pelo celular sem dor de cabeça!"
                            class="block w-full rounded-2xl border border-slate-700/90 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder:text-slate-500 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500"
                        >{{ old('comment') }}</textarea>
                    </div>

                    {{-- Dados de identificação (já pré-preenchidos) --}}
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="respondent_name" class="mb-1 block text-xs font-bold text-slate-300">Seu nome</label>
                            <input
                                id="respondent_name"
                                type="text"
                                name="respondent_name"
                                value="{{ old('respondent_name', $survey->respondent_name) }}"
                                required
                                maxlength="120"
                                placeholder="Seu nome"
                                class="block h-10 w-full rounded-xl border border-slate-700/90 bg-slate-950 px-3 text-sm text-white placeholder:text-slate-500 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500"
                            />
                        </div>
                        <div>
                            <label for="respondent_role" class="mb-1 block text-xs font-bold text-slate-300">Cargo / Função</label>
                            <input
                                id="respondent_role"
                                type="text"
                                name="respondent_role"
                                value="{{ old('respondent_role', $survey->respondent_role ?: 'Proprietário(a)') }}"
                                maxlength="120"
                                placeholder="Ex: Proprietária"
                                class="block h-10 w-full rounded-xl border border-slate-700/90 bg-slate-950 px-3 text-sm text-white placeholder:text-slate-500 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500"
                            />
                        </div>
                    </div>

                    <input type="hidden" name="barbershop_name" value="{{ old('barbershop_name', $survey->barbershop_name) }}" />
                    <input type="hidden" name="city" value="{{ old('city', $survey->city) }}" />

                    {{-- Consentimento LGPD explícito --}}
                    <label class="flex cursor-pointer items-start gap-2.5 rounded-2xl border border-slate-800 bg-slate-950/60 p-3 text-xs text-slate-300">
                        <input
                            type="checkbox"
                            name="allow_public_display"
                            value="1"
                            @checked(old('allow_public_display', true))
                            class="mt-0.5 h-4 w-4 rounded border-slate-600 bg-slate-900 text-amber-500 focus:ring-amber-500"
                        />
                        <span class="leading-relaxed">
                            Autorizo exibir minha avaliação e o nome da minha barbearia na página oficial do <strong>AuroBarber</strong> (LGPD).
                        </span>
                    </label>

                    <button
                        type="submit"
                        class="w-full rounded-2xl bg-gradient-to-r from-amber-400 to-amber-500 py-3.5 text-sm font-black text-slate-950 shadow-lg shadow-amber-500/25 transition hover:brightness-105 active:scale-[0.98]"
                    >
                        Enviar Avaliação
                    </button>
                </form>
            @endif
        </div>

        <p class="mt-4 text-center text-[11px] text-slate-500">
            AuroBarber • by Aurosoft Tecnologia
        </p>
    </main>
</body>
</html>
