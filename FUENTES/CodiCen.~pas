unit CodiCen;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, Grids, DBGrids, buscar1, ExtCtrls, Keyboard;

type
  TFrmCodiCen = class(TForm)
    btnaceptar: TBitBtn;
    EditC: TEdit;
    Label2: TLabel;
    Keyboard1: TKeyboard;
    Label1: TLabel;
    BtnCap: TBitBtn;
    Panel3: TPanel;
    Label4: TLabel;
    btnBuscar: Tbuscar1;
    buscar14: Tbuscar1;
    Edit5: TEdit;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormActivate(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnCapClick(Sender: TObject);
 
  private
    { Private declarations }

  public
    { Public declarations }
  end;

var
  FrmCodiCen: TFrmCodiCen;

implementation

uses DataBases,Utils,Idiomas, Ucrear, DmGeneral;

{$R *.DFM}




procedure TFrmCodiCen.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
end;


procedure TFrmCodiCen.FormActivate(Sender: TObject);
begin
BtnCap.Caption:=uppercase(Ms(111));
BtnBuscar.Camps.Clear;
BtnBuscar.Datasource:=dGeneral.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+2 '+Ms(34));
BtnBuscar.Field := dgeneral.articulo.Fields[2];

Buscar14.Datasource:=Dgeneral.DatartProv;
Buscar14.Camps.Clear;
Buscar14.Camps.Add('+0 '+Ms(94));
Buscar14.Camps.Add('+2 '+Ms(284));
Buscar14.Camps.Add('+4 '+Ms(2));
Buscar14.Camps.Add('+3 '+Ms(202));
Buscar14.Field := Dgeneral.ARTPROV.Fields[4];
if panel3.visible then
edit5.setfocus
else
EditC.setfocus;
end;


procedure TFrmCodiCen.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 Btnbuscar.SearchBtnClick(Self);
 if (ord(key)=115) then
 Buscar14.SearchBtnClick(Self);
end;



procedure TFrmCodiCen.BtnCapClick(Sender: TObject);
begin
Editc.text:='0';
end;


end.
