# Mengukur waktu respons HTTP endpoint Modul C (5 kali per endpoint) dan menyimpan hasilnya ke CSV.
# Server harus sudah berjalan: $env:DB_DATABASE="itdel_kerjasama_perf"; php artisan serve
# Jalankan: powershell -File .docs/pengujian/ukur-respons.ps1 -Session <cookie> -Label "3006 naskah"
param(
    [Parameter(Mandatory = $true)][string]$Session,
    [string]$Label = "",
    [string]$BaseUrl = "http://127.0.0.1:8000",
    [int]$Ulang = 5,
    [string]$Csv = ".docs/pengujian/hasil-respons.csv"
)

$endpoints = [ordered]@{
    "Halaman Analisis (GET /admin/analisis)"    = "/admin/analisis"
    "Ekspor Excel naskah (semua)"               = "/modul-c/ekspor/naskah"
    "Ekspor Excel capaian AMI"                  = "/modul-c/ekspor/ami"
    "Template impor AMI"                        = "/modul-c/ami/template"
}

$baris = foreach ($nama in $endpoints.Keys) {
    $waktu = @(); $status = ""; $ukuran = 0
    for ($i = 0; $i -lt $Ulang; $i++) {
        $out = curl.exe -s -o NUL -w "%{http_code} %{time_total} %{size_download}" -H "Cookie: kerjasama_session=$Session" "$BaseUrl$($endpoints[$nama])"
        $p = $out -split " "
        $status = $p[0]; $waktu += [double]::Parse($p[1], [Globalization.CultureInfo]::InvariantCulture) * 1000; $ukuran = [int]$p[2]
    }
    if ($status -ne "200") { Write-Warning "$nama mengembalikan status $status (cookie kedaluwarsa atau server salah database?)" }
    [pscustomobject]@{
        Data = $Label; Endpoint = $nama; Status = $status
        "Rata2 (ms)" = [math]::Round(($waktu | Measure-Object -Average).Average)
        "Min (ms)" = [math]::Round(($waktu | Measure-Object -Minimum).Minimum)
        "Maks (ms)" = [math]::Round(($waktu | Measure-Object -Maximum).Maximum)
        "Ukuran (KB)" = [math]::Round($ukuran / 1024, 1)
    }
}

$baris | Format-Table -AutoSize
$baris | Export-Csv -Path $Csv -Append -NoTypeInformation -Encoding UTF8
Write-Host "Ditambahkan ke $Csv"
