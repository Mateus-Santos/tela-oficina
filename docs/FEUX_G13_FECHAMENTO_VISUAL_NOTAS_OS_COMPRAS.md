# G13 — Fechamento VISUAL Notas/O.S. e inicio de Compras (somente local)

## Nucleo FEUX entregue

- G11: Show Vue de Notas, com miniatura, marca, codigos, estoque, acoes no topo e rolagem.
- G12: criacao/edicao de Notas com botao Salvar no topo e miniatura reutilizavel.
- G13: listagem, criacao, edicao e anexos O.S. com estilo consistente; atalho da lista O.S. para a Central de Notas.
- G10: padronizacao visual de quatro superficies de Compras e Devolucoes reaproveitada no mesmo snapshot.

## Nao declarar desativacao total do legado

O frontend para os fluxos principais esta pronto para QA visual. NAO existe homologacao autenticada completa nem substituicao integral do legado de anexos. O agente Laravel responde por API de anexos, autorizacao, contratos, estoque, financeiro, integracao e eventual remocao de telas antigas.

A pagina de O.S. continua com seus endpoints oficiais e anexos via Blade, preservados. E intencional: apresentar UI moderna nao substitui validação transacional nem permissao.

## Testes obrigatorios antes de integrar

- Navegador autenticado: Show e Editar Nota longa, O.S. em rascunho, cliente/veiculo, imagens e codigos, botoes fixos, modal mobile.
- OS: lista/filtros, cadastro, edicao permitida/bloqueada, anulacao, finalizacao e anexos; confirmar permissoes e vinculo com Nota.
- Compras: lista, show, devolucao operacional x documental, previa, confirmacoes, mobile e foco.
- CI, build e aceite do agente Laravel para o controller do G11.

## Politica de integracao

PR #164 G11 permanece INALTERADO, branch remota FEUX nao recebe push. G12 + G13/G10 ficam apenas na branch FEUX local em commits separados do merge de `development`. Antes de integrar, reconciliar historico apos merge #164; nao usar reset --hard, push --force nem rebase automatico.

O G10 original permanece preservado, mas NAO deve ser executado apos G13: a sua implementacao visual ja foi reaproveitada em commit local deste lote.
