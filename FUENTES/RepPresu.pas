unit RepPresu;

interface

uses  Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils,DataBases;

type
  TQRepPresu = class(TQuickRep)
    QRBand2: TQRBand;
    QRShape3: TQRShape;
    QRBand5: TQRBand;
    QRLabel18: TQRLabel;
    QRBand6: TQRBand;
    QRGroup2: TQRGroup;
    QRExpr1: TQRExpr;
    QRBand3: TQRBand;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel1: TQRLabel;
    QRShape1: TQRShape;
    QRExpr14: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr11: TQRExpr;
    QRLabel7: TQRLabel;
    QRLabel9: TQRLabel;
    QRShape4: TQRShape;
    QRExpr2: TQRExpr;
    QRLabel3: TQRLabel;
    QRLabel4: TQRLabel;
    QRExpr4: TQRExpr;
    QRLabel5: TQRLabel;
    QRSysData1: TQRSysData;
    QRShape2: TQRShape;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRLabel8: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel11: TQRLabel;
    QRExpr7: TQRExpr;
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
  QRepPresu: TQRepPresu;


implementation

uses DmGeneral;

{$R *.DFM}


procedure TQRepPresu.QRExpr9Print(sender: TObject; var Value: String);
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


procedure TQRepPresu.QRLabel5Print(sender: TObject; var Value: String);
begin
saldo_ini:=saldo_ini+(Dataset.fieldbyname('LIN_DEB').asFloat-Dataset.fieldbyname('LIN_HAB').asFloat);
    Value:=FloatToStrF(saldo_ini,ffNumber, 10, Totdec);
end;


procedure TQRepPresu.QRGroup2BeforePrint(Sender: TQRCustomBand;
  var PrintBand: Boolean);
begin
  saldo_ini:=0;
end;

procedure TQRepPresu.QRExpr1Print(sender: TObject; var Value: String);
begin
Value:=uppercase(Value);
end;

procedure TQRepPresu.QRepCuentaBeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
  saldo_ini:=0;
end;

end.

