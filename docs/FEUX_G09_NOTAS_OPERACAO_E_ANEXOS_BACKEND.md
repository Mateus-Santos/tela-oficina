# FEUX G09 — Operacao robusta das Notas Vue

## Modificacoes efetivas (somente frontend)

- Pre-validacao de interface de quantidade, dinheiro em centavos, desconto, garantia, km e vinculos, antes do payload oficial.
- Revalidacao de sessao/permicao/contrato JSON na busca de clientes, veiculos e O.S.
- Resultados de O.S. anteriores invalidados ao trocar cliente ou veiculo, sem deletar os itens ja selecionados.
- Botoes para atualizar clientes e resultados de produtos/O.S. depois de cadastrar em outra aba, sem descartar a Nota em rascunho.
- Feedback acessivel de busca e inclusao de itens.
- Testes Node e build Vite isolados antes de criar PR em rascunho.

## Limites

A validacao do frontend eh auxiliar: todas as Requests, Actions, transacoes e permissoes do Laravel continuam autoritativas.
Os cadastros rapidos continuam nas rotas oficiais em outra aba. Nenhum endpoint de escrita foi criado aqui.

## Handoff para o agente Laravel: paridade dos anexos

A Central Vue so apresenta upload por formulario oficial e link para o Show legado, pois o detalhe JSON de Nota
nao apresenta `anexos` nem os links/controles autorizados de visualizacao, edicao e remocao.

Contrato a ser desenhado e homologado pelo agente Laravel (PROPOSTA; nao implementado neste patch):

1. Consultar uma Nota e devolver uma lista de vinculos de anexos com id, tipo, observacoes, nome original,
   tipo MIME, tamanho, URLs internas temporariamente autorizadas para visualizar/baixar, e permissao de alteracao.
2. Manter autenticacao admin e `check.blocked`, autorizacao de leitura e escrita por Nota, e protecao contra IDOR.
3. Reutilizar `AnexoController` e seus validadores para incluir, editar, substituir e excluir; sem acesso publico a `storage/`.
4. Respeitar status: Nota encerrada nao pode alterar anexos, e nunca apagar historico sem regras oficiais.
5. Tratar CSRF, 401/403/419/422, validacao de arquivos (tipo/tamanho), erros e duplicacao de envio.
6. Documentar contrato estavel e testes Laravel de autorizacao, falha de upload, rollback e arquivo privado.
7. Somente apos contrato aprovado, FEUX substitui a dependencia do Show legado com lista e gestao Vue.

## Condicoes para aposentar o legado

Nao remover `/notasitem/create`, Show legado, atalhos de cadastros, paginas de conta a receber,
ou fallback de anexos ate que o fluxo autenticado e os testes de autorizacao/estoque/financeiro sejam homologados.
Apos este PR ainda NAO existe paridade integral. Nenhuma mudanca em `master`, Docker, MySQL ou deploy.
