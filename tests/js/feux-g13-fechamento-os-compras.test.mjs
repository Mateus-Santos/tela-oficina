import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const src=p=>readFileSync(p,'utf8');
const l=src('resources/views/ordemservico/listar_os.blade.php');
const c=src('resources/views/ordemservico/cadastro_os.blade.php');
const e=src('resources/views/ordemservico/editar_os.blade.php');
const a=src('resources/views/ordemservico/anexos.blade.php');
const css=src('resources/scss/_feux_os_nucleo_g13.scss');
test('G13: OS lista/cadastro/edicao/anexos possuem estilo isolado',()=>{
 for(const s of [l,c,e,a])assert.match(s,/class="container cadastro feux-moderno feux-os-g13"/);
 assert.match(css,/\.cadastro\.feux-os-g13\s*\{/);
 assert.match(src('resources/scss/_app.scss'),/_feux_os_nucleo_g13\.scss/);
});
test('G13: OS mantem rotas, CSRF, validacoes, mutacoes no Laravel',()=>{
 for(const token of ["route('ordemservicos.update'",'@csrf',"@method('PUT')",'setor_servico_id','descricao','valor'])assert.ok(e.includes(token),token);
 for(const token of ['ordemservicos.store','data-feux-form'])assert.ok(c.includes(token),token);
 for(const token of ['ordemservicos.finalizar','ordemservicos.cancelar','ordemservicos.destroy','@csrf'])assert.ok(l.includes(token),token);
 for(const token of ["route('ordemservicos.anexos.store'",'anexo._gestao_operacional'])assert.ok(a.includes(token),token);
});
test('G13: OS e Notas integradas na navegacao sem criar nova API',()=>{
 assert.match(l,/route\('notas\.workspace'\)/);
 assert.match(l,/feux-os-g13__table-wrap/);
 assert.match(l,/Deslize a tabela/);
 assert.doesNotMatch(css,/^\s*(?:body|html|\.cadastro)\s*\{/m);
});
test('G13: G10 Compras esta apenas no snapshot local com contratos preservados',()=>{
 const app=src('resources/scss/_app.scss');
 assert.match(app,/_feux_compras_visual_g10\.scss/);
 for(const p of ['resources/views/compra/index.blade.php','resources/views/compra/show.blade.php','resources/views/compra/devolucoes/create.blade.php','resources/views/compra/devolucoes/documental.blade.php'])
  assert.match(src(p),/feux-compras-visual-g10/);
});
