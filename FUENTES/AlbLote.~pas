unit AlbLote;

interface

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, Mask, Dbnum, Grids, DBGrids, StdCtrls, ExtCtrls, DBTables, DB,
  buscar1, DBCtrls, Editdate, DBEdate;


type
  TFrmAlbLote = class(TForm)
    Panel5: TPanel;
    Panel3: TPanel;
    Btnsalir: TSpeedButton;
    BtnAnular: TSpeedButton;
    DBGrid1: TDBGrid;
    Panel1: TPanel;
    Label2: TLabel;
    Label4: TLabel;
    Label5: TLabel;
    Label6: TLabel;
    Label7: TLabel;
    BtnModi: TSpeedButton;
    BtnOk: TSpeedButton;
    LOTE: TTable;
    DataLote: TDataSource;
    DBEdit3: TDBEdit;
    DBNum17: TDBNum;
    DBNum1: TDBNum;
    DBComboBox1: TDBComboBox;
    DBEditDate1: TDBEditDate;
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormCreate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1DrawColumnCell(Sender: TObject; const Rect: TRect;
      DataCol: Integer; Column: TColumn; State: TGridDrawState);
    procedure FormActivate(Sender: TObject);
    procedure BtnOkClick(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure BtnModiClick(Sender: TObject);
  private
    { Private declarations }
    CodArt:string;
    linea:integer;
     procedure Grabar;
     procedure NuevaLin(canti:real);
   public
    { Public declarations }
   total,Canti:real;
   ClaveA:string;
  end;

var
FrmAlbLote: TFrmAlbLote;


implementation

{$R *.DFM}
uses Idiomas, utils, DmAlbara, Ucrear, DmGeneral, DataBases;


procedure TFrmAlbLote.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmAlbLote.BtnAnularClick(Sender: TObject);
begin
if (lote.RecordCount=0) or (panel1.visible) then
Exit;
 if missatge(Ms(177)+' ?',Ms(105),application,mb_yesno + mb_iconexclamation)=6 then
 begin
   while not lote.Eof do
   LOTE.delete;
 end;
end;



procedure TFrmAlbLote.FormClose(Sender: TObject; var Action: TCloseAction);
begin
 LOTE.Close;
  Action := caFree;
end;


procedure TFrmAlbLote.FormCreate(Sender: TObject);
begin
Label6.caption:=Ms(620);
Label5.caption:=Ms(159)+'/'+Ms(200);
Label2.caption:=Ms(626);

dbgrid1.Columns[0].title.caption:=Ms(620);
dbgrid1.Columns[1].title.caption:=Ms(626);
dbgrid1.Columns[2].title.caption:=Label5.caption;
end;


procedure TFrmAlbLote.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
if (dbgrid1.focused) then
BtnModi.Click
else
perform(wm_nextdlgctl,0, 0);

    if key=#27 then
    begin
	if panel1.visible then
    	grabar;
    end;
end;


procedure TFrmAlbLote.DBGrid1DrawColumnCell(Sender: TObject;
  const Rect: TRect; DataCol: Integer; Column: TColumn;
  State: TGridDrawState);
begin
  if (gdSelected in State) then
  begin
  dbgrid1.Canvas.brush.color:=$00D96C00;;
  dbgrid1.Canvas.Font.color:=clwhite;
  dbgrid1.DefaultDrawColumnCell(rect,datacol,column,state);
  end;
end;


procedure TFrmAlbLote.Grabar;
begin
if (strtofloat(DBNUM17.text)+total>canti) then
begin
Missatge('Error '+Ms(200), Ms(105), Application, mb_ok+mb_iconHand);
DBNUM17.Setfocus;
Exit;
end;
    total:=total+LOTE.fieldbyname('LIN_UNI').asFloat;
LOTE.post;

if total<canti then  //fa una altre linea
Nuevalin(canti-total);

panel3.Enabled:=True;
dbgrid1.enabled:=True;
Panel1.visible:=False;
Dbgrid1.setfocus;
end;


procedure TFrmAlbLote.FormActivate(Sender: TObject);
begin
LOTE.open;
LOTE.filter:=LOTE.fieldbyname('LIN_CLAVE').FieldName+'='''+claveA+''''+'AND LIN_NL='+Inttostr(Tag);
CodArt:=trim(copy(caption,1,pos('-',caption)-1));
end;


procedure TFrmAlbLote.BtnOkClick(Sender: TObject);
begin
grabar;
end;


procedure TFrmAlbLote.DBGrid1DblClick(Sender: TObject);
begin
btnModi.click;
end;


procedure TFrmAlbLote.BtnModiClick(Sender: TObject);
begin
panel3.Enabled:=False;
dbgrid1.enabled:=False;
Panel1.visible:=True;

if LOTE.RecordCount=0 then
Nuevalin(canti);

LOTE.Edit;
total:=Canti-LOTE.fieldbyname('LIN_UNI').asFloat;
DBedit3.SetFocus;
end;


procedure TFrmAlbLote.NuevaLin(canti:real);
begin
linea:=0;
 dgeneral.LOTE.locate('LIN_CLAVE',ClaveA,[]);
    while not (dgeneral.LOTE.eof) and (dgeneral.LOTE.fieldbyname('lin_clave').asstring=claveA) do
    begin
    linea:=dgeneral.LOTE.fieldbyname('lin_num').asinteger;
    dgeneral.LOTE.next;
    end;
INC(linea);

LOTE.Append;
LOTE.fieldbyname('LIN_CLAVE').asstring:=ClaveA;
LOTE.fieldbyname('LIN_NUM').asinteger:= linea;
LOTE.fieldbyname('LIN_ART').asstring:=CodArt;
LOTE.fieldbyname('LIN_des').asstring:=copy(caption,pos('-',caption)+1,length(caption));
LOTE.fieldbyname('LIN_NL').asinteger:= tag;
LOTE.fieldbyname('LIN_UNI').asfloat:=canti;
LOTE.post;
end;


end.



