# FEUX G19 — Veículos dos Clientes

## Escopo
Somente frontend: listagem administrativa e formulários de criar/editar veículos de clientes.
- Cards mobile com modelo, montadora, placa, ano, cor, responsáveis e ações oficiais.
- Tabela desktop preservada com os mesmos filtros, links e paginação.
- Navegação entre responsáveis, modelo e dados do veículo nos formulários.
- Ação de salvar no topo, mantendo o botão tradicional no rodapé.
- CSS dedicado por classe, sem regras globais e sem tocar no portal cliente.

## Contratos preservados
- Livewire `cliente.seletor-cliente` e `veiculo.seletor-veiculo`, inclusive múltiplos responsáveis.
- Preseleção por `cliente_id`, `old()` e edição dos vínculos reais.
- Campos `placa`, `ano`, `cor`; `@csrf`, `@method('PATCH')`, exclusão POST/DELETE e confirmação.
- Laravel continua a decidir autenticação, autorização, acesso ao veículo compartilhado e vínculo com cliente.
- Nenhuma migração, controller, route, request, model, action, banco, Docker ou infraestrutura.

## Validação e integração
Executar testes Node direcionados e build Vite em snapshot, antes de qualquer commit.
QA real pendente: desktop/mobile, admin/cliente, criação com pré-seleção de cliente, múltiplos responsáveis, edição, filtros, paginação e exclusão permitida/bloqueada.
Integrar os commits G12–G19 à `development` por procedimento de reconciliação independente. Não declarar pronto para deploy antes do QA real.
