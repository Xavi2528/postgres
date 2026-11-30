unit AlbFecha;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, DBGrids, buscar1, Editdate,Variants, Printers, Keyboard;

type
  TFrmFecha = class(TForm)
    Panel2: TPanel;
    Label18: TLabel;
    btnaceptar: TBitBtn;
    BtnSalir: TBitBtn;
    EditDate1: TEditDate;
    Label7: TLabel;
    Label1: TLabel;
    Label2: TLabel;
    procedure FormActivate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
    FrmFecha: TFrmFecha;

implementation

{$R *.DFM}
uses DataBases,Utils, Ucrear , Idiomas;


procedure TFrmFecha.FormActivate(Sender: TObject);
begin
Editdate1.text:=datetostr(date);
label1.Caption:=Ms(630);
label2.Caption:=Ms(631);

label7.Caption:=Ms(197)+' '+mS(60);
BtnSalir.Caption:=uppercase(Ms(7));
end;



end.

