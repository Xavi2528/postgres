unit DmGeneral;

interface

uses
  SysUtils, Windows, Messages, Classes, Graphics, Controls, Forms,
  Dialogs, DBTables, DB, BDE;

type
  TDGeneral = class(TDataModule)
    ARTICULO: TTable;
    DATAART: TDataSource;
    DataCLI: TDataSource;
    CLIENTES: TTable;
    CLIGRU: TTable;
    DataCliGru: TDataSource;
    CLIPLAN: TTable;
    DataCliPlan: TDataSource;
    GRuta: TTable;
    DataGruta: TDataSource;
    VEHICULO: TTable;
    DataVehi: TDataSource;
    DataReparte: TDataSource;
    REPARTE: TTable;
    REPRES: TTable;
    DataRepres: TDataSource;
    DataFPago: TDataSource;
    FPAGO: TTable;
    GART: TTable;
    DATAGART: TDataSource;
    DataGPROD: TDataSource;
    GPROD: TTable;
    GFACT: TTable;
    DataGFACT: TDataSource;
    PLANALB: TTable;
    DataPlan: TDataSource;
    ALMACEN: TTable;
    DataAlm: TDataSource;
    BANCO: TTable;
    DataBanco: TDataSource;
    GCLIEN: TTable;
    DataGclien: TDataSource;
    PROVEED: TTable;
    DATAPROV: TDataSource;
    ARTPROV: TTable;
    DATARTPROV: TDataSource;
    ARTST: TTable;
    DataArtSt: TDataSource;
    ARTSTART_ST: TFloatField;
    ARTSTnomalb: TStringField;
    ARTSTART_MOV: TFloatField;
    GCONCE: TTable;
    DataGConce: TDataSource;
    ARTSTART_COD: TIntegerField;
    ARTSTART_ALM: TIntegerField;
    CUENTA: TTable;
    DataCuenta: TDataSource;
    GCENTRO: TTable;
    DataGCentro: TDataSource;
    CONFREP: TTable;
    DataConfRep: TDataSource;
    SUBDIARI: TTable;
    DataSubdiari: TDataSource;
    ARTCLI: TTable;
    DataARTCLI: TDataSource;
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
    ARTPROVART_UC: TFloatField;
    ARTPROVART_UV: TFloatField;
    ARTPROVART_MU: TBooleanField;
    ALBMI: TTable;
    DataAlbmi: TDataSource;
    GCLIVEN: TTable;
    DataGCliven: TDataSource;
    FORDES: TTable;
    DataForDes: TDataSource;
    FORCAB: TTable;
    DATAFOR: TDataSource;
    DataFORLIN: TDataSource;
    FORLIN: TTable;
    FORDOC: TTable;
    DataFORDOC: TDataSource;
    ARTNOMT: TTable;
    DataArtNomt: TDataSource;
    PROVEEDG_COD: TIntegerField;
    PROVEEDG_DES: TStringField;
    PROVEEDG_NOM: TStringField;
    PROVEEDG_dom: TStringField;
    PROVEEDG_cpo: TStringField;
    PROVEEDG_pob: TStringField;
    PROVEEDG_pro: TStringField;
    PROVEEDG_dni: TStringField;
    PROVEEDG_PER: TStringField;
    PROVEEDG_te1: TStringField;
    PROVEEDG_te2: TStringField;
    PROVEEDG_te3: TStringField;
    PROVEEDG_mail: TStringField;
    PROVEEDG_COM: TFloatField;
    PROVEEDCLI_con: TStringField;
    PROVEEDG_REQ: TBooleanField;
    PROVEEDcli_for: TIntegerField;
    PROVEEDcli_pag1: TStringField;
    PROVEEDcli_pag2: TStringField;
    PROVEEDcli_reb: TBooleanField;
    PROVEEDcli_dto: TFloatField;
    PROVEEDG_par: TStringField;
    PROVEEDG_Ctd: TStringField;
    PROVEEDCLI_CEN: TIntegerField;
    PROVEEDG_MAT: TBooleanField;
    PROVEEDG_VER: TBooleanField;
    ARTPROVART_POB: TIntegerField;
    ARTPROVART_CAN: TFloatField;
    ARTPROVART_PP: TFloatField;
    ARTPROVART_FEC: TDateField;
    PROVEEDG_OB: TBooleanField;
    ARTPROVART_AL: TDateField;
    ARTPROVART_OB: TBooleanField;
    ARTPROVART_DTO: TFloatField;
    ARTPROVART_AC: TStringField;
    ARTPROVART_BAJ: TDateField;
    PROVEEDG_AL: TDateField;
    PROVEEDG_BAJ: TDateField;
    ARTPROVART_COS: TFloatField;
    ARTPREU: TTable;
    DataArtpreu: TDataSource;
    CLIENTEScli_cod: TIntegerField;
    CLIENTEScli_raz: TStringField;
    CLIENTEScli_nom: TStringField;
    CLIENTEScli_dom: TStringField;
    CLIENTEScli_cpo: TStringField;
    CLIENTEScli_pob: TStringField;
    CLIENTEScli_pro: TStringField;
    CLIENTEScli_dni: TStringField;
    CLIENTEScli_te1: TStringField;
    CLIENTEScli_te2: TStringField;
    CLIENTEScli_te3: TStringField;
    CLIENTEScli_dto: TFloatField;
    CLIENTEScli_req: TBooleanField;
    CLIENTEScli_tar: TIntegerField;
    CLIENTEScli_cta: TStringField;
    CLIENTEScli_fes: TStringField;
    CLIENTEScli_gru: TIntegerField;
    CLIENTEScli_gcli: TIntegerField;
    CLIENTEScli_Ban: TIntegerField;
    CLIENTEScli_mon: TIntegerField;
    CLIENTEScli_IMP: TIntegerField;
    CLIENTEScli_IMPA: TIntegerField;
    CLIENTEScli_IMPF: TIntegerField;
    CLIENTEScli_IMPE: TIntegerField;
    CLIENTEScli_ncop: TStringField;
    CLIENTEScli_ncop1: TStringField;
    CLIENTEScli_nce: TStringField;
    CLIENTEScli_inc: TBooleanField;
    CLIENTEScli_for: TIntegerField;
    CLIENTEScli_cop: TSmallintField;
    CLIENTEScli_rut: TIntegerField;
    CLIENTEScli_blan: TIntegerField;
    CLIENTEScli_alb: TBooleanField;
    CLIENTEScli_vai: TStringField;
    CLIENTEScli_vaf: TStringField;
    CLIENTEScli_mail: TStringField;
    CLIENTEScli_web: TStringField;
    CLIENTEScli_con: TStringField;
    CLIENTEScli_per: TStringField;
    CLIENTEScli_dtot: TBooleanField;
    CLIENTEScli_dtog: TBooleanField;
    CLIENTEScli_Rep: TIntegerField;
    CLIENTESCli_VEH: TStringField;
    CLIENTEScli_repr: TIntegerField;
    CLIENTEScli_dc: TStringField;
    CLIENTESCLI_OFI: TStringField;
    CLIENTEScli_Ia2: TIntegerField;
    CLIENTEScli_pag1: TStringField;
    CLIENTEScli_pag2: TStringField;
    CLIENTEScli_reb: TBooleanField;
    CLIENTESG_Ctd: TStringField;
    CLIENTEScli_cen: TIntegerField;
    CLIENTEScli_IALB: TBooleanField;
    CLIENTESCLI_VEN: TIntegerField;
    CLIENTESCLI_IMPR: TIntegerField;
    CLIENTESCLI_NCOPR: TStringField;
    CLIENTEScli_albc: TBooleanField;
    CLIENTEScli_al: TDateField;
    CLIENTEScli_baj: TDateField;
    CLIENTEScli_esp: TIntegerField;
    ARTICULOart_cod: TIntegerField;
    ARTICULOart_codp: TIntegerField;
    ARTICULOart_des: TStringField;
    ARTICULOART_gru: TIntegerField;
    ARTICULOart_iva: TSmallintField;
    ARTICULOart_alm: TIntegerField;
    ARTICULOart_prod: TIntegerField;
    ARTICULOart_env: TStringField;
    ARTICULOart_car: TStringField;
    ARTICULOart_enc: TStringField;
    ARTICULOart_cos: TFloatField;
    ARTICULOart_bar: TStringField;
    ARTICULOart_cta: TStringField;
    ARTICULOart_tpv: TIntegerField;
    ARTICULOart_St: TBooleanField;
    ARTICULOart_Std: TBooleanField;
    ARTICULOart_min: TIntegerField;
    ARTICULOart_minp: TIntegerField;
    ARTICULOart_pcom: TFloatField;
    ARTICULOart_enva: TIntegerField;
    ARTICULOart_imag: TStringField;
    ARTICULOart_cenv: TFloatField;
    ARTICULOart_ctac: TStringField;
    ARTICULOArt_pf: TFloatField;
    ARTICULOart_ctai: TStringField;
    ARTICULOART_tip: TBooleanField;
    ARTICULOart_TIPC: TBooleanField;
    ARTICULOart_CA: TStringField;
    ARTICULOart_VA: TStringField;
    ARTICULOart_cos1: TFloatField;
    ARTICULOart_pcom1: TFloatField;
    ARTICULOart_req: TBooleanField;
    ARTNOMTG_COD: TIntegerField;
    ARTNOMTG_DES: TStringField;
    ARTNOMTG_NUM: TFloatField;
    GCAJA: TTable;
    DataGcaja: TDataSource;
    ARTICULOART_IMP: TIntegerField;
    ARTICULOART_CODF: TIntegerField;
    ARTICULOART_COL: TStringField;
    ARTICULOART_TEX: TStringField;
    ARTICULOART_BMP: TStringField;
    ARTICULOART_TEXE: TBooleanField;
    ARTICULOART_CDIA: TBooleanField;
    ARTIM: TTable;
    ARTIBAR: TTable;
    DataArtibar: TDataSource;
    DataArtim: TDataSource;
    MESA: TTable;
    DataMESA: TDataSource;
    TPVMOV: TTable;
    DataTpvMov: TDataSource;
    ARTICULOART_TIE: TBooleanField;
    TRABAJADOR: TTable;
    DataTrab: TDataSource;
    TPVCONF: TTable;
    DataTpvconf: TDataSource;
    ARTICULOart_pes: TBooleanField;
    ARTICULOart_pts: TBooleanField;
    ARTICULOart_unid: TBooleanField;
    GTIPO: TTable;
    DataGtipo: TDataSource;
    GFAB: TTable;
    DataGfab: TDataSource;
    ARTICULOart_fab: TBooleanField;
    ARTICULOart_cfab: TIntegerField;
    ARTICULOart_mod: TIntegerField;
    GVENTA: TTable;
    DataGVenta: TDataSource;
    CLITPV: TTable;
    DataCliTpv: TDataSource;
    MENSAJE: TTable;
    DataMensaje: TDataSource;
    TIENDA: TTable;
    TARCEN: TTable;
    SUBCEN: TTable;
    TRABCEN: TTable;
    DataTrabCen: TDataSource;
    DataSubCen: TDataSource;
    DataTarCen: TDataSource;
    DATATIENDA: TDataSource;
    CONFTIC: TTable;
    DATACONFT: TDataSource;
    CLIENTESCLI_ANY: TIntegerField;
    CLIENTESCLI_ANY1: TIntegerField;
    T15PANT: TTable;
    DataT15Pant: TDataSource;
    GTEXTN: TTable;
    DataTextN: TDataSource;
    GTEXT: TTable;
    DataText: TDataSource;
    TIENDAEM_COD: TIntegerField;
    TIENDAEM_NOM: TStringField;
    TIENDAEM_DIR: TStringField;
    TIENDAEM_POB: TStringField;
    TIENDAEM_PRO: TStringField;
    TIENDAEM_POS: TStringField;
    TIENDAEM_TE1: TStringField;
    TIENDAEM_TE2: TStringField;
    TIENDAEM_FAX: TStringField;
    TIENDAEM_IDI: TSmallintField;
    TIENDAEM_CTA: TStringField;
    TIENDAEM_SEL: TStringField;
    TIENDAEM_CLI: TIntegerField;
    TIENDAEM_SER: TStringField;
    TIENDAEM_TEN1: TIntegerField;
    TIENDAEM_EMP: TIntegerField;
    TIENDAEM_SERC: TStringField;
    TIENDAEM_CAI: TStringField;
    TIENDAEM_SUM: TBooleanField;
    TIENDAEM_ENV: TStringField;
    TIENDAEM_MES: TBooleanField;
    TIENDAEM_PANT: TIntegerField;
    APC1: TTable;
    DataApc1: TDataSource;
    CONFAPC: TTable;
    DataConfApc: TDataSource;
    ARTPROVART_CFAB: TStringField;
    PROVEEDG_IMPC: TIntegerField;
    PROVEEDG_IMPF: TIntegerField;
    PROVEEDG_IMPA: TIntegerField;
    ARTICULOart_baj: TDateField;
    TRABAJADORG_COD: TIntegerField;
    TRABAJADORG_DES: TStringField;
    TRABAJADORG_BMP: TStringField;
    TRABAJADORG_DOM: TStringField;
    TRABAJADORG_POB: TStringField;
    TRABAJADORG_TE1: TStringField;
    TRABAJADORG_TE2: TStringField;
    TRABAJADORG_DNI: TStringField;
    TRABAJADORG_CAT: TStringField;
    TRABAJADORG_ACC: TStringField;
    TRABAJADORG_CLA: TStringField;
    TRABAJADORG_ACT: TBooleanField;
    TRABAJADORG_MEN: TStringField;
    TRABAJADORG_TRA: TIntegerField;
    TRABAJADORG_FEC: TDateField;
    TRABAJADORG_HORE: TTimeField;
    TRABAJADORG_TPV: TBooleanField;
    TRABAJADORG_TIE: TBooleanField;
    TRABAJADORG_CAJ: TBooleanField;
    TRABAJADORG_alta: TDateField;
    TRABAJADORG_baja: TDateField;
    TRABAJADORcli_va1: TDateField;
    TRABAJADORcli_va2: TDateField;
    TRABAJADORG_PREU: TFloatField;
    TRABAJADORG_HOR1: TFloatField;
    TRABAJADORG_HOR2: TFloatField;
    TRABAJADORG_HOR3: TFloatField;
    TRABAJADORG_HOR4: TFloatField;
    TRABAJADORG_HOR5: TFloatField;
    TRABAJADORG_HOR6: TFloatField;
    TRABAJADORG_HOR7: TFloatField;
    TURNO: TTable;
    DataTurno: TDataSource;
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
    ARTCONF: TTable;
    DataArtConf: TDataSource;
    CONFTICEM_COD: TStringField;
    CONFTICEM_NOM: TStringField;
    CONFTICEM_DNI: TStringField;
    CONFTICEM_CAB1: TStringField;
    CONFTICEM_CAB2: TStringField;
    CONFTICEM_CAB3: TStringField;
    CONFTICEM_CAB4: TStringField;
    CONFTICEM_LIN1: TStringField;
    CONFTICEM_LIN2: TStringField;
    CONFTICEM_LIN3: TStringField;
    CONFTICEM_EXC: TBooleanField;
    CONFTICEM_EXL: TBooleanField;
    CONFTICEM_TERM: TIntegerField;
    CONFTICEM_IMP: TBooleanField;
    CONFTICEM_CTA: TStringField;
    CONFTICEM_LOGO: TStringField;
    ARTICULOART_REG: TStringField;
    ARTICULOART_DES1: TStringField;
    ARTICULOART_DES2: TStringField;
    ARTICULOART_DES3: TStringField;
    ARTICULOART_DES4: TStringField;
    ARTICULOART_PESN: TFloatField;
    ARTICULOART_CAD: TIntegerField;
    TRABAJADORG_OB: TBooleanField;
    TRABAJADORG_OFI: TBooleanField;
    TRABAJADORG_AC: TStringField;
    TRABAJADORG_EN: TBooleanField;
    TRABAJADORG_SER: TStringField;
    TRABAJADORG_MAIL: TStringField;
    TRABAJADORG_SMTP: TStringField;
    TRABAJADORG_CTA: TStringField;
    TRABAJADORG_PW: TStringField;
    TRABAJADORG_AU: TBooleanField;
    TRABAJADORG_CON: TBooleanField;
    CONFTICEM_BL: TStringField;
    ARTICULOART_BL: TIntegerField;
    ARTICULOART_BLC: TIntegerField;
    CLIENTESCLI_OB: TBooleanField;
    LOTE: TTable;
    DataLote: TDataSource;
    ARTPROVART_C1: TBooleanField;
    MATERIA: TTable;
    DataMateria: TDataSource;
    CLIENTEScli_serie: TStringField;
    PROVEEDcli_serie: TStringField;
    LOTELIN_CLAVE: TStringField;
    LOTElin_num: TIntegerField;
    LOTELIN_NL: TIntegerField;
    LOTELIN_ART: TIntegerField;
    LOTELIN_DES: TStringField;
    LOTELIN_UNI: TFloatField;
    LOTELIN_ENV: TFloatField;
    LOTElin_can: TFloatField;
    LOTElin_fec: TDateField;
    LOTELIN_VER: TStringField;
    LOTELIN_LOT: TStringField;
    LOTELIN_TEM: TFloatField;
    LOTELIN_CLAVE1: TStringField;
    procedure DGeneralCreate(Sender: TObject);
    procedure PLANALBBeforePost(DataSet: TDataSet);
    procedure GARTBeforeDelete(DataSet: TDataSet);
    procedure ARTPROVBeforePost(DataSet: TDataSet);
    procedure ALMACENBeforeDelete(DataSet: TDataSet);
    procedure GARTAfterPost(DataSet: TDataSet);
    procedure TPVMOVAfterOpen(DataSet: TDataSet);
  private
    { Private declarations }
  public
    { Public declarations }
    procedure GrabarConta(Taula: TTable;Conta:String);
  end;

var
  DGeneral: TDGeneral;

implementation

uses Ucrear, Utils,idiomas;

{$R *.DFM}


procedure TDGeneral.DGeneralCreate(Sender: TObject);
begin
AbreTablas(DGeneral);
end;


procedure TDGeneral.PLANALBBeforePost(DataSet: TDataSet);
begin
if (PLANALB.State=dsInsert) and (planalb.RecordCount>=9) then
begin
Planalb.cancel;
Missatge(Ms(176), Ms(105), Application, mb_ok+mb_iconHand);
sysutils.abort;
end;
end;


procedure TDGeneral.GARTBeforeDelete(DataSet: TDataSet);
var
Q:Tquery;
begin
Q:=nil;
try
Q:=Tquery.create(nil);
Q.DatabaseName:=Gart.DatabaseName;
Q.SQL.Add('Delete from cligru WHERE (G_GRU='''+GART.Fields[0].asstring+''')');
Q.ExecSql;
except
sysutils.abort;
end;
Q.Free;
end;


procedure TDGeneral.ARTPROVBeforePost(DataSet: TDataSet);
begin
  try
      If Artprov.fieldbyname('art_des').asString='' then
      begin
      ARTICULO.locate('ART_COD',ArtProv.fieldbyname('ART_COD').asstring,[]);
      ARTprov.fieldbyname('art_des').asString:=ARTICULO.fields[2].asString;
      end;
  except
  end;
end;


procedure TDGeneral.ALMACENBeforeDelete(DataSet: TDataSet);
begin
	{Debe estat st a 0}
	if ArtSt.Locate('ART_ALM',Almacen.fieldbyname('G_COD').asstring,[]) then
	begin
	Missatge( Ms(113), Ms(105), Application, mb_ok+mb_iconHand);
	sysutils.abort;
	end;
end;


procedure TDGeneral.GrabarConta(Taula: TTable;Conta:String);
var
troba:boolean;
begin
{ Crea la cuenta si no hi es}
try
   if conta='' then
   exit;
Cuenta.refresh;
    troba:= cuenta.locate('G_COD',Conta, []);
    if not (Troba) or (uppercase(Taula.Tablename)='CLIENTS.DB')
	or (uppercase(Taula.Tablename)='PROVEED.DB')
	or (uppercase(Taula.Tablename)='BANCO.DB') then
    begin
        if not (Troba) then
	cuenta.append
        else
	cuenta.edit;
      	cuenta.Fields[0].asstring:=Conta;
        if (uppercase(Taula.Tablename)='ARTICLES.DB')
	   or (uppercase(Taula.Tablename)='ARTPROV.DB') then
        begin
	 if (uppercase(Taula.Tablename)='ARTPROV.DB') then
         cuenta.Fields[1].asstring:=Taula.fields[4].asstring
         else
         cuenta.Fields[1].asstring:=Taula.fields[2].asstring;
        end
        else
        begin
	cuenta.Fields[1].asstring:=Taula.fields[1].asstring;
	cuenta.Fields[2].asstring:=Taula.fields[2].asstring;
        cuenta.Fieldbyname('g_dom').asstring:=Taula.fields[3].asstring;
        cuenta.Fieldbyname('g_cpo').asstring:=Taula.fields[4].asstring;
        cuenta.Fieldbyname('g_pob').asstring:=Taula.fields[5].asstring;
        cuenta.Fieldbyname('g_pro').asstring:=Taula.fields[6].asstring;
        cuenta.Fieldbyname('g_dni').asstring:=Taula.fields[7].asstring;
	end;
   	cuenta.Post;
  	end;
except
end;
end;



procedure TDGeneral.GARTAfterPost(DataSet: TDataSet);
begin
DbiSavechanges((Dataset as TDBDataset).Handle);
(Dataset as TDBDataset).refresh;
end;

   

procedure TDGeneral.TPVMOVAfterOpen(DataSet: TDataSet);
var
n:Integer;
begin
      { Si no hay tipo de Movimientos los da de alta }
if TPVMOV.RecordCount=0 then
begin
   for n:=1 to 8 do
   begin
   TPVMOV.append;
   TPVMOV.fieldbyname('G_COD').asInteger:=n;
   TPVMOV.fieldbyname('G_DES').asstring:=Ms(525+n);
   TPVMOV.fieldbyname('G_SAL').asBoolean:=True;
   TPVMOV.fieldbyname('G_COB').asBoolean:=False;
   TPVMOV.fieldbyname('G_tip').asInteger:=0;

   {   G_TIP=0   SUMA   G_TIP=1   RESTA    G_TIP=2   NO HACE NADA  }
        if (n=1) or (n>4) then   {credit/cobrament}
        begin
        TPVMOV.fieldbyname('G_SAL').asBoolean:=False;   {Moviments}
          if n=8 then
          TPVMOV.fieldbyname('G_ENC').asBoolean:=True   {Encargos}
          else
          TPVMOV.fieldbyname('G_COBT').asBoolean:=True;   {Cobram.Tiq.}
        end;
           if (n>4) and (n<7) then
           TPVMOV.fieldbyname('G_COB').asBoolean:=True; {Cobram.Credit}

           if (n<4) or (n=6) then
           TPVMOV.fieldbyname('G_TIP').asString:='1';

           if (n=7) then   {Invitació}
           begin
           TPVMOV.fieldbyname('G_TIP').asString:='2';
           TPVMOV.fieldbyname('G_CLI').asBoolean:=True;
           TPVMOV.fieldbyname('G_VAL').asBoolean:=True;
           end;

   TPVMOV.Post;
   end;
end;
end;


end.





