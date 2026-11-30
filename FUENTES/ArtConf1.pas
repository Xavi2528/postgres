unit ArtConf1;

interface

uses
  Windows, Forms, Dialogs, ExtDlgs, StdCtrls, DBCtrls, Mask, ExtCtrls,
  Keyboard, Buttons, Controls, Classes, DBTables, Messages, SysUtils,
  Qgraphics, DB;

type
  TFrmConf1 = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Edit1: TEdit;
    BtnGraba: TSpeedButton;
    Imagen1: TOpenPictureDialog;
    Panel4: TPanel;
    Image2: TImage;
    ColorDialog1: TColorDialog;
    Panel1: TPanel;
    SpeedButton3: TSpeedButton;
    Label3: TLabel;
    Label5: TLabel;
    SpeedButton4: TSpeedButton;
    Label4: TLabel;
    BtnAnular: TSpeedButton;
    Label8: TLabel;
    DBEdit2: TDBEdit;
    DBEdit3: TDBEdit;
    DBEdit4: TDBEdit;
    DBEdit9: TDBEdit;
    DBNeg: TDBCheckBox;
    DBFLAT: TDBCheckBox;
    DBEdit1: TDBEdit;
    Panel5: TPanel;
    Label2: TLabel;
    CMenu: TCheckBox;
    DBEdit7: TDBEdit;
    Panel3: TPanel;
    Label7: TLabel;
    SpeedButton2: TSpeedButton;
    Label6: TLabel;
    DBEdit5: TDBEdit;
    DBEdit12: TDBEdit;
    DBTar: TDBLookupComboBox;
    DBEdit6: TDBEdit;
    Label9: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure BtnGrabaClick(Sender: TObject);
    procedure btnImagenClick(Sender: TObject);
    procedure BtncolorClick(Sender: TObject);
    procedure DBE6KeyPress(Sender: TObject; var Key: Char);
    procedure BtnAnularClick(Sender: TObject);
    procedure DBTarKeyPress(Sender: TObject; var Key: Char);
    procedure FormActivate(Sender: TObject);
  private
    { Private declarations }
    Taula:TTable;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
  FrmConf1: TFrmConf1;
  lock:boolean;	{ var. que hem diu si El client està bloquejat }


  
implementation

{$R *.DFM}

uses DataBases,Idiomas,Utils, DmGeneral, DGenCen,Variants;


procedure TFrmConf1.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
end;



procedure TFrmConf1.Grabar;
begin
    if  not(lock)  then
    begin                                   //submenú
         if (copy(Edit1.text,1,1)<>'C') and (Cmenu.Checked)
            and (Taula.FieldByName('TPV_PAN').asstring='')  then
         begin
               // Comproba que no existeixi ja un submenú igual per no duplicar
            Bases.Query3.close;
            Bases.Query3.sql.clear;
            Bases.Query3.sql.add('SELECT TPV_DES FROM '+ '"'+unitat+'\FACWIN\'+emp_act+'\'+Taula.TableName+'"');
            Bases.Query3.sql.add('WHERE (TPV_PAN='''+Edit1.Text+''')');
            Bases.Query3.open;

               if Bases.Query3.eof then
               Taula.fieldbyname('TPV_PAN').asstring:=Edit1.Text
               else
               missatge(edit1.text+' Submenú '+Ms(331)+' '+ Bases.Query3.fieldbyname('TPV_DES').asString,Ms(105),application,mb_ok +mb_iconHand);
         end;

      if DBTar.KeyValue=-1 then
      Taula.FieldByName('TPV_TAR').asstring:='';

      Taula.Post;
      Taula.refresh;
   end
   else
   Taula.cancel;
close;
end;


procedure TFrmConf1.FormCreate(Sender: TObject);
begin
Label1.Caption := Ms(0);
Label4.Caption := Ms(34);
Dbflat.caption:=Ms(540);
Dbneg.caption:=Ms(541);
Label6.Caption := Ms(34);
Label7.Caption := Ms(346);
Label5.Caption := Ms(346);
end;



procedure TFrmConf1.BtnGrabaClick(Sender: TObject);
begin
grabar;
end;



procedure TFrmConf1.btnImagenClick(Sender: TObject);
begin
   if Imagen1.execute then
   begin
   Image2.Picture.LoadFromFile (imagen1.filename);
   if UPPERCASE(Taula.Name)='GVENTA' then
   Taula.fieldbyname('G_bmp').Asstring:=imagen1.filename
   else
   Taula.fieldbyname('tpv_bmp').Asstring:=imagen1.filename;
   end;
end;



procedure TFrmConf1.BtncolorClick(Sender: TObject);
begin
if colorDialog1.execute then
begin
DBedit9.Color:=colorDialog1.Color;
dbedit9.text:=ColorToString(colorDialog1.Color);
end;
end;



procedure TFrmConf1.DBE6KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['1'..'9', #8]) then
key:=#0;
end;



procedure TFrmConf1.BtnAnularClick(Sender: TObject);
var
tipo:string;
begin
tipo:='A';
   if missatge(dbedit2.text+' '+dbedit3.text+', '+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
   begin
        if (Taula.fieldbyname('TPV_PAN').asstring<>'')        //borrar submenú
           and (Taula.Locate('TPV_TIP'+';'+'TPV_CAI',Vararrayof([Tipo,Taula.fieldbyname('TPV_PAN').asstring]),[])) then
        Missatge(Ms(623),Ms(105),Application,mb_ok+mb_iconstop)
        else
        Taula.delete;

   Taula.refresh;
   close;
   end;
end;




procedure TFrmConf1.DBTarKeyPress(Sender: TObject; var Key: Char);
begin
if ord(key)=32 then
DBTar.KeyValue:=-1;
 key:=#0;
end;

procedure TFrmConf1.FormActivate(Sender: TObject);
begin
lock:=False;
Panel3.visible:=False;

if copy(Edit1.text,1,1)='C' then
begin
Panel3.visible:=True;
Taula:=DGeneraL.GVENTA;          //Articles
        try
        Image2.Picture.LoadFromFile (dbedit12.Text);
        except
        end;
    try
    Taula.edit;
    except
    Missatge(Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
    lock:=True;
    end;
DBedit5.SetFocus;
end
else
begin
Taula:=DGeneraL.TpvConf;          //Articles

        try
        Taula.edit;
        except
        Missatge(Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
        lock:=True;
        end;
       cmenu.Checked:=False;
         if Taula.FieldByName('TPV_PAN').asstring<>'' then
         begin
         cmenu.Checked:=True;
         panel5.Visible:=False;
         end;
  try
  Image2.Picture.LoadFromFile (dbedit1.Text);
  except
  end;
end;
end;



end.
