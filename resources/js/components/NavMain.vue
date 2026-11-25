<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

import {
    SidebarGroup,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';

import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

const props = defineProps<{
    items: NavItem[];
    badges?: Record<string, number>;
}>();

const { isCurrentUrl } = useCurrentUrl();

function cantidad(item: NavItem): number {
    return props.badges?.[item.title] ?? 0;
}
</script>

<template>
    <SidebarGroup class="px-1 py-0">
        <SidebarMenu class="gap-0.5">
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentUrl(item.href)"
                    :tooltip="item.title"
                    class="h-9 rounded-xl px-3 text-sidebar-foreground/80 transition-all duration-200 hover:bg-white/10 hover:text-white data-[active=true]:bg-white data-[active=true]:font-semibold data-[active=true]:text-[#7A1631] data-[active=true]:shadow-sm"
                >
                    <Link
                        :href="item.href"
                        :aria-label="
                            cantidad(item) > 0
                                ? `${item.title}: ${cantidad(item)} sin leer`
                                : undefined
                        "
                    >
                        <component :is="item.icon" class="size-4 shrink-0" />

                        <span class="min-w-0 flex-1 truncate">
                            {{ item.title }}
                        </span>

                        <span
                            v-if="cantidad(item) > 0"
                            class="ml-auto flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[#7A1631] px-1.5 text-[10px] font-bold text-white ring-1 ring-white/30 group-data-[collapsible=icon]:hidden"
                        >
                            {{ cantidad(item) > 99 ? '99+' : cantidad(item) }}
                        </span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
