unit Recibe;

interface

{$WARN UNIT_PLATFORM OFF}

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, ComCtrls, FileCtrl, ArchiverRoot,
  CustExtractor, CustArchiver, Archiver, Grids, DBGrids, Variants, Psock,
  NMFtp,WinInet, ActnList;
 
type
  TFrmRecibe = class(TForm)
    Panel2: TPanel;
    FileDir: TFileListBox;
    Label1: TLabel;
    OpenDialog1: TOpenDialog;
    BtnSel: TSpeedButton;
    Btnsalir: TSpeedButton;
    BtnAceptar: TSpeedButton;
    Label4: TLabel;
    BtnAnular: TSpeedButton;
    Listbox1: TListBox;
    FileListBox1: TFileListBox;
    BtnRec: TSpeedButton;
    NMFTP1: TNMFTP;
    ProgressBar1: TProgressBar;
    Label6: TLabel;
    BtnDes: TSpeedButton;
    ActionList1: TActionList;
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnSelClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure BtnAceptarClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnRecClick(Sender: TObject);
    procedure NMFTP1Error(Sender: TComponent; Errno: Word; Errmsg: String);
    procedure NMFTP1Failure(var Handled: Boolean; Trans_Type: TCmdType);
    procedure NMFTP1ListItem(Listing: String);
    procedure NMFTP1PacketRecvd(Sender: TObject);
    procedure FormCreate(Sender: TObject);

  private
    { Private declarations }
   desti,term,any:String;
   hay_sel:Integer;
   procedure verDato;
   procedure Recibir;
  public
    { Public declarations }
    tipo:Integer;
  end;

var
  FrmRecibe: TFrmRecibe;

implementation

{$R *.DFM}
uses  idiomas, Utils, DataBases, DmGeneral, Recibe1;



procedure TFrmRecibe.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmRecibe.BtnSelClick(Sender: TObject);
var
APdir,nom:string;
begin
  if OpenDialog1.Execute then
  begin
 btnAceptar.Visible:=True;
  label1.Caption := OpenDialog1.FileName;
  APdir:=label1.Caption;

    while pos('\',APdir)<>0 do         //extreu el nom de l'arxiu
    APdir:= copy(APdir,pos('\',APdir)+1,length(APdir));

  Term:= copy(APdir, 2,2);
      if copy(Term,1,1)='0' then
      Term:=  copy(Term,2,1);

  any:= copy(APdir,12,4);
  if dgeneral.TIENDA.Locate('EM_COD',term,[]) then
  nom:= COPY(dgeneral.TIENDA.fieldbyname('em_nom').asstring,1,20);

  label4.Caption := uppercase(Ms(78))+' '+Term+' '+nom+
      #13+UPPERCASE(mS(197))+': '+ copy(APdir,4,2)+'/'+copy(APdir,6,2)+
      '  HORA: '+copy( APdir,8,2)+':'+copy(APdir,10,2)+'  '+Ms(216)+': '+ any;
  end;
end;



procedure TFrmRecibe.FormActivate(Sender: TObject);
begin
label6.Caption:='';
caption:=Ms(547);
desti:=unitat+'\FACWIN\'+emp_act+'\RECIBIR\';
   VerDato;
   if Listbox1.Items.count=0 then  
   btnAceptar.Visible:=False;
end;


procedure TFrmRecibe.VerDato;
var
i:integer;
nom,Term:string;
begin
label4.Caption:='';
label1.Caption:='A:\';

Listbox1.clear;
Filedir.Update;
Filedir.Mask:=desti+'R*.MMM';

  for I:=0 to Filedir.Items.Count-1 do
  begin
     try
     Term:=copy(Filedir.items[I],2,2);
     Term:=inttostr(strtoint(Term));
     nom:='';

     if dgeneral.TIENDA.Locate('EM_COD',term,[]) then
     nom:= COPY(dgeneral.TIENDA.fieldbyname('em_nom').asstring,1,12);

  Listbox1.items.Add(Filedir.items[I]+': '+term+' '+nom+
         '   '+copy(Filedir.items[I],4,2)+'/'+ copy(Filedir.items[I],6,2)+
         '  HORA '+copy(Filedir.items[I],8,2)+':'+copy(Filedir.items[I],10,2)+
         '  Del '+copy(Filedir.items[I],12,4));
      ListBox1.Selected [I]:=True;
     except
     end;
  end;

   if Listbox1.Items.count>0 then  //no tocar
   begin
   BtnRec.Enabled:= False;
   BtnDes.Enabled:= False;
   end;
end;



procedure TFrmRecibe.BtnAceptarClick(Sender: TObject);
var
I:integer;
begin
hay_sel:=0;

 for I:=0 to ListBox1.Items.Count-1 do
     if ListBox1.Selected [I] then
     begin
        hay_sel:=hay_sel+1;
        label1.Caption:=desti+trim(copy(ListBox1.Items[i],1,pos(':',ListBox1.Items[i])-1));
     end;

 { mira si hi ha arxius seleccionats a internet i si l'arxiu del diskette es correcte }
  if (pos('R',UPPERCASE(label1.Caption))=0) and (hay_sel=0) then
  begin
     Missatge(Ms(459),Ms(105),Application, mb_ok+mb_iconInformation);
   Exit;
  end;

        if hay_sel=0 then    {Per Diskette}
        begin
          Recibir;
        VerDato;
        Exit;
        end;

 for I:=0 to ListBox1.Items.Count-1 do
 begin
        if ListBox1.Selected [I] then
        begin
        label1.Caption:=desti+trim(copy(ListBox1.Items[i],1,pos(':',ListBox1.Items[i])-1));
        label4.Caption:= copy(ListBox1.Items[i],pos(':',ListBox1.Items[i])+1, length(ListBox1.Items[i])) ;
        Term:=copy(ListBox1.items[I],2,2);
        Term:=inttostr(strtoint(Term));
        any:= copy(ListBox1.items[I],12,4);
            Recibir;
        end;            //Selected
  end;       // for
        if hay_sel>1 then
        Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconInformation);

  VerDato;
end;




procedure TFrmRecibe.Recibir;
var
L:Integer;
begin
FrmRecibe1:=TFrmRecibe1.create(self);
          with FrmRecibe1 do
          try
          FrmRecibe1.tipoF:=1;
          FrmRecibe1.label2.caption:=label1.Caption;
          FrmRecibe1.labeld2.caption:=label4.Caption;
          FrmRecibe1.Term1:=Term;
          FrmRecibe1.any1:=any;
                     if hay_sel>1 then
                     FrmRecibe1.Panel1.Visible:=False;
          showmodal;
          finally
          free;
          end;
                      { borra els arxius restaurats del directori DATOS }
filelistbox1.directory:=unitat+'\FACWIN\'+emp_act+'\DATOS';
for L:=0 to filelistbox1.Items.count-1 do
deletefile(unitat+'\FACWIN\'+emp_act+'\DATOS\'+filelistbox1.Items[L]);
end;



procedure TFrmRecibe.BtnAnularClick(Sender: TObject);
var
I:integer;
hay_sel:boolean;
begin
hay_sel:=False;
  if missatge(Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
  begin
       for I:=0 to ListBox1.Items.Count-1 do
        if ListBox1.Selected [I] then
        begin
        hay_sel:=True;
        deletefile(unitat+'\FACWIN\'+emp_act+'\RECIBIR\'+trim(copy(ListBox1.Items[i],1,pos(':',ListBox1.Items[i])-1)));
        end;
           if hay_sel then
           VerDato;
       end;
end;


procedure TFrmRecibe.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;
end;



procedure TFrmRecibe.BtnRecClick(Sender: TObject);
var
nom,desti:string;
I:Integer;
hay_dato:boolean;
begin
ProgressBar1.Position:=0;
btnAceptar.Visible:=False;
Desti:='\CENTRAL';   //en ftpv
hay_dato:=True;

Bases.INTERNET.open;  //no tocar
Bases.INTERNET.first;
  if Bases.INTERNET.fieldbyname('EM_XY').Asboolean=True then
  Begin
  NMFTP1.Proxy :=  Bases.INTERNET.fieldbyname('EM_SXY').asstring;
  NMFTP1.ProxyPort := Bases.INTERNET.fieldbyname('EM_PXY').asInteger;
  End;
  NMFTP1.Host := Bases.INTERNET.fieldbyname('EM_FTP').Asstring;
  NMFTP1.Port := Bases.INTERNET.fieldbyname('EM_PORT').asInteger;
  NMFTP1.Timeout := 500000;
  NMFTP1.UseriD := Bases.INTERNET.fieldbyname('EM_US').Asstring;
  NMFTP1.Password := Bases.INTERNET.fieldbyname('EM_PAS').Asstring;

    Label6.Caption:= 'CONECTANDO CON FTP';

                  //Para marcar la conexión a Internet por defecto en XP o  WIN98
 InternetAutodial (INTERNET_AUTODIAL_FORCE_ONLINE or
 INTERNET_AUTODIAL_FORCE_UNATTENDED, 0);

  try
  NMFTP1.Connect;
  except
  On E:Exception do
      Missatge(E.message, Ms(105), Application, mb_ok+mb_iconExclamation);
  end;

   if NMFTP1.Connected then
   try
      NMFTP1.ChangeDir(Desti);
       try
       NMFTP1.Nlist;  //no tocar el try o sale error 550 No Files Found cuando no hay nada para rcoger
       except
       end;
       if Listbox1.Items.count=0 then
       hay_dato:=False;
       nom:='';

       if hay_dato then
       begin
          for I:=0 to Listbox1.Items.count-1 do
          begin
             Progressbar1.position:=0;
             nom:=trim( copy(listbox1.Items[I],pos(':',listbox1.Items[I])+1,length(listbox1.Items[I])));
             label6.Caption:= listbox1.Items[I];
             Repaint;

          NMFTP1.Download(nom,unitat+'\FACWIN\'+emp_act+'\RECIBIR\'+nom);
          NMFTP1.Delete(nom);       { Borra l'arxiu del FTP }
          end;
      end;
   except
       On E:Exception do
       begin
       Missatge(E.message, Ms(105), Application, mb_ok+mb_iconExclamation);
          if (nom<>'') and  (FileExists(unitat+'\FACWIN\'+emp_act+'\RECIBIR\'+nom)) then
          deletefile(unitat+'\FACWIN\'+emp_act+'\RECIBIR\'+nom);
       end;
   end;

NMFTP1.Disconnect;
Colgar;
Label6.Caption:='';

   if not hay_dato then
   Missatge(Ms(128)+Ms(12), Ms(105), Application, mb_ok+mb_iconHand)
   else
   begin
     VerDato;
        if (Sender As TSpeedButton).Tag=1 then //col.loca les dades
        BtnAceptar.Click
        else
        Missatge(Ms(115), Ms(105), Application, mb_ok+mb_iconHand);
     close;
   end;
end;



procedure TFrmRecibe.NMFTP1Error(Sender: TComponent; Errno: Word;
  Errmsg: String);
begin
  Missatge('Error '+IntToStr(Errno)+': '+Errmsg, Ms(105), Application, mb_ok+mb_iconExclamation);
end;


procedure TFrmRecibe.NMFTP1Failure(var Handled: Boolean;
  Trans_Type: TCmdType);
begin
 Case Trans_Type of
    cmdChangeDir: Label6.caption:= 'ChangeDir failure';
    cmdMakeDir: Label6.caption:= 'MakeDir failure';
    cmdDelete: Label6.caption:= 'Delete failure';
    cmdRemoveDir: Label6.caption := 'RemoveDir failure';
    cmdList: Label6.caption := 'List failure';
    cmdRename: Label6.caption := 'Rename failure';
    cmdUpRestore: Label6.caption := 'UploadRestore failure';
    cmdDownRestore: Label6.caption:= 'DownloadRestore failure';
    cmdDownload: Label6.caption:= 'Download failure';
    cmdUpload: Label6.caption := 'Upload failure';
    cmdAppend: Label6.caption := 'UploadAppend failure';
    cmdReInit: Label6.caption := 'ReInit failure';
    cmdAllocate: Label6.caption := 'Allocate failure';
    cmdNList: Label6.caption := 'NList failure';
    cmdDoCommand: Label6.caption := 'DoCommand failure';
  end;
end;


procedure TFrmRecibe.NMFTP1ListItem(Listing: String);
begin
if copy(Listing,1,1)='R' Then         //nomes rep els R
Listbox1.items.Add(Listing);
end;



procedure TFrmRecibe.NMFTP1PacketRecvd(Sender: TObject);
begin
  Label6.caption := ' RECIBIENDO '+FloattostrF( NMFTP1.BytesRecvd,ffNumber,10,0)+
        ' bytes de '+FloattostrF(NMFTP1.BytesTotal,ffNumber,10,0)+' TOTALES';
  ProgressBar1.Position:= NMFTP1.BytesRecvd;
  ProgressBar1.Max:=  NMFTP1.BytesTotal;
end;



procedure TFrmRecibe.FormCreate(Sender: TObject);
begin
BtnSalir.caption:=uppercase(Ms(7));
BtnDes.caption:=Uppercase(MS(547));
BtnRec.caption:=MS(586);
end;




end.

