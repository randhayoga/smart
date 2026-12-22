<script setup lang="ts">
/**
 * Master Data Type wrapper around PreventiveMaintenanceScheduleManager.
 */
import { usePermissions } from '@/composables/usePermissions';
import PreventiveMaintenanceScheduleManager from '@/Pages/Smart/Admin/PreventiveMaintenance/Components/PreventiveMaintenanceScheduleManager.vue';
import type { PreventiveMaintenanceScheduleConfigItem } from '@/Pages/Smart/Admin/PreventiveMaintenance/Components/types';

defineProps<{
  typeId: number;
  schedules: PreventiveMaintenanceScheduleConfigItem[];
}>();

const emit = defineEmits<{
  (e: 'editor-open-change', isOpen: boolean): void;
}>();

const { can } = usePermissions();
</script>

<template>
  <PreventiveMaintenanceScheduleManager
    scope="type"
    :target-id="typeId"
    :schedules="schedules"
    :can-manage="can('inventory.preventive_maintenance.manage')"
    @editor-open-change="emit('editor-open-change', $event)"
  />
</template>
