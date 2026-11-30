unit RepZ;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepZ = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRBand3: TQRBand;
    QRLabel1: TQRLabel;
    QRBand4: TQRBand;
    QRLabel4: TQRLabel;
    QRLabel6: TQRLabel;
    QRSysData4: TQRSysData;
    QRShape2: TQRShape;
    QRLabel8: TQRLabel;
    QRLabel10: TQRLabel;
    QRExpr3: TQRExpr;
    QRLabel2: TQRLabel;
    QRBand5: TQRBand;
    QRExpr4: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr8: TQRExpr;
    QRGroup2: TQRGroup;
    QRExpr10: TQRExpr;
    QRShape3: TQRShape;
    QRBand6: TQRBand;
    QRExpr11: TQRExpr;
    QRExpr12: TQRExpr;
    QRExpr13: TQRExpr;
    QRExpr14: TQRExpr;
    QRExpr15: TQRExpr;
    QRBand1: TQRBand;
    QRGroup1: TQRGroup;
    QRExpr1: TQRExpr;
    QRExpr22: TQRExpr;
    QRLabel5: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel11: TQRLabel;
    QRExpr2: TQRExpr;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRExpr9: TQRExpr;
    QRShape1: TQRShape;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr9Print(sender: TObject; var Value: String);
    procedure QRExpr11Print(sender: TObject; var Value: String);
    procedure QRExpr22Print(sender: TObject; var Value: String);
  private
  public
  end;

var
  QRepZ: TQRepZ;

implementation

{$R *.DFM}

uses idiomas,Utils, DataBases;


procedure TQRepZ.QRExpr2Print(sender: TObject; var Value: String);
begin
if value='0' then
value:=''
else
  try
  Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
  except
  Value:='';
  end;
end;



procedure TQRepZ.QRExpr1Print(sender: TObject; var Value: String);
begin
if Dataset=Bases.TPVTEMP then
Exit;

if Bases.Query3.fieldbyname('TPV_ANY').asString='B' then //Es per detall terminal
begin
if Bases.Query3.fieldbyname('TPV_ANY').asString='B' then
value:='                                     Terminal '+ Bases.Query3.fieldbyname('TPV_CAN').asString;
end
else
 try
 Value:=Value+'   '+Ms(24+DayofWeek(strtodate(Value)));
 except
 end;
end;


procedure TQRepZ.QRExpr9Print(sender: TObject; var Value: String);
begin
if value='0' then
value:='';

if Dataset=Bases.TPVTEMP then
Exit;

if value<>'0' then
if Bases.Query3.fieldbyname('TPV_ANY').asString='B' then //Es per detall terminal
value:='';
end;


procedure TQRepZ.QRExpr11Print(sender: TObject; var Value: String);
begin
if Dataset=Bases.TPVTEMP then
Exit;

if Bases.Query3.fieldbyname('TPV_ANY').asString='B' then //Es per detall terminal
begin
value:='';
end;
end;



procedure TQRepZ.QRExpr22Print(sender: TObject; var Value: String);
begin
if value='0' then
value:='';
end;

end.
