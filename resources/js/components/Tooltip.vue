<script setup lang="ts">
import { ref } from 'vue';
import { Info } from 'lucide-vue-next';

interface Props {
    content: string;
    position?: 'top' | 'bottom' | 'left' | 'right';
}

const props = withDefaults(defineProps<Props>(), {
    position: 'top'
});

const isVisible = ref(false);

const positionClasses = {
    top: 'bottom-full left-1/2 -translate-x-1/2 mb-2',
    bottom: 'top-full left-1/2 -translate-x-1/2 mt-2',
    left: 'right-full top-1/2 -translate-y-1/2 mr-2',
    right: 'left-full top-1/2 -translate-y-1/2 ml-2'
};
</script>

<template>
    <div class="relative inline-block">
        <button
            type="button"
            @mouseenter="isVisible = true"
            @mouseleave="isVisible = false"
            @focus="isVisible = true"
            @blur="isVisible = false"
            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 rounded-full"
        >
            <Info class="h-4 w-4" />
        </button>
        
        <Transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0 scale-95"
            enter-to-class="opacity-100 scale-100"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95"
        >
            <div
                v-if="isVisible"
                :class="[
                    'absolute z-50 px-3 py-2 text-sm font-medium text-white bg-gray-900 rounded-lg shadow-lg dark:bg-gray-700 whitespace-nowrap pointer-events-none',
                    positionClasses[position]
                ]"
            >
                {{ content }}
                <div
                    :class="[
                        'absolute w-2 h-2 bg-gray-900 dark:bg-gray-700 rotate-45',
                        position === 'top' && 'bottom-[-4px] left-1/2 -translate-x-1/2',
                        position === 'bottom' && 'top-[-4px] left-1/2 -translate-x-1/2',
                        position === 'left' && 'right-[-4px] top-1/2 -translate-y-1/2',
                        position === 'right' && 'left-[-4px] top-1/2 -translate-y-1/2'
                    ]"
                />
            </div>
        </Transition>
    </div>
</template>
