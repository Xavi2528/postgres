unit RepBarra;



interface

uses Qrctrls, QuickRpt, Classes, Controls, ExtCtrls, Graphics,SysUtils,
  SvQrBarcode;

type
  TQRepBar = class(TQuickRep)
    DetailBand1: TQRBand;
    QRDBText1: TQRDBText;
    QRExpr1: TQRExpr;
    QRLabel9: TQRLabel;
    SvQRBarcode1: TSvQRBarcode;
    procedure QRDBText3Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRDBText1Print(sender: TObject; var Value: String);
    procedure DetailBand1BeforePrint(Sender: TQRCustomBand;
      var PrintBand: Boolean);
  private

  public

  end;

var
  QRepBar: TQRepBar;

implementation

uses DataBases;

{$R *.DFM}


procedure TQRepBar.QRDBText3Print(sender: TObject; var Value: String);
begin

value:='** '+value+' **';
end;


procedure TQRepBar.QRExpr1Print(sender: TObject; var Value: String);
begin
try
Value:=FloatToStrF(strTofloat(Value),ffNumber, 12,Bases.empresa.fieldbyname('em_pvd').asinteger); 
except
Value:='';
end;
end;



procedure TQRepBar.QRDBText1Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,25);
end;



procedure TQRepBar.DetailBand1BeforePrint(Sender: TQRCustomBand;
  var PrintBand: Boolean);
begin
SvQRBarcode1.Text:=Bases.ALBTMP.fieldbyname('LIN_DES2').asstring;
end;

end.
