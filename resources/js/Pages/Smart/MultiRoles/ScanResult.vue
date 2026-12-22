<script setup lang="ts">
/**
 * Hasil Pindai page component displaying barcode scan details, mobile-friendly inline editing,
 * stock opname verification, manual LT assignment, and asset maintenance recording.
 * Uses icon-only tab selectors and lazy async tab components for fast mobile initial load.
 */
import { ref, computed, defineAsyncComponent } from 'vue';
import { useI18n } from 'vue-i18n';
import { Info, SquarePen, ClipboardCheck, UserPlus, Wrench } from 'lucide-vue-next';
import { ShieldCogCorner } from '@lucide/vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Breadcrumb, BreadcrumbList, BreadcrumbItem, BreadcrumbLink, BreadcrumbSeparator, BreadcrumbPage } from '@/Components/ui/breadcrumb';
import { usePermissions } from '@/composables/usePermissions';
import { hasAssetStatus } from '@/lib/assetStatus';
import ScanAssetDetailTab from './ScanResult/ScanAssetDetailTab.vue';

const ScanEditAssetTab = defineAsyncComponent(() => import('./ScanResult/ScanEditAssetTab.vue'));
const ScanOpnameTab = defineAsyncComponent(() => import('./ScanResult/ScanOpnameTab.vue'));
const ScanAssignmentTab = defineAsyncComponent(() => import('./ScanResult/ScanAssignmentTab.vue'));
const ScanPreventiveMaintenanceTab = defineAsyncComponent(() => import('./ScanResult/ScanPreventiveMaintenanceTab.vue'));
const ScanCorrectiveMaintenanceTab = defineAsyncComponent(() => import('./ScanResult/ScanCorrectiveMaintenanceTab.vue'));

interface Props {
  asset: any;
  locations?: any[];
  projects?: any[];
  lot?: any;
  barang?: any;
  users?: { id: number; name: string; employee_id?: string }[];
}

const props = defineProps<Props>();

const { t } = useI18n();
const { can } = usePermissions();

const activeTab = ref<'detail' | 'edit' | 'opname' | 'assignment' | 'preventive' | 'maintain'>('detail');
const linkedPreventiveMaintenanceId = ref<number | null>(null);
const linkedPreventivePrefill = ref<{ problemNote: string; attachment: File | null } | null>(null);
const isAwaitingPreventiveCorrectivePrompt = ref(false);

const selectTab = (tab: 'detail' | 'edit' | 'opname' | 'assignment' | 'preventive' | 'maintain') => {
  if (isAwaitingPreventiveCorrectivePrompt.value) return;
  activeTab.value = tab;
};

const canEdit = computed(() => {
  return can('inventory.manage');
});

const canOpname = computed(() => {
  return can('inventory.opname.perform');
});

const canAssign = computed(() => {
  return can('requests.inbox.view') || can('requests.archive.view') || can('requests.returns');
});

const isMaintenanceAllowed = computed(() => {
  if (!props.asset?.status) return true;
  return props.asset.active_status !== 'tidak_aktif' &&
         !hasAssetStatus(props.asset.status, 'dihapus', props.asset.approval_status);
});

const canMaintain = computed(() => {
  return can('inventory.maintenance') && isMaintenanceAllowed.value;
});

const canPreventiveMaintain = computed(() => {
  if (isAwaitingPreventiveCorrectivePrompt.value) {
    return true;
  }
  return (
    can('inventory.preventive_maintenance.manage') &&
    isMaintenanceAllowed.value &&
    props.asset?.allows_preventive_maintenance !== false &&
    props.asset?.active_status !== 'tidak_aktif' &&
    props.asset?.condition === 'bagus' &&
    (props.asset?.preventive_maintenance_schedules_summary?.length ?? 0) > 0
  );
});

const handlePreventiveSaved = (payload: {
  summary: any[];
  assetCondition: string | null;
  promptCorrectiveMaintenance?: boolean;
}) => {
  if (payload.promptCorrectiveMaintenance) {
    isAwaitingPreventiveCorrectivePrompt.value = true;
  }
  if (props.asset) {
    props.asset.preventive_maintenance_schedules_summary = payload.summary;
    if (payload.assetCondition) {
      props.asset.condition = payload.assetCondition;
    }
  }
};

const handleCancelPreventive = () => {
  isAwaitingPreventiveCorrectivePrompt.value = false;
  activeTab.value = 'detail';
};

const handleOpenCorrectiveFromPreventive = (payload: { id: number; problemNote: string; attachment: File | null }) => {
  isAwaitingPreventiveCorrectivePrompt.value = false;
  linkedPreventiveMaintenanceId.value = payload.id;
  linkedPreventivePrefill.value = {
    problemNote: payload.problemNote,
    attachment: payload.attachment,
  };
  activeTab.value = 'maintain';
};

const handleMaintenanceSaved = (payload: { maintenance: any; assetCondition: string }) => {
  if (payload.assetCondition && props.asset) {
    props.asset.condition = payload.assetCondition;
  }
  linkedPreventiveMaintenanceId.value = null;
  linkedPreventivePrefill.value = null;
  activeTab.value = 'detail';
};
</script>

<template>
  <AppLayout :title="`${t('scanner.scanResult')} - ${props.asset.number}`">
    <div class="max-w-md mx-auto space-y-4">
      <Breadcrumb>
        <BreadcrumbList>
          <BreadcrumbItem>
            <BreadcrumbLink href="/smart/scan">{{ t('scanner.breadcrumb') }}</BreadcrumbLink>
          </BreadcrumbItem>
          <BreadcrumbSeparator />
          <BreadcrumbItem>
            <BreadcrumbPage>{{ props.asset.number }}</BreadcrumbPage>
          </BreadcrumbItem>
        </BreadcrumbList>
      </Breadcrumb>

      <div class="space-y-4">
        <!-- Icon-only Tab Navigation (Detail -> Edit -> Opname -> Assignment -> Maintain) -->
        <div class="flex rounded-xl bg-muted p-1 mb-4 border border-border" role="tablist">
          <!-- 1. Detail Tab -->
          <button
            type="button"
            role="tab"
            data-testid="scan-tab-detail"
            :aria-selected="activeTab === 'detail'"
            :disabled="isAwaitingPreventiveCorrectivePrompt"
            @click="selectTab('detail')"
            class="flex-1 py-2 rounded-lg text-center transition-all duration-200 cursor-pointer flex items-center justify-center disabled:opacity-50 disabled:cursor-not-allowed"
            :class="activeTab === 'detail' ? 'bg-card text-primary shadow-sm border border-primary' : 'text-muted-foreground hover:text-foreground'"
            :title="t('scanner.tabDetail')"
            :aria-label="t('scanner.tabDetail')"
          >
            <Info class="w-4 h-4 shrink-0" />
          </button>

          <!-- 2. Edit Tab -->
          <button
            v-if="canEdit"
            type="button"
            role="tab"
            data-testid="scan-tab-edit"
            :aria-selected="activeTab === 'edit'"
            :disabled="isAwaitingPreventiveCorrectivePrompt"
            @click="selectTab('edit')"
            class="flex-1 py-2 rounded-lg text-center transition-all duration-200 cursor-pointer flex items-center justify-center disabled:opacity-50 disabled:cursor-not-allowed"
            :class="activeTab === 'edit' ? 'bg-card text-primary shadow-sm border border-primary' : 'text-muted-foreground hover:text-foreground'"
            :title="t('scanner.tabEdit')"
            :aria-label="t('scanner.tabEdit')"
          >
            <SquarePen class="w-4 h-4 shrink-0" />
          </button>

          <!-- 3. Opname Tab -->
          <button
            v-if="canOpname"
            type="button"
            role="tab"
            data-testid="scan-tab-opname"
            :aria-selected="activeTab === 'opname'"
            :disabled="isAwaitingPreventiveCorrectivePrompt"
            @click="selectTab('opname')"
            class="flex-1 py-2 rounded-lg text-center transition-all duration-200 cursor-pointer flex items-center justify-center disabled:opacity-50 disabled:cursor-not-allowed"
            :class="activeTab === 'opname' ? 'bg-card text-primary shadow-sm border border-primary' : 'text-muted-foreground hover:text-foreground'"
            :title="t('scanner.tabOpname')"
            :aria-label="t('scanner.tabOpname')"
          >
            <ClipboardCheck class="w-4 h-4 shrink-0" />
          </button>

          <!-- 4. Assignment Tab -->
          <button
            v-if="canAssign"
            type="button"
            role="tab"
            data-testid="scan-tab-assignment"
            :aria-selected="activeTab === 'assignment'"
            :disabled="isAwaitingPreventiveCorrectivePrompt"
            @click="selectTab('assignment')"
            class="flex-1 py-2 rounded-lg text-center transition-all duration-200 cursor-pointer flex items-center justify-center disabled:opacity-50 disabled:cursor-not-allowed"
            :class="activeTab === 'assignment' ? 'bg-card text-primary shadow-sm border border-primary' : 'text-muted-foreground hover:text-foreground'"
            :title="t('scanner.tabAssignment')"
            :aria-label="t('scanner.tabAssignment')"
          >
            <UserPlus class="w-4 h-4 shrink-0" />
          </button>

          <!-- 5. Preventive Maintenance Tab -->
          <button
            v-if="canPreventiveMaintain"
            type="button"
            role="tab"
            data-testid="scan-tab-preventive"
            :aria-selected="activeTab === 'preventive'"
            :disabled="isAwaitingPreventiveCorrectivePrompt"
            @click="selectTab('preventive')"
            class="flex-1 py-2 rounded-lg text-center transition-all duration-200 cursor-pointer flex items-center justify-center disabled:opacity-50 disabled:cursor-not-allowed"
            :class="activeTab === 'preventive' ? 'bg-card text-primary shadow-sm border border-primary' : 'text-muted-foreground hover:text-foreground'"
            :title="t('scanner.tabPreventiveMaintenance')"
            :aria-label="t('scanner.tabPreventiveMaintenance')"
          >
            <ShieldCogCorner class="w-4 h-4 shrink-0" />
          </button>

          <!-- 6. Maintain Tab -->
          <button
            v-if="canMaintain"
            type="button"
            role="tab"
            data-testid="scan-tab-maintain"
            :aria-selected="activeTab === 'maintain'"
            :disabled="isAwaitingPreventiveCorrectivePrompt"
            @click="selectTab('maintain')"
            class="flex-1 py-2 rounded-lg text-center transition-all duration-200 cursor-pointer flex items-center justify-center disabled:opacity-50 disabled:cursor-not-allowed"
            :class="activeTab === 'maintain' ? 'bg-card text-primary shadow-sm border border-primary' : 'text-muted-foreground hover:text-foreground'"
            :title="t('scanner.tabMaintain')"
            :aria-label="t('scanner.tabMaintain')"
          >
            <Wrench class="w-4 h-4 shrink-0" />
          </button>
        </div>

        <!-- Tab 1: Detail -->
        <ScanAssetDetailTab
          v-if="activeTab === 'detail'"
          :asset="props.asset"
          :locations="props.locations"
          :lot="props.lot"
          :barang="props.barang"
        />

        <!-- Tab 2: Edit -->
        <ScanEditAssetTab
          v-else-if="activeTab === 'edit' && canEdit"
          :asset="props.asset"
          :locations="props.locations"
          :projects="props.projects"
          :lot="props.lot"
          :barang="props.barang"
          :users="props.users || []"
          @cancel="activeTab = 'detail'"
          @success="activeTab = 'detail'"
        />

        <!-- Tab 3: Opname -->
        <ScanOpnameTab
          v-else-if="activeTab === 'opname' && canOpname"
          :asset="props.asset"
          :locations="props.locations"
          :lot="props.lot"
          :barang="props.barang"
          :users="props.users || []"
          @cancel="activeTab = 'detail'"
          @success="activeTab = 'detail'"
        />

        <!-- Tab 4: Assignment -->
        <ScanAssignmentTab
          v-else-if="activeTab === 'assignment' && canAssign"
          :asset="props.asset"
          :locations="props.locations"
          :users="props.users || []"
          @cancel="activeTab = 'detail'"
          @success="activeTab = 'detail'"
        />

        <!-- Tab 5: Preventive Maintenance -->
        <ScanPreventiveMaintenanceTab
          v-else-if="activeTab === 'preventive' && canPreventiveMaintain"
          :asset="props.asset"
          @cancel="handleCancelPreventive"
          @saved="handlePreventiveSaved"
          @open-corrective="handleOpenCorrectiveFromPreventive"
        />

        <!-- Tab 6: Maintain -->
        <ScanCorrectiveMaintenanceTab
          v-else-if="activeTab === 'maintain' && canMaintain"
          :asset="props.asset"
          :preventive-maintenance-id="linkedPreventiveMaintenanceId"
          :initial-problem="linkedPreventivePrefill?.problemNote ?? null"
          :initial-problem-attachment="linkedPreventivePrefill?.attachment ?? null"
          @cancel="linkedPreventiveMaintenanceId = null; linkedPreventivePrefill = null; activeTab = 'detail'"
          @saved="handleMaintenanceSaved"
        />
      </div>
    </div>
  </AppLayout>
</template>
