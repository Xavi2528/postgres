unit RepPres;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils,Graphics;


type
  TQRepPres = class(TQuickRep)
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
    QRLabel10: TQRLabel;
    QRLabel11: TQRLabel;
    QRExpr4: TQRExpr;
    QRGroup1: TQRGroup;
    QRExpr3: TQRExpr;
    QRExpr5: TQRExpr;
    QRLabel3: TQRLabel;
    QRLabel5: TQRLabel;
    QRShape1: TQRShape;
    QRExpr7: TQRExpr;
    QRExpr8: TQRExpr;
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr4Print(sender: TObject; var Value: String);
    procedure QRExpr6Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepPres: TQRepPres;

implementation

uses DataBases, Utils, Idiomas;

{$R *.DFM}




procedure TQRepPres.QRExpr1Print(sender: TObject; var Value: String);
begin
if strtofloat(Value)<=0 then
Value:='';
end;


procedure TQRepPres.QRExpr4Print(sender: TObject; var Value: String);
begin
try
Value:=Value+'   '+Ms(24+DayofWeek(strtodate(value)));
except
end;
end;



procedure TQRepPres.QRExpr6Print(sender: TObject; var Value: String);
begin
if Bases.Query3.FieldByName('G_TIP').asstring='1' then
(Sender as TQrExpr).Font.Style:=[fsBold]
else
(Sender as TQrExpr).Font.Style:=[];
end;

end.
