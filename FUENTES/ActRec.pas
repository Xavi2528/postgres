unit ActRec;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, Editdate, buscar1, DBGrids, ArpeNumeroLetra,
  TxtRpt, EditConta,Variants, Printers;

type
  TFrmActRec = class(TForm)
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnBuscar: Tbuscar1;
    DBGrid1: TDBGrid;
    BtnSt: TSpeedButton;
    Panel1: TPanel;
    Label8: TLabel;
    BtnTools: TSpeedButton;
    BtnImp: TSpeedButton;
    NumeroLetra: TArpeNumeroLetra;
    BtnList: TSpeedButton;
    QueryCli: TQuery;
    DSCli: TDataSource;
    EditDate1: TEditDate;
    Panel2: TPanel;
    Label11: TLabel;
    EditConta1: TEditConta;
    BtnBuscar2: Tbuscar1;
    Edit8: TEdit;
    Panel6: TPanel;
    Label2: TLabel;
    Edit7: TEdit;
    Panel4: TPanel;
    CheckPor: TRadioGroup;
    Panel5: TPanel;
    Label14: TLabel;
    BoxSerie: TCheckBox;
    DBSerie: TDBLookupComboBox;
    Label15: TLabel;
    Label1: TLabel;
    Label9: TLabel;
    Edit6: TEdit;
    Edit5: TEdit;
    Label10: TLabel;
    Label6: TLabel;
    Edit4: TEditDate;
    Edit1: TEditDate;
    Label3: TLabel;
    Label12: TLabel;
    Label13: TLabel;
    Label5: TLabel;
    Label4: TLabel;
    Label7: TLabel;
    Edit2: TEdit;
    Edit3: TEdit;
    CheckB: TCheckBox;
    CheckB1: TCheckBox;
    Animate2: TAnimate;
    Btnremesa: TSpeedButton;
    CheckPago: TCheckBox;
    Panel7: TPanel;
    Label16: TLabel;
    Label17: TLabel;
    Label18: TLabel;
    EditConta2: TEditConta;
    EditConta3: TEditConta;
    BtnSuma: TSpeedButton;
    btnHis: TSpeedButton;
    TextReport: TTextReport;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit1Exit(Sender: TObject);
    procedure Edit4Exit(Sender: TObject);
    procedure DBGrid1Enter(Sender: TObject);
    procedure DBGrid1Exit(Sender: TObject);
    procedure BtnDstClick(Sender: TObject);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure BtnToolsClick(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
    procedure BtnListClick(Sender: TObject);
    procedure Edit2Enter(Sender: TObject);
    procedure BoxSerieClick(Sender: TObject);
    procedure CheckPorClick(Sender: TObject);
    procedure Edit2Exit(Sender: TObject);
    procedure DBGrid1DrawColumnCell(Sender: TObject; const Rect: TRect;
      DataCol: Integer; Column: TColumn; State: TGridDrawState);
    procedure Edit8Enter(Sender: TObject);
    procedure EditConta1Exit(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure DBGrid1TitleClick(Column: TColumn);
    procedure BtnremesaClick(Sender: TObject);
    procedure BtnSumaClick(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
    procedure CheckPagoExit(Sender: TObject);
    procedure btnHisClick(Sender: TObject);
    procedure Edit5KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure FormActivate(Sender: TObject);
  private
    { Private declarations }
    Taula,Taula1,TaulaFac:Ttable;
    NomDSource:TDataSource;
   TipPrev:String;
    function CreaQuery:boolean;
    procedure Grabar;
    procedure Modifica;
    procedure PantaDatos(hay_rem:boolean);
    function ComprovarDato(Serie:String):boolean;
    procedure ComprovaData;
    procedure ImprimeRec(Import:String);
  public
    { Public declarations }
   camp:string;
   orden:Integer;
 end;

var
     FrmActRec: TFrmActRec;

implementation

{$R *.DFM}
uses Idiomas, RepPago,Ucrear, DmGeneral, DmAlbara, DataBases, General,
  DmCompra, Remesa, ListPago,DMContab, RepRebut;


procedure TFrmActRec.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);

     if (key = #27) then
     begin
	if Panel1.visible then
        dbgrid1.setfocus
	else
        close;
     end;
end;


procedure TFrmActRec.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 begin
    if (Btnbuscar.Enabled=True) then
    Btnbuscar.SearchBtnClick(Self)
    else
    	if Panel1.visible=True then
        Btnbuscar2.SearchBtnClick(Self);
 end;
	if (Ord(key) = 40) then
	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38)  then
	perform(wm_nextdlgctl,1,0);
end;


procedure TFrmActRec.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmActRec.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconexclamation);
end;



procedure TFrmActRec.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMalbaran,DMAlbaran);
AbreData( TDMcompras,DMCompras);

  checkPago.caption:=Ms(96);
  Label15.caption:=Ms(150);
  BoxSerie.caption:=Ms(141);
	  Bases.Gserie.First;
	  DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;
  checkB.caption:=Ms(413);
  checkB1.caption:=Ms(414);
  checkPor.items.Add(Ms(43));
  checkPor.items.Add(Ms(412));
  caption:=Ms(408);
  btnImp.hint:='Imprimir '+Ms(357)+'/'+Ms(358)+' Alt-I';
  btnHis.hint:=Ms(108);
  btnList.hint:=Ms(282)+' Alt-L';
  btnTools.hint:=Ms(333)+' Alt-D';
dbgrid1.Columns[0].title.Caption:=Ms(150);
dbgrid1.Columns[1].title.caption:=Ms(340);
dbgrid1.Columns[2].title.Caption:=Ms(0);
dbgrid1.Columns[3].title.caption:=Ms(36);
dbgrid1.Columns[5].title.caption:=Ms(203);
dbgrid1.Columns[6].title.caption:=Ms(380);
dbgrid1.Columns[8].title.caption:=Ms(413);

    BtnBuscar.Hint :='Buscar '+Ms(125);
    Btnst.Hint := Ms(367)+' Alt-M';

    edit1.text:='01/01/'+inttostr(strtoint(any_act)-1);
    edit4.text:='31/12/'+inttostr(strtoint(any_act)+1);
    label3.caption:=Ms(197);
    label7.caption:=Ms(0);
    label2.caption:=Ms(203);
    label11.caption:=Ms(380);
    label18.caption:=Ms(380);
    Label12.Caption := '';
    Label13.Caption := '';
        BtnBuscar2.Camps.clear;
	BtnBuscar2.Datasource:= DGeneral.DataCuenta;
	BtnBuscar2.Camps.Add('+0 '+Ms(0));
   	BtnBuscar2.Camps.Add('+1 '+Ms(36));
   	BtnBuscar2.Camps.Add('+2 '+Ms(2));
    BtnBuscar2.Field := Dgeneral.Cuenta.Fields[1];

    TipPrev:=frm_General.TipPrev;

	if TipPrev='Venda' then  { fra.venda }
	begin
	checkpor.itemindex:=1;
	checkpor.visible:=False;
        caption:=Ms(357);
	end
        else
        begin
        checkPor.itemindex:=0;
        HelpContext:=903;
        end;
end;


procedure TFrmActRec.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);
CierraData(DmCompras);
Action:=caFree;
FrmActRec:=Nil;
end;


procedure TFrmActRec.Edit1Exit(Sender: TObject);
begin
 label12.caption:=Ms(24+DayofWeek(strTodate(edit1.text)));
end;


procedure TFrmActRec.Edit4Exit(Sender: TObject);
begin
 label13.caption:=Ms(24+DayofWeek(strTodate(edit4.text)));
end;


procedure TFrmActRec.DBGrid1Enter(Sender: TObject);
begin
Panel1.visible:=False;
Panel4.enabled:=False;
keypreview:=False;
end;


procedure TFrmActRec.DBGrid1Exit(Sender: TObject);
begin
keypreview:=True;
end;



function TFrmActRec.CreaQuery:Boolean;
var
st_select:string;
n:Integer;
begin
result:=true;
camp:='cli_cod';

orden:=1;
   for n:=0 to 8 do
   begin
    if n=1 then {inicialment ordena per data}
    dbgrid1.columns[1].title.color:=clWhite
    else
    dbgrid1.columns[n].title.color:=clSilver;
   end;

Taula:=Dmalbaran.Facrec;
Taula1:=NomdSource.dataset as TTable;
Taulafac:=Dmalbaran.Faccabc;
if (checkb.State=cbUnchecked) and (checkb1.State=cbUnChecked) then
checkb.state:=cbChecked;
st_select:='alb_clave,alb_num,alb_fecf,ALB_FACT,alb_fec,alb_cli,alb_pts';
st_select:=st_select+',alb_cta,alb_clavef,alb_serie,alb_rem,alb_ptsf,alb_Ctab,alb_cont,alb_any,alb_anyt,ALB_FACP';

	if checkPor.Itemindex=0 then
	begin
	camp:='g_cod';
	Taula:=DmCompras.Facrem;
	Taulafac:=Dmcompras.Facmc;
        st_select:=st_select+',G_des as cli_raz';
	end
        else
        st_select:=st_select+',cli_raz';

Querycli.sql.clear;
Querycli.sql.add('SELECT '+st_select+' FROM ":FACEMP:'+Taula.Tablename+'",":FACWIN:'+Taula1.Tablename+'"'+' WHERE (alb_cli='+camp+')');
Querycli.sql.add('AND ( ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
Querycli.sql.add('AND ( ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit4.text))+'")');

if (TipPrev<>'') and (TipPrev<>'Venda') then  {viene de la pantalla fra. recibidas}
st_select:='AND ALB_ANY='+any_act
else
st_select:='AND ALB_ANYT<='+any_act;


   if not (BoxSerie.Checked) and (Dbserie.KeyValue<>null) then
   st_select:=st_select+' AND (ALB_SERIE='''+Dbserie.Text+''')';

    if (checkb.state=cbUnChecked) and (checkb1.state=cbChecked)
       or (checkb.state=cbChecked) and (checkb1.state=cbUnChecked) then
    begin
       if (checkb.state=cbChecked) and (checkb1.state=cbUnChecked) then
          st_select:=st_select+' AND ALB_CTA=""'
       else
          st_select:=st_select+' AND ALB_CTA<>""';
    end;

    if (editconta2.text<>'') and (editConta3.text<>'') then
    begin
       if CheckB1.Checked then { mostra per Subcompta, es a dir el pagat/cobrat }
       begin
       st_select:=st_select+' AND (ALB_CTA>='''+editConta2.text+''')';
       st_select:=st_select+' AND (ALB_CTA<='''+editConta3.text+''')';
       end
       else                   { mostra per la PREVISIO }
       begin
       st_select:=st_select+' AND (ALB_CTAB>='''+editConta2.text+''')';
       st_select:=st_select+' AND (ALB_CTAB<='''+editConta3.text+''')';
       end;
    end;

    if (edit5.text<>'') and (edit6.text<>'') then
    begin
       st_select:=st_select+' AND (ALB_FACT>='''+edit5.text+''')';
       st_select:=st_select+' AND (ALB_FACT<='''+edit6.text+''')';
    end;
   	if (edit2.text<>'') and (edit3.text<>'') then
        begin
           st_select:=st_select+' AND ('+Camp+'>= '''+edit2.text+''')';
           st_select:=st_select+' AND ('+Camp+'<= '''+edit3.text+''')';
        end;
   Querycli.SQL.Add(st_select);
   Querycli.SQL.Add('');
   Querycli.SQL.Add('order by ALB_FEC');
   Querycli.open;
    if Querycli.Eof then // no hay datos
    begin
    Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
    result:=False;
    end;
end;


procedure TFrmActRec.BtnDstClick(Sender: TObject);
Begin
If EditConta3.text='' then
EditConta3.text:=EditConta2.text;

if (querycli.State=dsInactive) then
begin
	If not CreaQuery then
        begin
        Querycli.Close;
	Edit5.setfocus;
        end
	else
	Dbgrid1.setfocus;
end;
end;



procedure TFrmActRec.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#27 then
begin
Querycli.close;
Panel4.enabled:=True;
  if (TipPrev<>'') and (TipPrev<>'Venda') then  {viene de la pantalla fra. recibidas}
  close
  else
  Edit5.setfocus;
end;
if key=#13 then
Modifica;
end;


procedure TFrmActRec.Modifica;
begin
if (querycli.State=dsInactive)
   or (frm_general.label1.caption<>'') then
Exit;

if DBGrid1.SelectedRows.Count<=1 then
begin
	if (Querycli.fieldbyname('ALB_REM').asString<>'0') then
	begin
 	  Missatge(Ms(415),'Error',Application, mb_ok+mb_iconstop);
	  Exit;
	end;

      if (Querycli.fieldbyname('ALB_CONT').asString='S') then
      begin
         if (Querycli.fieldbyname('ALB_ANYT').asString=any_act) then
	 begin
          AbreData( TDMConta,DMConta);	{mira si está el asiento}
                if not (DmConta.Diario.Locate('Lin_tras',inttostr(checkPor.ItemIndex+1)+'/'+Querycli.fieldbyname('ALB_CLAVE').asString+'-'+Querycli.fieldbyname('ALB_ANY').asString,[])) then
                begin
		 Taula.Locate('ALB_CLAVE'+';'+'ALB_ANY',vararrayof([QueryCli.fieldbyname('ALB_CLAVE').asstring,Querycli.fieldbyname('ALB_ANY').asString]),[]);
		 Taula.edit;
		 Taula.fieldbyname('ALB_CONT').asString:='';
		 Taula.Post;
                    Querycli.close;
                    queryCli.Open;
                end
                else
   	        Missatge(Ms(415)+ ', '+MS(401)+' '+DmConta.Diario.Fieldbyname('LIN_clave').asstring,'Error',Application, mb_ok+mb_iconstop);
          CierraData(DMConta);
	end;
            Exit;
       end;
   end
else
  if not ComprovarDato('') then
  Exit;

Panel1.visible:=True;

if DBGrid1.SelectedRows.Count<=1 then
begin
Edit7.Text:=Querycli.fieldbyname('ALB_PTS').asstring;
Panel6.visible:=True;
end
else
Panel6.visible:=False;     {Pagar/cobrar Varias a la vez}
	{Cobros/PAgos}
    label8.caption:=Ms(197);
    Panel2.visible:=True;
    EditDate1.Text:=Querycli.fieldbyname('ALB_FEC').asstring;
    EditConta1.Text:=Querycli.fieldbyname('ALB_CTAB').asstring;
      if Querycli.fieldbyname('ALB_CTA').asstring<>'' then
      CheckPago.Checked:=True
      else
      CheckPago.Checked:=False;
     EditDate1.Setfocus;
end;



procedure TFrmActRec.Grabar;
var
hay_sel,L,I,num:Integer;
ANYC,nom_camp,Pts_Ant,Clave:string;
imp1,imp,total:real;
grabo:boolean;
begin
grabo:=True;
hay_sel:=0;
   if DBGrid1.SelectedRows.Count>0 then
   hay_sel:= DBGrid1.SelectedRows.Count-1;

   try
   imp:=strtofloat(edit7.text);
   except
   imp:=QueryCli.fieldbyname('ALB_PTS').asfloat;
   end;
      imp:=strtofloat(FloattostrF(imp,ffFixed,12,totDec));

    	if hay_sel<1 then
	begin
        imp1:= strtofloat(FloattostrF(QueryCli.fieldbyname('ALB_PTS').asfloat,ffFixed,12,totDec));
	  if imp>imp1 then
	  begin
	  grabo:=False;
	  Missatge(Ms(369),Ms(105),Application, mb_ok+mb_iconHand);
	  end;
	end;

if grabo then
try
Bases.Database1.StartTransaction;

for L:=0 to hay_sel do
begin
if hay_sel>=1 then
Querycli.Bookmark:=DBGrid1.SelectedRows.items[L];

Clave:=Querycli.fieldbyname('ALB_CLAVEF').asstring;
anyc:=Querycli.fieldbyname('ALB_ANY').asstring;
pts_ant:=QueryCli.fieldbyname('ALB_PTS').asString;

TaulaFac.locate( 'Alb_clave',Clave,[]);   {bloquea fra}
Taulafac.Edit;

num:=0;
Taula.Locate('ALB_CLAVE'+';'+'ALB_ANY',vararrayof([Querycli.fieldbyname('ALB_CLAVE').asstring,anyc]),[]);
Taula.Edit;
    Taula.fieldbyname('ALB_FEC').asstring:=EditDate1.text;
	    if checkPago.Checked then
            begin
	    Taula.fieldbyname('ALB_CTA').asstring:=editConta1.Text;
	    Taula.fieldbyname('ALB_ANYT').asString:= any_act;
            end
	    else
            begin
	    Taula.fieldbyname('ALB_CTA').asstring:='';
	    Taula.fieldbyname('ALB_ANYT').asString:= anyc;
            end;

 Taula.fieldbyname('ALB_CTAB').asstring:=EditConta1.text;

	if (hay_sel<1) and (FloattostrF(imp,ffFixed,12,totDec)<>FloattostrF( Strtofloat(pts_ant),ffFixed,12,totDec)) then
	Taula.fieldbyname('ALB_PTS').asstring:=FloattostrF(imp,ffFixed,12,totDec);
 Taula.Post;

if  (hay_sel<1) and (FloattostrF(imp,ffFixed,12,totDec)<>FloattostrF( Strtofloat(pts_ant),ffFixed,12,totDec)) then
begin				{crea una linea nova}
total:=strtofloat(pts_ant)-imp;
total:=Strtofloat(FloattostrF(total,ffFixed,12,totDec));

  {ultimo nº}
 Taula.Locate('ALB_CLAVEF'+';'+'ALB_ANY',vararrayof([Clave,anyc]),[]);
    while (Taula.FieldByName('ALB_CLAVEF').AsString = Clave)
          and (Taula.FieldByName('ALB_ANY').AsString = anyc)
    	  and not(Taula.eof) do
    begin
    num:=Taula.fieldbyname('ALB_NUM').asInteger;
    Taula.next;
    end;
num:=num+1;
Taula.append;
	 for I:=0 to QueryCli.FieldCount-1 do
    	 begin
       	 nom_camp:=uppercase(Querycli.Fields[I].FieldName);
         if (nom_camp<>'ALB_NUM') and  (nom_camp<>'ALB_CLAVE')
            and (nom_camp<>'CLI_RAZ') then
	 Taula.Fieldbyname(nom_camp).asstring:=Querycli.Fields[I].asstring;
    	 end;
Taula.fieldbyname('alb_CLAVE').asstring:=Taula.Fieldbyname('ALB_SERIE').asstring+'/'+Querycli.fieldbyname('ALB_FACT').asstring+' '+inttostr(num);
Taula.fieldbyname('alb_any').asString:= anyc;
Taula.fieldbyname('ALB_ANYT').asString:= any_act;
Taula.fieldbyname('alb_NUM').asInteger:= num;
Taula.fieldbyname('alb_PTS').asfloat:= total;
Taula.fieldbyname('alb_CTA').asstring:= '';
Taula.fieldbyname('alb_REM').asString:='0';
Taula.post;
end;			{Fin linea Nueva}
end;			{For}
	Bases.Database1.commit;
	QueryCli.close;
	QueryCli.open;
except
Bases.Database1.RollBack;
Missatge(Ms(231),Ms(105), Application, mb_ok+mb_iconHand);
end;
    Dbgrid1.setfocus;
end;


procedure TFrmActRec.BtnToolsClick(Sender: TObject);
begin
if (querycli.State<>dsInactive)
   and (frm_general.label1.caption='') then
PantaDatos(False);
end;


procedure TFrmActRec.BtnImpClick(Sender: TObject);
var
I,button:integer;
importe:string;
Q:Tquery;
begin
button:=0;
Q:=nil;
if DBGrid1.SelectedRows.Count>0 then
button:=missatge('Imprimir '+Ms(368)+' ?',Ms(105),application,mb_yesno +MB_ICONQUESTION);

  if button=6 then
  try
   Q:=Tquery.create(nil);
   Q.DatabaseName:='FACEMP';
          for I:=0 to  DBGrid1.SelectedRows.Count -1 do
	  begin
          Querycli.Bookmark:=DBGrid1.SelectedRows.items[i];
	        if (Querycli.fieldbyname('alb_REM').asString='0') then
	        importe:=Querycli.fieldbyname('alb_pts').asString
                else
                begin                    //Cas es Remesa
                Q.sql.clear;
                Q.SQL.Add('SELECT SUM(ALB_PTS),ALB_CLI');
                Q.SQL.Add('FROM '+Taula.Tablename+' WHERE ALB_REM='+Querycli.fieldbyname('alb_REM').asString);
                Q.SQL.Add('AND ALB_ANYT='+any_Act);
                Q.SQL.Add('GROUP BY ALB_CLI');
                Q.Open;
                    if Q.RecordCount=1 then
                    importe:=Q.fields[0].asstring
                    else
   	            importe:=Querycli.fieldbyname('alb_pts').asString;
           end;

   	   ImprimeRec(importe);
       	  end;
 finally
 Q.free;
 end;
end;



procedure TFrmActRec.ImprimeRec(Import:String);
var
J,ImpR,ncol,Cod_cli,TablaI,nlin:Integer;
Fsource: TDatasource;
Texto,banc,dato,nFormat,Campb:string;
aQRepRebut:TQRepRebut;
begin
ImpR:=0;
 cod_cli:=Querycli.fieldbyname('ALB_CLI').asinteger;
 Taula1.locate(camp,cod_cli,[]);
 Fsource:=nil;

         NumeroLetra.Moneda:=tmEuro;
         NumeroLetra.Numero:=strtoFloat(Import);
campb:='G_COD';

if CheckPor.itemindex=1 then  		{Fras. Emitidas}
begin
 Taula1.locate('cli_cod',Querycli.fieldbyname('ALB_CLI').asString,[]);
 banc:=Taula1.fieldbyname('cli_ban').asstring;
                  { Comproba si ja s'ha imprimit el REBUT }
  Taula.Locate('ALB_CLAVE'+';'+'ALB_ANY',vararrayof([QueryCli.fieldbyname('ALB_CLAVE').asstring,Querycli.fieldbyname('ALB_ANY').asString]),[]);
  if Taula.fieldbyname('ALB_EST').asString='S' then
  begin
    if missatge( 'Imprimir ?',Ms(122),application,mb_yesNo+MB_ICONEXCLAMATION+mb_defbutton2)=7 then
    Exit;
  end
  else
  begin
  Taula.edit;
  Taula.fieldbyname('ALB_EST').asString:='S';
  Taula.Post;
  end;
end
   else                         {Proveïdor}
   begin
   banc:=Querycli.fieldbyname('alb_ctab').asString;
   campb:='CLI_CON'
   end;

     if (banc='') or not (dGeneral.Banco.locate(Campb,banc,[])) then
     begin
     Missatge(Ms(54)+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconHand);
     Exit;
     end;
         if CheckPor.itemindex=0 then  {proveed}
	 Nformat:=dGeneral.Banco.fieldbyname('G_TALO').asstring
	 else
	 Nformat:=bases.empresa.fieldbyname('EM_FCOP').asstring;

        if (Nformat='') and (CheckPor.itemindex=0) or (Nformat='') and (CheckPor.itemindex=1)
            and (bases.empresa.fieldbyname('EM_REB').asBoolean=False) then
        begin
	missatge(Ms(121)+Ms(156),Ms(105),application,mb_ok+ mb_iconHand);
        exit;
        end;

                     //Busca L'IMPRESORA per nom
     if CheckPor.itemindex=1 then  		{cliente REBUT}
     Bases.GTIPOIMP.locate('G_COD','5', [])
     else
     Bases.GTIPOIMP.locate('G_COD','6', []);    {Prov. TALO}

    if (Bases.GTIPOIMP.fieldbyname('G_NOM').asString<>'') then
    try
       for J:=0 to Printer.Printers.Count-1 do
         if copy(trim(printer.Printers.Strings[J]),1,10) = copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
         begin
         Printer.PrinterIndex:=J;
         ImpR:=J;
         end;
    except
    end;
                                               
     if bases.empresa.fieldbyname('EM_REB').asBoolean then   //Rebut Medio Folio
     begin
     aQRepRebut:=TQRepRebut.Create(nil);
     aQRepRebut.QRLabel1.Caption:=import;
     aQRepRebut.ReportTitle:=caption;
     aQRepRebut.PrinterSettings.PrinterIndex:=ImpR;
     aQRepRebut.Print;
     aQRepRebut.free;
     Exit;
     end;
         	 Bases.formato.close;
      	 Bases.Gimpres.Locate('G_COD',nformat,[]);
  TextReport.DataSource2:=Nomdsource;
	  Bases.formato.Tablename:= Bases.Gimpres.fieldbyname('G_dbf').asstring;
	  Bases.formato.open;

  TextReport.PageHeight:= bases.formato.fieldbyname('Fmaxh').asinteger;
  TextReport.Beginjob;
	Bases.Formato.First;
               while not(Bases.Formato.EOF) do
               begin
               Tablai:=Bases.formato.fieldbyname('Ftbla').asinteger;
               nlin:=Bases.formato.fieldbyname('frow').asinteger;
               campb:=Bases.formato.fieldbyname('FCAMP').asstring;
               dato:=copy(campb,1,4);
               ncol:=Bases.formato.fieldbyname('fcol').asinteger;
		    if (nlin>0) then       { Impresió peu pagina }
                     begin
                        case Tablai of
                        0  : Fsource:=TextReport.Datasource;
 		        1  : FSource:=TextReport.Datasource1;
		        2  : FSource:=TextReport.Datasource2;
                        3  : FSource:=TextReport.Datasource3;
                        4  : Fsource:=TextReport.Datasource4;
		     end;
	                  if campb='LETRA' then  { en letras }
     		    	  TextReport.Print(nlin,ncol,uppercase(NumeroLetra.Texto),True)
                          else
                            if (copy(dato,1,1)='+') then  {Taló}
                            begin
			    campb:=copy(campb,5,25);
                               if Tablai=-1 then    {Fecha Actual}
        	               Texto:=copy(datetostr(date),strtoint(copy(dato,2,1)),strtoint(copy(dato,4,1)))
                               else
        	               Texto:=copy(Fsource.dataset.Fieldbyname(campb).asstring,strtoint(copy(dato,2,1)),strtoint(copy(dato,4,1)));
			    	if Bases.formato.fieldbyname('FTIPO').asString='C' then
                                begin {Nombre Del Mes}
                	            if copy(Texto,1,1)='0' then
	                            Texto:=copy(Texto,2,1);
        	                Texto:=Ms(12+strtoint(Texto));
                                end;
        	            	TextReport.Print(nlin,ncol,Texto,True)
                            end  {fi Taló}
	                    else
                                if campb='ALB_PTS' then
                                begin
			        import :=FloattostrF( StrToFloat(import),ffNumber,12, totdec);
                            	TextReport.Print(nlin,ncol,import,True);
                                end
                                else
                            	TextReport.Print(nlin,ncol,Fsource.dataset.Fieldbyname(campb).asstring,false);
                     end;
		          Bases.Formato.Next;
               end;
  TextReport.Endjob;
end;


procedure TFrmActRec.BtnListClick(Sender: TObject);
var
button:integer;
fecSubcta,rem1,rem2:String;
salto:boolean;
aQRepago:TQRepPago;
Q:Tquery;
begin
if (querycli.State=dsInactive) or (orden=6) and not (checkB1.Checked)
        or (orden=8) and (checkB1.Checked) then
Exit;
	salto:=False;
	Q:=nil;
	FrmListPAgo:=TFrmListPago.create(self);
        FrmListPAgo.caption:=Ms(282)+Ms(154)+dbgrid1.Columns[orden].title.caption;
        FrmListPAgo.tipo:=1;

     if (orden>5) then
     begin
         if orden= 7 then
         FrmListPAgo.panel2.visible:=True;
         if orden= 6 then
         FrmListPAgo.panel1.visible:=True;
     end
     else
     FrmListPAgo.panel7.visible:=False;

     	   with FrmListPAgo do
	   try
	   showmodal;
	   finally
              If (orden=2) or (orden=3) or (orden>5) then
              begin
               salto:=CheckBox2.checked;
               rem1:=Edit5.Text;
               rem2:=Edit1.Text;
               fecSubcta:=EditDate1.Text;
              end;
           button:=opcion;
	   free;
	   end;

if button=3 then
Exit;

Querycli.DisableControls;

      if (orden=7) or (orden=6) or (orden=8) then
      begin
        Q:=Tquery.create(nil);
        Q.SQL.Add('SELECT alb_clave,alb_fec,alb_cli,ALB_SERIE,ALB_FACT,ALB_NUM,alb_pts,alb_cta,alb_rem,alb_ptsf,alb_Ctab,alb_facp');

    	if checkPor.Itemindex=1 then
        Q.SQL.Add(',cli_raz FROM ":FACEMP:'+Taula.Tablename+'",":FACWIN:'+Taula1.Tablename+'"')
        else
        Q.SQL.Add(',G_des as cli_raz FROM ":FACEMP:'+Taula.Tablename+'",":FACWIN:'+Taula1.Tablename+'"');

        Q.SQL.Add(' WHERE (alb_cli='+camp+')');

       if not (BoxSerie.Checked) then
       Q.SQL.add('AND (ALB_SERIE="'+Dbserie.text+'")');

       Q.sql.add('AND ( ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
       Q.sql.add('AND ( ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit4.text))+'")');

   	if (edit2.text<>'') and (edit3.text<>'') then  {entre cli/prov.}
        begin
        Q.sql.add('AND ('+Camp+'>= '''+edit2.text+''')');
        Q.sql.add('AND ('+Camp+'<= '''+edit3.text+''')');
        end;

         case orden of
            6:   { HISTORIAL Subcuenta, fecha fra.}
            begin
            Q.sql.add('AND (ALB_FECF <"'+FormatDateTime('mm/dd/yyyy',strtodate(fecSubcta))+'")');
                    if (editConta2.text<>'') and (editConta3.text<>'') then
                    begin
	            Q.sql.Add('AND (ALB_CTA>='''+editConta2.text+''')');
		    Q.sql.Add('AND (ALB_CTA<='''+editConta3.text+''')');
                    end
                    else
                    Q.sql.Add('AND ALB_CTA<>""');
            Q.SQL.Add('AND ALB_ANYT='+any_act);
            Q.SQL.Add('ORDER BY ALB_CTA,ALB_FEC');
            end;

            7: begin         { Remesa }
                if (rem1='') and (rem2='') then
                Q.SQL.Add('AND ALB_REM<>0')
                else
                Q.SQL.Add('AND (ALB_REM>='+rem1+' AND ALB_REM<='+rem2+')');

                Q.SQL.Add('AND ALB_ANYT='+any_act);
                Q.SQL.Add('ORDER BY ALB_REM,alb_serie,ALB_FACT,alb_num');
               end;

            8:   { PREVISION}
            begin
                    if (editConta2.text<>'') and (editConta3.text<>'') then
                    begin
	            Q.sql.Add('AND (ALB_CTAB>='''+editConta2.text+''')');
		    Q.sql.Add('AND (ALB_CTAB<='''+editConta3.text+''')');
                    end
                    else
                    Q.sql.Add('AND ALB_CTAB<>""');

            Q.SQL.Add('AND ALB_CTA=""  AND ALB_ANYT<='+any_act);
            Q.SQL.Add('ORDER BY ALB_CTAB,ALB_FEC');
            end;
         end;
               Q.Open;
      end;
          aQRepago:=TQRepPago.Create(nil);
          aQRepago.PrinterSettings.PrinterIndex:=ImpLis;
          aQRepago.ReportTitle:=caption;

          if Checkb1.Checked then
          aQRepago.Qrlabel1.caption:=Ms(282)+checkb1.caption
          else
          aQRepago.Qrlabel1.caption:=Ms(282)+Checkb.caption;
                if (orden<6) then
                aQRepago.Dataset:=QueryCli
                else
                aQRepago.Dataset:=Q;
                aQRepago.QRLabel5.Caption:=nom_act;
                aQRepago.QRLabelOrd.Caption:=CheckPor.Items[checkpor.Itemindex];
                aQRepago.QRLabel11.Caption:=Ms(413);
                aQRepago.QRLabel13.Caption:=Ms(36);
                aQRepago.QRLabel15.Caption:=Ms(380);
	        aQRepago.Qrlabeldes.caption:=Ms(172)+edit1.text+' a '+edit4.text;

                	 if (orden=6) or (CheckB1.Checked) and not (Checkb.Checked) then
                         begin
			 aQRepago.QRLabel14.Caption:='Pag/C.';
		         aQRepago.Qrlabel1.caption:=Ms(282)+aQRepago.QRLabelOrd.Caption;
			 aQRepago.QrExpr14.expression:='If(alb_cta<>'''',alb_pts,0)';
 	                 end;
                            aQRepago.QrGroup1.Enabled:=True;
                    if salto then
		    aQRepago.QrGroup1.ForceNewpage:=True;

                    If (checkpor.itemindex=0) then {saca número fra. del prov}
                    begin
                      if (checkb.checked) then  {previsión}
                      begin
                      aQRepago.QrExpr3.expression:='ALB_FACP';
                      aQRepago.QrLabel15.caption:='Factura';
                      end
                      else                      {historial}
                      begin
		      aQRepago.QrExpr6.expression:='ALB_FACP';
                      aQRepago.QrLabel11.caption:='Factura';
                      end;
                    end;
                         case orden of
                            6: aQRepago.QrExpr15.expression:='ALB_CTA';
           	            7: aQRepago.QrExpr15.expression:='ALB_REM';
           	            8: aQRepago.QrExpr15.expression:='ALB_CTAB';
                         end;

	         if (orden=3) or (orden>5) then
	         aQRepago.QrGroup1.expression:=dbgrid1.Columns[orden].fieldName;

        if button=1 then    //por impresora
      	aQRepago.Print
      	else
        begin
       	aQRepago.preview; //por Pantalla
        application.ProcessMessages;
        end;
        aQRepago.free;

              if orden=7 then
              Q.free;
Querycli.EnableControls;
end;


procedure TFrmActRec.Edit2Enter(Sender: TObject);
begin
    BtnBuscar.Datasource:=Nomdsource;
    BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field :=(Nomdsource.dataset as TTable).Fields[1];
        BtnBuscar.enabled:=True;
end;

procedure TFrmActRec.BoxSerieClick(Sender: TObject);
begin
Dbserie.Visible :=not Boxserie.Checked;
end;


procedure TFrmActRec.CheckPorClick(Sender: TObject);
begin
	if Checkpor.itemindex=1 then
        Nomdsource:=Dgeneral.DataCli
	else
        Nomdsource:=Dgeneral.Dataprov;
end;


procedure TFrmActRec.Edit2Exit(Sender: TObject);
begin
    BtnBuscar.enabled:=False;
end;

procedure TFrmActRec.DBGrid1DrawColumnCell(Sender: TObject;
  const Rect: TRect; DataCol: Integer; Column: TColumn;
  State: TGridDrawState);
begin
  if (Querycli.fieldbyname('ALB_CONT').asString='S') then
  begin
  (Sender as TDBGrid).canvas.font.Color  := $00004EF0;
  (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
   Exit;
  end
  else
  begin
       if (Querycli.fieldbyname('ALB_REM').asString<>'0')      //Remesa
          and (Querycli.fieldbyname('ALB_REM').asString<>'') then
       begin
        (Sender as TDBGrid).canvas.font.Color  := $0027C93C;   //$001B8E11;
        (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
       end;

 	  if (Uppercase(Column.FieldName) = 'ALB_PTS') and
         (Querycli.fieldbyname('ALB_CTA').asString<>'') then begin
	  (Sender as TDBGrid).canvas.font.Color  := $00004EF0;
	  (Sender as TDBGrid).canvas.font.style  :=  [fsBold];
  	  (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
	  end;
  end;
end;


procedure TFrmActRec.Edit8Enter(Sender: TObject);
begin
grabar;
end;


procedure TFrmActRec.EditConta1Exit(Sender: TObject);
begin
    if (editConta1.text<>'') then
    begin
        if not (DGeneral.Cuenta.locate('G_COD',editConta1.text, [])) then
	begin
	Missatge(editconta1.text+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconstop);
	editConta1.setfocus;
        end;
   end;
end;


procedure TFrmActRec.DBGrid1DblClick(Sender: TObject);
begin
modifica;
end;

procedure TFrmActRec.DBGrid1TitleClick(Column: TColumn);
var
n:integer;
begin
with dbgrid1 do
begin
if (querycli.State=dsInactive) then
Exit;

QueryCli.close;
  if uppercase(column.FieldName)='ALB_CLAVE' then
  Querycli.sql.strings[5]:='Order by ALB_SERIE,alb_fact,alb_any,alb_num'
  else
  Querycli.sql.strings[5]:='Order by '+column.FieldName+',ALB_FEC';
Querycli.open;

   for n:=0 to 8 do
   begin
       if columns[n].FieldName=column.FieldName then
       begin
        columns[n].title.color:=clwhite;
        orden:=n;
        end
       else
       columns[n].title.color:=clSilver;
   end;
end;
end;


procedure TFrmActRec.BtnremesaClick(Sender: TObject);
var
I:integer;
anyC,fecVto,Serie:String;
Q:Tquery;
begin
if not (dbgrid1.focused)
    or (DBGrid1.SelectedRows.Count=0)
    or (frm_general.label1.caption<>'')  then
Exit;
    // Comprova les dades
	I:=0;
	Querycli.Bookmark:=DBGrid1.SelectedRows.items[I];
 if QueryCli.Fieldbyname('ALB_REM').AsInteger>0 then
 begin
     PantaDatos(True);
     Exit;
 end;
if DBGrid1.SelectedRows.Count<=1 then
Exit;
        Serie:=QueryCli.Fieldbyname('ALB_SERIE').AsString;

        //if not ComprovarDato(Serie) then
        //Exit;

             if missatge('Crear '+Ms(280)+' Remesa ?',Ms(105),application,mb_yesno +mb_iconquestion)=6 then
	     begin
                      { Crear Remesa Nueva Busca último número de Remesa }
                 Q:=Tquery.create(nil);
		 try
	       	 Q.DatabaseName:='FACEMP';
                 Q.SQL.Add('SELECT ALB_REM FROM '+Taula.Tablename+' ORDER BY ALB_REM desc');
                 Q.Open;
                     for I:=0 to DBGrid1.SelectedRows.Count -1 do
		     begin
		     Querycli.Bookmark:=DBGrid1.SelectedRows.items[I];
		     Taula.Locate('ALB_CLAVE'+';'+'ALB_ANY',vararrayof([Querycli.fieldbyname('ALB_CLAVE').asstring,Querycli.fieldbyname('ALB_ANY').asstring]),[]);
        	         If fecVto='' then
	                 fecVto:=Taula.fieldbyname('ALB_FEC').asString;
		     Taula.Edit;
                     Taula.fieldbyname('ALB_REM').asString:=inttostr(Q.Fields[0].asinteger+1);
                     Taula.fieldbyname('ALB_FEC').asString:=fecVto;
                     Taula.fieldbyname('ALB_ANYT').asString:=any_act;
                     Taula.Post;
                     end;
                 finally
                 Q.free;
                 Querycli.Close;
                 querycli.open;
                 end;
                        {Ensenya la remesa }
                  FrmRemesa:=TFrmremesa.create(self);
                      with FrmRemesa do
                      try
                      Query1.sql.clear;
                      tipo:=checkPor.Itemindex;
                      dbgrid2.ReadOnly:=True;
                     	  Panel1.visible:=True;

                      Query1.SQL.Add('SELECT ALB_ANY,alb_clave,ALB_CLAVEF,alb_fec,alb_fecF,alb_cli,ALB_ANYT,ALB_SERIE,ALB_FACT,ALB_NUM,alb_pts,alb_cta,alb_rem,alb_ptsf,alb_Ctab,alb_facp');
                          if checkpor.itemindex=1 then
                          Query1.SQL.Add(',cli_raz FROM ":FACEMP:'+Taula.Tablename+'",":FACWIN:'+Taula1.Tablename+'"')
                          else
                          Query1.SQL.Add(',G_des as cli_raz FROM ":FACEMP:'+Taula.Tablename+'",":FACWIN:'+Taula1.Tablename+'"');
                      Query1.SQL.Add('WHERE (alb_cli='+camp+')');
                        Query1.sql.add('AND alb_REM='+Taula.fieldbyname('ALB_REM').asString);
                        Query1.SQL.Add('ORDER BY ALB_SERIE,ALB_NUM');
                         Edit9.text:=Taula.fieldbyname('ALB_REM').asString;
                      Query1.open;

                    if (FrmRemesa.ShowModal = mrOk) then
                    begin  		{Grabar}
                              Query1.First;
                         while not (Query1.Eof) do   {Graba los cambios}
        		 begin
                         anyc:=Query1.fieldbyname('ALB_ANY').asstring;

		         Taula.Locate('ALB_CLAVE'+';'+'ALB_ANY',vararrayof([Query1.fieldbyname('ALB_CLAVE').asstring,anyc]),[]);
                         Taula.Edit;
                       	   if checkli.Checked then
	                   Taula.fieldbyname('ALB_CTA').asstring:=editConta4.Text
                           else
		       	   Taula.fieldbyname('ALB_CTA').asstring:='';
        	                if trim(Edit9.Text)='' then
	                        Edit9.text:='0';

       	                if Edit9.text='0' then
             	        Taula.fieldbyname('ALB_ANYT').asstring:=anyc
                        else
             	        Taula.fieldbyname('ALB_ANYT').asstring:=any_act;

          	        Taula.fieldbyname('ALB_REM').asstring:=Edit9.text;
	                Taula.fieldbyname('ALB_FEC').asstring:=edit4.Text;
                        Taula.fieldbyname('ALB_CTAB').asstring:=editConta4.Text;
                        Taula.post;
                	       Query1.Next;
	                 end;
                      end;   
                  finally
                   free;
                  end;
                    	QueryCli.close;
                    	QueryCli.open;
               end;
end;



function TFrmActRec.ComprovarDato(serie:string):boolean;
var
I:integer;
begin
Result:=True;
I:=0;
  while (I<=DBGrid1.SelectedRows.Count -1) and (Result) do
  begin
  Querycli.Bookmark:=DBGrid1.SelectedRows.items[I];
       if (QueryCli.Fieldbyname('ALB_CTA').AsString<>'')
	   or (QueryCli.Fieldbyname('ALB_REM').AsInteger>0) then
       //    or (serie<>'') and (QueryCli.Fieldbyname('ALB_SERIE').AsString<>Serie) then
       Result:=False;
               if not Result then
	       begin             // Caso remesas silvia
               { if (serie<>'') and (QueryCli.Fieldbyname('ALB_SERIE').AsString<>Serie) then
	         Missatge('Series Diferentes','Error',Application, mb_ok+mb_iconstop)
                 else
                 }
	         Missatge(Ms(415),'Error',Application, mb_ok+mb_iconstop);
	       end;
         INC(I);
       end;
end;


procedure TFrmActRec.PantaDatos(hay_Rem:boolean);
var
anyc,Clave:string;
hay_conta:boolean;
begin
Clave:=Querycli.fieldbyname('ALB_CLAVEF').asstring;
anyc:=Querycli.fieldbyname('ALB_ANY').asstring;
hay_Conta:=False;
   { Si hay algo contabilizado no se puede modificar }
   Taula.Locate('ALB_CLAVEF'+';'+'ALB_ANY',vararrayof([Clave,anyc]),[]);

    while (Taula.FieldByName('ALB_CLAVEF').AsString = Clave)
	 and (Taula.FieldByName('ALB_ANY').AsString = anyc)
    	 and not(Taula.eof) do
    begin
      if (Taula.fieldbyname('ALB_CONT').asString='S')
          or (Taula.fieldbyname('ALB_REM').asString<>'0')
             and not (hay_rem) then
          hay_conta:=True;
    Taula.next;
    end;
             FrmRemesa:=TFrmremesa.create(self);
    with FrmRemesa do
    try
    Query1.sql.clear;
    Taula1.locate( camp,Querycli.fieldbyname('ALB_CLI').asstring,[]);
    edit5.text:=Taula1.fields[1].asstring;
    tipo:=checkPor.Itemindex;

	   if (hay_conta) or (hay_rem) then
	   dbgrid2.ReadOnly:=True;

	  if hay_rem then	{boton Remesa}
          begin
	  Panel1.visible:=True;
                Clave:=Querycli.fieldbyname('ALB_REM').asstring;
          Query1.SQL.Add('SELECT ALB_ANY,alb_clave,ALB_CLAVEF,alb_fec,alb_fecF,alb_cli,ALB_ANYT,ALB_SERIE,ALB_FACT,ALB_NUM,alb_pts,alb_cta,alb_rem,alb_ptsf,alb_Ctab,alb_facp');
                if checkpor.itemindex=1 then
                Query1.SQL.Add(',cli_raz FROM ":FACEMP:'+Taula.Tablename+'",":FACWIN:'+Taula1.Tablename+'"')
                else
                Query1.SQL.Add(',G_des as cli_raz FROM ":FACEMP:'+Taula.Tablename+'",":FACWIN:'+Taula1.Tablename+'"');
                Query1.SQL.Add('WHERE (alb_cli='+camp+')');
                Query1.sql.add('AND alb_REM='+clave);
                Query1.SQL.Add('ORDER BY ALB_SERIE');
          Edit9.text:=Clave;
          end
          else
          begin  {Botón ver Fra.}
           Query1.sql.add('SELECT * FROM '+Taula.Tablename+' WHERE alb_CLAVEF="'+ Clave+'"');
           Query1.sql.add('AND ALB_ANY='+anyc);
          end;
	  Query1.open;

           if (FrmRemesa.ShowModal = mrOk) and  not (hay_conta) then
           begin  		{Grabar}
              if not (hay_rem) and not (hay_conta)
                 and (FrmRemesa.Label5.Caption<>FrmRemesa.label7.caption) Then
              Missatge('Error Suma Total<>'+Ms(203),Ms(105), Application, mb_ok+mb_iconHand)
              else
              if not hay_conta then
              begin
              Query1.First;
                 while not (Query1.Eof) do   {Graba los cambios}
		 begin
                 anyc:=Query1.fieldbyname('ALB_ANY').asstring;

		 Taula.Locate('ALB_CLAVE'+';'+'ALB_ANY',vararrayof([Query1.fieldbyname('ALB_CLAVE').asstring,anyc]),[]);
                    if  (Query1.fieldbyname('ALB_PTS').asfloat=0) and not(hay_rem)
                        or (Query1.fieldbyname('ALB_PTS').asString='') and not(hay_rem) then
                    Taula.delete
                    else
                    begin
		    Taula.Edit;
                    	if hay_rem then
                        begin
                       	   if checkli.Checked then
	                   Taula.fieldbyname('ALB_CTA').asstring:=editConta4.Text
                           else
		       	   Taula.fieldbyname('ALB_CTA').asstring:='';
        	                if trim(Edit9.Text)='' then
	                        Edit9.text:='0';

       	                if Edit9.text='0' then
             	        Taula.fieldbyname('ALB_ANYT').asstring:=anyc
                        else
             	        Taula.fieldbyname('ALB_ANYT').asstring:=any_act;

          	        Taula.fieldbyname('ALB_REM').asstring:=Edit9.text;
	                Taula.fieldbyname('ALB_FEC').asstring:=edit4.Text;
                        Taula.fieldbyname('ALB_CTAB').asstring:=editConta4.Text
	                end
                        else	//Modificación Fra.
                        begin
	                Taula.fieldbyname('ALB_PTS').asstring:=Query1.fieldbyname('ALB_PTS').asString;
        	        Taula.fieldbyname('ALB_FEC').asstring:=Query1.fieldbyname('ALB_FEC').asString;
                        end;
		    Taula.post;
                    end;
        	       Query1.Next;
	            end;
                    	QueryCli.close;
                    	QueryCli.open;
                end;
              end;   //hay_conta
   finally
   free;
   end;
end;


procedure TFrmActRec.BtnSumaClick(Sender: TObject);
var
total:real;
L:integer;
begin
if (querycli.State=dsInactive) then
Exit;
Querycli.DisableControls;
total:=0;
	for L:=0 to DBGrid1.SelectedRows.Count-1 do
	begin
        Querycli.Bookmark:=DBGrid1.SelectedRows.items[L];
             total:=total+Querycli.fieldbyname('ALB_PTS').asFloat;
       	end;
QueryCli.EnableControls;
Missatge('Suma Total '+FloatToStrF(total,ffNumber, 10, Totdec),Ms(105), Application, mb_ok+ MB_ICONINFORMATION);
end;


procedure TFrmActRec.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
Key:=#0;
end;


procedure TFrmActRec.CheckPagoExit(Sender: TObject);
begin
if (checkPago.Checked) then
comprovaData;
end;


procedure TFrmActRec.ComprovaData;
var
acceso:boolean;
begin
  {Fuera de acceso/periodo contab.}
acceso:=False;
   try
         if (strtodate(EditDate1.Text)<strtodate(Bases.Empresa.fieldbyname('G_FEI').asstring))
           or (strtodate(EditDate1.Text)>strtodate(Bases.Empresa.fieldbyname('G_FEF').asstring)) then
	     acceso:=True;
	 if (Bases.Empresa.fieldbyname('G_FEC').asstring<>'')
            and (strtodate(EditDate1.Text)<strtodate(Bases.Empresa.fieldbyname('G_FEC').asstring)) then
	     acceso:=True;
   except
   end;
           if acceso then
            begin
            Missatge(Ms(158),Ms(105),Application, mb_ok+mb_iconstop);
            CheckPago.Checked:=False;
            editdate1.setfocus;
            end;
end;



procedure TFrmActRec.btnHisClick(Sender: TObject);
var
I:integer;
clave,anyc:String;
begin
if (querycli.State=dsInactive) then
Exit;
      Missatge(Ms(109),Ms(108),Application, mb_ok+mb_iconstop);

  if missatge(Ms(108),Ms(105),application,mb_yesno +MB_ICONQUESTION+mb_defbutton2)=6 then
  begin
       for I:=0 to  DBGrid1.SelectedRows.Count -1 do
       begin
       Querycli.Bookmark:=DBGrid1.SelectedRows.items[i];
            clave:=Querycli.fieldbyname('ALB_CLAVEF').asString;
            anyc:=Querycli.fieldbyname('ALB_ANY').asstring;

     	  Taula.Locate('ALB_CLAVEF'+';'+'ALB_ANY',vararrayof([Clave,anyc]),[]);
         while (Taula.FieldByName('ALB_CLAVEF').AsString = Clave)
	      and (Taula.FieldByName('ALB_ANY').AsString = anyc)
	      and not(Taula.eof) do
             Taula.delete;
      end;
     Querycli.close;
     queryCli.Open;
	  Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconstop);
     if Querycli.eof then
     begin
        Querycli.Close;
        panel4.enabled:=True;
	Edit5.setfocus;
     end;
  end;
end;



procedure TFrmActRec.Edit5KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',#8]) then
key:=#0;
end;


procedure TFrmActRec.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=116) then		    // F5 Borrar Historico
 BtnHis.visible:=not(BtnHis.visible);
end;


procedure TFrmActRec.FormActivate(Sender: TObject);
begin
if (TipPrev<>'') and (TipPrev<>'Venda') then  {viene de la pantalla fra. recibidas}
begin
edit5.Text:=copy(TipPrev,2,length(TipPrev));
edit6.Text:=edit5.Text;
Boxserie.Checked:=False;
dbserie.keyvalue:= copy(TipPrev,1,1);
BtnSt.Click;
end;
end;



end.

