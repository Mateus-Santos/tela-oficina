# FEUX P03A — Auditoria do redesenho global e primeira adoção

## Diagnóstico baseado no bundle testado P02F

- O projeto possui aproximadamente **214 views Blade**, **57 SCSS**, **19 CSS**, **69 JavaScript** e **16 componentes Vue** em `resources` (contagem do checkout do bundle `7f6a630`).
- O P00A criou poucos tokens compartilhados (`--sos-ui-*`), voltados principalmente a filtros claros. Os lotes G17–G29 modernizaram páginas isoladas, com cores, dimensões, headings, filtros e cards variados, não uma linguagem global coerente.
- A Central de Notas tem experiência Vue bastante mais avançada que grande parte dos módulos. Compras P02A–P02F introduziu cinco workspaces Vue, mas deliberadamente preservou formulários e regras Blade originais. **Vue não prova redesenho completo.**
- Fornecedores G20 já tinha tabela desktop e cards mobile, mas ainda dependia de cabeçalho genérico, caixa de filtro com estilo legado e resumo textual. Faltavam hierarquia visual reaproveitável, tokens e agrupamento consistente.
- Há telas extensas (por exemplo `compra/show.blade.php`, `produto/showproduto.blade.php`, `estoque/index.blade.php`) ainda dependentes de padrões legados e estilos sobrepostos.
- `x-list-header` já é usado por dezenas de views, por isso foi ampliado com propriedades opcionais sem alterar a renderização antiga das outras telas.

## P03A — entregas concretas

1. **Design system compartilhado** com tokens `--sos-ds-*`: cores, superfícies, bordas, raios, sombra, tipografia herdada do P00A e foco visível. CSS seletor raiz para tokens, e efeitos visuais escopados em `.cadastro.feux-moderno.sos-ds-page`.
2. **Cabeçalho reutilizável**: `x-list-header` suporta `eyebrow` e `description` de modo opcional; compatibilidade anterior preservada em outras páginas.
3. **Indicador reutilizável**: `x-sos-ds.metric` exibe rótulo, valor, ícone, dica e tom restrito. Os valores vêm dos dados já disponibilizados na view; sem nova query.
4. **Fornecedores — listagem**: hero, três métricas de paginação/filtros, painel de busca GET e painel de resultados com tabela desktop e cards mobile existentes.
5. **Fornecedores — cadastro/edição**: cabeçalhos coerentes, bloco de dados e ações preservadas, mesmos inputs, CSRF, POST/PUT e validadores Laravel.
6. **Fornecedores — ficha**: cabeçalho, painel de dados, indicadores consistentes de produtos e compras, ações e regras de exclusão preservadas.
7. **Testes de contratos**: isolamento CSS, componentes compartilhados, contratos de rotas/formulários, exclusão e estrutura do redesenho.

## O que NÃO está pronto ainda

- QA real no navegador (320/375/768/1440px, teclado, zoom 200%, contraste computado, estados vazios, filtros, cadastro/edição, exclusão bloqueada, fallback JS e permissões).
- Adoção do padrão nos demais módulos. P03A é o **primeiro lote real** de um design system global e não uma declaração de 100% de modernização.
- Revisão visual de Compras: outro agente está homologando e nenhuma view ou CSS de Compras é alterado neste lote.
- Refinamento do menu global e remoção do legado somente após auditorias de acessibilidade/uso; não fazer limpeza cega.

## Próximos lotes sugeridos

- **P03B**: Clientes e Veículos dos Clientes — listagem, ficha, formulário e navegação.
- **P03C**: Produtos, Estoque e Movimentações — dados densos, estados e responsividade.
- **P03D**: Financeiro e pagamentos — hierarquia e mensagens, preservando rigorosamente operações.
- **P03E**: Ordem de Serviço, atendimento e consistência Notas ↔ O.S.
- **P03F**: Cadastros restantes, Portal do Cliente, permissões e polimento global.

## Controles

Não altera controllers, rotas, migrations, policies, `resources/views/compra`, `resources/js/compras`, Docker ou infraestrutura. Sem push, merge ou deploy. Usar clone isolado para testar e só depois commit local com autorização explícita. A árvore `development` não deve ser modificada.
