unit Gproy;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs, Printers,
  Db, DBTables, Buttons, DBCtrls, Grids, DBGrids, Mask, StdCtrls, ExtCtrls;

type
  TFrmGProy = class(TForm)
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
    Panel1: TPanel;
    Label2: TLabel;
    Label4: TLabel;
    Label5: TLabel;
    ComboGrup: TDBLookupComboBox;
    DBLookupComboBox1: TDBLookupComboBox;
    DBLookupComboBox2: TDBLookupComboBox;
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
    procedure btnToolsClick(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure FormShow(Sender: TObject);
    procedure DBEdit2Enter(Sender: TObject);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
    procedure ComboGrupKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBLookupComboBox2Exit(Sender: TObject);
  private
    { Private declarations }
    checkdato:integer;
    Inter:Boolean;
    Taula: TTable;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmGProy: TFrmGProy;
    lock:boolean;
    Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses  RepGrup,utils, Idiomas, DmContab, General, DataBases, Ucrear,
  DmGeneral;


procedure TFrmGProy.control(Sender: TObject);
begin
if trim(edit1.text)='0' then
begin
edit1.SetFocus;
Exit;
end;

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
	if checkdato=49 then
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



procedure TFrmGProy.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmGProy.Grabar;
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

	  If button=6 then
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


procedure TFrmGProy.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmGProy.BtnAnularClick(Sender: TObject);
begin
     if (TRIM(Edit1.text)<>'') and  (Ctrl=true) and (not lock)
         or (dbgrid1.Focused) and  (Taula.recordCount>0) then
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

procedure TFrmGProy.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmGProy.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
Action:=CaFree;
end;



procedure TFrmGProy.Edit1Enter(Sender: TObject);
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



procedure TFrmGProy.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMConta,DMConta);
CheckDato:=frm_general.Produc;
Ctrl:=false;
Label1.Caption := Ms(0);
Label10.Caption := Ms(2);
Label2.Caption := Ms(404);
Label5.Caption := Ms(406);
Label4.Caption := Ms(405);

  dbgrid1.Columns[0].title.Caption:=Ms(0);
  dbgrid1.Columns[1].title.caption:=Ms(2);

   case checkdato of
    49:  dbgrid1.Datasource:=DGeneral.dataGCentro;
    50:  dbgrid1.Datasource:=Dmconta.dataGproye;
    51:  dbgrid1.Datasource:=Dmconta.dataGDepar;
    52:  dbgrid1.Datasource:=Dmconta.dataGseccio;
    end;
	  Taula:=(DBgrid1.Datasource.Dataset as TTable);
	  Taula1.TableName:=Taula.Tablename;
    case checkdato of
    49:  caption:=Ms(417);
    50:  caption:=Ms(404);
    51:  caption:=Ms(405);
    52:  caption:=Ms(406);
    end;
  edit1.text:='';
end;


procedure TFrmGProy.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmGProy.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmGProy.btnToolsClick(Sender: TObject);
var
button:integer;
aQRepGrup: TQRepGrup;
begin
button:=missatge(Ms(221)+'?',Ms(105),application,mb_yesnocancel +mb_iconquestion);
if button=2 then
Exit;
        Bases.Querycli.close;
        Bases.QueryCli.sql.clear;
        bases.queryCli.sql.add('select * From '+Taula.tablename+' order by G_COD');
        Bases.Querycli.Open;

     {  Crea LListat Grups }
     aQRepGrup:=TQRepGrup.Create(nil);
     aQRepGrup.PrinterSettings.PrinterIndex:=ImpLis;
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
end;


procedure TFrmGProy.DBGrid1DblClick(Sender: TObject);
begin
if trim(Edit1.text)='' then
begin
grabar;
Edit1.Text:= DBGrid1.Fields[0].AsString;
perform(wm_nextdlgctl,0, 0);
end;
end;

procedure TFrmGProy.FormShow(Sender: TObject);
begin
Taula1.open;
end;

procedure TFrmGProy.DBEdit2Enter(Sender: TObject);
begin
Grabar;
end;


procedure TFrmGProy.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmGProy.ComboGrupKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
key:=0;
end;

procedure TFrmGProy.DBLookupComboBox2Exit(Sender: TObject);
begin
Grabar;
end;


end.
