unit LisImpos;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Grids,utils, Editdate, buscar1, EditConta, DBGrids,Variants;

type
  TFrmLisImpos = class(TForm)
    Panel2: TPanel;
    Animate1: TAnimate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnImp: TSpeedButton;
    BtnPant: TSpeedButton;
    Panel1: TPanel;
    Label10: TLabel;
    Label2: TLabel;
    Label3: TLabel;
    EditDate1: TEditDate;
    EditDate4: TEditDate;
    UpdateSQL1: TUpdateSQL;
    QueryCli: TQuery;
    DSCli: TDataSource;
    Panel7: TPanel;
    BoxSerie: TCheckBox;
    DBserie: TComboBox;
    Panel4: TPanel;
    Edit2: TEdit;
    Label4: TLabel;
    Panel5: TPanel;
    Label1: TLabel;
    Edit1: TEdit;
    Edit3: TEdit;
    Label5: TLabel;
    Label6: TLabel;
    Panel6: TPanel;
    CheckPor: TRadioGroup;
    EditConta1: TEditConta;
    EditConta2: TEditConta;
    Label8: TLabel;
    Label9: TLabel;
    Label11: TLabel;
    Panel8: TPanel;
    DbTipo: TDBLookupComboBox;
    Label7: TLabel;
    Label12: TLabel;
    DbDiari: TDBLookupComboBox;
    CheckTip: TRadioGroup;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure btnPantClick(Sender: TObject);
    procedure Edit1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BoxSerieClick(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure DBserieKeyPress(Sender: TObject; var Key: Char);
    procedure EditConta2Exit(Sender: TObject);
    procedure DbTipoKeyPress(Sender: TObject; var Key: Char);

  private
    { Private declarations }
       Taula: TTable;
        tipo:integer;
	procedure ExecQueryCli(printar:bool);
  public
    { Public declarations }
 end;

var
     FrmLisImpos: TFrmLisImpos;

implementation

{$R *.DFM}
uses Idiomas, DmGeneral, DataBases,Ucrear,DmContab,
     Rep300d, Rep300, General, DmAlbara, DmCompra, Rep347, Rep347c;



procedure TFrmLisImpos.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmLisImpos.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
     if (ord(key)=113)  then
     btnbuscar.SearchBtnClick(Self);

	if ((Ord(key) = 40)) or ((Ord(key) = 38)) then
        begin
         if DBserie.focused then
         Exit;
	    if ((Ord(key) = 40)) then
	    perform(wm_nextdlgctl,0, 0);
	    if (Ord(key) = 38)  then
	    perform(wm_nextdlgctl,1,0);
        end;

 if key=116 then  //f5
 begin
 panel7.visible:=not(panel7.visible);
     if Panel7.visible then
     BoxSerie.setfocus;
 end;
end;


procedure TFrmLisImpos.BtnImpClick(Sender: TObject);
begin
   ExecQueryCli(True);
end;


procedure TFrmLisImpos.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmLisImpos.ExecQueryCli(printar:bool);
var
aQRep300d:TQRep300d;
aQRep300:TQRep300;
aQRep347:TQRep347;
aQRep347c:TQRep347c;
Taulap:TTable;
Partida,L,cta,camp1,conta1,camp:string;
totDAnt,I:Integer;
total,total1:real;
begin
totDAnt:=totDec;
camp1:='LIN_SER';
conta1:='477';
camp:='LIN_CTA';
L:='3';
cta:='';

     if CheckPor.itemindex=1 then
     conta1:='472';

	    animate1.active:=true;
    QueryCli.sql.clear;
    case tipo of
        71: QueryCli.sql.add('SELECT * from '+Taula.Tablename);
	72: QueryCli.sql.add('SELECT SUM(LIN_DEB) as lin_deb, SUM(lin_hab) as LIN_HAB,LIN_CTA,SUM(LIN_IMP) as lin_imp, lin_iva,lin_req, SUM(LIN_TOTR) as lin_totr from '+Taula.Tablename);
        73: QueryCli.sql.add('SELECT distinct LIN_FRA,LIN_PAR,LIN_TOTF,LIN_FEC,LIN_SERF FROM '+Taula.Tablename);

        74:begin       { Llibre diari }
           if dbDiari.Text<>'' then     {PER TIPO DIARIO}
           QueryCli.sql.add('SELECT LIN_FULL as lin_fec,LIN_FEC as lin_fecf,LIN_DES,LIN_DEB as lin_totr,LIN_HAB AS lin_totf,LIN_NUM,LIN_CTA,G_DES from '+Taula.Tablename+',subcta')
           else
           QueryCli.sql.add('SELECT LIN_DOC as lin_fec,LIN_FEC as lin_fecf,LIN_DES,LIN_DEB as lin_totr,LIN_HAB AS lin_totf,LIN_NUM,LIN_CTA,G_DES from '+Taula.Tablename+',subcta');

	   QueryCli.sql.add('WHERE (lin_cta=Subcta.G_COD)');
	           if dbtipo.Text<>'' then
        	   QueryCli.sql.add('AND LIN_TIP='+ Inttostr(Dbtipo.keyValue));
	           if dbDiari.Text<>'' then     {PER TIPO DIARIO}
        	   QueryCli.sql.add('AND LIN_SAL='+ Inttostr(DbDiari.keyValue));
           QueryCli.sql.add('AND (LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
           end;

        76: begin
            QueryCli.sql.add('SELECT LIN_CLAVE,LIN_NUM,LIN_DOC,LIN_SER,LIN_FEC,LIN_CTA,LIN_PAR,lin_fecf,lin_totf,lin_deb,lin_hab,LIN_SERF,LIN_FRA,LIN_IVA,lin_imp,lin_req,lin_des,lin_tras,lin_totr');
        	if CheckPor.itemindex=0 then
                QueryCli.sql.add('from '+Taula.Tablename+' WHERE (LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")')
            	else
                begin
	        QueryCli.sql.add(',g_par from '+Taula.Tablename+',proveed WHERE (LIN_PAR=cli_con)');
                QueryCli.sql.add('AND (LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
                end;
      	    end;
	75: begin
            QueryCli.sql.add('SELECT SUM(LIN_DEB) as lin_imp, SUM(lin_hab) as LIN_tot1,LIN_CTA from '+Taula.Tablename);
		conta1:='6';
		L:='1';
            end;
    end;
     if (tipo<>74) and (tipo<>76)  then
     QueryCli.sql.add('WHERE (LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');

     QueryCli.sql.add('AND (LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate4.text))+'")');
        if (tipo<74) or (tipo=76) then
        QueryCli.sql.add('AND (LIN_PAR<>"")');

        if (tipo=71) or (tipo=76) then
        QueryCli.sql.add('AND (LIN_SERF<>"")');

     if not (BoxSerie.Checked) then
     QueryCli.sql.add('AND ('+camp1+'='''+Dbserie.text+''')');

     if (EditConta1.Text<>'') and (EditConta2.Text<>'') then
     begin
     QueryCli.sql.add('AND ( LIN_PAR >= '''+EditConta1.text+''')');
     QueryCli.sql.add('AND ( LIN_PAR <=  '''+EditConta2.text+''')');
     end;

     if (tipo=74) then	 {LIBRO DIARIO}
     begin
          if (Edit1.text<>'') and (Edit3.text<>'') then
          begin
	  QueryCli.sql.add('AND ( LIN_DOC >= '''+edit1.text+''')');
	  QueryCli.sql.add('AND ( LIN_DOC <=  '''+edit3.text+''')');
          end;
     end
     else
     begin
         if tipo=73 then {Model 347}
         begin
	     if CheckPor.itemindex=0 then  {Emitidas}
             QueryCli.sql.add('AND LIN_TIP=3')
	     else
	     QueryCli.sql.add('AND LIN_TIP=2');
         end
         else
         begin
	    if CheckPor.itemindex=0 then  {Emitidas}
	     QueryCli.sql.add('AND SUBSTRING(LIN_CTA FROM 1 FOR '+L+')="'+conta1+'"')
	     else
	     begin                        {Recibidas}
	     QueryCli.sql.add('AND SUBSTRING(LIN_CTA FROM 1 FOR '+L+') in ('+'"'+conta1+'"');
                 case tipo of
                  72: QueryCli.sql.add(','+'"'+'477'+'"');  {Model 300}
	          71,76: QueryCli.sql.add(','+'"'+'631'+'"');  {libro del iva}
                  75: QueryCli.sql.add(','+'"'+'7'+'"');    {130}
                 end;
	     QueryCli.sql.add(')');
	     end;
          end;
      end;

    case tipo of
      71: QueryCli.sql.add('ORDER BY LIN_FEC,LIN_SERF,LIN_FRA,LIN_PAR,LIN_CLAVE,LIN_IVA');
      73: QueryCli.sql.add('ORDER BY LIN_PAR');

      76: begin
           if CheckPor.itemindex=0 then
           QueryCli.sql.add('ORDER BY LIN_FEC,LIN_SERF,LIN_FRA,LIN_PAR,LIN_CLAVE,LIN_IVA')
           else
           QueryCli.sql.add('ORDER BY G_PAR,LIN_FEC,LIN_SERF,LIN_FRA,LIN_IVA');
          end;
      72:begin
         QueryCli.sql.add('AND (LIN_IVA<>"")');
         QueryCli.sql.add('GROUP BY lin_cta,lin_iva,lin_REQ order BY LIN_CTA,LIN_IVA,LIN_REQ');
         end;

      74: begin   {libro diario}
           if dbDiari.Text<>'' then     {PER TIPO DIARIO}
           QueryCli.sql.add('ORDER BY LIN_FULL,LIN_NUM')
           else
           QueryCli.sql.add('ORDER BY LIN_DOC,LIN_NUM');
          end;

      75: begin   				{ 130 }
          QueryCli.sql.add('AND (LIN_TIP<>10 AND LIN_TIP<>11)');
          QueryCli.sql.add('GROUP BY lin_cta ORDER BY LIN_CTA');
          end;
    end;
        QueryCli.open;

       if (QueryCli.eof) or (tipo=72) and (QueryCli.fieldbyname('LIN_CTA').asstring='') then
       begin
       animate1.active:=false;
       Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
       Exit;
       end;
             if (tipo=72) or (tipo=73) or (tipo=75) then
             begin        	{ Fichero Temporal  }
   	      Bases.ALBTMP.close;
	      Bases.ALBTMP.EmptyTable;
   	      Bases.ALBTMP.Open;
             end;

  case tipo of
            75: begin  	{MODEL 130}
                total:=0;
                total1:=0;
	           while not QueryCli.eof do
     	           begin
                       if copy(Querycli.fields[2].asstring,1,1)='6' then
                       total1:=total1+(Querycli.fields[0].asFloat-Querycli.fields[1].asfloat)
                       else
                       total:=total+(Querycli.fields[0].asFloat-Querycli.fields[1].asfloat);
		   QueryCli.next;
		   end;
		    Bases.Albtmp.append;
                       if total<0 then
                       total:=total*-1;
   		    Bases.Albtmp.Fieldbyname('LIN_TOT1').asfloat:=total;
		    Bases.Albtmp.Fieldbyname('LIN_des1').asString:=Ms(304);
		    Bases.Albtmp.Fieldbyname('alb_via').asString:='1';
		    Bases.Albtmp.Post;
		    Bases.Albtmp.append;
                       if total1<0 then
                       total1:=total1*-1;
		    Bases.Albtmp.Fieldbyname('LIN_TOT1').asfloat:=total1;
		    Bases.Albtmp.Fieldbyname('LIN_des1').asString:=Ms(250);
		    Bases.Albtmp.Fieldbyname('alb_via').asString:='2';
		    Bases.Albtmp.Fieldbyname('LIN_CLAVE').asString:=EDit2.text;

	           	{ Prepara el listado }
	       animate1.active:=false;
               aQRep300:=TQRep300.Create(nil);      //Model 130
               aQRep300.PrinterSettings.PrinterIndex:=ImpLis;
	       aQRep300.ReportTitle:=caption;
               aQRep300.qrlabel18.caption:=Ms(172)+editDate1.text+' a '+editDate4.text;
               aQRep300.Dataset:=Bases.Albtmp;
               aQRep300.QRLabel19.Caption:=nom_act;
               aQRep300.qrlabel1.caption:=caption;
               aQRep300.qrExpr3.Expression:='';
               aQRep300.qrExpr8.Expression:='';
               aQRep300.qrExpr9.Expression:='';
               aQRep300.qrlabel6.caption:='';
               aQRep300.qrlabel8.caption:='';
               aQRep300.qrlabel3.caption:='';
               aQRep300.qrlabel7.caption:='';

      	           if printar then    //por impresora
                   begin
 	      	   aQRep300.Print;
	      	   aQRep300.free;
                   end
	           else
                   begin
                   aQRep300.Preview; //per Pantalla
		   aQRep300.free;
	           application.ProcessMessages;
                   end;
	     totDec:=totDAnt;
            end;

            74: begin  	{libro diario}
	      animate1.active:=false;
               aQRep300d:=TQRep300d.Create(nil);
               aQRep300d.PrinterSettings.PrinterIndex:=ImpLis;
	       aQRep300d.ReportTitle:=caption;
               aQRep300d.qrlabel18.caption:='Del '+editDate1.text+' al '+editDate4.text;
               aQrep300d.QRlabel10.caption:=Ms(401);
                 if dbDiari.Text<>'' then  {POR TIPO APUNTE}
                 begin
                 aQRep300d.qrlabel18.caption:= aQRep300d.qrlabel18.caption+' - '+dbDiari.Text;
                 aQRep300d.qrlabel10.caption:= 'Nº Doc.';
                 end;
               aQRep300d.QRLabel19.Caption:=nom_act;
               aQRep300d.Dataset:=QueryCli;
               aQrep300d.QRlabel1.caption:=Ms(103);
	       aQrep300d.QRlabel4.caption:='';
	       aQrep300d.QRlabel2.caption:='';
	       aQrep300d.QRlabel11.caption:='';
	       aQrep300d.QRlabel5.caption:='';
	       aQrep300d.QRlabel7.caption:='';
	       aQrep300d.QRlabel8.caption:=Ms(387);
	       aQrep300d.QRlabel9.caption:=Ms(388);
	       aQrep300d.QRlabel14.caption:=Ms(197);
	       aQrep300d.QRlabel12.caption:='Subc.';
	       aQrep300d.QRlabel3.caption:=Ms(36);
	       aQrep300d.QRlabel13.caption:=Ms(143);
	       aQRep300d.QrExpr4.Expression:='LIN_DES';
	       aQRep300d.QrExpr10.Expression:='LIN_CTA';
	       aQRep300d.QrExpr9.Expression:='G_DES';
               aQRep300d.QrExpr9.Left:=175;  {concepto}

               aQRep300d.QrExpr2.alignment:=taRightJustify;

		 aQRep300d.QrExpr16.LEFT:=60;  {fecha =78}
  	 	 aQRep300d.QrExpr10.LEFT:=102;  {cta}
		 aQRep300d.Qrlabel9.LEFT:=690;
		 aQRep300d.Qrlabel14.LEFT:=60;

	       aQRep300d.QrExpr8.Enabled:=False;
	       aQRep300d.QrExpr12.Enabled:=False;
               aQRep300d.QrExpr13.Enabled:=False;
               aQRep300d.QrExpr14.Enabled:=False;
               aQRep300d.QrExpr1.Enabled:=False;
                        aQRep300d.QRLabel16.Caption:='';
	                aQRep300d.QRExpr21.Expression:='';
        	        aQRep300d.QRExpr22.Expression:='';
                   if printar then    //por impresora
                   begin
 	      	   aQRep300d.Print;
	      	   aQRep300d.free;
                   end
	           else
                   begin
                   aQRep300d.Preview; //per Pantalla
		   aQRep300d.free;
	           application.ProcessMessages;
                   end;
               end;

   	    72: Begin	{Model 300}
	           while not QueryCli.eof do
     	           begin
            cta:=copy(QueryCli.fieldbyname('LIN_CTA').asstring,1,3);
                       if (Bases.Albtmp.locate('LIN_Clave'+';'+'LIN_IVA',vararrayof([cta,QueryCli.fieldbyname('LIN_IVA').asstring]),[])) then
		       Bases.Albtmp.Edit
                       else
		       Bases.Albtmp.append;
		    Bases.Albtmp.Fieldbyname('LIN_CLAVE').asstring:=cta;
	              if cta='477' then
                      begin
		      Bases.Albtmp.Fieldbyname('ALB_VIA').asstring:='1';
		      Bases.albtmp.fieldbyname('lin_des1').asstring:=Ms(238);
		      Bases.albtmp.fieldbyname('lin_des').asstring:='1'+Ms(308);
                      end
                      else
                      begin
		      Bases.Albtmp.Fieldbyname('ALB_VIA').asstring:='3';
		      Bases.albtmp.fieldbyname('lin_des1').asstring:=Ms(312);
		      Bases.albtmp.fieldbyname('lin_des').asstring:='3'+Ms(309);
                      end;
 		    Bases.Albtmp.Fieldbyname('LIN_IMP').asfloat:=Bases.Albtmp.Fieldbyname('LIN_IMP').asfloat+QueryCli.fieldbyname('LIN_IMP').asfloat;
		    Bases.Albtmp.Fieldbyname('LIN_TOT1').asfloat:=Bases.Albtmp.Fieldbyname('LIN_TOT1').asfloat+QueryCli.fieldbyname('LIN_DEB').asfloat+QueryCli.fieldbyname('LIN_HAB').asfloat;
               	    Bases.Albtmp.Fieldbyname('LIN_TOT2').asfloat:=Bases.Albtmp.Fieldbyname('LIN_TOT2').asfloat+QueryCli.fieldbyname('LIN_DEB').asfloat+QueryCli.fieldbyname('LIN_HAB').asfloat;
  		    Bases.Albtmp.Fieldbyname('LIN_IVA').asstring:=QueryCli.fieldbyname('LIN_IVA').asstring;
		    Bases.Albtmp.Post;
                        if QueryCli.fieldbyname('LIN_REQ').asstring<>'' then
                         begin	{R.equiv.}
			    Bases.Albtmp.append;
			    Bases.Albtmp.Fieldbyname('ALB_VIA').asstring:='2';
			    Bases.Albtmp.Fieldbyname('LIN_IMP').asString:=QueryCli.fieldbyname('LIN_IMP').asstring;
    			    Bases.Albtmp.Fieldbyname('LIN_TOT1').asString:=QueryCli.fieldbyname('LIN_totr').asstring;
                            Bases.albtmp.fieldbyname('lin_IVA').asstring:=QueryCli.fieldbyname('LIN_REQ').asString;
			    Bases.albtmp.fieldbyname('lin_des1').asstring:=Ms(51);
			    Bases.albtmp.fieldbyname('lin_des').asstring:='1'+Ms(308);
			    Bases.Albtmp.Post;
                         end;
		    QueryCli.next;
                   end;

	              Bases.Query1.Close;
		      Bases.Query1.sql.clear;
                      Bases.Query1.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');
    	              Bases.Query1.sql.add('ORDER BY LIN_DES,ALB_VIA');
		      Bases.Query1.open;

                    	   { Prepara el listado }
	       animate1.active:=false;
               aQRep300:=TQRep300.Create(nil);      //Model 300
               aQRep300.PrinterSettings.PrinterIndex:=ImpLis;
	       aQRep300.ReportTitle:=caption;
               aQRep300.qrlabel18.caption:=Ms(172)+editDate1.text+' a '+editDate4.text;
               aQRep300.QRLabel19.Caption:=nom_act;
               aQRep300.qrlabel9.Caption:=UPPERCASE(mS(260));
               aQRep300.qrlabel1.caption:=caption;
      	           if printar then    //por impresora
                   begin
 	      	   aQRep300.Print;
	      	   aQRep300.free;
                   end
	           else
                   begin
                   aQRep300.Preview; //per Pantalla
		   aQRep300.free;
	           application.ProcessMessages;
                   end;
	     totDec:=totDAnt;
            end;

    	    73: Begin                        //Model 347

  	     while not QueryCli.eof do
	     begin
             if QueryCli.FieldByName('lin_totf').asfloat<>0 then
             begin
                 if (CheckTip.ItemIndex=0) and (Bases.Albtmp.locate( 'LIN_CLAVE',QueryCli.fields[1].asstring,[])) then
		 Bases.Albtmp.Edit
        	 else
                 begin
      	         Bases.Albtmp.append;
			Dgeneral.Cuenta.locate('G_COD',QueryCli.fields[1].asstring, []);
                   Bases.Albtmp.FieldByName('lin_des').asString:= Dgeneral.cuenta.fieldbyname('g_cpo').asstring;
	           Bases.Albtmp.FieldByName('lin_des1').asString:= Dgeneral.cuenta.fields[1].asstring;
   	           Bases.Albtmp.FieldByName('lin_des2').asString:= Dgeneral.cuenta.fieldbyname('G_DNI').asstring;
	           Bases.Albtmp.FieldByName('lin_doc').asstring:=QueryCli.FieldByName('lin_fra').asstring;
	           Bases.Albtmp.FieldByName('lin_car').asstring:=QueryCli.FieldByName('lin_serf').asstring;
	           Bases.Albtmp.FieldByName('lin_FEC').asstring:=QueryCli.FieldByName('lin_fec').asstring;
                 end;
   	          Bases.Albtmp.FieldByName('lin_tot2').asfloat:=Bases.Albtmp.FieldByName('lin_tot2').asfloat+QueryCli.fieldbyname('lin_totf').asFloat;
	          Bases.Albtmp.FieldByName('lin_clave').asstring:=QueryCli.FieldByName('lin_par').asstring;
		  Bases.ALBTMP.post;
               end;
                 Querycli.Next;
             end;
                      Bases.Albtmp.last;
                  cta:= Bases.Albtmp.Fieldbyname('lin_clave').asstring;

                    Bases.Albtmp.First;      //Borra els prov. que no superen l'import
                while not (Bases.Albtmp.eof) and (partida<>cta) do
   	        begin
                partida:= Bases.Albtmp.Fieldbyname('lin_clave').asstring;
                total:=0;
                   while not (Bases.Albtmp.eof) and (partida= Bases.Albtmp.Fieldbyname('lin_clave').asstring) do
                   begin
                   total:=total+ Bases.Albtmp.FieldByName('lin_tot2').asfloat;
                     Bases.Albtmp.Next;
                   end;
                       if strtofloat(edit2.text)>total then
                       begin
                       Bases.Albtmp.locate('LIN_CLAVE',partida, []);
                          while not (Bases.Albtmp.eof) and (partida= Bases.Albtmp.Fieldbyname('lin_clave').asstring) do
                          Bases.Albtmp.delete;
                       end;
                end;
   		    Bases.Query1.sql.clear;
	            Bases.Query1.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');
                    Bases.Query1.sql.add('ORDER BY LIN_CLAVE,LIN_FEC');
		    Bases.Query1.open;

                  animate1.active:=False;

                    if (CheckTip.ItemIndex=1) then     //Carta
                    begin
                       aQRep347c:=TQRep347c.Create(nil);
                       aQRep347c.PrinterSettings.PrinterIndex:=ImpLis;
		       aQRep347c.ReportTitle:=caption;
                       aQRep347c.QRLabel9.Caption:=any_act;
                       aQRep347c.QRLabel7.Caption:=Edit2.Text;
                       aQRep347c.QRLabel16.Caption:=uppercase(Ms(203));
                       aQRep347c.QRLabel3.Caption:=uppercase(Ms(197));
                       aQRep347c.QRLabel15.Caption:=mS(1);
                       aQRep347c.QRLabel5.Caption:=mS(483);
                       aQRep347c.QRLabel6.Caption:=mS(484);
                       aQRep347c.QRLabel10.Caption:=mS(485);
                       aQRep347c.QRLabel11.Caption:=mS(486);
                       aQRep347c.QRLabel8.Caption:=mS(487);
                       aQRep347c.QRLabel1.Caption:=mS(593);
                       aQRep347c.QRLabel19.Caption:=mS(594);
                       aQRep347c.QRLabel21.Caption:=mS(595);
                       aQRep347c.QRLabel20.Caption:=mS(596);

        	           if printar then    //por impresora
	                   begin
                           aQRep347c.Print;
                           aQRep347c.free;
	                   end
		           else
                	   begin
	                   aQRep347c.Preview; //per Pantalla
			   aQRep347c.free;
		           application.ProcessMessages;
        	           end;
                    end
                    else
                    begin
        	       aQRep347:=TQRep347.Create(nil);
                       aQRep347.PrinterSettings.PrinterIndex:=ImpLis;
		       aQRep347.ReportTitle:=caption;
		       aQRep347.QrLabel1.caption:=caption;
		       aQRep347.QRLabel5.Caption:=nom_act;
                       aQRep347.QRLabel9.Caption:=Ms(380);
                       aQRep347.QRLabel13.Caption:=Ms(36);
        	           if printar then    //por impresora
	                   begin
                           aQRep347.Print;
                           aQRep347.free;
	                   end
		           else
                	   begin
	                   aQRep347.Preview; //per Pantalla
			   aQRep347.free;
		           application.ProcessMessages;
        	           end;
                     end; //
                end;

       71,76: begin                {Registro facturas}
              { Control fras. con equiv. }
   	  if CheckPor.itemindex=1 then
          begin
	     while not QueryCli.eof do
	     begin
                  if (copy(Querycli.Fieldbyname('lin_cta').asstring,1,3)='631') then
                  begin
                      if (cta=QueryCli.fieldbyname('LIN_CLAVE').asstring) then
        	      QueryCli.delete
                      else
                      begin
		      cta:=QueryCli.fieldbyname('LIN_CLAVE').asstring;
                       QueryCli.edit;
   		       QueryCli.fieldbyname('LIN_IMP').asstring:=QueryCli.fieldbyname('LIN_TOTF').asString;
   		       QueryCli.fieldbyname('LIN_IVA').asstring:='-1';
   		       QueryCli.fieldbyname('LIN_DEB').asstring:='';
   		       QueryCli.fieldbyname('LIN_HAB').asstring:='';
		       QueryCli.Post;
                      QueryCli.next;
                      end
                  end
	          else
        	  QueryCli.next;
                 end;
             end;
                cta:='';
	        QueryCli.first;
         while not QueryCli.eof do
	 begin
         Querycli.Edit;

	       If cta=QueryCli.fieldbyname('LIN_CLAVE').asstring then
               begin
                   for I:=0 to 6 do
                   Querycli.Fields[I].asstring:='';

                   Querycli.Fieldbyname('lin_par').asstring:='';
                   Querycli.Fieldbyname('lin_tras').asstring:='';
                   Querycli.Fieldbyname('lin_fra').asstring:='';
                   Querycli.Fieldbyname('lin_fecf').asstring:='';
                   Querycli.Fieldbyname('lin_serf').asstring:='';
                   Querycli.Fieldbyname('lin_totf').asstring:='';
                   Querycli.Fieldbyname('lin_ser').asstring:='';
	       end
               else
               begin
	         cta:=QueryCli.fieldbyname('LIN_CLAVE').asstring;
		         Dgeneral.cuenta.Locate('g_cod',QueryCli.fieldbyname('LIN_PAR').asstring,[]);
	         QueryCli.fieldbyname('LIN_DES').asstring:=Dgeneral.cuenta.fieldbyname('g_DES').asstring;
		 QueryCli.fieldbyname('LIN_TRAS').asstring:=Dgeneral.cuenta.fieldbyname('g_dni').asstring;

            	   if (tipo=76) then	{Pagada/Cobrada}
                   begin
                    if (QueryCli.fieldbyname('LIN_FRA').asstring='') then
			QueryCli.fieldbyname('LIN_SER').asstring:=''
                    else
                    begin
                        if (CheckPor.itemindex=0) then
	                Taulap:=Dmalbaran.Facrec
                        else
	                Taulap:=DmCompras.Facrem;
                   Taulap.Locate('ALB_CLAVEF'+';'+'ALB_ANY',vararrayof([QueryCli.fieldbyname('LIN_SER').asstring+QueryCli.fieldbyname('LIN_FRA').asstring,any_act]),[]);
                        if Taulap.fieldbyname('ALB_CTA').asstring<>'' then
		        begin
                            if copy(Taulap.fieldbyname('ALB_CTA').asstring,1,3)='570' then
		            QueryCli.fieldbyname('LIN_SER').asstring:='C'
                            else
			    QueryCli.fieldbyname('LIN_SER').asstring:='B'
                        end
                        else
			QueryCli.fieldbyname('LIN_SER').asstring:='P';
                     end;
                   end;

                      if QueryCli.fieldbyname('LIN_IMP').asFloat=0 then
                      Begin
                      QueryCli.fieldbyname('LIN_DEB').asstring:='';
                      QueryCli.fieldbyname('LIN_HAB').asstring:='';
                      end;
			partida:=copy(Querycli.Fieldbyname('lin_par').asstring,1,3);
                         { Control de las Cajas /FRA.CLIENTES MANUAL}
                      if (partida='570') and (CheckPor.itemindex=0)
                          or (partida='430') and (Querycli.Fieldbyname('lin_fecf').asString='')
                          and (CheckPor.itemindex=0) then
                      begin
                           QueryCli.fieldbyname('LIN_TOTF').asfloat:=0;
     		      Taula.Locate('Lin_clave',Querycli.Fieldbyname('lin_clave').asstring,[]);
			 while (Taula.FieldByName('LIN_CLAVE').AsString =Querycli.Fieldbyname('lin_clave').asstring)
                              and not (Taula.eof) do
                         begin
                           if (copy(Taula.FieldByName('lin_cta').asstring,1,3)='477') then
                              if (partida='570') then
			      QueryCli.fieldbyname('LIN_TOTF').asfloat:=QueryCli.fieldbyname('LIN_TOTF').asfloat+Taula.FieldByName('lin_hab').asfloat+Taula.FieldByName('lin_imp').asfloat
                              else
			      QueryCli.fieldbyname('LIN_TOTF').asfloat:=QueryCli.fieldbyname('LIN_TOTF').asfloat+Taula.FieldByName('LIN_TOTF').asfloat;
                           Taula.next;
                         end;
                     end;
             end;
             Querycli.post;
             QueryCli.next;
        end;
	  QueryCli.first;
          animate1.active:=false;
               {prepara el listado}
               aQRep300d:=TQRep300d.Create(nil);
               aQRep300d.PrinterSettings.PrinterIndex:=ImpLis;
	       aQRep300d.ReportTitle:=caption;
	       aQRep300d.Qrlabel1.caption:=caption+' '+CheckPor.items[Checkpor.Itemindex];
               aQRep300d.qrlabel18.caption:=Ms(172)+editDate1.text+' a '+editDate4.text;
               aQRep300d.QRLabel19.Caption:=nom_act;
               aQRep300d.QRLabel10.Caption:=Ms(197);
               aQRep300d.QRLabel3.Caption:=Ms(36);
               aQRep300d.QRLabel14.Caption:=Ms(354);
	       aQRep300d.Dataset:=QueryCli;
		if tipo=71 then
                begin
                aQRep300d.QRLabel16.Caption:='';
                aQRep300d.QRExpr21.Enabled:=False;
                aQRep300d.QRExpr22.Expression:='';
                end
                else
                    if ChecKpor.itemindex=0 then
		    aQRep300d.QRExpr21.Expression:='';

      	           if printar then    //por impresora
                   begin
 	      	   aQRep300d.Print;
	      	   aQRep300d.free;
                   end
	           else
                   begin
                   aQRep300d.Preview; //per Pantalla
		   aQRep300d.free;
	           application.ProcessMessages;
                   end;
        	{end del case}
          end;
      end;
end;


procedure TFrmLisImpos.btnPantClick(Sender: TObject);
begin
 ExecQueryCli(False);
end;


procedure TFrmLisImpos.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconexclamation);
end;


procedure TFrmLisImpos.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMconta,DMConta);
Tipo:=frm_general.Produc;
Taula:=  dmconta.diario;

 Label12.Caption := Ms(240);
 Label4.Caption := Ms(203);
 Label7.Caption :=Ms(227)+' '+Ms(401);
 Edit2.Text:='3005'+DecimalSeparator+'06';

 checkTip.items.Add(Ms(282));
 checkTip.items.Add('Carta');
 checkTip.itemindex:=0;

 checkPor.items.Add(Ms(395));
 checkPor.items.Add(Ms(396));
 checkPor.itemindex:=0;

  case tipo of
   76: begin
       caption:=Ms(77);	  {Llistat general}
	AbreData( TDMalbaran,DMAlbaran);
	AbreData( TDMcompras,DMCompras);
        Helpcontext:=912;
       end;
   71: caption:=Ms(301);
   72: begin              { Model 300 }
       caption:=Ms(397);
       panel6.visible:=False;
       CheckPor.itemindex:=1;
       end;
   73: begin                 //Model 347
       caption:=Ms(398);
       panel4.visible:=True;
       end;
  74: begin                  { libro diario }
      Panel6.visible:=False;
       caption:=Ms(103);
       panel5.visible:=True;
       btnbuscar.visible:=false;
       panel8.visible:=True;
       end;
  75: begin	             { Model 130 }
      Panel6.visible:=False;
       caption:=Ms(399);
       panel4.visible:=True;
       CheckPor.itemindex:=1;
       Label4.Caption := '%';
       edit2.text:='0';
       end;
  end;

 Label11.Caption := Ms(380);
 Label6.caption:=Ms(401);
 Label10.caption:=Ms(197);

 editDate1.text:=Bases.Empresa.fieldbyname('G_FEI').asstring;
 editDate4.text:=Bases.Empresa.fieldbyname('G_FEF').asstring;

	BtnBuscar.Datasource:= DGeneral.DataCuenta;
	BtnBuscar.Camps.Add('+0 '+Ms(380));
   	BtnBuscar.Camps.Add('+1 '+Ms(36));
   	BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field :=DGeneral.Cuenta.Fields[1];
end;


procedure TFrmLisImpos.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(Dmconta);
  if tipo=76 then
  begin
  CierraData(DmAlbaran);
  CierraData(DmCompras);
  end;
Action:=caFree;
end;


procedure TFrmLisImpos.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked;
end;

procedure TFrmLisImpos.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',DecimalSeparator,#8]) then
key:=#0;
end;


procedure TFrmLisImpos.DBserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmLisImpos.EditConta2Exit(Sender: TObject);
begin
    if (EditConta2.Text='') and (EditConta1.Text<>'') then
    EditConta2.Text:=EditConta1.Text;
end;


procedure TFrmLisImpos.DbTipoKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=Null;
 key:=#0;
end;

end.

