<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Star, CircleCheck } from '@lucide/vue';
import { computed, ref } from 'vue';

interface Valoracion {
    puntuacion: number;
    comentario: string | null;
}

const props = withDefaults(
    defineProps<{
        colaboracionId: number;
        valoracion: Valoracion | null;
        puedeValorar?: boolean;
        mostrarReputacion?: boolean;
        mostrarValoracion?: boolean;
        promedio?: number | null;
        total?: number;
        nombre?: string | null;
    }>(),
    {
        puedeValorar: false,
        mostrarReputacion: false,
        mostrarValoracion: false,
        promedio: null,
        total: 0,
        nombre: null,
    },
);

const puntuacion = ref(0);
const comentario = ref('');
const abierto = ref(false);
const procesando = ref(false);
const error = ref('');

const etiquetas = [
    'Selecciona una puntuación',
    'Muy mala',
    'Mala',
    'Regular',
    'Buena',
    'Excelente',
];

const descripcion = computed(() => etiquetas[puntuacion.value]);

const formularioValido = computed(
    () =>
        puntuacion.value >= 1 &&
        puntuacion.value <= 5 &&
        comentario.value.trim().length <= 500,
);

function publicar(): void {
    if (
        !props.puedeValorar ||
        props.valoracion ||
        !formularioValido.value ||
        procesando.value
    ) {
        return;
    }

    procesando.value = true;
    error.value = '';

    router.post(
        `/colaboraciones/${props.colaboracionId}/valoraciones`,
        {
            puntuacion: puntuacion.value,
            comentario: comentario.value.trim() || null,
        },
        {
            preserveScroll: true,

            onSuccess: () => {
                abierto.value = false;
                puntuacion.value = 0;
                comentario.value = '';
            },

            onError: (errores) => {
                error.value =
                    errores.valoracion ||
                    errores.puntuacion ||
                    errores.comentario ||
                    'No se pudo publicar la valoración.';
            },

            onFinish: () => {
                procesando.value = false;
            },
        },
    );
}
</script>

<template>
    <div class="my-3 min-w-0 space-y-3">
        <!-- Reputación del colaborador -->
        <div
            v-if="mostrarReputacion"
            class="flex flex-wrap items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 dark:border-amber-900/50 dark:bg-amber-950/20"
        >
            <Star class="size-4 shrink-0 fill-amber-400 text-amber-500" />

            <template v-if="promedio !== null && total > 0">
                <span
                    class="text-sm font-bold text-amber-900 dark:text-amber-200"
                >
                    {{ promedio.toFixed(2) }}/5
                </span>

                <span class="text-xs text-amber-800 dark:text-amber-300">
                    {{ total }}
                    {{ total === 1 ? 'valoración' : 'valoraciones' }}
                </span>
            </template>

            <span
                v-else
                class="text-xs font-medium text-amber-800 dark:text-amber-300"
            >
                Sin valoraciones todavía
            </span>
        </div>

        <!-- Valoración publicada -->
        <div
            v-if="valoracion && mostrarValoracion"
            class="rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/50 dark:bg-amber-950/20"
        >
            <div class="flex flex-wrap items-center gap-2">
                <CircleCheck class="size-4 text-emerald-600" />

                <p class="text-sm font-bold text-amber-900 dark:text-amber-200">
                    Valoración de la ayuda
                </p>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-1">
                <Star
                    v-for="estrella in 5"
                    :key="estrella"
                    class="size-5"
                    :class="
                        estrella <= valoracion.puntuacion
                            ? 'fill-amber-400 text-amber-500'
                            : 'text-gray-300'
                    "
                />

                <span
                    class="ml-2 text-sm font-bold text-amber-900 dark:text-amber-200"
                >
                    {{ valoracion.puntuacion }}/5
                </span>
            </div>

            <p
                v-if="valoracion.comentario"
                class="mt-3 text-sm leading-relaxed [overflow-wrap:anywhere] whitespace-pre-wrap text-amber-900 dark:text-amber-100"
            >
                {{ valoracion.comentario }}
            </p>

            <p v-else class="mt-2 text-xs text-amber-800 dark:text-amber-300">
                Sin comentario adicional.
            </p>
        </div>

        <!-- Ayuda confirmada sin valoración -->
        <div
            v-else-if="mostrarValoracion && !puedeValorar"
            class="rounded-xl border bg-card p-3"
        >
            <p class="text-xs text-muted-foreground">
                El solicitante todavía no ha publicado una valoración.
            </p>
        </div>

        <!-- Formulario de valoración -->
        <div
            v-if="puedeValorar && !valoracion"
            class="rounded-xl border bg-card p-4"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-bold">
                        ¿Cómo fue la ayuda recibida?
                    </p>

                    <p class="mt-1 text-xs text-muted-foreground">
                        Valora la colaboración de
                        {{ nombre || 'este estudiante' }}.
                    </p>
                </div>

                <button
                    v-if="!abierto"
                    type="button"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#7A1631] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#5E1025] sm:w-auto"
                    @click="abierto = true"
                >
                    <Star class="size-4" />
                    Calificar ayuda
                </button>
            </div>

            <form
                v-if="abierto"
                class="mt-4 space-y-4"
                @submit.prevent="publicar"
            >
                <div
                    class="flex flex-wrap justify-center gap-1 sm:gap-2"
                    role="group"
                    aria-label="Puntuación de la ayuda"
                >
                    <button
                        v-for="estrella in 5"
                        :key="estrella"
                        type="button"
                        :aria-label="`${estrella} estrellas`"
                        :aria-pressed="puntuacion === estrella"
                        :disabled="procesando"
                        class="rounded-lg p-1.5 transition hover:scale-110 focus-visible:ring-2 focus-visible:ring-amber-500"
                        @click="
                            puntuacion = estrella;
                            error = '';
                        "
                    >
                        <Star
                            class="size-7 sm:size-9"
                            :class="
                                estrella <= puntuacion
                                    ? 'fill-amber-400 text-amber-500'
                                    : 'text-gray-400'
                            "
                        />
                    </button>
                </div>

                <p class="text-center text-sm font-semibold">
                    {{ descripcion }}
                </p>

                <div>
                    <label
                        :for="`comentario-${colaboracionId}`"
                        class="text-sm font-medium"
                    >
                        Comentario opcional
                    </label>

                    <textarea
                        :id="`comentario-${colaboracionId}`"
                        v-model="comentario"
                        rows="3"
                        maxlength="500"
                        :disabled="procesando"
                        placeholder="Cuéntanos cómo fue tu experiencia..."
                        class="mt-2 w-full resize-y rounded-xl border bg-background p-3 text-sm outline-none focus:border-[#7A1631]"
                    />

                    <p class="mt-1 text-right text-xs text-muted-foreground">
                        {{ comentario.length }}/500
                    </p>
                </div>

                <p class="text-xs text-muted-foreground">
                    Una vez publicada, la valoración no podrá modificarse.
                </p>

                <p
                    v-if="error"
                    role="alert"
                    class="rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950/30 dark:text-red-300"
                >
                    {{ error }}
                </p>

                <div
                    class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"
                >
                    <button
                        type="button"
                        :disabled="procesando"
                        class="rounded-xl border px-4 py-2.5 text-sm font-semibold hover:bg-muted"
                        @click="abierto = false"
                    >
                        Cancelar
                    </button>

                    <button
                        type="submit"
                        :disabled="!formularioValido || procesando"
                        class="rounded-xl bg-[#7A1631] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#5E1025] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{
                            procesando ? 'Publicando...' : 'Publicar valoración'
                        }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
