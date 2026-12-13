<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import { ArrowUpRight } from 'lucide-vue-next'
import EditorialHeader from '@/Components/Public/EditorialHeader.vue'
import AnimatedHeading from '@/Components/Public/AnimatedHeading.vue'
import AnimatedText from '@/Components/Public/AnimatedText.vue'
import MaskedImage from '@/Components/Public/MaskedImage.vue'
import ScoutPattern from '@/Components/Public/ScoutPattern.vue'
import CountUp from '@/Components/Public/CountUp.vue'
import FaqItem from '@/Components/Public/FaqItem.vue'

/*
| Portada híbrida (borrador).
|
| Toma del tratamiento editorial lo que aporta sin estorbar: hero a sangre con
| el texto abajo, líneas finas en vez de tarjetas con sombra y fotos que se
| descubren de abajo arriba. Conserva de la portada actual lo que hace falta
| para que una familia decida: las cinco secciones visibles a la vez, cada una
| con su color de rama, y el botón de apuntarse en rojo de marca.
|
| Vive en '/portada-hibrida'; la portada oficial ('/') y el borrador editorial
| ('/portada-nueva') siguen intactos para poder comparar las tres.
*/
const props = defineProps({
    group: { type: Object, required: true },
    gallery: { type: Array, default: () => [] },
    milestones: { type: Array, default: () => [] },
})

const contact = computed(() => props.group.contact ?? {})
const photos = computed(() => props.group.photos ?? {})
const sections = computed(() => props.group.sections ?? [])
const pillars = computed(() => props.group.pillars ?? [])

const whatsappUrl = computed(() =>
    contact.value.whatsapp ? `https://wa.me/${contact.value.whatsapp}` : null,
)

const mailtoUrl = computed(() => {
    if (! contact.value.email) return null
    const subject = encodeURIComponent('Información para apuntarse al grupo')

    return `mailto:${contact.value.email}?subject=${subject}`
})

const cityLine = computed(() => {
    const c = contact.value
    const ciudad = [c.postal_code, c.locality].filter(Boolean).join(' ')

    return c.province ? `${ciudad} (${c.province})` : ciudad
})

const metaDescription = computed(() => `${props.group.name} — ${props.group.tagline}`)

// Cada pilar se ilustra con una de las fotos disponibles; si falta alguna,
// MaskedImage dibuja el patrón scout de respaldo.
const pillarPhotos = computed(() => {
    const disponibles = [
        photos.value.about,
        sections.value[1]?.photo,
        photos.value.camp,
        sections.value[2]?.photo,
    ]

    return pillars.value.map((pillar, index) => ({ ...pillar, photo: disponibles[index] ?? null }))
})

// Líneas verticales de la rejilla de pilares, repartidas entre columnas.
const gridLines = computed(() => {
    const columnas = pillarPhotos.value.length || 1
    const linea = 'linear-gradient(to right, rgba(255,255,255,0.45) 1px, transparent 1px)'
    const posiciones = []

    for (let i = 1; i < columnas; i += 1) {
        posiciones.push(`${((i / columnas) * 100).toFixed(4)}% 0`)
    }

    if (! posiciones.length) return {}

    return {
        backgroundImage: posiciones.map(() => linea).join(', '),
        backgroundSize: posiciones.map(() => '1px 100%').join(', '),
        backgroundPosition: posiciones.join(', '),
        backgroundRepeat: 'no-repeat',
    }
})

const lineaHorizontal =
    'linear-gradient(to right, transparent 0%, rgba(255,255,255,0.45) 15%, rgba(255,255,255,0.45) 85%, transparent 100%)'
</script>

<template>
    <Head>
        <title>{{ group.claim }}</title>
        <meta name="description" :content="metaDescription" />
        <meta name="robots" content="noindex" />
    </Head>

    <div class="pelma min-h-screen font-sans antialiased [overflow-x:clip]">
        <EditorialHeader :group-name="group.name" />

        <main>
            <!-- ═══ Hero ═══ -->
            <section id="inicio" class="relative h-screen min-h-[680px] w-full overflow-hidden bg-ink-950">
                <img
                    v-if="photos.hero"
                    :src="photos.hero"
                    :alt="`Chavales del ${group.name} en una actividad`"
                    class="absolute inset-0 h-full w-full object-cover"
                    fetchpriority="high"
                />
                <ScoutPattern v-else class="absolute inset-0 h-full w-full text-white/10" />

                <div class="absolute inset-0 bg-black/25"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
                <div class="absolute inset-x-0 top-0 h-32 bg-gradient-to-b from-black/45 to-transparent"></div>

                <div class="absolute inset-0 flex flex-col justify-end px-6 pb-12 sm:px-8 lg:px-12 lg:pb-16">
                    <div class="flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-end">
                        <div class="max-w-3xl">
                            <AnimatedHeading as="h1" class="font-display font-medium leading-[1.05] text-white">
                                <span class="block" style="font-size: clamp(2.5rem, 5.6vw, 72.73px); line-height: 1.05">
                                    {{ group.claim }}
                                </span>
                            </AnimatedHeading>

                            <AnimatedText class="mt-8 leading-relaxed text-white/85">
                                <span
                                    class="block max-w-[608px]"
                                    style="font-size: clamp(1rem, 1.4vw, 20.99px); line-height: 1.35"
                                >
                                    {{ group.tagline }}
                                </span>
                            </AnimatedText>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-6 pb-1">
                            <!-- Botón principal en rojo de marca: es la acción que buscan las familias -->
                            <a
                                href="#unete"
                                class="flex items-center gap-3 rounded-full bg-brand-600 py-2 pl-6 pr-2 text-sm font-medium text-white shadow-lg shadow-brand-950/30 transition hover:bg-brand-700"
                            >
                                Quiero apuntar a mi hijo/a
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-brand-700">
                                    <ArrowUpRight class="h-4 w-4" />
                                </span>
                            </a>
                            <a href="#quienes-somos" class="flex items-center gap-1 text-sm font-medium text-white">
                                Conoce el grupo
                                <ArrowUpRight class="h-4 w-4" />
                            </a>
                        </div>
                    </div>

                    <!-- Franja editorial del pie del hero -->
                    <div
                        class="mt-10 flex flex-col gap-2 border-t border-white/20 pt-5 uppercase tracking-[0.2em] text-white/70 sm:flex-row sm:items-center sm:justify-between"
                        style="font-size: 12px"
                    >
                        <span>{{ group.federation }}</span>
                        <span>
                            <span class="text-white">Desde {{ group.founded_year }}</span> / {{ contact.locality }}
                        </span>
                        <span>Desliza para explorar</span>
                    </div>
                </div>
            </section>

            <!-- ═══ Cifras ═══ -->
            <section class="bg-[var(--pelma-bg)] px-6 py-16 sm:px-8 lg:px-12" aria-label="El grupo en cifras">
                <dl class="grid grid-cols-2 gap-y-10 border-t border-[var(--pelma-border)] pt-10 lg:grid-cols-4">
                    <div v-for="(stat, index) in group.stats ?? []" :key="stat.label">
                        <AnimatedHeading as="dd" class="font-display text-4xl font-medium text-brand-700 sm:text-5xl" :delay="index * 90">
                            <CountUp :value="stat.value" />
                        </AnimatedHeading>
                        <AnimatedText
                            as="dt"
                            class="mt-2 text-xs uppercase tracking-[0.2em] text-[var(--pelma-muted-fg)]"
                            :delay="120 + index * 90"
                        >
                            {{ stat.label }}
                        </AnimatedText>
                    </div>
                </dl>
            </section>

            <!-- ═══ Quiénes somos ═══ -->
            <section id="quienes-somos" class="scroll-mt-24 bg-[var(--pelma-bg)] px-6 py-24 sm:px-8 lg:px-12 lg:py-32">
                <div class="grid items-center gap-12 lg:grid-cols-2 lg:gap-20">
                    <div class="order-2 lg:order-1">
                        <AnimatedText
                            class="mb-10 flex gap-24 uppercase tracking-[0.2em] text-[var(--pelma-muted-fg)]"
                            style="font-size: 11.26px"
                            :delay="0"
                        >
                            <span>{{ group.short_name }}</span>
                            <span>Quiénes somos</span>
                        </AnimatedText>

                        <AnimatedHeading class="font-display font-medium leading-[1.05]">
                            <span class="block" style="font-size: clamp(2rem, 4.2vw, 58.55px); line-height: 1.05">
                                Un grupo scout con<br />raíces en el barrio
                            </span>
                        </AnimatedHeading>

                        <div class="mt-8 space-y-5 text-[var(--pelma-muted-fg)]">
                            <AnimatedText class="max-w-xl leading-relaxed" style="font-size: 16.89px">
                                Somos el {{ group.name }}, parte del {{ group.federation }}. Desde
                                {{ group.founded_year }} acompañamos a chavales de {{ contact.locality }} en su
                                crecimiento, con un método educativo probado en todo el mundo.
                            </AnimatedText>
                            <AnimatedText class="max-w-xl leading-relaxed" style="font-size: 16.89px" :delay="240">
                                Cada sábado, un equipo de responsables voluntarios prepara actividades pensadas para
                                cada edad. No damos clase: proponemos retos, juegos y proyectos donde aprenden
                                decidiendo, equivocándose y volviéndolo a intentar.
                            </AnimatedText>
                        </div>

                        <ul class="mt-10 grid gap-x-8 gap-y-4 sm:grid-cols-2">
                            <AnimatedText
                                v-for="(item, index) in [
                                    'Responsables titulados y voluntarios',
                                    'Ratios legales siempre respetadas',
                                    'Actividades cada sábado del curso',
                                    'Campamento de verano y salidas',
                                ]"
                                :key="item"
                                as="li"
                                class="border-t border-[var(--pelma-border)] pt-3 text-sm"
                                :delay="300 + index * 90"
                            >
                                {{ item }}
                            </AnimatedText>
                        </ul>
                    </div>

                    <div class="order-1 aspect-[4/5] overflow-hidden lg:order-2">
                        <MaskedImage
                            :src="photos.about"
                            :alt="`Responsables y chavales del ${group.name}`"
                            :delay="120"
                        />
                    </div>
                </div>
            </section>

            <!-- ═══ Secciones ═══ -->
            <section id="secciones" class="scroll-mt-24 bg-[var(--pelma-bg)] px-6 py-24 sm:px-8 lg:px-12 lg:py-32">
                <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <AnimatedText
                            class="mb-10 flex gap-24 uppercase tracking-[0.2em] text-[var(--pelma-muted-fg)]"
                            style="font-size: 11.26px"
                            :delay="0"
                        >
                            <span>{{ group.short_name }}</span>
                            <span>Secciones</span>
                        </AnimatedText>

                        <AnimatedHeading class="font-display font-medium leading-[1.05]">
                            <span class="block" style="font-size: clamp(2rem, 4.2vw, 58.55px); line-height: 1.05">
                                Cada edad tiene<br />su propia aventura
                            </span>
                        </AnimatedHeading>
                    </div>

                    <AnimatedText class="max-w-[420px] leading-relaxed text-[var(--pelma-muted-fg)]" style="font-size: 16.89px">
                        El grupo se divide en cinco secciones. Cada una tiene su propio estilo, su lema y actividades
                        adaptadas al momento vital de los chavales.
                    </AnimatedText>
                </div>

                <!-- Las cinco secciones a la vez, cada una con su color de rama -->
                <ul class="mt-16 grid gap-x-8 gap-y-14 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="(section, index) in sections" :key="section.key" class="group flex flex-col">
                        <div class="relative aspect-[4/5] overflow-hidden bg-[var(--pelma-muted)]">
                            <MaskedImage
                                :src="section.photo"
                                :alt="`Sección de ${section.name}`"
                                :delay="(index % 3) * 90"
                                :fallback-color="section.color"
                            />
                            <span
                                class="absolute left-4 top-4 rounded-full bg-white px-3 py-1 text-xs font-bold uppercase tracking-wide"
                                :style="{ color: section.color }"
                            >
                                {{ section.ages }}
                            </span>
                        </div>

                        <AnimatedText as="div" class="pt-6" :delay="120 + (index % 3) * 90">
                            <span
                                class="block h-1 w-12 origin-left rounded-full transition-transform duration-500 ease-suave group-hover:scale-x-[2.6] motion-reduce:transform-none"
                                :style="{ backgroundColor: section.color }"
                                aria-hidden="true"
                            ></span>
                            <span class="mt-5 block font-display text-2xl font-medium">{{ section.name }}</span>
                            <span class="mt-1 block text-xs uppercase tracking-[0.2em] text-[var(--pelma-muted-fg)]">
                                {{ section.unit }} · «{{ section.motto }}»
                            </span>
                            <span class="mt-3 block text-sm leading-relaxed text-[var(--pelma-muted-fg)]">
                                {{ section.description }}
                            </span>
                        </AnimatedText>
                    </li>

                    <li class="flex flex-col justify-center border-t-2 border-brand-600 pt-8">
                        <AnimatedHeading as="h3" class="font-display text-2xl font-medium">
                            ¿No sabes qué sección le toca?
                        </AnimatedHeading>
                        <AnimatedText class="mt-3 text-sm leading-relaxed text-[var(--pelma-muted-fg)]">
                            Dinos la edad de tu hijo o hija y te decimos dónde encaja y cuándo puede venir a
                            conocernos.
                        </AnimatedText>
                        <AnimatedText :delay="300" class="mt-6">
                            <a
                                href="#unete"
                                class="flex w-max items-center gap-3 rounded-full bg-brand-600 py-2 pl-6 pr-2 text-sm font-medium text-white transition hover:bg-brand-700"
                            >
                                Pregúntanos
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-brand-700">
                                    <ArrowUpRight class="h-4 w-4" />
                                </span>
                            </a>
                        </AnimatedText>
                    </li>
                </ul>
            </section>

            <!-- ═══ Qué hacemos ═══ -->
            <section id="que-hacemos" class="scroll-mt-24 bg-[var(--pelma-surface)] px-6 py-24 sm:px-8 lg:px-12 lg:py-32">
                <div class="mb-20 grid grid-cols-12 gap-12">
                    <div class="col-span-12 md:col-span-7">
                        <AnimatedHeading class="font-display font-medium leading-[1.05]">
                            <span class="block" style="font-size: clamp(2rem, 4.2vw, 58.55px); line-height: 1.05">
                                Aprender jugando,<br />crecer sirviendo
                            </span>
                        </AnimatedHeading>
                    </div>
                    <AnimatedText class="col-span-12 leading-relaxed text-[var(--pelma-muted-fg)] md:col-span-4 md:col-start-9 md:pt-4">
                        El escultismo es un método educativo con más de un siglo de recorrido: pequeños equipos,
                        naturaleza, progresión personal y servicio a los demás. Esto es lo que trabajamos cada curso.
                    </AnimatedText>
                </div>

                <div class="relative grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4" :style="gridLines">
                    <span
                        aria-hidden="true"
                        class="pointer-events-none absolute inset-x-0 top-0 h-px"
                        :style="{ background: lineaHorizontal }"
                    ></span>
                    <span
                        aria-hidden="true"
                        class="pointer-events-none absolute inset-x-0 bottom-0 h-px"
                        :style="{ background: lineaHorizontal }"
                    ></span>

                    <article
                        v-for="(pillar, index) in pillarPhotos"
                        :key="pillar.title"
                        class="flex gap-8 p-8 lg:p-10"
                        :class="index % 2 === 1 ? 'flex-col-reverse' : 'flex-col'"
                    >
                        <div :class="index % 2 === 1 ? 'mt-auto' : ''">
                            <div class="mb-4 flex items-start gap-3">
                                <span class="mt-2 text-xs text-brand-700">(0{{ index + 1 }})</span>
                                <AnimatedHeading as="h3" class="font-display text-2xl font-medium" :delay="index * 100">
                                    {{ pillar.title }}
                                </AnimatedHeading>
                            </div>
                            <AnimatedText
                                class="max-w-sm text-sm leading-relaxed text-[var(--pelma-muted-fg)]"
                                :delay="200 + index * 100"
                            >
                                {{ pillar.text }}
                            </AnimatedText>
                        </div>

                        <div class="aspect-square overflow-hidden" :class="index % 2 === 1 ? '' : 'mt-auto'">
                            <MaskedImage :src="pillar.photo" :alt="pillar.title" :delay="index * 120" />
                        </div>
                    </article>
                </div>

                <!-- Banda de campamento -->
                <div class="relative isolate mt-16 overflow-hidden bg-forest-900">
                    <img
                        v-if="photos.camp"
                        :src="photos.camp"
                        alt="Campamento de verano del grupo"
                        class="absolute inset-0 -z-10 h-full w-full object-cover"
                        loading="lazy"
                    />
                    <ScoutPattern v-else class="absolute inset-0 -z-10 h-full w-full text-white/10" />
                    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-forest-900/95 via-forest-900/80 to-forest-900/40"></div>

                    <div class="max-w-2xl px-8 py-16 lg:px-14 lg:py-24">
                        <AnimatedHeading as="h3" class="font-display text-3xl font-medium leading-[1.1] text-white sm:text-4xl">
                            Diez días de campamento que se recuerdan toda la vida
                        </AnimatedHeading>
                        <AnimatedText class="mt-6 max-w-xl leading-relaxed text-white/80">
                            Cada verano montamos el campamento en plena naturaleza: construcciones, veladas, rutas y
                            una convivencia que convierte a un grupo de chavales en un equipo.
                        </AnimatedText>
                        <AnimatedText :delay="300" class="mt-8">
                            <Link
                                href="/galeria"
                                class="flex w-max items-center gap-3 rounded-full bg-white py-2 pl-6 pr-2 text-sm font-medium text-[var(--pelma-fg)] transition hover:bg-sand-100"
                            >
                                Ver fotos de nuestras actividades
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-forest-900 text-white">
                                    <ArrowUpRight class="h-4 w-4" />
                                </span>
                            </Link>
                        </AnimatedText>
                    </div>
                </div>
            </section>

            <!-- ═══ Galería ═══ -->
            <section v-if="gallery.length" class="bg-[var(--pelma-bg)] px-6 py-24 sm:px-8 lg:px-12 lg:py-32">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                    <AnimatedHeading class="font-display font-medium leading-[1.05]">
                        <span class="block" style="font-size: clamp(2rem, 4.2vw, 58.55px); line-height: 1.05">
                            Así vivimos<br />el escultismo
                        </span>
                    </AnimatedHeading>
                    <AnimatedText :delay="200">
                        <Link href="/galeria" class="flex items-center gap-1 text-sm font-medium underline-offset-4 hover:underline">
                            Ver toda la galería
                            <ArrowUpRight class="h-4 w-4" />
                        </Link>
                    </AnimatedText>
                </div>

                <ul class="mt-12 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    <li v-for="(photo, index) in gallery" :key="photo.id" class="aspect-square overflow-hidden">
                        <MaskedImage
                            :src="photo.url"
                            :alt="photo.caption || `Foto del álbum ${photo.album}`"
                            :delay="index * 60"
                        />
                    </li>
                </ul>
            </section>

            <!-- ═══ Historia ═══ -->
            <section v-if="milestones.length" class="bg-[var(--pelma-bg)] px-6 pb-24 sm:px-8 lg:px-12 lg:pb-32">
                <div class="grid gap-12 lg:grid-cols-2 lg:gap-20">
                    <div>
                        <AnimatedText
                            class="mb-10 flex gap-24 uppercase tracking-[0.2em] text-[var(--pelma-muted-fg)]"
                            style="font-size: 11.26px"
                            :delay="0"
                        >
                            <span>{{ group.short_name }}</span>
                            <span>Nuestra historia</span>
                        </AnimatedText>
                        <AnimatedHeading class="font-display font-medium leading-[1.05]">
                            <span class="block" style="font-size: clamp(2rem, 4.2vw, 58.55px); line-height: 1.05">
                                Muchas generaciones,<br />el mismo pañuelo
                            </span>
                        </AnimatedHeading>
                        <AnimatedText class="mt-8 max-w-xl leading-relaxed text-[var(--pelma-muted-fg)]" style="font-size: 16.89px">
                            Desde {{ group.founded_year }}, cientos de familias han pasado por el grupo. Estos son
                            algunos de los momentos que nos han traído hasta aquí.
                        </AnimatedText>
                        <AnimatedText :delay="300" class="mt-8">
                            <Link href="/historia" class="flex w-max items-center gap-1 text-sm font-medium underline-offset-4 hover:underline">
                                Ver la línea del tiempo completa
                                <ArrowUpRight class="h-4 w-4" />
                            </Link>
                        </AnimatedText>
                    </div>

                    <ol class="lg:pt-16">
                        <AnimatedText
                            v-for="(milestone, index) in milestones"
                            :key="milestone.id"
                            as="li"
                            class="flex items-baseline gap-8 border-t border-[var(--pelma-border)] py-6"
                            :delay="index * 110"
                        >
                            <span class="text-xs uppercase tracking-[0.2em] text-brand-700">{{ milestone.year }}</span>
                            <span class="text-lg leading-snug">{{ milestone.title }}</span>
                        </AnimatedText>
                    </ol>
                </div>
            </section>

            <!-- ═══ Únete ═══ -->
            <section id="unete" class="scroll-mt-24 bg-[var(--pelma-surface)] px-6 py-24 sm:px-8 lg:px-12 lg:py-32">
                <div class="mb-20 grid grid-cols-12 gap-12">
                    <div class="col-span-12 md:col-span-7">
                        <AnimatedHeading class="font-display font-medium leading-[1.05]">
                            <span class="block" style="font-size: clamp(2rem, 4.2vw, 58.55px); line-height: 1.05">
                                Apuntarse es más fácil<br />de lo que parece
                            </span>
                        </AnimatedHeading>
                    </div>
                    <AnimatedText class="col-span-12 leading-relaxed text-[var(--pelma-muted-fg)] md:col-span-4 md:col-start-9 md:pt-4">
                        Tres pasos y sin compromiso. Podéis venir a conocernos antes de decidir nada.
                    </AnimatedText>
                </div>

                <ol class="grid gap-12 md:grid-cols-3">
                    <AnimatedText
                        v-for="(step, index) in group.join_steps ?? []"
                        :key="step.title"
                        as="li"
                        class="border-t-2 border-brand-600 pt-6"
                        :delay="index * 110"
                    >
                        <span class="text-xs uppercase tracking-[0.2em] text-brand-700">(0{{ index + 1 }})</span>
                        <span class="mt-4 block font-display text-2xl font-medium">{{ step.title }}</span>
                        <span class="mt-3 block text-sm leading-relaxed text-[var(--pelma-muted-fg)]">{{ step.text }}</span>
                    </AnimatedText>
                </ol>

                <div class="mt-16 flex flex-col gap-6 border-t border-[var(--pelma-border)] pt-10 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <AnimatedHeading as="p" class="font-display text-2xl font-medium sm:text-3xl">
                            ¿Damos el primer paso?
                        </AnimatedHeading>
                        <AnimatedText class="mt-2 text-sm text-[var(--pelma-muted-fg)]">
                            Te respondemos en cuanto podamos, normalmente en 48 horas.
                        </AnimatedText>
                    </div>
                    <AnimatedText :delay="200" class="flex flex-wrap gap-3">
                        <a
                            v-if="mailtoUrl"
                            :href="mailtoUrl"
                            class="flex items-center gap-3 rounded-full bg-brand-600 py-2 pl-6 pr-2 text-sm font-medium text-white transition hover:bg-brand-700"
                        >
                            Escríbenos por email
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-brand-700">
                                <ArrowUpRight class="h-4 w-4" />
                            </span>
                        </a>
                        <a
                            v-if="whatsappUrl"
                            :href="whatsappUrl"
                            target="_blank"
                            rel="noopener"
                            class="flex items-center gap-1 rounded-full border border-[var(--pelma-border)] px-6 py-3 text-sm font-medium transition hover:bg-white/60"
                        >
                            WhatsApp
                            <ArrowUpRight class="h-4 w-4" />
                        </a>
                    </AnimatedText>
                </div>

                <!-- Preguntas frecuentes -->
                <div class="mt-24 grid gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:gap-20">
                    <AnimatedHeading as="h3" class="font-display text-3xl font-medium leading-[1.1]">
                        Preguntas frecuentes
                    </AnimatedHeading>
                    <ul class="border-t border-[var(--pelma-border)]">
                        <li v-for="item in group.faq ?? []" :key="item.q" class="border-b border-[var(--pelma-border)]">
                            <FaqItem :question="item.q" :answer="item.a" />
                        </li>
                    </ul>
                </div>
            </section>

            <!-- ═══ Contacto ═══ -->
            <section id="contacto" class="scroll-mt-24 bg-[var(--pelma-bg)] px-6 py-24 sm:px-8 lg:px-12 lg:py-32">
                <div class="grid gap-12 lg:grid-cols-2 lg:gap-20">
                    <div>
                        <AnimatedText
                            class="mb-10 flex gap-24 uppercase tracking-[0.2em] text-[var(--pelma-muted-fg)]"
                            style="font-size: 11.26px"
                            :delay="0"
                        >
                            <span>{{ group.short_name }}</span>
                            <span>Contacto</span>
                        </AnimatedText>

                        <AnimatedHeading class="font-display font-medium leading-[1.05]">
                            <span class="block" style="font-size: clamp(2rem, 4.2vw, 58.55px); line-height: 1.05">
                                Dónde estamos y<br />cuándo nos vemos
                            </span>
                        </AnimatedHeading>

                        <AnimatedText class="mt-8 max-w-xl leading-relaxed text-[var(--pelma-muted-fg)]" style="font-size: 16.89px">
                            Nos reunimos en nuestro local. Si quieres pasarte, avísanos antes y te esperamos con calma
                            para enseñártelo todo.
                        </AnimatedText>

                        <dl class="mt-12">
                            <AnimatedText v-if="contact.address" as="div" class="flex items-baseline gap-8 border-t border-[var(--pelma-border)] py-5">
                                <dt class="w-28 shrink-0 text-xs uppercase tracking-[0.2em] text-[var(--pelma-muted-fg)]">Local</dt>
                                <dd class="text-sm">
                                    {{ contact.address }}<span v-if="cityLine">, {{ cityLine }}</span>
                                    <a
                                        v-if="contact.map_url"
                                        :href="contact.map_url"
                                        target="_blank"
                                        rel="noopener"
                                        class="ml-2 font-medium text-brand-700 underline underline-offset-4"
                                    >Ver en el mapa</a>
                                </dd>
                            </AnimatedText>
                            <AnimatedText v-if="contact.schedule" as="div" class="flex items-baseline gap-8 border-t border-[var(--pelma-border)] py-5" :delay="90">
                                <dt class="w-28 shrink-0 text-xs uppercase tracking-[0.2em] text-[var(--pelma-muted-fg)]">Reuniones</dt>
                                <dd class="text-sm">{{ contact.schedule }}</dd>
                            </AnimatedText>
                            <AnimatedText v-if="contact.email" as="div" class="flex items-baseline gap-8 border-t border-[var(--pelma-border)] py-5" :delay="180">
                                <dt class="w-28 shrink-0 text-xs uppercase tracking-[0.2em] text-[var(--pelma-muted-fg)]">Email</dt>
                                <dd class="break-all text-sm">
                                    <a :href="`mailto:${contact.email}`" class="underline-offset-4 hover:underline">{{ contact.email }}</a>
                                </dd>
                            </AnimatedText>
                            <AnimatedText v-if="contact.phone" as="div" class="flex items-baseline gap-8 border-y border-[var(--pelma-border)] py-5" :delay="270">
                                <dt class="w-28 shrink-0 text-xs uppercase tracking-[0.2em] text-[var(--pelma-muted-fg)]">Teléfono</dt>
                                <dd class="text-sm">
                                    <a :href="`tel:${contact.phone.replace(/\s/g, '')}`" class="underline-offset-4 hover:underline">{{ contact.phone }}</a>
                                </dd>
                            </AnimatedText>
                        </dl>
                    </div>

                    <div class="relative isolate flex min-h-[24rem] flex-col justify-end overflow-hidden bg-ink-950 p-8 lg:p-12">
                        <ScoutPattern class="absolute inset-0 -z-10 h-full w-full text-white/[0.08]" />
                        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900/70 to-ink-950/90"></div>
                        <img src="/images/logosj.png" alt="" class="mb-8 h-12 w-auto brightness-0 invert" aria-hidden="true" />
                        <AnimatedHeading as="p" class="font-display text-2xl font-medium leading-[1.15] text-white sm:text-3xl">
                            «Intenta dejar este mundo un poco mejor de como te lo encontraste.»
                        </AnimatedHeading>
                        <AnimatedText class="mt-4 text-sm text-white/70">Baden-Powell, fundador del escultismo</AnimatedText>
                    </div>
                </div>
            </section>
        </main>

        <footer class="bg-[var(--pelma-bg)] px-6 pb-10 sm:px-8 lg:px-12">
            <div
                class="flex flex-col gap-3 border-t border-[var(--pelma-border)] pt-6 uppercase tracking-[0.2em] text-[var(--pelma-muted-fg)] sm:flex-row sm:items-center sm:justify-between"
                style="font-size: 11.26px"
            >
                <span>{{ group.name }} · {{ group.federation }}</span>
                <span class="flex flex-wrap gap-6">
                    <Link href="/" class="underline-offset-4 hover:underline">Portada actual</Link>
                    <Link href="/portada-nueva" class="underline-offset-4 hover:underline">Borrador editorial</Link>
                </span>
            </div>
        </footer>
    </div>
</template>

<style scoped>
/*
| Misma paleta neutra del borrador editorial, con el rojo de marca reservado
| para lo que tiene que destacar: cifras, numeración y botones de acción.
*/
.pelma {
    --pelma-bg: oklch(0.97 0.005 100);
    --pelma-fg: oklch(0.18 0.01 100);
    --pelma-muted: oklch(0.93 0.005 100);
    --pelma-muted-fg: oklch(0.45 0.01 100);
    --pelma-surface: oklch(0.94 0.005 100);
    --pelma-border: oklch(0.88 0.005 100);
    --pelma-header: oklch(0.25 0.01 100 / 0.85);

    background: var(--pelma-bg);
    color: var(--pelma-fg);
}
</style>
