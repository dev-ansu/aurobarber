# Design System — AuroBarber

## Identidade Visual e Stack UI

- **Painéis (`/admin` e `/saas`):** Filament 5 + Tailwind CSS 4, tema compilado via Vite (`resources/css/filament/admin/theme.css`).
- **Paleta padrão:**
  - `primary`: `Color::Amber` (`#d97706` como cor padrão de marca quando a barbearia não define `brand_color`).
  - `gray`: `Color::Slate` (`#020617` como fundo escuro de referência).
  - Modo escuro habilitado por padrão (`->darkMode(true)`), mantendo suporte completo a modo claro em componentes customizados (`dark:*`).
- **Navegação:** sidebar recolhível em desktop (`->sidebarCollapsibleOnDesktop()`), agrupamento por domínio (`Atendimento`, `Equipe`, `Serviços`, `Financeiro`, etc.).

## Diretrizes de Componentes

1. **Preferir componentes nativos do Filament:** usar `<x-filament::section>`, `<x-filament::button>`, `<x-filament::icon-button>`, `<x-filament::badge>` e schemas nativos (`Section`, `Tabs`, `Grid`) em vez de CSS ad-hoc.
2. **Views Blade públicas e modais:** manter consistência tipográfica, contraste acessível em modo claro/escuro e responsividade mobile-first (barbeiros utilizam fortemente a Agenda Diária no celular).
3. **Feedback ao usuário:** ações críticas devem sempre usar confirmação (`->requiresConfirmation()`) e notificações Filament claras (`success`, `warning`, `danger`), nunca expondo stack traces ou mensagens `SQLSTATE` cruas.
4. **Assets:** qualquer alteração em CSS/JS ou classes Tailwind novas exige `npm run build` antes do deploy.
