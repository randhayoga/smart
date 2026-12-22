<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $header['title'] }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 15mm;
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
        }
        .header {
            text-align: center;
            margin-bottom: 14px;
        }
        .title {
            font-size: 13pt;
            font-weight: bold;
            margin: 0 0 4px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .subtitle {
            font-size: 9.5pt;
            font-weight: bold;
            margin: 2px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 8.5pt;
        }
        thead {
            display: table-header-group;
        }
        tr {
            page-break-inside: avoid;
        }
        th, td {
            border: 1px solid #333333;
            padding: 4px 6px;
            text-align: left;
            vertical-align: middle;
        }
        th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: center;
            white-space: nowrap;
        }
        td.text-center {
            text-align: center;
        }
        td.nowrap {
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $header['title'] }}</div>
        @if (!empty($header['subtitle_room']))
            <div class="subtitle">{{ $header['subtitle_room'] }}</div>
        @endif
        @if (!empty($header['subtitle_location']))
            <div class="subtitle">{{ $header['subtitle_location'] }}</div>
        @endif
        <div class="subtitle">{{ $header['subtitle_period'] }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 35px;">No</th>
                <th>Nomor Aset</th>
                <th>Nama</th>
                <th>Merek</th>
                <th>Kategori</th>
                <th>Lokasi</th>
                <th style="width: 75px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="text-center nowrap">{{ $row['no'] }}</td>
                    <td class="nowrap">{{ $row['number'] }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['brand'] }}</td>
                    <td>{{ $row['category'] }}</td>
                    <td>{{ $row['location'] }}</td>
                    <td class="text-center nowrap">{{ $row['status'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Tidak ada data aset aktif untuk lokasi ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
