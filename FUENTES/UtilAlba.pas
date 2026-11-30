unit UtilAlba;

interface

uses Windows, SysUtils, Buttons, Classes, Controls, Messages,Variants,
ExtCtrls, Forms, idiomas, buscar1, Editdate, StdCtrls, DBCtrls, Grids,
  DBGrids;


type
  TFrmOpcion = class(TForm)
    Bevel1: TBevel;
    BtnSalir: TSpeedButton;
    viaje1: TSpeedButton;
    viaje2: TSpeedButton;
    viaje4: TSpeedButton;
    viaje3: TSpeedButton;
    viaje5: TSpeedButton;
    viaje6: TSpeedButton;
    Panel1: TPanel;
    Edit3: TEdit;
    Label3: TLabel;
    EditDate1D: TEditDate;
    Label2: TLabel;
    Label12: TLabel;
    btnBuscar: Tbuscar1;
    EditS: TEdit;
    DBGrid1: TDBGrid;
    Label1: TLabel;
    procedure FormCreate(Sender: TObject);
    procedure viaje1Click(Sender: TObject);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormActivate(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnBuscarClick(Sender: TObject);
    procedure EditDate1DExit(Sender: TObject);
    procedure Edit3Exit(Sender: TObject);
    procedure Edit3KeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1DblClick(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
     NumOpci:string;
  end;

var
  FrmOpcion: TFrmOpcion;

implementation

uses DmGeneral, DataBases, Utils, DmAlbara, Ucrear;

{$R *.DFM}

procedure TFrmOpcion.FormCreate(Sender: TObject);
begin
label1.Caption:='';
label12.Caption:='';
label2.Caption:=Ms(197);
label3.Caption:=Ms(125);
dbgrid1.Columns[0].title.Caption:=Ms(150);
dbgrid1.Columns[2].title.Caption:=Ms(324);

    BtnBuscar.Datasource:= DGeneral.DataCLI;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field :=Dgeneral.CLIENTES.Fields[1];

viaje1.caption:='&1 - '+Ms(68);
viaje2.caption:='&2 - '+Ms(69);
viaje3.caption:='&3 - '+Ms(130);
viaje4.caption:='&4 - '+Ms(184);
viaje5.caption:='&5 - '+Ms(272);
viaje6.caption:='&6 - '+Ms(65)+' '+Ms(101);
end;


procedure TFrmOpcion.viaje1Click(Sender: TObject);
begin
NumOPci := (Sender As TSpeedButton).caption;
close;
end;


procedure TFrmOpcion.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmOpcion.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmOpcion.FormActivate(Sender: TObject);
begin
AbreData( TDMalbaran,DMAlbaran);

if Panel1.Visible then
caption:='Buscar un '+Ms(150)
else
caption:='  '+Ms(131);

  if  (Hint<>'G_ALB') then
  begin
  viaje5.Visible:=False;
  viaje6.Visible:=False;
  end;
end;


procedure TFrmOpcion.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnBuscarClick(Sender);
end;


procedure TFrmOpcion.btnBuscarClick(Sender: TObject);
begin
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmOpcion.EditDate1DExit(Sender: TObject);
begin
label12.caption:=Ms(24+DayofWeek(strTodate(editDate1D.text)));
end;


procedure TFrmOpcion.Edit3Exit(Sender: TObject);
begin                      //Busca el Client
if (Edit3.Text='') or not (dGeneral.CLIENTES.Locate('CLI_COD',Edit3.Text,[])) then
begin
Missatge(mS(125)+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
Exit;
end;
label1.Caption:= dGeneral.CLIENTES.fieldbyname('CLI_RAZ').asString;

Bases.QueryCli.Close;       //Busca els albarans o factures
Bases.queryCli.sql.clear;
Bases.QueryCli.sql.add('SELECT alb_num,alb_via,alb_serie,alb_pts');

if (Hint='G_ALB') then
Bases.QueryCli.sql.add('FROM ALBCAB')
else
Bases.QueryCli.sql.add('FROM FACCABC');

Bases.QueryCli.sql.add('WHERE (ALB_FEC = "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1D.text))+'")');
Bases.QueryCli.sql.add('AND (ALB_CLI='+Edit3.Text+')');
Bases.QueryCli.sql.add('AND (ALB_SERIE='''+EditS.Text+''')');
Bases.QueryCli.sql.add('ORDER BY ALB_NUM');
Bases.QueryCli.open;

        if Bases.QueryCli.eof then
        begin
        Missatge(Ms(229), Ms(105), Application, mb_ok+mb_iconHand);
        Exit;
        end;

if Bases.QueryCli.RecordCount>1 then  //Si hi ha més d'un albarà deixa escollir
begin
Dbgrid1.visible:=True;
Dbgrid1.SetFocus;
end
else
begin                 // 1 albarà
NumOPci:=Bases.QueryCli.fieldbyname('ALB_NUM').asString;
close;
end;
end;



procedure TFrmOpcion.Edit3KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',#8]) then
key:=#0;
end;


procedure TFrmOpcion.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);
end;



procedure TFrmOpcion.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#13 then
DBGrid1DblClick(Self);
end;



procedure TFrmOpcion.DBGrid1DblClick(Sender: TObject);
begin
NumOPci:=Bases.QueryCli.fieldbyname('ALB_NUM').asString;
close;
end;



end.


