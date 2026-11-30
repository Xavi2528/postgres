unit ListEti;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, Editdate, buscar1,Printers;

type
  TFrmLEti = class(TForm)
    Panel2: TPanel;
    Edit2: TEdit;
    Edit3: TEdit;
    Label4: TLabel;
    Label5: TLabel;
    Label7: TLabel;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnImp: TSpeedButton;
    Edit1: TEdit;
    Label2: TLabel;
    EditDate1: TEditDate;
    Label3: TLabel;
    Label6: TLabel;
    Edit4: TEdit;
    panel1: TPanel;
    Label8: TLabel;
    Label9: TLabel;
    Edit5: TEdit;
    Edit6: TEdit;
    Edit7: TEdit;
    Edit8: TEdit;
    Edit9: TEdit;
    Edit10: TEdit;
    Label10: TLabel;
    EditDate2: TEditDate;
    Label11: TLabel;
    Edit11: TEdit;
    Label12: TLabel;
    Edit12: TEdit;
    Label13: TLabel;
    RTarifa: TRadioGroup;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Combo1KeyPress(Sender: TObject; var Key: Char);
    procedure Edit1Enter(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);

  private
    { Private declarations }
     procedure VerArt(art: string);
  public
    { Public declarations }
 end;

var
     FrmLEti: TFrmLEti;

implementation

{$R *.DFM}
uses Idiomas, DmGeneral, Repeti1, Repeti2, Repeti3, DataBases;


procedure TFrmLEti.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmLEti.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ord(key)=113) then
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmLEti.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmLEti.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmLEti.FormCreate(Sender: TObject);
begin

BtnBuscar.Datasource:= Dgeneral.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(94));
BtnBuscar.Camps.Add('+2 '+Ms(34));
BtnBuscar.Field := Dgeneral.ARTICULO.Fields[2];

editDate1.text:=DateToStr(date);
Label4.Caption := Ms(94);
Label2.Caption := Ms(286);
Label3.Caption := Ms(197)+' '+Ms(343);
Label6.Caption := Ms(620);
Label10.caption:=Ms(618);
Label11.caption:=Ms(619);
Label12.caption:=Ms(360);
edit12.text:=Bases.empresa.fieldbyname('EM_NOM').asstring;
end;



procedure TFrmLEti.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=caFree;
end;

procedure TFrmLEti.Combo1KeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;

procedure TFrmLEti.Edit1Enter(Sender: TObject);
begin
if (Edit2.text<>Edit3.text) or (Edit2.text='') or (Edit3.text='') then
begin
panel1.Visible:=False;
Exit;
end;
  VerArt(Edit2.text);
end;


procedure TFrmLEti.VerArt(art: string);
begin
if not Dgeneral.ARTICULO.locate('art_cod',art,[]) then
begin
Missatge(Ms(94)+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconstop);
Exit;
end;
    panel1.Visible:=True;
   Label8.caption:=art+' '+Dgeneral.ARTICULO.fieldbyname('ART_DES').asstring;
    Edit6.Text:= Dgeneral.ARTICULO.fieldbyname('ART_DES1').asstring;
    Edit7.Text:= Dgeneral.ARTICULO.fieldbyname('ART_DES2').asstring;
    Edit8.Text:= Dgeneral.ARTICULO.fieldbyname('ART_DES3').asstring;
    Edit9.Text:= Dgeneral.ARTICULO.fieldbyname('ART_DES4').asstring;
    Edit10.Text:= Dgeneral.ARTICULO.fieldbyname('ART_REG').asstring;
    Editdate2.text:=Editdate1.text;
    Edit5.Text:= Dgeneral.ARTICULO.fieldbyname('ART_PESN').asstring;
    Edit11.Text:= Dgeneral.ARTICULO.fieldbyname('ART_cenv').asstring;

   if (Dgeneral.ARTICULO.fieldbyname('ART_CAD').asstring<>'')
      and (Dgeneral.ARTICULO.fieldbyname('ART_CAD').asstring<>'0') then
   Editdate2.text:= datetostr( strtodate(Editdate2.text)+Dgeneral.ARTICULO.fieldbyname('ART_CAD').asinteger);
end;



procedure TFrmLEti.BtnImpClick(Sender: TObject);
var
aQRepEti1:TQRepEti1;
aQrepEti2:TQRepEti2;
aQrepEti3:TQRepEti3;
i:Integer;
art_alb:string;
begin
aQRepEti1:=nil;
aQrepEti2:=nil;
aQrepEti3:=nil;

try
strtoint(edit1.Text);
except
edit1.text:='1';
end;
Bases.GTIPOIMP.locate('G_COD','7',[]);
    Printer.Refresh;
        for i:=0 to Printer.Printers.Count-1 do   //Busca L'IMPRESORA per nom
           if copy(trim(Printer.Printers.Strings[i]),1,10) = copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
            ImpLis:=i;

  case Rtarifa.itemindex of
   0:begin
    aQRepEti1:=TQRepEti1.Create(nil);
    aQRepEti1.PrinterSettings.PrinterIndex:=ImpLis;
    end;
   1: begin
     aQRepEti2:=TQRepEti2.Create(nil);
     aQRepEti2.PrinterSettings.PrinterIndex:=ImpLis;
     end;
   2: begin
     aQRepEti3:=TQRepEti3.Create(nil);
     aQRepEti3.PrinterSettings.PrinterIndex:=ImpLis;
     end;
  end;

   dgeneral.ARTICULO.first;

   if edit2.text=edit3.text then
    if not Dgeneral.ARTICULO.locate('art_cod',edit2.text,[]) then
    exit;

while not( dgeneral.ARTICULO.EOF) do
begin
art_alb:= dgeneral.ARTICULO.fieldbyname('ART_COD').asstring;

 if (strtoint(art_Alb)>= strtoint(edit2.text)) and (strtoint(art_Alb)<= strtoint(edit3.text)) then
 begin
  if edit2.text<>edit3.text then
  VerArt(art_alb);

       for i:=1 to strtoint(Edit1.text) do
       begin
          case Rtarifa.itemindex of
           0:begin
            aQRepEti1.QRLabel9.Caption:= Edit11.text+' Ud';
            aQRepEti1.QRLabel1.Caption:=mS(458)+' '+Edit5.Text;
            aQRepEti1.QRLabel2.Caption:=Edit6.Text;
            aQRepEti1.QRLabel3.Caption:=Edit7.Text;
            aQRepEti1.QRLabel4.Caption:=Edit8.Text;
            aQRepEti1.QRLabel5.Caption:=Edit9.Text;
            aQRepEti1.QRLabel6.Caption:=Edit12.Text;
            aQRepEti1.QRLabel7.Caption:=Edit10.Text;
            aQRepEti1.QRLabel8.Caption:='';
            aQRepEti1.QRLabel11.Caption:=Ms(197)+' '+Ms(343)+' '+EditDate1.Text;
            if Edit4.Text<>'' then
            aQRepEti1.QRLabel8.Caption:=Ms(620)+' '+Edit4.Text;
           aQRepEti1.QRLabel10.Caption:=mS(619)+' '+EditDate2.Text;
           aQRepEti1.SvQRBarcode1.Text:=copy(Dgeneral.ARTICULO.fieldbyname('ART_BAR').asstring,1,13);
           aQRepEti1.Print;   //per Impresora
          end;

           1:begin
            aQRepEti2.QRLabel9.Caption:= Edit11.text+' Ud';
            aQRepEti2.QRLabel1.Caption:=mS(458)+' '+Edit5.Text;
            aQRepEti2.QRLabel2.Caption:=Edit6.Text;
            aQRepEti2.QRLabel3.Caption:=Edit7.Text;
            aQRepEti2.QRLabel4.Caption:=Edit8.Text;
            aQRepEti2.QRLabel5.Caption:=Edit9.Text;
            aQRepEti2.QRLabel6.Caption:=Edit12.Text;
            aQRepEti2.QRLabel7.Caption:=Edit10.Text;
            aQRepEti2.QRLabel8.Caption:='';
            aQRepEti2.QRLabel11.Caption:=Ms(197)+' '+Ms(343)+' '+EditDate1.Text;
            if Edit4.Text<>'' then
            aQRepEti2.QRLabel8.Caption:=Ms(620)+' '+Edit4.Text;
           aQRepEti2.QRLabel10.Caption:=mS(619)+' '+EditDate2.Text;
           aQRepEti2.SvQRBarcode1.Text:=copy(Dgeneral.ARTICULO.fieldbyname('ART_BAR').asstring,1,13);
           aQRepEti2.Print;   //per Impresora
          end;

          2:begin
           aQRepEti3.QRLabel1.Caption:=Dgeneral.ARTICULO.fieldbyname('ART_DES').asstring;
           aQRepEti3.SvQRBarcode1.Text:=copy(Dgeneral.ARTICULO.fieldbyname('ART_BAR').asstring,1,13);
           aQRepEti3.Print;   //per Impresora
          end;

         end;

     end;
  end;
      dgeneral.ARTICULO.next;
       if edit2.text=edit3.text then
        dgeneral.ARTICULO.last;
 end;
        case Rtarifa.itemindex of
           0:aQRepEti1.free;
           1:aQRepEti2.free;
           2:aQRepEti3.free;
        end;

    panel1.Visible:=False;
end;

end.

