unit Telefono;

interface

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, DBTables, DB, Dbnum,
  Mask, DBCtrls, buscar1, utils;

  type
  TFrmTel = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Label3: TLabel;
    Panel3: TPanel;
    btnOk: TSpeedButton;
    btnSalir: TSpeedButton;
    BtnCancel: TSpeedButton;
    Edit1: TEdit;
    DBEdit2: TDBEdit;
    DBEdit3: TDBEdit;
    Taula: TTable;
    DataTaula: TDataSource;
    DBEdit4: TDBEdit;
    Label2: TLabel;
    Label7: TLabel;
    Label9: TLabel;
    DBEdit8: TDBEdit;
    ComboGfact: TDBLookupComboBox;
    Label4: TLabel;
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit1Enter(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure Edit7Exit(Sender: TObject);
    procedure FormActivate(Sender: TObject);
  private
    { Private declarations }
    lock,Inter:Boolean;
    Ctrl,buscar: Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmTel: TFrmTel;

implementation

{$R *.DFM}
uses idiomas,DataBases;


procedure TFrmTel.control(Sender: TObject);
begin
if Ctrl then
Exit;
   Ctrl:=true;
   lock:=false;
   buscar:=false;

  Taula.refresh;
   if trim(edit1.text)<>'' then
   buscar:= Taula.locate('G_COD',edit1.text,[]);

     if buscar then
     begin
        try
        Taula.edit;
        except
        lock:=True;
        end;
     end
     else
     begin
     Taula.append;
        Bases.AVISOG.first;
     Taula.fieldbyname('G_TIP').asstring:=Bases.AVISOG.fieldbyname('g_cod').asstring;
     end;
end;



procedure TFrmTel.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmTel.Grabar;
var
num:string;
button:integer;
Taula1: TTable;
begin
button:=0;
	if (Ctrl) and not(lock) and (trim(Dbedit3.Text)<>'') then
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
                Taula1:=Bases.AVISOT;
		Taula1.Refresh;
                Taula1.last;
                num:=inttostr(Taula1.FieldByName('G_COD').asinteger+1);
                Edit1.text:=num;
                end;

        Taula.fieldbyname('G_COD').asstring:=edit1.text;
        Taula.post;
	end
        else
    	Taula.Cancel;

Ctrl:=false;
Edit1.text:='';
Edit1.setfocus;
end;


procedure TFrmTel.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmTel.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmTel.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
Taula.close;
Action:=CaFree;
end;



procedure TFrmTel.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 dbedit3.setfocus
 else
 begin
 Inter:=False;
 Taula.append;
 end;
end;


procedure TFrmTel.FormCreate(Sender: TObject);
begin
Taula.Tablename:=unitat+'\facwin\AVISOT.db';
Taula.open;

Caption := Ms(42);
Ctrl:=false;
Edit1.text:='';

Label1.Caption := Ms(0);
Label3.Caption := Ms(2);
Label2.caption:=Ms(173);
Label9.caption:=Ms(42);
Label4.caption:=Ms(61)+' '+ Ms(42);
end;


procedure TFrmTel.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmTel.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;



procedure TFrmTel.Edit7Exit(Sender: TObject);
begin
Grabar;
end;


procedure TFrmTel.FormActivate(Sender: TObject);
begin
Control(Sender);
dbedit3.setfocus;
end;



end.
