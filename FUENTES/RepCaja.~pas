unit RepCaja;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepCaja = class(TQuickRep)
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
    QRBand5: TQRBand;
    QRShape3: TQRShape;
    QRExpr5: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr7: TQRExpr;
    QRLabel2: TQRLabel;
    QRLabel3: TQRLabel;
    QRExpr8: TQRExpr;
    QRExpr9: TQRExpr;
    QRExpr10: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr12: TQRExpr;
    QRLabel5: TQRLabel;
    QRLabel6: TQRLabel;
    QRLabel9: TQRLabel;
    QRGroup2: TQRGroup;
    QRExpr13: TQRExpr;
    QRBand3: TQRBand;
    QRShape1: TQRShape;
    QRExpr14: TQRExpr;
    QRExpr15: TQRExpr;
    QRExpr16: TQRExpr;
    QRLabel12: TQRLabel;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRExpr6Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr13Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepCaja: TQRepCaja;

implementation

uses Idiomas, DmGeneral;

{$R *.DFM}




procedure TQRepCaja.QRExpr2Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:=''
else
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
  except
  Value:='';
  end;
end;


procedure TQRepCaja.QRExpr6Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:='';
end;


procedure TQRepCaja.QRExpr1Print(sender: TObject; var Value: String);
begin
if value<>'' then
Value:=copy(Value,1,5)+'  '+Ms(24+DayofWeek(strtodate( Value)));
end;



procedure TQRepCaja.QRExpr13Print(sender: TObject; var Value: String);
begin
if value='0' then
value:=''
else
begin
Dgeneral.TIENDA.locate('EM_COD',value,[]);
value:= Dgeneral.TIENDA.fieldbyname('em_nom').AsString;
end;
end;

end.
