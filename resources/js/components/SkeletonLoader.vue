<script setup lang="ts">
interface Props {
    variant?: 'text' | 'card' | 'avatar' | 'chart';
    lines?: number;
}

const props = withDefaults(defineProps<Props>(), {
    variant: 'text',
    lines: 3
});
</script>

<template>
    <!-- Text Skeleton -->
    <div v-if="variant === 'text'" class="space-y-3 animate-pulse">
        <div v-for="i in lines" :key="i" class="h-4 bg-gray-200 rounded dark:bg-gray-700" :class="i === lines ? 'w-3/4' : 'w-full'" />
    </div>

    <!-- Card Skeleton -->
    <div v-else-if="variant === 'card'" class="animate-pulse">
        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6 space-y-4">
            <div class="h-6 bg-gray-200 rounded dark:bg-gray-700 w-1/3" />
            <div class="space-y-3">
                <div class="h-4 bg-gray-200 rounded dark:bg-gray-700 w-full" />
                <div class="h-4 bg-gray-200 rounded dark:bg-gray-700 w-5/6" />
                <div class="h-4 bg-gray-200 rounded dark:bg-gray-700 w-4/6" />
            </div>
        </div>
    </div>

    <!-- Avatar Skeleton -->
    <div v-else-if="variant === 'avatar'" class="animate-pulse flex items-center space-x-4">
        <div class="rounded-full bg-gray-200 dark:bg-gray-700 h-12 w-12" />
        <div class="flex-1 space-y-2">
            <div class="h-4 bg-gray-200 rounded dark:bg-gray-700 w-3/4" />
            <div class="h-3 bg-gray-200 rounded dark:bg-gray-700 w-1/2" />
        </div>
    </div>

    <!-- Chart Skeleton -->
    <div v-else-if="variant === 'chart'" class="animate-pulse">
        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
            <div class="h-6 bg-gray-200 rounded dark:bg-gray-700 w-1/4 mb-4" />
            <div class="h-48 bg-gray-200 rounded dark:bg-gray-700" />
        </div>
    </div>
</template>

<style scoped>
@keyframes pulse {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: 0.5;
    }
}

.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}
</style>
