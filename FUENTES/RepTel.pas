unit RepTel;

interface

uses SysUtils, Qrctrls, QuickRpt, Classes, Controls, ExtCtrls;

type
  TQRepTel = class(TQuickRep)
    QRBand2: TQRBand;
    QRBand1: TQRBand;
    QRLabel1: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRDBText2: TQRDBText;
    QRDBText3: TQRDBText;
    QRShape3: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    ChildBand1: TQRChildBand;
    QRDBText1: TQRDBText;
    procedure QRDBText2Print(sender: TObject; var Value: String);
  private
  public
     pvd:integer;
  end;

var
  QRepTel: TQRepTel;

implementation


uses QRPrntr, DataBases;

{$R *.DFM}


procedure TQRepTel.QRDBText2Print(sender: TObject; var Value: String);
begin
if Bases.query1.fieldbyname('G_TEX').asString='' then
ChildBand1.Enabled:=False
else
ChildBand1.Enabled:=True;
end;



end.

