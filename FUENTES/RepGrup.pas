unit RepGrup;               



interface

uses Qrctrls, QuickRpt, Classes, Controls, ExtCtrls, Graphics, jpeg;
type
  TQRepGrup = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel1: TQRLabel;
    QRBand3: TQRBand;
    QRLabel9: TQRLabel;
    QRLabel13: TQRLabel;
    QRSysData2: TQRSysData;
    QRShape1: TQRShape;
    QRLabel2: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRLabel5: TQRLabel;
    QRBand1: TQRBand;
    QRDBText3: TQRDBText;
    QRExpr7: TQRExpr;
    procedure QRExpr7Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepGrup: TQRepGrup;

implementation

{$R *.DFM}


procedure TQRepGrup.QRExpr7Print(sender: TObject; var Value: String);
begin
if length(value)>59 then
value:=copy(value,1,59);
end;


end.
