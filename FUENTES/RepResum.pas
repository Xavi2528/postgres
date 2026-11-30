unit RepResum;

interface

uses QuickRpt, Qrctrls, Classes, Controls, ExtCtrls,
 SysUtils,DataBases;

type
  TQRepResum = class(TQuickRep)
    QRBand2: TQRBand;
    QRShape3: TQRShape;
    QRBand5: TQRBand;
    QRLabel2: TQRLabel;
    QRLabel18: TQRLabel;
    QRBand6: TQRBand;
    QRExpr6: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr9: TQRExpr;
    QRExpr10: TQRExpr;
    QRExpr12: TQRExpr;
    QRBand3: TQRBand;
    QRLabel4: TQRLabel;
    lb_debe: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    lb_haber: TQRLabel;
    QRLabel1: TQRLabel;
    QRLabeldes: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel7: TQRLabel;
    QRExpr14: TQRExpr;
    QRLabel16: TQRLabel;
    QRExpr1: TQRExpr;
    QRLabel5: TQRLabel;
    procedure QRExpr9Print(sender: TObject; var Value: String);
    procedure QRLabel16Print(sender: TObject; var Value: String);
  private
  public
  end;

var
  QRepResum: TQRepResum;


implementation

uses DmGeneral;

{$R *.DFM}


procedure TQRepResum.QRExpr9Print(sender: TObject; var Value: String);
begin
If Value='0' then
Value:=''
else
   try
   Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, Totdec)
   except
   Value:='';
   end;
end;



procedure TQRepResum.QRLabel16Print(sender: TObject; var Value: String);
begin
 if PageNumber =1 then
 value:=''
else
 value:=Qrlabel1.caption;
end;


end.

