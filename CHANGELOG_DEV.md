# Changelog Técnico — AuroBarber

## 2026-11-28 — Redesign Split-Screen das Telas de Login (`/admin/login` e `/saas/login`)

- Criada view customizada `resources/views/filament/pages/auth/login.blade.php` usando `filament-panels::components.layout.base`, com layout split-screen responsivo (painel editorial da marca à esquerda no desktop + card de autenticação à direita com suporte a modo claro/escuro).
- Atualizada `App\Filament\Pages\Auth\Login` com variação visual diferenciada para `/admin/login` (âmbar) e `/saas/login` (`SAAS MASTER` em azul/âmbar), ícones nos campos de e-mail e senha, botão de entrada destacado, títulos contextuais para o passo de 2FA, link "Voltar ao site" e rodapé institucional Aurosoft (Termos e Privacidade).
- Adicionados estilos escopados em `resources/css/filament/admin/theme.css` e assets recompilados via `npm run build`.
- Adicionado teste de cobertura `tests/Feature/LoginPageDesignTest.php`.

## 2026-11-28 — Blindagem Multi-Tenant, Segurança HTTP e Padrão Aurosoft (Fases 1–3)

### Multi-Tenancy e Relacionamentos
- Criado trait `App\Models\Concerns\UsesTenantSchema` e aplicado aos 10 models operacionais de tenant (`Appointment`, `BarbershopClient`, `CashMovement`, `CommissionPayout`, `FinancialType`, `Payable`, `Product`, `ProductSale`, `Professional`, `Service`), corrigindo o bug *"Agendamento não encontrado ou não acessível."* na Agenda Diária causado pela propagação de `pgsql_public` via `$tenant->appointments()`.
- Criado `App\Models\Permission` com `UsesPublicSchema` (configurado em `config/permission.php`) e aplicado `UsesPublicSchema` em `Role`, `SecurityEvent`, `UserTrustedDevice`, `LandingLead`, `Page` e `SaasRestoreTestRun`.
- Adicionado `terminate()` em `App\Http\Middleware\ResolveTenantSchema` para restaurar `search_path` para `public` ao término de cada requisição HTTP.

### Cargos e Permissões
- Corrigidos `EditRole::mutateFormDataBeforeSave()` e `CreateRole::mutateFormDataBeforeCreate()` para excluir `description` da lista de permissões (preservando-o no salvamento do cargo) e filtrar valores nulos/vazios.

### Segurança e Banco de Dados
- Adicionado `App\Http\Middleware\SecurityHeaders` (global) e `App\Http\Middleware\ValidateTenantSessionBinding` (web).
- Configurado `TRUSTED_PROXIES` em `bootstrap/app.php` (padrão `127.0.0.1,::1`) e timeouts defensivos (`statement_timeout`, `lock_timeout`, `idle_in_transaction_session_timeout`) nas conexões `pgsql` e `pgsql_public` em `config/database.php`.
- Corrigida a rota `/admin/force-password-change` em `routes/web.php` para usar `barbershops()->first() ?? barbershop`.

### Qualidade, Testes, CI e Documentação
- Corrigidos `BarberAgendaIsolationTest` e `BarbershopSlugReuseTest` (preservação do índice parcial de `slug` no SQLite após alteração da tabela `barbershops`).
- Adicionados `TenancyConnectionsAndRolesTest` e `SecurityMiddlewareTest`.
- Adicionado job `postgres-tenancy` (PostgreSQL 16) no `.github/workflows/quality.yml`.
- Criada documentação viva padrão Aurosoft: `AGENTS.md`, `ARCHITECTURE.md`, `PROJECT_STATUS.md`, `DESIGN_SYSTEM.md`, `CHANGELOG_DEV.md`, `docs/MANUAL_DE_IMPLANTACAO_VPS.md` e `docs/PLANO_DE_RECUPERACAO_DE_DESASTRE.md`.
