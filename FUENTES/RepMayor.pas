unit RepMayor;

interface

uses  Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils,
	dialogs,DataBases;

type
  TQRepMayor = class(TQuickRep)
    QRBand2: TQRBand;
    QRBand4: TQRBand;
    QRShape3: TQRShape;
    QRBand5: TQRBand;
    QRLabel2: TQRLabel;
    QRLabel18: TQRLabel;
    QRBand6: TQRBand;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRGroup2: TQRGroup;
    QRExpr1: TQRExpr;
    QRExpr2: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr10: TQRExpr;
    QRBand3: TQRBand;
    QRLabel4: TQRLabel;
    lb_debe: TQRLabel;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    lb_haber: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel1: TQRLabel;
    QRLabeldes: TQRLabel;
    QRLabel5: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel7: TQRLabel;
    QRExpr14: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr18: TQRExpr;
    QRShape4: TQRShape;
    QRLabel8: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel11: TQRLabel;
    tot_hab: TQRLabel;
    saldo: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel14: TQRLabel;
    Anterior: TQRLabel;
    QRExpr15: TQRExpr;
    QRLabel15: TQRLabel;
    QRLabel16: TQRLabel;
    QRLabel17: TQRLabel;
    QRLabel13: TQRLabel;
    QRSysData1: TQRSysData;
    tot_deb: TQRLabel;
    QRLabel19: TQRLabel;
    QRShape5: TQRShape;
    QRShape2: TQRShape;
    QRExpr12: TQRExpr;
    QRExpr13: TQRExpr;
    QRExpr9: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr7: TQRExpr;
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr4Print(sender: TObject; var Value: String);
    procedure QRExpr9Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRepMayorBeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
    procedure QRExpr5Print(sender: TObject; var Value: String);
    procedure QRLabel16Print(sender: TObject; var Value: String);
    procedure QRLabel14Print(sender: TObject; var Value: String);
    procedure QRExpr6Print(sender: TObject; var Value: String);
  private
	long:integer;
  public
  end;

var
  QRepMayor: TQRepMayor;


implementation

uses DmGeneral;

{$R *.DFM}


procedure TQRepMayor.QRExpr1Print(sender: TObject; var Value: String);
begin
Dgeneral.Cuenta.locate('G_COD',Value, []);
Value:=Value+'  '+Dgeneral.cuenta.fields[1].asstring;
end;



procedure TQRepMayor.QRExpr4Print(sender: TObject; var Value: String);
begin
if QrExpr5.Expression='' then
value:=copy(value,1,23);
end;


procedure TQRepMayor.QRExpr9Print(sender: TObject; var Value: String);
begin
try
Value:=FloatToStrF(strTofloat(Value),ffNumber, 11, Totdec);
except
Value:='';
end;
end;


procedure TQRepMayor.QRExpr2Print(sender: TObject; var Value: String);
begin
  if long=0 then
  long:=length(trim(Dataset.fieldbyname('lin_cta').asstring));

  if length(TRIM(Dataset.fieldbyname('lin_cta').asstring))=long then
  begin
   tot_deb.caption:=floattostr(strtofloat(tot_deb.caption)+Dataset.fieldbyname('lin_imp').asFloat);
   tot_hab.caption:=floattostr(strtofloat(tot_hab.caption)+Dataset.fieldbyname('lin_totr').asFloat);
   saldo.caption:=floattostr(strtofloat(tot_deb.caption)-strtofloat(tot_hab.caption));
   anterior.caption:=floattostr(strtofloat(anterior.caption)+Dataset.fieldbyname('lin_iva').asFloat);

    if lb_debe.caption<>'' then {sin acumulado}
    begin
    QrLabel12.caption:=floattostr(strtofloat(Qrlabel12.caption)+Dataset.fieldbyname('lin_deb').asFloat);
    QrLabel13.caption:=floattostr(strtofloat(Qrlabel13.caption)+Dataset.fieldbyname('lin_hab').asFloat);
    QrLabel14.caption:=floattostr(strtofloat(Qrlabel14.caption)+(Dataset.fieldbyname('lin_deb').asFloat-Dataset.fieldbyname('lin_hab').asFloat)+Dataset.fieldbyname('lin_iva').asFloat);
    end;
  end;
end;


procedure TQRepMayor.QRepMayorBeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
long:=0;
tot_deb.caption:='0';
tot_hab.caption:='0';
saldo.caption:='0';
  anterior.caption:='0';
  QrLabel12.caption:='0';
  QrLabel13.caption:='0';
  QrLabel14.caption:='0';
end;


procedure TQRepMayor.QRExpr5Print(sender: TObject; var Value: String);
begin
if (value='A') or  (value='B') then
begin
	if Value='A' then
	Value:=''
	else
	Value:='*';
end;
end;

procedure TQRepMayor.QRLabel16Print(sender: TObject; var Value: String);
begin
 if PageNumber =1 then
 value:=''
else
 value:=Qrlabel1.caption+'    '+Qrlabeldes.caption;
end;

procedure TQRepMayor.QRLabel14Print(sender: TObject; var Value: String);
begin
 if lb_debe.caption='' then
  Value:=''
  else
  QRExpr9Print(Sender,Value); 
end;


procedure TQRepMayor.QRExpr6Print(sender: TObject; var Value: String);
begin
If copy(Value,1,1)='0' then
Value:='';
end;

end.

