# FEUX VUE-P01B — Meu Perfil com Vue 3

Base local P01A: `551780dec0e35dc97f323b7251abcebae1b85ffc`.

## Contrato preservado
- Vue 3 monta formulario proprio com sete campos, validacao nativa, mascaras CPF/RG/telefone e escalas tipograficas acessiveis.
- Envio convencional POST com `_method=PUT` e `_token`, ao endpoint Laravel `perfil.update` existente. Sem API nova.
- Acoes e autorizacao oficiais continuam no controller/request; status, senhas e permissões nao sao editaveis.
- Blade original integral como fallback: fica visivel quando Vue falha e so e ocultado depois de `app.mount()` funcionar.
- Atalhos do G29 preservados, com IDs transferidos as secoes Vue depois da montagem.

## Escopo e limites
Somente uma view de perfil, Vite, dois fontes JS/Vue, CSS por pagina, ajuste do teste historico G29, teste P01B e esta documentacao. **Sem deploy**, sem escrita no banco, sem modificacao de controllers, rotas ou migrations.

## QA real antes de integrar
Conferir no navegador autenticado: edicao de nome, email, CPF, RG e telefones; valores antigos e erro de validacao (`old()`), CSRF, manter sessao; perfil bloqueado; acessibilidade, fontes e contraste; mobile 320–400px; falha/desabilitacao de JS deve exibir o Blade. Testes Laravel/MySQL de integracao e reconciliacao com `development` continuam pendentes. Implementacao nao implica homologacao visual nem funcional de producao.
