unit RepIrpf;

interface

uses Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils;

type
  TQRepIRPF = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel19: TQRLabel;
    QRBand3: TQRBand;
    QRLabel4: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRBand1: TQRBand;
    QRLabel11: TQRLabel;
    QRLabel18: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel1: TQRLabel;
    QRExpr1: TQRExpr;
    QRExpr3: TQRExpr;
    QRLabel2: TQRLabel;
    QRLabel5: TQRLabel;
    QRLabel7: TQRLabel;
    QRLabel8: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel10: TQRLabel;
    QRExpr8: TQRExpr;
    QRExpr2: TQRExpr;
    QRExpr13: TQRExpr;
    QRExpr14: TQRExpr;
    QRExpr15: TQRExpr;
    QRExpr12: TQRExpr;
    QRExpr16: TQRExpr;
    QRExpr9: TQRExpr;
    QRLabel14: TQRLabel;
    QRBand5: TQRBand;
    QRExpr17: TQRExpr;
    QRShape3: TQRShape;
    QRSysData1: TQRSysData;
    QRBand6: TQRBand;
    QRExpr23: TQRExpr;
    QRShape4: TQRShape;
    QRExpr4: TQRExpr;
    QRLabel12: TQRLabel;
    QRLabel13: TQRLabel;
    QRExpr6: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr10: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr18: TQRExpr;
    QRExpr19: TQRExpr;
    QRExpr20: TQRExpr;
    QRExpr21: TQRExpr;
    QRExpr5: TQRExpr;
    procedure QRExpr16Print(sender: TObject; var Value: String);
    procedure QRExpr12Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
  private
  public
  end;

var
  QRepIRPF: TQRepIRPF;


implementation

uses Databases,idiomas;

{$R *.DFM}


procedure TQRepIRPF.QRExpr16Print(sender: TObject; var Value: String);
begin
Value:=copy(value,1,5);
end;


procedure TQRepIRPF.QRExpr12Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:='';
    try
    Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
    except
      Value:='';
    end;
end;



procedure TQRepIRPF.QRExpr1Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:='';
end;


end.

