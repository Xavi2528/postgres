unit RepAlb1;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls,  SysUtils,Variants, DB,
  DBTables, jpeg;


type
  TQRAlb1 = class(TQuickRep)
    QRBand1: TQRBand;
    QRDBText4: TQRDBText;
    QRBand3: TQRBand;
    QRSysData2: TQRSysData;
    QRLabel16: TQRLabel;
    QRLabelFax: TQRLabel;
    QRDBText14: TQRDBText;
    QRDBText15: TQRDBText;
    QRDBText16: TQRDBText;
    QRDBText17: TQRDBText;
    QRDBText18: TQRDBText;
    QRExpr1: TQRExpr;
    QRLabel2: TQRLabel;
    QRLabel1: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel5: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel6: TQRLabel;
    QRExpr5: TQRExpr;
    QRDBText13: TQRDBText;
    QRDBText19: TQRDBText;
    QRDBText20: TQRDBText;
    QRDBText21: TQRDBText;
    QRLabel15: TQRLabel;
    QRDBText7: TQRDBText;
    QRDBText3: TQRDBText;
    QRDBText9: TQRDBText;
    QRDBText10: TQRDBText;
    QRDBText11: TQRDBText;
    QRDBText12: TQRDBText;
    QRDBText22: TQRDBText;
    QRLabel17: TQRLabel;
    QRLabel21: TQRLabel;
    QRExpr2: TQRExpr;
    QRLabel7: TQRLabel;
    QRLabel8: TQRLabel;
    QRExpr4: TQRExpr;
    QRExpr6: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr7: TQRExpr;
    QRDBText1: TQRDBText;
    QRDBText2: TQRDBText;
    QRLabel9: TQRLabel;
    QRLabel11: TQRLabel;
    QRBand4: TQRBand;
    QRLabel22: TQRLabel;
    QRLabel23: TQRLabel;
    QRLabel24: TQRLabel;
    QRLabel25: TQRLabel;
    QRLabel26: TQRLabel;
    QRLabel27: TQRLabel;
    QRLabel39: TQRLabel;
    QRDBText5: TQRDBText;
    TaulaR: TTable;
    DATATaula: TDataSource;
    QRDBText6: TQRDBText;
    QRDBText8: TQRDBText;
    QRDBText23: TQRDBText;
    QRDBText24: TQRDBText;
    QRDBText25: TQRDBText;
    QRDBText26: TQRDBText;
    QRDBText27: TQRDBText;
    QRDBText28: TQRDBText;
    QRDBText29: TQRDBText;
    QRDBText30: TQRDBText;
    QRDBText31: TQRDBText;
    QRDBText32: TQRDBText;
    QRDBText33: TQRDBText;
    QRDBText34: TQRDBText;
    QRDBText35: TQRDBText;
    QRDBText36: TQRDBText;
    QRDBText37: TQRDBText;
    QRDBText38: TQRDBText;
    QRDBText39: TQRDBText;
    QRDBText40: TQRDBText;
    QRDBText41: TQRDBText;
    QRDBText42: TQRDBText;
    QRLabel12: TQRLabel;
    QRDBText43: TQRDBText;
    QRLabel10: TQRLabel;
    QRLabel13: TQRLabel;
    QRDBText44: TQRDBText;
    QRLabel14: TQRLabel;
    procedure QRDBText6Print(sender: TObject; var Value: String);
    procedure QRDBText5Print(sender: TObject; var Value: String);
    procedure QRExpr3Print(sender: TObject; var Value: String);
  private
  public

  end;

var
  QRAlb1: TQRAlb1;

implementation

uses DmGeneral,ImpriAlb;

{$R *.DFM}




procedure TQRAlb1.QRDBText6Print(sender: TObject; var Value: String);
begin
 try
   if (DGENERAL.Fpago.Locate('G_cod',Value,[])) then
   Value:=DGENERAL.fpago.fields[1].asstring;
  except
  end;
end;


procedure TQRAlb1.QRDBText5Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:=''
else
try
Value:=FloatToStrF(strTofloat(Value),ffNumber, 12,2);
except
Value:='';
end;
end;


procedure TQRAlb1.QRExpr3Print(sender: TObject; var Value: String);
begin
if value='0' then
value:='';
end;

end.
