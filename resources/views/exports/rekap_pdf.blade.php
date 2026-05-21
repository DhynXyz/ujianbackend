<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Rekap Nilai - {{ $mapel }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        h2 { text-align: center; margin-bottom: 4px; }
        .subtitle { text-align: center; color: #555; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #2563eb; color: white; padding: 6px 8px; text-align: left; }
        td { padding: 5px 8px; border-bottom: 1px solid #e5e7eb; }
        tr:nth-child(even) td { background: #f9fafb; }
        .stats { display: flex; gap: 16px; margin-bottom: 16px; font-size: 12px; }
        .stat-box { border: 1px solid #d1d5db; border-radius: 6px; padding: 8px 12px; }
        .stat-label { color: #6b7280; }
        .stat-value { font-weight: bold; font-size: 16px; }
        .footer { margin-top: 16px; font-size: 10px; color: #9ca3af; }
    </style>
</head>
<body>
    <h2>REKAP NILAI UJIAN</h2>
    <div class="subtitle">Mata Pelajaran: {{ $mapel }} &nbsp;|&nbsp; Dicetak: {{ now()->format('d/m/Y H:i') }}</div>

    <div class="stats">
        <div class="stat-box">
            <div class="stat-label">Total Peserta</div>
            <div class="stat-value">{{ $stats['total_peserta'] }}</div>
        </div>
        <div class="stat-box">
            <div class="stat-label">Nilai Tertinggi</div>
            <div class="stat-value">{{ number_format($stats['tertinggi'], 2) }}</div>
        </div>
        <div class="stat-box">
            <div class="stat-label">Nilai Terendah</div>
            <div class="stat-value">{{ number_format($stats['terendah'], 2) }}</div>
        </div>
        <div class="stat-box">
            <div class="stat-label">Rata-rata</div>
            <div class="stat-value">{{ number_format($stats['rata_rata'], 2) }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>No Peserta</th>
                <th>Nama</th>
                <th>Kelas</th>
                <th>Jurusan</th>
                <th>Nilai</th>
                <th>Benar</th>
                <th>Salah</th>
                <th>Tdk Dijawab</th>
                <th>Pelanggaran</th>
                <th>Waktu Submit</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rekap as $i => $r)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $r->no_peserta }}</td>
                <td>{{ $r->nama }}</td>
                <td>{{ $r->kelas }}</td>
                <td>{{ $r->jurusan }}</td>
                <td><strong>{{ number_format($r->nilai, 2) }}</strong></td>
                <td>{{ $r->jumlah_benar }}</td>
                <td>{{ $r->jumlah_salah }}</td>
                <td>{{ $r->tidak_dijawab }}</td>
                <td>{{ $r->pelanggaran }}</td>
                <td>{{ \Carbon\Carbon::parse($r->submitted_at)->format('d/m/Y H:i') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">Dokumen ini digenerate otomatis oleh Sistem Ujian Online</div>
</body>
</html>
