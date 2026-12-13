# Identidade visual: Balcão e Caixa Registradora

Conceito: **o balcão inteiro é a caixa registradora** — visor de total monumental e teclas físicas navegam a página. Campo dominante preto-de-balcão (`#14110D`), superfície escura (`#1A1712`), teclas de ação em âmbar (`#E8B653`), tinta creme (`#F3EDE2`) e âmbar de realce (`#F5B14C`). A fita térmica serrilhada creme (`#F5EFE4`) sobrevive como **objeto físico que sai da fenda do visor** (motivo de recibo e fechamento, nunca campo dominante).

Fonte da verdade: `design/tokens.json`. `npm run tokens` gera `resources/css/tokens.css` e valida contraste WCAG AA em todos os pares críticos. `npm run check` executa tokens, copy, testes unitários, build, `composer check` e Playwright.

## Resolução de divergência histórica
- Versões anteriores registravam duas trilhas conflitantes: `docs/identidade.md` citava papel térmico claro, terracota (`#C43E1C`) e IBM Plex; `design/tokens.json` adotara fundo claro neutro (`#F7F8FA`) e Inter.
- Resolução adotada: prevalece a identidade declarada entre sistemas — campo preto-de-balcão (`#14110D`), superfície `#1A1712`, âmbar-tecla `#E8B653`, tinta creme `#F3EDE2`, âmbar realce `#F5B14C`, fontes **Manrope** e **JetBrains Mono**, e forma de caixa registradora tátil.
- A fita térmica serrilhada creme permanece como elemento físico de comprovante e fechamento Z saindo da fenda da registradora.
- No app logado, a área operacional preserva leitura limpa e rápida, enquanto o trilho superior e a barra móvel carregam o selo preto-de-balcão com tecla ativa em âmbar (`#14110D` / `#E8B653`).

## Marca
- Logo: ícone de recibo/registradora com três traços creme e ponto âmbar sobre bloco preto-de-balcão arredondado (`#14110D` / `#221D17`), wordmark em Manrope. Gerado por `npm run logo` (`scripts/gen-logo.mjs`) em `design/logo/` e `public/brand/`.
- Nome: **Bipra**. Funciona em PT e EN sem tradução.

## Paleta
| Token | Hex | Uso |
|---|---|---|
| `counter` / `rail` | `#14110D` | Campo dominante da landing e trilho/selo do app |
| `counter-surface` | `#1A1712` | Chassi da registradora e painéis secundários escuros |
| `counter-key` | `#221D17` | Teclas físicas de produto e navegação-âncora |
| `counter-border` | `#332B22` | Filetes, sulcos de chassi e bordas táteis |
| `counter-amber` | `#E8B653` | CTA principal ("Abrir o caixa"), tecla ativa, selo de operador |
| `counter-amber-hi` | `#F5B14C` | Dígitos do visor de total, realces de atalho e foco |
| `counter-ink` | `#F3EDE2` | Tinta creme sobre preto-de-balcão |
| `counter-muted` | `#B8AE9E` | Rótulos secundários e legendas sobre escuro (contraste AA > 8:1) |
| `tape-paper` | `#F5EFE4` | Objeto fita térmica serrilhada (recibo e fechamento) |
| `tape-ink` | `#171410` | Impressão monoespaçada sobre a fita térmica |

## Tipografia
- **Manrope** (variável local via `@fontsource-variable/manrope`, pesos 400–800): títulos, teclas e interface.
- **JetBrains Mono** (local via `@fontsource/jetbrains-mono`, pesos 400/500/600/700): visor de total, códigos de tecla (`F1`–`F4`), recibo térmico, fechamento e payloads de API.
- Sem CDN de fontes. Números sempre em `tabular-nums`.

## Forma, navegação e movimento
- **Forma:** balcão tátil escuro, chassi chanfrado, teclas grandes de caixa registradora com relevo físico e visor de total embutido.
- **Navegação:** praças de venda/fechamento via teclas físicas (`F1 Vender`, `F2 Caixa`, `F3 A receber`, `F4 Estoque`) somadas à faixa técnica de atalhos diretos.
- **Animação-assinatura:** *total assenta no visor* — contagem curta com assentamento reversível por `transform`/`opacity` e filete âmbar de confirmação; desligada integralmente sob `prefers-reduced-motion: reduce`.
- **Anti-padrão evitado:** fundo creme/claro dominante, hero em duas colunas com captura gigante abaixo, grade de cartões iguais e trio clonado.
- **Regras de composição:** sem credenciais de demo na tela, sem emoji em UI, copy em voz neutra (sem primeira pessoa), explicações longas em popover discreto.
