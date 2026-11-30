unit DmCliente;

interface

uses
  SysUtils, Windows, Messages, Classes, Graphics, Controls, Forms,
  Dialogs, DBTables, DB, BDE,variants, Mask;

type
  TDCliente = class(TDataModule)
    DataCLI: TDataSource;
    CLIENTES: TTable;
    CLIGRU: TTable;
    DataCliGru: TDataSource;
    GART: TTable;
    DATAGART: TDataSource;
    CLIGRUG_GRU: TIntegerField;
    CLIGRUG_DES: TStringField;          { Camp Lookup grup venda }
    CLIGRUG_DTO: TStringField;
    CLIGRUG_CLI: TIntegerField;
    AVISOT: TTable;
    DataAvisot: TDataSource;
    ARTPREU: TTable;
    DataArtpreu: TDataSource;
    ARTPREUNOMART: TStringField;
    ARTPREUNOMTARIFA: TStringField;
    ARTPREUART_COD: TIntegerField;
    ARTPREUART_TAR: TIntegerField;
    ARTPREUpv1: TFloatField;
    ARTPREUpv1s: TFloatField;
    ARTPREUdto1: TFloatField;
    ARTPREUben: TFloatField;
    ARTPREUpvi: TFloatField;
    ARTPREUpvis: TFloatField;
    ARTPREUdif: TFloatField;
    ARTPREUBENT: TFloatField;
    ARTPREUpv2: TFloatField;
    ARTPREUpv2s: TFloatField;
    ARTPREUdto2: TFloatField;
    ARTPREUpv3: TFloatField;
    ARTPREUpv3s: TFloatField;
    ARTPREUdto3: TFloatField;
    ARTPREUpv4: TFloatField;
    ARTPREUpv4s: TFloatField;
    ARTPREUdto4: TFloatField;
    ARTPREUpv5: TFloatField;
    ARTPREUpv5s: TFloatField;
    ARTPREUdto5: TFloatField;
    ARTPREUpv6: TFloatField;
    ARTPREUpv6s: TFloatField;
    ARTPREUdto6: TFloatField;
    ARTPREUpv7: TFloatField;
    ARTPREUpv7s: TFloatField;
    ARTPREUdto7: TFloatField;
    ARTPREUpv8: TFloatField;
    ARTPREUpv8s: TFloatField;
    ARTPREUdto8: TFloatField;
    ARTPREUpv9: TFloatField;
    ARTPREUpv9s: TFloatField;
    ARTPREUdto9: TFloatField;
    ARTPREUART_GRU: TIntegerField;
    ARTPREUART_CAI: TIntegerField;
    procedure CLIENTESAfterPost(DataSet: TDataSet);
    procedure DClienteCreate(Sender: TObject);
    procedure CLIGRUAfterPost(DataSet: TDataSet);
    procedure CLIGRUBeforePost(DataSet: TDataSet);
    procedure AVISOTAfterPost(DataSet: TDataSet);
    procedure AVISOTBeforePost(DataSet: TDataSet);
    procedure AVISOTBeforeOpen(DataSet: TDataSet);
    procedure ARTPREUBeforePost(DataSet: TDataSet);
    procedure ARTPREUPostError(DataSet: TDataSet; E: EDatabaseError;
      var Action: TDataAction);
    procedure ARTPREUAfterPost(DataSet: TDataSet);
  private
    { Private declarations }
      pvDec,pvMax:integer;
  public
    { Public declarations }
    CliTel,tar_cli:String;
  end;

var
  DCliente: TDCliente;

implementation

uses Ucrear, DmGeneral, DataBases, Cliente, Utils,idiomas;

{$R *.DFM}

procedure TDCliente.CLIENTESAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(Clientes.handle);
Clientes.refresh;
Dgeneral.GrabarConta(Clientes,Clientes.fieldbyname('cli_Con').asString);
end;


procedure TDCliente.DClienteCreate(Sender: TObject);
begin
AbreTablas(Dcliente);
	  pvDec:=bases.empresa.fieldbyname('em_pvd').asinteger;
	  pvMax:=pvDec+bases.empresa.fieldbyname('em_pve').asinteger;
tar_cli:= BuscaTarAct(datetostr(date));
end;

procedure TDCliente.CLIGRUAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(Cligru.handle);
end;


procedure TDCliente.CLIGRUBeforePost(DataSet: TDataSet);
begin
if Cligru.state=dsInsert then
try
strtoint(CliGru.fieldbyname('g_gru').asString);
CliGru.fieldbyname('g_cli').asString:=copy(CliGru.Filter,pos('=',CliGru.Filter)+1,6);
except
CliGru.cancel;
sysutils.abort;
end;
end;


procedure TDCliente.AVISOTAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(AVISOT.handle);
AVISOT.Refresh;
end;


procedure TDCliente.AVISOTBeforePost(DataSet: TDataSet);
begin
if AVISOT.state=dsInsert then
try
Bases.AVISOT.Refresh;
Bases.Query1.close;           //Busca l'ùltim número arxiu Telèfons
Bases.Query1.sql.clear;
Bases.Query1.sql.add('SELECT G_COD FROM "'+unitat+'\Facwin\AVISOT.db"');
Bases.query1.sql.add('ORDER BY G_COD desc');
Bases.Query1.open;

AVISOT.fieldbyname('G_COD').asInteger:= Bases.Query1.fieldbyname('G_COD').AsInteger+1;
AVISOT.fieldbyname('G_CLI').asString:=CliTel;
AVISOT.fieldbyname('G_TIP').asString:='1';
except
AVISOT.cancel;
sysutils.abort;
end;
end;
       

procedure TDCliente.AVISOTBeforeOpen(DataSet: TDataSet);
begin
AVISOT.TableName := unitat+'\facwin\AVISOT.db';
end;


procedure TDCliente.ARTPREUBeforePost(DataSet: TDataSet);
var
tiva:String;
siniva:real;
begin
//des de la pantalla de clients o Taresp1 (modificar tarifa) no es poden entrar linees noves
if (ARTPREU.state=dsInsert) and (ARTPREU.fieldbyname('ART_TAR').asstring='')
or (ARTPREU.fieldbyname('ART_TAR').asstring='') and (ARTPREU.state=dsEdit) then
begin
 ARTPREU.cancel;
 sysutils.abort;
exit;
end;

ARTPREU.fieldbyname('PV'+tar_cli).asstring:=FormatNum(4,ARTPREU.fieldbyname('PV'+tar_cli).asstring,pvDec,pvMax);
ARTPREU.fieldbyname('PV'+tar_cli+'S').asstring:=FormatNum(4,ARTPREU.fieldbyname('PV'+tar_cli+'S').asstring,pvDec,pvMax);

  { calcula el preu sense Iva }
  if (ARTPREU.fieldbyname('PV'+tar_cli).asstring<>'') and (ARTPREU.fieldbyname('PV'+tar_cli).asstring<>'0') then
  begin
    if (ARTPREU.fieldbyname('PV'+tar_cli+'S').asstring='')
       or  (ARTPREU.fieldbyname('PV'+tar_cli+'S').asstring='0') then
    try
    dgeneral.ARTICULO.Locate('ART_COD',ARTPREU.fieldbyname('art_cod').asstring,[]);
     tiva:= dgeneral.ARTICULO.FieldByName('art_iva').asString;
	    if (tiva<>'') and (Bases.TIVA.Locate('G_Cod',tiva,[]) ) then
	    begin
	       tiva:=Bases.TIVA.FieldByName('tpci').asstring;
	       siniva:=(strtofloat(ARTPREU.fieldbyname('PV'+tar_cli).asstring)/(100+strtoint(tiva))*100);
	    ARTPREU.fieldbyname('PV'+tar_cli+'S').asstring:=FloatToStrF( siniva,ffFixed,pvMax,pvdec);
	    end;
    except
    end;
  end;

      { calcula el preu AMB Iva }
  if (ARTPREU.fieldbyname('PV'+tar_cli+'S').asstring<>'') and (ARTPREU.fieldbyname('PV'+tar_cli+'S').asstring<>'0') then
  begin
    if (ARTPREU.fieldbyname('PV'+tar_cli).asstring='')
       or  (ARTPREU.fieldbyname('PV'+tar_cli).asstring='0') then
    try
    dgeneral.ARTICULO.Locate('ART_COD',ARTPREU.fieldbyname('art_cod').asstring,[]);
     tiva:= dgeneral.ARTICULO.FieldByName('art_iva').asString;
	    if (tiva<>'') and (Bases.TIVA.Locate('G_Cod',tiva,[]) ) then
	    begin
	       tiva:=Bases.TIVA.FieldByName('tpci').asstring;

               siniva:=(ARTPREU.fieldbyname('PV'+tar_cli+'s').asfloat)*(strtoint(tiva)/100);
               siniva:=ARTPREU.fieldbyname('PV'+tar_cli+'s').asfloat+siniva;
    	    ARTPREU.fieldbyname('PV'+tar_cli).asstring:=FloatToStrF( siniva,ffFixed,pvMax,pvdec);
	    end;
    except
    end;
  end;

end;



procedure TDCliente.ARTPREUPostError(DataSet: TDataSet; E: EDatabaseError;
  var Action: TDataAction);
begin
ARTPREU.cancel;
sysutils.abort;
end;


procedure TDCliente.ARTPREUAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(ARTPREU.handle);
end;


end.
