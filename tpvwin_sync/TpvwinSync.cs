// fleca360 TPVWIN (02/12/2026, l'usuari: «un programa per posar a l'ordinador que vagi llegint la base del tiquet i l'afegeixi a la base»;
// «s'ha d'instal·lar al PC de la botiga i cada vegada anirà portant les dades a l'Oficina»; «programa a part»; «el que envia el tpvwin, que ho
// faci el programa cada 5 segons directament a la base de dades»).
// Programa petit de Windows (icona al costat del rellotge) per a l'ordinador de la caixa d'una botiga que ven amb el tpvwin:
//   cada 5 segons mira les taules del tpvwin (C:\tpvwin\<any>\T21CAB, T21LIN, T24CIE, T42MOV, T71ENC...: les mateixes que porta el paquet)
//   i les files NOVES o que han CANVIAT des de l'última vegada les envia a l'Oficina (erpweb/tpvwin_agent.php), que les posa a la base.
//   Només LLEGEIX les taules del tpvwin (lectura compartida): el tpvwin segueix treballant igual.
// Alta: a l'Oficina, Botigues TPV › Connexió tpvwin › «Donar el codi» (tria la botiga) → codi de 6 xifres que es posa aquí la primera vegada.
// Es compila amb compilar.ps1 (el csc del .NET Framework 4.8 que porta el Windows; no cal instal·lar res).
using System;
using System.Collections.Generic;
using System.Diagnostics;
using System.Drawing;
using System.IO;
using System.Net;
using System.Security.Cryptography;
using System.Text;
using System.Threading;
using System.Web.Script.Serialization;
using System.Windows.Forms;
using Microsoft.Win32;

[assembly: System.Reflection.AssemblyTitle("conexion_fleca360")]
[assembly: System.Reflection.AssemblyProduct("fleca360")]
[assembly: System.Reflection.AssemblyVersion("1.0.0.0")]

namespace Fleca360Tpvwin
{
    static class Programa
    {
        public const string VERSIO = "1.4";   // 1.4 (04/12/2026, l'usuari: «no estaba ni activado, lo he puesto en marcha yo»): vigilant del Windows cada 5 min (--vigila), si peta es torna a engegar, temps màxim a la web, paquets de 300   // 1.3: pausa de nit (23–5)   // 1.1: també clients, textos, presència, APPCC, stock i missatges (com el paquet del tpvwin)
        public static string Dir = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), "conexion_fleca360");
        public const string EXE = "conexion_fleca360.exe";   // 1.2 (l'usuari): el programa es diu conexion_fleca360 (abans fleca360-tpvwin)
        public static string DirVell = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), "fleca360-tpvwin");
        public static string FitxerCfg { get { return Path.Combine(Dir, "config.json"); } }
        public static string FitxerReg { get { return Path.Combine(Dir, "registre.txt"); } }
        public static string DirEnviat { get { return Path.Combine(Dir, "enviat"); } }
        static Mutex mutex;

        [STAThread]
        static void Main(string[] args)
        {
            // Prova sense servidor: fleca360-tpvwin.exe --llegir C:\tpvwin\2026\T21CAB.DB sortida.json  (les 20 darreres files)
            if (args.Length == 3 && args[0] == "--llegir")
            {
                try
                {
                    Taula t = Paradox.Llegir(args[1]);
                    List<Dictionary<string, object>> f = t.Files.Count > 20 ? t.Files.GetRange(t.Files.Count - 20, 20) : t.Files;
                    File.WriteAllText(args[2], "{\"files\":" + t.Files.Count + ",\"camps\":" + new JavaScriptSerializer().Serialize(t.Camps) + ",\"darreres\":" + new JavaScriptSerializer().Serialize(f) + ",\"avisos\":" + new JavaScriptSerializer().Serialize(t.Avisos) + "}", Encoding.UTF8);
                    Environment.Exit(0);
                }
                catch (Exception e) { File.WriteAllText(args[2], e.ToString()); Environment.Exit(1); }
            }
            try   // si s'obre un programa nou (descarregat) i el vell està engegat, es tanca el vell
            {
                string instal = Path.Combine(Dir, EXE);
                if (!string.Equals(Path.GetFullPath(Application.ExecutablePath), Path.GetFullPath(instal), StringComparison.OrdinalIgnoreCase))
                    foreach (string nomPr in new[] { "fleca360-tpvwin", "conexion_fleca360" }) foreach (Process pr in Process.GetProcessesByName(nomPr))
                        if (pr.Id != Process.GetCurrentProcess().Id) { try { pr.Kill(); pr.WaitForExit(5000); } catch { } }
            }
            catch { }
            bool vigila = Array.IndexOf(args, "--vigila") >= 0;   // 1.4: l'engega el vigilant (tasca del Windows cada 5 minuts): si ja va, no diu res
            bool nou;
            mutex = new Mutex(true, "conexion_fleca360-un-sol-cop", out nou);
            if (!nou) { if (!vigila) MessageBox.Show("conexion_fleca360 ja està engegat (icona al costat del rellotge).", "conexion_fleca360"); return; }
            // 1.4: si el programa peta, s'apunta al registre i es torna a engegar sol als 10 segons
            Application.SetUnhandledExceptionMode(UnhandledExceptionMode.CatchException);
            Application.ThreadException += delegate (object s, ThreadExceptionEventArgs e) { Peta(e.Exception); };
            AppDomain.CurrentDomain.UnhandledException += delegate (object s, UnhandledExceptionEventArgs e) { Peta(e.ExceptionObject as Exception); };
            Directory.CreateDirectory(Dir); Directory.CreateDirectory(DirEnviat);
            try   // 1.2: la configuració i el que ja s'ha enviat del programa vell (fleca360-tpvwin) passen al nou
            {
                if (!File.Exists(FitxerCfg) && File.Exists(Path.Combine(DirVell, "config.json")))
                {
                    File.Copy(Path.Combine(DirVell, "config.json"), FitxerCfg, true);
                    string ev = Path.Combine(DirVell, "enviat");
                    if (Directory.Exists(ev)) foreach (string x in Directory.GetFiles(ev)) File.Copy(x, Path.Combine(DirEnviat, Path.GetFileName(x)), true);
                }
            }
            catch { }
            ServicePointManager.SecurityProtocol = SecurityProtocolType.Tls12;
            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            if (Instalar()) return;
            Config cfg = Config.Llegir();
            if (cfg == null && vigila) return;   // 1.4: sense alta, el vigilant no obre la finestra d'alta
            if (vigila) Registre("Engegat pel vigilant (no estava engegat)");
            if (cfg == null)
            {
                using (FormAlta f = new FormAlta()) { if (f.ShowDialog() != DialogResult.OK) return; cfg = f.Resultat; cfg.Desar(); }
            }
            Application.Run(new Safata(cfg));
        }

        /// <summary>La primera vegada es copia a %LOCALAPPDATA%\fleca360-tpvwin i s'engega sol amb el Windows.</summary>
        static bool Instalar()
        {
            string desti = Path.Combine(Dir, EXE);
            try
            {
                using (RegistryKey k = Registry.CurrentUser.OpenSubKey(@"Software\Microsoft\Windows\CurrentVersion\Run", true)) { k.SetValue("conexion_fleca360", "\"" + desti + "\""); try { k.DeleteValue("fleca360 TPVWIN", false); } catch { } }
                Vigilant(desti);
                if (!string.Equals(Path.GetFullPath(Application.ExecutablePath), Path.GetFullPath(desti), StringComparison.OrdinalIgnoreCase))
                {
                    File.Copy(Application.ExecutablePath, desti, true);
                    mutex.ReleaseMutex(); mutex.Dispose();
                    Process.Start(desti);
                    return true;
                }
            }
            catch (Exception e) { Registre("No s'ha pogut instal·lar: " + e.Message); }
            return false;
        }

        /// <summary>1.4: tasca del Windows (de l'usuari, sense permisos d'administrador) que cada 5 minuts engega el programa si no va.</summary>
        static void Vigilant(string desti)
        {
            try
            {
                ProcessStartInfo si = new ProcessStartInfo("schtasks.exe", "/Create /F /SC MINUTE /MO 5 /TN \"conexion_fleca360 vigilant\" /TR \"\\\"" + desti + "\\\" --vigila\"")
                    { UseShellExecute = false, CreateNoWindow = true, RedirectStandardOutput = true, RedirectStandardError = true };
                using (Process p = Process.Start(si))
                {
                    p.StandardOutput.ReadToEnd(); string err = p.StandardError.ReadToEnd(); p.WaitForExit(15000);
                    if (p.ExitCode != 0) Registre("No s'ha pogut posar el vigilant: " + err.Trim());
                }
            }
            catch (Exception e) { Registre("No s'ha pogut posar el vigilant: " + e.Message); }
        }
        static int petat;
        public static void Peta(Exception e)
        {
            if (Interlocked.Exchange(ref petat, 1) == 1) return;
            Registre("ERROR GREU, es torna a engegar: " + (e == null ? "?" : e.ToString().Replace("\r", " ").Replace("\n", " ")));
            try
            {
                string desti = Path.Combine(Dir, EXE);
                Process.Start(new ProcessStartInfo("cmd.exe", "/c timeout /t 10 /nobreak >nul & start \"\" \"" + desti + "\" --vigila") { UseShellExecute = false, CreateNoWindow = true });
            }
            catch { }
            Environment.Exit(1);
        }

        public static void Registre(string s)
        {
            try
            {
                if (File.Exists(FitxerReg) && new FileInfo(FitxerReg).Length > 2 * 1024 * 1024) File.Delete(FitxerReg);
                File.AppendAllText(FitxerReg, DateTime.Now.ToString("yyyy-MM-dd HH:mm:ss") + "  " + s + Environment.NewLine, Encoding.UTF8);
            }
            catch { }
        }
    }

    class Config
    {
        public string web, token, nom, carpeta;
        public int botiga;
        public string Url(string a) { return web.TrimEnd('/') + "/erpweb/tpvwin_agent.php?a=" + a; }
        public static Config Llegir()
        {
            try
            {
                if (!File.Exists(Programa.FitxerCfg)) return null;
                Config c = new JavaScriptSerializer().Deserialize<Config>(File.ReadAllText(Programa.FitxerCfg, Encoding.UTF8));
                return c == null || string.IsNullOrEmpty(c.web) || string.IsNullOrEmpty(c.token) ? null : c;
            }
            catch { return null; }
        }
        public void Desar() { File.WriteAllText(Programa.FitxerCfg, new JavaScriptSerializer().Serialize(this), Encoding.UTF8); }
    }

    /// <summary>1.4: la web té 60 segons per contestar (abans s'hi podia quedar esperant).</summary>
    class WebAmbTemps : WebClient
    {
        protected override WebRequest GetWebRequest(Uri u) { WebRequest r = base.GetWebRequest(u); r.Timeout = 60000; HttpWebRequest h = r as HttpWebRequest; if (h != null) h.ReadWriteTimeout = 60000; return r; }
    }

    static class Http
    {
        public static Dictionary<string, object> Post(string url, string token, object dades)
        {
            using (WebClient w = new WebAmbTemps())
            {
                w.Encoding = Encoding.UTF8;
                w.Headers[HttpRequestHeader.ContentType] = "application/json; charset=utf-8";
                w.Headers[HttpRequestHeader.UserAgent] = "conexion_fleca360/" + Programa.VERSIO;
                if (token != null) w.Headers["X-Tpvw-Token"] = token;
                JavaScriptSerializer js = new JavaScriptSerializer(); js.MaxJsonLength = 64 * 1024 * 1024;
                string r;
                try { r = w.UploadString(url, "POST", js.Serialize(dades)); }
                catch (WebException e)
                {
                    if (e.Response != null) using (StreamReader sr = new StreamReader(e.Response.GetResponseStream(), Encoding.UTF8)) r = sr.ReadToEnd();
                    else throw;
                }
                try { return js.Deserialize<Dictionary<string, object>>(r); }
                catch { throw new Exception("La web no ha contestat bé: " + (r.Length > 120 ? r.Substring(0, 120) : r)); }
            }
        }
        public static string Txt(Dictionary<string, object> d, string k) { object v; return d != null && d.TryGetValue(k, out v) && v != null ? Convert.ToString(v) : ""; }
    }

    /// <summary>Primera vegada: web, codi d'alta de l'Oficina i carpeta del tpvwin.</summary>
    class FormAlta : Form
    {
        TextBox tWeb = new TextBox(), tCodi = new TextBox(), tCarp = new TextBox();
        Label lErr = new Label();
        public Config Resultat;
        public FormAlta()
        {
            Text = "conexion_fleca360 · alta d'aquesta botiga"; Width = 540; Height = 330; FormBorderStyle = FormBorderStyle.FixedDialog; MaximizeBox = false; MinimizeBox = false; StartPosition = FormStartPosition.CenterScreen;
            Font = new Font("Segoe UI", 10f);
            Label l1 = new Label { Text = "A l'Oficina: Botigues TPV › Connexió tpvwin › tria la botiga i «Donar el codi». Posa aquí la web i el codi que surt.", Left = 16, Top = 12, Width = 500, Height = 40 };
            Label l2 = new Label { Text = "Web", Left = 16, Top = 62, Width = 130 };
            tWeb.SetBounds(150, 58, 350, 26); tWeb.Text = "https://fleca360.com";
            Label l3 = new Label { Text = "Codi d'alta", Left = 16, Top = 100, Width = 130 };
            tCodi.SetBounds(150, 96, 120, 26); tCodi.MaxLength = 6;
            Label l4 = new Label { Text = "Carpeta tpvwin", Left = 16, Top = 138, Width = 130 };
            tCarp.SetBounds(150, 134, 350, 26); tCarp.Text = Directory.Exists(@"C:\tpvwin") ? @"C:\tpvwin" : "";
            lErr.SetBounds(16, 172, 500, 50); lErr.ForeColor = Color.Firebrick;
            Button b = new Button { Text = "Connectar", Left = 380, Top = 232, Width = 120, Height = 34 };
            b.Click += delegate { Connectar(); };
            AcceptButton = b;
            Controls.AddRange(new Control[] { l1, l2, tWeb, l3, tCodi, l4, tCarp, lErr, b });
        }
        void Connectar()
        {
            lErr.Text = "";
            string web = tWeb.Text.Trim().TrimEnd('/'); if (!web.StartsWith("http")) web = "https://" + web;
            string codi = tCodi.Text.Trim(), carp = tCarp.Text.Trim().TrimEnd('\\');
            if (codi.Length != 6) { lErr.Text = "El codi té 6 xifres."; return; }
            if (!Directory.Exists(carp)) { lErr.Text = "No trobo la carpeta del tpvwin: " + carp; return; }
            try
            {
                Config c = new Config { web = web, carpeta = carp };
                Dictionary<string, object> r = Http.Post(c.Url("alta"), null, new Dictionary<string, object> { { "codi", codi }, { "pc", Environment.MachineName }, { "versio", Programa.VERSIO } });
                if (Http.Txt(r, "error") != "") { lErr.Text = Http.Txt(r, "error"); return; }
                c.token = Http.Txt(r, "token"); c.nom = Http.Txt(r, "nom"); int b; int.TryParse(Http.Txt(r, "botiga"), out b); c.botiga = b;
                if (c.token == "") { lErr.Text = "La web no ha tornat cap clau."; return; }
                Resultat = c; DialogResult = DialogResult.OK; Close();
            }
            catch (Exception e) { lErr.Text = "No es pot connectar amb la web: " + e.Message; }
        }
    }

    /// <summary>Icona a la safata i el bucle de cada 5 segons.</summary>
    class Safata : ApplicationContext
    {
        NotifyIcon ni = new NotifyIcon();
        Config cfg;
        volatile bool viu = true, totAra = false;
        ToolStripMenuItem mEstat = new ToolStripMenuItem("Engegant...") { Enabled = false };
        Sincro sin;
        public Safata(Config c)
        {
            cfg = c;
            ni.Icon = Icona(); ni.Text = "conexion_fleca360"; ni.Visible = true;
            ContextMenuStrip m = new ContextMenuStrip();
            m.Items.Add(mEstat);
            m.Items.Add(new ToolStripMenuItem("Botiga " + cfg.botiga + (string.IsNullOrEmpty(cfg.nom) ? "" : " · " + cfg.nom) + " @ " + cfg.web) { Enabled = false });
            m.Items.Add(new ToolStripMenuItem("Carpeta: " + cfg.carpeta) { Enabled = false });
            m.Items.Add(new ToolStripSeparator());
            m.Items.Add("Tornar a enviar-ho tot (des del dia de l'alta)", null, delegate { totAra = true; });
            m.Items.Add("Veure el registre", null, delegate { try { Process.Start("notepad.exe", "\"" + Programa.FitxerReg + "\""); } catch { } });
            m.Items.Add("Tornar a donar d'alta (codi nou)", null, delegate {
                if (MessageBox.Show("Aquest ordinador deixarà de portar dades fins que hi posis un codi nou. Continuar?", "conexion_fleca360", MessageBoxButtons.YesNo) != DialogResult.Yes) return;
                try { File.Delete(Programa.FitxerCfg); } catch { }
                viu = false; ni.Visible = false; Application.Restart(); Environment.Exit(0); });
            m.Items.Add("Sortir", null, delegate {
                if (MessageBox.Show("Si surts, la botiga deixa d'enviar dades a l'Oficina. Es tornarà a engegar sol d'aquí a 5 minuts com a molt. Sortir?", "conexion_fleca360", MessageBoxButtons.YesNo) != DialogResult.Yes) return;
                Programa.Registre("Sortir (a mà)"); viu = false; ni.Visible = false; ExitThread(); });
            ni.ContextMenuStrip = m;
            sin = new Sincro(cfg);
            new Thread(Bucle) { IsBackground = true }.Start();
            Programa.Registre("Engegat v" + Programa.VERSIO + " · botiga " + cfg.botiga + " · " + cfg.web + " · " + cfg.carpeta);
        }
        void Bucle()
        {
            DateTime estatFins = DateTime.MinValue; string errEnviat = null;
            while (viu)
            {
                string err = "";
                if (sin.EsNit())   // 1.3: pausa de nit: ni mira els fitxers ni parla amb la web
                {
                    Estat("Pausa de nit fins a les " + sin.NitFins.ToString("00") + ":00");
                    estatFins = DateTime.MinValue;
                    for (int i = 0; i < 300 && viu; i++) Thread.Sleep(100);
                    continue;
                }
                try
                {
                    if (DateTime.Now >= estatFins)   // cada 20 s diu que és viu i rep la configuració (botiga, des de, taules, segons)
                    {
                        Dictionary<string, object> r = Http.Post(cfg.Url("estat"), cfg.token, new Dictionary<string, object> { { "pc", Environment.MachineName }, { "versio", Programa.VERSIO }, { "carpeta", cfg.carpeta }, { "error", errEnviat ?? "" } });
                        if (Http.Txt(r, "baixa") != "") { Estat("Donat de baixa a l'Oficina: torna a donar d'alta"); Programa.Registre(Http.Txt(r, "error")); Thread.Sleep(60000); continue; }
                        if (Http.Txt(r, "error") != "") throw new Exception(Http.Txt(r, "error"));
                        sin.Configura(r);
                        estatFins = DateTime.Now.AddSeconds(20);
                    }
                    if (totAra) { totAra = false; sin.Oblida(); Programa.Registre("Es torna a enviar tot des del " + sin.Des); }
                    string fet = sin.Volta();
                    Estat(fet);
                }
                catch (Exception e) { err = e.Message; Estat("⚠ " + e.Message); Programa.Registre("Error: " + e.Message); estatFins = DateTime.MinValue; }
                errEnviat = err;
                for (int i = 0; i < sin.Segons * 10 && viu; i++) Thread.Sleep(100);
            }
        }
        void Estat(string s)
        {
            if (s.Length > 120) s = s.Substring(0, 120);
            try { if (ni.ContextMenuStrip != null && ni.ContextMenuStrip.IsHandleCreated) ni.ContextMenuStrip.BeginInvoke((MethodInvoker)delegate { mEstat.Text = s; }); else mEstat.Text = s; } catch { }
            try { ni.Text = ("conexion_fleca360 · " + s).Length > 63 ? ("conexion_fleca360 · " + s).Substring(0, 63) : "conexion_fleca360 · " + s; } catch { }
        }
        static Icon Icona()
        {
            Bitmap b = new Bitmap(32, 32);
            using (Graphics g = Graphics.FromImage(b))
            {
                g.SmoothingMode = System.Drawing.Drawing2D.SmoothingMode.AntiAlias; g.Clear(Color.Transparent);
                g.FillEllipse(new SolidBrush(Color.FromArgb(46, 140, 70)), 1, 1, 30, 30);
                using (Font f = new Font("Segoe UI", 15f, FontStyle.Bold, GraphicsUnit.Pixel)) { StringFormat sf = new StringFormat { Alignment = StringAlignment.Center, LineAlignment = StringAlignment.Center }; g.DrawString("T", f, Brushes.White, new RectangleF(0, 0, 32, 32), sf); }
            }
            return Icon.FromHandle(b.GetHicon());
        }
    }

    /// <summary>Mira les taules del tpvwin i envia el que és nou o ha canviat.</summary>
    class Sincro
    {
        Config cfg;
        public int Segons = 5;
        public int NitDe = 23, NitFins = 5;   // 1.3: de les 23 a les 5 no mira ni envia res (la web ho pot canviar)
        public bool EsNit() { int h = DateTime.Now.Hour; if (NitDe == NitFins) return false; return NitDe > NitFins ? (h >= NitDe || h < NitFins) : (h >= NitDe && h < NitFins); }
        public string Des = DateTime.Today.ToString("yyyy-MM-dd");
        Dictionary<string, string> taules = new Dictionary<string, string>();   // T21CAB => tpv_fec
        Dictionary<string, string> vistos = new Dictionary<string, string>();   // fitxer => data+mida que ja s'ha mirat
        Dictionary<string, HashSet<string>> enviats = new Dictionary<string, HashSet<string>>();   // taula|any => empremtes de les files ja enviades
        DateTime totFins = DateTime.MinValue;
        public Sincro(Config c)
        {
            cfg = c;
            foreach (string t in new[] { "T21CAB", "T21LIN", "T24CIE", "T42MOV", "T44CRE", "T71ENC", "T71ENCL", "T72PED", "T73ALB", "T73ALBL",
                                         "T12CLI", "T43TEX", "T43TEXN", "T60PRES", "T61APC3", "T80ALM", "T90MENC" }) taules[t] = "";   // 1.1: les del paquet del tpvwin (la llista bona ve de la web)
        }
        public void Configura(Dictionary<string, object> r)
        {
            int s; if (int.TryParse(Http.Txt(r, "segons"), out s) && s >= 2 && s <= 300) Segons = s;
            int n1, n2; if (int.TryParse(Http.Txt(r, "nit_de"), out n1) && int.TryParse(Http.Txt(r, "nit_fins"), out n2) && n1 >= 0 && n1 <= 23 && n2 >= 0 && n2 <= 23) { NitDe = n1; NitFins = n2; }
            string d = Http.Txt(r, "des"); if (d.Length == 10 && d != Des) { Des = d; vistos.Clear(); }
            object t; Dictionary<string, object> tt;
            if (r.TryGetValue("taules", out t) && (tt = t as Dictionary<string, object>) != null && tt.Count > 0)
            {
                Dictionary<string, string> n = new Dictionary<string, string>();
                foreach (KeyValuePair<string, object> kv in tt) n[kv.Key.ToUpperInvariant()] = Convert.ToString(kv.Value ?? "").ToLowerInvariant();
                taules = n;
            }
        }
        public void Oblida()
        {
            vistos.Clear(); enviats.Clear();
            try { foreach (string f in Directory.GetFiles(Programa.DirEnviat)) File.Delete(f); } catch { }
        }
        /// <summary>Una volta: per cada taula de l'any (i de l'any passat al gener) que ha canviat, envia les files noves o canviades.</summary>
        public string Volta()
        {
            int nous = 0; List<string> errors = new List<string>();
            bool forca = DateTime.Now >= totFins; if (forca) totFins = DateTime.Now.AddMinutes(2);   // cada 2 minuts es torna a mirar tot encara que no hagi canviat la data del fitxer
            List<int> anys = new List<int> { DateTime.Today.Year }; if (DateTime.Today.Month == 1) anys.Insert(0, DateTime.Today.Year - 1);
            foreach (KeyValuePair<string, string> tk in taules)
            {
                foreach (int any in anys)
                {
                    string ruta = Path.Combine(Path.Combine(cfg.carpeta, any.ToString()), tk.Key + ".DB");
                    if (!File.Exists(ruta)) { if (any != DateTime.Today.Year) continue; ruta = Path.Combine(cfg.carpeta, tk.Key + ".DB"); if (!File.Exists(ruta)) continue; }   // T44CRE és a l'arrel del tpvwin
                    try { nous += Taula(tk.Key, tk.Value, any, ruta, forca); }
                    catch (Exception e) { errors.Add(tk.Key + ": " + e.Message); }
                }
            }
            if (errors.Count > 0) throw new Exception(string.Join(" · ", errors.ToArray()));
            return DateTime.Now.ToString("HH:mm:ss") + " · " + (nous > 0 ? nous + " files enviades" : "tot al dia") + " · cada " + Segons + " s";
        }
        int Taula(string nom, string colData, int any, string ruta, bool forca)
        {
            FileInfo fi = new FileInfo(ruta);
            string marca = fi.LastWriteTimeUtc.Ticks + "|" + fi.Length;
            string vist; if (!forca && vistos.TryGetValue(ruta, out vist) && vist == marca) return 0;
            Taula t;
            try { t = Paradox.Llegir(ruta); }
            catch (Exception e) { throw new Exception("no s'ha pogut llegir (" + e.Message + ")"); }   // el tpvwin hi escrivia: es torna a provar a la volta següent
            string clau = nom + "|" + any;
            HashSet<string> env = Enviats(clau);
            JavaScriptSerializer js = new JavaScriptSerializer();
            List<Dictionary<string, object>> perEnviar = new List<Dictionary<string, object>>(); List<string> emp = new List<string>();
            foreach (Dictionary<string, object> f in t.Files)
            {
                object dv; if (colData != "" && f.TryGetValue(colData, out dv) && dv is string && string.CompareOrdinal((string)dv, Des) < 0) continue;   // d'abans de «des de»
                string h = Empremta(js.Serialize(f));
                if (env.Contains(h)) continue;
                perEnviar.Add(f); emp.Add(h);
            }
            int total = 0;
            for (int i = 0; i < perEnviar.Count; i += 300)   // 1.4: de 300 en 300 (amb 1000 la web podia tardar massa)
            {
                int n = Math.Min(300, perEnviar.Count - i);
                Dictionary<string, object> r = Http.Post(cfg.Url("pujar"), cfg.token, new Dictionary<string, object> { { "taula", nom }, { "any", any }, { "files", perEnviar.GetRange(i, n) } });
                if (Http.Txt(r, "error") != "") throw new Exception(Http.Txt(r, "error"));
                List<string> ok = emp.GetRange(i, n);
                foreach (string h in ok) env.Add(h);
                try { File.AppendAllLines(FitxerEnviats(clau), ok); } catch { }
                total += n;
                Programa.Registre(nom + " " + any + ": " + n + " files enviades (" + Http.Txt(r, "entrades") + " noves, " + Http.Txt(r, "actualitzades") + " canviades)"
                    + (Http.Txt(r, "salta") != "" ? " · no es graven: " + Http.Txt(r, "salta") : ""));
            }
            vistos[ruta] = marca;
            return total;
        }
        string FitxerEnviats(string clau) { return Path.Combine(Programa.DirEnviat, clau.Replace("|", "_") + ".txt"); }
        HashSet<string> Enviats(string clau)
        {
            HashSet<string> s;
            if (enviats.TryGetValue(clau, out s)) return s;
            s = new HashSet<string>();
            try { if (File.Exists(FitxerEnviats(clau))) foreach (string l in File.ReadAllLines(FitxerEnviats(clau))) if (l.Length > 0) s.Add(l); } catch { }
            enviats[clau] = s; return s;
        }
        static string Empremta(string s)
        {
            using (MD5 m = MD5.Create()) { byte[] b = m.ComputeHash(Encoding.UTF8.GetBytes(s)); StringBuilder sb = new StringBuilder(); foreach (byte x in b) sb.Append(x.ToString("x2")); return sb.ToString(); }
        }
    }

    class Camp { public string Nom; public char Tipus; public int Mida; }
    class Taula { public List<Camp> Camps = new List<Camp>(); public List<Dictionary<string, object>> Files = new List<Dictionary<string, object>>(); public List<string> Avisos = new List<string>(); }

    /// <summary>Lector de taules Paradox (com erpweb/herramientas/paradox2mariadb.ps1): només llegeix, amb lectura compartida.</summary>
    static class Paradox
    {
        static readonly Encoding CP = Encoding.GetEncoding(1252);
        static readonly Dictionary<int, char> TIPUS = new Dictionary<int, char> { { 1, 'A' }, { 2, 'D' }, { 3, 'S' }, { 4, 'I' }, { 5, '$' }, { 6, 'N' }, { 9, 'L' }, { 0x0C, 'M' }, { 0x0D, 'B' }, { 0x0E, 'F' }, { 0x0F, 'O' }, { 0x10, 'G' }, { 0x14, 'T' }, { 0x15, '@' }, { 0x16, '+' }, { 0x17, '#' }, { 0x18, 'Y' } };
        static byte[] Bytes(string ruta)
        {
            for (int prova = 0; ; prova++)
            {
                try { using (FileStream fs = new FileStream(ruta, FileMode.Open, FileAccess.Read, FileShare.ReadWrite | FileShare.Delete)) { byte[] b = new byte[fs.Length]; int n = 0; while (n < b.Length) { int k = fs.Read(b, n, b.Length - n); if (k <= 0) break; n += k; } return b; } }
                catch (IOException) { if (prova >= 3) throw; Thread.Sleep(300); }
            }
        }
        static long BE32(byte[] d, int o) { return ((long)d[o] << 24) | ((long)d[o + 1] << 16) | ((long)d[o + 2] << 8) | d[o + 3]; }
        static double Dbl(byte[] d, int o) { byte[] x = new byte[8]; Array.Copy(d, o, x, 0, 8); if ((x[0] & 0x80) != 0) x[0] ^= 0x80; else for (int i = 0; i < 8; i++) x[i] ^= 0xFF; Array.Reverse(x); return BitConverter.ToDouble(x, 0); }

        public static Taula Llegir(string ruta)
        {
            byte[] d = Bytes(ruta); Taula t = new Taula();
            if (d.Length < 0x80) throw new Exception("fitxer massa petit");
            int rs = BitConverter.ToUInt16(d, 0), hs = BitConverter.ToUInt16(d, 2), ft = d[4], bs = d[5] * 1024;
            int first = BitConverter.ToUInt16(d, 0x0E), nf = BitConverter.ToUInt16(d, 0x21), ver = d[0x39];
            if (rs <= 0 || bs <= 0 || nf <= 0 || nf > 255) throw new Exception("capçalera estranya");
            int fi = (ver >= 5 && (ft == 0 || ft == 2 || ft == 3 || ft == 5)) ? 0x78 : 0x58;
            for (int i = 0; i < nf; i++) { char c; if (!TIPUS.TryGetValue(d[fi + 2 * i], out c)) c = '?'; t.Camps.Add(new Camp { Tipus = c, Mida = d[fi + 2 * i + 1] }); }
            int p = fi + 2 * nf + 4 + 4 * nf + (ver >= 0x0c ? 261 : 79);
            for (int i = 0; i < nf; i++) { int e = Array.IndexOf(d, (byte)0, p); t.Camps[i].Nom = CP.GetString(d, p, e - p).ToLowerInvariant(); p = e + 1; }
            string rutaMb = Path.ChangeExtension(ruta, ".MB");
            byte[] mb = null; try { if (File.Exists(rutaMb)) mb = Bytes(rutaMb); } catch { }
            HashSet<int> vistos = new HashSet<int>();
            int blk = first;
            while (blk != 0 && vistos.Add(blk))
            {
                int bo = hs + (blk - 1) * bs; if (bo + 6 > d.Length) break;
                int sig = BitConverter.ToUInt16(d, bo); int add = BitConverter.ToInt16(d, bo + 4);
                int n = add >= 0 ? add / rs + 1 : 0;
                for (int j = 0; j < n; j++)
                {
                    int o = bo + 6 + j * rs; if (o + rs > d.Length) break;
                    Dictionary<string, object> fila = new Dictionary<string, object>();
                    foreach (Camp c in t.Camps) { object v = Valor(d, o, c, mb, t.Avisos); if (c.Tipus != 'B' && c.Tipus != 'G' && c.Tipus != 'O' && c.Tipus != 'Y' && c.Tipus != '#') fila[c.Nom] = v; o += c.Mida; }
                    t.Files.Add(fila);
                }
                blk = sig;
            }
            return t;
        }

        static object Valor(byte[] d, int o, Camp f, byte[] mb, List<string> avisos)
        {
            int sz = f.Mida; bool buit = true; for (int i = 0; i < sz; i++) if (d[o + i] != 0) { buit = false; break; }
            if (buit) return null;
            switch (f.Tipus)
            {
                case 'A': { string s = CP.GetString(d, o, sz); int z = s.IndexOf('\0'); if (z >= 0) s = s.Substring(0, z); return s.TrimEnd(); }
                case 'S': return (int)(short)(((d[o] << 8) | d[o + 1]) ^ 0x8000);
                case 'I': case '+': return (int)(uint)(BE32(d, o) ^ 0x80000000L);
                case 'D': { long v = BE32(d, o) ^ 0x80000000L; if (v <= 0 || v > 3652059) return null; return new DateTime(1, 1, 1).AddDays(v - 1).ToString("yyyy-MM-dd"); }
                case 'T': { long v = BE32(d, o) ^ 0x80000000L; if (v < 0 || v >= 86400000) return null; return TimeSpan.FromMilliseconds(v).ToString(@"hh\:mm\:ss"); }
                case '@': { double ms = Dbl(d, o); try { return new DateTime(1, 1, 1).AddMilliseconds(ms).AddDays(-1).ToString("yyyy-MM-dd HH:mm:ss"); } catch { return null; } }
                case 'L': return (int)(d[o] & 1);
                case 'N': case '$': { double x = Dbl(d, o); return double.IsNaN(x) || double.IsInfinity(x) ? (object)null : Math.Round(x, 6); }
                case 'M': case 'F':
                    {
                        int lin = sz - 10; int len = BitConverter.ToInt32(d, o + lin + 4); uint pos = BitConverter.ToUInt32(d, o + lin);
                        if (len <= 0) return null;
                        if (len <= lin) return CP.GetString(d, o, len);
                        if (mb == null) return CP.GetString(d, o, lin);
                        uint idx = pos & 0xFF; long bloc = pos & 0xFFFFFF00;
                        try
                        {
                            if (idx == 0xFF || idx == 0) return CP.GetString(mb, (int)bloc + 9, len);
                            int e = (int)bloc + 12 + (int)idx * 5; int off = mb[e] * 16; return CP.GetString(mb, (int)bloc + off, len);
                        }
                        catch { return CP.GetString(d, o, lin); }
                    }
                default: return null;
            }
        }
    }
}
