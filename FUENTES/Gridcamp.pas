unit Gridcamp;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons;

type
  TFrmGridCamp = class(TForm)
    FieldsList: TListBox;
    fieldsCamp: TListBox;
    btnaceptar: TBitBtn;
    btnCancel: TBitBtn;
    procedure Button1Click(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
 
  private
    { Private declarations }

  public
    { Public declarations }
  end;

var
  FrmGridCamp: TFrmGridCamp;

implementation

uses DataBases;

{$R *.DFM}





procedure TFrmGridCamp.Button1Click(Sender: TObject);
begin
close;
end;







procedure TFrmGridCamp.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;
end;


end.
