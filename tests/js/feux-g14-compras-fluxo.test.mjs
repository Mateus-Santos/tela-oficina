import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { resumoVisualCompra } from '../../resources/js/compras/fluxo-ux-g14.js';
const read=p=>readFileSync(p,'utf8');
const form=read('resources/views/compra/_form.blade.php');
const create=read('resources/views/compra/create.blade.php');
const edit=read('resources/views/compra/edit.blade.php');
const show=read('resources/views/compra/show.blade.php');
const css=read('resources/scss/_feux_compras_fluxo_g14.scss');

test('G14: resumo e formatacao apenas visuais; valores do DOM',()=>{
    assert.deepEqual(resumoVisualCompra(1,' R$ 12,00  '),{itens:'1 produto',total:'R$ 12,00'});
    assert.deepEqual(resumoVisualCompra(0,''),{itens:'0 produtos',total:'A calcular'});
    assert.equal(resumoVisualCompra(3,'R$ 99,50').itens,'3 produtos');
    assert.equal(resumoVisualCompra(-7,'').itens,'0 produtos');
});
test('G14: cadastro e edicao preservam as mesmas rotas/CSRF/metodo',()=>{
    assert.match(create,/route\('compras\.store'\)/);
    assert.match(edit,/route\('compras\.update', \$compra\)/);
    assert.match(create,/@csrf/);
    assert.match(edit,/@csrf/);
    assert.match(edit,/@method\('PUT'\)/);
    assert.match(form,/data-feux-g14-salvar-topo/);
    assert.match(form,/type="submit"/);
    assert.match(form,/btn-adicionar-item/);
    assert.match(form,/id="itens-container"/);
});
test('G14: atalhos de formularios e areas acessiveis',()=>{
    for(const id of ['dados','itens','valores','anexos']) {
        assert.match(form,new RegExp('id="feux-compra-g14-'+id+'"'));
    }
    assert.match(form,/aria-live="polite"/);
    assert.match(form,/@unless\(\$isEdit\)/);
    assert.match(create,/feux-compras-g14/);
    assert.match(edit,/feux-compras-g14/);
});
test('G14: Show tem botoes no topo e ancora de conferencia/acoes',()=>{
    assert.match(show,/feux-compras-g14__show-toolbar/);
    assert.match(show,/route\('compras\.duplicar', \$compra\)/);
    assert.match(show,/route\('compras\.edit', \$compra\)/);
    assert.match(show,/data-bs-target="#modalAprovarCompra"/);
    for(const anchor of ['itens','anexos','acoes']) {
        assert.match(show,new RegExp('id="feux-compra-g14-'+anchor+'"'));
    }
    assert.ok(show.indexOf('feux-compras-g14__show-toolbar') < show.indexOf('id="feux-compra-g14-itens"'));
});
test('G14: conferencia usa form oficial e permanece validada no Laravel',()=>{
    assert.match(show,/route\('compras\.conferir', \$compra\)/);
    assert.match(show,/data-feux-conferencia-v3/);
    assert.match(show,/feux-compras-g14__conferencia-head/);
    assert.match(show,/@csrf/);
    assert.match(read('resources/js/compras/conferencia-ux-v3.js'),/avaliarLinhaConferencia/);
});
test('G14: escopo isolado, frontend apenas',()=>{
    assert.match(read('resources/scss/_app.scss'),/_feux_compras_fluxo_g14\.scss/);
    assert.match(read('resources/js/compra.js'),/inicializarFluxoG14\(\)/);
    assert.match(css,/\.cadastro\.feux-compras-g14/);
    assert.doesNotMatch(css,/^\s*(body|html|\.cadastro)\s*\{/m);
    assert.doesNotMatch(read('resources/js/compras/fluxo-ux-g14.js'),/fetch\s*\(|axios\.|\.submit\(|\.preventDefault\(/);
});
