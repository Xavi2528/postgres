unit VerPgc;

interface

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, StdCtrls, Mask, DBCtrls, ExtCtrls;

type
  TFrmVerPgc = class(TForm)
    Panel2: TPanel;
    Label7: TLabel;
    Label9: TLabel;
    DBEdit9: TDBEdit;
    Label24: TLabel;
    Panel1: TPanel;
    BtnSalir: TSpeedButton;
    Label2: TLabel;
    Label3: TLabel;
    Edit1: TEdit;
    DBEdit2: TDBEdit;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
  private
    { Private declarations }
    nom:string;
  public
    { Public declarations }
   end;

var
  FrmVerPgc: TFrmVerPgc;

implementation

uses idiomas,Utils, DataBases;

{$R *.DFM}


procedure TFrmVerPgc.FormActivate(Sender: TObject);
begin
nom:=Dbedit9.text;
  Label24.Caption := Ms(34);
  Label3.Caption := Ms(375);
  Label2.Caption := Ms(0);
end;


procedure TFrmVerPgc.FormKeyPress(Sender: TObject; var Key: Char);
begin
   if (key = #13) then
   perform(wm_nextdlgctl,0, 0);
    if (key = #27) then
  close;
end;


procedure TFrmVerPgc.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmVerPgc.FormClose(Sender: TObject; var Action: TCloseAction);
begin
    if dbedit9.text<>nom then
    begin
	if missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion)=6 then
	Bases.balance.post
	else
	Bases.balance.Cancel;
    end;
end;


end.
