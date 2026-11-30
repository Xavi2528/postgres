unit DataBases;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, BDE,Variants, Printers;

type
  TBases = class(TDataModule)
    DataIVA: TDataSource;
    TIVA: TTable;
    EMPRESA: TTable;
    DATAEMP: TDataSource;
    Query1: TQuery;
    DataSource1: TDataSource;
    DATAACCESO: TDataSource;
    acceso: TTable;
    Database1: TDatabase;
    BatchMove1: TBatchMove;
    TaulaOrigen: TTable;
    TaulaDesti: TTable;
    QueryCli: TQuery;
    DSCli: TDataSource;
    Query3: TQuery;
    DataSource3: TDataSource;
    ALBTMP: TTable;
    DataTmp: TDataSource;
    FORMATO: TTable;
    DATFORMA: TDataSource;
    Code: TTable;
    DataCode: TDataSource;
    GSERIE: TTable;
    DataGSerie: TDataSource;
    GIMPRES: TTable;
    DataGimpres: TDataSource;
    BALANCE: TTable;
    DataBal: TDataSource;
    BALANCENOM: TStringField;
    BALANCEBAL_TIP: TStringField;
    BALANCEBAL_COD: TStringField;
    BALANCEBAL_NOM: TStringField;
    BALANCEBAL_CTA: TStringField;
    BALANCEBAL_LIS: TStringField;
    BALANCEBAL_MOD: TSmallintField;
    BALANCEBAL_FOR: TStringField;
    BALANCEBAL_NIV: TSmallintField;
    BALANCEBAL_DES: TSmallintField;
    BALANCEBAL_AC: TStringField;
    BALANCESITUACIO: TStringField;
    BDIARIO: TTable;
    DataBdiario: TDataSource;
    BALANCEBAL_IMP1: TFloatField;
    BALANCEBAL_IMP2: TFloatField;
    Database2: TDatabase;
    BTITULO: TTable;
    DataBTitulo: TDataSource;
    TRASAPUN: TTable;
    DataTrasapun: TDataSource;
    Monitor: TTable;
    DataMonitor: TDataSource;
    AVISO: TTable;
    DataAviso: TDataSource;
    EMPRESAEM_COD: TStringField;
    EMPRESAEM_ANY: TStringField;
    EMPRESAEM_NOM: TStringField;
    EMPRESAEM_TIT: TStringField;
    EMPRESAEM_DIR: TStringField;
    EMPRESAEM_POB: TStringField;
    EMPRESAEM_PRO: TStringField;
    EMPRESAEM_POS: TStringField;
    EMPRESAEM_TE1: TStringField;
    EMPRESAEM_TE2: TStringField;
    EMPRESAEM_FAX: TStringField;
    EMPRESAEM_DNI: TStringField;
    EMPRESAEM_IDI: TSmallintField;
    EMPRESAEM_IMP: TIntegerField;
    EMPRESAEM_DEC: TSmallintField;
    EMPRESAEM_CANE: TSmallintField;
    EMPRESAEM_CAND: TSmallintField;
    EMPRESAEM_PVE: TSmallintField;
    EMPRESAEM_PVD: TSmallintField;
    EMPRESAEM_ACOP: TIntegerField;
    EMPRESAEM_FCOP: TIntegerField;
    EMPRESAEM_FC: TIntegerField;
    EMPRESAEM_MAIL: TStringField;
    EMPRESAG_IMAG: TStringField;
    EMPRESAG_ASIA: TIntegerField;
    EMPRESAG_ASIB: TIntegerField;
    EMPRESAG_APUA: TIntegerField;
    EMPRESAG_APUB: TIntegerField;
    EMPRESAG_FEI: TDateField;
    EMPRESAG_FEF: TDateField;
    EMPRESAG_FEC: TDateField;
    EMPRESAEM_CTA: TStringField;
    EMPRESAEM_CEN: TBooleanField;
    EMPRESAEM_ENV: TBooleanField;
    EMPRESAEM_FCE: TIntegerField;
    EMPRESAEM_FCD: TIntegerField;
    EMPRESAEM_ST: TBooleanField;
    GTIPOIMP: TTable;
    DataGTipoImp: TDataSource;
    AVISOG: TTable;
    DataAvisoG: TDataSource;
    AVISOT: TTable;
    DataAvisot: TDataSource;
    EMPRESAEM_IMPL: TBooleanField;
    TERMINAL: TTable;
    DataTerminal: TDataSource;
    EMPRESAEM_SEP: TStringField;
    EMPRESAEM_REB: TBooleanField;
    Database3: TDatabase;
    TMPTES: TTable;
    DataTmpTes: TDataSource;
    DataTPVTEMP: TDataSource;
    TPVTEMP: TTable;
    TMPHOR: TTable;
    DataTMPHOR: TDataSource;
    CLAVEC: TTable;
    DataClavec: TDataSource;
    INTERNET: TTable;
    DataInternet: TDataSource;
    EMPRESAEM_PRE: TBooleanField;
    EMPRESAEM_DEV: TBooleanField;
    EMPRESAEM_FAC: TBooleanField;
    EMPRESAEM_COM: TBooleanField;
    RECOGE: TTable;
    DataRecoge: TDataSource;
    TERMINALEM_TER: TIntegerField;
    TERMINALEM_DES: TStringField;
    TERMINALEM_ANY: TStringField;
    TERMINALEM_EMP: TStringField;
    TERMINALEM_AC: TBooleanField;
    EMPRESAEM_REAL: TBooleanField;
    EMPRESAEM_PDF: TStringField;
    BALANCEBal_SIT: TStringField;
    TERMINALEM_PAN: TIntegerField;
    TERMINALEM_BAL: TIntegerField;
    TERMINALEM_PORT: TIntegerField;
    TERMINALEM_PROV: TIntegerField;
    TERMINALEM_SER: TStringField;
    TERMINALEM_SER1: TStringField;
    EMPRESAEM_RL: TBooleanField;

   procedure BasesCreate(Sender: TObject);
   procedure Establecerconfi(Param: string; Value: string);
    procedure TIVABeforePost(DataSet: TDataSet);
    procedure GIMPRESBeforePost(DataSet: TDataSet);
    procedure GIMPRESBeforeDelete(DataSet: TDataSet);
    procedure BALANCECalcFields(DataSet: TDataSet);
    procedure GIMPRESAfterPost(DataSet: TDataSet);
    procedure AVISOAfterPost(DataSet: TDataSet);
    procedure AVISOGAfterPost(DataSet: TDataSet);
    procedure AVISOTAfterPost(DataSet: TDataSet);
    procedure ALBTMPAfterPost(DataSet: TDataSet);
    procedure TARCENAfterPost(DataSet: TDataSet);

  private
    { Private declarations }
	OldNetDir,Codip:string;
  public
    { Public declarations }
	entrat:boolean;
 	Function  CrearDbfs(emp_act:string;any_Act:string):boolean;
	Procedure CanviAlias(path_treball:string);
	Procedure CanviIdi;
        Procedure CreaStruc(var Table:TTable; nom:string;crea:boolean;Table1:string);
	procedure Revisar(var Table:TTable);
        function ComprovarCodi:boolean;
  end;

var
 Bases: TBases;
 TotDec,ImpLis:integer;
CajGen,TacProv,usu_ser,unitat,unitat1,any_act,path_treball,emp_act,nom_act,Tex_Nom,tie_act,E_mail,E_title:string;
 hay_St,hay_ob,blats,servidor:boolean;

implementation

uses General,Gformato,Empresas,Acceso,Utils,Idiomas,Ucrear,
DmGeneral, DmContab, DmAlbara, DmCompra, ValTerm,DGenCen, TienSel, Dialog;

{$R *.DFM}



function TBases.ComprovarCodi:boolean;
var
Total,Codi2,dni:string;
dni_per:integer;
Codi,formu:real;
begin
Result:=True;
Total:='';
try
dni:=Trim(Code.fieldbyname('Em_dni').asstring);
{ Desencripta el código de seguridad o cliente }
Codip:=Trim(Code.fieldbyname('EM_COD').asstring);
Codip:= Decript( Codip,Clave);
dni_per:=strtoint(copy(dni,4,4));
 //siac_cli:=Copy(Codip,15,3);
codi2:=Copy(Codip,7,3);
Codi:=strToint(Copy(Codip,1,3)+codi2);
Formu:=(Codi*(dni_per+25)/15)/1000;
Total:=FloatToStrF(Formu,ffFixed, 10, 0);
except
end;
	if Total<>'1000' then
	Result:=False;
end;





procedure TBases.BasesCreate(Sender: TObject);
var
i:Integer;
begin
      { Creación c:\facwin\Acceso.db Configuración RED }
idioma:='Castella';     // Sirve para la pantalla Acceso
ImpLis:=0;
DECIMALSEPARATOR :='.';
THOUSANDSEPARATOR := ',';

   if unitat1='' then
   GetDir(0,unitat1);       // Unidad donde esta el cliente

         if not DirectoryExists('C:\FACWIN\PRIV') then
         begin
            try
            chdir('C:\FACWIN\PRIV');
            except
            mkdir('C:\FACWIN\PRIV');
            end;
          Session.PrivateDir := 'C:\FACWIN\PRIV';
         end;


  // BORRA LOS LCK DEL directorio SIAC
    deletefile('C:\SIAC\PARADOX.LCK');
    deletefile('C:\SIAC\PDOXUSRS.LCK');

     { BORRA LOS LCK DEL directorio Facwin  }

    deletefile('C:\FACWIN\PRIV\PARADOX.LCK');
    deletefile('C:\FACWIN\PRIV\PDOXUSRS.LCK');

    deletefile(unitat1+'\PARADOX.LCK');
    deletefile(unitat1+'\PDOXUSRS.LCK');

    Establecerconfi('\SYSTEM\INIT\;LOCAL SHARE','TRUE');    //no tocar
    Establecerconfi('\DRIVERS\PARADOX\TABLE CREATE\;BLOCK SIZE','32768');


    if not fileexists( unitat1+'\acceso.db') then
    begin
    Establecerconfi('\SYSTEM\INIT\;DEFAULT DRIVER','PARADOX');
    Establecerconfi('\DRIVERS\PARADOX\INIT\;NET DIR','C:\SIAC');
    Establecerconfi('\SYSTEM\INIT\;MAXFILEHANDLES','110');

    Acceso.TableName :=unitat1+'\acceso.db';
       	with acceso do
        begin
	Close;
        TableType := ttParadox;
       		with FieldDefs do
           	begin
           	Clear;
        	Add('EM_DIR',ftString,60,false);
   	        Add('EM_SER',ftBoolean,0,false);
   	        Add('EM_ANY',ftString,5,false);
   	        Add('EM_EMP',ftString,4,false);
	        Add('EM_IMP',ftboolean,0,false);    {Imprimir o no els albarans/fres}
                Add('EM_ST',ftboolean,0,false);
        	end;
               CreateTable;
               Open;
               Append;
               Post;
          end;
    end
    else
    begin
    acceso.open;
    any_act:=Acceso.fieldbyname('em_any').asstring;
    end;

     // Si no Existe Acceso, pide dirección/Servidor
        Acceso.first;
  if (acceso.Fields[0].AsString='') then
  begin
  Bases.acceso.edit;
  Bases.acceso.fieldbyname('EM_DIR').asString:='C:';
  Bases.acceso.Post;
  MostrarPAnt(TfrmAcceso);
  end;

   { Sempre col.loca el BDE NET DIR }
Establecerconfi('\DRIVERS\PARADOX\INIT\;NET DIR',Acceso.fieldbyname('em_dir').asstring+'\SIAC');

 if pos( 'SIAC', OldNetDir) = 0 then
 begin
 showmessage('Creando Archivo de Configuración, Reintente');
 Acceso.close;
 halt;
 end;

 unitat:=acceso.fieldbyname('em_dir').asstring;
 servidor:=acceso.fieldbyname('em_ser').value;

     { Borra los archivos LCK del directorio SIAC }
     deletefile(unitat+'\siac\PARADOX.LCK');
     deletefile(unitat+'\siac\PDOXUSRS.LCK');

     if (FileExists(Acceso.fieldbyname('em_dir').asstring+'\siac\Code.db'))
	    and (Trim(acceso.fieldbyname('em_dir').asstring)<>'C:') then
     begin
        Code.TableName := acceso.fieldbyname('em_dir').asstring+'\siac\Code.db';
        try
        Code.open;
        except
        on E:Exception do
        begin
        showmessage(E.Message+' Creando Archivo de Configuración, Reintente !!');
        halt;
        end;
        end;

	   if (ComprovarCodi) and (strtoint(Copy(codip,13,1))>5) then
           begin
           Showmessage('Este Usuario no es un Puesto de red');
	   halt;
           end;
     Code.close;
     end;


    try
    chdir(unitat+'\facwin');
    entrat:=true;
    except
    missatge(unitat+'\facwin No Preparada',Ms(105),application,mb_ok+mb_iconexclamation);
    entrat:=false;
    end;

  if entrat then
  begin
               //TERMINAL Server 2003 No tocar
      Terminal.TableName := unitat+'\facwin\Terminal.db';
            if not fileexists(unitat+'\facwin\Terminal.db') then
            begin
            CreaStruc(Bases.Terminal,Terminal.Tablename,False,'Terminal');
            Terminal.Open;
            end
            else
            try
            Terminal.Open;
            except
            Revisar(Terminal);
            end;

       if (Terminal.recordcount>0) and (frm_general.Term='') then
       begin
       MostrarPAnt(tFValTerm); //Si hi ha terminals al Terminal Server
        Terminal.close;
        Acceso.close;
        Trasapun.Close;

         if not DirectoryExists(Unitat1+'\PRIV'+frm_general.term) then
         begin
           chdir(Unitat1);
            try
            chdir(Unitat1+'\PRIV'+frm_general.term);
            except
            mkdir(Unitat1+'\PRIV'+frm_general.term);
            end;
         chdir(unitat+'\facwin');
         end;
             deletefile(Unitat1+'\PRIV'+frm_general.term+'\PARADOX.LCK');
             deletefile(Unitat1+'\PRIV'+frm_general.term+'\PDOXUSRS.LCK');

         Session.PrivateDir := Unitat1+'\PRIV'+frm_general.term;

        Terminal.open;
        Terminal.locate('EM_TER',frm_general.term,[]);

        Acceso.open;
        Trasapun.open;

        GTIPOIMP.open;      //NO TOCAR es la impresora de cada terminal
           for i:=0 to Printer.Printers.Count-1 do //Busca per nom
             if copy(trim(Printer.Printers.Strings[i]),1,10) = copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
             ImpLis:=i;
       end;


  Code.TableName := unitat+'\siac\Code.db';
    if not fileexists(unitat+'\siac\Code.db') then
    begin                   { Crea Archivo Code.db }

        with Code do
        begin
        close;
         	with FieldDefs do
           	begin
            	Clear;
	        Add('EM_DNI',ftString,12,false);
                Add('EM_COD',ftString,20,false);
                Add('EM_CON',ftString,6,false);
        	end;
               CreateTable;
               Open;
               Insert;
               Post;
         end;
     end
     else
     Code.open;

         Monitor.TableName := unitat+'\facwin\Monitor.db';
      if not fileexists(unitat+'\facwin\Monitor.db') then
      begin
	  with Monitor do
          begin
	      close;
               	with FieldDefs do
           	begin
            	Clear;
    	        Add('M_NU',ftString,30,false);
                Add('M_CE',ftString,20,false);
                Add('M_CO',ftString,6,false);
        	end;
               CreateTable;
               Open;
               Append;
		fields[0].value:=1;
	        fields[1].value:=4;
               Post;
          end;
    end
    else
    Monitor.Open;


  GImpres.DatabaseName :=unitat+'\facwin';
  try
  GImpres.Open;
  except
  Missatge('Gimpres '+Ms(156),Ms(105),application,mb_ok+ mb_iconexclamation);
  end;

        { ¿ Balance/BDIARIO/BTITULO en el directorio Central ?}
  Balance.close;   //no tocar
  Balance.DatabaseName :=unitat1;
  Balance.TableName:='Balance';

  if (any_Act<>'') and (strtoint(any_Act)>2007) and (fileexists(unitat1+'\Bal2008Abr.db')) then
  Balance.TableName:='Bal2008Abr';  //enseña el PGC que entra en vigor el 1 enero 2008

  Bdiario.DatabaseName :=unitat+'\facwin';
  Btitulo.DatabaseName :=unitat+'\facwin';
  try
  Balance.Open;
  Bdiario.Open;
  Btitulo.Open;
  except
  Missatge('Balance/Títulos/Tipo Apunte '+Ms(156),Ms(105),application,mb_ok+ mb_iconexclamation);
  end;

    	        { Empresas  }
	    Empresa.TableName := unitat+'\facwin\empresa.db';
    if not fileexists(unitat+'\facwin\empresa.db') then
    begin
    CreaStruc(Bases.Empresa,empresa.Tablename,False,'empresa');
    empresa.Open;
    MostrarPAnt(TfrmEmpresa);
    end
    else
    try
    empresa.Open;
    except
    Revisar(empresa);
    end;


 CLAVEC.Tablename:=Unitat1+'\T50CLAC.DB';   //Claves, Accesibilidad cajeros, no se crea se distribuye con el programa


              { CREA l'arxiu d'impresores a cada ordinador o per cada Terminal }
if Terminal.Recordcount=0 then   //Si no hi ha Terminals
begin
TrasApun.Close;   //No tocar
TrasApun.Tablename:=Unitat1+'\Trasapun.db';          // Mayor, Contabilizar Doc.
     if not FileExists(Unitat1+'\trasapun.db') then
     CreaStruc(Bases.Trasapun,'trasapun.db',False,'trasapun');
Trasapun.open;

Albtmp.Close;   //No tocar
Albtmp.Tablename:=Unitat1+'\Albtmp.db';
    if (not(FileExists(Unitat1+'\ALBTMP.db'))) then
    CreaStruc(Bases.ALBTMP,'ALBTMP.db',False,'ALBTMP');

TMPHOR.Close;   //No tocar
TMPHOR.Tablename:=Unitat1+'\TMPHOR.db';
    if (not(FileExists(Unitat1+'\TMPHOR.db'))) then
    CreaStruc(Bases.TMPHOR,'TMPHOR.db',False,'TMPHOR');

TPVTEMP.Close;   //No tocar
TPVTEMP.Tablename:=Unitat1+'\TPVTEMP.db';
    if (not(FileExists(Unitat1+'\TPVTEMP.db'))) then
    CreaStruc(Bases.TPVTEMP,'TPVTEMP.db',False,'TPVTEMP');

TMPTES.Close;   //No tocar
TMPTES.Tablename:=Unitat1+'\TMPTES.db';
    if (not(FileExists(Unitat1+'\TMPTES.db'))) then
    CreaStruc(Bases.TMPTES,'TMPTES.db',False,'TMPTES');

GTIPOIMP.Close;   //No tocar
GTIPOIMP.Tablename:=Unitat1+'\GTIPOIMP.db';
   if (not(FileExists(Unitat1+'\GTIPOIMP.db'))) then
   CreaStruc(Bases.GTIPOIMP,'GTIPOIMP.db',False,'GTIPOIMP');

GTIPOIMP.Open;
 for i:=0 to Printer.Printers.Count-1 do //Activa l'Impresora per als llistats No tocar
    if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
    ImpLis:=i;
end;
                	   { Avisos  }
              Aviso.TableName := unitat+'\facwin\aviso.db';
            if not fileexists(unitat+'\facwin\aviso.db') then
            begin
            CreaStruc(Bases.Aviso,Aviso.Tablename,False,'aviso');
            Aviso.Open;
            end
            else
            try
            Aviso.Open;
            except
            Revisar(Aviso);
            end;

                       { Telefons  }
	    AVISOG.TableName := unitat+'\facwin\AVISOG.db';
            if not fileexists(unitat+'\facwin\AVISOG.db') then
            begin
            CreaStruc(Bases.AVISOG,AVISOG.Tablename,False,'AVISOG');
               with AVISOG do
               begin
                Open;
                Append;
		fields[0].value:=1;
	        fields[1].value:='CLIENTE';
                Append;
		fields[0].value:=2;
	        fields[1].value:='PROVEEDOR';
                Post;
                end;
            end
            else
            AVISOG.Open;

	    AVISOT.TableName := unitat+'\facwin\AVISOT.db';
            if not fileexists(unitat+'\facwin\AVISOT.db') then
            begin
            CreaStruc(Bases.AVISOT,AVISOT.Tablename,False,'AVISOT');
            AVISOT.Open;
            end
            else
            AVISOT.Open;

    {  Busca l'empresa Activa al Acceso }
    if  ( trim(Acceso.fieldbyname('em_any').asstring)='')
    	or ( trim(Acceso.fieldbyname('em_emp').asstring)='') then
    begin
        if Empresa.Recordcount=0 then
    	MostrarPAnt(TfrmEmpresa);
    Acceso.Edit;
    Acceso.fieldbyname('em_any').asstring:=Empresa.fieldbyname('em_any').asstring;
    Acceso.fieldbyname('em_emp').asstring:=Empresa.fieldbyname('em_cod').asstring;
    Acceso.Post;
    end;

      any_act:=Acceso.fieldbyname('em_any').asstring;
      emp_act:=Acceso.fieldbyname('em_emp').asstring;

      if (Terminal.recordcount>0) and (Terminal.fieldbyname('em_any').asstring<>'')
            and (Terminal.fieldbyname('em_emp').asstring<>'') then
      begin
      any_act:=Terminal.fieldbyname('em_any').asstring;
      emp_act:=Terminal.fieldbyname('em_emp').asstring;
      end;

      FORMATO.DatabaseName := unitat+'\facwin';

    path_treball:=unitat+'\facwin\'+emp_act+'\'+any_act;

      {Borra los archivos LCK }
     deletefile(unitat+'\facwin\'+emp_act+'\PARADOX.LCK');
     deletefile(unitat+'\facwin\'+emp_act+'\PDOXUSRS.LCK');

     deletefile(Path_treball+'\PARADOX.LCK');
     deletefile(Path_treball+'\PDOXUSRS.LCK');

//blats:=True;    //OJO - PROGRAMA DE BLATS !!!!!!!!

     CanviAlias(path_treball);
     CanviIdi;
     Creardbfs(emp_act,any_act);
     chdir(unitat+'\facwin');
end;
end;



Procedure Tbases.CanviAlias(path_treball:string);
begin
Database1.Close;
Database1.Params.Values['path']:=path_treball;
Database1.Open;
Database2.Close;
Database2.Params.Values['path']:=unitat+'\facwin\'+emp_act;
Database2.Open;
end;



Procedure Tbases.CanviIdi;
begin
         {  Busca l'empresa actual i defineix l'idioma  }
idioma :='Castella';

if empresa.Locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[loCaseInsensitive]) then
begin
        {  Busca l'empresa actual i defineix els parametres  }
         { nom, decimals, stock , Punt decimal }
        nom_act:=bases.empresa.fieldbyname('em_nom').asstring;
        TotDec:=2;
        hay_st:=bases.empresa.fieldbyname('EM_ST').asBoolean;

if bases.empresa.fieldbyname('EM_SEP').asstring=',' then
begin
DECIMALSEPARATOR :=',';
THOUSANDSEPARATOR := '.';
end;
     frm_general.caption:=' '+emp_act+' - '+bases.empresa.fieldbyname('em_nom').asstring+' - '+any_Act;

	If (empresa.fieldbyname('g_imag').asstring<>'') or (blats) then
        try
             if blats then
             Frm_general.imMDIBkg1.Bitmap.LoadFromFile('C:\FACWIN\BLATS.BMP')
             else
             frm_general.imMDIBkg1.Bitmap.LoadFromFile(empresa.fieldbyname('g_imag').asstring);
        except
            if blats then
            Showmessage('BLATS INEXISTENTE LLAMAR A SIAC');
        end;

	frm_general.BarraHint.Panels[7].Text:=unitat;

     	if (Empresa.fieldbyname('G_ASIB').AsInteger>0) then
	Frm_general.label1.caption:=Ms(116)+' '+Ms(222)+' '+Acceso.fieldbyname('EM_ANY').asstring
	else
  	Frm_general.label1.caption:='';

     if Empresa.fieldbyname('em_idi').asinteger=2 then
     idioma :='Catala'
 end;
end;




Function Tbases.Creardbfs(emp_act:string;any_Act:string):boolean;
var
path:string;
iva:Integer;
begin
 result:=True;   { Si no existe el directorio path lo crea }

   	try
        chdir(unitat+'\facwin\TEXTO');
        except
        mkdir(unitat+'\facwin\TEXTO');
        end;

        try
        chdir(unitat+'\facwin\BMP');
        except
        mkdir(unitat+'\facwin\BMP');
        end;

        try
        chdir(unitat+'\facwin\MENSAJE');
        except
        mkdir(unitat+'\facwin\MENSAJE');
        end;

    //Facwin
     	try
        chdir(unitat+'\facwin\'+emp_act);
        except
	mkdir(unitat+'\facwin\'+emp_act);
	end;

  	try
        chdir(unitat+'\facwin\'+emp_act+'\CENTRAL');
        except
        mkdir(unitat+'\facwin\'+emp_act+'\CENTRAL');
        end;

        try
        chdir(unitat+'\facwin\'+emp_act+'\ENVIAR');
        except
        mkdir(unitat+'\facwin\'+emp_act+'\ENVIAR');
        end;

        try
        chdir(unitat+'\facwin\'+emp_act+'\RECIBIR');
        except
        mkdir(unitat+'\facwin\'+emp_act+'\RECIBIR');
        end;

        try
        chdir(unitat+'\facwin\'+emp_act+'\DATOS');
        except
        mkdir(unitat+'\facwin\'+emp_act+'\DATOS');
        end;


     //FACWIN
        path:=unitat+'\facwin\'+emp_act+'\'+any_act;
    try
    chdir(path);
    except
    mkdir(path);
    end;


    // Internet
        if not fileexists(unitat+'\FACWIN\'+emp_act+'\T54INT.db') then
        CreaStruc(Bases.INTERNET,INTERNET.Tablename,False,'T54INT');
        INTERNET.Open;

    if not(FileExists(path+'\tiva.db')) then
    begin
    CreaStruc(Bases.TIVA,'tiva.db',False,'tiva');
        with Bases.TIVA do
        begin
    	Open;
            for iva:=1 to 4 do
            begin
       	    append;
            fields[0].value:=iva;
                  case iva of
                  1:begin
	            fields[1].AsString:='I.V.A al 4';
    		    fields[2].value:=4;
	            Fields[3].value:=0.50;
                    end;
                 2: begin
        	    fields[0].value:=2;
	            fields[1].AsString:='I.V.A al 7';
		    fields[2].value:=7;
	            fields[3].value:=1;
                    end;
                 3: begin
	            fields[1].AsString:='I.V.A al 16';
		    fields[2].value:=16;
	            fields[3].value:=4;
        	    fields[4].asString:='477000016';
       		    fields[5].asString:='477000016';
        	    fields[6].asString:='472000016';
                    end;
                4: begin
        	    fields[0].value:=4;
	            fields[1].AsString:='I.V.A. al 0';
      		    fields[2].assTring:='0';
                   end;
              end;
                     if iva<>3 then
                     begin
	       	     fields[4].asString:='47700000'+Fields[2].asstring;
       		     fields[5].asString:='47700000'+Fields[2].asstring;
        	     fields[6].asString:='47200000'+Fields[2].asstring;
                     end;
            fields[7].asString:='631000001';
            Post;
           end;
        end;
    end
    else
        try
        TIVA.Open;
        except
	Revisar(Tiva);
    end;


 // Creación de los Datamodules y apertura Tablas }
    AbreData( TDGeneral,DGeneral) ;

    AbreData( TDmConta,DmConta) ;
    CierraData( DmConta);
    AbreData(TDMalbaran,DMAlbaran);
    CierraData(DmAlbaran);
    AbreData( TDMcompras,DMCompras);
    CierraData(DmCompras);

        if not(FileExists(path+'\GSERIE.db')) then
        begin
        CreaStruc(Gserie,'Gserie.db',False,'Gserie');
	gserie.Open;
        gserie.append;
        gserie.fields[0].value:='A';
    	gserie.fields[1].value:='GENERAL';
    	gserie.fieldByname('G_IVA').asboolean:=True;
        gserie.Post;
        end
        else
        try
        Gserie.Open;
        except
        Revisar(Gserie);
        end;
end;



Procedure TBases.CreaStruc(var Table:TTable; nom:string;crea:boolean;Table1:string);
var
path:string;
nom_buscar:string;
begin
nom_buscar:=nom;

if Table.DatabaseName<>'' then
begin
      if uppercase(Table.DatabaseName)='FACEMP' then
      path:=unitat+'\facwin\'+emp_act
      else
      if uppercase(Table.DatabaseName)='CENTRAL' then
      path:=unitat+'\facwin\'+emp_act+'\CENTRAL\'+tie_act+'\'+any_act
      else
      path:=path_treball;


nom_buscar:=path+'\'+nom;
end;
     if (uppercase(nom)='TRASAPUN.DB') or (uppercase(nom)='ALBTMP.DB')
             or (uppercase(nom)='EMPRESA.DB') or (uppercase(nom)='AVISO.DB')
             or (uppercase(nom)='TMPHOR.DB')  or (uppercase(nom)='TPVTEMP.DB') or (uppercase(nom)='TMPTES.DB')
             or (uppercase(nom)='GTIPOIMP.DB') or (uppercase(nom)='TERMINAL.DB') then
     nom_buscar:=unitat1+'\'+nom;

   Table1:=uppercase(Table1);

    if (not(FileExists(nom_buscar))) or crea then
    begin
       	with table do
        begin
            Close;
       	        if Table.DatabaseName='' then
	        TableName :=nom_buscar
    	        else
                TableName :=nom;

            DataBaseName:=Table.DatabaseName;
            TableType := ttParadox;

       	with FieldDefs do
    	begin
        Clear;
                if table1='EMPRESA' then
                begin
                Add('EM_COD',ftString,3,false);
	   	Add('EM_ANY',ftString,5,false);
      	        Add('EM_NOM',ftString,30,false);
                Add('EM_TIT',ftString,30,false);
           	Add('EM_DIR',ftString,30,false);
               	Add('EM_POB',ftString,30,false);
                Add('EM_PRO',ftString,25,false);
                Add('EM_POS',ftString,5,false);
               	Add('EM_TE1',ftString,12,false);
               	Add('EM_TE2',ftString,12,false);
               	Add('EM_FAX',ftString,12,false);
	        Add('EM_DNI',ftString,12,false);
                Add('EM_IDI',ftSmallInt,0,false);
       	        Add('EM_IMP',ftInteger,0,false);    //moneda no es fa servir 19/04/07
       	        Add('EM_DEC',ftSmallInt,0,false);
                Add('EM_CANE',ftSmallInt,0,false);
       	        Add('EM_CAND',ftSmallInt,0,false);
                Add('EM_PVE',ftSmallInt,0,false);
       	        Add('EM_PVD',ftSmallInt,0,false);
                Add('EM_ACOP',ftInteger,0,false); //no es fa servir 18/4/07
      	        Add('EM_FCOP',ftInteger,0,false);
       	        Add('EM_FC',ftInteger,0,false);   //no es fa servir 18/4/07
		Add('EM_MAIL',ftString,50,false);
            	Add('G_IMAG',ftString,25,false);
                Add('G_ASIA',ftInteger,0,false);   //En generar alb. Revisar Precios Artículos
                Add('G_ASIB',ftInteger,0,false);   //Ejercicio Cerrado
                Add('G_APUA',ftInteger,0,false);
                Add('G_APUB',ftInteger,0,false);
                Add('G_FEI',ftDate,0,false);
                Add('G_FEF',ftDate,0,false);
                Add('G_FEC',ftDate,0,false);
               	Add('EM_CTA',ftString,10,false);
	 	Add('EM_CEN',ftBoolean,0,false);
 	 	Add('EM_ENV',ftBoolean,0,false);
                Add('EM_FCE',ftInteger,0,false);
                Add('EM_FCD',ftInteger,0,false);
              	Add('EM_ST',ftBoolean,0,false);
              	Add('EM_IMPL',ftBoolean,0,false);  //Imprimir o no las líneas Alb. CANT Y DEV=0
           	Add('EM_SEP',ftString,1,false);    //Separació de Decimals
        	Add('EM_REB',ftBoolean,0,false);   //Iimp. Rebut fijo
                Add('EM_PRE',ftBoolean,0,false);
                Add('EM_DEV',ftBoolean,0,false);
                Add('EM_FAC',ftBoolean,0,false);
                Add('EM_COM',ftBoolean,0,false);
                Add('EM_REAL',ftBoolean,0,false);
             	Add('EM_PDF',ftString,60,false);
                Add('EM_RL',ftBoolean,0,false);     //GENERAR ALB. LINEAS A 0
                IndexDefs.Clear;
         	end;


                if table1='TIVA' then
                begin
                Add('G_Cod',ftSmallInt,0,false);
                Add('G_DES',ftString,25,false);
                Add('tpci',ftFloat,0,false);
                Add('tpcr',ftFloat,0,false);
		Add('G_CV',ftString,9,false);
		Add('G_CR',ftString,9,false);
		Add('G_CV1',ftString,9,false);
		Add('G_CR1',ftString,9,false);
                IndexDefs.Clear;
                end;

            if (table1='GART') or (table1='GPROD') or (table1='GCLIVEN')
                 or (table1='GFACT')  or (table1='GRUTA')
		 or (table1='GCLIEN') or (table1='GPROYE')
                 or (table1='GDEPAR') or (table1='GSECCIO')
                 or (table1='GTIPO') or (table1='GFAB') or (table1='T31VEN') then
            begin
            Add('G_COD',ftInteger,0,false);
            Add('G_DES',ftString,25,false);
            IndexDefs.Clear;
            end;

            if (table1='T32CAI')  then
            begin
            Add('G_COD',ftInteger,0,false);
            Add('G_DES',ftString,25,false);
            Add('G_IVA',ftInteger,0,false);
            Add('G_CV',ftString,9,false);
            IndexDefs.Clear;
            end;

            if (table1='T49TURNO') then
            begin
            Add('G_COD',ftInteger,0,false);
            Add('G_DES',ftString,25,false);
            Add('G_HORI',fttime,0,false);
            Add('G_HORF',fttime,0,false);
            IndexDefs.Clear;
            end;

            if (table1='T49SUB') then
            begin
            Add('G_COD',ftInteger,0,false);
            Add('G_TIE',ftInteger,0,false);
            Add('G_CV',ftString,9,false);
            IndexDefs.Clear;
            end;

            if (table1='T34MES') then
            begin
            Add('G_COD',ftInteger,0,false);
            Add('G_DES',ftString,25,false);
            Add('G_IMP',ftBoolean,0,false);
            IndexDefs.Clear;
            IndexDefs.Add('G_COD','G_COD', [IxPrimary,ixUnique]);
            end;


            if (table1='T11ARTM') or (table1='T11ARTB') then
            begin
            Add('art_cod',ftInteger,0,false);
            Add('art_codm',ftInteger,0,false);
            Add('art_des',ftString,25,false);
            Add('art_can',ftFloat,0,false);
            Add('art_tar',ftInteger,0,false);
            IndexDefs.Clear;
            end;

                if table1='T49TAR' then   //TARIFES BOTIGUES
                begin
                Add('G_COD',ftInteger,0,false);
                Add('G_CLI',ftboolean,0,false);
                Add('G_TRA',ftboolean,0,false);
                Add('G_TIE',ftInteger,0,false);
        	IndexDefs.Clear;
		end;


                if (table1='T51EMP') or (table1='T49EMP') then
                begin
                Add('EM_COD',ftString,3,false);
      	        Add('EM_NOM',ftString,35,false);
	        Add('EM_DNI',ftString,12,false);
	        Add('EM_CAB1',ftString,40,false);
	        Add('EM_CAB2',ftString,40,false);
	        Add('EM_CAB3',ftString,40,false);
	        Add('EM_CAB4',ftString,40,false);
	        Add('EM_LIN1',ftString,40,false);
	        Add('EM_LIN2',ftString,40,false);
	        Add('EM_LIN3',ftString,40,false);
      	        Add('EM_EXC',ftBoolean,0,false);
      	        Add('EM_EXL',ftBoolean,0,false);
                Add('EM_TERM',ftInteger,0,false);
                Add('EM_IMP',ftboolean,0,false);
                Add('EM_CTA',ftString,9,false);
                Add('EM_LOGO',ftString,60,false);
                Add('EM_BL',ftString,6,false);
                 IndexDefs.Clear;
                end;

                if table1='T54INT' then
                begin
   	        Add('EM_COD',ftInteger,0,false);
        	Add('EM_FTP',ftString,50,false);
   	        Add('EM_US',ftString,35,false);
   	        Add('EM_PAS',ftString,35,false);
   	        Add('EM_PORT',ftString,4,false);
   	        Add('EM_XY',ftBoolean,0,false);
   	        Add('EM_SXY',ftString,50,false);
   	        Add('EM_PXY',ftString,4,false);
                IndexDefs.Clear;
        	end;

                if (table1='T33PAN') OR (table1='T15GP') then  //T33PAN L'ENVIA AL TPV
                begin
                Add('G_COD',ftInteger,0,false);
    	        Add('G_DES',ftString,25,false);
    	        Add('G_BMP',ftString,50,false);
                Add('G_POS',ftInteger,0,false);
                IndexDefs.Clear;
                end;

                if (table1='T43TEX') then
                begin
                Add('G_PANT',ftInteger,0,false);
    	        Add('G_POS',ftInteger,0,false);
                Add('G_COD',ftInteger,0,false);
    	        Add('G_DES',ftString,25,false);
    	        Add('G_BMP',ftString,50,false);
                Add('G_PROV',ftInteger,0,false);
                IndexDefs.Clear;
	        IndexDefs.Add('G_PANT','G_PANT;G_POS', [IxPrimary]);
                end;

                if (table1='T43TEXN') then
                begin
                Add('G_COD',ftInteger,0,false);
    	        Add('G_DES',ftString,35,false);
    	        Add('G_BMP',ftString,50,false);
                Add('G_PROV',ftInteger,0,false);
                IndexDefs.Clear;
                end;


                if (table1='T41TIP')  then
                begin
                Add('G_COD',ftInteger,0,false);
    	        Add('G_DES',ftString,20,false);
    	        Add('G_TIP',ftInteger,0,false);
    	        Add('G_COB',ftboolean,0,false);
    	        Add('G_SAL',ftboolean,0,false);
    	        Add('G_COBT',ftboolean,0,false);
    	        Add('G_BMP',ftString,50,false);
                Add('G_CLI',ftboolean,0,false);
                Add('G_VAL',ftboolean,0,false);
                Add('G_ENC',ftboolean,0,false);
                IndexDefs.Clear;
                end;

                if table1='T49TEN' then
                begin
                Add('EM_COD',ftInteger,0,false);
      	        Add('EM_NOM',ftString,30,false);
           	Add('EM_DIR',ftString,30,false);
               	Add('EM_POB',ftString,30,false);
                Add('EM_PRO',ftString,25,false);
                Add('EM_POS',ftString,5,false);
               	Add('EM_TE1',ftString,12,false);
               	Add('EM_TE2',ftString,12,false);
               	Add('EM_FAX',ftString,12,false);
                Add('EM_IDI',ftSmallInt,0,false);
               	Add('EM_CTA',ftString,9,false);
               	Add('EM_SEL',ftString,2,false);
                Add('EM_CLI',ftInteger,0,false);
                Add('EM_SER',ftString,1,false);
                Add('EM_TEN1',ftInteger,0,false);
                Add('EM_EMP',ftInteger,0,false);
                Add('EM_SERC',ftString,1,false);
                Add('EM_CAI',ftString,30,false);
                Add('EM_SUM',ftboolean,0,false);  //Crear solo un albarán caso Fra.Client ?
                Add('EM_ENV',ftString,60,false);
                Add('EM_MES',ftboolean,0,false);
                Add('EM_PANT',ftInteger,0,false);
                IndexDefs.Clear;
                IndexDefs.Add('EM_COD','EM_COD',[IxPrimary,ixUnique]);
         	end;

                if (table1='T61APC1')  then         //Tasques
                begin
                Add('G_COD',ftInteger,0,false);
    	        Add('G_NOM',ftString,27,false);
                Add('G_TEX',ftString,50,false);
                IndexDefs.Clear;
                end;

                if (table1='T61APC2') OR (table1='T61APC')  then  //Configuració tasques
                begin
                 if table1='T61APC' then
                 Add('G_TIE',ftInteger,0,false);

                Add('G_DOC',ftInteger,0,false);
                Add('G_COD',ftInteger,0,false);
    	        Add('G_DES',ftString,27,false);
        	Add('G_T1',ftFloat,0,false);
        	Add('G_T2',ftFloat,0,false);
   	        Add('G_TEM',ftString,1,false);
                Add('G_MT',ftString,1,false);
                Add('G_Z',ftString,1,false);
                Add('G_TEX',ftString,50,false);
                Add('G_DIA1',ftString,1,false);
                Add('G_DIA2',ftString,1,false);
                Add('G_DIA3',ftString,1,false);
                Add('G_DIA4',ftString,1,false);
                Add('G_DIA5',ftString,1,false);
                Add('G_DIA6',ftString,1,false);
                Add('G_DIA7',ftString,1,false);
                IndexDefs.Clear;
                end;


                if (table1='T61APC3') then    //APPCC del TPVWIN
                begin
                Add('G_DOC',ftInteger,0,false);
                Add('G_COD',ftInteger,0,false);
    	        Add('G_DES',ftString,27,false);
                Add('G_FECI',ftDate,0,false);
                Add('G_FECF',ftDate,0,false);
              	Add('G_T1',ftFloat,0,false);
             	Add('G_T2',ftFloat,0,false);
                Add('G_EST',ftString,1,false);
                Add('G_SN',ftString,1,false);
                Add('G_MT',ftString,1,false);
                Add('G_Z',ftString,1,false);
                Add('G_FEC',ftDate,0,false);
                Add('G_CAJ',ftInteger,0,false);
                Add('G_NOMJ',ftString,20,false);
                Add('G_COM',ftString,40,false);
                Add('G_HOR',ftString,10,false);
              	Add('G_NTEM',ftFloat,0,false);
                IndexDefs.Clear;
                end;


                if (table1='T13TRA') or (table1='TRABAJO') Then
                begin
                Add('G_COD',ftInteger,0,false);
    	        Add('G_DES',ftString,25,false);
    	        Add('G_BMP',ftString,50,false);
                Add('G_DOM',ftString,35,false);
                Add('G_POB',ftString,25,false);
                Add('G_TE1',ftString,10,false);
                Add('G_TE2',ftString,10,false);
    	        Add('G_DNI',ftString,12,false);
    	        Add('G_CAT',ftString,35,false);
                Add('G_ACC',ftString,40,false);
                Add('G_CLA',ftString,10,false);
                Add('G_ACT',ftBoolean,0,false);
                Add('G_MEN',ftString,1,false);
                Add('G_TRA',ftInteger,0,false);
                Add('G_FEC',ftDate,0,false);
                Add('G_HORE',fttime,0,false);
                Add('G_TPV',ftboolean,0,false);    //es tpv
                Add('G_TIE',ftboolean,0,false);    //es de la tienda
                Add('G_CAJ',ftboolean,0,false);    //es Cajero
                Add('G_alta',ftDate,0,false);
                Add('G_baja',ftDate,0,false);
                Add('cli_va1',ftDate,0,false);
                Add('cli_va2',ftDate,0,false);
                   if table1='TRABAJO' Then
                   begin
                   Add('G_HOR1',ftfloat,0,false);
                   Add('G_HOR2',ftfloat,0,false);
                   Add('G_HOR3',ftfloat,0,false);
                   Add('G_HOR4',ftfloat,0,false);
                   Add('G_HOR5',ftfloat,0,false);
                   Add('G_HOR6',ftfloat,0,false);
                   Add('G_HOR7',ftfloat,0,false);
                   Add('G_PREU',ftfloat,0,false);
                   Add('G_OB',ftboolean,0,false);    //es Obrador
                   Add('G_OFI',ftboolean,0,false);   //es Oficina
                   Add('G_AC',ftString,254,false);
                   Add('G_EN',ftBoolean,0,false);
                   Add('G_SER',ftString,1,false);
                   Add('G_MAIL',ftString,50,false);
                   Add('G_SMTP',ftString,50,false);
                   Add('G_CTA',ftString,50,false);
                   Add('G_PW',ftString,50,false);
                   Add('G_AU',ftBoolean,0,false);
                   Add('G_CON',ftBoolean,0,false);
                   end;
                   IndexDefs.Clear;
	           IndexDefs.Add('G_COD','G_COD', [IxPrimary,ixUnique]);
                end;


                if (table1='T13TEN')  then
                begin
                Add('G_COD',ftInteger,0,false);
                Add('G_TIE',ftInteger,0,false);
                IndexDefs.Clear;
                end;
      

                if (table1='T60PRES')  then
                begin
                Add('G_COD',ftInteger,0,false);
                Add('G_FEC',ftDate,0,false);
                Add('G_HORE',fttime,0,false);
                Add('G_HORS',fttime,0,false);
    	        Add('G_DES',ftString,25,false);
                Add('G_ACT',ftBoolean,0,false);
                IndexDefs.Clear;
                IndexDefs.Add('G_COD','G_COD;G_FEC;G_HORE', [IxPrimary]);
                end;


                if (table1='T24CIE') or (table1='TMPTES') then
                begin
                Add('NUM_Z',ftFloat,0,false);
                Add('NUM_FEC',ftDate,0,false);
                Add('NUM_HOR',ftString,5,false);
                Add('NUM_CAI',ftInteger,0,false);
                Add('NUM_APE',ftInteger,0,false);
		Add('TOT_CAI',ftFloat,0,false);
                Add('NUM_TIC',ftFloat,0,false);
                Add('NUM_PEND',ftFloat,0,false);
                Add('TIC_TOT',ftFloat,0,false);
      	        Add('TIC_ZANT',ftFloat,0,false);
                Add('TIC_CRE',ftFloat,0,false);
                Add('TIC_SAL',ftFloat,0,false);
                Add('TOT_SAL',ftFloat,0,false);
                Add('TIC_CAN',ftFloat,0,false);
                Add('TIC_CUA',ftFloat,0,false);
                Add('TIC_POR',ftFloat,0,false);
                Add('TIC_CANC',ftInteger,0,false);   //es fa servir per si pulsen ESC a la pantalla de cobrar tiquets
                    Add('EM_01',ftFloat,0,false);
                    Add('EM_02',ftFloat,0,false);
                    Add('EM_05',ftFloat,0,false);
                    Add('EM_10',ftFloat,0,false);
                    Add('EM_20',ftFloat,0,false);
                    Add('EM_50',ftFloat,0,false);
                    Add('EM_E1',ftFloat,0,false);
                    Add('EM_E2',ftFloat,0,false);
                    Add('EM_E5',ftFloat,0,false);
   	            Add('EM_E10',ftFloat,0,false);
     	            Add('EM_E20',ftFloat,0,false);
     	            Add('EM_E50',ftFloat,0,false);
   	            Add('EM_E100',ftFloat,0,false);
   	            Add('EM_E200',ftFloat,0,false);
                    Add('EM_01c',ftFloat,0,false);
                    Add('EM_02c',ftFloat,0,false);
                    Add('EM_05c',ftFloat,0,false);
                    Add('EM_10c',ftFloat,0,false);
                    Add('EM_20c',ftFloat,0,false);
                    Add('EM_50c',ftFloat,0,false);
                    Add('EM_E1c',ftFloat,0,false);
                    Add('EM_E2c',ftFloat,0,false);
                    Add('EM_E5c',ftFloat,0,false);
   	            Add('EM_E10c',ftFloat,0,false);
     	            Add('EM_E20c',ftFloat,0,false);
     	            Add('EM_E50c',ftFloat,0,false);
   	            Add('EM_E100c',ftFloat,0,false);
   	            Add('EM_E200c',ftFloat,0,false);
                    Add('TIC_CUA1',ftFloat,0,false);
                    Add('TIC_DES',ftString,80,false);
                    IndexDefs.Clear;
                  if (table1='T24CIE') then
                  IndexDefs.Add('NUM_Z','NUM_Z',[IxPrimary,ixUnique]);
                end;


                if (table1='T42MOV') or (table1='T44CRE') then
                begin
                Add('G_NUMZ',ftFloat,0,false);
    	        Add('G_DOC',ftInteger,0,false);
                Add('G_FEC',ftDate,0,false);
                Add('G_HOR',ftString,5,false);
                Add('G_COD',ftInteger,0,false);
    	        Add('G_DES',ftString,20,false);
    	        Add('G_NOM',ftString,30,false);
                Add('G_IMP',ftFloat,0,false);
                Add('G_CLI',ftInteger,0,false);
                Add('G_NOMC',ftString,30,false);
                Add('G_CAJ',ftInteger,0,false);
                Add('G_NOMJ',ftString,20,false);
    	        Add('G_TIP',ftInteger,0,false);
                Add('G_TOT',ftFloat,0,false);
                Add('G_SAL',ftFloat,0,false);
                Add('G_PAG',ftString,1,false);
                Add('G_ANY',ftString,4,false);
                Add('G_TRA',ftstring,1,false);
                IndexDefs.Clear;
                end;


                if (table1='T90MEN') or (table1='T90TRAS') then
                begin
                Add('G_DOC',ftInteger,0,false);
    	        Add('G_NOM',ftString,30,false);
                Add('G_RES',ftboolean,0,false);
           	Add('G_BMP',ftString,50,false);
                Add('G_BMPE',ftboolean,0,false);
           	Add('G_SON',ftString,50,false);
                Add('G_SONE',ftboolean,0,false);
        	Add('G_TEX',ftString,50,false);
    	        Add('G_TIP',ftInteger,0,false);
                Add('G_ENV',ftboolean,0,false);
                Add('G_FEC',ftDate,0,false);
                Add('G_FECF',ftDate,0,false);
                Add('G_CAJ',ftInteger,0,false);
                IndexDefs.Clear;
                      if (table1='T90MEN') then
                      IndexDefs.Add('','G_DOC',[ixPrimary,ixUnique]);
                end;


                if (table1='T90MENL') then
                begin
                Add('G_DOC',ftInteger,0,false);
    	        Add('G_NOM',ftString,30,false);
                Add('G_RES',ftboolean,0,false);
                Add('G_FEC',ftDate,0,false);
                Add('G_CAJ',ftInteger,0,false);
                Add('G_NOMJ',ftString,20,false);
    	        Add('G_TIP',ftInteger,0,false);
                Add('G_ENV',ftString,1,false);
                IndexDefs.Clear;
                end;

                if (table1='T15CP') OR (table1='T15CONF') then //T15CONF es el que envia al TPV
                begin
    	        Add('TPV_TIP',ftString,2,false);
                Add('TPV_CAI',ftInteger,0,false);
    	        Add('TPV_NUMP',ftInteger,0,false);
    	        Add('TPV_POS',ftInteger,0,false);
    	        Add('TPV_ART',ftInteger,0,false);
    	        Add('TPV_PAN',ftString,6,false);
    	        Add('TPV_DES',ftString,15,false);
    	        Add('TPV_DES1',ftString,15,false);
    	        Add('TPV_DES2',ftString,15,false);
    	        Add('TPV_BMP',ftString,50,false);
                Add('TPV_COL',ftString,15,false);
                Add('TPV_BOLD',ftBoolean,0,false);
                Add('TPV_FLAT',ftBoolean,0,false);
                Add('TPV_TAR',ftInteger,0,false);
                Add('TPV_PDA',ftString,10,false);
                IndexDefs.Clear;
                  if (table1='T15CONF') then
                  IndexDefs.Add('TPV_TIP','TPV_TIP;TPV_CAI;TPV_NUMP;TPV_POS',[ixPrimary]);
                end;


                if (table1='T21CAB') then
                begin
    	        Add('TPV_Z',ftInteger,0,false);
    	        Add('TPV_DOC',ftInteger,0,false);
                Add('TPV_FEC',ftDate,0,false);
                Add('TPV_SER',ftString,1,false);
    	        Add('TPV_CAI',ftInteger,0,false);
                Add('TPV_NOM',ftString,20,false);
    	        Add('TPV_CLI',ftInteger,0,false);
  	        Add('TPV_HOR',ftString,5,false);
    	        Add('TPV_TOT',ftfloat,0,false);
    	        Add('TPV_EFE',ftfloat,0,false);
    	        Add('TPV_CAN',ftfloat,0,false);
    	        Add('TPV_MON',ftString,6,false);
    	        Add('TPV_TMON',ftFloat,0,false);    //Es el DINERO A CUENTA (caso encargos)
    	        Add('TPV_COB',ftInteger,0,false);   //lo debe sumar en INFORME Z y CAJEROS
                Add('TPV_TEN',ftString,1,false);
                Add('TPV_WIN',ftString,12,false);  //albarà de facwin dels clients de facturació
                Add('TPV_MES',ftInteger,0,false);  //es la taula
                Add('TPV_TUR',ftInteger,0,false);  //per poder grabar el turno
                Add('TPV_TRA',ftstring,1,false);
                IndexDefs.Clear;
                IndexDefs.Add('TPV_Z','TPV_Z;TPV_DOC',[IxPrimary,ixUnique]);
                end;


                if (table1='T71ENC')  then
                begin
    	        Add('TPV_DOC',ftInteger,0,false);
                Add('TPV_CLI',ftInteger,0,false);
                Add('TPV_FEC',ftDate,0,false);
    	        Add('TPV_CAI',ftInteger,0,false);
                Add('TPV_NOM',ftString,15,false);
                Add('TPV_NOMC',ftString,25,false);
    	        Add('TPV_TOT',ftfloat,0,false);
                Add('TPV_EFE',ftfloat,0,false);
                Add('TPV_DIA',ftString,2,false);
                Add('TPV_TIC',ftString,2,false);
                Add('TPV_DES1',ftString,36,false);
                Add('TPV_DES2',ftString,36,false);
                Add('TPV_DES3',ftString,36,false);
                Add('TPV_DES4',ftString,36,false);
                Add('TPV_DES5',ftString,36,false);
                Add('TPV_WIN',ftString,12,false);
                Add('TPV_HOR',ftString,5,false);
                Add('TPV_TEL',ftString,12,false);
                Add('TPV_TRA',ftstring,1,false);
                Add('TPV_PER',ftfloat,0,false);
                Add('TPV_OB',ftBoolean,0,false);
                IndexDefs.Clear;
	        IndexDefs.Add('TPV_DOC','TPV_DOC',[IxPrimary,ixUnique]);
                end;


                if (table1='T71ENCL')  then
                begin
    	        Add('TPV_DOC',ftInteger,0,false);
                Add('TPV_NUM',ftInteger,0,false);
                Add('TPV_FEC',ftDate,0,false);
                Add('TPV_ART',ftInteger,0,false);
                Add('TPV_DES',ftString,30,false);
    	        Add('TPV_CAN',ftfloat,0,false);
    	        Add('TPV_PRE',ftfloat,0,false);
    	        Add('TPV_IMP',ftfloat,0,false);
                Add('TPV_TAR',ftString,10,false);
    	        Add('TPV_CLI',ftInteger,0,false);
                Add('TPV_TIC',ftString,2,false);
                Add('TPV_HOR',ftString,5,false);
                Add('TPV_GRU',ftInteger,0,false);
                Add('TPV_TUR',ftInteger,0,false); 
                Add('TPV_TRA',ftstring,1,false);
                IndexDefs.Clear;
                IndexDefs.Add('TPV_DOC','TPV_DOC;TPV_NUM',[IxPrimary,ixUnique]);
                end;


               if (table1='T21LIN') or (table1='TPVTEMP') then
               begin
    	        Add('TPV_Z',ftInteger,0,false);
    	        Add('TPV_DOC',ftInteger,0,false);
                Add('TPV_NUM',ftInteger,0,false);
                Add('TPV_SER',ftString,10,false);
                Add('TPV_FEC',ftDate,0,false);
                Add('TPV_ART',ftInteger,0,false);
                Add('TPV_DES',ftString,30,false);
    	        Add('TPV_CAN',ftfloat,0,false);
    	        Add('TPV_PRE',ftfloat,0,false);
    	        Add('TPV_IMP',ftfloat,0,false);
    	        Add('TPV_CAI',ftInteger,0,false);
    	        Add('TPV_CLI',ftInteger,0,false);
    	        Add('TPV_HOR',ftString,5,false);
    	        Add('TPV_GRU',ftInteger,0,false);
                Add('TPV_GCAI',ftInteger,0,false);
                Add('TPV_TEN',ftString,1,false);
                Add('TPV_TERM',ftInteger,0,false);
                Add('TPV_MES',ftInteger,0,false);  //es la taula
                Add('TPV_TUR',ftInteger,0,false);  //per poder grabar el turno
                Add('TPV_TRA',ftstring,1,false);
                     if (table1='TPVTEMP') then
                     begin
                     Add('TPV_ANY',ftString,5,false);
                     Add('TPV_DES1',ftString,20,false);
                     Add('TPV_TAR',ftString,10,false);
                     Add('TPV_CAN1',ftfloat,0,false);
                     Add('TPV_PRE1',ftfloat,0,false);
                     Add('TPV_IMP1',ftfloat,0,false);
                     Add('TPV_REG',ftString,1,false);
                     Add('TPV_HOR1',fttime,0,false);
                     Add('TPV_NOM',ftString,30,false);
                     Add('TPV_DES2',ftString,80,false);
                     Add('TPV_DES3',ftString,80,false);
                     Add('TPV_DES4',ftString,80,false);
                    end;
                IndexDefs.Clear;
                   if table1='T21LIN' then
                   IndexDefs.Add('TPV_Z','TPV_Z;TPV_DOC;TPV_NUM',[IxPrimary,ixUnique]);
               end;


                if (table1='TMPHOR') then
                begin
    	        Add('TPV_CAN1',ftfloat,0,false);
    	        Add('TPV_CAN2',ftfloat,0,false);
    	        Add('TPV_CAN3',ftfloat,0,false);
    	        Add('TPV_CAN4',ftfloat,0,false);
    	        Add('TPV_CAN5',ftfloat,0,false);
    	        Add('TPV_CAN6',ftfloat,0,false);
    	        Add('TPV_CAN7',ftfloat,0,false);
    	        Add('TPV_IMP1',ftfloat,0,false);
    	        Add('TPV_IMP2',ftfloat,0,false);
    	        Add('TPV_IMP3',ftfloat,0,false);
    	        Add('TPV_IMP4',ftfloat,0,false);
    	        Add('TPV_IMP5',ftfloat,0,false);
    	        Add('TPV_IMP6',ftfloat,0,false);
    	        Add('TPV_IMP7',ftfloat,0,false);
                Add('TPV_IMP8',ftfloat,0,false);
    	        Add('TPV_IMP9',ftfloat,0,false);
    	        Add('TPV_IMP10',ftfloat,0,false);
    	        Add('TPV_IMP11',ftfloat,0,false);
    	        Add('TPV_IMP12',ftfloat,0,false);
    	        Add('TPV_HOR',ftString,5,false);
    	        Add('TPV_HORF',ftString,5,false);
    	        Add('TPV_GRU',ftInteger,0,false);
                Add('TPV_FEC',ftDate,0,false);
                Add('TPV_DOC',ftInteger,0,false);
                Add('TPV_TEN',ftString,3,false);
                Add('TPV_DES',ftString,30,false);
                Add('G_CLI',ftInteger,0,false);
                Add('G_NOMC',ftString,30,false);
                Add('G_HOR',ftString,5,false);
                Add('G_DES',ftString,20,false);
                Add('G_CAJ',ftInteger,0,false);
                Add('G_NOMJ',ftString,20,false);
    	        Add('G_TIP',ftInteger,0,false);
                Add('G_SAL',ftFloat,0,false);
                Add('G_PAG',ftString,1,false);
                Add('G_ANY',ftString,4,false);
                Add('G_HORE',fttime,0,false);
                Add('G_HORS',fttime,0,false);
                IndexDefs.Clear;
                end;


                if (table1='T72PED') or (table1='T72TRAS') then    // Pedido
                begin
                Add('LIN_FEC',ftDate,0,false);
                Add('LIN_VIA',ftString,1,false);
                Add('LIN_NUM',ftInteger,0,false);
                Add('LIN_FEC1',ftDate,0,false);
                Add('lin_art',ftInteger,0,false);
           	Add('lin_des',ftString,27,false);
               	Add('lin_can',ftFloat,0,false);
               	Add('lin_can1',ftFloat,0,false);
                Add('lin_SER',ftFloat,0,false);
                Add('LIN_ENV',ftString,2,false);
                Add('LIN_ALB',ftBoolean,0,false);
                Add('LIN_WIN',ftString,12,false);
                IndexDefs.Clear;
                  if (table1='T72PED') then
                  IndexDefs.Add('LIN_FEC','LIN_FEC;LIN_VIA;LIN_NUM',[IxPrimary,ixUnique]);
                end;


                if (table1='T73ALB') then   //Albarà Cabecera
                begin
    	        Add('TPV_DOC',ftInteger,0,false);
                Add('TPV_CLI',ftInteger,0,false);
                Add('TPV_FEC',ftDate,0,false);
                Add('TPV_NOM',ftString,25,false);
                Add('TPV_REF',ftString,25,false);
                Add('TPV_SER',ftboolean,0,false);
                Add('TPV_ENT',ftboolean,0,false);
                Add('TPV_REG',ftString,1,false);
                IndexDefs.Clear;
                IndexDefs.Add('TPV_DOC','TPV_DOC',[IxPrimary,ixUnique]);
                end;


                if (table1='T73ALBL') then  //Albarà linea
                begin
    	        Add('TPV_DOC',ftInteger,0,false);
       	        Add('TPV_NUM',ftInteger,0,false);
                Add('TPV_FEC',ftDate,0,false);
                Add('TPV_CLI',ftInteger,0,false);
                Add('TPV_ART',ftInteger,0,false);
           	Add('TPV_DES',ftString,27,false);
               	Add('TPV_CAN',ftFloat,0,false);
                Add('TPV_REG',ftString,1,false);
               	Add('TPV_CAN1',ftFloat,0,false);
               	Add('TPV_PRE1',ftFloat,0,false);
                IndexDefs.Clear;
                IndexDefs.Add('TPV_DOC','TPV_DOC;TPV_NUM',[ixPrimary]);
                end;


                if table1='T80ALM' then
                begin
                Add('TPV_ART',ftInteger,0,false);
                Add('TPV_DES',ftString,35,false);
        	Add('TPV_CAN',ftFloat,0,false);
        	IndexDefs.Clear;
                end;

                if (table1='T12TRAS') OR (table1='T12CLI') OR (table1='CLITPV') then
                begin
                if table1='CLITPV' then
                Add('cli_tie',ftInteger,0,false);
                Add('cli_cod',ftInteger,0,false);
                Add('cli_nom',ftString,30,false);
               	Add('cli_dom',ftString,30,false);
                Add('cli_cpo',ftString,5,false);
                Add('cli_pob',ftString,30,false);
                Add('cli_pro',ftString,20,false);
                Add('cli_nom1',ftString,30,false);
                Add('cli_dni',ftString,12,false);
                Add('cli_alta',ftDate,0,false);
                Add('cli_fecs',ftDate,0,false);
               	Add('cli_te1',ftString,12,false);
               	Add('cli_te2',ftString,12,false);
               	Add('cli_te3',ftString,12,false);
            	Add('cli_per',ftInteger,0,false);
                Add('cli_max',ftFloat,0,false);
	        Add('cli_dto',ftFloat,0,false);
                Add('cli_Ban',ftInteger,0,false);    //Codi Facturació Facwin
	      	Add('cli_prom',ftInteger,0,false);
                Add('cli_des1',ftString,10,false);
                Add('cli_des2',ftString,10,false);
                Add('cli_des3',ftString,10,false);
                Add('cli_ser',ftstring,1,false);    //Serie Facturació Facwin
                Add('cli_pvp',ftboolean,0,false);   //Revisar Precios Tarifa
                Add('cli_va1',ftDate,0,false);
                Add('cli_va2',ftDate,0,false);
                Add('cli_fecb',ftDate,0,false);
                IndexDefs.Clear;
                  if (table1='CLITPV') then
	          IndexDefs.Add('CLI_TIE','CLI_TIE;CLI_COD',[IxPrimary,ixUnique]);
                end;


                if (table1='GCENTRO') then
                begin
                Add('G_COD',ftInteger,0,false);
    	        Add('G_DES',ftString,25,false);
                Add('G_PRO',ftInteger,0,false);
                Add('G_DEP',ftInteger,0,false);
                Add('G_SEC',ftInteger,0,false);
                IndexDefs.Clear;
                end;


	        if (table1='ALMACEN') or (table1='GCONCE') or (table1='T15PANT') then
                begin
                Add('G_COD',ftInteger,0,false);
    	        Add('G_DES',ftString,30,false);
                IndexDefs.Clear;
                end;

                if table1='CLIGRU' then
                begin
                Add('G_GRU',ftInteger,0,false);
                Add('G_CLI',ftInteger,0,false);
       	        Add('G_DTO',ftString,2,false);
                IndexDefs.Clear;
                end;

                if table1='VEHICULO' then
                begin
                Add('G_COD',ftInteger,0,false);
                Add('G_MAT',ftString,12,false);
                Add('G_DES',ftString,25,false);
       	        Add('G_MAR',ftString,15,false);
       	        Add('G_KM',ftInteger,0,false);
                IndexDefs.Clear;
                end;

                if (table1='REPRES') OR (table1='REPARTE')
  	   	   or (table1='PROVEED') or (table1='BANCO') then
                begin
                Add('G_COD',ftInteger,0,false);
                Add('G_DES',ftString,30,false);
                Add('G_NOM',ftString,30,false);
               	Add('G_dom',ftString,30,false);
                Add('G_cpo',ftString,5,false);
                Add('G_pob',ftString,30,false);
                Add('G_pro',ftString,20,false);
                Add('G_dni',ftString,12,false);
                Add('G_PER',ftString,30,false);
               	Add('G_te1',ftString,12,false);
               	Add('G_te2',ftString,12,false);
               	Add('G_te3',ftString,12,false);
                Add('G_mail',ftString,50,false);
                Add('G_COM',ftFloat,0,false);
                Add('CLI_con',ftString,9,false);
                Add('G_REQ',ftBoolean,0,false);
    	        Add('cli_for',ftInteger,0,false);
	        Add('cli_pag1',ftString,2,false);
	        Add('cli_pag2',ftString,2,false);
                Add('cli_reb',ftBoolean,0,false);
	        Add('cli_dto',ftFloat,0,false);
		Add('G_par',ftString,9,false);
                Add('G_Ctd',ftString,9,false);
                Add('CLI_CEN',ftInteger,0,false);
                Add('G_MAT',ftBoolean,0,false);
		Add('G_VER',ftBoolean,0,false);

                  if (table1='PROVEED') then
                  begin
                  Add('G_OB',ftBoolean,0,false);
                  Add('G_AL',ftDate,0,false);
                  Add('G_BAJ',ftDate,0,false);
                  Add('G_IMPC',ftInteger,0,false);
              	  Add('G_IMPF',ftInteger,0,false);
            	  Add('G_IMPA',ftInteger,0,false);
                  Add('cli_Serie',ftString,1,false);
                  end;
	         	if table1='BANCO' then
	                begin
                	Add('G_BAN',ftString,5,false);
	                Add('G_TALO',ftInteger,0,false);
	                end;
                IndexDefs.Clear;
             	  if (table1='PROVEED') then
                  IndexDefs.Add('G_COD','G_COD',[IxPrimary,ixUnique]);
                end;


                if table1='FPAGO' then
                begin
                Add('G_COD',ftInteger,0,false);
                Add('G_DES',ftString,25,false);
                Add('G_V1',ftString,3,false);
                Add('G_V2',ftString,3,false);
       	        Add('G_V3',ftString,3,false);
       	        Add('G_V4',ftString,3,false);
                Add('G_P1',ftString,3,false);
                Add('G_P2',ftString,3,false);
       	        Add('G_P3',ftString,3,false);
       	        Add('G_P4',ftString,3,false);
		Add('G_BAN',ftString,9,false);
                IndexDefs.Clear;
                end;

   	        if table1='GSERIE' then
                begin
                Add('G_COD',ftstring,1,false);
    	        Add('G_DES',ftString,15,false);
    	        Add('G_IVA',ftBoolean,0,false);
                Add('G_ALB',ftInteger,0,false);
                Add('G_FAC',ftInteger,0,false);
                Add('G_ALBC',ftInteger,0,false);
                Add('G_FACC',ftInteger,0,false);
                Add('G_FC',ftInteger,0,false);
                Add('G_TAR',ftboolean,0,false);
                Add('G_NOMF',ftString,10,false);
                Add('G_PED',ftInteger,0,false);
                IndexDefs.Clear;
                end;


   	        if table1='PLANALB' then
                begin
                Add('G_COD',ftInteger,0,false);
    	        Add('G_DES',ftString,16,false);
                IndexDefs.Clear;
                end;

                if (table1='ARTPROV') then
                begin
                Add('art_cod',ftInteger,0,false);
                Add('ART_NUM',ftInteger,0,false);
                Add('art_prov',ftInteger,0,false);
                Add('art_en',ftFloat,0,false);
    	        Add('ART_DES',ftString,40,false);
                Add('art_cen',ftInteger,0,false);
            	Add('ART_CTA',ftString,9,false);
            	Add('ART_VA',ftString,9,false);
                Add('ART_IR',ftfloat,0,false);
                Add('ART_IRC',ftString,9,false);
                Add('art_cenv',ftFloat,0,false);
    	        Add('ART_FAB',ftString,20,false);  //NO SE USA
                Add('ART_CFAB',ftString,20,false);
                Add('ART_UC',ftFloat,0,false);
                Add('ART_UV',ftFloat,0,false);
                Add('ART_MU',ftBoolean,0,false);
                Add('ART_OB',ftBoolean,0,false);   //Article Obrador
                Add('ART_POB',ftInteger,0,false);  //Prov. Obrador
                Add('ART_CAN',ftFloat,0,false);    //Ultima Quan. venuda
                Add('ART_FEC',ftDate,0,false);     //Data
                Add('ART_PP',ftFloat,0,false);     //Import Punt Verd
                Add('ART_DTO',ftFloat,0,false);    //Dto article
                Add('ART_AL',ftDate,0,false);      //Data Alta Article
                Add('ART_AC',ftString,1,false);   //Article de baixa
                Add('ART_BAJ',ftDate,0,false);    //F.baja
                Add('ART_COS',ftFloat,0,false);   //Preu cost
                Add('ART_C1',ftBoolean,0,false);         // NO SE USA
                IndexDefs.Clear;
                IndexDefs.Add('ART_COD','ART_COD;ART_NUM;ART_PROV',[ixPrimary,ixUnique]);
		end;


                if (table1='ARTCLI') then
                begin
                Add('ART_COD',ftInteger,0,false);
                Add('ART_CLI',ftInteger,0,false);
                Add('ART_CEN',ftInteger,0,false);
            	Add('ART_CTA',ftString,9,false);
            	Add('ART_VA',ftString,9,false);
	        IndexDefs.Clear;
		end;

                if (table1='ARTNOMT') then
                begin
                Add('G_COD',ftInteger,0,false);
                Add('G_DES',ftString,25,false);
                Add('G_NUM',ftFloat,0,false);
	        IndexDefs.Clear;
		end;

                 if (table1='T11ARTN') then   //NOMS TARIFA TPV (es arxiu de traspas)
                begin
                Add('G_COD',ftInteger,0,false);
    	        Add('G_DES',ftString,25,false);
                Add('G_CLI',ftboolean,0,false);
                Add('G_TRA',ftboolean,0,false);
                Add('G_NUM',ftFloat,0,false);
                IndexDefs.Clear;
                end;


                if (table1='FORDES') then   { Despesses Fòrmula }
               	begin
               	Add('ART_COD',ftInteger,0,false);
    	        Add('ART_DES',ftString,40,false);
         	Add('PVC',ftFloat,0,false);
         	Add('dto',ftFloat,0,false);
               	Add('ART_BASE',ftBoolean,0,false);
    	        Add('ART_FIJO',ftBoolean,0,false);
       	        IndexDefs.Clear;
                end;

                if (table1='FORDOC') then    {Comptador Fórmula }
	        begin
                Add('FOR_NUM',ftFloat,0,false);
                Add('FOR_PRES',ftFloat,0,false);
       	        IndexDefs.Clear;
        	end;


                if (table1='FORCAB') then
                begin
                Add('for_cod',ftFloat,0,false);
                Add('for_des',ftString,40,false);
                Add('for_FEC',ftDate,0,false);
                Add('for_gru',ftInteger,0,false);
                Add('for_CANF',ftFloat,0,false);
                Add('for_TCAN',ftFloat,0,false);
                Add('for_TOT1',ftFloat,0,false);
                Add('for_TOT2',ftFloat,0,false);
                Add('for_TOT3',ftFloat,0,false);
                Add('for_PTS',ftFloat,0,false);
                Add('for_POR1',ftFloat,0,false);
                Add('for_POR2',ftFloat,0,false);
                Add('for_POR3',ftFloat,0,false);
                Add('FOR_tex1',ftString,50,false);
                Add('FOR_tex2',ftString,50,false);
                Add('FOR_tex3',ftString,50,false);
                Add('FOR_tex4',ftString,50,false);
		IndexDefs.Clear;
                IndexDefs.Add('FOR_COD','FOR_COD',[ixPrimary,ixUnique]);
                end;


                if (table1='FORLIN') then
                begin
                Add('LIN_FOR',ftFloat,0,false);
                Add('LIN_num',ftInteger,0,false);
                Add('LIN_FEC',ftDate,0,false);
                Add('LIN_gru',ftInteger,0,false);
                Add('LIN_ART',ftFloat,0,false);
                Add('LIN_DES',ftString,40,false);
                Add('LIN_PRE',ftFloat,0,false);
                Add('LIN_CAN',ftFloat,0,false);
                Add('LIN_IMP',ftFloat,0,false);
                Add('LIN_CAN2',ftFloat,0,false);
                Add('LIN_DTO',ftFloat,0,false);
                Add('LIN_CAR',ftString,1,false);
                Add('LIN_CANF',ftFloat,0,false);
		IndexDefs.Clear;
                IndexDefs.Add('LIN_FOR','LIN_FOR;LIN_NUM',[ixPrimary]);
                end;

                if (table1='ARTST') then
                begin
                Add('art_cod',ftInteger,0,false);
                Add('art_alm',ftInteger,0,false);
                Add('art_st',ftFloat,0,false);
                Add('art_mov',ftFloat,0,false);
                IndexDefs.Clear;
	 	end;

                if (table1='CONFREP') then
                begin
           	Add('G_DIA',ftInteger,0,false);
                Add('G_RUT',ftInteger,0,false);
       	        Add('G_VIA',ftString,1,false);
                Add('G_CLI',ftInteger,0,false);
                Add('G_DES',ftString,8,false);
                Add('G_NOM',ftString,15,false);
		 IndexDefs.Clear;
	 	end;

                if (table1='ARTICLES') then
                begin
                Add('art_cod',ftInteger,0,false);
                Add('art_codp',ftInteger,0,false);
                Add('art_des',ftString,27,false);
                Add('ART_gru',ftInteger,0,false);
               	Add('art_iva',ftSmallInt,0,false);
	        Add('art_alm',ftInteger,0,false);
       	        Add('art_prod',ftInteger,0,false);
	        Add('art_env',ftString,1,false);
	        Add('art_car',ftString,1,false);
	        Add('art_enc',ftString,1,false);
                Add('art_cos',ftFloat,0,false);
            	Add('art_bar',ftString,20,false);
            	Add('art_cta',ftString,9,false);
            	Add('art_tpv',ftInteger,0,false);
              	Add('art_St',ftBoolean,0,false);
	        Add('art_Std',ftBoolean,0,false);
              	Add('art_min',ftInteger,0,false);
               	Add('art_minp',ftInteger,0,false);
                Add('art_pcom',ftFloat,0,false);
              	Add('art_enva',ftInteger,0,false);
            	Add('art_imag',ftString,25,false); //No se usa en Facwin pero en el TPV es = F.baja
                Add('art_cenv',ftFloat,0,false);
              	Add('art_fab',ftBoolean,0,false);
            	Add('art_ctac',ftString,9,false);
                Add('Art_pf',ftfloat,0,false);
            	Add('art_ctai',ftString,9,false);    //fórmula
                Add('ART_tip',ftBoolean,0,false);
                Add('art_TIPC',ftBoolean,0,false);
            	Add('art_CA',ftString,9,false);
            	Add('art_VA',ftString,9,false);
                Add('art_cos1',ftFloat,0,false);
                Add('art_pcom1',ftFloat,0,false);
                Add('art_req',ftBoolean,0,false);
                Add('ART_CDIA',ftBoolean,0,false);
                Add('art_imp',ftInteger,0,false);   //imp. pedir artículo ??
                Add('art_codf',ftInteger,0,false);  //codi fabricació central
                Add('art_col',ftString,15,false);  //Compost caso Cubata Nº Atículos
                Add('ART_Tex',ftString,50,false);
              	Add('art_bmp',ftString,50,false);
                Add('art_TexE',ftboolean,0,false);   //comentari article enviat 0 no (no es operatiu des de el 12/06/08
             	Add('art_tie',ftboolean,0,false);
                Add('ART_pes',ftBoolean,0,false);
                Add('ART_pts',ftBoolean,0,false);
                Add('ART_unid',ftBoolean,0,false);  //unitat
               	Add('art_cfab',ftInteger,0,false);
                Add('art_mod',ftInteger,0,false);
                Add('ART_BAJ',ftDate,0,false);
                Add('ART_REG',ftString,50,false);
                Add('ART_DES1',ftString,50,false);
                Add('ART_DES2',ftString,50,false);
                Add('ART_DES3',ftString,50,false);
                Add('ART_DES4',ftString,50,false);
                Add('ART_PESN',ftfloat,0,false);
               	Add('ART_CAD',ftInteger,0,false);
                Add('ART_BL',ftInteger,0,false);
                Add('ART_BLC',ftInteger,0,false);   //es fórmula obrador
       		IndexDefs.Clear;
                IndexDefs.Add('','ART_COD',[ixPrimary,ixUnique]);
                    // ART_CTAI es el codi de la fórmula a formulació
                    // ART_PF ES EL PES A LA FITXA ARTICLE
                    // ART_CA = UME
                end;


                if table1='T11ART' then    //ARTICLES TPV (es arxiu  de traspas)
                begin
                Add('art_cod',ftInteger,0,false);
                Add('art_codp',ftInteger,0,false);
                Add('art_des',ftString,30,false);
                Add('ART_gru',ftInteger,0,false);   //Codi Equiv. Fabricació
                Add('ART_ven',ftInteger,0,false);
                Add('ART_cai',ftInteger,0,false);
               	Add('art_iva',ftSmallInt,0,false);
                Add('art_cos',ftFloat,0,false);     //Codi Blats
              	Add('art_St',ftBoolean,0,false);
              	Add('art_min',ftInteger,0,false);
            	Add('art_imag',ftString,50,false);
            	Add('art_col',ftString,15,false);   //Compuesto Nº Artículos libres
              	Add('art_pts',ftBoolean,0,false);
              	Add('art_pes',ftBoolean,0,false);
         	Add('art_conf',ftString,5,false);
            	Add('art_bar',ftString,16,false);
              	Add('art_dia',ftBoolean,0,false);
              	Add('art_imp',ftInteger,0,false);
                Add('art_Tex',ftString,50,false);
                Add('art_bmp',ftString,50,false);
                Add('art_bmpE',ftboolean,0,false);
                Add('art_TexE',ftboolean,0,false);
                Add('art_tie',ftboolean,0,false);
                Add('ART_BL',ftInteger,0,false);
                IndexDefs.Clear;
                IndexDefs.Add('','ART_COD',[ixPrimary,ixUnique]);
               end;


                if (table1='ARTPREU') then
                begin
                Add('ART_COD',ftInteger,0,false);
                Add('ART_TAR',ftInteger,0,false);
        	Add('pv1',ftFloat,0,false);
                Add('pv1s',ftfloat,0,false);
                Add('dto1',ftFloat,0,false);
              	Add('ben',ftFloat,0,false);
             	Add('pvi',ftFloat,0,false);
                Add('pvis',ftFloat,0,false);
               	Add('dif',ftFloat,0,false);
               	Add('BENT',ftFloat,0,false);
        	Add('pv2',ftFloat,0,false);
                Add('pv2s',ftfloat,0,false);
                Add('dto2',ftFloat,0,false);
        	Add('pv3',ftFloat,0,false);
                Add('pv3s',ftfloat,0,false);
                Add('dto3',ftFloat,0,false);
        	Add('pv4',ftFloat,0,false);
                Add('pv4s',ftfloat,0,false);
                Add('dto4',ftFloat,0,false);
                Add('pv5',ftFloat,0,false);
                Add('pv5s',ftfloat,0,false);
                Add('dto5',ftFloat,0,false);
        	Add('pv6',ftFloat,0,false);
                Add('pv6s',ftfloat,0,false);
                Add('dto6',ftFloat,0,false);
        	Add('pv7',ftFloat,0,false);
                Add('pv7s',ftfloat,0,false);
                Add('dto7',ftFloat,0,false);
        	Add('pv8',ftFloat,0,false);
                Add('pv8s',ftfloat,0,false);
                Add('dto8',ftFloat,0,false);
        	Add('pv9',ftFloat,0,false);   //no es fa servir
                Add('pv9s',ftfloat,0,false);  //no es fa servir
                Add('dto9',ftFloat,0,false);   //no es fa servir
                Add('ART_GRU',ftInteger,0,false);
                Add('ART_CAI',ftInteger,0,false);
        	IndexDefs.Clear;
                IndexDefs.Add('ART_COD','ART_COD;ART_TAR',[ixPrimary,ixUnique]);
		end;


                if (table1='ARTCONF') then    //Conf. Fecha cambio precios
                begin
                Add('ART_FEC1',ftDate,0,false);
                Add('ART_FEC1f',ftDate,0,false);
                Add('ART_FEC2',ftDate,0,false);
                Add('ART_FEC2f',ftDate,0,false);
                Add('ART_FEC3',ftDate,0,false);
                Add('ART_FEC3f',ftDate,0,false);
                Add('ART_FEC4',ftDate,0,false);
                Add('ART_FEC4f',ftDate,0,false);
                Add('ART_FEC5',ftDate,0,false);
                Add('ART_FEC5f',ftDate,0,false);
                Add('ART_FEC6',ftDate,0,false);
                Add('ART_FEC6f',ftDate,0,false);
                Add('ART_FEC7',ftDate,0,false);
                Add('ART_FEC7f',ftDate,0,false);
                Add('ART_FEC8',ftDate,0,false);
                Add('ART_FEC8f',ftDate,0,false);
        	IndexDefs.Clear;
		end;

                if (table1='T11TAR') then   //TARIFES TPV (es arxiu de traspas)
                begin
                Add('ART_COD',ftInteger,0,false);
                Add('ART_TAR',ftInteger,0,false);
        	Add('pv1',ftFloat,0,false);
                Add('pv1s',ftfloat,0,false);
                Add('dto1',ftFloat,0,false);
        	IndexDefs.Clear;
                IndexDefs.Add('ART_COD','ART_COD;ART_TAR',[ixPrimary,ixUnique]);
		end;

        
	      	if table1='CLIENTS' then
                begin
                Add('cli_cod',ftInteger,0,false);
    	        Add('cli_raz',ftString,30,false);
                Add('cli_nom',ftString,30,false);
               	Add('cli_dom',ftString,30,false);
                Add('cli_cpo',ftString,5,false);
                Add('cli_pob',ftString,30,false);
                Add('cli_pro',ftString,20,false);
                Add('cli_dni',ftString,12,false);
               	Add('cli_te1',ftString,12,false);
               	Add('cli_te2',ftString,12,false);
               	Add('cli_te3',ftString,12,false);
	        Add('cli_dto',ftFloat,0,false);
                Add('cli_req',ftBoolean,0,false);
       	        Add('cli_tar',ftInteger,0,false);
                Add('cli_cta',ftString,12,false);
               	Add('cli_fes',ftString,1,false);
    	        Add('cli_gru',ftInteger,0,false);
    	        Add('cli_gcli',ftInteger,0,false);
                Add('cli_Ban',ftInteger,0,false);
            	Add('cli_mon',ftInteger,0,false);  //Moneda no es fa servir
            	Add('cli_IMP',ftInteger,0,false);
            	Add('cli_IMPA',ftInteger,0,false);
            	Add('cli_IMPF',ftInteger,0,false);
            	Add('cli_IMPE',ftInteger,0,false);
                Add('cli_ncop',ftString,1,false);
	        Add('cli_ncop1',ftString,1,false);
	      	Add('cli_nce',ftString,1,false);
                Add('cli_inc',ftBoolean,0,false);
    	        Add('cli_for',ftInteger,0,false);
                Add('cli_cop',ftSmallInt,0,false);
                Add('cli_rut',ftInteger,0,false);
            	Add('cli_blan',ftInteger,0,false);
                Add('cli_alb',ftBoolean,0,false);
            	Add('cli_vai',ftString,5,false);
            	Add('cli_vaf',ftString,5,false);
                Add('cli_mail',ftString,50,false);
                Add('cli_web',ftString,25,false);
                Add('cli_con',ftString,9,false);
            	Add('cli_per',ftString,25,false);
                Add('cli_dtot',ftBoolean,0,false);
                Add('cli_dtog',ftBoolean,0,false);
                Add('cli_Rep',ftInteger,0,false);
	        Add('Cli_VEH',ftString,12,false);
                Add('cli_repr',ftInteger,0,false);
	        Add('cli_dc',ftString,2,false);
                Add('CLI_OFI',ftString,5,false);
            	Add('cli_Ia2',ftInteger,0,false);
	        Add('cli_pag1',ftString,2,false);
	        Add('cli_pag2',ftString,2,false);
                Add('cli_reb',ftBoolean,0,false);
                Add('G_Ctd',ftString,9,false);
                Add('cli_cen',ftInteger,0,false);
                Add('cli_IALB',ftBoolean,0,false);
                Add('CLI_VEN',ftInteger,0,false);
                Add('CLI_IMPR',ftInteger,0,false);
                Add('CLI_NCOPR',ftString,1,false);
                Add('cli_albc',ftBoolean,0,false);
                Add('cli_al',ftDate,0,false);
                Add('cli_baj',ftDate,0,false);
                Add('cli_esp',ftInteger,0,false);
                Add('cli_any',ftInteger,0,false);
                Add('cli_any1',ftInteger,0,false);
                Add('CLI_OB',ftBoolean,0,false);
	        Add('cli_Serie',ftString,1,false);
                IndexDefs.Clear;
	        IndexDefs.Add('CLI_COD','CLI_COD',[IxPrimary,ixUnique]);
                end;

        	       if table1='CLIPLAN' then
 	               begin
                       Add('Plantilla',ftString,1,false);
                       Add('Serie',ftString,1,false);
                       Add('ALB1',ftInteger,0,False);
                       Add('ALB2',ftInteger,0,false);
                       Add('ALB3',ftInteger,0,false);
                       Add('ALB4',ftInteger,0,false);
                       Add('ALB5',ftInteger,0,false);
                       Add('ALB6',ftInteger,0,false);
                       Add('ALB7',ftInteger,0,false);
                       Add('ALB8',ftInteger,0,false);
                       Add('ALB9',ftInteger,0,false);
                       Add('Cliente',ftInteger,0,false);
                       IndexDefs.Clear;
                       end;

   	      	if (table1='ALBCAB')  or (table1='FACCABC') or (table1='ALBMC')
                 or (table1='FACMC') or (table1='ALBMPED') then
                begin
                Add('ALB_CLAVE',ftString,12,false);
	        Add('alb_num',ftInteger,0,false);
	        Add('alb_Serie',ftString,1,false);
                Add('alb_cli',ftInteger,0,false);
                Add('ALB_FEC',ftDate,0,false);
                Add('alb_pts',ftFloat,0,false);
                Add('ALB_MON',ftInteger,0,false);
                Add('alb_tip',ftString,1,false);
       	        Add('ALB_VIA',ftString,1,false);
       	        Add('alb_ref',ftString,40,false);
                Add('ALB_ABO',ftDate,0,false);
                Add('alb_rep',ftInteger,0,false);
               	Add('alb_com',ftInteger,0,false);
              	Add('alb_cdt',ftFloat,0,false);
                Add('alb_RUTA',ftInteger,0,false);
	        Add('alb_VEH',ftString,12,false);
	        Add('alb_PAGO',ftInteger,0,false);
                Add('alb_dto',ftFloat,0,false);
                Add('alb_fact',ftSTring,12,false);
                Add('alb_bru1',ftFloat,0,false);
	        Add('alb_bru2',ftFloat,0,false);
                Add('alb_bru3',ftFloat,0,false);
                Add('alb_bim1',ftFloat,0,false);
	        Add('alb_bim2',ftFloat,0,false);
	        Add('alb_bim3',ftFloat,0,false);
	       	Add('alb_iva1',ftFloat,0,false);
	        Add('alb_iva2',ftFloat,0,false);
	        Add('alb_iva3',ftFloat,0,false);
	        Add('alb_req1',ftFloat,0,false);
	       	Add('alb_req2',ftFloat,0,false);
	       	Add('alb_req3',ftFloat,0,false);
                Add('alb_des',ftFloat,0,false);
                Add('alb_tiva1',ftFloat,0,false);
	        Add('alb_tiva2',ftFloat,0,false);
		Add('alb_tiva3',ftFloat,0,false);
		Add('alb_treq1',ftFloat,0,false);
	    	Add('alb_treq2',ftFloat,0,false);
		Add('alb_treq3',ftFloat,0,false);
                Add('alb_blan',ftInteger,0,false);
              	Add('alb_pts2',ftFloat,0,false);
                Add('ALB_ST',ftString,1,false);
	        Add('alb_des2',ftFloat,0,false);
                Add('alb_bru12',ftFloat,0,false);
                Add('ALB_CONT',ftString,1,false);
	        Add('ALB_Pag',ftBoolean,0,false);
	        Add('ALB_Re',ftBoolean,0,false);
                Add('ALB_CTA',ftString,10,false);
                Add('ALB_FECF',ftDate,0,false);
                Add('alb_cen',ftInteger,0,false);
               if (table1='ALBMC') or (table1='ALBMPED') then
               Add('ALB_EN',ftString,40,false); //Entrega

                   IndexDefs.Clear;
                   IndexDefs.Add('ALB_CLAVE','ALB_CLAVE',[ixPrimary,ixUnique]);

                // Als albarans venda ALB_CEN es   
               //A les fres. es ALB_CEN es centre cost i als alb./pedido es FABRICANT
                  { ALB_MON  a partir del 12/03 es farà servir
                       als albarans de compra per grabar la botiga }
                  {  ALB_ST -- ES FA SERVIR PER SI S'HA FET PREVISIO O NO A LES FRES }
             end;


       	      	if (table1='FACREC') OR (table1='FACREM') then
                begin
	        Add('ALB_CLAVEF',ftString,12,false);
                Add('ALB_ANY',ftInteger,0,false);
    		Add('alb_num',ftInteger,0,false);
                Add('ALB_CLAVE',ftString,12,false);
                Add('alb_cli',ftInteger,0,false);
                Add('ALB_FEC',ftDate,0,false);
                Add('ALB_FECF',ftDate,0,false);
                Add('alb_pts',ftFloat,0,false);
		Add('alb_FACT',ftInteger,0,false);
	        Add('ALB_SERIE',ftString,1,false);
                Add('alb_rem',ftInteger,0,false);
	        Add('ALB_PTSF',ftFloat,0,false);
                Add('ALB_EST',ftString,1,false);
                Add('ALB_CONT',ftString,1,false);
                Add('ALB_CTA',ftString,10,false);
                Add('ALB_CTAB',ftString,10,false);
                Add('ALB_FACP',ftString,12,false);
	        Add('ALB_ANYT',ftInteger,0,false);
                IndexDefs.Clear;
                IndexDefs.Add('ALB_CLAVEF','ALB_CLAVEF;ALB_ANY;ALB_NUM',[ixPrimary,ixUnique]);
	        end;

   	      	if (table1='ALBLIN') or (table1='FACLIN') then
                begin
                Add('LIN_CLAVE',ftString,12,false);
    	        Add('lin_num',ftInteger,0,false);
                Add('LIN_SERIE',ftString,1,false);
                Add('lin_doc',ftInteger,0,false);
                Add('lin_art',ftInteger,0,false);
           	Add('lin_des',ftString,35,false);
               	Add('lin_can',ftFloat,0,false);
               	Add('lin_can1',ftFloat,0,false);
               	Add('lin_can2',ftFloat,0,false);
                Add('lin_dev',ftFloat,0,false);
                Add('lin_dev1',ftFloat,0,false);
                Add('lin_dev2',ftFloat,0,false);
                Add('lin_pre',ftFloat,0,false);
        	Add('lin_iva',ftFloat,0,false);
           	Add('lin_dto',ftFloat,0,false);
               	Add('lin_imp',ftFloat,0,false);
                Add('lin_tex',ftInteger,0,false);
                Add('lin_fec',ftDate,0,false);
       	        Add('lin_cli',ftInteger,0,false);
                Add('lin_gru1',ftInteger,0,false);
    	        Add('LIN_VIA',ftString,1,false);
    	        Add('LIN_RUT',ftInteger,0,false);
                Add('lin_Abo',ftDate,0,false);
           	Add('lin_artp',ftInteger,0,false);
           	Add('LIN_ALM',ftInteger,0,false);
                Add('LIN_CAR',ftString,1,false);
                Add('LIN_ENV',ftString,1,false);
                Add('LIN_ENC',ftString,1,false);
               	Add('LIN_IMP1',ftFloat,0,false);
               	Add('LIN_IMP2',ftFloat,0,false);
		Add('LIN_VEH',ftString,12,false);
                Add('LIN_FAB',ftString,1,false);
                Add('LIN_ST',ftBoolean,0,false);
                Add('lin_en1',ftFloat,0,false);
               	Add('LIN_UNI',ftFloat,0,false);
               	Add('LIN_UNI1',ftFloat,0,false);
               	Add('LIN_UNI2',ftFloat,0,false);
    	        Add('LIN_NUMC',ftInteger,0,false);
    	        Add('LIN_CFAB',ftInteger,0,false);
    	        Add('LIN_MOD',ftInteger,0,false);
                Add('LIN_LOT',ftString,25,false);    //LOTE
                IndexDefs.Clear;
                IndexDefs.Add('LIN_CLAVE','LIN_CLAVE;LIN_NUM',[ixPrimary]);
                end;


                if (table1='LOTES') then
                begin
                Add('LIN_CLAVE',ftString,12,false);
                Add('lin_num',ftInteger,0,false);
    	        Add('LIN_NL',ftInteger,0,false);
                Add('LIN_ART',ftInteger,0,false);
             	Add('LIN_DES',ftString,35,false);
              	Add('LIN_UNI',ftFloat,0,false);
                Add('LIN_ENV',ftFloat,0,false);
               	Add('lin_can',ftFloat,0,false);
                Add('lin_fec',ftDate,0,false);
               	Add('LIN_VER',ftString,10,false);
             	Add('LIN_LOT',ftString,35,false);
               	Add('LIN_TEM',ftFloat,0,false);
                Add('LIN_CLAVE1',ftString,10,false);
                IndexDefs.Clear;
                IndexDefs.Add('LIN_CLAVE','LIN_CLAVE;LIN_NUM',[ixPrimary]);
                end;


                if (table1='MATERIA') then
                begin
                Add('LIN_ART',ftInteger,0,false);
               	Add('LIN_NL',ftFloat,0,false);
                Add('LIN_CLAVE',ftString,12,false);
                Add('LIN_NUM',ftInteger,0,false);
             	Add('LIN_DES',ftString,40,false);
              	Add('LIN_UNI',ftFloat,0,false);
                Add('LIN_ENV',ftFloat,0,false);
               	Add('lin_can',ftFloat,0,false);
                Add('lin_fec',ftDate,0,false);
                Add('LIN_act',ftboolean,0,false);
               	Add('LIN_ST',ftFloat,0,false);
                IndexDefs.Clear;
                IndexDefs.Add('LIN_ART','LIN_ART;LIN_NL',[ixPrimary]);
                end;


                if (table1='GTIPOIMP') then
                begin
       	        Add('G_COD',ftInteger,0,false);
                Add('G_IMP',ftInteger,0,false);
                Add('G_NOM',ftString,50,false);
   	        Add('EM_LET',ftString,50,false);
   	        Add('EM_SIZE',ftString,2,false);
                IndexDefs.Clear;
                end;

                if  (table1='TERMINAL') then
                begin
    	        Add('EM_TER',ftInteger,0,false);
           	Add('EM_DES',ftString,20,false);
   	        Add('EM_ANY',ftString,5,false);
   	        Add('EM_EMP',ftString,4,false);
                Add('EM_AC',ftBoolean,0,false);
                Add('EM_PAN',ftInteger,0,false);
                Add('EM_BAL',ftInteger,0,false);
                Add('EM_PORT',ftInteger,0,false);
                Add('EM_PROV',ftInteger,0,false);
                Add('EM_SER',ftString,1,false);
                Add('EM_SER1',ftString,1,false);
                IndexDefs.Clear;
                end;

                if  (table1='AVISO') then
                begin
    	        Add('lin_num',ftInteger,0,false);
           	Add('lin_des',ftString,60,false);
                Add('lin_fec',ftDate,0,false);
		Add('lin_fecA',ftDate,0,false);
           	Add('lin_COM1',ftString,60,false);
           	Add('lin_COM2',ftString,60,false);
                Add('lin_fok',ftDate,0,false);
               	Add('LIN_FIN',ftBoolean,0,false);
        	Add('LIN_USU',ftBoolean,0,false);
                Add('LIN_US',ftInteger,0,false);
                IndexDefs.Clear;
                end;


                if  (table1='AVISOG') then   //Grup telefon
                begin
                Add('G_COD',ftInteger,0,false);
                Add('G_DES',ftString,25,false);
                IndexDefs.Clear;
                end;


                if  (table1='AVISOT') then    //Listín telefono
                begin
                Add('G_COD',ftInteger,0,false);
                Add('G_NOM',ftString,40,false);
                Add('G_TIP',ftInteger,0,false);
               	Add('G_te1',ftString,30,false);
                Add('G_TEX',ftString,70,false);
                Add('G_CLI',ftInteger,0,false);
                IndexDefs.Clear;
                end;



           { UNION PANADERA
             	if  (table1='ALBPLANL') or (table1='ELABORA')
                   or (table1='TMPELAB')  then
                begin			// Plantilla Elab./ Hoja Elab./Temporal
                Add('LIN_DOC',ftInteger,0,false);
    	        Add('LIN_NUM',ftInteger,0,false);
                Add('LIN_CLI',ftInteger,0,false);
    	        Add('LIN_SERIE',ftString,1,false);
    	        Add('LIN_VIA',ftString,1,false);
    	        Add('LIN_ALB',ftInteger,0,false);
                Add('LIN_FEC',ftDate,0,false);
              	    for l:=1 to 36 do
	       	    Add('LIN_C'+Inttostr(l),ftFloat,0,false);
                IndexDefs.Clear;
                    if (table1<>'TMPELAB') then
                    IndexDefs.Add('LIN_DOC','LIN_DOC;LIN_NUM',[ixPrimary]);
                end;
               }


                if  table1='CARGOS' then
                begin
                Add('LIN_CLAVE',ftString,12,false);
    	        Add('lin_num',ftInteger,0,false);
                Add('LIN_SERIE',ftString,1,false);
                Add('lin_doc',ftInteger,0,false);
                Add('lin_art',ftInteger,0,false);
                Add('lin_fec',ftDate,0,false);
       	        Add('lin_cli',ftInteger,0,false);
               	Add('lin_can',ftFloat,0,false);
                Add('lin_pre',ftFloat,0,false);
               	Add('lin_imp',ftFloat,0,false);
           	Add('lin_des',ftString,27,false);
           	Add('lin_tit',ftString,70,false);
           	Add('lin_des1',ftString,70,false);
           	Add('lin_des2',ftString,70,false);
           	Add('lin_des3',ftString,70,false);
                IndexDefs.Clear;
                IndexDefs.Add('LIN_CLAVE','LIN_CLAVE;LIN_NUM',[ixPrimary]);
                end;


       	      	if  (table1='ALBML') or (table1='ALBMLP') or (table1='FACML') then
                begin
                Add('LIN_CLAVE',ftString,12,false);
                Add('lin_num',ftSmallInt,0,false);
                Add('LIN_SERIE',ftString,1,false);
                Add('lin_doc',ftInteger,0,false);
                Add('lin_art',ftInteger,0,false);
           	Add('lin_des',ftString,40,false);
                Add('lin_uni',ftFloat,0,false);
                Add('lin_env',ftFloat,0,false);
               	Add('lin_can',ftFloat,0,false);
              	 {lin dev no quitarla ni usarla}
               	Add('lin_dev',ftFloat,0,false);
                Add('lin_pre',ftFloat,0,false);
        	Add('lin_iva',ftFloat,0,false);
           	Add('lin_dto',ftFloat,0,false);
               	Add('lin_imp',ftFloat,0,false);
                Add('lin_fec',ftDate,0,false);
       	        Add('lin_cli',ftInteger,0,false);
                Add('lin_gru1',ftInteger,0,false);
                Add('lin_artp',ftInteger,0,false);
                Add('LIN_ALM',ftInteger,0,false);
                Add('LIN_FAB',ftString,1,false);
               	Add('LIN_IMP2',ftFloat,0,false);
                Add('LIN_CEN',ftInteger,0,false);
                Add('LIN_NUMC',ftInteger,0,false);
       	        Add('lin_ten',ftInteger,0,false);
               	Add('LIN_PV',ftFloat,0,false);
              	Add('LIN_PVT',ftFloat,0,false);
                Add('LIN_FB',ftInteger,0,false);
                Add('LIN_DIS',ftInteger,0,false);
                Add('LIN_C1',ftInteger,0,false);
                IndexDefs.Clear;
	        IndexDefs.Add('LIN_CLAVE','LIN_CLAVE;LIN_NUM',[ixPrimary]);
                end;


                if (table1='ALBMI') then        {Incidencies Compres}
                begin
                Add('LIN_CLAVE',ftString,12,false);
                Add('LIN_FEC',ftDate,0,false);
                Add('LIN_ART',ftInteger,0,false);
               	Add('LIN_CAN',ftFloat,0,false);
               	Add('LIN_IN',ftString,10,false);
                IndexDefs.Clear;
                end;

                if  (table1='ALBPAG') then     //cobros Albaranes
                begin
                Add('lin_fec',ftDate,0,false);
       	        Add('lin_cli',ftInteger,0,false);
                Add('LIN_SERIE',ftString,1,false);
                Add('LIN_CLAVE',ftString,12,false);
                Add('lin_doc',ftInteger,0,false);
    	        Add('lin_num',ftSmallInt,0,false);
           	Add('lin_con',ftString,30,false);
               	Add('lin_can',ftFloat,0,false);
               	Add('lin_can1',ftFloat,0,false);
               	Add('lin_tot',ftFloat,0,false);
                Add('lin_sal',ftFloat,0,false);
                Add('lin_rep',ftInteger,0,false);
                IndexDefs.Clear;
                end;

               { UNION PANADERA
                if (table1='ALBPLAN') or (table1='ELABCAB')  then
                begin
	        Add('LIN_DOC',ftInteger,0,false);
	        Add('ALB_TIT',ftString,20,false);
                Add('ALB_FEC',ftDate,0,false);
                Add('ALB_PLAN',ftInteger,0,false);
                Add('ALB_ALB',ftBoolean,0,false);
       		      if (table1='ALBPLAN') then
	              begin                      // Plantilla
		         for l:=1 to 36 do
	       	         Add('ALB_A'+Inttostr(l),ftInteger,0,false);
		         for l:=1 to 36 do
		         Add('ALB_D'+Inttostr(l),ftString,4,false);
                      end
	              else			  // Hoja
        	      Add('ALB_TALB',ftString,1,false);
               IndexDefs.Clear;
               IndexDefs.Add('LIN_DOC','LIN_DOC',[ixPrimary,ixUnique]);
               end;
               }


                if (table1='SALDOS') then
                begin
                Add('G_CLAVE',ftString,10,false);
                Add('G_Cod',ftString,12,false);
                Add('G_SERIE',ftString,1,false);
                Add('lin_DEB',ftFloat,0,false);
     	        Add('lin_HAB',ftFloat,0,false);
     	        Add('lin_SAL',ftFloat,0,false);
    	        Add('lin_deb1',ftFloat,0,false);
    	        Add('lin_deb2',ftFloat,0,false);
    	        Add('lin_deb3',ftFloat,0,false);
    	        Add('lin_deb4',ftFloat,0,false);
    	        Add('lin_deb5',ftFloat,0,false);
    	        Add('lin_deb6',ftFloat,0,false);
    	        Add('lin_deb7',ftFloat,0,false);
    	        Add('lin_deb8',ftFloat,0,false);
    	        Add('lin_deb9',ftFloat,0,false);
    	        Add('lin_deb10',ftFloat,0,false);
    	        Add('lin_deb11',ftFloat,0,false);
    	        Add('lin_deb12',ftFloat,0,false);
    	        Add('lin_hab1',ftFloat,0,false);
    	        Add('lin_hab2',ftFloat,0,false);
    	        Add('lin_hab3',ftFloat,0,false);
    	        Add('lin_hab4',ftFloat,0,false);
    	        Add('lin_hab5',ftFloat,0,false);
    	        Add('lin_hab6',ftFloat,0,false);
    	        Add('lin_hab7',ftFloat,0,false);
    	        Add('lin_hab8',ftFloat,0,false);
    	        Add('lin_hab9',ftFloat,0,false);
    	        Add('lin_hab10',ftFloat,0,false);
    	        Add('lin_hab11',ftFloat,0,false);
    	        Add('lin_hab12',ftFloat,0,false);
    	        Add('lin_pre1',ftFloat,0,false);
    	        Add('lin_pre2',ftFloat,0,false);
    	        Add('lin_pre3',ftFloat,0,false);
    	        Add('lin_pre4',ftFloat,0,false);
    	        Add('lin_pre5',ftFloat,0,false);
    	        Add('lin_pre6',ftFloat,0,false);
    	        Add('lin_pre7',ftFloat,0,false);
    	        Add('lin_pre8',ftFloat,0,false);
    	        Add('lin_pre9',ftFloat,0,false);
    	        Add('lin_pre10',ftFloat,0,false);
    	        Add('lin_pre11',ftFloat,0,false);
    	        Add('lin_pre12',ftFloat,0,false);
                IndexDefs.Clear;
                IndexDefs.Add('','G_CLAVE',[ixPrimary,ixUnique]);
                end;

                if (table1='PREDE') then
                begin
	        Add('G_COD',ftInteger,0,false);
  	        Add('G_DES',ftString,25,false);
		Add('G_TIP',ftInteger,0,false);
                IndexDefs.Clear;
                IndexDefs.Add('','G_COD',[ixPrimary,ixUnique]);
                end;

                if (table1='DIARIO') or (table1='PREDELIN')
                     or	(table1='TRASAPUN') then
                begin             // OJO NO tocar el orden de los campos
                Add('LIN_CLAVE',ftString,12,false);
	        Add('LIN_NUM',ftInteger,0,false);
	        Add('LIN_DOC',ftInteger,0,false);
	        Add('LIN_SER',ftString,1,false);
                Add('LIN_FEC',ftDate,0,false);
                Add('LIN_CTA',ftString,10,false);
     	        Add('LIN_DES',ftString,30,false);
                Add('LIN_DEB',ftFloat,0,false);
     	        Add('LIN_HAB',ftFloat,0,false);
                Add('LIN_PAR',ftString,10,false);
	        Add('LIN_TIP',ftInteger,0,false);
       	        Add('LIN_SERF',ftString,1,false);
	        Add('LIN_FRA',ftInteger,0,false);
     	        Add('LIN_IMP',ftFloat,0,false);
     	        Add('LIN_IVA',ftFloat,0,false);
     	        Add('LIN_REQ',ftFloat,0,false);
		Add('LIN_TOTR',ftFloat,0,false);
     	        Add('LIN_TOTF',ftFloat,0,false);
	        Add('LIN_PRO',ftInteger,0,false);
	        Add('LIN_DEP',ftInteger,0,false);
	        Add('LIN_SEC',ftInteger,0,false);
	        Add('LIN_GRU',ftInteger,0,false);
     	        Add('LIN_FOR',ftString,25,false);
                Add('LIN_CEN',ftInteger,0,false);
                Add('LIN_TRAS',ftString,20,false);
               	Add('LIN_SAL',ftFloat,0,false);
                Add('LIN_FECF',ftDate,0,false);
	        Add('LIN_FULL',ftInteger,0,false);
                IndexDefs.Clear;
                   if (table1<>'TRASAPUN') then
                   IndexDefs.Add('LIN_CLAVE','LIN_CLAVE;LIN_NUM',[ixPrimary])
                end;


                if (table1='ALBTMP') then
                begin
                Add('lin_doc',ftInteger,0,false);
    	        Add('lin_tot4',ftFloat,0,false);
                Add('lin_art',ftInteger,0,false);
                Add('lin_des',ftString,40,false);
                Add('lin_des1',ftString,30,false);
               	Add('lin_can',ftFloat,0,false);
                Add('lin_dev',ftFloat,0,false);
               	Add('lin_can2',ftFloat,0,false);
                Add('lin_dev2',ftFloat,0,false);
                Add('lin_pre',ftFloat,0,false);
                Add('lin_iva',ftFloat,0,false);
                Add('lin_dto',ftfloat,0,false);
              	Add('lin_imp',ftFloat,0,false);
	        Add('lin_tot1',ftFloat,0,false);
                Add('lin_fec',ftDate,0,false);
       	        Add('lin_cli',ftInteger,0,false);
               	Add('lin_tot2',ftFloat,0,false);
                Add('lin_gru1',ftInteger,0,false);
                Add('lin_tot3',ftFloat,0,false);
                Add('lin_artp',ftInteger,0,false);
       	        Add('LIN_CLAVE',ftString,12,false);
	        Add('lin_des2',ftString,25,false);
                Add('lin_raz',ftString,35,false);
       	        Add('ALB_VIA',ftString,1,false);
                Add('lin_numc',ftInteger,0,false);
               	Add('LIN_UNI',ftFloat,0,false);
               	Add('LIN_UNI1',ftFloat,0,false);
               	Add('LIN_UNI2',ftFloat,0,false);
		Add('LIN_EN1',ftFloat,0,false);
                Add('LIN_CAR',ftString,1,false);
                IndexDefs.Clear;
                end;


                if (table1='SUBCTA') Then
                begin
                Add('G_Cod',ftString,12,false);
                Add('G_DES',ftString,30,false);
                Add('G_nom',ftString,30,false);
           	Add('G_dni',ftString,12,false);
               	Add('G_dom',ftString,30,false);
                Add('G_pob',ftString,30,false);
        	Add('G_pro',ftString,20,false);
                Add('G_cpo',ftString,6,false);
                IndexDefs.Clear;
                IndexDefs.Add('','G_COD',[ixPrimary,ixUnique]);
                end;


                if (table1='SUBDIARI') Then
                begin
                Add('G_COD',ftInteger,0,false);
                Add('G_CTA',ftString,9,false);
                Add('G_DES',ftString,25,false);
	        Add('G_NUM',ftInteger,0,false);
                IndexDefs.Clear;
                end;
            end;
                CreateTable;

                   if (table1='FORCON') or (table1='ARTCONF') then
                   begin
                   Open;
                   Append;
                   Post;
   	           end;

                    if (table1='FPAGO') or (table1='PLANALB') then
                    begin
                    Open;
                    insert;
                    fields[0].value:=1;
        		 	if table1='FPAGO' then  //crea forma pago contado
                                begin
		         	fields[1].value:='AL CONTADO';
		 	        fieldbyname('G_P1').AsString:='100';
        		 	fieldbyname('G_V1').AsString:='0';
                                end
        	                else
		 	        fields[1].value:='LUNES';
                    Post;
                    end;

            end;
        end;
    end;



procedure Tbases.Revisar(var Table:TTable);
var
  i:integer;
  ListArt:TStringList;
  path,nom_db:string;
  camp:tfield;
begin
   if (uppercase(Table.name)='EMPRESA') or (uppercase(Table.name)='AVISO')
      or (uppercase(Table.name)='TERMINAL') then
   nom_db:=Table.name
   else
   nom_db:=copy(Table.Tablename,1,pos('.',Table.Tablename)-1);

path:=path_treball;

   if uppercase(Table.DatabaseName)='FACEMP' then
   path:=unitat+'\facwin\'+emp_act;

   if uppercase(Table.DatabaseName)='CENTRAL' then
   path:=unitat+'\facwin\'+emp_act+'\central\'+tie_act+'\'+any_Act;

       	deletefile(path+'\'+nom_db+'.PX');
 try
  Bases.CreaStruc(Table,Table.Tablename,False,nom_db);

            with TaulaOrigen do
            begin
          	Close;
                DataBaseName:=Table.DatabaseName;
	        TableName :=Table.tablename;
    	        TableType := ttParadox;
                IndexFieldNames:='';
                Open;
           end;
        	ListArt:=TStringlist.Create;

	    for i:=0 to Table.FieldCount-1 do
    	    begin
            camp:=TaulaOrigen.findfield(table.fields[i].fieldname);
            begin
	            if (camp<>nil) then
    	        	if not((camp.DataType=ftString) and (table.fields[i].DataType<>ftString)) then
		        listart.add(table.fields[i].fieldname);
                    end;
	    end;
            TaulaDesti.DataBaseName:=Table.DatabaseName;
            CreaStruc(TaulaDesti,'copia.db',True,nom_db);

               TaulaOrigen.IndexFieldNames:='';
               TaulaDesti.IndexFieldNames:='';

          	    with batchmove1 do
         	    begin
       			Mappings.Clear;
	        	Mappings.Assign(ListArt);
		        Execute;
    		    end;
   	    Tauladesti.close;
   	    Taulaorigen.close;

	       if (uppercase(Table.name)='EMPRESA') or (uppercase(Table.name)='AVISO')
                 or (uppercase(Table.name)='TERMINAL') then
               begin
               deletefile(Table.Tablename);
               Tauladesti.renametable(Table.Tablename);
               end
               else
               begin
               deletefile(path+'\'+Table.Tablename);
               Tauladesti.renametable(path+'\'+Table.Tablename);
               end;
       	    Listart.free;

                if (uppercase(Table.name)<>'EMPRESA') and (uppercase(Table.name)<>'AVISO')
                   and (uppercase(Table.name)<>'TERMINAL') then
                RegenIndex('',path+'\'+Table.Tablename);
     Table.Open;
except
   on E:Exception do
   Missatge(E.Message+ ' '+Ms(231)+' '+uppercase(nom_db),Ms(105),application,mb_ok+ mb_iconexclamation);
end;
end;




procedure TBases.Establecerconfi(Param: string; Value: string);
var
   hCfg: hDBICfg;
   Config: SYSConfig;
   Path, Option: string;
   ParamCount, I: word;
   pFields, pFld: pFLDDesc;
   pRecBuf, pRec, pTmpRec: pBYTE;
   Found, SelfInitialized: boolean;
   rslt: DBIResult;
 begin
   {$Ifdef WIN32}
   hCfg := nil; pFld := nil; pRec := nil; Found := False; SelfInitialized :=
False;
   try
     if Pos(';', Param) = 0 then
       raise EDatabaseError.Create('parámetro invalido');
     Path := Copy(Param, 0, Pos(';', Param) - 1);
     Option := Copy(Param, Pos(';', Param) + 1, Length(Param) - Pos(';',
Param));
     rslt := DbiGetSysConfig(Config);
     if rslt <> DBIERR_NONE then
     begin
       if rslt = DBIERR_NOTINITIALIZED  then
       begin
         SelfInitialized := True;
         DbiInit(nil);
         Check(DbiGetSysConfig(Config));
       end
       else
         Check(rslt);
     end;
     Check(DbiOpenConfigFile(Config.szIniFile, FALSE, hCfg));
     Check(DbiCfgGetRecord(hCfg, PChar(Path), ParamCount, nil, nil));
     pFields := AllocMem(ParamCount * sizeof(FLDDesc));
     pFld := pFields;
     pRecBuf := AllocMem(10000);
     pRec := pRecBuf;
     Check(DbiCfgGetRecord(hCfg, PChar(Path), ParamCount, pFields, pRecBuf));
     for I := 0 to ParamCount - 1 do
     begin
       if pFields^.szName = Option then
       begin
        pTmpRec:= pRecBuf;
        OldNetDir:= StrPas(PChar(pTmpRec));
             StrPCopy(PChar(pRecBuf), Value);
        Check(DbiCfgModifyRecord(hCfg,  PChar(Path), ParamCount, pFld, pRec));
        Found := True;
       end;
       Inc(pFields);
       Inc(pRecBuf, 128);
     end;
     if Found = False then
       raise EDatabaseError.Create(Param + ' entrada no encontrada en fichero de configuración');
   finally
     if pFld <> nil then
       FreeMem(pFld);
     if pRec <> nil then
       FreeMem(pRec);
     if hCfg <> nil then
     Check(DbiCloseConfigFile(hCfg, TRUE, TRUE, FALSE));
     if SelfInitialized = True then
       DbiExit;
   end;
   {$Else}
      raise EDatabaseError.Create('Función no soportada en 16 in 16 bit');
   {$EndIf}
 end;


procedure TBases.TIVABeforePost(DataSet: TDataSet);
begin
if Tiva.fieldbyname('TPCI').Asstring='' then
Tiva.fieldbyname('TPCI').Asstring:='0';
if Tiva.fieldbyname('TPCR').Asstring='' then
Tiva.fieldbyname('TPCR').Asstring:='0';
end;


procedure TBases.GIMPRESBeforePost(DataSet: TDataSet);
var
desti,format:string;
buffer1:array[0..255] of char;
buffer2:array[0..255] of char;
begin
if not (GIMPRES.State=dsInsert) or (GIMPRES.fields[2].asstring<>'') then
Exit;
	FrmGFormato:=TFrmGFormato.create(self);
	FrmGFormato.caption:=Ms(298);
	FrmGFormato.gimpres.DatabaseName:=Gimpres.DatabaseName;
	FrmGFormato.Label1.Caption:='Copiar del ';
  	FrmGFormato.showmodal;
    format:=FrmGFormato.format;
    Desti:=FrmGformato.dbserie.text;
	FrmGFormato.free;
      if (Format<>'') and (missatge('Copiar del '+Desti,Ms(105),application,mb_yesno +MB_ICONQUESTION)=6) then
      begin
      Desti:='G_C'+gimpres.fields[0].asstring+'.db';
   	  try
      CopyFile( strPcopy(buffer2,Format),strPcopy(buffer1,Desti),true);
      Gimpres.fieldbyname('G_dbf').asstring:=Desti;
      except
	  Missatge(Ms(231),Ms(105), Application, mb_ok+mb_iconhand);
	  end;
	  end
       else
	       begin
	        Gimpres.Cancel;
	       sysutils.abort;
    	   end;
end;


procedure TBases.GIMPRESBeforeDelete(DataSet: TDataSet);
begin
If (gimpres.fields[0].asString='1') or (gimpres.fields[0].asString='2') then
   begin
   Missatge(Ms(345),Ms(105), Application, mb_ok+mb_iconhand);
   sysutils.abort;
   end    { borra l´arxiu }
   else
   deletefile(unitat+'\facwin\'+Gimpres.fieldbyname('G_DBF').asString);
end;


procedure TBases.BALANCECalcFields(DataSet: TDataSet);
begin
if copy(Balance.fieldbyname('BAL_TIP').asstring,1,1)='1' then
Balance.fieldbyname('SITUACIO').asstring:='Situación'
else
if copy(Balance.fieldbyname('BAL_TIP').asstring,1,1)='2' then
Balance.fieldbyname('SITUACIO').asstring:='Perdidas y Gan'
else
Balance.fieldbyname('SITUACIO').asstring:='Patrimonio';

If Balance.fieldbyname('bal_CTA').asstring='' then
Balance.fieldbyname('NOM').asstring:=Balance.fieldbyname('bal_NOM').asstring
else
Balance.fieldbyname('NOM').asstring:='   '+Balance.fieldbyname('bal_CTA').asstring+' - '+Balance.fieldbyname('bal_NOM').asstring;
end;



procedure TBases.GIMPRESAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(Gimpres.handle);
end;


procedure TBases.AVISOAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(AVISO.handle);
end;


procedure TBases.AVISOGAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(AVISOG.handle);
end;


procedure TBases.AVISOTAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(AVISOT.handle);
end;


procedure TBases.ALBTMPAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(ALBTMP.handle);
end;



procedure TBases.TARCENAfterPost(DataSet: TDataSet);
begin
DbiSavechanges((Dataset as TDBDataset).Handle);
end;


end.


