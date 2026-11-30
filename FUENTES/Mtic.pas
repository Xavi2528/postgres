unit Mtic;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,  DBGrids, DBCGrids, IniFiles,Utils,
  Editdate, Menus, EditGrid, Dbnum,Variants, buscar1;

type
  TFrmMTic = class(TForm)
    BtnSalir: TSpeedButton;
    Panel1: TPanel;
    Panel2: TPanel;
    BtnOk: TSpeedButton;
    Panel3: TPanel;
    Label13: TLabel;
    Edit1: TEdit;
    Label5: TLabel;
    Label3: TLabel;
    Gridlin: TEditGrid;
    Panel5: TPanel;
    Label1: TLabel;
    lb_total: TLabel;
    Label2: TLabel;
    Edit2: TEdit;

    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure GridLinEnter(Sender: TObject);
    procedure GridLinKeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure BtnAnulaLinClick(Sender: TObject);
    procedure GridlinGetCellAlignment(Sender: TObject; ARow, ACol: Integer;
      var HorAlignment: TAlignment; var VerAlignment: TVerticalAlignment);
    procedure GridlinGetCellColor(Sender: TObject; ARow, Acol: Integer;
      AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
    procedure GridlinBeforeEdit(Sender: TObject; col, row: Integer);
    procedure GridlinAfterEdit(Sender: TObject; col, row: Integer);
    procedure BtnOkClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
   private
    { Private declarations }
   art_ant:string;
    Ini_editar: boolean;
    Tlineas:TTable;
    procedure Grabar;
    procedure CalcularTotal;
   public
    { Public declarations }
   end;

var
	FrmMTic: TFrmMTic;

implementation

uses DmGeneral,idiomas, DGenCen;

{$R *.DFM}


procedure TFrmMTic.Grabar;
var
i:Integer;
begin
if missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion)=6 then
begin
Tlineas.Locate('TPV_Z'+';'+'TPV_DOC',vararrayof([Edit2.text,Edit1.text]),[]);

      	i:=1;
     while i <= Gridlin.RowCount-1 do
     begin
        if (Gridlin.Cells[0,i]<>'') then
        begin
         Tlineas.Edit;
         Tlineas.FieldByName('TPV_CAN').AsString := Gridlin.Cells[2,i];
         Tlineas.FieldByName('TPV_PRE').AsString := Gridlin.Cells[3,i];
         Tlineas.FieldByName('TPV_IMP').AsString := Gridlin.Cells[4,i];
         Tlineas.post;
          Tlineas.next;
        end;
            i:=i+1;
       end;

DGenerac.TpvTic.Locate('TPV_Z'+';'+'TPV_DOC',vararrayof([Edit2.text,Edit1.text]),[]);
Dgenerac.TPVTIC.edit;
Dgenerac.TPVTIC.fieldbyname('TPV_TOT').asstring:=lb_total.caption;
Dgenerac.TPVTIC.fieldbyname('TPV_EFE').asstring:=lb_total.caption;
Dgenerac.TPVTIC.fieldbyname('TPV_CAN').asstring:='0';
Dgenerac.TPVTIC.Post;
end;
   close;
end;



procedure TFrmMTic.CalcularTotal;
var
    I:integer;
    calcul:real;
    suma1:real;
begin
   suma1:= 0;
   with GridLin do
   begin
     	 for I:=1 to RowCount-1 do
         begin
            if Cells[2,i]<>'' then
            Cells[2,i]:= FormatNum(2,Cells[2,i],3,12);
              if Cells[3,i]<>'' then
            Cells[3,i]:= FormatNum(4,Cells[3,i],2,12);

            if (Cells[2,i]<>'')  and (Cells[3,i]<>'') then
            begin
               calcul := strtofloat(Cells[2,i]) * strtofloat(Cells[3,i]);
	    Cells[4,i]:= FormatNum(7,Floattostr(calcul),2,12);
             suma1:= suma1 + strtofloat(Cells[4,i]);
            end;
         end;
   end;
lb_total.Caption:= FloattostrF( suma1,ffFixed, 12,2 );
end;





procedure TFrmMTic.FormKeyPress(Sender: TObject; var Key: Char);
begin
    if (key = #13) then
    begin
    perform(wm_nextdlgctl,0, 0);
    key:= #0;
    end;

     if (key = #27) then
     Grabar;
end;


procedure TFrmMTic.BtnSalirClick(Sender: TObject);
begin
Grabar;
close;
end;


procedure TFrmMTic.GridLinEnter(Sender: TObject);
begin
GridLin.Col:=2;
GridLin.Row:=1;
end;


procedure TFrmMTic.GridLinKeyPress(Sender: TObject; var Key: Char);
begin
        if (key = #27) then
      	begin
        Key := #0;
        GridLin.Col:=0;
        GridLin.Row:=1;
    	Grabar;
      	end;

        if (Gridlin.Col=0) then //no deixa entrar linees noves
        begin
        key:=#0;
        Exit;
        end;


        if (Gridlin.Col=1) then
        begin
        Gridlin.Col:=2;
       	key:=#0;
        Exit;
        end;


           if (Gridlin.col>3) then      {pasa a la siguiente linea}
	   begin
		     if (Gridlin.Row =  Gridlin.RowCount -1) then
		     Gridlin.Row:=Gridlin.Rowcount-1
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

         if Ini_editar then            { Inicio de la Edición }
         begin
         Ini_editar:=false;
         Gridlin.Cells[Gridlin.Col,Gridlin.Row]:=key;
         end;
end;



procedure TFrmMTic.FormCreate(Sender: TObject);
Begin
Tlineas:= Dgenerac.TPVTICL;

 	GridLin.Cells[0,0]:=Ms(0);
    	GridLin.Cells[1,0]:=Ms(34);
	GridLin.Cells[2,0]:=Ms(200);
	GridLin.Cells[3,0]:='PVP';
    	GridLin.Cells[4,0]:=UPPERCASE(Ms(203));
end;



procedure TFrmMTic.BtnAnulaLinClick(Sender: TObject);
begin
if not gridlin.enabled then
Exit;
Gridlin.RemoveRow;
CalcularTotal;
end;



procedure TFrmMTic.GridlinGetCellAlignment(Sender: TObject; ARow,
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


procedure TFrmMTic.GridlinGetCellColor(Sender: TObject; ARow,
  Acol: Integer; AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
begin
    if (Arow=0) then
    begin
    Afont.Color:=CLwhite;
    Exit;
    end;


    if (Arow>0) and (gdFocused in AState)   then
    begin
    ABrush.color:=$00D96C00;
    Afont.Color:=Clwhite;
    end;
end;


procedure TFrmMTic.GridlinBeforeEdit(Sender: TObject; col, row: Integer);
begin
art_ant:=Gridlin.Cells[Col,Row];
Ini_Editar:=true;
end;



procedure TFrmMTic.GridlinAfterEdit(Sender: TObject; col, row: Integer);
begin
Ini_Editar:=false;
    Case Col of
       4 : Gridlin.Cells[Col,Row]:= art_ant;   {total}
       3: Gridlin.Cells[Col,Row]:= FormatNum(2,Gridlin.Cells[Col,Row],2,12);
       2: Gridlin.Cells[Col,Row]:= FormatNum(2,Gridlin.Cells[Col,Row],3,12);
     end;
CalcularTotal;
end;


procedure TFrmMTic.BtnOkClick(Sender: TObject);
begin
Grabar;
end;



procedure TFrmMTic.FormActivate(Sender: TObject);
var
i:Integer;
begin
          //Ensenya el tiquet
 Tlineas.Locate('TPV_Z'+';'+'TPV_DOC',vararrayof([Edit2.text,Edit1.text]),[]);
      	    i:=1;
    while not(TLineas.eof) and (Tlineas.FieldByName('TPV_Z').AsString = Edit2.Text)
                and (Tlineas.FieldByName('TPV_DOC').AsString = Edit1.Text) do
    begin
       with GridLin do
       begin
       Cells[0,i]:=Tlineas.FieldByName('TPV_ART').AsString;
       Cells[1,i]:=Tlineas.FieldByName('TPV_DES').AsString;
       Cells[2,i]:=Tlineas.FieldByName('TPV_CAN').AsString;
       Cells[3,i]:=Tlineas.FieldByName('TPV_PRE').AsString;
       Cells[4,i]:=Tlineas.FieldByName('TPV_IMP').AsString;
         CalcularTotal;
                i:=i+1;
    	        RowCount := RowCount +1;
       end;
       Tlineas.Next;
    end;
Gridlin.SetFocus;
end;



end.

