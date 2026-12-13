# Uso: desplegar.ps1 [-Modo demo|produccion]
#   demo (por defecto): datos de demostracion, cuentas con contrasena "password" y Mailpit.
#   produccion: APP_ENV=production, solo datos reales (malla y docentes del directorio)
#               y una cuenta de administracion propia, creada con php artisan admin:crear.
param(
    [ValidateSet('demo', 'produccion')]
    [string] $Modo = 'demo'
)

$ErrorActionPreference = 'Stop'

function Invoke-Compose {
    & docker compose @args
    if ($LASTEXITCODE -ne 0) {
        $mensaje = "Docker Compose fallo al ejecutar: $($args -join ' ')"
        if ($args[0] -eq 'up') {
            $mensaje += '. Si el error de arriba dice que un puerto ya esta en uso (port is already allocated), cambia APP_PORT (y APP_URL), REVERB_PUBLIC_PORT o MAILPIT_PORT en .env y vuelve a ejecutar.'
        }
        throw $mensaje
    }
}

function Test-PuertoLibre([int] $Puerto) {
    $escucha = New-Object System.Net.Sockets.TcpListener([System.Net.IPAddress]::Loopback, $Puerto)
    try {
        $escucha.Start()
        return $true
    } catch {
        return $false
    } finally {
        $escucha.Stop()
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
        if ($Modo -eq 'produccion') {
            $config = $config -replace '(?m)^APP_ENV=[^\r\n]*', 'APP_ENV=production'
            $config = $config -replace '(?m)^APP_DEBUG=[^\r\n]*', 'APP_DEBUG=false'
        }
        [IO.File]::WriteAllText($envPath, $config)
    }

    # El modo y el .env deben coincidir: APP_ENV decide si se cargan datos de demostracion.
    $config = [IO.File]::ReadAllText($envPath)
    $entorno = [regex]::Match($config, '(?m)^APP_ENV=([^\r\n]*)').Groups[1].Value.Trim().Trim('"').Trim("'")
    if ($Modo -eq 'produccion' -and $entorno -ne 'production') {
        throw "Modo produccion con un .env de APP_ENV=$entorno. Pon APP_ENV=production y APP_DEBUG=false en .env, o borra .env para que el script lo cree."
    }
    if ($Modo -eq 'demo' -and $entorno -eq 'production') {
        throw 'El .env es de produccion (APP_ENV=production). Usa -Modo produccion, o un .env local para la demo.'
    }
    if ($Modo -eq 'produccion') {
        if ($config -match '(?m)^APP_URL=\S*localhost') {
            Write-Warning 'APP_URL apunta a localhost: cambialo por el dominio publico en .env.'
        }
        if ($config -match '(?m)^MAIL_HOST=mailpit') {
            Write-Warning 'MAIL_HOST=mailpit no entrega correos reales: configura un SMTP en .env o nadie podra registrarse.'
        }
    }

    # Antes de construir: los puertos del host que publica docker-compose deben estar libres.
    # Los que ya ocupa este mismo proyecto en marcha no cuentan (el script se puede repetir).
    $propios = (@(& docker compose ps --format '{{range .Publishers}}{{.PublishedPort}} {{end}}') -join ' ') -split '\s+'
    $puertos = [ordered]@{ APP_PORT = 8000; REVERB_PUBLIC_PORT = 8080 }
    if ($Modo -eq 'demo') { $puertos.MAILPIT_PORT = 8025 }
    foreach ($variable in @($puertos.Keys)) {
        $valor = [regex]::Match($config, "(?m)^$variable=\s*(\d+)").Groups[1].Value
        if ($valor) { $puertos[$variable] = [int] $valor }
        $puerto = $puertos[$variable]
        if ($propios -contains "$puerto" -or (Test-PuertoLibre $puerto)) { continue }
        $libre = $puerto + 1
        while ($libre -lt 65535 -and (($puertos.Values -contains $libre) -or -not (Test-PuertoLibre $libre))) { $libre++ }
        $ejemplo = "$variable=$libre"
        if ($variable -eq 'APP_PORT') { $ejemplo += " (y APP_URL=http://localhost:$libre si apunta a localhost)" }
        throw "El puerto $puerto ya esta en uso en este equipo. Usa otro libre en .env, por ejemplo $ejemplo, y vuelve a ejecutar."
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
    if ($Modo -eq 'produccion') {
        Invoke-Compose up -d --wait --wait-timeout 90 db
    } else {
        Invoke-Compose up -d --wait --wait-timeout 90 db mailpit
    }
    Invoke-Compose run --rm --no-deps app php artisan migrate --force

    # Solo en una base sin catalogo. DatabaseSeeder carga los datos base siempre y
    # los de demostracion solo si APP_ENV no es production.
    $semilla = @'
DB::transaction(function () {
    $vacia = DB::table('materias')->doesntExist() && DB::table('profesores')->doesntExist()
        && (app()->isProduction() || DB::table('users')->doesntExist());
    if ($vacia) {
        if (Artisan::call('db:seed', ['--force' => true]) !== 0) {
            throw new RuntimeException('No se pudieron cargar los datos.');
        }
        echo Artisan::output();
    }
});
'@
    Invoke-Compose run --rm --no-deps app php artisan tinker "--execute=$semilla"
    if ($Modo -eq 'produccion') {
        # Pide nombre, correo y contrasena; no hace nada si ya hay un administrador.
        Invoke-Compose run --rm --no-deps app php artisan admin:crear --si-falta
    }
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
    Write-Host "Aplicacion: $appUrl (modo $Modo)"
    if ($Modo -eq 'produccion') {
        Write-Host 'Para un dominio publico sirve public/ con un servidor web de produccion y HTTPS (ver README).'
    } else {
        Write-Host "Bandeja de correo local: http://localhost:$($puertos.MAILPIT_PORT)"
    }
} finally {
    Pop-Location
}
