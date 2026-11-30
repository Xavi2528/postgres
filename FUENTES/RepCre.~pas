unit RepCre;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepCre = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRBand1: TQRBand;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRExpr6: TQRExpr;
    QRExpr1: TQRExpr;
    QRLabel1: TQRLabel;
    QRBand4: TQRBand;
    QRLabel4: TQRLabel;
    QRSysData4: TQRSysData;
    QRShape2: TQRShape;
    QRLabel8: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel11: TQRLabel;
    QRBand5: TQRBand;
    QRShape3: TQRShape;
    QRExpr5: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr11: TQRExpr;
    QRGroup2: TQRGroup;
    QRLabel2: TQRLabel;
    QRLabel5: TQRLabel;
    QRExpr2: TQRExpr;
    QRLabel3: TQRLabel;
    procedure QRExpr8Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepCre: TQRepCre;

implementation

uses DataBases;

{$R *.DFM}




procedure TQRepCre.QRExpr8Print(sender: TObject; var Value: String);
begin
   try
   Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
   except
   Value:='';
   end;
end;


end.
