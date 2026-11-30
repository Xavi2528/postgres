unit FPago;

interface

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  Grids,utils, DBGrids, Dbnum, buscar1, DBEditConta;

 
type
  TFrmFPago = class(TForm)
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
    Taula: TTable;
    DataTaula: TDataSource;
    Label4: TLabel;
    Label2: TLabel;
    Label6: TLabel;
    Label7: TLabel;
    DBNum1: TDBNum;
    Label12: TLabel;
    btnBuscar: Tbuscar1;
    DBNum2: TDBNum;
    DBNum3: TDBNum;
    DBNum4: TDBNum;
    DBNum5: TDBNum;
    DBNum6: TDBNum;
    DBNum7: TDBNum;
    DBNum8: TDBNum;
    Label5: TLabel;
    Label8: TLabel;
    Label9: TLabel;
    Label10: TLabel;
    Label11: TLabel;
    Label13: TLabel;
    DBEditConta1: TDBEditConta;
    Label14: TLabel;
    btnBuscar1: Tbuscar1;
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
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBEditConta1Enter(Sender: TObject);
    procedure DBEditConta1Exit(Sender: TObject);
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
    FrmFPago: TFrmFPago;

implementation

{$R *.DFM}
uses idiomas,DataBases,DmGeneral;


procedure TFrmFPago.control(Sender: TObject);
begin
if Ctrl then
Exit;
   Ctrl:=true;
   lock:=false;
   buscar:=false;
   btnBuscar.enabled:=False;

   if trim(edit1.text)<>'' then
   buscar:= Taula.locate(camp,edit1.text,[]);

       if buscar then
       begin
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



procedure TFrmFPago.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmFPago.Grabar;
var
button:integer;
total:real;
begin
   button:=0;
	if (Ctrl) and not(lock) and (trim(Dbedit3.Text)<>'') then
	begin
       	   if Inter then
   	   button:=6
	   else
	   button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconexclamation);
   	end;
	 { Comprova les dades}
    if Button = 6 then
    begin
      try
        if dbnum5.text='' then
        dbnum5.text:='0';
        if dbnum6.text='' then
        dbnum6.text:='0';
        if dbnum7.text='' then
        dbnum7.text:='0';
        if dbnum8.text='' then
        dbnum8.text:='0';
      total:=strtofloat(dbnum5.Text)+strtofloat(dbnum6.text)+strtofloat(dbnum7.Text)+strtofloat(dbnum8.Text);
	       if total<99 then
	       begin
	       button:=0;
	       Missatge('LA SUMA % '+mS(43)+' NO ES 100 (ES '+floattostr(total)+')',Ms(105)+' ERROR',Application, mb_ok+mb_iconHand);
       	      end;
       except
       end;
     end;

     if Button = 6 then
     begin
	    if not buscar then
	    begin
                dGeneral.fPAGO.Refresh;
                dGeneral.Fpago.last;
    		    edit1.text:=inttostr(dGeneral.Fpago.FieldByName('g_cod').asinteger+1);
                Taula.fields[0].asstring:=Edit1.text;
	   end;
      Taula.post;
     end
     else
     Taula.Cancel;

Ctrl:=false;
Edit1.text:='';
btnBuscar.enabled:=True;
Edit1.setfocus;
end;


procedure TFrmFPago.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmFPago.BtnAnularClick(Sender: TObject);
begin
   if (TRIM(Edit1.text)<>'') and  (Ctrl=true) and (not lock)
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

procedure TFrmFPago.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmFPago.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
Taula.close;
Action:=CaFree;
end;



procedure TFrmFPago.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 dbedit3.setfocus
 else
 begin
 Inter:=False;
 Taula.append;
 end;
end;


procedure TFrmFPago.FormCreate(Sender: TObject);
begin
Ctrl:=false;
edit1.text:='';
camp:='G_COD';

Label14.Caption := Ms(163);
Label1.Caption := Ms(0);
Label3.Caption := Ms(2);
Label4.Caption := Ms(145);
caption:=Ms(318);
Label13.Caption :='% '+Ms(43);
Label6.caption:='1 '+Ms(340);
Label12.Caption :='2 '+Ms(340);
Label4.caption:='3 '+Ms(340);
Label2.Caption :='4 '+Ms(340);
Label10.caption:='% 1 '+Ms(43);
Label9.Caption :='% 2 '+Ms(43);
Label8.caption:='% 3 '+Ms(43);
Label5.Caption :='% 4 '+Ms(43);
Label11.Caption :=Ms(186)+ Ms(340);

Taula.open;
BtnBuscar.Datasource:= DataTaula;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(2));
BtnBuscar.Camps.Add('+10 '+Ms(380)+' C/P');
BtnBuscar.Field := Taula.Fields[1];

BtnBuscar1.Datasource:= DGeneral.Datacuenta;
BtnBuscar1.Camps.Add('+0 '+Ms(380));
BtnBuscar1.Camps.Add('+1 '+Ms(36));
BtnBuscar1.Camps.Add('+2 '+Ms(2));
BtnBuscar1.Field := DGeneral.cuenta.Fields[1];
end;


procedure TFrmFPago.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmFPago.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;



procedure TFrmFPago.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
   if (ord(key)=113) then
   begin
 	if (btnBuscar.enabled=True) then
        btnbuscar.SearchBtnClick(Self)
        else
	if (btnBuscar1.enabled=True) then
        btnbuscar1.SearchBtnClick(Self);
   end;

   if (Ord(key) = 40) then
   perform(wm_nextdlgctl,0, 0);
   if (Ord(key) = 38) then
   perform(wm_nextdlgctl,1,0);
end;


procedure TFrmFPago.DBEditConta1Enter(Sender: TObject);
begin
btnBuscar1.enabled:=True;
end;


procedure TFrmFPago.DBEditConta1Exit(Sender: TObject);
begin
btnBuscar1.enabled:=False;
Grabar;
end;


end.
