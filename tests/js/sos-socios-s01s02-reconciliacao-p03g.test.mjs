import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { semRotasSociosS01S02, rotasComSociosS02 } from './helpers/sos-socios-s01s02-rotas-historicas.mjs';

const base = execFileSync('git', ['show', '8e49735d5180d8703ac93aea961cb9bded74591e:routes/web.php'], { encoding:'utf8' });
const atual = readFileSync('routes/web.php','utf8');

test('S01/S02 preserva integralmente as rotas anteriores ao P03G', () => {
    assert.equal(semRotasSociosS01S02(atual), base);
    assert.equal(atual, rotasComSociosS02(base));

    for (const nome of ['contas.valor.update','contas.reprogramar','receber.valor.update','receber.reprogramar']) {
        assert.equal(atual.split(`->name('socios-financeiro.${nome}')`).length-1, 1, nome);
    }
});
