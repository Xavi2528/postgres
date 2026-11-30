unit RepECli;

interface

uses Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils, Graphics,Variants;


type
  TQRepEstCli = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRBand1: TQRBand;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRExpr6: TQRExpr;
    QRLabel1: TQRLabel;
    QRBand4: TQRBand;
    QRLabel4: TQRLabel;
    QRSysData4: TQRSysData;
    QRShape2: TQRShape;
    QRLabel8: TQRLabel;
    QRLabel11: TQRLabel;
    QRBand5: TQRBand;
    QRShape3: TQRShape;
    QRExpr5: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr2: TQRExpr;
    QRGroup1: TQRGroup;
    QRLabel5: TQRLabel;
    QRLabel6: TQRLabel;
    QRExpr9: TQRExpr;
    QRExpr1: TQRExpr;
    QRGroup2: TQRGroup;
    QRDBText1: TQRDBText;
    QRDBText8: TQRDBText;
    QRDBText7: TQRDBText;
    QRLabel2: TQRLabel;
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr10: TQRExpr;
    QRDBText2: TQRDBText;
    procedure QRExpr8Print(sender: TObject; var Value: String);
    procedure QRDBText1Print(sender: TObject; var Value: String);
    procedure QRDBText8Print(sender: TObject; var Value: String);
    procedure QRDBText7Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepEstCli: TQRepEstCli;

implementation

uses DataBases, DmGeneral, idiomas;

{$R *.DFM}


procedure TQRepEstCli.QRExpr8Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:=''
else
   try
   Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
   except
   Value:='';
   end;
end;


procedure TQRepEstCli.QRDBText1Print(sender: TObject; var Value: String);
begin
try
Value:=Value+' '+Ms(24+DayofWeek(strTodate(Value)));
except
end;
end;


procedure TQRepEstCli.QRDBText8Print(sender: TObject; var Value: String);
begin
Value:='Z '+value;
end;


procedure TQRepEstCli.QRDBText7Print(sender: TObject; var Value: String);
begin
Value:='TIQUET '+Value;
end;



procedure TQRepEstCli.QRExpr2Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:='';
end;

end.
