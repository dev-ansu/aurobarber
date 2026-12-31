# Arquitetura — AuroBarber

## Visão Geral

O AuroBarber é uma aplicação Laravel + Filament 5 com dois painéis administrativos e rotas públicas de agendamento:

- **Painel Administrativo da Barbearia (`/admin/{tenant}`):** `App\Providers\Filament\AdminPanelProvider` — operação diária (Agenda Diária, Agendamentos, Profissionais, Serviços, Produtos/PDV, Caixa, Contas a Pagar, Comissões, Clientes, Relatórios e Assinatura). Centralizado no domínio principal (`aurobarber.com.br/admin/{slug}`, com `barber.aurosoft.com.br/admin/{slug}` mantido em paralelo como `APP_LEGACY_HOSTS`; acessos a `/admin` em subdomínio de barbearia redirecionam para o domínio principal).
- **Painel SaaS Master (`/saas` ou `master.aurobarber.com.br`):** `App\Providers\Filament\SaasPanelProvider` — governança da plataforma (Barbearias, Planos, Cobrança/Comprovantes PIX, CMS da Landing Page, Leads, Regras de Segurança, Backups, Restore Sandbox e Logs). Só é registrado quando `SAAS_ENABLED=true`, restrito a `role = 'master_admin'` e protegido por gate de acesso secreto (`RequireSaasAccessGate` + `SaasGateController` via `SAAS_PANEL_DOMAIN`, `SAAS_GATE_PATH`, `SAAS_GATE_TOKEN` e cookie host-only HMAC com *sliding expiration*).
- **Área Pública (`/` , `/{slug}` e `{slug}.aurobarber.com.br`):** Landing Page dinâmica (CMS), diretório público de barbearias (`/buscar` via `BarbershopDirectoryController`), **App Mobile PWA dedicado** (`/app`, `/baixar-app` e white-label `/{slug}/app` ou `{slug}.aurobarber.com.br/app`), captura de leads, cadastro self-service com teste grátis (`/comecar` via `SelfServiceTrialController` + `TrialProvisioningService`), páginas legais (`/termos`, `/privacidade`), avaliação pós-atendimento (`/{slug}/avaliar/{token}` ou `/avaliar/{token}` no subdomínio), autoatendimento do cliente (`/{slug}/agendamento/{token}` ou `/agendamento/{token}`), portal do cliente por telefone (`/{slug}/meus-agendamentos` ou `/meus-agendamentos`) e agendamento online (`/{slug}` ou `/` no subdomínio, `/slots`, `/book`).

---

## Multi-Tenancy e Conexão Única PostgreSQL (Padrão Aurosoft)

Em produção (PostgreSQL), o sistema opera com **uma única conexão `pgsql`** e **isolamento por schema (`tenant_<slug>`)** controlado por `App\Services\TenantService` e `App\Http\Middleware\ResolveTenantSchema`:

- **Tabelas globais (`public.*`):** qualificadas explicitamente via `App\Models\Concerns\UsesPublicSchema::getTable()` e nas configurações de `session.php`, `cache.php`, `queue.php` e `permission.php`.
- **Tabelas operacionais do tenant (`search_path = "<tenant_schema>", public`):** nomes não qualificados resolvidos dinamicamente para o schema da barbearia ativa (ou `public` em modo retrocompatível quando `schema_name` é nulo).

### Classificação dos Models

- **Schema `public` (`UsesPublicSchema` → `public.<tabela>`):**
  `Barbershop`, `BarbershopModule`, `User`, `Role`, `Permission`, `SecurityEvent`, `UserTrustedDevice`, `LandingLead`, `Page`, `SaasModule`, `SaasPlan`, `SaasSetting`, `SaasBillingSetting`, `SaasBackupSetting`, `SaasPaymentSubmission`, `SaasPaymentReceipt`, `SaasPlanChangeRequest`, `SaasRestoreTestRun`, `SecurityAccessRule`.
- **Schema do tenant (`UsesTenantSchema` → tabela não qualificada via `search_path`):**
  `Appointment`, `BarbershopClient`, `CashMovement`, `ClubPlan`, `ClientSubscription`, `CommissionPayout`, `FinancialType`, `Payable`, `Product`, `ProductSale`, `Professional`, `Service`, `WaitlistEntry`.

> **Benefícios da conexão única (`pgsql`):** elimina propagação indevida de conexões no Eloquent, garante atomicidade real de `DB::transaction()` entre `public.*` e `tenant_*`, reduz pela metade o número de conexões PostgreSQL na VPS compartilhada com o Aurosoft e mantém integridade referencial das FKs de tenant apontando para `public.barbershops(id)` e `public.users(id)`.

### Ciclo de Requisição e Segurança HTTP (`bootstrap/app.php`)

1. `trustProxies`: configurável via `TRUSTED_PROXIES` (padrão `127.0.0.1,::1` para proxy reverso local).
2. `SecurityHeaders` (global): aplica `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` e `Strict-Transport-Security` (HTTPS/produção).
3. `EnsureLivewireChildrenMemoExists` + `ResolveTenantSchema` (web prepend): resolve o tenant (host → rota/slug → contexto Filament → Referer autorizado → sessão), ativa o `search_path` do tenant e o `team_id` (`barbershop_id`) do Spatie Permission via `PermissionTeamResolver`, restaurando `public` e `team_id = 0` em `terminate()`.
4. `ValidateTenantSessionBinding` (web append): valida vínculo de host, bloqueia acesso cruzado a tenant não autorizado (incluindo requisições `livewire/*` e `X-Livewire`) e honra revogação administrativa (`force_logout_user_{id}`).
5. Timeouts defensivos PostgreSQL (`config/database.php`): `statement_timeout` (20s web / 0 CLI), `lock_timeout` (10s web / 0 CLI) e `idle_in_transaction_session_timeout` (60s).

---

## Módulos Principais

- **Agenda Diária (`App\Filament\Pages\DailySchedule`):** visualização por profissional, encaixe rápido, edição/reagendamento, conclusão com checkout integrado (`CheckoutService`), pagamento dividido e venda opcional de produtos.
- **WhatsApp & Automações (`App\Filament\Pages\WhatsAppAutomationPage`):** integração com Evolution API v2 (`EvolutionApiService`) com instância isolada por barbearia, conexão via QR Code, disparos assíncronos (`SendAppointmentWhatsAppJob` + `WhatsAppNotificationService`), lembretes via cron (`aurobarber:send-appointment-reminders`) e autoatendimento público do cliente (`ClientAppointmentController` em `/{slug}/agendamento/{token}`).
- **Financeiro & Comissões:** `CheckoutService`, `CashRegisterPage`, `PayableResource`, `ReceivedPaymentsPage` (`ReceivedPaymentsService`), `MonthlyDrePage` (`MonthlyDreService`), `FinancialType`, `CommissionsPage` e `CommissionPayout`.
- **Privacidade & Segurança:** `SensitiveClientData` (criptografia e HMAC de telefone/e-mail), `SensitiveClientDataAccess` (auditoria de visualização), MFA (App + E-mail), `CheckSecurityAccessRules` e `EnsurePasswordIsChanged`.
- **Backups & Disaster Recovery:** `SaasBackupCommand`, `CreateSystemBackup`, `SaasRestoreTestCommand` e `CleanupRestoreTestsCommand`.

---

## Saúde e Manutenção de Schemas de Tenant

- A migration `2026_11_28_233000_repoint_tenant_foreign_keys_to_public_schema` reaponta FKs de `barbershop_id`, `user_id` e `created_by_id` nos schemas `tenant_*` para `public.barbershops(id)` e `public.users(id)` sem alterar dados existentes.
- O comando `php artisan aurobarber:sync-tenant-health [--tenant=marinho] [--dry-run]` audita contagens de registros e ressincroniza todas as sequences PostgreSQL dos tenants (prevenindo colisões `SQLSTATE[23505]`).
