unit Gconce;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  GFact, Buttons, Grids, DBGrids, Mask, DBCtrls, StdCtrls, ExtCtrls,Idiomas,
  Db, DBTables;

type
  TFrmGConce = class(TFrmGFact)
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmGConce: TFrmGConce;

implementation

{$R *.DFM}

procedure TFrmGConce.FormCreate(Sender: TObject);
begin
  inherited;
caption:=Ms(323);
end;

end.
