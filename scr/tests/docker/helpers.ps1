function Invoke-QldtTestSql($Database, $Query) {
    if($Database -notin @('qldt_security_test','qldt_follow_test','qldt_modes_test')){throw 'Unapproved fixture database'}
    $oldEncoding=$OutputEncoding
    $OutputEncoding=New-Object Text.UTF8Encoding($false)
    try {
        $result=$Query | & docker exec -i qldt-restore-validation-20261130-test-db-1 mariadb -uroot --default-character-set=utf8mb4 --batch --skip-column-names $Database
        if($LASTEXITCODE -ne 0){throw 'Isolated test SQL failed'}
        return ($result -join "`n")
    } finally {$OutputEncoding=$oldEncoding}
}
