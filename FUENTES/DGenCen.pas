unit DGenCen;

interface

uses
  SysUtils, Windows, Messages, Classes, Graphics, Controls, Forms,
  Dialogs, DBTables, DB, BDE;

type
  TDGeneraC = class(TDataModule)
    DataTotPago: TDataSource;
    TOTPAGO: TTable;
    TPVTIC: TTable;
    DataTpvTic: TDataSource;
    DataTpvTicl: TDataSource;
    TPVTICL: TTable;
    TPVCIE: TTable;
    DataTpvCie: TDataSource;
    MESA: TTable;
    DataMESA: TDataSource;
    DataPresencia: TDataSource;
    PRESENCIA: TTable;
    DataEnclin: TDataSource;
    ENCLIN: TTable;
    ENCARGO: TTable;
    DataEncargo: TDataSource;
    CREDITO: TTable;
    DataCredito: TDataSource;
    PEDIDO: TTable;
    DataPed: TDataSource;
    ALMACEN: TTable;
    DataALM: TDataSource;
    ALBARA: TTable;
    DataAlbaran: TDataSource;
    DataAlbaral: TDataSource;
    ALBARAL: TTable;
    MENSAJEL: TTable;
    DataMensajel: TDataSource;
    APC2: TTable;
    DataApc2: TDataSource;
    APC3: TTable;
    DataApc3: TDataSource;
    TPVTICLTPV_Z: TIntegerField;
    TPVTICLTPV_DOC: TIntegerField;
    TPVTICLTPV_NUM: TIntegerField;
    TPVTICLTPV_SER: TStringField;
    TPVTICLTPV_FEC: TDateField;
    TPVTICLTPV_ART: TIntegerField;
    TPVTICLTPV_DES: TStringField;
    TPVTICLTPV_CAN: TFloatField;
    TPVTICLTPV_PRE: TFloatField;
    TPVTICLTPV_IMP: TFloatField;
    TPVTICLTPV_CAI: TIntegerField;
    TPVTICLTPV_CLI: TIntegerField;
    TPVTICLTPV_HOR: TStringField;
    TPVTICLTPV_GRU: TIntegerField;
    TPVTICLTPV_GCAI: TIntegerField;
    TPVTICLTPV_TEN: TStringField;
    TPVTICLTPV_TERM: TIntegerField;
    TPVTICLTPV_MES: TIntegerField;
    TPVTICLTPV_TUR: TIntegerField;
    TPVTICTPV_Z: TIntegerField;
    TPVTICTPV_DOC: TIntegerField;
    TPVTICTPV_FEC: TDateField;
    TPVTICTPV_SER: TStringField;
    TPVTICTPV_CAI: TIntegerField;
    TPVTICTPV_NOM: TStringField;
    TPVTICTPV_CLI: TIntegerField;
    TPVTICTPV_HOR: TStringField;
    TPVTICTPV_TOT: TFloatField;
    TPVTICTPV_EFE: TFloatField;
    TPVTICTPV_CAN: TFloatField;
    TPVTICTPV_MON: TStringField;
    TPVTICTPV_TMON: TFloatField;
    TPVTICTPV_COB: TIntegerField;
    TPVTICTPV_TEN: TStringField;
    TPVTICTPV_WIN: TStringField;
    TPVTICTPV_MES: TIntegerField;
    TPVTICTPV_TUR: TIntegerField;
    TPVTICTPV_TRA: TStringField;
    TPVTICLTPV_TRA: TStringField;
    ENCARGOTPV_DOC: TIntegerField;
    ENCARGOTPV_CLI: TIntegerField;
    ENCARGOTPV_FEC: TDateField;
    ENCARGOTPV_CAI: TIntegerField;
    ENCARGOTPV_NOM: TStringField;
    ENCARGOTPV_NOMC: TStringField;
    ENCARGOTPV_TOT: TFloatField;
    ENCARGOTPV_EFE: TFloatField;
    ENCARGOTPV_DIA: TStringField;
    ENCARGOTPV_TIC: TStringField;
    ENCARGOTPV_DES1: TStringField;
    ENCARGOTPV_DES2: TStringField;
    ENCARGOTPV_DES3: TStringField;
    ENCARGOTPV_DES4: TStringField;
    ENCARGOTPV_DES5: TStringField;
    ENCARGOTPV_WIN: TStringField;
    ENCARGOTPV_HOR: TStringField;
    ENCARGOTPV_TEL: TStringField;
    ENCARGOTPV_TRA: TStringField;
    ENCLINTPV_DOC: TIntegerField;
    ENCLINTPV_NUM: TIntegerField;
    ENCLINTPV_FEC: TDateField;
    ENCLINTPV_ART: TIntegerField;
    ENCLINTPV_DES: TStringField;
    ENCLINTPV_CAN: TFloatField;
    ENCLINTPV_PRE: TFloatField;
    ENCLINTPV_IMP: TFloatField;
    ENCLINTPV_CLI: TIntegerField;
    ENCLINTPV_TAR: TStringField;
    ENCLINTPV_TIC: TStringField;
    ENCLINTPV_HOR: TStringField;
    ENCLINTPV_GRU: TIntegerField;
    ENCLINTPV_TUR: TIntegerField;
    ENCLINTPV_TRA: TStringField;
    TOTPAGOG_NUMZ: TFloatField;
    TOTPAGOG_DOC: TIntegerField;
    TOTPAGOG_FEC: TDateField;
    TOTPAGOG_HOR: TStringField;
    TOTPAGOG_COD: TIntegerField;
    TOTPAGOG_DES: TStringField;
    TOTPAGOG_NOM: TStringField;
    TOTPAGOG_IMP: TFloatField;
    TOTPAGOG_CLI: TIntegerField;
    TOTPAGOG_NOMC: TStringField;
    TOTPAGOG_CAJ: TIntegerField;
    TOTPAGOG_NOMJ: TStringField;
    TOTPAGOG_TIP: TIntegerField;
    TOTPAGOG_TOT: TFloatField;
    TOTPAGOG_SAL: TFloatField;
    TOTPAGOG_PAG: TStringField;
    TOTPAGOG_ANY: TStringField;
    TOTPAGOG_TRA: TStringField;
    ENCARGOTPV_PER: TFloatField;
    ENCARGOTPV_OB: TBooleanField;
    TPVCIENUM_Z: TFloatField;
    TPVCIENUM_FEC: TDateField;
    TPVCIENUM_HOR: TStringField;
    TPVCIENUM_CAI: TIntegerField;
    TPVCIENUM_APE: TIntegerField;
    TPVCIETOT_CAI: TFloatField;
    TPVCIENUM_TIC: TFloatField;
    TPVCIENUM_PEND: TFloatField;
    TPVCIETIC_TOT: TFloatField;
    TPVCIETIC_ZANT: TFloatField;
    TPVCIETIC_CRE: TFloatField;
    TPVCIETIC_SAL: TFloatField;
    TPVCIETOT_SAL: TFloatField;
    TPVCIETIC_CAN: TFloatField;
    TPVCIETIC_CUA: TFloatField;
    TPVCIETIC_POR: TFloatField;
    TPVCIETIC_CANC: TIntegerField;
    TPVCIEEM_01: TFloatField;
    TPVCIEEM_02: TFloatField;
    TPVCIEEM_05: TFloatField;
    TPVCIEEM_10: TFloatField;
    TPVCIEEM_20: TFloatField;
    TPVCIEEM_50: TFloatField;
    TPVCIEEM_E1: TFloatField;
    TPVCIEEM_E2: TFloatField;
    TPVCIEEM_E5: TFloatField;
    TPVCIEEM_E10: TFloatField;
    TPVCIEEM_E20: TFloatField;
    TPVCIEEM_E50: TFloatField;
    TPVCIEEM_E100: TFloatField;
    TPVCIEEM_E200: TFloatField;
    TPVCIEEM_01c: TFloatField;
    TPVCIEEM_02c: TFloatField;
    TPVCIEEM_05c: TFloatField;
    TPVCIEEM_10c: TFloatField;
    TPVCIEEM_20c: TFloatField;
    TPVCIEEM_50c: TFloatField;
    TPVCIEEM_E1c: TFloatField;
    TPVCIEEM_E2c: TFloatField;
    TPVCIEEM_E5c: TFloatField;
    TPVCIEEM_E10c: TFloatField;
    TPVCIEEM_E20c: TFloatField;
    TPVCIEEM_E50c: TFloatField;
    TPVCIEEM_E100c: TFloatField;
    TPVCIEEM_E200c: TFloatField;
    TPVCIETIC_CUA1: TFloatField;
    TPVCIETIC_DES: TStringField;
    procedure DGeneralCreate(Sender: TObject);
    procedure CLIENTESAfterPost(DataSet: TDataSet);
  private
    { Private declarations }             
  public
    { Public declarations }
  end;

var
  DGeneraC: TDGeneraC;

implementation

uses Ucrear;

{$R *.DFM}


procedure TDGeneraC.DGeneralCreate(Sender: TObject);
begin
AbreTablas(DGeneraC);
end;


procedure TDGeneraC.CLIENTESAfterPost(DataSet: TDataSet);
begin
DbiSavechanges((Dataset as TDBDataset).Handle);
 (Dataset as TDBDataset).refresh;
end;

end.


