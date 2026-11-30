unit DmTraspas;

interface

uses
  SysUtils, Windows, Messages, Classes, Graphics, Controls, Forms,
  Dialogs, DBTables, DB, BDE;

type
  TDmTras = class(TDataModule)
    T11ART: TTable;
    DataT11ART: TDataSource;
    T11ARTN: TTable;
    DataT11ARTN: TDataSource;
    T11TAR: TTable;
    DataT11tar: TDataSource;
    T51EMP: TTable;
    DataT51EMP: TDataSource;
    T12CLI: TTable;
    DataT12Cli: TDataSource;
    TRASMEN: TTable;
    DataTrasMen: TDataSource;
    TRASPED: TTable;
    DataTrasPed: TDataSource;
    T13TRA: TTable;
    DataT13Tra: TDataSource;
    T12TRAS: TTable;
    DataT12Tras: TDataSource;
    APC2: TTable;
    DataApc2: TDataSource;
    T31VEN: TTable;
    DataT31Ven: TDataSource;
    T51EMPEM_COD: TStringField;
    T51EMPEM_NOM: TStringField;
    T51EMPEM_DNI: TStringField;
    T51EMPEM_CAB1: TStringField;
    T51EMPEM_CAB2: TStringField;
    T51EMPEM_CAB3: TStringField;
    T51EMPEM_CAB4: TStringField;
    T51EMPEM_LIN1: TStringField;
    T51EMPEM_LIN2: TStringField;
    T51EMPEM_LIN3: TStringField;
    T51EMPEM_EXC: TBooleanField;
    T51EMPEM_EXL: TBooleanField;
    T51EMPEM_TERM: TIntegerField;
    T51EMPEM_IMP: TBooleanField;
    T51EMPEM_CTA: TStringField;
    T51EMPEM_LOGO: TStringField;
    T51EMPEM_BL: TStringField;
    T11ARTart_cod: TIntegerField;
    T11ARTart_codp: TIntegerField;
    T11ARTart_des: TStringField;
    T11ARTART_gru: TIntegerField;
    T11ARTART_ven: TIntegerField;
    T11ARTART_cai: TIntegerField;
    T11ARTart_iva: TSmallintField;
    T11ARTart_cos: TFloatField;
    T11ARTart_St: TBooleanField;
    T11ARTart_min: TIntegerField;
    T11ARTart_imag: TStringField;
    T11ARTart_col: TStringField;
    T11ARTart_pts: TBooleanField;
    T11ARTart_pes: TBooleanField;
    T11ARTart_conf: TStringField;
    T11ARTart_bar: TStringField;
    T11ARTart_dia: TBooleanField;
    T11ARTart_imp: TIntegerField;
    T11ARTart_Tex: TStringField;
    T11ARTart_bmp: TStringField;
    T11ARTart_bmpE: TBooleanField;
    T11ARTart_TexE: TBooleanField;
    T11ARTart_tie: TBooleanField;
    T11ARTART_BL: TIntegerField;
    procedure T31VENAfterPost(DataSet: TDataSet);
    procedure DataModuleCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  DmTras: TDmTras;

implementation

uses Ucrear, Utils;

{$R *.DFM}


procedure TDmTras.T31VENAfterPost(DataSet: TDataSet);
begin
DbiSavechanges((Dataset as TDBDataset).Handle);
(Dataset as TDBDataset).refresh;
end;



procedure TDmTras.DataModuleCreate(Sender: TObject);
begin
AbreTablas(DmTras);
end;

end.


