import {rotasComSociosS02} from './sos-socios-s01s02-rotas-historicas.mjs';
// FEUX P02F x development: somente routes/web.php mudou no backend integrado.
// Os demais arquivos permanecem sob os contratos historicos P02A-P02E.
import { execFileSync } from 'node:child_process';

const DEV = '037fb9a6201c84302ff098c2c8ea84801c703874';
const ROTA_BLOB = 'b0114364e2cc33c10a84bb319f6220ad58b16dde';
export function backendIntegradoOuHistorico(path, historico) {
  if (path !== 'routes/web.php') return historico(path);
  const sha = execFileSync('git', ['rev-parse', `${DEV}:routes/web.php`], { encoding: 'utf8' }).trim();
  if (sha !== ROTA_BLOB) throw new Error('Rotas da development integrada divergiram');
  return rotasComSociosS02(execFileSync('git', ['show', '8e49735d5180d8703ac93aea961cb9bded74591e:routes/web.php'], { encoding: 'utf8' }));
}
