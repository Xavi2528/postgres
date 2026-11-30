unit ListIrpf;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, Editdate, buscar1,Variants,Printers;

type
  TFrmLisIrpf = class(TForm)
    Panel2: TPanel;
    Label10: TLabel;
    Edit2: TEdit;
    Edit3: TEdit;
    Label4: TLabel;
    Label5: TLabel;
    Label6: TLabel;
    checkdato: TRadioGroup;
    Label3: TLabel;
    Label7: TLabel;
    Label12: TLabel;
    Label13: TLabel;
    Animate1: TAnimate;
    Edit1: TEditDate;
    Edit4: TEditDate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnPant: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnImp: TSpeedButton;
    Panel4: TPanel;
    Label20: TLabel;
    BoxSerie: TCheckBox;
    DBSerie: TDBLookupComboBox;
    Radiofecf: TRadioGroup;
    CIRPF: TCheckBox;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1Exit(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure edit4Exit(Sender: TObject);
    procedure btnPantClick(Sender: TObject);
    procedure Edit1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
    procedure BoxSerieClick(Sender: TObject);

  private
    { Private declarations }
    Taula:Ttable;
	procedure ExecQuery(printar:bool);
  public
    { Public declarations }
 end;

var
     FrmLisIrpf: TFrmLisIrpf;

implementation

{$R *.DFM}
uses Idiomas, RepIrpf,Ucrear, DmGeneral, DataBases,  DmCompra;


procedure TFrmLisIrpf.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmLisIrpf.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
       if (ord(key)=113) then
       btnbuscar.SearchBtnClick(Self);

	if (Ord(key) = 40) then
	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38)  then
	perform(wm_nextdlgctl,1,0);
end;


procedure TFrmLisIrpf.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmLisIrpf.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmLisIrpf.Edit1Exit(Sender: TObject);
begin
 label12.caption:=Ms(24+DayofWeek(strTodate(edit1.text)));
end;


procedure TFrmLisIrpf.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmLisIrpf.edit4Exit(Sender: TObject);
begin
 label13.caption:=Ms(24+DayofWeek(strTodate(edit4.text)));
end;


procedure TFrmLisIrpf.ExecQuery(printar:bool);
var
i:Integer;
 aQRepIRPF: TQRepIRPF;
CampFec:String;
trobat:boolean;
begin
campFec:='ALB_FEC';
 if (RadioFecf.itemindex=1) then
 campFec:='ALB_FECF';

    Animate1.active:=true;

   Bases.queryCli.sql.clear;
   Bases.QueryCli.sql.add('SELECT * FROM '+Taula.Tablename);
   Bases.QueryCli.sql.add('WHERE ('+Campfec+'>= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
  Bases.QueryCli.sql.add('AND ('+CampFec+'<= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit4.text))+'")');

    if not (BoxSerie.Checked) and (Dbserie.KeyValue<>null) then
    Bases.QueryCli.sql.add('AND (ALB_SERIE='''+Dbserie.keyvalue+''')');

    if (edit2.text<>'') or (edit3.text<>'') then
    begin
    Bases.QueryCli.sql.add('AND (ALB_CLI>= '''+edit2.text+''')');
    Bases.QueryCli.sql.add('AND (ALB_CLI<= '''+edit3.text+''')');
    end;

    if Cirpf.Checked then
    Bases.QueryCli.sql.add('AND ALB_PTS2<>0');


	case CheckDato.itemindex of
    	0: Bases.QueryCli.SQL.Add('Order by '+CampFec+',ALB_SERIE,ALB_NUM');
    	1: Bases.QueryCli.SQL.Add('Order by ALB_SERIE,ALB_NUM');
        2: Bases.QueryCli.SQL.Add('Order by alb_cli,'+Campfec+',ALB_NUM');
        3: Bases.QueryCli.SQL.Add('Order by cli_raz,'+Campfec+',ALB_NUM');
	end;
    Bases.QueryCli.open;
    if Bases.QueryCli.eof then // no hay datos
    begin
    Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
    animate1.active:=false;
    exit;
    end;
        Bases.ALBTMP.close;
        Bases.ALBTMP.EmptyTable;
        Bases.ALBTMP.Open;
           while not Bases.QueryCli.eof do
           begin
           trobat:=False;
              for i:=1 to 3 do
              begin
                 if (Bases.QueryCli.fieldbyname('ALB_BIM'+inttostr(i)).AsString<>'') and (Bases.QueryCli.fieldbyname('ALB_BIM'+inttostr(i)).AsString<>'0') then
                 begin
                 Bases.ALBTMP.append;
                 Bases.ALBTMP.fieldbyname('LIN_TOT4').asstring:=Bases.QueryCli.fieldbyname('ALB_BIM'+inttostr(i)).AsString;
                 Bases.ALBTMP.fieldbyname('LIN_IVA').asstring:=Bases.QueryCli.fieldbyname('ALB_IVA'+inttostr(i)).AsString;
                 Bases.ALBTMP.fieldbyname('LIN_DEV2').asstring:=Bases.QueryCli.fieldbyname('ALB_REQ'+inttostr(i)).AsString;
                 Bases.ALBTMP.fieldbyname('LIN_CAN').asstring:=Bases.QueryCli.fieldbyname('ALB_TIVA'+inttostr(i)).AsString;
                 if (Bases.ALBTMP.fieldbyname('LIN_DEV2').asstring<>'0') and (Bases.ALBTMP.fieldbyname('LIN_DEV2').asstring<>'') then
                 Bases.ALBTMP.fieldbyname('LIN_CAN2').asstring:=Bases.QueryCli.fieldbyname('ALB_TREQ'+inttostr(i)).AsString;
                     if not trobat then
                     begin
                     Bases.ALBTMP.fieldbyname('LIN_FEC').asstring:=Bases.QueryCli.fieldbyname('ALB_fec').AsString;
                     Bases.ALBTMP.fieldbyname('LIN_CLAVE').asstring:=Bases.QueryCli.fieldbyname('ALB_CLAVE').AsString;
                     Bases.ALBTMP.fieldbyname('LIN_CLI').asstring:=Bases.QueryCli.fieldbyname('ALB_CLI').AsString;
                     Bases.ALBTMP.fieldbyname('LIN_DES').asstring:=Bases.QueryCli.fieldbyname('ALB_fecF').AsString;
                     Bases.ALBTMP.fieldbyname('LIN_IMP').asstring:=Bases.QueryCli.fieldbyname('ALB_PTS').AsString;
                     Bases.ALBTMP.fieldbyname('LIN_DTO').asstring:=Bases.QueryCli.fieldbyname('ALB_DES2').AsString;
                     Bases.ALBTMP.fieldbyname('LIN_PRE').asstring:=Bases.QueryCli.fieldbyname('ALB_PTS2').AsString;
                        if Dgeneral.PROVEED.Locate('G_COD',Bases.QueryCli.fieldbyname('ALB_CLI').AsString,[]) then
                        Bases.ALBTMP.fieldbyname('LIN_RAZ').asstring:= Dgeneral.PROVEED.fieldbyname('G_DES').asstring
                     end;
                 Bases.ALBTMP.post;
                   trobat:=True;
                 end;
              end;
           Bases.QueryCli.next;
           end;
      animate1.active:=false;

  aQRepIRPF:=TQRepIRPF.Create(nil);
  aQRepIRPF.PrinterSettings.PrinterIndex:=ImpLis;
  aQRepIRPF.QRLabel19.Caption:=nom_act;
  aQRepIRPF.qrlabel1.caption:= caption;  
  aQRepIRPF.qrlabel18.caption:=Ms(172)+edit1.text+' a '+edit4.text;
  aQRepIRPF.ReportTitle:=caption;

	if printar then    //por impresora
    	begin
   	aQRepIRPF.Print;
        aQRepIRPF.free;
   	end
       	else
        begin
       	aQRepIRPF.preview; //por Pantalla
	aQRepIRPF.Free;
        application.ProcessMessages;
   	end;
end;


procedure TFrmLisIrpf.btnPantClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmLisIrpf.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconexclamation);
end;


procedure TFrmLisIrpf.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMcompras,DMCompras);

Taula:=  Dmcompras.facmc;
caption:=Ms(264)+' B.Imp';
    edit1.text:=DateToStr(date);
    edit4.text:=DateToStr(date);

	 Bases.Gserie.First;
	 DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;

    BtnBuscar.Datasource:=Dgeneral.DATAPROV;
    BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := Dgeneral.PROVEED.Fields[1];

    Label3.Caption :=Ms(197);
    Label12.Caption := '';
    Label13.Caption := '';
   Radiofecf.caption:=  Ms(154);
   RadioFecf.items.add(Ms(197));
   RadioFecf.items.add(Ms(197)+' Fra.');
   RadioFecf.ItemIndex:=0;
    checkDato.items.Add(Ms(197));
    checkDato.items.Add(Ms(150));
    checkdato.items.Add(Ms(0));
    checkDato.ItemIndex:=0;
end;


procedure TFrmLisIrpf.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmCompras);
Action:=caFree;
end;


procedure TFrmLisIrpf.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmLisIrpf.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked;
end;

end.

