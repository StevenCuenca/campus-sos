<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { TriangleAlert, XCircle } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps<{
    colaboracionId: number;
    titulo: string;
    disabled?: boolean;
}>();

const abierto = ref(false);
const motivo = ref('');
const procesando = ref(false);
const error = ref('');

const motivoValido = computed(
    () =>
        motivo.value.trim().length >= 10 && motivo.value.trim().length <= 1000,
);

const abrir = () => {
    motivo.value = '';
    error.value = '';
    abierto.value = true;
};

const cerrar = () => {
    if (procesando.value) {
        return;
    }

    abierto.value = false;
    motivo.value = '';
    error.value = '';
};

const cancelar = () => {
    if (!motivoValido.value || procesando.value || props.disabled) {
        return;
    }

    procesando.value = true;
    error.value = '';

    router.patch(
        `/colaboraciones/${props.colaboracionId}/cancelar`,
        {
            motivo_cancelacion: motivo.value.trim(),
        },
        {
            preserveScroll: true,

            onSuccess: () => {
                abierto.value = false;
                motivo.value = '';
                error.value = '';
            },

            onError: (errors) => {
                error.value =
                    errors.motivo_cancelacion ||
                    errors.colaboracion ||
                    'No se pudo cancelar la colaboración.';
            },

            onFinish: () => {
                procesando.value = false;
            },
        },
    );
};
</script>

<template>
    <div class="w-full">
        <button
            v-if="!abierto"
            type="button"
            :disabled="disabled || procesando"
            class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-red-200 bg-white px-4 py-3 text-sm font-semibold text-red-700 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50"
            @click="abrir"
        >
            <XCircle class="size-4" />
            Cancelar colaboración
        </button>

        <form
            v-else
            class="space-y-4 rounded-2xl border border-red-200 bg-white p-4"
            @submit.prevent="cancelar"
        >
            <div class="flex items-center gap-3">
                <div
                    class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-700"
                >
                    <TriangleAlert class="size-5" />
                </div>

                <div>
                    <h3 class="font-bold text-[#30171E]">
                        Cancelar colaboración
                    </h3>

                    <p class="text-xs text-[#6F6266]">
                        Esta acción quedará registrada.
                    </p>
                </div>
            </div>

            <p class="text-sm leading-relaxed text-[#6F6266]">
                El otro estudiante recibirá una notificación y el SOS volverá a
                estar disponible si continúa vigente.
            </p>

            <div class="rounded-xl border border-[#E8DFE1] bg-[#F8F5F3] p-3">
                <p class="text-xs font-semibold text-[#7A1631]">
                    Solicitud seleccionada
                </p>

                <p class="mt-1 text-sm font-semibold text-[#30171E]">
                    {{ titulo }}
                </p>
            </div>

            <div>
                <label
                    :for="`motivo-cancelacion-${colaboracionId}`"
                    class="mb-2 block text-sm font-semibold text-[#30171E]"
                >
                    Motivo de cancelación *
                </label>

                <textarea
                    :id="`motivo-cancelacion-${colaboracionId}`"
                    v-model="motivo"
                    :disabled="procesando"
                    required
                    minlength="10"
                    maxlength="1000"
                    rows="4"
                    placeholder="Explica por qué no puedes continuar con esta colaboración..."
                    class="w-full resize-y rounded-xl border border-[#E8DFE1] bg-white p-3 text-sm text-[#30171E] placeholder:text-[#9C8B90] focus:border-[#7A1631] focus:outline-none"
                />

                <div
                    class="mt-1 flex justify-between gap-2 text-xs text-[#6F6266]"
                >
                    <span>Mínimo 10 caracteres</span>
                    <span>{{ motivo.length }}/1000</span>
                </div>
            </div>

            <div
                v-if="error"
                role="alert"
                class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
            >
                {{ error }}
            </div>

            <div
                class="flex items-start gap-2 rounded-xl bg-amber-50 p-3 text-xs leading-relaxed text-amber-800"
            >
                <TriangleAlert class="mt-0.5 size-4 shrink-0" />

                <span>
                    La colaboración cancelada no generará puntos. El motivo será
                    visible para ambos participantes.
                </span>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    :disabled="procesando"
                    class="rounded-xl border border-[#E8DFE1] px-4 py-2.5 text-sm font-semibold text-[#6F6266] transition hover:bg-[#F8F5F3] disabled:opacity-50"
                    @click="cerrar"
                >
                    Volver
                </button>

                <button
                    type="submit"
                    :disabled="!motivoValido || procesando || disabled"
                    class="rounded-xl bg-[#7A1631] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#5E1025] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{ procesando ? 'Cancelando...' : 'Confirmar cancelación' }}
                </button>
            </div>
        </form>
    </div>
</template>
