<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppModal from '@/Components/AppModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import AppButton from '@/Components/AppButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    taxes: Array,
});

const showingModal = ref(false);
const editingTax = ref(null);

const form = useForm({
    nombre: '',
    clave: '',
    tipo: 'IVA',
    tasa: 16,
    exento: false,
});

const openModal = (tax = null) => {
    editingTax.value = tax;
    if (tax) {
        form.nombre = tax.nombre;
        form.clave = tax.clave;
        form.tipo = tax.tipo;
        form.tasa = tax.tasa;
        form.exento = !!tax.exento;
    } else {
        form.reset();
    }
    showingModal.value = true;
};

const closeModal = () => {
    showingModal.value = false;
    form.reset();
};

const submit = () => {
    if (editingTax.value) {
        form.put(route('taxes.update', editingTax.value.id), {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('taxes.store'), {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteTax = (id) => {
    if (confirm('¿Estás seguro de eliminar este impuesto? Se dejará de mostrar en nuevas cotizaciones.')) {
        form.delete(route('taxes.destroy', id));
    }
};
</script>

<template>
    <Head title="Impuestos" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- HEADER TAILADMIN -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Catálogo de Impuestos</h1>
                    <p class="text-sm text-gray-500 mt-1">Configuración de tasas impositivas y retenciones comerciales</p>
                </div>
                
                <AppButton @click="openModal()" variant="primary">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Nuevo Impuesto
                </AppButton>
            </div>

            <!-- TABLA TAILADMIN -->
            <div class="bg-white rounded-2xl shadow-theme-xs border border-gray-200 overflow-hidden flex flex-col">
                <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-4">
                    <div class="text-sm font-semibold text-gray-800">
                        Impuestos Configurados
                    </div>
                    <div class="text-xs text-gray-500 font-medium">
                        Total: <span class="font-semibold text-gray-800">{{ taxes.length }}</span> registros
                    </div>
                </div>

                <div class="overflow-x-auto">
                        <table class="w-full text-left whitespace-nowrap">
                            <thead class="border-b border-gray-100 bg-gray-50/75 text-gray-500 text-xs font-medium">
                                <tr>
                                    <th class="px-6 py-3.5">Impuesto</th>
                                    <th class="px-6 py-3.5">Tipo</th>
                                    <th class="px-6 py-3.5">Tasa (%)</th>
                                    <th class="px-6 py-3.5 text-center">Condición</th>
                                    <th class="px-6 py-3.5 text-right pr-6">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm">
                                <tr v-for="tax in taxes" :key="tax.id" class="hover:bg-gray-50/60 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="font-medium text-gray-800">{{ tax.nombre }}</div>
                                        <div class="text-xs text-gray-500 mt-0.5 uppercase font-mono">{{ tax.clave }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize bg-gray-100 text-gray-700">
                                            {{ tax.tipo }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">
                                        {{ Number(tax.tasa) }}%
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span v-if="tax.exento" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700">Exento</span>
                                        <span v-else class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">Gravado</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right pr-6">
                                        <div class="flex items-center justify-end gap-2">
                                            <button @click="openModal(tax)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Editar">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                            </button>
                                            <button @click="deleteTax(tax.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#F04438] hover:text-[#F04438] hover:bg-red-50 shadow-theme-xs transition-colors" title="Borrar">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="taxes.length === 0">
                                    <td colspan="5" class="px-6 py-12 text-center text-gray-400 text-sm">No hay impuestos configurados en el sistema</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <!-- MODAL -->
        <AppModal 
            :show="showingModal" 
            @close="closeModal" 
            :title="editingTax ? 'AJUSTAR IMPUESTO' : 'NUEVO IMPUESTO'"
            type="info"
        >
            <form @submit.prevent="submit" id="taxForm" class="space-y-6 text-left p-1">
                <div>
                    <InputLabel for="nombre" value="Nombre del Impuesto *" class="text-[10px] font-black tracking-widest text-[#0091DA]" />
                    <TextInput id="nombre" type="text" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl font-black text-slate-950 transition-colors" v-model="form.nombre" placeholder="Ej. IVA 16% Comercial" required />
                    <InputError class="mt-2" :message="form.errors.nombre" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <InputLabel for="clave" value="Clave / Tag CFDI *" class="text-[10px] font-black uppercase tracking-widest text-gray-400 " />
                        <TextInput id="clave" type="text" class="mt-1 block w-full uppercase bg-gray-50  border-gray-200  rounded-xl font-black px-4 text-slate-950  transition-colors" v-model="form.clave" placeholder="Ej. IVA16" required />
                        <InputError class="mt-2" :message="form.errors.clave" />
                    </div>
                    <div>
                        <InputLabel for="tipo" value="Tipo de Impuesto *" class="text-[10px] font-black uppercase tracking-widest text-gray-400 " />
                        <select id="tipo" class="mt-1 block w-full bg-gray-50  border-gray-200  rounded-xl font-black text-xs text-slate-950  focus:ring-[#0091DA] focus:border-[#0091DA] transition-colors" v-model="form.tipo" required>
                            <option value="IVA">IVA (Trasladado)</option>
                            <option value="ISR">ISR (Retenido)</option>
                            <option value="IEPS">IEPS (Especial)</option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.tipo" />
                    </div>
                </div>

                <div class="bg-gray-50  p-5 rounded-2xl border border-gray-200  flex items-center justify-between transition-colors">
                    <div class="space-y-1">
                        <InputLabel for="exento" value="¿Es concepto Exento?" class="text-[10px] font-black uppercase tracking-widest text-gray-600 " />
                        <p class="text-[9px] text-gray-400  font-bold leading-tight uppercase">El concepto no generará cálculo monetario</p>
                    </div>
                    <div class="px-2">
                        <input type="checkbox" id="exento" v-model="form.exento" class="rounded border-gray-300  text-[#0091DA] shadow-sm focus:ring-[#0091DA] scale-150 cursor-pointer bg-white  transition-colors" />
                    </div>
                </div>

                <div v-if="!form.exento" class="animate-fade-in">
                    <InputLabel for="tasa" value="Porcentaje de Tasa (%) *" class="text-[10px] font-black uppercase tracking-widest text-[#84BD00] " />
                    <div class="relative mt-1">
                        <TextInput id="tasa" type="number" step="0.01" class="block w-full pr-12 bg-gray-50  border-gray-200  rounded-xl font-black text-slate-950  transition-colors" v-model="form.tasa" required />
                        <div class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none">
                            <span class="text-sm font-black text-[#0091DA] ">%</span>
                        </div>
                    </div>
                    <InputError class="mt-2" :message="form.errors.tasa" />
                </div>
            </form>

            <template #footer>
                <div class="flex flex-col gap-2 w-full">
                    <AppButton @click="submit" variant="primary" :disabled="form.processing" class="w-full justify-center py-3.5 font-black text-xs uppercase tracking-widest">
                        {{ editingTax ? 'ACTUALIZAR IMPUESTO' : 'DAR DE ALTA IMPUESTO' }}
                    </AppButton>
                    <SecondaryButton @click="closeModal" class="w-full justify-center py-3.5 border-transparent bg-gray-100  hover:bg-gray-200  text-gray-600  font-black text-xs uppercase tracking-widest transition-all">
                        CANCELAR
                    </SecondaryButton>
                </div>
            </template>
        </AppModal>
    </AuthenticatedLayout>
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
</style>
