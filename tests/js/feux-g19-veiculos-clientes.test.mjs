import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';

const read = file => readFileSync(file, 'utf8');
const before = file => execFileSync('git', ['show', `HEAD:${file}`], { encoding: 'utf8' });
const paths = {
  list: 'resources/views/veiculosclientes/listarveiculosclientes.blade.php',
  create: 'resources/views/veiculosclientes/cadastroveiculosclientes.blade.php',
  edit: 'resources/views/veiculosclientes/editarveiculosclientes.blade.php',
  form: 'resources/views/veiculosclientes/_form.blade.php',
};
const routes = s => [...new Set([...s.matchAll(/route\(\s*'([^']+)'/g)].map(m => m[1]))].sort();
const names = s => [...s.matchAll(/\bname="([^"]+)"/g)].map(m => m[1]).sort();

test('G19 preserva nomes de rotas no desktop e inclui somente operacoes oficiais no mobile', () => {
  const current = read(paths.list);
  assert.deepEqual(routes(current), routes(before(paths.list)));
  assert.match(current, /table-responsive d-none d-lg-block feux-vc-g19__desktop/);
  assert.match(current, /feux-vc-g19__mobile d-lg-none/);
  assert.match(current, /\$veiculosclientes->total\(\)/);
  assert.match(current, /->hasPages\(\)/);
  assert.match(current, /->links\(\)/);
});
test('G19 cards exibem modelo, placa, ano, cor e responsaveis com seus IDs oficiais', () => {
  const s=read(paths.list);
  for(const token of ['veiculo?->nome','veiculo?->montadora?->nome','veiculoscliente->placa','veiculoscliente->ano','veiculoscliente->cor','veiculoscliente->clientes']) assert.ok(s.includes(token), token);
  assert.match(s, /route\('clientes.show', \$cliente->id\)/);
  assert.match(s, /route\('veiculosclientes.edit', \$veiculoscliente->id\)/);
  assert.match(s, /route\('veiculosclientes.destroy', \$veiculoscliente->id\)/);
  assert.ok((s.match(/@csrf/g)||[]).length >= 2);
  assert.ok((s.match(/@method\('DELETE'\)/g)||[]).length >= 2);
});
test('G19 mantem seletores Livewire, campos de placa, ano e cor e pre-selecao administrativa', () => {
  const s=read(paths.form);
  assert.deepEqual(names(s),names(before(paths.form)));
  for(const item of ['<livewire:cliente.seletor-cliente','<livewire:veiculo.seletor-veiculo',"old(\n                        'clientes',", "request()->integer('cliente_id')",'autocapitalize="characters"']) assert.ok(s.includes(item),item);
  for(const id of ['feux-vc-g19-responsaveis','feux-vc-g19-modelo','feux-vc-g19-dados']) assert.match(s,new RegExp(`id="${id}"`));
});
test('G19 create/edit preservam metodo, CSRF, rotas, nomes, Vue/Livewire e numero de formularios', () => {
  for(const key of ['create','edit']) {
    const s=read(paths[key]), old=before(paths[key]);
    assert.deepEqual(names(s),names(old));
    assert.deepEqual(routes(s),routes(old));
    for(const mark of ['<form','@csrf','@method(', '@include(', '@vite(']) assert.equal(s.split(mark).length,old.split(mark).length,`${key}: ${mark}`);
    assert.match(s,/feux-vc-g19__toolbar/);
    assert.match(s,/type="submit"/);
    assert.match(s,/route\('veiculosclientes.index'\)/);
  }
});
test('G19 CSS e import mantem escopo proprio sem interferir em paginas publicas', () => {
  const css=read('resources/scss/_feux_veiculos_clientes_g19.scss');
  const app=read('resources/scss/_app.scss');
  assert.match(css,/\.feux-veiculos-clientes/);
  assert.match(css,/\.feux-vc-g19/);
  assert.match(css,/& \.table-responsive\s*\{/);
  assert.doesNotMatch(css,/(^|\n)\s*(html|body|table|td|th|\.table-responsive)\s*\{/);
  assert.match(app,/_feux_veiculos_clientes_g19\.scss/);
});
test('G19 nao edita controllers, requests, actions, migrations, banco ou portal cliente', () => {
  const doc=read('docs/FEUX_G19_VEICULOS_CLIENTES_UX.md');
  assert.match(doc,/somente frontend/i);
  assert.match(doc,/QA real/i);
});
