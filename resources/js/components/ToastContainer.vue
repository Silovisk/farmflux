<script setup lang="ts">
import { useToast } from '@/composables/useToast';
import { X, CheckCircle2, AlertCircle, AlertTriangle, Info } from 'lucide-vue-next';

const { toasts, removeToast } = useToast();

const getIcon = (type: string) => {
    switch (type) {
        case 'success': return CheckCircle2;
        case 'error': return AlertCircle;
        case 'warning': return AlertTriangle;
        default: return Info;
    }
};

const getColorClasses = (type: string) => {
    switch (type) {
        case 'success':
            return 'bg-green-50 border-green-200 text-green-800 dark:bg-green-900/20 dark:border-green-800 dark:text-green-200';
        case 'error':
            return 'bg-red-50 border-red-200 text-red-800 dark:bg-red-900/20 dark:border-red-800 dark:text-red-200';
        case 'warning':
            return 'bg-yellow-50 border-yellow-200 text-yellow-800 dark:bg-yellow-900/20 dark:border-yellow-800 dark:text-yellow-200';
        default:
            return 'bg-blue-50 border-blue-200 text-blue-800 dark:bg-blue-900/20 dark:border-blue-800 dark:text-blue-200';
    }
};

const getIconColor = (type: string) => {
    switch (type) {
        case 'success': return 'text-green-600 dark:text-green-400';
        case 'error': return 'text-red-600 dark:text-red-400';
        case 'warning': return 'text-yellow-600 dark:text-yellow-400';
        default: return 'text-blue-600 dark:text-blue-400';
    }
};
</script>

<template>
    <div class="fixed top-4 right-4 z-50 flex flex-col gap-2 pointer-events-none">
        <TransitionGroup
            name="toast"
            tag="div"
            class="flex flex-col gap-2"
        >
            <div
                v-for="toast in toasts"
                :key="toast.id"
                :class="[
                    'pointer-events-auto flex items-center gap-3 p-4 rounded-lg border shadow-lg max-w-md',
                    'animate-in slide-in-from-right duration-300',
                    getColorClasses(toast.type)
                ]"
            >
                <component
                    :is="getIcon(toast.type)"
                    :class="['h-5 w-5 flex-shrink-0', getIconColor(toast.type)]"
                />
                <p class="flex-1 text-sm font-medium">{{ toast.message }}</p>
                <button
                    @click="removeToast(toast.id)"
                    class="flex-shrink-0 hover:opacity-70 transition-opacity"
                    aria-label="Close"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>

<style scoped>
.toast-enter-active,
.toast-leave-active {
    transition: all 0.3s ease;
}

.toast-enter-from {
    opacity: 0;
    transform: translateX(100%);
}

.toast-leave-to {
    opacity: 0;
    transform: translateX(100%);
}
</style>
