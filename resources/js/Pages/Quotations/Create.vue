<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import AppButton from '@/Components/AppButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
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
    form.post(route('quotations.store'));
};

onMounted(() => {
    if (props.series.length > 0) form.serie_id = props.series[0].id;
    if (props.taxes.length > 0 && form.items[0]) form.items[0].tax_id = props.taxes[0].id;
});
</script>

<template>
    <Head title="Generar Cotización" />

    <AuthenticatedLayout>
        <div class="min-h-screen py-6 px-4 sm:px-6 lg:px-8 bg-gray-100 flex justify-center text-left font-sans transition-colors duration-300">
            <div class="w-full max-w-[1600px]">
                
                <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4 animate-fade-in">
                    <div>
                        <div class="flex items-center gap-3">
                            <Link :href="route('quotations.index')" class="p-2 hover:bg-white rounded-full transition-all mr-2 shadow-sm border border-gray-200 bg-white">
                                <svg class="w-5 h-5 text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" /></svg>
                            </Link>
                            <div>
                                <h1 class="text-2xl font-black text-gray-900 tracking-tight">Generar Cotización</h1>
                                <p class="text-[10px] font-black text-gray-500 mt-0.5 uppercase tracking-widest leading-tight">Presupuesto Comercial Industrial</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden relative transition-all duration-500 hover:shadow-[0_20px_60px_-15px_rgba(0,0,0,0.1)]">
                    <div class="h-2 w-full bg-gradient-to-r from-[#0091DA] via-[#E30613] to-[#84BD00]"></div>
                    
                    <div class="p-6 sm:p-10 lg:p-12">
                        <form @submit.prevent="submit" class="space-y-12">
                    
                            <!-- SECCIÓN 1: DATOS RECEPTOR -->
                            <section class="space-y-8 animate-fade-in">
                                <div class="flex items-center gap-4">
                                    <div class="bg-blue-50 p-3 rounded-2xl text-[#0091DA] shadow-sm">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                    </div>
                                    <div>
                                        <h3 class="text-xl font-black text-slate-900 tracking-tight">Datos del Receptor</h3>
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest leading-none mt-1">Identificación comercial y fiscal</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
                                    <div class="space-y-4">
                                        <AppSearchableSelect 
                                            label="Cliente Receptor"
                                            v-model="form.client_id"
                                            :options="clients"
                                            labelProp="razon_social"
                                            valueProp="id"
                                            placeholder="Busca empresa o RFC..."
                                            :searchColumns="[{ label: 'Razón Social', key: 'razon_social' }, { label: 'RFC', key: 'rfc' }]"
                                            modalTitle="Buscador de Clientes"
                                            required
                                            class="industrial-shadow"
                                        />
                                        <Link :href="route('clients.create')" class="inline-flex items-center gap-2 text-[10px] font-black text-[#0091DA] hover:text-[#007bb8] uppercase tracking-[0.15em] px-2 py-1 bg-blue-50/50 rounded-lg transition-all">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" /></svg>
                                            Registrar Cliente Nuevo
                                        </Link>
                                    </div>

                                    <div class="grid grid-cols-2 gap-6 bg-slate-50/50 p-6 rounded-3xl border border-slate-100">
                                        <div class="space-y-2">
                                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Moneda Base</label>
                                            <select v-model="form.moneda" class="w-full bg-white border-slate-200 rounded-xl px-4 py-3 text-xs font-black text-slate-900 focus:ring-[#0091DA] shadow-sm appearance-none transition-all" required>
                                                <option v-for="m in catalogs.monedas" :key="m.id" :value="m.id">[{{ m.id }}] {{ m.texto }}</option>
                                            </select>
                                        </div>
                                        <div class="space-y-2">
                                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Tipo de Cambio</label>
                                            <input type="number" step="0.0001" v-model="form.tipo_cambio" class="w-full bg-white border-slate-200 rounded-xl px-4 py-3 text-xs font-black text-slate-900 focus:ring-[#0091DA] shadow-sm transition-all" placeholder="1.0000">
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <!-- SECCIÓN 2: CONFIGURACIÓN DOCUMENTAL -->
                            <section class="space-y-8 animate-fade-in" style="animation-delay: 0.1s">
                                <div class="flex items-center gap-4">
                                    <div class="bg-orange-50 p-3 rounded-2xl text-orange-600 shadow-sm">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" /></svg>
                                    </div>
                                    <div>
                                        <h3 class="text-xl font-black text-slate-900 tracking-tight">Emisión y Folio</h3>
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest leading-none mt-1">Control secuencial y vigencia</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Serie de Facturación / Cotización</label>
                                        <select v-model="form.serie_id" class="w-full bg-white border-slate-200 rounded-xl px-4 py-4 text-xs font-black text-slate-900 focus:ring-[#0091DA] appearance-none transition-all shadow-sm" required>
                                            <option v-for="s in series" :key="s.id" :value="s.id">{{ s.nombre }} [ {{ s.prefijo }} ]</option>
                                        </select>
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Vencimiento del Presupuesto</label>
                                        <input type="date" v-model="form.vencimiento" class="w-full bg-white border-slate-200 rounded-xl px-4 py-3.5 text-xs font-black text-slate-900 focus:ring-[#84BD00] transition-all shadow-sm">
                                    </div>
                                </div>
                            </section>

                            <!-- SECCIÓN 3: PARTIDAS -->
                            <section class="animate-fade-in" style="animation-delay: 0.2s">
                                <div class="flex items-center gap-4 mb-8">
                                    <div class="bg-red-50 p-3 rounded-2xl text-[#E30613] shadow-sm">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                                    </div>
                                    <div>
                                        <h3 class="text-xl font-black text-slate-900 tracking-tight">Conceptos de Venta</h3>
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest leading-none mt-1">Desglose técnico de items</p>
                                    </div>
                                </div>
                                
                                <div class="bg-slate-50/50 rounded-[2.5rem] border border-slate-200 p-2 lg:p-4 industrial-shadow overflow-hidden">
                                    <!-- DESKTOP TABLE -->
                                    <div class="hidden lg:block overflow-x-auto">
                                        <table class="w-full text-left min-w-[1000px]">
                                            <thead>
                                                <tr class="text-slate-400 uppercase text-[9px] font-black tracking-[0.2em]">
                                                    <th class="px-6 py-6 w-16 text-center">Acc.</th>
                                                    <th class="px-4 py-6 min-w-[350px]">Producto / Especificación Técnica</th>
                                                    <th class="px-4 py-6 w-24 text-center">Cant.</th>
                                                    <th class="px-4 py-6 w-36">P. Unitario</th>
                                                    <th class="px-4 py-6 w-28">Desc. %</th>
                                                    <th class="px-4 py-6 w-44">Impuestos</th>
                                                    <th class="px-6 py-6 w-44 text-right underline underline-offset-8 decoration-[#0091DA]">Importe</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                <tr v-for="(item, index) in form.items" :key="index" class="group transition-all hover:bg-white/80">
                                                    <td class="px-6 py-8 text-center">
                                                        <button type="button" @click="removeItem(index)" class="text-slate-300 hover:text-red-600 transition-all transform hover:scale-125 disabled:opacity-0" :disabled="form.items.length === 1">
                                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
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
                                                    <td class="px-4 py-8 text-center">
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
                                    <div class="lg:hidden p-2 space-y-6">
                                        <div v-for="(item, index) in form.items" :key="index" class="bg-white rounded-[2rem] border border-slate-100 p-6 space-y-6 shadow-sm relative overflow-hidden group">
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

                                    <!-- AGREGAR PARTIDA -->
                                    <div class="p-6 flex justify-center sticky left-0">
                                        <button type="button" @click="addItem" class="flex items-center gap-3 text-[10px] font-black text-[#0091DA] uppercase tracking-[0.2em] group px-10 py-4 rounded-[2rem] hover:bg-[#0091DA] hover:text-white transition-all border-2 border-dashed border-blue-200 bg-white/50 hover:border-transparent hover:shadow-xl hover:shadow-blue-500/10 active:scale-95">
                                            <svg class="w-5 h-5 group-hover:rotate-180 transition-transform duration-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                                            Añadir Siguiente Partida
                                        </button>
                                    </div>
                                </div>
                            </section>

                            <!-- SECCIÓN 4: FINALIZACIÓN -->
                            <section class="grid grid-cols-1 lg:grid-cols-2 gap-12 pt-8 animate-fade-in" style="animation-delay: 0.3s">
                                <!-- NOTAS -->
                                <div class="bg-slate-50/50 rounded-[3rem] p-8 border border-slate-100 flex flex-col space-y-6">
                                    <div class="flex items-center gap-3">
                                        <div class="w-2 h-6 bg-[#FFC20E] rounded-full"></div>
                                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Términos Especiales</label>
                                    </div>
                                    <textarea v-model="form.notas" rows="6" class="w-full bg-white border-slate-200 rounded-3xl p-6 text-xs font-black text-slate-900 focus:ring-4 focus:ring-yellow-500/10 focus:border-[#FFC20E] transition-all placeholder-slate-300 resize-none shadow-sm" placeholder="Especificar vigencia, formas de entrega, o limitantes legales de la oferta..."></textarea>
                                    <p class="text-[8px] text-slate-400 font-black uppercase tracking-widest text-center px-4">Este texto aparecerá al calce del documento PDF generado.</p>
                                </div>

                                <!-- TOTALES -->
                                <div class="bg-slate-900 rounded-[3rem] p-10 flex flex-col justify-between text-white relative overflow-hidden shadow-2xl">
                                    <div class="absolute -right-20 -top-20 w-64 h-64 bg-white/5 rounded-full blur-3xl"></div>
                                    
                                    <div class="space-y-6 relative z-10">
                                        <div class="flex justify-between items-center border-b border-white/10 pb-4">
                                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">SUBTOTAL BRUTO</span>
                                            <span class="text-lg font-black tracking-tight">${{ totals.subtotal.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                                        </div>
                                        <div class="flex justify-between items-center">
                                            <span class="text-[10px] font-black text-[#0091DA] uppercase tracking-widest">IMPUESTOS APLICADOS</span>
                                            <span class="text-lg font-black text-[#0091DA]">+${{ totals.taxTotal.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                                        </div>
                                    </div>

                                    <div class="mt-12 pt-8 border-t-2 border-white/20 relative z-10">
                                        <div class="flex justify-between items-end">
                                            <div>
                                                <p class="text-[10px] font-black text-slate-500 uppercase tracking-[0.3em] mb-2 font-mono">TOTAL NETO</p>
                                                <div class="inline-flex px-3 py-1 bg-white/10 border border-white/20 rounded-lg text-[9px] font-black tracking-widest">
                                                    {{ form.moneda }} • {{ form.tipo_cambio > 1 ? 'CAMBIO: ' + form.tipo_cambio : 'NACIONAL' }}
                                                </div>
                                            </div>
                                            <div class="text-right">
                                                <span class="text-5xl font-black tracking-tighter block text-white drop-shadow-lg shadow-white/10">
                                                    ${{ totals.total.toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <div class="flex flex-col sm:flex-row justify-end items-center gap-6 pt-12 border-t border-slate-100">
                                <Link :href="route('quotations.index')" class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] hover:text-red-600 transition-colors">
                                    Desechar Cambios
                                </Link>
                                <AppButton type="submit" variant="primary" :processing="form.processing" class="w-full sm:w-auto px-16 py-5 rounded-[2rem] text-sm font-black shadow-2xl shadow-blue-500/20 active:scale-95 transition-all">
                                    {{ form.processing ? 'Sincronizando...' : 'EMITIR COTIZACIÓN OFICIAL' }}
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
