unit GFact;

interface

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, Mask, Dbnum, Grids, DBGrids, StdCtrls, ExtCtrls, DBTables, DB,
  DBCtrls,Printers;


type
  TFrmGFact = class(TForm)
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
    Edit3: TEdit;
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
    Camp: string;
    Taula: TTable;
    Inter:Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmGFact: TFrmGFact;
    lock:boolean;
    Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses DataBases,DmGeneral, RepGrup,utils, Idiomas;


procedure TFrmGFact.control(Sender: TObject);
begin

  Taula.Refresh;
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
         if (uppercase(Taula.Tablename)='GIMPRES.DB') then
         Edit3.text:=Taula.fields[2].asstring;
       try
       Taula.edit;
       except
       lock:=True;
       end;
   end;
end;



procedure TFrmGFact.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmGFact.Grabar;
var
num:string;
button:integer;
begin
button:=0;
 if trim(edit1.text)='0' then
 Exit;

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
                 if (uppercase(Taula.Tablename)='GIMPRES.DB') then
                 begin
                 Bases.Query1.close;
          	 Bases.Query1.sql.clear;
                 Bases.query1.sql.add('select * From '+Taula.tablename+' order by '+camp+' desc');
                 Bases.Query1.Open;
 	    	       num:=inttostr(Bases.Query1.FieldByName(camp).asinteger+1);
                 end
                 else
                 begin
                 Bases.QueryCli.Close;
                 Bases.queryCli.sql.clear;
                 Bases.QueryCli.sql.add('SELECT * FROM '+Taula1.TableName+' ORDER BY '+camp+' desc');
                 Bases.QueryCli.Open;
 	    	       num:=inttostr(Bases.QueryCli.FieldByName(camp).asinteger+1);
                 end;
	            Edit1.text:=num;
               end
               else
                    begin
        	        if Taula1.locate(camp,edit1.text,[]) then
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
                       if (uppercase(Taula.Tablename)='GIMPRES.DB') then
                       Taula.fields[2].asstring:=Edit3.text;
           Taula.post;
         end;
 end;
     Ctrl:=false;
     Edit1.text:='';
     Edit1.setfocus;
end;


procedure TFrmGFact.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmGFact.BtnAnularClick(Sender: TObject);
begin
    if (TRIM(Edit1.text)<>'') and (Ctrl) and (not lock)
   	or (dbgrid1.Focused) and  (Taula.recordCount>0) then
    begin
      if (uppercase(Taula.Tablename)='GART.DB') then
      begin
          if Dgeneral.ARTICULO.locate('art_gru',dbgrid1.fields[0].asstring,[]) then
          begin
          Missatge(Ms(113)+', '+Ms(94)+' '+Dgeneral.ARTICULO.fieldbyname('ART_COD').asstring+' !',dbgrid1.fields[1].asstring, Application, mb_ok+mb_iconHand);
          Exit;
          end;
      end;
	 if missatge(Ms(0)+' '+dbgrid1.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
            Taula.Delete;
            Taula.Refresh;
            Ctrl:=false;
            Edit1.text:='';
            Edit1.setfocus;
         end;
    end;
end;

procedure TFrmGFact.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmGFact.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
Action:=CaFree;
end;



procedure TFrmGFact.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 Edit2.setfocus
 else
  begin
  Inter:=False;
  Edit2.text:='';
  Edit3.text:='';
  Panel4.Enabled:=True;
  end;
end;



procedure TFrmGFact.FormCreate(Sender: TObject);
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
  caption:=Ms(66);
  BtnTools.Hint := Ms(282)+' Alt-L';
  BtnAnular.hint := Ms(177)+' Alt-B';
  Taula := (DBgrid1.Datasource.Dataset as TTable);
  Camp := Taula.Fields[0].fieldname;
  edit1.text:='';

  if (uppercase(Taula.Tablename)='GIMPRES.DB') then
  Edit3.Visible:=True;
end;


procedure TFrmGFact.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmGFact.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmGFact.Edit2Exit(Sender: TObject);
begin
grabar;
end;


procedure TFrmGFact.btnToolsClick(Sender: TObject);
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

        if (uppercase(Taula.Tablename)='GIMPRES.DB') then
      	begin
        aQRepGrup.QrDbtext3.Dataset:=Bases.Query1;
   	aQRepGrup.Dataset:=Bases.Query1;
        Bases.Query1.close;
	Bases.Query1.sql.clear;
        Bases.Query1.sql.add('SELECT * FROM "'+Taula.Databasename+'\'+Taula.Tablename+'"');
        Bases.query1.sql.add('order by '+camp);
        Bases.Query1.Open;
        end
        else
        begin
        Bases.Querycli.close;
		Bases.QueryCli.sql.clear;
        bases.queryCli.sql.add('select * From '+Taula.tablename+' order by '+camp);
        Bases.Querycli.Open;
        end;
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


procedure TFrmGFact.Edit7Exit(Sender: TObject);
begin
Grabar;
end;

procedure TFrmGFact.Edit6KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',DecimalSeparator, #8]) then
key:=#0;
end;

procedure TFrmGFact.DBGrid1DblClick(Sender: TObject);
begin
if trim(Edit1.text)='' then
begin
grabar;
Edit1.Text:= DBGrid1.Fields[0].AsString;
perform(wm_nextdlgctl,0, 0);
end;
end;

procedure TFrmGFact.FormShow(Sender: TObject);
begin
  Taula1.open;
end;

end.
