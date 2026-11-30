unit Gtipo;

interface

uses
  Windows, Messages, SysUtils, Variants, Classes, Graphics, Controls, Forms,
  Dialogs, GFact, DB, DBTables, Buttons, Grids, DBGrids, Mask, DBCtrls,
  StdCtrls, ExtCtrls, Idiomas, Utils;

type
  TFrmGTipo = class(TFrmGFact)
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmGTipo: TFrmGTipo;

implementation

{$R *.dfm}

procedure TFrmGTipo.FormCreate(Sender: TObject);
begin
  inherited;
caption:=Ms(524);
end;


end.
