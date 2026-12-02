# FEUX P03C — Produtos, Estoque e Movimentações

## Objetivo

Terceira adoção do Design System compartilhado P03A/P03B. Redesenha a hierarquia das jornadas de pesquisa, cadastro, edição, consulta, estoque e movimentação, com cabeçalhos consistentes, indicadores, seções semanticamente identificadas, painéis de filtros e resultados, navegação e cartões de operação.

## Telas alcançadas

- Produtos: listagem operacional legada, listagem unificada, cadastro, edição e ficha.
- Estoque: posição física, movimentações/histórico, ajuste e saída manual.

## Contratos obrigatórios

- Estilos só ativam com `.sos-ds-p03c`; a importação do SCSS não altera outros módulos.
- Os indicadores de listagem vêm exclusivamente do paginator existente. Os quatro indicadores de estoque já fornecidos pelo controller permanecem inalterados; nenhuma nova consulta ou projeção financeira.
- Formulários, `@csrf`, `_method`, Livewire, ações de confirmação, permissões, campos de quantidade, saldo, preços, anexos e referências mantêm os contratos originais.
- O catálogo externo **não** representa saldo físico confirmado da oficina e deve continuar distinto dos produtos operacionais.
- Não modifica backend, migrations, rotas, endpoints, banco, Docker ou Compras.
- A lista unificada não pode perder informações de origem, status, fornecedor, disponibilidade e links existentes.

## QA no navegador ainda obrigatório

- Listagens operacional e unificada em 320, 375, 768 e 1440 px, incluindo filtros, resultados, estado vazio e paginação.
- Cadastro e edição com Livewire: seleção, máscaras, imagens, preços, aplicações, validação e CSRF.
- Ficha: galeria, fornecedor/catálogo, informações divergentes, estoque próprio e links de edição.
- Estoque: indicadores gerais, filtros, resultado vazio, baixo estoque, zerado e histórico por produto.
- Movimentações: entrada, saída e ajuste; origem documental e saldo anterior/posterior; filtro por data/produto; empty state.
- Ajuste e saída: validar quantidades com dados sintéticos, cálculo visual do ajuste, bloqueios de negócio, teclado, contraste, zoom 200% e sessão/permissões.
- Conferir funcionalidade sem JS onde aplicável e buscar duplicidade de submissões.

## Limitações

O patch é um **primeiro redesenho coerente das telas acima**, não a conclusão do frontend global. Testes estáticos/Node e build não substituem navegador ou regressão Laravel em ambiente isolado. Não fazer push, PR, merge ou deploy nesta execução.
