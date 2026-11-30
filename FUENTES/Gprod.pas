unit Gprod;

interface

uses
  GFact,idiomas, Buttons, Grids, DBGrids, Mask, DBCtrls, StdCtrls,
  Controls, Classes, ExtCtrls, Db, DBTables;

type
  TFrmGProd = class(TFrmGFact)
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmGProd: TFrmGProd;

implementation

{$R *.DFM}

procedure TFrmGProd.FormCreate(Sender: TObject);
begin
  inherited;
caption:=Ms(65);
end;

end.
