unit Rep347;

interface

uses

Qrctrls,QuickRpt, Classes, Controls, ExtCtrls,Sysutils,DataBases;


type
  TQRep347 = class(TQuickRep)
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
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRLabel9: TQRLabel;
    QRExpr5: TQRExpr;
    QRBand4: TQRBand;
    QRExpr8: TQRExpr;
    QRShape2: TQRShape;
    procedure QRDBText1Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRLabel15Print(sender: TObject; var Value: String);
    procedure QRExpr3Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRep347: TQRep347;

implementation

{$R *.DFM}


procedure TQRep347.QRDBText1Print(sender: TObject; var Value: String);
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


procedure TQRep347.QRExpr2Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,25);
end;


procedure TQRep347.QRExpr1Print(sender: TObject; var Value: String);
begin
if Qrexpr5.expression<>'' then
value:=copy(value,1,25);
end;


procedure TQRep347.QRLabel15Print(sender: TObject; var Value: String);
begin
 if PageNumber =1 then
 value:=''
else
 value:=Qrlabel1.caption;
end;


procedure TQRep347.QRExpr3Print(sender: TObject; var Value: String);
begin
try
Value:=FloatToStrF(strTofloat(Value),ffNumber, 12,2);
except
Value:='';
end;
end;



end.
