unit Repalm;

interface

uses  Classes, Controls, ExtCtrls, Qrctrls, QuickRpt;

type
  TQRepAlm = class(TQuickRep)
    QRBand2: TQRBand;
    QRBand1: TQRBand;
    QRLabel1: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRBand3: TQRBand;
    qrdb_dto: TQRDBText;
    QRDBText6: TQRDBText;
    QRDBText5: TQRDBText;
    QRDBText4: TQRDBText;
    QRDBText2: TQRDBText;
    QRDBText1: TQRDBText;
    QRLabel2: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel7: TQRLabel;
    lb_dto: TQRLabel;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel5: TQRLabel;
    QRBand5: TQRBand;
    QRExpr2: TQRExpr;
    QRDBText3: TQRDBText;
    QRDBText7: TQRDBText;
    QRLabel9: TQRLabel;
    QRLabel10: TQRLabel;
    QRExpr3: TQRExpr;
    QRLabel3: TQRLabel;
    QRGroup1: TQRGroup;
    QRExpr1: TQRExpr;
    QRShape3: TQRShape;
    QRShape1: TQRShape;
    QRLabel8: TQRLabel;
    QRExpr4: TQRExpr;
    procedure QRDBText2Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepAlm: TQRepAlm;

implementation

uses QRPrntr;

{$R *.DFM}


procedure TQRepAlm.QRDBText2Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,25);
end;

end.
