unit RepPago;

interface

uses  Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils,DataBases;


type
  TQRepPago = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel1: TQRLabel;
    QRBand3: TQRBand;
    QRLabel8: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel12: TQRLabel;
    QRSysData2: TQRSysData;
    QRShape1: TQRShape;
    QRSysData1: TQRSysData;
    QRLabeldes: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel5: TQRLabel;
    QRBand5: TQRBand;
    QRShape2: TQRShape;
    QRExpr2: TQRExpr;
    QRLabel4: TQRLabel;
    QRGroup1: TQRGroup;
    QRBand4: TQRBand;
    QRExpr1: TQRExpr;
    QRLabel6: TQRLabel;
    QRLabel2: TQRLabel;
    QRBand6: TQRBand;
    QRExpr9: TQRExpr;
    QRExpr10: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr12: TQRExpr;
    QRExpr13: TQRExpr;
    QRExpr14: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRLabel7: TQRLabel;
    QRLabel14: TQRLabel;
    QRLabel15: TQRLabel;
    QRExpr15: TQRExpr;
    QRLabelOrd: TQRLabel;
    QRLabel10: TQRLabel;
    QRExpr6: TQRExpr;
    QRLabel16: TQRLabel;
    QRLabel17: TQRLabel;
    Qrlabel11: TQRLabel;
    procedure QRExpr4Print(sender: TObject; var Value: String);
    procedure QRLabel10Print(sender: TObject; var Value: String);
    procedure QRExpr15Print(sender: TObject; var Value: String);
    procedure QRExpr12Print(sender: TObject; var Value: String);
    procedure QRBand5AfterPrint(Sender: TQRCustomBand;
      BandPrinted: Boolean);
    procedure QRExpr14Print(sender: TObject; var Value: String);
    procedure QRepPagoBeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRLabel16Print(sender: TObject; var Value: String);
    procedure QRLabel17Print(sender: TObject; var Value: String);
    procedure QRExpr13Print(sender: TObject; var Value: String);
    procedure QRExpr7Print(sender: TObject; var Value: String);
  private
    total,subtot:real;
  public

  end;

var
  QRepPago: TQRepPago;

implementation

uses DmGeneral;

{$R *.DFM}

procedure TQRepPago.QRExpr4Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:='';
end;


procedure TQRepPago.QRLabel10Print(sender: TObject; var Value: String);
begin
 if PageNumber =1 then
 value:=''
else
 value:=Qrlabel1.caption;
end;

procedure TQRepPago.QRExpr15Print(sender: TObject; var Value: String);
begin
if copy(uppercase(QrGroup1.Expression),1,7)='ALB_CTA' then  {alb_cta/alb_Ctab}
begin
Dgeneral.Cuenta.locate('G_COD',Value, []);
Value:=Dgeneral.cuenta.fieldbyname('G_DES').asstring;
end;
if (uppercase(QrGroup1.Expression)='ALB_REM') then
Value :='REMESA '+Value;
end;


procedure TQRepPago.QRExpr12Print(sender: TObject; var Value: String);
begin
Value:=copy(Value,1,22);
end;

procedure TQRepPago.QRBand5AfterPrint(Sender: TQRCustomBand;
  BandPrinted: Boolean);
begin
subtot:=0;
end;

procedure TQRepPago.QRExpr14Print(sender: TObject; var Value: String);
begin
try
subtot:=subtot+strtofloat(Value);
total:=total+strtofloat(Value);
except
end;
  try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, Totdec)
  except
  Value:='';
  end;
end;


procedure TQRepPago.QRepPagoBeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
subtot:=0;
total:=0;
end;

procedure TQRepPago.QRExpr2Print(sender: TObject; var Value: String);
begin
try
  if strtofloat(Value)=0 then
  Value:=''
  else
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, Totdec)
except
  Value:='';
end;

end;

procedure TQRepPago.QRLabel16Print(sender: TObject; var Value: String);
begin
try
Value:=floattostr(subtot);
except
Value:='';
end;
  try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, Totdec)
  except
  Value:='';
  end;
end;

procedure TQRepPago.QRLabel17Print(sender: TObject; var Value: String);
begin
try
Value:=floattostr(total);
except
Value:='';
end;
  try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, Totdec)
  except
  Value:='';
  end;
end;


procedure TQRepPago.QRExpr13Print(sender: TObject; var Value: String);
begin
value:=copy(Value,1,6)+copy(Value,9,2);
end;


procedure TQRepPago.QRExpr7Print(sender: TObject; var Value: String);
begin
Value:='FACTURA: '+value;
end;

end.
