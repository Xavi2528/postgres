unit RepEnc;

interface

uses Qrctrls, QuickRpt, Classes, Controls, ExtCtrls,SysUtils, Graphics,Variants;


type
  TQRepEnc = class(TQuickRep)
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
    QRLabel11: TQRLabel;
    QRBand5: TQRBand;
    QRShape3: TQRShape;
    QRExpr5: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr2: TQRExpr;
    QRGroup1: TQRGroup;
    QRLabel5: TQRLabel;
    QRLabel6: TQRLabel;
    QRExpr1: TQRExpr;
    QRLabel2: TQRLabel;
    QRExpr3: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr12: TQRExpr;
    QRLabel3: TQRLabel;
    QRLabel9: TQRLabel;
    QRExpr13: TQRExpr;
    QRExpr14: TQRExpr;
    QRExpr10: TQRExpr;
    QRGroup2: TQRGroup;
    ChildBand1: TQRChildBand;
    QRExpr22: TQRExpr;
    QRExpr23: TQRExpr;
    QRExpr24: TQRExpr;
    QRExpr25: TQRExpr;
    QRExpr26: TQRExpr;
    procedure QRExpr8Print(sender: TObject; var Value: String);
    procedure QRDBText7Print(sender: TObject; var Value: String);
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRExpr11Print(sender: TObject; var Value: String);
    procedure QRExpr10Print(sender: TObject; var Value: String);
    procedure QRExpr7Print(sender: TObject; var Value: String);
    procedure QRExpr9Print(sender: TObject; var Value: String);
    procedure QRBand5BeforePrint(Sender: TQRCustomBand;
      var PrintBand: Boolean);
  private

  public

  end;

var
  QRepEnc: TQRepEnc;

implementation

uses DataBases, DmGeneral, idiomas;

{$R *.DFM}


procedure TQRepEnc.QRExpr8Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:=''
else
   try
   Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
   except
   Value:='';
   end;
end;


procedure TQRepEnc.QRDBText7Print(sender: TObject; var Value: String);
begin
Value:='HORA: '+Value;
end;


procedure TQRepEnc.QRExpr2Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:='';
end;

procedure TQRepEnc.QRExpr11Print(sender: TObject; var Value: String);
begin
value:=copy(value,1,5);
end;

procedure TQRepEnc.QRExpr10Print(sender: TObject; var Value: String);
begin
if copy(value,1,1)='0' then
Value:='';

if pos(':',value)>0 then
value:=copy(value,1,5);
end;

procedure TQRepEnc.QRExpr7Print(sender: TObject; var Value: String);
begin
Value:='Tel. '+value;
end;

procedure TQRepEnc.QRExpr9Print(sender: TObject; var Value: String);
begin
Value:=Ms(607)+' '+value;
end;

procedure TQRepEnc.QRBand5BeforePrint(Sender: TQRCustomBand;
  var PrintBand: Boolean);
begin
if Bases.query3.FieldByName('TPV_DES2').AsString<>'' then
childband1.enabled:=True
else
childband1.enabled:=False;
end;



end.
