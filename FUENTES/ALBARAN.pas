unit ALBARAN;

interface

uses Windows, Messages, SysUtils, Classes, Controls, Forms, Dialogs,
	 Editdate, DBCtrls, StdCtrls, ExtCtrls, Grids, EditGrid, buscar1,
	 Graphics,Buttons, DBGrids, DBTables, DB,Variants;

type
  TFRMALBARA = class(TForm)
    BtnSalir: TSpeedButton;
    BtnCancel: TSpeedButton;
    BtnInf: TSpeedButton;
    Panel1: TPanel;
    Panel2: TPanel;
    Panel4: TPanel;
    Image1: TImage;
    BtnHelp: TSpeedButton;
    Gridlin: TEditGrid;
    Panel6: TPanel;
    Label6: TLabel;
    Modo: TRadioGroup;
    Label3: TLabel;
    Edit2: TEdit;
    Panel7: TPanel;
    viaje1: TSpeedButton;
    SpeedButton3: TSpeedButton;
    SpeedButton4: TSpeedButton;
    SpeedButton5: TSpeedButton;
    SpeedButton6: TSpeedButton;
    viaje2: TSpeedButton;
    viaje4: TSpeedButton;
    viaje3: TSpeedButton;
    viaje5: TSpeedButton;
    viaje6: TSpeedButton;
    viaje7: TSpeedButton;
    viaje8: TSpeedButton;
    viaje9: TSpeedButton;
    BtnInsert: TSpeedButton;
    Label1: TLabel;
    Label5: TLabel;
    Label7: TLabel;
    Label8: TLabel;
    Label9: TLabel;
    Gridlin1: TEditGrid;
    Edit1: TDBLookupComboBox;
    BtnBuscar: Tbuscar1;
    Label11: TLabel;
    dBEDIT1: TEditDate;
    Label2: TLabel;
    btnOk: TSpeedButton;
    Edit3: TEdit;
    Edit4: TEdit;
    Edit5: TEdit;
    Edit6: TEdit;
    Label25: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure GridLinEnter(Sender: TObject);
    procedure GridLinKeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure GridLinKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure dbedit1Exit(Sender: TObject);
    procedure dbedit1Error(Sender: TObject);
    procedure BtnHelpClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure GridlinGetCellAlignment(Sender: TObject; ARow, ACol: Integer;
      var HorAlignment: TAlignment; var VerAlignment: TVerticalAlignment);
    procedure GridlinGetCellColor(Sender: TObject; ARow, Acol: Integer;
      AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
    procedure Edit2Exit(Sender: TObject);
    procedure GridlinAfterEdit(Sender: TObject; col, row: Integer);
    procedure GridlinBeforeEdit(Sender: TObject; col, row: Integer);
    procedure Edit1Enter(Sender: TObject);
    procedure BtnInsertClick(Sender: TObject);
    procedure GridlinSelectCell(Sender: TObject; ACol, ARow: Integer;
      var CanSelect: Boolean);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure Edit2KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnInfClick(Sender: TObject);
    procedure viaje1Click(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure FormShow(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure Edit2Enter(Sender: TObject);
   private
    { Private declarations }
    cli_tar,cli_esp,art_ant:string;
	NomSpeed:TspeedButton;
    cli_dto:real;
    hay_dtot,hay_dtog,IncCli,req: boolean;
    Ini_editar,cap_correcte:boolean;
    procedure MostrarDescripcioArticle(pos:integer);
    procedure CrearQuery;
    procedure BorraViaje(Todo:boolean);
    procedure MostrarAlbara(Clave,Gridvia:string);
    procedure Grabar(Grabo:Boolean);
    procedure MostrarClient;
    procedure BuscaClien;
 public
    { Public declarations }
    Tlineas,Taula,Taula1: TTable;
    DSource, DSource1: TDatasource;
    canDec,canMax,pvDec,pvMax,totMax:integer;
    MaxAlb:TStringList;
 end;

var
	FRMALBARA: TFRMALBARA;

implementation

{$R *.DFM}
uses Idiomas, DmAlbara, PlanAlb, ConAlb, Ucrear, Utils,
  DmGeneral, DataBases, General;


procedure TFRMALBARA.MostrarDescripcioArticle(pos:integer);
begin
	    if (GridLin.Cells[0,pos]='') or (not Taula1.Locate('art_cod',GridLin.Cells[0,pos],[])) then
    	    begin
            { Article No trobat }
             Missatge(GridLin.cells[0,pos]+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconexclamation);
             GridLin.Cells[0,pos]:=art_ant;
  	     Gridlin.Col:=0;
	     Gridlin.Row:=pos;
             Exit;
       	    end;
  Gridlin.Cells[1,pos]:=Taula1.FieldByName('ART_DES').AsString;
  Gridlin.Col:=2;
end;


procedure TFRMALBARA.Grabar(Grabo:Boolean);
var
num_lin,Button,AlCol,Acol1,nl,I:integer;
tar_Act,clave:string;
calcul:real;
modi_lin,Enc,GrabarLin,trobat:boolean;
begin
    GridLin.Col:=0;
    GridLin.Row:=1;
button:=0;

if label25.Visible=False then //albarans modificables
begin
button:=6;
   if (Gridlin.Cells[0,1]='') or (not Grabo) then
   Button:=7
   else
   if (Modo.ItemIndex=0) then
   Button:= missatge(Ms(107),Ms(105),application,mb_yesno +MB_ICONQUESTION);
end;

if button=6 then
begin
tar_Act:= BuscaTarAct(Dbedit1.text);

  for nl:=0 to MaxAlb.Count -1 do
  begin
   Dmalbaran.MaxIvas.clear;
   Clave:=Copy(MaxAlb.Strings[nl],2,12);
   Taula.locate( 'Alb_clave', Clave,[]);
   Try
   Taula.Edit;
   except
   Missatge(clave+' '+Ms(157),Ms(105), Application, mb_ok+mb_iconHand);
   Exit;
   end;
      AlCol:=(nl+1)*2;
      ACol1:=nl+1;
try
   Tlineas.Locate('LIN_CLAVE',Clave,[]);   { ultimo Numero de linea }
   num_lin:=1;
          while ( Tlineas.FieldByName('LIN_CLAVE').AsString = Clave)
        	and not (Tlineas.Eof) do
 	  begin
       	  num_lin:=Tlineas.FieldByName('LIN_NUM').asinteger;
          Tlineas.next;
          end;
                   //STOCK
          if (hay_st) then
          StLinea(Clave,'',Tlineas);    { MODIFICA , Suma la quantitat anterior }

   I:=1;
   while I<= Gridlin.RowCount-1 do
   begin
     enc:=False;
     GrabarLin:=True;
     Modi_lin:=False;

         if (Gridlin.Cells[1,i]='') then
         GrabarLin:=False;

         if (Gridlin1.Cells[ACol1,i]='') then    {número de linea}
             if (Gridlin.Cells[AlCol,i]='') and (Gridlin.Cells[AlCol+1,i]='')
              or (strtofloaT(Gridlin.Cells[AlCol,i])=0 ) and ( strtofloaT(Gridlin.Cells[AlCol+1,i])=0) then
         GrabarLin:=false;

         if GrabarLin then
         begin
              if (Gridlin1.Cells[ACol1,i]<>'') then      {hay  número de linea}
              begin
	      Tlineas.locate('LIN_CLAVE'+';'+'LIN_NUM',vararrayof([Clave,Gridlin1.Cells[ACol1,i]]),[]);
              enc:=True;
	      Tlineas.Edit;
              end;

               if not enc then  //Nueva linea
               begin
	           Tlineas.append;
               num_lin:=num_lin+1;
   	       Tlineas.FieldByName('LIN_NUM').AsInteger := num_lin;
               Tlineas.FieldByName('LIN_DOC').AsString := Taula.fieldbyname('ALB_NUM').asString;
               Tlineas.FieldByName('LIN_SERIE').AsString := Edit1.Text;
               Tlineas.FieldByName('LIN_CLI').AsString := Edit2.Text;
               Tlineas.FieldByName('LIN_FEC').AsString :=Taula.Fieldbyname('ALB_FEC').asString;
               Tlineas.FieldByName('LIN_ABO').AsString :=Taula.Fieldbyname('ALB_ABO').asString;
               Tlineas.FieldByName('LIN_CLAVE').AsString := Clave;
    	       Tlineas.FieldByName('LIN_VIA').AsString := Taula.fieldbyname('ALB_VIA').asString;
               Tlineas.Fieldbyname('LIN_RUT').Asstring:=Taula.FieldByName('ALB_RUTA').AsString;
               Tlineas.Fieldbyname('LIN_VEH').Asstring:=Taula.FieldByName('ALB_VEH').AsString;
	       Tlineas.FieldByName('LIN_TEX').AsString := dGeneral.clientes.FieldByName('cli_Blan').AsString;
       	       Tlineas.FieldByName('LIN_IVA').AsString := '0';
		modi_lin:=True;
               end;	 		  { Nueva linea }

              if (enc) and (Gridlin.Cells[0,i]<>Tlineas.FieldByName('LIN_ART').AsString) then
              modi_lin:=True;

             if modi_lin then
             begin  	{Datos artículo cuando es línea nueva o cambio Código}
              Tlineas.FieldByName('LIN_DTO').AsString :='';

         	   Taula1.Locate('ART_COD',Gridlin.Cells[0,i],[]);

              Tlineas.FieldByName('LIN_ARTP').AsString := Taula1.fieldbyname('art_codp').asstring;
              Tlineas.FieldByName('LIN_ST').AsBoolean:=Taula1.fieldbyname('art_std').asBoolean;

              Tlineas.FieldByName('LIN_PRE').AsString :='0';

                     trobat:=False;
                if (cli_esp<>'') then     //Especial
                trobat:=DGeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([Gridlin.Cells[0,i],cli_esp]),[]);

                if not trobat then      //Normal
                trobat:=DGeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([Gridlin.Cells[0,i],cli_tar]),[]);

                if trobat then
                begin
                   if not IncCli then
    	    	   Tlineas.FieldByName('LIN_PRE').AsString :=DGeneral.ARTPREU.Fieldbyname('PV'+tar_act+'S').asstring
        	   else
 	    	   Tlineas.FieldByName('LIN_PRE').AsString :=DGeneral.ARTPREU.Fieldbyname('PV'+tar_act).asstring;
                       if hay_dtot then
    	   	       Tlineas.FieldByName('LIN_DTO').AsString :=DGeneral.ARTPREU.FieldByname('DTO'+tar_act).asstring;
                end; //trobat

                Tlineas.FieldByName('LIN_CAR').AsString:=Taula1.Fieldbyname('ART_CAR').Asstring;
		Tlineas.FieldByName('LIN_ENV').AsString:=Taula1.Fieldbyname('ART_ENV').Asstring;
		Tlineas.FieldByName('LIN_ENC').AsString:=Taula1.Fieldbyname('ART_ENC').Asstring;
		Tlineas.FieldByName('LIN_GRU1').AsString:=Taula1.Fieldbyname('ART_PROD').Asstring;
		Tlineas.FieldByName('LIN_ALM').AsString:=Taula1.Fieldbyname('ART_ALM').Asstring;
                Tlineas.FieldByName('LIN_CFAB').AsString:=Taula1.Fieldbyname('ART_CFAB').Asstring;
                Tlineas.FieldByName('LIN_MOD').AsString:=Taula1.Fieldbyname('ART_MOD').Asstring;

                if (hay_dtog) and (dGeneral.CliGru.locate('G_Gru'+';'+'G_Cli',vararrayof([Taula1.FieldByname('Art_gru').asstring,Edit2.Text]),[]))
         		and (dGeneral.Cligru.FieldByname('G_dto').Asstring<>'') then
                Tlineas.FieldByName('LIN_DTO').AsInteger := Tlineas.FieldByName('LIN_DTO').AsInteger+dGeneral.Cligru.FieldByname('G_dto').AsInteger;
                     { Iva del Artículo }
	              Bases.Gserie.locate( 'G_cod', Edit1.Text,[]);
                  if (Bases.Gserie.fieldbyname('G_Iva').asBoolean) then
        	  begin
    	    	  Bases.TIVA.Locate('G_cod',Taula1.FieldByName('art_iva').asinteger,[]);
	       	  Tlineas.FieldByName('LIN_IVA').AsString := Bases.TIVA.FieldByName('tpci').asstring;
              	  end;
             end;

               Tlineas.FieldByName('LIN_ART').AsString := Gridlin.Cells[0,i];
               Tlineas.FieldByName('LIN_DES').AsString := Gridlin.Cells[1,i];
               Tlineas.FieldByName('LIN_CAN').AsString := Gridlin.Cells[AlCol,i];
	       Tlineas.FieldByName('LIN_DEV').AsString := Gridlin.Cells[Alcol+1,i];

                calcul := strtofloat(gridlin.Cells[Alcol,i]) - strtofloat(gridlin.Cells[Alcol+1,i]);
                calcul := calcul * Tlineas.FieldByName('LIN_PRE').AsFloat;
                calcul := calcul - (calcul * (Tlineas.FieldByName('LIN_DTO').AsFloat)/100);

               if calcul=strtofloat(FormatNum(7,floattostr(calcul),0,12)) then
               Tlineas.FieldByName('LIN_IMP').AsString:= FormatNum(7,Floattostr(calcul),totDec,12)
      	       else	{hay decimales en el precio}
               Tlineas.FieldByName('LIN_IMP').AsString:= FormatNum(7,Floattostr(calcul),pvDec,12);
            Tlineas.Post;
            	Dmalbaran.CalcularTotal(Tlineas);
            end;
              INC(i);
     end; {while}

   cli_dto := Taula.FieldByName('ALB_DTO').asfloat;       { Graba el Total a la capçalera }
   Dmalbaran.GrabarCabecera(cli_dto,Taula,IncCli,Req);

        if hay_st then
        StLinea(Clave,'S',Tlineas);    {Resta del Stock}
   except
   Missatge(Ms(231),Ms(105), Application, mb_ok+mb_iconHand);
   end;
 end; 	     //for
end;
     Gridlin.EmptyAll;
     GridLin.RowCount := 2;
     GridLin.colCount := 2;
     Gridlin1.EmptyAll;
     GridLin1.RowCount := 2;
     GridLin1.colCount := 1;
     BorraViaje(False);
        if Modo.ItemIndex=0 then
	begin
   	  Panel6.enabled:=True;
	  Edit1.setfocus;
	end
        else
        Gridlin.Enabled:=False;
end;




procedure TFRMALBARA.MostrarAlbara(Clave,Gridvia:string);
var
Colg,I:Integer;
enc:Boolean;
Ncol,Ncol1:integer;
begin
   Gridlin.Colcount:=gridlin.Colcount+2;
   Gridlin1.Colcount:=gridlin1.Colcount+1;
   Ncol:=gridlin.Colcount-2;
   Ncol1:=gridlin1.Colcount-1;
   Tlineas.refresh;
   Tlineas.Locate('Lin_clave',Clave,[]);
	if Gridvia='0' then
	begin
	GridLin.Cells[Ncol,0]:=copy(Ms(200),1,4)+' V'+Tlineas.FieldByName('LIN_VIA').AsString;
	GridLin.Cells[Ncol+1,0]:='Dev. V'+Tlineas.FieldByName('LIN_VIA').AsString;
	end
	else
	begin
	GridLin.Cells[Ncol,0]:=copy(Ms(200),1,4)+' V'+Gridvia;
	GridLin.Cells[Ncol+1,0]:='Dev. V'+Gridvia;
	end;

       while not (Tlineas.eof)
             and (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave) do
       begin
        enc:=False;
        I:=1;
     	    while (I<=Gridlin.RowCount-1) and (not enc) do
	    begin
              if (Gridlin.Cells[1,i]='') or (Gridlin.Cells[0,i]=Tlineas.FieldByName('LIN_ART').AsString)
                   and (Gridlin1.Cells[nCol1,i]='') and (Gridlin.Cells[0,i]<>'') then
   	      enc:=True
       	      else
             Inc(I);
            end;
                if not enc then
                 begin
                 Gridlin.RowCount := Gridlin.RowCount +1;
                 Gridlin1.RowCount := Gridlin1.RowCount +1;
                 i:= Gridlin.RowCount-1;
                 end;
                Gridlin.Cells[0,i]:=Tlineas.FieldByName('LIN_ART').AsString;
	       	Gridlin.Cells[1,i]:=Tlineas.FieldByname('LIN_DES').asstring;
                Gridlin.Cells[nCol,i]:= Tlineas.FieldByName('LIN_CAN').AsString;
                Gridlin.Cells[nCol+1,i]:=Tlineas.FieldByName('LIN_DEV').AsString;
                { Condiciones del las Lineas }
                Gridlin1.Cells[0,i]:= Gridlin.Cells[0,i];
   	        Gridlin1.Cells[nCol1,i]:= Tlineas.FieldByName('LIN_NUM').AsString;;
       Tlineas.Next;
      end;
	      for I:=1 to Gridlin.RowCount-1 do
              begin
       		 for Colg:=2 to Gridlin.ColCount-1 do
	         Gridlin.Cells[Colg,i]:= FormatNum(2,Gridlin.Cells[Colg,i],canDec,canMax);
              end;
end;



procedure TFRMALBARA.MostrarClient;
var
Q:Tquery;
begin
	if (Edit2.Text<>'') and dGeneral.CLIENTES.Locate('CLI_COD',Edit2.text,[]) then
        begin
        Req := dGeneral.CLIENTES.FieldByName('CLI_REQ').asboolean;
        IncCli := dGeneral.CLIENTES.FieldByName('CLI_INC').asboolean;
        cli_tar := dGeneral.CLIENTES.FieldByName('CLI_tar').asstring;
        cli_esp := dGeneral.CLIENTES.FieldByName('CLI_ESP').asstring;
        Edit3.Text:=dGeneral.CLIENTES.FieldByName('CLI_RAZ').asstring;
        Edit4.Text:=dGeneral.CLIENTES.FieldByName('CLI_DOM').asstring;
        Edit5.Text:=dGeneral.CLIENTES.FieldByName('CLI_DNI').asstring;
        Edit6.Text:=dGeneral.CLIENTES.FieldByName('CLI_TE1').asstring;
		  hay_dtot := dGeneral.CLIENTES.FieldByName('CLI_DTOT').asBoolean;
		  hay_dtog := dGeneral.CLIENTES.FieldByName('CLI_DTOG').asBoolean;

          If Modo.itemIndex=1 then
          begin
	        { Plantilles client }
            if not dGeneral.CliPlan.locate('Cliente'+';'+'Serie',vararrayof([Edit2.text,Edit1.Text]),[]) then
            begin
            Missatge(mS(125)+' '+ Edit2.text+' Serie '+Edit1.Text+' '+ Ms(338), Ms(105), Application, mb_ok+mb_iconHand);
            Edit2.setfocus;
            Exit;
            end;
                Gridlin.Top:=112;
    	    	Gridlin.Height:=164;
                    Panel7.Visible:=True;
                Q:=Tquery.create(nil);
    	   	    try
                    Q.DatabaseName:='FACWIN';
                    Q.SQL.add('select * FROM CliPlan WHERE Cliente='+ Edit2.Text +' AND (Serie= "'+ Edit1.Text +'")');
                    Q.Open;
                    except
        	    Q.free;
	            end;

	         while not Q.Eof do
                 begin
                 if Q.fieldbyname('plantilla').asString<>'' then
    	         begin
                 NomSpeed := (FindComponent('viaje'+Q.fieldbyname('plantilla').asString) as TSpeedButton);
            	 NomSpeed.visible:=True;
                 NomSpeed.Tag:=Q.fieldbyname('plantilla').asInteger;
                 end;
    		     Q.Next;
                 end;
            	 Q.free;
                 Panel6.Enabled:=False;
           end;
        end
        else
        begin
       	Missatge(Ms(125)+' '+ Edit2.text+' '+ Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
        Edit2.setfocus;
        end;
end;


procedure TFRMALBARA.Edit2Exit(Sender: TObject);
begin
MostrarClient;
end;



procedure TFRMALBARA.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);

   if (key = #27)  then
   begin
    Panel6.Enabled:=True;
    Edit2.OnExit:=nil;
    Edit1.setfocus;
   end;
end;


procedure TFRMALBARA.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (Ord(key) = 40)  then
perform(wm_nextdlgctl,0, 0);
if (Ord(key) = 38)  then
perform(wm_nextdlgctl,1,0);
end;



procedure TFRMALBARA.FormClose(Sender: TObject; var Action: TCloseAction);
begin
MaxAlb.Free;
CierraData(DMalbaran);
action:=CaFree;
frm_general.pant_alb:=False;
end;




procedure TFRMALBARA.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFRMALBARA.GridLinEnter(Sender: TObject);
begin
BtnBuscar.Datasource:=Dgeneral.DataArt;
BtnBuscar.Camps.Clear;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+2 '+Ms(34));
BtnBuscar.Field := dGeneral.Articulo.Fields[2];
  Panel6.Enabled:=False;
  KeyPreview:=False;
  Gridlin.Col:=2;
end;


procedure TFRMALBARA.CrearQuery;
var
Q:Tquery;
begin
MaxAlb.clear;
Screen.Cursor := crHourGlass;

Q:=Tquery.create(nil);
        try
       	   Q.DatabaseName:='facwin';
           Q.SQL.Add('SELECT ALB_CLAVE,ALB_NUM,ALB_VIA,ALB_FACT FROM Albcab');
           Q.SQL.add('WHERE ALB_CLI='+ Edit2.Text +' AND (ALB_SERIE = "'+ Edit1.Text +'")'  );
           Q.sql.add('AND (ALB_FEC= "'+FormatDateTime('mm/dd/yyyy',strtodate(dbedit1.text))+'")');
           Q.sql.add('Order By ALB_VIA,ALB_NUM');
           Q.Open;
        except
        Q.free;
        end;
    Screen.Cursor := crDefault;

           while not Q.Eof do
           begin
           if (Q.fieldbyname('ALB_FACT').asstring<>'') then
           label25.visible:=True;     {albara facturat}

           MaxAlb.add( Q.fieldbyname('ALB_VIA').asString+Q.fieldbyname('ALB_CLAVE').asString );
               if Q.RecordCount<=9 then
   	       MostrarAlbara(Q.fieldbyname('ALB_CLAVE').asString,'0');
           Q.Next;
           end;
    Q.free;

    if label25.visible then     {albara facturat}
    Missatge(Ms(257),Ms(105)+' - No Modificable', Application, mb_ok+mb_iconHand);
end;




procedure TFRMALBARA.GridLinKeyPress(Sender: TObject; var Key: Char);
begin
       if (key = #27) then
	   begin
   	   key:=#0;
	      if Modo.ItemIndex=0 then
              Grabar(True)
              else
              Grabar(False);
       end;

        if (key = #9) and (Gridlin.Col=1) then
        begin
   	Gridlin.Col:=2;
        Exit;
        end;

         if (Gridlin.Col=1) then
	 begin
   	  key:=#0;
         Exit;
    	 end;
          { Controla que s´entrin numeros,decimal,Supr o el - }
  	  if (not (key in ['0'..'9', DecimalSeparator, #8,'-']))
              or (GridLin.Col=0) and (key in [ DecimalSeparator,'-']) then
	  begin
	  key:=#0;
	  Exit;
	  end;

        if Ini_editar=true then
          { Inicio de la Edición }
          begin
          Ini_editar:=false;
          Gridlin.Cells[Gridlin.Col,Gridlin.Row]:=key;
          end
	  else
          begin
       	    if Gridlin.Col>1 then
   	    key:= ValidaNum(key,GridLin.Cells[gridLin.col,GridLin.Row],canDec,canMax);
          end;
end;


procedure TFRMALBARA.GridLinKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if Gridlin.Rowcount<>Gridlin1.Rowcount then
Gridlin1.RowCount:=Gridlin.Rowcount;

     Case key of
	    45:	BtnInsertClick(Self);
         113: begin
          {  Tecla F2 }
             key:=0;
          	 if (Gridlin.Col=0) then
             begin
        		BtnBuscar.SearchBtnClick(FRMALBARA);
                 if btnBuscar.retorna <> '' then
                 begin
                 btnbuscar.retorna:='';
                 MostrarDescripcioArticle(GridLin.Row);
                 end;
             end;
	     end;
     end;
end;



procedure TFRMALBARA.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
	if key=#27 then
	close;
end;



procedure TFRMALBARA.dbedit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconhand);
cap_correcte:=False;
end;


procedure TFRMALBARA.dbedit1Exit(Sender: TObject);
begin
label11.caption:=Ms(24+DayofWeek(strTodate(dbedit1.text)));
 if Modo.itemIndex=0 then
 begin
   { Ver Albaranes }
 If Edit2.text='' then
 begin
 Edit2.setfocus;
 Exit;
 end;
     CrearQuery;
   	   if (MaxAlb.Count=0) or (MaxAlb.Count>9) then
	   begin
	     if (MaxAlb.Count=0) then  //No hi ha dades
       	     missatge(Ms(229),Ms(105),application,mb_ok +MB_ICONExclamation)
             else                     //Hi ha mes de 9 alb.
	     missatge(Ms(233),Ms(105),application,mb_ok +MB_ICONExclamation);
       Edit2.setfocus;
       end
       else
	  begin
	  GridLin.Enabled := True;
          GridLin.RowCount:=Gridlin.Rowcount+1;
	  Gridlin.Setfocus;
	  end;
  end;
end;


procedure TFRMALBARA.BtnHelpClick(Sender: TObject);
begin
Application.HelpCommand(help_context,HelpContext);
end;



procedure TFRMALBARA.FormCreate(Sender: TObject);
Begin
AbreData( TDMalbaran,DMAlbaran) ;
BuscaClien;
  totMax:=15;
  {**** Nº decimals i enter per la Quantitat/Devol.****}
  canDec:=Bases.empresa.fieldbyname('em_cand').value;
  canMax:=canDec+bases.empresa.fieldbyname('em_cane').asinteger;
  if (canDec>0) then
  canMax:=canMax+1;
 {**** Nº decimals i enter per al Preu ****}
  pvDec:=bases.empresa.fieldbyname('em_pvd').value;
  pvMax:=pvDec+bases.empresa.fieldbyname('em_pve').asinteger;
	if (pvDec>0) then
    pvMax:=pvMax+1;

    MaxAlb:=TStringList.Create;
	cap_correcte:=True;
    Dbedit1.text:=datetostr(date);
    Label2.Caption := Ms(197);
    Label3.Caption := Ms(125);
    label7.caption:= Ms(325);
    label8.caption:= 'Total Dev.';
    Taula:=Dmalbaran.DataCab.dataset as ttable;
    Tlineas:=Dmalbaran.Datalin.dataset as ttable;
    Taula1:=Dgeneral.DataArt.dataset as ttable;

GridLin.Cells[0,0]:=Ms(0);
GridLin.Cells[1,0]:=Ms(34);
MOdo.Items.Add(MS(198));
MOdo.Items.Add('Plantilla');
MOdo.ItemIndex:=0;
Caption:=Ms(326);
    BtnInf.Hint := Ms(333)+' Alt-D';
    BtnInsert.Hint:= Ms(280);
    BtnCancel.Hint := Ms(287)+' Alt-C';
    Bases.Gserie.First;
Edit1.KeyValue := Bases.Gserie.Fields[0].asString;
Edit2.OnExit:=nil;

 Bases.Gserie.First;

dGeneral.PLANALB.First;
	while not dGeneral.PLANALB.Eof do
	begin
	NomSpeed := (FindComponent('viaje'+dGeneral.PLANALB.fieldbyname('G_cod').asString) as TSpeedButton);
    NomSpeed.Caption:='&'+dGeneral.PLANALB.fieldbyname('G_cod').asString+' '+dGeneral.PLANALB.fieldbyname('G_Des').asString;
	dGeneral.PLANALB.Next;
    end;
end;




procedure TFRMALBARA.GridlinGetCellAlignment(Sender: TObject; ARow,
  ACol: Integer; var HorAlignment: TAlignment;
  var VerAlignment: TVerticalAlignment);
begin
if Arow=0 then
HorAlignment:=taCenter
else
  begin
	 if (Acol=0) or (Acol=1) then
	 HorAlignment:=taLeftJustify
	 else
	 HorAlignment:=taRightJustify;
  end;
end;



procedure TFRMALBARA.GridlinGetCellColor(Sender: TObject; ARow,
  Acol: Integer; AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
begin
    if (Arow=0) then
    Afont.Color:=Clwhite
    else
    begin
      if ( (Acol/2) <> int( (Acol/2)) ) and  (Acol>1)  then
       { es una Devolución, números pares }
	    Afont.Color:=$000000E8
        else
        Afont.Color:=ClBlack;
    end;

    if (Arow>0) and (gdFocused in AState)   then
	begin
	ABrush.color:=$00D96C00;
	Afont.Color:=Clwhite;
    end;
end;




procedure TFRMALBARA.GridlinAfterEdit(Sender: TObject; col, row: Integer);
begin
Ini_Editar:=false;
    if Col =0 then begin
      if (Gridlin.Cells[1,Row]<>'') and (art_ant='') then
      		 {no deja cambiar EL TEXTO libre}
      begin
      Gridlin.Cells[Col,Row]:=art_Ant;
      Gridlin.Col:=0;
      end
      else
      begin
      Gridlin.Cells[Col,Row]:= copy(Gridlin.Cells[Col,Row],1,6);
      MostrarDescripcioArticle(Row);
      end;
    end;

    if (Col>1) then
    Gridlin.Cells[Col,Row]:= FormatNum(2,Gridlin.Cells[Col,Row],canDec,canMax);
end;



procedure TFRMALBARA.GridlinBeforeEdit(Sender: TObject; col, row: Integer);
begin
if col=0 then
art_ant:=Gridlin.Cells[col,row];
Ini_Editar:=true;
end;



procedure TFRMALBARA.Edit1Enter(Sender: TObject);
begin
    Edit2.OnExit:=Edit2Exit;

Label25.Visible:=False;
keypreview:=True;
    label11.caption:='';
    label1.caption:='';
    label5.caption:='';
    label9.caption:='';
	Edit3.Text:='';
	Edit4.Text:='';
	Edit5.Text:='';
	Edit6.Text:='';
    Ini_Editar:=False;
GridLin.Enabled := False;
   	Gridlin.Height:=288;
  	Gridlin.Top:=75;
Panel7.Visible:=False;
   BorraViaje(True);
end;



procedure TFRMALBARA.BorraViaje(todo:Boolean);
var
I:integer;
begin
 for I:=1 to 9 do
 begin
 NomSpeed := (FindComponent(('viaje'+inttostr(I))) as TSpeedButton);
 if todo then
 NomSpeed.visible:=false;
 NomSpeed.Enabled:=True;
 end;
end;



procedure TFRMALBARA.BtnInsertClick(Sender: TObject);
begin
If gridlin.enabled=true then
    if Missatge(Ms(280)+' linea ?',Ms(105), Application,mb_yesno + mb_iconquestion)=6 then
    begin
    Gridlin.RowCount:=Gridlin.RowCount+1;
    Gridlin1.RowCount:=Gridlin1.RowCount+1;
    Gridlin.Row:=Gridlin.RowCount-1;
    end;
end;




procedure TFRMALBARA.GridlinSelectCell(Sender: TObject; ACol,
  ARow: Integer; var CanSelect: Boolean);
var
Totcan,Totdev:real;
Ncol:integer;
begin
TotCan:=0;
TotDev:=0;
 Ncol:=2;
    label1.Caption:=Gridlin.Cells[0,Arow]+' - '+Gridlin.Cells[1,Arow];
    while Ncol<= Gridlin.ColCount  do
    begin
    Gridlin.Cells[Ncol,Arow]:= FormatNum(2,Gridlin.Cells[Ncol,Arow],canDec,canMax);
     Gridlin.Cells[Ncol+1,Arow]:= FormatNum(2,Gridlin.Cells[Ncol+1,Arow],canDec,canMax);
    totCan:=totCan + strtofloat( Gridlin.Cells[NCol,ARow] ) ;
    totDev:=totDev + strtofloat( Gridlin.Cells[NCol+1,ARow] ) ;
    Ncol:=Ncol+2;
    end;
    label5.caption:= FloatToStrF(totCan,ffNumber,12,CanDec);
    label9.caption:= FloatToStrF(totDev,ffNumber,12,CanDec);
end;



procedure TFRMALBARA.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFRMALBARA.Edit2KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
  if( key=113) then
  begin
  key:=0;
  BtnBuscar.SearchBtnClick(Self);
  end;
end;


procedure TFRMALBARA.BtnInfClick(Sender: TObject);
var
	nl:Integer;
	clave:string;
	NomButt:TspeedButton;
begin
if not Gridlin.Focused then
Exit;
        for nl:=0 to MaxAlb.Count -1 do
        begin
   	       	NomButt:= (FPlanAlb.FindComponent('viaje'+Inttostr(nl+1)) as TSpeedButton);
         	NomButt.visible:=True;
		NomButt.caption:='Serie '+Copy(MaxAlb.Strings[NL],2,1)+' ALB '+Copy(MaxAlb.Strings[NL],3,12)+#13+
		            Ms(324)+' &'+Copy(MaxAlb.Strings[NL],1,1);
           	NomButt.Tag:=nl+1;
         end;
    	 	FPlanAlb.caption:=Edit3.Text;
    		FPlanAlb.ShowModal;

        if (FPlanAlb.NumPart <>0) then        { Datos Albarán }
            { Busca el número de Albarán }
        begin
		Clave:= copy( MaxAlb.Strings[FPlanAlb.NumPart-1],2,12);
	    if Taula.locate('Alb_clave', Clave ,[]) then
            begin
            Taula.Edit;
		       FconAlb:=TFconAlb.create(self);
		       FconAlb.Panel1.Enabled:=False;
		       FconAlb.DBEditDate1.Enabled:=False;
		with FconAlb do
        	try
	        showmodal;
    	    	finally
	        free;
    	        end;
            Taula.Post;
            end;
        end;
   Gridlin.Setfocus;
end;



procedure TFRMALBARA.viaje1Click(Sender: TObject);
var
num_alb,Clave,plantill:string;
n:integer;
hay_datos:boolean;
begin
Grabar(False);
hay_datos:=False;
Label25.Visible:=False;

(Sender As TSpeedButton).Enabled:= False;

MaxAlb.clear;
plantill:= inttostr( ( Sender As TSpeedButton).Tag );

  if dGeneral.CliPlan.locate('Cliente'+';'+'Plantilla'+';'+'Serie',vararrayof([Edit2.Text,plantill,Edit1.text]),[]) then
  begin
  	    for n:=1 to 9 do
	    begin
	    	if (dGeneral.CliPlan.fieldbyname('ALB'+Inttostr(n)).asInteger<>0) then
        	begin
		    num_alb :=dGeneral.CliPlan.fieldbyname('ALB'+Inttostr(n)).asString;
		    Clave :=Edit1.Text+num_alb;

                    //  {Busca l'albarà per saber si està facturat}
                if (Taula.locate( 'ALB_CLAVE', Edit1.text+num_alb,[]))
                   and (Taula.fieldbyname('ALB_FACT').asstring<>'') then
                Label25.Visible:=True;

    	        if Tlineas.Locate('LIN_CLAVE',Clave,[]) then
                Begin
                MaxAlb.add( inttostr(n)+Clave);
	   	MostrarAlbara(Clave,inttostr(n));
                hay_datos:=True;
                end;
	        end;
	    end;
  end;
	  if not hay_datos then
          GridLin.Enabled := False
	  else
		  begin
		  GridLin.Enabled := True;
		  Gridlin.RowCount:=Gridlin.RowCount+1;
		  GridLin.setfocus;
		  end;
end;


procedure TFRMALBARA.btnOkClick(Sender: TObject);
begin
    If Gridlin.focused then
    Grabar(True);

end;



procedure TFRMALBARA.FormShow(Sender: TObject);
begin
Edit1.setfocus;
end;



procedure TFRMALBARA.BtnCancelClick(Sender: TObject);
begin
Grabar(False);
end;


procedure TFRMALBARA.Edit2Enter(Sender: TObject);
begin
BuscaClien;
end;



procedure TFRMALBARA.BuscaClien;
begin
    BtnBuscar.Datasource:=dGeneral.DataCli;
    BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := dGeneral.Clientes.Fields[1];
end;


end.

