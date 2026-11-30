unit ListAlbP;

interface

uses
  Windows, Messages, SysUtils, Variants, Classes, Graphics, Controls, Forms,
  Dialogs, ListAlb, Buttons, buscar1, DBCtrls, StdCtrls, Mask, Editdate,
  ComCtrls, ExtCtrls,idiomas;

type
  TFrmListAlbP = class(TFrmListAlb)
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmListAlbP: TFrmListAlbP;

implementation

{$R *.dfm}

procedure TFrmListAlbP.FormCreate(Sender: TObject);
begin
  inherited;
caption:=mS(282)+Ms(319);
Label7.Caption := Ms(284);
end;



end.
