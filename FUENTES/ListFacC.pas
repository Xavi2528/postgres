unit ListFacC;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  ListAlb, buscar1, Buttons, DBCtrls, StdCtrls, Mask, Editdate, ComCtrls,
  ExtCtrls,idiomas;

type
  TFrmListFacC = class(TFrmListAlb)
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmListFacC: TFrmListFacC;

implementation

{$R *.DFM}

procedure TFrmListFacC.FormCreate(Sender: TObject);
begin
  inherited;
Label7.Caption := Ms(284);
caption:=Ms(407)+Ms(396);
Radiofecf.visible:=True;
end;

end.
