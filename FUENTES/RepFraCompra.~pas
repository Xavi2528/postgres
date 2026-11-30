unit RepFraCompra;

interface

uses  Classes, Controls, ExtCtrls, Qrctrls, QuickRpt,SysUtils;

type
  TQRepFraCompra = class(TQuickRep)
    QRBand2: TQRBand;
    QRGroup1: TQRGroup;
    QRLabel1: TQRLabel;
    QRSysData1: TQRSysData;
    QRBand3: TQRBand;
    QRLabel2: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel7: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel5: TQRLabel;
    QRExpr2: TQRExpr;
    QRBand6: TQRBand;
    QRExpr1: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr14: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr5: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr9: TQRExpr;
    QRExpr10: TQRExpr;
    QRLabel8: TQRLabel;
    QRExpr6: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr12: TQRExpr;
    QRBand5: TQRBand;
    QRExpr13: TQRExpr;
    QRLabel9: TQRLabel;
    QRExpr15: TQRExpr;
    QRBand4: TQRBand;
    QRExpr16: TQRExpr;
    QRExpr17: TQRExpr;
    QRLabel11: TQRLabel;
    QRLabel14: TQRLabel;
    QRLabel17: TQRLabel;
    QRLabel18: TQRLabel;
    QRLabel19: TQRLabel;
    QRLabel20: TQRLabel;
    QRLabeldes: TQRLabel;
    QRLabel3: TQRLabel;
    QRExpr18: TQRExpr;
    QRShape1: TQRShape;
    QRExpr19: TQRExpr;
    procedure QRExpr8Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
  private
  public
  end;

var
  QRepFraCompra: TQRepFraCompra;

implementation

uses QRPrntr, DmGeneral;

{$R *.DFM}


procedure TQRepFraCompra.QRExpr8Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:=''
else
try
Value:=FloatToStrF(strTofloat(Value),ffNumber, 12,2);
except
Value:='';
end;
end;




procedure TQRepFraCompra.QRExpr2Print(sender: TObject; var Value: String);
begin
if uppercase(Qrexpr2.Expression)='LIN_ART' then  //DESCRIPCIO, PER ARTICLE
try
if Dgeneral.ARTICULO.locate('ART_COD',Value, []) then
Value:=Value+' - '+Dgeneral.ARTICULO.fieldbyname('ART_DES').asstring;
except
end;
end;


end.
