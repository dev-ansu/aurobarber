<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Barbershop;
use App\Services\TenantService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClientAppointmentController extends Controller
{
    public function show(string $slug, string $token): View
    {
        [$barbershop, $appointment] = $this->resolveAppointment($slug, $token);
        $appointment->loadMissing(['professional', 'service', 'services']);

        $canModify = $this->canClientModify($barbershop, $appointment);
        $modifyBlockedReason = $this->modifyBlockedReason($barbershop, $appointment);
        $canConfirm = in_array($appointment->status, ['scheduled', 'pending'], true)
            && $appointment->scheduled_at !== null
            && $appointment->scheduled_at->isFuture();

        $serviceIds = $appointment->services->isNotEmpty()
            ? $appointment->services->pluck('id')->all()
            : ($appointment->service_id ? [$appointment->service_id] : []);

        $totalDuration = $appointment->services->isNotEmpty()
            ? (int) $appointment->services->sum(fn ($s) => (int) ($s->pivot->duration_minutes ?? $s->duration_minutes ?? 30))
            : (int) ($appointment->service?->duration_minutes ?? 30);

        return view('public.manage-appointment', [
            'barbershop' => $barbershop,
            'appointment' => $appointment,
            'canModify' => $canModify,
            'canConfirm' => $canConfirm,
            'modifyBlockedReason' => $modifyBlockedReason,
            'serviceIds' => $serviceIds,
            'totalDuration' => max(15, $totalDuration),
        ]);
    }

    public function confirm(string $slug, string $token): RedirectResponse
    {
        [$barbershop, $appointment] = $this->resolveAppointment($slug, $token);

        if (in_array($appointment->status, ['completed', 'cancelled', 'no_show'], true)) {
            return back()->with('error', 'Este agendamento não pode mais ser confirmado.');
        }

        if ($appointment->scheduled_at !== null && $appointment->scheduled_at->isPast()) {
            return back()->with('error', 'Este agendamento já passou.');
        }

        if ($appointment->status !== 'confirmed') {
            $appointment->update([
                'status' => 'confirmed',
            ]);
        }

        return redirect()
            ->route('appointment.manage.show', ['slug' => $barbershop->slug, 'token' => $appointment->public_token])
            ->with('success', 'Presença confirmada! Te esperamos em '.$appointment->scheduled_at->format('d/m/Y \à\s H:i').'.');
    }

    public function cancel(string $slug, string $token): RedirectResponse
    {
        [$barbershop, $appointment] = $this->resolveAppointment($slug, $token);

        if (! $this->canClientModify($barbershop, $appointment)) {
            return back()->with('error', $this->modifyBlockedReason($barbershop, $appointment));
        }

        $appointment->update([
            'status' => 'cancelled',
        ]);

        return redirect()
            ->route('appointment.manage.show', ['slug' => $barbershop->slug, 'token' => $appointment->public_token])
            ->with('success', 'Seu agendamento foi cancelado com sucesso. O horário foi liberado na agenda.');
    }

    public function reschedule(Request $request, string $slug, string $token): RedirectResponse
    {
        [$barbershop, $appointment] = $this->resolveAppointment($slug, $token);

        if (! $this->canClientModify($barbershop, $appointment)) {
            return back()->with('error', $this->modifyBlockedReason($barbershop, $appointment));
        }

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
        ], [
            'date.required' => 'Escolha a nova data.',
            'date.after_or_equal' => 'A data escolhida precisa ser hoje ou futura.',
            'time.required' => 'Escolha o novo horário.',
        ]);

        $appointment->loadMissing(['professional', 'service', 'services']);

        $totalDuration = $appointment->services->isNotEmpty()
            ? (int) $appointment->services->sum(fn ($s) => (int) ($s->pivot->duration_minutes ?? $s->duration_minutes ?? 30))
            : (int) ($appointment->service?->duration_minutes ?? 30);
        $totalDuration = max(15, $totalDuration);

        $newScheduledAt = Carbon::parse($validated['date'].' '.$validated['time'].':00');
        $newEndsAt = $newScheduledAt->copy()->addMinutes($totalDuration);

        if ($newScheduledAt->lte(now()->addMinutes(15))) {
            return back()->with('error', 'Escolha um horário com pelo menos 15 minutos de antecedência.');
        }

        $openingHours = $barbershop->opening_hours ?? [];
        $openDays = $openingHours['days'] ?? ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
        $dayOfWeek = strtolower($newScheduledAt->format('D'));

        if (! in_array($dayOfWeek, $openDays, true)) {
            return back()->with('error', 'A barbearia não funciona neste dia da semana.');
        }

        $shopStartStr = substr((string) ($openingHours['start_time'] ?? '08:00'), 0, 5);
        $shopEndStr = substr((string) ($openingHours['end_time'] ?? '19:30'), 0, 5);
        $prof = $appointment->professional;
        $pStartStr = ($prof && $prof->work_start_time) ? substr((string) $prof->work_start_time, 0, 5) : $shopStartStr;
        $pEndStr = ($prof && $prof->work_end_time) ? substr((string) $prof->work_end_time, 0, 5) : $shopEndStr;
        $workStart = Carbon::createFromFormat('Y-m-d H:i', "{$validated['date']} {$pStartStr}");
        $workEnd = Carbon::createFromFormat('Y-m-d H:i', "{$validated['date']} {$pEndStr}");

        if ($newScheduledAt->lt($workStart) || $newEndsAt->gt($workEnd)) {
            return back()->with('error', 'O horário escolhido está fora do expediente de atendimento.');
        }

        if ($prof && $prof->has_lunch_break && $prof->lunch_start_time && $prof->lunch_end_time) {
            $lunchStart = Carbon::createFromFormat('Y-m-d H:i', "{$validated['date']} ".substr((string) $prof->lunch_start_time, 0, 5));
            $lunchEnd = Carbon::createFromFormat('Y-m-d H:i', "{$validated['date']} ".substr((string) $prof->lunch_end_time, 0, 5));

            if ($newScheduledAt->lt($lunchEnd) && $newEndsAt->gt($lunchStart)) {
                return back()->with('error', 'Este profissional está em intervalo de almoço neste horário.');
            }
        }

        $conflictFound = false;

        DB::transaction(function () use ($barbershop, $appointment, $newScheduledAt, $newEndsAt, &$conflictFound): void {
            $hasConflict = Appointment::query()
                ->where('barbershop_id', $barbershop->id)
                ->where('professional_id', $appointment->professional_id)
                ->where('id', '!=', $appointment->id)
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->where(function ($query) use ($newScheduledAt, $newEndsAt): void {
                    $query->where('scheduled_at', '<', $newEndsAt)
                        ->where('ends_at', '>', $newScheduledAt);
                })
                ->lockForUpdate()
                ->exists();

            if ($hasConflict) {
                $conflictFound = true;

                return;
            }

            $appointment->update([
                'scheduled_at' => $newScheduledAt,
                'ends_at' => $newEndsAt,
                'status' => 'confirmed',
                'reminder_sent_at' => null,
            ]);
        });

        if ($conflictFound) {
            return back()->with('error', 'Este horário acabou de ser ocupado. Por favor, escolha outro horário disponível.');
        }

        return redirect()
            ->route('appointment.manage.show', ['slug' => $barbershop->slug, 'token' => $appointment->public_token])
            ->with('success', 'Horário reagendado com sucesso para '.$newScheduledAt->format('d/m/Y \à\s H:i').'!');
    }

    /**
     * @return array{0: Barbershop, 1: Appointment}
     */
    private function resolveAppointment(string $slug, string $token): array
    {
        $tenantService = app(TenantService::class);
        $tenantService->switchToPublic();

        $barbershop = Barbershop::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        if (! empty($barbershop->schema_name)) {
            $tenantService->switchToTenant($barbershop->schema_name);
        }

        app()->instance('current_tenant_barbershop', $barbershop);

        $appointment = Appointment::query()
            ->where('barbershop_id', $barbershop->id)
            ->where('is_blocked_slot', false)
            ->where('public_token', $token)
            ->firstOrFail();

        return [$barbershop, $appointment];
    }

    private function canClientModify(Barbershop $barbershop, Appointment $appointment): bool
    {
        return $this->modifyBlockedReason($barbershop, $appointment) === null;
    }

    private function modifyBlockedReason(Barbershop $barbershop, Appointment $appointment): ?string
    {
        if (! (bool) $barbershop->allow_client_self_service) {
            return 'O cancelamento ou reagendamento online não está habilitado nesta barbearia. Entre em contato pelo WhatsApp.';
        }

        if ($appointment->status === 'cancelled') {
            return 'Este agendamento já foi cancelado.';
        }

        if (in_array($appointment->status, ['completed', 'no_show'], true)) {
            return 'Este agendamento já foi finalizado e não pode mais ser alterado.';
        }

        if ($appointment->scheduled_at->isPast()) {
            return 'O horário deste agendamento já passou.';
        }

        $minHours = max(0, (int) ($barbershop->client_cancel_min_hours ?? 2));
        if ($minHours > 0 && now()->addHours($minHours)->gt($appointment->scheduled_at)) {
            return "Alterações online só são permitidas com pelo menos {$minHours}h de antecedência. Fale com a barbearia pelo WhatsApp.";
        }

        return null;
    }
}
