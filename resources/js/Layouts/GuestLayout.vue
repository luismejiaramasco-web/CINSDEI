<script setup>
import { Link } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted } from 'vue';
import PWAInstallBanner from '@/Components/PWAInstallBanner.vue';

const canvasRef = ref(null);
let ctx;
let particles = [];
let animationFrameId;
const particleCount = 60; // Reducido de 180 para rendimiento
const connectionDistance = 100; // Reducido un poco
const mouse = { x: null, y: null, radius: 100 };

const systemColors = ['#0091DA', '#E30613', '#84BD00', '#FFC20E'];

class Particle {
    constructor(w, h) {
        this.w = w;
        this.h = h;
        this.reset();
    }

    reset() {
        this.x = Math.random() * this.w;
        this.y = Math.random() * this.h;
        this.vx = (Math.random() - 0.5) * 0.8; 
        this.vy = (Math.random() - 0.5) * 0.8;
        this.size = Math.random() * 3 + 1; 
        this.color = systemColors[Math.floor(Math.random() * systemColors.length)];
        this.opacity = Math.random() * 0.5 + 0.2;
        this.flickerOffset = Math.random() * Math.PI * 2;
    }

    update() {
        // Interacción simple
        if (mouse.x !== null) {
            let dx = mouse.x - this.x;
            let dy = mouse.y - this.y;
            let distance = Math.sqrt(dx * dx + dy * dy);
            if (distance < mouse.radius) {
                let force = (mouse.radius - distance) / mouse.radius;
                let angle = Math.atan2(dy, dx);
                this.x -= Math.cos(angle) * force * 1.5;
                this.y -= Math.sin(angle) * force * 1.5;
            }
        }

        this.x += this.vx;
        this.y += this.vy;

        if (this.x < -10) this.x = this.w + 10;
        if (this.x > this.w + 10) this.x = -10;
        if (this.y < -10) this.y = this.h + 10;
        if (this.y > this.h + 10) this.y = -10;
    }

    draw() {
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
        ctx.fillStyle = this.color;
        ctx.globalAlpha = this.opacity;
        ctx.fill();
        ctx.globalAlpha = 1;

        // Quitamos shadowBlur porque destruye el rendimiento en móviles
    }
}

const init = () => {
    const w = canvasRef.value.width = window.innerWidth;
    const h = canvasRef.value.height = window.innerHeight;
    particles = [];
    for (let i = 0; i < particleCount; i++) {
        particles.push(new Particle(w, h));
    }
};

const drawConnections = () => {
    for (let i = 0; i < particles.length; i++) {
        for (let j = i + 1; j < particles.length; j++) {
            let dx = particles[i].x - particles[j].x;
            let dy = particles[i].y - particles[j].y;
            let distance = Math.sqrt(dx * dx + dy * dy);

            if (distance < connectionDistance) {
                ctx.beginPath();
                ctx.strokeStyle = particles[i].color;
                ctx.globalAlpha = (1 - distance / connectionDistance) * 0.2;
                ctx.lineWidth = 0.5;
                ctx.moveTo(particles[i].x, particles[i].y);
                ctx.lineTo(particles[j].x, particles[j].y);
                ctx.stroke();
            }
        }
    }
};

const animate = () => {
    ctx.clearRect(0, 0, canvasRef.value.width, canvasRef.value.height);
    
    particles.forEach(p => {
        p.update();
        p.draw();
    });
    
    drawConnections();
    
    animationFrameId = requestAnimationFrame(animate);
};

const handleMouseMove = (e) => {
    mouse.x = e.clientX;
    mouse.y = e.clientY;
};

const handleWindowResize = () => {
    init();
};

onMounted(() => {
    ctx = canvasRef.value.getContext('2d');
    init();
    animate();
    window.addEventListener('mousemove', handleMouseMove);
    window.addEventListener('resize', handleWindowResize);
});

onUnmounted(() => {
    cancelAnimationFrame(animationFrameId);
    window.removeEventListener('mousemove', handleMouseMove);
    window.removeEventListener('resize', handleWindowResize);
});
</script>

<template>
    <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-[#0f172a] relative overflow-hidden font-sans">
        <!-- Banner de Instalación PWA -->
        <PWAInstallBanner />
        
        <!-- ELEMENTOS DE FONDO GALÁCTICO -->
        <div class="absolute inset-0 z-0">
            <!-- Capa de Nebulosa Estática/Animada -->
            <div class="absolute inset-0 opacity-40 animate-slow-glow transition-all duration-1000" style="
                background: 
                radial-gradient(circle at 10% 20%, rgba(0, 145, 218, 0.25) 0%, transparent 40%),
                radial-gradient(circle at 90% 10%, rgba(227, 6, 19, 0.2) 0%, transparent 40%),
                radial-gradient(circle at 80% 85%, rgba(132, 189, 0, 0.2) 0%, transparent 45%),
                radial-gradient(circle at 15% 80%, rgba(255, 194, 14, 0.25) 0%, transparent 40%),
                radial-gradient(circle at 50% 50%, rgba(15, 23, 42, 1) 0%, rgba(2, 6, 23, 1) 100%);
            "></div>

            <!-- Canvas de Partículas Interactivas -->
            <canvas ref="canvasRef" class="absolute inset-0 block"></canvas>

            <!-- Luces de ambiente sutiles -->
            <div class="absolute top-0 left-0 w-full h-full pointer-events-none opacity-30 mix-blend-screen overflow-hidden">
                <div class="absolute -top-1/4 -left-1/4 w-3/4 h-3/4 bg-[#0091DA]/20 blur-[120px] rounded-full animate-float"></div>
                <div class="absolute -bottom-1/4 -right-1/4 w-3/4 h-3/4 bg-[#E30613]/10 blur-[120px] rounded-full animate-float" style="animation-delay: -5s;"></div>
            </div>
        </div>

        <!-- CONTENEDOR DE LOGIN -->
        <div class="w-full sm:max-w-md px-4 sm:px-6 py-8 relative z-10 drop-shadow-2xl flex items-center justify-center min-h-[calc(100vh-80px)] sm:min-h-0">
            <div class="w-full bg-white rounded-[2.5rem] p-1 border border-slate-100 shadow-[0_0_50px_rgba(0,145,218,0.1)] overflow-hidden">
                <slot />
            </div>
        </div>

        <!-- Adorno sutil inferior -->
        <div class="pb-8 text-center animate-pulse relative z-10 w-full px-4">
            <p class="text-[9px] font-black text-white/30 uppercase tracking-[0.5em] flex items-center justify-center gap-3">
                <span class="h-px w-8 bg-gradient-to-r from-transparent to-white/20"></span>
                Sistema Seguro Operativo
                <span class="h-px w-8 bg-gradient-to-l from-transparent to-white/20"></span>
            </p>
        </div>
    </div>
</template>

<style scoped>
@keyframes slowGlow {
    0%, 100% { filter: contrast(1.1) brightness(1); }
    50% { filter: contrast(1.3) brightness(1.2); }
}

@keyframes float {
    0%, 100% { transform: translate(0, 0); }
    33% { transform: translate(30px, 50px); }
    66% { transform: translate(-20px, 20px); }
}

.animate-slow-glow {
    animation: slowGlow 15s ease-in-out infinite;
}

.animate-float {
    animation: float 25s ease-in-out infinite;
}

:deep(.animate-fade-in) {
    animation: cardEntrance 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes cardEntrance {
    from { 
        opacity: 0; 
        transform: translateY(30px) scale(0.95);
        filter: blur(10px);
    }
    to { 
        opacity: 1; 
        transform: translateY(0) scale(1);
        filter: blur(0);
    }
}
</style>