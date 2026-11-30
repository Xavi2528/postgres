unit RepBal;

interface

uses Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils, Graphics;

type
  TQRepBal = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel1: TQRLabel;
    QRBand1: TQRBand;
    QRLabel5: TQRLabel;
    QRExpr7: TQRExpr;
    QRExpr1: TQRExpr;
    QRExpr3: TQRExpr;
    QRGroup1: TQRGroup;
    QRLabel3: TQRLabel;
    QRLabel6: TQRLabel;
    QRLabel7: TQRLabel;
    QRExpr4: TQRExpr;
    QRSysData1: TQRSysData;
    QRBand3: TQRBand;
    QRLabel10: TQRLabel;
    QRSysData3: TQRSysData;
    QRLabel12: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel14: TQRLabel;
    QRShape1: TQRShape;
    QRLabel2: TQRLabel;
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr7Print(sender: TObject; var Value: String);
    procedure QRGroup2AfterPrint(Sender: TQRCustomBand;
      BandPrinted: Boolean);
  private

  public

  end;

var
  QRepBal: TQRepBal;

implementation

uses Databases;

{$R *.DFM}


procedure TQRepBal.QRExpr1Print(sender: TObject; var Value: String);
begin
If Value='0' then
Value:=''
else
 try
 Value:=FloatToStrF(strTofloat(Value),ffNumber, 11, Totdec)
 except
 Value:='';
 end;
end;


procedure TQRepBal.QRExpr7Print(sender: TObject; var Value: String);
var
long:string;
n:Integer;
begin
qrexpr7.font.style:=[];
qrexpr1.font.style:=[];
qrexpr3.font.style:=[];
 long:=' ';
if Dataset.fieldbyname('bal_cta').asstring<>'' then
begin
for n:=1 to length(Dataset.fieldbyname('bal_cta').asstring) do
long:=long+' ';
value:=long+Dataset.fieldbyname('bal_cta').asstring+' - '+Value;
end;


if (Dataset.fieldbyname('bal_AC').asstring='N')
    or (Dataset.fieldbyname('bal_cta').asstring='')  then
begin
qrexpr7.font.style:=[fsbold];
qrexpr1.font.style:=[fsbold];
qrexpr3.font.style:=[fsbold];
end;


end;



procedure TQRepBal.QRGroup2AfterPrint(Sender: TQRCustomBand;
  BandPrinted: Boolean);
begin
dataset.Next;
end;

end.
