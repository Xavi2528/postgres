unit Remesa;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Db, DBTables, Editdate, StdCtrls, EditConta, Buttons, buscar1, Grids,
  DBGrids, Mask, DBCtrls, ExtCtrls, Utils, ArpeNumeroLetra, Variants,Printers,
  TxtRpt;

type
  TFrmRemesa = class(TForm)
    Panel4: TPanel;
    DataSource1: TDataSource;
    Query1: TQuery;
    DBGrid2: TDBGrid;
    Edit5: TEdit;
    Panel3: TPanel;
    Btnok: TBitBtn;
    BtnCancel: TBitBtn;
    Panel1: TPanel;
    Label2: TLabel;
    Label11: TLabel;
    Edit9: TEdit;
    EditConta4: TEditConta;
    BtnBuscar1: Tbuscar1;
    Panel2: TPanel;
    Label10: TLabel;
    Label12: TLabel;
    Label5: TLabel;
    Label7: TLabel;
    Label17: TLabel;
    Label4: TLabel;
    Label6: TLabel;
    Checkli: TCheckBox;
    Edit4: TEditDate;
    Label8: TLabel;
    BtnList: TSpeedButton;
    BtnImp: TSpeedButton;
    NumeroLetra: TArpeNumeroLetra;
    TextReport: TTextReport;
    DBGridRem: TDBGrid;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure Edit1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure DBGrid2Enter(Sender: TObject);
    procedure DBGrid2Exit(Sender: TObject);
    procedure DBGrid2KeyPress(Sender: TObject; var Key: Char);
    procedure EditConta4Exit(Sender: TObject);
    procedure Edit9KeyPress(Sender: TObject; var Key: Char);
    procedure FormActivate(Sender: TObject);
    procedure Query1AfterPost(DataSet: TDataSet);
    procedure Query1AfterInsert(DataSet: TDataSet);
    procedure btnbuscar1Click(Sender: TObject);
    procedure Edit4Error(Sender: TObject);
    procedure BtnListClick(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
  private
    { Private declarations }
    Taula,Taula1:Ttable;
    camp:string;
    procedure CalcSaldo;
    procedure ImprimeRem(Import:String);
public
    { Public declarations }
    tipo:integer;
 end;

var
     FrmRemesa: TFrmRemesa;

implementation

{$R *.DFM}
uses Idiomas, Ucrear, ActRec, DmGeneral,databases, RepPago, DmAlbara,
  DmCompra, RepRebut;


procedure TFrmRemesa.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
     if (key = #27) then
     close;
end;


procedure TFrmRemesa.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
  if (ord(key)=113) then
    Btnbuscar1.SearchBtnClick(Self);
	if (Ord(key) = 40) then
	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38)  then
	perform(wm_nextdlgctl,1,0);
end;


procedure TFrmRemesa.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9','+', #8]) then
key:=#0;
end;



procedure TFrmRemesa.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconexclamation);
end;


procedure TFrmRemesa.FormCreate(Sender: TObject);
begin
btnList.hint:=Ms(282)+' Alt-L';
btnImp.hint:='Imprimir '+Ms(357)+'/'+Ms(358)+' Alt-I';
  checkli.caption:=Ms(96);
  label10.caption:=Ms(203);
  label11.caption:=Ms(380)+' '+Ms(54);
dbgrid2.Columns[1].title.caption:=Ms(340);
dbgrid2.Columns[2].title.caption:=Ms(203);
dbgrid2.Columns[3].title.caption:=Ms(380);
    btnCancel.Hint := Ms(287);
BtnBuscar1.Datasource:= DGeneral.Datacuenta;
	BtnBuscar1.Camps.Add('+0 '+Ms(0));
   	BtnBuscar1.Camps.Add('+1 '+Ms(36));
   	BtnBuscar1.Camps.Add('+2 '+Ms(2));
BtnBuscar1.Field := DGeneral.Cuenta.Fields[1];
DBGridRem.Columns[2].title.caption:=Ms(340);
DBGridRem.Columns[1].title.caption:=Ms(36);
end;


procedure TFrmRemesa.DBGrid2Enter(Sender: TObject);
begin
keypreview:=False;
dbgrid2.SelectedIndex:=2;
end;


procedure TFrmRemesa.DBGrid2Exit(Sender: TObject);
begin
CalcSaldo;
keypreview:=True;
end;




procedure TFrmRemesa.DBGrid2KeyPress(Sender: TObject; var Key: Char);
begin
if key=#27 then
Close;

if key=#13 then
begin
  if dbgrid2.SelectedIndex=2 then
  dbgrid2.Perform(wm_KeyDown,vk_down,0)
  else
  dbgrid2.SelectedIndex:=dbgrid2.SelectedIndex+1;
end;
end;


procedure TFrmRemesa.CalcSaldo;
var
total1,total:real;
Bookm: TBookmarkStr;
begin
Query1.DisableControls;
Bookm:=Query1.Bookmark;
Query1.First;
total:=0;
total1:=0;
            while not (Query1.Eof) do
	    begin
	    total:=total+strtofloat(FloattostrF(Query1.fieldbyname('ALB_PTS').asFloat,ffFixed,12,totDec));
            total:= strtofloat(FloattostrF(total,ffFixed,12,totDec));
   	  	    if Query1.FieldByName('ALB_CTA').AsString<>'' Then
                    begin
		    total1:=total1+strtofloat(FloattostrF(Query1.fieldbyname('ALB_PTS').asFloat,ffFixed,12,totDec));
	            total1:= strtofloat(FloattostrF(total1,ffFixed,12,totDec));
                    end;
	    Query1.Next;
            end;
 Label7.caption:=FloattostrF(total,fffixed, 10, totDec);
 Label4.caption:=FloattostrF(total-total1,fffixed, 10, totDec);
 Query1.EnableControls;
 Query1.Bookmark:=Bookm;
end;


procedure TFrmRemesa.EditConta4Exit(Sender: TObject);
begin
    if ((Sender as TeditConta).text<>'') then
    begin
        if not (DGeneral.Cuenta.locate('G_COD',(Sender as TeditConta).text, [])) then
	begin
	Missatge(editconta4.text+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconstop);
	(Sender as TeditConta).setfocus;
        end;
   end;
end;


procedure TFrmRemesa.Edit9KeyPress(Sender: TObject; var Key: Char);
begin
if Key<>#8 then	{Supr}
key:=#0
else
Edit9.text:='0';
end;


procedure TFrmRemesa.FormActivate(Sender: TObject);
begin
camp:='cli_cod';

if tipo=1 then
begin     //clientes
Taula:=Dmalbaran.Facrec;
Taula1:=Dgeneral.CLIENTES;
end
else
begin
Taula:=DmCompras.Facrem;
Taula1:=Dgeneral.PROVEED;
camp:='G_cod';
end;

if (dbgrid2.ReadOnly) then
Label17.caption:='No Modificable'
else
Label17.caption:='';
Label5.caption:=FloattostrF(Query1.fieldbyname('ALB_PTSF').asfloat,fffixed, 10, totDec);
CalcSaldo;
	if Panel1.visible then  //Remesa
        begin
        caption:='REMESA: '+Edit9.Text;
        label12.Visible:=False;
        label5.Visible:=False;
        edit5.visible:=False;
        BtnList.Visible:=True;
        BtnImp.Visible:=True;
        if Query1.fieldbyname('ALB_CTA').asstring<>'' then
        Checkli.Checked:=True;
        Edit4.text:=Query1.fieldbyname('ALB_FEC').asstring;
       	EditConta4.text:=Query1.fieldbyname('ALB_CTAB').asstring;
        DBGridRem.Visible:=True;
       	Checkli.setfocus;
        end
        else
        caption:=Ms(333);
end;


procedure TFrmRemesa.Query1AfterPost(DataSet: TDataSet);
begin
CalcSaldo;
end;


procedure TFrmRemesa.Query1AfterInsert(DataSet: TDataSet);
begin
query1.cancel;
end;


procedure TFrmRemesa.btnbuscar1Click(Sender: TObject);
begin
btnbuscar1.SearchBtnClick(Self);
end;


procedure TFrmRemesa.Edit4Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconexclamation);
end;


procedure TFrmRemesa.BtnListClick(Sender: TObject);
Var
aQRepago:TQRepPago;
Q:Tquery;
begin

if tipo=1 then
begin     //clientes
Taula:=Dmalbaran.Facrec;
Taula1:=Dgeneral.CLIENTES;
end
else
begin
Taula:=DmCompras.Facrem;
Taula1:=Dgeneral.PROVEED;
camp:='G_cod';
end;

Q:=Tquery.create(nil);
Q.SQL.Add('SELECT alb_clave,alb_fec,alb_cli,ALB_SERIE,ALB_FACT,ALB_NUM,alb_pts,alb_cta,alb_rem,alb_ptsf,alb_Ctab,alb_facp');

if tipo=1 then
Q.SQL.Add(',cli_raz FROM ":FACEMP:'+Taula.Tablename+'",":FACWIN:'+Taula1.Tablename+'"')
else
Q.SQL.Add(',G_des as cli_raz FROM ":FACEMP:'+Taula.Tablename+'",":FACWIN:'+Taula1.Tablename+'"');
Q.SQL.Add('WHERE (alb_cli='+camp+')');
Q.sql.add('AND alb_REM='+Edit9.text);
Q.SQL.Add('ORDER BY ALB_SERIE');
Q.Open;
        aQRepago:=TQRepPago.Create(nil);
        aQRepago.PrinterSettings.PrinterIndex:=ImpLis;
        aQRepago.ReportTitle:=caption;
        aQRepago.Qrlabel1.caption:='REMESA '+Edit9.Text;
        aQRepago.Dataset:=Q;
        aQRepago.QRLabel5.Caption:=nom_act;
        aQRepago.QRLabelOrd.Caption:='';
        aQRepago.QRLabel11.Caption:=Ms(413);
        aQRepago.QRLabel13.Caption:=Ms(36);
        aQRepago.QRLabel15.Caption:=Ms(380);
        aQRepago.Qrlabeldes.caption:='';
        aQRepago.QrBand5.Enabled:=False;
       	aQRepago.Print;
        aQRepago.free;
 end;


procedure TFrmRemesa.BtnImpClick(Sender: TObject);
var
Q:Tquery;
begin
   Q:=nil;
try          //Imprimeix tota la remesa
   Q:=Tquery.create(nil);
   Q.DatabaseName:='FACEMP';
   Q.sql.clear;
   Q.SQL.Add('SELECT SUM(ALB_PTS),ALB_CLI');
   Q.SQL.Add('FROM '+Taula.Tablename+' WHERE ALB_REM='+Edit9.Text);
   Q.SQL.Add('AND ALB_ANYT='+any_Act);
   Q.SQL.Add('GROUP BY ALB_CLI');
   Q.Open;
              //Imprimeix
     if Q.RecordCount=1 then
     ImprimeRem(Q.fields[0].asstring)
     else
     begin
     Query1.first;
        while not Query1.Eof do
        begin
        ImprimeRem(Query1.fieldbyname('alb_pts').asString);
        Query1.next;
        end;
     end;
finally
Q.free;
end;

end;


procedure TFrmRemesa.ImprimeRem(Import:String);
var
J,ImpR,ncol,Cod_cli,TablaI,nlin:Integer;
Fsource: TDatasource;
NomDSource:TDataSource;
Texto,banc,dato,nFormat,Campb:string;
aQRepRebut:TQRepRebut;
begin
ImpR:=0;
cod_cli:=Query1.fieldbyname('ALB_CLI').asinteger;
Fsource:=nil;

 NumeroLetra.Numero:=strtoFloat(Import);
campb:='G_COD';

if tipo=1 then  		{Fras. Emitidas}
begin
 Nomdsource:=Dgeneral.DataCli;
 Taula1.locate('cli_cod',cod_cli,[]);
 banc:=Taula1.fieldbyname('cli_ban').asstring;
                  { Comproba si ja s'ha imprimit el REBUT }
  Taula.Locate('ALB_CLAVE'+';'+'ALB_ANY',vararrayof([Query1.fieldbyname('ALB_CLAVE').asstring,Query1.fieldbyname('ALB_ANY').asString]),[]);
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
   banc:=Query1.fieldbyname('alb_ctab').asString;
   campb:='CLI_CON';
   Nomdsource:=Dgeneral.Dataprov;
   end;

     if (banc='') or not (dGeneral.Banco.locate(Campb,banc,[])) then
     begin
     Missatge(Ms(54)+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconHand);
     Exit;
     end;
         if tipo=0 then  {proveed}
	 Nformat:=dGeneral.Banco.fieldbyname('G_TALO').asstring
	 else
	 Nformat:=bases.empresa.fieldbyname('EM_FCOP').asstring;

        if (Nformat='') and (tipo=0) or (Nformat='') and (tipo=1)
            and (bases.empresa.fieldbyname('EM_REB').asBoolean=False) then
        begin
	missatge(Ms(121)+Ms(156),Ms(105),application,mb_ok+ mb_iconHand);
        exit;
        end;

                     //Busca L'IMPRESORA per nom
     if tipo=1 then  		{cliente REBUT}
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

     if bases.empresa.fieldbyname('EM_REB').asBoolean then  //Rebut Medio Folio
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



end.

