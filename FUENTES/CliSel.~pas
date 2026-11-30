unit CliSel;

interface


uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, dbTables, Keyboard, ImgList, Variants;

type
  TFrmCliSel = class(TForm)
    BtnSalir: TBitBtn;
    Btnaceptar: TSpeedButton;
    Panel2: TPanel;
    gen1: TSpeedButton;
    gen2: TSpeedButton;
    gen3: TSpeedButton;
    gen4: TSpeedButton;
    gen5: TSpeedButton;
    gen6: TSpeedButton;
    gen7: TSpeedButton;
    gen8: TSpeedButton;
    gen9: TSpeedButton;
    gen10: TSpeedButton;
    gen11: TSpeedButton;
    gen12: TSpeedButton;
    Labelm: TLabel;
    gen13: TSpeedButton;
    gen14: TSpeedButton;
    gen15: TSpeedButton;
    gen16: TSpeedButton;
    gen17: TSpeedButton;
    gen18: TSpeedButton;
    gen24: TSpeedButton;
    gen23: TSpeedButton;
    gen22: TSpeedButton;
    gen21: TSpeedButton;
    gen20: TSpeedButton;
    gen19: TSpeedButton;
    gen25: TSpeedButton;
    gen26: TSpeedButton;
    gen27: TSpeedButton;
    btnMas: TSpeedButton;
    btnMen: TSpeedButton;
    btnCancel: TSpeedButton;
    btntot: TSpeedButton;
    Panel1: TPanel;
    Btnl1: TSpeedButton;
    Btnl2: TSpeedButton;
    Btnl3: TSpeedButton;
    Btnl4: TSpeedButton;
    Btnl5: TSpeedButton;
    Btnl6: TSpeedButton;
    Btnl7: TSpeedButton;
    Btnl8: TSpeedButton;
    Btnl9: TSpeedButton;
    Btnl10: TSpeedButton;
    Btnl11: TSpeedButton;
    Btnl12: TSpeedButton;
    Btnl13: TSpeedButton;
    Btnl14: TSpeedButton;
    Btnl15: TSpeedButton;
    Btnl16: TSpeedButton;
    Btnl17: TSpeedButton;
    Btnl18: TSpeedButton;
    Btnl19: TSpeedButton;
    Btnl20: TSpeedButton;
    Btnl21: TSpeedButton;
    Btnl22: TSpeedButton;
    Btnl23: TSpeedButton;
    Btnl24: TSpeedButton;
    Btnl25: TSpeedButton;
    Btnl26: TSpeedButton;
    BtnBusca: TSpeedButton;
    gen30: TSpeedButton;
    gen29: TSpeedButton;
    gen28: TSpeedButton;
    procedure FormCreate(Sender: TObject);
    procedure gen1Click(Sender: TObject);
    procedure btnCancelClick(Sender: TObject);
    procedure btnMasClick(Sender: TObject);
    procedure btnMenClick(Sender: TObject);
    procedure BtnSel1Click(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure btnaceptarClick(Sender: TObject);
    procedure BtnBuscaClick(Sender: TObject);
  private
    { Private declarations }
        camp:string;
        procedure RellenaText(inicio:String);
  public
    { Public declarations }
  end;

var
  FrmCliSel: TFrmCliSel;

implementation

uses Utils, DataBases,idiomas, DmGeneral;

{$R *.DFM}

procedure TFrmCliSel.FormCreate(Sender: TObject);
begin
btnCancel.caption:=Ms(7);
end;



procedure TFrmCliSel.RellenaText(inicio:String);
var
boto:TspeedButton;
num:integer;
begin
BtnMas.visible:=False;

if inicio<>'' then      {1ª pantalla}
Bases.querycli.Locate(camp,inicio,[])
else
inicio:=Bases.querycli.fieldbyname(camp).asstring;

     for num:=1 to 30 do
     begin
     boto := (FindComponent( ('gen'+inttostr(num) )) as TSpeedButton);
     boto.caption:='';
     boto.hint:= '';
      boto.font.Style:=[Fsbold];
     boto.visible:=False;
     boto.Glyph:=nil;
     end;

num:=1;
     while  not (Bases.Querycli.eof) and (num<=30) do
     begin
     boto := (FindComponent( ('gen'+inttostr(num) )) as TSpeedButton);

     boto.caption:=bases.querycli.fieldbyname('CLI_RAZ').asstring;
     boto.hint:= Bases.Querycli.fieldbyname(Camp).asString;
     boto.visible:=True;

           Bases.Querycli.Next;
           inc(num);
     end;

      if not (Bases.Querycli.eof) then
      begin
      BtnMas.visible:=True;
      BtnMas.Hint:=Bases.Querycli.fieldbyname(camp).asString;
      BtnMen.Hint:=inicio;
      end;
end;



procedure TFrmCliSel.gen1Click(Sender: TObject);
begin
TacProv:=(Sender as TSpeedButton).Hint;
       close;
end;



procedure TFrmCliSel.btnCancelClick(Sender: TObject);
begin
close;
end;


procedure TFrmCliSel.btnMasClick(Sender: TObject);
begin
BtnMen.visible:=True;
RellenaText(btnMas.Hint);
end;




procedure TFrmCliSel.btnMenClick(Sender: TObject);
begin
RellenaText(btnMen.Hint);
         {se guarda 30 registros menos }
        Bases.querycli.Locate(camp,btnMen.Hint,[]);
        Bases.Querycli.MoveBy(-30);
        if Bases.QueryCli.Bof then
        bases.QueryCli.First;
      BtnMen.Hint:=Bases.Querycli.fieldbyname(camp).asString;

end;



procedure TFrmCliSel.BtnSel1Click(Sender: TObject);
var
letra:string;
begin
camp:='CLI_COD';
letra:=copy((Sender as TSpeedButton).caption,1,1);

Bases.Querycli.close;
Bases.Querycli.sql.clear;

bases.Querycli.sql.add('SELECT CLI_COD,CLI_RAZ FROM  CLIENTS WHERE CLI_BAJ IS NULL AND CLI_OB=True');
  if (Sender as TSpeedButton).Tag<>2 then
  Bases.Querycli.sql.add('AND SUBSTRING (CLI_RAZ FROM 1 FOR 1)="'+letra+'"');
Bases.Querycli.sql.add('ORDER BY CLI_RAZ');
Bases.Querycli.open;

panel1.visible:=False;
RellenaText('');
end;



procedure TFrmCliSel.FormActivate(Sender: TObject);
begin
Btntot.Click;
end;


procedure TFrmCliSel.btnaceptarClick(Sender: TObject);
begin
//clieNom:=Edit1.Text;
close;
end;


procedure TFrmCliSel.BtnBuscaClick(Sender: TObject);
begin
Panel1.Visible:=True;
end;


end.
