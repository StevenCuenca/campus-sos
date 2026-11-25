<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import {
    Home,
    PlusCircle,
    ClipboardList,
    Search,
    Trophy,
    Settings,
    LayoutDashboard,
    Building2,
    Users,
    HandHeart,
    Bell,
} from '@lucide/vue';

import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';

import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';

import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

// Información compartida por Inertia.
const page = usePage();

// Identificar el rol del usuario.
const rol = computed(() => {
    const auth = page.props.auth as {
        user?: {
            role?: string;
        } | null;
    };

    return auth?.user?.role;
});

const esAdmin = computed(() => rol.value === 'admin');

const esEstudiante = computed(() => rol.value === 'estudiante');

// Contador de notificaciones no leídas.
const notificacionesSinLeer = computed(() =>
    Number(page.props.notificacionesSinLeer ?? 0),
);

// Navegación del estudiante.
const estudianteNavItems: NavItem[] = [
    {
        title: 'Inicio',
        href: dashboard(),
        icon: Home,
    },
    {
        title: 'Explorar SOS',
        href: '/explorar',
        icon: Search,
    },
    {
        title: 'Publicar SOS',
        href: '/solicitudes/create',
        icon: PlusCircle,
    },
    {
        title: 'Mis SOS',
        href: '/solicitudes',
        icon: ClipboardList,
    },
    {
        title: 'Mis colaboraciones',
        href: '/colaboraciones',
        icon: HandHeart,
    },
    {
        title: 'Ranking',
        href: '/ranking',
        icon: Trophy,
    },
    {
        title: 'Notificaciones',
        href: '/notificaciones',
        icon: Bell,
    },
];

// Navegación del administrador.
const adminNavItems: NavItem[] = [
    {
        title: 'Panel administrativo',
        href: '/admin',
        icon: LayoutDashboard,
    },
    {
        title: 'Facultades',
        href: '/admin/facultades',
        icon: Building2,
    },
    {
        title: 'Estudiantes',
        href: '/admin/estudiantes',
        icon: Users,
    },
];

// Seleccionar navegación según el rol.
const mainNavItems = computed(() =>
    esAdmin.value ? adminNavItems : estudianteNavItems,
);

// Contadores del menú principal.
const mainNavBadges = computed((): Record<string, number> => {
    const badges: Record<string, number> = {};

    if (esEstudiante.value) {
        badges.Notificaciones = notificacionesSinLeer.value;
    }

    return badges;
});

// Configuración de la cuenta.
const settingsNavItems: NavItem[] = [
    {
        title: 'Configuración',
        href: '/settings/profile',
        icon: Settings,
    },
];
</script>

<template>
    <Sidebar
        collapsible="icon"
        variant="inset"
        class="border-r border-[#64152A]/20"
    >
        <!-- LOGO CAMPUSSOS -->
        <SidebarHeader class="shrink-0 pt-3">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child class="h-auto py-2">
                        <Link
                            :href="esAdmin ? '/admin' : dashboard()"
                            class="flex items-center gap-3"
                        >
                            <!-- ICONO -->
                            <div
                                class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-xl shadow-sm"
                            >
                                <img
                                    src="/images/campussos-icon.png"
                                    alt="CampusSOS"
                                    class="h-full w-full object-cover"
                                />
                            </div>

                            <!-- MARCA -->
                            <div
                                class="grid min-w-0 flex-1 text-left leading-tight group-data-[collapsible=icon]:hidden"
                            >
                                <span
                                    class="truncate text-lg font-bold text-[#7A1631] dark:text-[#F4DCE3]"
                                >
                                    CampusSOS
                                </span>

                                <span
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{
                                        esAdmin
                                            ? 'Administración'
                                            : 'Comunidad que ayuda'
                                    }}
                                </span>
                            </div>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <!-- NAVEGACIÓN PRINCIPAL -->
        <SidebarContent
            class="[scrollbar-width:thin] [scrollbar-color:#80505E_transparent] gap-1 overflow-x-hidden overflow-y-auto px-2"
        >
            <div
                class="mt-2 mb-1 px-3 text-[11px] font-semibold tracking-widest text-muted-foreground uppercase group-data-[collapsible=icon]:hidden"
            >
                {{ esAdmin ? 'Administración' : 'Principal' }}
            </div>

            <NavMain :items="mainNavItems" :badges="mainNavBadges" />
        </SidebarContent>

        <!-- FOOTER -->
        <SidebarFooter class="shrink-0 gap-1 px-2 pb-3">
            <div
                class="mb-1 px-3 text-[11px] font-semibold tracking-widest text-muted-foreground uppercase group-data-[collapsible=icon]:hidden"
            >
                Mi cuenta
            </div>

            <NavMain :items="settingsNavItems" />

            <div class="my-1 h-px bg-[#7A1631]/10 dark:bg-white/10"></div>

            <NavUser />
        </SidebarFooter>
    </Sidebar>

    <slot />
</template>
