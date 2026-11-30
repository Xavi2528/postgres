unit Gplan;

interface

uses
  GFact,idiomas, Buttons, Grids, DBGrids, Mask, DBCtrls, StdCtrls,
  Controls, Classes, ExtCtrls, Db, DBTables;

type
  TFrmGplan = class(TFrmGFact)
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmGplan: TFrmGplan;

implementation

{$R *.DFM}

procedure TFrmGplan.FormCreate(Sender: TObject);
begin
  inherited;
caption:=Ms(47);
end;

end.
