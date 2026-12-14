---
name: desenvolvimento-frontend
description: Guia sênior de desenvolvimento frontend no ecossistema Laravel, focado em Acessibilidade (a11y), Carregamento Não Bloqueante, Mobile First, PWA e Design System DaisyUI v5.
---

# Skill: Desenvolvimento Frontend Sênior (PNSL-NTM)

Esta Skill define os padrões e as diretrizes inegociáveis para o desenvolvimento e manutenção das interfaces do usuário (UI/UX) do projeto PNSL-NTM. O objetivo é garantir interfaces extremamente rápidas, com ergonomia de aplicativo mobile nativo, totalmente acessíveis e alinhadas com **Tailwind CSS v4**, **DaisyUI v5** e **PWA**.

> [!IMPORTANT]
> A **fonte de verdade** para identidade visual, paleta de cores, tipografia, tokens de design, jornadas de usuário e diretrizes completas de acessibilidade é o documento [DESIGN.md](file:///home/n0va1s/projects/movimentocanonico/docs/DESIGN.md). Esta Skill define os **princípios de implementação**; o DESIGN.md define **o quê** implementar.

---

## 1. Diretrizes de Arquitetura UI/UX

### A. Acessibilidade Máxima (a11y — WCAG 2.2 Nível AA)
O sistema deve ser plenamente acessível a qualquer pessoa. Aplique rigorosamente (referência completa em [DESIGN.md §7](file:///home/n0va1s/projects/movimentocanonico/docs/DESIGN.md)):
1. **Semântica HTML:** Use tags nativas (`<header>`, `<main>`, `<nav>`, `<footer>`, `<article>`, `<section>`, `<dialog>`) em vez de empilhar `<div>`. Um único `<h1>` por página, sem pular níveis de heading.
2. **Navegação via Teclado:** Todo componente interativo (botões, links, dropdowns, `<dialog>`) deve possuir estados de `:focus-visible` claros e permitir navegação fluida via `Tab` e fechamento via `Esc`. Inclua skip link "Pular para o conteúdo" em todas as páginas.
3. **Atributos ARIA:** Insira `aria-label` em botões de ícone sem texto, `aria-expanded` em drawers/menus retráteis, `aria-current="page"` na navegação ativa (`dock` e sidebar), `aria-live="polite"` em toasts e regiões dinâmicas Livewire, e `role="progressbar"` com `aria-valuenow` em barras de progresso.
4. **Contraste e Cores:** Mantenha contraste WCAG AA mínimo (4.5:1 para texto normal, 3:1 para texto grande e componentes UI). Não use cores como única pista visual (adicione badges ou ícones auxiliares). Valide em **ambos os temas** (`canonico-light` e `canonico-dark`).
5. **Movimento Reduzido:** Respeite `prefers-reduced-motion` com regra CSS que desabilita animações. Nenhuma transição de UI deve durar mais que 300ms.
6. **Zoom e Redimensionamento:** Layout funcional em zoom até 200%. Nunca use `user-scalable=no` no viewport meta. Prefira `rem`/`em` sobre `px` fixo para fontes.

### B. Carregamento Não Bloqueante e Leveza (Zero Render-Blocking)
Para garantir velocidade instantânea e manter a UI interativa no primeiro segundo:
1. **Zero JS Extra para UI:** DaisyUI v5 é puramente CSS. Use apenas **Alpine.js** (embutido no Livewire) e `<dialog>`/`<details>` nativos do navegador para interatividade.
2. **CSS Crítico:** Utilize `@vite` com Tailwind CSS v4 + `@plugin "daisyui"`. Evite injetar frameworks CSS secundários no Blade.
3. **Ícones SVG Otimizados:** Nunca utilize imagens rasterizadas (PNG/JPG) para ícones. Use exclusivamente **Blade Heroicons** (`<x-heroicon-o-*>` / `<x-heroicon-s-*>`) ou `<svg>` inline otimizados.
4. **Lazy Loading:** Imagens de perfil ou fotos de eventos devem carregar sob demanda usando `<img loading="lazy" ...>`.

### C. Design Mobile First & App Shell Nativo
Desenhe incondicionalmente pensando em telas pequenas (320px–390px) primeiro. O layout desktop (`lg:`) é uma expansão natural do fluxo mobile.
1. **App Shell Mobile (`<x-layouts.app.mobile-shell>`):**
   - **Mobile (`< lg`):** `navbar` superior compacta + `<main>` com espaçamento inferior seguro (`pb-24`) + **`dock` inferior fixo** (máximo 5 destinos) + `drawer` para menu completo/secundário.
   - **Desktop (`>= lg`):** `drawer lg:drawer-open` exibindo sidebar lateral fixa e ocultando o `dock`.
2. **Safe Area Insets:** Mantenha `viewport-fit=cover` no `<meta name="viewport">` para que o `dock` e `navbar` respeitem o notch e a barra de gestos do iOS/Android.
3. **Touch Targets Seguros:** Todo elemento clicável em telas mobile deve possuir área mínima de **48px × 48px** (`min-h-12 min-w-12` ou `btn-lg`/`input-lg` quando aplicável).
4. **Bottom Sheets em vez de Modais Centrais:** Em mobile, abra ações secundárias, filtros e consultas rápidas como Bottom Sheets usando `<x-ui.sheet>` (`modal modal-bottom sm:modal-middle`).
5. **Layout Flexível:** Dê preferência a listas (`list` / `card`) no mobile e expansão para grids/tabelas em `md:`/`lg:`.

### D. Melhores Práticas de PWA (Offline & Instalação)
A aplicação deve ser rápida e utilizável em condições ruins de rede:
1. **Manifesto PWA:** Mantenha a configuração do `vite-plugin-pwa` com ícones válidos, `theme_color` alinhado ao tema e `display: standalone`.
2. **Estratégias de Cache:** Garanta que fontes, ícones SVG estáticos e assets do app shell sejam cacheados pelo service worker.
3. **Skeletons Leves:** Para carregamento assíncrono Livewire (`wire:loading`), use a classe `skeleton` do DaisyUI em vez de bloqueios pesados.

---

## 2. Utilização do DaisyUI v5 & Componentes `<x-ui.*>`

O projeto utiliza **DaisyUI v5** (100% gratuito, licença MIT) com temas semânticos **`canonico-light`** e **`canonico-dark`** configurados em [app.css](file:///home/n0va1s/projects/movimentocanonico/resources/css/app.css), encapsulados por componentes Blade internos em `resources/views/components/ui/`.

> [!IMPORTANT]
> **Não use Livewire Flux (`<flux:*>`, `\Flux::toast`, `$flux.*`) em telas novas ou refatoradas.** O projeto está migrando progressivamente para remoção total do Flux.
> Sempre prefira tokens semânticos do DaisyUI (`bg-base-100`, `bg-base-200`, `text-base-content`, `border-base-300`, `btn-primary`, `badge-accent`) em vez de empilhar `bg-white dark:bg-zinc-800`.

### Exemplos de Transposição para DaisyUI v5 / `<x-ui.*>`

#### Inputs, Selects e Textareas
```blade
<!-- ✅ Excelente (Acessível, semântico, touch-friendly e integrado a erros de validação) -->
<x-ui.textarea
    name="txt_observacao"
    label="Observações"
    placeholder="Informe observações relevantes..."
    rows="3"
/>
```

#### Botões com Ícones (Heroicons)
```blade
<!-- ✅ Excelente (Touch target >= 48px no mobile, tokens semânticos) -->
<button type="submit" class="btn btn-error min-h-12 gap-2">
    <x-heroicon-o-trash class="size-5" aria-hidden="true" />
    <span>Excluir</span>
</button>
```

#### Badges e Status
```blade
<!-- ✅ Excelente -->
<span class="badge badge-success badge-soft gap-1 font-semibold">
    <x-heroicon-s-check-circle class="size-3.5" aria-hidden="true" />
    Aprovado
</span>
```

#### Bottom Sheet / Modal Responsivo
```blade
<!-- ✅ Excelente (Bottom sheet no celular, modal centralizado no desktop) -->
<x-ui.sheet id="modal-consulta" title="Consulta de Saldo">
    <livewire:mercadinho.consulta-saldo />
</x-ui.sheet>
```

#### Toasts (Livewire e Sessão)
```php
// Em componentes Livewire / Volt:
$this->dispatch('toast', message: 'Registro salvo com sucesso!', variant: 'success');
```

---

## 3. Tokens de Design (Referência Rápida — DaisyUI v5)

Consulte [DESIGN.md](file:///home/n0va1s/projects/movimentocanonico/docs/DESIGN.md) para a lista completa. Mapeamento nos temas `canonico-light` / `canonico-dark`:

| Token Visual | Valor (Light) | Variável / Classe DaisyUI v5 |
|:-------------|:--------------|:-----------------------------|
| **Fonte** | Nunito (400–800) | `font-sans` |
| **Primary** | `#6366f1` (Indigo) | `--color-primary` / `bg-primary`, `text-primary`, `btn-primary` |
| **Secondary** | `#06b6d4` (Cyan) | `--color-secondary` / `bg-secondary`, `btn-secondary` |
| **Accent** | `#f472b6` (Coral/Pink) | `--color-accent` / `bg-accent`, `badge-accent` |
| **Success** | `#10b981` | `--color-success` / `badge-success`, `alert-success` |
| **Warning** | `#f59e0b` | `--color-warning` / `badge-warning`, `alert-warning` |
| **Danger** | `#ef4444` | `--color-error` / `btn-error`, `alert-error` |
| **Superfície Página** | `#fafafa` / `#18181b` | `bg-base-200` |
| **Superfície Card** | `#ffffff` / `#27272a` | `bg-base-100` |
| **Borda Padrão** | `#e5e7eb` / `#3f3f46` | `border-base-300` |
| **Border Radius (Card)** | `16px` / `12px` | `--radius-box` (`rounded-box`) |
| **Touch Target Mínimo** | `48×48px` | `min-h-12 min-w-12` |

> Nunca use valores hex ad-hoc nem duplique `dark:*` quando um token `base-*` ou semântico do DaisyUI resolve automaticamente.

---

## 4. Checklist de Validação Frontend

Antes de finalizar qualquer tela Blade/Volt, revise:

### Acessibilidade (a11y)
- [ ] Elementos interativos focáveis via `Tab` com `:focus-visible` claro?
- [ ] Botões de ícone sem texto possuem `aria-label`? Ícones decorativos possuem `aria-hidden="true"`?
- [ ] Regiões Livewire dinâmicas e toasts possuem `aria-live="polite"` ou `role="alert"`?
- [ ] Barras de progresso possuem `role="progressbar"` + `aria-valuenow`?
- [ ] Contraste ≥ 4.5:1 (texto normal) e ≥ 3:1 (texto grande/UI) em `canonico-light` e `canonico-dark`?
- [ ] `prefers-reduced-motion` respeitado?
- [ ] Heading hierarchy correta (`<h1>` único, sem pular níveis)?
- [ ] Skip link "Pular para o conteúdo" presente no layout?

### Mobile First & App Shell
- [ ] A tela funciona em 320px e 390px sem scroll horizontal?
- [ ] Touch targets ≥ 48×48px em mobile?
- [ ] O `dock` inferior não encobre botões de ação ou o último item da página (`pb-24 lg:pb-8`)?
- [ ] Modais secundários usam `<x-ui.sheet>` (`modal-bottom sm:modal-middle`)?
- [ ] Layout funcional em zoom 200%?

### Design System & Temas
- [ ] Zero uso de `<flux:*>`, `\Flux::toast` ou `$flux.*` na tela migrada?
- [ ] Cores usam tokens semânticos DaisyUI (`base-100/200/300`, `primary`, `accent`, `success`, `warning`, `error`)?
- [ ] Tema (`data-theme`) preservado após navegações com `wire:navigate`?
- [ ] Ícones usam `<x-heroicon-o-*>` / `<x-heroicon-s-*>`?

### Performance & PWA
- [ ] Sem bibliotecas JS externas adicionadas (apenas Alpine.js/Livewire/HTML nativo)?
- [ ] Conteúdo assíncrono exibe `skeleton` do DaisyUI?
- [ ] Imagens usam `loading="lazy"`?
