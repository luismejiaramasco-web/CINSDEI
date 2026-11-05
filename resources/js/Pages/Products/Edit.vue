<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import SatAutocomplete from '@/Components/SatAutocomplete.vue';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';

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
    <Head :title="'Editar: ' + product.nombre" />

    <AuthenticatedLayout>
        <div class="space-y-6 max-w-4xl mx-auto">
            <!-- Header TailAdmin -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Link :href="route('products.index')" class="p-2 hover:bg-gray-100 rounded-lg transition-colors border border-gray-200 bg-white shadow-theme-xs">
                        <svg class="w-5 h-5 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Link>
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Editar Producto / Servicio</h1>
                        <p class="text-sm text-gray-500 mt-0.5">Modificando: {{ product.nombre }}</p>
                    </div>
                </div>
                <Link :href="route('products.index')" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                    Cancelar
                </Link>
            </div>

            <!-- Form Card TailAdmin -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                <form @submit.prevent="submit" class="space-y-6">
                    
                    <!-- Ficha Técnica -->
                    <div>
                        <div class="border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                                Ficha Técnica Actualizada
                            </h3>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Código / SKU</label>
                                <TextInput id="codigo" type="text" class="w-full" v-model="form.codigo" placeholder="ID-001" />
                                <InputError class="mt-1" :message="form.errors.codigo" />
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Nombre del Concepto *</label>
                                <TextInput id="nombre" type="text" class="w-full" v-model="form.nombre" required placeholder="Nombre descriptivo principal" />
                                <InputError class="mt-1" :message="form.errors.nombre" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Marca</label>
                                <TextInput id="marca" type="text" class="w-full" v-model="form.marca" placeholder="Fabricante" />
                                <InputError class="mt-1" :message="form.errors.marca" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Modelo</label>
                                <TextInput id="modelo" type="text" class="w-full" v-model="form.modelo" placeholder="Versión / Serie" />
                                <InputError class="mt-1" :message="form.errors.modelo" />
                            </div>
                            <div class="md:col-span-4">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Descripción Detallada</label>
                                <textarea id="descripcion" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" v-model="form.descripcion" placeholder="Especificaciones, dimensiones, materiales..."></textarea>
                                <InputError class="mt-1" :message="form.errors.descripcion" />
                            </div>
                        </div>
                    </div>

                    <!-- Configuración Comercial y Fiscal -->
                    <div class="pt-2">
                        <div class="border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#12B76A]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Configuración Comercial y Fiscal
                            </h3>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Tipo *</label>
                                <select id="tipo" v-model="form.tipo" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" required>
                                    <option value="producto">Producto Industrial</option>
                                    <option value="servicio">Servicio Profesional</option>
                                    <option value="software">Desarrollo Software</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Precio Base (MXN) *</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm font-medium">$</span>
                                    <TextInput id="precio_unitario" type="number" step="0.01" class="w-full pl-7" v-model="form.precio_unitario" required />
                                </div>
                                <InputError class="mt-1" :message="form.errors.precio_unitario" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Impuesto Aplicable</label>
                                <select id="tax_id" v-model="form.tax_id" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10">
                                    <option value="">Sin Impuesto Aplicable</option>
                                    <option v-for="tax in taxes" :key="tax.id" :value="tax.id">
                                        {{ tax.nombre }} ({{ tax.tasa }}%)
                                    </option>
                                </select>
                                <InputError class="mt-1" :message="form.errors.tax_id" />
                            </div>

                            <div class="md:col-span-3 grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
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

                    <!-- Notas Internas -->
                    <div class="pt-2">
                        <div class="border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                </svg>
                                Notas Internas
                            </h3>
                        </div>
                        <textarea id="comentarios" rows="3" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" v-model="form.comentarios" placeholder="Notas para el equipo de ventas o logística..."></textarea>
                        <InputError class="mt-1" :message="form.errors.comentarios" />
                    </div>

                    <!-- Botones de Acción -->
                    <div class="flex justify-end gap-3 pt-6 border-t border-gray-100">
                        <Link :href="route('products.index')" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                            Cancelar
                        </Link>
                        <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-6 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50">
                            {{ form.processing ? 'Guardando...' : 'Actualizar Producto' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
