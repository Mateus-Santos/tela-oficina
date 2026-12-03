# FEUX P04 — Compras e Devoluções: correções pós-homologação

Base local obrigatória: P03C `5d8627f300b00b82abde753500c958c0777159e5`.
Responsabilidade: apenas apresentação e usabilidade, sem alterações em `app`, `routes`, `database`, notas, estoque, finanças ou políticas de autorização.

## P01 — Ações recuperadas no cockpit Vue

O painel principal mostra a ação contextual prioritária: iniciar conferência (pendente), aprovar com o modal original quando permitido (conferindo), navegar à conferência ou a estoque/financeiro conforme o estado. `Mais ações` utiliza `details` nativo, acessível por teclado e responsivo, com Editar, Duplicar, Cancelar e Estornar e Cancelar somente se os links ou formulários originais existirem.

**Post de iniciar/cancelar/estornar:** o Vue usa o atributo HTML `form` apontando para o mesmo elemento `<form method="POST">` do Blade. O módulo P04 confere presença de botão de envio habilitado, token CSRF, `method=POST`, `onsubmit` de confirmação e URL da mesma origem antes de expor o atalho. Não cria um formulário, não chama `.click()`, `fetch`, `.submit()` ou `requestSubmit()` e não recria regra de negócios. A barra G14 original permanece no DOM como fallback, mas é ocultada pelo CSS do cockpit quando Vue está ativo.

## P02 — Topo enxuto

Identificação da compra, NF, fornecedor, status e valor total passam ao primeiro nível; os demais indicadores, datas e orientação passam a `details` expansível, preservando sua origem no DOM Laravel. Acesso às operações e seções sem os parágrafos redundantes.

## P03 — Mobile sem perder conferência

Com Vue montado e JS válido, a tabela Laravel existente vira cards responsivos até 768 px. Inicialmente apresenta produto, quantidade da NF, total e situação do estoque; um botão **Detalhes e conferência** expande as demais células **da mesma linha de tabela**, inclusive inputs recebida, avariada, aceita e justificativa. Nada é copiado ou removido do formulário. Em erro de validação HTML nativa, a linha é aberta antes do foco. Com JS ausente ou Vue falhando, permanece a tabela responsiva anterior. Validação real de 320, 375, 390 e 768 px ainda pendente.

## P04 — Devoluções por último

O include completo `compra.devolucoes.resumo` move-se do topo para o final do container principal, após o card de operações, sem trocar o conteúdo, alterar âncora, histórico, permissões nem vínculos. O teste de snapshot P02A–P02E normaliza **somente** essa relocação; os demais contratos históricos continuam protegidos.

## P05 — Chave NF-e de devolução

Os dois formulários (operacional e documental) utilizam o mesmo helper que filtra caracteres não numéricos, limita a 44 dígitos e informa quantidade incompleta. Campo continua opcional e com o `pattern` nativo existente de exatamente 44 dígitos quando preenchido. Sem submissão automática, sem validação de duplicidade no JS, sem apagar mensagens Laravel.

## Evidência automatizada

- Node completo: **472/472 testes aprovados** no clone de construção (465 anteriores + 7 de P04).
- Aplicação Git: `git apply --check` no clone independente.
- `npm ci` + build Vite: **gate obrigatório do instalador na JAI**, não comprovado no ambiente de elaboração por indisponibilidade de dependências npm offline.
- PHP/MySQL e QA navegador: **pendentes nesta etapa**; nenhum backend ou migration alterado.

## QA funcional obrigatório (não executado)

- Compra pendente: editar, duplicar, iniciar conferência pela ação Vue e pela ação Blade fallback; confirmar e cancelar caixa de confirmação; token e rota originais.
- Conferindo: com/sem itens conferidos, Aprovar disponível ou indisponível, salvar conferência, inputs obrigatórios, divergência e justificativa, modal e teclado.
- Aprovada: estoque pendente/parcial/concluído, conta vinculada ou ausente, estorno com e sem entrada, cancelar, operações e permissões.
- Cancelada: ações destrutivas ausentes, links de histórico, acessibilidade e fallback JS.
- Mobile 320/375/390/768px: cards sem scroll horizontal como único modo; expansão, valores da NF, status e todos os controles originais acessíveis; `invalid` abre linha.
- Devoluções: seção no final, histórico e links preservados; entrada de chave vazia, incompleta, colada com pontuação, 44 dígitos, mais de 44; erros Laravel e ambos os fluxos; nenhuma alteração de estoque/financeiro pela UI.
- Zoom 200%, teclado/Tab/Enter/Escape, `prefers-reduced-motion`, 1440px desktop, sessão expirando, login sem permissão, JS indisponível.

## Integração com agentes backend / desenvolvimento

Backend permanece dono de cancelamento, estorno, aprovação, estoque, financeiro, devoluções, chave fiscal definitiva e unicidade. O frontend apenas utiliza controles autorizados já renderizados pelo Laravel. Se backend alterar o DOM, ids de âncoras ou a forma de autorização, revalidar a extração antes de integrar. O P04 é um commit **local** sobre a feature P03C, nunca é enviado diretamente à `development` ou `master` pelo instalador. Outro agente deve concluir QA e a decisão de PR posteriormente.
