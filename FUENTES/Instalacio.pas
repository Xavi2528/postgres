unit Instalacio;

interface

uses Windows, Messages, SysUtils, Classes, Graphics, Forms, Controls, StdCtrls,
  Buttons, ExtCtrls, Mask, DBCtrls,Dialogs, Editdate;


type
  TFrmInstalar = class(TForm)
    Bevel1: TBevel;
    Panel1: TPanel;
    DBEdit3: TDBEdit;
    Label2: TLabel;
    Label1: TLabel;
    Edit1: TEdit;
    Label3: TLabel;
    DBEdit2: TDBEdit;
    Label4: TLabel;
    Label5: TLabel;
    btnActiva: TSpeedButton;
    btnSalir: TSpeedButton;
    btnok: TSpeedButton;
    btnclave: TSpeedButton;
    Panel2: TPanel;
    EditDate1: TEditDate;
    Label6: TLabel;
    procedure btnSalirClick(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure BtnOkClick(Sender: TObject);
    procedure btnclaveClick(Sender: TObject);
    procedure btnActivaClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmInstalar: TFrmInstalar;

implementation

uses DataBases,General, Utils, Idiomas;

{$R *.DFM}


procedure TFrmInstalar.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmInstalar.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
btnSalirClick(sender);
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
end;


procedure TFrmInstalar.FormCreate(Sender: TObject);
begin
 Randomize;
label3.caption:=inttostr( Random (80000));
end;


procedure TFrmInstalar.BtnOkClick(Sender: TObject);
begin
DBedit3.text:=Encript(DBedit3.text,'silvia');
Bases.Code.Post;

if editdate1.text<>'' then
begin
Bases.Monitor.Edit;
Bases.Monitor.fieldbyname('M_NU').asstring:=editdate1.text;
Bases.Monitor.Post;
end;
        if not Bases.ComprovarCodi then
        begin
	Bases.Code.Edit;
	Bases.Code.fieldbyname('EM_COD').asstring:='';
	Bases.Code.Post;
        Missatge('Código Incorrecto', 'Atención',Application, mb_ok+mb_iconHand);
        end;
close;
end;



procedure TFrmInstalar.btnclaveClick(Sender: TObject);
var
num_seg:real;
begin
try
num_seg:=strtofloat(label3.caption);
num_seg:=(num_seg+5)/12;
num_seg:=round(num_seg);

    if (num_seg=strtofloat(Edit1.text)) or (Edit1.Text='25280704') then
    begin
    panel1.visible:=True;
    dbedit2.setfocus;
    end
    else
    close;

except
close;
end;
Bases.Code.fieldbyname('EM_COD').asstring:='';
end;


procedure TFrmInstalar.btnActivaClick(Sender: TObject);
begin
try
with Bases.Code do
begin             { graba numero contador encriptado }
First;
Edit;
Fieldbyname('Em_con').asString:=Encript('1',CLave);
Post;
end;
         Bases.Monitor.Edit;
	 Bases.Monitor.Fieldbyname('M_CO').asString:=Encript('1',CLave);
              if editdate1.text<>'' then
              Bases.Monitor.fieldbyname('M_NU').asstring:=editdate1.text;
         Bases.Monitor.Post;
except
end;
showmessage('Esta Demo quedará Activada al salir del Programa');
close;
end;


procedure TFrmInstalar.FormActivate(Sender: TObject);
begin
Bases.Code.Edit;
Bases.Monitor.First;
editdate1.text:=Bases.Monitor.fieldbyname('M_NU').asstring;
end;

procedure TFrmInstalar.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=116) then
 begin
 Panel2.visible:=not(Panel2.visible);
        if panel2.Visible then
        EditDate1.SetFocus;
 end;       
end;


end.
