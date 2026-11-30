unit LisLote;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, Editdate, buscar1,Variants,Printers;

type
  TFrmLisLote = class(TForm)
    Panel2: TPanel;
    Label10: TLabel;
    Edit2: TEdit;
    Edit3: TEdit;
    Label4: TLabel;
    Label5: TLabel;
    Label6: TLabel;
    Label3: TLabel;
    Label7: TLabel;
    Edit1: TEditDate;
    Edit4: TEditDate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnPant: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnImp: TSpeedButton;
    Panel4: TPanel;
    Label20: TLabel;
    BoxSerie: TCheckBox;
    DBSerie: TDBLookupComboBox;
    Edit5: TEdit;
    Edit6: TEdit;
    Label8: TLabel;
    Label9: TLabel;
    Label1: TLabel;
    BtnBuscar1: Tbuscar1;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure btnPantClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BoxSerieClick(Sender: TObject);
   private
    { Private declarations }
   Procedure ExecQuery(printar:bool);
  public
    { Public declarations }
 end;

var
     FrmLisLote: TFrmLisLote;

implementation

{$R *.DFM}
uses Idiomas, RepListAlb,Ucrear, DmGeneral, DmAlbara, DataBases, General,
  DmCompra, Replote;


procedure TFrmLisLote.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmLisLote.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ord(key)=113) then
begin
  if edit2.Focused or edit3.Focused then
  btnbuscar1.SearchBtnClick(Self)
  else
  btnbuscar.SearchBtnClick(Self);
end;
end;


procedure TFrmLisLote.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmLisLote.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmLisLote.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmLisLote.ExecQuery(printar:bool);
var
clave:String;
aQRepLote: TQRepLote;
begin
Bases.TpvTemp.close;
Bases.TpvTemp.EmptyTable;
Bases.TpvTemp.Open;

  Bases.queryCli.sql.clear;
  Bases.QueryCli.sql.add('SELECT alb_cli,ALB_VEH,ALB_CTA,ALB_FEC,ALB_CLAVE,ALB_TIP,G_DES,ALB_PTS FROM ALBMC,PROVEED');
  Bases.QueryCli.sql.add('WHERE alb_cli=G_COD');

  if not (BoxSerie.Checked) and (Dbserie.KeyValue<>null) then
  Bases.QueryCli.sql.add('AND (ALB_SERIE='''+Dbserie.keyvalue+''')');

   if (Edit5.Text<>'') and  (Edit6.text<>'') then      {Per Document}
   begin
   Bases.QueryCli.sql.add('AND (ALB_NUM >= '''+edit5.text+''')');
   Bases.QueryCli.sql.add('AND (ALB_NUM <=  '''+edit6.text+''')');
   end
   else
   begin	   { Per Data }
   Bases.QueryCli.sql.add('AND (ALB_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
   Bases.QueryCli.sql.add('AND (ALB_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit4.text))+'")');
   end;

    if (edit2.text<>'') or (edit3.text<>'') then   //ENTRE PROV.
    begin
    Bases.QueryCli.sql.add('AND (ALB_CLI>= '''+edit2.text+''')');
    Bases.QueryCli.sql.add('AND (ALB_CLI<= '''+edit3.text+''')');
    end;

 Bases.QueryCli.sql.add('ORDER BY ALB_FEC');
 Bases.QueryCli.open;
    if Bases.QueryCli.eof then // no hay datos
    begin
    Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
    exit;
    end;

    while not Bases.QueryCli.eof do
    begin
    clave:=Bases.QueryCli.fieldbyname('ALB_CLAVE').asstring;
      if Dgeneral.LOTE.Locate('Lin_clave',Clave,[]) then
      begin
      Bases.TPVTEMP.append;
      Bases.TPVTEMP.fieldbyname('TPV_FEC').asstring:=Bases.QueryCli.fieldbyname('ALB_FEC').asstring;
      Bases.TPVTEMP.fieldbyname('TPV_DES').asString:=Bases.QueryCli.fieldbyname('G_DES').asstring;
      Bases.TPVTEMP.fieldbyname('TPV_TAR').asString:=Clave;
      Bases.TPVTEMP.fieldbyname('TPV_DES1').asString:=Bases.QueryCli.fieldbyname('ALB_VEH').asstring;  //doc.
      Bases.TPVTEMP.fieldbyname('TPV_NOM').asString:=Bases.QueryCli.fieldbyname('ALB_CTA').asstring;  //MATRICULA
      Bases.TPVTEMP.fieldbyname('TPV_hor').asString:=Bases.QueryCli.FieldByName('ALB_TIP').asString;  //Estado
      Bases.TPVTEMP.post;
                          //Busca las lineas de lote
                  Dgeneral.LOTE.Locate('Lin_clave',Clave,[]);
            while not (Dgeneral.LOTE.eof) and  (Dgeneral.LOTE.fieldbyname('LIN_CLAVE').asstring=Clave) do
            begin
            Bases.TPVTEMP.append;
            Bases.TPVTEMP.fieldbyname('TPV_TAR').asString:=Clave;
            Bases.TPVTEMP.fieldbyname('TPV_FEC').asstring:= Dgeneral.LOTE.FieldByName('LIN_FEC').AsString;
            Bases.TPVTEMP.FieldByName('TPV_ART').AsString:=Dgeneral.LOTE.fieldbyname('LIN_ART').asstring;
            Bases.TPVTEMP.FieldByName('TPV_DES').AsString:= Dgeneral.LOTE.fieldbyname('LIN_des').asstring;
            Bases.TPVTEMP.FieldByName('TPV_PRE').AsString:=Dgeneral.LOTE.fieldbyname('LIN_UNI').asstring;
            Bases.TPVTEMP.FieldByName('TPV_DES2').AsString:=Dgeneral.LOTE.fieldbyname('LIN_LOT').asstring;
            Bases.TPVTEMP.FieldByName('tpv_des1').AsString:=Dgeneral.LOTE.fieldbyname('LIN_VER').asstring;
            Bases.TPVTEMP.FieldByName('tpv_can1').AsString:=Dgeneral.LOTE.fieldbyname('LIN_TEM').asstring;
            Bases.TPVTEMP.FieldByName('tpv_ser').AsString:=Dgeneral.LOTE.fieldbyname('LIN_CLAVE1').asstring;
             Bases.TPVTEMP.post;
            Dgeneral.LOTE.Next;
            end;
      end;
       Bases.QueryCli.Next;
    end;

 aQRepLote:=TQRepLote.Create(nil);
 aQRepLote.PrinterSettings.PrinterIndex:=ImpLis;
 aQRepLote.QRLabel5.Caption:=nom_act;
 aQRepLote.Qrlabel1.Caption:=Ms(282)+Ms(620);
 aQRepLote.Qrlabel4.Caption:=Ms(2);
 aQRepLote.Qrlabel9.Caption:=Ms(627);
 aQRepLote.Qrlabel7.Caption:=Ms(159)+'/'+copy(MS(200),1,3)+'.';
 aQRepLote.Qrlabel11.Caption:=Ms(626);
 aQRepLote.Qrlabel10.Caption:=Ms(620);
    	if printar then    //por impresora
    	begin
   	aQRepLote.Print;
        aQRepLote.free;
   	end
       	else
        begin
       	aQRepLote.preview; //por Pantalla
	aQRepLote.Free;
        application.ProcessMessages;
   	end;
end;


procedure TFrmLisLote.btnPantClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmLisLote.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMcompras,DMCompras);

    edit1.text:=DateToStr(date);
    edit4.text:=DateToStr(date);

    BtnBuscar.Datasource:=Dmcompras.DATALBMC;
    BtnBuscar.Camps.Add('+1 Docum.');
    BtnBuscar.Camps.Add('+2 Serie');
    BtnBuscar.Camps.Add('+4 '+Ms(197));
    BtnBuscar.Camps.Add('+3 '+Ms(284));
    BtnBuscar.Camps.Add('+5 '+Ms(203));
    BtnBuscar.Field := Dmcompras.ALBMC.Fields[1];

    label1.caption:=Ms(150);
    label3.caption:=Ms(197);
    Label7.Caption:= Ms(284);
     caption:=Ms(282)+Ms(620);

BtnBuscar1.Datasource:= DGeneral.Dataprov;
BtnBuscar1.Camps.Add('+0 '+Ms(0));
BtnBuscar1.Camps.Add('+1 '+Ms(36));
BtnBuscar1.Field := Dgeneral.PROVEED.Fields[1];
end;


procedure TFrmLisLote.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmCompras);
Action:=caFree;
end;


procedure TFrmLisLote.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked;
end;


end.

