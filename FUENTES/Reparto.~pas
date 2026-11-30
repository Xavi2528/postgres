unit Reparto;

interface

uses  Classes, Controls, ExtCtrls, Qrctrls, QuickRpt,Variants;

type
  TQReparto = class(TQuickRep)
    QRBand2: TQRBand;
    QRGroup1: TQRGroup;
    QRBand1: TQRBand;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRDBText2: TQRDBText;
    QRDBText1: TQRDBText;
    QRLabel5: TQRLabel;
    QRDBText3: TQRDBText;
    QRDBText4: TQRDBText;
    QRDBText5: TQRDBText;
    QRDBText6: TQRDBText;
    QRDBText7: TQRDBText;
    QRDBText8: TQRDBText;
    QRDBText9: TQRDBText;
    QRDBText10: TQRDBText;
    QRBand3: TQRBand;
    QRLabel18: TQRLabel;
    QRBand4: TQRBand;
    QRLabel3: TQRLabel;
    QRLabel7: TQRLabel;
    QRShape2: TQRShape;
    QRExpr1: TQRExpr;
    QRcli1: TQRLabel;
    QRcli2: TQRLabel;
    QRcli3: TQRLabel;
    QRcli4: TQRLabel;
    QRcli5: TQRLabel;
    QRcli6: TQRLabel;
    QRCli7: TQRLabel;
    QRCli8: TQRLabel;
    ChildBand1: TQRChildBand;
    QRncli1: TQRLabel;
    QRncli2: TQRLabel;
    QRncli3: TQRLabel;
    QRncli4: TQRLabel;
    QRnCli5: TQRLabel;
    QRnCli6: TQRLabel;
    QRncli7: TQRLabel;
    QRnCli8: TQRLabel;
    QRShape1: TQRShape;
    QRLabel1: TQRLabel;
    QRLabelord: TQRLabel;
    QRLabelOrd1: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel13: TQRLabel;
    QRSysData2: TQRSysData;
    QRGroup2: TQRGroup;
    QRDBText11: TQRDBText;
    procedure QRepartoBeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
    procedure QRDBText3Print(sender: TObject; var Value: String);
    procedure QRDBText2Print(sender: TObject; var Value: String);
    procedure QRcli1Print(sender: TObject; var Value: String);
    procedure QRBand3BeforePrint(Sender: TQRCustomBand;
      var PrintBand: Boolean);
    procedure QRncli1Print(sender: TObject; var Value: String);
    procedure QRDBText11Print(sender: TObject; var Value: String);
  private
    Pag:integer;
    Vehi:String;
  public
    Listcli:TStringList;
    dia,ruta,viaje:String;
  end;

var
  QReparto: TQReparto;


implementation

uses DataBases, DmGeneral;

{$R *.DFM}

procedure TQReparto.QRepartoBeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
Pag:=0;
vehi:=Dataset.fieldbyname('lin_clave').asstring;
end;



procedure TQReparto.QRDBText3Print(sender: TObject; var Value: String);
var
clien:string;
begin
if ((Pag*8)+(Sender as TQRDBText).Tag)<ListCli.Count then
clien:= ListCli[((Pag*8)+(Sender as TQRDBText).Tag)]
else
begin
Value:='';
Exit;
end;
	if clien='0' then
	Value:=''
	else
	begin
	if Value<>'0' then
	Value:=copy(Value,1,5)
	else
	Value:='-----';
	end;
end;


procedure TQReparto.QRDBText2Print(sender: TObject; var Value: String);
begin
Value:=copy(Value,1,22);
end;


procedure TQReparto.QRcli1Print(sender: TObject; var Value: String);
begin
if ((Pag*8)+(Sender as TQRLabel).Tag)<ListCli.Count then
begin
Value:= ListCli[((Pag*8)+(Sender as TQRLabel).Tag)];
if pos('*',Value)<>0 then
Value:=copy(Value,1,pos('*',Value)-1);
	if value='0' then
	Value:='';
end
else
Value:='';
(Sender as TQRLabel).Hint:=Value;
end;



procedure TQReparto.QRBand3BeforePrint(Sender: TQRCustomBand;
  var PrintBand: Boolean);
begin
Pag:=Pag+1;
end;



procedure TQReparto.QRncli1Print(sender: TObject; var Value: String);
var
NomSpeed:TQRLabel;
num:string;
begin
num:=Copy((Sender as TQrLabel).Name,7,1);
NomSpeed := (FindComponent(('QRCli'+num)) as TQrLabel);
  num:= NomSpeed.Hint;
  try
    if (dGeneral.CONFREP.locate('G_DIA'+';'+'G_RUT'+';'+'G_VIA'+';'+'G_CLI',vararrayof([dia,ruta,viaje,num]),[])) then
    Value:=dGeneral.CONFREP.fieldbyname('G_DES').asstring
    else
    Value:='';
  except
    Value:='';
  end;
end;




procedure TQReparto.QRDBText11Print(sender: TObject; var Value: String);
begin
try
 if Dgeneral.GProd.locate('G_COD',Value,[]) then
 Value:= '** '+Dgeneral.GProd.fieldbyname('G_DES').asstring+' **';
except
end;
end;

end.
