unit RepArtVen;

interface

uses SysUtils, Qrctrls, QuickRpt, Classes, Controls, ExtCtrls;

type
  TQRepArtBen = class(TQuickRep)
    QRBand2: TQRBand;
    QRBand1: TQRBand;
    QRLabel1: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRBand3: TQRBand;
    QRLabel2: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel7: TQRLabel;
    lb_dto: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel5: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel10: TQRLabel;
    QRDBText3: TQRDBText;
    QRDBText6: TQRDBText;
    QRDBText7: TQRDBText;
    QRGroup1: TQRGroup;
    QRDBText5: TQRDBText;
    QRLabel12: TQRLabel;
    QRDBText1: TQRDBText;
    QRDBText10: TQRDBText;
    QRLabel3: TQRLabel;
    QRLabel8: TQRLabel;
    QRExpr1: TQRExpr;
    QRLabel11: TQRLabel;
    QRDBText11: TQRDBText;
    QRLabel13: TQRLabel;
    procedure QRDBText3Print(sender: TObject; var Value: String);
    procedure QRDBText5Print(sender: TObject; var Value: String);
    procedure QRLabel12Print(sender: TObject; var Value: String);
    procedure QRLabel13Print(sender: TObject; var Value: String);
    procedure QRDBText7Print(sender: TObject; var Value: String);
    procedure QRDBText11Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepArtBen: TQRepArtBen;

implementation


uses QRPrntr,Databases, DmGeneral;

{$R *.DFM}


procedure TQRepArtBen.QRDBText3Print(sender: TObject; var Value: String);
begin
try
  if value<>'0' then
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 12, bases.empresa.fieldbyname('em_pvd').asinteger)
  else
  Value:='';
  except
  end;
end;


procedure TQRepArtBen.QRDBText5Print(sender: TObject; var Value: String);
begin
if value<>'' then
try
 Dgeneral.ARTICULO.Locate('ART_COD',Value,[]);
 value:=value+' - '+Dgeneral.ARTICULO.fieldbyname('ART_DES').asstring;
except
end;
end;


procedure TQRepArtBen.QRLabel12Print(sender: TObject; var Value: String);
begin
Value:=value+'  '+FloatToStrF(Dgeneral.ARTICULO.fieldbyname('ART_COS').asFloat,ffNumber, 12,5)
end;



procedure TQRepArtBen.QRLabel13Print(sender: TObject; var Value: String);
begin
if Bases.query3.fieldbyname('art_TAr').AsString<>'' then
try
IF Dgeneral.ARTNOMT.Locate('G_COD',Bases.query3.fieldbyname('art_TAr').AsString,[]) then
value:=Dgeneral.ARTNOMT.fieldbyname('G_DES').asstring;
except
end;
end;


procedure TQRepArtBen.QRDBText7Print(sender: TObject; var Value: String);
begin
value:=value+'%';
end;


procedure TQRepArtBen.QRDBText11Print(sender: TObject; var Value: String);
begin
try
value:=floattostr(Bases.query3.fieldbyname(QRDbtext3.datafield).Asfloat-Bases.query3.fieldbyname('pvi').Asfloat);
QRDBText3Print(sender,value);
except
end;
end;



procedure TQRepArtBen.QRExpr1Print(sender: TObject; var Value: String);
var
pv1:real;
begin
try
pv1:=strtofloat(Bases.query3.fieldbyname('art_cos').asstring);
value:=floattostr(Bases.query3.fieldbyname(QRDbtext3.datafield).Asfloat-pv1);
QRDBText3Print(sender,value);
except
end;
end;

end.
