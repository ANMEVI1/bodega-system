$ErrorActionPreference = 'Stop'

$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$toolsPath = Join-Path $projectRoot '.tools'
$phpDir = Get-ChildItem -Path $toolsPath -Directory -Filter 'php-8.3.*-nts-Win32-vs16-x64' -ErrorAction SilentlyContinue |
    Sort-Object Name -Descending |
    Select-Object -First 1
$phpPath = if ($phpDir) { $phpDir.FullName } else { Join-Path $toolsPath 'php-8.3.37-nts-Win32-vs16-x64' }
$phpExecutable = Join-Path $phpPath 'php.exe'
$phpIni = Join-Path $phpPath 'php.ini'

if (-not (Test-Path $phpExecutable) -or -not (Test-Path $phpIni)) {
    throw 'Falta PHP portátil. Ejecuta primero .\scripts\setup-isolated.ps1.'
}
if (-not (Test-Path (Join-Path $projectRoot 'vendor\autoload.php'))) {
    throw 'Faltan dependencias de Composer. Ejecuta primero .\scripts\setup-isolated.ps1.'
}
if (-not (Test-Path (Join-Path $projectRoot 'public\build\manifest.json'))) {
    throw 'Faltan recursos compilados. Ejecuta primero .\scripts\setup-isolated.ps1.'
}

Set-Location $projectRoot
$tmpPath = Join-Path $projectRoot 'storage\framework\tmp'
if (-not (Test-Path $tmpPath)) {
    New-Item -ItemType Directory -Force -Path $tmpPath | Out-Null
}
$env:TEMP = $tmpPath
$env:TMP = $tmpPath

& $phpExecutable -c $phpIni 'artisan' 'migrate' '--force'
if ($LASTEXITCODE -ne 0) {
    throw 'No se pudieron aplicar las migraciones en MySQL. Verifica que Laragon o XAMPP (MySQL) esté iniciado y la base bodega_los_olivos exista.'
}

& $phpExecutable -c $phpIni 'artisan' 'route:cache'
& $phpExecutable -c $phpIni 'artisan' 'event:cache'
& $phpExecutable -c $phpIni 'artisan' 'view:cache'

Write-Host 'Laravel (MySQL) disponible en http://127.0.0.1:8000. Presiona Ctrl+C para detenerlo.'
& $phpExecutable -c $phpIni 'artisan' 'serve' '--host=127.0.0.1' '--port=8000'
if ($LASTEXITCODE -ne 0) {
    throw 'El servidor Laravel se cerró con un error.'
}
