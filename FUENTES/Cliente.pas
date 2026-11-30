unit Cliente;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, Dbnum, DBGrids, DBEditConta, buscar1,  DBEdate,
  ExtDlgs,Variants, TeEngine, Series, TeeProcs, Chart, DbChart;

type
  TFrmcliente = class(TForm)
    Panel2: TPanel;
    Alta: TDBEdit;
    Edit1: TEdit;
    Label1: TLabel;
    DBEdit1: TDBEdit;
    DBEdit2: TDBEdit;
    DBEdit3: TDBEdit;
    DBEdit4: TDBEdit;
    DBEdit5: TDBEdit;
    DBEdit6: TDBEdit;
    DBEdit7: TDBEdit;
    DBEdit8: TDBEdit;
    DBEdit9: TDBEdit;
    PAgeControl1: TPageControl;
    vendes: TTabSheet;
    grups: TTabSheet;
    Label2: TLabel;
    Label3: TLabel;
    Label4: TLabel;
    Label5: TLabel;
    Label6: TLabel;
    Label7: TLabel;
    DBEdit31: TDBEdit;
    Label10: TLabel;
    Label11: TLabel;
    Label8: TLabel;
    Label15: TLabel;
    DBNum1: TDBNum;
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    btnSalir: TSpeedButton;
    Label16: TLabel;
    DBEdit10: TDBEdit;
    DBEdit11: TDBEdit;
    Label17: TLabel;
    Label20: TLabel;
    Label25: TLabel;
    Checkreq: TDBCheckBox;
    Label27: TLabel;
    DBLookupComboBox2: TDBLookupComboBox;
    Label28: TLabel;
    banco: TTabSheet;
    Festiu: TDBRadioGroup;
    ComboGfact: TDBLookupComboBox;
    Label18: TLabel;
    Label32: TLabel;
    Label33: TLabel;
    DBNum4: TDBNum;
    DBNum5: TDBNum;
    GDes: TTabSheet;
    Label13: TLabel;
    btnBuscar: Tbuscar1;
    BtnCancel: TSpeedButton;
    DBLookupComboBox4: TDBLookupComboBox;
    DBEdit14: TDBEdit;
    Label12: TLabel;
    Label14: TLabel;
    dbcombocli: TDBLookupComboBox;
    Label21: TLabel;
    Label31: TLabel;
    DBCheckBox1: TDBCheckBox;
    DBCheckBox2: TDBCheckBox;
    Bevel1: TBevel;
    btnborraGrup: TSpeedButton;
    DBLookupComboBox7: TDBLookupComboBox;
    Label46: TLabel;
    DBLookupComboBox8: TDBLookupComboBox;
    Label47: TLabel;
    DBLookupComboBox9: TDBLookupComboBox;
    Label48: TLabel;
    CheckFes: TDBCheckBox;
    DBEdit16: TDBEdit;
    Label49: TLabel;
    Label9: TLabel;
    Label50: TLabel;
    DBEdit17: TDBEdit;
    DBEdit18: TDBEdit;
    DBEdit19: TDBEdit;
    Label51: TLabel;
    Label54: TLabel;
    DBNum2: TDBNum;
    DBNum6: TDBNum;
    btnBuscar1: Tbuscar1;
    DBEditConta1: TDBEditConta;
    DBEditConta3: TDBEditConta;
    Btnbuscar2: Tbuscar1;
    Label56: TLabel;
    Label57: TLabel;
    DBcentro: TDBLookupComboBox;
    CheckImp: TDBCheckBox;
    DBGCliVen: TDBLookupComboBox;
    Label19: TLabel;
    Mtel: TTabSheet;
    Panel5: TPanel;
    DBGrid2: TDBGrid;
    BtnBorraTel: TSpeedButton;
    DBPAGO: TDBLookupComboBox;
    Label26: TLabel;
    DbRebut: TDBCheckBox;
    checkinc: TDBCheckBox;
    DBALBC: TDBCheckBox;
    DBEditDate2: TDBEditDate;
    Label39: TLabel;
    DBEditDate1: TDBEditDate;
    Label24: TLabel;
    Panel1: TPanel;
    DBGrid1: TDBGrid;
    DBTar: TDBLookupComboBox;
    Label37: TLabel;
    Label38: TLabel;
    DBEsp: TDBLookupComboBox;
    TabEsp: TTabSheet;
    Panel6: TPanel;
    BtnBorTar: TSpeedButton;
    DBGrid3: TDBGrid;
    Panel7: TPanel;
    Edit2: TEdit;
    Label40: TLabel;
    BtnBuscar3: Tbuscar1;
    BtnAlta: TSpeedButton;
    Edit3: TEdit;
    Moneda: TTabSheet;
    Label29: TLabel;
    Label30: TLabel;
    Label34: TLabel;
    Label35: TLabel;
    Label52: TLabel;
    Label53: TLabel;
    Label22: TLabel;
    Label23: TLabel;
    DBCopAlb: TDBComboBox;
    DBCopFac: TDBComboBox;
    DBcliImp: TDBRadioGroup;
    DBFact: TDBLookupComboBox;
    DBalb: TDBLookupComboBox;
    DBOrden: TDBLookupComboBox;
    DBCopOrd: TDBComboBox;
    Panel4: TPanel;
    Label55: TLabel;
    DBNum3: TDBNum;
    DBimp2: TDBLookupComboBox;
    DBAlbRes: TDBLookupComboBox;
    DBCopR: TDBComboBox;
    DBNum7: TDBNum;
    DBNum8: TDBNum;
    TabG: TTabSheet;
    DBChart1: TDBChart;
    Series1: TBarSeries;
    DBoB: TDBCheckBox;
    DBSerie: TDBLookupComboBox;
    Label36: TLabel;
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure CheckvalExit(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit1Enter(Sender: TObject);
    procedure DBNum2Exit(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1Enter(Sender: TObject);
    procedure DBGrid1Exit(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure DBHojaKeyPress(Sender: TObject; var Key: Char);
    procedure btnborraGrupClick(Sender: TObject);
    procedure DBNum3Exit(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure DBEditConta2Enter(Sender: TObject);
    procedure DBEditConta2Exit(Sender: TObject);
    procedure btnBuscar1Click(Sender: TObject);
    procedure DBEditConta3Enter(Sender: TObject);
    procedure DBEditConta3Exit(Sender: TObject);
    procedure dBSERIEKeyPress(Sender: TObject; var Key: Char);
    procedure DBLookupComboBox2KeyPress(Sender: TObject; var Key: Char);
    procedure BtnBorraTelClick(Sender: TObject);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBEspKeyPress(Sender: TObject; var Key: Char);
    procedure ARTPREUBeforeEdit(DataSet: TDataSet);
    procedure Edit2KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBGrid3Enter(Sender: TObject);
    procedure DBGrid3Exit(Sender: TObject);
    procedure DBGrid3KeyPress(Sender: TObject; var Key: Char);
    procedure DBEspExit(Sender: TObject);
    procedure BtnBorTarClick(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure BtnAltaClick(Sender: TObject);
    procedure Edit2Enter(Sender: TObject);
    procedure Edit3Enter(Sender: TObject);
    procedure Edit2Exit(Sender: TObject);
  private
    { Private declarations }
    anterior,NomDSource: string;
   pv_Ant:real;
    DSource: TDatasource;
    Camp,tari: string;
    Taula: TTable;
    Inter:Boolean;
    procedure Grabar;
    procedure VerEspecial(tarifa:string);
  public
    { Public declarations }
  end;

var
   Frmcliente: TFrmcliente;
   Ctrl,buscar,lock:boolean;	{ var. que hem diu si El client està bloquejat }

implementation

{$R *.DFM}
uses  Idiomas, DataBases,Ucrear, DmCliente, DmGeneral,DMcontab;


procedure TFrmcliente.control(Sender: TObject);
Var
mes:integer;
begin
if Ctrl then
Exit;
anterior:='0';
   Ctrl:=true;
   lock:=False;
   btnBuscar.enabled:=False;
   buscar:=False;
DbEsp.KeyValue:=-1;

   Taula.refresh;
   if trim(edit1.text)<>'' then
   buscar:= Taula.locate(camp,edit1.text,[]);

   if buscar then
   begin
   Label13.Caption := Ms(125)+' '+ EDit1.text;
        try
        Taula.edit;

          if (Taula.fieldbyname('CLI_ESP').asstring<>'') 
             and (Taula.fieldbyname('CLI_ESP').asstring<>'-1') then
          begin
          DbEsp.KeyValue:=Taula.fieldbyname('CLI_ESP').asstring;
          VerEspecial(DbEsp.KeyValue);
          end;
          
             if Taula.fieldbyname('CLI_BLAN').asstring<>'' then
             anterior:=Taula.fieldbyname('CLI_BLAN').asstring;
  	    { Grupos Cliente }
	 Dcliente.CliGru.open;
	 Dcliente.CliGru.filter:=Dcliente.CliGru.fieldbyname('G_cli').FieldName+'='+Edit1.Text;
	 Panel1.enabled:=True;
     	    { Telèfon Client }
	 Dcliente.AVISOT.open;
	 Dcliente.AVISOT.filter:=Dcliente.AVISOT.fieldbyname('G_CLI').FieldName+'='+Edit1.Text+' AND G_TIP=1';
             Dcliente.CliTel:= Edit1.Text;
	 Panel5.enabled:=True;

            try           //no tocar
            Bases.TMPHOR.close;           //GRAFIC ho fa per mesos grafic
            Bases.TMPHOR.EmptyTable;
            Bases.TMPHOR.Open;
             for mes:=1 to 12 do
             begin
             Bases.TMPHOR.append;
             Bases.TMPHOR.fieldbyname('TPV_DOC').asinteger:=mes;
             Bases.TMPHOR.fieldbyname('G_DES').asstring:=Ms(12+mes);
             Bases.TMPHOR.post;
             end;
            Bases.query3.close;
            Bases.Query3.sql.clear;
            Bases.Query3.sql.add('SELECT ALB_FEC,ALB_PTS FROM ALBCAB where ALB_CLI='+Edit1.Text);
            Bases.Query3.sql.add('AND (ALB_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate('01/01/'+any_Act))+'")');
            Bases.Query3.sql.add('AND (ALB_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate('31/12/'+any_Act))+'")');
            Bases.Query3.SQL.Add('Order by ALB_FEC');
            Bases.Query3.open;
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
              DBChart1.Series[0].YValues.ValueSource:='TPV_CAN1';
              DBChart1.Series[0].DataSource:=Bases.TMPHOR;
              DBChart1.Series[0].XLabelsSource:='G_DES';
              except
              end;
              
         except
         begin
  	 Missatge(Ms(125)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
         lock:=True;
         end;
    end;
end
else
begin
 Label13.Caption := 'Alta '+Ms(125);
Taula.append;
dGeneral.FPago.first;
dGeneral.GFact.first;
dGeneral.GCENTRO.First;
dGeneral.ARTNOMT.first;
   Taula.fieldbyname('cli_al').asstring:= datetostr(date);
   Taula.fieldbyname('cli_gru').asstring:=dGeneral.GFact.fieldbyname('g_cod').asstring;
   Taula.fieldbyname('cli_For').asstring:=dGeneral.FPago.fieldbyname('g_cod').asstring;
   Taula.fieldbyname('cli_cen').asstring:=dGeneral.GCENTRO.fieldbyname('g_cod').asstring;
   Taula.fieldbyname('cli_tar').asstring:=dGeneral.ARTNOMT.fieldbyname('g_cod').asstring;
   Taula.fieldbyname('cli_cop').asstring:='1';
   Taula.fieldbyname('cli_ncop').asstring:='1';
   Taula.fieldbyname('cli_ncop1').asstring:='1';
   Taula.fieldbyname('cli_nce').asstring:='1';
   Taula.fieldbyname('cli_impe').asstring:='5';
   Taula.fieldbyname('cli_impa').asstring:='1';
   Taula.fieldbyname('cli_impf').asstring:='3';
   Taula.fieldbyname('cli_impR').asstring:='23';
   Taula.fieldbyname('cli_ncopR').asstring:='1';
   Taula.fieldbyname('cli_dtot').asBoolean:=True;
   Taula.fieldbyname('cli_dtog').asBoolean:=False;
   Taula.fieldbyname('cli_alb').asBoolean:=True;
   Taula.fieldbyname('cli_inc').asBoolean:=True;
   Taula.fieldbyname('cli_req').asBoolean:=False;
   Taula.fieldbyname('cli_REB').asBoolean:=True;
   Taula.fieldbyname('cli_IALB').asBoolean:=True;
   Festiu.Itemindex:=0;
   end;
if DbCliImp.itemIndex=-1 then
dbcliImp.Itemindex:=0;
end;



procedure TFrmcliente.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmcliente.Grabar;
var
button:integer;
num:string;
begin
   button:=0;
	if (Ctrl=true) and not(lock) and (trim(dbedit31.Text)<>'') then
	begin
       if Inter then
   	   button:=6
       else
	   button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconexclamation);
   	end;

 if Button = 6 then
 begin
        if buscar =false then
        begin
        dGeneral.clientes.refresh;
        dGeneral.clientes.last;
        num:=inttostr(dGeneral.clientes.FieldByName('cli_cod').asinteger+1);
 	       	if trim(edit1.text)='' then      //No hi ha Codi
                begin
        	edit1.text:=num;
	           	if length(num)>6 then
        	        begin
                	missatge('Error '+Ms(0)+' >6',Ms(105),application,mb_ok +mb_iconHand);
		        button:=0;
        	        end;
                 end;
        end;

	 if Button = 6 then
         begin
          alta.text:=edit1.text;
          Taula.fieldbyname('CLI_ESP').asinteger:=DbEsp.KeyValue;
                   if (DbeditConta1.Text='') or (length(trim(DbeditConta1.Text))<9) then
		   DbeditConta1.Text:=DbeditConta1.NumeroConta('430+'+Edit1.text);
		   if (DbeditConta3.Text='')or (length(trim(DbeditConta1.Text))<9) then
		   DbeditConta3.text:='709000001';
          Taula.post;
                Label13.Caption := Ms(125)+' '+ Edit1.text;
        end;
  end;
       if button<>6 then
       Taula.cancel;
  Taula.append;
  Ctrl:=false;
  btnBuscar.enabled:=True;
  Edit1.text:='';
  Edit1.setfocus;
end;


procedure TFrmcliente.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=116) then
 Panel4.visible:=not(Panel4.visible);

 if (ORD(key)=113) then
 begin
 	if (btnBuscar.enabled=True) then
	 btnBuscarClick(Sender)
        else
        begin
	 if (btnBuscar1.enabled=True) or (btnBuscar2.enabled=True) then
	 btnBuscar1Click(Sender);
        end;
 end;

   if ((Ord(key) = 40)) and  not ((activeControl is TDBLookupComboBox)) then
   perform(wm_nextdlgctl,0, 0);
   if (Ord(key) = 38) and  not ((activeControl is TDBLookupComboBox)) then
   perform(wm_nextdlgctl,1,0);
end;



procedure TFrmcliente.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmcliente.BtnAnularClick(Sender: TObject);
begin
    if (TRIM(Edit1.text)<>'') and  (Ctrl=true)  and (buscar) then
    begin
	 if missatge(Ms(125)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
              { Ver saldos }
              AbreData( TDMConta,DMConta);
	           if (DMconta.Saldos.locate('G_COD',DBeditConta1.Text,[]))
                      or (Dgeneral.cligru.locate('G_CLI',Edit1.text,[])) then
                   Missatge(Ms(113),Ms(105),Application, mb_ok+mb_iconstop)
                   else
	           Taula.Delete;
              CierraData(DMConta);
                TAULA.append;
       	        Ctrl:=False;
                Edit1.text:='';
	      	btnBuscar.enabled:=True;
	 Edit1.setfocus;
         end;
    end;
end;



procedure TFrmcliente.CheckvalExit(Sender: TObject);
begin
pagecontrol1.activepage :=pagecontrol1.pages[pagecontrol1.activepage.pageindex+1];
pagecontrol1.setfocus;
end;


procedure TFrmcliente.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmcliente.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
CierraData(DCliente);
Action:=CaFree;
end;


procedure TFrmcliente.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
  dbedit31.setfocus
 else
  begin
   Dcliente.ARTPREU.close;
  Inter:=False;
  panel4.visible:=False;
  dcliente.cligru.close;
  dcliente.AVISOT.close;
  Panel1.enabled:=False;
  Panel5.enabled:=False;
    DbChart1.Visible:=False;
  pagecontrol1.activepage := pagecontrol1.pages[0];
  end;
end;



procedure TFrmcliente.DBNum2Exit(Sender: TObject);
begin
grabar;
end;



procedure TFrmcliente.FormCreate(Sender: TObject);
var
n:integer;
begin
AbreData( TDcliente,DCliente);

tari:= BuscaTarAct(datetostr(date));
dbgrid3.Columns[2].fieldname:='PV'+tari;    //preus
dbgrid3.Columns[3].fieldname:='PV'+tari+'s';
dbgrid3.Columns[4].fieldname:='DTO'+tari;

Festiu.Items.Add(Ms(111));
for n:=0 to 5 do
Festiu.Items.Add(Ms(26+n));
Festiu.Items.Add(Ms(25));

BtnBuscar3.Datasource:= Dgeneral.DataArt;
BtnBuscar3.Camps.Add('+0 '+Ms(94));
BtnBuscar3.Camps.Add('+1 '+Ms(83));
BtnBuscar3.Camps.Add('+2 '+Ms(34));
BtnBuscar3.Field := Dgeneral.ARTICULO.Fields[2];

    checkImp.caption:='Imprimir '+Ms(198);
    checkFes.caption:=Ms(199);
Ctrl:=false;

Tabg.Caption := Ms(599);
 Label24.caption:=Ms(197)+' Alta';
 Label39.caption:=Ms(197)+' '+Ms(498);
     Label13.Caption := '';
     Label19.caption:=Ms(212);
     Label14.caption:=Ms(54);
     Label21.caption:=Ms(187);
     Label25.caption:=Ms(380);
     Label26.caption:=Ms(223);
     Label32.caption:=Ms(299);
     Label34.caption:=Ms(286);
     Label35.caption:=Ms(286);
     Label52.caption:=Ms(286);
     Label56.caption:=Ms(380)+' '+Ms(49);
     Label53.caption:=Ms(347)+' ('+Ms(447)+ ' '+Ms(276)+')';
     Label54.caption:=Ms(186)+Ms(43);
     Label28.caption:=Ms(335);
     Label47.caption:=Ms(337);
     Label49.caption:=Ms(145);
     Label57.caption:=Ms(417);
     DBAlbc.caption:=Ms(91);

     Mtel.caption:=Ms(471);
     dbcliImp.caption:=Ms(161)+' '+Ms(241);
     dbcliImp.items.Strings[2]:=Ms(185);
     DBcheckBox2.caption:=Ms(64);
     DBrebut.caption:='Crear '+Ms(357);
     festiu.caption:=Ms(232);

     dbgrid3.Columns[1].title.Caption:=Ms(34);
     dbgrid3.Columns[3].title.caption:=Ms(85);
     dbgrid3.Columns[4].title.caption:=Ms(49);

     dbgrid1.Columns[0].title.Caption:=Ms(64);
     dbgrid1.Columns[1].title.caption:=Ms(49);

     dbgrid2.Columns[0].title.Caption:=Ms(2);
     dbgrid2.Columns[1].title.caption:=Ms(42);
     dbgrid2.Columns[2].title.caption:=Ms(173);

        vendes.caption:=Ms(12)+Ms(294);
        grups.caption:=Ms(12)+Ms(198);
        moneda.caption:=Ms(298);
        Gdes.caption:=Ms(254);
        Banco.caption:=Ms(12)+Ms(54);
        checkinc.caption:= Ms(50);
        checkreq.caption:= Ms(51);
        Label9.Caption :='Nº '+ Ms(54);
        Label1.Caption := Ms(0);
        Label2.Caption := Ms(2);
        Label3.Caption := Ms(37);
        Label4.Caption := Ms(39);
        Label5.Caption := Ms(40);
        Label7.Caption := Ms(42);
        Label10.Caption := Ms(36);
        Label11.Caption := Ms(38);
        Label15.Caption := Ms(49)+' '+ Ms(125);
       	Label31.Caption := Ms(342);
        Label18.Caption := Ms(66);
        Label29.Caption := Ms(198);
        Label30.Caption := Ms(241);
        Label22.Caption := Ms(455);
        Label23.Caption := Ms(286);

        BtnAnular.Hint:= Ms(177)+Ms(125)+' Alt-B';
   	BtnCancel.Hint :=Ms(287)+' Alt-C';
   	BtnBorraGrup.Hint:= Ms(177)+Ms(64);
   	NomDSource:='DataCli';
    DSource := (dCliente.FindComponent(NomDSource) as TDataSource);
	Taula := (DSource.DataSet as TTable);
	Camp := (DSource.Dataset as TTable).Fields[0].fieldname;

    BtnBuscar.Datasource:= DSource;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Camps.Add('+58 '+mS(197)+' '+Ms(498));
    BtnBuscar.Field := Taula.Fields[1];

BtnBuscar1.Datasource:= DGeneral.Datacuenta;
BtnBuscar1.Camps.Add('+0 '+Ms(380));
BtnBuscar1.Camps.Add('+1 '+Ms(36));
BtnBuscar1.Camps.Add('+2 '+Ms(2));
BtnBuscar1.Field := DGeneral.cuenta.Fields[1];
Taula.append;
edit1.text:='';
caption:=Ms(102);
end;



procedure TFrmcliente.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if (key=#13) then
begin
     if (Sender as TDBGrid).Tag=1 then          // Dbgrid Telèfon
     begin
      if (Dcliente.AVISOT.state=dsInsert) and (Dcliente.AVISOT.fieldbyname('G_NOM').asString<>'')
         or (Dcliente.AVISOT.state=DsEdit) then
      Dcliente.AVISOT.Post;
     end
     else                                     // Grup Dto Client
	if (Dcliente.Cligru.state=dsInsert) or (Dcliente.Cligru.state=DsEdit) then
	Dcliente.Cligru.Post;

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



procedure TFrmcliente.DBGrid1Enter(Sender: TObject);
begin
keypreview:=False;
end;


procedure TFrmcliente.DBGrid1Exit(Sender: TObject);
begin
keypreview:=True;
(Sender as TDBGrid).refresh;
end;


procedure TFrmcliente.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmcliente.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmcliente.DBHojaKeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['1'..'2', #8]) then
key:=#0;
end;


procedure TFrmcliente.btnborraGrupClick(Sender: TObject);
begin
if Edit1.Text='' then
Exit;
   if (dCliente.cliGru.recordcount>0) and (dbgrid1.focused)  then
   begin
     if missatge(MS(64)+' '+dbgrid1.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
     dCliente.cliGru.Delete;
   end;
end;


procedure TFrmcliente.DBNum3Exit(Sender: TObject);
begin
{Busca que no tenga Albaranes}
if (DbNum3.text<>anterior) and (Ctrl) then
Missatge(Ms(384),Ms(105),Application, mb_ok+mb_iconstop);
 dbimp2.setfocus;
end;


procedure TFrmcliente.btnBuscarClick(Sender: TObject);
begin
	 Taula.refresh;
	 Taula.append;
     btnbuscar.SearchBtnClick(Self);
end;



procedure TFrmcliente.DBEditConta2Enter(Sender: TObject);
begin
   btnBuscar1.enabled:=True;
end;


procedure TFrmcliente.DBEditConta2Exit(Sender: TObject);
begin
   btnBuscar1.enabled:=False;
end;

procedure TFrmcliente.btnBuscar1Click(Sender: TObject);
begin
     dgeneral.cuenta.refresh;
     btnbuscar1.SearchBtnClick(Self);
end;


procedure TFrmcliente.DBEditConta3Enter(Sender: TObject);
begin
btnBuscar2.enabled:=True;
end;


procedure TFrmcliente.DBEditConta3Exit(Sender: TObject);
begin
btnBuscar2.enabled:=False;
end;


procedure TFrmcliente.dBSERIEKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;

procedure TFrmcliente.DBLookupComboBox2KeyPress(Sender: TObject;
  var Key: Char);
begin
// Suprimir con tecla Espacio
 if ord(key)=32 then
 begin
 (Sender as TDBLookupComboBox).KeyValue:=NULL;
 Taula.FieldByName((Sender as TDBLookupComboBox).Datafield).asstring:='';
 end;
   key:=#0;
end;



procedure TFrmcliente.BtnBorraTelClick(Sender: TObject);
begin
if (Edit1.Text='') or (dCliente.AVISOT.recordcount=0) or not (dbgrid2.focused) then
Exit;
    if missatge(dbgrid2.fields[1].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
    dCliente.AVISOT.Delete;
end;



procedure TFrmcliente.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 BtnBuscar3.SearchBtnClick(Self);
end;


procedure TFrmcliente.DBEspKeyPress(Sender: TObject; var Key: Char);
begin
// Suprimir con tecla Espacio
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=-1;
 key:=#0;
end;


procedure TFrmcliente.ARTPREUBeforeEdit(DataSet: TDataSet);
begin
pv_ant:=DCliente.ARTPREU.fieldbyname('PV'+tari).asfloat;
end;


procedure TFrmcliente.Edit2KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ORD(key)=113) then
btnbuscar3.Click;
end;



procedure TFrmcliente.DBGrid3Enter(Sender: TObject);
begin
keypreview:=False;
end;



procedure TFrmcliente.DBGrid3Exit(Sender: TObject);
begin
keypreview:=True;
end;



procedure TFrmcliente.DBGrid3KeyPress(Sender: TObject; var Key: Char);
begin
if (key=#13) then
begin

if (Dcliente.ARTPREU.state=DsEdit) then
Dcliente.ARTPREU.post;

          if (Sender as TDBGrid).SelectedIndex=(Sender as TDBGrid).FieldCount-1 then
	  begin
          (Sender as TDBGrid).SelectedIndex:=0;
          (Sender as TDBGrid).Perform(wm_KeyDown,vk_down,0)
	  end
          else
           if (Sender as TDBGrid).SelectedIndex=0 then
           (Sender as TDBGrid).SelectedIndex:=2
           else
          (Sender as TDBGrid).SelectedIndex:=(Sender as TDBGrid).SelectedIndex+1;
end;

    if (key = #27) then
    grabar;
end;



procedure TFrmcliente.VerEspecial(tarifa:string);
begin
try
DCliente.ARTPREU.open;
DCliente.ARTPREU.filter:=DCliente.ARTPREU.fieldbyname('ART_TAR').FieldName+'='+tarifa;
dbgrid3.SelectedIndex:=2;
except
end;
end;


procedure TFrmcliente.DBEspExit(Sender: TObject);
begin
 VerEspecial(DbEsp.KeyValue);
end;


procedure TFrmcliente.BtnBorTarClick(Sender: TObject);
begin
if (DCliente.Artpreu.State=dsInactive) or (DCliente.Artpreu.RecordCount=0) then
Exit;
  if missatge(Ms(0)+' '+dbgrid3.fields[1].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
  DCliente.Artpreu.Delete;
end;



procedure TFrmcliente.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
  if (key = #27) then
  begin
  Panel7.visible:=False;
  Dbgrid3.SetFocus;
  end;

if key=#13 then
begin
if edit2.Text='' then
Exit;

if  not (Dgeneral.ARTICULO.Locate('ART_COD',edit2.text,[]))
or (Dgeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([edit2.text,Dbesp.KeyValue]),[])) then
Missatge(Ms(94)+' '+Ms(156)+' o'+Ms(331)+' a la tarifa', Ms(105), Application, mb_ok+mb_iconHand)
else
begin
 Dcliente.ARTPREU.close;
     Dgeneral.ARTPREU.append;
     Dgeneral.ARTPREU.fieldbyname('ART_TAR').asinteger:=dbesp.KeyValue;
     Dgeneral.ARTPREU.fieldbyname('ART_COD').asstring:=edit2.text;
     Dgeneral.ARTPREU.post;
  Dcliente.ARTPREU.open;
end;
edit2.text:='';
edit2.setfocus;
end;

if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmcliente.BtnAltaClick(Sender: TObject);
begin
if DbEsp.KeyValue=-1 then
Exit;
panel7.Visible:=True;
Edit2.SetFocus;
end;



procedure TFrmcliente.Edit2Enter(Sender: TObject);
begin
keypreview:=False;
end;


procedure TFrmcliente.Edit3Enter(Sender: TObject);
begin
edit2.setfocus;
end;

procedure TFrmcliente.Edit2Exit(Sender: TObject);
begin
  Panel7.visible:=False;
  Dbgrid3.SetFocus;
end;

end.
