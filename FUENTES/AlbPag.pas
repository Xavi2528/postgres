unit AlbPag;

interface

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, Mask, Dbnum, Grids, DBGrids, StdCtrls, ExtCtrls, DBTables, DB,
  buscar1, DBCtrls, Editdate;


type
  TFrmAlbPag = class(TForm)
    Panel5: TPanel;
    DBGrid1: TDBGrid;
    Panel3: TPanel;
    Btnsalir: TSpeedButton;
    Label10: TLabel;
    BtnAnular: TSpeedButton;
    btnBuscar: Tbuscar1;
    Edit1: TEdit;
    Edit3: TEdit;
    Panel1: TPanel;
    Label4: TLabel;
    Label5: TLabel;
    Nueva: TSpeedButton;
    Label6: TLabel;
    DBSerie: TDBLookupComboBox;
    Edit2: TEdit;
    Label7: TLabel;
    dbedit4: TDBNum;
    Label1: TLabel;
    Label3: TLabel;
    DbEdit1: TEditDate;
    Label8: TLabel;
    DBNum1: TDBNum;
    DBreparte: TDBLookupComboBox;
    DBEdit2: TDBEdit;
    DBEdit9: TDBEdit;
    Label2: TLabel;
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormCreate(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure Edit1Exit(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure NuevaClick(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure Edit2Enter(Sender: TObject);
    procedure Edit1Enter(Sender: TObject);
    procedure DBGrid1DrawColumnCell(Sender: TObject; const Rect: TRect;
      DataCol: Integer; Column: TColumn; State: TGridDrawState);
    procedure DBSerieKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Edit2Exit(Sender: TObject);
    procedure Edit5Exit(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure DBEdit9Exit(Sender: TObject);
    procedure DbEdit1Exit(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
	    Taula: TTable;
	    saldo:real;
  	    buscar:boolean;
     procedure Grabar;
     procedure RecalSaldo;
     procedure modifica;
   public
    { Public declarations }
  end;

var
      FrmAlbPag: TFrmAlbPag;


implementation

{$R *.DFM}
uses Idiomas, utils, DmAlbara, Ucrear, DmGeneral, DataBases;


procedure TFrmAlbPag.BtnSalirClick(Sender: TObject);
begin
 close;
end;


procedure TFrmAlbPag.BtnAnularClick(Sender: TObject);
var
boton:integer;
begin
if (Edit1.Text='') or (Taula.RecordCount=0) or (panel1.visible) then
Exit;
 boton:=missatge(Ms(205)+'?',Ms(105),application,mb_yesno + mb_iconexclamation);
         if boton=6  then
         begin
	 saldo:=Taula.fieldbyname('lin_sal').asFloat-Taula.fieldbyname('lin_tot').asFloat+Taula.fieldbyname('lin_can').asFloat;
         TAULA.delete;
         RecalSaldo;
         end;
end;


procedure TFrmAlbPag.RecalSaldo;
begin
    	 while (Taula.FieldByName('LIN_CLI').AsString = Edit1.text)
		   and (not Taula.Eof) do
         begin
             saldo:=saldo+Taula.fieldbyname('lin_tot').asFloat;
	     saldo:=saldo-Taula.fieldbyname('lin_can').asfloat;
             Taula.edit;
    	     Taula.fieldbyname('lin_sal').asFloat:= saldo;
             Taula.post;
	     Taula.Next;
         end;
end;


procedure TFrmAlbPag.FormClose(Sender: TObject; var Action: TCloseAction);
begin
if panel1.visible then
grabar;
 CierraData(DmAlbaran);
  Action := caFree;
end;


procedure TFrmAlbPag.FormCreate(Sender: TObject);
begin
AbreData( TDMalbaran,DMAlbaran);
  caption:=Ms(91);
    Taula:=Dmalbaran.AlbPag;
    Label10.Caption := Ms(125);
DBNUM1.Decimals:=totdec;
DBedit4.Decimals:=totdec;
	dbgrid1.columns[0].title.caption:=Ms(197);
	dbgrid1.columns[1].title.caption:=Ms(198);
	dbgrid1.columns[2].title.caption:=Ms(143);
	dbgrid1.columns[5].title.caption:=Ms(188);
    Label7.caption:=Ms(198);
    Label5.caption:=Ms(197)+' '+Ms(188);
    Label4.caption:=Ms(203);
    Label1.caption:=Ms(143);
end;


procedure TFrmAlbPag.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmAlbPag.Edit1Exit(Sender: TObject);
begin
{Busca el cliente}
 if (Edit1.Text='') or (not(dGeneral.CLIENTES.Locate('cli_cod',Edit1.Text,[]))) then
 begin
 Missatge(Ms(125)+' '+ Edit1.text+' '+ Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
    Edit1.SetFocus;
    Exit;
 end;
    Edit1.enabled:=False;
    Edit3.text:=dGeneral.CLIENTES.fieldbyname('cli_raz').asString;
    Taula.filter:=Taula.fields[1].fieldName+'='+Edit1.Text;
    {recalcula el saldo total}
    Taula.First;
	 saldo:= 0;
    RecalSaldo;
    dbgrid1.Datasource:=Dmalbaran.DataAlbPag;
end;


procedure TFrmAlbPag.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
begin
  key:= #0;
   if (dbgrid1.focused) then
   modifica
   else
   perform(wm_nextdlgctl,0, 0);
end;
    if key=#27 then
    begin
	if panel1.visible then
    	grabar
	else
        begin
        Edit1.enabled:=True;
        Edit1.setfocus;
        end;
    end;
end;


procedure TFrmAlbPag.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
   if (ord(key)=113) then
   if (Edit2.focused) or (edit1.focused) then 
   btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmAlbPag.NuevaClick(Sender: TObject);
var
serie:string;
begin
	if (Edit1.Text='') or (panel1.visible) then
	Exit;
Label2.caption:='';
buscar:=False;
	serie:=Taula.fieldbyname('LIN_SERIE').asstring;
	edit2.text:=Taula.fieldbyname('LIN_DOC').asstring;
Dbedit1.Text:=datetostr(Date);
Panel1.visible:=True;
dbgrid1.enabled:=False;
	 bases.Gserie.first;
 Taula.append;
	if serie='' then
	serie:=Bases.gserie.fields[0].asstring;
  Taula.fieldbyname('LIN_SERIE').asstring:=serie;

  if edit2.text<>'' then
  Dbedit1.setfocus
  else
  Dbserie.setfocus;
end;


procedure TFrmAlbPag.DBGrid1DblClick(Sender: TObject);
begin
Modifica;
end;


procedure TFrmAlbPag.Modifica;
begin
if (Taula.RecordCount=0) then
Exit;
try
    Label2.caption:='';
    buscar:=True;
    dbgrid1.enabled:=False;
dbedit1.text:=Taula.fieldbyname('lin_fec').asstring;
Edit2.text:=Taula.fieldbyname('lin_doc').asstring;
saldo:=Taula.fieldbyname('lin_sal').asFloat;
saldo:=saldo-Taula.fieldbyname('lin_tot').asFloat+Taula.fieldbyname('lin_can').asFloat;
Taula.Edit;
 if Taula.fieldbyname('lin_can').asfloat=0 then
 Taula.fieldbyname('lin_can').asfloat:=Taula.fieldbyname('lin_tot').asFloat;
 
Panel1.visible:=True;
dbedit1.setfocus;
except
Missatge(caption+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
Panel1.visible:=false;
dbgrid1.enabled:=True;
dbgrid1.setfocus;
end;
end;


procedure TFrmAlbPag.Edit2Enter(Sender: TObject);
begin
Edit2.Onexit:=Edit2Exit;
    BtnBuscar.Datasource:=Dmalbaran.Datacab;
    BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+1 Docum.');
    BtnBuscar.Camps.Add('+2 Serie');
    BtnBuscar.Camps.Add('+4 '+Ms(197));
    BtnBuscar.Camps.Add('+3 '+Ms(125));
    BtnBuscar.Camps.Add('+5 '+Ms(203));
    BtnBuscar.Field := Dmalbaran.Albcab.Fields[1];
end;


procedure TFrmAlbPag.Edit1Enter(Sender: TObject);
begin
   dbgrid1.Datasource:=nil;
 BtnBuscar.Datasource:=dGeneral.DataCli;
 BtnBuscar.Camps.Clear;
 BtnBuscar.Camps.Add('+0 '+Ms(125));
 BtnBuscar.Camps.Add('+1 '+Ms(36));
 BtnBuscar.Camps.Add('+2 '+Ms(2));
 BtnBuscar.Field := dGeneral.clientes.Fields[1];
end;


procedure TFrmAlbPag.DBGrid1DrawColumnCell(Sender: TObject;
  const Rect: TRect; DataCol: Integer; Column: TColumn;
  State: TGridDrawState);
begin
  if (gdSelected in State) then
  begin
  dbgrid1.Canvas.brush.color:=$00D96C00;;
  dbgrid1.Canvas.Font.color:=clwhite;
  dbgrid1.DefaultDrawColumnCell(rect,datacol,column,state);
  end;
end;


procedure TFrmAlbPag.Grabar;
begin
 dbgrid1.enabled:=True;
 Edit2.Onexit:=nil;
  if missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion)=6 then
  begin
	    if not buscar then
            begin
  	    Taula.fieldbyname('lin_CLAVE').asstring:=Dbserie.KeyValue+trim(Edit2.Text);
  	    Taula.fieldbyname('lin_doc').asstring:=Edit2.Text;
  	    Taula.fieldbyname('lin_cli').asstring:=Edit1.Text;
            end;
   Taula.fieldbyname('lin_fec').asstring:=dbedit1.text;
   Taula.post;
       RecalSaldo;
  end
  else
  Taula.cancel;

Panel1.visible:=False;
Taula.refresh;
Dbgrid1.setfocus;
end;


procedure TFrmAlbPag.DBSerieKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
key:=0;
end;


procedure TFrmAlbPag.Edit2Exit(Sender: TObject);
begin
 if (Edit2.text<>'') then
 begin
   if (Dmalbaran.albcab.locate( 'Alb_clave', trim(Dbserie.text) + trim(Edit2.text),[])) then
   begin
   Taula.fieldbyname('LIN_TOT').asString:=Dmalbaran.albcab.fieldbyname('alb_pts').asstring;
     if Taula.fieldbyname('LIN_REP').asString='' then
     Taula.fieldbyname('LIN_REP').asString:=Dmalbaran.albcab.fieldbyname('alb_REP').asstring;
   dbedit1.setfocus;
   end
   else
   Edit2.text:='';
 end;
end;


procedure TFrmAlbPag.Edit5Exit(Sender: TObject);
begin
grabar;
end;


procedure TFrmAlbPag.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#27 then
Close;
	if not(key in ['0'..'9', #8]) then
	key:=#0;
end;

procedure TFrmAlbPag.DBEdit9Exit(Sender: TObject);
begin
grabar;
end;


procedure TFrmAlbPag.DbEdit1Exit(Sender: TObject);
begin
label2.caption:=Ms(24+DayofWeek(strTodate(dbedit1.text)));
end;


procedure TFrmAlbPag.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;

end.



