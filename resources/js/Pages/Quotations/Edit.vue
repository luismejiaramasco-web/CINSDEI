<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import AppButton from '@/Components/AppButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    quotation: Object,
    clients: Array,
    series: Array,
    products: Array,
    taxes: Array,
    catalogs: Object
});

const form = useForm({
    client_id: props.quotation.client_id,
    moneda: props.quotation.moneda,
    tipo_cambio: props.quotation.tipo_cambio,
    terminos_pago: props.quotation.terminos_pago,
    metodo_pago: props.quotation.metodo_pago,
    forma_pago: props.quotation.forma_pago,
    vendedor: props.quotation.vendedor,
    notas: props.quotation.notas,
    vencimiento: props.quotation.vencimiento,
    items: props.quotation.items.map(item => ({
        product_id: item.product_id,
        tax_id: item.tax_id,
        nombre_item: item.nombre_item,
        descripcion_item: item.descripcion_item,
        cantidad: item.cantidad,
        precio_unitario: item.precio_unitario,
        discount_percentage: item.discount_percentage || 0,
        tax_amount: item.tax_amount,
        subtotal: item.subtotal,
        total_con_tax: item.total_con_tax
    })),
});

// === LÓGICA DE PARTIDAS ===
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

// === CÁLCULOS EN TIEMPO REAL ===
const calculateRow = (item) => {
    const baseSubtotal = Number(item.cantidad || 0) * Number(item.precio_unitario || 0);
    const discountAmount = baseSubtotal * (Number(item.discount_percentage || 0) / 100);
    const sub = baseSubtotal - discountAmount;
    
    item.subtotal = Number(sub.toFixed(2));
    
    let taxAmt = 0;
    if (item.tax_id) {
        const tax = props.taxes.find(t => t.id === item.tax_id);
        if (tax && !tax.exento) {
            taxAmt = sub * (Number(tax.tasa || 0) / 100);
        }
    }
    item.tax_amount = Number(taxAmt.toFixed(2));
    item.total_con_tax = Number((sub + taxAmt).toFixed(2));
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
    form.put(route('quotations.update', props.quotation.id));
};
</script>

<template>
    <Head title="Editar Cotización" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-slate-50 pb-20 font-sans transition-colors duration-300">
            <!-- Header Sticky o Barra de Acciones -->
            <div class="bg-white border-b border-gray-200 sticky top-0 z-[45] shadow-sm px-6 py-5 transition-colors">
                <div class="max-w-[1600px] mx-auto flex justify-between items-center">
                    <div class="flex items-center gap-4">
                        <Link :href="route('quotations.index')" class="p-2 hover:bg-gray-100 rounded-full transition-all mr-2">
                            <svg class="w-6 h-6 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" /></svg>
                        </Link>
                        <div class="flex items-center gap-3">
                            <div class="w-1.5 h-8 bg-blue-600 rounded-full shadow-[0_0_10px_rgba(0,145,218,0.3)]"></div>
                            <div>
                                <h1 class="text-xl font-black text-slate-950 tracking-tight">Editar Cotización</h1>
                                <p class="text-[10px] font-black text-slate-500 tracking-widest leading-tight">Actualizando cotización {{ quotation.serie.prefijo }}{{ quotation.folio }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <Link :href="route('quotations.index')" class="hidden sm:block">
                            <button class="px-6 py-2.5 rounded-xl border-2 border-gray-100 text-xs font-black text-gray-400 hover:border-gray-300 hover:text-gray-600 transition-all tracking-widest">Descartar</button>
                        </Link>
                        <AppButton 
                            @click="submit" 
                            :disabled="form.processing"
                            variant="primary"
                            class="px-10 py-3.5 bg-[#0091DA] text-white rounded-xl text-xs font-black tracking-widest shadow-xl shadow-blue-500/10 hover:bg-[#007bb8] transition-all transform active:scale-95 disabled:opacity-50"
                        >
                            {{ form.processing ? 'Guardando...' : 'Actualizar Cotización' }}
                        </AppButton>
                    </div>
                </div>
            </div>

            <div class="max-w-[1600px] mx-auto px-6 mt-10">
                <form @submit.prevent="submit" class="space-y-10 animate-fade-in">
                    
                    <!-- SECCIÓN 1: DATOS GENERALES -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden transition-all">
                        <div class="h-1.5 w-full bg-gradient-to-r from-[#0091DA] via-sky-500 to-[#84BD00]"></div>
                        <div class="p-8 sm:p-10">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
                                
                                <!-- COL 1: CLIENTE -->
                                <div class="space-y-6">
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-[#0091DA] uppercase tracking-widest ml-1">Cliente Receptor *</label>
                                        <div class="flex gap-2">
                                            <div class="relative flex-1 group">
                                                <select v-model="form.client_id" class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3.5 text-sm font-black text-slate-900 focus:ring-4 focus:ring-blue-100 focus:border-[#0091DA] transition-all appearance-none" required>
                                                    <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.razon_social }}</option>
                                                </select>
                                                <div class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400 group-hover:text-[#0091DA] transition-colors">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" /></svg>
                                                </div>
                                            </div>
                                            <Link :href="route('clients.create')" class="p-3.5 bg-blue-50 text-[#0091DA] rounded-xl hover:bg-[#0091DA] hover:text-white transition-all border border-blue-100 shadow-sm shrink-0">
                                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" /></svg>
                                            </Link>
                                        </div>
                                        <InputError :message="form.errors.client_id" />
                                    </div>

                                    <div class="grid grid-cols-2 gap-5">
                                        <div class="space-y-2">
                                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Divisa *</label>
                                            <select v-model="form.moneda" class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3.5 text-sm font-black text-slate-900 focus:ring-[#0091DA] appearance-none transition-all" required>
                                                <option v-for="m in catalogs.monedas" :key="m.id" :value="m.id">[{{ m.id }}] {{ m.texto }}</option>
                                            </select>
                                        </div>
                                        <div class="space-y-2">
                                            <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">T.C.</label>
                                            <input type="number" step="0.0001" v-model="form.tipo_cambio" class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3.5 text-sm font-black text-slate-900 focus:ring-[#0091DA] transition-all" placeholder="1.0000">
                                        </div>
                                    </div>
                                </div>

                                <!-- COL 2: SERIE Y FOLIO -->
                                <div class="space-y-6">
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Configuración de Serie (Solo lectura en edición)</label>
                                        <div class="w-full bg-gray-100 border-gray-200 rounded-xl px-4 py-3.5 text-sm font-black text-slate-500 flex items-center gap-2 cursor-not-allowed">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                            {{ quotation.serie.nombre }} (ID: {{ quotation.serie.prefijo }})
                                        </div>
                                    </div>
                                    <div class="p-5 bg-slate-50 rounded-2xl border border-dashed border-slate-200 transition-colors">
                                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-2">Vendedor Ejecutivo</p>
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-full bg-[#0091DA] flex items-center justify-center text-white font-black text-xs">
                                                {{ (quotation.vendedor || 'S').charAt(0) }}
                                            </div>
                                            <p class="text-xs font-black text-slate-700 truncate uppercase">{{ quotation.vendedor || 'Sin Vendedor' }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- COL 3: FECHAS -->
                                <div class="space-y-6">
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Control de Vencimiento *</label>
                                        <input type="date" v-model="form.vencimiento" class="w-full bg-gray-50 border-gray-200 rounded-xl px-4 py-3.5 text-sm font-black text-slate-900 focus:ring-[#84BD00] focus:border-[#84BD00] transition-all">
                                    </div>
                                    <div class="p-5 bg-blue-50/50 rounded-2xl border border-blue-100 transition-colors">
                                        <div class="flex items-center gap-2 mb-2">
                                            <svg class="w-4 h-4 text-[#0091DA]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                            <p class="text-[10px] font-black text-[#0091DA] uppercase tracking-widest">Protocolo Comercial</p>
                                        </div>
                                        <p class="text-[11px] text-slate-600 leading-relaxed font-bold uppercase">Este documento tiene validez oficial bajo las normas fiscales vigentes (CFDI 4.0).</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                                       <!-- SECCIÓN 2: PARTIDAS -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden transition-all industrial-shadow">
                        <!-- DESKTOP TABLE -->
                        <div class="hidden lg:block overflow-x-auto">
                            <table class="w-full text-left min-w-[1000px]">
                                <thead>
                                    <tr class="bg-slate-50 text-slate-500 uppercase text-[9px] font-black tracking-[0.2em] border-b border-gray-200">
                                        <th class="px-6 py-6 w-16 text-center">Acc.</th>
                                        <th class="px-4 py-6 min-w-[350px]">Producto / Especificación Técnica</th>
                                        <th class="px-4 py-6 w-24 text-center">Cant.</th>
                                        <th class="px-4 py-6 w-36">P. Unitario</th>
                                        <th class="px-4 py-6 w-28 text-center">Desc. %</th>
                                        <th class="px-4 py-6 w-44">Impuestos</th>
                                        <th class="px-6 py-6 w-44 text-right underline underline-offset-8 decoration-[#0091DA]">Importe</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="(item, index) in form.items" :key="index" class="group transition-all hover:bg-slate-50/50">
                                        <td class="px-6 py-8 text-center">
                                            <button type="button" @click="removeItem(index)" class="text-slate-300 hover:text-red-600 transition-all transform hover:scale-125 disabled:opacity-0" :disabled="form.items.length === 1">
                                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                            </button>
                                        </td>
                                        <td class="px-4 py-8">
                                        <div class="space-y-4">
                                            <AppSearchableSelect 
                                                v-model="item.product_id"
                                                :options="products"
                                                labelProp="nombre"
                                                valueProp="id"
                                                placeholder="[ Buscar en catálogo maestro ]"
                                                :searchColumns="[{ label: 'Nombre', key: 'nombre' }, { label: 'Descripción', key: 'descripcion' }]"
                                                modalTitle="Catálogo de Productos"
                                                @change="onProductSelect(index)"
                                            />
                                            <div class="space-y-2">
                                                <input v-model="item.nombre_item" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-black text-slate-900 focus:ring-2 focus:ring-[#0091DA]/10 focus:border-[#0091DA] placeholder-slate-400 uppercase transition-all shadow-sm" placeholder="NOMBRE DEL PRODUCTO EN PDF..." required />
                                                <textarea v-model="item.descripcion_item" rows="4" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-[10px] text-slate-600 font-bold focus:ring-2 focus:ring-[#0091DA]/10 focus:border-[#0091DA] placeholder-slate-400 resize-none italic shadow-sm leading-relaxed" placeholder="Ingrese las especificaciones técnicas completas aquí..."></textarea>
                                            </div>
                                        </div>
                                        </td>
                                        <td class="px-4 py-8">
                                            <input type="number" step="0.01" v-model="item.cantidad" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 text-center text-xs font-black text-slate-950 focus:ring-2 focus:ring-[#0091DA]/10 focus:border-[#0091DA] shadow-sm transition-all" min="0.01" required />
                                        </td>
                                        <td class="px-4 py-8">
                                            <div class="relative group">
                                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[#84BD00] text-[10px] font-black">$</span>
                                                <input type="number" step="0.01" v-model="item.precio_unitario" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 pl-8 pr-4 text-xs font-black text-slate-950 focus:ring-2 focus:ring-[#0091DA]/10 focus:border-[#0091DA] shadow-sm transition-all text-right" required />
                                            </div>
                                        </td>
                                        <td class="px-4 py-8 text-center" v-on:click.stop>
                                            <input type="number" step="0.01" v-model="item.discount_percentage" class="w-full bg-[#E30613]/5 border border-[#E30613]/20 rounded-xl py-3 text-center text-xs font-black text-[#E30613] focus:ring-2 focus:ring-[#E30613]/10 focus:border-[#E30613] shadow-sm transition-all" min="0" max="100" />
                                        </td>
                                        <td class="px-4 py-8">
                                            <select v-model="item.tax_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-3 px-3 text-[10px] font-black text-slate-600 focus:ring-2 focus:ring-[#0091DA]/10 focus:border-[#0091DA] uppercase shadow-sm appearance-none transition-all">
                                                <option value="">SIN IVA</option>
                                                <option v-for="t in taxes" :key="t.id" :value="t.id">{{ t.clave }} [ {{ t.exento ? 'EXENTO' : t.tasa + '%' }} ]</option>
                                            </select>
                                        </td>
                                        <td class="px-6 py-8 text-right">
                                            <div class="text-sm font-black text-slate-950 tracking-tighter">${{ item.subtotal.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</div>
                                            <div v-if="item.tax_amount > 0" class="text-[8px] font-black text-[#0091DA] uppercase mt-1 tracking-widest">+{{ item.tax_amount.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }} I.V.A.</div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- MOBILE CARDS -->
                        <div class="lg:hidden p-4 space-y-6 bg-slate-50/30">
                            <div v-for="(item, index) in form.items" :key="index" class="bg-white rounded-[2rem] border border-slate-100 p-6 space-y-6 shadow-sm relative overflow-hidden active:shadow-md transition-all">
                                <div class="absolute top-0 right-0 p-4">
                                    <button type="button" @click="removeItem(index)" class="p-3 bg-red-50 text-red-500 rounded-xl active:scale-90 transition-all disabled:opacity-0" :disabled="form.items.length === 1">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                    </button>
                                </div>

                                <div class="space-y-4 pr-12">
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Partida #{{ index + 1 }}</p>
                                    <AppSearchableSelect 
                                        v-model="item.product_id"
                                        :options="products"
                                        labelProp="nombre"
                                        valueProp="id"
                                        placeholder="Seleccionar Item"
                                        :searchColumns="[{ label: 'Nombre', key: 'nombre' }, { label: 'Descripción', key: 'descripcion' }]"
                                        modalTitle="Buscar Producto"
                                        @change="onProductSelect(index)"
                                    />
                                    <input v-model="item.nombre_item" class="w-full bg-slate-50 border-none rounded-xl px-4 py-3 text-xs font-black text-slate-900 focus:ring-2 focus:ring-[#0091DA] uppercase transition-all" placeholder="Nombre en PDF" required />
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div class="space-y-1.5">
                                        <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest ml-1">Cantidad</label>
                                        <input type="number" step="0.01" v-model="item.cantidad" class="w-full bg-slate-50 border-none rounded-xl py-3 text-center text-xs font-black text-slate-900 focus:ring-2 focus:ring-[#0091DA]" required />
                                    </div>
                                    <div class="space-y-1.5">
                                        <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest ml-1">P. Unitario</label>
                                        <div class="relative">
                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[#84BD00] text-[10px] font-black">$</span>
                                            <input type="number" step="0.01" v-model="item.precio_unitario" class="w-full bg-slate-50 border-none rounded-xl py-3 pl-7 pr-3 text-xs font-black text-slate-900 focus:ring-2 focus:ring-[#0091DA]" required />
                                        </div>
                                    </div>
                                    <div class="space-y-1.5">
                                        <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest ml-1">Descuento %</label>
                                        <input type="number" step="0.01" v-model="item.discount_percentage" class="w-full bg-slate-50 border-none rounded-xl py-3 text-center text-xs font-black text-red-600 focus:ring-2 focus:ring-red-500" min="0" max="100" />
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest ml-1">Impuesto Aplicable</label>
                                    <select v-model="item.tax_id" class="w-full bg-slate-50 border-none rounded-xl py-3 px-4 text-[10px] font-black text-slate-600 focus:ring-2 focus:ring-[#0091DA] uppercase">
                                        <option value="">SIN IVA</option>
                                        <option v-for="t in taxes" :key="t.id" :value="t.id">{{ t.clave }} [ {{ t.exento ? 'EXENTO' : t.tasa + '%' }} ]</option>
                                    </select>
                                </div>

                                <div class="pt-4 border-t border-slate-50 flex justify-between items-end">
                                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Subtotal Partida</span>
                                    <div class="text-right">
                                        <div class="text-lg font-black text-slate-950 tracking-tighter">${{ item.subtotal.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</div>
                                        <div v-if="item.tax_amount > 0" class="text-[8px] font-black text-[#0091DA] uppercase tracking-widest">+${{ item.tax_amount.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }} IVA</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-6 bg-slate-50/50 border-t border-slate-100 flex justify-center transition-colors">
                            <button type="button" @click="addItem" class="flex items-center gap-3 text-[10px] font-black text-[#0091DA] uppercase tracking-widest group px-10 py-4 rounded-[2rem] hover:bg-[#0091DA] hover:text-white transition-all border-2 border-dashed border-blue-200 bg-white shadow-sm active:scale-95">
                                <svg class="w-5 h-5 group-hover:rotate-180 transition-transform duration-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                                Añadir Nuevo Concepto
                            </button>
                        </div>
                    </div>

                    <!-- SECCIÓN 3: NOTAS Y TOTALES -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-start">
                        <!-- NOTAS -->
                        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-8 sm:p-10 space-y-6 transition-all">
                            <div class="flex items-center gap-3">
                                <div class="p-2 bg-yellow-50 rounded-lg text-[#FFC20E]">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" /></svg>
                                </div>
                                <h3 class="text-xs font-black text-slate-950 uppercase tracking-widest">Condiciones Comerciales y Notas</h3>
                            </div>
                            <textarea v-model="form.notas" rows="5" class="w-full bg-gray-50 border-gray-200 rounded-2xl p-5 text-sm font-bold text-slate-900 focus:ring-4 focus:ring-yellow-500/10 focus:border-[#FFC20E] transition-all placeholder-slate-400" placeholder="Ej: Vigencia de precios, Tiempos de entrega, Datos bancarios, etc..."></textarea>
                            <div class="flex items-center gap-2 p-3 bg-slate-50 rounded-xl">
                                <span class="w-2 h-2 rounded-full bg-slate-300"></span>
                                <p class="text-[9px] text-slate-400 font-black uppercase tracking-[0.2em]">Visibles al pie del documento PDF</p>
                            </div>
                        </div>

                        <!-- TOTALES -->
                        <div class="bg-white rounded-2xl shadow-xl border border-gray-200 p-8 sm:p-10 transition-all border-l-8 border-l-[#0091DA]">
                            <div class="space-y-6">
                                <div class="flex justify-between items-center text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]">
                                    <span>SUBTOTAL BRUTO</span>
                                    <span class="text-slate-950 text-sm transition-colors">${{ totals.subtotal.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                                </div>
                                <div class="flex justify-between items-center text-[10px] font-black text-[#0091DA] uppercase tracking-[0.2em]">
                                    <span>(-) RET / (+) TRASLADOS</span>
                                    <span class="text-sm">+${{ totals.taxTotal.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                                </div>
                                
                                <div class="pt-8 mt-4 border-t border-slate-100 flex justify-between items-center transition-colors">
                                    <div>
                                        <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-1">INVERSIÓN TOTAL</h4>
                                        <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded bg-[#0091DA]/10 text-[#0091DA] text-[10px] font-black uppercase tracking-tighter">
                                            {{ form.moneda }} - DIVISA OFICIAL
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-4xl font-black text-slate-950 tracking-tighter shadow-sky-500/20 transition-colors">
                                            ${{ totals.total.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BOTÓN MÓVIL EXPANSIBLE -->
                    <div class="lg:hidden flex flex-col gap-4 sticky bottom-6 z-[45]">
                        <AppButton 
                            @click="submit" 
                            :disabled="form.processing"
                            variant="primary"
                            class="w-full py-5 rounded-3xl bg-[#0091DA] text-white text-base font-black uppercase tracking-widest shadow-2xl shadow-blue-500/40"
                        >
                            {{ form.processing ? 'PROCESANDO...' : 'ACTUALIZAR COTIZACIÓN' }}
                        </AppButton>
                    </div>

                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

/* Chrome, Safari, Edge, Opera */
input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  appearance: none;
  margin: 0;
}

/* Firefox */
input[type=number] {
  -moz-appearance: textfield;
  appearance: textfield;
}

select {
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%236b7280'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
  background-position: right 1rem center;
  background-repeat: no-repeat;
  background-size: 1.25em 1.25em;
}
</style>
