# Compila fleca360 Impressió amb el csc del .NET Framework 4.8 que porta el Windows (no cal instal·lar res).
# Deixa l'exe a erpweb/descarregues/ (l'Oficina el dona per descarregar a Utilitats › Impressores).
$ErrorActionPreference = 'Stop'
$fw = 'C:\Windows\Microsoft.NET\Framework64\v4.0.30319'
$wm = 'C:\Windows\System32\WinMetadata'
$surt = Join-Path $PSScriptRoot '..\erpweb\descarregues'
New-Item -ItemType Directory -Force $surt | Out-Null
$refs = @("$fw\System.dll", "$fw\System.Core.dll", "$fw\System.Drawing.dll", "$fw\System.Windows.Forms.dll", "$fw\System.Web.Extensions.dll", "$fw\System.Security.dll",
          "$fw\System.Runtime.WindowsRuntime.dll", "$fw\System.Runtime.dll", "$fw\System.Threading.Tasks.dll", "$fw\System.IO.dll",
          "$wm\Windows.Foundation.winmd", "$wm\Windows.Storage.winmd", "$wm\Windows.Data.winmd", "$wm\Windows.UI.winmd") | ForEach-Object { "/r:`"$_`"" }
& "$fw\csc.exe" /nologo /target:winexe /optimize+ /codepage:65001 "/out:$surt\fleca360-impressio.exe" $refs (Join-Path $PSScriptRoot 'Impressio.cs') (Join-Path $PSScriptRoot 'CashDro.cs')
if ($LASTEXITCODE -ne 0) { throw "No s'ha pogut compilar." }
Get-Item "$surt\fleca360-impressio.exe" | Select-Object Name, Length, LastWriteTime
