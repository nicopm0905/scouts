<script setup>
import { computed } from 'vue'
import useReveal, { CURVA } from '@/composables/useReveal'

/*
| Titular editorial: entra subiendo y desenfocado (900 ms).
| Se usa en todos los encabezados de la portada editorial.
*/
const props = defineProps({
    as: { type: String, default: 'h2' },
    delay: { type: Number, default: 0 },
})

const { el, visible, sinMovimiento } = useReveal()

const estilo = computed(() => {
    if (sinMovimiento.value) return {}

    return {
        opacity: visible.value ? 1 : 0,
        transform: visible.value ? 'none' : 'translate3d(0, 30px, 0)',
        filter: visible.value ? 'blur(0px)' : 'blur(12px)',
        transition: `opacity 900ms ${CURVA} ${props.delay}ms, transform 900ms ${CURVA} ${props.delay}ms, filter 900ms ${CURVA} ${props.delay}ms`,
        willChange: visible.value ? 'auto' : 'opacity, transform, filter',
    }
})
</script>

<template>
    <component :is="as" ref="el" :style="estilo">
        <slot />
    </component>
</template>
