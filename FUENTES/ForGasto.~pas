unit ForGasto;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Db, DBTables, Buttons, DBCtrls, Grids, DBGrids, Mask, StdCtrls, ExtCtrls,
  Dbnum;

type
  TFrmGasto = class(TForm)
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
    Panel1: TPanel;
    Label2: TLabel;
    Panel5: TPanel;
    Label4: TLabel;
    DBNum16: TDBNum;
    DBNum1: TDBNum;
    DBCheckBox1: TDBCheckBox;
    DBFijo: TDBCheckBox;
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
    procedure FormShow(Sender: TObject);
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
    FrmGasto: TFrmGasto;
    lock:boolean;
    Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses  Utils, Idiomas, DataBases, Ucrear,  DmGeneral;


procedure TFrmGasto.control(Sender: TObject);
begin
if Ctrl then
Exit;
   Ctrl:=true;
   lock:=false;
   buscar:=false;

   if trim(edit1.text)<>'' then
   begin
   buscar:= Taula.locate('ART_COD',edit1.text,[]);
   Panel4.Enabled:=False;
   end;
 	Panel1.visible:=True;

     if buscar then
     begin
	Edit2.text:=Taula.fields[1].asstring;
       try
       Taula.edit;
       except
          begin
  	  Missatge(Ms(0)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
          lock:=True;
          end;
       end;
    end
    else
    Taula.append;
end;



procedure TFrmGasto.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmGasto.Grabar;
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
                    if Edit1.text='' then
                    begin
  		    Taula1.last;
 	    	        num:=inttostr(Taula1.FieldByName('ART_COD').asinteger+1);
	            Edit1.text:=num;
                    end
                    else
                    begin
        	        if Taula1.locate('ART_COD',edit1.text,[]) then
    	                begin
                        Button:=0;
                        Missatge('Clave Primaria Existente',Ms(105),Application, mb_ok+mb_iconstop);
                    	end;
                    end;
                end;

	  if button=6 then
          begin
   	  Taula.fields[0].asstring:=Edit1.text;
    	  Taula.fields[1].asstring:=Edit2.text;
	  Taula.post;
 	  end
          else
          Taula.Cancel;
    end;
 Ctrl:=false;
 Edit1.text:='';
 Edit1.setfocus;
end;


procedure TFrmGasto.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmGasto.BtnAnularClick(Sender: TObject);
begin
    if (TRIM(Edit1.text)<>'') and (Ctrl) and (not lock)
   	or (dbgrid1.Focused) and (Taula.recordCount>0) then
    begin
	 if missatge(Ms(0)+' '+dbgrid1.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
         TAULA.Delete;
             Ctrl:=false;
         Edit1.text:='';
         Edit1.setfocus;
         end;
    end;
end;

procedure TFrmGasto.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmGasto.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
Action:=CaFree;
end;



procedure TFrmGasto.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 Edit2.setfocus
 else
  begin
  Inter:=False;
  Edit2.text:='';
  Panel4.Enabled:=True;
  Panel1.visible:=False;
  end;
end;



procedure TFrmGasto.FormCreate(Sender: TObject);
begin
Ctrl:=false;
Label1.Caption := Ms(0);
Label10.Caption := Ms(2);
Label2.Caption := Ms(202);
DbFijo.Caption := Ms(466);

Dgeneral.FORDES.Refresh;
  dbgrid1.Columns[0].title.Caption:=Ms(0);
  dbgrid1.Columns[1].title.caption:=Ms(2);
Taula:=DGeneral.ForDes;
Taula1.TableName:=Taula.Tablename;

  caption:=Ms(290);
  edit1.text:='';
end;


procedure TFrmGasto.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmGasto.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmGasto.DBGrid1DblClick(Sender: TObject);
begin
if trim(Edit1.text)='' then
begin
grabar;
Edit1.Text:= DBGrid1.Fields[0].AsString;
perform(wm_nextdlgctl,0, 0);
end;
end;


procedure TFrmGasto.FormShow(Sender: TObject);
begin
Taula1.open;
end;


procedure TFrmGasto.DBEdit2Enter(Sender: TObject);
begin
grabar;
end;

end.
