unit SelProv;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, dbTables;

type
  TFrmSelProv = class(TForm)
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
    gen28: TSpeedButton;
    gen29: TSpeedButton;
    gen30: TSpeedButton;
    btnMas: TSpeedButton;
    btnMen: TSpeedButton;
    btnCancel: TSpeedButton;
    Label17: TLabel;
    procedure FormCreate(Sender: TObject);
    procedure gen1Click(Sender: TObject);
    procedure btnCancelClick(Sender: TObject);
    procedure btnMasClick(Sender: TObject);
    procedure btnMenClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
  private
    { Private declarations }
        procedure RellenaText(inicio:String);
  public
    { Public declarations }

  end;

var
  FrmSelProv: TFrmSelProv;

implementation

uses Idiomas,Utils,DmGeneral, DataBases;

{$R *.DFM}

procedure TFrmSelProv.FormCreate(Sender: TObject);
begin
label17.caption:=uppercase(Ms(284));
btncancel.caption:=uppercase(Ms(7));
end;


procedure TFrmSelProv.RellenaText(inicio:String);
var
boto:TspeedButton;
num:integer;
begin
BtnMas.visible:=False;

if inicio<>'' then      {1ª pantalla}
Bases.QueryCli.Locate('G_COD',inicio,[])
else
inicio:=Bases.QueryCli.fieldbyname('G_COD').asstring;

     for num:=1 to 30 do
     begin
     boto := (FindComponent( ('gen'+inttostr(num) )) as TSpeedButton);
     boto.caption:='';
     boto.hint:= '';
     BOTO.Font.Color:=Clblue;
     boto.visible:=False;
     end;
                num:=1;
     while not (Bases.QueryCli.eof) and (num<=30) do
     begin
     boto := (FindComponent( ('gen'+inttostr(num) )) as TSpeedButton);
     boto.caption:=Bases.QueryCli.fieldbyname('G_DES').asstring;
     boto.hint:= Bases.QueryCli.fieldbyname('G_COD').asString;

     boto.visible:=True;
              Bases.QueryCli.Next;
       INC(num);
     end;

      if not (Bases.QueryCli.eof) then
      begin
      BtnMas.visible:=True;
      BtnMas.Hint:=Bases.QueryCli.fieldbyname('G_COD').asString;
      BtnMen.Hint:=inicio;
      end;
end;


procedure TFrmSelProv.gen1Click(Sender: TObject);
begin
if tag=0 then
TacProv:=(Sender as TSpeedButton).Hint
else
panel2.caption:= (Sender as TSpeedButton).Hint;
close;
end;


procedure TFrmSelProv.btnCancelClick(Sender: TObject);
begin
close;
end;


procedure TFrmSelProv.btnMasClick(Sender: TObject);
begin
BtnMen.visible:=True;
RellenaText(btnMas.Hint);
end;


procedure TFrmSelProv.btnMenClick(Sender: TObject);
begin
RellenaText(btnMen.Hint);
         {se guarda 30 registros menos }
     Bases.QueryCli.Locate('G_COD',btnMen.Hint,[]);
     Bases.QueryCli.MoveBy(-30);
        if Bases.QueryCli.Bof then
        Bases.QueryCli.First;
   BtnMen.Hint:=Bases.QueryCli.fieldbyname('G_COD').asString;
end;


procedure TFrmSelProv.FormActivate(Sender: TObject);
begin
   Bases.ALBTMP.close;
   Bases.ALBTMP.EmptyTable;
   Bases.ALBTMP.Open;

 Bases.queryCli.close;
 Bases.queryCli.sql.clear;

case tag of
 0:               //PROVEEDOR
 Bases.QueryCli.sql.add('SELECT * FROM PROVEED WHERE G_OB=True ORDER BY G_DES');

 1:begin         //FABRICANT
 Bases.QueryCli.sql.add('SELECT DISTINCT ART_POB AS G_COD,G_DES FROM ARTPROV,PROVEED WHERE ART_OB=True');
 Bases.QueryCli.sql.add('AND (ART_PROV= '''+TacProv+''')');
 Bases.QueryCli.sql.add('AND ART_POB=G_COD ORDER BY G_DES');
 label17.caption:=uppercase(Ms(171));
 end;

  2: begin       //FORMULA
     Bases.QueryCli.sql.add('SELECT DISTINCT ART_BLC FROM ARTICLES WHERE ART_fab=True');
     Bases.QueryCli.open;
         while not (Bases.QueryCli.eof) do
         begin
          if Bases.QueryCli.fieldbyname('ART_blc').asstring <>'' then
          begin
              if Dgeneral.FORCAB.locate('FOR_cod',Bases.QueryCli.fieldbyname('ART_blc').asstring,[]) then
              begin
              Bases.ALBTMP.append;
              Bases.ALBTMP.fieldbyname('LIN_ART').asstring:=Bases.QueryCli.fieldbyname('ART_BLC').asstring;
              Bases.ALBTMP.fieldbyname('LIN_DES').asstring:=Dgeneral.FORCAB.fieldbyname('FOR_DES').asstring;
              Bases.ALBTMP.post;
              end;
          end;
             Bases.QueryCli.next;
         end;

             Bases.queryCli.close;
             Bases.queryCli.sql.clear;
             Bases.QueryCli.sql.add('SELECT LIN_ART AS G_COD,LIN_DES AS G_DES');
             Bases.Querycli.sql.add('FROM "'+Bases.ALBTMP.Tablename+'"'+' ORDER BY G_DES');
                  label17.caption:='';
     end;
end;
     Bases.QueryCli.open;
     RellenaText('');
end;




end.
