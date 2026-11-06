<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import AppSearchableSelect from '@/Components/AppSearchableSelect.vue';

const props = defineProps({
    clients: Array,
    series: Array,
    products: Array,
    taxes: Array,
    catalogs: Object
});

const form = useForm({
    client_id: '',
    serie_id: '',
    moneda: 'MXN',
    tipo_cambio: 1,
    terminos_pago: '',
    metodo_pago: 'PPD',
    forma_pago: '99',
    vendedor: '',
    notas: '',
    vencimiento: '',
    items: [
        { 
            product_id: '', 
            tax_id: '',
            nombre_item: '', 
            descripcion_item: '', 
            cantidad: 1, 
            precio_unitario: 0, 
            discount_percentage: 0,
            tax_amount: 0,
            subtotal: 0,
            total_con_tax: 0
        }
    ],
});

const addItem = () => {
    form.items.push({ 
        product_id: '', 
        tax_id: props.taxes.length > 0 ? props.taxes[0].id : '',
        nombre_item: '', 
        descripcion_item: '', 
        cantidad: 1, 
        precio_unitario: 0, 
        discount_percentage: 0,
        tax_amount: 0,
        subtotal: 0,
        total_con_tax: 0
    });
};

const removeItem = (index) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const onProductSelect = (index) => {
    const productId = form.items[index].product_id;
    const product = props.products.find(p => p.id === productId);
    if (product) {
        form.items[index].nombre_item = product.nombre;
        form.items[index].descripcion_item = product.descripcion;
        form.items[index].precio_unitario = product.precio_unitario;
    }
};

const calculateRow = (item) => {
    const baseSubtotal = Number(item.cantidad || 0) * Number(item.precio_unitario || 0);
    const discountAmount = baseSubtotal * (Number(item.discount_percentage || 0) / 100);
    const sub = baseSubtotal - discountAmount;
    
    item.subtotal = sub;
    
    let taxAmt = 0;
    if (item.tax_id) {
        const tax = props.taxes.find(t => t.id === item.tax_id);
        if (tax && !tax.exento) {
            taxAmt = sub * (tax.tasa / 100);
        }
    }
    item.tax_amount = taxAmt;
    item.total_con_tax = sub + taxAmt;
};

watch(() => form.items, (newItems) => {
    newItems.forEach(item => calculateRow(item));
}, { deep: true });

const totals = computed(() => {
    let sub = 0;
    let tax = 0;
    form.items.forEach(item => {
        sub += Number(item.subtotal || 0);
        tax += Number(item.tax_amount || 0);
    });
    return {
        subtotal: Number(sub.toFixed(2)),
        taxTotal: Number(tax.toFixed(2)),
        total: Number((sub + tax).toFixed(2))
    };
});

const submit = () => {
    if (!form.client_id) {
        alert('Por favor selecciona un cliente.');
        return;
    }
    if (!form.serie_id) {
        alert('Por favor selecciona una serie.');
        return;
    }
    if (!form.items || form.items.length === 0) {
        alert('Debes agregar al menos una partida a la cotización.');
        return;
    }
    for (let i = 0; i < form.items.length; i++) {
        const item = form.items[i];
        if (!item.nombre_item || !String(item.nombre_item).trim()) {
            alert(`Por favor ingresa el nombre para la partida #${i + 1}.`);
            return;
        }
        // Si el concepto supera 255 caracteres, mover automáticamente el exceso a la descripción
        if (item.nombre_item.length > 255) {
            const raw = item.nombre_item;
            item.nombre_item = raw.substring(0, 250);
            item.descripcion_item = (raw.substring(250) + (item.descripcion_item ? '\n' + item.descripcion_item : '')).trim();
        }
        if (!item.cantidad || Number(item.cantidad) <= 0) {
            alert(`Por favor ingresa una cantidad válida en la partida #${i + 1}.`);
            return;
        }
        if (item.precio_unitario === null || item.precio_unitario === undefined || item.precio_unitario === '') {
            alert(`Por favor ingresa el precio unitario en la partida #${i + 1}.`);
            return;
        }
    }
    form.post(route('quotations.store'), {
        onError: (errors) => {
            const errorList = Object.values(errors);
            if (errorList.length > 0) {
                alert('No se pudo guardar la cotización:\n\n• ' + errorList.join('\n• '));
            }
        }
    });
};

onMounted(() => {
    if (props.series.length > 0) form.serie_id = props.series[0].id;
    if (props.taxes.length > 0 && form.items[0]) form.items[0].tax_id = props.taxes[0].id;
});
</script>

<template>
    <Head title="Generar Cotización" />

    <AuthenticatedLayout>
        <div class="space-y-6 max-w-7xl mx-auto">
            <!-- Header TailAdmin -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Link :href="route('quotations.index')" class="p-2 hover:bg-gray-100 rounded-lg transition-colors border border-gray-200 bg-white shadow-theme-xs">
                        <svg class="w-5 h-5 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Link>
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Nueva Cotización</h1>
                        <p class="text-sm text-gray-500 mt-0.5">Genera una oferta comercial con control secuencial y partidas.</p>
                    </div>
                </div>
                <Link :href="route('quotations.index')" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                    Cancelar
                </Link>
            </div>

            <form novalidate @submit.prevent="submit" class="space-y-6">
                <!-- Resumen de Errores de Validación -->
                <div v-if="form.hasErrors" class="rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-700 space-y-1">
                    <div class="font-bold flex items-center gap-1.5 text-sm text-red-800">
                        <svg class="size-4 text-red-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span>No se pudo guardar la cotización. Corrige los siguientes puntos:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 ps-1">
                        <li v-for="(error, key) in form.errors" :key="key">{{ error }}</li>
                    </ul>
                </div>
                <!-- Tarjeta 1: Cliente y Moneda -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="border-b border-gray-100 pb-3 mb-5">
                        <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                            <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            Datos del Cliente y Divisa
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <div class="lg:col-span-6 space-y-2">
                            <AppSearchableSelect 
                                label="Cliente Receptor *"
                                v-model="form.client_id"
                                :options="clients"
                                labelProp="razon_social"
                                valueProp="id"
                                placeholder="Busca empresa o RFC..."
                                :searchColumns="[{ label: 'Razón Social', key: 'razon_social' }, { label: 'RFC', key: 'rfc' }]"
                                modalTitle="Buscador de Clientes"
                                required
                            />
                            <div class="pt-1">
                                <Link :href="route('clients.create')" class="text-xs font-medium text-[#465FFF] hover:underline inline-flex items-center gap-1">
                                    + Registrar nuevo cliente
                                </Link>
                            </div>
                        </div>

                        <div class="lg:col-span-3">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Moneda Base</label>
                            <select v-model="form.moneda" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" required>
                                <option v-for="m in catalogs.monedas" :key="m.id" :value="m.id">[{{ m.id }}] {{ m.texto }}</option>
                            </select>
                        </div>

                        <div class="lg:col-span-3">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Tipo de Cambio</label>
                            <input type="number" step="0.0001" v-model="form.tipo_cambio" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" placeholder="1.0000" />
                        </div>
                    </div>
                </div>

                <!-- Tarjeta 2: Folio y Vencimiento -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="border-b border-gray-100 pb-3 mb-5">
                        <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                            <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                            </svg>
                            Serie y Vigencia
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Serie de Cotización *</label>
                            <select v-model="form.serie_id" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" required>
                                <option v-for="s in series" :key="s.id" :value="s.id">{{ s.nombre }} [ {{ s.prefijo }} ]</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Fecha de Vencimiento</label>
                            <input type="date" v-model="form.vencimiento" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" />
                        </div>
                    </div>
                </div>

                <!-- Tarjeta 3: Partidas -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="border-b border-gray-100 pb-3 mb-5 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                </svg>
                                Conceptos y Partidas
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">Agrega y desglosa los productos o servicios.</p>
                        </div>
                        <button type="button" @click="addItem" class="inline-flex items-center gap-1.5 rounded-lg bg-[#465FFF] px-3.5 py-2 text-xs font-medium text-white shadow-theme-xs hover:bg-[#3641F5]">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                            Añadir Partida
                        </button>
                    </div>

                    <!-- Desktop Table -->
                    <div class="hidden lg:block overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50/75 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                <tr>
                                    <th class="px-3 py-3 w-10 text-center">#</th>
                                    <th class="px-3 py-3 min-w-[280px]">Concepto / Descripción</th>
                                    <th class="px-3 py-3 w-24 text-center">Cant.</th>
                                    <th class="px-3 py-3 w-32">P. Unitario</th>
                                    <th class="px-3 py-3 w-24">Desc. %</th>
                                    <th class="px-3 py-3 w-36">Impuesto</th>
                                    <th class="px-3 py-3 w-32 text-right">Importe</th>
                                    <th class="px-3 py-3 w-12 text-center"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="(item, index) in form.items" :key="index" class="hover:bg-gray-50/50">
                                    <td class="px-3 py-4 text-center text-xs font-medium text-gray-400">
                                        {{ index + 1 }}
                                    </td>
                                    <td class="px-3 py-4 space-y-2">
                                        <AppSearchableSelect 
                                            v-model="item.product_id"
                                            :options="products"
                                            labelProp="nombre"
                                            valueProp="id"
                                            placeholder="Buscar en catálogo..."
                                            :searchColumns="[{ label: 'Nombre', key: 'nombre' }, { label: 'Descripción', key: 'descripcion' }]"
                                            modalTitle="Catálogo de Productos"
                                            @change="onProductSelect(index)"
                                        />
                                        <input v-model="item.nombre_item" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-xs font-medium text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" placeholder="Título o concepto breve de la partida..." />
                                        <textarea v-model="item.descripcion_item" rows="2" class="w-full rounded-lg border border-gray-300 bg-transparent p-2.5 text-xs text-gray-600 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" placeholder="Descripción detallada, especificaciones técnicas, alcances..."></textarea>
                                    </td>
                                    <td class="px-3 py-4">
                                        <input type="number" step="0.01" v-model="item.cantidad" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-2 py-2 text-center text-xs font-medium text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" min="0.01" />
                                    </td>
                                    <td class="px-3 py-4">
                                        <div class="relative">
                                            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs">$</span>
                                            <input type="number" step="0.01" v-model="item.precio_unitario" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent pl-6 pr-2 py-2 text-right text-xs font-medium text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" />
                                        </div>
                                    </td>
                                    <td class="px-3 py-4">
                                        <input type="number" step="0.01" v-model="item.discount_percentage" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-2 py-2 text-center text-xs font-medium text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" min="0" max="100" />
                                    </td>
                                    <td class="px-3 py-4">
                                        <select v-model="item.tax_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-2 py-2 text-xs font-medium text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10">
                                            <option value="">Sin IVA</option>
                                            <option v-for="t in taxes" :key="t.id" :value="t.id">{{ t.clave }} [ {{ t.exento ? 'EXENTO' : t.tasa + '%' }} ]</option>
                                        </select>
                                    </td>
                                    <td class="px-3 py-4 text-right">
                                        <div class="text-xs font-semibold text-gray-900">${{ item.subtotal.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</div>
                                        <div v-if="item.tax_amount > 0" class="text-[10px] text-gray-400 font-medium">+${{ item.tax_amount.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }} IVA</div>
                                    </td>
                                    <td class="px-3 py-4 text-center">
                                        <button type="button" @click="removeItem(index)" class="text-gray-400 hover:text-[#F04438] disabled:opacity-0" :disabled="form.items.length === 1" title="Eliminar partida">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Cards View for Partidas -->
                    <div class="lg:hidden space-y-4">
                        <div 
                            v-for="(item, index) in form.items" 
                            :key="index"
                            class="rounded-xl border border-gray-200 bg-gray-50/50 p-4 space-y-3.5"
                        >
                            <div class="flex items-center justify-between border-b border-gray-200/75 pb-2.5">
                                <span class="inline-flex items-center justify-center size-6 rounded-full bg-[#ECF3FF] text-xs font-bold text-[#465FFF]">
                                    {{ index + 1 }}
                                </span>
                                <button 
                                    type="button" 
                                    @click="removeItem(index)" 
                                    class="text-gray-400 hover:text-[#F04438] p-1 disabled:opacity-0" 
                                    :disabled="form.items.length === 1"
                                    title="Eliminar partida"
                                >
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-xs font-semibold text-gray-500 uppercase">Producto o Servicio</label>
                                <AppSearchableSelect 
                                    v-model="item.product_id"
                                    :options="products"
                                    labelProp="nombre"
                                    valueProp="id"
                                    placeholder="Buscar en catálogo..."
                                    :searchColumns="[{ label: 'Nombre', key: 'nombre' }, { label: 'Descripción', key: 'descripcion' }]"
                                    modalTitle="Catálogo de Productos"
                                    @change="onProductSelect(index)"
                                />
                                <input 
                                    v-model="item.nombre_item" 
                                    class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" 
                                    placeholder="Título o concepto breve de la partida..." 
                                />
                                <textarea 
                                    v-model="item.descripcion_item" 
                                    rows="2" 
                                    class="w-full rounded-lg border border-gray-300 bg-white p-2.5 text-xs text-gray-600 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" 
                                    placeholder="Descripción detallada, especificaciones técnicas, alcances..."
                                ></textarea>
                            </div>

                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-[11px] font-semibold text-gray-500 mb-1">Cant.</label>
                                    <input 
                                        type="number" 
                                        step="0.01" 
                                        v-model="item.cantidad" 
                                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-2 py-2 text-center text-xs font-semibold text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" 
                                        min="0.01" 
                                    />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-gray-500 mb-1">Precio U.</label>
                                    <div class="relative">
                                        <span class="absolute left-2 top-1/2 -translate-y-1/2 text-gray-400 text-xs">$</span>
                                        <input 
                                            type="number" 
                                            step="0.01" 
                                            v-model="item.precio_unitario" 
                                            class="h-10 w-full rounded-lg border border-gray-300 bg-white pl-5 pr-2 py-2 text-right text-xs font-semibold text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" 
                                        />
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-gray-500 mb-1">Desc. %</label>
                                    <input 
                                        type="number" 
                                        step="0.01" 
                                        v-model="item.discount_percentage" 
                                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-2 py-2 text-center text-xs font-semibold text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" 
                                        min="0" 
                                        max="100" 
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 items-end pt-1">
                                <div>
                                    <label class="block text-[11px] font-semibold text-gray-500 mb-1">Impuesto (IVA)</label>
                                    <select 
                                        v-model="item.tax_id" 
                                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-2 py-2 text-xs font-medium text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10"
                                    >
                                        <option value="">Sin IVA</option>
                                        <option v-for="t in taxes" :key="t.id" :value="t.id">{{ t.clave }} [{{ t.exento ? 'EX' : t.tasa + '%' }}]</option>
                                    </select>
                                </div>
                                <div class="text-right">
                                    <span class="block text-[11px] font-semibold text-gray-400 uppercase">Subtotal</span>
                                    <div class="text-sm font-bold text-gray-900">${{ (item.subtotal || 0).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</div>
                                    <div v-if="item.tax_amount > 0" class="text-[10px] text-gray-500 font-medium">+${{ (item.tax_amount || 0).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }} IVA</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tarjeta 4: Notas y Resumen de Totales -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-7 rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                        <div class="border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-base font-semibold text-gray-800">Notas y Condiciones Comerciales</h3>
                        </div>
                        <textarea v-model="form.notas" rows="5" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" placeholder="Especificar vigencia de precios, tiempos de entrega o datos bancarios para depósito..."></textarea>
                        <p class="text-xs text-gray-400 mt-2">Aparece al pie del documento PDF generado.</p>
                    </div>

                    <div class="lg:col-span-5 rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs flex flex-col justify-between">
                        <div>
                            <div class="border-b border-gray-100 pb-3 mb-4">
                                <h3 class="text-base font-semibold text-gray-800">Resumen Económico</h3>
                            </div>
                            <dl class="space-y-3 text-sm">
                                <div class="flex justify-between items-center text-gray-600">
                                    <dt>Subtotal</dt>
                                    <dd class="font-medium text-gray-800">${{ totals.subtotal.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</dd>
                                </div>
                                <div class="flex justify-between items-center text-gray-600">
                                    <dt>Impuestos Trasladados</dt>
                                    <dd class="font-medium text-gray-800">+${{ totals.taxTotal.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</dd>
                                </div>
                                <div class="pt-3 border-t border-gray-100 flex justify-between items-baseline">
                                    <dt class="text-base font-bold text-gray-900">Total</dt>
                                    <dd class="text-2xl font-bold text-[#465FFF]">${{ totals.total.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }} <span class="text-xs text-gray-500 font-medium">{{ form.moneda }}</span></dd>
                                </div>
                            </dl>
                        </div>

                        <div class="flex justify-end gap-3 pt-6 border-t border-gray-100 mt-6">
                            <Link :href="route('quotations.index')" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                                Descartar
                            </Link>
                            <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-6 py-2.5 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50">
                                {{ form.processing ? 'Guardando...' : 'Emitir Cotización' }}
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
