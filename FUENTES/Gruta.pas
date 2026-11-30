unit Gruta;

interface

uses GFact, Buttons, Grids, DBGrids, Mask, DBCtrls, StdCtrls, Controls,
  Classes, ExtCtrls, Db, DBTables;
type
  TFrmGRuta = class(TFrmGFact)
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmGRuta: TFrmGRuta;

implementation

{$R *.DFM}

procedure TFrmGRuta.FormCreate(Sender: TObject);
begin
  inherited;
caption:='Ruta';
end;

end.
