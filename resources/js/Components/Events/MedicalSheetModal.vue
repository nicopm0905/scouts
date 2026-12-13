<script setup>
import { computed, ref, watch } from 'vue'
import axios from 'axios'
import Modal from '@/Components/Shared/Modal.vue'
import SearchInput from '@/Components/Shared/SearchInput.vue'
import BadgeEstado from '@/Components/Shared/BadgeEstado.vue'
import {
    AlertTriangle,
    CreditCard,
    HeartPulse,
    Loader2,
    MessageCircle,
    PhoneCall,
    Pill,
    RefreshCw,
    ShieldAlert,
    X,
} from 'lucide-vue-next'

const props = defineProps({
    show: { type: Boolean, default: false },
    event: { type: Object, required: true },
})

const emit = defineEmits(['close'])

const attendees = ref([])
const loading = ref(false)
const errorMessage = ref('')
const search = ref('')
const onlyAlerts = ref(false)

function normalizeText(value) {
    return String(value || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
}

function telHref(phone) {
    if (!phone) return '#'
    const cleaned = String(phone).replace(/[^\d+]/g, '')
    return cleaned ? `tel:${cleaned}` : '#'
}

function whatsAppHref(phone) {
    if (!phone) return '#'
    const digits = String(phone).replace(/\D/g, '')
    if (!digits) return '#'
    const fullPhone = digits.length === 9 ? `34${digits}` : digits
    return `https://wa.me/${fullPhone}`
}

async function fetchMedicalSheet() {
    if (!props.event?.id) return

    loading.value = true
    errorMessage.value = ''

    try {
        const { data } = await axios.get(route('events.medical-sheet', props.event.id))
        attendees.value = Array.isArray(data?.attendees) ? data.attendees : []
    } catch (error) {
        if (error?.response?.status === 403) {
            errorMessage.value = 'No tienes permiso para consultar la hoja médica de este evento.'
        } else {
            errorMessage.value = 'No se pudo cargar la hoja médica. Comprueba la conexión e inténtalo de nuevo.'
        }
        attendees.value = []
    } finally {
        loading.value = false
    }
}

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            search.value = ''
            onlyAlerts.value = false
            fetchMedicalSheet()
        } else {
            attendees.value = []
            errorMessage.value = ''
        }
    },
)

const alertsCount = computed(() => attendees.value.filter((a) => a.has_medical_alerts).length)

const filteredAttendees = computed(() => {
    const query = normalizeText(search.value)

    return attendees.value.filter((attendee) => {
        if (onlyAlerts.value && !attendee.has_medical_alerts) {
            return false
        }

        if (!query) {
            return true
        }

        return (
            normalizeText(attendee.full_name).includes(query) ||
            normalizeText(attendee.family_name).includes(query)
        )
    })
})
</script>

<template>
    <Modal :show="show" max-width="2xl" @close="emit('close')">
        <div class="space-y-4">
            <!-- Cabecera -->
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-700">
                        <HeartPulse class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <h3 class="truncate text-base font-bold text-slate-900 sm:text-lg">
                            Hoja médica rápida
                        </h3>
                        <p class="truncate text-xs text-slate-500">
                            {{ event.title }} · Consulta registrada (RGPD)
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                    aria-label="Cerrar hoja médica"
                    @click="emit('close')"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <!-- Controles de búsqueda y filtro rápido -->
            <div v-if="!loading && !errorMessage && attendees.length > 0" class="space-y-2.5">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <SearchInput
                        v-model="search"
                        placeholder="Buscar asistente por nombre…"
                        class="sm:max-w-none sm:flex-1"
                    />
                    <label
                        class="inline-flex cursor-pointer items-center justify-between gap-2 rounded-xl border px-3 py-2.5 text-xs font-semibold transition select-none sm:justify-start"
                        :class="onlyAlerts
                            ? 'border-red-300 bg-red-50 text-red-900'
                            : 'border-slate-200 bg-slate-50/80 text-slate-700 hover:bg-slate-100/80'"
                    >
                        <span class="inline-flex items-center gap-2">
                            <input
                                v-model="onlyAlerts"
                                type="checkbox"
                                class="rounded border-slate-300 text-red-600 focus:ring-red-500"
                            />
                            <span>Solo con alergias / medicación</span>
                        </span>
                        <span
                            class="rounded-full px-2 py-0.5 text-[11px] font-bold"
                            :class="alertsCount > 0 ? 'bg-red-100 text-red-800' : 'bg-slate-200 text-slate-600'"
                        >
                            {{ alertsCount }}
                        </span>
                    </label>
                </div>

                <p class="text-xs text-slate-500">
                    Mostrando <span class="font-semibold text-slate-700">{{ filteredAttendees.length }}</span> de {{ attendees.length }} asistentes inscritos
                </p>
            </div>

            <!-- Estado de carga -->
            <div v-if="loading" class="flex flex-col items-center justify-center gap-2.5 py-10 text-center">
                <Loader2 class="h-7 w-7 animate-spin text-brand-600" />
                <p class="text-sm font-medium text-slate-600">Cargando hoja médica de asistentes…</p>
            </div>

            <!-- Estado de error -->
            <div v-else-if="errorMessage" class="rounded-xl border border-red-200 bg-red-50 p-4 text-center space-y-3">
                <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <AlertTriangle class="h-5 w-5" />
                </div>
                <p class="text-sm font-medium text-red-800">{{ errorMessage }}</p>
                <button
                    type="button"
                    class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-red-300 bg-white px-4 py-2 text-xs font-bold text-red-700 transition hover:bg-red-100/60"
                    @click="fetchMedicalSheet"
                >
                    <RefreshCw class="h-3.5 w-3.5" />
                    Reintentar
                </button>
            </div>

            <!-- Sin inscritos -->
            <div
                v-else-if="attendees.length === 0"
                class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 p-6 text-center text-sm text-slate-500"
            >
                No hay asistentes marcados como inscritos en este evento.
            </div>

            <!-- Sin resultados tras filtrar -->
            <div
                v-else-if="filteredAttendees.length === 0"
                class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 p-6 text-center text-sm text-slate-500"
            >
                Ningún asistente coincide con los filtros actuales.
            </div>

            <!-- Listado de tarjetas móvil primero -->
            <div v-else class="max-h-[60vh] space-y-3 overflow-y-auto pr-0.5">
                <article
                    v-for="attendee in filteredAttendees"
                    :key="attendee.member_id"
                    class="rounded-xl border p-3.5 shadow-2xs transition"
                    :class="attendee.has_medical_alerts
                        ? 'border-red-200 bg-red-50/35'
                        : 'border-slate-200 bg-white'"
                >
                    <!-- Identificación -->
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <h4 class="break-words text-sm font-bold text-slate-900">
                                {{ attendee.full_name }}
                            </h4>
                            <p v-if="attendee.role_label" class="text-xs font-medium text-slate-500">
                                {{ attendee.role_label }}
                            </p>
                        </div>
                        <BadgeEstado
                            :label="attendee.has_medical_alerts ? 'Alerta médica' : 'Sin alertas'"
                            :color="attendee.has_medical_alerts ? 'red' : 'green'"
                        />
                    </div>

                    <!-- Bloques médicos destacados -->
                    <div class="mt-3 space-y-2 text-xs">
                        <div
                            v-if="attendee.allergies"
                            class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-2.5 py-2 text-red-900"
                        >
                            <ShieldAlert class="mt-0.5 h-4 w-4 shrink-0 text-red-600" />
                            <div class="min-w-0 break-words">
                                <span class="font-bold uppercase tracking-wide text-red-700">Alergias:</span>
                                <span class="ml-1 font-medium">{{ attendee.allergies }}</span>
                            </div>
                        </div>

                        <div
                            v-if="attendee.intolerances"
                            class="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-2 text-amber-900"
                        >
                            <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                            <div class="min-w-0 break-words">
                                <span class="font-bold uppercase tracking-wide text-amber-800">Intolerancias:</span>
                                <span class="ml-1 font-medium">{{ attendee.intolerances }}</span>
                            </div>
                        </div>

                        <div
                            v-if="attendee.medication"
                            class="flex items-start gap-2 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-2 text-blue-900"
                        >
                            <Pill class="mt-0.5 h-4 w-4 shrink-0 text-blue-600" />
                            <div class="min-w-0 break-words">
                                <span class="font-bold uppercase tracking-wide text-blue-800">Medicación:</span>
                                <span class="ml-1 font-medium">{{ attendee.medication }}</span>
                            </div>
                        </div>

                        <div
                            v-if="attendee.observations"
                            class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-slate-700 break-words"
                        >
                            <span class="font-semibold text-slate-800">Observaciones:</span>
                            <span class="ml-1">{{ attendee.observations }}</span>
                        </div>

                        <p
                            v-if="!attendee.has_medical_alerts && !attendee.observations"
                            class="text-slate-400 italic"
                        >
                            Sin alergias, intolerancias ni medicación registradas.
                        </p>

                        <div
                            v-if="attendee.health_card_number"
                            class="flex items-center gap-1.5 text-[11px] text-slate-600"
                        >
                            <CreditCard class="h-3.5 w-3.5 shrink-0 text-slate-400" />
                            <span>Tarjeta sanitaria:</span>
                            <span class="font-mono font-semibold text-slate-800">{{ attendee.health_card_number }}</span>
                        </div>
                    </div>

                    <!-- Contacto de emergencia -->
                    <div class="mt-3 border-t border-slate-200/80 pt-3">
                        <div v-if="attendee.phone" class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0 text-xs">
                                <p class="font-semibold text-slate-700 truncate">
                                    {{ attendee.family_name || 'Contacto de emergencia' }}
                                </p>
                                <p class="font-mono text-slate-500">{{ attendee.phone }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <a
                                    :href="telHref(attendee.phone)"
                                    class="inline-flex min-h-[40px] flex-1 items-center justify-center gap-1.5 rounded-xl bg-red-600 px-3.5 py-2 text-xs font-bold text-white shadow-2xs transition hover:bg-red-700 sm:flex-initial"
                                >
                                    <PhoneCall class="h-4 w-4 shrink-0" />
                                    <span>Llamar</span>
                                </a>
                                <a
                                    :href="whatsAppHref(attendee.phone)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 transition hover:bg-emerald-100"
                                    title="Abrir WhatsApp del contacto"
                                >
                                    <MessageCircle class="h-4 w-4 shrink-0" />
                                    <span>WhatsApp</span>
                                </a>
                            </div>
                        </div>
                        <p v-else class="text-xs italic text-slate-400">
                            Sin teléfono de contacto de emergencia registrado.
                        </p>
                    </div>
                </article>
            </div>
        </div>

        <template #footer>
            <button type="button" class="btn-secondary btn-sm" @click="emit('close')">
                Cerrar
            </button>
        </template>
    </Modal>
</template>
