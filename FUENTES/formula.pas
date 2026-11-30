unit Formula;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,  DBGrids, DBCGrids, IniFiles,
  Editdate, Menus, buscar1, EditGrid, Dbnum;

type
  TFrmForAlb = class(TForm)
    BtnSalir: TSpeedButton;
    BtnAnular: TSpeedButton;
    Panel1: TPanel;
    Panel2: TPanel;
    Panel4: TPanel;
    Image1: TImage;
    btnBuscar: Tbuscar1;
    BtnOk: TSpeedButton;
    Panel3: TPanel;
    Label1: TLabel;
    Label2: TLabel;
    Panel6: TPanel;
    Label6: TLabel;
    BtnAnulaLin: TSpeedButton;
    BtnInsert: TSpeedButton;
    Gridlin: TEditGrid;
    Label4: TLabel;
    Partida: TDBLookupComboBox;
    Edit7: TEdit;
    DbEdit1: TEditDate;
    Label3: TLabel;
    MenuLinea: TPopupMenu;
    GastoM: TMenuItem;
    Label10: TLabel;
    Label5: TLabel;
    Label7: TLabel;
    DBNum4: TDBNum;
    DBNum1: TDBNum;
    DBNum2: TDBNum;
    Label8: TLabel;
    DBNum3: TDBNum;
    Panel5: TPanel;
    Label13: TLabel;
    Label14: TLabel;
    Label15: TLabel;
    Label16: TLabel;
    DBNum5: TDBNum;
    DBNum6: TDBNum;
    DBNum7: TDBNum;
    Label9: TLabel;
    DBNum8: TDBNum;
    Label11: TLabel;
    Edit1: TEdit;
    BtnRec: TSpeedButton;
    DBEdit3: TDBEdit;
    DBEdit2: TDBEdit;
    DBEdit4: TDBEdit;
    DBEdit5: TDBEdit;
    DBNum17: TDBNum;
    Panel7: TPanel;
    Label12: TLabel;
    Edit3: TEdit;
    BtnBuscar1: Tbuscar1;
    Label17: TLabel;
    Btnbuscar2: Tbuscar1;
    BtnCont: TSpeedButton;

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
    procedure GridLinKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Edit1Enter(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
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
    procedure PartidaKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure PartidaKeyPress(Sender: TObject; var Key: Char);
    procedure MenuLineaChange(Sender: TObject; Source: TMenuItem;
      Rebuild: Boolean);
    procedure GastoMClick(Sender: TObject);
    procedure Edit3KeyPress(Sender: TObject; var Key: Char);
    procedure Edit3Exit(Sender: TObject);
    procedure BtnRecClick(Sender: TObject);
    procedure DBEdit5Exit(Sender: TObject);
    procedure BtnBuscar1Click(Sender: TObject);
    procedure BtnContClick(Sender: TObject);
 private
    { Private declarations }
    Art_ant:string;
    buttong:Integer;
    Ini_editar,cap_correcte,Ctrl : boolean;
    buscar1,lock:boolean;
    Tlineas,Taula1,Taula:TTable;
    procedure Grabar;
    procedure GrabarLinies;
    procedure CalcularTotal;
    procedure CapcaleraCorrecte;
    procedure Inicializar;
    procedure MostrarDescripcioArticle(pos:integer;AlbPartida:Boolean);
    procedure GrabaMenu( ItemM : Integer);
    procedure Recalcula;
   public
    { Public declarations }
 end;

var
	FrmForAlb: TFrmForAlb;

implementation

{$R *.DFM}

uses  Utils, Idiomas, DataBases, Ucrear,  DmGeneral;


procedure tFrmForAlb.CapcaleraCorrecte;
begin
 cap_correcte:=True;
     try
     strtodate(DBEdit1.Text);
     except
      cap_correcte:=False;
     end;
                If not cap_correcte then
                begin
                Missatge(Ms(204)+'/'+Ms(158),Ms(105), Application, mb_ok+ MB_ICONHAND);
   	        dbedit1.SetFocus;
                end;
end;


procedure TFrmForAlb.MostrarDescripcioArticle(pos:integer;AlbPartida:Boolean);
var
i:integer;
art_alb:string;
trobat:boolean;
begin
  if (GridLin.Cells[0,pos]='') then     { Texto Libre }
  Exit;
          if Gridlin.Cells[7,pos]='G' then
          Taula1:=Dgeneral.FORDES
          else
          Taula1:=Dgeneral.Articulo;
  art_alb:= trim(GridLin.Cells[0,pos]);

    Taula1.refresh;
    trobat:=Taula1.Locate('ART_COD',art_alb,[]);

          if not trobat then
     	  begin
           Missatge(art_alb+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconexclamation);
           Gridlin.Col:=0;
	   Gridlin.Row:=pos;
	   GridLin.cells[0,pos]:=art_ant;
          Exit;
          end;

  Gridlin.Cells[1,pos]:=Taula1.FieldByName('ART_DES').AsString;

       if Gridlin.Cells[7,pos]='G' then        {GASTO coge el dto}
       begin
       Gridlin.Cells[2,pos]:=Taula1.FieldByName('PVC').AsString;
            if (Gridlin.Cells[2,pos]='') and (Gridlin.Cells[7,pos]='G') then
            Gridlin.Cells[6,pos]:=Taula1.FieldByName('DTO').AsString;
       end
       else
       begin
           if Taula1.FieldByName('ART_CTAI').AsString='' then    {no té Fórmula}
           Gridlin.Cells[2,pos]:=Taula1.FieldByName('ART_PCOM').AsString
           else    {Cost Fabricació}
           Gridlin.Cells[2,pos]:=Taula1.FieldByName('ART_COS').AsString;
       end;
           try
           Gridlin.Cells[2,pos]:=FloattostrF( strtofloat(Gridlin.Cells[2,pos]),ffFixed,12,2);
           except
           end;
                    for I:=2 to 5 do
                    begin
	            if Gridlin.Cells[i,pos]='' then
    	            Gridlin.Cells[i,pos]:='0';
        	    end;
Gridlin.Col:=3;
end;


procedure TFrmForAlb.GrabarLinies;
var
num_lin,i : integer;
begin
    with Gridlin do
    begin
    Tlineas.refresh;
    Tlineas.Locate('LIN_FOR',Edit1.Text,[]);
           	i:=1;
    	        num_lin:=1;
            while i <= RowCount-1 do
            begin
            	if (Cells[1,i]<>'') then   {mira la descripcion}
                begin
                    if (Tlineas.FieldByName('LIN_FOR').ASString<>Edit1.Text)
	                    or (Tlineas.EOF) or (Buscar1=False) then
                    begin
          	    Tlineas.append;
                    Tlineas.FieldByName('LIN_FOR').AsString := Edit1.Text;
                    end
                    else
          	    Tlineas.Edit;
    	            Tlineas.FieldByName('LIN_NUM').AsInteger := num_lin;
                    Tlineas.FieldByName('LIN_FEC').AsString := Dbedit1.text;
                    Tlineas.FieldByName('LIN_GRU').AsString := Taula.fieldbyname('FOR_GRU').asstring;
                    Tlineas.FieldByName('LIN_CANF').AsString := Taula.fieldbyname('FOR_CANF').asstring;
                    Tlineas.FieldByName('LIN_ART').AsString := Cells[0,i];
            	    Tlineas.FieldByName('LIN_DES').AsString := Cells[1,i];
                    Tlineas.FieldByName('LIN_PRE').AsString := Cells[2,i];
                    Tlineas.FieldByName('LIN_CAN').AsString := Cells[3,i];
                    Tlineas.FieldByName('LIN_IMP').AsString := Cells[4,i];
                    Tlineas.FieldByName('LIN_CAN2').AsString := Cells[5,i];
	     	    Tlineas.FieldByName('LIN_DTO').AsString := Cells[6,i];
             	    Tlineas.FieldByName('LIN_CAR').AsString:=Cells[7,i];
 	                  try
		          Tlineas.post;
        	          except
                       	  Missatge(Ms(53), Ms(105), Application, mb_ok+mb_iconHand);
		    	  Tlineas.post;
            	          end;
	        	       num_lin:=num_lin+1;
	            Tlineas.Next;
            	end;
	            i:=i+1;
         	end;

               (* Si hi han més linies al fitxer dels que s'han grabat eliminen *)
               if buscar1 then
               begin
	            while ( Tlineas.FieldByName('LIN_FOR').AsString = Edit1.text)
              	      and ( Tlineas.FieldByName('LIN_NUM').asinteger>=num_lin) do
            	    Tlineas.Delete;
               end;
        end;
end;



procedure TFrmForAlb.Grabar;
var
nl,num_alb:integer;
Hay_alb,hay_lineas:boolean;
dtos,suma3,suma_canti,suma1,suma2:real;
begin
buttong:=0;
num_alb:=0;
suma_canti:=0;
suma1:=0;
suma2:=0;
suma3:=0;
hay_lineas:=false;
hay_alb:=False;

 for nl:=1 to Gridlin.RowCount-1 do
 begin
       if Gridlin.Cells[1,nl]<>'' then
       begin
       hay_lineas:=true;          {calcula los totales}
	   if (Gridlin.Cells[7,nl]<>'G') then
           begin
	       if (Gridlin.Cells[3,nl]<>'') then
               begin
	       suma_canti:=suma_canti+strtofloat(Gridlin.Cells[3,nl]);
	       suma1:=suma1+strtofloat(Gridlin.Cells[4,nl]);
               end;
           end
           else   {Gastos Fijos}
              begin
		   if (Gridlin.Cells[6,nl]='') or (Gridlin.Cells[6,nl]='0') then
	           suma2:=suma2+strtofloat(Gridlin.Cells[4,nl]);
              end;
       end;
    end;      	{Calcula el % de Cantidad}

    	suma1:=strtofloat(FloattostrF(suma1,ffFixed,12,totdec));
    	suma2:=strtofloat(FloattostrF(suma2,ffFixed,12,totDec));
    	suma3:=strtofloat(FloattostrF(suma3,ffFixed,12,totDec));

	        {càlculs dels % elab./estructurals}
	   for nl:=1 to Gridlin.RowCount-1 do
	   begin
           dtos:=0;
	        if suma_canti<>0 then	{càlcul % elab.}
        	       if (Gridlin.Cells[3,nl]<>'') and (Gridlin.Cells[7,nl]<>'G') then
		       Gridlin.Cells[5,NL]:=FloattostrF((strtofloat(Gridlin.Cells[3,NL])*100)/suma_canti,ffFixed,3,2);

	        if (Gridlin.Cells[7,nl]='G') and (Gridlin.Cells[6,nl]<>'') and (Gridlin.Cells[6,nl]<>'0')
                     and (dgeneral.FORDES.Locate('ART_COD',GridLin.Cells[0,nl],[])) then
                begin
           	      if dgeneral.FORDES.fieldbyname('ART_BASE').asboolean=True then
   	              dtos:=strtofloat(FloattostrF((suma1*strtofloat(Gridlin.Cells[6,nl])/100),ffFixed,12,totdec));

           	      if dgeneral.FORDES.fieldbyname('ART_FIJO').asboolean=True then
   	              dtos:=dtos+strtofloat(FloattostrF((suma2*strtofloat(Gridlin.Cells[6,nl])/100),ffFixed,12,totdec));

                Gridlin.Cells[4,nl]:=floattostr(dtos);
		suma3:=suma3+dtos;
		end;
           end;
           	{Graba los totales para que se vean}
      		if not(lock) then
                try
	        Taula.FieldByName('for_tot1').Asfloat:=suma1;
                Taula.FieldByName('for_tot2').Asfloat:=suma2;
		Taula.FieldByName('for_tot3').Asfloat:=suma3;
		Taula.FieldByName('for_PTS').Asfloat:=suma1+suma2+suma3;
		Taula.FieldByName('for_tcan').Asfloat:=suma_canti;
                  if suma1<>0 then
 		  Taula.FieldByName('for_POR1').AsString:=FloattostrF((suma1*100)/Taula.FieldByName('for_PTS').Asfloat,ffFixed,12,2)
                  else
 		  Taula.FieldByName('for_POR1').AsString:='';
                  if suma2<>0 then
 		  Taula.FieldByName('for_POR2').AsString:=FloattostrF((suma2*100)/Taula.FieldByName('for_PTS').Asfloat,ffFixed,12,2)
                  else
 		  Taula.FieldByName('for_POR2').AsString:='';
                  if suma3<>0 then
 		  Taula.FieldByName('for_POR3').AsString:=FloattostrF((suma3*100)/Taula.FieldByName('for_PTS').Asfloat,ffFixed,12,2)
                  else
 		  Taula.FieldByName('for_POR3').AsString:='';
                 except
                 end;


      if not Btnrec.Visible then          {recalcular formulas}
      buttong:=6
      else
         if not(lock) and (ctrl=true) and (hay_lineas) and (btnOk.Enabled) then
         buttong:=missatge(Ms(107),Ms(105),application,mb_yesno +MB_ICONQUESTION);

        if (buttong = 6) then
        begin
	    if not buscar1 then
            begin
                if edit1.text='' then
                begin
        	Dgeneral.FORDOC.First;
		   num_alb:=Dgeneral.FORDOC.Fieldbyname('FOR_NUM').asInteger+1;
        	Edit1.Text:= trim( inttostr(num_alb));
                end
              	  else
	          hay_alb:=True;	//que no grabe el nº en CONTADOR
    	     Label4.Caption := 'Fórmula '+ EDit1.text;
                Taula.FieldByName('FOR_COD').asString:= Edit1.Text;
            end;
		Taula.FieldByName('for_fec').AsString := DBedit1.Text;
		Taula.FieldByName('for_DES').AsString := Edit7.Text;
	        Taula.Post;
                    if not (buscar1) and not (hay_alb) then
                    begin
	    	    Dgeneral.FORDOC.Edit;
    	   	    Dgeneral.FORDOC.Fieldbyname('FOR_NUM').asInteger:=num_alb;
	            Dgeneral.FORDOC.Post;
                    end;
		          GrabarLinies;
      end;
	     if buttong<>6 then
             Taula.Cancel;

    Panel3.enabled:=true;
    edit1.enabled:=True;

    if Btnrec.Visible then
    Edit1.setfocus;
end;


procedure TFrmForAlb.MostrarLinAlbara(num,Nserie:string;partida:boolean);
var
I:integer;
begin
    Tlineas.refresh;
    Tlineas.Locate('LIN_FOR',num,[]);
    I:=1;
    while not(Tlineas.eof) and (Tlineas.FieldByName('LIN_FOR').AsString =num) do
    begin
       with GridLin do
       begin
           if (Tlineas.FieldByName('LIN_DES').AsString<>'') then
           begin
	     Cells[0,i]:=Tlineas.FieldByName('LIN_ART').AsString;
    	     Cells[1,i]:=Tlineas.FieldByName('LIN_DES').AsString;
             Cells[2,i]:=Tlineas.FieldByName('LIN_PRE').AsString;
             Cells[3,i]:=Tlineas.FieldByName('LIN_CAN').AsString;
             Cells[4,i]:=Tlineas.FieldByName('LIN_IMP').AsString;
             Cells[5,i]:=Tlineas.FieldByName('LIN_CAN2').AsString;  {% Cant.}
             Cells[6,i]:=Tlineas.FieldByName('LIN_DTO').AsString;
             Cells[7,i]:=Tlineas.FieldByName('LIN_CAR').AsString;
             	if (partida) or  not (btnRec.visible) then 	{Copia formula}
	  	MostrarDescripcioArticle(I,False);
	  I:=I+1;
             RowCount := RowCount +1;
          end;
         end;
              Tlineas.Next;
         end;
   	CalcularTotal;
 if GridLin.RowCount>2 then
 GridLin.RowCount := GridLin.RowCount - 1;
end;


{ Fa i mostra tots els càlculs del albarà. (Iva, Dto, Total ) }
procedure TFrmForAlb.CalcularTotal;
var
  I:integer;
begin
     for I:=1 to GridLin.RowCount-1 do
     begin
        if (Gridlin.Cells[6,I]='0') or (Gridlin.Cells[6,I]='') then
        try
        Gridlin.Cells[4,I]:=floattostr(strtofloat(Gridlin.Cells[2,I])*strtofloat(Gridlin.Cells[3,I]));
        Gridlin.Cells[4,I]:= FormatNum(2,Gridlin.Cells[4,I],totDec,12);
        except
        end;
     end;
end;



procedure TFrmForAlb.control(Sender: TObject);
begin
if BtnCont.Tag=1 then
Exit;

Edit1.Enabled:=False;
Ctrl:=True;
Lock:=false;
buscar1:=False;
Label4.Caption := 'Alta ';



    if (Edit1.text<>'') and (Edit1.text<>'*') then
    begin
    btnbuscar.retorna:='';
    Taula.refresh;
    buscar1:= Taula.locate( 'FOR_COD', Edit1.text,[]);
		if buscar1 then
		begin   		// modificar FÓRMULA
	        try
	        Taula.edit;
	          Label4.Caption := 'Fórmula '+ EDit1.text;
                    if not btnrec.Visible then
                    Repaint;
   	        except
        	lock:=True;
	        end;
	    	   if lock then
          	   Missatge(Ms(150)+' '+Ms(157),Ms(105), Application, mb_ok+mb_iconHand);
        	    Dbedit1.text:=Taula.fieldbyname('FOR_FEC').asstring;
	            Edit7.text:=Taula.fieldbyname('FOR_DES').asstring;
	    	MostrarLinAlbara(Edit1.Text,'',False);
    	      end;
	end;

  if not buscar1 then
  begin
  Taula.append;
  Taula.fieldbyname('FOR_GRU').asstring:=Dgeneral.GART.fields[0].asstring;
  end;

      if Edit1.text='*' then
      begin
      Panel7.visible:=True;
	Edit1.text:='';
      end;
end;



procedure TFrmForAlb.FormKeyPress(Sender: TObject; var Key: Char);
begin
    if (key = #13)then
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
            	CapcaleraCorrecte;
    	           if cap_correcte then
                   Grabar;
               end;
     end;
end;



procedure TFrmForAlb.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (partida.Focused) then
Exit;
 	if (Ord(key) = 40)  then
	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38)  then
	perform(wm_nextdlgctl,1,0);
end;



procedure TFrmForAlb.FormClose(Sender: TObject; var Action: TCloseAction);
begin
    {*** ha passat per la funció Control***** }
    if ctrl then
    begin
    CapcaleraCorrecte;
            if cap_correcte then
      	    grabar
            else
            begin
            action:=CaNone;
            exit;
            end;
    end;
Action := caFree;
end;




procedure TFrmForAlb.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmForAlb.BtnAnularClick(Sender: TObject);
begin
	if missatge(Ms(239)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
    	begin
	    Tlineas.Locate('LIN_FOR',Edit1.Text,[]);
       	   while ( Tlineas.FieldByName('LIN_FOR').AsString = Edit1.text)
               and not( Tlineas.eof) do
	   begin
		Tlineas.delete;
           end;
	Taula.delete;
	Edit1.enabled:=True;
	Panel3.enabled:=True;
	Edit1.setfocus;
	end;
end;



procedure TFrmForAlb.GridLinEnter(Sender: TObject);
begin
If (not Ctrl) then
begin
Edit1.setfocus;
Exit;
end;
CapcaleraCorrecte;
    if cap_correcte then
    begin
    BtnBuscar1.Visible:=True;
    Panel3.Enabled:=False;
    	GridLin.Col:=0;
        GridLin.Row:=1;
        KeyPreview:=False;
    end;
end;



procedure TFrmForAlb.GridLinKeyPress(Sender: TObject; var Key: Char);
begin
        if (key = #27) then
      	begin
        Key := #0;
        GridLin.Col:=0;
        GridLin.Row:=1;
        keypreview:=True;
        DBedit3.setfocus;
      	end;

        if (Gridlin.Col=1) and (Gridlin.Cells[0,Gridlin.Row]<>'') then
        begin
           if (key = #9) Then
           Gridlin.Col:=2;
      	key:=#0;
        Exit;
        end;

           if (Gridlin.col>3) then      {pasa a la siguiente linea}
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

    { Controla que s´entrin numeros,decimal,Supr o el - }
    if (GridLin.Col<>1) then
    begin
 	if (not (key in ['0'..'9', DecimalSeparator, #8,'-']))
             or (GridLin.Col=0) and (key in [ DecimalSeparator,'-']) then
       	begin
       	key:=#0;
        Exit;
       	end;
    end;

       if Ini_editar=true then
        { Inicio de la Edición }
         begin
         Ini_editar:=false;
         Gridlin.Cells[Gridlin.Col,Gridlin.Row]:=key;
         end
       else
       begin
           case Gridlin.Col of
	         0: if length(Gridlin.Cells[0,Gridlin.Row])>=13 then
                   key:=#0;
	         1: if length(Gridlin.Cells[1,Gridlin.Row])>40 then
                   key:=#0;
                 2:key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],3,10);
                 3:key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],3,10);
           end;
       end;
end;



procedure TFrmForAlb.GridLinKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    case key of
    119: BtnAnulaLinClick(Self);
    45:	 BtnInsertClick(Self);

    113: begin    {F2}
         key:=0;
	 if (Gridlin.Col=0) then
         begin
              if Gridlin.Cells[7,Gridlin.Row]='G' then  {Despesses}
              begin
                       	 BtnBuscar2.SearchBtnClick(Self);
                     if btnBuscar2.retorna <> '' then
                     begin
                     btnbuscar2.retorna:='';
                        if Gridlin.Col=0 then
                        MostrarDescripcioArticle(GridLin.Row,False)
                        else
                        key:=9;
                     end;
              end
              else             {Articles}
                       	 BtnBuscar1.SearchBtnClick(Self);
                     if btnBuscar1.retorna <> '' then
                     begin
                     btnbuscar1.retorna:='';
                        if Gridlin.Col=0 then
                        MostrarDescripcioArticle(GridLin.Row,False)
                        else
                        key:=9;
                     end;
    	end;
    end;

    end;
end;



procedure TFrmForAlb.Edit1Enter(Sender: TObject);
begin
Inicializar;
end;


procedure TFrmForAlb.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9','*',#8]) then
key:=#0;
end;


procedure TFrmForAlb.Edit1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    if key=113 then
    btnBuscarClick(Sender);
end;


procedure TFrmForAlb.DBEdit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconhand);
cap_correcte:=False;
end;


procedure TFrmForAlb.FormCreate(Sender: TObject);
Begin
cap_correcte:=True;

BtnRec.hint :='Recalcular Fórmula - '+Ms(465)+ ' Alt-R';
BtnCont.hint :=Ms(425);

Label8.Caption :=Ms(465);
Label6.Caption :=Ms(61);
Label11.Caption := Ms(173);
Label1.Caption := Ms(0);
Label3.Caption := Ms(2);
Label4.Caption:='';
Label9.Caption:=Ms(200)+' Total';
label5.caption:=Ms(466);
label7.caption:=Ms(290);
label13.caption:=Ms(200)+' a Fabricar';

 	GridLin.Cells[0,0]:=Ms(0);
    	GridLin.Cells[1,0]:=Ms(34);
	GridLin.Cells[2,0]:=Ms(202);
	GridLin.Cells[3,0]:=Ms(200);
	GridLin.Cells[4,0]:=Ms(62);
	GridLin.Cells[5,0]:='% '+copy(Ms(200),1,4);
	GridLin.Cells[6,0]:='%';

    DBedit1.Text:=datetostr(date);

Label2.Caption := Ms(197);
Gastom.caption:=Ms(290);

    Taula:= Dgeneral.FORCAB;
    Taula.append;

    BtnBuscar.Datasource:=Dgeneral.DataFor;
    BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(2));
    BtnBuscar.Field := Taula.Fields[1];

    Tlineas:= Dgeneral.FORLIN;

BtnBuscar2.Datasource:= dGeneral.DataForDes;
BtnBuscar2.Camps.Clear;
BtnBuscar2.Camps.Add('+0 '+Ms(0));
BtnBuscar2.Camps.Add('+1 '+Ms(34));
BtnBuscar2.Field := dGeneral.FORDES.Fields[1];

BtnBuscar1.Datasource:= dGeneral.DataArt;
BtnBuscar1.Camps.Clear;
BtnBuscar1.Camps.Add('+0 '+Ms(0));
BtnBuscar1.Camps.Add('+2 '+Ms(34));
BtnBuscar1.Field := dGeneral.Articulo.Fields[2];
end;



procedure TFrmForAlb.BtnAnulaLinClick(Sender: TObject);
begin
If not gridlin.enabled then
Exit;
   if Missatge(Ms(205),Ms(105), Application,mb_yesno +mb_iconquestion+ mb_DefButton2)=6 then
   begin
   Gridlin.RemoveRow;
   	CalcularTotal;
    end;
end;



procedure TFrmForAlb.BtnInsertClick(Sender: TObject);
begin
If gridlin.enabled=true then
    if Missatge(Ms(206)+' ?',Ms(105), Application,mb_yesno + mb_iconquestion)=6 then
    begin
    Gridlin.InsertRow;
    end;
end;


procedure TFrmForAlb.Inicializar;
begin
Taula.append;
      Panel7.visible:=False;
Edit7.Text:='';
    keypreview:=true;
    edit1.text:='';
    Edit1.Enabled:=True;
    ctrl:=False;
    buscar1:=false;
BtnBuscar1.Visible:=False;
   GridLin.Enabled := False;
   Gridlin.EmptyAll;
   GridLin.RowCount := 2;
end;


procedure TFrmForAlb.GridlinGetCellAlignment(Sender: TObject; ARow,
  ACol: Integer; var HorAlignment: TAlignment;
  var VerAlignment: TVerticalAlignment);
begin
if Arow=0 then
HorAlignment:=taCenter
else
  begin
	 if Acol=1 then
	 HorAlignment:=taLeftJustify
	 else
	 HorAlignment:=taRightJustify;
  end;
end;


procedure TFrmForAlb.GridlinGetCellColor(Sender: TObject; ARow,
  Acol: Integer; AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
begin
    if (Arow=0) then
    Afont.Color:=CLwhite
    else
    begin
	 if (Acol=5) then
	 Afont.Color:=clBlue
         else
	 Afont.Color:=ClBlack;
    end;

    if (Arow>0) and (Gridlin.Cells[7,Arow]='G') then
    begin
          if (Gridlin.Cells[6,ARow]='')
		or (Gridlin.Cells[6,ARow]='0') then
          Afont.Color:=$000000E8
          else
          Afont.Color:=clGreen;    {verde}
    end;

    if (Arow>0) and (gdFocused in AState)   then
    begin
	ABrush.color:=$00D96C00;
	Afont.Color:=Clwhite;
    end;
end;


procedure TFrmForAlb.GridlinBeforeEdit(Sender: TObject; col, row: Integer);
begin
art_ant:=Gridlin.Cells[Col,Row];
Ini_Editar:=true;
end;



procedure TFrmForAlb.GridlinAfterEdit(Sender: TObject; col, row: Integer);
var
I:Integer;
begin
Ini_Editar:=false;

if (col=2) or (col=3) then      {hay dto o texto libre}
    if (Gridlin.Cells[6,Row]<>'') and (Gridlin.Cells[6,Row]<>'0')
	       or (Gridlin.Cells[0,Row]='') then
    Gridlin.Cells[Col,Row]:= art_ant;

    Case Col of
      0: MostrarDescripcioArticle(Row,False);
      1: begin
             for I:=2 to 5 do	        {Texto libre}
               if Gridlin.Cells[i,Row]='' then
               Gridlin.Cells[i,Row]:='0';
          end;
      4,5,6,7 : Gridlin.Cells[Col,Row]:= art_ant;  { tecla supr.}
    end;
CalcularTotal;
end;


procedure TFrmForAlb.btnBuscarClick(Sender: TObject);
begin
btnbuscar.SearchBtnClick(Self);
end;



procedure TFrmForAlb.BtnOkClick(Sender: TObject);
begin
if (cap_correcte)  then
Grabar;
end;


procedure TFrmForAlb.FormShow(Sender: TObject);
begin
Inicializar;
end;


procedure TFrmForAlb.PartidaKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (Ord(key) <> 40) and (Ord(key) <> 38)  then
key:=0;
end;


procedure TFrmForAlb.PartidaKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmForAlb.MenuLineaChange(Sender: TObject; Source: TMenuItem;
  Rebuild: Boolean);
begin
    If Gridlin.col<>0 then
    Exit;
        if Gridlin.Cells[7,Gridlin.Row]<>'G' then
	MenuLinea.Items[0].Checked := False
        else
	MenuLinea.Items[0].Checked := True;
end;



procedure TFrmForAlb.GastoMClick(Sender: TObject);
begin
 If Gridlin.col=0 then
 GrabaMenu((Sender As TMenuItem).Tag);
end;


procedure TFrmForAlb.GrabaMenu( ItemM : Integer);
begin
MenuLinea.Items[0].Checked:=not(MenuLinea.Items[0].Checked);

	if MenuLinea.Items[itemM].Checked then
	Gridlin.Cells[7,Gridlin.Row]:='G'
	else
	Gridlin.Cells[7,Gridlin.Row]:='';
end;



procedure TFrmForAlb.Edit3KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',#8]) then
key:=#0;
end;


procedure TFrmForAlb.Edit3Exit(Sender: TObject);
begin
 if BtnCont.Tag=1 then     {Contador Fórmula}
 begin
 Dgeneral.FORDOC.Edit;
 Dgeneral.FORDOC.fieldbyname('FOR_NUM').AsString:=Edit3.Text;
 Dgeneral.FORDOC.Post;
   close;
   Exit;
 end;

 if Edit3.text<>'' then
 MostrarLinAlbara(Edit3.Text,'',True);
end;



procedure TFrmForAlb.BtnRecClick(Sender: TObject);
begin
if Edit1.text<>'' then
Exit;

if missatge('Recalcular Fórmula ?',Ms(105),application,mb_yesno +MB_ICONQUESTION+mb_defbutton2)<>6 then
Exit;

BtnRec.visible:=False;

Dgeneral.FORCAB.first;
while not (Dgeneral.FORCAB.EOF) do
begin
Edit1.text:=Dgeneral.FORCAB.fieldbyname('FOR_COD').asstring;
     Gridlin.EmptyAll;
     GridLin.RowCount := 2;
Recalcula;
        	{ Graba els preus de cost als articles que tenen Formula}
    Dgeneral.ARTICULO.First;
        while not (Dgeneral.ARTICULO.Eof) do
        begin                                            {Té Formula}
           if (Dgeneral.ARTICULO.FieldByName('ART_CTAI').AsString=edit1.Text) then
           begin
           Dgeneral.ARTICULO.edit;                            {Pes}
                 if (Dgeneral.ARTICULO.fieldbyname('ART_PF').asstring='0') or (Dgeneral.ARTICULO.fieldbyname('ART_PF').asstring='') then
	         Dgeneral.ARTICULO.fieldbyname('ART_COS').asstring:=Dgeneral.forCab.fieldByname('FOR_PTS').asstring
	         else
	         Dgeneral.ARTICULO.fieldbyname('ART_COS').asFloat:=Dgeneral.forCab.fieldByname('FOR_PTS').asfloat/(Dgeneral.forCab.fieldByname('FOR_TCAN').asfloat/Dgeneral.ARTICULO.fieldbyname('ART_PF').asfloat);
           Dgeneral.ARTICULO.fieldbyname('ART_COS').asstring:= FormatNum(7,Dgeneral.ARTICULO.fieldbyname('ART_COS').asstring,2,12);
               Dgeneral.ARTICULO.post;
           end;
              Dgeneral.ARTICULO.next;
        end;
Dgeneral.FORCAB.next
end;

missatge(Ms(115),Ms(105),application,mb_ok +MB_ICONHAND);
ctrl:=False;
close;
end;



procedure TFrmForAlb.Recalcula;
begin
  control(Edit1);
  grabar;
end;



procedure TFrmForAlb.DBEdit5Exit(Sender: TObject);
begin
//grabar;
end;



procedure TFrmForAlb.BtnBuscar1Click(Sender: TObject);
var
car:Word;
begin
    if Gridlin.Focused then
    begin
    car:=113;
    GridLinKeyDown(Self,car,[]);
    end;
end;



procedure TFrmForAlb.BtnContClick(Sender: TObject);
begin
if (Ctrl) then
Exit;

panel7.visible:=True;
BtnCont.Tag:=1;
        Dgeneral.FORDOC.First;
    Edit3.Text:=Dgeneral.FORDOC.fieldbyname('FOR_NUM').asstring;
    Edit3.SetFocus;
end;




end.

