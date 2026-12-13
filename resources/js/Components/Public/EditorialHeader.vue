<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Menu, X } from 'lucide-vue-next'

/*
| Cabecera de la portada editorial: logotipo a la izquierda y una píldora
| oscura translúcida con la navegación a la derecha.
|
| Sobre el hero el logotipo va en blanco; en cuanto se pasa la primera
| pantalla vuelve a su color original, igual que el resto de la barra.
*/
defineProps({
    groupName: { type: String, default: 'Grupo Scout' },
})

const enlaces = [
    { label: 'Inicio', href: '#inicio' },
    { label: 'Secciones', href: '#secciones' },
    { label: 'Qué hacemos', href: '#que-hacemos' },
    { label: 'Contacto', href: '#contacto' },
]

const enlacesMenu = [
    { label: 'Quiénes somos', href: '#quienes-somos' },
    { label: 'Secciones', href: '#secciones' },
    { label: 'Qué hacemos', href: '#que-hacemos' },
    { label: 'Únete', href: '#unete' },
    { label: 'Contacto', href: '#contacto' },
]

const sobreHero = ref(true)
const menuAbierto = ref(false)

const onScroll = () => {
    sobreHero.value = window.scrollY <= window.innerHeight - 80
}

onMounted(() => {
    onScroll()
    window.addEventListener('scroll', onScroll, { passive: true })
})

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll)
    document.body.style.overflow = ''
})

const alternarMenu = () => {
    menuAbierto.value = !menuAbierto.value
    document.body.style.overflow = menuAbierto.value ? 'hidden' : ''
}

const cerrarMenu = () => {
    menuAbierto.value = false
    document.body.style.overflow = ''
}

const claseLogo = computed(() => (sobreHero.value ? 'brightness-0 invert' : ''))
</script>

<template>
    <header class="fixed inset-x-0 top-6 z-50 flex items-center justify-between px-4 sm:px-8">
        <Link href="/" :aria-label="`${groupName} — Inicio`" @click="cerrarMenu">
            <img
                src="/images/logosj.png"
                :alt="`Logotipo de ${groupName}`"
                class="h-8 w-auto transition-all duration-500 sm:h-10"
                :class="claseLogo"
            />
        </Link>

        <nav
            class="flex items-center gap-1 rounded-full py-2 pl-2 pr-2 text-white backdrop-blur-md"
            style="background: var(--pelma-header)"
            aria-label="Navegación de la portada"
        >
            <a
                v-for="(enlace, index) in enlaces"
                :key="enlace.href"
                :href="enlace.href"
                class="hidden rounded-full px-5 py-2 text-sm transition lg:block"
                :class="index === 0 ? 'bg-white/10 font-medium' : 'opacity-80 hover:opacity-100'"
            >
                {{ enlace.label }}
            </a>

            <button
                type="button"
                class="ml-2 flex items-center gap-2 rounded-full px-4 py-2 text-sm transition hover:bg-white/10"
                :aria-expanded="menuAbierto"
                @click="alternarMenu"
            >
                <component :is="menuAbierto ? X : Menu" class="h-4 w-4" />
                {{ menuAbierto ? 'Cerrar' : 'Menú' }}
            </button>
        </nav>
    </header>

    <!-- Menú completo a pantalla entera -->
    <Transition
        enter-active-class="transition duration-300 ease-out"
        leave-active-class="transition duration-200 ease-in"
        enter-from-class="opacity-0"
        leave-to-class="opacity-0"
    >
        <div
            v-if="menuAbierto"
            class="fixed inset-0 z-40 flex flex-col justify-center gap-2 px-6 text-white sm:px-16"
            style="background: oklch(0.25 0.01 100 / 0.96); backdrop-filter: blur(24px)"
        >
            <a
                v-for="enlace in enlacesMenu"
                :key="enlace.href"
                :href="enlace.href"
                class="py-2 text-4xl font-medium tracking-tight transition hover:opacity-70 sm:text-6xl"
                @click="cerrarMenu"
            >
                {{ enlace.label }}
            </a>

            <div class="mt-10 flex flex-wrap gap-3">
                <Link
                    href="/galeria"
                    class="rounded-full border border-white/40 px-6 py-3 text-sm font-medium transition hover:bg-white/10"
                    @click="cerrarMenu"
                >
                    Galería
                </Link>
                <Link
                    href="/historia"
                    class="rounded-full border border-white/40 px-6 py-3 text-sm font-medium transition hover:bg-white/10"
                    @click="cerrarMenu"
                >
                    Historia
                </Link>
                <Link
                    href="/login"
                    class="rounded-full border border-white/40 px-6 py-3 text-sm font-medium transition hover:bg-white/10"
                    @click="cerrarMenu"
                >
                    Acceder
                </Link>
            </div>
        </div>
    </Transition>
</template>
