unit RepOrdre2;

interface

uses  Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils,DataBases;


type
  TQRepOrdre2 = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel1: TQRLabel;
    QRBand3: TQRBand;
    QRSysData2: TQRSysData;
    QRBand4: TQRBand;
    QRSysData1: TQRSysData;
    QRLabel3: TQRLabel;
    QRExpr1: TQRExpr;
    QRLabel4: TQRLabel;
    QRLabel6: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel7: TQRLabel;
    QRShape2: TQRShape;
    QRBand1: TQRBand;
    QRDBText7: TQRDBText;
    QRDBText8: TQRDBText;
    QRDBText10: TQRDBText;
    QRExpr2: TQRExpr;
    QRLabel8: TQRLabel;
    QRExpr3: TQRExpr;
    QRLabelord: TQRLabel;
    QRLabeldes: TQRLabel;
    QRSubDetail1: TQRSubDetail;
    QRShape1: TQRShape;
    QRExpr4: TQRExpr;
    QRExpr8: TQRExpr;
    QRLabelOrd1: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel2: TQRLabel;
    QRLabel10: TQRLabel;
    QRSysData3: TQRSysData;
    QRDBText1: TQRDBText;
    QRDBText2: TQRDBText;
    QRLabel5: TQRLabel;
    QRLabel11: TQRLabel;
    procedure QRExpr3Print(sender: TObject; var Value: String);
    procedure QRepOrdre1BeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
    procedure QRDBText10Print(sender: TObject; var Value: String);
    procedure QRDBText2Print(sender: TObject; var Value: String);
    procedure QRDBText1Print(sender: TObject; var Value: String);
   private
   pvd:Integer;
   pred:Integer;
   public
   end;

var
  QRepOrdre2: TQRepOrdre2;

implementation

uses DmGeneral;

{$R *.DFM}


procedure TQRepOrdre2.QRExpr3Print(sender: TObject; var Value: String);
begin
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, Totdec)
except
  Value:='';
end;
end;


procedure TQRepOrdre2.QRepOrdre1BeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
pvd:=bases.empresa.fieldbyname('EM_CAND').asinteger;    {decimals a la quantitat}
pred:=bases.empresa.fieldbyname('EM_PVD').asinteger;    {decimals al PVP}
end;



procedure TQRepOrdre2.QRDBText10Print(sender: TObject; var Value: String);
begin
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, pvd);
except
  Value:='';
end;
end;



procedure TQRepOrdre2.QRDBText2Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:='';
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 7,2);
except
  Value:='';
end;
end;



procedure TQRepOrdre2.QRDBText1Print(sender: TObject; var Value: String);
begin
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, pred);
except
  Value:='';
end;
end;



end.
