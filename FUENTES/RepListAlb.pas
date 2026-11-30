unit RepListAlb;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls,SysUtils,DataBases;

type
  TQRepListAlb = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel1: TQRLabel;
    QRBand1: TQRBand;
    QRDBText1: TQRDBText;
    QRDBText2: TQRDBText;
    QRDBText3: TQRDBText;
    QRDBText4: TQRDBText;
    QRDBText5: TQRDBText;
    QRBand3: TQRBand;
    QRLabel8: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel11: TQRLabel;
    QRSysData2: TQRSysData;
    QRShape1: TQRShape;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRLabeldes: TQRLabel;
    QRLabelord: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel5: TQRLabel;
    QRBand5: TQRBand;
    QRShape2: TQRShape;
    QRExpr2: TQRExpr;
    QRLabel4: TQRLabel;
    QRGroup1: TQRGroup;
    QRBand4: TQRBand;
    QRExpr1: TQRExpr;
    QRExpr3: TQRExpr;
    QRDBText6: TQRDBText;
    QRLabel6: TQRLabel;
    QRDBText7: TQRDBText;
    QRExpr4: TQRExpr;
    QRExpr6: TQRExpr;
    QRExpr7: TQRExpr;
    QRLabel2: TQRLabel;
    QRLabel7: TQRLabel;
    QRLabel14: TQRLabel;
    QRExpr5: TQRExpr;
    procedure QRGroup1AfterPrint(Sender: TQRCustomBand;
      BandPrinted: Boolean);
    procedure QRDBText6Print(sender: TObject; var Value: String);
    procedure QRExpr6Print(sender: TObject; var Value: String);
    procedure QRDBText7Print(sender: TObject; var Value: String);
    procedure QRLabel7Print(sender: TObject; var Value: String);
    procedure QRLabel14Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepListAlb: TQRepListAlb;

implementation

{$R *.DFM}

procedure TQRepListAlb.QRGroup1AfterPrint(Sender: TQRCustomBand;
  BandPrinted: Boolean);
begin
qrExpr2.ResetAfterPrint:=TRUE;  //total a 0
end;


procedure TQRepListAlb.QRDBText6Print(sender: TObject; var Value: String);
begin
try
  Value:=FloatToStrF(strTofloat(Value),ffFixed, 10, Totdec);
except
  Value:='';
end;
end;


procedure TQRepListAlb.QRExpr6Print(sender: TObject; var Value: String);
var
ciento:string;
begin
try
ciento:=Bases.Querycli.fieldbyname('g_com').asstring;
Value:=FloatToStrF(strTofloat(Value)*strtofloat(ciento)/100,ffNumber,10, Totdec)
except
  Value:='';
end;
end;


procedure TQRepListAlb.QRDBText7Print(sender: TObject; var Value: String);
begin
if (uppercase(QrDBText7.DataField)='ALB_FACT') and (value<>'') then
value:='S';

if value='S' then
Value:='*'
end;


procedure TQRepListAlb.QRLabel7Print(sender: TObject; var Value: String);
begin
 if PageNumber =1 then
 value:=''
else
 value:=Qrlabel1.caption;
end;

procedure TQRepListAlb.QRLabel14Print(sender: TObject; var Value: String);
begin
if QrExpr5.Expression='' then
Value:='';
end;


end.
