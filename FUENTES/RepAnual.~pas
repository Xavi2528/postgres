unit RepAnual;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepAnual = class(TQuickRep)
    QRGroup2: TQRGroup;
    QRExpr10: TQRExpr;
    QRBand6: TQRBand;
    QRExpr11: TQRExpr;
    QRExpr13: TQRExpr;
    QRExpr14: TQRExpr;
    QRExpr15: TQRExpr;
    QRBand1: TQRBand;
    QRExpr22: TQRExpr;
    QRExpr12: TQRExpr;
    QRExpr1: TQRExpr;
    QRLabel4: TQRLabel;
    QRLabel6: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel11: TQRLabel;
    QRGroup1: TQRGroup;
    QRLabel1: TQRLabel;
    QRLabel7: TQRLabel;
    QRExpr16: TQRExpr;
    QRLabel8: TQRLabel;
    QRExpr17: TQRExpr;
    QRShape1: TQRShape;
    QRBand3: TQRBand;
    QRShape2: TQRShape;
    procedure QRExpr10Print(sender: TObject; var Value: String);
    procedure QRExpr14Print(sender: TObject; var Value: String);
    procedure QRExpr16Print(sender: TObject; var Value: String);
  private
  public
  end;

var
  QRepAnual: TQRepAnual;

implementation

{$R *.DFM}

uses DataBases;


procedure TQRepAnual.QRExpr10Print(sender: TObject; var Value: String);
begin
value:='Informe Anual '+value;
end;

procedure TQRepAnual.QRExpr14Print(sender: TObject; var Value: String);
begin
  try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10,0)
  except
  Value:='';
  end;
end;

procedure TQRepAnual.QRExpr16Print(sender: TObject; var Value: String);
begin
  try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10,3)
  except
  Value:='';
  end;
end;

end.
