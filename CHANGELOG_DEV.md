# Changelog Técnico — AuroBarber

## 2026-12-31 — Auditoria de Segurança, Fix de Bugs & Hardening Anti-Abuso

- **Segurança & Isolamento Multi-Tenant:**
  - `routes/web.php`: adicionados blocos `try/finally { $tenantService->switchToPublic(); }` nas 4 rotas de avaliação pós-atendimento (`GET/POST /{slug}/avaliar/{token}` e `/avaliar/{token}`) e adicionados `throttle:15,1` em `tenant.billing.payments.store`, `throttle:30,1` nos relatórios imprimíveis e `throttle:60,1` em `client.portal.index`.
  - `app/Http/Middleware/SecurityHeaders.php`: adicionados headers `X-Permitted-Cross-Domain-Policies: none` e `Cross-Origin-Opener-Policy: same-origin-allow-popups`.
  - `app/Http/Controllers/TenantSwitchSsoController.php`: registro em `SecurityEvent` (severidade `high`) para assinaturas SSO inválidas, tokens expirados/reutilizados, alvos não autorizados e divergência de host.
  - `app/Filament/Pages/CashFlowForecast.php` e `app/Filament/Pages/ReportsPage.php`: reforçada verificação `abort_unless(static::canAccess(), 403)` nos métodos Livewire e limite máximo de 366 dias no fluxo de caixa projetado (anti-DoS).
- **Bugs Corrigidos:**
  - `app/Http/Controllers/SaasSatisfactionSurveyController.php`: removida chamada duplicada de `SaasMasterAlertService::notifySurveyAnswered()`.
  - `app/Http/Controllers/ClientPortalController.php` e `resources/views/public/client-portal.blade.php`: corrigidos coluna `ends_at` -> `expires_at`, relação `clubPlan` -> `plan` e contador `uses_in_current_cycle` -> `usedVisitsInCurrentCycle()`.
- **Polimento Mobile-First:**
  - `resources/views/filament/pages/club-management-page.blade.php` e `resources/views/filament/pages/client-retention-page.blade.php`: abas deslizáveis horizontais no mobile, KPIs em grade `grid-cols-2` e select anti-zoom iOS (`text-base sm:text-sm`).
  - Adicionada suíte `tests/Feature/Aurobarber/SecurityHardeningAndBugfixRegressionTest.php`.

## 2026-12-31 — Reformulação Mobile-First (DRE Mensal, Fluxo de Caixa, Relatórios, Contas Recebidas, Assinatura e Vitrine `/{slug}`)

- **Páginas Financeiras & Relatórios 100% Mobile-First:**
  - `resources/views/filament/pages/monthly-dre-page.blade.php`: seletor de competência compacto em linha única no mobile, KPIs em grade `grid-cols-2` e DRE estruturada em cartões hierárquicos expansíveis via Alpine.js (`sm:hidden`), preservando a tabela completa em `hidden sm:block print:block`.
  - `resources/views/filament/pages/cash-flow-forecast.blade.php`: presets em faixa horizontal deslizável (`auro-no-scrollbar`), inputs de data `grid-cols-2`, KPIs em `grid-cols-2` com destaque `col-span-2` para *Saldo final estimado* e movimentações diárias em cartões mobile (`sm:hidden`).
  - `resources/views/filament/pages/reports-page.blade.php`: presets em segmented control `grid-cols-3`, abas deslizáveis sem quebra de linha e cartões mobile (`sm:hidden`) para *Ranking da Equipe*, *Serviços Mais Lucrativos* e *Clientes Ausentes*.
  - `resources/views/filament/pages/received-payments-page.blade.php` e `resources/views/filament/pages/client-subscription-page.blade.php`: filtros avançados recolhíveis no mobile com contador de filtros ativos, KPIs `grid-cols-2` e histórico de comprovantes em cartões mobile (`sm:hidden`).
- **Vitrine Pública da Barbearia (`/{slug}`) Otimizada para Mobile:**
  - `resources/views/barbershop-public.blade.php`: espaçamento superior mais compacto no mobile, atalho `Horários & Info` (`lg:hidden`) na barra de abas rolando suavemente até `#barbershop-info-sidebar`, busca com `text-base sm:text-sm` (anti-zoom iOS), ordenação em `grid-cols-3` e chips de categoria em faixa horizontal deslizável.

## 2026-12-29 — Painel SaaS Master 100% Mobile-First, Radar de Conversão, Alertas WhatsApp e Cupons (`SaasCoupon`)

- **Tabelas 100% Mobile-First no Painel Master (`theme.css` + 9 Resources + Dashboard + Backups + Logs):**
  - Restringido `position: sticky; right: 0` da coluna de ações em `resources/css/filament/admin/theme.css` para `@media (min-width: 1024px)` e habilitado `flex-wrap: wrap` no mobile.
  - Refatoradas todas as tabelas Filament do Master (`BarbershopResource`, `SaasPaymentSubmissionResource`, `SaasPaymentReceiptResource`, `SaasPlanResource`, `SaasPlanChangeRequestResource`, `LandingLeadResource`, `SecurityAccessRuleResource`, `PageResource`, `SaasLogs`) para cards expansíveis (`Split`/`Stack`/`Panel`) e ações compactas (`iconButton` + `ActionGroup`).
  - Adaptadas as tabelas Blade de `resources/views/filament/saas/pages/dashboard.blade.php` e `resources/views/filament/saas/pages/backups.blade.php` (lista de backups e ambientes sandbox) com visualização em cartões `< lg`, tabela completa `>= lg` e modais Bottom Sheet no mobile.
- **Visão Financeira Enxuta & Radar de Conversão (`SaasDashboard`):**
  - Adicionados cards de **MRR Atual (Ativas)**, **Recebido no Mês** (`SaasPaymentReceipt`) e **Vencem em 7 Dias**.
  - Adicionado **Radar de Trials** (com troca segura `TenantService::switchToTenant()` + `finally switchToPublic()` para contar serviços, profissionais e agendamentos) e **Leads Aguardando Retorno** com ações 1-clique (*WhatsApp* e *Marcar em Contato*).
- **Alertas em Tempo Real no WhatsApp Master (`SaasMasterAlertService`):**
  - Criado `App\Services\SaasMasterAlertService` usando a instância do WhatsApp do Sistema (`EvolutionApiService`), conectado a `LandingLeadService`, `SelfServiceTrialController`, `TenantSaasPaymentController`, `SaasSatisfactionSurveyController` e `CheckWhatsAppInstancesHealthCommand`, com painel de configuração e teste em `SaasSupportSettings`.
- **Cupons & Condições Comerciais (`SaasCoupon`):**
  - Criada migration global `2026_12_29_180000_create_saas_coupons_table`, model `App\Models\SaasCoupon` (`UsesPublicSchema`) e `SaasCouponResource` (mobile-first, aplicação direta em barbearias e histórico em `license_notes`), com suíte `tests/Feature/Aurobarber/SaasMasterGrowthFeaturesTest.php`.

## 2026-12-20 — PWA Nível App Nativo, Ícones White-Label (`brand/icon.svg`) & Redesign Mobile-First (Dashboard, Agenda e Caixa)

- **Redesign Dark Minimalista da Landing Page & Micro-Animações em Alpine.js:**
  - Refatorada a estética da landing page mantendo a identidade AuroBarber/Aurosoft (preto carbono `zinc-950`, cinza escuro `zinc-900`, bordas `white/[0.08]` e acentos âmbar/dourado), removendo glows excessivos, emojis de botões/menus, molduras genéricas de macOS e o balão flutuante de PWA na home comercial (`hidePwaInstall` em `layouts/app.blade.php`).
  - Criados helpers leves em `resources/js/app.js` (1,10 kB gzip) para Alpine.js com `IntersectionObserver` nativo e `requestAnimationFrame` respeitando `prefers-reduced-motion`: `abReveal` (scroll reveal GPU-only), `abCounter` (contadores animados nas métricas do Hero e nota média de depoimentos) e `abRoiCalculator` (interpolação suave dos números no simulador de lucro), além de navbar reativa com barra dourada de progresso de leitura em `landing-navbar.blade.php`.
  - Redesenhado `hero.blade.php` em layout assimétrico de 2 colunas com print real acima da dobra e URLs de subdomínio atualizadas (`suabarbearia.aurobarber.com.br/1/...`) no Hero e em `features-showcase.blade.php`; harmonizados todos os blocos (`modules-grid`, `comparison-table`, `roi-calculator`, `pricing-plans`, `partners-network`, `testimonials`, `faq-accordion`, `cta-banner`, `landing-footer`), atualizado `CmsInitialContentSeeder.php` e registrado o bloco `testimonials` em `PageResource.php`.
- **Pesquisa de Satisfação & Prova Social na Landing Page (`SaasSatisfactionSurvey`):**
  - Criada migration global `2026_12_20_160000_create_saas_satisfaction_surveys_table`, model `App\Models\SaasSatisfactionSurvey` (`UsesPublicSchema`), `SaasSatisfactionSurveyController` (`/avaliar-aurobarber/{token}`), `SaasSatisfactionSurveyResource` no SaaS Master (padrão Aurosoft com cards expansíveis, ações icon-only, convite WhatsApp e moderação LGPD) e bloco `resources/views/components/blocks/testimonials.blade.php` integrado em `DynamicPageController`, `dynamic-page.blade.php` (com `AggregateRating` no JSON-LD) e `welcome-aurobarber.blade.php`.
  - Adicionada suíte `tests/Feature/Aurobarber/SaasSatisfactionSurveyTest.php`.
- **Tabelas Padrão Aurosoft (Botões Icon-Only Fixos + Cards Expansíveis no Mobile):**
  - Adicionada coluna de ações fixa (`position: sticky; right: 0`) nas tabelas Filament e estilo tátil de botões somente-ícone em `resources/css/filament/admin/theme.css`.
  - Migrados `PayableResource`, `BarbershopClientResource`, `ProductResource`, `AppointmentResource`, `ServiceResource`, `ProfessionalResource`, `UserResource`, `RoleResource` e `FinancialTypeResource` para cards compactos expansíveis (`Split` + `Stack` + `Panel::make()->collapsible()` exibindo apenas 2–3 informações essenciais por padrão) e ações `->iconButton()->tooltip(...)`, além das ações de `BarbershopResource` (SaaS Master).
- **Prioridade 1 Mobile-First (Comissões, Lista de Espera, Contas Recebidas, Contas a Pagar, Clientes, Serviços e Produtos):**
  - Convertidas para cartões mobile-first sem rolagem horizontal (`sm:hidden`, preservando tabelas completas no desktop) as 3 abas de `commissions-page.blade.php`, a fila de `waitlist-page.blade.php` e o extrato de `received-payments-page.blade.php`.
  - Adaptados `PayableResource`, `BarbershopClientResource` (atualizando também o link WhatsApp para `Barbershop::publicUrl()`), `ServiceResource` e `ProductResource` com colunas responsivas (`visibleFrom`) e subtítulos condensados para leitura confortável no celular.
- **PDV Mobile-First & Redesign do Header/Hero da Vitrine Pública:**
  - Evoluído `resources/views/filament/pages/product-pos-page.blade.php` para experiência mobile-first com abas `Produtos | Carrinho`, barra flutuante de checkout acima da bottom nav, grade 2×2 de produtos com foto, chips horizontais de categoria, botões táteis maiores (`h-9 w-9`) e histórico de vendas em cartões mobile sem rolagem horizontal.
  - Redesenhado `resources/views/components/barbershop-header.blade.php` (header limpo e sem compressão no celular, com safe-area iOS, ícone SVG do WhatsApp e modal de instalação em estilo Bottom Sheet) e evoluído o Hero Banner de `resources/views/barbershop-public.blade.php` com atalhos rápidos mobile (*Abrir App*, *Como chegar*, *Instagram*) e abas sem scrollbar visível.
- **Migração do Painel para Subdomínio `{slug}.aurobarber.com.br/{id}` + `/login` direto + 301 + Anti-IDOR + SSO Assinado (30s):**
  - Migrado `AdminPanelProvider` para `->path('')->tenant(Barbershop::class)` com `Route::pattern('tenant', '[0-9]+')` em `AppServiceProvider` (usando ID numérico direto da unidade no padrão Aurosoft, sem prefixo `/painel`, preservando `GET /` para landing/vitrine e `GET /login` direto no Filament) e redirecionamentos permanentes `301` de `/admin*` e `/painel*` para `$shop->panelUrl(...)`.
  - Criados `Barbershop::panelUrl()` / `loginUrl()`, `App\Services\TenantSsoService` e `App\Http\Controllers\TenantSwitchSsoController` (`/trocar-unidade/{barbershopId}` + `/sso/{token}` assinado de uso único com TTL 30s) para troca instantânea entre unidades pelo `master_admin` (`BarbershopResource`) ou donos multi-unidades mantendo cookies `host-only` isolados por subdomínio.
  - Blindagem estrita anti-IDOR em `ResolveTenantSchema` (bloqueio `403` imediato ao tentar `/{outroId}` sem permissão no subdomínio ou domínio central) e `ValidateTenantSessionBinding`, além de exclusão de `/^\/\d+(\/|$)/` e `/login` no cache do `public/sw.js` (`v4`) com verificação automática de nova versão ao retornar ao app (`visibilitychange`).
  - Corrigida ordenação de `TenantService::resolveTenantFromHost()` (`orderByDesc('is_active')->orderByDesc('id')`), movido `ResolveTenantSchema` para depois de `StartSession`/`AuthenticateSession` no `AdminPanelProvider` (permitindo redirecionamento SSO automático para usuários autorizados) e fixado `->homeUrl()` no tenant ativo.
- **Correção crítica de Multi-Tenancy em `master.aurobarber.com.br/admin/{slug}` (`ResolveTenantSchema`):**
  - Corrigido o retorno antecipado de `isSaasPanelHost($host)` em `app/Http/Middleware/ResolveTenantSchema.php` que impedia a troca de `search_path` para `tenant_{slug}` quando o `master_admin` abria o painel de uma barbearia pelo host `master.aurobarber.com.br` (fazendo consultas lerem dados antigos do schema `public`). Agora o bypass do host Master só ocorre fora de `/admin/*` e de requisições Livewire originadas de `/admin/*`, com teste de regressão em `tests/Feature/Aurobarber/SubdomainTenancyTest.php`.
- **Ícones e Favicon 100% alinhados (`SyncBrandIconsCommand` + `PwaManifestService`):**
  - Reescrito `App\Console\Commands\SyncBrandIconsCommand` para rasterizar `public/icons/icon-192.png`, `icon-512.png`, `icon-maskable-192.png`, `icon-maskable-512.png`, `apple-touch-icon.png`, `favicon.png` e `favicon.ico` diretamente a partir de `public/brand/icon.svg` (substituindo `google-brand-logo.png`).
  - Criado `App\Services\PwaManifestService` centralizando todos os manifests (`/manifest.json`, `/app/manifest.webmanifest`, `/{slug}/app/manifest.webmanifest`, `/pwa/manifest.webmanifest`, `/{slug}/manifest.json`) com prioridade white-label para o `logo_url` da barbearia (fallback `public/brand/icon.svg`), `launch_handler` (`navigate-existing`), `display_override`, `screenshots` e `shortcuts`.
  - Atualizados `AdminPanelProvider`, `layouts/mobile-app.blade.php`, `mobile/barbershop-app.blade.php`, `public/offline.html` e `components/pwa-install-button.blade.php`.
- **Service Worker `v3` & Experiência Nativa (`public/sw.js`, `mobile-app-enhancements.blade.php`, `theme.css`):**
  - Evoluído `public/sw.js` (`aurobarber-pwa-v3`) com cache `Stale-While-Revalidate` para `/build/`, `/brand/`, `/icons/` e `/fonts/`, fallback offline seguro para navegações (sem cachear HTML autenticado de `/admin`, `/saas` ou `/livewire`) e suporte a atualização controlada via mensagem `SKIP_WAITING` + toast *"Nova versão disponível"*.
  - Adicionados Splash Screen rápida em modo `standalone`, ocultação automática da barra inferior/FAB quando o teclado virtual mobile abre (`visualViewport`), transições suaves (`@view-transition`) e modais Filament em estilo **Bottom Sheet nativo** no mobile (`< 1024px`).
- **Redesign Mobile-First do Dashboard, Agenda Diária e Caixa:**
  - Criado `App\Filament\Widgets\DashboardQuickActionsWidget` (`$sort = 0`) com cabeçalho de app (logo da barbearia, saudação e 4 atalhos rápidos respeitando `isRestrictedBarber()` e permissões server-side).
  - Adaptado `TodayAppointmentsTableWidget` para layout responsivo `Split`/`Stack` (sem rolagem horizontal no celular) e configurada grade `2x2` compacta para `StatsOverviewWidget` no mobile em `resources/css/filament/admin/theme.css`.
  - Evoluídos `daily-schedule.blade.php` (faixa horizontal deslizável de 7 dias, chips de filtro rápido por barbeiro no mobile e FAB *"Novo encaixe"*) e `cash-register-page.blade.php` (toolbar compacta, auditoria da gaveta em grade e cartões mobile-first sem scroll horizontal).
  - Expandida a suíte `tests/Feature/Aurobarber/MobileAppPwaTest.php`.

## 2026-12-19 — Blindagem de Isolamento Demo & Sessão Multi-Tenant

- **Trava absoluta para contas Demo (`User::canAccessTenant()` e `getTenants()`):** contas `isDemoAccount()` agora são restritas exclusivamente a barbearias `isDemo()` no servidor, negando acesso a qualquer barbearia real mesmo em caso de vínculo acidental na tabela `public.barbershop_user`; `SeedDemoBarbershopCommand` passa a usar `sync()` exclusivo na barbearia demo.
- **Sessão & Middleware:** adicionado `ValidateTenantSessionBinding` ao `authMiddleware` de `AdminPanelProvider` e corrigida a chave de sessão em `DemoAutoLoginController` (`aurobarber.active_tenant_id` + limpeza de `url.intended`).
- Adicionado teste de regressão em `tests/Feature/Aurobarber/DemoEnvironmentTest.php`.

## 2026-12-19 — Identidade Visual Oficial Aurosoft / AuroBarber Centralizada

- Criado `config/brand.php` (fonte única de verdade com caminhos em `public/brand/` e `asset_version` para cache-busting) e `resources/views/components/brand-logo.blade.php` (`variant="icon|product|company"`).
- Criado `App\Console\Commands\SyncBrandIconsCommand` (`php artisan aurobarber:sync-brand-icons`) sincronizando via PHP GD `public/pwa-icon.svg`, `public/icons/icon-192.png`, `icon-512.png`, `icon-maskable-192.png`, `icon-maskable-512.png`, `public/apple-touch-icon.png` e `public/favicon.ico`.
- Migrados todos os pontos de marca (`login.blade.php`, `AdminPanelProvider`, `SaasPanelProvider`, `mobile-app-enhancements.blade.php`, `landing-navbar.blade.php`, `landing-footer.blade.php`, `trial-signup.blade.php`, `demo/enter.blade.php`, `pwa-head.blade.php`, `layouts/mobile-app.blade.php`, `layouts/barbershop.blade.php`, `welcome-aurobarber.blade.php` e `dynamic-page.blade.php`) preservando 100% o white-label das barbearias com `logo_url` própria.

## 2026-12-19 — PWA Mobile-First do Painel Admin e Master (Menu Inferior, Header Compacto, Login Nativo e Manifest WebAPK)

- **Menu Inferior Fixo (`mobile-bottom-nav.blade.php`):** adicionado componente mobile-first (`< 1024px`) em `AdminPanelProvider` e `SaasPanelProvider` com `safe-area-inset-bottom`, destaque na Agenda/Barbearias, integração com `$store.sidebar` para o botão **Menu** e filtro estrito por papel (`isRestrictedBarber()`).
- **Header Mobile & Modo Standalone (`public-page-button.blade.php`):** compactado para 1 botão de compartilhamento nativo (`navigator.share` com fallback copiar) no mobile e ocultação automática do botão de instalação quando já aberto em `display-mode: standalone`.
- **Login Mobile-First (`login.blade.php`):** topo escuro estilo app nativo + sheet inferior `rounded-t-[28px]`, inputs `16px` (sem auto-zoom no Safari iOS), botões confortáveis ao toque e ocultação de chrome web em modo instalado.
- **CSS App-Like & Manifest WebAPK:** adicionadas regras mobile/safe-area/overscroll em `resources/css/filament/admin/theme.css` (compilado com `npm run build`), atualizados `/manifest.json` e `MobileAppController::panelManifest()` com ícones PNG `192/512` (`any` + `maskable`), `display_override` e `shortcuts`, e adicionadas meta tags PWA + `viewport-fit=cover` no `AdminPanelProvider` e `SaasPanelProvider`.

## 2026-12-19 — Domínio `aurobarber.com.br`, Subdomínios (`*.aurobarber.com.br`), `master.aurobarber.com.br` e Saneamento de Merge

- **Saneamento de merge na branch `dev`:** resolvidos os marcadores de conflito git (`<<<<<<< HEAD`) pendentes do merge `03c1819` em `routes/web.php`, `PROJECT_STATUS.md` e `CHANGELOG_DEV.md`.
- **Suporte completo a subdomínios em convivência com domínio legado:**
  - Adicionadas chaves `saas_domain`, `tenant_subdomains_enabled` e `legacy_hosts` (`APP_LEGACY_HOSTS=barber.aurosoft.com.br`) em `config/app.php` e `.env.example`.
  - Evoluído `TenantService` (`isPlatformHost`, `isSaasPanelHost`, `isUnknownTenantSubdomain`) e `ResolveTenantSchema` (marcação `tenant_resolved_from_host`, `404` para subdomínio inexistente/inativo e redirecionamento de `/admin` em subdomínio de barbearia para o painel centralizado em `APP_URL/admin/{slug}`).
  - Atualizados `DynamicPageController`, `MobileAppController` e `routes/web.php` para servir vitrine, `/slots`, `/book`, `/lista-espera`, `/meus-agendamentos`, `/agendamento/{token}`, `/avaliar/{token}` e `/app` diretamente em `https://{slug}.aurobarber.com.br`, mantendo `barber.aurosoft.com.br/{slug}` 100% operacional.
  - Criados helpers `Barbershop::publicUrl()`, `publicDisplayUrl()`, `publicSlugPrefix()` e `publicSlugSuffix()`, aplicados em `AdminPanelProvider`, `public-page-button.blade.php`, `EditBarbershopProfile`, `RegisterBarbershop`, `BarbershopResource`, `WhatsAppNotificationService` e views comerciais.
- **Persistência segura de token no `master.aurobarber.com.br`:**
  - Adicionado `RequireSaasAccessGate::makePassCookie()` com *sliding expiration* (padrão `SAAS_GATE_TTL_MINUTES=43200`, 30 dias, cookie `HttpOnly`/`Secure`/`SameSite=Lax` host-only com HMAC-SHA256), restrição de `SaasGateController` ao host `SAAS_PANEL_DOMAIN` e redirecionamento automático de `https://master.aurobarber.com.br/` para `/saas` quando o cookie é válido (`404` sem cookie).
- **Documentação e Testes:** atualizado `docs/MANUAL_DE_IMPLANTACAO_VPS.md` com guia Cloudflare + SSL Wildcard + bloco `Caddyfile` (FrankenPHP) paralelo + rollout gradual e criada suíte `tests/Feature/Aurobarber/SubdomainTenancyTest.php` (6 testes, 39 asserções).

## 2026-12-16 — Protótipo do App Mobile PWA Dedicado (`/app` e `/{slug}/app`)

- **Rotas e Controller do App:** criado `App\Http\Controllers\MobileAppController` com rotas `/app`, `/baixar-app` (redirect), `/{slug}/app` (app white-label da barbearia) e manifests W3C com ícones PNG `192x192`, `512x512`, `maskable` e `shortcuts` (`/app/manifest.webmanifest`, `/{slug}/app/manifest.webmanifest` e `/pwa/manifest.webmanifest`, corrigindo referência em `pwa-head.blade.php`). Reservados `app` e `baixar-app` na regex da rota catch-all `/{slug}` em `routes/web.php`.
- **Interface 100% App Mobile (Cliente + Equipe):** criados `resources/views/layouts/mobile-app.blade.php`, `resources/views/mobile/hub.blade.php` e `resources/views/mobile/barbershop-app.blade.php` com barra inferior fixa, troca instantânea de abas via Alpine.js, Bottom Sheets nativos (instalação Android 1-toque + guia iPhone Safari, confirmação de agendamento real conectado a `/{slug}/slots` e `/{slug}/book`, detalhes de produto), memória local da última barbearia e protocolos recentes (`localStorage`) e **Modo Equipe** protegido no servidor (`canAccessTenant()`, `isRestrictedBarber()` e sem expor telefone de clientes).
- **Service Worker & Offline:** atualizado `public/sw.js` (`aurobarber-pwa-v2`) com cache seletivo de assets estáticos, exclusão estrita de `/admin`, `/saas` e `/livewire`, e fallback de navegação para `public/offline.html`; adicionados atalhos de abertura do App em `barbershop-directory.blade.php` e `barbershop-header.blade.php`.
- **Qualidade:** adicionada suíte `tests/Feature/Aurobarber/MobileAppPwaTest.php` (validada com Pest junto de `PublicStorefrontAndPortalTest.php`), formatada com `vendor/bin/pint` e compilada com `npm run build`.

## 2026-12-05 — Auditoria Completa de Segurança (12 Domínios / 4 Ondas — SEC-01 a SEC-20)

- **Multi-Tenancy & AuthZ (SEC-01 a SEC-04, SEC-07, SEC-20):**
  - Blindado `UserResource::saveRelationshipsUsing()` e `afterStateHydrated()` para filtrar cargos estritamente pelo `barbershop_id` do tenant ativo e excluir `super_admin`/`master_admin`; fixado `$data['role'] = 'barber'` em `CreateUser`.
  - Blindado `EditOwnProfile::boot()` para exigir `canAccessTenant()` antes de aplicar `?tenant=` ou fallback de barbearia.
  - Blindado `TenantService::resolveTenantFromHost()` contra sequestro pelo host principal (`APP_URL` / `SAAS_PANEL_DOMAIN`) e subdomínios reservados (`barber`, `app`, `panel`, `portal`, `master`, `mail`).
  - Reforçada autorização em `FinancialReportPrintController::authorizeTenantAccess()` (`is_active`, `must_change_password`, `isLicenseActive()` e `PermissionRegistrar::setPermissionsTeamId()`).
  - Estendida cobertura de `ValidateTenantSessionBinding` para rotas `livewire-*/*` e bloqueado `User::canAccessTenant()` quando `is_active === false`.
  - Corrigido `Gate::before` em `AppServiceProvider` e `AppointmentPolicy` (`view`/`update`/`delete`) para validar `barbershop_id` e `professional_id` quando o usuário for `isRestrictedBarber()`, impedindo bypass de autorização em agendamentos de terceiros.
- **AuthN, Sessão, Proxy e Regras de Acesso (SEC-05, SEC-06, SEC-16):**
  - Substituído check por substring no `Referer` em `EnsurePasswordIsChanged` por validação exata de host + rota `/force-password-change` em requisições Livewire; adicionada rotação de sessão e revogação de `UserTrustedDevice` em `ForcePasswordChange::save()`.
  - Adicionado `CheckSecurityAccessRules` ao `authMiddleware` de `AdminPanelProvider` e `SaasPanelProvider` para aplicar regras de blacklist por usuário autenticado.
  - Migrada detecção HTTPS em `AppServiceProvider::boot()` de header bruto `x-forwarded-proto` para `request()->isSecure()` (respeitando `TRUSTED_PROXIES`).
- **Superfície Pública, XSS, Demo, Uploads, Webhook SaaS, Backups & Infra (SEC-08 a SEC-15, SEC-17 a SEC-19):**
  - Adicionadas flags `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT` no JSON-LD de `dynamic-page.blade.php`.
  - Adicionado teto horário por barbearia (60/h) e proteção anti-WhatsApp-pumping/anti-enumeração em `ClientPortalController::requestOtp()`.
  - Bloqueado agendamento de serviços inativos e limitado `service_ids` (`max:10`) em `BookingController::store()`.
  - Aplicada trava de upload Demo em `PayableResource` (`receipt_path`), `acceptedFileTypes`/`maxSize` + `canAccessTenant()` em `EditBarbershopProfile` e limites `0–100%` em `ProfessionalResource.commission_rate`.
  - Endurecido `SaasWebhookController`: troca de schema com `finally` em `telemetry($slug)`, rejeição de slugs reservados e contas `master_admin` em `provision()`, sanitização de schema em `backupTenant()` e ocultação de `$e->getMessage()` em respostas de backup/restore.
  - Adicionados headers `Cache-Control: no-store, private`, `X-Content-Type-Options: nosniff` e `Content-Disposition` em `SaasPaymentProofController` + confinamento de `realpath()` em `SaasPaymentProofStorage`.
  - Removido token em texto puro da coluna `access_url` em `SaasRestoreTestService`, adicionados timeouts HTTP em `ViaCepService`, restringida exposição de `$e->getMessage()` em `bootstrap/app.php` apenas para `app()->isLocal()` e adicionado job `security-audit` (`composer audit` + `npm audit`) em `.github/workflows/quality.yml`.
- Criados [AUDITORIA_DE_SEGURANCA.md](docs/AUDITORIA_DE_SEGURANCA.md) e suíte `tests/Feature/Aurobarber/FullSecurityAuditRegressionTest.php` (172 testes Pest).

## 2026-12-05 — Auditoria de Segurança e Hardening das Fases 1–4

- **Autorização server-side e anti-IDOR:** adicionados bloqueios `isRestrictedBarber()` + `canAccessTenant()` em `CommissionsPage::payoutCommissionAction()`, `confirmPayout()` e `openPrintPayoutModal()` (eliminando IDOR em recibos de comissão de outros profissionais/tenants), além de `CashRegisterPage::saveMovement()` / `deleteMovement()`, `ReceivedPaymentsPage`, `MonthlyDrePage` e `WaitlistPage`.
- **CSV Formula Injection:** adicionada sanitização `sanitizeCsvCell()` em `ReceivedPaymentsPage::exportCsv()` e `MonthlyDrePage::exportCsv()`.
- **Anti-DoS & Cache de documentos financeiros:** limitada a janela de consulta de `ReceivedPaymentsService` a no máximo 366 dias; adicionados headers `Cache-Control: no-store, no-cache, must-revalidate, private` e `Pragma: no-cache` em `FinancialReportPrintController`.
- **Isolamento e anti-abuso:** validação explícita de `tab_product_ids` contra o tenant em `DailySchedule::manageTabAction()` e deduplicação por `(barbershop_id, desired_date, client_phone_hash)` em `BookingController::joinWaitlist()`.
- Adicionada suíte `tests/Feature/Aurobarber/RoadmapSecurityAuditTest.php`.

## 2026-12-05 — Fase 4 do Roadmap: Comanda Aberta na Cadeira + Resgate de Fidelidade no Checkout

- Criada migration de tenant `2026_12_05_230000_add_open_tab_and_loyalty_redemption_to_appointments_table` adicionando `tab_product_ids` (JSON) e `loyalty_redeemed` (boolean) em `appointments`.
- **Comanda Aberta:** adicionada ação `manageTabAction()` em `DailySchedule` e botão **Comanda** na Agenda Diária para lançar serviços extras e produtos/bebidas enquanto o cliente está em atendimento, pré-preenchendo automaticamente `consumed_product_ids` no fechamento (`completeAppointmentAction`).
- **Resgate de Cartão Fidelidade:** adicionados `BarbershopClient::findForAppointment()` / `isEligibleForLoyaltyReward()`, suporte a `redeemLoyalty` em `CheckoutService::completeAppointment()` (validação atômica no servidor com `lockForUpdate()`, zera cobrança do serviço, preserva comissão do barbeiro e debita selos sem gerar selo novo em `Appointment::saved()`) e toggle automático no modal de Checkout da `DailySchedule`.
- Adicionada suíte `tests/Feature/Aurobarber/PhaseFourOpenTabAndLoyaltyTest.php`.

## 2026-12-05 — Documentos A4 Dedicados para Impressão/PDF (Contas Recebidas e DRE Mensal)

- Criado `App\Http\Controllers\FinancialReportPrintController` com rotas autenticadas `/admin/{slug}/relatorios/contas-recebidas/imprimir` e `/admin/{slug}/relatorios/dre-mensal/imprimir` (validação de acesso ao tenant, bloqueio de barbeiro restrito e troca segura de schema com `finally { switchToPublic(); }`).
- Criadas views dedicadas A4 sem sidebar/header Filament (`resources/views/reports/received-payments-print.blade.php` e `resources/views/reports/monthly-dre-print.blade.php`) e conectados os botões **Imprimir / PDF** de `ReceivedPaymentsPage` e `MonthlyDrePage` abrindo em nova aba com todos os filtros ativos.

## 2026-12-05 — Fase 3 do Roadmap: Confirmação 1-Clique, Bloqueios Recorrentes e Lista de Espera Inteligente

- **Confirmação 1-Clique:** adicionada rota `POST /{slug}/agendamento/{token}/confirmar` (`ClientAppointmentController::confirm`) e botão **"Confirmar minha presença"** em `resources/views/public/manage-appointment.blade.php`.
- **Bloqueios Recorrentes na Agenda Diária:** criada migration de tenant `2026_12_05_220000_add_block_recurrence_and_waitlist_tables` (`appointments.block_group_id`) e adicionadas ações `blockScheduleAction()` (único, semanal e quinzenal, pulando horários já ocupados) e `cancelBlockSeries()` em `DailySchedule`.
- **Lista de Espera Inteligente:** criado model de tenant `App\Models\WaitlistEntry` (`UsesTenantSchema`, telefone criptografado + hash HMAC via `SensitiveClientData`), endpoint público `POST /{slug}/lista-espera` (`BookingController::joinWaitlist` com `throttle:booking-submission` e honeypot) e página Filament `App\Filament\Pages\WaitlistPage` (`Atendimento → Lista de Espera`) com disparo 1-clique no WhatsApp via `EvolutionApiService`.
- Adicionada suíte `tests/Feature/Aurobarber/PhaseThreeAgendaAndWaitlistTest.php` (155 testes Pest, 998 asserções).

## 2026-12-05 — Fase 2 do Roadmap: Alerta Matinal Financeiro/Estoque + Monitor de Saúde WhatsApp

- Criada migration global não destrutiva `2026_12_05_210000_add_whatsapp_finance_alerts_and_health_fields_to_barbershops_table` adicionando `whatsapp_daily_finance_alert`, `whatsapp_finance_alert_last_sent_date` e `whatsapp_disconnected_alerted_at` em `public.barbershops` (e atualizados `$fillable`/`$casts` em `Barbershop`).
- Criado comando `App\Console\Commands\SendDailyFinanceAlertsCommand` (`aurobarber:send-daily-finance-alerts`, agendado às 08h em `routes/console.php`) com toggle em `WhatsAppAutomationPage`, enviando alerta matinal idempotente ao dono quando houver contas vencendo hoje, contas em atraso ou produtos com estoque baixo (`stock_quantity <= min_stock_alert`), respeitando isolamento de schema e blindagem da demo.
- Criado comando `App\Console\Commands\CheckWhatsAppInstancesHealthCommand` (`aurobarber:check-whatsapp-health`, agendado a cada 30 min em `routes/console.php`) + banner `resources/views/filament/components/whatsapp-disconnected-banner.blade.php` registrado no `AdminPanelProvider` para alertar gestores quando o WhatsApp desconectar com atalho direto para reconexão.
- Adicionada suíte `tests/Feature/Aurobarber/PhaseTwoWhatsAppAlertsAndHealthTest.php`.

## 2026-12-05 — Fase 1 do Roadmap: Comissões ↔ Caixa/Fluxo de Caixa + DRE Mensal Simplificado

- Atualizado `CommissionsPage::payoutCommissionAction()` com toggle opcional **Lançar saída automática no Caixa do dia (Sangria)** (ativado automaticamente ao selecionar `Dinheiro`), gravando `CashMovement` (`type = 'outflow'`) vinculado ao ID do `CommissionPayout`.
- Atualizado `CashFlowForecastService` para descontar `CommissionPayout` pagos no saldo líquido acumulado sem dupla contagem quando já houver sangria correspondente em `CashMovement`.
- Criados `App\Services\MonthlyDreService`, `App\Filament\Pages\MonthlyDrePage` (`Financeiro → DRE Mensal`, `/admin/{slug}/dre-mensal`) e `resources/views/filament/pages/monthly-dre-page.blade.php` com cálculo automático de Receita Bruta, Comissões, CMV (`ProductSale.cost_price`), Margem de Contribuição, Despesas Operacionais agrupadas por `FinancialType`, Lucro Líquido Real, comparativo com o mês anterior, impressão/PDF e exportação CSV.
- Adicionada suíte `tests/Feature/Aurobarber/PhaseOneFinancialDreTest.php` (150 testes Pest, 963 asserções).

## 2026-12-05 — Contas Recebidas (Consolidação Automática + Recebimento Avulso + Saldo Líquido)

- Criado `App\Services\ReceivedPaymentsService` consolidando sem dupla contagem atendimentos concluídos/pagos (`Appointment` + `PaymentBreakdown::totals()`), vendas avulsas de produtos (`ProductSale` sem `appointment_id`), mensalidades/renovações do Clube (`CashMovement`) e entradas avulsas, além do cálculo de **Saldo Líquido Estimado** (`Recebido − Comissões − Contas Pagas`).
- Criada página Filament `App\Filament\Pages\ReceivedPaymentsPage` (`Financeiro → Contas recebidas`, `/admin/{slug}/contas-recebidas`) e view `resources/views/filament/pages/received-payments-page.blade.php` com filtro padrão **Mês Atual**, presets (**Esta Semana seg–dom**, **Hoje**, **Mês Anterior**, personalizado), filtros por origem/forma de pagamento/profissional, distribuição por forma de pagamento, modal **Novo Recebimento Avulso**, impressão/PDF e exportação CSV.
- Adicionada suíte `tests/Feature/Aurobarber/ReceivedPaymentsPageTest.php` (148 testes Pest, 936 asserções).

## 2026-12-05 — Contas a Pagar: Aba Padrão Mês Atual, Filtro Semanal (Seg–Dom) e Flags de Prazo

- Adicionados helpers `Payable::weekRange()` (segunda a domingo), `Payable::monthRange()`, `Payable::dueWindowLabel()` e `Payable::dueWindowColor()` em `app/Models/Payable.php` para classificação temporal consistente (`Vencida há X dia(s)`, `Hoje`, `Amanhã`, `Esta semana`, `Este mês`).
- Atualizado `ManagePayables` para abrir por padrão na aba **Mês Atual** (`current_month`, exibindo pendentes e pagas do mês — refletindo automaticamente em `PayablesStatsOverview`), adicionada a aba **Esta Semana** (`this_week`, pendentes de segunda a domingo) e movida a aba **Todas** (`all`) para o final.
- Atualizado `PayableResource` com a coluna de flag **Prazo** (`due_window`), filtro de **Período de Vencimento** (`due_period`) e filtro de **Intervalo de Vencimento** (`due_date_range`).
- Alinhado `PayablesOverviewWidget` (Dashboard) para usar a mesma janela semanal calendário (**A Pagar Esta Semana**, seg–dom).
- Expandida a cobertura em `tests/Feature/Aurobarber/ManagePayablesTest.php`.

## 2026-12-03 — Vitrine de Produtos com Fotos, Layout 2 Colunas/Abas, Portal "Meus Agendamentos" e Diretório `/buscar`

- **Produtos na vitrine e upload de foto:** criada migration de tenant `2026_12_03_180000_add_storefront_fields_to_products_table` adicionando `description`, `image_url` e `show_on_public_page` em `products`; atualizados `App\Models\Product` (`formatted_price`, `resolved_image_url`) e `App\Filament\Resources\ProductResource` (`FileUpload` JPG/PNG/WebP ≤ 5 MB com `imageEditor()` e bloqueio no Modo Demo + `ImageColumn`).
- **Vitrine pública evoluída (`/{slug}`):** atualizado `BookingController::show()` para carregar produtos públicos (excluindo `insumo` e itens ocultos), resumo/avaliações recentes (com nome abreviado por LGPD) e dados da sessão do portal do cliente; redesenhado `resources/views/barbershop-public.blade.php` em 2 colunas com sidebar sticky (Localização + Google Maps, Horário semanal dinâmico com badge `Hoje` e status `Aberto agora`/`Fechado`, Formas de pagamento, Redes Sociais e cópia de telefone) e abas (`Serviços`, `Produtos`, `Profissionais`, `Assinaturas`, `Avaliações`), além do botão **Meus Agendamentos** em `barbershop-header.blade.php`.
- **Portal "Meus Agendamentos" (`/{slug}/meus-agendamentos`):** criado `App\Http\Controllers\ClientPortalController` e view `resources/views/public/client-portal.blade.php` com login passwordless por telefone via OTP de 6 dígitos no WhatsApp (`EvolutionApiService`, `throttle:client-portal`, busca via `SensitiveClientData::phoneHash()`), fallback por Telefone + Protocolo, atalho local (`localStorage`), Cartão Fidelidade e assinatura ativa do Clube.
- **Diretório Público de Barbearias (`/buscar`):** criada migration `2026_12_03_181000_add_directory_fields_to_barbershops_table` (`show_in_directory`, `latitude`, `longitude`, `cached_rating_avg`, `cached_rating_count` em `public.barbershops`), `Barbershop::refreshCachedRatings()`, `App\Http\Controllers\BarbershopDirectoryController`, view `resources/views/public/barbershop-directory.blade.php` (filtros por Nome, Cidade e Proximidade GPS), campos em `EditBarbershopProfile` e reserva dos slugs `buscar`/`barbearias` em `RegisterBarbershop` e `routes/web.php`.
- **Gate de Acesso Secreto do Painel SaaS (`/saas`):** adicionados `App\Http\Middleware\RequireSaasAccessGate`, `App\Http\Controllers\SaasGateController`, variáveis `SAAS_GATE_PATH`, `SAAS_GATE_TOKEN` e `SAAS_GATE_TTL_MINUTES` em `config/app.php`/`.env.example`, rate limiter `saas-gate` (10 req / 5 min) e suíte `tests/Feature/Aurobarber/SaasAccessGateTest.php`. Quando `SAAS_GATE_TOKEN` está definido, `/saas`, `/saas/login` e `/admin/saas` retornam `404` sem passe válido, desbloqueando via `/{SAAS_GATE_PATH}?k={SAAS_GATE_TOKEN}` com cookie `HttpOnly`/`Secure`/`SameSite=Lax` assinado por HMAC e limpeza imediata da URL.
- **Qualidade:** adicionada suíte `tests/Feature/Aurobarber/PublicStorefrontAndPortalTest.php`, formatado com `vendor/bin/pint` e compilado com `npm run build`.

## 2026-11-29 — Ambiente de Demonstração Resetável, Auto-Login Seguro e Blindagem WhatsApp

- Criada configuração `config/demo.php` (`DEMO_ENABLED`, `DEMO_SLUG`, `DEMO_OWNER_EMAIL`, `DEMO_OWNER_PASSWORD`, `DEMO_BARBER_EMAIL`, `DEMO_BARBER_PASSWORD`, `DEMO_RESET_INTERVAL_HOURS`, `DEMO_SHOW_LOGIN_HINTS`) e helpers `Barbershop::isDemo()`, `Barbershop::demoInstanceName()`, `Barbershop::canSendRealWhatsApp()` e `User::isDemoAccount()` (com supressão de `sendPasswordResetNotification` para contas demo).
- Criado `App\Http\Controllers\DemoAutoLoginController` com rotas `/demo/painel` (GET escolha de perfil), `/demo/entrar` (POST com CSRF + `throttle:15,1`) e `/demo/acesso` (GET com middleware `signed` + `throttle:15,1`), além de `resources/views/demo/enter.blade.php`, `resources/views/filament/components/demo-banner.blade.php` (renderizado via `AdminPanelProvider`) e atalho em `resources/views/filament/pages/auth/login.blade.php`.
- Bloqueadas 100% das chamadas reais à `EvolutionApiService` para a barbearia demo (defesa em profundidade por `instanceName` + modo simulado em `WhatsAppAutomationPage`, `WhatsAppNotificationService`, `BookingController`, `CheckoutService`, `ClientRetentionPage`, `ClubManagementPage` e comandos cron).
- Adicionadas travas anti-abuso em `EditOwnProfile`, `EditBarbershopProfile`, `RegisterBarbershop`, `UserResource`, `ServiceResource`, `ClientSubscriptionPage` e `TenantSaasPaymentController`.
- Evoluído `App\Console\Commands\SeedDemoBarbershopCommand` (`--reset` completo com usuários demo, cargos isolados, equipe, serviços, produtos, clientes, clube de assinatura, agenda e caixa com datas relativas a `now()`), agendado `everyThreeHours()` em `routes/console.php`, e adicionadas ações **Resetar Demo** e **Link Auto-Login** em `BarbershopResource` (`/saas`).
- Adicionada suíte `tests/Feature/Aurobarber/DemoEnvironmentTest.php` (124 testes Pest, 730 asserções).

## 2026-11-29 — Evolução da Página Pública da Barbearia (`/{slug}`): Busca, Filtros, Fotos (≤5MB) e Clube

- Criada migration de tenant `2026_11_29_180000_add_image_url_to_services_table` adicionando `image_url` em `services`; atualizado `App\Models\Service` (`resolved_image_url`) e `App\Filament\Resources\ServiceResource` com `FileUpload` validado para JPG/PNG/WebP até 5 MB (`maxSize(5120)`) e `ImageColumn` na listagem.
- Atualizado `BookingController::show()` para carregar planos ativos de `ClubPlan` (quando `canUseClubFeature()` é verdadeiro) e repassar para `resources/views/barbershop-public.blade.php`.
- Redesenhada a vitrine de serviços em `barbershop-public.blade.php` com barra de busca instantânea, filtros por categoria, grid responsivo em 2 colunas com miniatura da foto, botão *"Ver mais serviços"* (limite inicial de 6 itens para evitar rolagem infinita) e seção **Clube de Assinatura** com botão direto para o WhatsApp da barbearia.
- Adicionada cobertura em `tests/Feature/Aurobarber/WhatsAppDailyAutomationsAndLandingTest.php` (120 testes Pest, 676 asserções).

## 2026-11-29 — Grade de 4 Planos SaaS (Plano Solo + Ancoragem por Cadeira + Limite de Profissionais)

- Adicionada coluna `max_professionals` em `public.saas_plans` via migration `2026_11_29_170000_add_solo_plan_and_update_saas_pricing_ladder`, cadastrando o **Plano Solo** (R\$ 49,90/mês, 1 profissional, 1 unidade) e atualizando os textos/degrau de valor de **Plano Equipe** (R\$ 89,90), **Semestral Pro** (R\$ 79,90 + WhatsApp Automático + até 3 unidades) e **Anual VIP** (R\$ 69,90 + economia real de R\$ 240/ano / 22% OFF + até 6 unidades).
- Atualizados `SaasPlan`, `SaasPlanResource`, `Barbershop::getAllowedProfessionals()` e `CreateProfessional::mutateFormDataBeforeCreate()` para aplicar o limite de profissionais no servidor.
- Atualizado `resources/views/components/blocks/pricing-plans.blade.php` para grid responsivo de 4 colunas (`lg:grid-cols-4`) com selo de ancoragem de economia por cadeira.

## 2026-11-29 — Landing Page (14 dias + WhatsApp/Clube) e Automações Diárias WhatsApp

- Atualizados blocos da Landing Page ([faq-accordion.blade.php](resources/views/components/blocks/faq-accordion.blade.php), [modules-grid.blade.php](resources/views/components/blocks/modules-grid.blade.php), [comparison-table.blade.php](resources/views/components/blocks/comparison-table.blade.php), [landing-lead-modal.blade.php](resources/views/components/landing-lead-modal.blade.php)) e `CmsInitialContentSeeder` para corrigir o período de teste grátis para **14 dias** e destacar **WhatsApp Automático**, **Clube de Assinatura** e **Retenção Ativa**.
- Criada migration `2026_11_29_160000_add_whatsapp_birthday_and_owner_summary` adicionando `whatsapp_auto_birthday`, `whatsapp_daily_owner_summary` e `whatsapp_owner_summary_last_sent_date` em `public.barbershops`, além de sincronizar a página inicial salva em `public.pages` (7 → 14 dias + itens de WhatsApp/Clube) e limpar o cache `aurobarber_landing_cms`.
- Adicionados toggles de **Parabéns automático para aniversariantes (09h)** e **Resumo diário automático para o dono (21h)** em `WhatsAppAutomationPage`.
- Criados comandos `App\Console\Commands\SendBirthdayMessagesCommand` (`aurobarber:send-birthday-messages`) e `App\Console\Commands\SendDailyOwnerSummaryCommand` (`aurobarber:send-daily-owner-summary`), agendados em `routes/console.php` com idempotência diária e isolamento de schema.
- Adicionada cobertura em `tests/Feature/Aurobarber/WhatsAppDailyAutomationsAndLandingTest.php` (117 testes Pest, 650 asserções).

## 2026-11-29 — Auditoria de Segurança e Evolução para Spatie Permission `teams`

- **Spatie Permission `teams` (cargos isolados por barbearia):** ativado `teams => true` (`barbershop_id`) em `config/permission.php` e `tenant_model => Barbershop::class` em `config/filament-shield.php`; criados `App\Services\PermissionTeamResolver`, `App\Services\TenantRoleService` e migration não destrutiva `2026_11_29_150000_enable_spatie_permission_teams`; `RoleResource`, `CreateRole`, `EditRole`, `RolePolicy`, `UserResource` e `Gate::before` atualizados para isolar cargos por tenant e proteger cargos padrão contra exclusão/renomeação.
- **Isolamento Multi-Tenant HTTP:** `ResolveTenantSchema` agora valida `canAccessTenant()` antes de aceitar tenant inferido via `Referer` ou persistir `aurobarber.active_tenant_id`, além de sincronizar `PermissionRegistrar::setPermissionsTeamId()`; `ValidateTenantSessionBinding` agora cobre também `livewire/*` e header `X-Livewire`.
- **Controle de Acesso e Rotas Públicas:** `RegisterBarbershop` restrito a `owner`/`master_admin` com provisionamento de schema e cargos isolados; rota de avaliação migrada de `/avaliar/{appointment}` para `/{slug}/avaliar/{token}` (exigindo `public_token` e `status = completed`); reativado CSRF em `*/book`; validação de expediente/almoço adicionada em `ClientAppointmentController::reschedule()`.
- **XSS, LGPD e Hardening:** escapados `brand_color`/`logo_url`/`slug` em `AdminPanelProvider` e adicionada validação hex `#RRGGBB` + slugs reservados em `EditBarbershopProfile`/`RegisterBarbershop`/`BarbershopResource`; removido `RateLimiter::clear('livewire-checksum-failures:...')` de `bootstrap/app.php`; link manual WhatsApp em `ClientRetentionPage` condicionado a `SensitiveClientDataAccess` com ação sob demanda auditada; adicionados `app_authentication_secret` e `app_authentication_recovery_codes` em `User::$hidden`; webhook SaaS protegido com `throttle:60,1`, aceitando segredo apenas via headers; diretórios temporários privados ajustados para `0750`; sanitização aplicada no bloco CMS `rich-text`.
- **Qualidade:** adicionada suíte `tests/Feature/Aurobarber/SecurityAuditHardeningTest.php` (114 testes Pest, 633 asserções).

## 2026-11-29 — Conversão na Landing Page, Barbearia Demo (`/demo`) e Correções de Produção

- Atualizados os CTAs principais da Landing Page ([landing-navbar.blade.php](resources/views/components/landing-navbar.blade.php), [hero.blade.php](resources/views/components/blocks/hero.blade.php), [cta-banner.blade.php](resources/views/components/blocks/cta-banner.blade.php), [pricing-plans.blade.php](resources/views/components/blocks/pricing-plans.blade.php)) para apontar diretamente para o teste grátis self-service (`/comecar`) e exibir botão automático **"Testar Agendamento Demo"** (`/demo`) quando a barbearia demo estiver ativa, mantendo contato com consultor como opção secundária.
- Criado comando `php artisan aurobarber:seed-demo-barbershop [--reset]` (`App\Console\Commands\SeedDemoBarbershopCommand`) para provisionar a Barbearia Demo pública (`/demo`) com 3 barbeiros e 5 serviços (e reservado o slug `demo` em `TrialProvisioningService`).
- Corrigida qualificação `public.sensitive_data_access_logs` em `SensitiveClientDataAccess::record()` (resolve erro FK 500 em tenants novos).
- Corrigida ordem das rotas `/{slug}/slots` e `/{slug}/book` em `routes/web.php`, suporte a `service_ids` separado por vírgula e herança automática de dias/horários da barbearia quando o profissional não define turno individual em `BookingController`.
- Corrigida persistência de `phone_hash` em `BarbershopClient` / `Appointment` (eliminando duplicação de clientes com mesmo telefone) e criado `php artisan aurobarber:deduplicate-clients`.

## 2026-11-29 — Entregas 3 e 4: Clube de Assinatura da Barbearia e Retenção Ativa

- Criada migration `2026_11_29_140000_create_club_and_retention_tables` (`club_plans`, `client_subscriptions`, colunas `client_subscription_id`/`covered_by_club` em `appointments` e `last_retention_contact_at` em `barbershop_clients`).
- Criados models `App\Models\ClubPlan` e `App\Models\ClientSubscription` com `UsesTenantSchema`.
- Integrado reconhecimento automático do Clube em `CheckoutService::completeAppointment()` (zera cobrança do serviço coberto no balcão, respeita `monthly_limit` do ciclo e preserva a comissão do barbeiro via `commission_service_value` ou preço do serviço).
- Criada página Filament em abas `App\Filament\Pages\ClubManagementPage` (`/admin/{slug}/clube-assinatura`) com KPIs de MRR, gestão de planos, vinculação/renovação com entrada no Caixa e aviso via WhatsApp.
- Criada página Filament em abas `App\Filament\Pages\ClientRetentionPage` (`/admin/{slug}/retencao-clientes`) listando clientes sumidos e aniversariantes dos próximos 7 dias com mascaramento LGPD e disparo 1-clique via Evolution API (ou link manual).
- Corrigida compatibilidade do desafio 2FA no Filament 5 em `App\Filament\Pages\Auth\Login` e exibição de Trial em `ClientSubscriptionPage` + topbar.
- Adicionada cobertura em `tests/Feature/ClubAndRetentionTest.php`.

## 2026-11-29 — Entrega 2: Teste Grátis Self-Service (`/comecar`) e Onboarding Rápido em Abas

- Criada migration `2026_11_29_120000_add_onboarding_completed_at_to_barbershops` e helpers `isOnTrial()` / `needsOnboarding()` em `Barbershop`.
- Criado `App\Services\TrialProvisioningService` para provisionar conta completa de trial (`User` owner, `Barbershop` em `license_status = 'trial'` por `SAAS_TRIAL_DAYS` dias, schema isolado PostgreSQL, profissional inicial e 3 serviços padrão).
- Adicionada validação anti-descartável e anti-fake: `App\Rules\ValidBusinessEmail` (bloqueio de domínios temporários + checagem DNS/MX), `App\Rules\ValidBrazilianWhatsApp` (DDD oficial BR, bloqueio de sequências falsas, unicidade e checagem de existência real na Evolution API via `EvolutionApiService::checkWhatsAppNumber()` usando `EVOLUTION_SYSTEM_INSTANCE`).
- Criado fluxo OTP de 6 dígitos em 2 passos (`App\Http\Controllers\SelfServiceTrialController`, `App\Mail\TrialVerificationCodeMail`, `resources/views/public/trial-verify.blade.php`) nas rotas `/comecar`, `/comecar/verificar` e `/comecar/reenviar` (envio por E-mail + WhatsApp antes de criar usuário ou schema).
- Criado comando seguro `php artisan aurobarber:purge-test-account` (`App\Console\Commands\PurgeTestAccountCommand`) para excluir permanentemente contas/barbearias de teste (inclusive em soft-delete e schema PostgreSQL, protegendo `master_admin`).
- Criada página Filament `App\Filament\Pages\QuickOnboardingPage` (`/admin/{slug}/primeiros-passos`) usando `HasForms` + `Tabs` nativos em largura total (`1. Barbearia & Horários`, `2. Equipe & Serviços`, `3. Seu Link no Ar!`) e partial `onboarding-launch-panel.blade.php` com botão 1-clique para copiar o link da bio do Instagram e atalho para conectar o WhatsApp.
- Adicionado link de teste grátis em `/admin/login` (`resources/views/filament/pages/auth/login.blade.php`) e corrigido `data-action="trial_signup"` no Cloudflare Turnstile.
- Adicionada cobertura em `tests/Feature/SelfServiceTrialAndOnboardingTest.php`.

## 2026-11-28 — WhatsApp por Barbearia (Evolution API v2) e Autoatendimento do Cliente

- Adicionada migration `2026_11_29_000000_add_whatsapp_automation_and_self_service` com campos de conexão/templates/regras em `barbershops`, toggle `whatsapp_enabled` em `saas_plans`, e `public_token` + flags idempotentes (`confirmation_sent_at`, `reminder_sent_at`, `rating_sent_at`) em `appointments`.
- Criados `App\Services\EvolutionApiService` (configurável por `EVOLUTION_API_URL`, `EVOLUTION_API_KEY`, `EVOLUTION_API_TIMEOUT`, `EVOLUTION_INSTANCE_PREFIX`), `App\Services\WhatsAppNotificationService`, `App\Jobs\SendAppointmentWhatsAppJob` e o comando agendado `aurobarber:send-appointment-reminders` (a cada 10 min em `routes/console.php`).
- Criada página Filament `App\Filament\Pages\WhatsAppAutomationPage` (grupo `Atendimento`, bloqueada para barbeiro restrito) com pareamento por QR Code, verificação de status, desconexão, teste de envio, toggles e templates customizáveis; adicionado toggle `whatsapp_enabled` em `SaasPlanResource`.
- Integrados os disparos automáticos em `BookingController::store()` (confirmação + `manage_url`) e `CheckoutService::completeAppointment()` (link de avaliação pós-atendimento).
- Criado `App\Http\Controllers\ClientAppointmentController` + view `resources/views/public/manage-appointment.blade.php` nas rotas públicas `/{slug}/agendamento/{token}` (visualização, reagendamento com checagem de conflitos e cancelamento com antecedência mínima).
- Adicionada cobertura em `tests/Feature/WhatsAppAutomationAndSelfServiceTest.php`.

## 2026-11-28 — Redesign Split-Screen das Telas de Login (`/admin/login` e `/saas/login`)

- Criada view customizada `resources/views/filament/pages/auth/login.blade.php` usando `filament-panels::components.layout.base`, com layout split-screen responsivo (painel editorial da marca à esquerda no desktop + card de autenticação à direita com suporte a modo claro/escuro).
- Atualizada `App\Filament\Pages\Auth\Login` com variação visual diferenciada para `/admin/login` (âmbar) e `/saas/login` (`SAAS MASTER` em azul/âmbar), ícones nos campos de e-mail e senha, botão de entrada destacado, títulos contextuais para o passo de 2FA, link "Voltar ao site" e rodapé institucional Aurosoft (Termos e Privacidade).
- Adicionados estilos escopados em `resources/css/filament/admin/theme.css` e assets recompilados via `npm run build`.
- Adicionado teste de cobertura `tests/Feature/LoginPageDesignTest.php`.

## 2026-11-28 — Fase 4: Conexão Única PostgreSQL (`pgsql`), FKs Cross-Schema e Saúde de Tenants

- Removida a segunda conexão `pgsql_public` de `config/database.php`; `App\Models\Concerns\UsesPublicSchema` agora qualifica `getTable()` como `public.<tabela>` em PostgreSQL (padrão Aurosoft).
- `Barbershop` e `User` migrados para `UsesPublicSchema` com pivot `public.barbershop_user` em PostgreSQL; `sessions`, `cache`, `cache_locks`, `jobs` e tabelas Spatie (`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`) qualificadas como `public.*` em PostgreSQL.
- Criada migration segura `2026_11_28_233000_repoint_tenant_foreign_keys_to_public_schema` que reaponta FKs de `barbershop_id`, `user_id` e `created_by_id` nos schemas `tenant_*` para `public.barbershops(id)` e `public.users(id)` com `NOT VALID` (zero perda de dados).
- Criado comando `php artisan aurobarber:sync-tenant-health [--tenant=] [--dry-run]` para auditoria de contagens e ressincronização de sequences PostgreSQL.
- Corrigida `2026_11_14_094726_add_description_to_roles_table` para respeitar `config('permission.table_names.roles')` ao rodar migrations em novos schemas de tenant.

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
