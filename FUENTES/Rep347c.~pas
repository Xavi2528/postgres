unit Rep347c;

interface

uses  Classes, Controls, ExtCtrls, Qrctrls, QuickRpt,SysUtils;


type
  TQRep347c = class(TQuickRep)
    QRGroup1: TQRGroup;
    QRBand6: TQRBand;
    QRBand5: TQRBand;
    QRExpr2: TQRExpr;
    QRLabel4: TQRLabel;
    QRExpr1: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRDBText3: TQRDBText;
    QRDBText1: TQRDBText;
    QRDBText2: TQRDBText;
    QRDBText4: TQRDBText;
    QRLabel5: TQRLabel;
    QRLabel6: TQRLabel;
    QRLabel7: TQRLabel;
    QRLabel8: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel11: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel15: TQRLabel;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRLabel3: TQRLabel;
    QRLabel14: TQRLabel;
    QRLabel16: TQRLabel;
    QRLabel17: TQRLabel;
    QRSysData1: TQRSysData;
    QRDBText14: TQRDBText;
    QRDBText15: TQRDBText;
    QRDBText16: TQRDBText;
    QRDBText17: TQRDBText;
    QRDBText18: TQRDBText;
    QRDBText13: TQRDBText;
    QRLabel13: TQRLabel;
    QRDBText43: TQRDBText;
    QRLabel18: TQRLabel;
    QRDBText19: TQRDBText;
    QRDBText7: TQRDBText;
    QRDBText21: TQRDBText;
    QRLabelFax: TQRLabel;
    QRDBText20: TQRDBText;
    QRLabel2: TQRLabel;
    QRLabel1: TQRLabel;
    QRLabel19: TQRLabel;
    QRLabel21: TQRLabel;
    QRLabel20: TQRLabel;
    procedure QRExpr4Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRep347c: TQRep347c;

implementation

uses QRPrntr, DmGeneral, DataBases;

{$R *.DFM}


procedure TQRep347c.QRExpr4Print(sender: TObject; var Value: String);
begin
Dgeneral.Cuenta.locate('G_COD',Bases.Query1.fieldbyname('lin_clave').asstring,[]);
end;


procedure TQRep347c.QRExpr1Print(sender: TObject; var Value: String);
begin
Value:=FloatToStrF(strTofloat(Value),ffNumber, 12,2);
end;


end.
