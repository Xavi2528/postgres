unit RepCuenta;

interface

uses  Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils,DataBases;

type
  TQRepCuenta = class(TQuickRep)
    QRBand2: TQRBand;
    QRShape3: TQRShape;
    QRBand5: TQRBand;
    QRLabel2: TQRLabel;
    QRLabel18: TQRLabel;
    QRBand6: TQRBand;
    QRGroup2: TQRGroup;
    QRExpr1: TQRExpr;
    QRExpr10: TQRExpr;
    QRExpr12: TQRExpr;
    QRExpr13: TQRExpr;
    QRBand3: TQRBand;
    QRLabel4: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    lb_haber: TQRLabel;
    QRLabel1: TQRLabel;
    QRShape1: TQRShape;
    QRExpr14: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr18: TQRExpr;
    QRLabel8: TQRLabel;
    QRLabel11: TQRLabel;
    QRExpr2: TQRExpr;
    QRLabel5: TQRLabel;
    QRExpr4: TQRExpr;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRLabel3: TQRLabel;
    QRShape4: TQRShape;
    QRLabel7: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel13: TQRLabel;
    procedure QRExpr9Print(sender: TObject; var Value: String);
    procedure QRLabel5Print(sender: TObject; var Value: String);
    procedure QRGroup2BeforePrint(Sender: TQRCustomBand;
      var PrintBand: Boolean);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRepCuentaBeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
  private
  saldo_ini:real;
  public
  end;

var
  QRepCuenta: TQRepCuenta;


implementation

uses DmGeneral;

{$R *.DFM}


procedure TQRepCuenta.QRExpr9Print(sender: TObject; var Value: String);
begin
if( trim(value)='') or (value='0') then
Value:=''
else
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, totdec);
except
  Value:='';
end;

end;


procedure TQRepCuenta.QRLabel5Print(sender: TObject; var Value: String);
begin
saldo_ini:=saldo_ini+(Dataset.fieldbyname('LIN_DEB').asFloat-Dataset.fieldbyname('LIN_HAB').asFloat);
    Value:=FloatToStrF(saldo_ini,ffNumber, 10, Totdec);
end;


procedure TQRepCuenta.QRGroup2BeforePrint(Sender: TQRCustomBand;
  var PrintBand: Boolean);
begin
  saldo_ini:=0;
end;

procedure TQRepCuenta.QRExpr1Print(sender: TObject; var Value: String);
begin
Value:=uppercase(Value);
end;

procedure TQRepCuenta.QRepCuentaBeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
  saldo_ini:=0;
end;

end.

