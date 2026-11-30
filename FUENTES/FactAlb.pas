unit FactAlb;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Editdate, buscar1, Grids, DBGrids, DBCGrids,Variants, qrddlgs;

type
  TFrmFactAlb = class(TForm)
    Panel2: TPanel;
    Label12: TLabel;
    Label13: TLabel;
    Label6: TLabel;
    Label7: TLabel;
    Label3: TLabel;
    Label14: TLabel;
    Edit2: TEditDate;
    Edit3: TEditDate;
    Edit1: TEditDate;
    Panel1: TPanel;
    BtnSalir: TSpeedButton;
    BtnHelp: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnAcepta: TSpeedButton;
    DBSerie: TDBLookupComboBox;
    Label4: TLabel;
    Panel4: TPanel;
    DBFact: TDBLookupComboBox;
    Label20: TLabel;
    Panel6: TPanel;
    Label22: TLabel;
    Edit7: TEdit;
    CheckImp: TCheckBox;
    Label10: TLabel;
    Panel5: TPanel;
    BtnGrid: TSpeedButton;
    DBGrid1: TDBGrid;
    Edit11: TEdit;
    CheckFra: TCheckBox;
    Panel7: TPanel;
    Label1: TLabel;
    Label8: TLabel;
    Animate1: TAnimate;
    BtnSuma: TSpeedButton;
    DBPago: TDBLookupComboBox;
    Label2: TLabel;
    Panel3: TPanel;
    Label5: TLabel;
    Edit4: TEdit;
    Label9: TLabel;
    BtnSBase: TSpeedButton;
    ReportPrinterDialog1: TReportPrinterDialog;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAceptaClick(Sender: TObject);
    procedure Edit2Exit(Sender: TObject);
    procedure Edit3Exit(Sender: TObject);
    procedure ComboGfactKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Edit1Error(Sender: TObject);
    procedure EditDate1Exit(Sender: TObject);
    procedure Edit1Exit(Sender: TObject);
    procedure Edit1Enter(Sender: TObject);
    procedure BtnHelpClick(Sender: TObject);
    procedure Edit7KeyPress(Sender: TObject; var Key: Char);
    procedure CheckImpExit(Sender: TObject);
    procedure BtnGridClick(Sender: TObject);
    procedure DBGrid1Enter(Sender: TObject);
    procedure DBGrid1Exit(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DBGrid1TitleClick(Column: TColumn);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure Edit11KeyPress(Sender: TObject; var Key: Char);
    procedure Edit7Exit(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnSumaClick(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
    procedure Edit4Exit(Sender: TObject);
    procedure ReportPrinterDialog1BeforeOpenDataset(DataSet: TDataSet);
     private
    { Private declarations }
    Taulal,TaulaFac,Taulac,Taula,Tlineas: TTable;
    error,Trobat:boolean;
    Fras:Integer;
    ClaveF,factura,Camp,Nom_camp,numFra:String;
    MaxAlb:TStringList;
    Procedure FactCli(cliente:String);
  public
    { Public declarations }
  end;

var
    FrmFactAlb: TFrmFactAlb;

implementation

{$R *.DFM}
uses DataBases,Utils, Idiomas,uCrear, DmAlbara, DmGeneral, DmCompra;


procedure TFrmFactAlb.FormActivate(Sender: TObject);
begin
AbreData( TDMalbaran,DMAlbaran);  {No tocar}
factura:='G_FAC';
camp:='CLI_COD';
 label20.caption:=Ms(61);

 Case Tag of
    1: Panel6.visible:=False;
    2: begin
       DbFact.ListSource:=DGeneral.DataGClien;
       DGeneral.Gclien.First;
       DbFact.KeyValue := Dgeneral.GClien.Fields[0].asString;
       end;
    3,4:  begin
        Panel5.visible:=True;
        btnGrid.visible:=True;
        Panel6.left:=21;
       	Label10.caption:=Ms(49)+' Factura';
        CheckFra.visible:=True;
        Edit7.setfocus;
       	end;
    end;
    MaxAlb:=TStringList.Create;
    Checkfra.caption:=Ms(247);

    if Tag=4 then       {Alb.compra}
    begin
	AbreData( TDMcompras,DMCompras);
    Dbgrid1.Columns[6].Visible:=True;
    factura:='G_FC';
    camp:='G_COD';
    Helpcontext:=804;
    CheckImp.visible:=False;
    Taula:=DmCompras.Albmc;
    Taulac:=dGeneral.Proveed;
    Tlineas:= DmCompras.Facml;
    Taulal:=Dmcompras.Albml;
    BtnBuscar.Datasource:=dGeneral.DataProv;
    TaulaFac:=DmCompras.Facmc;
    Label22.caption:='Prov.';
    Panel3.visible:=True;
    end
    else
    begin
    Taula:=Dmalbaran.Albcab;
    Taulac:=dGeneral.Clientes;
    Tlineas:= Dmalbaran.Faclin;
    Taulal:=Dmalbaran.Alblin;
    BtnBuscar.Datasource:=dGeneral.DataCli;
    TaulaFac:=Dmalbaran.Faccabc;
    end;
    BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := (BtnBuscar.DataSource.DataSet as TTable).Fields[1];

        Label6.Caption := Ms(197)+' '+Ms(172);
        Label3.Caption := Ms(197)+' Factura';
    	label12.caption:='';
     	label13.caption:='';
     	label14.caption:='';
       	label1.caption:='';
       	label8.caption:='';
        BtnGrid.Hint := Ms(305)+'Total '+Ms(45)+' Alt-M';
     	BtnAcepta.Hint := Ms(245)+' Alt-A';

   edit1.text:=datetostr(date);
   edit2.text:=datetostr(date);
   edit3.text:=datetostr(date);
   CheckImp.caption:='Imprimir '+Ms(241);

BtnsBase.Visible:=Dbgrid1.Columns[6].Visible;

   Bases.queryCli.close;
end;



procedure TFrmFactAlb.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
begin
perform(wm_nextdlgctl,0, 0);
key:= #0;
end;
 if (key = #27) then
 begin
    if (activeControl.name='DBFact') or (activeControl.name='Edit7') then
    close
    else
    begin
        if Tag>2 then
    	Edit7.setfocus
        else
        DbFact.setfocus;
    end;
 end;
end;


procedure TFrmFactAlb.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    if (ord(key)=113) then
    Btnbuscar.SearchBtnClick(Self);
   	if (Ord(key) = 40) and  not ((activeControl is TDBLookupComboBox)) then
	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38) and  not ((activeControl is TDBLookupComboBox)) then
	perform(wm_nextdlgctl,1,0);
end;


procedure TFrmFactAlb.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmFactAlb.BtnAceptaClick(Sender: TObject);
var
Cliente,campo,nom:string;
I:integer;
begin
   { fecha Acceso contable }
 if (Bases.Empresa.fieldbyname('G_FEI').asstring<>'')
   and (strtodate(Edit3.text)<strtodate(Bases.Empresa.fieldbyname('G_FEI').asstring))
   or (Bases.Empresa.fieldbyname('G_FEF').asstring<>'')
   and (strtodate(Edit3.text)>strtodate(Bases.Empresa.fieldbyname('G_FEF').asstring)) then
     begin
      Missatge(Label3.caption+' '+Ms(158),Ms(105), Application, mb_ok+ MB_ICONHAND);
      Exit;
     end;

if (Bases.QueryCli.state=DsInactive) and (panel5.visible)  then
Exit;
     
if panel5.visible then
 if (Bases.QueryCli.RecordCount=0) or (Tag=4) and (Bases.querycli.RecordCount=1)
    and (Bases.querycli.FieldByName('ALB_PTS').asString='') then // no hay datos
 Exit;

fras:=0;
campo:='CLI_GRU';
	Error:=False;
	MaxAlb.clear;
    if (Tag>2) then
    nom:='Facturar '+btnGrid.Hint
    else
    nom:='Facturar '+  Dbfact.Text;

if missatge(nom, caption+' ?',application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
begin
	If Tag>2 then
	Edit7.setfocus;
Exit;
end;

if (Tag>2) and (DBGrid1.SelectedRows.Count=0) then
Exit;
     If Tag=2 then
     campo:='CLI_GCLI';

Animate1.active:=true;
Screen.Cursor := crHourGlass;
try
   Bases.Querycli.DisableControls;
   if Tag>2 then
   Taulac.locate(camp,Edit7.text,[])
   else
   Taulac.First;
     if (Tag=3) or (Tag=4)  then { Por Cliente/prov }
     begin
     	  for I:=0 to  DBGrid1.SelectedRows.Count -1 do
    	  begin
          Bases.Querycli.Bookmark:=DBGrid1.SelectedRows.items[i];
          MaxAlb.add( Bases.Querycli.fieldbyname('ALB_NUM').asString);
              if (CheckFra.Checked) then { fra por fra }
              begin
    	      FactCli(Edit7.text);
              Maxalb.clear;
              end;

          end;
	      if not (CheckFra.Checked) then
       	      FactCli(Edit7.text);
     end
     else    	  { Por Grupo }
          while not ( Taulac.EOF) and not(error) do
          begin
          cliente:=Taulac.fieldbyname(camp).asstring;
    	  Label1.Caption:=cliente+' - '+Taulac.fields[1].asstring;
          Repaint;
              if (inttostr(DbFact.keyValue)=Taulac.fieldbyname(campo).asstring) then
    	      begin
        	  Bases.Query3.sql.clear;
	      	  Bases.Query3.sql.add('SELECT alb_num');
	          if Tag=2 then    { Grup de Client }
                  begin
                  Bases.Query3.sql.add('FROM '+Taula.Tablename+',clients');
 	      	  Bases.Query3.sql.add('WHERE (alb_cli='+camp+')');
	      	  Bases.Query3.sql.add('AND cli_gcli='+inttostr(dbfact.keyValue) );
                  end
            	  else
	              begin
	      	      Bases.Query3.sql.add('FROM '+Taula.Tablename);
        	      Bases.Query3.sql.add('WHERE (alb_cli= '''+cliente+''')');
            	      end;
              Bases.Query3.sql.add('AND (ALB_SERIE='''+Dbserie.Text+''')');
 	      Bases.Query3.sql.add('AND ALB_FACT=""');
              Bases.Query3.sql.add('AND ( ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
	      Bases.Query3.sql.add('AND ( ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit2.text))+'")');
	      Bases.Query3.open;
	      MaxAlb.clear;
	     	      while not (Bases.Query3.EOF) do
                      begin
    		      MaxAlb.add( Bases.Query3.fieldbyname('ALB_NUM').asString);
            	      Bases.Query3.Next;
	              end;
                    if MaxAlb.Count>0 then
                    begin
            	        if Tag=2 then  { Grup de Client }
                        begin
        	        FactCli(Edit7.text);
                        Taulac.last;
                        end
	                else
			FactCli(cliente);
                    end;
	          end;
           Taulac.Next;
	   end;
   except
   end;
   Bases.Querycli.EnableControls;       {FIN}
Label8.Caption:=Ms(285)+inttostr(fras);
     Animate1.active:=False;
     Screen.Cursor := crDefault;

Missatge(' ULTIMA FACTURA '+numFra ,' '+Ms(115),Application, mb_ok+mb_iconInformation);

    if Tag>2 then
    BtnGridClick(Sender);
end;




Procedure TFrmFactalb.FactCli(cliente:String);
var
num_alb,num_lin,L,J:integer;
numFab,mulEnv,numProv,des_alb,Clave,tienda,ctaTie,calcul1,iva_alb,dto_lin,art_alb,nformat:string;
Tot_verde,verde,pre_alb,uni_alb,uni1_alb,tot_can,tot_dev,des,total,calcul,dte,can_alb,dev_alb,can1_alb,dev1_alb:real;
Troba_r,Req,Buscar,iva_inc:Boolean;
begin
trobat:=false;
troba_r:=False;
total:=0;
num_alb:=0;
num_lin:=1;
iva_inc:=False;
req:=False;
  Label1.Caption:=cliente+' - '+Taulac.fields[1].asstring;
  Repaint;
    	   Dmalbaran.MaxIvas.clear;

           if Tag<>4 then
           begin
    	   iva_inc:=Taulac.fieldbyname('cli_inc').asBoolean;
	   req:=Taulac.FieldByName('CLI_REQ').asboolean;
           end
           else
           begin   {Fras. Compra}
             if Edit4.Text<>'' then
             cliente:=Edit4.Text;
           end;

           if Tag=1 then
           Edit11.Text :=Taulac.fieldbyname('cli_dto').asString;

           try
   	   dte:=strtofloat(Edit11.text);
       	   except
       	   dte:=0;
           end;

         if (Tag>2) and (checkFra.checked=False)  then
    	 begin
         {Por Grupo de facturación no mira lo de los dtos diferentes}
   	      for L:=0 to  MaxAlb.Count -1 do
	      begin
    	      Taula.locate( 'Alb_clave', trim(Dbserie.text)+trim(MaxAlb.Strings[L]),[]);
	               //    if dto_alb='' then
		       //  dto_alb:=Taula.fieldbyname('ALB_DTO').Asstring;
    	      	  if Taula.fieldbyname('ALB_DTO').AsFloat<>dte then
        	  trobat:=True;
                  if (Tag=4) then
                  begin		    //Fra Compra
                   if (l=0) then
                   req:=Taula.fieldbyname('ALB_RE').AsBoolean
               	   else
                    if (Taula.fieldbyname('ALB_RE').AsBoolean<>Req) then
       	            troba_R:=TRUE;
                   end;
               end;
	 end;

 if (Trobat) then
 begin
 Missatge(Ms(255), Ms(105),Application,mb_ok+mb_iconexclamation);
   if missatge(Ms(255)+' Facturar ?' ,Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
   Exit;
 end;
 if (Troba_r) then
 begin
 Missatge(Ms(297), Ms(105),Application,mb_ok+mb_iconexclamation);
 Exit;
 end;
     try
      	{ Fichero Temporal  }
   	 	   Bases.ALBTMP.close;
		   Bases.ALBTMP.EmptyTable;
   		   Bases.ALBTMP.Open;

        Bases.Gserie.locate( 'G_cod', Dbserie.Text,[]);
  	    num_alb:=Bases.Gserie.Fieldbyname(factura).asInteger+1;
        Bases.Gserie.Edit;
        Bases.Gserie.Fieldbyname(factura).asInteger:=num_alb;
    	Bases.Gserie.Post;

      for l:=0 to  MaxAlb.Count -1 do  {Linees}
      begin
      Clave:=trim(Dbserie.text)+trim(MaxAlb.Strings[L]);
      tienda:='';
                      Taulal.Locate('Lin_clave', Clave,[]);

     	while not (Taulal.eof) and (Taulal.FieldByName('LIN_CLAVE').AsString = Clave) do
    	begin
            if (Taulal.FieldByName('LIN_CAN').Asfloat<>0)
            	or (Taulal.FieldByName('LIN_DEV').Asfloat<>0) Then
	       	begin
                Buscar:=True;
                  verde:=0;
                Tot_verde:=0;
                dev_alb:=0;
                can1_alb:=0;
                dev1_alb:=0;
                pre_alb:=0;
                uni1_alb:=0;
                uni_alb:=0;
                iva_alb:='0';
                dto_lin:='0';
           	art_alb:=Taulal.fieldbyname('LIN_ART').asstring;
           	des_alb:=Taulal.fieldbyname('LIN_DES').asstring;

                if Tag=4 then         { ALB. DE COMPRA }
                begin
                mulEnv:='0';
                numProv:=Taulal.fieldbyname('LIN_NUMC').asstring;
                tienda:=Taulal.fieldbyname('LIN_TEN').asstring;
                numFab:=Taulal.fieldbyname('LIN_FB').asstring;

                   if Taulal.fieldbyname('LIN_GRU1').asstring<>'' then
                   mulEnv:=Taulal.fieldbyname('LIN_GRU1').asstring;

             	uni_alb:=Taulal.fieldbyname('LIN_UNI').asFloat;
                uni1_alb:=Taulal.fieldbyname('LIN_ENV').asFloat;
                end;

                if Taulal.fieldbyname('LIN_PRE').asString<>'' then
	        pre_alb:=Taulal.fieldbyname('LIN_PRE').asFloat;

                if Taulal.fieldbyname('LIN_IVA').asString<>'' then
	        iva_alb:=Taulal.fieldbyname('LIN_IVA').asString;
                if Taulal.fieldbyname('LIN_DTO').asString<>'' then
      		dto_lin:=Taulal.fieldbyname('LIN_DTO').asString;

	        if Tag<>4 then
                begin
	        can_alb:=Taulal.fieldbyname('LIN_CAN1').asFloat;
                dev_alb:=Taulal.fieldbyname('LIN_DEV1').asFloat;
	        can1_alb:=Taulal.fieldbyname('LIN_CAN2').asFloat;
                dev1_alb:=Taulal.fieldbyname('LIN_DEV2').asFloat;
             	uni_alb:=Taulal.fieldbyname('LIN_UNI1').asFloat;
                uni1_alb:=Taulal.fieldbyname('LIN_UNI2').asFloat;
                end
                else   //Albarà Compra
                begin
     	        can_alb:=Taulal.fieldbyname('LIN_CAN').asFloat; {alb.compra}
                verde:=Taulal.fieldbyname('LIN_PV').asFloat;
                Tot_verde:=Taulal.fieldbyname('LIN_PVT').asFloat;
                end;

            if (art_alb<>'') then
            begin
              if Tag=4 then             { Albarà de Compra }
              begin
              ctaTie:='';          { Mira si te la subcompta de la botiga }
                 if (tienda<>'') and (art_alb<>'') and (Dgeneral.ARTCLI.locate('ART_COD'+';'+'ART_CLI',vararrayof([art_alb,tienda]),[]))
                    and (Dgeneral.ARTCLI.fieldbyname('ART_CTA').asstring<>'') then
                 ctaTie:=Dgeneral.ARTCLI.fieldbyname('ART_CTA').asstring;

   	           if (bases.albtmp.locate('LIN_ART'+';'+'LIN_NUMC'+';'+'LIN_PRE'+';'+'LIN_GRU1'+';'+'LIN_DTO'+';'+'LIN_CLAVE',vararrayof([art_alb,NumProv,pre_alb,MulEnv,dto_lin,ctaTie]),[])) then
                   buscar:=False;
              end
              else
                begin
	          if (bases.albtmp.locate('LIN_ART'+';'+'LIN_DES'+';'+'LIN_PRE'+';'+'LIN_IVA'+';'+'LIN_DTO',vararrayof([art_alb,des_alb,pre_alb,iva_alb,dto_lin]),[])) then
		  Buscar:=false;
                end;
            end;

             if buscar then
    	     begin
             Bases.Albtmp.append;
	     Bases.Albtmp.FieldByName('lin_art').asstring:=art_alb;
             Bases.Albtmp.FieldByName('LIN_DES').AsString :=des_alb;
             end
             else
             Bases.Albtmp.Edit;

             Bases.Albtmp.FieldByName('LIN_CAN').ASFloat := Bases.Albtmp.FieldByName('LIN_CAN').ASFloat+can_alb;
             Bases.Albtmp.FieldByName('LIN_DEV').asFloat := Bases.Albtmp.FieldByName('LIN_DEV').asFloat+dev_alb;
             Bases.Albtmp.FieldByName('LIN_UNI').ASFloat :=Bases.Albtmp.FieldByName('LIN_UNI').ASFloat+uni_alb;

	         if Tag<>4 then
        	 begin
	      	 Bases.Albtmp.FieldByName('LIN_CAN2').ASFloat :=Bases.Albtmp.FieldByName('LIN_CAN2').ASFloat+can1_alb;
	         Bases.Albtmp.FieldByName('LIN_DEV2').asFloat := Bases.Albtmp.FieldByName('LIN_DEV2').asFloat+dev1_alb;
	         Bases.Albtmp.FieldByName('LIN_UNI2').asFloat := Bases.Albtmp.FieldByName('LIN_UNI2').asFloat+uni1_alb;
	         Bases.Albtmp.FieldByName('LIN_EN1').asString := Taulal.fieldbyname('LIN_EN1').asString;
                 end
                 else             { Albarà de Compra }
                 begin
                 Bases.Albtmp.FieldByName('LIN_NUMC').asString:= numProv;
                 Bases.Albtmp.FieldByName('LIN_TOT4').asString:= numFab;
                    if ctaTie<>'' then
                    Bases.Albtmp.FieldByName('LIN_CLI').asString:= tienda;
                 Bases.Albtmp.FieldByName('LIN_CLAVE').asString:= ctaTie; {CTA POR TIENDA}
                 Bases.Albtmp.FieldByName('LIN_GRU1').asString:= mulEnv;
                 Bases.Albtmp.FieldByName('LIN_EN1').asFloat:=uni1_alb; {Graba l'envas}
       	      	 Bases.Albtmp.FieldByName('LIN_CAN2').ASFloat :=verde;
       	      	 Bases.Albtmp.FieldByName('LIN_DEV2').ASFloat :=Bases.Albtmp.FieldByName('LIN_DEV2').ASFloat+Tot_verde;
                 end;

	     	 Bases.Albtmp.FieldByName('LIN_PRE').asFloat:= pre_alb;
                 Bases.Albtmp.FieldByName('LIN_IVA').AsString := iva_alb;
	     	 Bases.Albtmp.FieldByName('LIN_DTO').Asstring := dto_lin;
             Bases.Albtmp.Post;
	    end;
            Taulal.Next;
        end;
      end;
             TaulaFac.append;
             TaulaFac.FieldByName('ALB_NUM').asInteger:=num_alb;

                if Tag=4 then {Alb.compra}
                TaulaFac.FieldByName('ALB_VEH').asString:=Inttostr(num_alb);

             TaulaFac.FieldByName('ALB_SERIE').asstring:=dbSerie.Text;
             TaulaFac.FieldByName('alb_clave').asstring:=dbSerie.Text+trim(inttostr(num_alb));
             TaulaFac.FieldByName('alb_cli').asstring:=cliente;
             TaulaFac.FieldByName('alb_fec').asstring:=edit3.text;
             TaulaFac.FieldByName('ALB_DTO').Value := dte;
	     TaulaFac.FieldByName('ALB_FECF').asString := Edit3.text;
	     TaulaFac.FieldByName('ALB_RE').asboolean := req;

             	{ Graba el periodo de facturación }
             if Tag<>4 then                             {Alb.compra}
             TaulaFac.FieldByName('ALB_REF').asString :=Edit1.text+' AL '+Edit2.Text;

             if iva_inc then
             TaulaFac.FieldByName('ALB_TIP').AsString := 'T'
             else
             TaulaFac.FieldByName('ALB_TIP').AsString := 'F';
             if Tag>2 then
	     TaulaFac.FieldByName('ALB_PAGO').AsString := Dbpago.keyValue
             else
	     TaulaFac.FieldByName('ALB_PAGO').AsString := Taulac.fieldbyname('cli_for').asstring;

             If Taulac.fieldbyname('cli_REB').asBoolean=True then
	     TaulaFac.FieldByName('ALB_ST').AsString :='S';
             TaulaFac.Post;

   	  for l:=0 to  MaxAlb.Count -1 do
	  begin
          Taula.locate( 'Alb_clave', trim(Dbserie.text)+trim(MaxAlb.Strings[L]),[]);
          Taula.Edit;
          Taula.fieldbyname('ALB_FACT').AsString:=trim(Dbserie.text)+Inttostr(num_alb);
          Taula.Post;
          end;
       	       { Pasa lineas al faclin }
                Bases.Query1.close;
	        Bases.Query1.sql.clear;
                Bases.Query1.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');
                bases.query1.sql.add('order by lin_art');

                Bases.Query1.Open;
   	while not (Bases.Query1.Eof) do
        begin
	   can_alb:=Bases.Query1.fieldbyname('LIN_CAN').asFloat;
	   dev_alb:=Bases.Query1.fieldbyname('LIN_DEV').asFloat;
	   can1_alb:=Bases.Query1.fieldbyname('LIN_CAN2').asFloat;
	   dev1_alb:=Bases.Query1.fieldbyname('LIN_DEV2').asFloat;
        Tlineas.append;
	Tlineas.Fieldbyname('LIN_CLAVE').asstring:=dbSerie.text+inttostr(num_alb);
        Tlineas.FieldByName('LIN_SERIE').AsString := dbserie.Text;
        Tlineas.FieldByName('LIN_DOC').AsInteger := num_alb;
    	Tlineas.FieldByName('LIN_NUM').AsInteger := num_lin;
        Tlineas.FieldByName('LIN_FEC').AsString := edit3.Text;
    	Tlineas.FieldByName('LIN_CLI').Value := cliente;
	Tlineas.FieldByName('LIN_ART').AsString := Bases.Query1.fieldbyname('LIN_ART').asstring;
        Tlineas.FieldByName('LIN_DES').AsString :=Bases.Query1.fieldbyname('lin_DES').asstring;

        if Tag<>4 then
        begin
	Tlineas.FieldByName('LIN_CAN1').ASFloat := can_alb;
	Tlineas.FieldByName('LIN_DEV1').value := dev_alb;
	Tlineas.FieldByName('LIN_CAN2').ASFloat := can1_alb;
	Tlineas.FieldByName('LIN_DEV2').value := dev1_alb;
        Tlineas.FieldByName('LIN_UNI2').asFloat :=Bases.Query1.fieldbyname('LIN_UNI2').asFloat;
	Tlineas.FieldByName('LIN_EN1').asString :=Bases.Query1.fieldbyname('LIN_EN1').asString;
	end
        else            { ALBARA de Compra }
        begin
        Tlineas.fieldbyname('LIN_FB').asstring:=Bases.Query1.fieldbyname('LIN_TOT4').asstring;
        Tlineas.fieldbyname('LIN_NUMC').asstring:=Bases.Query1.fieldbyname('LIN_NUMC').asstring;
        Tlineas.fieldbyname('LIN_TEN').asstring:=Bases.Query1.fieldbyname('LIN_CLI').asstring;
        Tlineas.fieldbyname('LIN_ENV').asstring:=Bases.Query1.FieldByName('LIN_EN1').asString;
        Tlineas.FieldByName('LIN_GRU1').asString:=Bases.Query1.FieldByName('LIN_GRU1').asString;
        Tlineas.FieldByName('LIN_PV').asString:=Bases.Query1.FieldByName('LIN_can2').asString;
        end;

        Tlineas.FieldByName('LIN_UNI').ASFloat := Bases.Query1.fieldbyname('LIN_UNI').asFloat;
	Tlineas.FieldByName('LIN_CAN').ASFloat := can_alb;
	Tlineas.FieldByName('LIN_DEV').ASFloat := Dev_alb;
	Tlineas.FieldByName('LIN_PRE').asstring := Bases.Query1.fieldbyname('LIN_PRE').asString;
        Tlineas.FieldByName('LIN_IVA').AsString := Bases.Query1.fieldbyname('LIN_IVA').asString;
	Tlineas.FieldByName('LIN_DTO').Asstring :=Bases.Query1.fieldbyname('LIN_dto').asString;
	             { Calcul total }
	       tot_can:=can_alb+can1_alb;
    	       tot_dev:=dev_alb+dev1_alb;

           calcul :=(tot_can-tot_dev)*(Tlineas.FieldByName('LIN_PRE').AsFloat);
  	       calcul := calcul - (calcul * (Tlineas.FieldByName('LIN_DTO').AsFloat)/100);
           calcul1:= FormatNum(7,Floattostr(calcul),totDec,12);
        	     { Calcul 1 }
           calcul :=((can_alb-dev_alb)*Tlineas.FieldByName('LIN_PRE').AsFloat);

           if Tag=4 then  { Alb. Compra }
           begin
              if Tlineas.FieldByName('LIN_GRU1').asString='1' then {Unitat * PVP}
              calcul :=(Tlineas.FieldByName('LIN_UNI').ASFloat*Tlineas.FieldByName('LIN_PRE').AsFloat);
           end;

	   calcul := calcul - (calcul * (Tlineas.FieldByName('LIN_DTO').AsFloat)/100);
         Tlineas.FieldByName('LIN_IMP').AsString:= FormatNum(7,Floattostr(calcul),totDec,12);

             if Tag<>4 then
	     begin            	 { Calcul 2 }
             Tlineas.FieldByName('LIN_IMP1').AsString:= FormatNum(7,Floattostr(calcul),totDec,12);
             calcul:=strtoFloat(calcul1)-Tlineas.FieldByName('LIN_IMP1').AsFloat;
             Tlineas.FieldByName('LIN_IMP2').AsString:= FormatNum(7,Floattostr(calcul),totDec,12);
           	 total:=total+Tlineas.FieldByName('LIN_IMP2').AsFloat;
             end
             else         //Albarà Compra
             begin
             Tlineas.FieldByName('LIN_PVT').asstring := Bases.Query1.fieldbyname('LIN_DEV2').asString;
             Tlineas.FieldByName('LIN_IMP').Asfloat:= Tlineas.FieldByName('LIN_IMP').Asfloat+ Tlineas.FieldByName('LIN_PVT').Asfloat;
             Tlineas.FieldByName('LIN_IMP').AsString:= FormatNum(7,Tlineas.FieldByName('LIN_IMP').AsString,totDec,12);
             end;

         Tlineas.Post;
             Dmalbaran.calcularTotal(Tlineas);
             num_lin:=num_lin+1;
         Bases.Query1.Next;
         end;
             { Graba Cabecera Fra }
	     TaulaFac.locate( 'Alb_clave', trim(Dbserie.text) + trim(inttostr(num_alb)),[]);
             TaulaFac.Edit;
             if Tag<>4 then
             begin   { Datos del 2 }
             TaulaFac.FieldByName('ALB_BRU12').AsString :=floattostr(total);
	     	des := ((total) * dte) / 100;
	     TaulaFac.FieldByName('ALB_DES2').AsString := FormatNum(7,Floattostr(des),totDec,12);
             TaulaFac.FieldByName('ALB_PTS2').AsString :=FormatNum(7,Floattostr(total-des),totDec,12);
             end;
	             TaulaFac.FieldByName('ALB_FACT').AsString := '1';
        	     If total<>0 then
	             TaulaFac.FieldByName('ALB_FACT').AsString := '2';
        	     TaulaFac.Post;

	Dmalbaran.GrabarCabecera(dte,TaulaFac,Iva_Inc,Req);
        If Tag=4 then         {Fra Compra}
        CreaPAgo(TaulaFac,Dmcompras.Facrem,'','')
        else
        CreaPAgo(TaulaFac,DMalbaran.Facrec,'','');

 INC(fras);
 numFra:= inttostr(num_alb);

   Label8.Caption:=Ms(241)+' '+inttostr(num_alb);
   Repaint;
   except
   error:=True;
   Missatge(Ms(443),Ms(231),application,mb_ok+ mb_iconexclamation);
  end;
    		    { IMPRIMIR FACURA }
    if (checkImp.Checked) and (not error)  then
    begin
        if (Bases.GTIPOIMP.locate('G_COD',4,[])) and (Bases.GTIPOIMP.fieldbyname('G_NOM').asString<>'') then
        try
        Printer.Refresh;
        for J:=0 to Printer.Printers.Count-1 do   //Busca L'IMPRESORA per nom
           if copy(trim(Printer.Printers.Strings[J]),1,10) = copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
           ImpLis:=J;
        except
        end;
             ClaveF:= TaulaFac.FieldByName('ALB_CLAVE').AsString; //No tocar
        Dgeneral.clientes.locate('CLI_COD',TaulaFac.fieldbyname('ALB_CLI').asString ,[]);
           Bases.Gimpres.Locate('G_COD',Dgeneral.clientes.fieldbyname('cli_impf').asString,[]);
        nformat:=Bases.Gimpres.fields[2].asString;      //nom de l'arxiu a imprimir

        if pos('QR2',Nformat)>0 then    //POR QR
        begin
        ReportPrinterDialog1.PrinterSettings.PrinterIndex:=ImpLis;
            if Dgeneral.clientes.fieldbyname('CLI_NCOP1').asString<>'' then
            ReportPrinterDialog1.PrinterSettings.copies:=Dgeneral.clientes.fieldbyname('CLI_NCOP1').asInteger;

        ReportPrinterDialog1.PrintReport(unitat+'\facwin\'+Nformat);
              if (TaulaFac.FieldByName('ALB_PTS2').AsString<>'') and (TaulaFac.FieldByName('ALB_PTS2').AsString<>'0') then   //Fra. del % parte 2
              begin
              Bases.Gimpres.Locate('G_COD',Dgeneral.clientes.fieldbyname('CLI_IA2').asString,[]);
              ReportPrinterDialog1.PrintReport(unitat+'\facwin\'+Bases.Gimpres.fields[2].asString);
              end;
        end
        else         //ANTIGUO por MS-DOS
        Dmalbaran.ImprimeAlb(dbserie.Text+inttostr(num_alb),Dmalbaran.DataFac,'','4');
    end;
end;



procedure TFrmFactAlb.Edit2Exit(Sender: TObject);
begin
 label13.caption:=Ms(24+DayofWeek(strTodate(edit2.text)));
 if Tag>2 then
 BtngridClick(Sender);
end;


procedure TFrmFactAlb.Edit3Exit(Sender: TObject);
begin
label14.caption:=Ms(24+DayofWeek(strTodate(edit3.text)));
end;


procedure TFrmFactAlb.ComboGfactKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
Key:=0;
end;

procedure TFrmFactAlb.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconHand);
end;



procedure TFrmFactAlb.EditDate1Exit(Sender: TObject);
begin
label12.caption:=Ms(24+DayofWeek(strTodate(edit1.text)));
end;


procedure TFrmFactAlb.Edit1Exit(Sender: TObject);
begin
label12.caption:=Ms(24+DayofWeek(strTodate(edit1.text)));
end;


procedure TFrmFactAlb.Edit1Enter(Sender: TObject);
begin
label12.caption:='';
label13.caption:='';
end;


procedure TFrmFactAlb.BtnHelpClick(Sender: TObject);
begin
Application.HelpCommand(help_context,HelpContext);
end;

procedure TFrmFactAlb.Edit7KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmFactAlb.CheckImpExit(Sender: TObject);
begin
if Tag<>3 then
BtnAceptaClick(Sender);
end;


procedure TFrmFactAlb.BtnGridClick(Sender: TObject);
begin
if edit7.text='' then
begin
Missatge(Ms(0)+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconExclamation);
exit;
end;
    Bases.queryCli.sql.clear;
    if Tag=4 then
    Bases.QueryCli.sql.add('SELECT alb_num,alb_fec,alb_cli,g_des as cli_raz,alb_dto,alb_pts,sum(alb_bim1+alb_bim2+alb_bim3) as base')
    else
    Bases.QueryCli.sql.add('SELECT alb_num,alb_fec,alb_cli,cli_raz,alb_dto,alb_pts');

    Bases.QueryCli.sql.add('FROM '+Taula.Tablename+','+Taulac.Tablename+' WHERE (alb_cli='+camp+')');
    Bases.QueryCli.sql.add('AND (ALB_SERIE='''+Dbserie.Text+''')');
    Bases.QueryCli.sql.add('AND ALB_FACT=""');
    Bases.QueryCli.sql.add('AND ( ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
    Bases.QueryCli.sql.add('AND ( ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit2.text))+'")');
    Bases.QueryCli.sql.add('AND ('+camp+'='+edit7.text+')');

    if Tag=4 then
    Bases.QueryCli.sql.add('GROUP BY alb_num,alb_fec,alb_cli,g_des,alb_dto,alb_pts');

    Bases.QueryCli.SQL.Add('Order by '+Nom_camp);
    Bases.QueryCli.open;

    if (Bases.QueryCli.eof) or (Tag=4) and (Bases.querycli.RecordCount=1)
        and (Bases.querycli.FieldByName('ALB_PTS').asString='') then // no hay datos
    begin
    Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
    Edit1.setfocus;
    end;

       while not(Bases.QueryCli.EOF) do
       begin
          with DbGrid1.selectedRows do
       	  begin
	  currentRowSelected:= True;
          end;
	Bases.QueryCli.Next;
       end;
end;



procedure TFrmFactAlb.DBGrid1Enter(Sender: TObject);
begin
keypreview:=False;
end;

procedure TFrmFactAlb.DBGrid1Exit(Sender: TObject);
begin
keypreview:=True;
end;

procedure TFrmFactAlb.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);
	If Tag=4 then
	CierraData(DmCompras);
MaxAlb.Free;
Bases.queryCli.close;
FrmFactAlb:=nil;
Action:=caFree;
end;


procedure TFrmFactAlb.DBGrid1TitleClick(Column: TColumn);
begin
Nom_Camp:=column.Field.FieldName;
Bases.Querycli.close;
  if Tag=4 then
  Bases.Querycli.Sql.strings[8]:='order by '+nom_camp
  else
  Bases.Querycli.Sql.strings[7]:='order by '+nom_camp;

Bases.Querycli.open;
end;


procedure TFrmFactAlb.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#27 then
BtnAceptaClick(Sender);
end;

procedure TFrmFactAlb.Edit11KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in [DecimalSeparator,'0'..'9', #8]) then
key:=#0;
end;


procedure TFrmFactAlb.Edit7Exit(Sender: TObject);
begin
Bases.Gserie.First;
 DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;
 
    	if (Edit7.Text='') or not (Taulac.locate(Camp,Edit7.text,[])) then
	begin
     	Missatge(Ms(0)+' '+ Edit7.text+' '+ Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
        edit7.SetFocus;
	end
    	else
  	if Tag>1 then
        begin
   	Edit11.Text :=Taulac.fieldbyname('cli_dto').asString;
        Dbpago.KeyValue:=Taulac.fieldbyname('cli_for').asstring;
        end;

if Taulac.fieldbyname('cli_serie').asString<>'' then        
Dbserie.keyvalue:=Taulac.fieldbyname('cli_serie').asString;
end;


procedure TFrmFactAlb.FormCreate(Sender: TObject);
begin
Label5.caption:='Factura a '+Ms(2)+' de';
label9.caption:='';
dbgrid1.Columns[0].title.Caption:=Ms(198);
dbgrid1.Columns[1].title.caption:=Ms(197);
dbgrid1.Columns[2].title.Caption:=Ms(0);
dbgrid1.Columns[3].title.caption:=Ms(36);
dbgrid1.Columns[4].title.caption:=Ms(49);
dbgrid1.Columns[5].title.caption:=Ms(203);
 Nom_Camp:='ALB_FEC';
 DGeneral.GFact.First;
 DbFact.KeyValue := Dgeneral.GFact.Fields[0].asString;

 Bases.Gserie.First;
 DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;

Label22.caption:=Ms(125);
end;


procedure TFrmFactAlb.BtnSumaClick(Sender: TObject);
var
total:real;
L:integer;
texto:string;
begin
if (Bases.Querycli.State=dsInactive) then
Exit;
Bases.Querycli.DisableControls;
total:=0;
texto:='Suma TOTAL:';
if (Sender as TSpeedButton).Tag=1 then
texto:='Suma B.Imp.:';
	for L:=0 to DBGrid1.SelectedRows.Count-1 do
	begin
        Bases.Querycli.Bookmark:=DBGrid1.SelectedRows.items[L];
             if (Sender as TSpeedButton).Tag=0 then
             total:=total+Bases.Querycli.fieldbyname('ALB_PTS').asFloat
             else
             total:=total+Bases.Querycli.fieldbyname('BASE').asFloat;
       	end;
bases.QueryCli.EnableControls;
Missatge(texto+' '+FloatToStrF(total,ffNumber, 10, Totdec),Ms(105), Application, mb_ok+ MB_ICONINFORMATION);
end;


procedure TFrmFactAlb.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;

procedure TFrmFactAlb.Edit4Exit(Sender: TObject);
begin
if (Edit4.Text<>'') then   {Busca el prov.}
begin
   if  not (Taulac.locate(Camp,Edit4.text,[])) then
   begin
   Missatge(Ms(0)+' '+ Edit4.text+' '+ Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
   edit4.Text:='';
   edit4.SetFocus;
   end
   else
   label9.caption:=COPY(Taulac.fieldbyname('G_DES').asString,1,27);
end;
   Taulac.locate(Camp,Edit7.text,[]);  {lo situa en el prov. a Facturar, por si acaso}
end;


procedure TFrmFactAlb.ReportPrinterDialog1BeforeOpenDataset(
  DataSet: TDataSet);
begin
If (DataSet is TQuery) AND (Dataset.Name='FACTURA') then
      With TQuery(DataSet) Do
      begin
       SQL.Delete(SQL.Count-1);
       SQL.Add('SELECT * from FACCABC WHERE ALB_clave="'+claveF+'"');
       end;

If (DataSet is TQuery) AND (Dataset.Name='DETALLADA') then
      With TQuery(DataSet) Do
      begin
       SQL.Delete(SQL.Count-1);
       SQL.Add('SELECT * from ALBCAB WHERE ALB_FACT="'+claveF+'"'+' ORDER BY ALB_FEC');
       end;

If (DataSet is TQuery) AND (Dataset.Name='EMPRESA') then
      With TQuery(DataSet) Do
      begin
       SQL.Delete(SQL.Count-1);
       SQL.Add('SELECT * from '+'"'+unitat+'\facwin\EMPRESA.db"'+' WHERE EM_COD="'+emp_act+'"'+' AND EM_ANY="'+any_act+'"');
       end;

If (DataSet is TQuery) AND (Dataset.Name='VENCIMIENTO') then
      With TQuery(dataSet) Do
      begin
       SQL.Delete(SQL.Count-1);
       SQL.Add('SELECT * from FACREC WHERE ALB_CLAVEF="'+ClaveF+'"'+'AND ALB_ANYT="'+any_act+'"'+' ORDER BY ALB_FEC');
       end;
end;


end.

