unit Telefono2;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms,
  Dialogs, Db, DBTables, Buttons, DBCtrls, Grids, DBGrids, Mask,
  StdCtrls, ExtCtrls,Variants, buscar1;

type
  TFrmTel2 = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnImp: TSpeedButton;
    BtnAnular: TSpeedButton;
    btnSalir: TSpeedButton;
    ComboGrup: TDBLookupComboBox;
    Label2: TLabel;
    BtnNueva: TSpeedButton;
    DBGrid1: TDBGrid;
    BtnVer: TSpeedButton;
    Query1: TQuery;
    DataSource1: TDataSource;
    Panel1: TPanel;
    Edit2: TEdit;
    Label1: TLabel;
    btnBuscar: Tbuscar1;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormCreate(Sender: TObject);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
    procedure ComboGrupExit(Sender: TObject);
    procedure BtnVerClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1DrawColumnCell(Sender: TObject; const Rect: TRect;
      DataCol: Integer; Column: TColumn; State: TGridDrawState);
    procedure DataSource1DataChange(Sender: TObject; Field: TField);
    procedure BtnAnularClick(Sender: TObject);
    procedure btnImpClick(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
  private
    { Private declarations }
    procedure CreaQuery;
    procedure VerTexto;
    procedure ModiTel(tipo:Integer);
  public
    { Public declarations }
  end;

var
    FrmTel2: TFrmTel2;

implementation

{$R *.DFM}
uses  RepGrup,utils, Idiomas, DataBases, Ucrear, Telefono, RepTel;



procedure TFrmTel2.FormKeyPress(Sender: TObject; var Key: Char);
begin
 if (key = #13) then
 perform(wm_nextdlgctl,0, 0);
End;




procedure TFrmTel2.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmTel2.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=CaFree;
end;



procedure TFrmTel2.FormCreate(Sender: TObject);
begin
   BtnBuscar.Datasource:= Bases.DATAAVISOT;
   BtnBuscar.Camps.Add('+0 '+Ms(0));
   BtnBuscar.Camps.Add('+1 '+Ms(2));
   BtnBuscar.Camps.Add('+3 '+'Tel.');
   BtnBuscar.Field := Bases.AVISOT.Fields[1];

   dbgrid1.Columns[0].title.Caption:=Ms(2);
   dbgrid1.Columns[1].title.caption:=Ms(42);
   dbgrid1.Columns[2].title.caption:=Ms(61);
caption:=Ms(471);

label1.Caption:=Ms(173);
label2.Caption:=Ms(61)+' de '+Ms(42);
end;



procedure TFrmTel2.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;

 if ord(key)=32 then
 begin
 (Sender as TDBLookupComboBox).KeyValue:=0;
  key:=#0;
 end;
end;



procedure TFrmTel2.ComboGrupExit(Sender: TObject);
begin
CreaQuery;
end;



procedure TFrmTel2.CreaQuery;
begin
Bases.AVISOT.Refresh;
Query1.close;
Query1.Databasename:=unitat+'\facwin';
Query1.sql.clear;
Query1.sql.add('SELECT G_COD, G_NOM, G_TE1, G_DES,G_CLI FROM AVISOT,AVISOG');
Query1.sql.add('WHERE G_TIP=AVISOG.G_COD');

    if (ComboGrup.KeyValue<>'0') and (ComboGrup.KeyValue<>null) then
    Query1.sql.add('AND (G_TIP= "' +inttostr(ComboGrup.KeyValue) +'")' );

Query1.SQL.Add('ORDER BY G_DES,G_CLI,G_NOM');
Query1.open;
  VerTexto;
Dbgrid1.SetFocus;
end;


procedure TFrmTel2.BtnVerClick(Sender: TObject);
begin
  ModiTel((Sender as TSpeedButton).Tag);
end;



procedure TFrmTel2.ModiTel(tipo:Integer);
begin
FrmTel:=TFrmTel.create(self);
       if tipo=1 then  //modificar
       FrmTel.edit1.text :=Query1.fieldbyname('g_cod').asString;
   with FrmTel do
   try
   showmodal;
   finally
   free;
   end;
      CreaQuery;
end;




procedure TFrmTel2.FormActivate(Sender: TObject);
begin
CreaQuery;
end;



procedure TFrmTel2.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
Combogrup.SetFocus;

if (Query1.recordCount>0) and (key=#13) then
ModiTel(1);
end;




procedure TFrmTel2.DBGrid1DrawColumnCell(Sender: TObject;
  const Rect: TRect; DataCol: Integer; Column: TColumn;
  State: TGridDrawState);
begin
  if (gdSelected in State) then
  begin
  (Sender as TDBGrid).Canvas.brush.color:=$00D96C00;
  (Sender as TDBGrid).Canvas.Font.color:=clwhite;
  (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
  end;
end;


procedure TFrmTel2.VerTexto;
begin
if (Query1.recordCount=0) then
Exit;
Bases.AVISOT.Locate('G_COD',Query1.fieldbyname('g_cod').asString,[]);
edit2.text:= Bases.AVISOT.fieldbyname('G_TEX').asString;
end;


procedure TFrmTel2.DataSource1DataChange(Sender: TObject; Field: TField);
begin
VerTexto;
end;



procedure TFrmTel2.BtnAnularClick(Sender: TObject);
begin
if (Query1.recordCount=0) then
Exit;
     if missatge(Ms(42)+' '+Query1.fieldbyname('G_NOM').asString+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
     begin
     Bases.AVISOT.locate('G_COD',Query1.fieldbyname('G_COD').asString,[]);
     Bases.AVISOT.Delete;
     CreaQuery;
     end;
end;



procedure TFrmTel2.btnImpClick(Sender: TObject);
var
   aQRepTel:TQRepTel;
begin
Bases.Query1.close;
Bases.Query1.sql.clear;
Bases.Query1.sql.add('SELECT * FROM "'+unitat+'\Facwin\AVISOT.db"');

    if (ComboGrup.KeyValue<>'0') and (ComboGrup.KeyValue<>null) then
    Bases.Query1.sql.add('WHERE (G_TIP="' +inttostr(ComboGrup.KeyValue) +'")' );

Bases.Query1.SQL.Add('ORDER BY G_CLI,G_NOM');
Bases.Query1.open;

    aQRepTel:=TQRepTel.Create(nil);
    aQRepTel.PrinterSettings.PrinterIndex:=ImpLis;
    aQRepTel.QrLabel1.caption:=Ms(282)+Ms(42);
    aQRepTel.Preview;     
    aQRepTel.free;
end;


procedure TFrmTel2.btnBuscarClick(Sender: TObject);
begin
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmTel2.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnBuscarClick(Sender);
end;




end.
