unit Tienda;

interface

{$WARN UNIT_PLATFORM OFF}

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, DBTables, DB, Dbnum,
  Mask, DBCtrls, buscar1, utils,Printers, DBEditConta, ComCtrls, Grids,
  DBGrids, FileCtrl, ExtDlgs;

  type
  TFrmTienda = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Label3: TLabel;
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    btnSalir: TSpeedButton;
    BtnCancel: TSpeedButton;
    Edit1: TEdit;
    Label4: TLabel;
    Label2: TLabel;
    Label6: TLabel;
    Label7: TLabel;
    Label12: TLabel;
    btnBuscar: Tbuscar1;
    DBEdit3: TDBEdit;
    DBEdit1: TDBEdit;
    DBEdit31: TDBEdit;
    DBEdit5: TDBEdit;
    DBEdit77: TDBEdit;
    DBEdit8: TDBEdit;
    Panel4: TPanel;
    Label15: TLabel;
    Label10: TLabel;
    Label20: TLabel;
    DBNum3: TDBNum;
    DBEdit6: TDBEdit;
    Panel1: TPanel;
    ComboRed: TDBComboBox;
    Label16: TLabel;
    Label13: TLabel;
    DBEdit7: TDBEdit;
    DBSerieC: TDBLookupComboBox;
    Label11: TLabel;
    DBmes: TDBCheckBox;
    PageControl1: TPageControl;
    Tarifa: TTabSheet;
    Sub: TTabSheet;
    DBGrid1: TDBGrid;
    Taula: TTable;
    DataTaula: TDataSource;
    BtnBorTar: TSpeedButton;
    Panel5: TPanel;
    BtnBorCta: TSpeedButton;
    DBGrid2: TDBGrid;
    Panel6: TPanel;
    Edit2: TEdit;
    Label5: TLabel;
    Panel7: TPanel;
    Label9: TLabel;
    Edit3: TEdit;
    ConfTic: TTabSheet;
    Panel8: TPanel;
    Label14: TLabel;
    Label17: TLabel;
    DBEdit2: TDBEdit;
    DBEdit4: TDBEdit;
    Label18: TLabel;
    Label19: TLabel;
    Label21: TLabel;
    DBtic: TDBCheckBox;
    DBEdit9: TDBEdit;
    Label22: TLabel;
    DBEdit10: TDBEdit;
    DBEdit11: TDBEdit;
    DBEdit12: TDBEdit;
    DBExc: TDBCheckBox;
    DBEdit13: TDBEdit;
    DBEdit14: TDBEdit;
    DBEdit15: TDBEdit;
    Label25: TLabel;
    DbExl: TDBCheckBox;
    btnbuscar1: Tbuscar1;
    DBEditConta2: TDBEditConta;
    Label8: TLabel;
    Label24: TLabel;
    DBNum1: TDBNum;
    Btnbuscar2: Tbuscar1;
    DBserF: TDBLookupComboBox;
    Label23: TLabel;
    Label26: TLabel;
    TRab: TTabSheet;
    DBGrid3: TDBGrid;
    BtnTbor: TSpeedButton;
    TRABAJADOR: TTable;
    DataTrab: TDataSource;
    TRABCEN: TTable;
    IntegerField1: TIntegerField;
    IntegerField2: TIntegerField;
    DataTrabCen: TDataSource;
    TARCEN: TTable;
    TARCENG_COD: TIntegerField;
    TARCENG_CLI: TBooleanField;
    TARCENG_TRA: TBooleanField;
    TARCENG_TIE: TIntegerField;
    DataTarCen: TDataSource;
    TARCENNOMTARIFA: TStringField;
    DBEdit16: TDBEdit;
    FileListBox1: TFileListBox;
    FileListBox2: TFileListBox;
    TRABCENNOMTRAB: TStringField;
    DBNum2: TDBNum;
    Label27: TLabel;
    Label28: TLabel;
    DBPant: TDBLookupComboBox;
    SUBCEN: TTable;
    SUBCENG_COD: TIntegerField;
    SUBCENG_TIE: TIntegerField;
    SUBCENG_CV: TStringField;
    SUBCENNOMCAIXA: TStringField;
    DataSubCen: TDataSource;
    BtnLogo: TSpeedButton;
    DBEdit17: TDBEdit;
    Label29: TLabel;
    Imagen1: TOpenPictureDialog;
    Panel9: TPanel;
    DBEdit18: TDBEdit;
    Label30: TLabel;
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit1Enter(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnBuscarClick(Sender: TObject);
    procedure DBGrid1Exit(Sender: TObject);
    procedure DBGrid1Enter(Sender: TObject);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure BtnBorTarClick(Sender: TObject);
    procedure BtnBorCtaClick(Sender: TObject);
    procedure DBGrid2KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnCopClick(Sender: TObject);
    procedure Edit2Exit(Sender: TObject);
    procedure Edit3Exit(Sender: TObject);
    procedure Btnbuscar2Click(Sender: TObject);
    procedure TRABCENBeforePost(DataSet: TDataSet);
    procedure BtnTborClick(Sender: TObject);
    procedure TARCENBeforePost(DataSet: TDataSet);
    procedure SUBCENBeforePost(DataSet: TDataSet);
    procedure BtnLogoClick(Sender: TObject);
  private
    { Private declarations }
    lock,Inter:Boolean;
    Ctrl,buscar: Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmTienda: TFrmTienda;

implementation

{$R *.DFM}
uses idiomas,DataBases,DmGeneral, Ucrear,DGenCen;


procedure TFrmTienda.control(Sender: TObject);
begin
if (edit1.text='') or (edit1.text='0') then
begin
Edit1.setfocus;
exit;
end;

if Ctrl then
Exit;

 btnBuscar.enabled:=False;
   Ctrl:=true;
   lock:=false;
   buscar:=false;
  Taula.refresh;
   if trim(edit1.text)<>'' then
   buscar:= Taula.locate('EM_COD',Edit1.text,[]);

      if buscar then
       begin
	       try
	       Taula.edit;
               except
	          begin
	          Missatge(Ms(0)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
	          lock:=True;
	          end;
	       end;
       end
       else
       begin
       Taula.append;
       DbSerieC.KeyValue := Bases.Gserie.Fields[0].asString;
       DbSerF.KeyValue := Bases.Gserie.Fields[0].asString;
       Dbpant.KeyValue := Dgeneral.T15PANT.Fields[0].asString;
       end;

     if Edit1.Text<>'' then
     begin
     TARCEN.open;
     TARCEN.filter:=TARCEN.fieldbyname('G_TIE').FieldName+'='+Edit1.Text;

     SUBCEN.open;
     SUBCEN.filter:=SUBCEN.fieldbyname('G_TIE').FieldName+'='+Edit1.Text;

     TRABCEN.open;
     TRABCEN.filter:=TRABCEN.fieldbyname('G_TIE').FieldName+'='+Edit1.Text;
     end;

       if Dgeneral.CONFTIC.locate('EM_COD',Edit1.text,[]) then
       Dgeneral.CONFTIC.edit
       else
       Dgeneral.CONFTIC.append;
end;



procedure TFrmTienda.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmTienda.Grabar;
Var
button:integer;
begin
if not (Ctrl) then
Exit;

   button:=0;
	if (Ctrl) and not(lock) and (trim(dbedit3.Text)<>'') then
	begin
           if Inter then
   	   button:=6
           else
	   button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconexclamation);
   	end;

   	 if Button = 6 then
   	 begin
         Taula.fieldbyname('EM_COD').asstring:=edit1.text;
         Taula.post;

         Dgeneral.CONFTIC.fieldbyname('EM_COD').asstring:=edit1.text;
         Dgeneral.CONFTIC.post;
                         //Comprueba datos  y crea los archivos si no existen
                   if CreaPathTienda(edit1.text) then
                   CierraData(DGeneraC); //no tocar
	 end;

      if button<>6 then
      begin
      Taula.Cancel;
        Dgeneral.CONFTIC.Cancel;

        if (TARCEN.State=dsInactive) then
        Exit;

         if not (buscar) then   //borra tarifa i sub.
         begin
         TRABCEN.first;
           while (TRABCEN.fieldbyname('G_TIE').asstring=Edit1.text) and not (TRABCEN.eof) Do
           TRABCEN.Delete;

         TARCEN.first;
           while (TARCEN.fieldbyname('G_TIE').asstring=Edit1.text) and not (TARCEN.eof) do
           TARCEN.Delete;

        SUBCEN.first;
           while (SUBCEN.fieldbyname('G_TIE').asstring=Edit1.text) and not (SUBCEN.eof) do
           SUBCEN.Delete;
         end;
      end;
Ctrl:=false;
Edit1.text:='';
 Taula.append;
 btnBuscar.enabled:=True;
 Dgeneral.CONFTIC.append;
Edit1.setfocus;
end;



procedure TFrmTienda.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmTienda.BtnAnularClick(Sender: TObject);
var
L,i:integer;
any:string;
begin
  if (TRIM(Edit1.text)<>'') and (Ctrl) and (not lock) and (Taula.recordCount>0) then
  begin
	 if missatge(Ms(78)+' '+edit1.text+' '+Dbedit3.text+' '+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
                if (dgeneral.TARCEN.Locate('G_TIE',Edit1.text,[])) or
                    (dgeneral.TRABCEN.Locate('G_TIE',Edit1.text,[])) OR
                    (dgeneral.SUBCEN.Locate('G_TIE',Edit1.text,[])) then
                Missatge( Ms(113), Ms(105), Application, mb_ok+mb_iconHand)
	        else
                begin
                Taula.Delete;
                  if Dgeneral.CONFTIC.Locate('EM_COD',Edit1.text,[]) then
                  Dgeneral.CONFTIC.delete;

                                 //BORRA ELS SEUS CLIENTS
                   while Dgeneral.CLITPV.locate('CLI_TIE',edit1.text,[]) do
                   Dgeneral.CLITPV.Delete;

                                //borra els directoris
                  filelistbox2.directory:=unitat+'\facwin\'+emp_act+'\CENTRAL\'+edit1.text; {directori}

                    for L:=2 to filelistbox2.Items.Count-1 do
                    begin
                    any:=copy(filelistbox2.items.Strings[L],2,length(filelistbox2.items.Strings[L])-2);
                    fileListBox1.directory:=unitat+'\facwin\'+emp_act+'\CENTRAL\'+edit1.text+'\'+any;
                        try
                        chdir(unitat+'\facwin\'+emp_act+'\CENTRAL\'+edit1.text+'\'+any);
                           for I:=0 to filelistbox1.Items.count-1 do
           	           deletefile(unitat+'\facwin\'+emp_act+'\CENTRAL\'+edit1.text+'\'+any+'\'+filelistbox1.Items[i]);

                        chdir(unitat+'\facwin\'+emp_act+'\CENTRAL\'+edit1.text);
 	       	        rmdir(unitat+'\facwin\'+emp_act+'\CENTRAL\'+edit1.text+'\'+any);
                        except
                        end;
                    end;
                      chdir(unitat+'\facwin\'+emp_act+'\CENTRAL');
 	       	      rmdir(unitat+'\facwin\'+emp_act+'\CENTRAL\'+edit1.text);
                end;

         Ctrl:=False;
         Edit1.text:='';
         Taula.append;
         Dgeneral.CONFTIC.append;
         btnBuscar.enabled:=True;
             Edit1.setfocus;
         end;
   end;
end;


procedure TFrmTienda.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmTienda.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
Taula.close;
TARCEN.close;
SUBCEN.close;
TRABCEN.Close;
TRABAJADOR.close;
Action:=CaFree;
end;


procedure TFrmTienda.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 dbedit3.setfocus
 else
 begin
 Inter:=False;
 TARCEN.Close;
 SUBCEN.close;
 TRABCEN.close;
 end;
end;


procedure TFrmTienda.FormCreate(Sender: TObject);
begin
Ctrl:=false;
dbgrid1.Columns[1].title.caption:=Ms(525)+' '+Ms(125);
dbgrid1.Columns[2].title.caption:=Ms(525)+' Trab.';
dbgrid2.Columns[0].title.caption:=Ms(316);
dbgrid2.Columns[1].title.caption:=Ms(380)+' (700)';
dbgrid3.Columns[0].title.caption:=Ms(10);

Label27.Caption :=Ms(480);
Label23.Caption :='Serie '+Ms(555);
Label24.Caption :='Equiv. '+Ms(125);
Label26.Caption :=Ms(12)+Ms(147);

Label22.Caption := Ms(544);
Label25.Caption := Ms(545);
DBExl.Caption := Ms(543);
DBExc.Caption := Ms(543);
DBtic.Caption := Ms(542);
Label14.Caption := Ms(78);
Label17.Caption := Ms(78);
Label8.Caption := Ms(380)+' '+Ms(159);
Label6.Caption := Ms(37);
Label12.Caption := Ms(38);
Label4.Caption := Ms(40);
Label1.Caption := Ms(78);
Label3.Caption := Ms(2);
caption:=Ms(518);
Label10.caption:=Ms(34)+' '+Ms(401)+' '+Ms(159);
Label20.caption:='Serie '+Ms(362);
Label16.caption:=Ms(520);
trab.caption:=Ms(557);
Conftic.caption:=Ms(249)+' Tiquet';

  edit1.text:='';
Dgeneral.CONFTIC.Open;
Dgeneral.CONFTIC.append;

TRABAJADOR.open;

Taula.open;
Taula.append;

BtnBuscar1.Datasource:= DGeneral.Datacuenta;
	BtnBuscar1.Camps.Add('+0 '+Ms(380));
   	BtnBuscar1.Camps.Add('+1 '+Ms(36));
   	BtnBuscar1.Camps.Add('+2 '+Ms(2));
BtnBuscar1.Field := DGeneral.cuenta.Fields[1];

   BtnBuscar.Datasource:= DataTaula;
   BtnBuscar.Camps.Add('+0 '+Ms(0));
   BtnBuscar.Camps.Add('+1 '+Ms(2));
   BtnBuscar.Field := Taula.Fields[1];

BtnBuscar2.Datasource:= Dgeneral.DataCLI;
BtnBuscar2.Camps.Add('+0 '+Ms(0));
BtnBuscar2.Camps.Add('+1 '+Ms(2));
BtnBuscar2.Field :=Dgeneral.CLIENTES.Fields[1];
Bases.Gserie.First;
Dgeneral.T15PANT.First;

 LAbel11.caption:=Ms(519);
 Sub.Caption:=Ms(380);
 DBmes.Caption:=MS(515);
end;


procedure TFrmTienda.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmTienda.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;



procedure TFrmTienda.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=120) then    //Tecla F9 C.BLATS
 Panel9.visible:=not(panel9.visible);

 if (ORD(key)=113) then
 begin
	 if (btnBuscar.enabled=True) then
    	 btnBuscarClick(Sender)
	 else
         begin
           if (DbeditConta2.Focused) then
            BtnBuscar1.SearchBtnClick(Self);

            if (DbNum1.focused) then
            BtnBuscar2.SearchBtnClick(Self);
         end;
 end;
end;


procedure TFrmTienda.btnBuscarClick(Sender: TObject);
begin
Taula.refresh;
Taula.append;
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmTienda.DBGrid1Exit(Sender: TObject);
begin
keypreview:=True;
end;



procedure TFrmTienda.DBGrid1Enter(Sender: TObject);
begin
keypreview:=False;
end;



procedure TFrmTienda.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if (key=#13) then
begin
if ((Sender as TDBGrid).Datasource.dataset.state=DsEdit)
OR ((Sender as TDBGrid).Datasource.dataset.state=dsInsert)  then
(Sender as TDBGrid).Datasource.dataset.post;

          if ((Sender as TDBGrid).SelectedIndex=(Sender as TDBGrid).FieldCount-1) then
	  begin
          (Sender as TDBGrid).SelectedIndex:=0;
          (Sender as TDBGrid).Perform(wm_KeyDown,vk_down,0)
	  end
          else
         (Sender as TDBGrid).SelectedIndex:=(Sender as TDBGrid).SelectedIndex+1;
end;

if key=#27 then
begin
if pagecontrol1.pages[pagecontrol1.activepage.pageindex].PageIndex = pagecontrol1.PageCount-1 then
grabar
else
begin
pagecontrol1.activepage :=pagecontrol1.pages[pagecontrol1.activepage.pageindex+1];
pagecontrol1.setfocus;
end;
end;
end;



procedure TFrmTienda.BtnBorTarClick(Sender: TObject);
begin
if (TARCEN.State=dsInactive) OR (TARCEN.RecordCount=0) then
Exit;
 if missatge(dbgrid1.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
 TARCEN.Delete;
end;


procedure TFrmTienda.BtnBorCtaClick(Sender: TObject);
begin
if (SUBCEN.State=dsInactive) OR (SUBCEN.RecordCount=0) then
Exit;
 if missatge(dbgrid2.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
 SUBCEN.Delete;
end;



procedure TFrmTienda.DBGrid2KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 BtnBuscar1.SearchBtnClick(Self);
end;


procedure TFrmTienda.BtnCopClick(Sender: TObject);
begin
                if SUBCEN.RecordCount=0 then
                begin
                  while not Dgeneral.GCAJA.eof do
        	  begin
                  SUBCEN.append;
                  SUBCEN.FieldByName('G_COD').asstring:=Dgeneral.GCAJA.fieldbyname('G_COD').asstring;
                  SUBCEN.FieldByName('G_TIE').asstring:= Edit1.Text;
                  SUBCEN.Post;
                      Dgeneral.GCAJA.Next;
                  end;
                end;
end;



procedure TFrmTienda.Edit2Exit(Sender: TObject);
begin
if edit2.text='' then
Exit;
  if missatge('Copiar Tarifa de '+Ms(78)+' '+Edit2.Text+' ?',Ms(105),application,mb_yesno +mb_iconQuestion+mb_defbutton2)<>6 then
  Exit;

  if not dgeneral.TIENDA.Locate('EM_COD',Edit2.text,[]) then
  begin
  Missatge(edit2.text+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
  Edit2.SetFocus;
  Exit;
  end;
Bases.Query1.Close;
Bases.query1.sql.clear;
Bases.Query1.sql.add('SELECT * FROM "'+unitat+'\FACWIN\'+emp_act+'\T49TAR.DB'+'"');
Bases.Query1.sql.add('WHERE (G_TIE='''+edit2.text+''')');
Bases.Query1.open;
       while not Bases.Query1.Eof do
       begin
       TARCEN.append;
       TARCEN.fieldbyname('G_COD').asString:=Bases.Query1.fieldbyname('G_COD').asstring;
       TARCEN.fieldbyname('G_TIE').asString:=edit1.text;
       TARCEN.fieldbyname('G_Cli').asboolean:=Bases.Query1.fieldbyname('G_CLI').asboolean;
       TARCEN.fieldbyname('G_TRA').asboolean:=Bases.Query1.fieldbyname('G_TRA').asboolean;
       TARCEN.Post;
         Bases.Query1.Next;
       end;
Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconInformation);
end;




procedure TFrmTienda.Edit3Exit(Sender: TObject);
begin
if edit3.text='' then
Exit;
  if missatge('Copiar sub. de '+Ms(78)+' '+Edit3.Text+' ?',Ms(105),application,mb_yesno +mb_iconQuestion+mb_defbutton2)<>6 then
  Exit;

  if not dgeneral.TIENDA.Locate('EM_COD',Edit3.text,[]) then
  begin
  Missatge(edit3.text+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
  Edit3.SetFocus;
  Exit;
  end;

Bases.Query1.Close;
Bases.query1.sql.clear;
Bases.Query1.sql.add('SELECT * FROM "'+unitat+'\FACWIN\'+emp_act+'\T49SUB.DB'+'"');
Bases.Query1.sql.add('WHERE (G_TIE='''+edit3.text+''')');
Bases.Query1.open;
       while not Bases.Query1.Eof do
       begin
       SUBCEN.append;
       SUBCEN.fieldbyname('G_COD').asString:=Bases.Query1.fieldbyname('G_COD').asstring;
       SUBCEN.fieldbyname('G_TIE').asString:=edit1.text;
       SUBCEN.fieldbyname('G_CV').asString:=Bases.Query1.fieldbyname('G_CV').asstring;
       SUBCEN.Post;
         Bases.Query1.Next;
       end;
Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconInformation);
end;



procedure TFrmTienda.Btnbuscar2Click(Sender: TObject);
begin
dgeneral.CLIENTES.Refresh;
btnbuscar2.SearchBtnClick(Self);
end;



procedure TFrmTienda.TRABCENBeforePost(DataSet: TDataSet);
begin
if (TRABCEN.fieldbyname('G_COD').asstring='') then
begin
TRABCEN.cancel;
sysutils.abort;
end;
   if (TRABCEN.state=dsInsert) then
   TRABCEN.fieldbyname('G_TIE').asString:= Edit1.Text;
end;



procedure TFrmTienda.BtnTborClick(Sender: TObject);
begin
if (TRABCEN.State=dsInactive) OR (TRABCEN.RecordCount=0) then
Exit;
 if missatge(dbgrid3.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
 TRABCEN.Delete;
end;



procedure TFrmTienda.TARCENBeforePost(DataSet: TDataSet);
begin
if (TARCEN.fieldbyname('G_COD').asstring='') then
begin
Missatge('Tarifa '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
TARCEN.cancel;
sysutils.abort;
end;
   if (TARCEN.state=dsInsert) then
   TARCEN.fieldbyname('G_TIE').asString:=edit1.text;
end;



procedure TFrmTienda.SUBCENBeforePost(DataSet: TDataSet);
begin
if (SUBCEN.fieldbyname('G_COD').asstring='') then
begin
SUBCEN.cancel;
sysutils.abort;
end;

if (SUBCEN.state=DsEdit) then
if (SUBCEN.fieldbyname('G_CV').asstring='')
   or not (Dgeneral.CUENTA.Locate('G_COD',SUBCEN.fieldbyname('G_CV').asstring,[])) then
begin
Missatge(mS(380)+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
SUBCEN.cancel;
sysutils.abort;
end;
   if (SUBCEN.state=dsInsert) then
   SUBCEN.fieldbyname('G_TIE').asString:= copy(SUBCEN.Filter,pos('=',SUBCEN.Filter)+1,6);
end;



procedure TFrmTienda.BtnLogoClick(Sender: TObject);
begin
   if Imagen1.execute then
  DGeneral.ConfTic.fieldbyname('em_logo').Asstring:=imagen1.filename;
end;

end.

