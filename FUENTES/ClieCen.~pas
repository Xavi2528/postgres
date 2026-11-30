unit ClieCen;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, Utils, Dbnum, Menus, buscar1,
  DBCGrids, ExtDlgs, DBGrids, DBEdate,Variants;

type
  TFrmclie = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Edit1: TEdit;
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    Label33: TLabel;
    BtnCancel: TSpeedButton;
    Btnsalir: TSpeedButton;
    btnBuscar: Tbuscar1;
    DBEdit1: TDBEdit;
    Alta: TDBEdit;
    Label3: TLabel;
    PageDatos: TPageControl;
    PDatos: TTabSheet;
    Label6: TLabel;
    Label7: TLabel;
    Label5: TLabel;
    Label8: TLabel;
    Label9: TLabel;
    Label12: TLabel;
    Label13: TLabel;
    DBEdit2: TDBEdit;
    DBEdit3: TDBEdit;
    DBEditDate2: TDBEditDate;
    DBEdit5: TDBEdit;
    DBEdit6: TDBEdit;
    DBEdit7: TDBEdit;
    DBEdit8: TDBEdit;
    DBEdit9: TDBEdit;
    DBNum1: TDBNum;
    DBEdit11: TDBEdit;
    DBEdit12: TDBEdit;
    DBEdit13: TDBEdit;
    DBEdit14: TDBEdit;
    Label4: TLabel;
    DBEditDate1: TDBEditDate;
    Label44: TLabel;
    CLIENTES: TTable;
    DataCliCen: TDataSource;
    Panel1: TPanel;
    DBPreu: TDBCheckBox;
    Label10: TLabel;
    DBNum2: TDBNum;
    Label2: TLabel;
    DBSerieC: TDBLookupComboBox;
    btnbuscar1: Tbuscar1;
    DBEditDate3: TDBEditDate;
    Label14: TLabel;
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
    procedure DBEdit11Enter(Sender: TObject);
    procedure DBPreuExit(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure btnbuscar1Click(Sender: TObject);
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
  Frmclie: TFrmclie;
  lock:boolean;	{ var. que hem diu si El client està bloquejat }
  Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses idiomas, DmGeneral, DataBases, LisTrab;


procedure TFrmclie.control(Sender: TObject);
begin
if Ctrl then
Exit;
   btnBuscar.enabled:=False;
   Ctrl:=true;
   lock:=false;
   buscar:=false;

  Taula.refresh;
     if trim(edit1.text)<>'' then
     buscar:=Taula.Locate('CLI_TIE'+';'+'CLI_COD',Vararrayof([tie_act,edit1.text]),[]);

   	if buscar then
	begin
  	Label33.Caption := Ms(125)+' '+ EDit1.text;
           try
           Taula.edit;
           except
              begin
	      Missatge(Ms(125)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
              lock:=True;
              end;
	   end;
	end
	else
	begin
        Label33.Caption := 'Alta';
        Taula.last;
        Taula.Append;
        Taula.fieldbyname('CLI_ALTA').asstring:=datetostr(date);
       end;
end;


procedure TFrmclie.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmclie.Grabar;
var
num:string;
button:integer;
begin
 button:=0;
      if (Ctrl) and not(lock)  and (trim(dbedit1.text)<>'')   then
      begin
         if Inter then
         button:=6
         else
         button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion);
      end;

   	if Button= 6 then
        begin
        num:=Edit1.text;
           if (buscar=false) and (num='') then
    	   begin
           CLIENTES.refresh;
           CLIENTES.last;
                  num:=inttostr(CLIENTES.FieldByName('CLI_COD').asinteger+1);
	   	if length(num)>6 then
                begin
                missatge('Error '+Ms(0)+' >6',Ms(105),application,mb_ok +mb_iconHand);
	        button:=0;
                end;
           end;
         end;
                    if Button= 6 then
                    begin
                    if Taula.FieldByName('CLI_DES1').asstring='' then
                    DBEdit11Enter(Self);
                      Taula.FieldByName('CLI_DES1').asstring:=trim(dbedit11.Text);
 	     	          alta.Text:=num;
                          label33.caption:=Ms(125)+' '+num;
                    Taula.FieldByName('CLI_TIE').asstring:=tie_Act;
                    Taula.Post;
                    end
                    else
                    Taula.cancel;
    Taula.append;
    Ctrl:=false;
    btnBuscar.enabled:=True;
    edit1.text:='';
    Edit1.setfocus;
end;


procedure TFrmclie.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
	 if (btnBuscar.enabled=True) then
    	 btnBuscarClick(Sender)
         else
         if DBnum2.Focused then
         btnBuscar1Click(Sender);
end;



procedure TFrmclie.BtnSalirClick(Sender: TObject);
begin
close;
end;

 
procedure TFrmclie.BtnAnularClick(Sender: TObject);
begin
if (TRIM(Edit1.text)<>'') and  (buscar)  and (Ctrl) and  not (lock) then
begin
Missatge(Ms(603), Ms(100), Application, mb_ok+mb_iconInformation);

 if missatge(Ms(125)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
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




procedure TFrmclie.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 dbedit1.setfocus
 else
 Inter:=False;
end;


procedure TFrmclie.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmclie.FormCreate(Sender: TObject);
begin
Taula:=Dgeneral.CLITPV;
BtnBuscar.Datasource:= Dgeneral.DataCliTpv;
BtnBuscar.Camps.Add('+1 '+Ms(0));
BtnBuscar.Camps.Add('+2 '+Ms(2));
BtnBuscar.Camps.Add('+9 '+'Alta');
BtnBuscar.Camps.Add('+26 '+Ms(498));
BtnBuscar.Field := Taula.Fields[2];

Bases.Gserie.First;

BtnBuscar1.Datasource:= Dgeneral.DataCLI;
BtnBuscar1.Camps.Add('+0 '+Ms(0));
BtnBuscar1.Camps.Add('+1 '+Ms(36));
BtnBuscar1.Field :=Dgeneral.CLIENTES.Fields[1];

label2.caption:=Ms(125)+' de '+ms(59);
label1.caption:=Ms(0);
Label7.caption:=Ms(37);
Label6.caption:=Ms(38);
PDatos.caption:=Ms(12);
Label3.Caption := Ms(2);
Label44.Caption := Ms(497);
Label9.Caption := Ms(42);
Label13.Caption := Ms(552);
Label14.caption := Ms(197)+' '+Ms(498);
Ctrl:=false;

dgeneral.TIENDA.locate('EM_COD',tie_act,[]);
   caption:=Ms(102)+' - '+mS(78)+' '+tie_act+' '+dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;

   edit1.text:='';
   Label33.Caption := '';

Taula.append;
CLIENTES.Open;
CLIENTES.filter:=CLIENTES.fieldbyname('CLI_TIE').FieldName+'='+tie_Act;
end;


procedure TFrmclie.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
grabar;
CLIENTES.close;
Action:=CaFree;
end;


procedure TFrmclie.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmclie.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmclie.btnBuscarClick(Sender: TObject);
begin
    Taula.refresh;
    Taula.append;
    btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmclie.DBEdit11Enter(Sender: TObject);
begin
if Taula.fieldbyname('CLI_DES1').asstring='' then
begin
Taula.fieldbyname(dbedit11.datafield).asstring:=copy(dbedit1.Text,1,10);
Taula.fieldbyname(dbedit12.datafield).asstring:=copy(dbedit1.Text,11,10);
Taula.fieldbyname(dbedit13.datafield).asstring:=copy(dbedit1.Text,21,10);
end;
end;


procedure TFrmclie.DBPreuExit(Sender: TObject);
begin
grabar;
end;

procedure TFrmclie.FormActivate(Sender: TObject);
begin
Tag:=strtoint(tie_act); //no tocar
end;
  

procedure TFrmclie.btnbuscar1Click(Sender: TObject);
begin
     dgeneral.CLIENTES.Refresh;
     btnbuscar1.SearchBtnClick(Self);
end;


procedure TFrmclie.btnToolsClick(Sender: TObject);
begin
FrmLisTrab:=TFrmLisTrab.create(self);
FrmLisTrab.CheckBox1.visible:=False;
	with FrmLisTrab do
       	try
        showmodal;
        finally
        free;
    	end;
end;


end.
