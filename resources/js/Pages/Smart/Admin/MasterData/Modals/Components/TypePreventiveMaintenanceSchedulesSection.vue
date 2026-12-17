<script setup lang="ts">
/**
 * Master Data Type wrapper around PreventiveMaintenanceScheduleManager.
 */
import PreventiveMaintenanceScheduleManager from '@/Pages/Smart/Admin/PreventiveMaintenance/Components/PreventiveMaintenanceScheduleManager.vue';
import type { PreventiveMaintenanceScheduleConfigItem } from '@/Pages/Smart/Admin/PreventiveMaintenance/Components/types';

defineProps<{
  typeId: number;
  schedules: PreventiveMaintenanceScheduleConfigItem[];
}>();

const emit = defineEmits<{
  (e: 'editor-open-change', isOpen: boolean): void;
}>();
</script>

<template>
  <PreventiveMaintenanceScheduleManager
    scope="type"
    :target-id="typeId"
    :schedules="schedules"
    @editor-open-change="emit('editor-open-change', $event)"
  />
</template>
