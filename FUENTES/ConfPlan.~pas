unit ConfPlan;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, buscar1, DBGrids, Idiomas, BDE,Variants;

type
  TFrmConfPlan = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    DBGrid1: TDBGrid;
    Panel1: TPanel;
    BtnAnular: TSpeedButton;
    QueryCli: TQuery;
    DSCli: TDataSource;
    UpdateSQL1: TUpdateSQL;
    Partida: TDBLookupComboBox;
    Label23: TLabel;
    Label3: TLabel;
    Edit1: TEdit;
    btnBuscar: Tbuscar1;
    Label1: TLabel;
    dBSERIE: TDBLookupComboBox;
    Label22: TLabel;
    Label2: TLabel;
    procedure BtnSalirClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormCreate(Sender: TObject);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure Edit1Exit(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure BtnAnularClick(Sender: TObject);
    procedure Edit1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure ComboBox1KeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure Edit1Enter(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
    FrmConfPlan: TFrmConfPlan;


implementation

{$R *.DFM}
uses DataBases, DmGeneral;


procedure TFrmConfPlan.BtnSalirClick(Sender: TObject);
begin
 close;
end;



procedure TFrmConfPlan.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=CaFree;
end;


procedure TFrmConfPlan.FormCreate(Sender: TObject);
begin
label1.caption:='';
caption:= Ms(47)+' '+ Ms(125);
label3.caption:=Ms(125);

    BtnBuscar.Datasource:= DGeneral.DataCLI;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := DGeneral.CLIENTES.Fields[1];

Dbserie.KeyValue:=Bases.GSERIE.fieldbyname('G_COD').AsString;
partida.KeyValue:=Dgeneral.PLANALB.fieldbyname('G_COD').AsString;
end;


procedure TFrmConfPlan.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (key=45) then
key:=0;
end;


procedure TFrmConfPlan.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#27 then
begin
Querycli.Close;
panel1.Enabled:=True;
partida.SetFocus;
end;
end;


procedure TFrmConfPlan.Edit1Exit(Sender: TObject);
begin
if (edit1.Text<>'') and not (Dgeneral.clientes.locate('CLI_COD',edit1.text, [])) then
begin
Missatge(Ms(125)+' '+ edit1.text+' '+ Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
edit1.SetFocus;
Exit;
end;
   if edit1.Text<>'' then
   begin
   label1.Caption:=Dgeneral.clientes.fieldbyname('CLI_RAZ').asstring;

      if not dGeneral.CliPlan.locate('Cliente'+';'+'Plantilla'+';'+'Serie',vararrayof([Edit1.text,Partida.KeyValue,DbSerie.Text]),[]) then
      begin         {Si no hi es Linea Nova }
          dGeneral.CliPlan.append;
     dGeneral.CliPlan.fieldbyname('serie').asstring:=DbSerie.Text;
     dGeneral.CliPlan.fieldbyname('cliente').asstring:=Edit1.Text;
     dGeneral.CliPlan.fieldbyname('plantilla').asstring:=partida.KeyValue;
          dGeneral.CliPlan.post;
      end;
   end;

    Querycli.close;
    QueryCli.sql.clear;
    QueryCli.sql.add('select * FROM CLIPLAN');
    QueryCli.sql.add('WHERE (plantilla='''+inttostr(PArtida.KeyValue)+''')');
        if edit1.text<>'' then
        QueryCli.sql.add('AND (cliente='''+edit1.text+''')')
        else
        QueryCli.sql.add('ORDER BY CLIENTE,SERIE');
    Querycli.Open;

    panel1.Enabled:=False;
    dbgrid1.SelectedIndex:=2;
    dbgrid1.SetFocus;
end;



procedure TFrmConfPlan.btnBuscarClick(Sender: TObject);
begin
    btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmConfPlan.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmConfPlan.BtnAnularClick(Sender: TObject);
begin
if Edit1.text<>'' then
 if missatge(Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)= 6 then
 Querycli.delete;
end;



procedure TFrmConfPlan.Edit1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnBuscarClick(Sender);
end;


procedure TFrmConfPlan.ComboBox1KeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;
end;


procedure TFrmConfPlan.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key=#13)then
begin
        if (dbgrid1.Focused) then
        dbgrid1.SelectedIndex:=dbgrid1.SelectedIndex+1
        else
        perform(wm_nextdlgctl,0, 0);
end;
end;



procedure TFrmConfPlan.Edit1Enter(Sender: TObject);
begin
label1.caption:='';
end;



end.

