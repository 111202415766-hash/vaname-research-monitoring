[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [string]$BackupFile,
    [string]$TargetDatabase = "vrms",
    [string]$MysqlPath = "C:\xampp\mysql\bin\mysql.exe",
    [string]$LogFile = ""
)

$ErrorActionPreference = "Stop"

$ProjectRoot = Split-Path -Parent $PSScriptRoot
$BackupDir = Join-Path $ProjectRoot "storage\backups"
if ($LogFile -eq "") {
    $LogFile = Join-Path $BackupDir "backup.log"
}
$CredFile = Join-Path $BackupDir ".db-cred.xml"
$EnvFile = Join-Path $ProjectRoot ".env"

function Write-RestoreLog {
    param(
        [string]$Level,
        [string]$Message
    )
    if (-not (Test-Path (Split-Path -Parent $LogFile))) {
        New-Item -ItemType Directory -Path (Split-Path -Parent $LogFile) -Force | Out-Null
    }
    $ts = (Get-Date).ToString("yyyy-MM-dd HH:mm:ss")
    $line = "[$ts] [$Level] $Message"
    Add-Content -Path $LogFile -Value $line -Encoding UTF8
    Write-Host $line
}

function Read-EnvDbSettings {
    param([string]$Path)
    $settings = @{
        hostname = "localhost"
        port     = "3306"
        username = "root"
        password = ""
    }
    if (-not (Test-Path $Path)) {
        return $settings
    }
    foreach ($line in (Get-Content -Path $Path -Encoding UTF8)) {
        $trimmed = $line.Trim()
        if ($trimmed -eq "" -or $trimmed.StartsWith("#")) {
            continue
        }
        if ($trimmed -match '^database\.default\.(hostname|port|username|password)\s*=\s*(.*)$') {
            $key = $Matches[1]
            $val = $Matches[2].Trim()
            if (($val.StartsWith("'") -and $val.EndsWith("'")) -or ($val.StartsWith('"') -and $val.EndsWith('"'))) {
                if ($val.Length -ge 2) {
                    $val = $val.Substring(1, $val.Length - 2)
                }
            }
            $settings[$key] = $val
        }
    }
    return $settings
}

if (-not (Test-Path $MysqlPath)) {
    Write-Error "mysql.exe tidak ditemukan di $MysqlPath"
    exit 1
}

if (-not (Test-Path $BackupFile)) {
    Write-Error "File backup tidak ditemukan: $BackupFile"
    exit 1
}

$backupInfo = Get-Item $BackupFile
if ($backupInfo.Length -le 0) {
    Write-Error "File backup kosong (0 byte): $BackupFile"
    exit 1
}

Write-Host ""
Write-Host "=== KONFIRMASI RESTORE DATABASE VRMS ===" -ForegroundColor Yellow
Write-Host "File backup     : $($backupInfo.FullName) ($($backupInfo.Length) byte)"
Write-Host "Database target : $TargetDatabase"
Write-Host ""

if ($TargetDatabase -eq "vrms") {
    $expected = "RESTORE vrms"
    $answer = Read-Host "PERINGATAN: Target adalah database utama 'vrms'. Ketik '$expected' untuk melanjutkan"
    if ($answer -ne $expected) {
        Write-Host "Restore dibatalkan oleh pengguna."
        exit 0
    }
} else {
    $answer = Read-Host "Ketik 'YA' untuk memulihkan ke database '$TargetDatabase'"
    if ($answer -ne "YA") {
        Write-Host "Restore dibatalkan oleh pengguna."
        exit 0
    }
}

$envDb = Read-EnvDbSettings -Path $EnvFile
$dbHost = $envDb.hostname
$dbPort = $envDb.port
$dbUser = $envDb.username
$dbPass = $envDb.password

if (Test-Path $CredFile) {
    $savedCred = Import-Clixml -Path $CredFile
    $dbUser = $savedCred.UserName
    $bstr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($savedCred.Password)
    try {
        $dbPass = [System.Runtime.InteropServices.Marshal]::PtrToStringAuto($bstr)
    } finally {
        [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
    }
}

$tempCnf = Join-Path $env:TEMP ("vrms-mycnf-" + [guid]::NewGuid().ToString("N") + ".cnf")
$tempErr = Join-Path $env:TEMP ("vrms-restore-err-" + [guid]::NewGuid().ToString("N") + ".log")

try {
    $escapedPass = $dbPass.Replace('\', '\\').Replace('"', '\"')
    $cnfLines = @(
        "[client]"
        "host=$dbHost"
        "port=$dbPort"
        "user=$dbUser"
        "password=`"$escapedPass`""
    )
    [System.IO.File]::WriteAllLines($tempCnf, $cnfLines, (New-Object System.Text.UTF8Encoding($false)))

    $args = @(
        "--defaults-extra-file=$tempCnf",
        "--default-character-set=utf8mb4",
        $TargetDatabase
    )

    $proc = Start-Process -FilePath $MysqlPath -ArgumentList $args -RedirectStandardInput $backupInfo.FullName -RedirectStandardError $tempErr -NoNewWindow -Wait -PassThru
    $exitCode = $proc.ExitCode
    $errText = if (Test-Path $tempErr) { (Get-Content -Path $tempErr -Raw -ErrorAction SilentlyContinue) } else { "" }

    if ($exitCode -ne 0) {
        throw "mysql.exe gagal dengan exit code $exitCode. Detail: $($errText.Trim())"
    }

    Write-RestoreLog -Level "RESTORE" -Message "Restore '$($backupInfo.Name)' ke database '$TargetDatabase' berhasil."
} catch {
    Write-RestoreLog -Level "ERROR" -Message "Restore ke '$TargetDatabase' gagal: $($_.Exception.Message)"
    exit 1
} finally {
    $dbPass = $null
    if (Test-Path $tempCnf) {
        Remove-Item -Path $tempCnf -Force -ErrorAction SilentlyContinue
    }
    if (Test-Path $tempErr) {
        Remove-Item -Path $tempErr -Force -ErrorAction SilentlyContinue
    }
}

exit 0
