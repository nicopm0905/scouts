<script setup>
import { computed } from 'vue'
import useReveal, { CURVA } from '@/composables/useReveal'

/*
| Párrafo editorial: entra subiendo (700 ms), con retardo por defecto de 150 ms
| para que llegue justo después del titular que lo acompaña.
*/
const props = defineProps({
    as: { type: String, default: 'p' },
    delay: { type: Number, default: 150 },
})

const { el, visible, sinMovimiento } = useReveal()

const estilo = computed(() => {
    if (sinMovimiento.value) return {}

    return {
        opacity: visible.value ? 1 : 0,
        transform: visible.value ? 'none' : 'translate3d(0, 20px, 0)',
        transition: `opacity 700ms ${CURVA} ${props.delay}ms, transform 700ms ${CURVA} ${props.delay}ms`,
        willChange: visible.value ? 'auto' : 'opacity, transform',
    }
})
</script>

<template>
    <component :is="as" ref="el" :style="estilo">
        <slot />
    </component>
</template>
