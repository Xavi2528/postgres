unit RepHor;

interface

uses SysUtils, Qrctrls, QuickRpt, Classes, Controls, ExtCtrls;

type
  TQRepHor = class(TQuickRep)
    QRBand2: TQRBand;
    QRGroup1: TQRGroup;
    QRBand1: TQRBand;
    QRLabel1: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRBand3: TQRBand;
    QRShape2: TQRShape;
    QRExpr3: TQRExpr;
    QRExpr2: TQRExpr;
    QRBand4: TQRBand;
    QRLabel10: TQRLabel;
    QRLabel11: TQRLabel;
    QRShape1: TQRShape;
    QRLabel14: TQRLabel;
    QRSysData4: TQRSysData;
    QRExpr7: TQRExpr;
    QRExpr5: TQRExpr;
    QRDBText4: TQRDBText;
    QRLabel3: TQRLabel;
    QRLabel2: TQRLabel;
    QRDBText2: TQRDBText;
    QRLabel12: TQRLabel;
    QRExpr1: TQRExpr;
    QRExpr4: TQRExpr;
    QRDBText1: TQRDBText;
    QRExpr6: TQRExpr;
    QRLabel4: TQRLabel;
    QRGroup2: TQRGroup;
    QRDBText3: TQRDBText;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRExpr3Print(sender: TObject; var Value: String);
    procedure QRDBText4Print(sender: TObject; var Value: String);
    procedure QRDBText2Print(sender: TObject; var Value: String);
    procedure QRDBText1Print(sender: TObject; var Value: String);
  private
  public

  end;

var
  QRepHor: TQRepHor;

implementation


uses QRPrntr,Databases, DmGeneral;

{$R *.DFM}


procedure TQRepHor.QRExpr2Print(sender: TObject; var Value: String);
begin
  try
    if Value='0' then
    Value:=''
    else
    Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2);
  except
  end;
end;


procedure TQRepHor.QRExpr3Print(sender: TObject; var Value: String);
begin
    if Value='0' then
    Value:=''
end;



procedure TQRepHor.QRDBText4Print(sender: TObject; var Value: String);
begin
if QRDBText4.Tag=1 then        { per caixer }
begin
if Dgeneral.TRABAJADOR.Locate('G_COD',Value, []) then
Value:=Value+' - '+Dgeneral.TRABAJADOR.fieldbyname('G_DES').asstring;
end
else
try
if Dgeneral.ARTICULO.locate('ART_COD',Value, []) then
Value:=Value+' - '+Dgeneral.ARTICULO.fieldbyname('ART_DES').asstring;
except
end;


end;



procedure TQRepHor.QRDBText2Print(sender: TObject; var Value: String);
var
hora:string;
begin
hora:=trim(bases.Query3.fieldbyname('tpv_any').asstring);
if length(hora)=1 then
hora:='0'+hora;
if length(trim(Value))=1 then
Value:='0'+trim(value);

value:=value+' - '+hora;
end;




procedure TQRepHor.QRDBText1Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,20);
end;

end.

