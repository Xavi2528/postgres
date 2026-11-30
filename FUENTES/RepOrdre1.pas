unit RepOrdre1;

interface

uses  Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils, Dialogs,DataBases;


type
  TQRepOrdre1 = class(TQuickRep)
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
    QRLabel12: TQRLabel;
    QRLabel7: TQRLabel;
    lb_dto: TQRLabel;
    QRShape2: TQRShape;
    QRBand1: TQRBand;
    QRDBText7: TQRDBText;
    QRDBText8: TQRDBText;
    QRDBText10: TQRDBText;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRExpr7: TQRExpr;
    QRLabel5: TQRLabel;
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
    QRGroup1: TQRGroup;
    QRDBText1: TQRDBText;
    procedure QRExpr3Print(sender: TObject; var Value: String);
    procedure QRDBText1Print(sender: TObject; var Value: String);
    procedure QRepOrdre1BeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
    procedure QRDBText10Print(sender: TObject; var Value: String);
    procedure QRExpr5Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
   private
   pvd:Integer;
   public
   end;

var
  QRepOrdre1: TQRepOrdre1;

implementation

uses DmGeneral;

{$R *.DFM}


procedure TQRepOrdre1.QRExpr3Print(sender: TObject; var Value: String);
begin
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, Totdec)
except
  Value:='';
end;
end;


procedure TQRepOrdre1.QRDBText1Print(sender: TObject; var Value: String);
begin
try
 if Dgeneral.GProd.locate('G_COD',Value,[]) then
 Value:= '** '+Dgeneral.GProd.fieldbyname('G_DES').asstring+' **';
except
end;
end;


procedure TQRepOrdre1.QRepOrdre1BeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
pvd:=bases.empresa.fieldbyname('EM_CAND').asinteger;  {decimals a la quantitat}
end;


procedure TQRepOrdre1.QRDBText10Print(sender: TObject; var Value: String);
begin
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, pvd);
except
  Value:='';
end;
end;


procedure TQRepOrdre1.QRExpr5Print(sender: TObject; var Value: String);
begin
if uppercase((Sender as TQRExpr).Expression)<>'LIN_CLI' then
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 7, 1);
except
  Value:='';
end;
end;


procedure TQRepOrdre1.QRExpr2Print(sender: TObject; var Value: String);
begin
if uppercase(QRExpr2.Expression)<>'LIN_CLAVE' then
QRDBText10Print(Sender,Value);
end;


end.
