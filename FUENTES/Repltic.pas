unit Repltic;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepLtic = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRBand1: TQRBand;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRExpr6: TQRExpr;
    QRExpr1: TQRExpr;
    QRExpr2: TQRExpr;
    QRLabel1: TQRLabel;
    QRBand4: TQRBand;
    QRLabel4: TQRLabel;
    QRSysData4: TQRSysData;
    QRShape2: TQRShape;
    QRLabel8: TQRLabel;
    QRLabel11: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel5: TQRLabel;
    QRBand5: TQRBand;
    QRLabel2: TQRLabel;
    QRExpr7: TQRExpr;
    QRLabel6: TQRLabel;
    QRLabel9: TQRLabel;
    QRExpr8: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr5: TQRExpr;
    QRLabel10: TQRLabel;
    QRLabel12: TQRLabel;
    QRShape1: TQRShape;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRDBText4Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepLtic: TQRepLtic;

implementation

uses Idiomas, DmGeneral;

{$R *.DFM}




procedure TQRepLtic.QRExpr2Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:=''
else
begin
if uppercase(Qrlabel3.Caption)='TIQUETS' then
Exit;
          try
          Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
          except
          Value:='';
          end;
end;
end;


procedure TQRepLtic.QRDBText4Print(sender: TObject; var Value: String);
begin
try
if Dgeneral.TRABAJADOR.locate('G_COD',Value, []) then
Value:=Value+' - '+Dgeneral.TRABAJADOR.fieldbyname('G_DES').asstring;
except
end;
end;



end.

