unit DmAlbara;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Db, DBTables,BDE, TxtRpt,Variants, Printers;

  type
  TDmalbaran = class(TDataModule)
    ALBCAB: TTable;
    DATACAB: TDataSource;
    ALBLIN: TTable;
    DATALIN: TDataSource;
    FACCABC: TTable;
    DATAFAC: TDataSource;
    FACLIN: TTable;
    DATAFLIN: TDataSource;
    Query1: TQuery;
    DataSource1: TDataSource;
    TLINEAANT: TTable;
    DataTlineaAnt: TDataSource;
    FACREC: TTable;
    DataFacRec: TDataSource;
    CARGOS: TTable;
    DataCargos: TDataSource;
    TextReport: TTextReport;
    DataAlbPag: TDataSource;
    ALBPAG: TTable;
    ALBLINLIN_CLAVE: TStringField;
    ALBLINlin_num: TIntegerField;
    ALBLINLIN_SERIE: TStringField;
    ALBLINlin_doc: TIntegerField;
    ALBLINlin_art: TIntegerField;
    ALBLINlin_des: TStringField;
    ALBLINlin_can: TFloatField;
    ALBLINlin_can1: TFloatField;
    ALBLINlin_can2: TFloatField;
    ALBLINlin_dev: TFloatField;
    ALBLINlin_dev1: TFloatField;
    ALBLINlin_dev2: TFloatField;
    ALBLINlin_pre: TFloatField;
    ALBLINlin_iva: TFloatField;
    ALBLINlin_dto: TFloatField;
    ALBLINlin_imp: TFloatField;
    ALBLINlin_tex: TIntegerField;
    ALBLINlin_fec: TDateField;
    ALBLINlin_cli: TIntegerField;
    ALBLINlin_gru1: TIntegerField;
    ALBLINLIN_VIA: TStringField;
    ALBLINLIN_RUT: TIntegerField;
    ALBLINlin_Abo: TDateField;
    ALBLINlin_artp: TIntegerField;
    ALBLINLIN_ALM: TIntegerField;
    ALBLINLIN_CAR: TStringField;
    ALBLINLIN_ENV: TStringField;
    ALBLINLIN_ENC: TStringField;
    ALBLINLIN_IMP1: TFloatField;
    ALBLINLIN_IMP2: TFloatField;
    ALBLINLIN_VEH: TStringField;
    ALBLINLIN_FAB: TStringField;
    ALBLINLIN_ST: TBooleanField;
    ALBLINlin_en1: TFloatField;
    ALBLINLIN_UNI: TFloatField;
    ALBLINLIN_UNI1: TFloatField;
    ALBLINLIN_UNI2: TFloatField;
    ALBLINLIN_NUMC: TIntegerField;
    ALBLINLIN_CFAB: TIntegerField;
    ALBLINLIN_MOD: TIntegerField;
    ALBLINLIN_LOT: TStringField;
    FACLINLIN_CLAVE: TStringField;
    FACLINlin_num: TIntegerField;
    FACLINLIN_SERIE: TStringField;
    FACLINlin_doc: TIntegerField;
    FACLINlin_art: TIntegerField;
    FACLINlin_des: TStringField;
    FACLINlin_can: TFloatField;
    FACLINlin_can1: TFloatField;
    FACLINlin_can2: TFloatField;
    FACLINlin_dev: TFloatField;
    FACLINlin_dev1: TFloatField;
    FACLINlin_dev2: TFloatField;
    FACLINlin_pre: TFloatField;
    FACLINlin_iva: TFloatField;
    FACLINlin_dto: TFloatField;
    FACLINlin_imp: TFloatField;
    FACLINlin_tex: TIntegerField;
    FACLINlin_fec: TDateField;
    FACLINlin_cli: TIntegerField;
    FACLINlin_gru1: TIntegerField;
    FACLINLIN_VIA: TStringField;
    FACLINLIN_RUT: TIntegerField;
    FACLINlin_Abo: TDateField;
    FACLINlin_artp: TIntegerField;
    FACLINLIN_ALM: TIntegerField;
    FACLINLIN_CAR: TStringField;
    FACLINLIN_ENV: TStringField;
    FACLINLIN_ENC: TStringField;
    FACLINLIN_IMP1: TFloatField;
    FACLINLIN_IMP2: TFloatField;
    FACLINLIN_VEH: TStringField;
    FACLINLIN_FAB: TStringField;
    FACLINLIN_ST: TBooleanField;
    FACLINlin_en1: TFloatField;
    FACLINLIN_UNI: TFloatField;
    FACLINLIN_UNI1: TFloatField;
    FACLINLIN_UNI2: TFloatField;
    FACLINLIN_NUMC: TIntegerField;
    FACLINLIN_CFAB: TIntegerField;
    FACLINLIN_MOD: TIntegerField;
    FACLINLIN_LOT: TStringField;
    procedure DmalbaranCreate(Sender: TObject);
    procedure ALBCABAfterPost(DataSet: TDataSet);
    procedure ALBCABBeforeDelete(DataSet: TDataSet);
    procedure ALBLINBeforePost(DataSet: TDataSet);
    procedure DmalbaranDestroy(Sender: TObject);
    procedure FACCABCBeforeDelete(DataSet: TDataSet);
    procedure ALBLINAfterPost(DataSet: TDataSet);
    procedure FACRECAfterPost(DataSet: TDataSet);
    procedure CARGOSAfterPost(DataSet: TDataSet);
    procedure FACCABCAfterPost(DataSet: TDataSet);
    procedure FACLINAfterPost(DataSet: TDataSet);
    procedure ALBPAGAfterPost(DataSet: TDataSet);
    private
    { Private declarations }
    dtB,suma_bru1,suma_bru2,suma_bru3:real;
    canti1:string;
    procedure ImpriDetall(Cabec:TDataSource;Clave:String;J:Integer;Ord:String;hayCar:boolean);
    public
    { Public declarations }
    Maxivas:TStringList;
    procedure CalcularTotal(Taula:TTable);
    procedure GrabarCabecera(Cli_dto:Real;Taula:TTable;Inc,Req:Boolean);
    procedure ImprimeAlb(Clave:String;Cabec:TdataSource;Ord,Imp:String);
    end;

var
  Dmalbaran: TDmalbaran;

implementation

uses Dmgeneral,Ucrear,Utils, Idiomas,DmCompra, DataBases;

{$R *.DFM}



procedure TDmalbaran.CalcularTotal(Taula:Ttable);
var
encon:boolean;
I:integer;
begin
encon:=false;
I:=0;

if MaxIvas.Count=0 then
begin
suma_bru1:=0;
suma_bru2:=0;
suma_bru3:=0;
end;
   while (I<=MaxIvas.Count-1) and not (encon)  do
   begin
   if (Taula.FieldByName('Lin_iva').asstring=MaxIvas.strings[I]) then
   encon:=true
   else
   INC(i);
   end;
       	if not encon then
        begin
        MaxIvas.Add(Taula.FieldByName('Lin_iva').asstring);
        I:=MaxIvas.Count-1;
        end;

      case I of
      	  0:	suma_bru1:= suma_bru1 + Taula.FieldByName('Lin_imp').asFloat;
      	  1:	suma_bru2:= suma_bru2 + Taula.FieldByName('Lin_imp').asFloat;
       	  2:	suma_bru3:= suma_bru3 + Taula.FieldByName('Lin_imp').asFloat;
     end;
end;



procedure TDmalbaran.GrabarCabecera(Cli_dto:Real;Taula:TTable;Inc,Req:Boolean);
var
des,total,iva1,iva2,iva3,req1,req2,req3:real;
total_bru1,total_bru2,total_bru3:real;
total_iva1,total_iva2,total_iva3,total_req1,total_req2,total_req3:real;
begin
  total_bru1:=0;
  total_bru2:=0;
  total_bru3:=0;
  total_req1:=0;
  total_req2:=0;
  total_req3:=0;
  total_iva1:=0;
  total_iva2:=0;
  total_iva3:=0;
  iva1:=0;
  iva2:=0;
  iva3:=0;
  req1:=0;
  req2:=0;
  req3:=0;

      Taula.Edit;
      Taula.FieldByName('ALB_BRU1').AsFloat := suma_bru1;
      Taula.FieldByName('ALB_BRU2').AsFLOAT := suma_bru2;
      Taula.FieldByName('ALB_BRU3').AsFloat := suma_bru3;

       if Inc then     {Iva incluido}
       begin
      	    if MaxIvas.Count>=1 then
      	    total_bru1 := ((suma_bru1 / (100 + strtofloat(MaxIvas.strings[0]) )*100));
      	    if MaxIvas.Count>1 then
            total_bru2 := ((suma_bru2 / (100 + strtofloat(MaxIvas.strings[1]) )*100));
	    if MaxIvas.Count>2 then
	    total_bru3 := ((suma_bru3 / (100 + strtofloat(MaxIvas.strings[2]) )*100));

       total_bru1 :=strtoFloat(FormatNum(7,Floattostr(total_bru1),totDec,15));
       total_bru2 :=strtoFloat(FormatNum(7,Floattostr(total_bru2),totDec,15));
       total_bru3 :=strtoFloat(FormatNum(7,Floattostr(total_bru3),totDec,15));
       end
       else
       	    begin
	    total_bru1 := suma_bru1;
       	    total_bru2 := suma_bru2;
    	    total_bru3 := suma_bru3;
            end;

	{ BRUTO sin el IVa para que calcule el dto bién  20/10/00}
	suma_bru1:=    total_bru1;
       	suma_bru2:=    total_bru2;
	suma_bru3:=    total_bru3;

       { Calcul del dto /Ives  }
       if MaxIvas.Count>=1 then
       begin
       iva1:= strtoFloat(Dmalbaran.MaxIvas.strings[0]);
	       if (Req) and  (Bases.Tiva.Locate('TPCI',iva1,[])) then
	       req1:=Bases.Tiva.fieldByName('TPCR').asfloat;
       total_bru1 :=  total_bru1 - ( total_bru1*(cli_dto/100) );
	   total_bru1 :=strtoFloat(FormatNum(7,Floattostr(total_bru1),totDec,15));
       total_iva1 := (total_bru1 * (iva1 /100));
       total_req1 := (total_bru1 * (req1 / 100));
       end;

       if MaxIvas.Count>1 then
       begin
       iva2:= strtoFloat(Dmalbaran.MaxIvas.strings[1]);
	       if (Req) and (Bases.Tiva.Locate('TPCI',iva2,[])) then
	       req2:=Bases.Tiva.fieldByName('TPCR').asfloat;
       total_bru2 :=  total_bru2 - ( total_bru2*(cli_dto/100) );
           total_bru2 :=strtoFloat(FormatNum(7,Floattostr(total_bru2),totDec,15));
       total_iva2:= (total_bru2 * (iva2 /100));
       total_req2:= (total_bru2 * (req2 /100));
       end;

       if MaxIvas.Count>2 then
       begin
       iva3:=strtoFloat(Dmalbaran.MaxIvas.strings[2]);
	       if (Req) and (Bases.Tiva.Locate('TPCI',iva3,[])) then
       	       req3:=Bases.Tiva.fieldByName('TPCR').asfloat;
       total_bru3 :=  total_bru3 - ( total_bru3*(cli_dto/100) );
	       total_bru3 :=strtoFloat(FormatNum(7,Floattostr(total_bru3),totDec,15));
       total_iva3 := (total_bru3 * (iva3 /100));
       total_req3 := total_bru3 * (req3 / 100);
       end;
             des := ((suma_bru1 + suma_bru2 + suma_bru3 ) * cli_dto) / 100;
      Taula.FieldByName('ALB_BIM1').AsString := Floattostr(total_bru1);
      Taula.FieldByName('ALB_BIM2').AsString := Floattostr(total_bru2);
      Taula.FieldByName('ALB_BIM3').AsString := Floattostr(total_bru3);
      Taula.FieldByName('ALB_IVA1').AsString := FormatNum(7,Floattostr(total_iva1),totDec,15);
      Taula.FieldByName('ALB_IVA2').AsString := FormatNum(7,Floattostr(total_iva2),totDec,15);
      Taula.FieldByName('ALB_IVA3').AsString := FormatNum(7,Floattostr(total_iva3),totDec,15);
      Taula.FieldByName('ALB_TIVA1').AsFloat:= iva1;
      Taula.FieldByName('ALB_TIVA2').AsFloat := iva2;
      Taula.FieldByName('ALB_TIVA3').AsFloat := iva3;
      Taula.FieldByName('ALB_TREQ1').AsFloat := req1;
      Taula.FieldByName('ALB_TREQ2').AsFloat:= Req2;
      Taula.FieldByName('ALB_TREQ3').AsFloat := req3;
      Taula.FieldByName('ALB_DES').AsString := FormatNum(7,Floattostr(des),totDec,15);
      Taula.FieldByName('ALB_REQ1').AsString :=FormatNum(7,floattostr(total_req1),totDec,15);
      Taula.FieldByName('ALB_REQ2').AsString := FormatNum(7,floattostr(total_req2),totDec,15);
      Taula.FieldByName('ALB_REQ3').AsString := FormatNum(7,floattostr(total_req3),totDec,15);
    with Taula do
    begin
    total:= FieldByName('ALB_BIM1').Asfloat+ FieldByName('ALB_BIM2').Asfloat+
			FieldByName('ALB_BIM3').AsFloat+FieldByName('ALB_IVA1').AsFloat+
			FieldByName('ALB_IVA2').AsFloat+FieldByName('ALB_IVA3').AsFloat+
			FieldByName('ALB_REQ1').AsFloat+FieldByName('ALB_REQ2').AsFloat+
			FieldByName('ALB_REQ3').AsFloat;
    FieldByName('ALB_PTS').AsString:= FormatNum(7, Floattostr(total),totDec,15);
    Taula.Post;
    end;
end;



procedure TDmalbaran.DmalbaranCreate(Sender: TObject);
begin
    MaxIvas:=TStringList.Create;
    AbreTablas(Dmalbaran);
end;


procedure TDmalbaran.ALBCABAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(Albcab.handle);
end;



procedure TDmalbaran.ALBCABBeforeDelete(DataSet: TDataSet);
var
Cborra:String;
begin
try
Cborra:=Albcab.fieldbyname('ALB_CLAVE').asString;

if ALBPAG.Locate('Lin_clave',Cborra,[]) then
ALBPAG.delete;


{ Control Stock, si estava a stock el treu }
if hay_st then
StLinea(Cborra,'',ALBLIN);       { Suma la quantitat anterior }

Query1.close;
Query1.Sql.clear;
Query1.Sql.Add('Delete from alblin where (lin_clave='''+Cborra+''')');
Query1.ExecSql;
      if Cargos.Locate('LIN_CLAVE',Cborra,[]) then
      begin
      	   while (Cargos.FieldByName('LIN_CLAVE').AsString = Cborra)
              	   and not (Cargos.eof) do
	   Cargos.Delete;
      end;
except
sysutils.abort;
end;
end;



procedure TDmalbaran.ALBLINBeforePost(DataSet: TDataSet);
var
calcul:real;
begin
try
dtB:=Alblin.fieldbyname('lin_tex').asFloat;
dtB:=100-dtB;
   	{ Calcul quantitat }
if (Alblin.fieldbyname('LIN_UNI').asString='')
     or (Alblin.fieldbyname('LIN_UNI').asString='0') then
begin
    canti1:=Floattostr((Alblin.fieldbyname('lin_can').asFloat)*dtB/100);
    if (dtB<>100)  then
    begin
     if Alblin.fieldbyname('lin_can').asString=FormatNum(7,Alblin.fieldbyname('lin_can').asstring,0,12) then
      {no hay decimales en la cantidad}
      canti1:= FormatNum(7,canti1,0,8)
      else	 { hay decimales }
      canti1:= FormatNum(7,canti1,2,10);
    end;
	Alblin.fieldbyname('lin_can1').asString := canti1;
	Alblin.fieldbyname('lin_can2').asFloat := Alblin.fieldbyname('lin_can').asFloat-strtofloat(canti1);
end
else   	{ Calcul Envases }
  begin
    canti1:=Floattostr((Alblin.fieldbyname('LIN_UNI').asFloat)*dtB/100);
    if (dtB<>100)  then
    canti1:= FormatNum(7,canti1,0,6);
    Alblin.fieldbyname('lin_uni1').asString := canti1;
    Alblin.fieldbyname('lin_uni2').asFloat := Alblin.fieldbyname('LIN_UNI').asFloat-strtofloat(canti1);
    Alblin.fieldbyname('lin_can1').asfloat := Alblin.fieldbyname('lin_en1').asfloat*strtofloat(canti1);
    Alblin.fieldbyname('lin_can2').asFloat := Alblin.fieldbyname('lin_can').asFloat-Alblin.fieldbyname('lin_can1').asfloat;
  end;
   	{ Calcul devolució }
    canti1:=Floattostr((Alblin.fieldbyname('lin_dev').asFloat)*dtB/100);
    if (dtB<>100) then
    canti1:= FormatNum(7,canti1,0,6);
	Alblin.fieldbyname('lin_Dev1').asString:=canti1;
	Alblin.fieldbyname('lin_Dev2').asFloat := Alblin.fieldbyname('lin_Dev').asFloat-strtofloat(canti1);

  	{ Grava el total }
    calcul :=((Alblin.fieldbyname('lin_can1').asFloat-Alblin.fieldbyname('lin_Dev1').asFloat)*Alblin.FieldByName('LIN_PRE').AsFloat);
    calcul := calcul - (calcul * (Alblin.FieldByName('LIN_DTO').AsFloat)/100);

 Alblin.FieldByName('LIN_imp1').AsString:=FormatNum(7,Floattostr(calcul),totDec,12);
 Alblin.FieldByName('LIN_imp2').AsFloat:=Alblin.FieldByName('LIN_imp').AsFloat-Alblin.FieldByName('LIN_imp1').AsFloat;
except
end;

end;


procedure TDmalbaran.DmalbaranDestroy(Sender: TObject);
begin
 Maxivas.Free;
end;


procedure TDmalbaran.FACCABCBeforeDelete(DataSet: TDataSet);
begin
if not BorraFra( Facrec,Albcab,Faclin,FACCABC.fieldbyname('ALB_CLAVE').asString) then
sysutils.abort;
end;


procedure TDmalbaran.ALBLINAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(Alblin.handle);
end;


procedure TDmalbaran.ImprimeAlb(Clave:String;Cabec:TdataSource;Ord,Imp:String);
var
J,tipo,Copias,N,Cod_cli,TablaI,nlin,Ncol:Integer;
Fsource: TDatasource;
banc,Clau1,Camp_cop,nFormat,Camp:string;
begin
   {Busca l'impresora}
    if (Bases.GTIPOIMP.locate('G_COD',Imp,[])) and (Bases.GTIPOIMP.fieldbyname('G_NOM').asString<>'') then
    try
    Printer.Refresh;
        for J:=0 to Printer.Printers.Count-1 do   //Busca L'IMPRESORA per nom
           if copy(trim(Printer.Printers.Strings[J]),1,10) = copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
           Printer.PrinterIndex:=J;
    except
    end;

   clau1:='ALB_PTS';
   tipo:=1;
   copias:=1;
   Fsource:=NIL;
       cod_cli:=Cabec.DataSet.fieldbyname('ALB_CLI').asinteger;
       Clave:=Cabec.DataSet.fieldbyname('ALB_CLAVE').asString;

      if (cabec.name='DATAFAC') and (Cabec.Dataset.FieldByName('ALB_PTS2').AsString<>'')
	  and (Cabec.Dataset.FieldByName('ALB_PTS2').AsString<>'0') then
      tipo:=2;			{ caso fras con % }

      {se posiciona sobre la forma de pago}
     if (Cabec.Dataset.fieldbyname('ALB_pago').asstring<>'') then
     dGeneral.FPago.locate('G_cod',Cabec.Dataset.fieldbyname('ALB_pago').asstring,[]);

TextReport.Tag:= Bases.EMPRESA.fieldbyname('EM_PVD').asinteger;   //Decimals al PREU VENDA pot ser >2

if copy(ord,1,1)='@' then   //Compra
begin
dGeneral.Proveed.locate('g_cod',cod_cli,[]);
       	  if cabec.name='DATALBMPED' then
          Nformat:=dGeneral.Proveed.fieldbyname('G_IMPC').asstring;
       	  if cabec.name='DATALBMC' then
          Nformat:=dGeneral.Proveed.fieldbyname('G_IMPA').asstring;
       	  if cabec.name='DATAFACMC' then
          Nformat:=dGeneral.Proveed.fieldbyname('G_IMPF').asstring;

TextReport.Datasource2:=dGeneral.DataProv;
TextReport.Tag:= Bases.EMPRESA.fieldbyname('EM_FCD').asinteger;   //Decimals al PREU VENDA pot ser >2
end
else
begin
dGeneral.Clientes.locate('cli_cod',cod_cli,[]);
banc:=dGeneral.Clientes.fieldbyname('cli_ban').asstring;

       	  if cabec.name='DATACAB' then
          begin
          Nformat:=dGeneral.Clientes.fieldbyname('cli_impa').asstring;
          camp_cop:='CLI_NCOP';
	       if (Ord<>'') and (Ord<>'AS') and (Ord<>'ASR') then    {Ordre Lliurament/Resum Albarans}
               begin
               Nformat:=dGeneral.Clientes.fieldbyname('cli_impe').asstring;
               camp_cop:='CLI_NCE';
               end;

	       if (Ord='ASR') then    //Resum Albarans amb format Resum Albarans
               begin
               Nformat:=dGeneral.Clientes.fieldbyname('cli_impr').asstring;
               camp_cop:='CLI_NCOPR';
               end;
          end
       	  else
          begin
          Nformat:=dGeneral.Clientes.fieldbyname('cli_impf').asstring;
          camp_cop:='CLI_NCOP1';
          end;

    if dGeneral.Clientes.fieldbyname(camp_cop).asString<>'' then
    copias:=dGeneral.Clientes.fieldbyname(camp_Cop).asInteger;
 end;

TextReport.Datasource3:=Cabec;
TextReport.Datasource4:=dgeneral.DataFPago;

for n:=1 to copias do
begin
  for J:=1 to tipo do
  begin
       if (J=1) and (cabec.name='DATAFAC') then
       Nformat:=dGeneral.Clientes.fieldbyname('cli_impf').asstring;

       if J=2 then
       Nformat:=dGeneral.Clientes.fieldbyname('cli_ia2').asstring;

    Bases.formato.close;
    Bases.Gimpres.Locate('G_COD',nformat,[]);
    Bases.formato.Tablename:= Bases.Gimpres.fieldbyname('G_dbf').asstring;
    Bases.formato.open;
    Bases.Formato.First;
	TextReport.PageHeight:=	bases.formato.fieldbyname('Fmaxh').asinteger;

// Inicio de la impresión y cabecera del documento

    TextReport.idioma:=idioma+';'+inttostr(n);   //nº COPIA
    TextReport.Beginjob;
    TextReport.Fcabecera;

               while not(Bases.Formato.EOF) do
               begin
               Tablai:=Bases.formato.fieldbyname('Ftbla').asinteger;
               nlin:=Bases.formato.fieldbyname('frow').asinteger;
               camp:=Bases.formato.fieldbyname('FCAMP').asstring;
               ncol:=Bases.formato.fieldbyname('FCOL').asinteger;

	         if (Bases.formato.fieldbyname('FPOS').asstring='L') and (nlin>0) then
                 begin	{ Impresión Líneas Albarán }
                      if cabec.name='DATACAB' then         {Albarà Venda}
	              ImpriDetall(Cabec,Clave,J,Ord,True)
                      else
	              ImpriDetall(Cabec,Clave,J,Ord,False)  { Impresió Linees }
                 end
                 else
                 begin
    	             if (nlin>0) then       { Impresió peu pagina }
                     begin
                        case Tablai of
                        0  : Fsource:=TextReport.Datasource;
     	        	1  : FSource:=TextReport.Datasource1;
			2  : FSource:=TextReport.Datasource2;
                        3  : FSource:=TextReport.Datasource3;
                   	4  : Fsource:=TextReport.Datasource4;
 			end;

                     if camp='VTO_FAC' then  { Caso vto }
                     begin	{ Imprime los vtos}
	               FACREC.Locate('ALB_CLAVEF'+';'+'ALB_ANY',vararrayof([Clave,any_Act]),[]);

                             while not (FACREC.EOF) and (FACREC.fieldbyname('ALB_CLAVEF').asString=Clave)
				and (FACREC.fieldbyname('ALB_ANY').asString=any_Act) do
			     begin
   			        TextReport.Print(nlin,ncol,FACREC.Fieldbyname('ALB_FEC').asString+'   TOTAL: '+FACREC.Fieldbyname('ALB_PTS').asString,false);
                                FACREC.next;
				    INC(nlin);
                             end;
                     end
                     else
                     begin
			  if (camp='CLI_BAN') or (camp='CLI_CTA') then
                          begin	  {Nombre del banco}
                              if (banc<>'') and (dgeneral.banco.locate('g_cod',banc,[])) then
                              begin
                              	if (camp='CLI_BAN') then
		                TextReport.Print(nlin,ncol,dgeneral.banco.fieldbyname('G_DES').asstring,false)
        	                else
		                TextReport.Print(nlin,ncol,dgeneral.banco.fieldbyname('G_ban').asstring+'-'+
                                   Fsource.dataset.Fieldbyname('CLI_OFI').asstring+'-'+
                                   Fsource.dataset.Fieldbyname('CLI_DC').asstring+'-'+
                                   Fsource.dataset.Fieldbyname(camp).asstring,false);
                              end;
                          end
                          else   {Imprime el resto de campos}
                         TextReport.Print(nlin,ncol,Fsource.dataset.Fieldbyname(camp).asstring,false);
                        end;
                  end;   //vto
	           Bases.Formato.Next;
               end;
            end;
                    TextReport.Endjob;
         end;
    end;			{ fin del for de L }
end;


procedure TDmalbaran.ImpriDetall(Cabec:TDataSource;Clave:String;J:Integer;Ord:String;hayCar:boolean);
var
nes,L,total,nlin:Integer;
nomdia,espacio,campi,import,campBus,camp:String;
Linea:TDataSource;
impl,ImpCar,relacio,encon,hay_datos:boolean;
begin
Impcar:=False;
hay_datos:=False;
relacio:=False;
Total:=1;
nlin:=Bases.formato.fieldbyname('frow').asinteger;
campBus:=Bases.formato.fieldbyname('FCAMP').asstring;  // Camp inicial
Linea:= DataLin;
impl:=Bases.EMPRESA.fieldbyname('EM_IMPL').asBoolean;  // Imprimir o no les linees amb Quan=0 i Dev=0

	 if (Ord<>'') then
	 begin
	      if (copy(ord,1,1)='@') then 	    {Alb.Compra/Pedido}
              begin
        	   if ord='@' then
                   begin
		   Linea:= dmCompras.DataLml;
                         if (uppercase(cabec.name)='DATALBMPED') then
                         Linea:= dmCompras.DatAlbmlp;
                   end
	           else
        	   Linea:= dmCompras.Datafacml;    {Fra.Rebuda}
             ord:='@';
	     end
	     else
	     Linea:= Bases.DataTmp;   {Ordre Lliurament/Impresió Roberto/Asturias}
         end;

 campi:='ALB_PTS';
 if j=2 then
 campi:='ALB_PTS2';

  if (cabec.name='DATAFAC') then
  begin
  Linea:= DataFLin;
      if (dGeneral.Clientes.fieldbyname('cli_imp').asstring<>'0')
      	  and (cabec.Dataset.fieldbyname('ALB_FACT').AsString<>'') then
      begin         {Detallada}
      Query1.close;
      Query1.Sql.clear;
      Query1.Sql.Add('select ALB_CLAVE,ALB_NUM,ALB_FEC,ALB_SERIE,ALB_PTS,ALB_PTS2 FROM ALBCAB');
      Query1.Sql.Add('WHERE (ALB_FACT='''+Clave+''') ORDER BY ALB_FEC');
      Query1.Open;
    	  hay_datos:=True;
          Linea:= DataLin;
	      Total:= Query1.recordCount;

      	  if (dGeneral.Clientes.fieldbyname('cli_imp').asstring='2') then
          relacio:=True;
      end;
  end;

  If hayCar=True then  {pasa 2 veces por las líneas 1=No Cargo y 2=Cargo}
  total:=2;

for L:=1 to Total do
begin
  if hay_datos then
  begin
  Clave:=Query1.fieldbyname('alb_clave').asstring;
  espacio:='';
       If (relacio) then
       begin                          {lo alinea a la derecha}
       import:=FloattostrF( StrToFloat(Query1.fieldbyname(campi).asstring),ffNumber,10, 2);
		for nes:=0 to 10-length(import) do
                espacio:=espacio+ ' ';
       import:='         '+espacio+FloattostrF( StrToFloat(Query1.fieldbyname(campi).asstring),ffNumber,10, 2);
       end;

	  Bases.Formato.locate('fcamp',CampBus,[]);
   nomDia:=Ms(24+DayofWeek(strTodate(Query1.fieldbyname('ALB_FEC').asString)));
   espacio:='';
   for Nes:=0 to 10-length(nomDia) do
   espacio:=espacio+ ' ';

  TextReport.Print(nlin,15,MS(198)+Query1.fieldbyname('ALB_SERIE').asString+'/'+Query1.fieldbyname('ALB_NUM').asString
	  +' '+Ms(197)+' '+Query1.fieldbyname('ALB_FEC').asString+' '+
	      nomDia+espacio +import,True);

   If relacio then
   nlin:=0
   else
   	  begin
          If nlin<>0 then
      	  INC(nlin);
	  end;
  end;
	  if (Ord<>'') and (ord<>'@')  and (ord<>'ORD_ENT')  {Ordre Lliurament/Reparto}
          	and (L=1) and (ord<>'AS') and (ord<>'ASR') then  { Resum Albarans }
   	  begin
	  Bases.Formato.locate('fcamp',CampBus,[]);
	    TextReport.Print(nlin,25,'** '+Ms(61)+' '+ trim(Ord)+' **',True);
		      If nlin<>0 then
        	      INC(nlin);
	  end;
Linea.Dataset.Locate('Lin_clave',Clave,[]); { Impresió Linees }

  while not (relacio) and  not(Linea.Dataset.EOF) and (Linea.Dataset.fieldbyname('LIN_CLAVE').asString=Clave) do
  begin
  encon:=True;
  Bases.Formato.locate('fcamp',CampBus,[]);

      while (encon) and  not(Bases.formato.EOF) and (Bases.formato.fieldbyname('FPOS').asstring='L') do
      begin
       if (ord<>'@') and (Linea.Dataset.Fieldbyname('LIN_CAN').AsFloat=0) and (Linea.Dataset.Fieldbyname('LIN_DEV').AsFloat=0) and (J=1) and not (impl)
         or (ord<>'@') and (Linea.Dataset.Fieldbyname('LIN_CAN2').AsFloat=0) and (Linea.Dataset.Fieldbyname('LIN_DEV2').AsFloat=0) and (J=2) and not (impl) then
       encon:=False;

         if (hayCar) and (L=1) and (Linea.Dataset.Fieldbyname('LIN_CAR').AsString='S')
           or (hayCar) and (L=2) and (Linea.Dataset.Fieldbyname('LIN_CAR').AsString<>'S') then
	 encon:=False;

          if encon then     	 { * Impresió Posició 1ª Linea * }
          begin
               with Bases.formato do
               begin
        	    if (L=2) and not (ImpCar) and (hayCar) then
                    begin	{ Imprimeix el títol Càrrec }
                     TextReport.Print(nlin,25,Ms(442),True);
                     ImpCar:=True;
			      If nlin<>0 then
	        	      INC(nlin);
                    end;
                         camp:=fieldbyname('FCAMP').asstring;

                 if(hay_datos) then
    	         begin
  	          if (camp='LIN_CAN') or (camp='LIN_DEV') or (camp='LIN_IMP') then
                  camp:=camp+'1';
	         end;

                      if camp='-DEV' then     //IMPRIME CANT-DEV
                      begin
                      if (hay_datos) then      // es oficial del %
                      TextReport.Print(nlin,fieldbyname('fcol').asinteger,FloatToStr((Linea.Dataset.Fieldbyname('LIN_CAN1').asFloat-Linea.Dataset.Fieldbyname('LIN_DEV1').asFloat)),false)
                      else
                           begin
                           if j=2 then   //es el 2 no oficial
                           TextReport.Print(nlin,fieldbyname('fcol').asinteger,FloatToStr((Linea.Dataset.Fieldbyname('LIN_CAN2').asFloat-Linea.Dataset.Fieldbyname('LIN_DEV2').asFloat)),false)
                           else          // normal
                           TextReport.Print(nlin,fieldbyname('fcol').asinteger,FloatToStr((Linea.Dataset.Fieldbyname('LIN_CAN').asFloat-Linea.Dataset.Fieldbyname('LIN_DEV').asFloat)),false);
                           end;
                      end      //-dev
                      else
                      begin
                          if camp='EAN13' then      //para H.CHICA
                          begin
                          if Linea.Dataset.fieldbyname('LIN_ART').asstring<>'' then
                            if Dgeneral.ARTICULO.locate('ART_COD',Linea.Dataset.fieldbyname('LIN_ART').asstring,[]) then
                            TextReport.Print(nlin,fieldbyname('fcol').asinteger,dGENERAL.ARTICULO.Fieldbyname('ART_BAR').asString,false);
                          end
                          else
  	                  TextReport.Print(nlin,fieldbyname('fcol').asinteger,Linea.Dataset.Fieldbyname(camp).asString,false);
                      end;

               nlin:=-1;
               Bases.Formato.Next;
               end;
          end;
        end;
        nlin:=0;
   Linea.Dataset.Next;
  end;
    if hay_datos then
    Query1.Next;
end;
  Bases.Formato.locate('FPOS','P',[]);
end;


procedure TDmalbaran.FACRECAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(FACREC.handle);
end;

procedure TDmalbaran.CARGOSAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(cargos.handle);
end;


{ UNION PANADERA
procedure TDmalbaran.ALBPLANBeforeDelete(DataSet: TDataSet);
var
Cborra:String;
begin
try
Cborra:=Dataset.fieldbyname('LIN_DOC').asString;
Query1.close;
Query1.Sql.clear;
     if uppercase(dataset.Name)='ALBPLAN' then
     Query1.Sql.Add('Delete from ALBPLANL where (LIN_DOC='+Cborra+')')
     else
     Query1.Sql.Add('Delete from ELABORA where (LIN_DOC='+Cborra+')');
Query1.ExecSql;
except
sysutils.abort;
end;
end;     }


procedure TDmalbaran.FACCABCAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(FACCABC.handle);
end;


procedure TDmalbaran.FACLINAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(FACLIN.handle);
end;


procedure TDmalbaran.ALBPAGAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(ALBPAG.Handle);
end;

end.

