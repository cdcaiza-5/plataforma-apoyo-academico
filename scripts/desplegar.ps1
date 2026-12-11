$ErrorActionPreference = 'Stop'

function Invoke-Compose {
    & docker compose @args
    if ($LASTEXITCODE -ne 0) {
        throw "Docker Compose fallo al ejecutar: $($args -join ' ')"
    }
}

function New-Secret([int] $Length) {
    $bytes = New-Object byte[] $Length
    $generator = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try {
        $generator.GetBytes($bytes)
        return [Convert]::ToBase64String($bytes)
    } finally {
        $generator.Dispose()
    }
}

Push-Location (Split-Path -Parent $PSScriptRoot)
try {
    Invoke-Compose version
    $envPath = Join-Path (Get-Location).Path '.env'

    if (-not (Test-Path -LiteralPath $envPath)) {
        $config = [IO.File]::ReadAllText("$envPath.example")
        $config = $config -replace '(?m)^APP_KEY=[^\r\n]*', ('APP_KEY=base64:' + (New-Secret 32))
        $config = $config -replace '(?m)^JWT_SECRET=[^\r\n]*', ('JWT_SECRET=' + (New-Secret 48))
        $config = $config -replace '(?m)^REVERB_APP_SECRET=[^\r\n]*', ('REVERB_APP_SECRET=' + (New-Secret 32))
        [IO.File]::WriteAllText($envPath, $config)
    }

    Invoke-Compose build app reverb scheduler
    $dependencyStamp = (Get-FileHash -LiteralPath 'composer.json', 'composer.lock').Hash -join ':'
    $stampPath = Join-Path (Get-Location).Path 'vendor/.despliegue-composer'
    if (-not (Test-Path -LiteralPath 'vendor/autoload.php') -or
        -not (Test-Path -LiteralPath $stampPath) -or
        [IO.File]::ReadAllText($stampPath) -ne $dependencyStamp) {
        Invoke-Compose run --rm --no-deps app composer install --no-interaction --prefer-dist
        [IO.File]::WriteAllText($stampPath, $dependencyStamp)
    }

    $config = [IO.File]::ReadAllText($envPath)
    if ($config -notmatch '(?m)^APP_KEY=\S+') {
        Invoke-Compose run --rm --no-deps app php artisan key:generate --force
    }
    if ($config -notmatch '(?m)^JWT_SECRET=\S+') {
        Invoke-Compose run --rm --no-deps app php artisan jwt:secreto
    }

    $nodeVersion = $null
    if ((Get-Command node -ErrorAction SilentlyContinue) -and
        (Get-Command npm.cmd -ErrorAction SilentlyContinue)) {
        [void][version]::TryParse((& node --version).TrimStart('v'), [ref]$nodeVersion)
    }
    if ($nodeVersion -ge [version]'22.12') {
        & npm.cmd ci --no-audit --no-fund
        if ($LASTEXITCODE -ne 0) { throw 'No se pudieron instalar las dependencias de Vite.' }
        & npm.cmd run build
        if ($LASTEXITCODE -ne 0) { throw 'No se pudo compilar la interfaz.' }
    } else {
        Invoke-Compose run --rm --no-deps assets
    }
    Invoke-Compose up -d --wait --wait-timeout 90 db mailpit
    Invoke-Compose run --rm --no-deps app php artisan migrate --force

    $demo = @'
if (app()->environment('local')) {
    DB::transaction(function () {
        if (DB::table('users')->doesntExist() && DB::table('profesores')->doesntExist() && DB::table('materias')->doesntExist()) {
            if (Artisan::call('db:seed', ['--force' => true]) !== 0) {
                throw new RuntimeException('No se pudieron cargar los datos de demostracion.');
            }
            echo Artisan::output();
        }
    });
}
'@
    Invoke-Compose run --rm --no-deps app php artisan tinker "--execute=$demo"
    Invoke-Compose up -d --force-recreate app reverb scheduler

    $appUrl = [regex]::Match($config, '(?m)^APP_URL=([^\r\n]+)').Groups[1].Value.Trim().Trim('"').Trim("'")
    if (-not $appUrl) { $appUrl = 'http://localhost:8000' }
    $deadline = (Get-Date).AddSeconds(90)
    $ready = $false
    do {
        try {
            $health = Invoke-WebRequest -Uri ($appUrl.TrimEnd('/') + '/estado') -UseBasicParsing -TimeoutSec 12
            $ready = $health.StatusCode -eq 200 -and $health.Content -match 'Funcionando: PostgreSQL'
        } catch {
            # El servidor PHP puede seguir arrancando.
        }
        if (-not $ready) { Start-Sleep -Seconds 2 }
    } while (-not $ready -and (Get-Date) -lt $deadline)

    Invoke-Compose ps
    if (-not $ready) { throw "La aplicacion no confirmo su conexion a PostgreSQL en $appUrl/estado" }
    Write-Host "Aplicacion: $appUrl"
    Write-Host 'Bandeja de correo local: http://localhost:8025'
} finally {
    Pop-Location
}
