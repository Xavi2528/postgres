unit ConfRep;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, buscar1, DBGrids, Idiomas, BDE,Variants;

type
  TFrmConfRep = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    DBGrid1: TDBGrid;
    Panel1: TPanel;
    Edit1: TEdit;
    Label3: TLabel;
    btnBuscar: Tbuscar1;
    BtnVenda: TSpeedButton;
    BtnAnular: TSpeedButton;
    DbRuta: TDBLookupComboBox;
    Label13: TLabel;
    Edit2: TEdit;
    Label15: TLabel;
    ComboBox1: TComboBox;
    QueryCli: TQuery;
    DSCli: TDataSource;
    UpdateSQL1: TUpdateSQL;
    BtnIns: TSpeedButton;
    procedure BtnSalirClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormCreate(Sender: TObject);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure Edit1Exit(Sender: TObject);
    procedure BtnVendaClick(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure BtnAnularClick(Sender: TObject);
    procedure Edit1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBGrid1Enter(Sender: TObject);
    procedure ComboBox1Exit(Sender: TObject);
    procedure ComboBox1KeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
    hay_ins:Integer;
    public
    { Public declarations }
  end;

var
    FrmConfRep: TFrmConfRep;

 
implementation

{$R *.DFM}
uses DataBases, DmGeneral;


procedure TFrmConfRep.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmConfRep.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=CaFree;
end;


procedure TFrmConfRep.FormCreate(Sender: TObject);
begin
caption:=Ms(452);
label3.caption:=Ms(125);
label15.caption:=Ms(324);

    BtnBuscar.Datasource:= DGeneral.DataCLI;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := DGeneral.CLIENTES.Fields[1];

  dbgrid1.Columns[0].title.caption:=Ms(186);
  dbgrid1.Columns[2].title.caption:=Ms(324);
  dbgrid1.Columns[3].title.Caption:=Ms(125);
  dbgrid1.Columns[4].title.caption:=Ms(2)+' '+mS(470);
  ComboBox1.itemindex:=1;
end;


procedure TFrmConfRep.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (key=45) then
key:=0;
end;


procedure TFrmConfRep.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#27 then
Combobox1.SetFocus
end;


procedure TFrmConfRep.Edit1Exit(Sender: TObject);
begin
if (edit1.text='') or not (Dgeneral.clientes.locate('CLI_COD',edit1.text, [])) then
begin    {  client inexistente }
Missatge(Ms(125)+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconstop);
hay_ins:=0;
Querycli.refresh;
panel1.visible:=False;
dbgrid1.setfocus;
Exit;
end;

if edit2.text='' then
edit2.Text:='1';

//Comproba que el client no estigui repe
if Dgeneral.CONFREP.locate('G_DIA'+';'+'G_RUT'+';'+'G_VIA'+';'+'G_CLI',
   vararrayof([combobox1.itemindex+1,dbruta.keyvalue,Edit2.Text,Edit1.Text]),[]) Then
Missatge(Ms(125)+Ms(331),Ms(105),Application, mb_ok+mb_iconstop)
else
begin
     if hay_ins=1 then     //INSERTAR client
     begin
     Dgeneral.CONFREP.locate('G_DIA'+';'+'G_RUT'+';'+'G_VIA'+';'+'G_CLI',
          vararrayof([combobox1.itemindex+1,QueryCli.fieldbyname('G_RUT').asstring,QueryCli.fieldbyname('G_VIA').asstring,QueryCli.fieldbyname('G_CLI').asstring]),[]);
     Dgeneral.CONFREP.insert;
     end
     else
     Dgeneral.CONFREP.Append;

     Dgeneral.CONFREP.fieldbyname('G_DIA').asInteger:=combobox1.itemindex+1;
     Dgeneral.CONFREP.fieldbyname('G_DES').asstring:=COPY(Dgeneral.CLIENTES.Fieldbyname('CLI_RAZ').asstring,1,8);
     if Dbruta.KeyValue<>null then
     Dgeneral.CONFREP.fieldbyname('G_RUT').asstring:= dbruta.keyvalue;
     Dgeneral.CONFREP.fieldbyname('G_VIA').asstring:= Edit2.Text;
     Dgeneral.CONFREP.fieldbyname('G_CLI').asstring:= Edit1.Text;
     Dgeneral.CONFREP.fieldbyname('G_NOM').asstring:= ComboBox1.Text;
     Dgeneral.CONFREP.Post;
end;

hay_ins:=0;
Querycli.refresh;
panel1.visible:=False;
dbgrid1.setfocus;
end;



procedure TFrmConfRep.BtnVendaClick(Sender: TObject);
begin
KeyPreview:=True;
hay_ins:=(Sender as TspeedButton).Tag;
Edit1.text:='';
Edit2.text:='';
panel1.Visible:=True;
dbruta.keyvalue:=Dgeneral.GRuta.fields[0].asstring;
dbruta.setfocus;
end;


procedure TFrmConfRep.btnBuscarClick(Sender: TObject);
begin
    btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmConfRep.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmConfRep.BtnAnularClick(Sender: TObject);
begin
 try
 if missatge(Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)= 6 then
 begin
 querycli.delete;
 end;
 except
 end;
end;



procedure TFrmConfRep.Edit1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnBuscarClick(Sender);
end;


procedure TFrmConfRep.DBGrid1Enter(Sender: TObject);
begin
KeyPreview:=False;
dbgrid1.SelectedIndex:=4;
end;


procedure TFrmConfRep.ComboBox1Exit(Sender: TObject);
begin
    Querycli.close;
    QueryCli.sql.clear;
    QueryCli.sql.add('select * FROM CONFREP WHERE G_DIA='+inttostr(combobox1.itemindex+1));
    Querycli.Open;
end;

procedure TFrmConfRep.ComboBox1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#13 then
dbgrid1.setfocus;
   if (key = #27) then
   close;
key:=#0;
end;

procedure TFrmConfRep.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key= #13) then
perform(wm_nextdlgctl,0, 0);
end;


procedure TFrmConfRep.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['1'..'9',#8]) then
key:=#0;
end;



end.

