# FEUX G27 — Modernização de Usuários

## Escopo
Somente frontend das quatro telas administrativas: listagem, cadastro, edição e detalhes de usuários.
- Listagem: uma única tabela e um único componente Livewire de status por usuário. Em telas pequenas, os dados são apresentados como cartões pelo CSS; nenhum controle é duplicado.
- Cadastro: navegação por campos já existentes. O perfil inicial de cliente continua definido pelo backend, não pelo formulário.
- Edição: navegação e aviso de perfil somente leitura. Nenhum campo para alterar status, senha ou perfil é introduzido.
- Detalhes: atalhos para dados e endereços, conservando a tabela e os formulários originais de endereços.

## Contratos e segurança
- Nenhuma alteração em autorização, autenticação, permissões, Livewire, controller, request, models, rotas, migrations ou persistência.
- A proteção para excluir a própria conta é preservada. O componente de ativar/desativar usuários continua com as restrições do servidor.
- CSRF e PUT/DELETE preservados. Sem escrita no banco, Docker ou produção; somente commit local e sem push.
- CSS isolado por `[data-feux-us-g27]` em telas administrativas, não altera o portal do cliente nem o perfil pessoal.

- Teste visual legado corrigido para aceitar `feux-moderno` como token completo mesmo com classes adicionais posteriores; continua exigindo `container cadastro` e as 30 telas.

## QA real pendente
QA real de desktop e mobile com administrador, cliente e colaborador: listagem com pessoas de dados longos, ativação/desativação autorizada, bloqueio da própria conta, exclusão de terceiros, formulários e máscaras, perfil de acesso imutável, visualização de endereços e exclusão de endereço. Testes de segurança Laravel/MySQL somente em ambiente isolado antes de integrar.
Reconciliar G12–G27 com a development em processo separado, com revisão de conflitos e autorização explícita antes de PR.
