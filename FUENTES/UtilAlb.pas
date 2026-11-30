unit UtilAlb;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, buscar1, Buttons,
  StdCtrls, ExtCtrls, DBCtrls, Mask, Editdate, ComCtrls, Controls,
  Forms, DBTables,utils,Variants,Printers;

type
  TFrmUtilAlb = class(TForm)
    Panel2: TPanel;
    Label10: TLabel;
    Edit2: TEdit;
    Edit3: TEdit;
    Label4: TLabel;
    Label5: TLabel;
    Label6: TLabel;
    Label3: TLabel;
    Label7: TLabel;
    Animate1: TAnimate;
    Edit1: TEditDate;
    Edit4: TEditDate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnPant: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnImp: TSpeedButton;
    Alta: TDBEdit;
    DBEdit1: TDBEdit;
    Panel4: TPanel;
    Label20: TLabel;
    BoxSerie: TCheckBox;
    DBSerie: TDBLookupComboBox;
    Radio1: TRadioGroup;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure btnPantClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BoxSerieClick(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);

  private
    { Private declarations }
    Taula3:Ttable;
	procedure ExecQuery(printar:bool);
  public
    { Public declarations }
 end;

var
     FrmUtilAlb: TFrmUtilAlb;

implementation

{$R *.DFM}
uses Idiomas, RepListAlb,Ucrear, DmGeneral, DmAlbara, DataBases;


procedure TFrmUtilAlb.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmUtilAlb.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ord(key)=113) then
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmUtilAlb.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmUtilAlb.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmUtilAlb.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmUtilAlb.ExecQuery(printar:bool);
var
 Taula: TTable;
 codi:string;
 aQRepListAlb: TQRepListAlb;
begin
	Taula:=  Alta.Datasource.Dataset as TTable;
    animate1.active:=true;
        	{ Fichero Temporal  }
   	 	   Bases.ALBTMP.close;
		   Bases.ALBTMP.EmptyTable;
  		   Bases.ALBTMP.Open;

	Taula3.First;
       while not (Taula3.Eof) do
       begin
	       codi:= Taula3.fields[0].asstring;
        Bases.albtmp.Append;
        Bases.albtmp.fieldbyname('Lin_cli').asstring:=codi;
        Bases.albtmp.fieldbyname('lin_raz').asstring:=Taula3.fieldbyname('CLI_RAZ').asstring;
		Bases.albtmp.fieldbyname('Lin_clave').asstring:='----------';
        Bases.albtmp.Post;
    	   Taula3.Next;
       end;

    Bases.queryCli.sql.clear;
    Bases.QueryCli.sql.add('SELECT alb_fec,alb_clave,alb_cli,alb_via,alb_dto,alb_pts');
    Bases.QueryCli.sql.add('FROM '+Taula.Tablename+','+Taula3.Tablename);
    Bases.QueryCli.sql.add('WHERE (alb_cli='+Taula3.fields[0].Fieldname+')');

    if not (BoxSerie.Checked) and (Dbserie.KeyValue<>null) then
    Bases.QueryCli.sql.add('AND (ALB_SERIE='''+Dbserie.keyvalue+''')');
	   //ENTRE DATES
  	Bases.QueryCli.sql.add('AND ( ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
   	Bases.QueryCli.sql.add('AND ( ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit4.text))+'")');
	  //ENTRE CLIENTS

    if (edit2.text<>'') or (edit3.text<>'') then
    begin
    Bases.QueryCli.sql.add('AND ( CLI_COD >= '''+edit2.text+''')');
    Bases.QueryCli.sql.add('AND ( CLI_COD <= '''+edit3.text+''')');
    end;
	    Bases.QueryCli.open;
	    animate1.active:=false;

    if Bases.QueryCli.eof then // no hay datos
    begin
    Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
    animate1.active:=false;
    end
    else
    begin
    	   while not (Bases.QueryCli.Eof) do
           begin
	       codi:= Bases.QueryCli.fieldbyname('ALB_CLI').asstring;

            if (codi<>'') and (Bases.albtmp.Locate('lin_cli',codi,[]))
                   and  (Bases.albtmp.fieldbyname('lin_FEC').asstring='') then
            Bases.albtmp.Edit
            else
            begin
            Bases.albtmp.Append;
            Bases.albtmp.fieldbyname('lin_cli').asstring:=codi;

	       if (codi<>'') and (dGeneral.CLIENTES.Locate('cli_cod',codi,[])) then
	        Bases.albtmp.fieldbyname('lin_raz').asstring:=dGeneral.CLIENTES.fieldbyname('CLI_RAZ').asstring;
            end;
	        Bases.albtmp.fieldbyname('lin_fec').asstring:=Bases.QueryCli.fieldbyname('ALB_FEC').asstring;
	        Bases.albtmp.fieldbyname('lin_clave').asstring:=Bases.QueryCli.fieldbyname('ALB_CLAVE').asstring;
   	        Bases.albtmp.fieldbyname('ALB_via').asstring:=Bases.QueryCli.fieldbyname('ALB_VIA').asstring;
   	        Bases.albtmp.fieldbyname('lin_imp').asstring:=Bases.QueryCli.fieldbyname('ALB_PTS').asstring;
   	        Bases.albtmp.fieldbyname('lin_can').asstring:=Bases.QueryCli.fieldbyname('ALB_DTO').asstring;
    	    Bases.albtmp.Post;
            Bases.QueryCli.next;
           end;

    Bases.queryCli.sql.clear;
    Bases.QueryCli.Databasename:=unitat1;
    Bases.QueryCli.sql.add('SELECT lin_CLI as ALB_CLI,alb_via,lin_clave as ALB_CLAVE,lin_imp as alb_pts,lin_fec as alb_fec,lin_can as alb_dto,lin_raz as cli_raz');
    Bases.Querycli.sql.add('FROM "'+Bases.ALBTMP.Tablename+'"');
    Bases.QueryCli.SQL.Add('Order by alb_cli,alb_fec,alb_via');
    Bases.QueryCli.open;

    aQRepListAlb:=TQRepListAlb.Create(nil);
    aQRepListAlb.PrinterSettings.PrinterIndex:=ImpLis;
    aQRepListAlb.Qrexpr6.Expression:='';
    aQRepListAlb.Qrexpr7.Expression:='';
    aQRepListAlb.Qrexpr4.Expression:='';
    	if (Radio1.itemIndex=0)  then
        begin
        aQRepListAlb.QrGroup1.Expression:='';
    	aQRepListAlb.QrBand4.Enabled:=False;
        end;
    aQRepListalb.QRLabel5.Caption:=nom_act;
    aQRepListAlb.qrlabeldes.caption:=Ms(172)+edit1.text+' a '+edit4.text;
    aQRepListAlb.ReportTitle:=caption;
    aQRepListAlb.qrlabelord.caption:='';
    aQRepListAlb.qrlabel1.caption:=caption;
    aQRepListAlb.qrlabel8.caption:=Ms(197);
    aQRepListAlb.qrlabel9.caption:=Ms(198);
    aQRepListAlb.qrlabel10.caption:=Ms(0);
    aQRepListAlb.qrlabel13.caption:=Ms(36);
    aQRepListAlb.qrlabel12.caption:=Ms(49);
    aQRepListAlb.qrlabel11.caption:=Ms(203);
	if printar then    //por impresora
    	begin
   	aQRepListAlb.Print;
        aQRepListAlb.free;
   	end
       	else
        begin
       	aQRepListAlb.preview; //por Pantalla
	aQRepListAlb.Free;
        application.ProcessMessages;
   	end;

   Bases.QueryCli.Close;
   Bases.QueryCli.Databasename:='FACWIN';
    end;
end;



procedure TFrmUtilAlb.btnPantClick(Sender: TObject);
begin
  ExecQuery(False);
end;


procedure TFrmUtilAlb.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

Taula3:=Dbedit1.datasource.Dataset as TTable;
AbreData( TDMalbaran,DMAlbaran);
    edit1.text:=DateToStr(date);
    edit4.text:=DateToStr(date);
        {  Busqueda F2 Clientes}
	 Bases.Gserie.First;
	 DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;
	BtnBuscar.Datasource:=Dbedit1.datasource;
	BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := Taula3.Fields[1];
    label3.caption:=Ms(197);
    Label7.Caption := Ms(125);
   Radio1.caption:=  Ms(134);
   Radio1.items.add('Total');
   Radio1.items.add(Ms(73));
   Radio1.ItemIndex:=0;
    	  caption:=Ms(155);
end;


procedure TFrmUtilAlb.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);
Action:=caFree;
end;


procedure TFrmUtilAlb.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked;
end;

procedure TFrmUtilAlb.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;

end.

