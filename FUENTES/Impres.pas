unit Impres;

interface

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, DBTables, DB, DBEditConta, Dbnum,
  Mask, DBCtrls, buscar1, utils;

  type
  TFrmImpres = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnOk: TSpeedButton;
    btnSalir: TSpeedButton;
    Label7: TLabel;
    Edit2: TEdit;
    Edit1: TEdit;
    Edit3: TEdit;
    Edit4: TEdit;
    Edit5: TEdit;
    Edit6: TEdit;
    Combo1: TComboBox;
    FontDialog1: TFontDialog;
    Combo2: TComboBox;
    Ltipo2: TEdit;
    LSize2: TEdit;
    BtnTools1: TSpeedButton;
    Combo3: TComboBox;
    BtnTools2: TSpeedButton;
    Ltipo3: TEdit;
    LSize3: TEdit;
    Combo4: TComboBox;
    BtnTools3: TSpeedButton;
    Ltipo4: TEdit;
    LSize4: TEdit;
    Combo5: TComboBox;
    BtnTools4: TSpeedButton;
    Ltipo5: TEdit;
    LSize5: TEdit;
    Combo6: TComboBox;
    BtnTools5: TSpeedButton;
    Ltipo6: TEdit;
    LSize6: TEdit;
    Label2: TLabel;
    Combo7: TComboBox;
    Edit7: TEdit;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormCreate(Sender: TObject);
    procedure Combo1KeyPress(Sender: TObject; var Key: Char);
    procedure BtnToolsClick(Sender: TObject);
    procedure Combo1Change(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
  private
    { Private declarations }
    procedure CanviImp(Tipo: String);
  public
    { Public declarations }
  end;

var
    FrmImpres: TFrmImpres;

implementation

{$R *.DFM}
uses idiomas,DataBases, Printers;


procedure TFrmImpres.FormKeyPress(Sender: TObject; var Key: Char);
begin
 if (key = #13) then
 perform(wm_nextdlgctl,0, 0);
 	if (key = #27) then
        BtnOk.Click;
end;



procedure TFrmImpres.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmImpres.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=CaFree;
end;



procedure TFrmImpres.FormCreate(Sender: TObject);
var
i,l:Integer;
NomSpeed:TEdit;
NomCombo:TComboBox;
begin
     Printer.Refresh;

 Combo1.Items:=Printer.Printers;
 Combo1.ItemIndex:=Printer.PrinterIndex;

 Combo2.Items:=Printer.Printers;
 Combo2.ItemIndex:=Printer.PrinterIndex;

 Combo3.Items:=Printer.Printers;
 Combo3.ItemIndex:=Printer.PrinterIndex;

 Combo4.Items:=Printer.Printers;
 Combo4.ItemIndex:=Printer.PrinterIndex;

 Combo5.Items:=Printer.Printers;
 Combo5.ItemIndex:=Printer.PrinterIndex;

 Combo6.Items:=Printer.Printers;
 Combo6.ItemIndex:=Printer.PrinterIndex;

 Combo7.Items:=Printer.Printers;
 Combo7.ItemIndex:=Printer.PrinterIndex;

  if Bases.GTIPOIMP.recordcount=0 then
  begin
    for l:=1 to 6 do
    begin
    Bases.GTIPOIMP.append;
    Bases.GTIPOIMP.fieldbyname('G_COD').asInteger:=l;
    Bases.GTIPOIMP.Post;
    end;
  end;

  if Bases.GTIPOIMP.recordcount=6 then        //nova opció eiqueta
  begin
    Bases.GTIPOIMP.append;
    Bases.GTIPOIMP.fieldbyname('G_COD').asInteger:=7;
    Bases.GTIPOIMP.Post;
  end;
           Bases.GTIPOIMP.First;
     for l:=1 to 7 do
     begin
     NomSpeed :=(FindComponent('Edit'+inttostr(l)) as TEdit);  {Col.loca els títols}
     if l<>7 then
     NomSpeed.Text:=' '+MS(458+l);
     NomCombo :=(FindComponent('Combo'+Inttostr(l)) as TComboBox);

     if l=1 then
     Edit1.text:=Ms(590)
     else
     if l=2 then
     Edit2.text:=Ms(591);
     
               //Busca per nom de l'impresora per nom
             Printer.Refresh;
     for i:=0 to Printer.Printers.Count-1 do
      if copy(trim(Printer.Printers.Strings[i]),1,10) = copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
      NomCombo.itemindex:=i;

         if (L<>1) and (L<>7) then
         begin
         NomSpeed :=(FindComponent('Ltipo'+Inttostr(l)) as TEdit);
         NomSpeed.Text:=Bases.GTIPOIMP.fieldbyname('EM_LET').asstring;
         NomSpeed :=(FindComponent('LSize'+Inttostr(l)) as TEdit);
         NomSpeed.Text:=Bases.GTIPOIMP.fieldbyname('EM_SIZE').asstring;
         end;
     Bases.GTIPOIMP.next;
     end;
end;



procedure TFrmImpres.Combo1KeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmImpres.BtnToolsClick(Sender: TObject);
begin
CanviImp((Sender as TSpeedButton).hint);
end;



procedure TFrmImpres.Combo1Change(Sender: TObject);
begin
CanviImp((Sender as TComboBox).hint);
end;



procedure TFrmImpres.CanviImp(Tipo: String);
var
NomSpeed :Tedit;
NomCombo :TComboBox;
begin
if Tipo='1' Then   {Listados no hay fuente que seleccionar}
begin
Combo2.SetFocus;
Exit;
end;
       { CAMBIa LA IMPRESORA SINO NO MUESTRA LAS FUENTES CORRECTAS }
   NomCombo :=(FindComponent('Combo'+Tipo) as TComboBox);
   Printer.PrinterIndex:=  NomCombo.ItemIndex;

   { Si modifica mostra la font que tenia gravada}
   NomSpeed :=(FindComponent('Ltipo'+ Tipo) as TEdit);
   FontDialog1.font.Name:=NomSpeed.Text;

   NomSpeed :=(FindComponent('LSize'+ Tipo) as TEdit);
    if Nomspeed.Text<>'' then
    FontDialog1.Font.Size:=strtoint(Nomspeed.Text);

if FontDialog1.execute then
begin       { Col.loca la font i tamany }
     NomSpeed :=(FindComponent('Ltipo'+ Tipo) as TEdit);
     NomSpeed.Text:=FontDialog1.font.Name;
     NomSpeed :=(FindComponent('LSize'+ Tipo) as TEdit);
     NomSpeed.Text:= inttostr(FontDialog1.Font.Size);
end;
end;


procedure TFrmImpres.btnOkClick(Sender: TObject);
var
l:Integer;
NomCombo :TComboBox;
NomSpeed :Tedit;
begin
if missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion)=6 then
begin
 Bases.GTIPOIMP.first;
    for l:=1 to 7 do
    begin
    NomCombo :=(FindComponent('Combo'+Inttostr(l)) as TComboBox);
    Bases.GTIPOIMP.edit;
    Bases.GTIPOIMP.fieldbyname('G_IMP').asInteger:=NomCombo.itemindex;
    Bases.GTIPOIMP.fieldbyname('G_NOM').asstring:=NomCombo.Text;
            if (l<>1) and (l<>7) then
            begin
            NomSpeed :=(FindComponent('Ltipo'+Inttostr(l)) as TEdit);
            Bases.GTIPOIMP.fieldbyname('EM_LET').asstring:=NomSpeed.Text;
            NomSpeed :=(FindComponent('LSize'+Inttostr(l)) as TEdit);
            Bases.GTIPOIMP.fieldbyname('EM_SIZE').asstring:=NomSpeed.Text;
            end;
      Bases.GTIPOIMP.Post;
      Bases.GTIPOIMP.next;
    end;
         {Actualitza l'impresora llistats }
         Bases.GTIPOIMP.first;
        if Bases.GTIPOIMP.fieldbyname('G_IMP').asString<>'' then
        ImpLis:=Bases.GTIPOIMP.fieldbyname('G_IMP').asInteger;
end;
   close;
end;



end.

