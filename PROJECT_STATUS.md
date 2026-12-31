# Status do Projeto — AuroBarber

Última atualização: **2026-12-31**

## Estado Geral

- **Aplicação:** operacional em produção na `aurosoft-vps` (`/var/www/aurobarber`, PostgreSQL multi-schema).
- **Suíte de testes automatizados:** 100% verde (205+ testes Pest) em SQLite + job dedicado de multi-tenancy PostgreSQL 16 + job `security-audit` (`composer audit` / `npm audit`) configurados no GitHub Actions (`.github/workflows/quality.yml`).

---

## Entregas Recentes Concluídas

- **Auditoria de Segurança, Correção de Bugs & Polimento Mobile-First (Hardening 2026-12-31):**
  - **Isolamento multi-tenant (`routes/web.php`):** envolvidas as 4 rotas públicas de avaliação pós-atendimento (`/{slug}/avaliar/{token}` e `/avaliar/{token}`) em `try { ... } finally { $tenantService->switchToPublic(); }`, eliminando risco de vazamento de `search_path`.
  - **Anti-abuso e anti-DoS:** adicionados `throttle:15,1` no envio de comprovante Pix (`tenant.billing.payments.store`), `throttle:30,1` nos relatórios A4 imprimíveis, `throttle:60,1` no portal do cliente (`client.portal.index`), limite máximo de 366 dias na projeção do `CashFlowForecast` e `abort_unless(static::canAccess(), 403)` nos métodos Livewire de `CashFlowForecast` e `ReportsPage`.
  - **Cabeçalhos HTTP e Auditoria SSO:** adicionados `X-Permitted-Cross-Domain-Policies: none` e `Cross-Origin-Opener-Policy: same-origin-allow-popups` em `SecurityHeaders` e registro automático de `SecurityEvent` em falhas/replays/trocas de host no `TenantSwitchSsoController`.
  - **Bugs corrigidos:** removida duplicação do alerta WhatsApp em `SaasSatisfactionSurveyController::submit()` e corrigida a consulta/exibição da assinatura ativa do Clube em `ClientPortalController` + `public/client-portal.blade.php` (`expires_at`, `plan` e `usedVisitsInCurrentCycle()`).
  - **Mobile-First complementar:** abas deslizáveis sem quebra de linha e KPIs compactos em `club-management-page.blade.php` e `client-retention-page.blade.php`, cobertos por `tests/Feature/Aurobarber/SecurityHardeningAndBugfixRegressionTest.php`.

- **Reformulação Mobile-First (DRE Mensal, Fluxo de Caixa, Relatórios, Contas Recebidas, Assinatura e Vitrine Pública `/{slug}`):**
  - `monthly-dre-page.blade.php`: seletor de competência compacto em linha única no mobile, KPIs em grade `2x2` e demonstrativo estruturado em cartões hierárquicos expansíveis (`sm:hidden`, preservando tabela completa no desktop/impressão).
  - `cash-flow-forecast.blade.php`: chips de período em faixa horizontal deslizável, datas `De`/`Até` em 2 colunas, 5 KPIs em grade `2x2` com destaque para *Saldo final estimado* e timeline diária em cartões mobile (`sm:hidden`).
  - `reports-page.blade.php`: presets em segmented control `grid-cols-3`, abas em faixa horizontal deslizável e cartões mobile-first (`sm:hidden`) para *Ranking da Equipe*, *Serviços Mais Lucrativos* e *Clientes Ausentes*.
  - `received-payments-page.blade.php` e `client-subscription-page.blade.php`: filtros avançados recolhíveis no mobile com contador de filtros ativos, KPIs `2x2` e histórico de comprovantes em cartões mobile (`sm:hidden`).
  - `barbershop-public.blade.php`: hero mais compacto no mobile, atalho rápido `Horários & Info` na barra de abas rolando até a sidebar, campo de busca anti-zoom iOS (`text-base sm:text-sm`), ordenação em grade `grid-cols-3` e chips de categoria em faixa horizontal deslizável.

- **Módulo WhatsApp Separado (Add-on) & Validação Rigorosa Anti-Bypass (`SaasModule`, `BarbershopModule`, `WhatsAppEntitlementService`):**
  - Criadas tabelas globais `public.saas_modules` (seed inicial `whatsapp` a R\$ 29,90/mês) e `public.barbershop_modules`, com models `App\Models\SaasModule` e `App\Models\BarbershopModule` (`UsesPublicSchema`), sem sobrescrever planos de produção.
  - Criado serviço central **fail-closed** `App\Services\WhatsAppEntitlementService` validando licença ativa, inclusão padrão via `SaasPlan.whatsapp_enabled` (ex.: Plano Pro), contratação avulsa (`barbershop_modules`), liberação no período de teste grátis (`TrialProvisioningService`), revogação explícita e bloqueio de demo.
  - Blindagem em profundidade contra bypass: barreira final na `EvolutionApiService` (`isInstanceEntitled()` em `createOrConnectInstance`, `connectInstance`, `fetchConnectionState` e `sendText`, preservando a instância do sistema), proteção server-side (`403` + `SecurityEvent`) em todas as actions Livewire da `WhatsAppAutomationPage`, paywall dedicado na UI do tenant, ação **Módulo WhatsApp** no Painel SaaS Master (`BarbershopResource`) e sincronização/desconexão automática de módulos expirados em `CheckWhatsAppInstancesHealthCommand`.
  - Adicionada suíte dedicada `tests/Feature/Aurobarber/WhatsAppModuleEntitlementTest.php`.

- **Painel SaaS Master 100% Mobile-First + Radar de Conversão + Alertas WhatsApp + Cupons (`SaasCoupon`):**
  - Restringido o `position: sticky` da coluna de ações das tabelas Filament apenas para desktop (`@media (min-width: 1024px)`) em `resources/css/filament/admin/theme.css`, corrigindo a sobreposição que ocultava dados no PWA mobile.
  - Convertidas 100% das tabelas do Painel Master para cards mobile-first (`Split`/`Stack`/`Panel` + `ActionGroup`/`iconButton` em `BarbershopResource`, `SaasPaymentSubmissionResource`, `SaasPaymentReceiptResource`, `SaasPlanResource`, `SaasPlanChangeRequestResource`, `LandingLeadResource`, `SecurityAccessRuleResource`, `PageResource`, `SaasLogs` e cartões responsivos `< lg` em `dashboard.blade.php` e `backups.blade.php` com modais Bottom Sheet).
  - Adicionados ao `SaasDashboard` a **Visão Financeira Enxuta** (MRR atual, Recebido no Mês e Vencimentos em 7 dias) e o **Radar de Conversão** (Trials parados com contagem segura multi-schema de serviços/equipe/agendamentos + Leads novos aguardando retorno com abordagem 1-clique no WhatsApp).
  - Criado `App\Services\SaasMasterAlertService` (configurável em `SaasSupportSettings` com botão de teste) enviando alertas em tempo real via WhatsApp do Sistema para Novo Lead, Novo Trial, Comprovante Pix, Pesquisa Respondida e Desconexão de WhatsApp de cliente.
  - Criada tabela global `public.saas_coupons`, model `App\Models\SaasCoupon` (`UsesPublicSchema`) e resource mobile-first `SaasCouponResource` (desconto %, R\$ fixo ou +dias grátis com aplicação direta em barbearias e registro em `license_notes`), cobertos por `tests/Feature/Aurobarber/SaasMasterGrowthFeaturesTest.php`.

- **Pesquisa de Satisfação do AuroBarber + Prova Social na Landing Page (`SaasSatisfactionSurvey`):**
  - Criada tabela global `public.saas_satisfaction_surveys`, model `App\Models\SaasSatisfactionSurvey` (`UsesPublicSchema`), resource `SaasSatisfactionSurveyResource` no Painel SaaS Master (criação por barbearia, envio no WhatsApp, cópia do link, moderação Publicar/Ocultar com consentimento LGPD, cards expansíveis e ações icon-only) e página pública mobile-first `/avaliar-aurobarber/{token}` (`throttle:public-rating`, honeypot e trava contra reenvio).
  - Criado bloco `resources/views/components/blocks/testimonials.blade.php` exibido automaticamente em `dynamic-page.blade.php` e `welcome-aurobarber.blade.php` quando houver 1+ avaliação publicada + injeção automática de `AggregateRating` no JSON-LD SEO.

- **Painel por Subdomínio direto com ID da Unidade (`{slug}.aurobarber.com.br/{id}` + `/login`), 301, Anti-IDOR e SSO Assinado:**
  - Migrado `AdminPanelProvider` para `->path('')->tenant(Barbershop::class)` (ID numérico direto na raiz `/{id}`, padrão Aurosoft, com `Route::pattern('tenant', '[0-9]+')` preservando `/` para vitrine/landing e `/login` direto no Filament), redirecionamentos `301` das URLs antigas `/admin/*` e `/painel/*`, helpers `Barbershop::panelUrl()`/`loginUrl()`, proteção estrita anti-IDOR no `ResolveTenantSchema` (`403` imediato em tentativas de troca manual de `{id}` sem permissão) e SSO assinado de uso único (`TenantSsoService` + `TenantSwitchSsoController`, TTL 30s) para troca instantânea pelo SaaS Master ou entre filiais.

- **PWA Nível App Nativo, Ícones White-Label (`public/brand/icon.svg`) & Redesign Mobile-First (Dashboard, Agenda e Caixa):**
  - Atualizado `SyncBrandIconsCommand` para rasterizar todos os ícones PNG/ICO (`192`, `512`, `maskable`, `apple-touch-icon`, `favicon.ico`) diretamente de `public/brand/icon.svg` e criado `App\Services\PwaManifestService` centralizando todos os manifests com prioridade para o logo da barbearia (`logo_url`), fallback `brand/icon.svg`, `launch_handler`, `screenshots` e `shortcuts`.
  - Evoluído `public/sw.js` (`aurobarber-pwa-v3`) com `Stale-While-Revalidate` para assets estáticos, fallback offline seguro em navegações (sem cache de HTML autenticado) e toast controlado de atualização; adicionados Splash Screen `standalone`, ocultação da barra inferior com teclado virtual e modais Filament como **Bottom Sheets nativos** no mobile (`resources/css/filament/admin/theme.css`).
  - Redesenhado o Dashboard mobile-first com `DashboardQuickActionsWidget` (cabeçalho com logo da barbearia + 4 atalhos rápidos respeitando `isRestrictedBarber()`), KPIs em grade `2x2` no celular e `TodayAppointmentsTableWidget` em cartões responsivos; otimizadas `daily-schedule.blade.php` (faixa horizontal de 7 dias, chips de filtro por barbeiro e FAB *"Novo encaixe"*) e `cash-register-page.blade.php` (toolbar compacta, auditoria em grade e cartões mobile sem scroll horizontal).

- **Identidade Visual Oficial Aurosoft / AuroBarber Centralizada (`config/brand.php` + `<x-brand-logo>`):**
  - Criada fonte única de verdade em `config/brand.php` e componente Blade único `resources/views/components/brand-logo.blade.php` (`icon`, `product`, `company`) consumindo os ativos oficiais de `public/brand/` (`icon.svg`, `logo-dark.svg`, `logo-light.svg`, `google-brand-logo.png`).
  - Criado comando `php artisan aurobarber:sync-brand-icons` (`SyncBrandIconsCommand`) gerando automaticamente `public/pwa-icon.svg`, `public/icons/icon-*.png` (`192`/`512` `any` + `maskable`), `public/apple-touch-icon.png` e `public/favicon.ico` a partir de `public/brand/`.
  - Substituídos todos os SVGs antigos duplicados em login, painéis Filament (`AdminPanelProvider` preservando white-label de barbearias + `SaasPanelProvider`), banner PWA, landing navbar/footer, onboarding `/comecar`, demo e layouts públicos.

- **PWA Mobile-First do Painel Administrativo e Master (Experiência App Nativo):**
  - Criada Barra de Navegação Inferior fixa mobile (`resources/views/filament/components/mobile-bottom-nav.blade.php`) registrada via `PanelsRenderHook::BODY_END` em `AdminPanelProvider` e `SaasPanelProvider` (Dono: Início, Agenda, Caixa, Clientes, Menu; Barbeiro restrito: Início, Agenda, Comissões, Menu; Master: Início, Barbearias, Cobrança, Backups, Menu), respeitando `safe-area-inset-bottom` e autorização server-side.
  - Refinado o header mobile (`public-page-button.blade.php`) com ação compacta de compartilhamento nativo (`navigator.share` + fallback copiar) e ocultação automática do botão **Instalar App** em modo `standalone`.
  - Adaptada a tela de login (`resources/views/filament/pages/auth/login.blade.php`) para mobile-first estilo App Nativo (topo escuro com ícone do app, sheet fluido `rounded-t-[28px]`, inputs 16px anti-zoom no iOS e ocultação de links web quando em `standalone`).
  - Aplicado CSS app-like em `resources/css/filament/admin/theme.css` (`overscroll-behavior-y: none`, `-webkit-tap-highlight-color: transparent`, safe-areas iOS, topbar compacta e `padding-bottom` no `.fi-main`) e evoluído `/manifest.json` + `/pwa/manifest.webmanifest` para WebAPK real com PNGs `192/512` (`any` + `maskable`) e `shortcuts`.

- **Domínio `aurobarber.com.br`, Subdomínios por Barbearia (`*.aurobarber.com.br`) e Painel Master (`master.aurobarber.com.br`) em Convivência com Domínio Legado:**
  - Adicionadas configurações `SAAS_DOMAIN`, `TENANT_SUBDOMAINS_ENABLED` e `APP_LEGACY_HOSTS` em `config/app.php` e `.env.example`, além dos helpers `TenantService::isPlatformHost()`, `isSaasPanelHost()` e `isUnknownTenantSubdomain()`.
  - Atualizado `ResolveTenantSchema`, `DynamicPageController`, `MobileAppController` e `routes/web.php` para servir vitrine pública e rotas limpas diretamente em `https://{slug}.aurobarber.com.br` (`/`, `/slots`, `/book`, `/lista-espera`, `/meus-agendamentos`, `/agendamento/{token}`, `/avaliar/{token}`, `/app`), redirecionando `/admin` no subdomínio para `https://aurobarber.com.br/admin/{slug}`, mantendo `barber.aurosoft.com.br/{slug}` e `/admin/{slug}` 100% funcionais em paralelo e retornando `404` para subdomínios inexistentes/inativos.
  - Adicionados helpers `Barbershop::publicUrl()`, `publicDisplayUrl()`, `publicSlugPrefix()` e `publicSlugSuffix()`, aplicados no painel Filament, `WhatsAppNotificationService` e landing page.
  - Aprimorado `RequireSaasAccessGate` + `SaasGateController` para o domínio dedicado `master.aurobarber.com.br`: restrição da porta secreta ao host `SAAS_PANEL_DOMAIN`, redirecionamento automático de `master.aurobarber.com.br/` para `/saas` quando o cookie seguro `aurobarber_saas_gate` está válido (`HttpOnly`, `Secure`, `SameSite=Lax`, HMAC-SHA256, padrão 30 dias com *sliding expiration*) e `404` sem passe válido.
  - Atualizado `docs/MANUAL_DE_IMPLANTACAO_VPS.md` com guia completo de DNS Cloudflare, SSL Wildcard (Origin Certificate), bloco `Caddyfile` (FrankenPHP) paralelo e rollout gradual, e adicionada suíte `tests/Feature/Aurobarber/SubdomainTenancyTest.php` (6 testes, 39 asserções).

- **Protótipo do App Mobile PWA (Android + iPhone | Cliente + Barbeiro/Dono):**
  - Criado `App\Http\Controllers\MobileAppController` e rotas `/app` (redirect `/baixar-app`), `/{slug}/app` (white-label por barbearia) e manifests W3C completos com ícones PNG 192/512 + `maskable` + `shortcuts` (`/app/manifest.webmanifest`, `/{slug}/app/manifest.webmanifest` e `/pwa/manifest.webmanifest`).
  - Construído App Shell mobile dedicado (`resources/views/layouts/mobile-app.blade.php`, `resources/views/mobile/hub.blade.php` e `resources/views/mobile/barbershop-app.blade.php`) com `viewport-fit=cover`, safe-areas iOS, barra inferior fixa de 4 abas (troca instantânea SPA via Alpine.js), Bottom Sheets deslizáveis e fluxo real de agendamento (`GET /{slug}/slots` + `POST /{slug}/book`) + **Modo Equipe** com agenda do dia ao vivo respeitando `canAccessTenant()`, `isRestrictedBarber()` e mascaramento LGPD.
  - Evoluído `public/sw.js` (`aurobarber-pwa-v2`, sem cache de `/admin`, `/saas` ou `/livewire`) com tela offline dedicada (`public/offline.html`) e fluxo de instalação Android (1-toque `beforeinstallprompt`) + iPhone/Safari (guia visual 2 passos), além de atalhos em `/buscar` e `barbershop-header.blade.php`.
  - Adicionada suíte dedicada `tests/Feature/Aurobarber/MobileAppPwaTest.php` (4 testes, 43+ asserções).

- **Auditoria Completa de Segurança (12 Domínios — SEC-01 a SEC-20):**
  - Corrigidos 20 achados de segurança (2 Críticos, 8 Altos, 8 Médios e 2 Baixos/Hardening), incluindo isolamento estrito de cargos em `UserResource`, `Gate::before` + `AppointmentPolicy` para `isRestrictedBarber()`, validação de tenant em `EditOwnProfile` e `EditBarbershopProfile`, proteção contra sequestro de host em `TenantService::resolveTenantFromHost()`, autorização completa em `FinancialReportPrintController`, bloqueio de spoofing de `Referer` em `EnsurePasswordIsChanged` + revogação de dispositivos confiáveis em `ForcePasswordChange`, `CheckSecurityAccessRules` pós-autenticação, `request()->isSecure()` em `AppServiceProvider`, endurecimento do `SaasWebhookController`, trava Demo em `PayableResource`, validação de uploads (`acceptedFileTypes`/`maxSize`), anti-WhatsApp-pumping em `ClientPortalController`, JSON-LD safe flags, headers/realpath em comprovantes PIX, timeouts no ViaCEP e ocultação de mensagens internas em `bootstrap/app.php`.
  - Publicado relatório consolidado em `docs/AUDITORIA_DE_SEGURANCA.md` e adicionada suíte `tests/Feature/Aurobarber/FullSecurityAuditRegressionTest.php`.

- **Fase 4 do Roadmap — Comanda Aberta + Resgate de Fidelidade no Checkout + Impressão A4 Dedicada:**
  - Adicionada migration de tenant `2026_12_05_230000_add_open_tab_and_loyalty_redemption_to_appointments_table`, ação **Comanda Aberta** (`DailySchedule::manageTabAction`) pré-preenchendo produtos no checkout e resgate atômico de prêmio do Cartão Fidelidade em `CheckoutService` (serviço grátis + comissão do barbeiro preservada).
  - Adicionadas páginas dedicadas de impressão A4 (`FinancialReportPrintController`) para **Contas Recebidas** e **DRE Mensal**.

- **Fase 3 do Roadmap — Confirmação 1-Clique + Bloqueios Recorrentes + Lista de Espera:**
  - Confirmação de presença em 1 clique em `/{slug}/agendamento/{token}/confirmar`, bloqueios únicos/semanais/quinzenais em `DailySchedule` (`block_group_id`) e `WaitlistEntry` (`UsesTenantSchema` + LGPD) com endpoint público `/{slug}/lista-espera` e tela `Atendimento → Lista de Espera` (`WaitlistPage`).

- **Fase 2 do Roadmap — Alerta Matinal Financeiro/Estoque (08h) + Monitor de Saúde WhatsApp:**
  - Criada migration global `2026_12_05_210000_add_whatsapp_finance_alerts_and_health_fields_to_barbershops_table`, comando `aurobarber:send-daily-finance-alerts` (08h, idempotente, com toggle em `WhatsAppAutomationPage`), comando `aurobarber:check-whatsapp-health` (a cada 30 min) e banner de alerta de desconexão no painel (`whatsapp-disconnected-banner.blade.php`).

- **Fase 1 do Roadmap — Comissões ↔ Caixa/Fluxo + DRE Mensal (`Financeiro → DRE Mensal`):**
  - Liquidação em `CommissionsPage` agora oferece sangria automática no Caixa do dia (pré-ativada para pagamentos em dinheiro) e `CashFlowForecastService` desconta `CommissionPayout` sem dupla contagem.
  - Criados `MonthlyDreService` e `MonthlyDrePage` com DRE Mensal Simplificado (Receita Bruta − Comissões − CMV − Despesas por Plano de Contas = Lucro Líquido Real), comparativo mês anterior, impressão/PDF e exportação CSV.

- **Contas Recebidas & Receitas (`Financeiro → Contas recebidas`):**
  - Criados `ReceivedPaymentsService` e `ReceivedPaymentsPage` consolidando automaticamente atendimentos pagos (incluindo pagamento dividido), vendas avulsas de produtos, Clube de Assinatura e entradas avulsas (com modal **Novo Recebimento Avulso**, sem migration), exibindo quebra por forma de pagamento, **Saldo Líquido Estimado** (`Recebido − Comissões − Contas Pagas`), extrato detalhado, impressão/PDF e exportação CSV.

- **Contas a Pagar — Aba Padrão Mês Atual, Semana Calendário (Seg–Dom) e Flags de Prazo:**
  - `ManagePayables` agora abre por padrão em **Mês Atual** (`current_month`), incluindo nova aba **Esta Semana** (`this_week`, segunda a domingo) e mantendo **Todas** ao final; os cards de `PayablesStatsOverview` acompanham automaticamente a aba ativa.
  - Adicionada flag visual **Prazo** (`Vencida há X dia(s)`, `Hoje`, `Amanhã`, `Esta semana`, `Este mês`) e filtros de período/intervalo de vencimento em `PayableResource`, com janela semanal alinhada em `PayablesOverviewWidget`.

- **Vitrine de Produtos + Layout 2 Colunas/Abas (`/{slug}`) + Portal "Meus Agendamentos" + Diretório `/buscar`:**
  - **Produtos com foto na vitrine:** migration de tenant `2026_12_03_180000_add_storefront_fields_to_products_table` (`description`, `image_url`, `show_on_public_page`), accessors em `Product`, upload JPG/PNG/WebP até 5 MB com `imageEditor()` e blindagem demo em `ProductResource`.
  - **Vitrine pública evoluída (`/{slug}`):** layout responsivo em 2 colunas (identidade AuroBarber) com sidebar sticky de informações (Localização + Google Maps, Horário semanal dinâmico com badge `Hoje` e status `Aberto agora`/`Fechado`, Formas de pagamento, Contato com cópia 1-clique e Instagram/WhatsApp) e abas (`Serviços`, `Produtos`, `Profissionais`, `Assinaturas`, `Avaliações`), além de ordenação por Nome/Valor.
  - **Portal "Meus Agendamentos" (`/{slug}/meus-agendamentos`):** `ClientPortalController` com login passwordless seguro por telefone via código OTP de 6 dígitos no WhatsApp (`EvolutionApiService`, `throttle:client-portal`, busca exclusiva via `SensitiveClientData::phoneHash()`), fallback por Telefone + Protocolo, atalho local (`localStorage`) no aparelho, visualização de Cartão Fidelidade e assinatura ativa do Clube.
  - **Diretório público de barbearias (`/buscar` e `/barbearias`):** migration `2026_12_03_181000_add_directory_fields_to_barbershops_table` (`show_in_directory`, `latitude`, `longitude`, `cached_rating_avg`, `cached_rating_count`), `BarbershopDirectoryController` em query única no schema `public`, busca por Nome, Cidade e Proximidade (geolocalização GPS / Haversine), ocultando `demo`, suspensas e barbearias privadas.
  - Adicionada suíte dedicada `tests/Feature/Aurobarber/PublicStorefrontAndPortalTest.php`.

- **Ambiente de Demonstração Resetável, Auto-Login Seguro e Blindagem Anti-Abuso:**
  - Criada configuração centralizada `config/demo.php` e helpers `Barbershop::isDemo()`, `Barbershop::canSendRealWhatsApp()` e `User::isDemoAccount()`.
  - Implementado auto-login seguro (`DemoAutoLoginController`): página de entrada em 1 clique (`/demo/painel`), endpoint `POST /demo/entrar` (CSRF + `throttle:15,1`) e link comercial criptograficamente assinado `GET /demo/acesso` (`signed` + `throttle:15,1`), além de atalho na tela `/admin/login` e banner informativo no topo do `/admin/demo`.
  - **Blindagem total do WhatsApp na demo:** bloqueio em profundidade na `EvolutionApiService` (rejeitando `Barbershop::demoInstanceName()`) e em todos os pontos de disparo (`WhatsAppAutomationPage`, `WhatsAppNotificationService`, `BookingController`, `CheckoutService`, `ClientRetentionPage`, `ClubManagementPage` e comandos cron).
  - **Travas anti-abuso no servidor:** bloqueio de troca de senha/e-mail/2FA e reset de senha por e-mail para contas demo (`EditOwnProfile`, `User`), travamento de `slug` e uploads de imagens (`EditBarbershopProfile`, `ServiceResource`), bloqueio de criação de filiais (`RegisterBarbershop`), bloqueio de edição/exclusão de contas demo e limite de usuários (`UserResource`), e bloqueio de comprovantes PIX / troca de plano SaaS (`ClientSubscriptionPage`, `TenantSaasPaymentController`).
  - Evoluído `aurobarber:seed-demo-barbershop --reset` para reset completo (barbearia, usuários Proprietário + Barbeiro, cargos, 6 serviços, 4 produtos, 6 clientes com aniversariante e clientes sumidos, 2 planos/assinaturas do Clube, agenda e caixa do dia), agendado a cada 3 horas em `routes/console.php`, com botões **"Resetar Demo"** e **"Link Auto-Login"** no painel `/saas` (`BarbershopResource`).
  - Adicionada suíte dedicada `tests/Feature/Aurobarber/DemoEnvironmentTest.php`.

- **Vitrine Pública da Barbearia (`/{slug}`) Evoluída:**
  - Upload de foto por serviço (`services.image_url`, migration `2026_11_29_180000_add_image_url_to_services_table`) com validação de imagem JPG/PNG/WebP e limite máximo de **5 MB** (`maxSize(5120)`) + editor no `ServiceResource`.
  - Barra de pesquisa instantânea, chips de filtro por categoria (`Cabelo`, `Barba`, `Combo / Pacote`, `Tratamentos & Química`), grid responsivo em 2 colunas com foto do serviço e paginação progressiva (**6 serviços iniciais** + botão *"Ver mais serviços"*).
  - Seção pública **Clube de Assinatura** exibida automaticamente quando a barbearia possui planos ativos (e plano SaaS compatível), com botão direto **"Quero saber mais no WhatsApp"** pré-preenchido com o plano escolhido.

- **Grade de 4 Planos SaaS (Solo + Equipe + Semestral Pro + Anual VIP):**
  - Adicionada coluna `max_professionals` em `public.saas_plans` (`SaasPlan`, `SaasPlanResource`), fallback em `Barbershop::getAllowedProfessionals()` e bloqueio no servidor em `CreateProfessional` para o **Plano Solo** (R\$ 49,90/mês, 1 profissional).
  - Criada migration não destrutiva `2026_11_29_170000_add_solo_plan_and_update_saas_pricing_ladder` cadastrando o Plano Solo e atualizando Equipe (R\$ 89,90), Semestral Pro (R\$ 79,90 + WhatsApp Automático) e Anual VIP (R\$ 69,90 — economia real de R\$ 240/ano, 22% OFF), além de atualizar `pricing-plans.blade.php` para 4 colunas com ancoragem de economia por cadeira.

- **Landing Page Comercial Atualizada + Automações Diárias WhatsApp (Aniversariantes & Resumo do Dono):**
  - Corrigidas todas as menções de teste grátis para **14 dias** (`faq-accordion`, `landing-lead-modal`, `CmsInitialContentSeeder` e sincronização da home salva em `public.pages`) e adicionados destaques para **WhatsApp Automático**, **Clube de Assinatura** e **Retenção Ativa**.
  - Criados comandos agendados `aurobarber:send-birthday-messages` (09h) e `aurobarber:send-daily-owner-summary` (21h) com toggles em `WhatsAppAutomationPage`, controle idempotente por dia e migration `2026_11_29_160000_add_whatsapp_birthday_and_owner_summary`.

- **Auditoria de Segurança + Evolução Spatie Permission `teams` por Barbearia:**
  - Habilitado `teams => true` (`barbershop_id`) no Spatie Permission + Filament Shield com `PermissionTeamResolver`, `TenantRoleService`, migration não destrutiva `2026_11_29_150000_enable_spatie_permission_teams` e blindagem de `RoleResource`/`RolePolicy` (isolamento estrito por barbearia e proteção de cargos padrão contra exclusão/renomeação).
  - Blindados `ResolveTenantSchema` (validação de `canAccessTenant()` antes de aceitar `Referer` ou gravar `active_tenant_id`) e `ValidateTenantSessionBinding` (cobertura estendida para rotas `livewire/*` e `X-Livewire`).
  - Restringido `RegisterBarbershop` a `owner`/`master_admin` (com provisionamento de schema e cargos isolados), migrada rota pública de avaliação para `/{slug}/avaliar/{token}` (eliminando IDOR por ID sequencial), corrigido escape XSS em `AdminPanelProvider` (`brand_color`/`logo_url`), removido `RateLimiter::clear` indevido em `bootstrap/app.php`, reativado CSRF em `*/book`, protegida geração de link manual WhatsApp em `ClientRetentionPage` com `SensitiveClientDataAccess`, ocultados segredos MFA em `User::$hidden` e endurecido webhook SaaS (`throttle`, apenas headers).
  - Adicionada suíte dedicada `tests/Feature/Aurobarber/SecurityAuditHardeningTest.php`.

- **Clube de Assinatura da Barbearia + Retenção Ativa & Aniversariantes (Entregas 3 e 4):**
  - Models de tenant (`UsesTenantSchema`) `ClubPlan` e `ClientSubscription` com página Filament em abas `ClubManagementPage` (`/admin/{slug}/clube-assinatura`), lançamento automático da mensalidade/renovação no Caixa e lembrete de renovação via WhatsApp.
  - Integração automática no `CheckoutService`: reconhece assinatura ativa cobrindo o serviço (com controle de limite mensal), zera a cobrança do serviço no balcão (evitando dupla contagem no caixa) e preserva integralmente a comissão do barbeiro (`commission_service_value` ou preço do serviço).
  - Página Filament em abas `ClientRetentionPage` (`/admin/{slug}/retencao-clientes`) com clientes sumidos (+15 a +60 dias) e aniversariantes dos próximos 7 dias, mascaramento LGPD e disparo 1-clique via Evolution API (com fallback para link manual `api.whatsapp.com/send`).
- **Teste Grátis Self-Service (`/comecar`) + Onboarding Rápido em 3 Minutos (`Primeiros Passos`):**
  - Cadastro público em `/comecar` (e `/teste-gratis`) blindado com rate limit (`trial-signup`), honeypot e Turnstile, provisionando automaticamente proprietário, barbearia em `trial` (14 dias por padrão, configurável por `SAAS_TRIAL_DAYS`), schema isolado PostgreSQL, profissional inicial e 3 serviços pré-configurados (`TrialProvisioningService`).
  - Página Filament `QuickOnboardingPage` (`/admin/{slug}/primeiros-passos`) no padrão de formulários em abas (`1. Barbearia & Horários`, `2. Equipe & Serviços`, `3. Seu Link no Ar!`) com cópia em 1 clique para a bio do Instagram e atalho direto para conectar o WhatsApp.
  - Link direto de teste grátis adicionado na tela `/admin/login`.
- **WhatsApp & Automações por Barbearia (Evolution API v2) + Autoatendimento do Cliente:**
  - Integração via `EvolutionApiService` com instância própria por tenant (`QR Code` no painel Filament `WhatsApp & Automações`, status em tempo real, desconexão e mensagem de teste).
  - Disparos assíncronos e idempotentes (`SendAppointmentWhatsAppJob` + `WhatsAppNotificationService`) para confirmação no agendamento, lembretes automáticos via cron (`aurobarber:send-appointment-reminders` a cada 10 min) e avaliação pós-atendimento no checkout.
  - Controle por plano SaaS (`SaasPlan.whatsapp_enabled`) e página pública de autoatendimento (`/{slug}/agendamento/{token}`) para o cliente consultar, reagendar ou cancelar respeitando antecedência mínima configurável.
- **Correção da Agenda Diária ("Agendamento não encontrado ou não acessível."):** criado trait `UsesTenantSchema` aplicado aos 10 models de tenant, impedindo herança indevida de `pgsql_public` em relacionamentos a partir de `Barbershop` e `User`.
- **Blindagem de models globais (`UsesPublicSchema`):** fixados `Role`, `Permission` (`App\Models\Permission`), `SecurityEvent`, `UserTrustedDevice`, `LandingLead`, `Page` e `SaasRestoreTestRun` em `pgsql_public`.
- **Correção de `EditRole` / `CreateRole`:** excluído o campo `description` da lista de permissões e filtrados valores nulos/vazios, resolvendo o erro de produção `Argument #1 ($permission) must be of type string, null given`.
- **Segurança HTTP e Banco (Padrão Aurosoft):**
  - Adicionados middlewares `SecurityHeaders` e `ValidateTenantSessionBinding`.
  - Adicionado `terminate()` em `ResolveTenantSchema` para restaurar `search_path` para `public`.
  - Configurados `TRUSTED_PROXIES` e timeouts defensivos PostgreSQL (`statement_timeout`, `lock_timeout`, `idle_in_transaction_session_timeout`).
- **Qualidade & CI:** corrigidos `BarberAgendaIsolationTest` e `BarbershopSlugReuseTest` (índice parcial no SQLite); adicionado job `postgres-tenancy` no `.github/workflows/quality.yml`.
- **Documentação & Governança:** criados `AGENTS.md`, `ARCHITECTURE.md`, `PROJECT_STATUS.md`, `DESIGN_SYSTEM.md`, `CHANGELOG_DEV.md`, `docs/MANUAL_DE_IMPLANTACAO_VPS.md` e `docs/PLANO_DE_RECUPERACAO_DE_DESASTRE.md`.

- **Fase 4 — Conexão Única PostgreSQL (`pgsql`) + Saúde de Tenants (Zero perda de dados):**
  - Removida a segunda conexão `pgsql_public`; `UsesPublicSchema` agora qualifica `getTable()` como `public.<tabela>` (mesmo padrão do Aurosoft).
  - Qualificadas `public.sessions`, `public.cache`, `public.cache_locks`, `public.jobs`, `public.barbershop_user` e tabelas Spatie (`public.roles`, `public.permissions`, etc.) em PostgreSQL.
  - Criada migration não destrutiva `2026_11_28_233000_repoint_tenant_foreign_keys_to_public_schema` reapontando FKs dos schemas `tenant_*` para `public.barbershops`/`public.users` sem tocar em registros existentes.
  - Criado comando `php artisan aurobarber:sync-tenant-health [--tenant=marinho] [--dry-run]` para auditoria e ressincronização segura de sequences PostgreSQL.
  - Validado ponta a ponta em PostgreSQL 16 local real + 105 testes Pest (601 asserções).

---

## Pendências Operacionais na VPS

1. **Deploy da Fase 4 na VPS (`/var/www/aurobarber`) preservando `/marinho`:**
   - Fazer backup preventivo (`php artisan saas:backup` ou dump do PostgreSQL).
   - Subir o código e rodar: `php artisan migrate --force`, `php artisan saas:migrate-tenants`, `php artisan aurobarber:sync-tenant-health --tenant=marinho` e `php artisan optimize:clear`.
