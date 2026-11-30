unit ListCobro;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Grids,utils, Editdate, buscar1;

type
  TFrmListCobro = class(TForm)
    Panel2: TPanel;
    Label10: TLabel;
    Edit2: TEdit;
    Edit3: TEdit;
    Label4: TLabel;
    label5: TLabel;
    Label6: TLabel;
    Label3: TLabel;
    Label7: TLabel;
    Animate1: TAnimate;
    Edit1: TEditDate;
    Edit4: TEditDate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnPant: TSpeedButton;
    BtnImp: TSpeedButton;
    Edit5: TEdit;
    Edit6: TEdit;
    Label1: TLabel;
    Label8: TLabel;
    Label9: TLabel;
    Condi: TRadioGroup;
    CheckInc: TCheckBox;
    QueryCli: TQuery;
    DSCli: TDataSource;
    UpdateSQL1: TUpdateSQL;
    checkdato: TRadioGroup;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure btnPantClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);

  private
    { Private declarations }
 	procedure ExecQuery(printar:bool);
  public
    { Public declarations }
 end;

var
     FrmListCobro: TFrmListCobro;

implementation

{$R *.DFM}
uses Idiomas, RepCobro, Ucrear, DmGeneral, DmAlbara, DataBases;


procedure TFrmListCobro.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmListCobro.BtnImpClick(Sender: TObject);
begin
   ExecQuery(True);
end;


procedure TFrmListCobro.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmListCobro.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmListCobro.ExecQuery(printar:bool);
var
 aQRepCobro: TQRepCobro;
begin
    animate1.active:=True;
    QueryCli.sql.clear;

    if checkdato.itemindex=1 then
    QueryCli.sql.add('SELECT LIN_DOC,lin_clave,LIN_SERIE,LIN_CLI,SUM(LIN_CAN) as lin_can,SUM(LIN_TOT) as lin_tot,cli_raz')
    else
    QueryCli.sql.add('SELECT LIN_FEC,LIN_DOC,lin_clave,LIN_CON,lin_serie,LIN_CLI,LIN_REP,LIN_CAN,LIN_TOT,LIN_SAL,cli_raz');

    QueryCli.sql.add('FROM Albpag,clients');
    QueryCli.sql.add('WHERE (lin_cli=cli_cod)');
    QueryCli.sql.add('AND ( LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
    QueryCli.sql.add('AND ( LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit4.text))+'")');

  if (edit5.text<>'') and (edit6.text<>'') then   //ENTRE repartidor
  begin
  QueryCli.sql.add('AND ( lin_rep >= '''+edit5.text+''')');
  QueryCli.sql.add('AND ( lin_rep <= '''+edit6.text+''')');
  end;
  if (edit2.text<>'') and (edit3.text<>'') then   //ENTRE Clientes
  begin
  QueryCli.sql.add('AND ( CLI_COD >= '''+edit2.text+''')');
  QueryCli.sql.add('AND ( CLI_COD <= '''+edit3.text+''')');
  end;
    if checkdato.itemindex=1 then 	{Pendientes}
   	QueryCli.sql.add('GROUP BY LIN_SERIE,LIN_DOC,LIN_CLAVE,LIN_CLI,cli_raz ORDER BY LIN_SERIE,LIN_DOC')
    else
    begin
  	if Condi.itemindex =1 then
   	QueryCli.sql.add('ORDER BY LIN_SERIE,LIN_DOC')
   	else
     	QueryCli.sql.add('ORDER BY LIN_CLI,LIN_FEC,LIN_SERIE,LIN_DOC');
    end;
    QueryCli.open;

      if checkdato.itemindex=1 then 	{Pendientes}
      begin
         while not Querycli.eof do
         begin
             if Querycli.fieldbyname('LIN_CAN').asfloat=Querycli.fieldbyname('LIN_TOT').asfloat then
	           Querycli.delete
             else
	           Querycli.Next;
         end;
	QueryCli.first;
      end;

    animate1.active:=False;

    if QueryCli.Eof then // no hay datos
    Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation)
    else
    begin
    aQRepCobro:=TQRepCobro.Create(nil);
    aQRepCobro.PrinterSettings.PrinterIndex:=ImpLis;
    aQRepCobro.QRLabel5.Caption:=nom_act;
    aQRepCobro.qrlabeldes.caption:=Ms(172)+edit1.text+' a '+edit4.text;
    aQRepCobro.ReportTitle:=caption;
    aQRepCobro.qrlabel9.caption:=Ms(198);
    aQRepCobro.qrlabel8.caption:=Ms(197);
    aQRepCobro.qrlabel10.caption:=Ms(143);
    aQRepCobro.qrlabel11.caption:=Ms(203);
    aQRepCobro.qrlabel1.caption:=checkdato.items[checkdato.itemindex];
    if (Condi.ItemIndex>0) or (Checkdato.ItemIndex=1) then
    begin
    aQRepCobro.Qrgroup1.Expression:='';
    aQRepCobro.QrExpr5.Expression:='';
    aQRepCobro.QrDbtext2.datafield:='lin_cli';
    aQRepCobro.QrExpr3.Expression:='';
    aQRepCobro.qrlabel7.caption:='';
    aQRepCobro.qrlabel6.caption:='Cli.';
    end;
       if (Checkdato.ItemIndex=1) then
       aQRepCobro.QrExpr7.Expression:='Cli_raz';

        if checkInc.checked then
	    aQRepCobro.QrGroup1.ForceNewPage:=True;
	    if printar then    //por impresora
    	begin
       	aQRepCobro.Print;
        aQRepCobro.free;
        end
       	else
        begin
       	aQRepCobro.preview; //por Pantalla
	aQRepCobro.Free;
        application.ProcessMessages;
   	end;
    end;
end;


procedure TFrmListCobro.btnPantClick(Sender: TObject);
begin
 ExecQuery(False);
end;


procedure TFrmListCobro.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMalbaran,DMAlbaran);
    checkInc.caption:=Ms(137);
    edit1.text:=DateToStr(date);
    edit4.text:=DateToStr(date);
    Label4.Caption := Ms(125);
    Label10.Caption := Ms(197);
  caption:=Ms(355);
      condi.caption:=Ms(138);
      condi.items.Add(Ms(197));
      condi.items.Add(Ms(198));
      condi.itemindex:=0;
CheckDato.items.Add(Ms(188));
CheckDato.items.Add(Ms(189));
CheckDato.itemindex:=0;
end;


procedure TFrmListCobro.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);
Action:=caFree;
end;

end.

