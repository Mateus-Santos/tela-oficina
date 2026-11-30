# FEUX G16 — Veículos: modernização de interface

- Ponto de partida: G15 local `a7861f89bd90e2491183c9876daca9f77679e1ab`.
- Escopo: cadastro de modelos de veículos, edição e listagem. Veículos dos Clientes
  é outro módulo e permanece para a etapa própria.
- Lista responsiva: cartões no celular; tabela existente no desktop;
  filtros, paginação, CRUD e confirmação de exclusão preservados.
- Campos reutilizáveis `veiculo._form`: Montadora e Nome do veículo;
  `old()` e mensagens de validação individuais preservadas.
- Nenhuma rota, Controller, Request, Action, regra de negócio, policy,
  permissão, migration, Docker, banco ou arquivo de produção modificado.
- Procedimento G16: snapshot -> testes Node -> build Vite -> segunda guarda
  de concorrência -> 8 arquivos de whitelist -> commit local.
- Necessário QA autenticado desktop/mobile antes de integrar.

## Git e próxima prioridade

G11 foi integrado no PR #164. G12–G16 permanecem isolados em commits locais.
Antes de publicar novos PRs, reconciliar o histórico de merge com development
sem descartar ou forçar push dos commits anteriores.
Próximo módulo da ordem oficial: Montadora.
