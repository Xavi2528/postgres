unit Repinci;

interface

uses SysUtils, Qrctrls, QuickRpt, Classes, Controls, ExtCtrls;

type
  TQRepInInci = class(TQuickRep)
    QRBand2: TQRBand;
    QRBand1: TQRBand;
    QRLabel1: TQRLabel;
    QRSysData1: TQRSysData;
    QRBand3: TQRBand;
    QRDBText2: TQRDBText;
    QRDBText1: TQRDBText;
    QRLabel2: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel7: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel5: TQRLabel;
    QRLabel8: TQRLabel;
    QRDBText3: TQRDBText;
    QRDBText4: TQRDBText;
    QRDBText5: TQRDBText;
    QRDBText6: TQRDBText;
    QRLabel3: TQRLabel;
  private
  public
     pvd:integer;
  end;

var
  QRepInInci: TQRepInInci;

implementation


uses QRPrntr,Databases, DmGeneral;

{$R *.DFM}


end.
