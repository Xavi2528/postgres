unit RepCobro;

interface

uses

Classes, Controls, ExtCtrls, Qrctrls, QuickRpt;


type
  TQRepCobro = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel1: TQRLabel;
    QRBand1: TQRBand;
    QRDBText1: TQRDBText;
    QRDBText2: TQRDBText;
    QRDBText5: TQRDBText;
    QRBand3: TQRBand;
    QRLabel8: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel11: TQRLabel;
    QRSysData2: TQRSysData;
    QRShape1: TQRShape;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRLabeldes: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel5: TQRLabel;
    QRBand5: TQRBand;
    QRShape2: TQRShape;
    QRExpr2: TQRExpr;
    QRLabel4: TQRLabel;
    QRGroup1: TQRGroup;
    QRBand4: TQRBand;
    QRLabel2: TQRLabel;
    QRExpr3: TQRExpr;
    QRLabel6: TQRLabel;
    QRDBText6: TQRDBText;
    QRDBText8: TQRDBText;
    QRExpr4: TQRExpr;
    QRExpr5: TQRExpr;
    QRExpr1: TQRExpr;
    QRExpr6: TQRExpr;
    QRLabel7: TQRLabel;
    QRExpr7: TQRExpr;
    procedure QRGroup1AfterPrint(Sender: TQRCustomBand;
      BandPrinted: Boolean);
    procedure QRDBText1Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepCobro: TQRepCobro;

implementation

{$R *.DFM}

procedure TQRepCobro.QRGroup1AfterPrint(Sender: TQRCustomBand;
  BandPrinted: Boolean);
begin
qrExpr2.ResetAfterPrint:=TRUE;  //total a 0
qrExpr4.ResetAfterPrint:=TRUE;  //total a 0
end;


procedure TQRepCobro.QRDBText1Print(sender: TObject; var Value: String);
begin
Value:=copy(Value,1,5);
end;

end.
