<script setup>
import { reactive } from 'vue';
const props = defineProps({
    action: { type: String, required: true },
    csrf: { type: String, required: true },
    fields: { type: Array, required: true },
    perfil: { type: String, default: '' },
});
const values = reactive(Object.fromEntries(props.fields.map(f => [f.name, f.value])));
const groups = [
    { id: 'identidade', title: 'Identificação', names: ['nome', 'email'] },
    { id: 'contato', title: 'Documentos e contato', names: ['cpf', 'rg', 'telefone_1', 'telefone_2'] },
    { id: 'acesso', title: 'Acesso e dados adicionais', names: ['data_nascimento'] },
];
const fieldByName = Object.fromEntries(props.fields.map(f => [f.name, f]));

function masked(name, raw) {
    const digits = String(raw || '').replace(/\D/g, '');
    if (name === 'cpf') {
        const n = digits.slice(0, 11);
        return n.replace(/^(\d{3})(\d)/, '$1.$2')
            .replace(/^(\d{3}\.\d{3})(\d)/, '$1.$2')
            .replace(/^(\d{3}\.\d{3}\.\d{3})(\d)/, '$1-$2');
    }
    if (name === 'rg') {
        if (digits.length > 9) return raw; // Nunca truncar identificacao preexistente.
        return digits.slice(0, 9).replace(/^(\d{2})(\d)/, '$1.$2')
            .replace(/^(\d{2}\.\d{3})(\d)/, '$1.$2')
            .replace(/^(\d{2}\.\d{3}\.\d{3})(\d)/, '$1-$2');
    }
    if (name === 'telefone_1' || name === 'telefone_2') {
        const n = digits.slice(0, 11);
        if (!n.length) return '';
        if (n.length <= 2) return `(${n}`;
        const prefix = `(${n.slice(0, 2)}) `;
        if (n.length <= 6) return prefix + n.slice(2);
        return n.length <= 10
            ? prefix + n.slice(2, 6) + '-' + n.slice(6)
            : prefix + n.slice(2, 7) + '-' + n.slice(7);
    }
    return raw;
}
for (const f of props.fields) {
    if (['cpf','rg','telefone_1','telefone_2'].includes(f.name))
        values[f.name] = masked(f.name, f.value);
}
function update(f, event) {
    const value = event.target.value;
    const next = ['cpf','rg','telefone_1','telefone_2'].includes(f.name)
        ? masked(f.name, value)
        : value;
    values[f.name] = next;
    event.target.value = next;
}
</script>

<template>
    <div class="sos-vue-perfil" aria-label="Editar meu perfil">
        <p class="sos-vue-perfil__intro">Confira seus dados pessoais e de contato. As permissões de acesso não podem ser modificadas aqui.</p>
        <form :action="action" method="POST" class="sos-vue-perfil__form">
            <input type="hidden" name="_token" :value="csrf">
            <input type="hidden" name="_method" value="PUT">
            <section v-for="group in groups" :id="`feux-pf-g29-${group.id}`" :key="group.id" class="sos-vue-perfil__section" :aria-label="group.title">
                <h2 class="sos-vue-perfil__heading">{{ group.title }}</h2>
                <div class="sos-vue-perfil__grid">
                    <div v-for="name in group.names" :key="name" class="sos-vue-perfil__field">
                        <template v-if="fieldByName[name]">
                            <label class="sos-vue-perfil__label" :for="`sos-pf-${name}`">{{ fieldByName[name].label }}</label>
                            <input :id="`sos-pf-${name}`" class="sos-vue-perfil__input"
                                :type="fieldByName[name].type" :name="name"
                                :value="values[name]" :required="fieldByName[name].required"
                                :maxlength="fieldByName[name].maxLength > 0 ? fieldByName[name].maxLength : undefined"
                                :placeholder="fieldByName[name].placeholder || undefined"
                                :autocomplete="name === 'nome' ? 'name' : name === 'email' ? 'email' : name.startsWith('telefone') ? 'tel' : 'off'"
                                @input="update(fieldByName[name], $event)">
                        </template>
                    </div>
                    <div v-if="group.id === 'acesso'" class="sos-vue-perfil__field">
                        <label class="sos-vue-perfil__label" for="sos-pf-perfil">Perfil de acesso</label>
                        <input id="sos-pf-perfil" class="sos-vue-perfil__input" type="text" :value="perfil" disabled>
                        <small class="sos-vue-perfil__help">Somente leitura. O perfil de acesso não pode ser alterado nesta tela.</small>
                    </div>
                </div>
            </section>
            <div id="feux-pf-g29-salvar" class="sos-vue-perfil__actions">
                <button type="submit" class="sos-vue-perfil__save"><i class="bi bi-check-circle" aria-hidden="true"></i> Salvar alterações</button>
            </div>
        </form>
    </div>
</template>
