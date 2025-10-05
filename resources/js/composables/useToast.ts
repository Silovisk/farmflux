import { ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';

export interface Toast {
    id: string;
    type: 'success' | 'error' | 'warning' | 'info';
    message: string;
}

const toasts = ref<Toast[]>([]);

export function useToast() {
    const page = usePage();

    // Watch for flash messages from backend
    watch(
        () => page.props,
        (props: any) => {
            if (props.flash?.success) {
                showToast(props.flash.success, 'success');
            }
            if (props.flash?.error) {
                showToast(props.flash.error, 'error');
            }
            if (props.flash?.warning) {
                showToast(props.flash.warning, 'warning');
            }
            if (props.flash?.info) {
                showToast(props.flash.info, 'info');
            }
        },
        { deep: true, immediate: true }
    );

    const showToast = (message: string, type: Toast['type'] = 'info') => {
        const id = Math.random().toString(36).substring(7);
        const toast: Toast = { id, type, message };
        
        toasts.value.push(toast);

        // Auto remove after 5 seconds
        setTimeout(() => {
            removeToast(id);
        }, 5000);
    };

    const removeToast = (id: string) => {
        const index = toasts.value.findIndex(t => t.id === id);
        if (index > -1) {
            toasts.value.splice(index, 1);
        }
    };

    return {
        toasts,
        showToast,
        removeToast,
    };
}
