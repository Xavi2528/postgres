unit ArtAny;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, DBCtrls, DBTables, DB,
  ComCtrls, Keyboard, buscar1, Variants, Editdate;


type
  TFrmArtAny = class(TForm)
    Panel2: TPanel;
    Label7: TLabel;
    FileAny: TListBox;
    Label5: TLabel;
    Label4: TLabel;
    EditDate5: TEditDate;
    EditDate6: TEditDate;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    btnOk: TSpeedButton;
    Panel8: TPanel;
    Btnbuscar2: Tbuscar1;
    Label8: TLabel;
    Label9: TLabel;
    Edit7: TEdit;
    Edit8: TEdit;
    Label11: TLabel;
    Edit1: TEdit;
    procedure FormCreate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure btnOkClick(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Btnbuscar2Click(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
  public
    { Public declarations }
     acepta:Integer;
  end;

var
  FrmArtAny: TFrmArtAny;

implementation

{$R *.DFM}
uses Idiomas, Utils, DmGeneral;



procedure TFrmArtAny.FormCreate(Sender: TObject);
begin
editdate5.Text:=datetostr(date);
editdate6.Text:=datetostr(date);
label7.caption:=Ms(216);
label5.caption:=Ms(197)+' Inicial';
label4.caption:=Ms(197)+' Final';
end;

 
procedure TFrmArtAny.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
   if (key = #27) then
   close;
end;

                   
procedure TFrmArtAny.btnOkClick(Sender: TObject);
begin
acepta:=(Sender as TSpeedButton).Tag;
close;
end;


procedure TFrmArtAny.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
   if (ORD(key)=113) then
   btnBuscar2click(Sender);
end;


procedure TFrmArtAny.Btnbuscar2Click(Sender: TObject);
begin
 btnbuscar2.SearchBtnClick(Self);
end;


procedure TFrmArtAny.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



end.
