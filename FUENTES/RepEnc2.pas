unit RepEnc2;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls,SysUtils, DataBases,
  SvQrBarcode;



type
  TQRepEnc2 = class(TQuickRep)
    QRBand3: TQRBand;
    QRDBText10: TQRDBText;
    QRDBText2: TQRDBText;
    QRLabel10: TQRLabel;
    QRBand1: TQRBand;
    QRExpr3: TQRExpr;
    QRDBText1: TQRDBText;
    QRDBText16: TQRDBText;
    QRLabel1: TQRLabel;
    QRShape1: TQRShape;
    QRBand2: TQRBand;
    QRShape3: TQRShape;
    QRDBText7: TQRDBText;
    QRLabel5: TQRLabel;
    QRLabel6: TQRLabel;
    QRDBText3: TQRDBText;
    QRDBText15: TQRDBText;
    QRDBText18: TQRDBText;
    QRDBText21: TQRDBText;
    QRDBText22: TQRDBText;
    QRDBText6: TQRDBText;
    QRLabel12: TQRLabel;
    QRDBText20: TQRDBText;
    QRDBText4: TQRDBText;
    QRLabel15: TQRLabel;
    SvQRBarcode1: TSvQRBarcode;
    procedure QRDBText6Print(sender: TObject; var Value: String);
    procedure QRDBText2Print(sender: TObject; var Value: String);
    procedure QRDBText1Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRDBText16Print(sender: TObject; var Value: String);
  private
  public
  clie:integer;
  end;

var
  QRepEnc2: TQRepEnc2;

implementation


uses Idiomas,Utils;

{$R *.DFM}


procedure TQRepEnc2.QRDBText6Print(sender: TObject; var Value: String);
begin
if clie=1 then
Value:='* '+value;
end;


procedure TQRepEnc2.QRDBText2Print(sender: TObject; var Value: String);
begin
try
Value:=Ms(24+DayofWeek(strTodate(Value)))+' '+Value;
except
end;
end;



procedure TQRepEnc2.QRDBText1Print(sender: TObject; var Value: String);
begin
Value:='HORA: '+value;
end;


procedure TQRepEnc2.QRExpr1Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,25);
end;



procedure TQRepEnc2.QRDBText16Print(sender: TObject; var Value: String);
begin
Value:=copy(Value,1,18);
end;


end.
