<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { MapPin, Tractor, Sprout } from 'lucide-vue-next';

const form = useForm({
    name: '',
    latitude: 0,
    longitude: 0,
    size_hectares: 10,
});

const submit = () => {
    form.post('/farm');
};

// Sample locations for quick setup
const sampleLocations = [
    { name: 'Iowa, USA (Corn Belt)', lat: 41.8781, lng: -93.0977 },
    { name: 'São Paulo, Brazil', lat: -23.5505, lng: -46.6333 },
    { name: 'Punjab, India', lat: 30.7333, lng: 76.7794 },
    { name: 'Netherlands', lat: 52.1326, lng: 5.2913 },
];

const setLocation = (location: any) => {
    form.latitude = location.lat;
    form.longitude = location.lng;
};
</script>

<template>
    <Head title="Setup Your Farm" />
    
    <AppLayout>
        <div class="min-h-screen flex items-center justify-center p-4">
            <Card class="w-full max-w-2xl">
                <CardHeader class="text-center">
                    <div class="flex justify-center mb-4">
                        <div class="p-3 bg-green-100 rounded-full dark:bg-green-900">
                            <Tractor class="h-8 w-8 text-green-600 dark:text-green-400" />
                        </div>
                    </div>
                    <CardTitle class="text-2xl">Welcome to Farm Flux!</CardTitle>
                    <CardDescription class="text-lg">
                        Create your sustainable farm and learn how NASA satellite data can optimize agriculture
                    </CardDescription>
                </CardHeader>
                
                <CardContent>
                    <form @submit.prevent="submit" class="space-y-6">
                        <div class="space-y-2">
                            <Label for="name">Farm Name</Label>
                            <Input
                                id="name"
                                v-model="form.name"
                                placeholder="Enter your farm name"
                                required
                                class="text-lg"
                            />
                        </div>

                        <div class="grid md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label for="latitude">Latitude</Label>
                                <Input
                                    id="latitude"
                                    v-model="form.latitude"
                                    type="number"
                                    step="0.0001"
                                    min="-90"
                                    max="90"
                                    required
                                    placeholder="41.8781"
                                />
                            </div>
                            
                            <div class="space-y-2">
                                <Label for="longitude">Longitude</Label>
                                <Input
                                    id="longitude"
                                    v-model="form.longitude"
                                    type="number"
                                    step="0.0001"
                                    min="-180"
                                    max="180"
                                    required
                                    placeholder="-93.0977"
                                />
                            </div>
                        </div>

                        <!-- Quick Location Selection -->
                        <div class="space-y-2">
                            <Label class="text-sm text-gray-600">Quick Location Setup</Label>
                            <div class="grid grid-cols-2 gap-2">
                                <Button
                                    v-for="location in sampleLocations"
                                    :key="location.name"
                                    type="button"
                                    variant="outline"
                                    class="justify-start"
                                    @click="setLocation(location)"
                                >
                                    <MapPin class="h-4 w-4 mr-2" />
                                    {{ location.name }}
                                </Button>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <Label for="size_hectares">Farm Size (Hectares)</Label>
                            <Input
                                id="size_hectares"
                                v-model="form.size_hectares"
                                type="number"
                                step="0.1"
                                min="0.1"
                                max="10000"
                                required
                            />
                            <p class="text-sm text-gray-500">
                                1 hectare = 2.47 acres
                            </p>
                        </div>

                        <div class="bg-blue-50 p-4 rounded-lg dark:bg-blue-950">
                            <div class="flex items-start space-x-3">
                                <Sprout class="h-5 w-5 text-blue-600 mt-0.5 dark:text-blue-400" />
                                <div class="text-sm">
                                    <p class="font-medium text-blue-800 dark:text-blue-200">About Farm Flux</p>
                                    <p class="text-blue-700 mt-1 dark:text-blue-300">
                                        This educational simulation uses real NASA satellite and weather data to teach sustainable farming practices. 
                                        You'll make decisions about fertilization, irrigation, and livestock management while learning how these choices impact crop yield and environmental health.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <Button 
                            type="submit" 
                            class="w-full text-lg py-3"
                            :disabled="form.processing"
                        >
                            <Tractor class="h-5 w-5 mr-2" />
                            {{ form.processing ? 'Creating Farm...' : 'Start Farming!' }}
                        </Button>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>