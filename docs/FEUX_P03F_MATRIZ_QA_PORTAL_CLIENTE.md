# Matriz QA FEUX P03F — Portal do Cliente

| Cenário | Evidência esperada | Estado |
|---|---|---|
| Dashboard cliente autorizado | Todos os atalhos permitidos, sem informação interna | Pendente |
| Cliente sem permissão de solicitações | Link de solicitações ausente; acesso indevido bloqueado pelo backend | Pendente |
| Usuário autenticado sem cliente no catálogo | Produtos renderizam sem navegação privada | Pendente |
| Produtos com filtro e sem resultado | GET `busca`, erros de validação, paginação e cards íntegros | Pendente |
| Veículos com filtro por placa | GET `placa`, proprietário, compartilhamento e ações existentes | Pendente |
| Endereços vazios/paginados | Página preserva links, sem exposição de dados de outro cliente | Pendente |
| Cadastro/edição de endereço | POST, PUT, CSRF, campos, `old()`, erro 422 e retorno Laravel | Pendente |
| Solicitações com/sem notas liberadas | Status, vínculos e detalhes apenas do cliente autorizado | Pendente |
| Responsividade | 320, 375, 390, 768 e 1440px; sem rolagem horizontal no conteúdo | Pendente |
| Teclado/foco | Acesso a todos os links; aria-current; foco visível | Pendente |
| Acessibilidade | Contraste WCAG AA, zoom 200%, preferências de movimento | Pendente |
| JavaScript indisponível | Blade e formulários nativos continuam operacionais | Pendente |
| Segurança | Acesso indevido a URL de outro cliente deve ser bloqueado | Pendente |
| Regra financeira | Nenhum efeito de pagamento/baixa/estoque | Pendente |
