# FEUX P03E — Design System de Usuários e Formas de Pagamento

## Objetivo
Implementar a linguagem visual compartilhada dos lotes P03A–P03D em oito telas administrativas, com hierarquia visual clara, ações primárias, cartões responsivos, navegação acessível e formulários coerentes. Não se trata de migrar Blade para Vue.

## Escopo
- **Formas de Pagamento:** listagem, cadastro, edição e ficha (esta última sem inventar rota `show`, ausente no controller atual).
- **Usuários:** listagem, cadastro, edição e detalhes/endereço.
- Design opt-in `sos-ds-p03e` e SCSS com escopo combinado `.cadastro.feux-moderno.sos-ds-page.sos-ds-p03e`.
- As oito telas reutilizam os tokens, hero `.list-header`, cards e superfícies do P03A.
- No cadastro de usuários, o perfil inicial segue no backend; edição não oferece senha, status ou perfil.
- A listagem de usuários mantém **um único toggle Livewire por registro**, em uma única tabela, com cartão mobile via CSS.
- Nenhuma alteração em métodos, rotas, `@csrf`, `@method`, `name` de campos, validação, confirmações, condições de permissão, endereços, banco, controllers, requests ou Livewire.

## Dependências e conflito de trabalho
Base local obrigatória: `0d5309883243fbcec9f084fb2a530bfe0f1d525a`, árvore `d8ca4541b735f3b9b9ca56b7a4c5badbc8294162`. Checkout exclusivamente `feature/modernizacao-frontend`. A `development` remota esperada neste lote é `b5723e4fb5e596450f52f5c12b3289e93979e0c3`. Sem novos worktrees ou Compose. Os arquivos de Compras, Devoluções, Central de Notas, O.S./Nota e Financeiro P03D não são modificados.

## QA funcional pendente
Testar com usuários sintéticos em ambiente isolado: usuários administrador/colaborador/cliente, listagem pequena e grande, status via Livewire, bloqueio da própria conta, exclusão permitida e bloqueada, acesso sem permissão, endereço, formulários e máscaras; formas ativas/inativas, duplicidade de nome, alteração de status, vínculo financeiro bloqueando exclusão, confirmação de exclusão e estado vazio. Verificar 320/375/390/768/1440px, teclado, foco, zoom 200%, contraste e erros do servidor.

JS e build Vite não substituem homologação no navegador. Não autorizar merge/deploy sem QA e gates PHP/MySQL específicos.
