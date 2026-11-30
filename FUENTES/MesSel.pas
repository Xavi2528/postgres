unit MesSel;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, Editdate, ExtCtrls;

type
  TFrmMes = class(TForm)
    btnaceptar: TBitBtn;
    ComboMes: TComboBox;
    Label1: TLabel;
    btnCancel: TBitBtn;
    Label2: TLabel;
    Edit1: TEditDate;
    BtnMes: TSpeedButton;
    procedure Button1Click(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure ComboMesKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure ComboMesKeyPress(Sender: TObject; var Key: Char);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure BtnMesClick(Sender: TObject);

  private
    { Private declarations }

  public
    { Public declarations }
  end;

var
  FrmMes: TFrmMes;

implementation

uses DataBases, Idiomas, Utils;

{$R *.DFM}





procedure TFrmMes.Button1Click(Sender: TObject);
begin
close;
end;



procedure TFrmMes.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmMes.FormCreate(Sender: TObject);
var
n:Integer;
begin
Label1.Caption:=Ms(154)+'Mes';
Label2.Caption:='o '+Ms(154)+Ms(578);
for n:=1 to 12 do
ComboMes.Items.Add(Ms(12+n));
ComboMes.itemindex:=0;
end;


procedure TFrmMes.ComboMesKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
key:=0;
end;

procedure TFrmMes.ComboMesKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmMes.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmMes.BtnMesClick(Sender: TObject);
begin
if edit1.Text='' then
edit1.Text:=datetostr(date);

Edit1.Text:=FormatDateTime('dd/mm/yyyy', WeekToDate( NumSemana(edit1.Text)-5) );

 while DayOfWeek(strtodate(Edit1.Text) )<>2 do  //busca el dilluns
 Edit1.Text:=datetostr( strtodate(Edit1.Text)-1);

 if Copy( Edit1.Text,7,4)< any_act then  //no agafa dates de l'any passat
 Edit1.Text:='01/01/'+any_act;
end;



end.
