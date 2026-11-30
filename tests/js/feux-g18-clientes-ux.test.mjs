import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const read = p => readFileSync(p, 'utf8');
const prior = p => execFileSync('git', ['show', `HEAD:${p}`], { encoding: 'utf8' });
const files = {
  lista: 'resources/views/cliente/listarcliente.blade.php',
  novo: 'resources/views/cliente/cadastrocliente.blade.php',
  edita: 'resources/views/cliente/editarcliente.blade.php',
  ficha: 'resources/views/cliente/showcliente.blade.php',
};
const routes = s => [...new Set([...s.matchAll(/route\(\s*'([^']+)'/g)].map(x => x[1]))].sort();
const fields = s => [...s.matchAll(/\bname="([^"]+)"/g)].map(x => x[1]).sort();
const count = (s, token) => s.split(token).length - 1;

test('G18 preserva campos, CSRF, metodos e pontos de integracao', () => {
  for (const name of ['novo', 'edita']) {
    const p=files[name], b=prior(p), a=read(p);
    assert.deepEqual(fields(a), fields(b), `${name}: campos alterados`);
    for (const marker of ['<form', '@csrf', "@method('PUT')", 'data-feux-form="true"', '@vite('])
      assert.equal(count(a,marker), count(b,marker), `${name}: ${marker}`);
    assert.deepEqual(routes(a),routes(b),`${name}: rotas alteradas`);
  }
});
test('G18 listagem conserva filtros, rotas e desktop/mobile', () => {
  const a=read(files.lista),b=prior(files.lista);
  assert.deepEqual(routes(a),routes(b));
  assert.deepEqual(fields(a),fields(b));
  assert.match(a, /feux-listagem-clientes__mobile d-lg-none/);
  assert.match(a, /table-responsive d-none d-lg-block/);
  assert.match(a, /@method\('DELETE'\)/);
  assert.match(a, /\$clientes->total\(\)/);
});
test('G18 cadastro mostra acoes superiores e navegacao sem pular confirmacao', () => {
  const a=read(files.novo);
  for (const anchor of ['feux-cliente-pessoa','feux-cliente-dados','feux-cliente-fidelidade','feux-cliente-confirmacao']) assert.ok(a.includes(anchor));
  assert.match(a,/type="submit" class="btn btn-primary"/);
  assert.match(a,/name="pessoa_id"/);
  assert.match(a,/name="criar_usuario"/);
  assert.match(a,/id="confirmacao" required/);
});
test('G18 edicao preserva autorizacao do formulario e confirmacao nativa', () => {
  const a=read(files.edita);
  assert.match(a, /@method\('PUT'\)/);
  assert.match(a, /id="feux-cliente-confirmacao"/);
  assert.match(a, /id="confirmation"/);
  assert.match(a, /Salvar alterações/);
});
test('G18 ficha preserva os vinculos e rotas de consulta', () => {
  const a=read(files.ficha),b=prior(files.ficha);
  assert.deepEqual(routes(a),routes(b));
  assert.match(a,/loadMissing\('veiculosClientes\.veiculo\.montadora'\)/);
  assert.match(a,/id="veiculos-vinculados"/);
  assert.match(a,/id="feux-cliente-resumo"/);
  assert.match(a,/href="#feux-cliente-dados"/);
});
test('G18 estilos scss exclusivamente em Clientes e entrada Vite existente', () => {
  const css=read('resources/scss/_feux_clientes_g18.scss');
  const app=read('resources/scss/_app.scss');
  assert.match(css,/\.feux-clientes-g18/);
  assert.doesNotMatch(css,/^\s*(?:body|table|html)\s*\{/m);
  assert.match(app, /_feux_clientes_g18\.scss/);
  assert.match(read(files.novo), /resources\/js\/cadUser\.js/);
  assert.match(read(files.edita), /resources\/js\/cadUser\.js/);
});
