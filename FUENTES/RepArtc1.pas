unit RepArtc1;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepArtC1 = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRBand1: TQRBand;
    QRSysData1: TQRSysData;
    QRExpr6: TQRExpr;
    QRExpr1: TQRExpr;
    QRLabel1: TQRLabel;
    QRBand4: TQRBand;
    QRLabel4: TQRLabel;
    QRSysData4: TQRSysData;
    QRShape2: TQRShape;
    QRLabel8: TQRLabel;
    QRLabel11: TQRLabel;
    QRExpr3: TQRExpr;
    QRLabel3: TQRLabel;
    QRGroup2: TQRGroup;
    QRGroup1: TQRGroup;
    QRDBText1: TQRDBText;
    QRBand3: TQRBand;
    QRExpr10: TQRExpr;
    QRShape3: TQRShape;
    QRBand5: TQRBand;
    QRLabel2: TQRLabel;
    QRExpr5: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr11: TQRExpr;
    QRGroup3: TQRGroup;
    QRBand6: TQRBand;
    QRExpr12: TQRExpr;
    QRExpr13: TQRExpr;
    QRShape1: TQRShape;
    QRExpr14: TQRExpr;
    QRExpr17: TQRExpr;
    QRExpr18: TQRExpr;
    QRExpr20: TQRExpr;
    QRExpr21: TQRExpr;
    QRExpr22: TQRExpr;
    QRLabel6: TQRLabel;
    QRLabel10: TQRLabel;
    QRLabel5: TQRLabel;
    QRLabel9: TQRLabel;
    QRExpr2: TQRExpr;
    QRExpr15: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr4: TQRExpr;
    QRExpr9: TQRExpr;
    QRExpr16: TQRExpr;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRDBText4Print(sender: TObject; var Value: String);
    procedure QRExpr7Print(sender: TObject; var Value: String);
    procedure QRExpr14Print(sender: TObject; var Value: String);
    procedure QRExpr6Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepArtC1: TQRepArtC1;

implementation

uses DataBases, DmGeneral,idiomas;

{$R *.DFM}




procedure TQRepArtC1.QRExpr2Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:=''
else
begin
if uppercase(Qrlabel3.Caption)='TIQUETS' then
Exit;
          try
          Value:=FloatToStrF(strTofloat(Value),ffNumber, 8, 2)
          except
          Value:='';
          end;
end;
end;


procedure TQRepArtC1.QRDBText4Print(sender: TObject; var Value: String);
begin
if value='' then Exit;

        if Uppercase((Sender as TQRDBText).DataField)='TPV_GCAI' then
        begin
        if Dgeneral.GCAJA.locate('G_COD',Value, []) then
        Value:=Value+' - '+Dgeneral.GCAJA.fieldbyname('G_DES').asstring;
        end
        else
        begin
        if Dgeneral.TRABAJADOR.locate('G_COD',Value, []) then
        Value:=Value+' - '+Dgeneral.trabajador.fieldbyname('G_DES').asstring;
        end;
end;



procedure TQRepArtC1.QRExpr7Print(sender: TObject; var Value: String);
begin
if Value='0' then
Value:='';

  if pos(DecimalSeparator,value)<>0 then   {si te decimals, es pes i ho formateja }
  try
  Value:=FloatToStrF(strTofloat(Value),ffFixed, 10, 3);
  except
  end;
end;


procedure TQRepArtC1.QRExpr14Print(sender: TObject; var Value: String);
begin
if Bases.Query3.fieldbyname('TPV_ART').asString<>'' then
Value :=Ms(131)+'  '+ Value
else
Value:='';
end;

    

procedure TQRepArtC1.QRExpr6Print(sender: TObject; var Value: String);
begin
Value:=copy(value,1,25);
end;


end.

