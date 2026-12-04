# Compila conexion_fleca360 (abans fleca360 TPVWIN) amb el csc del .NET Framework 4.8 que porta el Windows (no cal instal·lar res).
# Deixa l'exe a erpweb/descarregues/ (l'Oficina el dona per descarregar a Botigues TPV › Connexió tpvwin).
$ErrorActionPreference = 'Stop'
$fw = 'C:\Windows\Microsoft.NET\Framework64\v4.0.30319'
$surt = Join-Path $PSScriptRoot '..\erpweb\descarregues'
New-Item -ItemType Directory -Force $surt | Out-Null
$refs = @("$fw\System.dll", "$fw\System.Core.dll", "$fw\System.Drawing.dll", "$fw\System.Windows.Forms.dll", "$fw\System.Web.Extensions.dll") | ForEach-Object { "/r:`"$_`"" }
& "$fw\csc.exe" /nologo /target:winexe /optimize+ /codepage:65001 "/out:$surt\conexion_fleca360.exe" $refs (Join-Path $PSScriptRoot 'TpvwinSync.cs')
if ($LASTEXITCODE -ne 0) { throw "No s'ha pogut compilar." }
# 04/12/2026 (l'usuari, ordinador de 32 bits): també una de 32 bits (x86) i una de 64 bits (x64) a C:\fleca360, per copiar-les a mà
$arrel = Split-Path $PSScriptRoot -Parent
foreach ($v in @(@{ b = '32'; fw = 'C:\Windows\Microsoft.NET\Framework\v4.0.30319'; p = 'x86' }, @{ b = '64'; fw = $fw; p = 'x64' })) {
    $r = @("System.dll", "System.Core.dll", "System.Drawing.dll", "System.Windows.Forms.dll", "System.Web.Extensions.dll") | ForEach-Object { "/r:`"$($v.fw)\$_`"" }
    & "$($v.fw)\csc.exe" /nologo /target:winexe /optimize+ /codepage:65001 "/platform:$($v.p)" "/out:$arrel\conexion_fleca360$($v.b).exe" $r (Join-Path $PSScriptRoot 'TpvwinSync.cs')
    if ($LASTEXITCODE -ne 0) { throw "No s'ha pogut compilar la de $($v.b) bits." }
}
Get-Item "$surt\conexion_fleca360.exe", "$arrel\conexion_fleca36032.exe", "$arrel\conexion_fleca36064.exe" | Select-Object FullName, Length, LastWriteTime
