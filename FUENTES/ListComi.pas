unit ListComi;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, Editdate, buscar1,Printers;

type
  TFrmListComi = class(TForm)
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
    Animate1: TAnimate;
    Edit1: TEditDate;
    Edit4: TEditDate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnPant: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnImp: TSpeedButton;
    Panel1: TPanel;
    CheckBox1: TCheckBox;
    Ordenat: TRadioGroup;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure btnPantClick(Sender: TObject);
    procedure Edit1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);

  private
    { Private declarations }
	procedure ExecQuery(printar:bool);
  public
    { Public declarations }
 end;

var
     FrmListComi: TFrmListComi;

implementation

{$R *.DFM}
uses Idiomas, RepListAlb,Ucrear, DmGeneral, DmAlbara, DataBases;


procedure TFrmListComi.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmListComi.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ord(key)=113) then
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmListComi.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmListComi.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmListComi.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmListComi.ExecQuery(printar:bool);
var
 aQRepListAlb: TQRepListAlb;
begin
    animate1.active:=true;
    Bases.queryCli.sql.clear;
    Bases.QueryCli.sql.add('SELECT alb_fec,alb_clave,alb_num,Alb_serie,alb_cli,cli_raz,alb_com,alb_rep,alb_dto,alb_bim1,alb_bim2,alb_bim3,g_des,g_com');
    if checkdato.itemindex=0 then
    begin
    Bases.QueryCli.sql.add('FROM repres,albcab left outer join Clients ON alb_cli=cli_cod');
    Bases.QueryCli.sql.add('WHERE (alb_com=g_cod)');
    end
    else
    begin
    Bases.QueryCli.sql.add('FROM reparte,albcab left outer join Clients ON alb_cli=cli_cod');
    Bases.QueryCli.sql.add('WHERE (alb_rep=g_cod)');
    end;
  	Bases.QueryCli.sql.add('AND ( ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
   	Bases.QueryCli.sql.add('AND ( ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit4.text))+'")');

  	if (edit2.text<>'') and (edit3.text<>'') then   //ENTRE CLIENTS
	begin
   	Bases.QueryCli.sql.add('AND ( CLI_COD >= '''+edit2.text+''')');
   	Bases.QueryCli.sql.add('AND ( CLI_COD <= '''+edit3.text+''')');
	end;
	    { Ordenat per }
    	case CheckDato.itemindex of
    	0:	Bases.QueryCli.SQL.Add('Order by alb_com');
        1:	Bases.QueryCli.SQL.Add('Order by alb_rep');
	    end;
	    case ordenat.itemindex of
    	0:	Bases.QueryCli.SQL.Add(',alb_fec,alb_serie,alb_num');
        1:	Bases.QueryCli.SQL.Add(',alb_cli,alb_serie,alb_num');
	    end;
    	Bases.QueryCli.open;

	    animate1.active:=false;
    if Bases.QueryCli.eof then // no hay datos
    begin
    Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
    Exit;
    end;
   	aQRepListAlb:=TQRepListAlb.Create(nil);
        aQRepListAlb.PrinterSettings.PrinterIndex:=ImpLis;
        aQRepListalb.QRLabel5.Caption:=nom_act;
        aQRepListAlb.qrlabeldes.caption:=Ms(172)+edit1.text+' a '+edit4.text;
        aQRepListAlb.ReportTitle:=caption;
        aQRepListAlb.qrlabelord.caption:=checkdato.items[checkdato.itemindex];
        aQRepListAlb.qrlabel6.caption:='';
        aQRepListAlb.qrlabel1.caption:=caption;
        aQRepListAlb.qrlabel9.caption:=Ms(198);
        aQRepListAlb.QRDbtext6.DataField:='';
        aQRepListAlb.qrlabel8.caption:=Ms(197);
        aQRepListAlb.qrlabel10.caption:=Ms(125);
        aQRepListAlb.qrlabel13.caption:=Ms(36);
        aQRepListAlb.qrlabel12.caption:=Ms(49);
        aQRepListAlb.qrlabel11.caption:=Ms(203);
        aQRepListAlb.QrExpr3.Expression:='sum(alb_bim1+alb_bim2+alb_bim3)';
        aQRepListAlb.QrExpr7.Expression:='sum(alb_bim1+alb_bim2+alb_bim3)';
        aQRepListAlb.QrExpr2.Expression:='sum(alb_bim1+alb_bim2+alb_bim3)';
        aQRepListAlb.QrExpr1.Expression:='sum(alb_bim1+alb_bim2+alb_bim3)';

    if checkdato.itemindex=0 then
    aQRepListAlb.QrGroup1.Expression:='alb_com'
    else
    aQRepListAlb.QrGroup1.Expression:='alb_rep';

        if checkBox1.checked then
        aQRepListAlb.QrGroup1.ForceNewPage:=True;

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
end;



procedure TFrmListComi.btnPantClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmListComi.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconexclamation);
end;


procedure TFrmListComi.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMalbaran,DMAlbaran);
    checkDato.items.Add(Ms(335));
    checkdato.items.Add('Repartidor');
    checkDato.ItemIndex:=0;
    edit1.text:=DateToStr(date);
    edit4.text:=DateToStr(date);
        {  Busqueda F2 Clientes}
	BtnBuscar.Datasource:=dGeneral.DataCli;
	BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+0 '+Ms(125));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := dgeneral.clientes.Fields[1];
    Label10.Caption := Ms(197);
    Label4.Caption := Ms(125);
  caption:=Ms(282)+Ms(336);
   checkBox1.caption:=Ms(137);
   ordenat.caption:=Ms(138);
   ordenat.items.add(Ms(225));
   ordenat.items.add(Ms(248));
   ordenat.ItemIndex:=0;
end;


procedure TFrmListComi.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);
Action:=caFree;
end;

end.

