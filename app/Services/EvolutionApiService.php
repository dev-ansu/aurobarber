<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Barbershop;
use App\Models\SaasSetting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class EvolutionApiService
{
    public function isConfigured(): bool
    {
        return filled(config('services.evolution.url')) && filled(config('services.evolution.api_key'));
    }

    public function resolveSystemInstance(): ?string
    {
        try {
            $stored = SaasSetting::query()
                ->where('key', 'evolution_system_instance')
                ->value('value');

            if (is_string($stored) && trim($stored) !== '') {
                return trim($stored);
            }
        } catch (Throwable) {
            // Fallback seguro para config caso a tabela ainda não esteja disponível
        }

        $envValue = trim((string) config('services.evolution.system_instance', ''));

        return $envValue !== '' ? $envValue : null;
    }

    public function normalizePhone(string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (strlen($digits) < 10) {
            return null;
        }

        if (strlen($digits) === 10 || strlen($digits) === 11) {
            return '55'.$digits;
        }

        return $digits;
    }

    public function isBlockedDemoInstance(string $instanceName): bool
    {
        $normalized = strtolower(trim($instanceName));
        if ($normalized === '') {
            return false;
        }

        return $normalized === strtolower(Barbershop::demoInstanceName());
    }

    public function isInstanceEntitled(string $instanceName): bool
    {
        $entitlement = app(WhatsAppEntitlementService::class);
        $allowed = $entitlement->canUseByInstanceName($instanceName, $this->resolveSystemInstance());

        if (! $allowed) {
            $entitlement->recordBypassAttempt('evolution_api_blocked', null, [
                'instance' => $instanceName,
            ]);
        }

        return $allowed;
    }

    /**
     * Cria ou reconecta a instância na Evolution API v2 e retorna o QR Code (base64) ou status atual.
     *
     * @return array{ok: bool, state: string, qrcode: ?string, pairing_code: ?string, message: ?string}
     */
    public function createOrConnectInstance(string $instanceName): array
    {
        if ($this->isBlockedDemoInstance($instanceName)) {
            return [
                'ok' => false,
                'state' => 'disconnected',
                'qrcode' => null,
                'pairing_code' => null,
                'message' => 'Modo Demonstração: a conexão real de WhatsApp está desativada neste ambiente.',
            ];
        }

        if (! $this->isInstanceEntitled($instanceName)) {
            return [
                'ok' => false,
                'state' => 'disconnected',
                'qrcode' => null,
                'pairing_code' => null,
                'message' => 'Módulo WhatsApp não contratado ou indisponível para esta barbearia.',
            ];
        }

        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'state' => 'disconnected',
                'qrcode' => null,
                'pairing_code' => null,
                'message' => 'Evolution API não configurada no servidor (EVOLUTION_API_URL / EVOLUTION_API_KEY).',
            ];
        }

        try {
            $response = $this->client()->post('/instance/create', [
                'instanceName' => $instanceName,
                'qrcode' => true,
                'integration' => 'WHATSAPP-BAILEYS',
            ]);

            if ($response->successful()) {
                $payload = $response->json() ?? [];
                $qrcode = $this->extractQrCode($payload);
                $state = $this->normalizeState($payload['instance']['status'] ?? $payload['state'] ?? null);

                if ($qrcode !== null || $state === 'open') {
                    return [
                        'ok' => true,
                        'state' => $state === 'open' ? 'open' : 'connecting',
                        'qrcode' => $qrcode,
                        'pairing_code' => $payload['qrcode']['pairingCode'] ?? $payload['pairingCode'] ?? null,
                        'message' => null,
                    ];
                }

                return $this->connectInstance($instanceName);
            }

            // Instância já existe (403 / 409) -> tenta conectar ou consultar estado
            if (in_array($response->status(), [400, 403, 409], true)) {
                $state = $this->fetchConnectionState($instanceName);
                if ($state === 'open') {
                    return [
                        'ok' => true,
                        'state' => 'open',
                        'qrcode' => null,
                        'pairing_code' => null,
                        'message' => 'WhatsApp já conectado.',
                    ];
                }

                return $this->connectInstance($instanceName);
            }

            return [
                'ok' => false,
                'state' => 'disconnected',
                'qrcode' => null,
                'pairing_code' => null,
                'message' => 'Falha ao criar instância na Evolution API (HTTP '.$response->status().').',
            ];
        } catch (Throwable $e) {
            Log::warning('Evolution API createOrConnectInstance failed', [
                'instance' => $instanceName,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'state' => 'disconnected',
                'qrcode' => null,
                'pairing_code' => null,
                'message' => 'Não foi possível comunicar com a Evolution API no momento.',
            ];
        }
    }

    /**
     * Solicita um novo QR Code para uma instância existente.
     *
     * @return array{ok: bool, state: string, qrcode: ?string, pairing_code: ?string, message: ?string}
     */
    public function connectInstance(string $instanceName): array
    {
        if ($this->isBlockedDemoInstance($instanceName)) {
            return [
                'ok' => false,
                'state' => 'disconnected',
                'qrcode' => null,
                'pairing_code' => null,
                'message' => 'Modo Demonstração: a geração de QR Code está desativada neste ambiente.',
            ];
        }

        if (! $this->isInstanceEntitled($instanceName)) {
            return [
                'ok' => false,
                'state' => 'disconnected',
                'qrcode' => null,
                'pairing_code' => null,
                'message' => 'Módulo WhatsApp não contratado ou indisponível para esta barbearia.',
            ];
        }

        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'state' => 'disconnected',
                'qrcode' => null,
                'pairing_code' => null,
                'message' => 'Evolution API não configurada.',
            ];
        }

        try {
            $response = $this->client()->get('/instance/connect/'.rawurlencode($instanceName));

            if (! $response->successful()) {
                return [
                    'ok' => false,
                    'state' => 'disconnected',
                    'qrcode' => null,
                    'pairing_code' => null,
                    'message' => 'Não foi possível gerar o QR Code (HTTP '.$response->status().').',
                ];
            }

            $payload = $response->json() ?? [];
            $qrcode = $this->extractQrCode($payload);
            $state = $this->normalizeState($payload['instance']['state'] ?? $payload['state'] ?? null);

            return [
                'ok' => true,
                'state' => $state === 'open' ? 'open' : 'connecting',
                'qrcode' => $qrcode,
                'pairing_code' => $payload['pairingCode'] ?? $payload['qrcode']['pairingCode'] ?? null,
                'message' => null,
            ];
        } catch (Throwable $e) {
            Log::warning('Evolution API connectInstance failed', [
                'instance' => $instanceName,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'state' => 'disconnected',
                'qrcode' => null,
                'pairing_code' => null,
                'message' => 'Erro de comunicação ao solicitar QR Code.',
            ];
        }
    }

    /**
     * Consulta o estado da conexão da instância ('open', 'connecting' ou 'disconnected').
     */
    public function fetchConnectionState(string $instanceName): string
    {
        if ($this->isBlockedDemoInstance($instanceName) || ! $this->isConfigured() || ! $this->isInstanceEntitled($instanceName)) {
            return 'disconnected';
        }

        try {
            $response = $this->client()->get('/instance/connectionState/'.rawurlencode($instanceName));

            if (! $response->successful()) {
                return 'disconnected';
            }

            $payload = $response->json() ?? [];

            return $this->normalizeState($payload['instance']['state'] ?? $payload['state'] ?? null);
        } catch (Throwable $e) {
            Log::warning('Evolution API fetchConnectionState failed', [
                'instance' => $instanceName,
                'error' => $e->getMessage(),
            ]);

            return 'disconnected';
        }
    }

    /**
     * Desconecta a sessão do WhatsApp na instância.
     */
    public function logoutInstance(string $instanceName): bool
    {
        if ($this->isBlockedDemoInstance($instanceName) || ! $this->isConfigured()) {
            return false;
        }

        try {
            $response = $this->client()->delete('/instance/logout/'.rawurlencode($instanceName));

            return $response->successful() || $response->status() === 404;
        } catch (Throwable $e) {
            Log::warning('Evolution API logoutInstance failed', [
                'instance' => $instanceName,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Envia uma mensagem de texto simples via Evolution API v2.
     *
     * @return array{ok: bool, message: ?string}
     */
    public function sendText(string $instanceName, string $phone, string $text): array
    {
        if ($this->isBlockedDemoInstance($instanceName)) {
            return [
                'ok' => false,
                'message' => 'Modo Demonstração: disparos reais de WhatsApp estão desativados neste ambiente.',
            ];
        }

        if (! $this->isInstanceEntitled($instanceName)) {
            return [
                'ok' => false,
                'message' => 'Módulo WhatsApp não contratado ou indisponível para esta barbearia.',
            ];
        }

        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'message' => 'Evolution API não configurada.',
            ];
        }

        $normalizedPhone = $this->normalizePhone($phone);
        if ($normalizedPhone === null) {
            return [
                'ok' => false,
                'message' => 'Número de telefone inválido para envio no WhatsApp.',
            ];
        }

        try {
            $response = $this->client()->post('/message/sendText/'.rawurlencode($instanceName), [
                'number' => $normalizedPhone,
                'text' => $text,
            ]);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'message' => null,
                ];
            }

            Log::warning('Evolution API sendText failed', [
                'instance' => $instanceName,
                'status' => $response->status(),
            ]);

            return [
                'ok' => false,
                'message' => 'Falha ao enviar mensagem (HTTP '.$response->status().').',
            ];
        } catch (Throwable $e) {
            Log::warning('Evolution API sendText exception', [
                'instance' => $instanceName,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'message' => 'Erro de rede ao enviar mensagem pela Evolution API.',
            ];
        }
    }

    /**
     * Verifica na Evolution API v2 se um telefone possui conta ativa no WhatsApp.
     * Retorna true (existe), false (não existe) ou null (não foi possível verificar).
     */
    public function checkWhatsAppNumber(string $instanceName, string $phone): ?bool
    {
        if (! $this->isConfigured() || trim($instanceName) === '') {
            return null;
        }

        $normalizedPhone = $this->normalizePhone($phone);
        if ($normalizedPhone === null) {
            return false;
        }

        try {
            $response = $this->client()->post('/chat/whatsappNumbers/'.rawurlencode($instanceName), [
                'numbers' => [$normalizedPhone],
            ]);

            if (! $response->successful()) {
                return null;
            }

            $payload = $response->json();
            if (is_array($payload) && isset($payload[0]) && is_array($payload[0]) && array_key_exists('exists', $payload[0])) {
                return (bool) $payload[0]['exists'];
            }

            return null;
        } catch (Throwable $e) {
            Log::warning('Evolution API checkWhatsAppNumber exception', [
                'instance' => $instanceName,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('services.evolution.url'))
            ->withHeaders([
                'apikey' => (string) config('services.evolution.api_key'),
                'Accept' => 'application/json',
            ])
            ->timeout((int) config('services.evolution.timeout', 15));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function extractQrCode(array $payload): ?string
    {
        $raw = $payload['base64']
            ?? $payload['qrcode']['base64']
            ?? null;

        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        return str_starts_with($raw, 'data:image')
            ? $raw
            : 'data:image/png;base64,'.$raw;
    }

    private function normalizeState(mixed $state): string
    {
        $value = strtolower((string) $state);

        return match ($value) {
            'open', 'connected' => 'open',
            'connecting', 'qrcode' => 'connecting',
            default => 'disconnected',
        };
    }
}
