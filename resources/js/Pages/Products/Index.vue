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
</script><template>
    <Head title="Catálogo Maestro de Items" />

    <AuthenticatedLayout>
        <div class="py-6 px-4 sm:px-6 lg:px-8 bg-slate-50 flex justify-center text-left font-sans transition-colors duration-300">
            <div class="w-full max-w-[1400px] flex flex-col gap-6">
                
                <!-- HEADER PREMIUM -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4 animate-fade-in">
                    <div>
                        <div class="flex items-center gap-3">
                            <div class="w-1.5 h-10 bg-red-600 rounded-full shadow-[0_0_12px_rgba(227,6,19,0.3)]"></div>
                            <div>
                                <h1 class="text-2xl font-black text-gray-900 tracking-tight">Catálogo de Productos y Servicios</h1>
                            </div>
                        </div>
                    </div>
                    
                    <Link :href="route('products.create')" class="w-full sm:w-auto">
                        <AppButton variant="primary" class="w-full sm:w-auto shadow-xl shadow-blue-500/20 py-3 px-8 text-[10px] font-black uppercase tracking-widest transition-all bg-[#0091DA]">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                            Alta de Registro
                        </AppButton>
                    </Link>
                </div>

                <!-- CONTENEDOR DE TABLA -->
                <div class="bg-white rounded-2xl shadow-xl border border-gray-300 overflow-hidden relative animate-fade-in" style="animation-delay: 0.1s;">
                    <div class="h-2 w-full bg-gradient-to-r from-[#0091DA] via-[#E30613] to-[#84BD00]"></div>
                                    <div>
                        <!-- DESKTOP TABLE -->
                        <div class="hidden md:block overflow-x-auto">
                            <table class="w-full text-left whitespace-nowrap">
                                <thead class="bg-slate-50 text-slate-500 text-[9px] font-black tracking-widest border-b border-gray-200 uppercase transition-colors">
                                    <tr>
                                        <th class="px-6 py-4 w-32">Código</th>
                                        <th class="px-6 py-4">Concepto / Descripción Técnica</th>
                                        <th class="px-6 py-4 text-center w-32">Categoría</th>
                                        <th class="px-6 py-4">Claves Fiscales (SAT)</th>
                                        <th class="px-6 py-4 w-48">Inversión Base</th>
                                        <th class="px-6 py-4 text-right pr-10 w-40">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white transition-colors text-xs">
                                    <tr v-for="product in products.data" :key="product.id" class="group hover:bg-slate-50/50 transition-all duration-150">
                                        <!-- CÓDIGO -->
                                        <td class="px-6 py-3">
                                            <span class="text-[10px] font-black text-[#0091DA] bg-blue-50/50 px-2 py-1 rounded-md border border-blue-100/50 shadow-sm tracking-tighter uppercase">{{ product.codigo || 'S/C' }}</span>
                                        </td>
                                        <!-- CONCEPTO -->
                                        <td class="px-6 py-3">
                                            <div class="flex flex-col leading-tight">
                                                <span class="text-slate-950 font-black text-xs tracking-tight uppercase">{{ product.nombre }}</span>
                                                <span class="text-[9px] font-bold text-slate-400 mt-0.5 max-w-sm truncate italic">{{ product.descripcion || 'SIN ESPECIFICACIONES TÉCNICAS' }}</span>
                                            </div>
                                        </td>
                                        <!-- CATEGORÍA -->
                                        <td class="px-6 py-3 text-center">
                                            <span :class="getBadgeColor(product.tipo)" class="px-2 py-0.5 rounded-md font-black text-[8px] tracking-[0.1em] uppercase border border-current opacity-80 shadow-sm inline-block">
                                                {{ product.tipo }}
                                            </span>
                                        </td>
                                        <!-- FISCAL -->
                                        <td class="px-6 py-3">
                                            <div class="flex items-center gap-3">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-[8px] font-black text-slate-400 uppercase">SAT:</span>
                                                    <span class="text-[10px] font-black text-slate-700 tracking-tight">{{ product.sat_clave_prod_serv }}</span>
                                                </div>
                                                <div class="w-px h-3 bg-slate-200"></div>
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-[8px] font-black text-slate-400 uppercase">UNID:</span>
                                                    <span class="text-[10px] font-bold text-slate-500 tracking-tighter">{{ product.sat_clave_unidad }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <!-- PRECIO -->
                                        <td class="px-6 py-3">
                                            <div class="text-xs font-black text-slate-950">
                                                ${{ Number(product.precio_unitario).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }}
                                                <span class="text-[8px] font-black text-[#84BD00] ml-1 uppercase">MXN</span>
                                            </div>
                                        </td>
                                        <!-- ACCIONES -->
                                        <td class="px-6 py-3 whitespace-nowrap text-right pr-6">
                                            <div class="flex items-center justify-end gap-2">
                                                <Link v-if="product.id" :href="route('products.edit', product.id)" class="p-2 rounded-lg bg-blue-50 text-[#0091DA] hover:bg-[#0091DA] hover:text-white transition-all shadow-sm border border-blue-100">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                                </Link>
                                                <button @click="deleteProduct(product.id)" class="p-2 rounded-lg bg-red-50 text-[#E30613] hover:bg-[#E30613] hover:text-white transition-all shadow-sm border border-red-100">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- MOBILE CARDS -->
                        <div class="md:hidden divide-y divide-slate-100 bg-white">
                            <div v-for="product in products.data" :key="product.id" class="p-5 space-y-4 relative overflow-hidden">
                                <div class="absolute left-0 top-0 bottom-0 w-1 bg-[#0091DA]"></div>
                                
                                <div class="flex justify-between items-start pl-2">
                                    <div class="space-y-1">
                                        <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">{{ product.codigo || 'SIN CÓDIGO' }}</span>
                                        <p class="text-sm font-black text-slate-950 uppercase tracking-tight">{{ product.nombre }}</p>
                                    </div>
                                    <span :class="getBadgeColor(product.tipo)" class="px-2 py-0.5 rounded-md font-black text-[8px] uppercase border border-current shadow-sm h-fit">
                                        {{ product.tipo }}
                                    </span>
                                </div>

                                <div class="bg-slate-50/50 p-4 rounded-2xl border border-slate-100 space-y-3 ml-2">
                                    <div class="flex justify-between items-center text-[9px] font-black uppercase tracking-widest text-slate-500">
                                        <span>Inversión</span>
                                        <span class="text-xs text-slate-900">${{ Number(product.precio_unitario).toLocaleString('es-MX', { minimumFractionDigits: 2 }) }} <span class="text-[#84BD00]">MXN</span></span>
                                    </div>
                                    <div class="h-px bg-slate-100"></div>
                                    <div class="flex justify-between items-center text-[9px] font-black uppercase tracking-widest text-slate-500">
                                        <span>SAT / Unidad</span>
                                        <span class="text-slate-700">{{ product.sat_clave_prod_serv }} / {{ product.sat_clave_unidad }}</span>
                                    </div>
                                </div>

                                <div class="flex gap-3 pt-1 pl-2">
                                    <Link v-if="product.id" :href="route('products.edit', product.id)" class="flex-1 py-3 bg-blue-50 text-[#0091DA] rounded-xl font-black text-[10px] uppercase tracking-widest text-center">Editar Registro</Link>
                                    <button @click="deleteProduct(product.id)" class="flex-1 py-3 bg-red-50 text-red-600 rounded-xl font-black text-[10px] uppercase tracking-widest text-center">Eliminar</button>
                                </div>
                            </div>
                        </div>

                        <!-- EMPTY STATE -->
                        <div v-if="products.data.length === 0" class="px-6 py-20 text-center">
                            <div class="flex flex-col items-center gap-4">
                                <div class="w-16 h-16 bg-slate-50 rounded-2xl flex items-center justify-center text-slate-300 border border-slate-100 shadow-inner">
                                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 5l-8-4-8 4m16 5l-8-4-8 4" /></svg>
                                </div>
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] italic">Catálogo de items vacío</p>
                                <Link :href="route('products.create')">
                                    <AppButton variant="secondary" class="py-2.5 px-8">Registrar Primer Item</AppButton>
                                </Link>
                            </div>
                        </div>
                        
                        <!-- PAGINACIÓN -->
                        <div v-if="products.data.length > 0" class="px-6 py-5 border-t border-gray-100 flex flex-col items-center gap-4 bg-gray-50/30">
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]">
                                Mostrando <span class="text-slate-900">{{ products.from }}</span> - <span class="text-slate-900">{{ products.to }}</span> de <span class="text-slate-900">{{ products.total }}</span>
                            </div>
                            <div class="flex gap-1.5 overflow-x-auto pb-2 w-full justify-center px-4 custom-paginator">
                                <Link 
                                    v-for="link in products.links" 
                                    :key="link.label" 
                                    :href="link.url ?? '#'" 
                                    v-html="link.label" 
                                    class="px-3.5 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all border shadow-sm shrink-0"
                                    :class="link.active 
                                        ? 'bg-[#0091DA] border-[#0091DA] text-white shadow-lg shadow-blue-500/20' 
                                        : 'bg-white border-slate-200 text-slate-500 hover:border-[#0091DA] hover:text-[#0091DA]'"
                                    :style="!link.url ? 'opacity: 0.3; pointer-events: none;' : ''"
                                />
                            </div>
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
