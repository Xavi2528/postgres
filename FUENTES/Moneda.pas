unit Moneda;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Grepres, Db, DBTables, buscar1, Buttons, Dbnum, Mask, DBCtrls, StdCtrls,
  ExtCtrls,Utils,idiomas, DBEditConta;

type
  TFrmMoneda = class(TFrmGRepres)
    procedure FormCreate(Sender: TObject);
    procedure DBEdit4KeyPress(Sender: TObject; var Key: Char);
    procedure DBEdit1KeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmMoneda: TFrmMoneda;

implementation


{$R *.DFM}

procedure TFrmMoneda.FormCreate(Sender: TObject);
begin
  inherited;
caption:='Moneda';
Label6.caption:=Ms(32);
Label4.caption:=Ms(353);
Label12.caption:='Valor';
Label4.caption:=Ms(215);
Label19.caption:='';
end;

procedure TFrmMoneda.DBEdit4KeyPress(Sender: TObject; var Key: Char);
begin
  inherited;
if not(key in ['0'..'4', #8]) then
key:=#0;
end;

procedure TFrmMoneda.DBEdit1KeyPress(Sender: TObject; var Key: Char);
begin
  inherited;
if not(key in ['0'..'9',DecimalSeparator, #8]) then
key:=#0;

end;


end.
