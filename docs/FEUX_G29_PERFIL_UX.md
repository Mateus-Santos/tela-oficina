# FEUX G29 — Meu Perfil

## Base e escopo
Base FEUX local: G28, commit `1bcd036ef907b9d9b357218e6b3101bbbf05cab8`.
Somente a pagina de edicao do proprio perfil autenticado em `resources/views/user/perfil.blade.php`, seu SCSS escopado e testes. As telas administrativas de usuarios, a listagem de Notas do portal e o backend permanecem intactos.

## Melhorias
- Navegacao visual para Identificacao, Documentos e contato, Acesso e Salvar, sem novos endpoints.
- Campos originais e validacoes preservados (`nome`, `email`, `cpf`, `rg`, telefones, nascimento), com `old()`.
- O perfil de acesso continua somente leitura; nenhum controle de status, permissões ou senhas e adicionado.
- A unica acao permanece o PUT original em `perfil.update`, com CSRF, e `cadUser.js` original.
- Responsividade, foco por teclado e alvos de toque maiores sem CSS global.

## Seguranca e homologacao
**Sem escrita no banco** pelo patch, e sem deploy. Nao modifica controllers, requests, middleware, rotas, models, banco, Docker, ou permissoes.
Testes Node de regressao e build Vite em clone local descartavel; commit exclusivamente local apos sucesso. **QA real** obrigatorio com usuario cliente/colaborador/admin autorizado: perfil proprio, valores existentes e erros, atualizacao de nome e contatos, manutencao de perfil/status, campo bloqueado, navegacao mobile, sessao expirada e ausencia de acesso a dados de terceiros. Testes PHP/Laravel/MySQL isolados e reconciliacao G12–G29 com a development sao exigidos antes de PR.
