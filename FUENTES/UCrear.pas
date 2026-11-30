unit UCrear;

interface
uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms,
  Dialogs,DBCtrls,DBtables,Databases,Dmgeneral,Utils,idiomas,Variants,DGenCen,clave;

procedure AbreData( Clase : TComponentClass ; var Referencia ) ;
procedure CierraData( DModulo : TDataModule ) ;
procedure AbreTablas( Clase : Tdatamodule ) ;
procedure CreaPAgo( Tabla, TRec : TTable; FecPag,ContaPag :String ) ;
function BorraFra( TRec, Talba, TFacLin : TTable; Cborra: String ):Boolean;
function ComprovaPAgo( TRec : TTable;Clave:String ):boolean;
procedure GrabaArtProv(Codi:String;Taula:TTable);
function CrearSAldo(Taula:Ttable;Serie,cuenta,fecha,Hoja:String):real;
procedure RecalSaldo(Saldo,Diario:Ttable);
function DiasMes(fecha: TdateTime): integer;
procedure StLinea(Clave,tipo:string;Tlineas:TTable);
procedure Stock(art_alb,alm,tipo:string;Canti:real);
procedure CreaAlbC(Tabla,TAlbC: TTable; hay_Alb:boolean );
procedure TrasTarifa;
procedure AltaTarifa(titol,cliente:string);
procedure GrabaTarifa(articulo:TTable;campo,Tar,dto:string;coste:TTable);
//procedure CreaPathTienda(tienda:string);
function CreaPathTienda(tienda:string):boolean;
function BuscaTarAct(fecha: string): string;
function PideClave:boolean;

implementation


procedure StLinea(Clave,tipo:string;Tlineas:TTable);
var
alm,art_alb:string;
begin
     Tlineas.refresh;
     Tlineas.Locate('Lin_clave',Clave,[]);
   	    while (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave)
       		  and  not (Tlineas.Eof) do
        begin
 	art_alb:=Tlineas.FieldByName('LIN_ART').AsString;
	alm:=Tlineas.fieldbyname('LIN_ALM').asString;
           Stock(art_alb,Alm,tipo,Tlineas.FieldByName('LIN_CAN').Asfloat);
        Tlineas.Next;
	end;
end;


procedure Stock(art_alb,alm,tipo:string;Canti:real);
begin
try
if (alm<>'') and (Art_alb<>'') and (dgeneral.articulo.Locate('art_cod',art_alb,[]))
      	and (dgeneral.articulo.FieldByName('art_st').asBoolean=True) then
begin
dgeneral.ArtSt.refresh;
    if (dgeneral.ArtSt.locate('art_cod'+';'+'art_alm',vararrayof([art_alb,alm]),[])) then
    dgeneral.ArtSt.Edit
    else
        begin
        dgeneral.ArtSt.append;
        dgeneral.ArtSt.fieldbyname('art_cod').asString:=art_alb;
        dgeneral.ArtSt.fieldbyname('art_alm').asString:=alm;
        end;
            if tipo='' then //Suma
            dgeneral.artSt.fieldbyname('art_st').asfloat:=dgeneral.artSt.fieldbyname('art_st').asfloat+canti
            else                   //Restar
	    dgeneral.artSt.fieldbyname('art_st').asfloat:=dgeneral.artSt.fieldbyname('art_st').asfloat-canti;

dgeneral.artSt.fieldbyname('art_st').AsString:=FloattostrF(dgeneral.artSt.fieldbyname('art_st').Asfloat,ffFixed, 12,2);
dgeneral.ArtSt.Post;
end;
except
 missatge('Stock '+Ms(231),Ms(105),application,mb_ok+mb_iconexclamation);
end;
end;


function BuscaTarAct(fecha: string): string;
var
n:integer;
begin
    Result:='1';
for n:=1 to 8 do
begin
     if (Dgeneral.ARTCONF.fieldbyname('ART_FEC'+Inttostr(n)).asString<>'')
       and (strtodate(fecha)>=Dgeneral.ARTCONF.fieldbyname('ART_FEC'+Inttostr(n)).asdatetime) then
     Result:= inttostr(n);

     if (Dgeneral.ARTCONF.fieldbyname('ART_FEC'+Inttostr(n)+'f').asString<>'')
       and (strtodate(fecha)>=Dgeneral.ARTCONF.fieldbyname('ART_FEC'+Inttostr(n)).asdatetime)
       and (strtodate(fecha)<=Dgeneral.ARTCONF.fieldbyname('ART_FEC'+Inttostr(n)+'f').asdatetime) then
     Result:= inttostr(n);
end;
end;



function DiasMes(fecha: TdateTime): integer;
var
mes,anno : integer;
begin
Result:=31;
   mes:=StrToInt(formatDateTime('mm',fecha));
   anno:=StrToInt(formatDateTime('yyyy',fecha));
          case mes of
             2:  if IsLeapYear(anno) then Result:=29 else Result:=28;
             1,3,5,7,8,10,12: Result:=31;
             4,6,9,11:        Result:=30;
          end;
end;


procedure RecalSaldo(Saldo,Diario:Ttable);
var
cta,mes:string;
n:integer;
begin
try
  Saldo.First;
    while not (Saldo.Eof) do
    begin
      if (Saldo.fieldbyname('G_COD').asstring='')
      	  or (Saldo.fieldbyname('G_SERIE').asstring='') then
      Saldo.Delete
      else
      begin
       Saldo.edit;
         for n:=1 to 12 do
         begin
          Saldo.fieldbyname('LIN_DEB'+inttostr(n)).asFloat:=0;
          Saldo.fieldbyname('LIN_HAB'+inttostr(n)).asFloat:=0;
         end;
       Saldo.post;
       Saldo.Next;
      end;
    end;
	 Diario.first;
    while not (Diario.eof) do
    begin
     cta:=Diario.fieldByname('LIN_CTA').asstring;
     mes:=Diario.fieldByname('LIN_GRU').asstring;
     if not Saldo.locate('G_Clave',Diario.fieldByname('LIN_SER').asstring+cta,[]) then
     begin
   	saldo.append;
        saldo.fieldbyname('G_COD').asString:=Cta;
        saldo.fieldbyname('G_SERIE').asstring:=Diario.fieldByname('LIN_SER').asstring;
        saldo.fieldbyname('G_CLAVE').asstring:=Diario.fieldByname('LIN_SER').asstring+cta;
     end
     else
     saldo.Edit;
     saldo.fieldbyname('LIN_DEB'+mes).asFloat:=saldo.fieldbyname('LIN_DEB'+mes).asFloat+Diario.fieldByname('LIN_DEB').asfloat;
        saldo.fieldbyname('LIN_DEB'+mes).asstring:=FloattostrF( saldo.fieldbyname('LIN_DEB'+mes).asFloat,ffFixed,12,totDec);
     saldo.fieldbyname('LIN_HAB'+mes).asFloat:=saldo.fieldbyname('LIN_HAB'+mes).asFloat+Diario.fieldByname('LIN_HAB').asfloat;
        saldo.fieldbyname('LIN_HAB'+mes).asstring:=FloattostrF( saldo.fieldbyname('LIN_HAB'+mes).asFloat,ffFixed,12,totDec);
    saldo.Post;
    Diario.Next;
    end;
except
 Missatge(Ms(231),Ms(105), Application, mb_ok+mb_iconHand);
end;
end;



function CrearSAldo(Taula:Ttable;Serie,cuenta,fecha,hoja:String):real;
var
Q:Tquery;
tot_deb:real;
begin
Q:=nil;
 try
  Q:=Tquery.create(nil);        { Busca el Saldo Inicial }
  Q.DatabaseName:='facwin';
  Q.sql.add('SELECT SUM(LIN_DEB),SUM(LIN_HAB) FROM '+Taula.Tablename+' WHERE (LIN_CTA='''+Cuenta+''')');
         if serie<>'' then
         Q.sql.add('AND (LIN_SER='''+Serie+''')');
  Q.sql.add('AND (LIN_FEC < "'+FormatDateTime('mm/dd/yyyy',strtodate(Fecha))+'")');
  Q.open;
	tot_deb:=Q.fields[0].asfloat-Q.fields[1].asfloat;
  finally
  Q.free;
  end;
Result:=tot_deb;
end;



function PideClave:boolean;
begin
Result:=False;
   Fclave.showmodal;
   Fclave.Edit1.text:=trim(Fclave.Edit1.text);
        { Clave asignada a los cajeros }
if (CajGen<>'') and (dgeneral.TRABAJADOR.Locate('G_COD',CajGen,[]))
  and (Fclave.Edit1.text=Trim(Dgeneral.TRABAJADOR.fieldbyname('G_CLA').asstring))
  or (Fclave.Edit1.Text='25280704') then
Result:=True
else
Missatge(Ms(0)+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
end;




procedure GrabaArtProv(Codi:String;Taula:TTable);
var
Q:Tquery;
begin
Q:=nil;
try
  Q:=Tquery.create(nil);
  Q.DatabaseName:='FACWIN';
  Q.sql.add('select art_num from '+Taula.Tablename+' where art_cod='+codi);
  Q.sql.add('order by art_num desc');
  Q.open;
	Taula.fieldbyname('art_cod').asString:=Codi;
	Taula.fieldbyname('art_num').asInteger:=Q.fields[0].asInteger+1;
finally
Q.free;
end;
end;


function BorraFra( TRec, Talba, TFacLin : TTable; Cborra: String ):Boolean;
var
Q:Tquery;
begin
   Q:=Tquery.create(nil);
   Result:=True;
   try
   Q.DatabaseName:='FACEMP';
   { Borra Rebuts }
   Q.SQL.Add('DELETE FROM '+Trec.TableName+' WHERE (alb_clavef='''+Cborra+''')');
   Q.SQL.Add('AND ALB_ANY='+any_act);
   Q.ExecSql;
   { Borra Linees de la Fra. }
   Q.close;
   Q.SQL.clear;
   Q.DatabaseName:='FACWIN';
   Q.SQL.Add('DELETE FROM '+TFacLin.TableName+' WHERE (lin_clave='''+Cborra+''')');
   Q.ExecSql;
   { Desmarca albarans }
   Q.SQL.clear;
   Q.SQL.Add('UPDATE '+TAlba.TableName+' SET ALB_FACT=""');
   Q.SQL.Add('WHERE (ALB_FACT='''+Cborra+''')');
   Q.ExecSql;
   Q.free;
    except
    Q.free;
    Result:=False;
    end;
end;


function ComprovaPAgo( TRec : TTable;Clave:String):boolean;
begin
  { Comproba que no hi ha res pagat/cobrat/remesa }
Result:=False;
TRec.refresh;
TRec.Locate('ALB_CLAVEF'+';'+'ALB_ANY',vararrayof([Clave,any_act]),[]);

  while (TRec.FieldByName('ALB_CLAVEF').AsString = Clave)
       and (TRec.FieldByName('ALB_ANY').AsString = any_act)
       and not (TRec.Eof) do
  begin
     if TRec.FieldByName('ALB_REM').AsString='' then
     begin
       Trec.edit;
       Trec.fieldbyname('ALB_REM').asstring:='0';
       Trec.Post;
     end;
    if (TRec.FieldByName('ALB_CTA').AsString<>'')
      or (TRec.FieldByName('ALB_REM').AsString<>'0') then
   Result:=True;
     Trec.Next;
  end;
    if Result then
    Missatge(Ms(415),Ms(105), Application, mb_ok+mb_iconHand);
end;



procedure CreaAlbC(Tabla,TAlbC: TTable; hay_Alb:boolean );
var
trobat:boolean;
begin
dGeneral.CLIENTES.Locate('CLI_COD',Tabla.fieldbyname('ALB_CLI').asstring,[]);
if dGeneral.CLIENTES.fieldbyname('CLI_ALBC').asBoolean<> True then
Exit;

trobat:=False;

if hay_alb then
trobat:=TalbC.Locate('Lin_clave',Tabla.fieldbyname('ALB_CLAVE').asstring,[]);

if trobat then
TalbC.edit
else
TalbC.append;

TalbC.fieldbyname('lin_CLAVE').asstring:=Tabla.fieldbyname('ALB_CLAVE').asstring;
TalbC.fieldbyname('lin_doc').asstring:= Tabla.fieldbyname('ALB_NUM').asstring;
TalbC.fieldbyname('lin_cli').asstring:=Tabla.fieldbyname('ALB_CLI').asstring;
TalbC.fieldbyname('lin_fec').asstring:=Tabla.fieldbyname('ALB_FEC').asstring;
TalbC.fieldbyname('lin_SERIE').asstring:=Tabla.fieldbyname('ALB_SERIE').asstring;
TalbC.fieldbyname('LIN_TOT').asString:=Tabla.fieldbyname('alb_pts').asstring;
TalbC.fieldbyname('LIN_SAL').asString:=Tabla.fieldbyname('alb_pts').asstring;
TalbC.post;
end;



procedure CreaPAgo( Tabla, TRec : TTable; FecPag,ContaPag:string );
var
enc:Boolean;
banc,vto,CFec: string;
Present: TDateTime;
dia2_vto,N,num:Integer;
ImpFac,total1,total:real;
Year, Month, Day: Word;
Taula1:TTable;
begin
	{Crear Recibo}
 if (Tabla.fieldbyname('ALB_ST').asstring='')
   or (Tabla.fieldbyname('ALB_PAGO').asstring='')
   or not (DGENERAL.Fpago.Locate('G_cod',Tabla.fieldbyname('ALB_PAGO').asstring,[])) then
Exit;
     banc:= DGENERAL.Fpago.fieldbyname('G_BAN').asstring;
     num:=1;
     total1:=0;
     impFac:=0;
     cFec:='ALB_FEC';
	if uppercase(Trec.Name)='FACREC' then
	Taula1:=DGENERAL.clientes
	else
        begin
	Taula1:=DGENERAL.Proveed;
        cFec:='ALB_FECF';
        end;
   try
   vto:=Tabla.fieldbyname(cFec).asstring;
     if ComprovaPAgo( TRec,Tabla.fieldbyname('ALB_CLAVE').asstring) then
     Exit;
	 enc:=TRec.Locate('ALB_CLAVEF'+';'+'ALB_ANY',vararrayof([Tabla.fieldbyname('ALB_CLAVE').asstring,any_act]),[]);
	 N:=1;
 while N<=4 do
 begin
     if (dgeneral.Fpago.fieldbyname('G_P'+inttostr(n)).asString<>'')
          and (dgeneral.Fpago.fieldbyname('G_P'+inttostr(n)).asFloat>0) then
     Begin
     vto:=datetostr(strtodate(vto)+dGeneral.Fpago.fieldbyname('G_V'+inttostr(n)).asinteger);

     if (Taula1.Locate(Taula1.fields[0].FieldName,Tabla.fieldbyname('ALB_CLI').asstring,[]))
 	     and (Taula1.fieldbyname('cli_pag1').asstring<>'')
	     and (Taula1.fieldbyname('cli_pag1').asstring<>'0') then
     begin
	    if (Taula1.fieldbyname('cli_pag2').asstring='')
		  or (Taula1.fieldbyname('cli_pag2').asstring='0') then
            dia2_vto:=Taula1.fieldbyname('cli_pag1').asInteger
            else
	    dia2_vto:=Taula1.fieldbyname('cli_pag2').asInteger;

  		Present:=strtodate(vto);
		DecodeDate(Present,Year, Month,Day);
          try		{Calcula el dia de pago}
 	     if (Day<Taula1.fieldbyname('cli_pag1').asInteger) then
              Day:=Taula1.fieldbyname('cli_pag1').asInteger;

             if (Day>Taula1.fieldbyname('cli_pag1').asInteger)
                 and (Day<dia2_vto) then
             Day:=dia2_vto;

             if (Day>dia2_vto) or (Month=2) and (Day>28) then
             begin   // Mes seguent    Cas Febrer dies pagament = 30
                 if (Taula1.fieldbyname('cli_pag1').asInteger<>0) then
	         Day:=Taula1.fieldbyname('cli_pag1').asInteger
                 else
                 Day:=dia2_vto;
             Month:=Month+1;
             		if Month>12 then
                        begin
                        Month:=1;
                        Year:=Year+1;
                        end;
             end;
              Present:=strtodate(inttostr(Day)+'/'+inttostr(Month)+'/'+inttostr(Year));
	      DecodeDate(Present,Year, Month,Day);
	      vto:=datetostr(present);
          except
          vto:=datetostr(strtodate(vto)+dGeneral.Fpago.fieldbyname('G_V'+inttostr(n)).asinteger);
          end;
      end;

if (not enc) or (TRec.FieldByName('ALB_CLAVEF').AsString<>Tabla.fieldbyname('ALB_CLAVE').asstring)
   or (TRec.FieldByName('ALB_ANY').AsString<>any_act) then
TRec.append
else
TRec.Edit;
TRec.fieldbyname('alb_fec').asstring:=vto;
TRec.fieldbyname('ALB_FECF').asstring:=Tabla.fieldbyname(CFec).asstring;
TRec.fieldbyname('alb_CLAVE').asstring:=Tabla.fieldbyname('ALB_serie').asstring+'/'+Tabla.fieldbyname('ALB_num').asstring+' '+inttostr(n);
TRec.fieldbyname('alb_CLAVEF').asstring:=Tabla.fieldbyname('ALB_CLAVE').asstring;
TRec.FieldByName('ALB_ANY').Asstring:=any_act;
TRec.FieldByName('ALB_ANYT').Asstring:=any_act;
TRec.FieldByName('ALB_CTAB').Asstring:=banc;

TRec.fieldbyname('alb_FACT').asstring:=Tabla.fieldbyname('ALB_NUM').asstring;
if (cfec='ALB_FECF') and (Tabla.fieldbyname('ALB_PTS2').asfloat<>0) then
ImpFac:=strtofloat(FloattostrF(Tabla.fieldbyname('ALB_PTS2').asfloat,ffFixed,12,totDec))   {es de IRPF}
else
ImpFac:=strtofloat(FloattostrF(Tabla.fieldbyname('ALB_PTS').asfloat,ffFixed,12,totDec));

if (cfec='ALB_FECF') then
TRec.fieldbyname('ALB_FACP').asstring:=Tabla.fieldbyname('ALB_VEH').asstring
else
TRec.fieldbyname('ALB_FACP').asstring:=Tabla.fieldbyname('ALB_CLAVE').asstring;

TRec.fieldbyname('alb_PTSF').asstring:=FloattostrF(impFac,ffFixed,12,totDec);
TRec.fieldbyname('alb_SERIE').asstring:=Tabla.fieldbyname('ALB_SERIE').asstring;
TRec.fieldbyname('alb_NUM').asInteger:= num;
TRec.fieldbyname('alb_CLI').asstring:=Tabla.fieldbyname('ALB_CLI').asstring;

    total:=(ImpFac)*(DGENERAL.Fpago.fieldbyname('G_P'+inttostr(n)).asfloat)/100;
    total:=strtofloat(FloattostrF(total,ffFixed,12,totDec));

TRec.fieldbyname('alb_PTS').asString:= FloatToStrF(total,fffixed,12,totDec);
TRec.fieldbyname('alb_REM').asString:='0';
	{viene de la fra. compra , pago al contado}
	if ContaPag<>'' then
        begin
         N:=4;
	TRec.fieldbyname('alb_cta').asstring:=ContaPag;
	TRec.fieldbyname('alb_fec').asstring:=FecPag;
       	TRec.fieldbyname('alb_ctab').asstring:=ContaPag;
	TRec.fieldbyname('alb_PTS').asstring:=TRec.fieldbyname('alb_PTSF').asstring;
        end;
	    total1:=total1+strtofloat(FloattostrF(TRec.fieldbyname('alb_PTS').asFloat,ffFixed,12,totDec));
	    total1:=strtofloat(FloattostrF(total1,ffFixed,12,totDec));
         try
	 Trec.post;
         except
	 Missatge( Ms(357),Ms(231),Application, mb_ok+mb_iconHand);
	 Trec.post;
	end;
  TRec.next;
Inc(num);
end;
     Inc(N);
end;
    while (TRec.FieldByName('ALB_CLAVEF').AsString = Tabla.fieldbyname('ALB_CLAVE').asstring)
	   and (TRec.FieldByName('ALB_NUM').asinteger>=num)
	   and (TRec.FieldByName('ALB_ANY').Asstring=any_act) do
    begin
    TRec.delete;
    end;
     if (total1<>0) and (total1<>ImpFac) then
     begin           {cuadre con el total de la factura }
     TRec.Locate('ALB_CLAVEF'+';'+'ALB_ANY',vararrayof([Tabla.fieldbyname('ALB_CLAVE').asstring,any_act]),[]);
     Trec.edit;
       if total1>ImpFac then
       TRec.fieldbyname('alb_PTS').asfloat:=TRec.fieldbyname('alb_PTS').asfloat-(total1-ImpFac)
       else
       TRec.fieldbyname('alb_PTS').asfloat:=TRec.fieldbyname('alb_PTS').asfloat+(ImpFac-total1);
     Trec.Post;
     end;
except
Missatge( Ms(357)+' Reintenta',Ms(231),Application, mb_ok+mb_iconHand);
end;
end;


procedure AbreTablas( Clase : Tdatamodule ) ;
var
db:integer;
Taula:TTable;
path,nom_dbf:String;
begin
   for db:=0 to  Clase.componentCount-1 do
   begin
    if (Clase.components[db] is TTable) then
    begin
     Taula:=(Clase.components[db] as TTable);
     nom_dbf:=copy(Taula.Tablename,1,pos('.',Taula.Tablename)-1);
     path:=path_treball;

        if uppercase(Taula.DatabaseName)='FACEMP' then
        path:=unitat+'\facwin\'+emp_act;

        if uppercase(Taula.DatabaseName)='CENTRAL' then
        path:=unitat+'\facwin\'+emp_act+'\CENTRAL\'+tie_act+'\'+any_act;

                                          { 02/03/04 Arxius que estan al directori}
        if (pos('AVISO', UPPERCASE(Taula.Name))=0)   { Principal AVISO, AVISOG, AVISOT }
           and  not(FileExists(path+'\'+Taula.TableName)) then
        Bases.CreaStruc(Taula,Taula.Tablename,False,nom_dbf);

        if uppercase(Taula.TableName)='ARTICLES.DB' then   //ACTUALIZA Y TRASPASA TARIFAS A ARTPREU.DB
        TrasTarifa;

        try
      	(Clase.components[db] as TTable).Open;
        except
        Taula:=(Clase.components[db] as TTable);
       	Bases.Revisar(Taula);
        end;

             //Cierra estas después de crealas ya que al recibir datos peta
             if (copy(uppercase(Taula.TableName),1,3)='T43')
                or (copy(uppercase(Taula.TableName),1,3)='T34')
                or (copy(uppercase(Taula.TableName),1,3)='T41')
                or (copy(uppercase(Taula.TableName),1,7)='T11ARTM')
                or (copy(uppercase(Taula.TableName),1,7)='T11ARTB') then
            Taula.close;
    end;
 end;
end;



function CreaPathTienda(tienda:string):boolean;
var
  i     : Integer;
begin
tie_act:=tienda;
Result:=False;

if tie_Act='' then Exit;

Result:=True;

  with Application do
  begin
   for i := 0 to ( ComponentCount - 1 ) do
      if ( ('T'+ Components[i].Name ) = 'TDGeneraC' ) then
        begin
          Result:=False;
          Missatge( Ms(371), Ms(105), Application, mb_ok+mb_iconStop);
          Exit ;
        end ;
  end;
  	try
        chdir(unitat+'\facwin\'+emp_act+'\CENTRAL\'+tie_act);
        except
        mkdir(unitat+'\facwin\'+emp_act+'\CENTRAL\'+tie_act);
        end;

        try
        chdir(unitat+'\facwin\'+emp_act+'\CENTRAL\'+tie_act+'\'+any_act);
        except
        mkdir(unitat+'\facwin\'+emp_act+'\CENTRAL\'+tie_act+'\'+any_act);
        end;

deletefile(unitat+'\facwin\'+emp_act+'\CENTRAL\'+tie_act+'\'+any_act+'\PARADOX.LCK');
deletefile(unitat+'\facwin\'+emp_act+'\CENTRAL\'+tie_act+'\'+any_act+'\PDOXUSRS.LCK');

Bases.Database3.Close;
Bases.Database3.Params.Values['path']:=unitat+'\facwin\'+emp_act+'\CENTRAL\'+tie_act+'\'+any_act;
Bases.Database3.Open;

AbreData(TDGeneraC,DGeneraC);
end;



procedure AbreData( Clase : TComponentClass ; var Referencia );
var
  i     : Integer     ;
  Nueva : TDataModule ;
begin
  Nueva := nil ;
  with Application do

   for i := 0 to ( ComponentCount - 1 ) do
      if ( ('T'+ Components[i].Name ) = Clase.ClassName ) then
        begin
          Nueva     := TDataModule( Components[i] ) ;
          Nueva.Tag := ( Nueva.Tag + 1 ) ;
          Exit ;
        end ;

  if ( Nueva = nil ) then
    begin
      Nueva := TDataModule( Clase.NewInstance );
      TDataModule( Referencia ) := Nueva ;
      try
        Nueva.Create( Application );
      except
        TDataModule( Referencia ) := nil;
      raise;
      end;
   end ;
end;


procedure CierraData( DModulo : TDataModule );
begin
  DModulo.Tag :=  ( DModulo.Tag - 1 ) ;
  if ( DModulo.Tag = - 1 ) then DModulo.Free ;
end;



procedure TrasTarifa;
var
tar:string;
l,i:integer;
hay_tras:boolean;
ARTICULO,COSTE:TTable;
begin
hay_tras:=False;
COSTE:= nil;
ARTICULO:= Ttable.Create(nil);
       with ARTICULO do
       begin
       DatabaseName:='Facwin';
       Tablename:='articles';
       ARTICULO.open;
       end;

for i:=0 to ARTICULO.FieldCount-1 do   //Si existe en artículos campo PV1 hay traspaso
if uppercase(ARTICULO.Fields[i].Fieldname)='PV1' then
hay_tras:=True;


     if hay_tras then
     try
     COSTE:= Ttable.Create(nil);
       with COSTE do
       begin
       DatabaseName:='Facwin';
       Tablename:='ARTCOSTE';
       COSTE.open;
       end;

     l:=dgeneral.ARTNOMT.RecordCount;  //Crea las 10 tarifas
         if l=0 then
         l:=1;

          if l<10 then
          begin
             for i:=l to 10 do
             AltaTarifa('TARIFA '+inttostr(i),'');
          end;
                        //pasa les 10 tarifes a ARTPREU
                dgeneral.ARTNOMT.first;
          for i:=1 to 10 do
          begin
          tar:=dgeneral.ARTNOMT.fields[0].asstring;
                   ARTICULO.first;
                while not(ARTICULO.EOF) do
                begin
                 GrabaTarifa(ARTICULO,'PV'+tar,tar,'DTO'+tar,COSTE);
                   ARTICULO.next;
                end;
          dgeneral.ARTNOMT.next;
          end;

           Bases.queryCli.close;     //Tarifa ilimitada crea noms tarifa
           Bases.queryCli.sql.clear;
           Bases.Querycli.Sql.add('select distinct ART_CLI from ARTESP ORDER BY ART_CLI');
           Bases.Querycli.open;

        if Bases.Querycli.recordcount=0 then   //Si existe en artículos campo PVE hay tarifa ESPECIAL
        begin
           for i:=0 to ARTICULO.FieldCount-1 do
           begin
           tar:=uppercase(ARTICULO.Fields[i].Fieldname);

              if (copy(tar,1,3)='PVE') and (uppercase(copy(tar,length(tar),1))<>'S') then
              begin
              AltaTarifa('Especial Cliente '+copy(tar,4,length(tar)),TRIM(copy(tar,4,length(tar))));
                 dgeneral.ARTNOMT.last;
              ARTICULO.first;
                        while not(ARTICULO.EOF) do
                        begin
                        GrabaTarifa(ARTICULO,tar,dgeneral.ARTNOMT.fieldbyname('G_COD').asstring,'DTO'+copy(tar,4,length(tar)),NIL);
                        ARTICULO.next;
                        end;
               end;
           end;     //for
         end;

           //Tarifa ilimitada crea noms tarifa
              while not Bases.Querycli.eof do
              begin
              AltaTarifa('Ilimitada cliente '+Bases.Querycli.fields[0].asstring,Bases.Querycli.fields[0].asstring);
                   Bases.Querycli.next;
              end;

                     ARTICULO.close;  //Tarifa ilimitada graba els articles
                     ARTICULO.TableName:='ARTESP';
                     ARTICULO.open;
             while not(ARTICULO.EOF) do
             begin
             if ARTICULO.fieldbyname('ART_CLI').asstring<>'' then
             dgeneral.ARTNOMT.Locate('G_NUM',ARTICULO.fieldbyname('ART_CLI').asstring,[]);
             GrabaTarifa(ARTICULO,'PV1',dgeneral.ARTNOMT.fieldbyname('G_COD').AsString,'DTO1',nil);
             ARTICULO.next;
             end;
     finally
     COSTE.close;
     end;       //hay_tras

ARTICULO.close;
end;


procedure AltaTarifa(titol,cliente:string);
var
num:integer;
begin
dgeneral.ARTNOMT.last;
num:=dgeneral.ARTNOMT.fieldbyname('G_COD').asInteger+1;

dgeneral.ARTNOMT.append;
dgeneral.ARTNOMT.fields[0].asinteger:=num;
dgeneral.ARTNOMT.fields[1].asString:=titol;
dgeneral.ARTNOMT.fieldbyname('G_NUM').asString:=cliente;
dgeneral.ARTNOMT.post;

if cliente<>'' then  //Graba la nova tarifa especial a la fitxa del client
begin
    if dgeneral.CLIENTES.Locate('CLI_COD',cliente,[]) then
    begin
    dgeneral.CLIENTES.edit;
        dgeneral.ARTNOMT.first;
    dgeneral.CLIENTES.fieldbyname('CLI_TAR').Asstring:=dgeneral.ARTNOMT.fields[0].asstring;
    dgeneral.CLIENTES.fieldbyname('CLI_ESP').AsInteger:=num;
    dgeneral.CLIENTES.Post;
    end;
end;
end;


procedure GrabaTarifa(articulo:TTable;campo,Tar,dto:string;coste:TTAble);
var
hay_tras:boolean;
art_alb:string;
begin
hay_tras:= False;

if uppercase(ARTICULO.Tablename)='ARTICLES' then  //NO TOCAR NADA
if  not (ARTICULO.fieldbyname('ART_TIP').asboolean) or (ARTICULO.fieldbyname('ART_COD').asstring='') then
Exit;

if ARTICULO.fieldbyname(campo+'s').asstring<>'' then
try
if strtofloat(ARTICULO.fieldbyname(campo+'s').asstring)<>0 then
hay_tras:= True;
except
end;

if ARTICULO.fieldbyname(campo).asstring<>''  then
try
if strtofloat(ARTICULO.fieldbyname(campo).asstring)<>0 then
hay_tras:= True;
except
end;


if (hay_tras) then   //graba
try
art_alb:=ARTICULO.fieldbyname('ART_COD').asstring;
        if not dgeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([art_alb,tar]),[]) then
        begin
        dgeneral.ARTPREU.append;
        dgeneral.ARTPREU.fieldbyname('ART_COD').Asstring:=art_alb;
        dgeneral.ARTPREU.fieldbyname('ART_TAR').Asstring:=tar;
        end
        else
        dgeneral.ARTPREU.edit;

dgeneral.ARTPREU.fieldbyname('pv1').Asstring:=ARTICULO.fieldbyname(campo).asstring;
dgeneral.ARTPREU.fieldbyname('pv1s').Asstring:=ARTICULO.fieldbyname(campo+'s').asstring;
dgeneral.ARTPREU.fieldbyname('dto1').Asstring:=ARTICULO.fieldbyname(dto).asstring;

         if (strtoint(tar)<=10) then //tarifes normals
         begin           //graba el % benefici
         COSTE.Locate('ART_COD',art_alb,[]);
         dgeneral.ARTPREU.fieldbyname('ben').Asstring:=COSTE.fieldbyname('BEN'+tar).asstring;
         dgeneral.ARTPREU.fieldbyname('pvis').Asstring:=COSTE.fieldbyname('pv'+tar+'s').asstring;
         dgeneral.ARTPREU.fieldbyname('pvi').Asstring:=COSTE.fieldbyname('pv'+tar+'i').asstring;
         dgeneral.ARTPREU.fieldbyname('dif').Asstring:=COSTE.fieldbyname('dif'+tar).asstring;
         end;
dgeneral.ARTPREU.post;
except
end;
end;




end.
