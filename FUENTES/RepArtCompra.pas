unit RepArtCompra;

interface

uses  Classes, Controls, ExtCtrls, Qrctrls, QuickRpt,SysUtils;


type
  TQRepArtCompra = class(TQuickRep)
    QRBand2: TQRBand;
    QRGroup1: TQRGroup;
    QRLabel1: TQRLabel;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRBand3: TQRBand;
    QRLabel2: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel7: TQRLabel;
    QRShape2: TQRShape;
    QRLabel6: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel5: TQRLabel;
    QRExpr2: TQRExpr;
    QRBand6: TQRBand;
    QRExpr1: TQRExpr;
    QRExpr14: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr5: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr6: TQRExpr;
    QRLabel3: TQRLabel;
    QRLabel8: TQRLabel;
    QRLabel15: TQRLabel;
    procedure QRExpr4Print(sender: TObject; var Value: String);
    procedure QRExpr6Print(sender: TObject; var Value: String);
    procedure QRExpr8Print(sender: TObject; var Value: String);
    procedure QRLabel15Print(sender: TObject; var Value: String);
    procedure QRExpr3Print(sender: TObject; var Value: String);
    procedure QRExpr5Print(sender: TObject; var Value: String);
  private
    function VerCta(Value: String):String;
  public

  end;

var
  QRepArtCompra: TQRepArtCompra;

implementation

uses QRPrntr, DataBases, DmGeneral,Utils, Idiomas;

{$R *.DFM}


procedure TQRepArtCompra.QRExpr4Print(sender: TObject; var Value: String);
begin
    if trim(Value)<>'' then
      if (Bases.TIVA.Locate('G_Cod',Value,[])) then
      Value:= Bases.TIVA.FieldByName('tpci').asstring;
end;


procedure TQRepArtCompra.QRExpr6Print(sender: TObject; var Value: String);
begin
if (trim(Value)='D') or (trim(Value)='H') then
Exit; 
    if (trim(Value)<>'') and (Dgeneral.Gcentro.Locate('G_Cod',Value,[])) then
      value:=copy( Dgeneral.Gcentro.FieldByName('g_des').asstring,1,9);
end;


procedure TQRepArtCompra.QRExpr8Print(sender: TObject; var Value: String);
begin
	value:=copy(value,1,10);
end;


procedure TQRepArtCompra.QRLabel15Print(sender: TObject;
  var Value: String);
begin
 if PageNumber =1 then
 value:=''
else
 value:=Qrlabel1.caption;
end;



procedure TQRepArtCompra.QRExpr3Print(sender: TObject; var Value: String);
begin
if Tag=0 then
begin
Value:=VerCta(Value);
Exit;
end;

 if Bases.Querycli.fieldbyname('ART_BAJ').AsString='' then
 Value:=VerCta(Value)
 else
 Value:=uppercase(' '+Ms(498))+': '+ Bases.Querycli.fieldbyname('ART_BAJ').AsString;
end;


function TQRepArtCompra.VerCta(Value: String):String;
begin
    try
    if Dgeneral.cuenta.Locate('G_Cod',Value,[]) then
    Result:=value+'-'+copy( Dgeneral.Cuenta.FieldByName('g_des').asstring,1,14);
    except
    end;
end;


procedure TQRepArtCompra.QRExpr5Print(sender: TObject; var Value: String);
begin
if Tag=0 then
begin
Value:=VerCta(Value);
Exit;
end;

 if Bases.Querycli.fieldbyname('ART_BAJ').AsString='' then
 Value:=VerCta(Value)
 else
 Value:='  ALTA: '+ Bases.Querycli.fieldbyname('ART_AL').AsString;
end;




end.
