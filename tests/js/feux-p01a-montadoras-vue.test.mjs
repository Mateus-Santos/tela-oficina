import {semRotasSociosS01S02} from './helpers/sos-socios-s01s02-rotas-historicas.mjs';
import {semEstiloVisualRelease} from './helpers/sos-release-layout-historico.mjs';
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync as read } from 'node:fs';
import { execFileSync } from 'node:child_process';
const f = p => read(p, 'utf8');
const old = p => execFileSync('git',['show',`HEAD:${p}`],{encoding:'utf8'});
const base = 'resources/views/montadora/';
const lista = f(base+'listarmontadora.blade.php');
const cria = f(base+'cadastromontadora.blade.php');
const edita = f(base+'editarmontadora.blade.php');
const index = f('resources/js/montadoras/vue/MontadorasIndex.vue');
const form = f('resources/js/montadoras/vue/MontadoraForm.vue');
const entry = f('resources/js/montadoras/vue/main.js');
const style = f('resources/css/montadoras/vue.css');
const routes = s => [...s.matchAll(/route\('([^']+)'/g)].map(x=>x[1]);

test('P01A migra renderizacao das tres telas para Vue 3 sem mudar endpoints',()=>{
  assert.match(entry,/createApp\(component, props\)\.mount\(root\)/);
  assert.match(entry,/import MontadorasIndex from '.\/MontadorasIndex.vue'/);
  assert.match(entry,/import MontadoraForm from '.\/MontadoraForm.vue'/);
  for (const view of [lista,cria,edita]) {
    assert.match(view,/id="sos-montadoras-vue"/);
    assert.match(view,/@vite\('resources\/js\/montadoras\/vue\/main.js'\)/);
    assert.match(view,/id="sos-montadoras-fallback"/);
    assert.ok(routes(view).includes('montadoras.index') || view.includes('create-route="montadoras.create"'));
  }
  assert.match(f('vite.config.js'), /'resources\/js\/montadoras\/vue\/main.js'/);
});

test('P01A fallback Blade permanece igual ate a montagem confirmar sucesso',()=>{
  assert.match(entry,/if \(fallback\) fallback.hidden = true/);
  assert.match(entry,/catch \(error\)/);
  assert.match(entry,/root\.replaceChildren\(\)/);
  for (const [path,view] of [[base+'listarmontadora.blade.php',lista],[base+'cadastromontadora.blade.php',cria],[base+'editarmontadora.blade.php',edita]]) {
    const before=old(path);
    for(const needle of ["@csrf", "route('montadoras.", 'feux-montadoras-g17']) {
      assert.ok(view.includes(needle), `${path}: ${needle}`);
    }
    assert.equal((view.match(/@method\('DELETE'\)/g)||[]).length,(before.match(/@method\('DELETE'\)/g)||[]).length);
    assert.equal((view.match(/@method\('PUT'\)/g)||[]).length,(before.match(/@method\('PUT'\)/g)||[]).length);
    assert.equal((view.match(/<form\b/g)||[]).length,(before.match(/<form\b/g)||[]).length);
  }
});

test('P01A filtro e paginacao sao processados no servidor sem API nova',()=>{
  assert.match(lista, /@json\(\$montadorasVue\)/);
  assert.match(lista, /\$montadoras->getCollection\(\)->map/);
  assert.match(lista, /\$montadoras->links\(\)/);
  assert.match(lista, /data-index-url="\{\{ route\('montadoras.index'\) \}\}"/);
  assert.match(index, /method="GET"/);
  assert.match(index, /name="nome"/);
  assert.match(index, /:href="indexUrl"/);
  assert.doesNotMatch(entry+index+form,/\bfetch\(|\baxios\.|\bXMLHttpRequest\b/);
});

test('P01A preserva operacoes seguras, confirmacao e bloqueio de exclusao',()=>{
  assert.match(index, /window\.confirm\('Tem certeza que deseja excluir esta Montadora\?'\)/);
  assert.match(index, /method="POST"/);
  assert.match(index, /name="_token"/);
  assert.match(index, /name="_method" value="DELETE"/);
  assert.match(index, /:href="item.edit"/);
  const controller=f('app/Http/Controllers/MontadoraController.php');
  assert.equal(controller,old('app/Http/Controllers/MontadoraController.php'));
  assert.match(controller,/\$montadora->veiculos\(\)->exists\(\)/);
  assert.equal(semRotasSociosS01S02(f('routes/web.php')),execFileSync('git',['show','8e49735d5180d8703ac93aea961cb9bded74591e:routes/web.php'],{encoding:'utf8'}));
});

test('P01A cadastro/edicao preservam Request, validacao, old e CSRF',()=>{
  assert.match(form,/name="nome"/);
  assert.match(form,/maxlength="255"/);
  assert.match(form,/v-model="nome"/);
  assert.match(form,/:action="action" method="POST"/);
  assert.match(form,/name="_token" :value="csrf"/);
  assert.match(form,/v-if="editando" type="hidden" name="_method" value="PUT"/);
  assert.match(cria,/old\('nome'\)/);
  assert.match(edita,/old\('nome', \$montadora->nome\)/);
  for(const p of ['app/Http/Requests/StoreMontadoraRequest.php','app/Http/Requests/UpdateMontadoraRequest.php']) {
    assert.equal(f(p),old(p));
  }
});

test('P01A evita duplicar a operacao apos montar Vue e preserva fallback se falhar',()=>{
  assert.match(entry,/if \(fallback\) fallback.hidden = true/);
  assert.match(entry,/if \(pagination\) pagination.hidden = false/);
  assert.match(lista,/id="sos-montadoras-pagination" hidden/);
  assert.match(entry,/root\.dataset\.ready = '1'/);
});

test('P01A tipografia e contraste nao propagam regras para outros modulos',()=>{
  assert.match(style,/\.cadastro \.sos-montadoras-vue/);
  assert.match(style,/font-size:16px/);
  assert.match(style,/--sos-ui-font-body/);
  assert.match(style,/--sos-ui-text/);
  assert.match(style,/:focus-visible/);
  assert.doesNotMatch(style,/(^|\n)\s*(body|html|\.cadastro|label|h1|h2)\s*\{/);
  assert.equal(f('resources/scss/_app.scss'),old('resources/scss/_app.scss'));
  // P03A–P03G importam somente DS opt-in; o corpo P00A permanece intacto.
  const semDS = content => content.replace(/^(?:@use '\.\/_feux_design_system_p03(?:[abcdef]|g_socios)\.scss';\n)+\n/, '');
  assert.equal(semDS(f('resources/scss/_feux_ui_base_p00.scss')),
    semDS(old('resources/scss/_feux_ui_base_p00.scss')));
});

test('P01A tela e paginas existentes nao alteram autorizacao Laravel',()=>{
  for (const path of ['resources/views/montadora/_form.blade.php',
    'resources/views/layouts/layout.blade.php', 'config/feux_notas.php']) {
    const atual = f(path);
    const anterior = old(path);
    if (path === 'resources/views/layouts/layout.blade.php' && atual !== anterior) {
      const insercaoCSS = "\n    {{-- FEUX_FONTES_COLABORADORES_20261202_V1 --}}\n    <link rel=\"stylesheet\" href=\"{{ asset('css/feux-formularios-colaboradores-20261202.css') }}?v=1\">\n";
      assert.equal(atual.split(insercaoCSS).length, 2,
        'O bloco CSS aprovado deve existir exatamente uma vez no layout');
      assert.equal(atual.replace(insercaoCSS, ''), anterior,
        'O layout deve permanecer identico ao HEAD apos retirar somente o CSS aprovado');
    } else {
      assert.equal(atual, anterior, `${path}: arquivo protegido alterado`);
    }
  }
  assert.doesNotMatch(index+form,/v-html|localStorage|sessionStorage/);
});

test('P01A documenta migracao real e QA no navegador antes da integracao',()=>{
  const doc=f('docs/FEUX_VUE_P01A_MONTADORAS.md');
  for(const pat of [/Vue 3/,/Montadoras/,/P00A/,/QA real/i,/legacy|legado/i,/development/,/sem escrita no banco/i,/fallback/i]) assert.match(doc,pat);
});
