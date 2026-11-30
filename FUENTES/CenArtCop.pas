
unit CenArtCop;

interface

uses
  Windows, Messages, SysUtils, Classes, buscar1, Buttons, Dbnum, StdCtrls,
  Mask, DBCtrls, DBEditConta, Controls, ExtCtrls, Forms;

type
  TFrmArtCopi = class(TForm)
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
    DBEditConta1: TDBEditConta;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmArtCopi: TFrmArtCopi;

implementation

uses Idiomas,Utils,DmGeneral;

{$R *.DFM}


procedure TFrmArtCopi.FormActivate(Sender: TObject);
begin
Label40.Caption := Ms(380)+' Compra';
Label42.Caption := Ms(380)+' IRPF';
end;


procedure TFrmArtCopi.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
  if (key = #27) then
  close;
end;


procedure TFrmArtCopi.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmArtCopi.FormCreate(Sender: TObject);
begin
BtnBuscar1.Datasource:= DGeneral.Datacuenta;
	BtnBuscar1.Camps.Add('+0 '+Ms(0));
   	BtnBuscar1.Camps.Add('+1 '+Ms(36));
   	BtnBuscar1.Camps.Add('+2 '+Ms(2));
BtnBuscar1.Field := DGeneral.cuenta.Fields[1];
   	Label1.Caption := 'Devol. Compra';
end;


procedure TFrmArtCopi.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnbuscar1.SearchBtnClick(Self);
end;


end.
