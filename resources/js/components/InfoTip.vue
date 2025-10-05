<script setup lang="ts">
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Info, Lightbulb, AlertTriangle, CheckCircle2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface Props {
    type?: 'info' | 'tip' | 'warning' | 'success';
    title?: string;
}

const props = withDefaults(defineProps<Props>(), {
    type: 'info'
});

const icon = computed(() => {
    switch (props.type) {
        case 'tip': return Lightbulb;
        case 'warning': return AlertTriangle;
        case 'success': return CheckCircle2;
        default: return Info;
    }
});

const colorClasses = computed(() => {
    switch (props.type) {
        case 'tip':
            return 'bg-yellow-50 border-yellow-200 text-yellow-900 dark:bg-yellow-900/20 dark:border-yellow-800 dark:text-yellow-200';
        case 'warning':
            return 'bg-orange-50 border-orange-200 text-orange-900 dark:bg-orange-900/20 dark:border-orange-800 dark:text-orange-200';
        case 'success':
            return 'bg-green-50 border-green-200 text-green-900 dark:bg-green-900/20 dark:border-green-800 dark:text-green-200';
        default:
            return 'bg-blue-50 border-blue-200 text-blue-900 dark:bg-blue-900/20 dark:border-blue-800 dark:text-blue-200';
    }
});

const iconColor = computed(() => {
    switch (props.type) {
        case 'tip': return 'text-yellow-600 dark:text-yellow-400';
        case 'warning': return 'text-orange-600 dark:text-orange-400';
        case 'success': return 'text-green-600 dark:text-green-400';
        default: return 'text-blue-600 dark:text-blue-400';
    }
});
</script>

<template>
    <Alert :class="colorClasses">
        <component :is="icon" :class="['h-4 w-4', iconColor]" />
        <AlertDescription>
            <strong v-if="title" class="block mb-1">{{ title }}</strong>
            <slot />
        </AlertDescription>
    </Alert>
</template>
