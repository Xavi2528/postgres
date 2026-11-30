unit ApunteC;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Grids,utils, Editdate, buscar1, EditConta, DBGrids,Variants;

type
  TFrmApunteC = class(TForm)
    Panel2: TPanel;
    Animate1: TAnimate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    Panel1: TPanel;
    Label2: TLabel;
    EditDate4: TEditDate;
    Panel7: TPanel;
    DBserie: TComboBox;
    Panel8: TPanel;
    btnOk: TSpeedButton;
    EditDate1: TEditDate;
    Label3: TLabel;
    Panel4: TPanel;
    Label1: TLabel;
    Edit1: TEdit;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DBserieKeyPress(Sender: TObject; var Key: Char);
    procedure btnOkClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);

  private
    { Private declarations }
       Taula: TTable;
  public
    { Public declarations }
 end;

var
     FrmApunteC: TFrmApunteC;

implementation

{$R *.DFM}
uses Idiomas, DmGeneral, DataBases,Ucrear, DmContab;



procedure TFrmApunteC.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmApunteC.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    if (key=116) then
    panel7.visible:=not(panel7.visible);
end;


procedure TFrmApunteC.btnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmApunteC.FormCreate(Sender: TObject);
begin
AbreData( TDMconta,DMConta);
Taula:=  dmconta.diario;

Label3.caption:=Ms(490);
Label1.caption:='o copiar '+Ms(401);

 editDate1.text:=datetostr(date);
 editDate4.text:=datetostr(date);
end;


procedure TFrmApunteC.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(Dmconta);
Action:=caFree;
end;


procedure TFrmApunteC.DBserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmApunteC.btnOkClick(Sender: TObject);
var
num_lin,num_alb,I:integer;
nomi,nom_Camp,clave:string;
acceso:boolean;
begin
nomi:='6';

  acceso:=False;
if (strtodate(editdate4.text)<strtodate(Bases.Empresa.fieldbyname('G_FEI').asstring))
  or (strtodate(EditDate4.text)>strtodate(Bases.Empresa.fieldbyname('G_FEF').asstring)) then
acceso:=True;

if (Bases.Empresa.fieldbyname('G_FEC').asstring<>'')
 and (strtodate(EditDate4.text)<strtodate(Bases.Empresa.fieldbyname('G_FEC').asstring)) then
acceso:=True;
             if acceso then
             begin
             Missatge(Ms(158),Ms(105),Application, mb_ok+mb_iconstop);
             Exit;
       	     end;

if missatge('Copiar al '+Editdate4.Text+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
Exit;
  Animate1.active:=True;
     Bases.queryCli.close;
     Bases.queryCli.sql.clear;
     Bases.QueryCli.sql.add('SELECT * from '+Taula.Tablename);

             if Edit1.Text<>'' then
             Bases.QueryCli.sql.add('WHERE LIN_DOC='+ Edit1.text)
             else
             begin
             Bases.QueryCli.sql.add('WHERE (LIN_FEC = "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
             Bases.QueryCli.sql.add('AND LIN_TIP='+ nomi);
             end;

     Bases.QueryCli.sql.add('AND (LIN_SER'+'='''+Dbserie.text+''')');
     Bases.QueryCli.sql.add('ORDER BY LIN_CLAVE');
     Bases.QueryCli.OPEN;
       if (Bases.QueryCli.eof) then
       begin
       animate1.active:=false;
       Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
       Exit;
       end;         
                      { Busca el número d'apunt }
        Bases.Empresa.refresh;
	Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[]);
	     num_alb:=Bases.empresa.Fieldbyname('G_APU'+Dbserie.Text).asInteger+1;
        Bases.Empresa.Edit;

           while not Bases.QueryCli.eof do
           begin
           clave:=Bases.QueryCli.fieldbyname('LIN_CLAVE').asstring;
           num_lin:=1;
              while not (Bases.QueryCli.eof) and (Bases.QueryCli.fieldbyname('LIN_CLAVE').asstring=clave)  do
              begin
              Taula.Append;
                 for I:=0 to Bases.QueryCli.FieldCount-1 do
                 begin
                 nom_camp:=uppercase(Bases.QueryCli.Fields[I].FieldName);
                   if (nom_camp<>'LIN_CLAVE') and (nom_camp<>'LIN_NUM') and (nom_camp<>'LIN_DOC') then
                   Taula.Fieldbyname(nom_camp).asstring:=Bases.QueryCli.Fields[I].asstring;
                 end;
                   Taula.Fieldbyname('LIN_FEC').asstring:=Editdate4.Text;
                   Taula.Fieldbyname('LIN_DOC').asinteger:= num_alb;
                   Taula.Fieldbyname('LIN_CLAVE').asstring:= dbSerie.Text + Trim(Inttostr(num_alb));
                   Taula.Fieldbyname('LIN_NUM').asinteger:= num_lin;
                   Taula.Fieldbyname('LIN_SER').asstring:= dbSerie.Text;
                   Taula.post;
              Bases.QueryCli.next;
                 inc(Num_lin);
              end;
                 inc(Num_alb);
           end;
               	  Bases.Empresa.Fieldbyname('G_APU'+dbserie.Text).asInteger:=num_alb-1;
                  Bases.Empresa.Post;
 animate1.active:=false;
 Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconInformation);
 close;
end;



procedure TFrmApunteC.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9','*',#8]) then
key:=#0;
end;



end.

