unit TipDiario;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, Mask, Dbnum, Grids, DBGrids, StdCtrls, ExtCtrls, DBTables, DB,
  utils, Idiomas, EditConta;

type
  TFrmTDiario = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Label10: TLabel;
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    btnSalir: TSpeedButton;
    BtnCancel: TSpeedButton;
    Edit2: TEdit;
    Panel4: TPanel;
    DBGrid1: TDBGrid;
    DBNum1: TDBNum;
    Label5: TLabel;
    Edit1Conta: TEditConta;
    Edit3: TEdit;
    Edit1: TEdit;
    Label2: TLabel;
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
    procedure DBNum1Enter(Sender: TObject);
    procedure Edit3KeyPress(Sender: TObject; var Key: Char);
    procedure FormActivate(Sender: TObject);
  private
    { Private declarations }
    Taula: TTable;
    Inter:Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmTDiario: TFrmTDiario;
    lock:boolean;
    Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses Ucrear, DmGeneral;


procedure TFrmTDiario.control(Sender: TObject);
begin
if Ctrl then
Exit;
        Ctrl:=True;
        lock:=False;
        buscar:=False;

  if trim(edit1.text)<>'' then
  buscar:= Taula.locate('G_COD',edit1.text,[]);

  if buscar then
  begin
  Edit2.text:=Taula.fieldbyname('G_DES').asstring;
  Edit3.text:=Taula.fieldbyname('G_NUM').asstring;
  Edit1Conta.text:=Taula.fieldbyname('G_CTA').asstring;
       try
       Taula.edit;
       except
          begin
          Missatge(Ms(0)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
          lock:=True;
          end;
       end;
   end;
end;



procedure TFrmTDiario.FormKeyPress(Sender: TObject; var Key: Char);
begin
 if (key = #13) then
 perform(wm_nextdlgctl,0, 0);
 	if (key = #27) then
	begin
	   IF not Ctrl then
   	   close
	   else
   	  Grabar;
	end;
end;


procedure TFrmTDiario.Grabar;
var
button:integer;
num:string;
begin
   button:=0;
	if (Ctrl) and not(lock) then
	begin
      	   if Inter then
   	   button:=6
	   else
	   button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconexclamation);
   	end;
   	    Ctrl:=false;

   	 if Button = 6 then
   	 begin
	       if not buscar then
	       begin
               Taula1.Refresh;
               Taula1.last;
 	    	   num:=inttostr(Taula1.FieldByName('G_COD').asinteger+1);
                Edit1.text:=num;
                   Taula.append;
		   Taula.fieldbyname('G_COD').asstring:=Edit1.Text;
               end
               else
               Taula.Edit;

    	 Taula.fieldByname('G_DES').asstring:=Edit2.text;
    	 Taula.fieldbyname('G_NUM').asstring:=Edit3.text;
         Taula.fieldbyname('G_CTA').asstring:=Edit1Conta.text;
	 Taula.post;
         end;
Ctrl:=false;
Edit1.text:='';
Edit1.setfocus;
end;


procedure TFrmTDiario.BtnSalirClick(Sender: TObject);
begin
 close;
end;



procedure TFrmTDiario.BtnAnularClick(Sender: TObject);
begin
	if (TRIM(Edit1.text)<>'') and (buscar) and (not lock)  then
    begin
	 if missatge(Edit1.Text+' '+ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
              TAULA.Delete;
 	    Ctrl:=false;
              Edit1.text:='';
              Edit1.setfocus;
          end;
      end;
end;

procedure TFrmTDiario.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmTDiario.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Taula1.close;
Action:=CaFree;
end;



procedure TFrmTDiario.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 Edit2.setfocus
 else
  begin
  Inter:=False;
  Edit2.text:='';
  Edit3.text:='';
  Edit1Conta.text:='';
  end;
end;



procedure TFrmTDiario.FormCreate(Sender: TObject);
begin
Ctrl:=false;
Label10.Caption := Ms(2);
Label2.Caption := Ms(0);
caption:=Ms(240);
Label1.caption:=Ms(380);
Label5.caption:=Ms(425);
dbgrid1.Columns[1].title.Caption:=MS(380);
dbgrid1.Columns[2].title.Caption:=MS(2);
Taula := Dgeneral.Subdiari;
end;



procedure TFrmTDiario.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmTDiario.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;

procedure TFrmTDiario.DBNum1Enter(Sender: TObject);
begin
grabar;
end;

procedure TFrmTDiario.Edit3KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmTDiario.FormActivate(Sender: TObject);
begin
  Taula1.open;
end;

end.
