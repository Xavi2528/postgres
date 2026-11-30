unit AlbElab;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,  DBGrids, DBCGrids, IniFiles, Utils,
  Editdate, Menus, buscar1, EditGrid;

type
  TFrmElab = class(TForm)
    BtnSalir: TSpeedButton;
    BtnImp: TSpeedButton;
    Panel1: TPanel;
    Panel2: TPanel;
    btnBuscar: Tbuscar1;
    BtnOk: TSpeedButton;
    Panel3: TPanel;
    Label1: TLabel;
    Panel6: TPanel;
    Label6: TLabel;
    BtnAnulaLin: TSpeedButton;
    BtnInsert: TSpeedButton;
    Edit1: TEdit;
    Gridlin: TEditGrid;
    Label4: TLabel;
    Edit2: TEdit;
    Panel8: TPanel;
    Label25: TLabel;
    Panel5: TPanel;
    Label2: TLabel;
    DbEdit1: TEditDate;
    Label11: TLabel;
    Label3: TLabel;
    Btnbuscar1: Tbuscar1;
    Panel7: TPanel;
    BtnAnular: TSpeedButton;
    btntools: TSpeedButton;

    procedure MostrarPlan(num:string);
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure GridLinEnter(Sender: TObject);
    procedure GridLinKeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure GridLinKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Edit1Enter(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure dbedit1Exit(Sender: TObject);
    procedure Edit1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBEdit1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnAnulaLinClick(Sender: TObject);
    procedure BtnInsertClick(Sender: TObject);
    procedure GridlinGetCellAlignment(Sender: TObject; ARow, ACol: Integer;
      var HorAlignment: TAlignment; var VerAlignment: TVerticalAlignment);
    procedure GridlinGetCellColor(Sender: TObject; ARow, Acol: Integer;
      AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
    procedure GridlinBeforeEdit(Sender: TObject; col, row: Integer);
    procedure GridlinAfterEdit(Sender: TObject; col, row: Integer);
    procedure btnBuscarClick(Sender: TObject);
    procedure BtnOkClick(Sender: TObject);
    procedure FormShow(Sender: TObject);
    procedure Edit2Exit(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
    procedure btntoolsClick(Sender: TObject);
   private
    { Private declarations }
   plantilla:string;
   art_ant:string;
   coln,buttong:Integer;
   Ini_editar,cap_correcte,Ctrl : boolean;
   buscar1,lock,tancant:boolean;
    Tlineas,Taula:TTable;
    procedure Grabar;
    procedure GrabarLinies;
    procedure SourceCapcalera;
    procedure CapcaleraCorrecte;
    procedure Inicializar;
    procedure MostrarClient(pos:integer;avisa:boolean);
    public
    { Public declarations }
    canDec,canMax:integer;
 end;

var
	FrmElab: TFrmElab;

implementation

{$R *.DFM}
uses DataBases, Idiomas, General, DmAlbara, UCrear, DmGeneral,ImpElab,
     TRasElab;


procedure TFrmElab.SourceCapcalera;
begin
  if plantilla='P' then
  begin
  BtnBuscar.Datasource:=Dmalbaran.DataAlbPlan;
  BtnBuscar.Camps.Clear;
  BtnBuscar.Camps.Add('+0 '+Ms(0));
  BtnBuscar.Camps.Add('+1 '+Ms(34));
  BtnBuscar.Field := Taula.Fields[2];
  end
  else
  begin
  BtnBuscar.Datasource:=Dmalbaran.DataElabCab;
  BtnBuscar.Camps.Clear;
  BtnBuscar.Camps.Add('+0 '+Ms(0));
  BtnBuscar.Camps.Add('+2 '+Ms(197));
  BtnBuscar.Camps.Add('+5 '+Ms(198));
  BtnBuscar.Field := Taula.Fields[0];
  end;
end;



procedure tFrmElab.CapcaleraCorrecte;
begin
cap_correcte:=True;
      try
          strtodate(DBEdit1.Text);
      except
        cap_correcte:=False;
      end;
          if not cap_correcte then
   	  dbedit1.SetFocus;
end;


procedure TFrmElab.Mostrarclient(pos:integer;avisa:boolean);
begin
  if (GridLin.Cells[0,pos]='') or not(Dgeneral.CLIENTES.Locate('CLI_COD',copy(GridLin.Cells[0,pos],1,6),[])) then
  begin
  Missatge(Ms(125)+' '+GridLin.cells[0,pos]+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconexclamation);
           GridLin.Cells[0,pos]:=art_ant;
           Gridlin.Col:=0;
	   Gridlin.Row:=pos;
    Exit;
 end;
   Gridlin.Cells[1,pos]:=Dgeneral.CLIENTES.FieldByName('cli_raz').AsString;
       if Gridlin.Cells[2,pos]='' then      {Serie}
       Gridlin.Cells[2,pos]:=Bases.Gserie.fieldbyname('G_COD').asstring;
       if Gridlin.Cells[3,pos]='' then      {Viaje}
       Gridlin.Cells[3,pos]:='1';
 Gridlin.Col:=2
end;



procedure TFrmElab.GrabarLinies;
var
num_lin,l,i : integer;
begin
  Tlineas.refresh;
  Tlineas.locate('LIN_DOC',Edit1.Text,[]);

    with Gridlin do
    begin
       	i:=1;
        num_lin:=1;

        while i <= RowCount-1 do
        begin
            	if (Cells[0,i]<>'') then   {mira el cliente}
                begin
                    if (Tlineas.FieldByName('LIN_DOC').ASString<>Edit1.Text)
                    or (Tlineas.EOF) or (Buscar1=False) then
                    begin
          	        Tlineas.append;
                    Tlineas.FieldByName('LIN_DOC').AsString := Edit1.Text;
                    end
                    else
          	        Tlineas.Edit;
                    Tlineas.FieldByName('LIN_FEC').AsString := dbedit1.Text;
    	            Tlineas.FieldByName('LIN_NUM').AsInteger := num_lin;
    	            Tlineas.FieldByName('LIN_CLI').AsString :=Cells[0,i];
                        { Modificado el 24/01/02 }
                    Tlineas.FieldByName('LIN_SERIE').asstring:=Cells[2,i];
                    Tlineas.FieldByName('LIN_VIA').AsString :=Cells[3,i];
   		        for l:=1 to 36 do
		        Tlineas.FieldByName('LIN_C'+Inttostr(l)).asstring:=Cells[l+3,i];
 	             try
		     Tlineas.post;
        	     except
                     Missatge(Ms(231), Ms(105), Application, mb_ok+mb_iconHand);
		     Tlineas.post;
            	     end;
             INC(num_lin);
	    Tlineas.Next;
          end;
	      	i:=i+1;
       end;
             if buscar1 then
             begin
	       while ( Tlineas.FieldByName('LIN_DOC').AsString = Edit1.Text)
                 and ( Tlineas.FieldByName('LIN_NUM').asInteger>=num_lin) do
               Tlineas.Delete;
             end;
       end;
end;



procedure TFrmElab.Grabar;
var
nl:integer;
hay_lineas:boolean;
begin
buttong:=0;
hay_lineas:=false;
    for  nl:=1 to Gridlin.RowCount-1 do
    begin
    if Gridlin.Cells[1,nl]<>'' then
    hay_lineas:=true;
    end;
  { Si no está bloqueado o Ctrl=true o hay lineas, realiza la pregunta}
      if not(lock) and (ctrl=true) and (hay_lineas) then
      buttong:=missatge(Ms(107),Ms(105),application,mb_yesno +MB_ICONQUESTION);

        if (buttong = 6) then
        begin
	    if not buscar1 then
            begin
               if (trim(Edit1.text)='') then
               begin
               Dmalbaran.Telabcab.refresh;
               Dmalbaran.Telabcab.last;
               Edit1.Text:=Inttostr(Dmalbaran.Telabcab.fieldbyname('LIN_DOC').asInteger+1);
	       end;
    	        Label4.Caption := Ms(288)+' '+ EDit1.text;
		Taula.FieldByName('LIN_DOC').AsString := edit1.Text;
	    end;
       		Taula.FieldByName('alb_fec').AsString := DBedit1.Text;
               	Taula.FieldByName('alb_plan').asstring:=Edit2.Text;
                try
                   Taula.Post;
	           GrabarLinies;
                except
                buttong:=0;
                end;
        end;
          if buttong<>6 then
          Taula.Cancel;

    DBEdit1.OnExit:=nil;
    Panel3.enabled:=true;
    Edit1.Enabled:=True;
    Edit1.setfocus;
end;


procedure TFrmElab.MostrarPlan(num:string);
var
L,I:integer;
begin
  {  Muestra Cabecera Plantilla }
  if plantilla='E' then
  DmAlbaran.ALBPLAN.locate('LIN_DOC',Edit2.Text,[]);

    for I:=1 to 36 do
    Gridlin.Cells[I+3,0]:=Dmalbaran.AlbPlan.FieldByName('ALB_D'+inttostr(I)).asstring;

  { Muestra Lineas Plantilla/Hoja Elaboración }
	  Tlineas.refresh;
	  Tlineas.locate('LIN_DOC',num,[]);
      I:=1;
    while not(Tlineas.eof) and (Tlineas.FieldByName('LIN_DOC').AsString = num) do
    begin
    Gridlin.Cells[0,I]:=Tlineas.FieldByName('LIN_CLI').AsString;
    Gridlin.Cells[2,I]:=Tlineas.FieldByName('LIN_SERIE').asstring;
    Gridlin.Cells[3,I]:=Tlineas.FieldByName('LIN_VIA').asstring;

    MostrarClient(I,False);
           for l:=1 to 36 do
           Gridlin.Cells[l+3,I]:=Tlineas.FieldByName('LIN_C'+Inttostr(l)).asstring;
    Tlineas.Next;
	INC(i);
        Gridlin.RowCount := Gridlin.RowCount +1;
    end;

  { No ensenya l'útima data que visualitza així crea 1 línea buida }
  Gridlin.RowCount := Gridlin.RowCount +1;
  GridLin.Row:= GridLin.RowCount-1;
	  GridLin.Col:=Coln;

    if GridLin.RowCount>2 then
    GridLin.RowCount := GridLin.RowCount - 1;
end;



procedure TFrmElab.control(Sender: TObject);
begin
Edit1.Enabled:=False;
Ctrl:=True;
Lock:=false;
buscar1:=False;
Label4.Caption := 'Alta '+ Ms(288);
panel8.visible:=False;
Panel6.Enabled:=False;

    if Edit1.text<>'' then
    begin
    btnbuscar.retorna:='';
    Taula.refresh;
    buscar1:= Taula.locate( 'LIN_DOC', Trim(Edit1.text),[]);
		if buscar1=True then
		begin
	        try
	        Taula.edit;
                label3.caption:=Taula.fieldbyname('ALB_TIT').asstring;
	        except
        	lock:=True;
                panel8.visible:=True;
	        end;
	    	   if lock then
          	   Missatge(Ms(150)+' '+Ms(157),Ms(105), Application, mb_ok+mb_iconHand);
              Label4.Caption := Ms(288)+' '+ EDit1.text;
        	    Dbedit1.text:=Taula.fieldbyname('ALB_FEC').asstring;
        	    Edit2.text:=Taula.fieldbyname('ALB_PLAN').asstring;
    	     MostrarPlan(Edit1.Text);
                         { NO MODIFICABLE }
                   if (plantilla='E')
                      and (Taula.fieldbyname('ALB_TALB').asString<>'') then
                   begin
                     Panel8.visible:=True;
                     lock:=True;
                        if  missatge(Ms(447),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
			begin
			Taula.Edit;
                        Taula.fieldbyname('ALB_TALB').asstring:='';
                        Taula.Post;
                           missatge(Ms(448),Ms(105),application,mb_ok+mb_iconExclamation);
		        end;
                   end;
           end;
   end;

  if not buscar1 then
  begin
       if plantilla='P' then  { Plantilla Inexistente }
       begin
	Edit1.Enabled:=True;
	Ctrl:=True;
	   Missatge(Ms(0)+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconHand);
        Edit1.setfocus;
        end
        else
        begin
        Taula.append;
        Panel6.Enabled:=True;
        end;
  end;
end;



procedure TFrmElab.FormKeyPress(Sender: TObject; var Key: Char);
begin
    if (key = #13) then
    begin
      	GridLin.Enabled := True;
        perform(wm_nextdlgctl,0, 0);
        key:= #0;
    end;

   	if (key = #27) then
	begin
        { No ha passat per la funció Control }
           if not(ctrl) then
        	close
 	    else
                begin
        	if buscar1=True then
      		   { ESC a la Capcalera , abans de grabar comprova si es correcta }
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




procedure TFrmElab.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
  if (Ord(key) = 40) then
  perform(wm_nextdlgctl,0, 0);
  if (Ord(key) = 38) then
  perform(wm_nextdlgctl,1,0);
end;



procedure TFrmElab.FormClose(Sender: TObject; var Action: TCloseAction);
var
	car:Char;
begin
	tancant:=True;
    {*** ha passat per la funció Control***** }
    if ctrl then
    begin
    CapcaleraCorrecte;
            if cap_correcte then
            begin
     	    car:=#27;
            GridLinKeyPress(Self,car);
            end
            else
            begin
            	tancant:=False;
            	action:=CaNone;
                exit;
            end;
    end;
 CierraData(DmAlbaran);
  Action := caFree;
end;




procedure TFrmElab.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmElab.BtnAnularClick(Sender: TObject);
begin
if not panel3.enabled then
Exit;
     if (edit1.text<>'') and (buscar1=True)   then
     begin
           if  missatge(Ms(444)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
	   begin
	   Taula.delete;
	   Edit1.enabled:=True;
	   Edit1.setfocus;
  	   end;
     end;
end;



procedure TFrmElab.GridLinEnter(Sender: TObject);
begin
If (not Ctrl) then
begin
Edit1.setfocus;
Exit;
end;
  CapcaleraCorrecte;
    if cap_correcte then
    begin
        Panel3.Enabled:=False;
       	KeyPreview:=False;
     GridLin.Row:=1;
    BtnBuscar.Datasource:= dGeneral.DataCli;
    BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := dGeneral.Clientes.Fields[1];
    end;
end;


procedure TFrmElab.GridLinKeyPress(Sender: TObject; var Key: Char);
begin
        if (key = #27) then
      	begin
        Key := #0;
               GridLin.Row:=1;
       		Grabar;
      	end;

        if (Gridlin.Col=1) then
        begin
      	key:=#0;
        Exit;
        end;

	    if (GridLin.Col=3) then   {Viatge}
	    begin
	 	if (not (key in ['1'..'9', #8])) then
              	begin
	       	key:=#0;
	        Exit;
	       	end;
	    end;


              { Controla que s´entrin numeros,decimal,Supr o el - }
    if (GridLin.Col>3) then
    begin
 	if (not (key in ['0'..'9', DecimalSeparator, #8,'-']))
             or (GridLin.Col=0) and (key in [ DecimalSeparator,'-']) then
       	begin
       	key:=#0;
        Exit;
       	end;
    end;

       if Ini_editar=True then        { Inicio de la Edición }
       begin
         Ini_editar:=false;
         Gridlin.Cells[Gridlin.Col,Gridlin.Row]:=key;
       end
       else
       begin
         if Gridlin.Col>3 then
	 key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],canDec,canMax);
	 if (GridLin.Col=3) or (GridLin.Col=2) then   {Viatge/Serie}
   	 key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],0,1);
       end;
end;



procedure TFrmElab.GridLinKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    case key of
    119: BtnAnulaLinClick(Self);
    45:	 BtnInsertClick(Self);

    113: begin
         key:=0;
	 if (Gridlin.Col=0) then
         begin
    	 BtnBuscar.SearchBtnClick(Self);
             if btnBuscar.retorna <> '' then
             begin
             btnbuscar.retorna:='';
                    if Gridlin.Col=0 then
        	    MostrarClient(GridLin.Row,True)
                else
                key:=9;
             end;
    	end;
    end;

    end;
end;



procedure TFrmElab.Edit1Enter(Sender: TObject);
begin
Inicializar;
SourceCapcalera;

end;


procedure TFrmElab.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',#8]) then
key:=#0;
end;


procedure TFrmElab.Edit1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    if key=113 then
    btnBuscarClick(Sender);
end;


procedure TFrmElab.DBEdit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconhand);
cap_correcte:=False;
end;


procedure TFrmElab.DBEdit1Exit(Sender: TObject);
begin
label11.caption:=Ms(24+DayofWeek(strTodate(dbedit1.text)));
end;


procedure TFrmElab.FormCreate(Sender: TObject);
Begin
AbreData( TDMalbaran,DMAlbaran);
Bases.Gserie.First;
     {**** Nº decimals i enter per la Quantitat/Devol.****}
  canDec:=bases.empresa.fieldbyname('em_cand').asInteger;
  canMax:=canDec+bases.empresa.fieldbyname('em_cane').asinteger;
	 if (canDec>0) then
 	 canMax:=canMax+1;
  tancant:=false;
  cap_correcte:=True;
  Label4.Caption:='';

Gridlin.ColWidths[40]:=-1;

BtnTools.Hint:='Crear '+Ms(198)+ ' Alt-D';

Gridlin.Cells[0,0]:='Cli.';
Gridlin.Cells[1,0]:=Ms(36);
Gridlin.Cells[2,0]:='SERIE';
Gridlin.Cells[3,0]:='VIA.';

 BtnBuscar1.Datasource:= Dmalbaran.DataAlbPlan;
 BtnBuscar1.Camps.Add('+0 '+Ms(0));
 BtnBuscar1.Camps.Add('+1 '+Ms(34));
 BtnBuscar1.Field := Dmalbaran.AlbPlan.Fields[2];
end;



procedure TFrmElab.BtnAnulaLinClick(Sender: TObject);
begin
   if Missatge(Ms(205)+' ?',Ms(105), Application,mb_yesno +mb_iconquestion+ mb_DefButton2)=6 then
   Gridlin.RemoveRow;
end;


procedure TFrmElab.BtnInsertClick(Sender: TObject);
var
lin_act:Integer;
begin
    if Missatge(Ms(206)+' ?',Ms(105), Application,mb_yesno + mb_iconquestion)=6 then
    begin
    lin_act:=gridlin.Row;
        gridlin.fixedcols:=0;
    Gridlin.Row:=lin_act;
    Gridlin.InsertRow;
    Gridlin.col:=0;
    end;
end;


procedure TFrmElab.Inicializar;
begin
 DBedit1.Text:=datetostr(date);
    panel8.visible:=false;
    DBEdit1.OnExit:=DBEdit1Exit;
    keypreview:=true;
    edit1.text:='';
    Edit2.text:='';
    Edit1.Enabled:=True;
    label11.caption:='';
    label3.caption:='';
    ctrl:=False;
    buscar1:=false;
    GridLin.Enabled := False;
    Gridlin.EmptyAll;
    GridLin.RowCount := 2;
end;


procedure TFrmElab.GridlinGetCellAlignment(Sender: TObject; ARow,
  ACol: Integer; var HorAlignment: TAlignment;
  var VerAlignment: TVerticalAlignment);
begin
if (Arow=0) or (Acol=0) then
HorAlignment:=taCenter
else
  begin
    if Acol=1 then
    HorAlignment:=taLeftJustify
    else
    HorAlignment:=taRightJustify;
  end;
end;


procedure TFrmElab.GridlinGetCellColor(Sender: TObject; ARow,
  Acol: Integer; AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
begin
    if (Arow>0) and (gdFocused in AState)   then
	begin
	ABrush.color:=$00D96C00;
	Afont.Color:=Clwhite;
    end;
end;


procedure TFrmElab.GridlinBeforeEdit(Sender: TObject; col, row: Integer);
begin
art_ant:=Gridlin.Cells[Col,Row];
Ini_Editar:=true;
end;



procedure TFrmElab.GridlinAfterEdit(Sender: TObject; col, row: Integer);
var
lin_act:Integer;
begin
Ini_Editar:=false;
    case Col of
       0:begin
         Mostrarclient(Row,True);
             if Gridlin.col=2 then  {el cliente es correcto }
             begin
             lin_act:=gridlin.Row;
               Gridlin.FixedCols:=coln;  //insertar en hoja elab. pone la columna del cliente fija
               Gridlin.col:=2;
               Gridlin.row:=lin_act;
             end;
         end;
       1: Gridlin.Cells[Col,Row]:= art_ant;  { tecla supr.}
       2: begin
           Bases.Gserie.Refresh;
            if (Gridlin.Cells[Col,Row]='') or not (Bases.Gserie.locate( 'G_cod',Gridlin.Cells[Col,Row],[])) then
            Gridlin.Cells[Col,Row]:= art_ant;
          end;
    end;
       if (col>3) and (Gridlin.Cells[0,Row]='')
            or (col=3) and (Gridlin.Cells[Col,Row]='')  then
       Gridlin.Cells[Col,Row]:= art_ant;
end;



procedure TFrmElab.btnBuscarClick(Sender: TObject);
var
car:Word;
begin
if Edit2.focused then
begin
btnbuscar1.SearchBtnClick(Self);
Exit;
end;
    if Gridlin.Focused then
    begin
    car:=113;
    GridLinKeyDown(Self,car,[]);
    end
    else
     begin
         if Edit1.Focused then
    	 Taula.refresh;
     btnbuscar.SearchBtnClick(Self);
     end;
end;




procedure TFrmElab.BtnOkClick(Sender: TObject);
begin
if (cap_correcte)  then
Grabar;
end;



procedure TFrmElab.FormShow(Sender: TObject);
begin
if plantilla='' then
begin
Inicializar;
dbedit1.text:=datetostr(date);

if frm_General.Actual then
begin
plantilla:='P';			{Plantilla}
Panel5.visible:=False;
Panel6.visible:=False;
Panel7.visible:=False;
       Taula:=Dmalbaran.AlbPlan;
       Tlineas:=Dmalbaran.AlbPlanl;
  coln:=0;
  caption:=Ms(441)+' Plantilla'+' '+Ms(444);
end
else                            {Hoja Elab.}
    begin
    Panel3.Color:=$00B3D7FF;
    plantilla:='E';
    Tlineas:=Dmalbaran.Elabora;
    Taula:=Dmalbaran.ElabCab;
    caption:=Ms(444);
    label1.caption:=Ms(444);
	coln:=2;
    end;

    Gridlin.FixedCols:=coln;
    Taula.append;
end;
end;


procedure TFrmElab.Edit2Exit(Sender: TObject);
begin
  if (Edit2.Text<>'') then
  begin
       if not (DmAlbaran.ALBPLAN.locate('LIN_DOC',Edit2.Text,[])) then
       begin
	  Missatge(Ms(0)+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconHand);
	  Edit2.setfocus;
       end
       else
	  begin
	  label3.caption:=DmAlbaran.ALBPLAN.fieldbyname('ALB_TIT').asstring;
               Tlineas:=Dmalbaran.AlbPlanl;
	   MostrarPlan(Edit2.Text);
	       Tlineas:=Dmalbaran.Elabora;
	  end;
  end;
end;



procedure TFrmElab.BtnImpClick(Sender: TObject);
begin
if (Edit1.text<>'') then
Exit;

FrmImpEla:=TfrmImpEla.create(self);
FrmImpEla.factura:=plantilla;
   with FrmImpEla do
        try
        showmodal;
        finally
        free;
        end;
end;



procedure TFrmElab.btntoolsClick(Sender: TObject);
begin
 if (edit1.text='') and (Ctrl=False) then
 begin
 FrmTrasElab:=TFrmTrasElab.create(self);
	with FrmTrasElab do
       	try
        showmodal;
  	finally
	free;
    	end;
 end;
end;




end.

