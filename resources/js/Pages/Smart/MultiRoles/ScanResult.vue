<script setup lang="ts">
/**
 * Hasil Pindai page component displaying barcode scan details, mobile-friendly inline editing,
 * stock opname verification, manual LT assignment, and asset maintenance recording.
 * Uses icon-only tab selectors and lazy async tab components for fast mobile initial load.
 */
import { ref, computed, defineAsyncComponent } from 'vue';
import { useI18n } from 'vue-i18n';
import { Info, SquarePen, ClipboardCheck, UserPlus, Wrench } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Breadcrumb, BreadcrumbList, BreadcrumbItem, BreadcrumbLink, BreadcrumbSeparator, BreadcrumbPage } from '@/Components/ui/breadcrumb';
import { usePermissions } from '@/composables/usePermissions';
import { hasAssetStatus } from '@/lib/assetStatus';
import ScanAssetDetailTab from './ScanResult/ScanAssetDetailTab.vue';

const ScanEditAssetTab = defineAsyncComponent(() => import('./ScanResult/ScanEditAssetTab.vue'));
const ScanOpnameTab = defineAsyncComponent(() => import('./ScanResult/ScanOpnameTab.vue'));
const ScanAssignmentTab = defineAsyncComponent(() => import('./ScanResult/ScanAssignmentTab.vue'));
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

const activeTab = ref<'detail' | 'edit' | 'opname' | 'assignment' | 'maintain'>('detail');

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

const handleMaintenanceSaved = (payload: { maintenance: any; assetCondition: string }) => {
  if (payload.assetCondition && props.asset) {
    props.asset.condition = payload.assetCondition;
  }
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
            @click="activeTab = 'detail'"
            class="flex-1 py-2 rounded-lg text-center transition-all duration-200 cursor-pointer flex items-center justify-center"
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
            @click="activeTab = 'edit'"
            class="flex-1 py-2 rounded-lg text-center transition-all duration-200 cursor-pointer flex items-center justify-center"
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
            @click="activeTab = 'opname'"
            class="flex-1 py-2 rounded-lg text-center transition-all duration-200 cursor-pointer flex items-center justify-center"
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
            @click="activeTab = 'assignment'"
            class="flex-1 py-2 rounded-lg text-center transition-all duration-200 cursor-pointer flex items-center justify-center"
            :class="activeTab === 'assignment' ? 'bg-card text-primary shadow-sm border border-primary' : 'text-muted-foreground hover:text-foreground'"
            :title="t('scanner.tabAssignment')"
            :aria-label="t('scanner.tabAssignment')"
          >
            <UserPlus class="w-4 h-4 shrink-0" />
          </button>

          <!-- 5. Maintain Tab -->
          <button
            v-if="canMaintain"
            type="button"
            role="tab"
            data-testid="scan-tab-maintain"
            :aria-selected="activeTab === 'maintain'"
            @click="activeTab = 'maintain'"
            class="flex-1 py-2 rounded-lg text-center transition-all duration-200 cursor-pointer flex items-center justify-center"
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

        <!-- Tab 5: Maintain -->
        <ScanCorrectiveMaintenanceTab
          v-else-if="activeTab === 'maintain' && canMaintain"
          :asset="props.asset"
          @cancel="activeTab = 'detail'"
          @saved="handleMaintenanceSaved"
        />
      </div>
    </div>
  </AppLayout>
</template>
