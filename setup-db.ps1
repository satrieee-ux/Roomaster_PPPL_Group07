# setup-db.ps1  (local only, do NOT commit)
# Run:  powershell -ExecutionPolicy Bypass -File .\setup-db.ps1
# Add -Reset to drop the database first (all data is lost).
param([switch]$Reset)

$mysql = "D:\APK\Xampp\mysql\bin\mysql.exe"
$db    = "roomaster"
$root  = $PSScriptRoot
$dbDir = Join-Path $root "database"

function Run-Sql($file) {
    $path = (Join-Path $dbDir $file) -replace '\\', '/'
    Write-Host "Running $file ..." -ForegroundColor Cyan
    & $mysql -u root --default-character-set=utf8mb4 $db -e "source $path"
    if ($LASTEXITCODE -ne 0) {
        Write-Host "FAILED at $file. Stop here and read the error above." -ForegroundColor Red
        exit 1
    }
}

if (-not (Test-Path $mysql)) { Write-Host "mysql.exe not found at $mysql" -ForegroundColor Red; exit 1 }

# 1. Allow functions/triggers (also set in my.ini)
& $mysql -u root -e "SET GLOBAL log_bin_trust_function_creators = 1;"

# 2. Create (or reset) the database
if ($Reset) {
    Write-Host "Dropping database $db ..." -ForegroundColor Yellow
    & $mysql -u root -e "DROP DATABASE IF EXISTS $db;"
}
& $mysql -u root -e "CREATE DATABASE IF NOT EXISTS $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 3. Base tables, then the numbered scripts (order from Adjie's README)
Run-Sql "roomaster.sql"
$scripts = @(
    "db_scripts/01_functions.sql",
    "db_scripts/02_views.sql",
    "db_scripts/03_triggers.sql",
    "db_scripts/04_procedures_rpc.sql",
    "db_scripts/05_security_rls.sql",
    "db_scripts/06_seed_master.sql",
    "db_scripts/07_seed_demo.sql",
    "db_scripts/08_tambahan.sql"
    "db_scripts/09_perbaikan_testing.sql"
)
foreach ($s in $scripts) { Run-Sql $s }

# 4. Quick check
Write-Host "`nRow counts:" -ForegroundColor Green
& $mysql -u root $db -e "SELECT 'mahasiswa_its' t, COUNT(*) n FROM mahasiswa_its UNION ALL SELECT 'data_ruangan', COUNT(*) FROM data_ruangan UNION ALL SELECT 'profil_pengguna', COUNT(*) FROM profil_pengguna UNION ALL SELECT 'percakapan', COUNT(*) FROM percakapan UNION ALL SELECT 'pesan', COUNT(*) FROM pesan UNION ALL SELECT 'notifikasi', COUNT(*) FROM notifikasi UNION ALL SELECT 'laporan_kerusakan', COUNT(*) FROM laporan_kerusakan;"
Write-Host "Done. Log in with username 'tasia', password 'roomaster123'." -ForegroundColor Green
