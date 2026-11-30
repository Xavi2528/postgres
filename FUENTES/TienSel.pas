unit TienSel;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, Grids, DBGrids;

type
  TFrmTiendaSel = class(TForm)
    btnaceptar: TBitBtn;
    btnCancel: TBitBtn;
    DBGrid1: TDBGrid;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure btnaceptarClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
 
  private
    { Private declarations }

  public
    { Public declarations }
  end;

var
  FrmTiendaSel: TFrmTiendaSel;

implementation

uses DataBases,Utils,Idiomas, Ucrear, DmGeneral;

{$R *.DFM}




procedure TFrmTiendaSel.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;
end;


procedure TFrmTiendaSel.btnaceptarClick(Sender: TObject);
begin
tie_act:=dgeneral.TIENDA.fields[0].asstring;
end;


procedure TFrmTiendaSel.FormCreate(Sender: TObject);
begin
BtnCancel.Caption:=Ms(7);
caption:='                 Selecciona '+Ms(78);
dbgrid1.Columns[1].title.caption:=Ms(78);
end;



procedure TFrmTiendaSel.DBGrid1DblClick(Sender: TObject);
begin
Btnaceptar.Click;
end;


procedure TFrmTiendaSel.FormActivate(Sender: TObject);
begin
dgeneral.TIENDA.Refresh;
Dbgrid1.DataSource:= dgeneral.DataTIENDA;    //no tocar
end;


end.
