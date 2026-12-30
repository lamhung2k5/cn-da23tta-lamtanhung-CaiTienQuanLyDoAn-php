param([switch]$ReuseTestDatabase,[switch]$Browser)
$ErrorActionPreference='Stop'
$root=Split-Path (Split-Path $PSScriptRoot -Parent) -Parent
Set-Location -LiteralPath $root
if(Get-NetTCPConnection -State Listen -LocalPort 8093 -ErrorAction SilentlyContinue){throw 'Port 8093 in use'}
if(!$ReuseTestDatabase) {
    & E:/xampp/php/php.exe tests/registration_modes/prepare.php
    if($LASTEXITCODE -ne 0){throw 'Registration modes fixtures failed; existing test DB is never overwritten'}
}
$previousDb=$env:LOCAL_DB_NAME; $previousMode=$env:REGISTRATION_MODES_TEST_MODE; $server=$null; $edge=$null
try {
    $env:LOCAL_DB_NAME='qldt_modes_test'; $env:REGISTRATION_MODES_TEST_MODE='1'
    $server=Start-Process -FilePath E:/xampp/php/php.exe -ArgumentList @('-S','127.0.0.1:8093','-t','E:/xampp/htdocs') -WindowStyle Hidden -PassThru -RedirectStandardOutput "$root/storage/baseline/registration_modes-server.out.log" -RedirectStandardError "$root/storage/baseline/registration_modes-server.err.log"
    for($attempt=0;$attempt -lt 30;$attempt++) {
        try { $response=Invoke-WebRequest -UseBasicParsing 'http://127.0.0.1:8093/WebsiteQuanLyDeTai/tests/registration_modes/environment.php' -TimeoutSec 2; if($response.Content.Trim() -eq 'qldt_modes_test'){break} } catch { Start-Sleep -Milliseconds 100 }
    }
    & E:/xampp/php/php.exe tests/registration_modes/fixture.php
    if($LASTEXITCODE -ne 0){throw 'Fixture reset failed'}
    & node tests/registration_modes/http.mjs
    if($LASTEXITCODE -ne 0){throw 'Registration modes HTTP tests failed'}
    & ./tests/registration_modes/race.ps1
    & E:/xampp/php/php.exe tests/registration_modes/bulk.php
    if($LASTEXITCODE -ne 0){throw 'Bulk checks failed'}
    if($Browser) {
        & E:/xampp/php/php.exe tests/registration_modes/browser_prepare.php
        if($LASTEXITCODE -ne 0){throw 'Browser fixture failed'}
        if(Get-NetTCPConnection -State Listen -LocalPort 9226 -ErrorAction SilentlyContinue){throw 'Port 9226 in use'}
        $edge=Start-Process -FilePath 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe' -ArgumentList @('--headless','--disable-gpu','--no-first-run','--remote-debugging-address=127.0.0.1','--remote-debugging-port=9226',"--user-data-dir=$root/storage/baseline/edge-registration_modes",'about:blank') -WindowStyle Hidden -PassThru
        for($attempt=0;$attempt -lt 30;$attempt++){try{$null=Invoke-WebRequest -UseBasicParsing http://127.0.0.1:9226/json/version -TimeoutSec 1;break}catch{Start-Sleep -Milliseconds 100}}
        & node tests/registration_modes/browser.mjs
        if($LASTEXITCODE -ne 0){throw 'Registration modes browser checks failed'}
    }
} finally {
    $env:LOCAL_DB_NAME=$previousDb; $env:REGISTRATION_MODES_TEST_MODE=$previousMode
    if($server -and !$server.HasExited){Stop-Process -Id $server.Id -ErrorAction SilentlyContinue}
    if($edge -and !$edge.HasExited){Stop-Process -Id $edge.Id -ErrorAction SilentlyContinue}
}
