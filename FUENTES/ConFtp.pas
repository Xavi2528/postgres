unit ConFtp;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, utils, Dbnum;

type
  TFrmConfInt = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    btnOk: TSpeedButton;
    DBEdit3: TDBEdit;
    Label3: TLabel;
    Label2: TLabel;
    DBEdit4: TDBEdit;
    DBEdit2: TDBEdit;
    Label5: TLabel;
    Label4: TLabel;
    DBEdit1: TDBEdit;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure btnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure btnOkClick(Sender: TObject);
  private
    { Private declarations }
      Taula:Ttable;
  public
     { Public declarations }
 end;

var
     FrmConfInt: TFrmConfInt;

implementation

{$R *.DFM}
uses idiomas, DataBases;




procedure TFrmConfInt.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
begin
perform(wm_nextdlgctl,0, 0);
key:= #0;
end;
    if (key = #27) then
    close;
end;


procedure TFrmConfInt.btnSalirClick(Sender: TObject);
begin
try
Taula.Cancel;
except
end;
   close;
end;


procedure TFrmConfInt.FormCreate(Sender: TObject);
begin
Label2.Caption := Ms(180);
Label4.Caption := Ms(546);

  Taula:=Bases.INTERNET;

 Taula.First;
If Taula.RecordCount=0 then
begin
Taula.Append;
Taula.fieldbyname('EM_PORT').asstring:='21';
Taula.Post;
end;
  Taula.Edit;
end;



procedure TFrmConfInt.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
  Action:=Cafree;
end;




procedure TFrmConfInt.btnOkClick(Sender: TObject);
begin
try
Taula.post;
except
end;
close;
end;


end.
