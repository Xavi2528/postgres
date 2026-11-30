unit RepStock;

interface

uses  Classes, Controls, ExtCtrls, Qrctrls, QuickRpt;

type
  TQRepSt = class(TQuickRep)
    QRBand2: TQRBand;
    QRBand1: TQRBand;
    QRLabel1: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRBand3: TQRBand;
    QRLabel2: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel5: TQRLabel;
    QRLabel3: TQRLabel;
    QRExpr3: TQRExpr;
    QRExpr1: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr2: TQRExpr;
    QRExpr5: TQRExpr;
    QRShape1: TQRShape;
    QRLabel7: TQRLabel;
  private

  public

  end;

var
  QRepSt: TQRepSt;

implementation

uses QRPrntr;

{$R *.DFM}


end.
