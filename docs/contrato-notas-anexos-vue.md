# Contrato técnico — anexos de Notas para Central Vue (Laravel)

**Versão:** backend V2 preparada sobre `development` G09, commit `ec936f645a69f31e2045e12661a67a0c917d3242`. Sem atualização de `master` ou deploy.

Escopo: adaptador JSON para regras existentes de `AnexoController`, `CriarAnexo`, `AtualizarAnexo`, `ExcluirAnexo`, `StoreAnexoRequest` e `UpdateAnexoRequest`.

## Proteção e disponibilidade

- Grupo `web`, `auth`, `check.blocked`, `admin` e `FeuxNotasVueHabilitada` já aplicado no grupo de rotas da Central Vue.
- Somente administrador ativo. Sessão e CSRF obrigatórios nas mutações.
- Consultas permitidas inclusive para Nota encerrada. Escrita apenas quando `status === "Aberto"`.
- O frontend recebe somente metadados e URLs de rotas protegidas; `arquivo` (caminho no disco) não é exposto.
- Rotas legadas `notas.anexos.store`, `anexos.update`, `anexos.destroy`, `anexos.show`, `anexos.preview` e `anexos.download` não são alteradas.
- A Central Vue e as operações JSON ficam indisponíveis (404) quando a feature flag `feux_notas.central_vue3` estiver desativada; o legado segue acessível.

## Endpoints novos

| Método | URL | Nome Laravel | Descrição |
| --- | --- | --- | --- |
| GET | `/notas/painel/api/{nota}/anexos` | `notas.vue.anexos.index` | Lista e metadados |
| POST | `/notas/painel/api/{nota}/anexos` | `notas.vue.anexos.store` | Enviar anexo |
| PATCH | `/notas/painel/api/{nota}/anexos/{vinculo}` | `notas.vue.anexos.update` | Alterar campos ou substituir arquivo |
| DELETE | `/notas/painel/api/{nota}/anexos/{vinculo}` | `notas.vue.anexos.destroy` | Excluir vínculo |

Não confundir `vinculo` com `anexo_id`. Update e delete exigem o ID de `anexos_vinculos`, e o vínculo deve pertencer à Nota da URL. Vínculo de outro recurso ou Nota retorna 404 (sem modificar dados).

### Exemplo de GET

```json
{
  "data": [
    {
      "id": 56,
      "anexo_id": 93,
      "tipo": "nf",
      "observacoes": "NF de serviço",
      "nome_original": "documento.pdf",
      "mime_type": "application/pdf",
      "tamanho": 120450,
      "criado_em": "2026-11-28T11:00:00-03:00",
      "urls": {
        "show": "https://HOST/anexos/93",
        "preview": "https://HOST/anexos/93/preview",
        "download": "https://HOST/anexos/93/download"
      }
    }
  ],
  "pode_gerenciar": true
}
```

Valores são ilustrativos. Não construir URLs por concatenação no frontend: consumir as URLs retornadas. As URLs de preview/download reaproveitam endpoints administrativos existentes e mantêm arquivos no disco `private`.

### POST

`multipart/form-data` com `arquivo` (obrigatório), `tipo` (obrigatório), `observacoes` (opcional). Resposta **201**: `{ "message": "Anexo salvo com sucesso.", "data": { ... } }`.

### PATCH

`tipo` obrigatório, `observacoes` opcional, `arquivo` opcional. Enviar via `FormData` com `_method=PATCH` se necessário para upload multipart no navegador/PHP. Resposta **200**: `{ "message": "Anexo atualizado com sucesso.", "data": { ... } }`.

### DELETE

Resposta **200**: `{ "message": "Anexo excluído com sucesso.", "id": 56 }`.

### Campos e validação

Reutiliza FormRequests existentes: tipos `nf`, `nf_xml`, `foto`, `comprovante`, `boleto`, `contrato`, `orcamento`, `conta_luz`, `conta_agua`, `conta_telefone`, `recibo`, `outro`. Arquivo de até **2048 KiB**, MIME/formatos PDF, JPG, JPEG, PNG, WEBP ou XML. `observacoes`: até 1000 caracteres. O navegador pode validar preventivamente, mas o Laravel é a fonte de verdade.

### Erros

- **401**: visitante sem sessão autenticada (requisição com `Accept: application/json`).
- **403**: usuário autenticado não administrador ou conta sem autorização.
- **404**: recurso inexistente, vínculo de outra Nota, ou Central Vue desabilitada.
- **409**: Nota existe, mas não está `Aberto` para escrever.
- **419**: token CSRF ausente ou inválido (middleware web).
- **422**: dados ou upload inválidos; Laravel envia `message` e `errors`.
- **5xx**: erros inesperados de infraestrutura/armazenamento; não interpretar como operação concluída.

Não exibir stack traces e caminhos internos na UI. Não repetir automaticamente POST/PATCH/DELETE após erro de rede sem verificar estado.

## Instruções para FEUX

Aguardar homologação do backend no banco de testes isolado e CI antes de consumir como funcionalidade concluída. Consumir o GET para listagem, manter `pode_gerenciar` como indicador de edição, usar `FormData` e token CSRF nas alterações, atualizar lista após sucesso, lidar explicitamente com 401/403/404/409/419/422, usar URLs devolvidas pelo backend e preservar fallback legado.

## Limites identificados na auditoria

**Não considerar este contrato publicado antes da aprovação de testes de integração em banco isolado, revisão e PR.**

A proteção de acesso é administrativa, não há links públicos temporários assinados. As URLs retornadas são rotas internas existentes, que exigem autenticação.


O adaptador reutiliza sem modificação as Actions e as proteções já existentes. A Action `ExcluirAnexo` apaga o arquivo físico dentro da transação de banco; falhas tardias de banco podem, teoricamente, deixar referência para um arquivo já apagado. `AtualizarAnexo` pode deixar arquivo órfão se falhar a exclusão do arquivo antigo. A verificação de `status` não usa lock intertransacional compartilhado com as rotinas de finalização legadas. Estes pontos **exigem hardening e testes próprios antes de alegar atomicidade completa entre MySQL e storage**. O patch não altera retroativamente o comportamento legado sem homologação independente.

## Validação e publicação

Validar `php -l` dos PHPs modificados e `php artisan route:list --name=notas.vue.anexos`; rodar os testes `tests/Feature/Notas/NotaAnexosVueTest.php` junto com `tests/Feature/Anexos/AnexoTest.php`, `tests/Feature/Notas/FeuxNotasHabilitacaoTest.php` e testes relevantes do CI.

**Antes de rodar testes com `RefreshDatabase`:** conferir a conexão de teste efetiva e confirmar schema MySQL `testing` isolado, jamais `sos_vue_previa_29de375` nem produção. O instalador não inicia testes destrutivos, commits, push nem deploy.
