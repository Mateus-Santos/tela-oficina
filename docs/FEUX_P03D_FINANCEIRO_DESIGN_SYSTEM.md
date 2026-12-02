# FEUX P03D — Redesenho de contas a receber e contas a pagar

## Base e escopo

Base local real na JAI: P04 `e6cc989f7447f3079b523a4c460405a3f21ca1ec`; árvore esperada `54614be4ea4c16f1ded13d6491389f59dea996d6`, reconstruída de P03C+P04. `origin/development` de referência: `b5723e4fb5e596450f52f5c12b3289e93979e0c3`.

O P03D aplica o Design System P03A–P03C a oito telas operacionais: listagem, cadastro, edição e ficha de **Contas a Receber** e **Contas a Pagar**. Não moderniza ainda categorias, formas de pagamento, contas de sócios, dashboards globais nem a operação de recebimento isolada.

## Redesenho

- Cabeçalho padronizado com identificação do contexto, título e explicação em todas as oito telas.
- Navegação por etapas/seções organizada, consistente e alcançável por teclado e toque.
- Indicadores de valores com superfície, hierarquia e números tabulares: **números originais calculados pelo Laravel**, sem novos cálculos JS.
- Seção própria para os filtros oficiais, com título acessível, e apresentação de agenda por vencimento.
- Formulários e fichas com superfície, agrupamento, foco visível, tipografia e responsividade alinhados ao design system.
- Estilo escopado em `.cadastro.feux-moderno.sos-ds-page.sos-ds-p03d`, sem alteração visual automática em outros módulos.

## Contratos intocados

Nenhuma alteração em `app/`, `routes/`, `database/`, controllers, actions, requests, contas, parcelas, cálculos, saldo, quitação, estornos, compra, estoque ou Central de Notas. As oito views preservam exatamente as mesmas rotas, nomes de campos, números de formulários, tokens CSRF, métodos, botões e scripts Vite existentes.

Os testes históricos de G22/G23/P00A/P01A foram ajustados **somente** para reconhecer a adição visual intencional. Mantêm verificações de rotas, dados e operações. Há novos testes P03D comparando essas oito views com o commit anterior por rota, campo, CSRF, método e contagem de formulários.

## Gates e homologação

Regressão JavaScript completa em clone de ensaio é obrigatória. Build Vite é obrigatório na JAI antes de permitir commit. A realização dos dois não substitui QA funcional real. Testar em `320`, `375`, `390`, `768` e `1440` px, com zoom 200%, teclado, foco, contraste, formulários, permissões e erros do Laravel, dados em aberto, parciais, vencidos e quitados; verificar pagamentos, recebimentos, anexos, estornos, bloqueios, paginação e filtros sem operações financeiras reais fora do ambiente de homologação. O QA deve ocorrer em ambiente isolado, com dados sintéticos ou cópia controlada sem risco financeiro.

Nenhum push, PR, merge, deploy, novo Compose ou escrita no banco ocorre no patch. Somente a feature local é alterada mediante consentimento após gates e backup Git verificado.
