unit ListCompra;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils,Printers,QuickRPT, buscar1, DBGrids, Editdate,Variants;

type
  TFrmListCompra = class(TForm)
    Panel2: TPanel;
    CheckPor: TRadioGroup;
    checkdato: TRadioGroup;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPantalla: TSpeedButton;
    CheckInc: TCheckBox;
    ListBox1: TListBox;
    Bevel1: TBevel;
    ListGru: TListBox;
    FieldsList: TListBox;
    BtnTecla: TSpeedButton;
    Panel1: TPanel;
    Label7: TLabel;
    Edit1: TEdit;
    Label4: TLabel;
    Label5: TLabel;
    Edit4: TEdit;
    Edit3: TEdit;
    Label2: TLabel;
    Edit2: TEdit;
    Label1: TLabel;
    Label3: TLabel;
    Panel5: TPanel;
    Label20: TLabel;
    BoxSerie: TCheckBox;
    DBSerie: TDBLookupComboBox;
    ListBox2: TListBox;
    ListBox3: TListBox;
    Checkalb: TRadioGroup;
    Bevel2: TBevel;
    ARTPROV: TTable;
    DATARTPROV: TDataSource;
    BtnBuscar: Tbuscar1;
    btnBuscar1: Tbuscar1;
    ComboGrup: TDBLookupComboBox;
    Label12: TLabel;
    Panel4: TPanel;
    Label6: TLabel;
    Label8: TLabel;
    Label9: TLabel;
    EditDate4: TEditDate;
    EditDate1: TEditDate;
    Panel8: TPanel;
    Calta: TCheckBox;
    CBaja: TCheckBox;
    Panel7: TPanel;
    Label11: TLabel;
    Label14: TLabel;
    Label15: TLabel;
    Btnbuscar2: Tbuscar1;
    Edit7: TEdit;
    Edit8: TEdit;
    Panel6: TPanel;
    Label10: TLabel;
    Cart: TComboBox;
    Label13: TLabel;
    Label16: TLabel;
    Label17: TLabel;
    Edit5: TEdit;
    Edit6: TEdit;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure btnPantallaClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnTeclaClick(Sender: TObject);
    procedure BoxSerieClick(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
    procedure Edit3Exit(Sender: TObject);
    procedure CartKeyPress(Sender: TObject; var Key: Char);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
      tipo:Integer;
      anyI:string;
	procedure ExecQuery(printar:bool);
        procedure PonTabla;
   public
    { Public declarations }
 end;

var
     FrmListCompra: TFrmListCompra;

implementation

{$R *.DFM}
uses DataBases, Idiomas, RepArtcompra,Repcta, DmGeneral,
     DmCompra, General,Ucrear,RepFraCompra;


procedure TFrmListCompra.ExecQuery(printar:bool);
var
anyIni,anyFin,control,I:Integer;
cli_alb,art_alb,des_alb,grup,camp,camp1,camp2:string;
uni_alb,pre_alb,dto_alb:real;
   aQRepFraCompra:TQRepfraCompra;
   aQRepArtCompra:TQRepArtCompra;
   aQRepCta:TQRepCta;
begin
control:=0;
anyIni:=0;
anyFin:=0;
camp:='ART_PROV';
camp1:='ART_COD';
camp2:='ART_POB';
grup:='';
      	   // Fichero Temporal
 	   Bases.ALBTMP.close;
	   Bases.ALBTMP.EmptyTable;
  	   Bases.ALBTMP.Open;

if tipo=21 then  //Estadistica
begin
anyIni:=strtoint(copy(editDate1.text,7,4));
anyFin:=strtoint(copy(editDate4.text,7,4));
end;

for anyIni:=anyIni to anyFin do
begin
anyI:=inttostr(anyIni);
Bases.Querycli.close;
Bases.queryCli.sql.clear;

if (tipo=20) or (tipo=21) and (FileExists(unitat+'\facwin\'+emp_act+'\'+anyI+'\articles.db')) then
begin
  if tipo=20 then       {Listado de articulos}
  begin
    If checkdato.itemindex>0 then
    begin
       if checkdato.ItemIndex=3 then  {Tienda}
       begin
       Bases.QueryCli.sql.add('SELECT ART_COD,ART_DES,ART_CTA,ART_VA,ART_CEN,ART_CLI as art_prov,CLI_RAZ as G_DES FROM artcli,CLIENTS left outer join ARTICLES');
       Bases.Querycli.sql.add('ON ART_CLI=CLI_COD');
       Bases.Querycli.sql.add('WHERE ART_COD=ARTICLES.ART_COD');
       end
       else
       begin
       Bases.QueryCli.sql.add('SELECT ART_COD,ART_DES,ART_EN,ART_CTA,ART_VA,art_gru,ART_CEN,articles.ART_DES as art_des_1,ART_IVA,g_des,ART_prov,art_baj,art_al FROM proveed,artprov left outer join articles');
       Bases.Querycli.sql.add('ON art_prov=G_COD');
       Bases.Querycli.sql.add('WHERE art_cod=articles.Art_cod');
       end;
            if (ComboGrup.KeyValue<>'0') and (ComboGrup.KeyValue<>null) then
       	    Bases.QueryCli.sql.add('AND (ARTICLES.ART_GRU= "' +inttostr(ComboGrup.KeyValue) +'")' );
    end
    else             // intemindex =0
        begin
        Bases.QueryCli.sql.add('SELECT ART_COD as G_cod,ART_DES as g_des,Art_gru,tpci,gart.g_des AS G_des1 FROM gart,articles left outer join Tiva');
        Bases.Querycli.sql.add('ON art_iva=tiva.g_cod');
        Bases.Querycli.sql.add('WHERE art_gru=gart.g_COD AND ART_TIPC=True');
            if (ComboGrup.KeyValue<>'0') and (ComboGrup.KeyValue<>null) then
       	    Bases.QueryCli.sql.add('AND (ART_GRU= "' +inttostr(ComboGrup.KeyValue) +'")' );
  	end;
   end
   else                  { Estadística de Compra }
      begin
      camp:='LIN_CLI';
      camp1:='LIN_ART';
      camp2:='LIN_FB';
      Bases.Querycli.DatabaseName:='';

  	  case checkdato.itemindex of     //todo
          0,1: begin
    	       if checkdato.itemindex=0 then     //todo
               Bases.QueryCli.sql.add('SELECT lin_doc,lin_clave,lin_fec,lin_cli,lin_serie as ALB_VIA,LIN_CAN,LIN_UNI,lin_env as LIN_TOT4,LIN_ART,lin_des,lin_pre,lin_dto,lin_iva,lin_imp,art_gru FROM')
               else                    //Por Artículo
               Bases.QueryCli.sql.add('SELECT SUM(LIN_CAN) as lin_can,SUM(LIN_UNI) as lin_uni,SUM(LIN_IMP) as lin_imp,LIN_ENV as LIN_TOT4,LIN_ART,LIN_DES,LIN_PRE,lin_iva,lin_dto,ART_GRU FROM');
                    PonTabla;
               Bases.Querycli.sql.add(',' + '"'+unitat+'\facwin\'+emp_act+'\'+anyI+'\articles.db"');
               Bases.Querycli.sql.add('WHERE lin_art=art_cod');
               end;

            2: begin      //Por Proveedor
               Bases.QueryCli.sql.add('SELECT SUM(LIN_CAN) as lin_can,SUM(LIN_UNI) as lin_uni,SUM(LIN_IMP) as lin_imp,LIN_ENV as LIN_TOT4,LIN_DES,LIN_PRE,LIN_CLI,LIN_ART,g_des,lin_iva,lin_dto,art_gru FROM');
               Bases.Querycli.sql.add('"'+unitat+'\facwin\'+emp_act+'\'+anyI+'\articles.db"'+', ');
                    PonTabla;
               Bases.Querycli.sql.add('left outer join ');
               Bases.Querycli.sql.add('"'+unitat+'\facwin\'+emp_act+'\'+anyI+'\proveed.db"');
               Bases.Querycli.sql.add('ON lin_cli=G_COD');
               Bases.Querycli.sql.add('WHERE lin_art=art_cod');
              end;

            3: begin     //Por Tienda
               Bases.QueryCli.sql.add('SELECT SUM(LIN_CAN) as lin_can,SUM(LIN_UNI) as lin_uni,SUM(LIN_IMP) as lin_imp,LIN_ENV as LIN_TOT4,LIN_DES,LIN_PRE,LIN_TEN as LIN_CLI,lin_art,CLI_RAZ as G_DES,lin_iva,lin_dto,art_gru FROM');
               Bases.Querycli.sql.add('"'+unitat+'\facwin\'+emp_act+'\'+anyI+'\articles.db"'+', ');
                 PonTabla;
               Bases.Querycli.sql.add('left outer join ');
               Bases.Querycli.sql.add('"'+unitat+'\facwin\'+emp_act+'\'+anyI+'\clients.db"');
	       Bases.Querycli.sql.add('ON LIN_TEN=CLI_COD');
               Bases.Querycli.sql.add('WHERE lin_art=art_cod');
               end;

            4: begin    //Por Grupo
               Bases.QueryCli.sql.add('SELECT SUM(LIN_CAN) as lin_can,SUM(LIN_IMP) as lin_imp,lin_art,art_gru FROM');
               Bases.Querycli.sql.add('"'+unitat+'\facwin\'+emp_act+'\'+anyI+'\Articles.db"'+',');
                 PonTabla;
               Bases.Querycli.sql.add('WHERE lin_art=art_cod');
               end;
           end;

      Bases.QueryCli.sql.add('AND (LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
      Bases.QueryCli.sql.add('AND (LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate4.text))+'")');

     for I:=0 to ListGru.Items.Count-1 do   //per grup
     begin
      if ListGru.Selected [I] then
        begin
          if control = 1 then
          Bases.QueryCli.sql.add(','+copy(ListGru.items[i],1,pos('-',ListGru.items[i])-1))
          else
          begin
            Bases.QueryCli.sql.add('AND (art_gru in (' +copy(ListGru.items[i],1,pos('-',ListGru.items[i])-1));
            control:=1;
          end;
        end;
     end;
         if control>0 then
	 Bases.QueryCli.sql.add('))');

          if (cart.text<>'') and (Edit2.Text<>'') and (Edit2.Text=Edit3.Text) then
          Bases.Querycli.sql.add('AND LIN_DES='+'"'+cart.Text+'"');

          if checkdato.ItemIndex=3 then      { Per Botiga }
           Bases.QueryCli.sql.add('AND  LIN_TEN >0');

           if (Edit7.Text<>'') and (Edit8.text<>'') then
           begin
           Bases.QueryCli.sql.add('AND (LIN_TEN >= '''+edit7.text+''')');
           Bases.QueryCli.sql.add('AND (LIN_TEN <=  '''+edit8.text+''')');
           end;
      end;                       //estadística

         if (cart.text='') and (edit2.text<>'') and (edit3.text<>'') then   //per articles
         begin
   	 Bases.QueryCli.sql.add('AND '+camp1+'>='+edit2.text);
 	 Bases.QueryCli.sql.add('AND '+camp1+'<='+edit3.text);
         end;

        if (tipo=21) or (tipo=20) and (checkdato.itemindex<>3) {per prov.}
              and (checkdato.itemindex>0) then
        begin

         if (edit5.text<>'') and (edit6.text<>'') then   //per Fabricant
         begin
   	 Bases.QueryCli.sql.add('AND '+camp2+'>='+edit5.text);
 	 Bases.QueryCli.sql.add('AND '+camp2+'<='+edit6.text);
         end;

        if (edit1.text<>'') and (edit4.text<>'') then
        begin
	Bases.QueryCli.sql.add('AND '+camp+'>='+edit1.text);
	Bases.QueryCli.sql.add('AND '+camp+'<='+edit4.text);
        end
        else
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
	            Bases.QueryCli.sql.add('AND ('+camp+' in (' +copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1));
        	    control:=1;
	          end;
               end;
	    end;
		if control>0 then
		Bases.QueryCli.sql.add('))');
            end;
       end;

  if tipo=20 then               // Listado ARTICULOS COMPRA
  begin
  aQRepArtCompra:=TQRepArtCompra.Create(nil);
  aQRepArtCompra.PrinterSettings.PrinterIndex:=ImpLis;

   if (checkdato.itemindex=1) or (checkdato.itemindex=2) then
   begin
   aQRepArtCompra.tag:=1;
      if not (Cbaja.Checked) and (Calta.Checked) then   //baja
      Bases.Querycli.sql.add('AND ART_BAJ IS NULL')
      else
      if (Cbaja.Checked) and not (Calta.Checked) then
      Bases.Querycli.sql.add('AND not ART_BAJ IS NULL');
   end
   else
   begin
      if not (Cbaja.Checked) and (Calta.Checked) then   //baja
      Bases.Querycli.sql.add('AND ART_BAJ IS NULL')
      else
      if (Cbaja.Checked) and not (Calta.Checked) then
      Bases.Querycli.sql.add('AND not ART_BAJ IS NULL');
   end;

      case checkdato.itemindex of
      0: begin
           if checkPor.itemindex=0 then
       	    Bases.Querycli.sql.add('ORDER BY ART_COD')
           else
       	    Bases.Querycli.sql.add('ORDER BY ART_DES');
      	 end;

      1: begin
       Bases.Querycli.sql.add('ORDER BY '+ListBox1.Items[checkpor.itemindex]+',ART_PROV');
   	  aQRepArtCompra.QRExpr2.Expression:='ART_COD+'' - ''+ART_DES_1';
          aQRepArtCompra.QRExpr1.Expression:='ART_PROV';
          aQRepArtCompra.QRExpr14.Expression:='G_DES';
 	  aQRepArtCompra.QRGroup1.Expression:=ListBox1.Items[checkpor.itemindex];
       end;

      2,3: begin
      	  aQRepArtCompra.QRExpr2.Expression:='ART_PROV+'' - ''+G_DES';
	  if checkPor.itemindex=0 then
          begin
          Bases.Querycli.sql.add('ORDER BY ART_PROV,ART_COD');
          aQRepArtCompra.QRGroup1.Expression:='ART_PROV';
          end
          else
          begin
          Bases.Querycli.sql.add('ORDER BY G_DES,ART_COD');
          aQRepArtCompra.QRGroup1.Expression:='G_DES';
          end;
         end;
   end;
         Bases.QueryCli.open;
       
	      if checkdato.itemindex=0 then         //llistat total
              begin
                 aQRepArtCompra.free;
           	       aQRepCta:=TQRepCta.Create(nil);
                       aQRepCta.PrinterSettings.PrinterIndex:=ImpLis;
		       aQRepCta.ReportTitle:=caption;
		       aQRepCta.QrLabel1.caption:=caption;
		       aQRepCta.QRLabel5.Caption:=nom_act;
                       aQRepCta.QRLabel9.Caption:= Ms(0);
                       aQRepCta.QRLabel13.Caption:= Ms(34);
                       aQRepCta.QRLabel12.Caption:= Ms(64);
                       aQRepCta.QRLabel4.Caption:= '';
                       aQRepCta.QRLabel3.Caption:= 'IVA';
		       aQRepCta.QRexpr2.Expression:='G_DES1';
		       aQRepCta.QRexpr3.Expression:='tpci';
                       aQRepCta.QRexpr5.left:=720;

        	           if printar then    //por impresora
	                   begin
                           aQRepCta.Print;
                           aQRepCta.free;
	                   end
		           else
                	   begin
	                   aQRepCta.Preview; //per Pantalla
			   aQRepCta.free;
		           application.ProcessMessages;
        	           end;
              Exit;
              end;
                                    // Els altres llistats
           if CheckInc.Checked=True then
	   aQRepArtCompra.QRGroup1.ForceNewPAge:=True;

            aQRepArtCompra.QRLabel5.Caption:=nom_act;
            aQRepArtCompra.QRLabel1.Caption:=caption;
	    aQRepArtCompra.QRLabel2.Caption:=MS(94);
	    aQRepArtCompra.QRLabel4.Caption:=MS(34);
	    aQRepArtCompra.QRLabel3.Caption:=MS(202);
	    aQRepArtCompra.QRLabel8.Caption:=copy(MS(417),1,6);

            if checkdato.ItemIndex=3 then  {Tienda}
            begin
            aQRepArtCompra.QRExpr11.Expression:='';
            aQRepArtCompra.QRLabel3.Caption:='';
            end;
                if printar then
                begin
                aQRepArtCompra.Print;   //per Impresora
                aQRepArtCompra.free;
                end
                else
                   begin
                   aQRepArtCompra.Preview; //per Pantalla
		   aQRepArtCompra.free;
                   application.ProcessMessages;
                   end;
   end
   else
   begin                           {Estadística Compra}

      if not (BoxSerie.Checked) and (Dbserie.KeyValue<>null) then
      Bases.QueryCli.sql.add('AND (LIN_SERIE='''+Dbserie.keyvalue+''')');

     case CheckDato.itemindex of
       0: Bases.Querycli.sql.add('ORDER BY LIN_FEC,LIN_SERIE,LIN_DOC');   //tot
       1: Bases.Querycli.sql.add('GROUP BY LIN_ENV,LIN_ART,LIN_DES,LIN_PRE,lin_iva,lin_dto,ART_GRU');
                  { PER PROVEIDOR }
       2: Bases.Querycli.sql.add('GROUP BY LIN_ENV,LIN_DES,LIN_PRE,LIN_CLI,LIN_ART,g_des,lin_iva,lin_dto,ART_GRU');
                      { PER BOTIGA }
       3: Bases.Querycli.sql.add('GROUP BY LIN_ENV,LIN_DES,LIN_PRE,LIN_TEN,LIN_CLI,LIN_ART,CLI_RAZ,lin_iva,lin_dto,ART_GRU');
       4: Bases.Querycli.sql.add('GROUP BY lin_art,art_gru');   {PER GRUP}
     end;
         Bases.Querycli.open;         // Pasa les dades al ALBTMP

    case CheckDato.itemindex of
       0:  begin                             // TODO
           while not (Bases.QueryCli.eof) do
           begin
           Bases.Albtmp.append;
                for I:=0 to Bases.QueryCli.FieldCount-1 do
                begin
                  if uppercase(Bases.QueryCli.fields[I].fieldname)<>'ART_GRU' then
                  Bases.AlbTmp.fieldbyname(Bases.QueryCli.fields[I].fieldname).asstring:=Bases.QueryCli.fields[I].asstring;
                end;
             Bases.Albtmp.Post;
                  Bases.QueryCli.next;
      	     end;
                Bases.queryCli.close;
                Bases.querycli.sql.clear;
                Bases.Querycli.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');
                Bases.Querycli.sql.add('ORDER BY LIN_FEC,ALB_VIA,LIN_DOC');
		Bases.querycli.open;
       end;                              //Itemindex=O

     1,2,3: begin                   // PER ARTICLE / Proveïdor /Botiga
           while not (Bases.QueryCli.eof) do
           begin
             if Checkdato.ItemIndex=1 then
             cli_alb:='1'
             else
             cli_alb:= Bases.QueryCli.fieldbyname('LIN_CLI').asstring;

                   art_alb:= Bases.QueryCli.fieldbyname('LIN_ART').asstring;
                   des_alb:= Bases.QueryCli.fieldbyname('LIN_DES').asstring;

            if (art_alb<>'') then
            begin
                    if (checkInc.Checked) then //total
                    begin
                      if Dgeneral.ARTICULO.locate('ART_COD',art_alb, []) then
                      des_alb:=Dgeneral.ARTICULO.fieldbyname('ART_DES').asstring;
                    end;
           pre_alb:= Bases.QueryCli.fieldbyname('LIN_PRE').asFloat;
           dto_alb:= Bases.QueryCli.fieldbyname('LIN_DTO').asfloat;
           uni_alb:= Bases.QueryCli.fieldbyname('LIN_TOT4').asfloat;

              if (bases.albtmp.locate('LIN_CLI'+';'+'LIN_ART'+';'+'LIN_DES'+';'+'LIN_PRE'+';'+'LIN_DTO'+';'+'LIN_TOT4',vararrayof([cli_alb,art_alb,des_alb,pre_alb,dto_alb,uni_alb]),[])) then
              Bases.Albtmp.edit
              else
              Bases.Albtmp.append;

             if Checkdato.ItemIndex<>1 then
             Bases.Albtmp.FieldByName('LIN_DES1').asString:=Bases.QueryCli.fieldbyname('G_DES').asstring;

                  Bases.Albtmp.FieldByName('LIN_CLI').asString:=cli_alb;
                  Bases.Albtmp.FieldByName('LIN_ART').asString:=art_alb;
                  Bases.Albtmp.FieldByName('LIN_des').asString:=des_alb;
                  Bases.Albtmp.FieldByName('LIN_PRE').asfloat:=pre_alb;
                  Bases.Albtmp.FieldByName('LIN_DTO').asfloat:=dto_alb;
                  Bases.Albtmp.FieldByName('LIN_TOT4').asfloat:=uni_alb;
                  Bases.Albtmp.FieldByName('LIN_IVA').asString:=Bases.QueryCli.fieldbyname('LIN_IVA').asstring;
                  Bases.Albtmp.FieldByName('LIN_CAN').asfloat:=Bases.Albtmp.FieldByName('LIN_CAN').asfloat+Bases.QueryCli.FieldByName('LIN_CAN').asfloat;
                  Bases.Albtmp.fieldbyname('LIN_CAN').asString:= FloattostrF( Bases.AlbTmp.fieldbyname('LIN_CAN').asfloat,ffFixed,12,2);
                  Bases.Albtmp.FieldByName('LIN_IMP').asfloat:=Bases.Albtmp.FieldByName('LIN_IMP').asfloat+Bases.QueryCli.FieldByName('LIN_IMP').asfloat;
                  Bases.Albtmp.fieldbyname('LIN_IMP').asString:= FloattostrF( Bases.AlbTmp.fieldbyname('LIN_IMP').asfloat,ffFixed,12,2);
                  Bases.Albtmp.FieldByName('LIN_UNI').asfloat:=Bases.Albtmp.FieldByName('LIN_UNI').asfloat+Bases.QueryCli.FieldByName('LIN_UNI').asfloat;
                        Bases.Albtmp.Post;
              end;
                Bases.QueryCli.next;
             end;
          Bases.queryCli.close;
          Bases.querycli.sql.clear;
          Bases.QueryCli.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');

                   if Checkdato.ItemIndex=1 then
                   Bases.Querycli.sql.add('ORDER BY '+ListBox2.Items[checkpor.itemindex])
                   else
                   Bases.Querycli.sql.add('ORDER BY '+ListBox3.Items[checkpor.itemindex]);
          Bases.querycli.open;
        end;

     4:   //Por Grupo
     begin
             while not (Bases.QueryCli.eof) do
	     begin
             grup:=Bases.QueryCli.fieldbyname('LIN_ART').asstring;

              if (grup<>'') and (Dgeneral.ARTICULO.locate( 'ART_COD',grup,[])) then
              begin
              grup:=Dgeneral.ARTICULO.fieldbyname('ART_GRU').asstring;

                     if Bases.Albtmp.locate( 'LIN_ART',grup,[]) then
                     Bases.Albtmp.Edit
                        else
                        begin
                        Dgeneral.Gart.locate( 'G_COD',grup,[]);
	                Bases.Albtmp.append;
		          Bases.Albtmp.fieldbyname('LIN_ART').asstring:=grup;
        		  Bases.Albtmp.fieldbyname('LIN_DES').asstring:=Dgeneral.GART.fields[1].asString;
                        end;
		  Bases.Albtmp.fieldbyname('LIN_can').asfloat:=Bases.Albtmp.fieldbyname('LIN_can').asfloat+Bases.QueryCli.fieldbyname('LIN_CAN').asfloat;
		  Bases.Albtmp.fieldbyname('LIN_IMP').asfloat:=Bases.Albtmp.fieldbyname('LIN_IMP').asfloat+Bases.QueryCli.fieldbyname('LIN_IMP').asfloat;
   	          Bases.Albtmp.Post;
               end;
                  Bases.QueryCli.next;
      	     end;
                Bases.queryCli.close;
                Bases.querycli.sql.clear;
                Bases.Querycli.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');
                Bases.Querycli.sql.add('ORDER BY '+ListBox2.Items[checkpor.itemindex]);
		Bases.querycli.open;
         end;
    end;
   end;   //case
end;    //for
end; //fileexist

              //llistat Estadistica
    if tipo=21 then
    begin
    aQRepFraCompra:=TQRepFraCompra.Create(nil);
    aQRepFraCompra.PrinterSettings.PrinterIndex:=ImpLis;

     with aQRepFraCompra do
     begin
           if CheckDato.itemindex = 0 then
           begin
           QrGroup1.Enabled:=False;
           QrBand5.Enabled:=False;
           end;

           if (checkdato.itemindex=2) or (checkdato.itemindex=3) then
           begin     //POR PROVEEDOR / TIENDA
           QrGroup1.Expression:='lin_cli';
           Qrexpr2.Expression:='lin_cli+'' - ''+LIN_DES1';
           end;

            if (checkinc.checked) OR (checkdato.itemindex=4) then  {Total}
            begin
            QrBand6.Enabled:=False;
            QrGroup1.Enabled:=False;
            QrBand5.height:=19;
            Qrshape1.Enabled:=False;
            QrExpr18.Enabled:=True;
            QrExpr19.Enabled:=True;

               if (CheckDato.itemindex=2) or (CheckDato.itemindex=3) then {per prov./botiga}
               begin
               QrExpr18.Expression:='lin_cli';
               QrExpr19.Expression:='lin_des1';
               end;
                   QRLabel9.Caption:='';
            end;

	   if CheckDato.itemindex>0 then
           begin
           QRExpr4.Expression:='';
           QRExpr5.Expression:='';
           QRExpr11.Expression:='';
           end;
                QRlabel2.Caption:=Ms(197);
	        QRLabel19.caption:=copy(Ms(200),1,4);
                QRLabel17.caption:=Ms(202);
                QRLabel5.Caption:=nom_act;
                QRLabel1.Caption:=caption+' '+checkAlb.Items[checkAlb.itemindex];
                QRlabeldes.caption:='Del '+editDate1.text+' al '+editdate4.text;

           if (Edit7.Text<>'') and (Edit8.text<>'') then   { Albarans per botiga }
           QRlabeldes.caption:=  aQRepFraCompra.qrlabeldes.caption+' '+Ms(78)+' '+Edit7.Text+' a '+Ms(78)+' '+Edit8.text;

      	        if printar then
                begin
                Print;   //per Impresora
                free;
                end
                else
                   begin
                   Preview; //per Pantalla
		   free;
                   application.ProcessMessages;
                   end;
        end;            // RepFraCompra fi llistat
        Bases.QueryCli.close;
        Bases.QueryCli.DatabaseName:='FACWIN';
    end;
end;


procedure TFrmListCompra.PonTabla;
begin
  case checkAlb.itemindex of
   0: Bases.QueryCli.sql.add('"'+unitat+'\facwin\'+emp_act+'\'+anyI+'\Albml.db"');
   1: Bases.QueryCli.sql.add('"'+unitat+'\facwin\'+emp_act+'\'+anyI+'\Facml.db"');
   2: Bases.QueryCli.sql.add('"'+unitat+'\facwin\'+emp_act+'\'+anyI+'\Albmlp.db"');
  end;
end;


procedure TFrmListCompra.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmListCompra.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
      if (ord(key)=113) then
      begin
           if (Edit7.Focused) or (Edit8.Focused) then
           btnbuscar2.SearchBtnClick(Self)
           else
           begin
              if (Edit1.Focused) or (Edit4.Focused) or (Edit5.Focused) or (Edit6.Focused) then
              btnbuscar1.SearchBtnClick(Self)
              else
              btnbuscar.SearchBtnClick(Self);
           end;
      end;
end;



procedure TFrmListCompra.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmListCompra.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmListCompra.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmListCompra.btnPantallaClick(Sender: TObject);
begin
 ExecQuery(False);
end;


procedure TFrmListCompra.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

Label13.caption:=Ms(171);
Label6.caption:=Ms(197);
Label15.caption:=Ms(78);
Label12.caption:=Ms(64);
Cbaja.Caption:=Ms(498);

Bases.Gserie.First;
DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;

        dGeneral.Proveed.first;
	while not(dgeneral.Proveed.EOF) do
	begin
	FieldsList.Items.Add(dgeneral.Proveed.Fieldbyname('g_cod').asstring+' - '+
	 dgeneral.Proveed.fieldbyname('g_des').asstring);
	 dGeneral.Proveed.Next;
	 end;

	dGeneral.Gart.first;
        while not(dgeneral.Gart.EOF) do
       	begin
	ListGru.Items.Add(dgeneral.Gart.Fields[0].asstring+' - '+
	dgeneral.Gart.fields[1].asstring);
	dGeneral.Gart.Next;
	end;

 editDate1.text:='01/01/'+inttostr(strtoint(any_act)-1);
 editDate4.text:='31/12/'+copy(DateToStr(date),7,4);

 Tipo:=frm_general.Produc;

 if Tipo=20 then     { Listado Artículos }
 begin
 BtnTecla.visible:=False;
 checkInc.caption:=Ms(137);
 caption:=Ms(95)+' Compra';
 HelpContext:=505;
 end
 else
 begin
 caption:=Ms(315);
 Panel4.visible:=True;
 Panel5.visible:=True;
 Panel7.visible:=True;
 panel8.Visible:=False;
    checkAlb.items.Add(Ms(198));
    checkAlb.items.Add(Ms(241));
    checkAlb.items.Add(Ms(319));
    checkAlb.itemindex:=0;
 AbreData( TDMcompras,DMCompras);
 end;

    Label7.Caption := Ms(284);
    Label3.Caption := Ms(94);
    checkPor.caption:=Ms(138);
    checkPor.items.Add(Ms(135));
    checkPor.items.Add(Ms(136));
    checkPor.itemindex:=0;
      checkDato.caption:=Ms(134);
      checkDato.items.Add(Ms(228));
      checkDato.items.Add(Ms(94));
      checkDato.items.Add(Ms(284));
      checkDato.items.Add(Ms(78));

      if tipo<>20 then            {estadistica añade por grupo}
      checkDato.items.Add(Ms(61));

checkDato.itemindex:=0;
  label10.caption:=Ms(94);
BtnBuscar1.Datasource:=dGeneral.DataProv;
BtnBuscar1.Camps.Clear;
BtnBuscar1.Camps.Add('+0 '+Ms(0));
BtnBuscar1.Camps.Add('+1 '+Ms(36));
BtnBuscar1.Camps.Add('+2 '+Ms(2));
BtnBuscar1.Field := Dgeneral.Proveed.Fields[1];

BtnBuscar.Datasource:= DGeneral.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(94));
BtnBuscar.Camps.Add('+2 '+Ms(34));
BtnBuscar.Field := Dgeneral.Articulo.Fields[2];


BtnBuscar2.Datasource:= DGeneral.DataCLI;
BtnBuscar2.Camps.Add('+0 '+Ms(0));
BtnBuscar2.Camps.Add('+1 '+Ms(36));
BtnBuscar2.Field := Dgeneral.CLIENTES.Fields[1];
end;


procedure TFrmListCompra.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
if Tipo=21 then
CierraData(DmCompras);
Action:=Cafree;
end;


procedure TFrmListCompra.BtnTeclaClick(Sender: TObject);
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

if listGru.visible then
begin
   for I:=0 to ListGru.Items.Count -1 do
   begin
      if ListGru.Selected [I] then
      listGru.Selected [I]:=not ListGru.Selected [I]
   end;
end;
     ListGru.Visible:=not(ListGru.Visible);
end;


procedure TFrmListCompra.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked;
end;


procedure TFrmListCompra.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmListCompra.Edit3Exit(Sender: TObject);
begin
if (tipo<>20) and (Edit2.text=Edit3.text) and (Edit2.text<>'')
		 and (Edit3.text<>'') then
begin
Cart.Items.clear;
try
 artProv.close;
 artProv.filter:='art_cod='+Edit2.Text;
 artProv.open;
     while not artprov.eof do
     begin
     Cart.items.Add(Artprov.fieldbyname('art_des').asstring);
      artProv.next;
     end;
        if Cart.Items.count>0 then
        begin
        panel6.visible:=true;
	Cart.Itemindex:=0;
        end;
 except
 end;
end
else
panel6.visible:=False;
end;


procedure TFrmListCompra.CartKeyPress(Sender: TObject; var Key: Char);
begin
{ Suprimir con tecla Espacio }
if ord(key)=32 then
CArt.Text:='';
   key:=#0;
end;



procedure TFrmListCompra.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;



end.
