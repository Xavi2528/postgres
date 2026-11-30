unit RepTicEst;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepEstTic = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRLabel1: TQRLabel;
    QRBand3: TQRBand;
    QRExpr1: TQRExpr;
    QRExpr10: TQRExpr;
    QRGroup2: TQRGroup;
    QRShape2: TQRShape;
    QRLabel2: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel5: TQRLabel;
    QRLabel8: TQRLabel;
    QRExpr8: TQRExpr;
    QRExpr2: TQRExpr;
    QRLabel9: TQRLabel;
    QRExpr6: TQRExpr;
    QRExpr5: TQRExpr;
    QRLabel6: TQRLabel;
    QRExpr9: TQRExpr;
    QRExpr12: TQRExpr;
    QRLabel11: TQRLabel;
    QRExpr3: TQRExpr;
    QRExpr13: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr4: TQRExpr;
    QRBand1: TQRBand;
    QRShape3: TQRShape;
    QRExpr15: TQRExpr;
    QRExpr14: TQRExpr;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRExpr13Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr3Print(sender: TObject; var Value: String);
    procedure QRExpr8Print(sender: TObject; var Value: String);
    procedure QRLabel9Print(sender: TObject; var Value: String);
    procedure QRExpr7Print(sender: TObject; var Value: String);
    procedure QuickRepBeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
    procedure QRLabel2Print(sender: TObject; var Value: String);
    procedure QRLabel6Print(sender: TObject; var Value: String);
    procedure QRLabel4Print(sender: TObject; var Value: String);
    procedure QRExpr5Print(sender: TObject; var Value: String);
    procedure QRGroup2BeforePrint(Sender: TQRCustomBand;
      var PrintBand: Boolean);
  private
        function FormHora(hora:string):string;
  public

  end;

var
  QRepEstTic: TQRepEstTic;

implementation

uses DataBases,idiomas;

{$R *.DFM}




procedure TQRepEstTic.QRExpr2Print(sender: TObject; var Value: String);
begin
value:=FormHora(Value)+' - '+FloattostrF(bases.Query3.fieldbyname('G_sal').asfloat,ffFixed,12, 2);
end;


procedure TQRepEstTic.QRExpr13Print(sender: TObject; var Value: String);
begin
Value:=FormHora(Value)+' - '+FloattostrF(bases.Query3.fieldbyname('TPV_CAN2').asfloat,ffFixed,12, 2);
end;



function TQRepEstTic.FormHora(hora:string):string;
begin
   hora:=trim(copy(hora,1,5));
if copy(hora,5,1)=':' then
hora:=copy(hora,1,4);
if length(hora)=4 then
hora:='0'+hora;
  Result:=hora;
end;


procedure TQRepEstTic.QRExpr1Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,20);
end;

procedure TQRepEstTic.QRExpr3Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,5);
end;


procedure TQRepEstTic.QRExpr8Print(sender: TObject; var Value: String);
begin
value:=FormHora(Value)+' - '+FloattostrF(Bases.Query3.fieldbyname('TPV_CAN3').asfloat,ffFixed,12,2);
end;


procedure TQRepEstTic.QRLabel9Print(sender: TObject; var Value: String);
begin
QRlabel6.enabled:=True;
QRlabel11.enabled:=False;
QrBand1.Enabled:=True;
Qrexpr6.Enabled:=False;
Qrexpr7.Enabled:=True;
Qrexpr9.Enabled:=True;
Qrexpr10.Enabled:=True;
Qrexpr11.Enabled:=True;
Qrexpr12.Enabled:=True;

if bases.Query3.fieldbyname('G_CAJ').asstring='2' then   //temps espera
begin
Value:=Ms(579);
QRlabel6.enabled:=False;
QRlabel11.enabled:=True;
QrBand1.Enabled:=False;
Qrexpr6.Enabled:=True;
Qrexpr7.Enabled:=False;
Qrexpr9.Enabled:=False;
Qrexpr10.Enabled:=False;
Qrexpr11.Enabled:=False;
Qrexpr12.Enabled:=False;
end;
end;



procedure TQRepEstTic.QuickRepBeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
QRlabel9.Caption:='Valor Tiquets';
QRlabel6.enabled:=True;
QRlabel11.enabled:=False;

Qrexpr6.Enabled:=False;
Qrexpr7.Enabled:=True;
Qrexpr9.Enabled:=True;
Qrexpr10.Enabled:=True;
Qrexpr12.Enabled:=True;

Qrexpr11.Enabled:=False;
Qrexpr13.Enabled:=False;
Qrexpr8.Enabled:=False;
Qrexpr2.Enabled:=False;
Qrexpr4.Enabled:=False;
end;



procedure TQRepEstTic.QRExpr7Print(sender: TObject; var Value: String);
begin
  try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2);
  except
  Value:='';
  end;
end;




procedure TQRepEstTic.QRLabel2Print(sender: TObject; var Value: String);
begin
if (bases.Query3.fieldbyname('G_CAJ').asstring='2')   then
begin
if (Sender as TQRlabel).Hint='' then
Value:=''
else
Value:=Ms(580)+' '+(Sender as TQRlabel).Hint
end
else
begin
  Value:='';
  if (Sender as TQRlabel).Name='QRLabel3' then
  Value:='Nº TIQUETS';
   if (Sender as TQRlabel).Name='QRLabel5' then
  Value:='IMP.MAX';
  if (Sender as TQRlabel).Name='QRLabel8' then
  Value:='VALOR M.';
end;
end;



procedure TQRepEstTic.QRLabel6Print(sender: TObject; var Value: String);
begin
if bases.Query3.fieldbyname('G_CAJ').asstring='2' then
Value:=''
else
Value:=UPPERCASE(Ms(294));
end;


procedure TQRepEstTic.QRLabel4Print(sender: TObject; var Value: String);
begin
if bases.Query3.fieldbyname('G_CAJ').asstring='2' then
Value:=''
else
Value:='IMP.MIN';
end;


procedure TQRepEstTic.QRExpr5Print(sender: TObject; var Value: String);
begin
value:=FormHora(Value);
end;

procedure TQRepEstTic.QRGroup2BeforePrint(Sender: TQRCustomBand;
  var PrintBand: Boolean);
begin
if bases.Query3.fieldbyname('G_CAJ').asstring='2' then
begin
Qrexpr11.Enabled:=True;
Qrexpr13.Enabled:=True;
Qrexpr8.Enabled:=True;
Qrexpr2.Enabled:=True;
Qrexpr4.Enabled:=True;
end;
end;

end.
