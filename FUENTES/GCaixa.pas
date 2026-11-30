unit GCaixa;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,DBGrids, Variants, Dbnum, EditConta;

type
  TFrmGCai = class(TForm)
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
    Label7: TLabel;
    comboiva: TDBLookupComboBox;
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
    procedure DBGrid1DblClick(Sender: TObject);
    procedure DBGrid1Exit(Sender: TObject);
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
    FrmGCai: TFrmGCai;
    lock:boolean;
    Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses DataBases,Utils, idiomas, DmGeneral;


procedure TFrmGCai.control(Sender: TObject);
begin
  Taula.Refresh;
  comboiva.KeyValue:=Bases.tiva.fieldbyname('G_COD').asstring;

if Ctrl then
Exit;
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
	Edit2.text:=Taula.fields[1].asstring;
     	ComboIva.keyValue:=Taula.fieldbyname('g_iva').asInteger;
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



procedure TFrmGCai.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmGCai.Grabar;
var
num:string;
CIva,button:integer;
begin
 if trim(edit1.text)='0' then
 Exit;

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
         num:=Edit1.text;
           if not (buscar) then
    	   begin
           Bases.QueryCli.Close;
           Bases.queryCli.sql.clear;
           Bases.QueryCli.sql.add('SELECT * FROM '+Taula.TableName+' ORDER BY G_COD desc');
           Bases.QueryCli.Open;
                   if (num='') or (num<>'') and (Bases.QueryCli.locate('G_COD',num,[])) then
                   num:=inttostr(Bases.QueryCli.FieldByName('G_COD').asinteger+1);
           Taula.append;
           Taula.FieldByName('G_COD').asString:=num;
           end;

          Civa:=comboiva.KeyValue;

	    Taula.fields[1].asstring:=Edit2.text;
	    Taula.fieldbyname('g_iva').asInteger:=Civa;
	    Taula.post;
         end;
Ctrl:=false;
Edit1.text:='';
Edit1.setfocus;
end;


procedure TFrmGCai.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmGCai.BtnAnularClick(Sender: TObject);
begin
    if (TRIM(Edit1.text)<>'') and  (Ctrl=true) and (not lock)
   	or (dbgrid1.Focused) and  (Taula.recordCount>0) then
    begin
	 if missatge(Ms(0)+' '+dbgrid1.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
         Taula.delete;
              Ctrl:=false;
              edit1.text:='';
              edit1.setfocus;
          end;
    end;
end;

procedure TFrmGCai.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmGCai.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=CaFree;
end;



procedure TFrmGCai.Edit1Enter(Sender: TObject);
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



procedure TFrmGCai.FormCreate(Sender: TObject);
begin
Ctrl:=false;
Label1.Caption := Ms(0);
Label10.Caption := Ms(2);
  dbgrid1.Columns[0].title.Caption:=Ms(0);
  dbgrid1.Columns[1].title.caption:=Ms(2);
caption:=Ms(316);
  Taula := Dgeneral.Gcaja;
  Camp := Taula.Fields[0].fieldname;
  edit1.text:='';
end;


procedure TFrmGCai.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmGCai.btnOkClick(Sender: TObject);
begin
Inter:=True;
grabar;
end;


procedure TFrmGCai.Edit2Exit(Sender: TObject);
begin
grabar;
end;


procedure TFrmGCai.DBGrid1DblClick(Sender: TObject);
begin
if trim(Edit1.text)='' then
begin
grabar;
Edit1.Text:= DBGrid1.Fields[0].AsString;
perform(wm_nextdlgctl,0, 0);
end;
end;

procedure TFrmGCai.DBGrid1Exit(Sender: TObject);
begin
keypreview:=True;
end;


end.
