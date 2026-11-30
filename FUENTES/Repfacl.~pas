unit Repfacl;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepFacl = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRBand1: TQRBand;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRExpr2: TQRExpr;
    QRExpr5: TQRExpr;
    QRLabel1: TQRLabel;
    QRBand4: TQRBand;
    QRLabel4: TQRLabel;
    QRLabel6: TQRLabel;
    QRSysData4: TQRSysData;
    QRShape2: TQRShape;
    QRLabel8: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel11: TQRLabel;
    QRGroup2: TQRGroup;
    QRExpr10: TQRExpr;
    QRExpr1: TQRExpr;
    QRExpr6: TQRExpr;
    QRExpr9: TQRExpr;
    QRLabel2: TQRLabel;
    QRLabel3: TQRLabel;
    QRExpr8: TQRExpr;
    QRExpr11: TQRExpr;
    QRLabel5: TQRLabel;
    QRExpr13: TQRExpr;
    QRLabel9: TQRLabel;
    QRLabel12: TQRLabel;
    QRExpr4: TQRExpr;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr10Print(sender: TObject; var Value: String);
    procedure QRExpr8Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepFacl: TQRepFacl;

implementation

{$R *.DFM}

uses DataBases,idiomas, utils, DmGeneral;


procedure TQRepFacl.QRExpr2Print(sender: TObject; var Value: String);
begin
if (value='0') or (value='') then
Value:='----'
else
  try
  Value:=FloatToStrF(strTofloat(Value),ffFixed, 10, 2)
  except
  Value:='';
  end;
end;


procedure TQRepFacl.QRExpr1Print(sender: TObject; var Value: String);
begin
 try
 Value:=Value+'   '+Ms(24+DayofWeek(strtodate(Value)));
 except
 end;
end;


procedure TQRepFacl.QRExpr10Print(sender: TObject; var Value: String);
begin
try
dgeneral.TIENDA.Locate('EM_COD',Value,[]);
value:=value+' - '+dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
except
end;
end;



procedure TQRepFacl.QRExpr8Print(sender: TObject; var Value: String);
var
salida:real;
begin
if Bases.Query3.FieldByName('G_DES').asstring<>'' then
begin
salida:= Bases.Query3.FieldByName('G_DES').asfloat;
value:= floattostr( strtofloat(value)- salida);
end;
   QRExpr2Print(sender,Value);
end;



end.
