<script setup lang="ts">
import ValoracionAyuda from '@/components/ValoracionAyuda.vue';
import { Link, router } from '@inertiajs/vue3';
import CancelarColaboracion from '@/components/CancelarColaboracion.vue';
import { ref } from 'vue';
import {
    CalendarDays,
    Clock,
    MapPin,
    Pencil,
    Plus,
    Trash2,
    HandHeart,
    UserRound,
    CheckCircle2,
    XCircle,
} from '@lucide/vue';

interface Colaboracion {
    valoracion: {
        puntuacion: number;
        comentario: string | null;
    } | null;
    reputacion_promedio: number | null;
    reputacion_total: number;
    id: number;
    colaborador_id: number;
    nombre: string | null;
    mensaje: string | null;
    estado:
        | 'pendiente'
        | 'aceptada'
        | 'en_proceso'
        | 'rechazada'
        | 'completada'
        | 'confirmada'
        | 'cancelada';
    aceptada_en: string | null;
    completada_en: string | null;
    confirmada_en: string | null;
    cancelada_en: string | null;
    motivo_cancelacion: string | null;
    cancelada_por: 'solicitante' | 'colaborador' | null;
    created_at: string | null;
}

interface Solicitud {
    id: number;
    titulo: string;
    descripcion: string;
    categoria: string;
    ubicacion: string;
    urgencia: 'baja' | 'media' | 'alta';
    estado: string;
    inicia_en: string | null;
    expira_en: string | null;
    estado_temporal: 'programada' | 'activa' | 'expirada';
    puede_eliminar: boolean;
    colaboraciones: Colaboracion[];
}

defineProps<{
    solicitudes: Solicitud[];
}>();

const procesando = ref<number | null>(null);
const errores = ref<Record<number, string>>({});

const formatearFecha = (fecha: string | null) => {
    if (!fecha) {
        return 'Sin fecha';
    }

    return new Intl.DateTimeFormat('es-EC', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(fecha));
};

const estadoVisible = (solicitud: Solicitud) => {
    if (solicitud.estado !== 'activa') {
        return solicitud.estado;
    }

    return solicitud.estado_temporal;
};

const formatearEstado = (estado: string) => {
    return estado.replace(/_/g, ' ');
};

const eliminarSolicitud = (id: number) => {
    const confirmar = window.confirm(
        '¿Estás seguro de que deseas eliminar esta solicitud?',
    );

    if (!confirmar) {
        return;
    }

    router.delete(`/solicitudes/${id}`, {
        preserveScroll: true,
    });
};

const aceptarColaboracion = (id: number) => {
    if (procesando.value !== null) {
        return;
    }

    const confirmar = window.confirm(
        '¿Estás seguro de que deseas aceptar esta ayuda? Las demás ofertas serán rechazadas.',
    );

    if (!confirmar) {
        return;
    }

    delete errores.value[id];
    procesando.value = id;

    router.patch(
        `/colaboraciones/${id}/aceptar`,
        {},
        {
            preserveScroll: true,

            onError: (errors) => {
                errores.value[id] =
                    errors.colaboracion ||
                    'No se pudo aceptar la colaboración.';
            },

            onFinish: () => {
                procesando.value = null;
            },
        },
    );
};

const confirmarColaboracion = (id: number) => {
    if (procesando.value !== null) {
        return;
    }

    const confirmar = window.confirm(
        '¿Confirmas que recibiste la ayuda de este estudiante?',
    );

    if (!confirmar) {
        return;
    }

    delete errores.value[id];
    procesando.value = id;

    router.patch(
        `/colaboraciones/${id}/confirmar`,
        {},
        {
            preserveScroll: true,

            onError: (errors) => {
                errores.value[id] =
                    errors.colaboracion ||
                    'No se pudo confirmar la colaboración.';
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
                    Mis SOS
                </h1>

                <p class="mt-2 text-sm text-[#6F6266]">
                    Administra tus solicitudes y las ofertas de ayuda recibidas
                    de la comunidad universitaria.
                </p>
            </div>

            <Link
                href="/solicitudes/create"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7A1631] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#5E1025]"
            >
                <Plus class="size-4" />
                Publicar SOS
            </Link>
        </section>

        <!-- SIN SOLICITUDES -->
        <section
            v-if="solicitudes.length === 0"
            class="rounded-2xl border border-[#E8DFE1] bg-white p-10 text-center shadow-sm"
        >
            <div
                class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-[#F4E8EC] text-[#7A1631]"
            >
                <Plus class="size-6" />
            </div>

            <h2 class="text-lg font-bold text-[#30171E]">
                Aún no tienes solicitudes
            </h2>

            <p class="mt-2 text-sm text-[#6F6266]">
                Publica tu primer SOS para solicitar ayuda a la comunidad.
            </p>

            <Link
                href="/solicitudes/create"
                class="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#7A1631] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#5E1025]"
            >
                <Plus class="size-4" />
                Crear solicitud
            </Link>
        </section>

        <!-- LISTADO DE SOLICITUDES -->
        <section
            v-else
            class="grid grid-cols-1 items-start gap-5 lg:grid-cols-2"
        >
            <article
                v-for="solicitud in solicitudes"
                :key="solicitud.id"
                class="rounded-2xl border border-[#E8DFE1] bg-white p-5 shadow-sm transition hover:shadow-md"
            >
                <!-- PARTE SUPERIOR -->
                <div
                    class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div>
                        <div class="mb-2 flex flex-wrap gap-2">
                            <!-- ESTADO -->
                            <span
                                class="rounded-full px-3 py-1 text-xs font-semibold capitalize"
                                :class="{
                                    'bg-green-100 text-green-700': [
                                        'activa',
                                        'confirmada',
                                        'finalizada',
                                    ].includes(estadoVisible(solicitud)),

                                    'bg-blue-100 text-blue-700': [
                                        'programada',
                                        'en_proceso',
                                        'aceptada',
                                    ].includes(estadoVisible(solicitud)),

                                    'bg-yellow-100 text-yellow-700':
                                        estadoVisible(solicitud) ===
                                        'completada',

                                    'bg-gray-100 text-gray-600':
                                        estadoVisible(solicitud) === 'expirada',
                                }"
                            >
                                {{ formatearEstado(estadoVisible(solicitud)) }}
                            </span>

                            <!-- URGENCIA -->
                            <span
                                class="rounded-full px-3 py-1 text-xs font-semibold"
                                :class="{
                                    'bg-red-100 text-red-700':
                                        solicitud.urgencia === 'alta',

                                    'bg-yellow-100 text-yellow-700':
                                        solicitud.urgencia === 'media',

                                    'bg-green-100 text-green-700':
                                        solicitud.urgencia === 'baja',
                                }"
                            >
                                Urgencia {{ solicitud.urgencia }}
                            </span>
                        </div>

                        <h2 class="text-lg font-bold text-[#30171E]">
                            {{ solicitud.titulo }}
                        </h2>

                        <p class="mt-1 text-xs font-semibold text-[#7A1631]">
                            {{ solicitud.categoria }}
                        </p>
                    </div>
                </div>

                <!-- DESCRIPCIÓN -->
                <p class="mb-5 text-sm leading-relaxed text-[#6F6266]">
                    {{ solicitud.descripcion }}
                </p>

                <!-- INFORMACIÓN -->
                <div class="mb-5 space-y-3 border-t border-[#E8DFE1] pt-4">
                    <div class="flex items-center gap-2 text-sm text-[#6F6266]">
                        <MapPin class="size-4 shrink-0 text-[#7A1631]" />

                        <span>
                            {{ solicitud.ubicacion }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2 text-sm text-[#6F6266]">
                        <CalendarDays class="size-4 shrink-0 text-[#7A1631]" />

                        <span>
                            Inicia:
                            {{ formatearFecha(solicitud.inicia_en) }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2 text-sm text-[#6F6266]">
                        <Clock class="size-4 shrink-0 text-[#7A1631]" />

                        <span>
                            Expira:
                            {{ formatearFecha(solicitud.expira_en) }}
                        </span>
                    </div>
                </div>

                <!-- OFERTAS DE COLABORACIÓN -->
                <div class="mb-5 border-t border-[#E8DFE1] pt-4">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <HandHeart class="size-5 text-[#7A1631]" />

                            <h3 class="text-sm font-bold text-[#30171E]">
                                Ofertas de ayuda recibidas
                            </h3>
                        </div>

                        <span
                            class="rounded-full bg-[#F4E8EC] px-3 py-1 text-xs font-bold text-[#7A1631]"
                        >
                            {{ solicitud.colaboraciones.length }}
                        </span>
                    </div>

                    <!-- SIN OFERTAS -->
                    <div
                        v-if="solicitud.colaboraciones.length === 0"
                        class="rounded-xl border border-dashed border-[#E8DFE1] bg-[#F8F5F3] p-5 text-center"
                    >
                        <HandHeart
                            class="mx-auto mb-2 size-7 text-[#7A1631]/50"
                        />

                        <p class="text-sm font-semibold text-[#30171E]">
                            Todavía no has recibido ofertas
                        </p>

                        <p class="mt-1 text-xs text-[#6F6266]">
                            Aquí aparecerán los estudiantes que quieran
                            ayudarte.
                        </p>
                    </div>

                    <!-- LISTADO DE OFERTAS -->
                    <div v-else class="space-y-3">
                        <div
                            v-for="colaboracion in solicitud.colaboraciones"
                            :key="colaboracion.id"
                            class="rounded-xl border border-[#E8DFE1] bg-[#F8F5F3] p-4"
                        >
                            <!-- INFORMACIÓN DEL COLABORADOR -->
                            <div
                                class="mb-3 flex flex-wrap items-center justify-between gap-3"
                            >
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex size-10 shrink-0 items-center justify-center rounded-full bg-[#F4E8EC] text-[#7A1631]"
                                    >
                                        <UserRound class="size-5" />
                                    </div>

                                    <div>
                                        <p
                                            class="text-sm font-semibold text-[#30171E]"
                                        >
                                            {{
                                                colaboracion.nombre ||
                                                'Estudiante'
                                            }}
                                        </p>

                                        <p class="text-xs text-[#6F6266]">
                                            Colaborador
                                        </p>
                                    </div>
                                </div>

                                <span
                                    class="rounded-full px-3 py-1 text-xs font-semibold capitalize"
                                    :class="{
                                        'bg-yellow-100 text-yellow-700':
                                            colaboracion.estado === 'pendiente',

                                        'bg-blue-100 text-blue-700': [
                                            'aceptada',
                                            'en_proceso',
                                        ].includes(colaboracion.estado),

                                        'bg-green-100 text-green-700': [
                                            'completada',
                                            'confirmada',
                                        ].includes(colaboracion.estado),

                                        'bg-red-100 text-red-700':
                                            colaboracion.estado === 'cancelada',

                                        'bg-gray-200 text-gray-600':
                                            colaboracion.estado === 'rechazada',
                                    }"
                                >
                                    {{ formatearEstado(colaboracion.estado) }}
                                </span>
                            </div>

                            <ValoracionAyuda
                                :colaboracion-id="colaboracion.id"
                                :valoracion="colaboracion.valoracion"
                                :promedio="colaboracion.reputacion_promedio"
                                :total="colaboracion.reputacion_total"
                                :nombre="colaboracion.nombre"
                                :puede-valorar="
                                    colaboracion.estado === 'confirmada' &&
                                    solicitud.estado === 'confirmada'
                                "
                                :mostrar-valoracion="
                                    colaboracion.estado === 'confirmada'
                                "
                                mostrar-reputacion
                            />

                            <!-- MENSAJE DEL COLABORADOR -->
                            <div
                                class="mb-3 rounded-lg border border-[#E8DFE1] bg-white p-3"
                            >
                                <p
                                    class="mb-1 text-xs font-semibold text-[#7A1631]"
                                >
                                    Mensaje
                                </p>

                                <p
                                    class="text-sm break-words whitespace-pre-wrap text-[#6F6266]"
                                >
                                    {{
                                        colaboracion.mensaje ||
                                        'Sin mensaje adicional.'
                                    }}
                                </p>
                            </div>

                            <!-- FECHA DE OFRECIMIENTO -->
                            <p class="mb-3 text-xs text-[#6F6266]">
                                Oferta recibida:
                                {{ formatearFecha(colaboracion.created_at) }}
                            </p>

                            <!-- ACEPTAR AYUDA -->
                            <button
                                v-if="
                                    colaboracion.estado === 'pendiente' &&
                                    solicitud.estado === 'activa' &&
                                    solicitud.estado_temporal === 'activa'
                                "
                                type="button"
                                :disabled="procesando !== null"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#7A1631] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#5E1025] disabled:cursor-not-allowed disabled:opacity-60"
                                @click="aceptarColaboracion(colaboracion.id)"
                            >
                                <CheckCircle2 class="size-4" />

                                {{
                                    procesando === colaboracion.id
                                        ? 'Aceptando ayuda...'
                                        : 'Aceptar ayuda'
                                }}
                            </button>

                            <!-- ERROR DE ACEPTACIÓN -->
                            <p
                                v-if="errores[colaboracion.id]"
                                class="mt-2 rounded-lg bg-red-50 p-3 text-xs text-red-700"
                            >
                                {{ errores[colaboracion.id] }}
                            </p>

                            <!-- COLABORACIÓN ACEPTADA -->
                            <div
                                v-if="
                                    ['aceptada', 'en_proceso'].includes(
                                        colaboracion.estado,
                                    )
                                "
                                class="rounded-lg border border-blue-100 bg-blue-50 p-3"
                            >
                                <p
                                    class="flex items-center gap-2 text-sm font-semibold text-blue-700"
                                >
                                    <CheckCircle2 class="size-4 shrink-0" />
                                    Colaboración aceptada
                                </p>

                                <p class="mt-1 text-xs text-blue-600">
                                    Has seleccionado a este estudiante para
                                    ayudarte con tu solicitud.
                                </p>

                                <p
                                    v-if="colaboracion.aceptada_en"
                                    class="mt-2 text-xs text-blue-600"
                                >
                                    Aceptada:
                                    {{
                                        formatearFecha(colaboracion.aceptada_en)
                                    }}
                                </p>
                            </div>

                            <!-- COLABORACIÓN COMPLETADA -->
                            <div
                                v-if="colaboracion.estado === 'completada'"
                                class="rounded-lg bg-green-50 p-3"
                            >
                                <p class="text-sm font-semibold text-green-700">
                                    Colaboración completada
                                </p>

                                <p class="mt-1 text-xs text-green-600">
                                    El colaborador ha marcado la ayuda como
                                    completada.
                                </p>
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
                                    ) && solicitud.estado === 'en_proceso'
                                "
                                :colaboracion-id="colaboracion.id"
                                :titulo="solicitud.titulo"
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
                                            colaboracion.cancelada_por ===
                                            'solicitante'
                                                ? 'Solicitante'
                                                : colaboracion.cancelada_por ===
                                                    'colaborador'
                                                  ? 'Colaborador'
                                                  : 'No disponible'
                                        }}
                                    </p>

                                    <p>
                                        <strong>Fecha:</strong>
                                        {{
                                            formatearFecha(
                                                colaboracion.cancelada_en,
                                            )
                                        }}
                                    </p>
                                </div>

                                <div
                                    class="rounded-lg border border-red-100 bg-white p-3"
                                >
                                    <p
                                        class="mb-1 text-xs font-semibold text-red-700"
                                    >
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
                                    Esta colaboración permanece en el historial
                                    y no genera puntos.
                                </p>
                            </div>

                            <button
                                v-if="
                                    colaboracion.estado === 'completada' &&
                                    solicitud.estado === 'completada'
                                "
                                type="button"
                                :disabled="procesando !== null"
                                class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#7A1631] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#5E1025] disabled:cursor-not-allowed disabled:opacity-60"
                                @click="confirmarColaboracion(colaboracion.id)"
                            >
                                <CheckCircle2 class="size-4" />

                                {{
                                    procesando === colaboracion.id
                                        ? 'Confirmando ayuda...'
                                        : 'Confirmar ayuda recibida'
                                }}
                            </button>
                            <!-- COLABORACIÓN CONFIRMADA -->
                            <div
                                v-if="colaboracion.estado === 'confirmada'"
                                class="rounded-lg bg-green-50 p-3"
                            >
                                <p
                                    class="flex items-center gap-2 text-sm font-semibold text-green-700"
                                >
                                    <CheckCircle2 class="size-4" />
                                    Ayuda confirmada
                                </p>

                                <p class="mt-1 text-xs text-green-600">
                                    La colaboración ha sido confirmada
                                    correctamente.
                                </p>

                                <p
                                    v-if="colaboracion.confirmada_en"
                                    class="mt-2 text-xs text-green-600"
                                >
                                    Confirmada:
                                    {{
                                        formatearFecha(
                                            colaboracion.confirmada_en,
                                        )
                                    }}
                                </p>
                            </div>

                            <!-- COLABORACIÓN RECHAZADA -->
                            <p
                                v-if="colaboracion.estado === 'rechazada'"
                                class="rounded-lg bg-gray-100 p-3 text-xs text-gray-600"
                            >
                                Esta oferta no fue seleccionada.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- ACCIONES -->
                <div
                    v-if="solicitud.estado === 'activa'"
                    class="flex flex-col gap-2 border-t border-[#E8DFE1] pt-4 sm:flex-row sm:justify-end"
                >
                    <Link
                        v-if="solicitud.estado_temporal !== 'expirada'"
                        :href="`/solicitudes/${solicitud.id}/edit`"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#7A1631]/20 px-4 py-2 text-sm font-semibold text-[#7A1631] transition hover:bg-[#F4E8EC]"
                    >
                        <Pencil class="size-4" />
                        Editar
                    </Link>

                    <button
                        v-if="solicitud.puede_eliminar"
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-600 transition hover:bg-red-50"
                        @click="eliminarSolicitud(solicitud.id)"
                    >
                        <Trash2 class="size-4" />
                        Eliminar
                    </button>
                </div>

                <!-- MENSAJE EXPIRADA -->
                <p
                    v-if="
                        solicitud.estado === 'activa' &&
                        solicitud.estado_temporal === 'expirada'
                    "
                    class="mt-3 text-right text-xs text-[#6F6266]"
                >
                    Esta solicitud ya expiró y no puede editarse.
                </p>

                <div
                    v-if="
                        solicitud.estado === 'activa' &&
                        !solicitud.puede_eliminar
                    "
                    class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3"
                >
                    <p class="text-xs text-amber-800">
                        Esta solicitud conserva un historial de colaboraciones
                        canceladas y no puede eliminarse.
                    </p>
                </div>

                <!-- SOLICITUD PROTEGIDA -->
                <div
                    v-if="solicitud.estado !== 'activa'"
                    class="rounded-xl border border-[#E8DFE1] bg-[#F8F5F3] p-3"
                >
                    <p class="text-xs text-[#6F6266]">
                        Esta solicitud no puede editarse ni eliminarse porque
                        tiene una colaboración seleccionada.
                    </p>
                </div>
            </article>
        </section>
    </main>
</template>
