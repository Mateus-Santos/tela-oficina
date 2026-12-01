# ANEXOS S01–S05 — hardening backend (pré-integração)

## Princípios

- Fonte de verdade: Laravel; o frontend não determina autorização nem status de Nota.
- Sem substituição dos nomes aleatórios existentes; nomes originais só aparecem como metadado limitado e saneado.
- Sem reescrita de PDF, XML fiscal ou documentos assinados.
- Original SHA-256 calculado sobre bytes recebidos; final SHA-256 calculado sobre bytes armazenados.
- Anexos legados preservados. Campos de hash são *nullable* para evitar modificar arquivos históricos.

## S01 — exclusão e concorrência

As operações em Nota revalidam `status=Aberto` com bloqueio `lockForUpdate` dentro da transação, não só no controller.
A exclusão ou substituição registra `anexos_exclusoes_pendentes` atomicamente. **Nenhuma limpeza física é disparada dentro da requisição ou por `DB::afterCommit`**: o processamento ocorre exclusivamente por comando CLI separado, executado após o commit real, `php artisan anexos:limpar-pendentes --limite=100`. Assim, o processo de limpeza não enxerga registros ainda não confirmados no MySQL. O comando verifica se o caminho está sem referências ativas, confere o SHA-256 e registra falhas para nova tentativa. Se o processo CLI não executar, os arquivos pendentes permanecem no disco, de modo conservador.

**Atenção:** sem execução periódica do comando CLI, os arquivos sem referência continuarão ocupando espaço em disco. Esta entrega não configura cron/agendador na produção. Antes do rollout, homologar a rotina CLI em processo separado, logs, retenção e alertas para pendências acumuladas; liberar cron somente após observabilidade e autorização.

## S02 — hashes e auditoria

A migration **aditiva** acrescenta `anexos.sha256_original`, `sha256_armazenado`, `status_inspecao`, `sanitizado` e cria `anexos_seguranca_eventos` (sem caminho físico ou conteúdo) mais `anexos_exclusoes_pendentes`.
Novos uploads registram ambos hashes; os PDFs/XMLs não transformados terão hashes iguais; imagens reconstruídas poderão ter hashes diferentes. A auditoria de escrita registra usuário, ids e eventos, sem CPF/documento/caminho. Leitura não é logada por este pacote.

## S03 — inspeção e download

- O FormRequest já exige `mimes` permitido e máximo de 2 MiB, e o novo pipeline limita extensão real do nome.
- `ANEXOS_VALIDACAO_ESTRITA=true` adiciona checagem de cabeçalho e rodapé mínimo em PDF, XML bem formado sem DTD e limites estruturais, e magic/dimensões de imagens. Por padrão **FALSE** para não rejeitar imediatamente documentos legados não caracterizados e dublês PDF dos testes existentes.
- O novo hash SHA-256 é verificado em cada `show`, `preview` e `download`. Novos PDFs ainda `nao_inspecionado` sao entregues como download (sem inline); PDFs antigos preservam comportamento legado ate revisao especifica. Registros antigos sem hash não são bloqueados até o inventário S07.
- Validação de assinatura e leitura de estrutura **não prova** ausência de malware.

## S04 — quarentena e antimalware

Quarentena privada `storage/app/private/anexos_quarentena`, totalmente fora de URLs públicas. Arquivos não passam para `anexos/` até a verificação terminar. Ativar apenas após instalar e homologar ClamAV no ambiente que executará o PHP:

- `ANEXOS_ANTIMALWARE=obrigatorio`
- `ANEXOS_CLAMDSCAN_BINARIO=/usr/bin/clamdscan`

Quando `obrigatorio`, qualquer malware, erro, timeout, daemon indisponível ou binário ausente **rejeita o upload**. Não há bypass para produção. O valor default `desativado` preserva comportamento antes da instalação do mecanismo, e é marcado `status_inspecao=nao_inspecionado`; **não afirmar que antimalware já está ativo**.

O pacote não instala ClamAV, não altera a imagem Docker nem a VPS e não cria daemon extra. Requer projeto operacional específico para rollout.

## S05 — reconstrução segura de imagens

`ANEXOS_SANITIZAR_IMAGENS=true` por padrão para novos uploads. Decodifica e reencoda JPEG/PNG/WEBP em GD, limita dimensões (20 megapixels; lado máximo 8000), mantém transparência quando aplicável, trata orientação JPEG e descarta metadados não necessários. Pode alterar qualidade/representação visual; validar amostras antes de deploy. Se a extensão GD estiver indisponível, imagem é rejeitada em vez de passar sem sanitização.

## Ordem segura de homologação

1. Aplicar código no checkout `development` local **sem commit, push ou migrations**.
2. Rodar gate específico em container Laravel e banco temporário `testing_sos_anexos_g09_*`, sem tocar `sos_vue_previa_29de375`.
3. Testar documentos reais homologáveis (PDF assinado, NF-e XML e amostras de imagens) sem dados pessoais, com `ANEXOS_VALIDACAO_ESTRITA=true` em ambiente de homologação isolado.
4. Revisar diff, abrir PR de backend em ramo dedicado **apenas com aprovação explícita**; jamais usar `master` ou a VPS diretamente.
5. Antes de ativar S04: homologar assinatura de vírus de teste EICAR, scanner com timeout e scanner desligado (falha fechada), sem armazenar EICAR como anexo liberado.

## Limitações registradas

- Sem migração aplicada, o código novo depende das colunas/tabelas novas e não deve servir tráfego de escrita. O instalador não executa migrations.
- `mimes` do framework e verificação estrutural não substituem análise de conteúdo avançada (CDR). CDR de PDF será etapa separada.
- A limpeza pós-commit depende de execução explícita ou agendada do comando CLI, não de callbacks. Os testes `RefreshDatabase` simulam a limpeza por chamada explícita do comando somente sobre `Storage::fake('private')`; a homologação da rotina como processo CLI independente fica para o rollout.
- Concorrência exige teste de integração real de duas conexões MySQL para afirmar ausência de deadlocks/condições de corrida sob carga; os testes unitários não esgotam esse risco.
- Chaves criptográficas ou HMAC para resistência contra adulteração conjunta de banco e arquivo não fazem parte desta fase; SHA-256 simples detecta divergência de bytes contra o hash persistido.
