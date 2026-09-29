<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import SatAutocomplete from '@/Components/SatAutocomplete.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import AppButton from '@/Components/AppButton.vue';

const props = defineProps({
    product: Object,
    taxes: Array,
});

const form = useForm({
    codigo: props.product.codigo || '',
    nombre: props.product.nombre,
    marca: props.product.marca || '',
    modelo: props.product.modelo || '',
    descripcion: props.product.descripcion || '',
    precio_unitario: String(props.product.precio_unitario),
    tipo: props.product.tipo,
    sat_clave_prod_serv: props.product.sat_clave_prod_serv || '',
    sat_clave_unidad: props.product.sat_clave_unidad || '',
    tax_id: props.product.tax_id || '',
    comentarios: props.product.comentarios || '',
});

const submit = () => {
    form.put(route('products.update', props.product.id));
};
</script>

<template>
    <Head title="Editar Item Industrial" />

    <AuthenticatedLayout>
        <div class="min-h-screen py-6 px-4 sm:px-6 lg:px-8 bg-gray-100 flex justify-center text-left font-sans transition-colors duration-300">
            <div class="w-full max-w-[1000px]">
                
                <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4 animate-fade-in">
                    <div>
                        <div class="flex items-center gap-3">
                            <Link :href="route('products.index')" class="p-2 hover:bg-white rounded-full transition-all mr-2 shadow-sm border border-gray-200 bg-white">
                                <svg class="w-5 h-5 text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" /></svg>
                            </Link>
                            <div>
                                <h1 class="text-2xl font-black text-gray-900 tracking-tight text-left">Editar Item Industrial</h1>
                                <p class="text-[10px] font-black text-gray-500 mt-0.5 uppercase tracking-widest leading-tight text-left">Modificando: {{ product.nombre }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-xl border border-gray-300 overflow-hidden relative">
                    <div class="h-2 w-full bg-gradient-to-r from-[#0091DA] via-[#E30613] to-[#84BD00]"></div>
                    
                    <div class="p-6 sm:p-8">
                        <form @submit.prevent="submit" class="space-y-8">
                    
                            <!-- SECCIÓN 1: IDENTIFICACIÓN TÉCNICA -->
                            <div>
                                <h3 class="text-gray-900 font-black text-base mb-6 flex items-center gap-3 border-b border-gray-200 pb-4 text-left">
                                    <div class="bg-blue-50 p-2 rounded-lg text-[#0091DA]"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg></div>
                                    Ficha Industrial Actualizada
                                </h3>
                                
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                                    <div class="md:col-span-1 text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Código / SKU</label>
                                        <TextInput id="codigo" type="text" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-900 focus:ring-[#0091DA]" v-model="form.codigo" placeholder="ID-001" />
                                        <InputError class="mt-2 text-left" :message="form.errors.codigo" />
                                    </div>
                                    <div class="md:col-span-3 text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 text-left block">Nombre del Concepto *</label>
                                        <TextInput id="nombre" type="text" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-900 focus:ring-[#0091DA]" v-model="form.nombre" required />
                                        <InputError class="mt-2 text-left" :message="form.errors.nombre" />
                                    </div>
                                    <div class="md:col-span-2 text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 text-left block">Marca</label>
                                        <TextInput id="marca" type="text" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-900 focus:ring-[#0091DA]" v-model="form.marca" />
                                        <InputError class="mt-2 text-left" :message="form.errors.marca" />
                                    </div>
                                    <div class="md:col-span-2 text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 text-left block">Modelo</label>
                                        <TextInput id="modelo" type="text" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-900 focus:ring-[#0091DA]" v-model="form.modelo" />
                                        <InputError class="mt-2 text-left" :message="form.errors.modelo" />
                                    </div>

                                    <div class="md:col-span-4 text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 text-left block">Descripción Técnica Detallada</label>
                                        <textarea id="descripcion" rows="2" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3 text-xs font-bold text-slate-900 focus:ring-[#0091DA] focus:border-[#0091DA] transition-all resize-none placeholder-slate-400" v-model="form.descripcion" placeholder="Especificaciones, dimensiones, materiales..."></textarea>
                                        <InputError class="mt-2 text-left" :message="form.errors.descripcion" />
                                    </div>
                                </div>
                            </div>
                    
                            <!-- SECCIÓN 2: COSTOS Y FISCAL -->
                            <div class="pt-2">
                                <h3 class="text-gray-900 font-black text-base mb-6 flex items-center gap-3 border-b border-gray-200 pb-4 text-left">
                                    <div class="bg-green-50 p-2 rounded-lg text-[#84BD00]"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg></div>
                                    Configuración Comercial y Fiscal
                                </h3>
                                
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <div class="text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 block text-left">Tipo *</label>
                                        <select id="tipo" v-model="form.tipo" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-900 focus:ring-[#84BD00] focus:border-[#84BD00] transition-all cursor-pointer appearance-none" required>
                                            <option value="producto">Producto Industrial</option>
                                            <option value="servicio">Servicio Profesional</option>
                                            <option value="software">Desarrollo Software</option>
                                        </select>
                                    </div>
                                    <div class="text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 block text-left">Precio Base (MXN) *</label>
                                        <div class="relative mt-1">
                                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-[10px] font-black">$</span>
                                            <TextInput id="precio_unitario" type="number" step="0.01" class="block w-full pl-8 pr-4 bg-gray-50 border-gray-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-950 focus:ring-[#84BD00]" v-model="form.precio_unitario" required />
                                        </div>
                                        <InputError class="mt-2" :message="form.errors.precio_unitario" />
                                    </div>
                                    <div class="text-left">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1 block text-left">Esquema de Impuesto *</label>
                                        <select id="tax_id" v-model="form.tax_id" class="mt-1 block w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-700 focus:ring-[#84BD00] focus:border-[#84BD00] transition-all cursor-pointer appearance-none">
                                            <option value="">Sin Impuesto Aplicable</option>
                                            <option v-for="tax in taxes" :key="tax.id" :value="tax.id">
                                                {{ tax.nombre }} ({{ tax.tasa }}%)
                                            </option>
                                        </select>
                                        <InputError class="mt-2" :message="form.errors.tax_id" />
                                    </div>

                                    <div class="md:col-span-3 grid grid-cols-1 md:grid-cols-2 gap-6 mt-2">
                                        <SatAutocomplete 
                                            v-model="form.sat_clave_prod_serv"
                                            label="Clave Producto/Servicio (SAT) *"
                                            placeholder="Código o nombre..."
                                            endpoint="api.sat.prodserv"
                                            required
                                        />
                                        <SatAutocomplete 
                                            v-model="form.sat_clave_unidad"
                                            label="Unidad de Medida (SAT) *"
                                            placeholder="H87, ACT, etc..."
                                            endpoint="api.sat.unidades"
                                            required
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- SECCIÓN 3: COMPLEMENTOS -->
                            <div class="pt-2">
                                <h3 class="text-gray-900 font-black text-base mb-6 flex items-center gap-3 border-b border-gray-200 pb-4 text-left">
                                    <div class="bg-gray-50 p-2 rounded-lg text-slate-500"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" /></svg></div>
                                    Notas Internas y Comentarios
                                </h3>
                                <textarea id="comentarios" rows="3" class="mt-1 block w-full bg-slate-50 border-gray-200 rounded-2xl px-4 py-3 text-xs font-bold text-slate-700 focus:ring-slate-400 focus:border-slate-400 transition-all resize-none placeholder-slate-400" v-model="form.comentarios" placeholder="Notas para el equipo de ventas o logística..."></textarea>
                                <InputError class="mt-2 text-left" :message="form.errors.comentarios" />
                            </div>

                            <div class="flex flex-col sm:flex-row justify-end gap-4 pt-10 border-t border-gray-200">
                                <Link :href="route('products.index')" class="w-full sm:w-auto">
                                    <AppButton variant="secondary" class="w-full flex justify-center py-3.5 px-8 font-black text-[10px] uppercase tracking-widest bg-gray-200 text-gray-600 hover:bg-gray-300">
                                        CANCELAR
                                    </AppButton>
                                </Link>
                                <AppButton type="submit" variant="primary" :disabled="form.processing" class="w-full sm:w-auto flex justify-center py-3.5 px-12 font-black text-[10px] uppercase tracking-widest shadow-xl shadow-blue-500/20">
                                    {{ form.processing ? 'ACTUALIZANDO...' : 'GUARDAR CAMBIOS' }}
                                </AppButton>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
</style>
