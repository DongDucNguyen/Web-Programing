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