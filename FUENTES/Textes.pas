unit Textes;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, Utils, Menus, ExtDlgs, DBGrids, Dbnum;

type
  TFrmText = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    Label24: TLabel;
    Label30: TLabel;
    Btnsalir: TSpeedButton;
    Edit1: TEdit;
    Label1: TLabel;
    btnImagen: TSpeedButton;
    Panel4: TPanel;
    Image2: TImage;
    Imagen1: TOpenPictureDialog;
    DBEdit3: TDBEdit;
    DBEdit1: TDBEdit;
    Label7: TLabel;
    Label3: TLabel;
    Label2: TLabel;
    DBNum2: TDBNum;
    DataText: TDataSource;
    GTEXT: TTable;
    LabelP: TLabel;
    LabelPos: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure btnImagenClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
  private
    { Private declarations }
    Taula: TTable;
    procedure Grabar;
   public
    { Public declarations }
  end;

var
  FrmText: TFrmText;
  lock:boolean;	{ var. que hem diu si El client està bloquejat }
  buscar: Boolean;

implementation

{$R *.DFM}
uses idiomas, DataBases, DmGeneral;


procedure TFrmText.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
    	if (key = #27) then
    	Grabar;
end;


procedure TFrmText.Grabar;
var
button:integer;
num:string;
begin
button:=0;
      if  not(lock) and (trim(dbedit3.text)<>'')  then
      button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion);

               if Button= 6 then
               begin
               num:=Edit1.Text;

       		    if (buscar=false) and (num='') then
		    begin
                    Bases.Querycli.SQL.clear;
                    Bases.Querycli.sql.add('SELECT G_COD FROM T43TEX ORDER BY G_COD');
                    Bases.Querycli.Open;
                    Bases.Querycli.last;
                        num:=inttostr( Bases.Querycli.FieldByName('g_cod').asinteger+1);
                    end;
               end;
                      if Button= 6 then
                      begin
                      Taula.FieldByName('G_COD').asstring:=num;
                      Taula.FieldByName('G_PANT').asstring:=LabelP.Caption;
                      Taula.FieldByName('G_POS').asstring:=LabelPos.Caption;
                      Taula.Post;
                      end
                      else
                      Taula.cancel;
 Taula.refresh;
 close;
end;



procedure TFrmText.BtnSalirClick(Sender: TObject);
begin
close;
end;

     
procedure TFrmText.BtnAnularClick(Sender: TObject);
begin
if (TRIM(Edit1.text)<>'') and  not (lock) then
begin
  if missatge(dbedit3.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
   begin
   Taula.delete;
   Taula.refresh;
   close;
   end;
end;
end;


procedure TFrmText.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmText.FormCreate(Sender: TObject);
begin
Taula:=GTEXT;
Taula.Open;
        Label1.Caption := Ms(0);
        Label3.Caption := Ms(34);
        Label7.Caption := Ms(346);
  caption:=Ms(521);
end;



procedure TFrmText.btnOkClick(Sender: TObject);
begin
grabar;
end;


procedure TFrmText.FormActivate(Sender: TObject);
begin
  lock:=False;

if Edit1.Text<>'' then  {Modificar}
begin
  buscar:=True;
  Taula.Locate('G_COD', Edit1.Text,[]);

     try
     Image2.Picture.LoadFromFile (dbedit1.Text);
     except
     end;

        try
        Taula.edit;
        except
        Missatge(Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
        lock:=True;
        end;
end
else
begin
buscar:=False;
Taula.append;
end;
end;



procedure TFrmText.btnImagenClick(Sender: TObject);
begin
   if Imagen1.execute then
   begin
   Image2.Picture.LoadFromFile (imagen1.filename);
   Taula.fieldbyname('g_bmp').Asstring:=imagen1.filename;
   end;
end;


procedure TFrmText.FormClose(Sender: TObject; var Action: TCloseAction);
begin
 Taula.Close;
 Action:=CaFree;
end;


end.
