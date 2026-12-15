<script setup lang="ts">
import { usePermissions } from '@/composables/usePermissions';
import { isActive, visibleNavigation } from '@/lib/navigation';
import { cn } from '@/lib/utils';
import { Link, usePage } from '@inertiajs/vue3';
import { TooltipContent, TooltipPortal, TooltipProvider, TooltipRoot, TooltipTrigger } from 'reka-ui';
import { computed } from 'vue';

const { can } = usePermissions();
const props = withDefaults(defineProps<{ collapsed?: boolean }>(), { collapsed: false });
const emit = defineEmits<{ navigate: [] }>();
const page = usePage();
const groups = computed(() => visibleNavigation(page.props.app.demo, !!page.props.auth.user, can));
</script>

<template>
    <TooltipProvider :delay-duration="150">
        <nav aria-label="Navigation principale" class="flex flex-col gap-6">
            <div v-for="group in groups" :key="group.label">
                <p v-if="!props.collapsed" class="mb-2 px-3 text-[11px] font-semibold tracking-wider text-sidebar-muted uppercase">
                    {{ group.label }}
                </p>
                <ul class="flex flex-col gap-1">
                    <li v-for="item in group.items" :key="item.href">
                        <TooltipRoot :disabled="!props.collapsed">
                            <TooltipTrigger as-child>
                                <Link
                                    :href="item.href"
                                    :aria-current="isActive(item.href, page.url, item.exact) ? 'page' : undefined"
                                    :class="
                                        cn(
                                            'group touch-target flex items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-sidebar-primary',
                                            isActive(item.href, page.url, item.exact)
                                                ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                                                : 'text-sidebar-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-accent-foreground',
                                            props.collapsed && 'justify-center px-0',
                                        )
                                    "
                                    @click="emit('navigate')"
                                >
                                    <component
                                        :is="item.icon"
                                        :class="
                                            cn(
                                                'size-[18px] shrink-0',
                                                isActive(item.href, page.url, item.exact)
                                                    ? 'text-sidebar-primary'
                                                    : 'text-sidebar-muted group-hover:text-sidebar-foreground',
                                            )
                                        "
                                        aria-hidden="true"
                                    />
                                    <span :class="props.collapsed ? 'sr-only' : 'truncate'">{{ item.title }}</span>
                                </Link>
                            </TooltipTrigger>
                            <TooltipPortal>
                                <TooltipContent
                                    side="right"
                                    :side-offset="10"
                                    class="z-50 rounded-md bg-night px-2.5 py-1.5 text-xs font-medium text-white shadow-md"
                                >
                                    {{ item.title }}
                                </TooltipContent>
                            </TooltipPortal>
                        </TooltipRoot>
                    </li>
                </ul>
            </div>
        </nav>
    </TooltipProvider>
</template>
