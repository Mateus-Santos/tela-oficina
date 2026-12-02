# P02E — Decisão e integrações de Compras em Vue 3

- Escopo: painel Vue apenas na página de detalhes de compras em `conferindo` ou `aprovada`, com linha de etapas, indicadores originais e navegação para as operações já renderizadas/autorizadas pelo Laravel.
- Os formulários Blade de conferência, aprovação, estoque, conta a pagar, anexos e devoluções permanecem íntegros. O painel **não cria**, submete ou aciona formulários nem abre modais; os botões navegam para seções existentes.
- Valores exibidos provêm do Blade; os indicadores de estoque e financeiro são lidos das etiquetas renderizadas pelo servidor e não significam quitação, conciliação ou saldo confirmado.
- O painel não oferece aprovação quando o controle original não foi renderizado. Não habilita botão de baixa, estorno ou conta a pagar nem cria rotas/API.
- Se o contrato DOM divergir ou Vue falhar, a página original e os painéis P02B/P02D continuam funcionais.
- QA real obrigatório: compra conferindo com e sem aprovação disponível, aprovada sem estoque, estoque parcial/concluído, conta gerada/não gerada, divergências, devoluções, modais, sessão, permissões, desktop/mobile, contraste e teclado.
- Nenhuma escrita no backend, banco, master ou development. Homologação visual e reconciliação FEUX/development necessárias antes de PR/deploy.
