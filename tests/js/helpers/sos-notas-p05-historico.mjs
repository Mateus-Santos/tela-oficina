import {execFileSync} from 'node:child_process';
import {createHash} from 'node:crypto';
import assert from 'node:assert/strict';

// P05 preserva o historico, mas nao oculta qualquer desvio do patch autorizado.
// Os hashes provem da reaplicacao do script P05 V1 sobre o commit base e4a31c8.
const anterior = 'e4a31c87870d52f4a7409559ceae2c1bdd12ad14';
const hashesP05 = Object.freeze({
  "resources/js/notas/vue/NotasApp.vue": "5659335d931a2caa9ed35966f044d76c35fc5f80fb27bdd02beb6de60887a563",
  "resources/js/notas/vue/components/NotaForm.vue": "1cfa76fe5ffdf10559e957f0c90e2b244804dd5aae73072a092e11fe39cdf3ea",
  "resources/css/notas/vue.css": "d6c50934b9c2b997985efdec1072f778c085870029ae9d273c77d53f2562aa65"
});
export function fonteAntesP05(path, atual) {
    if (Object.hasOwn(hashesP05, path)) {
        const hash = createHash('sha256').update(atual).digest('hex');
        assert.equal(hash, hashesP05[path], `P05 mudou fora do patch aprovado: ${path}`);
        return execFileSync('git', ['show', `${anterior}:${path}`], {encoding:'utf8'});
    }
    return atual;
}
