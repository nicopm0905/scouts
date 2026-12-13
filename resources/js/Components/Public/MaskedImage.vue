<script setup>
import { computed } from 'vue'
import useReveal, { CURVA } from '@/composables/useReveal'
import ScoutPattern from '@/Components/Public/ScoutPattern.vue'

/*
| Foto que se descubre de abajo hacia arriba (1100 ms), como una cortina que
| sube. Si no hay foto disponible, dibuja el patrón scout de respaldo.
*/
const props = defineProps({
    src: { type: String, default: null },
    alt: { type: String, default: '' },
    delay: { type: Number, default: 0 },
    fallbackColor: { type: String, default: '#1c422b' },
})

const { el, visible, sinMovimiento } = useReveal()

const estilo = computed(() => {
    if (sinMovimiento.value) return {}

    return {
        clipPath: visible.value ? 'inset(0% 0 0 0)' : 'inset(100% 0 0 0)',
        transition: `clip-path 1100ms ${CURVA} ${props.delay}ms`,
        willChange: visible.value ? 'auto' : 'clip-path',
    }
})
</script>

<template>
    <div ref="el" class="h-full w-full" :style="estilo">
        <img
            v-if="src"
            :src="src"
            :alt="alt"
            class="h-full w-full object-cover"
            loading="lazy"
        />
        <div v-else class="h-full w-full" :style="{ backgroundColor: fallbackColor }">
            <ScoutPattern class="h-full w-full text-white/20" />
        </div>
    </div>
</template>
