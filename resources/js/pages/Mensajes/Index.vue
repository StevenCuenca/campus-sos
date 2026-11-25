<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Lock, MessageCircle, Send } from '@lucide/vue';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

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

interface Mensaje {
    id: number;
    contenido: string;
    remitente_id: number;
    es_propio: boolean;
    created_at: string | null;
}

interface Paginacion {
    data: Mensaje[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

const props = defineProps<{
    colaboracion: {
        id: number;
        estado: string;
    };
    solicitud: {
        id: number;
        titulo: string;
        estado: string;
    };
    participante: {
        id: number;
        nombre: string;
    };
    mensajes: Paginacion;
    es_solicitante: boolean;
    puede_enviar: boolean;
}>();

const contenido = ref('');
const enviando = ref(false);
const actualizando = ref(false);
const error = ref('');
const contenedorMensajes = ref<HTMLElement | null>(null);

let intervalo: number | undefined;

const mensajesOrdenados = computed(() => [...props.mensajes.data].reverse());

const iniciales = computed(() =>
    props.participante.nombre
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((nombre) => nombre.charAt(0).toUpperCase())
        .join(''),
);

const rutaRegreso = computed(() =>
    props.es_solicitante ? '/solicitudes' : '/colaboraciones',
);

const textoEstado = computed(() => {
    const estados: Record<string, string> = {
        aceptada: 'Colaboración aceptada',
        en_proceso: 'Colaboración en proceso',
        completada: 'Ayuda completada',
        confirmada: 'Ayuda confirmada',
        cancelada: 'Colaboración cancelada',
    };

    return estados[props.colaboracion.estado] ?? props.colaboracion.estado;
});

const mensajeValido = computed(
    () =>
        contenido.value.trim().length > 0 &&
        contenido.value.trim().length <= 1000,
);

function formatoFecha(fecha: string | null): string {
    if (!fecha) {
        return '';
    }

    return new Intl.DateTimeFormat('es-EC', {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'America/Guayaquil',
    }).format(new Date(fecha));
}

async function irAlFinal(): Promise<void> {
    await nextTick();

    if (contenedorMensajes.value) {
        contenedorMensajes.value.scrollTop =
            contenedorMensajes.value.scrollHeight;
    }
}

function estaCercaDelFinal(): boolean {
    const elemento = contenedorMensajes.value;

    if (!elemento) {
        return true;
    }

    return (
        elemento.scrollHeight - elemento.scrollTop - elemento.clientHeight < 120
    );
}

function enviarMensaje(): void {
    if (
        !props.puede_enviar ||
        !mensajeValido.value ||
        enviando.value ||
        actualizando.value
    ) {
        return;
    }

    enviando.value = true;
    error.value = '';

    router.post(
        `/colaboraciones/${props.colaboracion.id}/mensajes`,
        {
            contenido: contenido.value.trim(),
        },
        {
            preserveScroll: true,

            onSuccess: () => {
                contenido.value = '';
                void irAlFinal();
            },

            onError: (errores) => {
                error.value =
                    errores.contenido || 'No se pudo enviar el mensaje.';
            },

            onFinish: () => {
                enviando.value = false;
            },
        },
    );
}

function actualizarMensajes(): void {
    if (
        enviando.value ||
        actualizando.value ||
        document.hidden ||
        props.mensajes.current_page !== 1 ||
        !props.puede_enviar
    ) {
        return;
    }

    actualizando.value = true;

    router.reload({
        only: ['mensajes', 'colaboracion', 'solicitud', 'puede_enviar'],

        onFinish: () => {
            actualizando.value = false;
        },
    });
}

watch(
    () => {
        const mensajes = mensajesOrdenados.value;

        return [props.mensajes.current_page, mensajes[mensajes.length - 1]?.id];
    },
    (actual, anterior) => {
        if (
            actual[0] !== anterior[0] ||
            estaCercaDelFinal() ||
            enviando.value
        ) {
            void irAlFinal();
        }
    },
);

onMounted(() => {
    void irAlFinal();

    intervalo = window.setInterval(actualizarMensajes, 5000);
});

onUnmounted(() => {
    if (intervalo !== undefined) {
        window.clearInterval(intervalo);
    }
});
</script>

<template>
    <Head title="Mensajería privada" />

    <div class="min-w-0 space-y-5 p-4 sm:p-6 lg:p-8">
        <!-- Encabezado -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0">
                <p
                    class="text-xs font-semibold tracking-widest text-[#7A1631] uppercase dark:text-rose-300"
                >
                    CampusSOS · Comunicación
                </p>

                <h1 class="mt-1 text-2xl font-bold sm:text-3xl">
                    Mensajería privada
                </h1>

                <p class="mt-1 text-sm text-muted-foreground">
                    Coordina tu colaboración de manera segura.
                </p>
            </div>

            <Link
                :href="rutaRegreso"
                class="inline-flex w-fit items-center gap-2 rounded-xl border px-4 py-2.5 text-sm font-semibold transition hover:bg-muted"
            >
                <ArrowLeft class="size-4" />

                {{
                    es_solicitante
                        ? 'Volver a Mis SOS'
                        : 'Volver a Mis colaboraciones'
                }}
            </Link>
        </div>

        <!-- Conversación -->
        <section
            class="mx-auto w-full max-w-5xl min-w-0 overflow-hidden rounded-2xl border bg-card shadow-sm"
        >
            <!-- Participante -->
            <div
                class="flex items-center gap-3 bg-[#7A1631] p-4 text-white sm:p-5"
            >
                <div
                    class="flex size-12 shrink-0 items-center justify-center rounded-full bg-white/15 text-lg font-bold"
                >
                    {{ iniciales }}
                </div>

                <div class="min-w-0 flex-1">
                    <h2 class="font-bold [overflow-wrap:anywhere] sm:text-lg">
                        {{ participante.nombre }}
                    </h2>

                    <p class="text-xs text-rose-100 sm:text-sm">
                        {{ textoEstado }}
                    </p>
                </div>

                <div
                    class="flex shrink-0 items-center gap-2 rounded-full bg-white/10 px-3 py-2"
                    title="Conversación privada"
                >
                    <Lock class="size-4" />

                    <span class="hidden text-xs sm:inline"> Privado </span>
                </div>
            </div>

            <!-- Información del SOS -->
            <div
                class="border-b bg-[#FAF5F7] px-4 py-4 sm:px-5 dark:bg-muted/40"
            >
                <p
                    class="text-[11px] font-bold tracking-wider text-[#7A1631] uppercase dark:text-rose-300"
                >
                    Solicitud vinculada
                </p>

                <p class="mt-1 font-semibold [overflow-wrap:anywhere]">
                    {{ solicitud.titulo }}
                </p>

                <p class="mt-1 text-xs text-muted-foreground">
                    Solo el solicitante y el colaborador pueden consultar esta
                    conversación.
                </p>
            </div>

            <!-- Paginación -->
            <div
                v-if="mensajes.last_page > 1"
                class="flex flex-wrap items-center justify-center gap-3 border-b p-3 text-xs"
            >
                <Link
                    v-if="mensajes.next_page_url"
                    :href="mensajes.next_page_url"
                    preserve-scroll
                    class="rounded-lg border px-3 py-2 font-medium hover:bg-muted"
                >
                    Mensajes anteriores
                </Link>

                <span class="text-muted-foreground">
                    Página {{ mensajes.current_page }} de
                    {{ mensajes.last_page }}
                </span>

                <Link
                    v-if="mensajes.prev_page_url"
                    :href="mensajes.prev_page_url"
                    preserve-scroll
                    class="rounded-lg border px-3 py-2 font-medium hover:bg-muted"
                >
                    Mensajes recientes
                </Link>
            </div>

            <!-- Historial de mensajes -->
            <div
                ref="contenedorMensajes"
                class="h-[min(52dvh,32rem)] min-h-56 space-y-4 overflow-y-auto bg-muted/20 p-4 sm:p-6"
                role="region"
                aria-label="Historial de mensajes"
                tabindex="0"
            >
                <!-- Conversación vacía -->
                <div
                    v-if="mensajesOrdenados.length === 0"
                    class="flex h-full flex-col items-center justify-center px-4 text-center"
                >
                    <div
                        class="flex size-16 items-center justify-center rounded-2xl bg-[#7A1631]/10"
                    >
                        <MessageCircle
                            class="size-8 text-[#7A1631] dark:text-rose-300"
                        />
                    </div>

                    <h3 class="mt-4 font-bold">Todavía no hay mensajes</h3>

                    <p class="mt-2 max-w-sm text-sm text-muted-foreground">
                        {{
                            puede_enviar
                                ? 'Inicia la conversación para coordinar la ayuda.'
                                : 'Esta conversación finalizó sin mensajes.'
                        }}
                    </p>
                </div>

                <!-- Mensajes individuales -->
                <div
                    v-for="mensaje in mensajesOrdenados"
                    :key="mensaje.id"
                    class="flex min-w-0"
                    :class="mensaje.es_propio ? 'justify-end' : 'justify-start'"
                >
                    <div
                        class="max-w-[88%] min-w-0 rounded-2xl px-4 py-3 shadow-sm sm:max-w-[75%]"
                        :class="
                            mensaje.es_propio
                                ? 'rounded-br-sm bg-[#7A1631] text-white'
                                : 'rounded-bl-sm border bg-card text-card-foreground'
                        "
                    >
                        <p
                            class="mb-1 text-[11px] font-semibold"
                            :class="
                                mensaje.es_propio
                                    ? 'text-rose-100'
                                    : 'text-[#7A1631] dark:text-rose-300'
                            "
                        >
                            {{ mensaje.es_propio ? 'Tú' : participante.nombre }}
                        </p>

                        <p
                            class="text-sm leading-relaxed [overflow-wrap:anywhere] whitespace-pre-wrap"
                        >
                            {{ mensaje.contenido }}
                        </p>

                        <p
                            class="mt-2 text-right text-[10px]"
                            :class="
                                mensaje.es_propio
                                    ? 'text-rose-100'
                                    : 'text-muted-foreground'
                            "
                        >
                            {{ formatoFecha(mensaje.created_at) }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Formulario de envío -->
            <div v-if="puede_enviar" class="border-t bg-card p-4 sm:p-5">
                <form class="space-y-3" @submit.prevent="enviarMensaje">
                    <div class="flex items-end gap-2 sm:gap-3">
                        <textarea
                            v-model="contenido"
                            rows="2"
                            maxlength="1000"
                            aria-label="Escribir mensaje"
                            placeholder="Escribe un mensaje..."
                            class="min-h-14 min-w-0 flex-1 resize-y rounded-xl border bg-background px-4 py-3 text-sm outline-none focus:border-[#7A1631] focus:ring-2 focus:ring-[#7A1631]/15"
                            :disabled="enviando"
                            @input="error = ''"
                        />

                        <button
                            type="submit"
                            aria-label="Enviar mensaje"
                            :disabled="
                                !mensajeValido || enviando || actualizando
                            "
                            class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-[#7A1631] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#641027] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <Send class="size-4" />

                            <span class="hidden sm:inline">
                                {{ enviando ? 'Enviando...' : 'Enviar' }}
                            </span>
                        </button>
                    </div>

                    <p
                        v-if="error"
                        role="alert"
                        class="text-sm font-medium text-red-600"
                    >
                        {{ error }}
                    </p>

                    <div
                        class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground"
                    >
                        <span
                            v-if="mensajes.current_page === 1"
                            class="flex items-center gap-2"
                        >
                            <span class="size-2 rounded-full bg-emerald-500" />

                            Actualización automática cada 5 segundos
                        </span>

                        <span v-else> Consultando mensajes anteriores </span>

                        <span> {{ contenido.length }}/1000 </span>
                    </div>
                </form>
            </div>

            <!-- Conversación cerrada -->
            <div
                v-else
                class="flex items-start gap-3 border-t bg-amber-50 p-4 text-amber-900 sm:p-5 dark:bg-amber-950/30 dark:text-amber-200"
            >
                <Lock class="mt-0.5 size-5 shrink-0" />

                <div>
                    <p class="text-sm font-bold">Conversación cerrada</p>

                    <p class="mt-1 text-xs leading-relaxed sm:text-sm">
                        La colaboración ha finalizado. Puedes consultar el
                        historial, pero ya no es posible enviar nuevos mensajes.
                    </p>
                </div>
            </div>
        </section>

        <!-- Aviso de privacidad -->
        <div
            class="mx-auto flex max-w-5xl items-start gap-3 rounded-xl border p-4"
        >
            <Lock class="mt-0.5 size-4 shrink-0 text-muted-foreground" />

            <p class="text-xs leading-relaxed text-muted-foreground">
                Utiliza esta conversación únicamente para coordinar la ayuda
                universitaria. Evita compartir contraseñas o información
                personal sensible.
            </p>
        </div>
    </div>
</template>
