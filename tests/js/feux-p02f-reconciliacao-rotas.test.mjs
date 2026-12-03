import {semRotasSociosS01S02} from './helpers/sos-socios-s01s02-rotas-historicas.mjs';
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { backendIntegradoOuHistorico } from './helpers/feux-p02f-reconciliacao-rotas.mjs';
const BASE='2f7187587d2d118e5a23fb6084860ee8c86ced4c';
const FEUX='c0b8e9a05e3816c4f6de9f8b497e10ce564b3dd0';
const DEV='037fb9a6201c84302ff098c2c8ea84801c703874';
const git=(...args)=>execFileSync('git',args,{encoding:'utf8'}).trim();
const blob=ref=>git('rev-parse',`${ref}:routes/web.php`);

test('P02F integrado: feature nao alterou rotas desde a base historica',()=>{
  assert.equal(blob(BASE),'1b2b3cdb0abbdf78cc971b078fb1a9a797601b2a');
  assert.equal(blob(FEUX),blob(BASE));
  assert.equal(blob(DEV),'b0114364e2cc33c10a84bb319f6220ad58b16dde');
  assert.notEqual(blob(BASE),blob(DEV));
  assert.equal(semRotasSociosS01S02(readFileSync('routes/web.php','utf8')),execFileSync('git',['show','8e49735d5180d8703ac93aea961cb9bded74591e:routes/web.php'],{encoding:'utf8'}));
});
test('P02F integrado: contratos historicos continuam ativos nos demais arquivos',()=>{
  let chamadas=0;
  const historico=path=>{ chamadas++; return 'original:'+path; };
  assert.equal(backendIntegradoOuHistorico('resources/js/compra.js',historico), 'original:resources/js/compra.js');
  assert.equal(chamadas,1);
  assert.equal(semRotasSociosS01S02(backendIntegradoOuHistorico('routes/web.php',historico)),
    execFileSync('git',['show','8e49735d5180d8703ac93aea961cb9bded74591e:routes/web.php'],{encoding:'utf8'}));
  assert.equal(chamadas,1);
});
