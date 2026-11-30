unit RepLProv;

interface

uses  Classes, Controls, ExtCtrls, Qrctrls, QuickRpt,SysUtils;

type
  TQRepLprov = class(TQuickRep)
    QRBand2: TQRBand;
    QRBand1: TQRBand;
    QRLabel1: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRBand3: TQRBand;
    qrdb_dto: TQRDBText;
    QRDBText5: TQRDBText;
    QRDBText2: TQRDBText;
    QRLabel2: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel7: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel5: TQRLabel;
    QRExpr3: TQRExpr;
    QRDBText6: TQRDBText;
    QRLabel3: TQRLabel;
    QRExpr1: TQRExpr;
    QRExpr2: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr5: TQRExpr;
    QRLabel8: TQRLabel;
    QRLabel9: TQRLabel;
    QRExpr6: TQRExpr;
    procedure QRExpr3Print(sender: TObject; var Value: String);
    procedure QRDBText6Print(sender: TObject; var Value: String);
    procedure QRDBText2Print(sender: TObject; var Value: String);
    procedure QRExpr4Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepLprov: TQRepLprov;

implementation


uses QRPrntr, DataBases, DmGeneral;

{$R *.DFM}


procedure TQRepLprov.QRExpr3Print(sender: TObject; var Value: String);
begin
value:=copy(Value,1,18);
end;


procedure TQRepLprov.QRDBText6Print(sender: TObject; var Value: String);
begin
   if (value<>'') and (dGeneral.GCentro.Locate('G_cod', Value,[])) then
   Value:=copy(dGeneral.GCentro.fields[1].asstring,1,10);
end;



procedure TQRepLprov.QRDBText2Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,22);
end;


procedure TQRepLprov.QRExpr4Print(sender: TObject; var Value: String);
begin
try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 12, 2)
except
  Value:='';
end;
end;



end.
