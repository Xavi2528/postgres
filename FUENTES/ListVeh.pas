unit ListVeh;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, Editdate,Variants,Printers;

type
  TFrmListveh = class(TForm)
    Panel2: TPanel;
    Label10: TLabel;
    Label6: TLabel;
    Label3: TLabel;
    Label12: TLabel;
    Label13: TLabel;
    Animate1: TAnimate;
    Edit1: TEditDate;
    Edit4: TEditDate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnPant: TSpeedButton;
    BtnImp: TSpeedButton;
    Ordenat: TRadioGroup;
    CheckBox1: TCheckBox;
    Panel1: TPanel;
    Label20: TLabel;
    BoxSerie: TCheckBox;
    DBSerie: TDBLookupComboBox;
    Panel4: TPanel;
    Label1: TLabel;
    Label2: TLabel;
    Label15: TLabel;
    Label17: TLabel;
    Edit5: TEdit;
    Edit6: TEdit;
    Edit2: TEdit;
    Edit3: TEdit;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1Exit(Sender: TObject);
    procedure edit4Exit(Sender: TObject);
    procedure btnPantClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit3KeyPress(Sender: TObject; var Key: Char);
    procedure BoxSerieClick(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);

  private
    { Private declarations }
	procedure ExecQuery(printar:bool);
  public
    { Public declarations }
 end;

var
     FrmListveh: TFrmListveh;

implementation

{$R *.DFM}
uses Idiomas, RepListAlb,Ucrear, DmGeneral, DmAlbara, DataBases;


procedure TFrmListveh.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmListveh.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
	if (Ord(key) = 40) then
	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38)  then
	perform(wm_nextdlgctl,1,0);
end;


procedure TFrmListveh.BtnImpClick(Sender: TObject);
begin
   ExecQuery(True);
end;


procedure TFrmListveh.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmListveh.Edit1Exit(Sender: TObject);
begin
 label12.caption:=Ms(24+DayofWeek(strTodate(edit1.text)));
end;


procedure TFrmListveh.edit4Exit(Sender: TObject);
begin
 label13.caption:=Ms(24+DayofWeek(strTodate(edit4.text)));
end;


procedure TFrmListveh.ExecQuery(printar:bool);
var
 aQRepListAlb: TQRepListAlb;
begin
   animate1.active:=true;
    Bases.queryCli.sql.clear;
    Bases.QueryCli.sql.add('SELECT alb_fec,alb_CLAVE,alb_num,Alb_serie,alb_ruta,ALB_VIA,alb_cli,cli_raz,alb_VEH,ALB_REP,alb_pts,G_DES');
    Bases.QueryCli.sql.add('FROM '+dgeneral.vehiculo.Tablename+',albcab left outer join Clients ON alb_cli=cli_cod');
    Bases.QueryCli.sql.add('WHERE (alb_VEH=g_MAT)');

    Bases.QueryCli.sql.add('AND ( ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
    Bases.QueryCli.sql.add('AND ( ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit4.text))+'")');

   	    if (Edit2.Text<>'') and (Edit3.Text<>'') then
            begin
	    Bases.QueryCli.sql.add(' AND (ALB_VIA>='''+edit2.text+''')');
    	    Bases.QueryCli.sql.add(' AND (ALB_VIA<='''+edit3.text+''')');
            end;
       	    if (Edit5.Text<>'') and (Edit6.Text<>'') then
            begin
	    Bases.QueryCli.sql.add(' AND (ALB_RUTA>='''+edit5.text+''')');
    	    Bases.QueryCli.sql.add(' AND (ALB_RUTA<='''+edit6.text+''')');
            end;

      if  not (BoxSerie.Checked) and (Dbserie.KeyValue<>null) then
      Bases.QueryCli.sql.add('AND (ALB_SERIE='''+Dbserie.keyvalue+''')');
     	    { Ordenat per }
    	case ordenat.itemindex of
    	0: Bases.QueryCli.SQL.Add('Order by alb_veh,ALB_CLI,ALB_VIA');
        1: Bases.QueryCli.SQL.Add('Order by alb_Ruta,ALB_VIA');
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
     aQRepListAlb.QrExpr6.Expression:='';
     aQRepListAlb.QrExpr7.Expression:='';
        if ordenat.itemindex=1 then
        begin
        aQRepListAlb.QrGroup1.Expression:='alb_ruta';
        aQRepListAlb.QrExpr4.Expression:='+''RUTA  ''+alb_ruta';
        end
	else
        begin
	aQRepListAlb.QrGroup1.Expression:='alb_veh';
        aQRepListAlb.QrExpr4.Expression:='g_des+''  ''+alb_veh';
        end;
    aQRepListAlb.qrlabeldes.caption:=Ms(172)+edit1.text+' a '+edit4.text;
    aQRepListAlb.qrdbtext3.datafield:='ALB_CLAVE';
    aQRepListAlb.qrdbtext5.datafield:='ALB_rep';
    aQRepListAlb.ReportTitle:=caption;
    aQRepListAlb.qrlabelord.caption:='';
    aQRepListAlb.qrlabel1.caption:=caption;
    aQRepListAlb.qrlabel9.caption:=Ms(239);
    aQRepListAlb.qrlabel8.caption:=Ms(197);
    aQRepListAlb.qrlabel13.caption:=Ms(36);
    aQRepListAlb.qrlabel12.caption:='Repartidor';
    aQRepListAlb.qrlabel12.left:=565;
    aQRepListAlb.qrlabel11.caption:=Ms(203);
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


procedure TFrmListveh.btnPantClick(Sender: TObject);
begin
  	ExecQuery(False);
end;


procedure TFrmListveh.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMalbaran,DMAlbaran);
Dbserie.KeyValue:=Bases.gserie.Fields[0].asstring;
    edit1.text:=DateToStr(date);
    edit4.text:=DateToStr(date);
    Label10.Caption := Ms(197);
    Label12.Caption := '';
    Label13.Caption := '';
    Label15.caption:=Ms(324)+' '+Ms(172);
    Label1.caption:='Ruta '+Ms(172);

 caption:=Ms(282)+' Repartidor';
   checkBox1.caption:=Ms(137);
   ordenat.caption:=Ms(138);
   ordenat.items.add(Ms(337));
   ordenat.items.add('Ruta');
   ordenat.ItemIndex:=0;
end;


procedure TFrmListveh.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);
Action:=caFree;
end;

procedure TFrmListveh.Edit3KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['1'..'9', #8]) then
key:=#0;
end;

procedure TFrmListveh.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked;
end;


procedure TFrmListveh.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;

end.

