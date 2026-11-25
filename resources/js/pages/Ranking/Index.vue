<script setup lang="ts">
import { computed } from 'vue';
import {
    Trophy,
    Medal,
    HandHeart,
    Users,
    Star,
    GraduationCap,
    TrendingUp,
    CircleHelp,
} from '@lucide/vue';

interface Facultad {
    id: number;
    posicion: number;
    nombre: string;
    participantes: number;
    total_estudiantes: number;
    participacion: number;
    ayudas_confirmadas: number;
    colaboradores_activos: number;
    puntos: number;
    indice_colaboracion: number;
}

const props = defineProps<{
    facultades: Facultad[];
    totalParticipantes: number;
    participacionPromedio: number;
    totalAyudas: number;
    totalPuntos: number;
    totalColaboradores: number;
    misAyudas: number;
    misPuntos: number;
    puntosPorAyuda: number;
}>();

const facultadLider = computed(() => {
    const primera = props.facultades[0];

    if (!primera || primera.puntos === 0) {
        return 'Sin líder todavía';
    }

    const lideres = props.facultades.filter(
        (facultad) => facultad.puntos === primera.puntos,
    );

    return lideres.length > 1
        ? `Empate entre ${lideres.length} facultades`
        : primera.nombre;
});

const maximoPuntos = computed(() =>
    Math.max(0, ...props.facultades.map((facultad) => facultad.puntos)),
);

const podio = computed(() =>
    props.facultades.filter((facultad) => facultad.puntos > 0).slice(0, 3),
);

function numero(valor: number): string {
    return valor.toLocaleString('es-EC');
}

function porcentaje(valor: number): string {
    return valor.toLocaleString('es-EC', {
        maximumFractionDigits: 2,
    });
}

function anchoBarra(valor: number): string {
    if (maximoPuntos.value === 0) {
        return '0%';
    }

    return `${(valor / maximoPuntos.value) * 100}%`;
}

function claseMedalla(posicion: number): string {
    if (posicion === 1) {
        return 'bg-amber-100 text-amber-700';
    }

    if (posicion === 2) {
        return 'bg-slate-200 text-slate-600';
    }

    if (posicion === 3) {
        return 'bg-orange-100 text-orange-700';
    }

    return 'bg-[#F4E8EC] text-[#7A1631]';
}
</script>

<template>
    <main class="ranking">
        <section class="ranking__header">
            <div>
                <p class="ranking__eyebrow">CORE DE COLABORACIÓN</p>

                <h1 class="ranking__title">Ranking interfacultades</h1>

                <p class="ranking__description">
                    Reconocemos a las facultades que más contribuyen al
                    bienestar de nuestra comunidad universitaria.
                </p>
            </div>

            <span
                class="inline-flex items-center gap-2 rounded-xl bg-[#F4E8EC] px-4 py-3 text-sm font-semibold text-[#7A1631]"
            >
                <Trophy class="size-4" />
                Colaboraciones verificadas
            </span>
        </section>

        <!-- Estadísticas generales -->
        <section class="ranking__summary">
            <article class="summary-card">
                <Trophy class="mb-3 size-6 text-[#7A1631]" />

                <span class="summary-card__label"> Facultad líder </span>

                <strong class="summary-card__value">
                    {{ facultadLider }}
                </strong>
            </article>

            <article class="summary-card">
                <HandHeart class="mb-3 size-6 text-[#7A1631]" />

                <span class="summary-card__label"> Ayudas confirmadas </span>

                <strong class="summary-card__value">
                    {{ numero(totalAyudas) }}
                </strong>
            </article>

            <article class="summary-card">
                <Star class="mb-3 size-6 text-[#7A1631]" />

                <span class="summary-card__label"> Puntos acumulados </span>

                <strong class="summary-card__value">
                    {{ numero(totalPuntos) }}
                </strong>
            </article>

            <article class="summary-card">
                <Users class="mb-3 size-6 text-[#7A1631]" />

                <span class="summary-card__label"> Colaboradores activos </span>

                <strong class="summary-card__value">
                    {{ numero(totalColaboradores) }}
                </strong>
            </article>
        </section>

        <!-- Contribución personal -->
        <section class="my-6 rounded-2xl bg-[#7A1631] p-6 text-white">
            <div
                class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between"
            >
                <div class="flex items-center gap-4">
                    <div
                        class="flex size-14 shrink-0 items-center justify-center rounded-xl bg-white/15"
                    >
                        <Medal class="size-8" />
                    </div>

                    <div>
                        <p class="text-sm text-white/80">
                            Tu contribución a CampusSOS
                        </p>

                        <h2 class="text-xl font-bold">Cada ayuda cuenta</h2>

                        <p class="mt-1 text-sm text-white/80">
                            Gana {{ puntosPorAyuda }} puntos por cada
                            colaboración confirmada.
                        </p>
                    </div>
                </div>

                <div class="flex gap-8">
                    <div>
                        <p class="text-sm text-white/80">Mis ayudas</p>

                        <p class="text-3xl font-bold">
                            {{ numero(misAyudas) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-white/80">Mis puntos</p>

                        <p class="text-3xl font-bold">
                            {{ numero(misPuntos) }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Facultades destacadas -->
        <section class="my-6">
            <h2 class="mb-4 text-xl font-bold text-[#30171E]">
                Facultades destacadas
            </h2>

            <div
                v-if="podio.length"
                class="grid grid-cols-1 gap-4 md:grid-cols-3"
            >
                <article
                    v-for="facultad in podio"
                    :key="facultad.id"
                    class="rounded-2xl border border-[#E8DFE1] bg-white p-5 shadow-sm"
                >
                    <div
                        class="mb-4 flex size-12 items-center justify-center rounded-xl"
                        :class="claseMedalla(facultad.posicion)"
                    >
                        <Trophy class="size-6" />
                    </div>

                    <p class="text-sm font-semibold text-[#7A1631]">
                        Puesto #{{ facultad.posicion }}
                    </p>

                    <h3 class="mt-1 font-bold text-[#30171E]">
                        {{ facultad.nombre }}
                    </h3>

                    <p class="mt-4 text-3xl font-bold text-[#7A1631]">
                        {{ numero(facultad.puntos) }}

                        <span class="text-sm font-medium"> pts </span>
                    </p>

                    <p class="mt-2 text-sm text-[#6F6266]">
                        {{ facultad.ayudas_confirmadas }}
                        ayudas confirmadas
                    </p>
                </article>
            </div>

            <div
                v-else
                class="rounded-2xl border border-[#E8DFE1] bg-white p-8 text-center"
            >
                <Trophy class="mx-auto mb-3 size-8 text-[#7A1631]" />

                <p class="font-semibold text-[#30171E]">
                    Todavía no hay facultades destacadas.
                </p>

                <p class="mt-2 text-sm text-[#6F6266]">
                    Las primeras colaboraciones confirmadas aparecerán aquí.
                </p>
            </div>
        </section>

        <!-- Tabla y gráfico -->
        <section class="ranking__content">
            <article class="ranking__panel">
                <h2 class="ranking__subtitle">Tabla de posiciones</h2>

                <p class="ranking__scroll-hint">Desliza para ver más →</p>

                <div class="ranking__table-wrapper">
                    <table class="ranking__table">
                        <thead>
                            <tr>
                                <th>Posición</th>
                                <th>Facultad</th>
                                <th>Ayudas</th>
                                <th>Colaboradores</th>
                                <th>Puntos</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                                v-for="facultad in facultades"
                                :key="facultad.id"
                            >
                                <td>
                                    <span
                                        class="inline-flex rounded-lg px-3 py-1 font-bold"
                                        :class="
                                            facultad.puntos > 0
                                                ? claseMedalla(
                                                      facultad.posicion,
                                                  )
                                                : 'bg-gray-100 text-gray-600'
                                        "
                                    >
                                        #{{ facultad.posicion }}
                                    </span>
                                </td>

                                <td>{{ facultad.nombre }}</td>

                                <td>
                                    {{ numero(facultad.ayudas_confirmadas) }}
                                </td>

                                <td>
                                    {{ numero(facultad.colaboradores_activos) }}
                                </td>

                                <td>
                                    <strong class="text-[#7A1631]">
                                        {{ numero(facultad.puntos) }}
                                    </strong>
                                </td>
                            </tr>

                            <tr v-if="facultades.length === 0">
                                <td colspan="5">
                                    Todavía no hay facultades registradas.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="ranking__panel">
                <h2 class="ranking__subtitle">Puntos por facultad</h2>

                <div class="ranking-chart">
                    <div
                        v-for="facultad in facultades"
                        :key="facultad.id"
                        class="ranking-chart__item"
                    >
                        <div class="ranking-chart__info">
                            <span>{{ facultad.nombre }}</span>

                            <strong> {{ numero(facultad.puntos) }} pts </strong>
                        </div>

                        <div class="ranking-chart__track">
                            <div
                                class="ranking-chart__bar"
                                :style="{
                                    width: anchoBarra(facultad.puntos),
                                }"
                            ></div>
                        </div>
                    </div>

                    <p
                        v-if="facultades.length === 0"
                        class="ranking__description"
                    >
                        No hay datos disponibles.
                    </p>
                </div>
            </article>
        </section>

        <!-- Participación universitaria -->
        <section class="ranking__panel my-6">
            <div class="mb-4 flex items-center gap-3">
                <GraduationCap class="size-6 text-[#7A1631]" />

                <h2 class="ranking__subtitle">Participación universitaria</h2>
            </div>

            <div class="mb-5 grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="rounded-xl bg-[#F8F5F3] p-4">
                    <p class="text-sm text-[#6F6266]">
                        Estudiantes registrados y asignados
                    </p>

                    <p class="mt-2 text-2xl font-bold text-[#30171E]">
                        {{ numero(totalParticipantes) }}
                    </p>
                </div>

                <div class="rounded-xl bg-[#F8F5F3] p-4">
                    <p class="text-sm text-[#6F6266]">Facultades registradas</p>

                    <p class="mt-2 text-2xl font-bold text-[#30171E]">
                        {{ facultades.length }}
                    </p>
                </div>

                <div class="rounded-xl bg-[#F8F5F3] p-4">
                    <p class="text-sm text-[#6F6266]">Participación promedio</p>

                    <p class="mt-2 text-2xl font-bold text-[#30171E]">
                        {{ porcentaje(participacionPromedio) }} %
                    </p>
                </div>
            </div>

            <div class="ranking__table-wrapper">
                <table class="ranking__table">
                    <thead>
                        <tr>
                            <th>Facultad</th>
                            <th>Registrados</th>
                            <th>Matriculados</th>
                            <th>Participación</th>
                            <th>Índice de colaboración</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="facultad in facultades" :key="facultad.id">
                            <td>{{ facultad.nombre }}</td>

                            <td>
                                {{ numero(facultad.participantes) }}
                            </td>

                            <td>
                                {{ numero(facultad.total_estudiantes) }}
                            </td>

                            <td>{{ porcentaje(facultad.participacion) }} %</td>

                            <td>
                                <span
                                    class="inline-flex items-center gap-2 font-semibold text-[#7A1631]"
                                >
                                    <TrendingUp class="size-4" />

                                    {{
                                        porcentaje(facultad.indice_colaboracion)
                                    }}
                                    %
                                </span>
                            </td>
                        </tr>

                        <tr v-if="facultades.length === 0">
                            <td colspan="5">No hay facultades registradas.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Explicación de las reglas -->
        <section
            class="flex items-start gap-3 rounded-xl border border-[#E8DFE1] bg-white p-5"
        >
            <CircleHelp class="size-5 shrink-0 text-[#7A1631]" />

            <div>
                <h3 class="font-semibold text-[#30171E]">
                    ¿Cómo funciona el ranking?
                </h3>

                <p class="mt-2 text-sm leading-relaxed text-[#6F6266]">
                    Cada ayuda confirmada por el solicitante genera
                    {{ puntosPorAyuda }} puntos para el colaborador. Los puntos
                    se atribuyen a su facultad actual. Las facultades se ordenan
                    según sus puntos acumulados y comparten posición cuando
                    existe un empate.
                </p>

                <p class="mt-2 text-sm leading-relaxed text-[#6F6266]">
                    La participación representa el porcentaje de estudiantes
                    registrados respecto a los matriculados. El índice de
                    colaboración representa el porcentaje de estudiantes
                    registrados que han realizado al menos una ayuda confirmada.
                </p>
            </div>
        </section>
    </main>
</template>

<style lang="scss">
@use '../../../scss/ranking';
</style>
