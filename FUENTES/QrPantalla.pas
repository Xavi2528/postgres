unit QrPantalla;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  QRPrntr, Buttons, StdCtrls, ExtCtrls,printers,Quickrpt,QRCTRLS, ComCtrls,
  QRExport, Psock, IdMessage, IdBaseComponent, IdComponent, DateUtils,
  IdTCPConnection, IdTCPClient, IdMessageClient, IdSMTP, QRWebFilt,
  QRPDFFilt;


type

  TFrmQrPant = class(TForm)
    Panel1: TPanel;
    FirstButton: TButton;
    NextButton: TButton;
    PrevButton: TButton;
    LastButton: TButton;
    PrintButton: TButton;
    QrClose: TBitBtn;
    ZoomButton: TButton;
    GrabarTofile: TButton;
    BtnMas: TSpeedButton;
    BtnMen: TSpeedButton;
    QRPreview1: TQRPreview;
    QRHTMLFilter1: TQRHTMLFilter;
    QRTextFilter1: TQRTextFilter;
    QRExcelFilter1: TQRExcelFilter;
    PrintDialog1: TPrintDialog;
    OpenDialog1: TOpenDialog;
    QRRTFFilter1: TQRRTFFilter;
    BtnEmail: TButton;
    Label1: TLabel;
    SMTP: TIdSMTP;
    IdMsgSend: TIdMessage;
    QRPDFFilter1: TQRPDFFilter;
    procedure QrCloseClick(Sender: TObject);
    procedure FirstButtonClick(Sender: TObject);
    procedure PrevButtonClick(Sender: TObject);
    procedure NextButtonClick(Sender: TObject);
    procedure LastButtonClick(Sender: TObject);
    procedure PrintButtonClick(Sender: TObject);
    procedure ZoomButtonClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure GrabarTofileClick(Sender: TObject);
    procedure QRPreview1PageAvailable(Sender: TObject; PageNum: Integer);
    procedure BtnMasClick(Sender: TObject);
    procedure BtnMenClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure BtnEmailClick(Sender: TObject);
    procedure FormShow(Sender: TObject);
  private
    { Private declarations }
    Numact:integer;
    E_auto:boolean;
    FQRPrinter : TQRPrinter;
    procedure Init;
    procedure UpdateButtons(carga:boolean);
  public
    { Public declarations }
    bPleaseInit : Boolean;
    constructor CreatePreview(AOwner : TComponent; aQRPrinter : TQRPrinter);
    property QRPrinter : TQRPrinter read FQRPrinter write FQRPrinter;
  end;

var
  FrmQrPant: TFrmQrPant;

implementation

{$R *.DFM}

uses Utils,Databases,General,Idiomas, DmGeneral;

constructor TFrmQrPant.CreatePreview(AOwner : TComponent; aQRPrinter : TQRPrinter);
begin
  inherited Create(AOwner);
  QRPrinter := aQRPrinter;
  QRPreview1.QRPrinter := aQRPrinter;
  if (QRPrinter <> nil) and (QRPrinter.Title <> '') then Caption := QRPrinter.Title;

Label1.caption:='';
end;


procedure TFrmQrPant.QrCloseClick(Sender: TObject);
begin
close;
end;


procedure TFrmQrPant.FirstButtonClick(Sender: TObject);
begin
  QRPreview1.PageNumber := 1;
end;

procedure TFrmQrPant.PrevButtonClick(Sender: TObject);
begin
  QRPreview1.PageNumber := QRPreview1.PageNumber - 1;
end;

procedure TFrmQrPant.NextButtonClick(Sender: TObject);
begin
  QRPreview1.PageNumber := QRPreview1.PageNumber + 1;
end;

procedure TFrmQrPant.LastButtonClick(Sender: TObject);
begin
  QRPreview1.PageNumber := QRPreview1.QRPrinter.PageCount;
end;


procedure TFrmQrPant.PrintButtonClick(Sender: TObject);
var
impre:integer;
begin
printdialog1.Maxpage:=QRPreview1.QRPrinter.PageCount;
printer.printerindex:=ImpLis;

if (printdialog1.execute) and (qrprinter.master<>nil) then
begin
impre:=printer.printerindex;

    with TCustomQuickRep(qrprinter.master) do
    begin
      PrinterSettings.copies:=printdialog1.copies;
	      if PrintDialog1.PrintRange<>prAllPages then
	      begin
	      PrinterSettings.firstpage:=printdialog1.FromPage;
	      printersettings.lastpage:=printdialog1.ToPage;
	      end
	      else
        	  begin
		      PrinterSettings.firstpage:=0;
		      printersettings.lastpage:=0;
	          end;
      printersettings.orientation:=poLandscape;
      printersettings.printerindex:= impre;
      print;
     end;
end;
end;


procedure TFrmQrPant.ZoomButtonClick(Sender: TObject);
begin
  with ZoomButton do
    case Tag of
      0: begin
           Tag := 1;
           Caption := 'Un&Zoom';
           QRPreview1.Zoom := 100;
         end;
      1: begin
           Tag := 0;
           Caption := '&Zoom';
           QRPreview1.ZoomToWidth;
         end;
  end;
end;


procedure TFrmQrPant.FormClose(Sender: TObject; var Action: TCloseAction);
begin
 E_title:='';
 QRPrinter.ClosePreview(Self);
 QRPrinter:=nil;
 Action := caFree;
 FrmQrPant:=nil;
end;


procedure TFrmQrPant.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if ssAlt in Shift then begin
    case Key of
      vk_Down  : With QRPreview1.VertScrollBar do
                   Position := Position + trunc(Range / 10);
      vk_Up    : With QRPreview1.VertScrollBar do
                   Position := Position - trunc(Range / 10);
      vk_Left  : With QRPreview1.HorzScrollBar do
                   Position := Position - trunc(Range / 10);
      vk_Right : With QRPreview1.HorzScrollBar do
                   Position := Position + trunc(Range / 10);
    end;
  end;

  case Key of
    VK_Next : NextButtonClick(Self);
    VK_Prior : PrevButtonClick(Self);
    VK_Home : begin
      QRPreview1.PageNumber := 1;
      UpdateButtons(False);
    end;
    VK_End : begin
      QRPreview1.PageNumber := QRPreview1.QRPrinter.PageCount;
      UpdateButtons(False);
    end;
    VK_Escape : QrCloseClick(self)
  end;
end;


procedure TFrmQrPant.GrabarTofileClick(Sender: TObject);
var
aExportFilter : TQRExportFilter;
begin
Screen.Cursor := crHourGlass;

  aExportFilter := nil;
  with TSaveDialog.Create(Application) do
  try
    Filter := QRExportFilterLibrary.SaveDialogFilterString;

    if execute then
     begin
            if FilterIndex = 1 then
 	     begin
    	     	if Pos('.', Filename) = 0 then
	        Filename := Filename + '.QRP';
    	     QRPrinter.Save(Filename);
	     end
    	  else
	      begin
            try
	       case FilterIndex of
               2: Filename := Filename +'.HTM';
	       4: Filename := Filename +'.XLS';
    	       3: Filename := Filename + '.TXT';
               5: Filename := Filename +'.RTF';
               6: Filename := Filename +'.PDF';
               end;

                aExportFilter := TQRExportFilterLibraryEntry(
                QRExportFilterLibrary.Filters[FilterIndex - 2]).ExportFilterClass.Create(Filename);
	        QRPrinter.ExportToFilter(aExportFilter);
     	        finally
	        aExportFilter.Free;
	        end;
	 	end;
     end;
 finally
  Free;
  end;
 Screen.Cursor := crDefault;
end;


procedure TFrmQrPant.Init;
begin
  if bPleaseInit then
  begin
  UpdateButtons(False);
  bPleaseInit := False;
  end;
end;


procedure TFrmQrPant.UpdateButtons(carga:boolean);
begin
PrintButton.enabled:=True;
  with QRPreview1 do
  begin
   NextButton.Enabled := PageNumber < QRPrinter.PageCount;

         if (carga) and (numAct < QRPrinter.PageCount) then
         PrintButton.enabled:=False;
  end;
end;


procedure TFrmQrPant.QRPreview1PageAvailable(Sender: TObject;
  PageNum: Integer);
begin
  Init;
  if PageNum = 1 then
    Caption := QRPreview1.QRPrinter.Title + ' - 1 Pag'
  else
    Caption := QRPreview1.QRPrinter.Title + ' - ' + IntToStr(PageNum) + ' Pag';

  numAct:= PageNum;
  UpdateButtons(True);
end;


procedure TFrmQrPant.BtnMasClick(Sender: TObject);
begin
  QRPreview1.Zoom := QRPreview1.Zoom + 5;
end;

procedure TFrmQrPant.BtnMenClick(Sender: TObject);
begin
  QRPreview1.Zoom := QRPreview1.Zoom - 5;
end;


procedure TFrmQrPant.FormActivate(Sender: TObject);
begin
  bPleaseInit := True;
  numAct:=1;
end;


procedure TFrmQrPant.BtnEmailClick(Sender: TObject);
var
aExportFilter : TQRExportFilter;
clickedOK: Boolean;
begin
ClickedOK :=False;

if E_mail='' then
begin
  ClickedOK := InputQuery('E-Mail', 'E-Mail:',E_mail);
   if not ClickedOK then
   Exit
   else
   E_mail:=E_mail+';';
end;

if Cajgen='' then     //Agafa l'email del treballador
begin
Missatge('E-Mail '+Ms(156)+' '+Ms(10),Ms(105), Application, mb_ok+mb_iconInformation);
Exit;
end;
     dgeneral.TRABAJADOR.Locate('G_COD',CajGen,[]);
    Screen.Cursor := crHourGlass;

try        // Guarda el document en format RTF un cop esta tot a la pantalla
Label1.caption:=Ms(473);
aExportFilter:=nil;

if E_title='' then       //agafa el títul caption
E_title:=trim(copy(caption,1,pos('-',caption)-1))+'-'+inttostr(ORD(secondOf(time)));

E_title:=E_title+'.PDF';
          try
            aExportFilter := TQRExportFilterLibraryEntry(
            QRExportFilterLibrary.Filters[4]).ExportFilterClass.Create(path_treball+'\'+E_title);
            QRPrinter.ExportToFilter(aExportFilter);
          finally
            aExportFilter.Free;
          end;

Label1.caption:=Ms(474);   //Envia l'email
repaint;

Dgeneral.TRABAJADOR.Locate('G_cod',CAjGen,[]);

  with IdMsgSend do
  begin
  From.Text := dgeneral.TRABAJADOR.fieldbyname('G_MAIL').asString;

    if ClickedOK then
    Subject:=Bases.empresa.fieldbyname('EM_NOM').asString+' '+caption
    else
        if e_auto then
        Subject:=Bases.empresa.fieldbyname('EM_NOM').asString+' '+copy(E_mail, Pos(';', E_mail)+1, length(E_mail))
        else
        Subject :=Bases.empresa.fieldbyname('EM_NOM').asString+' '+Ms(449)+' '+Ms(435);

   Recipients.EMailAddresses :=copy(E_mail,1,POS(';', E_mail)-1);
   CCList.EMailAddresses := From.Text; {CC}
   ReceiptRecipient.Text := '';

   if dgeneral.TRABAJADOR.fieldbyname('G_CON').asboolean then
   ReceiptRecipient.Text :=   From.Text;   //el destinatario devuelve contestación conforme lo ha recibido
  end;

   if dgeneral.TRABAJADOR.fieldbyname('G_AU').asboolean then  //el servidor pide autentificación
   SMTP.AuthenticationType := atLogin
   else
   SMTP.AuthenticationType := atNone;

  SMTP.UserID := dgeneral.TRABAJADOR.fieldbyname('G_CTA').asString;  //Cuenta
  SMTP.Password := dgeneral.TRABAJADOR.fieldbyname('G_PW').asString;  //Password

 TIdAttachment.Create(IdMsgSend.MessageParts, path_treball+'\'+E_title);

  SMTP.Host := dgeneral.TRABAJADOR.fieldbyname('G_SMTP').asString; //'smtp.tecnopan.com'
  SMTP.Connect;
  try
    SMTP.Send(IdMsgSend);
  finally
    SMTP.Disconnect;
    deletefile( path_treball+'\'+E_title);
    if not e_auto then
    E_mail:='';
  end;

finally
Screen.Cursor := crDefault;
Label1.caption:='';
end;

if not e_auto then
Missatge(Ms(115), Ms(105), Application, mb_ok+mb_iconInformation);

   close;
end;


procedure TFrmQrPant.FormShow(Sender: TObject);
begin
if E_mail<>'' then  //Alb./Fra. Venta E-mail auto.
begin
e_auto:=True;
panel1.Visible:=false;
BtnEmail.click;
end;
end;


end.
