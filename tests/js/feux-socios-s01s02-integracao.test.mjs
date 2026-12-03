import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { centavos, dinheiro, totalCronograma, podeArquivar, valoresCronogramaValidos } from '../../resources/js/financeiro/vue/s01s02-preview.mjs';
const read = path => readFileSync(path, 'utf8');
const root = 'resources/views/financeiro/socios/';
const partial = read(root+'_s01s02_workspace.blade.php');
const conta = read(root+'conta.blade.php');
const receber = read(root+'receber-show.blade.php');
const vue = read('resources/js/financeiro/vue/SociosRenegociacao.vue');
const js = read('resources/js/financeiro/socios-renegociacao.js');
const entry = read('resources/js/financeiro/socios-parcelas.js');
const css = read('resources/css/financeiro/socios-s01s02.css');

test('S01/S02: views de pagar e receber integram o mesmo workspace Vue sem substituir lançamentos', () => {
 for(const source of [conta,receber]) {
  assert.match(source, /@include\('financeiro.socios._s01s02_workspace'/);
  assert.match(source, /@vite\('resources\/js\/financeiro\/socios-parcelas.js'\)/);
 }
 assert.match(conta, /socios-financeiro\.pagamentos\.store/);
 assert.match(receber, /socios-financeiro\.receber\.recebimentos\.store/);
 assert.match(conta, /socios-financeiro\.pagamentos\.estornar/);
 assert.match(receber, /socios-financeiro\.receber\.recebimentos\.estornar/);
 assert.match(conta, /@include\('financeiro.socios._anexos'\)/);
});
test('S01/S02: nomes das rotas e PATCH coincidem com backend S01/S02',()=>{
 const routes=read('routes/web.php');
 for(const name of ['socios-financeiro.contas.valor.update','socios-financeiro.receber.valor.update','socios-financeiro.contas.reprogramar','socios-financeiro.receber.reprogramar']) {
  assert.ok(routes.includes("'"+name+"'"),name);
  assert.ok(partial.includes("'"+name+"'"),name);
 }
 assert.match(partial, /@csrf @method\('PATCH'\)/);
 assert.match(vue, /name="_method" value="PATCH"/);
 assert.match(vue, /name="_token" :value="c.csrf"/);
 assert.doesNotMatch(vue+js, /\bfetch\s*\(|\baxios\.|\bXMLHttpRequest\b|v-html|localStorage|sessionStorage/);
});
test('S01/S02: campos de formulários coincidem com validação Laravel',()=>{
 for(const field of ['novo_valor_total','motivo','parcelas[','novas_parcelas[','data_vencimento','remover']) assert.ok(vue.includes(field),field);
 assert.match(vue, /minlength="10" maxlength="500"/);
 assert.match(vue, /minlength="5" maxlength="500"/);
 assert.match(partial, /old\('parcelas'/);
 assert.match(partial, /old\('novas_parcelas'/);
 assert.match(partial, /\$errors->toArray\(\)/);
 assert.match(vue, /:action="c.rotas.valor"/);
 assert.match(vue, /:action="c.rotas.parcelas"/);
});
test('S01/S02: fallback fica disponível em erro de montagem e Vue esconde apenas após mount',()=>{
 assert.match(js,/createApp\(SociosRenegociacao, \{ config \}\)\.mount\(mount\)/);
 assert.match(js,/if \(fallback\) fallback.hidden = true/);
 assert.match(js,/catch \(erro\)/);
 assert.match(partial, /data-socios-s12-fallback/);
 assert.match(partial, /data-socios-s12-root/);
});
test('Prévia: valida centavos sem arredondamento silencioso',()=>{
 assert.equal(centavos('100.00'),10000);
 assert.equal(centavos('0.01'),1);
 assert.equal(centavos('1.2'),120);
 assert.ok(Number.isNaN(centavos('1,20')));
 assert.ok(Number.isNaN(centavos('1.234')));
 assert.ok(Number.isNaN(centavos('-1')));
 assert.equal(dinheiro(10000).includes('100'),true);
});
test('Reprogramação: soma de ativas, novas e arquivadas',()=>{
 const p=[{valor:'50.00',remover:false,liquidado:'20.00',tem_historico:true,data_vencimento:'2026-12-20'},
 {valor:'50.00',remover:true,liquidado:'0.00',tem_historico:false,data_vencimento:'2026-12-21'}];
 const n=[{valor:'50.00',data_vencimento:'2027-01-20'}];
 assert.equal(totalCronograma(p,n),10000);
 assert.ok(valoresCronogramaValidos(p,n,'2026-12-01',10000));
 assert.equal(valoresCronogramaValidos(p,n,'2026-12-01',10001),false);
});
test('Histórico financeiro, mesmo estornado, impede arquivamento visual',()=>{
 assert.equal(podeArquivar({liquidado:'0.00',tem_historico:true}),false);
 assert.equal(podeArquivar({liquidado:'0.00',tem_historico:false}),true);
 assert.equal(podeArquivar({liquidado:'1.00',tem_historico:false}),false);
});
test('Design: módulo isolado e responsivo de 320 a 768 px',()=>{
 for(const token of ['max-width: 950px','max-width: 575px','max-width: 360px','focus-visible','prefers-reduced-motion']) assert.ok(css.includes(token),token);
 assert.match(css,/^\.sos-socios\b/m);
 assert.doesNotMatch(css,/^(?:body|html|\.container|\.card|\.btn)\s*\{/m);
 assert.match(read('vite.config.js'),/'resources\/js\/financeiro\/socios-parcelas.js'/);
 assert.match(entry, /^import '\.\/socios-renegociacao\.js';\n/);
});
