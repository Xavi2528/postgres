unit GProveed;

interface

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, DBTables, DB, DBEditConta, Dbnum,Printers,
  Mask, DBCtrls, buscar1, utils, Grids, DBGrids, ComCtrls, BDE, DBEdate,
  ExtDlgs, TeeProcs, TeEngine, Chart, DbChart, Series,ShellApi;


  type
  TFrmGprov = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnTools: TSpeedButton;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    btnSalir: TSpeedButton;
    BtnCancel: TSpeedButton;
    DBEdit2: TDBEdit;
    Label7: TLabel;
    btnBuscar: Tbuscar1;
    DataTaula: TDataSource;
    Taula: TTable;
    btnBuscar1: Tbuscar1;
    DBEditConta1: TDBEditConta;
    Label13: TLabel;
    Edit1: TEdit;
    Label1: TLabel;
    DBEdit3: TDBEdit;
    Label3: TLabel;
    Label14: TLabel;
    DBEdit14: TDBEdit;
    DBEdit6: TDBEdit;
    Label6: TLabel;
    DBEdit11: TDBEdit;
    Label12: TLabel;
    Label4: TLabel;
    DBEdit1: TDBEdit;
    DBEdit4: TDBEdit;
    Label2: TLabel;
    Label5: TLabel;
    DBEdit5: TDBEdit;
    DBEdit10: TDBEdit;
    Label8: TLabel;
    Label9: TLabel;
    DBEdit8: TDBEdit;
    DBEdit9: TDBEdit;
    DBEdit7: TDBEdit;
    Label10: TLabel;
    DBEdit12: TDBEdit;
    Label16: TLabel;
    PAgeControl1: TPageControl;
    vendes: TTabSheet;
    Label54: TLabel;
    Btnbuscar2: Tbuscar1;
    Label17: TLabel;
    DBPag: TDBLookupComboBox;
    DBNum6: TDBNum;
    DBNum2: TDBNum;
    DbRebut: TDBCheckBox;
    DBVer: TDBCheckBox;
    DBtotal: TDBCheckBox;
    DBEditConta2: TDBEditConta;
    Mtel: TTabSheet;
    Panel5: TPanel;
    BtnBorraTel: TSpeedButton;
    DBGrid2: TDBGrid;
    DbFabrica: TDBCheckBox;
    Label11: TLabel;
    DBNum1: TDBNum;
    Label18: TLabel;
    DBEditConta3: TDBEditConta;
    Btnbuscar3: Tbuscar1;
    Label19: TLabel;
    DBCen: TDBLookupComboBox;
    Label57: TLabel;
    AVISOT: TTable;
    DataAvisot: TDataSource;
    DBEditDate2: TDBEditDate;
    Label39: TLabel;
    DBEditDate1: TDBEditDate;
    Label24: TLabel;
    DBOb: TDBCheckBox;
    TabF: TTabSheet;
    TabFra: TTabSheet;
    DBOrden: TDBLookupComboBox;
    Label53: TLabel;
    Label22: TLabel;
    DBAlbRes: TDBLookupComboBox;
    Label30: TLabel;
    DBFact: TDBLookupComboBox;
    DBGrid1: TDBGrid;
    DBGrid3: TDBGrid;
    TabG: TTabSheet;
    DBChart1: TDBChart;
    Series1: TBarSeries;
    DBSerie: TDBLookupComboBox;
    Label36: TLabel;
    BtnPdf: TSpeedButton;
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
    procedure btnToolsClick(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnBuscarClick(Sender: TObject);
    procedure btnBuscar1Click(Sender: TObject);
    procedure TaulaAfterPost(DataSet: TDataSet);
    procedure DBCenExit(Sender: TObject);
    procedure AVISOTBeforePost(DataSet: TDataSet);
    procedure AVISOTAfterPost(DataSet: TDataSet);
    procedure DBGrid2Enter(Sender: TObject);
    procedure DBGrid2Exit(Sender: TObject);
    procedure DBGrid2KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBGrid2KeyPress(Sender: TObject; var Key: Char);
    procedure BtnBorraTelClick(Sender: TObject);
    procedure DBGrid1CellClick(Column: TColumn);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnPdfClick(Sender: TObject);
  private
    { Private declarations }
    lock,Inter:Boolean;
    Ctrl,buscar: Boolean;
    Taula1: TTable;
    TelNum:Integer;
    num_enc:string;
    TaulaCl:TTable;
    procedure Grabar;
    procedure CreaQuery;
  public
    { Public declarations }
  end;

var
    FrmGprov: TFrmGprov;

implementation

{$R *.DFM}
uses idiomas,DataBases,DmGeneral,RepCli1,RepGrup, DmContab,Ucrear, ListPago,
  DmCompra;


procedure TFrmGprov.control(Sender: TObject);
var
mes:Integer;
begin
if Ctrl then
Exit;
   Ctrl:=true;
   lock:=false;
   buscar:=false;
   btnBuscar.enabled:=False;
   Dbgrid1.Enabled:=False;
  Taula.refresh;

   if trim(edit1.text)<>'' then
   buscar:= Taula.locate('G_COD',Edit1.text,[]);

    if buscar then
    begin
           try
           Taula.edit;
           AVISOT.open;
           AVISOT.filter:=AVISOT.fieldbyname('G_CLI').FieldName+'='+Edit1.Text+' AND G_TIP=2';
           Panel5.enabled:=True;
           except
             begin
             Missatge(Ms(0)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
             lock:=True;
             end;
           end;

            try
            Bases.query3.close;
            Bases.Query3.sql.clear;
            Bases.Query3.sql.add('SELECT * FROM facmc');
            Bases.Query3.sql.add('where ALB_CLI='+Edit1.Text);
            Bases.Query3.SQL.Add('Order by ALB_FEC,ALB_SERIE,ALB_NUM');
            Bases.Query3.open;

            Bases.TMPHOR.close;           //ho fa per mesos grafic
            Bases.TMPHOR.EmptyTable;
            Bases.TMPHOR.Open;
             for mes:=1 to 12 do
             begin
             Bases.TMPHOR.append;
             Bases.TMPHOR.fieldbyname('TPV_DOC').asinteger:=mes;
             Bases.TMPHOR.fieldbyname('G_DES').asstring:=Ms(12+mes);
             Bases.TMPHOR.post;
             end;
            	   while not (Bases.Query3.eof) do
        	   begin
                      mes:=strtoint(copy(Bases.Query3.fieldbyname('ALB_FEC').asstring,4,2));
                   Bases.TMPHOR.locate('TPV_DOC',mes,[]);
                   Bases.TMPHOR.edit;
                   Bases.TMPHOR.fieldbyname('TPV_CAN1').asfloat:= Bases.TMPHOR.fieldbyname('TPV_CAN1').asfloat+Bases.Query3.fieldbyname('ALB_PTS').asfloat;
                   Bases.TMPHOR.post;
                         Bases.Query3.Next;
                   end;

              DbChart1.Visible:=True;
              DBChart1.Title.Text[0]:= Ms(565);
              DBChart1.Series[0].YValues.ValueSource:='TPV_CAN1';
              DBChart1.Series[0].DataSource:=Bases.TMPHOR;
              DBChart1.Series[0].XLabelsSource:='G_DES';

              Dbgrid1.Enabled:=True;
              Bases.Query3.first;
              Creaquery;
            except
            end;
    end
    else
       begin
       Taula.append;
         dGeneral.GCENTRO.First;
       Taula.fieldbyname('cli_cen').asstring:=dGeneral.GCENTRO.fieldbyname('g_cod').asstring;
       Taula.fieldbyname('CLI_For').asstring:='1';
       Taula.fieldbyname('cli_REB').asBoolean:=True;
       Taula.fieldbyname('G_CTD').asstring:='606000000';
       Taula.fieldbyname('G_PAR').asstring:='600000000';
       Taula.fieldbyname('G_REQ').asBoolean:=False;
       Taula.fieldbyname('G_MAT').asBoolean:=True;
       Taula.fieldbyname('G_al').asstring:= datetostr(date);
       Taula.fieldbyname('G_IMPC').asstring:='7';
       Taula.fieldbyname('G_IMPA').asstring:='21';
       Taula.fieldbyname('G_IMPF').asstring:='7';
       end;
end;


procedure TFrmGprov.CreaQuery;
begin
if not Dbgrid1.Enabled then
Exit;

 Bases.ALBTMP.close;
 Bases.ALBTMP.EmptyTable;
 Bases.ALBTMP.Open;

Dbgrid1.Refresh;
num_enc:=Bases.Query3.FieldByName('ALB_CLAVE').asstring;

TaulaCl.Refresh;
    if (TaulaCl.Locate('LIN_CLAVE',num_enc,[])) then
    begin
       while (TaulaCl.FieldByName('LIN_CLAVE').AsString = num_enc) and not (TaulaCl.eof) do
       begin
       Bases.ALBTMP.append;
       Bases.ALBTMP.FieldByName('LIN_CLAVE').AsString:= num_enc;
       Bases.ALBTMP.FieldByName('LIN_FEC').AsString:= TaulaCl.FieldByName('LIN_fec').AsString;
       Bases.ALBTMP.FieldByName('LIN_ART').AsString:= TaulaCl.FieldByName('LIN_ART').AsString;
       Bases.ALBTMP.FieldByName('LIN_DES').AsString:= TaulaCl.FieldByName('LIN_DES').AsString;
       Bases.ALBTMP.FieldByName('LIN_UNI').AsString:= TaulaCl.FieldByName('LIN_UNI').AsString;
       Bases.ALBTMP.FieldByName('LIN_TOT4').AsString:= TaulaCl.FieldByName('LIN_ENV').AsString;
       Bases.ALBTMP.FieldByName('LIN_CAN').AsString:= TaulaCl.FieldByName('LIN_CAN').AsString;
       Bases.ALBTMP.FieldByName('LIN_PRE').AsString:= TaulaCl.FieldByName('LIN_PRE').AsString;
       Bases.ALBTMP.FieldByName('LIN_DTO').AsString:= TaulaCl.FieldByName('LIN_DTO').AsString;
       Bases.ALBTMP.FieldByName('LIN_IMP').AsString:= TaulaCl.FieldByName('LIN_IMP').AsString;
       Bases.ALBTMP.Post;
	   TaulaCl.Next;
       end;
   end;
Bases.ALBTMP.First;
end;



procedure TFrmGprov.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmGprov.Grabar;
var
num:string;
button:integer;
begin
button:=0;
	if (Ctrl) and not(lock) and (trim(Dbedit3.Text)<>'') then
	begin
           if Inter then
   	   button:=6
           else
	   button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconexclamation);
   	end;

   	 if Button = 6 then
   	 begin
	        if not buscar then
	        begin
		Taula1.Refresh;
                    if Edit1.text='' then
                    begin
	       	    Taula1.last;
    		    num:=inttostr(Taula1.FieldByName('G_COD').asinteger+1);
	            Edit1.text:=num;
                    end
                    else
                    begin
       	                if Taula1.locate('G_COD',edit1.text,[]) then
    	                begin
	                Button:=0;
                	Missatge('Clave Primaria Existente',Ms(105),Application, mb_ok+mb_iconstop);
                    	end;
                    end;
                end;

                if button=6 then
                begin
                Taula.fieldbyname('G_COD').asstring:=edit1.text;
                     if (DbeditConta1.Text='') or (length(trim(DbeditConta1.Text))<9) then
                     DbeditConta1.Text:=DbeditConta1.NumeroConta('400+'+Edit1.text);
	        Taula.post;
                end;
	 end;
	 if button<>6 then
    	 Taula.Cancel;
Ctrl:=false;
Edit1.text:='';
btnBuscar.enabled:=True;
Edit1.setfocus;
end;


procedure TFrmGprov.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmGprov.BtnAnularClick(Sender: TObject);
begin
  if (TRIM(Edit1.text)<>'') and  (Ctrl=true) and (not lock) and  (Taula.recordCount>0) then
    begin
	 if missatge(Ms(0)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
         AbreData( TDMConta,DMConta);
	     if (DMconta.Saldos.locate('G_COD',DBeditConta1.Text,[])) or (DGeneral.Artprov.Locate('ART_PROV',Edit1.text,[])) then
             Missatge(Ms(113),Ms(105),Application, mb_ok+mb_iconstop)
             else
             Taula.Delete;
         CierraData(DMConta);

       	       Ctrl:=False;
	       Edit1.text:='';
	       btnBuscar.enabled:=True;
	       Edit1.setfocus;
          end;
      end;
end;

procedure TFrmGprov.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmGprov.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
Taula.close;
AVISOT.close;
 CierraData(DmCompras);
Action:=CaFree;
end;



procedure TFrmGprov.Edit1Enter(Sender: TObject);
begin
 if Ctrl then    //ha passat per la funció Control
 dbedit3.setfocus
 else
 begin
 Inter:=False;
  AVISOT.close;
  Panel5.enabled:=False;
  pagecontrol1.activepage := pagecontrol1.pages[0];
  Bases.query3.close;
  Bases.ALBTMP.close;
  DbChart1.Visible:=False;
  Taula.append;
 end;
end;


procedure TFrmGprov.FormCreate(Sender: TObject);
var
i:Integer;
begin
AbreData( TDMcompras,DMCompras);
TaulaCl:= Dmcompras.FACML;

dbgrid1.Columns[3].title.Caption:=Uppercase(Ms(197));
dbgrid3.Columns[1].title.Caption:=Ms(34);
dbgrid3.Columns[2].title.Caption:=Ms(159);
dbgrid3.Columns[4].title.Caption:=Ms(200);
dbgrid3.Columns[5].title.Caption:=Ms(202);
dbgrid3.Columns[6].title.Caption:=Ms(49);

Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

Ctrl:=false;

Tabg.Caption := Ms(599);
TabF.Caption := Ms(298);
Label53.Caption := Ms(319);
Label24.caption:=Ms(197)+' Alta';
Label39.caption:=Ms(197)+' '+Ms(498);
Label1.Caption := Ms(0);
Label3.Caption := Ms(36);
Label14.Caption := Ms(2);
Label4.Caption := Ms(37);
caption:=Ms(284);
Label13.caption:=Ms(380);
Label11.caption:=Ms(49);
Label12.caption:=Ms(145);
Label18.caption:=Ms(380)+' '+Ms(49);
Label54.caption:=Ms(186)+Ms(43);
Label19.caption:=Ms(223);
Label57.caption:=Ms(417);

vendes.caption:=Ms(12)+'Factura';
DBFabrica.caption:=Ms(51);
DBrebut.caption:='Crear '+Ms(413);
DBtotal.caption:=Ms(411);
DBVer.caption:=Ms(456);
MTel.caption := Ms(471);
Label2.caption:=Ms(38);
Label8.Caption:=Ms(39);
Label5.caption:=Ms(40);
Label9.caption:=Ms(42);

  edit1.text:='';
    Taula.open;
   BtnBuscar.Datasource:= DataTaula;
   BtnBuscar.Camps.Add('+0 '+Ms(0));
   BtnBuscar.Camps.Add('+1 '+Ms(36));
   BtnBuscar.Camps.Add('+2 '+Ms(2));
   BtnBuscar.Camps.Add('+14 '+Ms(380));
   BtnBuscar.Field := Taula.Fields[1];

   BtnBuscar1.Datasource:= DGeneral.Datacuenta;
   BtnBuscar1.Camps.Add('+0 '+Ms(380));
   BtnBuscar1.Camps.Add('+1 '+Ms(36));
   BtnBuscar1.Camps.Add('+2 '+Ms(2));
   BtnBuscar1.Field := DGeneral.cuenta.Fields[1];

     dbgrid2.Columns[0].title.Caption:=Ms(2);
     dbgrid2.Columns[1].title.caption:=Ms(42);
     dbgrid2.Columns[2].title.caption:=Ms(173);

Taula1:=dGeneral.Proveed;
AVISOT.TableName := unitat+'\facwin\AVISOT.db';
AVISOT.Open;
end;



procedure TFrmGprov.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmGprov.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;



procedure TFrmGprov.btnToolsClick(Sender: TObject);
var
button:integer;
camp1:string;
aQRepCliGeneral:TQRepCliGeneral;
begin
  FrmListPAgo:=TFrmListPago.create(self);
  FrmListPAgo.caption:=caption;
  FrmListPAgo.tipo:=2;
       	   with FrmListPAgo do
	   try
           checkBox2.visible:=false;
	   showmodal;
	   finally
           button:=opcion;
           camp1:=Taula.fields[Radio1.ItemIndex].fieldname;
	   free;
	   end;
if button=3 then
Exit;
   Bases.Querycli.close;
   Bases.QueryCli.sql.clear;
   Bases.queryCli.sql.add('select G_COD As cli_cod,G_DES as cli_raz,G_PER as CLI_PER,G_PRO as CLI_PRO,g_nom as cli_nom,g_dom as cli_dom, G_dni As cli_dni,g_te1 as cli_te1,G_CPO as cli_cpo,g_pob as cli_pob FROM '+ Taula.tablename+' order by '+camp1);
   Bases.Querycli.Open;
           aQRepcliGeneral:=TQRepcliGeneral.Create(nil);
           aQRepcliGeneral.PrinterSettings.PrinterIndex:=ImpLis;
           aQRepcliGeneral.Qrlabel1.caption:=Ms(282)+caption;

        	with aQRepCliGeneral do
	        begin
                ReportTitle:=caption;
                QrExpr1.Expression:='';
                Qrlabel4.caption:=Ms(38);
	        Qrlabel8.caption:=Ms(79);
	        Qrlabel9.caption:=Ms(36);
	        Qrlabel13.caption:=Ms(37);
	        Qrlabel5.caption:=nom_act;
	           if button=1 then
                   begin
     		   Print;
     		   free;
                   end
       	           else
                   begin
                   Preview; //per Pantalla
	     	   free;
	           application.ProcessMessages;
                   end;
               end;
end;


procedure TFrmGprov.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 begin
 	if (btnBuscar.enabled=True) then
	 btnBuscarClick(Sender)
        else
        begin
	 if (btnBuscar1.enabled=True) then
	 btnBuscar1Click(Sender);
        end;
 end;
end;


procedure TFrmGprov.btnBuscarClick(Sender: TObject);
begin
Taula.refresh;
Taula.append;
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmGprov.btnBuscar1Click(Sender: TObject);
begin
dgeneral.cuenta.refresh;
btnbuscar1.SearchBtnClick(Self);
end;


procedure TFrmGprov.TaulaAfterPost(DataSet: TDataSet);
begin
if (Taula.fieldbyname('CLI_REB').asBoolean) then
Dgeneral.GrabarConta(Taula,taula.fieldbyname('CLI_CON').asString);
end;


procedure TFrmGprov.DBCenExit(Sender: TObject);
begin
pagecontrol1.activepage :=pagecontrol1.pages[pagecontrol1.activepage.pageindex+1];
pagecontrol1.setfocus;
end;

        
procedure TFrmGprov.AVISOTBeforePost(DataSet: TDataSet);
begin
if AVISOT.state=dsInsert then
try
Bases.AVISOT.Refresh;
Bases.Query1.close;           //Busca l'ùltim número arxiu Telèfons
Bases.Query1.sql.clear;
Bases.Query1.sql.add('SELECT G_COD FROM "'+unitat+'\Facwin\AVISOT.db"');
Bases.query1.sql.add('ORDER BY G_COD desc');
Bases.Query1.open;

AVISOT.fieldbyname('G_COD').asInteger:= Bases.Query1.fieldbyname('G_COD').AsInteger+1;
   INC(TelNum);
AVISOT.fieldbyname('G_CLI').asString:=Edit1.Text;
AVISOT.fieldbyname('G_TIP').asString:='2';
except
AVISOT.cancel;
sysutils.abort;
end;
end;


procedure TFrmGprov.AVISOTAfterPost(DataSet: TDataSet);
begin
DbiSavechanges(AVISOT.handle);
AVISOT.Refresh;
end;



procedure TFrmGprov.DBGrid2Enter(Sender: TObject);
begin
keypreview:=False;
end;

procedure TFrmGprov.DBGrid2Exit(Sender: TObject);
begin
keypreview:=True;
(Sender as TDBGrid).refresh;
end;


procedure TFrmGprov.DBGrid2KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (key=45) then      { ******* Tecla Ins *******}
 key:=0;
end;


procedure TFrmGprov.DBGrid2KeyPress(Sender: TObject; var Key: Char);
begin
if (key=#13) then
begin
if (AVISOT.state=dsInsert) and (AVISOT.fieldbyname('G_NOM').asString<>'')
   or (AVISOT.state=DsEdit) then
AVISOT.Post;

if (Sender as TDBGrid).SelectedIndex=(Sender as TDBGrid).FieldCount-1 then
begin
(Sender as TDBGrid).SelectedIndex:=0;
(Sender as TDBGrid).Perform(wm_KeyDown,vk_down,0)
end
else
(Sender as TDBGrid).SelectedIndex:=(Sender as TDBGrid).SelectedIndex+1;
end;
    if (key = #27) then
    grabar;
end;



procedure TFrmGprov.BtnBorraTelClick(Sender: TObject);
begin
if (Edit1.Text='') or (AVISOT.recordcount=0) or not (dbgrid2.focused) then
Exit;
    if missatge(dbgrid2.fields[1].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
    AVISOT.Delete;
end;


procedure TFrmGprov.DBGrid1CellClick(Column: TColumn);
begin
CreaQuery;
end;

procedure TFrmGprov.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
CreaQuery;
end;


procedure TFrmGprov.BtnPdfClick(Sender: TObject);
var
  i:HWND;
   Ruta_Pdf: string;
begin
Ruta_Pdf:= Bases.Empresa.fieldbyname('EM_PDF').asstring+'\P'+edit1.text+'.PDF';
i := ShellExecute(Handle,'open',  Pchar(Ruta_Pdf),  nil, nil,SW_SHOW);

  if (i < 32) then
  Missatge(Ruta_Pdf+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconExclamation);
end;


end.

