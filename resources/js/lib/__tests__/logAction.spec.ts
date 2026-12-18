import { describe, it, expect, beforeEach } from 'vitest';
import { getLocalizedLogAction, LOG_ACTION_KEY_MAP, renderLogNote } from '../logAction';
import { setI18nLanguage } from '@/locales';
import { isVNode } from 'vue';

describe('logAction utility', () => {
  beforeEach(() => {
    setI18nLanguage('id');
  });

  it('translates all core audit actions to Indonesian when active locale is id', () => {
    setI18nLanguage('id');
    expect(getLocalizedLogAction('registrasi')).toBe('Registrasi');
    expect(getLocalizedLogAction('perubahan_status')).toBe('Perubahan Status');
    expect(getLocalizedLogAction('perubahan_kondisi')).toBe('Perubahan Kondisi');
    expect(getLocalizedLogAction('perubahan_garansi')).toBe('Perubahan Garansi');
    expect(getLocalizedLogAction('pemindahan')).toBe('Pemindahan');
    expect(getLocalizedLogAction('peminjaman')).toBe('Peminjaman');
    expect(getLocalizedLogAction('pengembalian')).toBe('Pengembalian');
    expect(getLocalizedLogAction('pengembalian_assignment')).toBe('Pengembalian Assignment');
    expect(getLocalizedLogAction('perawatan_korektif')).toBe('Perawatan Korektif');
    expect(getLocalizedLogAction('approval')).toBe('Persetujuan');
    expect(getLocalizedLogAction('persetujuan')).toBe('Persetujuan');
    expect(getLocalizedLogAction('penghapusan')).toBe('Penghapusan');
    expect(getLocalizedLogAction('deaktivasi')).toBe('Penghapusan');
    expect(getLocalizedLogAction('adjustment')).toBe('Penyesuaian');
    expect(getLocalizedLogAction('assignment')).toBe('Assignment');
    expect(getLocalizedLogAction('disapproval')).toBe('Penolakan');
    expect(getLocalizedLogAction('penolakan')).toBe('Penolakan');
    expect(getLocalizedLogAction('quality_control')).toBe('Quality Control');
  });

  it('translates all core audit actions to English when active locale is en', () => {
    setI18nLanguage('en');
    expect(getLocalizedLogAction('registrasi')).toBe('Registration');
    expect(getLocalizedLogAction('perubahan_status')).toBe('Status Change');
    expect(getLocalizedLogAction('perubahan_kondisi')).toBe('Condition Change');
    expect(getLocalizedLogAction('perubahan_garansi')).toBe('Warranty Change');
    expect(getLocalizedLogAction('pemindahan')).toBe('Relocation');
    expect(getLocalizedLogAction('peminjaman')).toBe('Borrowing');
    expect(getLocalizedLogAction('pengembalian')).toBe('Return');
    expect(getLocalizedLogAction('pengembalian_assignment')).toBe('Assignment Return');
    expect(getLocalizedLogAction('perawatan_korektif')).toBe('Corrective Maintenance');
    expect(getLocalizedLogAction('approval')).toBe('Approval');
    expect(getLocalizedLogAction('persetujuan')).toBe('Approval');
    expect(getLocalizedLogAction('penghapusan')).toBe('Deletion');
    expect(getLocalizedLogAction('deaktivasi')).toBe('Deletion');
    expect(getLocalizedLogAction('adjustment')).toBe('Adjustment');
    expect(getLocalizedLogAction('assignment')).toBe('Assignment');
    expect(getLocalizedLogAction('disapproval')).toBe('Disapproval');
    expect(getLocalizedLogAction('penolakan')).toBe('Disapproval');
    expect(getLocalizedLogAction('quality_control')).toBe('Quality Control');
  });

  it('handles case insensitivity for canonical snake_case keys', () => {
    setI18nLanguage('en');
    expect(getLocalizedLogAction('perubahan_status')).toBe('Status Change');
    expect(getLocalizedLogAction('perubahan_kondisi')).toBe('Condition Change');
    expect(getLocalizedLogAction('REGISTRASI')).toBe('Registration');
    expect(getLocalizedLogAction('assignment_tak_valid')).toBe('Invalid Assignment');
    setI18nLanguage('id');
    expect(getLocalizedLogAction('assignment_tak_valid')).toBe('Assignment Tak Valid');
  });

  it('supports passing custom component-scoped translator function', () => {
    const mockT = (key: string) => `mock:${key}`;
    expect(getLocalizedLogAction('registrasi', mockT)).toBe('mock:admin.logActionTypes.registrasi');
  });

  it('falls back gracefully on unknown, empty or dash values', () => {
    expect(getLocalizedLogAction(null)).toBe('-');
    expect(getLocalizedLogAction(undefined)).toBe('-');
    expect(getLocalizedLogAction('-')).toBe('-');
    expect(getLocalizedLogAction('UnknownAction123')).toBe('UnknownAction123');
  });

  describe('renderLogNote', () => {
    it('returns dash for null, undefined or empty notes', () => {
      expect(renderLogNote(null)).toBe('-');
      expect(renderLogNote(undefined)).toBe('-');
      expect(renderLogNote('')).toBe('-');
      expect(renderLogNote('-')).toBe('-');
    });

    it('returns plain text when no requestId is provided', () => {
      const vnode = renderLogNote('Peminjaman (ST) 2026-11-0002 untuk Yoga (265656).');
      expect(isVNode(vnode)).toBe(true);
      expect((vnode as any).children[0]).toBe('Peminjaman (ST) 2026-11-0002 untuk Yoga (265656).');
    });

    it('renders interactive link when requestId and request number are present in note', () => {
      const vnode = renderLogNote(
        'Peminjaman (ST) 2026-11-0002 untuk Yoga (265656). Catatan: Keperluan site.',
        42,
        '2026-11-0002'
      );
      expect(isVNode(vnode)).toBe(true);
      const children = (vnode as any).children;
      expect(children).toHaveLength(3);
      expect(children[0]).toBe('Peminjaman (ST) ');
      expect(isVNode(children[1])).toBe(true);
      expect(children[1].props.href).toBe('/smart/requests/2026-11-0002');
      expect(children[2]).toBe(' untuk Yoga (265656). Catatan: Keperluan site.');
    });

    it('renders list items when note contains pipeline delimiter', () => {
      const vnode = renderLogNote('Line 1 | Line 2', null);
      expect(isVNode(vnode)).toBe(true);
      expect((vnode as any).type).toBe('ul');
      expect((vnode as any).children).toHaveLength(2);
    });
  });
});
