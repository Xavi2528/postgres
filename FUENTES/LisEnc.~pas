unit LisEnc;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Grids,utils, Editdate, buscar1, DBGrids;

type
  TFrmLisEnc = class(TForm)
    Panel2: TPanel;
    checkdato: TRadioGroup;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnPant: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnImp: TSpeedButton;
    Label1: TLabel;
    Panel5: TPanel;
    Label6: TLabel;
    ComboGrup: TDBLookupComboBox;
    Panel1: TPanel;
    Label7: TLabel;
    Label4: TLabel;
    Label5: TLabel;
    Edit3: TEdit;
    Edit2: TEdit;
    Panel4: TPanel;
    Label2: TLabel;
    Label8: TLabel;
    Label13: TLabel;
    Label12: TLabel;
    Label3: TLabel;
    Edit4: TEditDate;
    Edit1: TEditDate;
    CheckB: TCheckBox;
    btnOk: TSpeedButton;
    Panel6: TPanel;
    Label9: TLabel;
    Label10: TLabel;
    Label11: TLabel;
    Label15: TLabel;
    Label16: TLabel;
    Edit6: TEdit;
    Edit5: TEdit;
    Edit7: TEdit;
    Edit8: TEdit;
    Label14: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1Exit(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure edit4Exit(Sender: TObject);
    procedure btnPantClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
    procedure btnOkClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure Edit5Enter(Sender: TObject);
    procedure Edit5Exit(Sender: TObject);
    procedure Edit5KeyPress(Sender: TObject; var Key: Char);

  private
    { Private declarations }
    tipo:Integer;
    camp,art_alb:String;
    procedure ExecQuery(printar:bool);
    procedure VerArt(printar:bool);
    procedure BorraArt(Taula: Ttable);
    procedure ModiArt(Taula: string);
   public
    { Public declarations }
 end;

var
     FrmLisEnc: TFrmLisEnc;

implementation

{$R *.DFM}
uses Idiomas, RepCargo,Ucrear, DmAlbara, DmGeneral, DataBases, General,
  DmCompra,RepGrup;


procedure TFrmLisEnc.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmLisEnc.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
  if (ord(key)=113) then
  btnbuscar.SearchBtnClick(Self);
  if (Ord(key) = 40) then
  perform(wm_nextdlgctl,0, 0);
  if (Ord(key) = 38)  then
  perform(wm_nextdlgctl,1,0);
end;


procedure TFrmLisEnc.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmLisEnc.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmLisEnc.Edit1Exit(Sender: TObject);
begin
 label12.caption:=Ms(24+DayofWeek(strTodate(edit1.text)));
end;


procedure TFrmLisEnc.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmLisEnc.edit4Exit(Sender: TObject);
begin
 label13.caption:=Ms(24+DayofWeek(strTodate(edit4.text)));
end;


procedure TFrmLisEnc.ExecQuery(printar:bool);
var
 aQRepCargo: TQRepLisCar;
begin
if tipo=1 then
begin
VerArt(printar);
Exit;
end;
    Bases.queryCli.sql.clear;
    Bases.QueryCli.sql.add('SELECT LIN_FEC,LIN_CLAVE,LIN_SERIE,LIN_DOC,LIN_NUM,LIN_ART');
    Bases.QueryCli.sql.add(',LIN_CLI,LIN_CAN,LIN_DES,LIN_TIT,LIN_DES1,LIN_DES2,LIN_DES3,CLI_RAZ');
    Bases.QueryCli.sql.add('FROM cargos left outer join Clients ON LIN_CLI=cli_cod');
    Bases.QueryCli.sql.add('WHERE ( LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
    Bases.QueryCli.sql.add('AND ( LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit4.text))+'")');

    if (edit2.text<>'') and (edit3.text<>'') then   //ENTRE CLIENTS
    begin
    Bases.QueryCli.sql.add('AND (LIN_CLI>= '''+edit2.text+''')');
    Bases.QueryCli.sql.add('AND (LIN_CLI<= '''+edit3.text+''')');
    end;
  	case CheckDato.itemindex of
    	0: Bases.QueryCli.SQL.Add('Order by LIN_FEC,LIN_ART');
        1: Bases.QueryCli.SQL.Add('Order by LIN_DES');
        2: Bases.QueryCli.SQL.Add('Order by cli_raz,LIN_ART');
	end;
    Bases.QueryCli.open;

    if Bases.QueryCli.eof then // no hay datos
    Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation)
    else
	begin
   	aQRepCargo:=TQReplisCar.Create(nil);
        aQRepCargo.PrinterSettings.PrinterIndex:=ImpLis;
	aQRepCargo.QRLabel5.Caption:=nom_act;
	aQRepCargo.qrlabeldes.caption:=Ms(172)+edit1.text+' a '+edit4.text;
	aQRepCargo.ReportTitle:=caption;
        aQRepCargo.qrlabel1.caption:=caption;
        aQRepCargo.qrlabel9.caption:=Ms(197);
        aQRepCargo.qrlabel7.caption:=Ms(125);
        aQRepCargo.qrlabel12.caption:=copy(Ms(200),1,5)+'.';
        aQRepCargo.qrlabel4.caption:=Ms(34);
        aQRepCargo.qrlabel2.caption:=Ms(79);

	if printar then    //por impresora
    	begin
   	aQRepCargo.Print;
        aQRepCargo.free;
   	end
       	else
        begin
       	aQRepCargo.preview; //por Pantalla
	aQRepCargo.Free;
        application.ProcessMessages;
   	end;
    end;
end;


procedure TFrmLisEnc.VerArt(printar:bool);
Var
trobat:boolean;
aQRepGrup: TQRepGrup;
begin
Label1.visible:=True;

    	{ Fichero Temporal  }
 	   Bases.ALBTMP.close;
	   Bases.ALBTMP.EmptyTable;
  	   Bases.ALBTMP.Open;

Dgeneral.ARTICULO.first;
    while not (Dgeneral.ARTICULO.eof) do
    begin
    trobat:=False;
    art_alb:=Dgeneral.ARTICULO.fieldbyname('ART_COD').asstring;
    label1.Caption:=art_Alb+'- '+Dgeneral.ARTICULO.fieldbyname('ART_DES').asstring;
    Repaint;

     if (art_Alb<>'') and (ComboGrup.Text='') or (art_Alb<>'') and (ComboGrup.Text<>'')
           and (ComboGrup.KeyValue=Dgeneral.ARTICULO.fieldbyname('ART_GRU').asinteger) then
     begin
         if Dmalbaran.ALBLIN.Locate('LIN_ART',art_alb,[]) then
         trobat:=True
         else
         if Dmalbaran.FACLIN.Locate('LIN_ART',art_alb,[]) then
         trobat:=True
         else
         if Dmcompras.ALBML.Locate('LIN_ART',art_alb,[]) then
         trobat:=True
         else
         if Dmcompras.FACML.Locate('LIN_ART',art_alb,[]) then
         trobat:=True;

        if not trobat then   //busca l'article als tiquets de totes les botigues
        begin
            Dgeneral.TIENDA.first;
              while not (Dgeneral.TIENDA.eof) and not(trobat) do
              begin
                if fileexists(unitat+'\FACWIN\'+emp_act+'\central\'+Dgeneral.TIENDA.Fieldbyname('EM_COD').asstring+'\'+any_Act+'\T21LIN.db') then
                begin
                Bases.Query3.close;
                Bases.Query3.sql.clear;
                Bases.Query3.sql.add('SELECT TPV_ART FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+Dgeneral.TIENDA.Fieldbyname('EM_COD').asstring+'\'+any_Act+'\T21LIN.db"');
                Bases.Query3.sql.add('where TPV_ART='+art_alb);
                Bases.Query3.open;
                 if Bases.Query3.recordcount>0 then
                 trobat:=True;
                end;
                  Dgeneral.TIENDA.Next;
              end;
        end;

         if not trobat then
         begin
         Bases.Albtmp.append;
         Bases.Albtmp.FieldByName('lin_art').asstring:=art_alb;
         Bases.Albtmp.FieldByName('lin_des').asstring:=Dgeneral.ARTICULO.fieldbyname('ART_DES').asstring;
         Bases.Albtmp.Post;
         end;
     end;
       Dgeneral.ARTICULO.next;
   end;

        Bases.queryCli.close;
        Bases.queryCli.sql.clear;
        Bases.querycli.sql.add('select LIN_ART as G_COD, LIN_DES as G_DES');
        Bases.Querycli.sql.add('FROM "'+Bases.ALBTMP.Tablename+'"');

           if checkdato.ItemIndex=0 then
           Bases.QueryCli.sql.add('ORDER BY LIN_ART')
           else
           Bases.QueryCli.sql.add('ORDER BY LIN_des');
        Bases.queryCli.Open;

if (CheckB.Checked) then   //Borra els articles que no es fan servir
begin
Missatge(Ms(100),CheckB.Caption,Application, mb_ok+mb_iconHand);

   if missatge(CheckB.Caption+' ?',Ms(105),application,mb_yesno +mb_iconquestion)=6 then
      if missatge(mS(101)+' '+Ms(217),CheckB.Caption,application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
      begin
         while not (Bases.queryCli.eof) do
         begin
         Art_alb:=Bases.queryCli.FieldByName('G_COD').asstring;
         label1.Caption:=art_Alb+'- '+Bases.queryCli.FieldByName('G_DES').asstring;
         Repaint;
                 BorraArt(Dgeneral.ARTST);
                 BorraArt(Dgeneral.ARTPROV);
                 BorraArt(Dgeneral.ARTCLI);
                 BorraArt(Dgeneral.ARTPREU);
                 BorraArt(Dgeneral.ARTIBAR);
                 BorraArt(Dgeneral.ARTIM);

           Bases.Query3.close;
           Bases.Query3.Sql.clear;
           Bases.Query3.Sql.Add('DELETE from '+DGeneral.ALBMI.Tablename+' where LIN_ART='+art_alb);
           Bases.Query3.ExecSql;

            if dgeneral.ARTICULO.locate('ART_COD',Art_alb,[]) then
            dgeneral.ARTICULO.Delete;

         Bases.queryCli.Next;
         end;
             Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconHand);
      end;
   close;
   Exit;
end;
                   //Fa el llistat
           aQRepGrup:=TQRepGrup.Create(nil);
           aQRepGrup.PrinterSettings.PrinterIndex:=ImpLis;
           aQRepGrup.QRLabel5.Caption:=nom_act;
           aQRepGrup.QRLabel1.Caption:=caption;
           aQRepGrup.QRLabel9.Caption:=Ms(0);
	   aQRepGrup.QRLabel13.Caption:=Ms(2);

               if printar then
               begin
               aQRepGrup.Print;
               aQRepGrup.free;
               end
                else
                begin
                aQRepGrup.Preview; //per Pantalla
                aQRepGrup.free;
                application.ProcessMessages;
                end;
end;



procedure TFrmLisEnc.BorraArt(Taula: Ttable);
begin
   Bases.Query3.close;
   Bases.Query3.Sql.clear;
   Bases.Query3.Sql.Add('DELETE from '+Taula.Tablename+' where ART_COD='+art_alb);
   Bases.Query3.ExecSql;
end;



procedure TFrmLisEnc.btnPantClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmLisEnc.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMalbaran,DMAlbaran);
tipo:=frm_general.Produc;

    edit1.text:=DateToStr(date);
    edit4.text:=DateToStr(date);
    	    { Busqueda F2 Clientes }
	    BtnBuscar.Datasource:=DGeneral.DataCli;
	    BtnBuscar.Camps.Clear;
	    BtnBuscar.Camps.Add('+0 '+Ms(0));
	    BtnBuscar.Camps.Add('+1 '+Ms(36));
	    BtnBuscar.Camps.Add('+2 '+Ms(2));
	    BtnBuscar.Field := DGeneral.ClienteS.Fields[1];

label1.caption:='';
Label15.Caption := Ms(100);
Label9.Caption := Ms(478)+' '+Ms(0)+' '+Ms(94);
Label11.Caption := Ms(479);
Label14.Caption := Ms(478)+' Equiv.Prod.';
Label10.Caption := Ms(479);

    label3.caption:=Ms(197);
    Label7.Caption := Ms(125);
    Label12.Caption := '';
    Label13.Caption := '';
    Label6.Caption := Ms(64);
    caption:=Ms(436);
    label16.Caption:='';

    if tipo>0 then      // Llistat Articles que no es fan servir / Cambiar codi
    begin
    AbreData( TDMcompras,DMCompras);

     if tipo=2 then
     begin
     caption:=Ms(478);
     panel6.Visible:=True;
     BtnPant.Visible:=False;
     BtnImp.Visible:=False;
     end
     else
     Begin
     Btnok.Visible:=False;
     caption:=Ms(92);
     end;

    CheckB.caption:=Ms(177)+Ms(101)+' Empresa '+emp_act+' '+Ms(216)+' '+any_act;
    panel1.Visible:=False;
    panel4.Visible:=False;
    Btnbuscar.Visible:=False;
    checkDato.items.Add(Ms(0));
    checkDato.items.Add(Ms(34));
     Panel5.Visible:=True;
    end
    else                 // Llistat Encarrecs
    begin
    checkDato.items.Add(Ms(197));
    checkDato.items.Add(Ms(34));
    checkdato.items.Add(Ms(125));
    end;
    checkDato.ItemIndex:=0;
    checkDato.caption:=Ms(138);
end;



procedure TFrmLisEnc.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);
    if tipo>0 then
    CierraData(DmCompras);
Action:=caFree;
end;



procedure TFrmLisEnc.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;



procedure TFrmLisEnc.btnOkClick(Sender: TObject);
var
trobat:boolean;
begin
if (edit5.Text='') or (edit6.text='') or (edit7.text='') then
exit;
     if (missatge(Label9.Caption+' '+Edit5.text+' '+label11.caption+' '+Edit6.text+' ?',Ms(105),application,mb_yesno +mb_iconquestion)<>6)
          or (missatge(Label14.Caption+' '+Edit8.text+' '+label10.caption+' '+Edit7.text+' ?',Ms(105),application,mb_yesno+ +mb_iconquestion+mb_defbutton2)<>6) then
     begin
     close;
     exit;
     end;

 trobat:=Dgeneral.ARTICULO.Locate('art_cod',Edit6.Text,[]);  //Codi nou existeix als articles
 label1.visible:=True;

    if trobat then   //Cod. nou existeix
      if missatge(Ms(0)+' '+Edit6.Text+' '+Ms(331)+' '+Ms(478)+' '+Edit5.text+' '+Ms(481),Ms(105)+', '+Ms(105)+', '+Ms(105)+' !!',application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
      exit;

          if not trobat then
          begin                 //Realiza los Cambios
          camp:='ART_COD';
                ModiArt(Dgeneral.ARTST.TableName);
                ModiArt(Dgeneral.ARTPROV.TableName);
                ModiArt(Dgeneral.ARTCLI.TableName);
                ModiArt(Dgeneral.ARTPREU.TableName);
                ModiArt(Dgeneral.ARTICULO.TableName);
                ModiArt(Dgeneral.ARTIM.TableName);
                ModiArt(Dgeneral.ARTIBAR.TableName);

                        //Eq.prod
              Dgeneral.ARTICULO.Locate('art_cod',Edit6.Text,[]);
              Dgeneral.ARTICULO.edit;
              Dgeneral.ARTICULO.fieldbyname('ART_CODP').asstring:=Edit7.Text;
              Dgeneral.ARTICULO.post;
           end;
                    camp:='LIN_ART';
                ModiArt(Dmalbaran.ALBLIN.TableName);  //Albarans venda
                ModiArt(Dmalbaran.FACLIN.TableName);  //Factura venda
                ModiArt(Dmcompras.ALBML.TableName);   //alb.Compra
                ModiArt(Dmcompras.ALBMLP.TableName);  //Comanda
                ModiArt(Dmcompras.FACML.TableName);   //Fac. Rebudes
                ModiArt(DGeneral.ALBMI.TableName);    //Incidencias
                ModiArt(Dmalbaran.CARGOS.TableName);  //Encarrecs amb text alb. venda

Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconExclamation);
edit5.text:='';
edit5.setfocus;
end;


procedure TFrmLisEnc.ModiArt(Taula: String);
begin
label1.Caption:= uppercase(Taula);
repaint;
   Bases.Query3.close;
   Bases.Query3.Sql.clear;
   Bases.Query3.Sql.Add('UPDATE '+'"'+Taula+'"'+' SET '+camp+'="'+Edit6.Text+'"');
   Bases.Query3.Sql.Add('WHERE '+camp+'="'+Edit5.Text+'"');
   Bases.Query3.ExecSql;

   if label1.Caption='ALBLIN.DB' then   //eq.prod
   begin
   Bases.Query3.close;
   Bases.Query3.Sql.clear;
   Bases.Query3.Sql.Add('UPDATE '+Taula+' SET LIN_ARTP'+'="'+Edit7.Text+'"');
   Bases.Query3.Sql.Add('WHERE LIN_ARTP'+'="'+Edit8.Text+'"');
   Bases.Query3.ExecSql;
   end;
end;




procedure TFrmLisEnc.FormActivate(Sender: TObject);
begin
     if tipo=2 then
     Edit5.SetFocus;
end;

procedure TFrmLisEnc.Edit5Enter(Sender: TObject);
begin
 label16.Caption:='';
 edit6.Text:='';
 edit7.text:='';
end;


procedure TFrmLisEnc.Edit5Exit(Sender: TObject);
begin
if (edit5.text='') or not (Dgeneral.ARTICULO.Locate('art_cod',Edit5.Text,[])) then
begin
Missatge(Ms(94)+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconExclamation);
edit5.text:='';
edit5.SetFocus;
Exit;
end;
        label16.Caption:=Dgeneral.ARTICULO.fieldbyname('ART_DES').asstring;
        Repaint;
Edit8.Text:=Dgeneral.ARTICULO.fieldbyname('ART_CODP').asstring;
end;


procedure TFrmLisEnc.Edit5KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


end.

