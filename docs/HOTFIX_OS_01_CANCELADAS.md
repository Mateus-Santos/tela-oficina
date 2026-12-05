# HOTFIX-OS-01 V2 — O.S. cancelada sem cobrança

V2: corrige exclusivamente as duas falhas JS do V1 na listagem legada (FEUX mobile e P00A/P03D). O Blade original permanece byte a byte intacto, verificado por SHA256. O controller projeta o total cobrável somente em memória. Nenhum teste histórico foi alterado. Novo teste de regressão da projeção. 28 caminhos, em vez de 29. O V1 parou no clone, antes do push; executar o V2 a partir da development limpa na base original.

Base: development `19cc2c56b2770020265aa09a32fee5ecf1c9e2cc` (mesma árvore da master publicada `6d39c13fee2fe011a5749dfffe010ead7fc825f1`).

- O.S. cancelada mantém registro, valor original, vínculo obrigatório L02C e histórico; somente itens ativos entram na cobrança.
- Cancelamento de O.S. de Nota aberta e recálculo/conta a receber na mesma transação. Não reabre O.S. nem exclui vínculos. Se a conta exige saldo positivo, recebeu mais que o novo total ou tem parcela com histórico que seria apagado, a operação bloqueia e informa necessidade de regularização.
- Notas antigas: visualização da Central, detalhe legado, portal do cliente, PDF cliente e interno, busca para gerar conta e duplicação excluem canceladas. Edição e finalização podem regularizar a Nota aberta. Não há mutação em GET/PDF; não há migration, correção em lote, nem reescrita automática de Notas encerradas.
- Indicadores da Central descontam as O.S. canceladas; demais consultas financeiras que dependem do total gravado são regularizadas quando a Nota aberta é corrigida. O histórico de contas efetivamente recebidas não é reescrito.
- Comando somente leitura, após publicação: `php artisan notas:reconciliar-os-canceladas`. Para uma Nota aberta específica, depois de backup e revisão: `php artisan notas:reconciliar-os-canceladas --nota=120 --aplicar`. Usar no container Laravel da produção, nunca em banco diferente por engano. A própria ação impede divergências adicionais e faz rollback financeiro se necessário.
- A Nota exclusivamente com serviços cancelados não pode ser finalizada como venda vazia. Crie novo serviço na mesma Nota ou cancele a Nota.
- Testes MySQL incluídos na classe de integração existente. O gate local usa clone isolado, lint PHP, suíte JS, Vite; a CI oficial executa MySQL e auditoria antes de merge. Não se conecta ao banco local/produção, não reinicia containers, não muda prévias ou branch do agente frontend.
- Limites: não foi possível executar Laravel/MySQL neste ambiente sem o checkout e dependências completos; esse gate ocorre na CI. Registros encerrados com divergências e contas incompatíveis exigem análise financeira individual. Não autoriza merge/deploy automático.

## Execução

1. `python3 TESTES_OFFLINE.py` verifica o pacote (se PHP local disponível, executa sete cenários simulados de reconciliação).
2. `bash run.sh --deploy` gera o patch ancorado, cria commit somente em clone isolado, executa lint quando disponível, testes JS e Vite. A confirmação `AUTORIZO_HOTFIX_OS01` permite fast-forward da development local e push. Abre PR sem alterar a master até CI.
3. CI aprovada: `AUTORIZO_MERGE_OS01` autoriza merge; validação de imagens e scan Trivy do SHA final; `PUBLICAR` solicita deploy. A aprovação do environment `production` permanece no GitHub.
4. Se preferir parar no PR: `bash run.sh --publish`. Se a release parar depois do push, é possível retomar `bash release.sh PR SHA_DO_HOTFIX 6d39c13fee2fe011a5749dfffe010ead7fc825f1`; não executar novamente o instalador nem duplicar dispatch.
5. Após deploy, reabra a Nota #120 e atualize a página. Se estiver aberta e possuir itens válidos, salvar ou finalizar reconcilia o legado dentro da transação. A Central, os PDFs e a busca financeira mostram o valor cobrável. Se existir conta divergente, novos recebimentos são bloqueados até regularização. A auditoria de legado é somente leitura por padrão.

O arquivo de retorno fica na raiz de ~/Downloads. Não inclui .env, credenciais ou banco. `release.sh` registra IDs e links no RELEASE.log. Nenhuma escrita de dados de produção é executada pelo instalador.
