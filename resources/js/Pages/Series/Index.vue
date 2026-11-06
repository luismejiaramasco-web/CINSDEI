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
    series: Array,
});

const showingModal = ref(false);
const editingSerie = ref(null);

const form = useForm({
    nombre: '',
    prefijo: '',
    ultimo_folio: 0,
});

const openModal = (tax = null) => {
    editingSerie.value = tax;
    if (tax) {
        form.nombre = tax.nombre;
        form.prefijo = tax.prefijo;
        form.ultimo_folio = tax.ultimo_folio;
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
    if (editingSerie.value) {
        form.put(route('series.update', editingSerie.value.id), {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('series.store'), {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteSerie = (id) => {
    if (confirm('¿Estás seguro de eliminar esta serie?')) {
        form.delete(route('series.destroy', id));
    }
};
</script>

<template>
    <Head title="Series y Folios" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- HEADER TAILADMIN -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Gestión de Series y Folios</h1>
                    <p class="text-sm text-gray-500 mt-1">Control de numeración para documentos fiscales y comerciales</p>
                </div>
                
                <AppButton @click="openModal()" variant="primary">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Nueva Serie
                </AppButton>
            </div>

            <!-- TABLA TAILADMIN -->
            <div class="bg-white rounded-2xl shadow-theme-xs border border-gray-200 overflow-hidden flex flex-col">
                <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-4">
                    <div class="text-sm font-semibold text-gray-800">
                        Series de Folios
                    </div>
                    <div class="text-xs text-gray-500 font-medium">
                        Total: <span class="font-semibold text-gray-800">{{ series.length }}</span> series
                    </div>
                </div>

                <!-- DESKTOP TABLE -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left whitespace-nowrap">
                        <thead class="border-b border-gray-100 bg-gray-50/75 text-gray-500 text-xs font-medium">
                            <tr>
                                <th class="px-6 py-3.5">Nombre de la Serie</th>
                                <th class="px-6 py-3.5">Prefijo</th>
                                <th class="px-6 py-3.5">Siguiente Folio</th>
                                <th class="px-6 py-3.5 text-right pr-6">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <tr v-for="serie in series" :key="serie.id" class="hover:bg-gray-50/60 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-medium text-gray-800">{{ serie.nombre }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-mono text-xs font-medium text-gray-700 bg-gray-100 px-2.5 py-1 rounded-md border border-gray-200 uppercase">{{ serie.prefijo || '---' }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">
                                    {{ serie.ultimo_folio + 1 }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right pr-6">
                                    <div class="flex items-center justify-end gap-2">
                                        <button @click="openModal(serie)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Editar">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                        </button>
                                        <button @click="deleteSerie(serie.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#F04438] hover:text-[#F04438] hover:bg-red-50 shadow-theme-xs transition-colors" title="Borrar">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="series.length === 0">
                                <td colspan="4" class="px-6 py-12 text-center text-gray-400 text-sm">No hay series de folios configuradas</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- MOBILE CARDS -->
                <div class="md:hidden divide-y divide-gray-100 bg-white">
                    <div v-for="serie in series" :key="serie.id" class="p-4 space-y-3">
                        <div class="flex items-start justify-between">
                            <div>
                                <h4 class="text-sm font-semibold text-gray-800">{{ serie.nombre }}</h4>
                                <span class="font-mono text-xs font-medium text-gray-700 bg-gray-100 px-2 py-0.5 rounded border border-gray-200 mt-1 inline-block uppercase">
                                    {{ serie.prefijo || 'S/P' }}
                                </span>
                            </div>
                            <div class="text-right">
                                <span class="text-xs text-gray-400">Sig. Folio</span>
                                <p class="text-base font-semibold text-[#465FFF]">{{ serie.ultimo_folio + 1 }}</p>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-1 border-t border-gray-100">
                            <button @click="openModal(serie)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Editar">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                            </button>
                            <button @click="deleteSerie(serie.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#F04438] hover:text-[#F04438] hover:bg-red-50 shadow-theme-xs transition-colors" title="Borrar">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                            </button>
                        </div>
                    </div>
                    <div v-if="series.length === 0" class="p-8 text-center text-sm text-gray-400">
                        No hay series de folios configuradas
                    </div>
                </div>
                </div>
            </div>

        <!-- MODAL -->
        <AppModal 
            :show="showingModal" 
            @close="closeModal" 
            :title="editingSerie ? 'Editar Serie' : 'Nueva Serie'"
            type="info"
        >
            <form @submit.prevent="submit" id="serieForm" class="space-y-4 text-left">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Nombre Descriptivo *</label>
                    <TextInput id="nombre" type="text" class="w-full" v-model="form.nombre" placeholder="Ej. Facturación General" required />
                    <InputError class="mt-1" :message="form.errors.nombre" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Prefijo de la Serie *</label>
                        <TextInput id="prefijo" type="text" class="w-full uppercase" v-model="form.prefijo" placeholder="Ej. FAC" />
                        <InputError class="mt-1" :message="form.errors.prefijo" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Último Folio Utilizado *</label>
                        <TextInput id="ultimo_folio" type="number" class="w-full" v-model="form.ultimo_folio" required />
                        <InputError class="mt-1" :message="form.errors.ultimo_folio" />
                    </div>
                </div>
            </form>

            <template #footer>
                <div class="flex flex-col sm:flex-row gap-2 w-full">
                    <button type="button" @click="closeModal" class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                        Cancelar
                    </button>
                    <button type="button" @click="submit" :disabled="form.processing" class="flex-1 rounded-lg bg-[#465FFF] px-4 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50">
                        {{ editingSerie ? 'Actualizar Serie' : 'Guardar Serie' }}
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
