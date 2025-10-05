<script setup lang="ts">
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Badge } from '@/components/ui/badge';
import { Progress } from '@/components/ui/progress';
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
import { 
    Sprout, 
    Plus,
    ShoppingCart,
    Calendar,
    TrendingUp,
    AlertTriangle,
    Leaf
} from 'lucide-vue-next';

interface Props {
    farm: {
        id: number;
        available_area: number;
        size_hectares: number;
    };
    crops: Array<{
        id: number;
        type: string;
        status: string;
        area_hectares: number;
        health: number;
        days_planted: number;
        growth_stage: string;
        expected_yield: number;
        is_ready_for_harvest: boolean;
    }>;
    cropTypes: Record<string, {
        growth_days: number;
        yield_per_hectare: number;
    }>;
}

const props = defineProps<Props>();
const emit = defineEmits(['crop-action']);

const isPlantDialogOpen = ref(false);
const isPlanting = ref(false);
const isHarvesting = ref(false);

const plantForm = ref({
    type: '',
    area_hectares: 1,
});

const growingCrops = computed(() => props.crops.filter(crop => crop.status === 'growing'));
const harvestableCrops = computed(() => props.crops.filter(crop => crop.is_ready_for_harvest));

const getCropIcon = (type: string) => {
    // Return appropriate crop icon based on type
    return Sprout; // Using generic sprout for all crops
};

const getGrowthStageColor = (stage: string) => {
    const colors = {
        'seedling': 'bg-yellow-100 text-yellow-800',
        'vegetative': 'bg-green-100 text-green-800',
        'flowering': 'bg-purple-100 text-purple-800',
        'fruiting': 'bg-orange-100 text-orange-800',
        'mature': 'bg-blue-100 text-blue-800',
    };
    return colors[stage as keyof typeof colors] || 'bg-gray-100 text-gray-800';
};

const getHealthColor = (health: number) => {
    if (health >= 80) return 'text-green-600';
    if (health >= 60) return 'text-yellow-600';
    return 'text-red-600';
};

const plantCrop = () => {
    if (!plantForm.value.type || plantForm.value.area_hectares <= 0) return;

    isPlanting.value = true;
    
    router.post(`/farm/${props.farm.id}/plant`, plantForm.value, {
        preserveScroll: true,
        onSuccess: () => {
            // Reset form
            plantForm.value = { type: '', area_hectares: 1 };
            isPlantDialogOpen.value = false;
            emit('crop-action');
        },
        onError: (errors) => {
            console.error('Error planting crop:', errors);
        },
        onFinish: () => {
            isPlanting.value = false;
        }
    });
};

const harvestCrop = async (cropId: number) => {
    isHarvesting.value = true;
    
    try {
        const response = await fetch(`/crop/${cropId}/harvest`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Show harvest results (could be a toast notification)
            console.log('Harvest successful:', result);
            emit('crop-action');
        }
    } catch (error) {
        console.error('Error harvesting crop:', error);
    } finally {
        isHarvesting.value = false;
    }
};

const formatCropName = (type: string) => {
    return type.charAt(0).toUpperCase() + type.slice(1);
};

const getGrowthStageIndex = (stage: string) => {
    const stages = ['seedling', 'vegetative', 'flowering', 'fruiting', 'mature'];
    return stages.indexOf(stage);
};
</script>

<template>
    <Card>
        <CardHeader>
            <div class="flex items-center justify-between">
                <div>
                    <CardTitle class="flex items-center gap-2">
                        <Sprout class="h-5 w-5" />
                        Crop Management
                    </CardTitle>
                    <CardDescription>
                        Manage your crops and monitor their growth
                    </CardDescription>
                </div>
                
                <Dialog v-model:open="isPlantDialogOpen">
                    <DialogTrigger as-child>
                        <Button>
                            <Plus class="h-4 w-4 mr-2" />
                            Plant Crop
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Plant New Crop</DialogTitle>
                            <DialogDescription>
                                Choose a crop type and area to plant. Available area: {{ Math.round(farm.available_area * 10) / 10 }} hectares
                            </DialogDescription>
                        </DialogHeader>
                        
                        <div class="space-y-4">
                            <div class="space-y-2">
                                <Label for="crop-type">Crop Type</Label>
                                <select v-model="plantForm.type" class="w-full p-2 border border-gray-300 rounded-md dark:border-gray-600 dark:bg-gray-800">
                                    <option value="">Select a crop type</option>
                                    <option 
                                        v-for="(data, type) in cropTypes" 
                                        :key="type" 
                                        :value="type"
                                    >
                                        {{ formatCropName(type) }} 
                                        ({{ data.yield_per_hectare }}t/ha, {{ data.growth_days }} days)
                                    </option>
                                </select>
                            </div>
                            
                            <div class="space-y-2">
                                <Label for="area">Area (Hectares)</Label>
                                <Input
                                    id="area"
                                    v-model="plantForm.area_hectares"
                                    type="number"
                                    step="0.1"
                                    min="0.1"
                                    :max="farm.available_area"
                                />
                            </div>
                            
                            <div class="flex gap-2">
                                <Button 
                                    @click="plantCrop"
                                    :disabled="isPlanting || !plantForm.type || plantForm.area_hectares <= 0"
                                    class="flex-1"
                                >
                                    <Leaf class="h-4 w-4 mr-2" />
                                    {{ isPlanting ? 'Planting...' : 'Plant Crop' }}
                                </Button>
                                <Button 
                                    variant="outline" 
                                    @click="isPlantDialogOpen = false"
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
            <!-- Harvest Alert -->
            <Alert v-if="harvestableCrops.length > 0" class="mb-4 border-green-200 bg-green-50">
                <ShoppingCart class="h-4 w-4 text-green-600" />
                <AlertDescription class="text-green-800">
                    {{ harvestableCrops.length }} crop(s) ready for harvest!
                </AlertDescription>
            </Alert>
            
            <!-- Growing Crops -->
            <div v-if="growingCrops.length > 0" class="space-y-4">
                <h3 class="text-lg font-semibold mb-3">Active Crops</h3>
                
                <div class="grid gap-4">
                    <div 
                        v-for="crop in growingCrops" 
                        :key="crop.id"
                        class="p-4 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-all duration-300 hover:shadow-lg hover:scale-[1.01] hover:border-green-300 dark:hover:border-green-700 group"
                    >
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-3">
                                <component :is="getCropIcon(crop.type)" class="h-6 w-6 text-green-600 transition-transform duration-300 group-hover:scale-110 group-hover:rotate-6" />
                                <div>
                                    <h4 class="font-medium">{{ formatCropName(crop.type) }}</h4>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ crop.area_hectares }} hectares • {{ crop.days_planted }} days old
                                    </p>
                                </div>
                            </div>
                            
                            <div class="flex items-center gap-2">
                                <Badge :class="getGrowthStageColor(crop.growth_stage)">
                                    {{ crop.growth_stage }}
                                </Badge>
                                
                                <Button
                                    v-if="crop.is_ready_for_harvest"
                                    @click="harvestCrop(crop.id)"
                                    :disabled="isHarvesting"
                                    size="sm"
                                    class="bg-green-600 hover:bg-green-700"
                                >
                                    <ShoppingCart class="h-4 w-4 mr-1" />
                                    Harvest
                                </Button>
                            </div>
                        </div>
                        
                        <!-- Crop Health -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600 dark:text-gray-400">Health</span>
                                <span :class="['font-medium', getHealthColor(crop.health)]">
                                    {{ Math.round(crop.health) }}%
                                </span>
                            </div>
                            <Progress :value="crop.health" class="h-2" />
                        </div>
                        
                        <!-- Expected Yield -->
                        <div class="flex items-center justify-between text-sm mt-2">
                            <span class="text-gray-600 dark:text-gray-400">Expected Yield</span>
                            <span class="font-medium">{{ Math.round(crop.expected_yield * 10) / 10 }} tons</span>
                        </div>
                        
                        <!-- Growth Progress Indicator -->
                        <div class="mt-3 flex items-center gap-1">
                            <div v-for="stage in ['seedling', 'vegetative', 'flowering', 'fruiting', 'mature']" 
                                 :key="stage" 
                                 class="h-2 flex-1 rounded"
                                 :class="getGrowthStageIndex(stage) <= getGrowthStageIndex(crop.growth_stage) 
                                     ? 'bg-green-500' 
                                     : 'bg-gray-200 dark:bg-gray-700'"
                            />
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Empty State -->
            <div v-else class="text-center py-12">
                <div class="relative inline-block">
                    <Sprout class="h-16 w-16 text-gray-300 dark:text-gray-600 mx-auto mb-4 animate-bounce" />
                    <div class="absolute -top-1 -right-1 h-6 w-6 bg-green-500 rounded-full animate-ping" />
                </div>
                <h3 class="text-xl font-semibold text-gray-900 dark:text-gray-100 mb-2">
                    Your Farm is Ready!
                </h3>
                <p class="text-gray-600 dark:text-gray-400 mb-6 max-w-md mx-auto">
                    Start your agricultural journey by planting your first crop. 
                    Check the weather data from NASA and choose the best crop for current conditions!
                </p>
                <div class="flex flex-col sm:flex-row gap-3 justify-center items-center">
                    <Button 
                        @click="isPlantDialogOpen = true"
                        class="bg-green-600 hover:bg-green-700 shadow-lg hover:shadow-xl transition-all duration-300 transform hover:scale-105"
                    >
                        <Leaf class="h-4 w-4 mr-2" />
                        Plant Your First Crop
                    </Button>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        💡 Tip: Corn and wheat are great starter crops!
                    </p>
                </div>
            </div>
        </CardContent>
    </Card>
</template>