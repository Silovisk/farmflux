<script setup lang="ts">
import { computed } from 'vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { TrendingUp, TrendingDown, Droplets, Thermometer } from 'lucide-vue-next';

interface WeatherDataPoint {
    date: string;
    temperature_avg: number;
    precipitation: number;
    humidity: number;
}

interface Props {
    data: WeatherDataPoint[];
    title?: string;
}

const props = withDefaults(defineProps<Props>(), {
    title: 'Climate Trends'
});

// Calculate chart dimensions and scaling
const chartHeight = 200;
const chartWidth = 600;
const padding = { top: 20, right: 20, bottom: 40, left: 50 };

const temperatures = computed(() => props.data.map(d => d.temperature_avg));
const precipitation = computed(() => props.data.map(d => d.precipitation));

const tempMin = computed(() => Math.min(...temperatures.value));
const tempMax = computed(() => Math.max(...temperatures.value));
const precipMax = computed(() => Math.max(...precipitation.value, 1)); // Avoid division by zero

// Scale functions
const scaleTemp = (temp: number) => {
    const range = tempMax.value - tempMin.value || 1;
    const normalized = (temp - tempMin.value) / range;
    return chartHeight - padding.bottom - (normalized * (chartHeight - padding.top - padding.bottom));
};

const scalePrecip = (precip: number) => {
    const normalized = precip / precipMax.value;
    return (1 - normalized) * (chartHeight - padding.top - padding.bottom);
};

const scaleX = (index: number) => {
    const plotWidth = chartWidth - padding.left - padding.right;
    return padding.left + (index / (props.data.length - 1 || 1)) * plotWidth;
};

// Generate SVG paths
const temperaturePath = computed(() => {
    if (props.data.length === 0) return '';
    
    const points = props.data.map((d, i) => {
        const x = scaleX(i);
        const y = scaleTemp(d.temperature_avg);
        return `${i === 0 ? 'M' : 'L'} ${x} ${y}`;
    }).join(' ');
    
    return points;
});

const precipitationBars = computed(() => {
    return props.data.map((d, i) => {
        const x = scaleX(i);
        const barHeight = (chartHeight - padding.bottom - padding.top) * (d.precipitation / (precipMax.value || 1));
        const y = chartHeight - padding.bottom - barHeight;
        const width = Math.max(8, (chartWidth - padding.left - padding.right) / props.data.length * 0.6);
        
        return {
            x: x - width / 2,
            y,
            width,
            height: barHeight,
            value: d.precipitation
        };
    });
});

// Format date for display
const formatDate = (dateStr: string) => {
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
};

// Calculate statistics
const avgTemp = computed(() => {
    const sum = temperatures.value.reduce((a, b) => Number(a) + Number(b), 0);
    return (sum / temperatures.value.length).toFixed(1);
});

const totalPrecip = computed(() => {
    const sum = precipitation.value.reduce((a, b) => Number(a) + Number(b), 0);
    return Number(sum).toFixed(1);
});

const trend = computed(() => {
    if (temperatures.value.length < 2) return 'stable';
    const first = temperatures.value[0];
    const last = temperatures.value[temperatures.value.length - 1];
    const diff = last - first;
    if (Math.abs(diff) < 2) return 'stable';
    return diff > 0 ? 'warming' : 'cooling';
});

// Filter labels to show only ~7 dates
const visibleLabels = computed(() => {
    const step = Math.ceil(props.data.length / 7);
    return props.data.map((d, i) => ({
        ...d,
        index: i,
        visible: i % step === 0 || i === props.data.length - 1
    })).filter(item => item.visible);
});
</script>

<template>
    <Card>
        <CardHeader>
            <div class="flex items-center justify-between">
                <div>
                    <CardTitle class="flex items-center gap-2">
                        <Thermometer class="h-5 w-5" />
                        {{ title }}
                    </CardTitle>
                    <CardDescription>
                        Last {{ data.length }} days of weather data
                    </CardDescription>
                </div>
                
                <div class="flex gap-2">
                    <Badge v-if="trend === 'warming'" variant="destructive">
                        <TrendingUp class="h-3 w-3 mr-1" />
                        Warming
                    </Badge>
                    <Badge v-else-if="trend === 'cooling'" variant="default">
                        <TrendingDown class="h-3 w-3 mr-1" />
                        Cooling
                    </Badge>
                    <Badge v-else variant="secondary">Stable</Badge>
                </div>
            </div>
        </CardHeader>
        
        <CardContent>
            <!-- Statistics -->
            <div class="grid grid-cols-2 gap-4 mb-6">
                <div class="p-3 bg-blue-50 rounded-lg dark:bg-blue-900/20">
                    <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                        <Thermometer class="h-4 w-4" />
                        Avg Temperature
                    </div>
                    <div class="text-2xl font-bold text-blue-600 dark:text-blue-400">
                        {{ avgTemp }}°C
                    </div>
                </div>
                
                <div class="p-3 bg-blue-50 rounded-lg dark:bg-blue-900/20">
                    <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                        <Droplets class="h-4 w-4" />
                        Total Rainfall
                    </div>
                    <div class="text-2xl font-bold text-blue-600 dark:text-blue-400">
                        {{ totalPrecip }}mm
                    </div>
                </div>
            </div>
            
            <!-- Chart -->
            <div class="w-full overflow-x-auto">
                <svg :width="chartWidth" :height="chartHeight" class="w-full" style="min-width: 600px;">
                    <!-- Grid lines -->
                    <g class="grid" opacity="0.1">
                        <line v-for="i in 5" :key="`grid-${i}`"
                              :x1="padding.left"
                              :y1="padding.top + (chartHeight - padding.top - padding.bottom) * i / 5"
                              :x2="chartWidth - padding.right"
                              :y2="padding.top + (chartHeight - padding.top - padding.bottom) * i / 5"
                              stroke="currentColor"
                        />
                    </g>
                    
                    <!-- Precipitation bars (background) -->
                    <g class="precipitation-bars">
                        <rect v-for="(bar, i) in precipitationBars" :key="`bar-${i}`"
                              :x="bar.x"
                              :y="bar.y"
                              :width="bar.width"
                              :height="bar.height"
                              class="fill-blue-200 dark:fill-blue-800"
                              opacity="0.3"
                        />
                    </g>
                    
                    <!-- Temperature line -->
                    <g class="temperature-line">
                        <path :d="temperaturePath"
                              fill="none"
                              stroke="rgb(239, 68, 68)"
                              stroke-width="3"
                              stroke-linecap="round"
                              stroke-linejoin="round"
                        />
                        
                        <!-- Temperature points -->
                        <circle v-for="(d, i) in data" :key="`point-${i}`"
                                :cx="scaleX(i)"
                                :cy="scaleTemp(d.temperature_avg)"
                                r="4"
                                fill="rgb(239, 68, 68)"
                        />
                    </g>
                    
                    <!-- X-axis labels -->
                    <g class="x-axis">
                        <text v-for="item in visibleLabels" :key="`label-${item.index}`"
                              :x="scaleX(item.index)"
                              :y="chartHeight - 10"
                              text-anchor="middle"
                              class="text-xs fill-current text-gray-600 dark:text-gray-400"
                        >
                            {{ formatDate(item.date) }}
                        </text>
                    </g>
                    
                    <!-- Y-axis labels (Temperature) -->
                    <g class="y-axis-temp">
                        <text v-for="i in 5" :key="`temp-label-${i}`"
                              :x="padding.left - 10"
                              :y="padding.top + (chartHeight - padding.top - padding.bottom) * i / 5"
                              text-anchor="end"
                              dominant-baseline="middle"
                              class="text-xs fill-red-500"
                        >
                            {{ (tempMax - (tempMax - tempMin) * i / 5).toFixed(0) }}°
                        </text>
                    </g>
                </svg>
            </div>
            
            <!-- Legend -->
            <div class="flex items-center justify-center gap-6 mt-4 text-sm">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-0.5 bg-red-500"></div>
                    <span class="text-gray-600 dark:text-gray-400">Temperature</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-3 bg-blue-200 dark:bg-blue-800 opacity-30"></div>
                    <span class="text-gray-600 dark:text-gray-400">Precipitation</span>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
