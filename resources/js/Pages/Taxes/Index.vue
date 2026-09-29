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
        <div class="min-h-screen py-8 px-4 sm:px-6 lg:px-8 font-sans">
            <div class="max-w-7xl mx-auto flex flex-col gap-8">
                
                <!-- HEADER ESTILO PREMIUM -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 animate-fade-in">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-black text-slate-950 tracking-tight flex items-center gap-3 text-left transition-colors font-sans">
                             <div class="w-2 h-8 bg-red-600 rounded-full shadow-[0_0_10px_rgba(227,6,19,0.3)]"></div>
                             Catálogo de Impuestos
                        </h2>
                        <p class="text-[10px] font-black text-slate-500 mt-1 tracking-widest ml-5 transition-colors">
                            Configuración de tasas impositivas y retenciones comerciales
                        </p>
                    </div>
                    
                    <AppButton @click="openModal()" variant="danger" class="w-full sm:w-auto shadow-sm hover:shadow-md py-2 px-6 text-xs font-black uppercase tracking-widest transition-all">
                        <div class="bg-white/20 rounded mr-2 px-1 py-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M12 4v16m8-8H4"></path></svg>
                        </div>
                        Nuevo Impuesto
                    </AppButton>
                </div>

                <!-- TABLA ESTILO PREMIUM -->
                <div class="bg-white  rounded-2xl shadow-sm border border-slate-200  overflow-hidden animate-fade-in flex flex-col transition-all" style="animation-delay: 0.1s;">
                    <div class="h-1.5 w-full bg-gradient-to-r from-[#FFC20E] via-slate-700 to-[#FFC20E]    opacity-80"></div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100  text-left">
                            <thead class="bg-slate-50  text-slate-500  text-[10px] uppercase font-black tracking-widest border-b border-slate-200  transition-colors">
                                <tr>
                                    <th class="px-6 py-4">Clave / Alias</th>
                                    <th class="px-6 py-4">Tipo</th>
                                    <th class="px-6 py-4">Valor (%)</th>
                                    <th class="px-6 py-4 text-center">Condición</th>
                                    <th class="px-6 py-4 text-right pr-10">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100  bg-white  transition-colors text-xs">
                                <tr v-for="tax in taxes" :key="tax.id" class="group hover:bg-slate-50/80  transition-all duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-black text-slate-950">{{ tax.nombre }}</div>
                                        <div class="text-[10px] font-black text-[#0091DA] tracking-widest mt-0.5 uppercase">{{ tax.clave }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 rounded bg-gray-50  text-gray-700  font-black text-[10px] tracking-widest uppercase border border-gray-200  shadow-sm transition-colors">
                                            {{ tax.tipo }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-black text-slate-950  transition-colors">
                                        {{ Number(tax.tasa) }}%
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span v-if="tax.exento" class="text-[10px] font-black text-sky-700  bg-sky-50  px-2.5 py-1 rounded-md border border-sky-100  uppercase tracking-tighter italic shadow-sm transition-colors">Exento de Impuesto</span>
                                        <span v-else class="text-[10px] font-black text-slate-400  uppercase tracking-widest ml-1 transition-colors">Gravado</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right pr-10">
                                        <div class="flex items-center justify-end gap-3 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <button @click="openModal(tax)" class="p-2 rounded bg-blue-50  text-[#0091DA]  hover:bg-[#0091DA]  hover:text-white  transition-all transform hover:scale-105" title="Editar">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                            </button>
                                            <button @click="deleteTax(tax.id)" class="p-2 rounded bg-red-50  text-red-600  hover:bg-red-600  hover:text-white  transition-all transform hover:scale-105" title="Borrar">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="taxes.length === 0">
                                    <td colspan="5" class="px-6 py-20 text-center text-gray-400  font-black uppercase tracking-widest italic transition-colors">No hay impuestos configurados en el sistema</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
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
