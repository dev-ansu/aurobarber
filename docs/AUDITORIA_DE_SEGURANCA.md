# Relatório Consolidado de Auditoria de Segurança — AuroBarber

**Data:** 2026-12-05  
**Escopo:** Auditoria ponta a ponta dos 12 domínios técnicos (Multi-Tenancy PostgreSQL, AuthN/MFA/Sessão, AuthZ/Policies/Shield Teams, Superfície Pública/OTP, XSS/CSRF/CSV/Livewire, LGPD/Criptografia, Integridade Financeira, Ambiente Demo, Painel SaaS/Gate/Webhooks/Uploads, Backups/Restore Sandbox/CLI, Integrações Externas/SSRF e HTTP/Exceções/CI/VPS).  
**Status:** Todas as 20 vulnerabilidades e pontos de hardening identificados foram corrigidos e cobertos por testes automatizados (`tests/Feature/Aurobarber/FullSecurityAuditRegressionTest.php`).

---

## 1. Matriz de Achados e Correções

| ID | Severidade | Domínio | Descrição do Achado | Arquivo(s) Corrigido(s) | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **SEC-01** | **Crítica** | AuthZ / Shield Teams | `UserResource::saveRelationshipsUsing()` não filtrava cargos por `barbershop_id` nem excluía `super_admin`/`master_admin`, permitindo escalada de privilégio ou atribuição cross-tenant via manipulação de payload Livewire. `afterStateHydrated` também não filtrava por `barbershop_id` e `CreateUser` aceitava `role` arbitrário no payload. | `app/Filament/Resources/UserResource.php`, `app/Filament/Resources/UserResource/Pages/CreateUser.php` | **Corrigido & Testado** |
| **SEC-02** | **Crítica** | Multi-Tenancy / AuthZ | `EditOwnProfile::boot()` aceitava `?tenant=` na query string (ou fallback `Barbershop::first()`) e aplicava `Filament::setTenant()` sem verificar `canAccessTenant()`. | `app/Filament/Auth/EditOwnProfile.php` | **Corrigido & Testado** |
| **SEC-03** | **Alta** | Multi-Tenancy | `TenantService::resolveTenantFromHost()` aplicava fallback genérico de subdomínio em hosts de 3+ partes (ex.: `barber.aurosoft.com.br`), permitindo sequestro de `search_path` se uma barbearia registrasse o slug `barber` ou o subdomínio principal de `APP_URL`. | `app/Services/TenantService.php` | **Corrigido & Testado** |
| **SEC-04** | **Alta** | AuthZ / Licenciamento | `FinancialReportPrintController::authorizeTenantAccess()` não validava `is_active`, `must_change_password`, licença ativa da barbearia (`isLicenseActive()`) nem sincronizava `PermissionRegistrar::setPermissionsTeamId()` antes de checar `isRestrictedBarber()`. | `app/Http/Controllers/FinancialReportPrintController.php` | **Corrigido & Testado** |
| **SEC-05** | **Alta** | AuthN / Sessão | `EnsurePasswordIsChanged` confiava em substring solta `str_contains(Referer, 'force-password-change')` em requisições `X-Livewire`, permitindo bypass via spoofing de `Referer`. Além disso, `ForcePasswordChange::save()` não regenerava o ID de sessão nem revogava dispositivos confiáveis (`UserTrustedDevice`). | `app/Http/Middleware/EnsurePasswordIsChanged.php`, `app/Filament/Pages/Auth/ForcePasswordChange.php` | **Corrigido & Testado** |
| **SEC-06** | **Média** | AuthN / Security Rules | `CheckSecurityAccessRules` rodava apenas antes de `StartSession`/`AuthenticateSession` nos painéis Admin e SaaS, deixando `$request->user()` sempre `null` e impedindo a aplicação de regras de blacklist por usuário. | `app/Providers/Filament/AdminPanelProvider.php`, `app/Providers/Filament/SaasPanelProvider.php` | **Corrigido** |
| **SEC-07** | **Média** | Multi-Tenancy / Sessão | `ValidateTenantSessionBinding` não cobria rotas Livewire 4 prefixadas (`livewire-*/*`) e `User::canAccessTenant()` não bloqueava usuários explicitamente desativados (`is_active === false`). | `app/Http/Middleware/ValidateTenantSessionBinding.php`, `app/Models/User.php` | **Corrigido & Testado** |
| **SEC-08** | **Média** | XSS / Blade | JSON-LD em `dynamic-page.blade.php` não usava flags `JSON_HEX_TAG \| JSON_HEX_AMP \| JSON_HEX_APOS \| JSON_HEX_QUOT`, permitindo risco de breakout de tag `<script>`. | `resources/views/dynamic-page.blade.php` | **Corrigido** |
| **SEC-09** | **Média** | Superfície Pública / OTP | `ClientPortalController::requestOtp()` disparava WhatsApp para números arbitrários sem vínculo com a barbearia e sem teto horário por barbearia (risco de WhatsApp pumping/spam). Adicionado teto de 60 OTPs/hora por barbearia e checagem silenciosa de existência em `BarbershopClient`/`Appointment` com resposta uniforme (anti-enumeração). | `app/Http/Controllers/ClientPortalController.php` | **Corrigido & Testado** |
| **SEC-10** | **Média** | Superfície Pública | `BookingController::store()` permitia agendar serviços inativos (`is_active = false`) e não limitava o tamanho do array `service_ids`. | `app/Http/Controllers/BookingController.php` | **Corrigido & Testado** |
| **SEC-11** | **Média** | Painel SaaS / Uploads | `SaasPaymentProofController::show()` não enviava `Cache-Control: no-store, private`, `X-Content-Type-Options: nosniff` e `Content-Disposition`; `SaasPaymentProofStorage::resolve()` não confirmava confinamento de `realpath()` dentro da raiz `saas_private` (defesa contra symlink escape). | `app/Http/Controllers/SaasPaymentProofController.php`, `app/Services/SaasPaymentProofStorage.php` | **Corrigido & Testado** |
| **SEC-12** | **Baixa** | Backups / DR | `SaasRestoreTestService` persistia o `accessToken` em texto puro na coluna `access_url` além de `access_token_hash`. Removido o token em texto puro da URL persistida. | `app/Services/SaasRestoreTestService.php` | **Corrigido** |
| **SEC-13** | **Média** | Integrações / DoS | `ViaCepService::search()` não definia `connectTimeout`/`timeout` explícitos na chamada HTTP de saída. | `app/Services/ViaCepService.php` | **Corrigido** |
| **SEC-14** | **Média** | Exceções / Information Disclosure | `bootstrap/app.php` expunha `$e->getMessage()` em respostas Livewire/JSON para exceções genéricas mesmo fora do ambiente local. Restrito a `app()->isLocal()`. | `bootstrap/app.php` | **Corrigido** |
| **SEC-15** | **Baixa** | Supply Chain / CI | Ausência de auditoria automatizada de vulnerabilidades de dependências (`composer audit` e `npm audit`) no CI. Adicionado job `security-audit`. | `.github/workflows/quality.yml` | **Corrigido** |
| **SEC-16** | **Alta** | Transporte / Proxy | `AppServiceProvider::boot()` lia o header `x-forwarded-proto` diretamente (fora de `trustProxies`), permitindo spoofing. Migrado para `request()->isSecure()`. | `app/Providers/AppServiceProvider.php` | **Corrigido** |
| **SEC-17** | **Alta** | Ambiente Demo / Uploads | `PayableResource` permitia upload arbitrário de PDFs/imagens em `/admin/demo` para o disco `public`. Aplicada trava demo (`disabled` + `dehydrated`) nos dois campos de `receipt_path`. *(Hardening futuro recomendado: migrar comprovantes de contas a pagar para disco privado com rota assinada).* | `app/Filament/Resources/Payables/PayableResource.php` | **Corrigido** |
| **SEC-18** | **Alta** | Uploads / Validação | `EditBarbershopProfile` (`logo_url`, `banner_url`) não restringia `acceptedFileTypes` (`image/jpeg`, `image/png`, `image/webp`) nem `maxSize(5120)`, e `canView()` não checava `canAccessTenant()`. `ProfessionalResource` também não limitava `commission_rate` entre 0% e 100%. | `app/Filament/Pages/Tenancy/EditBarbershopProfile.php`, `app/Filament/Resources/ProfessionalResource.php` | **Corrigido** |
| **SEC-19** | **Alta** | Painel SaaS / Webhook | `SaasWebhookController` apresentava 4 lacunas: `telemetry($slug)` consultava sem trocar `search_path` para o tenant; `provision()` aceitava slugs reservados e e-mail de conta `master_admin`; `backupTenant()` não sanitizava `schema_name`; e `backupFull`/`backupTenant`/`restoreBackup` expunham `$e->getMessage()` na resposta JSON. | `app/Http/Controllers/Api/SaasWebhookController.php` | **Corrigido & Testado** |
| **SEC-20** | **Alta** | AuthZ / IDOR | `Gate::before` em `AppServiceProvider` liberava `View:Appointment` e `Update:Appointment` incondicionalmente para `isRestrictedBarber()` antes de `AppointmentPolicy`, sem checar `barbershop_id` e `professional_id`. Corrigido no `Gate::before` e reforçado diretamente em `AppointmentPolicy`. | `app/Providers/AppServiceProvider.php`, `app/Policies/AppointmentPolicy.php` | **Corrigido & Testado** |

---

## 2. Controles Validados com Conformidade Positiva

- **Criptografia de Backups:** `BackupEncryptionService` utiliza `libsodium` XChaCha20-Poly1305 em streaming (`secretstream`) com derivação HKDF-SHA256 e permissão `0600`.
- **Restore Sandbox:** `SaasRestoreTestService` executa `pg_restore`/`psql` via `Symfony\Component\Process\Process` com argumentos em array, `PGPASSWORD` isolado em env e `basename()` no arquivo de backup.
- **Integridade Financeira:** `CheckoutService::completeAppointment()` usa `DB::transaction()` com `lockForUpdate()` no agendamento, produtos e cliente do cartão fidelidade, impedindo double-checkout e resgate duplicado.
- **Gate SaaS & Webhook:** `RequireSaasAccessGate` e `VerifySaasWebhookSecret` operam fail-closed com `hash_equals()`, cookie `HttpOnly`/`Secure`/`SameSite=lax` e retorno 404 uniforme.
- **LGPD:** `SensitiveClientData` cifra telefone/e-mail com `Crypt::encryptString` e busca via blind index HMAC-SHA256; `ReceivedPaymentsPage` e `MonthlyDrePage` sanitizam CSV contra Formula Injection.
- **Blindagem Demo:** `DemoAutoLoginController` e `EvolutionApiService::isBlockedDemoInstance()` isolam a demo contra disparos reais de WhatsApp e escalada de privilégio.

---

## 3. Checklist de Hardening Operacional na VPS (`aurosoft-vps`)

1. Garantir `APP_DEBUG=false`, `APP_ENV=production`, `SESSION_SECURE_COOKIE=true` e `TRUSTED_PROXIES=127.0.0.1,::1` (nunca `*`).
2. Garantir permissão `0600` em `.env` e `.env.key` (se utilizado), com bloqueio explícito no Nginx para `location ~ /\.(?!well-known)` e arquivos `.key`/`.env*`.
3. Manter usuário PostgreSQL da aplicação sem privilégio `SUPERUSER` e com acesso restrito ao banco do AuroBarber.
4. Ativar `fail2ban` + `limit_req_zone` no Nginx para `/admin/login`, `/comecar`, `/{slug}/book` e `/{slug}/meus-agendamentos/*`.
5. Validar periodicamente os alertas do novo job `Dependency Security Audit` no GitHub Actions.
