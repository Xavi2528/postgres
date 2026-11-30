unit PanTsel;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Db, DBTables, StdCtrls, Buttons, ExtCtrls, DBCtrls;

type
  TFrmPantSel = class(TForm)
    Panel3: TPanel;
    btnOk: TSpeedButton;
    BtnSalir: TSpeedButton;
    Cpantalla: TDBLookupComboBox;
    Label1: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure DbserieKeyPress(Sender: TObject; var Key: Char);
    procedure btnOkClick(Sender: TObject);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);

  private
    { Private declarations }
  public
    { Public declarations }
	format:string;
  end;

var
  FrmPantSel: TFrmPantSel;

implementation

uses DataBases, Dmgeneral;

{$R *.DFM}



procedure TFrmPantSel.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;
end;


procedure TFrmPantSel.DbserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmPantSel.btnOkClick(Sender: TObject);
begin
try
format:=Cpantalla.KeyValue;
except
end;
close;
end;


procedure TFrmPantSel.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmPantSel.FormActivate(Sender: TObject);
begin
Dgeneral.T15PANT.First;
cpantalla.KeyValue:=Dgeneral.T15PANT.fieldbyname('G_COD').asstring;
end;



end.
