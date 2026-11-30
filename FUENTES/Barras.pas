unit Barras;

interface

uses
Editdate, StdCtrls, ExtCtrls, Controls, Classes, Forms, Messages, SysUtils;

type
  TFrmBarras = class(TForm)
    Panel2: TPanel;
    Label6: TLabel;
    Label7: TLabel;
    Label9: TLabel;
    Editb1: TEdit;
    checkb: TRadioGroup;
    Panel1: TPanel;
    EditDate1: TEditDate;
    Label1: TLabel;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure Editb1KeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure checkbClick(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
    displaya:Boolean;
  end;

var
  FrmBarras: TFrmBarras;

implementation

uses idiomas;

{$R *.DFM}


procedure TFrmBarras.FormActivate(Sender: TObject);
begin
 Label9.Caption := Ms(200);
 caption:='Imprimir '+Ms(48);
end;


procedure TFrmBarras.FormKeyPress(Sender: TObject; var Key: Char);
begin
   if (key = #13) then
   perform(wm_nextdlgctl,0, 0);
  if (key = #27) then
  close;
end;

procedure TFrmBarras.Editb1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmBarras.FormCreate(Sender: TObject);
begin
Editdate1.text:=datetostr(date);
      checkb.items.Add(Ms(328));
      checkb.items.Add(Ms(117));
      checkb.items.Add(Ms(111));
      checkb.itemindex:=2;
  
end;



procedure TFrmBarras.checkbClick(Sender: TObject);
begin
  if checkb.itemindex<2 then
  panel1.visible:=True
  else
  panel1.visible:=False;
end;


end.
