<script setup>
import { watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import Modal from '@/Components/Shared/Modal.vue'
import FormField from '@/Components/Shared/FormField.vue'
import { useToast } from '@/composables/useToast'

const props = defineProps({
    show: { type: Boolean, default: false },
    event: { type: Object, required: true },
})

const emit = defineEmits(['close'])
const toast = useToast()

function toDateTimeLocalPlusOneYear(iso) {
    if (!iso) return ''
    const date = new Date(iso)
    if (Number.isNaN(date.getTime())) return ''
    date.setFullYear(date.getFullYear() + 1)
    const pad = (n) => String(n).padStart(2, '0')

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`
}

const form = useForm({
    title: '',
    start_at: '',
    end_at: '',
})

function resetForm() {
    form.title = `${props.event.title} (copia)`
    form.start_at = toDateTimeLocalPlusOneYear(props.event.start_at)
    form.end_at = toDateTimeLocalPlusOneYear(props.event.end_at)
    form.clearErrors()
}

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            resetForm()
        }
    }
)

function close() {
    if (form.processing) return
    emit('close')
}

function submit() {
    form.post(route('events.duplicate', props.event.id), {
        onSuccess: () => {
            emit('close')
            toast.success('Evento duplicado correctamente.')
        },
    })
}
</script>

<template>
    <Modal :show="show" title="Duplicar evento" max-width="lg" @close="close">
        <form id="duplicate-event-form" class="space-y-4" @submit.prevent="submit">
            <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs leading-relaxed text-slate-600">
                Se copiarán los datos del evento, sus actividades vinculadas, la checklist (sin completar ni asignar)
                y el presupuesto en borrador sin facturas. No se copiarán inscripciones, autorizaciones ni cobros.
            </p>

            <FormField
                v-model="form.title"
                label="Título del nuevo evento"
                placeholder="Ej. Campamento de verano 2026"
                required
                :error="form.errors.title"
            />

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <FormField
                    v-model="form.start_at"
                    label="Inicio"
                    type="datetime-local"
                    required
                    :error="form.errors.start_at"
                />
                <FormField
                    v-model="form.end_at"
                    label="Fin"
                    type="datetime-local"
                    :error="form.errors.end_at"
                />
            </div>
        </form>

        <template #footer>
            <button type="button" class="btn-ghost" :disabled="form.processing" @click="close">
                Cancelar
            </button>
            <button
                type="submit"
                form="duplicate-event-form"
                class="btn-primary"
                :disabled="form.processing"
            >
                {{ form.processing ? 'Duplicando…' : 'Duplicar evento' }}
            </button>
        </template>
    </Modal>
</template>
