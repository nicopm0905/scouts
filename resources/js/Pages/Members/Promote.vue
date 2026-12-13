<script setup>
import { computed, ref, watch } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import PageHeader from '@/Components/Shared/PageHeader.vue'
import SectionCard from '@/Components/Shared/SectionCard.vue'
import AppButton from '@/Components/Shared/AppButton.vue'
import BadgeRama from '@/Components/Shared/BadgeRama.vue'
import EmptyState from '@/Components/Shared/EmptyState.vue'
import DashIcon from '@/Components/Shared/DashIcon.vue'
import { useToast } from '@/composables/useToast'

const props = defineProps({
    courseYear: { type: Number, required: true },
    courseLabel: { type: String, required: true },
    availableYears: { type: Array, default: () => [] },
    proposals: { type: Array, default: () => [] },
    branches: { type: Array, default: () => [] },
})

const toast = useToast()

const selectedYear = ref(props.courseYear)

function buildRows(proposals) {
    return proposals.map((item) => ({
        ...item,
        selected: true,
        targetBranch: item.to_branch,
    }))
}

const rows = ref(buildRows(props.proposals))

watch(
    () => props.proposals,
    (next) => {
        rows.value = buildRows(next)
    },
)

watch(
    () => props.courseYear,
    (next) => {
        selectedYear.value = next
    },
)

const selectedRows = computed(() =>
    rows.value.filter((row) => row.selected && row.targetBranch !== row.from_branch),
)

const selectedCount = computed(() => selectedRows.value.length)

const allSelected = computed({
    get: () => rows.value.length > 0 && rows.value.every((row) => row.selected),
    set: (checked) => {
        rows.value.forEach((row) => {
            row.selected = checked
        })
    },
})

const summaryLabel = computed(() =>
    selectedCount.value === 1
        ? '1 cambio seleccionado'
        : `${selectedCount.value} cambios seleccionados`,
)

const form = useForm({
    promotions: [],
})

const validationErrors = computed(() => Object.values(form.errors))

function changeCourseYear() {
    router.get(
        route('members.promotion.index'),
        { year: selectedYear.value },
        { preserveScroll: true },
    )
}

function submit() {
    if (selectedRows.value.length === 0) {
        toast.error('Selecciona al menos un cambio de rama para aplicar.')
        return
    }

    form.promotions = selectedRows.value.map((row) => ({
        member_id: row.member_id,
        to_branch: row.targetBranch,
    }))

    form.post(route('members.promotion.store'), {
        onSuccess: () => toast.success('Paso de rama aplicado correctamente.'),
        onError: () => toast.error('No se pudo aplicar el paso de rama. Revisa los datos.'),
    })
}
</script>

<template>
    <Head title="Paso de rama" />

    <AppLayout>
        <PageHeader
            title="Paso de rama"
            :subtitle="`Propuesta automática por edad para el inicio del curso ${courseLabel}.`"
            icon="arrow"
        >
            <template #actions>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600">
                    <span>Curso</span>
                    <select
                        v-model.number="selectedYear"
                        aria-label="Seleccionar curso escolar"
                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                        @change="changeCourseYear"
                    >
                        <option v-for="option in availableYears" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                </label>

                <AppButton :href="route('members.index')" size="sm" variant="secondary">
                    Volver a miembros
                </AppButton>
            </template>

            <template #meta>
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <span
                        v-for="branch in branches"
                        :key="branch.value"
                        class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-xs font-medium text-slate-600"
                    >
                        <span class="font-semibold text-slate-800">{{ branch.label }}</span>
                        <span v-if="branch.ages" class="text-slate-500">{{ branch.ages }}</span>
                    </span>
                </div>
            </template>
        </PageHeader>

        <SectionCard
            v-if="rows.length === 0"
            title="Sin cambios pendientes"
            :subtitle="`Todos los educandos activos están en su sección para el curso ${courseLabel}.`"
            icon="check"
            tone="positive"
        >
            <EmptyState
                icon="check"
                title="No hay pasos de rama pendientes"
                :description="`Ningún educando activo con fecha de nacimiento cambia de sección en el curso ${courseLabel}.`"
            >
                <AppButton :href="route('members.index')" variant="secondary" size="sm">
                    Volver al listado de miembros
                </AppButton>
            </EmptyState>
        </SectionCard>

        <SectionCard
            v-else
            :title="`Propuestas para el curso ${courseLabel}`"
            subtitle="Puedes desmarcar excepciones o elegir manualmente otra rama educativa antes de aplicar."
            icon="users"
            tone="brand"
            flush
        >
            <template #actions>
                <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-700">
                    {{ summaryLabel }}
                </span>
                <AppButton
                    variant="primary"
                    size="sm"
                    icon="check"
                    :disabled="selectedCount === 0 || form.processing"
                    :loading="form.processing"
                    @click="submit"
                >
                    Aplicar paso de rama
                </AppButton>
            </template>

            <!-- Errores de validación del servidor -->
            <div
                v-if="validationErrors.length > 0"
                class="border-b border-rose-200 bg-rose-50 px-5 py-3 text-sm text-rose-700"
            >
                <p v-for="(error, index) in validationErrors" :key="index">{{ error }}</p>
            </div>

            <!-- Cabecera de selección masiva -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-3">
                <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-slate-700">
                    <input
                        v-model="allSelected"
                        type="checkbox"
                        class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                    />
                    <span>Seleccionar todos ({{ rows.length }})</span>
                </label>
                <p class="text-xs font-medium text-slate-500">
                    Los responsables y miembros inactivos nunca se modifican desde este asistente.
                </p>
            </div>

            <!-- Listado móvil primero -->
            <ul class="divide-y divide-slate-100">
                <li
                    v-for="row in rows"
                    :key="row.member_id"
                    class="flex flex-col gap-3 px-5 py-4 transition-colors sm:flex-row sm:items-center sm:justify-between"
                    :class="row.selected ? 'bg-white' : 'bg-slate-50/60 opacity-70'"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <input
                            v-model="row.selected"
                            type="checkbox"
                            :aria-label="`Seleccionar a ${row.full_name}`"
                            class="mt-1 h-4 w-4 shrink-0 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                        />
                        <div class="min-w-0">
                            <Link
                                :href="route('members.show', row.member_id)"
                                class="block truncate text-sm font-bold text-slate-900 hover:text-brand-700"
                            >
                                {{ row.full_name }}
                            </Link>
                            <p class="mt-0.5 text-xs font-medium text-slate-500">
                                {{ row.age }} años · Nac. {{ row.birth_date }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 pl-7 sm:pl-0">
                        <BadgeRama :rama="row.from_branch" size="sm" />
                        <DashIcon name="arrow" class="h-4 w-4 shrink-0 text-slate-400" />
                        <BadgeRama :rama="row.targetBranch" size="sm" />

                        <select
                            v-model="row.targetBranch"
                            :aria-label="`Rama destino para ${row.full_name}`"
                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                        >
                            <option
                                v-for="branch in branches"
                                :key="branch.value"
                                :value="branch.value"
                                :disabled="branch.value === row.from_branch"
                            >
                                {{ branch.label }}
                            </option>
                        </select>
                    </div>
                </li>
            </ul>

            <!-- Pie fijo de confirmación rápida -->
            <footer class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm font-semibold text-slate-700">
                    {{ summaryLabel }}
                </p>
                <AppButton
                    variant="primary"
                    icon="check"
                    :disabled="selectedCount === 0 || form.processing"
                    :loading="form.processing"
                    @click="submit"
                >
                    Aplicar paso de rama
                </AppButton>
            </footer>
        </SectionCard>
    </AppLayout>
</template>
