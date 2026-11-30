unit GridProv;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Grids,
  DBGrids;

type
  TFrmGridProv = class(TForm)
    DBGrid1: TDBGrid;
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1DrawColumnCell(Sender: TObject; const Rect: TRect;
      DataCol: Integer; Column: TColumn; State: TGridDrawState);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmGridProv: TFrmGridProv;

implementation

uses idiomas,Utils,DmGeneral;

{$R *.DFM}


procedure TFrmGridProv.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) or (key = #27) then
close;
end;


procedure TFrmGridProv.DBGrid1DrawColumnCell(Sender: TObject;
  const Rect: TRect; DataCol: Integer; Column: TColumn;
  State: TGridDrawState);
begin
  if (gdSelected in State) then
  begin
 dbgrid1.Canvas.brush.color:=$00D96C00;
 dbgrid1.DefaultDrawColumnCell(rect,datacol,column,state);
 end;
end;


procedure TFrmGridProv.DBGrid1DblClick(Sender: TObject);
begin
close;
end;

procedure TFrmGridProv.FormCreate(Sender: TObject);
begin
 dbgrid1.columns[0].title.Caption:=Ms(0);
 dbgrid1.columns[1].title.Caption:=Ms(34);
 dbgrid1.columns[2].title.Caption:=Ms(202);
end;

end.
