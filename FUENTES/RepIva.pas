unit RepIva;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepIva = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRBand1: TQRBand;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRExpr1: TQRExpr;
    QRExpr2: TQRExpr;
    QRLabel1: TQRLabel;
    QRBand4: TQRBand;
    QRLabel4: TQRLabel;
    QRSysData4: TQRSysData;
    QRShape2: TQRShape;
    QRLabel8: TQRLabel;
    QRLabel11: TQRLabel;
    QRGroup1: TQRGroup;
    QRBand5: TQRBand;
    QRShape3: TQRShape;
    QRExpr5: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr7: TQRExpr;
    QRLabel2: TQRLabel;
    QRLabel3: TQRLabel;
    QRExpr9: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr10: TQRExpr;
    QRExpr11: TQRExpr;
    QRLabel5: TQRLabel;
    QRExpr4: TQRExpr;
    QRBand3: TQRBand;
    QRLabel6: TQRLabel;
    QRExpr6: TQRExpr;
    QRExpr12: TQRExpr;
    QRExpr13: TQRExpr;
    procedure QRExpr2Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepIva: TQRepIva;

implementation

uses DataBases;

{$R *.DFM}




procedure TQRepIva.QRExpr2Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:=''
else
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
  except
  Value:='';
  end;
end;


end.
