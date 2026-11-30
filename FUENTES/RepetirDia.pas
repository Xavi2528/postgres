unit RepetirDia;

interface


uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, DBGrids, Editdate,  buscar1,Variants;


type
  TFrmRepetirDia = class(TForm)
    Panel2: TPanel;
    Label11: TLabel;
    Edit2: TEditDate;
    Panel3: TPanel;
    BtnSalir: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnAcepta: TSpeedButton;
    Label10: TLabel;
    Label7: TLabel;
    Label8: TLabel;
    Edit3: TEdit;
    Edit5: TEdit;
    Panel1: TPanel;
    Edit1: TEditDate;
    Label12: TLabel;
    Label3: TLabel;
    FieldsList: TListBox;
    Panel4: TPanel;
    Label9: TLabel;
    Plantilla: TDBLookupComboBox;
    DBEdit1: TDBEdit;
    checkdato: TRadioGroup;
    Label13: TLabel;
    Panel5: TPanel;
    Label4: TLabel;
    Label5: TLabel;
    Label2: TLabel;
    DBGrid1: TDBGrid;
    Label1: TLabel;
    Query1: TQuery;
    DataSource1: TDataSource;
    FileAny: TListBox;
    Label6: TLabel;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure Edit1Enter(Sender: TObject);
    procedure Edit1Exit(Sender: TObject);
    procedure Edit2Exit(Sender: TObject);
    procedure Edit1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnAceptaClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure checkdatoExit(Sender: TObject);
    procedure PlantillaKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DataSource1DataChange(Sender: TObject; Field: TField);
  private
    { Private declarations }
    Tlineas,Taula,Taula1: TTable;
    cliente,viaje,serie_alb,festivo,directori:string;
    hay_cli_fes:boolean;
    contador:integer;
    procedure RepiteAlbaran;
    procedure cambiarDirec(Tipo:Boolean);
    Function comprovarClient:boolean;
  public
    { Public declarations }
  end;

var
    FrmRepetirDia: TFrmRepetirDia;

implementation

{$R *.DFM}
uses DataBases,Idiomas,DmAlbara,Utils, Ucrear, DmGeneral;


procedure TFrmRepetirDia.FormActivate(Sender: TObject);
begin
BtnBuscar.Datasource:=dGeneral.DataCli;
BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := (BtnBuscar.DataSource.DataSet as TTable).Fields[0];
    BtnBuscar.Field := dGeneral.CLIENTES.Fields[1];

    Taula1:=Dgeneral.DataArt.dataset as ttable;
    Label2.caption:='';
        Label3.Caption := Ms(225);
        Label11.Caption := Ms(226);
    label12.caption:='';
    label13.caption:='';
checkdato.ItemIndex:=0;
end;


procedure TFrmRepetirDia.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
  if (key = #27) then
  close;
end;


procedure TFrmRepetirDia.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
   if (ord(key)=113) then
   btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmRepetirDia.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmRepetirDia.Edit1Enter(Sender: TObject);
begin
label12.caption:='';
end;



procedure TFrmRepetirDia.Edit1Exit(Sender: TObject);
begin
 label12.caption:=Ms(24+DayofWeek(strTodate(edit1.text)));
end;


procedure TFrmRepetirDia.Edit2Exit(Sender: TObject);
begin
label13.caption:=Ms(24+DayofWeek(strTodate(edit2.text)));
end;



procedure TFrmRepetirDia.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconexclamation);
end;


procedure TFrmRepetirDia.FormCreate(Sender: TObject);
begin
AbreData( TDMalbaran,DMAlbaran) ;
        edit1.text:=datetostr(date);
        edit2.text:=datetostr(date+1);
try
Dgeneral.Planalb.locate('G_COD',DayofWeek(strTodate(edit2.text)-1),[]);
except
end;
Plantilla.KeyValue:=dgeneral.Planalb.fieldbyname('G_cod').asstring;
Bases.Gserie.First;

      { Mostra les empreses }
    Query1.close;
    Query1.sql.clear;
    Query1.sql.add('select distinct EM_COD,EM_NOM FROM "'+unitat+'\FACWIN\EMPRESA.db" ORDER BY EM_COD');
    Query1.open;
       Query1.Locate('EM_COD',emp_act,[]);

  caption:=Ms(199);
  checkdato.caption:=Ms(227)+' Copia';
  checkDato.items.Add(Ms(225));
  checkDato.items.Add(Ms(154)+' Plantilla');
  Label10.Caption:=Ms(125);
  Label3.Caption:=Ms(225);
  Label11.Caption:=Ms(226);
  Label1.caption:=Ms(199)+' a';
  Panel5.caption:='';
  Label6.Caption:=Ms(216);
end;



procedure TFrmRepetirDia.BtnAceptaClick(Sender: TObject);
var
anyR,mensa:string;
l:integer;
Buscar1:boolean;
begin
hay_cli_fes:=False;
contador:=0;
mensa:=label3.caption+' '+edit1.text;
panel5.visible:=false;

	if checkDato.Itemindex=1 then
	mensa:='Plantilla '+ dbedit1.Text;
    try
   	strtodate(edit1.Text);
  	strtodate(edit2.Text);
    except
 	Missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconexclamation);
    exit;
    end;

if missatge(label11.caption+' '+edit2.text,Ms(199)+'?',application,mb_yesno +mb_iconQuestion)<>6 then
Exit;
    anyR:= any_Act;
      for L:=0 to FileAny.Items.Count-1 do
      begin
       if FileAny.Selected[L] then
       anyR:=trim(FileAny.items[L]);
      end;
    directori:=trim(unitat+'\facwin\'+Query1.fields[0].asString)+'\'+anyR;

    if not (DirectoryExists(directori)) or  not (fileexists( uppercase(directori)+'\ALBCAB.DB')) then
    begin
    Missatge(Ms(179),Ms(105)+' '+anyR, Application, mb_ok+mb_iconhand);
    Exit;
    end;
 	Taula:=Dmalbaran.Datacab.dataset as ttable;
   	Tlineas:=Dmalbaran.Datalin.dataset as ttable;

   	CambiarDirec(True);
    buscar1:= Taula.locate( 'Alb_fec',Edit2.text,[]);
	CambiarDirec(false);
    if buscar1 then //se repetirian albaranes
    begin
    if Missatge(Ms(197)+' '+ Edit2.text + Ms(331)+' '+Ms(199)+'?',Ms(105), Application, mb_yesno+mb_iconQuestion)<>6 then
   	Exit;
    end;
    festivo:= inttostr(dayofweek(strtodate(Edit2.text)-1));
    Screen.Cursor := crHourGlass;

 if checkDato.Itemindex=1 then
 begin { repetir Albanes por Plantilla }
 Bases.query3.sql.clear;
 Bases.Query3.sql.add('SELECT * FROM cliplan');
 Bases.Query3.sql.add('WHERE (plantilla='''+plantilla.text+''')');
    	if edit3.text<>'' then
    	begin
       	Bases.Query3.sql.add('AND (cliente>='''+edit3.text+''')');
       	Bases.Query3.sql.add('AND (cliente<='''+edit5.text+''')');
        end;
 Bases.Query3.SQL.Add('ORDER BY CLIENTE');
 Bases.Query3.Open;

	while not Bases.Query3.Eof do
	Begin
            for l:=1 to 9 do
            begin
            serie_alb:=Bases.Query3.fieldbyname('SERIE').asString;
            viaje:=inttostr(l);
	    cliente:=Bases.Query3.fieldbyname('cliente').asstring;
 	       	if (Bases.Query3.fieldbyname('ALB'+Inttostr(l)).asString<>'') then
                begin
                Fieldslist.Clear;
   	      	Fieldslist.Items.Add(Bases.Query3.fieldbyname('ALB'+Inttostr(l)).asString);
	      	RepiteAlbaran;
                end;
            end;
	Bases.Query3.Next;
   	end;
end
else
RepiteAlbaran;
    Screen.Cursor := crDefault;
Panel5.visible:=True;
   if hay_cli_fes then
   Label4.caption:=Ms(261)
   else
   Label4.caption:='';
Label5.caption:=Ms(285)+inttostr(contador);

Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconexclamation);
Checkdato.setfocus;
end;



procedure TFrmRepetirDia.RepiteAlbaran;
var
tar_Act,art_alb,blan,cli_tar,cli_esp,Clave,nom_camp,Serie,donde:String;
num_lin,Control,i,num_alb:integer;
cli_dto,calcul:real;
hay_lin,req,IncCli,hay_dtot,hay_dtog,trobat:Boolean;
begin
Bases.queryCli.sql.clear;
Bases.QueryCli.sql.add('SELECT * FROM '+Taula.Tablename);
donde:='WHERE ';
control:=0;

tar_Act:= BuscaTarAct(Edit2.text);

if checkDato.Itemindex=0 then
begin                            { Por Fecha }
    if edit3.text<>'' then
    Begin
	Bases.QueryCli.sql.add('WHERE (ALB_cli>='''+edit3.text+''')');
   	Bases.QueryCli.sql.add('AND (ALB_cli<='''+edit5.text+''')')
    end;
		if (edit3.text<>'') or (edit5.text<>'') then
		donde:=  'AND ';
Bases.QueryCli.sql.add(Donde);
Bases.QueryCli.sql.add('(ALB_FEC = "'+FormatDateTime('mm/dd/yyyy',strtodate(Edit1.text))+'")');
Bases.QueryCli.sql.add('ORDER BY ALB_SERIE,ALB_NUM');
end
else
begin      { por Plantilla }
  Bases.QueryCli.sql.add('WHERE (ALB_SERIE ='''+serie_alb+''')');
    for I:=0 to FieldsList.Items.Count -1 do
     begin
          if control = 1 then
          { Caso, hay más de 1 seleccionado }
          Bases.QueryCli.sql.add(','+FieldsList.items[i])
          else
          begin
          Bases.QueryCli.sql.add(' AND (ALB_num in ('+ FieldsList.items[i]);
          control:=1;
          end;
     end;
        Bases.QueryCli.sql.add('))');
end;
	Bases.QueryCli.Open;
	{ Cambia Al directorio destino }
	CambiarDirec(True);

while not Bases.QueryCli.Eof do
begin
if checkDato.Itemindex=0 then
cliente :=Bases.QueryCli.fieldbyname('ALB_CLI').Asstring;

  if not comprovarClient then
  begin
       if (dGeneral.clientes.fieldbyname('cli_alb').asBoolean = True) then
       hay_cli_fes:=True;
  Bases.QueryCli.Next;
  end
  else
  begin
  cli_esp := dGeneral.CLIENTES.FieldByName('CLI_ESP').asstring;
  cli_tar := dGeneral.CLIENTES.FieldByName('CLI_tar').asstring;
  cli_dto := dGeneral.CLIENTES.FieldByName('CLI_dto').asfloat;
  blan:=dGeneral.CLIENTES.FieldByName('cli_Blan').AsString;
  hay_dtot := dGeneral.CLIENTES.FieldByName('CLI_DTOT').asBoolean;
  hay_dtog := dGeneral.CLIENTES.FieldByName('CLI_DTOG').asBoolean;
  Req := dGeneral.CLIENTES.FieldByName('CLI_REQ').asboolean;
  IncCli := dGeneral.CLIENTES.FieldByName('CLI_INC').asboolean;

  Dmalbaran.MaxIvas.clear;
  Serie:=Bases.QueryCli.Fieldbyname('ALB_SERIE').assTring;
  clave:=Bases.QueryCli.Fieldbyname('ALB_CLAVE').assTring;
          { Comprueba el albarán }
    hay_lin:=False;
          dmalbaran.TlineaAnt.Locate('Lin_clave', Clave,[]);
    while (dmalbaran.TlineaAnt.fieldbyname('lin_clave').asString=Clave)
      and not (dmalbaran.TlineaAnt.eof)  and not (hay_lin) do
    begin
              // and (Dmalbaran.TlineaAnt.FieldByName('lin_st').asBoolean=True) then
      if (Dmalbaran.TlineaAnt.FieldByName('lin_car').asString<>'S')
         and (Dmalbaran.TlineaAnt.FieldByName('lin_enc').asstring<>'S')
         and (Dmalbaran.TlineaAnt.FieldByName('lin_st').asBoolean=True) then
       hay_lin:=True;
    dmalbaran.TlineaAnt.Next;
    end;

  if hay_lin then		  { Crea el albarán }
  begin
  Bases.Gserie.locate( 'G_cod', Serie,[]);
  num_alb:=Bases.Gserie.Fieldbyname('G_ALB').asInteger+1;
     Label2.Caption:=Ms(198)+' Actual : '+serie+inttostr(num_alb)+' - '+dGeneral.Clientes.fieldbyname('cli_raz').asString;
     Repaint;
   Bases.Gserie.Edit;
                if Taula.locate( 'ALB_CLAVE', Serie+inttostr(num_alb),[]) then
                begin
               	Missatge(' Serie '+Serie+' '+Ms(288)+' '+inttostr(num_alb)+Ms(331),Ms(332),Application, mb_ok+mb_iconHand);
	        CambiarDirec(False);
                abort;
    	        end;
    Bases.Gserie.Fieldbyname('G_alb').asInteger:=num_alb;
    Bases.Gserie.Post;
	    INC(contador);
               { Graba la Cabecera }
        Taula.append;
  	Taula.Fieldbyname('ALB_NUM').assTring:=inttostr(num_alb);
   	Taula.Fieldbyname('ALB_CLAVE').assTring:=Serie+inttostr(num_alb);

	 for I:=0 to Bases.QueryCli.FieldCount-1 do
    	 begin
       	 nom_camp:=uppercase(Bases.Querycli.Fields[I].FieldName);
         if (nom_camp<>'ALB_NUM') and (nom_camp<>'ALB_CLAVE')
            and (nom_camp<>'ALB_FACT')  and (nom_camp<>'ALB_ST') then
	     Taula.Fieldbyname(nom_camp).asstring:=Bases.Querycli.Fields[I].asstring;
    	 end;

   	Taula.Fieldbyname('ALB_CLI').assTring:=cliente;
    	Taula.Fieldbyname('ALB_ABO').asString:=Edit2.text;
        Taula.FieldByName('ALB_DTO').asfloat:=cli_dto;
        Taula.Fieldbyname('ALB_FEC').assTring:=Edit2.text;
			if checkDato.Itemindex=1 then
	   		Taula.Fieldbyname('ALB_VIA').assTring:=viaje
            else
            viaje:=Taula.Fieldbyname('ALB_VIA').assTring;
     	Taula.Post;

         if dGeneral.CLIENTES.FieldByName('CLI_ALBC').asBoolean then
         try                              // si el client te S crea cobrament
         CreaAlbC(Taula,Dmalbaran.AlbPag,False);
         except
         end;

           { Graba las lineas del albarán }
          num_lin:=1;
           dmalbaran.TlineaAnt.Locate('Lin_clave', Clave,[]);

           while (dmalbaran.TlineaAnt.fieldbyname('lin_clave').asString=Clave)
	      and not (dmalbaran.TlineaAnt.eof)  do
           begin
           trobat:=False;
           art_alb:=dmalbaran.TlineaAnt.Fieldbyname('LIN_ART').asstring;

             if (art_Alb='') then
             trobat:=True
             else
               if (Taula1.Locate('ART_COD',art_alb,[])) then           //art_std no copiar al generar alb.
                if (Taula1.FieldByName('ART_BAJ').ASString<>'') or not (Taula1.FieldByName('ART_std').ASboolean) then
                trobat:=True;

           if  not (Bases.empresa.fieldbyname('EM_RL').asboolean) then     //NO COPIAR LINEES AMB CANTI=0
              if (Dmalbaran.TlineaAnt.FieldByName('LIN_CAN').AsString='0') or (Dmalbaran.TlineaAnt.FieldByName('LIN_CAN').AsString='') then
              trobat:=True;

           If (Dmalbaran.TlineaAnt.FieldByName('lin_car').asString<>'S')
             and (Dmalbaran.TlineaAnt.FieldByName('lin_enc').asstring<>'S')
	     and not (trobat) then
           begin
                Tlineas.append;
    	         for I:=0 to Tlineas.FieldCount-1 do
    		 begin
	       	 nom_camp:=uppercase( dmalbaran.TlineaAnt.Fields[I].FieldName);
	    	 if (nom_camp='LIN_CLAVE') then
 		 Tlineas.Fieldbyname('LIN_CLAVE').asstring:=Serie+inttostr(num_alb)
                 else
	    	 Tlineas.Fieldbyname(nom_camp).asstring:=dmalbaran.TlineaAnt.Fields[I].asstring;
 	    	 end;

                Tlineas.FieldByName('LIN_SERIE').AsString := serie;
  	        Tlineas.FieldByName('LIN_NUM').AsInteger := num_lin;
		Tlineas.FieldByName('LIN_CLI').AsString :=cliente;
		Tlineas.FieldByName('LIN_VIA').AsString :=viaje;
		Tlineas.FieldByName('LIN_DEV').AsString :='0';
                Tlineas.FieldByName('LIN_DOC').AsInteger:= num_alb;
                Tlineas.FieldByName('LIN_FEC').Asstring:= Edit2.Text;
                Tlineas.FieldByName('LIN_ABO').AsString :=Taula.Fieldbyname('ALB_ABO').asString;
		Tlineas.FieldByName('LIN_TEX').AsString :=blan;
                Tlineas.FieldByName('LIN_LOT').AsString :='';

           	if Taula1.Locate('ART_COD',art_alb,[]) then
                begin
                Tlineas.FieldByName('LIN_ARTP').AsString := Taula1.fieldbyname('art_codp').asstring;
                Tlineas.FieldByName('LIN_DES').AsString := Taula1.fieldbyname('art_des').asstring;
                     if Taula1.FieldByName('ART_Cdia').Asboolean then
                     Tlineas.FieldByName('LIN_LOT').AsString:=copy(edit2.text,1,2)+copy(edit2.text,4,2)+copy(edit2.text,7,4); //article diari
                end;

                 { No leer precios del albarán }
             if Bases.empresa.fieldbyname('G_ASIA').asstring='1' Then
             begin
             Tlineas.FieldByName('LIN_PRE').AsString:=dmalbaran.TlineaAnt.fieldbyname('lin_pre').asString;
             Tlineas.FieldByName('LIN_DTO').AsString:=dmalbaran.TlineaAnt.fieldbyname('lin_dto').asString;
             end
                else
                begin
                Tlineas.FieldByName('LIN_DTO').AsString :='0';
                Tlineas.FieldByName('LIN_PRE').AsString :='0';

                     trobat:=False;
                if (cli_esp<>'') then     //Especial
                trobat:=DGeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([art_alb,cli_esp]),[]);

                if not trobat then      //Normal
                trobat:=DGeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([art_alb,cli_tar]),[]);

                if trobat then
                begin
                   if not IncCli then
    	    	   Tlineas.FieldByName('LIN_PRE').AsString :=DGeneral.ARTPREU.Fieldbyname('PV'+tar_Act+'S').asstring
        	   else
 	    	   Tlineas.FieldByName('LIN_PRE').AsString :=DGeneral.ARTPREU.Fieldbyname('PV'+tar_act).asstring;
                       if hay_dtot then
    	   	       Tlineas.FieldByName('LIN_DTO').AsString :=DGeneral.ARTPREU.FieldByname('DTO'+tar_Act).asstring;
                end; //trobat

                if (hay_dtog) and (dGeneral.CliGru.locate('G_Gru'+';'+'G_Cli',vararrayof([Taula1.FieldByname('Art_gru').asstring,dGeneral.clientes.fieldbyname('cli_cod').asstring]),[]))
		  and (dGeneral.Cligru.FieldByname('G_dto').Asstring<>'') then
                Tlineas.FieldByName('LIN_DTO').AsInteger := Tlineas.FieldByName('LIN_DTO').AsInteger+dGeneral.Cligru.FieldByname('G_dto').AsInteger;
              end;
        	                { Iva del Artículo }
    	   	Tlineas.FieldByName('LIN_IVA').AsString := '0';
                    If (Bases.Gserie.fieldbyname('G_Iva').asBoolean) then
            	    begin
        	    Bases.TIVA.Locate('g_COD',Taula1.FieldByName('art_iva').asinteger,[]);
    	   	    Tlineas.FieldByName('LIN_IVA').AsString := Bases.TIVA.FieldByName('tpci').asstring;
	            end;
                 calcul :=(Tlineas.FieldByName('LIN_PRE').AsFloat)*(Tlineas.FieldByName('LIN_CAN').Asfloat);
        	 calcul := calcul - (calcul * (Tlineas.FieldByName('LIN_DTO').AsFloat)/100);

                Tlineas.FieldByName('LIN_IMP').AsString:= FormatNum(7,Floattostr(calcul),totDec,12);
                Tlineas.Post;
              	              INC(num_lin);
                Dmalbaran.calcularTotal(Tlineas);
             end;		{lin_car/lin_enc }
                Dmalbaran.TlineaAnt.Next;
           end;
    Dmalbaran.GrabarCabecera(cli_dto,Taula,IncCli,Req);
   end;				{hay_lin}
    Bases.QueryCli.next;
   end;
end;
   CambiarDirec(False);
end;



Function TFrmRepetirDia.comprovarClient;
var
peri1,peri2:variant;
begin
  Result:=True;
  if not(dGeneral.CLIENTES.Locate('cli_cod',cliente,[]))
  	 or (dGeneral.clientes.fieldbyname('cli_alb').asBoolean = False)
     or (dGeneral.clientes.fieldbyname('cli_fes').asstring =festivo) then
  Result:=False;

    if (dGeneral.clientes.fieldbyname('cli_baj').asstring<>'') then
    try
       if dGeneral.clientes.fieldbyname('cli_baj').asdatetime<=strtodate(edit2.text) then
       Result:=False;
    except
    end;

	  peri1:=dGeneral.CLIENTES.FieldByName('CLI_VAI').asString;
	  peri2:=dGeneral.CLIENTES.FieldByName('CLI_VAF').asString;

          If (peri1<>'') and (peri2<>'') then
          try	{ Periodo de Vacaciones }
          peri1:=strtodate(peri1+'/'+copy(Edit2.text,7,4));
          peri2:=strtoDate(peri2+'/'+copy(Edit2.text,7,4));

          if (dGeneral.CLIENTES.FieldByName('CLI_ANY').asString<>'')
                   and (dGeneral.CLIENTES.FieldByName('CLI_ANY').asString<>'0') then
          peri1:=strtodate(dGeneral.CLIENTES.FieldByName('CLI_VAI').asString+'/'+dGeneral.CLIENTES.FieldByName('CLI_ANY').asString);

          if (dGeneral.CLIENTES.FieldByName('CLI_ANY1').asString<>'')
                   and (dGeneral.CLIENTES.FieldByName('CLI_ANY1').asString<>'0') then
          peri2:=strtoDate(dGeneral.CLIENTES.FieldByName('CLI_VAF').asString+'/'+dGeneral.CLIENTES.FieldByName('CLI_ANY1').asString);

              if ( strtodate(edit2.text)>=peri1) and  (strtodate(edit2.text)<=peri2) then
              Result:=False;
          except
          end;
end;


procedure TFrmRepetirDia.cambiarDirec(Tipo:boolean);
var
direc:string;
begin
	if tipo then
	direc:=directori+'\'
	else
	direc:='';
 Taula.close;
 Tlineas.Close;
 Bases.Gserie.close;
 Taula.TableName:=direc+'albcab.db';
 Tlineas.TableName:=direc+'alblin.db';
 Bases.Gserie.TableName:=direc+'Gserie.db';
 Taula.Open;
 Tlineas.Open;
 Bases.Gserie.open;
end;



procedure TFrmRepetirDia.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);
Action := caFree;
FrmRepetirDia:=nil;
end;


procedure TFrmRepetirDia.checkdatoExit(Sender: TObject);
begin
Panel1.enabled:=False;
Panel4.enabled:=False;
if checkdato.itemindex=0 then
Panel1.enabled:=True
else
Panel4.enabled:=True;
end;


procedure TFrmRepetirDia.PlantillaKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
key:=0;
end;

procedure TFrmRepetirDia.DataSource1DataChange(Sender: TObject;
  Field: TField);
var
emp1:string;
begin
emp1:=Query1.fieldbyname('EM_COD').asstring;
FileAny.Clear;

    Bases.query1.close;
    Bases.query1.sql.clear;
    Bases.query1.sql.add('select EM_ANY FROM "'+unitat+'\FACWIN\EMPRESA.db"');
    Bases.Query1.sql.add('WHERE (EM_COD'+'='''+Emp1+''') ORDER BY EM_ANY');
    Bases.query1.open;
     while not( bases.query1.EOF) do
     begin
    	FileAny.Items.Add( bases.query1.Fieldbyname('EM_ANY').asstring);
      bases.query1.Next;
    end;
end;



end.

