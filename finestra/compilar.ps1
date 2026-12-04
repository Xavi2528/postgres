# Compila fleca360 Finestra (fleca360.py) amb PyInstaller (04/12/2026).
#  - 64 bits: amb el Python normal → erpweb/descarregues/fleca360.exe (el que dona l'Oficina) i una còpia a C:\fleca360\fleca36064.exe
#  - 32 bits: amb el Python de 32 bits (Python312-32) → C:\fleca360\fleca36032.exe (l'usuari, 04/12/2026: «hazme una version en 32 bits»)
# Cada Python necessita: pip install pywebview==6.2.1 pythonnet==3.2.1 pyinstaller
# Ús: .\compilar.ps1            → les dues
#     .\compilar.ps1 -Nomes 64  → només la de 64 (o 32)
param([string]$Nomes = '')
$ErrorActionPreference = 'Continue'   # PyInstaller escriu els avisos per stderr: amb 'Stop' el PowerShell 5.1 s'aturaria
$arrel = Split-Path $PSScriptRoot -Parent
$desc = Join-Path $arrel 'erpweb\descarregues'
$versions = @(
    @{ bits = '64'; py = "$env:LOCALAPPDATA\Programs\Python\Python312\python.exe" },
    @{ bits = '32'; py = "$env:LOCALAPPDATA\Programs\Python\Python312-32\python.exe" }
)
foreach ($v in $versions) {
    if ($Nomes -and $Nomes -ne $v.bits) { continue }
    $nom = 'fleca360' + $v.bits
    $tmp = Join-Path $env:TEMP "fleca360-finestra-build$($v.bits)"
    & $v.py -m PyInstaller --noconfirm --clean --onefile --noconsole --name $nom `
        --icon (Join-Path $arrel 'escriptori\fleca360.ico') `
        --distpath $arrel --workpath $tmp --specpath $tmp (Join-Path $PSScriptRoot 'fleca360.py')
    if ($LASTEXITCODE -ne 0) { throw "No s'ha pogut compilar la de $($v.bits) bits." }
    if ($v.bits -eq '64') { Copy-Item (Join-Path $arrel "$nom.exe") (Join-Path $desc 'fleca360.exe') -Force }
    # 1.8: la de 32 bits també a la web (www.laweb.com/install la dona amb el domini al nom)
    if ($v.bits -eq '32') { Copy-Item (Join-Path $arrel "$nom.exe") (Join-Path $desc 'fleca36032.exe') -Force }
}
Get-Item (Join-Path $arrel 'fleca3603?.exe'), (Join-Path $arrel 'fleca36064.exe'), (Join-Path $desc 'fleca360.exe') -ErrorAction SilentlyContinue | Select-Object FullName, Length, LastWriteTime
