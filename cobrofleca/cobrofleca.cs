// cobrofleca - puente entre el TPV y el CashDro (Web Service v4.19)
//
// Uso:
//   cobrofleca test
//   cobrofleca cobrar <importe> [ref] [vendedor]
//
// Codigos de salida (ERRORLEVEL):
//   0 = cobrado      1 = cancelado / no cobrado      2 = error
//
// La configuracion se lee de cobrofleca.ini (junto al .exe).

using System;
using System.Collections;
using System.Collections.Generic;
using System.Globalization;
using System.IO;
using System.Net;
using System.Text;
using System.Threading;
using System.Web.Script.Serialization;

class CobroFleca
{
    const int OK = 0, NO_COBRADO = 1, ERROR = 2;

    static string dir = AppDomain.CurrentDomain.BaseDirectory;
    static Dictionary<string, string> cfg = new Dictionary<string, string>(StringComparer.OrdinalIgnoreCase);
    static JavaScriptSerializer json = new JavaScriptSerializer();

    static int Main(string[] args)
    {
        try
        {
            LeerConfig();
            ServicePointManager.SecurityProtocol = SecurityProtocolType.Tls12;
            ServicePointManager.ServerCertificateValidationCallback = delegate { return true; };

            string orden = args.Length > 0 ? args[0].ToLowerInvariant() : "";
            if (orden == "test") return Test();
            if (orden == "cobrar" && args.Length >= 2)
                return Cobrar(args[1], args.Length > 2 ? args[2] : "", args.Length > 3 ? args[3] : "");

            Console.WriteLine("Uso:");
            Console.WriteLine("  cobrofleca test");
            Console.WriteLine("  cobrofleca cobrar <importe> [ref] [vendedor]   (ej: cobrofleca cobrar 18,25 V0005 Maria)");
            Console.WriteLine("Salida: 0 = cobrado, 1 = cancelado, 2 = error");
            return ERROR;
        }
        catch (Exception e)
        {
            return Resultado(ERROR, "ERROR " + Limpia(e.Message));
        }
    }

    // ---------- ordenes ----------

    static int Test()
    {
        var r = Llamar("operation=doTest");
        int code = Code(r);
        if (code == 1) return Resultado(OK, "OK conexion y usuario correctos");
        return Resultado(ERROR, "ERROR code=" + code + " " + Mensaje(r));
    }

    static int Cobrar(string importeTexto, string referencia, string vendedor)
    {
        long importe = ACentimos(importeTexto);
        if (importe <= 0) return Resultado(ERROR, "ERROR importe incorrecto: " + importeTexto);

        if (vendedor == "") vendedor = Cfg("vendedor", "");
        string q = "operation=startOperation&type=4"
                 + "&posid=" + Uri.EscapeDataString(Cfg("tpv", "fleca360"))
                 + "&posuser=" + Uri.EscapeDataString(vendedor)
                 + (referencia != "" ? "&aliasid=" + Uri.EscapeDataString(referencia) : "")
                 + "&parameters=" + Uri.EscapeDataString("{\"amount\":\"" + importe + "\"}");
        var r = Llamar(q);
        int code = Code(r);
        if (code != 1) return Resultado(ERROR, "ERROR al iniciar code=" + code + " " + Mensaje(r) + Pista(code));

        string id = Texto(Ir(r, "response", "operation", "operationId"));
        if (id == "") return Resultado(ERROR, "ERROR el CashDro no devolvio numero de operacion");
        Log("Venta " + importe + " cts, operacion " + id + ", ref " + referencia);

        r = Llamar("operation=acknowledgeOperationId&operationId=" + id);
        code = Code(r);
        if (code != 1) return Resultado(ERROR, "ERROR al confirmar code=" + code + " " + Mensaje(r) + " operacion=" + id);

        int espera = int.Parse(Cfg("espera_segundos", "300"));
        DateTime limite = DateTime.Now.AddSeconds(espera);
        bool cancelada = false;
        Dictionary<string, object> op = null;

        while (true)
        {
            Thread.Sleep(1000);
            op = Estado(id);
            if (op != null && Texto(op, "state") == "F") break;

            if (!cancelada && DateTime.Now > limite)
            {
                // tiempo agotado: se cancela y el CashDro devuelve lo introducido
                Log("Tiempo agotado, cancelando operacion " + id);
                Llamar("operation=finishOperation&operationId=" + id + "&type=2");
                cancelada = true;
                limite = DateTime.Now.AddSeconds(120);
            }
            else if (cancelada && DateTime.Now > limite)
            {
                return Resultado(ERROR, "ERROR la operacion " + id + " no termina; revisar el CashDro");
            }
        }

        long metido = Num(op, "totalin"), devuelto = -Num(op, "totalout");
        long sinCambio = Num(op, "amountchangenotavailable");
        Llamar("operation=setOperationImported&operationId=" + id);

        string datos = " importe=" + Euros(importe) + " metido=" + Euros(metido) + " devuelto=" + Euros(devuelto)
                     + (sinCambio > 0 ? " cambio_no_devuelto=" + Euros(sinCambio) : "") + " operacion=" + id;

        // cobrado si lo que se ha quedado la maquina cubre el importe
        if (metido - devuelto >= importe && metido > 0) return Resultado(OK, "COBRADO" + datos);
        return Resultado(NO_COBRADO, (cancelada ? "CANCELADO (tiempo agotado)" : "CANCELADO") + datos);
    }

    // ---------- llamadas al CashDro ----------

    static Dictionary<string, object> Llamar(string q)
    {
        string url = "https://" + Cfg("ip", "192.168.1.200") + "/Cashdro3WS/index3.php?"
                   + "name=" + Uri.EscapeDataString(Cfg("usuario", "admin"))
                   + "&password=" + Uri.EscapeDataString(Cfg("clave", ""))
                   + "&" + q;
        using (var wc = new WebClient())
        {
            wc.Encoding = Encoding.UTF8;
            string texto = wc.DownloadString(url);
            var r = json.DeserializeObject(texto) as Dictionary<string, object>;
            if (r == null) throw new Exception("respuesta no valida del CashDro: " + texto);
            return r;
        }
    }

    static Dictionary<string, object> Estado(string id)
    {
        try
        {
            var r = Llamar("operation=askOperation&operationId=" + id);
            if (Code(r) != 1) return null;
            object x = Ir(r, "response", "operation");
            if (x is string) x = json.DeserializeObject((string)x); // algunas versiones lo mandan como texto
            return Ir(x, "operation") as Dictionary<string, object>;
        }
        catch (WebException) { return null; } // un fallo puntual de red no corta el cobro
    }

    // ---------- utilidades ----------

    static void LeerConfig()
    {
        string f = Path.Combine(dir, "cobrofleca.ini");
        if (!File.Exists(f)) throw new Exception("falta cobrofleca.ini en " + dir);
        foreach (string l in File.ReadAllLines(f))
        {
            string s = l.Trim();
            if (s == "" || s.StartsWith(";") || s.StartsWith("#") || s.StartsWith("[")) continue;
            int i = s.IndexOf('=');
            if (i > 0) cfg[s.Substring(0, i).Trim()] = s.Substring(i + 1).Trim();
        }
    }

    static string Cfg(string k, string def) { string v; return cfg.TryGetValue(k, out v) && v != "" ? v : def; }

    static long ACentimos(string s)
    {
        decimal d;
        s = s.Trim().Replace("€", "").Replace(",", ".");
        if (!decimal.TryParse(s, NumberStyles.Number, CultureInfo.InvariantCulture, out d)) return -1;
        return (long)Math.Round(d * 100m);
    }

    static string Euros(long c) { return (c / 100m).ToString("0.00", CultureInfo.InvariantCulture).Replace(".", ","); }

    static object Ir(object o, params string[] ruta)
    {
        foreach (string k in ruta)
        {
            var d = o as Dictionary<string, object>;
            if (d == null || !d.TryGetValue(k, out o)) return null;
        }
        return o;
    }

    static string Texto(object o) { return o == null ? "" : Convert.ToString(o, CultureInfo.InvariantCulture); }
    static string Texto(Dictionary<string, object> d, string k) { return Texto(Ir(d, k)); }
    static long Num(Dictionary<string, object> d, string k)
    {
        long n; return long.TryParse(Texto(d, k), NumberStyles.Integer, CultureInfo.InvariantCulture, out n) ? n : 0;
    }
    static int Code(Dictionary<string, object> r) { int n; return int.TryParse(Texto(r, "code"), out n) ? n : 0; }
    static string Mensaje(Dictionary<string, object> r) { return Texto(Ir(r, "response", "errorMessage")); }

    static string Pista(int code)
    {
        switch (code)
        {
            case -1: return " (usuario o clave incorrectos)";
            case -2: return " (CashDro ocupado con otra operacion)";
            case -3: return " (importe incorrecto)";
            case -4: return " (el usuario no tiene permiso)";
            case -998: return " (CashDro fuera de servicio, ver pantalla Diagnostico)";
            case -999: return " (servicio CashDro parado)";
            case -1900: return " (CashDro cargando o actualizando)";
            default: return "";
        }
    }

    static string Limpia(string s) { return s.Replace("\r", " ").Replace("\n", " "); }

    static int Resultado(int salida, string linea)
    {
        Console.WriteLine(linea);
        Log(linea);
        try { File.WriteAllText(Path.Combine(dir, "cobrofleca_resultado.txt"), linea + Environment.NewLine); } catch { }
        return salida;
    }

    static void Log(string s)
    {
        try { File.AppendAllText(Path.Combine(dir, "cobrofleca.log"), DateTime.Now.ToString("yyyy-MM-dd HH:mm:ss") + "  " + s + Environment.NewLine); }
        catch { }
    }
}
