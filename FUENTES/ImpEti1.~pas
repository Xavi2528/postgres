unit ImpEti1;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, DBGrids, buscar1, Editdate,Variants, Printers, Keyboard;

type
  TFrmImpEti1 = class(TForm)
    Panel2: TPanel;
    Label18: TLabel;
    BtnSalir: TSpeedButton;
    BtnImp: TSpeedButton;
    CheckC: TCheckBox;
    Panel3: TPanel;
    Label5: TLabel;
    RTarifa: TRadioGroup;
    Panel1: TPanel;
    Label1: TLabel;
    EditCop: TEdit;
    Keyboard1: TKeyboard;
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
  private
    { Private declarations }
       Taula: TTable;
  public
    { Public declarations }
     numFac, num_lin:string;
  end;

var
    FrmImpEti1: TFrmImpEti1;

implementation

{$R *.DFM}
uses DataBases,Utils, Ucrear , Idiomas, DmCompra, DmGeneral, CodiCen, Repeti3, Repeti2,
  DmAlbara;


procedure TFrmImpEti1.BtnSalirClick(Sender: TObject);
begin
  close;
end;


procedure TFrmImpEti1.BtnImpClick(Sender: TObject);
var
texto:string;
aQrepEti3:TQRepEti3;
aQrepEti2:TQRepEti2;
i:integer;
begin
aQrepEti2:=nil;
aQrepEti3:=nil;

 Printer.Refresh;
     Bases.GTIPOIMP.locate('G_COD','7',[]);
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

     if Rtarifa.ItemIndex=1 then
     begin
     aQRepEti2:=TQRepEti2.Create(nil);
     aQRepEti2.PrinterSettings.PrinterIndex:=ImpLis;
     end
     else
     begin
     aQRepEti3:=TQRepEti3.Create(nil);
     aQRepEti3.PrinterSettings.PrinterIndex:=ImpLis;
     end;

FrmCodiCen.Panel3.Visible:=False;
    if num_lin='' then
    Taula.locate( 'LIN_CLAVE',NumFac,[]);

      while not(Taula.EOF) and (Taula.fieldbyname('LIN_CLAVE').asString=NumFac) do
      begin
          if num_lin='' then
          begin
              label5.caption:= Taula.fieldbyname('LIN_DES').asString;
              Repaint;
               if (Taula.fieldbyname('LIN_UNI').asString<>'') and (Taula.fieldbyname('LIN_UNI').asString<>'0') then
               EditCop.Text:= Taula.fieldbyname('LIN_UNI').asstring;

                 if CheckC.Checked then                  //pedir Nº
                 begin
                 FrmCodiCen.label1.Caption:=Taula.fieldbyname('LIN_DES').asString;
                 FrmCodiCen.editC.text:=EditCop.text;
                   if (FrmCodiCen.ShowModal = mrOk) and (FrmCodiCen.editC.text<>'') then
                   EditCop.text:=FrmCodiCen.editC.text;
                 end;
           end;

             try
             strtoint(EditCop.Text)
             except
             EditCop.Text:='1';
             end;

             if length(Taula.fieldbyname('LIN_NUM').asstring)=1 then  //Nº LINEA + Nº ALBARA
             texto:='0'+Taula.fieldbyname('LIN_NUM').asstring
             else
             texto:=Taula.fieldbyname('LIN_NUM').asstring;

               texto:=texto+Taula.fieldbyname('LIN_CLAVE').asstring;

         for i:=1 to strtoint(EditCop.Text) do
         begin
            if Rtarifa.ItemIndex=1 then
            begin
            Dgeneral.ARTICULO.locate('art_cod',Taula.fieldbyname('LIN_ART').asString,[]);
              if (Dgeneral.ARTICULO.fieldbyname('ART_CAD').asstring<>'')
                      and (Dgeneral.ARTICULO.fieldbyname('ART_CAD').asstring<>'0') then
           aQRepEti2.QRLabel10.Caption:=mS(619)+' '+datetostr( strtodate(Taula.fieldbyname('LIN_FEC').asString)+Dgeneral.ARTICULO.fieldbyname('ART_CAD').asinteger);

            aQRepEti2.QRLabel9.Caption:= Dgeneral.ARTICULO.fieldbyname('ART_cenv').asstring+' Ud';
            aQRepEti2.QRLabel1.Caption:=mS(458)+' '+Dgeneral.ARTICULO.fieldbyname('ART_PESN').asstring;
            aQRepEti2.QRLabel2.Caption:= Dgeneral.ARTICULO.fieldbyname('ART_DES1').asstring;
            aQRepEti2.QRLabel3.Caption:=Dgeneral.ARTICULO.fieldbyname('ART_DES2').asstring;
            aQRepEti2.QRLabel4.Caption:=Dgeneral.ARTICULO.fieldbyname('ART_DES3').asstring;
            aQRepEti2.QRLabel5.Caption:= Dgeneral.ARTICULO.fieldbyname('ART_DES4').asstring;
            aQRepEti2.QRLabel6.Caption:=nom_act;
            aQRepEti2.QRLabel7.Caption:=Dgeneral.ARTICULO.fieldbyname('ART_REG').asstring;
            aQRepEti2.QRLabel8.Caption:='';
            aQRepEti2.QRLabel11.Caption:=Ms(197)+' '+Ms(343)+' '+Taula.fieldbyname('LIN_FEC').asString;
               if Taula.fieldbyname('LIN_LOT').asString<>'' then
               aQRepEti2.QRLabel8.Caption:=Ms(620)+' '+Taula.fieldbyname('LIN_LOT').asString;
            aQRepEti2.SvQRBarcode1.Text:=copy(Dgeneral.ARTICULO.fieldbyname('ART_BAR').asstring,1,13);
            aQRepEti2.Print;
            end
            else
            begin
             aQRepEti3.QRLabel1.Caption:=Taula.fieldbyname('LIN_DES').asstring;
             aQRepEti3.SvQRBarcode1.Text:=Taula.fieldbyname('LIN_CLAVE').asstring+'.'+Taula.fieldbyname('LIN_NUM').asstring;
             aQRepEti3.QRLabel2.Caption:=  aQRepEti3.SvQRBarcode1.Text+'    '+Taula.fieldbyname('LIN_FEC').asstring;
                 if Tag=1 then
                 begin
                 if Taula.fieldbyname('LIN_LOT').asString<>'' then
                 aQRepEti3.QRLabel2.Caption:=  aQRepEti3.QRLabel2.Caption+'     '+Taula.fieldbyname('LIN_LOT').asString;
                 end
                 else
                 begin
                 if Dgeneral.LOTE.locate('LIN_CLAVE'+';'+'LIN_NL',vararrayof([Taula.fieldbyname('LIN_CLAVE').asstring,Taula.fieldbyname('LIN_NUM').asstring]),[]) then
                 aQRepEti3.QRLabel2.Caption:=  aQRepEti3.QRLabel2.Caption+'     '+Dgeneral.LOTE.fieldbyname('LIN_FEC').asstring;
                 end;
             aQRepEti3.Print;
             end;
         end;

      Taula.next;
            if num_lin<>'' then
            Taula.Last;
      end;
FrmCodiCen.Panel3.Visible:=True;

if Rtarifa.ItemIndex=1 then
aQRepEti2.free
else
aQRepEti3.free;

close;
end;


procedure TFrmImpEti1.FormActivate(Sender: TObject);
begin
if tag=0 then
Taula:=Dmcompras.Albml
else
Taula:=Dmalbaran.Alblin;

CheckC.Caption:=Ms(286);
Btnsalir.Caption:=uppercase(Ms(7));
EditCop.text:='1';
        if num_lin<>'' then
        begin
        panel1.Visible:=True;
        Taula.locate('LIN_CLAVE'+';'+'LIN_NUM',vararrayof([numFac,num_lin]),[]);
        label5.caption:= Taula.fieldbyname('LIN_DES').asString;
               if (Taula.fieldbyname('LIN_UNI').asString<>'') and (Taula.fieldbyname('LIN_UNI').asString<>'0') then
               EditCop.Text:= Taula.fieldbyname('LIN_UNI').asstring;
        editCop.SetFocus;
        end;
end;



end.

