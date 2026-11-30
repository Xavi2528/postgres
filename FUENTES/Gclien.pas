unit Gclien;

interface

uses
  GFact, idiomas, Buttons, Grids, DBGrids, Mask, DBCtrls, StdCtrls,
  Controls, Classes, ExtCtrls, Db, DBTables;

type
  TFrmGClien = class(TFrmGFact)
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmGClien: TFrmGClien;

implementation

{$R *.DFM}

procedure TFrmGClien.FormCreate(Sender: TObject);
begin
  inherited;
caption:=Ms(187);
end;

end.
