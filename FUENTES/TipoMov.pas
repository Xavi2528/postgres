unit TipoMov;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, Utils, Variants, Menus, buscar1,  ExtDlgs;

type
  TFrmTipoM = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Edit1: TEdit;
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    Label33: TLabel;
    BtnCancel: TSpeedButton;
    Btnsalir: TSpeedButton;
    btnBuscar: Tbuscar1;
    Alta: TDBEdit;
    TPVMOV: TTable;
    DataTpvMov: TDataSource;
    DBEdit1: TDBEdit;
    Label5: TLabel;
    Label7: TLabel;
    DBEdit2: TDBEdit;
    btnImagen: TSpeedButton;
    Panel4: TPanel;
    Image2: TImage;
    DBcob: TDBCheckBox;
    DBcobt: TDBCheckBox;
    DBmov: TDBCheckBox;
    DBCli: TDBCheckBox;
    DBtipo: TDBRadioGroup;
    Imagen1: TOpenPictureDialog;
    DBval: TDBCheckBox;
    DBEnc: TDBCheckBox;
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
    procedure DBNum1Exit(Sender: TObject);
    procedure btnImagenClick(Sender: TObject);
    procedure DBtipoExit(Sender: TObject);
  private
    { Private declarations }
    Taula: TTable;
    Inter:Boolean;
    procedure Grabar;
   public
    { Public declarations }
  end;

var
  FrmTipoM: TFrmTipoM;
  lock:boolean;	{ var. que hem diu si El client està bloquejat }
  Ctrl,buscar: Boolean;
  siniva:real;

implementation

{$R *.DFM}
uses DbNum,idiomas, DmGeneral,DataBases ;


procedure TFrmTipoM.control(Sender: TObject);
begin
if Ctrl then
Exit;
   btnBuscar.enabled:=False;
   Ctrl:=true;
   lock:=false;
   buscar:=false;

   Taula.refresh;
        if trim(edit1.text)<>'' then
  	buscar:= Taula.locate('G_COD',edit1.text, []);

   	if buscar then
	begin
  	Label33.Caption :=  EDit1.text;
                     try
                     Image2.Picture.LoadFromFile (dbedit2.Text);
                     except
                     end;
                DBtipo.itemindex:=Taula.fieldbyname('G_tip').asInteger;
              try
	      Taula.edit;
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
        Taula.fieldbyname('G_tip').asInteger:=0;
       end;
end;


procedure TFrmTipoM.FormKeyPress(Sender: TObject; var Key: Char);
begin
	if (key = #13) then
	begin
	perform(wm_nextdlgctl,0, 0);
	key:= #0;
	end;
    	if (key = #27) then
	begin
	  IF not Ctrl then
    	  close
	  else
    	  Grabar;
	end;
end;


procedure TFrmTipoM.Grabar;
var
num:string;
button:integer;
begin
 button:=0;
      if (Ctrl) and not(lock)  and (trim(dbedit1.text)<>'')   then
      begin
         if Inter then
         button:=6
         else
         button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion);
      end;

       if Button= 6 then
       begin
       num:=Edit1.text;
           if  not (buscar) and (num='') then
    	   begin
           Bases.Querycli.SQL.clear;
           Bases.Querycli.sql.add('SELECT G_COD FROM T41TIP ORDER BY G_COD');
           Bases.Querycli.Open;
           Bases.Querycli.last;
              num:=inttostr( Bases.Querycli.FieldByName('g_cod').asinteger+1);
           end;
       end;
                       if Button= 6 then
                       begin
	     	        alta.Text:=num;
                        label33.caption:=num;
                            if DbVal.Checked then
                            Taula.FieldByName('G_TIP').asString:='2';
                        Taula.Post;
                      end
                      else
                      Taula.cancel;
    Taula.append;
    Ctrl:=false;
    btnBuscar.enabled:=True;
    edit1.text:='';
    Edit1.setfocus;
end;


procedure TFrmTipoM.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
	 if (btnBuscar.enabled=True) then
    	 btnBuscarClick(Sender);
end;




procedure TFrmTipoM.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmTipoM.BtnAnularClick(Sender: TObject);
begin
if (TRIM(Edit1.text)<>'') and  (buscar)  and (Ctrl) and  not (lock)   then
begin
if Edit1.text='1' then
Exit;
 if missatge(edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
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





procedure TFrmTipoM.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 dbedit1.setfocus
 else
 Inter:=False;
end;


procedure TFrmTipoM.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmTipoM.FormCreate(Sender: TObject);
begin
Taula:=TPVMOV;
Taula.Open;
Taula.append;

BtnBuscar.Datasource:= DataTpvMov;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(34));
BtnBuscar.Field := Taula.Fields[1];
dbEnc.Caption:=Ms(534);
dbcob.Caption:=Ms(535);
dbcobt.Caption:=Ms(539);
dbMov.Caption:=Ms(538);
dbcli.Caption:=Ms(517);
Btncancel.caption:=Ms(43);
Dbtipo.items.Add(Ms(536));
Dbtipo.items.ADD('Entrada (SUMA)');
Dbtipo.items.Add(Ms(537));

Label1.Caption := Ms(0);
Label5.Caption := Ms(34);
Label7.Caption := Ms(346);
Ctrl:=false;
caption:=Ms(227)+' '+Ms(516);
edit1.text:='';
Label33.Caption := '';
end;


procedure TFrmTipoM.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
TPVMOV.close;
Action:=CaFree;
end;


procedure TFrmTipoM.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmTipoM.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmTipoM.btnBuscarClick(Sender: TObject);
begin
    Taula.refresh;
    Taula.append;
    btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmTipoM.DBNum1Exit(Sender: TObject);
begin
grabar;
end;

procedure TFrmTipoM.btnImagenClick(Sender: TObject);
begin
  If Imagen1.execute then
   begin
   Image2.Picture.LoadFromFile (imagen1.filename);
   Taula.fieldbyname('g_bmp').Asstring:=imagen1.filename;
   end;
end;



procedure TFrmTipoM.DBtipoExit(Sender: TObject);
begin
grabar;
end;

end.
