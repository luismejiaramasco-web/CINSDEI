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
        <div class="min-h-screen py-8 px-4 sm:px-6 lg:px-8 font-sans">
            <div class="max-w-7xl mx-auto flex flex-col gap-8">
                
                <!-- HEADER ESTILO PREMIUM -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 animate-fade-in">
                    <div>
                        <h2 class="text-xl sm:text-2xl font-black text-slate-950  tracking-tight flex items-center gap-3 transition-colors uppercase">
                             <div class="w-2 h-8 bg-red-600 rounded-full shadow-[0_0_10px_rgba(227,6,19,0.3)]"></div>
                             GESTIÓN DE SERIES Y FOLIOS
                        </h2>
                        <p class="text-[10px] font-black text-slate-500  mt-1 uppercase tracking-widest ml-5 transition-colors">
                            Control de numeración para documentos fiscales y comerciales
                        </p>
                    </div>
                    
                    <AppButton @click="openModal()" variant="danger" class="w-full sm:w-auto shadow-sm hover:shadow-md py-2 px-6 text-xs font-black uppercase tracking-widest transition-all">
                        <div class="bg-white/20 rounded mr-2 px-1 py-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M12 4v16m8-8H4"></path></svg>
                        </div>
                        Nueva Serie
                    </AppButton>
                </div>

                <!-- TABLA ESTILO PREMIUM -->
                <div class="bg-white  rounded-2xl shadow-sm border border-slate-200  overflow-hidden animate-fade-in flex flex-col transition-all" style="animation-delay: 0.1s;">
                    <div class="h-1.5 w-full bg-gradient-to-r from-[#0091DA] via-slate-700 to-[#0091DA]  opacity-80"></div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left whitespace-nowrap">
                            <thead class="bg-slate-50  text-slate-500  text-[10px] uppercase font-black tracking-widest border-b border-slate-200  transition-colors">
                                <tr>
                                    <th class="px-6 py-4">Nombre de la Serie</th>
                                    <th class="px-6 py-4">Prefijo ID</th>
                                    <th class="px-6 py-4">Siguiente Folio</th>
                                    <th class="px-6 py-4 text-right pr-10">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100  bg-white  transition-colors text-xs">
                                <tr v-for="serie in series" :key="serie.id" class="group hover:bg-slate-50/80  transition-all duration-150">
                                    <td class="px-6 py-4">
                                        <div class="text-slate-950  font-black text-sm uppercase tracking-tight transition-colors">{{ serie.nombre }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap font-mono">
                                        <span class="px-2.5 py-1 bg-blue-50  text-[#0091DA]  rounded border border-blue-100  font-black text-[10px] shadow-sm transition-colors uppercase">{{ serie.prefijo || '---' }}</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-black text-[#0091DA]  transition-colors">
                                        {{ serie.ultimo_folio + 1 }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right pr-10">
                                        <div class="flex items-center justify-end gap-3 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <button @click="openModal(serie)" class="p-2 rounded bg-blue-50  text-[#0091DA]  hover:bg-[#0091DA]  hover:text-white  transition-all transform hover:scale-105" title="Editar">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                            </button>
                                            <button @click="deleteSerie(serie.id)" class="p-2 rounded bg-red-50  text-red-600  hover:bg-red-600  hover:text-white  transition-all transform hover:scale-105" title="Borrar">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="series.length === 0">
                                    <td colspan="4" class="px-6 py-20 text-center text-gray-400  font-black uppercase tracking-widest italic transition-colors">No hay series de folios configuradas</td>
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
            :title="editingSerie ? 'MODIFICAR SERIE' : 'NUEVA CONFIGURACIÓN'"
            type="info"
        >
            <form @submit.prevent="submit" id="serieForm" class="space-y-6 text-left p-1">
                <div>
                    <InputLabel for="nombre" value="Nombre Descriptivo *" class="text-[10px] font-black uppercase tracking-widest text-[#0091DA] " />
                    <TextInput id="nombre" type="text" class="mt-1 block w-full bg-gray-50  border-gray-200  rounded-xl font-black text-slate-950  transition-colors" v-model="form.nombre" placeholder="Ej. Facturación General" required />
                    <InputError class="mt-2" :message="form.errors.nombre" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <InputLabel for="prefijo" value="Prefijo de la Serie *" class="text-[10px] font-black uppercase tracking-widest text-gray-400 " />
                        <TextInput id="prefijo" type="text" class="mt-1 block w-full uppercase bg-gray-50  border-gray-200  rounded-xl font-black px-4 text-slate-950  transition-colors" v-model="form.prefijo" placeholder="Ej. FAC" />
                        <InputError class="mt-2" :message="form.errors.prefijo" />
                    </div>

                    <div>
                        <InputLabel for="ultimo_folio" value="Último Folio Utilizado *" class="text-[10px] font-black uppercase tracking-widest text-gray-400 " />
                        <TextInput id="ultimo_folio" type="number" class="mt-1 block w-full bg-gray-50  border-gray-200  rounded-xl font-black px-4 text-slate-950  transition-colors" v-model="form.ultimo_folio" required />
                        <InputError class="mt-2" :message="form.errors.ultimo_folio" />
                    </div>
                </div>
            </form>

            <template #footer>
                <div class="flex flex-col gap-2 w-full">
                    <AppButton @click="submit" variant="primary" :disabled="form.processing" class="w-full justify-center py-3.5 font-black text-xs uppercase tracking-widest">
                        {{ editingSerie ? 'ACTUALIZAR SERIE' : 'GUARDAR CONFIGURACIÓN' }}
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
