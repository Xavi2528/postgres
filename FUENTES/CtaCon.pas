
unit CtaCon;

interface

uses
  Windows, Messages, SysUtils, Classes, buscar1, Buttons, Dbnum, StdCtrls,
  Mask, DBCtrls, DBEditConta, Controls, ExtCtrls, Forms;

type
  TFrmCtaCon = class(TForm)
    Panel2: TPanel;
    Label6: TLabel;
    Label7: TLabel;
    DBEditConta2: TDBEditConta;
    Label40: TLabel;
    DBEditConta5: TDBEditConta;
    Panel3: TPanel;
    BtnSalir: TSpeedButton;
    btnBuscar1: Tbuscar1;
    Label1: TLabel;
    Panel1: TPanel;
    DBNum13: TDBNum;
    Label41: TLabel;
    DBEditConta3: TDBEditConta;
    Label42: TLabel;
    DBCentro: TDBLookupComboBox;
    Label57: TLabel;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmCtaCon: TFrmCtaCon;

implementation

uses Idiomas,Utils,DmGeneral;

{$R *.DFM}


procedure TFrmCtaCon.FormActivate(Sender: TObject);
begin
Label40.Caption := Ms(380)+' Compra';
Label42.Caption := Ms(380)+' IRPF';
Label57.Caption := Ms(417);
end;


procedure TFrmCtaCon.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
  if (key = #27) then
  close;
end;


procedure TFrmCtaCon.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmCtaCon.FormCreate(Sender: TObject);
begin
BtnBuscar1.Datasource:= DGeneral.Datacuenta;
	BtnBuscar1.Camps.Add('+0 '+Ms(0));
   	BtnBuscar1.Camps.Add('+1 '+Ms(36));
   	BtnBuscar1.Camps.Add('+2 '+Ms(2));
BtnBuscar1.Field := DGeneral.cuenta.Fields[1];
   	Label1.Caption := 'Devol. Compra';
end;


procedure TFrmCtaCon.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnbuscar1.SearchBtnClick(Self);
end;



procedure TFrmCtaCon.FormClose(Sender: TObject; var Action: TCloseAction);
begin
if (length(DbeditConta2.Text)<9) or (length(DbeditConta5.Text)<9)
or (pos('+',DbeditConta2.Text)<>0) or (pos('+',DbeditConta5.Text)<>0) then
begin
Missatge('Error '+Ms(380),Ms(105),Application, mb_ok+mb_iconstop);
 action:=CaNone;
end;
end;



end.

