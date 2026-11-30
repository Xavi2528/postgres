unit GTarN;

interface

uses
  Windows, Messages, SysUtils, Variants, Classes, Graphics, Controls, Forms,
  Dialogs, GFact, DB, DBTables, Buttons, Grids, DBGrids, Mask, DBCtrls,
  StdCtrls, ExtCtrls;

type
  TFrmGtarN = class(TFrmGFact)
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmGtarN: TFrmGtarN;

implementation

{$R *.dfm}

uses DmGeneral;


procedure TFrmGtarN.FormCreate(Sender: TObject);
begin
  inherited;
caption:='Tarifa';
btnanular.Visible:=False;
end;



end.
