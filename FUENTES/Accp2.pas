unit Accp2;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,  DBGrids, DBCGrids, IniFiles, Utils, Printers,
  Menus, EditGrid,Variants, buscar1;

type
  TFrmApc2 = class(TForm)
    BtnSalir: TSpeedButton;
    Panel1: TPanel;
    Panel2: TPanel;
    BtnOk: TSpeedButton;
    BtnAnulaLin: TSpeedButton;
    BtnBuscar: Tbuscar1;
    Label5: TLabel;
    Label3: TLabel;
    Gridlin: TEditGrid;
    CONFAPC: TTable;
    DataConfApc: TDataSource;
    btnTools: TSpeedButton;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure GridLinEnter(Sender: TObject);
    procedure GridLinKeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure GridLinKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBEdit3KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure FormCreate(Sender: TObject);
    procedure BtnAnulaLinClick(Sender: TObject);
    procedure GridlinGetCellColor(Sender: TObject; ARow, Acol: Integer;
      AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
    procedure GridlinBeforeEdit(Sender: TObject; col, row: Integer);
    procedure GridlinAfterEdit(Sender: TObject; col, row: Integer);
    procedure btnBuscarClick(Sender: TObject);
    procedure BtnOkClick(Sender: TObject);
    procedure GridlinGetCellAlignment(Sender: TObject; ARow, ACol: Integer;
      var HorAlignment: TAlignment; var VerAlignment: TVerticalAlignment);
    procedure btnToolsClick(Sender: TObject);
   private
    { Private declarations }
   art_ant:string;
   Ini_editar: boolean;
   Taula:Ttable;
    procedure Grabar;
    procedure MostrarDescripcioArticle(pos:integer);
   public
    { Public declarations }
   end;

var
	FrmApc2: TFrmApc2;

implementation

{$R *.DFM}
uses DataBases, Idiomas, DmGeneral, RepApc1;



procedure TFrmApc2.MostrardescripcioArticle(pos:integer);
begin
if (GridLin.Cells[0,pos]<>'') and (Dgeneral.APC1.Locate('G_COD',copy(GridLin.Cells[0,pos],1,6),[])) then
begin
Gridlin.Cells[1,pos]:=dgeneral.APC1.FieldByName('G_NOM').AsString;
Gridlin.Cells[2,pos]:='1';
Gridlin.Col:=2;
end
else
begin
Missatge(GridLin.cells[0,pos]+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconexclamation);
GridLin.Cells[0,pos]:=art_ant;
Gridlin.Col:=0;
Gridlin.Row:=pos;
end;
end;



procedure TFrmApc2.Grabar;
var
M,l,i,num_lin:Integer;
hay_sem,trobat:boolean;
begin
if missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion)=6 then
begin
i:=1;            //si hi ha una TASCA REPETIDA no deixa grabar
trobat:=False;
while (i<= Gridlin.RowCount-1) and not (trobat) do
begin
  if (Gridlin.Cells[0,i]<>'') then
  begin
    l:=i+1;
        while l<= Gridlin.RowCount-1 do
        begin
        if Gridlin.Cells[0,i]=Gridlin.Cells[0,l] then
        trobat:=True;
          l:=l+1;
        end;
  end;
    if not trobat then
    i:=i+1;
end;
    if trobat then
    begin
    Missatge(GridLin.cells[0,i]+' '+Ms(331),Ms(105), Application, mb_ok+mb_iconexclamation);
    Exit;
    end;

 Taula.First;
      	i:=1;
        num_lin:=1;
   while i <= Gridlin.RowCount-1 do
   begin
      if (Gridlin.Cells[0,i]<>'') then
      begin
        if (Taula.EOF) then
        Taula.append
        else
        Taula.edit;

      Taula.fieldbyname('G_TIE').asstring:=tie_act;

      Taula.fieldbyname('G_DOC').asInteger:=num_lin;
      Taula.FieldByName('G_COD').AsString := Gridlin.Cells[0,i];
      Taula.FieldByName('G_DES').AsString := Gridlin.Cells[1,i];
      Taula.FieldByName('G_T1').AsString := Gridlin.Cells[2,i];

         if Taula.FieldByName('G_T1').Asinteger = 0 then
         Taula.FieldByName('G_T2').AsString := ''
         else
         Taula.FieldByName('G_T2').AsString := Gridlin.Cells[3,i];

      Taula.FieldByName('G_TEM').AsString := Gridlin.Cells[4,i];
      Taula.FieldByName('G_MT').AsString := Gridlin.Cells[5,i];

         hay_sem:=False;
      for m:=1 to 7 do
      begin
      Taula.FieldByName('G_DIA'+inttostr(m)).AsString := Gridlin.Cells[5+m,i];
          if Gridlin.Cells[5+m,i]='S' then
          hay_sem:=True;
      end;
              if hay_sem then
              begin
              Taula.FieldByName('G_T1').AsString:='';
              Taula.FieldByName('G_T2').AsString:='';
              end;
      Taula.post;
           num_lin:=num_lin+1;
           Taula.next;
      end;
          i:=i+1;
    end;     { FI linees }

       while (Taula.FieldByName('G_DOC').asinteger>=num_lin) do
       Taula.Delete;
end;
close;
end;





procedure TFrmApc2.FormKeyPress(Sender: TObject; var Key: Char);
begin
    if (key = #13) then
    begin
      	GridLin.Enabled := True;
        perform(wm_nextdlgctl,0, 0);
        key:= #0;
    end;
if (key = #27) then
Grabar;
end;


procedure TFrmApc2.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Taula.close;
Action := caFree;
end;


procedure TFrmApc2.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmApc2.GridLinEnter(Sender: TObject);
begin
GridLin.Col:=0;
GridLin.Row:=1;
KeyPreview:=False;
end;


procedure TFrmApc2.GridLinKeyPress(Sender: TObject; var Key: Char);
begin
        if (key = #27) then
      	begin
        Key := #0;
        GridLin.Col:=0;
        GridLin.Row:=1;
    	Grabar;
      	end;

        if (Gridlin.Col=1) then
        begin
        Gridlin.Col:=2;
       	key:=#0;
        Exit;
        end;

           if (Gridlin.col>12) then      {pasa a la siguiente linea}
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

                             { Controla que s´entrin numeros }
            if (GridLin.Col=0) or (GridLin.Col=2) or (GridLin.Col=3) then
            begin
 	        if (not (key in ['0'..'9',  #8])) then
       	        begin
               	key:=#0;
                Exit;
               	end;
                 if GridLin.Col>0 then
                 key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],0,3);
            end;


      if Ini_editar then            { Inicio de la Edición }
      begin
      Ini_editar:=false;
      Gridlin.Cells[Gridlin.Col,Gridlin.Row]:=key;
      end;
end;



procedure TFrmApc2.GridLinKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
   if (key =113) and (Gridlin.Col=0) then
   begin
   BtnBuscar.SearchBtnClick(Self);
             if btnBuscar.retorna <> '' then
             begin
             btnbuscar.retorna:='';
             MostrarDescripcioArticle(GridLin.Row);
             end;
    end;
end;



procedure TFrmApc2.DBEdit3KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if key=113 then
btnbuscar.SearchBtnClick(Self);
end;



procedure TFrmApc2.FormCreate(Sender: TObject);
var
m,i:Integer;
Begin
dgeneral.TIENDA.locate('EM_COD',tie_act,[]);
caption:=caption+' - '+mS(78)+' '+tie_act+' '+dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;

Taula:=CONFAPC;
Taula.open;
Taula.filter:=Taula.fieldbyname('G_TIE').FieldName+'='+tie_act;

 Taula.First;   //no tocar
i:=1;
    while not Taula.eof do
    begin
       with GridLin do
       begin
       Cells[0,i]:=Taula.FieldByName('G_COD').AsString;

       if (GridLin.Cells[0,i]<>'') and (Dgeneral.APC1.Locate('G_COD',copy(GridLin.Cells[0,i],1,6),[])) then
       Cells[1,i]:=dgeneral.APC1.FieldByName('G_NOM').AsString;

       Cells[2,i]:=Taula.FieldByName('G_T1').AsString;
       Cells[3,i]:=Taula.FieldByName('G_T2').AsString;
       Cells[4,i]:=Taula.FieldByName('G_TEM').AsString;
       Cells[5,i]:=Taula.FieldByName('G_MT').AsString;
         for m:=1 to 7 do
         Gridlin.Cells[5+m,i]:=Taula.FieldByName('G_DIA'+inttostr(m)).AsString;
    i:=i+1;
       RowCount := RowCount +1;
       end;
        Taula.Next;
    end;

if GridLin.RowCount>2 then
GridLin.RowCount := GridLin.RowCount - 1;

BtnBuscar.Datasource:= dgeneral.DataApc1;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(34));
BtnBuscar.Field := dgeneral.APC1.Fields[1];

 	GridLin.Cells[0,0]:=Ms(0);
    	GridLin.Cells[1,0]:=Ms(34);
	GridLin.Cells[2,0]:='Cada '+Ms(186);
	GridLin.Cells[3,0]:='Avisar '+Ms(186);
	GridLin.Cells[4,0]:='Temp.';
	GridLin.Cells[5,0]:='M/T';
	GridLin.Cells[6,0]:=mS(26);
	GridLin.Cells[7,0]:=mS(27);
	GridLin.Cells[8,0]:=mS(28);
	GridLin.Cells[9,0]:=mS(29);
	GridLin.Cells[10,0]:=mS(30);
	GridLin.Cells[11,0]:=mS(31);
	GridLin.Cells[12,0]:=mS(25);
        Gridlin.ColWidths[13]:=-1;
end;



procedure TFrmApc2.BtnAnulaLinClick(Sender: TObject);
begin
if not gridlin.enabled then
Exit;
Gridlin.RemoveRow;
end;



procedure TFrmApc2.GridlinGetCellColor(Sender: TObject; ARow,
  Acol: Integer; AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
begin
    if (Arow=0) then
    begin
    Afont.Color:=CLwhite;
    Exit;
    end;
        Afont.Color:=ClBlack;

    if (Arow>0) and (gdFocused in AState)   then
    begin
    ABrush.color:=$00D96C00;
    Afont.Color:=Clwhite;
    end;
end;


procedure TFrmApc2.GridlinBeforeEdit(Sender: TObject; col, row: Integer);
begin
art_ant:=Gridlin.Cells[Col,Row];
Ini_Editar:=true;
end;



procedure TFrmApc2.GridlinAfterEdit(Sender: TObject; col, row: Integer);
begin
Ini_Editar:=false;
case Col of
    0:  MostrarDescripcioArticle(Row);
    2:  if (Gridlin.Cells[Col,Row]='') or (Gridlin.Cells[Col,Row]='0') then
        Gridlin.Cells[Col,Row]:='1';
    5:                                     //M/T
    begin
    Gridlin.Cells[Col,Row]:=uppercase(copy(Gridlin.Cells[Col,Row],1,1));
        if (Gridlin.Cells[Col,Row]<>'M') and (Gridlin.Cells[Col,Row]<>'T')
            and (Gridlin.Cells[Col,Row]<>'') then
        Gridlin.Cells[Col,Row]:='';
    end;

    4,6,7,8,9,10,11,12:                      //Temperatura o dies setmanes
    begin
    Gridlin.Cells[Col,Row]:=uppercase(copy(Gridlin.Cells[Col,Row],1,1));
        if (Gridlin.Cells[Col,Row]<>'S') and (Gridlin.Cells[Col,Row]<>'') then
        Gridlin.Cells[Col,Row]:='';
    end;
end;
end;


procedure TFrmApc2.btnBuscarClick(Sender: TObject);
var
car:Word;
begin
    if Gridlin.Focused then
    begin
    car:=113;
    GridLinKeyDown(Self,car,[]);
    end;
end;


procedure TFrmApc2.BtnOkClick(Sender: TObject);
begin
Grabar;
end;


procedure TFrmApc2.GridlinGetCellAlignment(Sender: TObject; ARow,
  ACol: Integer; var HorAlignment: TAlignment;
  var VerAlignment: TVerticalAlignment);
begin
	 if (Acol=1) OR (Arow=0) then
	 HorAlignment:=taLeftJustify
    	 else
  	 HorAlignment:=taRightJustify;
end;


procedure TFrmApc2.btnToolsClick(Sender: TObject);
var
i,button:Integer;
aQRepApc1: TQRepApc1;
begin
button:=missatge(Ms(221)+'?',Ms(105),application,mb_yesnocancel +mb_iconquestion);
if button=2 then
Exit;

Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

aQRepApc1:=TQRepApc1.Create(nil);
aQRepApc1.PrinterSettings.PrinterIndex:=ImpLis;
aQRepApc1.Dataset:=Taula;
aQRepApc1.Qrlabel7.Caption:='APPCC '+mS(78)+' '+tie_act+' '+dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
aQRepApc1.Qrlabel6.Caption:= 'Cada '+Ms(186);
aQRepApc1.Qrlabel4.Caption:=mS(551);
aQRepApc1.Qrlabel13.Caption:=mS(26);
aQRepApc1.Qrlabel17.Caption:=mS(27);
aQRepApc1.Qrlabel18.Caption:=mS(28);
aQRepApc1.Qrlabel20.Caption:=mS(29);
aQRepApc1.Qrlabel21.Caption:=mS(30);
aQRepApc1.Qrlabel22.Caption:=mS(31);
aQRepApc1.Qrlabel23.Caption:=mS(25);


 if button=7 then
 begin
 aQRepApc1.Print;
 aQRepApc1.free;
 end
 else
 begin
 aQRepApc1.Preview; //per Pantalla
 aQRepApc1.free;
 application.ProcessMessages;
 end;


end;



end.

