unit RepApc;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepAppcc = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRBand1: TQRBand;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRExpr6: TQRExpr;
    QRLabel1: TQRLabel;
    QRBand4: TQRBand;
    QRSysData4: TQRSysData;
    QRShape2: TQRShape;
    QRLabel8: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel3: TQRLabel;
    QRExpr2: TQRExpr;
    QRExpr1: TQRExpr;
    QRGroup1: TQRGroup;
    QRExpr7: TQRExpr;
    QRLabel6: TQRLabel;
    QRExpr9: TQRExpr;
    ChildBand1: TQRChildBand;
    QRExpr4: TQRExpr;
    QRDBText4: TQRDBText;
    QRShape1: TQRShape;
    QRLabel2: TQRLabel;
    QRDBText3: TQRDBText;
    QRExpr3: TQRExpr;
    procedure QRDBText4Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepAppcc: TQRepAppcc;

implementation

uses DataBases, DmGeneral;

{$R *.DFM}




procedure TQRepAppcc.QRDBText4Print(sender: TObject; var Value: String);
begin
try
dgeneral.TIENDA.locate('EM_COD',value,[]);
value:=value+' - '+dgeneral.TIENDA.fieldbyname('EM_NOM').AsString;
except
end;
end;



procedure TQRepAppcc.QRExpr1Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,15);
end;


procedure TQRepAppcc.QRExpr2Print(sender: TObject; var Value: String);
begin
 ChildBand1.Enabled:=False;

if (Bases.Query3.fieldbyname('G_NOMC').asString<>'') then   //hay comentario
ChildBand1.Enabled:=True;
end;


end.
