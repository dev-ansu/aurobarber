<?php

namespace App\Http\Controllers;

use App\Jobs\SendAppointmentWhatsAppJob;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\ClubPlan;
use App\Models\Product;
use App\Models\Professional;
use App\Models\Service;
use App\Models\WaitlistEntry;
use App\Rules\Turnstile;
use App\Services\SensitiveClientData;
use App\Services\TenantService;
use App\Services\WhatsAppNotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Resolve a barbearia ativa pelo slug no schema public e garante a troca
     * para o schema PostgreSQL isolado do tenant antes de ler/gravar agendamentos.
     */
    private function resolveActiveBarbershop(string $slug): Barbershop
    {
        $tenantService = app(TenantService::class);
        $barbershop = null;

        if (app()->bound('current_tenant_barbershop')) {
            $bound = app('current_tenant_barbershop');
            if ($bound instanceof Barbershop && $bound->slug === $slug) {
                $barbershop = $bound;
            }
        }

        if (! $barbershop) {
            $tenantService->switchToPublic();
            $barbershop = Barbershop::where('slug', $slug)
                ->where('is_active', true)
                ->firstOrFail();
        } elseif (! (bool) $barbershop->is_active) {
            abort(404);
        }

        if (! empty($barbershop->schema_name)) {
            $tenantService->switchToTenant($barbershop->schema_name);
        } else {
            $tenantService->switchToPublic();
        }

        app()->instance('current_tenant_barbershop', $barbershop);

        return $barbershop;
    }

    /**
     * Exibe a página pública da barbearia / filial.
     */
    public function show(string $slug): View
    {
        $barbershop = $this->resolveActiveBarbershop($slug);
        $barbershop->load([
            'professionals' => fn ($q) => $q->where('is_active', true)->orderBy('display_order'),
            'services' => fn ($q) => $q->where('is_active', true)->orderBy('display_order'),
        ]);

        $clubPlans = collect();
        if ($barbershop->canUseClubFeature()) {
            try {
                $clubPlans = ClubPlan::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->where('is_active', true)
                    ->orderBy('monthly_price')
                    ->get();
            } catch (\Throwable) {
                $clubPlans = collect();
            }
        }

        $publicProducts = collect();
        try {
            $publicProducts = Product::query()
                ->where('barbershop_id', $barbershop->id)
                ->where('is_active', true)
                ->where('show_on_public_page', true)
                ->where('category', '!=', 'insumo')
                ->orderBy('name')
                ->get();
        } catch (\Throwable) {
            $publicProducts = collect();
        }

        $ratingAverage = null;
        $ratingCount = 0;
        $recentReviews = collect();
        try {
            $ratingStats = Appointment::query()
                ->where('barbershop_id', $barbershop->id)
                ->where('is_blocked_slot', false)
                ->whereNotNull('rating')
                ->selectRaw('COUNT(*) as total, AVG(rating) as avg_rating')
                ->first();

            $ratingCount = (int) ($ratingStats?->total ?? 0);
            $ratingAverage = $ratingCount > 0 ? round((float) $ratingStats->avg_rating, 1) : null;

            if ($ratingCount > 0) {
                $recentReviews = Appointment::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->where('is_blocked_slot', false)
                    ->whereNotNull('rating')
                    ->with('professional:id,name')
                    ->orderByDesc('rated_at')
                    ->orderByDesc('id')
                    ->limit(10)
                    ->get()
                    ->map(function (Appointment $item): array {
                        $rawName = trim((string) ($item->client_name ?: 'Cliente'));
                        $parts = preg_split('/\s+/', $rawName) ?: ['Cliente'];
                        $displayName = $parts[0];
                        if (count($parts) > 1 && mb_strlen($parts[1]) > 0) {
                            $displayName .= ' '.mb_strtoupper(mb_substr($parts[1], 0, 1)).'.';
                        }

                        return [
                            'id' => $item->id,
                            'author' => $displayName,
                            'rating' => (int) $item->rating,
                            'comment' => $item->rating_comment,
                            'professional_name' => $item->professional?->display_name,
                            'date' => ($item->rated_at ?? $item->updated_at)?->format('d/m/Y'),
                        ];
                    });
            }
        } catch (\Throwable) {
            $ratingAverage = null;
            $ratingCount = 0;
            $recentReviews = collect();
        }

        $portalSession = session("client_portal.{$barbershop->id}");
        $portalClient = is_array($portalSession) ? [
            'name' => (string) ($portalSession['name'] ?? ''),
            'phone' => (string) ($portalSession['phone'] ?? ''),
        ] : null;

        return view('barbershop-public', compact(
            'barbershop',
            'clubPlans',
            'publicProducts',
            'ratingAverage',
            'ratingCount',
            'recentReviews',
            'portalClient',
        ));
    }

    /**
     * Retorna os horários disponíveis (slots) para uma data, serviço(s) e profissional.
     */
    public function getAvailableSlots(Request $request, string $slug): JsonResponse
    {
        $request->validate([
            'service_id' => 'nullable|integer',
            'service_ids' => 'nullable',
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'professional_id' => 'nullable|string',
        ]);

        $barbershop = $this->resolveActiveBarbershop($slug);

        // Extrai a lista de serviços solicitados (aceita array ?service_ids[]=1 ou string separada por vírgula ?service_ids=1,2)
        $rawServiceIds = $request->input('service_ids');
        if (is_string($rawServiceIds)) {
            $serviceIds = array_values(array_filter(array_map('intval', explode(',', $rawServiceIds))));
        } elseif (is_array($rawServiceIds)) {
            $serviceIds = array_values(array_filter(array_map('intval', $rawServiceIds)));
        } else {
            $serviceIds = $request->service_id ? [(int) $request->service_id] : [];
        }

        if (empty($serviceIds)) {
            return response()->json(['slots' => [], 'message' => 'Nenhum serviço selecionado.'], 422);
        }

        $services = Service::whereIn('id', $serviceIds)
            ->where('barbershop_id', $barbershop->id)
            ->where('is_active', true)
            ->get();
        if ($services->isEmpty()) {
            return response()->json(['slots' => []]);
        }

        $totalDuration = $services->sum('duration_minutes') ?: 30;
        $date = $request->date;
        $carbonDate = Carbon::parse($date);
        $dayOfWeek = strtolower($carbonDate->format('D')); // 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'

        // 1. Configurações de horários e dias da Unidade
        $openingHours = $barbershop->opening_hours ?? [];
        $openDays = $openingHours['days'] ?? ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

        if (! in_array($dayOfWeek, $openDays, true)) {
            return response()->json([
                'date' => $date,
                'slots' => [],
                'message' => 'A barbearia está fechada neste dia da semana.',
                'total_duration' => $totalDuration,
                'services_count' => $services->count(),
            ]);
        }

        $shopStartTimeStr = $openingHours['start_time'] ?? '08:00';
        $shopEndTimeStr = $openingHours['end_time'] ?? '19:30';
        $stepMinutes = (int) ($openingHours['slot_interval'] ?? 30);
        if ($stepMinutes < 15) {
            $stepMinutes = 30;
        }

        $professionalId = $request->professional_id && $request->professional_id !== 'any'
            ? (int) $request->professional_id
            : null;

        // 2. Profissionais ativos que atendem neste dia da semana
        $professionals = $barbershop->professionals()->where('is_active', true);
        if ($professionalId) {
            $professionals->where('id', $professionalId);
        }
        $professionals = $professionals->get()->filter(function ($prof) use ($dayOfWeek, $openDays) {
            $workingDays = ! empty($prof->working_days) ? (array) $prof->working_days : $openDays;

            return in_array($dayOfWeek, $workingDays, true);
        });

        if ($professionals->isEmpty()) {
            return response()->json([
                'date' => $date,
                'slots' => [],
                'message' => 'Nenhum profissional disponível para esta data.',
                'total_duration' => $totalDuration,
                'services_count' => $services->count(),
            ]);
        }

        $startTime = Carbon::createFromFormat('Y-m-d H:i', "{$date} ".substr($shopStartTimeStr, 0, 5));
        $endTime = Carbon::createFromFormat('Y-m-d H:i', "{$date} ".substr($shopEndTimeStr, 0, 5));

        $slots = [];
        $currentTime = $startTime->copy();

        while ($currentTime->lt($endTime)) {
            $slotStart = $currentTime->copy();
            $slotEnd = $slotStart->copy()->addMinutes($totalDuration);

            // Se o término do atendimento ultrapassa o horário de fechamento geral
            if ($slotEnd->gt($endTime)) {
                break;
            }

            // Não exibe horários passados para hoje
            if ($slotStart->isPast()) {
                $currentTime->addMinutes($stepMinutes);

                continue;
            }

            // Verifica se pelo menos um profissional está dentro do seu turno e livre sem conflito
            $availableProf = null;

            foreach ($professionals as $prof) {
                // Checa turno do profissional (herda o horário da barbearia se não configurado individualmente)
                $pStartStr = $prof->work_start_time ? substr($prof->work_start_time, 0, 5) : substr($shopStartTimeStr, 0, 5);
                $pEndStr = $prof->work_end_time ? substr($prof->work_end_time, 0, 5) : substr($shopEndTimeStr, 0, 5);

                $profStart = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$pStartStr}");
                $profEnd = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$pEndStr}");

                if ($slotStart->lt($profStart) || $slotEnd->gt($profEnd)) {
                    continue; // Fora do expediente do profissional
                }

                // Verifica intervalo de almoço do profissional
                if ($prof->has_lunch_break && $prof->lunch_start_time && $prof->lunch_end_time) {
                    $lStartStr = substr($prof->lunch_start_time, 0, 5);
                    $lEndStr = substr($prof->lunch_end_time, 0, 5);
                    $lunchStart = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$lStartStr}");
                    $lunchEnd = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$lEndStr}");

                    if ($slotStart->lt($lunchEnd) && $slotEnd->gt($lunchStart)) {
                        continue; // Em horário de almoço
                    }
                }

                $hasConflict = Appointment::where('professional_id', $prof->id)
                    ->where('status', '!=', 'cancelled')
                    ->whereDate('scheduled_at', $date)
                    ->where(function ($query) use ($slotStart, $slotEnd) {
                        $query->where(function ($q) use ($slotStart, $slotEnd) {
                            $q->where('scheduled_at', '<', $slotEnd)
                                ->where('ends_at', '>', $slotStart);
                        });
                    })
                    ->exists();

                if (! $hasConflict) {
                    $availableProf = $prof;
                    break;
                }
            }

            if ($availableProf !== null) {
                $slots[] = [
                    'time' => $slotStart->format('H:i'),
                    'professional_id' => $professionalId ? $availableProf->id : null,
                    'professional_name' => $availableProf->display_name,
                ];
            }

            $currentTime->addMinutes($stepMinutes);
        }

        return response()->json([
            'date' => $date,
            'slots' => $slots,
            'total_duration' => $totalDuration,
            'services_count' => $services->count(),
        ]);
    }

    /**
     * Grava o agendamento no banco de dados e retorna link do WhatsApp para confirmação.
     */
    public function store(Request $request, string $slug): JsonResponse
    {
        // 1. Verificação Honeypot anti-bot
        if (! empty($request->input('website_url'))) {
            return response()->json([
                'success' => true,
                'message' => 'Agendamento registrado com sucesso.',
                'appointment' => [
                    'id' => 999999,
                    'services_summary' => 'Atendimento',
                    'professional_name' => 'Equipe',
                    'date' => $request->input('date'),
                    'time' => $request->input('time'),
                    'price' => 'R$ 0,00',
                ],
            ]);
        }

        // Normaliza token do Turnstile se enviado com nomes alternativos
        $turnstileToken = $request->input('turnstile_token') ?? $request->input('cf-turnstile-response');
        $request->merge(['turnstile_token' => $turnstileToken]);

        $validated = $request->validate([
            'turnstile_token' => [
                config('services.turnstile.site_key') ? 'required' : 'nullable',
                new Turnstile('booking'),
            ],
            'service_id' => 'nullable|integer',
            'service_ids' => 'nullable|array|max:10',
            'service_ids.*' => 'integer',
            'professional_id' => 'nullable|string',
            'date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'time' => 'required|date_format:H:i',
            'client_name' => 'required|string|min:2|max:255',
            'client_phone' => 'required|string|min:8|max:20',
            'notes' => 'nullable|string|max:500',
        ], [
            'turnstile_token.required' => 'A verificação de segurança é obrigatória. Por favor, confirme o desafio.',
        ]);

        $barbershop = $this->resolveActiveBarbershop($slug);

        // Extrai serviços
        $serviceIds = (array) ($validated['service_ids'] ?? ($validated['service_id'] ? [$validated['service_id']] : []));
        if (empty($serviceIds)) {
            return response()->json(['success' => false, 'message' => 'Selecione pelo menos um serviço.'], 422);
        }

        $services = Service::whereIn('id', $serviceIds)
            ->where('barbershop_id', $barbershop->id)
            ->where('is_active', true)
            ->get();
        if ($services->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Serviços não encontrados.'], 422);
        }

        $totalDuration = $services->sum('duration_minutes') ?: 30;
        $totalPrice = $services->sum('price');
        $primaryService = $services->first();

        $scheduledAt = Carbon::createFromFormat('Y-m-d H:i', "{$validated['date']} {$validated['time']}");
        $endsAt = $scheduledAt->copy()->addMinutes($totalDuration);

        // Bloqueio de horários passados
        if ($scheduledAt->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'Este horário já passou. Por favor, selecione outro horário.',
            ], 422);
        }

        $dayOfWeek = strtolower($scheduledAt->format('D'));
        $openingHours = $barbershop->opening_hours ?? [];
        $openDays = $openingHours['days'] ?? ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

        if (! in_array($dayOfWeek, $openDays, true)) {
            return response()->json([
                'success' => false,
                'message' => 'A barbearia está fechada neste dia da semana.',
            ], 422);
        }

        return DB::transaction(function () use ($barbershop, $services, $primaryService, $totalPrice, $totalDuration, $validated, $scheduledAt, $endsAt, $dayOfWeek, $openDays, $openingHours) {
            $professional = null;
            $shopStartTimeStr = substr((string) ($openingHours['start_time'] ?? '08:00'), 0, 5);
            $shopEndTimeStr = substr((string) ($openingHours['end_time'] ?? '19:30'), 0, 5);

            // Se escolheu um barbeiro específico
            if (! empty($validated['professional_id']) && $validated['professional_id'] !== 'any') {
                $profCandidate = Professional::where('id', $validated['professional_id'])
                    ->where('barbershop_id', $barbershop->id)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Verifica se o profissional atende neste dia da semana (herda dias da barbearia se não definido)
                $workingDays = ! empty($profCandidate->working_days) ? (array) $profCandidate->working_days : $openDays;
                if (! in_array($dayOfWeek, $workingDays, true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'O profissional selecionado não atende neste dia.',
                    ], 422);
                }

                // Verifica se está dentro do horário de expediente do profissional
                $pStartStr = $profCandidate->work_start_time ? substr($profCandidate->work_start_time, 0, 5) : $shopStartTimeStr;
                $pEndStr = $profCandidate->work_end_time ? substr($profCandidate->work_end_time, 0, 5) : $shopEndTimeStr;
                $dateStr = $validated['date'];
                $profStart = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$pStartStr}");
                $profEnd = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$pEndStr}");

                if ($scheduledAt->lt($profStart) || $endsAt->gt($profEnd)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Horário fora do expediente deste profissional.',
                    ], 422);
                }

                if ($profCandidate->has_lunch_break && $profCandidate->lunch_start_time && $profCandidate->lunch_end_time) {
                    $lStartStr = substr($profCandidate->lunch_start_time, 0, 5);
                    $lEndStr = substr($profCandidate->lunch_end_time, 0, 5);
                    $lunchStart = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$lStartStr}");
                    $lunchEnd = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$lEndStr}");

                    if ($scheduledAt->lt($lunchEnd) && $endsAt->gt($lunchStart)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Este profissional está em intervalo de almoço neste horário.',
                        ], 422);
                    }
                }

                // Verifica conflito para a duração total dos serviços combinados
                $conflict = Appointment::where('professional_id', $profCandidate->id)
                    ->where('status', '!=', 'cancelled')
                    ->where(function ($query) use ($scheduledAt, $endsAt) {
                        $query->where('scheduled_at', '<', $endsAt)
                            ->where('ends_at', '>', $scheduledAt);
                    })
                    ->exists();

                if ($conflict) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Este horário acabou de ser reservado por outro cliente. Por favor, escolha outro horário.',
                    ], 422);
                }

                $professional = $profCandidate;
            } else {
                // Se escolheu "Primeiro Disponível", seleciona o primeiro barbeiro livre
                $candidates = Professional::where('barbershop_id', $barbershop->id)
                    ->where('is_active', true)
                    ->orderBy('display_order')
                    ->lockForUpdate()
                    ->get();

                foreach ($candidates as $candidate) {
                    $workingDays = ! empty($candidate->working_days) ? (array) $candidate->working_days : $openDays;
                    if (! in_array($dayOfWeek, $workingDays, true)) {
                        continue;
                    }

                    $pStartStr = $candidate->work_start_time ? substr($candidate->work_start_time, 0, 5) : $shopStartTimeStr;
                    $pEndStr = $candidate->work_end_time ? substr($candidate->work_end_time, 0, 5) : $shopEndTimeStr;
                    $dateStr = $validated['date'];
                    $profStart = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$pStartStr}");
                    $profEnd = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$pEndStr}");

                    if ($scheduledAt->lt($profStart) || $endsAt->gt($profEnd)) {
                        continue;
                    }

                    if ($candidate->has_lunch_break && $candidate->lunch_start_time && $candidate->lunch_end_time) {
                        $lStartStr = substr($candidate->lunch_start_time, 0, 5);
                        $lEndStr = substr($candidate->lunch_end_time, 0, 5);
                        $lunchStart = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$lStartStr}");
                        $lunchEnd = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$lEndStr}");

                        if ($scheduledAt->lt($lunchEnd) && $endsAt->gt($lunchStart)) {
                            continue;
                        }
                    }

                    $conflict = Appointment::where('professional_id', $candidate->id)
                        ->where('status', '!=', 'cancelled')
                        ->where(function ($query) use ($scheduledAt, $endsAt) {
                            $query->where('scheduled_at', '<', $endsAt)
                                ->where('ends_at', '>', $scheduledAt);
                        })
                        ->exists();

                    if (! $conflict) {
                        $professional = $candidate;
                        break;
                    }
                }

                if (! $professional) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Todos os barbeiros estão ocupados neste horário para a duração dos serviços escolhidos. Por favor, escolha outro horário.',
                    ], 422);
                }
            }

            // Cálculo das comissões com base no valor total
            $commissionRate = $professional->commission_rate ?: 50.00;
            $commissionAmount = round(($totalPrice * $commissionRate) / 100, 2);

            // Grava o agendamento
            $appointment = Appointment::create([
                'barbershop_id' => $barbershop->id,
                'professional_id' => $professional->id,
                'service_id' => $primaryService->id,
                'client_name' => trim($validated['client_name']),
                'client_phone' => trim($validated['client_phone']),
                'scheduled_at' => $scheduledAt,
                'ends_at' => $endsAt,
                'status' => 'confirmed',
                'service_price' => $totalPrice,
                'commission_rate' => $commissionRate,
                'commission_amount' => $commissionAmount,
                'payment_status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);

            // Vincula todos os serviços na tabela pivô appointment_services
            $syncData = [];
            foreach ($services as $srv) {
                $syncData[$srv->id] = [
                    'price' => $srv->price,
                    'duration_minutes' => $srv->duration_minutes,
                ];
            }
            $appointment->services()->sync($syncData);

            // Formatação da mensagem para o WhatsApp
            $dateFormatted = $scheduledAt->format('d/m/Y');
            $timeFormatted = $scheduledAt->format('H:i');
            $priceFormatted = 'R$ '.number_format($totalPrice, 2, ',', '.');

            $servicesLines = [];
            foreach ($services as $s) {
                $servicesLines[] = "• {$s->name} (R$ ".number_format($s->price, 2, ',', '.')." - {$s->duration_minutes} min)";
            }
            $servicesText = implode("\n", $servicesLines);

            $msg = "Olá! Acabei de agendar um horário na *{$barbershop->name}*!\n\n"
                 ."🔖 *Protocolo:* #{$appointment->id}\n"
                 ."✂️ *Serviço(s):*\n{$servicesText}\n"
                 ."💈 *Barbeiro:* {$professional->display_name}\n"
                 ."📅 *Data:* {$dateFormatted}\n"
                 ."⏰ *Horário:* {$timeFormatted} (Duração: {$totalDuration} min)\n"
                 ."💰 *Total:* {$priceFormatted}\n"
                 ."👤 *Cliente:* {$appointment->client_name} ({$appointment->client_phone})";

            $whatsappUrl = null;
            if ($barbershop->formatted_whatsapp) {
                $whatsappUrl = 'https://api.whatsapp.com/send?phone='.$barbershop->formatted_whatsapp.'&text='.urlencode($msg);
            }

            if ($barbershop->isWhatsAppConnected()
                && $barbershop->whatsapp_send_confirmation
                && $barbershop->canSendRealWhatsApp()) {
                SendAppointmentWhatsAppJob::dispatch(
                    $barbershop->id,
                    $appointment->id,
                    WhatsAppNotificationService::TYPE_CONFIRMATION,
                    $barbershop->schema_name,
                )->afterCommit();
            }

            $manageUrl = $appointment->public_token
                ? route('appointment.manage.show', ['slug' => $barbershop->slug, 'token' => $appointment->public_token])
                : null;

            return response()->json([
                'success' => true,
                'message' => 'Agendamento confirmado com sucesso!',
                'appointment' => [
                    'id' => $appointment->id,
                    'client_name' => $appointment->client_name,
                    'professional_name' => $professional->display_name,
                    'services_summary' => $services->pluck('name')->join(' + '),
                    'services_count' => $services->count(),
                    'total_duration' => $totalDuration,
                    'date' => $dateFormatted,
                    'time' => $timeFormatted,
                    'price' => $priceFormatted,
                ],
                'whatsapp_url' => $whatsappUrl,
                'manage_url' => $manageUrl,
            ]);
        });
    }

    /**
     * Inscreve o cliente na Lista de Espera pública para um dia/barbeiro desejado.
     */
    public function joinWaitlist(Request $request, string $slug): JsonResponse
    {
        $barbershop = $this->resolveActiveBarbershop($slug);

        // Honeypot silencioso contra bots
        if (filled($request->input('website'))) {
            return response()->json([
                'success' => true,
                'message' => 'Você entrou na lista de espera! Avisaremos assim que surgir uma vaga.',
            ]);
        }

        $validated = $request->validate([
            'client_name' => ['required', 'string', 'min:2', 'max:120'],
            'client_phone' => ['required', 'string', 'min:10', 'max:30'],
            'desired_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'preferred_period' => ['nullable', 'in:any,morning,afternoon,evening'],
            'professional_id' => ['nullable', 'integer'],
            'service_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:300'],
        ], [
            'client_name.required' => 'Informe seu nome.',
            'client_phone.required' => 'Informe seu WhatsApp com DDD.',
            'desired_date.required' => 'Escolha a data desejada.',
            'desired_date.after_or_equal' => 'A data precisa ser hoje ou futura.',
        ]);

        $professionalId = null;
        if (! empty($validated['professional_id'])) {
            $professionalId = Professional::query()
                ->where('barbershop_id', $barbershop->id)
                ->where('is_active', true)
                ->whereKey((int) $validated['professional_id'])
                ->value('id');
        }

        $serviceId = null;
        if (! empty($validated['service_id'])) {
            $serviceId = Service::query()
                ->where('barbershop_id', $barbershop->id)
                ->where('is_active', true)
                ->whereKey((int) $validated['service_id'])
                ->value('id');
        }

        $cleanPhone = trim($validated['client_phone']);
        $phoneHash = SensitiveClientData::phoneHash($cleanPhone);

        if ($phoneHash) {
            $existing = WaitlistEntry::query()
                ->where('barbershop_id', $barbershop->id)
                ->whereDate('desired_date', $validated['desired_date'])
                ->where('client_phone_hash', $phoneHash)
                ->where('status', 'waiting')
                ->first();

            if ($existing) {
                return response()->json([
                    'success' => true,
                    'message' => 'Você já está na lista de espera para esta data! Avisaremos assim que surgir uma vaga.',
                    'entry_id' => $existing->id,
                ]);
            }
        }

        $entry = WaitlistEntry::create([
            'barbershop_id' => $barbershop->id,
            'professional_id' => $professionalId,
            'service_id' => $serviceId,
            'desired_date' => $validated['desired_date'],
            'preferred_period' => $validated['preferred_period'] ?? 'any',
            'client_name' => trim($validated['client_name']),
            'client_phone' => $cleanPhone,
            'status' => 'waiting',
            'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Você entrou na lista de espera! Avisaremos assim que surgir uma vaga.',
            'entry_id' => $entry->id,
        ], 201);
    }
}
