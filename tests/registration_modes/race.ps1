$ErrorActionPreference='Stop'
$checks=0
function CheckModeRace($ok,$name){if(!$ok){throw $name};$script:checks++;"PASS: $name"}
function ModeSql($query){$r=& E:/xampp/mysql/bin/mysql.exe -h 127.0.0.1 -u root --batch --skip-column-names qldt_modes_test -e $query;if($LASTEXITCODE -ne 0){throw 'Mode SQL failed'};return ($r -join "`n")}
function ResetModeRace {
    & E:/xampp/php/php.exe tests/registration_modes/fixture.php | Out-Null
    if($LASTEXITCODE -ne 0){throw 'Fixture reset failed'}
    $null=ModeSql "UPDATE cai_dat SET value='manual' WHERE key_name='dang_ky_csn_co_che'"
}
function RunModeRace($jobs){
    $start=([DateTimeOffset]::UtcNow.ToUnixTimeMilliseconds()/1000.0+1).ToString([Globalization.CultureInfo]::InvariantCulture)
    $running=@();$results=@()
    foreach($job in $jobs){
        $file=Join-Path (Get-Location) ('storage/baseline/mode-race-'+[Guid]::NewGuid().ToString('N'))
        $process=Start-Process -FilePath E:/xampp/php/php.exe -ArgumentList @('tests/registration_modes/race-worker.php',$job.Operation,$job.Actor,$job.Id,$start) -WindowStyle Hidden -PassThru -RedirectStandardOutput ($file+'.json') -RedirectStandardError ($file+'.err')
        $running+=@{Process=$process;File=$file}
    }
    foreach($item in $running){if(!$item.Process.WaitForExit(20000)){Stop-Process -Id $item.Process.Id -ErrorAction SilentlyContinue;throw 'Race worker timed out'};$results+=Get-Content ($item.File+'.json') -Raw -Encoding UTF8|ConvertFrom-Json}
    return $results
}
ResetModeRace
$results=RunModeRace @(@{Operation='register';Actor='1';Id='1'},@{Operation='register';Actor='1';Id='5'})
CheckModeRace (@($results|Where-Object {$_.success}).Count -eq 1) 'Concurrent requests across lecturers allow one pending request'
CheckModeRace ((ModeSql "SELECT COUNT(*) FROM dang_ky_de_tai WHERE sinh_vien_id=1 AND trang_thai='cho_duyet'") -eq '1') 'Pending limit persists after concurrent requests'
ResetModeRace
$null=& E:/xampp/php/php.exe tests/registration_modes/race-worker.php register 1 1 0
$null=& E:/xampp/php/php.exe tests/registration_modes/race-worker.php register 2 1 0
$first=ModeSql 'SELECT id FROM dang_ky_de_tai WHERE sinh_vien_id=1';$second=ModeSql 'SELECT id FROM dang_ky_de_tai WHERE sinh_vien_id=2'
$results=RunModeRace @(@{Operation='approve';Actor='3';Id=$first},@{Operation='approve';Actor='3';Id=$second})
CheckModeRace (@($results|Where-Object {$_.success -and $_.changed}).Count -eq 1) 'Concurrent approvals award exactly one student'
CheckModeRace ((ModeSql "SELECT COUNT(*) FROM dang_ky_de_tai WHERE trang_thai='da_duyet'") -eq '1' -and (ModeSql "SELECT COUNT(*) FROM dang_ky_de_tai WHERE trang_thai='tu_choi'") -eq '1') 'Concurrent approval resolves competing request'
ResetModeRace
$null=& E:/xampp/php/php.exe tests/registration_modes/race-worker.php register 1 1 0
$first=ModeSql 'SELECT id FROM dang_ky_de_tai WHERE sinh_vien_id=1'
$results=RunModeRace @(@{Operation='approve';Actor='3';Id=$first},@{Operation='withdraw';Actor='1';Id=$first})
CheckModeRace (@($results|Where-Object {$_.success}).Count -eq 1) 'Approval racing withdrawal has exactly one winner'
CheckModeRace ((ModeSql "SELECT COUNT(*) FROM de_tai dt WHERE dt.so_luong_da_dang_ky<>(SELECT COUNT(*) FROM dang_ky_de_tai dk WHERE dk.de_tai_id=dt.id AND dk.trang_thai='da_duyet')") -eq '0' -and (ModeSql "SELECT COUNT(*) FROM dang_ky_de_tai WHERE trang_thai='cho_duyet'") -eq '0') 'Counters remain correct after approval or withdrawal race'
"$checks concurrency checks passed."
