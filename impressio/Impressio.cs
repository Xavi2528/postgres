// fleca360 Impressió (27/11/2026, l'usuari: «hem de tenir una pantalla d'impressores, per assignar la impressora al document, a oficina, tpv i obrador»).
// Programa petit de Windows que treballa amagat (icona a la safata del rellotge) i imprimeix a la impressora que toca els documents de fleca360:
//   la web (Oficina, TPV, Obrador, també des de les tauletes) deixa el document a la cua del servidor (erpweb/imp_envia.php) i aquest programa
//   el va a buscar cada 2 segons (erpweb/impagent.php), l'imprimeix i diu com ha anat.
//   Mode G (normal): l'HTML es passa a PDF amb l'Edge del Windows (--headless --print-to-pdf) i el PDF s'imprimeix amb el lector de PDF del Windows.
//   Mode T (tiquet de text): el text va directe a la impressora de tiquets (ESC/POS, sense controlador gràfic) i talla el paper.
// Alta: a l'Oficina, Utilitats › Impressores › «Afegir ordinador» dona un codi de 6 xifres que es posa aquí la primera vegada.
// Es compila amb compilar.ps1 (el csc del .NET Framework 4.8 que porta el Windows; no cal instal·lar res).
using System;
using System.Collections.Generic;
using System.Diagnostics;
using System.Drawing;
using System.Drawing.Printing;
using System.IO;
using System.Net;
using System.Runtime.InteropServices;
using System.Text;
using System.Threading;
using System.Web.Script.Serialization;
using System.Windows.Forms;
using Microsoft.Win32;
using Windows.Data.Pdf;
using Windows.Storage;
using Windows.Storage.Streams;

[assembly: System.Reflection.AssemblyTitle("fleca360 Impressió")]
[assembly: System.Reflection.AssemblyProduct("fleca360")]
[assembly: System.Reflection.AssemblyVersion("1.0.0.0")]

namespace Fleca360
{
    static class Programa
    {
        public const string VERSIO = "1.12";   // 1.12: «@@CALAIX» només obre el calaix, sense imprimir   // 1.11: doble cara (la cua ho diu: doble=1; ERP 2.466)   // 1.10: es guarden els 5 darrers documents a «darrers»   // 1.9: impressores d'etiquetes (Godex) reben la mida exacta de l'etiqueta   // 1.8: pont amb el CashDro (el TPV cobra l'efectiu amb la màquina)   // 1.6: fora els onload del document (window.print() no deixava fer el PDF)   // 1.5: si l'Edge no fa el PDF, el Chrome; els que fallen es guarden a «fallits» amb el motiu   // 1.4: un perfil de l'Edge per document i d'un en un (abans, de tant en tant «L'Edge no ha fet el PDF»)   // 1.3: unes quantes webs/empreses alhora; la web pregunta per 127.0.0.1:47360 si el programa hi és i el dona d'alta   // 1.2: línies «@@N » (articles del tiquet) a mida normal   // 1.1: tiquet de text a doble alt, TOTAL a doble, columnes alineades
        public static string Dir = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), "fleca360-impressio");
        public static string FitxerCfg { get { return Path.Combine(Dir, "config.json"); } }
        public static string FitxerReg { get { return Path.Combine(Dir, "registre.txt"); } }
        static Mutex mutex;

        [STAThread]
        static void Main(string[] args)
        {
            // Prova sense servidor ni instal·lar: fleca360-impressio.exe --pdf document.html sortida.pdf (imprimeix a «Microsoft Print to PDF»)
            if (args.Length == 3 && args[0] == "--pdf")
            {
                try { Safata.FitxerSortida = Path.GetFullPath(args[2]); Safata.ProvaHtml("Microsoft Print to PDF", File.ReadAllText(args[1], Encoding.UTF8)); Console.WriteLine("OK"); Environment.Exit(0); }
                catch (Exception e) { File.WriteAllText(Path.GetFullPath(args[2]) + ".error.txt", e.ToString()); Environment.Exit(1); }
            }
            // Prova del pont CashDro sense engegar el programa: fleca360-impressio.exe --cashdro "/cashdro/mira?id=1" sortida.txt (fa servir cashdro.json)
            if (args.Length == 3 && args[0] == "--cashdro")
            {
                File.WriteAllText(Path.GetFullPath(args[2]), CashDro.Atendre(args[1], "local", new List<string> { "local" }), Encoding.UTF8); Environment.Exit(0);
            }
            // 1.3: si s'obre un programa nou (descarregat) i el vell està engegat, es tanca el vell perquè el nou el substitueixi
            try
            {
                string instal = Path.Combine(Dir, "fleca360-impressio.exe");
                if (!string.Equals(Path.GetFullPath(Application.ExecutablePath), Path.GetFullPath(instal), StringComparison.OrdinalIgnoreCase))
                    foreach (Process pr in Process.GetProcessesByName("fleca360-impressio"))
                        if (pr.Id != Process.GetCurrentProcess().Id) { try { pr.Kill(); pr.WaitForExit(5000); } catch { } }
            }
            catch { }
            bool nou;
            mutex = new Mutex(true, "fleca360-impressio-un-sol-cop", out nou);
            if (!nou) { MessageBox.Show("fleca360 Impressió ja està engegat (icona al costat del rellotge).", "fleca360 Impressió"); return; }
            Directory.CreateDirectory(Dir);
            ServicePointManager.SecurityProtocol = SecurityProtocolType.Tls12;
            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            if (Instalar()) return;   // s'ha copiat a la seva carpeta i s'ha tornat a engegar des d'allà
            Config cfg = Config.Llegir();
            if (cfg == null || cfg.conns.Count == 0)
            {
                using (FormAlta f = new FormAlta()) { if (f.ShowDialog() != DialogResult.OK) return; cfg = new Config { conns = new List<Conn> { f.Resultat } }; cfg.Desar(); }
            }
            Application.Run(new Safata(cfg));
        }

        /// <summary>La primera vegada (des de Baixades) es copia a %LOCALAPPDATA%\fleca360-impressio i s'engega sol amb el Windows.</summary>
        static bool Instalar()
        {
            string desti = Path.Combine(Dir, "fleca360-impressio.exe");
            string jo = Application.ExecutablePath;
            try
            {
                if (!string.Equals(Path.GetFullPath(jo), Path.GetFullPath(desti), StringComparison.OrdinalIgnoreCase))
                {
                    File.Copy(jo, desti, true);
                    using (RegistryKey k = Registry.CurrentUser.OpenSubKey(@"Software\Microsoft\Windows\CurrentVersion\Run", true)) { k.SetValue("fleca360 Impressio", "\"" + desti + "\""); }
                    mutex.ReleaseMutex(); mutex.Dispose();
                    Process.Start(desti);
                    return true;
                }
                using (RegistryKey k = Registry.CurrentUser.OpenSubKey(@"Software\Microsoft\Windows\CurrentVersion\Run", true)) { k.SetValue("fleca360 Impressio", "\"" + desti + "\""); }
            }
            catch (Exception e) { Registre("No s'ha pogut instal·lar: " + e.Message); }
            return false;
        }

        public static void Registre(string s)
        {
            try
            {
                string l = DateTime.Now.ToString("yyyy-MM-dd HH:mm:ss") + "  " + s + Environment.NewLine;
                if (File.Exists(FitxerReg) && new FileInfo(FitxerReg).Length > 2 * 1024 * 1024) File.Delete(FitxerReg);
                File.AppendAllText(FitxerReg, l, Encoding.UTF8);
            }
            catch { }
        }
    }

    /// <summary>Una connexió: una web (una empresa) amb la seva clau.</summary>
    class Conn
    {
        public string web;     // https://fleca360.com
        public string token;
        public string nom;     // nom de l'ordinador a l'Oficina d'aquella web
        public string Url(string a) { return web.TrimEnd('/') + "/erpweb/impagent.php?a=" + a; }
    }

    /// <summary>1.3 (28/11/2026, l'usuari: «estoy entrando en otra empresa con el mismo ordenador»): unes quantes connexions, una per web/empresa.
    /// Els config.json d'abans (web, token, nom) es llegeixen com una sola connexió.</summary>
    class Config
    {
        public List<Conn> conns;
        public string web, token, nom;   // format d'abans (1.0 - 1.2)
        public static Config Llegir()
        {
            try
            {
                if (!File.Exists(Programa.FitxerCfg)) return null;
                Config c = new JavaScriptSerializer().Deserialize<Config>(File.ReadAllText(Programa.FitxerCfg, Encoding.UTF8));
                if (c == null) return null;
                if (c.conns == null) c.conns = new List<Conn>();
                if (!string.IsNullOrEmpty(c.token) && !string.IsNullOrEmpty(c.web)) { c.conns.Add(new Conn { web = c.web, token = c.token, nom = c.nom }); c.web = c.token = c.nom = null; c.Desar(); }
                c.conns.RemoveAll(delegate (Conn x) { return x == null || string.IsNullOrEmpty(x.token) || string.IsNullOrEmpty(x.web); });
                return c;
            }
            catch { return null; }
        }
        public void Desar() { lock (this) { File.WriteAllText(Programa.FitxerCfg, new JavaScriptSerializer().Serialize(new Dictionary<string, object> { { "conns", conns } }), Encoding.UTF8); } }
    }

    static class Http
    {
        public static Dictionary<string, object> Post(string url, string token, object dades)
        {
            using (WebClient w = new WebClient())
            {
                w.Encoding = Encoding.UTF8;
                w.Headers[HttpRequestHeader.ContentType] = "application/json; charset=utf-8";
                w.Headers[HttpRequestHeader.UserAgent] = "fleca360-impressio/" + Programa.VERSIO;
                if (token != null) w.Headers["X-Imp-Token"] = token;
                string r;
                try { r = w.UploadString(url, "POST", new JavaScriptSerializer().Serialize(dades)); }
                catch (WebException e)
                {
                    if (e.Response != null) using (StreamReader sr = new StreamReader(e.Response.GetResponseStream(), Encoding.UTF8)) r = sr.ReadToEnd();
                    else throw;
                }
                JavaScriptSerializer js = new JavaScriptSerializer(); js.MaxJsonLength = 64 * 1024 * 1024;
                return js.Deserialize<Dictionary<string, object>>(r);
            }
        }
        public static string Txt(Dictionary<string, object> d, string k) { object v; return d != null && d.TryGetValue(k, out v) && v != null ? Convert.ToString(v) : ""; }
    }

    /// <summary>Primera vegada: adreça de la web i codi d'alta de l'Oficina.</summary>
    class FormAlta : Form
    {
        TextBox tWeb = new TextBox(), tCodi = new TextBox();
        Label lErr = new Label();
        public Conn Resultat;
        public FormAlta()
        {
            Text = "fleca360 Impressió · alta d'aquest ordinador"; Width = 520; Height = 300; FormBorderStyle = FormBorderStyle.FixedDialog; MaximizeBox = false; MinimizeBox = false; StartPosition = FormStartPosition.CenterScreen;
            Font = new Font("Segoe UI", 10f);
            Label l1 = new Label { Text = "A l'Oficina: Utilitats › Impressores › «Afegir ordinador». Posa aquí la web i el codi que surt.", Left = 16, Top = 12, Width = 480, Height = 40 };
            Label l2 = new Label { Text = "Web", Left = 16, Top = 62, Width = 120 };
            tWeb.SetBounds(140, 58, 340, 26); tWeb.Text = "https://fleca360.com";
            Label l3 = new Label { Text = "Codi d'alta", Left = 16, Top = 100, Width = 120 };
            tCodi.SetBounds(140, 96, 120, 26); tCodi.MaxLength = 6;
            lErr.SetBounds(16, 136, 480, 44); lErr.ForeColor = Color.Firebrick;
            Button b = new Button { Text = "Connectar", Left = 360, Top = 196, Width = 120, Height = 34 };
            b.Click += delegate { Connectar(); };
            AcceptButton = b;
            Controls.AddRange(new Control[] { l1, l2, tWeb, l3, tCodi, lErr, b });
        }
        void Connectar()
        {
            lErr.Text = "";
            string web = tWeb.Text.Trim(); if (!web.StartsWith("http")) web = "https://" + web;
            string codi = tCodi.Text.Trim();
            if (codi.Length != 6) { lErr.Text = "El codi té 6 xifres."; return; }
            try
            {
                string err; Conn c = Alta(web, codi, out err);
                if (c == null) { lErr.Text = err; return; }
                Resultat = c; DialogResult = DialogResult.OK; Close();
            }
            catch (Exception e) { lErr.Text = "No es pot connectar amb la web: " + e.Message; }
        }
        /// <summary>Dona d'alta aquest ordinador a una web amb el codi de 6 xifres. Torna la connexió o null (amb el motiu).</summary>
        public static Conn Alta(string web, string codi, out string err)
        {
            err = "";
            Conn c = new Conn { web = web.TrimEnd('/') };
            Dictionary<string, object> r = Http.Post(c.Url("alta"), null, new Dictionary<string, object> { { "codi", codi }, { "pc", Environment.MachineName }, { "versio", Programa.VERSIO } });
            if (Http.Txt(r, "error") != "") { err = Http.Txt(r, "error"); return null; }
            c.token = Http.Txt(r, "token"); c.nom = Http.Txt(r, "nom");
            if (c.token == "") { err = "La web no ha tornat cap clau."; return null; }
            return c;
        }
    }

    /// <summary>1.3: la web (Oficina › Impressores) pregunta a l'ordinador si té el programa, per 127.0.0.1:47360 (només des d'aquest ordinador).
    ///   GET /estat        → {app, versio, pc, imps, webs}
    ///   GET /alta?codi=N  → dona d'alta l'ordinador a la web que ho demana (la de la capçalera Origin) i comença a treballar-hi.</summary>
    class Local
    {
        public const int PORT = 47360;
        Safata s;
        public Local(Safata sa) { s = sa; Thread t = new Thread(Escolta) { IsBackground = true }; t.Start(); }
        void Escolta()
        {
            System.Net.Sockets.TcpListener l;
            try { l = new System.Net.Sockets.TcpListener(IPAddress.Loopback, PORT); l.Start(); }
            catch (Exception e) { Programa.Registre("No s'ha pogut obrir el port " + PORT + ": " + e.Message); return; }
            while (true)
            {
                try { System.Net.Sockets.TcpClient c = l.AcceptTcpClient(); ThreadPool.QueueUserWorkItem(delegate { Atendre(c); }); }
                catch { Thread.Sleep(500); }
            }
        }
        void Atendre(System.Net.Sockets.TcpClient c)
        {
            try
            {
                using (c)
                using (System.Net.Sockets.NetworkStream ns = c.GetStream())
                {
                    ns.ReadTimeout = 5000;
                    StreamReader sr = new StreamReader(ns, Encoding.ASCII);
                    string linia = sr.ReadLine(); if (linia == null) return;
                    string[] p = linia.Split(' '); if (p.Length < 2) return;
                    string metode = p[0], ruta = p[1], origen = "";
                    string h;
                    while (!string.IsNullOrEmpty(h = sr.ReadLine())) { int i = h.IndexOf(':'); if (i > 0 && h.Substring(0, i).Trim().ToLowerInvariant() == "origin") origen = h.Substring(i + 1).Trim(); }
                    string cos; int codi = 200;
                    if (metode == "OPTIONS") cos = "";
                    else if (ruta.StartsWith("/estat")) cos = s.EstatJson();
                    else if (ruta.StartsWith("/cashdro")) cos = CashDro.Atendre(ruta, origen, s.Webs());   // 1.8: pont amb el CashDro (CashDro.cs)
                    else if (ruta.StartsWith("/alta"))
                    {
                        string q = ruta.IndexOf('?') >= 0 ? ruta.Substring(ruta.IndexOf('?') + 1) : "", cd = "";
                        foreach (string kv in q.Split('&')) if (kv.StartsWith("codi=")) cd = Uri.UnescapeDataString(kv.Substring(5));
                        cos = s.AltaWeb(origen, cd);
                    }
                    else { codi = 404; cos = "{\"error\":\"?\"}"; }
                    byte[] b = Encoding.UTF8.GetBytes(cos);
                    string cap = "HTTP/1.1 " + codi + (codi == 200 ? " OK" : " Not Found") + "\r\nContent-Type: application/json; charset=utf-8\r\nContent-Length: " + b.Length
                        + "\r\nAccess-Control-Allow-Origin: " + (origen != "" ? origen : "*") + "\r\nAccess-Control-Allow-Methods: GET, OPTIONS\r\nAccess-Control-Allow-Headers: *"
                        + "\r\nAccess-Control-Allow-Private-Network: true\r\nVary: Origin\r\nCache-Control: no-store\r\nConnection: close\r\n\r\n";
                    byte[] cb = Encoding.ASCII.GetBytes(cap);
                    ns.Write(cb, 0, cb.Length); ns.Write(b, 0, b.Length); ns.Flush();
                }
            }
            catch { }
        }
    }

    /// <summary>Icona a la safata i el bucle que va a buscar la feina.</summary>
    class Safata : ApplicationContext
    {
        NotifyIcon ni = new NotifyIcon();
        Config cfg;
        volatile bool viu = true;
        ToolStripMenuItem mEstat = new ToolStripMenuItem("Connectant...") { Enabled = false };
        ToolStripMenuItem mWebs = new ToolStripMenuItem("Webs") { Enabled = false };
        Dictionary<string, string> estats = new Dictionary<string, string>();
        public Safata(Config c)
        {
            cfg = c;
            ni.Icon = Icona(); ni.Text = "fleca360 Impressió"; ni.Visible = true;
            ContextMenuStrip m = new ContextMenuStrip();
            m.Items.Add(mEstat);
            m.Items.Add(mWebs); PintaWebs();
            m.Items.Add(new ToolStripSeparator());
            m.Items.Add("CashDro...", null, delegate { using (FormCashDro f = new FormCashDro()) f.ShowDialog(); });   // 1.8
            m.Items.Add("Veure el registre", null, delegate { try { Process.Start("notepad.exe", "\"" + Programa.FitxerReg + "\""); } catch { } });
            m.Items.Add("Tornar a donar d'alta (codi nou)", null, delegate {
                if (MessageBox.Show("Aquest ordinador deixarà de rebre feina fins que hi posis un codi nou. Continuar?", "fleca360 Impressió", MessageBoxButtons.YesNo) != DialogResult.Yes) return;
                try { File.Delete(Programa.FitxerCfg); } catch { }
                viu = false; ni.Visible = false; Application.Restart(); Environment.Exit(0); });
            m.Items.Add("Sortir", null, delegate { viu = false; ni.Visible = false; ExitThread(); });
            ni.ContextMenuStrip = m;
            foreach (Conn x in cfg.conns.ToArray()) Engega(x);
            new Local(this);
            Programa.Registre("Engegat v" + Programa.VERSIO + " · " + string.Join(", ", cfg.conns.ConvertAll(delegate (Conn x) { return x.web; }).ToArray()));
        }
        void Engega(Conn x) { Thread t = new Thread(delegate () { Bucle(x); }) { IsBackground = true }; t.Start(); }
        void PintaWebs()
        {
            string s; lock (cfg) s = string.Join(" · ", cfg.conns.ConvertAll(delegate (Conn x) { return (x.nom ?? Environment.MachineName) + " @ " + x.web; }).ToArray());
            try { if (ni.ContextMenuStrip != null && ni.ContextMenuStrip.IsHandleCreated) ni.ContextMenuStrip.BeginInvoke((MethodInvoker)delegate { mWebs.Text = s; }); else mWebs.Text = s; } catch { mWebs.Text = s; }
        }
        /// <summary>Per a la web (Local /estat): que hi és, la versió, les impressores i les webs on treballa.</summary>
        public string EstatJson()
        {
            List<string> webs; lock (cfg) webs = cfg.conns.ConvertAll(delegate (Conn x) { return x.web; });
            return new JavaScriptSerializer().Serialize(new Dictionary<string, object> { { "app", "fleca360-impressio" }, { "versio", Programa.VERSIO }, { "pc", Environment.MachineName }, { "imps", Impressores() }, { "webs", webs } });
        }
        public List<string> Webs() { lock (cfg) return cfg.conns.ConvertAll(delegate (Conn x) { return x.web; }); }
        /// <summary>Per a la web (Local /alta): alta a la web que ho demana (capçalera Origin) amb el codi de 6 xifres que ella mateixa ha demanat.</summary>
        public string AltaWeb(string origen, string codi)
        {
            JavaScriptSerializer js = new JavaScriptSerializer();
            try
            {
                if (!(origen.StartsWith("https://") || origen.StartsWith("http://localhost"))) return js.Serialize(new Dictionary<string, object> { { "error", "Només des d'una web https." } });
                if (codi.Length != 6) return js.Serialize(new Dictionary<string, object> { { "error", "Codi no vàlid." } });
                string err; Conn c = FormAlta.Alta(origen, codi, out err);
                if (c == null) return js.Serialize(new Dictionary<string, object> { { "error", err } });
                lock (cfg) { cfg.conns.RemoveAll(delegate (Conn x) { return string.Equals(x.web.TrimEnd('/'), c.web, StringComparison.OrdinalIgnoreCase); }); cfg.conns.Add(c); }
                cfg.Desar(); Engega(c); PintaWebs();
                Programa.Registre("Alta a " + c.web + " com «" + c.nom + "»");
                return js.Serialize(new Dictionary<string, object> { { "ok", 1 }, { "nom", c.nom } });
            }
            catch (Exception e) { return js.Serialize(new Dictionary<string, object> { { "error", e.Message } }); }
        }
        static Icon Icona()
        {
            Bitmap b = new Bitmap(32, 32);
            using (Graphics g = Graphics.FromImage(b))
            {
                g.SmoothingMode = System.Drawing.Drawing2D.SmoothingMode.AntiAlias; g.Clear(Color.Transparent);
                g.FillEllipse(new SolidBrush(Color.FromArgb(230, 120, 20)), 1, 1, 30, 30);
                g.FillRectangle(Brushes.White, 8, 13, 16, 9); g.FillRectangle(Brushes.White, 11, 7, 10, 6); g.FillRectangle(Brushes.White, 11, 20, 10, 6);
                g.FillRectangle(new SolidBrush(Color.FromArgb(230, 120, 20)), 12, 21, 8, 1); g.FillRectangle(new SolidBrush(Color.FromArgb(230, 120, 20)), 12, 23, 8, 1);
            }
            return Icon.FromHandle(b.GetHicon());
        }
        void Estat(Conn cn, string s0)
        {
            string s; lock (estats) { estats[cn.web] = s0; s = estats.Count > 1 ? string.Join(" | ", new List<string>(estats.Values).ToArray()) : s0; }
            try   // 1.4: el text de l'icona mai atura la feina (en engegar, dues connexions alhora)
            {
                ToolStrip ts = mEstat.GetCurrentParent();
                if (ts != null && ts.IsHandleCreated) ts.BeginInvoke((MethodInvoker)delegate { mEstat.Text = s; });
                else if (ni.ContextMenuStrip != null && ni.ContextMenuStrip.IsHandleCreated) ni.ContextMenuStrip.BeginInvoke((MethodInvoker)delegate { mEstat.Text = s; });
                ni.Text = s.Length > 60 ? s.Substring(0, 60) : s;
            }
            catch { }
        }

        void Bucle(Conn cn)
        {
            DateTime envImps = DateTime.MinValue; int errors = 0;
            string curt = cn.web.Replace("https://", "").Replace("http://", "");
            while (viu)
            {
                bool encara; lock (cfg) encara = cfg.conns.Contains(cn);
                if (!encara) return;   // s'ha substituït per una alta nova a la mateixa web
                try
                {
                    Dictionary<string, object> d = new Dictionary<string, object> { { "versio", Programa.VERSIO }, { "pc", Environment.MachineName } };
                    if ((DateTime.Now - envImps).TotalSeconds > 60) { d["imps"] = Impressores(); envImps = DateTime.Now; }
                    Dictionary<string, object> r = Http.Post(cn.Url("cua"), cn.token, d);
                    string err = Http.Txt(r, "error");
                    if (err != "")
                    {
                        Estat(cn, curt + " ✗ " + err); Programa.Registre(curt + " · servidor: " + err);
                        if (Http.Txt(r, "baixa") == "1") { Thread.Sleep(60000); continue; }
                        Thread.Sleep(10000); continue;
                    }
                    if (errors > 0) Programa.Registre(curt + " · torna a haver-hi connexió.");
                    errors = 0;
                    Estat(cn, "● " + curt + " · " + DateTime.Now.ToString("HH:mm:ss"));
                    object feines; if (r.TryGetValue("feines", out feines) && feines is System.Collections.ArrayList)
                        foreach (object o in (System.Collections.ArrayList)feines) Fer(cn, (Dictionary<string, object>)o);
                    if (Http.Txt(r, "imps") == "1") envImps = DateTime.MinValue;   // l'Oficina demana la llista d'impressores ara
                    Thread.Sleep(2000);
                }
                catch (Exception e)
                {
                    errors++; if (errors == 1) Programa.Registre(curt + " · sense connexió: " + e.Message);
                    Estat(cn, curt + " ✗ sense connexió"); Thread.Sleep(Math.Min(30000, 3000 * errors));
                }
            }
        }
        static List<string> Impressores() { List<string> l = new List<string>(); foreach (string s in PrinterSettings.InstalledPrinters) l.Add(s); return l; }

        void Fer(Conn cn, Dictionary<string, object> f)
        {
            string id = Http.Txt(f, "id"), imp = Http.Txt(f, "imp"), mode = Http.Txt(f, "mode"), doc = Http.Txt(f, "doc");
            int copies = 1; int.TryParse(Http.Txt(f, "copies"), out copies); if (copies < 1) copies = 1; if (copies > 20) copies = 20;
            string error = "";
            try
            {
                bool hi = false; foreach (string s in PrinterSettings.InstalledPrinters) if (s == imp) hi = true;
                if (!hi) throw new Exception("La impressora «" + imp + "» no és en aquest ordinador.");
                if (mode == "T") ImprimirText(imp, Http.Txt(f, "text"), copies, Http.Txt(f, "calaix") == "1");
                else ImprimirHtml(imp, Http.Txt(f, "html"), copies, Http.Txt(f, "doble") == "1");
                Programa.Registre("Imprès " + doc + " #" + id + " → " + imp + (copies > 1 ? " ×" + copies : ""));
            }
            catch (Exception e) { error = e.Message; Programa.Registre("ERROR " + doc + " #" + id + " → " + imp + ": " + e.Message); }
            try { Http.Post(cn.Url("fet"), cn.token, new Dictionary<string, object> { { "id", id }, { "error", error } }); } catch (Exception e) { Programa.Registre("No s'ha pogut dir com ha anat #" + id + ": " + e.Message); }
        }

        // ---------- Mode G: HTML → PDF (Edge) → imatge de cada pàgina (lector de PDF del Windows) → impressora ----------
        static string Edge()
        {
            foreach (string p in new[] { @"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe", @"C:\Program Files\Microsoft\Edge\Application\msedge.exe", @"C:\Program Files\Google\Chrome\Application\chrome.exe", @"C:\Program Files (x86)\Google\Chrome\Application\chrome.exe" })
                if (File.Exists(p)) return p;
            throw new Exception("No es troba l'Edge ni el Chrome per preparar el document.");
        }
        public static string FitxerSortida;   // només per a la prova --pdf
        public static void ProvaHtml(string imp, string html) { ImprimirHtml(imp, html, 1, false); }
        // 1.4 (28/11/2026, «L'Edge no ha fet el PDF del document» de tant en tant): amb dues webs alhora, dos documents feien servir el mateix
        // perfil de l'Edge i el segon no el podia obrir. Ara: un document cada vegada (cadenat) i un perfil per document; si falla, es torna a provar.
        static readonly object cadenat = new object();
        static void ImprimirHtml(string imp, string html, int copies, bool doble)
        {
            lock (cadenat)
            {
                string tmp = Path.Combine(Path.GetTempPath(), "fleca360-imp"); Directory.CreateDirectory(tmp);
                string nom = Guid.NewGuid().ToString("N"), fh = Path.Combine(tmp, nom + ".html"), fp = Path.Combine(tmp, nom + ".pdf"), perfil = Path.Combine(tmp, "perfil-" + nom);
                // 1.6: fora onload/onclick… (<body onload="window.print()"> feia que l'Edge no fes el PDF)
                html = System.Text.RegularExpressions.Regex.Replace(html, "\\son[a-z]+\\s*=\\s*(\"[^\"]*\"|'[^']*')", "", System.Text.RegularExpressions.RegexOptions.IgnoreCase);
                File.WriteAllText(fh, html, new UTF8Encoding(true));
                try
                {
                    // 1.5: primer l'Edge; si no fa el PDF, el Chrome (si hi és); si tampoc, el document i el que han dit es guarden a «fallits»
                    List<string> navs = new List<string>();
                    foreach (string pth in new[] { @"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe", @"C:\Program Files\Microsoft\Edge\Application\msedge.exe", @"C:\Program Files\Google\Chrome\Application\chrome.exe", @"C:\Program Files (x86)\Google\Chrome\Application\chrome.exe", Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), @"Google\Chrome\Application\chrome.exe") })
                        if (File.Exists(pth) && !navs.Exists(delegate (string x) { return Path.GetFileName(x) == Path.GetFileName(pth); })) navs.Add(pth);
                    if (navs.Count == 0) throw new Exception("No es troba l'Edge ni el Chrome per preparar el document.");
                    string diag = ""; bool fet = false;
                    foreach (string nav in navs)
                    {
                        for (int intent = 1; intent <= 2 && !fet; intent++)
                        {
                            string perf = perfil + "-" + Path.GetFileNameWithoutExtension(nav) + intent;
                            ProcessStartInfo si = new ProcessStartInfo(nav, "--headless=new --disable-gpu --no-first-run --no-default-browser-check --disable-extensions --no-pdf-header-footer --run-all-compositor-stages-before-draw --virtual-time-budget=8000"
                                + " --user-data-dir=\"" + perf + "\" --print-to-pdf=\"" + fp + "\" \"" + new Uri(fh).AbsoluteUri + "\"") { UseShellExecute = false, CreateNoWindow = true, RedirectStandardError = true };
                            StringBuilder se = new StringBuilder();
                            using (Process p = new Process { StartInfo = si })
                            {
                                p.ErrorDataReceived += delegate (object o, DataReceivedEventArgs ev) { if (ev.Data != null) lock (se) se.AppendLine(ev.Data); };
                                p.Start(); p.BeginErrorReadLine();
                                if (!p.WaitForExit(60000)) { try { p.Kill(); } catch { } }
                                else p.WaitForExit();
                                diag = Path.GetFileName(nav) + " (sortida " + (p.HasExited ? p.ExitCode.ToString() : "?") + "): " + se.ToString().Trim();
                            }
                            try { Directory.Delete(perf, true); } catch { }
                            fet = File.Exists(fp) && new FileInfo(fp).Length >= 100;
                            if (!fet) { Programa.Registre(Path.GetFileName(nav) + " no ha fet el PDF (intent " + intent + ")"); Thread.Sleep(1000); }
                        }
                        if (fet) break;
                    }
                    if (!fet)
                    {
                        try
                        {
                            string fd = Path.Combine(Programa.Dir, "fallits"); Directory.CreateDirectory(fd);
                            string b = Path.Combine(fd, DateTime.Now.ToString("yyyyMMdd-HHmmss"));
                            File.Copy(fh, b + ".html", true); File.WriteAllText(b + ".txt", diag, Encoding.UTF8);
                            foreach (string v in Directory.GetFiles(fd)) if (File.GetCreationTime(v) < DateTime.Now.AddDays(-7)) File.Delete(v);
                        }
                        catch { }
                        Programa.Registre("PDF fallit · " + (diag.Length > 400 ? diag.Substring(diag.Length - 400) : diag).Replace("\r", " ").Replace("\n", " "));
                        throw new Exception("L'Edge no ha fet el PDF del document.");
                    }
                    // 1.10 (01/12/2026, etiquetes de la Godex més petites que les de FACWIN): es guarden els 5 darrers documents (HTML + PDF) per revisar-los
                    try
                    {
                        string dd = Path.Combine(Programa.Dir, "darrers"); Directory.CreateDirectory(dd);
                        string b = Path.Combine(dd, DateTime.Now.ToString("yyyyMMdd-HHmmss-fff"));
                        File.Copy(fh, b + ".html", true); File.Copy(fp, b + ".pdf", true);
                        string[] vs = Directory.GetFiles(dd); Array.Sort(vs); for (int i = 0; i < vs.Length - 10; i++) File.Delete(vs[i]);
                    }
                    catch { }
                    ImprimirPdf(imp, fp, copies, doble);
                }
                finally
                {
                    try { File.Delete(fh); } catch { } try { File.Delete(fp); } catch { }
                    try { Directory.Delete(perfil, true); } catch { }
                    try { foreach (string d in Directory.GetDirectories(tmp, "perfil*")) if (Directory.GetCreationTime(d) < DateTime.Now.AddHours(-1)) Directory.Delete(d, true); } catch { }   // perfils vells
                }
            }
        }
        // Les crides del Windows (WinRT) s'esperen mirant-ne l'estat (sense les ajudes del SDK, que aquest Windows no porta)
        static T Espera<T>(Windows.Foundation.IAsyncOperation<T> op)
        {
            DateTime fi = DateTime.Now.AddSeconds(60);
            while (op.Status == Windows.Foundation.AsyncStatus.Started) { if (DateTime.Now > fi) throw new Exception("El Windows tarda massa a llegir el PDF."); Thread.Sleep(5); }
            if (op.Status != Windows.Foundation.AsyncStatus.Completed) throw new Exception("El Windows no pot llegir el PDF (" + op.ErrorCode.Message + ").");
            return op.GetResults();
        }
        static void Espera(Windows.Foundation.IAsyncAction op)
        {
            DateTime fi = DateTime.Now.AddSeconds(60);
            while (op.Status == Windows.Foundation.AsyncStatus.Started) { if (DateTime.Now > fi) throw new Exception("El Windows tarda massa a llegir el PDF."); Thread.Sleep(5); }
            if (op.Status != Windows.Foundation.AsyncStatus.Completed) throw new Exception("El Windows no pot llegir el PDF (" + op.ErrorCode.Message + ").");
        }
        static void ImprimirPdf(string imp, string fp, int copies, bool doble)
        {
            List<Bitmap> pags = new List<Bitmap>(); List<SizeF> mides = new List<SizeF>();   // mida en centèsimes de polzada
            try
            {
                StorageFile sf = Espera(StorageFile.GetFileFromPathAsync(fp));
                PdfDocument pdf = Espera(PdfDocument.LoadFromFileAsync(sf));
                for (uint i = 0; i < pdf.PageCount; i++)
                {
                    using (PdfPage pg = pdf.GetPage(i))
                    {
                        double w = pg.Size.Width, h = pg.Size.Height;   // DIP (1/96 de polzada)
                        PdfPageRenderOptions o = new PdfPageRenderOptions(); o.DestinationWidth = (uint)Math.Round(w / 96.0 * 300); o.DestinationHeight = (uint)Math.Round(h / 96.0 * 300);
                        o.BackgroundColor = Windows.UI.Color.FromArgb(255, 255, 255, 255);
                        InMemoryRandomAccessStream ms = new InMemoryRandomAccessStream();
                        Espera(pg.RenderToStreamAsync(ms, o));
                        uint mida = (uint)ms.Size; byte[] bytes = new byte[mida];
                        DataReader dr = new DataReader(ms.GetInputStreamAt(0)); Espera(dr.LoadAsync(mida)); dr.ReadBytes(bytes);
                        Bitmap b = new Bitmap(new MemoryStream(bytes)); b.SetResolution(300, 300); pags.Add(b);
                        mides.Add(new SizeF((float)(w / 96.0 * 100), (float)(h / 96.0 * 100)));
                    }
                }
                if (pags.Count == 0) throw new Exception("El document no té cap pàgina.");
                int n = 0;
                PrintDocument pd = new PrintDocument();
                pd.PrinterSettings.PrinterName = imp;
                if (!pd.PrinterSettings.IsValid) throw new Exception("La impressora «" + imp + "» no respon.");
                pd.DocumentName = "fleca360";
                pd.PrintController = new StandardPrintController();   // sense la finestreta «S'està imprimint la pàgina...»
                pd.PrinterSettings.Copies = (short)copies;
                pd.PrinterSettings.Duplex = doble && pd.PrinterSettings.CanDuplex ? Duplex.Vertical : Duplex.Simplex;   // 1.11: doble cara (vora llarga)
                if (FitxerSortida != null) { pd.PrinterSettings.PrintToFile = true; pd.PrinterSettings.PrintFileName = FitxerSortida; }
                pd.OriginAtMargins = false;
                pd.QueryPageSettings += delegate (object s, QueryPageSettingsEventArgs e) {
                    SizeF m = mides[n]; e.PageSettings.Margins = new Margins(0, 0, 0, 0);
                    bool apaisat = m.Width > m.Height; e.PageSettings.Landscape = apaisat;
                    float pw = apaisat ? m.Height : m.Width, ph = apaisat ? m.Width : m.Height;
                    PaperSize triat = null;
                    foreach (PaperSize p in pd.PrinterSettings.PaperSizes) if (Math.Abs(p.Width - pw) < 8 && Math.Abs(p.Height - ph) < 8) { triat = p; break; }
                    if (triat == null) foreach (PaperSize p in pd.PrinterSettings.PaperSizes) if (Math.Abs(p.Width - pw) < 8) { triat = p; break; }   // rotllo de tiquets: el mateix ample
                    // 1.7 (l'usuari: «en la Brother la etiqueta no se imprime»): una impressora de fulls (A4) sense paper de la mida de l'etiqueta es
                    // quedava en ERROR esperant aquest paper. Ara, si la pàgina és més petita que el paper de la impressora, va al seu paper (A4)
                    // a la mida real, a dalt a l'esquerra (pàgina dreta)
                    PaperSize def = pd.PrinterSettings.DefaultPageSettings.PaperSize;
                    // 1.9 (01/12/2026, l'usuari: «la Godex G300 treu etiquetes en blanc; amb FACWIN imprimeix bé»): només les impressores de FULLS
                    // (paper de 19 cm d'ample o més) van al seu paper; una d'etiquetes (Godex, paper 10,4 cm) rep la mida exacta de l'etiqueta,
                    // si no el dibuix quedava a l'esquerra d'una pàgina ampla, fora de l'etiqueta (que la Godex porta centrada)
                    bool fulls = def != null && Math.Min(def.Width, def.Height) >= 750;
                    if (triat == null && fulls && Math.Max(pw, ph) < Math.Max(def.Width, def.Height) - 8 && Math.Min(pw, ph) < Math.Min(def.Width, def.Height) - 8) {
                        e.PageSettings.Landscape = false; e.PageSettings.PaperSize = def; return;
                    }
                    if (triat == null && !fulls) {   // 1.9: impressora d'etiquetes, sense girar (l'ample de la pàgina = l'ample de l'etiqueta)
                        e.PageSettings.Landscape = false; e.PageSettings.PaperSize = new PaperSize("fleca360", (int)Math.Round(m.Width), (int)Math.Round(m.Height)); return;
                    }
                    e.PageSettings.PaperSize = triat ?? new PaperSize("fleca360", (int)Math.Round(pw), (int)Math.Round(ph));
                };
                pd.PrintPage += delegate (object s, PrintPageEventArgs e) {
                    SizeF m = mides[n];
                    e.Graphics.InterpolationMode = System.Drawing.Drawing2D.InterpolationMode.HighQualityBicubic;
                    e.Graphics.DrawImage(pags[n], new RectangleF(-e.PageSettings.HardMarginX, -e.PageSettings.HardMarginY, m.Width, m.Height));
                    n++; e.HasMorePages = n < pags.Count;
                };
                pd.EndPrint += delegate { n = 0; };
                pd.Print();
            }
            finally { foreach (Bitmap b in pags) b.Dispose(); }
        }

        // ---------- Mode T: text directe a la impressora de tiquets (ESC/POS) ----------
        [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Unicode)]
        class DOCINFO { [MarshalAs(UnmanagedType.LPWStr)] public string pDocName; [MarshalAs(UnmanagedType.LPWStr)] public string pOutputFile; [MarshalAs(UnmanagedType.LPWStr)] public string pDataType; }
        [DllImport("winspool.drv", CharSet = CharSet.Unicode, SetLastError = true)] static extern bool OpenPrinter(string n, out IntPtr h, IntPtr d);
        [DllImport("winspool.drv", SetLastError = true)] static extern bool ClosePrinter(IntPtr h);
        [DllImport("winspool.drv", CharSet = CharSet.Unicode, SetLastError = true)] static extern bool StartDocPrinter(IntPtr h, int level, [In, MarshalAs(UnmanagedType.LPStruct)] DOCINFO di);
        [DllImport("winspool.drv", SetLastError = true)] static extern bool EndDocPrinter(IntPtr h);
        [DllImport("winspool.drv", SetLastError = true)] static extern bool StartPagePrinter(IntPtr h);
        [DllImport("winspool.drv", SetLastError = true)] static extern bool EndPagePrinter(IntPtr h);
        [DllImport("winspool.drv", SetLastError = true)] static extern bool WritePrinter(IntPtr h, byte[] b, int n, out int escrit);
        static void ImprimirText(string imp, string text, int copies, bool calaix)
        {
            List<byte> b = new List<byte>();
            Encoding cp = Encoding.GetEncoding(850);
            // 1.12 (l'usuari: «para abrir el cajón no necesita imprimir»): el text «@@CALAIX» només obre el calaix (sense paper, sense tallar)
            if (text.Trim() == "@@CALAIX") { copies = 0; b.AddRange(new byte[] { 0x1B, 0x40, 0x1B, 0x70, 0x00, 0x19, 0xFA }); }
            for (int c = 0; c < copies; c++)
            {
                b.AddRange(new byte[] { 0x1B, 0x40, 0x1B, 0x74, 0x02 });                       // inici, taula de caràcters 850
                if (calaix && c == 0) b.AddRange(new byte[] { 0x1B, 0x70, 0x00, 0x19, 0xFA });   // obrir el calaix
                // 1.1 (28/11/2026, l'usuari: «pequeño pero bien» → tria el 2): tot a DOBLE ALT (les mateixes 48 lletres per línia, 80 mm);
                // la línia del TOTAL a doble (24 lletres). Les columnes (tabulador del text de la pàgina) s'alineen: esquerra ... dreta.
                foreach (string l0 in text.Replace("\r\n", "\n").Replace("€", "EUR").Split('\n'))
                {
                    string l = l0.TrimEnd();
                    // 1.2 (28/11/2026, l'usuari: les línies d'article «un poco grandes» → normal): la línia que comença amb «@@N » va a mida normal
                    bool normal = l.StartsWith("@@N ");
                    if (normal) l = l.Substring(4);
                    bool total = !normal && l.TrimStart().StartsWith("TOTAL", StringComparison.OrdinalIgnoreCase);
                    int ample = total ? 24 : 48;
                    int t = l.LastIndexOf('\t');
                    if (t >= 0)
                    {
                        string esq = l.Substring(0, t).Replace('\t', ' ').Trim(), dre = l.Substring(t + 1).Trim();
                        int buit = ample - esq.Length - dre.Length;
                        l = buit >= 1 ? esq + new string(' ', buit) + dre : esq + "\n" + new string(' ', Math.Max(0, ample - dre.Length)) + dre;
                    }
                    b.AddRange(new byte[] { 0x1B, 0x21, (byte)(total ? 0x30 : normal ? 0x00 : 0x10) });
                    b.AddRange(cp.GetBytes(l.Replace("\n", "\r\n") + "\r\n"));
                }
                b.AddRange(new byte[] { 0x1B, 0x21, 0x00 });
                b.AddRange(new byte[] { 0x0D, 0x0A, 0x0D, 0x0A, 0x0D, 0x0A, 0x0D, 0x0A, 0x1D, 0x56, 0x42, 0x00 });   // avançar i tallar
            }
            IntPtr h;
            if (!OpenPrinter(imp, out h, IntPtr.Zero)) throw new Exception("No s'obre la impressora «" + imp + "».");
            try
            {
                if (!StartDocPrinter(h, 1, new DOCINFO { pDocName = "fleca360 tiquet", pDataType = "RAW" })) throw new Exception("La impressora no accepta el tiquet.");
                StartPagePrinter(h); int e; byte[] a = b.ToArray(); bool ok = WritePrinter(h, a, a.Length, out e); EndPagePrinter(h); EndDocPrinter(h);
                if (!ok) throw new Exception("No s'ha pogut enviar el tiquet a la impressora.");
            }
            finally { ClosePrinter(h); }
        }
    }
}
