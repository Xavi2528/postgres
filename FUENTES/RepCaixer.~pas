unit RepCaixer;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepCaixer = class(TQuickRep)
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
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRLabel3: TQRLabel;
    QRLabel5: TQRLabel;
    QRExpr8: TQRExpr;
    QRGroup2: TQRGroup;
    QRGroup1: TQRGroup;
    QRDBText1: TQRDBText;
    QRBand3: TQRBand;
    QRExpr9: TQRExpr;
    QRExpr10: TQRExpr;
    QRShape3: TQRShape;
    QRBand5: TQRBand;
    QRLabel2: TQRLabel;
    QRExpr5: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr11: TQRExpr;
    QRGroup3: TQRGroup;
    QRBand6: TQRBand;
    QRExpr12: TQRExpr;
    QRExpr13: TQRExpr;
    QRShape1: TQRShape;
    QRExpr14: TQRExpr;
    QRLabel6: TQRLabel;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRDBText4Print(sender: TObject; var Value: String);
    procedure QRExpr7Print(sender: TObject; var Value: String);
    procedure QRExpr14Print(sender: TObject; var Value: String);
    procedure QuickRepBeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
    procedure QRLabel6Print(sender: TObject; var Value: String);
  private
        total:real;
  public

  end;

var
  QRepCaixer: TQRepCaixer;

implementation

uses Databases, DmGeneral,idiomas;

{$R *.DFM}




procedure TQRepCaixer.QRExpr2Print(sender: TObject; var Value: String);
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


procedure TQRepCaixer.QRDBText4Print(sender: TObject; var Value: String);
begin
try
if Dgeneral.TRABAJADOR.locate('G_COD',Value, []) then
Value:=Value+' - '+Dgeneral.TRABAJADOR.fieldbyname('G_DES').asstring;
except
end;
end;



procedure TQRepCaixer.QRExpr7Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:='';

  if pos(DecimalSeparator,value)<>0 then   {si te decimals, es pes i ho formateja }
  try
  Value:=FloatToStrF(strTofloat(Value),ffFixed, 10, 3);
  except
  end;
end;


procedure TQRepCaixer.QRExpr14Print(sender: TObject; var Value: String);
begin
if Bases.Query3.fieldbyname('TPV_ART').asString<>'' then   //total count
begin
total:=total+strTofloat(Value);
Value :=Ms(131)+':  '+ Value;
end
else
Value:='';
end;




procedure TQRepCaixer.QuickRepBeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
total:=0;
end;


procedure TQRepCaixer.QRLabel6Print(sender: TObject; var Value: String);
begin
if total>0 then
Value :=Ms(131)+':  '+ floattostr(total);
end;



end.

