<script setup>
import { Head } from '@inertiajs/vue3';
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

const props = defineProps({
    serverTimeIso: { type: String, required: true },
    kioskToken: { type: String, required: true },
    tipos: { type: Object, default: () => ({}) },
});

// Reloj sincronizado con la hora oficial del servidor (independiente del reloj local de la tablet)
const serverOffsetMs = ref(new Date(props.serverTimeIso).getTime() - Date.now());
const nowTick = ref(Date.now() + serverOffsetMs.value);
let clockTimer = null;

const formattedTime = computed(() =>
    new Intl.DateTimeFormat('es-MX', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    }).format(new Date(nowTick.value))
);

const formattedDate = computed(() =>
    new Intl.DateTimeFormat('es-MX', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date(nowTick.value))
);

// Cámara de la tablet (WebRTC nativo, 0 dependencias)
const videoEl = ref(null);
const canvasEl = ref(null);
const cameraReady = ref(false);
const cameraError = ref('');
const facingMode = ref('user'); // 'user' (frontal) | 'environment' (trasera)
let mediaStream = null;

const stopCamera = () => {
    if (mediaStream) {
        mediaStream.getTracks().forEach((t) => t.stop());
        mediaStream = null;
    }
    cameraReady.value = false;
};

const startCamera = async () => {
    stopCamera();
    cameraError.value = '';
    if (!navigator?.mediaDevices?.getUserMedia) {
        cameraError.value = 'Este navegador no soporta cámara directa. Abre el enlace en Chrome o Safari bajo HTTPS.';
        return;
    }
    try {
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: { ideal: facingMode.value },
                width: { ideal: 960 },
                height: { ideal: 720 },
            },
            audio: false,
        });
        if (videoEl.value) {
            videoEl.value.srcObject = mediaStream;
            await videoEl.value.play();
            cameraReady.value = true;
        }
    } catch {
        cameraError.value = 'Permite el acceso a la cámara en tu tablet y pulsa "Reintentar cámara".';
    }
};

const toggleFacingMode = () => {
    facingMode.value = facingMode.value === 'user' ? 'environment' : 'user';
    startCamera();
};

const capturePhotoBlob = () =>
    new Promise((resolve, reject) => {
        const video = videoEl.value;
        const canvas = canvasEl.value;
        if (!video || !canvas || !cameraReady.value || video.videoWidth === 0) {
            reject(new Error('La cámara todavía no está lista.'));
            return;
        }
        const maxW = 720;
        const scale = video.videoWidth > maxW ? maxW / video.videoWidth : 1;
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        canvas.toBlob(
            (blob) => {
                if (blob) resolve(blob);
                else reject(new Error('No se pudo capturar la fotografía.'));
            },
            'image/jpeg',
            0.82
        );
    });

// Estado del flujo de checada: 'pin' | 'select_tipo' | 'done'
const step = ref('pin');
const pin = ref('');
const loading = ref(false);
const errorMsg = ref('');
const employee = ref(null);
const todayPunches = ref([]);
const suggestedTipo = ref('entrada');
const lastConfirmation = ref(null);
let resetTimer = null;

const clearResetTimer = () => {
    if (resetTimer) {
        clearTimeout(resetTimer);
        resetTimer = null;
    }
};

const resetFlow = () => {
    clearResetTimer();
    step.value = 'pin';
    pin.value = '';
    errorMsg.value = '';
    employee.value = null;
    todayPunches.value = [];
    suggestedTipo.value = 'entrada';
    lastConfirmation.value = null;
};

const lookupEmployee = async (code) => {
    loading.value = true;
    errorMsg.value = '';
    try {
        const { data } = await window.axios.post(
            route('checador.lookup'),
            { pin: code, kiosk_token: props.kioskToken },
            { headers: { 'X-Kiosk-Token': props.kioskToken } }
        );
        employee.value = data.employee;
        todayPunches.value = data.hoy || [];
        suggestedTipo.value = data.siguiente_tipo || 'entrada';
        if (data.server_time_iso) {
            serverOffsetMs.value = new Date(data.server_time_iso).getTime() - Date.now();
        }
        step.value = 'select_tipo';
    } catch (err) {
        errorMsg.value = err?.response?.data?.message || 'PIN no válido. Intenta nuevamente.';
        pin.value = '';
    } finally {
        loading.value = false;
    }
};

const pressDigit = (d) => {
    if (loading.value || step.value !== 'pin') return;
    errorMsg.value = '';
    if (pin.value.length >= 4) return;
    pin.value += String(d);
    if (pin.value.length === 4) {
        lookupEmployee(pin.value);
    }
};

const backspacePin = () => {
    if (loading.value || step.value !== 'pin') return;
    pin.value = pin.value.slice(0, -1);
    errorMsg.value = '';
};

const clearPin = () => {
    if (loading.value) return;
    pin.value = '';
    errorMsg.value = '';
};

const submitPunch = async (tipo) => {
    if (loading.value || !employee.value) return;
    if (!cameraReady.value) {
        errorMsg.value = 'La cámara debe estar activa para tomar la foto de asistencia.';
        return;
    }

    loading.value = true;
    errorMsg.value = '';

    try {
        const blob = await capturePhotoBlob();
        const fd = new FormData();
        fd.append('pin', pin.value);
        fd.append('tipo', tipo);
        fd.append('kiosk_token', props.kioskToken);
        fd.append('foto', blob, `checada_${Date.now()}.jpg`);

        const { data } = await window.axios.post(route('checador.checkin'), fd, {
            headers: {
                'X-Kiosk-Token': props.kioskToken,
                Accept: 'application/json',
            },
        });

        lastConfirmation.value = data.attendance;
        step.value = 'done';
        clearResetTimer();
        resetTimer = setTimeout(() => {
            resetFlow();
        }, 4500);
    } catch (err) {
        errorMsg.value = err?.response?.data?.message || err?.message || 'No se pudo registrar la asistencia.';
    } finally {
        loading.value = false;
    }
};

const punchButtons = [
    { key: 'entrada', label: 'Entrada', activeClass: 'bg-emerald-600 text-white border-emerald-600 hover:bg-emerald-700', idleClass: 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' },
    { key: 'comida_inicio', label: 'Salida a comida', activeClass: 'bg-amber-500 text-white border-amber-500 hover:bg-amber-600', idleClass: 'bg-amber-50 text-amber-900 border-amber-200 hover:bg-amber-100' },
    { key: 'comida_fin', label: 'Regreso de comida', activeClass: 'bg-[#465FFF] text-white border-[#465FFF] hover:bg-[#3641F5]', idleClass: 'bg-blue-50 text-blue-900 border-blue-200 hover:bg-blue-100' },
    { key: 'salida', label: 'Salida', activeClass: 'bg-gray-900 text-white border-gray-900 hover:bg-black', idleClass: 'bg-gray-100 text-gray-800 border-gray-300 hover:bg-gray-200' },
];

const handleKeydown = (e) => {
    if (e.key >= '0' && e.key <= '9') {
        pressDigit(e.key);
    } else if (e.key === 'Backspace') {
        backspacePin();
    } else if (e.key === 'Escape') {
        resetFlow();
    }
};

onMounted(() => {
    startCamera();
    clockTimer = setInterval(() => {
        nowTick.value = Date.now() + serverOffsetMs.value;
    }, 1000);
    window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    stopCamera();
    clearResetTimer();
    if (clockTimer) clearInterval(clockTimer);
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Head title="Reloj Checador - CINSDEI" />

    <div class="min-h-[100dvh] w-full bg-gray-950 text-white flex flex-col pt-safe pb-safe select-none">
        <!-- Barra superior del Kiosco -->
        <header class="flex items-center justify-between px-4 sm:px-6 py-3 border-b border-gray-800 bg-gray-900/90">
            <div class="flex items-center gap-2.5">
                <ApplicationLogo class="h-8 w-auto" />
                <div>
                    <span class="font-extrabold text-base sm:text-lg tracking-tight block leading-none">
                        CINS<span class="text-[#7592FF]">DEI</span>
                    </span>
                    <span class="text-[11px] text-gray-400">Reloj Checador</span>
                </div>
            </div>

            <div class="text-right">
                <div class="text-xl sm:text-3xl font-mono font-extrabold tracking-wider text-white leading-none">
                    {{ formattedTime }}
                </div>
                <div class="text-[11px] sm:text-xs text-gray-400 capitalize mt-0.5">
                    {{ formattedDate }}
                </div>
            </div>
        </header>

        <!-- Cuerpo principal: 2 columnas en tablet horizontal / vertical en retrato -->
        <main class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 p-4 sm:p-6 max-w-6xl w-full mx-auto items-center">
            <!-- Columna Cámara -->
            <section class="lg:col-span-6 flex flex-col gap-3">
                <div class="relative aspect-[4/3] w-full rounded-2xl overflow-hidden bg-gray-900 border-2 border-gray-800 shadow-2xl">
                    <video
                        ref="videoEl"
                        autoplay
                        playsinline
                        muted
                        class="h-full w-full object-cover"
                        :class="facingMode === 'user' ? '-scale-x-100' : ''"
                    ></video>
                    <canvas ref="canvasEl" class="hidden"></canvas>

                    <!-- Guía visual de rostro -->
                    <div
                        v-if="cameraReady"
                        class="pointer-events-none absolute inset-0 flex items-center justify-center"
                    >
                        <div class="w-44 h-56 sm:w-52 sm:h-64 rounded-full border-2 border-dashed border-white/45"></div>
                    </div>

                    <!-- Estado de cámara -->
                    <div class="absolute top-3 left-3 flex items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold backdrop-blur-sm"
                            :class="cameraReady ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-red-500/20 text-red-300 border border-red-400/30'"
                        >
                            <span class="h-2 w-2 rounded-full" :class="cameraReady ? 'bg-emerald-400' : 'bg-red-400'"></span>
                            {{ cameraReady ? 'Cámara lista' : 'Sin cámara' }}
                        </span>
                    </div>

                    <div class="absolute top-3 right-3 flex items-center gap-2">
                        <button
                            type="button"
                            @click="toggleFacingMode"
                            class="px-3 py-1.5 rounded-lg bg-black/60 hover:bg-black/80 border border-white/15 text-[11px] font-semibold text-white"
                        >
                            Cambiar cámara
                        </button>
                    </div>

                    <!-- Error cámara -->
                    <div
                        v-if="cameraError"
                        class="absolute inset-0 bg-gray-950/90 flex flex-col items-center justify-center p-6 text-center gap-3"
                    >
                        <p class="text-sm font-semibold text-red-300">{{ cameraError }}</p>
                        <button
                            type="button"
                            @click="startCamera"
                            class="px-4 py-2 rounded-xl bg-[#465FFF] text-white text-xs font-bold"
                        >
                            Reintentar cámara
                        </button>
                    </div>
                </div>

                <p class="text-center text-xs text-gray-400">
                    Mira de frente a la cámara al confirmar tu checada; la foto se tomará automáticamente.
                </p>
            </section>

            <!-- Columna Interactiva: PIN / Selección de Tipo / Confirmación -->
            <section class="lg:col-span-6 rounded-2xl bg-white text-gray-900 p-5 sm:p-7 shadow-2xl border border-gray-200">
                <!-- Error general -->
                <div
                    v-if="errorMsg"
                    class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs sm:text-sm font-semibold text-red-700"
                >
                    {{ errorMsg }}
                </div>

                <!-- PASO 1: TECLADO PIN 4 DÍGITOS -->
                <div v-if="step === 'pin'" class="space-y-5">
                    <div class="text-center">
                        <h1 class="text-lg sm:text-xl font-extrabold text-gray-900">
                            Ingresa tu PIN de 4 dígitos
                        </h1>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Colócate frente a la cámara y digita tu clave personal
                        </p>
                    </div>

                    <!-- 4 Puntos visuales del PIN -->
                    <div class="flex items-center justify-center gap-3.5 py-1">
                        <div
                            v-for="i in 4"
                            :key="i"
                            class="h-12 w-12 sm:h-14 sm:w-14 rounded-xl border-2 flex items-center justify-center text-2xl font-extrabold transition-all"
                            :class="pin.length >= i ? 'border-[#465FFF] bg-[#ECF3FF] text-[#465FFF]' : 'border-gray-200 bg-gray-50 text-gray-300'"
                        >
                            {{ pin.length >= i ? '•' : '' }}
                        </div>
                    </div>

                    <div v-if="loading" class="text-center text-xs font-semibold text-[#465FFF]">
                        Verificando PIN...
                    </div>

                    <!-- Teclado numérico grande táctil -->
                    <div class="grid grid-cols-3 gap-2.5 sm:gap-3 max-w-xs mx-auto">
                        <button
                            v-for="n in [1, 2, 3, 4, 5, 6, 7, 8, 9]"
                            :key="n"
                            type="button"
                            @click="pressDigit(n)"
                            :disabled="loading"
                            class="h-14 sm:h-16 rounded-2xl bg-gray-100 hover:bg-gray-200 active:bg-[#465FFF] active:text-white text-2xl font-bold text-gray-900 transition-colors"
                        >
                            {{ n }}
                        </button>
                        <button
                            type="button"
                            @click="clearPin"
                            :disabled="loading"
                            class="h-14 sm:h-16 rounded-2xl bg-gray-50 hover:bg-gray-200 border border-gray-200 text-xs font-bold text-gray-600"
                        >
                            Limpiar
                        </button>
                        <button
                            type="button"
                            @click="pressDigit(0)"
                            :disabled="loading"
                            class="h-14 sm:h-16 rounded-2xl bg-gray-100 hover:bg-gray-200 active:bg-[#465FFF] active:text-white text-2xl font-bold text-gray-900 transition-colors"
                        >
                            0
                        </button>
                        <button
                            type="button"
                            @click="backspacePin"
                            :disabled="loading"
                            class="h-14 sm:h-16 rounded-2xl bg-gray-50 hover:bg-gray-200 border border-gray-200 text-xs font-bold text-gray-600"
                        >
                            Borrar
                        </button>
                    </div>
                </div>

                <!-- PASO 2: EMPLEADO IDENTIFICADO -> ELEGIR CHECADA Y TOMAR FOTO -->
                <div v-else-if="step === 'select_tipo' && employee" class="space-y-5">
                    <div class="flex items-start justify-between gap-2 border-b border-gray-100 pb-4">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-[#465FFF] block">
                                Hola
                            </span>
                            <h2 class="text-xl sm:text-2xl font-extrabold text-gray-900 leading-tight">
                                {{ employee.nombre }}
                            </h2>
                            <p v-if="employee.puesto" class="text-xs text-gray-500 mt-0.5">
                                {{ employee.puesto }}
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="resetFlow"
                            class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-600 hover:bg-gray-50 shrink-0"
                        >
                            Cancelar
                        </button>
                    </div>

                    <!-- Checadas previas de hoy -->
                    <div v-if="todayPunches.length > 0" class="rounded-xl bg-gray-50 border border-gray-200 p-3 space-y-1.5">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400 block">
                            Registros de hoy
                        </span>
                        <div class="flex flex-wrap gap-1.5">
                            <span
                                v-for="(p, i) in todayPunches"
                                :key="i"
                                class="px-2.5 py-1 rounded-lg bg-white border border-gray-200 text-xs font-semibold text-gray-700"
                            >
                                {{ p.tipo_label }}: <strong class="font-mono text-gray-900">{{ p.hora }}</strong>
                            </span>
                        </div>
                    </div>

                    <!-- 4 Botones grandes táctiles -->
                    <div class="space-y-2">
                        <p class="text-xs font-semibold text-gray-600">
                            Toca el movimiento que vas a registrar (se tomará la foto al instante):
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button
                                v-for="btn in punchButtons"
                                :key="btn.key"
                                type="button"
                                @click="submitPunch(btn.key)"
                                :disabled="loading || !cameraReady"
                                class="relative h-20 rounded-2xl border-2 px-4 font-extrabold text-base transition-all disabled:opacity-50 flex flex-col items-center justify-center"
                                :class="suggestedTipo === btn.key ? btn.activeClass + ' shadow-lg ring-4 ring-[#465FFF]/20' : btn.idleClass"
                            >
                                <span>{{ loading ? 'Registrando...' : btn.label }}</span>
                                <span
                                    v-if="suggestedTipo === btn.key"
                                    class="text-[10px] font-bold uppercase tracking-wider mt-0.5 opacity-90"
                                >
                                    Sugerido
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- PASO 3: CONFIRMACIÓN EXITOSA -->
                <div v-else-if="step === 'done' && lastConfirmation" class="text-center space-y-4 py-2">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>

                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 block">
                            Registro guardado
                        </span>
                        <h2 class="text-2xl font-extrabold text-gray-900 mt-0.5">
                            {{ lastConfirmation.empleado }}
                        </h2>
                        <p class="text-sm font-bold text-[#465FFF] mt-1">
                            {{ lastConfirmation.tipo_label }} — {{ lastConfirmation.hora }}
                        </p>
                        <span
                            v-if="lastConfirmation.es_retardo"
                            class="inline-block mt-2 px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold"
                        >
                            Retardo (+{{ lastConfirmation.minutos_retardo }} min)
                        </span>
                        <span
                            v-else-if="lastConfirmation.tipo === 'entrada'"
                            class="inline-block mt-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold"
                        >
                            Entrada a tiempo
                        </span>
                    </div>

                    <div v-if="lastConfirmation.foto_url" class="flex justify-center">
                        <img
                            :src="lastConfirmation.foto_url"
                            alt="Foto registrada"
                            class="h-28 w-36 rounded-xl object-cover border-2 border-emerald-200 shadow-sm"
                        />
                    </div>

                    <button
                        type="button"
                        @click="resetFlow"
                        class="w-full py-3 rounded-xl bg-gray-900 text-white text-sm font-bold hover:bg-black"
                    >
                        Listo (Siguiente empleado)
                    </button>
                </div>
            </section>
        </main>
    </div>
</template>
