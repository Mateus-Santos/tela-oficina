# FEUX Vue P02F — correções seguras de avisos e navegação

## Âncora e escopo
- Base **P02E** local: `da93a746ddb66a2082bdd822dd3572a72171b02f`.
- Patch **somente frontend**, sem backend Laravel, migrations, rotas, banco, Docker, deploy ou mudanças de autorização.
- P02B, P02D e P02E preservam os painéis Vue 3 progressivos e o fallback Blade.

## Correções de comportamento comprovadas
1. **D04:** a view de detalhes tinha dois blocos idênticos de valor líquido e pendências. O segundo bloco foi removido sem mudar cálculos, condicionais ou os formulários.
2. **Avisos:** o cockpit P02B projetava avisos que continuavam no Blade. Removemos somente a projeção Vue; os avisos de sessão e D04 mantêm suas marcações nativas, classes de severidade e visibilidade na interface Blade.
3. **Navegação P02E:** botões de estoque e financeiro agora apontam às respectivas colunas Blade, em vez de apontarem ambos à âncora genérica. O foco é aplicado à região, nunca a um botão de lançamento, pagamento ou estorno; sem click, submit, fetch ou novas rotas.
4. **Contrato progressivo:** se faltarem as duas colunas de integração numa compra aprovada, o painel P02E não é montado, mantendo o Blade original.
5. **Contraste na Central de Notas (L03K/G07):** sete cores de texto que estavam como hexadecimal direto foram convertidas para variáveis CSS semânticas, preservando exatamente os valores da paleta. Os testes L03K e G07 agora validam conjuntamente os tokens e seu valor visual, sem mudar HTML, JavaScript, rotas ou regras do módulo.
6. **Regressão:** testes P02A–P02E históricos continuam comparando arquivos originais, normalizando somente a remoção do bloco D04 (e, para show-main P02E, a remoção da projeção de avisos). O restante permanece comparação exata com os commits-âncora.

## Limitações e critérios de liberação
- V3 da aplicacao: clone isolado recebe `origin/development` fixada no SHA local remoto para validar os contratos Notas; os testes Node, npm e Vite interrompem o patch ao primeiro erro. Whitelist com 17 arquivos, incluindo CSS e teste do contraste Notas.
- Os testes JS estáticos não equivalem a QA real no navegador.
- QA real pendente: 320/375/768/1440 px, teclado e foco, zoom 200%, estados de compra, D04 com e sem pendências, sessão, permissões, devoluções, anexos, formulário de conferência, aprovação e modais, estoque e financeiro.
- Reconciliacao FEUX/development e regressão PHP/MySQL isolado obrigatórias antes de PR ou produção.
- Sem deploy, push, PR, merge, rebase, reset, alteração da `development`/`master` neste patch.
