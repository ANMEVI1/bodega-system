param(
    [switch]$ResetFromSql
)

$ErrorActionPreference = 'Stop'

$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$toolsPath = Join-Path $projectRoot '.tools'
$phpIni = $null
$phpExecutable = $null
$composerPath = Join-Path $toolsPath 'composer.phar'

New-Item -ItemType Directory -Path $toolsPath -Force | Out-Null

$existingPhpDir = Get-ChildItem -Path $toolsPath -Directory -Filter 'php-8.3.*-nts-Win32-vs16-x64' -ErrorAction SilentlyContinue |
    Sort-Object Name -Descending |
    Select-Object -First 1

if ($existingPhpDir -and (Test-Path (Join-Path $existingPhpDir.FullName 'php.exe'))) {
    $phpPath = $existingPhpDir.FullName
} else {
    $archiveName = $null
    try {
        $releasesHtml = (Invoke-WebRequest -Uri 'https://downloads.php.net/~windows/releases/' -UseBasicParsing -TimeoutSec 15).Content
        $archiveMatch = [regex]::Matches($releasesHtml, 'php-8\.3\.[0-9\-]+-nts-Win32-vs16-x64\.zip') |
            ForEach-Object { $_.Value } |
            Select-Object -Unique |
            Sort-Object -Descending |
            Select-Object -First 1
        if ($archiveMatch) {
            $archiveName = $archiveMatch
        }
    } catch {
        # Fallback below if directory listing is unreachable
    }

    if (-not $archiveName) {
        $archiveName = 'php-8.3.37-nts-Win32-vs16-x64.zip'
    }

    $phpFolderName = $archiveName -replace '\.zip$', ''
    $phpPath = Join-Path $toolsPath $phpFolderName
    $phpExecutable = Join-Path $phpPath 'php.exe'

    if (-not (Test-Path $phpExecutable)) {
        if (Test-Path $phpPath) {
            throw "La carpeta de PHP existe pero no contiene php.exe: $phpPath. Revisa esa carpeta antes de continuar."
        }

        $archive = Join-Path $toolsPath $archiveName
        try {
            Invoke-WebRequest `
                -Uri "https://downloads.php.net/~windows/releases/$archiveName" `
                -OutFile $archive `
                -UseBasicParsing
            Expand-Archive -LiteralPath $archive -DestinationPath $phpPath
        }
        finally {
            if (Test-Path $archive) {
                Remove-Item -LiteralPath $archive
            }
        }
    }
}

$phpExecutable = Join-Path $phpPath 'php.exe'
$phpIni = Join-Path $phpPath 'php.ini'

if (-not (Test-Path $phpIni)) {
    $tmpDir = Join-Path $projectRoot 'storage\framework\tmp'
    New-Item -ItemType Directory -Path $tmpDir -Force | Out-Null
    @"
extension_dir="$phpPath\ext"
extension=curl
extension=fileinfo
extension=mbstring
extension=mysqli
extension=openssl
extension=pdo_mysql
extension=pdo_sqlite
extension=sqlite3
extension=zip
zend_extension=opcache
opcache.enable=1
opcache.enable_cli=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=16229
opcache.validate_timestamps=1
opcache.revalidate_freq=2
realpath_cache_size=4096K
realpath_cache_ttl=600
date.timezone=America/Lima
memory_limit=512M
sys_temp_dir="$tmpDir"
upload_tmp_dir="$tmpDir"
upload_max_filesize=20M
post_max_size=24M
"@ | Set-Content -LiteralPath $phpIni -Encoding ASCII
}

$phpModules = & $phpExecutable -c $phpIni -m
if ($LASTEXITCODE -ne 0) {
    throw 'No se pudo iniciar el PHP portátil. Revisa los requisitos del runtime de Visual C++.'
}
foreach ($extension in @('curl', 'fileinfo', 'mbstring', 'mysqli', 'openssl', 'PDO', 'pdo_mysql', 'pdo_sqlite', 'zip')) {
    if ($phpModules -notcontains $extension) {
        throw "Falta la extensión PHP requerida: $extension"
    }
}
& $phpExecutable -c $phpIni -v

if (-not (Test-Path $composerPath)) {
    Invoke-WebRequest `
        -Uri 'https://getcomposer.org/download/latest-stable/composer.phar' `
        -OutFile $composerPath `
        -UseBasicParsing
}

$envPath = Join-Path $projectRoot '.env'
if (-not (Test-Path $envPath)) {
    Copy-Item (Join-Path $projectRoot '.env.example') $envPath
}

Set-Location $projectRoot

if (-not (Test-Path (Join-Path $projectRoot 'vendor\autoload.php'))) {
    & $phpExecutable -c $phpIni $composerPath install --no-interaction --prefer-dist
    if ($LASTEXITCODE -ne 0) {
        throw 'Composer no pudo instalar las dependencias con PHP portátil.'
    }
}

$envContent = Get-Content -LiteralPath $envPath -Raw
if ($envContent -notmatch '(?m)^APP_KEY=base64:\S+') {
    & $phpExecutable -c $phpIni 'artisan' 'key:generate' '--force'
    if ($LASTEXITCODE -ne 0) {
        throw 'No se pudo generar APP_KEY en .env.'
    }
    $envContent = Get-Content -LiteralPath $envPath -Raw
}

$testEnvPath = Join-Path $projectRoot '.env.testing'
if (-not (Test-Path $testEnvPath)) {
    $keyMatch = [regex]::Match($envContent, '(?m)^APP_KEY=(\S+)')
    if (-not $keyMatch.Success) {
        throw 'No se encontró APP_KEY en .env para configurar las pruebas.'
    }

    @"
APP_ENV=testing
APP_KEY=$($keyMatch.Groups[1].Value.Trim())
APP_DEBUG=true
DB_CONNECTION=sqlite
DB_DATABASE=:memory:
CACHE_STORE=array
SESSION_DRIVER=array
QUEUE_CONNECTION=sync
MAIL_MAILER=array
OLLAMA_FALLBACK_LOCAL=false
"@ | Set-Content -LiteralPath $testEnvPath -Encoding ASCII
}

# Verificar/crear base de datos MySQL e importar datos reales si está vacía o se pasó -ResetFromSql
$bootstrapArgs = @('scripts\bootstrap-db.php')
if ($ResetFromSql) {
    $bootstrapArgs += '--reset'
}
$dbInitOut = & $phpExecutable -c $phpIni @bootstrapArgs
if ($LASTEXITCODE -ne 0) {
    throw 'Error preparando la base de datos MySQL.'
}
Write-Host "Estado DB: $dbInitOut"

& $phpExecutable -c $phpIni 'artisan' 'migrate' '--force'
if ($LASTEXITCODE -ne 0) {
    throw 'No se pudieron aplicar las migraciones pendientes en MySQL.'
}

if ($dbInitOut -match 'DB_ALREADY_INITIALIZED') {
    & $phpExecutable -c $phpIni 'artisan' 'db:seed' '--force'
    if ($LASTEXITCODE -ne 0) {
        throw 'No se pudieron verificar los seeders base.'
    }
}

if (-not (Get-Command npm -ErrorAction SilentlyContinue)) {
    throw 'Node.js y npm son necesarios para compilar los recursos de Vite.'
}
if (-not (Test-Path (Join-Path $projectRoot 'node_modules'))) {
    npm ci
    if ($LASTEXITCODE -ne 0) {
        throw 'npm ci no pudo instalar las dependencias del frontend.'
    }
}
npm run build
if ($LASTEXITCODE -ne 0) {
    throw 'No se pudieron compilar los recursos del frontend.'
}

& $phpExecutable -c $phpIni 'artisan' 'route:cache'
& $phpExecutable -c $phpIni 'artisan' 'event:cache'
& $phpExecutable -c $phpIni 'artisan' 'view:cache'

Write-Host 'Entorno local listo con datos reales. Inícialo con .\scripts\start-isolated.ps1'
