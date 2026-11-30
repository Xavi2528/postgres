unit ListPago;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, Mask, ExtCtrls, ComCtrls, Editdate, DBCtrls, Dbnum,
  DBEdate, EditConta, buscar1;

type
  TFrmListPago = class(TForm)
    Panel7: TPanel;
    CheckBox2: TCheckBox;
    Panel2: TPanel;
    Label19: TLabel;
    Label20: TLabel;
    Label21: TLabel;
    Edit5: TEdit;
    Edit1: TEdit;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPant: TSpeedButton;
    Panel1: TPanel;
    EditDate1: TEditDate;
    Label3: TLabel;
    Radio1: TRadioGroup;
    Panel4: TPanel;
    RadioF: TRadioGroup;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure Edit5KeyPress(Sender: TObject; var Key: Char);
    procedure BtnImpClick(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
   tipo,opcion:Integer;
  end;

var
  FrmListPago: TFrmListPago;

implementation

uses idiomas,Utils,DmGeneral;

{$R *.DFM}


procedure TFrmListPago.FormActivate(Sender: TObject);
begin
editDate1.text:='31/12/'+copy(DateToStr(date),7,4);
Label3.Caption := Ms(197)+' Factura Anterior a';
Label19.Caption := Ms(172);
opcion:=3;
   if tipo<>1 then
   begin
   Radio1.items.add(Ms(135));
   Radio1.items.add(Ms(136));
   Radio1.ItemIndex:=0;
   end;

     if tipo=3 then //list.producció Fórmula
     begin
     Radio1.Visible:=False;
     CheckBox2.Caption:=Ms(52);
     end;
end;


procedure TFrmListPago.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
  if (key = #27) then
  close;
end;


procedure TFrmListPago.FormCreate(Sender: TObject);
begin
Radio1.caption:=  Ms(134);
checkBox2.caption:=Ms(137);
end;


procedure TFrmListPago.Edit5KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;




procedure TFrmListPago.BtnImpClick(Sender: TObject);
begin
opcion:=(Sender as TspeedButton).Tag;
close;
end;



end.
