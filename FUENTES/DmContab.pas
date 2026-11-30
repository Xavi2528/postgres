unit DmContab;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Db, DBTables,BDE;

  type
  TDmConta = class(TDataModule)
    SALDOS: TTable;
    DataSaldos: TDataSource;
    DIARIO: TTable;
    DataDiario: TDataSource;
    TDIARIO: TTable;
    DataTDiario: TDataSource;
    GPROYE: TTable;
    DataGproye: TDataSource;
    GDEPAR: TTable;
    DataGdepar: TDataSource;
    GSECCIO: TTable;
    DataGseccio: TDataSource;
    PREDE: TTable;
    DataPrede: TDataSource;
    PREDELIN: TTable;
    DataPredelin: TDataSource;
    procedure DmContaCreate(Sender: TObject);
    procedure SALDOSAfterPost(DataSet: TDataSet);
    procedure DIARIOBeforeDelete(DataSet: TDataSet);
    procedure SALDOSBeforePost(DataSet: TDataSet);
    procedure PREDEAfterPost(DataSet: TDataSet);
    procedure DIARIOAfterPost(DataSet: TDataSet);
    procedure PREDELINAfterPost(DataSet: TDataSet);
    private
    { Private declarations }
    public
    { Public declarations }
    end;

var
  DmConta: TDmConta;

implementation

uses Ucrear,Idiomas,DataBases;

{$R *.DFM}



procedure TDmConta.DmContaCreate(Sender: TObject);
begin
AbreTablas(DmConta);
end;


procedure TDmConta.SALDOSAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(Saldos.handle);
end;


procedure TDmConta.DIARIOBeforeDelete(DataSet: TDataSet);
var
mes:String;
begin
 try
mes:=Datetostr(strtoDate(DIARIO.fieldbyname('LIN_FEC').asString));
     IF saldos.locate('G_Clave',DIARIO.fieldbyname('LIN_SER').asstring+DIARIO.FieldByName('LIN_CTA').AsString,[]) then
     begin
    	mes:=inttostr(strtoint(copy(mes,4,2)));
	 saldos.edit;
	 saldos.fieldbyname('LIN_DEB'+mes).asFloat:= Dmconta.saldos.fieldbyname('LIN_DEB'+mes).asFloat-DIARIO.FieldByName('LIN_DEB').AsFloat;
	 saldos.fieldbyname('LIN_HAB'+mes).asFloat:=Dmconta.saldos.fieldbyname('LIN_HAB'+mes).asFloat-DIARIO.FieldByName('LIN_HAB').AsFloat;
	 saldos.post;
	 end;
	except
	end;
end;



procedure TDmConta.SALDOSBeforePost(DataSet: TDataSet);
var
n:integer;
debe,haber:real;
begin
if saldos.fieldbyname('G_CLAVE').Asstring='' then
begin
saldos.cancel;
Exit;
end;
try
debe:=0;
haber:=0;
for n:=1 to 12 do
begin
saldos.fieldbyname('LIN_DEB'+inttostr(n)).asString:= FloatToStrF(saldos.fieldbyname('LIN_DEB'+inttostr(n)).asfloat,ffFixed,10,totDec);
saldos.fieldbyname('LIN_HAB'+inttostr(n)).asString:= FloatToStrF(saldos.fieldbyname('LIN_HAB'+inttostr(n)).asfloat,ffFixed,10,totDec);

   debe:=debe+saldos.fieldbyname('LIN_DEB'+inttostr(n)).asFloat;
   haber:=haber+saldos.fieldbyname('LIN_HAB'+inttostr(n)).asFloat;
end;
   saldos.fieldbyname('LIN_DEB').asString:=FloatToStrF(debe,ffFixed,10,totDec);
   saldos.fieldbyname('LIN_HAB').asString:=FloatToStrF(haber,ffFixed,10,totDec);
   saldos.fieldbyname('LIN_SAL').asFloat:=saldos.fieldbyname('LIN_DEB').asFloat-saldos.fieldbyname('LIN_HAB').asFloat;
   saldos.fieldbyname('LIN_SAL').asString:=FloatToStrF( saldos.fieldbyname('LIN_SAL').asFloat,ffFixed,10,totDec);
except
end;
end;


procedure TDmConta.PREDEAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(prede.handle);
end;

procedure TDmConta.DIARIOAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(diario.handle);
end;

procedure TDmConta.PREDELINAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(predelin.handle);
end;


end.


