<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    Bell,
    BellRing,
    CheckCheck,
    CircleCheck,
    ClipboardCheck,
    HandHeart,
    Star,
    Trophy,
    XCircle,
} from '@lucide/vue';
import { computed, ref } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Notificaciones',
                href: '/notificaciones',
            },
        ],
    },
});

interface Notificacion {
    id: string;
    tipo: string;
    titulo: string;
    mensaje: string;
    url: string;
    solicitud_id: number;
    colaboracion_id: number;
    leida: boolean;
    read_at: string | null;
    created_at: string | null;
}

interface Paginacion {
    data: Notificacion[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    from: number | null;
    to: number | null;
    total: number;
}

type Filtro = 'todas' | 'sin_leer' | 'leidas';

const props = defineProps<{
    notificaciones: Paginacion;
    sinLeer: number;
    total: number;
    filtro: Filtro;
}>();

const procesando = ref<string | null>(null);

const leidas = computed(() => Math.max(0, props.total - props.sinLeer));

const filtros: { valor: Filtro; etiqueta: string }[] = [
    { valor: 'todas', etiqueta: 'Todas' },
    { valor: 'sin_leer', etiqueta: 'Sin leer' },
    { valor: 'leidas', etiqueta: 'Leídas' },
];

const estadisticas = computed(() => [
    {
        titulo: 'Total de notificaciones',
        valor: props.total,
        icono: Bell,
        color: 'text-[#7A1631]',
        fondo: 'bg-[#F3E4E9]',
    },
    {
        titulo: 'Sin leer',
        valor: props.sinLeer,
        icono: BellRing,
        color: 'text-[#A16207]',
        fondo: 'bg-[#FCF0D4]',
    },
    {
        titulo: 'Leídas',
        valor: leidas.value,
        icono: CheckCheck,
        color: 'text-[#15803D]',
        fondo: 'bg-[#E5F3E9]',
    },
]);

function apariencia(tipo: string) {
    switch (tipo) {
        case 'nueva_oferta':
            return {
                icono: HandHeart,
                color: 'text-[#7A1631]',
                fondo: 'bg-[#F3E4E9]',
            };

        case 'oferta_aceptada':
            return {
                icono: CircleCheck,
                color: 'text-[#15803D]',
                fondo: 'bg-[#E5F3E9]',
            };

        case 'oferta_rechazada':
            return {
                icono: XCircle,
                color: 'text-[#64748B]',
                fondo: 'bg-[#EDF0F4]',
            };

        case 'cancelada_por_solicitante':
        case 'cancelada_por_colaborador':
            return {
                icono: XCircle,
                color: 'text-[#B91C1C]',
                fondo: 'bg-[#FEE2E2]',
            };

        case 'ayuda_completada':
            return {
                icono: ClipboardCheck,
                color: 'text-[#2563EB]',
                fondo: 'bg-[#E5EDF9]',
            };

        case 'ayuda_confirmada':
            return {
                icono: Trophy,
                color: 'text-[#A16207]',
                fondo: 'bg-[#FCF0D4]',
            };

        case 'valoracion_recibida':
            return {
                icono: Star,
                color: 'text-[#A16207]',
                fondo: 'bg-[#FCF0D4]',
            };

        default:
            return {
                icono: Bell,
                color: 'text-[#7A1631]',
                fondo: 'bg-[#F3E4E9]',
            };
    }
}

function formatearFecha(fecha: string | null): string {
    if (!fecha) {
        return 'Fecha no disponible';
    }

    return new Intl.DateTimeFormat('es-EC', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'America/Guayaquil',
    }).format(new Date(fecha));
}

function cambiarFiltro(filtro: Filtro) {
    router.get(
        '/notificaciones',
        { filtro },
        {
            preserveScroll: true,
            replace: true,
        },
    );
}

function marcarLeida(notificacion: Notificacion) {
    if (notificacion.leida || procesando.value) {
        return;
    }

    procesando.value = notificacion.id;

    router.patch(
        `/notificaciones/${notificacion.id}/leer`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                procesando.value = null;
            },
        },
    );
}

function marcarTodas() {
    if (props.sinLeer === 0 || procesando.value) {
        return;
    }

    procesando.value = 'todas';

    router.patch(
        '/notificaciones/leer-todas',
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                procesando.value = null;
            },
        },
    );
}

function abrirActividad(notificacion: Notificacion) {
    if (procesando.value) {
        return;
    }

    const destinosPermitidos = ['/solicitudes', '/colaboraciones'];

    if (!destinosPermitidos.includes(notificacion.url)) {
        return;
    }

    if (notificacion.leida) {
        router.visit(notificacion.url);
        return;
    }

    procesando.value = notificacion.id;

    router.patch(
        `/notificaciones/${notificacion.id}/leer`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                router.visit(notificacion.url);
            },
            onFinish: () => {
                procesando.value = null;
            },
        },
    );
}
</script>

<template>
    <Head title="Notificaciones" />

    <div class="min-h-full bg-[#FBF8F6] p-4 text-[#431923] md:p-8">
        <div class="mx-auto max-w-6xl space-y-6">
            <!-- Encabezado -->
            <section
                class="relative overflow-hidden rounded-3xl bg-[#7A1631] p-6 text-white md:p-8"
            >
                <Bell
                    class="pointer-events-none absolute -right-5 -bottom-12 h-56 w-56 rotate-12 text-white/10"
                />

                <div class="relative">
                    <div
                        class="mb-4 inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold"
                    >
                        <BellRing class="h-4 w-4" />
                        Centro de actividad
                    </div>

                    <h1 class="text-3xl font-bold md:text-4xl">
                        Notificaciones
                    </h1>

                    <p class="mt-2 max-w-xl text-sm text-white/80">
                        Mantente al día con tus solicitudes, colaboraciones y
                        logros dentro de CampusSOS.
                    </p>
                </div>
            </section>

            <!-- Estadísticas -->
            <section class="grid gap-4 sm:grid-cols-3">
                <article
                    v-for="estadistica in estadisticas"
                    :key="estadistica.titulo"
                    class="rounded-2xl border border-[#E8DFE1] bg-white p-5"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm text-[#80656C]">
                                {{ estadistica.titulo }}
                            </p>

                            <p class="mt-2 text-3xl font-bold text-[#431923]">
                                {{ estadistica.valor }}
                            </p>
                        </div>

                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl"
                            :class="[estadistica.fondo, estadistica.color]"
                        >
                            <component
                                :is="estadistica.icono"
                                class="h-6 w-6"
                            />
                        </div>
                    </div>
                </article>
            </section>

            <!-- Filtros -->
            <section
                class="flex flex-col gap-4 rounded-2xl border border-[#E8DFE1] bg-white p-4 md:flex-row md:items-center md:justify-between"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-for="opcion in filtros"
                        :key="opcion.valor"
                        type="button"
                        :disabled="procesando !== null"
                        :aria-pressed="filtro === opcion.valor"
                        class="rounded-lg px-4 py-2 text-sm font-medium transition disabled:opacity-50"
                        :class="
                            filtro === opcion.valor
                                ? 'bg-[#7A1631] text-white'
                                : 'bg-[#F8F5F3] text-[#80656C] hover:bg-[#F3E4E9]'
                        "
                        @click="cambiarFiltro(opcion.valor)"
                    >
                        {{ opcion.etiqueta }}
                    </button>
                </div>

                <button
                    type="button"
                    :disabled="sinLeer === 0 || procesando !== null"
                    class="flex items-center justify-center gap-2 rounded-lg border border-[#E8DFE1] px-4 py-2 text-sm font-semibold text-[#7A1631] transition hover:bg-[#F3E4E9] disabled:cursor-not-allowed disabled:opacity-40"
                    @click="marcarTodas"
                >
                    <CheckCheck class="h-4 w-4" />

                    {{
                        procesando === 'todas'
                            ? 'Actualizando...'
                            : 'Marcar todas como leídas'
                    }}
                </button>
            </section>

            <!-- Estado vacío -->
            <section
                v-if="notificaciones.data.length === 0"
                class="rounded-3xl border border-dashed border-[#DCCCD0] bg-white px-6 py-16 text-center"
            >
                <div
                    class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-[#F3E4E9] text-[#7A1631]"
                >
                    <Bell class="h-8 w-8" />
                </div>

                <h2 class="text-xl font-bold text-[#431923]">
                    {{
                        filtro === 'sin_leer'
                            ? 'Estás al día'
                            : filtro === 'leidas'
                              ? 'No tienes notificaciones leídas'
                              : 'Todavía no tienes notificaciones'
                    }}
                </h2>

                <p class="mx-auto mt-2 max-w-md text-sm text-[#80656C]">
                    {{
                        filtro === 'todas'
                            ? 'Cuando exista actividad relacionada con tus solicitudes o colaboraciones, aparecerá aquí.'
                            : 'No hay notificaciones que coincidan con este filtro.'
                    }}
                </p>

                <Link
                    v-if="filtro === 'todas'"
                    href="/explorar"
                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#7A1631] px-5 py-3 text-sm font-semibold text-white"
                >
                    Explorar solicitudes
                    <ArrowRight class="h-4 w-4" />
                </Link>
            </section>

            <!-- Historial -->
            <section v-else class="space-y-3">
                <article
                    v-for="notificacion in notificaciones.data"
                    :key="notificacion.id"
                    class="rounded-2xl border p-5 transition"
                    :class="
                        notificacion.leida
                            ? 'border-[#E8DFE1] bg-[#F8F5F3]'
                            : 'border-[#DCC3CA] bg-white'
                    "
                >
                    <div class="flex items-start gap-4">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl"
                            :class="[
                                apariencia(notificacion.tipo).fondo,
                                apariencia(notificacion.tipo).color,
                            ]"
                        >
                            <component
                                :is="apariencia(notificacion.tipo).icono"
                                class="h-6 w-6"
                            />
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-bold text-[#431923]">
                                    {{ notificacion.titulo }}
                                </h3>

                                <span
                                    v-if="!notificacion.leida"
                                    class="rounded-full bg-[#F3E4E9] px-2 py-0.5 text-[10px] font-bold text-[#7A1631]"
                                >
                                    NUEVA
                                </span>
                            </div>

                            <p
                                class="mt-1 text-sm leading-relaxed break-words text-[#80656C]"
                            >
                                {{ notificacion.mensaje }}
                            </p>

                            <p class="mt-2 text-xs text-[#80656C]">
                                {{ formatearFecha(notificacion.created_at) }}
                            </p>

                            <div class="mt-4 flex flex-wrap items-center gap-4">
                                <button
                                    type="button"
                                    :disabled="procesando !== null"
                                    class="inline-flex items-center gap-1 text-sm font-semibold text-[#7A1631] hover:underline disabled:opacity-50"
                                    @click="abrirActividad(notificacion)"
                                >
                                    Ver actividad
                                    <ArrowRight class="h-4 w-4" />
                                </button>

                                <button
                                    v-if="!notificacion.leida"
                                    type="button"
                                    :disabled="procesando !== null"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-[#80656C] hover:text-[#7A1631] disabled:opacity-50"
                                    @click="marcarLeida(notificacion)"
                                >
                                    <CheckCheck class="h-4 w-4" />
                                    Marcar como leída
                                </button>

                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 text-xs text-[#15803D]"
                                >
                                    <CheckCheck class="h-4 w-4" />
                                    Leída
                                </span>
                            </div>
                        </div>

                        <span
                            v-if="!notificacion.leida"
                            class="mt-2 h-2.5 w-2.5 shrink-0 rounded-full bg-[#7A1631]"
                        />
                    </div>
                </article>
            </section>

            <!-- Paginación -->
            <section
                v-if="notificaciones.last_page > 1"
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E8DFE1] bg-white p-4"
            >
                <p class="text-sm text-[#80656C]">
                    Página {{ notificaciones.current_page }} de
                    {{ notificaciones.last_page }}
                </p>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="notificaciones.prev_page_url"
                        :href="notificaciones.prev_page_url"
                        class="rounded-lg border border-[#E8DFE1] px-4 py-2 text-sm font-medium text-[#7A1631]"
                    >
                        Anterior
                    </Link>

                    <Link
                        v-if="notificaciones.next_page_url"
                        :href="notificaciones.next_page_url"
                        class="rounded-lg bg-[#7A1631] px-4 py-2 text-sm font-medium text-white"
                    >
                        Siguiente
                    </Link>
                </div>
            </section>

            <!-- Información -->
            <div class="flex items-start gap-3 rounded-xl bg-[#F3E4E9] p-4">
                <Bell class="mt-0.5 h-5 w-5 shrink-0 text-[#7A1631]" />

                <p class="text-xs leading-relaxed text-[#80656C]">
                    Las notificaciones se generan automáticamente cuando ocurre
                    una actividad relacionada con tus solicitudes y
                    colaboraciones. El contador se actualiza al navegar o
                    actualizar la página.
                </p>
            </div>
        </div>
    </div>
</template>
