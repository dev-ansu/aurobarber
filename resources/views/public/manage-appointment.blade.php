<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
    @include('components.google-tag')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Agendamento — {{ $barbershop->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-lg rounded-2xl border border-slate-800 bg-slate-900/90 p-6 shadow-2xl space-y-6">
        <div class="text-center space-y-1">
            <p class="text-xs uppercase tracking-widest text-amber-400 font-semibold">{{ $barbershop->name }}</p>
            <h1 class="text-2xl font-bold text-white">Meu Agendamento</h1>
            <p class="text-xs text-slate-400">Protocolo #{{ $appointment->id }}</p>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-sm text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-300">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-4 text-sm text-rose-300">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $servicesLabel = $appointment->services->isNotEmpty()
                ? $appointment->services->pluck('name')->join(' + ')
                : ($appointment->service?->name ?? 'Atendimento');

            $statusMeta = match ($appointment->status) {
                'confirmed' => ['Confirmado', 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'],
                'pending' => ['Pendente', 'bg-amber-500/15 text-amber-300 border-amber-500/30'],
                'completed' => ['Concluído', 'bg-sky-500/15 text-sky-300 border-sky-500/30'],
                'cancelled' => ['Cancelado', 'bg-rose-500/15 text-rose-300 border-rose-500/30'],
                'no_show' => ['Não compareceu', 'bg-slate-700/60 text-slate-300 border-slate-600'],
                default => [ucfirst((string) $appointment->status), 'bg-slate-800 text-slate-300 border-slate-700'],
            };
        @endphp

        <div class="rounded-xl border border-slate-800 bg-slate-950/70 p-4 space-y-3 text-sm">
            <div class="flex items-center justify-between">
                <span class="text-slate-400">Status</span>
                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $statusMeta[1] }}">
                    {{ $statusMeta[0] }}
                </span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400">Cliente</span>
                <span class="font-medium text-white">{{ $appointment->client_name }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400">Serviço(s)</span>
                <span class="font-medium text-white text-right">{{ $servicesLabel }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400">Profissional</span>
                <span class="font-medium text-white">{{ $appointment->professional?->display_name ?? 'Equipe' }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400">Data e Horário</span>
                <span class="font-semibold text-amber-400">
                    {{ $appointment->scheduled_at->format('d/m/Y') }} às {{ $appointment->scheduled_at->format('H:i') }}
                </span>
            </div>
        </div>

        @if (! empty($canConfirm))
            {{-- Confirmar Presença 1-Clique --}}
            <form
                method="POST"
                action="{{ route('appointment.manage.confirm', ['slug' => $barbershop->slug, 'token' => $appointment->public_token]) }}"
            >
                @csrf
                <button
                    type="submit"
                    class="w-full rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-slate-950 hover:bg-emerald-400 transition shadow-lg shadow-emerald-500/20"
                >
                    ✓ Confirmar minha presença
                </button>
            </form>
        @endif

        @if ($canModify)
            {{-- Reagendar --}}
            <form method="POST" action="{{ route('appointment.manage.reschedule', ['slug' => $barbershop->slug, 'token' => $appointment->public_token]) }}" class="space-y-4 rounded-xl border border-slate-800 bg-slate-950/50 p-4">
                @csrf
                <h2 class="text-sm font-semibold text-white">Precisa trocar o horário?</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="reschedule-date" class="block text-xs text-slate-400 mb-1">Nova data</label>
                        <input
                            id="reschedule-date"
                            name="date"
                            type="date"
                            min="{{ now()->toDateString() }}"
                            value="{{ old('date', $appointment->scheduled_at->toDateString()) }}"
                            required
                            class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white focus:border-amber-500 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label for="reschedule-time" class="block text-xs text-slate-400 mb-1">Novo horário disponível</label>
                        <select
                            id="reschedule-time"
                            name="time"
                            required
                            class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white focus:border-amber-500 focus:outline-none"
                        >
                            <option value="">Carregando horários...</option>
                        </select>
                    </div>
                </div>

                <p id="slots-feedback" class="text-xs text-slate-400 hidden"></p>

                <button
                    type="submit"
                    class="w-full rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-semibold text-slate-950 hover:bg-amber-400 transition"
                >
                    Confirmar novo horário
                </button>
            </form>

            {{-- Cancelar --}}
            <form
                method="POST"
                action="{{ route('appointment.manage.cancel', ['slug' => $barbershop->slug, 'token' => $appointment->public_token]) }}"
                onsubmit="return confirm('Tem certeza que deseja cancelar este agendamento?');"
            >
                @csrf
                <button
                    type="submit"
                    class="w-full rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-2.5 text-sm font-semibold text-rose-300 hover:bg-rose-500/20 transition"
                >
                    Cancelar agendamento
                </button>
            </form>
        @else
            <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-200">
                {{ $modifyBlockedReason }}
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-800 text-xs">
            <a href="{{ route('barbershop.show', ['slug' => $barbershop->slug]) }}" class="text-slate-400 hover:text-white transition">
                &larr; Novo agendamento
            </a>
            @if ($barbershop->formatted_whatsapp)
                <a
                    href="https://api.whatsapp.com/send?phone={{ $barbershop->formatted_whatsapp }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-emerald-400 hover:text-emerald-300 font-medium"
                >
                    Falar no WhatsApp da barbearia
                </a>
            @endif
        </div>
    </div>

    @if ($canModify)
        <script>
            (function () {
                const dateInput = document.getElementById('reschedule-date');
                const timeSelect = document.getElementById('reschedule-time');
                const feedback = document.getElementById('slots-feedback');
                const slotsEndpoint = @json(route('barbershop.slots', ['slug' => $barbershop->slug]));
                const professionalId = @json((string) $appointment->professional_id);
                const serviceIds = @json($serviceIds);

                async function loadSlots() {
                    const date = dateInput.value;
                    if (!date) return;

                    timeSelect.innerHTML = '<option value="">Carregando horários...</option>';
                    feedback.classList.add('hidden');

                    const params = new URLSearchParams();
                    params.set('date', date);
                    params.set('professional_id', professionalId);
                    serviceIds.forEach((id) => params.append('service_ids[]', id));

                    try {
                        const response = await fetch(`${slotsEndpoint}?${params.toString()}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await response.json();
                        const slots = Array.isArray(data.slots) ? data.slots : [];

                        if (slots.length === 0) {
                            timeSelect.innerHTML = '<option value="">Sem horários disponíveis</option>';
                            feedback.textContent = data.message || 'Nenhum horário livre nesta data. Tente outro dia.';
                            feedback.classList.remove('hidden');
                            return;
                        }

                        timeSelect.innerHTML = slots
                            .map((slot) => {
                                const time = typeof slot === 'string' ? slot : slot.time;
                                return `<option value="${time}">${time}</option>`;
                            })
                            .join('');
                    } catch (e) {
                        timeSelect.innerHTML = '<option value="">Erro ao carregar horários</option>';
                    }
                }

                dateInput.addEventListener('change', loadSlots);
                loadSlots();
            })();
        </script>
    @endif
</body>
</html>
