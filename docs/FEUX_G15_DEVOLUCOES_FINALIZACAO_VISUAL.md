# FEUX G15 — Devoluções: finalização visual e navegação por etapas

- Base exclusiva: commit local G14 (`af8828609de38a3c97cbd12d84a3dcaadbd456d1`).
- As duas modalidades de devolução ganham navegação por documento, itens e confirmação.
- Validação nativa e backend, fluxos de estoque e conciliação financeira NÃO foram alterados.
- Uma única submissão por formulário; UUID, CSRF e rotas oficiais preservados.
- CSS exclusivo das telas de Compras, responsivo e acessível.
- Testes Node e build Vite executados em snapshot antes de escrever no worktree FEUX.
- Nenhum push, PR, merge, rebase, deploy, migration ou escrita em banco.

## Conclusão de frente FEUX

Com G10, G13, G14 e G15, as superfícies visuais de Compras e Devoluções
previstas neste lote estão implementadas. A confirmação final exige QA real
no navegador, permissão por perfil e testes operacionais do Laravel.
Remoção de legado e mudanças em regras ficam sob responsabilidade do backend.
A próxima frente prioritária é Veículos; não reabrir Compras por ajustes
puramente cosméticos sem evidência de problema concreto.

## Histórico Git

G12/G13/G14/G15 permanecem commits locais e precisam ser reconciliados
com o merge de G11 na development antes de um PR novo. Não resetar nem
forçar push do branch remoto de PR #164.
