<script setup lang="ts">
/**
 * Preventive Maintenance tab inside DetailAssetModal showing inherited/asset-specific schedules and add/edit form.
 */
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import { Loader2 } from 'lucide-vue-next';
import { usePermissions } from '@/composables/usePermissions';
import PreventiveMaintenanceScheduleManager from '@/Pages/Smart/Admin/PreventiveMaintenance/Components/PreventiveMaintenanceScheduleManager.vue';
import type { PreventiveMaintenanceScheduleConfigItem } from '@/Pages/Smart/Admin/PreventiveMaintenance/Components/types';

const props = defineProps<{
  asset: any;
}>();

const emit = defineEmits<{
  (e: 'schedules-updated', hasActiveSchedules: boolean): void;
}>();

const { t } = useI18n();
const { can } = usePermissions();

const isLoading = ref(false);
const typeSchedules = ref<PreventiveMaintenanceScheduleConfigItem[]>([]);
const assetSchedules = ref<PreventiveMaintenanceScheduleConfigItem[]>([]);
const hasActiveSchedules = ref(false);

const fetchScheduleConfigurations = async (silent = false) => {
  if (!props.asset?.id) return;
  if (!silent) {
    isLoading.value = true;
  }
  try {
    const res = await axios.get(`/smart/stock-management/assets/${props.asset.id}/preventive-maintenances`, {
      params: { include: 'configurations' },
    });
    typeSchedules.value = res.data?.type_schedules || [];
    assetSchedules.value = res.data?.asset_schedules || [];
    hasActiveSchedules.value = Boolean(res.data?.has_active_schedules);
  } finally {
    if (!silent) {
      isLoading.value = false;
    }
  }
};

const handleSchedulesUpdated = async () => {
  await fetchScheduleConfigurations(true);
  emit('schedules-updated', hasActiveSchedules.value);
};

watch(() => props.asset?.id, () => {
  void fetchScheduleConfigurations();
}, { immediate: true });
</script>

<template>
  <div>
    <div v-if="isLoading" class="flex items-center justify-center py-10 text-muted-foreground">
      <Loader2 class="w-5 h-5 animate-spin mr-2" />
      <span>{{ t('common.loading') }}</span>
    </div>

    <PreventiveMaintenanceScheduleManager
      v-else-if="asset?.id"
      scope="asset"
      :target-id="asset.id"
      :schedules="assetSchedules"
      :inherited-schedules="typeSchedules"
      :can-manage="can('inventory.preventive_maintenance.manage')"
      @updated="handleSchedulesUpdated"
    />
  </div>
</template>
