unit RepEti;



interface

uses Qrctrls, QuickRpt, Classes, Controls, ExtCtrls, Graphics,SysUtils;

type
  TQRepEti = class(TQuickRep)
    DetailBand1: TQRBand;
    QRDBText3: TQRDBText;
    QRDBText1: TQRDBText;
    QRExpr1: TQRExpr;
    QRLabel9: TQRLabel;
    procedure QRDBText3Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRDBText1Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepEti: TQRepEti;

implementation

uses DataBases;

{$R *.DFM}


procedure TQRepEti.QRDBText3Print(sender: TObject; var Value: String);
begin
value:='*** '+value+' ***';
end;


procedure TQRepEti.QRExpr1Print(sender: TObject; var Value: String);
begin
try
Value:=FloatToStrF(strTofloat(Value),ffNumber, 12, Bases.empresa.fieldbyname('em_pvd').asinteger);
except
Value:='';
end;
end;



procedure TQRepEti.QRDBText1Print(sender: TObject; var Value: String);
begin
Value:=copy(value,1,25);
end;

end.
