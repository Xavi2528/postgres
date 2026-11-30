unit RepMen;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepMen = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRBand1: TQRBand;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRExpr6: TQRExpr;
    QRLabel1: TQRLabel;
    QRBand4: TQRBand;
    QRLabel4: TQRLabel;
    QRSysData4: TQRSysData;
    QRShape2: TQRShape;
    QRLabel8: TQRLabel;
    QRLabel10: TQRLabel;
    QRBand5: TQRBand;
    QRShape3: TQRShape;
    QRExpr5: TQRExpr;
    QRLabel3: TQRLabel;
    QRExpr8: TQRExpr;
    QRExpr2: TQRExpr;
    QRExpr1: TQRExpr;
    QRLabel5: TQRLabel;
    QRLabel6: TQRLabel;
    QRExpr9: TQRExpr;
    QRExpr10: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr12: TQRExpr;
    QRGroup2: TQRGroup;
    QRExpr13: TQRExpr;
    QRExpr14: TQRExpr;
    QRShape1: TQRShape;
    QRExpr15: TQRExpr;
    procedure QRExpr8Print(sender: TObject; var Value: String);
    procedure QRExpr14Print(sender: TObject; var Value: String);
    procedure QRExpr6Print(sender: TObject; var Value: String);
    procedure QRExpr15Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepMen: TQRepMen;

implementation

uses dataBases;

{$R *.DFM}




procedure TQRepMen.QRExpr8Print(sender: TObject; var Value: String);
begin
if (Value='0') or (Value='') then
Value:=''
else
Value:='X';
end;



procedure TQRepMen.QRExpr14Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,12);
end;

procedure TQRepMen.QRExpr6Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,20);
end;

procedure TQRepMen.QRExpr15Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,5);
end;



end.
