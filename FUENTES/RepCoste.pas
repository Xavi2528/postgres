unit RepCoste;

interface

uses  Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils,DataBases;


type
  TaQRepCostes = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel1: TQRLabel;
    QRBand3: TQRBand;
    QRLabel2: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel7: TQRLabel;
    lb_dto: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRExpr1: TQRExpr;
    QRGroup1: TQRGroup;
    QRSubDetail1: TQRSubDetail;
    QRBand4: TQRBand;
    QRExpr9: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr15: TQRExpr;
    QRBand1: TQRBand;
    QRExpr2: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr17: TQRExpr;
    QRExpr10: TQRExpr;
    QRExpr12: TQRExpr;
    QRShape1: TQRShape;
    QRLabel5: TQRLabel;
    QRLabel14: TQRLabel;
    QRLabel15: TQRLabel;
    QRLabel16: TQRLabel;
    QRLabel17: TQRLabel;
    QRExpr18: TQRExpr;
    QRExpr13: TQRExpr;
    QRLabel3: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel11: TQRLabel;
    QRExpr19: TQRExpr;
    QRExpr20: TQRExpr;
    QRExpr21: TQRExpr;
    QRLabeldes: TQRLabel;
    QRLabelord: TQRLabel;
    QRLabelOrd1: TQRLabel;
    QRSysData4: TQRSysData;
    QRSysData5: TQRSysData;
    QRLabel9: TQRLabel;
    QRExpr14: TQRExpr;
    QRExpr22: TQRExpr;
    QRExpr16: TQRExpr;
    QRExpr23: TQRExpr;
    QRExpr24: TQRExpr;
    procedure QRepCostesStartPage(Sender: TCustomQuickRep);
    procedure QRExpr13Print(sender: TObject; var Value: String);
    procedure QRDBText6Print(sender: TObject; var Value: String);
    procedure QRExpr3Print(sender: TObject; var Value: String);
    procedure QRDBText3Print(sender: TObject; var Value: String);
    procedure aQRepCostesBeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRExpr23Print(sender: TObject; var Value: String);
    procedure QRExpr16Print(sender: TObject; var Value: String);
  private
  pvd:Integer;
  public
  end;

var
  aQRepCostes: TaQRepCostes;

implementation

{$R *.DFM}


procedure TaQRepCostes.QRepCostesStartPage(Sender: TCustomQuickRep);
begin
qrExpr9.ResetAfterPrint:=TRUE;  //total canti.
qrExpr11.ResetAfterPrint:=TRUE;
qrExpr10.ResetAfterPrint:=TRUE;
qrExpr18.ResetAfterPrint:=TRUE;
qrExpr17.ResetAfterPrint:=TRUE;
qrExpr12.ResetAfterPrint:=TRUE;
qrExpr14.ResetAfterPrint:=TRUE;
qrExpr15.ResetAfterPrint:=TRUE;
end;

procedure TaQRepCostes.QRExpr13Print(sender: TObject; var Value: String);
begin
Value:= copy(Value,1,22);
end;


procedure TaQRepCostes.QRDBText6Print(sender: TObject; var Value: String);
begin
try
  if strtofloat(Value)=0 then
  Value:=''
  else
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
except
  Value:='';
end;
end;


procedure TaQRepCostes.QRExpr3Print(sender: TObject; var Value: String);
begin
try
strtofloat(Value);
except
Value:='';
end;
end;


procedure TaQRepCostes.QRDBText3Print(sender: TObject; var Value: String);
begin
if Value='0'  then
Value:='';
try
  Value:=FloatToStrF(strTofloat(Value),ffFixed, 10, pvd);
except
  Value:='';
end;
end;



procedure TaQRepCostes.aQRepCostesBeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
pvd:=bases.empresa.fieldbyname('EM_CAND').asinteger;    {decimals a la quantitat}
end;

procedure TaQRepCostes.QRExpr2Print(sender: TObject; var Value: String);
begin
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 2,2);
except
  Value:='';
end;
end;

procedure TaQRepCostes.QRExpr23Print(sender: TObject; var Value: String);
begin
if Value='0'  then
Value:='';
try
  Value:=FloatToStrF(strTofloat(Value),ffFixed, 10, pvd);  
except
  Value:='';
end;
end;



procedure TaQRepCostes.QRExpr16Print(sender: TObject; var Value: String);
begin
if value='0' then
value:='';
end;

end.

