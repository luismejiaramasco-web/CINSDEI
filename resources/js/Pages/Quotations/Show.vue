<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppButton from '@/Components/AppButton.vue';
import AppModal from '@/Components/AppModal.vue';
import { ref } from 'vue';

const page = usePage();

const props = defineProps({
    quotation: Object,
    usos_cfdi: Array,
});

const getStatusColor = (status) => {
    const colors = {
        'borrador': 'bg-gray-100 text-gray-700',
        'enviado': 'bg-blue-100 text-blue-700',
        'aceptado': 'bg-green-100 text-green-700',
        'rechazado': 'bg-red-100 text-red-700'
    };
    return colors[status] || 'bg-gray-100 text-gray-700';
};

const deleteQuotation = () => {
    if (confirm('¿Está seguro de eliminar esta cotización?')) {
        router.delete(route('quotations.destroy', props.quotation.id));
    }
};

const markAsAccepted = () => {
    if (confirm('¿Desea marcar esta cotización como ACEPTADA?')) {
        router.patch(route('quotations.accept', props.quotation.id));
    }
};

const isTimbrarModalOpen = ref(false);
const timbrarForm = useForm({
    uso_cfdi: props.quotation.uso_cfdi || 'G03',
});

const openTimbrarModal = () => {
    timbrarForm.uso_cfdi = props.quotation.uso_cfdi || 'G03';
    isTimbrarModalOpen.value = true;
};

const submitTimbrar = () => {
    timbrarForm.post(route('quotations.timbrar', props.quotation.id), {
        preserveScroll: true,
        onSuccess: () => {
            isTimbrarModalOpen.value = false;
        }
    });
};

const shareWhatsApp = () => {
    const text = `Hola, te envío la cotización ${props.quotation.serie?.prefijo}${String(props.quotation.folio).padStart(4, '0')} por un total de $${Number(props.quotation.total).toLocaleString('es-MX', { minimumFractionDigits: 2 })} ${props.quotation.moneda}. Puedes verla aquí: ${route('quotations.view', props.quotation.id)}`;
    window.open(`https://wa.me/?text=${encodeURIComponent(text)}`, '_blank');
};

const isEmailModalOpen = ref(false);
const emailForm = useForm({
    email_to: '',
    email_cc: '',
    subject: '',
    body: '',
    attachments: [],
});

const handleFileChange = (e) => {
    emailForm.attachments = Array.from(e.target.files);
};

const getClientEmail = (quotation) => {
    if (quotation.client?.contactos && Array.isArray(quotation.client.contactos)) {
        const contact = quotation.client.contactos.find(c => c.email);
        return contact ? contact.email : '';
    }
    return '';
};

const parseTemplate = (template, quotation) => {
    if (!template) return '';
    let result = template;
    const folio = quotation.serie?.prefijo + String(quotation.folio).padStart(4, '0');
    const total = Number(quotation.total).toLocaleString('es-MX', { minimumFractionDigits: 2 });
    const cliente = quotation.client?.razon_social || '';
    
    result = result.replace(/\[Folio\]/gi, folio);
    result = result.replace(/\[Total\]/gi, total);
    result = result.replace(/\[Nombre del cliente\]/gi, cliente);
    
    return result;
};

const openEmailModal = () => {
    emailForm.email_to = getClientEmail(props.quotation);
    emailForm.email_cc = '';
    
    const rawSubject = page.props.auth.user.mail_subject || `Cotización ${props.quotation.serie?.prefijo}${String(props.quotation.folio).padStart(4, '0')}`;
    emailForm.subject = parseTemplate(rawSubject, props.quotation);
    
    const rawBody = page.props.auth.user.mail_template || 'Hola [Nombre del cliente],\nAdjunto enviamos la cotización [Folio] solicitada.\nSaludos cordiales.';
    emailForm.body = parseTemplate(rawBody, props.quotation);
    
    isEmailModalOpen.value = true;
};

const submitEmail = () => {
    emailForm.post(route('quotations.send', props.quotation.id), {
        preserveScroll: true,
        onSuccess: () => {
            isEmailModalOpen.value = false;
        }
    });
};
</script>

<template>
    <Head title="Detalle de Cotización" />

    <AuthenticatedLayout>
        <div class="min-h-screen py-8 px-4 sm:px-6 lg:px-8 font-sans bg-slate-50/50">
            <div class="max-w-4xl mx-auto flex flex-col gap-6 animate-fade-in">
                
                <!-- ACCIONES RÁPIDAS -->
                <div class="flex justify-between items-center gap-4">
                    <Link :href="route('quotations.index')" class="flex items-center gap-2 text-slate-500 hover:text-slate-900 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                        <span class="text-[10px] uppercase font-black tracking-widest">Regresar</span>
                    </Link>

                    <div class="flex gap-2">
                        <AppButton v-if="quotation.cfdi_status !== 'timbrada'" :href="route('quotations.edit', quotation.id)" variant="secondary" class="py-2 px-4 text-[10px] font-black uppercase tracking-widest bg-amber-50 text-amber-600 border-amber-100">
                            Editar
                        </AppButton>
                        <AppButton v-if="quotation.cfdi_status !== 'timbrada'" @click="deleteQuotation" variant="danger" class="py-2 px-4 text-[10px] font-black uppercase tracking-widest bg-red-50 text-red-600 border-red-100">
                            Eliminar
                        </AppButton>
                    </div>
                </div>

                <!-- BANNER TIMBRADO SAT (SI ESTA TIMBRADA) -->
                <div v-if="quotation.cfdi_status === 'timbrada'" class="bg-gradient-to-r from-emerald-600 to-teal-700 text-white rounded-3xl p-6 sm:p-8 shadow-lg">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="bg-white/20 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest">CFDI 4.0 Timbrado SAT</span>
                                <span class="text-emerald-100 text-xs font-semibold">Válido ante el SAT</span>
                            </div>
                            <h3 class="text-lg font-black tracking-tight mt-2 font-mono break-all">
                                UUID: {{ quotation.uuid }}
                            </h3>
                            <p class="text-xs text-emerald-100 mt-1">
                                Timbrado el {{ quotation.fecha_timbrado ? new Date(quotation.fecha_timbrado).toLocaleString('es-MX') : '' }} | No. Certificado SAT: {{ quotation.no_certificado_sat || 'N/A' }}
                            </p>
                        </div>
                        <div class="flex gap-2 w-full md:w-auto">
                            <a :href="route('quotations.xml', quotation.id)" class="flex-1 md:flex-none px-4 py-3 bg-white text-emerald-900 rounded-xl text-xs font-black uppercase tracking-widest text-center hover:bg-emerald-50 transition-colors shadow">
                                Descargar XML
                            </a>
                            <a :href="route('quotations.download', quotation.id)" class="flex-1 md:flex-none px-4 py-3 bg-emerald-950 text-white rounded-xl text-xs font-black uppercase tracking-widest text-center hover:bg-black transition-colors shadow">
                                Factura PDF
                            </a>
                        </div>
                    </div>
                </div>

                <!-- ALERTA DE ERROR DE TIMBRADO (SI HUBO ERROR) -->
                <div v-if="quotation.cfdi_status === 'error'" class="bg-red-50 border-2 border-red-200 text-red-900 rounded-3xl p-6">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0 font-bold">!</div>
                        <div class="flex-1">
                            <h4 class="text-sm font-black uppercase tracking-widest text-red-950">Incidencia de Timbrado Fiscal</h4>
                            <p class="text-xs text-red-700 mt-1 leading-relaxed">{{ quotation.cfdi_error }}</p>
                            <button @click="openTimbrarModal" class="mt-3 px-4 py-2 bg-red-600 text-white rounded-lg text-xs font-bold uppercase tracking-widest hover:bg-red-700 transition-colors">
                                Reintentar Timbrado
                            </button>
                        </div>
                    </div>
                </div>

                <!-- CABECERA PRINCIPAL -->
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="h-2 w-full bg-[#6F1132]"></div>
                    <div class="p-6 sm:p-10 flex flex-col md:flex-row justify-between items-start gap-6">
                        <div class="space-y-2">
                            <h2 class="text-3xl font-black text-slate-950 uppercase tracking-tighter">
                                {{ quotation.serie?.prefijo }}{{ String(quotation.folio).padStart(4, '0') }}
                            </h2>
                            <div class="flex items-center gap-3">
                                <span :class="getStatusColor(quotation.status)" class="px-3 py-1 rounded-full font-black text-[9px] uppercase tracking-widest border border-current">
                                    {{ quotation.status }}
                                </span>
                                <span v-if="quotation.cfdi_status === 'timbrada'" class="px-3 py-1 rounded-full font-black text-[9px] uppercase tracking-widest bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    Facturada
                                </span>
                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                                    Emitido: {{ new Date(quotation.created_at).toLocaleDateString('es-MX', { day: '2-digit', month: 'long', year: 'numeric' }) }}
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto flex-wrap">
                            <button v-if="quotation.status === 'aceptado' && quotation.cfdi_status !== 'timbrada'" @click="openTimbrarModal" class="flex-1 py-4 px-6 bg-[#0091DA] text-white rounded-2xl font-black text-[11px] uppercase tracking-widest text-center shadow-lg shadow-blue-600/20 hover:scale-[1.02] active:scale-95 transition-all flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                Timbrar CFDI
                            </button>
                            <a :href="route('quotations.view', quotation.id)" target="_blank" class="flex-1 py-4 px-6 bg-[#6F1132] text-white rounded-2xl font-black text-[11px] uppercase tracking-widest text-center shadow-lg shadow-maroon-600/20 hover:scale-[1.02] active:scale-95 transition-all flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                {{ quotation.cfdi_status === 'timbrada' ? 'Ver Factura PDF' : 'Descargar PDF' }}
                            </a>
                            <button @click="openEmailModal" class="flex-1 py-4 px-6 bg-indigo-600 text-white rounded-2xl font-black text-[11px] uppercase tracking-widest text-center shadow-lg shadow-indigo-600/20 hover:scale-[1.02] active:scale-95 transition-all flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                Enviar Correo
                            </button>
                            <button @click="shareWhatsApp" class="flex-1 py-4 px-6 bg-green-600 text-white rounded-2xl font-black text-[11px] uppercase tracking-widest text-center shadow-lg shadow-green-600/20 hover:scale-[1.02] active:scale-95 transition-all flex items-center justify-center gap-2">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.767 5.767 0 1.267.405 2.436 1.087 3.388L6.5 18.5l3.414-.853c.896.53 1.933.84 3.031.84 3.181 0 5.767-2.586 5.767-5.767s-2.586-5.767-5.767-5.767zm3.303 8.303c-.114.322-.659.587-1.025.625-.366.038-.732.076-2.122-.53-1.637-.698-2.651-2.316-2.727-2.42-.076-.114-.587-.796-.587-1.553 0-.757.379-1.136.53-1.288.151-.151.303-.189.417-.189.114 0 .227.019.341.019.114 0 .265-.038.417.322.151.36.53 1.288.587 1.402.057.114.076.227 0 .379-.076.151-.114.227-.227.36-.114.114-.246.265-.36.379-.114.114-.246.246-.114.474.133.227.587.966 1.267 1.553.87.757 1.637.985 1.864 1.114.227.114.36.114.492-.038.133-.151.587-.698.757-.947.171-.246.341-.189.587-.095.246.095 1.553.72 1.821.853.265.133.436.189.501.303.057.114.057.659-.057.981z"/></svg>
                                WhatsApp
                            </button>
                        </div>
                    </div>
                </div>

                <!-- CONTENIDO DETALLADO -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- CLIENTE -->
                    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-8 space-y-6">
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Cliente Receptor</p>
                            <h3 class="text-lg font-black text-slate-900 leading-tight uppercase">{{ quotation.client?.razon_social }}</h3>
                        </div>
                        <div class="space-y-4 pt-4 border-t border-slate-100">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-xl bg-slate-50 flex items-center justify-center text-slate-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                                </div>
                                <div class="flex-1">
                                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Identificación Fiscal</p>
                                    <p class="text-xs font-black text-slate-700 uppercase">{{ quotation.client?.rfc || 'No registrado' }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-xl bg-slate-50 flex items-center justify-center text-slate-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                </div>
                                <div class="flex-1">
                                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Ubicación</p>
                                    <p class="text-[11px] font-black text-slate-700 leading-tight">{{ quotation.client?.direccion || 'Sin domicilio registrado' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- DETALLES COMERCIALES -->
                    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-8 space-y-6 flex flex-col justify-between relative overflow-hidden">
                        <div class="absolute -right-10 -top-10 w-32 h-32 bg-[#C09B57] opacity-5 rounded-full"></div>
                        
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Detalles Comerciales</p>
                            <h3 class="text-sm font-black text-slate-900 uppercase">Términos del Contrato</h3>
                        </div>

                        <div class="space-y-4 pt-4 border-t border-slate-100">
                            <div class="flex justify-between items-center">
                                <span class="text-[10px] font-black text-slate-400 uppercase font-widest uppercase tracking-widest">Vencimiento</span>
                                <span class="text-xs font-black text-red-600 uppercase">{{ quotation.vencimiento ? new Date(quotation.vencimiento).toLocaleDateString('es-MX') : '7 días' }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-[10px] font-black text-slate-400 uppercase font-widest uppercase tracking-widest">Divisa</span>
                                <span class="text-xs font-black text-slate-900 uppercase tracking-widest underline decoration-[#C09B57] decoration-2 underline-offset-4">{{ quotation.moneda }}</span>
                            </div>
                            <div class="flex justify-between items-center pb-2">
                                <span class="text-[10px] font-black text-slate-400 uppercase font-widest uppercase tracking-widest">Validez</span>
                                <span class="text-xs font-black text-slate-900 uppercase tracking-widest">Venta en Firme</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PARTIDAS DE LA COTIZACIÓN -->
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="bg-[#0f172a] p-5 text-white flex justify-between items-center">
                        <h4 class="text-[11px] font-black uppercase tracking-[0.2em] ml-2">Conceptos Detallados</h4>
                        <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest px-3 py-1 bg-white/10 rounded-full">{{ quotation.items?.length }} Partidas</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50 border-b border-slate-100">
                                <tr>
                                    <th class="px-6 py-4 text-[9px] font-black text-slate-500 uppercase tracking-widest">Cantidad</th>
                                    <th class="px-6 py-4 text-[9px] font-black text-slate-500 uppercase tracking-widest">Descripción / Especificaciones</th>
                                    <th class="px-6 py-4 text-right text-[9px] font-black text-slate-500 uppercase tracking-widest">Unitario</th>
                                    <th class="px-6 py-4 text-right text-[9px] font-black text-slate-500 uppercase tracking-widest">Descuento</th>
                                    <th class="px-6 py-4 text-right text-[9px] font-black text-slate-500 uppercase tracking-widest">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="item in quotation.items" :key="item.id" class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4 text-xs font-black text-slate-900">{{ Number(item.cantidad) }}</td>
                                    <td class="px-6 py-6">
                                        <div class="text-xs font-black text-slate-950 uppercase">{{ item.nombre_item }}</div>
                                        <div class="text-[10px] font-bold text-slate-500 mt-2 max-w-lg leading-relaxed italic" v-if="item.descripcion_item" style="white-space: pre-line;">{{ item.descripcion_item }}</div>
                                    </td>
                                    <td class="px-6 py-6 text-right text-xs font-black text-slate-700">${{ Number(item.precio_unitario).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</td>
                                    <td class="px-6 py-6 text-right">
                                        <div v-if="item.discount_percentage > 0" class="text-xs font-black text-[#E30613]">
                                            {{ Number(item.discount_percentage) }}%
                                            <div class="text-[8px] opacity-70">(-${{ Number(item.discount_amount).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }})</div>
                                        </div>
                                        <div v-else class="text-[10px] text-slate-300 font-black">-</div>
                                    </td>
                                    <td class="px-6 py-6 text-right text-xs font-black text-slate-950 underline decoration-[#C09B57] underline-offset-4 decoration-2">${{ Number(item.subtotal).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- RESUMEN DE TOTALES -->
                    <div class="p-8 bg-slate-50 flex flex-col sm:flex-row justify-between items-start gap-8 border-t border-slate-100">
                        <div class="flex-1 space-y-4 max-w-sm">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Notas y Observaciones</p>
                            <p class="text-[11px] font-medium text-slate-500 leading-relaxed italic bg-white p-4 rounded-2xl border border-slate-200">
                                {{ quotation.notas || 'No se han especificado notas adicionales.' }}
                            </p>
                        </div>
                        
                        <div class="w-full sm:w-80 space-y-3 bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
                            <div class="flex justify-between items-center text-slate-500">
                                <span class="text-[10px] font-black uppercase tracking-widest">Subtotal</span>
                                <span class="text-sm font-black">${{ Number(quotation.subtotal).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                            </div>
                            <div class="flex justify-between items-center text-slate-500">
                                <span class="text-[10px] font-black uppercase tracking-widest">IVA (16%)</span>
                                <span class="text-sm font-black">${{ Number(quotation.iva).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                            </div>
                            <div class="pt-3 border-t-2 border-slate-100 flex justify-between items-center">
                                <span class="text-[11px] font-black text-slate-950 uppercase tracking-[.2em]">Total Neto</span>
                                <span class="text-xl font-black text-[#6F1132] font-widest">
                                    ${{ Number(quotation.total).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                                    <span class="text-xs ml-1">{{ quotation.moneda }}</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ACCIÓN DE ACEPTACIÓN (IF NOT ACCEPTED) -->
                <div v-if="quotation.status !== 'aceptado'" class="bg-[#ecfdf5] border-2 border-green-200 rounded-3xl p-8 flex flex-col md:flex-row justify-between items-center gap-6">
                    <div class="text-center md:text-left">
                        <h4 class="text-sm font-black text-green-950 uppercase tracking-widest mb-1">Cierre de Operación</h4>
                        <p class="text-[10px] text-green-700 font-black uppercase tracking-widest opacity-80">Marcar como aceptada tras la confirmación formal del cliente.</p>
                    </div>
                    <button @click="markAsAccepted" class="w-full md:w-auto py-5 px-10 bg-green-600 text-white rounded-2xl font-black text-[11px] uppercase tracking-widest shadow-xl shadow-green-600/20 hover:scale-[1.05] active:scale-95 transition-all">
                        Confirmar Aceptación
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <!-- Modal Enviar Correo Estilo Premium -->
    <AppModal :show="isEmailModalOpen" @close="isEmailModalOpen = false" raw maxWidth="xl">
        <div class="relative overflow-hidden bg-white rounded-3xl shadow-2xl border border-slate-200">
            <!-- Header decorativo más limpio y claro -->
            <div class="bg-white p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-xl font-black uppercase tracking-widest text-slate-800 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    </div>
                    Enviar Cotización <span class="text-[#0091DA]">{{ quotation.serie?.prefijo }}{{ String(quotation.folio).padStart(4, '0') }}</span>
                </h3>
                <button @click="isEmailModalOpen = false" class="text-slate-400 hover:text-slate-600 transition-colors p-2 rounded-full hover:bg-slate-50">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            
            <form @submit.prevent="submitEmail" class="p-8 space-y-6">
                <!-- Para -->
                <div>
                    <label class="block text-[11px] font-black text-slate-500 uppercase tracking-widest mb-2 flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        Para (Correo Destino)
                    </label>
                    <input type="email" v-model="emailForm.email_to" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:border-[#0091DA] focus:ring-[#0091DA] focus:bg-white transition-colors shadow-sm" required>
                    <div v-if="emailForm.errors.email_to" class="text-red-500 text-[10px] font-bold mt-1 tracking-wide">{{ emailForm.errors.email_to }}</div>
                </div>

                <!-- Asunto -->
                <div>
                    <label class="block text-[11px] font-black text-slate-500 uppercase tracking-widest mb-2 flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Asunto
                    </label>
                    <input type="text" v-model="emailForm.subject" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:border-[#0091DA] focus:ring-[#0091DA] focus:bg-white transition-colors shadow-sm" required>
                    <div v-if="emailForm.errors.subject" class="text-red-500 text-[10px] font-bold mt-1 tracking-wide">{{ emailForm.errors.subject }}</div>
                </div>

                <!-- CC -->
                <div>
                    <label class="block text-[11px] font-black text-slate-500 uppercase tracking-widest mb-2 flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        CC (Con copia a) <span class="text-slate-400 font-medium normal-case ml-1 tracking-normal">(Opcional)</span>
                    </label>
                    <input type="email" v-model="emailForm.email_cc" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:border-[#0091DA] focus:ring-[#0091DA] focus:bg-white transition-colors shadow-sm">
                    <div v-if="emailForm.errors.email_cc" class="text-red-500 text-[10px] font-bold mt-1 tracking-wide">{{ emailForm.errors.email_cc }}</div>
                </div>

                <!-- Mensaje -->
                <div>
                    <label class="block text-[11px] font-black text-slate-500 uppercase tracking-widest mb-2 flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                        Cuerpo del Mensaje
                    </label>
                    <textarea v-model="emailForm.body" rows="5" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium text-slate-700 focus:border-[#0091DA] focus:ring-[#0091DA] focus:bg-white transition-colors shadow-sm resize-none" required></textarea>
                    <div v-if="emailForm.errors.body" class="text-red-500 text-[10px] font-bold mt-1 tracking-wide">{{ emailForm.errors.body }}</div>
                </div>

                <!-- Archivos Adjuntos -->
                <div>
                    <label class="block text-[11px] font-black text-slate-500 uppercase tracking-widest mb-2 flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                        Archivos Adicionales <span class="text-slate-400 font-medium normal-case ml-1 tracking-normal">(Opcional)</span>
                    </label>
                    <div class="relative">
                        <input type="file" multiple @change="handleFileChange" class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-black file:uppercase file:tracking-widest file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                    </div>
                    <p class="text-[10px] text-slate-400 mt-2 font-medium">Puedes adjuntar hasta 5 archivos (máx. 10MB cada uno). El PDF de la cotización se adjunta automáticamente.</p>
                    <div v-if="emailForm.errors.attachments" class="text-red-500 text-[10px] font-bold mt-1 tracking-wide">{{ emailForm.errors.attachments }}</div>
                </div>

                <!-- Footer -->
                <div class="flex justify-end gap-3 pt-6 border-t border-slate-100 mt-6">
                    <button type="button" @click="isEmailModalOpen = false" class="px-6 py-3 bg-white border border-slate-200 text-slate-600 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-slate-50 transition-colors">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="emailForm.processing" class="px-8 py-3 bg-[#0091DA] text-white rounded-xl text-[11px] font-black uppercase tracking-widest shadow-lg shadow-blue-500/30 hover:bg-[#007bb8] hover:-translate-y-0.5 active:translate-y-0 disabled:opacity-50 flex items-center gap-2 transition-all">
                        <span v-if="emailForm.processing" class="flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            Enviando...
                        </span>
                        <span v-else class="flex items-center gap-2">
                            Enviar Correo Ahora
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </AppModal>

    <!-- Modal Timbrar CFDI 4.0 -->
    <AppModal :show="isTimbrarModalOpen" @close="isTimbrarModalOpen = false" raw maxWidth="lg">
        <div class="relative overflow-hidden bg-white rounded-3xl shadow-2xl border border-slate-200">
            <div class="bg-white p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-lg font-black uppercase tracking-widest text-slate-800 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-blue-50 flex items-center justify-center text-[#0091DA]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    Timbrar Factura CFDI 4.0
                </h3>
                <button @click="isTimbrarModalOpen = false" class="text-slate-400 hover:text-slate-600 transition-colors p-2 rounded-full hover:bg-slate-50">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <form @submit.prevent="submitTimbrar" class="p-6 sm:p-8 space-y-6">
                <!-- Resumen -->
                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500 font-bold uppercase">Cotización:</span>
                        <span class="font-black text-slate-900">{{ quotation.serie?.prefijo }}{{ String(quotation.folio).padStart(4, '0') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500 font-bold uppercase">Receptor:</span>
                        <span class="font-black text-slate-900 truncate max-w-[200px]">{{ quotation.client?.razon_social }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500 font-bold uppercase">RFC Receptor:</span>
                        <span class="font-black text-slate-900">{{ quotation.client?.rfc || 'Sin RFC' }}</span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-2">
                        <span class="text-slate-500 font-bold uppercase">Total a Facturar:</span>
                        <span class="font-black text-[#0091DA] text-sm">${{ Number(quotation.total).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }} {{ quotation.moneda }}</span>
                    </div>
                </div>

                <!-- Selector de Uso CFDI -->
                <div>
                    <label class="block text-[11px] font-black text-slate-600 uppercase tracking-widest mb-2">
                        Uso del CFDI (SAT)
                    </label>
                    <select v-model="timbrarForm.uso_cfdi" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:border-[#0091DA] focus:ring-[#0091DA] focus:bg-white transition-colors shadow-sm" required>
                        <option v-for="uso in usos_cfdi" :key="uso.id" :value="uso.id">
                            {{ uso.id }} - {{ uso.texto }}
                        </option>
                        <option v-if="!usos_cfdi || usos_cfdi.length === 0" value="G03">G03 - Gastos en general</option>
                        <option v-if="!usos_cfdi || usos_cfdi.length === 0" value="CP01">CP01 - Pagos</option>
                        <option v-if="!usos_cfdi || usos_cfdi.length === 0" value="S01">S01 - Sin efectos fiscales</option>
                    </select>
                </div>

                <div class="bg-blue-50 border border-blue-200 text-blue-900 rounded-xl p-3 text-xs leading-relaxed">
                    Al confirmar, el sistema sellará el XML con tu CSD y lo enviará al PAC Finkok para obtener el Folio Fiscal UUID y sello oficial del SAT.
                </div>

                <!-- Footer -->
                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" @click="isTimbrarModalOpen = false" class="px-6 py-3 bg-white border border-slate-200 text-slate-600 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-slate-50 transition-colors">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="timbrarForm.processing" class="px-8 py-3 bg-[#0091DA] text-white rounded-xl text-[11px] font-black uppercase tracking-widest shadow-lg shadow-blue-500/30 hover:bg-[#007bb8] hover:-translate-y-0.5 active:translate-y-0 disabled:opacity-50 flex items-center gap-2 transition-all">
                        <span v-if="timbrarForm.processing" class="flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            Timbrando en SAT...
                        </span>
                        <span v-else class="flex items-center gap-2">
                            Confirmar y Timbrar
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </AppModal>
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
</style>
