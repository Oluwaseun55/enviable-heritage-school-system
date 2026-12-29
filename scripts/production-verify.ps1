param(
    [Parameter(Mandatory = $true)]
    [string]$BaseUrl
)

$paths = @(
    "/",
    "/health",
    "/student/login",
    "/staff/login",
    "/parent/login",
    "/cbt/admin/login",
    "/uniforms"
)

$failed = $false
foreach ($path in $paths) {
    try {
        $response = Invoke-WebRequest -Uri ($BaseUrl.TrimEnd("/") + $path) -Method Get -UseBasicParsing -TimeoutSec 20
        Write-Host ("PASS {0} - {1}" -f $path, [int]$response.StatusCode)
    } catch {
        $failed = $true
        Write-Host ("FAIL {0} - {1}" -f $path, $_.Exception.Message)
    }
}

if ($failed) { exit 1 }
