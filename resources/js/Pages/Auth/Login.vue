<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import AppButton from '@/Components/AppButton.vue'; // <--- Usamos tu nuevo botón
import AppInput from '@/Components/AppInput.vue';   // <--- Usamos tu nuevo input
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: { type: Boolean },
    status: { type: String },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Acceso - Agendasipnet" />

        <div class="w-full bg-white animate-fade-in relative z-10 transition-all duration-300">
            
            <div class="h-1.5 w-full bg-gradient-to-r from-[#6F1132] via-[#C09B57] to-[#6F1132]"></div>

            <div class="px-6 py-10 sm:p-10">
                <div class="mb-10 text-center">
                    <h1 class="text-3xl sm:text-4xl font-black tracking-tight mb-2">
                        <span class="text-gray-900">Agenda</span><span class="text-[#6F1132]">SipNet</span>
                    </h1>
                    
                    <p class="text-[10px] font-black text-gray-400 tracking-[0.2em] uppercase">
                        Control Operativo Inteligente
                    </p>
                    
                    <div class="flex justify-center gap-1.5 mt-6 opacity-60">
                          <div class="h-1 w-6 rounded-full bg-[#6F1132]"></div> 
                          <div class="h-1 w-6 rounded-full bg-[#C09B57]"></div> 
                          <div class="h-1 w-6 rounded-full bg-[#6F1132]"></div> 
                    </div>
                </div>

                <div v-if="status" class="mb-6 text-[11px] font-black text-[#84BD00] text-center uppercase tracking-widest border border-green-100 bg-green-50/50 py-3 rounded-xl transition-all">
                    {{ status }}
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <div class="space-y-5">
                        <AppInput 
                            label="E-Mail de Operador"
                            v-model="form.email"
                            type="email"
                            :error="form.errors.email"
                            placeholder="usuario@agendasipnet.com"
                            autofocus
                            required
                        />

                        <AppInput 
                            label="Contraseña Dinámica"
                            v-model="form.password"
                            type="password"
                            :error="form.errors.password"
                            placeholder="••••••••"
                            required
                        />
                    </div>

                    <div class="flex items-center justify-between px-1">
                        <label class="flex items-center cursor-pointer group">
                            <Checkbox name="remember" v-model:checked="form.remember" 
                                class="rounded border-gray-300 text-[#0091DA] focus:ring-[#0091DA]" />
                            <span class="ms-2 text-xs text-gray-500 group-hover:text-gray-900 transition-colors font-bold uppercase tracking-tighter">
                                Sesión Persistente
                            </span>
                        </label>

                        <Link
                            v-if="canResetPassword"
                            :href="route('password.request')"
                            class="text-[10px] text-gray-400 hover:text-[#0091DA] transition-colors font-black uppercase tracking-widest underline underline-offset-4 decoration-transparent hover:decoration-current"
                        >
                            ¿Olvidaste el acceso?
                        </Link>
                    </div>

                    <div class="pt-4">
                        <AppButton 
                            variant="primary" 
                            type="submit" 
                            class="w-full justify-center py-5 rounded-2xl shadow-xl shadow-blue-500/10 text-xs font-black tracking-[0.2em] uppercase"
                            :disabled="form.processing"
                        >
                            {{ form.processing ? 'Verificando...' : 'Iniciar Sesión' }}
                        </AppButton>
                    </div>
                </form>
            </div>
            
            <div class="bg-gray-50 py-5 text-center border-t border-gray-100">
                <span class="text-[9px] text-gray-400 font-black tracking-[0.3em] uppercase opacity-60">
                    Propulsado por AgendaSipNet Core
                </span>
            </div>
        </div>
    </GuestLayout>
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
</style>