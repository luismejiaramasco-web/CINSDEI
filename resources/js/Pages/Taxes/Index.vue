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

                <!-- DESKTOP TABLE -->
                <div class="hidden md:block overflow-x-auto">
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

                <!-- MOBILE CARDS -->
                <div class="md:hidden divide-y divide-gray-100 bg-white">
                    <div v-for="tax in taxes" :key="tax.id" class="p-4 space-y-3">
                        <div class="flex items-start justify-between">
                            <div>
                                <h4 class="text-sm font-semibold text-gray-800">{{ tax.nombre }}</h4>
                                <span class="font-mono text-xs text-gray-500 uppercase mt-0.5 inline-block">{{ tax.clave }}</span>
                            </div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium capitalize bg-gray-100 text-gray-700">
                                {{ tax.tipo }}
                            </span>
                        </div>

                        <div class="flex justify-between items-center py-2 px-3 bg-gray-50/75 rounded-lg text-xs">
                            <div>
                                <span class="text-gray-400">Tasa</span>
                                <p class="font-semibold text-gray-900 text-sm">{{ Number(tax.tasa) }}%</p>
                            </div>
                            <div class="text-right">
                                <span class="text-gray-400">Condición</span>
                                <p>
                                    <span v-if="tax.exento" class="font-semibold text-[#465FFF]">Exento</span>
                                    <span v-else class="font-semibold text-[#12B76A]">Gravado</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-1 border-t border-gray-100">
                            <button @click="openModal(tax)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Editar">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                            </button>
                            <button @click="deleteTax(tax.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#F04438] hover:text-[#F04438] hover:bg-red-50 shadow-theme-xs transition-colors" title="Borrar">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                            </button>
                        </div>
                    </div>
                    <div v-if="taxes.length === 0" class="p-8 text-center text-sm text-gray-400">
                        No hay impuestos configurados en el sistema
                    </div>
                </div>
                </div>
            </div>

        <!-- MODAL -->
        <AppModal 
            :show="showingModal" 
            @close="closeModal" 
            :title="editingTax ? 'Editar Impuesto' : 'Nuevo Impuesto'"
            type="info"
        >
            <form @submit.prevent="submit" id="taxForm" class="space-y-4 text-left">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Nombre del Impuesto *</label>
                    <TextInput id="nombre" type="text" class="w-full" v-model="form.nombre" placeholder="Ej. IVA 16% Comercial" required />
                    <InputError class="mt-1" :message="form.errors.nombre" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Clave / Tag CFDI *</label>
                        <TextInput id="clave" type="text" class="w-full uppercase" v-model="form.clave" placeholder="Ej. IVA16" required />
                        <InputError class="mt-1" :message="form.errors.clave" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Tipo de Impuesto *</label>
                        <select id="tipo" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" v-model="form.tipo" required>
                            <option value="IVA">IVA (Trasladado)</option>
                            <option value="ISR">ISR (Retenido)</option>
                            <option value="IEPS">IEPS (Especial)</option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.tipo" />
                    </div>
                </div>

                <div class="bg-gray-50/75 p-4 rounded-xl border border-gray-200 flex items-center justify-between">
                    <div>
                        <label for="exento" class="text-sm font-medium text-gray-700 cursor-pointer">¿Es concepto Exento?</label>
                        <p class="text-xs text-gray-500 mt-0.5">El concepto no generará cálculo monetario</p>
                    </div>
                    <input type="checkbox" id="exento" v-model="form.exento" class="h-5 w-5 rounded border-gray-300 text-[#465FFF] focus:ring-[#465FFF] cursor-pointer" />
                </div>

                <div v-if="!form.exento">
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Porcentaje de Tasa (%) *</label>
                    <div class="relative">
                        <TextInput id="tasa" type="number" step="0.01" class="w-full pr-10" v-model="form.tasa" required />
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <span class="text-sm font-semibold text-gray-400">%</span>
                        </div>
                    </div>
                    <InputError class="mt-1" :message="form.errors.tasa" />
                </div>
            </form>

            <template #footer>
                <div class="flex flex-col sm:flex-row gap-2 w-full">
                    <button type="button" @click="closeModal" class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                        Cancelar
                    </button>
                    <button type="button" @click="submit" :disabled="form.processing" class="flex-1 rounded-lg bg-[#465FFF] px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50">
                        {{ editingTax ? 'Actualizar Impuesto' : 'Guardar Impuesto' }}
                    </button>
                </div>
            </template>
        </AppModal>
    </AuthenticatedLayout>
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
</style>
