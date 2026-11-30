unit GReparte;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Grepres, Db, DBTables, buscar1, Buttons, Dbnum, Mask, DBCtrls, StdCtrls,
  ExtCtrls, DBEditConta;

type
  TFrmGReparte = class(TFrmGRepres)
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmGReparte: TFrmGReparte;

implementation

{$R *.DFM}

procedure TFrmGReparte.FormCreate(Sender: TObject);
begin
  inherited;
caption:='Repartidor';
end;

end.
