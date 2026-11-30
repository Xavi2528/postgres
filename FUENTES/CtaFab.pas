
unit CtaFab;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Mask, DBCtrls, Buttons, ExtCtrls, Dbnum, buscar1, DBEdate;

type
  TFrmCtaFab = class(TForm)
    Panel2: TPanel;
    Label6: TLabel;
    Label7: TLabel;
    Label40: TLabel;
    Label41: TLabel;
    Panel3: TPanel;
    BtnSalir: TSpeedButton;
    DBEdit1: TDBEdit;
    Label32: TLabel;
    DBNum14: TDBNum;
    DBNum1: TDBNum;
    Label1: TLabel;
    DBControl: TDBCheckBox;
    DBOb: TDBCheckBox;
    DBEditDate1: TDBEditDate;
    Label2: TLabel;
    btnBuscar: Tbuscar1;
    DBEditDate2: TDBEditDate;
    Label3: TLabel;
    Bevel1: TBevel;
    Label4: TLabel;
    DBEdit2: TDBEdit;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnBuscarClick(Sender: TObject);
    procedure DBEdit2KeyPress(Sender: TObject; var Key: Char);
    procedure DBEdit2Exit(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmCtaFab: TFrmCtaFab;

implementation

uses idiomas,Utils, DmGeneral, DmArticulo;

{$R *.DFM}


procedure TFrmCtaFab.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
  if (key = #27) then
  close;
end;


procedure TFrmCtaFab.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmCtaFab.FormCreate(Sender: TObject);
begin
BtnBuscar.Datasource:= DGeneral.DATAPROV;
   BtnBuscar.Camps.Add('+0 '+Ms(0));
   BtnBuscar.Camps.Add('+1 '+Ms(36));
   BtnBuscar.Camps.Add('+2 '+Ms(2));
   BtnBuscar.Field := Dgeneral.PROVEED.Fields[1];

Label3.Caption :=Ms(197)+' '+ Ms(498);
DbOb.Caption := Ms(495);
Label2.Caption := Ms(497);
Label32.Caption := Ms(360)+' Compra';
Label1.Caption := Ms(360)+' '+Ms(409);
DbControl.Caption := Ms(84);
Label41.Caption := Ms(171);
Label40.Caption := Ms(178);
Label4.Caption:='';
   if (DBEdit2.Text<>'') and (Dgeneral.Proveed.Locate('G_COD',DBEdit2.Text,[])) then
    Label4.Caption:=Dgeneral.Proveed.fieldbyname('G_DES').asString;
end;


procedure TFrmCtaFab.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnBuscarClick(Sender);
end;


procedure TFrmCtaFab.btnBuscarClick(Sender: TObject);
begin
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmCtaFab.DBEdit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmCtaFab.DBEdit2Exit(Sender: TObject);
begin
if DBEdit2.Text='' then
Exit;
    if not (Dgeneral.Proveed.Locate('G_COD',DBEdit2.Text,[])) then
    begin
    DArticulo.ARTPROV.fieldbyname('ART_POB').asString:='';
    Missatge(Ms(0)+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
    DBEdit2.SetFocus;
    end
    else
    Label4.Caption:=Dgeneral.Proveed.fieldbyname('G_DES').asString;
end;



end.
