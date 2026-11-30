unit DmCompra;

interface

uses
  SysUtils, Windows, Messages, Classes, Graphics, Controls, Forms,
  Dialogs, DBTables, DB,BDE;

type
  TDmCompras = class(TDataModule)
    ALBMC: TTable;
    DATALBMC: TDataSource;
    DATALML: TDataSource;
    ALBML: TTable;
    FACMC: TTable;
    DATAFACMC: TDataSource;
    DATAFACML: TDataSource;
    FACML: TTable;
    FACREM: TTable;
    DataFacRem: TDataSource;
    BUSFAC: TTable;
    DataBusFac: TDataSource;
    FACMLLIN_CLAVE: TStringField;
    FACMLlin_num: TSmallintField;
    FACMLLIN_SERIE: TStringField;
    FACMLlin_doc: TIntegerField;
    FACMLlin_art: TIntegerField;
    FACMLlin_des: TStringField;
    FACMLlin_env: TFloatField;
    FACMLlin_can: TFloatField;
    FACMLlin_dev: TFloatField;
    FACMLlin_pre: TFloatField;
    FACMLlin_iva: TFloatField;
    FACMLlin_dto: TFloatField;
    FACMLlin_imp: TFloatField;
    FACMLlin_fec: TDateField;
    FACMLlin_cli: TIntegerField;
    FACMLlin_gru1: TIntegerField;
    FACMLlin_artp: TIntegerField;
    FACMLLIN_ALM: TIntegerField;
    FACMLLIN_FAB: TStringField;
    FACMLLIN_IMP2: TFloatField;
    FACMLLIN_CEN: TIntegerField;
    FACMLLIN_NUMC: TIntegerField;
    FACMLlin_ten: TIntegerField;
    ALBMPED: TTable;
    DATALBMPED: TDataSource;
    ALBMLP: TTable;
    StringField1: TStringField;
    SmallintField1: TSmallintField;
    StringField2: TStringField;
    IntegerField1: TIntegerField;
    IntegerField2: TIntegerField;
    StringField3: TStringField;
    FloatField1: TFloatField;
    FloatField2: TFloatField;
    FloatField3: TFloatField;
    FloatField4: TFloatField;
    FloatField5: TFloatField;
    FloatField6: TFloatField;
    FloatField7: TFloatField;
    DateField1: TDateField;
    IntegerField4: TIntegerField;
    IntegerField5: TIntegerField;
    IntegerField6: TIntegerField;
    IntegerField7: TIntegerField;
    StringField4: TStringField;
    FloatField8: TFloatField;
    IntegerField8: TIntegerField;
    IntegerField9: TIntegerField;
    IntegerField10: TIntegerField;
    DATALBMLP: TDataSource;
    ALBMLLIN_CLAVE: TStringField;
    ALBMLlin_num: TSmallintField;
    ALBMLLIN_SERIE: TStringField;
    ALBMLlin_doc: TIntegerField;
    ALBMLlin_art: TIntegerField;
    ALBMLlin_des: TStringField;
    ALBMLlin_env: TFloatField;
    ALBMLlin_can: TFloatField;
    ALBMLlin_dev: TFloatField;
    ALBMLlin_pre: TFloatField;
    ALBMLlin_iva: TFloatField;
    ALBMLlin_dto: TFloatField;
    ALBMLlin_imp: TFloatField;
    ALBMLlin_fec: TDateField;
    ALBMLlin_cli: TIntegerField;
    ALBMLlin_gru1: TIntegerField;
    ALBMLlin_artp: TIntegerField;
    ALBMLLIN_ALM: TIntegerField;
    ALBMLLIN_FAB: TStringField;
    ALBMLLIN_IMP2: TFloatField;
    ALBMLLIN_CEN: TIntegerField;
    ALBMLLIN_NUMC: TIntegerField;
    ALBMLlin_ten: TIntegerField;
    ALBMLLIN_PV: TFloatField;
    FACMLLIN_PV: TFloatField;
    ALBMLPLIN_PV: TFloatField;
    ALBMLLIN_PVT: TFloatField;
    FACMLLIN_PVT: TFloatField;
    ALBMLPLIN_PVT: TFloatField;
    ALBMLLIN_UNI: TFloatField;
    FACMLLIN_UNI: TFloatField;
    ALBMLPLIN_UNI: TFloatField;
    ALBMLLIN_FB: TIntegerField;
    ALBMLLIN_DIS: TIntegerField;
    ALBMLPLIN_FB: TIntegerField;
    ALBMLPLIN_DIS: TIntegerField;
    FACMLLIN_FB: TIntegerField;
    FACMLLIN_DIS: TIntegerField;
    ALBMLLIN_C1: TIntegerField;
    FACMLLIN_C1: TIntegerField;
    ALBMLPLIN_C1: TIntegerField;
    procedure DmComprasCreate(Sender: TObject);
    procedure ALBMCAfterPost(DataSet: TDataSet);
    procedure ALBMCBeforeDelete(DataSet: TDataSet);
    procedure ALBMLAfterPost(DataSet: TDataSet);
    procedure FACREMAfterPost(DataSet: TDataSet);
    procedure FACMCAfterPost(DataSet: TDataSet);
    procedure FACMCBeforeDelete(DataSet: TDataSet);
    procedure FACMLAfterPost(DataSet: TDataSet);
    procedure ALBMPEDBeforeDelete(DataSet: TDataSet);
    procedure ALBMPEDAfterPost(DataSet: TDataSet);
    procedure ALBMLPAfterPost(DataSet: TDataSet);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  DmCompras: TDmCompras;

implementation

uses Ucrear,DataBases, DmGeneral;

{$R *.DFM}

procedure TDmCompras.DmComprasCreate(Sender: TObject);
begin
AbreTablas(DmCompras);
end;


procedure TDmCompras.ALBMCAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(Albmc.handle);
end;


procedure TDmCompras.ALBMCBeforeDelete(DataSet: TDataSet);
var
Q:Tquery;
Cborra:String;
begin
    Q:=Tquery.create(nil);
try
Cborra:=Albmc.fieldbyname('ALB_CLAVE').asString;

{ Control Stock, si estava a stock el treu }
if hay_st then
StLinea(Cborra,'S',ALBML);       { RESTA la quantitat anterior }

Q.DatabaseName:='facwin';
Q.Sql.Add('Delete from ALBML where (LIN_CLAVE='''+Cborra+''')');
Q.ExecSql;

{ Pedido el desmarca }
if ALBMPED.locate( 'ALB_FACT', Cborra,[]) Then
begin
ALBMPED.edit;
ALBMPED.fieldbyname('ALB_FACT').asstring:='';
ALBMPED.post;
end;

if dgeneral.lote.locate( 'LIN_CLAVE', Cborra,[]) Then
begin
    while not (dgeneral.lote.Eof) and (dgeneral.lote.fieldbyname('LIN_CLAVE').asstring=cborra) do
    dgeneral.lote.Delete;
end;

except
sysutils.abort;
Q.free;
end;
   Q.free;
end;



procedure TDmCompras.ALBMLAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(Albml.handle);
end;


procedure TDmCompras.FACREMAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(FacRem.handle);
end;


procedure TDmCompras.FACMCAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(Facmc.handle);
end;


procedure TDmCompras.FACMCBeforeDelete(DataSet: TDataSet);
begin
if not BorraFra( Facrem,Albmc,Facml,Facmc.fieldbyname('ALB_CLAVE').asString) then
sysutils.abort;
end;


procedure TDmCompras.FACMLAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(Facml.handle);
end;


procedure TDmCompras.ALBMPEDBeforeDelete(DataSet: TDataSet);
var
Q:Tquery;
Cborra:String;
begin
    Q:=Tquery.create(nil);
try
   Cborra:=AlbmPed.fieldbyname('ALB_CLAVE').asString;
Q.DatabaseName:='facwin';
Q.Sql.Add('Delete from ALBMLP where (LIN_CLAVE='''+Cborra+''')');
Q.ExecSql;
except
sysutils.abort;
Q.free;
end;
   Q.free;
end;


procedure TDmCompras.ALBMPEDAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(AlbmPed.handle);
end;

procedure TDmCompras.ALBMLPAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(Albmlp.handle);
end;


end.
