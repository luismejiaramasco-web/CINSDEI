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

// === LÓGICA DE GOOGLE MAPS ===
const googleMapsQuery = computed(() => {
    const c = props.client;
    // Limpiamos campos nulos o vacíos para un query más limpio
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
    // Usamos una versión más robusta del URL de embebido gratuito
    return `https://maps.google.com/maps?q=${encodeURIComponent(googleMapsQuery.value)}&t=&z=15&ie=UTF8&iwloc=B&output=embed`;
});

// === LÓGICA CALENDARIO ===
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
// Helper para obtener YYYY-MM-DD en hora local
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

// === LÓGICA COMENTARIOS ===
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

// Helpers
const formatDate = (dateString) => {
    if (!dateString) return '';
    return new Intl.DateTimeFormat('es-MX', { 
        day: 'numeric', 
        month: 'long', 
        hour: '2-digit', 
        minute: '2-digit',
        hour12: true 
    }).format(new Date(dateString));
};
const formatJustDate = (date) => {
    if(!date) return '';
    return new Intl.DateTimeFormat('es-MX', { 
        weekday: 'long',
        day: 'numeric', 
        month: 'long',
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

// === LÓGICA RESUMEN IA ===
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
</script>

<template>
    <Head :title="client.razon_social" />

    <AuthenticatedLayout>
        <div class="min-h-screen py-4 px-3 sm:px-5 lg:px-6 bg-gray-100 flex flex-col gap-4 text-left">
            
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3 bg-white p-4 rounded-xl shadow-lg border border-gray-300">
                <div class="flex items-center gap-3 w-full md:w-auto">
                    <div class="h-10 w-10 sm:h-12 sm:w-12 rounded-xl flex items-center justify-center text-white font-bold text-base sm:text-lg shadow-md shrink-0 border-2 border-white ring-2"
                        :class="client.tipo_persona === 'fisica' ? 'bg-[#0091DA] ring-[#0091DA]' : 'bg-[#84BD00] ring-[#84BD00]'">
                        <svg v-if="client.tipo_persona === 'fisica'" class="w-6 h-6 sm:w-7 sm:h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        <svg v-else class="w-6 h-6 sm:w-7 sm:h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-lg sm:text-2xl font-black text-gray-900 leading-tight truncate">{{ client.razon_social }}</h2>
                        <div class="flex items-center gap-2 mt-0.5 sm:mt-1">
                            <span class="text-gray-900 font-mono text-[10px] sm:text-xs font-extrabold bg-gray-100 px-2.5 py-0.5 rounded border border-gray-300 shadow-sm">{{ client.rfc }}</span>
                        </div>
                    </div>
                </div>
                
                <div class="flex gap-2 w-full md:w-auto">
                    <Link :href="route('dashboard')" class="flex-1 md:flex-none justify-center px-4 py-3 sm:px-6 rounded-xl bg-white border-2 border-gray-200 text-gray-900 font-bold text-sm hover:text-[#0091DA] hover:border-[#0091DA] hover:bg-white shadow-sm transition-all text-center flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg> Volver
                    </Link>
                    <Link :href="route('clients.edit', client.id)" class="flex-1 md:flex-none justify-center px-4 py-3 sm:px-6 rounded-xl bg-[#E30613] text-white font-bold text-sm hover:bg-[#c40510] hover:shadow-lg shadow-md text-center flex items-center gap-2 border-2 border-[#E30613]">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg> Editar
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 lg:h-[85vh] lg:min-h-[700px]">
                
                <div class="lg:col-span-4 bg-white rounded-xl shadow-lg border border-gray-300 flex flex-col overflow-hidden h-auto lg:h-full">
                    <div class="h-1.5 w-full bg-gradient-to-r from-[#0091DA] via-[#84BD00] to-[#FFC20E] shrink-0"></div>
                    
                    <div class="p-4 border-b border-gray-200 bg-gray-50 flex items-center gap-2 shrink-0">
                        <svg class="w-5 h-5 text-gray-900" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 19a2 2 0 01-2-2V7a2 2 0 012-2h4l2 2h4a2 2 0 012 2v1M5 19h14a2 2 0 002-2v-5a2 2 0 00-2-2H9a2 2 0 00-2 2v5a2 2 0 01-2 2z" /></svg>
                        <span class="text-base font-black text-gray-900 tracking-tight">Expediente Digital</span>
                    </div>

                    <div class="flex-1 lg:overflow-y-auto custom-scrollbar p-4 space-y-6 bg-white">
                        
                        <div class="space-y-3">
                            <h4 class="text-xs uppercase text-gray-800 font-black tracking-widest border-b border-gray-100 pb-1.5 flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#0091DA]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg> Fiscal
                            </h4>
                            <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 space-y-3">
                                <div><span class="text-[10px] text-gray-500 font-bold uppercase block mb-0.5">Razón Social</span><p class="text-sm font-bold text-gray-900 break-words">{{ client.razon_social }}</p></div>
                                <div><span class="text-[10px] text-gray-500 font-bold uppercase block mb-0.5">RFC</span><p class="text-sm font-mono font-bold text-gray-900">{{ client.rfc }}</p></div>
                                <div><span class="text-[10px] text-gray-500 font-bold block mb-0.5">Régimen</span><p class="text-xs font-bold text-gray-900 break-words">{{ client.regimen_fiscal || 'N/A' }}</p></div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <h4 class="text-xs text-gray-800 font-black tracking-widest border-b border-gray-100 pb-1.5 flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#E30613]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg> Ubicación
                            </h4>
                            <div class="space-y-3">
                                <a :href="googleMapsUrl" target="_blank" class="block bg-white border border-gray-200 p-4 rounded-xl hover:border-[#0091DA] hover:shadow-lg transition-all group cursor-pointer relative overflow-hidden">
                                    <div class="absolute top-2 right-2 flex gap-2">
                                        <button 
                                            type="button"
                                            @click.stop.prevent="copyToClipboard" 
                                            class="p-1.5 rounded-lg bg-white border border-gray-200 text-gray-500 hover:text-[#25D366] hover:border-[#25D366] transition-all hover:shadow-md relative group/copy"
                                            title="Copiar enlace para WhatsApp"
                                        >
                                            <svg v-if="!copied" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3" /></svg>
                                            <svg v-else class="w-3.5 h-3.5 text-[#25D366]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>
                                            
                                            <span v-if="copied" class="absolute -top-7 left-1/2 -translate-x-1/2 bg-gray-900 text-white text-[9px] px-2 py-0.5 rounded font-black whitespace-nowrap">¡Copiado!</span>
                                        </button>
                                        <div class="p-1.5 text-[#0091DA] opacity-0 group-hover:opacity-100 transition-opacity">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <p class="font-bold text-gray-900 text-sm group-hover:text-[#0091DA] transition-colors">
                                            {{ client.calle }} 
                                            <span v-if="client.numero_ext">#{{ client.numero_ext }}</span>
                                        </p>
                                        <p class="text-[11px] text-gray-700 font-medium">Col. {{ client.colonia }}, CP {{ client.cp }}</p>
                                    </div>
                                    <div class="pt-2 border-t border-gray-100">
                                        <p class="text-[11px] font-black text-gray-900 mt-0.5 uppercase tracking-wide group-hover:text-[#0091DA]">{{ client.municipio }}, {{ client.estado }}</p>
                                    </div>
                                </a>

                                <!-- MAPA EMBEBIDO -->
                                <div class="rounded-xl overflow-hidden border-2 border-gray-200 shadow-inner h-32 sm:h-48 relative group">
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
                                    <div class="absolute inset-0 bg-transparent pointer-events-none group-hover:bg-blue-500/5 transition-colors"></div>
                                </div>
                            </div>
                        </div>

                        <!-- APARTADO DE DOCUMENTACIÓN -->
                        <div class="space-y-3">
                            <h4 class="text-xs text-gray-800 font-black tracking-widest border-b border-gray-100 pb-1.5 flex items-center gap-2 uppercase">
                                <svg class="w-4 h-4 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg> Documentación Oficial
                            </h4>
                            
                            <!-- ESTADO: ARCHIVO CARGADO -->
                            <div v-if="client.constancia_path" class="bg-gradient-to-br from-gray-900 to-slate-800 p-5 rounded-2xl shadow-xl border border-gray-700 relative overflow-hidden group">
                                <div class="absolute -right-4 -bottom-4 opacity-10 group-hover:rotate-12 transition-transform duration-700">
                                    <svg class="w-32 h-32 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                </div>
                                <div class="relative z-10">
                                    <div class="flex items-center gap-3 mb-4">
                                        <div class="p-2 bg-red-600 rounded-xl text-white shadow-lg shadow-red-600/20">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                        </div>
                                        <div>
                                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Situación Fiscal</p>
                                            <p class="text-sm font-bold text-white leading-tight">Constancia del SAT</p>
                                        </div>
                                    </div>
                                    <a :href="'/storage/' + client.constancia_path" target="_blank" class="flex items-center justify-center gap-3 w-full py-3 bg-white hover:bg-red-600 text-gray-900 hover:text-white rounded-xl font-black text-xs uppercase tracking-widest transition-all shadow-lg active:scale-95">
                                        Visualizar Documento (PDF) 
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                                    </a>
                                </div>
                            </div>

                            <!-- ESTADO: SIN ARCHIVO -->
                            <div v-else class="bg-gray-50 p-6 rounded-2xl border-2 border-dashed border-gray-200 flex flex-col items-center text-center gap-4 group hover:border-[#0091DA] transition-all">
                                <div class="p-3 bg-white rounded-xl text-gray-300 group-hover:text-[#0091DA] transition-colors shadow-sm">
                                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" /></svg>
                                </div>
                                <div>
                                    <p class="text-xs font-black text-gray-900 uppercase tracking-tight">Carga Pendiente</p>
                                    <p class="text-[10px] text-gray-500 font-bold mt-1">Sube la Constancia de Situación Fiscal para completar el expediente.</p>
                                </div>
                                <Link :href="route('clients.edit', client.id)" class="text-[10px] font-black text-[#0091DA] hover:underline uppercase tracking-widest mt-2 flex items-center gap-1">
                                    Cargar ahora <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                                </Link>
                            </div>
                        </div>

                        <!-- EXPEDIENTE DE COTIZACIONES -->
                        <div v-if="$page.props.auth.user.rol !== 'atencion_al_cliente'" class="space-y-3">
                            <h4 class="text-xs text-gray-800 font-black tracking-widest border-b border-gray-100 pb-1.5 flex items-center gap-2 uppercase">
                                <svg class="w-4 h-4 text-[#0091DA]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 2v-6m-8-2h12a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z" /></svg> Historial de Cotizaciones
                            </h4>
                            
                            <div v-if="client.quotations && client.quotations.length > 0" class="space-y-2">
                                <div v-for="q in client.quotations" :key="q.id" class="bg-gray-50 border border-gray-200 rounded-xl p-3 flex justify-between items-center hover:shadow-md hover:border-blue-300 transition-all group">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 mb-0.5">
                                            <span class="text-[10px] font-black text-gray-900 uppercase tracking-tighter">{{ q.serie?.prefijo }}{{ String(q.folio).padStart(4, '0') }}</span>
                                            <span :class="q.status === 'enviado' ? 'bg-blue-50 text-blue-600 border-blue-100' : 'bg-gray-100 text-gray-500 border-gray-200'" class="text-[8px] font-black border px-1.5 py-0.5 rounded uppercase">{{ q.status }}</span>
                                        </div>
                                        <p class="text-[11px] font-black text-[#84BD00] leading-none">${{ Number(q.total).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }} <span class="text-[9px] text-gray-400 font-bold ml-1 uppercase">{{ q.moneda }}</span></p>
                                        <p class="text-[8px] text-gray-400 font-bold mt-1 uppercase">{{ formatDate(q.created_at) }}</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a :href="route('quotations.view', q.id)" target="_blank" class="p-2 rounded-lg bg-white border border-gray-200 text-[#0091DA] hover:bg-[#0091DA] hover:text-white transition-all shadow-sm" title="Ver PDF">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="bg-gray-50 p-4 rounded-xl border border-dashed border-gray-200 text-center">
                                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest">Sin cotizaciones registradas</p>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <h4 class="text-xs text-gray-800 font-black tracking-widest border-b border-gray-100 pb-1.5 flex items-center gap-2 uppercase">
                                <svg class="w-4 h-4 text-[#84BD00]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg> Contactos
                            </h4>
                            <div v-if="client.contactos && client.contactos.length > 0" class="space-y-3">
                                <div v-for="(contact, idx) in client.contactos" :key="idx" class="bg-white border border-gray-200 p-4 rounded-xl shadow-sm hover:shadow-md transition-all hover:border-[#84BD00]/50 group">
                                    <p class="text-sm font-bold text-gray-900 group-hover:text-[#84BD00] transition-colors">{{ contact.nombre }}</p>
                                    <p class="text-[10px] text-gray-500 font-bold mb-2 uppercase tracking-wide">{{ contact.puesto || 'Sin puesto' }}</p>
                                    <div class="space-y-1.5 pt-1.5 border-t border-gray-100">
                                        <div v-if="contact.email" class="text-xs text-gray-700 font-medium flex items-center gap-2 truncate hover:text-[#0091DA] transition-colors cursor-pointer break-all">
                                            <svg class="w-3.5 h-3.5 text-gray-400 group-hover:text-[#0091DA] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 00-2-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg> {{ contact.email }}
                                        </div>
                                        <div v-if="contact.whatsapp" class="text-xs text-gray-700 font-medium flex items-center gap-2">
                                            <svg class="w-3.5 h-3.5 text-[#84BD00] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg> {{ contact.whatsapp }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ACCESO REMOTO -->
                        <div v-if="client.remote_access_system" class="space-y-3">
                            <h4 class="text-xs text-gray-800 font-black tracking-widest border-b border-gray-100 pb-1.5 flex items-center gap-2 uppercase">
                                <svg class="w-4 h-4 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg> Acceso Remoto
                            </h4>
                            <div class="bg-purple-50 border border-purple-100 p-4 rounded-xl shadow-sm text-left">
                                <p class="text-sm font-bold text-gray-900">{{ client.remote_access_system }}</p>
                                <div class="space-y-1.5 mt-2">
                                    <div v-if="client.remote_access_id" class="text-xs font-medium text-gray-700 flex flex-col">
                                        <span class="text-[10px] text-gray-500 font-bold uppercase tracking-wide">ID de Conexión</span>
                                        <span class="font-mono bg-white px-2 py-1 rounded border border-gray-200 w-max mt-0.5">{{ client.remote_access_id }}</span>
                                    </div>
                                    <div v-if="client.remote_access_password" class="text-xs font-medium text-gray-700 flex flex-col mt-2">
                                        <span class="text-[10px] text-gray-500 font-bold uppercase tracking-wide">Contraseña</span>
                                        <span class="font-mono bg-white px-2 py-1 rounded border border-gray-200 w-max mt-0.5">{{ client.remote_access_password }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-8 bg-white rounded-2xl shadow-xl border border-gray-300 flex flex-col h-[600px] lg:h-full overflow-hidden relative">
                    <div class="h-2 w-full bg-[#0091DA] shrink-0"></div>

                    <div class="p-4 border-b border-gray-200 bg-gray-50 flex justify-between items-center shrink-0 z-20">
                        <div class="flex items-center gap-3">
                            <span class="font-black text-gray-900 flex items-center gap-2 text-base sm:text-lg text-left">
                                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-[#0091DA]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" /></svg>
                                <span>Bitácora</span>
                            </span>
                            <div v-if="selectedDate" class="flex items-center gap-2 bg-[#FFC20E] text-white px-2.5 py-1 rounded-full text-[10px] sm:text-xs font-bold animate-fade-in shadow-md">
                                <span>{{ formatJustDate(selectedDate) }}</span>
                                <button @click="selectedDate = null" class="hover:text-red-600 ml-1 font-black transition-colors"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                            </div>
                        </div>
                        <button @click="showCalendar = true" class="text-[10px] sm:text-xs font-bold px-3 py-2 rounded-xl border-2 transition-all flex items-center gap-2 shadow-sm uppercase tracking-wide hover:shadow-md bg-white text-gray-700 border-gray-300 hover:border-[#0091DA] hover:text-[#0091DA]">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            <span class="hidden sm:inline">Filtrar por Fecha</span>
                        </button>
                    </div>

                    <Teleport to="body">
                        <div v-if="showCalendar" class="fixed inset-0 z-[100] flex items-center justify-center p-4 backdrop-blur-sm bg-gray-900/50 transition-all">
                            <div class="absolute inset-0" @click="showCalendar = false"></div>
                            <div class="bg-white rounded-2xl shadow-2xl border border-gray-300 max-w-md w-full relative z-10 overflow-hidden transform transition-all animate-fade-in scale-100">
                                <div class="p-6 bg-white text-left">
                                    <div class="flex justify-between items-center mb-6 px-1">
                                        <h4 class="text-[10px] font-black uppercase text-gray-400 tracking-widest">Selecciona un día</h4>
                                        <div class="flex items-center gap-3 bg-gray-50 px-3 py-2 rounded-xl border border-gray-200">
                                            <button @click="prevMonth" class="p-1.5 hover:bg-white hover:shadow-sm rounded-lg text-gray-500 hover:text-[#0091DA] transition-all"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg></button>
                                            <span class="text-xs font-black text-gray-900 w-28 text-center select-none uppercase tracking-wide">{{ monthNames[month] }} {{ year }}</span>
                                            <button @click="nextMonth" class="p-1.5 hover:bg-white hover:shadow-sm rounded-lg text-gray-500 hover:text-[#0091DA] transition-all"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg></button>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-7 gap-3 sm:gap-4 text-center">
                                        <div v-for="d in ['Do','Lu','Ma','Mi','Ju','Vi','Sa']" :key="d" class="text-[10px] uppercase font-bold text-gray-400 py-1">{{ d }}</div>
                                        <div v-for="(date, i) in calendarDays" :key="i" class="aspect-square flex items-center justify-center relative">
                                            <button v-if="date" @click="selectDay(date)" class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold transition-all relative z-10 border-2" 
                                                :class="[selectedDate && date.getTime() === selectedDate.getTime() ? 'bg-[#FFC20E] text-white shadow-lg border-[#FFC20E] scale-110' : 'hover:bg-gray-50 hover:text-[#E30613] hover:border-gray-200 text-gray-600 bg-transparent border-transparent', hasNotes(date) && (!selectedDate || date.getTime() !== selectedDate.getTime()) ? 'text-[#E30613] bg-red-50 border-red-100 font-extrabold' : '']">{{ date.getDate() }}</button>
                                            <div v-if="date && hasNotes(date) && (!selectedDate || date.getTime() !== selectedDate.getTime())" class="absolute top-0 right-0 w-2.5 h-2.5 rounded-full bg-[#E30613] border-2 border-white shadow-sm transform translate-x-1 -translate-y-1"></div>
                                        </div>
                                    </div>
                                    <div class="mt-8 text-center border-t border-gray-100 pt-4">
                                        <button @click="showCalendar = false" class="text-xs font-black text-gray-400 hover:text-gray-900 uppercase tracking-widest transition-colors">Cerrar Calendario</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </Teleport>

                    <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4 sm:space-y-6 custom-scrollbar bg-white min-h-0 relative text-left">
                        
                        <!-- AI SUMMARY CARD -->
                        <div v-if="client.ai_summary" class="relative group mb-4">
                            <div class="absolute -inset-0.5 bg-gradient-to-r from-[#0091DA] via-[#84BD00] to-[#FFC20E] rounded-xl blur opacity-10 group-hover:opacity-25 transition duration-1000 group-hover:duration-200"></div>
                            <div class="relative bg-white/80 backdrop-blur-xl border border-gray-200 rounded-xl p-4 sm:p-5 shadow-sm overflow-hidden text-left">
                                <div class="flex justify-between items-start mb-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="p-1.5 bg-gradient-to-br from-blue-500 to-purple-600 rounded-lg text-white shadow-md animate-pulse">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <h3 class="text-xs font-black text-gray-900 uppercase tracking-widest">Resumen Inteligente</h3>
                                            <p class="text-[9px] text-gray-400 font-bold uppercase tracking-tighter">Gemini AI</p>
                                        </div>
                                    </div>
                                    <button 
                                        @click="refreshSummary" 
                                        :disabled="processingSummary"
                                        class="p-2 text-gray-400 hover:text-[#0091DA] transition-all hover:bg-blue-50 rounded-full disabled:opacity-50"
                                        title="Actualizar resumen"
                                    >
                                        <svg :class="{'animate-spin': processingSummary}" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                    </button>
                                </div>
                                <div class="prose prose-sm max-w-none text-gray-700 font-medium leading-relaxed">
                                    <p v-for="(paragraph, index) in client.ai_summary.split('\n')" :key="index" class="mb-2 last:mb-0">
                                        {{ paragraph }}
                                    </p>
                                </div>
                                <div v-if="processingSummary" class="absolute inset-0 bg-white/60 backdrop-blur-sm flex items-center justify-center z-10">
                                    <div class="flex flex-col items-center gap-3">
                                        <div class="flex gap-1">
                                            <div class="w-2 h-2 bg-[#0091DA] rounded-full animate-bounce [animation-delay:-0.3s]"></div>
                                            <div class="w-2 h-2 bg-[#84BD00] rounded-full animate-bounce [animation-delay:-0.15s]"></div>
                                            <div class="w-2 h-2 bg-[#FFC20E] rounded-full animate-bounce"></div>
                                        </div>
                                        <span class="text-xs font-black text-gray-400 uppercase tracking-widest">Analizando comentarios...</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-if="filteredComments.length === 0" class="absolute inset-0 flex flex-col items-center justify-center text-gray-400">
                            <svg class="w-20 h-20 sm:w-24 sm:h-24 mb-5 text-gray-200" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                            <p class="text-base sm:text-lg font-bold text-gray-500">No hay actividad registrada.</p>
                            <button v-if="selectedDate" @click="selectedDate = null" class="mt-4 text-sm font-bold text-[#0091DA] hover:text-[#007bb8] underline uppercase tracking-wide transition-colors">Ver todo el historial</button>
                        </div>

                        <div v-for="comment in filteredComments" :key="comment.id" class="flex flex-col sm:flex-row gap-2 sm:gap-4 group animate-fade-in-up border-b sm:border-b-0 pb-3 sm:pb-0 border-gray-100 last:border-0 text-left">
                            
                            <div class="flex items-center gap-2.5 sm:hidden mb-1.5">
                                <div class="h-7 w-7 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center text-[10px] font-bold shrink-0 overflow-hidden">
                                    <img v-if="comment.user.foto_path" :src="'/storage/' + comment.user.foto_path" class="h-full w-full object-cover" />
                                    <span v-else class="text-[#0091DA]">{{ getInitials(comment.user.name) }}</span>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-gray-900 text-xs font-bold">{{ comment.user.name }}</span>
                                    <span class="text-[#0091DA] text-[9px] font-bold uppercase tracking-wide">{{ formatDate(comment.created_at) }}</span>
                                </div>
                            </div>

                            <div class="hidden sm:flex h-10 w-10 rounded-full bg-gray-100 border border-gray-200 items-center justify-center text-xs font-bold shrink-0 mt-0.5 overflow-hidden shadow-sm">
                                <img v-if="comment.user.foto_path" :src="'/storage/' + comment.user.foto_path" class="h-full w-full object-cover" />
                                <span v-else class="text-[#0091DA]">{{ getInitials(comment.user.name) }}</span>
                            </div>
                            
                            <div class="flex-1 max-w-5xl">
                                <div class="hidden sm:flex items-baseline justify-between mb-1 pl-0.5 gap-1">
                                    <div class="flex items-center gap-2 sm:gap-2.5">
                                        <span class="text-gray-900 text-xs sm:text-sm font-bold">{{ comment.user.name }}</span>
                                        <span class="text-[9px] sm:text-[10px] text-gray-400">•</span>
                                        <span class="text-[#0091DA] text-[9px] sm:text-[10px] font-bold uppercase tracking-wide">{{ formatDate(comment.created_at) }}</span>
                                    </div>
                                </div>

                                <div class="bg-gray-50 p-3 sm:p-4 rounded-xl rounded-tl-none border border-gray-200 text-gray-800 text-xs sm:text-sm leading-relaxed shadow-sm hover:shadow-md transition-all hover:border-blue-200 hover:bg-blue-50/20">
                                    <p class="font-medium text-gray-800 break-words">{{ comment.content }}</p>
                                    
                                    <div v-if="comment.file_path" class="mt-4 sm:mt-5">
                                        <img v-if="isImage(comment.file_path)" :src="getFileUrl(comment.file_path)" class="max-w-full sm:max-w-sm rounded-xl border-2 border-white shadow-md cursor-zoom-in hover:scale-105 transition-transform" onclick="window.open(this.src)" />
                                        <a v-else :href="getFileUrl(comment.file_path)" target="_blank" class="flex items-center gap-3 sm:gap-5 p-3 sm:p-4 bg-white border border-gray-200 rounded-xl hover:border-[#0091DA] hover:shadow-lg transition-all group/file w-fit">
                                            <div class="h-10 w-10 sm:h-12 sm:w-12 rounded-lg bg-red-50 flex items-center justify-center text-[#E30613] shrink-0 border border-red-100 group-hover/file:bg-[#E30613] group-hover/file:text-white transition-colors">
                                                <svg class="w-6 h-6 sm:w-7 sm:h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                            </div>
                                            <div class="text-xs sm:text-sm">
                                                <p class="font-bold text-gray-900 group-hover/file:text-[#0091DA] transition-colors break-all">Documento Adjunto</p>
                                                <p class="text-gray-500 font-medium">Clic para ver/descargar</p>
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 sm:p-4 bg-white border-t border-gray-200 shrink-0 z-20">
                        <div v-if="form.file" class="flex items-center gap-2 sm:gap-3 bg-blue-50 px-2.5 sm:px-4 py-2 rounded-xl mb-3 text-[10px] sm:text-xs border border-blue-100 w-fit animate-fade-in shadow-sm">
                            <span class="text-[#0091DA] font-bold truncate max-w-[180px] sm:max-w-[220px] flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" /></svg>
                                {{ form.file.name }}
                            </span>
                            <button @click="removeFile" class="text-gray-400 hover:text-[#E30613] font-black transition-colors bg-white rounded-full p-0.5 hover:bg-red-50 hover:shadow-sm"><svg class="w-3 h-3 sm:w-3.5 sm:h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                        </div>

                        <form @submit.prevent="submitComment" class="relative group flex items-end gap-2 sm:gap-3">
                            <input type="file" ref="fileInput" @change="handleFileChange" class="hidden" accept="image/*,.pdf,.doc,.docx">
                            
                            <button type="button" @click="triggerFileInput" class="p-2.5 sm:p-3.5 rounded-xl bg-gray-50 border border-gray-300 hover:bg-white hover:border-[#0091DA] hover:text-[#0091DA] text-gray-500 transition-all shadow-sm hover:shadow-md shrink-0" title="Adjuntar archivo">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" /></svg>
                            </button>

                            <div class="relative flex-1">
                                <input v-model="form.content" type="text" class="w-full bg-gray-50 border border-gray-300 rounded-xl pl-4 sm:pl-5 pr-10 sm:pr-14 py-2.5 sm:py-3.5 text-gray-900 text-xs sm:text-sm font-semibold focus:ring-2 focus:ring-[#0091DA]/20 focus:border-[#0091DA] focus:bg-white placeholder-gray-400 transition-all shadow-inner" placeholder="Escribe una nota..." required>
                                <button type="submit" :disabled="!form.content && !form.file" class="absolute right-1.5 sm:right-2 top-1.5 sm:top-2 p-1 sm:p-1.5 bg-[#0091DA] text-white rounded-lg hover:bg-[#007bb8] transition-all disabled:opacity-50 disabled:scale-95 shadow-md hover:shadow-lg disabled:shadow-none transform active:scale-90">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" /></svg>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 7px; height: 7px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; border: 2px solid #fff; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
.animate-fade-in-up { animation: fadeInUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
</style>