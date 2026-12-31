$ErrorActionPreference = 'Stop'

$repoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$stageDir = Join-Path $repoRoot '.wasmer-build'

Write-Host "Staging Wasmer build at $stageDir ..."

if (Test-Path $stageDir) {
    Remove-Item -Recurse -Force $stageDir
}
New-Item -ItemType Directory -Path $stageDir | Out-Null

$copyDirs = @('app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes')
foreach ($dir in $copyDirs) {
    $src = Join-Path $repoRoot $dir
    $dst = Join-Path $stageDir $dir
    Copy-Item -Recurse -Force -Path $src -Destination $dst
}

Copy-Item -Force -Path (Join-Path $repoRoot 'artisan') -Destination (Join-Path $stageDir 'artisan')
Copy-Item -Force -Path (Join-Path $repoRoot 'composer.json') -Destination (Join-Path $stageDir 'composer.json')

# Remove dev/local-only artifacts from staged public and bootstrap/cache
$removeFiles = @(
    (Join-Path $stageDir 'public\hot'),
    (Join-Path $stageDir 'public\fonts-manifest.dev.json'),
    (Join-Path $stageDir 'public\storage'),
    (Join-Path $stageDir '.env')
)
foreach ($f in $removeFiles) {
    if (Test-Path $f) {
        Remove-Item -Recurse -Force $f
    }
}

$cacheDir = Join-Path $stageDir 'bootstrap\cache'
if (Test-Path $cacheDir) {
    Get-ChildItem -Path $cacheDir -Filter '*.php' -File | Remove-Item -Force
}

# Create clean Laravel storage structure
$storageDirs = @(
    'storage\app\private\tmp',
    'storage\app\public',
    'storage\framework\cache\data',
    'storage\framework\sessions',
    'storage\framework\testing',
    'storage\framework\views',
    'storage\logs'
)
foreach ($sdir in $storageDirs) {
    New-Item -ItemType Directory -Force -Path (Join-Path $stageDir $sdir) | Out-Null
}

# Copy Wasmer runtime files
New-Item -ItemType Directory -Force -Path (Join-Path $stageDir 'wasmer-config') | Out-Null
Copy-Item -Force -Path (Join-Path $PSScriptRoot 'router.php') -Destination (Join-Path $stageDir 'public\router.php')
Copy-Item -Force -Path (Join-Path $PSScriptRoot 'php.ini') -Destination (Join-Path $stageDir 'wasmer-config\php.ini')
Copy-Item -Force -Path (Join-Path $PSScriptRoot 'wasmer.toml') -Destination (Join-Path $stageDir 'wasmer.toml')

# Pin composer platform PHP to 8.3.4 in staged copy only
$composerPath = Join-Path $stageDir 'composer.json'
$patchPhp = @'
<?php
$path = $argv[1];
$data = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
$data['config']['platform'] = ['php' => '8.3.4'];
unset($data['require-dev']);
file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
'@
$patchPhp | php -- $composerPath
if ($LASTEXITCODE -ne 0) {
    throw "Failed to patch staged composer.json platform PHP version."
}

# Install PHP 8.3 compatible production dependencies in staging dir
Push-Location $stageDir
$prevAppEnv = $env:APP_ENV
try {
    composer update --no-dev --optimize-autoloader --no-interaction --no-scripts
    if ($LASTEXITCODE -ne 0) {
        throw "composer update --no-dev failed inside .wasmer-build."
    }

    $env:APP_ENV = 'production'
    php artisan package:discover --ansi
    if ($LASTEXITCODE -ne 0) {
        throw "php artisan package:discover failed inside .wasmer-build."
    }
} finally {
    $env:APP_ENV = $prevAppEnv
    Pop-Location
}

# Safety assertions
if (Test-Path (Join-Path $stageDir '.env')) {
    throw "ERROR: .env must NOT exist in .wasmer-build!"
}
if (Test-Path (Join-Path $stageDir 'public\hot')) {
    throw "ERROR: public/hot must NOT exist in .wasmer-build!"
}
if (-not (Test-Path (Join-Path $stageDir 'public\build\manifest.json'))) {
    throw "ERROR: public/build/manifest.json is missing! Run 'npm run build' first."
}

$totalMB = [math]::Round(((Get-ChildItem -Path $stageDir -Recurse -File | Measure-Object -Property Length -Sum).Sum / 1MB), 2)
Write-Host "Staged build ready at .wasmer-build ($totalMB MB)."
