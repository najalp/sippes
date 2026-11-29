<#
.SYNOPSIS
    Setup otomatis SIPPSES untuk Windows + XAMPP.

.DESCRIPTION
    Aman dijalankan berulang kali (idempoten). Script ini:
      1. Mengunduh/menyiapkan project di C:\xampp\htdocs\sippses
      2. Mengaktifkan mod_rewrite, mod_headers, dan httpd-vhosts.conf
      3. Menulis VirtualHost yang pointing ke folder public\ (port bisa diatur)
      4. Membuat database + user sippses, import skema, jalankan migrasi bila perlu
      5. Seed akun admin/guru dan data demo
      6. Mengisi path Python 3 di app\config\config.php
      7. Menyalakan service Apache/MySQL bila belum jalan, lalu membuka browser

.EXAMPLE
    .\setup-xampp.ps1
    .\setup-xampp.ps1 -XamppPath 'D:\xampp' -Port 8080
    .\setup-xampp.ps1 -DbRootPassword 'password-root-xampp'
#>
[CmdletBinding()]
param(
    [string]$XamppPath = 'C:\xampp',
    [int]$Port = 80,
    [string]$DbRootPassword = '',
    [string]$ProjectDir = 'sippses',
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

function Restart-Apache([string]$Xampp, [int]$P) {
    foreach ($name in @('Apache2.4', 'Apache24', 'apache2.4')) {
        $svc = Get-Service -Name $name -ErrorAction SilentlyContinue
        if ($svc) {
            try {
                if ($svc.Status -eq 'Running') { Restart-Service -Name $name -ErrorAction Stop }
                else { Start-Service -Name $name -ErrorAction Stop }
                return $true
            } catch { }
        }
    }
    try {
        & (Join-Path $Xampp 'apache\bin\httpd.exe') -k restart 2>&1 | Out-Null
        return $true
    } catch { return $false }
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
# Deteksi folder hasil clone/default Git (nama repo = sippes) agar tidak duplikat.
if (-not (Test-Path (Join-Path $ProjectRoot 'public\api\index.php'))) {
    $alternate = Join-Path $XamppPath 'htdocs\sippes'
    if (Test-Path (Join-Path $alternate 'public\api\index.php')) {
        $ProjectRoot = $alternate
        Warn "Project ditemukan di '$alternate' (bukan '$ProjectRoot') - memakai folder tersebut."
    }
}
$PublicRoot  = Join-Path $ProjectRoot 'public'
$DocRoot     = $PublicRoot.Replace('\', '/')
Okay "XAMPP: $XamppPath"

# ---------------------------------------------------------------- 2. project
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
if ($Port -ne 80) {
    $text = [regex]::Replace($text, '(?m)^\s*Listen\s+80\s*$', "Listen $Port")
}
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
    Restart-Apache $XamppPath $Port | Out-Null
    Start-Sleep -Seconds 2
}

# ---------------------------------------------------------------- 4. Python
$pythonExe = $null
$pyCommand = Get-Command python -ErrorAction SilentlyContinue
if ($pyCommand) { $pythonExe = $pyCommand.Source }
if (-not $pythonExe) {
    $patterns = @(
        'C:\Python3*\python.exe',
        'C:\Program Files\Python3*\python.exe',
        (Join-Path $env:LOCALAPPDATA 'Programs\Python\Python3*\python.exe')
    )
    $found = Get-ChildItem -Path $patterns -ErrorAction SilentlyContinue |
             Sort-Object FullName -Descending | Select-Object -First 1
    if ($found) { $pythonExe = $found.FullName }
}
$configFile = Join-Path $ProjectRoot 'app\config\config.php'
if (-not $pythonExe) {
    Warn 'Python 3 belum terdeteksi. Install dari python.org lalu jalankan ulang script ini.'
    Warn 'Sementara config.php belum diubah; perhitungan skor belum akan berjalan.'
} elseif (Test-Path $configFile) {
    $cfg = Get-Content $configFile -Raw
    $pythonForward = $pythonExe.Replace('\', '/')
    $updated = $cfg.Replace("getenv('PYTHON_BIN') ?: 'python3'", "getenv('PYTHON_BIN') ?: '$pythonForward'")
    if ($updated -ne $cfg) {
        Write-Utf8NoBom $configFile $updated
        Okay "PYTHON_BIN = $pythonForward"
    } else {
        Okay 'PYTHON_BIN sudah terkonfigurasi'
    }
}

# ---------------------------------------------------------------- 5. MySQL
$phpExe = Join-Path $XamppPath 'php\php.exe'
Info 'Memeriksa MySQL...'
if (-not (Test-Port 3306)) {
    foreach ($service in @('MySQL', 'MySQL57', 'MySQL80', 'MariaDB')) {
        try { Start-Service -Name $service -ErrorAction Stop; Okay "Service $service dimulai"; break } catch { }
    }
    if (-not (Test-Port 3306)) {
        Fail 'MySQL belum jalan. Klik Start pada MySQL di XAMPP Control Panel, lalu jalankan ulang script ini.'
    }
}

$mysqlExe = Join-Path $XamppPath 'mysql\bin\mysql.exe'
if (-not (Test-Path $mysqlExe)) { Fail "mysql.exe tidak ditemukan: $mysqlExe" }
$mysqlAuth = '-u root'
if ($DbRootPassword) { $mysqlAuth += ' -p"' + $DbRootPassword + '"' }

function Invoke-MySql {
    param([string]$Database, [string]$SqlFile)
    $parts = @('"' + $mysqlExe + '"', $mysqlAuth, '--default-character-set=utf8mb4')
    if ($Database) { $parts += $Database }
    if ($SqlFile) {
        $commandLine = ($parts -join ' ') + ' < "' + $SqlFile + '"'
    } else {
        $commandLine = ($parts -join ' ')
    }
    $output = & cmd.exe /c $commandLine 2>&1
    if ($LASTEXITCODE -ne 0) {
        $output | Write-Host
        if ("$output" -match "Access denied for user 'root'") {
            Warn 'Root MySQL memakai password. Jalankan ulang dengan: .\setup-xampp.ps1 -DbRootPassword "password-anda"'
        }
        Fail "Perintah MySQL gagal (exit code $LASTEXITCODE)."
    }
}

Info 'Membuat database & user...'
$grantSql = @'
CREATE DATABASE IF NOT EXISTS sippses CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'sippses'@'localhost' IDENTIFIED BY 'sippses';
CREATE USER IF NOT EXISTS 'sippses'@'127.0.0.1' IDENTIFIED BY 'sippses';
-- Paksa password sesuai config.php, juga jika user sudah ada dari setup sebelumnya.
ALTER USER 'sippses'@'localhost' IDENTIFIED BY 'sippses';
ALTER USER 'sippses'@'127.0.0.1' IDENTIFIED BY 'sippses';
GRANT ALL PRIVILEGES ON sippses.* TO 'sippses'@'localhost';
GRANT ALL PRIVILEGES ON sippses.* TO 'sippses'@'127.0.0.1';
FLUSH PRIVILEGES;
'@
$grantFile = Join-Path $env:TEMP 'sippes_setup_users.sql'
Set-Content -Path $grantFile -Value $grantSql -Encoding ASCII
Invoke-MySql -SqlFile $grantFile
Okay 'User MySQL sippses siap'

$verifySql = @'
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
Write-Utf8NoBom $verifyFile $verifySql
$verifyOutput = & $phpExe $verifyFile 2>&1
if ($LASTEXITCODE -ne 0) {
    $verifyOutput | Write-Host
    Fail 'Koneksi dengan user sippses masih gagal. Periksa user/password MySQL.'
}
Okay 'Koneksi PHP -> MySQL berhasil'

Invoke-MySql -Database 'sippses' -SqlFile (Join-Path $ProjectRoot 'database\init.sql')
Okay 'Skema database termuat'

$columnQuery = '"{0}" {1} -N -B sippses -e "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='sippses' AND TABLE_NAME='students' AND COLUMN_NAME='asal_sekolah'"' -f $mysqlExe, $mysqlAuth
$columnResult = & cmd.exe /c $columnQuery 2>&1
$columnCount = ($columnResult | Select-Object -First 1)
if ("$columnCount".Trim() -eq '0') {
    Invoke-MySql -Database 'sippses' -SqlFile (Join-Path $ProjectRoot 'database\migrations\001_add_asal_sekolah.sql')
    Okay 'Migrasi asal_sekolah dijalankan'
} else {
    Okay 'Kolom asal_sekolah sudah ada'
}

Info 'Menjalankan seed...'
Push-Location $ProjectRoot
try { & $phpExe scripts\seed.php --demo 2>&1 } finally { Pop-Location }
if ($LASTEXITCODE -ne 0) { Fail 'Seed gagal. Cek pesan error di atas.' }
Okay 'Seed akun & data demo selesai'

# ---------------------------------------------------------------- 6. Apache start
Info 'Memeriksa Apache...'
if (-not (Test-Port $Port)) {
    Restart-Apache $XamppPath $Port | Out-Null
    Start-Sleep -Seconds 2
    if (-not (Test-Port $Port)) {
        try {
            Start-Process -FilePath (Join-Path $XamppPath 'apache\bin\httpd.exe') -ArgumentList '-k', 'start' -WindowStyle Hidden -ErrorAction Stop | Out-Null
            Start-Sleep -Seconds 2
        } catch { }
    }
}
if (-not (Test-Port $Port)) {
    Warn "Apache belum merespons di port $Port. Klik Start pada Apache di XAMPP Control Panel."
} else {
    Okay "Apache aktif di port $Port"
    try {
        $status = Invoke-RestMethod -Uri "http://localhost:$Port/api/auth/status" -TimeoutSec 10
        Okay "API merespons (authenticated=$($status.authenticated))"
    } catch {
        Warn "API belum merespons: $($_.Exception.Message)"
    }
    if (-not $NoBrowser) { Start-Process "http://localhost:$Port/" }
}

Write-Host ''
Write-Host '=== SELESAI ===' -ForegroundColor Green
Write-Host "URL      : http://localhost:$Port/"
Write-Host 'Login    : admin / admin123  (atau guru / guru123)'
Write-Host 'Catatan  : jalankan ulang script ini kapan saja; aman (idempoten).' -ForegroundColor DarkGray
Write-Host ''

if (-not $NoPause -and [Environment]::UserInteractive) {
    try { Read-Host 'Tekan Enter untuk menutup jendela...' } catch { }
}
