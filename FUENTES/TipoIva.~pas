unit TipoIva;

interface

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, DBTables, DB, DBEditConta, Dbnum,
  Mask, DBCtrls, buscar1, utils;

  type
  TFrmTivas = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Label3: TLabel;
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    btnSalir: TSpeedButton;
    BtnCancel: TSpeedButton;
    Edit1: TEdit;
    DBEdit2: TDBEdit;
    DBEdit3: TDBEdit;
    Label7: TLabel;
    btnBuscar: Tbuscar1;
    Label8: TLabel;
    Label10: TLabel;
    DBNum1: TDBNum;
    DBNum2: TDBNum;
    Label4: TLabel;
    Label9: TLabel;
    Label5: TLabel;
    DBEditConta1: TDBEditConta;
    Label6: TLabel;
    DBEditConta2: TDBEditConta;
    Label2: TLabel;
    DBEditConta4: TDBEditConta;
    Label11: TLabel;
    DBEditConta3: TDBEditConta;
    Taula: TTable;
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
    procedure Edit7Exit(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
  private
    { Private declarations }
    lock,Inter:Boolean;
    Ctrl,buscar: Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmTivas: TFrmTivas;

implementation

{$R *.DFM}
uses idiomas,DataBases,Ucrear;


procedure TFrmTivas.control(Sender: TObject);
begin
if Ctrl then
Exit;
   Ctrl:=true;
   lock:=false;
   buscar:=false;
   btnBuscar.enabled:=False;
  Taula.refresh;
   if trim(edit1.text)<>'' then
   buscar:= Taula.locate('G_COD',edit1.text,[]);

       if buscar then
       begin
	       try
	       Taula.edit;
	       except
               lock:=True;
	       end;
       end
       else
       Taula.append;
end;



procedure TFrmTivas.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmTivas.Grabar;
var
button:integer;
begin
button:=0;
	if (Ctrl) and not(lock) and (trim(Dbedit3.Text)<>'') then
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
		Bases.TIVA.Refresh;
                Bases.TIVA.last;
    		  Edit1.text:=inttostr(Bases.TIVA.FieldByName('G_COD').asinteger+1);
                Taula.fieldbyname('G_COD').asstring:=edit1.text;
                end;
                      if copy(dbeditConta3.Text,1,3)<>'631' then {Comprueba que sea la 631}
                      Taula.fieldbyname('G_CR1').asString:='631000000';
         Taula.post;
	 end
         else
    	 Taula.Cancel;

Ctrl:=false;
Edit1.text:='';
btnBuscar.enabled:=True;
Edit1.setfocus;
end;


procedure TFrmTivas.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmTivas.BtnAnularClick(Sender: TObject);
begin
  if (TRIM(Edit1.text)<>'') and  (Ctrl) and (not lock)
      and  (Taula.recordCount>0) then
    begin
	 if missatge(Ms(0)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
         Taula.Delete;
         Ctrl:=False;
         Edit1.text:='';
         btnBuscar.enabled:=True;
         Edit1.setfocus;
         end;
    end;
end;


procedure TFrmTivas.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmTivas.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
Action:=CaFree;
end;



procedure TFrmTivas.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 dbedit3.setfocus
 else
 begin
 Inter:=False;
 Taula.append;
 end;
end;


procedure TFrmTivas.FormCreate(Sender: TObject);
begin
Ctrl:=false;
Label4.caption:=Ms(380)+' '+Ms(407)+Ms(395);
caption:=Ms(63);
Label9.caption:=Ms(380)+' '+Ms(407)+Ms(396);
Label1.Caption := Ms(0);
Label3.Caption := Ms(2);
Edit1.text:='';
 Taula.open;
BtnBuscar.Datasource:= DataTaula;;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(34));
BtnBuscar.Field := Taula.Fields[1];  
end;


procedure TFrmTivas.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmTivas.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;



procedure TFrmTivas.Edit7Exit(Sender: TObject);
begin
Grabar;
end;


procedure TFrmTivas.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ord(key)=113)  and (btnBuscar.enabled) then
btnbuscar.SearchBtnClick(Self);

   if (Ord(key) = 40) then
   perform(wm_nextdlgctl,0, 0);
   if (Ord(key) = 38) then
   perform(wm_nextdlgctl,1,0);
end;


end.
