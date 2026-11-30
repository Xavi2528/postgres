unit ConFacm;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  DBCtrls, StdCtrls, Mask, ExtCtrls;

type
  TFrmconFacm = class(TForm)
    Panel2: TPanel;
    DBEdit9: TDBEdit;
    Label24: TLabel;
    Panel1: TPanel;
    Label1: TLabel;
    DBEdit2: TDBEdit;
    DBEdit3: TDBEdit;
    DBPago: TDBLookupComboBox;
    DBEdit6: TDBEdit;
    Label4: TLabel;
    Panel3: TPanel;
    Label2: TLabel;
    Label11: TLabel;
    DBEdit1: TDBEdit;
    DBEdit4: TDBEdit;
    DBTrans: TDBComboBox;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure DBEdit1Enter(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
    displaya:Boolean;
  end;

var
  FrmconFacm: TFrmconFacm;

implementation

uses idiomas,Utils,DmCompra;

{$R *.DFM}


procedure TFrmconFacm.FormActivate(Sender: TObject);
begin
 caption:=Ms(12);
Label1.caption:=Ms(182);
Label11.caption:=Ms(627);
end;


procedure TFrmconFacm.FormKeyPress(Sender: TObject; var Key: Char);
begin
If (key = #13) then
perform(wm_nextdlgctl,0, 0);

if (key = #27)  then
close;
end;


procedure TFrmconFacm.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmconFacm.DBEdit1Enter(Sender: TObject);
begin
close;
end;

end.
