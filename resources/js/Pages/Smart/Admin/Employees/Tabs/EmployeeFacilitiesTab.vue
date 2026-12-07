<script setup lang="ts">
import { ref, computed, h } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import { toast } from 'vue-sonner';
import type { ColumnDef } from '@tanstack/vue-table';
import { Plus, Ban } from 'lucide-vue-next';
import DataTable from '@/Components/DataTable.vue';
import DeleteConfirmationModal from '@/Components/DeleteConfirmationModal.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { usePermissions } from '@/composables/usePermissions';
import FacilityFormModal, {
  type EmployeeFacilityItem,
} from '../Modals/FacilityFormModal.vue';

interface Props {
  employeeId: number | null;
  employeeEmail?: string | null;
  facilities: EmployeeFacilityItem[];
}

const props = defineProps<Props>();
const emit = defineEmits<{
  (e: 'updated', facilities: EmployeeFacilityItem[]): void;
}>();

const { t } = useI18n();
const { can } = usePermissions();

const canManage = computed(() => can('inventory.manage'));
const showInactive = ref(false);
const isFormOpen = ref(false);
const revokingId = ref<number | null>(null);
const facilityToRevoke = ref<EmployeeFacilityItem | null>(null);

const revokePreviewFields = computed(() => {
  if (!facilityToRevoke.value) return [];
  return [
    {
      label: t('admin.facilityType'),
      value: t(`admin.facilityTypes.${facilityToRevoke.value.facility_type}`),
    },
    {
      label: t('admin.facilityDetail'),
      value: facilityToRevoke.value.facility_value || '-',
    },
  ];
});

const filteredFacilities = computed(() =>
  showInactive.value
    ? props.facilities
    : props.facilities.filter(f => f.is_active)
);

const handleSaved = (saved: EmployeeFacilityItem) => {
  emit('updated', [saved, ...props.facilities]);
};

const openRevokeConfirm = (facility: EmployeeFacilityItem) => {
  if (!props.employeeId || revokingId.value !== null || !facility.is_active) return;
  facilityToRevoke.value = facility;
};

const confirmRevoke = async () => {
  const facility = facilityToRevoke.value;
  if (!props.employeeId || !facility || revokingId.value !== null) return;

  revokingId.value = facility.id;
  try {
    const response = await axios.delete(
      `/smart/employee-list/${props.employeeId}/facilities/${facility.id}`
    );
    const updatedFacility: EmployeeFacilityItem = response.data.facility;
    toast.success(t('admin.facilityRevoked'));
    facilityToRevoke.value = null;
    emit(
      'updated',
      props.facilities.map(f => (f.id === facility.id ? updatedFacility : f))
    );
  } catch (err) {
    console.error('Failed to revoke facility:', err);
    toast.error(t('admin.revokeFacilityFailed'));
  } finally {
    revokingId.value = null;
  }
};

const renderTwoTierTime = (dateStr?: string | null, adminNpk?: string | null) => {
  if (!dateStr) {
    return h('div', { class: 'text-muted-foreground text-sm' }, '-');
  }
  return h('div', { class: 'text-foreground leading-tight space-y-0.5 whitespace-nowrap' }, [
    h('div', { class: 'font-medium text-sm' }, dateStr),
    h('div', { class: 'text-muted-foreground text-xs font-mono' }, adminNpk ? `NPK: ${adminNpk}` : '-'),
  ]);
};

const columns = computed<ColumnDef<EmployeeFacilityItem>[]>(() => [
  {
    accessorKey: 'facility_type',
    header: () => h('div', { class: 'font-semibold text-foreground' }, t('admin.facilityType')),
    cell: ({ row }) =>
      h(
        'div',
        {
          class: row.original.is_active
            ? 'text-foreground text-sm font-semibold'
            : 'text-muted-foreground text-sm font-medium',
        },
        t(`admin.facilityTypes.${row.original.facility_type}`)
      ),
  },
  {
    accessorKey: 'facility_value',
    header: () => h('div', { class: 'font-semibold text-foreground' }, t('admin.facilityDetail')),
    cell: ({ row }) =>
      h(
        'div',
        {
          class: row.original.is_active
            ? 'text-foreground text-sm font-medium break-words'
            : 'text-muted-foreground text-sm break-words',
        },
        row.original.facility_value ?? ''
      ),
  },
  {
    accessorKey: 'assigned_at_raw',
    id: 'start_time',
    header: () => h('div', { class: 'font-semibold text-foreground' }, t('admin.startTime')),
    cell: ({ row }) =>
      renderTwoTierTime(row.original.assigned_at, row.original.assigned_by_npk),
  },
  {
    accessorKey: 'revoked_at_raw',
    id: 'end_time',
    header: () => h('div', { class: 'font-semibold text-foreground' }, t('admin.endTime')),
    cell: ({ row }) =>
      renderTwoTierTime(row.original.revoked_at, row.original.revoked_by_npk),
  },
  {
    id: 'actions',
    size: 80,
    header: () => h('div', { class: 'text-center font-semibold text-foreground no-print' }, t('common.actions')),
    cell: ({ row }) => {
      if (!canManage.value || !row.original.is_active) {
        return h('div', { class: 'text-center text-muted-foreground text-sm no-print' }, '-');
      }
      return h('div', { class: 'flex items-center justify-center no-print' }, [
        h(
          Button,
          {
            variant: 'table-destructive',
            size: 'icon-sm',
            title: t('admin.revokeFacility'),
            disabled: revokingId.value === row.original.id,
            onClick: () => openRevokeConfirm(row.original),
          },
          () => [
            h(Ban, { class: 'w-4 h-4' }),
            h('span', { class: 'sr-only' }, t('admin.revokeFacility')),
          ]
        ),
      ]);
    },
  },
]);
</script>

<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between gap-4 flex-wrap no-print">
      <!-- Show Inactive Facility Pill (matching NonConsumableFilterBar) -->
      <label
        class="inline-flex items-center gap-2 h-9 px-3 py-2 rounded-[14px] border border-border bg-white hover:bg-muted/50 cursor-pointer text-sm font-normal text-foreground transition-all duration-150 select-none shadow-sm active:scale-95"
        :class="{ 'border-primary/50 bg-primary/5 text-primary': showInactive }"
      >
        <Checkbox
          :model-value="showInactive"
          @update:model-value="showInactive = Boolean($event)"
          class="rounded-[4px]"
        />
        <span>{{ t('admin.showInactiveFacility') }}</span>
      </label>

      <!-- Input Facility Button (matching StockManagement Input New Stock) -->
      <Button
        v-if="canManage"
        @click="isFormOpen = true"
        variant="primary"
        size="lg"
      >
        <Plus class="w-4 h-4" />
        <span>{{ t('admin.inputFacility') }}</span>
      </Button>
    </div>

    <DataTable
      :columns="columns"
      :data="filteredFacilities"
      :page-size="50"
      :show-selection-count="false"
      table-container-class="max-h-[360px]"
    />

    <FacilityFormModal
      v-model:open="isFormOpen"
      :employee-id="employeeId"
      :employee-email="employeeEmail"
      @saved="handleSaved"
    />

    <DeleteConfirmationModal
      :is-open="facilityToRevoke !== null"
      :item-count="1"
      :title="t('admin.revokeFacility')"
      :message="t('admin.revokeFacilityConfirm')"
      :confirm-button-text="t('admin.revokeFacility')"
      :fields="revokePreviewFields"
      :show-notice="false"
      :processing="revokingId !== null"
      z-index-class="z-[150]"
      @close="facilityToRevoke = null"
      @confirm="confirmRevoke"
    />
  </div>
</template>
