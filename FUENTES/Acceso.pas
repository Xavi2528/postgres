unit Acceso;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons,utils, DBCtrls;

   var
   EmpNueva:string;
type
    TFrmAcceso = class(TForm)
    Label1: TLabel;
    Salir: TBitBtn;
    ComboRed: TDBComboBox;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure SalirClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
    FrmAcceso: TFrmAcceso;

implementation

{$R *.DFM}
uses DataBases, Idiomas;


procedure TFrmAcceso.FormActivate(Sender: TObject);
begin
label1.Caption:= Ms(211);
caption:='Servidor/Client';
Bases.acceso.edit;
end;



procedure TFrmAcceso.FormKeyPress(Sender: TObject; var Key: Char);
begin
   if (key = #27) then
   close;
end;



procedure TFrmAcceso.SalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmAcceso.FormClose(Sender: TObject; var Action: TCloseAction);
var
button:integer;
begin
button:=missatge(Ms(99),ComboRed.Text,application,mb_yesno +mb_iconquestion);
    if button<>6 then
      action:=caNone
    else
      begin
          if (uppercase(ComboRed.Text)='C:') or (ComboRed.Text='')  then
          begin
          bases.acceso.fieldbyname('em_ser').value:=True;
          bases.acceso.fieldbyname('em_dir').AsString:='C:';
          end
          else
          bases.acceso.fieldbyname('em_ser').value:=False;
     bases.acceso.post;
     end;
end;





end.

