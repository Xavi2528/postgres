unit CanviaSub;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, Mask, ExtCtrls, ComCtrls, Editdate,DB,DBTables, DBCtrls,
   buscar1, EditConta, StdCtrls, Grids, DBGrids,Variants;

type
  TFrmCanviaSub = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    Salir: TSpeedButton;
    Aceptar: TSpeedButton;
    Label2: TLabel;
    Label4: TLabel;
    BtnBuscar: Tbuscar1;
    Animate1: TAnimate;
    Label1: TLabel;
    Panel4: TPanel;
    Label6: TLabel;
    EditDate1: TEditDate;
    Panel1: TPanel;
    Label5: TLabel;
    Label7: TLabel;
    Edit3: TEditConta;
    Edit2: TEditConta;
    BarraHint: TStatusBar;
    DIARIO: TTable;
    DataDiario: TDataSource;
    DBGrid1: TDBGrid;
    TAULACTA: TTable;
    DataSource1: TDataSource;
    SALDOS: TTable;
    DataSaldos: TDataSource;
    DBCentro1: TDBLookupComboBox;
    DBCentro2: TDBLookupComboBox;
    Label3: TLabel;
    Label8: TLabel;
    procedure Button1Click(Sender: TObject);
    procedure AceptarClick(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure SalirClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormActivate(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure DBCentro1KeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
        num_alb, num_lin:integer;
        tot_deb,tot_hab:real;
        mes,serie:string;
	Taula:Ttable;
	procedure Graba(mes,texto:String;tipo,btip:Integer;debe,haber:real);
	procedure CreaQuery;
        procedure SaldoCta(Table:Ttable;Tips:Integer);
  public
    { Public declarations }
     tipo:Integer;
  end;

var
  FrmCanviaSub: TFrmCanviaSub;

implementation

uses DataBases,idiomas,Utils, DmAlbara, DmGeneral, Ucrear,
  General, DmContab, DmCompra ;

{$R *.DFM}


procedure TFrmCanviaSub.Button1Click(Sender: TObject);
begin
close;
end;


procedure TFrmCanviaSub.AceptarClick(Sender: TObject);
var
N,num_ape,I:Integer;
hay_dato:boolean;
fecApe,clave,direc:String;
begin
hay_dato:=False;

if (tipo<2) and not (frm_General.VerCierre) then
Exit;

Case Tipo of         {Cambio Subcta}
 0: begin
  if missatge(label7.caption+' '+Edit2.Text+' o '+Ms(417)+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
   begin
        if (DBCentro1.Text<>'') and (DBCentro2.Text<>'') then  //Canviar Centre Cost
        begin
              Animate1.active:=true;
        Bases.queryCli.sql.clear;
        Bases.queryCli.sql.Add('UPDATE '+Dmconta.DIARIO.TableName+' SET LIN_CEN="'+inttostr(DBCentro2.KeyValue)+'"');
	Bases.queryCli.sql.Add('WHERE (LIN_CEN='''+inttostr(DBCentro1.KeyValue)+''')');
        Bases.QueryCli.ExecSql;
              Animate1.Active:=false;
        Missatge(Ms(417)+' '+Ms(115),Ms(105), Application, mb_ok+mb_iconexclamation);
        end;

        if (DBCentro1.KeyValue=Null) and (DBCentro2.Text<>'') then  //Canviar Centre Cost
        begin
              Animate1.active:=true;
            Dmconta.DIARIO.First;
        while not Dmconta.DIARIO.eof do
        begin
           if (Dmconta.Diario.fieldbyname('LIN_CEN').AsString='') or (Dmconta.Diario.fieldbyname('LIN_CEN').AsString='0') then
           begin
           Dmconta.Diario.edit;
           Dmconta.Diario.fieldbyname('LIN_CEN').AsInteger:= DBCentro2.KeyValue;
           Dmconta.Diario.post;
           end;
            Dmconta.Diario.next;
        end;
              Animate1.Active:=false;
        Missatge(Ms(417)+' '+Ms(115),Ms(105), Application, mb_ok+mb_iconexclamation);
        end;


      if (Edit2.text='') or (Edit3.Text='') or (Edit2.text=Edit3.Text) then
      Exit;                                        //Subcuenta en blanco

         if (not Dgeneral.Cuenta.Locate('G_COD',Edit3.text,[])) then
	 begin
	 Missatge(Edit3.Text+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconStop);
         Exit;
         end;
      Animate1.active:=true;
                BarraHint.Panels[0].Text:=Ms(380)+' '+Edit2.text+' '+MS(154)+' '+Edit3.text;
	        Repaint;
  	Bases.queryCli.sql.clear;
        Bases.queryCli.sql.Add('UPDATE '+Dmconta.DIARIO.TableName+' SET LIN_CTA="'+Edit3.text+'"');
	Bases.queryCli.sql.Add('WHERE (LIN_CTA='''+Edit2.Text+''')');
        Bases.QueryCli.ExecSql;
               BarraHint.Panels[0].Text:='Contrapartida '+Edit2.text+' '+MS(154)+' '+Edit3.text;
               Repaint;
   	Bases.queryCli.sql.clear;
        Bases.queryCli.sql.Add('UPDATE '+Dmconta.DIARIO.TableName+' SET LIN_PAR="'+Edit3.text+'"');
	Bases.queryCli.sql.Add('WHERE (LIN_PAR='''+Edit2.Text+''')');
        Bases.QueryCli.ExecSql;
              BarraHint.Panels[0].Text:=Ms(213);
              Repaint;
             	  RecalSaldo(Dmconta.Saldos,Dmconta.DIARIO);
      Animate1.Active:=false;
   Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconexclamation);
   end;
  end;


 2: begin                  {Recuperar Cierre}
    if (Frm_general.label1.caption='') then
    begin
    Missatge(Ms(116)+' NO '+Ms(222),Ms(105), Application, mb_ok+mb_iconHand);
    Exit;
    end;
       if missatge(caption+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
       Exit;
              Animate1.active:=true;
       for I:=10 to 11 do     { Recuperar Regularización y Cierre }
       begin
       	serie:='A';

         for N:=1 to 2 do
         begin
              if n=2 then
	      serie:='B';
           if Dmconta.Diario.Locate('LIN_TIP'+';'+'LIN_SER',vararrayof([Inttostr(I),serie]),[]) then
           begin
           Clave:=Dmconta.Diario.fieldbyname('LIN_CLAVE').asstring;

                   Dmconta.Diario.Locate('LIN_CLAVE',clave,[]);
              while not (Dmconta.Diario.Eof) and (Dmconta.Diario.fieldbyname('LIN_CLAVE').asstring=Clave) do
              Dmconta.Diario.delete;
           end;
         end;
       end;

	   { Recuperar APERTURA año Nuevo }
       	   direc:=unitat+'\facwin\'+emp_act+'\'+inttostr(strtoint(any_act)+1);
                Diario.Tablename:=direc+'\diario.db';
                TaulaCta.Tablename:=direc+'\subcta.db';
                SALDOS.Tablename:=direc+'\saldos.db';
           try
           Diario.open;
           TaulaCta.open;
           SALDOS.Open;
           except
           Missatge(Ms(231)+' '+direc,Ms(105), Application, mb_ok+mb_iconexclamation);
           Animate1.active:=False;
           Exit;
           end;
        	   serie:='A';
     for N:=1 to 2 do
     begin
           if n=2 then
	   serie:='B';
        if Diario.Locate('LIN_TIP'+';'+'LIN_SER',vararrayof(['9',serie]),[]) then
        begin
        Clave:=Diario.fieldbyname('LIN_CLAVE').asstring;
                Diario.Locate('LIN_CLAVE',Clave,[]);
        mes:=inttostr(strtoint(copy(Diario.fieldbyname('LIN_FEC').asstring,4,2)));
           while not (Diario.Eof) and (Diario.fieldbyname('LIN_CLAVE').asstring=Clave) do
           begin
	   SaldoCta(Diario,2);
              Diario.delete;
	   end;
        end;
     end;
          Bases.Empresa.Edit;
          Bases.Empresa.Fieldbyname('G_ASIB').asString:='';
          Bases.Empresa.Post;
               Frm_general.label1.caption:='';

          diario.close;
          TaulaCta.close;
          SALDOS.Close;
          PackDbf(diario.DatabaseName,diario.TableName);
          RegenIndex('',diario.TableName);

         Animate1.active:=false;
     Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconexclamation);
     end;

 1: begin          {Cierre Ejercicio}
    try
    strtodate(EditDate1.Text);
    except
     Missatge(Ms(204),Ms(105), Application, mb_ok+mb_iconexclamation);
     Exit;
    end;

    Taula:=Dmconta.Diario;
    SALDOS:=Dmconta.saldos;

    direc:=unitat+'\facwin\'+emp_act+'\'+inttostr(strtoint(any_act)+1);
    Diario.Tablename:=direc+'\diario.db';
    TaulaCta.Tablename:=direc+'\subcta.db';

    if (missatge(caption+' Empresa '+emp_act+' '+Ms(216)+' '+any_act+' ?',Ms(105),application,mb_yesno +mb_iconquestion)=6) then
    begin
     if missatge(caption+' '+Edit2.Text+' ?',Ms(105),application,mb_yesno +mb_iconquestion)<>6 then
     Exit;
         if not fileexists(direc+'\subcta.db') then
         begin
	 Missatge(Ms(216)+' '+inttostr(strtoint(any_act)+1)+' '+Ms(156)+' o '+Ms(82),Ms(105), Application, mb_ok+mb_iconexclamation);
         Exit;
         end;
      	    Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[]);
	    I:=0;
       		    {comprova que no hi hagi res penden de contab.}
           while (I<=3) and not(hay_dato) do
           begin
	   Bases.Querycli.sql.clear;
             case I of
                0: begin
		   Bases.Querycli.sql.add('SELECT ALB_CLAVE,ALB_FEC,ALB_PTS FROM Facmc.DB');
        	   Bases.Querycli.sql.add('WHERE ALB_CONT="" and ALB_CLAVE<>""');
                   end;
	     1,2: begin
                      if I=1 then
		      Bases.Querycli.sql.add('SELECT ALB_CLAVE,ALB_FEC,ALB_PTS FROM ":FACEMP:FACREC.db"')
                      else
                      Bases.Querycli.sql.add('SELECT ALB_CLAVE,ALB_FEC,ALB_PTS  FROM ":FACEMP:FACREM.db"');
        	    Bases.Querycli.sql.add('WHERE ALB_ANYT<='+any_act+' AND ALB_CTA<>"" AND ALB_CONT=""');
                    end;
	        3: begin
                   Bases.Querycli.sql.add('SELECT ALB_CLAVE,ALB_FEC,ALB_PTS FROM Faccabc.DB');
        	   Bases.Querycli.sql.add('WHERE ALB_CONT="" and ALB_CLAVE<>""');
                   end;
                end;
             Bases.Querycli.open;
                 if not Bases.Querycli.eof then
	         hay_dato:=True
                 else
                 INC(I);
           end;

              if hay_dato then 		{datos pendientes de contab.}
              begin
                 case I of
                 0: dbgrid1.columns[0].title.caption:=Ms(407)+Ms(396);  //Recibidas
                 1: dbgrid1.columns[0].title.caption:=Ms(412);  //Cobros
                 2: dbgrid1.columns[0].title.caption:=Ms(43);  //Pagos
                 3: dbgrid1.columns[0].title.caption:=Ms(407)+Ms(395);  //Emitidas
                 end;
                      dbgrid1.columns[1].title.caption:=Ms(197);
                      dbgrid1.visible:=True;
		 Missatge(Ms(56),Ms(105), Application, mb_ok+mb_iconexclamation);
                 Exit;
              end;
	        Animate1.active:=true;
                BarraHint.Panels[0].Text:=Ms(213);
                repaint;
	      		RecalSaldo(Dmconta.Saldos,Dmconta.DIARIO);
               	serie:='A';    	{Apunte de Regularización}
	        mes:=inttostr(strtoint(copy(EditDate1.Text,4,2)));
                      	BarraHint.Panels[0].Text:=Ms(70);
	                repaint;
                 TaulaCta.open;

                 for I:=1 to 2 do
                 begin
                 num_lin:=1;
	                    if I=2 then
	        	    serie:='B';
                 CreaQuery;
                    while not Bases.queryCli.Eof do
                    begin
		     if (Bases.queryCli.fieldbyname('LIN_SAL').asFloat<>0) then
			if (copy(Bases.queryCli.fieldbyname('G_COD').asString,1,1)='6')
			    or (copy(Bases.queryCli.fieldbyname('G_COD').asString,1,1)='7') then
                        Graba(mes,Ms(70),0,10,Bases.queryCli.fieldbyname('LIN_dEB').asfloat,Bases.queryCli.fieldbyname('LIN_HAB').asfloat);
                    Bases.queryCli.Next;
                    end;
                       Graba(mes,Ms(70),3,10,0,0);
                 end;  {for}

		Diario.open;
		     	serie:='A';  	{Apunte de Cierre}
                      	BarraHint.Panels[0].Text:=Ms(74);
	                repaint;
                 for I:=1 to 2 do
                 begin
	                SALDOS.close;
		        SALDOS.Tablename:=path_treball+'\saldos.db';
                        SALDOS.open;
                 num_lin:=1;
	         mes:=inttostr(strtoint(copy(EditDate1.Text,4,2)));
	                    if I=2 then
	        	    serie:='B';
	         CreaQuery;
                    while not Bases.queryCli.Eof do
                    begin
		     if (Bases.queryCli.fieldbyname('LIN_SAL').asFloat<>0)
			and (copy(Bases.queryCli.fieldbyname('G_COD').asString,1,1)<>'6')
			and (copy(Bases.queryCli.fieldbyname('G_COD').asString,1,1)<>'7') then
                        begin
		          if (copy(Bases.queryCli.fieldbyname('G_COD').asString,1,3)<>'129') then
                      	  Graba(mes,Ms(74),2,11,Bases.queryCli.fieldbyname('LIN_dEB').asfloat,Bases.queryCli.fieldbyname('LIN_HAB').asfloat)
                          else   {129}
                             begin
				 if Taula.Locate('LIN_TIP'+';'+'LIN_SER'+';'+'LIN_CTA',vararrayof(['10,',serie,bases.QueryCli.fieldbyname('g_cod').asstring]),[]) then
                	         Graba(mes,Ms(74),2,11,Bases.queryCli.fieldbyname('LIN_dEB').asfloat-Taula.fieldbyname('LIN_DEB').asfloat,Bases.queryCli.fieldbyname('LIN_HAB').asfloat-Taula.fieldbyname('LIN_HAB').asfloat)
        	                 else
	                      	  Graba(mes,Ms(74),2,11,Bases.queryCli.fieldbyname('LIN_dEB').asfloat,Bases.queryCli.fieldbyname('LIN_HAB').asfloat)
                             end;
                        end;
                    Bases.queryCli.Next;
                    end;
                       Graba(mes,Ms(74),3,11,0,0);
		        SALDOS.close;         {Apunte De Apertura}
		        SALDOS.Tablename:=direc+'\saldos.db';
                        SALDOS.OPEN;
                        TaulaCta.close;
			TaulaCta.Tablename:=direc+'\subcta.db';
                        TaulaCta.open;

                        Taula.Locate('Lin_clave',Serie + Trim(Inttostr(num_alb)),[]);
		       	num_lin:=1;
                          mes:='1';

                          {Apunt Apertura Any nou}
	      Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,inttostr(strtoint(any_act)+1)]),[]);
		 num_ape:=Bases.empresa.Fieldbyname('G_APU'+serie).asInteger+1;
                 fecApe:= Bases.Empresa.fieldbyname('G_FEI').asstring;
              Bases.Empresa.Edit;
              Bases.Empresa.Fieldbyname('G_APU'+serie).asInteger:=num_ape;
              Bases.Empresa.Post;

                       while not (Taula.Eof) and (Taula.fieldbyname('LIN_CLAVE').asstring=Serie + Trim(Inttostr(num_alb))) do
                       begin
		        DIARIO.append;
			DIARIO.FieldByName('LIN_CTA').AsString :=Taula.fieldbyname('LIN_CTA').asString;
		        diario.FieldByName('LIN_HAB').AsString := Taula.fieldbyname('LIN_deb').asString;
		        diario.FieldByName('LIN_DEB').AsString := Taula.fieldbyname('LIN_hab').asString;
			diario.fieldByName('LIN_DOC').AsInteger := num_ape;
			diario.FieldByName('lin_fec').AsString := FecApe;
			diario.FieldByName('LIN_SER').AsString := serie;
			diario.FieldByName('LIN_CLAVE').AsString :=Serie + Trim(Inttostr(num_ape));
			diario.FieldByName('LIN_DES').AsString := Ms(97);
			diario.FieldByName('LIN_GRU').AsString :=mes;
			diario.FieldByName('LIN_TIP').AsInteger := 9;
			diario.FieldByName('LIN_NUM').AsInteger := num_lin;
                        diario.post;
			    INC(num_lin);
		       SaldoCta(diario,1);
                         Taula.Next;
		       end;
		end;  {for}
	 Animate1.Active:=false;
                      { G_ASIB = Ejercicio Cerrado }
	              Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[]);
		      Bases.Empresa.Edit;
		      bases.Empresa.Fieldbyname('G_ASIB').asString:=copy(datetostr(date),7,10);
		      Bases.Empresa.Post;
 	 Frm_general.label1.caption:=Ms(116)+' '+Ms(222)+' '+any_act;
	 Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconexclamation);
    	end;
      end;
    end;
close;
end;


procedure TFrmCanviaSub.CreaQuery;
begin
     tot_deb:=0;
     tot_hab:=0;
     Bases.Querycli.sql.clear;
     Bases.Querycli.sql.add('SELECT * FROM saldos WHERE G_SERIE="'+serie+'"');
     Bases.Querycli.sql.add('ORDER BY G_COD,LIN_DEB');
     Bases.Querycli.open;
    Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[]);
       num_alb:=Bases.empresa.Fieldbyname('G_APU'+serie).asInteger+1;
     Bases.Empresa.Edit;
     bases.Empresa.Fieldbyname('G_APU'+serie).asInteger:=num_alb;
     Bases.Empresa.Post;
end;


procedure TFrmCanviaSub.Graba(mes,texto:string;tipo,btip:Integer;debe,haber:real);
var
hay_cta:boolean;
begin
hay_cta :=False;

if tipo=3 then
begin		{Busca si ya existe la 129}

 if not Dgeneral.cuenta.Locate('G_COD','129',[loPartialKey])
     or (copy(Dgeneral.cuenta.fields[0].asstring,1,3)<>'129') then
 begin
 Dgeneral.cuenta.append;
 Dgeneral.cuenta.fields[0].asstring:='129000000';
 Dgeneral.cuenta.fields[1].asstring:='PERDIDAS Y GANANCIAS';
 Dgeneral.cuenta.post;
 end
 else
 hay_cta:=Taula.Locate('LIN_CLAVE'+';'+'LIN_CTA',vararrayof([serie+ Trim(Inttostr(num_alb)),Dgeneral.cuenta.fields[0].asstring]),[]);
   if not hay_cta then
   begin
   Taula.append;
   Taula.FieldByName('LIN_CTA').AsString :=Dgeneral.cuenta.fields[0].asstring;
   end
   else
   Taula.edit;

	if Taula.FieldByName('LIN_DEB').Asfloat<>0 then        //ja té saldo
        begin
        tot_deb:=tot_deb-Taula.FieldByName('LIN_DEB').Asfloat;
          Taula.FieldByName('LIN_DEB').Asfloat:=0;
        end;

	if Taula.FieldByName('LIN_HAB').Asfloat<>0 then        //ja té saldo
        begin
        tot_hab:=tot_hab-Taula.FieldByName('LIN_HAB').Asfloat;
          Taula.FieldByName('LIN_HAB').Asfloat:=0;
        end;

     if tot_deb-tot_hab<0 then
     Taula.FieldByName('LIN_DEB').Asfloat:=Taula.FieldByName('LIN_DEB').Asfloat+(tot_hab-tot_deb)
     else
     Taula.FieldByName('LIN_HAB').Asfloat:=Taula.FieldByName('LIN_HAB').Asfloat+(tot_deb-tot_hab);
end
else		{Tipo<>3}
begin
Taula.append;
Taula.FieldByName('LIN_CTA').AsString :=Bases.Querycli.fieldbyname('G_COD').asString;

  if (debe<0) and (haber=0) or (haber<0) and (debe=0) then
   begin
     if (debe<0) and (haber=0) then
      Taula.FieldByName('LIN_HAB').AsFloat:= debe
     else
     Taula.FieldByName('LIN_DEB').AsFloat:= haber;
   end
   else
    begin
      if (debe-haber<0) then
      Taula.FieldByName('LIN_DEB').Asfloat:=(debe-haber)*-1
      else
      Taula.FieldByName('LIN_HAB').Asfloat:=debe-haber;
    end;
end;
Taula.FieldByName('LIN_DOC').AsInteger := num_alb;
Taula.FieldByName('lin_fec').AsString := editDate1.Text;
Taula.FieldByName('LIN_SER').AsString := serie;
Taula.FieldByName('LIN_CLAVE').AsString :=Serie + Trim(Inttostr(num_alb));
Taula.FieldByName('LIN_DES').AsString := texto;
Taula.FieldByName('LIN_GRU').AsString :=mes;
Taula.FieldByName('LIN_TIP').AsInteger := btip;
    if not hay_cta then
    begin
	Taula.FieldByName('LIN_NUM').AsInteger := num_lin;
    INC(num_lin);
    end;

Taula.FieldByName('LIN_DEB').asstring:=FloattostrF(Taula.FieldByName('LIN_DEB').asFloat,ffFixed,12,totDec);
Taula.FieldByName('LIN_HAB').asstring:=FloattostrF(Taula.FieldByName('LIN_HAB').asFloat,ffFixed,12,totDec);
Taula.Post;

    tot_deb:=tot_deb+Taula.FieldByName('LIN_DEB').asfloat;
    tot_hab:=tot_hab+Taula.FieldByName('LIN_HAB').asfloat;

 SaldoCta(Taula,1);
end;



procedure TFrmCanviaSub.SaldoCta(Table:Ttable;tips:Integer);
var
n,l:integer;
nom_camp:String;
debe,haber:real;
begin
 if not SALDOS.locate('G_Clave',serie+Table.fieldbyname('LIN_CTA').asstring,[]) then
 begin         		  { Saldos }
 SALDOS.append;
 SALDOS.fieldbyname('G_COD').asString:=Table.fieldbyname('LIN_CTA').asstring;
 SALDOS.fieldbyname('G_SERIE').asstring:=serie;
 SALDOS.fieldbyname('G_CLAVE').asstring:=serie+Table.fieldbyname('LIN_CTA').asstring;

  	if not TaulaCta.locate('G_COD',Table.fieldbyname('LIN_CTA').asstring,[]) then
	begin 		 { Subcuenta }
	  TaulaCta.Append;
	  TaulaCta.fieldbyname('G_COD').asString:=Table.fieldbyname('LIN_CTA').asstring;
             if Dgeneral.cuenta.locate('G_COD',Table.fieldbyname('LIN_CTA').asstring,[]) then
	     begin
        	for l:=1 to TaulaCta.FieldCount-1 do
	        begin
		  nom_camp:= TaulaCta.Fields[l].FieldName;
	        TaulaCta.fieldbyname(nom_camp).asString:=Dgeneral.cuenta.fieldbyname(nom_camp).asstring;
        	end;
             end;
        TaulaCta.post;
        end;
 end
 else
 SALDOS.Edit;

      if tipo=1 then            { + menos}
      begin
      SALDOS.fieldbyname('LIN_DEB'+mes).asString:=FloattostrF((SALDOS.fieldbyname('LIN_DEB'+mes).asFloat+Table.fieldbyname('LIN_DEB').Asfloat),ffFixed,12,totDec);
      SALDOS.fieldbyname('LIN_HAB'+mes).asString:=FloattostrF((SALDOS.fieldbyname('LIN_HAB'+mes).asFloat+Table.fieldbyname('LIN_HAB').Asfloat),ffFixed,12,totDec);
      end
      else                      { - menos}
      begin
      SALDOS.fieldbyname('LIN_DEB'+mes).asString:=FloattostrF((SALDOS.fieldbyname('LIN_DEB'+mes).asFloat-Table.fieldbyname('LIN_DEB').Asfloat),ffFixed,12,totDec);
      SALDOS.fieldbyname('LIN_HAB'+mes).asString:=FloattostrF((SALDOS.fieldbyname('LIN_HAB'+mes).asFloat-Table.fieldbyname('LIN_HAB').Asfloat),ffFixed,12,totDec);
      end;
          SALDOS.Post;
try                //Recalcula
debe:=0;
haber:=0;
  SALDOS.edit;
         for n:=1 to 12 do
        begin
        debe:=debe+SALDOS.fieldbyname('LIN_DEB'+inttostr(n)).asFloat;
        haber:=haber+SALDOS.fieldbyname('LIN_HAB'+inttostr(n)).asFloat;
        end;
   SALDOS.fieldbyname('LIN_DEB').asString:=FloatToStrF(debe,ffFixed,10,totDec);
   SALDOS.fieldbyname('LIN_HAB').asString:=FloatToStrF(haber,ffFixed,10,totDec);
   SALDOS.fieldbyname('LIN_SAL').asString:=FloatToStrF((debe-haber),ffFixed,10,totDec);
  SALDOS.Post;
except
end;
end;



procedure TFrmCanviaSub.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 btnbuscar.SearchBtnClick(Self);
	if (Ord(key) = 40)  then
      	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38)  then
      	perform(wm_nextdlgctl,1,0);
end;


procedure TFrmCanviaSub.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
begin
perform(wm_nextdlgctl,0, 0);
key:= #0;
end;
if (key = #27) then
  close;
end;


procedure TFrmCanviaSub.SalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmCanviaSub.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DMConta);
CierraData(DmAlbaran);
CierraData(DmCompras);
end;


procedure TFrmCanviaSub.FormActivate(Sender: TObject);
begin
        {Se situa en la empresa por si acaso }
 Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[]);
    EditDate1.text:=Bases.Empresa.fieldbyname('G_FEF').asstring;

    Label6.Caption := Ms(197)+' '+Ms(393);
    Label7.Caption := Ms(273);
    Label5.Caption := 'a la ' +Ms(380);
    Label3.Caption :=MS(417);


	BtnBuscar.Camps.Clear;
	BtnBuscar.Datasource:= DGeneral.DataCuenta;
	BtnBuscar.Camps.Add('+0 '+Ms(0));
   	BtnBuscar.Camps.Add('+1 '+Ms(36));
   	BtnBuscar.Camps.Add('+2 '+Ms(2));
	BtnBuscar.Field :=DGeneral.Cuenta.Fields[1];

    Label1.caption:=Ms(374);

    case tipo of
    0:begin
      caption:=Ms(422);
      panel1.visible:=True;
      BtnBuscar.visible:=True;
	Label1.Caption :=Ms(423);
       HelpContext:=914;
      end;
    1:begin
      caption:=Ms(5);
      panel4.visible:=True;
      EditDate1.setfocus;
	Label1.caption:=Ms(46);
       end;
    2:caption:=Ms(55);
end;
end;


procedure TFrmCanviaSub.FormCreate(Sender: TObject);
begin
AbreData( TDMconta,DMConta);
AbreData( TDMalbaran,DMAlbaran);
AbreData( TDMcompras,DMCompras);
end;

procedure TFrmCanviaSub.DBCentro1KeyPress(Sender: TObject; var Key: Char);
begin
// Suprimir con tecla Espacio
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=Null;
 key:=#0;
end;

end.
