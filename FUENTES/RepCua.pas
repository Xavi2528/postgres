unit RepCua;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepCua = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRBand1: TQRBand;
    QRBand3: TQRBand;
    QRShape1: TQRShape;
    QRExpr6: TQRExpr;
    QRExpr1: TQRExpr;
    QRExpr2: TQRExpr;
    QRExpr5: TQRExpr;
    QRLabel1: TQRLabel;
    QRBand4: TQRBand;
    QRLabel4: TQRLabel;
    QRShape2: TQRShape;
    QRLabel10: TQRLabel;
    QRLabel11: TQRLabel;
    QRExpr3: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr7: TQRExpr;
    QRLabel3: TQRLabel;
    QRExpr9: TQRExpr;
    QRLabel9: TQRLabel;
    QRExpr10: TQRExpr;
    QRLabel12: TQRLabel;
    QRExpr11: TQRExpr;
    QRLabel13: TQRLabel;
    QRExpr13: TQRExpr;
    QRLabel14: TQRLabel;
    QRExpr14: TQRExpr;
    QRExpr15: TQRExpr;
    QRLabel15: TQRLabel;
    QRLabel16: TQRLabel;
    QRExpr16: TQRExpr;
    QRLabel6: TQRLabel;
    QRLabel17: TQRLabel;
    QRLabel2: TQRLabel;
    QRGroup2: TQRGroup;
    QRExpr12: TQRExpr;
    QRBand6: TQRBand;
    QRExpr17: TQRExpr;
    QRExpr18: TQRExpr;
    QRExpr19: TQRExpr;
    QRExpr20: TQRExpr;
    QRExpr21: TQRExpr;
    QRLabel5: TQRLabel;
    QRExpr22: TQRExpr;
    QRLabel8: TQRLabel;
    QRExpr23: TQRExpr;
    ChildBand1: TQRChildBand;
    QRExpr24: TQRExpr;
    QRLabel18: TQRLabel;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRLabel6Print(sender: TObject; var Value: String);
    procedure QRExpr11Print(sender: TObject; var Value: String);
    procedure QRLabel17Print(sender: TObject; var Value: String);
    procedure QuickRepBeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
    procedure QRLabel2Print(sender: TObject; var Value: String);
    procedure QRGroup2AfterPrint(Sender: TQRCustomBand;
      BandPrinted: Boolean);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRBand1BeforePrint(Sender: TQRCustomBand;
      var PrintBand: Boolean);
    procedure QRExpr23Print(sender: TObject; var Value: String);
  private
     totNeg,totPos:real;
     num:Integer;
  public
  end;

var
  QRepCua: TQRepCua;

implementation

uses Databases;

{$R *.DFM}




procedure TQRepCua.QRExpr2Print(sender: TObject; var Value: String);
begin
try
Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2);
except
Value:='';
end;
end;


procedure TQRepCua.QRLabel6Print(sender: TObject; var Value: String);
begin
value:=value+'   '+ FloattostrF( totNeg,ffFixed,12, 2);
end;


procedure TQRepCua.QRExpr11Print(sender: TObject; var Value: String);
begin
if (Bases.query3.fieldbyname('TPV_DES2').asString<>'') then  //no tocar caso 0 de real
begin
if Bases.query3.fieldbyname('TPV_DES1').asfloat>0 then
totNeg:=totNeg+Bases.query3.fieldbyname('TPV_DES1').asfloat
else
totPos:=totPos+Bases.query3.fieldbyname('TPV_DES1').asfloat
end
else
begin
if Bases.query3.fieldbyname('TPV_PRE1').asfloat>0 then
totNeg:=totNeg+Bases.query3.fieldbyname('TPV_PRE1').asfloat
else
totPos:=totPos+Bases.query3.fieldbyname('TPV_PRE1').asfloat;
end;
    QRExpr2Print(sender,Value);
end;


procedure TQRepCua.QRLabel17Print(sender: TObject; var Value: String);
begin
totPos:=totPos*-1;
value:=value+'   '+ FloattostrF( totPos,ffFixed,12, 2);
end;


procedure TQRepCua.QuickRepBeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
totNeg:=0;
totPos:=0;
num:=0;
end;


procedure TQRepCua.QRLabel2Print(sender: TObject; var Value: String);
begin
try
value:=value+'   '+ FloattostrF( (totPos-totNeg) ,ffFixed,12, 2);
except
end;
end;



procedure TQRepCua.QRGroup2AfterPrint(Sender: TQRCustomBand;
  BandPrinted: Boolean);
begin
totNeg:=0;
totPos:=0;
inc(num);
  if num>1 then           //hi ha mès d'una botiga
  QrBand6.Enabled:=True;
end;
   

procedure TQRepCua.QRExpr1Print(sender: TObject; var Value: String);
begin
Value:=copy(value,1,5);
end;


procedure TQRepCua.QRBand1BeforePrint(Sender: TQRCustomBand;
  var PrintBand: Boolean);
begin
Childband1.Enabled:=False;
if Bases.query3.fieldbyname('TPV_DES2').asString<>'' then
Childband1.Enabled:=True;
end;


procedure TQRepCua.QRExpr23Print(sender: TObject; var Value: String);
begin
if Value<>'' then
Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
end;



end.

