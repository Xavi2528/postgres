unit RepArtFicha;

interface

uses SysUtils, Qrctrls, QuickRpt, Classes, Controls, ExtCtrls, DB, DBTables;

type
  TQRArtFicha = class(TQuickRep)
    QRGroup1: TQRGroup;
    ARTPROV: TTable;
    ARTPROVart_cod: TIntegerField;
    ARTPROVart_prov: TIntegerField;
    ARTPROVart_en: TFloatField;
    ARTPROVart_cen: TIntegerField;
    ARTPROVART_DES: TStringField;
    ARTPROVART_CTA: TStringField;
    ARTPROVART_VA: TStringField;
    ARTPROVART_IR: TFloatField;
    ARTPROVArt_IRC: TStringField;
    ARTPROVart_cenv2: TFloatField;
    ARTPROVART_NUM: TIntegerField;
    ARTPROVRAZON: TStringField;
    ARTPROVCENTRO: TStringField;
    ARTPROVART_FAB: TStringField;
    ARTPROVART_CFAB: TStringField;
    ARTPROVART_UC: TFloatField;
    ARTPROVART_UV: TFloatField;
    ARTPROVART_MU: TBooleanField;
    DATARTPROV: TDataSource;
    QRDBText82: TQRDBText;
    QRDBText83: TQRDBText;
    QRShape5: TQRShape;
    ARTCLI: TTable;
    ARTCLIART_COD: TIntegerField;
    ARTCLIART_CLI: TIntegerField;
    ARTCLIART_CEN: TIntegerField;
    ARTCLIART_CTA: TStringField;
    ARTCLIART_VA: TStringField;
    ARTCLIRAZON: TStringField;
    ARTCLICENTRO: TStringField;
    DataARTCLI: TDataSource;
    QRShape3: TQRShape;
    QRLabel65: TQRLabel;
    QRSysData2: TQRSysData;
    QRSysData4: TQRSysData;
    QRLabel5: TQRLabel;
    QRBand1: TQRBand;
    QRBand4: TQRBand;
    QRShape1: TQRShape;
    QRLabel64: TQRLabel;
    QRLabel57: TQRLabel;
    QRLabel58: TQRLabel;
    QRLabel59: TQRLabel;
    QRLabel60: TQRLabel;
    QRLabel61: TQRLabel;
    QRLabel62: TQRLabel;
    QRLabel55: TQRLabel;
    QRLabel56: TQRLabel;
    QRLabel52: TQRLabel;
    QRLabel44: TQRLabel;
    QRBand5: TQRBand;
    QRShape6: TQRShape;
    QRLabel47: TQRLabel;
    QRLabel51: TQRLabel;
    QRLabel53: TQRLabel;
    QRLabel54: TQRLabel;
    QRLabel63: TQRLabel;
    QRDBText2: TQRDBText;
    QRDBText87: TQRDBText;
    QRDBText84: TQRDBText;
    QRDBText85: TQRDBText;
    QRDBText86: TQRDBText;
    QRDBText78: TQRDBText;
    QRDBText77: TQRDBText;
    QRDBText88: TQRDBText;
    QRDBText79: TQRDBText;
    QRDBText97: TQRDBText;
    QRDBText93: TQRDBText;
    QRDBText92: TQRDBText;
    QRDBText91: TQRDBText;
    QRDBText94: TQRDBText;
    QRDBText89: TQRDBText;
    QRDBText90: TQRDBText;
    QRDBText80: TQRDBText;
    QRDBText81: TQRDBText;
    QRDBText95: TQRDBText;
    QRDBText96: TQRDBText;
    QRLabel2: TQRLabel;
    QRDBText7: TQRDBText;
    QRLabel4: TQRLabel;
    QRLabel37: TQRLabel;
    QRDBText53: TQRDBText;
    QRLabel41: TQRLabel;
    QRDBText67: TQRDBText;
    QRLabel3: TQRLabel;
    QRDBText4: TQRDBText;
    QRDBText6: TQRDBText;
    QRLabel7: TQRLabel;
    QRLabel9: TQRLabel;
    QRExpr2: TQRExpr;
    QRDBText8: TQRDBText;
    QRLabel10: TQRLabel;
    QRLabel11: TQRLabel;
    QRDBText117: TQRDBText;
    QRDBText118: TQRDBText;
    QRLabel12: TQRLabel;
    QRLabel13: TQRLabel;
    QRDBText10: TQRDBText;
    QRLabel14: TQRLabel;
    QRDBText11: TQRDBText;
    QRLabel15: TQRLabel;
    QRDBText12: TQRDBText;
    QRLabel16: TQRLabel;
    QRDBText19: TQRDBText;
    QRDBText18: TQRDBText;
    QRLabel18: TQRLabel;
    QRDBText13: TQRDBText;
    QRLabel17: TQRLabel;
    QRLabel19: TQRLabel;
    QRDBText22: TQRDBText;
    QRLabel20: TQRLabel;
    QRDBText23: TQRDBText;
    QRLabel21: TQRLabel;
    QRDBText24: TQRDBText;
    QRDBText27: TQRDBText;
    QRLabel24: TQRLabel;
    QRDBText26: TQRDBText;
    QRLabel23: TQRLabel;
    QRDBText25: TQRDBText;
    QRLabel22: TQRLabel;
    QRLabel25: TQRLabel;
    QRLabel26: TQRLabel;
    QRDBText17: TQRDBText;
    QRLabel27: TQRLabel;
    QRDBText16: TQRDBText;
    QRLabel28: TQRLabel;
    QRDBText14: TQRDBText;
    QRDBText116: TQRDBText;
    QRLabel6: TQRLabel;
    QRDBText1: TQRDBText;
    QRLabel8: TQRLabel;
    QRBand2: TQRBand;
    QRShape7: TQRShape;
    QRLabel45: TQRLabel;
    QRExpr1: TQRExpr;
    QRLabel1: TQRLabel;
    QRLabel29: TQRLabel;
    QRLabel30: TQRLabel;
    QRLabel31: TQRLabel;
    procedure QRDBText5Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRDBText4Print(sender: TObject; var Value: String);
    procedure QRDBText53Print(sender: TObject; var Value: String);
    procedure QuickRepBeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
    procedure QRGroup1BeforePrint(Sender: TQRCustomBand;
      var PrintBand: Boolean);
    procedure QuickRepAfterPrint(Sender: TObject);
    procedure QRDBText92Print(sender: TObject; var Value: String);
    procedure QRLabel64Print(sender: TObject; var Value: String);
    procedure QRLabel46Print(sender: TObject; var Value: String);
    procedure QRDBText117Print(sender: TObject; var Value: String);
    procedure QRDBText119Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
  private
  camp:string;
  public
  end;

var
  QRArtFicha: TQRArtFicha;

implementation


uses QRPrntr,Databases, DmGeneral,Ucrear;

{$R *.DFM}


procedure TQRArtFicha.QRDBText5Print(sender: TObject; var Value: String);
begin
  try
  if value<>'0' then
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, bases.empresa.fieldbyname('em_pvd').asinteger)
  else
  Value:='';
  except
  end;
end;



procedure TQRArtFicha.QRExpr2Print(sender: TObject; var Value: String);
begin
if Value<>'' then
begin
Dgeneral.GPROD.locate('G_COD',Value, []);
Value:=Dgeneral.GPROD.fieldbyname('G_DES').asstring;
end;
end;


procedure TQRArtFicha.QRDBText4Print(sender: TObject; var Value: String);
begin
value:=value+' %';
end;

procedure TQRArtFicha.QRDBText53Print(sender: TObject; var Value: String);
begin
if uppercase(value)='TRUE' then
value:='S'
else
value:='N';
end;


procedure TQRArtFicha.QuickRepBeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
//artProv.open;
//artCli.open;
camp:=BuscaTarAct(datetostr(date));
end;


procedure TQRArtFicha.QRGroup1BeforePrint(Sender: TQRCustomBand;
  var PrintBand: Boolean);
begin
try
Dgeneral.articulo.locate('ART_COD',Bases.query3.fieldbyname('ART_COD').asString, []);
  artProv.filter:=artProv.fields[0].FieldName+'='+Bases.query3.fieldbyname('ART_COD').asString;
  artPROV.open;

  artCli.filter:=artCli.fields[0].FieldName+'='+Bases.query3.fieldbyname('ART_COD').asString;
  artCli.open;

  Bases.queryCli.close;
  Bases.queryCli.sql.clear;
  Bases.QueryCli.sql.add('SELECT art_tar,pv'+camp+',pv'+camp+'s,dto'+camp+' FROM ARTPREU');
  Bases.QueryCli.sql.add('WHERE (ART_COD= '''+Bases.query3.fieldbyname('ART_COD').asString+''')');
  Bases.QueryCli.SQL.Add('Order by ART_TAR');
  Bases.QueryCli.OPEN;
except
end;
end;


procedure TQRArtFicha.QuickRepAfterPrint(Sender: TObject);
begin
artProv.close;
artCli.close;
end;



procedure TQRArtFicha.QRDBText92Print(sender: TObject; var Value: String);
begin
if artprov.FieldByName('ART_IR').asString='' then
Value:='';
end;


procedure TQRArtFicha.QRLabel64Print(sender: TObject; var Value: String);
begin
value:='** '+value+' **';
end;


procedure TQRArtFicha.QRLabel46Print(sender: TObject; var Value: String);
begin
 dgeneral.ARTNOMT.locate('G_COD', (Sender as TQRLabel).Hint,[]);
Value:=Dgeneral.ARTNOMT.Fieldbyname('g_des').asString;
end;


procedure TQRArtFicha.QRDBText117Print(sender: TObject; var Value: String);
begin
dGeneral.cuenta.Locate('G_COD',Value,[]);
Value:=Value+'  '+dGeneral.cuenta.fieldbyname('G_DES').asString;
end;



procedure TQRArtFicha.QRDBText119Print(sender: TObject; var Value: String);
begin
if Bases.querycli.fieldbyname('art_TAr').AsString<>'' then
try
 Dgeneral.ARTNOMT.Locate('G_COD',Bases.querycli.fieldbyname('art_TAr').AsString,[]);
except
end;
end;



procedure TQRArtFicha.QRExpr1Print(sender: TObject; var Value: String);
begin
if Bases.querycli.fieldbyname('art_TAr').AsString<>'' then
try
if Dgeneral.ARTNOMT.Locate('G_COD',Bases.querycli.fieldbyname('art_TAr').AsString,[]) then
begin
value:=Dgeneral.ARTNOMT.fieldbyname('G_DES').asstring;
Qrlabel1.caption:= FloatToStrF( Bases.querycli.fieldbyname('pv'+camp).asfloat,ffNumber, 10, 2);
Qrlabel29.caption:= FloatToStrF( Bases.querycli.fieldbyname('pv'+camp+'s').asfloat,ffNumber, 10, 2);
Qrlabel30.caption:= FloatToStrF( Bases.querycli.fieldbyname('dto'+camp).asfloat,ffNumber, 10, 2);
end
else
value:='';
except
end;
end;


end.

