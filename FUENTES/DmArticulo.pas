unit DmArticulo;

interface

uses
  SysUtils, Windows, Messages, Classes, Graphics, Controls, Forms,
  Dialogs, DBTables, DB,BDE;

type
  TDArticulo = class(TDataModule)
    ARTICULO: TTable;
    DATAART: TDataSource;
    ARTPROV: TTable;
    DATARTPROV: TDataSource;
    ARTCLI: TTable;
    DataARTCLI: TDataSource;
    ARTCLIART_COD: TIntegerField;
    ARTCLIART_CLI: TIntegerField;
    ARTCLIART_CEN: TIntegerField;
    ARTCLIART_CTA: TStringField;
    ARTCLIART_VA: TStringField;
    ARTCLIRAZON: TStringField;
    ARTCLICENTRO: TStringField;
    ARTIBAR: TTable;
    DataArtibar: TDataSource;
    ARTIM: TTable;
    DataArtim: TDataSource;
    ARTIMart_cod: TIntegerField;
    ARTIMart_codm: TIntegerField;
    ARTIMart_des: TStringField;
    ARTIMart_can: TFloatField;
    ARTIMart_tar: TIntegerField;
    ARTIMNOMART: TStringField;
    ARTPROVart_cod: TIntegerField;
    ARTPROVART_NUM: TIntegerField;
    ARTPROVart_prov: TIntegerField;
    ARTPROVart_en: TFloatField;
    ARTPROVART_DES: TStringField;
    ARTPROVart_cen: TIntegerField;
    ARTPROVART_CTA: TStringField;
    ARTPROVART_VA: TStringField;
    ARTPROVART_IR: TFloatField;
    ARTPROVART_IRC: TStringField;
    ARTPROVart_cenv: TFloatField;
    ARTPROVART_FAB: TStringField;
    ARTPROVART_CFAB: TStringField;
    ARTPROVART_UC: TFloatField;
    ARTPROVART_UV: TFloatField;
    ARTPROVART_MU: TBooleanField;
    ARTPROVART_OB: TBooleanField;
    ARTPROVART_POB: TIntegerField;
    ARTPROVART_CAN: TFloatField;
    ARTPROVART_FEC: TDateField;
    ARTPROVART_PP: TFloatField;
    ARTPROVART_DTO: TFloatField;
    ARTPROVART_AL: TDateField;
    ARTPROVART_AC: TStringField;
    ARTPROVART_BAJ: TDateField;
    ARTPROVART_COS: TFloatField;
    ARTPROVART_C1: TBooleanField;
    ARTPROVRAZON: TStringField;
    ARTPROVCENTRO: TStringField;
    procedure ARTICULOAfterPost(DataSet: TDataSet);
    procedure DArticuloCreate(Sender: TObject);
    procedure ARTPROVBeforePost(DataSet: TDataSet);
    procedure ARTCLIBeforePost(DataSet: TDataSet);
    procedure ARTIBARBeforePost(DataSet: TDataSet);
    procedure ARTIMBeforePost(DataSet: TDataSet);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  DArticulo: TDArticulo;

implementation

uses Ucrear, DmGeneral,idiomas,utils;

{$R *.DFM}


procedure TDArticulo.ARTICULOAfterPost(DataSet: TDataSet);
begin
DbiSavechanges((Dataset as TDBDataset).Handle);
end;


procedure TDArticulo.DArticuloCreate(Sender: TObject);
begin
AbreTablas(DArticulo);
end;


procedure TDArticulo.ARTPROVBeforePost(DataSet: TDataSet);
Var
codi:String;
begin
    if (ARTPROV.fieldbyname('ART_PROV').asstring='')
       or not (Dgeneral.Proveed.Locate('G_COD',ARTPROV.fieldbyname('ART_PROV').asstring,[])) then
    begin
    Missatge(Ms(0)+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
    ARTprov.cancel;
    sysutils.abort;
    end;

      if (ARTPROV.state=dsInsert) then
      begin
         codi:= copy(artprov.Filter,pos('=',artProv.Filter)+1,6);
      GrabaArtProv(codi,Artprov);
         ARTprov.fieldbyname('art_cen').asString:=dgeneral.proveed.fieldbyname('cli_cen').asstring;
         ARTprov.fieldbyname('art_des').asString:=ARTICULO.fields[2].asString;
         ARTprov.fieldbyname('ART_AL').asString:= datetostr(date);
         ARTprov.fieldbyname('art_cta').asString:=dGeneral.PROVEED.fieldbyname('G_PAR').asstring;
         ARTprov.fieldbyname('art_va').asString:=dGeneral.PROVEED.fieldbyname('G_PAR').asstring;

         if (dGeneral.Artprov.locate('art_cod',codi,[])) then
         begin
         ARTprov.fieldbyname('art_cta').asString:=dGeneral.Artprov.fieldbyname('ART_CTA').asstring;
         ARTprov.fieldbyname('art_va').asString:=dGeneral.Artprov.fieldbyname('ART_VA').asstring;
         ARTprov.fieldbyname('art_IRC').asString:=dGeneral.Artprov.fieldbyname('ART_IRC').asstring;
         ARTprov.fieldbyname('art_uc').asString:=dGeneral.Artprov.fieldbyname('ART_UC').asstring;
         ARTprov.fieldbyname('art_uv').asString:=dGeneral.Artprov.fieldbyname('ART_UV').asstring;
         ARTprov.fieldbyname('ART_MU').asString:=dGeneral.Artprov.fieldbyname('ART_MU').asstring;
         end
         else
         begin
         ARTprov.fieldbyname('art_IRC').asString:='475000000';
         ARTprov.fieldbyname('art_uc').asString:='1';
         ARTprov.fieldbyname('art_uv').asString:='1';
         end;
      end;
        	{ Crea las ctas del proveedor}
   Dgeneral.GrabarConta(ARTPROV,ARTPROV.fieldbyname('art_cta').asString);
   Dgeneral.GrabarConta(ARTPROV,ARTPROV.fieldbyname('art_va').asString);
   Dgeneral.GrabarConta(ARTPROV,ARTPROV.fieldbyname('art_IRC').asString);
end;


procedure TDArticulo.ARTCLIBeforePost(DataSet: TDataSet);
begin
if (ARTCLI.fieldbyname('ART_CLI').asstring='')
   or not (Dgeneral.CLIENTES.Locate('CLI_COD',ARTCLI.fieldbyname('ART_CLI').asstring,[])) then
begin
Missatge(Ms(78)+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
ARTCLI.cancel;
sysutils.abort;
end;
   if (ARTCLI.state=dsInsert) then
   begin
   ARTCLI.fieldbyname('ART_CEN').asString:=dgeneral.CLIENTES.fieldbyname('CLI_CEN').asstring;
   ARTCLI.fieldbyname('ART_COD').asString:= copy(ARTCLI.Filter,pos('=',ARTCLI.Filter)+1,6);
   end;
end;




procedure TDArticulo.ARTIBARBeforePost(DataSet: TDataSet);
begin
if (ARTIBAR.state=dsInsert) then
ARTIBAR.fieldbyname('ART_COD').asString:= copy(ARTIBAR.Filter,pos('=',ARTIBAR.Filter)+1,6);
end;



procedure TDArticulo.ARTIMBeforePost(DataSet: TDataSet);
begin
if (ARTIM.fieldbyname('ART_CODM').asstring='')
   or not (Dgeneral.ARTICULO.Locate('ART_COD',ARTIM.fieldbyname('ART_CODM').asstring,[])) then
begin
Missatge(Ms(94)+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
ARTIM.cancel;
sysutils.abort;
end;
   if (ARTIM.state=dsInsert) then
   ARTIM.fieldbyname('ART_COD').asString:= copy(ARTIM.Filter,pos('=',ARTIM.Filter)+1,6);
end;



end.
