<#
.SYNOPSIS
    Setup otomatis SIPPSES untuk Windows + XAMPP.

.DESCRIPTION
    Aman dijalankan berulang kali (idempoten). Script ini:
      1. Menyiapkan/meng-update project di C:\xampp\htdocs\sippes (atau sippses)
      2. Mengaktifkan mod_rewrite, mod_headers, dan httpd-vhosts.conf
      3. Menulis VirtualHost yang pointing ke folder public\ (port bisa diatur)
      4. Membuat database + user sippses, import skema, jalankan migrasi
      5. Seed akun admin/guru (data demo HANYA jika -Demo)
      6. Menulis konfigurasi ke .env (file di-ignore git, config.php tidak disentuh)
      7. Menyalakan Apache/MySQL, memverifikasi API, lalu membuka browser

.EXAMPLE
    .\setup-xampp.ps1
    .\setup-xampp.ps1 -XamppPath 'D:\xampp' -Port 8080
    .\setup-xampp.ps1 -DbRootPassword 'password-root-xampp'
    .\setup-xampp.ps1 -Demo -AdminPassword 'rahasia-admin'
#>
[CmdletBinding()]
param(
    [string]$XamppPath = 'C:\xampp',
    [int]$Port = 80,
    [int]$DbPort = 3306,
    [string]$DbRootPassword = '',
    [string]$ProjectDir = 'sippses',
    [string]$AdminPassword = 'admin123',
    [string]$GuruPassword = 'guru123',
    [switch]$Demo,
    [switch]$ResetDbPassword,
    [switch]$NoBrowser,
    [switch]$NoPause
)

$ErrorActionPreference = 'Stop'

function Info($m) { Write-Host '[INFO]  ' $m -ForegroundColor Cyan }
function Okay($m) { Write-Host '[OK]    ' $m -ForegroundColor Green }
function Warn($m) { Write-Host '[WARN]  ' $m -ForegroundColor Yellow }
function Fail($m) { throw $m }

function Write-Utf8NoBom([string]$Path, [string]$Text) {
    [System.IO.File]::WriteAllText($Path, $Text, (New-Object System.Text.UTF8Encoding($false)))
}

function Test-Port([int]$P) {
    try {
        $client = New-Object System.Net.Sockets.TcpClient
        $client.Connect('127.0.0.1', $P)
        $client.Close()
        return $true
    } catch { return $false }
}

function Restart-Apache([string]$Xampp) {
    $errors = @()
    foreach ($name in @('Apache2.4', 'Apache24', 'apache2.4')) {
        $svc = Get-Service -Name $name -ErrorAction SilentlyContinue
        if ($svc) {
            try {
                if ($svc.Status -eq 'Running') { Restart-Service -Name $name -ErrorAction Stop }
                else { Start-Service -Name $name -ErrorAction Stop }
                return $true
            } catch { $errors += $_.Exception.Message }
        }
    }
    try {
        & (Join-Path $Xampp 'apache\bin\httpd.exe') -k restart 2>&1 | Out-Null
        return $true
    } catch {
        $errors += $_.Exception.Message
    }
    foreach ($e in $errors) { Warn $e }
    return $false
}

function Get-VersionFromOutput([string]$Text) {
    if ($Text -match '(\d+)\.(\d+)(?:\.(\d+))?') {
        return (New-Object System.Version([int]$Matches[1], [int]$Matches[2]))
    }
    return $null
}

# ---------------------------------------------------------------- admin check
$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole(
    [Security.Principal.WindowsBuiltInRole]::Administrator
)
if (-not $isAdmin) {
    $passed = @()
    foreach ($key in $PSBoundParameters.Keys) {
        $value = $PSBoundParameters[$key]
        if ($value -is [switch]) { if ($value) { $passed += "-$key" } }
        else { $passed += "-$key `"$value`"" }
    }
    $arguments = '-NoProfile -ExecutionPolicy Bypass -File "' + $PSCommandPath + '" ' + ($passed -join ' ')
    Info 'Meminta hak administrator (UAC)...'
    Start-Process -FilePath 'powershell.exe' -ArgumentList $arguments -Verb RunAs | Out-Null
    exit
}

Write-Host ''
Write-Host '=== Setup otomatis SIPPSES untuk XAMPP ===' -ForegroundColor White
Write-Host ''

# ---------------------------------------------------------------- 1. lokasi
if (-not (Test-Path (Join-Path $XamppPath 'apache\bin\httpd.exe'))) {
    Fail "XAMPP tidak ditemukan di '$XamppPath'. Jalankan: .\setup-xampp.ps1 -XamppPath 'D:\xampp'"
}
$RepoUrl     = 'https://github.com/najalp/sippes.git'
$ZipUrl      = 'https://github.com/najalp/sippes/archive/refs/heads/main.zip'
$ProjectRoot = Join-Path $XamppPath ('htdocs\' + $ProjectDir)
if (-not (Test-Path (Join-Path $ProjectRoot 'public\api\index.php'))) {
    foreach ($candidate in @('sippes', 'sippses')) {
        $alternate = Join-Path $XamppPath ('htdocs\' + $candidate)
        if (Test-Path (Join-Path $alternate 'public\api\index.php')) {
            $ProjectRoot = $alternate
            Warn "Project ditemukan di '$alternate' - memakai folder tersebut."
            break
        }
    }
}
$PublicRoot = Join-Path $ProjectRoot 'public'
$DocRoot    = $PublicRoot.Replace('\', '/')
Okay "XAMPP: $XamppPath"
Okay "Project: $ProjectRoot"

# ---------------------------------------------------------------- 2. project / update
if (-not (Test-Path (Join-Path $PublicRoot 'api\index.php'))) {
    if (-not (Test-Path $ProjectRoot)) {
        Info 'Mengunduh project SIPPSES...'
        $git = Get-Command git -ErrorAction SilentlyContinue
        if ($git) {
            & git clone $RepoUrl $ProjectRoot 2>&1 | Out-Null
            if ($LASTEXITCODE -ne 0) { Fail 'git clone gagal. Periksa koneksi internet.' }
        } else {
            $zip = Join-Path $env:TEMP 'sippes-main.zip'
            $ext = Join-Path $env:TEMP 'sippes-extract'
            Invoke-WebRequest -Uri $ZipUrl -OutFile $zip -UseBasicParsing
            if (Test-Path $ext) { Remove-Item $ext -Recurse -Force }
            Expand-Archive -Path $zip -DestinationPath $ext -Force
            Move-Item (Join-Path $ext 'sippes-main') $ProjectRoot
        }
    }
}
if (-not (Test-Path (Join-Path $PublicRoot 'api\index.php'))) {
    Fail "Struktur project tidak lengkap di '$ProjectRoot'. Hapus folder tersebut lalu jalankan ulang script."
}

if (Test-Path (Join-Path $ProjectRoot '.git')) {
    Info 'Memperbarui kode dari GitHub (git pull --ff-only)...'
    Push-Location $ProjectRoot
    try {
        # Setup lama pernah menimpa config.php. Kini path Python disimpan di .env.
        $configChanged = & git diff --quiet -- app/config/config.php 2>&1
        if ($LASTEXITCODE -ne 0) {
            Warn 'Mengembalikan app/config/config.php ke versi repo (konfigurasi kini ada di .env).'
            & git checkout -- app/config/config.php 2>&1 | Out-Null
        }
        $dirty = & git status --porcelain 2>&1
        if ($dirty) {
            Warn "Repo memiliki perubahan lokal; git pull dilewati. Periksa: git status"
        } else {
            & git pull --ff-only 2>&1 | Out-Null
            if ($LASTEXITCODE -ne 0) { Warn 'git pull gagal; memakai kode yang sudah ada.' }
            else { Okay 'Kode sudah terbaru.' }
        }
    } finally { Pop-Location }
}
Okay "Project siap: $ProjectRoot"

# ---------------------------------------------------------------- 3. Apache
$apacheWasRunning = $false
foreach ($name in @('Apache2.4', 'Apache24', 'apache2.4')) {
    $svc = Get-Service -Name $name -ErrorAction SilentlyContinue
    if ($svc -and $svc.Status -eq 'Running') { $apacheWasRunning = $true }
}
if (Test-Port $Port) { $apacheWasRunning = $true }

$httpdConf = Join-Path $XamppPath 'apache\conf\httpd.conf'
if (-not (Test-Path $httpdConf)) { Fail "httpd.conf tidak ditemukan: $httpdConf" }
$text = Get-Content $httpdConf -Raw
$before = $text
$text = [regex]::Replace($text, '(?m)^\s*#\s*(LoadModule\s+rewrite_module\s+modules[/\\]mod_rewrite\.so)\s*$', '$1')
$text = [regex]::Replace($text, '(?m)^\s*#\s*(LoadModule\s+headers_module\s+modules[/\\]mod_headers\.so)\s*$', '$1')
$text = [regex]::Replace($text, '(?m)^\s*#\s*(Include\s+conf/extra/httpd-vhosts\.conf)\s*$', '$1')
$text = [regex]::Replace($text, '(?m)^\s*#\s*(ServerName\s+localhost[^\r\n]*)\s*$', '$1')
$text = [regex]::Replace($text, '(?m)^\s*Listen\s+\d+\s*$', "Listen $Port")
if ($text -ne $before) {
    Set-Content -Path $httpdConf -Value $text -Encoding ASCII
    Okay 'Modul rewrite/headers + include vhost diaktifkan'
} else {
    Okay 'Konfigurasi modul Apache sudah benar'
}

$vhostPath = Join-Path $XamppPath 'apache\conf\extra\httpd-vhosts.conf'
$vtext = if (Test-Path $vhostPath) { Get-Content $vhostPath -Raw } else { '' }
$vtext = [regex]::Replace($vtext, '(?s)# BEGIN SIPPSES.*?# END SIPPSES\s*', '')
$block = @'
# BEGIN SIPPSES - dikelola oleh setup-xampp.ps1 (jangan diedit manual)
<VirtualHost *:__PORT__>
    ServerName localhost
    DocumentRoot "__DOCROOT__"

    <Directory "__DOCROOT__">
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <FilesMatch "\.(html)$">
        Header set Cache-Control "no-store, no-cache, must-revalidate"
    </FilesMatch>
</VirtualHost>
# END SIPPSES
'@
$block = $block.Replace('__PORT__', [string]$Port).Replace('__DOCROOT__', $DocRoot)
Set-Content -Path $vhostPath -Value ($vtext.TrimEnd() + "`r`n`r`n" + $block) -Encoding ASCII
Okay "VirtualHost SIPPSES ditulis (http://localhost:$Port/)"

if ($apacheWasRunning) {
    Info 'Apache sedang jalan - merestart agar vhost termuat...'
    if (-not (Restart-Apache $XamppPath)) { Fail 'Gagal merestart Apache. Periksa XAMPP Control Panel / error.log.' }
    Start-Sleep -Seconds 2
}

# ---------------------------------------------------------------- 4. Python + PHP
$phpExe = Join-Path $XamppPath 'php\php.exe'
if (-not (Test-Path $phpExe)) { Fail "php.exe tidak ditemukan: $phpExe" }
$phpVersionText = & $phpExe -v 2>&1 | Out-String
$phpVersion = Get-VersionFromOutput $phpVersionText
if (-not $phpVersion -or $phpVersion -lt (New-Object System.Version(8, 0))) {
    Fail 'SIPPSES butuh PHP >= 8.0. Gunakan XAMPP dengan PHP 8.x.'
}
Okay "PHP $phpVersion"

$pythonExe = $null
$pyCommand = Get-Command python -ErrorAction SilentlyContinue
$candidates = @()
$candidates2 = @()
if ($pyCommand -and $pyCommand.Source -notmatch 'WindowsApps') { $candidates += $pyCommand.Source }
$candidates += @(
    (Join-Path $env:LOCALAPPDATA 'Programs\Python\Python3*\python.exe'),
    'C:\Python3*\python.exe',
    'C:\Program Files\Python3*\python.exe'
)
foreach ($pattern in $candidates) {
    if ($pattern -like '*' + [char]42 + '*') {
        $matchesPath = Get-ChildItem -Path $pattern -ErrorAction SilentlyContinue |
            Sort-Object FullName -Descending | Select-Object -First 1
        if ($matchesPath) { $candidates2 += $matchesPath.FullName }
    } else { $candidates2 += $pattern }
}
foreach ($candidate in @($candidates2 | Select-Object -Unique)) {
    if (-not (Test-Path $candidate)) { continue }
    $versionText = & $candidate --version 2>&1 | Out-String
    $version = Get-VersionFromOutput $versionText
    if ($version -and $version -ge (New-Object System.Version(3, 8))) {
        $pythonExe = $candidate
        break
    }
}
if (-not $pythonExe) {
    Fail 'Python 3.8+ tidak ditemukan. Install dari python.org (centang Add to PATH), lalu jalankan ulang script.'
}
Okay "Python terdeteksi: $pythonExe"

# ---------------------------------------------------------------- 5. .env
$envPath = Join-Path $ProjectRoot '.env'
$envValues = @{}
if (Test-Path $envPath) {
    foreach ($line in (Get-Content $envPath)) {
        if ($line -match '^\s*([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$') {
            $envValues[$Matches[1]] = $Matches[2]
        }
    }
}
$pythonForward = $pythonExe.Replace('\', '/')
$envValues['DB_HOST'] = '127.0.0.1'
$envValues['DB_PORT'] = '3306'
$envValues['DB_NAME'] = 'sippses'
$envValues['DB_USER'] = 'sippses'
$envValues['DB_PASS'] = 'sippses'
$envValues['PYTHON_BIN'] = $pythonForward
$envValues['ELIGIBILITY_THRESHOLD'] = '70'
$envValues['ALLOWED_ORIGIN'] = ''
$envValues['ADMIN_PASSWORD'] = $AdminPassword
$envValues['GURU_PASSWORD'] = $GuruPassword
$envLines = foreach ($key in ($envValues.Keys | Sort-Object)) { "$key=$($envValues[$key])" }
Write-Utf8NoBom $envPath ($envLines -join "`r`n")
Okay 'Konfigurasi ditulis ke .env (config.php tidak diubah)'

# ---------------------------------------------------------------- 6. MySQL
Info "Memeriksa MySQL di port $DbPort..."
if (-not (Test-Port $DbPort)) {
    $started = $false
    foreach ($service in @('MySQL', 'MySQL57', 'MySQL80', 'MariaDB')) {
        try { Start-Service -Name $service -ErrorAction Stop; Okay "Service $service dimulai"; $started = $true; break } catch { }
    }
    if (-not $started -and -not (Test-Port $DbPort)) {
        Fail "MySQL belum jalan. Klik Start pada MySQL di XAMPP Control Panel, lalu jalankan ulang script ini."
    }
}

$mysqlExe = Join-Path $XamppPath 'mysql\bin\mysql.exe'
if (-not (Test-Path $mysqlExe)) { Fail "mysql.exe tidak ditemukan: $mysqlExe" }
if ($DbRootPassword) { $env:MYSQL_PWD = $DbRootPassword } else { Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue }
$mysqlAuth = "-u root --port=$DbPort"

function Invoke-MySql {
    param([string]$Database, [string]$SqlFile, [string]$Sql)
    $parts = @('"' + $mysqlExe + '"', $mysqlAuth, '--default-character-set=utf8mb4')
    if ($Database) { $parts += $Database }
    if ($SqlFile) {
        $commandLine = ($parts -join ' ') + ' < "' + $SqlFile + '"'
        $output = & cmd.exe /c $commandLine 2>&1
    } elseif ($Sql) {
        $commandLine = ($parts -join ' ') + ' -e "' + ($Sql -replace '"', '\"') + '"'
        $output = & cmd.exe /c $commandLine 2>&1
    } else {
        $output = & cmd.exe /c ($parts -join ' ') 2>&1
    }
    if ($LASTEXITCODE -ne 0) {
        $output | Write-Host
        if ("$output" -match "Access denied for user 'root'") {
            Warn 'Root MySQL memakai password. Jalankan ulang dengan: .\setup-xampp.ps1 -DbRootPassword "password-anda"'
        }
        Fail "Perintah MySQL gagal (exit code $LASTEXITCODE)."
    }
    return $output
}

Info 'Membuat database & user...'
$grantSql = @'
CREATE DATABASE IF NOT EXISTS sippses CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'sippses'@'localhost' IDENTIFIED BY 'sippses';
CREATE USER IF NOT EXISTS 'sippses'@'127.0.0.1' IDENTIFIED BY 'sippses';
GRANT ALL PRIVILEGES ON sippses.* TO 'sippses'@'localhost';
GRANT ALL PRIVILEGES ON sippses.* TO 'sippses'@'127.0.0.1';
FLUSH PRIVILEGES;
'@
$grantFile = Join-Path $env:TEMP 'sippes_setup_users.sql'
Set-Content -Path $grantFile -Value $grantSql -Encoding ASCII
Invoke-MySql -SqlFile $grantFile

$verifyCode = @'
<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=sippses;charset=utf8mb4', 'sippses', 'sippses', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo "OK\n";
} catch (PDOException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
'@
$verifyFile = Join-Path $env:TEMP 'sippes_db_check.php'
Write-Utf8NoBom $verifyFile $verifyCode
$verifyOutput = & $phpExe $verifyFile 2>&1
if ($LASTEXITCODE -ne 0 -or $ResetDbPassword) {
    Warn 'Password user sippses tidak cocok - disetel ulang ke password bawaan.'
    $resetSql = @'
ALTER USER 'sippses'@'localhost' IDENTIFIED BY 'sippses';
ALTER USER 'sippses'@'127.0.0.1' IDENTIFIED BY 'sippses';
FLUSH PRIVILEGES;
'@
    $resetFile = Join-Path $env:TEMP 'sippes_reset_user.sql'
    Set-Content -Path $resetFile -Value $resetSql -Encoding ASCII
    Invoke-MySql -SqlFile $resetFile
    $verifyOutput = & $phpExe $verifyFile 2>&1
    if ($LASTEXITCODE -ne 0) {
        $verifyOutput | Write-Host
        Fail 'Koneksi PHP -> MySQL masih gagal setelah reset password.'
    }
}
Okay 'Koneksi PHP -> MySQL berhasil'

Invoke-MySql -Database 'sippses' -SqlFile (Join-Path $ProjectRoot 'database\init.sql')
Okay 'Skema database termuat'

$columnOutput = Invoke-MySql -Sql "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='sippses' AND TABLE_NAME='students' AND COLUMN_NAME='asal_sekolah'" -Database 'sippses'
if ("$columnOutput".Trim() -match '0\s*$') {
    Invoke-MySql -Database 'sippses' -SqlFile (Join-Path $ProjectRoot 'database\migrations\001_add_asal_sekolah.sql')
    Okay 'Migrasi asal_sekolah dijalankan'
} else { Okay 'Kolom asal_sekolah sudah ada' }

Invoke-MySql -Database 'sippses' -SqlFile (Join-Path $ProjectRoot 'database\migrations\002_add_audit_logs.sql')
Okay 'Tabel audit_logs siap'

Info 'Menjalankan seed...'
$env:ADMIN_PASSWORD = $AdminPassword
$env:GURU_PASSWORD = $GuruPassword
Push-Location $ProjectRoot
try {
    $seedArgs = @('scripts\seed.php')
    if ($Demo) { $seedArgs += '--demo' }
    & $phpExe @seedArgs 2>&1
} finally { Pop-Location }
if ($LASTEXITCODE -ne 0) { Fail 'Seed gagal. Cek pesan error di atas.' }
if ($Demo) { Okay 'Seed akun + data demo selesai' } else { Okay 'Seed akun selesai (data demo tidak dimuat)' }

# ---------------------------------------------------------------- 7. Apache + verifikasi
Info 'Memeriksa Apache...'
if (-not (Test-Port $Port)) {
    if (-not (Restart-Apache $XamppPath)) {
        try {
            Start-Process -FilePath (Join-Path $XamppPath 'apache\bin\httpd.exe') -ArgumentList '-k', 'start' -WindowStyle Hidden -ErrorAction Stop | Out-Null
            Start-Sleep -Seconds 2
        } catch { }
    }
}
if (-not (Test-Port $Port)) { Fail "Apache belum merespons di port $Port. Klik Start pada Apache di XAMPP Control Panel." }
Okay "Apache aktif di port $Port"

try {
    $status = Invoke-RestMethod -Uri "http://localhost:$Port/api/auth/status" -TimeoutSec 15 -UseBasicParsing
    if (-not $status -or -not $status.success) { Fail 'API merespons tetapi JSON tidak valid.' }
    Okay "API sehat (csrf_token=" + $status.csrf_token.Substring(0, 8) + "…)"
} catch {
    Fail "API tidak merespons: $($_.Exception.Message). Periksa error.log Apache dan mod_rewrite."
}

if (-not $NoBrowser) { Start-Process "http://localhost:$Port/" }

Write-Host ''
Write-Host '=== SELESAI ===' -ForegroundColor Green
Write-Host "URL      : http://localhost:$Port/"
Write-Host "Login    : admin / $AdminPassword  |  guru / $GuruPassword"
Write-Host 'Catatan  : jalankan ulang script ini kapan saja; aman (idempoten).' -ForegroundColor DarkGray
Write-Host '          Gunakan -AdminPassword / -GuruPassword untuk password sendiri.' -ForegroundColor DarkGray
Write-Host ''

if (-not $NoPause -and [Environment]::UserInteractive) {
    try { Read-Host 'Tekan Enter untuk menutup jendela...' } catch { }
}
