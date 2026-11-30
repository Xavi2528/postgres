unit Gpant;

interface

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, Mask, Dbnum, Grids, DBGrids, StdCtrls, ExtCtrls, DBTables, DB,
  DBCtrls,Printers;


type
  TFrmGPant = class(TForm)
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
    BtnCop: TSpeedButton;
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
    procedure Edit7Exit(Sender: TObject);
    procedure Edit6KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure FormShow(Sender: TObject);
    procedure BtnCopClick(Sender: TObject);
  private
    { Private declarations }
    Taula: TTable;
    Inter:Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmGPant: TFrmGPant;
    lock:boolean;
    Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses DataBases,DmGeneral,utils, Idiomas, PanTsel;


procedure TFrmGPant.control(Sender: TObject);
begin
 if trim(edit1.text)='0' then
 Exit;

  Taula.Refresh;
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
   Taula.edit;
   end
   else
   edit1.text:='';
end;



procedure TFrmGPant.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmGPant.Grabar;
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
            if not buscar then
	    begin
            Bases.Query1.close;
            Bases.Query1.sql.clear;
            Bases.Query1.sql.add('select * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\T15PANT.db"');
            Bases.query1.sql.add('order by G_COD desc');
            Bases.Query1.Open;
 	    	       num:=inttostr(Bases.Query1.FieldByName('G_COD').asinteger+1);
            Edit1.text:=num;
 	   Taula.append;
            end;

 	   Taula.fields[0].asstring:=Edit1.text;
	   Taula.fields[1].asstring:=Edit2.text;
           Taula.post;
           end;

     Ctrl:=false;
     Edit1.text:='';
     Edit1.setfocus;
end;


procedure TFrmGPant.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmGPant.BtnAnularClick(Sender: TObject);
begin
    if (TRIM(Edit1.text)<>'') and (Ctrl) and (not lock)
   	or (dbgrid1.Focused) and  (Taula.recordCount>0) then
    begin
     	 if missatge(Ms(0)+' '+dbgrid1.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
            if dgeneral.TIENDA.locate('EM_PANT',edit1.text,[]) then
            begin
            Missatge(Ms(113)+' '+mS(518),Ms(105),Application, mb_ok+mb_iconInformation);
            Exit;
            end;
         Taula.Delete;
         Taula.Refresh;
                 try
                 deletefile(unitat+'\facwin\'+emp_act+'\T15CP'+edit1.text+'.db');
                 deletefile(unitat+'\facwin\'+emp_act+'\T15GP'+edit1.text+'.db');
                 except
                 end;
         Ctrl:=false;
         Edit1.text:='';
         Edit1.setfocus;
         end;
    end;
end;


procedure TFrmGPant.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmGPant.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=CaFree;
end;



procedure TFrmGPant.Edit1Enter(Sender: TObject);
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



procedure TFrmGPant.FormCreate(Sender: TObject);
begin
Ctrl:=false;
Label1.Caption := Ms(0);
Label10.Caption := Ms(2);
  dbgrid1.Columns[0].title.Caption:=Ms(0);
  dbgrid1.Columns[1].title.caption:=Ms(2);
  caption:=Ms(249)+' Pantalla';
Taula := (DBgrid1.Datasource.Dataset as TTable);
  edit1.text:='';
end;


procedure TFrmGPant.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmGPant.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmGPant.Edit2Exit(Sender: TObject);
begin
grabar;
end;


procedure TFrmGPant.Edit7Exit(Sender: TObject);
begin
Grabar;
end;

procedure TFrmGPant.Edit6KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',DecimalSeparator, #8]) then
key:=#0;
end;

procedure TFrmGPant.DBGrid1DblClick(Sender: TObject);
begin
if trim(Edit1.text)='' then
begin
grabar;
Edit1.Text:= DBGrid1.Fields[0].AsString;
perform(wm_nextdlgctl,0, 0);
end;
end;

procedure TFrmGPant.FormShow(Sender: TObject);
begin
  Taula1.open;
end;


procedure TFrmGPant.BtnCopClick(Sender: TObject);
var
pant:string;
begin
if Edit1.text='' then
Exit;
    FrmPantSel:=TFrmPantSel.create(self);
    FrmPantSel.label1.caption:='Copia de';
          with FrmPantSel do
          try
          showmodal;
          finally
          pant:=format;
          free;
          end;

if Pant<>'' then
begin
if missatge('Copiar Pantalla ?',Ms(105),application,mb_yesno +mb_iconQuestion+mb_defbutton2)<>6 then
Exit;
DGeneral.T15PANT.locate('G_COD',Pant,[]);
   copyfile(Pchar(unitat+'\facwin\'+emp_act+'\T15CP'+pant+'.db'),Pchar(unitat+'\facwin\'+emp_act+'\T15CP'+edit1.Text+'.db'),false);
   copyfile(Pchar(unitat+'\facwin\'+emp_act+'\T15GP'+pant+'.db'),Pchar(unitat+'\facwin\'+emp_act+'\T15GP'+edit1.Text+'.db'),false);
end;
end;



end.
