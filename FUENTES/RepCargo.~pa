unit RepCargo;

interface

uses  Classes, Controls, ExtCtrls, Qrctrls, QuickRpt,SysUtils;

type
  TQReplisCar = class(TQuickRep)
    QRBand2: TQRBand;
    QRBand1: TQRBand;
    QRLabel1: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRBand3: TQRBand;
    qrdb_dto: TQRDBText;
    QRDBText5: TQRDBText;
    QRDBText2: TQRDBText;
    QRDBText1: TQRDBText;
    QRLabel2: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel7: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel5: TQRLabel;
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRLabel9: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabeldes: TQRLabel;
    QRDBText8: TQRDBText;
    ChildBand1: TQRChildBand;
    QRDBText7: TQRDBText;
    QRShape1: TQRShape;
    QRDBText3: TQRDBText;
    QRDBText4: TQRDBText;
    procedure qrdb_dtoPrint(sender: TObject; var Value: String);
    procedure ChildBand1BeforePrint(Sender: TQRCustomBand;
      var PrintBand: Boolean);
  private

  public

  end;

var
  QReplisCar: TQReplisCar;

implementation


uses QRPrntr, DataBases;

{$R *.DFM}


procedure TQReplisCar.qrdb_dtoPrint(sender: TObject; var Value: String);
begin
value:=copy(Value,1,25);
end;

procedure TQReplisCar.ChildBand1BeforePrint(Sender: TQRCustomBand;
  var PrintBand: Boolean);
begin
If trim(bases.Querycli.fieldbyname('LIN_DES3').asstring)='' then
begin
ChildBand1.height:=46;
Qrshape1.top:=35;
end
else
begin
ChildBand1.height:=64;
Qrshape1.top:=56;
end;
end;


end.
