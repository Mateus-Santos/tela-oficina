# FEUX G24 — Modernização visual de Produtos

## Escopo
Somente frontend das cinco views administrativas oficiais: listagem unificada de produtos, cadastro, edição, ficha operacional e ficha de referência externa.
- Listagem: atalhos para filtros e resultados, origem operacional/catalogo destacada, ações e cartões existentes preservados; não cria uma segunda lista.
- Cadastro e edição: acesso facilitado ao formulário existente, sem mudar o Livewire, upload, fields ou botão de confirmação.
- Ficha operacional: atalhos para resumo/imagens, catálogo, atributos e aplicações. Conteúdo e permissões preservados.
- Ficha externa: indicação clara de referência consultiva, preço e disponibilidade do fornecedor sujeitos a confirmação; habilitação continua uma ação explícita sob autorização existente.
- Não altera a listagem legada, a renderização dos códigos de barras, o seletor de similares, os estilos públicos nem o CSS carregado especificamente para a lista.

## Contratos, estoque e segurança
- Sem alterações de controller, request, action, model, route, migration, estoque, vínculos, catálogo, preço, permissão, banco, serviço e JavaScript.
- O estoque físico da oficina só existe em produto operacional. Estoque observado no fornecedor não vira saldo físico nem habilita catálogo automaticamente.
- Inputs, CSRF, formulários, métodos HTTP, links de edição/exclusão, imagens, modais e validações mantidos.
- Execução sem escrita no banco, Docker, servidor ou produção. Commit exclusivamente local.

## Homologação
Testes Node e build Vite em clone descartável. QA real ainda obrigatório em desktop/mobile: busca com filtros, origem do catálogo, imagens, similares, cadastro, edição, preços, estoque físico e estoque de fornecedor sem confusão, aplicações e permissões. Validar Laravel/MySQL de teste antes de qualquer PR/deploy.
Reconciliar FEUX G12–G24 com development em trabalho separado e analisar conflitos antes da integração.
