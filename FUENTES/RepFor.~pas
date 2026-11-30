unit RepFor;

interface

uses Graphics, Qrctrls, QuickRpt, Classes, Controls, ExtCtrls;
  
type
  TQRepfor = class(TQuickRep)
    QRGroup1: TQRGroup;
    QRBand1: TQRBand;
    QRExpr3: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr9: TQRExpr;
    QRExpr10: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr4: TQRExpr;
    ChildBand1: TQRChildBand;
    QRExpr2: TQRExpr;
    QRExpr13: TQRExpr;
    QRExpr14: TQRExpr;
    QRExpr12: TQRExpr;
    QRExpr15: TQRExpr;
    QRExpr16: TQRExpr;
    QRBand2: TQRBand;
    QRDBText1: TQRDBText;
    QRDBText2: TQRDBText;
    QRDBText4: TQRDBText;
    QRDBText5: TQRDBText;
    QRLabel7: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel11: TQRLabel;
    QRLabel12: TQRLabel;
    QRDBText6: TQRDBText;
    QRDBText8: TQRDBText;
    QRDBText9: TQRDBText;
    QRDBText10: TQRDBText;
    QRLabel13: TQRLabel;
    QRLabel15: TQRLabel;
    QRLabel20: TQRLabel;
    QRDBText3: TQRDBText;
    QRDBText11: TQRDBText;
    QRDBText12: TQRDBText;
    QRDBText13: TQRDBText;
    QRBand4: TQRBand;
    QRExpr17: TQRExpr;
    QRLabel21: TQRLabel;
    QRBand3: TQRBand;
    QRSysData2: TQRSysData;
    QRShape3: TQRShape;
    QRLabel24: TQRLabel;
    QRBand5: TQRBand;
    QRLabel29: TQRLabel;
    QRLabel5: TQRLabel;
    QRLabel19: TQRLabel;
    QRLabel18: TQRLabel;
    QRLabel17: TQRLabel;
    QRLabel16: TQRLabel;
    QRLabel1: TQRLabel;
    QRLabel14: TQRLabel;
    QRLabel8: TQRLabel;
    QRLabel2: TQRLabel;
    QRExpr5: TQRExpr;
    QRDBText7: TQRDBText;
    QRExpr21: TQRExpr;
    QRLabel6: TQRLabel;
    QRExpr6: TQRExpr;
    QRExpr1: TQRExpr;
    QRLabel3: TQRLabel;
    QRLabel4: TQRLabel;
    QRExpr7: TQRExpr;
    procedure QRBand1BeforePrint(Sender: TQRCustomBand;
      var PrintBand: Boolean);
    procedure QRBand1AfterPrint(Sender: TQRCustomBand;
      BandPrinted: Boolean);
    procedure QRGroup1BeforePrint(Sender: TQRCustomBand;
      var PrintBand: Boolean);
    procedure QRDBText1Print(sender: TObject; var Value: String);
    procedure QRExpr11Print(sender: TObject; var Value: String);
    procedure QRExpr10Print(sender: TObject; var Value: String);
  private
  public

  end;

var
  QRepfor: TQRepfor;

implementation


uses Dmgeneral, DataBases,SysUtils;

{$R *.DFM}


procedure TQRepfor.QRBand1BeforePrint(Sender: TQRCustomBand;
  var PrintBand: Boolean);
begin
 if Bases.Query1.fieldbyname('LIN_CAR').asstring='G' then
 begin
 Qrband1.enabled:=False;
 Childband1.enabled:=True;
 end
 else
 Childband1.enabled:=false;

if (Bases.Query1.fieldbyname('LIN_ART').asstring='') or (Bases.Query1.fieldbyname('LIN_ART').asstring='0')
     or (QRGroup1.Expression='') and (Bases.Query1.fieldbyname('LIN_DOC').asstring<>'') then
 begin
 QrExpr10.Left:=105;
 Qrexpr10.Font.Style:=[fsbold];
 end;
end;


procedure TQRepfor.QRBand1AfterPrint(Sender: TQRCustomBand;
  BandPrinted: Boolean);
begin
 Qrband1.enabled:=true;
 Qrexpr10.Font.Style:=[];
 QrExpr10.Left:=71;
end;

procedure TQRepfor.QRGroup1BeforePrint(Sender: TQRCustomBand;
  var PrintBand: Boolean);
begin
if QRGroup1.Expression<>'' then
Dgeneral.FORCAB.locate( 'FOR_COD', Bases.query1.fieldbyname('lin_for').asstring,[]);
end;



procedure TQRepfor.QRDBText1Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:=''
else
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 12, 3);
except
  Value:='';
end;
QRExpr10Print(sender,Value);
end;


procedure TQRepfor.QRExpr11Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:='';
QRExpr10Print(sender,Value);
end;


procedure TQRepfor.QRExpr10Print(sender: TObject; var Value: String);
begin
if (QRGroup1.Expression='') then
begin
(Sender as Tqrexpr).font.style:=[];
if Bases.Query1.fieldbyname('LIN_DOC').asstring='-1' then
(Sender as Tqrexpr).font.style:=[fsbold];
end;
end;


end.
