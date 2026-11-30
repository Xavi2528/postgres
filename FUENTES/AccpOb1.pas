unit AccpOb1;

interface


uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Db, DBTables, Variants,
  DBGrids, Grids, ComCtrls, MPlayer, Keyboard, DBCtrls, Mask, Dbnum;



type
  TFrmApcOb1 = class(TForm)
    Panel1: TPanel;
    Panel6: TPanel;
    Editor: TRichEdit;
    BtnSalir: TSpeedButton;
    Labelm: TLabel;
    Label11: TLabel;
    Label2: TLabel;
    Keyboard1: TKeyboard;
    BtnOK: TSpeedButton;
    Panel2: TPanel;
    Label4: TLabel;
    DBNum1: TDBNum;
    Checkdia: TDBRadioGroup;
    DBEdit3: TDBEdit;
    procedure FormActivate(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnOKClick(Sender: TObject);
    procedure BtnSalirClick(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
   num_Mtip:Integer;
  end;

var
  FrmApcOb1: TFrmApcOb1;

implementation

uses Idiomas,Utils,Databases, DGenCen, Ucrear, DmGeneral, Presencia;

{$R *.DFM}



procedure TFrmApcOb1.FormActivate(Sender: TObject);
begin
DgeneraC.APC3.Locate('G_DOC', labelm.Caption,[]);
DgeneraC.APC3.edit;
   label11.caption:= DgeneraC.APC3.fieldbyname('G_DES').asString;
try
Dgeneral.APC1.Locate('G_COD',DgeneraC.APC3.fieldbyname('G_COD').asString,[]);
Editor.Lines.LoadFromFile(Unitat+'\FACWIN\TEXTO\'+Dgeneral.APC1.fieldbyname('g_tex').Asstring);
except
end;
   Dgeneral.CONFAPC.Locate('G_COD',DgeneraC.APC3.fieldbyname('G_COD').asString,[]);
    if Dgeneral.CONFAPC.fieldbyname('G_TEM').asString='S' then
    begin
    panel2.Visible:=True;
    Dbnum1.SetFocus;
    end;
end;



procedure TFrmApcOb1.FormCreate(Sender: TObject);
begin
BtnSalir.Caption:=Uppercase(Ms(287));
checkdia.Caption:=Ms(628);
label2.Caption:=Ms(173);
end;

 
procedure TFrmApcOb1.BtnOKClick(Sender: TObject);
var
nom:string;
begin
if (checkdia.ItemIndex=-1) then
begin
Missatge(Ms(628)+#13+' SELECCIONA SI o NO',Ms(105), Application, mb_ok+mb_iconExclamation);
exit;
end;
// PIDE TRABAJADOR
FrmPresencia:=TFrmPresencia.create(self);
   with FrmPresencia do
   try
   FrmPresencia.tag:=2;
   showmodal;
   finally
   nom:=nomCaj;
   free;
   end;

DgeneraC.APC3.fieldbyname('G_FEC').asString:=datetostr(date);
DgeneraC.APC3.fieldbyname('G_CAJ').asstring:=CajGen;
DgeneraC.APC3.fieldbyname('G_NOMJ').asstring:=nom;
DgeneraC.APC3.fieldbyname('G_HOR').asstring:=timetostr(time);
DgeneraC.APC3.Post;
close;
end;


procedure TFrmApcOb1.BtnSalirClick(Sender: TObject);
begin
DgeneraC.APC3.cancel;
close;
end;


end.
