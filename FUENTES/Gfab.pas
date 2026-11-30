unit Gfab;

interface

uses
  Windows, Messages, SysUtils, Variants, Classes, Graphics, Controls, Forms,
  Dialogs, GFact, DB, DBTables, Buttons, Grids, DBGrids, Mask, DBCtrls,
  StdCtrls, ExtCtrls, idiomas, Utils;

type
  TFrmGFab = class(TFrmGFact)
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmGFab: TFrmGFab;

implementation

{$R *.dfm}

procedure TFrmGFab.FormCreate(Sender: TObject);
begin
  inherited;
caption:=Ms(523);
end;

end.
