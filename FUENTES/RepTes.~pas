unit RepTes;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, sysUtils, DB, DBTables;

type
  TQRepTes = class(TQuickRep)
    QRBand3: TQRBand;
    QRDBText10: TQRDBText;
    QRDBText3: TQRDBText;
    QRDBText2: TQRDBText;
    QRLabel10: TQRLabel;
    QRLabel17: TQRLabel;
    QRDBText1: TQRDBText;
    QRLabel18: TQRLabel;
    QRDBText4: TQRDBText;
    QRLabel15: TQRLabel;
    QRDBText5: TQRDBText;
    QRLabel1: TQRLabel;
    QRLabel2: TQRLabel;
    QRDBText6: TQRDBText;
    QRLabel3: TQRLabel;
    QRDBText7: TQRDBText;
    QRDBText8: TQRDBText;
    QRLabel4: TQRLabel;
    QRLabel11: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel14: TQRLabel;
    QRLabel16: TQRLabel;
    QRSubDetail1: TQRSubDetail;
    QRLabel13: TQRLabel;
    QRBand1: TQRBand;
    QRShape1: TQRShape;
    QRLabel6: TQRLabel;
    QRDBText9: TQRDBText;
    QRDBText11: TQRDBText;
    QRLabel7: TQRLabel;
    QRLabel8: TQRLabel;
    QRDBText12: TQRDBText;
    QRDBText13: TQRDBText;
    QRLabel9: TQRLabel;
    QRLabel19: TQRLabel;
    QRDBText14: TQRDBText;
    Query3: TQuery;
    DataSource3: TDataSource;
    QRLabel20: TQRLabel;
    QRLabel21: TQRLabel;
    QRGroup1: TQRGroup;
    QRDBText15: TQRDBText;
    QRDBText16: TQRDBText;
    ChildBand2: TQRChildBand;
    QRLabel22: TQRLabel;
    QRLabel5: TQRLabel;
    QRShape2: TQRShape;
    QRLabel23: TQRLabel;
    QRLabel24: TQRLabel;
    QRLabel25: TQRLabel;
    QRLabel26: TQRLabel;
    QRLabel30: TQRLabel;
    QRLabel29: TQRLabel;
    QRLabel28: TQRLabel;
    QRLabel27: TQRLabel;
    QRLabel31: TQRLabel;
    QRLabel32: TQRLabel;
    QRLabel33: TQRLabel;
    QRLabel34: TQRLabel;
    QRLabel36: TQRLabel;
    QRLabel35: TQRLabel;
    QEME200: TQRDBText;
    QEME100: TQRDBText;
    QEME50: TQRDBText;
    QEME20: TQRDBText;
    QEME10: TQRDBText;
    QEME5: TQRDBText;
    QEME2: TQRDBText;
    QEME1: TQRDBText;
    QEM50: TQRDBText;
    QEM20: TQRDBText;
    QEM10: TQRDBText;
    QEM05: TQRDBText;
    QEM02: TQRDBText;
    QEM01: TQRDBText;
    QRDBText19: TQRDBText;
    QRDBText20: TQRDBText;
    QRDBText21: TQRDBText;
    QRDBText22: TQRDBText;
    QRDBText23: TQRDBText;
    QRDBText24: TQRDBText;
    QRDBText25: TQRDBText;
    QRDBText26: TQRDBText;
    QRDBText27: TQRDBText;
    QRDBText28: TQRDBText;
    QRDBText29: TQRDBText;
    QRDBText30: TQRDBText;
    QRDBText31: TQRDBText;
    QRDBText32: TQRDBText;
    QRLabel37: TQRLabel;
    QRDBText17: TQRDBText;
    QRDBText18: TQRDBText;
    procedure QRDBText6Print(sender: TObject; var Value: String);
    procedure QRLabel13Print(sender: TObject; var Value: String);
    procedure QRDBText2Print(sender: TObject; var Value: String);
    procedure QRDBText14Print(sender: TObject; var Value: String);
    procedure QRLabel11Print(sender: TObject; var Value: String);
    procedure QRDBText10Print(sender: TObject; var Value: String);
    procedure QRLabel20Print(sender: TObject; var Value: String);
    procedure QRLabel21Print(sender: TObject; var Value: String);
    procedure QRLabel19Print(sender: TObject; var Value: String);
    procedure QRLabel8Print(sender: TObject; var Value: String);
    procedure QRDBText12Print(sender: TObject; var Value: String);
    procedure QRDBText15Print(sender: TObject; var Value: String);
    procedure QEM01Print(sender: TObject; var Value: String);
    procedure QRLabel37Print(sender: TObject; var Value: String);
    procedure QRDBText17Print(sender: TObject; var Value: String);
  private
  public
  end;

var
  QRepTes: TQRepTes;

implementation


uses idiomas, DataBases, DmGeneral;

{$R *.DFM}




procedure TQRepTes.QRDBText6Print(sender: TObject; var Value: String);
begin
    try
      Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
    except
      Value:='';
    end;
end;


procedure TQRepTes.QRLabel13Print(sender: TObject; var Value: String);
begin
 Value:='+';
 If Query3.fieldbyname('G_IMP').asstring='' then
 Value:='';
 If Query3.fieldbyname('G_TIP').asstring='1' then  {negativo}
 Value:='-';
end;



procedure TQRepTes.QRDBText2Print(sender: TObject; var Value: String);
begin
try
Value:=Value+' '+Ms(24+DayofWeek(strTodate(Value)));
except
end;
end;



procedure TQRepTes.QRDBText14Print(sender: TObject; var Value: String);
begin
if Bases.Query3.fieldbyname('TIC_CAN').asString='0' then
value:=''
else
   try
   if strTofloat(Value)<0 then
   Value:=FloatToStrF(strTofloat(Value)*-1,ffNumber, 10, 2)
   else
   Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2);
   except
   Value:='';
   end;
end;


procedure TQRepTes.QRLabel11Print(sender: TObject; var Value: String);
begin
IF dgeneral.TRABAJADOR.locate('G_COD',Bases.Query3.fieldbyname('NUM_CAI').asstring,[]) then
   value:= COPY(dgeneral.TRABAJADOR.fieldbyname('G_DES').asstring,1,20);
end;


procedure TQRepTes.QRDBText10Print(sender: TObject; var Value: String);
begin
Query3.close;
Query3.sql.clear;
Query3.sql.add('SELECT G_COD,G_DES,G_TIP,SUM(G_IMP) as G_IMP FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+Bases.query3.fieldbyname('NUM_PEND').asstring+'\'+any_Act+'\T42MOV.db"');
Query3.sql.add('WHERE G_NUMZ='+Value);
Query3.sql.add('GROUP BY G_COD,G_DES,G_TIP');
Query3.sql.add('ORDER BY G_COD,G_TIP');
Query3.open;
end;


procedure TQRepTes.QRLabel20Print(sender: TObject; var Value: String);
begin
Value:=copy(Query3.fieldbyname('G_DES').asstring,1,20);
end;


procedure TQRepTes.QRLabel21Print(sender: TObject; var Value: String);
begin
   try
   Value:=FloatToStrF(Query3.fieldbyname('G_IMP').asFloat,ffNumber, 10, 2)
   except
   Value:='';
   end;
end;



procedure TQRepTes.QRLabel19Print(sender: TObject; var Value: String);
begin
if Bases.Query3.fieldbyname('TIC_CAN').asString='0' then
Value:=''
else
    begin
        if Bases.Query3.FieldByName('TIC_CUA').asfloat>0 then   //Descuadre
        Value:=Ms(582)+' '+Ms(576)
        else
        Value:=Ms(582)+' '+Ms(577);
    end;
end;



procedure TQRepTes.QRLabel8Print(sender: TObject; var Value: String);
begin
if Bases.Query3.fieldbyname('TIC_CAN').asString='0' then
Value:='';
end;


procedure TQRepTes.QRDBText12Print(sender: TObject; var Value: String);
begin
if Bases.Query3.fieldbyname('TIC_CAN').asString='0' then
value:=''
else
QRDBText6Print(sender,Value);
end;



procedure TQRepTes.QRDBText15Print(sender: TObject; var Value: String);
begin
Dgeneral.TIENDA.Locate('EM_COD',Value,[]);
value:=value+' - '+Dgeneral.TIENDA.fieldbyname('EM_NOM').asString;
end;




procedure TQRepTes.QEM01Print(sender: TObject; var Value: String);
begin
if value='0' then
Value:='';
end;


procedure TQRepTes.QRLabel37Print(sender: TObject; var Value: String);
begin
if Bases.Query3.fieldbyname('TIC_DES').asString='' then
Value:='';
end;



procedure TQRepTes.QRDBText17Print(sender: TObject; var Value: String);
begin
if Bases.Query3.fieldbyname('TIC_DES').asString='' then
Value:=''
else
QRDBText6Print(Sender,Value);
end;


end.
