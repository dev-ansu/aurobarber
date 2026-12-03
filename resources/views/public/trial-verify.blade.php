<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
    @include('components.google-tag')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmar Código — AuroBarber</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4 antialiased">
    <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900/90 p-6 sm:p-8 shadow-2xl space-y-6">
        <div class="text-center space-y-2">
            <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1 text-xs font-semibold text-amber-300">
                Verificação de Segurança
            </span>
            <h1 class="text-2xl font-bold text-white">Digite o código de 6 dígitos</h1>
            <p class="text-sm text-slate-400">
                Para ativar a <strong class="text-white">{{ $barbershopName }}</strong>, confirme o código enviado para:
            </p>
            <div class="space-y-1 text-xs text-slate-300 font-mono">
                <p>E-mail: {{ $maskedEmail }}</p>
                @if (in_array('whatsapp', $channels, true))
                    <p class="text-emerald-400">WhatsApp: {{ $maskedWhatsApp }}</p>
                @endif
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3.5 text-sm text-emerald-300 text-center">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-3.5 text-sm text-rose-300 text-center">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('trial.verify.submit') }}" class="space-y-4">
            @csrf

            <div>
                <label for="code" class="sr-only">Código de 6 dígitos</label>
                <input
                    id="code"
                    name="code"
                    type="text"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="6"
                    pattern="[0-9]{6}"
                    placeholder="000000"
                    required
                    autofocus
                    class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3.5 text-center text-2xl font-mono font-bold tracking-[0.4em] text-amber-400 placeholder-slate-700 focus:border-amber-500 focus:outline-none"
                />
                <p class="mt-2 text-center text-xs text-slate-500">
                    Válido por {{ $expiresInMinutes }} minutos.
                </p>
            </div>

            <button
                type="submit"
                class="w-full rounded-xl bg-amber-500 px-4 py-3 text-sm font-bold text-slate-950 hover:bg-amber-400 transition shadow-lg shadow-amber-500/20"
            >
                Confirmar e criar minha barbearia
            </button>
        </form>

        <div class="flex items-center justify-between pt-4 border-t border-slate-800 text-xs">
            <a href="{{ route('trial.signup.show') }}" class="text-slate-400 hover:text-white transition">
                &larr; Corrigir dados
            </a>

            <form method="POST" action="{{ route('trial.verify.resend') }}">
                @csrf
                <button type="submit" class="font-semibold text-amber-400 hover:text-amber-300 transition">
                    Reenviar código
                </button>
            </form>
        </div>
    </div>
</body>
</html>
