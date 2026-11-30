unit TexSel;

interface


uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, dbTables, Variants, DB;

type
  TFrmTexSel = class(TForm)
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
    gen36: TSpeedButton;
    gen35: TSpeedButton;
    gen34: TSpeedButton;
    gen33: TSpeedButton;
    gen32: TSpeedButton;
    gen31: TSpeedButton;
    btnMas: TSpeedButton;
    btnMen: TSpeedButton;
    btnCancel: TSpeedButton;
    gen40: TSpeedButton;
    gen39: TSpeedButton;
    gen38: TSpeedButton;
    gen37: TSpeedButton;
    DataText: TDataSource;
    GTEXT: TTable;
    procedure gen1Click(Sender: TObject);
    procedure btnCancelClick(Sender: TObject);
    procedure btnMasClick(Sender: TObject);
    procedure btnMenClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
       	 num_pos:string;
        procedure RellenaText(inicio:String);
  public
    { Public declarations }
  end;

var
  FrmTexSel: TFrmTexSel;

implementation

uses Idiomas,Utils, DmGeneral, Textes;

{$R *.DFM}

procedure TFrmTexSel.RellenaText(inicio:String);
var
boto:TspeedButton;
num:integer;
begin
BtnMas.visible:=False;
BtnCancel.Hint:=inicio;

if inicio='1' then      {1ª pantalla}
BtnMen.visible:=False;

  for num:=1 to 40 do
       begin
   	 boto := (FindComponent( ('gen'+inttostr(num) )) as TSpeedButton);
         boto.Glyph:=NIL;
         boto.hint:='';
         boto.caption:='';
      end;
num:=0;

if GText.Locate('G_PANT',inicio,[]) then
   while (GText.fieldbyname('G_PANT').asString=inicio) and not (GText.eof)  do
   begin
   boto := (FindComponent( ('gen'+GText.fieldbyname('G_POS').asstring)) as TSpeedButton);
   boto.caption:=GText.fieldbyname('G_DES').asstring;
   boto.hint:= GText.fieldbyname('G_COD').asString;
   boto.visible:=True;
             if GText.fieldbyname('G_BMP').asString<> '' then
             begin
                 try
	         boto.Glyph.LoadFromFile (GText.fieldbyname('G_BMP').asString);
	         except
                 end;
             end
             else
             boto.caption:=copy(GText.fieldbyname('G_DES').asstring,1,14)+#13+
              copy(GText.fieldbyname('G_DES').asstring,15,11);

      INC(num);
      GText.Next;
    end;
                       { COMPRUEBA SI TIENE MAS PANTALLAS    }
     if num>0 then
     begin
         If (GText.fieldbyname('G_PANT').asinteger>1) and not(GText.Eof) then
         begin
          BtnMas.visible:=True;
          BtnMas.hint:= GText.fieldbyname('G_PANT').asString;
         end
         else
         begin  { SI ESTAN LOS 11 ENSEÑA LA FLECHA   }
             if (num=40) then
              begin
              BtnMas.visible:=True;
              BtnMas.hint:= inttostr(GText.fieldbyname('G_PANT').asInteger+1);
             end;
         end;
     end;

end;



procedure TFrmTexSel.gen1Click(Sender: TObject);
begin
num_pos:=copy( (Sender as TSpeedButton).name, pos('gen',(Sender as TSpeedButton).name)+3,2);

   FrmText:=TFrmText.create(self);  //Manteniment
   FrmText.Edit1.Text:=(Sender as TSpeedButton).Hint;
   FrmText.LabelP.caption:= BtnCancel.Hint;        {pantalla}
   FrmText.LabelPos.caption:=num_pos;

        with FrmText do
       	try
        showmodal;
       	finally
        free;
        end;
RellenaText(BtnCancel.Hint);  {Ensenya els Canvis}
end;




procedure TFrmTexSel.btnCancelClick(Sender: TObject);
begin
close;
end;



procedure TFrmTexSel.btnMasClick(Sender: TObject);
begin
BtnMen.visible:=True;
RellenaText(btnMas.Hint);
end;


procedure TFrmTexSel.btnMenClick(Sender: TObject);
begin
RellenaText(inttostr(strtoint(btnCancel.Hint)-1));
end;


procedure TFrmTexSel.FormActivate(Sender: TObject);
begin
caption:=Ms(521);
RellenaText('1');
end;


procedure TFrmTexSel.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;
end;


procedure TFrmTexSel.FormClose(Sender: TObject; var Action: TCloseAction);
begin
GTEXT.close;
 Action:=cafree;
end;



procedure TFrmTexSel.FormCreate(Sender: TObject);
begin
GTEXT.Open;
end;

end.
