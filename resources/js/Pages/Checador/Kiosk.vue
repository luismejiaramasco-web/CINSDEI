<script setup>
import { Head } from '@inertiajs/vue3';
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

const props = defineProps({
    serverTimeIso: { type: String, required: true },
    kioskToken: { type: String, required: true },
    tipos: { type: Object, default: () => ({}) },
});

// Reloj sincronizado con la hora oficial del servidor
const serverOffsetMs = ref(new Date(props.serverTimeIso).getTime() - Date.now());
const nowTick = ref(Date.now() + serverOffsetMs.value);
let clockTimer = null;

const nowDateObj = computed(() => new Date(nowTick.value));

const greetingText = computed(() => {
    const h = nowDateObj.value.getHours();
    if (h < 12) return 'Buenos días';
    if (h < 19) return 'Buenas tardes';
    return 'Buenas noches';
});

const formattedTimeHM = computed(() =>
    new Intl.DateTimeFormat('es-MX', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(nowDateObj.value)
);

const formattedSeconds = computed(() =>
    String(nowDateObj.value.getSeconds()).padStart(2, '0')
);

const formattedDate = computed(() =>
    new Intl.DateTimeFormat('es-MX', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(nowDateObj.value)
);

// Audio (Web Audio API + Web Speech API en español, 0 archivos externos)
const SOUND_STORAGE_KEY = 'cinsdei_kiosk_sound';
const soundEnabled = ref(true);
let audioCtx = null;

const getAudioCtx = () => {
    if (typeof window === 'undefined') return null;
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) return null;
    if (!audioCtx) audioCtx = new Ctx();
    if (audioCtx.state === 'suspended') {
        audioCtx.resume().catch(() => {});
    }
    return audioCtx;
};

const playTone = (freq, durationSec, startOffset = 0, gainPeak = 0.14, type = 'sine') => {
    if (!soundEnabled.value) return;
    const ctx = getAudioCtx();
    if (!ctx) return;
    const now = ctx.currentTime + startOffset;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = type;
    osc.frequency.setValueAtTime(freq, now);
    gain.gain.setValueAtTime(0.001, now);
    gain.gain.exponentialRampToValueAtTime(gainPeak, now + 0.015);
    gain.gain.exponentialRampToValueAtTime(0.001, now + durationSec);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(now);
    osc.stop(now + durationSec + 0.02);
};

const playTapSound = () => {
    playTone(640, 0.045, 0, 0.08, 'sine');
};

const playSuccessChime = () => {
    // Acorde ascendente limpio de confirmación (Do - Mi - Sol - Do)
    playTone(523.25, 0.14, 0.0, 0.16, 'triangle');
    playTone(659.25, 0.16, 0.09, 0.16, 'triangle');
    playTone(783.99, 0.18, 0.18, 0.18, 'triangle');
    playTone(1046.5, 0.32, 0.27, 0.16, 'sine');
};

const playErrorSound = () => {
    playTone(230, 0.14, 0.0, 0.14, 'sawtooth');
    playTone(185, 0.22, 0.16, 0.14, 'sawtooth');
};

const pickSpanishVoice = () => {
    if (typeof window === 'undefined' || !('speechSynthesis' in window)) return null;
    const voices = window.speechSynthesis.getVoices() || [];
    return (
        voices.find((v) => v.lang && v.lang.toLowerCase() === 'es-mx') ||
        voices.find((v) => v.lang && v.lang.toLowerCase().startsWith('es-us')) ||
        voices.find((v) => v.lang && v.lang.toLowerCase().startsWith('es')) ||
        null
    );
};

const speak = (text) => {
    if (!soundEnabled.value || typeof window === 'undefined' || !('speechSynthesis' in window)) return;
    try {
        window.speechSynthesis.cancel();
        const utter = new SpeechSynthesisUtterance(text);
        utter.lang = 'es-MX';
        utter.rate = 1.0;
        utter.pitch = 1.0;
        utter.volume = 1.0;
        const voice = pickSpanishVoice();
        if (voice) utter.voice = voice;
        window.speechSynthesis.speak(utter);
    } catch {
        // Silencioso si el dispositivo no tiene motor TTS
    }
};

const toggleSound = () => {
    soundEnabled.value = !soundEnabled.value;
    try {
        localStorage.setItem(SOUND_STORAGE_KEY, soundEnabled.value ? '1' : '0');
    } catch {
        // Ignorar
    }
    if (soundEnabled.value) {
        playTapSound();
    }
};

const firstNameOf = (fullName) => {
    const clean = String(fullName || '').trim();
    return clean ? clean.split(/\s+/)[0] : '';
};

// Cámara de la tablet (WebRTC nativo)
const videoEl = ref(null);
const canvasEl = ref(null);
const cameraReady = ref(false);
const cameraError = ref('');
const facingMode = ref('user');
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
        cameraError.value = 'Navegador sin soporte de cámara directa. Abre en Chrome bajo HTTPS.';
        return;
    }
    try {
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: { ideal: facingMode.value },
                width: { ideal: 720 },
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
        cameraError.value = 'Permite el acceso a la cámara y pulsa Reintentar.';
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

// Flujo de checada: 'pin' | 'select_tipo' | 'done'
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
        const firstName = firstNameOf(data.employee?.nombre);
        speak(`Hola ${firstName}, selecciona tu registro.`);
    } catch (err) {
        playErrorSound();
        errorMsg.value = err?.response?.data?.message || 'PIN no válido. Intenta nuevamente.';
        speak('Pin incorrecto. Intenta nuevamente.');
        pin.value = '';
    } finally {
        loading.value = false;
    }
};

const pressDigit = (d) => {
    if (loading.value || step.value !== 'pin') return;
    playTapSound();
    errorMsg.value = '';
    if (pin.value.length >= 4) return;
    pin.value += String(d);
    if (pin.value.length === 4) {
        lookupEmployee(pin.value);
    }
};

const backspacePin = () => {
    if (loading.value || step.value !== 'pin') return;
    playTapSound();
    pin.value = pin.value.slice(0, -1);
    errorMsg.value = '';
};

const clearPin = () => {
    if (loading.value) return;
    playTapSound();
    pin.value = '';
    errorMsg.value = '';
};

const voiceForConfirmation = (att) => {
    const name = firstNameOf(att.empleado);
    if (att.tipo === 'entrada') {
        return att.es_retardo
            ? `Bienvenido ${name}. Entrada registrada con retardo.`
            : `Bienvenido ${name}. Entrada registrada correctamente.`;
    }
    if (att.tipo === 'comida_inicio') {
        return `Buen provecho ${name}. Salida a comida registrada.`;
    }
    if (att.tipo === 'comida_fin') {
        return `Bienvenido de regreso ${name}. Regreso de comida registrado.`;
    }
    if (att.tipo === 'salida') {
        return `Hasta pronto ${name}. Salida registrada. Buen descanso.`;
    }
    return `Registro guardado para ${name}.`;
};

const submitPunch = async (tipo) => {
    if (loading.value || !employee.value) return;
    if (!cameraReady.value) {
        playErrorSound();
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
        playSuccessChime();
        // Dejar sonar el timbre 350ms antes de la voz de confirmación
        setTimeout(() => {
            if (lastConfirmation.value) {
                speak(voiceForConfirmation(lastConfirmation.value));
            }
        }, 350);

        clearResetTimer();
        resetTimer = setTimeout(() => {
            resetFlow();
        }, 5000);
    } catch (err) {
        playErrorSound();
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
    try {
        const saved = localStorage.getItem(SOUND_STORAGE_KEY);
        if (saved === '0') soundEnabled.value = false;
    } catch {
        // Ignorar
    }
    if (typeof window !== 'undefined' && 'speechSynthesis' in window) {
        // Precargar voces de Android/Chrome
        window.speechSynthesis.getVoices();
    }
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
    if (typeof window !== 'undefined' && 'speechSynthesis' in window) {
        window.speechSynthesis.cancel();
    }
});
</script>

<template>
    <Head title="Reloj Checador - CINSDEI" />

    <!-- Diseño optimizado para Tablet Vertical (Samsung Galaxy Tab SM-X133 8.7" 800x1340) en Modo Claro -->
    <div class="h-[100dvh] w-full bg-gradient-to-b from-[#F4F7FF] via-gray-50 to-white text-gray-900 flex flex-col overflow-hidden pt-safe pb-safe select-none">
        <!-- Barra superior compacta -->
        <header class="flex items-center justify-between px-4 py-2.5 bg-white/95 border-b border-gray-200 shrink-0">
            <div class="flex items-center gap-2.5">
                <ApplicationLogo class="h-7 w-auto" />
                <div class="leading-tight">
                    <span class="font-extrabold text-base tracking-tight text-gray-900">
                        CINS<span class="text-[#465FFF]">DEI</span>
                    </span>
                    <span class="text-[11px] font-medium text-gray-400 ml-1.5">Reloj Checador</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="toggleSound"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-semibold transition-colors"
                    :class="soundEnabled ? 'border-blue-200 bg-[#ECF3FF] text-[#465FFF]' : 'border-gray-200 bg-gray-100 text-gray-500'"
                >
                    <span>{{ soundEnabled ? 'Voz y sonido: ON' : 'Silencio' }}</span>
                </button>
                <button
                    type="button"
                    @click="toggleFacingMode"
                    class="px-2.5 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-semibold text-gray-600 hover:bg-gray-50"
                >
                    Cámara
                </button>
            </div>
        </header>

        <!-- Contenedor vertical centrado (sin scroll en SM-X133 vertical) -->
        <main class="flex-1 flex flex-col justify-between gap-3 p-3.5 sm:p-5 max-w-xl w-full mx-auto min-h-0">
            <!-- BLOQUE PRIORITARIO 1: BIENVENIDA + RELOJ GRANDE + CÁMARA COMPACTA EN VIVO -->
            <section class="rounded-2xl bg-white border border-gray-200 shadow-theme-sm p-3.5 sm:p-4 flex items-center justify-between gap-3 shrink-0">
                <div class="min-w-0 flex-1">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#ECF3FF] text-[#465FFF] text-[11px] font-bold uppercase tracking-wider">
                        {{ greetingText }} — Bienvenido
                    </span>
                    <div class="mt-1.5 flex items-baseline gap-1 font-mono leading-none">
                        <span class="text-5xl sm:text-6xl font-black tracking-tight text-gray-900">
                            {{ formattedTimeHM }}
                        </span>
                        <span class="text-xl sm:text-2xl font-bold text-[#465FFF]">
                            :{{ formattedSeconds }}
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-medium text-gray-500 capitalize mt-1 truncate">
                        {{ formattedDate }}
                    </p>
                </div>

                <!-- Vista previa compacta de la cámara -->
                <div class="relative h-24 w-24 sm:h-28 sm:w-28 rounded-2xl overflow-hidden bg-gray-100 border-2 shrink-0 shadow-sm"
                    :class="cameraReady ? 'border-emerald-400' : 'border-red-300'"
                >
                    <video
                        ref="videoEl"
                        autoplay
                        playsinline
                        muted
                        class="h-full w-full object-cover"
                        :class="facingMode === 'user' ? '-scale-x-100' : ''"
                    ></video>
                    <canvas ref="canvasEl" class="hidden"></canvas>

                    <span
                        class="absolute bottom-1 left-1/2 -translate-x-1/2 px-2 py-0.5 rounded-full text-[9px] font-bold whitespace-nowrap"
                        :class="cameraReady ? 'bg-emerald-600/90 text-white' : 'bg-red-600/90 text-white'"
                    >
                        {{ cameraReady ? 'Cámara lista' : 'Sin cámara' }}
                    </span>

                    <button
                        v-if="cameraError"
                        type="button"
                        @click="startCamera"
                        class="absolute inset-0 bg-white/90 flex items-center justify-center p-1 text-center text-[10px] font-bold text-[#465FFF]"
                    >
                        Reintentar cámara
                    </button>
                </div>
            </section>

            <!-- BLOQUE PRIORITARIO 2: TECLADO NUMÉRICO GRANDE / CHECADA / CONFIRMACIÓN -->
            <section class="flex-1 rounded-2xl bg-white border border-gray-200 shadow-theme-sm p-4 sm:p-5 flex flex-col justify-center min-h-0">
                <div
                    v-if="cameraError"
                    class="mb-2.5 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800 text-center"
                >
                    {{ cameraError }}
                </div>

                <div
                    v-if="errorMsg"
                    class="mb-2.5 rounded-xl border border-red-200 bg-red-50 px-3 py-2.5 text-xs sm:text-sm font-semibold text-red-700 text-center"
                >
                    {{ errorMsg }}
                </div>

                <!-- PASO 1: PIN DE 4 DÍGITOS + TECLADO GRANDE -->
                <div v-if="step === 'pin'" class="flex-1 flex flex-col justify-between gap-3">
                    <div class="text-center space-y-2">
                        <h1 class="text-base sm:text-lg font-extrabold text-gray-800">
                            Ingresa tu PIN de 4 dígitos
                        </h1>
                        <!-- 4 casillas de PIN -->
                        <div class="flex items-center justify-center gap-3">
                            <div
                                v-for="i in 4"
                                :key="i"
                                class="h-12 w-12 sm:h-14 sm:w-14 rounded-xl border-2 flex items-center justify-center text-3xl font-black transition-all"
                                :class="pin.length >= i ? 'border-[#465FFF] bg-[#ECF3FF] text-[#465FFF] scale-105' : 'border-gray-200 bg-gray-50 text-gray-300'"
                            >
                                {{ pin.length >= i ? '•' : '' }}
                            </div>
                        </div>
                        <p v-if="loading" class="text-xs font-bold text-[#465FFF]">
                            Verificando PIN...
                        </p>
                    </div>

                    <!-- Teclado numérico grande optimizado para dedo en vertical -->
                    <div class="grid grid-cols-3 gap-2.5 sm:gap-3 flex-1 max-h-[380px]">
                        <button
                            v-for="n in [1, 2, 3, 4, 5, 6, 7, 8, 9]"
                            :key="n"
                            type="button"
                            @click="pressDigit(n)"
                            :disabled="loading"
                            class="min-h-[60px] rounded-2xl border border-gray-200 bg-gray-50 hover:bg-[#ECF3FF] hover:border-[#465FFF]/40 active:bg-[#465FFF] active:text-white text-3xl font-extrabold text-gray-900 shadow-theme-xs transition-all"
                        >
                            {{ n }}
                        </button>
                        <button
                            type="button"
                            @click="clearPin"
                            :disabled="loading"
                            class="min-h-[60px] rounded-2xl border border-gray-200 bg-white hover:bg-gray-100 active:bg-gray-200 text-sm font-bold text-gray-600"
                        >
                            Limpiar
                        </button>
                        <button
                            type="button"
                            @click="pressDigit(0)"
                            :disabled="loading"
                            class="min-h-[60px] rounded-2xl border border-gray-200 bg-gray-50 hover:bg-[#ECF3FF] hover:border-[#465FFF]/40 active:bg-[#465FFF] active:text-white text-3xl font-extrabold text-gray-900 shadow-theme-xs transition-all"
                        >
                            0
                        </button>
                        <button
                            type="button"
                            @click="backspacePin"
                            :disabled="loading"
                            class="min-h-[60px] rounded-2xl border border-gray-200 bg-white hover:bg-gray-100 active:bg-gray-200 text-sm font-bold text-gray-600"
                        >
                            Borrar
                        </button>
                    </div>
                </div>

                <!-- PASO 2: EMPLEADO IDENTIFICADO -> 4 BOTONES GRANDES -->
                <div v-else-if="step === 'select_tipo' && employee" class="flex-1 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-2 border-b border-gray-100 pb-3">
                        <div class="min-w-0">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#465FFF] block">
                                {{ greetingText }}
                            </span>
                            <h2 class="text-xl sm:text-2xl font-extrabold text-gray-900 truncate">
                                {{ employee.nombre }}
                            </h2>
                            <p v-if="employee.puesto" class="text-xs text-gray-500">
                                {{ employee.puesto }}
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="resetFlow"
                            class="px-3.5 py-2 rounded-xl border border-gray-300 bg-white text-xs font-bold text-gray-600 hover:bg-gray-50 shrink-0"
                        >
                            Cancelar
                        </button>
                    </div>

                    <div v-if="todayPunches.length > 0" class="rounded-xl bg-gray-50 border border-gray-200 p-2.5 space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">
                            Checadas de hoy
                        </span>
                        <div class="flex flex-wrap gap-1.5">
                            <span
                                v-for="(p, i) in todayPunches"
                                :key="i"
                                class="px-2 py-0.5 rounded-md bg-white border border-gray-200 text-xs font-semibold text-gray-700"
                            >
                                {{ p.tipo_label }}: <strong class="font-mono text-gray-900">{{ p.hora }}</strong>
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1">
                        <button
                            v-for="btn in punchButtons"
                            :key="btn.key"
                            type="button"
                            @click="submitPunch(btn.key)"
                            :disabled="loading || !cameraReady"
                            class="min-h-[76px] rounded-2xl border-2 px-4 font-extrabold text-lg transition-all disabled:opacity-50 flex flex-col items-center justify-center"
                            :class="suggestedTipo === btn.key ? btn.activeClass + ' shadow-md ring-4 ring-[#465FFF]/20' : btn.idleClass"
                        >
                            <span>{{ loading ? 'Registrando...' : btn.label }}</span>
                            <span
                                v-if="suggestedTipo === btn.key"
                                class="text-[11px] font-bold uppercase tracking-wider mt-0.5 opacity-90"
                            >
                                Siguiente sugerido
                            </span>
                        </button>
                    </div>
                </div>

                <!-- PASO 3: CONFIRMACIÓN VISUAL + FOTO + SONIDO Y VOZ -->
                <div v-else-if="step === 'done' && lastConfirmation" class="flex-1 flex flex-col items-center justify-center text-center gap-3.5">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 border-4 border-emerald-50">
                        <svg class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>

                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 block">
                            Asistencia registrada
                        </span>
                        <h2 class="text-2xl font-black text-gray-900 mt-0.5">
                            {{ lastConfirmation.empleado }}
                        </h2>
                        <p class="text-base font-extrabold text-[#465FFF] mt-1">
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
                            Entrada puntual
                        </span>
                    </div>

                    <img
                        v-if="lastConfirmation.foto_url"
                        :src="lastConfirmation.foto_url"
                        alt="Foto registrada"
                        class="h-28 w-28 rounded-2xl object-cover border-2 border-emerald-300 shadow-sm"
                    />

                    <button
                        type="button"
                        @click="resetFlow"
                        class="w-full max-w-xs py-3.5 rounded-2xl bg-[#465FFF] text-white text-sm font-extrabold hover:bg-[#3641F5] shadow-theme-xs"
                    >
                        Listo (Siguiente empleado)
                    </button>
                </div>
            </section>
        </main>
    </div>
</template>
