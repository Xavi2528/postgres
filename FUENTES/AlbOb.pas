unit AlbOb;

interface

uses
  Windows, Messages, SysUtils, Classes, buscar1, Buttons, Dbnum, StdCtrls,
  Mask, DBCtrls, DBEditConta, Controls, ExtCtrls, Forms, Grids, DBGrids,
 DBTables, DB,Variants;

type
  TFrmAlbOb = class(TForm)
    Panel2: TPanel;
    Label6: TLabel;
    Label7: TLabel;
    Panel3: TPanel;
    DBGrid1: TDBGrid;
    btnflecha1: TSpeedButton;
    btnFlecha: TSpeedButton;
    BtnAnular: TSpeedButton;
    BtnBusca: TSpeedButton;
    BTnModi: TSpeedButton;
    Btnou: TSpeedButton;
    BtnImp: TSpeedButton;
    DBGrid2: TDBGrid;
    BtnCancel: TSpeedButton;
    BtnVer: TSpeedButton;
    Query3: TQuery;
    DataSource3: TDataSource;
    Panel1: TPanel;
    Label13: TLabel;
    DBSerie: TDBLookupComboBox;
    BtnImp1: TSpeedButton;
    procedure FormActivate(Sender: TObject);
    procedure DBGrid1CellClick(Column: TColumn);
    procedure FormCreate(Sender: TObject);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnCancelClick(Sender: TObject);
    procedure BtnBuscaClick(Sender: TObject);
    procedure btnFlechaClick(Sender: TObject);
    procedure btnflecha1Click(Sender: TObject);
    procedure BTnModiClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure BtnVerClick(Sender: TObject);
    procedure DBGrid1DrawColumnCell(Sender: TObject; const Rect: TRect;
      DataCol: Integer; Column: TColumn; State: TGridDrawState);
    procedure BtnImpClick(Sender: TObject);
    procedure DBSerieExit(Sender: TObject);
    procedure BtnImp1Click(Sender: TObject);
  private
    { Private declarations }
       TaulaC,TaulaCl:TTable;
       num_enc:string;
     procedure CreaQuery;
     procedure CreaList;
     procedure Inicializa;
  public
    { Public declarations }
    tipo:integer;
    pedi:boolean;
  end;

var
  FrmAlbOb: TFrmAlbOb;

implementation

uses Idiomas,Utils,DmGeneral, DataBases, DmCompra, Ucrear,cliSel, AlbOb1,
  General, DmAlbara, ImpriAlb, ImpAlb1, ImpEti1;

{$R *.DFM}


procedure TFrmAlbOb.FormActivate(Sender: TObject);
begin
  Inicializa;
end;



procedure TFrmAlbOb.Inicializa;
begin
TaulaC:= DmAlbaran.ALBCAB;
TaulaCl:=DmAlbaran.ALBLIN;
caption:='  '+Ms(591);
   creaList;
end;



procedure TFrmAlbOb.CreaList;
begin
TaulaC.refresh;

query3.close;
Query3.sql.clear;
Query3.sql.add('SELECT ALB_NUM,ALB_VIA,ALB_SERIE,alb_fact,ALB_CLAVE,ALB_CLI,ALB_FEC,ALB_PTS,CLI_RAZ FROM '+TaulaC.Tablename+',clients');
Query3.sql.add('WHERE CLIENTS.CLI_COD=ALB_CLI');
if TacProv<>'' then
Query3.sql.add('AND ALB_CLI='+TacProv)
else
Query3.sql.add('AND CLI_OB=True');   //no tocar de aqui

if (Dbserie.KeyValue<>null) then
Query3.sql.add('AND (ALB_SERIE='''+DBserie.Text+''')');

Query3.SQL.Add('Order by ALB_SERIE,ALB_NUM');       //No tocar el orden     ALB_SERIE,ALB_NUM
Query3.open;
Query3.last;
Creaquery;
end;


procedure TFrmAlbOb.CreaQuery;
begin
 Bases.ALBTMP.close;
 Bases.ALBTMP.EmptyTable;
 Bases.ALBTMP.Open;

Dbgrid1.Refresh;
num_enc:=Query3.FieldByName('ALB_CLAVE').asstring;

TaulaCl.Refresh;
    if (TaulaCl.Locate('LIN_CLAVE',num_enc,[])) then
    begin
       while (TaulaCl.FieldByName('LIN_CLAVE').AsString = num_enc) and not (TaulaCl.eof) do
       begin
       Bases.ALBTMP.append;
       Bases.ALBTMP.FieldByName('LIN_CLAVE').AsString:= num_enc;
       Bases.ALBTMP.FieldByName('LIN_FEC').AsString:= TaulaCl.FieldByName('LIN_fec').AsString;
       Bases.ALBTMP.FieldByName('LIN_ART').AsString:= TaulaCl.FieldByName('LIN_ART').AsString;
       Bases.ALBTMP.FieldByName('LIN_DES').AsString:= TaulaCl.FieldByName('LIN_DES').AsString;
       Bases.ALBTMP.FieldByName('LIN_DEV').AsString:= TaulaCl.FieldByName('LIN_DEV').AsString;
       Bases.ALBTMP.FieldByName('LIN_CAN').AsString:= TaulaCl.FieldByName('LIN_CAN').AsString;
       Bases.ALBTMP.FieldByName('LIN_NUMC').AsString:= TaulaCl.FieldByName('LIN_NUM').AsString;
       Bases.ALBTMP.Post;
	   TaulaCl.Next;
       end;
   end;
Bases.ALBTMP.First;
end;


procedure TFrmAlbOb.DBGrid1CellClick(Column: TColumn);
begin
CreaQuery;
end;


procedure TFrmAlbOb.FormCreate(Sender: TObject);
begin
Dgeneral.ARTIBAR.Open;
AbreData( TDMalbaran,DMAlbaran);
TacProv:='';
Btnver.Caption:=uppercase(Ms(228));
dbgrid1.Columns[0].title.Caption:=Uppercase(Ms(197));
dbgrid1.Columns[2].title.Caption:=Uppercase(Ms(125));
dbgrid1.Columns[3].title.Caption:=Uppercase(Ms(324));
dbgrid2.Columns[1].title.Caption:=Ms(34);
dbgrid2.Columns[2].title.Caption:=Ms(200);
BtnCancel.Caption:=uppercase(Ms(7));
Btnou.Caption:=Ms(500);
BtnVer.Caption:=uppercase(Ms(228));
end;



procedure TFrmAlbOb.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
CreaQuery;
end;

       
procedure TFrmAlbOb.FormClose(Sender: TObject; var Action: TCloseAction);
begin
TacProv:='';
Dgeneral.ARTIBAR.Close;
 CierraData(DmAlbaran);
 Action := caFree;
end;


procedure TFrmAlbOb.BtnCancelClick(Sender: TObject);
begin
close;
end;


procedure TFrmAlbOb.BtnBuscaClick(Sender: TObject);
begin
TacProv:='';
MostrarPAnt(TFrmCliSel);
CreaList;
end;




procedure TFrmAlbOb.btnFlechaClick(Sender: TObject);
begin
  if not Query3.bof then
  Query3.Prior;
Creaquery;
end;


procedure TFrmAlbOb.btnflecha1Click(Sender: TObject);
begin
  if not Query3.eof then
  Query3.Next;
Creaquery;
end;


procedure TFrmAlbOb.BTnModiClick(Sender: TObject);
begin
if ((Sender as TSpeedButton).Tag=1) then         //Modificar
if (Query3.RecordCount=0) or (Query3.FieldByName('ALB_FACT').asstring<>'') then
Exit;

if (Sender as TSpeedButton).Tag=1 then    //Modificar
TacProv:= Query3.FieldByName('ALB_CLI').asstring
else
TacPRov:='';

 if TacPRov='' then   //no tocar
 BTnBusca.Click;

  if TacPRov='' then   //no tocar
  Exit;


FrmAlbOb1:=TFrmAlbOb1.create(self);
FrmAlbOb1.label1.caption:= '';
FrmAlbOb1.DBedit1.Text:=datetostr(date);

    dgeneral.CLIENTES.Locate('CLI_COD',TacProv,[]);
 if dgeneral.CLIENTES.fieldbyname('CLI_SERIE').asstring<>'' then
 FrmAlbOb1.Dbserie.KeyValue:=dgeneral.CLIENTES.fieldbyname('CLI_SERIE').asstring;


if (Sender as TSpeedButton).Tag=1 then    //Modificar
FrmAlbOb1.Edit1.Text:= Query3.FieldByName('ALB_CLAVE').asstring;

   with FrmAlbOb1 do
   try
   showmodal;
   finally
   free;
   end;
   
CreaList;
end;



procedure TFrmAlbOb.BtnAnularClick(Sender: TObject);
var
num_enc:string;
begin
 if (Query3.RecordCount=0) or (Query3.FieldByName('ALB_FACT').asstring<>'') then
 Exit;
       num_enc:=Query3.FieldByName('ALB_CLAVE').asstring;

 if missatge(mS(177)+' '+Query3.fieldbyname('CLI_RAZ').asString+' '+num_enc+' '+Ms(197)+' '+Query3.fieldbyname('ALB_FEC').asString+' ?',Ms(217),application,mb_yesno +mb_Iconquestion)<>6 then
 Exit;
 if missatge(num_enc+' '+Ms(197)+' '+Query3.fieldbyname('ALB_FEC').asString+' '+MS(217),Query3.fieldbyname('CLI_RAZ').asString,application,mb_yesno +mb_Iconquestion+mb_defbutton2)<>6 then
 Exit;

   if TaulaC.locate( 'ALB_CLAVE', num_enc,[]) then
   begin
   TaulaC.delete;
   CreaList;
   end;
end;



procedure TFrmAlbOb.BtnVerClick(Sender: TObject);
begin
Tacprov:='';
CreaList;
end;



procedure TFrmAlbOb.DBGrid1DrawColumnCell(Sender: TObject;
  const Rect: TRect; DataCol: Integer; Column: TColumn;
  State: TGridDrawState);
begin
 if (Query3.fieldbyname('ALB_FACT').asString<>'') then   //albarà facturat
  begin
  (Sender as TDBGrid).canvas.font.Color  :=$000000FD;
  (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
  end;
end;


procedure TFrmAlbOb.BtnImpClick(Sender: TObject);
begin
FrmImpAlb1:=TFrmImpAlb1.create(self);
FrmImpAlb1.factura:='G_ALB';
FrmImpAlb1.Boxserie.checked:=False;
FrmImpAlb1.DBSerie.KeyValue:=Query3.FieldByName('ALB_SERIE').asstring;
FrmImpAlb1.Edit1.text:=Query3.FieldByName('ALB_num').asstring;
FrmImpAlb1.Edit2.text:=Query3.FieldByName('ALB_num').asstring;
        with FrmImpAlb1 do
        try
        showmodal;
        finally
        free;
        end;
end;



procedure TFrmAlbOb.DBSerieExit(Sender: TObject);
begin
 CreaList;
end;


procedure TFrmAlbOb.BtnImp1Click(Sender: TObject);
begin
FrmImpEti1:=TFrmImpEti1.create(self);
FrmImpEti1.tag:=1;
FrmImpEti1.RTarifa.ItemIndex:=1;
FrmImpEti1.numFac:=Query3.FieldByName('ALB_CLAVE').asstring;
if dbgrid2.Focused then
FrmImpEti1.num_lin:=Bases.ALBTMP.FieldByName('LIN_numc').AsString;
        with FrmImpEti1 do
        try
        showmodal;
        finally
        free;
        end;

end;

end.
