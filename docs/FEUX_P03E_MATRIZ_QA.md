# Matriz P03E — QA real no navegador (PENDENTE)

| ID | Cenário | Aceite |
|---|---|---|
| E01 | Formas: listagem vazia e paginada | Contagem correta, paginação sem regressão, botões visíveis |
| E02 | Formas: status ativo/inativo | Rótulo real, sem edição implícita de status |
| E03 | Formas: cadastrar/editar válido | POST/PUT/CSRF e feedback Laravel preservados |
| E04 | Formas: nome duplicado | Erro Laravel exibido, dados `old()` retidos |
| E05 | Formas: exclusão desvinculada/vinculada | Confirmação; backend bloqueia quando aplicável |
| E06 | Usuários: acesso por papel | Não revelar ações não autorizadas |
| E07 | Usuários: listagem desktop e mobile | Apenas um toggle Livewire por pessoa; nenhuma ação duplicada |
| E08 | Usuários: ativar/desativar | Mesmo comportamento de autorização do servidor |
| E09 | Usuários: autoproteção contra exclusão | Proibida exclusão da própria conta |
| E10 | Usuários: cadastro e edição | Máscaras, validação, CSRF, PUT, sem escalada de perfil |
| E11 | Usuários: ficha e endereços | Visualização, edição, exclusão e confirmações originais |
| E12 | Responsividade e acessibilidade | 320, 375, 390, 768, 1440px; teclado, foco, contraste, zoom 200% |
| E13 | Fallback e erros | JS ausente, erro 422, mensagens flash e expiração de sessão |

Todos os cenários estão PENDENTES de execução real; testes estáticos não os aprovam.
