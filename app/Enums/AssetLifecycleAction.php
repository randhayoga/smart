<?php

namespace App\Enums;

use App\Enums\Concerns\HasValues;

/**
 * Canonical action type values for asset lifecycle logs.
 */
enum AssetLifecycleAction: string
{
    use HasValues;

    case REGISTRASI = 'registrasi';
    case PERUBAHAN_STATUS = 'perubahan_status';
    case PERUBAHAN_KONDISI = 'perubahan_kondisi';
    case PERUBAHAN_GARANSI = 'perubahan_garansi';
    case QUALITY_CONTROL = 'quality_control';
    case PEMINDAHAN = 'pemindahan';
    case PEMINJAMAN = 'peminjaman';
    case PENGEMBALIAN = 'pengembalian';
    case PENGEMBALIAN_ASSIGNMENT = 'pengembalian_assignment';
    case PERAWATAN_KOREKTIF = 'perawatan_korektif';
    case PERAWATAN_PREVENTIF = 'perawatan_preventif';
    case APPROVAL = 'approval';
    case PERSETUJUAN = 'persetujuan';
    case PENOLAKAN = 'penolakan';
    case ASSIGNMENT = 'assignment';
    case STOCK_OPNAME = 'stock_opname';
}
