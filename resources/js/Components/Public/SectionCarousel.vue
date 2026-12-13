<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { ArrowLeft, ArrowRight } from 'lucide-vue-next'
import MaskedImage from '@/Components/Public/MaskedImage.vue'
import { CURVA } from '@/composables/useReveal'

/*
| Carrusel editorial de las secciones del grupo.
|
| A la izquierda, una columna fija con el texto de entrada; a la derecha, las
| fichas de cada sección. Al pasar el ratón por encima aparece un disco
| desenfocado con las dos flechas, centrado sobre las fotos.
*/
const props = defineProps({
    sections: { type: Array, default: () => [] },
})

// Separación entre la columna de entrada y las fichas, y entre fichas.
const HUECO = 11.26
// Ancho de la columna de entrada en escritorio.
const ANCHO_ENTRADA = 324

const indice = ref(0)
const encima = ref(false)
// Fichas visibles a la vez: 3 completas y un adelanto de la cuarta.
const visibles = ref(3.25)

const total = computed(() => props.sections.length)
const indiceMaximo = computed(() => Math.max(0, Math.ceil(total.value - visibles.value)))

const ajustarVisibles = () => {
    const ancho = window.innerWidth
    visibles.value = ancho < 640 ? 1.15 : ancho < 1024 ? 2.15 : 3.25
    indice.value = Math.min(indice.value, indiceMaximo.value)
}

onMounted(() => {
    ajustarVisibles()
    window.addEventListener('resize', ajustarVisibles, { passive: true })
})

onBeforeUnmount(() => window.removeEventListener('resize', ajustarVisibles))

const estiloPista = computed(() => ({
    gap: `${HUECO}px`,
    width: `calc(${total.value} * ((100% - ${(visibles.value - 1) * HUECO}px) / ${visibles.value}) + ${(total.value - 1) * HUECO}px)`,
    transform: `translateX(calc(${-indice.value} * (100% + ${HUECO}px) / ${total.value}))`,
    transition: `transform 700ms ${CURVA}`,
}))

const estiloFicha = computed(() => ({
    width: `calc((100% - ${(total.value - 1) * HUECO}px) / ${total.value})`,
}))

const anterior = () => (indice.value = Math.max(0, indice.value - 1))
const siguiente = () => (indice.value = Math.min(indiceMaximo.value, indice.value + 1))
</script>

<template>
    <div
        class="relative"
        @mouseenter="encima = true"
        @mouseleave="encima = false"
    >
        <div class="flex flex-col lg:flex-row" :style="{ gap: `${HUECO}px` }">
            <!-- Columna de entrada (texto) -->
            <div class="shrink-0 lg:w-[324px]" :style="{ maxWidth: `${ANCHO_ENTRADA}px` }">
                <slot name="intro" />
            </div>

            <!-- Ventana del carrusel -->
            <div class="relative min-w-0 flex-1 overflow-hidden">
                <div class="flex" :style="estiloPista">
                    <article
                        v-for="(section, index) in sections"
                        :key="section.key"
                        class="shrink-0"
                        :style="estiloFicha"
                    >
                        <div class="aspect-[3/4] overflow-hidden bg-[var(--pelma-muted)]">
                            <MaskedImage
                                :src="section.photo"
                                :alt="`Sección de ${section.name}`"
                                :delay="index * 80"
                                :fallback-color="section.color"
                            />
                        </div>
                        <div class="pt-6">
                            <p class="text-xs uppercase tracking-[0.2em] text-[var(--pelma-muted-fg)]">
                                {{ section.ages }}
                            </p>
                            <p class="mt-2 text-xl font-medium">{{ section.name }}</p>
                            <p class="mt-1 text-sm text-[var(--pelma-muted-fg)]">
                                {{ section.unit }} · «{{ section.motto }}»
                            </p>
                        </div>
                    </article>
                </div>
            </div>
        </div>

        <!-- Disco de control, solo mientras el ratón está sobre el carrusel -->
        <Transition
            enter-active-class="transition duration-[250ms] ease-out"
            leave-active-class="transition duration-[250ms] ease-in"
            enter-from-class="opacity-0 scale-[0.85]"
            leave-to-class="opacity-0 scale-[0.85]"
        >
            <div
                v-if="encima"
                class="pointer-events-none absolute left-1/2 top-[35%] z-10 hidden -translate-x-1/2 -translate-y-1/2 lg:block"
            >
                <div
                    class="pointer-events-auto flex items-center justify-center gap-4 rounded-full"
                    style="width: 126px; height: 126px; background: rgba(72, 72, 72, 0.16); backdrop-filter: blur(84px); -webkit-backdrop-filter: blur(84px)"
                >
                    <button
                        type="button"
                        class="flex cursor-pointer items-center justify-center text-white transition disabled:cursor-default disabled:opacity-30"
                        :disabled="indice === 0"
                        aria-label="Sección anterior"
                        @click="anterior"
                    >
                        <ArrowLeft class="h-7 w-7" />
                    </button>
                    <button
                        type="button"
                        class="flex cursor-pointer items-center justify-center text-white transition disabled:cursor-default disabled:opacity-30"
                        :disabled="indice >= indiceMaximo"
                        aria-label="Sección siguiente"
                        @click="siguiente"
                    >
                        <ArrowRight class="h-7 w-7" />
                    </button>
                </div>
            </div>
        </Transition>

        <!-- En táctil no hay hover: las flechas van debajo -->
        <div class="mt-8 flex items-center gap-3 lg:hidden">
            <button
                type="button"
                class="flex h-11 w-11 items-center justify-center rounded-full border border-[var(--pelma-border)] transition disabled:opacity-30"
                :disabled="indice === 0"
                aria-label="Sección anterior"
                @click="anterior"
            >
                <ArrowLeft class="h-5 w-5" />
            </button>
            <button
                type="button"
                class="flex h-11 w-11 items-center justify-center rounded-full border border-[var(--pelma-border)] transition disabled:opacity-30"
                :disabled="indice >= indiceMaximo"
                aria-label="Sección siguiente"
                @click="siguiente"
            >
                <ArrowRight class="h-5 w-5" />
            </button>
        </div>
    </div>
</template>
