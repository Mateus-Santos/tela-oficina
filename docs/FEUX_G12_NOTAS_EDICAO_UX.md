# FEUX G12 — Edicao e criacao de Notas / UX isolada

## Escopo

- Salvar e Fechar no topo (sticky) do formulario longo; mesmo `@submit.prevent` e emit existentes.
- Resumo de itens e valor estimado visivel durante a rolagem.
- Miniatura reutilizavel entre Show e Edicao (fallback quando sem imagem/erro de carregamento).
- Metadados informativos das pecas em edicao, tanto itens existentes do G11 como itens adicionados pela busca.
- Estilos apenas em `.sos-vue-notas-shell`, responsivos e com testes de regressao.

## Segregacao

Aplicacao SOMENTE LOCAL na branch `feature/modernizacao-frontend` em cima de G11.
Sem push, sem alterar PR #164, sem merge, sem escrita na development ou master,
sem Actions/Requests/Controller Laravel, banco, migrations ou Docker.

## Gate para futura integracao

Revisar a homologacao visual do G11 e a alteracao de leitura no controller com Laravel.
Apos merge G11, tratar o commit G12 local como novo lote, reconciliar com development
sem forcar push, executar testes/QA e criar PR separado quando autorizado.
Nao descartar o commit local nem usar `git reset --hard` ou `git push --force`.
