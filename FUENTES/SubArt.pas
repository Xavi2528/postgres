unit SubArt;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, buscar1, DBGrids, EditConta, Variants;

type
  TFrmSubArt = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    ComboGrup: TDBLookupComboBox;
    Label2: TLabel;
    ComboProd: TDBLookupComboBox;
    Label8: TLabel;
    Animate1: TAnimate;
    EditConta: TEditConta;
    Label7: TLabel;
    BtnBuscar: Tbuscar1;
    EditConta1: TEditConta;
    Label1: TLabel;
    btnOk: TSpeedButton;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnOkClick(Sender: TObject);
  private
    { Private declarations }
    Taula: TTable;
  public
    { Public declarations }
 end;

var
     FrmSubArt: TFrmSubArt;

implementation

{$R *.DFM}
uses DataBases, Idiomas, DmGeneral;





procedure TFrmSubArt.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
    if (key = #27) then
    close;
end;


procedure TFrmSubArt.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmSubArt.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmSubArt.FormCreate(Sender: TObject);
begin
BtnBuscar.Datasource:= DGeneral.DataCuenta;
BtnBuscar.Camps.Add('+0 '+Ms(380));
BtnBuscar.Camps.Add('+1 '+Ms(36));
BtnBuscar.Camps.Add('+2 '+Ms(2));
BtnBuscar.Field :=DGeneral.Cuenta.Fields[1];

label2.caption:=Ms(64);
label8.caption:=Ms(65);
label7.caption:=Ms(380)+' '+Ms(409);
label1.caption:=Ms(380)+' Devol.';
  caption:=Ms(489);

Taula:=dGeneral.Articulo;
end;



procedure TFrmSubArt.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
Action:=Cafree;
end;


procedure TFrmSubArt.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;


procedure TFrmSubArt.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 Btnbuscar.SearchBtnClick(Self);
end;



procedure TFrmSubArt.btnOkClick(Sender: TObject);
var
grabar:Boolean;
begin
if (EditConta.Text='') and  (EditConta1.Text='') then
Exit;

if missatge(caption+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
Exit;

   if (EditConta.Text<>'') and not (dgeneral.Cuenta.Locate('G_COD',EditConta.Text,[])) or
     (EditConta1.Text<>'') and not (dgeneral.Cuenta.Locate('G_COD',EditConta1.Text,[])) then
   begin
   Missatge(Ms(380)+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconstop);
   Exit;
   end;

    Animate1.active:=True;
Taula.first;
     while not(Taula.EOF) do
     begin
          	 Grabar:=True;
         if (Combogrup.Keyvalue<>'0') and (Combogrup.Keyvalue<>null)
            and (Taula.fieldbyname('art_gru').asstring<>inttostr(Combogrup.keyvalue)) then
             grabar:=False;

         if (ComboProd.Keyvalue<>'0') and (ComboProd.Keyvalue<>null)
            and (Taula.fieldbyname('art_prod').asstring<>inttostr(ComboProd.keyvalue)) then
             grabar:=False;

         if grabar then
         begin
         Taula.edit;
          if (EditConta.Text<>'') then
          Taula.fieldbyname('ART_CTA').Asstring:=EditConta.text;
          if (EditConta1.Text<>'') then
          Taula.fieldbyname('ART_VA').Asstring:=EditConta1.text;
         Taula.post;
         end;
             Taula.next;
     end;
animate1.active:=false;
Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconInformation);
end;




end.
