unit RepElab;

interface

uses  SysUtils, Messages, Classes, Graphics, Controls,
  Quickrpt,  Db, DBTables, ExtCtrls, Qrctrls;

type
  TQRepElab = class(TQuickRep)
    QRBand3: TQRBand;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRBand1: TQRBand;
    QRBand4: TQRBand;
    QRLabel5: TQRLabel;
    QRDBText1: TQRDBText;
    QRDBText74: TQRDBText;
    QRDBText2: TQRDBText;
    QRLabel7: TQRLabel;
    QRShape3: TQRShape;
    QRShape1: TQRShape;
    QRDBText3: TQRDBText;
    QRShape2: TQRShape;
    QRShape4: TQRShape;
    QRDBText4: TQRDBText;
    QRDBText5: TQRDBText;
    QRShape5: TQRShape;
    QRShape6: TQRShape;
    QRShape7: TQRShape;
    QRShape8: TQRShape;
    QRDBText6: TQRDBText;
    QRShape9: TQRShape;
    QRDBText7: TQRDBText;
    QRShape10: TQRShape;
    QRDBText8: TQRDBText;
    QRShape11: TQRShape;
    QRDBText9: TQRDBText;
    QRShape12: TQRShape;
    QRDBText10: TQRDBText;
    QRShape13: TQRShape;
    QRShape14: TQRShape;
    QRDBText11: TQRDBText;
    QRDBText12: TQRDBText;
    QRShape15: TQRShape;
    QRShape16: TQRShape;
    QRDBText13: TQRDBText;
    QRDBText14: TQRDBText;
    QRShape17: TQRShape;
    QRDBText15: TQRDBText;
    QRShape18: TQRShape;
    QRDBText16: TQRDBText;
    QRShape19: TQRShape;
    QRDBText17: TQRDBText;
    QRShape20: TQRShape;
    QRDBText18: TQRDBText;
    QRShape21: TQRShape;
    QRDBText19: TQRDBText;
    QRShape22: TQRShape;
    QRDBText20: TQRDBText;
    QRShape23: TQRShape;
    QRDBText21: TQRDBText;
    QRShape24: TQRShape;
    QRDBText22: TQRDBText;
    QRShape25: TQRShape;
    QRShape26: TQRShape;
    QRDBText23: TQRDBText;
    QRShape27: TQRShape;
    QRShape28: TQRShape;
    QRDBText24: TQRDBText;
    QRShape29: TQRShape;
    QRDBText25: TQRDBText;
    QRShape30: TQRShape;
    QRDBText26: TQRDBText;
    QRDBText27: TQRDBText;
    QRDBText28: TQRDBText;
    QRShape31: TQRShape;
    QRShape32: TQRShape;
    QRDBText29: TQRDBText;
    QRDBText30: TQRDBText;
    QRShape33: TQRShape;
    QRDBText31: TQRDBText;
    QRShape34: TQRShape;
    QRDBText32: TQRDBText;
    QRShape35: TQRShape;
    QRDBText33: TQRDBText;
    QRShape36: TQRShape;
    QRDBText34: TQRDBText;
    QRShape37: TQRShape;
    QRDBText35: TQRDBText;
    QRShape38: TQRShape;
    QRDBText36: TQRDBText;
    QRShape39: TQRShape;
    QRDBText37: TQRDBText;
    QRShape40: TQRShape;
    QRDBText38: TQRDBText;
    QRShape41: TQRShape;
    QRDBText39: TQRDBText;
    QRShape42: TQRShape;
    QRDBText40: TQRDBText;
    QRShape43: TQRShape;
    QRShape44: TQRShape;
    QRShape45: TQRShape;
    QRShape46: TQRShape;
    QRShape47: TQRShape;
    QRShape48: TQRShape;
    QRShape49: TQRShape;
    QRShape50: TQRShape;
    QRShape51: TQRShape;
    QRShape52: TQRShape;
    QRDBText41: TQRDBText;
    QRDBText42: TQRDBText;
    QRDBText43: TQRDBText;
    QRDBText44: TQRDBText;
    QRDBText45: TQRDBText;
    QRDBText46: TQRDBText;
    QRDBText47: TQRDBText;
    QRDBText48: TQRDBText;
    QRDBText49: TQRDBText;
    QRDBText50: TQRDBText;
    QRDBText51: TQRDBText;
    QRShape53: TQRShape;
    QRShape54: TQRShape;
    QRDBText52: TQRDBText;
    QRShape55: TQRShape;
    QRDBText53: TQRDBText;
    QRShape56: TQRShape;
    QRDBText54: TQRDBText;
    QRShape57: TQRShape;
    QRDBText55: TQRDBText;
    QRShape58: TQRShape;
    QRDBText56: TQRDBText;
    QRShape59: TQRShape;
    QRDBText57: TQRDBText;
    QRShape60: TQRShape;
    QRDBText58: TQRDBText;
    QRShape61: TQRShape;
    QRDBText59: TQRDBText;
    QRShape62: TQRShape;
    QRDBText60: TQRDBText;
    QRShape63: TQRShape;
    QRDBText61: TQRDBText;
    QRShape64: TQRShape;
    QRDBText62: TQRDBText;
    QRShape65: TQRShape;
    QRDBText63: TQRDBText;
    QRShape66: TQRShape;
    QRDBText64: TQRDBText;
    QRShape67: TQRShape;
    QRDBText65: TQRDBText;
    QRShape68: TQRShape;
    QRShape69: TQRShape;
    QRShape70: TQRShape;
    QRShape71: TQRShape;
    QRShape72: TQRShape;
    QRShape73: TQRShape;
    QRShape74: TQRShape;
    QRDBText66: TQRDBText;
    QRDBText67: TQRDBText;
    QRDBText68: TQRDBText;
    QRDBText69: TQRDBText;
    QRDBText70: TQRDBText;
    QRDBText71: TQRDBText;
    QRDBText72: TQRDBText;
    QRDBText73: TQRDBText;
    QRExpr2: TQRExpr;
    QRExpr1: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr9: TQRExpr;
    QRExpr10: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr12: TQRExpr;
    QRExpr13: TQRExpr;
    QRExpr14: TQRExpr;
    QRExpr15: TQRExpr;
    QRExpr16: TQRExpr;
    QRExpr17: TQRExpr;
    QRExpr18: TQRExpr;
    QRExpr19: TQRExpr;
    QRExpr20: TQRExpr;
    QRExpr21: TQRExpr;
    QRExpr22: TQRExpr;
    QRExpr23: TQRExpr;
    QRExpr24: TQRExpr;
    QRExpr25: TQRExpr;
    QRExpr26: TQRExpr;
    QRExpr27: TQRExpr;
    QRExpr28: TQRExpr;
    QRExpr29: TQRExpr;
    QRExpr30: TQRExpr;
    QRExpr31: TQRExpr;
    QRExpr32: TQRExpr;
    QRExpr33: TQRExpr;
    QRExpr34: TQRExpr;
    QRExpr35: TQRExpr;
    QRShape75: TQRShape;
    QRExpr36: TQRExpr;
    procedure QRDBText4Print(sender: TObject; var Value: String);
    procedure QRDBText1Print(sender: TObject; var Value: String);
    procedure QRDBText74Print(sender: TObject; var Value: String);
  private
  public
  end;

var
  QRepElab: TQRepElab;

  implementation

uses Databases, DmGeneral;

{$R *.DFM}


procedure TQRepElab.QRDBText4Print(sender: TObject; var Value: String);
begin
if value<>'0' then
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 12, Totdec)
  else
  Value:='';
end;


procedure TQRepElab.QRDBText1Print(sender: TObject; var Value: String);
begin
  try
   Dgeneral.CLIENTES.Locate('CLI_COD',Value,[]);
  except
  end;
end;

procedure TQRepElab.QRDBText74Print(sender: TObject; var Value: String);
begin
Value:=copy(Value,1,20);
end;

end.
