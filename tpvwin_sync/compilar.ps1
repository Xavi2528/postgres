# Compila conexion_fleca360 (abans fleca360 TPVWIN) amb el csc del .NET Framework 4.8 que porta el Windows (no cal instal·lar res).
# Deixa l'exe a erpweb/descarregues/ (l'Oficina el dona per descarregar a Botigues TPV › Connexió tpvwin).
$ErrorActionPreference = 'Stop'
$fw = 'C:\Windows\Microsoft.NET\Framework64\v4.0.30319'
$surt = Join-Path $PSScriptRoot '..\erpweb\descarregues'
New-Item -ItemType Directory -Force $surt | Out-Null
$refs = @("$fw\System.dll", "$fw\System.Core.dll", "$fw\System.Drawing.dll", "$fw\System.Windows.Forms.dll", "$fw\System.Web.Extensions.dll") | ForEach-Object { "/r:`"$_`"" }
& "$fw\csc.exe" /nologo /target:winexe /optimize+ /codepage:65001 "/out:$surt\conexion_fleca360.exe" $refs (Join-Path $PSScriptRoot 'TpvwinSync.cs')
if ($LASTEXITCODE -ne 0) { throw "No s'ha pogut compilar." }
Get-Item "$surt\conexion_fleca360.exe" | Select-Object Name, Length, LastWriteTime
