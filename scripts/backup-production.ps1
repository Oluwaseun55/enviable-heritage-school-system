param(
    [string]$BackupDirectory = "C:\enviable-backups"
)

$timestamp = Get-Date -Format "yyyyMMdd-HHmmss"
$target = Join-Path $BackupDirectory ("enviable-heritage-" + $timestamp)
New-Item -ItemType Directory -Path $target -Force | Out-Null

$databaseFile = Join-Path $PSScriptRoot "..\database\database.sqlite"
$databaseFile = [System.IO.Path]::GetFullPath($databaseFile)
if (Test-Path $databaseFile) {
    Copy-Item $databaseFile (Join-Path $target "database.sqlite")
    Write-Host "SQLite database copied."
}

$uploads = Join-Path $PSScriptRoot "..\public\uploads"
$uploads = [System.IO.Path]::GetFullPath($uploads)
if (Test-Path $uploads) {
    Compress-Archive -Path $uploads -DestinationPath (Join-Path $target "uploads.zip")
    Write-Host "Uploads archived."
}

$envFile = Join-Path $PSScriptRoot "..\.env"
if (Test-Path $envFile) {
    Copy-Item $envFile (Join-Path $target ".env.production")
    Write-Host "Environment file copied."
}

Write-Host ("Backup completed: " + $target)
