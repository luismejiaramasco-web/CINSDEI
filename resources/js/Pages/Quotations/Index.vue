<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppButton from '@/Components/AppButton.vue';
import AppModal from '@/Components/AppModal.vue';
import { ref } from 'vue';

const page = usePage();

const props = defineProps({
    quotations: Object,
});

const getStatusColor = (status) => {
    const colors = {
        'borrador': 'bg-gray-100 text-gray-700',
        'enviado': 'bg-blue-50 text-blue-700',
        'aceptado': 'bg-emerald-50 text-emerald-700',
        'rechazado': 'bg-red-50 text-red-700'
    };
    return colors[status] || 'bg-gray-100 text-gray-700';
};

const deleteQuotation = (id) => {
    if (confirm('¿Está seguro de eliminar esta cotización? Esta acción no se puede deshacer.')) {
        router.delete(route('quotations.destroy', id), {
            preserveScroll: true
        });
    }
};

const markAsAccepted = (id) => {
    if (confirm('¿Desea marcar esta cotización como ACEPTADA?')) {
        router.patch(route('quotations.accept', id), {}, {
            preserveScroll: true
        });
    }
};

const isEmailModalOpen = ref(false);
const currentQuotationId = ref(null);
const currentQuotationFolio = ref('');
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

const openEmailModal = (quotation) => {
    currentQuotationId.value = quotation.id;
    currentQuotationFolio.value = quotation.serie?.prefijo + String(quotation.folio).padStart(4, '0');
    emailForm.email_to = getClientEmail(quotation);
    emailForm.email_cc = '';
    
    const rawSubject = page.props.auth.user.mail_subject || `Cotización ${quotation.serie?.prefijo}${String(quotation.folio).padStart(4, '0')}`;
    emailForm.subject = parseTemplate(rawSubject, quotation);
    
    const rawBody = page.props.auth.user.mail_template || 'Hola [Nombre del cliente],\nAdjunto enviamos la cotización [Folio] solicitada.\nSaludos cordiales.';
    emailForm.body = parseTemplate(rawBody, quotation);
    
    isEmailModalOpen.value = true;
};

const submitEmail = () => {
    emailForm.post(route('quotations.send', currentQuotationId.value), {
        preserveScroll: true,
        onSuccess: () => {
            isEmailModalOpen.value = false;
        }
    });
};

const pageUrl = (url) => {
    if (!url) return '#';
    try {
        const u = new URL(url, window.location.origin);
        return u.pathname + u.search;
    } catch (e) {
        return url;
    }
};
</script>

<template>
    <Head title="Bandeja de Cotizaciones" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- HEADER TAILADMIN v2 -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">
                        Bandeja de Cotizaciones
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Seguimiento y control de presupuestos emitidos
                    </p>
                </div>
                
                <AppButton :href="route('quotations.create')" variant="primary">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Generar Cotización
                </AppButton>
            </div>

            <!-- TABLA TAILADMIN v2 -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden flex flex-col">
                <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-4">
                    <div class="text-sm font-semibold text-gray-800">
                        Listado de Cotizaciones
                    </div>
                    <div class="text-xs text-gray-500 font-medium">
                        Total: <span class="font-semibold text-gray-800">{{ quotations.total }}</span> registros
                    </div>
                </div>

                <div v-if="quotations.data.length === 0" class="p-16 text-center">
                    <div class="mx-auto h-16 w-16 rounded-full bg-gray-50 flex items-center justify-center mb-4 border border-gray-100">
                        <svg class="h-8 w-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-gray-800">Bandeja de Entrada Vacía</h3>
                    <p class="mt-1 text-sm text-gray-500">Inicia un nuevo proceso comercial para ver registros aquí.</p>
                    <div class="mt-6">
                        <AppButton :href="route('quotations.create')" variant="primary">Generar Ahora</AppButton>
                    </div>
                </div>

                    <div v-else>
                        <!-- DESKTOP TABLE -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full text-left whitespace-nowrap">
                                <thead class="border-b border-gray-100 bg-gray-50/75 text-gray-500 text-xs font-medium">
                                    <tr>
                                        <th class="px-6 py-3.5">Folio</th>
                                        <th class="px-6 py-3.5 text-center">Estado</th>
                                        <th class="px-6 py-3.5">Cliente / Razón Social</th>
                                        <th class="px-6 py-3.5">Importe Total</th>
                                        <th class="px-6 py-3.5">Emisión</th>
                                        <th class="px-6 py-3.5 text-right pr-6">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-sm">
                                    <tr v-for="quotation in quotations.data" :key="quotation.id" class="hover:bg-gray-50/60 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-gray-800">
                                                {{ quotation.serie?.prefijo }}{{ String(quotation.folio).padStart(4, '0') }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span :class="getStatusColor(quotation.status)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize">
                                                {{ quotation.status }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-medium text-gray-800 truncate max-w-xs">{{ quotation.client?.razon_social }}</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="font-semibold text-gray-900">
                                                ${{ Number(quotation.total).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                                                <span class="text-xs font-normal text-gray-500 ml-1 uppercase">{{ quotation.moneda }}</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ new Date(quotation.created_at).toLocaleDateString('es-MX', { day: '2-digit', month: 'short', year: 'numeric' }) }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right pr-6">
                                            <div class="flex items-center justify-end gap-2 transition-all">
                                                <a :href="route('quotations.view', quotation.id)" target="_blank" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Ver PDF">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" /></svg>
                                                </a>
                                                <button @click="openEmailModal(quotation)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Enviar Correo">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>
                                                </button>
                                                <Link v-if="quotation.cfdi_status !== 'timbrada'" :href="route('quotations.edit', quotation.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Editar">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                                </Link>
                                                <button v-if="quotation.status !== 'aceptado'" @click="markAsAccepted(quotation.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#12B76A] hover:text-[#12B76A] hover:bg-emerald-50 shadow-theme-xs transition-colors" title="Aceptar">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                                </button>
                                                <button v-if="quotation.cfdi_status !== 'timbrada'" @click="deleteQuotation(quotation.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#F04438] hover:text-[#F04438] hover:bg-red-50 shadow-theme-xs transition-colors" title="Eliminar">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- MOBILE CARDS -->
                        <div class="md:hidden divide-y divide-gray-100 bg-white">
                            <div v-for="quotation in quotations.data" :key="quotation.id" class="p-4 space-y-3">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <span class="text-xs text-gray-500">Folio</span>
                                        <p class="text-base font-semibold text-gray-900">{{ quotation.serie?.prefijo }}{{ String(quotation.folio).padStart(4, '0') }}</p>
                                    </div>
                                    <span :class="getStatusColor(quotation.status)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize">
                                        {{ quotation.status }}
                                    </span>
                                </div>

                                <div>
                                    <span class="text-xs text-gray-500">Cliente</span>
                                    <p class="text-sm font-medium text-gray-800">{{ quotation.client?.razon_social }}</p>
                                </div>

                                <div class="flex justify-between items-center py-2 px-3 bg-gray-50 rounded-lg">
                                    <div>
                                        <span class="text-xs text-gray-500">Total</span>
                                        <p class="text-base font-semibold text-gray-900">${{ Number(quotation.total).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }} <span class="text-xs font-normal text-gray-500 ml-0.5">{{ quotation.moneda }}</span></p>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-xs text-gray-500">Emisión</span>
                                        <p class="text-xs font-medium text-gray-700">{{ new Date(quotation.created_at).toLocaleDateString('es-MX', { day: '2-digit', month: 'short', year: 'numeric' }) }}</p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-end gap-2 pt-1">
                                    <a :href="route('quotations.view', quotation.id)" target="_blank" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Ver PDF">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" /></svg>
                                    </a>
                                    <button @click="openEmailModal(quotation)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Enviar Correo">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>
                                    </button>
                                    <Link v-if="quotation.cfdi_status !== 'timbrada'" :href="route('quotations.edit', quotation.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Editar">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                    </Link>
                                    <button v-if="quotation.status !== 'aceptado'" @click="markAsAccepted(quotation.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#12B76A] hover:text-[#12B76A] hover:bg-emerald-50 shadow-theme-xs transition-colors" title="Aceptar">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                    </button>
                                    <button v-if="quotation.cfdi_status !== 'timbrada'" @click="deleteQuotation(quotation.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#F04438] hover:text-[#F04438] hover:bg-red-50 shadow-theme-xs transition-colors" title="Eliminar">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- PAGINACIÓN -->
                    <div v-if="quotations.total > 0" class="px-6 py-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4 bg-gray-50/75">
                        <div class="text-xs text-gray-500">
                            Mostrando <span class="font-semibold text-gray-700">{{ quotations.from }}</span> a <span class="font-semibold text-gray-700">{{ quotations.to }}</span> de <span class="font-semibold text-gray-700">{{ quotations.total }}</span> cotizaciones
                        </div>
                        <div class="flex gap-1.5 overflow-x-auto">
                            <Link v-for="link in quotations.links" :key="link.label" :href="pageUrl(link.url)" v-html="link.label" 
                                preserve-scroll preserve-state
                                class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors border shadow-theme-xs shrink-0 whitespace-nowrap"
                                :class="link.active 
                                    ? 'bg-[#465FFF] border-[#465FFF] text-white font-semibold' 
                                    : 'bg-white border-gray-200 text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF]'"
                                :style="!link.url ? 'opacity: 0.4; pointer-events: none;' : ''" />
                        </div>
                    </div>
                </div>
            </div>

        <!-- FLOATING ACTION BUTTON (MOBILE) -->
        <Link 
            :href="route('quotations.create')" 
            class="lg:hidden fixed bottom-24 right-6 w-16 h-16 bg-[#0091DA] text-white rounded-full flex items-center justify-center shadow-2xl shadow-blue-600/40 z-[90] active:scale-90 transition-all duration-200 border-4 border-white/20"
        >
            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
        </Link>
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
                    Enviar Cotización <span class="text-[#0091DA]">{{ currentQuotationFolio }}</span>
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
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
</style>
