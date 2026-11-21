<#
  claus_pdf.ps1 — PDF per comprovar les claus dels treballadors després de la càrrega de FACWIN.
  Fer-lo AL FINAL, el dia de la càrrega definitiva (no als assajos): llegeix `trabajo` del 06_comunes_datos.sql generat
  i mostra la clau de FACWIN i la que queda a la web (les de 1-3 xifres es completen davant amb 1, 10 o 100, com l'UPDATE
  que generar_todo.ps1 posa al final del 06).
  Ús:  .\herramientas\claus_pdf.ps1 -Sql C:\fac\carrega\06_comunes_datos.sql
  Surt: claus_treballadors.pdf a la mateixa carpeta. Conté contrasenyes: no el pugis a git i esborra'l després de comprovar.
#>
param([Parameter(Mandatory)][string]$Sql, [string]$Pdf = (Join-Path (Split-Path $Sql) 'claus_treballadors.pdf'))
$ErrorActionPreference = 'Stop'
$lines = [IO.File]::ReadAllLines($Sql, [Text.Encoding]::UTF8)
$i = 0; while (-not $lines[$i].StartsWith('INSERT INTO `trabajo`')) { $i++ }
$cols = [regex]::Matches($lines[$i], '`(\w+)`') | Select-Object -Skip 1 | ForEach-Object { $_.Groups[1].Value }
function Llegir-Tupla([string]$t) {
  $t = $t.Trim().TrimEnd(',', ';').Trim(); $t = $t.Substring(1, $t.Length - 2)
  $vals = @(); $sb = New-Object Text.StringBuilder; $q = $false; $k = 0
  while ($k -lt $t.Length) {
    $c = $t[$k]
    if ($q) {
      if ($c -eq '\') { [void]$sb.Append($t[$k + 1]); $k += 2; continue }
      if ($c -eq "'") { if ($k + 1 -lt $t.Length -and $t[$k + 1] -eq "'") { [void]$sb.Append("'"); $k += 2; continue }; $q = $false; $k++; continue }
      [void]$sb.Append($c); $k++; continue
    }
    if ($c -eq "'") { $q = $true; $k++; continue }
    if ($c -eq ',') { $vals += $sb.ToString(); [void]$sb.Clear(); $k++; continue }
    [void]$sb.Append($c); $k++
  }
  $vals += $sb.ToString(); return ,$vals
}
$rows = @()
for ($j = $i + 1; $j -lt $lines.Length; $j++) {
  $v = Llegir-Tupla $lines[$j]; $r = @{}; for ($n = 0; $n -lt $cols.Count; $n++) { $r[$cols[$n]] = $v[$n] }
  $cla = if ($r.g_cla -eq 'NULL') { '' } else { $r.g_cla.Trim() }
  $nova = $cla; $estat = ''
  if ($cla -eq '') { $estat = 'sense clau' }
  elseif ($cla -notmatch '^\d+$') { $estat = 'no és numèrica' }
  elseif ($cla.Length -lt 4) { $nova = '1000'.Substring(0, 4 - $cla.Length) + $cla; $estat = 'canviada' }
  elseif ($cla.Length -gt 9) { $estat = 'més de 9 xifres' }
  $rows += [pscustomobject]@{ cod = [int]$r.g_cod; nom = $r.g_des; actiu = ($r.g_baja -eq 'NULL' -or $r.g_baja -eq ''); caixa = $r.g_caj; ofi = $r.g_ofi; antiga = $cla; nova = $nova; estat = $estat }
  if ($lines[$j] -match ';\s*$') { break }
}
$rows = $rows | Sort-Object cod
$enc = [Net.WebUtility]
$tr = foreach ($r in $rows) {
  $cls = if ($r.estat -eq 'canviada') { ' class="c"' } elseif ($r.estat) { ' class="s"' } else { '' }
  $act = if ($r.actiu) { 'Sí' } else { 'Baixa' }; $cx = if ($r.caixa -eq '1') { 'Sí' } else { '' }; $of = if ($r.ofi -eq '1') { 'Sí' } else { '' }
  "<tr$cls><td class=n>$($r.cod)</td><td>$($enc::HtmlEncode($r.nom))</td><td>$act</td><td>$cx</td><td>$of</td><td class=n>$($r.antiga)</td><td class=n><b>$($r.nova)</b></td><td>$($r.estat)</td></tr>"
}
$nc = @($rows | Where-Object estat -eq 'canviada').Count; $ns = @($rows | Where-Object { $_.estat -and $_.estat -ne 'canviada' }).Count
$html = @"
<!doctype html><html><head><meta charset="utf-8"><title>Claus treballadors</title><style>
@page{size:A4;margin:12mm}body{font:10pt Arial,sans-serif;color:#000}h1{font-size:15pt;margin:0 0 4px}p{margin:2px 0 8px}
table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:2px 5px;text-align:left}th{background:#ddd}td.n{text-align:right;font-family:Consolas,monospace}
tr.c td{background:#fff3b0}tr.s td{background:#f6c6c6}thead{display:table-header-group}
</style></head><body>
<h1>Claus dels treballadors · càrrega FACWIN → web</h1>
<p>Generat el $(Get-Date -Format 'dd/MM/yyyy HH:mm') des de $($enc::HtmlEncode($Sql)). Les claus de menys de 4 xifres s'omplen davant amb 1, 10 o 100 (5 → 1005, 55 → 1055, 123 → 1123). Les de 4 a 9 xifres no canvien.</p>
<p><b>$nc canviades</b> (groc) · <b>$ns per revisar</b> (vermell: sense clau o no vàlida, no podran entrar fins que se'ls posi una a Treballadors) · $($rows.Count) treballadors.</p>
<p style="color:#a00"><b>Document confidencial: conté contrasenyes. Destruir-lo després de comprovar.</b></p>
<table><thead><tr><th>Codi</th><th>Nom</th><th>Actiu</th><th>Caixa</th><th>Oficina</th><th>Clau FACWIN</th><th>Clau nova</th><th>Estat</th></tr></thead><tbody>
$($tr -join "`n")
</tbody></table></body></html>
"@
$h = [IO.Path]::ChangeExtension($Pdf, '.html')
[IO.File]::WriteAllText($h, $html, (New-Object Text.UTF8Encoding $false))
$edge = @("${env:ProgramFiles(x86)}\Microsoft\Edge\Application\msedge.exe", "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe") | Where-Object { Test-Path $_ } | Select-Object -First 1
Start-Process $edge -ArgumentList '--headless', '--disable-gpu', '--no-pdf-header-footer', "--print-to-pdf=$Pdf", "file:///$($h -replace '\\','/')" -Wait
Start-Sleep 1; Remove-Item $h
"PDF: $Pdf  ($nc canviades, $ns per revisar, $($rows.Count) treballadors)"
