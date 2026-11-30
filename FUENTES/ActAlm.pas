unit ActAlm;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, Editdate, buscar1, DBGrids,Variants;

type
  TFrmActAlm = class(TForm)
    Panel3: TPanel;
    Salir: TSpeedButton;
    Edit1: TEditDate;
    Label10: TLabel;
    Edit4: TEditDate;
    Label6: TLabel;
    Label3: TLabel;
    Edit2: TEdit;
    Label4: TLabel;
    Edit3: TEdit;
    Label5: TLabel;
    Label7: TLabel;
    DBGrid1: TDBGrid;
    BtnOk: TSpeedButton;
    Animate1: TAnimate;
    Rtipo: TRadioGroup;
    BtnGrid: TSpeedButton;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure Edit1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DBGrid1Exit(Sender: TObject);
    procedure BtnOkClick(Sender: TObject);
    procedure Edit1Enter(Sender: TObject);
    procedure BtnGridClick(Sender: TObject);
    procedure DBGrid1Enter(Sender: TObject);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
    hay_alb:string;
    Taula:Ttable;
    Nom_camp:String;
    procedure CreaQuery;
 public
    { Public declarations }
 end;

var
     FrmActAlm: TFrmActAlm;

implementation

{$R *.DFM}
uses Idiomas, RepListAlb,Ucrear, DmGeneral, DmAlbara, DataBases, General,
  DmCompra;


procedure TFrmActAlm.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmActAlm.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmActAlm.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmActAlm.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconexclamation);
end;


procedure TFrmActAlm.FormCreate(Sender: TObject);
begin
AbreData( TDMalbaran,DMAlbaran);
Bases.querycli.CLOSE;
   Rtipo.items.add(Ms(317));
   Rtipo.items.add(Ms(319));
   Rtipo.ItemIndex:=0;
Taula:=Dmalbaran.Datacab.dataset as ttable;
dbgrid1.Columns[0].title.Caption:=Ms(198);
dbgrid1.Columns[1].title.caption:=Ms(197);
dbgrid1.Columns[3].title.Caption:=Ms(125);
dbgrid1.Columns[4].title.caption:=Ms(36);
Nom_Camp:='ALB_CLAVE';
    edit1.text:=DateToStr(date);
    edit4.text:=DateToStr(date);
    label3.caption:=Ms(197);
    label7.caption:=Ms(125);
caption:=Ms(163);
end;


procedure TFrmActAlm.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);
Bases.querycli.close;
Action:=caFree;
end;


procedure TFrmActAlm.DBGrid1Exit(Sender: TObject);
begin
keypreview:=True;
Edit1.setfocus;
end;


procedure TFrmActAlm.CreaQuery;
begin
animate1.active:=True;
Bases.queryCli.sql.clear;
    Bases.QueryCli.sql.add('SELECT alb_clave,alb_fec,alb_cli,cli_raz,alb_via,alb_dto,alb_pts,alb_st');
    Bases.QueryCli.sql.add('FROM '+Taula.Tablename+',clients WHERE (alb_cli=cli_cod)');
    Bases.QueryCli.sql.add('AND (ALB_ST='''+hay_alb+''')');
  	Bases.QueryCli.sql.add('AND ( ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
   	Bases.QueryCli.sql.add('AND ( ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit4.text))+'")');
   	if (edit2.text<>'')  and (edit3.text<>'') then   //ENTRE CLIENTS
        begin
   	Bases.QueryCli.sql.add('AND ( CLI_COD >= '''+edit2.text+''')');
   	Bases.QueryCli.sql.add('AND ( CLI_COD <= '''+edit3.text+''')');
        end;
   	Bases.QueryCli.SQL.Add('Order by '+Nom_camp);

    Bases.QueryCli.open;
animate1.active:=False;

    if Bases.QueryCli.eof then // no hay datos
    begin
    Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
    Edit1.setfocus;
    end
    else
    dbgrid1.setfocus;
end;


procedure TFrmActAlm.BtnOkClick(Sender: TObject);
var
Clave:String;
begin
if (Bases.querycli.State=dsInactive) then
Exit;
   if missatge(Rtipo.items[Rtipo.Itemindex]+', '+Ms(99),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
   begin
     Bases.Querycli.first;
    animate1.active:=true;
      while not Bases.queryCli.eof  do
      begin
         clave:=Bases.Querycli.fieldbyname('ALB_CLAVE').asString;
         try
       	 Taula.locate( 'Alb_clave', clave,[]);
         Taula.Edit;
         Taula.fieldbyname('ALB_ST').asstring:=hay_alb;
		if Rtipo.itemindex=0 then
	         Taula.fieldbyname('ALB_ST').asstring:='S'
		else
        	 Taula.fieldbyname('ALB_ST').asstring:='';
	         Stlinea(Clave,hay_alb,dmalbaran.ALBLIN);
         Taula.Post;
         except
         end;
       	Bases.querycli.Next;
      end;
	 animate1.active:=False;
         missatge(Ms(115),Ms(105),application,mb_ok+mb_iconinformation );
         Edit1.setfocus;
    end;
end;



procedure TFrmActAlm.Edit1Enter(Sender: TObject);
begin
Bases.querycli.close;
end;


procedure TFrmActAlm.BtnGridClick(Sender: TObject);
begin
if Rtipo.itemindex=0 then
hay_alb:=''
else
hay_alb:='S';
	CreaQuery;
end;

procedure TFrmActAlm.DBGrid1Enter(Sender: TObject);
begin
keypreview:=False;
end;

procedure TFrmActAlm.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#27 then
Edit1.setfocus;
end;

end.

