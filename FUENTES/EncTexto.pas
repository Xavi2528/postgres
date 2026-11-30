unit EncTexto;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, ExtCtrls, Buttons;

type
  TFenTexto = class(TForm)
    Panel1: TPanel;
    Label3: TLabel;
    btnsalir: TSpeedButton;
    EditC1: TEdit;
    Editc2: TEdit;
    Editc3: TEdit;
    Label1: TLabel;
    Editc4: TEdit;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FenTexto: TFenTexto;

implementation

uses idiomas,Utils,DmGeneral;

{$R *.DFM}


procedure TFenTexto.FormActivate(Sender: TObject);
begin
  Label1.Caption := Ms(291);
  Label3.Caption := Ms(329);
end;


procedure TFenTexto.FormKeyPress(Sender: TObject; var Key: Char);
begin
    if (key = #13) then
    perform(wm_nextdlgctl,0, 0);
  if (key = #27) then
  close;
end;


procedure TFenTexto.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFenTexto.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (Ord(key) = 40) then
perform(wm_nextdlgctl,0, 0);
if (Ord(key) = 38) then
perform(wm_nextdlgctl,1,0);
end;

end.
