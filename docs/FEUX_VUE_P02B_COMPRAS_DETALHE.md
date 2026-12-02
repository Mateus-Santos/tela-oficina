# P02B — Redesenho do detalhe de Compras com Vue 3

## Escopo

Novo cockpit Vue 3 para a tela `compra.show`: cabeçalho operacional, status e etapas, resumo da nota fiscal, ações contextualizadas e navegação por seções com IntersectionObserver. O CSS é escopado a `sos-cd` e ativo somente após montagem confirmada.

## Compatibilidade e limites

A view Blade de detalhes continua **inalterada**. Os formulários de conferência, aprovação, anexos, integração de estoque, conta a pagar, estorno, cancelamento e devoluções continuam com os mesmos atributos `action`, `method`, `@csrf`, `@method` e lógica Laravel. O novo hub é importado por `resources/js/compras/show.js` após os scripts de domínio existentes. Nenhuma nova API, consulta, escrita em backend, rota, migration, tabela ou deploy.

Os links e permissões do cockpit são extraídos somente do HTML já renderizado pelo Blade. A CTA de aprovar só existe se o botão do Blade e o modal oficial existem. O Vue não duplica formulários e não executa transações. Não infere quitação financeira nem estoque reconciliado a partir de um status de compra.

Se o DOM for diferente do esperado ou o mount falhar, o Blade original permanece inteiramente disponível. A navegação do Vue rola aos IDs legados, sem retirar formulários do DOM. O modo compacto altera somente espaçamento.

## QA real no navegador (pendente)

Testar em 320/375/768/1440px, zoom 200%, acessibilidade de teclado/foco e contraste, modal Aprovar e Gerar Conta, formulário de Conferência, anexos, ações conforme status (permissões) e links de devolução. Testar modo Vue habilitado e com JS desabilitado; confirmar ausência de operações duplicadas e regressão em estoque/financeiro. Rodar regressão Laravel/MySQL em ambiente isolado e reconciliacao FEUX/development antes de PR/release. **Sem deploy** e sem homologação implícita pelos testes Node/Vite.
