<script setup>
import { ref, computed, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import Modal from '@/Components/Shared/Modal.vue'
import BadgeEstado from '@/Components/Shared/BadgeEstado.vue'
import { MessageCircle, Copy, Check, ExternalLink, X, Filter } from 'lucide-vue-next'

const props = defineProps({
    show: { type: Boolean, default: false },
    defaultBranch: { type: String, default: '' },
    event: { type: Object, default: null },
    amount: { type: [String, Number], default: null },
    chargeDueDate: { type: String, default: '' },
    enrollments: { type: Array, default: () => [] },
    members: { type: Array, default: () => [] },
})

const emit = defineEmits(['close'])

const page = usePage()
const groupShortName = computed(() => page.props.group?.short_name || 'Grupo Scout')
const groupHeader = computed(() => `⚜️ *${groupShortName.value.toUpperCase()}* ⚜️`)

const selectedTemplate = ref('campamento')
const targetBranch = ref('grupo')
const eventTitle = ref('')
const location = ref('')
const dateRange = ref('')
const paymentDueDate = ref('')
const meetingPoint = ref('')
const amountInput = ref('')
const customNotes = ref('')
const onlyPendingAuth = ref(false)

const templates = [
    { id: 'campamento', label: 'Aviso de Campamento / Salida' },
    { id: 'cuota', label: 'Recordatorio de Pago / Cuota' },
    { id: 'autorizacion', label: 'Autorizaciones y Ficha Médica' },
    { id: 'personalizado', label: 'Mensaje Personalizado' },
]

const branchNames = {
    grupo: 'Todo el grupo ⚜️',
    castor: 'Castores 🦫',
    lobato: 'Lobatos 🐺',
    ranger: 'Rangers ⚜️',
    pionero: 'Pioneros 🔥',
    ruta: 'Rutas 🧭',
    responsable: 'Responsables 🩵',
}

const branchPlainNames = {
    castor: 'Castores',
    lobato: 'Lobatos',
    ranger: 'Rangers',
    pionero: 'Pioneros',
    ruta: 'Rutas',
    responsable: 'Responsables',
}

function formatIsoDateOnly(iso) {
    if (!iso) return ''
    const normalized = /^\d{4}-\d{2}-\d{2}$/.test(iso) ? `${iso}T12:00:00` : iso
    const date = new Date(normalized)
    if (Number.isNaN(date.getTime())) return ''
    return date.toLocaleDateString('es-ES', { day: 'numeric', month: 'long', year: 'numeric' })
}

function formatEventDateRange(startIso, endIso) {
    if (!startIso) return ''
    const start = new Date(startIso)
    if (Number.isNaN(start.getTime())) return ''

    const startDay = start.getDate()
    const startMonth = start.toLocaleDateString('es-ES', { month: 'long' })
    const startYear = start.getFullYear()

    if (!endIso) {
        return `${startDay} de ${startMonth} de ${startYear}`
    }

    const end = new Date(endIso)
    if (Number.isNaN(end.getTime())) {
        return `${startDay} de ${startMonth} de ${startYear}`
    }

    const sameDay =
        start.getFullYear() === end.getFullYear() &&
        start.getMonth() === end.getMonth() &&
        start.getDate() === end.getDate()

    if (sameDay) {
        const startTime = start.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' })
        const endTime = end.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' })
        return `${startDay} de ${startMonth} de ${startYear} (${startTime} - ${endTime})`
    }

    const endDay = end.getDate()
    const endMonth = end.toLocaleDateString('es-ES', { month: 'long' })
    const endYear = end.getFullYear()

    if (startYear === endYear && start.getMonth() === end.getMonth()) {
        return `Del ${startDay} al ${endDay} de ${startMonth} de ${startYear}`
    }

    if (startYear === endYear) {
        return `Del ${startDay} de ${startMonth} al ${endDay} de ${endMonth} de ${startYear}`
    }

    return `Del ${startDay} de ${startMonth} de ${startYear} al ${endDay} de ${endMonth} de ${endYear}`
}

function formatEventLocation(ev) {
    if (!ev) return ''
    const place = (ev.location || '').trim()
    const city = (ev.city || '').trim()
    if (place && city && !place.toLowerCase().includes(city.toLowerCase())) {
        return `${place} (${city})`
    }
    return place || city
}

function formatMeetingPoint(ev) {
    if (!ev?.start_at) return 'Local del grupo'
    const start = new Date(ev.start_at)
    if (Number.isNaN(start.getTime())) return 'Local del grupo'
    const time = start.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' })
    return time && time !== '00:00' ? `Local del grupo a las ${time}h` : 'Local del grupo'
}

function formatAmount(raw) {
    if (raw === null || raw === undefined || raw === '') return ''
    const numeric = Number(raw)
    if (!Number.isNaN(numeric)) {
        return `${numeric.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} €`
    }
    return String(raw)
}

function resolveInitialBranch() {
    const eventBranches = props.event?.branches || []
    if (eventBranches.length === 1 && branchNames[eventBranches[0]]) {
        return eventBranches[0]
    }
    if (eventBranches.length > 1) {
        return 'grupo'
    }
    if (props.defaultBranch && branchNames[props.defaultBranch]) {
        return props.defaultBranch
    }
    return 'grupo'
}

function hydrateFromProps() {
    targetBranch.value = resolveInitialBranch()
    eventTitle.value = props.event?.title || ''
    location.value = formatEventLocation(props.event)
    dateRange.value = formatEventDateRange(props.event?.start_at, props.event?.end_at)
    paymentDueDate.value = formatIsoDateOnly(props.chargeDueDate) || dateRange.value
    meetingPoint.value = formatMeetingPoint(props.event)
    amountInput.value = formatAmount(props.amount)
    onlyPendingAuth.value = false
}

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            hydrateFromProps()
        }
    },
    { immediate: true },
)

watch(
    () => [props.event, props.amount, props.chargeDueDate, props.defaultBranch],
    () => {
        if (props.show) {
            hydrateFromProps()
        }
    },
)

const resolvedBranchLabel = computed(() => {
    const eventBranches = props.event?.branches || []
    if (targetBranch.value === 'grupo' && eventBranches.length > 1) {
        return eventBranches
            .map((branch) => branchPlainNames[branch] || branch)
            .join(', ')
    }
    return branchNames[targetBranch.value] || groupShortName.value
})

const generatedMessage = computed(() => {
    const branchLabel = resolvedBranchLabel.value
    const title = eventTitle.value.trim() || 'Actividad del grupo'
    const place = location.value.trim()
    const dates = dateRange.value.trim()
    const meeting = meetingPoint.value.trim()
    const dueDate = paymentDueDate.value.trim() || dates
    const fee = amountInput.value.trim()
    const notes = customNotes.value.trim()

    if (selectedTemplate.value === 'campamento') {
        const lines = [
            `${groupHeader.value}`,
            `📢 *INFORMACIÓN DE ACTIVIDAD - ${branchLabel.toUpperCase()}*`,
            '',
            'Hola familias! Os compartimos la información para la próxima actividad:',
            '',
            `📌 *Actividad:* ${title}`,
        ]
        if (place) lines.push(`📍 *Lugar:* ${place}`)
        if (dates) lines.push(`📅 *Fechas:* ${dates}`)
        if (meeting) lines.push(`⏰ *Salida y Encuentro:* ${meeting}`)
        if (fee) lines.push(`💰 *Importe:* ${fee}`)
        lines.push(
            '',
            '🎒 *¿QUÉ LLEVAR EN LA MOCHILA?*',
            '- Pañoleta y uniforme de grupo',
            '- Cantimplora llena y gorra',
            '- Comida y merienda según horario de la actividad',
            '- Saco de dormir, esterilla y linterna (si hay pernocta)',
            '- Impermeable / ropa de abrigo',
            '- Neceser y plato/cubiertos de campamento',
        )
        if (notes) {
            lines.push('', `💡 *Notas adicionales:* ${notes}`)
        }
        lines.push('', 'Cualquier duda, podéis consultarnos por el grupo. ¡Buena Caza! ⚜️')
        return lines.join('\n')
    }

    if (selectedTemplate.value === 'cuota') {
        const lines = [
            `${groupHeader.value}`,
            `💶 *RECORDATORIO DE TESORERÍA - ${branchLabel.toUpperCase()}*`,
            '',
            'Hola familias! Recordamos que está pendiente el pago correspondiente a:',
            '',
            `📌 *Concepto:* ${title}`,
        ]
        if (fee) lines.push(`💰 *Importe:* ${fee}`)
        if (dueDate) lines.push(`📅 *Fecha Límite:* ${dueDate}`)
        if (notes) lines.push('', `💡 *Indicaciones:* ${notes}`)
        lines.push('', 'Por favor, confirmadnos cuando hayáis realizado el pago. ¡Muchas gracias por la colaboración! ⚜️')
        return lines.join('\n')
    }

    if (selectedTemplate.value === 'autorizacion') {
        const lines = [
            `${groupHeader.value}`,
            '📑 *RECORDATORIO DE DOCUMENTACIÓN*',
            '',
            `Estimadas familias de ${branchLabel}:`,
            '',
            'Recordamos la necesidad de entregar firmada la autorización y ficha de salud para la actividad:',
            `📌 *Actividad:* ${title}`,
        ]
        if (dates) lines.push(`📅 *Fechas:* ${dates}`)
        if (notes) lines.push('', `💡 *Notas:* ${notes}`)
        lines.push('', 'Podéis gestionar la autorización desde el enlace facilitado por los responsables o solicitarla en el local.', '', '¡Buena Caza! ⚜️')
        return lines.join('\n')
    }

    return `${groupHeader.value}\n📢 *AVISO DE RAMA (${branchLabel.toUpperCase()})*\n\n${notes || 'Mensaje para las familias...'}\n\n¡Buena Caza! ⚜️`
})

const pendingAuthCount = computed(() => props.enrollments.filter((e) => !e.has_authorization).length)

const filteredEnrollments = computed(() => {
    if (!onlyPendingAuth.value) return props.enrollments
    return props.enrollments.filter((e) => !e.has_authorization)
})

function normalizeWhatsAppPhone(phone) {
    if (!phone) return ''
    const cleanPhone = String(phone).replace(/\D/g, '')
    if (!cleanPhone) return ''
    return cleanPhone.length === 9 ? `34${cleanPhone}` : cleanPhone
}

function buildWhatsAppUrl(phone, text) {
    const fullPhone = normalizeWhatsAppPhone(phone)
    if (!fullPhone) return '#'
    return `https://wa.me/${fullPhone}?text=${encodeURIComponent(text)}`
}

function enrollmentPhone(enrollment) {
    return enrollment.family_phone || enrollment.phone || ''
}

function buildEnrollmentMessage(enrollment) {
    const familyGreeting = enrollment.family_name ? `Familia ${enrollment.family_name}` : 'familia'
    const memberName = enrollment.member_name || 'el/la scout'
    const title = eventTitle.value.trim() || 'la próxima actividad'
    const dates = dateRange.value.trim()
    const notes = customNotes.value.trim()

    if (selectedTemplate.value === 'autorizacion') {
        const lines = [
            `${groupHeader.value}`,
            '📑 *AUTORIZACIÓN DE ACTIVIDAD*',
            '',
            `Hola ${familyGreeting}!`,
            '',
            `Recordamos la necesidad de confirmar asistencia y entregar firmada la autorización de *${memberName}* para la actividad *${title}*` + (dates ? ` (${dates})` : '') + '.',
        ]
        if (notes) lines.push('', `💡 *Notas:* ${notes}`)
        if (enrollment.public_url) {
            lines.push('', `👉 Confirmar y subir autorización: ${enrollment.public_url}`)
        }
        lines.push('', '¡Muchas gracias! Buena Caza! ⚜️')
        return lines.join('\n')
    }

    let personalized = generatedMessage.value.replace('Hola familias!', `Hola ${familyGreeting}!`)
    if (enrollment.public_url) {
        personalized += `\n\n👉 Confirmación y autorización de *${memberName}*: ${enrollment.public_url}`
    }
    return personalized
}

function enrollmentWhatsAppUrl(enrollment) {
    const phone = enrollmentPhone(enrollment)
    if (!phone) return '#'
    return buildWhatsAppUrl(phone, buildEnrollmentMessage(enrollment))
}

function memberWhatsAppUrl(member) {
    const phone = member.family_phone || member.phone
    if (!phone) return '#'
    return buildWhatsAppUrl(phone, generatedMessage.value)
}

const copied = ref(false)
function copyToClipboard() {
    navigator.clipboard?.writeText(generatedMessage.value)
    copied.value = true
    setTimeout(() => { copied.value = false }, 2500)
}

function openWhatsAppWeb() {
    const encoded = encodeURIComponent(generatedMessage.value)
    window.open(`https://web.whatsapp.com/send?text=${encoded}`, '_blank', 'noopener,noreferrer')
}
</script>

<template>
    <Modal :show="show" max-width="3xl" @close="emit('close')">
        <div class="p-5 sm:p-6 space-y-6">
            <!-- Encabezado -->
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                        <MessageCircle class="h-5 w-5" />
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Avisos por WhatsApp</h3>
                        <p class="text-xs font-medium text-slate-500">
                            Crea circulares para {{ groupShortName }} y envía avisos directos a las familias
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition"
                    aria-label="Cerrar"
                    @click="emit('close')"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <!-- Columna Izquierda: Configuración -->
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Tipo de mensaje</label>
                        <div class="grid grid-cols-1 gap-1.5">
                            <button
                                v-for="t in templates"
                                :key="t.id"
                                type="button"
                                class="flex items-center justify-between rounded-xl border px-3 py-2.5 text-left text-xs font-bold transition"
                                :class="selectedTemplate === t.id ? 'border-emerald-500 bg-emerald-50/80 text-emerald-900 ring-1 ring-emerald-300' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                                @click="selectedTemplate = t.id"
                            >
                                <span>{{ t.label }}</span>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Rama destinataria</label>
                        <select v-model="targetBranch" class="w-full rounded-xl border-slate-200 text-sm font-semibold focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="grupo">Todo el grupo</option>
                            <option value="castor">Castores</option>
                            <option value="lobato">Lobatos</option>
                            <option value="ranger">Rangers</option>
                            <option value="pionero">Pioneros</option>
                            <option value="ruta">Rutas</option>
                            <option value="responsable">Responsables</option>
                        </select>
                    </div>

                    <div class="space-y-3">
                        <div v-if="selectedTemplate !== 'personalizado'">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Título de la actividad / concepto</label>
                            <input
                                v-model="eventTitle"
                                type="text"
                                class="w-full rounded-xl border-slate-200 text-xs font-semibold"
                                placeholder="Ej. Acampada de primavera"
                            />
                        </div>

                        <div v-if="selectedTemplate === 'campamento'">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Lugar</label>
                            <input
                                v-model="location"
                                type="text"
                                class="w-full rounded-xl border-slate-200 text-xs font-semibold"
                                placeholder="Ej. Albergue o zona de acampada"
                            />
                        </div>

                        <div v-if="selectedTemplate === 'campamento'">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Punto de encuentro y salida</label>
                            <input
                                v-model="meetingPoint"
                                type="text"
                                class="w-full rounded-xl border-slate-200 text-xs font-semibold"
                                placeholder="Ej. Local del grupo a las 09:00h"
                            />
                        </div>

                        <div v-if="selectedTemplate === 'cuota'">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Fecha límite de pago</label>
                            <input
                                v-model="paymentDueDate"
                                type="text"
                                class="w-full rounded-xl border-slate-200 text-xs font-semibold"
                                placeholder="Ej. 30 de junio de 2026"
                            />
                        </div>

                        <div v-else-if="selectedTemplate !== 'personalizado'">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Fechas</label>
                            <input
                                v-model="dateRange"
                                type="text"
                                class="w-full rounded-xl border-slate-200 text-xs font-semibold"
                                placeholder="Ej. Del 14 al 16 de marzo"
                            />
                        </div>

                        <div v-if="selectedTemplate === 'cuota' || selectedTemplate === 'campamento'">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Importe</label>
                            <input
                                v-model="amountInput"
                                type="text"
                                class="w-full rounded-xl border-slate-200 text-xs font-semibold"
                                placeholder="Ej. 35,00 €"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Notas adicionales</label>
                            <textarea
                                v-model="customNotes"
                                rows="2"
                                class="w-full rounded-xl border-slate-200 text-xs"
                                placeholder="Cualquier aclaración especial..."
                            />
                        </div>
                    </div>
                </div>

                <!-- Columna Derecha: Vista Previa y Acciones -->
                <div class="flex flex-col justify-between space-y-4 rounded-2xl border border-slate-200 bg-slate-50/80 p-4">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-200/80 pb-2 mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Vista previa WhatsApp</span>
                            <span class="text-[11px] font-semibold text-emerald-700">Formato listo</span>
                        </div>
                        <div class="whitespace-pre-wrap rounded-xl border border-slate-200 bg-white p-3.5 font-sans text-xs text-slate-800 shadow-xs leading-relaxed max-h-72 overflow-y-auto">
                            {{ generatedMessage }}
                        </div>
                    </div>

                    <div class="space-y-2 pt-2 border-t border-slate-200">
                        <button
                            type="button"
                            class="w-full flex items-center justify-center gap-2 rounded-xl bg-emerald-600 py-2.5 text-xs font-bold text-white hover:bg-emerald-700 transition shadow-xs"
                            @click="copyToClipboard"
                        >
                            <Check v-if="copied" class="h-4 w-4" />
                            <Copy v-else class="h-4 w-4" />
                            <span>{{ copied ? 'Copiado al portapapeles' : 'Copiar mensaje para WhatsApp' }}</span>
                        </button>
                        <button
                            type="button"
                            class="w-full flex items-center justify-center gap-2 rounded-xl border border-emerald-300 bg-emerald-50 py-2.5 text-xs font-bold text-emerald-900 hover:bg-emerald-100 transition"
                            @click="openWhatsAppWeb"
                        >
                            <ExternalLink class="h-4 w-4" />
                            <span>Abrir WhatsApp Web</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Envíos individuales a familias (inscripciones de un evento) -->
            <div v-if="enrollments.length" class="border-t border-slate-100 pt-4 space-y-3">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                            Envío individual a familias ({{ filteredEnrollments.length }} de {{ enrollments.length }})
                        </h4>
                        <p class="text-[11px] text-slate-500">
                            Mensaje personalizado por familia usando su teléfono de contacto.
                        </p>
                    </div>

                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-amber-200 bg-amber-50/70 px-3 py-1.5 text-xs font-semibold text-amber-900 select-none">
                        <input
                            v-model="onlyPendingAuth"
                            type="checkbox"
                            class="rounded border-amber-300 text-emerald-600 focus:ring-emerald-500"
                        />
                        <Filter class="h-3.5 w-3.5 text-amber-700" />
                        <span>Solo sin autorización entregada ({{ pendingAuthCount }})</span>
                    </label>
                </div>

                <div v-if="filteredEnrollments.length" class="max-h-56 overflow-y-auto divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white">
                    <div
                        v-for="en in filteredEnrollments"
                        :key="en.id"
                        class="flex flex-col gap-2 py-2.5 px-3 text-xs sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-bold text-slate-800 truncate">{{ en.member_name }}</span>
                                <span v-if="en.role_label" class="text-[11px] text-slate-400">· {{ en.role_label }}</span>
                                <BadgeEstado
                                    :label="en.has_authorization ? 'Autorización ✓' : 'Sin autorización'"
                                    :color="en.has_authorization ? 'green' : 'yellow'"
                                />
                            </div>
                            <p class="mt-0.5 text-[11px] text-slate-500">
                                <template v-if="enrollmentPhone(en)">
                                    {{ en.family_name ? `${en.family_name} · ` : '' }}{{ enrollmentPhone(en) }}
                                </template>
                                <span v-else class="italic text-slate-400">Sin teléfono de contacto</span>
                            </p>
                        </div>

                        <a
                            v-if="enrollmentPhone(en)"
                            :href="enrollmentWhatsAppUrl(en)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg bg-emerald-100 px-3 py-1.5 text-xs font-bold text-emerald-800 hover:bg-emerald-200 transition"
                        >
                            <MessageCircle class="h-3.5 w-3.5" />
                            <span>WhatsApp</span>
                        </a>
                        <span v-else class="text-slate-400 italic shrink-0">Sin teléfono</span>
                    </div>
                </div>

                <p v-else class="rounded-xl border border-dashed border-emerald-200 bg-emerald-50/50 p-4 text-center text-xs font-medium text-emerald-800">
                    Todas las personas inscritas ya tienen la autorización entregada.
                </p>
            </div>

            <!-- Envíos individuales si se pasan miembros sueltos (ej. ficha de miembro) -->
            <div v-else-if="members.length" class="border-t border-slate-100 pt-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-3">Enviar a tutores / padres individualmente</h4>
                <div class="max-h-40 overflow-y-auto divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white p-2">
                    <div v-for="m in members" :key="m.id" class="flex items-center justify-between py-2 px-3 text-xs">
                        <div>
                            <span class="font-bold text-slate-800">{{ m.full_name }}</span>
                            <span v-if="m.family_phone || m.phone" class="text-slate-500 ml-2">({{ m.family_phone || m.phone }})</span>
                        </div>
                        <a
                            v-if="m.family_phone || m.phone"
                            :href="memberWhatsAppUrl(m)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 rounded-lg bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800 hover:bg-emerald-200 transition"
                        >
                            <MessageCircle class="h-3.5 w-3.5" />
                            <span>WhatsApp</span>
                        </a>
                        <span v-else class="text-slate-400 italic">Sin teléfono</span>
                    </div>
                </div>
            </div>
        </div>
    </Modal>
</template>
