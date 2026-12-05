import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=p=>readFileSync(p,'utf8');
test('OS01: os dois PDFs usam somente itens cobraveis e total sem canceladas',()=>{
 for(const p of ['resources/views/pdf/nota.blade.php','resources/views/pdf/nota_interna.blade.php']){
  const s=read(p); assert.match(s,/\$itens = \$nota->itensParaCobranca\(\)/); assert.match(s,/\$totalFinal = \$nota->historicoOsCanceladas\(\)->isNotEmpty\(\)/);
 }
});
test('OS01: historico separado do payload da Central e da duplicacao',()=>{
 const s=read('app/Http/Controllers/NotasVueController.php');
 assert.match(s,/\$data\['os_canceladas'\] = \$nota->historicoOsCanceladas\(\)/);
 assert.match(s,/\$data\['itens'\] = \$nota->itensParaCobranca\(\)/);
 assert.match(s,/NotasItem::query\(\)->cobraveis\(\)/);
 assert.match(read('app/Http/Controllers/DuplicarRegistroController.php'),/foreach \(\$nota->itensParaCobranca\(\) as \$item\)/);
 assert.match(read('resources/js/notas/vue/NotasApp.vue'),/Histórico · \{\{ detalhes\.os_canceladas\.length \}\}/);
});
test('OS01: nao elimina historico nem altera status para reabrir',()=>{
 const s=read('app/Services/Nota/ReconciliarOsCanceladas.php');
 assert.doesNotMatch(s,/->delete\(|->forceDelete\(|'status'\s*=>/);
 assert.match(s,/lockForUpdate/); assert.match(s,/\$this->sincronizar->execute\(\$nota\)/);
 assert.match(read('app/Actions/Notas/AtualizarNota.php'),/array_merge\(\$idsEnviados, \$historicos->keys\(\)/);
});

test('OS01 V2: listagem legada recebe total cobravel do controller sem modificar Blade historico',()=>{
 const s=read('app/Http/Controllers/NotaController.php');
 const index=s.slice(s.indexOf('public function index('),s.indexOf('public function destroy('));
 assert.match(index,/->with\(\[[\s\S]*?'itens\.itemable'/);
 assert.match(index,/foreach \(\$notas as \$nota\) \{\s*\$nota->setAttribute\('total', \$nota->totaisParaCobranca\(\)\['total'\]\);\s*\}/);
 assert.doesNotMatch(index,/->(?:save|update|delete)\(/);
 const v=read('resources/views/notas_item/listar_notas_itens.blade.php');
 assert.match(v,/\(float\) \$nota->total/);
});
