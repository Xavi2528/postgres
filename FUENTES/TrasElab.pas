
unit TrasElab;

interface

uses
  Windows, Messages, SysUtils, Classes, buscar1, Buttons, StdCtrls,
  Mask, DBCtrls, Controls, ExtCtrls, Forms, DBTables, DB, Editdate, Grids,
  DBGrids,Variants;

  
type
  TFrmTrasElab = class(TForm)
    Panel2: TPanel;
    Label6: TLabel;
    Label7: TLabel;
    Label40: TLabel;
    Panel3: TPanel;
    BtnSalir: TSpeedButton;
    btnBuscar1: Tbuscar1;
    Label1: TLabel;
    EditDate1: TEditDate;
    EditDate2: TEditDate;
    Label2: TLabel;
    BtnOk: TSpeedButton;
    Label3: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnOkClick(Sender: TObject);
  private
    { Private declarations }
    Taula1,Tlineas:TTable;
    TarIli:boolean;
  public
    { Public declarations }
  end;

var
  FrmTrasElab: TFrmTrasElab;

implementation

uses Idiomas,Utils,DmGeneral, DmAlbara, DataBases;

{$R *.DFM}


procedure TFrmTrasElab.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
  if (key = #27) then
  close;
end;


procedure TFrmTrasElab.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmTrasElab.FormCreate(Sender: TObject);
begin
Tlineas:=Dmalbaran.Elabora;

 BtnBuscar1.Datasource:= Dmalbaran.DataElabcab;
 BtnBuscar1.Camps.Add('+0 '+Ms(0));
 BtnBuscar1.Camps.Add('+2 '+Ms(34));
 BtnBuscar1.Field := Dmalbaran.Elabcab.Fields[2];
 caption:=Ms(199);
 label40.caption:=Ms(172);
 label2.caption:=Ms(197);
 label3.caption:='';
    editDate1.text:=DateToStr(date);
    editDate2.text:=DateToStr(date);

    {Tarifa Especial Ilimitada o Normal }
Bases.Gserie.First;
TarIli:=Bases.Gserie.FieldByName('G_TAR').asboolean;
end;


procedure TFrmTrasElab.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnbuscar1.SearchBtnClick(Self);
end;



procedure TFrmTrasElab.BtnOkClick(Sender: TObject);
var
VIAJE,tarAnt,art_alb,blan,cli_tar,serie,num:string;
L,num_lin,num_alb:Integer;
grabat,hay_lin,req,IncCli,hay_dtot,hay_dtog:boolean;
cli_dto,calcul:real;
begin
   if missatge(caption+' '+Ms(172)+' '+Editdate1.text+' al '+EditDate2.Text+'?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
   begin
       if  missatge(caption+' '+Ms(322),Ms(105),application,mb_yesno +mb_iconquestion)=6 then
       begin
	    Bases.queryCli.sql.clear;
	    Bases.QueryCli.sql.add('SELECT * FROM ELABCAB');
            Bases.QueryCli.sql.add('WHERE (ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(EditDate1.text))+'")');
	    Bases.QueryCli.sql.add(' AND (ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(EditDate2.text))+'")');
	    Bases.QueryCli.sql.add('AND (ALB_TALB="")');
            Bases.QueryCli.sql.add('ORDER BY ALB_FEC');
            Bases.QueryCli.Open;
               if Bases.QueryCli.Eof then
     	       begin
	        Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconHand);
                Exit;
	       end;

	   while not(Bases.QueryCli.EOF) do
	   begin	         { Fecha, Serie de los Albaranes }
             num:= Bases.QueryCli.fieldbyname('LIN_DOC').asString;
	     grabat:=False;
             Taula1:=dGeneral.ARTICULO;

           DmAlbaran.ALBPLAN.locate('LIN_DOC',Bases.QueryCli.fieldbyname('ALB_PLAN').asString,[]);
 	               { Crea los Albaranes, cada línea un albarán }
        	  Tlineas.locate( 'LIN_DOC', num,[]);
	        while not(Tlineas.EOF) and (Tlineas.fieldbyname('LIN_DOC').asstring=num) do
	        begin
                     Dmalbaran.MaxIvas.clear;
	             Num_lin:=1;
        	     hay_lin:=False;

                   for L:=1 to 36 do
	             if Tlineas.FieldByName('LIN_C'+Inttostr(l)).asfloat<>0 then
                     hay_lin:=True;

                   if hay_lin then  	         { Cabecera Albarán }
                   begin
	             serie:=Tlineas.fieldbyname('LIN_SERIE').asString;
	             viaje:=Tlineas.fieldbyname('LIN_VIA').asString;

                   Dgeneral.CLIENTES.Locate('CLI_COD',Tlineas.fieldbyname('LIN_CLI').asstring ,[]);

                   cli_tar := dGeneral.CLIENTES.FieldByName('CLI_tar').asstring;
		   cli_dto := dGeneral.CLIENTES.FieldByName('CLI_dto').asfloat;
		   blan:=dGeneral.CLIENTES.FieldByName('cli_Blan').AsString;
		   hay_dtot := dGeneral.CLIENTES.FieldByName('CLI_DTOT').asBoolean;
		   hay_dtog := dGeneral.CLIENTES.FieldByName('CLI_DTOG').asBoolean;
		   Req := dGeneral.CLIENTES.FieldByName('CLI_REQ').asboolean;
		   IncCli := dGeneral.CLIENTES.FieldByName('CLI_INC').asboolean;

		       if (cli_tar='11')  and  not (TarIli) then
		       cli_tar := 'E'+dGeneral.CLIENTES.FieldByName('CLI_COD').asstring;

                   tarAnt:=cli_tar;

                      { Número de Albarán }
                   Bases.Gserie.locate( 'G_cod', serie,[]);
			  num_alb:=Bases.Gserie.Fieldbyname('G_ALB').asInteger+1;
		     Label3.Caption:=Ms(198)+' : '+serie+inttostr(num_alb);
		     Repaint;
		     Bases.Gserie.Edit;
	                if DmAlbaran.ALBCAB.locate( 'ALB_CLAVE', Serie+inttostr(num_alb),[]) then
        	        begin
	               	Missatge(' Serie '+Serie+' '+Ms(288)+' '+inttostr(num_alb)+Ms(331),Ms(332),Application, mb_ok+mb_iconHand);
		        abort;
    	        	end;
		    Bases.Gserie.Fieldbyname('G_alb').asInteger:=num_alb;
		    Bases.Gserie.Post;
         	       {Graba la Cabecera}
                       grabat:=True;
          	 DmAlbaran.ALBCAB.append;
	  	 DmAlbaran.ALBCAB.Fieldbyname('ALB_NUM').assTring:=inttostr(num_alb);
   	         DmAlbaran.ALBCAB.Fieldbyname('ALB_CLAVE').assTring:=Serie+inttostr(num_alb);
                 DmAlbaran.ALBCAB.Fieldbyname('ALB_CLI').assTring:=Tlineas.fieldbyname('LIN_CLI').asstring;
                 DmAlbaran.ALBCAB.FieldByName('ALB_TIP').AsBoolean := IncCli;
                 DmAlbaran.ALBCAB.FieldByName('ALB_BLAN').AsString := blan;
	    	 DmAlbaran.ALBCAB.Fieldbyname('ALB_ABO').asString:=Bases.QueryCli.fieldbyname('ALB_FEC').asString;
        	 DmAlbaran.ALBCAB.FieldByName('ALB_DTO').asfloat:=cli_dto;
        	 DmAlbaran.ALBCAB.Fieldbyname('ALB_FEC').assTring:=Bases.QueryCli.fieldbyname('ALB_FEC').asString;
	   	 DmAlbaran.ALBCAB.Fieldbyname('ALB_VIA').assTring:=viaje;
           	 DmAlbaran.ALBCAB.Fieldbyname('ALB_SERIE').assTring:=serie;
		 DmAlbaran.ALBCAB.Fieldbyname('ALB_RUTA').assTring:=dGeneral.CLIENTES.FieldByName('CLI_RUT').asstring;
                 DmAlbaran.ALBCAB.FieldByName('ALB_VEH').AssTring:= dGeneral.CLIENTES.FieldByName('CLI_VEH').asstring;
                 DmAlbaran.ALBCAB.FieldByName('ALB_COM').AssTring:= dGeneral.CLIENTES.FieldByName('CLI_REP').asstring;
		 DmAlbaran.ALBCAB.FieldByName('ALB_REP').AssTring:= dGeneral.CLIENTES.FieldByName('CLI_REPR').asstring;
                 DmAlbaran.ALBCAB.FieldByName('ALB_PAGO').AssTring:= dGeneral.CLIENTES.FieldByName('CLI_FOR').asstring;

                 DmAlbaran.ALBCAB.Post;
		       {Lineas albarán}
                   for L:=1 to 36 do
                   begin
      	              if Tlineas.FieldByName('LIN_C'+Inttostr(l)).asfloat<>0 then
                      begin
                      DmAlbaran.ALBLIN.append;
                      DmAlbaran.ALBLIN.FieldByName('LIN_DOC').AsString := inttostr(num_alb);
                      DmAlbaran.ALBLIN.FieldByName('LIN_SERIE').AsString := serie;
	              DmAlbaran.ALBLIN.FieldByName('LIN_CLAVE').AsString := Serie+inttostr(num_alb);;
	    	      DmAlbaran.ALBLIN.FieldByName('LIN_VIA').AsString :=viaje;
    	              DmAlbaran.ALBLIN.FieldByName('LIN_NUM').AsInteger := num_lin;
		      DmAlbaran.ALBLIN.FieldByName('LIN_FEC').AsString :=Bases.QueryCli.fieldbyname('ALB_FEC').asString;
		      DmAlbaran.ALBLIN.FieldByName('LIN_CLI').AsString :=Tlineas.FieldByName('LIN_CLI').asstring;
                      DmAlbaran.ALBLIN.FieldByName('LIN_CAN').AsString :=Tlineas.FieldByName('LIN_C'+Inttostr(l)).asstring;
	                           { Busca l'article }
	             Taula1.Locate('ART_COD',DmAlbaran.ALBPLAN.Fieldbyname('ALB_A'+Inttostr(l)).asstring,[]);
		           art_alb:=Taula1.fieldbyname('ART_COD').asstring;
                      DmAlbaran.ALBLIN.FieldByName('LIN_ART').AsString :=art_alb;
            	      DmAlbaran.ALBLIN.FieldByName('LIN_DES').AsString :=Taula1.fieldbyname('ART_DES').asstring;
                      DmAlbaran.ALBLIN.FieldByName('LIN_ARTP').AsString := Taula1.fieldbyname('art_codp').asstring;
                      DmAlbaran.ALBLIN.Fieldbyname('LIN_GRU1').Asstring:=Taula1.Fieldbyname('ART_PROD').Asstring;
		      DmAlbaran.ALBLIN.Fieldbyname('lin_ALM').Asstring:=Taula1.Fieldbyname('ART_ALM').Asstring;
		      DmAlbaran.ALBLIN.FieldByName('LIN_ST').AsBoolean:=False;
                      DmAlbaran.ALBLIN.Fieldbyname('LIN_RUT').Asstring:=DmAlbaran.ALBCAB.FieldByName('ALB_RUTA').AsString;
                      DmAlbaran.ALBLIN.Fieldbyname('LIN_ABO').Asstring:=DmAlbaran.ALBCAB.FieldByName('ALB_ABO').AsString;
	              DmAlbaran.ALBLIN.FieldByName('LIN_VEH').AssTring:=DmAlbaran.ALBCAB.FieldByName('ALB_VEH').AssTring;

                     if (TarIli) and (tarAnt='11') then  { Tarifa ilimitada }
                     begin
	             Taula1:=dgeneral.ARTESP;
                       if not Taula1.locate('ART_CLI'+';'+'ART_COD',vararrayof([Tlineas.fieldbyname('LIN_CLI').asstring,art_alb]),[]) then
                       begin
		       Taula1:=dGeneral.ARTICULO;
        	       Taula1.Locate('ART_COD',art_alb,[]);
                       end;
			   cli_tar:='1';
                     end;
                  	   if not IncCli then
    	    		   DmAlbaran.ALBLIN.FieldByName('LIN_PRE').AsString :=Taula1.Fieldbyname('PV'+cli_tar+'S').asstring
	        	   else
 		    	   DmAlbaran.ALBLIN.FieldByName('LIN_PRE').AsString :=Taula1.Fieldbyname('PV'+cli_tar).asstring;

	                     DmAlbaran.ALBLIN.FieldByName('LIN_DTO').AsString :='0';
                     if hay_dtot then
                     DmAlbaran.ALBLIN.FieldByName('LIN_DTO').AsString :=Taula1.FieldByname('DTO'+cli_tar).asstring;


                   if (TarIli) and (tarAnt='11')  then	 { deja el archivo de artículos }
                   begin
                   cli_tar:='11';
                   Taula1:=dGeneral.ARTICULO;
                   Taula1.Locate('ART_COD',art_alb,[]);
                   end;


		     if (hay_dtog) and (dGeneral.CliGru.locate('G_Gru'+';'+'G_Cli',vararrayof([Taula1.FieldByname('ART_GRU').asstring,dGeneral.clientes.fieldbyname('cli_cod').asstring]),[]))
		   	and (dGeneral.Cligru.FieldByname('G_dto').Asstring<>'') then
		     DmAlbaran.ALBLIN.FieldByName('LIN_DTO').AsInteger :=  DmAlbaran.ALBLIN.FieldByName('LIN_DTO').AsInteger+dGeneral.Cligru.FieldByname('G_dto').AsInteger;

	        	        { Iva del Artículo }
	    	     DmAlbaran.ALBLIN.FieldByName('LIN_IVA').AsString := '0';
                    If (Bases.Gserie.fieldbyname('G_Iva').asBoolean) then
            	    begin
        	    Bases.TIVA.Locate('g_COD',Taula1.FieldByName('art_iva').asinteger,[]);
    	   	    DmAlbaran.ALBlin.FieldByName('LIN_IVA').AsString := Bases.TIVA.FieldByName('tpci').asstring;
	            end;
        	         calcul :=(DmAlbaran.ALBLIN.FieldByName('LIN_PRE').AsFloat)*(DmAlbaran.ALBLIN.FieldByName('LIN_CAN').Asfloat);
	        	 calcul := calcul - (calcul * (DmAlbaran.ALBLIN.FieldByName('LIN_DTO').AsFloat)/100);
                      DmAlbaran.ALBLIN.FieldByName('LIN_IMP').AsString:= FormatNum(7,Floattostr(calcul),totDec,12);
                      DmAlbaran.ALBLIN.FieldByName('LIN_ST').AsBoolean:=Taula1.fieldbyname('art_std').asBoolean;
                      DmAlbaran.ALBLIN.FieldByName('LIN_TEX').AsString :=blan;
                      DmAlbaran.ALBLIN.Post;
                          INC(num_lin);
                      Dmalbaran.calcularTotal(DmAlbaran.ALBLIN);
                      end;
                    end;      {lineass For}
                  Dmalbaran.GrabarCabecera(cli_dto,DmAlbaran.ALBCAB,IncCli,Req);
                 end;      {hay_lin}
		   Tlineas.next;
               end;
	           if grabat then
        	   begin
	           DmAlbaran.ElabCab.locate('LIN_DOC',Bases.QueryCli.fieldbyname('LIN_DOC').asString,[]);
                   DmAlbaran.ElabCab.Edit;
                   DmAlbaran.ElabCab.fieldbyname('ALB_TALB').asstring:='S';
                   DmAlbaran.ElabCab.Post;
        	   end;
             Bases.QueryCli.next;
          end; 				 {QueryCli}
      Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconexclamation);
      end;
   end;
end;



end.
