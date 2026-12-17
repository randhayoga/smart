<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preventive Maintenance Digest - SMART</title>
    <style>
        body { margin: 0; padding: 0; background-color: #f8fafc; color: #0f172a; font-family: Helvetica, Arial, sans-serif; }
        .wrapper { width: 100%; background-color: #f8fafc; padding: 32px 16px; }
        .card { max-width: 640px; margin: 0 auto; background-color: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; }
        .accent { height: 4px; background: linear-gradient(to right, #0ea5e9, #10b981); }
        .header { padding: 20px 28px; border-bottom: 1px solid #f1f5f9; }
        .content { padding: 24px 28px; font-size: 14px; line-height: 1.5; }
        .section-title { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; margin: 20px 0 8px; }
        .overdue { color: #e11d48; }
        .due-soon { color: #d97706; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 13px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e2e8f0; }
        th { background-color: #f8fafc; color: #475569; font-weight: 600; }
        .btn { display: inline-block; padding: 10px 18px; background-color: #0f172a; color: #ffffff !important; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 13px; }
        .footer { padding: 16px 28px; background-color: #f8fafc; color: #64748b; font-size: 12px; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="card">
        <div class="accent"></div>
        <div class="header">
            <strong style="font-size: 16px;">SMART — Preventive Maintenance Daily Digest</strong>
        </div>
        <div class="content">
            <p>Halo {{ $recipientName ?: 'Tim Preventive Maintenance' }},</p>
            <p>Berikut ringkasan aset yang memerlukan <strong>Preventive Maintenance</strong> hari ini:</p>

            @if(count($overdueItems) > 0)
                <div class="section-title overdue">Terlewat / Overdue ({{ count($overdueItems) }})</div>
                <table>
                    <thead>
                        <tr>
                            <th>Aset</th>
                            <th>Jenis</th>
                            <th>Frekuensi</th>
                            <th>Jatuh Tempo</th>
                            <th>Lokasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($overdueItems as $item)
                            <tr>
                                <td>
                                    <a href="{{ $item['scan_url'] }}" style="color:#0284c7;text-decoration:none;font-weight:600;">
                                        {{ $item['asset_number'] }}
                                    </a>
                                    <div style="color:#64748b;font-size:12px;">{{ $item['model_name'] }}</div>
                                </td>
                                <td>{{ $item['type_name'] }}</td>
                                <td>{{ $item['frequency_label'] }}</td>
                                <td style="color:#e11d48;font-weight:600;">{{ $item['due_date'] }}</td>
                                <td>{{ $item['location'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if(count($dueSoonItems) > 0)
                <div class="section-title due-soon">Mendekati Jadwal / Due Soon ({{ count($dueSoonItems) }})</div>
                <table>
                    <thead>
                        <tr>
                            <th>Aset</th>
                            <th>Jenis</th>
                            <th>Frekuensi</th>
                            <th>Jatuh Tempo</th>
                            <th>Lokasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dueSoonItems as $item)
                            <tr>
                                <td>
                                    <a href="{{ $item['scan_url'] }}" style="color:#0284c7;text-decoration:none;font-weight:600;">
                                        {{ $item['asset_number'] }}
                                    </a>
                                    <div style="color:#64748b;font-size:12px;">{{ $item['model_name'] }}</div>
                                </td>
                                <td>{{ $item['type_name'] }}</td>
                                <td>{{ $item['frequency_label'] }}</td>
                                <td style="color:#d97706;font-weight:600;">{{ $item['due_date'] }}</td>
                                <td>{{ $item['location'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <div style="margin-top: 20px;">
                <a href="{{ $workspaceUrl }}" class="btn">Buka Halaman Preventive Maintenance</a>
            </div>
        </div>
        <div class="footer">
            Email ini dikirim otomatis oleh sistem SMART. Hanya mencakup aset aktif dengan kondisi baik.
        </div>
    </div>
</div>
</body>
</html>
