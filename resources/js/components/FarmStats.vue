<script setup lang="ts">
import { computed } from 'vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Progress } from '@/components/ui/progress';
import { Badge } from '@/components/ui/badge';
import Tooltip from '@/components/Tooltip.vue';
import { 
    TrendingUp,
    Droplets,
    Leaf,
    BarChart3,
    Target,
    Award,
    TrendingDown
} from 'lucide-vue-next';

interface Props {
    farm: {
        soil_quality: number;
        water_level: number;
        sustainability_score: number;
        total_yield: number;
        total_score: number;
        size_hectares: number;
        used_area: number;
        available_area: number;
    };
}

const props = defineProps<Props>();

const getScoreColor = (score: number) => {
    if (score >= 80) return 'text-green-600';
    if (score >= 60) return 'text-blue-600';
    if (score >= 40) return 'text-yellow-600';
    return 'text-red-600';
};

const getProgressColor = (score: number) => {
    if (score >= 80) return 'bg-green-500';
    if (score >= 60) return 'bg-blue-500';
    if (score >= 40) return 'bg-yellow-500';
    return 'bg-red-500';
};

const landUsagePercentage = computed(() => 
    (props.farm.used_area / props.farm.size_hectares) * 100
);

const sustainabilityGrade = computed(() => {
    const score = props.farm.sustainability_score;
    if (score >= 90) return 'A+';
    if (score >= 80) return 'A';
    if (score >= 70) return 'B+';
    if (score >= 60) return 'B';
    if (score >= 50) return 'C+';
    if (score >= 40) return 'C';
    return 'D';
});
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle class="flex items-center gap-2">
                <BarChart3 class="h-5 w-5" />
                Farm Performance
            </CardTitle>
            <CardDescription>Key metrics for your farm's health</CardDescription>
        </CardHeader>
        
        <CardContent class="space-y-6">
            <!-- Overall Score -->
            <div class="text-center p-4 bg-gray-50 rounded-lg dark:bg-gray-800">
                <div class="flex items-center justify-center gap-2 mb-2">
                    <Award class="h-5 w-5 text-yellow-500" />
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Overall Score</span>
                </div>
                <div :class="['text-3xl font-bold', getScoreColor(farm.total_score)]">
                    {{ Math.round(farm.total_score) }}
                </div>
                <div class="text-sm text-gray-600 dark:text-gray-400">out of 100</div>
            </div>
            
            <!-- Soil Quality -->
            <div class="space-y-2 group transition-all duration-300 hover:scale-[1.02]">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Leaf class="h-4 w-4 text-green-500 transition-transform duration-300 group-hover:scale-110" />
                        <span class="text-sm font-medium">Soil Quality</span>
                        <Tooltip content="Soil nutrients and organic matter. Fertilize to improve." />
                    </div>
                    <span :class="['text-sm font-medium transition-all duration-300', getScoreColor(farm.soil_quality)]">
                        {{ Math.round(farm.soil_quality) }}%
                    </span>
                </div>
                <div class="relative">
                    <Progress 
                        :value="farm.soil_quality" 
                        :class="getProgressColor(farm.soil_quality)"
                        class="h-2 transition-all duration-500"
                    />
                    <div 
                        v-if="farm.soil_quality < 60" 
                        class="absolute -top-8 right-0 text-xs text-orange-600 dark:text-orange-400 animate-pulse"
                    >
                        Consider fertilizing!
                    </div>
                </div>
            </div>
            
            <!-- Water Management -->
            <div class="space-y-2 group transition-all duration-300 hover:scale-[1.02]">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Droplets class="h-4 w-4 text-blue-500 transition-transform duration-300 group-hover:scale-110" />
                        <span class="text-sm font-medium">Water Level</span>
                        <Tooltip content="Soil moisture levels. Irrigate when low." />
                    </div>
                    <span :class="['text-sm font-medium transition-all duration-300', getScoreColor(farm.water_level)]">
                        {{ Math.round(farm.water_level) }}%
                    </span>
                </div>
                <div class="relative">
                    <Progress 
                        :value="farm.water_level" 
                        :class="getProgressColor(farm.water_level)"
                        class="h-2 transition-all duration-500"
                    />
                    <div 
                        v-if="farm.water_level < 40" 
                        class="absolute -top-8 right-0 text-xs text-red-600 dark:text-red-400 animate-pulse"
                    >
                        Water needed!
                    </div>
                </div>
            </div>
            
            <!-- Sustainability -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <Target class="h-4 w-4 text-purple-500" />
                        <span class="text-sm font-medium">Sustainability</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <Badge variant="outline">Grade {{ sustainabilityGrade }}</Badge>
                        <span :class="['text-sm font-medium', getScoreColor(farm.sustainability_score)]">
                            {{ Math.round(farm.sustainability_score) }}%
                        </span>
                    </div>
                </div>
                <Progress 
                    :value="farm.sustainability_score" 
                    :class="getProgressColor(farm.sustainability_score)"
                    class="h-2"
                />
            </div>
            
            <!-- Production Stats -->
            <div class="pt-4 border-t space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-sm text-gray-600 dark:text-gray-400">Total Yield</span>
                    <span class="text-sm font-medium">{{ Math.round(farm.total_yield * 10) / 10 }} tons</span>
                </div>
                
                <div class="flex items-center justify-between">
                    <span class="text-sm text-gray-600 dark:text-gray-400">Land Usage</span>
                    <span class="text-sm font-medium">
                        {{ Math.round(landUsagePercentage) }}% 
                        ({{ Math.round(farm.used_area * 10) / 10 }}/{{ Math.round(farm.size_hectares * 10) / 10 }}ha)
                    </span>
                </div>
                
                <!-- Land Usage Bar -->
                <Progress 
                    :value="landUsagePercentage" 
                    class="h-2 bg-gray-200 dark:bg-gray-700"
                />
            </div>
        </CardContent>
    </Card>
</template>