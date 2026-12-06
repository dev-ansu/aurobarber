<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Barbershop;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\EvolutionApiService;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Collection;
use UnitEnum;

class WaitlistPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-queue-list';

    protected static string|UnitEnum|null $navigationGroup = 'Atendimento';

    protected static ?string $navigationLabel = 'Lista de Espera';

    protected static ?string $title = 'Lista de Espera Inteligente';

    protected static ?string $slug = 'lista-espera';

    protected static ?int $navigationSort = 25;

    protected string $view = 'filament.pages.waitlist-page';

    public string $statusFilter = 'waiting'; // waiting, notified, booked, all

    public static function canAccess(): bool
    {
        return auth()->user() instanceof User
            && Filament::getTenant() !== null;
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return 'full';
    }

    public function getEntriesProperty(): Collection
    {
        $tenant = Filament::getTenant();
        $user = auth()->user();

        if (! ($tenant instanceof Barbershop)) {
            return collect();
        }

        $query = WaitlistEntry::query()
            ->where('barbershop_id', $tenant->id)
            ->whereDate('desired_date', '>=', today()->toDateString())
            ->with(['professional', 'service'])
            ->orderBy('desired_date')
            ->orderBy('created_at');

        if ($user?->isRestrictedBarber()) {
            $proId = $user->resolveProfessionalId($tenant->id) ?? 0;
            $query->where(function ($sub) use ($proId): void {
                $sub->whereNull('professional_id')->orWhere('professional_id', $proId);
            });
        }

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        return $query->get();
    }

    public function notifyEntry(int $entryId): void
    {
        $tenant = Filament::getTenant();
        if (! ($tenant instanceof Barbershop)) {
            return;
        }

        $entry = $this->findScopedEntry($tenant, $entryId);
        if (! $entry) {
            return;
        }

        $dateBr = $entry->desired_date?->format('d/m/Y') ?? '';
        $bookingUrl = url("/{$tenant->slug}");
        $message = "✂️ Olá, *{$entry->client_name}*!\n\n"
            ."Surgiu uma vaga na *{$tenant->name}* para o dia *{$dateBr}*!\n"
            ."Garanta seu horário agora mesmo pelo link:\n{$bookingUrl}";

        $sentViaApi = false;
        if ($tenant->isWhatsAppConnected() && $tenant->canSendRealWhatsApp() && filled($entry->client_phone)) {
            $result = app(EvolutionApiService::class)->sendText(
                $tenant->whatsappInstanceName(),
                (string) $entry->client_phone,
                $message,
            );
            $sentViaApi = (bool) ($result['ok'] ?? false);
        }

        $entry->update([
            'status' => 'notified',
            'notified_at' => now(),
        ]);

        Notification::make()
            ->title($sentViaApi ? 'Cliente avisado no WhatsApp!' : 'Cliente marcado como avisado')
            ->body($sentViaApi
                ? "Enviamos o aviso de vaga disponível para {$entry->client_name}."
                : 'WhatsApp automático indisponível ou em modo demo — status atualizado para Avisado.')
            ->success()
            ->send();
    }

    public function markBooked(int $entryId): void
    {
        $tenant = Filament::getTenant();
        if (! ($tenant instanceof Barbershop)) {
            return;
        }

        $entry = $this->findScopedEntry($tenant, $entryId);
        if (! $entry) {
            return;
        }

        $entry->update(['status' => 'booked']);

        Notification::make()
            ->title('Marcado como agendado!')
            ->success()
            ->send();
    }

    public function cancelEntry(int $entryId): void
    {
        $tenant = Filament::getTenant();
        if (! ($tenant instanceof Barbershop)) {
            return;
        }

        $entry = $this->findScopedEntry($tenant, $entryId);
        if (! $entry) {
            return;
        }

        $entry->update(['status' => 'cancelled']);

        Notification::make()
            ->title('Removido da lista de espera.')
            ->info()
            ->send();
    }

    private function findScopedEntry(Barbershop $tenant, int $entryId): ?WaitlistEntry
    {
        $user = auth()->user();

        if (! $user || ! $user->canAccessTenant($tenant)) {
            return null;
        }

        return WaitlistEntry::query()
            ->where('barbershop_id', $tenant->id)
            ->when($user->isRestrictedBarber(), function ($query) use ($user, $tenant): void {
                $proId = $user->resolveProfessionalId($tenant->id) ?? 0;
                $query->where(fn ($sub) => $sub->whereNull('professional_id')->orWhere('professional_id', $proId));
            })
            ->find($entryId);
    }
}
