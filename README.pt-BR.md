<a id="readme-top"></a>

<div align="center">
  <img src="./design/logo/logo-light.svg" alt="Logo do Bipra" width="160">
  <h1>Bipra</h1>
  <p><strong>Caixa, venda rápida, estoque simples e recibo interno — PDV self-hosted em Laravel para loja pequena.</strong></p>
  <p>Para MEI, quiosque, barbearia, lanchonete e ateliê que precisam operar o balcão sem depender de suíte fechada. Não é emissor fiscal.</p>
  <p>
    <a href="#comecar-em-30-segundos">Começar</a> ·
    <a href="#o-que-e">O que é</a> ·
    <a href="#instalacao">Instalação</a> ·
    <a href="#como-testar">Testes</a> ·
    <a href="./LICENSE">Licença</a>
  </p>
  <p>
    <a href="./README.md">English</a> · <strong>Português (Brasil)</strong>
  </p>
  <p>
    <a href="./.github/workflows/ci.yml"><img alt="CI" src="https://img.shields.io/badge/CI-GitHub_Actions-2d6a4f"></a>
    <img alt="Licença MIT" src="https://img.shields.io/badge/licen%C3%A7a-MIT-444">
    <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-444">
    <img alt="PHP 8.3+" src="https://img.shields.io/badge/PHP-8.3%2B-444">
  </p>
</div>

> [!IMPORTANT]
> O Bipra gera **comprovante interno de venda — não é documento fiscal** (não emite NFC-e/SAT/NF-e). O Pix é BR Code estático (sem confirmação automática). Rode localmente/self-hosted com seus próprios dados; a loja de exemplo usa dados fictícios.

<div align="center">
  <img src="./docs/assets/preview.gif" alt="Fluxo real do Bipra: venda, resto a receber, recibo parcial e baixa" width="760">
  <p><sub>Telas reais: venda → entrada + resto → recibo parcial → A receber.</sub></p>
</div>

## Links rápidos

- [Arquitetura](./docs/arquitetura.md)
- [Identidade visual](./docs/identidade.md)
- [Decisões](./docs/decisions.md)
- [Runbook de operação/deploy](./docs/runbook.md)
- [Produto e jornada](./docs/produto.md)
- [Referências (mercado/legislação)](./docs/referencias.md)
- [Changelog](./CHANGELOG.md)

## O que é

Bipra é um ponto de venda self-hosted em **Laravel 13** (PHP 8.3+, Blade + Alpine.js, SQLite em modo WAL, compatível com MySQL/PostgreSQL via `.env`). Ele cobre a operação de balcão de uma loja pequena: abertura de caixa com fundo de troco, venda rápida (busca, código de barras, desconto, pagamento misto), estoque simples, recibo térmico/PDF/link público e fechamento com conferência por forma de pagamento.

O projeto também expõe uma API REST versionada (`/api/v1`), webhooks assinados por HMAC e pontos de extensão para impressora ESC/POS, pagamento, fiscal e ERP — para integrar sem acoplar o núcleo a um fornecedor pago.

## O que não é

- **Não é emissor fiscal.** Não emite NFC-e, SAT/MFE nem NF-e. O módulo de NF-e é **importação de XML** para dar entrada no estoque (leitura local, sem consulta à SEFAZ).
- **Não confirma Pix automaticamente.** Gera BR Code estático (EMV/CRC16) para conferência manual no app do banco; confirmação automática exige driver de PSP.
- **Não é ERP/contabilidade.** Foca no balcão (caixa, venda, estoque, recibo). Sincroniza com o Bling (API v3, OAuth2) e expõe API/webhooks para o resto.
- **Sem garantia de hardware.** O driver ESC/POS (incluindo gaveta) gera bytes reais e é testado unitariamente, mas a saída física precisa ser validada no equipamento alvo.

## Começar em 30 segundos

Requisitos: PHP 8.3+ (`pdo_sqlite`, `mbstring`, `dom`, `xml`), Composer 2 e Node 20+.

```sh
composer setup
php artisan db:seed --class=DemoStoreSeeder   # opcional: loja fictícia de exemplo
php artisan serve
```

Abra `http://localhost:8000`. Saída esperada do health check:

```sh
curl -s http://localhost:8000/health
# {"status":"ok","db":"ok","version":"0.2.0"}
```

Credencial de demonstração (apenas local/seed, nunca exibida na tela): `dono@exemplo.test` / `SenhaForte123!` (PINs `1234`, `2345`, `3456`).

## Recursos

| Recurso | O que você pode verificar |
|---|---|
| Caixa do dia | Abrir com fundo, registrar sangria/suprimento, fechar com conferência por forma e justificativa de diferença; detalhe do turno com impressão térmica 58/80 mm e PDF do fechamento |
| Venda rápida | Buscar produto, aplicar desconto, cobrar em pagamento misto, ver troco e emitir recibo |
| Estoque | Cadastrar/ajustar produto, importar/exportar CSV, dar entrada por XML de NF-e |
| Recibo | Tela térmica, PDF A4, link público `/r/{token}`, reimpressão auditada |
| Pix | BR Code estático (EMV + CRC16) e QR SVG gerados localmente |
| API e webhooks | REST `/api/v1` com token por escopo, OpenAPI, webhooks HMAC com log/reenvio |

## O que faz

- **Caixa:** abertura com fundo de troco; sangria e suprimento com motivo e teto por papel; fechamento imutável (Z) com esperado × contado por forma de pagamento, modo cego opcional e justificativa obrigatória para diferença. Ao fechar, abre a tela de conferência do turno (movimentações, vendas, valor contado por extenso) com impressão térmica 58/80 mm e PDF; turno aberto imprime a parcial (X). O histórico de turnos fica visível mesmo sem caixa aberto.
- **Venda:** busca instantânea, leitor de código de barras (USB/câmera), desconto em R$ ou %, pagamento misto com saldo vivo, atalhos de troco, fila offline (PWA) com sincronização idempotente.
- **Estoque:** produtos/variações, baixa atômica na venda, estorno no cancelamento, entrada/saída/inventário, alerta de mínimo, importação/exportação CSV e entrada por XML de NF-e (prévia + confirmação).
- **Recibo:** térmico 58/80 mm, PDF A4 com total por extenso, reimpressão auditada, página pública sem login, envio por WhatsApp (link) e Pix BR Code estático.
- **Bling (loja ↔ ERP):** em Integrações, envia produtos e pedidos de venda, atualiza saldo de estoque e traz o catálogo do Bling (casa por SKU), com log de sincronização e reprocessamento. Sem conta conectada roda em **modo teste rotulado**: monta o envio real, registra como simulado e não chama a API. Para conectar: crie o aplicativo no painel do Bling, defina `BLING_CLIENT_ID`/`BLING_CLIENT_SECRET` no servidor e use "Conectar ao Bling" (OAuth2, tokens criptografados por loja). Com `POS_ERP_DRIVER=bling`, o conector ERP usa essa sincronização.
- **Comparador de fornecedores:** em Preços (`/fornecedores`, gerente ou dono), cotações por produto e fornecedor com melhor preço atual, economia contra o mais caro, histórico completo e alerta de queda (limite em `POS_SUPPLIER_PRICE_DROP_PERCENT`, padrão 5%). Tabela de preços entra colada ou em CSV (`fornecedor;produto;unidade;preço;data`); fornecedor novo é criado e produto com nome igual ao do estoque é vinculado.
- **Relatórios e dados:** faturamento, formas de pagamento, mais vendidos, ticket médio, diferenças de caixa, estoque baixo, acompanhamento opcional do limite anual MEI, exportação CSV/PDF/JSON, backup SQLite (`VACUUM INTO`) e exclusão permanente da conta.
- **Integração:** API `/api/v1`, OpenAPI 3.1 (`/api/docs`), tokens por escopo, webhooks HMAC-SHA256 com idempotência/log, drivers desacoplados (impressora, pagamento, notificação, fiscal, ERP).

## Pagamento, A receber e fechamento

- **Crédito parcelado:** 1x a 12x. Os centavos que sobram da divisão vão para a 1ª parcela. O recibo mostra "Crédito 3x de R$ X". O caixa registra o valor cheio no crédito.
- **Entrada + resto e fiado:** o resto vira de 1 a 12 parcelas a receber (1º vencimento padrão em 30 dias, editável). Nome do cliente é obrigatório e não há troco.
- **A receber (`/a-receber`):** parcelas vencidas, a vencer e pagas; baixa por parcela com a forma de recebimento e comprovante (tela, térmico, PDF). Zerado o saldo, a venda passa a quitada.
- **Caixa e relatórios:** o turno conta só o dinheiro que entrou. A baixa entra no turno em que foi recebida, não no da venda. Relatórios separam vendido, recebido e a receber.
- **Cancelamento:** venda parcial sem baixa pode ser cancelada com o caixa dela aberto (estorna estoque e cancela parcelas). Com qualquer parcela já baixada, o cancelamento é **bloqueado**, para não corromper o caixa: a devolução é feita por sangria justificada e entrada no estoque. O saldo que não será recebido sai por baixa como perda.
- **Baixa como perda:** em A receber, gerente ou dono encerra todo o saldo pendente de uma venda parcial que não pode mais ser cancelada (já teve parcela baixada, ou o caixa da venda fechou, inclusive fiado), com motivo obrigatório e registro na auditoria. A venda fica "Encerrada por perda": continua no histórico e no vendido do período, e o relatório mostra o total perdido. Não movimenta o caixa e não pode ser desfeita. O motivo não aparece no recibo do cliente.

## O que valida

Cada item abaixo é validado no servidor (autoridade) e coberto por teste automatizado.

| Validação | Regra | Teste |
|---|---|---|
| Documento da loja (CPF/CNPJ) | Dígitos verificadores; aceita 11 (CPF) ou 14 (CNPJ) dígitos, rejeita sequência repetida/tamanho inválido | `tests/Unit/CnpjTest.php`, `tests/Feature/CnpjLookupTest.php` |
| Preço/valor monetário | Parseia `R$ 1.234,56`/`12,34` para centavos inteiros; rejeita vazio/negativo/formato inválido | `tests/Unit/DomainSupportTest.php` |
| Estoque na venda | Bloqueio atômico (`lockForUpdate`); impede vender acima do disponível; baixa idempotente | `tests/Feature/CashAndSalesTest.php` |
| Estoque insuficiente (concorrência) | Duas vendas simultâneas não negativam o estoque | `tests/Feature/CashAndSalesTest.php` |
| Pagamento | Método precisa ser aceito; valor > 0; sem resto a receber, o total pago cobre a venda; troco só sobre dinheiro | `tests/Feature/CashAndSalesTest.php` |
| Parcelamento no crédito | 1x a 12x, só no crédito; resto de centavos na 1ª parcela | `tests/Unit/InstallmentPlanTest.php`, `tests/Feature/InstallmentsAndReceivablesTest.php` |
| Resto a receber | Exige nome do cliente; cada parcela > 0; soma igual ao saldo; sem troco; vale também na sincronização offline | `tests/Feature/InstallmentsAndReceivablesTest.php` |
| Baixa de parcela | Exige caixa aberto; parcela paga ou cancelada é recusada | `tests/Feature/InstallmentsAndReceivablesTest.php` |
| Baixa como perda | Só venda parcial que não pode mais ser cancelada (parcela baixada ou caixa da venda fechado); motivo obrigatório; gerente ou dono; depois não aceita baixa nem cancelamento | `tests/Feature/InstallmentsAndReceivablesTest.php` |
| Sangria x saldo em caixa | Sangria acima do saldo disponível em dinheiro é rejeitada | `tests/Feature/CashAndSalesTest.php` |
| Fechamento de caixa | Contagem por forma; diferença = contado − esperado; justificativa obrigatória quando há diferença | `tests/Feature/CashAndSalesTest.php` |
| Conferência e impressão do fechamento | Fechar abre o detalhe do turno; térmica 58/80 mm e PDF do Z (parcial X com turno aberto); histórico sem caixa aberto; recibo PDF com total por extenso; outra loja recebe 404 | `tests/Feature/CashCloseReceiptsTest.php`, `tests/Unit/AmountInWordsTest.php` |
| Idempotência de venda offline | `client_uuid` repetido não duplica venda | `tests/Feature/CashAndSalesTest.php` |
| XML de NF-e (upload) | DOCTYPE/entidade externa bloqueados; limite 1 MB; raiz NF-e/NFC-e; chave de acesso com 44 dígitos e DV; mesma chave não importa duas vezes na loja | `tests/Unit/NfeParserTest.php`, `tests/Feature/NfeImportTest.php` |
| Sincronização com o Bling | Modo teste simula e rotula o log sem chamar a API; conectado, envia produto/pedido/estoque, traz catálogo por SKU, registra erro da API e reprocessa; OAuth exige credencial do aplicativo e valida o estado | `tests/Feature/BlingSyncTest.php` |
| Comparador de fornecedores | Melhor cotação vigente por fornecedor, economia, histórico, alerta de queda, importação de tabela colada/CSV vinculando produto pelo nome; só gerente ou dono; outra loja não apaga cotação | `tests/Feature/SupplierComparatorTest.php` |
| Autenticação e papéis | Rotas de operação exigem login; ações sensíveis exigem papel (dono/gerente/caixa) | `tests/Feature/AuthRolesAndSettingsTest.php` |
| Limite de taxa (login/reset/API) | `throttle` nas rotas sensíveis de autenticação, recuperação e importação | `routes/web.php`, `tests/Feature/PasswordResetTest.php` |
| Webhook HMAC | Assinatura HMAC-SHA256 verificável; reenvio/idempotência registrados | `tests/Feature/ApiAndWebhookTest.php` |
| API por escopo | Token sem escopo exigido é rejeitado (401/403) | `tests/Feature/ApiAndWebhookTest.php` |

## Capturas

| Superfície | Captura |
|---|---|
| Landing (desktop) | ![Landing do Bipra em desktop](./docs/screenshots/landing-desktop.png) |
| Landing (mobile) | ![Landing do Bipra em mobile](./docs/screenshots/landing-mobile.png) |
| Venda rápida (PDV) | ![Tela de venda rápida com produtos e sacola](./docs/screenshots/pdv-desktop.png) |
| Caixa | ![Tela de caixa com movimentos e fechamento](./docs/screenshots/caixa-desktop.png) |
| Recibo | ![Recibo interno de venda](./docs/screenshots/recibo-desktop.png) |

> Capturas geradas pelo script determinístico (`npm run screenshots`). Revise abrindo os PNGs em `docs/screenshots/`.

## Requisitos

- PHP 8.3+ com extensões `pdo_sqlite`, `mbstring`, `dom`, `xml` (testado com PHP 8.4 no CI)
- Composer 2
- Node 20+ e npm
- SQLite 3 (padrão) — ou MySQL/PostgreSQL configurados no `.env`

## Instalação

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install
npm run build
```

## Rodar a partir do código-fonte

```sh
php artisan serve
# em outro terminal, para assets em watch:
npm run dev
```

Seed de demonstração (dados fictícios): `php artisan db:seed --class=DemoStoreSeeder`.

## Como testar

Comando equivalente ao gate local/CI:

```sh
composer check
```

O que ele roda: `pint --test` (estilo), `phpstan analyse` (Larastan, nível 5) e `php artisan test` (PHPUnit, SQLite em memória).

Suíte E2E (Playwright, porta 18011, banco isolado `database/e2e.sqlite`):

```sh
npm run test:e2e
```

Gate completo (tokens/copy + build + PHP + E2E):

```sh
npm run check
```

Saída real medida (`composer check` / PHPUnit): `72 tests, 447 assertions` passando.

## Decisões

| Pasta | Por quê |
|---|---|
| `app/Domain/` | Regras de negócio fora de controller/rota (caixa, venda, estoque, NF-e, Pix, webhook) |
| `app/Http/Controllers/` | Camada HTTP fina (orquestra request/resposta) |
| `app/Drivers/` | Contratos para impressora, pagamento, notificação, fiscal e ERP (nulo/real por configuração) |
| `app/Services/` | Integrações externas isoladas (ex.: consulta CNPJ BrasilAPI) |
| `resources/views/` | Blade + Alpine.js; UI server-rendered, JS pequeno |
| `tests/Feature` + `tests/Unit` | Regras e fluxos cobertos com SQLite em memória |
| `e2e/` | Fluxo real no navegador (Playwright + axe) |
| `docs/` | Decisões, arquitetura, runbook, revisões, capturas |

Decisões registradas: [docs/decisions.md](./docs/decisions.md) e [docs/decisoes.md](./docs/decisoes.md).

## i18n

- Interface do app: **pt-BR** (público-alvo Brasil).
- Landing: **pt-BR** (`/`) e **en** (`/en`), com `hreflang` e conteúdo por catálogo de tradução.
- Documentação: `README.md` (EN, resumo) + `README.pt-BR.md` (detalhado).

## FAQ

**Isso emite nota fiscal?** Não. Gera comprovante interno de venda. A importação de XML de NF-e serve só para dar entrada no estoque.

**O Pix confirma sozinho?** Não. O sistema gera o BR Code estático; a conferência do pagamento é manual (ou via driver de PSP que você integrar).

**Funciona sem internet?** O PDV tem fila offline (PWA) que sincroniza ao reconectar. Recursos que dependem de rede (ex.: consulta CNPJ) precisam de conexão.

**Onde ficam os dados?** Em um arquivo SQLite local (`database/database.sqlite` por padrão). Você pode fazer backup por `VACUUM INTO` na tela de Configurações.

## Solução de problemas

- **`php artisan serve` sobe, mas a página fica sem estilo:** rode `npm run build` (ou `npm run dev` em outro terminal).
- **Erro de permissão no SQLite:** garanta que `database/` e o arquivo `.sqlite` são graváveis pelo processo PHP.
- **E2E falha por porta ocupada:** a suíte usa a porta `18011` e um banco isolado `database/e2e.sqlite`; encerre processo preso nessa porta.
- **Importação de NF-e rejeitada:** confira se o XML é NF-e/NFC-e (modelo 55/65), tem 44 dígitos de chave e não passa de 1 MB.

## Roadmap

- [x] Caixa (abertura, sangria/suprimento, fechamento com diferença)
- [x] Venda rápida com pagamento misto e recibo
- [x] Estoque + importação/exportação CSV
- [x] Crédito parcelado, venda parcial/fiado e A receber
- [x] Baixa como perda do saldo de venda que não pode mais ser cancelada
- [x] Entrada de mercadoria por XML de NF-e
- [x] API v1 + webhooks HMAC
- [x] Landing pt-BR/en
- [ ] Validação de NF-e por assinatura digital / consulta SEFAZ (fora do escopo local)
- [ ] Confirmação automática de Pix via PSP
- [ ] Emissão fiscal (NFC-e/SAT) — apenas ponto de extensão hoje

## Contribuindo

Veja [CONTRIBUTING.md](./CONTRIBUTING.md). Resumo: `composer setup` → branch → `composer check` → PR.

## Licença

MIT — veja [LICENSE](./LICENSE).

## Privacidade

O sistema roda self-hosted. Dados de vendas/clientes ficam no seu banco. A consulta de CNPJ (opcional) chama a BrasilAPI quando solicitada pelo usuário. Não há telemetria embutida.

---

Feito por [Edson Cantuaria](https://edsondev.com.br).
