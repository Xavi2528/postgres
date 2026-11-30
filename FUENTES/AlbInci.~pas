unit AlbInci;

interface

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, Mask, Dbnum, Grids, DBGrids, StdCtrls, ExtCtrls, DBTables, DB, Variants,
  buscar1, DBCtrls, Editdate,printers;


type
  TFrmAlbIn = class(TForm)
    Panel3: TPanel;
    Btnsalir: TSpeedButton;
    BtnAnular: TSpeedButton;
    BtnTools: TSpeedButton;
    DBGrid1: TDBGrid;
    QueryCli: TQuery;
    DSCli: TDataSource;
    BtnInf: TSpeedButton;
    Panel1: TPanel;
    BtnPantalla: TSpeedButton;
    BtnImp: TSpeedButton;
    EditDate1: TEditDate;
    EditDate2: TEditDate;
    Label10: TLabel;
    Label6: TLabel;
    Label3: TLabel;
    Btnine: TSpeedButton;
    procedure BtnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnAnularClick(Sender: TObject);
    procedure BtnToolsClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormActivate(Sender: TObject);
    procedure BtnInfClick(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
    procedure BtnPantallaClick(Sender: TObject);
    procedure BtnineClick(Sender: TObject);
  private
    { Private declarations }
    procedure ExecQuery(printar:bool);
   public
    { Public declarations }
  end;

var
      FrmAlbIn: TFrmAlbIn;


implementation

{$R *.DFM}
uses Idiomas,utils,DmAlbara, Ucrear, DmGeneral,DataBases,Repinci, General,articulo;


procedure TFrmAlbIn.BtnSalirClick(Sender: TObject);
begin
close;
end;

procedure TFrmAlbIn.FormCreate(Sender: TObject);
var
camp:string;
begin
Btnine.Caption:=Ms(228)+'/'+Ms(94)+#13+Ms(156);
label3.Caption:=Ms(197);
camp:='ART_COD';

   Querycli.sql.clear;
    Querycli.sql.add('SELECT LIN_FEC,LIN_CLAVE,LIN_ART,LIN_CAN,LIN_IN,ART_DES FROM ALBMI,ARTICLES WHERE (LIN_ART='+camp+')');
    Querycli.SQL.Add('Order by LIN_FEC');
    Querycli.open;

caption:=Ms(262);
dbgrid1.columns[0].title.caption:=Ms(197);
dbgrid1.columns[1].title.caption:=Ms(150);
dbgrid1.columns[3].title.caption:=Ms(34);
dbgrid1.columns[2].title.caption:=Ms(94);
dbgrid1.columns[4].title.caption:='Nº '+Ms(140);
dbgrid1.columns[5].title.caption:=Ms(227);
end;


procedure TFrmAlbIn.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;

procedure TFrmAlbIn.FormKeyPress(Sender: TObject; var Key: Char);
begin
 if key=#27 then
 close;
 if (key=#13) then
   if not (Panel1.Visible) then
   BtnTools.click
   else
   perform(wm_nextdlgctl,0, 0);
end;

procedure TFrmAlbIn.BtnAnularClick(Sender: TObject);
begin
if (Querycli.RecordCount=0) then
Exit;

if dGeneral.ALBMI.locate('LIN_CLAVE'+';'+'LIN_ART',vararrayof([Querycli.fieldbyname('LIN_CLAVE').asstring,Querycli.fieldbyname('LIN_ART').asstring]),[]) then
begin
frm_general.incide:='';
dGeneral.ALBMI.delete;
Querycli.Close;
Querycli.open;
end;
end;


procedure TFrmAlbIn.BtnToolsClick(Sender: TObject);
begin
if (Querycli.RecordCount=0) then
Exit;

frm_general.incide:=Querycli.fieldbyname('LIN_ART').asstring;
frm_general.MostrarNoModal(TFrm_articulo,'Frm_articulo');
end;


procedure TFrmAlbIn.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=CaFree;
end;


procedure TFrmAlbIn.FormActivate(Sender: TObject);
begin
if Querycli.Active then
if (Querycli.RecordCount>0) and (frm_general.incide='S') then
BtnAnular.Click;
end;

procedure TFrmAlbIn.BtnInfClick(Sender: TObject);
begin
Editdate1.Text:=  Querycli.fieldbyname('LIN_FEC').asstring;
Editdate2.Text:=Editdate1.Text;
Panel1.Visible:=True;
Editdate1.SetFocus;
end;


procedure TFrmAlbIn.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;

procedure TFrmAlbIn.BtnPantallaClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmAlbIn.ExecQuery(printar:bool);
var
i:Integer;
aQRepInInci: TQRepInInci;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

   Bases.Query3.Close;
   Bases.query3.sql.clear;
   Bases.Query3.sql.add('SELECT LIN_FEC,LIN_CLAVE,LIN_ART,LIN_CAN,LIN_IN,ART_DES FROM ALBMI,ARTICLES');
   Bases.Query3.sql.add('WHERE LIN_ART=ART_COD');
   Bases.Query3.sql.add('AND ( LIN_FEC >="'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
   Bases.Query3.sql.add('AND ( LIN_FEC <="'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
   Bases.Query3.sql.add('order by LIN_ART');
   Bases.Query3.open;

aQRepInInci:=TQRepInInci.Create(nil);
aQRepInInci.PrinterSettings.PrinterIndex:=ImpLis;
aQRepInInci.QRLabel2.Caption:=Ms(197);
aQRepInInci.QRLabel1.Caption:=caption;
aQRepInInci.QRLabel3.Caption:=Ms(227);
aQRepInInci.QRLabel5.Caption:=nom_act;
               if printar then
               begin
               aQRepInInci.Print;
               aQRepInInci.free;
               end
               else
               begin
               aQRepInInci.Preview; //per Pantalla
               aQRepInInci.free;
               application.ProcessMessages;
               end;
panel1.Visible:=False;
dbgrid1.setfocus;
end;




procedure TFrmAlbIn.BtnineClick(Sender: TObject);
begin
   Querycli.sql.clear;
   Querycli.sql.add('SELECT LIN_FEC,LIN_CLAVE,LIN_ART,LIN_CAN,LIN_IN FROM ALBMI Order by LIN_FEC');
   Querycli.open;
Dbgrid1.SetFocus;
end;



end.



