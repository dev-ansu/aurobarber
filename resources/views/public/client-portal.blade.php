@php
    $targetCuts = max(1, (int) ($barbershop->loyalty_target_cuts ?: 10));
    $stamps = (int) ($clientProfile?->loyalty_stamps ?? 0);
    $stampsInCycle = $stamps % $targetCuts;
    $hasRewardReady = $stamps >= $targetCuts;
    $loyaltyPercent = $hasRewardReady ? 100 : (int) round(($stampsInCycle / $targetCuts) * 100);
@endphp

<x-layouts.barbershop :barbershop="$barbershop">
    <x-slot:topBar>
        <x-barbershop-header :barbershop="$barbershop" />
    </x-slot:topBar>

    <main class="max-w-4xl mx-auto px-3.5 py-5 sm:px-4 sm:py-8 w-full space-y-5 sm:space-y-6"
          x-data="{
              recentLocal: [],
              init() {
                  try {
                      const raw = localStorage.getItem('aurobarber_recent_bookings_{{ $barbershop->slug }}');
                      const parsed = JSON.parse(raw || '[]');
                      if (Array.isArray(parsed)) {
                          this.recentLocal = parsed;
                      }
                  } catch (e) {}
              }
          }">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('barbershop.show', ['slug' => $barbershop->slug]) }}" class="text-xs font-bold text-slate-400 hover:text-brand transition inline-flex items-center gap-1 mb-1">
                    <span>&larr;</span>
                    <span>Voltar para {{ $barbershop->name }}</span>
                </a>
                <h2 class="text-2xl sm:text-3xl font-black text-white">Meus Agendamentos</h2>
                <p class="text-xs sm:text-sm text-slate-400 mt-0.5">Consulte horários, reagende, cancele e acompanhe sua fidelidade.</p>
            </div>

            @if ($portalSession)
                <form method="POST" action="{{ route('client.portal.logout', ['slug' => $barbershop->slug]) }}">
                    @csrf
                    <button type="submit" class="rounded-xl border border-slate-700 bg-slate-900 hover:border-red-500/50 hover:text-red-300 px-3.5 py-2 text-xs font-bold text-slate-300 transition cursor-pointer">
                        Sair da conta
                    </button>
                </form>
            @endif
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-xs sm:text-sm text-emerald-300 font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-2xl border border-red-500/30 bg-red-500/10 p-4 text-xs sm:text-sm text-red-300 font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-red-500/30 bg-red-500/10 p-4 text-xs text-red-300 space-y-1">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        @if ($portalSession)
            {{-- ÁREA AUTENTICADA DO CLIENTE --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- CARTÃO DE BOAS-VINDAS / FIDELIDADE --}}
                <div class="rounded-3xl border border-slate-800 bg-slate-900/60 p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Cliente verificado</span>
                            <h3 class="text-lg font-black text-white mt-0.5">{{ $portalSession['name'] ?: 'Cliente' }}</h3>
                        </div>
                        <a href="{{ route('barbershop.show', ['slug' => $barbershop->slug]) }}"
                           class="rounded-xl bg-brand hover:brightness-110 text-slate-950 font-black text-xs px-3.5 py-2 transition">
                            + Novo horário
                        </a>
                    </div>

                    @if ($barbershop->loyalty_enabled)
                        <div class="pt-3 border-t border-slate-800/80 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-amber-300">🏆 Cartão Fidelidade</span>
                                <span class="font-mono font-bold text-white">
                                    {{ $hasRewardReady ? "{$targetCuts}/{$targetCuts} • Prêmio liberado!" : "{$stampsInCycle} / {$targetCuts} cortes" }}
                                </span>
                            </div>
                            <div class="h-2.5 rounded-full bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full bg-brand transition-all" style="width: {{ $loyaltyPercent }}%"></div>
                            </div>
                            <p class="text-[11px] text-slate-400">
                                @if ($hasRewardReady)
                                    Parabéns! Você completou o cartão fidelidade. Avise seu barbeiro no próximo atendimento para resgatar.
                                @else
                                    Faltam {{ max(1, $targetCuts - $stampsInCycle) }} atendimento(s) concluído(s) para completar o seu cartão.
                                @endif
                            </p>
                        </div>
                    @endif
                </div>

                {{-- CLUBE DE ASSINATURA (SE ATIVO) --}}
                @if ($activeSubscription)
                    <div class="rounded-3xl border border-amber-500/30 bg-gradient-to-br from-slate-900/90 to-amber-950/20 p-5 flex flex-col justify-between gap-3">
                        <div>
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 px-2.5 py-0.5 text-[10px] font-bold text-emerald-300">
                                👑 Assinatura Ativa
                            </span>
                            <h3 class="text-lg font-black text-white mt-2">{{ $activeSubscription->plan?->name ?? 'Clube de Assinatura' }}</h3>
                            <p class="text-xs text-slate-300 mt-1">
                                Válido até <strong class="text-white">{{ $activeSubscription->expires_at?->format('d/m/Y') }}</strong>
                            </p>
                        </div>
                        <div class="text-xs text-slate-400">
                            @if ($activeSubscription->plan?->monthly_limit)
                                Usos neste ciclo: <strong class="text-brand">{{ $activeSubscription->usedVisitsInCurrentCycle() }} / {{ (int) $activeSubscription->plan->monthly_limit }}</strong>
                            @else
                                Uso <strong class="text-emerald-300">ilimitado</strong> nos serviços inclusos.
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            {{-- PRÓXIMOS AGENDAMENTOS --}}
            <section class="space-y-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Próximos Agendamentos</h3>

                @if ($upcomingAppointments->isNotEmpty())
                    <div class="space-y-3">
                        @foreach ($upcomingAppointments as $apt)
                            @php
                                $servicesText = $apt->services->isNotEmpty()
                                    ? $apt->services->pluck('name')->join(' + ')
                                    : ($apt->service?->name ?? 'Atendimento');
                            @endphp
                            <div class="rounded-2xl border border-slate-800 bg-slate-900/60 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full bg-emerald-500/15 border border-emerald-500/30 px-2.5 py-0.5 text-[10px] font-bold text-emerald-300">
                                            Confirmado
                                        </span>
                                        <span class="text-xs font-mono text-slate-400">Protocolo #{{ $apt->id }}</span>
                                    </div>
                                    <h4 class="text-base font-black text-white">{{ $servicesText }}</h4>
                                    <div class="text-xs text-slate-300 flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <span>📅 {{ $apt->scheduled_at?->format('d/m/Y') }}</span>
                                        <span>⏰ {{ $apt->scheduled_at?->format('H:i') }}</span>
                                        @if ($apt->professional)
                                            <span>💈 {{ $apt->professional->display_name }}</span>
                                        @endif
                                        <span class="font-bold text-brand">R$ {{ number_format((float) $apt->service_price, 2, ',', '.') }}</span>
                                    </div>
                                </div>

                                @if ($apt->public_token)
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a href="{{ route('appointment.manage.show', ['slug' => $barbershop->slug, 'token' => $apt->public_token]) }}"
                                           class="rounded-xl bg-brand hover:brightness-110 text-slate-950 font-black text-xs px-4 py-2.5 transition">
                                            Reagendar / Cancelar
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-2xl border border-dashed border-slate-800 p-8 text-center space-y-3">
                        <p class="text-sm text-slate-400">Você não tem agendamentos futuros neste momento.</p>
                        <a href="{{ route('barbershop.show', ['slug' => $barbershop->slug]) }}"
                           class="inline-flex items-center gap-2 rounded-xl bg-brand text-slate-950 font-black text-xs px-5 py-2.5">
                            Agendar horário agora
                        </a>
                    </div>
                @endif
            </section>

            {{-- HISTÓRICO --}}
            @if ($pastAppointments->isNotEmpty())
                <section class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Histórico Recente</h3>
                    <div class="space-y-2.5">
                        @foreach ($pastAppointments as $apt)
                            @php
                                $servicesText = $apt->services->isNotEmpty()
                                    ? $apt->services->pluck('name')->join(' + ')
                                    : ($apt->service?->name ?? 'Atendimento');
                                $statusLabel = match ($apt->status) {
                                    'completed' => ['Concluído', 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'],
                                    'cancelled' => ['Cancelado', 'bg-red-500/15 text-red-300 border-red-500/30'],
                                    'no_show' => ['Não compareceu', 'bg-slate-800 text-slate-400 border-slate-700'],
                                    default => [ucfirst((string) $apt->status), 'bg-slate-800 text-slate-300 border-slate-700'],
                                };
                            @endphp
                            <div class="rounded-2xl border border-slate-800/80 bg-slate-900/40 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $statusLabel[1] }}">{{ $statusLabel[0] }}</span>
                                        <span class="text-xs text-slate-400">{{ $apt->scheduled_at?->format('d/m/Y \à\s H:i') }}</span>
                                    </div>
                                    <div class="text-sm font-bold text-white mt-1">{{ $servicesText }}</div>
                                    @if ($apt->professional)
                                        <div class="text-xs text-slate-400">Barbeiro: {{ $apt->professional->display_name }}</div>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    @if ($apt->status === 'completed' && $apt->rated_at === null && $apt->public_token)
                                        <a href="{{ route('appointment.rate.show', ['slug' => $barbershop->slug, 'token' => $apt->public_token]) }}"
                                           class="rounded-xl border border-amber-500/40 bg-amber-500/15 hover:bg-amber-500/25 text-amber-300 font-bold text-xs px-3 py-2 transition">
                                            ⭐ Avaliar
                                        </a>
                                    @endif
                                    <a href="{{ route('barbershop.show', ['slug' => $barbershop->slug]) }}"
                                       class="rounded-xl border border-slate-700 bg-slate-800 hover:border-brand text-slate-200 font-bold text-xs px-3 py-2 transition">
                                        Agendar de novo
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @else
            {{-- FLUXO DE LOGIN / CONSULTA DO CLIENTE --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @if ($canUseWhatsappOtp)
                    <div class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6 space-y-5 shadow-xl">
                        <div>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 px-2.5 py-0.5 text-[11px] font-bold text-emerald-300">
                                🔐 Acesso Seguro por WhatsApp
                            </span>
                            <h3 class="text-lg font-black text-white mt-2">Entrar com seu telefone</h3>
                            <p class="text-xs text-slate-400 mt-1">
                                Enviamos um código de 6 dígitos no seu WhatsApp para proteger seus dados e liberar todos os seus agendamentos e cartão fidelidade.
                            </p>
                        </div>

                        @if ($pendingOtpPhone)
                            <form method="POST" action="{{ route('client.portal.otp.verify', ['slug' => $barbershop->slug]) }}" class="space-y-4">
                                @csrf
                                <input type="hidden" name="phone" value="{{ $pendingOtpPhone }}" />

                                <div>
                                    <label class="block text-xs font-bold text-slate-300 mb-1.5">Código de 6 dígitos recebido</label>
                                    <input
                                        type="text"
                                        name="code"
                                        inputmode="numeric"
                                        maxlength="6"
                                        required
                                        autofocus
                                        placeholder="000000"
                                        class="w-full rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-center text-xl font-black tracking-[0.4em] text-white placeholder-slate-600 focus:border-brand focus:outline-none"
                                    />
                                </div>

                                <button type="submit" class="w-full rounded-2xl bg-brand hover:brightness-110 text-slate-950 font-black text-xs uppercase tracking-wider py-3.5 transition cursor-pointer">
                                    Confirmar código e entrar
                                </button>
                            </form>

                            <form method="POST" action="{{ route('client.portal.otp.send', ['slug' => $barbershop->slug]) }}" class="space-y-3 text-center">
                                @csrf
                                <input type="hidden" name="phone" value="{{ $pendingOtpPhone }}" />
                                @if (config('services.turnstile.site_key'))
                                    <x-turnstile action="client_portal" />
                                @endif
                                <button type="submit" class="text-xs font-bold text-slate-400 hover:text-brand transition cursor-pointer">
                                    Reenviar código no WhatsApp
                                </button>
                            </form>

                            <form method="POST" action="{{ route('client.portal.logout', ['slug' => $barbershop->slug]) }}" class="text-center">
                                @csrf
                                <button type="submit" class="text-[11px] text-slate-500 hover:text-slate-300 transition cursor-pointer">
                                    Usar outro número de telefone
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('client.portal.otp.send', ['slug' => $barbershop->slug]) }}" class="space-y-4">
                                @csrf
                                <input type="text" name="website_url" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />

                                <div>
                                    <label class="block text-xs font-bold text-slate-300 mb-1.5">Seu WhatsApp (com DDD)</label>
                                    <input
                                        type="tel"
                                        name="phone"
                                        value="{{ old('phone') }}"
                                        required
                                        placeholder="(11) 99999-9999"
                                        class="w-full rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-brand focus:outline-none"
                                    />
                                </div>

                                @if (config('services.turnstile.site_key'))
                                    <x-turnstile action="client_portal" />
                                @endif

                                <button type="submit" class="w-full rounded-2xl bg-brand hover:brightness-110 text-slate-950 font-black text-xs uppercase tracking-wider py-3.5 transition cursor-pointer">
                                    Enviar código no WhatsApp
                                </button>
                            </form>
                        @endif
                    </div>
                @endif

                {{-- CONSULTA POR TELEFONE + PROTOCOLO (FUNCIONA PARA TODAS AS BARBEARIAS) --}}
                <div class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6 space-y-5 shadow-xl {{ ! $canUseWhatsappOtp ? 'md:col-span-2 max-w-xl mx-auto w-full' : '' }}">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-800 border border-slate-700 px-2.5 py-0.5 text-[11px] font-bold text-slate-300">
                            🔖 Consulta por Protocolo
                        </span>
                        <h3 class="text-lg font-black text-white mt-2">Acessar um agendamento específico</h3>
                        <p class="text-xs text-slate-400 mt-1">
                            Informe o número de telefone usado na reserva e o código de protocolo (ex: #42) para consultar, reagendar ou cancelar.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('client.portal.protocol', ['slug' => $barbershop->slug]) }}" class="space-y-4">
                        @csrf
                        <input type="text" name="website_url" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />

                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1.5">Telefone usado no agendamento</label>
                            <input
                                type="tel"
                                name="phone"
                                value="{{ old('phone') }}"
                                required
                                placeholder="(11) 99999-9999"
                                class="w-full rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-brand focus:outline-none"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1.5">Número do Protocolo</label>
                            <input
                                type="number"
                                name="protocol"
                                value="{{ old('protocol') }}"
                                min="1"
                                required
                                placeholder="Ex: 42"
                                class="w-full rounded-2xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-brand focus:outline-none"
                            />
                        </div>

                        @if (config('services.turnstile.site_key'))
                            <x-turnstile action="client_portal" />
                        @endif

                        <button type="submit" class="w-full rounded-2xl bg-slate-800 hover:bg-brand hover:text-slate-950 border border-slate-700 text-white font-black text-xs uppercase tracking-wider py-3.5 transition cursor-pointer">
                            Consultar agendamento
                        </button>
                    </form>
                </div>
            </div>

            {{-- ATALHO AUTOMÁTICO DE AGENDAMENTOS SALVOS NESTE APARELHO (LOCALSTORAGE) --}}
            <section x-show="recentLocal.length > 0" x-cloak class="rounded-3xl border border-slate-800 bg-slate-900/40 p-5 sm:p-6 space-y-3">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Agendamentos feitos neste aparelho</h3>
                    <p class="text-[11px] text-slate-500">Atalhos salvos localmente apenas neste navegador para acesso rápido.</p>
                </div>

                <div class="space-y-2.5">
                    <template x-for="item in recentLocal" :key="item.id">
                        <div class="rounded-2xl border border-slate-800 bg-slate-950/70 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="text-xs text-slate-400 font-mono" x-text="'Protocolo #' + item.id + ' • ' + item.date + ' às ' + item.time"></div>
                                <div class="text-sm font-bold text-white" x-text="item.services_summary"></div>
                                <div class="text-xs text-slate-400" x-text="'💈 ' + item.professional_name + ' • ' + item.price"></div>
                            </div>
                            <a :href="item.manage_url" class="rounded-xl bg-brand hover:brightness-110 text-slate-950 font-black text-xs px-4 py-2 transition text-center shrink-0">
                                Gerenciar &rarr;
                            </a>
                        </div>
                    </template>
                </div>
            </section>
        @endif
    </main>
</x-layouts.barbershop>
