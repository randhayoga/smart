/**
 * Log Action standardization and localization utilities.
 * Single source of truth for log actions across the application.
 */
import { h, type VNode } from 'vue';
import { router } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';
import { i18n } from '@/locales';

export const LOG_ACTION_KEY_MAP: Record<string, string> = {
  'registrasi': 'admin.logActionTypes.registrasi',
  'perubahan_status': 'admin.logActionTypes.perubahanStatus',
  'perubahan_kondisi': 'admin.logActionTypes.perubahanKondisi',
  'perubahan_garansi': 'admin.logActionTypes.perubahanGaransi',
  'pemindahan': 'admin.logActionTypes.pemindahan',
  'peminjaman': 'admin.logActionTypes.peminjaman',
  'pengembalian': 'admin.logActionTypes.pengembalian',
  'pengembalian_assignment': 'admin.logActionTypes.pengembalianAssignment',
  'perawatan_korektif': 'admin.logActionTypes.correctiveMaintenance',
  'perawatan_preventif': 'admin.logActionTypes.preventiveMaintenance',
  'approval': 'admin.logActionTypes.approval',
  'persetujuan': 'admin.logActionTypes.approval',
  'penolakan': 'admin.logActionTypes.disapproval',
  'penghapusan': 'admin.logActionTypes.penghapusan',
  'deaktivasi': 'admin.logActionTypes.deaktivasi',
  'penyesuaian': 'admin.logActionTypes.adjustment',
  'adjustment': 'admin.logActionTypes.adjustment',
  'stock_in': 'admin.logActionTypes.stockIn',
  'stock_out': 'admin.logActionTypes.stockOut',
  'create': 'admin.logActionTypes.create',
  'tambah': 'admin.logActionTypes.create',
  'update': 'admin.logActionTypes.update',
  'ubah': 'admin.logActionTypes.update',
  'delete': 'admin.logActionTypes.delete',
  'hapus': 'admin.logActionTypes.delete',
  'assignment': 'admin.logActionTypes.assignment',
  'assignment_tak_valid': 'admin.logActionTypes.assignmentTakValid',
  'disapproval': 'admin.logActionTypes.disapproval',
  'quality_control': 'admin.logActionTypes.qualityControl',
  'stock_opname': 'admin.logActionTypes.stockOpname',
  'transfer_opname': 'admin.logActionTypes.transferOpname',
};

/**
 * Normalizes and localizes the audit action string based on the active language.
 *
 * @param action - Raw action string from database/lifecycle log
 * @param t - Optional component-scoped translate function to maintain vue reactivity
 * @returns Localized action string
 */
export function getLocalizedLogAction(
  action: string | null | undefined,
  t?: (key: string) => string
): string {
  if (!action || action === '-') return '-';
  const key = LOG_ACTION_KEY_MAP[action.trim().toLowerCase()];
  if (key) {
    if (t) {
      return t(key);
    }
    if ((i18n.global as any).te && (i18n.global as any).te(key)) {
      return (i18n.global as any).t(key);
    }
  }
  return action;
}

/**
 * Renders an audit log note, automatically turning any associated request number
 * into an interactive, clickable SPA link to the request detail page.
 */
export function renderLogNote(
  note: string | null | undefined,
  requestId?: number | null,
  requestNumber?: string | null
): VNode | string {
  if (!note || note === '-') return '-';

  const formatLine = (line: string): (string | VNode)[] => {
    if (!requestId) return [line];

    const targetNumber = requestNumber || line.match(/\b\d{4}-\d{2}-\d{4}\b/)?.[0];
    if (!targetNumber || !line.includes(targetNumber)) {
      return [line];
    }

    const idx = line.indexOf(targetNumber);
    const before = line.substring(0, idx);
    const after = line.substring(idx + targetNumber.length);

    const linkVNode = h(
      'a',
      {
        href: `/smart/requests/${targetNumber}`,
        class: 'text-primary font-semibold hover:underline inline-flex items-center gap-1 cursor-pointer no-underline',
        onClick: (e: MouseEvent) => {
          e.preventDefault();
          e.stopPropagation();
          router.visit(`/smart/requests/${targetNumber}`);
        },
      },
      [
        targetNumber,
        h(ExternalLink, { class: 'inline-block h-3 w-3 text-primary/70 shrink-0' }),
      ]
    );

    return [before, linkVNode, after];
  };

  if (note.includes(' | ')) {
    const lines = note.split(' | ');
    return h(
      'ul',
      { class: 'list-disc pl-4 space-y-0.5 text-muted-foreground whitespace-normal text-left min-w-[200px]' },
      lines.map((line) => h('li', {}, formatLine(line)))
    );
  }

  return h(
    'div',
    { class: 'text-muted-foreground whitespace-normal text-left min-w-[200px]' },
    formatLine(note)
  );
}
