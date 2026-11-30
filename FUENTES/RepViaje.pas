unit RepViaje;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls,
	SysUtils,DataBases,DmCompra;


type
  TQRRepViaje = class(TQuickRep)
    QRBand1: TQRBand;
    QRBand4: TQRBand;
    QRExpr1: TQRExpr;
    QRExpr5: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr2: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr6: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr9: TQRExpr;
    QRExpr10: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr12: TQRExpr;
    QRLabel20: TQRLabel;
    QRLabel21: TQRLabel;
    QRBand3: TQRBand;
    QRLabel17: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel16: TQRLabel;
    QRDBText14: TQRDBText;
    QRDBText15: TQRDBText;
    QRDBText16: TQRDBText;
    QRDBText17: TQRDBText;
    QRDBText18: TQRDBText;
    QRLabel2: TQRLabel;
    QRLabel1: TQRLabel;
    QRLabel6: TQRLabel;
    QRShape5: TQRShape;
    QRShape6: TQRShape;
    QRDBText13: TQRDBText;
    QRDBText19: TQRDBText;
    QRDBText21: TQRDBText;
    QRLabel15: TQRLabel;
    QRLabel7: TQRLabel;
    QRLabel8: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel5: TQRLabel;
    QRDBText10: TQRDBText;
    QRDBText9: TQRDBText;
    QRDBText11: TQRDBText;
    QRDBText1: TQRDBText;
    QRDBText3: TQRDBText;
    QRDBText4: TQRDBText;
    QRLabel10: TQRLabel;
    QRDBText6: TQRDBText;
    QRLabel18: TQRLabel;
    QRDBText8: TQRDBText;
    QRLabel13: TQRLabel;
    QRLabel14: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel11: TQRLabel;
    QRLabel19: TQRLabel;
    QRDBText2: TQRDBText;
    procedure QRExpr3Print(sender: TObject; var Value: String);
    procedure QRExpr5Print(sender: TObject; var Value: String);
  private
  public

  end;

var
  QRRepViaje: TQRRepViaje;

implementation

uses DmGeneral;

{$R *.DFM}




procedure TQRRepViaje.QRExpr3Print(sender: TObject; var Value: String);
begin
if (value='0') or (Value='') then
Value:='-----';
end;

procedure TQRRepViaje.QRExpr5Print(sender: TObject; var Value: String);
begin
Value:=copy(Value,1,22);
end;

end.
