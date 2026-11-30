
unit AlbCop;

interface

uses
  Windows, Messages, SysUtils, Classes, buscar1, Buttons, Dbnum, StdCtrls,
  Mask, DBCtrls, DBEditConta, Controls, ExtCtrls, Forms, Grids, DBGrids,
 DBTables;

type
  TFrmAlbCop = class(TForm)
    Panel2: TPanel;
    Label6: TLabel;
    Label7: TLabel;
    Panel3: TPanel;
    BtnSalir: TSpeedButton;
    BtnOk: TSpeedButton;
    DBGrid1: TDBGrid;
    DBGrid2: TDBGrid;
    Label1: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure DBGrid1CellClick(Column: TColumn);
    procedure BtnOkClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBGrid1DblClick(Sender: TObject);
  private
    { Private declarations }
     procedure CreaQuery;
  public
    { Public declarations }
    num_enc,clieTic:string;
    TaulaC,TaulaCl:TTable;
    pedi,copiar:boolean;
  end;

var
  FrmAlbCop: TFrmAlbCop;

implementation

uses Idiomas,Utils,DmGeneral, DataBases, DmCompra;

{$R *.DFM}


procedure TFrmAlbCop.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;
end;


procedure TFrmAlbCop.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmAlbCop.FormActivate(Sender: TObject);
begin
Bases.query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT * FROM '+TaulaC.Tablename);
Bases.Query3.sql.add('where ALB_CLI='+clieTic);
if pedi then //pasa les comandes a albarà
Bases.Query3.sql.add('AND ALB_FACT=""');
Bases.Query3.SQL.Add('Order by ALB_FEC,ALB_SERIE,ALB_NUM');
Bases.Query3.open;
Bases.Query3.last;
Creaquery;
end;


procedure TFrmAlbCop.CreaQuery;
begin
 Bases.ALBTMP.close;
 Bases.ALBTMP.EmptyTable;
 Bases.ALBTMP.Open;

Dbgrid1.Refresh;
num_enc:=Bases.Query3.FieldByName('ALB_CLAVE').asstring;

TaulaCl.Refresh;
    if (TaulaCl.Locate('LIN_CLAVE',num_enc,[])) then
    begin
       while (TaulaCl.FieldByName('LIN_CLAVE').AsString = num_enc) and not (TaulaCl.eof) do
       begin
       Bases.ALBTMP.append;
       Bases.ALBTMP.FieldByName('LIN_CLAVE').AsString:= num_enc;
       Bases.ALBTMP.FieldByName('LIN_FEC').AsString:= TaulaCl.FieldByName('LIN_fec').AsString;
       Bases.ALBTMP.FieldByName('LIN_ART').AsString:= TaulaCl.FieldByName('LIN_ART').AsString;
       Bases.ALBTMP.FieldByName('LIN_DES').AsString:= TaulaCl.FieldByName('LIN_DES').AsString;
       Bases.ALBTMP.FieldByName('LIN_UNI').AsString:= TaulaCl.FieldByName('LIN_UNI').AsString;
       Bases.ALBTMP.FieldByName('LIN_TOT4').AsString:= TaulaCl.FieldByName('LIN_ENV').AsString;
       Bases.ALBTMP.FieldByName('LIN_CAN').AsString:= TaulaCl.FieldByName('LIN_CAN').AsString;
       Bases.ALBTMP.FieldByName('LIN_PRE').AsString:= TaulaCl.FieldByName('LIN_PRE').AsString;
       Bases.ALBTMP.FieldByName('LIN_DTO').AsString:= TaulaCl.FieldByName('LIN_DTO').AsString;
       Bases.ALBTMP.FieldByName('LIN_IMP').AsString:= TaulaCl.FieldByName('LIN_IMP').AsString;
       Bases.ALBTMP.Post;
	   TaulaCl.Next;
       end;
   end;
Bases.ALBTMP.First;
end;




procedure TFrmAlbCop.DBGrid1CellClick(Column: TColumn);
begin
CreaQuery;
end;


procedure TFrmAlbCop.BtnOkClick(Sender: TObject);
begin
if Bases.Query3.FieldByName('ALB_CLAVE').asstring<>'' then
copiar:=True;
close;
end;



procedure TFrmAlbCop.FormCreate(Sender: TObject);
begin
dbgrid1.Columns[2].title.Caption:=Uppercase(Ms(197));
dbgrid2.Columns[1].title.Caption:=Ms(34);
dbgrid2.Columns[2].title.Caption:=Ms(159);
dbgrid2.Columns[4].title.Caption:=Ms(200);
dbgrid2.Columns[5].title.Caption:=Ms(202);
dbgrid2.Columns[6].title.Caption:=Ms(49);
end;



procedure TFrmAlbCop.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
CreaQuery;
end;



procedure TFrmAlbCop.DBGrid1DblClick(Sender: TObject);
begin
BtnOk.Click;
end;


end.
