import assert from 'node:assert/strict';

// Retira APENAS o bloco CSS aprovado da release antes de comparar
// o layout com snapshots historicos. Nao ignora outras mudancas de HTML.
const layoutPath = 'resources/views/layouts/layout.blade.php';
const originalAnchor = "    @stack('p04-css-pagina')\n\n";
const approvedBlock =
  "    {{-- FEUX_FONTES_COLABORADORES_20261202_V1 --}}\n" +
  "    <link rel=\"stylesheet\" href=\"{{ asset('css/feux-formularios-colaboradores-20261202.css') }}?v=1\">\n\n";

export function semEstiloVisualRelease(path, source) {
  if (path !== layoutPath) return source;
  const approved = originalAnchor + approvedBlock;
  assert.equal(source.split(approved).length - 1, 1,
    'Layout da release: bloco CSS ausente, alterado ou duplicado');
  assert.equal(source.split('FEUX_FONTES_COLABORADORES_20261202_V1').length - 1, 1,
    'Layout da release: marcador duplicado');
  assert.equal(source.split('feux-formularios-colaboradores-20261202.css').length - 1, 1,
    'Layout da release: arquivo CSS duplicado');
  return source.replace(approved, originalAnchor);
}
