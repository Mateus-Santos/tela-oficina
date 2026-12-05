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
        // Hotfix: retirar somente as seis edicoes aprovadas de feedback da finalizacao.
        // A comparacao SHA256 original do P05 permanece obrigatoria.
        let fonte = atual;
        if (path === 'resources/js/notas/vue/NotasApp.vue') {
            // HOTFIX-OS-01: normalizacao exata da secao historica, sem relaxar o hash P05.
            const osAntes = "                <div class=\"sos-detail__total\"><span>Total da Nota</span><strong>{{ money(detalhes.total) }}</strong></div>\n";
            const osDepois = "                <div class=\"sos-detail__total\"><span>Total da Nota</span><strong>{{ money(detalhes.total) }}</strong></div>\n                <p v-if=\"detalhes.financeiro_os_canceladas_pendente\" class=\"sos-alert sos-alert--error\" role=\"alert\">O total cobrável já exclui O.S. canceladas. A Conta a Receber ainda tem valor divergente; regularize a Nota e o financeiro antes de receber.</p>\n                <details v-if=\"detalhes.os_canceladas?.length\" class=\"sos-detail__observations\">\n                    <summary>Histórico · {{ detalhes.os_canceladas.length }} O.S. cancelada(s) — sem cobrança</summary>\n                    <p>Estes serviços permanecem vinculados para auditoria e não compõem os valores da Nota.</p>\n                    <ul><li v-for=\"os in detalhes.os_canceladas\" :key=\"os.id\">O.S. #{{ os.id }} · {{ os.descricao }} <span v-if=\"os.data_fechamento\">· {{ os.data_fechamento }}</span> — Cancelada</li></ul>\n                </details>\n";
            assert.equal(fonte.split(osDepois).length - 1, 1, `P05 mudou fora do patch aprovado: ${path}`);
            fonte = fonte.replace(osDepois, () => osAntes);
            const edits = [
  [
    "                    <p v-else>Será utilizada a Conta a Receber já vinculada.</p>\n                    <div class=\"sos-modal-actions\">",
    "                    <p v-else>Será utilizada a Conta a Receber já vinculada.</p>\n                    <div v-if=\"finalizeError\" class=\"sos-alert sos-alert--error\" role=\"alert\">\n                        <i class=\"bi bi-exclamation-triangle\" aria-hidden=\"true\" /> <strong>Não foi possível continuar a finalização.</strong> {{ finalizeError }}\n                    </div>\n                    <div class=\"sos-modal-actions\">"
  ],
  [
    "    } catch(e) { notify(e.message,true); }\n    finally { pending.value=''; }\n}\nfunction handlePopstate() {",
    "    } catch(e) { notify(e.message,true); if (finalizeOpen.value) finalizeError.value = e.message; }\n    finally { pending.value=''; }\n}\nfunction handlePopstate() {"
  ],
  [
    "async function finishNote() {\n    if (!detalhes.value || pending.value) return;\n    const body",
    "async function finishNote() {\n    if (!detalhes.value || pending.value) return;\n    finalizeError.value = '';\n    const body"
  ],
  [
    "    } catch(e) { notify(e.message,true); }\n    finally { pending.value=''; }\n}\nasync function finishNote() {",
    "    } catch(e) { notify(e.message,true); finalizeError.value = e.message; }\n    finally { pending.value=''; }\n}\nasync function finishNote() {"
  ],
  [
    "async function openFinalizar() {\n    if (!detalhes.value?.pode_finalizar) return;\n    finalizeOpen.value=true;",
    "async function openFinalizar() {\n    if (!detalhes.value?.pode_finalizar) return;\n    finalizeError.value = '';\n    finalizeOpen.value=true;"
  ],
  [
    "const categoria = ref(''), parcelas = ref([]), formError = ref('');\n",
    "const categoria = ref(''), parcelas = ref([]), formError = ref('');\nconst finalizeError = ref('');\n"
  ]
];
            for (const [antes, depois] of edits) {
                assert.equal(fonte.split(depois).length - 1, 1, `P05 mudou fora do patch aprovado: ${path}`);
                fonte = fonte.replace(depois, () => antes);
            }
        }
        const hash = createHash('sha256').update(fonte).digest('hex');
        assert.equal(hash, hashesP05[path], `P05 mudou fora do patch aprovado: ${path}`);
        return execFileSync('git', ['show', `${anterior}:${path}`], {encoding:'utf8'});
    }
    return atual;
}
