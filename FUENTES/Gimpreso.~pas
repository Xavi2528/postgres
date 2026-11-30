unit Gimpreso;

interface

uses  GFact, Buttons, Grids, DBGrids, Mask, DBCtrls, StdCtrls, Controls,
  Classes, ExtCtrls,idiomas, Db, DBTables, Dialogs, ExtDlgs, FileCtrl;

type
  TFrmGImpres = class(TFrmGFact)
    Label2: TLabel;
    btnImagen: TSpeedButton;
    OpenDialog1: TOpenDialog;
    procedure FormCreate(Sender: TObject);
    procedure btnImagenClick(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmGImpres: TFrmGImpres;

implementation

uses DataBases;

{$R *.DFM}

procedure TFrmGImpres.FormCreate(Sender: TObject);
begin
  inherited;
caption:=Ms(298);
Taula1.DatabaseName:= bases.Gimpres.DataBasename;
end;

procedure TFrmGImpres.btnImagenClick(Sender: TObject);
begin
  inherited;
  Opendialog1.InitialDir:=unitat+'\facwin';
        if (Opendialog1.execute) then
        Edit3.text := COPY(Opendialog1.FileName,pos('facwin',Opendialog1.FileName)+7,length(Opendialog1.FileName));
end;

end.
