unit TrasCon;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, Editdate, buscar1, DBGrids,Variants;


type
  TFrmTrasCon = class(TForm)
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnBuscar: Tbuscar1;
    DBGrid1: TDBGrid;
    BtnSt: TSpeedButton;
    QueryCli: TQuery;
    DSCli: TDataSource;
    Panel4: TPanel;
    CheckPor: TRadioGroup;
    Panel5: TPanel;
    Label14: TLabel;
    BoxSerie: TCheckBox;
    DBSerie: TDBLookupComboBox;
    Label10: TLabel;
    Label6: TLabel;
    Edit4: TEditDate;
    Edit1: TEditDate;
    Label3: TLabel;
    Label12: TLabel;
    Label13: TLabel;
    Label5: TLabel;
    Label4: TLabel;
    Label7: TLabel;
    Edit2: TEdit;
    Edit3: TEdit;
    BtnOk: TSpeedButton;
    Query1: TQuery;
    DataSource1: TDataSource;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure Edit1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit1Exit(Sender: TObject);
    procedure Edit4Exit(Sender: TObject);
    procedure DBGrid1Enter(Sender: TObject);
    procedure DBGrid1Exit(Sender: TObject);
    procedure BtnDstClick(Sender: TObject);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure Edit2Enter(Sender: TObject);
    procedure BoxSerieClick(Sender: TObject);
    procedure CheckPorClick(Sender: TObject);
    procedure Edit2Exit(Sender: TObject);
    procedure DBGrid1TitleClick(Column: TColumn);
    procedure BtnOkClick(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
    TaulaTras,Taula,Taula1:Ttable;
    anyc,contra,fecha,Camp,Centro,Clave,Factu,NomDes:String;
    tot_deb,tot_hab:real;
    N:Integer;
    NomDSource:TDataSource;
    function CreaQuery:boolean;
    function PasarFra(linf:string):boolean;
    procedure Grabar(Cta:string;c_deb:Integer;import:real;Tipo:Integer);

public
    { Public declarations }
 end;

var
     FrmTrasCon: TFrmTrasCon;

implementation

{$R *.DFM}
uses Idiomas,Ucrear, DmGeneral, DmAlbara, DataBases,
  DmCompra, DmContab;


procedure TFrmTrasCon.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
    if (key = #27) then
    close;
end;


procedure TFrmTrasCon.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) and (Btnbuscar.Enabled=True) then
 Btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmTrasCon.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmTrasCon.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmTrasCon.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconexclamation);
end;


procedure TFrmTrasCon.FormCreate(Sender: TObject);
begin
AbreData( TDMalbaran,DMAlbaran);
AbreData( TDMcompras,DMCompras);
AbreData( TDMConta,DMConta);
       {Se situa en la empresa por si acaso }
   Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[]);
TaulaTras:=Bases.TRASAPUN;
  boxSerie.caption:=Ms(141);
	  Bases.Gserie.First;
	  DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;
caption:=Ms(416);
  checkPor.items.Add(Ms(407)+ Ms(396));
  checkPor.items.Add(Ms(43));
  checkPor.items.Add(Ms(412));
  checkPor.items.Add(Ms(407)+Ms(395));
  checkpor.itemindex:=0;

dbgrid1.Columns[1].title.Caption:=Ms(288);
dbgrid1.Columns[2].title.caption:=Ms(197);
dbgrid1.Columns[3].title.Caption:=Ms(0);
dbgrid1.Columns[4].title.caption:=Ms(36);

   edit1.text:=Bases.Empresa.fieldbyname('G_FEI').asstring;
   edit4.text:=Bases.Empresa.fieldbyname('G_FEF').asstring;

    label3.caption:=Ms(197);
    label7.caption:=Ms(0);
    Label12.Caption := '';
    Label13.Caption := '';
end;


procedure TFrmTrasCon.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);
CierraData(DmCompras);
CierraData(DMConta);
Action:=caFree;
end;


procedure TFrmTrasCon.Edit1Exit(Sender: TObject);
begin
label12.caption:=Ms(24+DayofWeek(strTodate(edit1.text)));
end;


procedure TFrmTrasCon.Edit4Exit(Sender: TObject);
begin
label13.caption:=Ms(24+DayofWeek(strTodate(edit4.text)));
end;


procedure TFrmTrasCon.DBGrid1Enter(Sender: TObject);
begin
Panel4.enabled:=False;
keypreview:=False;
end;


procedure TFrmTrasCon.DBGrid1Exit(Sender: TObject);
begin
keypreview:=True;
end;



function TFrmTrasCon.CreaQuery:Boolean;
var
st_select:string;
begin
result:=true;
camp:='cli_cod';

Taula1:=NomdSource.dataset as TTable;
st_select:='alb_clave,alb_num,alb_fec,alb_cli,alb_pts';
st_select:=st_select+',alb_cta,alb_serie';

if (checkPor.Itemindex=1) or (checkPor.Itemindex=2) then   { Cobro/Pago }
begin
dbgrid1.Columns[0].fieldName:='ALB_REM';
dbgrid1.Columns[0].title.caption:='Remesa';
st_select:=st_select+',ALB_FACT,ALB_REM,ALB_ANY,ALB_ANYT';
end
else
begin
dbgrid1.Columns[0].fieldName:='ALB_SERIE';
dbgrid1.Columns[0].title.caption:='Serie';
end;
	if checkPor.Itemindex<2 then
	begin
	camp:='g_cod';
        st_select:=st_select+',G_des as cli_raz';
	end
        else
        st_select:=st_select+',cli_raz';

Querycli.sql.clear;
  if (checkPor.Itemindex=1) or (checkPor.Itemindex=2)  then
  Querycli.sql.add('SELECT '+st_select+' FROM ":FACEMP:'+Taula.Tablename+'",":FACWIN:'+Taula1.Tablename+'"'+' WHERE (alb_cli='+camp+')')
  else
  Querycli.sql.add('SELECT '+st_select+' FROM '+Taula.Tablename+','+Taula1.Tablename+' WHERE (alb_cli='+camp+')');

Querycli.sql.add('AND ( ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
Querycli.sql.add('AND ( ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit4.text))+'")');
st_select:=' AND ALB_CONT =""';

   if (CheckPor.itemindex=1) or (checkpor.itemindex=2) then        //Pago/cobro
   st_select:=st_select+' AND ALB_CTA<>"" AND ALB_ANYT='+any_act;

   if not (BoxSerie.Checked) and (Dbserie.KeyValue<>null) then
   st_select:=st_select+' AND (ALB_SERIE='''+Dbserie.Text+''')';

   	if (edit2.text<>'') and (edit3.text<>'') then
        begin
        st_select:=st_select+' AND ('+Camp+'>= '''+edit2.text+''')';
        st_select:=st_select+' AND ('+Camp+'<= '''+edit3.text+''')';
        end;

   Querycli.SQL.Add(st_select);
   Querycli.SQL.Add(' Order by '+dbgrid1.Columns[0].fieldName+',ALB_FEC');
   Querycli.open;
    if Querycli.Eof then // no hay datos
    begin
    Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
    panel4.visible:=True;
    result:=False;
    end;
end;


procedure TFrmTrasCon.BtnDstClick(Sender: TObject);
Begin
If not CreaQuery then
Edit1.setfocus
else
Dbgrid1.setfocus;
end;



procedure TFrmTrasCon.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#27 then
begin
Querycli.close;
Panel4.enabled:=True;
Edit1.setfocus;
end;
end;


procedure TFrmTrasCon.Edit2Enter(Sender: TObject);
begin
    BtnBuscar.Datasource:=Nomdsource;
    BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field :=(Nomdsource.dataset as TTable).Fields[1];
        BtnBuscar.enabled:=True;
end;

procedure TFrmTrasCon.BoxSerieClick(Sender: TObject);
begin
Dbserie.Visible :=not Boxserie.Checked;
end;


procedure TFrmTrasCon.CheckPorClick(Sender: TObject);
begin
case Checkpor.itemindex of
    0:	Taula:=DMCompras.Facmc;
    1: 	Taula:=DMCompras.Facrem;
    2:	Taula:=Dmalbaran.Facrec;
    3: 	Taula:=Dmalbaran.Faccabc;
end;
     if Checkpor.itemindex<2 then
	Nomdsource:=Dgeneral.Dataprov
     else
	Nomdsource:=Dgeneral.DataCli;
 end;


procedure TFrmTrasCon.Edit2Exit(Sender: TObject);
begin
    BtnBuscar.enabled:=False;
end;


procedure TFrmTrasCon.DBGrid1TitleClick(Column: TColumn);
begin
with dbgrid1 do
begin
if (querycli.State=dsInactive) then
Exit;
QueryCli.close;
{no tocar el orden sirve para localizar remesas}
  if uppercase(column.FieldName)='ALB_CLAVE' then
  begin
    if (CheckPor.itemindex=1) or (CheckPor.Itemindex=2) then
    Querycli.sql.strings[4]:='Order by alb_rem,alb_serie,ALB_FACT,alb_any,alb_num'
    else
    Querycli.sql.strings[4]:='Order by alb_serie,alb_num';
  end
  else
  Querycli.sql.strings[4]:='Order by '+columns[0].FieldName+','+column.FieldName;
	Querycli.open;
end;
end;


procedure TFrmTrasCon.BtnOkClick(Sender: TObject);
var
facn,I,num_lin,Num_alb,button,L,hay_sel,numDia:Integer;
mes,serie,nom_camp,apunt,cta:string;
acceso,sel:boolean;
begin
acceso:=False;
if (querycli.State=dsInactive) then
Exit;
hay_sel:= DBGrid1.SelectedRows.Count-1;
sel:=False;

if DBGrid1.SelectedRows.Count>0 then
begin
button:=missatge(caption+' '+Ms(368)+'?',Ms(105),application,mb_yesno +MB_ICONQUESTION);
sel:=True;
end
else
begin
button:=missatge(caption+' '+Ms(228)+'?',Ms(105),application,mb_yesno +MB_ICONQUESTION);
hay_sel:= querycli.Recordcount-1;
end;
 if button<>6 then
 Exit;
   if missatge(Ms(99),Ms(105),application,mb_yesno +MB_ICONQUESTION)=6 then
   begin
        for L:=0 to hay_sel do
        begin
	if sel then
        Querycli.Bookmark:=DBGrid1.SelectedRows.items[L];
   	facn:=1;
          Clave:=Querycli.fieldbyname('ALB_CLAVE').asstring;
          anyc:='';

        if (CheckPor.itemindex=1) or (CheckPor.Itemindex=2) then
        begin
        anyc:=Querycli.fieldbyname('ALB_ANY').asString;
        Taula.Locate('ALB_CLAVE'+';'+'ALB_ANY',vararrayof([Clave,anyc]),[])
        end
        else
        Taula.locate( 'Alb_clave', Clave,[]);

    if Taula.fieldbyname('ALB_CONT').asString<>'S' then {no tocar sirve para  no repetir remesa}
    begin
       Taula.Edit;                  {Busca la serie}
                 Serie:='A';
       	         fecha:= Taula.fieldbyname('ALB_FEC').asstring;
        {Fuera de acceso/periodo contab.}
        try
         if (strtodate(fecha)<strtodate(Bases.Empresa.fieldbyname('G_FEI').asstring))
           or (strtodate(fecha)>strtodate(Bases.Empresa.fieldbyname('G_FEF').asstring)) then
	     acceso:=True;
	     If (Bases.Empresa.fieldbyname('G_FEC').asstring<>'')
             and (strtodate(fecha)<strtodate(Bases.Empresa.fieldbyname('G_FEC').asstring)) then
	     acceso:=True;
        except
        end;
            if acceso then
            begin
	    Missatge(Ms(158),Ms(105),Application, mb_ok+mb_iconstop);
            Exit;
            end;

     nomDes:=Ms(241);	{ col.loca Factura }

    Bases.Gserie.locate('G_COD',Taula.fieldbyname('ALB_SERIE').asstring,[]);
     if (trim(Bases.Gserie.fieldbyname('G_NOMF').asString)<>'') then
       if (checkpor.itemindex=2) or (checkpor.itemindex=3) then  {Cobros o Fra.Venda }
     nomDes:=trim(Bases.Gserie.fieldbyname('G_NOMF').asString);   {diferent nom  al les vendes}

  	   if Bases.Gserie.fieldbyname('G_IVA').asBoolean=False then
	   Serie:='B';

         while facn<=2 do
         begin
         if facn=2 then
         Serie:='B';
	        tot_deb:=0;
	        tot_hab:=0;
               if PasarFra(inttostr(facn)) then
               begin
                    { Comprueba cta vacia }
		     TaulaTras.first;
        	      while not TaulaTras.eof Do
                      begin
                         if TaulaTras.fieldbyname('LIN_CTA').asstring='' then
                         begin
	                 Missatge(Ms(288)+' '+Clave+' '+Ms(380)+' '+Ms(389),Ms(105),Application, mb_ok+mb_iconstop);
                         Exit;
                         end;
                      TaulaTras.Next;
                      end;
                    {Cuadre Asiento}
                    if (tot_deb-tot_hab<>0) then
                    begin
                    TaulaTras.last;
                    TaulaTras.edit;
                      if TaulaTras.fieldbyname('LIN_HAB').asfloat<>0 then
                      TaulaTras.fieldbyname('LIN_HAB').asfloat:=TaulaTras.fieldbyname('LIN_HAB').asfloat+(tot_deb-tot_hab)
                      else
                      TaulaTras.fieldbyname('LIN_DEB').asfloat:=TaulaTras.fieldbyname('LIN_DEB').asfloat-(tot_deb-tot_hab);

                      TaulaTras.fieldbyname('LIN_HAB').asString:= FormatNum(7,TaulaTras.fieldbyname('LIN_HAB').asString,totDec,12);
                      TaulaTras.fieldbyname('LIN_DEB').asString:= FormatNum(7,TaulaTras.fieldbyname('LIN_DEB').asString,totDec,12);
                    TaulaTras.post;
                    end;

                numDia:=0;   { no tocar, lin_full lo rellena }
                    {TIPO DE DIARIO, AÑADE OTRO NUMERO}
              if serie='A' then
              begin
                TaulaTras.first;
                  if Dgeneral.SUBDIARI.locate('G_CTA',TaulaTras.fieldByname('LIN_CTA').asstring,[]) then
                  begin
                    if Dgeneral.SUBDIARI.fieldbyname('G_NUM').asstring='' then
                    numDia:=1
                    else
                    numDia:=Dgeneral.SUBDIARI.fieldbyname('G_NUM').asInteger+1;
                             {Busca per tipus diari i nº de doc. }
                           if DmConta.Diario.Locate('LIN_SAL'+';'+'LIN_FULL',vararrayof([Dgeneral.SUBDIARI.Fieldbyname('G_COD').asString,numDia]),[]) then
                           begin            { número repetit, ja existeix }
                           Missatge( Dgeneral.SUBDIARI.fieldbyname('G_DES').asstring+'  Nº Doc. '+inttostr(numDia)+' '+Ms(331),Ms(105)+' '+Ms(240),Application, mb_ok+mb_iconExclamation);
                           exit;
                           end
                           else
                           begin         { Graba el número }
                           Dgeneral.SUBDIARI.Edit;
                           Dgeneral.SUBDIARI.Fieldbyname('G_NUM').asInteger:=numDia;
                               try
        		       Dgeneral.SUBDIARI.Post;
                               except
       		               Dgeneral.SUBDIARI.Post;
        		       end;
                           end;
                    end;
              end;

               try
               Bases.Database1.StartTransaction;  {Pasa a contab.}
                    Bases.Empresa.edit;
     		       num_alb:=Bases.empresa.Fieldbyname('G_APU'+serie).asInteger+1;
		       apunt:= serie+ Trim(Inttostr(num_alb));
   		    Bases.empresa.Fieldbyname('G_APU'+serie).asInteger:=num_alb;
	            Bases.Empresa.Post;
                    		   num_lin:=1;
	          TaulaTras.first;
                  while not TaulaTras.eof Do
                  begin
	          cta:=TaulaTras.fieldByname('LIN_CTA').asstring;
                  mes:=inttostr(strtoint(copy(fecha,4,2)));
                  DmConta.Diario.append;
                    DmConta.Diario.FieldByName('LIN_DOC').AsInteger := Num_alb;
                    DmConta.Diario.FieldByName('LIN_SER').AsString :=serie;
	            DmConta.Diario.FieldByName('LIN_CLAVE').AsString := apunt;
   	            DmConta.Diario.FieldByName('LIN_NUM').AsInteger := num_lin;
			 { Añade campos}
                     for I:=4 to TaulaTras.FieldCount-1 do
	    	     begin
		       	 nom_camp:=TaulaTras.Fields[I].FieldName;
             	     DmConta.Diario.Fieldbyname(nom_camp).asstring:=TaulaTras.Fields[I].asstring;
 		     end;
                      if (DmConta.Diario.FieldByName('lin_cen').AsString<>'')
                         and (dGeneral.GCentro.Locate('G_cod',DmConta.Diario.FieldByName('lin_cen').AsString,[])) then
                      begin
                        for I:=2 to 4 do
                        begin
		        nom_camp:='LIN_'+copy(Dgeneral.Gcentro.Fields[i].FieldName,pos('_',Dgeneral.Gcentro.Fields[i].FieldName)+1,3);
		       	DmConta.Diario.Fieldbyname(nom_camp).asstring:=Dgeneral.Gcentro.fields[i].asstring;
                        end;
                      end;
      	            DmConta.Diario.FieldByName('LIN_GRU').AsString:= mes;

                      if numDia<>0 then  {GRABA EL Nº DOC dels tipus Diari }
                      begin
                      DmConta.Diario.FieldByName('LIN_FULL').AsInteger:= numDia;
                      DmConta.Diario.FieldByName('LIN_SAL').AsInteger := Dgeneral.SUBDIARI.Fieldbyname('G_COD').asInteger;
                      end;

                       if DmConta.Diario.FieldByName('lin_par').AsString='' then
                        DmConta.Diario.FieldByName('lin_par').AsString:=contra;
                    DmConta.Diario.Post;
                        	{Crea los saldos}
	                if not Dmconta.saldos.locate('G_Clave',serie+cta,[]) then
                	begin
        	       	Dmconta.saldos.append;
	       	        Dmconta.saldos.fieldbyname('G_COD').asString:=Cta;
   		        Dmconta.saldos.fieldbyname('G_SERIE').asstring:=serie;
	                Dmconta.saldos.fieldbyname('G_CLAVE').asstring:=serie+cta;
                	end
        	        else
		        Dmconta.saldos.Edit;
			   Dmconta.saldos.fieldbyname('LIN_DEB'+mes).asFloat:= Dmconta.saldos.fieldbyname('LIN_DEB'+mes).asFloat+TaulaTras.fieldByname('LIN_DEB').asfloat;
	        	   Dmconta.saldos.fieldbyname('LIN_HAB'+mes).asFloat:=Dmconta.saldos.fieldbyname('LIN_HAB'+mes).asFloat+TaulaTras.fieldByname('LIN_HAB').asfloat;
		   	Dmconta.saldos.Post;
      	          TaulaTras.next;
                  	Inc(num_lin);
                  end;
                      {Marca los documentos como Pasados a Contab.}
                   if (Checkpor.Itemindex=1) and (Querycli.fieldbyname('ALB_REM').asstring<>'0')
                      or (Checkpor.Itemindex=2) and (Querycli.fieldbyname('ALB_REM').asstring<>'0') then
                   begin
		        Query1.First;
		      while not (Query1.Eof) do
		      begin
	        	Clave:=Query1.fieldbyname('ALB_CLAVE').asstring;
		         Taula.Locate('ALB_CLAVE'+';'+'ALB_ANY',vararrayof([Clave,Query1.fieldbyname('ALB_ANY').asString]),[]);
                         Taula.edit;
	                 Taula.fieldbyname('ALB_CONT').Asstring:='S';
        	         Taula.Post;
                       Query1.Next;
                      end;
                   end
                   else
                      begin
                        if facn=1 then
                        begin
	                Taula.fieldbyname('ALB_CONT').Asstring:='S';
        	        Taula.Post;
                        end;
                      end;
               Bases.Database1.commit;
	       except
		Bases.Database1.RollBack;
                Missatge(Ms(251),Ms(105),Application, mb_ok+mb_iconstop);
                      Querycli.close;
                      Panel4.enabled:=True;
                      exit;
               end;
            end 	{Pasar Fra}
            else
            Exit;
		if (checkPor.itemindex<>3)  { Fra. Venda }
                   or (Taula.fieldbyname('ALB_FACT').asstring<>'2') then
                facn:=2;
                INC(facn);
         end;
       end;
     	if not sel then
        Querycli.Next;
   end;
        Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconstop);
       	Querycli.close;
	Querycli.open;
     end;
end;


function TFrmTrasCon.PasarFra(linf:string):boolean;
var
TaulaArt,Tlineas:TTable;
t_iva,remesa,c_dto:string;
totdto,total:real;
lin,campg:integer;
Tienda,hay_req,hay_lin:boolean;
begin
   Result:=True;
   N:=1;
   Campg:=1;
   total:=0;
	   if linf='1' then
	   linf:='';
try
    TaulaTras.close;
    TaulaTras.EmptyTable;
    TaulaTras.Open;

  if checkPor.itemindex<2 then
  begin
  Tlineas:=DmCompras.facml;
  TaulaArt:=Dgeneral.Artprov;
  Campg:=-1;
  end
  else
  begin
  Tlineas:=Dmalbaran.faclin;
  TaulaArt:=Dgeneral.Articulo;
  end;

Taula1.locate(camp,Querycli.fieldbyname('ALB_CLI').asinteger,[]);
c_dto:=Taula1.fieldbyname('G_CTD').asstring;
centro:=Taula1.fieldbyname('CLI_CEN').asstring;
contra:=Taula.fieldbyname('ALB_CTA').asstring;
factu:=Clave;

     If (Checkpor.ItemIndex=1) or (Checkpor.ItemIndex=2) then
     begin	   { Cobros/pagos }
     remesa:=Querycli.fieldbyname('ALB_REM').asstring;
     c_dto:=Querycli.fieldbyname('ALB_CTA').asstring;

        if remesa<>'0' then                                 { REMESA }
        begin
        Query1.sql.clear;
        Query1.sql.add('select * from '+Taula.Tablename+' where ALB_REM='+remesa);
        Query1.sql.add('AND ALB_ANYT='+any_Act);
        Query1.open;
	      while not (Query1.Eof) do
	      begin
                  total:=total+Query1.fieldbyname('ALB_PTS').Asfloat;
    	      Query1.next;
              end;
         Grabar(c_dto,campg,total,3);    {graba el total cobrat/Pagat}

                   Query1.first;
	      while not (Query1.Eof) do
	      begin
        	 Clave:=Query1.fieldbyname('ALB_CLAVE').asstring;
        	 anyc:=Query1.fieldbyname('ALB_ANY').asstring;
                 factu:=Query1.fieldbyname('ALB_FACP').asstring;
	      Taula1.locate(camp,Query1.fieldbyname('ALB_CLI').asinteger,[]);
	         centro:=Taula1.fieldbyname('CLI_CEN').asstring;

              Taula.Locate('ALB_CLAVE'+';'+'ALB_ANY',vararrayof([clave,anyc]),[]);
                  Grabar(Taula1.fieldbyname('CLI_CON').asstring,campg*-1,Query1.fieldbyname('ALB_PTS').AsFloat,4);
    	      Query1.next;
              end;
         end
         else
         begin
         factu:=Taula.fieldbyname('ALB_FACP').asstring;
       	 Grabar(c_dto,campg,Taula.fieldbyname('ALB_PTS').AsFloat,3);
         Grabar(Taula1.fieldbyname('CLI_CON').asstring,campg*-1,Taula.fieldbyname('ALB_PTS').AsFloat,4);
         end;
     end;

    If (Checkpor.ItemIndex=0) or (Checkpor.ItemIndex=3) then    { Facturas }
    begin
    hay_req:=Taula.fieldbyname('ALB_RE').asboolean;
          if Checkpor.itemindex=0 then	{Dto y total fra.}
          begin
          factu:=Taula.fieldbyname('ALB_VEH').asstring;
  	  centro:=Taula.fieldbyname('ALB_CEN').asstring;
             if Taula.fieldbyname('ALB_DES2').asfloat<>0 then {IRPF}
	     Grabar(Taula1.fieldbyname('CLI_CON').asstring,1,Taula.fieldbyname('ALB_DES2').AsFloat,1);
          end;
	     Grabar(Taula1.fieldbyname('CLI_CON').asstring,campg,Taula.fieldbyname('ALB_PTS'+linf).AsFloat,1);
	     if Taula.fieldbyname('ALB_DES'+linf).Asfloat<>0 then
	     Grabar(c_dto,campg,Taula.fieldbyname('ALB_DES'+linf).Asfloat,0);
         campg:=(campg*-1);

      hay_lin:=Tlineas.Locate('LIN_CLAVE',Clave,[]);

         if linf='' then  {Factura Oficial}
         begin
              while n<=3 do
              begin
              total:=Taula.fieldbyname('ALB_IVA'+inttostr(n)).asFloat;
              t_iva:=Taula.fieldbyname('ALB_TIVA'+inttostr(n)).assTring;
                if t_iva='' then
                t_iva:='0';
              Bases.TIVA.Locate('TPci',t_iva,[]);
                if Checkpor.itemindex=0 then
                begin
	          if (hay_req) then
                  begin
                  total:=total+Taula.fieldbyname('ALB_REQ'+inttostr(n)).asFloat;
                  Grabar(Bases.Tiva.fieldbyname('G_CR1').asstring,campg,total,5);
                  end
                  else
                  Grabar(Bases.Tiva.fieldbyname('G_CV1').asstring,campg,total,2);
                end
                else
                   begin
                   Grabar(Bases.Tiva.fieldbyname('G_CV').asstring,campg,total,2);
                     if Taula.fieldbyname('ALB_REQ'+inttostr(n)).asFloat<>0 then
                     Grabar(Bases.Tiva.fieldbyname('G_CR').asstring,campg,Taula.fieldbyname('ALB_REQ'+inttostr(n)).asFloat,5);
                   end;
	               if not hay_lin then
        	       Grabar(Taula.fieldbyname('ALB_CTA').asstring,campg,Taula.fieldbyname('ALB_BRU'+inttostr(n)).asFloat,3);
		INC(n);
              end;
         end;

   if hay_lin then
   begin				{Factura por lineas}
     while (not(Tlineas.Eof)) and (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave) do
     begin
     tienda:=False;
     lin:=1;

       while lin<=2 do
       begin                               { Sin Iva Incluido/DTO }
           if (Checkpor.ItemIndex=0) then
           begin                { Factures Rebudes }
               if Tlineas.Fieldbyname('LIN_GRU1').Asstring='1' then  { uni*pvp }
               total:=Tlineas.FieldByName('LIN_UNI').asfloat * Tlineas.FieldByName('LIN_PRE').asfloat
               else
               total:=Tlineas.FieldByName('LIN_CAN'+linf).asfloat * Tlineas.FieldByName('LIN_PRE').asfloat;
           end
           else
           begin             {Fres Emeses}
              if lin=1 then
              total:=Tlineas.FieldByName('LIN_CAN'+linf).asfloat * Tlineas.FieldByName('LIN_PRE').asfloat
              else
              total:=(Tlineas.FieldByName('LIN_DEV'+linf).asfloat) * (-1*Tlineas.FieldByName('LIN_PRE').asfloat);
           end;

              total:=strtofloat( FormatNum(7,Floattostr(total),totDec,12));

              if Tlineas.fieldbyname('LIN_ART').asstring='' then    {Texto libre }
              Grabar(Bases.empresa.fieldbyname('EM_CTA').asstring,campg,total,3)
              else
              begin
           	   if (Checkpor.ItemIndex=0) then    { Factures Rebudes }
                   begin
                      if Tlineas.FieldByName('LIN_TEN').AsString<>'' then
                      begin         { Agafa el Centre Cost de la Botiga }
                        tienda:=True;
                      Dgeneral.ARTCLI.locate('ART_COD'+';'+'ART_CLI',vararrayof([Tlineas.fieldbyname('LIN_ART').asstring,Tlineas.fieldbyname('LIN_TEN').asstring]),[]);
                       	 centro:=Dgeneral.ARTCLI.fieldbyname('ART_CEN').asstring;
                      end
                      else
                      begin        { Agafa el Centre Cost }
                      TaulaArt.locate('ART_COD'+';'+'ART_NUM',vararrayof([Tlineas.fieldbyname('LIN_ART').asstring,Tlineas.fieldbyname('LIN_NUMC').asstring]),[]);
        	        centro:=TaulaArt.fieldbyname('ART_CEN').asstring;
                      end;
                   end
	           else
                   begin
	               if Taula.FieldByName('ALB_TIP').AsString= 'T' then
                       begin
        	       total:=(total/(100+Tlineas.fieldbyname('LIN_IVA').asfloat))*100;
        	       total:=strtofloat( FormatNum(7,Floattostr(total),totDec,12));
                       end;
  	           TaulaArt.Locate('ART_COD',Tlineas.fieldbyname('LIN_ART').asstring,[]);
                   end;

                  if total<0 then       { Devoluciones }
                  begin
                       if tienda then    { fras. recibidas CON tienda }
                       begin
                       Grabar(Dgeneral.ARTCLI.fieldbyname('ART_VA').asstring,campg,total,3);
      		       contra:=Dgeneral.ARTCLI.fieldbyname('ART_VA').asstring;
                       end
                       else
                       begin
                       Grabar(TaulaArt.fieldbyname('ART_VA').asstring,campg,total,3);
      		       contra:=TaulaArt.fieldbyname('ART_VA').asstring;
                       end;
                  end
                  else
                  begin
                       if tienda then    { fras. recibidas CON tienda }
                       begin
                       Grabar(Dgeneral.ARTCLI.fieldbyname('ART_CTA').asstring,campg,total,3);
      		       contra:=Dgeneral.ARTCLI.fieldbyname('ART_CTA').asstring;
                       end
                       else
                       begin
                       Grabar(TaulaArt.fieldbyname('ART_CTA').asstring,campg,total,3);
		       contra:=TaulaArt.fieldbyname('ART_CTA').asstring;
                       end;
                  end;
              end;

                  if Tlineas.FieldByName('LIN_DTO').asfloat>0 then
                  begin
	          totdto:=total-((total*Tlineas.FieldByName('LIN_DTO').asfloat)/100);
 		  totdto:= strtofloat( FormatNum(7,Floattostr(totdto),totDec,12));
                  totdto:=total-totdto;
                  totdto:=strtofloat( FormatNum(7,Floattostr(totdto),totDec,12));
	          Grabar(c_dto,(campg)*-1,totdto,0);
                  end;
                  if (Checkpor.itemindex=0) and (Tlineas.FieldByName('LIN_IMP2').asfloat<>0) then
		  begin   {Irpf}
                  total:=(total*Tlineas.FieldByName('LIN_IMP2').asfloat)/100;
	          total:=strtofloat( FormatNum(7,Floattostr(total),totDec,12));
                  Grabar(TaulaArt.fieldbyname('ART_IRC').asstring,-1,total,3);
                  end;
                      INC(lin);

                     if (Checkpor.itemindex=0) then
                     lin:=3;
               end;              {while lin}
	      Tlineas.Next;
         end;
      end; 	//hay_lin
 end;
except
Missatge(Ms(251),Ms(105),Application, mb_ok+mb_iconstop);
Result:=False;
end;
end;


procedure TFrmTrasCon.Grabar(Cta:string;c_deb:Integer;import:real;Tipo:Integer);
var
imp_bus:real;
camp_deb:string;
enc:boolean;
begin
  { Si c_deb=1 graba al Debe
    Si c_deb=-1 graba al Haber }
 if (import=0) then
 begin
    if (copy(cta,1,3)='477') or (copy(cta,1,3)='472') then
    begin
      if Taula.fieldbyname('ALB_BIM'+inttostr(n)).asfloat=0 then
      Exit;
    end
    else
     Exit;
 end;		if c_deb=1 then
                begin
		camp_deb:='LIN_DEB';
		tot_deb:=tot_deb+import;
                end
		else
                begin
		camp_deb:='LIN_HAB';
		tot_hab:=tot_hab+import;
                end;
 enc:=False;

   if (copy(cta,1,3)<>'477') and (copy(cta,1,3)<>'472')
   	  and (Checkpor.itemindex<>1) and (Checkpor.itemindex<>2) then
   begin
   imp_bus:=0;
       if (centro='') then  { Sense centre de Cost }
       begin
         if c_deb=1 then
         enc:= TaulaTras.locate('LIN_CTA'+';'+'LIN_HAB',vararrayof([cta,imp_bus]),[]) {Busca amb haber a 0 ja que ho ha de possar al debe }
         else
         enc:= TaulaTras.locate('LIN_CTA'+';'+'LIN_DEB',vararrayof([cta,imp_bus]),[]);
       end
       else
       begin   {por centro coste}
         if c_deb=1 then
         enc:= TaulaTras.locate('LIN_CTA'+';'+'LIN_CEN'+';'+'LIN_HAB',vararrayof([cta,Centro,imp_bus]),[])
         else
         enc:= TaulaTras.locate('LIN_CTA'+';'+'LIN_CEN'+';'+'LIN_DEB',vararrayof([cta,Centro,imp_bus]),[]);
       end;
   end;

       if not enc then
       begin
          {Busca la subcuenta en cuentas}
          if not DGeneral.Cuenta.locate('G_COD',cta, []) then
          begin
          DGeneral.Cuenta.append;
          DGeneral.Cuenta.fields[0].asstring:=cta;
          DGeneral.Cuenta.fields[1].asstring:='SIN TITULO';
          DGeneral.Cuenta.Post;
          end;
	  TaulaTras.append;
	  TaulaTras.FieldByName('LIN_DEB').AsFloat:=0;
          TaulaTras.fieldByname('LIN_HAB').asFloat:=0;

	  TaulaTras.FieldByName('lin_fec').AsString :=fecha;
          TaulaTras.fieldByname('LIN_CEN').asstring:=Centro;
          TaulaTras.fieldByname('LIN_CTA').asstring:=Cta;
    	      Bases.Bdiario.locate('G_FACW',Checkpor.itemindex,[]);
	  TaulaTras.fieldByname('LIN_TIP').asstring:= Bases.Bdiario.fields[0].asstring;
       end
       else
       TaulaTras.edit;

       if cta<>Taula1.fieldbyname('CLI_CON').asstring then
       TaulaTras.fieldByname('LIN_PAR').asstring:=Taula1.fieldbyname('CLI_CON').asstring
       else
       TaulaTras.fieldByname('LIN_PAR').asstring:=contra;

   TaulaTras.fieldByname(Camp_Deb).asFloat:=TaulaTras.fieldByname(Camp_Deb).asFloat+import;
   TaulaTras.fieldByname(Camp_Deb).asFloat:=strtofloat( FormatNum(7,TaulaTras.fieldByname(Camp_Deb).asstring,totDec,12));

      if (CheckPor.itemindex=1) or (checkpor.itemindex=2) then {pago/cobro}
      TaulaTras.fieldByname('LIN_TRAS').asstring:=inttostr(Checkpor.itemindex)+'/'+Clave+'-'+anyc
      else
      TaulaTras.fieldByname('LIN_TRAS').asstring:=inttostr(Checkpor.itemindex)+'/'+Clave;

        case tipo of
      0:  TaulaTras.fieldByname('LIN_DES').asstring:=Ms(254)+' '+nomDes+' '+Factu;
      1:begin
          if Checkpor.itemindex=0 then
	  TaulaTras.fieldByname('LIN_DES').asstring:=nomDes+' '+Factu+'  - '+clave
          else
	  TaulaTras.fieldByname('LIN_DES').asstring:=nomDes+' '+Factu;
	end;
      2:  begin
          TaulaTras.fieldByname('LIN_IVA').asstring:=Taula.fieldbyname('ALB_TIVA'+inttostr(n)).asString;
          TaulaTras.fieldByname('LIN_SERF').asstring:=Taula.fieldbyname('ALB_SERIE').asstring;
          TaulaTras.fieldByname('LIN_FRA').asstring:=Taula.fieldbyname('ALB_NUM').asstring;
          TaulaTras.fieldByname('LIN_FECF').asstring:=Taula.fieldbyname('ALB_FEC').asstring;
          TaulaTras.fieldByname('LIN_DES').asstring:='IVA al '+ TaulaTras.fieldByname('LIN_IVA').asstring+'% '+nomDes+' '+Factu;
          TaulaTras.fieldByname('LIN_IMP').asstring:=Taula.fieldbyname('ALB_BIM'+inttostr(n)).asString;
          if Taula.fieldbyname('ALB_REQ'+inttostr(n)).asFloat<>0 then
          TaulaTras.fieldByname('LIN_REQ').asstring:=Taula.fieldbyname('ALB_TREQ'+inttostr(n)).asString;
            {Graba total fra, para que salga bien libro de iva}
          TaulaTras.fieldByname('LIN_TOTF').asstring:=Taula.fieldbyname('ALB_PTS').asString;
	      if Checkpor.itemindex<>0 then
  	      TaulaTras.fieldByname('LIN_TOTR').asstring:=Taula.fieldbyname('ALB_REQ'+inttostr(n)).asString
              else
              TaulaTras.fieldByname('LIN_FECF').asstring:=Taula.fieldbyname('ALB_FECF').asstring;
          end;
      3:  begin
	    if (Checkpor.itemindex=0) and (Taula.fieldbyname('ALB_REF').asstring<>'') then
	     TaulaTras.fieldByname('LIN_DES').asstring:=Taula.fieldbyname('ALB_REF').asstring
            else
	     TaulaTras.fieldByname('LIN_DES').asstring:=Taula1.fields[1].asstring;
          end;
      4:  begin
	     if (CheckPor.itemindex=1) then {pago}
	     TaulaTras.fieldByname('LIN_DES').asstring:= CheckPor.items[CheckPor.itemindex]+' Fra. '+factu+' '+Taula.fieldbyname('ALB_CLAVEF').asstring
             else
	     TaulaTras.fieldByname('LIN_DES').asstring:= CheckPor.items[CheckPor.itemindex]+' '+nomDes+' '+factu;
          end;
      5:  begin       {Graba linea del R.equiv }
             if Checkpor.itemindex=0 then
	     begin
	     TaulaTras.fieldByname('LIN_DES').asstring:=nomDes+' '+Factu+'  - '+clave;
             TaulaTras.fieldByname('LIN_SERF').asstring:=Taula.fieldbyname('ALB_SERIE').asstring;
	     TaulaTras.fieldByname('LIN_FRA').asstring:=Taula.fieldbyname('ALB_NUM').asstring;
             TaulaTras.fieldByname('LIN_TOTF').asstring:=Taula.fieldbyname('ALB_PTS').asString;
             TaulaTras.fieldByname('LIN_FECF').asstring:=Taula.fieldbyname('ALB_FEC').asstring;
	     end
             else
             TaulaTras.fieldByname('LIN_DES').asstring:=nomDes+' '+Factu;
          end;
      end;
TaulaTras.post;
end;


procedure TFrmTrasCon.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;

end.

