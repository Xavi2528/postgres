unit Rep300;

interface

uses Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils;

type
  TQRep300 = class(TQuickRep)
    QRBand2: TQRBand;
    QRGroup1: TQRGroup;
    QRBand4: TQRBand;
    QRLabel1: TQRLabel;
    QRBand5: TQRBand;
    QRLabel2: TQRLabel;
    QRExpr3: TQRExpr;
    QRLabel5: TQRLabel;
    QRLabel18: TQRLabel;
    QRLabel19: TQRLabel;
    QRBand6: TQRBand;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRExpr7: TQRExpr;
    QRBand1: TQRBand;
    QRGroup2: TQRGroup;
    QRExpr1: TQRExpr;
    QRExpr2: TQRExpr;
    QRShape1: TQRShape;
    QRShape2: TQRShape;
    QRShape3: TQRShape;
    QRLabel4: TQRLabel;
    QRExpr4: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr9: TQRExpr;
    QRLabel3: TQRLabel;
    QRShape4: TQRShape;
    QRLabel6: TQRLabel;
    QRLabel7: TQRLabel;
    QRLabel8: TQRLabel;
    QRLabel9: TQRLabel;
    procedure QRLabel5Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRExpr3Print(sender: TObject; var Value: String);
    procedure QRep300BeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
    procedure QRExpr5Print(sender: TObject; var Value: String);
    procedure QRExpr6Print(sender: TObject; var Value: String);
    procedure QRBand6BeforePrint(Sender: TQRCustomBand;
      var PrintBand: Boolean);
  private
   total1,total2:string;
  public
  end;

var
  QRep300: TQRep300;


implementation

uses Databases,idiomas;

{$R *.DFM}


procedure TQRep300.QRLabel5Print(sender: TObject; var Value: String);
var
total:real;
begin
if QrExpr3.expression='' {130} then
begin
 Qrlabel5.caption:=FloatToStrF( (((strtofloat(total1)-strtofloat(total2))*Dataset.Fieldbyname('LIN_CLAVE').asfloat)/100),fffixed,12,Totdec);
 Value:=Dataset.Fieldbyname('LIN_CLAVE').asstring+' %';
 Exit;
end;
      {modelo 300}
 try
 total:= strtofloat(total1)-strtofloat(total2);
   if total<0 then
   begin
    Value:=Ms(314);
    Qrlabel5.caption:=floattostr(total*-1);
   end
   else
      begin
      Value:=Ms(310);
      Qrlabel5.caption:=floattostr(total);
      end;
 except
 end;
end;


procedure TQRep300.QRExpr2Print(sender: TObject; var Value: String);
begin
value:=COPY(Value,2,30);
end;


procedure TQRep300.QRExpr3Print(sender: TObject; var Value: String);
begin
if QrExpr3.expression='' {130} then
begin
   Value:=FloatToStrF((strtofloat(total1)-strtofloat(total2)),ffNumber, 10, Totdec);
   Exit;
end;

if Dataset.fieldbyname('ALB_VIA').asstring<>'3' then
total1:=Value   {venta}
else
total2:=Value;  {compra}
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, Totdec)
end;



procedure TQRep300.QRep300BeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
total1:='0';
Total2:='0';
end;

procedure TQRep300.QRExpr5Print(sender: TObject; var Value: String);
begin
try
  if strtofloat(Value)=0 then
  Value:='0'
  else
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, Totdec);
except
  Value:='0';
end;
    if Value='0'  then
    Value:='';
end;


procedure TQRep300.QRExpr6Print(sender: TObject; var Value: String);
begin
    if value='0 %' then
    Value:='';
end;

procedure TQRep300.QRBand6BeforePrint(Sender: TQRCustomBand;
  var PrintBand: Boolean);
begin
	if QrExpr3.expression='' {130} then
	begin
	if Dataset.fieldbyname('ALB_VIA').asstring='1' then
          total1:=Dataset.fieldbyname('LIN_TOT1').asstring
        else
          total2:=Dataset.fieldbyname('LIN_TOT1').asstring;
	end;
end;



end.

