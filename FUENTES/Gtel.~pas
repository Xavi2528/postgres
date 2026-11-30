unit Gtel;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Db, DBTables, Buttons, DBCtrls, Grids, DBGrids, Mask, StdCtrls, ExtCtrls;

type
  TFrmGTel = class(TForm)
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
    DBEdit2: TDBEdit;
    Panel4: TPanel;
    DBGrid1: TDBGrid;
    Taula1: TTable;
    DataTaula: TDataSource;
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
    procedure DBGrid1DblClick(Sender: TObject);
    procedure DBEdit2Enter(Sender: TObject);
  private
    { Private declarations }
    Inter:Boolean;
    Taula: TTable;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmGTel: TFrmGTel;
    lock:boolean;
    Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses utils, Idiomas, DataBases, Ucrear;



procedure TFrmGTel.control(Sender: TObject);
begin
if Ctrl then
Exit;
   Ctrl:=true;
   lock:=false;
   buscar:=false;

   if trim(edit1.text)<>'' then
   begin
   buscar:= Taula.locate('G_COD',edit1.text,[]);
   Panel4.Enabled:=False;
   end;

    if buscar then
    begin
	Edit2.text:=Taula.fields[1].asstring;
       try
       Taula.edit;
       except
       lock:=True;
       end;
    end
    else
    Taula.append;
end;



procedure TFrmGTel.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmGTel.Grabar;
var
num:string;
button:integer;
begin
   button:=0;
	if (Ctrl=true) and not(lock) and (trim(Edit2.Text)<>'') then
	begin
          if Inter then
          button:=6
          else
	  button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconexclamation);
         end;

   	if Button = 6 then
   	begin
              if not buscar then
              begin
              Taula1.Refresh;
              Taula1.last;               //li asigna un número correlatiu
              num:=inttostr(Taula1.FieldByName('G_COD').asinteger+1);
              Edit1.text:=num;
              end;

   	 Taula.fields[0].asstring:=Edit1.text;
    	 Taula.fields[1].asstring:=Edit2.text;
	 Taula.post;
 	end
        else
        Taula.Cancel;

 Ctrl:=false;
 Edit1.text:='';
 Edit1.setfocus;
end;


procedure TFrmGTel.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmGTel.BtnAnularClick(Sender: TObject);
begin
if (Edit1.Text='1') or (Edit1.Text='2') then
Exit;
     if (TRIM(Edit1.text)<>'') and  (Ctrl=True) and (not lock)
         or (dbgrid1.Focused) then
     begin
	 if missatge(Ms(0)+' '+dbgrid1.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
         Taula.Delete;
         Ctrl:=false;
         Edit1.text:='';
         Edit1.setfocus;
         end;
     end;
end;



procedure TFrmGTel.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmGTel.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
Taula1.close;
Action:=CaFree;
end;



procedure TFrmGTel.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 Edit2.setfocus
 else
  begin
  Inter:=False;
  Edit2.text:='';
  Panel4.Enabled:=True;
  end;
end;



procedure TFrmGTel.FormCreate(Sender: TObject);
begin
Taula := Bases.AVISOG;
Taula1.Tablename:=unitat+'\facwin\AVISOG.db';
Taula1.open;

Ctrl:=false;
Label1.Caption := Ms(0);
Label10.Caption := Ms(2);

  dbgrid1.Columns[0].title.Caption:=Ms(0);
  dbgrid1.Columns[1].title.caption:=Ms(2);

caption:=Ms(61)+' de '+ Ms(42);
Edit1.text:='';
end;


procedure TFrmGTel.BtnCancelClick(Sender: TObject);
begin
Lock:=True;
grabar;
end;


procedure TFrmGTel.btnOkClick(Sender: TObject);
begin
Inter:=True;
grabar;
end;


procedure TFrmGTel.DBGrid1DblClick(Sender: TObject);
begin
if trim(Edit1.text)='' then
begin
grabar;
Edit1.Text:= DBGrid1.Fields[0].AsString;
perform(wm_nextdlgctl,0, 0);
end;
end;


procedure TFrmGTel.DBEdit2Enter(Sender: TObject);
begin
Grabar;
end;


end.
