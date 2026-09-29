<script setup>
import { ref, onMounted, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import FullCalendar from '@fullcalendar/vue3';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';
import esLocale from '@fullcalendar/core/locales/es';
import axios from 'axios';

const props = defineProps({
    clients: Array,
    users: Array,
});

const calendarOptions = ref({
    plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
    initialView: 'dayGridMonth',
    headerToolbar: {
        left: 'prev,next today',
        center: 'title',
        right: 'dayGridMonth,timeGridWeek,timeGridDay'
    },
    editable: true,
    selectable: true,
    selectMirror: true,
    dayMaxEvents: true,
    events: fetchEvents,
    select: handleDateSelect,
    eventClick: handleEventClick,
    eventDrop: handleEventDrop,
    locale: esLocale, // Completamente en español
});

const fullCalendarRef = ref(null);
const isModalOpen = ref(false);
const isEditing = ref(false);
const selectedEventId = ref(null);

const isRouteModalOpen = ref(false);
const routeStops = ref([]);
const mapsUrl = ref('');
const isLoadingRoute = ref(false);

const form = useForm({
    title: '',
    description: '',
    start_time: '',
    end_time: '',
    client_id: '',
    assigned_user_id: '',
});

async function fetchEvents(info, successCallback, failureCallback) {
    try {
        const response = await axios.get('/agenda/events', {
            params: {
                start: info.startStr,
                end: info.endStr
            }
        });
        const events = response.data.map(event => ({
            id: event.id,
            title: event.title,
            start: event.start_time,
            end: event.end_time,
            extendedProps: {
                description: event.description,
                client_id: event.client_id,
                assigned_user_id: event.assigned_user_id,
                client_name: event.client ? event.client.razon_social : null,
                assigned_name: event.assigned_user ? event.assigned_user.name : null,
            },
            backgroundColor: '#0091DA',
            borderColor: '#007bb5'
        }));
        successCallback(events);
    } catch (error) {
        console.error('Error fetching events:', error);
        failureCallback(error);
    }
}

function handleDateSelect(selectInfo) {
    let start = selectInfo.start;
    let end = selectInfo.end;
    
    // Adjust time for all-day selections to start at current time or 9 AM
    if (selectInfo.allDay) {
        start.setHours(9, 0, 0);
        end = new Date(start.getTime() + 60 * 60 * 1000); // +1 hour
    }

    form.reset();
    form.start_time = toLocalISOString(start).slice(0, 16);
    form.end_time = toLocalISOString(end).slice(0, 16);
    
    isEditing.value = false;
    isModalOpen.value = true;
    
    selectInfo.view.calendar.unselect();
}

function handleEventClick(clickInfo) {
    const event = clickInfo.event;
    selectedEventId.value = event.id;
    
    form.title = event.title;
    form.description = event.extendedProps.description || '';
    form.start_time = toLocalISOString(event.start).slice(0, 16);
    form.end_time = event.end ? toLocalISOString(event.end).slice(0, 16) : form.start_time;
    form.client_id = event.extendedProps.client_id || '';
    form.assigned_user_id = event.extendedProps.assigned_user_id || '';
    
    isEditing.value = true;
    isModalOpen.value = true;
}

function handleEventDrop(dropInfo) {
    const event = dropInfo.event;
    router.put(`/agenda/${event.id}`, {
        title: event.title,
        start_time: toLocalISOString(event.start).replace('T', ' ').slice(0, 19),
        end_time: event.end ? toLocalISOString(event.end).replace('T', ' ').slice(0, 19) : toLocalISOString(event.start).replace('T', ' ').slice(0, 19),
    }, {
        preserveScroll: true,
        onSuccess: () => {
            const calendarApi = dropInfo.view.calendar;
            calendarApi.refetchEvents();
        }
    });
}

function toLocalISOString(date) {
    const tzoffset = (new Date()).getTimezoneOffset() * 60000;
    return (new Date(date - tzoffset)).toISOString().slice(0, -1);
}

function submit() {
    form.transform((data) => ({
        ...data,
        client_id: data.client_id ? Number(data.client_id) : null,
        assigned_user_id: data.assigned_user_id ? Number(data.assigned_user_id) : null,
        start_time: data.start_time ? data.start_time.replace('T', ' ') + (data.start_time.length === 16 ? ':00' : '') : '',
        end_time: data.end_time ? data.end_time.replace('T', ' ') + (data.end_time.length === 16 ? ':00' : '') : '',
    }));

    if (isEditing.value) {
        form.put(`/agenda/${selectedEventId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                refreshCalendar();
            }
        });
    } else {
        form.post('/agenda', {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                refreshCalendar();
            }
        });
    }
}

function deleteEvent() {
    if (confirm('¿Estás seguro de que deseas eliminar esta cita?')) {
        router.delete(`/agenda/${selectedEventId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                refreshCalendar();
            }
        });
    }
}

function closeModal() {
    isModalOpen.value = false;
    form.reset();
}

function refreshCalendar() {
    if (fullCalendarRef.value) {
        const calendarApi = fullCalendarRef.value.getApi();
        if (calendarApi) {
            calendarApi.refetchEvents();
            return;
        }
    }
    router.reload({ only: ['events'] });
}

async function generateRoute() {
    try {
        isLoadingRoute.value = true;
        // Obtenemos la fecha actual del calendario (si no está montado, usamos hoy)
        const calendarEl = document.querySelector('.fc');
        let dateStr = new Date().toISOString().slice(0, 10);
        
        // Consultar backend
        const response = await axios.get('/agenda/route', { params: { date: dateStr } });
        const stops = response.data;
        
        routeStops.value = stops;
        
        if (stops.length > 0) {
            let url = 'https://www.google.com/maps/dir/?api=1';
            if (stops.length === 1) {
                url += `&destination=${encodeURIComponent(stops[0].address)}`;
            } else {
                const destination = stops[stops.length - 1].address;
                url += `&destination=${encodeURIComponent(destination)}`;
                
                const waypoints = stops.slice(0, stops.length - 1).map(s => encodeURIComponent(s.address)).join('|');
                url += `&waypoints=${waypoints}`;
            }
            mapsUrl.value = url;
        } else {
            mapsUrl.value = '';
        }
        
        isRouteModalOpen.value = true;
    } catch (e) {
        console.error('Error fetching route:', e);
        alert('Hubo un error al generar la ruta.');
    } finally {
        isLoadingRoute.value = false;
    }
}

function closeRouteModal() {
    isRouteModalOpen.value = false;
}


</script>

<template>
    <Head title="Agenda y Calendario" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-slate-800 leading-tight">Agenda y Calendario</h2>
                <button @click="generateRoute" class="inline-flex items-center px-4 py-2 bg-[#84BD00] border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-[#6fa000] focus:bg-[#6fa000] active:bg-[#6fa000] focus:outline-none focus:ring-2 focus:ring-[#84BD00] focus:ring-offset-2 transition ease-in-out duration-150">
                    <svg v-if="isLoadingRoute" class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span v-else class="mr-2">📍</span>
                    Ruta del Día
                </button>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl">
                    <div class="p-6 bg-white border-b border-gray-200">
                        <FullCalendar ref="fullCalendarRef" :options="calendarOptions" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal for Create/Edit/View Event -->
        <div v-if="isModalOpen" class="fixed z-10 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" @click="closeModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <form @submit.prevent="submit">
                        <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                {{ isEditing ? 'Ver / Editar Cita' : 'Nueva Cita' }}
                            </h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Título</label>
                                    <input type="text" v-model="form.title" class="mt-1 focus:ring-[#0091DA] focus:border-[#0091DA] block w-full shadow-sm sm:text-sm border-gray-300 rounded-md" required>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Descripción (Opcional)</label>
                                    <textarea v-model="form.description" rows="3" class="mt-1 focus:ring-[#0091DA] focus:border-[#0091DA] block w-full shadow-sm sm:text-sm border-gray-300 rounded-md"></textarea>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Inicio</label>
                                        <input type="datetime-local" v-model="form.start_time" class="mt-1 focus:ring-[#0091DA] focus:border-[#0091DA] block w-full shadow-sm sm:text-sm border-gray-300 rounded-md" required>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700">Fin</label>
                                        <input type="datetime-local" v-model="form.end_time" class="mt-1 focus:ring-[#0091DA] focus:border-[#0091DA] block w-full shadow-sm sm:text-sm border-gray-300 rounded-md" required>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Cliente Asociado (Opcional)</label>
                                    <select v-model="form.client_id" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-[#0091DA] focus:border-[#0091DA] sm:text-sm">
                                        <option value="">Ninguno</option>
                                        <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Asignar a otro usuario (Opcional)</label>
                                    <select v-model="form.assigned_user_id" class="mt-1 block w-full py-2 px-3 border border-gray-300 bg-white rounded-md shadow-sm focus:outline-none focus:ring-[#0091DA] focus:border-[#0091DA] sm:text-sm">
                                        <option value="">Solo yo</option>
                                        <option v-for="user in users" :key="user.id" :value="user.id">{{ user.name }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                            <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-[#0091DA] text-base font-medium text-white hover:bg-[#007bb5] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#0091DA] sm:ml-3 sm:w-auto sm:text-sm" :disabled="form.processing">
                                Guardar
                            </button>
                            <button v-if="isEditing" type="button" @click="deleteEvent" class="mt-3 w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                Eliminar
                            </button>
                            <button type="button" @click="closeModal" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#0091DA] sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                Cancelar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Route Modal -->
        <div v-if="isRouteModalOpen" class="fixed z-10 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" @click="closeRouteModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                                📍
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                    Itinerario de Hoy
                                </h3>
                                <div class="mt-4">
                                    <div v-if="routeStops.length === 0" class="text-sm text-gray-500">
                                        No hay citas con dirección asignada para el día de hoy.
                                    </div>
                                    <ul v-else class="divide-y divide-gray-200">
                                        <li v-for="(stop, index) in routeStops" :key="stop.id" class="py-4 flex">
                                            <div class="ml-3">
                                                <p class="text-sm font-medium text-gray-900">{{ index + 1 }}. {{ stop.time }} - {{ stop.client_name }}</p>
                                                <p class="text-sm text-gray-500">{{ stop.address }}</p>
                                                <p class="text-xs text-indigo-600 font-semibold">{{ stop.title }}</p>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <a v-if="mapsUrl" :href="mapsUrl" target="_blank" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-[#84BD00] text-base font-medium text-white hover:bg-[#6fa000] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#84BD00] sm:ml-3 sm:w-auto sm:text-sm">
                            Abrir en Google Maps
                        </a>
                        <button type="button" @click="closeRouteModal" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Cerrar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style>
/* Custom FullCalendar overrides for Tailwind aesthetic using AgendaSipNet blue */
.fc .fc-button-primary {
    background-color: #0091DA !important;
    border-color: #007bb5 !important;
}
.fc .fc-button-primary:not(:disabled):active,
.fc .fc-button-primary:not(:disabled).fc-button-active {
    background-color: #007bb5 !important;
    border-color: #00608e !important;
}
.fc-event {
    cursor: pointer;
    border-radius: 4px;
    padding: 2px 4px;
}
</style>
