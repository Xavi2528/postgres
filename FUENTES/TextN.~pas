unit TextN;

interface

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, Mask, Dbnum, Grids, DBGrids, StdCtrls, ExtCtrls, DBTables, DB,
  DBCtrls,Printers;


type
  TFrmTextN = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Label10: TLabel;
    Panel3: TPanel;
    btnTools: TSpeedButton;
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
    procedure Edit2Exit(Sender: TObject);
    procedure btnToolsClick(Sender: TObject);
    procedure Edit7Exit(Sender: TObject);
    procedure Edit6KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure FormShow(Sender: TObject);
  private
    { Private declarations }
    Inter:Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmTextN: TFrmTextN;
    lock:boolean;
    Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses DataBases,DmGeneral, RepGrup,utils, Idiomas;


procedure TFrmTextN.control(Sender: TObject);
begin
  Taula1.Refresh;
if Ctrl then
Exit;
   Ctrl:=true;
   lock:=false;
   buscar:=false;

   if trim(edit1.text)<>'' then
   begin
   buscar:= Taula1.locate('G_COD',edit1.text,[]);
   Panel4.Enabled:=False;
   end;

   if buscar then
   begin
	Edit2.text:=Taula1.fields[1].asstring;
       try
       Taula1.edit;
       except
       lock:=True;
       end;
   end;
end;



procedure TFrmTextN.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmTextN.Grabar;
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
               Bases.QueryCli.Close;
               Bases.queryCli.sql.clear;
               Bases.QueryCli.sql.add('SELECT * FROM '+Taula1.TableName+' ORDER BY G_COD desc');
               Bases.QueryCli.Open;
 	    	       num:=inttostr(Bases.QueryCli.FieldByName('G_COD').asinteger+1);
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
	   Taula1.append;
	       Taula1.fields[0].asstring:=Edit1.text;
	       Taula1.fields[1].asstring:=Edit2.text;
           Taula1.post;
         end;
 end;
     Ctrl:=false;
     Edit1.text:='';
     Edit1.setfocus;
end;


procedure TFrmTextN.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmTextN.BtnAnularClick(Sender: TObject);
begin
    if (TRIM(Edit1.text)<>'') and (Ctrl) and (not lock)
   	or (dbgrid1.Focused) and  (Taula1.recordCount>0) then
    begin
	 if missatge(Ms(0)+' '+dbgrid1.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
            Taula1.Delete;
            Taula1.Refresh;
            Ctrl:=false;
            Edit1.text:='';
            Edit1.setfocus;
         end;
    end;
end;

procedure TFrmTextN.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmTextN.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Taula1.Close;
Action:=CaFree;
end;



procedure TFrmTextN.Edit1Enter(Sender: TObject);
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



procedure TFrmTextN.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

Ctrl:=false;
Label1.Caption := Ms(0);
Label10.Caption := Ms(2);
  dbgrid1.Columns[0].title.Caption:=Ms(0);
  dbgrid1.Columns[1].title.caption:=Ms(2);
  caption:=Ms(522);
Edit1.text:='';
end;


procedure TFrmTextN.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmTextN.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmTextN.Edit2Exit(Sender: TObject);
begin
grabar;
end;


procedure TFrmTextN.btnToolsClick(Sender: TObject);
var
button:integer;
aQRepGrup: TQRepGrup;
begin
button:=missatge(Ms(221)+'?',Ms(105),application,mb_yesnocancel +mb_iconquestion);
if button=2 then
Exit;
     try        {  Crea LListat Grups }
     aQRepGrup:=TQRepGrup.Create(nil);
     aQRepGrup.PrinterSettings.PrinterIndex:=ImpLis;

        Bases.Querycli.close;
		Bases.QueryCli.sql.clear;
        bases.queryCli.sql.add('select * From '+Taula1.tablename+' order by G_COD');
        Bases.Querycli.Open;

           aQRepGrup.ReportTitle:=caption;
           aQRepGrup.QRLabel5.Caption:=nom_act;
           aQRepGrup.QRLabel1.Caption:=Ms(282)+caption;
           aQRepGrup.QRLabel9.Caption:=Ms(0);
	   aQRepGrup.QRLabel13.Caption:=Ms(2);
    		   if button=7 then
                   begin
 		   aQRepGrup.Print;
		   aQRepGrup.free;
                   end
	  	   else
                   begin
                   aQRepGrup.Preview; //per Pantalla
		   aQRepGrup.free;
	           application.ProcessMessages;
                   end;
        except
        end;
end;


procedure TFrmTextN.Edit7Exit(Sender: TObject);
begin
Grabar;
end;

procedure TFrmTextN.Edit6KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',DecimalSeparator, #8]) then
key:=#0;
end;

procedure TFrmTextN.DBGrid1DblClick(Sender: TObject);
begin
if trim(Edit1.text)='' then
begin
grabar;
Edit1.Text:= DBGrid1.Fields[0].AsString;
perform(wm_nextdlgctl,0, 0);
end;
end;

procedure TFrmTextN.FormShow(Sender: TObject);
begin
  Taula1.open;
end;

end.
