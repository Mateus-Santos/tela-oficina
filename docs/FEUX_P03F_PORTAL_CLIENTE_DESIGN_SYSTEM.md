# FEUX P03F — Portal do Cliente e Design System

## Objetivo

Redesenhar a experiência do portal, não converter Blade em Vue por conversão. Sete telas: Minha área; catálogo de produtos disponíveis; lista de veículos; lista de endereços; formulário de endereço; solicitações vinculadas; detalhes de solicitação.

## Implementação

- **Navegação única** em `x-portal-cliente-nav`, com marcação `aria-current="page"`, links com área de toque de 44px, rolagem horizontal para 320/375px e foco visível.
- **Autorização**: não renderizar navegação interna para usuários sem perfil de cliente; link de Solicitações só aparece quando `LiberacaoPortalCliente::permitido` autoriza, conforme o painel anterior.
- **Cabeçalhos** com hierarquia editorial e contexto claro, sem números novos ou operações administrativas.
- **Painel Minha área** com grade de atalhos e contexto de disponibilidade dos serviços; links existentes preservados.
- **Listagens** com cabeçalho de resultados e contagem exclusivamente por `->total()` dos paginators fornecidos, respeitando filtros e isolamento feitos pelo backend.
- **Formulário Endereços** com orientações, legibilidade dos campos, erros Laravel, POST e `PUT` nativos preservados.
- **Cards e filtros** com o mesmo token visual P03A–P03E, sem duplicação de consultas ou ações; CSS opt-in somente em `main.sos-ds-portal`.

## Escopo e limites

O P03F **não modifica controllers, rotas, policies, migrations, JS de negócio, backend, MySQL, Estoque ou financeiro**. Preserva os parâmetros GET existentes, paginação e método Laravel. Não altera Central de Notas nem telas de O.S. e Notas no portal porque outros agentes trabalham nos seus contratos. Não representa homologação visual em navegador.

## QA exigido

Navegador real 320, 375, 390, 768 e 1440 px; zoom 200%; teclado, leitor de tela, foco, scroll, estados vazios, filtro de placa/busca, paginação, mensagens do Laravel, cadastro e edição de endereço; cliente sem permissão de Solicitações; usuário autenticado sem cliente no catálogo; tentativa de acesso indevido a dados de terceiros. A autorização de leitura e escrita permanece no backend; nunca deduzir autorização de um link escondido.

## Regras de integração

Base obrigatória P03E `f96431bf57fb6ed7638495765c6d4451e5acbf64`. Aplicação em clone temporário; regressão JavaScript completa e build Vite na JAI antes de commit local. Não executar push, merge ou deploy nesta etapa. O P03F não encerra a padronização global: faltam telas de detalhes de Veículos/Notas/OS e QA transversal, que exigem coordenação com os outros agentes.
