unit RepPEx;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils,Graphics;


type
  TQRepPEx = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRBand1: TQRBand;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRLabel1: TQRLabel;
    QRBand4: TQRBand;
    QRLabel4: TQRLabel;
    QRSysData4: TQRSysData;
    QRShape2: TQRShape;
    QRLabel8: TQRLabel;
    QRLabel11: TQRLabel;
    QRExpr4: TQRExpr;
    QRGroup1: TQRGroup;
    QRExpr5: TQRExpr;
    QRLabel3: TQRLabel;
    QRLabel5: TQRLabel;
    QRShape1: TQRShape;
    QRExpr7: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr1: TQRExpr;
    QRExpr2: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr6: TQRExpr;
    QRLabel2: TQRLabel;
    QRLabel6: TQRLabel;
    QRBand3: TQRBand;
    QRShape3: TQRShape;
    QRExpr11: TQRExpr;
    QRLabel9: TQRLabel;
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr4Print(sender: TObject; var Value: String);
    procedure QRExpr6Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepPEx: TQRepPEx;

implementation

uses DataBases, Utils, Idiomas;

{$R *.DFM}




procedure TQRepPEx.QRExpr1Print(sender: TObject; var Value: String);
begin
if strtofloat(Value)<=0 then
Value:='';
end;


procedure TQRepPEx.QRExpr4Print(sender: TObject; var Value: String);
begin
try
Value:=Value+'   '+Ms(24+DayofWeek(strtodate(value)));
except
end;
end;



procedure TQRepPEx.QRExpr6Print(sender: TObject; var Value: String);
begin
 Qrexpr6.Font.Style:=[];
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber,10,2);
  if strtofloat(value)<0 then
  Qrexpr6.Font.Style:=[fsbold];
except
  Value:='';
end;
end;



procedure TQRepPEx.QRExpr2Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,pos(':',value)+2);
end;

end.
