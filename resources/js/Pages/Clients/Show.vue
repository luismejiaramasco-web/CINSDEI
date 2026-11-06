<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    client: Object
});

const form = useForm({ 
    content: '', 
    file: null 
});

const showCalendar = ref(false);
const fileInput = ref(null); 
const activeMobileTab = ref('bitacora'); 

const googleMapsQuery = computed(() => {
    const c = props.client;
    const parts = [
        c.calle,
        c.numero_ext ? `#${c.numero_ext}` : null,
        c.colonia,
        c.municipio,
        c.estado,
        c.cp ? `CP ${c.cp}` : null
    ].filter(Boolean);
    
    return parts.join(', ');
});

const googleMapsUrl = computed(() => {
    return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(googleMapsQuery.value)}`;
});

const googleMapsEmbedUrl = computed(() => {
    return `https://maps.google.com/maps?q=${encodeURIComponent(googleMapsQuery.value)}&t=&z=15&ie=UTF8&iwloc=B&output=embed`;
});

// Lógica Calendario
const currentDate = ref(new Date());
const selectedDate = ref(null);
const year = computed(() => currentDate.value.getFullYear());
const month = computed(() => currentDate.value.getMonth());
const monthNames = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];
const calendarDays = computed(() => {
    const daysInMonth = new Date(year.value, month.value + 1, 0).getDate();
    const firstDayOfWeek = new Date(year.value, month.value, 1).getDay();
    let days = [];
    for (let i = 0; i < firstDayOfWeek; i++) days.push(null);
    for (let i = 1; i <= daysInMonth; i++) days.push(new Date(year.value, month.value, i));
    return days;
});
const prevMonth = () => currentDate.value = new Date(year.value, month.value - 1, 1);
const nextMonth = () => currentDate.value = new Date(year.value, month.value + 1, 1);

const toLocalISO = (date) => {
    if (!date) return '';
    const d = new Date(date);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const hasNotes = (date) => {
    if (!date) return false;
    const dateStr = toLocalISO(date);
    return props.client.comments.some(comment => toLocalISO(comment.created_at) === dateStr);
};
const selectDay = (date) => {
    if (!date) return;
    if (selectedDate.value && date.getTime() === selectedDate.value.getTime()) {
        selectedDate.value = null; 
    } else {
        selectedDate.value = date;
    }
};

const triggerFileInput = () => fileInput.value.click();
const handleFileChange = (e) => { if (e.target.files[0]) form.file = e.target.files[0]; };
const removeFile = () => { form.file = null; if (fileInput.value) fileInput.value.value = null; };

const submitComment = () => {
    form.post(route('clients.comments.store', props.client.id), {
        onSuccess: () => {
            form.reset();
            removeFile(); 
            selectedDate.value = null; 
        },
        preserveScroll: true
    });
};

const filteredComments = computed(() => {
    if (!selectedDate.value) return props.client.comments;
    const selStr = toLocalISO(selectedDate.value);
    return props.client.comments.filter(c => toLocalISO(c.created_at) === selStr);
});

const formatDate = (dateString) => {
    if (!dateString) return '';
    return new Intl.DateTimeFormat('es-MX', { 
        day: 'numeric', 
        month: 'short', 
        hour: '2-digit', 
        minute: '2-digit',
        hour12: true 
    }).format(new Date(dateString));
};
const formatJustDate = (date) => {
    if(!date) return '';
    return new Intl.DateTimeFormat('es-MX', { 
        weekday: 'short',
        day: 'numeric', 
        month: 'short',
        year: 'numeric'
    }).format(date);
};
const getInitials = (name) => name ? name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase() : '??';
const isImage = (path) => {
    if (!path) return false;
    const ext = path.split('.').pop().toLowerCase();
    return ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext);
};
const getFileUrl = (path) => `/storage/${path}`;

const processingSummary = ref(false);
const refreshSummary = () => {
    processingSummary.value = true;
    form.post(route('clients.summary.generate', props.client.id), {
        preserveScroll: true,
        onFinish: () => {
            processingSummary.value = false;
        }
    });
};
const copied = ref(false);
const copyToClipboard = async () => {
    try {
        await navigator.clipboard.writeText(googleMapsUrl.value);
        copied.value = true;
        setTimeout(() => copied.value = false, 2000);
    } catch (err) {
        console.error('Error al copiar: ', err);
    }
};

const renderCommentText = (text) => {
    if (!text) return '';
    const escaped = text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
    const urlRegex = /(https?:\/\/[^\s]+)/g;
    return escaped.replace(urlRegex, (url) => {
        return `<a href="${url}" target="_blank" rel="noopener noreferrer" class="text-[#465FFF] font-semibold underline underline-offset-2 hover:text-[#3641F5] break-all">${url}</a>`;
    });
};
</script>

<template>
    <Head :title="client.razon_social" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- Header TailAdmin -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="size-11 sm:size-12 rounded-xl flex items-center justify-center font-bold text-base shadow-theme-xs shrink-0"
                        :class="client.tipo_persona === 'fisica' ? 'bg-[#ECF3FF] text-[#465FFF]' : 'bg-[#E8F8F0] text-[#12B76A]'">
                        <svg v-if="client.tipo_persona === 'fisica'" class="size-5 sm:size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <svg v-else class="size-5 sm:size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                            <h1 class="text-lg sm:text-2xl font-bold text-gray-800 tracking-tight break-words">{{ client.razon_social }}</h1>
                            <span class="rounded-md bg-gray-100 px-2 py-0.5 text-[11px] sm:text-xs font-mono font-medium text-gray-600 border border-gray-200">
                                {{ client.rfc }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5">{{ client.tipo_persona === 'fisica' ? 'Persona Física' : 'Persona Moral' }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 w-full sm:w-auto sm:flex sm:items-center">
                    <Link :href="route('clients.index')" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3 sm:px-4 py-2 sm:py-2.5 text-xs sm:text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 w-full sm:w-auto">
                        Volver
                    </Link>
                    <Link :href="route('clients.edit', client.id)" class="inline-flex items-center justify-center rounded-lg bg-[#465FFF] px-3 sm:px-4 py-2 sm:py-2.5 text-xs sm:text-sm font-medium text-white shadow-theme-xs hover:bg-[#3641F5] w-full sm:w-auto">
                        Editar Cliente
                    </Link>
                </div>
            </div>

            <!-- Segmented Control Tabs (Mobile Only) -->
            <div class="lg:hidden flex rounded-xl bg-gray-200/80 p-1 select-none">
                <button 
                    type="button"
                    @click="activeMobileTab = 'bitacora'"
                    class="flex-1 py-2 text-xs font-bold rounded-lg transition-all flex items-center justify-center gap-1.5"
                    :class="activeMobileTab === 'bitacora' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                >
                    <svg class="size-4" :class="activeMobileTab === 'bitacora' ? 'text-[#465FFF]' : 'text-gray-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                    </svg>
                    Bitácora y Actividad
                    <span v-if="client.comments?.length" class="ml-1 px-1.5 py-0.2 rounded-full text-[10px] bg-[#ECF3FF] text-[#465FFF] font-bold">
                        {{ client.comments.length }}
                    </span>
                </button>
                <button 
                    type="button"
                    @click="activeMobileTab = 'expediente'"
                    class="flex-1 py-2 text-xs font-bold rounded-lg transition-all flex items-center justify-center gap-1.5"
                    :class="activeMobileTab === 'expediente' ? 'bg-white text-gray-900 shadow-theme-xs' : 'text-gray-600 hover:text-gray-900'"
                >
                    <svg class="size-4" :class="activeMobileTab === 'expediente' ? 'text-[#12B76A]' : 'text-gray-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Expediente y Datos
                </button>
            </div>

            <!-- Contenido Principal: Grid de 2 Columnas -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                
                <!-- Columna Izquierda: Expediente Digital (5 columnas) -->
                <div 
                    class="lg:col-span-5 space-y-6"
                    :class="activeMobileTab === 'expediente' ? 'block' : 'hidden lg:block'"
                >
                    
                    <!-- Datos Fiscales Card -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                        <div class="border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                Información Fiscal
                            </h3>
                        </div>
                        <dl class="space-y-3 text-sm">
                            <div>
                                <dt class="text-xs font-medium text-gray-400">Régimen Fiscal</dt>
                                <dd class="text-gray-800 font-medium mt-0.5">{{ client.regimen_fiscal || 'Sin régimen especificado' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium text-gray-400">Constancia del SAT</dt>
                                <dd class="mt-1">
                                    <a v-if="client.constancia_path" :href="'/storage/' + client.constancia_path" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg bg-[#ECF3FF] px-3 py-1.5 text-xs font-semibold text-[#465FFF] hover:bg-[#d8e6ff]">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                        Descargar Constancia (PDF)
                                    </a>
                                    <span v-else class="text-xs text-gray-400 italic">No cargada</span>
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Domicilio y Mapa Card -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                        <div class="border-b border-gray-100 pb-3 mb-4 flex items-center justify-between">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                Ubicación
                            </h3>
                            <div class="flex items-center gap-2">
                                <a 
                                    :href="googleMapsUrl" 
                                    target="_blank" 
                                    class="text-xs text-[#12B76A] hover:text-[#0e9a59] font-medium inline-flex items-center gap-1"
                                    title="Abrir en app de Mapas"
                                >
                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                    <span>Abrir Mapa</span>
                                </a>
                                <button 
                                    type="button"
                                    @click="copyToClipboard" 
                                    class="text-xs text-[#465FFF] hover:text-[#3641F5] font-medium inline-flex items-center gap-1"
                                    title="Copiar enlace"
                                >
                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3" /></svg>
                                    <span>{{ copied ? 'Copiado' : 'Copiar' }}</span>
                                </button>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <p class="text-sm font-medium text-gray-800">
                                {{ client.calle }} <span v-if="client.numero_ext">#{{ client.numero_ext }}</span>
                            </p>
                            <p class="text-xs text-gray-500">Col. {{ client.colonia }}, CP {{ client.cp }}</p>
                            <p class="text-xs font-semibold text-gray-700 uppercase">{{ client.municipio }}, {{ client.estado }}</p>

                            <div class="rounded-xl overflow-hidden border border-gray-200 h-44 relative mt-3">
                                <iframe 
                                    width="100%" 
                                    height="100%" 
                                    frameborder="0" 
                                    style="border:0" 
                                    :src="googleMapsEmbedUrl" 
                                    allowfullscreen
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade">
                                </iframe>
                            </div>
                        </div>
                    </div>

                    <!-- Contactos Card -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                        <div class="border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                Contactos Clave
                            </h3>
                        </div>
                        <div v-if="client.contactos && client.contactos.length > 0" class="space-y-3">
                            <div v-for="(contact, idx) in client.contactos" :key="idx" class="rounded-xl border border-gray-100 bg-gray-50/75 p-3.5 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-semibold text-gray-800">{{ contact.nombre }}</span>
                                    <span class="text-[11px] font-medium text-gray-500">{{ contact.puesto || 'Contacto' }}</span>
                                </div>
                                <div v-if="contact.email">
                                    <a :href="'mailto:' + contact.email" class="text-xs text-gray-600 hover:text-[#465FFF] flex items-center gap-1.5 truncate">
                                        <svg class="size-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                        {{ contact.email }}
                                    </a>
                                </div>
                                <div v-if="contact.whatsapp || contact.telefono" class="flex flex-wrap items-center gap-2 pt-0.5">
                                    <a 
                                        v-if="contact.telefono" 
                                        :href="'tel:' + contact.telefono" 
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-gray-200 text-xs text-gray-700 hover:text-[#465FFF] shadow-theme-xs font-medium"
                                    >
                                        <svg class="size-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                                        {{ contact.telefono }}
                                    </a>
                                    <a 
                                        v-if="contact.whatsapp" 
                                        :href="'https://wa.me/52' + contact.whatsapp.replace(/\D/g, '')" 
                                        target="_blank" 
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#E8F8F0] border border-[#12B76A]/20 text-xs text-[#12B76A] hover:bg-[#d0f2df] shadow-theme-xs font-semibold"
                                    >
                                        WhatsApp
                                    </a>
                                </div>
                            </div>
                        </div>
                        <p v-else class="text-xs text-gray-400 italic">No hay contactos registrados.</p>
                    </div>

                    <!-- Acceso Remoto Card -->
                    <div v-if="client.remote_access_system" class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs">
                        <div class="border-b border-gray-100 pb-3 mb-4">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                Asistencia Remota
                            </h3>
                        </div>
                        <div class="rounded-xl border border-gray-100 bg-gray-50/75 p-3.5 space-y-2">
                            <p class="text-sm font-semibold text-gray-800">{{ client.remote_access_system }}</p>
                            <div v-if="client.remote_access_id" class="text-xs text-gray-600">
                                <span class="font-medium text-gray-400 block mb-0.5">ID:</span>
                                <span class="font-mono bg-white px-2 py-1 rounded border border-gray-200 inline-block">{{ client.remote_access_id }}</span>
                            </div>
                            <div v-if="client.remote_access_password" class="text-xs text-gray-600">
                                <span class="font-medium text-gray-400 block mb-0.5">PIN / Clave:</span>
                                <span class="font-mono bg-white px-2 py-1 rounded border border-gray-200 inline-block">{{ client.remote_access_password }}</span>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Columna Derecha: Bitácora y Comentarios (7 columnas) -->
                <div 
                    class="lg:col-span-7 rounded-2xl border border-gray-200 bg-white shadow-theme-xs flex flex-col min-h-[420px] lg:min-h-[640px]"
                    :class="activeMobileTab === 'bitacora' ? 'block' : 'hidden lg:block'"
                >
                    <!-- Encabezado Bitácora -->
                    <div class="p-3.5 sm:p-5 border-b border-gray-100 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-semibold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-[#465FFF]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                </svg>
                                Bitácora de Actividad
                            </h3>
                            <span v-if="selectedDate" class="inline-flex items-center gap-1 rounded-full bg-[#ECF3FF] px-2.5 py-0.5 text-xs font-semibold text-[#465FFF]">
                                {{ formatJustDate(selectedDate) }}
                                <button @click="selectedDate = null" class="hover:text-red-600 font-bold ml-1">✕</button>
                            </span>
                        </div>

                        <button @click="showCalendar = true" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50">
                            <svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            Filtrar por Fecha
                        </button>
                    </div>

                    <!-- Resumen IA opcional -->
                    <div v-if="client.ai_summary" class="p-3.5 sm:p-5 border-b border-gray-100 bg-[#F9FAFB]">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-[#465FFF] flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                                Resumen con IA
                            </span>
                            <button @click="refreshSummary" :disabled="processingSummary" class="text-xs text-gray-400 hover:text-[#465FFF] disabled:opacity-50">
                                <span v-if="processingSummary">Actualizando...</span>
                                <span v-else>Actualizar</span>
                            </button>
                        </div>
                        <p class="text-xs text-gray-600 leading-relaxed whitespace-pre-line">{{ client.ai_summary }}</p>
                    </div>

                    <!-- Lista de Comentarios -->
                    <div class="flex-1 p-3.5 sm:p-5 space-y-3.5 overflow-y-auto max-h-[55vh] sm:max-h-[520px] lg:max-h-[600px] no-scrollbar">
                        <div v-if="filteredComments.length === 0" class="py-12 text-center">
                            <svg class="w-12 h-12 text-gray-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                            </svg>
                            <p class="text-sm font-medium text-gray-500">No hay actividad registrada.</p>
                        </div>

                        <div v-for="comment in filteredComments" :key="comment.id" class="flex gap-2.5 sm:gap-3">
                            <div class="size-8 sm:size-9 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center text-xs font-semibold text-gray-700 shrink-0 overflow-hidden mt-0.5">
                                <img v-if="comment.user.foto_path" :src="'/storage/' + comment.user.foto_path" class="h-full w-full object-cover" />
                                <span v-else>{{ getInitials(comment.user.name) }}</span>
                            </div>
                            <div class="flex-1 min-w-0 rounded-2xl bg-gray-50/80 p-3 sm:p-4 border border-gray-200/80 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs sm:text-sm font-bold text-gray-900 truncate">{{ comment.user.name }}</span>
                                    <span class="text-[11px] text-gray-400 font-medium shrink-0">{{ formatDate(comment.created_at) }}</span>
                                </div>
                                <div class="text-xs sm:text-sm text-gray-800 leading-relaxed whitespace-pre-wrap break-words" v-html="renderCommentText(comment.content)"></div>
                                <div v-if="comment.file_path" class="mt-2.5 pt-1">
                                    <img v-if="isImage(comment.file_path)" :src="getFileUrl(comment.file_path)" class="max-w-full sm:max-w-xs rounded-xl border border-gray-200 shadow-theme-xs cursor-pointer hover:opacity-95" onclick="window.open(this.src)" />
                                    <a v-else :href="getFileUrl(comment.file_path)" target="_blank" class="inline-flex items-center gap-2 rounded-lg bg-white border border-gray-200 px-3 py-1.5 text-xs font-medium text-[#465FFF] shadow-theme-xs hover:bg-gray-50">
                                        <svg class="size-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                        Descargar archivo adjunto
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Input / Formulario de Envío Ergonómico -->
                    <div class="p-3 sm:p-4 border-t border-gray-100 bg-gray-50/40 rounded-b-2xl">
                        <div v-if="form.file" class="flex items-center justify-between bg-[#ECF3FF] px-3 py-1.5 rounded-lg mb-2 text-xs text-[#465FFF]">
                            <div class="flex items-center gap-1.5 truncate">
                                <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                </svg>
                                <span class="truncate">{{ form.file.name }}</span>
                            </div>
                            <button type="button" @click="removeFile" class="text-gray-400 hover:text-red-500 font-bold ml-2">✕</button>
                        </div>

                        <form @submit.prevent="submitComment" class="space-y-2.5">
                            <input type="file" ref="fileInput" @change="handleFileChange" class="hidden" accept="image/*,.pdf,.doc,.docx">
                            
                            <textarea 
                                v-model="form.content" 
                                rows="2" 
                                placeholder="Escribe un comentario, nota o llamada con el cliente..." 
                                class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 placeholder:text-gray-400 shadow-theme-xs focus:border-[#465FFF] focus:outline-none focus:ring-3 focus:ring-[#465FFF]/10 resize-none transition-all"
                                required
                            ></textarea>

                            <div class="flex items-center justify-between gap-2">
                                <button 
                                    type="button" 
                                    @click="triggerFileInput" 
                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 shadow-theme-xs transition-colors" 
                                    title="Adjuntar archivo o imagen"
                                >
                                    <svg class="size-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                    </svg>
                                    <span>Adjuntar</span>
                                </button>

                                <button 
                                    type="submit" 
                                    :disabled="!form.content && !form.file" 
                                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#465FFF] px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-[#3641F5] disabled:opacity-50 transition-colors"
                                >
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                    </svg>
                                    <span>Publicar Nota</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>

        <!-- Modal Calendario -->
        <Teleport to="body">
            <div v-if="showCalendar" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/50 backdrop-blur-sm">
                <div class="bg-white rounded-2xl shadow-theme-lg border border-gray-200 max-w-sm w-full p-6">
                    <div class="flex justify-between items-center mb-4">
                        <span class="text-xs font-semibold text-gray-500 uppercase">{{ monthNames[month] }} {{ year }}</span>
                        <div class="flex items-center gap-1">
                            <button @click="prevMonth" class="p-1 text-gray-500 hover:text-gray-800 rounded">‹</button>
                            <button @click="nextMonth" class="p-1 text-gray-500 hover:text-gray-800 rounded">›</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-7 gap-1 text-center text-xs">
                        <span v-for="d in ['D','L','M','M','J','V','S']" :key="d" class="font-semibold text-gray-400 py-1">{{ d }}</span>
                        <div v-for="(date, i) in calendarDays" :key="i" class="p-1">
                            <button v-if="date" @click="selectDay(date)" class="w-8 h-8 rounded-lg flex items-center justify-center text-xs transition-colors"
                                :class="[
                                    selectedDate && date.getTime() === selectedDate.getTime() ? 'bg-[#465FFF] text-white font-bold' : 'hover:bg-gray-100 text-gray-700',
                                    hasNotes(date) && (!selectedDate || date.getTime() !== selectedDate.getTime()) ? 'border border-[#465FFF] text-[#465FFF] font-semibold' : ''
                                ]">
                                {{ date.getDate() }}
                            </button>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100 flex justify-end">
                        <button @click="showCalendar = false" class="text-xs font-semibold text-gray-600 hover:text-gray-800">
                            Cerrar
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </AuthenticatedLayout>
</template>
