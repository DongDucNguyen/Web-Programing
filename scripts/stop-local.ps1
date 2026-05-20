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