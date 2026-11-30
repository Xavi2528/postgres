unit RepAlbC;

interface

uses SysUtils, Qrctrls, QuickRpt, Classes, Controls, ExtCtrls;

type
  TQRepAlbc = class(TQuickRep)
    QRBand2: TQRBand;
    QRGroup1: TQRGroup;
    QRBand1: TQRBand;
    QRLabel1: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRBand3: TQRBand;
    QRLabel2: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel3: TQRLabel;
    QRLabel8: TQRLabel;
    QRLabel4: TQRLabel;
    QRExpr3: TQRExpr;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRExpr7: TQRExpr;
    QRGroup2: TQRGroup;
    QRExpr4: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr9: TQRExpr;
    QRShape1: TQRShape;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr3Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepAlbc: TQRepAlbc;

implementation


uses QRPrntr,utils, idiomas;

{$R *.DFM}


procedure TQRepAlbc.QRExpr2Print(sender: TObject; var Value: String);
begin
Value:='Alb. '+Value;
end;


procedure TQRepAlbc.QRExpr1Print(sender: TObject; var Value: String);
begin
Value:=Value+' '+Ms(24+DayofWeek(strtodate(Value)));
end;



procedure TQRepAlbc.QRExpr3Print(sender: TObject; var Value: String);
begin
if value='-1' then
value:=''
end;


end.
