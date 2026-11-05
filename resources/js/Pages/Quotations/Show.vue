<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppModal from '@/Components/AppModal.vue';
import { ref } from 'vue';

const page = usePage();

const props = defineProps({
    quotation: Object,
    usos_cfdi: Array,
});

const getStatusBadge = (status) => {
    const badges = {
        'borrador': 'bg-gray-100 text-gray-700 border-gray-200',
        'enviado': 'bg-[#ECF3FF] text-[#465FFF] border-[#465FFF]/20',
        'aceptado': 'bg-[#E8F8F0] text-[#12B76A] border-[#12B76A]/20',
        'rechazado': 'bg-[#FEECEB] text-[#F04438] border-[#F04438]/20'
    };
    return badges[status] || 'bg-gray-100 text-gray-700 border-gray-200';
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

const parseTemplate = (str, quotation) => {
    if (!str) return '';
    const folioStr = `${quotation.serie?.prefijo || ''}${String(quotation.folio || '').padStart(4, '0')}`;
    const totalStr = `$${Number(quotation.total || 0).toLocaleString('es-MX', { minimumFractionDigits: 2 })} ${quotation.moneda || 'MXN'}`;
    const clientName = quotation.client?.razon_social || '';
    
    return str
        .replace(/\[Folio\]/gi, folioStr)
        .replace(/\[Total\]/gi, totalStr)
        .replace(/\[Nombre del cliente\]/gi, clientName);
};

const openEmailModal = () => {
    const client = props.quotation.client;
    let defaultEmail = '';
    if (client && client.contactos && client.contactos.length > 0) {
        defaultEmail = client.contactos[0].email || '';
    }
    emailForm.email_to = defaultEmail;
    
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
    <Head :title="'Cotización ' + quotation.serie?.prefijo + String(quotation.folio).padStart(4, '0')" />

    <AuthenticatedLayout>
        <div class="space-y-6 max-w-5xl mx-auto">
            <!-- Header TailAdmin -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Link :href="route('quotations.index')" class="p-2 hover:bg-gray-100 rounded-lg transition-colors border border-gray-200 bg-white shadow-theme-xs">
                        <svg class="w-5 h-5 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Link>
                    <div>
                        <div class="flex items-center gap-2">
                            <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                                Cotización {{ quotation.serie?.prefijo }}{{ String(quotation.folio).padStart(4, '0') }}
                            </h1>
                            <span :class="getStatusBadge(quotation.status)" class="rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase border">
                                {{ quotation.status }}
                            </span>
                            <span v-if="quotation.cfdi_status === 'timbrada'" class="rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase bg-[#E8F8F0] text-[#12B76A] border border-[#12B76A]/20">
                                Facturada
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">
                            Emitido: {{ new Date(quotation.created_at).toLocaleDateString('es-MX', { day: '2-digit', month: 'long', year: 'numeric' }) }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <Link v-if="quotation.cfdi_status !== 'timbrada'" :href="route('quotations.edit', quotation.id)" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                        Editar
                    </Link>
                    <button v-if="quotation.cfdi_status !== 'timbrada'" @click="deleteQuotation" class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-medium text-[#F04438] shadow-theme-xs hover:bg-red-50">
                        Eliminar
                    </button>
                    <button v-if="quotation.status === 'aceptado' && quotation.cfdi_status !== 'timbrada'" @click="openTimbrarModal" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-4 py-2 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5]">
                        Timbrar CFDI
                    </button>
                    <a :href="route('quotations.view', quotation.id)" target="_blank" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                        Ver PDF
                    </a>
                    <button @click="openEmailModal" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-4 py-2 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5]">
                        Enviar Correo
                    </button>
                    <button @click="shareWhatsApp" class="inline-flex items-center justify-center rounded-lg bg-[#12B76A] px-4 py-2 text-sm font-medium text-white shadow-theme-xs hover:bg-[#0e9a59]">
                        WhatsApp
                    </button>
                </div>
            </div>

            <!-- Banner Timbrado SAT si existe -->
            <div v-if="quotation.cfdi_status === 'timbrada'" class="rounded-2xl border border-[#12B76A]/30 bg-[#E8F8F0] p-5 shadow-theme-xs text-[#0f5132]">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="rounded bg-white px-2 py-0.5 text-xs font-semibold text-[#12B76A] border border-[#12B76A]/20">CFDI 4.0 Timbrado</span>
                            <span class="text-xs font-medium">Válido ante el SAT</span>
                        </div>
                        <p class="font-mono text-xs font-bold text-gray-800 mt-2 break-all">UUID: {{ quotation.uuid }}</p>
                        <p class="text-xs text-gray-600 mt-0.5">
                            Fecha: {{ quotation.fecha_timbrado ? new Date(quotation.fecha_timbrado).toLocaleString('es-MX') : '' }} | Certificado SAT: {{ quotation.no_certificado_sat || 'N/A' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a :href="route('quotations.xml', quotation.id)" class="rounded-lg bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-theme-xs border border-gray-200 hover:bg-gray-50">
                            Descargar XML
                        </a>
                        <a :href="route('quotations.download', quotation.id)" class="rounded-lg bg-[#12B76A] px-3.5 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-[#0e9a59]">
                            Factura PDF
                        </a>
                    </div>
                </div>
            </div>

            <!-- Error de Timbrado si existe -->
            <div v-if="quotation.cfdi_status === 'error'" class="rounded-2xl border border-red-200 bg-red-50 p-5 shadow-theme-xs">
                <h4 class="text-sm font-bold text-red-800">Incidencia de Timbrado Fiscal</h4>
                <p class="text-xs text-red-700 mt-1">{{ quotation.cfdi_error }}</p>
                <button @click="openTimbrarModal" class="mt-3 rounded-lg bg-[#F04438] px-3.5 py-2 text-xs font-semibold text-white hover:bg-red-700">
                    Reintentar Timbrado
                </button>
            </div>

            <!-- Grid de Cliente y Condiciones Comerciales -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Tarjeta Cliente -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="border-b border-gray-100 pb-3 mb-4">
                        <h3 class="text-base font-semibold text-gray-800">Cliente Receptor</h3>
                    </div>
                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="text-xs font-medium text-gray-400">Razón Social</dt>
                            <dd class="text-gray-900 font-semibold mt-0.5">{{ quotation.client?.razon_social }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-400">RFC</dt>
                            <dd class="font-mono text-gray-700 mt-0.5">{{ quotation.client?.rfc || 'No registrado' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-400">Dirección</dt>
                            <dd class="text-gray-600 mt-0.5 text-xs">{{ quotation.client?.direccion || 'Sin domicilio registrado' }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Tarjeta Condiciones -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                    <div class="border-b border-gray-100 pb-3 mb-4">
                        <h3 class="text-base font-semibold text-gray-800">Términos Comerciales</h3>
                    </div>
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between items-center">
                            <dt class="text-xs font-medium text-gray-400">Vigencia</dt>
                            <dd class="text-xs font-semibold text-gray-800">{{ quotation.vencimiento ? new Date(quotation.vencimiento).toLocaleDateString('es-MX') : '7 días' }}</dd>
                        </div>
                        <div class="flex justify-between items-center">
                            <dt class="text-xs font-medium text-gray-400">Moneda</dt>
                            <dd class="text-xs font-semibold text-[#465FFF]">{{ quotation.moneda }}</dd>
                        </div>
                        <div class="flex justify-between items-center">
                            <dt class="text-xs font-medium text-gray-400">Tipo de Cambio</dt>
                            <dd class="text-xs font-semibold text-gray-800">{{ quotation.tipo_cambio || 1 }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Tabla de Partidas -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden">
                <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-800">Conceptos Detallados</h3>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600">
                        {{ quotation.items?.length }} Partidas
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-gray-50/75 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Cant.</th>
                                <th class="px-4 py-3 min-w-[260px]">Descripción</th>
                                <th class="px-4 py-3 text-right">Unitario</th>
                                <th class="px-4 py-3 text-right">Descuento</th>
                                <th class="px-4 py-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <tr v-for="item in quotation.items" :key="item.id" class="hover:bg-gray-50/50">
                                <td class="px-4 py-3.5 font-medium text-gray-800">{{ Number(item.cantidad) }}</td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-gray-900">{{ item.nombre_item }}</div>
                                    <div v-if="item.descripcion_item" class="text-xs text-gray-500 mt-0.5 whitespace-pre-line">{{ item.descripcion_item }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-right text-gray-700">${{ Number(item.precio_unitario).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</td>
                                <td class="px-4 py-3.5 text-right">
                                    <span v-if="item.discount_percentage > 0" class="text-[#F04438] font-medium text-xs">
                                        {{ Number(item.discount_percentage) }}%
                                    </span>
                                    <span v-else class="text-gray-300">-</span>
                                </td>
                                <td class="px-4 py-3.5 text-right font-semibold text-gray-900">${{ Number(item.subtotal).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Totales y Notas -->
                <div class="p-6 bg-gray-50/75 border-t border-gray-100 flex flex-col sm:flex-row justify-between items-start gap-6">
                    <div class="flex-1 max-w-md">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-1">Notas Comerciales</span>
                        <p class="text-xs text-gray-600 bg-white p-3 rounded-xl border border-gray-200 whitespace-pre-wrap">
                            {{ quotation.notas || 'Sin notas adicionales.' }}
                        </p>
                    </div>

                    <div class="w-full sm:w-72 space-y-2 bg-white p-5 rounded-xl border border-gray-200 shadow-theme-xs">
                        <div class="flex justify-between items-center text-xs text-gray-600">
                            <span>Subtotal</span>
                            <span class="font-semibold text-gray-800">${{ Number(quotation.subtotal).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                        </div>
                        <div class="flex justify-between items-center text-xs text-gray-600">
                            <span>IVA (16%)</span>
                            <span class="font-semibold text-gray-800">${{ Number(quotation.iva).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}</span>
                        </div>
                        <div class="pt-2 border-t border-gray-100 flex justify-between items-baseline">
                            <span class="text-sm font-bold text-gray-900">Total</span>
                            <span class="text-xl font-bold text-[#465FFF]">
                                ${{ Number(quotation.total).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                                <span class="text-xs font-medium text-gray-500 ml-1">{{ quotation.moneda }}</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Confirmar Aceptación si no está aceptada -->
            <div v-if="quotation.status !== 'aceptado'" class="rounded-2xl border border-[#12B76A]/30 bg-[#E8F8F0] p-5 shadow-theme-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h4 class="text-sm font-bold text-[#0f5132]">Cierre de Operación</h4>
                    <p class="text-xs text-[#0f5132]/80 mt-0.5">Marca la cotización como aceptada tras la confirmación del cliente.</p>
                </div>
                <button @click="markAsAccepted" class="rounded-lg bg-[#12B76A] px-5 py-2.5 text-sm font-semibold text-white shadow-theme-xs hover:bg-[#0e9a59]">
                    Confirmar Aceptación
                </button>
            </div>
        </div>

        <!-- Modal Enviar Correo -->
        <AppModal :show="isEmailModalOpen" @close="isEmailModalOpen = false" raw maxWidth="xl">
            <div class="rounded-2xl bg-white shadow-theme-lg border border-gray-200 overflow-hidden">
                <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-800">
                        Enviar Cotización {{ quotation.serie?.prefijo }}{{ String(quotation.folio).padStart(4, '0') }}
                    </h3>
                    <button @click="isEmailModalOpen = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>
                
                <form @submit.prevent="submitEmail" class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Correo Destino *</label>
                        <input type="email" v-model="emailForm.email_to" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" required />
                        <div v-if="emailForm.errors.email_to" class="text-[#F04438] text-xs mt-1">{{ emailForm.errors.email_to }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Asunto *</label>
                        <input type="text" v-model="emailForm.subject" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" required />
                        <div v-if="emailForm.errors.subject" class="text-[#F04438] text-xs mt-1">{{ emailForm.errors.subject }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Con Copia a (CC)</label>
                        <input type="email" v-model="emailForm.email_cc" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Mensaje *</label>
                        <textarea v-model="emailForm.body" rows="4" class="w-full rounded-lg border border-gray-300 bg-transparent p-3 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" required></textarea>
                        <div v-if="emailForm.errors.body" class="text-[#F04438] text-xs mt-1">{{ emailForm.errors.body }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Archivos Adicionales</label>
                        <input type="file" multiple @change="handleFileChange" class="block w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#465FFF] file:text-white hover:file:bg-[#3641F5] cursor-pointer" />
                        <p class="text-[11px] text-gray-400 mt-1">El PDF de la cotización se adjuntará automáticamente.</p>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                        <button type="button" @click="isEmailModalOpen = false" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="emailForm.processing" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-5 py-2 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50">
                            {{ emailForm.processing ? 'Enviando...' : 'Enviar Correo' }}
                        </button>
                    </div>
                </form>
            </div>
        </AppModal>

        <!-- Modal Timbrar CFDI -->
        <AppModal :show="isTimbrarModalOpen" @close="isTimbrarModalOpen = false" raw maxWidth="lg">
            <div class="rounded-2xl bg-white shadow-theme-lg border border-gray-200 overflow-hidden">
                <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-800">Timbrar Factura CFDI 4.0</h3>
                    <button @click="isTimbrarModalOpen = false" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form @submit.prevent="submitTimbrar" class="p-6 space-y-4">
                    <div class="bg-gray-50/75 p-4 rounded-xl border border-gray-200 space-y-2 text-xs">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Folio:</span>
                            <span class="font-semibold text-gray-800">{{ quotation.serie?.prefijo }}{{ String(quotation.folio).padStart(4, '0') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Receptor:</span>
                            <span class="font-semibold text-gray-800 truncate max-w-[220px]">{{ quotation.client?.razon_social }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">RFC:</span>
                            <span class="font-semibold text-gray-800 font-mono">{{ quotation.client?.rfc || 'Sin RFC' }}</span>
                        </div>
                        <div class="flex justify-between border-t border-gray-200 pt-2 font-bold">
                            <span class="text-gray-700">Total:</span>
                            <span class="text-[#465FFF]">${{ Number(quotation.total).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }} {{ quotation.moneda }}</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Uso de CFDI (SAT) *</label>
                        <select v-model="timbrarForm.uso_cfdi" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10" required>
                            <option v-for="uso in usos_cfdi" :key="uso.id" :value="uso.id">
                                {{ uso.id }} - {{ uso.texto }}
                            </option>
                            <option v-if="!usos_cfdi || usos_cfdi.length === 0" value="G03">G03 - Gastos en general</option>
                            <option v-if="!usos_cfdi || usos_cfdi.length === 0" value="CP01">CP01 - Pagos</option>
                            <option v-if="!usos_cfdi || usos_cfdi.length === 0" value="S01">S01 - Sin efectos fiscales</option>
                        </select>
                    </div>

                    <div class="rounded-lg bg-[#ECF3FF] p-3 text-xs text-[#465FFF]">
                        Se timbrará la factura a través del PAC Finkok y se generará el UUID correspondiente.
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                        <button type="button" @click="isTimbrarModalOpen = false" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="timbrarForm.processing" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-5 py-2 text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50">
                            {{ timbrarForm.processing ? 'Timbrando...' : 'Confirmar y Timbrar' }}
                        </button>
                    </div>
                </form>
            </div>
        </AppModal>
    </AuthenticatedLayout>
</template>
