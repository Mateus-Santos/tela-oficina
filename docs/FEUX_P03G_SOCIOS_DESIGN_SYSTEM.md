# FEUX P03G — Redesenho integral das telas de Financeiro dos Sócios

## Escopo auditado

Rota `financeiro/socios`, ficha do sócio, conta pessoal a pagar, contas pessoais a receber (lista e detalhe) e anexos das contas. São **cinco páginas e um partial de anexos**, todas modernizadas visualmente. Acesso exclusivamente sob o grupo de rotas administrativas existente; a aparência não cria autorização.

### Entrega de interface

- Cabeçalho compartilhado de páginas, com contexto, hierarquia, volta e navegação por seções.
- Indicadores financeiros originais, sem recalcular totais ou inventar saldos.
- Blocos de cadastro e edição visivelmente separados das listagens e do histórico.
- Tabelas de sócios, parcelas, recebimentos, pagamentos, retiradas e anexos transformadas via CSS em cartões legíveis em 320, 375, 390 e 768 pixels, sem duplicar operações.
- Formulários de registrar pagamento e recebimento adaptados ao mobile, sem largura mínima fixa.
- Botões acessíveis, foco visível, labels legíveis, contraste e redução de movimento.
- Novo CSS opt-in `resources/scss/_feux_design_system_p03g_socios.scss`. Nenhuma alteração global em Notas, Compras ou O.S.

### Segurança e limites

O patch **não modifica backend Laravel**, Actions, Controllers, rotas, banco, migrations, serviços financeiros, JavaScript de parcelas, layouts globais ou o menu. Permanecem idênticos: endpoints, métodos e CSRF de cadastro, edição de parcelas, pagamentos, recebimentos, estornos, retiradas, anexos, autorizações, campos e validadores existentes.

**Atenção à integração com o backend paralelo:** a base remota `development` em `b5723e4` não inclui as atualizações de Sócios em andamento no outro agente. Este P03G aplica-se exclusivamente à árvore P03F e não garante compatibilidade com backend ainda não integrado. Antes do PR ou deploy, é obrigatória uma comparação de telas, novos campos, novos estados, validações e recursos com a versão efetivamente homologada do backend. O instalador bloqueia commits com árvore local inesperada. Caso o backend mude as mesmas views, fazer reconciliação assistida, sem sobrescrever o trabalho.

### Status de QA

Teste de contrato estático JavaScript e aplicação Git em clone isolado. Build Vite obrigatório na JAI antes de criar commit. **QA no navegador e PHP/MySQL ainda pendentes**. O teste não executa operações financeiras reais.
