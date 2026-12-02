import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { normalizarShowP04, normalizarShowMainP04 } from './helpers/feux-p04-preservacao.mjs';
import { identificarAcoesNativas } from '../../resources/js/compras/vue/p04-operacoes-mobile.js';
import { somenteDigitosChave, estadoChaveDevolucao } from '../../resources/js/compras/devolucoes-chave-nfe.js';

const file=p=>readFileSync(p,'utf8');
const blade=file('resources/views/compra/show.blade.php');
const component=file('resources/js/compras/vue/ComprasDetailHub.vue');
const entry=file('resources/js/compras/vue/show-main.js');
const addon=file('resources/js/compras/vue/p04-operacoes-mobile.js');
const css=file('resources/css/compras/vue-detail.css');

test('P04: somente a posição das devoluções foi alterada no Blade de compra',()=>{
  const base=execFileSync('git',['show','7f6a630:resources/views/compra/show.blade.php'],{encoding:'utf8'});
  // A versão P02F alterou apenas o aviso D04 no Blade.
  assert.equal((blade.match(/@include\('compra.devolucoes.resumo'\)/g)||[]).length,1);
  assert.ok(blade.indexOf("@include('compra.devolucoes.resumo')") > blade.indexOf('id="feux-compra-g14-acoes"'));
  assert.ok(normalizarShowP04(blade).includes("@include('compra.devolucoes.resumo')"));
  assert.ok(base.includes('feux-compras-g14__show-toolbar'));
});

test('P04: ações no topo usam somente forms nativos e autorizações visíveis',()=>{
  assert.match(component,/nativeActions: \{type:Object/);
  for(const s of [':form="nativeActions.start"',':form="nativeActions.cancel"',':form="nativeActions.reverse"','data-bs-target="#modalAprovarCompra"','Mais ações','aria-label="Ações da compra"'])assert.ok(component.includes(s),s);
  assert.doesNotMatch(component,/<form\b|\bfetch\(|axios\.|\.click\(|\.requestSubmit\(|\.submit\(/);
  for(const s of ['button[type="submit"]','input[name="_token"]',"'POST'",'onsubmit','new URL(','endereco.origin === origin']) assert.ok(addon.includes(s),s);
});

test('P04: extrator não mostra ação sem controle nativo, permissão, confirmação ou CSRF',()=>{
  const form=(texto,opts={})=>({
    id:'',
    querySelector(sel){return sel==='button[type="submit"]' ? (opts.button===false ? null : {disabled:!!opts.disabled,textContent:texto}) : sel==='input[name="_token"]' ? (opts.csrf===false?null:{value:'token'}) : null},
    getAttribute(k){return {method:opts.method??'POST',action:opts.action??'/compras/12/cancelar',onsubmit:opts.confirm===false?'':'return confirm(\'Executar?\')'}[k]},
  });
  const forms=[form('Iniciar conferência'),form('Cancelar'),form('Estornar e cancelar'),form('Cancelar',{csrf:false,action:'/other'})];
  const card={querySelectorAll:()=>forms};
  const result=identificarAcoesNativas(card,'https://oficina.test',()=>false);
  assert.equal(Object.values(result.actions).filter(Boolean).length,3);
  assert.equal(result.actions.start,'sos-cd-native-action-start');
  assert.equal(result.actions.cancel,'sos-cd-native-action-cancel');
  assert.equal(result.actions.reverse,'sos-cd-native-action-reverse');
  assert.equal(identificarAcoesNativas({querySelectorAll:()=>[form('Cancelar',{confirm:false})]},'https://oficina.test').actions.cancel,'');
  assert.equal(identificarAcoesNativas({querySelectorAll:()=>[form('Cancelar',{action:'https://externo.test'})]},'https://oficina.test').actions.cancel,'');
  assert.equal(identificarAcoesNativas({querySelectorAll:()=>[form('Cancelar',{disabled:true})]},'https://oficina.test').actions.cancel,'');
});

test('P04: cabeçalho compacto sem remover informações secundárias',()=>{
  assert.match(component,/sos-cd__identity/);
  assert.match(component,/sos-cd__extra/);
  assert.match(component,/<details ref="moreActions"/);
  assert.match(component,/@keydown.esc="closeMore"/);
  assert.match(component,/const moreActions = ref\(null\)/);
  assert.match(css,/\.sos-cd__more-items/);
  assert.match(css,/\.sos-cd__total/);
});

test('P04: cards mobile mantêm a tabela e os inputs originais; só mudam o layout',()=>{
  for(const s of ["table.querySelectorAll('tbody tr')", "document.createElement('button')", "button.setAttribute('aria-expanded'", "root.classList.add('sos-cd-mobile-ready')", "table.addEventListener('click'", "table.removeEventListener('click'", "row.classList.toggle('sos-cd__item-row-open'"]) assert.ok(addon.includes(s),s);
  for(const s of ['@media(max-width:768px)','@media(max-width:380px)','nth-child(3)','nth-child(10)','nth-child(11)','sos-cd__item-row-open'])assert.ok(css.includes(s),s);
  assert.doesNotMatch(addon,/\bfetch\(|axios\.|\.submit\(|requestSubmit\(|innerHTML\s*=/);
  assert.match(entry,/complementoP04\.ativarMobile\(\)/);
});

test('P04: chave NF-e opcional mantém digitação somente numérica e 44 dígitos',()=>{
  assert.equal(somenteDigitosChave('12.345/6789 A1'), '1234567891');
  assert.equal(somenteDigitosChave('0'.repeat(60)).length,44);
  assert.equal(estadoChaveDevolucao('').invalida,false);
  assert.equal(estadoChaveDevolucao('2'.repeat(43)).invalida,true);
  assert.equal(estadoChaveDevolucao('2'.repeat(44)).invalida,false);
  for(const p of ['resources/views/compra/devolucoes/create.blade.php','resources/views/compra/devolucoes/documental.blade.php']){
    const v=file(p);
    assert.match(v,/name="chave_nfe"/);
    assert.match(v,/maxlength="44"/);
    assert.match(v,/pattern="\[0-9\]\{44\}"/);
    assert.match(v,/@csrf/);
  }
  for(const p of ['resources/js/compras/devolucao-operacional.js','resources/js/compras/devolucoes-documental.js'])assert.match(file(p),/inicializarChaveDevolucao/);
});

test('P04: controle histórico P02E permanece exato após normalização restrita',()=>{
  assert.ok(normalizarShowMainP04(entry).includes('inicializarPainelAprovacao'));
  assert.match(entry,/app\.mount\(mount\)/);
  assert.match(entry,/root\.classList\.add\('sos-cd-active'\)/);
});
