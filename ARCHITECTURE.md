# Arquitetura — AuroBarber

## Visão Geral

O AuroBarber é uma aplicação Laravel + Filament 5 com dois painéis administrativos e rotas públicas de agendamento:

- **Painel Administrativo da Barbearia (`/admin/{tenant}`):** `App\Providers\Filament\AdminPanelProvider` — operação diária (Agenda Diária, Agendamentos, Profissionais, Serviços, Produtos/PDV, Caixa, Contas a Pagar, Comissões, Clientes, Relatórios e Assinatura).
- **Painel SaaS Master (`/saas`):** `App\Providers\Filament\SaasPanelProvider` — governança da plataforma (Barbearias, Planos, Cobrança/Comprovantes PIX, CMS da Landing Page, Leads, Regras de Segurança, Backups, Restore Sandbox e Logs). Só é registrado quando `SAAS_ENABLED=true` e restrito a `role = 'master_admin'`.
- **Área Pública (`/` e `/{slug}`):** Landing Page dinâmica (CMS), captura de leads, páginas legais (`/termos`, `/privacidade`), avaliação pós-atendimento (`/avaliar/{appointment}`) e agendamento online (`/{slug}`, `/{slug}/slots`, `/{slug}/book`).

---

## Multi-Tenancy e Conexões PostgreSQL

Em produção (PostgreSQL), o sistema opera atualmente com **isolamento por schema (`tenant_<slug>`)** controlado por `App\Services\TenantService` e `App\Http\Middleware\ResolveTenantSchema`, utilizando duas conexões em `config/database.php`:

- **`pgsql_public` (`search_path = public`):** tabelas globais e de governança SaaS.
- **`pgsql` (`search_path = "<tenant_schema>", public`):** tabelas operacionais da barbearia ativa na requisição.

### Classificação dos Models

- **Schema `public` (`pgsql_public` — `UsesPublicSchema` ou override direto):**
  `Barbershop`, `User`, `Role`, `Permission`, `SecurityEvent`, `UserTrustedDevice`, `LandingLead`, `Page`, `SaasPlan`, `SaasSetting`, `SaasBillingSetting`, `SaasBackupSetting`, `SaasPaymentSubmission`, `SaasPaymentReceipt`, `SaasPlanChangeRequest`, `SaasRestoreTestRun`, `SecurityAccessRule`.
- **Schema do tenant (`pgsql` — `UsesTenantSchema`):**
  `Appointment`, `BarbershopClient`, `CashMovement`, `CommissionPayout`, `FinancialType`, `Payable`, `Product`, `ProductSale`, `Professional`, `Service`.

> **Regra crítica de Eloquent:** `UsesTenantSchema` retorna explicitamente `'pgsql'` quando o driver padrão é `pgsql`. Isso impede que `HasRelationships::newRelatedInstance()` propague `'pgsql_public'` quando relacionamentos de tenant são chamados a partir de `Barbershop` ou `User` (ex.: `$tenant->appointments()`, `$tenant->professionals()`, `$user->professional()`).

### Ciclo de Requisição e Segurança HTTP (`bootstrap/app.php`)

1. `trustProxies`: configurável via `TRUSTED_PROXIES` (padrão `127.0.0.1,::1` para proxy reverso local).
2. `SecurityHeaders` (global): aplica `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` e `Strict-Transport-Security` (HTTPS/produção).
3. `EnsureLivewireChildrenMemoExists` + `ResolveTenantSchema` (web prepend): resolve o tenant (host → rota/slug → contexto Filament → Referer → sessão), ativa o `search_path` do tenant e restaura `public` em `terminate()`.
4. `ValidateTenantSessionBinding` (web append): valida vínculo de host, bloqueia acesso cruzado a tenant não autorizado e honra revogação administrativa (`force_logout_user_{id}`).
5. Timeouts defensivos PostgreSQL (`config/database.php`): `statement_timeout` (20s web / 0 CLI), `lock_timeout` (10s web / 0 CLI) e `idle_in_transaction_session_timeout` (60s).

---

## Módulos Principais

- **Agenda Diária (`App\Filament\Pages\DailySchedule`):** visualização por profissional, encaixe rápido, edição/reagendamento, conclusão com checkout integrado (`CheckoutService`), pagamento dividido e venda opcional de produtos.
- **Financeiro & Comissões:** `CheckoutService`, `CashRegisterPage`, `PayableResource`, `FinancialType`, `CommissionsPage` e `CommissionPayout`.
- **Privacidade & Segurança:** `SensitiveClientData` (criptografia e HMAC de telefone/e-mail), `SensitiveClientDataAccess` (auditoria de visualização), MFA (App + E-mail), `CheckSecurityAccessRules` e `EnsurePasswordIsChanged`.
- **Backups & Disaster Recovery:** `SaasBackupCommand`, `CreateSystemBackup`, `SaasRestoreTestCommand` e `CleanupRestoreTestsCommand`.

---

## Evolução Planejada (Fase 4 — Convergência Total ao Aurosoft)

A arquitetura alvo para a Fase 4 elimina a segunda conexão `pgsql_public`, qualifica tabelas SaaS via `getTable()` (`public.*`) e torna cada schema `tenant_xxx` 100% autocontido (com seus próprios `users`, `roles`, `permissions` e cookies isolados por subdomínio), exigindo janela programada de migração na VPS.
