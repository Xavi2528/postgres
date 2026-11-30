unit Ped2En;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  DBCtrls, StdCtrls, Mask, ExtCtrls, Keyboard, Buttons, Grids, DBGrids, DB,
  DBTables, EditGrid, Editdate, Variants;

type
  TFrmPedEn = class(TForm)
    Panel2: TPanel;
    Label24: TLabel;
    Panel1: TPanel;
    Label1: TLabel;
    DBEdit3: TDBEdit;
    Keyboard1: TKeyboard;
    Edit1E: TEdit;
    Edit2e: TEdit;
    Panel3: TPanel;
    DBRep: TDBLookupComboBox;
    DBveh: TDBLookupComboBox;
    DBRut: TDBLookupComboBox;
    Label3: TLabel;
    Label8: TLabel;
    Label10: TLabel;
    DBEdit1: TDBEdit;
    DBEdit8: TDBEdit;
    DBEdit2: TDBEdit;
    BtnSalir: TSpeedButton;
    Panel4: TPanel;
    Btnok: TSpeedButton;
    Panel5: TPanel;
    EditDate1: TEditDate;
    Label2: TLabel;
    Edit1: TEdit;
    Label4: TLabel;
    Edit2: TEdit;
    Label5: TLabel;
    BtnM: TSpeedButton;
    Edit3: TEdit;
    Label6: TLabel;
    Label7: TLabel;
    Cviaje: TComboBox;
    Label9: TLabel;
    BtnAnular: TSpeedButton;
    BtnPMen: TSpeedButton;
    BtnPMas: TSpeedButton;
    Label11: TLabel;
    Panel6: TPanel;
    Label12: TLabel;
    Label13: TLabel;
    DBEdit4: TDBEdit;
    Edit4E: TEdit;
    Edit5e: TEdit;
    CTrans: TComboBox;
    DBGrid1: TDBGrid;
    procedure FormActivate(Sender: TObject);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnokClick(Sender: TObject);
    procedure BtnMClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure BtnPMenClick(Sender: TObject);
    procedure BtnPMasClick(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
    displaya:Boolean;
    canti:real;
  end;

var
  FrmPedEn: TFrmPedEn;

implementation

uses idiomas,Utils,DmCompra, DataBases;

{$R *.DFM}


procedure TFrmPedEn.FormActivate(Sender: TObject);
begin
Label6.caption:=Ms(620);
Label2.caption:=Ms(626);
Label5.caption:=Ms(159)+'/'+COPY(Ms(200),1,4)+'.';
Label8.caption:=Ms(337);
Label13.caption:=Ms(288);
BtnSalir.caption:=uppercase(Ms(7));

        if panel4.Visible then   //OPCION LOTES
        Btnpmen.click;
end;


procedure TFrmPedEn.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmPedEn.BtnokClick(Sender: TObject);
begin
edit3.Text:=Bases.TPVTEMP.fieldbyname('TPV_des2').asstring;
edit2.text:=Bases.TPVTEMP.fieldbyname('TPV_PRE').asstring;
editdate1.text:=Bases.TPVTEMP.fieldbyname('TPV_FEC').asstring;
edit1.Text:=Bases.TPVTEMP.fieldbyname('TPV_can1').asstring;
cviaje.text:=Bases.TPVTEMP.fieldbyname('TPV_DES1').asstring;
edit3.setfocus;
end;



procedure TFrmPedEn.BtnMClick(Sender: TObject);
var
linea,Codart:string;
total,total2:real;
begin
try
strtofloat(edit2.text);
except
Missatge('Error '+Ms(200), Ms(105), Application, mb_ok+mb_iconHand);
Exit;
end;
CodArt:=Bases.TPVTEMP.fieldbyname('TPV_ART').asstring;
linea:=Bases.TPVTEMP.fieldbyname('TPV_NUM').asstring;
total:=1*-Bases.TPVTEMP.fieldbyname('TPV_PRE').asFloat;

  Bases.query1.close;
  Bases.query1.sql.clear;
  Bases.Query1.sql.add('SELECT SUM(TPV_PRE) AS TPV_PRE');
  Bases.Query1.sql.add('FROM "'+Bases.TPVTEMP.Tablename+'"');
  Bases.Query1.sql.add('WHERE TPV_art='+Codart);
  Bases.Query1.sql.add('AND TPV_NUM='+linea);
  Bases.query1.open;
       total:=total+ Bases.query1.fieldbyname('TPV_PRE').asFloat;

       total2:= strtofloat(edit2.text)+total;

if total2>canti then
begin
Missatge('Error '+Ms(200), Ms(105), Application, mb_ok+mb_iconHand);
edit2.text:=Bases.TPVTEMP.fieldbyname('TPV_PRE').asstring;
Exit;
end;

  Bases.TPVTEMP.edit;
  Bases.TPVTEMP.fieldbyname('TPV_CAN').asstring:= edit2.text;
  Bases.TPVTEMP.fieldbyname('TPV_FEC').asstring:= editDate1.text;
  Bases.TPVTEMP.fieldbyname('TPV_des2').asstring:=  Edit3.Text;
  Bases.TPVTEMP.fieldbyname('TPV_PRE').asstring:=edit2.text;
  Bases.TPVTEMP.fieldbyname('TPV_DES1').asstring:=cviaje.text;
  Bases.TPVTEMP.fieldbyname('TPV_CAN1').asstring:=Edit1.text;
  Bases.TPVTEMP.post;

if total2<canti then  //fa una altre linea
begin
    Bases.TPVTEMP.append;
    Bases.TPVTEMP.fieldbyname('TPV_ART').asstring:=CodArt;
    Bases.TPVTEMP.fieldbyname('TPV_NUM').asstring:= linea;
    Bases.TPVTEMP.fieldbyname('TPV_PRE').asfloat:=canti-total2;
    Bases.TPVTEMP.post;
end;

total2:=strtofloat(edit2.text); //no tocar

if total2=canti then
close
else
Btnpmas.click;
end;



procedure TFrmPedEn.BtnAnularClick(Sender: TObject);
begin
 if missatge(MS(217),Ms(105),application,mb_yesno +mb_Iconquestion+mb_defbutton2)<>6 then
 Exit;
Bases.TPVTEMP.first;
while not Bases.TPVTEMP.eof do
Bases.TPVTEMP.delete;
close;
end;



procedure TFrmPedEn.BtnPMenClick(Sender: TObject);
begin
  if not Bases.TPVTEMP.bof then
  Bases.TPVTEMP.Prior;
Btnok.Click;
end;



procedure TFrmPedEn.BtnPMasClick(Sender: TObject);
begin
  if not Bases.TPVTEMP.eof then
  Bases.TPVTEMP.Next;
Btnok.Click;
end;



end.

