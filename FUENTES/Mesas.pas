unit Mesas;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,DBGrids, Variants;

type
  TFrmMesa = class(TForm)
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
    DBMes: TCheckBox;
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
    procedure DBMesExit(Sender: TObject);
  private
    { Private declarations }
    Taula: TTable;
    Inter:Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmMesa: TFrmMesa;
    lock:boolean;
    Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses DataBases,Dmgeneral, Utils, idiomas, DGenCen, Ucrear;


procedure TFrmMesa.control(Sender: TObject);
begin
  Taula.Refresh;
if Ctrl then
Exit;
   Ctrl:=true;
   lock:=false;
   buscar:=false;
   Dbmes.Checked:=False;


   if trim(edit1.text)<>'' then
   begin
   buscar:= Taula.locate('G_COD',edit1.text,[]);
   Panel4.Enabled:=False;
   end;

      if buscar then
      begin
	Edit2.text:=Taula.fields[1].asstring;
            if Taula.FieldByName('G_IMP').asBoolean then
             Dbmes.Checked:=True;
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



procedure TFrmMesa.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmMesa.Grabar;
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
	        Taula1.Refresh;
                    if Edit1.text='' then
                    begin
  		    Taula1.last;
 	    	       num:=inttostr(Taula1.FieldByName('G_COD').asinteger+1);
	            Edit1.text:=num;
                    end
                    else
                    begin
        	        if Taula1.locate('G_COD',edit1.text,[]) then
    	                begin
	                Button:=0;
                	Missatge('Clave Primaria Existente',Ms(105),Application, mb_ok+mb_iconstop);
                    	end;
                    end;
                end;

         if button=6 then
         begin
            if not buscar then
            Taula.append;
         Taula.fields[0].asstring:=Edit1.text;
         Taula.fields[1].asstring:=Edit2.text;
         Taula.FieldByName('G_IMP').asBoolean:=Dbmes.Checked;
         Taula.post;
         end;
 end;
     Ctrl:=false;
      Taula1.Refresh;
     Edit1.text:='';
     Edit1.setfocus;
end;


procedure TFrmMesa.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmMesa.BtnAnularClick(Sender: TObject);
begin
    if (TRIM(Edit1.text)<>'') and  (Ctrl=true) and (not lock)
   	or (dbgrid1.Focused) and  (Taula.recordCount>0) then
    begin
	 if missatge(Ms(0)+' '+dbgrid1.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
         Taula.Delete;
         Ctrl:=false;
         Taula1.Refresh;
         EDIT1.text:='';
         EDIT1.setfocus;
         end;
    end;
end;

procedure TFrmMesa.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmMesa.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
CierraData(DGeneraC);
Action:=CaFree;
end;



procedure TFrmMesa.Edit1Enter(Sender: TObject);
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



procedure TFrmMesa.FormCreate(Sender: TObject);
begin
Ctrl:=false;
Label1.Caption := Ms(0);
Label10.Caption := Ms(2);
  dbgrid1.Columns[0].title.Caption:=Ms(0);
  dbgrid1.Columns[1].title.caption:=Ms(2);

Taula:=Dgeneral.MESA;

if (dgeneral.TIENDA.locate('EM_COD',tie_act,[])) and (dgeneral.TIENDA.FieldByName('EM_MES').asboolean) then
begin
Taula1.DatabaseName:='CENTRAL';
Taula:=DGeneraC.MESA;
end;

caption:=Ms(515)+' - '+mS(78)+' '+tie_act+' '+dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
Taula.Open;
Taula1.open;
edit1.text:='';
end;


procedure TFrmMesa.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmMesa.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmMesa.DBGrid1DblClick(Sender: TObject);
begin
if trim(Edit1.text)='' then
begin
grabar;
Edit1.Text:= DBGrid1.Fields[0].AsString;
perform(wm_nextdlgctl,0, 0);
end;
end;

procedure TFrmMesa.DBMesExit(Sender: TObject);
begin
grabar;
end;

end.
