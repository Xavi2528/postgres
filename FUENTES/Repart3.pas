unit RepArt3;

interface

uses SysUtils, Qrctrls, QuickRpt, Classes, Controls, ExtCtrls;

type
  TQRepArtPag = class(TQuickRep)
    QRBand2: TQRBand;
    QRGroup1: TQRGroup;
    QRBand1: TQRBand;
    QRLabel1: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRBand3: TQRBand;
    qrdb_dto: TQRDBText;
    QRDBText4: TQRDBText;
    QRDBText2: TQRDBText;
    QRDBText3: TQRDBText;
    QRDBText1: TQRDBText;
    QRLabel2: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel7: TQRLabel;
    lb_dto: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRExpr1: TQRExpr;
    QRLabel5: TQRLabel;
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRLabel9: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel8: TQRLabel;
    QRDBText5: TQRDBText;
    QRDBText6: TQRDBText;
    procedure QRDBText6Print(sender: TObject; var Value: String);
    procedure QRDBText5Print(sender: TObject; var Value: String);
    procedure qrdb_dtoPrint(sender: TObject; var Value: String);
    procedure QRExpr3Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
  private
  public
     pvd:integer;
  end;

var
  QRepArtPag: TQRepArtPag;

implementation


uses QRPrntr,Databases, DmGeneral;

{$R *.DFM}


procedure TQRepArtPag.QRDBText6Print(sender: TObject; var Value: String);
begin
Value:=copy(Value,1,12);
end;


procedure TQRepArtPag.QRDBText5Print(sender: TObject; var Value: String);
begin
try
  if value<>'0' then
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, pvd)
  else
  Value:='';
  except
  end;
end;



procedure TQRepArtPag.qrdb_dtoPrint(sender: TObject; var Value: String);
begin
If uppercase(QrDb_DTo.DataField)='ART_PROD' then
exit;
try
  if value<>'0' then
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, pvd)
  else
  Value:='';
  except
  end;

end;

procedure TQRepArtPag.QRExpr3Print(sender: TObject; var Value: String);
begin
  if value='0' then
  Value:='';
end;


procedure TQRepArtPag.QRExpr1Print(sender: TObject; var Value: String);
begin
  if (Sender as TQRExpr).Expression='ART_PROD' then
  begin
  dGeneral.GProd.locate('G_COD',Value, []);
  Value:= Value+' - '+dGeneral.GProd.fieldbyname('G_DES').asString;
  end;
end;


end.
