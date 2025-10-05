<script setup lang="ts">
import { computed } from 'vue';

interface Props {
  value: number;
  max?: number;
  class?: string;
}

const props = withDefaults(defineProps<Props>(), {
  max: 100,
  class: '',
});

const percentage = computed(() => (props.value / props.max) * 100);
</script>

<template>
  <div :class="`w-full bg-gray-200 rounded-full dark:bg-gray-700 ${props.class}`">
    <div 
      class="bg-blue-600 h-full rounded-full transition-all duration-300"
      :style="`width: ${percentage}%`"
    />
  </div>
</template>