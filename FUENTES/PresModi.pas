unit PresModi;

interface

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Db,
  DBTables, Buttons, DBCtrls, Grids, DBGrids, StdCtrls, ExtCtrls, BDE,
  Editdate, Mask, Dbnum, Variants, buscar1, DBEdate;
 
type
  TFrmPresModi = class(TForm)
    Panel1: TPanel;
    DBGrid1: TDBGrid;
    Panel3: TPanel;
    Btnsalir: TSpeedButton;
    Panel2: TPanel;
    DBNum2: TDBNum;
    DBNum1: TDBNum;
    Label2: TLabel;
    Panel4: TPanel;
    Label3: TLabel;
    EditDate1: TEditDate;
    Label1: TLabel;
    EditDate2: TEditDate;
    Label4: TLabel;
    Label6: TLabel;
    Edit1: TEdit;
    btnBuscar: Tbuscar1;
    Nueva: TSpeedButton;
    Panel5: TPanel;
    DBEditDate1: TDBEditDate;
    Label5: TLabel;
    BtnAnular: TSpeedButton;
    procedure BtnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure EditDate2Exit(Sender: TObject);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure DBNum1Exit(Sender: TObject);
    procedure DBGrid1Enter(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure btnBuscarClick(Sender: TObject);
    procedure Edit1Enter(Sender: TObject);
    procedure Edit1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure NuevaClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
  private
    { Private declarations }
    procedure Grabar;
    procedure CreaQuery(Inicio:Integer);
   public
    { Public declarations }
  end;

var
      FrmPresModi: TFrmPresModi;


implementation

{$R *.DFM}
uses idiomas, utils, Ucrear, DmGeneral, DataBases, DGenCen;


procedure TFrmPresModi.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmPresModi.FormCreate(Sender: TObject);
begin
label5.caption:=Ms(197);
Label6.caption:=Ms(557);
editdate1.Text:=datetostr(date);
editdate2.Text:=datetostr(date);
label3.caption:=Ms(197)+' Inicial';
label1.caption:=Ms(197)+' Final';
label4.caption:=uppercase(Ms(365));
dbgrid1.columns[1].title.caption:=Ms(557);
dbgrid1.columns[2].title.caption:=Ms(197);
dbgrid1.columns[5].title.caption:=label4.caption;

BtnBuscar.Datasource:= Dgeneral.DataTrab;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(34));
BtnBuscar.Field := Dgeneral.TRABAJADOR.Fields[3];
end;



procedure TFrmPresModi.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DGeneraC);
close;
end;


procedure TFrmPresModi.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key=#13)  and not (DBgrid1.Focused) then
perform(wm_nextdlgctl,0, 0);

   if (key = #27) then
   begin
     if Panel2.visible then
     Grabar
     else
        begin
        Panel4.Enabled:=True;
        Edit1.SetFocus;
        end;
   end;
end;



procedure TFrmPresModi.EditDate2Exit(Sender: TObject);
begin
CreaQuery(0);
end;


procedure TFrmPresModi.CreaQuery(Inicio:Integer);
var
horaF,tothora:TDateTime;
begin
Bases.TMPHOR.Close;
Bases.TMPHOR.EmptyTable;
Bases.TMPHOR.Open;

Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T60PRES.db"');
Bases.Query3.sql.add('WHERE (G_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
Bases.Query3.sql.add('AND (G_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
      if (Edit1.text<>'') then
      Bases.Query3.sql.add('AND G_COD='+edit1.Text);
Bases.Query3.SQL.Add('Order by G_COD,G_FEC,G_HORE');
Bases.Query3.open;

    if Bases.Query3.Eof then
    begin
    Missatge(Ms(229), Ms(105), Application, mb_ok+mb_iconHand);
    Exit;
    end;
Panel4.Enabled:=False;

      while not Bases.Query3.Eof do
      begin
      Bases.TMPHOR.append;

      Bases.TMPHOR.fieldbyname('G_NOMJ').asstring:=UPPERCASE(Ms(24+DayofWeek(strTodate(Bases.Query3.fieldbyname('G_FEC').asstring))));
      Bases.TMPHOR.fieldbyname('TPV_DOC').asstring:=Bases.Query3.FieldByName('G_COD').asString;
      Bases.TMPHOR.fieldbyname('TPV_FEC').asstring:=Bases.Query3.FieldByName('G_FEC').asString;
      Bases.TMPHOR.fieldbyname('TPV_DES').asstring:=Bases.Query3.FieldByName('G_DES').asString;
      Bases.TMPHOR.fieldbyname('G_HORE').asstring:=Bases.Query3.FieldByName('G_HORE').asString;
      Bases.TMPHOR.fieldbyname('G_HORS').asstring:=Bases.Query3.FieldByName('G_HORS').asString;

             if Bases.Query3.FieldByName('G_HORS').asString<>'' then
             begin
             horaF:= strtotime( Bases.Query3.FieldByName('G_HORS').asString);
             totHora:=  (strtotime( Bases.Query3.FieldByName('G_HORS').asString) - strtotime(Bases.Query3.FieldByName('G_HORE').asString));

               if horaF >= strtotime( '00:00') then
               begin
               totHora:= strtotime( '23:59') - strtotime( Bases.Query3.FieldByName('G_HORE').asString);
               totHora:= totHora+ (  strtotime( Bases.Query3.FieldByName('G_HORS').asString) - strtotime( '00:00') );
               totHora:= totHora+ strtotime( '00:01');
               end;
             Bases.TMPHOR.fieldbyname('G_HOR').asstring:=timetostr(totHora);

                 if copy(Bases.TMPHOR.fieldbyname('G_HOR').asstring,5,1)=':' then
                 Bases.TMPHOR.fieldbyname('G_HOR').asstring:=  copy(Bases.TMPHOR.fieldbyname('G_HOR').asstring,1,4);
             end;

          Bases.TMPHOR.Post;
      Bases.Query3.next;
      end;

Bases.TMPHOR.first;
Bases.TMPHOR.MoveBy(Inicio);
end;




procedure TFrmPresModi.DBGrid1KeyPress(Sender: TObject; var Key: Char);
var
trab,fec,hora,horaf:string;
begin
if (key=#13) and (Bases.TMPHOR.fieldbyname('TPV_DOC').asString<>'') then
begin
Panel2.Visible:=True;
trab:=Bases.TMPHOR.fieldbyname('TPV_DOC').asString;
fec:=Bases.TMPHOR.fieldbyname('TPV_FEC').asString;
hora:=Bases.TMPHOR.fieldbyname('G_HORE').asString;
horaf:=Bases.TMPHOR.fieldbyname('G_HORS').asString;

DGenerac.PRESENCIA.Locate('g_cod'+';'+'g_fec'+';'+'g_hore',vararrayof([trab,fec,hora]),[]);
DGeneraC.PRESENCIA.edit;

DBnum2.SetFocus;
end;
end;




procedure TFrmPresModi.DBNum1Exit(Sender: TObject);
begin
grabar;
end;



procedure TFrmPresModi.Grabar;
begin
try
if (panel5.Visible) then
begin
  if (Dbeditdate1.Text='') then
  begin
  Dbeditdate1.SetFocus;
  exit;
  end;

  if (Dgenerac.PRESENCIA.FieldByName('G_HORE').asstring='') then
  Dgenerac.PRESENCIA.FieldByName('G_HORE').asstring:='00:00';

  if Bases.TMPHOR.Locate('tpv_doc'+';'+'tpv_fec'+';'+'g_hore',vararrayof([Edit1.text,Dbeditdate1.text,Dgenerac.PRESENCIA.FieldByName('G_HORE').asstring]),[]) then
  begin
  Dgenerac.PRESENCIA.cancel;
  Missatge(Dbeditdate1.Text+' '+Ms(331), Ms(105), Application, mb_ok+mb_iconHand);
  Exit;
  end;
end;

  if missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion)=6 then
  begin
   if (panel5.Visible) then
   begin
     if Dgeneral.TRABAJADOR.locate('G_COD',Edit1.text, []) then
     Dgenerac.PRESENCIA.FieldByName('G_DES').asstring:=Dgeneral.TRABAJADOR.fieldbyname('G_DES').asstring;
   end;

   Dgenerac.PRESENCIA.Post;
       Panel2.visible:=false;

       if panel5.Visible then
       CreaQuery(0)
       else
       CreaQuery(Bases.TMPHOR.RecNo);
  end
  else
  Dgenerac.PRESENCIA.Cancel;

finally
    Panel5.visible:=false;
dbgrid1.SetFocus;
end;
end;



procedure TFrmPresModi.DBGrid1Enter(Sender: TObject);
begin
Panel2.visible:=false;
end;



procedure TFrmPresModi.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
 if key=#27 then
 close;

if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmPresModi.btnBuscarClick(Sender: TObject);
begin
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmPresModi.Edit1Enter(Sender: TObject);
begin
Bases.TMPHOR.Close;
Bases.TMPHOR.EmptyTable;
Bases.TMPHOR.Open;
end;



procedure TFrmPresModi.Edit1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnBuscarClick(Sender);
end;



procedure TFrmPresModi.NuevaClick(Sender: TObject);
begin
if panel5.Visible then
Exit;
 Dgenerac.PRESENCIA.append;
 Dgenerac.PRESENCIA.fieldbyname('G_COD').asString:=Edit1.text;
 Panel2.Visible:=True;
 panel5.Visible:=True;
 Dbeditdate1.SetFocus;
end;




procedure TFrmPresModi.BtnAnularClick(Sender: TObject);
var
hora:string;
begin
if Bases.TMPHOR.RecordCount=0 then
Exit;

hora:=Bases.TMPHOR.fieldbyname('G_HORE').asString;

If missatge(Bases.TMPHOR.fieldbyname('TPV_FEC').asString+' Hora: '+hora+' '+Ms(177)+'?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
exit;
  if DGenerac.PRESENCIA.Locate('g_cod'+';'+'g_fec'+';'+'g_hore',vararrayof([Edit1.text,Bases.TMPHOR.fieldbyname('TPV_FEC').asString,hora]),[]) then
  begin
  DGeneraC.PRESENCIA.delete;
  CreaQuery(0);
  end;
end;


end.



