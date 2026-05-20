[CmdletBinding()]
param()

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$ProjectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$ToolsDir = Join-Path $ProjectRoot 'tools'
$PhpDir = Join-Path $ToolsDir 'php'
$PhpExe = Join-Path $PhpDir 'php.exe'
$ComposerPhar = Join-Path $ToolsDir 'composer.phar'
$BackendDir = Join-Path $ProjectRoot 'backend'
$AiServiceDir = Join-Path $ProjectRoot 'ai-service'
$InfraDir = Join-Path $ProjectRoot 'infra'
$NginxDir = Join-Path $InfraDir 'nginx'
$RuntimeDir = Join-Path $ProjectRoot '.runtime'

function Write-PlainText {
    param(
        [string]$Path,
        [string]$Content
    )

    $encoding = New-Object System.Text.UTF8Encoding($false)
    [System.IO.File]::WriteAllText($Path, $Content, $encoding)
}

function Write-Step {
    param([string]$Message)

    Write-Host ''
    Write-Host "==> $Message" -ForegroundColor Cyan
}

function Ensure-Directory {
    param([string]$Path)

    if (-not (Test-Path -LiteralPath $Path)) {
        New-Item -ItemType Directory -Path $Path | Out-Null
    }
}

function Write-TextFile {
    param(
        [string]$Path,
        [string]$Content
    )

    $parent = Split-Path -Parent $Path
    if ($parent) {
        Ensure-Directory -Path $parent
    }

    Write-PlainText -Path $Path -Content $Content
}

function Set-EnvValue {
    param(
        [string]$Path,
        [string]$Key,
        [string]$Value
    )

    $content = ''
    if (Test-Path -LiteralPath $Path) {
        $content = Get-Content -LiteralPath $Path -Raw
    }

    $pattern = '(?m)^' + [regex]::Escape($Key) + '=.*$'
    $replacement = "$Key=$Value"

    if ($content -match $pattern) {
        $content = $content -replace $pattern, $replacement
    }
    else {
        if ($content -and -not $content.EndsWith("`r`n")) {
            $content += "`r`n"
        }

        $content += "$replacement`r`n"
    }

    Write-PlainText -Path $Path -Content $content
}

function Normalize-TextFile {
    param([string]$Path)

    $content = Get-Content -LiteralPath $Path -Raw
    Write-PlainText -Path $Path -Content $content
}

function Replace-Required {
    param(
        [string]$Path,
        [string]$OldValue,
        [string]$NewValue
    )

    $content = Get-Content -LiteralPath $Path -Raw

    if ($content.Contains($NewValue)) {
        return
    }

    if (-not $content.Contains($OldValue)) {
        throw "Khong tim thay doan can thay the trong file: $Path"
    }

    $content = $content.Replace($OldValue, $NewValue)
    Write-PlainText -Path $Path -Content $content
}

function Invoke-External {
    param(
        [string]$FilePath,
        [string[]]$Arguments,
        [string]$WorkingDirectory = $ProjectRoot
    )

    Push-Location $WorkingDirectory
    try {
        & $FilePath @Arguments
        if ($LASTEXITCODE -ne 0) {
            throw "Lenh that bai: $FilePath $($Arguments -join ' ')"
        }
    }
    finally {
        Pop-Location
    }
}

function Invoke-Php {
    param(
        [string[]]$Arguments,
        [string]$WorkingDirectory = $ProjectRoot
    )

    Invoke-External -FilePath $PhpExe -Arguments $Arguments -WorkingDirectory $WorkingDirectory
}

function Invoke-Composer {
    param(
        [string[]]$Arguments,
        [string]$WorkingDirectory = $ProjectRoot
    )

    Invoke-External -FilePath $PhpExe -Arguments (@($ComposerPhar) + $Arguments) -WorkingDirectory $WorkingDirectory
}

function Get-PortablePhpPackage {
    $releases = Invoke-RestMethod 'https://windows.php.net/downloads/releases/releases.json'

    foreach ($majorVersion in @('8.3', '8.2')) {
        if ($releases.PSObject.Properties.Name -contains $majorVersion) {
            $release = $releases.$majorVersion
            $packageKey = $release.PSObject.Properties.Name |
                Where-Object { $_ -match 'nts-.*x64' } |
                Select-Object -First 1

            if (-not $packageKey) {
                $packageKey = $release.PSObject.Properties.Name |
                    Where-Object { $_ -match 'x64' } |
                    Select-Object -First 1
            }

            if ($packageKey) {
                return [pscustomobject]@{
                    Version = $release.version
                    ZipPath = $release.$packageKey.zip.path
                    Url     = "https://windows.php.net/downloads/releases/$($release.$packageKey.zip.path)"
                }
            }
        }
    }

    throw 'Khong tim thay goi PHP portable phu hop tu windows.php.net'
}

function Ensure-PortablePhp {
    if (Test-Path -LiteralPath $PhpExe) {
        Write-Step 'Su dung PHP portable da ton tai.'
        return
    }

    Write-Step 'Tai va giai nen PHP portable.'

    Ensure-Directory -Path $ToolsDir
    $package = Get-PortablePhpPackage
    $zipPath = Join-Path $ToolsDir $package.ZipPath

    if (-not (Test-Path -LiteralPath $zipPath)) {
        Invoke-WebRequest -UseBasicParsing $package.Url -OutFile $zipPath
    }

    Ensure-Directory -Path $PhpDir
    Expand-Archive -LiteralPath $zipPath -DestinationPath $PhpDir -Force
}

function Configure-PortablePhp {
    Write-Step 'Cau hinh PHP portable cho Composer va Laravel.'

    $iniPath = Join-Path $PhpDir 'php.ini'
    if (-not (Test-Path -LiteralPath $iniPath)) {
        Copy-Item -LiteralPath (Join-Path $PhpDir 'php.ini-development') -Destination $iniPath -Force
    }

    $content = Get-Content -LiteralPath $iniPath -Raw
    $extensionDir = ($PhpDir -replace '\\', '/') + '/ext'

    $content = [regex]::Replace(
        $content,
        ';\s*extension_dir\s*=\s*"ext"',
        "extension_dir = `"$extensionDir`"",
        1
    )

    foreach ($extension in @('curl', 'fileinfo', 'intl', 'mbstring', 'openssl', 'pdo_pgsql', 'pgsql', 'zip')) {
        $content = $content -replace ";extension=$extension", "extension=$extension"
        $content = $content -replace ";extension=php_$extension\.dll", "extension=php_$extension.dll"
    }

    $content = [regex]::Replace($content, ';date\.timezone\s*=.*', 'date.timezone = Asia/Ho_Chi_Minh', 1)
    $content = [regex]::Replace($content, ';cgi\.fix_pathinfo=1', 'cgi.fix_pathinfo=0', 1)

    Write-PlainText -Path $iniPath -Content $content
    Invoke-Php -Arguments @('--version')
}

function Ensure-Composer {
    if (Test-Path -LiteralPath $ComposerPhar) {
        Write-Step 'Su dung Composer local da ton tai.'
        return
    }

    Write-Step 'Tai Composer local.'

    Ensure-Directory -Path $ToolsDir
    Invoke-WebRequest -UseBasicParsing 'https://getcomposer.org/composer-stable.phar' -OutFile $ComposerPhar
}

function Ensure-LaravelProject {
    Write-Step 'Khoi tao backend Laravel.'

    if (-not (Test-Path -LiteralPath (Join-Path $BackendDir 'artisan'))) {
        Invoke-Composer -Arguments @(
            'create-project',
            'laravel/laravel',
            'backend',
            '--prefer-dist',
            '--no-interaction'
        )
    }

    Invoke-Composer -WorkingDirectory $BackendDir -Arguments @(
        'require',
        'laravel/sanctum',
        'spatie/laravel-permission',
        'predis/predis',
        '--with-all-dependencies',
        '--no-interaction'
    )

    Invoke-Php -WorkingDirectory $BackendDir -Arguments @(
        'artisan',
        'vendor:publish',
        '--provider=Laravel\Sanctum\SanctumServiceProvider',
        '--force'
    )

    Invoke-Php -WorkingDirectory $BackendDir -Arguments @(
        'artisan',
        'vendor:publish',
        '--provider=Spatie\Permission\PermissionServiceProvider',
        '--force'
    )
}

function Configure-LaravelProject {
    Write-Step 'Cau hinh Laravel cho PostgreSQL, Redis, Sanctum va permission.'

    foreach ($dirName in @('Services', 'Repositories', 'Actions', 'Jobs')) {
        Ensure-Directory -Path (Join-Path $BackendDir "app\$dirName")
    }

    $backendEnvExample = @'
APP_NAME=WorkforceAI
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Ho_Chi_Minh
FRONTEND_URL=http://localhost:3000
CORS_ALLOWED_ORIGINS=http://localhost:3000

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=debug

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=workforce_ai
DB_USERNAME=postgres
DB_PASSWORD=postgres

SESSION_DRIVER=file
SESSION_LIFETIME=120
CACHE_STORE=redis
QUEUE_CONNECTION=redis

REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=log
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="noreply@example.com"
MAIL_FROM_NAME="${APP_NAME}"

AI_SERVICE_URL=http://127.0.0.1:8001
AI_SERVICE_TIMEOUT=30
'@
    Write-TextFile -Path (Join-Path $BackendDir '.env.example') -Content $backendEnvExample

    $backendEnvPath = Join-Path $BackendDir '.env'
    if (-not (Test-Path -LiteralPath $backendEnvPath)) {
        Copy-Item -LiteralPath (Join-Path $BackendDir '.env.example') -Destination $backendEnvPath
    }

    foreach ($item in @(
        @{ Key = 'APP_NAME'; Value = 'WorkforceAI' },
        @{ Key = 'APP_URL'; Value = 'http://127.0.0.1:8000' },
        @{ Key = 'APP_TIMEZONE'; Value = 'Asia/Ho_Chi_Minh' },
        @{ Key = 'DB_CONNECTION'; Value = 'pgsql' },
        @{ Key = 'DB_HOST'; Value = '127.0.0.1' },
        @{ Key = 'DB_PORT'; Value = '5432' },
        @{ Key = 'DB_DATABASE'; Value = 'workforce_ai' },
        @{ Key = 'DB_USERNAME'; Value = 'postgres' },
        @{ Key = 'DB_PASSWORD'; Value = 'postgres' },
        @{ Key = 'SESSION_DRIVER'; Value = 'file' },
        @{ Key = 'CACHE_STORE'; Value = 'redis' },
        @{ Key = 'QUEUE_CONNECTION'; Value = 'redis' },
        @{ Key = 'REDIS_CLIENT'; Value = 'predis' },
        @{ Key = 'REDIS_HOST'; Value = '127.0.0.1' },
        @{ Key = 'REDIS_PASSWORD'; Value = 'null' },
        @{ Key = 'REDIS_PORT'; Value = '6379' },
        @{ Key = 'MAIL_MAILER'; Value = 'log' },
        @{ Key = 'MAIL_HOST'; Value = '127.0.0.1' },
        @{ Key = 'MAIL_PORT'; Value = '2525' },
        @{ Key = 'MAIL_USERNAME'; Value = 'null' },
        @{ Key = 'MAIL_PASSWORD'; Value = 'null' },
        @{ Key = 'MAIL_FROM_ADDRESS'; Value = '"noreply@example.com"' },
        @{ Key = 'MAIL_FROM_NAME'; Value = '"${APP_NAME}"' },
        @{ Key = 'FRONTEND_URL'; Value = 'http://localhost:3000' },
        @{ Key = 'CORS_ALLOWED_ORIGINS'; Value = 'http://localhost:3000' },
        @{ Key = 'AI_SERVICE_URL'; Value = 'http://127.0.0.1:8001' },
        @{ Key = 'AI_SERVICE_TIMEOUT'; Value = '30' }
    )) {
        Set-EnvValue -Path $backendEnvPath -Key $item.Key -Value $item.Value
    }

    $bootstrapPath = Join-Path $BackendDir 'bootstrap\app.php'
    $routingOld = @"
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
"@
    $routingNew = @"
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
    )
"@
    Replace-Required -Path $bootstrapPath -OldValue $routingOld -NewValue $routingNew

    $middlewareOld = @"
    ->withMiddleware(function (Middleware `$middleware): void {
        //
    })
"@
    $middlewareNew = @"
    ->withMiddleware(function (Middleware `$middleware): void {
        `$middleware->statefulApi();
        `$middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);
    })
"@
    Replace-Required -Path $bootstrapPath -OldValue $middlewareOld -NewValue $middlewareNew

    $userModelPath = Join-Path $BackendDir 'app\Models\User.php'
    Replace-Required -Path $userModelPath `
        -OldValue "use Illuminate\Notifications\Notifiable;" `
        -NewValue "use Illuminate\Notifications\Notifiable;`r`nuse Laravel\Sanctum\HasApiTokens;"
    Replace-Required -Path $userModelPath `
        -OldValue '    use HasFactory, Notifiable;' `
        -NewValue '    use HasApiTokens, HasFactory, Notifiable;'

    Replace-Required -Path (Join-Path $BackendDir 'config\app.php') `
        -OldValue "    'timezone' => 'UTC'," `
        -NewValue "    'timezone' => env('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'),"

    Replace-Required -Path (Join-Path $BackendDir 'config\database.php') `
        -OldValue "    'default' => env('DB_CONNECTION', 'sqlite')," `
        -NewValue "    'default' => env('DB_CONNECTION', 'pgsql'),"
    Replace-Required -Path (Join-Path $BackendDir 'config\database.php') `
        -OldValue "        'client' => env('REDIS_CLIENT', 'phpredis')," `
        -NewValue "        'client' => env('REDIS_CLIENT', 'predis'),"

    Replace-Required -Path (Join-Path $BackendDir 'config\queue.php') `
        -OldValue "    'default' => env('QUEUE_CONNECTION', 'database')," `
        -NewValue "    'default' => env('QUEUE_CONNECTION', 'redis'),"

    $corsConfig = @'
<?php

$allowedOrigins = array_values(array_filter(array_map(
    'trim',
    explode(',', env('CORS_ALLOWED_ORIGINS', env('FRONTEND_URL', 'http://localhost:3000')))
)));

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => $allowedOrigins ?: ['http://localhost:3000'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
'@
    Write-TextFile -Path (Join-Path $BackendDir 'config\cors.php') -Content $corsConfig

    $apiRoutes = @'
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'backend',
        'timestamp' => now()->toIso8601String(),
    ]);
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
'@
    Write-TextFile -Path (Join-Path $BackendDir 'routes\api.php') -Content $apiRoutes

    $servicesPath = Join-Path $BackendDir 'config\services.php'
    $servicesContent = Get-Content -LiteralPath $servicesPath -Raw
    if ($servicesContent -notmatch "'ai_service'\s*=>\s*\[") {
        $trimmed = $servicesContent.TrimEnd()
        if (-not $trimmed.EndsWith('];')) {
            throw 'Khong the chen cau hinh ai_service vao config/services.php'
        }

        $servicesContent = $trimmed.Substring(0, $trimmed.LastIndexOf('];')) + @"

    'ai_service' => [
        'base_url' => env('AI_SERVICE_URL', 'http://127.0.0.1:8001'),
        'timeout' => (int) env('AI_SERVICE_TIMEOUT', 30),
    ],

];
"@
        Write-PlainText -Path $servicesPath -Content $servicesContent
    }

    $currentEnv = Get-Content -LiteralPath $backendEnvPath -Raw
    if ($currentEnv -match '(?m)^APP_KEY=$') {
        Invoke-Php -WorkingDirectory $BackendDir -Arguments @('artisan', 'key:generate', '--force', '--no-interaction')
    }

    foreach ($path in @(
        (Join-Path $BackendDir 'bootstrap\app.php'),
        (Join-Path $BackendDir 'app\Models\User.php'),
        (Join-Path $BackendDir 'config\app.php'),
        (Join-Path $BackendDir 'config\database.php'),
        (Join-Path $BackendDir 'config\queue.php'),
        (Join-Path $BackendDir 'config\cors.php'),
        (Join-Path $BackendDir 'config\services.php'),
        (Join-Path $BackendDir 'routes\api.php'),
        (Join-Path $BackendDir '.env'),
        (Join-Path $BackendDir '.env.example')
    )) {
        Normalize-TextFile -Path $path
    }
}

function Ensure-AiService {
    Write-Step 'Khoi tao AI service FastAPI.'

    Ensure-Directory -Path (Join-Path $AiServiceDir 'app')

    $requirements = @'
fastapi>=0.115,<1.0
uvicorn>=0.34,<1.0
pydantic>=2.10,<3.0
httpx>=0.28,<1.0
openai>=1.0,<2.0
python-dotenv>=1.0,<2.0
'@
    Write-TextFile -Path (Join-Path $AiServiceDir 'requirements.txt') -Content $requirements

    $aiEnvExample = @'
APP_ENV=local
APP_NAME=Workforce AI Service
APP_PORT=8001
OPENAI_MODEL=gpt-4.1-mini
OPENAI_API_KEY=
'@
    Write-TextFile -Path (Join-Path $AiServiceDir '.env.example') -Content $aiEnvExample

    if (-not (Test-Path -LiteralPath (Join-Path $AiServiceDir '.env'))) {
        Copy-Item -LiteralPath (Join-Path $AiServiceDir '.env.example') -Destination (Join-Path $AiServiceDir '.env')
    }

    $aiInit = @'
"""AI service package."""
'@
    Write-TextFile -Path (Join-Path $AiServiceDir 'app\__init__.py') -Content $aiInit

    $aiMain = @'
from datetime import datetime, timezone
import os

from fastapi import FastAPI


app = FastAPI(title=os.getenv("APP_NAME", "Workforce AI Service"))


@app.get("/health")
async def health() -> dict[str, str]:
    return {
        "status": "ok",
        "service": "ai-service",
        "model": os.getenv("OPENAI_MODEL", "unset"),
        "timestamp": datetime.now(timezone.utc).isoformat(),
    }
'@
    Write-TextFile -Path (Join-Path $AiServiceDir 'app\main.py') -Content $aiMain

    $venvDir = Join-Path $AiServiceDir '.venv'
    if (-not (Test-Path -LiteralPath $venvDir)) {
        & python -m venv $venvDir
        if ($LASTEXITCODE -ne 0) {
            throw 'Khong tao duoc virtual environment cho AI service.'
        }
    }

    $venvPython = Join-Path $venvDir 'Scripts\python.exe'
    Invoke-External -FilePath $venvPython -Arguments @('-m', 'pip', 'install', '--upgrade', 'pip') -WorkingDirectory $AiServiceDir
    Invoke-External -FilePath $venvPython -Arguments @('-m', 'pip', 'install', '-r', 'requirements.txt') -WorkingDirectory $AiServiceDir

    $aiDockerfile = @'
FROM python:3.12-slim

ENV PYTHONDONTWRITEBYTECODE=1
ENV PYTHONUNBUFFERED=1

WORKDIR /app

COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

COPY app ./app
COPY .env.example ./.env

CMD ["uvicorn", "app.main:app", "--host", "0.0.0.0", "--port", "8000"]
'@
    Write-TextFile -Path (Join-Path $AiServiceDir 'Dockerfile') -Content $aiDockerfile

    $aiDockerIgnore = @'
__pycache__
.venv
.env
'@
    Write-TextFile -Path (Join-Path $AiServiceDir '.dockerignore') -Content $aiDockerIgnore
}

function Ensure-InfrastructureFiles {
    Write-Step 'Sinh file Docker Compose, Dockerfile backend va Nginx.'

    Ensure-Directory -Path $NginxDir

    $backendDockerfile = @'
FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    git \
    unzip \
    icu-dev \
    libzip-dev \
    postgresql-dev \
    oniguruma-dev \
    && docker-php-ext-install intl pdo_pgsql pgsql zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

CMD ["php-fpm"]
'@
    Write-TextFile -Path (Join-Path $BackendDir 'Dockerfile') -Content $backendDockerfile

    $backendDockerIgnore = @'
node_modules
.env
storage/logs
storage/framework/cache
storage/framework/sessions
storage/framework/views
'@
    Write-TextFile -Path (Join-Path $BackendDir '.dockerignore') -Content $backendDockerIgnore

    $nginxConfig = @'
server {
    listen 80;
    server_name localhost;

    root /var/www/public;
    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass backend:9000;
        fastcgi_index index.php;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
'@
    Write-TextFile -Path (Join-Path $NginxDir 'default.conf') -Content $nginxConfig

    $dockerCompose = @'
services:
  nginx:
    image: nginx:1.27-alpine
    depends_on:
      - backend
    ports:
      - "8080:80"
    volumes:
      - ./backend:/var/www
      - ./infra/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro

  backend:
    build:
      context: ./backend
      dockerfile: Dockerfile
    depends_on:
      - postgres
      - redis
    working_dir: /var/www
    command: php-fpm
    volumes:
      - ./backend:/var/www
    environment:
      APP_ENV: local
      APP_DEBUG: "true"
      APP_URL: http://localhost:8080
      APP_TIMEZONE: Asia/Ho_Chi_Minh
      DB_CONNECTION: pgsql
      DB_HOST: postgres
      DB_PORT: 5432
      DB_DATABASE: workforce_ai
      DB_USERNAME: postgres
      DB_PASSWORD: postgres
      CACHE_STORE: redis
      QUEUE_CONNECTION: redis
      REDIS_CLIENT: predis
      REDIS_HOST: redis
      REDIS_PORT: 6379
      AI_SERVICE_URL: http://ai-service:8000

  postgres:
    image: postgres:16-alpine
    restart: unless-stopped
    environment:
      POSTGRES_DB: workforce_ai
      POSTGRES_USER: postgres
      POSTGRES_PASSWORD: postgres
    ports:
      - "5432:5432"
    volumes:
      - postgres_data:/var/lib/postgresql/data

  redis:
    image: redis:7-alpine
    restart: unless-stopped
    ports:
      - "6379:6379"

  ai-service:
    build:
      context: ./ai-service
      dockerfile: Dockerfile
    restart: unless-stopped
    ports:
      - "8001:8000"
    volumes:
      - ./ai-service:/app
    environment:
      APP_ENV: local
      APP_NAME: Workforce AI Service
      OPENAI_MODEL: gpt-4.1-mini

volumes:
  postgres_data:
'@
    Write-TextFile -Path (Join-Path $ProjectRoot 'docker-compose.yml') -Content $dockerCompose
}

function Ensure-LocalScripts {
    Write-Step 'Tao script chay local va health check.'

    Ensure-Directory -Path $RuntimeDir

    $runLocal = @'
[CmdletBinding()]
param()

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$ProjectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$PhpExe = Join-Path $ProjectRoot 'tools\php\php.exe'
$BackendDir = Join-Path $ProjectRoot 'backend'
$AiServiceDir = Join-Path $ProjectRoot 'ai-service'
$VenvPython = Join-Path $AiServiceDir '.venv\Scripts\python.exe'
$RuntimeDir = Join-Path $ProjectRoot '.runtime'

function Ensure-Directory {
    param([string]$Path)

    if (-not (Test-Path -LiteralPath $Path)) {
        New-Item -ItemType Directory -Path $Path | Out-Null
    }
}

function Start-ServiceProcess {
    param(
        [string]$Name,
        [string]$FilePath,
        [string[]]$Arguments,
        [string]$WorkingDirectory
    )

    $pidPath = Join-Path $RuntimeDir "$Name.pid"
    if (Test-Path -LiteralPath $pidPath) {
        $existingPid = (Get-Content -LiteralPath $pidPath -Raw).Trim()
        if ($existingPid) {
            $existingProcess = Get-Process -Id $existingPid -ErrorAction SilentlyContinue
            if ($existingProcess) {
                Write-Host "$Name dang chay voi PID $existingPid"
                return
            }
        }
    }

    $stdoutPath = Join-Path $RuntimeDir "$Name.log"
    $stderrPath = Join-Path $RuntimeDir "$Name.err.log"

    $process = Start-Process `
        -FilePath $FilePath `
        -ArgumentList $Arguments `
        -WorkingDirectory $WorkingDirectory `
        -WindowStyle Hidden `
        -RedirectStandardOutput $stdoutPath `
        -RedirectStandardError $stderrPath `
        -PassThru

    Set-Content -LiteralPath $pidPath -Value $process.Id -Encoding UTF8
    Write-Host "$Name da duoc khoi dong voi PID $($process.Id)"
}

Ensure-Directory -Path $RuntimeDir

Start-ServiceProcess `
    -Name 'backend' `
    -FilePath $PhpExe `
    -Arguments @('artisan', 'serve', '--host=127.0.0.1', '--port=8000') `
    -WorkingDirectory $BackendDir

Start-ServiceProcess `
    -Name 'ai-service' `
    -FilePath $VenvPython `
    -Arguments @('-m', 'uvicorn', 'app.main:app', '--host=127.0.0.1', '--port=8001') `
    -WorkingDirectory $AiServiceDir

Start-Sleep -Seconds 4

& (Join-Path $PSScriptRoot 'check-health.ps1')
'@
    Write-TextFile -Path (Join-Path $ProjectRoot 'scripts\run-local.ps1') -Content $runLocal

    $stopLocal = @'
[CmdletBinding()]
param()

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$ProjectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$RuntimeDir = Join-Path $ProjectRoot '.runtime'

foreach ($name in @('backend', 'ai-service')) {
    $pidPath = Join-Path $RuntimeDir "$name.pid"
    if (-not (Test-Path -LiteralPath $pidPath)) {
        continue
    }

    $pidValue = (Get-Content -LiteralPath $pidPath -Raw).Trim()
    if ($pidValue) {
        $process = Get-Process -Id $pidValue -ErrorAction SilentlyContinue
        if ($process) {
            Stop-Process -Id $pidValue -Force
            Write-Host "Da dung $name (PID $pidValue)"
        }
    }

    Remove-Item -LiteralPath $pidPath -Force
}
'@
    Write-TextFile -Path (Join-Path $ProjectRoot 'scripts\stop-local.ps1') -Content $stopLocal

    $checkHealth = @'
[CmdletBinding()]
param()

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$checks = @(
    @{ Name = 'backend-up'; Url = 'http://127.0.0.1:8000/up' },
    @{ Name = 'backend-api-health'; Url = 'http://127.0.0.1:8000/api/health' },
    @{ Name = 'ai-service-health'; Url = 'http://127.0.0.1:8001/health' }
)

foreach ($check in $checks) {
    try {
        $response = Invoke-RestMethod -Uri $check.Url -TimeoutSec 10
        Write-Host "$($check.Name): OK"
        $response | ConvertTo-Json -Depth 5
    }
    catch {
        Write-Host "$($check.Name): FAILED"
        throw
    }
}
'@
    Write-TextFile -Path (Join-Path $ProjectRoot 'scripts\check-health.ps1') -Content $checkHealth
}

function Test-Setup {
    Write-Step 'Kiem tra nhanh cac thanh phan da khoi tao.'

    Invoke-Php -WorkingDirectory $BackendDir -Arguments @('artisan', '--version')

    $venvPython = Join-Path $AiServiceDir '.venv\Scripts\python.exe'
    Invoke-External -FilePath $venvPython -Arguments @('-c', 'import fastapi, httpx, openai') -WorkingDirectory $AiServiceDir
    Write-Host 'AI service dependencies OK'

    if (Get-Command docker -ErrorAction SilentlyContinue) {
        Write-Host 'Docker CLI da san sang. Co the chay: docker compose up --build'
    }
    else {
        Write-Warning 'Khong tim thay Docker CLI. File docker-compose.yml va Dockerfile da duoc tao san, nhung chua the chay container tren may hien tai.'
    }
}

Write-Step 'Bat dau thiet lap giai doan 2.'
Ensure-PortablePhp
Configure-PortablePhp
Ensure-Composer
Invoke-Composer -Arguments @('--version')
Ensure-LaravelProject
Configure-LaravelProject
Ensure-AiService
Ensure-InfrastructureFiles
Ensure-LocalScripts
Test-Setup

Write-Step 'Hoan tat thiet lap giai doan 2.'
Write-Host 'Backend: http://127.0.0.1:8000'
Write-Host 'Backend API health: http://127.0.0.1:8000/api/health'
Write-Host 'AI service health: http://127.0.0.1:8001/health'
Write-Host 'Docker Nginx (khi co Docker): http://localhost:8080'
