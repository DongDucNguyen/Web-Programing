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