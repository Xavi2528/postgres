unit TarEsp1;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Grids,utils, DBGrids, Idiomas, BDE,Variants, buscar1, Editdate;

type
  TFrmTarEsp1 = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    DBGrid1: TDBGrid;
    BtnAnular: TSpeedButton;
    BtnAlta: TSpeedButton;
    Panel1: TPanel;
    Label2: TLabel;
    btnBuscar: Tbuscar1;
    Edit1: TEdit;
    Animate1: TAnimate;
    BtnArticle: TSpeedButton;
    Panel5: TPanel;
    DBTar: TDBLookupComboBox;
    Label1: TLabel;
    Label3: TLabel;
    comboDia: TComboBox;
    ComboGrup: TDBLookupComboBox;
    Label10: TLabel;
    Panel8: TPanel;
    Label12: TLabel;
    Label18: TLabel;
    Label19: TLabel;
    BtnBuscar1: Tbuscar1;
    Edit5: TEdit;
    Edit7: TEdit;
    procedure BtnSalirClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormCreate(Sender: TObject);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure BtnAnularClick(Sender: TObject);
    procedure Edit7KeyPress(Sender: TObject; var Key: Char);
    procedure BtnAltaClick(Sender: TObject);
    procedure Edit1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure DBTarKeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1Enter(Sender: TObject);
    procedure DBTarEnter(Sender: TObject);
    procedure BtnArticleClick(Sender: TObject);
    procedure Edit5KeyPress(Sender: TObject; var Key: Char);
    procedure Edit5KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure EditDate1KeyPress(Sender: TObject; var Key: Char);
    procedure comboDiaKeyPress(Sender: TObject; var Key: Char);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
    FrmTarEsp1: TFrmTarEsp1;


implementation

{$R *.DFM}
uses DataBases, DmGeneral,RepArt3, DmCliente,Ucrear;

procedure TFrmTarEsp1.BtnSalirClick(Sender: TObject);
begin
 close;
end;



procedure TFrmTarEsp1.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DCliente);
Action:=CaFree;
end;


procedure TFrmTarEsp1.FormCreate(Sender: TObject);
var
n:Integer;
begin
AbreData( TDcliente,DCliente);

dGeneral.ARTNOMT.first;
DBtar.KeyValue:=dGeneral.ARTNOMT.fieldbyname('G_COD').asstring;

for n:=1 to 8 do
begin
if Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(n)).asstring<>'' then
comboDia.Items.add(Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(n)).asstring+' al '+Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(n)+'f').asstring);
end;

Label10.Caption := Ms(64);
label3.Caption:=Ms(615);
Btnarticle.Hint:='Copiar '+Ms(94)+' '+Ms(154);
label12.Caption:=Ms(94);
label2.Caption:=Ms(94);
BtnBuscar.Datasource:= Dgeneral.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(83));
BtnBuscar.Camps.Add('+2 '+Ms(34));
BtnBuscar.Field := Dgeneral.ARTICULO.Fields[2];

BtnBuscar1.Datasource:= Dgeneral.DataArt;
BtnBuscar1.Camps.Add('+0 '+Ms(0));
BtnBuscar1.Camps.Add('+1 '+Ms(83));
BtnBuscar1.Camps.Add('+2 '+Ms(34));
BtnBuscar1.Field := Dgeneral.ARTICULO.Fields[2];

  dbgrid1.Columns[0].title.Caption:=Ms(94);
  dbgrid1.Columns[1].title.caption:=Ms(2);
  dbgrid1.Columns[2].title.Caption:='P.V.P';
  dbgrid1.Columns[3].title.caption:=Ms(85);
  dbgrid1.Columns[4].title.caption:=Ms(49);
BtnAlta.Hint :='Alta '+Ms(94)+' Alt-A';
end;


procedure TFrmTarEsp1.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if (key=#13) then
begin
if (Dcliente.ARTPREU.state=DsEdit) then
Dcliente.ARTPREU.post;

          if (Sender as TDBGrid).SelectedIndex=(Sender as TDBGrid).FieldCount-1 then
	  begin
          (Sender as TDBGrid).SelectedIndex:=2;
          (Sender as TDBGrid).Perform(wm_KeyDown,vk_down,0)
	  end
          else
           if (Sender as TDBGrid).SelectedIndex=0 then
           (Sender as TDBGrid).SelectedIndex:=2
           else
          (Sender as TDBGrid).SelectedIndex:=(Sender as TDBGrid).SelectedIndex+1;
end;

if key=#27 then
begin
panel5.Enabled:=True;
DbTar.SetFocus;
end;
end;





procedure TFrmTarEsp1.BtnAnularClick(Sender: TObject);
begin
If DCliente.Artpreu.fieldbyname('ART_TAR').asstring='' then
Exit;
  if missatge(Ms(0)+' '+dbgrid1.fields[1].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
  DCliente.Artpreu.Delete;
end;



procedure TFrmTarEsp1.Edit7KeyPress(Sender: TObject; var Key: Char);
var
grabar:boolean;
art_alb:string;
tar:integer;
begin
  if (key = #27) then
  begin
  panel8.Visible:=False;
  Dbgrid1.SetFocus;
  end;
tar:=0;

if key=#13 then
begin
if missatge(Ms(501),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
begin
  tar:=missatge('Copiar a la Tarifa '+Dbtar.Text+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2);
if tar<>6 then Exit;
end;

 Dcliente.ARTPREU.close;

 Dgeneral.ARTICULO.first;
while not (Dgeneral.ARTICULO.eof) do
begin
grabar:=True;
art_Alb:=Dgeneral.ARTICULO.fieldbyname('ART_COD').asstring;

if art_Alb='' then
grabar:=False
else
      if (edit5.text<>'') and (edit7.text<>'') then
      begin
         if (strtofloat(art_alb)<strtofloat(edit5.text)) or (strtofloat(art_alb)>strtofloat(edit7.text)) then
         grabar:=False;
      end;

if (ComboGrup.KeyValue<>'0') and (ComboGrup.KeyValue<>null) then
if Dgeneral.ARTICULO.fieldbyname('ART_GRU').asstring<>ComboGrup.KeyValue then
grabar:=False;

  if grabar then
  begin
        Dgeneral.ARTNOMT.first;
     while not (Dgeneral.ARTNOMT.eof) do
     begin
       if (tar<>6) or (tar=6) and (Dgeneral.ARTNOMT.fieldbyname('G_COD').asstring=Dbtar.KeyValue) then
       begin
           if not (Dgeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([art_alb,Dgeneral.ARTNOMT.fieldbyname('G_COD').asstring]),[])) then
           begin
            Dgeneral.ARTPREU.append;
            Dgeneral.ARTPREU.fieldbyname('ART_TAR').asString:=Dgeneral.ARTNOMT.fieldbyname('G_COD').asstring;
            Dgeneral.ARTPREU.fieldbyname('ART_COD').asstring:=art_alb;
            Dgeneral.ARTPREU.post;
           end;
        end;
     Dgeneral.ARTNOMT.Next;
     end;
  end;

Dgeneral.ARTICULO.next;
end;
        Dcliente.ARTPREU.open;
        panel8.Visible:=False;
  DbTar.SetFocus;
end;

if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmTarEsp1.BtnAltaClick(Sender: TObject);
begin
if panel5.enabled then
Exit;
panel2.Enabled:=False;
panel1.Visible:=True;
Edit1.SetFocus;
end;



procedure TFrmTarEsp1.Edit1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ORD(key)=113) then
btnbuscar.SearchBtnClick(Self);
end;





procedure TFrmTarEsp1.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
  if (key = #27) then
  begin
  panel2.Enabled:=True;
  Panel1.visible:=False;
  Dbgrid1.SetFocus;
  end;

if key=#13 then
begin
if edit1.Text='' then
Exit;
if  not (Dgeneral.ARTICULO.Locate('ART_COD',edit1.text,[]))
or (Dgeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([edit1.text,DbTar.KeyValue]),[])) then
Missatge(Ms(94)+' '+Ms(156)+' o'+Ms(331)+' a la tarifa', Ms(105), Application, mb_ok+mb_iconHand)
else
begin
 Dcliente.ARTPREU.close;
     Dgeneral.ARTPREU.append;
     Dgeneral.ARTPREU.fieldbyname('ART_TAR').asinteger:=dbTar.KeyValue;
     Dgeneral.ARTPREU.fieldbyname('ART_COD').asstring:=edit1.text;
     Dgeneral.ARTPREU.post;
  Dcliente.ARTPREU.open;
end;
   edit1.Text:='';
   edit1.setfocus;
end;

if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmTarEsp1.DBTarKeyPress(Sender: TObject; var Key: Char);
begin
if key=#13 then
Combogrup.SetFocus;
    if (key = #27) then
    close;
end;



procedure TFrmTarEsp1.DBGrid1Enter(Sender: TObject);
begin
panel5.enabled:=False;
Dbgrid1.SelectedIndex:=2;
end;

procedure TFrmTarEsp1.DBTarEnter(Sender: TObject);
begin
Dcliente.ARTPREU.close;
end;


procedure TFrmTarEsp1.BtnArticleClick(Sender: TObject);
begin
if not panel5.enabled then
exit;
panel8.Visible:=True;
Edit5.SetFocus;
end;

procedure TFrmTarEsp1.Edit5KeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);

end;

procedure TFrmTarEsp1.Edit5KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ORD(key)=113) then
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmTarEsp1.EditDate1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#13 then
perform(wm_nextdlgctl,0, 0);
end;



procedure TFrmTarEsp1.comboDiaKeyPress(Sender: TObject; var Key: Char);
var
camp:string;
begin
if ord(key)=32 then
begin
comboDia.itemindex:=-1;
key:=#0;
end;

if key=#13 then
begin               //per grup graba l'actual grup
if (ComboGrup.KeyValue<>'0') and (ComboGrup.KeyValue<>null) then
begin
Dgeneral.ARTICULO.first;
   while not Dgeneral.ARTICULO.eof do
   begin
    if ( Dgeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([Dgeneral.ARTICULO.fieldbyname('ART_COD').asstring,DbTar.KeyValue]),[])) then
    begin
     Dgeneral.ARTPREU.edit;
     Dgeneral.ARTPREU.fieldbyname('ART_gru').asstring:=Dgeneral.ARTICULO.fieldbyname('ART_GRU').asstring;
     Dgeneral.ARTPREU.post;
    end;
      Dgeneral.ARTICULO.Next;
   end;
end;
DCliente.ARTPREU.open;
DCliente.ARTPREU.filter:=DCliente.ARTPREU.fieldbyname('ART_TAR').FieldName+'='+inttostr(DBTar.KeyValue);

if (ComboGrup.KeyValue<>'0') and (ComboGrup.KeyValue<>null) then
DCliente.ARTPREU.filter:=DCliente.ARTPREU.filter+' AND '+DCliente.ARTPREU.fieldbyname('ART_gru').FieldName+'='+inttostr(Combogrup.KeyValue);

  if (Combodia.text<>'') then
  camp:=inttostr(combodia.itemindex+1)
  else
  camp:=BuscaTarAct(datetostr(date));

          dbgrid1.Columns[2].fieldname:='PV'+camp;
          dbgrid1.Columns[3].fieldname:='PV'+camp+'s';
          dbgrid1.Columns[4].fieldname:='DTO'+camp;
     DCliente.tar_cli:= camp;
     Dbgrid1.setfocus;
end
else
key:=#0;
end;



procedure TFrmTarEsp1.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
if key=#13 then
Combodia.SetFocus;

 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;

end.
