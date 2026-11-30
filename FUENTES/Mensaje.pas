unit Mensaje;

interface

{$WARN UNIT_PLATFORM OFF}

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, Utils, Dbnum, Menus, buscar1,
  DBCGrids, ExtDlgs, DBGrids, DBEdate, MPlayer, FileCtrl;

type
  TFrmMenC = class(TForm)
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    BtnCancel: TSpeedButton;
    Btnsalir: TSpeedButton;
    btnBuscar: Tbuscar1;
    MENSA: TTable;
    DataMensa: TDataSource;
    Panel2: TPanel;
    Label1: TLabel;
    Label33: TLabel;
    Label3: TLabel;
    Label2: TLabel;
    Label5: TLabel;
    BtnVer: TSpeedButton;
    Label4: TLabel;
    Label6: TLabel;
    Label12: TLabel;
    Label8: TLabel;
    Label7: TLabel;
    BtnBuscar1: Tbuscar1;
    Edit1: TEdit;
    DBEdit1: TDBEdit;
    Alta: TDBEdit;
    DBSt: TDBCheckBox;
    DBEdit2: TDBEdit;
    DBEnv: TDBCheckBox;
    FileImag: TFileListBox;
    DBSon: TDBComboBox;
    FileSon: TFileListBox;
    DBBmp: TDBCheckBox;
    DBSonE: TDBCheckBox;
    Panel4: TPanel;
    Image2: TImage;
    DBEditDate2: TDBEditDate;
    DBEditDate1: TDBEditDate;
    DBEdit3: TDBEdit;
    BtnAceptar: TSpeedButton;
    Label9: TLabel;
    DBImagen: TDBEdit;
    btnImagen: TSpeedButton;
    Imagen1: TOpenPictureDialog;
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure Edit1Enter(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure btnOkClick(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure BtnAceptarClick(Sender: TObject);
    procedure BtnVerClick(Sender: TObject);
    procedure DBImagenKeyPress(Sender: TObject; var Key: Char);
    procedure DBImagenClick(Sender: TObject);
    procedure DBEdit2KeyPress(Sender: TObject; var Key: Char);
    procedure BtnBuscar1Click(Sender: TObject);
    procedure DBEnvExit(Sender: TObject);
    procedure btnImagenClick(Sender: TObject);
  private
    { Private declarations }
    Taula: TTable;
    Inter:Boolean;
    procedure Grabar;
   public
    { Public declarations }
  end;

var
  FrmMenC: TFrmMenC;
  lock:boolean;	{ var. que hem diu si El client està bloquejat }
  Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses  idiomas, DgenCen, DataBases, DmGeneral, VerTexto, Ucrear,ArtTexte;


procedure TFrmMenC.control(Sender: TObject);
begin
if Ctrl then
Exit;
   btnBuscar.enabled:=False;
   btnAceptar.enabled:=True;
   btnVer.enabled:=True;

   Ctrl:=true;
   lock:=false;
   buscar:=false;
   Tex_Nom:='';

   Taula.refresh;
        if trim(edit1.text)<>'' then
  	buscar:= Taula.locate('G_DOC',edit1.text, []);

   	if buscar then
	begin
  	Label33.Caption := Ms(549)+' '+ EDit1.text;
            try
	     Taula.edit;
             Tex_Nom:=Taula.fieldbyname('G_TEX').asString;
            except
              begin
	      Missatge(Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
              lock:=True;
              end;
	   end;
	end
	else
	begin
        Label33.Caption := 'Alta';
        Taula.last;
        Taula.Append;
        Taula.fieldbyname('G_ENV').asboolean:=False;
        Taula.fieldbyname('G_RES').asboolean:=False;
        Taula.fieldbyname('G_BMPE').asboolean:=True;
        Taula.fieldbyname('G_SONE').asboolean:=True;
        Taula.fieldbyname('G_FEC').asString:=datetostr(date);
        Taula.fieldbyname('G_FECF').asString:=datetostr(date);
       end;

        try
        Image2.Picture.LoadFromFile (DBImagen.Text);
        except
        end;
end;


procedure TFrmMenC.FormKeyPress(Sender: TObject; var Key: Char);
begin
  if (key = #13) then
  perform(wm_nextdlgctl,0, 0);

    	if (key = #27) then
	begin
	  if not Ctrl then
    	  close
	  else
    	  Grabar;
	end;
end;


procedure TFrmMenC.Grabar;
var
num:string;
button:integer;
begin
 button:=0;
      if (Ctrl) and not(lock)  and (trim(dbedit1.text)<>'') then
      begin
         if Inter then
         button:=6
         else
         button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion);
      end;

   	if Button= 6 then
        begin
        num:=Edit1.text;
           if (buscar=false) and (num='') then
    	   begin
           MENSA.refresh;
           MENSA.last;
             num:=inttostr(MENSA.FieldByName('G_DOC').asinteger+1);
           end;
                alta.Text:=num;
                label33.caption:=num;
           Taula.Post;
         end
         else
         Taula.cancel;

    Taula.append;
    Ctrl:=false;
    btnBuscar.enabled:=True;
    btnAceptar.enabled:=False;
    btnVer.enabled:=False;
     edit1.text:='';
    Edit1.setfocus;
end;


procedure TFrmMenC.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ORD(key)=113) then     // no tocar
begin
  if (DBEdit3.Focused) then
  btnBuscar1Click(Sender)
  else
  if (BtnBuscar.Enabled) then
  btnBuscarClick(Sender);
end;
end;




procedure TFrmMenC.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmMenC.BtnAnularClick(Sender: TObject);
begin
if (TRIM(Edit1.text)<>'') and  (buscar)  and (Ctrl) and  not (lock) then
begin
 if missatge(Ms(549)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
 begin
 Taula.delete;
 Taula.append;
 Edit1.text:='';
 Ctrl:=False;
 btnBuscar.enabled:=True;
 Edit1.setfocus;
 end;
end;
end;





procedure TFrmMenC.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 dbedit1.setfocus
 else
 Inter:=False;
end;


procedure TFrmMenC.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmMenC.FormCreate(Sender: TObject);
var
I:Integer;
begin
FileSon.directory:=unitat+'\FACWIN\MENSAJE';
for I:=0 to FileSon.Items.count-1 do
DBSon.Items.add( FileSon.Items[i]);

Taula:=Dgeneral.MENSAJE;
MENSA.TableName:=Taula.TableName;

BtnBuscar.Datasource:= Dgeneral.DataMensaje;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(34));
BtnBuscar.Camps.Add('+10 '+Ms(197)+' Inicial');
BtnBuscar.Camps.Add('+11 '+Ms(197)+' Final');
BtnBuscar.Field := Taula.Fields[1];

BtnBuscar1.Datasource:= Dgeneral.DataTrab;
BtnBuscar1.Camps.Add('+0 '+Ms(0));
BtnBuscar1.Camps.Add('+1 '+Ms(34));
BtnBuscar1.Field := Dgeneral.TRABAJADOR.Fields[1];

DBEnv.Caption := Ms(560);
DBSt.Caption :=  Ms(561);
Label1.Caption := Ms(0);
Label3.Caption := Ms(34);
Label5.Caption := Ms(346);
BtnVer.Caption := Ms(367)+' '+Ms(549);
Label9.Caption := Ms(549);

   Ctrl:=false;
caption:=Ms(549);
Label33.Caption := '';
Label12.Caption := Ms(339)+' del';
Label7.Caption := Ms(557);

Taula.append;
MENSA.Open;
end;


procedure TFrmMenC.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
grabar;
MENSA.close;
Action:=CaFree;
end;


procedure TFrmMenC.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmMenC.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmMenC.btnBuscarClick(Sender: TObject);
begin
    Taula.refresh;
    Taula.append;
    btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmMenC.BtnAceptarClick(Sender: TObject);
begin
FrmMensa:=TFrmMensa.create(self);
FrmMensa.tag:=2;
            with FrmMensa do
            try
	    showmodal;
    	    finally
	    free;
    	    end;
  Taula.FieldByName('G_TEX').AsString:=Tex_Nom;
end;



procedure TFrmMenC.BtnVerClick(Sender: TObject);
begin
FrmVerM:=TFrmVerM.create(self);
FrmVerM.Tag:=2;
           with FrmVerM do
           try
           Panel2.Caption:= Taula.fieldbyname('g_nom').Asstring;

           if DBSon.Text<>'' then
           Tex_son:=FileSon.directory+'\'+DBSon.Text;

           if DBImagen.Text<>'' then
           tex_bmp:=DBImagen.Text;

              if not DBSt.Checked then
              begin
              Panel5.visible:=False;
              BtnN5.Caption:=uppercase(MS(7));
              end;
           showmodal;
           finally
           free;
           end;
end;


procedure TFrmMenC.DBImagenKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmMenC.DBImagenClick(Sender: TObject);
begin
Image2.Picture.LoadFromFile ( FileImag.directory+'\'+Dbimagen.Text );
end;


procedure TFrmMenC.DBEdit2KeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmMenC.BtnBuscar1Click(Sender: TObject);
begin
btnbuscar1.SearchBtnClick(Self);
end;

procedure TFrmMenC.DBEnvExit(Sender: TObject);
begin
grabar;
end;

procedure TFrmMenC.btnImagenClick(Sender: TObject);
begin
   if Imagen1.execute then
   begin
   Image2.Picture.LoadFromFile (imagen1.filename);
   Taula.fieldbyname('G_BMP').Asstring:=imagen1.filename;
   end;
end;



end.

