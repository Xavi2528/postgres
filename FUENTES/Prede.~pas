unit Prede;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Menus, Grids, EditGrid, DBCtrls, StdCtrls, buscar1, Buttons,
  ExtCtrls, DB, DBTables, Utils,Variants;

type
  TFrmPrede = class(TForm)
    BtnSalir: TSpeedButton;
    BtnAnular: TSpeedButton;
    Panel1: TPanel;
    Panel2: TPanel;
    Panel4: TPanel;
    Image1: TImage;
    MenuLinea: TPopupMenu;
    BtnOk: TSpeedButton;
    Panel3: TPanel;
    Label1: TLabel;
    Edit1: TEdit;
    Gridlin: TEditGrid;
    FabricaM: TMenuItem;
    Edit3: TEdit;
    Edit4: TEdit;
    Edit2: TEdit;
    Label6: TLabel;
    DbTipo: TDBLookupComboBox;
    Panel6: TPanel;
    BtnInsert: TSpeedButton;
    BtnAnulaLin: TSpeedButton;
    btnBuscar: Tbuscar1;
    VARIABLE21: TMenuItem;
    VARIABLE22: TMenuItem;
    VARIABLE41: TMenuItem;
    VARIABLE51: TMenuItem;
    VARIABLE61: TMenuItem;
    ANTERIOR1: TMenuItem;
    CUADRE1: TMenuItem;
    FormulaenNUMEROo1: TMenuItem;
    VARIABLE4Cont1: TMenuItem;
    VARIABLE5Sub1: TMenuItem;
    Label2: TLabel;
    CTA1: TMenuItem;
    Panel7: TPanel;
    Label3: TLabel;
    ComboIva: TDBLookupComboBox;
    Dbserie: TDBLookupComboBox;
    Label4: TLabel;
    Panel8: TPanel;
    Edit6: TEdit;
    Label5: TLabel;
    BtnCopia: TSpeedButton;
    Label7: TLabel;
    Edit7: TEdit;

    procedure MostrarLinAlbara(num:string;partida:boolean);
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
    procedure Edit1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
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
    procedure DbTipoKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure ANTERIOR1Click(Sender: TObject);
    procedure ComboBox1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure ComboBox1KeyPress(Sender: TObject; var Key: Char);
    procedure GridlinDblClick(Sender: TObject);
    procedure ComboIvaExit(Sender: TObject);
    procedure DbserieExit(Sender: TObject);
    procedure DbserieEnter(Sender: TObject);
    procedure ComboIvaEnter(Sender: TObject);
    procedure DbserieKeyPress(Sender: TObject; var Key: Char);
    procedure BtnCopiaClick(Sender: TObject);
    procedure Edit6Exit(Sender: TObject);
    procedure Edit7KeyPress(Sender: TObject; var Key: Char);
    procedure Edit7Exit(Sender: TObject);
    private
    { Private declarations }
  	saldo:real;
	art_ant:string;
    Act_Row,buttong:Integer;
   Ini_editar,cap_correcte,Ctrl : boolean;
    Inter:Boolean;
    buscar1,lock,tancant:boolean;
    DSource: TDatasource;
    NomDSource: TDatasource;
    Tlineas,Taula1,Taula: TTable;
    procedure Grabar;
    procedure GrabarLinies;
    procedure SourceCapcalera;
    procedure BusquedaArt;
    procedure Inicializar;
    procedure MostrarDescripcioArticle(Colg,posg:integer;AlbPartida:Boolean);
    procedure MostrarConce(colg,posg:Integer);
   public
    { Public declarations }
 end;

var
	FrmPrede: TFrmPrede;

implementation

{$R *.DFM}
uses DataBases, Idiomas, General, UCrear, DmGeneral,
      DmContab, Apuntes,RepGrup, ListPago;


{ Activa la taula de les capcaleres i col·loca els camps de busqueda }
procedure TFrmPrede.SourceCapcalera;
begin
   BtnBuscar.Datasource:=NomDSource;
    BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(34));
    BtnBuscar.Field := Taula.Fields[1];
end;


procedure TFrmPrede.MostrarDescripcioArticle(colg,posg:integer;AlbPartida:Boolean);
var
i:integer;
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

     if (not Taula1.Locate('G_COD',GridLin.Cells[Colg,posg],[])) then
     	begin
             Missatge(GridLin.cells[colg,posg]+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconexclamation);
             GridLin.Cells[Colg,posg]:=art_ant;
  	   		 Gridlin.Col:=Colg;
			 Gridlin.Row:=posg;
             Exit;
   		end;
  		Gridlin.Col:=Colg+1;
                for i:=5 to 9 do
               	begin
                if (Gridlin.Cells[i,posg]='') then
   	            Gridlin.Cells[i,posg]:='0';
       	        end;
end;



procedure TFrmPrede.GrabarLinies;
var
num_lin,i : integer;
begin
    i:=1;
    num_lin:=1;
Tlineas.Locate('LIN_CLAVE',Edit1.text,[]);

    with Gridlin do
    begin
            while (i <= RowCount-1) do
            begin
            	if (Cells[0,i]<>'') then
                begin
                if (Tlineas.FieldByName('LIN_CLAVE').ASString<>edit1.text)
	                    or (Tlineas.EOF) or (Buscar1=False) then
		Tlineas.append
                else
       	        Tlineas.Edit;
                Tlineas.FieldByName('LIN_DOC').AsString := Edit1.Text;
                Tlineas.FieldByName('LIN_CLAVE').AsString :=Edit1.Text;
                Tlineas.FieldByName('LIN_NUM').AsInteger := num_lin;
      		Tlineas.FieldByName('LIN_CTA').AsString := Cells[0,i];
                Tlineas.FieldByName('LIN_PAR').AsString := Cells[4,i];
                Tlineas.FieldByName('LIN_DES').AsString := Cells[1,i];
                Tlineas.FieldByName('LIN_FOR').AsString := Cells[2,i];
      	    	Tlineas.FieldByName('LIN_SER').AsString := Cells[3,i];
      	    	Tlineas.FieldByName('LIN_CEN').AsString := Cells[5,i];

	        if (Cells[5,i]='') or (not(dGeneral.Gcentro.Locate('G_cod',Cells[5,i],[]))) then
                begin
      	    	Tlineas.FieldByName('LIN_PRO').AsString :='' ;
      	    	Tlineas.FieldByName('LIN_DEP').AsString :='' ;
      	    	Tlineas.FieldByName('LIN_SEC').AsString :='' ;
                end
                else
                begin
      	    	Tlineas.FieldByName('LIN_PRO').AsString := dGeneral.Gcentro.fields[2].asstring;
      	    	Tlineas.FieldByName('LIN_DEP').AsString := dGeneral.Gcentro.fields[3].asstring;
      	    	Tlineas.FieldByName('LIN_SEC').AsString := dGeneral.Gcentro.fields[4].asstring;
                end;
                Tlineas.FieldByName('LIN_IVA').AsString := Cells[6,i];
                Tlineas.FieldByName('LIN_SERF').AsString := Cells[7,i];
                Tlineas.FieldByName('LIN_TRAS').AsString := Cells[8,i];
	                    try
			   Tlineas.post;
        	            except
                       	Missatge(Caption,Ms(105), Application, mb_ok+mb_iconHand);
			Tlineas.post;
            	        end;
	       	     num_lin:=num_lin+1;
    	        Tlineas.Next;
            	end;
		   i:=i+1;
         	end;
 (* Si hi han més linies al fitxer dels que s'han grabat eliminen *)
      if buscar1 = True then
      begin
	  while (Tlineas.FieldByName('LIN_CLAVE').AsString = Edit1.text)
           	 and (Tlineas.FieldByName('LIN_NUM').asinteger>=num_lin) do
	  Tlineas.Delete;
      end;
end;
end;



procedure TFrmPrede.Grabar;
var
nl:integer;
hay_lineas:boolean;
begin
buttong:=0;
hay_lineas:=false;
    for  nl:=1 to Gridlin.RowCount-1 do
    begin
    if Gridlin.Cells[0,nl]<>'' then
       hay_lineas:=true;
    end;

    if not(lock) and (ctrl=true) and (hay_lineas) then
    begin
       if Inter then
       buttong:=6
       else
       buttong:=missatge(Ms(107),Ms(105),application,mb_yesno +MB_ICONQUESTION);
    end;

    if (buttong = 6) then
    begin
      try
          if (not buscar1) and (Edit1.text='') then
          begin
	  Taula.refresh;
  	  Taula.last;
    	  Edit1.Text:=inttostr(Taula.FieldByName('G_cod').asinteger+1);
          end;
		  if (not buscar1) then
                  begin
	          Taula.append;
        	  Taula.fieldbyname('G_COD').asstring:=Edit1.text;
	          end;
             Taula.fieldbyname('G_TIP').Asstring:=dBtipo.keyvalue;
             Taula.fieldbyname('G_DES').Asstring:=edit2.text;
          Taula.post;
              Edit1.text:=Taula.fieldbyname('G_COD').asstring;
	  GrabarLinies;
      except
      end;
    end;

    Panel3.enabled:=true;
    EDIT1.enabled:=True;
    Edit1.setfocus;
end;


procedure TFrmPrede.MostrarLinAlbara(num:string;partida:boolean);
var
i:integer;
begin
I:=1;
Tlineas.Locate('Lin_clave', trim(num),[]);
{Muestra las lineas del Predefinido}
while (not(TLineas.Eof))
    and (Tlineas.FieldByName('LIN_CLAVE').AsString = trim(num)) do
begin
           with GridLin do
           begin
	  Cells[0,i]:=Tlineas.FieldByName('LIN_CTA').AsString;
       	  Cells[1,i]:=Tlineas.FieldByName('LIN_DES').AsString;
          Cells[4,i]:=Tlineas.FieldByName('LIN_PAR').AsString;
       	  Cells[2,i]:=Tlineas.FieldByName('LIN_FOR').AsString;
          Cells[3,i]:=Tlineas.FieldByName('LIN_SER').AsString;
          Cells[5,i]:=Tlineas.FieldByName('LIN_CEN').AsString;
          Cells[6,i]:=Tlineas.FieldByName('LIN_IVA').AsString;
          Cells[7,i]:=Tlineas.FieldByName('LIN_SERF').AsString;
          Cells[8,i]:=Tlineas.FieldByName('LIN_TRAS').AsString;
            i:=i+1;
            RowCount := RowCount +1;
           end;
   Tlineas.Next;
end;
    if GridLin.RowCount>2 then
    GridLin.RowCount := GridLin.RowCount - 1;
end;



procedure TFrmPrede.control(Sender: TObject);
begin
Edit1.Enabled:=False;
Ctrl:=True;
Lock:=false;
buscar1:=False;

   if Edit1.text<>'' then
   begin
   btnbuscar.retorna:='';
   buscar1:=  Taula.Locate('g_cod',trim(Edit1.text),[]);
		if buscar1 then
		begin
	        try
	        Taula.edit;
	        Panel8.visible:=False;
   	        except
	       	lock:=True;
	        end;
	    	   if lock then
       		   Missatge(Ms(150)+' '+Ms(157),Ms(105), Application, mb_ok+mb_iconHand);
    		edit2.text:=Taula.fieldbyname('g_des').asstring;
            dBtipo.keyvalue:=Taula.fieldbyname('g_tip').asstring;
    	MostrarLinAlbara(Edit1.Text,False);
   end;
   end;
      if (Panel8.visible) then
      Edit6.setfocus
      else
      Edit2.setfocus;
end;



procedure TFrmPrede.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
   	if (key = #27) then
	begin
        { No ha passat per la funció Control }
        if not(ctrl) then
        	close
 	    else
                begin
        	if buscar1=True then
             Grabar
             else
              begin
               { ESC a la Capcalera i com que es una alta Ctrl:=false }
                ctrl:=false;
       	      Grabar;
              end;
           end;
     end;
end;



procedure TFrmPrede.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if dbtipo.focused then
Exit;
 	if (Ord(key) = 40)  then
	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38)  then
	perform(wm_nextdlgctl,1,0);
end;



procedure TFrmPrede.FormClose(Sender: TObject; var Action: TCloseAction);
var
car:Char;
begin
  tancant:=True;
    if ctrl then
    begin
    car:=#27;
	GridLinKeyPress(Self,car);
    end;
CierraData(DMConta);
Action := caFree;
end;




procedure TFrmPrede.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmPrede.BtnAnularClick(Sender: TObject);
begin
if Gridlin.Focused then
Exit;
	if (edit1.text<>'') and (buscar1) then
	begin
	   If (lock) then
	   Exit;
	    if  missatge(Ms(239)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
        begin
	 try
         Tlineas.Locate('LIN_CLAVE',Edit1.text,[]);
	 while (Tlineas.FieldByName('LIN_CLAVE').AsString = Edit1.text) do
	 Tlineas.Delete;
       	     Taula.Delete;
	     Taula.refresh;
	 except
	 end;
	Edit1.Enabled:=true;
        Edit1.setfocus;
	 end;
      end;
end;



procedure TFrmPrede.GridLinEnter(Sender: TObject);
begin
If (not Ctrl) then
begin
Edit1.setfocus;
Exit;
end;
	if Panel7.Visible then //IVA
	begin
	Panel7.Visible:=false;
	Gridlin.col:=Gridlin.col+1;
	Exit;
	end;
    Panel3.Enabled:=False;
    Panel6.Visible:=True;
  	KeyPreview:=False;
   GridLin.Col:=1;
   GridLin.Row:=1;
   GridLin.Col:=0;
end;



procedure TFrmPrede.GridLinKeyPress(Sender: TObject; var Key: Char);
begin
    if (key = #27) then
    begin
    key:=#0;
   	Grabar;
    exit;
    end;

    If (Gridlin.Col =3)  then  {D/H}
    begin
    key:=#0;
    Exit;
    end;

  If gridlin.Col>5 then  {Contrapartida, pasa a la siguiente linea}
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

     If (Gridlin.Col =1) OR (Gridlin.col=2) then
     Exit;

   If (Gridlin.Col >4)  then
   begin
       { Controla que s´entrin numeros,decimal,Supr o el - }
		if (not (key in ['0'..'9', DecimalSeparator, #8,'+','-'])) then
		begin
		key:=#0;
		    Exit;
		end;
   end;

       if Ini_editar=True then
       { Inicio de la Edición }
        begin
             If (Gridlin.Col =2)  then
	      begin {controla que el primer digito sea N,+,C}
	         if not (key in ['N','n','C','c','+']) then
                 begin
     	         key:=#0;
	         Exit;
                 end;
	     end;
        Ini_editar:=false;
        Gridlin.Cells[Gridlin.Col,Gridlin.Row]:=key;
        end
        else
        begin
	       case Gridlin.Col of
	       5: key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],0,5);
           end;
        end;
end;



procedure TFrmPrede.GridLinKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
	case key of
    119: BtnAnulaLinClick(Self);
    45:	 BtnInsertClick(Self);

    113: begin
         key:=0;
	 if (Gridlin.Col<>2) and (Gridlin.Col<>3) then
         begin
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


procedure TFrmPrede.Edit1Enter(Sender: TObject);
begin
Inicializar;
SourceCapcalera;
end;


procedure TFrmPrede.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',#8]) then
key:=#0;
end;


procedure TFrmPrede.Edit1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
   if key=113 then
   btnbuscar.SearchBtnClick(Self);
end;



procedure TFrmPrede.FormCreate(Sender: TObject);
Begin
AbreData( TDMConta,DMConta);
NomDSource:=DmConta.DATAPrede;
bases.Bdiario.First;
dBtipo.keyvalue:=bases.bdiario.FieldByName('G_cod').asstring;
Label2.caption:=Ms(34);
 Taula:=Dmconta.Prede;
 Tlineas:=Dmconta.Predelin;
Inicializar;
 	Taula1:=DGeneral.Cuenta;
  	Label1.Caption :=Ms(402);
    tancant:=false;
 	cap_correcte:=True;
 	GridLin.Cells[0,0]:=Ms(380);
	GridLin.Cells[1,0]:=Ms(143)+' '+Ms(401);
	GridLin.Cells[2,0]:=MS(203);
	GridLin.Cells[3,0]:='D/H';
	GridLin.Cells[4,0]:='Contrapartida';
	GridLin.Cells[5,0]:=Ms(417);
	GridLin.Cells[8,0]:='Formula del Iva';

        Gridlin.ColWidths[6]:=0;
        Gridlin.ColWidths[7]:=0;

    Label6.Caption :=Ms(227)+' '+Ms(401);
   BtnAnular.Hint:= Ms(177)+Ms(402)+' Alt-B';
   caption:=Ms(392);
end;


procedure TFrmPrede.BtnAnulaLinClick(Sender: TObject);
begin
   if Missatge(Ms(205),Ms(105), Application,mb_yesno +mb_iconquestion+ mb_DefButton2)=6 then
   Gridlin.RemoveRow;
end;

     
procedure TFrmPrede.BtnInsertClick(Sender: TObject);
begin
    if Missatge(Ms(206)+' ?',Ms(105), Application,mb_yesno + mb_iconquestion)=6 then
    Gridlin.InsertRow;
end;



procedure TFrmPrede.Inicializar;
begin
inter:=False;
Edit2.text:='';
act_row:=0;
    Panel6.visible:=false;
    Panel8.visible:=false;
    keypreview:=True;
    edit1.text:='';
	Edit1.Enabled:=True;
    ctrl:=False;
    buscar1:=false;
    {  BorrarCalculs }
     Edit3.text:='';
     Edit4.text:='';
     saldo:=0;
    Gridlin.EmptyAll;
    GridLin.RowCount := 2;
end;



procedure TFrmPrede.GridlinGetCellAlignment(Sender: TObject; ARow,
  ACol: Integer; var HorAlignment: TAlignment;
  var VerAlignment: TVerticalAlignment);
begin
if (Arow=0) or (Acol=0) or (Acol=3) then
HorAlignment:=taCenter
else
  begin
  if Acol>4 then
  HorAlignment:=taRightJustify;
  end;
end;


procedure TFrmPrede.GridlinGetCellColor(Sender: TObject; ARow,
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


procedure TFrmPrede.GridlinBeforeEdit(Sender: TObject; col, row: Integer);
begin
art_ant:=Gridlin.Cells[Col,Row];
Ini_Editar:=true;
end;



procedure TFrmPrede.GridlinAfterEdit(Sender: TObject; col, row: Integer);
begin
Ini_Editar:=false;

    Case Col of
         0,4:begin
           Act_Row:=Row;
           Gridlin.Cells[Col,Row]:= copy(Gridlin.Cells[Col,Row],1,9);
   	       MostrarDescripcioArticle(Col,Row,False);
              if (Col=0) and (copy(Gridlin.Cells[0,Row],1,3)='472') or
	         (Col=0) and (copy(Gridlin.Cells[0,Row],1,3)='477') then
                 begin
	       	 Panel7.visible:=True;
      		 Dbserie.setfocus;
                 end;
           end;
         1 : MostrarConce(Col,Row);
         2 : begin
	        Gridlin.Cells[Col,Row]:=uppercase(copy(Gridlin.Cells[Col,Row],1,25));
			if Gridlin.Cells[Col,Row]='C' then
			Gridlin.Cells[Col,Row]:='CUADRE';
         	end;

	  5: begin
             if ( Gridlin.Cells[Col,Row]<>'') then
             begin
	         if (not(dGeneral.Gcentro.Locate('G_cod',Gridlin.Cells[Col,Row],[]))) then
    	         begin
        	 Missatge( Gridlin.Cells[Col,Row]+'  '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
            	 Gridlin.Cells[Col,Row]:= art_ant;
	         end;
              end;
           end;

   end;
end;




procedure TFrmPrede.MostrarConce(colg,posg:Integer);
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
       	 Gridlin.Cells[1,Posg]:= art_ant;
         Exit;
         end;
       conce:=dGeneral.GConce.fields[1].asstring;
   if pos('+',Gridlin.Cells[1,Posg])<>0 then
   conce:=conce+' '+Copy(Gridlin.Cells[1,Posg],pos('+',Gridlin.Cells[1,Posg])+1,40);
  Gridlin.Cells[1,Posg]:=conce;
except
end;
end;



procedure TFrmPrede.GridlinSelectCell(Sender: TObject; ACol,
  ARow: Integer; var CanSelect: Boolean);
begin
  Act_Row:=ARow;

  if Arow>0 then
  begin
     if (Gridlin.Cells[3,act_row]='') then
     Gridlin.Cells[3,act_row]:='D';
     if (Gridlin.Cells[2,act_row]='') then
     Gridlin.Cells[2,act_row]:='N'+inttostr(act_row);

        if (copy(Gridlin.Cells[0,act_row],1,3)='472')
	         or (copy(Gridlin.Cells[0,act_row],1,3)='477') then
         begin
         if Gridlin.Cells[6,act_row]<>'' then
         ComboIva.KeyValue:=Gridlin.Cells[6,act_row];
         if Gridlin.Cells[7,act_row]<>'' then
         Dbserie.KeyValue:=Gridlin.Cells[7,act_row];
         Edit7.Text:=Gridlin.Cells[8,act_row];
	 Panel7.visible:=True;
         end
        else
	 Panel7.visible:=False;
  end;

   if (ACol<>2) then
   begin
          Case ACol of
          0,4 : BusquedaArt;
          1:   Dsource:= dGeneral.DataGConce;
       	  5:   Dsource:= dGeneral.DataGCentro;
          end;
              if (Acol=1) or (Acol=5) then
              begin
  	      BtnBuscar.Datasource:= Dsource;
    	      BtnBuscar.Camps.Clear;
    	      BtnBuscar.Camps.Add('+0 '+Ms(0));
	      BtnBuscar.Camps.Add('+1 '+Ms(34));
	      BtnBuscar.Field := (BtnBuscar.DataSource.DataSet as TTable).Fields[1];
              end;
   end;

    if Gridlin.Cells[0,Arow]<>'' then
    begin
    If Taula1.Locate('G_COD',GridLin.Cells[0,Arow],[]) then
    begin
    Edit3.Text:=Taula1.FieldByName('g_DES').AsString;
    Edit4.Text:=Taula1.FieldByName('g_nom').AsString;
    end
    else
       begin
       Edit3.Text:='';
       Edit4.Text:='';
       end;
    end;
end;


procedure TFrmPrede.BusquedaArt;
begin
      	Dsource := DGeneral.Datacuenta;
    	BtnBuscar.Datasource:= Dsource;
        BtnBuscar.Camps.Clear;
      	BtnBuscar.Camps.Add('+0 '+Ms(380));
        BtnBuscar.Camps.Add('+1 '+Ms(36));
        BtnBuscar.Camps.Add('+2 '+Ms(2));
        BtnBuscar.Field := Taula1.Fields[1];
end;


procedure TFrmPrede.btnBuscarClick(Sender: TObject);
var
car:Word;
begin
    if Gridlin.Focused then
    begin
    car:=113;
    GridLinKeyDown(Self,car,[]);
    end
    else
    btnbuscar.SearchBtnClick(Self);
end;




procedure TFrmPrede.BtnOkClick(Sender: TObject);
begin
Inter:=true;
Grabar;
end;


procedure TFrmPrede.DbTipoKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (Ord(key) <> 40) and (Ord(key) <> 38)  then
key:=0;
end;


procedure TFrmPrede.ANTERIOR1Click(Sender: TObject);
begin
  if (Gridlin.col<2) OR (Gridlin.col=4) then
  Gridlin.Cells[Gridlin.Col,Gridlin.Row]:=MenuLinea.Items[((Sender As TMenuItem).Tag)].Caption;
end;


procedure TFrmPrede.ComboBox1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
Key:=0;
end;

procedure TFrmPrede.ComboBox1KeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmPrede.GridlinDblClick(Sender: TObject);
begin
	if (Gridlin.col=3) and (act_Row>0)  then
	begin
	    if Gridlin.cells[Gridlin.Col,act_Row]='D' then
		Gridlin.cells[Gridlin.Col,act_Row]:='H'
	    else
		Gridlin.cells[Gridlin.Col,act_Row]:='D';
	end;
end;


procedure TFrmPrede.ComboIvaExit(Sender: TObject);
begin
Gridlin.Cells[6,act_Row]:=ComboIva.KeyValue;
end;


procedure TFrmPrede.DbserieExit(Sender: TObject);
begin
Gridlin.Cells[7,act_Row]:=Dbserie.KeyValue;
end;


procedure TFrmPrede.DbserieEnter(Sender: TObject);
begin
If  (dbserie.Keyvalue='') or (dbserie.Keyvalue=null) then
dbserie.Keyvalue:=Bases.Gserie.fields[0].asstring;
end;


procedure TFrmPrede.ComboIvaEnter(Sender: TObject);
begin
If  (ComboIva.Text='') or (ComboIva.Text=null) then
ComboIva.Keyvalue:=Bases.Tiva.fieldbyname('G_COD').asstring;
end;


procedure TFrmPrede.DbserieKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
end;



procedure TFrmPrede.BtnCopiaClick(Sender: TObject);
begin
panel8.visible:=True;
end;


procedure TFrmPrede.Edit6Exit(Sender: TObject);
begin
  if (Edit6.text<>'') and  not(Taula.Locate('g_cod',Edit6.text,[])) then
  Missatge(Ms(402)+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconHand)
  else
    begin
    edit2.text:=Taula.fieldbyname('g_des').asstring;
    MostrarLinAlbara(Edit6.Text,False);
    end;
end;


procedure TFrmPrede.Edit7KeyPress(Sender: TObject; var Key: Char);
begin
if (key=#13) or (key=#27) then
Gridlin.setfocus;
end;

procedure TFrmPrede.Edit7Exit(Sender: TObject);
begin
Gridlin.Cells[8,act_Row]:=Edit7.text;
end;



end.

