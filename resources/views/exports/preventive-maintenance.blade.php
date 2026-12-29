@php
    // Guarantee zero horizontal overflow on A4 Landscape (277mm printable width) across ALL modes
    // by capping each horizontal page section to at most 5 balanced time columns (>= 14.4mm per column)
    // while repeating Location, Detail Aset, Detail Checklist, and Nama Petugas on every section.
    $maxColsPerPage = 5;
    $totalTimeCols = count($time_columns);

    $unitPrefix = match ($mode) {
        'daily' => ($header['schedule_label'] ?? '') === 'Setiap 1 Hari' ? 'Tanggal' : 'Periode',
        'weekly' => ($header['schedule_label'] ?? '') === 'Setiap 1 Minggu' ? 'Minggu' : 'Periode',
        'monthly' => ($header['schedule_label'] ?? '') === 'Setiap 1 Bulan' ? 'Bulan' : 'Periode',
        default => 'Periode',
    };

    if ($totalTimeCols > $maxColsPerPage) {
        $chunkCount = (int) ceil($totalTimeCols / $maxColsPerPage);
        $balancedSize = (int) ceil($totalTimeCols / $chunkCount);
        $rawChunks = array_chunk($time_columns, $balancedSize);
        $totalChunks = count($rawChunks);

        $chunks = [];
        foreach ($rawChunks as $idx => $slice) {
            $firstLabel = $slice[0]['label'];
            $lastLabel = $slice[count($slice) - 1]['label'];
            $rangeText = $firstLabel === $lastLabel ? "{$unitPrefix} {$firstLabel}" : "{$unitPrefix} {$firstLabel}–{$lastLabel}";
            $chunks[] = [
                'cols' => $slice,
                'section_label' => 'Bagian ' . ($idx + 1) . "/{$totalChunks} ({$rangeText})",
            ];
        }
    } else {
        $chunks = [
            [
                'cols' => $time_columns,
                'section_label' => null,
            ],
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $header['title'] }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            color: #000000;
            background: #ffffff;
            font-size: 7.5pt;
        }
        .page-section {
            width: 100%;
        }
        .page-break-before {
            page-break-before: always;
        }
        .report-title {
            text-align: center;
            font-size: 11.5pt;
            font-weight: bold;
            margin: 0 0 6px 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .meta-table td {
            border: none;
            padding: 1px 0;
            font-size: 8.5pt;
            font-weight: bold;
        }
        .section-indicator {
            text-align: right;
            font-size: 8pt;
            font-weight: bold;
            color: #334155;
            white-space: nowrap;
        }
        table.checklist-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 7.2pt;
        }
        table.checklist-table thead {
            display: table-header-group;
        }
        table.checklist-table tr {
            page-break-inside: avoid;
        }
        table.checklist-table th,
        table.checklist-table td {
            border: 1px solid #000000;
            padding: 3px 3px;
            text-align: center;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
            overflow: hidden;
        }
        table.checklist-table th {
            background-color: #dbe5f2;
            font-weight: bold;
            font-size: 7.3pt;
        }
        td.building-cell {
            background-color: #dbe5f2;
            font-weight: bold;
        }
        td.code-cell {
            word-break: break-all;
        }
        td.checklist-label {
            text-align: left;
            padding-left: 4px;
        }
        td.performer-cell {
            font-weight: bold;
        }
        td.result-ok {
            background-color: #92d050;
            font-weight: bold;
            white-space: nowrap;
        }
        td.result-not-ok {
            background-color: #ff9393;
            font-weight: bold;
            white-space: nowrap;
        }
        /* Atomic single-<tr> nested checklist sub-table prevents Dompdf rowspan page-break shifting */
        td.nested-checklist-host {
            padding: 0 !important;
            vertical-align: top !important;
        }
        table.inner-checklist {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 7.2pt;
        }
        table.inner-checklist td {
            border: none;
            border-right: 1px solid #000000;
            border-bottom: 1px solid #000000;
            padding: 3px 3px;
            text-align: center;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
            overflow: hidden;
        }
        table.inner-checklist td.checklist-label {
            text-align: left;
            padding-left: 4px;
        }
        table.inner-checklist td:last-child {
            border-right: none;
        }
        table.inner-checklist tr:last-child td {
            border-bottom: none;
        }
        .detail-banner {
            margin-top: 10px;
            border: 1px solid #000000;
            background-color: #c7daf1;
            text-align: center;
            font-weight: bold;
            font-size: 9pt;
            padding: 4px 6px;
            page-break-after: avoid;
        }
        .notes-box {
            border: 1px solid #000000;
            border-top: none;
            padding: 6px 8px;
            font-size: 8pt;
            font-weight: normal;
            text-align: left;
            line-height: 1.45;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .notes-box p {
            margin: 0 0 2px 0;
            page-break-inside: avoid;
        }
        .signature-wrap {
            margin-top: 14px;
            width: 100%;
            page-break-inside: avoid;
        }
        .signature-box {
            width: 180px;
            margin-left: auto;
            text-align: center;
            font-size: 8.5pt;
            font-weight: bold;
        }
        .signature-space {
            height: 46px;
        }
    </style>
</head>
<body>
@foreach ($chunks as $chunkIndex => $chunk)
    @php
        $chunkCols = $chunk['cols'];
        $colCount = count($chunkCols);
        $totalCols = 9 + $colCount;

        // Deterministic <colgroup> widths summing to exactly 100%
        if ($colCount === 1) {
            $colWidths = [
                'building' => 9.0,
                'floor' => 7.0,
                'room' => 12.0,
                'number' => 11.0,
                'type' => 9.0,
                'brand' => 6.5,
                'spec' => 10.5,
                'checklist' => 17.0,
                'time' => 9.0,
                'performer' => 9.0,
            ];
        } else {
            $timeEach = round(26.0 / $colCount, 2);
            $timeTotal = round($timeEach * $colCount, 2);
            $checklistW = round(12.0 + (26.0 - $timeTotal), 2);
            $colWidths = [
                'building' => 8.0,
                'floor' => 6.5,
                'room' => 9.5,
                'number' => 9.5,
                'type' => 7.5,
                'brand' => 5.5,
                'spec' => 7.5,
                'checklist' => $checklistW,
                'time' => $timeEach,
                'performer' => 8.0,
            ];
        }

        // Exact relative percentages for the nested sub-table spanning (checklist + time columns)
        $spannedTotalPct = $colWidths['checklist'] + ($colWidths['time'] * $colCount);
        $innerTimeEachPct = round(($colWidths['time'] / $spannedTotalPct) * 100, 4);
        $innerChecklistPct = round(100 - ($innerTimeEachPct * $colCount), 4);
    @endphp
    <div class="page-section {{ $chunkIndex > 0 ? 'page-break-before' : '' }}">
        <div class="report-title">{{ $header['title'] }}</div>

        <table class="meta-table">
            <tr>
                <td>Pekerjaan: {{ $header['instruction'] }}</td>
                @if (!empty($chunk['section_label']))
                    <td class="section-indicator">{{ $chunk['section_label'] }}</td>
                @endif
            </tr>
            <tr>
                <td colspan="{{ !empty($chunk['section_label']) ? 2 : 1 }}">Jadwal: {{ $header['schedule_label'] }}</td>
            </tr>
            @if (!empty($header['month_label']))
                <tr>
                    <td colspan="{{ !empty($chunk['section_label']) ? 2 : 1 }}">Bulan: {{ $header['month_label'] }}</td>
                </tr>
            @endif
            <tr>
                <td colspan="{{ !empty($chunk['section_label']) ? 2 : 1 }}">Tahun: {{ $header['year_label'] }}</td>
            </tr>
        </table>

        <table class="checklist-table">
            <colgroup>
                <col style="width: {{ $colWidths['building'] }}%;">
                <col style="width: {{ $colWidths['floor'] }}%;">
                <col style="width: {{ $colWidths['room'] }}%;">
                <col style="width: {{ $colWidths['number'] }}%;">
                <col style="width: {{ $colWidths['type'] }}%;">
                <col style="width: {{ $colWidths['brand'] }}%;">
                <col style="width: {{ $colWidths['spec'] }}%;">
                <col style="width: {{ $colWidths['checklist'] }}%;">
                @foreach ($chunkCols as $colDef)
                    <col style="width: {{ $colWidths['time'] }}%;">
                @endforeach
                <col style="width: {{ $colWidths['performer'] }}%;">
            </colgroup>
            <thead>
                <tr>
                    <th rowspan="2">Lokasi (Gedung)</th>
                    <th colspan="2">Lokasi (Lantai)</th>
                    <th colspan="4">Detail Aset</th>
                    <th rowspan="2">Detail Checklist</th>
                    @if ($mode === 'yearly')
                        <th rowspan="2">{{ $header['table_group_title'] }}</th>
                    @else
                        <th colspan="{{ $colCount }}">{{ $header['table_group_title'] }}</th>
                    @endif
                    <th rowspan="2">Nama<br>Petugas</th>
                </tr>
                <tr>
                    <th>Lantai</th>
                    <th>Nama Ruangan</th>
                    <th>Nomor</th>
                    <th>Tipe</th>
                    <th>Merk</th>
                    <th>Spesifikasi</th>
                    @if ($mode !== 'yearly')
                        @foreach ($chunkCols as $colDef)
                            <th>{{ $colDef['label'] }}</th>
                        @endforeach
                    @endif
                </tr>
            </thead>

            <tbody>
            @forelse ($assets as $asset)
                @php
                    $rowCount = max(1, count($asset['checklist_rows']));
                @endphp

                @if ($rowCount === 1)
                    @php $ciRow = $asset['checklist_rows'][0]; @endphp
                    <tr>
                        <td class="building-cell">{{ $asset['level_1'] }}</td>
                        <td>{{ $asset['level_2'] }}</td>
                        <td>{{ $asset['level_3'] }}</td>
                        <td class="code-cell">{{ $asset['number'] }}</td>
                        <td>{{ $asset['type_label'] }}</td>
                        <td>{{ $asset['brand'] }}</td>
                        <td>{{ $asset['specification'] }}</td>
                        <td class="checklist-label">{{ $ciRow['label'] }}</td>
                        @foreach ($chunkCols as $colDef)
                            @php
                                $val = $ciRow['results'][$colDef['key']] ?? '';
                                $cellClass = $val === 'OK' ? 'result-ok' : ($val === 'Not OK' ? 'result-not-ok' : '');
                            @endphp
                            <td class="{{ $cellClass }}">{{ $val }}</td>
                        @endforeach
                        <td class="performer-cell">{!! nl2br(e($asset['performers_text'])) !!}</td>
                    </tr>
                @elseif ($rowCount <= 12)
                    {{-- Single atomic <tr> with nested sub-table: Dompdf never splits rows or shifts columns across pages --}}
                    <tr>
                        <td class="building-cell">{{ $asset['level_1'] }}</td>
                        <td>{{ $asset['level_2'] }}</td>
                        <td>{{ $asset['level_3'] }}</td>
                        <td class="code-cell">{{ $asset['number'] }}</td>
                        <td>{{ $asset['type_label'] }}</td>
                        <td>{{ $asset['brand'] }}</td>
                        <td>{{ $asset['specification'] }}</td>
                        <td colspan="{{ 1 + $colCount }}" class="nested-checklist-host">
                            <table class="inner-checklist">
                                <colgroup>
                                    <col style="width: {{ $innerChecklistPct }}%;">
                                    @foreach ($chunkCols as $colDef)
                                        <col style="width: {{ $innerTimeEachPct }}%;">
                                    @endforeach
                                </colgroup>
                                @foreach ($asset['checklist_rows'] as $ciRow)
                                    <tr>
                                        <td class="checklist-label">{{ $ciRow['label'] }}</td>
                                        @foreach ($chunkCols as $colDef)
                                            @php
                                                $val = $ciRow['results'][$colDef['key']] ?? '';
                                                $cellClass = $val === 'OK' ? 'result-ok' : ($val === 'Not OK' ? 'result-not-ok' : '');
                                            @endphp
                                            <td class="{{ $cellClass }}">{{ $val }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                        <td class="performer-cell">{!! nl2br(e($asset['performers_text'])) !!}</td>
                    </tr>
                @else
                    {{-- Ultra-tall asset (>12 checklist items): flat rows with repeated metadata so it paginates cleanly --}}
                    @foreach ($asset['checklist_rows'] as $ciRow)
                        <tr>
                            <td class="building-cell">{{ $asset['level_1'] }}</td>
                            <td>{{ $asset['level_2'] }}</td>
                            <td>{{ $asset['level_3'] }}</td>
                            <td class="code-cell">{{ $asset['number'] }}</td>
                            <td>{{ $asset['type_label'] }}</td>
                            <td>{{ $asset['brand'] }}</td>
                            <td>{{ $asset['specification'] }}</td>
                            <td class="checklist-label">{{ $ciRow['label'] }}</td>
                            @foreach ($chunkCols as $colDef)
                                @php
                                    $val = $ciRow['results'][$colDef['key']] ?? '';
                                    $cellClass = $val === 'OK' ? 'result-ok' : ($val === 'Not OK' ? 'result-not-ok' : '');
                                @endphp
                                <td class="{{ $cellClass }}">{{ $val }}</td>
                            @endforeach
                            <td class="performer-cell">{!! nl2br(e($asset['performers_text'])) !!}</td>
                        </tr>
                    @endforeach
                @endif
            @empty
                <tr>
                    <td colspan="{{ $totalCols }}" style="padding: 10px;">
                        Tidak ada data aset aktif untuk jadwal ini.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endforeach

<div class="detail-banner">Detail Maintenance</div>
<div class="notes-box">
    <p>Catatan:</p>
    @forelse ($notes as $noteLine)
        <p>{{ $noteLine }}</p>
    @empty
        <p>-</p>
    @endforelse
</div>

<div class="signature-wrap">
    <div class="signature-box">
        <div>Dibuat Oleh,</div>
        <div class="signature-space"></div>
        <div>{{ $exported_by }}</div>
    </div>
</div>
</body>
</html>
