unit Mayor;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,Printers,
  ComCtrls, Grids,utils, DBGrids, EditConta, buscar1, Editdate, QRExport,
  QRPrntr;
  

type
  TFrmMayor = class(TForm)
    Panel3: TPanel;
    Salir: TSpeedButton;
    DBGrid1: TDBGrid;
    QueryCli: TQuery;
    DSCli: TDataSource;
    Panel4: TPanel;
    Label4: TLabel;
    Label7: TLabel;
    Edit2: TEditConta;
    DBserie: TEdit;
    Animate1: TAnimate;
    BtnBuscar: Tbuscar1;
    Panel7: TPanel;
    EditDate2: TEditDate;
    EditDate1: TEditDate;
    Label3: TLabel;
    Label2: TLabel;
    Label10: TLabel;
    BtnImp: TSpeedButton;
    BtnMas: TSpeedButton;
    BtnMen: TSpeedButton;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure btnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DBGrid1Enter(Sender: TObject);
    procedure DBGrid1Exit(Sender: TObject);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1TitleClick(Column: TColumn);
    procedure FormActivate(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure Edit2Exit(Sender: TObject);
    procedure Edit2Enter(Sender: TObject);
    procedure Edit2KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure EditDate1KeyPress(Sender: TObject; var Key: Char);
    procedure BtnImpClick(Sender: TObject);
    procedure EditDate1Enter(Sender: TObject);
    procedure BtnMasClick(Sender: TObject);
    procedure BtnMenClick(Sender: TObject);
  private
    { Private declarations }
    doc_ini,orden:string;
    saldo:real;
    hay_mas,hay_dato:boolean;
    procedure CreaQuery(Ant:boolean);
    procedure SaldoIni;
    procedure NomCta;
public
    { Public declarations }
 crea:Integer;
 end;

var
     FrmMayor: TFrmMayor;

implementation

{$R *.DFM}
uses Idiomas,Ucrear, DmGeneral,  DataBases,DmContab, PlanGc, General,
  Apuntes, RepMayor;


procedure TFrmMayor.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
   close;

if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
end;


procedure TFrmMayor.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmMayor.FormCreate(Sender: TObject);
begin
AbreData( TDMConta,DMConta);
SaldoIni;
orden:='LIN_FEC';
caption:=Ms(383);

 editDate1.text:=Bases.Empresa.fieldbyname('G_FEI').asstring;
 editDate2.text:=Bases.Empresa.fieldbyname('G_FEF').asstring;

dbgrid1.Columns[0].title.caption:=Ms(401);
dbgrid1.Columns[1].title.caption:=Ms(197);
dbgrid1.Columns[3].title.Caption:=Ms(143)+' '+Ms(401);
dbgrid1.Columns[4].title.caption:=Ms(387);
dbgrid1.Columns[5].title.caption:=Ms(388);
dbgrid1.Columns[7].title.caption:=COPY(Ms(417),1,6);

    BtnBuscar.Camps.clear;
	BtnBuscar.Datasource:= DGeneral.DataCuenta;
	BtnBuscar.Camps.Add('+0 '+Ms(0));
   	BtnBuscar.Camps.Add('+1 '+Ms(36));
   	BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := DGeneral.Cuenta.Fields[1];
    label7.caption:=Ms(0);
    Label4.Caption := Ms(380);
    label10.caption:=Ms(197);
end;


procedure TFrmMayor.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DMConta);
Action:=caFree;
FrmMayor:=nil;
end;


procedure TFrmMayor.DBGrid1Enter(Sender: TObject);
begin
keypreview:=False;
end;


procedure TFrmMayor.DBGrid1Exit(Sender: TObject);
begin
keypreview:=True;
end;



procedure TFrmMayor.CreaQuery(Ant:boolean);
var
tot_deb:real;
i:Integer;
nom_camp:string;
begin
animate1.active:=True;
saldo:=0;

  if (EditDate1.Text>'01/01/'+any_act) or (EditDate2.Text<'31/12/'+any_act)
       and (Ant) then  //busca el saldo inicial
  saldo:=CrearSAldo(Dmconta.Diario,Dbserie.Text,Edit2.Text,EditDate1.text,'');

Querycli.close;
Querycli.sql.clear;
Querycli.sql.add('SELECT * FROM Diario WHERE (LIN_CTA='''+Edit2.text+''')');

  if (EditDate1.Text>'01/01/'+any_act) or (EditDate2.Text<'31/12/'+any_act) then
  begin
    QueryCli.sql.add('AND (LIN_FEC >="'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
    QueryCli.sql.add('AND (LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
  end;
QueryCli.sql.add('AND (LIN_SER='''+Dbserie.text+''')');

if UPPERCASE(orden)='LIN_FEC' then
Querycli.SQL.Add('Order by lin_fec,lin_doc')
else
Querycli.SQL.Add('Order by '+orden);

Querycli.open;
	animate1.active:=False;
    	   if (Querycli.Eof) and not (hay_mas) then // no hay datos
	    begin
	    Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
            edit2.setfocus;
            Exit;
	    end;

             if (Querycli.Eof) and (hay_mas) then
             Exit;

   hay_dato:=True;
 	SaldoIni;

 Bases.TrasApun.DisableControls;

 tot_deb:=saldo;
   while not QueryCli.eof do
   begin
   Bases.TrasApun.append;
       for I:=0 to QueryCli.FieldCount-1 do
       begin
       nom_camp:=uppercase( QueryCli.Fields[I].FieldName);
       	  if (nom_camp<>'LIN_SAL') then
          Bases.TrasApun.Fieldbyname(nom_camp).asstring:=QueryCli.Fields[I].asstring;
       end;
   Bases.TrasApun.fieldbyname('lin_sal').asfloat:=tot_deb+(Querycli.fieldbyname('lin_deb').asFloat-QueryCli.fieldbyname('lin_hab').asfloat);
   Bases.TrasApun.fieldbyname('lin_sal').asString:=FloattostrF( Bases.TrasApun.fieldbyname('lin_sal').asfloat,ffFixed, 12, totDec);

	tot_deb:=Bases.TrasApun.fieldbyname('lin_sal').asfloat;
   Bases.TrasApun.post;
   Querycli.Next;
   end;
         Bases.TrasApun.First;
	 Bases.TrasApun.EnableControls;
    if doc_ini<>'' then
    Bases.TrasApun.locate('LIN_DOC',doc_ini,[]);

   if ant then
   dbgrid1.setfocus;
end;



procedure TFrmMayor.SaldoIni;
begin
    Bases.TrasApun.close;
    Bases.TrasApun.EmptyTable;
    Bases.TrasApun.Open;
end;


procedure TFrmMayor.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
	if key=#27 then
	EditDate1.setfocus;
if key=#13 then
DBGrid1DblClick(Self);
end;


procedure TFrmMayor.DBGrid1TitleClick(Column: TColumn);
begin
with dbgrid1 do
begin
	if (querycli.State=dsInactive) then
	Exit;
 orden:=column.FieldName;
 CreaQuery(False);
end;
end;


procedure TFrmMayor.FormActivate(Sender: TObject);
begin
 if dbserie.text='B' then
 panel3.color:=$00719FFF;
end;



procedure TFrmMayor.DBGrid1DblClick(Sender: TObject);
begin
FrmApuntes:=TFrmApuntes.create(self);
FrmApuntes.DbSerie := dbserie.Text;
   with FrmApuntes do
   try
   doc_ini:=bases.Trasapun.fieldbyname('LIN_DOC').asstring;
   hay_num:=doc_ini;
   showmodal;
   finally
   free;
   end;
        if crea=6 then
        begin
        CreaQuery(False);
        crea:=0;
        end;
end;



procedure TFrmMayor.Edit2Exit(Sender: TObject);
begin
if Edit2.text='' then
Exit;
   if not dgeneral.Cuenta.Locate('G_COD',Edit2.Text,[]) then
   begin
   Missatge(Edit2.text+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconstop);
   Edit2.text:='';
   Edit2.setfocus;
   end
   else
   begin
    NomCta;
   doc_ini:='';
   dbgrid1.Enabled:=True;
   CreaQuery(True);
   end;
end;


procedure TFrmMayor.NomCta;
begin
    Edit2.text:=Dgeneral.cuenta.fieldbyname('G_COD').asstring;
    label7.caption:=Dgeneral.cuenta.fields[1].asstring;
    repaint;
end;

procedure TFrmMayor.Edit2Enter(Sender: TObject);
begin
SaldoIni;
end;

procedure TFrmMayor.Edit2KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if ORD(key) =27 then
 editDate1.setfocus;

 if (ORD(key)=113) then
 btnbuscar.SearchBtnClick(Self);

 if key=116 then  //f5
 begin
 panel7.visible:=not(panel7.visible);
 	if Panel7.visible then
        begin
        dbserie.Text:='A';
	panel4.color:=clBtnFace;
        end
        else
        begin
        dbserie.text:='B';
	panel4.color:=$00719FFF;
        end;
 end;
end;


procedure TFrmMayor.EditDate1KeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
   close;
end;



procedure TFrmMayor.BtnImpClick(Sender: TObject);
var
aQRepMayor:TQRepMayor;
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;
  
    bases.Trasapun.DisableControls;
    bases.TrasApun.First;
try
aQRepMayor:=TQRepMayor.Create(nil);
aQRepMayor.PrinterSettings.PrinterIndex:=ImpLis;
aQRepMayor.ReportTitle:=caption;
aQRepMayor.Qrlabel1.caption:=caption;
aQRepMayor.Qrlabel4.caption:=Ms(143);
aQRepMayor.Qrlabel7.caption:=Ms(197);
aQRepMayor.Qrlabel5.caption:=Ms(401);
aQRepMayor.QRLabel18.Caption:=nom_act;
aQRepMayor.QRlabel9.caption:='';
aQRepMayor.Qrlabel11.caption:='';
aQRepMayor.qrlabeldes.caption:=Ms(172)+editDate1.text+' a '+editDate2.text;
aQRepMayor.QrBand4.Enabled:=False;
aQRepMayor.lb_debe.caption:=Ms(387);
aQRepMayor.lb_haber.caption:=Ms(388);
aQRepMayor.QrExpr18.expression:='';
aQRepMayor.QRlabel8.caption:='';
aQRepMayor.QrExpr11.autosize:=True;
aQRepMayor.QrExpr3.autosize:=True;
aQRepMayor.Dataset:=Bases.TrasApun;
    aQRepMayor.Print;
    aQRepMayor.free;
except
end;
bases.TrasApun.EnableControls;
end;



procedure TFrmMayor.EditDate1Enter(Sender: TObject);
begin
 hay_mas:=False;
 dbgrid1.Enabled:=False;
end;



procedure TFrmMayor.BtnMasClick(Sender: TObject);
begin
if Edit2.Text='' then
Exit;

 hay_mas:=True;
 doc_ini:='';
 hay_dato:=False;
dgeneral.Cuenta.Locate('G_COD',Edit2.Text,[]);
    while not (hay_dato) and not (dgeneral.Cuenta.eof) do
    begin
      dgeneral.Cuenta.next;
      NomCta;
         if Dmconta.DIARIO.Locate('LIN_CTA',Edit2.Text,[]) then
         CreaQuery(True);
    end;
end;



procedure TFrmMayor.BtnMenClick(Sender: TObject);
begin
if Edit2.Text='' then
Exit;

 hay_mas:=True;
 doc_ini:='';
 hay_dato:=False;
dgeneral.Cuenta.Locate('G_COD',Edit2.Text,[]);
    while not (hay_dato) and not (dgeneral.Cuenta.bof) do
    begin
      dgeneral.Cuenta.prior;
      NomCta;
          if Dmconta.DIARIO.Locate('LIN_CTA',Edit2.Text,[]) then
          CreaQuery(True);
    end;
end;


end.

