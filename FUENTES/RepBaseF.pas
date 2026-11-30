unit RepBaseF;

interface

uses Graphics,Classes, ExtCtrls, Qrctrls, QuickRpt,SysUtils, Controls;


type
  TQRepBase = class(TQuickRep)
    QRGroup1: TQRGroup;
    QRBand1: TQRBand;
    QRExpr3: TQRExpr;
    QRShape1: TQRShape;
    QRLabel8: TQRLabel;
    QRLabel14: TQRLabel;
    QRLabel17: TQRLabel;
    QRLabel18: TQRLabel;
    QRLabel19: TQRLabel;
    QRDBText7: TQRDBText;
    QRLabel2: TQRLabel;
    QRLabel3: TQRLabel;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRLabel4: TQRLabel;
    QRLabel6: TQRLabel;
    QRDBText3: TQRDBText;
    QRExpr8: TQRExpr;
    QRExpr10: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr4: TQRExpr;
    QRLabel5: TQRLabel;
    QRBand2: TQRBand;
    QRShape2: TQRShape;
    QRExpr2: TQRExpr;
    QRLabel1: TQRLabel;
    QRExpr9: TQRExpr;
    QRExpr12: TQRExpr;
    QRExpr13: TQRExpr;
    QRExpr14: TQRExpr;
    QRDBText1: TQRDBText;
    QRDBText11: TQRDBText;
    QRDBText12: TQRDBText;
    QRDBText13: TQRDBText;
    QRDBText2: TQRDBText;
    QRDBText4: TQRDBText;
    QRShape3: TQRShape;
    procedure QRGroup1BeforePrint(Sender: TQRCustomBand;
      var PrintBand: Boolean);
    procedure QRExpr8Print(sender: TObject; var Value: String);
    procedure QRExpr11Print(sender: TObject; var Value: String);
  private
  public

  end;

var
  QRepBase: TQRepBase;

implementation


uses Dmgeneral, DataBases;

{$R *.DFM}


procedure TQRepBase.QRGroup1BeforePrint(Sender: TQRCustomBand;
  var PrintBand: Boolean);
begin
Dgeneral.forcab.locate( 'FOR_COD', Bases.ALBTMP.fieldbyname('lin_doc').asstring,[]);
end;


procedure TQRepBase.QRExpr8Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:=''
else
try
  Value:=FloatToStrF(strTofloat(Value),ffFixed, 12, 3);
except
  Value:='';
end;
end;



procedure TQRepBase.QRExpr11Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:='';
end;


end.
