unit TesVer;

interface

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Db,
  DBTables, Buttons, DBCtrls, Grids, DBGrids, StdCtrls, ExtCtrls, BDE,
  Editdate, Mask, Dbnum, Variants, buscar1;
 
type
  TFrmTesVer = class(TForm)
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
  private
    { Private declarations }
    procedure Grabar;
    procedure CreaQuery(Inicio:Integer);
   public
    { Public declarations }
  end;

var
      FrmTesVer: TFrmTesVer;


implementation

{$R *.DFM}
uses utils, idiomas, General, DmGeneral, DataBases, DGenCen;


procedure TFrmTesVer.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmTesVer.FormCreate(Sender: TObject);
begin
caption:='Modificar Presencia '+Frm_General.caption;
Label6.caption:=Ms(266);
editdate1.Text:=datetostr(date);
editdate2.Text:=datetostr(date);
label3.caption:=Ms(126);
label1.caption:=Ms(127);
label4.caption:=Ms(57);
dbgrid1.columns[1].title.caption:=Ms(266);
dbgrid1.columns[2].title.caption:=Ms(197);
dbgrid1.columns[5].title.caption:=Ms(57);

BtnBuscar.Datasource:= Dgeneral.DataTrab;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(34));
BtnBuscar.Field := Dgeneral.TRABAJADOR.Fields[1];
end;



procedure TFrmTesVer.FormClose(Sender: TObject; var Action: TCloseAction);
begin
close;
end;


procedure TFrmTesVer.FormKeyPress(Sender: TObject; var Key: Char);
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



procedure TFrmTesVer.EditDate2Exit(Sender: TObject);
begin
CreaQuery(0);
end;


procedure TFrmTesVer.CreaQuery(Inicio:Integer);
var
camp:string;
I:Integer;
horaF,tothora:TDateTime;
begin
Bases.ALBTMP.close;
Bases.ALBTMP.EmptyTable;
Bases.ALBTMP.Open;

Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT *');
Bases.Query3.sql.add('FROM '+  '"'+unitat+'\central\'+emp_act+'\'+any_Act+'\T60PRES.db"');
Bases.Query3.sql.add('WHERE (G_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
Bases.Query3.sql.add('AND (G_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
      if (Edit1.text<>'') then
      Bases.Query3.sql.add('AND G_COD='+edit1.Text);
Bases.Query3.SQL.Add('Order by G_COD,G_FEC,G_HORE');
Bases.Query3.open;

    if Bases.Query3.Eof then
    begin
    Missatge(Ms(229), Ms(105), Application, mb_ok+mb_iconHand);
    Edit1.setfocus;
    Exit;
    end;
Panel4.Enabled:=False;

      while not Bases.Query3.Eof do
      begin
      Bases.ALBTMP.append;
              for I:=0 to Bases.Query3.FieldCount-1 do
              begin
              camp:=Bases.Query3.fields[I].fieldname;
                 if uppercase(camp)<>'G_ACT' then
                 Bases.ALBTMP.fieldbyname(camp).asstring:=Bases.Query3.fields[I].asstring;
              end;
      Bases.ALBTMP.fieldbyname('G_NOMJ').asstring:=UPPERCASE(Ms(24+DayofWeek(strTodate(Bases.ALBTMP.fieldbyname('G_FEC').asstring))));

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
             Bases.ALBTMP.fieldbyname('G_HOR').asstring:=timetostr(totHora);

                 if copy(Bases.ALBTMP.fieldbyname('G_HOR').asstring,5,1)=':' then
                 Bases.ALBTMP.fieldbyname('G_HOR').asstring:=  copy(Bases.ALBTMP.fieldbyname('G_HOR').asstring,1,4);
             end;

          Bases.ALBTMP.Post;
      Bases.Query3.next;
      end;

Bases.ALBTMP.first;
Bases.ALBTMP.MoveBy(Inicio);
end;




procedure TFrmTesVer.DBGrid1KeyPress(Sender: TObject; var Key: Char);
var
trab,fec,hora,horaf:string;
begin
if (key=#13) and (Bases.ALBTMP.fieldbyname('G_COD').asString<>'') then
begin
Panel2.Visible:=True;
trab:=Bases.ALBTMP.fieldbyname('G_COD').asString;
fec:=Bases.ALBTMP.fieldbyname('G_FEC').asString;
hora:=Bases.ALBTMP.fieldbyname('G_HORE').asString;
horaf:=Bases.ALBTMP.fieldbyname('G_HORS').asString;

DGenerac.PRESENCIA.Locate('g_cod'+';'+'g_fec'+';'+'g_hore',vararrayof([trab,fec,hora]),[]);
DGenerac.PRESENCIA.edit;

DBnum2.SetFocus;
end;
end;




procedure TFrmTesVer.DBNum1Exit(Sender: TObject);
begin
grabar;
end;



procedure TFrmTesVer.Grabar;
begin
  if missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion)=6 then
  begin
   Dgenerac.PRESENCIA.Post;
       Panel2.visible:=false;
       CreaQuery(Bases.ALBTMP.RecNo);
  end
  else
  Dgenerac.PRESENCIA.Cancel;
dbgrid1.SetFocus;
end;



procedure TFrmTesVer.DBGrid1Enter(Sender: TObject);
begin
Panel2.visible:=false;
end;



procedure TFrmTesVer.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
 if key=#27 then
 close;

if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmTesVer.btnBuscarClick(Sender: TObject);
begin
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmTesVer.Edit1Enter(Sender: TObject);
begin
Bases.ALBTMP.close;
Bases.ALBTMP.EmptyTable;
Bases.ALBTMP.Open;
end;



procedure TFrmTesVer.Edit1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnBuscarClick(Sender);
end;



end.



