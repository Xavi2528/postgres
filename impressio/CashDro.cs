// fleca360 Impressió · CashDro (29/11/2026, l'usuari: «al pulsar efectivo la venta irá por la máquina»).
// El TPV és a la web (https://fleca360.com) i el CashDro és a la xarxa de la botiga amb un certificat propi: el navegador no hi pot parlar.
// Aquest programa fa de pont: el TPV crida http://127.0.0.1:47360/cashdro/<ordre> i el programa crida el web service del CashDro
// (manual «CashDro Integración por Web Service» v4.19: https://<ip>/Cashdro3WS/index3.php?operation=...).
// L'adreça, l'usuari i la clau del CashDro es posen aquí (icona › CashDro...) i es queden en aquest ordinador (la clau xifrada amb el Windows).
//   /cashdro/estat                         → {conf, ip}
//   /cashdro/prova                         → doTest
//   /cashdro/venda?import=1825&qui=&alias= → startOperation type=4 (venda, import ×100) + acknowledgeOperationId → {ok, id}
//   /cashdro/mira?id=N                     → askOperation → {ok, state (I/Q/E/F), total, totalin, totalout (positiu), nodisp, witherror, msgs}
//   /cashdro/cancela?id=N  /acaba?id=N     → finishOperation type=2 (cancel·lar) / type=1 (acabar)
//   /cashdro/importa?id=N                  → setOperationImported (el tiquet ja és gravat)
//   /cashdro/pendents                      → askPendingOperations d'aquest ordinador
// Només atén les webs on aquest programa està donat d'alta (capçalera Origin).
using System;
using System.Collections;
using System.Collections.Generic;
using System.Drawing;
using System.IO;
using System.Net;
using System.Net.Security;
using System.Security.Cryptography;
using System.Security.Cryptography.X509Certificates;
using System.Text;
using System.Web.Script.Serialization;
using System.Windows.Forms;

namespace Fleca360
{
    class CashDroCfg
    {
        public string ip, usuari, clau;   // clau = xifrada (DPAPI de l'usuari del Windows), en base64
        static string Fitxer { get { return Path.Combine(Programa.Dir, "cashdro.json"); } }
        public static CashDroCfg Llegir()
        {
            try { if (!File.Exists(Fitxer)) return null; CashDroCfg c = new JavaScriptSerializer().Deserialize<CashDroCfg>(File.ReadAllText(Fitxer, Encoding.UTF8)); return c != null && !string.IsNullOrEmpty(c.ip) ? c : null; }
            catch { return null; }
        }
        public void Desar() { File.WriteAllText(Fitxer, new JavaScriptSerializer().Serialize(this), Encoding.UTF8); }
        public static void Treure() { try { File.Delete(Fitxer); } catch { } }
        public string Clau()
        {
            try { return string.IsNullOrEmpty(clau) ? "" : Encoding.UTF8.GetString(ProtectedData.Unprotect(Convert.FromBase64String(clau), null, DataProtectionScope.CurrentUser)); }
            catch { return ""; }
        }
        public void PosaClau(string c) { clau = Convert.ToBase64String(ProtectedData.Protect(Encoding.UTF8.GetBytes(c ?? ""), null, DataProtectionScope.CurrentUser)); }
        /// <summary>https://192.168.1.50 (si només es posa la IP, https; el CashDro també pot anar per http si el tècnic ho activa)</summary>
        public string Base()
        {
            string b = (ip ?? "").Trim().TrimEnd('/');
            if (!b.StartsWith("http://") && !b.StartsWith("https://")) b = "https://" + b;
            return b;
        }
    }

    static class CashDro
    {
        static string hostCashDro = "";
        static bool callback;

        /// <summary>El CashDro porta un certificat propi (no públic): s'accepta NOMÉS per a l'adreça del CashDro configurada.</summary>
        static void PreparaTls(CashDroCfg c)
        {
            try { hostCashDro = new Uri(c.Base()).Host; } catch { hostCashDro = ""; }
            if (callback) return; callback = true;
            ServicePointManager.SecurityProtocol = SecurityProtocolType.Tls12 | SecurityProtocolType.Tls11 | SecurityProtocolType.Tls;
            ServicePointManager.ServerCertificateValidationCallback = delegate (object sender, X509Certificate cert, X509Chain chain, SslPolicyErrors errors)
            {
                if (errors == SslPolicyErrors.None) return true;
                HttpWebRequest rq = sender as HttpWebRequest;
                return rq != null && hostCashDro != "" && string.Equals(rq.RequestUri.Host, hostCashDro, StringComparison.OrdinalIgnoreCase);
            };
        }

        /// <summary>Una crida al web service. Torna el JSON del CashDro com a diccionari (o llença l'error).</summary>
        static Dictionary<string, object> Crida(CashDroCfg c, string operacio, string resta)
        {
            PreparaTls(c);
            string url = c.Base() + "/Cashdro3WS/index3.php?operation=" + operacio + "&name=" + Uri.EscapeDataString(c.usuari ?? "") + "&password=" + Uri.EscapeDataString(c.Clau()) + (resta ?? "");
            HttpWebRequest rq = (HttpWebRequest)WebRequest.Create(url);
            rq.Method = "GET"; rq.Accept = "application/json"; rq.Timeout = 8000; rq.ReadWriteTimeout = 8000; rq.KeepAlive = false;
            string txt;
            try { using (WebResponse rs = rq.GetResponse()) using (StreamReader sr = new StreamReader(rs.GetResponseStream(), Encoding.UTF8)) txt = sr.ReadToEnd(); }
            catch (WebException e)
            {
                if (e.Response == null) throw new Exception("No es pot connectar amb el CashDro (" + c.Base() + "): " + e.Message);
                using (StreamReader sr = new StreamReader(e.Response.GetResponseStream(), Encoding.UTF8)) txt = sr.ReadToEnd();
            }
            JavaScriptSerializer js = new JavaScriptSerializer(); js.MaxJsonLength = 16 * 1024 * 1024;
            object o;
            try { o = js.DeserializeObject(txt); }
            catch { throw new Exception("El CashDro ha contestat una cosa que no s'entén: " + (txt.Length > 120 ? txt.Substring(0, 120) : txt)); }
            Dictionary<string, object> d = o as Dictionary<string, object>;
            if (d == null) throw new Exception("Resposta del CashDro buida.");
            return d;
        }

        static int Codi(Dictionary<string, object> d) { object v; int n; return d.TryGetValue("code", out v) && v != null && int.TryParse(Convert.ToString(v), out n) ? n : -9999; }
        static string ErrorMsg(Dictionary<string, object> d)
        {
            object e = Busca(d, "errorMessage"); string m = e == null ? "" : Convert.ToString(e);
            int c = Codi(d);
            string cat = "";
            if (c == -1) cat = "Usuari o clau del CashDro incorrectes";
            else if (c == -2) cat = m.IndexOf("queued", StringComparison.OrdinalIgnoreCase) >= 0 ? "El CashDro està ocupat amb una altra operació" : (m.IndexOf("execution", StringComparison.OrdinalIgnoreCase) >= 0 ? "L'operació ja no s'està fent" : "Operació no trobada al CashDro");
            else if (c == -3) cat = m.IndexOf("amount", StringComparison.OrdinalIgnoreCase) >= 0 ? "Import incorrecte" : "Paràmetres incorrectes";
            else if (c == -4) cat = "L'usuari del CashDro no té permís per a aquesta operació";
            else if (c == -99) cat = "Paràmetres incorrectes";
            else if (c == -1900) cat = "El CashDro s'està engegant o actualitzant";
            else if (c == -998) cat = "El CashDro està fora de servei: mira la pantalla de Diagnòstic de la màquina";
            else if (c == -999) cat = "El servei del CashDro està aturat";
            return (cat != "" ? cat : "Error del CashDro") + " (" + c + (m != "" && m != "none" ? ", " + m : "") + ")";
        }
        /// <summary>Busca una clau (sense majúscules) a tot el JSON (els camps documentats poden anar més o menys endins segons la versió).</summary>
        static object Busca(object o, string clau)
        {
            Dictionary<string, object> d = o as Dictionary<string, object>;
            if (d != null)
            {
                foreach (KeyValuePair<string, object> kv in d) if (string.Equals(kv.Key, clau, StringComparison.OrdinalIgnoreCase) && !(kv.Value is Dictionary<string, object>)) return kv.Value;
                foreach (KeyValuePair<string, object> kv in d) { object r = Busca(Desenvolupa(kv.Value), clau); if (r != null) return r; }
                return null;
            }
            return null;   // no es busca dins de les llistes (devices, pieces)
        }
        /// <summary>Algunes versions tornen «operation» com un text amb JSON a dins.</summary>
        static object Desenvolupa(object v)
        {
            string s = v as string;
            if (s != null && s.TrimStart().StartsWith("{")) { try { return new JavaScriptSerializer().DeserializeObject(s); } catch { } }
            return v;
        }
        /// <summary>L'objecte de l'operació (response.operation.operation) on hi ha state, totalin, totalout...</summary>
        static Dictionary<string, object> Operacio(Dictionary<string, object> d)
        {
            object r; if (!d.TryGetValue("response", out r)) return null; r = Desenvolupa(r);
            Dictionary<string, object> resp = r as Dictionary<string, object>; if (resp == null) return null;
            object op; if (!resp.TryGetValue("operation", out op)) return null;
            Dictionary<string, object> o1 = Desenvolupa(op) as Dictionary<string, object>; if (o1 == null) return null;
            object op2; if (o1.TryGetValue("operation", out op2)) { Dictionary<string, object> o2 = Desenvolupa(op2) as Dictionary<string, object>; if (o2 != null) { o2["__pare"] = o1; return o2; } }
            return o1;
        }
        static long Num(object v) { if (v == null) return 0; string s = Convert.ToString(v).Trim(); long n; return long.TryParse(s, out n) ? n : (long)Math.Round(double.Parse(s == "" ? "0" : s, System.Globalization.CultureInfo.InvariantCulture)); }
        static string Q(string ruta, string clau)
        {
            int i = ruta.IndexOf('?'); if (i < 0) return "";
            foreach (string kv in ruta.Substring(i + 1).Split('&')) { int j = kv.IndexOf('='); if (j > 0 && kv.Substring(0, j) == clau) return Uri.UnescapeDataString(kv.Substring(j + 1).Replace('+', ' ')); }
            return "";
        }
        static string Json(Dictionary<string, object> d) { return new JavaScriptSerializer().Serialize(d); }
        static string Err(string m) { return Json(new Dictionary<string, object> { { "error", m } }); }
        static string Curt(string s) { s = s ?? ""; return s.Length > 50 ? s.Substring(0, 50) : s; }

        /// <summary>Atén /cashdro/... des del navegador. webs = les webs on el programa està donat d'alta.</summary>
        public static string Atendre(string ruta, string origen, List<string> webs)
        {
            try
            {
                bool deCasa = false;
                foreach (string w in webs) if (string.Equals(w.TrimEnd('/'), (origen ?? "").TrimEnd('/'), StringComparison.OrdinalIgnoreCase)) deCasa = true;
                if (!deCasa) return Err("Aquesta web (" + (origen == "" ? "?" : origen) + ") no està connectada al programa fleca360 Impressió d'aquest ordinador: Oficina › Utilitats › Impressores › «Connectar-lo a aquesta empresa».");
                string ordre = ruta.Substring("/cashdro".Length).TrimStart('/'); int qi = ordre.IndexOf('?'); if (qi >= 0) ordre = ordre.Substring(0, qi);
                CashDroCfg c = CashDroCfg.Llegir();
                if (ordre == "estat" || ordre == "") return Json(new Dictionary<string, object> { { "conf", c != null }, { "ip", c != null ? c.ip : "" }, { "versio", Programa.VERSIO } });
                if (c == null) return Err("Aquest ordinador no té cap CashDro configurat (icona de fleca360 Impressió › CashDro...).");
                string id = Q(ruta, "id");
                if (ordre != "prova" && ordre != "venda" && ordre != "pendents") { long n; if (!long.TryParse(id, out n) || n <= 0) return Err("Falta el número d'operació."); }
                Dictionary<string, object> r;
                switch (ordre)
                {
                    case "prova":
                        r = Crida(c, "doTest", "");
                        return Codi(r) == 1 ? Json(new Dictionary<string, object> { { "ok", 1 } }) : Err(ErrorMsg(r));
                    case "venda":
                        {
                            long imp; if (!long.TryParse(Q(ruta, "import"), out imp) || imp <= 0 || imp > 10000000) return Err("Import incorrecte.");
                            string extra = "&type=4&posid=" + Uri.EscapeDataString(Curt(Environment.MachineName)) + "&posuser=" + Uri.EscapeDataString(Curt(Q(ruta, "qui")))
                                + (Q(ruta, "alias") != "" ? "&aliasid=" + Uri.EscapeDataString(Curt(Q(ruta, "alias"))) : "")
                                + "&parameters=" + Uri.EscapeDataString("{\"amount\":\"" + imp + "\"}");
                            r = Crida(c, "startOperation", extra);
                            if (Codi(r) != 1) return Err(ErrorMsg(r));
                            object oid = Busca(r, "operationId"); string sid = oid == null ? "" : Convert.ToString(oid).Trim();
                            if (sid == "") { object dd; if (r.TryGetValue("data", out dd) && dd != null) sid = Convert.ToString(dd).Trim(); }
                            if (sid == "") return Err("El CashDro no ha donat número d'operació.");
                            Dictionary<string, object> a = Crida(c, "acknowledgeOperationId", "&operationId=" + Uri.EscapeDataString(sid));
                            if (Codi(a) != 1) return Err(ErrorMsg(a));
                            Programa.Registre("CashDro · venda " + (imp / 100.0).ToString("0.00") + " € · operació " + sid + " · " + Q(ruta, "qui"));
                            return Json(new Dictionary<string, object> { { "ok", 1 }, { "id", sid } });
                        }
                    case "mira":
                        {
                            r = Crida(c, "askOperation", "&operationId=" + Uri.EscapeDataString(id));
                            if (Codi(r) != 1) return Err(ErrorMsg(r));
                            Dictionary<string, object> o = Operacio(r);
                            if (o == null) return Err("El CashDro no ha tornat l'operació " + id + ".");
                            object pare; o.TryGetValue("__pare", out pare);
                            object we = Busca(o, "withError"); if (we == null && pare != null) we = Busca(pare, "withError");
                            List<int> msgs = new List<int>();
                            object ms = null; if (pare is Dictionary<string, object>) ((Dictionary<string, object>)pare).TryGetValue("messages", out ms);
                            if (ms == null) o.TryGetValue("messages", out ms);
                            IEnumerable en = ms as IEnumerable;
                            if (en != null && !(ms is string)) foreach (object m in en) { int n; object mv = m is Dictionary<string, object> ? Busca(m, "messageId") ?? Busca(m, "id") ?? Busca(m, "type") : m; if (mv != null && int.TryParse(Convert.ToString(mv), out n)) msgs.Add(n); }
                            return Json(new Dictionary<string, object> {
                                { "ok", 1 }, { "id", id },
                                { "state", Convert.ToString(Busca(o, "state") ?? "").Trim().ToUpperInvariant() },
                                { "total", Num(Busca(o, "total")) },
                                { "totalin", Num(Busca(o, "totalin")) },
                                { "totalout", Math.Abs(Num(Busca(o, "totalout"))) },
                                { "nodisp", Math.Abs(Num(Busca(o, "amountchangenotavailable"))) },
                                { "witherror", string.Equals(Convert.ToString(we ?? "").Trim(), "true", StringComparison.OrdinalIgnoreCase) },
                                { "msgs", msgs } });
                        }
                    case "cancela":
                    case "acaba":
                        r = Crida(c, "finishOperation", "&operationId=" + Uri.EscapeDataString(id) + "&type=" + (ordre == "cancela" ? "2" : "1"));
                        if (Codi(r) != 1) return Err(ErrorMsg(r));
                        Programa.Registre("CashDro · " + (ordre == "cancela" ? "cancel·lada" : "acabada") + " l'operació " + id);
                        return Json(new Dictionary<string, object> { { "ok", 1 } });
                    case "importa":
                        r = Crida(c, "setOperationImported", "&operationId=" + Uri.EscapeDataString(id));
                        if (Codi(r) != 1) return Err(ErrorMsg(r));
                        return Json(new Dictionary<string, object> { { "ok", 1 } });
                    case "pendents":
                        {
                            r = Crida(c, "askPendingOperations", "&terminal=" + Uri.EscapeDataString(Curt(Environment.MachineName)) + "&importManualOperations=false");
                            if (Codi(r) != 1) return Err(ErrorMsg(r));
                            List<string> ids = new List<string>();
                            object po = Busca(r, "pendingOperations");
                            Dictionary<string, object> oo = Operacio(r);
                            if (oo != null && oo.ContainsKey("pendingOperations")) po = oo["pendingOperations"];
                            IEnumerable e2 = po as IEnumerable;
                            if (e2 != null && !(po is string)) foreach (object x in e2) { object v = Busca(x, "OperationId"); if (v != null) ids.Add(Convert.ToString(v).Trim()); }
                            return Json(new Dictionary<string, object> { { "ok", 1 }, { "ids", ids } });
                        }
                }
                return Err("Ordre desconeguda: " + ordre);
            }
            catch (Exception e) { Programa.Registre("CashDro · " + e.Message); return Err(e.Message); }
        }
    }

    /// <summary>Icona › CashDro...: adreça, usuari i clau del CashDro d'aquest ordinador.</summary>
    class FormCashDro : Form
    {
        TextBox tIp = new TextBox(), tUsu = new TextBox(), tClau = new TextBox();
        Label lMsg = new Label();
        public FormCashDro()
        {
            Text = "fleca360 Impressió · CashDro"; Width = 540; Height = 330; FormBorderStyle = FormBorderStyle.FixedDialog; MaximizeBox = false; MinimizeBox = false; StartPosition = FormStartPosition.CenterScreen;
            Font = new Font("Segoe UI", 10f);
            Label l0 = new Label { Text = "El TPV d'aquest ordinador cobrarà l'EFECTIU amb aquest CashDro. L'usuari ha de ser un usuari del CashDro amb permís de Venda.", Left = 16, Top = 10, Width = 500, Height = 40 };
            Label l1 = new Label { Text = "Adreça (IP)", Left = 16, Top = 62, Width = 130 };
            tIp.SetBounds(150, 58, 350, 26);
            Label l2 = new Label { Text = "Usuari CashDro", Left = 16, Top = 100, Width = 130 };
            tUsu.SetBounds(150, 96, 200, 26);
            Label l3 = new Label { Text = "Clau", Left = 16, Top = 138, Width = 130 };
            tClau.SetBounds(150, 134, 200, 26); tClau.UseSystemPasswordChar = true;
            lMsg.SetBounds(16, 172, 500, 54);
            Button bProva = new Button { Text = "Provar", Left = 16, Top = 236, Width = 110, Height = 34 };
            Button bTreu = new Button { Text = "Treure", Left = 136, Top = 236, Width = 110, Height = 34 };
            Button bDesa = new Button { Text = "Desar", Left = 390, Top = 236, Width = 110, Height = 34 };
            CashDroCfg c = CashDroCfg.Llegir();
            if (c != null) { tIp.Text = c.ip; tUsu.Text = c.usuari; tClau.Text = c.Clau(); }
            bProva.Click += delegate { Provar(); };
            bDesa.Click += delegate { if (Desar()) { DialogResult = DialogResult.OK; Close(); } };
            bTreu.Click += delegate {
                if (MessageBox.Show("El TPV d'aquest ordinador deixarà de cobrar amb el CashDro. Continuar?", "CashDro", MessageBoxButtons.YesNo) != DialogResult.Yes) return;
                CashDroCfg.Treure(); Programa.Registre("CashDro · tret d'aquest ordinador"); Close(); };
            AcceptButton = bDesa;
            Controls.AddRange(new Control[] { l0, l1, tIp, l2, tUsu, l3, tClau, lMsg, bProva, bTreu, bDesa });
        }
        CashDroCfg Llegeix()
        {
            if (tIp.Text.Trim() == "" || tUsu.Text.Trim() == "") { lMsg.ForeColor = Color.Firebrick; lMsg.Text = "Posa l'adreça i l'usuari del CashDro."; return null; }
            CashDroCfg c = new CashDroCfg { ip = tIp.Text.Trim(), usuari = tUsu.Text.Trim() }; c.PosaClau(tClau.Text); return c;
        }
        bool Desar()
        {
            CashDroCfg c = Llegeix(); if (c == null) return false;
            c.Desar(); Programa.Registre("CashDro · configurat " + c.ip + " (usuari " + c.usuari + ")"); return true;
        }
        void Provar()
        {
            CashDroCfg c = Llegeix(); if (c == null) return;
            CashDroCfg vell = CashDroCfg.Llegir();
            lMsg.ForeColor = Color.Black; lMsg.Text = "Provant..."; Refresh();
            c.Desar();   // la prova es fa amb les dades de la pantalla
            string r = CashDro.Atendre("/cashdro/prova", "local", new List<string> { "local" });
            if (vell != null) vell.Desar(); else CashDroCfg.Treure();
            if (r.Contains("\"ok\"")) { lMsg.ForeColor = Color.DarkGreen; lMsg.Text = "✔ Connectat amb el CashDro. Toca «Desar»."; }
            else { lMsg.ForeColor = Color.Firebrick; try { lMsg.Text = Convert.ToString(new JavaScriptSerializer().Deserialize<Dictionary<string, object>>(r)["error"]); } catch { lMsg.Text = r; } }
        }
    }
}
