[CmdletBinding()]
param(
    [string]$TaskName = "VRMS-Daily-DB-Backup",
    [string]$Time = "23:00",
    [int]$RetentionDays = 14
)

$ErrorActionPreference = "Stop"

$BackupScript = Join-Path $PSScriptRoot "backup-db.ps1"
if (-not (Test-Path $BackupScript)) {
    Write-Error "Skrip backup tidak ditemukan: $BackupScript"
    exit 1
}

$actionArgs = "-NoProfile -NonInteractive -ExecutionPolicy Bypass -File `"$BackupScript`" -RetentionDays $RetentionDays"
$action = New-ScheduledTaskAction -Execute "powershell.exe" -Argument $actionArgs
$trigger = New-ScheduledTaskTrigger -Daily -At $Time
$settings = New-ScheduledTaskSettingsSet -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries

$currentUser = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
Write-Host "Mendaftarkan Task Scheduler '$TaskName' setiap hari pukul $Time untuk akun '$currentUser' (LogonType Interactive)..."
Write-Host "Catatan: Task berjalan tanpa menyimpan password Windows dan aktif saat akun '$currentUser' sedang login."

try {
    $principal = New-ScheduledTaskPrincipal -UserId $currentUser -LogonType Interactive
    Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger -Settings $settings -Principal $principal -Force
    Write-Host "Task '$TaskName' berhasil didaftarkan."
} catch {
    Write-Warning "Gagal mendaftarkan task dengan LogonType Interactive: $($_.Exception.Message)"
    exit 1
}
