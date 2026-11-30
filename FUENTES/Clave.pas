unit Clave;

interface

uses
  Windows, Messages, StdCtrls, Buttons, Controls, Classes, ExtCtrls, Forms;


type
  TFClave = class(TForm)
    Panel2: TPanel;
    Label11: TLabel;
    btnaceptar: TBitBtn;
    Edit1: TEdit;
    Panel5: TPanel;
    BtnN7: TSpeedButton;
    BtnN8: TSpeedButton;
    BtnN9: TSpeedButton;
    BtnN4: TSpeedButton;
    BtnN5: TSpeedButton;
    BtnN6: TSpeedButton;
    BtnN1: TSpeedButton;
    BtnN2: TSpeedButton;
    BtnN3: TSpeedButton;
    BtnN0: TSpeedButton;
    BtnAnula: TSpeedButton;
    procedure FormCreate(Sender: TObject);
    procedure BtnN7Click(Sender: TObject);
    procedure btnDelClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);

  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FClave: TFClave;

implementation

{$R *.DFM}
uses idiomas, Utils;



procedure TFClave.FormCreate(Sender: TObject);
begin
label11.caption:=Ms(32);
end;




procedure TFClave.BtnN7Click(Sender: TObject);
begin
Edit1.Text:=Edit1.Text+(Sender as TSpeedButton).caption;
end;


procedure TFClave.btnDelClick(Sender: TObject);
begin
Edit1.Text:='';
end;



procedure TFClave.FormActivate(Sender: TObject);
begin
Edit1.Text:='';
Edit1.SetFocus;
end;


end.

