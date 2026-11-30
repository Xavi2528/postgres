unit BlatsCodi;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, Grids, DBGrids, buscar1, ExtCtrls;

type
  TFrmBlatsCodi = class(TForm)
    btnaceptar: TBitBtn;
    Panel3: TPanel;
    Label4: TLabel;
    btnBuscar: Tbuscar1;
    Edit5: TEdit;
    Btncancel: TBitBtn;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormActivate(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
 
  private
    { Private declarations }

  public
    { Public declarations }
  end;

var
  FrmBlatsCodi: TFrmBlatsCodi;

implementation

uses DataBases,Utils,Idiomas, Ucrear, DmGeneral;

{$R *.DFM}




procedure TFrmBlatsCodi.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
end;


procedure TFrmBlatsCodi.FormActivate(Sender: TObject);
begin
BtnCancel.caption:=Ms(7);
BtnBuscar.Camps.Clear;
BtnBuscar.Datasource:=dGeneral.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+2 '+Ms(34));
BtnBuscar.Camps.Add('+54 '+'C.Blats');

BtnBuscar.Field := dgeneral.articulo.Fields[2];
edit5.setfocus;
end;


procedure TFrmBlatsCodi.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 Btnbuscar.SearchBtnClick(Self);
end;



end.
