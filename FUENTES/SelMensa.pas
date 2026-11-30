unit SelMensa;

interface

{$WARN UNIT_PLATFORM OFF}

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, ComCtrls, FileCtrl, ArchiverRoot,
  CustExtractor, CustArchiver, Archiver, DB, DBTables, Psock, Grids,
  DBGrids, Editdate;


type
  TFrmMSel = class(TForm)
    Panel2: TPanel;
    SpeedButton1: TSpeedButton;
    Panel4: TPanel;
    Label1: TLabel;
    FieldsLM: TListBox;
    BtnAnular: TSpeedButton;
    procedure FormCreate(Sender: TObject);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnAnularClick(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
    tipo:Integer;
    desti,nomCopia,Term1,any1:String;
  end;

var
  FrmMSel: TFrmMSel;

implementation

{$R *.DFM}
uses  idiomas,Utils;



procedure TFrmMSel.FormCreate(Sender: TObject);
begin
caption:='Seleccionar '+Ms(280);
end;



procedure TFrmMSel.BtnSalirClick(Sender: TObject);
begin
close;
end;






procedure TFrmMSel.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
begin
perform(wm_nextdlgctl,0, 0);
key:= #0;
end;
    if (key = #27) then
    close;
end;


procedure TFrmMSel.BtnAnularClick(Sender: TObject);
var
I:Integer;
begin
if FieldsLM.visible then
begin
   for I:=0 to FieldsLM.Items.Count -1 do
   begin
      if FieldsLM.Selected [I] then
      FieldsLM.Selected [I]:=not FieldsLM.Selected [I]
   end;
end;
     FieldsLM.Visible:=not(FieldsLM.Visible);
end;



end.

