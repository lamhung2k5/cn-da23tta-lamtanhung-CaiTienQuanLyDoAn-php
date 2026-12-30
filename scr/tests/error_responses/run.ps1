param([switch]$ReuseTestDatabase,[switch]$Browser)
$ErrorActionPreference='Stop'
$root=Split-Path (Split-Path $PSScriptRoot -Parent) -Parent
Set-Location -LiteralPath $root
if(Get-NetTCPConnection -State Listen -LocalPort 8094 -ErrorAction SilentlyContinue){throw 'Port 8094 in use'}
if(!$ReuseTestDatabase) {
    & E:/xampp/php/php.exe tests/account_ui/prepare.php
    if($LASTEXITCODE -ne 0){throw 'Account UI fixtures failed; existing test DB is never overwritten'}
}
New-Item -ItemType Directory -Force storage/baseline/account-ui-sessions | Out-Null
$previousDb=$env:LOCAL_DB_NAME; $previousMode=$env:ACCOUNT_UI_TEST_MODE; $server=$null; $edge=$null
try {
    $env:LOCAL_DB_NAME='qldt_account_ui_test'; $env:ACCOUNT_UI_TEST_MODE='1'
    $server=Start-Process -FilePath E:/xampp/php/php.exe -ArgumentList @('-d',"session.save_path=$root/storage/baseline/account-ui-sessions",'-S','127.0.0.1:8094','-t','E:/xampp/htdocs') -WindowStyle Hidden -PassThru -RedirectStandardOutput "$root/storage/baseline/account_ui-server.out.log" -RedirectStandardError "$root/storage/baseline/account_ui-server.err.log"
    for($attempt=0;$attempt -lt 30;$attempt++) {
        try { $response=Invoke-WebRequest -UseBasicParsing 'http://127.0.0.1:8094/WebsiteQuanLyDeTai/tests/account_ui/environment.php' -TimeoutSec 2; if($response.Content.Trim() -eq 'qldt_account_ui_test'){break} } catch { Start-Sleep -Milliseconds 100 }
    }
    & node tests/error_responses/http.mjs
    if($LASTEXITCODE -ne 0){throw 'Account UI HTTP tests failed'}
    if($Browser) {
        if(Get-NetTCPConnection -State Listen -LocalPort 9227 -ErrorAction SilentlyContinue){throw 'Port 9227 in use'}
        $edge=Start-Process -FilePath 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe' -ArgumentList @('--headless','--disable-gpu','--no-first-run','--remote-debugging-address=127.0.0.1','--remote-debugging-port=9227',"--user-data-dir=$root/storage/baseline/edge-error-responses",'about:blank') -WindowStyle Hidden -PassThru
        for($attempt=0;$attempt -lt 30;$attempt++){try{$null=Invoke-WebRequest -UseBasicParsing http://127.0.0.1:9227/json/version -TimeoutSec 1;break}catch{Start-Sleep -Milliseconds 100}}
        & node tests/error_responses/browser.mjs
        if($LASTEXITCODE -ne 0){throw 'Error response browser checks failed'}
    }
} finally {
    $env:LOCAL_DB_NAME=$previousDb; $env:ACCOUNT_UI_TEST_MODE=$previousMode
    if($server -and !$server.HasExited){Stop-Process -Id $server.Id -ErrorAction SilentlyContinue}
    if($edge -and !$edge.HasExited){Stop-Process -Id $edge.Id -ErrorAction SilentlyContinue}
}
