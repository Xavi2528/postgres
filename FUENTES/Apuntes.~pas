unit Apuntes;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,  DBGrids, DBCGrids, IniFiles, Utils,
  Editdate, Menus,  buscar1, EditGrid, Dbnum,
  EditConta, Parser10,Variants,Printers;

type
  TFrmApuntes = class(TForm)
    BtnSalir: TSpeedButton;
    BtnAnular: TSpeedButton;
    Panel1: TPanel;
    Panel2: TPanel;
    Panel4: TPanel;
    Image1: TImage;
    BtnHelp: TSpeedButton;
    BtnOk: TSpeedButton;
    Panel3: TPanel;
    Label1: TLabel;
    DbEdit1: TEditDate;
    Label2: TLabel;
    Label11: TLabel;
    Edit1: TEdit;
    Gridlin: TEditGrid;
    Panel8: TPanel;
    Label17: TLabel;
    Edit3: TEdit;
    Label6: TLabel;
    DbTipo: TDBLookupComboBox;
    Bevel1: TBevel;
    Lb_total: TLabel;
    Label5: TLabel;
    Panel6: TPanel;
    BtnInsert: TSpeedButton;
    BtnAnulaLin: TSpeedButton;
    BtnSaldo: TSpeedButton;
    btnBuscar: Tbuscar1;
    Panel5: TPanel;
    Label7: TLabel;
    Label8: TLabel;
    Label9: TLabel;
    ComboIva: TDBLookupComboBox;
    Edit6: TEdit;
    Label10: TLabel;
    Edit7: TEdit;
    Edit8: TEdit;
    Parser1: TParser;
    Label12: TLabel;
    DBText1: TDBText;
    Label4: TLabel;
    Panel7: TPanel;
    Label13: TLabel;
    DBSerFac: TDBLookupComboBox;
    MainMenu1: TMainMenu;
    DBGrid1: TDBGrid;
    Label14: TLabel;
    Label15: TLabel;
    Label16: TLabel;
    Label18: TLabel;
    Label19: TLabel;
    Label20: TLabel;
    Label21: TLabel;
    BtnNueva: TSpeedButton;
    BtnImp: TSpeedButton;
    Label22: TLabel;
    Label23: TLabel;
    Label24: TLabel;
    BtnCop: TSpeedButton;
    Panel10: TPanel;
    EditConta1: TEditConta;
    Label25: TLabel;
    Panel9: TPanel;
    Label3: TLabel;
    DBedit3: TEdit;
    Edit9: TEdit;
    BtnBuscar1: Tbuscar1;
    BtnBanc: TSpeedButton;

    procedure MostrarLinAlbara(num,Nserie:string;partida:boolean);
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure GridLinEnter(Sender: TObject);
    procedure GridLinKeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DBedit3Enter(Sender: TObject);
    procedure DBedit3Exit(Sender: TObject);
    procedure GridLinKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Edit1Enter(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure dbedit1Exit(Sender: TObject);
    procedure Edit1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBEdit1Error(Sender: TObject);
    procedure BtnHelpClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnAnulaLinClick(Sender: TObject);
    procedure BtnInsertClick(Sender: TObject);
    procedure GridlinGetCellAlignment(Sender: TObject; ARow, ACol: Integer;
      var HorAlignment: TAlignment; var VerAlignment: TVerticalAlignment);
    procedure GridlinGetCellColor(Sender: TObject; ARow, Acol: Integer;
      AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
    procedure GridlinBeforeEdit(Sender: TObject; col, row: Integer);
    procedure GridlinAfterEdit(Sender: TObject; col, row: Integer);
    procedure GridlinSelectCell(Sender: TObject; ACol, ARow: Integer;
      var CanSelect: Boolean);
    procedure btnBuscarClick(Sender: TObject);
    procedure BtnOkClick(Sender: TObject);
    procedure BtnSaldoClick(Sender: TObject);
    procedure DbTipoKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure ComboIvaExit(Sender: TObject);
    procedure Panel5Enter(Sender: TObject);
    procedure Panel5Exit(Sender: TObject);
    procedure Parser1ParserError(Sender: TObject; E: Exception);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure DBedit3KeyPress(Sender: TObject; var Key: Char);
    procedure Edit6KeyPress(Sender: TObject; var Key: Char);
    procedure BtnNuevaClick(Sender: TObject);
    procedure DbTipoExit(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
    procedure BtnCopClick(Sender: TObject);
    procedure EditConta1Exit(Sender: TObject);
    procedure EditConta1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnBancClick(Sender: TObject);
    private
    { Private declarations }
    saldo:real;
    art_ant:string;
    buttong,act_Row:Integer;
    mostra,Ini_editar,cap_correcte,Ctrl,Grab_Mayor: boolean;
    Inter:Boolean;
    hay_mayor,buscar1,lock,tancant:boolean;
    DSource: TDatasource;
    NomDSource: TDatasource;
    Taula1,Taula,Taulac,TaulaP: TTable;
    procedure Grabar;
    function GrabarLinies:boolean;
    procedure GrabaRec(Clave,Anyc:string);
    procedure GrabaDiari(Q:Tquery;mensa:String);
    procedure SourceCapcalera;
    procedure CalcularTotal;
    procedure BusquedaArt;
    procedure CapcaleraCorrecte;
    procedure Inicializar;
    procedure MostrarDescripcioArticle(Colg,posg:integer;AlbPartida:Boolean);
    procedure BuscarPrede(CCol:Integer;Bus_c:String);
    procedure BuscaFor(tipo:boolean);
    procedure MostrarPrede;
    procedure MostrarIva(Modif:boolean);
    procedure VerPagos(Tecla:Word);
    function  VerTitul(Colt,Rowg:Integer):Boolean;
   public
    { Public declarations }
	dbserie,hay_num:string;
    procedure MostrarConce(colg,posg:Integer);
    function DesmarcaFra(Codi:String):Boolean;
 end;

var
	FrmApuntes: TFrmApuntes;

implementation

{$R *.DFM}
uses DataBases, Idiomas,  UCrear, DmGeneral, DmContab, Saldos, ApunteC,
  ApPrede, DmAlbara, DmCompra, BorraApunt, Mayor, Subctas,Rep300d;


{ Activa la taula de les capcaleres i col·loca els camps de busqueda }
procedure TFrmApuntes.SourceCapcalera;
begin
{ Canvia Taula i camps del F2 Albara/fra }
    BtnBuscar.Datasource:=NomDSource;
    BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+2 '+Ms(401));
    BtnBuscar.Camps.Add('+4 '+Ms(197));
    BtnBuscar.Camps.Add('+5 '+Ms(380));
    BtnBuscar.Camps.Add('+6 '+Ms(143));
    BtnBuscar.Camps.Add('+7 '+Ms(387));
    BtnBuscar.Camps.Add('+8 '+Ms(388));
    BtnBuscar.Camps.Add('+27 '+'Nº Doc.');
    BtnBuscar.Camps.Add('+9 '+'Contrap.');
    BtnBuscar.Camps.Add('+23 '+Ms(417));
    BtnBuscar.Field := Taula.Fields[0];
end;


procedure tFrmApuntes.CapcaleraCorrecte;
var
acceso:boolean;
begin
cap_correcte:=True;
acceso:=False;
     try
        if (strtodate(Dbedit1.text)<strtodate(Bases.Empresa.fieldbyname('G_FEI').asstring))
       	   or (strtodate(Dbedit1.text)>strtodate(Bases.Empresa.fieldbyname('G_FEF').asstring)) then
             acceso:=True;
       	     if (Bases.Empresa.fieldbyname('G_FEC').asstring<>'')
                 and (strtodate(Dbedit1.text)<strtodate(Bases.Empresa.fieldbyname('G_FEC').asstring)) then
	     acceso:=True;

            if acceso then
            begin
		Missatge(Ms(158),Ms(105),Application, mb_ok+mb_iconstop);
                cap_correcte:=False;
	        dbedit1.setfocus;
	    end;
      except
     end;
end;



procedure TFrmApuntes.MostrarDescripcioArticle(colg,posg:integer;AlbPartida:Boolean);
var
Texto,long,TrashTex:String;
nCero,Cero:Integer;
begin
Texto:=TRim(Gridlin.cells[colg,posg]);
   if (pos('+',Texto)>0) or (length(Texto)<9) and (Texto<>'') then
   begin
        try
		Long:=Trim(copy(Texto,1,pos('+',Texto)-1)+copy(Texto,pos('+',Texto)+1,length(Texto)));
		Cero:=9-length(Long);
		if (pos('+',Texto)>0) then
        TrashTex:=copy(Texto,1,pos('+',Texto)-1)
        else
        TrashTex:=Texto;
	        for nCero:=1 to Cero do
    	    TrashTex:=Trashtex+'0';
		if (pos('+',Texto)>0) then
        TrashTex:=TrashTex+copy(Texto,pos('+',Texto)+1,length(Texto));
        Gridlin.Cells[colg,posg]:=TrashTex;
        except
        end;
   end;
     if (Colg=4) and (GridLin.Cells[Colg,posg]='')then
     Exit;
        if not VerTitul(Colg,posg) then
     	begin
             Missatge(GridLin.cells[colg,posg]+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconexclamation);
             GridLin.Cells[Colg,posg]:=art_ant;
 	     Gridlin.Col:=Colg;
	     Gridlin.Row:=posg;
             Exit;
   	end;
       	Gridlin.Col:=Colg+1;

    if (posg>1) then	{Copia el Concepto Anterior}
    begin
        if (Colg=0) and (Gridlin.Cells[1,posg]='') then	{concepto}
    	Gridlin.Cells[1,posg]:=Gridlin.Cells[1,Posg-1];

    	if (Gridlin.Cells[2,posg]='') and (Gridlin.Cells[3,posg]='')
     	    or (Gridlin.Cells[2,posg]='0') and (Gridlin.Cells[3,posg]='0') then
        try			{Cuadre Asiento}
	    if strtoFloat(lb_total.caption)>0 then
    	    Gridlin.Cells[3,posg]:=lb_total.caption
            else
    	    Gridlin.Cells[2,posg]:=copy(lb_total.caption,2,length(lb_total.caption));
        except
        end;
    end;
 CalcularTotal;
end;


function TFrmApuntes.VerTitul(Colt,Rowg:Integer):Boolean;
begin
Result:=True;
Taula1.refresh;
   if (not Taula1.Locate('G_COD',GridLin.Cells[Colt,Rowg],[])) then
   begin
   Result:=False;
   Exit;
   end;
		{ Muestra el saldo }
       Edit3.Text:=Taula1.FieldByName('g_DES').AsString;

  if not Dmconta.saldos.locate('G_Clave',dbserie+GridLin.Cells[Colt,Rowg],[]) then
  begin
  Dmconta.saldos.append;
  Dmconta.saldos.fieldbyname('G_COD').asString:=GridLin.Cells[Colt,Rowg];
  Dmconta.saldos.fieldbyname('G_SERIE').asstring:=dbserie;
  Dmconta.saldos.fieldbyname('G_CLAVE').asstring:=dbserie+GridLin.Cells[Colt,Rowg];
  Dmconta.saldos.post;
  end;
      label18.caption:=Dmconta.saldos.fieldbyname('lin_deb').asstring;
      label19.caption:=Dmconta.saldos.fieldbyname('lin_hab').asstring;

   if not buscar1 then
   begin
     try
     if Gridlin.Cells[2,Rowg]<>'' then
     label18.caption:=floattostrF( (Dmconta.saldos.fieldbyname('lin_deb').asfloat+strtofloat(Gridlin.Cells[2,Rowg])),ffFixed,12,totDec);
     if	Gridlin.Cells[3,Rowg]<>'' then
     label19.caption:=floattostrF( (Dmconta.saldos.fieldbyname('lin_hab').asFloat+strtofloat(Gridlin.Cells[3,Rowg])),ffFixed,12,totDec);
     except
     end;
   end;
   	try
	label20.caption:=floattostrF( (strtofloat(label18.caption)-strtofloat(label19.caption)),ffNumber,12,totDec);
        label18.caption:=floattostrF(strtofloat(label18.caption),ffNumber,12,totDec);
        label19.caption:=floattostrF(strtofloat(label19.caption),ffNumber,12,totDec);
        except
        end;

end;




function TFrmApuntes.GrabarLinies:boolean;
var
num_alb,num_lin,i : integer;
mes1,mes,clave:string;
troba_cta:boolean;
begin
Calculartotal;
Clave:= dbSerie + Trim(Edit1.Text);
mes:=inttostr(strtoint(copy(dbedit1.text,4,2)));
result:=True;
    with Gridlin do
    begin
  	    if  buscar1 then
            begin
	    Taula.Locate('Lin_clave',Clave,[]);
        	mes1:=Datetostr(strtoDate(Taula.fieldbyname('LIN_FEC').asString));
		mes1:=inttostr(strtoint(copy(mes1,4,2)));
            end;
               i:=1;
    	       num_lin:=1;
      try
            if not buscar1 then  //NUEVO, Graba el número de Apunte
            begin
                   { Busca el número tipus diari }
                    if dbserie='A' then       {TIPO DE DIARIO, AÑADE OTRO NUMERO}
                      if Dgeneral.SUBDIARI.locate('G_CTA',Cells[0,1],[]) then
                      begin
                         if Dgeneral.SUBDIARI.fieldbyname('G_NUM').asstring='' then
                         label22.caption:='1'
                         else
                         label22.caption:=inttostr(Dgeneral.SUBDIARI.fieldbyname('G_NUM').asInteger+1);
                                       {Busca per tipus diari i nº de doc. }
                           if Taula.Locate('LIN_SAL'+';'+'LIN_FULL',vararrayof([Dgeneral.SUBDIARI.Fieldbyname('G_COD').asString,label22.caption]),[]) then
                           begin            { número repetit, ja existeix }
                           Missatge( Dgeneral.SUBDIARI.fieldbyname('G_DES').asstring+'  Nº Doc. '+label22.caption+' '+Ms(331),Ms(105)+' '+Ms(240),Application, mb_ok+mb_iconExclamation);
                           label22.caption:='';
                           result:=False;
                           exit;
                           end
                           else
                           begin
                           label23.caption:= Dgeneral.SUBDIARI.fieldbyname('G_DES').asstring;
                           label23.Tag:= Dgeneral.SUBDIARI.fieldbyname('G_COD').asInteger;
                               { Graba el número }
                           Dgeneral.SUBDIARI.Edit;
                           Dgeneral.SUBDIARI.Fieldbyname('G_NUM').asstring:=label22.caption;
                               try
        		       Dgeneral.SUBDIARI.Post;
                               except
       		               Dgeneral.SUBDIARI.Post;
        		       end;
                           end;
                      end;
                               { Busca el número d'apunt }
                 Bases.Empresa.refresh;
	         Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[]);
		      num_alb:=Bases.empresa.Fieldbyname('G_APU'+Dbserie).asInteger+1;
	         Bases.Empresa.Edit;
		     If Bases.Empresa.Fieldbyname('G_APU'+dbserie).asInteger=num_alb then
                     num_alb:=num_alb+1;
    	   	    Bases.Empresa.Fieldbyname('G_APU'+dbserie).asInteger:=num_alb;
                       try
		       Bases.Empresa.Post;
                       except
       		       Bases.Empresa.Post;
		       end;
	   	       Clave:= dbSerie + Trim(Inttostr(num_alb));
            Edit1.Text:= trim( inttostr(num_alb));
            Label4.Caption := Ms(401)+' '+ EDit1.text;
            end;
	                  { Graba les Linees del Diari }
           while (i <= RowCount-1) do
           begin
            	if (Cells[0,i]<>'') and (Cells[2,i] <>'')
                	or (Cells[0,i]<>'') and (Cells[3,i] <>'') then
                begin
                if (Taula.FieldByName('LIN_CLAVE').ASString<>Clave)
	                    or (Taula.EOF) or (Buscar1=False) then
	        Taula.append
                else
                begin
   	        Taula.Edit;
      	           if Dmconta.saldos.locate('G_Clave',trim(dbserie+Taula.fieldbyname('LIN_CTA').asstring),[]) then
                    begin
    		       	Dmconta.saldos.Edit;
    	               	Dmconta.saldos.fieldbyname('LIN_DEB'+mes1).asFloat:= Dmconta.saldos.fieldbyname('LIN_DEB'+mes1).asFloat-Taula.fieldbyname('LIN_DEB').asFloat;
                    	Dmconta.saldos.fieldbyname('LIN_HAB'+mes1).asFloat:=Dmconta.saldos.fieldbyname('LIN_HAB'+mes1).asFloat-Taula.fieldbyname('LIN_HAB').asFloat;
                            try
			Dmconta.saldos.Post;
                            except
                        Missatge(Ms(251),Ms(105),Application, mb_ok+mb_iconExclamation);
		      	Dmconta.saldos.Post;
                            end;
                       end;
            	    end;
                Taula.FieldByName('LIN_DOC').AsString := Edit1.Text;
        	Taula.FieldByName('lin_fec').AsString := DBedit1.Text;
                Taula.FieldByName('LIN_SER').AsString := dbserie;
	        Taula.FieldByName('LIN_CLAVE').AsString := clave;
 	        Taula.FieldByName('LIN_NUM').AsInteger := num_lin;
	        Taula.FieldByName('LIN_CTA').AsString := Cells[0,i];
                Taula.FieldByName('LIN_PAR').AsString := Cells[4,i];
                Taula.FieldByName('LIN_DES').AsString := Cells[1,i];
                Taula.FieldByName('LIN_DEB').AsString := Cells[2,i];
      	    	Taula.FieldByName('LIN_HAB').AsString := Cells[3,i];
      	    	Taula.FieldByName('LIN_CEN').AsString := Cells[5,i];
                Taula.FieldByName('LIN_FULL').AsString := label22.caption;
                Taula.FieldByName('LIN_SAL').AsInteger := label23.Tag;
      	    	Taula.FieldByName('LIN_PRO').AsString := Cells[7,i];
      	    	Taula.FieldByName('LIN_DEP').AsString := Cells[8,i];
      	    	Taula.FieldByName('LIN_SEC').AsString := Cells[9,i];
            	Taula.FieldByName('LIN_TIP').AsString := Dbtipo.keyValue;
                Taula.FieldByName('LIN_GRU').AsString :=mes;
     	  	Taula.FieldByName('LIN_IVA').AsString := Cells[10,i];
                        if Cells[11,i]='0' then
                        Taula.FieldByName('LIN_REQ').AsString :=''
                        else
                        Taula.FieldByName('LIN_REQ').AsString := Cells[11,i];
                Taula.FieldByName('LIN_FRA').AsString := Copy(Cells[12,i],2,12);
	        Taula.FieldByName('LIN_SERF').AsString :=Copy(Cells[12,i],1,1);
                 if label14.caption='' then
                 begin
                    if (copy(Cells[0,i],1,3)='477') and (copy(Cells[4,i],1,3)='430')  then
                    try       {Fra directa}
  		    Taula.FieldByName('LIN_TOTF').Asfloat :=strtofloat(Gridlin.Cells[2,i])+strtofloat(Gridlin.Cells[3,i])+strtofloat(Gridlin.cells[13,i]);
                    except
                    end;
                 end;
                    if dbgrid1.visible then
		    Taula.fieldByname('LIN_TRAS').asstring:=Cells[13,i]
		    else
         	    Taula.FieldByName('LIN_IMP').AsString := Cells[13,i];
                try
		Taula.post;
                except
                Missatge(Ms(251),Ms(105),Application, mb_ok+mb_iconExclamation);
                Taula.Post;
                end;
               	Troba_cta:=Dmconta.saldos.locate('G_Clave',trim(dbserie+Cells[0,i]),[]);
                if not Troba_cta then
                begin
               	Dmconta.saldos.append;
       	        Dmconta.saldos.fieldbyname('G_COD').asString:=Cells[0,i];
   	        Dmconta.saldos.fieldbyname('G_SERIE').asstring:=dbserie;
                Dmconta.saldos.fieldbyname('G_CLAVE').asstring:=dbserie+Cells[0,i];
                end
                else
	        Dmconta.saldos.Edit;
		   Dmconta.saldos.fieldbyname('LIN_DEB'+mes).asFloat:= Dmconta.saldos.fieldbyname('LIN_DEB'+mes).asFloat+strtofloat(Cells[2,i]);
        	   Dmconta.saldos.fieldbyname('LIN_HAB'+mes).asFloat:=Dmconta.saldos.fieldbyname('LIN_HAB'+mes).asFloat+Strtofloat(Cells[3,i]);
                        try
		   	Dmconta.saldos.Post;
        	        except
                        Missatge(Ms(251),Ms(105),Application, mb_ok+mb_iconExclamation);
		   	Dmconta.saldos.Post;
      		   	end;
	       	        num_lin:=num_lin+1;
    	            Taula.Next;
            	end;
   		i:=i+1;
           end;
             (* Si hi han més linies al fitxer dels que s'han grabat eliminen *)
              if buscar1 = True then
              begin
	      while ( Taula.FieldByName('LIN_CLAVE').AsString = Clave)
              	 and ( Taula.FieldByName('LIN_NUM').asinteger>=num_lin) do
	         Taula.Delete;
              end;
except
Missatge(Ms(231),Ms(105), Application, mb_ok+mb_iconHand);
result:=False;
end;
end;
end;



procedure TFrmApuntes.Grabar;
var
regul,nl:integer;
hay_par,hay_Tes,hay_iva,grabado,hay_lineas:boolean;
remesa,mensa:String;
Q:Tquery;
fin:boolean;
begin
buttong:=0;

Q:=nil;
hay_lineas:=False;
hay_tes:=False;
hay_iva:=False;
hay_par:=False;

	nl:=1;
    while (nl<= Gridlin.RowCount-1) do
    begin    { Controla que se entre bien la cuenta }
       if (Gridlin.Cells[0,nl]<>'') then
       hay_lineas:=True;

       if (copy(Gridlin.Cells[0,nl],1,3)='477') or (copy(Gridlin.Cells[0,nl],1,3)='472')  then
       begin
          if (label14.caption='') then     { apuntes manuales}
          hay_iva:=True;
		if Gridlin.Cells[4,nl]<>'' then
                hay_par:=True;
       end;
	       if (Gridlin.Cells[0,nl]<>'')
                    and (length(trim(Gridlin.Cells[0,nl]))<>9) then
	       begin
	       hay_lineas:=false;
               Missatge(Ms(380)+' '+Ms(389),Ms(105),Application, mb_ok+mb_iconstop);
               nl:=Gridlin.RowCount;
	       end;
      INC(nl);
    end;


     if (dbgrid1.visible) and (hay_lineas) then         //Pago/cobro
     begin
     Q:=Bases.queryCli;
     remesa:=Bases.Querycli.fieldbyname('ALB_REM').asstring;

       if remesa<>'0' then {Remesa}
       begin
       Q:=Tquery.create(nil);
       Q.DatabaseName:='FACEMP';
       Q.sql.add('SELECT * FROM '+TaulaP.Tablename+' WHERE ALB_REM="'+ remesa+'"');
       Q.sql.add('AND ALB_ANYT='+Bases.Querycli.fieldbyname('ALB_ANYT').asstring);
       Q.open;
          mensa:=Q.FieldByName('ALB_CLI').asString; //Si es de cobros comproba si es del mateix client
             while not Q.Eof do
             begin
                 if Q.FieldByName('ALB_CLI').asString <>mensa then
                 mensa := Ms(412)+' REMESA '+remesa;
             Q.next;
             end;
       Q.First;
       end;
	    fin:=False;
            Gridlin.Row:=1;
            GrabaDiari(Q,mensa);
    	 while not fin do
	 begin
           if Gridlin.Row+1=Gridlin.RowCount then
           begin
           Gridlin.RowCount := Gridlin.RowCount +1;
    	   Gridlin.Row:=Gridlin.Rowcount-1;
           end
           else
           Gridlin.Row:=Gridlin.Row+1;
              GrabaDiari(Q,mensa);
        	     if (remesa<>'0') then
	  	     Q.Next;
            if (remesa='0') or (Q.eof) then
	    fin:=True;
         end;
	     CalcularTotal;
     end;

	if not(lock) and (strtofloat(lb_total.caption)<>0) then  //Apunte no cuadrado
	begin
	missatge(Ms(403),Ms(105),application,mb_ok +MB_ICONhand);
                 if dbgrid1.visible then
                 begin
                 Gridlin.EmptyAll;
		 GridLin.RowCount := 2;
			if remesa<>'0' then
			Q.Free;
                 end;
       	Gridlin.setfocus;
	Exit;
	end;

        nl:=1;
    while (nl<= Gridlin.RowCount-1) do
    begin
       if (copy(Gridlin.Cells[0,nl],1,2)='57') and (Gridlin.Cells[4,nl]='') then
       if (Gridlin.Cells[2,nl]<>'') and (Gridlin.Cells[2,nl]<>'0')
	  or (Gridlin.Cells[3,nl]<>'') and (Gridlin.Cells[3,nl]<>'0') then
       hay_Tes:=True;
      INC(nl);
    end;

     if (hay_tes) and (dbtipo.KeyValue<>9) and (dbtipo.KeyValue<>10)
     and (dbtipo.KeyValue<>11) then  {Obliga a poner contrapartida para el listado Tesoreria}
     begin
	missatge(Ms(446),Ms(105),application,mb_ok +MB_ICONhand);
        Gridlin.setfocus;
        Exit;
     end;
               { Control Centro Coste }
             hay_tes:=False;
      if (Bases.empresa.fieldbyname('EM_CEN').asboolean=True) then
      begin
      		 nl:=1;
         while (nl<= Gridlin.RowCount-1) do
         begin                      { Centre cost a les comptes 6 i 7 }
	 if (copy(Gridlin.Cells[0, nl],1,1)='6') or (copy(Gridlin.Cells[0, nl],1,1)='7') then
            if (Gridlin.Cells[5,nl]='') or (Gridlin.Cells[5,nl]='0') then
             hay_tes:=True;
         INC(nl);
         end;                //falta el centre de cost
            if (hay_tes) and (dbtipo.KeyValue<>9) and (dbtipo.KeyValue<>10)
		     and (dbtipo.KeyValue<>11) then
            begin
	    Missatge(Ms(11),Ms(105),Application, mb_ok+mb_iconstop);
            Gridlin.setfocus;
            Exit;
            end;
      end;


   if hay_num<>'' then {viene del form Mayor}
   begin
   hay_num:='';
   close;
   Exit;
   end;

        if (hay_iva) and (Grab_Mayor=False) and (dbtipo.KeyValue<>9) and (dbtipo.KeyValue<>11) then
	begin	  { Control Iva contrapartida en apunte Manual, EN APERTURA/CIERRE NO  }
        regul:= Missatge(Ms(58),'   '+uppercase(Ms(397)),Application, mb_yesno+mb_iconstop+MB_ICONQUESTION);
              if (regul=6) and  not (hay_par) then  	{ quiere que vaya al libro IVA  }
              begin
              Missatge('Contrapartida IVA '+Ms(389),Ms(105),Application, mb_ok+mb_iconstop);
              Gridlin.setfocus;
              Exit;
              end;
                 if (regul<>6) and  (hay_par) then   	{ NO quiere que vaya al libro IVA }
                 begin
                 Missatge(Ms(279),'  '+uppercase(Ms(70))+' IVA ?',Application, mb_ok+mb_iconstop);
                 Gridlin.setfocus;
                 Exit;
                 end;
        end;
	Grab_Mayor:=True;


    if not(lock) and (ctrl) and (hay_lineas) and (btnOk.Enabled) then
    begin
       if Inter then
       buttong:=6
       else
       buttong:=missatge(Ms(107),Ms(105),application,mb_yesno +MB_ICONQUESTION);
    end;

   if hay_mayor then 	{viene del form Mayor}
   frmMayor.crea:=buttong;

    if (buttong = 6) then
    begin
    grabado:= GrabarLinies;
	     If (dbgrid1.visible) and (Grabado) then   //Pago/cobro
             begin
                if remesa<>'0' then
                begin
	           Q.First;
                   while not (Q.Eof) do   {Graba remesa}
                   begin
  	           GrabaRec(Q.fieldbyname('ALB_CLAVE').asstring,Q.fieldbyname('ALB_ANY').asstring);
                   Q.Next;
                   end;
                     	if remesa<>'0' then
		     	Q.Free;
                end
                else	{factura}
		GrabaRec(Bases.QueryCli.fieldbyname('ALB_CLAVE').asstring,Bases.QueryCli.fieldbyname('ALB_ANY').asstring);
             end;
    end;		{Grabar lineas}
    DBEdit1.OnExit:=nil;
    Panel3.enabled:=true;
    Edit1.Enabled:=True;
    Edit1.setfocus;
end;


procedure TFrmApuntes.GrabaDiari(Q:Tquery;mensa:string);
var
nomDes,clien:String;
n:integer;
begin
 clien:= Q.fieldbyname('ALB_CLI').asstring;
 Taulac.Locate(Taulac.fields[0].fieldName,clien,[]);
  	 act_row:= Gridlin.Row;
{codigo }
Gridlin.cells[13,act_row]:=Bases.Bdiario.fieldbyname('G_FACW').asstring+'/'+Q.fieldbyname('ALB_CLAVE').asstring+'-'+Q.fieldbyname('ALB_ANY').asstring;

    if Gridlin.Row=1 then	{linea del banco/caja}
    begin
    Gridlin.cells[4,1]:=Taulac.fieldbyname('CLI_CON').asstring;

       if copy(mensa,1,1)='C' then //remesa Cobro diferents clients
       Gridlin.cells[1,1]:=mensa
       else
       Gridlin.cells[1,1]:=Taulac.fields[1].asstring;
    end
    else
    begin
    Gridlin.cells[0,act_row]:= Taulac.fieldbyname('CLI_CON').asstring;
    Gridlin.cells[4,act_row]:=Gridlin.cells[0,1];

	   if DbTipo.keyvalue=8 then   //COBRAMENT
           begin
	     nomDes:=Ms(241);	{ col.loca Factura }
	    Bases.Gserie.locate('G_COD',Q.fieldbyname('ALB_SERIE').asstring,[]);
        	 if (trim(Bases.Gserie.fieldbyname('G_NOMF').asString)<>'') then
	         nomDes:=trim(Bases.Gserie.fieldbyname('G_NOMF').asString);   {diferent nom  al les vendes}
           Gridlin.cells[1,act_row]:= Ms(412)+' '+nomDes+' '+Q.fieldbyname('ALB_FACP').asstring
           end
	   else                       //PAGAMENT
       	   Gridlin.cells[1,act_row]:=Ms(43)+' Fra. '+Q.fieldbyname('ALB_FACP').asstring+' '+Q.fieldbyname('ALB_CLAVEF').asstring;

	   if dbtipo.KeyValue=7 {Pago al debe}  then
	   Gridlin.cells[2,act_row]:= Q.fieldbyname('ALB_PTS').asstring
	   else
	   Gridlin.cells[3,act_row]:=Q.fieldbyname('ALB_PTS').asstring;
    end;
   Gridlin.cells[5,act_row]:=Taulac.fieldbyname('cli_cen').asstring;

  if (Gridlin.Cells[5,act_row]<>'') and (dGeneral.GCentro.Locate('G_cod', Gridlin.Cells[5,act_row],[])) then
   for n:=2 to 4 do	{Centro Coste}
   Gridlin.Cells[5+n,act_row]:=Dgeneral.Gcentro.fields[n].asstring;
end;




procedure TFrmApuntes.GrabaRec(Clave,anyc:String);
Begin
try
 Taulap.Locate('ALB_CLAVE'+';'+'ALB_ANY',vararrayof([Clave,anyc]),[]);
    TaulaP.Edit;
    Taulap.fieldbyname('ALB_CTA').asstring:=Gridlin.Cells[0,1];
    Taulap.fieldbyname('ALB_FEC').asstring:=Dbedit1.text;
    Taulap.fieldbyname('ALB_CTAB').asstring:=Gridlin.Cells[0,1];
    Taulap.fieldbyname('ALB_CONT').asString:='S';
    Taulap.fieldbyname('ALB_ANYT').asString:=any_act;
 Taulap.post;
 except
 Missatge(Ms(413)+' '+Ms(231),Ms(105), Application, mb_ok+ MB_ICONHAND);
 End;
end;



procedure TFrmApuntes.MostrarLinAlbara(num,Nserie:string;partida:boolean);
var
i:integer;
begin
I:=1;
Dmconta.Tdiario.Locate('Lin_clave',trim(Nserie) + trim(num),[]);

If Dmconta.Tdiario.FieldByName('LIN_TIP').AsString<>'' then
Dbtipo.keyValue:=Dmconta.Tdiario.FieldByName('LIN_TIP').AsString;

if dbserie='A' then
begin
Label22.Caption := Dmconta.Tdiario.fieldbyname('LIN_FULL').asstring;
   if (Label22.Caption<>'') and (Dmconta.Tdiario.FieldByName('LIN_SAL').AsString<>'') then
    if Dgeneral.SUBDIARI.locate('G_COD',Dmconta.Tdiario.FieldByName('LIN_SAL').AsString,[]) then
    begin
    Label23.Caption := Dgeneral.SUBDIARI.fieldbyname('G_DES').asstring;
    label23.Tag:= Dgeneral.SUBDIARI.fieldbyname('G_COD').asInteger;
    end;
end;
     {ensenya les linees de l'apunt}
while (not(Dmconta.Tdiario.eof))
    and (Dmconta.Tdiario.FieldByName('LIN_CLAVE').AsString = trim(Nserie)+trim(num)) do
begin
           with GridLin do
           begin
      	  Cells[0,i]:=Dmconta.Tdiario.FieldByName('LIN_CTA').AsString;
       	  Cells[1,i]:=Dmconta.Tdiario.FieldByName('LIN_DES').AsString;
          Cells[2,i]:=Dmconta.Tdiario.FieldByName('LIN_DEB').AsString;
          Cells[3,i]:=Dmconta.Tdiario.FieldByName('LIN_HAB').AsString;
          Cells[4,i]:=Dmconta.Tdiario.FieldByName('LIN_PAR').AsString;
          Cells[5,i]:=Dmconta.Tdiario.FieldByName('LIN_cen').AsString;
      	  Cells[6,i]:=Dmconta.Tdiario.FieldByName('LIN_full').AsString;
          Cells[7,i]:=Dmconta.Tdiario.FieldByName('LIN_PRO').AsString;
          Cells[8,i]:=Dmconta.Tdiario.FieldByName('LIN_DEP').AsString;
          Cells[9,i]:=Dmconta.Tdiario.FieldByName('LIN_SEC').AsString;
          Cells[10,i]:=Dmconta.Tdiario.FieldByName('LIN_iva').AsString;
          Cells[11,i]:=Dmconta.Tdiario.FieldByName('LIN_req').AsString;
          Cells[12,i]:=Dmconta.Tdiario.FieldByName('LIN_SERF').AsString+Dmconta.Tdiario.FieldByName('LIN_fra').AsString;
          Cells[13,i]:=Dmconta.Tdiario.FieldByName('LIN_imp').AsString;
            i:=i+1;
            RowCount := RowCount +1;
           end;
   Dmconta.Tdiario.Next;
end;
   	CalcularTotal;
    if GridLin.RowCount>2 then
    GridLin.RowCount := GridLin.RowCount - 1;
end;



procedure TFrmApuntes.CalcularTotal;
var
I:integer;
debe,haber:real;
begin
debe:=0;
haber:=0;
	{Calcul del Descuadre}
    with GridLin do
    begin
         for i:=1 to RowCount-1 do
         begin
          if Cells[2,i]='' then
           Cells[2,i]:='0';
          debe:=debe+strtofloat(Cells[2,i]);
          if Cells[3,i]='' then
    	  Cells[3,i]:='0';
          haber:=haber+strtofloat(Cells[3,i]);
         end;
    end;
   lb_total.Caption := FloattostrF( (debe-haber),ffFixed,12,totDec);
end;



procedure TFrmApuntes.control(Sender: TObject);
begin
Edit1.Enabled:=False;
Ctrl:=True;
Lock:=false;
buscar1:=False;
Grab_Mayor:=False;
Label4.Caption := 'Alta '+ Ms(401);
Label22.Caption :='';
Label23.Caption :='';
label23.Tag:=0;

 if (Edit1.text<>'') and (Edit1.text<>'*') then
 begin
    btnbuscar.retorna:='';
    Taula.refresh;
    buscar1:=  Taula.Locate('Lin_clave',Dbserie+ trim(Edit1.text),[]);
      if buscar1 then
      begin
        try
        Taula.edit;
        except
        lock:=True;
   	Label17.caption:=Ms(157)+' No Modificable';
        end;
        Label4.Caption := Ms(401)+' '+ EDit1.text;
	Label14.caption:=copy(Taula.fieldbyname('LIN_TRAS').asstring,3,20);
      	Dbedit1.text:=Taula.fieldbyname('LIN_FEC').asstring;
	Edit1.Enabled:=False;
    	MostrarLinAlbara(Edit1.Text,Dbserie,False);
        	dbedit1.setfocus;
     end;
 end;
    if edit1.text='*' then
    begin
    edit1.text:='';
    panel9.visible:=True;
    dbedit1.setfocus;
    end;
end;



procedure TFrmApuntes.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
begin
perform(wm_nextdlgctl,0, 0);
key:= #0;
end;

if (key = #27) then
begin
    if panel5.visible then
    begin
    Gridlin.setfocus;
    exit;
    end;
        { No ha passat per la funció Control }
        if not(ctrl) then
        close
 	else
            begin
            if buscar1=True then
            begin
            	CapcaleraCorrecte;
    	           if cap_correcte then
                   Grabar;
            end
            else
            begin
               { ESC a la Capcalera i com que es una alta Ctrl:=false }
                ctrl:=false;
      		Grabar;
            end;
         end;
     end;
end;



procedure TFrmApuntes.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (dbTipo.Focused) or (comboIva.focused) or (DbserFac.focused) then
Exit;
 	if (Ord(key) = 40)  then
	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38)  then
	perform(wm_nextdlgctl,1,0);
end;



procedure TFrmApuntes.FormClose(Sender: TObject; var Action: TCloseAction);
begin
    if ctrl then
    grabar;
CierraData(DMConta);
CierraData(DmAlbaran);
CierraData(DmCompras);

Action := caFree;
FrmApuntes:=Nil;
end;



procedure TFrmApuntes.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmApuntes.BtnAnularClick(Sender: TObject);
begin
if (Gridlin.Focused) or (lock) or not (Btnok.Enabled) then
Exit;
   if (edit1.text='') and (Ctrl=false) then
   Begin
	FrmBorApun:=TFrmBorApun.create(self);
	  with FrmBorApun do
          try
          Serie:=Dbserie;
	  showmodal;
    	  finally
          free;
	  end;
   Exit;
   end;

  if buscar1 then
  begin
      if  missatge(Ms(239)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
      begin
         if DesmarcaFra(Dbserie+trim(Edit1.text)) then
         begin
             while (Taula.FieldByName('LIN_CLAVE').AsString =Dbserie+trim(Edit1.text)) do
             begin
	     Taula.Delete;
             end;
          end;
        Edit1.Enabled:=True;
              if hay_num<>'' then {viene de la subcta.}
              begin
              frmMayor.crea:=6;
              close;
              end
              else
              Edit1.setfocus;
      end;
   end;
end;



function TFrmApuntes.DesmarcaFra(Codi:String):Boolean;
var
codiT,Tras:String;
TTras:TTable;
trobat:boolean;
begin
 tras:=copy(Dmconta.diario.FieldByName('LIN_TRAS').AsString,1,1);
 Result:=True;
 TTras:=nil;
 if tras='' then
 Exit;
	   case strtoint(tras) of
             0: Ttras:= Dmcompras.facmc;
             2: Ttras:= Dmalbaran.Facrec;
             1: Ttras:= DmCompras.Facrem;
             3: Ttras:= Dmalbaran.Faccabc;
           end;

        while (Dmconta.diario.FieldByName('LIN_CLAVE').AsString = Codi)
             and not (Dmconta.diario.Eof) and (Result=True) do
        begin
         codiT:=Dmconta.diario.FieldByName('LIN_TRAS').AsString;
          if codiT<>'' then
          begin
             If (strtoint(tras)=2) or  (strtoint(tras)=1) then
             trobat:=TTras.locate('alb_clave'+';'+'ALB_ANY',vararrayof([copy(codiT,3,POS('-',codit)-3),copy(codit,POS('-',codit)+1,4)]),[])
             else
             trobat:=TTras.locate('alb_clave',copy(Codit,3,14),[]);

             if (trobat) and (TTras.fieldbyname('ALB_CONT').asstring<>'')  then
             begin
                 try
                 TTras.edit;
                 TTras.fieldbyname('ALB_CONT').asstring:='';
                    If (strtoint(tras)=2) or  (strtoint(tras)=1) then
                    begin
		    TTras.fieldbyname('ALB_CTA').asstring:='';
		    TTras.fieldbyname('ALB_ANYT').asstring:=TTras.fieldbyname('ALB_ANY').asstring;
                    end;
                 TTras.Post;
                 except
                 Result:=False;
                 end;
             end;
          end;   
        Dmconta.diario.Next;
        end;
Dmconta.diario.Locate('Lin_clave',Codi,[]);
end;



procedure TFrmApuntes.GridLinEnter(Sender: TObject);
begin
if Dbgrid1.visible then
begin
Dbgrid1.visible:=False;
Exit;
end;
    	If (not Ctrl) then
	begin
	Edit1.setfocus;
	Exit;
	end;
                if Panel5.Visible then
		begin
		Panel5.Visible:=false;
		Gridlin.col:=4;
		Exit;
		end;
CapcaleraCorrecte;
    if cap_correcte then
    begin
        Panel3.Enabled:=False;
        Panel6.Visible:=True;
     	KeyPreview:=False;
    	GridLin.Col:=1;
        GridLin.Row:=1;
       	GridLin.Col:=0;
    end;

    if (dbedit3.text<>'')  {Predefinido}
     and (cap_correcte) then
    begin
    GridLin.Col:=1;
    MostrarPrede;
    Exit;
    end;

         if (cap_correcte) and (panel10.Visible) and (EditConta1.text<>'') and not (buscar1)
          and (Taula1.Locate('G_COD',EditConta1.Text,[])) then   //banco
         begin
         Gridlin.Cells[0,1]:= EditConta1.Text;
         Gridlin.Cells[2,1]:='0';
         Gridlin.Cells[3,1]:='0';
         Gridlin.col:=1;
            if (dbtipo.keyvalue=7) then  //pago
            Gridlin.col:=3;
            if (dbtipo.keyvalue=8) then  //cobro
            Gridlin.col:=2;
         end;
end;



procedure TFrmApuntes.MostrarPrede;
var
t_iva,hay_deb,cta:string;
lin,I:integer;
imp:real;
begin
//  try
  DMconta.predeLIN.Locate('LIN_CLAVE',DBedit3.text,[]);

  while (DMconta.predeLIN.FieldByName('LIN_CLAVE').AsString = dbedit3.text)
	and (not DMconta.predeLIN.eof) do
  begin
  I:=0;		{Col.loca centre de Cost }
  Gridlin.Cells[5,Gridlin.RowCount-1]:=DMconta.predelin.Fieldbyname('LIN_CEN').AsString;

  Gridlin.Cells[7,Gridlin.RowCount-1]:=Dmconta.predelin.FieldByName('LIN_PRO').AsString;
  Gridlin.Cells[8,Gridlin.RowCount-1]:=Dmconta.predelin.FieldByName('LIN_DEP').AsString;
  Gridlin.Cells[9,Gridlin.RowCount-1]:=Dmconta.predelin.FieldByName('LIN_SEC').AsString;

     while I<= Gridlin.ColCount-1 do
     begin
     mostra:=False;
     hay_deb:=DMconta.predeLIN.FieldByName('LIN_SER').AsString;
       if (hay_deb='H') and (I=2) then
       I:=3;
	   case I of
            0,4 :
               begin
               cta:=DMconta.predeLIN.FieldByName('LIN_Cta').AsString;
               if I=4 then
	       cta:=DMconta.predeLIN.FieldByName('LIN_PAR').AsString;
               if copy(cta,1,1)<>'A' then   {Busca la cuenta}
               begin
                   if (I=4) and (cta='') then
                   mostra:=True
    	           else
	           BuscarPrede(I,Cta);
               end
               else
               	   begin
	             if (Gridlin.Rowcount>2) then
	             Gridlin.Cells[I,Gridlin.RowCount-1]:=Gridlin.Cells[I,Gridlin.RowCount-2];
                   end;
               end;

            1: begin
	          If copy(DMconta.predeLIN.FieldByName('LIN_DES').AsString,1,3)='ANT' Then
                   begin 	{Concepte Anterior}
	               if (Gridlin.Rowcount>2) then
		       Gridlin.Cells[I,Gridlin.RowCount-1]:=Gridlin.Cells[I,Gridlin.RowCount-2];
                   end;
                      if copy(DMconta.predeLIN.FieldByName('LIN_DES').AsString,2,1)='F' Then
	        	Gridlin.Cells[I,Gridlin.RowCount-1]:=copy(DMconta.predeLIN.FieldByName('LIN_DES').AsString,3,40)+' '+Dbedit1.text
	              else
	               If copy(DMconta.predeLIN.FieldByName('LIN_DES').AsString,1,1)='+' Then
		       Gridlin.Cells[I,Gridlin.RowCount-1]:=copy(DMconta.predeLIN.FieldByName('LIN_DES').AsString,2,40);
               end;

            2,3:		{Numero}
               begin
	       cta:=DMconta.predeLIN.FieldByName('LIN_FOR').AsString;
               if copy(cta,1,1)='N' then   {Busca el número}
               BuscarPrede(I,Cta);
               if copy(cta,1,1)='+' then   {formula}
               BuscaFor(True);
            	       if (copy(cta,1,1)='C') then
	               begin
	        	mostra:=True;
			    if strtoFloat(lb_total.caption)>0 then
    			    Gridlin.Cells[3,Gridlin.RowCount-1]:=lb_total.caption
		            else
    			    Gridlin.Cells[2,Gridlin.RowCount-1]:=copy(lb_total.caption,2,length(lb_total.caption));
	   	       end;
               end;
       end;		//case

	if (Gridlin.Cells[I,Gridlin.RowCount-1]='') and not (mostra) then
        begin
		frmApPrede:=TFrmApPrede.create(self);
      	   case I of
            0,4 : begin
            	  frmapPrede.Edit1.visible:=True;
        	          if I=4 then
	            	  frmapPrede.Edit1.Tag:=0;
                  end;
            1 : begin
	        frmapPrede.Edit2.Text:=DMconta.predeLIN.FieldByName('LIN_DES').AsString;
	        frmapPrede.Edit2.visible:=True;
                end;
            2,3 : begin
    		       if hay_deb='H' then
	               frmapPrede.edit3.Tag:=4;
		        frmapPrede.Edit3.visible:=True;
		       if (Gridlin.Cells[2,Gridlin.RowCount-1]<>'') then
		        frmapPrede.Edit3.text:=Gridlin.Cells[2,Gridlin.RowCount-1];
		       if (Gridlin.Cells[3,Gridlin.RowCount-1]<>'') then
	                frmapPrede.Edit3.text:=Gridlin.Cells[3,Gridlin.RowCount-1];
           	end;
           end;

	  with FrmApPRede do
	  try
          Gridlin.col:=I;
	  showmodal;
    	  finally
                case I of
	            0,4: Gridlin.Cells[I,Gridlin.RowCount-1]:=FrmapPrede.edit1.text;
    	            1 : begin
                	  Gridlin.Cells[I,Gridlin.RowCount-1]:=FrmapPrede.edit2.text;
		 	  MostrarConce(I,Gridlin.RowCount-1);
                        end;
        	    2,3: begin
   		        if I=2 then
   		        Gridlin.Cells[2,Gridlin.RowCount-1]:=FrmapPrede.edit3.text
    	                else
		        Gridlin.Cells[3,Gridlin.RowCount-1]:=FrmapPrede.edit3.text;
    	    	        end;
          	 end;
           FrmApPrede.Release;
	           //FFree;
          end;
        end;
    	     if (I=2) and (copy(Gridlin.Cells[0,Gridlin.RowCount-1],1,3)='472')
	        or (I=2) and (copy(Gridlin.Cells[0,Gridlin.RowCount-1],1,3)='477')
                or (I=3) and (copy(Gridlin.Cells[0,Gridlin.RowCount-1],1,3)='472')
	        or (I=3) and (copy(Gridlin.Cells[0,Gridlin.RowCount-1],1,3)='477') then
             begin	{Calculo del iva}
             t_iva:= DMconta.predeLIN.FieldByName('LIN_IVA').AsString;
             	if t_iva<>'' then
                begin
                Bases.tiva.Locate('G_Cod',t_iva,[]);
                   t_iva:=Bases.Tiva.fieldbyname('tpci').asString;
                Gridlin.cells[10,Gridlin.RowCount-1]:=t_iva;
		Gridlin.Cells[12,Gridlin.RowCount-1]:=DMconta.predeLIN.FieldByName('LIN_SERF').AsString;
		   try   //Formula del iva
                     if copy(DMconta.predeLIN.FieldByName('LIN_TRAS').AsString,1,1)='+' then   {formula}
		     BuscaFor(False)
                     else
                     begin
			if hay_deb='D' then
			imp:=((strtofloat( Gridlin.cells[2,Gridlin.RowCount-1] )*100)/strtofloat(t_iva))
                        else
			imp:=((strtofloat( Gridlin.cells[3,Gridlin.RowCount-1] )*100)/strtofloat(t_iva));
			Gridlin.Cells[13,Gridlin.RowCount-1]:=FloattostrF(imp,ffFixed,12,totDec);
		     end;
		   except
		   end;
                end;
            end;

             If (I=2) or (I=3) then
             I:=4
             else
             I:=I+1;

         If I=5 then
         I:=18;
     end;       //while
		CalcularTotal;
         Gridlin.Rowcount:=Gridlin.Rowcount+1;
         Gridlin.Row:=Gridlin.Row+1;
         DMconta.predeLIN.next;
  end;	{fin}
end;


procedure TFrmApuntes.GridLinKeyPress(Sender: TObject; var Key: Char);
begin
    if (key = #27) then
    begin
    Grabar;
    exit;
    end;

     if (Gridlin.Col=2) or (Gridlin.Col=3)  then
     begin         {D/H no modificable}
     	if (label14.caption<>'') then
	   if (copy(Gridlin.cells[0,Gridlin.row],1,3)='477') or (copy(Gridlin.cells[0,Gridlin.row],1,3)='472') then
           begin
	   key:=#0;
           Exit;
           end;
     end;

       if (Gridlin.Col=3) and (EditConta1.Text<>'') and (panel10.Visible)
           and (dbtipo.keyvalue=8) then //DEBE
       Gridlin.Col:=4;


     if (key=#9) and (Gridlin.Col=4) then
     key := #40;

     if (Gridlin.col>5) then      {pasa a la siguiente linea >7}
     begin
     if (Gridlin.Row =  Gridlin.RowCount -1) then
     begin
     Gridlin.RowCount := Gridlin.RowCount +1;
     Gridlin.Row:=Gridlin.Rowcount-1;
     end
     else
     Gridlin.Row:= gridlin.Row+1;
     gridlin.Col:=0;
     key:=#0;
     Exit;
     end;

     if (key<>#9) and (Gridlin.Cells[0,Gridlin.Row]='')
     	 and (Gridlin.Col>0) then
     begin
     key:=#0;
     Gridlin.Col:=0;
     Exit;
     End;

     If Gridlin.Col =1 then  //concepto libre
     Exit;

         { Controla que s´entrin numeros,decimal,Supr o el - }
	if (not (key in ['0'..'9', DecimalSeparator, #8,'+','-'])) then
	begin
	key:=#0;
        Exit;
	end;

       if Ini_editar=True then         { Inicio de la Edición }
        begin
        Ini_editar:=false;
        Gridlin.Cells[Gridlin.Col,Gridlin.Row]:=key;
        end
        else
        begin
           case Gridlin.Col of
    	   2,3: key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],totDec,10);
    	   5: key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],0,5);
           end;
        end;
end;



procedure TFrmApuntes.GridLinKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    case key of
    119: BtnAnulaLinClick(Self);
    45:	 BtnInsertClick(Self);

    114,115: begin                         {F3 }
    	   if (copy(Gridlin.Cells[0,Gridlin.Row],1,1)='5')
   	        and (label14.caption='') then
   	     if	(dbtipo.keyvalue=7) or (dbtipo.keyvalue=8) then
	     VerPagos(key);
    	 end;

    113: begin
         key:=0;
	    if (Gridlin.Col<2) or (Gridlin.Col>3) and (Gridlin.Col<6) then
	    begin
            (Dsource.Dataset).refresh;
	    BtnBuscar.SearchBtnClick(Self);
                 if btnBuscar.retorna <> '' then
	         begin
                 btnbuscar.retorna:='';
	       	 GridlinAfterEdit(Sender,Gridlin.col,Gridlin.Row);
	         end;
    	   end;
    end;

    end;
end;


procedure TFrmApuntes.VerPagos(Tecla:Word);
var
impor,cta,st_select:string;
d,L,control:Integer;
Q:Tquery;
troba,hay_cta:boolean;
begin
try
L:=1;
D:=3;
Q:=nil;

   if DbTipo.keyvalue=8 then   //cobros
   begin
   TaulaP:=Dmalbaran.Facrec;
   TaulaC:=Dgeneral.Clientes;
   end
   else
   begin
   TaulaP:=DmCompras.Facrem;
   TaulaC:=Dgeneral.Proveed;
   end;

dbgrid1.Columns[4].fieldname:=Taulac.fields[1].FieldName;
cta:=Trim(Gridlin.cells[4,Gridlin.Row]);
hay_cta:=True;

while L<=3 do
begin
     if Tecla=115 then   // Remesa
     begin
      if Dbtipo.keyValue=8 then   // Cobros
      st_select:='SUM(ALB_PTS) as ALB_PTS,ALB_REM,alb_fec,ALB_ANYT'
      else
      st_select:='SUM(ALB_PTSF) as ALB_PTSF,SUM(ALB_PTS) as ALB_PTS,ALB_REM,ALB_CLI,alb_fec,ALB_ANYT';
     end
     else
     begin
     st_select:='alb_clave,alb_num,alb_fecf,ALB_FACT,ALB_CLAVEF,alb_fec,alb_cli,alb_pts';
     st_select:=st_select+',alb_cta,alb_rem,alb_Facp,alb_serie,alb_ptsf,alb_Ctab,ALB_ANYT,ALB_ANY';
     end;
          Bases.Querycli.sql.clear;

        if (Tecla=115) and (Dbtipo.keyValue=8) then   //Remesa Cobros
        Bases.Querycli.sql.add('SELECT '+st_select+' FROM ":FACEMP:'+Taulap.Tablename+'"'+' WHERE (alb_rem=alb_rem)')
        else
        begin
        Bases.Querycli.sql.add('SELECT '+st_select+','+Taulac.fields[1].Fieldname);
        Bases.Querycli.sql.add('FROM ":FACEMP:'+Taulap.Tablename+'",":FACWIN:'+TaulaC.Tablename+'"'+' WHERE (alb_cli='+TaulaC.fields[0].FieldName+')');
        end;

     st_select:='AND ALB_ANYT<='+any_act;

            if Tecla=115 then {Busca Remesa}
	    st_select:=st_select+' AND ALB_REM>0'
            else
  	    st_select:=st_select+' AND ALB_REM=0';

     st_select:=st_select+' AND ALB_CTA=""';
     control:=0;

if (L=1) and (Tecla=114) then         {F3 por importe}
begin
    if (Gridlin.cells[2,Gridlin.Row]<>'0') or (Gridlin.cells[3,Gridlin.Row]<>'0') then
    begin
        if Gridlin.cells[2,Gridlin.Row]<>'0' Then
        D:=2;
 	     impor:=Gridlin.cells[d,Gridlin.Row];
         if pos(',',impor)<>0 then {canvia decimal , pel .}
         begin
          impor:=copy(Gridlin.cells[d,Gridlin.Row],1,pos(',',Gridlin.cells[d,Gridlin.Row])-1);
          impor:=impor+'.'+copy(Gridlin.cells[d,Gridlin.Row],pos(',',Gridlin.cells[d,Gridlin.Row])+1,length(Gridlin.cells[d,Gridlin.Row]));
         end;
 	      st_select:=st_select+' AND ALB_PTS='+impor;
    end;
end;

   if cta<>'' then	{Hay cuenta}
   try
   Q:=Tquery.create(nil);
   Q.DatabaseName:='facwin';
   Q.SQL.Add('SELECT '+Taulac.Fields[0].FieldName+' FROM '+Taulac.Tablename);
   Q.SQL.Add('WHERE cli_con='+'"'+Cta+'"');
   Q.Open;
        if Q.eof then
        begin
        Gridlin.cells[4,Gridlin.Row]:='';
        hay_cta:=False;
        end;
      while not(Q.eof) do
      begin
          if control = 1 then
          st_select:=st_select+','+Q.fields[0].asstring
          else
          begin
            st_select:=st_select+' AND (alb_cli in (' +Q.fields[0].asstring;
            control:=1;
          end;
            Q.next;
      end;
   finally
   Q.free;
      	if control>0 then
	st_select:=st_select+'))';
   end;

    if hay_cta then
    begin
     Bases.Querycli.SQL.Add(st_select);
     Bases.Querycli.SQL.Add('');
           if Tecla=115 then     // Remesa
           begin
              if Dbtipo.keyValue=8 then   // Cobros
              Bases.Querycli.SQL.Add('GROUP BY ALB_REM,alb_fec,ALB_ANYT')
              else
              Bases.Querycli.SQL.Add('GROUP BY ALB_REM,ALB_CLI,alb_fec,ALB_ANYT,'+Taulac.fields[1].Fieldname);
  	   Bases.Querycli.SQL.Add('order by ALB_REM');
           end
           else
  	   Bases.Querycli.SQL.Add('order by ALB_FEC');
     Bases.Querycli.open;
    end;

       if not bases.Querycli.Eof then 	// no hay datos
	L:=3;
	  if cta='' then
          L:=3;
  INC(L);
end;
 except
    Missatge(Ms(231),Ms(105),Application, mb_ok+mb_iconExclamation);
 end;
    troba:=True;
	if (Tecla=115) and (Gridlin.cells[2,Gridlin.Row]<>'0')
            or (Tecla=115) and (Gridlin.cells[3,Gridlin.Row]<>'0') then
                	{Remesa e importe}
        begin
          if Gridlin.cells[2,Gridlin.Row]<>'0' Then
          impor:=Gridlin.cells[2,Gridlin.Row]
          else
          impor:=Gridlin.cells[3,Gridlin.Row];
          impor:= FloattostrF( strtofloat(impor),ffFixed,12,totDec);
          troba:=False;
            while not (bases.Querycli.Eof) and  not (troba) do
            begin
             if FloattostrF(bases.QueryCli.fieldbyname('ALB_PTS').asFloat,ffFixed,12,totDec)=impor then
             troba:=True
             else
             bases.QueryCli.Next;
            end;
        end;

      if (bases.Querycli.Eof) or not(troba) or       	// no hay datos
         (bases.Querycli.Recordcount=1)
          and (bases.QueryCli.fieldbyname('alb_pts').asstring='') then
      Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation)
      else
      begin
      Dbgrid1.visible:=True;
      Dbgrid1.setfocus;
      end;
end;



procedure TFrmApuntes.DBedit3Enter(Sender: TObject);
begin
   BtnBuscar.Datasource:=DmConta.DATAPrede;
   BtnBuscar.Camps.Clear;
   BtnBuscar.Camps.Add('+0 '+Ms(0));
   BtnBuscar.Camps.Add('+1 '+Ms(34));
   BtnBuscar.Field := DmConta.Prede.Fields[1];
end;


procedure TFrmApuntes.DBedit3Exit(Sender: TObject);
begin
if dbedit3.text='' then
Exit;

if not DMconta.prede.Locate('g_cod',trim(dbedit3.text),[]) then
begin
Missatge(Ms(402)+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconstop);
dbedit3.setfocus;
exit;
end;
   dBtipo.keyvalue:= DMconta.prede.fieldbyname('g_tip').asstring;
   Edit9.text:= DMconta.prede.fieldbyname('g_des').asstring;
   Control(Sender);
end;



procedure TFrmApuntes.BuscarPrede(CCol:Integer;Bus_c:String);
var
Camp:String;
num_lin:Integer;
begin
	   case CCol of
            0: Camp:='LIN_CTA';
            4: Camp:='LIN_PAR';
            2,3: Camp:='LIN_FOR';
       end;

  If (copy(dmconta.predelin.fieldbyname(Camp).asstring,1,1)<>'C')
	 and (copy(dmconta.predelin.fieldbyname(Camp).asstring,1,1)<>'N') then
  begin
  Gridlin.Cells[CCol,Gridlin.RowCount-1]:=dmconta.predelin.fieldbyname(Camp).asstring;
  Exit;
  end;
	  num_lin:=DMconta.predeLIN.FieldByName('LIN_NUM').asInteger;
	  DMconta.predeLIN.Locate('LIN_CLAVE',DBedit3.text,[]);

  while  (DMconta.predeLIN.FieldByName('LIN_CLAVE').AsString = dbedit3.text)
        and (DMconta.predeLIN.FieldByName('LIN_NUM').asinteger<num_lin)
        and not (DMconta.predeLIN.eof) do
  begin
  	    if (dmconta.predelin.fieldbyname(Camp).asstring=Bus_c)
        	or (Ccol=4) and (dmconta.predelin.fieldbyname('LIN_CTA').asstring=Bus_c)
	       	or (Ccol=0) and (dmconta.predelin.fieldbyname('LIN_PAR').asstring=Bus_c) then
           begin
     	   If (cCol=2) or (cCol=3) then  {Numero D/H}
           begin
           if (Gridlin.Cells[CCol,DMconta.predeLIN.FieldByName('LIN_NUM').asinteger]<>'')
             and (Gridlin.Cells[2,DMconta.predeLIN.FieldByName('LIN_NUM').asinteger]<>'0') then
           Gridlin.Cells[CCol,Gridlin.RowCount-1]:=Gridlin.Cells[ccol,DMconta.predeLIN.FieldByName('LIN_NUM').asinteger]
           else
           Gridlin.Cells[3,Gridlin.RowCount-1]:=Gridlin.Cells[3,DMconta.predeLIN.FieldByName('LIN_NUM').asinteger];
    	    end
            else		{Cuenta /Partida}
            begin
	        	if (Ccol=4) and (dmconta.predelin.fieldbyname('LIN_CTA').asstring=Bus_c) then
    		    Gridlin.Cells[CCol,Gridlin.RowCount-1]:=Gridlin.Cells[0,DMconta.predeLIN.FieldByName('LIN_NUM').asinteger];
	        	if (Ccol=4) and (dmconta.predelin.fieldbyname('LIN_PAR').asstring=Bus_c) then
    		    Gridlin.Cells[CCol,Gridlin.RowCount-1]:=Gridlin.Cells[ccol,DMconta.predeLIN.FieldByName('LIN_NUM').asinteger];
	 	      	if (Ccol=0) and (dmconta.predelin.fieldbyname('LIN_PAR').asstring=Bus_c) then
    		    Gridlin.Cells[CCol,Gridlin.RowCount-1]:=Gridlin.Cells[4,DMconta.predeLIN.FieldByName('LIN_NUM').asinteger];
	 	      	if (Ccol=0) and (dmconta.predelin.fieldbyname('LIN_CTA').asstring=Bus_c) then
    		    Gridlin.Cells[CCol,Gridlin.RowCount-1]:=Gridlin.Cells[0,DMconta.predeLIN.FieldByName('LIN_NUM').asinteger];
            end;
		mostra:=True;
        end;
  DMconta.predeLIN.next;
  end;
end;


procedure TFrmApuntes.BuscaFor(Tipo:boolean);
var
texto,numero,formula:string;
num_lin:Integer;
hay_n:boolean;
begin
num_lin:=Dmconta.predeLIN.FieldByName('LIN_NUM').asInteger;
if tipo=False then	//Formula del iva
texto:=Dmconta.predelin.fieldbyname('LIN_TRAS').asstring
else
texto:=dmconta.predelin.fieldbyname('LIN_FOR').asstring;
texto:=copy(texto,2,length(texto));
hay_n:=False;
  If pos('N',texto)=0 then
  hay_n:=True;

while pos('N',texto)>0 do
begin
hay_n:=False;
    if (copy(texto,1,1)<>'N')  and (pos('N',texto)>0) then
    begin
	formula:=formula+copy(texto,1,pos('N',texto)-1);
	hay_n:=True;
    end;
    numero:=copy(texto,pos('N',texto),length(texto));
    numero:=copy(numero,1,pos(',',numero)-1);

   DMconta.predeLIN.Locate('LIN_CLAVE',DBedit3.text,[]);

  while  (DMconta.predeLIN.FieldByName('LIN_CLAVE').AsString = dbedit3.text)
        and (DMconta.predeLIN.FieldByName('LIN_NUM').asinteger<num_lin)
        and not (DMconta.predeLIN.eof) do
  begin
  	     if (dmconta.predelin.fieldbyname('LIN_FOR').asstring=Numero) then
		 begin
  		  if (Gridlin.Cells[2,DMconta.predeLIN.FieldByName('LIN_NUM').asinteger]<>'')
             and (Gridlin.Cells[2,DMconta.predeLIN.FieldByName('LIN_NUM').asinteger]<>'0') then
    	  numero:=Gridlin.Cells[2,DMconta.predeLIN.FieldByName('LIN_NUM').asinteger]
	      else
    	  numero:=Gridlin.Cells[3,DMconta.predeLIN.FieldByName('LIN_NUM').asinteger];
		  mostra:=True;
         end;
  DMconta.predeLIN.next;
  end;
  	if (copy(numero,1,1)='N') or (numero='')  then
        numero:='0';
        formula:=formula+numero;
        if pos(',',texto)>0 then
        texto:=copy(texto,pos(',',texto)+1,length(texto))
        else
        texto:='';
   end;
      if hay_n then
      formula:=formula+Texto;
      Parser1.expression:=formula;
      try
      texto:=Format('%g', [Parser1.Value]);
      texto:= FloattostrF( strtofloat(texto),ffFixed, 12, totDec);
      except
          try
          texto:=Floattostr(DMconta.predeLIN.FieldByName('LIN_for').asFloat);
          except
          texto:='0';
          end;
      end;

  if tipo=False then	{ formula del Iva }
  Gridlin.Cells[13,Num_lin]:=Texto
  else
     begin
	  if DMconta.predeLIN.FieldByName('LIN_SER').asString='D' then
	  Gridlin.Cells[2,Num_lin]:= Texto
	  else
	  Gridlin.Cells[3,Num_lin]:= Texto;
     end;
end;


procedure TFrmApuntes.Edit1Enter(Sender: TObject);
begin
    if hay_num<>'' then
    begin
    Edit1.text:=hay_num;
    dbtipo.setfocus;
    hay_mayor:=True;
    end
    else
    Inicializar;
SourceCapcalera;
end;


procedure TFrmApuntes.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9','*',#8]) then
key:=#0;
end;


procedure TFrmApuntes.Edit1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if key=113 then
btnBuscarClick(Sender);
 if key=116 then  //f5
 begin
 panel7.visible:=not(panel7.visible);
 	if Panel7.visible then
        begin
        dbserie:='A';
	panel3.color:=clBtnFace;  //$00B1B1B1;
        Tag:=1;
        end
        else
        begin
        dbserie:='B';
	panel3.color:=$00719FFF;
        Tag:=2;
        end;
 end;
end;


procedure TFrmApuntes.DBEdit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconhand);
cap_correcte:=False;
end;


procedure TFrmApuntes.DBEdit1Exit(Sender: TObject);
begin
label11.caption:=Ms(24+DayofWeek(strTodate(dbedit1.text)));
end;


procedure TFrmApuntes.BtnHelpClick(Sender: TObject);
begin
Application.HelpCommand(help_context,HelpContext);
end;


procedure TFrmApuntes.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMConta,DMConta);
AbreData( TDMalbaran,DMAlbaran);
AbreData( TDMcompras,DMCompras);

if (Bases.empresa.fieldbyname('G_ASIB').AsInteger>0) then
BtnOk.Enabled:=False;

bases.tiva.first;
ComboIva.keyvalue:=bases.tiva.FieldByName('TPCI').asstring;
bases.Bdiario.First;
dBtipo.keyvalue:=bases.bdiario.FieldByName('G_cod').asstring;
 Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[]);
 Dbserie:='A';
 hay_mayor:=False;
 Inicializar;

 NomDSource:=DmConta.DATADiario;
 Taula:=Dmconta.Diario;

   BtnBanc.Hint := Ms(54)+' Alt-E';
   BtnNueva.Hint := Ms(380)+' Alt-N';
   Btnsaldo.Hint:=Ms(390)+' Alt-S';
   Taula1:=DGeneral.Cuenta;

   Label25.Caption:='Sub. '+Ms(54);
   Label1.Caption := 'Nº '+Ms(401);
   tancant:=false;
   cap_correcte:=True;

   Label4.Caption:='';
   Label22.Caption:='';
   Label23.Caption:='';

   if dgeneral.SUBDIARI.RecordCount=0 then
   Label24.Caption:='';

   Label15.Caption:='SALDO '+Ms(387);
   Label16.Caption:='SALDO '+Ms(388);

dbgrid1.Columns[0].title.Caption:=Ms(150);
dbgrid1.Columns[1].title.caption:=Ms(340);
dbgrid1.Columns[3].title.Caption:=Ms(0);
dbgrid1.Columns[4].title.caption:=Ms(36);
dbgrid1.Columns[8].title.caption:=Ms(413);

 	GridLin.Cells[0,0]:=Ms(380);
	GridLin.Cells[1,0]:=Ms(143)+' '+Ms(401);
	GridLin.Cells[2,0]:=Ms(387);
	GridLin.Cells[3,0]:=Ms(388);
	GridLin.Cells[4,0]:='Contrapartida';
  	GridLin.Cells[5,0]:=copy(Ms(417),1,9)+'.';
  	GridLin.Cells[6,0]:='Doc.';
 	GridLin.Cells[7,0]:=copy(Ms(404),1,7)+'.';
   	GridLin.Cells[8,0]:='Dep.';
   	GridLin.Cells[9,0]:=Ms(406);
   	GridLin.Cells[10,0]:='Iva';
   	GridLin.Cells[11,0]:='Eq.';
   	GridLin.Cells[12,0]:=Ms(3);
   	GridLin.Cells[13,0]:='B.Imp';

    Label12.caption:=Ms(410);
       DBedit1.Text:=datetostr(date);
    Label6.Caption :=Ms(227)+' '+Ms(401);
    Label10.Caption := Ms(3);
    Label2.Caption := Ms(197);
    Label3.Caption := Ms(402);
    BtnAnular.Hint:= Ms(177)+Ms(401)+' Alt-B';
    BtnAnulaLin.Hint:= Ms(205)+' F8';
    BtnInsert.Hint:= Ms(206)+' INS';
 caption:=Ms(274);

        BtnBuscar1.Camps.clear;
	BtnBuscar1.Datasource:= DGeneral.DataCuenta;
	BtnBuscar1.Camps.Add('+0 '+Ms(0));
   	BtnBuscar1.Camps.Add('+1 '+Ms(36));
   	BtnBuscar1.Camps.Add('+2 '+Ms(2));
        BtnBuscar1.Field := DGeneral.Cuenta.Fields[1];
end;



procedure TFrmApuntes.BtnAnulaLinClick(Sender: TObject);
begin
    if label14.caption<>'' then
    Exit;
	if Missatge(Ms(205),Ms(105), Application,mb_yesno +mb_iconquestion+ mb_DefButton2)=6 then
	begin
  	Gridlin.RemoveRow;
   	CalcularTotal;
    end;
end;



procedure TFrmApuntes.BtnInsertClick(Sender: TObject);
begin
    if Missatge(Ms(206)+' ?',Ms(105), Application,mb_yesno + mb_iconquestion)=6 then
    Gridlin.InsertRow;
end;



procedure TFrmApuntes.Inicializar;
begin
   Bases.Gserie.First;
 label14.caption:='';
 lb_total.caption:='0';
 label18.caption:='0';
 label19.caption:='0';
	GridLin.Col:=0;
 inter:=False;
panel5.visible:=False;
panel9.visible:=False;
Label17.caption:='';
Panel6.visible:=false;
DBEdit1.OnExit:=DBEdit1Exit;
DBgrid1.visible:=False;
    keypreview:=True;
    edit1.text:='';
    edit9.text:='';
Edit1.Enabled:=True;
label11.caption:='';
    ctrl:=False;
    buscar1:=false;
    DBEdit3.text:='';
    {  BorrarCalculs }
     Edit3.text:='';
     saldo:=0;
    Gridlin.EmptyAll;
    GridLin.RowCount := 2;
end;



procedure TFrmApuntes.GridlinGetCellAlignment(Sender: TObject; ARow,
  ACol: Integer; var HorAlignment: TAlignment;
  var VerAlignment: TVerticalAlignment);
begin
if (Arow=0) or (Acol=0) or (Acol=4) then
HorAlignment:=taCenter
else
  begin
  HorAlignment:=taRightJustify;
  	 if (Acol=1) then
	 HorAlignment:=taLeftJustify;
  end;
end;


procedure TFrmApuntes.GridlinGetCellColor(Sender: TObject; ARow,
  Acol: Integer; AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
begin
    if (Arow=0) then
    Afont.Color:=CLwhite
    else
    begin
  	Afont.Color:=ClBlack;
    if (Acol=3) then
    Afont.Color:=$000000E8;
    end;

    if (Arow>0) and (gdFocused in AState)   then
	begin
	ABrush.color:=$00D96C00;
	Afont.Color:=Clwhite;
    end;
end;


procedure TFrmApuntes.GridlinBeforeEdit(Sender: TObject; col, row: Integer);
begin
art_ant:=Gridlin.Cells[Col,Row];
Ini_Editar:=true;
end;



procedure TFrmApuntes.GridlinAfterEdit(Sender: TObject; col, row: Integer);
var
lin:Integer;
begin
Ini_Editar:=false;
    Case Col of
        0,4:begin
           Act_Row:=Row;
           Gridlin.Cells[Col,Row]:= copy(Gridlin.Cells[Col,Row],1,9);
   	   MostrarDescripcioArticle(Col,Row,False);
           end;

        1 : MostrarConce(Col,Row);
        2,3: begin
	       If Col=3 then
               begin
                  if (Gridlin.Cells[2,Row]<>'') and (Gridlin.Cells[2,Row]<>'0') then
	          Gridlin.Cells[2,Row]:='0';
               end;

               if Col=2 then
               begin
                 if (Gridlin.Cells[3,Row]<>'') and (Gridlin.Cells[3,Row]<>'0') then
	       	 Gridlin.Cells[3,Row]:='0';
               end;
              		{Ivas}
		    if (copy(Gridlin.Cells[0,Row],1,3)='472')
	        	 or (copy(Gridlin.Cells[0,Row],1,3)='477') then
		     begin
		   	 Panel5.visible:=True;
		    	 ComboIva.setfocus;
		     end;
            end;


         5 : begin                 { Centre de Cost }
             if (Gridlin.Cells[Col,Row]='') or (not(dGeneral.GCentro.Locate('G_cod', Gridlin.Cells[Col,Row],[]))) then
             begin
	         if (Gridlin.Cells[Col,Row]<>'') then
        	 Gridlin.Cells[Col,Row]:= art_ant
                 else
        	    for lin:=1 to 3 do
		    Gridlin.Cells[6+lin,Row]:='';
             end
             else
                for lin:=2 to 4 do
		Gridlin.Cells[5+lin,Row]:=Dgeneral.Gcentro.fields[lin].asstring;
             end;
   end;
CalcularTotal;
end;



procedure TFrmApuntes.MostrarConce(colg,posg:Integer);
var
conce:string;
begin
    if Gridlin.Cells[1,posg]='' then
    Exit;
conce:=Gridlin.Cells[1,Posg];
         if Pos('+',conce)<>0 then
  	 conce:=copy(conce,1,pos('+',conce)-1);
try
strtoint(conce);
         if (not(dGeneral.GConce.Locate('G_cod',conce,[]))) then
         begin
       	 Gridlin.Cells[1,Posg]:= art_ant;  { concepto }
         Exit;
         end;
       conce:=dGeneral.GConce.fields[1].asstring;
      	  if pos('+',Gridlin.Cells[1,Posg])<>0 then
          conce:=conce+' '+Copy(Gridlin.Cells[1,Posg],pos('+',Gridlin.Cells[1,Posg])+1,40);
      Gridlin.Cells[1,Posg]:=conce;
except
end;
end;



procedure TFrmApuntes.GridlinSelectCell(Sender: TObject; ACol,
  ARow: Integer; var CanSelect: Boolean);
begin
  Act_Row:=ARow;

   if (ACol<2) or (Acol>3) then
   begin
   Panel5.visible:=False;

	  Case ACol of
          0,4 :  BusquedaArt;
       	   1:	Dsource := dGeneral.DataGConce;
           5:	Dsource := dGeneral.DataGCentro;
          end;
            if (Acol<>0) and (Acol<>4) then
            begin
  	    BtnBuscar.Datasource:= Dsource;
    	    BtnBuscar.Camps.Clear;
    	    BtnBuscar.Camps.Add('+0 '+Ms(0));
	    BtnBuscar.Camps.Add('+1 '+Ms(34));
            end;
   BtnBuscar.Field := (BtnBuscar.DataSource.DataSet as TTable).Fields[1];
   end;

   if Gridlin.Cells[0,Arow]<>'' then
   VerTitul(0,ARow);

   if (Acol=2) or (Acol=3) then
   MostrarIva(False);
end;


procedure TFrmApuntes.BusquedaArt;
begin
      	Dsource := DGeneral.Datacuenta;
        BtnBuscar.Datasource:= Dsource;
   	BtnBuscar.Camps.Clear;
   	BtnBuscar.Camps.Add('+0 '+Ms(380));
	BtnBuscar.Camps.Add('+1 '+Ms(36));
        BtnBuscar.Camps.Add('+2 '+Ms(2));
        BtnBuscar.Field := Taula1.Fields[1];
end;


procedure TFrmApuntes.btnBuscarClick(Sender: TObject);
var
car:Word;
begin
if Editconta1.Focused then
begin
Btnbuscar1.SearchBtnClick(Self);
Exit;
end;

    if Gridlin.Focused then
    begin
    car:=113;
	GridLinKeyDown(Self,car,[]);
    end
    else
    begin
    Taula.refresh;
  	btnbuscar.SearchBtnClick(Self);
    end;
end;




procedure TFrmApuntes.BtnOkClick(Sender: TObject);
begin
Inter:=true;
CalcularTotal;
Grabar;
end;


procedure TFrmApuntes.BtnSaldoClick(Sender: TObject);
begin
 if not Dmconta.saldos.locate('G_Clave',TRIM(dbserie+Gridlin.Cells[0,Gridlin.Row]),[]) then
 begin
 missatge('No'+Ms(391),Ms(105),application,mb_ok+mb_iconexclamation);
 Exit;
 end;
	 FrmSaldos:=TFrmSaldos.create(Self);
	 FrmSaldos.Edit1.text :=Dbserie;
	 FrmSaldos.Edit2.text :=Gridlin.Cells[0,Gridlin.Row];
		try
		FrmSaldos.showmodal;
		finally
		FrmSaldos.free;
		end;
end;


procedure TFrmApuntes.DbTipoKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (Ord(key) <> 40) and (Ord(key) <> 38)  then
key:=0;
	
end;



procedure TFrmApuntes.ComboIvaExit(Sender: TObject);
begin
if label14.caption<>'' then
Exit;
if Dbtipo.KeyValue<>5 then {R.equiv.}
Edit8.text:=Bases.TIVA.fieldbyname('tpcr').asstring;
try
   if (Gridlin.cells[2,Act_row]<>'') and (Gridlin.cells[2,Act_row]<>'0') then
	Edit6.text:=(strtofloat(Gridlin.cells[2,Act_row])*100)/ComboIva.keyvalue
    else
	Edit6.text:=(strtofloat(Gridlin.cells[3,Act_row])*100)/ComboIva.keyvalue;
	Edit6.text:=FloattostrF( strtofloat(Edit6.Text),ffFixed,12,totDec);
except
end;
end;


procedure TFrmApuntes.Panel5Enter(Sender: TObject);
begin
keyPreview:=True;
end;


procedure TFrmApuntes.Panel5Exit(Sender: TObject);
begin
keyPreview:=False;
if label14.caption<>'' then
Exit;
try
  if Gridlin.cells[1,Act_row]='' then
  Gridlin.cells[1,Act_row]:='IVA al '+ComboIva.Text+' Factura '+Edit7.text;
  Gridlin.cells[10,Act_row]:=comboiva.text;
  Gridlin.cells[11,Act_row]:=Edit8.text;
  Gridlin.cells[12,Act_row]:=dbserFac.Text+  Edit7.text;
  Gridlin.cells[13,Act_row]:=Edit6.text;
except
end;
end;


procedure TFrmApuntes.MostrarIva(Modif:boolean);
begin
    if (copy(Gridlin.Cells[0,Act_row],1,3)='472')
        	 or (copy(Gridlin.Cells[0,Act_row],1,3)='477') then
	begin
	if Gridlin.Cells[10,Act_row]<>'' then
        begin
        Bases.tiva.Locate('tpci',Gridlin.Cells[10,act_row],[]);
        ComboIva.Keyvalue:=Gridlin.Cells[10,act_row];
        end;
        Edit8.Text:=Gridlin.Cells[11,act_row];
        Edit7.Text:=Copy(Gridlin.Cells[12,act_row],2,12);
	dbSerFac.Keyvalue:=Copy(Gridlin.Cells[12,act_row],1,1);
	     if DbSerFac.Text='' then
             DbserFac.KeyValue := Bases.Gserie.Fields[0].asString;
        Edit6.Text:=Gridlin.Cells[13,act_row];
        Panel5.visible:=True;
	    if Modif then
    	    ComboIva.setfocus;
     end
     else
     Panel5.visible:=False;
end;



procedure TFrmApuntes.Parser1ParserError(Sender: TObject; E: Exception);
begin
Missatge('Error Formula',Ms(105),Application, mb_ok+mb_iconstop);
end;



procedure TFrmApuntes.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
     if ord(key)=13 then
     Grabar;
     if (key = #27) then
     gridlin.setfocus;
end;



procedure TFrmApuntes.DBGrid1DblClick(Sender: TObject);
begin
Grabar;
end;


procedure TFrmApuntes.DBedit3KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',#8]) then
key:=#0;
end;



procedure TFrmApuntes.Edit6KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',DecimalSeparator,'-',#8]) then
key:=#0;
end;


procedure TFrmApuntes.BtnNuevaClick(Sender: TObject);
begin
if gridlin.focused then
begin
 FrmSubctas:=TFrmSubctas.create(self);
 FrmSubctas.dbserie.text :=dbserie;
    	try
    	FrmSubctas.showmodal;
    	finally
    	FrmSubctas.free;
    	end;
end;
end;


procedure TFrmApuntes.DbTipoExit(Sender: TObject);
begin
if (dbtipo.KeyValue=10) or (dbtipo.KeyValue=11) then
Missatge(Ms(110),Ms(105)+' '+dbtipo.text,Application, mb_ok+mb_iconstop);
end;



procedure TFrmApuntes.BtnImpClick(Sender: TObject);
var
aQRep300d:TQRep300d;
begin
if edit1.text<>'' then
begin
Bases.Querycli.sql.clear;
Bases.Querycli.sql.add('SELECT LIN_DOC as lin_fec,LIN_FEC as lin_fecf,LIN_DES,LIN_DEB as lin_totr,LIN_HAB AS lin_totf,LIN_NUM,LIN_CTA,G_DES from '+Taula.Tablename+',subcta');
Bases.QueryCli.sql.add('WHERE (lin_cta=Subcta.G_COD)');
Bases.QueryCli.sql.add('AND ( LIN_DOC = '''+edit1.text+''')');
bases.QueryCli.sql.add('AND ( LIN_SER='''+Dbserie+''')');
Bases.QueryCli.sql.add('ORDER BY LIN_DOC,LIN_NUM');     {libro diario}
Bases.QueryCli.open;
               aQRep300d:=TQRep300d.Create(nil);
               aQRep300d.PrinterSettings.PrinterIndex:=ImpLis;
	       aQRep300d.ReportTitle:=caption;
               aQRep300d.qrlabel18.caption:='';
               aQRep300d.QRLabel19.Caption:=nom_act;
               aQRep300d.Dataset:=Bases.QueryCli;
               aQrep300d.QRlabel1.caption:=Ms(103);
	       aQrep300d.QRlabel4.caption:='';
	       aQrep300d.QRlabel2.caption:='';
	       aQrep300d.QRlabel11.caption:='';
	       aQrep300d.QRlabel5.caption:='';
	       aQrep300d.QRlabel7.caption:='';
               aQrep300d.QRlabel10.caption:=Ms(401);
	       aQrep300d.QRlabel8.caption:=Ms(387);
	       aQrep300d.QRlabel9.caption:=Ms(388);
	       aQrep300d.QRlabel14.caption:=Ms(197);
	       aQrep300d.QRlabel12.caption:='Subc.';
	       aQrep300d.QRlabel3.caption:=Ms(36);
	       aQrep300d.QRlabel13.caption:=Ms(143);
	       aQRep300d.QrExpr4.Expression:='LIN_DES';
	       aQRep300d.QrExpr10.Expression:='LIN_CTA';
	       aQRep300d.QrExpr9.Expression:='G_DES';
               aQRep300d.QrExpr2.alignment:=taRightJustify;
	       aQRep300d.QrExpr16.LEFT:=78;
	       aQRep300d.Qrlabel9.LEFT:=700;
	       aQRep300d.Qrlabel14.LEFT:=82;
	       aQRep300d.QrExpr8.Enabled:=False;
	       aQRep300d.QrExpr12.Enabled:=False;
               aQRep300d.QrExpr13.Enabled:=False;
               aQRep300d.QrExpr14.Enabled:=False;
               aQRep300d.QrExpr1.Enabled:=False;
               aQRep300d.QRLabel16.Caption:='';
               aQRep300d.QRExpr21.Expression:='';
    	       aQRep300d.QRExpr22.Expression:='';
      	       aQRep300d.Print;
               aQRep300d.free;
end;
end;



procedure TFrmApuntes.BtnCopClick(Sender: TObject);
begin
if edit1.text='' then
MostrarPAnt(TFrmApunteC);
end;



procedure TFrmApuntes.EditConta1Exit(Sender: TObject);
begin
if (EditConta1.text<>'') then
begin
   if not dgeneral.Cuenta.Locate('G_COD',EditConta1.Text,[]) then
   begin
   Missatge(EditConta1.text+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconstop);
   EditConta1.text:='';
   EditConta1.setfocus;
   end;
end;
end;



procedure TFrmApuntes.EditConta1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if key=113 then
Btnbuscar1.SearchBtnClick(Self);
end;


procedure TFrmApuntes.BtnBancClick(Sender: TObject);
begin
panel10.Visible:= not(panel10.Visible);
end;



end.

