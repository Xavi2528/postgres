unit RepCaja1;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils,Graphics;


type
  TQRepCaja1 = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRLabel1: TQRLabel;
    QRBand4: TQRBand;
    QRSysData4: TQRSysData;
    QRShape2: TQRShape;
    QRLabel8: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel11: TQRLabel;
    QRLabel3: TQRLabel;
    QRGroup2: TQRGroup;
    QRExpr13: TQRExpr;
    QRBand1: TQRBand;
    QRExpr1: TQRExpr;
    QRExpr2: TQRExpr;
    QRExpr3: TQRExpr;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr13Print(sender: TObject; var Value: String);
    procedure QRExpr11Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepCaja1: TQRepCaja1;

implementation

uses Idiomas, DmGeneral;

{$R *.DFM}




procedure TQRepCaja1.QRExpr2Print(sender: TObject; var Value: String);
begin
if value='0' then
value:='';

if (Dataset.fieldbyname('G_CAJ').asstring='') Then
(Sender as TqrExpr).font.style:=[fsbold]
else
(Sender as TqrExpr).font.style:=[];

  if value<>'' then
  try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
  except
  Value:='';
  end;
end;


procedure TQRepCaja1.QRExpr1Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:='';

(Sender as TqrExpr).font.style:=[];

if (Dataset.fieldbyname('G_CAJ').asstring='') and (Dataset.fieldbyname('G_tip').asstring='') then
begin
(Sender as TqrExpr).font.style:=[fsbold];
Value:=Dataset.fieldbyname('TPV_GRU').asstring+' - '+Value;
end;

if (Dataset.fieldbyname('G_CLI').asstring<>'') then
begin
Value:='            '+ Dataset.fieldbyname('G_Cli').asstring+' - '+Value;    //Articles
Exit;
end;

if (Dataset.fieldbyname('G_TIP').asstring<>'') then
begin
Value:='        '+ Dataset.fieldbyname('G_TIP').asstring+' - '+Value;    //tipus article
Exit;
end;

if (Dataset.fieldbyname('G_CAJ').asstring<>'') then
begin
if Dataset.fieldbyname('G_CAJ').asstring<>'999999' then //es el total final
Value:='    '+ Dataset.fieldbyname('G_CAJ').asstring+' - '+Value;
end;
end;



procedure TQRepCaja1.QRExpr13Print(sender: TObject; var Value: String);
begin
if value='0' then
value:=''
else
begin
Dgeneral.TIENDA.locate('EM_COD',value,[]);
value:= Dgeneral.TIENDA.fieldbyname('em_nom').AsString;
end;
end;

procedure TQRepCaja1.QRExpr11Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:='';

IF POS(DecimalSeparator,Value)<>0 then
value:=FloattostrF(strtofloat(value),ffFixed,12,3);

if (Dataset.fieldbyname('G_CAJ').asstring='')  then
(Sender as TqrExpr).font.style:=[fsbold]
else
(Sender as TqrExpr).font.style:=[];

end;

end.
