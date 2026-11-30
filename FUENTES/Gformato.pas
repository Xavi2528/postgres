unit Gformato;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Db, DBTables, StdCtrls, Buttons, ExtCtrls;

type
  TFrmGformato = class(TForm)
    Label1: TLabel;
    DataGimpres: TDataSource;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    GIMPRES: TTable;
    Dbserie: TComboBox;
    btnOk: TSpeedButton;
    SpeedButton1: TSpeedButton;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormActivate(Sender: TObject);
    procedure DbserieKeyPress(Sender: TObject; var Key: Char);
    procedure btnOkClick(Sender: TObject);
    procedure SpeedButton1Click(Sender: TObject);
 
  private
    { Private declarations }
  public
    { Public declarations }
	format:string;
  end;

var
  FrmGformato: TFrmGformato;

implementation

uses DataBases;

{$R *.DFM}



procedure TFrmGformato.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;
end;


procedure TFrmGformato.FormActivate(Sender: TObject);
begin
Gimpres.Open;
	while not Gimpres.eof do
	begin
	dbserie.items.add(Gimpres.fields[0].asString+' - '+Gimpres.fields[1].asString);
	Gimpres.next;
    end;
dbserie.itemindex:=0;
Dbserie.setfocus;
end;

procedure TFrmGformato.DbserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmGformato.btnOkClick(Sender: TObject);
var
numF:string;
begin
if dbserie.text<>'' then
begin
numf:=trim(copy(dbserie.text,1,pos('-', dbserie.text)-1));
gimpres.locate('G_COD',numf,[]);
format:=Gimpres.fieldbyname('G_DBF').asstring;
end;
close;
end;


procedure TFrmGformato.SpeedButton1Click(Sender: TObject);
begin
close;
end;

end.
