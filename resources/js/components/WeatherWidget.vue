<script setup lang="ts">
import { computed } from 'vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { 
    Thermometer, 
    Droplets, 
    Wind, 
    Sun,
    Cloud,
    CloudRain,
    Snowflake
} from 'lucide-vue-next';

interface Props {
    current?: {
        date: string;
        temperature_avg: number;
        temperature_min: number;
        temperature_max: number;
        precipitation: number;
        humidity: number;
        wind_speed: number;
        weather_condition: string;
    };
    forecast: Array<{
        date: string;
        temperature_avg: number;
        precipitation: number;
        weather_condition: string;
    }>;
}

const props = defineProps<Props>();

const weatherIcon = computed(() => {
    if (!props.current) return Sun;
    
    switch (props.current.weather_condition) {
        case 'rainy': return CloudRain;
        case 'cold': return Snowflake;
        case 'hot': return Sun;
        case 'windy': return Wind;
        default: return Sun;
    }
});

const weatherConditionColor = computed(() => {
    if (!props.current) return 'bg-gray-100 text-gray-700';
    
    switch (props.current.weather_condition) {
        case 'rainy': return 'bg-blue-100 text-blue-700';
        case 'cold': return 'bg-cyan-100 text-cyan-700';
        case 'hot': return 'bg-red-100 text-red-700';
        case 'windy': return 'bg-yellow-100 text-yellow-700';
        default: return 'bg-green-100 text-green-700';
    }
});

const formatTemp = (temp: number) => `${Math.round(temp)}°C`;
const formatDate = (date: string) => new Date(date).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle class="flex items-center gap-2">
                <component :is="weatherIcon" class="h-5 w-5" />
                Weather Data
            </CardTitle>
            <CardDescription>Real-time conditions from NASA satellites</CardDescription>
        </CardHeader>
        
        <CardContent>
            <div v-if="current" class="space-y-4">
                <!-- Current Weather -->
                <div class="text-center group">
                    <div class="text-3xl font-bold transition-all duration-300 group-hover:scale-110">
                        {{ formatTemp(current.temperature_avg) }}
                    </div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">
                        {{ formatTemp(current.temperature_min) }} / {{ formatTemp(current.temperature_max) }}
                    </div>
                    <Badge :class="weatherConditionColor" class="mt-2 transition-all duration-300 hover:scale-105">
                        {{ current.weather_condition }}
                    </Badge>
                </div>
                
                <!-- Weather Details -->
                <div class="grid grid-cols-2 gap-4 pt-4 border-t">
                    <div class="flex items-center gap-2 group transition-all duration-300 hover:scale-105 cursor-pointer">
                        <Droplets class="h-4 w-4 text-blue-500 transition-transform duration-300 group-hover:animate-bounce" />
                        <div class="text-sm">
                            <div class="font-medium">{{ current.precipitation }}mm</div>
                            <div class="text-gray-600 dark:text-gray-400">Rainfall</div>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-2 group transition-all duration-300 hover:scale-105 cursor-pointer">
                        <Wind class="h-4 w-4 text-gray-500 transition-transform duration-300 group-hover:animate-pulse" />
                        <div class="text-sm">
                            <div class="font-medium">{{ Math.round(current.wind_speed * 10) / 10 }}m/s</div>
                            <div class="text-gray-600 dark:text-gray-400">Wind Speed</div>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-2">
                        <Thermometer class="h-4 w-4 text-red-500" />
                        <div class="text-sm">
                            <div class="font-medium">{{ Math.round(current.humidity) }}%</div>
                            <div class="text-gray-600 dark:text-gray-400">Humidity</div>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-2">
                        <Sun class="h-4 w-4 text-yellow-500" />
                        <div class="text-sm">
                            <div class="font-medium">NASA</div>
                            <div class="text-gray-600 dark:text-gray-400">Data Source</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- 5-Day Forecast -->
            <div v-if="forecast.length > 0" class="mt-6 pt-4 border-t">
                <h4 class="text-sm font-medium mb-3">5-Day Forecast</h4>
                <div class="space-y-2">
                    <div 
                        v-for="day in forecast.slice(0, 5)" 
                        :key="day.date"
                        class="flex items-center justify-between text-sm"
                    >
                        <span class="text-gray-600 dark:text-gray-400">
                            {{ formatDate(day.date) }}
                        </span>
                        <div class="flex items-center gap-2">
                            <span class="font-medium">{{ formatTemp(day.temperature_avg) }}</span>
                            <Droplets v-if="day.precipitation > 1" class="h-3 w-3 text-blue-500" />
                        </div>
                    </div>
                </div>
            </div>
            
            <div v-if="!current" class="text-center py-4 text-gray-500">
                Loading weather data...
            </div>
        </CardContent>
    </Card>
</template>