import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { validarFormularioNota, PRODUTO, ORDEM } from '../../resources/js/notas/vue/validarFormularioNota.mjs';
import { interpretarOpcoesNota } from '../../resources/js/notas/vue/interpretarOpcoesNota.mjs';
const fonte = readFileSync('resources/js/notas/vue/components/NotaForm.vue','utf8');
const css = readFileSync('resources/css/notas/vue.css','utf8');
function formulario(itens = []) {return {cliente_id: 3,veiculo_cliente_id:7,km:1000,km_proxima_troca_oleo:6000,itens};}
const produto = (id=8) => ({itemable_type:PRODUTO,itemable_id:id,descricao:'Filtro de ar',quantidade:2,valor_unitario:33.45,desconto:5,garantia_dias:90});
const resposta = (status,data,opts={}) => ({status,ok:status>=200&&status<300,url:opts.url||'',redirected:!!opts.redirected,headers:{get:()=>opts.contentType??'application/json; charset=UTF-8'},json:async()=>data});

test('G09: formulario correto continua aceito, inclusive sem cliente e sem veiculo',()=>{
  assert.equal(validarFormularioNota(formulario([produto()])), '');
  assert.equal(validarFormularioNota({cliente_id:null,veiculo_cliente_id:null,km:null,km_proxima_troca_oleo:null,itens:[produto()]}),'');
});
test('G09: valores NaN, vazio, centavos fracionados e desconto acima do subtotal bloqueados',()=>{
  for(const v of ['',null,'abc',Infinity,33.456,-1]) {
    assert.notEqual(validarFormularioNota(formulario([{...produto(),valor_unitario:v}])), '');
  }
  assert.match(validarFormularioNota(formulario([{...produto(),desconto:1000}])),/Desconto/);
  assert.equal(validarFormularioNota(formulario([{...produto(),valor_unitario:0,desconto:0}])),'');
});
test('G09: quantidade, garantia e quilometragens exigem inteiros nao negativos',()=>{
  for(const v of [0,1.2,null,'']) assert.notEqual(validarFormularioNota(formulario([{...produto(),quantidade:v}])), '');
  for(const v of [-1,1.5,'abc']) assert.notEqual(validarFormularioNota(formulario([{...produto(),garantia_dias:v}])), '');
  for(const v of [-1,1.5,'abc']) assert.notEqual(validarFormularioNota({...formulario([produto()]),km:v}), '');
});
test('G09: veiculo sem cliente e duplicacao de item bloqueados',()=>{
  assert.match(validarFormularioNota({...formulario([produto()]),cliente_id:null}),/cliente/);
  assert.match(validarFormularioNota(formulario([produto(),produto()])),/mais de uma vez/);
});
test('G09: O.S. rascunho deve informar setor; O.S. existente continua valida',()=>{
  const nova={itemable_type:ORDEM,itemable_id:-1,descricao:'Servico',quantidade:1,valor_unitario:150,desconto:0,garantia_dias:null};
  assert.match(validarFormularioNota(formulario([nova])),/setor/);
  assert.equal(validarFormularioNota(formulario([{...nova,os_nova_setor_servico_id:2}])), '');
  assert.equal(validarFormularioNota(formulario([{...nova,itemable_id:20}])), '');
});
test('G09: consulta de clientes aceita contrato JSON oficial',async()=>{
  assert.deepEqual(await interpretarOpcoesNota(resposta(200,{data:[{id:1,nome:'Ana'}]}),'clientes'),[{id:1,nome:'Ana'}]);
  await assert.rejects(interpretarOpcoesNota(resposta(200,{ok:true}),'clientes'),/Formato invalido/);
});
test('G09: sessao expirada e acesso negado nao mostram resultado antigo',async()=>{
  for(const status of [401,419]) await assert.rejects(interpretarOpcoesNota(resposta(status,{}),'clientes'),/Sessao expirada/);
  await assert.rejects(interpretarOpcoesNota(resposta(403,{}),'clientes'),/Sem permissao/);
  await assert.rejects(interpretarOpcoesNota(resposta(200,{}, {redirected:true,url:'https://app.example/login'}),'clientes'),/Sessao expirada/);
});
test('G09: HTML e erros HTTP nao sao interpretados como cadastros validos',async()=>{
  await assert.rejects(interpretarOpcoesNota(resposta(200,{}, {contentType:'text/html'}),'veiculos'),/Resposta de consulta invalida/);
  await assert.rejects(interpretarOpcoesNota(resposta(500,{}),'veiculos'),/HTTP 500/);
});
test('G09: UI oferece atualizacao manual, protege O.S. ao trocar cliente, preserva fallback',()=>{
  assert.match(fonte,/validarFormularioNota\(form\.value\)/);
  assert.match(fonte,/interpretarOpcoesNota\(r, tipo\)/);
  assert.match(fonte,/if \(tipoItem\.value === 'os'\) invalidarBuscaItens/);
  assert.match(fonte,/Atualizar clientes/);
  assert.match(fonte,/Atualizar resultados/);
  assert.match(fonte,/role="status"/);
  assert.match(fonte,/target="_blank" rel="noopener noreferrer"/);
  assert.match(css,/FEUX_G09_NOTAS_OPERACAO/);
});
