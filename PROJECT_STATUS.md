# Status do Projeto — AuroBarber

Última atualização: **2026-11-28**

## Estado Geral

- **Aplicação:** operacional em produção na `aurosoft-vps` (`/var/www/aurobarber`, PostgreSQL multi-schema).
- **Suíte de testes automatizados:** 100% verde em SQLite + job dedicado de multi-tenancy PostgreSQL 16 configurado no GitHub Actions (`.github/workflows/quality.yml`).

---

## Entregas Recentes Concluídas

- **Correção da Agenda Diária ("Agendamento não encontrado ou não acessível."):** criado trait `UsesTenantSchema` aplicado aos 10 models de tenant, impedindo herança indevida de `pgsql_public` em relacionamentos a partir de `Barbershop` e `User`.
- **Blindagem de models globais (`UsesPublicSchema`):** fixados `Role`, `Permission` (`App\Models\Permission`), `SecurityEvent`, `UserTrustedDevice`, `LandingLead`, `Page` e `SaasRestoreTestRun` em `pgsql_public`.
- **Correção de `EditRole` / `CreateRole`:** excluído o campo `description` da lista de permissões e filtrados valores nulos/vazios, resolvendo o erro de produção `Argument #1 ($permission) must be of type string, null given`.
- **Segurança HTTP e Banco (Padrão Aurosoft):**
  - Adicionados middlewares `SecurityHeaders` e `ValidateTenantSessionBinding`.
  - Adicionado `terminate()` em `ResolveTenantSchema` para restaurar `search_path` para `public`.
  - Configurados `TRUSTED_PROXIES` e timeouts defensivos PostgreSQL (`statement_timeout`, `lock_timeout`, `idle_in_transaction_session_timeout`).
- **Qualidade & CI:** corrigidos `BarberAgendaIsolationTest` e `BarbershopSlugReuseTest` (índice parcial no SQLite); adicionado job `postgres-tenancy` no `.github/workflows/quality.yml`.
- **Documentação & Governança:** criados `AGENTS.md`, `ARCHITECTURE.md`, `PROJECT_STATUS.md`, `DESIGN_SYSTEM.md`, `CHANGELOG_DEV.md`, `docs/MANUAL_DE_IMPLANTACAO_VPS.md` e `docs/PLANO_DE_RECUPERACAO_DE_DESASTRE.md`.

---

## Pendências Operacionais e Próximas Etapas

1. **Deploy na VPS (`/var/www/aurobarber`):**
   - Subir as correções e rodar `php artisan migrate --force`, `php artisan saas:migrate-tenants` e `php artisan optimize:clear` (resolve colunas pendentes como `amount_paid` e `financial_type_id` em `payables` nos schemas de tenant).
2. **Verificação de sequences nos tenants da VPS:**
   - Auditar sequences de `appointments` (e demais tabelas operacionais) nos schemas `tenant_*` para evitar colisões `appointments_pkey` observadas nos logs de 19–20/11.
3. **Fase 4 (janela programada):**
   - Migração estrutural multi-tenant para o padrão 100% Aurosoft (1 conexão única `pgsql`, tabelas SaaS qualificadas `public.*` e tenants autocontidos com usuários/cargos/cookies próprios por subdomínio).
