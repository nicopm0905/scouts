import { onBeforeUnmount, onMounted, ref } from 'vue'

/**
 * Revelado al entrar en pantalla, una sola vez.
 *
 * Devuelve la ref del elemento a observar y un booleano `visible` que las
 * animaciones de la portada editorial usan para pasar del estado inicial al
 * final. Si el sistema pide menos movimiento (o no hay IntersectionObserver),
 * el contenido aparece ya visible y sin transición.
 *
 *   const { el, visible, sinMovimiento } = useReveal()
 */
export default function useReveal({ margin = '-80px' } = {}) {
    const el = ref(null)
    const visible = ref(false)
    const sinMovimiento = ref(false)

    let observador = null

    onMounted(() => {
        sinMovimiento.value = Boolean(
            window.matchMedia?.('(prefers-reduced-motion: reduce)').matches,
        )

        if (sinMovimiento.value || !('IntersectionObserver' in window) || !el.value) {
            visible.value = true

            return
        }

        observador = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return
                    visible.value = true
                    observador.unobserve(entry.target)
                })
            },
            { rootMargin: margin, threshold: 0 },
        )

        observador.observe(el.value)
    })

    onBeforeUnmount(() => observador?.disconnect())

    return { el, visible, sinMovimiento }
}

/** Curva compartida por toda la portada editorial (entrada suave, frenada firme). */
export const CURVA = 'cubic-bezier(0.22, 1, 0.36, 1)'
