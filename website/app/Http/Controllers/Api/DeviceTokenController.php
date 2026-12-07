Get-ChildItem .\app,.\routes -Recurse -File -Filter *.php |
    Select-String -Pattern 'request_id|requested_at|level_sampah|status_saluran|capture|raidas:sinkron' |
    Select-Object Path, LineNumber, Line