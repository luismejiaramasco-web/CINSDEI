<script setup>
import { Head } from '@inertiajs/vue3';
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({
    serverTimeIso: { type: String, required: true },
    kioskToken: { type: String, required: true },
    tipos: { type: Object, default: () => ({}) },
    companyLogo: { type: String, default: '/logo.png' },
    companyName: { type: String, default: 'CINSDEI' },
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
        utter.rate = 1.25;
        utter.pitch = 1.03;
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
        mediaStream.getVideoTracks().forEach((track) => {
            track.onended = () => {
                cameraReady.value = false;
            };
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

const ensureCameraAlive = async () => {
    const hasLiveTrack = Boolean(
        mediaStream && mediaStream.getVideoTracks().some((t) => t.readyState === 'live')
    );
    if (!hasLiveTrack || !cameraReady.value) {
        await startCamera();
    }
};

const handleVisibilityChange = () => {
    if (document.visibilityState === 'visible') {
        ensureCameraAlive();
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
        speak(`Hola ${firstName}`);
    } catch (err) {
        playErrorSound();
        const status = err?.response?.status;
        if (status === 419) {
            errorMsg.value = 'Actualizando conexión del checador...';
            window.location.reload();
            return;
        }
        if (status === 404 || status === 422) {
            errorMsg.value = err?.response?.data?.message || 'PIN no válido. Intenta nuevamente.';
            speak('Pin incorrecto. Intenta nuevamente.');
        } else if (status === 403) {
            errorMsg.value = err?.response?.data?.message || 'Tablet no autorizada. Abre el enlace del checador desde el panel.';
            speak('Dispositivo no autorizado.');
        } else {
            errorMsg.value = 'Error de conexión con el servidor. Intenta nuevamente.';
            speak('Error de conexión. Intenta nuevamente.');
        }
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
    await ensureCameraAlive();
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
        // Dejar sonar el inicio del timbre 150ms antes de la voz de confirmación
        setTimeout(() => {
            if (lastConfirmation.value) {
                speak(voiceForConfirmation(lastConfirmation.value));
            }
        }, 150);

        clearResetTimer();
        resetTimer = setTimeout(() => {
            resetFlow();
        }, 5000);
    } catch (err) {
        playErrorSound();
        if (err?.response?.status === 419) {
            errorMsg.value = 'Actualizando conexión del checador...';
            window.location.reload();
            return;
        }
        errorMsg.value = err?.response?.data?.message || err?.message || 'No se pudo registrar la asistencia.';
    } finally {
        loading.value = false;
    }
};

const punchButtons = [
    {
        key: 'entrada',
        label: 'ENTRADA',
        sub: 'Inicio de jornada',
        baseClass: 'bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white border-emerald-700',
        ringClass: 'ring-4 ring-emerald-300 ring-offset-2 scale-[1.01]',
        iconPath: 'M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1',
    },
    {
        key: 'comida_inicio',
        label: 'SALIDA A COMIDA',
        sub: 'Pausa de comida',
        baseClass: 'bg-amber-500 hover:bg-amber-600 active:bg-amber-700 text-white border-amber-600',
        ringClass: 'ring-4 ring-amber-300 ring-offset-2 scale-[1.01]',
        iconPath: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
    },
    {
        key: 'comida_fin',
        label: 'REGRESO DE COMIDA',
        sub: 'Reanudar jornada',
        baseClass: 'bg-[#465FFF] hover:bg-[#3641F5] active:bg-[#2A31D8] text-white border-[#3641F5]',
        ringClass: 'ring-4 ring-blue-300 ring-offset-2 scale-[1.01]',
        iconPath: 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
    },
    {
        key: 'salida',
        label: 'SALIDA',
        sub: 'Fin de jornada',
        baseClass: 'bg-red-600 hover:bg-red-700 active:bg-red-800 text-white border-red-700',
        ringClass: 'ring-4 ring-red-300 ring-offset-2 scale-[1.01]',
        iconPath: 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1',
    },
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
    document.addEventListener('visibilitychange', handleVisibilityChange);
});

onBeforeUnmount(() => {
    stopCamera();
    clearResetTimer();
    if (clockTimer) clearInterval(clockTimer);
    window.removeEventListener('keydown', handleKeydown);
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    if (typeof window !== 'undefined' && 'speechSynthesis' in window) {
        window.speechSynthesis.cancel();
    }
});
</script>

<template>
    <Head title="Reloj Checador - CINSDEI" />

    <!-- Diseño vertical centrado para Samsung Galaxy Tab SM-X133 (sin encabezado, modo claro alto contraste) -->
    <div class="kiosk-stage relative h-[100dvh] w-full bg-gradient-to-b from-[#EEF2FF] via-slate-50 to-slate-100 text-gray-900 flex flex-col overflow-hidden pt-safe pb-safe select-none">
        <div class="h-[2px] w-full bg-gradient-to-r from-[#465FFF]/75 via-[#465FFF]/25 to-emerald-500/50 shrink-0"></div>
        <!-- Controles discretos en esquinas superiores (sin barra de encabezado) -->
        <button
            type="button"
            @click="toggleSound"
            class="absolute top-4 left-4 z-20 h-8 px-4 rounded-xl border backdrop-blur-md text-xs leading-4 font-semibold shadow-theme-xs active:scale-[0.98] transition-all"
            :class="soundEnabled ? 'border-[#465FFF]/25 bg-white/85 text-[#465FFF]' : 'border-gray-300/80 bg-white/80 text-gray-600'"
        >
            {{ soundEnabled ? 'Voz: ON' : 'Silencio' }}
        </button>
        <button
            type="button"
            @click="toggleFacingMode"
            class="absolute top-4 right-4 z-20 h-8 px-4 rounded-xl border border-gray-300/80 bg-white/85 backdrop-blur-md text-xs leading-4 font-semibold text-gray-700 shadow-theme-xs hover:bg-white active:scale-[0.98] transition-all"
        >
            Cambiar cámara
        </button>

        <!-- Contenedor vertical centrado (sin scroll en SM-X133 vertical) -->
        <main class="flex-1 flex flex-col items-center justify-between gap-2 px-4 py-4 max-w-lg w-full mx-auto min-h-0">
            <!-- 1. CÁMARA CENTRADA ARRIBA DEL RELOJ -->
            <section class="w-full flex flex-col items-center shrink-0 pt-1">
                <div
                    class="relative h-32 w-32 sm:h-36 sm:w-36 rounded-3xl overflow-hidden bg-slate-200 border-4 shadow-md"
                    :class="cameraReady ? 'border-emerald-500' : 'border-red-400'"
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
                        class="absolute bottom-2 left-1/2 -translate-x-1/2 px-2 py-1 rounded-full text-xs leading-4 font-semibold whitespace-nowrap shadow-theme-xs"
                        :class="cameraReady ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white'"
                    >
                        {{ cameraReady ? 'Cámara lista' : 'Sin cámara' }}
                    </span>

                    <button
                        v-if="cameraError"
                        type="button"
                        @click="startCamera"
                        class="absolute inset-0 bg-white/95 flex items-center justify-center p-2 text-center text-xs font-bold text-[#465FFF]"
                    >
                        Reintentar cámara
                    </button>
                </div>

                <!-- 2. RELOJ GRANDE, VISUAL Y CENTRADO -->
                <div class="mt-2 text-center">
                    <span class="inline-flex items-center px-4 py-1 rounded-full bg-[#465FFF] text-white text-xs leading-4 font-extrabold uppercase tracking-wider shadow-sm">
                        {{ greetingText }} — Bienvenido
                    </span>
                    <div class="mt-2 flex items-baseline justify-center gap-1 font-mono tabular-nums leading-none">
                        <span class="text-6xl sm:text-7xl font-black tracking-tight text-slate-900">
                            {{ formattedTimeHM }}
                        </span>
                        <span class="text-2xl sm:text-3xl font-extrabold text-[#465FFF]">
                            :{{ formattedSeconds }}
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm font-semibold text-slate-600 capitalize mt-1">
                        {{ formattedDate }}
                    </p>
                </div>
            </section>

            <!-- 3. PANEL PRINCIPAL: LOGO GRANDE + TECLADO DE ALTO CONTRASTE / BOTONES / CONFIRMACIÓN -->
            <section class="flex-1 w-full rounded-3xl bg-white border-2 border-slate-200 shadow-lg p-4 flex flex-col justify-between min-h-0">
                <div
                    v-if="cameraError"
                    class="mb-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-bold text-amber-900 text-center"
                >
                    {{ cameraError }}
                </div>

                <div
                    v-if="errorMsg"
                    class="mb-2 rounded-xl border border-red-300 bg-red-50 px-4 py-2 text-xs sm:text-sm font-bold text-red-700 text-center"
                >
                    {{ errorMsg }}
                </div>

                <!-- PASO 1: LOGO GRANDE + PIN + TECLADO NUMÉRICO DE ALTO CONTRASTE -->
                <div v-if="step === 'pin'" class="flex-1 flex flex-col justify-between gap-4 min-h-0">
                    <div class="text-center space-y-2 shrink-0">
                        <div class="flex items-center justify-center py-1">
                            <img
                                :src="companyLogo"
                                :alt="companyName"
                                class="h-20 sm:h-24 w-auto max-w-[260px] object-contain"
                            />
                        </div>
                        <h1 class="text-sm sm:text-base font-extrabold text-slate-800 uppercase tracking-wide">
                            Ingresa tu PIN de 4 dígitos
                        </h1>
                        <!-- 4 casillas de PIN con bordes bien marcados -->
                        <div class="flex items-center justify-center gap-4">
                            <div
                                v-for="i in 4"
                                :key="i"
                                class="h-12 w-12 sm:h-14 sm:w-14 rounded-2xl border-2 flex items-center justify-center text-3xl font-black transition-all shadow-inner"
                                :class="pin.length >= i ? 'border-[#465FFF] bg-[#ECF3FF] text-[#465FFF] scale-105' : 'border-slate-300 bg-slate-100 text-slate-300'"
                            >
                                {{ pin.length >= i ? '•' : '' }}
                            </div>
                        </div>
                        <p v-if="loading" class="text-xs font-extrabold text-[#465FFF]">
                            Verificando PIN...
                        </p>
                    </div>

                    <!-- Teclado numérico de alto contraste sobre bandeja gris-azulada -->
                    <div class="flex-1 rounded-2xl bg-slate-100 border border-slate-200 p-2 grid grid-cols-3 gap-2">
                        <button
                            v-for="n in [1, 2, 3, 4, 5, 6, 7, 8, 9]"
                            :key="n"
                            type="button"
                            @click="pressDigit(n)"
                            :disabled="loading"
                            class="min-h-[58px] rounded-2xl border-2 border-slate-300 bg-white hover:border-[#465FFF] hover:bg-[#ECF3FF] active:bg-[#465FFF] active:text-white active:border-[#465FFF] text-3xl sm:text-4xl font-black text-slate-900 shadow-sm transition-all"
                        >
                            {{ n }}
                        </button>
                        <button
                            type="button"
                            @click="clearPin"
                            :disabled="loading"
                            class="min-h-[58px] rounded-2xl border-2 border-amber-300 bg-amber-50 hover:bg-amber-100 active:bg-amber-500 active:text-white text-sm font-black uppercase tracking-wide text-amber-900 shadow-sm transition-all"
                        >
                            Limpiar
                        </button>
                        <button
                            type="button"
                            @click="pressDigit(0)"
                            :disabled="loading"
                            class="min-h-[58px] rounded-2xl border-2 border-slate-300 bg-white hover:border-[#465FFF] hover:bg-[#ECF3FF] active:bg-[#465FFF] active:text-white active:border-[#465FFF] text-3xl sm:text-4xl font-black text-slate-900 shadow-sm transition-all"
                        >
                            0
                        </button>
                        <button
                            type="button"
                            @click="backspacePin"
                            :disabled="loading"
                            class="min-h-[58px] rounded-2xl border-2 border-red-300 bg-red-50 hover:bg-red-100 active:bg-red-600 active:text-white text-sm font-black uppercase tracking-wide text-red-700 shadow-sm transition-all"
                        >
                            Borrar
                        </button>
                    </div>
                </div>

                <!-- PASO 2: EMPLEADO IDENTIFICADO -> 4 BOTONES GRANDES DE ALTO CONTRASTE -->
                <div v-else-if="step === 'select_tipo' && employee" class="flex-1 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-2 border-b border-gray-100 pb-2">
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
                            class="px-4 py-2 rounded-xl border border-gray-300 bg-white text-xs font-bold text-gray-700 hover:bg-gray-50 shrink-0"
                        >
                            Cancelar
                        </button>
                    </div>

                    <div v-if="todayPunches.length > 0" class="rounded-xl bg-gray-50 border border-gray-200 px-4 py-2 flex flex-wrap items-center gap-2">
                        <span class="text-xs leading-4 font-bold uppercase tracking-wider text-gray-500 mr-1">
                            Hoy:
                        </span>
                        <span
                            v-for="(p, i) in todayPunches"
                            :key="i"
                            class="px-2 py-1 rounded-md bg-white border border-gray-200 text-xs leading-4 font-semibold text-gray-700"
                        >
                            {{ p.tipo_label }} <strong class="font-mono tabular-nums text-gray-900">{{ p.hora }}</strong>
                        </span>
                    </div>

                    <p class="text-xs font-bold uppercase tracking-wider text-gray-600 text-center">
                        Toca tu movimiento para registrar y tomar foto
                    </p>

                    <div class="grid grid-cols-1 gap-4 flex-1">
                        <button
                            v-for="btn in punchButtons"
                            :key="btn.key"
                            type="button"
                            @click="submitPunch(btn.key)"
                            :disabled="loading || !cameraReady"
                            class="relative min-h-[78px] rounded-2xl border-2 px-6 py-4 shadow-md transition-all disabled:opacity-50 flex items-center justify-between gap-4 text-left"
                            :class="[btn.baseClass, suggestedTipo === btn.key ? btn.ringClass : 'opacity-95']"
                        >
                            <div class="flex items-center gap-4 min-w-0">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/20">
                                    <svg class="h-8 w-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" :d="btn.iconPath" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <span class="block text-lg sm:text-xl font-black tracking-wide leading-tight">
                                        {{ loading ? 'REGISTRANDO...' : btn.label }}
                                    </span>
                                    <span class="block text-xs font-medium text-white/90">
                                        {{ btn.sub }}
                                    </span>
                                </div>
                            </div>

                            <span
                                v-if="suggestedTipo === btn.key"
                                class="px-4 py-1 rounded-full bg-white text-gray-900 text-xs leading-4 font-black uppercase tracking-wider shadow-sm shrink-0"
                            >
                                Recomendado
                            </span>
                        </button>
                    </div>
                </div>

                <!-- PASO 3: CONFIRMACIÓN VISUAL + FOTO + SONIDO Y VOZ -->
                <div v-else-if="step === 'done' && lastConfirmation" class="flex-1 flex flex-col items-center justify-center text-center gap-4">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 border-4 border-emerald-50">
                        <svg class="h-10 w-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>

                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 block">
                            Asistencia registrada
                        </span>
                        <h2 class="text-2xl font-black text-gray-900 mt-1">
                            {{ lastConfirmation.empleado }}
                        </h2>
                        <p class="text-base font-extrabold text-[#465FFF] mt-1">
                            {{ lastConfirmation.tipo_label }} — {{ lastConfirmation.hora }}
                        </p>
                        <span
                            v-if="lastConfirmation.es_retardo"
                            class="inline-block mt-2 px-4 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold"
                        >
                            Retardo (+{{ lastConfirmation.minutos_retardo }} min)
                        </span>
                        <span
                            v-else-if="lastConfirmation.tipo === 'entrada'"
                            class="inline-block mt-2 px-4 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold"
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
                        class="w-full max-w-xs py-4 rounded-2xl bg-[#465FFF] text-white text-sm font-extrabold hover:bg-[#3641F5] shadow-theme-xs"
                    >
                        Listo (Siguiente empleado)
                    </button>
                </div>
            </section>
        </main>
    </div>
</template>
<style scoped>
.kiosk-stage {
    background-image:
        radial-gradient(560px 260px at 50% 0%, rgba(70, 95, 255, 0.11), transparent 65%),
        radial-gradient(420px 220px at 100% 100%, rgba(18, 183, 106, 0.07), transparent 65%);
}

@media (prefers-reduced-motion: reduce) {
    .kiosk-stage * {
        animation-duration: 0.01ms !important;
        transition-duration: 0.01ms !important;
    }
}
</style>
