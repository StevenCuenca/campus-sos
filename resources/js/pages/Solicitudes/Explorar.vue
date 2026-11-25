<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    HandHeart,
    MapPin,
    Search,
    UserRound,
    SlidersHorizontal,
    ClipboardList,
} from '@lucide/vue';
import { computed, ref } from 'vue';

interface Solicitud {
    id: number;
    titulo: string;
    descripcion: string;
    categoria: string;
    ubicacion: string;
    urgencia: 'baja' | 'media' | 'alta';
    autor: string | null;
    ya_ofrecio: boolean;
}

const props = defineProps<{
    solicitudes: Solicitud[];
}>();

const busqueda = ref('');
const categoria = ref('');
const urgencia = ref('');
const mensajes = ref<Record<number, string>>({});
const errores = ref<Record<number, string>>({});
const enviando = ref<number | null>(null);

const etiquetasCategorias: Record<string, string> = {
    academico: 'Ayuda académica',
    tecnologia: 'Tecnología',
    prestamo: 'Préstamo',
    companero: 'Buscar compañero',
    otro: 'Otro',
};

function nombreCategoria(valor: string): string {
    return (
        etiquetasCategorias[valor] ??
        valor.charAt(0).toUpperCase() + valor.slice(1)
    );
}

const categorias = computed(() =>
    [
        ...new Set([
            ...Object.keys(etiquetasCategorias),
            ...props.solicitudes.map((s) => s.categoria),
        ]),
    ].sort((a, b) =>
        nombreCategoria(a).localeCompare(nombreCategoria(b), 'es'),
    ),
);

const filtradas = computed(() =>
    props.solicitudes.filter((s) => {
        const texto =
            `${s.titulo} ${s.descripcion} ${s.ubicacion}`.toLowerCase();

        return (
            texto.includes(busqueda.value.trim().toLowerCase()) &&
            (!categoria.value || s.categoria === categoria.value) &&
            (!urgencia.value || s.urgencia === urgencia.value)
        );
    }),
);

const hayFiltros = computed(() =>
    Boolean(busqueda.value.trim() || categoria.value || urgencia.value),
);

function limpiarFiltros(): void {
    busqueda.value = '';
    categoria.value = '';
    urgencia.value = '';
}

function ofrecerAyuda(id: number): void {
    if (enviando.value !== null) return;

    delete errores.value[id];
    enviando.value = id;

    router.post(
        `/solicitudes/${id}/colaboraciones`,
        {
            mensaje: mensajes.value[id]?.trim() || null,
        },
        {
            preserveScroll: true,

            onSuccess: () => {
                delete mensajes.value[id];
            },

            onError: (respuesta) => {
                errores.value[id] =
                    respuesta.mensaje ||
                    'No se pudo registrar el ofrecimiento.';
            },

            onFinish: () => {
                enviando.value = null;
            },
        },
    );
}
</script>

<template>
    <Head title="Explorar SOS" />

    <main
        class="mx-auto w-full max-w-7xl min-w-0 flex-1 bg-background p-4 text-foreground sm:p-6 lg:p-8"
    >
        <!-- ENCABEZADO -->
        <header class="mb-6 sm:mb-8">
            <p
                class="mb-2 text-xs font-bold tracking-widest text-[#7A1631] uppercase dark:text-rose-300"
            >
                CampusSOS
            </p>

            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
                Explorar SOS
            </h1>

            <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                Descubre solicitudes de otros estudiantes y ofrece tu ayuda.
            </p>
        </header>

        <!-- FILTROS -->
        <section class="mb-6 rounded-2xl border bg-card p-4 sm:p-5">
            <div class="mb-4 flex items-center gap-2">
                <SlidersHorizontal
                    class="size-4 text-[#7A1631] dark:text-rose-300"
                />

                <h2 class="text-sm font-semibold">Buscar y filtrar</h2>
            </div>

            <div class="grid min-w-0 grid-cols-1 gap-3 lg:grid-cols-3">
                <!-- BUSCADOR -->
                <div class="min-w-0">
                    <label
                        for="busqueda"
                        class="mb-2 block text-xs font-medium"
                    >
                        Buscar solicitudes
                    </label>

                    <div class="relative">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-[#7A1631] dark:text-rose-300"
                        />

                        <input
                            id="busqueda"
                            v-model="busqueda"
                            type="search"
                            placeholder="Buscar solicitudes..."
                            class="h-12 w-full min-w-0 rounded-xl border bg-background pr-3 pl-10 text-sm text-foreground outline-none placeholder:text-muted-foreground focus:border-[#7A1631] focus:ring-2 focus:ring-[#7A1631]/15"
                        />
                    </div>
                </div>

                <!-- CATEGORIAS -->
                <div class="min-w-0">
                    <label
                        for="categoria"
                        class="mb-2 block text-xs font-medium"
                    >
                        Categoría
                    </label>

                    <select
                        id="categoria"
                        v-model="categoria"
                        class="h-12 w-full min-w-0 rounded-xl border bg-background px-3 text-sm text-foreground outline-none focus:border-[#7A1631] focus:ring-2 focus:ring-[#7A1631]/15 dark:[color-scheme:dark]"
                    >
                        <option value="">Todas las categorías</option>

                        <option
                            v-for="item in categorias"
                            :key="item"
                            :value="item"
                        >
                            {{ nombreCategoria(item) }}
                        </option>
                    </select>
                </div>

                <!-- URGENCIAS -->
                <div class="min-w-0">
                    <label
                        for="urgencia"
                        class="mb-2 block text-xs font-medium"
                    >
                        Urgencia
                    </label>

                    <select
                        id="urgencia"
                        v-model="urgencia"
                        class="h-12 w-full min-w-0 rounded-xl border bg-background px-3 text-sm text-foreground outline-none focus:border-[#7A1631] focus:ring-2 focus:ring-[#7A1631]/15 dark:[color-scheme:dark]"
                    >
                        <option value="">Todas las urgencias</option>

                        <option value="alta">Alta</option>
                        <option value="media">Media</option>
                        <option value="baja">Baja</option>
                    </select>
                </div>
            </div>

            <!-- RESULTADOS Y LIMPIAR FILTROS -->
            <div
                class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t pt-4"
            >
                <p class="text-xs text-muted-foreground">
                    {{ filtradas.length }}
                    {{
                        filtradas.length === 1
                            ? 'solicitud encontrada'
                            : 'solicitudes encontradas'
                    }}
                </p>

                <button
                    v-if="hayFiltros"
                    type="button"
                    class="rounded-lg border px-3 py-2 text-xs font-semibold transition hover:bg-muted"
                    @click="limpiarFiltros"
                >
                    Limpiar filtros
                </button>
            </div>
        </section>

        <!-- SIN RESULTADOS -->
        <section
            v-if="filtradas.length === 0"
            class="rounded-2xl border bg-card px-5 py-10 text-center"
        >
            <div
                class="mx-auto mb-4 flex size-14 items-center justify-center rounded-2xl bg-[#7A1631]/10"
            >
                <ClipboardList
                    class="size-7 text-[#7A1631] dark:text-rose-300"
                />
            </div>

            <p class="font-semibold">
                {{
                    hayFiltros
                        ? 'No encontramos coincidencias.'
                        : 'No hay solicitudes disponibles.'
                }}
            </p>

            <p
                class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-muted-foreground"
            >
                {{
                    hayFiltros
                        ? 'Prueba con otros filtros de búsqueda.'
                        : 'Cuando otros estudiantes publiquen solicitudes activas, aparecerán aquí.'
                }}
            </p>

            <button
                v-if="hayFiltros"
                type="button"
                class="mt-5 rounded-xl bg-[#7A1631] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#5E1025]"
                @click="limpiarFiltros"
            >
                Mostrar todas las solicitudes
            </button>
        </section>

        <!-- SOLICITUDES DISPONIBLES -->
        <section v-else class="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-2">
            <article
                v-for="solicitud in filtradas"
                :key="solicitud.id"
                class="min-w-0 rounded-2xl border bg-card p-4 shadow-sm sm:p-6"
            >
                <!-- TITULO Y URGENCIA -->
                <div
                    class="mb-3 flex flex-wrap items-start justify-between gap-3"
                >
                    <h2
                        class="min-w-0 flex-1 text-lg font-bold [overflow-wrap:anywhere]"
                    >
                        {{ solicitud.titulo }}
                    </h2>

                    <span
                        class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold capitalize"
                        :class="{
                            'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300':
                                solicitud.urgencia === 'alta',

                            'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300':
                                solicitud.urgencia === 'media',

                            'bg-green-100 text-green-700 dark:bg-green-500/15 dark:text-green-300':
                                solicitud.urgencia === 'baja',
                        }"
                    >
                        {{ solicitud.urgencia }}
                    </span>
                </div>

                <!-- CATEGORIA -->
                <p
                    class="mb-3 text-xs font-semibold text-[#7A1631] dark:text-rose-300"
                >
                    {{ nombreCategoria(solicitud.categoria) }}
                </p>

                <!-- DESCRIPCION -->
                <p
                    class="mb-5 text-sm leading-relaxed [overflow-wrap:anywhere] whitespace-pre-wrap text-muted-foreground"
                >
                    {{ solicitud.descripcion }}
                </p>

                <!-- AUTOR Y UBICACION -->
                <div class="mb-5 space-y-3 text-sm text-muted-foreground">
                    <div class="flex items-start gap-2">
                        <UserRound
                            class="mt-0.5 size-4 shrink-0 text-[#7A1631] dark:text-rose-300"
                        />

                        <span class="min-w-0 [overflow-wrap:anywhere]">
                            {{ solicitud.autor || 'Estudiante' }}
                        </span>
                    </div>

                    <div class="flex items-start gap-2">
                        <MapPin
                            class="mt-0.5 size-4 shrink-0 text-[#7A1631] dark:text-rose-300"
                        />

                        <span class="min-w-0 [overflow-wrap:anywhere]">
                            {{ solicitud.ubicacion }}
                        </span>
                    </div>
                </div>

                <!-- OFRECER AYUDA -->
                <div class="border-t pt-4">
                    <p
                        v-if="solicitud.ya_ofrecio"
                        class="rounded-xl bg-green-50 p-3 text-sm font-semibold text-green-700 dark:bg-green-500/10 dark:text-green-300"
                    >
                        Ya ofreciste ayuda a esta solicitud.
                    </p>

                    <template v-else>
                        <label
                            :for="`mensaje-${solicitud.id}`"
                            class="mb-2 block text-xs font-medium"
                        >
                            Mensaje opcional
                        </label>

                        <textarea
                            :id="`mensaje-${solicitud.id}`"
                            v-model="mensajes[solicitud.id]"
                            rows="3"
                            maxlength="1000"
                            placeholder="Cuéntale cómo podrías ayudar..."
                            class="w-full min-w-0 resize-y rounded-xl border bg-background p-3 text-sm text-foreground outline-none placeholder:text-muted-foreground focus:border-[#7A1631] focus:ring-2 focus:ring-[#7A1631]/15"
                        />

                        <p
                            class="mt-1 mb-3 text-right text-xs text-muted-foreground"
                        >
                            {{ mensajes[solicitud.id]?.length || 0 }}/1000
                        </p>

                        <p
                            v-if="errores[solicitud.id]"
                            role="alert"
                            class="mb-3 text-sm text-red-600 dark:text-red-400"
                        >
                            {{ errores[solicitud.id] }}
                        </p>

                        <button
                            type="button"
                            :disabled="enviando !== null"
                            class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#7A1631] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#5E1025] disabled:cursor-not-allowed disabled:opacity-50"
                            @click="ofrecerAyuda(solicitud.id)"
                        >
                            <HandHeart class="size-5" />

                            {{
                                enviando === solicitud.id
                                    ? 'Enviando...'
                                    : 'Ofrecer ayuda'
                            }}
                        </button>
                    </template>
                </div>
            </article>
        </section>
    </main>
</template>
