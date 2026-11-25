<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Building2,
    CalendarDays,
    CheckCircle2,
    ClipboardList,
    HandHeart,
    Star,
    Users,
    XCircle,
} from '@lucide/vue';
import { computed, ref } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Panel administrativo',
                href: '/admin',
            },
        ],
    },
});

interface Estadisticas {
    estudiantes: number;
    facultades: number;
    solicitudes: number;
    colaboraciones: number;
    ayudas_confirmadas: number;
    cancelaciones: number;
    tasa_resolucion: number;
    puntos_generados: number;
    valoraciones: number;
    reputacion_promedio: number | null;
}

interface Grupo {
    nombre: string;
    total: number;
}

interface Estado extends Grupo {
    color: string;
}

const props = defineProps<{
    filtros: {
        desde: string | null;
        hasta: string | null;
    };
    estadisticas: Estadisticas;
    distribucion_estados: Estado[];
    categorias: Grupo[];
    facultades: Grupo[];
}>();

const desde = ref(props.filtros.desde || '');
const hasta = ref(props.filtros.hasta || '');
const procesando = ref(false);
const error = ref('');

const formatoNumero = new Intl.NumberFormat('es-EC');

function numero(valor: number): string {
    return formatoNumero.format(valor);
}

const tarjetas = computed(() => [
    {
        titulo: 'Estudiantes registrados',
        valor: numero(props.estadisticas.estudiantes),
        descripcion: 'Comunidad universitaria',
        icono: Users,
        color: 'text-blue-600',
        fondo: 'bg-blue-500/10',
    },
    {
        titulo: 'Facultades registradas',
        valor: numero(props.estadisticas.facultades),
        descripcion: 'Unidades académicas',
        icono: Building2,
        color: 'text-violet-600',
        fondo: 'bg-violet-500/10',
    },
    {
        titulo: 'Solicitudes SOS',
        valor: numero(props.estadisticas.solicitudes),
        descripcion: 'Solicitudes publicadas',
        icono: ClipboardList,
        color: 'text-[#7A1631] dark:text-rose-300',
        fondo: 'bg-rose-500/10',
    },
    {
        titulo: 'Colaboraciones',
        valor: numero(props.estadisticas.colaboraciones),
        descripcion: 'Ofertas de ayuda registradas',
        icono: HandHeart,
        color: 'text-sky-600',
        fondo: 'bg-sky-500/10',
    },
    {
        titulo: 'Ayudas confirmadas',
        valor: numero(props.estadisticas.ayudas_confirmadas),
        descripcion: 'Colaboraciones exitosas',
        icono: CheckCircle2,
        color: 'text-emerald-600',
        fondo: 'bg-emerald-500/10',
    },
    {
        titulo: 'Colaboraciones canceladas',
        valor: numero(props.estadisticas.cancelaciones),
        descripcion: 'Colaboraciones interrumpidas',
        icono: XCircle,
        color: 'text-red-600',
        fondo: 'bg-red-500/10',
    },
]);

const totalEstados = computed(() =>
    props.distribucion_estados.reduce(
        (total, estado) => total + estado.total,
        0,
    ),
);

const segmentos = computed(() => {
    let acumulado = 0;

    return props.distribucion_estados.map((estado) => {
        const porcentaje =
            totalEstados.value > 0
                ? (estado.total / totalEstados.value) * 100
                : 0;

        const segmento = {
            ...estado,
            porcentaje,
            desplazamiento: acumulado,
        };

        acumulado += porcentaje;

        return segmento;
    });
});

const grupos = computed(() => [
    {
        titulo: 'Solicitudes por categoría',
        descripcion: 'Tipos de ayuda más solicitados.',
        datos: props.categorias.map((categoria) => ({
            ...categoria,
            nombre:
                (
                    {
                        tecnologia: 'Tecnología',
                        prestamo: 'Préstamo',
                        academico: 'Ayuda académica',
                        companero: 'Buscar compañero',
                        otro: 'Otro',
                    } as Record<string, string>
                )[categoria.nombre] ??
                categoria.nombre.charAt(0).toUpperCase() +
                    categoria.nombre.slice(1),
        })),
        color: '#7A1631',
    },
    {
        titulo: 'Solicitudes por facultad',
        descripcion: 'Facultad actual de quien publicó el SOS.',
        datos: props.facultades,
        color: '#6366F1',
    },
]);

const periodo = computed(() => {
    if (!props.filtros.desde && !props.filtros.hasta) {
        return 'Todo el historial';
    }

    return `${props.filtros.desde || 'Inicio'} — ${
        props.filtros.hasta || 'Actualidad'
    }`;
});

function anchoBarra(total: number, datos: Grupo[]): string {
    const maximo = Math.max(1, ...datos.map((grupo) => grupo.total));

    return `${(total / maximo) * 100}%`;
}

function aplicarFiltros(): void {
    error.value = '';

    if (desde.value && hasta.value && desde.value > hasta.value) {
        error.value = 'La fecha final debe ser igual o posterior a la inicial.';

        return;
    }

    const parametros: Record<string, string> = {};

    if (desde.value) {
        parametros.desde = desde.value;
    }

    if (hasta.value) {
        parametros.hasta = hasta.value;
    }

    procesando.value = true;

    router.get('/admin', parametros, {
        preserveScroll: true,
        preserveState: true,
        replace: true,

        onError: (errores) => {
            error.value =
                errores.desde ||
                errores.hasta ||
                'No se pudieron aplicar los filtros.';
        },

        onFinish: () => {
            procesando.value = false;
        },
    });
}

function limpiarFiltros(): void {
    desde.value = '';
    hasta.value = '';

    aplicarFiltros();
}
</script>

<template>
    <Head title="Panel administrativo" />

    <main class="mx-auto w-full max-w-7xl min-w-0 space-y-6 p-4 sm:p-6 lg:p-8">
        <!-- ENCABEZADO -->
        <section
            class="overflow-hidden rounded-3xl bg-gradient-to-br from-[#7A1631] to-[#4B0C20] p-6 text-white sm:p-8"
        >
            <div class="flex flex-wrap items-center gap-2">
                <Building2 class="size-4" />

                <span
                    class="text-xs font-semibold tracking-widest text-rose-100 uppercase"
                >
                    CampusSOS · Administración
                </span>
            </div>

            <h1 class="mt-4 text-2xl font-bold tracking-tight sm:text-4xl">
                Panel administrativo
            </h1>

            <p
                class="mt-3 max-w-2xl text-sm leading-relaxed text-rose-100 sm:text-base"
            >
                Monitorea la participación estudiantil, las solicitudes de ayuda
                y el impacto de las colaboraciones en la comunidad
                universitaria.
            </p>

            <div class="mt-6 flex flex-wrap gap-3">
                <Link
                    href="/admin/estudiantes"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-[#7A1631] transition hover:bg-rose-50"
                >
                    <Users class="size-4" />
                    Gestionar estudiantes
                </Link>

                <Link
                    href="/admin/facultades"
                    class="inline-flex items-center gap-2 rounded-xl border border-white/30 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10"
                >
                    <Building2 class="size-4" />
                    Gestionar facultades
                </Link>
            </div>
        </section>

        <!-- FILTROS -->
        <section class="rounded-2xl border bg-card p-5">
            <div class="mb-4 flex items-center gap-3">
                <div class="rounded-xl bg-rose-500/10 p-3">
                    <CalendarDays
                        class="size-5 text-[#7A1631] dark:text-rose-300"
                    />
                </div>

                <div>
                    <h2 class="font-bold">Período de análisis</h2>

                    <p class="text-xs text-muted-foreground">
                        {{ periodo }}
                    </p>
                </div>
            </div>

            <form
                class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2 xl:grid-cols-4"
                @submit.prevent="aplicarFiltros"
            >
                <div class="min-w-0">
                    <label for="desde" class="mb-2 block text-sm font-medium">
                        Desde
                    </label>

                    <input
                        id="desde"
                        v-model="desde"
                        type="date"
                        :max="hasta || undefined"
                        class="h-11 w-full min-w-0 rounded-xl border bg-background px-3 text-sm text-foreground outline-none focus:border-[#7A1631] dark:[color-scheme:dark]"
                    />
                </div>

                <div class="min-w-0">
                    <label for="hasta" class="mb-2 block text-sm font-medium">
                        Hasta
                    </label>

                    <input
                        id="hasta"
                        v-model="hasta"
                        type="date"
                        :min="desde || undefined"
                        class="h-11 w-full min-w-0 rounded-xl border bg-background px-3 text-sm text-foreground outline-none focus:border-[#7A1631] dark:[color-scheme:dark]"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="procesando"
                    class="h-11 rounded-xl bg-[#7A1631] px-4 text-sm font-semibold text-white transition hover:bg-[#5E1025] disabled:opacity-50"
                >
                    {{ procesando ? 'Consultando...' : 'Aplicar filtros' }}
                </button>

                <button
                    type="button"
                    :disabled="procesando"
                    class="h-11 rounded-xl border px-4 text-sm font-semibold transition hover:bg-muted disabled:opacity-50"
                    @click="limpiarFiltros"
                >
                    Limpiar filtros
                </button>
            </form>

            <p
                v-if="error"
                role="alert"
                class="mt-3 text-sm text-red-600 dark:text-red-400"
            >
                {{ error }}
            </p>

            <p class="mt-4 text-xs leading-relaxed text-muted-foreground">
                El período se aplica a la fecha de publicación de los SOS. Los
                totales de estudiantes y facultades corresponden al registro
                general.
            </p>
        </section>

        <!-- INDICADORES PRINCIPALES -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="tarjeta in tarjetas"
                :key="tarjeta.titulo"
                class="min-w-0 rounded-2xl border bg-card p-5 transition hover:shadow-sm"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-muted-foreground">
                            {{ tarjeta.titulo }}
                        </p>

                        <p class="mt-3 text-3xl font-bold tracking-tight">
                            {{ tarjeta.valor }}
                        </p>
                    </div>

                    <div class="shrink-0 rounded-xl p-3" :class="tarjeta.fondo">
                        <component
                            :is="tarjeta.icono"
                            class="size-5"
                            :class="tarjeta.color"
                        />
                    </div>
                </div>

                <p class="mt-4 text-xs text-muted-foreground">
                    {{ tarjeta.descripcion }}
                </p>
            </article>
        </section>

        <!-- IMPACTO DE LA PLATAFORMA -->
        <section class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <article class="rounded-2xl bg-[#7A1631] p-6 text-white">
                <p class="text-sm font-medium text-rose-100">
                    Tasa de resolución
                </p>

                <p class="mt-3 text-4xl font-bold">
                    {{ estadisticas.tasa_resolucion.toFixed(1) }}%
                </p>

                <div
                    class="mt-5 h-2.5 overflow-hidden rounded-full bg-white/20"
                >
                    <div
                        class="h-full rounded-full bg-white transition-all"
                        :style="{
                            width: `${estadisticas.tasa_resolucion}%`,
                        }"
                    />
                </div>

                <p class="mt-4 text-xs leading-relaxed text-rose-100">
                    Porcentaje de solicitudes publicadas que finalizaron con
                    ayuda confirmada.
                </p>
            </article>

            <article class="rounded-2xl border bg-card p-6">
                <div class="flex items-center gap-2 text-amber-600">
                    <Star class="size-5 fill-amber-400" />

                    <p class="text-sm font-semibold">Reputación general</p>
                </div>

                <p class="mt-4 text-3xl font-bold">
                    {{
                        estadisticas.reputacion_promedio !== null
                            ? `${estadisticas.reputacion_promedio.toFixed(2)}/5`
                            : 'Sin datos'
                    }}
                </p>

                <p class="mt-3 text-sm text-muted-foreground">
                    {{ numero(estadisticas.valoraciones) }}
                    {{
                        estadisticas.valoraciones === 1
                            ? 'valoración recibida'
                            : 'valoraciones recibidas'
                    }}
                </p>

                <p class="mt-3 text-xs text-muted-foreground">
                    Promedio de las valoraciones publicadas.
                </p>
            </article>

            <article class="rounded-2xl border bg-card p-6">
                <div class="flex items-center gap-2 text-emerald-600">
                    <HandHeart class="size-5" />

                    <p class="text-sm font-semibold">Puntos de colaboración</p>
                </div>

                <p class="mt-4 text-4xl font-bold">
                    {{ numero(estadisticas.puntos_generados) }}
                </p>

                <p class="mt-3 text-sm text-muted-foreground">
                    Puntos generados por ayudas confirmadas.
                </p>

                <p class="mt-3 text-xs text-muted-foreground">
                    Cada ayuda confirmada genera 10 puntos.
                </p>
            </article>
        </section>

        <!-- GRÁFICO CIRCULAR -->
        <section class="rounded-2xl border bg-card p-5 sm:p-6">
            <h2 class="text-lg font-bold">Distribución de solicitudes</h2>

            <p class="mt-1 text-sm text-muted-foreground">
                Estado actual de las solicitudes publicadas.
            </p>

            <div
                class="mt-6 grid grid-cols-1 items-center gap-8 md:grid-cols-2"
            >
                <div class="mx-auto w-full max-w-64">
                    <svg
                        viewBox="0 0 120 120"
                        class="w-full"
                        role="img"
                        aria-label="Gráfico circular de estados de solicitudes"
                    >
                        <circle
                            cx="60"
                            cy="60"
                            r="45"
                            fill="none"
                            stroke="currentColor"
                            stroke-opacity="0.08"
                            stroke-width="16"
                        />

                        <circle
                            v-for="segmento in segmentos"
                            :key="segmento.nombre"
                            cx="60"
                            cy="60"
                            r="45"
                            pathLength="100"
                            fill="none"
                            :stroke="segmento.color"
                            stroke-width="16"
                            :stroke-dasharray="`${segmento.porcentaje} ${100 - segmento.porcentaje}`"
                            :stroke-dashoffset="-segmento.desplazamiento"
                            transform="rotate(-90 60 60)"
                        />

                        <text
                            x="60"
                            y="60"
                            text-anchor="middle"
                            font-size="21"
                            font-weight="bold"
                            fill="currentColor"
                        >
                            {{ numero(totalEstados) }}
                        </text>

                        <text
                            x="60"
                            y="74"
                            text-anchor="middle"
                            font-size="8"
                            fill="currentColor"
                            opacity="0.65"
                        >
                            Solicitudes SOS
                        </text>
                    </svg>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="segmento in segmentos"
                        :key="segmento.nombre"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-3"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="size-3 shrink-0 rounded-full"
                                :style="{
                                    backgroundColor: segmento.color,
                                }"
                            />

                            <span class="text-sm font-medium">
                                {{ segmento.nombre }}
                            </span>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="text-xs text-muted-foreground">
                                {{ segmento.porcentaje.toFixed(1) }}%
                            </span>

                            <span class="min-w-8 text-right text-sm font-bold">
                                {{ numero(segmento.total) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- GRÁFICOS DE BARRAS -->
        <section class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            <article
                v-for="grupo in grupos"
                :key="grupo.titulo"
                class="min-w-0 rounded-2xl border bg-card p-5 sm:p-6"
            >
                <h2 class="text-lg font-bold">
                    {{ grupo.titulo }}
                </h2>

                <p class="mt-1 text-sm text-muted-foreground">
                    {{ grupo.descripcion }}
                </p>

                <div
                    v-if="grupo.datos.length === 0"
                    class="mt-6 rounded-xl border border-dashed p-8 text-center"
                >
                    <ClipboardList
                        class="mx-auto size-8 text-muted-foreground"
                    />

                    <p class="mt-3 text-sm font-medium">
                        No hay datos disponibles
                    </p>

                    <p class="mt-1 text-xs text-muted-foreground">
                        Prueba con otro rango de fechas.
                    </p>
                </div>

                <div v-else class="mt-6 space-y-5">
                    <div
                        v-for="fila in grupo.datos"
                        :key="fila.nombre"
                        class="min-w-0"
                    >
                        <div
                            class="mb-2 flex items-start justify-between gap-3"
                        >
                            <span
                                class="min-w-0 text-sm font-medium [overflow-wrap:anywhere]"
                            >
                                {{ fila.nombre }}
                            </span>

                            <span class="shrink-0 text-sm font-bold">
                                {{ numero(fila.total) }}
                            </span>
                        </div>

                        <div class="h-3 overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full transition-all"
                                :style="{
                                    width: anchoBarra(fila.total, grupo.datos),
                                    backgroundColor: grupo.color,
                                }"
                            />
                        </div>
                    </div>
                </div>
            </article>
        </section>

        <!-- INFORMACIÓN DEL PANEL -->
        <section class="rounded-2xl border bg-muted/30 p-5">
            <p class="text-sm font-semibold">Información del panel</p>

            <p class="mt-2 text-xs leading-relaxed text-muted-foreground">
                Las estadísticas se calculan a partir de los registros
                almacenados en CampusSOS. El panel presenta información agregada
                y no expone mensajes privados ni comentarios individuales de los
                estudiantes.
            </p>
        </section>
    </main>
</template>
