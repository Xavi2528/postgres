<#
  paradox2mariadb.ps1 — Pasa tablas Paradox (.db) de FACWIN a SQL de MariaDB.
  Solo LEE las tablas Paradox (lectura compartida); nunca las modifica. El lector va en C# (rápido).

  Uso:
    .\paradox2mariadb.ps1 -Carpeta C:\facwin\1\2026 -Tablas CLIENTS,ARTICLES -Estructura estructura.sql -Datos datos.sql
    -Any 2026        añade la columna `any` (año) al principio de la clave. Para tablas que se repiten cada año
                     (albaranes, facturas...): se genera la estructura una vez y los datos de cada año aparte;
                     los datos borran solo ese año antes de insertar (DELETE ... WHERE `any` = 2026).
    -Base can001     pone USE `can001`; al principio de cada archivo.
    -SinEstructura   no escribe el archivo de estructura (para el segundo año y siguientes).
    -TambienDe C:\facwin\1\2024   carpetas cuyos datos también se miran para decidir los decimales (pasar los otros años).
    -Tienda 60       añade la columna 	ienda (tablas de cada tienda, de CENTRAL\<tienda>\<año>).
    -Num 3 -Destino T15CP   une tablas numeradas (T15CP3 -> t15cp con 
um = 3).
    -SinDecimal      deja los numéricos como DOUBLE (como Paradox y tpvweb) en vez de DECIMAL.

  Tipos: A->VARCHAR, D->DATE, T->TIME, @->DATETIME, S->SMALLINT, I/+->INT, N/$->DECIMAL: 2 decimales (importes), 4 (precios, cantidades, costes, descuentos) o 6 si los datos lo piden,
         L->TINYINT(1), M/F->TEXT. Los campos binarios (B,G,O,Y) y BCD (#) no se pasan (se avisa).
  Clave: la de Paradox; si no tiene, el primer campo si no se repite; si no, `id` AUTO_INCREMENT.
  Filas con la clave vacía o repetida no se pasan (se avisa con ejemplos).
#>
param(
  [Parameter(Mandatory)][string]$Carpeta,
  [Parameter(Mandatory)][string[]]$Tablas,
  [string]$Estructura,
  [Parameter(Mandatory)][string]$Datos,
  [int]$Any = 0,
  [string]$Base,
  [switch]$SinEstructura,
  [string[]]$TambienDe,
  [int]$Tienda = 0,
  [int]$Num = -1,
  [string]$Destino,
  [switch]$SinDecimal
)
$ErrorActionPreference = 'Stop'

if (-not ('PxV4.Lector' -as [type])) {
Add-Type -Language CSharp -TypeDefinition @'
using System; using System.IO; using System.Text; using System.Collections.Generic; using System.Globalization; using System.Linq;
namespace PxV4 {
  public class Campo { public string Nombre; public char Tipo; public int Tam; public int Escala; public int Precision; }
  public class Tabla {
    public List<Campo> Campos = new List<Campo>(); public int Clave; public int Registros;
    public List<object[]> Filas = new List<object[]>(); public List<string> Avisos = new List<string>();
  }
  public static class Lector {
    static readonly Encoding CP = Encoding.GetEncoding(1252);
    static readonly Dictionary<int,char> TIPOS = new Dictionary<int,char>{{1,'A'},{2,'D'},{3,'S'},{4,'I'},{5,'$'},{6,'N'},{9,'L'},{0x0C,'M'},{0x0D,'B'},{0x0E,'F'},{0x0F,'O'},{0x10,'G'},{0x14,'T'},{0x15,'@'},{0x16,'+'},{0x17,'#'},{0x18,'Y'}};
    static byte[] LeerBytes(string ruta) { using (var fs = new FileStream(ruta, FileMode.Open, FileAccess.Read, FileShare.ReadWrite)) { var b = new byte[fs.Length]; int n = 0; while (n < b.Length) n += fs.Read(b, n, b.Length - n); return b; } }
    static long BE32(byte[] d, int o) { return ((long)d[o] << 24) | ((long)d[o+1] << 16) | ((long)d[o+2] << 8) | d[o+3]; }
    static double Dbl(byte[] d, int o) { var x = new byte[8]; Array.Copy(d, o, x, 0, 8); if ((x[0] & 0x80) != 0) x[0] ^= 0x80; else for (int i = 0; i < 8; i++) x[i] ^= 0xFF; Array.Reverse(x); return BitConverter.ToDouble(x, 0); }

    public static Tabla Leer(string ruta, string rutaMb) {
      var d = LeerBytes(ruta); var t = new Tabla();
      int rs = BitConverter.ToUInt16(d, 0), hs = BitConverter.ToUInt16(d, 2), ft = d[4], bs = d[5] * 1024;
      t.Registros = BitConverter.ToInt32(d, 6); int first = BitConverter.ToUInt16(d, 0x0E);
      int nf = BitConverter.ToUInt16(d, 0x21); t.Clave = BitConverter.ToUInt16(d, 0x23); int ver = d[0x39];
      int fi = (ver >= 5 && (ft == 0 || ft == 2 || ft == 3 || ft == 5)) ? 0x78 : 0x58;
      for (int i = 0; i < nf; i++) { char c; if (!TIPOS.TryGetValue(d[fi + 2*i], out c)) c = '?'; t.Campos.Add(new Campo{ Tipo = c, Tam = d[fi + 2*i + 1] }); }
      int p = fi + 2*nf + 4 + 4*nf + (ver >= 0x0c ? 261 : 79);
      for (int i = 0; i < nf; i++) { int e = Array.IndexOf(d, (byte)0, p); t.Campos[i].Nombre = CP.GetString(d, p, e - p); p = e + 1; }
      byte[] mb = (rutaMb != null && File.Exists(rutaMb)) ? LeerBytes(rutaMb) : null;
      var avisos = new HashSet<string>();
      int blk = first, vistos = 0;
      while (blk != 0 && vistos++ < 2000000) {
        int bo = hs + (blk - 1) * bs; int sig = BitConverter.ToUInt16(d, bo); int add = BitConverter.ToInt16(d, bo + 4);
        int n = (int)Math.Floor((double)add / rs) + 1;
        for (int j = 0; j < n; j++) {
          int o = bo + 6 + j * rs; var fila = new object[nf];
          for (int c = 0; c < nf; c++) { fila[c] = Valor(d, o, t.Campos[c], mb, avisos); o += t.Campos[c].Tam; }
          t.Filas.Add(fila);
        }
        blk = sig;
      }
      if (t.Filas.Count != t.Registros) avisos.Add("registros leídos " + t.Filas.Count + " y la cabecera dice " + t.Registros);
      t.Avisos.AddRange(avisos); return t;
    }

    static object Valor(byte[] d, int o, Campo f, byte[] mb, HashSet<string> avisos) {
      int sz = f.Tam; bool vacio = true; for (int i = 0; i < sz; i++) if (d[o+i] != 0) { vacio = false; break; }
      if (vacio) return null;
      switch (f.Tipo) {
        case 'A': { var s = CP.GetString(d, o, sz); int z = s.IndexOf('\0'); if (z >= 0) s = s.Substring(0, z); return s.TrimEnd(); }
        case 'S': return (int)(short)(((d[o] << 8) | d[o+1]) ^ 0x8000);
        case 'I': case '+': return (int)(uint)(BE32(d, o) ^ 0x80000000L);
        case 'D': { long v = BE32(d, o) ^ 0x80000000L; if (v <= 0 || v > 3652059) return null; return new DateTime(1, 1, 1).AddDays(v - 1).ToString("yyyy-MM-dd"); }
        case 'T': { long v = BE32(d, o) ^ 0x80000000L; return TimeSpan.FromMilliseconds(v).ToString(@"hh\:mm\:ss"); }
        case '@': { double ms = Dbl(d, o); return new DateTime(1, 1, 1).AddMilliseconds(ms).AddDays(-1).ToString("yyyy-MM-dd HH:mm:ss"); }
        case 'L': return (int)(d[o] & 1);
        case 'N': case '$': return Dbl(d, o);
        case 'M': case 'F': {
          int lin = sz - 10; int len = BitConverter.ToInt32(d, o + lin + 4); uint pos = BitConverter.ToUInt32(d, o + lin);
          if (len <= 0) return null;
          if (len <= lin) return CP.GetString(d, o, len);
          if (mb == null) { avisos.Add("memo " + f.Nombre + ": falta el archivo .MB, solo se pasan " + lin + " caracteres"); return CP.GetString(d, o, lin); }
          uint idx = pos & 0xFF; long bloque = pos & 0xFFFFFF00;
          try {
            if (idx == 0xFF || idx == 0) return CP.GetString(mb, (int)bloque + 9, len);
            int e = (int)bloque + 12 + (int)idx * 5; int off = mb[e] * 16; return CP.GetString(mb, (int)bloque + off, len);
          } catch { avisos.Add("memo " + f.Nombre + ": no se pudo leer del .MB, solo se pasan " + lin + " caracteres"); return CP.GetString(d, o, lin); }
        }
        case '#': avisos.Add("campo BCD " + f.Nombre + " no se pasa"); return null;
        default: avisos.Add("campo binario " + f.Nombre + " no se pasa"); return null;
      }
    }

    public static string TipoSql(Campo f) {
      switch (f.Tipo) { case 'A': return "VARCHAR(" + f.Tam + ")"; case 'D': return "DATE"; case 'T': return "TIME"; case '@': return "DATETIME";
        case 'S': return "SMALLINT"; case 'I': case '+': return "INT"; case 'N': case '$': return f.Escala > 0 ? "DECIMAL(" + f.Precision + "," + f.Escala + ")" : "DOUBLE"; case 'L': return "TINYINT(1)";
        case '#': return "DECIMAL(20,4)"; case 'M': case 'F': return "TEXT"; default: return "LONGBLOB"; }
    }

    // Precios, cantidades, costes y descuentos: al menos 4 decimales aunque hoy los datos tengan 2.
    static readonly System.Text.RegularExpressions.Regex PISTA4 = new System.Text.RegularExpressions.Regex(
      @"(pre|cos|pvp?|_pv|uni|dto|pes|_kg|_can|_dev|_ser|_cdt|pcom|_tar|marg|_st|_uc|_pc|_up|_uv|_pp)", System.Text.RegularExpressions.RegexOptions.IgnoreCase);

    // Decide los decimales de cada campo numérico (N, $) mirando los datos de todas las tablas dadas (p. ej. 2024 y 2026):
    // 2 si basta (importes), 4 si el nombre es de precio/cantidad o los datos lo piden, 6 si hacen falta más (se avisa si aún se redondea).
    public static void DecidirDecimales(List<Tabla> tablas) {
      var t0 = tablas[0];
      for (int c = 0; c < t0.Campos.Count; c++) {
        var f = t0.Campos[c]; if (f.Tipo != 'N' && f.Tipo != '$') continue;
        int necesita = 0; double maxAbs = 0; int redondeados = 0;
        foreach (var t in tablas) {
          int ci = t.Campos.FindIndex(x => string.Equals(x.Nombre, f.Nombre, StringComparison.OrdinalIgnoreCase)); if (ci < 0) continue;
          foreach (var r in t.Filas) {
            if (!(r[ci] is double)) continue; double v = (double)r[ci]; if (double.IsNaN(v) || double.IsInfinity(v)) continue;
            maxAbs = Math.Max(maxAbs, Math.Abs(v)); double tol = 1e-9 * Math.Max(1, Math.Abs(v)); int s = 0;
            while (s <= 6 && Math.Abs(Math.Round(v, s) - v) > tol) s++;
            if (s > 6) { redondeados++; s = 6; }
            if (s > necesita) necesita = s;
          }
        }
        int esc = necesita <= 2 ? 2 : necesita <= 4 ? 4 : 6;
        if (esc < 4 && PISTA4.IsMatch(f.Nombre)) esc = 4;
        int enteros = maxAbs < 1 ? 1 : (int)Math.Floor(Math.Log10(maxAbs)) + 1;
        f.Escala = esc; f.Precision = Math.Max(15, Math.Min(65, enteros + esc + 2));
        if (redondeados > 0) t0.Avisos.Add(f.Nombre + ": " + redondeados + " valores con más de 6 decimales se redondean a 6");
        foreach (var t in tablas.Skip(1)) { var g = t.Campos.Find(x => string.Equals(x.Nombre, f.Nombre, StringComparison.OrdinalIgnoreCase)); if (g != null) { g.Escala = f.Escala; g.Precision = f.Precision; } }
      }
    }
    // Valor con los decimales del campo (para DECIMAL); si el campo no tiene escala, como siempre.
    public static string LitCampo(object v, Campo f) {
      if (v is double && f.Escala > 0) { var x = (double)v; if (double.IsNaN(x) || double.IsInfinity(x)) return "NULL";
        var m = Math.Round((decimal)x, f.Escala, MidpointRounding.AwayFromZero); return m.ToString("0." + new string('#', f.Escala), CultureInfo.InvariantCulture); }
      return Lit(v);
    }
    public static string Lit(object v) {
      if (v == null) return "NULL";
      if (v is double) { var x = (double)v; if (double.IsNaN(x) || double.IsInfinity(x)) return "NULL"; return x.ToString("R", CultureInfo.InvariantCulture); }
      if (v is int || v is long) return Convert.ToString(v, CultureInfo.InvariantCulture);
      return "'" + v.ToString().Replace("\\", "\\\\").Replace("'", "''") + "'";
    }
    static string Clave(object[] r, int k) { var sb = new StringBuilder(); for (int i = 0; i < k; i++) { sb.Append(r[i] == null ? "\u0001" : Lit(r[i])); sb.Append('|'); } return sb.ToString(); }

    // Elige la clave, quita filas vacías/repetidas y escribe CREATE TABLE e INSERT. Devuelve [clave, origen, filas escritas, descartadas].
    // Columnas extra con un valor fijo para toda la tabla (tienda, any, num): van al principio y forman parte de la clave.
    public static object[] Escribir(Tabla t, string nombre, string tablaOriginal, string[] extraCols, int[] extraVals, StringBuilder est, TextWriter dat) {
      if (extraCols == null) extraCols = new string[0]; if (extraVals == null) extraVals = new int[0];
      int any = extraCols.Length;   // >0 = hay columnas extra
      var cols = t.Campos.Select(c => c.Nombre.ToLower()).ToList(); int k = 0; string origen;
      if (t.Clave > 0) { k = t.Clave; origen = "clave de Paradox"; }
      else if (any > 0) {
        // Tabla que junta varias fuentes (años, números, tiendas): no se adivina la clave mirando solo una de ellas,
        // porque en otra puede haber filas con el primer campo vacío o repetido. Se usa un id automático.
        origen = "id nuevo (tabla sin clave en Paradox que junta varias fuentes)";
      }
      else {
        var f0 = t.Campos.Count > 0 ? t.Campos[0].Tipo : '?';
        bool unica = (f0 == 'I' || f0 == 'S' || f0 == 'A' || f0 == '+') && t.Filas.Count > 0 && t.Filas.All(r => r[0] != null) && t.Filas.Select(r => Lit(r[0])).Distinct().Count() == t.Filas.Count;
        if (unica) { k = 1; origen = "primer campo (no se repite)"; } else origen = "id nuevo (el primer campo se repite o está vacío)";
      }
      int descartadas = 0; var filas = t.Filas;
      if (k > 0) {
        var vistas = new HashSet<string>(); var limpias = new List<object[]>();
        foreach (var r in t.Filas) {
          bool vac = false; for (int i = 0; i < k; i++) if (r[i] == null) vac = true;
          var key = Clave(r, k);
          if (vac || !vistas.Add(key)) { descartadas++; if (descartadas <= 5) t.Avisos.Add("descartado (clave vacía o repetida): " + string.Join(" | ", r.Take(4).Select(x => x == null ? "" : x.ToString()))); }
          else limpias.Add(r);
        }
        filas = limpias;
      }
      var pk = new List<string>(extraCols); for (int i = 0; i < k; i++) pk.Add(cols[i]);
      string extraTxt = string.Join(", ", extraCols.Select((c, i) => c + " " + extraVals[i]));
      if (est != null) {
        est.AppendFormat("-- {0} ({1}; clave: {2}{3})\nCREATE TABLE IF NOT EXISTS `{4}` (\n", tablaOriginal, any > 0 ? "una tabla para todos: " + string.Join(", ", extraCols) : t.Registros + " registros en Paradox", any > 0 ? string.Join(" + ", extraCols) + " + " : "", origen, nombre);
        var lineas = new List<string>();
        if (k == 0) lineas.Add("  `id` INT NOT NULL AUTO_INCREMENT");
        foreach (var c in extraCols) lineas.Add("  `" + c + "` SMALLINT NOT NULL");
        for (int i = 0; i < cols.Count; i++) lineas.Add("  `" + cols[i] + "` " + TipoSql(t.Campos[i]) + (i < k ? " NOT NULL" : " NULL"));
        if (k == 0) lineas.Add(any > 0 ? "  PRIMARY KEY (`id`),\n  KEY `extra` (" + string.Join(", ", extraCols.Select(c => "`" + c + "`")) + ")" : "  PRIMARY KEY (`id`)");
        else lineas.Add("  PRIMARY KEY (" + string.Join(", ", pk.Select(c => "`" + c + "`")) + ")");
        est.Append(string.Join(",\n", lineas)); est.Append("\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;\n\n");
      }
      dat.Write("-- " + tablaOriginal + (any > 0 ? " (" + extraTxt + ")" : "") + "\n");
      dat.Write(any > 0 ? "DELETE FROM `" + nombre + "` WHERE " + string.Join(" AND ", extraCols.Select((c, i) => "`" + c + "` = " + extraVals[i])) + ";\n" : "DELETE FROM `" + nombre + "`;\n");
      if (filas.Count > 0) {
        var lista = "(" + string.Concat(extraCols.Select(c => "`" + c + "`,")) + string.Join(",", cols.Select(c => "`" + c + "`")) + ")";
        for (int i = 0; i < filas.Count; i += 500) {
          dat.Write("INSERT INTO `" + nombre + "` " + lista + " VALUES\n");
          int fin = Math.Min(i + 500, filas.Count);
          for (int j = i; j < fin; j++) {
            dat.Write('('); foreach (var ev in extraVals) { dat.Write(ev); dat.Write(','); }
            var r = filas[j]; for (int c = 0; c < r.Length; c++) { if (c > 0) dat.Write(','); dat.Write(LitCampo(r[c], t.Campos[c])); }
            dat.Write(j < fin - 1 ? "),\n" : ");\n");
          }
        }
      }
      dat.Write("\n");
      return new object[] { string.Concat(extraCols.Select(c => c + "+")) + (k > 0 ? string.Join("+", cols.Take(k)) : "id"), origen, filas.Count, descartadas };
    }
  }
}
'@
}

$utf8 = New-Object Text.UTF8Encoding $false
$est = $null
if (-not $SinEstructura) {
  if (-not $Estructura) { throw 'Falta -Estructura (o usa -SinEstructura)' }
  $est = New-Object Text.StringBuilder
  [void]$est.Append("-- Generado por paradox2mariadb.ps1 el $(Get-Date -Format 'dd/MM/yyyy HH:mm') desde $Carpeta`n")
  if ($Base) { [void]$est.Append("USE ``$Base``;`n") }
  [void]$est.Append("`n")
}
$dat = New-Object IO.StreamWriter($Datos, $false, $utf8)
$dat.Write("-- Generado por paradox2mariadb.ps1 el $(Get-Date -Format 'dd/MM/yyyy HH:mm') desde $Carpeta`n")
if ($Base) { $dat.Write("USE ``$Base``;`n") }
$dat.Write("SET NAMES utf8mb4;`n`n")
$resumen = @()
try {
  foreach ($tab in $Tablas) {
    $f = Get-ChildItem $Carpeta -File | Where-Object { $_.BaseName -ieq $tab -and $_.Extension -ieq '.db' } | Select-Object -First 1
    if (-not $f) { Write-Warning "No está $tab en $Carpeta"; continue }
    $mb = Get-ChildItem $Carpeta -File | Where-Object { $_.BaseName -ieq $tab -and $_.Extension -ieq '.mb' } | Select-Object -First 1
    $t = [PxV4.Lector]::Leer($f.FullName, $(if ($mb) { $mb.FullName } else { $null }))
    if (-not $SinDecimal) {
      # Decimales de cada campo numérico según los datos de esta carpeta y de las de -TambienDe (así todos los años usan la misma estructura)
      $lista = New-Object 'System.Collections.Generic.List[PxV4.Tabla]'; $lista.Add($t)
      foreach ($otra in $TambienDe) {
        $fo = Get-ChildItem $otra -File -ErrorAction SilentlyContinue | Where-Object { $_.BaseName -ieq $tab -and $_.Extension -ieq '.db' } | Select-Object -First 1
        if ($fo) { $lista.Add([PxV4.Lector]::Leer($fo.FullName, $null)) }
      }
      [PxV4.Lector]::DecidirDecimales($lista)
    }
    # Columnas extra: tienda, any (año), num (tablas numeradas como T15CP1..7)
    $ec = @(); $ev = @()
    if ($Tienda -gt 0) { $ec += 'tienda'; $ev += $Tienda }
    if ($Any -gt 0)    { $ec += 'any';    $ev += $Any }
    if ($Num -ge 0)    { $ec += 'num';    $ev += $Num }
    $dest = if ($Destino) { $Destino.ToLower() } else { $tab.ToLower() }
    $r = [PxV4.Lector]::Escribir($t, $dest, $tab, [string[]]$ec, [int[]]$ev, $est, $dat)
    $resumen += [pscustomobject]@{ tabla = $tab; paradox = $t.Registros; sql = $r[2]; descartadas = $r[3]; clave = $r[0]; avisos = ($t.Avisos -join '; ') }
  }
} finally { $dat.Close() }
if ($est) { [IO.File]::WriteAllText($Estructura, $est.ToString(), $utf8) }
$resumen
