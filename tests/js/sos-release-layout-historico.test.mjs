import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { semEstiloVisualRelease } from './helpers/sos-release-layout-historico.mjs';
const path = 'resources/views/layouts/layout.blade.php';
const actual = readFileSync(path, 'utf8');

test('Release: remocao estrita do CSS reproduz layout historico sem alterar autorizacao', () => {
  const baseline = execFileSync('git', ['show', `044ef92017da81471ef147a0bce802e19fd96f48:${path}`], {encoding:'utf8'});
  assert.equal(semEstiloVisualRelease(path, actual), baseline);
});
test('Release: recusa neutralizar CSS alterado, ausente ou duplicado', () => {
  assert.throws(() => semEstiloVisualRelease(path, actual.replace('?v=1', '?v=9')));
  assert.throws(() => semEstiloVisualRelease(path, actual.replace('FEUX_FONTES_COLABORADORES_20261202_V1', 'OUTRO')));
  assert.throws(() => semEstiloVisualRelease(path, actual + actual));
});
test('Release: nao neutraliza mudancas de arquivos fora do layout', () => {
  assert.equal(semEstiloVisualRelease('routes/web.php', 'roteiro'), 'roteiro');
  const shifted = actual.replace('Menu principal', 'Menu ADULTERADO');
  assert.notEqual(semEstiloVisualRelease(path, shifted),
    execFileSync('git', ['show', `044ef92017da81471ef147a0bce802e19fd96f48:${path}`], {encoding:'utf8'}));
});
