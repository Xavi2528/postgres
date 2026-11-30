unit RepCta;

interface

uses

Qrctrls,QuickRpt, Classes, Controls, ExtCtrls,Sysutils,DataBases, jpeg;


type
  TQRepCta = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel1: TQRLabel;
    QRBand1: TQRBand;
    QRBand3: TQRBand;
    QRLabel13: TQRLabel;
    QRLabel12: TQRLabel;
    QRSysData2: TQRSysData;
    QRShape1: TQRShape;
    QRLabel2: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRLabel5: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel4: TQRLabel;
    QRExpr6: TQRExpr;
    QRExpr1: TQRExpr;
    QRExpr2: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRLabel9: TQRLabel;
    QRExpr5: TQRExpr;
    QRLabel15: TQRLabel;
    procedure QRDBText1Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRLabel15Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepCta: TQRepCta;

implementation

{$R *.DFM}


procedure TQRepCta.QRDBText1Print(sender: TObject; var Value: String);
begin
if ((Sender as TQrDbtext).DataField='G_nom') then
Value:=copy(value,1,22);
if ((Sender as TQrDbtext).DataField='g_dni') then
Value:=copy(value,1,10);

if ((Sender as TQrDbtext).DataField='LIN_SAL')
    or ((Sender as TQrDbtext).DataField='LIN_DEB')
   	OR ((Sender as TQrDbtext).DataField='LIN_HAB') then
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, Totdec)
except
  Value:='';
end;

end;


procedure TQRepCta.QRExpr2Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,25);
end;


procedure TQRepCta.QRExpr1Print(sender: TObject; var Value: String);
begin
if Qrexpr5.expression<>'' then
value:=copy(value,1,25);
end;


procedure TQRepCta.QRLabel15Print(sender: TObject; var Value: String);
begin
 if PageNumber =1 then
 value:=''
else
 value:=Qrlabel1.caption;
end;

end.
