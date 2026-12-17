# Langkah 27: membuat pintasan Desktop "OVI Kasir" = Chrome yang mencetak LANGSUNG tanpa kotak cetak.
# Jalankan dari folder proyek:
#   powershell -ExecutionPolicy Bypass -File scripts\buat-pintasan-kasir.ps1
# Aman diulang (pintasan lama ditimpa). Alamat lain: tambahkan  -Alamat "https://domain-anda/app/pos"
param([string]$Alamat = "http://127.0.0.1:8000/app/pos")

$calon = @($env:ProgramFiles, ${env:ProgramFiles(x86)}, $env:LOCALAPPDATA) |
    Where-Object { $_ } |
    ForEach-Object { Join-Path $_ "Google\Chrome\Application\chrome.exe" }
$chrome = $calon | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $chrome) { Write-Host "GAGAL: Google Chrome tidak ditemukan"; exit 0 }

# Profil terpisah: agar --kiosk-printing tetap berlaku walau Chrome biasa sedang terbuka.
$profil = Join-Path $env:LOCALAPPDATA "OviKasirChrome"
$tujuan = Join-Path ([Environment]::GetFolderPath("Desktop")) "OVI Kasir.lnk"

try {
    $p = (New-Object -ComObject WScript.Shell).CreateShortcut($tujuan)
    $p.TargetPath = $chrome
    $p.Arguments  = "--kiosk-printing --user-data-dir=`"$profil`" --no-first-run --app=$Alamat"
    $p.Save()
    Write-Host "TERPASANG: $tujuan"
} catch {
    Write-Host "GAGAL: $($_.Exception.Message)"
}
