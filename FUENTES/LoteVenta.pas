unit LoteVenta;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, variants,
  ComCtrls, Grids,utils, Editdate, buscar1,Printers, Keyboard, EditGrid;

type
  TFrmLoteV = class(TForm)
    Panel2: TPanel;
    EditCop: TEdit;
    Label1: TLabel;
    Brntecla: TSpeedButton;
    Btnok: TSpeedButton;
    BtnSalir: TSpeedButton;
    Panel1: TPanel;
    Keyboard1: TKeyboard;
    EditDate1: TEditDate;
    Label2: TLabel;
    Edit1: TEdit;
    Gridlin: TEditGrid;
    Label3: TLabel;
    BtnAnular: TSpeedButton;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure btnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BrnteclaClick(Sender: TObject);
    procedure Edit1Enter(Sender: TObject);
    procedure GridlinGetCellColor(Sender: TObject; ARow, Acol: Integer;
      AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
    procedure BtnokClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);

  private
    { Private declarations }
    Tancar:boolean;
  public
    { Public declarations }
 end;

var
     FrmLoteV: TFrmLoteV;

implementation

{$R *.DFM}
uses Idiomas, Ucrear, DmGeneral, DataBases, DmCompra, DmAlbara;


procedure TFrmLoteV.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
end;


procedure TFrmLoteV.btnSalirClick(Sender: TObject);
begin
tancar:=True;
close;
end;


procedure TFrmLoteV.FormCreate(Sender: TObject);
begin
AbreData( TDMcompras,DMCompras);
AbreData( TDMalbaran,DMAlbaran);

Btnsalir.Caption:=uppercase(Ms(7));
editDate1.text:=DateToStr(date);
Label1.Caption :=Ms(620);
Label2.Caption :=Ms(197);
 GridLin.Cells[0,0]:=' ALB.';
 GridLin.Cells[1,0]:=' '+uppercase(Ms(197));
end;


procedure TFrmLoteV.FormClose(Sender: TObject; var Action: TCloseAction);
begin
        if not tancar then
	action:=CaNone
        else
        begin
        CierraData(DmCompras);
        CierraData(DmAlbaran);
        Action:=caFree;
        end;
end;


procedure TFrmLoteV.BrnteclaClick(Sender: TObject);
begin
Keyboard1.Visible:=not(Keyboard1.visible);
end;



procedure TFrmLoteV.Edit1Enter(Sender: TObject);
Var
posg:integer;
begin
try
  if not Dmcompras.ALBMC.Locate('ALB_CLAVE',Editcop.Text,[]) then
  begin
    Bases.queryCli.sql.clear;
    Bases.QueryCli.sql.add('SELECT ALB_CLAVE,ALB_FEC FROM'+  '"'+unitat+'\FACWIN\'+emp_act+'\'+inttostr(strtoint(any_act)-1)+'\ALBMC.db"');
    Bases.QueryCli.sql.add('WHERE (ALB_CLAVE'+'='''+Editcop.Text+''')');
    Bases.QueryCli.open;
      if not (Bases.QueryCli.Eof) then
      begin
       posg:=Gridlin.Rowcount-1;
      Gridlin.Cells[0,posg]:=' '+Bases.QueryCli.fieldbyname('ALB_CLAVE').asstring;
      Gridlin.Cells[1,posg]:=Bases.QueryCli.FieldByName('ALB_FEC').AsString;
      Gridlin.RowCount := Gridlin.RowCount +1;
      end;
  end
  else
  begin
  posg:=Gridlin.Rowcount-1;
  Gridlin.Cells[0,posg]:=' '+Dmcompras.ALBMC.fieldbyname('ALB_CLAVE').asstring;
  Gridlin.Cells[1,posg]:=Dmcompras.ALBMC.FieldByName('ALB_FEC').AsString;
  Gridlin.RowCount := Gridlin.RowCount +1;
  end;
except
end;
    EditCop.Text:='';
    EditCop.SetFocus;
end;



procedure TFrmLoteV.GridlinGetCellColor(Sender: TObject; ARow,
  Acol: Integer; AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
begin
Afont.Color:=ClBlack;
    if (Arow>0) and (gdFocused in AState) then
    begin
    ABrush.color:=$00D96C00;
    Afont.Color:=Clwhite;
    end;
  if (Arow>0) and (COPY(Gridlin.Cells[1,Arow],7,4)<>any_Act) then
  Afont.Color:=clRed;        //any anterior
end;



procedure TFrmLoteV.BtnokClick(Sender: TObject);
var
i:integer;
art_Alb,Clave,clave1:string;
Trobat:boolean;
Taula:Ttable;
begin
trobat:=False;
Dmalbaran.ALBLIN.refresh;
    Bases.queryCli.sql.clear;
    Bases.QueryCli.sql.add('SELECT alb_clave FROM ALBCAB');
    Bases.QueryCli.sql.add('WHERE (ALB_FEC="'+FormatDateTime('mm/dd/yyyy',strtodate(editDATE1.text))+'")');
    Bases.QueryCli.SQL.Add('Order by alb_clave');
    Bases.QueryCli.open;

Bases.albtmp.close;
Bases.albtmp.EmptyTable;
Bases.albtmp.Open;

i:=1;
while i <= Gridlin.RowCount-1 do
begin
clave1:=TRIM(Gridlin.Cells[0,i]);
label3.caption:=' Alb.'+clave1;
repaint;
  if clave1<>'' then
   if not Dmcompras.ALBML.Locate('lin_CLAVE',Clave1,[]) then
   begin
    Bases.query3.sql.clear;
    Bases.Query3.sql.add('SELECT LIN_ART FROM'+  '"'+unitat+'\FACWIN\'+emp_act+'\'+inttostr(strtoint(any_act)-1)+'\ALBML.db"');
    Bases.Query3.open;
      while not(Bases.query3.eof) do
      begin
      Bases.albtmp.append;
      Bases.albtmp.fieldbyname('LIN_CLAVE').asstring:=clave1;
      Bases.albtmp.fieldbyname('LIN_ART').asstring:= Bases.Query3.fieldbyname('LIN_ART').asstring;
      Bases.Albtmp.post;
         Bases.query3.Next;
      end;
  end;
 INC(i);
end;


i:=1;
with Gridlin do
begin
while i <= RowCount-1 do
begin
clave1:=TRIM(Cells[0,i]);
   if Cells[0,i]<>'' then
   begin
   Taula:=Dmcompras.ALBML;
     if not Taula.Locate('lin_CLAVE',Clave1,[]) then
     begin
     Taula:=Bases.ALBTMP;
        Taula.Locate('lin_CLAVE',Clave1,[]);
     end;

      while not(Taula.eof) and (Taula.FieldByName('LIN_CLAVE').AsString =Clave1) do
      begin
      art_alb:=Taula.fieldbyname('LIN_ART').asstring;
      label3.caption:='Art. '+ art_Alb+' Alb.'+Clave1;
      repaint;
     Dgeneral.ARTICULO.locate('Art_cod', art_alb,[]);

      if dgeneral.lote.locate( 'LIN_CLAVE', Clave1,[]) then  //Mira si esta caducat
      begin
        if (dgeneral.lote.fieldbyname('LIN_FEC').asstring<>'') and  (dgeneral.lote.fieldbyname('LIN_FEC').asdatetime<strtodate(editdate1.text)) then
        Missatge(uppercase(Dgeneral.ARTICULO.fieldbyname('ART_DES').asstring+' '+Ms(626))+': '+editdate1.text, Ms(105)+', '+Ms(105)+' !', Application, mb_ok+mb_iconhand);
      end;

     if not (Dgeneral.ARTICULO.fieldbyname('ART_CDIA').asBoolean) then  //ho aplica als articles no diaris
     begin
            Bases.QueryCli.First;
      while not( Bases.QueryCli.eof) do
      begin
      Clave:= Bases.QueryCli.fieldbyname('ALB_CLAVE').asstring;
      label3.caption:='Alb.'+clave;
      repaint;
            Dmalbaran.ALBLIN.Locate('LIN_CLAVE', clave,[]);
          while not(Dmalbaran.ALBLIN.eof) and (Dmalbaran.ALBLIN.FieldByName('LIN_CLAVE').AsString =Clave) do
          begin
            if (art_alb=Dmalbaran.ALBLIN.fieldbyname('LIN_ART').asstring) then
            begin
            trobat:=True;
            Dmalbaran.ALBLIN.edit;
               if Dmalbaran.ALBLIN.fieldbyname('LIN_LOT').asstring='' then
               Dmalbaran.ALBLIN.fieldbyname('LIN_LOT').asstring:=  Cells[0,i]
               else
               Dmalbaran.ALBLIN.fieldbyname('LIN_LOT').asstring:=Dmalbaran.ALBLIN.fieldbyname('LIN_LOT').asstring+'.'+Cells[0,i];
            Dmalbaran.ALBLIN.post;
            end;
             Dmalbaran.ALBLIN.Next;
          end;
        Bases.QueryCli.next;
      end;
     end;
         Taula.next;
      end;
   end;
INC(i);
end;
end;
 if trobat then
 Missatge(Ms(115), Ms(105), Application, mb_ok+mb_iconINFORMATION)
 else
 Missatge(mS(197)+' '+mS(591)+', '+Ms(229), Ms(105), Application, mb_ok+mb_iconhand);
Btnsalir.Click;
end;


procedure TFrmLoteV.BtnAnularClick(Sender: TObject);
begin
if Gridlin.RowCount=2 then
Gridlin.EmptyAll
else
begin
Gridlin.RemoveRow;
if Gridlin.Cells[1,Gridlin.RowCount-1]<>'' then  //crea línea
gridlin.RowCount := gridlin.RowCount +1;
Gridlin.Row:=  gridlin.RowCount-1;
end;
end;



end.

