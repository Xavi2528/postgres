unit TrabSel;

interface


uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Db, DBTables, Variants, ImgList;


type
  TFrmTrabSel = class(TForm)
    Panel2: TPanel;
    gen1: TSpeedButton;
    gen2: TSpeedButton;
    gen3: TSpeedButton;
    gen4: TSpeedButton;
    gen7: TSpeedButton;
    gen5: TSpeedButton;
    gen6: TSpeedButton;
    gen8: TSpeedButton;
    gen9: TSpeedButton;
    gen10: TSpeedButton;
    gen11: TSpeedButton;
    BtnCancel: TSpeedButton;
    Label11: TLabel;
    gen12: TSpeedButton;
    gen14: TSpeedButton;
    gen13: TSpeedButton;
    gen15: TSpeedButton;
    gen20: TSpeedButton;
    gen19: TSpeedButton;
    gen18: TSpeedButton;
    gen17: TSpeedButton;
    gen16: TSpeedButton;
    gen21: TSpeedButton;
    gen22: TSpeedButton;
    gen23: TSpeedButton;
    procedure gen1Click(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
        CajAnt:String;
    procedure RellenaText(inicio:String);
  public
    { Public declarations }
    num_caj:string;
  end;

var
  FrmTrabSel: TFrmTrabSel;

implementation

uses Utils, Idiomas, DmGeneral, DataBases, General;


{$R *.DFM}


procedure TFrmTrabSel.gen1Click(Sender: TObject);
begin
num_caj:=(Sender as TSpeedButton).hint;
CajGen:= num_caj;
close;
end;


procedure TFrmTrabSel.FormActivate(Sender: TObject);
begin
Bases.queryCli.close;               //de obrador
Bases.queryCli.sql.clear;
Bases.QueryCli.sql.add('SELECT * FROM PROVEED WHERE G_OB=True AND G_TRAB=True ORDER BY G_DES');
Bases.QueryCli.open;

RellenaText(Btncancel.Hint);
end;


procedure TFrmTrabSel.RellenaText(inicio:String);
var
boto:TspeedButton;
num:integer;
begin
{ Coloca los CAJEROS }
    num:=1;
    Bases.queryCli.first;
while not (Bases.queryCli.eof) do
begin                                            //presencia = True
   if (Bases.queryCli.fieldbyname('G_ACT').asboolean=False) then
   begin
   boto := (FindComponent( ('gen'+inttostr(num) )) as TSpeedButton);
   boto.visible:=True;
   boto.caption:=Bases.queryCli.fieldbyname('G_DES').asstring;
   boto.hint:= Bases.queryCli.fieldbyname('G_COD').asString;

            if Bases.queryCli.fieldbyname('G_BMP').asString<> '' then
	    try
            boto.Glyph.LoadFromFile (Bases.queryCli.fieldbyname('G_BMP').asString);
	    except
            end;
    INC(num);
    end;
Bases.queryCli.Next;
end;


end;




procedure TFrmTrabSel.BtnCancelClick(Sender: TObject);
begin
 CajGen:=CajAnt;
close;
end;


procedure TFrmTrabSel.FormCreate(Sender: TObject);
begin
btncancel.Caption:=Ms(7);
label11.Caption:=Ms(10);
 CajAnt:=CajGen;
end;



end.
