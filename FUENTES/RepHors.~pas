unit RepHors;

interface

uses SysUtils, Qrctrls, QuickRpt, Classes, Controls, ExtCtrls;

type
  TQRepHorS = class(TQuickRep)
    QRBand1: TQRBand;
    QRBand3: TQRBand;
    QRBand4: TQRBand;
    QRLabel10: TQRLabel;
    QRLabel11: TQRLabel;
    QRDBText2: TQRDBText;
    QRLabel12: TQRLabel;
    QRExpr1: TQRExpr;
    QRDBText3: TQRDBText;
    QRExpr2: TQRExpr;
    QRDBText4: TQRDBText;
    QRExpr3: TQRExpr;
    QRDBText5: TQRDBText;
    QRExpr4: TQRExpr;
    QRLabel4: TQRLabel;
    QRLabel5: TQRLabel;
    QRLabel6: TQRLabel;
    QRDBText6: TQRDBText;
    QRLabel7: TQRLabel;
    QRDBText1: TQRDBText;
    QRExpr6: TQRExpr;
    QRDBText7: TQRDBText;
    QRExpr8: TQRExpr;
    QRDBText8: TQRDBText;
    QRExpr9: TQRExpr;
    QRShape4: TQRShape;
    QRShape2: TQRShape;
    QRShape5: TQRShape;
    QRShape3: TQRShape;
    QRExpr5: TQRExpr;
    QRExpr7: TQRExpr;
    QRShape1: TQRShape;
    QRLabel8: TQRLabel;
    QRShape6: TQRShape;
    QRShape7: TQRShape;
    QRShape8: TQRShape;
    QRShape9: TQRShape;
    QRExpr10: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr12: TQRExpr;
    QRExpr13: TQRExpr;
    QRExpr14: TQRExpr;
    QRExpr15: TQRExpr;
    QRShape10: TQRShape;
    QRShape11: TQRShape;
    QRShape12: TQRShape;
    QRShape13: TQRShape;
    QRExpr16: TQRExpr;
    QRExpr17: TQRExpr;
    QRShape14: TQRShape;
    QRShape15: TQRShape;
    QRExpr18: TQRExpr;
    QRExpr19: TQRExpr;
    QRExpr20: TQRExpr;
    QRExpr21: TQRExpr;
    QRShape16: TQRShape;
    QRGroup1: TQRGroup;
    QRLabel1: TQRLabel;
    QRLabel2: TQRLabel;
    QRDBText9: TQRDBText;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRDBText4Print(sender: TObject; var Value: String);
    procedure QRDBText2Print(sender: TObject; var Value: String);
    procedure QRDBText6Print(sender: TObject; var Value: String);
  private
  public

  end;

var
  QRepHorS: TQRepHorS;

implementation


uses QRPrntr,Databases, DmGeneral;

{$R *.DFM}


procedure TQRepHorS.QRExpr2Print(sender: TObject; var Value: String);
begin
  try
    if Value='0' then
    Value:=''
    else
    Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2);
  except
  end;
end;


procedure TQRepHorS.QRDBText4Print(sender: TObject; var Value: String);
begin
if QRDBText4.Tag=1 then        { per caixer }
begin
if Dgeneral.TRABAJADOR.locate('G_COD',Value, []) then
Value:=Value+' - '+Dgeneral.TRABAJADOR.fieldbyname('G_DES').asstring;
end
else
try
if Dgeneral.ARTICULO.locate('ART_COD',Value, []) then
Value:=Value+' - '+Dgeneral.ARTICULO.fieldbyname('ART_DES').asstring;
except
end;

end;



procedure TQRepHorS.QRDBText2Print(sender: TObject; var Value: String);
begin
if value='0' then
value:='---'; 
end;



procedure TQRepHorS.QRDBText6Print(sender: TObject; var Value: String);
var
hora:string;
begin
hora:=trim(bases.Query3.fieldbyname('TPV_HORF').asstring);
if length(hora)=1 then
hora:='0'+hora;
if length(trim(Value))=1 then
Value:='0'+trim(value);

value:=value+' - '+hora;
end;

end.

