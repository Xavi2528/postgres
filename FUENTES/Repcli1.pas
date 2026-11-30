unit Repcli1;

interface

uses

Classes, Controls, ExtCtrls, Qrctrls, QuickRpt, SysUtils, jpeg;

type
  TQRepCliGeneral = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel1: TQRLabel;
    QRBand1: TQRBand;
    QRDBText1: TQRDBText;
    QRDBText4: TQRDBText;
    QRBand3: TQRBand;
    QRLabel8: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel13: TQRLabel;
    QRShape1: TQRShape;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRLabel3: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel5: TQRLabel;
    QRLabel6: TQRLabel;
    QRExpr1: TQRExpr;
    QRGroup1: TQRGroup;
    QRExpr4: TQRExpr;
    QRLabel4: TQRLabel;
    QRDBText3: TQRDBText;
    QRDBText5: TQRDBText;
    ChildBand1: TQRChildBand;
    QRExpr3: TQRExpr;
    QRExpr2: TQRExpr;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRLabel2: TQRLabel;
    QRShape2: TQRShape;
    QRExpr7: TQRExpr;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRDBText8Print(sender: TObject; var Value: String);
    procedure QRExpr5Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepCliGeneral: TQRepCliGeneral;

implementation

{$R *.DFM}


procedure TQRepCliGeneral.QRExpr2Print(sender: TObject; var Value: String);
begin
if Value='True' then
Value:='S'
else
Value:='N';
end;


procedure TQRepCliGeneral.QRDBText8Print(sender: TObject;
  var Value: String);
begin
value:=copy(value,1,9);
end;


procedure TQRepCliGeneral.QRExpr5Print(sender: TObject; var Value: String);
begin
value:='('+trim(value)+')';
end;

end.
