<script setup lang="ts">
/**
 * Standalone Data Export Hub page providing a guided single-column workflow for Excel and PDF exports.
 */
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { ChevronDown } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import NonConsumableByLocationExportPanel from './Variants/NonConsumableByLocationExportPanel.vue';
import PreventiveMaintenanceExportPanel from './Variants/PreventiveMaintenanceExportPanel.vue';

export interface TerminalLocationOption {
  id: number;
  name: string;
  short_name: string;
  full_name: string;
}

export interface OrganizerOption {
  id: number;
  name: string;
}

export interface PmIntervalOption {
  value: number;
  unit: 'day' | 'week' | 'month';
  key: string;
  mode: 'daily' | 'weekly' | 'monthly' | 'yearly';
}

export interface PmTypeIntervalOption {
  id: number;
  name: string;
  type_name: string;
  category_name: string;
  label: string;
  intervals: PmIntervalOption[];
}

interface Props {
  terminal_locations: TerminalLocationOption[];
  organizers: OrganizerOption[];
  pm_type_intervals?: PmTypeIntervalOption[];
}

const props = withDefaults(defineProps<Props>(), {
  pm_type_intervals: () => [],
});
const { t } = useI18n();

type ExportVariantKey = 'non_consumable_by_location' | 'preventive_maintenance';

const activeVariant = ref<ExportVariantKey | ''>('');

const variants = computed(() => [
  {
    key: 'non_consumable_by_location' as const,
    title: t('dataExport.variants.nonConsumableByLocation.title'),
  },
  {
    key: 'preventive_maintenance' as const,
    title: t('dataExport.variants.preventiveMaintenance.title'),
  },
]);

const selectedVariantLabel = computed(() => {
  if (!activeVariant.value) {
    return t('dataExport.selectTemplatePlaceholder');
  }
  const found = variants.value.find((variant) => variant.key === activeVariant.value);
  return found ? found.title : t('dataExport.selectTemplatePlaceholder');
});
</script>

<template>
  <AppLayout :title="t('dataExport.pageTitle')">
    <div class="mb-6">
      <h1 class="text-xl font-bold text-gray-900 leading-none">{{ t('dataExport.pageTitle') }}</h1>
    </div>

    <div class="space-y-4">
      <!-- Card 1: Export Template Selector -->
      <div class="p-6 bg-card rounded-xl border border-border shadow-sm space-y-4">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-base font-semibold text-foreground">{{ t('dataExport.catalogTitle') }}</h2>
          </div>
        </div>
        <div>
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button
                type="button"
                data-testid="template-dropdown-trigger"
                variant="outline"
                :class="[
                  'w-full sm:w-[420px] justify-between rounded-[14px] font-normal bg-white',
                  !activeVariant ? 'text-muted-foreground' : 'text-foreground',
                ]"
              >
                <span class="truncate">{{ selectedVariantLabel }}</span>
                <ChevronDown class="w-4 h-4 opacity-50 shrink-0" />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
              class="w-(--reka-dropdown-menu-trigger-width) min-w-(--reka-dropdown-menu-trigger-width) rounded-[14px]"
              align="start"
              :side-offset="4"
            >
              <DropdownMenuItem
                data-testid="template-dropdown-reset"
                @select="activeVariant = ''"
              >
                {{ t('dataExport.selectTemplatePlaceholder') }}
              </DropdownMenuItem>
              <DropdownMenuItem
                v-for="variant in variants"
                :key="variant.key"
                data-testid="template-dropdown-item"
                @select="activeVariant = variant.key"
              >
                {{ variant.title }}
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </div>
      </div>

      <!-- Placeholder Card 2 before a template is selected -->
      <div
        v-if="!activeVariant"
        data-testid="filters-placeholder-card"
        class="p-6 bg-card rounded-xl border border-border shadow-sm space-y-4"
      >
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-base font-semibold text-foreground">{{ t('dataExport.filtersTitle') }}</h2>
          </div>
        </div>
        <div class="py-6 text-center text-sm text-muted-foreground">
          {{ t('dataExport.selectTemplateForFiltersPrompt') }}
        </div>
      </div>

      <!-- Active Export Variant (renders Card 2 & variant-specific cards) -->
      <NonConsumableByLocationExportPanel
        v-else-if="activeVariant === 'non_consumable_by_location'"
        :locations="props.terminal_locations"
        :organizers="props.organizers"
      />
      <PreventiveMaintenanceExportPanel
        v-else-if="activeVariant === 'preventive_maintenance'"
        :type-intervals="props.pm_type_intervals"
      />
    </div>
  </AppLayout>
</template>
