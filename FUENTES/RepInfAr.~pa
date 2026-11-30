unit RepInfAr;

interface

uses  Classes, Controls, ExtCtrls, Qrctrls, QuickRpt;

type
  TQRepInfAr = class(TQuickRep)
    QRBand2: TQRBand;
    QRGroup1: TQRGroup;
    QRBand1: TQRBand;
    QRLabel1: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRBand3: TQRBand;
    QRDBText6: TQRDBText;
    QRDBText5: TQRDBText;
    QRDBText4: TQRDBText;
    QRDBText2: TQRDBText;
    QRDBText3: TQRDBText;
    QRDBText1: TQRDBText;
    QRLabel2: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel7: TQRLabel;
    lb_can: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel5: TQRLabel;
    QRBand5: TQRBand;
    QRShape1: TQRShape;
    QRExpr2: TQRExpr;
    QRLabel8: TQRLabel;
    QRDBText7: TQRDBText;
    QRDBText8: TQRDBText;
    QRLabel9: TQRLabel;
    QRExpr1: TQRExpr;
    QRLabel10: TQRLabel;
    procedure QRDBText6Print(sender: TObject; var Value: String);
    procedure QRGroup1AfterPrint(Sender: TQRCustomBand;
      BandPrinted: Boolean);
    procedure QRLabel10Print(sender: TObject; var Value: String);
    procedure QRDBText2Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepInfAr: TQRepInfAr;

implementation

uses QRPrntr, DmGeneral;

{$R *.DFM}


procedure TQRepInfAr.QRDBText6Print(sender: TObject; var Value: String);
begin
if length(Value)>18 then
Value:=copy(Value,1,18);
end;


procedure TQRepInfAr.QRGroup1AfterPrint(Sender: TQRCustomBand;
  BandPrinted: Boolean);
begin
qrExpr2.ResetAfterPrint:=TRUE;  //total a 0
end;

procedure TQRepInfAr.QRLabel10Print(sender: TObject; var Value: String);
begin
 if PageNumber =1 then
 value:=''
else
 value:=Qrlabel1.caption;
end;

procedure TQRepInfAr.QRDBText2Print(sender: TObject; var Value: String);
begin
try
dgeneral.CLIENTES.locate('CLI_COD',Value,[]);
Value:=Value+' '+COPY(Dgeneral.clientes.fieldbyname('CLI_RAZ').asstring,1,24);
except
end
end;

end.
