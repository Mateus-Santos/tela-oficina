# FEUX VUE-P00A — Contraste de rotulos e tipografia nos filtros claros

## Base, problema e escopo
Base local G29: `ef08a2968a0ad57488cbc9002b9ddb35b08ffa23`.
O legado `_filtros.scss` aplica `$color_4` (`#f9fd00`) com `!important` sobre labels de `.cadastro` em geral. O formulario de Contas a Pagar, com painel cinza claro, exibe rotulos amarelos de dificil leitura.

A correção aplica tipografia legivel apenas em `.cadastro .filtros-container` e cria tokens `--sos-ui-*` reutilizaveis pelo futuro design system Vue 3. Nenhum Blade, controlador, middleware, rota ou JS existente é modificado. A regra legada geral **nao e removida** porque sua retirada exige auditoria de todos os estilos dependentes. Nao altera superficies escuras, badges nem paleta global da marca.

## Qualidade
- Labels com texto `#243449`, peso 600, tamanho 16px e fundo transparente; sem amarelo sobre cinza.
- Texto auxiliar `#526170`, placeholders mais legiveis, campos 16px, foco visivel e controle minimo de 44px.
- Contraste estatico calculado AA >= 4,5:1 para combinacoes testadas sobre branco e cinza claro.
- O import P00A deve ser o ultimo no `_app.scss` para prevalecer sobre estilos antigos sem alterar sua ordem interna.

## Limites, QA e proxima fase
Este patch **nao migra modulos para Vue 3**, **nao faz limpeza de legado** nem aprova o contraste renderizado de todos os modulos. Os componentes Vue devem ser migrados por dominio, preservando paridade operacional, permissoes e backend Laravel; o mesmo design system atendera os novos componentes.

**QA real**: conferir filtros de Contas a Pagar e Contas a Receber e outros modulos, em desktop/mobile e temas ativos; comparar cores computadas, foco, labels, botoes e selects; executar auditoria de contraste renderizado em navegador. Captura atual pode ser da development, que nao sera alterada aqui; antes de PR, reconciliar o G12-G29 + P00A com a development e suas alteracoes locais, testar em ambiente de homologacao.

Sem escrita no banco, sem deploy, sem push, PR, merge, rebase, reset ou alteracao da development/master. Commit somente na FEUX apos clone de validacao, Node e build.
