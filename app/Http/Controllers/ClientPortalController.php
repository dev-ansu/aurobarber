<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Models\ClientSubscription;
use App\Rules\Turnstile;
use App\Services\EvolutionApiService;
use App\Services\SensitiveClientData;
use App\Services\TenantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ClientPortalController extends Controller
{
    public function index(string $slug): View
    {
        $barbershop = $this->resolveActiveBarbershop($slug);
        $portalSession = session("client_portal.{$barbershop->id}");
        $canUseWhatsappOtp = $barbershop->isWhatsAppConnected() && $barbershop->canSendRealWhatsApp();
        $pendingOtpPhone = session("client_portal_pending_phone.{$barbershop->id}");

        $upcomingAppointments = collect();
        $pastAppointments = collect();
        $clientProfile = null;
        $activeSubscription = null;

        if (is_array($portalSession) && ! empty($portalSession['phone_hash'])) {
            $phoneHash = (string) $portalSession['phone_hash'];

            $allAppointments = Appointment::query()
                ->where('barbershop_id', $barbershop->id)
                ->where('is_blocked_slot', false)
                ->where('client_phone_hash', $phoneHash)
                ->with(['professional:id,name', 'service:id,name', 'services:id,name'])
                ->orderByDesc('scheduled_at')
                ->limit(30)
                ->get();

            $upcomingAppointments = $allAppointments
                ->filter(fn (Appointment $apt): bool => ! in_array($apt->status, ['cancelled', 'completed', 'no_show'], true)
                    && $apt->scheduled_at !== null
                    && $apt->scheduled_at->gte(now()->subHours(2)))
                ->sortBy('scheduled_at')
                ->values();

            $upcomingIds = $upcomingAppointments->pluck('id')->all();
            $pastAppointments = $allAppointments
                ->reject(fn (Appointment $apt): bool => in_array($apt->id, $upcomingIds, true))
                ->take(15)
                ->values();

            $clientProfile = BarbershopClient::query()
                ->where('barbershop_id', $barbershop->id)
                ->where('phone_hash', $phoneHash)
                ->first();

            if ($clientProfile && $barbershop->canUseClubFeature()) {
                try {
                    $activeSubscription = ClientSubscription::query()
                        ->where('barbershop_id', $barbershop->id)
                        ->where('barbershop_client_id', $clientProfile->id)
                        ->where('status', 'active')
                        ->whereDate('expires_at', '>=', now()->toDateString())
                        ->with('plan')
                        ->latest('expires_at')
                        ->first();
                } catch (\Throwable) {
                    $activeSubscription = null;
                }
            }
        }

        return view('public.client-portal', [
            'barbershop' => $barbershop,
            'portalSession' => is_array($portalSession) ? $portalSession : null,
            'canUseWhatsappOtp' => $canUseWhatsappOtp,
            'pendingOtpPhone' => is_string($pendingOtpPhone) ? $pendingOtpPhone : null,
            'upcomingAppointments' => $upcomingAppointments,
            'pastAppointments' => $pastAppointments,
            'clientProfile' => $clientProfile,
            'activeSubscription' => $activeSubscription,
        ]);
    }

    public function requestOtp(Request $request, string $slug, EvolutionApiService $evolution): RedirectResponse
    {
        $barbershop = $this->resolveActiveBarbershop($slug);

        if (! empty($request->input('website_url'))) {
            return back()->with('success', 'Código enviado! Verifique seu WhatsApp.');
        }

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'cf-turnstile-response' => [
                config('services.turnstile.site_key') ? 'required' : 'nullable',
                new Turnstile('client_portal'),
            ],
        ], [
            'phone.required' => 'Informe seu número de WhatsApp com DDD.',
            'phone.min' => 'Informe um número de WhatsApp válido com DDD.',
            'cf-turnstile-response.required' => 'Complete a verificação de segurança antes de continuar.',
        ]);

        if (! $barbershop->isWhatsAppConnected() || ! $barbershop->canSendRealWhatsApp()) {
            return back()->with('error', 'O login por código no WhatsApp não está ativo nesta barbearia. Use a consulta por Telefone + Protocolo abaixo.');
        }

        $cleanPhone = preg_replace('/\D/', '', (string) $validated['phone']) ?? '';
        if (strlen($cleanPhone) < 10) {
            return back()->withInput()->with('error', 'Informe um número de WhatsApp válido com DDD (ex: 11999999999).');
        }

        $phoneHash = SensitiveClientData::phoneHash($cleanPhone);
        if (! $phoneHash) {
            return back()->withInput()->with('error', 'Número de telefone inválido.');
        }

        $cooldownKey = "client_portal_otp_cooldown:{$barbershop->id}:{$phoneHash}";
        if (Cache::has($cooldownKey)) {
            return back()
                ->withInput()
                ->with('error', 'Aguarde 60 segundos antes de solicitar um novo código.');
        }

        $hourlyKey = "client_portal_otp_hourly:{$barbershop->id}:{$phoneHash}";
        $hourlyCount = (int) Cache::get($hourlyKey, 0);
        if ($hourlyCount >= 5) {
            return back()
                ->withInput()
                ->with('error', 'Limite de envios atingido para este número. Aguarde 1 hora ou consulte pelo Protocolo.');
        }

        $tenantHourlyKey = "client_portal_otp_tenant_hourly:{$barbershop->id}";
        $tenantHourlyCount = (int) Cache::get($tenantHourlyKey, 0);
        if ($tenantHourlyCount >= 60) {
            return back()
                ->withInput()
                ->with('error', 'Muitas solicitações de código nesta barbearia no momento. Tente novamente mais tarde ou consulte pelo Protocolo.');
        }

        // Evita disparo de spam (WhatsApp pumping) para números desconhecidos sem revelar enumeração de clientes
        $hasKnownRecord = BarbershopClient::query()
            ->where('barbershop_id', $barbershop->id)
            ->where('phone_hash', $phoneHash)
            ->exists()
            || Appointment::query()
                ->where('barbershop_id', $barbershop->id)
                ->where('is_blocked_slot', false)
                ->where('client_phone_hash', $phoneHash)
                ->exists();

        if (! $hasKnownRecord) {
            Cache::put($cooldownKey, true, now()->addSeconds(60));
            Cache::put($hourlyKey, $hourlyCount + 1, now()->addHour());
            session()->put("client_portal_pending_phone.{$barbershop->id}", $cleanPhone);

            return redirect()
                ->route('client.portal.index', ['slug' => $barbershop->slug])
                ->with('success', 'Se este número possuir agendamentos conosco, enviaremos o código de 6 dígitos no seu WhatsApp!');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpKey = "client_portal_otp:{$barbershop->id}:{$phoneHash}";

        $message = "🔐 *{$barbershop->name}*\n\n"
            ."Seu código de acesso para *Meus Agendamentos* é: *{$code}*\n\n"
            .'Válido por 10 minutos. Se não foi você quem solicitou, pode ignorar esta mensagem.';

        $sent = $evolution->sendText((string) $barbershop->whatsapp_instance_name, $cleanPhone, $message);

        if (! ($sent['ok'] ?? false)) {
            return back()
                ->withInput()
                ->with('error', 'Não foi possível enviar o código no WhatsApp agora. Tente novamente em instantes ou consulte pelo Protocolo.');
        }

        Cache::put($otpKey, [
            'hash' => Hash::make($code),
            'attempts' => 0,
            'phone' => $cleanPhone,
        ], now()->addMinutes(10));

        Cache::put($cooldownKey, true, now()->addSeconds(60));
        Cache::put($hourlyKey, $hourlyCount + 1, now()->addHour());
        Cache::put($tenantHourlyKey, $tenantHourlyCount + 1, now()->addHour());
        session()->put("client_portal_pending_phone.{$barbershop->id}", $cleanPhone);

        return redirect()
            ->route('client.portal.index', ['slug' => $barbershop->slug])
            ->with('success', 'Código de 6 dígitos enviado para o seu WhatsApp! Digite-o abaixo para acessar.');
    }

    public function verifyOtp(Request $request, string $slug): RedirectResponse
    {
        $barbershop = $this->resolveActiveBarbershop($slug);

        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'code.required' => 'Digite o código de 6 dígitos recebido no WhatsApp.',
            'code.size' => 'O código precisa ter exatamente 6 dígitos.',
        ]);

        $rawPhone = (string) (($validated['phone'] ?? null) ?: session("client_portal_pending_phone.{$barbershop->id}", ''));
        $cleanPhone = preg_replace('/\D/', '', $rawPhone) ?? '';
        $phoneHash = SensitiveClientData::phoneHash($cleanPhone);

        if (! $phoneHash) {
            return redirect()
                ->route('client.portal.index', ['slug' => $barbershop->slug])
                ->with('error', 'Sessão de verificação expirada. Solicite um novo código.');
        }

        $otpKey = "client_portal_otp:{$barbershop->id}:{$phoneHash}";
        $payload = Cache::get($otpKey);

        if (! is_array($payload) || empty($payload['hash'])) {
            session()->forget("client_portal_pending_phone.{$barbershop->id}");

            return redirect()
                ->route('client.portal.index', ['slug' => $barbershop->slug])
                ->with('error', 'Código expirado ou inexistente. Solicite um novo código.');
        }

        $attempts = (int) ($payload['attempts'] ?? 0);
        if ($attempts >= 5) {
            Cache::forget($otpKey);
            session()->forget("client_portal_pending_phone.{$barbershop->id}");

            return redirect()
                ->route('client.portal.index', ['slug' => $barbershop->slug])
                ->with('error', 'Muitas tentativas incorretas. Solicite um novo código.');
        }

        if (! Hash::check(trim((string) $validated['code']), (string) $payload['hash'])) {
            $payload['attempts'] = $attempts + 1;
            Cache::put($otpKey, $payload, now()->addMinutes(10));

            return back()->with('error', 'Código incorreto. Verifique o número recebido no WhatsApp e tente novamente.');
        }

        Cache::forget($otpKey);
        session()->forget("client_portal_pending_phone.{$barbershop->id}");

        $client = BarbershopClient::query()
            ->where('barbershop_id', $barbershop->id)
            ->where('phone_hash', $phoneHash)
            ->first();

        $clientName = $client?->name;
        if (! $clientName) {
            $clientName = Appointment::query()
                ->where('barbershop_id', $barbershop->id)
                ->where('is_blocked_slot', false)
                ->where('client_phone_hash', $phoneHash)
                ->latest('id')
                ->value('client_name');
        }

        $request->session()->regenerate();
        session()->put("client_portal.{$barbershop->id}", [
            'phone_hash' => $phoneHash,
            'phone' => $cleanPhone,
            'name' => (string) ($clientName ?: 'Cliente'),
            'verified_at' => now()->toIso8601String(),
        ]);

        return redirect()
            ->route('client.portal.index', ['slug' => $barbershop->slug])
            ->with('success', 'Acesso confirmado! Aqui estão seus agendamentos.');
    }

    public function lookupByProtocol(Request $request, string $slug): RedirectResponse
    {
        $barbershop = $this->resolveActiveBarbershop($slug);

        if (! empty($request->input('website_url'))) {
            return back()->with('error', 'Agendamento não encontrado.');
        }

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:20'],
            'protocol' => ['required', 'integer', 'min:1'],
            'cf-turnstile-response' => [
                config('services.turnstile.site_key') ? 'required' : 'nullable',
                new Turnstile('client_portal'),
            ],
        ], [
            'phone.required' => 'Informe o telefone usado no agendamento.',
            'protocol.required' => 'Informe o número do protocolo do agendamento (ex: 42).',
            'protocol.integer' => 'O protocolo deve conter apenas números.',
        ]);

        $cleanPhone = preg_replace('/\D/', '', (string) $validated['phone']) ?? '';
        $phoneHash = SensitiveClientData::phoneHash($cleanPhone);

        if (! $phoneHash) {
            return back()->withInput()->with('error', 'Telefone inválido.');
        }

        $appointment = Appointment::query()
            ->where('barbershop_id', $barbershop->id)
            ->where('id', (int) $validated['protocol'])
            ->where('is_blocked_slot', false)
            ->where('client_phone_hash', $phoneHash)
            ->first();

        if (! $appointment || empty($appointment->public_token)) {
            return back()
                ->withInput()
                ->with('error', 'Agendamento não encontrado. Confira o número de WhatsApp e o protocolo informado.');
        }

        return redirect()->route('appointment.manage.show', [
            'slug' => $barbershop->slug,
            'token' => $appointment->public_token,
        ]);
    }

    public function logout(string $slug): RedirectResponse
    {
        $barbershop = $this->resolveActiveBarbershop($slug);
        session()->forget("client_portal.{$barbershop->id}");
        session()->forget("client_portal_pending_phone.{$barbershop->id}");

        return redirect()
            ->route('client.portal.index', ['slug' => $barbershop->slug])
            ->with('success', 'Você saiu da sua conta com sucesso.');
    }

    private function resolveActiveBarbershop(string $slug): Barbershop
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

        return $barbershop;
    }
}
