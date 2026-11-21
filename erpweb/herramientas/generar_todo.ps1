<#
  generar_todo.ps1 — Vuelve a generar todos los SQL del ERP desde las tablas Paradox de FACWIN (solo las lee).
  Uso:  .\herramientas\generar_todo.ps1                       (empresa 1, carpeta C:\facwin\1, años 2024 y 2026)
        .\herramientas\generar_todo.ps1 -Empresa C:\facwin\2 -Anys 2026 -Salida C:\fleca360\erpweb\sql_emp2

  Archivos (importar en este orden):
    01_maestros_estructura.sql / 02_maestros_datos.sql      maestros, del último año
    03_anuales_estructura.sql  / 04_anuales_datos_<año>.sql  tablas de cada año juntas, con columna `any`
    05_comunes_estructura.sql  / 06_comunes_datos.sql        tablas que FACWIN guarda en la carpeta de la empresa
    07_globales_estructura.sql / 08_globales_datos.sql       tablas de C:\facwin comunes a todas las empresas
    09_numeradas_estructura.sql / 10_numeradas_datos.sql     T15CP1..7, T15GP1..7, GTIPOIMP1..23 unidas con columna `num`
    11_tiendas_estructura.sql  / 12_tiendas_datos.sql        lo recibido de cada tienda (CENTRAL\<tienda>\<año>), con `tienda` y `any`
#>
param(
  [string]$Empresa = 'C:\facwin\1',
  [int[]]$Anys = @(2024, 2026),
  [int[]]$Tiendas = @(),          # tiendas de CENTRAL que se pasan (vacío = todas); solo los años de -Anys
  [string]$Salida = (Join-Path (Split-Path $PSScriptRoot) 'sql')
)
$ErrorActionPreference = 'Stop'
$conv = Join-Path $PSScriptRoot 'paradox2mariadb.ps1'
New-Item -ItemType Directory -Force $Salida | Out-Null
$ultimo = ($Anys | Measure-Object -Maximum).Maximum
$carpetaAny = { param($a) Join-Path $Empresa $a }

# Maestros: del último año (lo que no está en el último año se borró a propósito)
$maestros = @(
  # clientes, artículos, proveedores
  'CLIENTS','CLIGRU','CLIETI','CLIPLAN','GCLIEN','GCLIVEN','ARTICLES','ARTPREU','ARTCLI','ARTNOMT','ARTCOSTE','ARTESP',
  'ARTGANA','ARTCONF','GART','GPROD','GTIPO','GFAB','GMED','GFORM','TIVA','ALMACEN','PROVEED','ARTPROV','FPAGO','BANCO',
  'GSERIE','GRUTA','REPRES','PLANALB','GFACT','VEHICULO','REPARTE',
  # contabilidad: asientos predefinidos, centros, departamentos, proyectos, secciones, conceptos, divisas, activos
  'PREDE','PREDELIN','GCENTRO','GDEPAR','GPROYE','GSECCIO','GCONCE','GDIVISA','ACTIVA',
  # tipos de jornada (la versión del año tiene un campo más que la de la carpeta de la empresa)
  'GJORNADA'
)
# Una tabla para todos los años, con columna `any` (la numeración vuelve a empezar cada año)
$anuales = @(
  'ALBCAB','ALBLIN','FACCABC','FACLIN','ALBPAG','CARGOS','ALBMI',          # ventas
  'ALBMC','ALBML','ALBMLP','ALBMPED','FACMC','FACML',                      # compras
  'DIARIO','SALDOS','SUBCTA','INVENTARIO',                                 # contabilidad e inventario
  'JORNADAP'                                                               # jornadas de personal
)
# Tablas que FACWIN ya guarda en la carpeta de la empresa, fuera de los años
$comunes  = @(
  'FACREC','FACREM','LOTES','ALBPLANC','ALBPLANL',                         # recibos, remesas, lotes, plantillas
  'ARTST',                                                                 # stock por artículo, almacén y lote
  'FORCAB','FORLIN','FORDES','FORDOC',                                     # producción: fórmulas
  'GODEP','GOLINTAR','GOPANT','GOTAREA','HORCAB','HORLIN',                 # producción: tareas y horarios
  'TRABAJO','JORNADA','HUELLA',                                            # personal
  # configuración de las tiendas que lleva la central
  'CLITPV',                                                                # clientes de tienda (cli_tie = tienda)
  'T49TEN','T49EMP','T49SUB','T49TAR','T13TEN','T15PANT',
  'T50CLAC','T52MAIL','T54INT','T61APC','T61APC1','T61DEP','T90MEN'
)
# Copias de la central de tablas de configuración que tpvweb también tiene (con la columna tienda):
# para no chocar con ellas en la base de empresa se llaman cen_<tabla>.
#  [tabla, carpeta]: también los maestros de artículo del TPV que FACWIN guarda en el año (alérgenos, códigos de barras,
#  compuestos, grupos de caja) y la descripción de los alérgenos (C:\facwin).
$centralConfig = @(
  @('T15CONF', $Empresa), @('T33PAN', $Empresa), @('T49TURNO', $Empresa), @('T11PROM', $Empresa),
  @('T11ALERG', (& $carpetaAny $ultimo)), @('T11ARTB', (& $carpetaAny $ultimo)), @('T11ARTM', (& $carpetaAny $ultimo)), @('T32CAI', (& $carpetaAny $ultimo)),
  @('T52ALERG', (Split-Path $Empresa))
)
# Tablas de tpvweb (la base de empresa las crea con tpvweb/inc/instalar/empresa_tablas.sql) y cuáles son de cada año
$instalarTpv = Join-Path (Split-Path (Split-Path $PSScriptRoot)) 'tpvweb\inc\instalar'
$tablasTpv = @([regex]::Matches([IO.File]::ReadAllText((Join-Path $instalarTpv 'estructura.sql')), 'CREATE TABLE (?:IF NOT EXISTS )?`(\w+)`') | ForEach-Object { $_.Groups[1].Value.ToLower() })
$deAny = @(Get-Content (Join-Path $instalarTpv 'tablas_de_any.txt') | Where-Object { $_ -match '^\w' } | ForEach-Object { $_.Trim().ToLower() })
# Tablas numeradas (misma estructura repetida): se unen en una con columna `num` (sin número = 0)
$numeradas = @(
  @{ base = 'T15CP';    carpeta = $Empresa },                              # pantallas de caja por tipo de terminal
  @{ base = 'T15GP';    carpeta = $Empresa },
  @{ base = 'GTIPOIMP'; carpeta = (& $carpetaAny $ultimo) }                # tipos de impreso
)
# Tablas de C:\facwin comunes a todas las empresas
#  EMPRESA: ficha de cada empresa y año (EM_COD + EM_ANY): datos, decimales, periodo contable, copias, TPV...
#  GIMPRES: formatos de impresión. AVISOT/AVISOG: agenda telefónica (G_TIP 1 = cliente, 2 = proveedor; G_EMP = empresa)
$globales = 'BALANCE','BTITULO','BDIARIO','EMPRESA','GIMPRES','AVISOT','AVISOG'

# Quitar archivos de una versión anterior con otros nombres
Remove-Item (Join-Path $Salida '03_ventas_*'),(Join-Path $Salida '04_ventas_*'),(Join-Path $Salida '05_ventas_*'),(Join-Path $Salida '06_ventas_*') -ErrorAction SilentlyContinue

$res = @()
$res += & $conv -Carpeta (& $carpetaAny $ultimo) -Tablas $maestros -Estructura "$Salida\01_maestros_estructura.sql" -Datos "$Salida\02_maestros_datos.sql"
foreach ($a in $Anys) {
  $otros = @($Anys | Where-Object { $_ -ne $a } | ForEach-Object { & $carpetaAny $_ })
  if ($a -eq $ultimo) {
    $res += & $conv -Carpeta (& $carpetaAny $a) -Tablas $anuales -Any $a -TambienDe $otros -Estructura "$Salida\03_anuales_estructura.sql" -Datos "$Salida\04_anuales_datos_$a.sql"
  } else {
    $res += & $conv -Carpeta (& $carpetaAny $a) -Tablas $anuales -Any $a -TambienDe $otros -SinEstructura -Datos "$Salida\04_anuales_datos_$a.sql"
  }
}
$res += & $conv -Carpeta $Empresa -Tablas $comunes -Estructura "$Salida\05_comunes_estructura.sql" -Datos "$Salida\06_comunes_datos.sql"
$res += & $conv -Carpeta (Split-Path $Empresa) -Tablas $globales -Estructura "$Salida\07_globales_estructura.sql" -Datos "$Salida\08_globales_datos.sql"

# Junta varios archivos generados en uno (quitando las líneas de cabecera repetidas)
$utf8 = New-Object Text.UTF8Encoding $false
function Juntar([string[]]$partes, [string]$destino) {
  $sb = New-Object Text.StringBuilder
  [void]$sb.Append("-- Generado por generar_todo.ps1 el $(Get-Date -Format 'dd/MM/yyyy HH:mm')`nSET NAMES utf8mb4;`n`n")
  foreach ($p in $partes) { if (Test-Path $p) { foreach ($l in [IO.File]::ReadAllLines($p, [Text.Encoding]::UTF8)) { if ($l -notmatch '^-- Generado' -and $l -notmatch '^SET NAMES') { [void]$sb.Append($l + "`n") } }; Remove-Item $p } }
  [IO.File]::WriteAllText($destino, $sb.ToString(), $utf8)
}
# Añade al final de un archivo generado el contenido de otro (sin su cabecera) y borra el segundo
function Anadir([string]$parte, [string]$destino) {
  $l = [IO.File]::ReadAllLines($parte, [Text.Encoding]::UTF8) | Where-Object { $_ -notmatch '^-- Generado' -and $_ -notmatch '^SET NAMES' }
  [IO.File]::AppendAllText($destino, ($l -join "`n") + "`n", $utf8); Remove-Item $parte
}

# Copias de la central de la configuración de tiendas: cen_t15conf, cen_t33pan... (al final de 05/06)
foreach ($cc in $centralConfig) {
  $res += & $conv -Carpeta $cc[1] -Tablas $cc[0] -Destino "cen_$($cc[0])" -Estructura "$Salida\_c_e.sql" -Datos "$Salida\_c_d.sql"
  Anadir "$Salida\_c_e.sql" "$Salida\05_comunes_estructura.sql"; Anadir "$Salida\_c_d.sql" "$Salida\06_comunes_datos.sql"
}

# Numeradas: T15CP, T15CP1..7 -> t15cp (num 0..7)
$estN = @(); $datN = @()
foreach ($n in $numeradas) {
  $fuentes = Get-ChildItem $n.carpeta -File -Filter "$($n.base)*.db" | Where-Object { $_.BaseName -match "^$($n.base)(\d*)$" } | Sort-Object { [int]("0" + ($_.BaseName -replace "^$($n.base)", '')) }
  $primera = $true
  foreach ($fu in $fuentes) {
    $num = [int]("0" + ($fu.BaseName -replace "^$($n.base)", ''))
    $e = "$Salida\_n_e_$($n.base).sql"; $d = "$Salida\_n_d_$($fu.BaseName).sql"
    $otras = @($fuentes | Where-Object { $_.FullName -ne $fu.FullName } | ForEach-Object { $_.DirectoryName } | Select-Object -Unique)
    if ($primera) { $res += & $conv -Carpeta $n.carpeta -Tablas $fu.BaseName -Num $num -Destino $n.base -Estructura $e -Datos $d; $estN += $e; $primera = $false }
    else          { $res += & $conv -Carpeta $n.carpeta -Tablas $fu.BaseName -Num $num -Destino $n.base -SinEstructura -Datos $d }
    $datN += $d
  }
}
Juntar $estN "$Salida\09_numeradas_estructura.sql"; Juntar $datN "$Salida\10_numeradas_datos.sql"

# Tiendas: CENTRAL\<tienda>\<año> -> las tablas de tpvweb de la base de empresa (columna `tienda`, y `any` si es de cada año).
# Las que tiene tpvweb no llevan estructura aquí: la pone tpvweb/inc/instalar/empresa_tablas.sql (importar ANTES que 12).
# Las que solo tiene FACWIN (t61apc2, t90menl...) se crean aquí con `tienda` y `any`.
$central = Join-Path $Empresa 'CENTRAL'; $estT = @(); $datT = @(); $hecha = @{}
foreach ($dt in (Get-ChildItem $central -Directory -ErrorAction SilentlyContinue | Where-Object { $_.Name -match '^\d+$' -and (-not $Tiendas -or $Tiendas -contains [int]$_.Name) })) {
  foreach ($da in (Get-ChildItem $dt.FullName -Directory | Where-Object { $_.Name -match '^\d{4}$' -and $Anys -contains [int]$_.Name })) {
    $tablasT = @(Get-ChildItem $da.FullName -File -Filter *.db | ForEach-Object { $_.BaseName.ToUpper() })
    foreach ($tt in $tablasT) {
      $d = "$Salida\_t_d_$($dt.Name)_$($da.Name)_$tt.sql"; $low = $tt.ToLower()
      if ($tablasTpv -contains $low) {
        $anyT = if ($deAny -contains $low) { [int]$da.Name } else { 0 }
        $res += & $conv -Carpeta $da.FullName -Tablas $tt -Tienda ([int]$dt.Name) -Any $anyT -SinEstructura -Datos $d
      }
      elseif (-not $hecha[$tt]) { $e = "$Salida\_t_e_$tt.sql"; $res += & $conv -Carpeta $da.FullName -Tablas $tt -Tienda ([int]$dt.Name) -Any ([int]$da.Name) -Estructura $e -Datos $d; $estT += $e; $hecha[$tt] = 1 }
      else { $res += & $conv -Carpeta $da.FullName -Tablas $tt -Tienda ([int]$dt.Name) -Any ([int]$da.Name) -SinEstructura -Datos $d }
      $datT += $d
    }
  }
}
Juntar $estT "$Salida\11_tiendas_estructura.sql"; Juntar $datT "$Salida\12_tiendas_datos.sql"

# Claves de los trabajadores: la web pide 4 a 9 cifras; las de 1-3 cifras se rellenan delante (5 -> 1005, 55 -> 1055, 123 -> 1123)
[IO.File]::AppendAllText("$Salida\06_comunes_datos.sql", "`n-- Claus de menys de 4 xifres: es completen davant amb 1, 10 o 100`nUPDATE ``trabajo`` SET ``g_cla`` = CONCAT(SUBSTRING('1000', 1, 4 - CHAR_LENGTH(TRIM(``g_cla``))), TRIM(``g_cla``)) WHERE TRIM(``g_cla``) REGEXP '^[0-9]{1,3}`$';`n", $utf8)
$res
