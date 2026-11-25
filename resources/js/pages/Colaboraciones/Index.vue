<script setup lang="ts">
import ValoracionAyuda from '@/components/ValoracionAyuda.vue';
import { Link, router } from '@inertiajs/vue3';
import CancelarColaboracion from '@/components/CancelarColaboracion.vue';
import { computed, ref } from 'vue';

import {
    HandHeart,
    Clock,
    CheckCircle2,
    UserRound,
    MapPin,
    Search,
    CalendarDays,
    CircleCheck,
    XCircle,
    ArrowRight,
} from '@lucide/vue';

type EstadoColaboracion =
    | 'pendiente'
    | 'aceptada'
    | 'en_proceso'
    | 'rechazada'
    | 'completada'
    | 'confirmada'
    | 'cancelada';

interface Solicitud {
    id: number;
    titulo: string;
    descripcion: string;
    categoria: string;
    ubicacion: string;
    urgencia: 'baja' | 'media' | 'alta';
    estado: string;
    estado_temporal: 'programada' | 'activa' | 'expirada';
    autor: string | null;
    inicia_en: string | null;
    expira_en: string | null;
}

interface Colaboracion {
    valoracion: {
        puntuacion: number;
        comentario: string | null;
    } | null;
    id: number;
    estado: EstadoColaboracion;
    mensaje: string | null;
    created_at: string | null;
    aceptada_en: string | null;
    completada_en: string | null;
    confirmada_en: string | null;
    cancelada_en: string | null;
    motivo_cancelacion: string | null;
    cancelada_por: 'solicitante' | 'colaborador' | null;
    solicitud: Solicitud;
}

const props = defineProps<{
    colaboraciones: Colaboracion[];
}>();

const busqueda = ref('');
const filtroEstado = ref('');
const procesando = ref<number | null>(null);
const errores = ref<Record<number, string>>({});

const estadisticas = computed(() => ({
    total: props.colaboraciones.length,

    pendientes: props.colaboraciones.filter((c) => c.estado === 'pendiente')
        .length,

    aceptadas: props.colaboraciones.filter((c) =>
        ['aceptada', 'en_proceso'].includes(c.estado),
    ).length,

    completadas: props.colaboraciones.filter((c) => c.estado === 'completada')
        .length,

    confirmadas: props.colaboraciones.filter((c) => c.estado === 'confirmada')
        .length,

    canceladas: props.colaboraciones.filter((c) => c.estado === 'cancelada')
        .length,
}));

const colaboracionesFiltradas = computed(() => {
    const texto = busqueda.value.trim().toLowerCase();

    return props.colaboraciones.filter((colaboracion) => {
        const solicitud = colaboracion.solicitud;

        const contenido = `
            ${solicitud.titulo}
            ${solicitud.descripcion}
            ${solicitud.categoria}
            ${solicitud.ubicacion}
            ${solicitud.autor || ''}
        `.toLowerCase();

        const coincideBusqueda = contenido.includes(texto);

        const coincideEstado =
            !filtroEstado.value ||
            colaboracion.estado === filtroEstado.value ||
            (filtroEstado.value === 'aceptada' &&
                colaboracion.estado === 'en_proceso');

        return coincideBusqueda && coincideEstado;
    });
});

const formatearFecha = (fecha: string | null) => {
    if (!fecha) {
        return 'Sin fecha';
    }

    return new Intl.DateTimeFormat('es-EC', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(fecha));
};

const formatearEstado = (estado: string) => {
    return estado.replace(/_/g, ' ');
};

const clasesEstado = (estado: EstadoColaboracion) => {
    switch (estado) {
        case 'pendiente':
            return 'bg-yellow-100 text-yellow-700';

        case 'aceptada':
        case 'en_proceso':
            return 'bg-blue-100 text-blue-700';

        case 'completada':
            return 'bg-purple-100 text-purple-700';

        case 'confirmada':
            return 'bg-green-100 text-green-700';

        case 'cancelada':
            return 'bg-red-100 text-red-700';

        case 'rechazada':
            return 'bg-gray-100 text-gray-600';
    }
};

const clasesUrgencia = (urgencia: string) => {
    switch (urgencia) {
        case 'alta':
            return 'bg-red-100 text-red-700';

        case 'media':
            return 'bg-yellow-100 text-yellow-700';

        default:
            return 'bg-green-100 text-green-700';
    }
};

const completarColaboracion = (id: number) => {
    if (procesando.value !== null) {
        return;
    }

    const confirmar = window.confirm(
        '¿Confirmas que ya realizaste la ayuda? El solicitante deberá verificarla antes de que recibas los puntos.',
    );

    if (!confirmar) {
        return;
    }

    delete errores.value[id];
    procesando.value = id;

    router.patch(
        `/colaboraciones/${id}/completar`,
        {},
        {
            preserveScroll: true,

            onError: (errors) => {
                errores.value[id] =
                    errors.colaboracion ||
                    'No se pudo completar la colaboración.';
            },

            onFinish: () => {
                procesando.value = null;
            },
        },
    );
};
</script>

<template>
    <main class="min-h-screen bg-[#F8F5F3] p-4 md:p-8">
        <!-- ENCABEZADO -->
        <section
            class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
            <div>
                <p
                    class="mb-2 text-xs font-bold tracking-widest text-[#7A1631] uppercase"
                >
                    CampusSOS
                </p>

                <h1 class="text-2xl font-bold text-[#30171E] md:text-3xl">
                    Mis colaboraciones
                </h1>

                <p class="mt-2 text-sm text-[#6F6266]">
                    Gestiona las ayudas que has ofrecido a la comunidad
                    universitaria y consulta su progreso.
                </p>
            </div>

            <Link
                href="/explorar"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7A1631] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#5E1025]"
            >
                <Search class="size-4" />
                Explorar SOS
            </Link>
        </section>

        <!-- ESTADÍSTICAS -->
        <section
            class="mb-8 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6"
        >
            <!-- TOTAL -->
            <div
                class="rounded-2xl border border-[#E8DFE1] bg-white p-4 shadow-sm"
            >
                <div
                    class="mb-3 flex size-10 items-center justify-center rounded-xl bg-[#F4E8EC] text-[#7A1631]"
                >
                    <HandHeart class="size-5" />
                </div>

                <p class="text-xs font-medium text-[#6F6266]">
                    Total de ayudas
                </p>

                <p class="mt-1 text-2xl font-bold text-[#30171E]">
                    {{ estadisticas.total }}
                </p>
            </div>

            <!-- PENDIENTES -->
            <div
                class="rounded-2xl border border-[#E8DFE1] bg-white p-4 shadow-sm"
            >
                <div
                    class="mb-3 flex size-10 items-center justify-center rounded-xl bg-yellow-100 text-yellow-700"
                >
                    <Clock class="size-5" />
                </div>

                <p class="text-xs font-medium text-[#6F6266]">Pendientes</p>

                <p class="mt-1 text-2xl font-bold text-[#30171E]">
                    {{ estadisticas.pendientes }}
                </p>
            </div>

            <!-- ACEPTADAS -->
            <div
                class="rounded-2xl border border-[#E8DFE1] bg-white p-4 shadow-sm"
            >
                <div
                    class="mb-3 flex size-10 items-center justify-center rounded-xl bg-blue-100 text-blue-700"
                >
                    <CheckCircle2 class="size-5" />
                </div>

                <p class="text-xs font-medium text-[#6F6266]">Aceptadas</p>

                <p class="mt-1 text-2xl font-bold text-[#30171E]">
                    {{ estadisticas.aceptadas }}
                </p>
            </div>

            <!-- COMPLETADAS -->
            <div
                class="rounded-2xl border border-[#E8DFE1] bg-white p-4 shadow-sm"
            >
                <div
                    class="mb-3 flex size-10 items-center justify-center rounded-xl bg-purple-100 text-purple-700"
                >
                    <CircleCheck class="size-5" />
                </div>

                <p class="text-xs font-medium text-[#6F6266]">Completadas</p>

                <p class="mt-1 text-2xl font-bold text-[#30171E]">
                    {{ estadisticas.completadas }}
                </p>
            </div>

            <!-- CONFIRMADAS -->
            <div
                class="rounded-2xl border border-[#E8DFE1] bg-white p-4 shadow-sm"
            >
                <div
                    class="mb-3 flex size-10 items-center justify-center rounded-xl bg-green-100 text-green-700"
                >
                    <CheckCircle2 class="size-5" />
                </div>

                <p class="text-xs font-medium text-[#6F6266]">Confirmadas</p>

                <p class="mt-1 text-2xl font-bold text-[#30171E]">
                    {{ estadisticas.confirmadas }}
                </p>
            </div>
            <!-- CANCELADAS -->
            <div
                class="rounded-2xl border border-[#E8DFE1] bg-white p-4 shadow-sm"
            >
                <div
                    class="mb-3 flex size-10 items-center justify-center rounded-xl bg-red-100 text-red-700"
                >
                    <XCircle class="size-5" />
                </div>

                <p class="text-xs font-medium text-[#6F6266]">Canceladas</p>

                <p class="mt-1 text-2xl font-bold text-[#30171E]">
                    {{ estadisticas.canceladas }}
                </p>
            </div>
        </section>

        <!-- FILTROS -->
        <section
            v-if="colaboraciones.length > 0"
            class="mb-6 rounded-2xl border border-[#E8DFE1] bg-white p-4 shadow-sm"
        >
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="relative">
                    <Search
                        class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-[#7A1631]"
                    />

                    <input
                        v-model="busqueda"
                        type="text"
                        placeholder="Buscar colaboraciones..."
                        class="w-full rounded-xl border border-[#E8DFE1] bg-white py-3 pr-4 pl-10 text-sm text-[#30171E] placeholder:text-[#6F6266] focus:border-[#7A1631] focus:outline-none"
                    />
                </div>

                <select
                    v-model="filtroEstado"
                    class="w-full rounded-xl border border-[#E8DFE1] bg-white px-4 py-3 text-sm text-[#30171E] focus:border-[#7A1631] focus:outline-none"
                    style="color-scheme: light"
                >
                    <option value="">Todos los estados</option>
                    <option value="pendiente">Pendientes</option>
                    <option value="aceptada">Aceptadas</option>
                    <option value="completada">Completadas</option>
                    <option value="confirmada">Confirmadas</option>
                    <option value="rechazada">Rechazadas</option>
                    <option value="cancelada">Canceladas</option>
                </select>
            </div>
        </section>

        <!-- SIN COLABORACIONES -->
        <section
            v-if="colaboraciones.length === 0"
            class="rounded-2xl border border-[#E8DFE1] bg-white p-10 text-center shadow-sm"
        >
            <div
                class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-[#F4E8EC] text-[#7A1631]"
            >
                <HandHeart class="size-7" />
            </div>

            <h2 class="text-lg font-bold text-[#30171E]">
                Aún no tienes colaboraciones
            </h2>

            <p class="mt-2 text-sm text-[#6F6266]">
                Explora las solicitudes de otros estudiantes y ofrece ayuda
                cuando puedas colaborar.
            </p>

            <Link
                href="/explorar"
                class="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#7A1631] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#5E1025]"
            >
                Explorar solicitudes
                <ArrowRight class="size-4" />
            </Link>
        </section>

        <!-- SIN RESULTADOS -->
        <section
            v-else-if="colaboracionesFiltradas.length === 0"
            class="rounded-2xl border border-[#E8DFE1] bg-white p-8 text-center"
        >
            <Search class="mx-auto mb-3 size-8 text-[#7A1631]" />

            <p class="font-semibold text-[#30171E]">
                No encontramos colaboraciones
            </p>

            <p class="mt-2 text-sm text-[#6F6266]">
                Intenta cambiar los filtros de búsqueda.
            </p>

            <button
                type="button"
                class="mt-4 rounded-lg bg-[#F4E8EC] px-4 py-2 text-sm font-semibold text-[#7A1631]"
                @click="
                    busqueda = '';
                    filtroEstado = '';
                "
            >
                Limpiar filtros
            </button>
        </section>

        <!-- LISTADO -->
        <section
            v-else
            class="grid grid-cols-1 items-start gap-5 lg:grid-cols-2"
        >
            <article
                v-for="colaboracion in colaboracionesFiltradas"
                :key="colaboracion.id"
                class="rounded-2xl border border-[#E8DFE1] bg-white p-5 shadow-sm transition hover:shadow-md"
            >
                <!-- ESTADOS -->
                <div class="mb-4 flex flex-wrap gap-2">
                    <span
                        class="rounded-full px-3 py-1 text-xs font-semibold capitalize"
                        :class="clasesEstado(colaboracion.estado)"
                    >
                        {{ formatearEstado(colaboracion.estado) }}
                    </span>

                    <span
                        class="rounded-full px-3 py-1 text-xs font-semibold"
                        :class="clasesUrgencia(colaboracion.solicitud.urgencia)"
                    >
                        Urgencia {{ colaboracion.solicitud.urgencia }}
                    </span>
                </div>

                <!-- SOLICITUD -->
                <h2 class="text-lg font-bold text-[#30171E]">
                    {{ colaboracion.solicitud.titulo }}
                </h2>

                <p class="mt-1 text-xs font-semibold text-[#7A1631]">
                    {{ colaboracion.solicitud.categoria }}
                </p>

                <p class="mt-3 mb-5 text-sm leading-relaxed text-[#6F6266]">
                    {{ colaboracion.solicitud.descripcion }}
                </p>

                <!-- INFORMACIÓN -->
                <div class="mb-5 space-y-3 border-t border-[#E8DFE1] pt-4">
                    <div class="flex items-center gap-2 text-sm text-[#6F6266]">
                        <UserRound class="size-4 shrink-0 text-[#7A1631]" />

                        <span>
                            Solicitante:
                            {{ colaboracion.solicitud.autor || 'Estudiante' }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2 text-sm text-[#6F6266]">
                        <MapPin class="size-4 shrink-0 text-[#7A1631]" />

                        <span>
                            {{ colaboracion.solicitud.ubicacion }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2 text-sm text-[#6F6266]">
                        <CalendarDays class="size-4 shrink-0 text-[#7A1631]" />

                        <span>
                            Oferta enviada:
                            {{ formatearFecha(colaboracion.created_at) }}
                        </span>
                    </div>

                    <div
                        v-if="colaboracion.aceptada_en"
                        class="flex items-center gap-2 text-sm text-[#6F6266]"
                    >
                        <CheckCircle2 class="size-4 shrink-0 text-[#7A1631]" />

                        <span>
                            Aceptada:
                            {{ formatearFecha(colaboracion.aceptada_en) }}
                        </span>
                    </div>

                    <div
                        v-if="colaboracion.completada_en"
                        class="flex items-center gap-2 text-sm text-[#6F6266]"
                    >
                        <CircleCheck class="size-4 shrink-0 text-[#7A1631]" />

                        <span>
                            Completada:
                            {{ formatearFecha(colaboracion.completada_en) }}
                        </span>
                    </div>

                    <div
                        v-if="colaboracion.confirmada_en"
                        class="flex items-center gap-2 text-sm text-[#6F6266]"
                    >
                        <CheckCircle2 class="size-4 shrink-0 text-green-600" />

                        <span>
                            Confirmada:
                            {{ formatearFecha(colaboracion.confirmada_en) }}
                        </span>
                    </div>
                </div>

                <!-- MENSAJE ENVIADO -->
                <div
                    class="mb-4 rounded-xl border border-[#E8DFE1] bg-[#F8F5F3] p-4"
                >
                    <p class="mb-1 text-xs font-bold text-[#7A1631]">
                        Tu mensaje
                    </p>

                    <p
                        class="text-sm break-words whitespace-pre-wrap text-[#6F6266]"
                    >
                        {{ colaboracion.mensaje || 'Sin mensaje adicional.' }}
                    </p>
                </div>

                <!-- PENDIENTE -->
                <div
                    v-if="colaboracion.estado === 'pendiente'"
                    class="rounded-xl border border-yellow-200 bg-yellow-50 p-4"
                >
                    <p
                        class="flex items-center gap-2 text-sm font-semibold text-yellow-700"
                    >
                        <Clock class="size-4 shrink-0" />

                        {{
                            colaboracion.solicitud.estado_temporal ===
                            'expirada'
                                ? 'Solicitud expirada'
                                : 'Esperando respuesta'
                        }}
                    </p>

                    <p class="mt-2 text-xs leading-relaxed text-yellow-700">
                        {{
                            colaboracion.solicitud.estado_temporal ===
                            'expirada'
                                ? 'La solicitud expiró antes de que tu oferta fuera aceptada.'
                                : 'El propietario todavía no ha seleccionado una oferta de ayuda.'
                        }}
                    </p>
                </div>

                <!-- ACEPTADA -->
                <div
                    v-if="
                        ['aceptada', 'en_proceso'].includes(colaboracion.estado)
                    "
                    class="space-y-4"
                >
                    <div
                        class="rounded-xl border border-blue-200 bg-blue-50 p-4"
                    >
                        <p
                            class="flex items-center gap-2 text-sm font-semibold text-blue-700"
                        >
                            <CheckCircle2 class="size-4 shrink-0" />
                            Tu ayuda fue aceptada
                        </p>

                        <p class="mt-2 text-xs leading-relaxed text-blue-700">
                            El solicitante ha seleccionado tu ofrecimiento.
                            Cuando hayas realizado la ayuda, márcala como
                            completada.
                        </p>
                    </div>

                    <button
                        type="button"
                        :disabled="procesando !== null"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#7A1631] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#5E1025] disabled:cursor-not-allowed disabled:opacity-60"
                        @click="completarColaboracion(colaboracion.id)"
                    >
                        <CheckCircle2 class="size-4" />

                        {{
                            procesando === colaboracion.id
                                ? 'Procesando...'
                                : 'Marcar como completada'
                        }}
                    </button>
                </div>

                <Link
                    v-if="
                        [
                            'aceptada',
                            'en_proceso',
                            'completada',
                            'confirmada',
                            'cancelada',
                        ].includes(colaboracion.estado)
                    "
                    :href="`/colaboraciones/${colaboracion.id}/mensajes`"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-[#7A1631]/25 px-4 py-2.5 text-sm font-semibold text-[#7A1631] transition hover:bg-[#7A1631]/5 sm:w-auto dark:text-rose-300"
                >
                    Abrir conversación
                </Link>

                <CancelarColaboracion
                    v-if="
                        ['aceptada', 'en_proceso'].includes(
                            colaboracion.estado,
                        ) && colaboracion.solicitud.estado === 'en_proceso'
                    "
                    :colaboracion-id="colaboracion.id"
                    :titulo="colaboracion.solicitud.titulo"
                    :disabled="procesando !== null"
                    class="mt-3"
                />

                <div
                    v-if="colaboracion.estado === 'cancelada'"
                    class="mt-3 space-y-3 rounded-xl border border-red-200 bg-red-50 p-4"
                >
                    <p
                        class="flex items-center gap-2 text-sm font-semibold text-red-700"
                    >
                        <XCircle class="size-4 shrink-0" />
                        Colaboración cancelada
                    </p>

                    <div class="space-y-1 text-xs text-red-800">
                        <p>
                            <strong>Cancelada por:</strong>
                            {{
                                colaboracion.cancelada_por === 'solicitante'
                                    ? 'Solicitante'
                                    : colaboracion.cancelada_por ===
                                        'colaborador'
                                      ? 'Colaborador'
                                      : 'No disponible'
                            }}
                        </p>

                        <p>
                            <strong>Fecha:</strong>
                            {{ formatearFecha(colaboracion.cancelada_en) }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-red-100 bg-white p-3">
                        <p class="mb-1 text-xs font-semibold text-red-700">
                            Motivo de cancelación
                        </p>

                        <p
                            class="text-sm break-words whitespace-pre-wrap text-[#6F6266]"
                        >
                            {{
                                colaboracion.motivo_cancelacion ||
                                'Sin motivo registrado.'
                            }}
                        </p>
                    </div>

                    <p class="text-xs text-red-700">
                        Esta colaboración permanece en el historial y no genera
                        puntos.
                    </p>
                </div>

                <!-- COMPLETADA -->
                <div
                    v-if="colaboracion.estado === 'completada'"
                    class="rounded-xl border border-purple-200 bg-purple-50 p-4"
                >
                    <p
                        class="flex items-center gap-2 text-sm font-semibold text-purple-700"
                    >
                        <CircleCheck class="size-4 shrink-0" />
                        Esperando confirmación
                    </p>

                    <p class="mt-2 text-xs leading-relaxed text-purple-700">
                        Has marcado la ayuda como completada. El solicitante
                        deberá confirmar que recibió la ayuda.
                    </p>
                </div>

                <!-- CONFIRMADA -->
                <div
                    v-if="colaboracion.estado === 'confirmada'"
                    class="rounded-xl border border-green-200 bg-green-50 p-4"
                >
                    <p
                        class="flex items-center gap-2 text-sm font-semibold text-green-700"
                    >
                        <CheckCircle2 class="size-4 shrink-0" />
                        Colaboración confirmada
                    </p>

                    <p class="mt-2 text-xs leading-relaxed text-green-700">
                        El solicitante ha confirmado tu ayuda. Gracias por
                        contribuir a la comunidad universitaria.
                    </p>
                </div>

                <!-- RECHAZADA -->
                <div
                    v-if="colaboracion.estado === 'rechazada'"
                    class="rounded-xl border border-gray-200 bg-gray-50 p-4"
                >
                    <p
                        class="flex items-center gap-2 text-sm font-semibold text-gray-600"
                    >
                        <XCircle class="size-4 shrink-0" />
                        Oferta no seleccionada
                    </p>

                    <p class="mt-2 text-xs leading-relaxed text-gray-600">
                        El propietario seleccionó otra oferta. Puedes seguir
                        colaborando con otros estudiantes.
                    </p>
                </div>

                <ValoracionAyuda
                    v-if="colaboracion.estado === 'confirmada'"
                    :colaboracion-id="colaboracion.id"
                    :valoracion="colaboracion.valoracion"
                    mostrar-valoracion
                />

                <!-- ERRORES -->
                <p
                    v-if="errores[colaboracion.id]"
                    class="mt-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
                >
                    {{ errores[colaboracion.id] }}
                </p>
            </article>
        </section>
    </main>
</template>
