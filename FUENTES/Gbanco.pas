unit Gbanco;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Grepres, Db, DBTables, buscar1, Buttons, Dbnum, Mask, DBCtrls, StdCtrls,
  ExtCtrls,idiomas, DBEditConta;

type
  TFrmGBanco = class(TFrmGRepres)
    Label14: TLabel;
    DBEdit15: TDBEdit;
    Label15: TLabel;
    Recibo: TDBLookupComboBox;
    Label18: TLabel;
    DbRebut: TDBCheckBox;
    procedure FormCreate(Sender: TObject);
    procedure DBEditConta1Enter(Sender: TObject);
    procedure DBEditConta1Exit(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmGBanco: TFrmGBanco;

implementation

{$R *.DFM}

procedure TFrmGBanco.FormCreate(Sender: TObject);
begin
  inherited;
caption:=Ms(54);
label14.caption:='Nº '+Ms(54);
Label15.caption:=Ms(121)+Ms(358);
Label18.caption:=Ms(380);
dbRebut.caption:='Crear '+Ms(380)+' '+Ms(147);
end;

procedure TFrmGBanco.DBEditConta1Enter(Sender: TObject);
begin
  inherited;
  btnBuscar1.enabled:=True;
end;

procedure TFrmGBanco.DBEditConta1Exit(Sender: TObject);
begin
  inherited;
 btnBuscar1.enabled:=False;
end;

end.
