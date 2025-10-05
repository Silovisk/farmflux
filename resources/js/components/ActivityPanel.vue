<script setup lang="ts">
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Alert, AlertDescription } from '@/components/ui/alert';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
// Using native select for now
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { 
    Activity, 
    Plus,
    Droplets,
    Sprout,
    Users,
    TrendingUp,
    TrendingDown,
    Clock,
    DollarSign
} from 'lucide-vue-next';

interface Props {
    farm: {
        id: number;
    };
    activityTypes: Record<string, Record<string, {
        impact: number;
        cost_per_hectare: number;
    }>>;
    recentActivities: Array<{
        id: number;
        type: string;
        action: string;
        amount: number;
        cost: number;
        environmental_impact: number;
        performed_at: string;
        effects?: {
            sustainability_impact: number;
        };
    }>;
}

const props = defineProps<Props>();
const emit = defineEmits(['activity-completed']);

const isActivityDialogOpen = ref(false);
const isPerforming = ref(false);

const activityForm = ref({
    type: '',
    action: '',
    amount: 1,
    notes: '',
});

const availableActions = computed(() => {
    if (!activityForm.value.type || !props.activityTypes[activityForm.value.type]) {
        return {};
    }
    return props.activityTypes[activityForm.value.type];
});

const selectedActionData = computed(() => {
    if (!activityForm.value.action || !availableActions.value[activityForm.value.action]) {
        return null;
    }
    return availableActions.value[activityForm.value.action];
});

const estimatedCost = computed(() => {
    if (!selectedActionData.value) return 0;
    return selectedActionData.value.cost_per_hectare * activityForm.value.amount;
});

const performActivity = () => {
    if (!activityForm.value.type || !activityForm.value.action) return;

    isPerforming.value = true;
    
    router.post(`/farm/${props.farm.id}/activity`, activityForm.value, {
        onSuccess: () => {
            // Reset form
            activityForm.value = {
                type: '',
                action: '',
                amount: 1,
                notes: '',
            };
            isActivityDialogOpen.value = false;
            emit('activity-completed');
        },
        onError: (errors) => {
            console.error('Activity failed:', errors);
        },
        onFinish: () => {
            isPerforming.value = false;
        },
    });
};

const getActivityIcon = (type: string) => {
    const icons = {
        'fertilization': Sprout,
        'irrigation': Droplets,
        'livestock_management': Users,
    };
    return icons[type as keyof typeof icons] || Activity;
};

const getImpactColor = (impact: number) => {
    if (impact > 0) return 'text-green-600';
    if (impact < 0) return 'text-red-600';
    return 'text-gray-600';
};

const getImpactIcon = (impact: number) => {
    return impact > 0 ? TrendingUp : TrendingDown;
};

const formatActivityName = (type: string) => {
    return type.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
};

const formatActionName = (action: string) => {
    return action.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
};

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<template>
    <Card>
        <CardHeader>
            <div class="flex items-center justify-between">
                <div>
                    <CardTitle class="flex items-center gap-2">
                        <Activity class="h-5 w-5" />
                        Farm Activities
                    </CardTitle>
                    <CardDescription>
                        Perform sustainable farming activities
                    </CardDescription>
                </div>
                
                <Dialog v-model:open="isActivityDialogOpen">
                    <DialogTrigger as-child>
                        <Button>
                            <Plus class="h-4 w-4 mr-2" />
                            New Activity
                        </Button>
                    </DialogTrigger>
                    <DialogContent class="max-w-md">
                        <DialogHeader>
                            <DialogTitle>Perform Farm Activity</DialogTitle>
                            <DialogDescription>
                                Choose an activity to improve your farm's productivity
                            </DialogDescription>
                        </DialogHeader>
                        
                        <div class="space-y-4">
                            <div class="space-y-2">
                                <Label for="activity-type">Activity Type</Label>
                                <select v-model="activityForm.type" class="w-full p-2 border border-gray-300 rounded-md dark:border-gray-600 dark:bg-gray-800">
                                    <option value="">Select activity type</option>
                                    <option value="fertilization">Fertilization</option>
                                    <option value="irrigation">Irrigation</option>
                                    <option value="livestock_management">Livestock Management</option>
                                </select>
                            </div>
                            
                            <div v-if="activityForm.type" class="space-y-2">
                                <Label for="activity-action">Specific Action</Label>
                                <select v-model="activityForm.action" class="w-full p-2 border border-gray-300 rounded-md dark:border-gray-600 dark:bg-gray-800">
                                    <option value="">Select action</option>
                                    <option 
                                        v-for="(data, action) in availableActions" 
                                        :key="action" 
                                        :value="action"
                                    >
                                        {{ formatActionName(action) }} ({{ data.impact > 0 ? '+' : '' }}{{ data.impact }} impact, ${{ data.cost_per_hectare }}/ha)
                                    </option>
                                </select>
                            </div>
                            
                            <div v-if="activityForm.action" class="space-y-2">
                                <Label for="amount">Area/Amount (Hectares)</Label>
                                <Input
                                    id="amount"
                                    v-model="activityForm.amount"
                                    type="number"
                                    step="0.1"
                                    min="0.1"
                                    max="100"
                                />
                            </div>
                            
                            <div class="space-y-2">
                                <Label for="notes">Notes (Optional)</Label>
                                <Textarea
                                    id="notes"
                                    v-model="activityForm.notes"
                                    placeholder="Add any notes about this activity..."
                                    :rows="2"
                                />
                            </div>
                            
                            <!-- Activity Preview -->
                            <div v-if="selectedActionData" class="p-3 bg-gray-50 rounded-lg dark:bg-gray-800">
                                <h4 class="text-sm font-medium mb-2">Activity Preview</h4>
                                <div class="space-y-1 text-sm">
                                    <div class="flex justify-between">
                                        <span class="text-gray-600 dark:text-gray-400">Environmental Impact:</span>
                                        <span :class="getImpactColor(selectedActionData.impact)">
                                            {{ selectedActionData.impact > 0 ? '+' : '' }}{{ selectedActionData.impact }}
                                        </span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600 dark:text-gray-400">Estimated Cost:</span>
                                        <span class="font-medium">${{ Math.round(estimatedCost) }}</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex gap-2">
                                <Button 
                                    @click="performActivity"
                                    :disabled="isPerforming || !activityForm.type || !activityForm.action"
                                    class="flex-1"
                                >
                                    <Activity class="h-4 w-4 mr-2" />
                                    {{ isPerforming ? 'Performing...' : 'Perform Activity' }}
                                </Button>
                                <Button 
                                    variant="outline" 
                                    @click="isActivityDialogOpen = false"
                                    class="flex-1"
                                >
                                    Cancel
                                </Button>
                            </div>
                        </div>
                    </DialogContent>
                </Dialog>
            </div>
        </CardHeader>
        
        <CardContent>
            <!-- Recent Activities -->
            <div v-if="recentActivities.length > 0" class="space-y-3">
                <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Recent Activities</h3>
                
                <div 
                    v-for="activity in recentActivities.slice(0, 5)" 
                    :key="activity.id"
                    class="flex items-center justify-between p-3 bg-gray-50 rounded-lg dark:bg-gray-800"
                >
                    <div class="flex items-center gap-3">
                        <component 
                            :is="getActivityIcon(activity.type)" 
                            class="h-4 w-4 text-gray-600 dark:text-gray-400" 
                        />
                        <div>
                            <div class="text-sm font-medium">
                                {{ formatActionName(activity.action) }}
                            </div>
                            <div class="text-xs text-gray-600 dark:text-gray-400">
                                {{ formatDate(activity.performed_at) }}
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-2">
                        <component
                            :is="getImpactIcon(activity.environmental_impact)"
                            :class="['h-3 w-3', getImpactColor(activity.environmental_impact)]"
                        />
                        <span class="text-xs font-medium">${{ Math.round(activity.cost) }}</span>
                    </div>
                </div>
            </div>
            
            <!-- Empty State -->
            <div v-else class="text-center py-6">
                <Activity class="h-8 w-8 text-gray-400 mx-auto mb-2" />
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    No activities yet. Start by performing your first farm activity!
                </p>
            </div>
        </CardContent>
    </Card>
</template>