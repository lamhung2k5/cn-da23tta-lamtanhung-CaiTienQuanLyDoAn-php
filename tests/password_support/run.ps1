param([switch]$ReuseTestDatabase,[switch]$Browser)
$ErrorActionPreference='Stop'
$root=Split-Path (Split-Path $PSScriptRoot -Parent) -Parent
Set-Location -LiteralPath $root
if(Get-NetTCPConnection -State Listen -LocalPort 8092 -ErrorAction SilentlyContinue){throw 'Port 8092 in use'}
if(!$ReuseTestDatabase) {
    & E:/xampp/php/php.exe tests/password_support/prepare.php
    if($LASTEXITCODE -ne 0){throw 'Password support fixtures failed; existing test DB is never overwritten'}
}
$previousDb=$env:LOCAL_DB_NAME; $previousMode=$env:PASSWORD_SUPPORT_TEST_MODE; $server=$null; $edge=$null
try {
    $env:LOCAL_DB_NAME='qldt_password_test'; $env:PASSWORD_SUPPORT_TEST_MODE='1'
    $server=Start-Process -FilePath E:/xampp/php/php.exe -ArgumentList @('-S','127.0.0.1:8092','-t','E:/xampp/htdocs') -WindowStyle Hidden -PassThru -RedirectStandardOutput "$root/storage/baseline/password_support-server.out.log" -RedirectStandardError "$root/storage/baseline/password_support-server.err.log"
    for($attempt=0;$attempt -lt 30;$attempt++) {
        try { $response=Invoke-WebRequest -UseBasicParsing 'http://127.0.0.1:8092/WebsiteQuanLyDeTai/tests/password_support/environment.php' -TimeoutSec 2; if($response.Content.Trim() -eq 'qldt_password_test'){break} } catch { Start-Sleep -Milliseconds 100 }
    }
    & node tests/password_support/http.mjs
    if($LASTEXITCODE -ne 0){throw 'Password support HTTP tests failed'}
    if($Browser) {
        if(Get-NetTCPConnection -State Listen -LocalPort 9225 -ErrorAction SilentlyContinue){throw 'Port 9225 in use'}
        $edge=Start-Process -FilePath 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe' -ArgumentList @('--headless','--disable-gpu','--no-first-run','--remote-debugging-address=127.0.0.1','--remote-debugging-port=9225',"--user-data-dir=$root/storage/baseline/edge-password_support",'about:blank') -WindowStyle Hidden -PassThru
        for($attempt=0;$attempt -lt 30;$attempt++){try{$null=Invoke-WebRequest -UseBasicParsing http://127.0.0.1:9225/json/version -TimeoutSec 1;break}catch{Start-Sleep -Milliseconds 100}}
        & node tests/password_support/browser.mjs
        if($LASTEXITCODE -ne 0){throw 'Password support browser checks failed'}
    }
} finally {
    $env:LOCAL_DB_NAME=$previousDb; $env:PASSWORD_SUPPORT_TEST_MODE=$previousMode
    if($server -and !$server.HasExited){Stop-Process -Id $server.Id -ErrorAction SilentlyContinue}
    if($edge -and !$edge.HasExited){Stop-Process -Id $edge.Id -ErrorAction SilentlyContinue}
}
