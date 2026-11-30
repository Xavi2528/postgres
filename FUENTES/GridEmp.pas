unit GridEmp;

interface

{$WARN UNIT_PLATFORM OFF}

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, ExtCtrls, Grids, DBGrids, DB,   utils, Ucrear,Variants,
  FileCtrl, DBTables;

   var
   AnyNou,EmpNueva,AnyZoom:string;
   todas:Integer;

type
    TFrmGridEmp = class(TForm)
    DBGrid1: TDBGrid;
    Panel2: TPanel;
    Salir: TSpeedButton;
    Zoom: TSpeedButton;
    btnAnular: TSpeedButton;
    Nueva: TSpeedButton;
    btnSelecciona: TSpeedButton;
    FileListBox1: TFileListBox;
    FileListBox2: TFileListBox;
    FileAny: TListBox;
    Label3: TLabel;
    Query1: TQuery;
    DataSource1: TDataSource;
    EMPRESAC: TTable;
    DATAEMPRESAC: TDataSource;
    FileLC: TFileListBox;
    GSERIE: TTable;
    DataGserie: TDataSource;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
     procedure SalirClick(Sender: TObject);
    procedure nuevaClick(Sender: TObject);
    procedure zoomClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure btnseleccionaClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure DataSource1DataChange(Sender: TObject; Field: TField);
  private
    { Private declarations }
  Taula: TTable;
  procedure VerEmpAct;
  procedure CambioAny;
  public
    { Public declarations }
  end;

var
    FrmGridEmp: TFrmGridEmp;

implementation

{$R *.DFM}
uses DataBases, Idiomas, Empresas, DmAlbara, DmGeneral, General, DGenCen;


procedure TFrmGridEmp.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
DBGrid1DblClick(Sender);
	if (key = #27) then
	close;
end;



procedure TFrmGridEmp.SalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmGridEmp.nuevaClick(Sender: TObject);
begin
if not Bases.Acceso.fieldbyname('EM_SER').asboolean then
begin
missatge(Ms(71),Ms(105),application,mb_ok+mb_iconexclamation);
Exit;
end;
  empNueva:='';
  MostrarPAnt(TfrmEmpresa);
  VerEmpAct;
end;



procedure TFrmGridEmp.zoomClick(Sender: TObject);
var
L:integer;
any1:string;
hay_act:boolean;
begin
hay_act:=False;

  for L:=0 to FileAny.Items.Count-1 do
  begin
   if FileAny.Selected[L] then
   any1:=trim(FileAny.items[L]);
      if trim(FileAny.items[L])=any_act then
      hay_act:=True;
  end;
      if (any1='') then    { No hi ha any seleccionat }
      begin
          if (hay_Act) then        { si no hi ha ANY seleccionat agafa l'actual}
          any1:=any_Act
          else
          begin
          Missatge(Ms(168),Ms(105),Application, mb_ok+mb_iconHand);
          Exit;
          end;
      end;

       EmpNueva:=Query1.Fields[0].AsString;
  AnyZoom:=any1;
  todas:= -1;
         MostrarPAnt(TfrmEmpresa);

     if todas<>-1 then     //CAMBIO AÑO
       if (AnyZoom<>'') and (AnyNou>AnyZoom) then
       CambioAny;       // COPIA ELS ARXIUS principals al nou any

  VerEmpAct;
end;



procedure TFrmGridEmp.VerEmpAct;
begin
query1.close;
query1.open;
query1.Locate('em_cod',emp_act,[]);
end;


procedure TFrmGridEmp.CambioAny;
var
total,L,n:Integer;
pathOri,Apath,pathAnt,AnyAnt,EmpAnt:string;
begin
Taula := Bases.EMPRESA;

pathOri:= unitat+'\facwin\'+EmpNueva+'\'+AnyZoom;
AnyAnt:=any_act;
EmpAnt:=emp_act;

EMPRESAC.TableName :=unitat+'\facwin\EMPRESA.db';
EMPRESAC.Open;

 Screen.Cursor := crHourGlass;

   Query1.First;
while not (Query1.eof) do
begin
if todas<>6 then        //Nomès canvi d'any a la botiga l'actual
Query1.last
else
EmpNueva:= Query1.fieldbyname('EM_COD').asString;

Apath:=unitat+'\facwin\'+EmpNueva+'\'+AnyNou;
pathAnt:=unitat+'\facwin\'+EmpNueva+'\'+AnyZoom;

      if not fileexists( uppercase(Apath+'\ARTICLES.DB')) and
               fileexists( uppercase(pathAnt+'\ARTICLES.DB')) then
      try
          if not Taula.locate('EM_COD'+';'+'EM_ANY',vararrayof([EmpNueva,AnyNou]),[]) then
          begin
          EMPRESAC.append;
          EMPRESAC.fieldbyname('EM_ANY').asstring:=AnyNou;

             Taula.Locate('EM_COD'+';'+'EM_ANY',vararrayof([EmpNueva,AnyZoom]),[]);
             for L:=0 to Taula.FieldCount-1 do
              if uppercase(Taula.fields[L].fieldname)<>'EM_ANY' then
              EMPRESAC.fieldbyname(Taula.fields[L].fieldname).asstring:=Taula.fields[L].asstring;

          EMPRESAC.FieldByName('g_fei').asstring:='01/01/'+AnyNou;
          EMPRESAC.FieldByName('g_fef').asstring:='31/12/'+AnyNou;
          EMPRESAC.Fieldbyname('G_APUA').asInteger:=0;
          EMPRESAC.Fieldbyname('G_APUB').asInteger:=0;
          EMPRESAC.post;
          end;

      try
       chdir(unitat+'\facwin\'+EmpNueva);
       mkdir(Apath);                              {crea el directori de l'any}

               FileLC.Mask:=pathAnt+'\G*.*';      //GRUPS
       for n:=0 to FileLC.Items.Count-1 do
       copyfile(Pchar(pathAnt+'\'+FileLC.items[n]),Pchar(Apath+'\'+FileLC.items[n]),False);

               FileLC.Mask:=pathAnt+'\ART*.*';    //ARTICLES,ARTGRU,ARTCLI,ETC
       for n:=0 to FileLC.Items.Count-1 do
         if uppercase(FileLC.items[n])<>'ARTCONF.DB' then
         copyfile(Pchar(pathAnt+'\'+FileLC.items[n]),Pchar(Apath+'\'+FileLC.items[n]),False);

               FileLC.mask:=pathAnt+'\T3*.*';
         for n:=0 to FilelC.Items.Count -1 do
         copyfile(Pchar(PathAnt+'\'+filelC.Items[n]),Pchar(Apath+'\'+filelC.Items[n]),false);

               FileLC.mask:=pathAnt+'\T11*.*';
         for n:=0 to FilelC.Items.Count -1 do
         copyfile(Pchar(PathAnt+'\'+filelC.Items[n]),Pchar(Apath+'\'+filelC.Items[n]),false);

           FileLC.mask:=pathAnt+'\T4*.*';
         for n:=0 to FilelC.Items.Count -1 do
         copyfile(Pchar(PathAnt+'\'+filelC.Items[n]),Pchar(Apath+'\'+filelC.Items[n]),false);

       copyfile(Pchar(PathAnt+'\Tiva.db'),Pchar(Apath+'\Tiva.db'),false);
       copyfile(Pchar(PathAnt+'\almacen.db'),Pchar(Apath+'\almacen.db'),false);
       copyfile(Pchar(PathAnt+'\BANCO.db'),Pchar(Apath+'\BANCO.db'),false);
       copyfile(Pchar(PathAnt+'\FPAGO.db'),Pchar(Apath+'\FPAGO.db'),false);
       copyfile(Pchar(PathAnt+'\confrep.db'),Pchar(Apath+'\confrep.db'),false);
       copyfile(Pchar(PathAnt+'\repres.db'),Pchar(Apath+'\repres.db'),false);
       copyfile(Pchar(PathAnt+'\vehiculo.db'),Pchar(Apath+'\vehiculo.db'),false);
       copyfile(Pchar(PathAnt+'\reparte.db'),Pchar(Apath+'\reparte.db'),false);
       copyfile(Pchar(PathAnt+'\SUBCTA.DB'),Pchar(Apath+'\SUBCTA.DB'),false);
       copyfile(Pchar(PathAnt+'\SUBCTA.px'),Pchar(Apath+'\SUBCTA.px'),false);
       copyfile(Pchar(PathAnt+'\SUBDIARI.DB'),Pchar(Apath+'\SUBDIARI.DB'),false);

               FileLC.Mask:=pathAnt+'\CLI*.*';
       for n:=0 to FileLC.Items.Count-1 do
       copyfile(Pchar(pathAnt+'\'+FileLC.items[n]),Pchar(Apath+'\'+FileLC.items[n]),False);

               FileLC.Mask:=pathAnt+'\P*.*';      //PROVEED, PREDE, ETC
       for n:=0 to FileLC.Items.Count-1 do
       copyfile(Pchar(pathAnt+'\'+FileLC.items[n]),Pchar(Apath+'\'+FileLC.items[n]),False);

              // Prepara para trabajar con la tarifa inicial PV1 y el resto lo pone a 0
              // para no tener problemas
          if fileexists(uppercase(pathAnt+'\ARTCONF.DB')) then
          begin
          Bases.Query3.close;
          Bases.Query3.sql.clear;
          Bases.Query3.sql.add('SELECT * FROM '+'"'+pathAnt+'\ARTCONF.DB"');
          Bases.Query3.OPEN;

            total:=0;
          for n:=1 to 8 do
          begin
     	    if ( Bases.Query3.fieldbyname('ART_FEC'+Inttostr(n)).asString<>'') then
            INC(total);
          end;
               if total>1 then
               begin
                  Bases.Query3.close;
                  Bases.Query3.sql.clear;
                  Bases.Query3.sql.add('UPDATE '+'"'+Apath+'\ARTPREU.DB"');
                  Bases.Query3.sql.add('SET PV1='+'PV'+inttostr(total));
                  Bases.Query3.sql.add(',PV1s='+'PV'+inttostr(total)+'s');
                  Bases.Query3.sql.add(',DTO1='+'DTO'+inttostr(total));
                  Bases.Query3.ExecSql;

                  for n:=2 to 8 do
                  begin
                  Bases.Query3.close;
                  Bases.Query3.sql.clear;
                  Bases.Query3.sql.add('UPDATE '+'"'+Apath+'\ARTPREU.DB"');
                  Bases.Query3.sql.add('SET PV'+inttostr(n)+'=""');
                  Bases.Query3.sql.add(',PV'+inttostr(n)+'s=""');
                  Bases.Query3.sql.add(',DTO'+inttostr(n)+'=""');
                  Bases.Query3.ExecSql;
                  end;
               end;
           end;
             // Pone el Contador de las Series a 0
               Gserie.DatabaseName:=Apath;
               Gserie.open;
                	While not Gserie.eof do
                        begin
                           Gserie.Edit;
                        Gserie.fieldbyname('G_ALB').asstring:='0';
                        Gserie.fieldbyname('G_ALBC').asstring:='0';
                        Gserie.fieldbyname('G_FAC').asstring:='0';
                        Gserie.fieldbyname('G_FC').asstring:='0';
                        Gserie.fieldbyname('G_PED').asstring:='0';
                           Gserie.post;
                           Gserie.Next;
                        end;
               Gserie.Close;
       except
       end;
                //Si te botigues crea el nou any
       Bases.Query3.close;
       Bases.Query3.sql.clear;
       Bases.Query3.sql.add('SELECT EM_COD,EM_MES FROM '+'"'+unitat+'\facwin\'+EmpNueva+'\T49TEN.DB"');
       Bases.Query3.OPEN;
            any_act:=AnyNou;
            emp_act:=EmpNueva;
        while not (Bases.Query3.eof) do
        begin
           CreaPathTienda(Bases.Query3.fields[0].ASstring);
           CierraData(DGeneraC); //no tocar

         if Bases.Query3.fieldbyname('EM_MES').asBoolean then
         begin
         copyfile(Pchar(unitat+'\facwin\'+EmpNueva+'\CENTRAL\'+Bases.Query3.fields[0].ASstring+'\'+AnyZoom+'\T34MES.db'),Pchar(unitat+'\facwin\'+EmpNueva+'\CENTRAL\'+Bases.Query3.fields[0].ASstring+'\'+AnyNou+'\T34MES.db'),false);
         copyfile(Pchar(unitat+'\facwin\'+EmpNueva+'\CENTRAL\'+Bases.Query3.fields[0].ASstring+'\'+AnyZoom+'\T34MES.PX'),Pchar(unitat+'\facwin\'+EmpNueva+'\CENTRAL\'+Bases.Query3.fields[0].ASstring+'\'+AnyNou+'\T34MES.PX'),false);
         end;
              Bases.Query3.Next;
        end;
             any_act:=AnyAnt;
             emp_act:=EmpAnt;
       finally
       chdir(path_treball);
       end;

Query1.Next;
end;
 Screen.Cursor := crDefault;
   EMPRESAC.close;
   Missatge(Ms(179),Ms(105),Application, mb_ok+mb_iconstop);
end;



procedure TFrmGridEmp.BtnAnularClick(Sender: TObject);
var
l,i,boton:integer;
any,codi:string;
begin
codi:=query1.Fields[0].asstring;

	if Bases.Acceso.fieldbyname('Em_ser').asBoolean<>True then
	begin      { Sólo Puede Borrar las Emnpresas El servidor }
	missatge(Ms(71),Ms(105),application,mb_ok+mb_iconexclamation);
        exit;
	end;

    for L:=0 to FileAny.Items.Count-1 do
    begin
      if FileAny.Selected[L] then
      any:=trim(FileAny.items[L]);
    end;
        if (any='') then        {no hi ha res seleccionat}
        begin
        Missatge(Ms(168),Ms(105),Application, mb_ok+mb_iconHand);
        Exit;
        end;

if (any=any_act) and (codi=emp_act) then
exit;

  boton:=missatge(Query1.fieldbyname('EM_NOM').asstring+' '+Ms(216)+' '+any+' '+Ms(106),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2);

    if boton=6  then
     	if missatge(Ms(119)+' '+codi+Ms(217),Query1.fieldbyname('EM_NOM').asstring+' '+Ms(216)+' '+any,application,mb_yesno +mb_iconexclamation)=mryes then
        begin
       Screen.Cursor := crHourGlass;
        try   {*Si el directorio del año ha sido creado*}
    	   filelistbox1.directory:=unitat+'\facwin\'+codi+'\'+any;
               for I:=0 to filelistbox1.Items.count-1 do
	       deletefile(unitat+'\facwin\'+codi+'\'+any+'\'+filelistbox1.Items[i]);

	   filelistbox1.directory:=unitat+'\facwin\'+codi; {datos}
           filelistbox2.directory:=unitat+'\facwin\'+codi; {directori}

		   if filelistbox2.Items.count=3 then { No Hi ha mes anys }
		   begin
    	    	   chdir(unitat+'\facwin\'+codi);
		       rmdir(unitat+'\facwin\'+codi+'\'+any);
        	         for I:=0 to filelistbox1.Items.count-1 do
		         deletefile(unitat+'\facwin\'+codi+'\'+filelistbox1.Items[I]);
        	   chdir(unitat+'\facwin\');
                   rmdir(unitat+'\facwin\'+codi);
	           end
	           else
       		   begin     {  Hi ha mes anys }
       		    chdir(unitat+'\facwin\'+codi);
	       	    rmdir(unitat+'\facwin\'+codi+'\'+any);
        	    end;

      	 if bases.empresa.locate('em_cod'+';'+'em_any',vararrayof([codi,any]),[locaseInsensitive]) then
         bases.empresa.delete;
         except
         missatge(Ms(218),Ms(105),application,mb_ok + mb_iconexclamation);
         end;
     Screen.Cursor := crDefault;
     VerEmpAct;
     end;
end;



procedure TFrmGridEmp.DBGrid1DblClick(Sender: TObject);
var
L:integer;
emp1,any1:string;
hay_act:boolean;
begin
	if frm_general.mdiChildcount>1 then
	begin
	Showmessage(Ms(371));
	Exit;
	end;

hay_act:=False;
emp1:=Query1.fields[0].asstring;

    for L:=0 to FileAny.Items.Count-1 do
    begin
      if FileAny.Selected[L] then
      any1:=trim(FileAny.items[L]);
        if trim(FileAny.items[L])=any_act then
        hay_act:=True;
    end;

      if (any1='') then    { No hi ha any seleccionat }
      begin
          if (hay_Act) then      { si no hi ha ANY seleccionat agafa l'actual}
          any1:=any_Act
          else
          begin
          Missatge(Ms(168),Ms(105),Application, mb_ok+mb_iconHand);
          Exit;
          end;
      end;

if missatge('Seleccionar Empresa '+ emp1 +' - '+Query1.Fieldbyname('em_nom').asstring
        +' - '+any1+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
begin
     	 { Canvi d'any i Empresa }
        with Bases do
        begin
    	Acceso.Edit;
	Acceso.fieldbyname('em_emp').asstring:=emp1;
	Acceso.fieldbyname('em_any').asstring:=any1;
	Acceso.Post;

         if (frm_general.Term<>'') then      // Hay Terminal Server
         try
          Terminal.locate('EM_TER',frm_general.Term,[]);
          Terminal.Edit;
	  Terminal.fieldbyname('em_emp').asstring:=emp1;
	  Terminal.fieldbyname('em_any').asstring:=any1;
          Terminal.Post;
         except
         end;
             any_act:=any1;
        CierraData(DGeneral) ;
    	BasesCreate(Sender);
        end;
Close;
end;
end;




procedure TFrmGridEmp.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Bases.CanviIdi;
Action:=CaFree;
end;

procedure TFrmGridEmp.btnseleccionaClick(Sender: TObject);
begin
DBGrid1DblClick(Sender);
end;


procedure TFrmGridEmp.FormCreate(Sender: TObject);
begin
Zoom.Caption:='Crear '+Ms(216)+'/Modificar';
Label3.Caption:=Ms(116);
Btnanular.Caption:=Ms(177);
Nueva.Caption:=Ms(280);

query1.close;
query1.sql.clear;
query1.sql.add('select distinct EM_COD,EM_NOM FROM "'+unitat+'\FACWIN\EMPRESA.db" ORDER BY EM_COD');
Query1.open;
        Query1.Locate('EM_COD',emp_act,[]);

caption:=Ms(119);
end;


procedure TFrmGridEmp.DataSource1DataChange(Sender: TObject;
  Field: TField);
var
emp1:string;
begin
emp1:=Query1.fieldbyname('EM_COD').asstring;
FileAny.Clear;

    bases.query1.close;
    bases.query1.sql.clear;
    bases.query1.sql.add('select EM_ANY FROM "'+unitat+'\FACWIN\EMPRESA.db"');
    Bases.Query1.sql.add('WHERE (EM_COD'+'='''+Emp1+''') ORDER BY EM_ANY');
    bases.query1.open;
     while not( bases.query1.EOF) do
     begin
    	FileAny.Items.Add( bases.query1.Fieldbyname('EM_ANY').asstring);
      bases.query1.Next;
    end;
end;


end.

