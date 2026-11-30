unit Rep300d;

interface

uses Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils;

type
  TQRep300D = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel19: TQRLabel;
    QRBand3: TQRBand;
    QRLabel4: TQRLabel;
    QRLabel13: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRBand1: TQRBand;
    QRLabel11: TQRLabel;
    QRLabel18: TQRLabel;
    QRExpr4: TQRExpr;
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
    QRExpr10: TQRExpr;
    QRLabel12: TQRLabel;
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
    QRExpr18: TQRExpr;
    QRExpr19: TQRExpr;
    QRExpr20: TQRExpr;
    QRLabel15: TQRLabel;
    QRLabel16: TQRLabel;
    QRExpr21: TQRExpr;
    QRExpr22: TQRExpr;
    QRSysData1: TQRSysData;
    QRBand6: TQRBand;
    QRExpr23: TQRExpr;
    QRShape4: TQRShape;
    QRExpr24: TQRExpr;
    QRExpr25: TQRExpr;
    QRExpr26: TQRExpr;
    procedure QRExpr16Print(sender: TObject; var Value: String);
    procedure QRExpr12Print(sender: TObject; var Value: String);
    procedure QRExpr14Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRLabel15Print(sender: TObject; var Value: String);
    procedure QRExpr21Print(sender: TObject; var Value: String);
    procedure QRExpr9Print(sender: TObject; var Value: String);
  private
  public
  end;

var
  QRep300D: TQRep300D;


implementation

uses Databases,idiomas;

{$R *.DFM}


procedure TQRep300D.QRExpr16Print(sender: TObject; var Value: String);
begin
Value:=copy(value,1,5);
end;


procedure TQRep300D.QRExpr12Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:=''
else
    try
      Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, Totdec)
    except
      Value:='';
    end;
end;



procedure TQRep300D.QRExpr14Print(sender: TObject; var Value: String);
begin
  if Value='-1' then
  Begin
  QRExpr14.Width:=75;
  Value:='--- R.EQUIV. ---';
  end
  else
  QRExpr14.Width:=40;
end;



procedure TQRep300D.QRExpr1Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:='';
end;


procedure TQRep300D.QRExpr2Print(sender: TObject; var Value: String);
begin
If QRlabel1.caption=Ms(103) then
Exit;
   Value:=copy(value,1,5);
end;


procedure TQRep300D.QRLabel15Print(sender: TObject; var Value: String);
begin
 if PageNumber =1 then
 value:=''
else
 value:=Qrlabel1.caption;
end;

procedure TQRep300D.QRExpr21Print(sender: TObject; var Value: String);
begin
 value:=copy(Value,1,3);
end;

procedure TQRep300D.QRExpr9Print(sender: TObject; var Value: String);
begin
try
Value:=copy(Value,1,25);
except
end;
end;

end.

