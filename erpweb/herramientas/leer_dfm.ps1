<#
  leer_dfm.ps1 — Lee un formulario de Delphi (.dfm binario o de texto) y lista sus componentes:
  clase, nombre, posición (Left/Top/Width/Height), Caption, DataField, DataSource, TabOrder, Items...
  Sirve para copiar las pantallas de FACWIN a la web con los mismos campos, textos y orden. Solo lee el archivo.
  Uso:  .\leer_dfm.ps1 D:\FACWIN\FUENTES\Empresas.dfm            (tabla legible)
        .\leer_dfm.ps1 D:\FACWIN\FUENTES\Empresas.dfm -Json      (todo, en JSON)
#>
param([Parameter(Mandatory)][string]$Archivo, [switch]$Json)
$ErrorActionPreference = 'Stop'
if (-not ('Dfm2.Lector' -as [type])) {
Add-Type -Language CSharp -TypeDefinition @'
using System; using System.IO; using System.Text; using System.Collections.Generic;
namespace Dfm2 {
  public class Comp { public string Clase, Nombre; public int Nivel; public Dictionary<string,object> P = new Dictionary<string,object>(); public List<Comp> Hijos = new List<Comp>(); }
  public static class Lector {
    static readonly Encoding CP = Encoding.GetEncoding(1252);
    static byte[] b; static int p;
    static string Corta() { int n = b[p++]; var s = CP.GetString(b, p, n); p += n; return s; }
    static object Valor() {
      int t = b[p++];
      switch (t) {
        case 0: return null;                                   // vaNull
        case 1: { var l = new List<object>(); while (b[p] != 0) l.Add(Valor()); p++; return l; }   // vaList
        case 2: return (int)(sbyte)b[p++];                     // vaInt8
        case 3: { int v = BitConverter.ToInt16(b, p); p += 2; return v; }
        case 4: { int v = BitConverter.ToInt32(b, p); p += 4; return v; }
        case 5: { p += 10; return "(extended)"; }
        case 6: return Corta();                                // vaString
        case 7: return Corta();                                // vaIdent
        case 8: return false; case 9: return true;
        case 10: { int n = BitConverter.ToInt32(b, p); p += 4 + n; return "(binario " + n + " bytes)"; }
        case 11: { var l = new List<string>(); while (true) { var s = Corta(); if (s == "") break; l.Add(s); } return "[" + string.Join(",", l) + "]"; }
        case 12: { int n = BitConverter.ToInt32(b, p); p += 4; var s = CP.GetString(b, p, n); p += n; return s; }   // vaLString
        case 13: return null;                                  // vaNil
        case 14: { var l = new List<object>(); while (b[p] != 0) { if (b[p] >= 2 && b[p] <= 4) Valor(); var props = new Dictionary<string,object>(); p++; /* vaList item */ while (b[p] != 0) { var nm = Corta(); props[nm] = Valor(); } p++; l.Add(props); } p++; return l; }   // vaCollection
        case 15: { p += 4; return "(single)"; } case 16: { p += 8; return "(currency)"; } case 17: { p += 8; return "(date)"; }
        case 18: { int n = BitConverter.ToInt32(b, p); p += 4; var s = Encoding.Unicode.GetString(b, p, n * 2); p += n * 2; return s; }   // vaWString
        case 19: { long v = BitConverter.ToInt64(b, p); p += 8; return v; }
        case 20: { int n = BitConverter.ToInt32(b, p); p += 4; var s = Encoding.UTF8.GetString(b, p, n); p += n; return s; }
        case 21: { p += 8; return "(double)"; }
        default: throw new Exception("tipo de valor desconocido " + t + " en " + (p - 1));
      }
    }
    static Comp Objeto(int nivel) {
      if ((b[p] & 0xF0) == 0xF0) { int f = b[p++]; if ((f & 2) != 0) Valor(); }   // flags (inline/child/ancestor) y posición
      var c = new Comp { Nivel = nivel, Clase = Corta(), Nombre = Corta() };
      while (b[p] != 0) { var nm = Corta(); c.P[nm] = Valor(); } p++;
      while (b[p] != 0) c.Hijos.Add(Objeto(nivel + 1)); p++;
      return c;
    }
    public static Comp Leer(string ruta) {
      b = File.ReadAllBytes(ruta); p = -1;
      // Puede llevar delante una cabecera de recurso de Windows (FF 0A 00 nombre...): se busca la firma TPF0
      for (int i = 0; i + 4 <= Math.Min(b.Length, 256); i++) if (b[i] == 'T' && b[i+1] == 'P' && b[i+2] == 'F' && b[i+3] == '0') { p = i; break; }
      if (p < 0) throw new Exception("No es un .dfm binario (no se encuentra TPF0)");
      p += 4; return Objeto(0);
    }
  }
}
'@
}
$raiz = [Dfm2.Lector]::Leer((Resolve-Path $Archivo).Path)
$lista = New-Object System.Collections.ArrayList
function Recorrer($c, [string]$padre) {
  $g = { param($n) if ($c.P.ContainsKey($n)) { $c.P[$n] } else { $null } }
  $items = & $g 'Items.Strings'; if ($items -is [System.Collections.IList]) { $items = ($items -join ' | ') }
  [void]$lista.Add([pscustomobject]@{ nivel = $c.Nivel; padre = $padre; clase = $c.Clase; nombre = $c.Nombre; left = (& $g 'Left'); top = (& $g 'Top'); width = (& $g 'Width'); height = (& $g 'Height')
    caption = (& $g 'Caption'); campo = (& $g 'DataField'); origen = (& $g 'DataSource'); tab = (& $g 'TabOrder'); items = $items; maxlen = (& $g 'MaxLength'); visible = (& $g 'Visible'); hint = (& $g 'Hint')
    lista = (& $g 'ListSource'); clave = (& $g 'KeyField'); muestra = (& $g 'ListField'); tabla = (& $g 'TableName'); datos = (& $g 'DataSet')
    columnas = $(if ($c.P.ContainsKey('Columns')) { ($c.P['Columns'] | ForEach-Object { if ($_ -is [System.Collections.IDictionary]) { "$($_['FieldName'])=$($_['Title.Caption'])" } }) -join ' | ' } else { $null }) })
  foreach ($h in $c.Hijos) { Recorrer $h $c.Nombre }
}
Recorrer $raiz ''
if ($Json) { $lista | ConvertTo-Json -Depth 4 } else { $lista }
