<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppButton from '@/Components/AppButton.vue';

const props = defineProps({
    products: Object,
});

const form = useForm({});

const deleteProduct = (id) => {
    if (confirm('¿Estás seguro de eliminar este producto del catálogo?')) {
        form.delete(route('products.destroy', id));
    }
};

const getBadgeColor = (tipo) => {
    const colors = {
        'producto': 'bg-blue-100 text-blue-700',
        'servicio': 'bg-purple-100 text-purple-700',
        'software': 'bg-green-100 text-green-700'
    };
    return colors[tipo] || 'bg-gray-100 text-gray-700';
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
</script><template>
    <Head title="Catálogo Maestro de Items" />

    <AuthenticatedLayout>
        <div class="space-y-6">
            <!-- HEADER TAILADMIN -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 tracking-tight">Catálogo de Productos y Servicios</h1>
                    <p class="text-sm text-gray-500 mt-1">Administración y control maestro de items</p>
                </div>
                
                <AppButton :href="route('products.create')" variant="primary">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Alta de Registro
                </AppButton>
            </div>

            <!-- CONTENEDOR DE TABLA -->
            <div class="bg-white rounded-2xl shadow-theme-xs border border-gray-200 overflow-hidden flex flex-col">
                <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-4">
                    <div class="text-sm font-semibold text-gray-800">
                        Catálogo de Items
                    </div>
                    <div class="text-xs text-gray-500 font-medium">
                        Total: <span class="font-semibold text-gray-800">{{ products.total }}</span> items
                    </div>
                </div>

                <div>
                        <!-- DESKTOP TABLE -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full text-left whitespace-nowrap">
                                <thead class="border-b border-gray-100 bg-gray-50/75 text-gray-500 text-xs font-medium">
                                    <tr>
                                        <th class="px-6 py-3.5 w-32">Código</th>
                                        <th class="px-6 py-3.5">Concepto / Descripción</th>
                                        <th class="px-6 py-3.5 text-center w-32">Categoría</th>
                                        <th class="px-6 py-3.5">Claves SAT</th>
                                        <th class="px-6 py-3.5 w-48">Precio Unitario</th>
                                        <th class="px-6 py-3.5 text-right pr-6 w-32">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-sm">
                                    <tr v-for="product in products.data" :key="product.id" class="hover:bg-gray-50/60 transition-colors">
                                        <!-- CÓDIGO -->
                                        <td class="px-6 py-4">
                                            <span class="font-mono text-xs font-medium text-gray-700 bg-gray-100 px-2.5 py-1 rounded-md border border-gray-200">
                                                {{ product.codigo || 'S/C' }}
                                            </span>
                                        </td>
                                        <!-- CONCEPTO -->
                                        <td class="px-6 py-4">
                                            <div class="flex flex-col">
                                                <span class="font-medium text-gray-800">{{ product.nombre }}</span>
                                                <span class="text-xs text-gray-500 mt-0.5 max-w-sm truncate">{{ product.descripcion || 'Sin descripción adicional' }}</span>
                                            </div>
                                        </td>
                                        <!-- CATEGORÍA -->
                                        <td class="px-6 py-4 text-center">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize"
                                                :class="product.tipo === 'servicio' ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700'">
                                                {{ product.tipo }}
                                            </span>
                                        </td>
                                        <!-- FISCAL -->
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-2 text-xs text-gray-600 font-mono">
                                                <span>{{ product.sat_clave_prod_serv }}</span>
                                                <span class="text-gray-300">/</span>
                                                <span>{{ product.sat_clave_unidad }}</span>
                                            </div>
                                        </td>
                                        <!-- PRECIO -->
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-gray-900">
                                                ${{ Number(product.precio_unitario).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                                                <span class="text-xs font-normal text-gray-500 ml-1">MXN</span>
                                            </div>
                                        </td>
                                        <!-- ACCIONES -->
                                        <td class="px-6 py-4 whitespace-nowrap text-right pr-6">
                                            <div class="flex items-center justify-end gap-2">
                                                <Link v-if="product.id" :href="route('products.edit', product.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Editar">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                                </Link>
                                                <button @click="deleteProduct(product.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#F04438] hover:text-[#F04438] hover:bg-red-50 shadow-theme-xs transition-colors" title="Eliminar">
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
                            <div v-for="product in products.data" :key="product.id" class="p-4 space-y-3">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <span class="font-mono text-xs font-medium text-gray-700 bg-gray-100 px-2 py-0.5 rounded border border-gray-200">{{ product.codigo || 'S/C' }}</span>
                                        <p class="text-sm font-semibold text-gray-800 mt-1">{{ product.nombre }}</p>
                                    </div>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium capitalize"
                                        :class="product.tipo === 'servicio' ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700'">
                                        {{ product.tipo }}
                                    </span>
                                </div>

                                <div class="flex justify-between items-center py-2 px-3 bg-gray-50 rounded-lg text-xs">
                                    <div>
                                        <span class="text-gray-500">Precio</span>
                                        <p class="font-semibold text-gray-900">${{ Number(product.precio_unitario).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }} MXN</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-gray-500">SAT / Unidad</span>
                                        <p class="font-mono text-gray-700">{{ product.sat_clave_prod_serv }} / {{ product.sat_clave_unidad }}</p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-end gap-2 pt-1">
                                    <Link v-if="product.id" :href="route('products.edit', product.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#465FFF] hover:text-[#465FFF] hover:bg-gray-50 shadow-theme-xs transition-colors" title="Editar">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
                                    </Link>
                                    <button @click="deleteProduct(product.id)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-[#F04438] hover:text-[#F04438] hover:bg-red-50 shadow-theme-xs transition-colors" title="Eliminar">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- EMPTY STATE -->
                        <div v-if="products.data.length === 0" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center text-gray-400 border border-gray-100 mb-4">
                                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 5l-8-4-8 4m16 5l-8-4-8 4" /></svg>
                                </div>
                                <h3 class="text-base font-semibold text-gray-800">Catálogo de items vacío</h3>
                                <p class="text-sm text-gray-500 mt-1 mb-6">Comienza registrando tu primer producto o servicio.</p>
                                <AppButton :href="route('products.create')" variant="primary">Registrar Primer Item</AppButton>
                            </div>
                        </div>
                        
                        <!-- PAGINACIÓN -->
                        <div v-if="products.data.length > 0" class="px-6 py-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4 bg-gray-50/75">
                            <div class="text-xs text-gray-500">
                                Mostrando <span class="font-semibold text-gray-700">{{ products.from }}</span> a <span class="font-semibold text-gray-700">{{ products.to }}</span> de <span class="font-semibold text-gray-700">{{ products.total }}</span> items
                            </div>
                            <div class="flex gap-1.5 overflow-x-auto">
                                <Link 
                                    v-for="link in products.links" 
                                    :key="link.label" 
                                    :href="pageUrl(link.url)" 
                                    v-html="link.label" 
                                    preserve-scroll preserve-state
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors border shadow-theme-xs shrink-0 whitespace-nowrap"
                                    :class="link.active 
                                        ? 'bg-[#465FFF] border-[#465FFF] text-white font-semibold' 
                                        : 'bg-white border-gray-200 text-gray-700 hover:border-[#465FFF] hover:text-[#465FFF]'"
                                    :style="!link.url ? 'opacity: 0.4; pointer-events: none;' : ''"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <!-- FLOATING ACTION BUTTON (MOBILE) -->
        <Link 
            :href="route('products.create')" 
            class="lg:hidden fixed bottom-24 right-6 w-16 h-16 bg-[#84BD00] text-white rounded-full flex items-center justify-center shadow-2xl shadow-green-600/40 z-[90] active:scale-90 transition-all duration-200 border-4 border-white/20"
        >
            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
        </Link>
    </AuthenticatedLayout>
</template>

<style scoped>
.animate-fade-in { animation: fadeInUp 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
</style>
