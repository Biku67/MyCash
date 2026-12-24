# Membuat arsip aset untuk diunggah manual ke public_html via cPanel File Manager
# (dipakai kalau hosting tidak menyediakan terminal/SSH).
#
# Jalankan dari root projek di Windows:
#   npm run build
#   powershell -ExecutionPolicy Bypass -File scripts/make-asset-archive.ps1
#
# Hasil: storage/app/mycash-assets.zip
# Unggah zip tersebut ke public_html lalu Extract.

$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$public = Join-Path $root 'public'
$output = Join-Path $root 'storage/app/mycash-assets.zip'

if (-not (Test-Path (Join-Path $public 'build'))) {
    throw "Folder public/build tidak ditemukan. Jalankan 'npm run build' lebih dulu."
}

$staging = Join-Path ([System.IO.Path]::GetTempPath()) ('mycash-assets-' + [Guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Force -Path $staging | Out-Null

foreach ($dir in @('build', 'assets', 'vendor')) {
    $source = Join-Path $public $dir
    if (Test-Path $source) {
        Copy-Item $source (Join-Path $staging $dir) -Recurse -Force
    }
}

foreach ($file in @('favicon.ico', 'robots.txt')) {
    $source = Join-Path $public $file
    if (Test-Path $source) {
        Copy-Item $source (Join-Path $staging $file) -Force
    }
}

if (Test-Path $output) {
    Remove-Item $output -Force
}
Compress-Archive -Path (Join-Path $staging '*') -DestinationPath $output -Force
Remove-Item $staging -Recurse -Force

$sizeMb = [math]::Round((Get-Item $output).Length / 1MB, 2)
Write-Host "Arsip dibuat: $output ($sizeMb MB)"
Write-Host "Langkah berikutnya:"
Write-Host "  1. Buka cPanel -> File Manager -> public_html"
Write-Host "  2. Upload storage/app/mycash-assets.zip"
Write-Host "  3. Klik kanan file itu -> Extract"
