unit ApPrede;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, Mask, ExtCtrls, ComCtrls, DBCtrls, Dbnum,
  buscar1, EditConta;

type
  TFRMApPrede = class(TForm)
    Panel2: TPanel;
    Label6: TLabel;
    Label7: TLabel;
    Label9: TLabel;
    Edit1: TEditConta;
    Edit2: TEdit;
    Edit3: TEdit;
    Edit4: TEdit;
    btnBuscar: Tbuscar1;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure Edit1Enter(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Edit3KeyPress(Sender: TObject; var Key: Char);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure Edit2Enter(Sender: TObject);
    procedure Edit1Exit(Sender: TObject);
    procedure Edit4Enter(Sender: TObject);
    procedure Edit3Exit(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FRMApPrede: TFRMApPrede;

implementation

uses idiomas,Databases,utils, DmGeneral;

{$R *.DFM}


procedure TFRMApPrede.FormActivate(Sender: TObject);
begin
case ActiveControl.Tag of
1 :Label9.caption:=Ms(380);
2 :Label9.caption:=Ms(143);
3,4 :begin
   Label9.caption:=Ms(387);
  btnbuscar.visible:=false;
      if ActiveControl.Tag=4 then
      Label9.caption:=Ms(388);
   end;
end;
end;


procedure TFRMApPrede.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
end;


procedure TFRMApPrede.Edit1Enter(Sender: TObject);
begin
   BtnBuscar.Camps.clear;
	BtnBuscar.Datasource:= DGeneral.DataCuenta;
	BtnBuscar.Camps.Add('+0 '+Ms(0));
   	BtnBuscar.Camps.Add('+1 '+Ms(36));
   	BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field :=DGeneral.Cuenta.Fields[1];
end;




procedure TFRMApPrede.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    if (ord(key)=113) and (ActiveControl.Tag<>3) then
    btnbuscar.SearchBtnClick(Self);
	if (Ord(key) = 40)  then
       	perform(wm_nextdlgctl,0, 0);
  	if (Ord(key) = 38) then
	perform(wm_nextdlgctl,1,0);
end;


procedure TFRMApPrede.Edit3KeyPress(Sender: TObject; var Key: Char);
begin
  if (not (key in ['0'..'9', DecimalSeparator, #8,'-'])) then
  key:=#0;
end;


procedure TFRMApPrede.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
  if (not (key in ['0'..'9', #8,'+'])) then
    key:=#0;
end;


procedure TFRMApPrede.Edit2Enter(Sender: TObject);
begin
   BtnBuscar.Datasource:= dgeneral.DatagConce;
      BtnBuscar.Camps.Clear;
      BtnBuscar.Camps.Add('+0 '+Ms(0));
   BtnBuscar.Camps.Add('+1 '+Ms(34));
   BtnBuscar.Field := Dgeneral.Gconce.Fields[1];
end;



procedure TFRMApPrede.Edit1Exit(Sender: TObject);
begin
if (edit1.text='') or not (DGeneral.Cuenta.locate('G_COD',edit1.text, [])) then
begin
Missatge(edit1.text+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconstop);
edit1.setfocus;
end;
end;


procedure TFRMApPrede.Edit4Enter(Sender: TObject);
begin
close;
end;


procedure TFRMApPrede.Edit3Exit(Sender: TObject);
begin
try
Edit3.Text:= FloattostrF( (strtofloat(Edit3.Text)),ffFixed,12,totDec);
except
end;
end;


end.
