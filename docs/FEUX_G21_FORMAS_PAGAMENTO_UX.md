# FEUX G21 — Modernização de Formas de Pagamento

## Escopo
Somente frontend das quatro views administrativas de Formas de Pagamento:
- Listagem com resumo paginado, tabela desktop e cartões mobile para os mesmos registros.
- Criação e edição com atalhos para nome/status e botão de salvar no topo, ligado ao formulário POST nativo.
- Ficha existente com atalhos para dados e datas, sem operações novas.
- Correção de marcadores Markdown literais na listagem.
- SCSS exclusivo `.cadastro.feux-fp-g21` sem regras globais.

## Contratos e riscos preservados
- As rotas existentes de `formas-pagamento` e os métodos POST/PUT/DELETE, CSRF e confirmação de exclusão continuam intactos.
- `nome` e `ativo`, validação de nome único, `old()`, seleção ativo/inativo e paginação permanecem iguais.
- O status ativo/inativo é utilizado por operações financeiras. A UI não altera status automaticamente.
- Exclusão de forma usada por contas ou recebimentos pode ser restringida pelo banco; a confirmação visual NÃO garante exclusão segura. Não há alteração em controller ou banco.
- A view Show existe no repositório, mas o controlador atual não implementa `show()`; o G21 não anuncia novo acesso à ficha, nem cria rota/API para ela.
- Nenhuma escrita em controllers, requests, actions, models, policies, rotas, migrations, Docker, MySQL, master ou VPS.

## Integração e QA
Testes JS e build Vite rodam em clone isolado antes da aplicação controlada em FEUX local.
QA real pendente: mobile/desktop, Cadastrar, Editar, Ativo/Inativo, duplicidade de nome, exclusão vinculada/desvinculada e regressão do financeiro. Reconciliar com development e homologar antes de PR/deploy.
