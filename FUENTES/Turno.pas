unit Turno;

interface

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, Mask, Dbnum, Grids, DBGrids, StdCtrls, ExtCtrls, DBTables, DB,
  DBCtrls,Printers;


type
  TFrmTurno = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Label10: TLabel;
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    btnSalir: TSpeedButton;
    BtnCancel: TSpeedButton;
    Edit2: TEdit;
    Edit1: TEdit;
    Panel4: TPanel;
    DBGrid1: TDBGrid;
    Taula1: TTable;
    DataTaula: TDataSource;
    Edit4: TEdit;
    Label4: TLabel;
    Edit3: TEdit;
    Label2: TLabel;
    Edit5: TEdit;
    Label3: TLabel;
    Edit6: TEdit;
    Label5: TLabel;
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit1Enter(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure Edit2Exit(Sender: TObject);
    procedure Edit6KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure FormShow(Sender: TObject);
  private
    { Private declarations }
    Taula: TTable;
    Inter:Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmTurno: TFrmTurno;
    lock,Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses DataBases,DmGeneral, RepGrup,utils, Idiomas;


procedure TFrmTurno.control(Sender: TObject);
begin
  Taula.Refresh;
if Ctrl then
Exit;
   Ctrl:=true;
   lock:=false;
   buscar:=false;

   if trim(edit1.text)<>'' then
   begin
   buscar:= Taula.locate('g_cod',edit1.text,[]);
   Panel4.Enabled:=False;
   end;

   if buscar then
   begin
   Edit2.text:=Taula.fields[1].asstring;
   Edit3.text:=copy(Taula.fieldbyname('G_HORI').asstring,1,POS(':',Taula.fieldbyname('G_HORI').asstring)-1);
   Edit4.text:=copy(Taula.fieldbyname('G_HORI').asstring,POS(':',Taula.fieldbyname('G_HORI').asstring)+1,2);
   Edit5.text:=copy(Taula.fieldbyname('G_HORF').asstring,1,POS(':',Taula.fieldbyname('G_HORF').asstring)-1);
   Edit6.text:=copy(Taula.fieldbyname('G_HORF').asstring,POS(':',Taula.fieldbyname('G_HORF').asstring)+1,2);
       try
       Taula.edit;
       except
       lock:=True;
       end;
   end;
end;



procedure TFrmTurno.FormKeyPress(Sender: TObject; var Key: Char);
begin
 if (key = #13) then
 perform(wm_nextdlgctl,0, 0);
 	if (key = #27) then
	begin
	   if not Ctrl then
   	   close
	   else
   	  Grabar;
	end;
end;


procedure TFrmTurno.Grabar;
var
num:string;
button:integer;
begin
button:=0;
	if (Ctrl) and not(lock) and (trim(Edit2.Text)<>'') then
	begin
           if Inter then
   	   button:=6
           else
	   button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconexclamation);
        end;

if Button = 6 then
begin
if edit4.Text='' then
edit4.Text:='00';
if length(edit4.text)=1 then
edit4.Text:='0'+edit4.Text;

if edit6.Text='' then
edit6.Text:='00';
if length(edit6.text)=1 then
edit6.Text:='0'+edit6.Text;

  try
  strtotime(edit3.Text+':'+edit4.Text);
  strtotime(edit5.Text+':'+edit6.Text);
  except
  Missatge('ERROR HORA, Reintenta ',Ms(105),Application, mb_ok+mb_iconstop);
  edit3.SetFocus;
  Exit;
  end;

              if not buscar then
    	      begin
              Taula1.Refresh;
                 Bases.QueryCli.Close;
                 Bases.queryCli.sql.clear;
                 Bases.QueryCli.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\T49TURNO.db" order by G_COD desc');
                 Bases.QueryCli.Open;
 	    	       num:=inttostr(Bases.QueryCli.FieldByName('G_COD').asinteger+1);
	            Edit1.text:=num;

                  if Taula1.locate('G_COD',edit1.text,[]) then
                  begin
                  Button:=0;
                  Missatge('Clave Primaria Existente',Ms(105),Application, mb_ok+mb_iconstop);
                  end;
              end;

         if button=6 then
         begin
           if not buscar then
	   Taula.append;
	       Taula.fields[0].asstring:=Edit1.text;
	       Taula.fields[1].asstring:=Edit2.text;
               Taula.fieldbyname('G_HORI').asstring:=Edit3.text+':'+Edit4.text;
               Taula.fieldbyname('G_HORF').asstring:=Edit5.text+':'+Edit6.text;
           Taula.post;
         end;
 end;
     Ctrl:=false;
     Edit1.text:='';
     Edit1.setfocus;
end;


procedure TFrmTurno.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmTurno.BtnAnularClick(Sender: TObject);
begin
    if (TRIM(Edit1.text)<>'') and (Ctrl) and (not lock)
   	or (dbgrid1.Focused) and  (Taula.recordCount>0) then
    begin
	 if missatge(Ms(0)+' '+dbgrid1.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
            Taula.Delete;
            Taula.Refresh;
            Ctrl:=false;
            Edit1.text:='';
            Edit1.setfocus;
         end;
    end;
end;

procedure TFrmTurno.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmTurno.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=CaFree;
end;



procedure TFrmTurno.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 Edit2.setfocus
 else
  begin
  Inter:=False;
  Edit2.text:='';
  edit3.Text:='';
  edit4.Text:='';
  edit5.Text:='';
  edit6.Text:='';
  Panel4.Enabled:=True;
  end;
end;



procedure TFrmTurno.FormCreate(Sender: TObject);
begin
Ctrl:=false;
Label1.Caption := Ms(0);
Label10.Caption := Ms(2);
  dbgrid1.Columns[0].title.Caption:=Ms(0);
  dbgrid1.Columns[1].title.caption:=Ms(2);
  caption:=Ms(612);
  Taula := Dgeneral.TURNO;
  edit1.text:='';
end;


procedure TFrmTurno.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmTurno.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmTurno.Edit2Exit(Sender: TObject);
begin
grabar;
end;


procedure TFrmTurno.Edit6KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',DecimalSeparator, #8]) then
key:=#0;
end;

procedure TFrmTurno.DBGrid1DblClick(Sender: TObject);
begin
if trim(Edit1.text)='' then
begin
grabar;
Edit1.Text:= DBGrid1.Fields[0].AsString;
perform(wm_nextdlgctl,0, 0);
end;
end;

procedure TFrmTurno.FormShow(Sender: TObject);
begin
  Taula1.open;
end;

end.
