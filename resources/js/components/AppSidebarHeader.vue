<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useSidebar } from '@/components/ui/sidebar/utils';
import type { BreadcrumbItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import { computed } from 'vue';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
        mobileOnly?: boolean;
    }>(),
    {
        breadcrumbs: () => [],
        mobileOnly: false,
    },
);

const page = usePage();

const { isMobile } = useSidebar();

const esEstudiante = computed(() => {
    const auth = page.props.auth as
        | {
              user?: {
                  role?: string;
              } | null;
          }
        | undefined;

    return auth?.user?.role === 'estudiante';
});

const sinLeer = computed(() => Number(page.props.notificacionesSinLeer ?? 0));
</script>

<template>
    <header
        v-if="!mobileOnly || isMobile"
        class="flex min-h-16 w-full shrink-0 items-center justify-between gap-3 border-b border-sidebar-border/70 bg-background px-4 py-3"
    >
        <!-- MENU Y LOGOTIPO -->
        <div class="flex min-w-0 items-center gap-3">
            <SidebarTrigger
                class="size-10 shrink-0 rounded-xl border border-[#7A1631]/20 text-[#7A1631] hover:bg-[#7A1631]/10 dark:text-rose-300"
                aria-label="Abrir o cerrar menú de navegación"
                title="Menú de navegación"
            />

            <!-- IDENTIDAD MOVIL -->
            <div v-if="isMobile" class="flex min-w-0 items-center gap-2">
                <img
                    src="/images/campussos-icon.png"
                    alt=""
                    class="size-9 shrink-0 rounded-lg object-contain"
                />

                <div class="min-w-0">
                    <p
                        class="truncate text-sm font-bold text-[#7A1631] dark:text-rose-300"
                    >
                        CampusSOS
                    </p>

                    <p class="truncate text-[10px] text-muted-foreground">
                        {{
                            esEstudiante
                                ? 'Comunidad universitaria'
                                : 'Administración'
                        }}
                    </p>
                </div>
            </div>

            <!-- NAVEGACION DE ESCRITORIO -->
            <Breadcrumbs
                v-else-if="breadcrumbs.length > 0"
                :breadcrumbs="breadcrumbs"
            />
        </div>

        <!-- NOTIFICACIONES -->
        <div v-if="esEstudiante" class="flex shrink-0 items-center">
            <Link
                href="/notificaciones"
                class="relative flex size-10 items-center justify-center rounded-xl border border-[#7A1631]/20 bg-card text-[#7A1631] transition hover:bg-[#7A1631]/10 dark:text-rose-300"
                :aria-label="`Notificaciones: ${sinLeer} sin leer`"
                title="Notificaciones"
            >
                <Bell class="size-5" />

                <span
                    v-if="sinLeer > 0"
                    class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-[#7A1631] px-1 text-[10px] font-bold text-white ring-2 ring-background"
                >
                    {{ sinLeer > 99 ? '99+' : sinLeer }}
                </span>
            </Link>
        </div>
    </header>
</template>
