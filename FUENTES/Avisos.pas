unit Avisos;

interface

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, DBGrids, Dbnum, buscar1, DBEditConta, DBEdate;

type
  TFrmAviso = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Label3: TLabel;
    Edit1: TEdit;
    DBEdit2: TDBEdit;
    DBEdit3: TDBEdit;
    Label4: TLabel;
    Label6: TLabel;
    Label7: TLabel;
    Label12: TLabel;
    DBEditDate1: TDBEditDate;
    DBEditDate2: TDBEditDate;
    DBEdit1: TDBEdit;
    DBEdit4: TDBEdit;
    Taula1: TTable;
    DataTaula: TDataSource;
    Panel3: TPanel;
    btnTools: TSpeedButton;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    btnSalir: TSpeedButton;
    BtnCancel: TSpeedButton;
    btnBuscar: Tbuscar1;
    DB0k: TDBCheckBox;
    Label5: TLabel;
    buscar13: Tbuscar1;
    DBEdit27: TDBEdit;
    Panel1: TPanel;
    DBText1: TDBText;
    DBText2: TDBText;
    DBText3: TDBText;
    BtnSi: TSpeedButton;
    BtnNo: TSpeedButton;
    Label2: TLabel;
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
    procedure Edit7Exit(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnBuscarClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure buscar13Click(Sender: TObject);
  private
    { Private declarations }
    Camp: string;
    lock,Inter:Boolean;
    Ctrl,buscar: Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmAviso: TFrmAviso;

implementation

{$R *.DFM}
uses idiomas,DataBases,RepCli1,RepGrup,Ucrear, ListPago, DmGeneral;


procedure TFrmAviso.control(Sender: TObject);
begin
if Ctrl then
Exit;
   Ctrl:=true;
   lock:=false;
   buscar:=false;
   btnBuscar.enabled:=False;

   if trim(edit1.text)<>'' then
   buscar:= Bases.AVISO.locate(camp,edit1.text,[]);

   if buscar then
   begin
      try
      Bases.AVISO.edit;
      except
          begin
          Missatge(Ms(0)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
          lock:=True;
          end;
      end;
   end
   else
   begin
   Bases.AVISO.append;
   Bases.AVISO.fieldbyname('lin_fec').asDateTime:=date;
   Bases.AVISO.fieldbyname('lin_fecA').asDateTime:=date;
    	 edit1.text:='';
   end;
end;



procedure TFrmAviso.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmAviso.Grabar;
var
num:string;
button:integer;
begin
button:=0;
	if (Ctrl) and not (lock) then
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
                Taula1.refresh;
                Taula1.last;
    		    num:=inttostr(Taula1.FieldByName(camp).asinteger+1);
                Edit1.text:=num;
                end;
  	         Bases.AVISO.fieldbyname(camp).asstring:=edit1.text;
                     if panel1.Visible then
                     Bases.AVISO.fieldbyname('LIN_FIN').asboolean:=True;
        	 Bases.AVISO.post;
	    end;
		if button<>6 then
    		Bases.AVISO.Cancel;
Ctrl:=false;
Edit1.text:='';
btnBuscar.enabled:=True;

if panel1.Visible then
close
else
Edit1.setfocus;
end;



procedure TFrmAviso.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmAviso.BtnAnularClick(Sender: TObject);
begin
  if (TRIM(Edit1.text)<>'') and  (Ctrl=true) and (not lock)
      and  (Bases.AVISO.recordCount>0) then
    begin
	 if missatge(Ms(0)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
         bases.AVISO.Delete;
       	       Ctrl:=False;
	       Edit1.text:='';
	       btnBuscar.enabled:=True;
	       Edit1.setfocus;
          end;
      end;
end;


procedure TFrmAviso.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmAviso.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
Taula1.close;
Action:=CaFree;
end;



procedure TFrmAviso.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 dbedit3.setfocus
 else
 begin
 Inter:=False;
 Bases.AVISO.append;
 end;
end;


procedure TFrmAviso.FormCreate(Sender: TObject);
begin
Taula1.Tablename:=unitat+'\facwin\aviso.db';
Taula1.Open;
 Ctrl:=false;
Label1.Caption := Ms(0);
Label3.Caption :=Ms(197);
Label6.caption:=Ms(2)+' '+Ms(139);
Label4.Caption := Ms(173);
label2.caption:=Ms(220);
DB0k.caption:=Ms(220);

caption:=Ms(139);
edit1.text:='';
  camp:='LIN_NUM';

Buscar13.Datasource:=Dgeneral.DataTrab;
Buscar13.Camps.Clear;
Buscar13.Camps.Add('+0 '+Ms(0));
Buscar13.Camps.Add('+1 '+Ms(2));
Buscar13.Field := Dgeneral.TRABAJADOR.Fields[1];

BtnBuscar.Datasource:= Bases.DataAviso;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+3 '+Ms(197)+' '+mS(139));
BtnBuscar.Camps.Add('+1 '+Ms(34));
BtnBuscar.Field := Bases.AVISO.Fields[1];
end;


procedure TFrmAviso.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmAviso.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;



procedure TFrmAviso.btnToolsClick(Sender: TObject);
var
button:integer;
aQRepGrup: TQRepGrup;
begin
FrmListPAgo:=TFrmListPago.create(self);
FrmListPAgo.caption:=caption;
FrmListPAgo.tipo:=1;
       	   with FrmListPAgo do
	   try
           checkBox2.visible:=false;
	   showmodal;
	   finally
           button:=opcion;
	   free;
	   end;

   if button=3 then
   Exit;
	   Bases.Query1.close;
	   Bases.Query1.sql.clear;
	   Bases.query1.sql.add('select * From AVISO order by LIN_FEC');
	   Bases.Query1.Open;

           aQRepGrup:=TQRepGrup.Create(nil);
           aQRepGrup.PrinterSettings.PrinterIndex:=ImpLis;
           aQRepGrup.ReportTitle:=caption;
	   aQRepGrup.DataSet:=bases.query1;
           aQRepGrup.QRDBText3.DataField:='lin_fecA';
           aQRepGrup.QRDBText3.DataSet:=bases.query1;
           aQRepGrup.QRExpr7.Expression:='lin_des';
           aQRepGrup.QRLabel5.Caption:=nom_act;
           aQRepGrup.QRLabel1.Caption:=caption;
           aQRepGrup.QRLabel9.Caption:='';
   	   aQRepGrup.QRLabel13.Caption:='';

    		   if button=1 then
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



procedure TFrmAviso.Edit7Exit(Sender: TObject);
begin
Grabar;
end;


procedure TFrmAviso.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 begin
   if (btnBuscar.enabled=True) then
   btnBuscarClick(Sender);
   if DBEdit27.Focused then
   Buscar13Click(Sender);
 end;
end;


procedure TFrmAviso.btnBuscarClick(Sender: TObject);
begin
	Bases.AVISO.refresh;
	Bases.AVISO.append;
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmAviso.FormActivate(Sender: TObject);
begin
if Edit1.text<>'' then      {viene al entrar al Facwin}
begin
panel1.visible:=True;
DB0k.visible:=False;
Control(Sender);
end;
end;
   

procedure TFrmAviso.buscar13Click(Sender: TObject);
begin
buscar13.SearchBtnClick(Self);
end;

end.
