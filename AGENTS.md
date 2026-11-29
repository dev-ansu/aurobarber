# Orientações para agentes — AuroBarber

## Projeto

O AuroBarber é uma aplicação Laravel SaaS desenvolvida pela Aurosoft para gestão de barbearias. Inclui agendamento online público, agenda diária da equipe, PDV de produtos, caixa, contas a pagar, comissões, CRM/fidelidade e painel SaaS Master de licenciamento, backups e governança.

## Fonte de contexto

Antes de uma alteração relevante, leia [PROJECT_STATUS.md](PROJECT_STATUS.md). Consulte [ARCHITECTURE.md](ARCHITECTURE.md) quando a tarefa envolver módulos, modelos, conexões PostgreSQL, autorização, multi-tenancy ou integrações. Consulte [CHANGELOG_DEV.md](CHANGELOG_DEV.md) quando decisões anteriores puderem afetar a tarefa. Consulte [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) para padrões visuais e componentes Filament/Blade.

A documentação deve acompanhar o código. Não trate documentos como prova de que uma integração está ativa ou validada em produção sem verificação explícita.

## Stack confirmada

- PHP `^8.3` / `8.4`, Laravel Framework, Filament 5, Livewire 4.
- Filament Shield + Spatie Laravel Permission.
- PostgreSQL 16 em produção (com schemas por barbearia) e SQLite `:memory:` nos testes unitários/feature padrão.
- Front-end: Vite + Tailwind CSS 4.
- Qualidade: Pest (`php artisan test`) e Laravel Pint (`vendor/bin/pint`).

## Regras permanentes de trabalho

1. **Segredos e dados sensíveis:** nunca leia, imprima ou versiona segredos de `.env`, credenciais, tokens, chaves ou dados pessoais reais de produção. Documente apenas nomes de variáveis de ambiente.
2. **Conexão única PostgreSQL (`pgsql`) e qualificação de schemas:**
   - O projeto usa **uma única conexão `pgsql`** (padrão Aurosoft; `pgsql_public` foi removida).
   - Todo model global (schema `public`) **deve** usar `App\Models\Concerns\UsesPublicSchema` (que qualifica `getTable()` como `public.<tabela>` em PostgreSQL), incluindo `Barbershop`, `User`, `Role`, `Permission`, `SecurityEvent`, `UserTrustedDevice`, `LandingLead`, `Page` e models `Saas*`.
   - Tabelas globais de infraestrutura (`sessions`, `cache`, `cache_locks`, `jobs`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, `barbershop_user`) usam qualificação `public.*` em PostgreSQL.
   - Todo model operacional de barbearia (schema `tenant_xxx`) **deve** usar `App\Models\Concerns\UsesTenantSchema` com nome de tabela não qualificado, resolvido via `search_path`.
3. **Troca de schema segura:** toda troca via `TenantService::switchToTenant()` fora do middleware HTTP deve sanitizar o nome com `TenantService::sanitizeSchemaName()` e restaurar o contexto público em `finally { $tenantService->switchToPublic(); }`. O middleware `ResolveTenantSchema` restaura o `search_path` em `terminate()`.
4. **Migrations em produção:** ao criar novas migrations que afetam tabelas de tenant, o deploy na VPS **sempre** exige `php artisan migrate --force` seguido de `php artisan saas:migrate-tenants`. Nunca execute `migrate:fresh` em produção.
5. **Autorização no servidor:** esconder um botão na interface Filament não substitui autorização. Preserve Policies, `canAccessPanel`, `canAccessTenant`, `isRestrictedBarber()` e permissões do Shield.
6. **Dados de clientes (LGPD):** contatos sensíveis usam `SensitiveClientData` (`Crypt`/`APP_KEY` + hashes HMAC) e acesso auditado via `SensitiveClientDataAccess`. Preserve mascaramento e auditoria em telas, relatórios e logs.
7. **Rotas públicas e segurança HTTP:** formulários e endpoints públicos devem manter `throttle`, validação rigorosa no servidor, honeypot/Turnstile quando aplicável, `SecurityHeaders` e `ValidateTenantSessionBinding`.
8. **Backups e Restore Sandbox:** ambientes temporários de teste de restauração utilizam schemas efêmeros e nunca alteram dados de produção; o histórico em `saas_restore_test_runs` deve ser preservado para auditoria.
9. **Testes e formatação obrigatórios:** toda alteração de código PHP deve ser validada com `php artisan test` e formatada com `vendor/bin/pint`.

## Manutenção dos documentos

Ao concluir uma tarefa que mude comportamento, atualize os documentos impactados:
- `PROJECT_STATUS.md`: estado atual, entregas e pendências.
- `ARCHITECTURE.md`: novos modelos, conexões, middlewares ou módulos.
- `CHANGELOG_DEV.md`: resumo técnico das mudanças relevantes.
- `AGENTS.md`: apenas novas regras permanentes.
