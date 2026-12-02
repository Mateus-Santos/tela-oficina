/* SOS Socios S02: JS de apoio ao formulario Blade; servidor valida tudo. */
(() => {
    'use strict';
    const moeda = centavos => (centavos / 100).toLocaleString('pt-BR', {style: 'currency', currency: 'BRL'});
    const parse = texto => {
        const s = String(texto ?? '');
        if (!/^\d+(?:\.\d{1,2})?$/.test(s)) return NaN;
        const [i, d = ''] = s.split('.');
        const n = Number(i) * 100 + Number(d.padEnd(2, '0'));
        return Number.isSafeInteger(n) ? n : NaN;
    };
    const dinheiro = c => (c / 100).toFixed(2);

    document.addEventListener('DOMContentLoaded', () => {
        for (const form of document.querySelectorAll('[data-s02-form]')) {
            const orig = form.querySelector('[data-s02-linhas]');
            const novas = form.querySelector('[data-s02-novas]');
            const resumo = form.querySelector('[data-s02-resumo]');
            const total = Number(form.dataset.s02Total);
            let indiceNovo = 0;
            if (!orig || !novas || !resumo || !Number.isSafeInteger(total)) continue;

            const linhas = () => [...orig.querySelectorAll('[data-s02-parcela]'), ...novas.querySelectorAll('[data-s02-parcela]')];
            const ativas = () => linhas().filter(l => !l.querySelector('[data-s02-arquivar]')?.checked);
            const centavosLiquidados = linha => Number(linha.dataset.s02Liquidado || 0);
            const somar = () => ativas().reduce((s, linha) => s + parse(linha.querySelector('[data-s02-valor]')?.value), 0);
            function conferir() {
                const soma = somar();
                const valido = Number.isSafeInteger(soma) && soma === total && ativas().length > 0;
                resumo.textContent = `Total das parcelas ativas: ${Number.isFinite(soma) ? moeda(soma) : 'inválido'} de ${moeda(total)}. ${valido ? 'Conferido.' : 'Ajuste os valores ou use a redistribuição automática.'}`;
                resumo.classList.toggle('text-success', valido);
                resumo.classList.toggle('text-danger', !valido);
                return valido;
            }
            function redistribuir() {
                const rows = ativas();
                if (!rows.length || rows.length > 120) return;
                const bases = rows.map(centavosLiquidados);
                const minimosNovos = rows.map(row => novas.contains(row) ? 1 : 0);
                const saldo = total - bases.reduce((a, b) => a + b, 0)
                    - minimosNovos.reduce((a, b) => a + b, 0);
                if (saldo < 0) { resumo.textContent = 'Sem saldo para criar novas parcelas. Ajuste o total na seção S01.'; return; }
                const base = Math.floor(saldo / rows.length), resto = saldo % rows.length;
                rows.forEach((row, i) => {
                    row.querySelector('[data-s02-valor]').value = dinheiro(bases[i] + minimosNovos[i] + base + (i < resto ? 1 : 0));
                });
                conferir();
            }
            form.querySelector('[data-s02-adicionar]')?.addEventListener('click', () => {
                if (linhas().length >= 240 || ativas().length >= 120) { resumo.textContent = 'Limite de 120 parcelas ativas.'; return; }
                const row = document.createElement('tr');
                row.dataset.s02Parcela = '';
                row.dataset.s02Liquidado = '0';
                const num = indiceNovo++;
                // O numero interno nao e um ID; o Laravel gera o numero oficial.
                const hoje = orig.querySelector('[data-s02-data]')?.value || new Date().toISOString().slice(0, 10);
                const celTitulo = document.createElement('td');
                celTitulo.textContent = 'Nova';
                const celValor = document.createElement('td');
                const valor = document.createElement('input');
                Object.assign(valor, {type: 'number', step: '0.01', min: '0.01', required: true, value: '0.01'});
                valor.className = 'form-control form-control-sm';
                valor.name = `novas_parcelas[${num}][valor]`;
                valor.dataset.s02Valor = '';
                celValor.append(valor);
                const celData = document.createElement('td');
                const data = document.createElement('input');
                Object.assign(data, {type: 'date', required: true, value: hoje});
                data.className = 'form-control form-control-sm';
                data.name = `novas_parcelas[${num}][data_vencimento]`;
                data.dataset.s02Data = '';
                celData.append(data);
                const celSaldo = document.createElement('td');
                celSaldo.textContent = '—';
                const celRemover = document.createElement('td');
                const excluir = document.createElement('button');
                Object.assign(excluir, {type: 'button', textContent: 'Descartar'});
                excluir.className = 'btn btn-outline-danger btn-sm';
                excluir.addEventListener('click', () => { row.remove(); conferir(); });
                celRemover.append(excluir);
                row.append(celTitulo, celValor, celData, celSaldo, celRemover);
                novas.append(row);
                redistribuir();
            });
            form.querySelector('[data-s02-distribuir]')?.addEventListener('click', redistribuir);
            orig.addEventListener('change', e => {
                if (e.target.matches('[data-s02-arquivar]')) {
                    const row = e.target.closest('[data-s02-parcela]');
                    row?.classList.toggle('text-decoration-line-through', e.target.checked);
                    redistribuir();
                } else conferir();
            });
            form.addEventListener('input', conferir);
            novas.addEventListener('change', conferir);
            form.addEventListener('submit', e => {
                if (!conferir()) { e.preventDefault(); resumo.setAttribute('role', 'alert'); resumo.scrollIntoView({block: 'center'}); }
            });
            conferir();
        }
    });
})();
