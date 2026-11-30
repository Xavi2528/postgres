unit Accp1;

interface

{$WARN UNIT_PLATFORM OFF}

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, Utils, Dbnum, Menus, buscar1,Printers,
  DBCGrids, ExtDlgs, DBGrids;

type
  TFrmAPPCC1 = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Edit1: TEdit;
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    BtnCancel: TSpeedButton;
    Btnsalir: TSpeedButton;
    btnBuscar: Tbuscar1;
    DBEdit1: TDBEdit;
    Label3: TLabel;
    BtnAceptar: TSpeedButton;
    DBEdit2: TDBEdit;
    btnTools: TSpeedButton;
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure Edit1Enter(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure btnOkClick(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure BtnAceptarClick(Sender: TObject);
    procedure DBEdit2Exit(Sender: TObject);
    procedure btnToolsClick(Sender: TObject);
  private
    { Private declarations }
    Taula: TTable;
    Inter:Boolean;
    procedure Grabar;
   public
    { Public declarations }
  end;

var
  FrmAPPCC1: TFrmAPPCC1;
  lock:boolean;
  Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses idiomas, DataBases, DmGeneral,ArtTexte,RepApcN;


procedure TFrmAPPCC1.control(Sender: TObject);
begin
if Ctrl then
Exit;
   btnBuscar.enabled:=False;
   btnAceptar.enabled:=True;

   Ctrl:=true;
   lock:=false;
   buscar:=false;
   Tex_Nom:='';

   Taula.refresh;
        if trim(edit1.text)<>'' then
  	buscar:= Taula.locate('G_COD',edit1.text, []);

   	if buscar then
	begin
            try
	     Taula.edit;
             Tex_Nom:=Taula.fieldbyname('G_TEX').asString;
            except
              lock:=True;
 	    end;
	end
	else
	begin
        Taula.last;
        Taula.Append;
        end;
end;


procedure TFrmAPPCC1.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmAPPCC1.Grabar;
var
num:string;
button:integer;
begin
 button:=0;
      if (Ctrl) and not(lock)  and (trim(dbedit1.text)<>'') then
      begin
         if Inter then
         button:=6
         else
         button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion);
      end;

   	if Button= 6 then
        begin
        num:=Edit1.text;
          if not (buscar) then
    	  begin
          Bases.QueryCli.Close;
          Bases.queryCli.sql.clear;
          Bases.Querycli.SQL.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\T61APC1.db"');
          Bases.QueryCli.sql.add('ORDER BY G_COD desc');
          Bases.QueryCli.Open;
                  if (num='') or (num<>'') and (Bases.QueryCli.locate('G_COD',num,[])) then
                  num:=inttostr(Bases.QueryCli.FieldByName('G_COD').asinteger+1);
          Taula.FieldByName('G_COD').asString:=num;
          end;
        Taula.Post;
        end
        else
        Taula.cancel;

    Taula.append;
    Ctrl:=false;
    btnBuscar.enabled:=True;
    btnAceptar.enabled:=False;
     edit1.text:='';
    Edit1.setfocus;
end;


procedure TFrmAPPCC1.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnBuscarClick(Sender);
end;




procedure TFrmAPPCC1.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmAPPCC1.BtnAnularClick(Sender: TObject);
begin
if (TRIM(Edit1.text)<>'') and  (buscar)  and (Ctrl) and  not (lock) then
begin
 if missatge(Ms(280)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
 begin
 Taula.delete;
 Taula.append;
 Edit1.text:='';
 Ctrl:=False;
 btnBuscar.enabled:=True;
 Edit1.setfocus;
 end;
end;
end;





procedure TFrmAPPCC1.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 dbedit1.setfocus
 else
 Inter:=False;
end;


procedure TFrmAPPCC1.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmAPPCC1.FormCreate(Sender: TObject);
begin
Taula:=dgeneral.APC1;

BtnBuscar.Datasource:=dgeneral.DataApc1;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(34));
BtnBuscar.Field := Taula.Fields[1];

Label1.Caption := Ms(0);
Label3.Caption := Ms(34);
BtnAceptar.Caption :=Ms(173);

Ctrl:=false;
caption:=Ms(551);

Taula.append;
end;


procedure TFrmAPPCC1.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
Action:=CaFree;
end;


procedure TFrmAPPCC1.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmAPPCC1.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmAPPCC1.btnBuscarClick(Sender: TObject);
begin
    Taula.refresh;
    Taula.append;
    btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmAPPCC1.BtnAceptarClick(Sender: TObject);
begin
MostrarPAnt(TFrmMensa);
  Taula.FieldByName('G_TEX').AsString:=Tex_Nom;
end;



procedure TFrmAPPCC1.DBEdit2Exit(Sender: TObject);
begin
grabar;
end;



procedure TFrmAPPCC1.btnToolsClick(Sender: TObject);
var
button:integer;
aQRepApcN: TQRepApcN;
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

  button:=missatge(Ms(221)+'?',Ms(105),application,mb_yesnocancel +mb_iconquestion);
if button=2 then
Exit;
        Bases.Querycli.close;
        Bases.QueryCli.sql.clear;
        Bases.Querycli.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\T61APC1.db"');
        bases.queryCli.sql.add('ORDER by G_COD');
        Bases.Querycli.Open;

     aQRepApcN:=TQRepApcN.Create(nil);
     aQRepApcN.PrinterSettings.PrinterIndex:=ImpLis;
           aQRepApcN.QRLabel5.Caption:=nom_act;
           aQRepApcN.QRLabel1.Caption:=Ms(282)+caption;
           aQRepApcN.QRLabel9.Caption:=Ms(0);
    	   aQRepApcN.QRLabel13.Caption:=Ms(2);
    		   if button=7 then
                   begin
 		   aQRepApcN.Print;
		   aQRepApcN.free;
                   end
	  	   else
                   begin
                   aQRepApcN.Preview; //per Pantalla
		   aQRepApcN.free;
	           application.ProcessMessages;
                   end;
end;


end.

