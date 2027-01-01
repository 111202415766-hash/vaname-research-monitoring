[CmdletBinding()]
param(
    [int]$RetentionDays = 14,
    [string]$BackupDir = "",
    [string]$LogFile = "",
    [string]$Database = "",
    [string]$MysqldumpPath = "C:\xampp\mysql\bin\mysqldump.exe",
    [switch]$InitCredential
)

$ErrorActionPreference = "Stop"

$ProjectRoot = Split-Path -Parent $PSScriptRoot
if ($BackupDir -eq "") {
    $BackupDir = Join-Path $ProjectRoot "storage\backups"
}
if ($LogFile -eq "") {
    $LogFile = Join-Path $BackupDir "backup.log"
}
$CredFile = Join-Path $BackupDir ".db-cred.xml"
$EnvFile = Join-Path $ProjectRoot ".env"

if (-not (Test-Path $BackupDir)) {
    New-Item -ItemType Directory -Path $BackupDir -Force | Out-Null
}

function Write-BackupLog {
    param(
        [string]$Level,
        [string]$Message
    )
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
        database = "vrms"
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
        if ($trimmed -match '^database\.default\.(hostname|port|database|username|password)\s*=\s*(.*)$') {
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

if ($InitCredential) {
    $cred = Get-Credential -Message "Masukkan username dan password database MariaDB untuk VRMS (disimpan terenkripsi DPAPI)."
    $cred | Export-Clixml -Path $CredFile
    Write-BackupLog -Level "INFO" -Message "Kredensial terenkripsi DPAPI disimpan ke $CredFile"
    exit 0
}

if (-not (Test-Path $MysqldumpPath)) {
    Write-BackupLog -Level "ERROR" -Message "mysqldump.exe tidak ditemukan di $MysqldumpPath"
    exit 1
}

$envDb = Read-EnvDbSettings -Path $EnvFile
if ($Database -eq "") {
    $Database = $envDb.database
}
$dbHost = $envDb.hostname
$dbPort = $envDb.port
$dbUser = $envDb.username
$dbPass = $envDb.password

if (Test-Path $CredFile) {
    try {
        $savedCred = Import-Clixml -Path $CredFile
        $dbUser = $savedCred.UserName
        $bstr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($savedCred.Password)
        try {
            $dbPass = [System.Runtime.InteropServices.Marshal]::PtrToStringAuto($bstr)
        } finally {
            [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($bstr)
        }
    } catch {
        Write-BackupLog -Level "ERROR" -Message "Gagal membaca kredensial DPAPI dari ${CredFile}: $($_.Exception.Message)"
        exit 1
    }
}

$timestamp = (Get-Date).ToString("yyyyMMdd-HHmmss")
$outFile = Join-Path $BackupDir "$Database-$timestamp.sql"
$tempCnf = Join-Path $env:TEMP ("vrms-mycnf-" + [guid]::NewGuid().ToString("N") + ".cnf")
$tempErr = Join-Path $env:TEMP ("vrms-dump-err-" + [guid]::NewGuid().ToString("N") + ".log")

$stopwatch = [System.Diagnostics.Stopwatch]::StartNew()
$backupSucceeded = $false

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
        "--single-transaction",
        "--routines",
        "--triggers",
        "--events",
        "--hex-blob",
        "--default-character-set=utf8mb4",
        "--result-file=$outFile",
        $Database
    )

    $proc = Start-Process -FilePath $MysqldumpPath -ArgumentList $args -RedirectStandardError $tempErr -NoNewWindow -Wait -PassThru
    $exitCode = $proc.ExitCode
    $errText = if (Test-Path $tempErr) { (Get-Content -Path $tempErr -Raw -ErrorAction SilentlyContinue) } else { "" }

    if ($exitCode -ne 0) {
        throw "mysqldump gagal dengan exit code $exitCode. Detail: $($errText.Trim())"
    }
    if (-not (Test-Path $outFile)) {
        throw "File hasil backup tidak ditemukan: $outFile"
    }
    $fileInfo = Get-Item $outFile
    if ($fileInfo.Length -le 0) {
        throw "File hasil backup kosong (0 byte): $outFile"
    }

    $stopwatch.Stop()
    $sizeKb = [math]::Round($fileInfo.Length / 1024, 2)
    Write-BackupLog -Level "OK" -Message "Backup database '$Database' berhasil: $($fileInfo.Name) (${sizeKb} KB / $($fileInfo.Length) byte) dalam $([math]::Round($stopwatch.Elapsed.TotalSeconds, 2))s"
    $backupSucceeded = $true
} catch {
    $stopwatch.Stop()
    if (Test-Path $outFile) {
        Remove-Item -Path $outFile -Force -ErrorAction SilentlyContinue
    }
    Write-BackupLog -Level "ERROR" -Message "Backup database '$Database' gagal: $($_.Exception.Message). Backup sebelumnya tetap dipertahankan."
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

# Kebijakan retensi: hanya dijalankan jika backup terbaru berhasil
if ($backupSucceeded -and $RetentionDays -ge 0) {
    $cutoff = (Get-Date).AddDays(-$RetentionDays)
    $sqlFiles = Get-ChildItem -Path $BackupDir -Filter "*.sql" -File | Sort-Object LastWriteTime -Descending
    $newestFile = $sqlFiles | Select-Object -First 1

    foreach ($file in $sqlFiles) {
        if ($newestFile -and $file.FullName -eq $newestFile.FullName) {
            continue
        }
        if ($file.LastWriteTime -lt $cutoff) {
            Remove-Item -Path $file.FullName -Force
            Write-BackupLog -Level "RETENTION" -Message "Menghapus backup lama (> $RetentionDays hari): $($file.Name)"
        }
    }
}

exit 0
