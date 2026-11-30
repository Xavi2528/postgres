unit Presencia;

interface


uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Db, DBTables, Variants, ImgList, Grids,
  DBGrids;


type
  TFrmPresencia = class(TForm)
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
    btnMen: TSpeedButton;
    BtnMas: TSpeedButton;
    BtnCancel: TSpeedButton;
    Label11: TLabel;
    ImageList1: TImageList;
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
    gen24: TSpeedButton;
    gen28: TSpeedButton;
    gen27: TSpeedButton;
    gen26: TSpeedButton;
    gen25: TSpeedButton;
    gen32: TSpeedButton;
    gen31: TSpeedButton;
    gen30: TSpeedButton;
    gen29: TSpeedButton;
    gen33: TSpeedButton;
    gen34: TSpeedButton;
    gen35: TSpeedButton;
    gen36: TSpeedButton;
    gen37: TSpeedButton;
    gen38: TSpeedButton;
    gen39: TSpeedButton;
    gen40: TSpeedButton;
    gen44: TSpeedButton;
    gen43: TSpeedButton;
    gen42: TSpeedButton;
    gen41: TSpeedButton;
    procedure gen1Click(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnMasClick(Sender: TObject);
    procedure btnMenClick(Sender: TObject);
  private
    { Private declarations }
        CajAnt:String;
    procedure RellenaText(inicio:String);
    procedure Creaquery;
  public
    { Public declarations }
     num_pos,num_caj,nomCaj:string;
  end;

var
  FrmPresencia: TFrmPresencia;

implementation

uses idiomas, DataBases,General,Ucrear, PresEnt, DGenCen;

{$R *.DFM}


procedure TFrmPresencia.gen1Click(Sender: TObject);
begin
num_caj:=(Sender as TSpeedButton).hint;
num_pos:=copy( (Sender as TSpeedButton).name, pos('gen',(Sender as TSpeedButton).name)+3,2);
CajGen:= num_caj;

if tag=2 then       //ve del APCC seleccionar trab.
begin
nomCaj:= (Sender as TSpeedButton).caption;
close;
end
   else
   begin
        if (PideClave) then
        begin
        FrmPres.CajPres:=num_caj;
            if FrmPres.showModal=mrOk then
            close;
        end;
   end;
end;




procedure TFrmPresencia.FormActivate(Sender: TObject);
begin
CreaQuery;
end;


procedure TFrmPresencia.Creaquery;
begin
Bases.Querycli.close;
Bases.Querycli.sql.clear;
Bases.Querycli.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\TRABAJO.db"');
Bases.Querycli.sql.add('WHERE G_BAJA IS NULL');
Bases.QueryCli.sql.add('AND G_OB=True');

if tag=2 then       //ve del APCC seleccionar trab.
Bases.QueryCli.sql.add('AND G_ACT=True');

Bases.Querycli.sql.add('ORDER BY G_DES');
Bases.Querycli.open;
          if (tag=2) and not (Bases.Querycli.eof) then
          btnCancel.Visible:=False;
    RellenaText('');
end;


procedure TFrmPresencia.RellenaText(inicio:String);
var
boto:TspeedButton;
num:integer;
begin
{ Coloca los CAJEROS }
BtnMas.visible:=False;

      for num:=1 to 44 do
      begin
      boto := (FindComponent( ('gen'+inttostr(num) )) as TSpeedButton);
      boto.Glyph:=NIL;
      boto.hint:='';
      boto.Tag:=0;
      boto.caption:='';
      boto.visible:=True;
          if tag=2  then      //ve del APCC seleccionar trab.
          boto.visible:=False;
      end;
num:=1;
if inicio<>'' then      {1ª pantalla}
Bases.Querycli.Locate('G_COD',inicio,[])
else
inicio:=Bases.querycli.fieldbyname('G_COD').asstring;

   while  not (Bases.Querycli.eof) and (num<=44) do
   begin
   boto:= (FindComponent( ('gen'+inttostr(num) )) as TSpeedButton);
   boto.visible:=True;
   boto.caption:=Bases.Querycli.fieldbyname('G_DES').asstring;
   boto.hint:= Bases.Querycli.fieldbyname('G_COD').asString;

            if Bases.Querycli.fieldbyname('G_BMP').asString<>'' then
	    try
            boto.Glyph.LoadFromFile (Bases.Querycli.fieldbyname('G_BMP').asString);
	    except
            end;
                    {Pantalla PRESENCIA, Control Presencia ensenya els que han fitxat}
          if (Bases.Querycli.fieldbyname('G_ACT').asboolean=False) then
          try
          imageList1.getbitmap(0,boto.Glyph);
          boto.Tag:=-1;
          except
          end;

     Bases.Querycli.Next;
         INC(num);
  end;

      if not (Bases.Querycli.eof) then
      begin
      BtnMas.visible:=True;
      BtnMas.Hint:=Bases.Querycli.fieldbyname('G_COD').asString;
      BtnMen.Hint:=inicio;
      end;
end;




procedure TFrmPresencia.BtnCancelClick(Sender: TObject);
begin
close;
end;


procedure TFrmPresencia.FormCreate(Sender: TObject);
begin
btncancel.Caption:=Ms(7);
label11.Caption:=Ms(10);
 CajAnt:=CajGen;
end;



procedure TFrmPresencia.BtnMasClick(Sender: TObject);
begin
BtnMen.visible:=True;
RellenaText(btnMas.Hint);
end;



procedure TFrmPresencia.btnMenClick(Sender: TObject);
begin
RellenaText(btnMen.Hint);
         {se guarda 44 registros menos }
        Bases.querycli.Locate('G_COD',btnMen.Hint,[]);
        Bases.Querycli.MoveBy(-44);
        if Bases.QueryCli.Bof then
        bases.QueryCli.First;
      BtnMen.Hint:=Bases.Querycli.fieldbyname('G_COD').asString;
end;


end.

