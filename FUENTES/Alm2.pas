unit Alm2;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, 
  ComCtrls, Grids, DBGrids, buscar1, Editdate,Variants, Printers, Keyboard,
  EditGrid;

type
  TFrmAlm2 = class(TForm)
    Panel2: TPanel;
    Label18: TLabel;
    BtnSalir: TSpeedButton;
    Btnok: TSpeedButton;
    Panel1: TPanel;
    Keyboard1: TKeyboard;
    Brntecla: TSpeedButton;
    EditCop: TEdit;
    Label1: TLabel;
    BtnAnular: TSpeedButton;
    Edit1: TEdit;
    Gridlin: TEditGrid;
    DBGrid1: TDBGrid;
    btnflecha1: TSpeedButton;
    btnFlecha: TSpeedButton;
    BtnImp: TSpeedButton;
    procedure BtnSalirClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BrnteclaClick(Sender: TObject);
    procedure Edit1Enter(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure GridlinGetCellColor(Sender: TObject; ARow, Acol: Integer;
      AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
    procedure GridlinGetCellAlignment(Sender: TObject; ARow, ACol: Integer;
      var HorAlignment: TAlignment; var VerAlignment: TVerticalAlignment);
    procedure BtnokClick(Sender: TObject);
    procedure btnFlechaClick(Sender: TObject);
    procedure btnflecha1Click(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
  private
    { Private declarations }
       Tlineas: TTable;
       numFac, num_lin,serie,fecha:string;
       posg:integer;
  public
    { Public declarations }
  end;

var
    FrmAlm2: TFrmAlm2;

implementation

{$R *.DFM}
uses DataBases,Utils, Ucrear , Idiomas, DmGeneral, CodiCen, Repeti3,
Pedido2, DmCompra, General,RepFraCompra;


procedure TFrmAlm2.BtnSalirClick(Sender: TObject);
begin
  close;
end;


procedure TFrmAlm2.FormActivate(Sender: TObject);
begin
Tlineas:=Dgeneral.Materia;
Btnsalir.Caption:=uppercase(Ms(7));

bases.query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\MATERIA.db"');
Bases.Query3.sql.add('WHERE LIN_ACT=True');
Bases.Query3.SQL.Add('Order by LIN_FEC,LIN_ART');
Bases.Query3.open;
Bases.Query3.last;
end;


procedure TFrmAlm2.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
end;


procedure TFrmAlm2.FormCreate(Sender: TObject);
begin
AbreData( TDMcompras,DMCompras);
fecha:= datetostr(date);
     Bases.Terminal.locate('EM_TER',frm_general.term,[]);
serie:=Bases.Terminal.fieldbyname('EM_SER1').asstring;
TacProv:=Bases.Terminal.fieldbyname('EM_PROV').asstring;

dbgrid1.Columns[0].title.Caption:=Uppercase(Ms(197));
dbgrid1.Columns[3].title.Caption:=Uppercase(Ms(34));
dbgrid1.Columns[6].title.Caption:=Uppercase(Ms(200));

GridLin.Cells[0,0]:='Art.';
GridLin.Cells[1,0]:=Ms(34);
GridLin.Cells[2,0]:=Ms(159);
GridLin.Cells[3,0]:='Env.';
GridLin.Cells[4,0]:=Ms(200);
end;



procedure TFrmAlm2.FormClose(Sender: TObject; var Action: TCloseAction);
begin
 CierraData(DmCompras);
TacProv:='';
 Action := caFree;
end;


procedure TFrmAlm2.BrnteclaClick(Sender: TObject);
begin
Keyboard1.Visible:=not(Keyboard1.visible);
end;


procedure TFrmAlm2.Edit1Enter(Sender: TObject);
var
trobat,hay_qr:boolean;
begin
numFac:= copy(EditCop.text,1,pos('.',Editcop.text)-1);
num_lin:= copy(EditCop.text,pos('.',Editcop.text)+1,length(editcop.text));

try
trobat:=Dmcompras.ALBML.locate('LIN_CLAVE'+';'+'LIN_NUM',vararrayof([numFac,num_lin]),[]);
hay_qr:=False;

if not trobat then
begin
Bases.queryCli.sql.clear;
Bases.QueryCli.sql.add('SELECT LIN_CLAVE,LIN_NUM,LIN_ART,LIN_DES,LIN_ENV FROM'+  '"'+unitat+'\FACWIN\'+emp_act+'\'+inttostr(strtoint(any_act)-1)+'\ALBML.db"');
Bases.QueryCli.sql.add('WHERE (LIN_CLAVE'+'='''+numFac+''')');
Bases.QueryCli.sql.add('AND (LIN_NUM'+'='''+num_lin+''')');
Bases.QueryCli.open;
       if not Bases.QueryCli.eof then
       trobat:=True;
hay_qr:=trobat;
end;

if trobat then
begin
posg:=Gridlin.Rowcount-1;
  Gridlin.Cells[2,posg]:='1';
  Gridlin.Cells[4,posg]:='1';
  Gridlin.Cells[6,posg]:=num_lin;
  if hay_qr then
  begin
  Gridlin.Cells[0,posg]:=Bases.queryCli.fieldbyname('LIN_ART').asstring;
  Gridlin.Cells[1,posg]:=Bases.queryCli.FieldByName('LIN_DES').AsString;
  Gridlin.Cells[3,posg]:=Bases.queryCli.FieldByName('LIN_ENV').AsString;
  end
  else
  begin
  Gridlin.Cells[0,posg]:=Dmcompras.ALBML.fieldbyname('LIN_ART').asstring;
  Gridlin.Cells[1,posg]:=Dmcompras.ALBML.FieldByName('LIN_DES').AsString;
  Gridlin.Cells[3,posg]:=Dmcompras.ALBML.FieldByName('LIN_ENV').AsString;
        //Mira la caducidad dels productes de l'any en curs
       if dgeneral.lote.Locate('LIN_CLAVE'+';'+'LIN_ART',vararrayof([numFac,Gridlin.Cells[0,posg]]),[]) then
       begin
         if (dgeneral.lote.fieldbyname('LIN_FEC').asstring<>'') and  (dgeneral.lote.fieldbyname('LIN_FEC').asdatetime<date) then
         Missatge(uppercase(Gridlin.Cells[1,posg]+' '+Ms(626))+': '+datetostr(date), Ms(105)+', '+Ms(105)+' !', Application, mb_ok+mb_iconhand);
       end;
  end;
       if (Gridlin.Cells[3,posg]<>'') and (Gridlin.Cells[3,posg]<>'0') then
       Gridlin.Cells[4,posg]:=Gridlin.Cells[3,posg];

  if hay_qr then
  begin
  Gridlin.Cells[5,posg]:=Bases.queryCli.FieldByName('LIN_CLAVE').AsString;
     Bases.queryCli.sql.clear;
     Bases.QueryCli.sql.add('SELECT LIN_FEC FROM'+  '"'+unitat+'\FACWIN\'+emp_act+'\'+inttostr(strtoint(any_act)-1)+'\LOTES.db"');
     Bases.QueryCli.sql.add('WHERE (LIN_CLAVE'+'='''+numFac+''')');
     Bases.QueryCli.sql.add('AND (LIN_ART'+'='''+Gridlin.Cells[0,posg]+''')');
     Bases.QueryCli.open;
         if not  (Bases.QueryCli.eof) and  (Bases.QueryCli.fieldbyname('LIN_FEC').asdatetime<date) then
         Missatge(uppercase(Gridlin.Cells[1,posg]+' '+Ms(626))+': '+datetostr(date), Ms(105)+', '+Ms(105)+' !', Application, mb_ok+mb_iconhand);
  end
  else
  Gridlin.Cells[5,posg]:=Dmcompras.ALBML.FieldByName('LIN_CLAVE').AsString;

  Gridlin.RowCount := Gridlin.RowCount +1;
end;
except
end;
    EditCop.Text:='';
    EditCop.SetFocus;
end;



procedure TFrmAlm2.BtnAnularClick(Sender: TObject);
begin
if Gridlin.RowCount=2 then
Gridlin.EmptyAll
else
begin
Gridlin.RemoveRow;
if Gridlin.Cells[1,Gridlin.RowCount-1]<>'' then  //crea línea
gridlin.RowCount := gridlin.RowCount +1;
Gridlin.Row:=  gridlin.RowCount-1;
end;
end;


procedure TFrmAlm2.GridlinGetCellColor(Sender: TObject; ARow,
  Acol: Integer; AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
begin
Afont.Color:=ClBlack;
    if (Arow>0) and (gdFocused in AState) then
    begin
    ABrush.color:=$00D96C00;
    Afont.Color:=Clwhite;
    end;
end;


procedure TFrmAlm2.GridlinGetCellAlignment(Sender: TObject; ARow,
  ACol: Integer; var HorAlignment: TAlignment;
  var VerAlignment: TVerticalAlignment);
begin
	 if Acol<=1 then
	 HorAlignment:=taLeftJustify
	 else
	 HorAlignment:=taRightJustify;
end;



procedure TFrmAlm2.BtnokClick(Sender: TObject);
Var
i:integer;
num_lin:real;
begin
i:=1;
Bases.QueryCli.close;
Bases.QueryCli.sql.clear;
Bases.QueryCli.sql.add('SELECT * FROM'+'"'+unitat+'\FACWIN\'+emp_act+'\MATERIA.db"');
Bases.QueryCli.sql.add('ORDER BY LIN_NL');
Bases.QueryCli.open;
Bases.QueryCli.Last;
num_lin:= Bases.QueryCli.FieldByname('LIN_NL').asfloat+1;

with Gridlin do
begin
while i <= RowCount-1 do
begin
   if Cells[0,i]<>'' then
   begin
   Tlineas.append;
   Tlineas.FieldByName('LIN_FEC').Asdatetime := date();
   Tlineas.FieldByName('LIN_ART').AsString := Cells[0,i];
   Tlineas.FieldByName('LIN_DES').AsString := Cells[1,i];
   Tlineas.FieldByName('LIN_CAN').AsString := Cells[4,i];
   Tlineas.FieldByName('LIN_ST').AsString := Cells[4,i];
   Tlineas.FieldByName('LIN_UNI').AsString := Cells[2,i];
   Tlineas.FieldByName('LIN_ENV').AsString := Cells[3,i];
   Tlineas.FieldByName('LIN_CLAVE').AsString:= Cells[5,i];
   Tlineas.FieldByname('LIN_NUM').asstring:=Cells[6,i];
   Tlineas.FieldByName('LIN_ACT').Asboolean:=True;
   Tlineas.FieldByname('LIN_NL').asFloat:= num_lin;
   Tlineas.Post;
     num_lin:=num_lin+1;
   end;
     INC(i);
end;
end;
   close;
end;



procedure TFrmAlm2.btnFlechaClick(Sender: TObject);
begin
  if not Bases.Query3.bof then
  Bases.Query3.Prior;
end;


procedure TFrmAlm2.btnflecha1Click(Sender: TObject);
begin
  if not Bases.Query3.eof then
  Bases.Query3.Next;
end;



procedure TFrmAlm2.BtnImpClick(Sender: TObject);
VAR
 aQRepFraCompra:TQRepfraCompra;
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

aQRepFraCompra:=TQRepFraCompra.Create(nil);
aQRepFraCompra.PrinterSettings.PrinterIndex:=ImpLis;
aQRepFraCompra.Dataset:=Bases.Query3;
aQRepFraCompra.QRGroup1.Enabled:=False;
aQRepFraCompra.QRExpr5.Enabled:=False;
aQRepFraCompra.QRExpr3.Expression:='lin_env';
aQRepFraCompra.QRExpr6.Expression:='';
aQRepFraCompra.QRExpr8.Expression:='';
aQRepFraCompra.QRExpr12.Expression:='';
aQRepFraCompra.QRlabel2.caption:=Ms(197);
aQRepFraCompra.QRlabel17.caption:='Activa';
aQRepFraCompra.QRlabel11.caption:='';
aQRepFraCompra.QRExpr7.Expression:='lin_st';
aQRepFraCompra.QRlabel19.caption:=Ms(200);
aQRepFraCompra.QRlabel18.caption:='';
aQRepFraCompra.QRlabel13.caption:='';
aQRepFraCompra.QRlabel8.caption:='';
aQRepFraCompra.QRlabeldes.caption:='';
aQRepFraCompra.QRlabel5.caption:=nom_act;
aQRepFraCompra.Preview;
aQRepFraCompra.free;
end;




end.

