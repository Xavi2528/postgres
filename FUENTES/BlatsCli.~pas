unit BlatsCli;

interface

{$WARN UNIT_PLATFORM OFF}

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, ComCtrls, FileCtrl, ArchiverRoot,
  CustExtractor, CustArchiver, Archiver, Grids, DBGrids, Variants, Psock,
  NMFtp,WinInet, ActnList, buscar1;
 
type
  TFrmBlatsCli = class(TForm)
    Panel2: TPanel;
    FileDir: TFileListBox;
    Btnsalir: TSpeedButton;
    BtnAceptar: TSpeedButton;
    Label4: TLabel;
    BtnAnular: TSpeedButton;
    Listbox1: TListBox;
    FileListBox1: TFileListBox;
    NMFTP1: TNMFTP;
    ProgressBar1: TProgressBar;
    Label6: TLabel;
    BtnDes: TSpeedButton;
    Edit2: TEdit;
    Label2: TLabel;
    Archiver1: TArchiver;
    btnBuscar: Tbuscar1;
    CheckBlats: TCheckBox;
    procedure BtnSalirClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure BtnAceptarClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure NMFTP1Error(Sender: TComponent; Errno: Word; Errmsg: String);
    procedure NMFTP1ListItem(Listing: String);
    procedure NMFTP1PacketRecvd(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnDesClick(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnBuscarClick(Sender: TObject);
    procedure Archiver1ExtractFile(Sender: TObject;
      const FileEntry: TFileEntry; var DestPath: String;
      var Accept: Boolean);

  private
    { Private declarations }
   empBl,emp1,desti,any:String;
   procedure verDato;
  public
    { Public declarations }
  end;

var
  FrmBlatsCli: TFrmBlatsCli;

implementation

{$R *.DFM}
uses  idiomas, Utils, DataBases, DmGeneral, Recibe1, DmTraspas, Ucrear,
  BlatsCodi, CodiCen;



procedure TFrmBlatsCli.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmBlatsCli.FormActivate(Sender: TObject);
begin
    Dgeneral.CONFTIC.First;
while not (Dgeneral.CONFTIC.eof) and (emp1='') do
begin
  if Dgeneral.CONFTIC.FieldByName('EM_BL').asstring<>'' then
  emp1:= Dgeneral.CONFTIC.FieldByName('EM_COD').asstring
  else
  dgeneral.CONFTIC.next;
end;

empbl:= Dgeneral.CONFTIC.FieldByName('EM_BL').asstring;
 FileListBox1.Mask := 'B'+empbl+'*.MMM';   //NOMES DESCARREGA DE LA BOTIGA DE BLATS

label6.Caption:='';
caption:=Ms(547);
desti:=unitat+'\FACWIN\'+emp_act+'\RECIBIR\';
   VerDato;
end;


procedure TFrmBlatsCli.VerDato;
var
i:integer;
Term:string;
begin
label4.Caption:='';

ListBox1.Enabled:= True;
Listbox1.clear;
Filedir.Update;
Filedir.Mask:=desti+'B*.MMM';

  for I:=0 to Filedir.Items.Count-1 do
  begin
  Term:=copy(Filedir.items[I],2,2);
  Term:=inttostr(strtoint(Term));

  Listbox1.items.Add(Filedir.items[I]+': '+term+'  '+copy(Filedir.items[I],4,2)+'/'+ copy(Filedir.items[I],6,2)+
         '  HORA '+copy(Filedir.items[I],8,2)+':'+copy(Filedir.items[I],10,2)+
         '  Del '+copy(Filedir.items[I],12,4));
  end;

   if Listbox1.Items.count>0 then  //no tocar
   begin
   ListBox1.Selected [0]:=True;
   BtnDes.Enabled:= False;
   end;
end;



procedure TFrmBlatsCli.BtnAceptarClick(Sender: TObject);
var
I:integer;
codi,numz:string;
fin:boolean;
begin
         if length(Edit2.text)>6 then
         begin
         missatge('Error '+label2.Caption+' >6',Ms(105),application,mb_ok +mb_iconHand);
         exit;
         end;

 any:='';
 for I:=0 to ListBox1.Items.Count-1 do
 begin
        if ListBox1.Selected [I] then
        begin
        label4.Caption:= copy(ListBox1.Items[i],1,pos(':',ListBox1.Items[i])-1);
        any:= copy(ListBox1.items[I],12,4);
        end;            //Selected
  end;       // for

if any='' then
Exit;

if any<>any_act then
begin
Missatge(Ms(168)+' '+any, Ms(105), Application, mb_ok+mb_iconHand);
exit;
end;

AbreData(TDmTras,DmTras);

DmTras.T11ART.Close;
DmTras.T11ART.EmptyTable;

dmTras.T11TAR.Close;
dmTras.T11TAR.EmptyTable;

ListBox1.Enabled:= False;
       with Archiver1 do
       begin
       	    FileName :=desti+label4.Caption;
	    ExtractPath := unitat+'\FACWIN\'+emp_act+'\'+any;
	    Open;
	        try
	        ExtractFiles;
	        finally
	        Close;
	        end;
        end;

  fin:=false;
  try
  dmTras.T11ART.OPEN;
  dmTras.T11TAR.open;
  
             if edit2.text='' then       //lo da de alta
             begin
             dGeneral.ARTICULO.last;
             edit2.Text:=inttostr(Dgeneral.ARTICULO.fieldbyname('ART_COD').asInteger+1);
             end;

     dmTras.T11ART.first;
          while not dmTras.T11ART.Eof do
          begin
          numz:=dmTras.T11ART.FieldByName('ART_COD').Asstring;

          if (numz<>'') and (Dgeneral.ARTICULO.locate('ART_BL',numz,[])) then
          try
          Dgeneral.ARTICULO.edit;
          Dgeneral.ARTICULO.FieldByName('ART_TEX').Asstring:=dmTras.T11ART.FieldByName('ART_TEX').Asstring;
          Dgeneral.ARTICULO.FieldByName('ART_BMP').Asstring:=dmTras.T11ART.FieldByName('ART_BMP').Asstring;
          dgeneral.ARTICULO.post;
          except
          end;

           if (numz<>'') and not (Dgeneral.ARTICULO.locate('ART_BL',numz,[])) then
           begin
            if (Checkblats.Checked) then
            codi:=numz;

            if not (Checkblats.Checked) then
            begin
                while Dgeneral.ARTICULO.Locate('ART_COD',edit2.text,[]) do
                edit2.Text:=inttostr(strtoint(edit2.text)+1);

                codi:=edit2.text;
             FrmBlatsCodi.label4.caption:='BLATS : '+numz+' - '+dmTras.T11ART.FieldByName('ART_DES').Asstring+'   '+mS(156);
             FrmBlatsCodi.edit5.text:=codi;

                if (FrmBlatsCodi.ShowModal = mrOk) and (FrmBlatsCodi.edit5.text<>'') then
                codi:=FrmBlatsCodi.edit5.text
                else
                begin
                fin:=True;
                Exit;
                end;
            end;

              if Dgeneral.ARTICULO.locate('ART_COD',codi,[]) then
              Dgeneral.ARTICULO.edit
              else
              begin
              Dgeneral.ARTICULO.append;
              Dgeneral.ARTICULO.FieldByName('ART_COD').Asstring:=Codi;
              Dgeneral.ARTICULO.FieldByName('ART_CODP').Asstring:=codi;
              Dgeneral.ARTICULO.FieldByName('ART_enva').Asstring:=codi;
              dgeneral.ARTICULO.FieldByName('ART_GRU').Asstring:='1';
              dgeneral.ARTICULO.FieldByName('ART_PROD').Asstring:='1';
              dgeneral.ARTICULO.FieldByName('ART_DES').Asstring:=dmTras.T11ART.FieldByName('ART_DES').Asstring;
              dgeneral.ARTICULO.FieldByName('ART_CODF').Asstring:= codi;
              dgeneral.ARTICULO.FieldByName('ART_TPV').Asstring:='1';
              dgeneral.ARTICULO.FieldByName('ART_IVA').Asstring:=dmTras.T11ART.FieldByName('ART_IVA').Asstring;
              dgeneral.ARTICULO.FieldByName('ART_BAR').Asstring:=dmTras.T11ART.FieldByName('ART_BAR').Asstring;
              dgeneral.ARTICULO.FieldByName('ART_TIE').Asboolean:=True;
              dgeneral.ARTICULO.FieldByName('ART_TIP').Asboolean:=True;
              Dgeneral.ARTICULO.FieldByName('ART_TEX').Asstring:=dmTras.T11ART.FieldByName('ART_TEX').Asstring;
              Dgeneral.ARTICULO.FieldByName('ART_BMP').Asstring:=dmTras.T11ART.FieldByName('ART_BMP').Asstring;
              end;
                 Dgeneral.ARTICULO.FieldByName('ART_BL').Asstring:=numz;

                 dgeneral.ARTICULO.post;
            end;
              dmTras.T11ART.next;
          end;

               if not Dgeneral.ARTNOMT.Locate('G_COD','99999',[]) then
               begin
               dgeneral.ARTNOMT.append;
               dgeneral.ARTNOMT.fieldbyname('G_COD').asstring:='99999';
               dgeneral.ARTNOMT.fieldbyname('G_DES').asstring:='TARIFA BLATS';
               dgeneral.ARTNOMT.Post;
               end;
                     dmTras.T11TAR.First;                 //Preus
               while not (dmTras.T11TAR.Eof) do
               begin
               numz:=dmTras.T11TAR.fieldbyname('ART_COD').asstring;

                if (numz<>'') and Dgeneral.ARTICULO.locate('ART_BL',numz,[]) then
                begin
                numz:=Dgeneral.ARTICULO.FieldByName('ART_COD').Asstring;

                 if NOT dgeneral.ARTPREU.locate('ART_COD'+';'+'ART_TAR',vararrayof([numz,'99999']),[]) then
                 begin
                 dgeneral.ARTPREU.append;
                 dgeneral.ARTPREU.fieldbyname('ART_COD').AsString:=numz;
                 dgeneral.ARTPREU.fieldbyname('ART_TAR').AsString:='99999';
                 end
                 else
                 dgeneral.ARTPREU.edit;

                      dgeneral.ARTPREU.fieldbyname('PV'+BuscaTarAct(datetostr(date))).AsString:=dmTras.T11TAR.fieldbyname('PV1').asstring;
                      dgeneral.ARTPREU.fieldbyname('DTO'+BuscaTarAct(datetostr(date))).asstring:=dmTras.T11TAR.fieldbyname('DTO1').asstring;
                      dgeneral.ARTPREU.post;
                 end;
                    dmTras.T11TAR.next;
               end;
finally
CierraData(DmTras);
 if not fin then
 deletefile(unitat+'\FACWIN\'+emp_act+'\RECIBIR\'+Label4.caption)
 else
 close;
end;

Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconInformation);
  VerDato;    //ensenya els que queden
end;



procedure TFrmBlatsCli.BtnAnularClick(Sender: TObject);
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


procedure TFrmBlatsCli.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;
end;




procedure TFrmBlatsCli.NMFTP1Error(Sender: TComponent; Errno: Word;
  Errmsg: String);
begin
  Missatge('Error '+IntToStr(Errno)+': '+Errmsg, Ms(105), Application, mb_ok+mb_iconExclamation);
end;


procedure TFrmBlatsCli.NMFTP1ListItem(Listing: String);
begin
if copy(Listing,1,1)='B' then
if (copy(Listing,2,2)=empbl)  or (copy(Listing,2,1)='0') and (copy(Listing,3,1)=empbl) then    //nomes rep els DE LA BOTIGA B
Listbox1.items.Add(Listing);
end;



procedure TFrmBlatsCli.NMFTP1PacketRecvd(Sender: TObject);
begin
  Label6.caption := ' RECIBIENDO '+FloattostrF( NMFTP1.BytesRecvd,ffNumber,10,0)+
        ' bytes de '+FloattostrF(NMFTP1.BytesTotal,ffNumber,10,0)+' TOTALES';
  ProgressBar1.Position:= NMFTP1.BytesRecvd;
  ProgressBar1.Max:=  NMFTP1.BytesTotal;
end;



procedure TFrmBlatsCli.FormCreate(Sender: TObject);
begin
BtnBuscar.Datasource:= Dgeneral.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(94));
BtnBuscar.Camps.Add('+1 '+Ms(83));
BtnBuscar.Camps.Add('+2 '+Ms(34));
BtnBuscar.Camps.Add('+54 '+'C.Blats');
BtnBuscar.Field :=dgeneral.ARTICULO.Fields[2];

Dgeneral.ARTICULO.Last;
Edit2.text:=inttostr(Dgeneral.ARTICULO.Fieldbyname('ART_COD').asinteger+1);

BtnSalir.caption:=uppercase(Ms(7));
BtnDes.caption:=Uppercase(MS(547));
end;




procedure TFrmBlatsCli.BtnDesClick(Sender: TObject);
var
nom,desti:string;
I:Integer;
hay_dato:boolean;
begin
ProgressBar1.Position:=0;
Desti:='\TPVWIN';   //en ftpv
hay_dato:=True;

Bases.INTERNET.open;  //no tocar
Bases.INTERNET.first;
  NMFTP1.Host := Bases.INTERNET.fieldbyname('EM_FTP').Asstring;
  NMFTP1.Port := Bases.INTERNET.fieldbyname('EM_PORT').asInteger;
  NMFTP1.Timeout := 500000;
  NMFTP1.UseriD := 'sdc1913';
  NMFTP1.Password := '12Blats3456';
  NMFTP1.Connect;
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
   VerDato;
end;
   

procedure TFrmBlatsCli.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnBuscarClick(Sender);
end;


procedure TFrmBlatsCli.btnBuscarClick(Sender: TObject);
begin
   btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmBlatsCli.Archiver1ExtractFile(Sender: TObject;
  const FileEntry: TFileEntry; var DestPath: String; var Accept: Boolean);
begin
if (COPY(uppercase(Archiver1.CurrentFileEntry.Name),1,3)<>'T11') then  //articles
DestPath:=Unitat+'\TPVWIN\BMP';

end;



end.

