<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next';

interface Props {
    size?: 'sm' | 'md' | 'lg';
    text?: string;
}

const props = withDefaults(defineProps<Props>(), {
    size: 'md'
});

const sizeClasses = {
    sm: 'h-4 w-4',
    md: 'h-8 w-8',
    lg: 'h-12 w-12'
};
</script>

<template>
    <div class="flex flex-col items-center justify-center gap-3">
        <Loader2 :class="[sizeClasses[size], 'animate-spin text-green-600']" />
        <p v-if="text" class="text-sm text-gray-600 dark:text-gray-400 animate-pulse">
            {{ text }}
        </p>
    </div>
</template>

<style scoped>
@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

.animate-spin {
    animation: spin 1s linear infinite;
}
</style>
