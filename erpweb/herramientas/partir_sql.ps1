<#
  partir_sql.ps1 — Parte un .sql generado (p. ej. 12_tiendas_datos.sql, 466 MB) en trozos que phpMyAdmin acepte, y los comprime.
  Corta solo al empezar un bloque («-- TABLA (tienda X, any Y)»), así cada trozo lleva bloques enteros (DELETE + INSERT).
  Uso:  .\herramientas\partir_sql.ps1 -Sql C:\fac\carga_real\e1\12_tiendas_datos.sql            (trozos de 40 MB)
        .\herramientas\partir_sql.ps1 -Sql ... -MaxMB 20
  Sale: 12_tiendas_datos_01.sql.zip, _02... en la misma carpeta (importar en orden). Sin -Zip:$false deja los .sql.
#>
param([Parameter(Mandatory)][string]$Sql, [int]$MaxMB = 40, [bool]$Zip = $true)
$ErrorActionPreference = 'Stop'
$utf8 = New-Object Text.UTF8Encoding $false
$base = [IO.Path]::Combine((Split-Path $Sql), [IO.Path]::GetFileNameWithoutExtension($Sql))
$cap = "-- Trozo {0} de $([IO.Path]::GetFileName($Sql)) (partir_sql.ps1, $(Get-Date -Format 'dd/MM/yyyy HH:mm'))`nSET NAMES utf8mb4;`n`n"
$max = [long]$MaxMB * 1MB
$n = 0; $w = $null; $mida = 0L; $sortides = @()
function Obrir-Tros {
  $script:n++; if ($script:w) { $script:w.Close() }
  $f = '{0}_{1:D2}.sql' -f $base, $script:n; $script:sortides += $f
  $script:w = New-Object IO.StreamWriter($f, $false, $utf8); $script:w.NewLine = "`n"
  $script:w.Write(($cap -f $script:n)); $script:mida = 0L
}
$r = New-Object IO.StreamReader($Sql, [Text.Encoding]::UTF8)
Obrir-Tros
while ($null -ne ($l = $r.ReadLine())) {
  if ($l -match '^-- Generado' -or $l -eq 'SET NAMES utf8mb4;') { continue }
  if ($l -match '^-- \S' -and $mida -ge $max) { Obrir-Tros }      # nuevo bloque y el trozo ya está lleno
  $w.WriteLine($l); $mida += $l.Length + 1
}
$r.Close(); $w.Close()
foreach ($f in $sortides) {
  if ($Zip) { $z = "$f.zip"; if (Test-Path $z) { Remove-Item $z }; Compress-Archive -Path $f -DestinationPath $z; Remove-Item $f
    '{0}  {1:N1} MB' -f [IO.Path]::GetFileName($z), ((Get-Item $z).Length / 1MB) }
  else { '{0}  {1:N1} MB' -f [IO.Path]::GetFileName($f), ((Get-Item $f).Length / 1MB) }
}
