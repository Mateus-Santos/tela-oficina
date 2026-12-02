# FEUX P03B — Clientes, Modelos e Veículos dos Clientes

## Entrega

Adoção do design system iniciado no P03A em **dez** telas: quatro de Cliente, três de modelos de Veículo e três de Veículos dos Clientes. O objetivo é hierarquia visual consistente entre cadastro, listagem, ficha e edição, não substituir Blade por Vue sem necessidade.

- **Clientes:** hero editorial, métricas do paginator, painel de filtros, painel de resultados com tabela desktop e cards mobile, orientação no cadastro/edição e ficha com hero de relacionamento.
- **Modelos de Veículos:** distinguem o catálogo de modelos dos veículos de clientes. Filtros, indicadores, resultados e formulários reutilizam o DS.
- **Veículos dos Clientes:** placa e responsáveis ganham hierarquia própria; listagem agrega métricas existentes, filtros e tabela/cards. Cadastro/edição mantém Livewire e os passos originais.
- **Compatibilidade:** o CSS é opt-in em `.cadastro.feux-moderno.sos-ds-page.sos-ds-p03b`, importado pelo pacote CSS global já existente, sem reescrever os seletores G16/G18/G19. Usa `x-list-header` e `x-sos-ds.metric` do P03A.

## Contratos preservados

Rotas e métodos GET, POST, PUT, PATCH e DELETE, CSRF, nomes e IDs dos campos, `old()`, validação Laravel, máscaras, Livewire, permissões, exclusão condicional e links oficiais permanecem os mesmos. Métricas derivam exclusivamente dos paginators já fornecidos pelos controllers, sem queries de banco.

Não altera Compras (homologação separada), `app/`, `routes/`, `database/`, `resources/js/compras/`, `resources/views/compra/`, modelos, políticas, infraestrutura, nem produção.

## QA navegador pendente antes de PR

1. Cliente — filtros GET, paginação, fichas, exclusões permitida e bloqueada, cadastro de pessoa nova e existente, CPF/e-mail, validação e fidelidade.
2. Modelos — filtro por montadora, cadastro, edição, exclusão bloqueada por vínculo e cards mobile.
3. Frota — busca por cliente/placa, relação com múltiplos responsáveis, Livewire, cadastro/edição PATCH, dados placa/ano/cor, permissões e exclusões.
4. Visual — 320/375/768/1440px, zoom 200%, teclado, foco, contraste, estado vazio e mensagens Laravel.
5. Regressão — garantir que o CSS P03B não afeta Central de Notas, Compras, Fornecedores ou Portal do Cliente.

## Estado

Implementação em feature local; entrega depende de testes automatizados, build Vite e QA funcional. Não considera a modernização global encerrada. Sem push, PR, merge ou deploy automáticos.
