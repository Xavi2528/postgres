unit PedVer;

interface

uses
  Windows, Messages, SysUtils, Classes, buscar1, Buttons, Dbnum, StdCtrls,
  Mask, DBCtrls, DBEditConta, Controls, ExtCtrls, Forms, Grids, DBGrids,
 DBTables, DB,Dialogs,Variants;


 
type
  TFrmPedVer = class(TForm)
    Panel2: TPanel;
    Label6: TLabel;
    Label7: TLabel;
    Panel3: TPanel;
    DBGrid1: TDBGrid;
    btnflecha1: TSpeedButton;
    btnFlecha: TSpeedButton;
    BtnAnular: TSpeedButton;
    BtnBusca: TSpeedButton;
    BTnModi: TSpeedButton;
    Btncop: TSpeedButton;
    Btnou: TSpeedButton;
    BtnPedAlb: TSpeedButton;
    BtnImp: TSpeedButton;
    Label1: TLabel;
    DBGrid2: TDBGrid;
    BtnCancel: TSpeedButton;
    BtnVer: TSpeedButton;
    Query3: TQuery;
    DataSource3: TDataSource;
    BtnImp1: TSpeedButton;
    BtnTraz: TSpeedButton;
    procedure FormActivate(Sender: TObject);
    procedure DBGrid1CellClick(Column: TColumn);
    procedure FormCreate(Sender: TObject);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnCancelClick(Sender: TObject);
    procedure BtnBuscaClick(Sender: TObject);
    procedure btnFlechaClick(Sender: TObject);
    procedure btnflecha1Click(Sender: TObject);
    procedure BTnModiClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure DBGrid1DrawColumnCell(Sender: TObject; const Rect: TRect;
      DataCol: Integer; Column: TColumn; State: TGridDrawState);
    procedure BtncopClick(Sender: TObject);
    procedure BtnPedAlbClick(Sender: TObject);
    procedure BtnVerClick(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
    procedure BtnImp1Click(Sender: TObject);
    procedure BtnTrazClick(Sender: TObject);
  private
    { Private declarations }
       TaulaC,TaulaCl:TTable;
       num_enc:string;
     procedure CreaQuery;
     procedure CreaList;
     procedure Inicializa;
  public
    { Public declarations }
    tipo:integer;
    hay_canc,pedi:boolean;
    ProvM,serieF,serieA:string;
  end;

var
  FrmPedVer: TFrmPedVer;

implementation

uses Idiomas,Utils,DmGeneral, DmCompra, Ucrear,SelProv, Pedido2,
  General, ImpAlb1, ImpEti1, DataBases, AlbFecha;

{$R *.DFM}


procedure TFrmPedVer.FormActivate(Sender: TObject);
begin
  Inicializa;
end;



procedure TFrmPedVer.Inicializa;
begin
hay_canc:=True;
Bases.Terminal.locate('EM_TER',frm_general.term,[]);
serieF:=Bases.Terminal.fieldbyname('EM_SER').asstring;
serieA:=Bases.Terminal.fieldbyname('EM_SER1').asstring;
ProvM :=Bases.Terminal.fieldbyname('EM_PROV').asstring;


if tipo=0 then           //Pedido
begin
BtnImp1.Visible:=False;
TaulaC:= Dmcompras.ALBMPED;
TaulaCl:= Dmcompras.ALBMLP;
caption:='  '+Ms(319);
BtnPedAlb.Visible:=True;
panel2.color:=$0022C493;
end
else
begin
TaulaC:= Dmcompras.Albmc;
TaulaCl:= Dmcompras.Albml;
caption:='  '+Ms(362);
panel2.color:=$003C9DFF;

  if tipo=2 then           //Fabricació
  begin
  TacProv:=Bases.Terminal.fieldbyname('EM_PROV').asstring;
  panel2.color:=$00FF8000;
  Btnbusca.Visible:=False;
  BtnVer.Visible:=False;
  BtnTraz.Visible:=True;
  BtnPedAlb.Visible:=True;
  BtnPedAlb.caption:=UPPERCASE(Ms(60));
  caption:='  '+Ms(343);
  end;
end;
   creaList;
end;



procedure TFrmPedVer.CreaList;
begin
TaulaC.refresh;

query3.close;
Query3.sql.clear;
Query3.sql.add('SELECT ALB_NUM,ALB_FACT,ALB_SERIE,ALB_CLAVE,ALB_CLI,ALB_CEN,ALB_FEC,ALB_FECF,ALB_VEH,ALB_EN,ALB_VEH,alb_via,G_DES FROM '+TaulaC.Tablename+','+dgeneral.PROVEED.Tablename);
Query3.sql.add('WHERE ALB_CEN='+dgeneral.PROVEED.fields[0].fieldname);

if TacProv<>'' then                   //proveeedor
Query3.sql.add('AND ALB_CLI='+TacProv)
else
Query3.sql.add('AND G_OB=True');   //no tocar de aqui

if not BtnVer.Flat then
Query3.sql.add('AND ALB_FACT=""');

if (tipo<>2) and (serieF<>'') then       //NO ES fabricacio
Query3.sql.add('AND (ALB_SERIE<>'''+serief+''')');

if (tipo=2) and (serieF<>'') then       //ES fabricacio
Query3.sql.add('AND (ALB_SERIE='''+serief+''')');

Query3.SQL.Add('Order by ALB_FEC,ALB_SERIE,ALB_NUM');
Query3.open;
Query3.last;

Creaquery;
end;


procedure TFrmPedVer.CreaQuery;
begin
 Bases.ALBTMP.close;
 Bases.ALBTMP.EmptyTable;
 Bases.ALBTMP.Open;

Dbgrid1.Refresh;

if Query3.FieldByName('ALB_CLI').asstring<>'' then
if (dgeneral.PROVEED.Locate('G_COD',Query3.FieldByName('ALB_CLI').asstring,[])) then
label1.Caption:= mS(284)+': '+dgeneral.PROVEED.fieldbyname('G_DES').AsString;

num_enc:=Query3.FieldByName('ALB_CLAVE').asstring;

TaulaCl.Refresh;
    if (TaulaCl.Locate('LIN_CLAVE',num_enc,[])) then
    begin
       while (TaulaCl.FieldByName('LIN_CLAVE').AsString = num_enc) and not (TaulaCl.eof) do
       begin
       Bases.ALBTMP.append;
       Bases.ALBTMP.FieldByName('LIN_CLAVE').AsString:= num_enc;
       Bases.ALBTMP.FieldByName('LIN_FEC').AsString:= TaulaCl.FieldByName('LIN_fec').AsString;
       Bases.ALBTMP.FieldByName('LIN_ART').AsString:= TaulaCl.FieldByName('LIN_ART').AsString;
       Bases.ALBTMP.FieldByName('LIN_DES').AsString:= TaulaCl.FieldByName('LIN_DES').AsString;
       Bases.ALBTMP.FieldByName('LIN_UNI').AsString:= TaulaCl.FieldByName('LIN_UNI').AsString;
       Bases.ALBTMP.FieldByName('LIN_TOT4').AsString:= TaulaCl.FieldByName('LIN_ENV').AsString;
       Bases.ALBTMP.FieldByName('LIN_CAN').AsString:= TaulaCl.FieldByName('LIN_CAN').AsString;
       Bases.ALBTMP.FieldByName('LIN_PRE').AsString:= TaulaCl.FieldByName('LIN_PRE').AsString;
       Bases.ALBTMP.FieldByName('LIN_DTO').AsString:= TaulaCl.FieldByName('LIN_DTO').AsString;
       Bases.ALBTMP.FieldByName('LIN_IMP').AsString:= TaulaCl.FieldByName('LIN_IMP').AsString;
       Bases.ALBTMP.FieldByName('LIN_numC').AsString:= TaulaCl.FieldByName('LIN_NUM').AsString;
       Bases.ALBTMP.Post;
	   TaulaCl.Next;
       end;
   end;
Bases.ALBTMP.First;
end;


procedure TFrmPedVer.DBGrid1CellClick(Column: TColumn);
begin
CreaQuery;
end;


procedure TFrmPedVer.FormCreate(Sender: TObject);
begin
AbreData( TDMcompras,DMCompras);
TacProv:='';
dbgrid1.Columns[0].title.Caption:=Uppercase(Ms(197));
dbgrid1.Columns[2].title.Caption:=Uppercase(Ms(171));
dbgrid1.Columns[3].title.Caption:=Uppercase(Ms(182));

dbgrid2.Columns[1].title.Caption:=Ms(34);
dbgrid2.Columns[2].title.Caption:=Ms(159);
dbgrid2.Columns[4].title.Caption:=Ms(200);
BtnCancel.Caption:=uppercase(Ms(7));
Btnou.Caption:=Ms(500);
BtnTraz.Caption:=Ms(617);
BtnBusca.Caption:='Buscar'+#13+Ms(284);
BtnVer.Caption:=uppercase(Ms(228));
label1.Caption:='';
tipo:=frm_general.central;
end;



procedure TFrmPedVer.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
CreaQuery;
end;

       
procedure TFrmPedVer.FormClose(Sender: TObject; var Action: TCloseAction);
begin
bases.TPVTEMP.Filtered:=False;
TacProv:='';
 CierraData(DmCompras);
 Action := caFree;
end;


procedure TFrmPedVer.BtnCancelClick(Sender: TObject);
begin
close;
end;


procedure TFrmPedVer.BtnBuscaClick(Sender: TObject);
begin
TacProv:='';
MostrarPAnt(TFrmSelProv);
CreaList;
end;




procedure TFrmPedVer.btnFlechaClick(Sender: TObject);
begin
  if not Query3.bof then
  Query3.Prior;
Creaquery;
end;


procedure TFrmPedVer.btnflecha1Click(Sender: TObject);
begin
  if not Query3.eof then
  Query3.Next;
Creaquery;
end;


procedure TFrmPedVer.BTnModiClick(Sender: TObject);
var
Fab_ob:string;
begin
if ((Sender as TSpeedButton).Tag=1) then         //Modificar
begin
if (Query3.RecordCount=0) or (Query3.FieldByName('ALB_FACT').asstring<>'')
     or (Query3.fieldbyname('ALB_VIA').asString='S') and (tipo=2) then
Exit;
end;

if (Sender as TSpeedButton).Tag=1 then    //Modificar
begin
TacProv:=Query3.FieldByName('ALB_CLI').asstring;
fab_ob:=Query3.FieldByName('ALB_cen').asstring;
end;

 if TacPRov='' then   //no tocar         agafa proveïdor
 BTnBusca.Click;

  if TacPRov='' then   //no tocar
  Exit;

if Fab_ob='' then
begin
FrmSelProv:=TFrmSelProv.create(self);   //fabricant
   with FrmSelProv do
   try
        if tipo=2 then      //Fabricació
        FrmSelProv.tag:= 2
        else
        FrmSelProv.tag:= 1;
   showmodal;
   finally
   fab_ob:= panel2.caption;
   free;
   end;
end;

if Fab_ob='' then   //no tocar
begin
TacPRov:='';
Inicializa;
Exit;
end;

bases.TPVTEMP.Filtered:=True;
Bases.TPVTEMP.close;           //ARXIU TEMPORAL LOTS l'inicialitza
Bases.TPVTEMP.EmptyTable;
Bases.TPVTEMP.Open;

FrmPedido2:=TFrmPedido2.create(self);
FrmPedido2.Taula:= Taulac;
FrmPedido2.Tlineas:= TaulaCl;

if (tipo=2) then  //fabricacio
begin
 if (Sender as TSpeedButton).Tag=1 then    //Modificar  BUSCA LA FORMULA PERQIE PUGUI ENSENYAR ELS ARTICLES
 begin
 Dmcompras.ALBML.Locate('LIN_CLAVE',Query3.FieldByName('ALB_CLAVE').asstring,[]);
    dgeneral.ARTICULO.Locate('ART_COD',Dmcompras.ALBML.fieldbyname('LIN_ART').asstring,[]);
 fab_ob:=dgeneral.ARTICULO.fieldbyname('ART_BLC').asstring;     //formula
     if (fab_ob='0') then  //no te formula, cas produccio
     fab_ob:='-1';
 end;
FrmPedido2.panel2.tag:=strtoint(fab_ob);     //formula
FrmPedido2.Dbserie.KeyValue:=serieF;
FrmPedido2.edit3.Text:= TacProv;
FrmPedido2.Dbserie.enabled:=False;
FrmPedido2.BtnCancel.Visible:=hay_Canc;
end
else
begin
FrmPedido2.edit3.Text:= fab_ob;
FrmPedido2.Dbserie.KeyValue:=serieA;
    dgeneral.PROVEED.Locate('G_COD',TacProv,[]);
 if dgeneral.PROVEED.fieldbyname('CLI_SERIE').asstring<>'' then
 FrmPedido2.Dbserie.KeyValue:=dgeneral.PROVEED.fieldbyname('CLI_SERIE').asstring;
end;

if (Sender as TSpeedButton).Tag=1 then    //Modificar
begin
FrmPedido2.edit1.Text:= Query3.FieldByName('ALB_NUM').asstring;
FrmPedido2.Dbserie.KeyValue:= Query3.FieldByName('ALB_SERIE').asstring;
FrmPedido2.editdate1.Text:=Query3.FieldByName('ALB_FECF').asString;
end;

FrmPedido2.panel2.color:=panel2.color;
     if (tipo=0) then
     FrmPedido2.Btnlot.Visible:=False;  //Es pedido no te lots

with FrmPedido2 do
try
showmodal;
finally
free;
end;
TacProv:='';
Inicializa;
end;



procedure TFrmPedVer.BtnAnularClick(Sender: TObject);
var
num_enc:string;
begin
 if (Query3.RecordCount<>0) and (Query3.FieldByName('ALB_VEH').asstring<>'')
    and (Query3.fieldbyname('ALB_VIA').asString<>'S') and (tipo=2) then
 begin
 Missatge(Ms(198)+' Compra '+Query3.FieldByName('ALB_VEH').asstring, Ms(113), Application, mb_ok+mb_iconHand);
 Exit;
 end;

 if (Query3.RecordCount=0) or (Query3.FieldByName('ALB_FACT').asstring<>'')
   or (Query3.fieldbyname('ALB_VIA').asString='S') and (tipo=2) then
 Exit;
       num_enc:=Query3.FieldByName('ALB_CLAVE').asstring;

 if missatge(mS(177)+' '+Query3.fieldbyname('G_DES').asString+' '+num_enc+' '+Ms(197)+' '+Query3.fieldbyname('ALB_FEC').asString+' ?',Ms(217),application,mb_yesno +mb_Iconquestion)<>6 then
 Exit;
 if missatge(num_enc+' '+Ms(197)+' '+Query3.fieldbyname('ALB_FEC').asString+' '+MS(217),Query3.fieldbyname('G_DES').asString,application,mb_yesno +mb_Iconquestion+mb_defbutton2)<>6 then
 Exit;

   if TaulaC.locate( 'ALB_CLAVE', num_enc,[]) then
   begin
   TaulaC.delete;
   CreaList;
   end;
end;



procedure TFrmPedVer.DBGrid1DrawColumnCell(Sender: TObject;
  const Rect: TRect; DataCol: Integer; Column: TColumn;
  State: TGridDrawState);
begin
 if (Query3.fieldbyname('ALB_FACT').asString<>'') then   //Comanda pasada a albarà
  begin
  (Sender as TDBGrid).canvas.font.Color  :=$000000FD;
  (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
  end;


  if (Query3.fieldbyname('ALB_CLI').asString=provM) and (tipo<>2) then   //ES ALBARA DE MAT. ACTIVA
  begin
  (Sender as TDBGrid).canvas.font.Color  :=$0000CC00;  //verde
  (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
  end;

    if (Query3.fieldbyname('ALB_VIA').asString='S') then
   begin
   (Sender as TDBGrid).canvas.font.Color  := $002B2BFF;
   (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
   end;

end;



procedure TFrmPedVer.BtncopClick(Sender: TObject);
var
nom_camp,serie,num_enc:string;
I,num_alb:integer;
begin
num_enc:=Query3.FieldByName('ALB_CLAVE').asstring;
serie:=Query3.FieldByName('ALB_SERIE').asstring;

if tipo<>2 then
 if missatge('COPIAR DEL '+uppercase(Ms(150))+' '+num_enc+' '+Ms(197)+' '+Query3.fieldbyname('ALB_FEC').asString+' ?',Query3.fieldbyname('G_DES').asString+' COPIAR !',application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
 Exit;

 Bases.Gserie.Refresh;
 Bases.Gserie.locate( 'G_cod',serie,[]);
 Bases.Gserie.Edit;

 if (uppercase(TaulaC.Tablename)='ALBMC.DB') or (tipo=2) then   //No tocar
 begin
 num_alb:=Bases.Gserie.Fieldbyname('G_ALBC').asInteger+1;
 Bases.Gserie.Fieldbyname('G_ALBC').asInteger:=num_alb;
 end
 else
 begin
 num_alb:=Bases.Gserie.Fieldbyname('G_PED').asInteger+1;
 Bases.Gserie.Fieldbyname('G_PED').asInteger:=num_alb;
 end;
 Bases.Gserie.Post;

Bases.querycli.close;
Bases.Querycli.sql.clear;
Bases.QueryCli.sql.add('SELECT * FROM '+TaulaC.Tablename);
Bases.QueryCli.sql.add('WHERE (ALB_CLAVE='''+num_enc+''')');
Bases.QueryCli.open;

if tipo=2 then   //pasar de PEDIDO a ALBARA
begin
TaulaC.Locate('ALB_CLAVE',num_enc,[]);
TaulaC.edit;
TaulaC.FieldByName('ALB_FACT').AsString := serie+inttostr(num_alb);
TaulaC.post;
TaulaC:= Dmcompras.Albmc;
end;
       TaulaC.append;
       	 for I:=0 to Bases.Querycli.FieldCount-1 do
    	 begin
       	 nom_camp:=uppercase(Bases.Querycli.Fields[I].FieldName);
         if (nom_camp<>'ALB_NUM') and (nom_camp<>'ALB_CLAVE')
            and (nom_camp<>'ALB_FACT')  and (nom_camp<>'ALB_ST') then
            TaulaC.Fieldbyname(nom_camp).asstring:=Bases.Querycli.Fields[I].asstring;
    	 end;

       TaulaC.FieldByName('ALB_NUM').AsInteger := num_alb;
       TaulaC.FieldByName('ALB_SERIE').AsString := serie;
       TaulaC.FieldByName('ALB_CLAVE').AsString := serie+inttostr(num_alb);
       TaulaC.Fieldbyname('ALB_FEC').assTring:=datetostr(date);
       TaulaC.FieldByName('ALB_FECF').AsString :=TaulaC.Fieldbyname('ALB_FEC').assTring;
       TaulaC.post;
                     //Copia les linees
        Bases.querycli.close;
        Bases.Querycli.sql.clear;
        Bases.QueryCli.sql.add('SELECT * FROM '+TaulaCl.Tablename);
        Bases.QueryCli.sql.add('WHERE (LIN_CLAVE='''+num_enc+''')');
        Bases.QueryCli.sql.add('ORDER BY LIN_NUM');
        Bases.QueryCli.open;

if tipo=2 then           //pasar de PEDIDO a ALBARA
begin
TaulaCl:= Dmcompras.Albml;
tipo:=1;
end;
     while not Bases.QueryCli.eof do
     begin
     TaulaCl.append;
         for I:=0 to Bases.Querycli.FieldCount-1 do
    	 begin
       	 nom_camp:=uppercase(Bases.Querycli.Fields[I].FieldName);
            if (nom_camp<>'LIN_DOC') and (nom_camp<>'LIN_CLAVE')
               and (nom_camp<>'LIN_SERIE') and (nom_camp<>'LIN_FEC') then
            TaulaCl.Fieldbyname(nom_camp).asstring:=Bases.Querycli.Fields[I].asstring
            else
            begin
            TaulaCl.FieldByName('LIN_DOC').Asinteger:=num_alb;
            TaulaCl.FieldByName('LIN_CLAVE').AsString := serie+inttostr(num_alb);
            TaulaCl.FieldByName('LIN_SERIE').AsString := serie;
            TaulaCl.Fieldbyname('LIN_FEC').assTring:=datetostr(date);
            end;
    	 end;
     TaulaCl.post;
         Bases.QueryCli.next;
     end;
Inicializa;
end;


procedure TFrmPedVer.BtnPedAlbClick(Sender: TObject);
var
art_alb,tiva,iva_Art:string;
Num_lin,num_alb:integer;
begin
if (tipo=2) then      //fabricacio, pasa full producció
begin
if (FrmFecha.ShowModal <> mrOk) then
Exit;
Bases.QueryCli.Close;
Bases.queryCli.sql.clear;
Bases.QueryCli.sql.add('SELECT lin_artp AS lin_art,lin_des,SUM(LIN_CAN) as lin_can,SUM(LIN_IMP) as lin_imp FROM ALBLIN');
Bases.QueryCli.sql.add('WHERE ( LIN_FEC= "'+FormatDateTime('mm/dd/yyyy',strtodate(FrmFecha.editdate1.Text))+'")');
Bases.QueryCli.sql.add('GROUP BY lin_artp,lin_des');
Bases.QueryCli.open;
if (Bases.QueryCli.eof) or (Bases.QueryCli.recordcount=1) and (Bases.Querycli.Fieldbyname('LIN_ART').asstring='') then
begin
Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconHand);
exit;
end;
 Bases.Gserie.Refresh;
 Bases.Gserie.locate( 'G_cod',serief,[]);
 Bases.Gserie.Edit;
 num_alb:=Bases.Gserie.Fieldbyname('G_ALBC').asInteger+1;
 Bases.Gserie.Fieldbyname('G_ALBC').asInteger:=num_alb;
 Bases.Gserie.Post;
 
      TaulaC.append;
      TaulaC.FieldByName('ALB_NUM').AsInteger := num_alb;
      TaulaC.FieldByName('ALB_SERIE').AsString := serieF;
      TaulaC.FieldByName('ALB_CLAVE').AsString := serieF+inttostr(num_alb);
      TaulaC.Fieldbyname('ALB_FEC').assTring:=FrmFecha.editdate1.Text;
      TaulaC.FieldByName('ALB_FECF').AsString :=TaulaC.Fieldbyname('ALB_FEC').assTring;
      TaulaC.FieldByName('ALB_CLI').AsString :=TacProv;
      TaulaC.FieldByName('ALB_CEN').AsString :=TacProv;
      TaulaC.post;

          num_lin:=1;
     while not Bases.QueryCli.eof do
     begin
     art_alb:=Bases.QueryCli.fieldbyname('LIN_ART').asString;
       if (art_alb<>'') and (Dgeneral.ARTICULO.locate('art_cod',art_alb,[])) and (Dgeneral.ARTICULO.fieldbyname('ART_CDIA').asboolean) then
       begin
       tiva:=Dgeneral.ARTICULO.FieldByName('art_iva').asString;
           if (tiva<>'') and (Bases.TIVA.Locate('G_Cod',tiva,[]) ) and (Bases.Gserie.fieldbyname('G_Iva').asBoolean) then
       	   iva_Art:= Bases.TIVA.FieldByName('tpci').asstring
           else
           iva_Art:= '0';

                   if not (dGeneral.Artprov.locate('art_cod'+';'+'art_prov',vararrayof([Art_alb,TacProv]),[])) then
                   begin
                   dGeneral.Artprov.append;
                   GrabaArtProv(Art_alb,Dgeneral.Artprov);
                   dgeneral.ARTprov.fieldbyname('art_prov').asString:=TacProv;
                   dgeneral.ARTprov.fieldbyname('art_ob').asBoolean:=True;
                   dgeneral.ARTprov.fieldbyname('art_POB').asString:=TacProv;
                   dgeneral.ARTprov.fieldbyname('art_DES').asString:=Bases.Querycli.Fieldbyname('LIN_DES').asstring;
                      dGeneral.Artprov.locate('art_cod'+';'+'art_prov',vararrayof([Art_alb,TacProv]),[]);
                   end;
       TaulaCl.append;
       TaulaCl.FieldByName('LIN_SERIE').AsString := serieF;
       TaulaCl.FieldByName('LIN_DES').AsString := Bases.Querycli.Fieldbyname('LIN_DES').asstring;
       TaulaCL.FieldByName('LIN_DOC').AsInteger := num_alb;
       TaulaCl.FieldByName('LIN_FEC').AsString := FrmFecha.editdate1.Text;
       TaulaCl.FieldByName('LIN_IVA').AsString := iva_art;
       TaulaCL.FieldByName('LIN_NUM').AsInteger := num_lin;
       TaulaCl.fieldbyname('LIN_CLAVE').asstring:=serieF+inttostr(num_alb);
       TaulaCL.FieldByName('LIN_ART').AsString:= art_alb;
       TaulaCL.FieldByName('LIN_can').AsString:=Bases.Querycli.Fieldbyname('LIN_CAN').asstring;
       TaulaCL.FieldByName('LIN_IMP').AsString:=Bases.Querycli.Fieldbyname('LIN_IMP').asstring;
       TaulaCl.FieldByName('LIN_CLI').AsString :=TacProv;
       TaulaCl.FieldByName('LIN_NUMC').AsString:= dgeneral.ARTprov.fieldbyname('art_NUM').asString;
       TaulaCL.FieldByName('LIN_UNI').AsString:='0';
       TaulaCl.post;
           INC(num_lin);
       end;
           Bases.QueryCli.next;
     end;
     hay_canc:=False;
     CreaList;
     Query3.Locate('ALB_CLAVE',serieF+inttostr(num_alb),[]);
     BtnModi.Click;
end
else
begin
    if Query3.fieldbyname('alb_fact').asString='' then
    begin
        if missatge('Pasar '+Query3.fieldbyname('alb_clave').asString+' '+Ms(197)+' '+Query3.fieldbyname('ALB_FEC').asString+' ?',Ms(105),application,mb_yesno +mb_Iconquestion)<>6 then
        Exit;
          tipo:=2;
    Btncop.Click;
    BtnModi.Click;
          tipo:=0;
    end;
        Inicializa;
 end;
end;


procedure TFrmPedVer.BtnVerClick(Sender: TObject);
begin
(Sender as TSpeedButton).Flat:=not((Sender as TSpeedButton).flat);
(Sender as TSpeedButton).Caption:=uppercase(Ms(189));
if not (Sender as TSpeedButton).flat then //todos
(Sender as TSpeedButton).Caption:=uppercase(Ms(228));
CreaList;
end;



procedure TFrmPedVer.BtnImpClick(Sender: TObject);
begin
FrmImpAlb1:=TFrmImpAlb1.create(self);
if tipo=1 then
FrmImpAlb1.factura:='G_ALBC'
else
FrmImpAlb1.factura:='G_PED';

FrmImpAlb1.Boxserie.checked:=False;
FrmImpAlb1.DBSerie.KeyValue:=Query3.FieldByName('ALB_SERIE').asstring;
FrmImpAlb1.Edit1.text:=Query3.FieldByName('ALB_num').asstring;
FrmImpAlb1.Edit2.text:=Query3.FieldByName('ALB_num').asstring;
        with FrmImpAlb1 do
        try
        showmodal;
        finally
        free;
        end;
end;



procedure TFrmPedVer.BtnImp1Click(Sender: TObject);
begin
FrmImpEti1:=TFrmImpEti1.create(self);
FrmImpEti1.numFac:=Query3.FieldByName('ALB_CLAVE').asstring;
FrmImpEti1.RTarifa.Visible:=False;
if dbgrid2.Focused then
FrmImpEti1.num_lin:=Bases.ALBTMP.FieldByName('LIN_numC').AsString;
        with FrmImpEti1 do
        try
        showmodal;
        finally
        free;
        end;
end;


procedure TFrmPedVer.BtnTrazClick(Sender: TObject);
var
clave,numc,CodArt,cad,lote:string;
num_lin:integer;
trobat:boolean;
begin
if (Query3.fieldbyname('ALB_VIA').asString='S') then  //ja està passat a trazabilitat
Exit;

if Query3.fieldbyname('alb_VEH').asString<>'' then    //té alb. materia prima fabricació trazabilitat
begin
if missatge(Query3.fieldbyname('alb_fec').asString+' Doc. '+Query3.fieldbyname('alb_clave').asString+' pasar '+Btntraz.caption+' '+Ms(322),Ms(105),application,mb_yesno +mb_Iconquestion)<>6 then
Exit;

num_lin:=1;

clave:=Query3.fieldbyname('alb_clave').asString;         //lote fabricació
if not (Dgeneral.LOTE.Locate('Lin_clave',Clave,[])) then
begin
        TaulaCl.Locate('Lin_clave',Clave,[]);
   while (TaulaCl.FieldByName('LIN_CLAVE').AsString =Clave) and not (TaulaCl.eof) do
   begin
   CodArt:= TaulaCl.FieldByName('LIN_ART').AsString;

             Dgeneral.LOTE.append;
             Dgeneral.LOTE.FieldByName('LIN_CLAVE').AsString:=Clave;
             Dgeneral.LOTE.FieldByName('LIN_NUM').AsInteger:=num_lin;
             Dgeneral.LOTE.FieldByName('LIN_NL').AsString:=TaulaCl.FieldByName('LIN_NUM').AsString;
             Dgeneral.LOTE.FieldByName('LIN_ART').AsString:=CodArt;
             Dgeneral.LOTE.FieldByName('LIN_DES').AsString:=TaulaCl.FieldByName('LIN_DES').AsString;
                if TaulaCl.FieldByName('LIN_CAN').Asfloat<0 then
                Dgeneral.LOTE.FieldByName('LIN_UNI').Asfloat:=-1*TaulaCl.FieldByName('LIN_CAN').Asfloat
                else
                Dgeneral.LOTE.FieldByName('LIN_UNI').AsString:=TaulaCl.FieldByName('LIN_CAN').AsString;
             Dgeneral.LOTE.FieldByName('LIN_LOT').AsString:= Clave+'.'+Copy(TaulaCl.FieldByName('LIN_FEC').AsString,1,2)+
                       Copy(TaulaCl.FieldByName('LIN_FEC').AsString,4,2)+Copy(TaulaCl.FieldByName('LIN_FEC').AsString,9,2);

       if Dgeneral.ARTICULO.locate('art_cod',Codart,[]) then
       begin
           if (Dgeneral.ARTICULO.fieldbyname('ART_CAD').asstring<>'')
               and (Dgeneral.ARTICULO.fieldbyname('ART_CAD').asstring<>'0') then
           Dgeneral.LOTE.FieldByName('LIN_FEC').AsString:= datetostr( strtodate(TaulaCl.FieldByName('LIN_FEC').AsString)+Dgeneral.ARTICULO.fieldbyname('ART_CAD').asinteger);
       end;
            Dgeneral.LOTE.post;
            INC(num_lin);
      TaulaCl.next;
   end;
end;


clave:=Query3.fieldbyname('ALB_VEH').asString;        //lote materia prima
if (Dgeneral.LOTE.Locate('Lin_clave',Clave,[])) then
Exit;              //Si la materia te lots no fa res
num_lin:=1;
lote:='';
          TaulaC.Locate('ALB_CLAVE',Query3.fieldbyname('ALB_clave').asString,[]);
          TaulaC.edit;
          TaulaC.FieldByName('ALB_VIA').AsString:= 'S';
          TaulaC.post;

              TaulaCl.Locate('Lin_clave',Clave,[]);
   while (TaulaCl.FieldByName('LIN_CLAVE').AsString =Clave) and not (TaulaCl.eof) do
   begin
   CodArt:= TaulaCl.FieldByName('LIN_ART').AsString;
   trobat:= False;
     if DGeneral.MATERIA.locate('LIN_ART',CodArt,[]) then
     begin
         while  not (trobat) and  not (DGeneral.MATERIA.eof) and (DGeneral.MATERIA.fieldbyname('LIN_ART').asstring=CodArt) do
         begin
            if DGeneral.MATERIA.fieldbyname('LIN_ACT').asBoolean then
            begin
            DGeneral.MATERIA.edit;
            DGeneral.MATERIA.fieldbyname('LIN_ST').Asfloat:= DGeneral.MATERIA.fieldbyname('LIN_ST').Asfloat-(-1*TaulaCl.FieldByName('LIN_CAN').Asfloat);
            DGeneral.MATERIA.fieldbyname('LIN_ST').AsString:=FloattostrF(DGeneral.MATERIA.fieldbyname('LIN_ST').Asfloat,ffFixed, 12,2);
                 if DGeneral.MATERIA.fieldbyname('LIN_ST').Asfloat<=0 then
                 DGeneral.MATERIA.fieldbyname('LIN_ACT').Asboolean:=False;
              numc:= DGeneral.MATERIA.FieldByName('LIN_NUM').AsString;

            DGeneral.MATERIA.post;
                trobat:=True;
            end
            else
            DGeneral.MATERIA.next;
         end;
             if trobat then  //possa el número de lot a l'albarà
             begin
             DGeneral.LOTE.locate('lin_clave'+';'+'lin_nl',vararrayof([DGeneral.MATERIA.fieldbyname('LIN_CLAVE').Asstring,numC]),[]);
             lote:=Dgeneral.LOTE.FieldByName('LIN_LOT').AsString;
             Cad:=Dgeneral.LOTE.FieldByName('LIN_FEC').AsString;

             Dgeneral.LOTE.append;
             Dgeneral.LOTE.FieldByName('LIN_CLAVE').AsString:=Clave;
             Dgeneral.LOTE.FieldByName('LIN_CLAVE1').AsString:=DGeneral.MATERIA.fieldbyname('LIN_CLAVE').Asstring;
             Dgeneral.LOTE.FieldByName('LIN_NUM').AsInteger:=num_lin;
             Dgeneral.LOTE.FieldByName('LIN_NL').AsString:=TaulaCl.FieldByName('LIN_NUM').AsString;
             Dgeneral.LOTE.FieldByName('LIN_ART').AsString:=CodArt;
             Dgeneral.LOTE.FieldByName('LIN_DES').AsString:=TaulaCl.FieldByName('LIN_DES').AsString;

                if TaulaCl.FieldByName('LIN_CAN').Asfloat<0 then
                Dgeneral.LOTE.FieldByName('LIN_UNI').Asfloat:=-1*TaulaCl.FieldByName('LIN_CAN').Asfloat
                else
                Dgeneral.LOTE.FieldByName('LIN_UNI').AsString:=TaulaCl.FieldByName('LIN_CAN').AsString;

             Dgeneral.LOTE.FieldByName('LIN_FEC').AsString:=cad;
             Dgeneral.LOTE.FieldByName('LIN_LOT').AsString:= lote;
             Dgeneral.LOTE.post;
                  INC(num_lin);
             end;
     end;         //materia
        TaulaCl.next;
  end;
end;
 creaList;
  Missatge(Ms(115), Ms(105), Application, mb_ok+mb_iconHand);
end;



end.
