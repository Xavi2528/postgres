unit RepATie;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepAtie = class(TQuickRep)
    QRGroup2: TQRGroup;
    QRBand6: TQRBand;
    QRExpr11: TQRExpr;
    QRBand1: TQRBand;
    QRLabel6: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel11: TQRLabel;
    QRLabel1: TQRLabel;
    QRLabel7: TQRLabel;
    QRLabel8: TQRLabel;
    QRExpr2: TQRExpr;
    QRExpr15: TQRExpr;
    QRExpr14: TQRExpr;
    QRExpr16: TQRExpr;
    QRExpr12: TQRExpr;
    QRExpr13: TQRExpr;
    QRExpr22: TQRExpr;
    QRExpr17: TQRExpr;
    QRLabel2: TQRLabel;
    QRGroup1: TQRGroup;
    QRExpr3: TQRExpr;
    QRShape1: TQRShape;
    QRBand2: TQRBand;
    QRShape3: TQRShape;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    procedure QRExpr10Print(sender: TObject; var Value: String);
    procedure QRExpr14Print(sender: TObject; var Value: String);
    procedure QRExpr16Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
  private
  public
  end;

var
  QRepAtie: TQRepAtie;

implementation

{$R *.DFM}

uses DataBases;


procedure TQRepAtie.QRExpr10Print(sender: TObject; var Value: String);
begin
value:='Informe Anual '+value;
end;

procedure TQRepAtie.QRExpr14Print(sender: TObject; var Value: String);
begin
if value='0' then
value:=''
else
  try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10,0)
  except
  Value:='';
  end;
end;

procedure TQRepAtie.QRExpr16Print(sender: TObject; var Value: String);
begin
  try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10,3)
  except
  Value:='';
  end;
end;


procedure TQRepAtie.QRExpr2Print(sender: TObject; var Value: String);
begin
VALUE:=COPY(VALUE,1,20);
end;


end.
