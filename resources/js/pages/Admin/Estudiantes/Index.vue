<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

interface Facultad {
    id: number;
    nombre: string;
}

interface Estudiante {
    id: number;
    name: string;
    email: string;
    facultad_id: number | null;
    facultad: Facultad | null;
}

const props = defineProps<{
    estudiantes: Estudiante[];
    facultades: Facultad[];
}>();

// Selección independiente para cada estudiante
const selecciones = reactive<Record<number, string>>({});

for (const estudiante of props.estudiantes) {
    selecciones[estudiante.id] = estudiante.facultad_id?.toString() ?? '';
}

const guardando = ref<number | null>(null);
const errores = reactive<Record<number, string>>({});
const mensaje = ref('');

function guardar(estudiante: Estudiante) {
    const facultadId = selecciones[estudiante.id];

    errores[estudiante.id] = '';
    mensaje.value = '';

    if (!facultadId) {
        errores[estudiante.id] = 'Selecciona una facultad.';
        return;
    }

    guardando.value = estudiante.id;

    router.put(
        `/admin/estudiantes/${estudiante.id}`,
        {
            facultad_id: Number(facultadId),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                mensaje.value = `Facultad de ${estudiante.name} actualizada correctamente.`;
            },
            onError: (respuesta) => {
                errores[estudiante.id] =
                    respuesta.facultad_id ?? 'No se pudo guardar la facultad.';
            },
            onFinish: () => {
                guardando.value = null;
            },
        },
    );
}
</script>

<template>
    <Head title="Administrar estudiantes" />

    <main
        class="min-w-0 flex-1 bg-background p-4 text-foreground sm:p-6 lg:p-8"
    >
        <div class="mx-auto max-w-6xl">
            <div class="mb-8">
                <p
                    class="mb-2 text-xs font-bold tracking-widest text-[#7A1631] uppercase dark:text-rose-300"
                >
                    CampusSOS / Administración
                </p>

                <h1 class="text-2xl font-bold text-foreground sm:text-3xl">
                    Gestión de estudiantes
                </h1>

                <p class="mt-2 text-muted-foreground">
                    Asigna a cada estudiante una facultad para organizar la
                    participación en el Core de Colaboración.
                </p>
            </div>

            <div
                v-if="mensaje"
                role="status"
                class="mb-5 rounded-xl border border-green-200 bg-green-50 p-4 text-green-800 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-300"
            >
                {{ mensaje }}
            </div>

            <div
                v-if="facultades.length === 0"
                class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-900 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300"
            >
                Primero debes registrar al menos una facultad en el módulo de
                Facultades.
            </div>

            <div
                class="overflow-hidden rounded-2xl border border-border bg-card shadow-sm"
            >
                <div class="border-b border-border px-6 py-5">
                    <h2 class="text-lg font-bold text-foreground">
                        Estudiantes registrados
                    </h2>

                    <p class="mt-1 text-sm text-muted-foreground">
                        Total: {{ estudiantes.length }}
                    </p>
                </div>

                <div
                    v-if="estudiantes.length === 0"
                    class="px-6 py-16 text-center"
                >
                    <p class="text-lg font-semibold text-foreground">
                        Todavía no hay estudiantes registrados.
                    </p>

                    <p class="mt-2 text-sm text-muted-foreground">
                        Los usuarios que se registren con rol estudiante
                        aparecerán aquí.
                    </p>
                </div>

                <template v-else>
                    <!-- ESTUDIANTES EN CELULARES Y TABLETS -->
                    <div class="grid gap-3 p-4 xl:hidden">
                        <article
                            v-for="estudiante in estudiantes"
                            :key="estudiante.id"
                            class="min-w-0 rounded-xl border bg-background p-4"
                        >
                            <div class="mb-4">
                                <p class="mb-1 text-xs text-muted-foreground">
                                    Estudiante #{{ estudiante.id }}
                                </p>

                                <h3 class="font-bold [overflow-wrap:anywhere]">
                                    {{ estudiante.name }}
                                </h3>

                                <p
                                    class="mt-1 text-xs [overflow-wrap:anywhere] text-muted-foreground"
                                >
                                    {{ estudiante.email }}
                                </p>
                            </div>

                            <div class="mb-4 rounded-xl bg-muted p-3">
                                <p class="text-xs text-muted-foreground">
                                    Facultad actual
                                </p>

                                <p
                                    class="mt-1 text-sm font-semibold [overflow-wrap:anywhere]"
                                >
                                    {{
                                        estudiante.facultad?.nombre ??
                                        'Sin asignar'
                                    }}
                                </p>
                            </div>

                            <label
                                :for="`facultad-movil-${estudiante.id}`"
                                class="mb-2 block text-xs font-medium"
                            >
                                Asignar facultad
                            </label>

                            <select
                                :id="`facultad-movil-${estudiante.id}`"
                                v-model="selecciones[estudiante.id]"
                                :disabled="
                                    guardando !== null ||
                                    facultades.length === 0
                                "
                                class="h-12 w-full min-w-0 rounded-xl border bg-card px-3 text-sm text-foreground outline-none focus:border-[#7A1631] dark:[color-scheme:dark]"
                            >
                                <option value="">
                                    Selecciona una facultad
                                </option>

                                <option
                                    v-for="facultad in facultades"
                                    :key="facultad.id"
                                    :value="String(facultad.id)"
                                >
                                    {{ facultad.nombre }}
                                </option>
                            </select>

                            <p
                                v-if="errores[estudiante.id]"
                                role="alert"
                                class="mt-2 text-sm text-red-600 dark:text-red-400"
                            >
                                {{ errores[estudiante.id] }}
                            </p>

                            <button
                                type="button"
                                :disabled="
                                    guardando !== null ||
                                    facultades.length === 0
                                "
                                class="mt-3 min-h-12 w-full rounded-xl bg-[#7A1631] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#5D1025] disabled:cursor-not-allowed disabled:opacity-60"
                                @click="guardar(estudiante)"
                            >
                                {{
                                    guardando === estudiante.id
                                        ? 'Guardando...'
                                        : 'Guardar facultad'
                                }}
                            </button>
                        </article>
                    </div>

                    <!-- TABLA DE ESCRITORIO -->
                    <div class="hidden overflow-x-auto xl:block">
                        <table class="w-full min-w-[800px] text-left">
                            <thead class="bg-muted">
                                <tr class="text-sm text-muted-foreground">
                                    <th class="px-6 py-4 font-semibold">
                                        Estudiante
                                    </th>
                                    <th class="px-6 py-4 font-semibold">
                                        Facultad actual
                                    </th>
                                    <th class="px-6 py-4 font-semibold">
                                        Asignar facultad
                                    </th>
                                    <th
                                        class="px-6 py-4 text-right font-semibold"
                                    >
                                        Acción
                                    </th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="estudiante in estudiantes"
                                    :key="estudiante.id"
                                    class="border-t border-border"
                                >
                                    <td class="px-6 py-4">
                                        <p
                                            class="font-semibold text-foreground"
                                        >
                                            {{ estudiante.name }}
                                        </p>
                                        <p
                                            class="mt-1 text-sm text-muted-foreground"
                                        >
                                            {{ estudiante.email }}
                                        </p>
                                    </td>

                                    <td class="px-6 py-4 text-foreground">
                                        {{
                                            estudiante.facultad?.nombre ??
                                            'Sin asignar'
                                        }}
                                    </td>

                                    <td class="px-6 py-4">
                                        <select
                                            v-model="selecciones[estudiante.id]"
                                            :aria-label="`Facultad de ${estudiante.name}`"
                                            class="w-full min-w-[220px] rounded-xl border border-border bg-card px-3 py-3 text-foreground outline-none focus:border-[#7A1631] dark:[color-scheme:dark]"
                                        >
                                            <option value="">
                                                Selecciona una facultad
                                            </option>

                                            <option
                                                v-for="facultad in facultades"
                                                :key="facultad.id"
                                                :value="String(facultad.id)"
                                            >
                                                {{ facultad.nombre }}
                                            </option>
                                        </select>

                                        <p
                                            v-if="errores[estudiante.id]"
                                            class="mt-2 text-sm text-red-600 dark:text-red-400"
                                        >
                                            {{ errores[estudiante.id] }}
                                        </p>
                                    </td>

                                    <td class="px-6 py-4 text-right">
                                        <button
                                            type="button"
                                            :disabled="
                                                guardando !== null ||
                                                facultades.length === 0
                                            "
                                            class="rounded-xl bg-[#7A1631] px-4 py-3 font-semibold text-white transition hover:bg-[#5D1025] disabled:cursor-not-allowed disabled:opacity-60"
                                            @click="guardar(estudiante)"
                                        >
                                            {{
                                                guardando === estudiante.id
                                                    ? 'Guardando...'
                                                    : 'Guardar'
                                            }}
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>
            </div>
        </div>
    </main>
</template>
