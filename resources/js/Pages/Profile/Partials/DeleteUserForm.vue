<script setup>
import AppButton from '@/Components/AppButton.vue'; // <--- Usamos TU botón
import AppInput from '@/Components/AppInput.vue';   // <--- Usamos TU input
import AppModal from '@/Components/AppModal.vue';   // <--- Usamos TU modal
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;
    nextTick(() => passwordInput.value.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;
    form.reset();
};
</script>

<template>
    <section class="space-y-6">
        <header>
            <h2 class="text-lg font-black text-gray-900">Eliminar Cuenta</h2>
            <p class="mt-1 text-sm text-gray-600">
                Una vez que se elimine tu cuenta, todos sus recursos y datos se eliminarán permanentemente.
            </p>
        </header>

        <AppButton variant="danger" @click="confirmUserDeletion">
            Eliminar Cuenta
        </AppButton>

        <AppModal :show="confirmingUserDeletion" type="danger" title="¿Estás seguro?" @close="closeModal">
            
            <template #icon>
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </template>

            <div class="text-left">
                <p class="mb-4">
                    Una vez eliminada la cuenta, no hay vuelta atrás. Por favor ingresa tu contraseña para confirmar que deseas eliminar tu cuenta de forma permanente.
                </p>

                <AppInput
                    ref="passwordInput"
                    v-model="form.password"
                    type="password"
                    placeholder="Contraseña"
                    :error="form.errors.password"
                    @keyup.enter="deleteUser"
                />
            </div>

            <template #footer>
                <AppButton variant="secondary" @click="closeModal" class="w-full justify-center">
                    Cancelar
                </AppButton>

                <AppButton variant="danger" @click="deleteUser" :disabled="form.processing" class="w-full justify-center">
                    Sí, Eliminar Cuenta
                </AppButton>
            </template>
        </AppModal>
    </section>
</template>