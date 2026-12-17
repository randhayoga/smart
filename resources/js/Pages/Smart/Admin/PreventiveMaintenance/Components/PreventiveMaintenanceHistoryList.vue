<script setup lang="ts">
/**
 * Displays chronological preventive maintenance history entries, including standardized checklist item results.
 */
import { useI18n } from 'vue-i18n';
import { FileText } from 'lucide-vue-next';
import {
  formatPreventiveMaintenanceFrequency,
  getPreventiveMaintenanceResultClass,
} from '@/lib/preventiveMaintenance';

defineProps<{
  history: any[];
}>();

const { t, locale } = useI18n();
</script>

<template>
  <div v-if="history.length === 0" class="text-sm text-muted-foreground text-center py-8">
    {{ t('inventory.preventiveMaintenance.noHistory') }}
  </div>

  <div v-else class="space-y-3">
    <div
      v-for="entry in history"
      :key="entry.id"
      class="rounded-xl border border-border bg-muted/15 p-3.5 space-y-2"
    >
      <div class="flex items-start justify-between gap-3 flex-wrap">
        <div class="space-y-0.5">
          <div class="flex items-center gap-2 flex-wrap">
            <span class="text-sm font-semibold text-foreground">
              {{ formatPreventiveMaintenanceFrequency(entry, locale, false) }}
            </span>
            <span
              v-if="entry.is_asset_specific"
              class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300"
            >
              {{ t('inventory.preventiveMaintenance.scopeAssetBadge') }}
            </span>
            <span
              class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold"
              :class="getPreventiveMaintenanceResultClass(entry.result)"
            >
              {{ entry.result === 'ok' ? t('inventory.preventiveMaintenance.resultOk') : t('inventory.preventiveMaintenance.resultNotOk') }}
            </span>
          </div>
          <p class="text-xs text-muted-foreground">
            {{ entry.performed_at_formatted }} • {{ entry.performer_name }}
          </p>
        </div>

        <a
          v-if="entry.attachment_url"
          :href="`/media/${entry.attachment_url}`"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
        >
          <FileText class="w-3.5 h-3.5" />
          {{ t('inventory.viewAttachment') }}
        </a>
      </div>

      <div v-if="entry.items && entry.items.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 pt-1">
        <div
          v-for="item in entry.items"
          :key="item.id"
          class="flex items-center justify-between gap-2 rounded-lg bg-background border border-border px-2.5 py-1.5 text-xs"
        >
          <div class="min-w-0">
            <p class="font-medium text-foreground truncate">{{ item.label }}</p>
            <p v-if="item.note" class="text-muted-foreground truncate">{{ item.note }}</p>
          </div>
          <span
            class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0"
            :class="getPreventiveMaintenanceResultClass(item.result)"
          >
            {{ item.result === 'ok' ? t('inventory.preventiveMaintenance.resultOk') : t('inventory.preventiveMaintenance.resultNotOk') }}
          </span>
        </div>
      </div>

      <p v-if="entry.note" class="text-xs text-foreground whitespace-pre-line pt-0.5">
        {{ entry.note }}
      </p>
    </div>
  </div>
</template>
