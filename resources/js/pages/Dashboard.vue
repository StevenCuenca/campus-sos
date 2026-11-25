<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    CircleCheck,
    ClipboardList,
    Clock3,
    HandHeart,
    MapPin,
    Plus,
    Radio,
    Search,
    Siren,
    Trophy,
} from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface Estadisticas {
    total: number;
    activas: number;
    programadas: number;
    expiradas: number;
    en_proceso: number;
    completadas: number;
    confirmadas: number;
    colaboraciones: number;
    ayudas_confirmadas: number;
    puntos: number;
}

interface Solicitud {
    id: number;
    titulo: string;
    ubicacion: string;
    urgencia: string;
    estado: string;
    estado_temporal: 'programada' | 'activa' | 'expirada';
    inicia_en: string | null;
    expira_en: string | null;
}

const props = defineProps<{
    estadisticas: Estadisticas;
    recientes: Solicitud[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Inicio',
                href: '/dashboard',
            },
        ],
    },
});

const ahora = ref(Date.now());

let temporizador: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    temporizador = setInterval(() => {
        ahora.value = Date.now();
    }, 1000);
});

onUnmounted(() => {
    if (temporizador !== undefined) {
        clearInterval(temporizador);
    }
});

const numero = (valor: number) => new Intl.NumberFormat('es-EC').format(valor);

const indicadores = computed(() => [
    {
        titulo: 'SOS publicados',
        valor: props.estadisticas.total,
        icono: Siren,
        detalle: 'Todas tus solicitudes',
        color: 'bg-[#F8E9ED] text-[#861832]',
    },
    {
        titulo: 'SOS activos',
        valor: props.estadisticas.activas,
        icono: Radio,
        detalle: 'Disponibles para recibir ayuda',
        color: 'bg-[#F8E9ED] text-[#861832]',
    },
    {
        titulo: 'Mis colaboraciones',
        valor: props.estadisticas.colaboraciones,
        icono: HandHeart,
        detalle: 'Ofertas de ayuda realizadas',
        color: 'bg-[#EDE9FE] text-[#6D28D9]',
    },
    {
        titulo: 'Ayudas confirmadas',
        valor: props.estadisticas.ayudas_confirmadas,
        icono: CircleCheck,
        detalle: 'Contribuciones verificadas',
        color: 'bg-[#DCFCE7] text-[#166534]',
    },
]);

const estados = computed(() => [
    {
        titulo: 'Activas',
        valor: props.estadisticas.activas,
        color: '#861832',
    },
    {
        titulo: 'Programadas',
        valor: props.estadisticas.programadas,
        color: '#D29AAA',
    },
    {
        titulo: 'En proceso',
        valor: props.estadisticas.en_proceso,
        color: '#2563EB',
    },
    {
        titulo: 'Por confirmar',
        valor: props.estadisticas.completadas,
        color: '#7C3AED',
    },
    {
        titulo: 'Confirmadas',
        valor: props.estadisticas.confirmadas,
        color: '#16A34A',
    },
    {
        titulo: 'Expiradas',
        valor: props.estadisticas.expiradas,
        color: '#9CA3AF',
    },
]);

const accesos = [
    {
        titulo: 'Publicar SOS',
        descripcion: 'Solicita ayuda a tu comunidad.',
        href: '/solicitudes/create',
        icono: Plus,
    },
    {
        titulo: 'Explorar SOS',
        descripcion: 'Encuentra estudiantes que necesitan ayuda.',
        href: '/explorar',
        icono: Search,
    },
    {
        titulo: 'Mis SOS',
        descripcion: 'Gestiona tus solicitudes y ofertas.',
        href: '/solicitudes',
        icono: ClipboardList,
    },
    {
        titulo: 'Mis colaboraciones',
        descripcion: 'Consulta el progreso de tus ayudas.',
        href: '/colaboraciones',
        icono: HandHeart,
    },
];

const obtenerEstado = (solicitud: Solicitud): string => {
    if (solicitud.estado !== 'activa') {
        return solicitud.estado;
    }

    if (
        solicitud.inicia_en &&
        ahora.value < new Date(solicitud.inicia_en).getTime()
    ) {
        return 'programada';
    }

    if (
        solicitud.expira_en &&
        ahora.value >= new Date(solicitud.expira_en).getTime()
    ) {
        return 'expirada';
    }

    return 'activa';
};

const estadosVisuales: Record<string, { texto: string; clase: string }> = {
    activa: {
        texto: 'Activa',
        clase: 'bg-[#F8E9ED] text-[#861832]',
    },
    programada: {
        texto: 'Programada',
        clase: 'bg-[#FEF3C7] text-[#92400E]',
    },
    expirada: {
        texto: 'Expirada',
        clase: 'bg-[#F3F4F6] text-[#4B5563]',
    },
    en_proceso: {
        texto: 'En proceso',
        clase: 'bg-[#DBEAFE] text-[#1D4ED8]',
    },
    completada: {
        texto: 'Por confirmar',
        clase: 'bg-[#EDE9FE] text-[#6D28D9]',
    },
    confirmada: {
        texto: 'Confirmada',
        clase: 'bg-[#DCFCE7] text-[#166534]',
    },
};

const estadoVisual = (solicitud: Solicitud) =>
    estadosVisuales[obtenerEstado(solicitud)] ?? {
        texto: solicitud.estado,
        clase: 'bg-[#F3F4F6] text-[#4B5563]',
    };

const solicitudActiva = computed(() =>
    props.recientes.find((solicitud) => obtenerEstado(solicitud) === 'activa'),
);

const programadas = computed(() =>
    props.recientes
        .filter((solicitud) => obtenerEstado(solicitud) === 'programada')
        .sort(
            (a, b) =>
                new Date(a.inicia_en ?? 0).getTime() -
                new Date(b.inicia_en ?? 0).getTime(),
        ),
);

const formatearFecha = (fecha: string | null) => {
    if (!fecha) return 'Sin fecha';

    return new Date(fecha).toLocaleString('es-EC', {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const tiempoRestante = (fecha: string | null) => {
    if (!fecha) return 'Sin límite';

    const diferencia = new Date(fecha).getTime() - ahora.value;

    if (diferencia <= 0) return 'Expirada';

    const minutos = Math.ceil(diferencia / 60000);

    if (minutos < 60) return `${minutos} min`;

    const horas = Math.floor(minutos / 60);
    const resto = minutos % 60;

    if (horas < 24) {
        return `${horas}h ${resto}m`;
    }

    const dias = Math.floor(horas / 24);

    return `${dias} día${dias === 1 ? '' : 's'}`;
};

const anchoTiempo = (solicitud: Solicitud) => {
    if (!solicitud.inicia_en || !solicitud.expira_en) {
        return '100%';
    }

    const inicio = new Date(solicitud.inicia_en).getTime();
    const fin = new Date(solicitud.expira_en).getTime();

    if (fin <= inicio) return '0%';

    const porcentaje = ((fin - ahora.value) / (fin - inicio)) * 100;

    return `${Math.max(0, Math.min(100, porcentaje))}%`;
};

const porcentajeEstado = (valor: number) => {
    if (props.estadisticas.total === 0) return 0;

    return Math.round((valor / props.estadisticas.total) * 100);
};
</script>

<template>
    <Head title="Inicio | CampusSOS" />

    <main class="min-h-full bg-[#FBF8F6] text-[#321C22]">
        <div class="mx-auto max-w-[1600px] space-y-7 px-5 py-8 md:px-10">
            <!-- CABECERA -->
            <header
                class="flex flex-col gap-5 border-b border-[#EADDE0] pb-6 md:flex-row md:items-end md:justify-between"
            >
                <div>
                    <div
                        class="mb-3 flex items-center gap-2 text-xs font-bold tracking-[0.2em] text-[#9A5365] uppercase"
                    >
                        <span class="size-2 rounded-full bg-[#861832]"></span>
                        CampusSOS · Comunidad universitaria
                    </div>

                    <h1
                        class="text-3xl font-semibold tracking-tight text-[#431923] md:text-4xl"
                    >
                        El pulso de tu campus.
                    </h1>

                    <p class="mt-2 max-w-xl text-sm leading-6 text-[#80656C]">
                        Gestiona tus solicitudes, ayuda a otros estudiantes y
                        descubre el impacto de tu participación.
                    </p>
                </div>

                <Link
                    href="/solicitudes/create"
                    class="inline-flex items-center justify-center gap-2 rounded-full bg-[#861832] px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#701229]"
                >
                    <Plus class="size-4" />
                    Nuevo SOS
                </Link>
            </header>

            <!-- INDICADORES PRINCIPALES -->
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article
                    v-for="indicador in indicadores"
                    :key="indicador.titulo"
                    class="rounded-2xl border border-[#E9DDE0] bg-white p-5 shadow-sm"
                >
                    <div
                        class="mb-4 flex size-11 items-center justify-center rounded-xl"
                        :class="indicador.color"
                    >
                        <component :is="indicador.icono" class="size-5" />
                    </div>

                    <p class="text-sm font-medium text-[#80656C]">
                        {{ indicador.titulo }}
                    </p>

                    <p
                        class="mt-1 text-3xl font-semibold tracking-tight text-[#431923]"
                    >
                        {{ numero(indicador.valor) }}
                    </p>

                    <p class="mt-2 text-xs text-[#80656C]">
                        {{ indicador.detalle }}
                    </p>
                </article>
            </section>

            <!-- PUNTOS Y CAMPUS PULSE -->
            <section
                class="grid gap-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]"
            >
                <!-- IMPACTO PERSONAL -->
                <article
                    class="relative overflow-hidden rounded-[28px] bg-[#7D1730] p-7 text-white shadow-lg md:p-9"
                >
                    <div
                        class="pointer-events-none absolute -top-24 -right-20 size-72 rounded-full border border-white/15"
                    ></div>

                    <div
                        class="pointer-events-none absolute -top-8 -right-5 size-44 rounded-full border border-white/15"
                    ></div>

                    <div class="relative">
                        <div class="flex items-center justify-between gap-3">
                            <p
                                class="text-xs font-bold tracking-[0.18em] text-[#F6CFD8] uppercase"
                            >
                                Tu impacto en el campus
                            </p>

                            <div
                                class="flex size-12 items-center justify-center rounded-2xl bg-white/15"
                            >
                                <Trophy class="size-6 text-white" />
                            </div>
                        </div>

                        <div class="mt-6 flex items-baseline gap-3">
                            <span
                                class="text-6xl font-semibold tracking-tight text-white"
                            >
                                {{ numero(estadisticas.puntos) }}
                            </span>

                            <span class="text-xl text-[#F6CFD8]"> puntos </span>
                        </div>

                        <p
                            class="mt-4 max-w-md text-sm leading-6 text-[#F6CFD8]"
                        >
                            Has realizado
                            {{ numero(estadisticas.ayudas_confirmadas) }}
                            ayudas confirmadas. Cada colaboración verificada
                            suma 10 puntos a tu contribución.
                        </p>

                        <Link
                            href="/ranking"
                            class="mt-7 inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-[#7D1730] transition hover:bg-[#F8E9ED]"
                        >
                            Ver ranking interfacultades
                            <ArrowRight class="size-4" />
                        </Link>
                    </div>
                </article>

                <!-- SOS ACTIVO -->
                <article
                    class="rounded-[28px] border border-[#E9DDE0] bg-white p-7 shadow-sm"
                >
                    <div class="flex items-center justify-between">
                        <p
                            class="text-xs font-bold tracking-[0.18em] text-[#9A5365] uppercase"
                        >
                            Campus Pulse
                        </p>

                        <Radio class="size-5 text-[#861832]" />
                    </div>

                    <div v-if="solicitudActiva" class="mt-6">
                        <p class="text-sm text-[#80656C]">
                            SOS activo reciente
                        </p>

                        <h2 class="mt-2 text-2xl font-semibold text-[#431923]">
                            {{ solicitudActiva.titulo }}
                        </h2>

                        <p
                            class="mt-3 flex items-center gap-2 text-sm text-[#80656C]"
                        >
                            <MapPin class="size-4 shrink-0" />
                            {{ solicitudActiva.ubicacion }}
                        </p>

                        <div class="mt-6">
                            <p class="text-xs font-medium text-[#80656C]">
                                Tiempo restante
                            </p>

                            <p
                                class="mt-1 text-3xl font-semibold text-[#861832]"
                            >
                                {{ tiempoRestante(solicitudActiva.expira_en) }}
                            </p>

                            <div
                                class="mt-4 h-2 overflow-hidden rounded-full bg-[#F0E3E7]"
                            >
                                <div
                                    class="h-full rounded-full bg-[#861832] transition-all"
                                    :style="{
                                        width: anchoTiempo(solicitudActiva),
                                    }"
                                ></div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="mt-6">
                        <div
                            class="flex size-12 items-center justify-center rounded-2xl bg-[#F8E9ED]"
                        >
                            <Clock3 class="size-6 text-[#861832]" />
                        </div>

                        <h2 class="mt-4 text-xl font-semibold text-[#431923]">
                            {{
                                estadisticas.activas > 0
                                    ? 'Tienes solicitudes activas registradas'
                                    : 'No tienes SOS activos registrados'
                            }}
                        </h2>

                        <p class="mt-2 text-sm leading-6 text-[#80656C]">
                            Consulta todas tus solicitudes y su estado actual
                            desde tu historial.
                        </p>
                    </div>

                    <Link
                        href="/solicitudes"
                        class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-[#861832]"
                    >
                        Ver mis solicitudes
                        <ArrowRight class="size-4" />
                    </Link>
                </article>
            </section>

            <!-- ACCESOS RAPIDOS -->
            <section>
                <h2 class="text-xl font-semibold text-[#431923]">
                    Accesos rápidos
                </h2>

                <p class="mt-1 text-sm text-[#80656C]">
                    Todo lo que necesitas para participar en CampusSOS.
                </p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <Link
                        v-for="acceso in accesos"
                        :key="acceso.href"
                        :href="acceso.href"
                        class="group rounded-2xl border border-[#E9DDE0] bg-white p-5 transition hover:-translate-y-1 hover:border-[#CDA8B2] hover:shadow-md"
                    >
                        <div class="flex items-center justify-between">
                            <div
                                class="flex size-11 items-center justify-center rounded-xl bg-[#F8E9ED] text-[#861832]"
                            >
                                <component :is="acceso.icono" class="size-5" />
                            </div>

                            <ArrowRight
                                class="size-4 text-[#861832] transition group-hover:translate-x-1"
                            />
                        </div>

                        <h3 class="mt-4 font-semibold text-[#431923]">
                            {{ acceso.titulo }}
                        </h3>

                        <p class="mt-2 text-xs leading-5 text-[#80656C]">
                            {{ acceso.descripcion }}
                        </p>
                    </Link>
                </div>
            </section>

            <!-- ESTADOS Y ACTIVIDAD RECIENTE -->
            <section
                class="grid gap-5 xl:grid-cols-[minmax(0,0.85fr)_minmax(0,1.4fr)]"
            >
                <!-- DISTRIBUCION DE ESTADOS -->
                <article
                    class="rounded-[28px] border border-[#E9DDE0] bg-white p-6"
                >
                    <h2 class="text-xl font-semibold text-[#431923]">
                        Estado de mis SOS
                    </h2>

                    <p class="mt-1 text-sm text-[#80656C]">
                        Distribución de tus solicitudes publicadas.
                    </p>

                    <div class="mt-6 space-y-5">
                        <div v-for="estado in estados" :key="estado.titulo">
                            <div
                                class="mb-2 flex items-center justify-between gap-3 text-sm"
                            >
                                <div class="flex items-center gap-2">
                                    <span
                                        class="size-2 rounded-full"
                                        :style="{
                                            backgroundColor: estado.color,
                                        }"
                                    ></span>

                                    <span class="text-[#664850]">
                                        {{ estado.titulo }}
                                    </span>
                                </div>

                                <span class="font-semibold text-[#431923]">
                                    {{ numero(estado.valor) }}
                                </span>
                            </div>

                            <div
                                class="h-1.5 overflow-hidden rounded-full bg-[#F3ECEE]"
                            >
                                <div
                                    class="h-full rounded-full"
                                    :style="{
                                        width: `${porcentajeEstado(estado.valor)}%`,
                                        backgroundColor: estado.color,
                                    }"
                                ></div>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- SOLICITUDES RECIENTES -->
                <article
                    class="rounded-[28px] border border-[#E9DDE0] bg-white p-6"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div>
                            <h2 class="text-xl font-semibold text-[#431923]">
                                Actividad reciente
                            </h2>

                            <p class="mt-1 text-sm text-[#80656C]">
                                Tus últimas solicitudes publicadas.
                            </p>
                        </div>

                        <Link
                            href="/solicitudes"
                            class="flex items-center gap-2 text-sm font-semibold text-[#861832]"
                        >
                            Ver todas
                            <ArrowRight class="size-4" />
                        </Link>
                    </div>

                    <div v-if="recientes.length" class="mt-5 space-y-3">
                        <div
                            v-for="solicitud in recientes"
                            :key="solicitud.id"
                            class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#EDE3E6] p-4"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <div
                                    class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-[#F8E9ED] text-[#861832]"
                                >
                                    <Siren class="size-5" />
                                </div>

                                <div class="min-w-0">
                                    <p
                                        class="text-sm font-semibold break-words text-[#431923]"
                                    >
                                        {{ solicitud.titulo }}
                                    </p>

                                    <p
                                        class="mt-1 flex items-center gap-1 text-xs text-[#80656C]"
                                    >
                                        <MapPin class="size-3.5 shrink-0" />
                                        {{ solicitud.ubicacion }}
                                    </p>

                                    <p
                                        class="mt-1 text-xs text-[#80656C] capitalize"
                                    >
                                        Prioridad: {{ solicitud.urgencia }}
                                    </p>
                                </div>
                            </div>

                            <span
                                class="rounded-full px-3 py-1.5 text-xs font-semibold"
                                :class="estadoVisual(solicitud).clase"
                            >
                                {{ estadoVisual(solicitud).texto }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-else
                        class="mt-6 rounded-2xl bg-[#FBF6F7] px-5 py-10 text-center"
                    >
                        <ClipboardList class="mx-auto size-9 text-[#9A5365]" />

                        <p class="mt-3 font-medium text-[#431923]">
                            Todavía no tienes solicitudes.
                        </p>

                        <Link
                            href="/solicitudes/create"
                            class="mt-3 inline-flex text-sm font-semibold text-[#861832]"
                        >
                            Publicar mi primer SOS
                        </Link>
                    </div>
                </article>
            </section>

            <!-- AGENDA SOS -->
            <section
                class="rounded-[28px] border border-[#E9DDE0] bg-white p-6"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-semibold text-[#431923]">
                            Tu agenda SOS
                        </h2>

                        <p class="mt-1 text-sm text-[#80656C]">
                            Solicitudes programadas recientemente.
                        </p>
                    </div>

                    <CalendarDays class="size-6 text-[#861832]" />
                </div>

                <div
                    v-if="programadas.length"
                    class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3"
                >
                    <article
                        v-for="solicitud in programadas"
                        :key="solicitud.id"
                        class="rounded-2xl border border-[#EDE3E6] p-4"
                    >
                        <p class="text-xs font-semibold text-[#861832]">
                            {{ formatearFecha(solicitud.inicia_en) }}
                        </p>

                        <p class="mt-2 font-semibold text-[#431923]">
                            {{ solicitud.titulo }}
                        </p>

                        <p class="mt-2 text-sm text-[#80656C]">
                            {{ solicitud.ubicacion }}
                        </p>
                    </article>
                </div>

                <div v-else class="mt-5 rounded-2xl bg-[#FBF6F7] p-5">
                    <p class="text-sm text-[#664850]">
                        {{
                            estadisticas.programadas > 0
                                ? 'Tienes solicitudes programadas en tu historial.'
                                : 'No tienes solicitudes programadas registradas.'
                        }}
                    </p>

                    <Link
                        :href="
                            estadisticas.programadas > 0
                                ? '/solicitudes'
                                : '/solicitudes/create'
                        "
                        class="mt-2 inline-flex items-center gap-2 text-sm font-semibold text-[#861832]"
                    >
                        {{
                            estadisticas.programadas > 0
                                ? 'Consultar solicitudes'
                                : 'Programar un SOS'
                        }}
                        <ArrowRight class="size-4" />
                    </Link>
                </div>
            </section>

            <footer
                class="border-t border-[#EADDE0] pt-5 text-center text-xs text-[#80656C]"
            >
                CampusSOS · Una comunidad que crece ayudándose.
            </footer>
        </div>
    </main>
</template>
