unit RepEst;

interface

uses  Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils,DataBases;


type
  TQRepEst = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel1: TQRLabel;
    QRBand3: TQRBand;
    QRSysData2: TQRSysData;
    QRSysData1: TQRSysData;
    QRLabel3: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel6: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel7: TQRLabel;
    QRShape2: TQRShape;
    QRLabel8: TQRLabel;
    QRLabelord: TQRLabel;
    QRLabeldes: TQRLabel;
    QRLabelOrd1: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel10: TQRLabel;
    QRSysData3: TQRSysData;
    QRGroup1: TQRGroup;
    QRDBText1: TQRDBText;
    QRBand1: TQRBand;
    QRDBText7: TQRDBText;
    QRDBText8: TQRDBText;
    QRDBText10: TQRDBText;
    QRExpr2: TQRExpr;
    QRExpr3: TQRExpr;
    QRBand4: TQRBand;
    QRExpr1: TQRExpr;
    QRShape1: TQRShape;
    QRExpr4: TQRExpr;
    QRExpr8: TQRExpr;
    QRLabel2: TQRLabel;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr9: TQRExpr;
    QRLabel5: TQRLabel;
    QRLabel11: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel14: TQRLabel;
    procedure QRDBText1Print(sender: TObject; var Value: String);
    procedure QRepOrdre1BeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
    procedure QRDBText10Print(sender: TObject; var Value: String);
   private
   pvd:Integer;
   public
   end;

var
  QRepEst: TQRepEst;

implementation

uses DmGeneral;

{$R *.DFM}


procedure TQRepEst.QRDBText1Print(sender: TObject; var Value: String);
begin
 try
 if Dgeneral.GProd.locate('G_COD',Value,[]) then
 Value:= '** '+Dgeneral.GProd.fieldbyname('G_DES').asstring+' **';
 except
 end;
end;




procedure TQRepEst.QRepOrdre1BeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
pvd:=bases.empresa.fieldbyname('EM_CAND').asinteger;    {decimals a la quantitat}
end;



procedure TQRepEst.QRDBText10Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:=''
else
    try
    Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, pvd);
    except
    Value:='';
    end;
end;



end.
