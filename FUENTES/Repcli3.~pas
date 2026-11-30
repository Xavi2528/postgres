unit Repcli3;

interface

uses  Classes, Controls, ExtCtrls, Qrctrls, QuickRpt,SysUtils;


type
  TQRepCliDatos = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel1: TQRLabel;
    QRBand1: TQRBand;
    QRDBText1: TQRDBText;
    QRDBText3: TQRDBText;
    QRDBText4: TQRDBText;
    QRBand3: TQRBand;
    QRLabel8: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel12: TQRLabel;
    QRShape1: TQRShape;
    QRLabeldes: TQRLabel;
    QRDBText2: TQRDBText;
    QRDBText7: TQRDBText;
    QRLabel4: TQRLabel;
    QRLabel2: TQRLabel;
    QRSysData2: TQRSysData;
    QRGroup1: TQRGroup;
    QRExpr1: TQRExpr;
    QRLabel6: TQRLabel;
    QRSysData3: TQRSysData;
    QRSysData1: TQRSysData;
    QRDBText11: TQRDBText;
    QRDBText12: TQRDBText;
    QRDBText13: TQRDBText;
    QRLabel3: TQRLabel;
    QRLabel10: TQRLabel;
    QRDBText6: TQRDBText;
    QRLabel5: TQRLabel;
    QRDBText8: TQRDBText;
    QRLabel7: TQRLabel;
    QRLabel11: TQRLabel;
    QRDBText5: TQRDBText;
    procedure QRDBText4Print(sender: TObject; var Value: String);
    procedure QRDBText11Print(sender: TObject; var Value: String);
    procedure QRDBText12Print(sender: TObject; var Value: String);
    procedure QRDBText6Print(sender: TObject; var Value: String);
    procedure QRDBText5Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepCliDatos: TQRepCliDatos;

implementation

uses DmGeneral;


{$R *.DFM}



procedure TQRepCliDatos.QRDBText4Print(sender: TObject; var Value: String);
begin
if Value='True' then
Value:='S'
else
Value:='N'
end;

procedure TQRepCliDatos.QRDBText11Print(sender: TObject;
  var Value: String);
begin
   if (value<>'') and (dGeneral.FPAGO.Locate('G_cod', Value,[])) then
   Value:=copy(dGeneral.FPAGO.fields[1].asstring,1,12);
end;


procedure TQRepCliDatos.QRDBText12Print(sender: TObject;
  var Value: String);
begin
   if (value<>'') and (dGeneral.GFact.Locate('G_cod', Value,[])) then
   Value:=copy(dGeneral.GFact.fields[1].asstring,1,12);
end;



procedure TQRepCliDatos.QRDBText6Print(sender: TObject; var Value: String);
begin
   if (value<>'') and (dGeneral.GCentro.Locate('G_cod', Value,[])) then
   Value:=copy(dGeneral.GCentro.fields[1].asstring,1,12);
end;


procedure TQRepCliDatos.QRDBText5Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:='';
end;


end.
