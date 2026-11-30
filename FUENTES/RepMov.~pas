unit RepMov;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepMov = class(TQuickRep)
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
    QRLabel11: TQRLabel;
    QRBand5: TQRBand;
    QRShape3: TQRShape;
    QRExpr5: TQRExpr;
    QRLabel3: TQRLabel;
    QRExpr8: TQRExpr;
    QRExpr2: TQRExpr;
    QRExpr1: TQRExpr;
    QRExpr3: TQRExpr;
    QRLabel6: TQRLabel;
    QRGroup1: TQRGroup;
    QRExpr7: TQRExpr;
    QRGroup2: TQRGroup;
    QRExpr4: TQRExpr;
    procedure QRExpr8Print(sender: TObject; var Value: String);
    procedure QRExpr4Print(sender: TObject; var Value: String);
    procedure QRExpr7Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr3Print(sender: TObject; var Value: String);
    procedure QRExpr6Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepMov: TQRepMov;

implementation

uses DataBases, DmGeneral;

{$R *.DFM}




procedure TQRepMov.QRExpr8Print(sender: TObject; var Value: String);
begin
 If Bases.Query3.fieldbyname('TPV_IMP').asstring='' then
 Value:=''
 else
   try
   Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
   except
   Value:='';
   end;
end;


procedure TQRepMov.QRExpr4Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,20);
end;


procedure TQRepMov.QRExpr7Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,5);
end;


procedure TQRepMov.QRExpr1Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:=''
else
if Dgeneral.TRABAJADOR.Locate('G_COD',Value, []) then
Value:=Dgeneral.TRABAJADOR.fieldbyname('G_DES').asstring;
value:=copy(value,1,12);
end;



procedure TQRepMov.QRExpr3Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:='';
end;



procedure TQRepMov.QRExpr6Print(sender: TObject; var Value: String);
begin
Value:=copy(value,1,25);
end;


procedure TQRepMov.QRExpr2Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,5);
end;

end.
