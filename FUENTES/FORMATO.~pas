unit FORMATO;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, DBGrids, Dbnum;


type
  TFrmFormato = class(TForm)
    Panel2: TPanel;
    DBGrid1: TDBGrid;
    DBEdit4: TDBEdit;
    Label1: TLabel;
    Label6: TLabel;
    Panel3: TPanel;
    DBEdit8: TDBEdit;
    Label4: TLabel;
    Label3: TLabel;
    DBEdit2: TDBEdit;
    ComboBox2: TComboBox;
    Label9: TLabel;
    DBText2: TDBText;
    DBEdit1: TDBEdit;
    Label5: TLabel;
    Label8: TLabel;
    DBEdit3: TDBEdit;
    ComboBox1: TComboBox;
    FMaxH: TEdit;
    Label10: TLabel;
    ComboBox3: TComboBox;
    Label11: TLabel;
    Label12: TLabel;
    DBNum1: TDBNum;
    Panel4: TPanel;
    BtnModifica: TSpeedButton;
    BtnSalir: TSpeedButton;
    dBSERIE: TDBLookupComboBox;
    CheckN: TCheckBox;
    DBEdit5: TDBEdit;
    Label2: TLabel;
    CheckC: TCheckBox;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure DBEdit1KeyPress(Sender: TObject; var Key: Char);
    procedure DBEdit2Exit(Sender: TObject);
    procedure DBGrid1Enter(Sender: TObject);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure ComboBox2KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure ComboBox2KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1Exit(Sender: TObject);
    procedure BtnmodificaClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure dBSERIEExit(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
  private
    { Private declarations }
    dbserie_ant:string;
    procedure TableCanvi;
    procedure Grabar;
    function Comprovar:boolean;
  public
    { Public declarations }
  end;

var
    FrmFormato: TFrmFormato;

implementation

{$R *.DFM}
uses DataBases, Idiomas;


procedure TFrmFormato.TableCanvi;
begin
  if (dbserie_ant<>'') and (bases.Gimpres.fields[0].Asstring<>Dbserie_ant)  then
  Comprovar;
     if dbserie.text<>'' then
	 begin
     dbserie_ant:=bases.Gimpres.fields[0].Asstring;
     Bases.formato.close;
	 bases.formato.tablename:=bases.Gimpres.fieldbyname('G_dbf').asString;
     Bases.formato.Open;
     FmaxH.text:=Bases.formato.fieldbyname('fmaxh').asstring;
     dbgrid1.setfocus;
     end;
end;


procedure TFrmFormato.FormKeyPress(Sender: TObject; var Key: Char);
begin
    if (key = #27) and (Panel3.visible) then
    grabar;

if (key = #13) then
perform(wm_nextdlgctl,0, 0);
end;



procedure TFrmFormato.BtnSalirClick(Sender: TObject);
begin
 close;
end;


procedure TFrmFormato.DBEdit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmFormato.DBEdit2Exit(Sender: TObject);
begin
grabar;
end;


procedure TFrmFormato.Grabar;
begin
 Bases.formato.edit;

 if missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion)=6 then
 begin
 Bases.formato.fieldbyname('FLETRA').asInteger:=ComboBox2.ItemIndex;
 Bases.formato.fieldbyname('FPOS').asString:=ComboBox1.Text;

 	if checkC.Checked=True  then
	Bases.formato.fieldbyname('FDATO').asstring:='COPIA'
	else
	Bases.formato.fieldbyname('FDATO').asstring:='';

	if checkN.Checked=True  then
	Bases.formato.fieldbyname('FTIPO').asstring:='N'
	else
	Bases.formato.fieldbyname('FTIPO').asstring:='';

	if Combobox3.itemindex=0 then
	bases.formato.fieldbyname('FALIG').asString:='I'
	else
	bases.formato.fieldbyname('FALIG').asString:='D';
 Bases.formato.post;
 end
 else
 Bases.formato.cancel;
     dbgrid1.setfocus;
end;


function TFrmFormato.Comprovar:boolean;
var
Q:Tquery;
begin
Result:=true;
if Bases.formato.state=dsInactive then
Exit;
    bases.formato.DisableControls;
    bases.formato.First;
       	if (trim(FmaxH.text)<>'') then
       	begin
        Bases.formato.First;
             while not(bases.formato.EOF) do
             begin
             Bases.formato.edit;
             Bases.formato.fieldbyname('Fmaxh').asstring:=Fmaxh.text;
             Bases.formato.Next;
             end;
        end;
	        Bases.formato.First;
             while not(bases.formato.EOF) do
             begin
                 If (bases.formato.fieldbyname('Frow').asinteger>strtoint(Fmaxh.text)) then
            	 begin	  //Linea incorrecta
	    	     bases.formato.edit;
		     Bases.formato.fieldbyname('Frow').asstring:=Fmaxh.text;
	         end;
	            bases.formato.Next;
             end;
                 	Q:=Tquery.create(nil);
       	    try
            bases.FORMATO.close;
   			Q.DatabaseName:=unitat+'\facwin';
	        Q.SQL.Add('select * FROM '+Bases.formato.Tablename);
	    	Q.SQL.Add('ORDER BY fpos,frow,fcol');
	      	bases.FORMATO.BatchMove(Q,batCopy);
            except
   		    Missatge(Ms(231),Ms(105), Application, mb_ok+mb_iconhand);
    	    end;
         Q.free;
         bases.formato.EnableControls;
end;


procedure TFrmFormato.DBGrid1Enter(Sender: TObject);
begin
 Keypreview:=false;
 Panel3.visible:=false;
 dbedit3.visible:=false;
end;


procedure TFrmFormato.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;
    if (key = #13) then
    BtnModificaClick(Self);
end;


procedure TFrmFormato.FormClose(Sender: TObject; var Action: TCloseAction);
begin
if Panel3.visible then
begin
action:=CaNone;
Missatge(Ms(44),Ms(105), Application, mb_ok+mb_iconhand);
end
else
    If not Comprovar then
	action:=CaNone
    else
    begin
    bases.formato.close;
    Action:=caFree;
    end;
end;



procedure TFrmFormato.ComboBox2KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
Key:=0;
end;


procedure TFrmFormato.ComboBox2KeyPress(Sender: TObject; var Key: Char);
begin
Key:=#0;
end;


procedure TFrmFormato.DBGrid1Exit(Sender: TObject);
begin
 Keypreview:=true;
end;


procedure TFrmFormato.BtnmodificaClick(Sender: TObject);
begin
If not dbgrid1.focused then
Exit;
Panel3.visible:=true;
Combobox2.itemindex:=bases.formato.fieldbyname('FLETRA').asInteger;

if bases.formato.fieldbyname('FALIG').asstring='I' then
Combobox3.itemindex:=0
else
Combobox3.itemindex:=1;

Combobox1.items.clear;
if (bases.formato.fieldbyname('FPOS').asstring='L') then
combobox1.Items.Add('L')
else
begin
combobox1.Items.Add('C');
combobox1.Items.Add('P');
end;

checkN.caption:=Ms(453);
if Bases.formato.fieldbyname('FTIPO').asstring='N' then
checkN.Checked:=True
else
checkN.Checked:=False;

if Bases.formato.fieldbyname('FDATO').asstring='COPIA' then
checkC.Checked:=True
else
checkC.Checked:=False;


if (bases.formato.fieldbyname('FCAMP').asstring='FROTULO') then
{ *** ES es un Rótulo ***}
dbedit3.visible:=true;

combobox1.Text:=bases.formato.fieldbyname('FPOS').asstring;
dbedit1.setfocus;
end;


procedure TFrmFormato.FormCreate(Sender: TObject);
begin
caption:=Ms(298);
Bases.gimpres.First;
dbserie.keyvalue:=Bases.Gimpres.fields[0].asString;
        Label1.caption:=Ms(288);
        Label4.caption:='Col.';
        Label3.caption:='Linea';
        Label5.caption:=Ms(291);
        Label6.caption:=Ms(289);
        Label8.caption:=Ms(227)+' C/P';
        Label9.caption:=Ms(292);
        Label10.caption:=Ms(291)+' R.';
        Label11.caption:=Ms(295);
        Label12.caption:=Ms(296);
        Label2.caption:=Ms(475);

        dbgrid1.columns[0].title.caption:=Ms(2);
        dbgrid1.columns[1].title.caption:=Ms(227);
        dbgrid1.columns[2].title.caption:=Ms(291);
        dbgrid1.columns[4].title.caption:='Col.';
        dbgrid1.columns[3].title.caption:='Linea';
	dbgrid1.columns[6].title.caption:=Ms(291)+' R.';
end;


procedure TFrmFormato.dBSERIEExit(Sender: TObject);
begin
  TableCanvi;
end;


procedure TFrmFormato.DBGrid1DblClick(Sender: TObject);
begin
BtnModificaClick(Self);
end;


end.
