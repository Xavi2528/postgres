# Genera erpweb\inc\idioma_es.php a partir de Idiomas.pas de FACWIN (la tabla Ms(n) en catala i castella).
# Resultat: [ 'text en català' => 'texto en castellano', ... ]. La Oficina s'escriu en català i t() ho passa al castellà.
param([string]$Pas = 'D:\FACWIN\FUENTES\Idiomas.pas', [string]$Sortida = (Join-Path $PSScriptRoot '..\inc\idioma_es.php'))
$ErrorActionPreference = 'Stop'
$linies = [IO.File]::ReadAllLines($Pas, [Text.Encoding]::GetEncoding(1252))
$ca = @{}; $es = @{}; $bloc = $null
foreach ($l in $linies) {
    if ($l -match "idioma\s*=\s*'Catala'") { $bloc = $ca; continue }
    if ($l -match "idioma\s*=\s*'Castella'") { $bloc = $es; continue }
    if ($bloc -ne $null -and $l -match "^\s*(\d+)\s*:\s*Result\s*:=\s*'(.*)'\s*;") {
        $bloc[[int]$Matches[1]] = ($Matches[2] -replace "''", "'" -replace '´', "'").Trim()
    }
}
$vist = @{}; $sb = New-Object Text.StringBuilder
[void]$sb.AppendLine('<?php')
[void]$sb.AppendLine('// Generat per herramientas\idiomas2php.ps1 des de Idiomas.pas de FACWIN (Ms(n)). No editar a mà: afegir a idioma_es_extra.php.')
[void]$sb.AppendLine('return [')
$n = 0
foreach ($k in ($ca.Keys | Sort-Object)) {
    $c = $ca[$k]; $e = $es[$k]
    if (-not $e -or $c -eq '' -or $c -ceq $e -or $vist.ContainsKey($c)) { continue }
    $vist[$c] = 1; $n++
    $q = { param($s) "'" + ($s -replace '\\', '\\' -replace "'", "\'") + "'" }
    [void]$sb.AppendLine('    ' + (& $q $c) + ' => ' + (& $q $e) + ',')
}
[void]$sb.AppendLine('];')
[IO.File]::WriteAllText([IO.Path]::GetFullPath($Sortida), $sb.ToString(), (New-Object Text.UTF8Encoding($false)))
"$n traduccions -> $Sortida"
