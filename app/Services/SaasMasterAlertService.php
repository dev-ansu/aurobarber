<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Barbershop;
use App\Models\LandingLead;
use App\Models\SaasPaymentSubmission;
use App\Models\SaasSatisfactionSurvey;
use App\Models\SaasSetting;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

class SaasMasterAlertService
{
    public function __construct(
        private readonly EvolutionApiService $evolution,
        private readonly SaasSupportContact $supportContact,
    ) {}

    public function isEnabled(): bool
    {
        $raw = SaasSetting::query()->where('key', 'master_alerts_enabled')->value('value');

        if ($raw === null || $raw === '') {
            return true;
        }

        return in_array(strtolower((string) $raw), ['1', 'true', 'yes', 'on'], true);
    }

    public function alertPhoneDigits(): string
    {
        $dedicated = (string) (SaasSetting::query()->where('key', 'master_alert_phone')->value('value') ?? '');
        $digits = preg_replace('/\D/', '', $dedicated) ?? '';

        if ($digits !== '') {
            return $digits;
        }

        return $this->supportContact->phoneDigits();
    }

    public function sendAlert(string $message, string $context = 'general'): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $phone = $this->alertPhoneDigits();
        if ($phone === '' || ! $this->evolution->isConfigured()) {
            return false;
        }

        $instance = $this->evolution->resolveSystemInstance();
        if (! $instance) {
            return false;
        }

        try {
            $result = $this->evolution->sendText($instance, $phone, $message);

            if (! ($result['ok'] ?? false)) {
                Log::warning('SaasMasterAlertService: falha ao enviar alerta WhatsApp', [
                    'context' => $context,
                    'message' => $result['message'] ?? 'unknown',
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('SaasMasterAlertService: exceção ao enviar alerta WhatsApp', [
                'context' => $context,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function notifyNewLead(LandingLead $lead): bool
    {
        $plan = $lead->selected_plan ?: 'Não informado';
        $city = $lead->city ?: 'Não informada';

        $text = "🔥 *Novo Lead no AuroBarber!*\n\n"
            ."👤 *Nome:* {$lead->name}\n"
            ."💈 *Barbearia:* {$lead->barbershop_name}\n"
            ."📱 *WhatsApp:* {$lead->phone}\n"
            ."📍 *Cidade:* {$city}\n"
            ."📦 *Plano:* {$plan}\n\n"
            .'Responda rápido para aumentar a conversão!';

        return $this->sendAlert($text, 'new_lead');
    }

    public function notifyWhatsAppModuleRequested(Barbershop $barbershop, ?User $user, float $monthlyPrice): bool
    {
        $planName = $barbershop->saasPlan?->name ?: 'Sem plano';
        $priceFormatted = number_format($monthlyPrice, 2, ',', '.');
        $requester = $user?->name ?: 'Proprietário';
        $phone = $barbershop->whatsapp ?: ($user?->phone ?: 'Não informado');

        $text = "💬 *Solicitação de Módulo WhatsApp!*\n\n"
            ."💈 *Barbearia:* {$barbershop->name} (`{$barbershop->slug}`)\n"
            ."📦 *Plano atual:* {$planName}\n"
            ."👤 *Solicitante:* {$requester}\n"
            ."📱 *WhatsApp:* {$phone}\n"
            ."💰 *Valor do módulo:* R$ {$priceFormatted}/mês\n\n"
            .'Acesse Painel SaaS → Barbearias → Módulo WhatsApp para ativar.';

        return $this->sendAlert($text, 'whatsapp_module_requested');
    }

    public function notifyNewTrial(Barbershop $barbershop, User $owner): bool
    {
        $city = $barbershop->city ?: 'Não informada';
        $phone = $barbershop->whatsapp ?: 'Não informado';

        $text = "🚀 *Novo Teste Grátis Criado!*\n\n"
            ."💈 *Barbearia:* {$barbershop->name}\n"
            ."👤 *Proprietário:* {$owner->name}\n"
            ."📧 *E-mail:* {$owner->email}\n"
            ."📱 *WhatsApp:* {$phone}\n"
            ."📍 *Cidade:* {$city}\n"
            ."🔗 *Vitrine:* {$barbershop->publicDisplayUrl()}\n\n"
            .'Acompanhe o onboarding no Painel Master.';

        return $this->sendAlert($text, 'new_trial');
    }

    public function notifyNewPixSubmission(SaasPaymentSubmission $submission, Barbershop $barbershop): bool
    {
        $amount = 'R$ '.number_format((float) $submission->amount, 2, ',', '.');

        $text = "💸 *Novo Comprovante Pix Enviado!*\n\n"
            ."💈 *Barbearia:* {$barbershop->name}\n"
            ."💰 *Valor:* {$amount}\n"
            ."👤 *Enviado por:* {$submission->submitted_by_name}\n\n"
            .'Acesse o Painel Master → Comprovantes Pix para validar e renovar a licença.';

        return $this->sendAlert($text, 'new_pix');
    }

    public function notifySurveyAnswered(SaasSatisfactionSurvey $survey): bool
    {
        $stars = $survey->rating ? str_repeat('⭐', (int) $survey->rating)." ({$survey->rating}/5)" : 'Sem nota';
        $shop = $survey->barbershop_name ?: 'Barbearia';
        $comment = filled($survey->comment) ? "\n💬 *Depoimento:* \"{$survey->comment}\"" : '';
        $lgpd = $survey->allow_public_display ? 'Sim (pode publicar na Landing)' : 'Não autorizado';

        $text = "🌟 *Nova Avaliação Recebida!*\n\n"
            ."💈 *Barbearia:* {$shop}\n"
            ."👤 *Responsável:* {$survey->respondent_name}\n"
            ."🏆 *Nota:* {$stars}\n"
            ."🌐 *Exibição pública:* {$lgpd}{$comment}";

        return $this->sendAlert($text, 'survey_answered');
    }

    public function notifyWhatsAppDisconnected(Barbershop $barbershop): bool
    {
        $text = "⚠️ *WhatsApp de Cliente Desconectado*\n\n"
            ."💈 *Barbearia:* {$barbershop->name}\n"
            ."🔗 *Slug:* {$barbershop->slug}\n\n"
            .'A instância perdeu conexão com a Evolution API. Vale avisar o lojista para reconectar o QR Code.';

        return $this->sendAlert($text, 'whatsapp_disconnected');
    }

    public function notifyBackupFailed(string $scope, string $errorMessage): bool
    {
        $text = "🚨 *Falha ao Gerar Backup no AuroBarber*\n\n"
            ."🗂️ *Escopo:* {$scope}\n"
            ."❌ *Erro:* {$errorMessage}\n\n"
            .'Verifique a tela de Backups / Logs no Painel Master.';

        return $this->sendAlert($text, 'backup_failed');
    }
}
