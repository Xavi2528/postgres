unit Reptic;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls,SysUtils,Graphics,Variants;


type
  TQRepTic = class(TQuickRep)
    QRBand1: TQRBand;
    QRBand3: TQRBand;
    QRDBText3: TQRDBText;
    SummaryBand1: TQRBand;
    QRLabel1: TQRLabel;
    QRDBText7: TQRDBText;
    QRDBText9: TQRDBText;
    QRLabel4: TQRLabel;
    QRDBText12: TQRDBText;
    QRDBText14: TQRDBText;
    QRLabel5: TQRLabel;
    QRExpr1: TQRExpr;
    QRDBText2: TQRDBText;
    QRDBText4: TQRDBText;
    QRGroup1: TQRGroup;
    QRLabel15: TQRLabel;
    QRDBText5: TQRDBText;
    QRDBText1: TQRDBText;
    QRDBText22: TQRDBText;
    QRLabel18: TQRLabel;
    QRShape1: TQRShape;
    QRDBText6: TQRDBText;
    QRSysData2: TQRSysData;
    QRLabel3: TQRLabel;
    QRDBText8: TQRDBText;
    QRLabel2: TQRLabel;
    QRLabel6: TQRLabel;
    QRLabel7: TQRLabel;
    QRDBText17: TQRDBText;
    QRDBText16: TQRDBText;
    procedure QRDBText6Print(sender: TObject; var Value: String);
    procedure QRDBText3Print(sender: TObject; var Value: String);
    procedure QRDBText22Print(sender: TObject; var Value: String);
    procedure QRDBText9Print(sender: TObject; var Value: String);
    procedure QRLabel4Print(sender: TObject; var Value: String);
    procedure QRLabel15Print(sender: TObject; var Value: String);
    procedure QRDBText12Print(sender: TObject; var Value: String);
  private
  public
  end;

var
  QRepTic: TQRepTic;

implementation

Uses Utils, DmGeneral, DataBases, DGenCen;

{$R *.DFM}




procedure TQRepTic.QRDBText6Print(sender: TObject; var Value: String);
begin
Value:='Z: '+value;
end;


procedure TQRepTic.QRDBText3Print(sender: TObject; var Value: String);
begin
Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2);
end;


procedure TQRepTic.QRDBText22Print(sender: TObject; var Value: String);
begin
if Value<>'' then
try
    if (Value='1') then //si es varis el busca a credit per ensenyar-lo}
    begin
       if (Dgenerac.CREDITO.Locate('G_NUMZ'+';'+'G_DOC',vararrayof([DGeneraC.TPVTIC.fieldbyname('TPV_Z').asstring,DGeneraC.TPVTIC.fieldbyname('TPV_DOC').asstring]),[])) then
       Value:=DgeneraC.CREDITO.fieldbyname('G_NOMC').asstring
       else
       if (Dgenerac.TOTPAGO.Locate('G_NUMZ'+';'+'G_DOC',vararrayof([DGeneraC.TPVTIC.fieldbyname('TPV_Z').asstring,DGeneraC.TPVTIC.fieldbyname('TPV_DOC').asstring]),[])) then
       Value:=DgeneraC.TOTPAGO.fieldbyname('G_NOMC').asstring
    end
    else
      if dGeneral.CLITPV.locate('CLI_TIE'+';'+'CLI_COD',vararrayof([tie_Act,Value]),[]) then
      Value:=Dgeneral.CLITPV.fieldbyname('CLI_NOM').asstring;

 Value:=copy(value,1,22);
 except
end;
end;


procedure TQRepTic.QRDBText9Print(sender: TObject; var Value: String);
begin
try
if strtofloat(Value)<0 then
Value:=copy(Value,2,length(Value))
except
end;
    try
      Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2);
    except
      Value:='';
    end;
end;



procedure TQRepTic.QRLabel4Print(sender: TObject; var Value: String);
begin
if (DGeneraC.TPVtic.fieldbyname('TPV_CAN').asfloat<0) then
begin
   dgeneral.TpvMov.Locate('G_COD',dgeneraC.TPVtic.fieldbyname('TPV_COB').asstring,[]);
   Value:= dgeneral.TpvMov.fieldbyname('g_des').asstring;
end;
end;



procedure TQRepTic.QRLabel15Print(sender: TObject; var Value: String);
begin
Dgenerac.TpvTic.Locate('TPV_Z'+';'+'TPV_DOC',vararrayof([Bases.query3.fieldbyname('TPV_Z').asString,Bases.query3.fieldbyname('TPV_DOC').asString]),[]);
end;



procedure TQRepTic.QRDBText12Print(sender: TObject; var Value: String);
begin
VALUE:='TIQUET: '+value;
end;

end.
