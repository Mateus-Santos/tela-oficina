// S04A: normalizacao estrita apenas das tres insercoes autorizadas no cockpit.
// Nao ignora arquivos, nao pula comparacoes historicas, nao aceita alteracoes extras.
import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
const alvo = 'resources/js/compras/vue/ComprasDetailHub.vue';
const insercoes = [
  "import { useBarraContextual } from './useBarraContextual.js';\n",
  "const { barraVisivel, barraTopo } = useBarraContextual('[data-feux-compras-detail-hub] .sos-cd__hero');\n",
  "    <nav v-show=\"barraVisivel\" class=\"sos-cd__sticky\" :style=\"{top: barraTopo + 'px'}\" aria-label=\"Ações rápidas da compra\">\n      <strong class=\"sos-cd__sticky-title\">{{ numeroCompra }} · NF {{ nf }}</strong>\n      <div class=\"sos-cd__sticky-actions\">\n        <button v-if=\"statusCode==='pendente' && nativeActions.start\" type=\"submit\" :form=\"nativeActions.start\" class=\"sos-cd__button sos-cd__button--accent\">Iniciar conferência</button>\n        <a v-else-if=\"statusCode==='pendente' && edit\" :href=\"edit\" class=\"sos-cd__button sos-cd__button--accent\">Editar</a>\n        <button v-else-if=\"statusCode==='conferindo' && canApprove\" type=\"button\" class=\"sos-cd__button sos-cd__button--accent\" data-bs-toggle=\"modal\" data-bs-target=\"#modalAprovarCompra\">Aprovar</button>\n        <button v-else-if=\"statusCode==='conferindo'\" type=\"button\" class=\"sos-cd__button sos-cd__button--accent\" @click=\"openSection('itens')\">Conferir itens</button>\n        <button v-else-if=\"statusCode==='aprovada'\" type=\"button\" class=\"sos-cd__button sos-cd__button--accent\" @click=\"openSection(route.integracoes?'integracoes':'operacoes')\">Estoque e financeiro</button>\n        <button type=\"button\" class=\"sos-cd__button sos-cd__button--outline\" @click=\"openSection('anexos')\">Documentos</button>\n        <button type=\"button\" class=\"sos-cd__button sos-cd__button--outline\" @click=\"openSection('operacoes')\">Operações</button>\n      </div>\n    </nav>\n"
];
const sha256 = fonte => createHash('sha256').update(fonte, 'utf8').digest('hex');
export function fonteAntesS04A(path, fonte) {
  if (path !== alvo) return fonte;
  assert.equal(typeof fonte, 'string', 'S04A: fonte invalida');
  const hashAtual = sha256(fonte);
  for (const trecho of insercoes) {
    assert.equal(fonte.split(trecho).length - 1, 1, 'S04A: insercao autorizada ausente, alterada ou duplicada');
    fonte = fonte.replace(trecho, '');
  }
  assert.equal(sha256(fonte), 'cccc8618a916e9e1659b677dc413790f09d20bae38484f83bc3aefad72b87b74', 'S04A: alteracao fora das tres insercoes autorizadas');
  assert.equal(hashAtual, 'c3e8a7ed257042dbb227fb5c63b714dd60d81ac8d995df7ba3fc4f06eac507c3', 'S04A: insercoes deslocadas ou alteracao de posicao');
  return fonte;
}
