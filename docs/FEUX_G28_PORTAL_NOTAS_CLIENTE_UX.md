# FEUX G28 — Listagem de Notas do Portal do Cliente

## Escopo
Base local FEUX: G27, commit `f96237d1ef03ba9dc6725bb87f5a7756c8f10f2d`.
Somente `resources/views/portal-cliente/notas/index.blade.php`, rota `cliente.notas.index`. Não altera a Central de Notas administrativa, o Kanban ou a ficha de detalhes.
- Navegação acessível para filtro por veículo e resultados, resumo de quantidade usando o total da paginação existente.
- Layout e cards responsivos sem duplicar registros, ações, rotas nem formulário.
- Situação, data, veículo autorizado e valor total exibidos como no legado, sem novas informações financeiras internas.

## Contratos de segurança
- **Sem escrita no banco**: não altera controller, serviço de consulta, requests, rotas, middleware ou modelos.
- Respeita o isolamento por `cliente_id`, veículo associado e bloqueios do Marketing estabelecidos no backend.
- Mantém GET com parâmetro `veiculo`, paginação de 12, redirecionamento para detalhes autorizados, estados vazios e retorno de erros de validação.
- CSS isolado em `main.feux-pn-g28[data-feux-pn-g28]`, sem interferir em outras páginas ou no Kanban.

## Validação e homologação
O teste G27 foi corrigido para validar o acréscimo da rota e o escopo contra os commits históricos G26–G27, em vez de comparar com o HEAD atual. As regras de status, perfil e exclusão permanecem verificadas.
Node regressão e build Vite em clone local descartável antes de commit local. QA real obrigatório em desktop e mobile com login cliente: lista vazia, múltiplas notas, veículo compartilhado, status Aberto/Finalizado/Cancelado, paginação, vínculos com Marketing não liberados e bloqueio de acesso a notas de terceiros. Executar testes Laravel com MySQL isolado em etapa específica antes de integrar. Reconciliar G12–G28 com development antes de PR, mediante autorização.
