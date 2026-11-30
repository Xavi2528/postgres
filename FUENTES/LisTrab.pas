unit LisTrab;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, Mask, ExtCtrls, ComCtrls, DBCtrls, Printers;

type
  TFrmLisTrab = class(TForm)
    Panel7: TPanel;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPant: TSpeedButton;
    Panel1: TPanel;
    Calta: TCheckBox;
    Cbaja: TCheckBox;
    CheckBox1: TCheckBox;
    CheckPor: TRadioGroup;
    CheckOb: TCheckBox;
    CheckOf: TCheckBox;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure SalirClick(Sender: TObject);
    procedure BtnPantClick(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
  private
    { Private declarations }
    procedure ExecQuery(imp:bool);
  public
    { Public declarations }
  end;

var
  FrmLisTrab: TFrmLisTrab;

implementation

uses idiomas,Utils,DmGeneral, DataBases,RepTrab;

{$R *.DFM}


procedure TFrmLisTrab.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
  if (key = #27) then
  close;
end;


procedure TFrmLisTrab.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do        //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

Cbaja.Caption:=Ms(498);
checkPor.items.Add(Ms(135));
checkPor.items.Add(Ms(136));
checkPor.itemindex:=0;
end;


procedure TFrmLisTrab.ExecQuery(imp:bool);
var
aQRepTrab:TQRepTrab;
begin
Bases.Query3.close;
Bases.Query3.sql.clear;

if CheckBox1.visible then
begin
Bases.Query3.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\TRABAJO.db"');
Bases.Query3.sql.add('WHERE G_COD=G_COD');

 if (Calta.Checked) and (Cbaja.Checked) then
 else
     begin
     if (Calta.Checked) then
     Bases.Query3.sql.add('AND G_BAJA IS NULL');

     if (Cbaja.Checked) then
     Bases.Query3.sql.add('AND not G_BAJA IS NULL');
     end;

if CheckBox1.Checked then
Bases.Query3.sql.add('AND G_TPV=True');

if CheckOf.Checked then
Bases.Query3.sql.add('AND G_OFI=True');

if CheckOb.Checked then
Bases.Query3.sql.add('AND G_OB=True');

        if Checkpor.ItemIndex=0 then
        Bases.Query3.sql.add('ORDER BY G_COD')
        else
        Bases.Query3.sql.add('ORDER BY G_DES');
end
else       //Clients TPV
begin
Bases.Query3.sql.add('SELECT CLI_COD as G_COD,CLI_NOM as G_DES,CLI_DOM as G_DOM, CLI_TE1 as G_TE1,CLI_FECB as G_BAJA FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\CLITPV.db"');
Bases.Query3.sql.add('WHERE CLI_TIE='+'"'+tie_Act+'"');

 if (Calta.Checked) and (Cbaja.Checked) then
 else
     begin
     if (Calta.Checked) then
     Bases.Query3.sql.add('AND CLI_FECB IS NULL');

     if (Cbaja.Checked) then
     Bases.Query3.sql.add('AND not CLI_FECB IS NULL');
     end;

    if Checkpor.ItemIndex=0 then
    Bases.Query3.sql.add('ORDER BY CLI_COD')
    else
    Bases.Query3.sql.add('ORDER BY CLI_NOM');
end;

 Bases.Query3.open;

aQRepTrab:=TQRepTrab.Create(nil);
aQRepTrab.PrinterSettings.PrinterIndex:=ImpLis;
aQRepTrab.Qrlabel1.Caption:=caption;
aQRepTrab.QRLabel4.caption:=ms(2);
aQRepTrab.QRLabel7.caption:=ms(37);
aQRepTrab.QRLabel5.caption:=ms(498);

if not CheckBox1.visible then     //clients TPV
aQRepTrab.QRExpr3.enabled:=False;

                if imp then
                begin
                aQRepTrab.Print;
                aQRepTrab.free;
                end
                else
                begin
                aQRepTrab.Preview; //per Pantalla
                aQRepTrab.free;
                application.ProcessMessages;
                end;
end;


procedure TFrmLisTrab.SalirClick(Sender: TObject);
begin
close;
end;

procedure TFrmLisTrab.BtnPantClick(Sender: TObject);
begin
ExecQuery(False);
end;

procedure TFrmLisTrab.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;



procedure TFrmLisTrab.FormActivate(Sender: TObject);
begin
Caption:=MS(170);
if CheckBox1.visible then
Caption:=MS(282)+Ms(10);
end;


end.
