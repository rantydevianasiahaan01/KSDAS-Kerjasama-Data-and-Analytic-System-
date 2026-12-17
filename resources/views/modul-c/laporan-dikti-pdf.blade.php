{{-- Laporan Kerja Sama Tridharma format akreditasi (LKPS Tabel 1) untuk PDF (S5-05, US-2.14). Data dari DiktiReportGenerator::build(). --}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Kerja Sama Tridharma - {{ $report['prodi']['name'] }} - {{ $report['academicYear']['name'] }}</title>
<style>
    @page { margin: 18mm 14mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 8.5pt; color: #111; }
    h1 { font-size: 13pt; margin: 0 0 6px; }
    .meta td { padding: 1px 10px 1px 0; border: 0; }
    .status { font-weight: bold; }
    .status.missing { color: #8a5a00; }
    h2 { font-size: 10pt; margin: 14px 0 4px; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th, table.data td { border: 0.6px solid #777; padding: 3px 4px; vertical-align: top; }
    table.data th { background: #d8d8d4; font-weight: bold; text-align: left; }
    td.no { width: 18px; text-align: right; }
    td.missing { background: #ffe600; font-style: italic; }
    .empty { font-style: italic; color: #555; padding: 4px 0; }
    .sum { color: #444; margin-top: 3px; }
    .footer { margin-top: 14px; color: #555; font-size: 7.5pt; }
</style>
</head>
<body>
    <h1>Laporan Kerja Sama Tridharma — Format Akreditasi (LKPS Tabel 1)</h1>
    <table class="meta">
        <tr><td>Program Studi</td><td>{{ trim(($report['prodi']['kode'] ? $report['prodi']['kode'].' — ' : '').$report['prodi']['name']) }}</td></tr>
        <tr><td>Tahun Akademik (TS)</td><td>{{ $report['academicYear']['name'] }}</td></tr>
        <tr><td>Periode</td><td>{{ $report['period']['label'] }}</td></tr>
        <tr><td>Kelengkapan</td><td>{{ $report['progress']['percent'] }}% ({{ $report['progress']['filled'] }} dari {{ $report['progress']['total'] }} isian)</td></tr>
        <tr><td>Status</td><td class="status {{ $report['isComplete'] ? '' : 'missing' }}">{{ $report['isComplete'] ? 'Lengkap' : \App\Services\ModulC\DiktiReportGenerator::MISSING.' ('.count($report['missingFields']).' isian)' }}</td></tr>
    </table>

    @foreach ($report['sections'] as $section)
        <h2>{{ $section['title'] }}</h2>
        @if ($section['rows'] === [])
            <div class="empty">Tidak ada data</div>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>No</th>
                        @foreach (\App\Services\ModulC\DiktiReportGenerator::COLUMNS as $label)
                            <th>{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($section['rows'] as $row)
                        <tr>
                            <td class="no">{{ $row['no'] }}</td>
                            @foreach (array_keys(\App\Services\ModulC\DiktiReportGenerator::COLUMNS) as $key)
                                <td class="{{ in_array($key, $row['missing'], true) ? 'missing' : '' }}">{{ $row[$key] }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <div class="sum">Jumlah per tingkat: {{ collect($section['byTingkat'])->map(fn ($count, $label) => "{$label} {$count}")->implode(', ') }}</div>
    @endforeach

    @if ($report['missingFields'] !== [])
        <h2>Isian yang belum lengkap</h2>
        <table class="data">
            <thead><tr><th>Tabel</th><th>No</th><th>Naskah</th><th>Isian Kosong</th></tr></thead>
            <tbody>
                @foreach ($report['missingFields'] as $item)
                    <tr><td>{{ $item['section'] }}</td><td class="no">{{ $item['no'] }}</td><td>{{ $item['naskah'] ?? '-' }}</td><td>{{ $item['field'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @php($dataDigest = hash('sha256', (string) json_encode($report, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)))
    <div class="footer">
        Dibuat {{ \Illuminate\Support\Carbon::parse($report['generatedAt'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · KSDAS Modul C<br>
        Integritas Data (SHA-256): {{ $dataDigest }}
    </div>
</body>
</html>
