unit titulos;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  ComCtrls, ImgList, Buttons, StdCtrls, Mask, DBCtrls, DBTables, Db,
  buscar1, ExtCtrls, Grids, DBGrids;

type
  TFrmBtitulo = class(TForm)
    DBGrid1: TDBGrid;
    Panel3: TPanel;
    BtnSalir: TSpeedButton;
    BtnAnular: TSpeedButton;
    procedure btnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBGrid1Enter(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmBtitulo: TFrmBtitulo;

implementation

uses General,idiomas,utils, DataBases, DmGeneral;

{$R *.DFM}

procedure TFrmBtitulo.btnSalirClick(Sender: TObject);
begin
close;
end;

procedure TFrmBtitulo.FormCreate(Sender: TObject);
var
I:Integer;
trobat:boolean;
Cuenta:string;
begin
Bases.Btitulo.first;
  for I:=2 to 8 do
  begin
      dgeneral.cuenta.first;
    while not Dgeneral.cuenta.eof do
    begin
    cuenta :=copy(Dgeneral.cuenta.fields[0].asstring,1,I);
    trobat:=Bases.Btitulo.Locate('G_COD',cuenta,[]);
         if not trobat then
         begin
       	 Bases.Btitulo.append;
	 Bases.Btitulo.fieldbyname('g_cod').asstring:=cuenta;
    	    if I=3 then
            Begin
	    Bases.balance.Locate('bal_cta',cuenta,[]);
    	    Bases.Btitulo.fieldbyname('G_DES').asstring:=bases.balance.fieldbyname('BAL_NOM').asstring;
            end;
          Bases.Btitulo.Post;
         end;
   dgeneral.cuenta.next;
   end;
 end;
dbgrid1.columns[0].title.caption:=Ms(380);
dbgrid1.columns[1].title.caption:=Ms(34);
caption:=Ms(426);
Bases.Btitulo.first;
end;


procedure TFrmBtitulo.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=Cafree;
end;


procedure TFrmBtitulo.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
 if dbgrid1.SelectedIndex<>0 then
 Dbgrid1.ReadOnly:=False;
if key=#13 then
 if dbgrid1.SelectedIndex=dbgrid1.FieldCount-1 then
 dbgrid1.Perform(wm_KeyDown,vk_down,0);

 if key=#27 then
 Close;
end;


procedure TFrmBtitulo.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
   if (key=45) then
   key:=0;
Dbgrid1.ReadOnly:=true;
end;


procedure TFrmBtitulo.DBGrid1Enter(Sender: TObject);
begin
dbgrid1.SelectedIndex:=1;
end;

procedure TFrmBtitulo.BtnAnularClick(Sender: TObject);
begin
Bases.Btitulo.delete;
end;

end.
