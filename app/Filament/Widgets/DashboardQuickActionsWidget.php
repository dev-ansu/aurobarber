<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Auth\EditOwnProfile;
use App\Filament\Pages\CashRegisterPage;
use App\Filament\Pages\CommissionsPage;
use App\Filament\Pages\DailySchedule;
use App\Filament\Pages\ProductPosPage;
use App\Filament\Resources\BarbershopClientResource;
use App\Services\PwaManifestService;
use Filament\Widgets\Widget;

class DashboardQuickActionsWidget extends Widget
{
    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.dashboard-quick-actions-widget';

    protected function getViewData(): array
    {
        $tenant = filament()->getTenant();
        $user = auth()->user();

        if (! $tenant || ! $user) {
            return [
                'tenant' => null,
                'greeting' => 'Olá',
                'firstName' => '',
                'todayLabel' => '',
                'logoUrl' => '',
                'scheduleUrl' => null,
                'actions' => [],
                'publicUrl' => null,
            ];
        }

        $hour = (int) now()->format('H');
        $greeting = match (true) {
            $hour < 12 => 'Bom dia',
            $hour < 18 => 'Boa tarde',
            default => 'Boa noite',
        };

        $firstName = trim(explode(' ', (string) $user->name)[0] ?? '');
        $isRestrictedBarber = method_exists($user, 'isRestrictedBarber') && $user->isRestrictedBarber();
        $scheduleUrl = null;

        try {
            if (DailySchedule::canAccess()) {
                $scheduleUrl = DailySchedule::getUrl();
            }
        } catch (\Throwable) {
        }

        $actions = [];

        if ($scheduleUrl) {
            $actions[] = [
                'label' => $isRestrictedBarber ? 'Minha Agenda' : 'Agenda Diária',
                'subtitle' => 'Horários de hoje',
                'url' => $scheduleUrl,
                'icon' => 'heroicon-o-calendar-days',
                'tone' => 'amber',
                'navigate' => true,
            ];
        }

        if ($isRestrictedBarber) {
            try {
                if (CommissionsPage::canAccess()) {
                    $actions[] = [
                        'label' => 'Comissões',
                        'subtitle' => 'Meus ganhos',
                        'url' => CommissionsPage::getUrl(),
                        'icon' => 'heroicon-o-banknotes',
                        'tone' => 'emerald',
                        'navigate' => true,
                    ];
                }
            } catch (\Throwable) {
            }

            $actions[] = [
                'label' => 'Link Agendar',
                'subtitle' => 'Enviar cliente',
                'url' => null,
                'action' => 'share',
                'icon' => 'heroicon-o-share',
                'tone' => 'sky',
                'navigate' => false,
            ];

            try {
                $actions[] = [
                    'label' => 'Meu Perfil',
                    'subtitle' => 'Conta e senha',
                    'url' => EditOwnProfile::getUrl(['tenant' => $tenant->slug]),
                    'icon' => 'heroicon-o-user-circle',
                    'tone' => 'slate',
                    'navigate' => true,
                ];
            } catch (\Throwable) {
            }
        } else {
            try {
                if (CashRegisterPage::canAccess()) {
                    $actions[] = [
                        'label' => 'Caixa do Dia',
                        'subtitle' => 'Entradas e saídas',
                        'url' => CashRegisterPage::getUrl(),
                        'icon' => 'heroicon-o-banknotes',
                        'tone' => 'emerald',
                        'navigate' => true,
                    ];
                }
            } catch (\Throwable) {
            }

            try {
                if (ProductPosPage::canAccess()) {
                    $actions[] = [
                        'label' => 'Venda PDV',
                        'subtitle' => 'Produtos balcão',
                        'url' => ProductPosPage::getUrl(),
                        'icon' => 'heroicon-o-shopping-bag',
                        'tone' => 'sky',
                        'navigate' => true,
                    ];
                }
            } catch (\Throwable) {
            }

            try {
                if (BarbershopClientResource::canViewAny()) {
                    $actions[] = [
                        'label' => 'Clientes',
                        'subtitle' => 'CRM e fidelidade',
                        'url' => BarbershopClientResource::getUrl(),
                        'icon' => 'heroicon-o-users',
                        'tone' => 'violet',
                        'navigate' => true,
                    ];
                }
            } catch (\Throwable) {
            }
        }

        return [
            'tenant' => $tenant,
            'greeting' => $greeting,
            'firstName' => $firstName,
            'todayLabel' => ucfirst(now()->locale('pt_BR')->translatedFormat('l, d \\d\\e M')),
            'logoUrl' => PwaManifestService::resolveBarbershopFavicon($tenant),
            'scheduleUrl' => $scheduleUrl,
            'actions' => array_slice($actions, 0, 4),
            'publicUrl' => $tenant->publicUrl(),
        ];
    }
}
