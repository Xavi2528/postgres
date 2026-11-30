unit Vehiculo;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Db, DBTables, Buttons, Grids, DBGrids, Mask, DBCtrls, StdCtrls,
  ExtCtrls,utils, Idiomas;

type
  TFrmGVehi = class(TForm)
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
    Label3: TLabel;
    Edit3: TEdit;
    Panel4: TPanel;
    DBGrid1: TDBGrid;
    DBEdit2: TDBEdit;
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit1Enter(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure Edit2Exit(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
  private
    { Private declarations }
    Camp: string;
    Taula: TTable;
    Inter:Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmGVehi: TFrmGVehi;
    lock:boolean;
    Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses DataBases;


procedure TFrmGVehi.control(Sender: TObject);
begin
if Ctrl then
Exit;
 Taula.Refresh;
   Ctrl:=true;
   lock:=false;
   buscar:=false;
   if trim(edit1.text)<>'' then
   begin
   buscar:= Taula.locate(camp,edit1.text,[]);
   Panel4.Enabled:=False;
   end;
	if buscar then
	begin
	 { enseña Datos }
	  Edit2.Text:=Taula.fieldbyname('G_DES').asstring;
	  Edit3.Text:=Taula.fieldbyname('G_MAR').asstring;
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



procedure TFrmGVehi.FormKeyPress(Sender: TObject; var Key: Char);
begin
 if (key = #13) and not (activeControl.name='DBGrid1')  then
 perform(wm_nextdlgctl,0, 0);
 	if (key = #27) then
	begin
	   IF not Ctrl then
   	   close
	   else
   	  Grabar;
	end;
end;


procedure TFrmGVehi.Grabar;
var
num:string;
button:integer;
begin
   button:=0;
	if (Ctrl=true) and not(lock) and (trim(Edit1.text)<>'')  then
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
                Taula.Refresh;
                Taula.last;
    	           num:=inttostr(Taula.FieldByName('G_COD').asinteger+1);
                Taula.append;
                Taula.fieldbyname('G_COD').asstring:=num;
                end;
    	  Taula.fieldbyname('G_MAT').asstring:=Edit1.text;
	  Taula.fieldbyname('G_DES').asstring:=Edit2.Text;
	  Taula.fieldbyname('G_MAR').asstring:=Edit3.Text;
  	  Taula.post;
        end;
	     Ctrl:=false;
	     Edit1.text:='';
	     Edit1.setfocus;
end;


procedure TFrmGVehi.BtnSalirClick(Sender: TObject);
begin
 close;
end;



procedure TFrmGVehi.BtnAnularClick(Sender: TObject);
begin
	if (TRIM(Edit1.text)<>'') and  (Ctrl=true) and (not lock)
		or (dbgrid1.Focused) and (Taula.recordCount>0) then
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

procedure TFrmGVehi.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
Action:=CaFree;
end;



procedure TFrmGVehi.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 Edit3.setfocus
 else
  begin
  Inter:=False;
  Edit2.text:='';
  edit3.Text:='';
 Panel4.Enabled:=True;
  end;
end;


procedure TFrmGVehi.FormCreate(Sender: TObject);
begin
Ctrl:=false;
  dbgrid1.Columns[2].title.caption:=Ms(161);
  caption:=Ms(337);
  Label3.caption:=Ms(161);
  Taula := (DBgrid1.Datasource.Dataset as TTable);
  Camp := dbgrid1.Columns[0].fieldName;
  edit1.text:='';
end;


procedure TFrmGVehi.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmGVehi.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmGVehi.Edit2Exit(Sender: TObject);
begin
grabar;
end;


procedure TFrmGVehi.DBGrid1DblClick(Sender: TObject);
begin
if trim(Edit1.text)='' then
begin
grabar;
Edit1.Text:= DBGrid1.Fields[0].AsString;
perform(wm_nextdlgctl,0, 0);
end;
end;

end.
