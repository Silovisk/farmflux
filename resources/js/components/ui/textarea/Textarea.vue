<script setup lang="ts">
interface Props {
  placeholder?: string;
  rows?: number;
  class?: string;
}

const props = withDefaults(defineProps<Props>(), {
  rows: 3,
  class: '',
});

const model = defineModel<string>();
</script>

<template>
  <textarea 
    v-model="model"
    :placeholder="props.placeholder"
    :rows="props.rows"
    :class="`w-full p-2 border border-gray-300 rounded-md dark:border-gray-600 dark:bg-gray-800 dark:text-white resize-none focus:ring-2 focus:ring-blue-500 focus:border-transparent ${props.class}`"
  />
</template>