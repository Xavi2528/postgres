unit Fabricacio;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Grids,utils, Editdate, DBGrids, buscar1,Reparto , CheckLst,Variants;

type
  TFrmFabricacio = class(TForm)
    Panel2: TPanel;
    Label10: TLabel;
    Edit2: TEdit;
    Edit3: TEdit;
    Label4: TLabel;
    Label5: TLabel;
    Label6: TLabel;
    Label3: TLabel;
    Label7: TLabel;
    Label8: TLabel;
    EditDate1: TEditDate;
    EditDate2: TEditDate;
    Panel3: TPanel;
    BtnSAlir: TSpeedButton;
    BtnPantalla: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnImp: TSpeedButton;
    BtnTecla: TSpeedButton;
    Label13: TLabel;
    Label1: TLabel;
    Label16: TLabel;
    FieldsList: TListBox;
    Label9: TLabel;
    Edit5: TEdit;
    Edit6: TEdit;
    ComboProd: TDBLookupComboBox;
    DbRuta: TDBLookupComboBox;
    Label12: TLabel;
    Label18: TLabel;
    Label19: TLabel;
    Panel5: TPanel;
    Label15: TLabel;
    Label17: TLabel;
    Edit1: TEdit;
    Edit4: TEdit;
    Panel1: TPanel;
    BoxSerie: TCheckBox;
    DBSerie: TDBLookupComboBox;
    Label20: TLabel;
    CheckBox1: TCheckBox;
    ListBox1: TListBox;
    Panel4: TPanel;
    Radio1: TRadioGroup;
    checkdato2: TRadioGroup;
    Panel6: TPanel;
    Label11: TLabel;
    vehi1: TDBLookupComboBox;
    ListGru: TListBox;
    Checkgru: TCheckBox;
    RGpor: TCheckBox;
    BtnUme: TSpeedButton;
    Panel7: TPanel;
    DBCliVen: TDBLookupComboBox;
    Label14: TLabel;
    BtnFor: TSpeedButton;
    Rorden: TRadioGroup;
    Panel8: TPanel;
    Label2: TLabel;
    DBGfab: TDBLookupComboBox;
    Checkalb: TRadioGroup;
    Rord1: TRadioGroup;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
    procedure btnPantallaClick(Sender: TObject);
    procedure Edit1Error(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure EditDate1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnHelpClick(Sender: TObject);
    procedure EditDate1Exit(Sender: TObject);
    procedure EditDate2Exit(Sender: TObject);
    procedure BtnTeclaClick(Sender: TObject);
    procedure Edit2Enter(Sender: TObject);
    procedure Edit5Enter(Sender: TObject);
    procedure BoxSerieClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
    procedure BtnUmeClick(Sender: TObject);
    procedure BtnForClick(Sender: TObject);

  private
    { Private declarations }
    checkdato:integer;
    aQReparto: TQReparto;
    hay_for:boolean;
    procedure ExecQuery(printar:bool);
    procedure Repartiment;
    procedure CreaFor;
    function BuscaGrup:boolean;
  public
    { Public declarations }
 end;

var
     FrmFabricacio: TFrmFabricacio;

implementation

{$R *.DFM}
uses DataBases, Idiomas, RepOrdre1, RepOrdre2 ,RepCoste,
     DmAlbara, DmGeneral, General,Ucrear,RepInfAr, RepTRep, RepFor,
  ListPago;


procedure TFRmFabricacio.ExecQuery(printar:bool);
var
cargo,cli_tar,cli_esp,des_alb,art_alb1,Clave,por,mensa,art_alb,cli_aLb,cli_aLb1:string;
ume,pv_v,dev_V,tot_dto,dev_ant,preu_ant,dev_alb,can_alb:real;
Taula1:TTable;
I,control:integer;
trobat,buscar,grabar,BusTar,encon:boolean;
aQRepOrdre1: TQRepOrdre1;
aQRepOrdre2: TQRepOrdre2;
aQRepInfAr: TQRepInfAr;
QRepCostes: TaQRepCostes;
aQrTotRep: TQrTotRep;
begin
cargo:='S';
mensa:=editdate1.text+' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
       	' a '+editDate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));

     Screen.Cursor := crHourGlass;
 Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

try
por:='WHERE';

    Bases.query1.close;
    Bases.query1.sql.clear;

    	// Fichero Temporal
    Bases.ALBTMP.close;
    Bases.ALBTMP.EmptyTable;
    Bases.ALBTMP.Open;

  if checkGru.checked then	{Por grupo}
  Taula1:=Dgeneral.Gart
  else
  Taula1:=Dgeneral.Articulo;

    Bases.QueryCli.Close;
    Bases.queryCli.sql.clear;

    	case checkdato of
               0:  //Producció del Dia
                  begin
                    if RGpor.Checked then
   	            Bases.QueryCli.sql.add('SELECT lin_artp,lin_des,LIN_GRU1,SUM(LIN_CAN) as lin_can,LIN_CAR,LIN_NUMC')
                    else
   	            Bases.QueryCli.sql.add('SELECT lin_artp,lin_des,SUM(LIN_CAN) as lin_can,LIN_CAR,LIN_NUMC');
	       	  Bases.QueryCli.sql.add('FROM ALBLIN');
                  end;
           1,2,3: begin //Resum de Vendes
      		     Bases.QueryCli.sql.add('SELECT LIN_CLAVE,LIN_ART,LIN_CAN,LIN_DEV,LIN_DTO,LIN_PRE,lin_fec,lin_abo,lin_cli,lin_iva,lin_des');
                     if CheckAlb.ItemIndex=0 then
	             Bases.QueryCli.sql.add('FROM alblin')
                     else
	             Bases.QueryCli.sql.add('FROM faclin');
                  end;
               4: begin	 { Reparto }
                    if RGpor.Checked then
   	            Bases.QueryCli.sql.add('SELECT LIN_CLI,LIN_ART,LIN_DES,LIN_GRU1,SUM(LIN_CAN) as lin_can')
                    else
                    Bases.QueryCli.sql.add('SELECT LIN_CLI,LIN_ART,LIN_DES,SUM(LIN_CAN) as Lin_can');
		      Bases.QueryCli.sql.add('FROM alblin');
                  end;
               5: begin                                    { Abonos }
          	      Bases.QueryCli.sql.add('SELECT LIN_CLI,LIN_ART,LIN_DES,SUM(LIN_DEV) as Lin_can');
		      Bases.QueryCli.sql.add('FROM alblin');
	     	 end;
               7: begin
          	      Bases.QueryCli.sql.add('SELECT LIN_CLI,LIN_ART,LIN_DES,LIN_VEH,SUM(LIN_CAN) Lin_can');
	  	      Bases.QueryCli.sql.add('FROM alblin');
		 end;
               8: begin
         	  Bases.QueryCli.sql.add('SELECT LIN_CLAVE,LIN_FEC,LIN_ABO,LIN_CLI,LIN_ART,LIN_CAN,LIN_DES,LIN_DEV,LIN_RUT,LIN_GRU1,LIN_VIA,LIN_ARTP,lin_serie,lin_clave,lin_doc,lin_des');
       	 	  Bases.QueryCli.sql.add('FROM alblin');
                  end;

               6: begin     { cargos, Encargos,Envasado}
	           if ChecKbox1.Checked then
    	       	   Bases.QueryCli.sql.add('SELECT LIN_CLI,LIN_CLAVE,LIN_ART,LIN_DES,LIN_CAN,LIN_IMP')
                   else
   		    Bases.QueryCli.sql.add('SELECT lin_art,SUM(LIN_CAN) as lin_can,lin_des');
		    Bases.QueryCli.sql.add('FROM alblin');
                  end;
         end;

         Bases.QueryCli.sql.add('WHERE ( LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
         Bases.QueryCli.sql.add('AND ( LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');

      if (edit1.text<>'') or (edit4.text<>'') then
      begin
      Bases.QueryCli.sql.add('AND (lin_via>='''+edit1.text+''')');
      Bases.QueryCli.sql.add('AND (lin_via<='''+edit4.text+''')');
      end;
      if  not (BoxSerie.Checked) and (Dbserie.KeyValue<>null) then
      Bases.QueryCli.sql.add('AND (LIN_SERIE='''+Dbserie.keyvalue+''')');

      if (edit2.text<>'') or (edit3.text<>'') then
      begin
      Bases.QueryCli.sql.add('AND (lin_cli>='''+edit2.text+''')');
      Bases.QueryCli.sql.add('AND (lin_cli<='''+edit3.text+''')');
      end;
      if (edit5.text<>'') and (edit6.text<>'') then
      begin
      Bases.QueryCli.sql.add('AND (lin_art>='''+edit5.text+''')');
      Bases.QueryCli.sql.add('AND (lin_art<='''+edit6.text+''')');
      end;
      if (ComboProd.KeyValue<>'0') and (ComboProd.KeyValue<>null) then
	  Bases.QueryCli.sql.add('AND (LIN_gru1= "' +inttostr(ComboProd.KeyValue) +'")' );
      if (DbRuta.KeyValue<>'0') and (DbRuta.KeyValue<>null) then
	  Bases.QueryCli.sql.add('AND (LIN_RUT= "' +inttostr(DBRuta.KeyValue) +'")' );
      if (Vehi1.KeyValue<>'') and (Vehi1.KeyValue<>null) then
	  Bases.QueryCli.sql.add('AND (LIN_VEH= "' +Vehi1.KeyValue+'")' );

      if (checkdato=0) or (checkdato=4) then
        if (DBGfab.KeyValue<>'0') and (DBGfab.KeyValue<>null) then
	  Bases.QueryCli.sql.add('AND (LIN_CFAB="' +inttostr(DBGfab.KeyValue) +'")' );


    if (edit2.text='') and (edit3.text='') then
    begin
      control:=0;
     for I:=0 to FieldsList.Items.Count-1 do
     begin
      if FieldsList.Selected [I] then
        begin
          if control = 1 then
          Bases.QueryCli.sql.add(','+copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1))
          else
          begin
            Bases.QueryCli.sql.add('AND (lin_cli in(' +copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1));
            control:=1;
          end;
        end;
     end;
      if control>0 then
      Bases.QueryCli.sql.add('))');
    end;

      Case checkdato of
      0 : begin      		{ Producció del Dia }
             if RGpor.Checked then              { Produccio per g.prod }
             begin
             Bases.QueryCli.sql.add('GROUP BY lin_artp,LIN_GRU1,lin_des,LIN_CAR,lin_numc');
       	     Bases.QueryCli.sql.add('ORDER BY LIN_GRU1,lin_artp');
             end
             else
             begin
             Bases.QueryCli.sql.add('GROUP BY lin_artp,lin_des,LIN_CAR,lin_numc');
             Bases.QueryCli.sql.add('ORDER BY lin_artp');
             end;
          end;
      1 : Bases.QueryCli.sql.add('ORDER BY lin_art');
    2,3 : Bases.QueryCli.sql.add('ORDER BY LIN_CLI,LIN_ART');

    	4,5 :      { Reparto/Abonos }
          begin
          if (checkdato=4) then  {reparto}
          Bases.QueryCli.sql.add('AND (LIN_CAR<>'''+cargo+''')');

          Bases.QueryCli.sql.add('GROUP BY LIN_CLI,LIN_ART,LIN_DES');
               if (RGpor.Checked) and (checkdato=4) then  {reparto}
               Bases.QueryCli.sql.add(',LIN_GRU1');
          Bases.QueryCli.sql.add('ORDER BY lin_cli,lin_art');
          end;

	  7 :      { Carrecs }
    	  begin
	  Bases.QueryCli.sql.add('GROUP BY LIN_CLI,LIN_ART,LIN_DES,LIN_VEH');
   	  Bases.QueryCli.sql.add('ORDER BY lin_veh,lin_cli,lin_art');
	  end;

      8 : begin    { Informació Article }
            if (Radio1.ItemIndex=0) then
  	    Bases.Querycli.sql.add('AND LIN_CAN<>0')
            else
   	    Bases.Querycli.sql.add('AND LIN_DEV<>0');

            if checkgru.Checked then
            Bases.QueryCli.sql.add('ORDER BY lin_art,LIN_FEC,lin_cli,lin_via,lin_serie,lin_doc')
            else
            Bases.QueryCli.sql.add('ORDER BY lin_art,LIN_FEC,lin_serie,lin_doc')
          end;
      6 :
          begin
	      Bases.QueryCli.sql.add('AND '+ListBox1.items[Radio1.itemIndex]+'="S"');
	     if not ChecKbox1.Checked then
             begin
    	      Bases.QueryCli.sql.add('GROUP BY lin_art,lin_des');
              Bases.QueryCli.sql.add('ORDER BY lin_art');
             end
             else
              	begin
                if checkdato2.itemIndex=0 then
		    Bases.QueryCli.sql.add('ORDER BY lin_cli,lin_art')
                else
    	    	  Bases.QueryCli.sql.add('ORDER BY lin_CLAVE,lin_art');
                end;
	    end;
      end;
	  Bases.QueryCli.Open;


      	case checkdato of
        0: begin		 //Producció del Dia
	    while not (Bases.QueryCli.eof) do
	    begin
	    art_alb:=Bases.QueryCli.fieldbyname('lin_artp').asstring;
            can_alb:=Bases.QueryCli.fieldbyname('lin_can').asfloat;
            grabar:=True;
                if Bases.QueryCli.fieldbyname('lin_numc').asString<>'' then
                grabar:=False
                else
    	       	if (art_alb<>'') and (Dgeneral.ARTICULO.locate('art_cod',art_alb,[])) then
                grabar:=BuscaGrup;

               if (grabar) and (can_alb>0) and (Bases.QueryCli.fieldbyname('lin_car').asstring<>'S') then
               begin
               trobat:=False;

                  ume:=0;
                 if Dgeneral.ARTICULO.fieldbyname('ART_CA').asString<>'' then
                 try
                 ume:= Dgeneral.ARTICULO.fieldbyname('ART_CA').asfloat;
                 except
                 ume:=0;
                 end;

                 if (art_alb<>'') then
                 begin
                   if (RGpor.Checked) and (Bases.QueryCli.fieldbyname('lin_gru1').asstring<>'') then
                   trobat:=Bases.Albtmp.locate('lin_art'+';'+'lin_gru1',vararrayof([art_alb,Bases.QueryCli.fieldbyname('lin_gru1').asstring]),[])
                   else
                   trobat:=Bases.Albtmp.locate( 'LIN_ART', art_alb,[]);
                 end;

                 if trobat then
	         Bases.Albtmp.Edit
                 else
                 begin
	         Bases.Albtmp.append;
   	         Bases.Albtmp.FieldByName('lin_art').asstring:=art_alb;

                    if (checkdato=0) and (RGPor.Checked)  then  	 {PER G.PROD.}
	            Bases.Albtmp.FieldByName('lin_gru1').asstring:=Bases.QueryCli.fieldbyname('lin_gru1').asString;

                    if (art_alb<>'') then
	            Bases.Albtmp.FieldByName('lin_des').asstring:=Dgeneral.ARTICULO.fieldbyname('art_DES').asString
                    else
	            Bases.Albtmp.FieldByName('lin_des').asstring:=Bases.QueryCli.fieldbyname('LIN_DES').asString;
                 end;
	  	 Bases.Albtmp.FieldByName('lin_can').asfloat:=Bases.Albtmp.FieldByName('lin_can').asfloat+can_alb;

                 if (checkdato=0) then      //PRODUCCIÓ
                 begin
	         Bases.Albtmp.FieldByName('lin_uni1').asstring:=Dgeneral.ARTICULO.fieldbyname('art_ctai').asString;
                       Dgeneral.GART.Locate('G_COD',Dgeneral.ARTICULO.fieldbyname('art_gru').asString,[]);
	         Bases.Albtmp.FieldByName('lin_des1').asstring:=Dgeneral.GART.fieldbyname('G_DES').asString;
                 end;
                       if BtnUme.Tag=1 then    { calcula UME }
                       try
                       Bases.Albtmp.FieldByName('lin_dev').asfloat:=(Bases.Albtmp.FieldByName('lin_can').asfloat*ume)/100;
                       Bases.Albtmp.FieldByName('lin_dev').asString:= FloatToStrF(Bases.Albtmp.FieldByName('lin_dev').asfloat,ffFixed, 12,2);
                       except
                       end;
                 Bases.Albtmp.Post;
               end;
                  Bases.QueryCli.Next;
            end;
                   // Quantitat Mínima Producció
                 Bases.Albtmp.first;
	 while not (Bases.Albtmp.eof) do
	 begin
	       art_alb:=Bases.Albtmp.fieldbyname('lin_art').asstring;
               can_alb:=Bases.Albtmp.fieldbyname('lin_can').asfloat;
          if art_alb<>'' then
          begin
                Dgeneral.ARTICULO.locate('art_cod',art_alb,[]);
            if (Dgeneral.ARTICULO.fieldbyname('art_minp').asString<>'')
	         and (Dgeneral.ARTICULO.fieldbyname('art_minp').asFloat>can_alb) then
	     begin
	     Bases.Albtmp.edit;
       	        can_alb:=Dgeneral.ARTICULO.fieldbyname('art_minp').asFloat;
	     Bases.Albtmp.FieldByName('lin_can').asfloat:=can_alb;
	     Bases.Albtmp.post;
             end;
            end;
               Bases.Albtmp.next;
           end;
	 end;

    4,5,7: Repartiment;

    1,2,3 : begin 	 { Prepara el llistat en el Albtmp.dbf }
         while not (Bases.QueryCli.eof) do
         begin
        	  clave:= Bases.QueryCli.fieldbyname('lin_clave').asstring;
	     	  art_alb:=Bases.QueryCli.fieldbyname('lin_art').asstring;
	     	  art_alb1:=art_alb;
       	          can_alb:=Bases.QueryCli.fieldbyname('lin_can').asFloat;
        	  dev_alb:=Bases.QueryCli.fieldbyname('lin_dev').asFloat;
	          cli_alb:=Bases.QueryCli.fieldbyname('lin_cli').asstring;
	          cli_alb1:=cli_alb;
                  tot_dto:=0;

       if (can_alb<>0) or (dev_alb<>0) then
       begin
          dGeneral.CLIENTES.Locate('cli_cod',cli_alb,[]);
             { Tarifa del client }
          cli_tar := dGeneral.CLIENTES.FieldByName('CLI_tar').asstring;
          cli_esp := dGeneral.CLIENTES.FieldByName('CLI_ESP').asstring;
          Buscar:=True;
          encon:=True;
          pv_v:=Bases.QueryCli.fieldbyname('lin_pre').asFloat;
          preu_ant:=Bases.QueryCli.fieldbyname('lin_pre').asFloat*can_alb;
          preu_ant:=preu_ant-((preu_ant*Bases.QueryCli.fieldbyname('lin_dto').asFloat)/100);
          dev_ant:=Bases.QueryCli.fieldbyname('lin_pre').asFloat*dev_alb;
          dev_ant:=dev_ant-((dev_ant*Bases.QueryCli.fieldbyname('lin_dto').asFloat)/100);

          tot_dto:=tot_dto+ Bases.QueryCli.fieldbyname('lin_dto').asFloat;

             if (art_alb<>'') or (CheckGru.Checked) then
             buscar:=False;

             if (art_alb<>'') and (Dgeneral.ARTICULO.locate('art_cod',art_alb,[])) then
             begin
             buscar:=True;
                    if CheckGru.Checked then
            	    begin
                    art_alb1:=Dgeneral.ARTICULO.fieldbyname('art_gru').asstring;
	                  if checkdato=3 then {Resum Costos}
        	          cli_alb1:=art_alb1;
                    end;
             end;

            if (checkdato>1) then
            begin
                if checkdato=3 then     {Resum Costos}
	        Bases.albtmp.locate('lin_Cli',cli_alb1,[])
                else
                if (art_alb<>'') then
                  if (Edit2.text<>'') and (Edit3.Text<>'') then
                  Bases.Albtmp.locate('lin_art'+';'+'lin_Cli',vararrayof([art_alb1,cli_alb]),[])
                  else
                  Bases.Albtmp.locate('lin_art',art_alb1,[]);
            end
            else         {Resum Vendes}
            begin
                if (art_alb<>'') then
                  if Rgpor.Checked then
                  encon:=Bases.Albtmp.locate('lin_art'+';'+'lin_can2',vararrayof([art_alb1,pv_v]),[])
                  else
                  Bases.Albtmp.locate( 'LIN_ART', art_alb1,[]);
            end;

	 	Dmalbaran.albcab.locate( 'Alb_clave', Clave,[]);

             preu_ant:=preu_ant-(preu_ant*dmalbaran.albcab.fieldbyname('alb_dto').asFloat/100);
         	 preu_ant:=strtofloat(FloatToStrF(Preu_ant,ffFixed, 12,Totdec));
             dev_ant:=dev_ant-(dev_ant*dmalbaran.albcab.fieldbyname('alb_dto').asFloat/100);
             dev_ant:=strtofloat(FloatToStrF(dev_ant,ffFixed, 12,TotDec));

             tot_dto:=tot_dto+dmalbaran.albcab.fieldbyname('alb_dto').asFloat;

              if dGeneral.CLIENTES.FieldByName('CLI_INC').Asboolean=False then
              begin       { Calcula Iva en IVa no INC, cliente sin Iva Incl. }
                if (Bases.QueryCli.fieldbyname('lin_iva').asstring<>'')
                    and (Bases.TIVA.Locate('tpci',Bases.QueryCli.fieldbyname('lin_IVA').asstring,[])) then
                begin
                preu_ant:=preu_ant+(preu_ant*Bases.Tiva.fieldbyname('tpci').asFloat/100);
                dev_ant:=dev_ant+(dev_ant*Bases.Tiva.fieldbyname('tpci').asFloat/100);
                end;
              end;

             if dGeneral.CLIENTES.fieldbyname('CLI_REQ').asBoolean then
             begin        { Calcula el regim. d'equivalencia }
                if (Bases.QueryCli.fieldbyname('lin_iva').asstring<>'')
                    and (Bases.TIVA.Locate('tpci',Bases.QueryCli.fieldbyname('lin_IVA').asstring,[])) then
                begin
                preu_ant:=preu_ant+(preu_ant*Bases.Tiva.fieldbyname('tpcr').asFloat/100);
                dev_ant:=dev_ant+(dev_ant*Bases.Tiva.fieldbyname('tpcr').asFloat/100);
                end;
             end;

                if (panel7.Visible) and (DBCliVen.KeyValue<>'0') and (DBCliVen.KeyValue<>null) then
                  if dGeneral.CLIENTES.FieldByName('CLI_VEN').AsInteger<>DBCliVen.KeyValue then
                  buscar:=False;

		             if Buscar then
	        	     buscar:=BuscaGrup;
    	 if  buscar then
       	 begin
	    if CheckGru.Checked then
	    Dgeneral.Gart.locate( 'G_COD',art_alb1,[]);

            if (checkdato=2) and (Edit2.text='') and (Edit3.Text='') then
            cli_alb1:='1';   //llistat costos total   //sense client ho fa total

             if (art_alb1<>Bases.Albtmp.fieldbyname('lin_art').asstring) and (checkdato<>3) or
                (cli_alb1<>Bases.Albtmp.FieldByName('lin_cli').asstring)
      	           and (checkdato>1) or (art_alb1='') and (checkdato<>3) or not (encon) then
             begin
             Bases.Albtmp.append;
               if art_alb1<>'' then
	       Bases.Albtmp.FieldByName('lin_art').asstring:=Taula1.fields[0].asstring;

             if checkGru.Checked then
    	     Bases.Albtmp.FieldByName('lin_des').asstring:=Taula1.fields[1].asstring
             else
    	     Bases.Albtmp.FieldByName('lin_des').asstring:=Bases.QueryCli.fieldbyname('lin_des').asstring;

    	         if (checkdato=1) and (RGpor.Checked) then
                 begin
                    if (art_alb<>'') then
                    Bases.Albtmp.FieldByName('lin_can2').asfloat:=pv_v
                    else
                    Bases.Albtmp.FieldByName('lin_can2').asstring:=Bases.QueryCli.fieldbyname('lin_pre').asstring;
                 Bases.Albtmp.FieldByName('lin_dev2').asfloat:=tot_dto;
	         end;

	  	 if (checkdato>1) then
    	    	 begin
	    	 Bases.Albtmp.FieldByName('lin_cli').asString:=cli_alb1;
		 Bases.Albtmp.FieldByName('lin_des1').asString:=dGeneral.CLIENTES.fieldbyname('cli_raz').asstring;

		    if (checkdato=3) then
                    begin
                       if checkGru.Checked then
		       Bases.Albtmp.FieldByName('lin_des').asstring:=Taula1.fields[1].asstring
                       else
		       Bases.Albtmp.FieldByName('lin_des').asString:=dGeneral.CLIENTES.fieldbyname('cli_raz').asstring
                    end
                    else
                       if (checkdato=2) and (Checkgru.Checked=False) then  { PVP Cost }
     	    	       Bases.Albtmp.FieldByName('lin_tot3').asFloat:=Dgeneral.ARTICULO.fieldbyname('art_cos').asFloat;
          	  end;
            end
	    else                   { ya existe }
   	    Bases.Albtmp.Edit;

	    	 Bases.Albtmp.FieldByName('lin_can').asfloat:=can_alb+Bases.Albtmp.fieldbyname('lin_can').asFloat;
   	   	 Bases.Albtmp.FieldByName('lin_imp').asfloat:=(preu_ant-dev_ant)+Bases.Albtmp.fieldbyname('lin_imp').asFloat;
	       	 Bases.Albtmp.FieldByName('lin_pre').asfloat:=preu_ant+Bases.Albtmp.fieldbyname('lin_pre').asFloat;
    	   	 Bases.Albtmp.FieldByName('lin_dev').asfloat:=dev_alb+Bases.Albtmp.fieldbyname('lin_dev').asFloat;
	         { Listat Costos i Resum Costos }
    	  	 Bases.Albtmp.FieldByName('lin_tot2').asFloat:=Bases.Albtmp.FieldByName('lin_tot2').asFloat+dev_ant;

   	          if (checkdato=2) and (Checkgru.Checked=True) or (checkdato=3) then
    	   	  Bases.Albtmp.FieldByName('lin_tot3').asFloat:=Bases.Albtmp.FieldByName('lin_tot3').asFloat+(Dgeneral.ARTICULO.fieldbyname('art_cos').asFloat*(can_alb));
              Bases.Albtmp.Post;
           end;
          end;
          	Bases.QueryCli.Next;
      end;
   end;
end;

 Screen.Cursor := crDefault;

   if (Checkdato<>8) then
   begin
  	Bases.Albtmp.first;
      if (Bases.Albtmp.Eof) and (Checkdato<>6)
       	 or (Bases.QueryCli.Eof) and (Checkdato=6) then // no hay datos
      begin
       Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconInformation);
           if (checkdato=4) or (checkdato=5)  or (checkdato=7) then
       	   aQReparto.Free;
       Exit;
      end;

     if (checkdato<4) and (checkdato<>0) then
     begin                        {Suma para %}
     Bases.query1.close;
     Bases.query1.sql.clear;
     Bases.Query1.sql.add('SELECT lin_cli,SUM(LIN_CAN) as Lin_cant,SUM(LIN_dev) as Lin_Devt,SUM(LIN_IMP) as Lin_impt');
     Bases.Query1.sql.add('FROM "'+Bases.ALBTMP.Tablename+'"');
     Bases.Query1.SQL.Add('GROUP BY lin_cli');
     Bases.query1.open;
     end;
   end;


		     { Prepara el Llistat }
    case checkdato of

    2,3: begin      { R. Costes/llistat Costes }
         while not (Bases.Query1.eof) do
    	 begin
	 bases.Albtmp.locate('lin_cli',Bases.Query1.FieldByName('lin_cli').asString,[]);
	         while (Bases.Albtmp.FieldByName('lin_cli').asString=Bases.Query1.fields[0].asstring)
	  		and not (Bases.Albtmp.eof) do
        	 begin
    		 bases.Albtmp.edit;
                 Bases.Albtmp.FieldByName('lin_tot1').asFloat:=Bases.Query1.fields[1].asFloat;
	         Bases.Albtmp.FieldByName('lin_iva').asFloat:=Bases.Query1.fields[2].asFloat;
	         Bases.Albtmp.FieldByName('lin_tot4').asFloat:=Bases.Query1.fields[3].asFloat;
             Bases.Albtmp.Post;
	     Bases.Albtmp.Next;
    	     end;
         Bases.Query1.Next;
         end;

             Bases.query1.close;
             Bases.query1.sql.clear;
             Bases.Query1.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');
   	     Bases.Query1.SQL.Add('ORDER BY LIN_CLI');
               case rOrd1.itemindex of
            	0: Bases.Query1.SQL.Add(',LIN_ART');
            	1: Bases.Query1.SQL.Add(',LIN_DES');
                2: Bases.Query1.SQL.Add(',LIN_CAN desc');
                3: Bases.Query1.SQL.Add(',LIN_IMP desc');
        	end;
               Bases.query1.OPEN;

       	 QRepCostes:=TaQRepCostes.Create(nil);
         QRepCostes.PrinterSettings.PrinterIndex:=ImpLis;
         QrepCostes.qrlabeldes.caption:= mensa;
         Qrepcostes.qrlabelOrd.caption:=ComboProd.Text+' '+Dbcliven.text;
         QrepCostes.qrlabelOrd1.caption:=DbRuta.Text;
         QrepCostes.qrlabel1.caption:=caption;
         QrepCostes.QRLabel9.Caption:=nom_act;

         if (checkDato=2) and  not (checkBox1.checked) and (Edit2.text<>'') and (Edit3.Text<>'') then
         begin
	     QrepCostes.QrGroup1.ForceNewPage:=False;
	     QrepCostes.QrExpr22.Expression:='LIN_DES1';
	     QrepCostes.QrExpr1.Expression:='';
         end;

         if (checkDato=2) and (Edit2.text='') and (Edit3.Text='') then
         QrepCostes.QrExpr1.Expression:='';
         
	     if checkDato=3 then 	//Resum Costes
    	     begin
             QrepCostes.qrgroup1.Expression:='';
             QrepCostes.qrExpr1.Expression:='';
             QrepCostes.qrExpr6.Expression:='';
	     QrepCostes.QRExpr14.Expression:='';
             QrepCostes.qrExpr16.Expression:='lin_cli';
             QrepCostes.QRExpr2.Expression:='';
             QrepCostes.QRExpr3.Expression:='';
  	     end
             else
                  begin
	              if idioma= 'Catala' then
    		      QrepCostes.qrlabel3.caption:='Quan';
        	      QrepCostes.qrlabel14.caption:=Ms(62);
		      QrepCostes.qrlabel15.caption:='T.'+Ms(62);
	   	      QrepCostes.qrlabel4.caption:=Ms(34);
                  end;

           if (checkDato=2) and  (checkgru.checked=True)  or (checkDato=3) then
           begin
           QrepCostes.QRExpr14.Expression:='sum(lin_tot3)';
           QrepCostes.QRExpr7.Expression:='lin_tot3';
	   QrepCostes.QRExpr21.Expression:='';
           QrepCostes.QRExpr8.Expression:='lin_imp-lin_tot3';
           QrepCostes.QRExpr15.Expression:='sum(lin_imp-lin_tot3)';
           end;
                   if printar then    //por impresora
       	    	   QrepCostes.Print
		   else
		   QrepCostes.preview; //por Pantalla

	        QrepCostes.Free;
    	          if not printar then
                  application.ProcessMessages;
            end;

        4,5,7:	begin                {reparto}
	        aQreparto.qrlabel5.caption:=COPY(nom_act,1,20);
                aQReparto.ReportTitle:=caption;
	        aQreparto.qrlabel1.caption:=caption;
  	        aQreparto.Qrlabel7.caption:=Ms(34);
	        aQreparto.Qrlabel18.caption:=mensa;
                aQreparto.qrlabelOrd.caption:=ComboProd.Text;
                aQreparto.qrlabel10.caption:='';
		aQreparto.qrlabelOrd1.caption:='';

                if (checkdato=4) and (RGPor.Checked)  then  	 {PER G.PROD.}
		aQreparto.QRGroup2.Enabled:=True;


               if (edit2.text<>'') and (Edit3.text<>'') then    {client}
               aQreparto.qrlabelOrd1.caption:=Ms(125)+' del '+Edit2.text+' al '+Edit3.Text;
               if DbRuta.Text<>'' then
   	       aQreparto.qrlabelOrd.caption:=aQreparto.qrlabelOrd.caption+'  Ruta: '+Dbruta.text;
               if vehi1.Text<>'' then
  	       aQreparto.qrlabel10.caption:=vehi1.Text;
               if (edit1.text<>'') and (Edit4.text<>'') then
   	       aQreparto.qrlabel10.caption:= aQreparto.qrlabel10.caption+'  '+uppercase(Ms(324))+' del '+Edit1.Text+' al '+Edit4.Text;

            if printar then    //por impresora
            aQreparto.Print
            else
            aQreparto.preview; //por Pantalla
	        aQreparto.Free;
             if not printar then
             application.ProcessMessages;

               if (checkdato=4) and (Checkgru.Checked) then   {reparto suma total}
               begin
              Screen.Cursor := crHourGlass;
               Bases.ALBTMP.close;
               Bases.ALBTMP.EmptyTable;
               Bases.ALBTMP.Open;
	               Bases.QueryCli.First;
		   while not (Bases.QueryCli.eof)  do
		   begin
                 	art_alb:=Bases.QueryCli.FieldByName('lin_art').asstring;
                        grabar:=False;

                 if Bases.QueryCli.FieldByName('lin_can').asfloat<>0 then
                 begin
	    	       	if (art_alb<>'') and (Dgeneral.ARTICULO.locate('art_cod',art_alb,[])) then
	                grabar:=BuscaGrup;
                  if grabar then
                  begin
                     if not Bases.Albtmp.Locate('LIN_ART',art_alb,[]) then
                     begin
                     Bases.Albtmp.append;
   	             Bases.Albtmp.FieldByName('lin_art').asstring:= art_alb;
                     Bases.Albtmp.FieldByName('lin_can').asfloat:=0;
	             Bases.Albtmp.FieldByName('lin_des').asstring:= Bases.QueryCli.FieldByName('lin_des').asstring;
                     end
                     else
                     Bases.Albtmp.edit;
                       Bases.Albtmp.FieldByName('lin_can').asfloat:= Bases.Albtmp.FieldByName('lin_can').asfloat+Bases.QueryCli.FieldByName('lin_can').asfloat;
                       Bases.Albtmp.FieldByName('lin_can').asstring:= FloatToStrF( Bases.Albtmp.FieldByName('lin_can').asfloat,ffFixed, 10, 2);
                    Bases.Albtmp.post;
                    end;
                  end;
                       Bases.QueryCli.next;
                 end;
                       Bases.query1.close;
		       Bases.query1.sql.clear;
                       Bases.Query1.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');
		       Bases.Query1.SQL.Add('ORDER BY LIN_ART');
                       Bases.query1.open;
                        Screen.Cursor := crDefault;

                       aQrTotRep:=TQrTotRep.Create(nil);
                       aQrTotRep.PrinterSettings.PrinterIndex:=ImpLis;
                       aQrTotRep.qrlabel5.caption:=COPY(nom_act,1,20);
	                aQrTotRep.qrlabelOrd.caption:=ComboProd.Text;
        	        aQrTotRep.qrlabel10.caption:='';
			aQrTotRep.qrlabelOrd1.caption:='';
	                aQrTotRep.ReportTitle:=caption;
		        aQrTotRep.qrlabel1.caption:='TOTAL '+uppercase(caption);
  	        	aQrTotRep.Qrlabel3.caption:=Ms(94);
	  	        aQrTotRep.Qrlabel7.caption:=Ms(34);
		        aQrTotRep.Qrlabel18.caption:=mensa;

               if (edit2.text<>'') and (Edit3.text<>'') then    {client}
               aQrTotRep.qrlabelOrd1.caption:=Ms(125)+' del '+Edit2.text+' al '+Edit3.Text;
               if DbRuta.Text<>'' then
   	       aQrTotRep.qrlabelOrd.caption:=aQrTotRep.qrlabelOrd.caption+'  Ruta: '+Dbruta.text;
               if vehi1.Text<>'' then
  	       aQrTotRep.qrlabel10.caption:=vehi1.Text;
               if (edit1.text<>'') and (Edit4.text<>'') then
   	       aQrTotRep.qrlabel10.caption:=aQrTotRep.qrlabel10.caption+'  '+uppercase(Ms(324))+' del '+Edit1.Text+' al '+Edit4.Text;

	            if printar then    //por impresora
                    aQrTotRep.Print
	            else
                    aQrTotRep.preview; //por Pantalla
	        	aQrTotRep.Free;
	             if not printar then
        	     application.ProcessMessages;
               end;
           end;


           8: begin        { Informació Article }
            aQRepInfAr:=TQRepInfAr.Create(nil);
            aQRepInfAr.PrinterSettings.PrinterIndex:=ImpLis;
            aQRepInfAr.QRLabel5.Caption:=nom_act;
	    aQRepInfAr.QRLabel1.Caption:=caption;
	    aQRepInfAr.QRLabel2.Caption:=Ms(197);
	    aQRepInfAr.QRLabel3.Caption:=Ms(198);
	    aQRepInfAr.QRLabel4.Caption:=Ms(125);
            If not checkbox1.Checked then
	    aQRepInfAr.QRGroup1.ForceNewpage:=False;
            if Radio1.ItemIndex=0 then
            begin
            aQRepInfAr.lb_can.Caption:=Ms(200);
	    aQRepInfAr.QRDBtext4.datafield:='lin_can';
	    aQRepInfAr.QRexpr2.Expression:='sum(lin_can)';
            end;
                  if printar then    //por impresora
                  aQRepInfAr.Print
		  else
		  aQRepInfAr.preview; //por Pantalla
                  aQRepInfAr.Free;
                  if not printar then
                 application.ProcessMessages;
            end;

    0,1,6: begin        { PRODUCCIO/ R.VENDES/ INCIDENCIES }

                 if (checkdato=0) and (hay_for) then      {Producció per Formula}
                 begin
                 CreaFor;
                 hay_for:=False;
                 Exit;
                 end;

      if (checkdato=0) then      //PRODUCCIÓ silvia
        begin
        Bases.query3.close;         //ordena
        Bases.query3.sql.clear;
        Bases.Query3.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');
        Bases.Query3.sql.add('ORDER BY LIN_GRU1');
              case Rorden.ItemIndex of
                 0:  Bases.Query3.sql.add(',LIN_ART');
                 1:  Bases.Query3.sql.add(',LIN_DES1,LIN_ART');
                 2:  Bases.Query3.sql.add(',LIN_UNI1,LIN_ART');
                 3:  Bases.Query3.sql.add(',LIN_DES');
              end;
        Bases.query3.open;
        end;             //checkdato

         if (checkdato=1) then      //Resum vendes
         begin
         Bases.query3.close;
         Bases.query3.sql.clear;
         Bases.Query3.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');
               case rOrd1.itemindex of
            	0: Bases.Query3.SQL.Add('ORDER BY LIN_ART');
            	1: Bases.Query3.SQL.Add('ORDER BY LIN_DES');
                2: Bases.Query3.SQL.Add('ORDER BY LIN_CAN desc');
                3: Bases.Query3.SQL.Add('ORDER BY LIN_IMP desc');
        	end;
               Bases.query3.OPEN;
         end;


if (checkdato<=1) then
begin
Bases.ALBTMP.close;
Bases.ALBTMP.EmptyTable;
Bases.ALBTMP.Open;
              while not(Bases.Query3.eof) do
              begin
              Bases.ALBTMP.append;
                 for I:=0 to Bases.Query3.FieldCount-1 do
                  Bases.ALBTMP.Fieldbyname(uppercase(Bases.Query3.Fields[I].FieldName)).asstring:=Bases.Query3.Fields[I].asstring;
              Bases.ALBTMP.post;
              Bases.Query3.next;
              end;
end;

                 if (checkdato=1) and (RGpor.Checked) then
                 begin      { R. Vendes -valorado  }
                 aQRepOrdre2:=TQRepOrdre2.Create(nil);
                 aQRepOrdre2.PrinterSettings.PrinterIndex:=ImpLis;
                 aQrepOrdre2.qrlabeldes.caption:=mensa;
    	         aQrepOrdre2.qrlabelOrd.caption:=ComboProd.Text;
                 aQrepOrdre2.qrlabel10.caption:='';
  		 aQrepOrdre2.qrlabelOrd1.caption:='';

	               if (edit2.text<>'') and (Edit3.text<>'') then    {client}
        	       begin
                	   if Edit2.text=Edit3.Text then
	                   begin
       		           dGeneral.CLIENTES.Locate('cli_cod',edit2.Text,[]);
                	   aQrepOrdre2.qrlabelOrd1.caption:=Edit2.text+' - '+dGeneral.CLIENTES.fieldbyname('CLI_RAZ').asstring;
	                   end
        	           else
	                   aQrepOrdre2.qrlabelOrd1.caption:=Ms(125)+' del '+Edit2.text+' al '+Edit3.Text;
        	       end;
                if DbRuta.Text<>'' then
   	        aQrepOrdre2.qrlabelOrd.caption:=aQrepOrdre2.qrlabelOrd.caption+'  Ruta: '+Dbruta.text;
                if vehi1.Text<>'' then
   	        aQrepOrdre2.qrlabel10.caption:=vehi1.Text;
                if (edit1.text<>'') and (Edit4.text<>'') then
   	        aQrepOrdre2.qrlabel10.caption:= aQrepOrdre2.qrlabel10.caption+'  '+uppercase(Ms(324))+' del '+Edit1.Text+' al '+Edit4.Text;

  	         aQrepOrdre2.qrlabel1.caption:=caption+' '+Ms(52);
             	 aQRepOrdre2.ReportTitle:=caption;
	         aQrepOrdre2.QRLabel9.Caption:=COPY(nom_act,1,20);
	    	 aQrepOrdre2.qrlabel13.caption:=copy(Ms(200),1,5)+'.';
	    	 aQrepOrdre2.qrlabel6.caption:=Ms(34);
                 aQrepOrdre2.qrlabel8.caption:=Ms(203);
                  if printar then    //por impresora
      	          aQrepOrdre2.Print
		  else
		  aQrepOrdre2.preview; //por Pantalla
                  aQrepOrdre2.Free;
                    if not printar then
                    application.ProcessMessages;
                 Exit;
                 end;

           	aQRepOrdre1:=TQRepOrdre1.Create(nil);
                aQRepOrdre1.PrinterSettings.PrinterIndex:=ImpLis;

			if checkdato=0 then     //PRODUCCIO DEL DIA
                        begin
                  	aQrepOrdre1.QRSubDetail1.Enabled:=False;
                          aQrepOrdre1.Qrexpr2.Expression:='';
			aQrepOrdre1.Qrexpr3.Expression:='';
                	aQrepOrdre1.Qrexpr5.Expression:='';
        	        aQrepOrdre1.Qrexpr6.Expression:='';
	                aQrepOrdre1.Qrexpr7.Expression:='';
                	  if (RGPor.Checked)  then   {PER G.PROD.}
                          aQrepOrdre1.QrGroup1.Enabled:=True;
                        end;

                aQrepOrdre1.qrlabeldes.caption:=mensa;
   	        aQrepOrdre1.qrlabelOrd.caption:=ComboProd.Text;
                aQrepOrdre1.qrlabel10.caption:='';
		aQrepOrdre1.qrlabelOrd1.caption:='';

               if (edit2.text<>'') and (Edit3.text<>'') then    {client}
               begin
                   if Edit2.text=Edit3.Text then
                   begin
       	           dGeneral.CLIENTES.Locate('cli_cod',edit2.Text,[]);
                   aQrepOrdre1.qrlabelOrd1.caption:=Edit2.text+' - '+dGeneral.CLIENTES.fieldbyname('CLI_RAZ').asstring;
                   end
                   else
                   aQrepOrdre1.qrlabelOrd1.caption:=Ms(125)+' del '+Edit2.text+' al '+Edit3.Text;
               end;
                if DbRuta.Text<>'' then
   	        aQrepOrdre1.qrlabelOrd.caption:=aQrepOrdre1.qrlabelOrd.caption+' '+Dbruta.text;

                if DBcliven.Text<>'' then
   	        aQrepOrdre1.qrlabelOrd.caption:=aQrepOrdre1.qrlabelOrd.caption+' '+DBcliven.text;

                if vehi1.Text<>'' then
   	        aQrepOrdre1.qrlabel10.caption:=vehi1.Text;

                if (edit1.text<>'') and (Edit4.text<>'') then
   	        aQrepOrdre1.qrlabel10.caption:= aQrepOrdre1.qrlabel10.caption+'  '+uppercase(Ms(324))+' del '+Edit1.Text+' al '+Edit4.Text;

  	         aQrepOrdre1.qrlabel1.caption:=caption;
             	 aQRepOrdre1.ReportTitle:=caption;
	         aQrepOrdre1.QRLabel9.Caption:=COPY(nom_act,1,20);
	    	 aQrepOrdre1.qrlabel13.caption:=copy(Ms(200),1,5)+'.';
	    	 aQrepOrdre1.qrlabel6.caption:=Ms(34);
		 aQrepOrdre1.qrlabel8.caption:='';
	    	 aQrepOrdre1.qrlabel7.caption:='';
                             if BtnUme.Tag=1 then              { ume}
     		     	     aQrepOrdre1.qrlabel7.Caption:='C.UME';

               if (checkdato)<>1 then
               begin
   		  aQrepOrdre1.lb_dto.caption:='';
		  aQrepOrdre1.qrlabel5.caption:='';
		  aQrepOrdre1.qrlabel12.caption:='';
                  aQrepOrdre1.Qrexpr5.Expression:='';
                  aQrepOrdre1.QrBand4.Enabled:=false;

		       	  if (checkdato)=6 then        // Incidencias
        	          begin
			  aQrepOrdre1.qrlabel1.caption:=Ms(282)+Radio1.items[Radio1.itemIndex];
			  aQrepOrdre1.Dataset:=Bases.querycli;
	                  aQrepOrdre1.Qrexpr6.Expression:='';
        		  aQrepOrdre1.Qrexpr3.Expression:='';
			  aQrepOrdre1.Qrexpr2.Expression:='';
		                  if checkbox1.Checked then  {Detallado}
                		  begin
        		          aQrepOrdre1.Qrexpr5.Expression:='';
	                	  aQrepOrdre1.Qrexpr2.Expression:='lin_CLAVE';
		                  aQrepOrdre1.Qrexpr6.Expression:='lin_cli';
        			  aQrepOrdre1.Qrexpr3.Expression:='lin_imp';
				  aQrepOrdre1.qrlabel7.caption:=Ms(198);
                		  aQrepOrdre1.qrlabel8.caption:=Ms(203);
				  aQrepOrdre1.qrlabel12.caption:='';
				  aQrepOrdre1.lb_dto.caption:=Ms(125);
				  end;
                          aQrepOrdre1.qrDbtext7.Dataset:=Bases.querycli;
                	  aQrepOrdre1.qrDbtext8.Dataset:=Bases.querycli;
	                  aQrepOrdre1.qrDbtext10.Dataset:=Bases.querycli;
			  aQrepOrdre1.Qrexpr7.Expression:='';
               		  end;
                end
                else
                  begin
	    	  aQrepOrdre1.qrlabel7.caption:=Ms(201);
		  aQrepOrdre1.qrlabel8.caption:=Ms(203);
	    	  end;

	       	  if (checkdato=0) and (checkgru.Checked)  then   {total produccio}
                  begin
                  aQrepOrdre1.QrBand4.Enabled:=True;
                  aQrepOrdre1.QrExpr1.Enabled:=True;
	          end;

                  if printar then    //por impresora
                  aQrepOrdre1.Print
		  else
		  aQrepOrdre1.preview; //por Pantalla
                  aQrepOrdre1.Free;
                  if not printar then
                 application.ProcessMessages;
	      end;
    end;

except
Missatge(Ms(231),Ms(105), Application, mb_ok+mb_iconhand);
 Screen.Cursor := crDefault;
end;
end;


function TFrmFabricacio.BuscaGrup:boolean;
var
I:integer;
hay_sel:boolean;
begin
Result:=False;
hay_sel:=False;
    for I:=0 to ListGru.Items.Count-1 do
    begin
          if ListGru.Selected[I] then
          begin
          hay_sel:=True;
	    if Dgeneral.ARTICULO.fieldbyname('art_gru').asString=trim(copy(ListGru.items[I],1,pos('-',ListGru.items[I])-1)) then
	    Result:=True;
	  end;
    end;
    if not hay_sel then
    Result:=True;
end;



procedure TFrmFabricacio.CreaFor;
var
PesTot,peso:real;
formula:string;
art_alb,tipoF,num,button:Integer;
trobat,totL:boolean;
aQRepFor:TQRepFor;
begin
  FrmListPAgo:=TFrmListPago.create(self);
  FrmListPAgo.tipo:=3;
  FrmListPAgo.panel4.visible:=True;
       	   with FrmListPAgo do
	   try
	   showmodal;
	   finally
           totL:= CheckBox2.Checked;
           tipoF:=FrmListPAgo.RadioF.itemindex;
           button:=opcion;
	   free;
	   end;

if button=3 then
Exit;
     art_Alb:=0;
     num:=1;
Bases.query1.close;
Bases.query1.sql.clear;
Bases.Query1.sql.add('SELECT lin_art,lin_des,lin_can,art_pf,art_ctai');
Bases.Query1.sql.add('FROM "'+Bases.ALBTMP.Tablename+'"');
Bases.Query1.sql.add(',"'+path_treball+'\ARTICLES.db"');
Bases.Query1.sql.add('WHERE (lin_art= art_cod) and (ART_CTAI<>"") ORDER BY ART_CTAI,LIN_ART');
Bases.query1.open;

Bases.ALBTMP.close;
Bases.ALBTMP.EmptyTable;
Bases.ALBTMP.Open;

while not(Bases.Query1.eof) do
begin
formula:=Bases.Query1.FieldByName('ART_CTAI').Asstring;
PesTot:= 0;
trobat:=True;

while not(Bases.Query1.eof) and (formula=Bases.Query1.FieldByName('ART_CTAI').Asstring) and (trobat) do
begin
ART_ALB:=Bases.Query1.FieldByName('LIN_ART').Asinteger;

if tipoF<>1 then
begin
Bases.ALBTMP.append;
Bases.ALBTMP.fieldbyname('LIN_ARTP').asinteger:=art_alb;
Bases.ALBTMP.fieldbyname('LIN_NUMC').asString:=formula;
Bases.ALBTMP.fieldbyname('LIN_ART').asinteger:=art_alb;
Bases.ALBTMP.fieldbyname('LIN_DES').asString:=Bases.Query1.Fieldbyname('LIN_DES').asString;
Bases.ALBTMP.fieldbyname('LIN_CAN').asString:=Bases.Query1.Fieldbyname('LIN_CAN').asString;
Bases.ALBTMP.FieldByName('LIN_GRU1').AsInteger:=num;
Bases.ALBTMP.fieldbyname('LIN_DOC').asstring:='-1';
Bases.ALBTMP.Post;
     INC(num);
end;
   try
   PesTot:=(Bases.Query1.FieldByName('ART_PF').AsFloat*Bases.Query1.fieldbyname('LIN_CAN').asFloat)+PesTot;
   except
   end;
      if tipoF<>0 then
      trobat:=False;

   Bases.Query1.next;
end;

              if tipoF<>1 then    //deixa linea en blanc
             begin
             Bases.ALBTMP.append;
             Bases.ALBTMP.FieldByName('LIN_ARTP').AsInteger:=art_alb;
             Bases.ALBTMP.FieldByName('LIN_GRU1').AsInteger:=num;
             Bases.ALBTMP.fieldbyname('LIN_NUMC').asString:=formula;
             Bases.ALBTMP.Post;
                     INC(num);
             end;


     if (formula<>'') and (Dgeneral.FORLIN.Locate('LIN_FOR',formula,[])) then
     begin
     Dgeneral.FORCAB.Locate('FOR_COD',formula,[]);    {Títol Fórmula}

       if tipoF<>1 then
       begin
       Bases.ALBTMP.append;
       Bases.ALBTMP.FieldByName('LIN_ARTP').AsInteger:=art_alb;
       Bases.ALBTMP.fieldbyname('LIN_DES').asString:=Dgeneral.FORCAB.Fieldbyname('FOR_COD').asString+' - '+trim(Dgeneral.FORCAB.Fieldbyname('FOR_DES').asString);
       Bases.ALBTMP.fieldbyname('LIN_DOC').asstring:='-1';
       Bases.ALBTMP.FieldByName('LIN_GRU1').AsInteger:=num;
       Bases.ALBTMP.fieldbyname('LIN_NUMC').asString:=formula;
       Bases.ALBTMP.Post;
        INC(num);
       end;

       while (Dgeneral.FORLIN.FieldByName('LIN_FOR').AsString = formula)
       	      and not(Dgeneral.FORLIN.eof)  do
       begin
          if (Dgeneral.FORLIN.fieldbyname('LIN_CAR').asstring<>'G') and (Dgeneral.FORLIN.fieldbyname('LIN_ART').asstring<>'') then
          begin
          Peso:= Dgeneral.FORLIN.FieldByName('LIN_CAN').AsFloat;    {%cant }
       	   if (Dgeneral.FORLIN.fieldbyname('LIN_ART').asString<>'') and (pesTot<>0) then
           try          {calcul Quantitat i Cost}
      	     Peso := (pesTot*Dgeneral.FORLIN.fieldbyname('LIN_CAN2').asfloat)/100;
	     Peso:=  strtofloat( FloatToStrF(Peso,ffFixed, 12,2));
           except
             Peso:=0;
           end;
     trobat:=False;

           if tipoF=1 then
           trobat:= Bases.ALBTMP.Locate('LIN_ART',Dgeneral.FORLIN.fieldbyname('LIN_ART').asstring,[]);

             if not trobat then
             begin
             Bases.ALBTMP.append;
	     Bases.ALBTMP.fieldbyname('LIN_ART').asString:=Dgeneral.FORLIN.fieldbyname('LIN_ART').asstring;
             Bases.ALBTMP.FieldByName('LIN_ARTP').AsInteger:=art_alb;
	     Bases.ALBTMP.fieldbyname('LIN_DES').asString:=Dgeneral.FORLIN.fieldbyname('LIN_DES').asstring;
             Bases.ALBTMP.fieldbyname('LIN_NUMC').asString:=formula;
             end
             else
             Bases.ALBTMP.edit;

	     Bases.ALBTMP.fieldbyname('LIN_CAN').asFloat:=Bases.ALBTMP.fieldbyname('LIN_CAN').asFloat+peso;

                if totL then
                begin
                Bases.ALBTMP.FieldByName('LIN_PRE').AsString:=Dgeneral.FORLIN.fieldbyname('LIN_PRE').asstring;
                Bases.ALBTMP.FieldByName('LIN_IMP').Asfloat:= Bases.ALBTMP.FieldByName('LIN_IMP').Asfloat+ strtofloat( FloatToStrF((peso*Dgeneral.FORLIN.fieldbyname('LIN_PRE').asfloat),ffFixed, 12,2));
                end;
             Bases.ALBTMP.FieldByName('LIN_GRU1').AsInteger:=num;
                INC(num);
             Bases.ALBTMP.Post;
         end;
           Dgeneral.FORLIN.next;
        end;                     {Fórmula}
             if tipoF<>1 then
             begin
             Bases.ALBTMP.append;
             Bases.ALBTMP.FieldByName('LIN_ARTP').AsInteger:=art_alb;
             Bases.ALBTMP.FieldByName('LIN_GRU1').AsInteger:=num;
             Bases.ALBTMP.fieldbyname('LIN_NUMC').asString:=formula;
             Bases.ALBTMP.Post;
                     INC(num);
             end;
      end;
end;     {Query1}
                      //Prepara el llistat
Bases.query1.close;
Bases.query1.sql.clear;
Bases.Query1.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');

case tipoF of
-1: Bases.Query1.sql.add('ORDER BY LIN_ARTP,LIN_GRU1');
 1:  Bases.Query1.sql.add('ORDER BY LIN_ART');
 0: Bases.Query1.sql.add('ORDER BY LIN_NUMC,LIN_GRU1');
end;

Bases.query1.open;

    	    aQRepFor:=TQRepFor.Create(nil);
            aQRepFor.PrinterSettings.PrinterIndex:=ImpLis;
            aQRepFor.QRLabel5.Caption:=nom_act;
            aQRepFor.QRGroup1.Expression:='';
            aQRepFor.QRBand2.Enabled:=False;
            aQRepfor.Qrlabel1.caption:='';
     	    aQRepFor.Qrlabel19.caption:='';
            aQRepfor.Qrlabel6.caption:='';
            aQRepFor.Qrlabel2.caption:= '';
	    aQRepFor.Qrlabel29.caption:=Ms(282)+' Fórmula';
            aQRepFor.QRExpr5.Enabled:=False;
            aQRepFor.QRDBtext7.Enabled:=False;
            aQRepFor.QRExpr1.Enabled:=False;
            aQRepFor.QRExpr6.Enabled:=False;
            aQRepFor.QRExpr21.Expression:='';
	    aQRepFor.Qrlabel3.caption:='Del '+copy(editdate1.text,1,5)+' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                       	' a '+copy(editDate2.text,1,5)+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));
            aQRepfor.Qrlabel4.caption:=Datetostr(date);
	    aQRepFor.Qrlabel14.caption:=Ms(34);
            aQRepfor.Qrlabel16.caption:=Ms(202);
	    aQRepFor.Qrlabel17.caption:=Ms(200);

      if not totL then   {Valorado}
      begin
      aQRepfor.Qrlabel16.caption:='';
      aQRepFor.Qrlabel18.caption:='';
      end
      else
      aQRepFor.QRBand4.Enabled:=True;

           if button=1 then
           begin
           aQRepfor.Print;
           aQRepFor.free;
           end
           else
           begin
           aQRepfor.Preview; //per Pantalla
           aQRepfor.free;
           application.ProcessMessages;
           end;
end;


procedure TFrmFabricacio.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmFabricacio.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    if (ord(key)=113) then
    Btnbuscar.SearchBtnClick(Self);
end;



procedure TFrmFabricacio.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;



procedure TFrmFabricacio.Repartiment;
var
salir,calc,trobat,grabar:boolean;
vehi,pos_grab,cliente,art_alb:string;
pag_tot,pag_veh,Pag,dev_ant:real;
Lin,posr,I:integer;
begin
      salir:=False;

   if (checkdato=4) or (checkdato=5) or (checkdato=7) then  { Reparto/abono }
   begin
   aQReparto:=TQReparto.Create(nil);
   aQReparto.PrinterSettings.PrinterIndex:=ImpLis;
   aQreparto.ListCli:=TStringList.Create;
   end;
	   if (checkdato=4) and (DbRuta.KeyValue<>'0') and (DbRuta.KeyValue<>null)
                and (Edit1.Text<>'') then   {Configuración Reparto}
           begin
                aQreparto.dia:=inttostr( DayofWeek(strtodate(EditDate1.Text)));
                aQreparto.ruta:= DbRuta.KeyValue;
                aQreparto.viaje:= Edit1.text;

             Bases.Query3.Close;
             Bases.query3.sql.clear;
             Bases.Query3.sql.add('select * FROM CONFREP WHERE G_DIA='+aQreparto.dia);
	     Bases.Query3.sql.add('AND (G_RUT= "' +inttostr(DBRuta.KeyValue) +'")' );
	     Bases.Query3.sql.add('AND (G_VIA= "' +Edit1.text +'")' );
	     Bases.Query3.Open;
	     	      if not Bases.Query3.Eof then
        	      aQreparto.Childband1.Enabled:=True;
               while not Bases.Query3.Eof do
               begin
                  if Bases.QueryCli.locate('lin_cli',Bases.Query3.fieldbyname('G_CLI').asstring,[]) then
                  aQreparto.ListCli.add(Bases.Query3.fieldbyname('G_CLI').asstring);
               Bases.Query3.next;
               end;
               Bases.QueryCli.first;
           end;


       	if (checkdato=7) then
  	aQreparto.QRExpr1.Expression:='LIN_CLAVE+''  ''+LIN_DES2';
       dgeneral.vehiculo.first;


while not (dgeneral.vehiculo.eof) and (checkdato=7) or not (salir) do
begin
     vehi:=Dgeneral.Vehiculo.fieldbyname('g_mat').asstring;
     calc:=True;
if (checkdato=7) and (Bases.QueryCli.locate('lin_veh',vehi,[]))
    or (checkdato<>7) then
begin
        dgeneral.clientes.first;
 while not (dgeneral.clientes.eof) do
 begin
 cliente:=dgeneral.clientes.fieldbyname('cli_cod').asstring;
 if cliente <>'' then
 begin
    	if (checkdato=7) then
        Bases.queryCli.locate('lin_cli'+';'+'lin_veh',vararrayof([cliente,vehi]),[])
        else
        Bases.QueryCli.locate('lin_cli',cliente,[]);

    while not (Bases.QueryCli.eof)
          and (Bases.QueryCli.fieldbyname('lin_cli').asstring=cliente)
          and (calc) do
    begin
     if Bases.QueryCli.fieldbyname('lin_can').asFloat<>0 then
     begin
     grabar:=True;
     Art_alb:=Bases.QueryCli.fieldbyname('lin_art').asstring;
    	       	if (art_alb<>'') and (Dgeneral.ARTICULO.locate('art_cod',art_alb,[])) then
                grabar:=BuscaGrup;

     if grabar then
     begin
     Pag:=-1;
     Posr:=0;
            for I:=0 to aQreparto.ListCli.count-1 do
            begin
	      	  if (aQreparto.ListCli.strings[i]=cliente) then
                  begin
        	    Pag:=I+1;
    	            Posr:=I+1;
                  end;
            end;
                if PAg=-1 then  //no ha trobat el client
                begin
	            aQreparto.ListCli.add(cliente);
  	            Posr:=aQreparto.ListCli.count;
                end;
                 { Busca Nº Grupo }
                 PAg:=Posr/8;
                 if int(Pag)<>pag then      // posr
                 PAg:=int(Pag)+1;

                 { Busca Posición a Grabar }
	          If aQreparto.ListCli.count<=8 then
                  dev_ant:=Posr
                  else
                  begin
	              	if Posr>1 then
	       	  	dev_ant:=(Posr)-((Pag-1)*8)  //8
    	    	  	else
        	      	dev_ant:=1;
                  end;
         Pos_Grab:=floattostr(dev_ant);
         trobat:=False;

        if (checkdato=7) then
        begin
          if art_alb<>'' then
 	  trobat:= bases.Albtmp.locate('LIN_CLI'+';'+'LIN_CLAVE'+';'+'lin_art',vararrayof([Pag,vehi,art_alb]),[]);
        end
        else
        begin
            if art_alb<>'' then
	    begin
              if (checkdato=4) and (RGpor.Checked) and (Bases.QueryCli.fieldbyname('lin_gru1').asstring<>'') then
              trobat:=Bases.Albtmp.locate('LIN_CLI'+';'+'LIN_ART'+';'+'LIN_GRU1',vararrayof([Pag,art_alb,Bases.QueryCli.fieldbyname('lin_gru1').asstring]),[])
              else
              trobat:= bases.Albtmp.locate('LIN_CLI'+';'+'lin_art',vararrayof([Pag,art_alb]),[]);
            end;
        end;

        if trobat then
	    Bases.Albtmp.edit
    	else
        begin
	    Bases.Albtmp.append;
            if (checkdato=4) and (RGPor.Checked)  then  	 {PER G.PROD.}
            Bases.Albtmp.FieldByName('lin_gru1').asstring:=Bases.QueryCli.fieldbyname('lin_gru1').asString;

                if (checkdato=4) then      //repartiment
                begin
	        Bases.Albtmp.FieldByName('lin_uni1').asstring:=Dgeneral.ARTICULO.fieldbyname('art_ctai').asString;
                       Dgeneral.GART.Locate('G_COD',Dgeneral.ARTICULO.fieldbyname('art_gru').asString,[]);
	        Bases.Albtmp.FieldByName('lin_des1').asstring:=Dgeneral.GART.fieldbyname('G_DES').asString;
                end;

		Bases.Albtmp.FieldByName('lin_can').asfloat:=0;
		Bases.Albtmp.FieldByName('lin_dev').asfloat:=0;
		Bases.Albtmp.FieldByName('lin_pre').asfloat:=0;
	        Bases.Albtmp.FieldByName('lin_imp').asfloat:=0;
		Bases.Albtmp.FieldByName('lin_tot1').asfloat:=0;
		Bases.Albtmp.FieldByName('lin_tot2').asfloat:=0;
		Bases.Albtmp.FieldByName('lin_tot3').asfloat:=0;
		Bases.Albtmp.FieldByName('lin_tot4').asfloat:=0;

        Bases.Albtmp.FieldByName('lin_cli').asFloat:=Pag;
        if (checkdato=7) then
        begin
        Bases.Albtmp.FieldByName('lin_clave').asstring:=vehi;
       	Bases.Albtmp.FieldByName('lin_des2').asstring:=Dgeneral.Vehiculo.fieldbyname('g_des').asstring;
        end;
          Bases.Albtmp.FieldByName('lin_art').asstring:=art_alb;
          Bases.Albtmp.FieldByName('lin_des').asstring:=Bases.QueryCli.fieldbyname('lin_des').asstring;
        end;

         case strtoint(Pos_grab) of
         1:	Bases.Albtmp.FieldByName('lin_can').asfloat:=Bases.QueryCli.fieldbyname('lin_can').asFloat+Bases.Albtmp.fieldbyname('lin_can').asFloat;
         2:	Bases.Albtmp.FieldByName('lin_dev').asfloat:=Bases.QueryCli.fieldbyname('lin_can').asFloat+Bases.Albtmp.fieldbyname('lin_dev').asFloat;
         3:	Bases.Albtmp.FieldByName('lin_pre').asfloat:=Bases.QueryCli.fieldbyname('lin_can').asFloat+Bases.Albtmp.fieldbyname('lin_pre').asFloat;
         4:	Bases.Albtmp.FieldByName('lin_imp').asfloat:=Bases.QueryCli.fieldbyname('lin_can').asFloat+Bases.Albtmp.fieldbyname('lin_imp').asFloat;
         5:  Bases.Albtmp.FieldByName('lin_tot1').asfloat:=Bases.QueryCli.fieldbyname('lin_can').asFloat+Bases.Albtmp.fieldbyname('lin_tot1').asFloat;
         6:  Bases.Albtmp.FieldByName('lin_tot2').asfloat:=Bases.QueryCli.fieldbyname('lin_can').asFloat+Bases.Albtmp.fieldbyname('lin_tot2').asFloat;
         7: Bases.Albtmp.FieldByName('lin_tot3').asfloat:=Bases.QueryCli.fieldbyname('lin_can').asFloat+Bases.Albtmp.fieldbyname('lin_tot3').asFloat;
         8: Bases.Albtmp.FieldByName('lin_tot4').asfloat:=Bases.QueryCli.fieldbyname('lin_can').asFloat+Bases.Albtmp.fieldbyname('lin_tot4').asFloat;
         end;
   	    Bases.Albtmp.Post;
 	end;                      // <>0
   	end;
        	Bases.QueryCli.Next;
          if (checkdato=7) and (Bases.QueryCli.fieldbyname('lin_veh').asstring<>vehi) then
          calc:=False;
       end;
    end;
    dgeneral.clientes.Next;
end;

end;
    if(checkdato<>7) then
    salir:=True;
        dgeneral.vehiculo.Next;

  If not Dgeneral.vehiculo.eof then
  begin
     PAg_veh:= aQreparto.ListCli.count/8;

      if aQreparto.ListCli.count<=8 then
      Lin:=aQreparto.ListCli.count
      else
      begin
          pag_veh:=strtoint(floattostr(int(Pag_veh)));
          Pag_tot:=Pag_veh*8;
          Lin:=aQreparto.ListCli.count-strtoint(floattostr(int(Pag_tot)));
      end;
          Lin:=8-Lin;
        for I:=1 to Lin do
        aQreparto.ListCli.add('0');
   end
   else
      salir:=True;
end;

Bases.query1.close;
Bases.query1.sql.clear;
Bases.Query1.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');

       if (checkdato=4) then   //Repartiment
       begin
          if (RGpor.Checked) then
          Bases.Query1.SQL.Add('ORDER BY LIN_CLI,LIN_GRU1')
          else
          Bases.Query1.SQL.Add('ORDER BY LIN_CLI');

             case Rorden.ItemIndex of
                 0:  Bases.Query1.sql.add(',LIN_ART');
                 1:  Bases.Query1.sql.add(',LIN_DES1,LIN_ART');
                 2:  Bases.Query1.sql.add(',LIN_UNI1,LIN_ART');
                 3:  Bases.Query1.sql.add(',LIN_DES');
              end;
       end
       else
       Bases.Query1.SQL.Add('ORDER BY LIN_CLI,LIN_ART');
Bases.query1.open;
end;

procedure TFrmFabricacio.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmFabricacio.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
// Suprimir con tecla Espacio
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=Null;
 key:=#0;
end;


procedure TFrmFabricacio.btnPantallaClick(Sender: TObject);
begin
 ExecQuery(False);
end;


procedure TFrmFabricacio.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconHand);
end;


procedure TFrmFabricacio.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmFabricacio.EditDate1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconHand);
end;


procedure TFrmFabricacio.FormCreate(Sender: TObject);
begin
AbreData( TDMalbaran,DMAlbaran);
    checkAlb.items.Add(Ms(198));
    checkAlb.items.Add('Factura');
    checkAlb.itemindex:=0;

CheckDato:=frm_general.Produc;
Dbserie.KeyValue:=Bases.Gserie.fields[0].asstring;
boxSerie.caption:=Ms(141);
checkBox1.caption:=Ms(137);
checkGru.caption:=Ms(154)+Ms(64);
CheckGru.visible:=False;
label2.caption:='C.'+Ms(343);

hay_for:=False;
	dGeneral.Clientes.first;
	     while not(dgeneral.clientes.EOF) do
	  	 begin
	     FieldsList.Items.Add(dgeneral.clientes.Fieldbyname('cli_cod').asstring+' - '+
	         dgeneral.clientes.fieldbyname('cli_raz').asstring);
		 dGeneral.Clientes.Next;
		 end;
	dGeneral.Gart.first;
	     while not(dgeneral.Gart.EOF) do
	  	 begin
	     ListGru.Items.Add(dgeneral.Gart.Fields[0].asstring+' - '+
	         dgeneral.Gart.fields[1].asstring);
		 dGeneral.Gart.Next;
		 end;
   	Bases.GSerie.first;
  if Checkdato=8 then
  begin
  Radio1.items.add(Ms(200));
  Radio1.items.add(Ms(201));
  end
  else
  begin
  Radio1.items.add(Ms(327));
  Radio1.items.add(Ms(329));
  Radio1.items.add(Ms(328));
  end;
    Radio1.caption:=Ms(227);
    Radio1.ItemIndex:=0;

  RGPor.caption:= Ms(52);
   ROrden.caption:='Ordenar '+Ms(154);
   ROrden.items.add(Ms(0)+' Equiv.');
   ROrden.items.add(Ms(64));
   ROrden.items.add(Ms(0)+' Fórmula');
   ROrden.items.add(Ms(136));
   ROrden.ItemIndex:=0;

   ROrd1.items.add(Ms(0));
   ROrd1.items.add(Ms(136));
   ROrd1.items.add(Ms(200));
   ROrd1.items.add(Ms(203));
   ROrd1.ItemIndex:=0;

        case Checkdato of
	    0:begin                 { Producció Dia }
               panel8.Visible:=True;
              caption:=Ms(191);
              CheckGru.caption:='Imprimir Total '+Ms(200);
              BtnUme.Visible:=True;
              BtnFor.Visible:=True;
              Rorden.Visible:=True;
              end;
	    1: begin
              checkalb.visible:=True;
               caption:=Ms(193);    { Resum Vendes }
               Panel7.Visible:=True;
               ROrd1.visible:=True;
               end;
            2:begin                 { Listado Costes }
              caption:=Ms(258);
              checkalb.visible:=True;
              checkBox1.visible:=True;
              Panel7.Visible:=True;
              RGPor.visible:=False;
               ROrd1.visible:=True;
              end;
            3: begin
              checkalb.visible:=True;
               caption:=Ms(267);      { Resumen Costes }
               Panel7.Visible:=True;
               RGPor.visible:=False;
               ROrd1.visible:=True;
               end;
            4:begin
               ROrden.items.Strings[0]:=Ms(0);   // Reparto
               panel8.Visible:=True;
                caption:=Ms(320);
               CheckGru.caption:=Ms(454);
               HelpContext:=705;
               Rorden.Visible:=True;
              end;
            5: begin
               caption:=Ms(282)+Ms(348);     // Abonos
               HelpContext:=706;
               end;
            6:begin                  // Incidencias
              caption:=Ms(195);
              checkBox1.caption:=Ms(73);
    	      checkBox1.visible:=true;
              Panel4.visible:=True;
              checkdato2.visible:=True;
             checkDato2.items.Add(Ms(248));
	     checkDato2.items.Add(Ms(198));
	     Checkdato2.ItemIndex:=0;
	          Helpcontext:=708;
              end;
             7: begin
                caption:=Ms(361);
                Helpcontext:=709;
                end;
             8: begin                // Informació Article
	          caption:=Ms(242);
                  Panel4.visible:=True;
                  checkBox1.visible:=True;
	          Helpcontext:=707;
                        checkGru.caption:=Ms(138)+' '+Ms(248);
                        CheckGru.visible:=True;
	     	 end;
      	end;
           if (CheckDato<5) then
      	   CheckGru.visible:=True;

      	  Label1.caption:='';
          Label16.caption:='';
	Edit2Enter(Sender);
          Label15.caption:=Ms(324)+' '+Ms(172);
	  Label17.caption:=Ms(324)+' Al';
          label12.caption:=Ms(94);
          label3.caption:=Ms(197);
	  Label7.Caption := Ms(125);
          Label9.caption:=MS(65);
          label11.caption:=Ms(337);
          label14.caption:=Ms(212);


   editDate1.text:=DateToStr(date);
   editDate2.text:=DateToStr(date);

   if Checkdato<5 then
   RGPor.visible:=True;

   if (Checkdato=0) or (Checkdato=4) then
   RGPor.caption:=Ms(73)+' '+Ms(65);
end;



procedure TFrmFabricacio.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DmAlbaran);
Action:=cafree;
end;



procedure TFrmFabricacio.BtnHelpClick(Sender: TObject);
begin
Application.HelpCommand(help_context,HelpContext);
end;

procedure TFrmFabricacio.EditDate1Exit(Sender: TObject);
begin
 label1.caption:=Ms(24+DayofWeek(strTodate(editDate1.text)));
end;

procedure TFrmFabricacio.EditDate2Exit(Sender: TObject);
begin
 label16.caption:=Ms(24+DayofWeek(strTodate(editDate2.text)));
end;


procedure TFrmFabricacio.BtnTeclaClick(Sender: TObject);
var
I:integer;
begin
IF fieldsList.visible then
begin
   for I:=0 to FieldsList.Items.Count -1 do
     begin
      if FieldsList.Selected [I] then
        begin
	FieldsList.Selected [I]:=not FieldsList.Selected [I]
        end;
     end;
end;
     FieldsList.Visible:=not(FieldsList.Visible);

IF listGru.visible then
begin
   for I:=0 to ListGru.Items.Count -1 do
     begin
        if ListGru.Selected [I] then
  	ListGru.Selected [I]:=not ListGru.Selected [I]
     end;
end;
     ListGru.Visible:=not(ListGru.Visible);
end;


procedure TFrmFabricacio.Edit2Enter(Sender: TObject);
begin
   BtnBuscar.Datasource:=dGeneral.DataCli;
   BtnBuscar.Camps.Clear;
   BtnBuscar.Camps.Add('+0 '+Ms(125));
   BtnBuscar.Camps.Add('+1 '+Ms(36));
   BtnBuscar.Camps.Add('+2 '+Ms(2));
   BtnBuscar.Field := dGeneral.clientes.Fields[1];
end;


procedure TFrmFabricacio.Edit5Enter(Sender: TObject);
begin
    BtnBuscar.Camps.Clear;
    BtnBuscar.Datasource:=dGeneral.DataArt;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+2 '+Ms(34));
    BtnBuscar.Field := dgeneral.articulo.Fields[2];
end;


procedure TFrmFabricacio.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked;
end;


procedure TFrmFabricacio.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['1'..'9', #8]) then
key:=#0;
end;


procedure TFrmFabricacio.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmFabricacio.BtnUmeClick(Sender: TObject);
begin
BtnUme.Font.Color:=clRed;
   if BtnUme.Tag=0 then
   begin
   BtnUme.Tag:=1;
   BtnUme.Font.Color:=clGreen;
   end
   else
   BtnUme.Tag:=0;
end;



procedure TFrmFabricacio.BtnForClick(Sender: TObject);
begin
hay_for:=True;
 ExecQuery(True);
end;




end.
