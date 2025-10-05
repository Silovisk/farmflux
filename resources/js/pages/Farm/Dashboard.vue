<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Progress } from '@/components/ui/progress';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { 
    Thermometer, 
    Droplets, 
    Wind, 
    Sun, 
    Tractor,
    Sprout,
    TrendingUp,
    AlertTriangle,
    Leaf,
    Activity,
    Calendar,
    MapPin
} from 'lucide-vue-next';
import WeatherWidget from '@/components/WeatherWidget.vue';
import CropManagement from '@/components/CropManagement.vue';
import ActivityPanel from '@/components/ActivityPanel.vue';
import FarmStats from '@/components/FarmStats.vue';
import WeatherChart from '@/components/WeatherChart.vue';
import InfoTip from '@/components/InfoTip.vue';

interface Props {
    farm: {
        id: number;
        name: string;
        latitude: number;
        longitude: number;
        size_hectares: number;
        soil_quality: number;
        water_level: number;
        sustainability_score: number;
        total_yield: number;
        total_score: number;
        used_area: number;
        available_area: number;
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
    weather: {
        current?: {
            date: string;
            temperature_avg: number;
            temperature_min: number;
            temperature_max: number;
            precipitation: number;
            humidity: number;
            wind_speed: number;
            weather_condition: string;
            optimal_for_irrigation: boolean;
            optimal_for_fertilization: boolean;
        };
        forecast: Array<any>;
        history: Array<{
            date: string;
            temperature_avg: number;
            precipitation: number;
            humidity: number;
        }>;
    };
    activities: Array<any>;
    activity_types: Record<string, any>;
    crop_types: Record<string, any>;
}

const props = defineProps<Props>();

const isLoading = ref(false);

const breadcrumbs = [
    { title: 'Farm', href: '/farm' },
    { title: props.farm.name }
];

const farmHealthStatus = computed(() => {
    const score = props.farm.total_score;
    if (score >= 80) return { status: 'Excellent', color: 'text-green-600', bg: 'bg-green-100' };
    if (score >= 60) return { status: 'Good', color: 'text-blue-600', bg: 'bg-blue-100' };
    if (score >= 40) return { status: 'Average', color: 'text-yellow-600', bg: 'bg-yellow-100' };
    return { status: 'Needs Attention', color: 'text-red-600', bg: 'bg-red-100' };
});

const growingCrops = computed(() => props.crops.filter(crop => crop.status === 'growing'));
const harvestableCrops = computed(() => props.crops.filter(crop => crop.is_ready_for_harvest));

const refreshFarmData = async () => {
    isLoading.value = true;
    try {
        await router.reload();
    } finally {
        isLoading.value = false;
    }
};

const formatNumber = (num: number, decimals = 1) => {
    return new Intl.NumberFormat('en-US', { 
        minimumFractionDigits: decimals, 
        maximumFractionDigits: decimals 
    }).format(num);
};
</script>

<template>
    <Head title="Farm Dashboard" />
    
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6 space-y-6">
            <!-- Farm Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-gray-100">
                        {{ farm.name }}
                    </h1>
                    <div class="flex items-center mt-2 text-sm text-gray-600 dark:text-gray-400">
                        <MapPin class="h-4 w-4 mr-1" />
                        {{ formatNumber(farm.latitude, 4) }}, {{ formatNumber(farm.longitude, 4) }}
                        <span class="mx-2">•</span>
                        {{ formatNumber(farm.size_hectares) }} hectares
                    </div>
                </div>
                
                <div class="flex items-center gap-3">
                    <Badge :class="farmHealthStatus.bg + ' ' + farmHealthStatus.color">
                        {{ farmHealthStatus.status }}
                    </Badge>
                    <Button @click="refreshFarmData" :disabled="isLoading" variant="outline">
                        <Activity class="h-4 w-4 mr-2" />
                        {{ isLoading ? 'Updating...' : 'Refresh' }}
                    </Button>
                </div>
            </div>

            <!-- Key Alerts -->
            <div v-if="harvestableCrops.length > 0" class="space-y-2">
                <Alert class="border-green-200 bg-green-50 dark:border-green-800 dark:bg-green-950">
                    <Sprout class="h-4 w-4 text-green-600" />
                    <AlertDescription class="text-green-800 dark:text-green-200">
                        {{ harvestableCrops.length }} crop(s) ready for harvest! 
                        Don't wait too long or quality may decrease.
                    </AlertDescription>
                </Alert>
            </div>

            <!-- Weather Recommendations -->
            <div v-if="weather.current" class="space-y-2">
                <Alert v-if="weather.current.optimal_for_irrigation" class="border-blue-200 bg-blue-50 dark:border-blue-800 dark:bg-blue-950">
                    <Droplets class="h-4 w-4 text-blue-600" />
                    <AlertDescription class="text-blue-800 dark:text-blue-200">
                        Great conditions for irrigation! Low rainfall and moderate temperatures.
                    </AlertDescription>
                </Alert>
                
                <Alert v-if="weather.current.optimal_for_fertilization" class="border-green-200 bg-green-50 dark:border-green-800 dark:bg-green-950">
                    <Leaf class="h-4 w-4 text-green-600" />
                    <AlertDescription class="text-green-800 dark:text-green-200">
                        Optimal weather for fertilization! Plants can best absorb nutrients now.
                    </AlertDescription>
                </Alert>
            </div>

            <!-- Main Dashboard Grid -->
                        <!-- Educational Tip -->
            <InfoTip type="tip" title="NASA Data Integration">
                Your farm uses real climate data from NASA's POWER API. Weather conditions directly affect crop growth, irrigation needs, and fertilization effectiveness. Make decisions based on current weather forecasts!
            </InfoTip>
            
            <!-- Grid Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left Column: Stats, Weather, Activities -->
                <div class="lg:col-span-1 space-y-6">
                    <!-- Farm Statistics -->
                    <FarmStats :farm="farm" />
                    
                    <!-- Weather Widget -->
                    <WeatherWidget 
                        :current="weather.current" 
                        :forecast="weather.forecast"
                    />
                    
                    <!-- Activity Panel -->
                    <ActivityPanel 
                        :farm="farm"
                        :activity-types="activity_types"
                        :recent-activities="activities"
                        @activity-completed="refreshFarmData"
                    />
                </div>

                <!-- Right Column: Crops Management and Charts -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Weather Trends Chart -->
                    <WeatherChart 
                        v-if="weather.history && weather.history.length > 0"
                        :data="weather.history"
                        title="Climate Trends (NASA Data)"
                    />
                    
                    <!-- Crops Management -->
                    <CropManagement 
                        :farm="farm"
                        :crops="crops"
                        :crop-types="crop_types"
                        @crop-action="refreshFarmData"
                    />
                </div>
            </div>
        </div>
    </AppLayout>
</template>