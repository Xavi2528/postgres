unit GTerm;

interface

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, Mask, Dbnum, Grids, DBGrids, StdCtrls, ExtCtrls, DBTables, DB,
  DBCtrls;


type
  TFrmGTerm = class(TForm)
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
    Edit3: TEdit;
    Label2: TLabel;
    Edit4: TEdit;
    Label3: TLabel;
    DBTBal: TComboBox;
    Label4: TLabel;
    Edit5: TEdit;
    Label5: TLabel;
    DBSerie: TDBLookupComboBox;
    Label13: TLabel;
    Label6: TLabel;
    DBser1: TDBLookupComboBox;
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
    procedure FormShow(Sender: TObject);
    procedure Edit2Exit(Sender: TObject);
    procedure DBTBalKeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
    Taula: TTable;
    Inter:Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmGTerm: TFrmGTerm;
    lock:boolean;
    Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses DataBases,DmGeneral, utils, Idiomas;


procedure TFrmGTerm.control(Sender: TObject);
begin
  Taula.Refresh;
if Ctrl then
Exit;
   Ctrl:=true;
   lock:=false;
   buscar:=false;
   DBTbal.ItemIndex:=0;

   if trim(edit1.text)<>'' then
   begin
   buscar:= Taula.locate('EM_TER',edit1.text,[]);
   Panel4.Enabled:=False;
   end;

   if buscar then
   begin
   Edit2.text:=Taula.fields[1].asstring;
   Edit3.Text:=Taula.fieldbyname('EM_PAN').asString;
   Edit5.Text:=Taula.fieldbyname('EM_PROV').asString;
   DBTbal.ItemIndex:=Taula.fieldbyname('EM_BAL').asInteger;
   Edit4.Text:=Taula.fieldbyname('EM_PORT').asString;
   DbSerie.KeyValue :=Taula.fieldbyname('EM_SER').asString;
   DbSer1.KeyValue:=Taula.fieldbyname('EM_SER1').asString;
       try
       Taula.edit;
       except
       lock:=True;
       end;
   end;
end;



procedure TFrmGTerm.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmGTerm.Grabar;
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
                 Bases.Query1.close;
          	 Bases.Query1.sql.clear;
                 Bases.query1.sql.add('select * From '+Taula1.tablename+' order by EM_TER DESC');
                 Bases.Query1.Open;
 	    	       num:=inttostr(Bases.Query1.FieldByName('EM_TER').asinteger+1);
	            Edit1.text:=num;
               end
               else
                    begin
        	        if Taula1.locate('EM_TER',edit1.text,[]) then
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
         Taula.fieldbyname('EM_EMP').asString:=emp_act;
         Taula.fieldbyname('EM_ANY').asString:=any_act;
         Taula.fieldbyname('EM_PAN').asString:=Edit3.Text;
         Taula.fieldbyname('EM_BAL').asFloat:=DBTbal.ItemIndex;
         Taula.fieldbyname('EM_PORT').asString:=Edit4.Text;
         Taula.fieldbyname('EM_PROV').asString:=Edit5.Text;
         Taula.fieldbyname('EM_SER').asString:=DbSerie.KeyValue;
         Taula.fieldbyname('EM_SER1').asString:=DbSer1.KeyValue;
        Taula.post;
        end;
 end;
     Ctrl:=false;
     Edit1.text:='';
     Edit3.Text:='';
     Edit4.Text:='';
     Edit5.Text:='';
     Edit1.setfocus;
end;


procedure TFrmGTerm.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmGTerm.BtnAnularClick(Sender: TObject);
begin
    if (TRIM(Edit1.text)<>'') and (Ctrl) and (not lock)
   	or (dbgrid1.Focused) and  (Taula.recordCount>0) then
    begin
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


procedure TFrmGTerm.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmGTerm.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=CaFree;
end;



procedure TFrmGTerm.Edit1Enter(Sender: TObject);
begin
 if Ctrl then    //ha passat per la funció Control
 Edit2.setfocus
 else
  begin
  Inter:=False;
  Edit2.text:='';
  Edit4.text:='';
  Panel4.Enabled:=True;
  end;
end;



procedure TFrmGTerm.FormCreate(Sender: TObject);
begin
Ctrl:=false;
Label2.Caption := Ms(78);
Label1.Caption := Ms(0);
Label10.Caption := Ms(2);

Bases.Gserie.First;
DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;
DbSer1.KeyValue := Bases.Gserie.Fields[0].asString;

  dbgrid1.Columns[0].title.Caption:=Ms(0);
  dbgrid1.Columns[1].title.caption:=Ms(2);
  Taula1.DatabaseName:= unitat+'\facwin';
  Taula := (DBgrid1.Datasource.Dataset as TTable);
Label3.Caption:= Ms(546);
Label4.Caption:= Ms(259);
end;


procedure TFrmGTerm.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmGTerm.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmGTerm.FormShow(Sender: TObject);
begin
Taula1.open;
end;


procedure TFrmGTerm.Edit2Exit(Sender: TObject);
begin
grabar;
end;



procedure TFrmGTerm.DBTBalKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;




end.
