# Compila «Prova datàfon» (prova_datafon.py) a 32 i 64 bits → C:\fleca360\Programes (14/12/2026).
$ErrorActionPreference = 'Continue'
$arrel = Split-Path $PSScriptRoot -Parent
$sort = Join-Path $arrel 'Programes'
New-Item -ItemType Directory -Force $sort | Out-Null
foreach ($v in @(@{ bits = '32'; py = "$env:LOCALAPPDATA\Programs\Python\Python312-32\python.exe" }, @{ bits = '64'; py = "$env:LOCALAPPDATA\Programs\Python\Python312\python.exe" })) {
    $nom = 'Prova datafon ' + $v.bits + ' bits'
    $tmp = Join-Path $env:TEMP "prova-datafon-build$($v.bits)"
    & $v.py -m PyInstaller --noconfirm --clean --onefile --noconsole --name $nom `
        --icon (Join-Path $arrel 'escriptori\fleca360.ico') --paths $PSScriptRoot `
        --distpath $sort --workpath $tmp --specpath $tmp (Join-Path $PSScriptRoot 'prova_datafon.py')
    if ($LASTEXITCODE -ne 0) { throw "No s'ha pogut compilar la de $($v.bits) bits." }
}
Get-ChildItem $sort -Filter 'Prova datafon*.exe' | Select-Object Name, Length, LastWriteTime
