unit ModiDes;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,   ComCtrls, Grids,
  utils,Printers,QuickRPT, buscar1, DBGrids, variants, Editdate, Dbnum;

type
  TFrmModiDes = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    Panel1: TPanel;
    Label3: TLabel;
    Edit1: TEdit;
    btnOk: TSpeedButton;
    btnBuscar: Tbuscar1;
    Panel4: TPanel;
    Label1: TLabel;
    DBNum2: TDBNum;
    DBNum13: TDBNum;
    Label2: TLabel;
    Label4: TLabel;
    DBEdit3: TDBEdit;
    Label5: TLabel;
    Edit2: TEdit;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure btnOkClick(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnbuscarClick(Sender: TObject);
    procedure Edit1Enter(Sender: TObject);
    procedure DBEdit3Exit(Sender: TObject);
    procedure Edit2Enter(Sender: TObject);
  private
    { Private declarations }

  public
    { Public declarations }
 end;

var
     FrmModiDes: TFrmModiDes;

implementation

{$R *.DFM}
uses idiomas, RepTes, ImpTic, DataBases, DmGeneral, Ucrear,
  DGenCen, General;



procedure TFrmModiDes.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
end;


procedure TFrmModiDes.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmModiDes.FormCreate(Sender: TObject);
begin
Dgeneral.TIENDA.locate('EM_COD',tie_act,[]);

label1.caption:=Ms(570);
label5.caption:=Ms(173);
BtnBuscar.Datasource:= DgeneraC.DataTpvCie;
BtnBuscar.Camps.Add('+0 '+'NUM Z');
BtnBuscar.Camps.Add('+1 '+Ms(197));
BtnBuscar.Camps.Add('+2 '+'HORA');
BtnBuscar.Camps.Add('+8 '+'TOTAL');
BtnBuscar.Field := DgeneraC.TpvCie.Fields[1];
caption:='Modificar '+Ms(570)+' Z';
end;


procedure TFrmModiDes.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DGeneraC);
Action:=Cafree;
end;


procedure TFrmModiDes.btnOkClick(Sender: TObject);
begin
if missatge(Ms(99),Ms(105),application,mb_yesno +mb_iconquestion)<>6 then
Dgenerac.TPVCIE.cancel
else
Dgenerac.TPVCIE.post;

Edit1.text:='';
panel1.Enabled:=True;
panel4.Visible:=False;
Edit1.setfocus;
end;



procedure TFrmModiDes.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnBuscarClick(Sender);
end;


procedure TFrmModiDes.BtnbuscarClick(Sender: TObject);
begin
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmModiDes.Edit1Enter(Sender: TObject);
begin
label4.Caption:='';
end;


procedure TFrmModiDes.DBEdit3Exit(Sender: TObject);
begin
Btnok.Click;
end;



procedure TFrmModiDes.Edit2Enter(Sender: TObject);
begin
if (edit1.text='') or not (Dgenerac.TPVCIE.locate('NUM_Z',edit1.text,[])) then
begin
Missatge('Z '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
Edit1.SetFocus;
Exit;
end;
 label4.Caption:= Ms(24+DayofWeek(Dgenerac.TPVCIE.fieldbyname('NUM_FEC').asdateTime));
   panel4.Visible:=True;
   Panel1.Enabled:=False;
   Dgenerac.TPVCIE.edit;
    DBNum13.setfocus;
end;




end.
