<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Facultad {
    id: number;
    nombre: string;
    total_estudiantes: number;
}

defineProps<{
    facultades: Facultad[];
}>();

const page = usePage();

const mensaje = computed(() => {
    const flash = page.props.flash as { success?: string } | undefined;

    return flash?.success;
});

function eliminarFacultad(facultad: Facultad) {
    if (
        !confirm(`¿Estás seguro de eliminar la facultad "${facultad.nombre}"?`)
    ) {
        return;
    }

    router.delete(`/admin/facultades/${facultad.id}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Administrar facultades" />

    <div class="min-w-0 flex-1 bg-background p-4 text-foreground sm:p-6 lg:p-8">
        <div class="mx-auto max-w-6xl">
            <div
                class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-center"
            >
                <div>
                    <p
                        class="mb-2 text-xs font-bold tracking-widest text-[#7A1631] uppercase dark:text-rose-300"
                    >
                        CampusSOS / Administración
                    </p>

                    <h1 class="text-2xl font-bold text-foreground sm:text-3xl">
                        Gestión de facultades
                    </h1>

                    <p class="mt-2 text-muted-foreground">
                        Administra las facultades que participan en el Core de
                        Colaboración.
                    </p>
                </div>

                <Link
                    href="/admin/facultades/create"
                    class="rounded-xl bg-[#7A1631] px-5 py-3 text-center font-semibold text-white transition hover:bg-[#5D1025]"
                >
                    + Nueva facultad
                </Link>
            </div>

            <div
                v-if="mensaje"
                class="mb-5 rounded-xl border border-green-200 bg-green-50 p-4 text-green-800 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-300"
            >
                {{ mensaje }}
            </div>

            <div
                class="overflow-hidden rounded-2xl border border-border bg-card shadow-sm"
            >
                <div class="border-b border-border px-6 py-5">
                    <h2 class="text-lg font-bold text-foreground">
                        Facultades registradas
                    </h2>

                    <p class="mt-1 text-sm text-muted-foreground">
                        Total: {{ facultades.length }}
                    </p>
                </div>

                <div
                    v-if="facultades.length === 0"
                    class="px-6 py-16 text-center"
                >
                    <p class="text-lg font-semibold text-foreground">
                        Todavía no hay facultades registradas.
                    </p>

                    <p class="mt-2 text-sm text-muted-foreground">
                        Registra la primera facultad para comenzar.
                    </p>

                    <Link
                        href="/admin/facultades/create"
                        class="mt-5 inline-block rounded-xl bg-[#7A1631] px-5 py-3 font-semibold text-white"
                    >
                        Registrar facultad
                    </Link>
                </div>

                <template v-else>
                    <!-- FACULTADES EN CELULARES Y TABLETS -->
                    <div class="grid gap-3 p-4 xl:hidden">
                        <article
                            v-for="facultad in facultades"
                            :key="facultad.id"
                            class="min-w-0 rounded-xl border bg-background p-4"
                        >
                            <div class="mb-4">
                                <p class="mb-1 text-xs text-muted-foreground">
                                    Facultad #{{ facultad.id }}
                                </p>

                                <h3
                                    class="font-bold [overflow-wrap:anywhere] text-foreground"
                                >
                                    {{ facultad.nombre }}
                                </h3>
                            </div>

                            <div class="mb-4 rounded-xl bg-muted p-3">
                                <p class="text-xs text-muted-foreground">
                                    Estudiantes matriculados
                                </p>

                                <p class="mt-1 text-2xl font-bold">
                                    {{
                                        facultad.total_estudiantes.toLocaleString(
                                            'es-EC',
                                        )
                                    }}
                                </p>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <Link
                                    :href="`/admin/facultades/${facultad.id}/edit`"
                                    class="flex min-h-11 items-center justify-center rounded-xl border px-3 py-2 text-sm font-semibold text-[#7A1631] hover:bg-muted dark:text-rose-300"
                                >
                                    Editar
                                </Link>

                                <button
                                    type="button"
                                    class="min-h-11 rounded-xl border border-red-200 px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50 dark:border-red-500/30 dark:text-red-300 dark:hover:bg-red-500/10"
                                    @click="eliminarFacultad(facultad)"
                                >
                                    Eliminar
                                </button>
                            </div>
                        </article>
                    </div>

                    <!-- TABLA DE ESCRITORIO -->
                    <div class="hidden overflow-x-auto xl:block">
                        <table class="w-full min-w-[650px] text-left">
                            <thead class="bg-muted">
                                <tr class="text-sm text-muted-foreground">
                                    <th class="px-6 py-4 font-semibold">ID</th>
                                    <th class="px-6 py-4 font-semibold">
                                        Facultad
                                    </th>
                                    <th class="px-6 py-4 font-semibold">
                                        Estudiantes matriculados
                                    </th>
                                    <th
                                        class="px-6 py-4 text-right font-semibold"
                                    >
                                        Acciones
                                    </th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="facultad in facultades"
                                    :key="facultad.id"
                                    class="border-t border-border"
                                >
                                    <td class="px-6 py-4 text-muted-foreground">
                                        {{ facultad.id }}
                                    </td>

                                    <td
                                        class="px-6 py-4 font-semibold text-foreground"
                                    >
                                        {{ facultad.nombre }}
                                    </td>

                                    <td class="px-6 py-4 text-foreground">
                                        {{
                                            facultad.total_estudiantes.toLocaleString(
                                                'es-EC',
                                            )
                                        }}
                                    </td>

                                    <td class="px-6 py-4">
                                        <div class="flex justify-end gap-3">
                                            <Link
                                                :href="`/admin/facultades/${facultad.id}/edit`"
                                                class="rounded-lg border border-border px-3 py-2 text-sm font-semibold text-[#7A1631] hover:bg-muted dark:text-rose-300"
                                            >
                                                Editar
                                            </Link>

                                            <button
                                                type="button"
                                                class="rounded-lg border border-red-200 px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50 dark:border-red-500/30 dark:text-red-300 dark:hover:bg-red-500/10"
                                                @click="
                                                    eliminarFacultad(facultad)
                                                "
                                            >
                                                Eliminar
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>
