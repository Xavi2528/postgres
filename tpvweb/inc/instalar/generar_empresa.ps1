<#
  generar_empresa.ps1 — Base de EMPRESA para tpvweb (una base para todas las tiendas, con vistas por tienda).

  A partir de inc\instalar\estructura.sql (las tablas de una tienda) genera:
    empresa_tablas.sql  -> se ejecuta en la base de la empresa (p. ej. can001):
                           cada tabla con `tienda` (y `any` si es de cada año) al principio de la clave,
                           un disparador que al guardar pone la tienda y el año de la conexión,
                           y las funciones tienda_actual() / any_actual() (leen @tienda y @any de la conexión).
    empresa_vistas.sql  -> se ejecuta en la base de vistas de la empresa (p. ej. can001_tpv), la que usa tpvweb:
                           una vista con el mismo nombre por tabla, sin `tienda`/`any`, que solo deja ver y tocar
                           las filas de la tienda (y año) de la conexión.
  tpvweb, al conectar, hace:  SET @tienda = <código de tienda>;  y  SET @any = <año de trabajo, t52acc.em_any>.

  Uso:  .\generar_empresa.ps1 -Facwin C:\facwin\1\CENTRAL\60\2026
        Sin -Base/-Vistas, los archivos llevan {BASE} y {VISTAS}: los rellena multi.php al pulsar "Preparar la base de la empresa".
        -Base can001 -Vistas can001_tpv: con los nombres puestos (para ejecutarlos a mano en phpMyAdmin).
        -Facwin: carpeta con tablas de tienda de FACWIN; sus columnas que no tenga tpvweb se añaden (para los datos de la central).
  Volver a ejecutarlo cada vez que cambie estructura.sql (y subir los dos .sql generados con el resto del programa).
#>
param(
  [string]$Base = '{BASE}',
  [string]$Vistas = '{VISTAS}',
  [string]$Facwin,
  [string]$Salida = $PSScriptRoot
)
$ErrorActionPreference = 'Stop'
foreach ($n in $Base, $Vistas) { if ($n -notmatch '^(\w{1,64}|\{BASE\}|\{VISTAS\})$') { throw 'Nombres de base: solo letras, números y _' } }

# Tablas de cada AÑO (la numeración de Z, tickets... vuelve a empezar cada año): clave tienda + any + la suya.
$DE_ANY = @(Get-Content (Join-Path $PSScriptRoot 'tablas_de_any.txt') | Where-Object { $_ -match '^\w' } | ForEach-Object { $_.Trim().ToLower() })
# El resto es de la tienda para todos los años (maestros, configuración, créditos, terminales...): clave tienda + la suya.

$sql = [IO.File]::ReadAllText((Join-Path $PSScriptRoot 'estructura.sql'), [Text.Encoding]::UTF8)
$tablas = [ordered]@{}   # nombre -> @{ cols = [ordered] nombre->definición ; pk = @() }
foreach ($m in [regex]::Matches($sql, '(?is)CREATE TABLE (?:IF NOT EXISTS )?`(\w+)`\s*\((.*?)\)\s*ENGINE')) {
  $n = $m.Groups[1].Value.ToLower(); $t = @{ cols = [ordered]@{}; pk = @() }
  foreach ($l in ($m.Groups[2].Value -split "`n")) {
    $l = $l.Trim().TrimEnd(',')
    # clave al final de una línea de columnas («..., PRIMARY KEY (`em_cod`)», p. ej. t51emp): se separa para ponerle tienda delante
    if ($l -match '^(`.+?),\s*PRIMARY KEY\s*\(([^)]*)\)$') { $t.pk = @($Matches[2] -split ',' | % { $_.Trim(' ','`').ToLower() }); $l = $Matches[1] }
    if ($l -match '^PRIMARY KEY\s*\((.*)\)') { $t.pk = @($Matches[1] -split ',' | % { $_.Trim(' ','`').ToLower() }); continue }
    if ($l -match '^`(\w+)`\s+(.+)$') { $t.cols[$Matches[1].ToLower()] = $Matches[2] }
  }
  $tablas[$n] = $t
}
foreach ($m in [regex]::Matches($sql, '(?is)ALTER TABLE `(\w+)`\s*ADD PRIMARY KEY \(([^)]*)\)')) {
  $n = $m.Groups[1].Value.ToLower(); if ($tablas.Contains($n)) { $tablas[$n].pk = @($m.Groups[2].Value -split ',' | % { $_.Trim(' ','`').ToLower() }) }
}

# Columnas de FACWIN que no tiene tpvweb (para poder cargar lo recibido por la central)
$extra = @{}
if ($Facwin) {
  $conv = Join-Path (Split-Path (Split-Path (Split-Path $PSScriptRoot))) 'erpweb\herramientas\paradox2mariadb.ps1'
  $null = & $conv -Carpeta $Facwin -Tablas 'T80ALM' -Estructura "$env:TEMP\_e.sql" -Datos "$env:TEMP\_d.sql"; Remove-Item "$env:TEMP\_e.sql","$env:TEMP\_d.sql" -ErrorAction SilentlyContinue
  $lector = ([AppDomain]::CurrentDomain.GetAssemblies() | % { $_.GetTypes() } | ? { $_.FullName -match '^PxV\d+\.Lector$' } | Sort-Object FullName -Descending | Select-Object -First 1)
  foreach ($f in Get-ChildItem $Facwin -Filter *.db) {
    $n = $f.BaseName.ToLower(); if (-not $tablas.Contains($n)) { continue }
    $px = $lector::Leer($f.FullName, $null)
    foreach ($c in $px.Campos) {
      $cn = $c.Nombre.ToLower(); if ($tablas[$n].cols.Contains($cn)) { continue }
      $tipo = switch ($c.Tipo) { 'A' { "varchar($($c.Tam))" } 'D' { 'date' } 'T' { 'time' } 'S' { 'smallint(6)' } 'I' { 'int(11)' } 'L' { 'tinyint(1)' } default { 'double' } }
      $tablas[$n].cols[$cn] = "$tipo DEFAULT NULL"; if (-not $extra[$n]) { $extra[$n] = @() }; $extra[$n] += $cn
    }
  }
}

$utf8 = New-Object Text.UTF8Encoding $false
$cab = "-- Generado por generar_empresa.ps1 el $(Get-Date -Format 'dd/MM/yyyy HH:mm') desde inc/instalar/estructura.sql`n"

# ---------- empresa_tablas.sql ----------
$t = New-Object Text.StringBuilder
[void]$t.Append($cab + "-- Ejecutar en la base de la EMPRESA ($Base). No borra nada: crea lo que falte.`n`n")
[void]$t.Append("CREATE FUNCTION IF NOT EXISTS ``tienda_actual``() RETURNS SMALLINT NOT DETERMINISTIC NO SQL RETURN @tienda;`n")
[void]$t.Append("CREATE FUNCTION IF NOT EXISTS ``any_actual``() RETURNS SMALLINT NOT DETERMINISTIC NO SQL RETURN @any;`n`n")
foreach ($n in $tablas.Keys) {
  $tb = $tablas[$n]; $anual = $DE_ANY -contains $n
  $pre = @('tienda') + $(if ($anual) { @('any') } else { @() })
  $lin = @('  `tienda` smallint(6) NOT NULL DEFAULT 0')
  if ($anual) { $lin += '  `any` smallint(6) NOT NULL DEFAULT 0' }
  foreach ($c in $tb.cols.Keys) { $lin += "  ``$c`` $($tb.cols[$c])" }
  if ($tb.pk.Count) { $lin += '  PRIMARY KEY (' + ((@($pre) + @($tb.pk) | % { "``$_``" }) -join ', ') + ')' }
  else { $lin += '  KEY `tienda` (' + (($pre | % { "``$_``" }) -join ', ') + ')' }
  $nota = $(if ($anual) { 'de cada tienda y año' } else { 'de cada tienda' }) + $(if ($extra[$n]) { '; columnas de FACWIN: ' + ($extra[$n] -join ', ') } else { '' })
  [void]$t.Append("-- $n ($nota)`nCREATE TABLE IF NOT EXISTS ``$n`` (`n" + ($lin -join ",`n") + "`n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;`n")
  $set = 'SET NEW.`tienda` = IF(NEW.`tienda` = 0, @tienda, NEW.`tienda`)' + $(if ($anual) { ', NEW.`any` = IF(NEW.`any` = 0, @any, NEW.`any`)' } else { '' })
  [void]$t.Append("DROP TRIGGER IF EXISTS ``${n}_tienda``;`nCREATE TRIGGER ``${n}_tienda`` BEFORE INSERT ON ``$n`` FOR EACH ROW $set;`n`n")
}
[IO.File]::WriteAllText((Join-Path $Salida 'empresa_tablas.sql'), $t.ToString(), $utf8)

# ---------- empresa_vistas.sql ----------
$v = New-Object Text.StringBuilder
[void]$v.Append($cab + "-- Ejecutar en la base de VISTAS de la empresa ($Vistas), la que usa tpvweb. Sus tablas están en ``$Base``.`n`n")
foreach ($n in $tablas.Keys) {
  $anual = $DE_ANY -contains $n
  $cols = ($tablas[$n].cols.Keys | % { "``$_``" }) -join ', '
  $w = "``tienda`` = ``$Base``.tienda_actual()" + $(if ($anual) { " AND ``any`` = ``$Base``.any_actual()" } else { '' })
  [void]$v.Append("CREATE OR REPLACE SQL SECURITY DEFINER VIEW ``$n`` AS SELECT $cols FROM ``$Base``.``$n`` WHERE $w;`n")
}
[IO.File]::WriteAllText((Join-Path $Salida 'empresa_vistas.sql'), $v.ToString(), $utf8)

"tablas: $($tablas.Count)  (de cada año: $(@($tablas.Keys | ? { $DE_ANY -contains $_ }).Count))"
"sin clave primaria (llevan índice tienda): " + ((@($tablas.Keys | ? { $tablas[$_].pk.Count -eq 0 })) -join ', ')
"columnas añadidas de FACWIN: " + (($extra.Keys | Sort-Object | % { "$_(" + ($extra[$_] -join ',') + ")" }) -join ' ')
"de cada año sin tabla en estructura.sql: " + (($DE_ANY | ? { -not $tablas.Contains($_) }) -join ', ')
