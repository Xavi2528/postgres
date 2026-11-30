unit utilart;


interface

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Db,
  DBTables, Buttons, DBCtrls, Grids, DBGrids, StdCtrls, ExtCtrls, buscar1;

type
  TFrmUtilart = class(TForm)
    Panel2: TPanel;
    DBGrid1: TDBGrid;
    Panel3: TPanel;
    Btnsalir: TSpeedButton;
    BtnTecla: TSpeedButton;
    BtnAnular: TSpeedButton;
    ARTICULO: TTable;
    DATAART: TDataSource;
    ARTICULOGRUPOVENTA: TStringField;
    ComboGrup: TDBLookupComboBox;
    Label10: TLabel;
    CheckPor: TRadioGroup;
    ARTICULOGRUPOPROD: TStringField;
    ARTICULOGRUPOCAJA: TStringField;
    ARTICULOart_cod: TIntegerField;
    ARTICULOart_codp: TIntegerField;
    ARTICULOart_des: TStringField;
    ARTICULOART_gru: TIntegerField;
    ARTICULOart_iva: TSmallintField;
    ARTICULOart_alm: TIntegerField;
    ARTICULOart_prod: TIntegerField;
    ARTICULOart_env: TStringField;
    ARTICULOart_car: TStringField;
    ARTICULOart_enc: TStringField;
    ARTICULOart_cos: TFloatField;
    ARTICULOart_bar: TStringField;
    ARTICULOart_cta: TStringField;
    ARTICULOart_tpv: TIntegerField;
    ARTICULOart_St: TBooleanField;
    ARTICULOart_Std: TBooleanField;
    ARTICULOart_min: TIntegerField;
    ARTICULOart_minp: TIntegerField;
    ARTICULOart_pcom: TFloatField;
    ARTICULOart_enva: TIntegerField;
    ARTICULOart_imag: TStringField;
    ARTICULOart_cenv: TFloatField;
    ARTICULOart_ctac: TStringField;
    ARTICULOArt_pf: TFloatField;
    ARTICULOart_ctai: TStringField;
    ARTICULOART_tip: TBooleanField;
    ARTICULOart_TIPC: TBooleanField;
    ARTICULOart_CA: TStringField;
    ARTICULOart_VA: TStringField;
    ARTICULOART_CDIA: TBooleanField;
    ARTICULOART_CODF: TIntegerField;
    ARTICULOART_COL: TStringField;
    ARTICULOART_TEX: TStringField;
    ARTICULOART_BMP: TStringField;
    ARTICULOART_TIE: TBooleanField;
    ARTICULOart_pes: TBooleanField;
    ARTICULOart_pts: TBooleanField;
    ARTICULOart_unid: TBooleanField;
    ARTICULOart_fab: TBooleanField;
    ARTICULOart_TexE: TBooleanField;
    BtnCentro: TSpeedButton;
    DBGrid2: TDBGrid;
    ARTPROV: TTable;
    ARTPROVart_cod: TIntegerField;
    ARTPROVART_NUM: TIntegerField;
    ARTPROVart_prov: TIntegerField;
    ARTPROVart_en: TFloatField;
    ARTPROVART_DES: TStringField;
    ARTPROVart_cen: TIntegerField;
    ARTPROVART_CTA: TStringField;
    ARTPROVART_VA: TStringField;
    ARTPROVART_IR: TFloatField;
    ARTPROVART_IRC: TStringField;
    ARTPROVart_cenv: TFloatField;
    ARTPROVART_FAB: TStringField;
    ARTPROVART_CFAB: TStringField;
    ARTPROVART_UC: TFloatField;
    ARTPROVART_UV: TFloatField;
    ARTPROVART_MU: TBooleanField;
    ARTPROVART_OB: TBooleanField;
    ARTPROVART_POB: TIntegerField;
    ARTPROVART_CAN: TFloatField;
    ARTPROVART_FEC: TDateField;
    ARTPROVART_PP: TFloatField;
    ARTPROVART_DTO: TFloatField;
    ARTPROVART_AL: TDateField;
    ARTPROVART_AC: TStringField;
    ARTPROVART_BAJ: TDateField;
    ARTPROVART_COS: TFloatField;
    DATARTPROV: TDataSource;
    ARTPROVCENTROCOSTE: TStringField;
    ARTICULOART_BAJ: TDateField;
    BtnBaj: TSpeedButton;
    Panel1: TPanel;
    Edit3: TEdit;
    Label7: TLabel;
    BtnBuscar: Tbuscar1;
    ARTICULOIVA: TIntegerField;
    ARTICULOART_MOD: TIntegerField;
    ARTICULOTIPOART: TStringField;
    ARTICULOART_BLC: TIntegerField;
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure BtnInfClick(Sender: TObject);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormCreate(Sender: TObject);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
    procedure ComboGrupExit(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1Enter(Sender: TObject);
    procedure ARTICULOPostError(DataSet: TDataSet; E: EDatabaseError;
      var Action: TDataAction);
    procedure BtnCentroClick(Sender: TObject);
    procedure BtnBajClick(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Edit3Exit(Sender: TObject);
  private
    { Private declarations }
    Taula: TTable;
   public
    { Public declarations }
   Max,Dec:integer;
  end;

var
      FrmUtilart: TFrmUtilart;


implementation

{$R *.DFM}
uses DataBases, Idiomas, Gridcamp, utils, DmGeneral, DmArticulo;


procedure TFrmUtilart.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmUtilart.BtnAnularClick(Sender: TObject);
var
art_alb:string;
begin
try
art_alb:=Taula.fields[0].asString;

if art_alb='' then
begin
Taula.delete;
Taula.Refresh;
exit;
end;

   if missatge(Ms(106),Ms(0)+' '+Taula.fields[0].asString,application,mb_yesno + mb_iconQuestion+mb_defbutton2)=6 then
   begin
 	if (dGeneral.ArtSt.Locate('ART_COD',art_alb,[]))     {ESTA ACTIU}
            or (dGeneral.Artprov.Locate('ART_COD',art_alb,[]))
            or (dGeneral.ARTCLI.Locate('ART_COD',art_alb,[]))
            or (Dgeneral.ARTPREU.Locate('ART_COD',art_alb,[])) then
                Missatge( Ms(491), Ms(113), Application, mb_ok+mb_iconHand)
	        else
                begin
                Taula.delete;
                Taula.Refresh;
                end;
    end;
except
end;    
end;


procedure TFrmUtilart.BtnInfClick(Sender: TObject);
var
I: Integer;
col:tcolumn;
begin
   if FrmGridCamp.ShowModal = mrOk then
   begin
   Btnbaj.visible:=False;
    i:=0;
      while not (dbgrid1.columns.count=2) do
      begin
            if (UPPERCASE(dbgrid1.Columns[i].fieldname)<>'ART_COD') and
	        (UPPERCASE(dbgrid1.Columns[i].fieldname)<>'ART_DES') then
	        dbgrid1.columns[i].Free
            else
            i:=i+1;
      end;

         for I := 0 to frmgridCamp.fieldslist.Items.count -1 do
         begin
               if FrmGridCamp.FieldsList.Selected [I] then
               begin
                col:=dbgrid1.columns.add;
                col.fieldname:=FrmGridCamp.FieldsCamp.Items[I];
                col.title.caption:= FrmGridCamp.FieldsList.Items[i];

                 if (UPPERCASE(FrmGridCamp.FieldsCamp.Items[I])='ART_BAJ') then
                 Btnbaj.visible:=True;
               end;
         end;
   end;
end;


procedure TFrmUtilart.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (key =27) then
KeyPreview:=True;
     if (key=45) then    //Tecla Ins
     key:=0;
end;



procedure TFrmUtilart.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#13 then
begin
if dbgrid1.SelectedIndex=dbgrid1.FieldCount-1 then
begin
dbgrid1.Perform(wm_KeyDown,vk_down,0);
dbgrid1.SelectedIndex:=1;
end
else
dbgrid1.SelectedIndex:=dbgrid1.SelectedIndex+1;
end;
end;



procedure TFrmUtilart.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Taula.close;
ARTPROV.Close;
Action := CaFree;
FrmUtilArt:=nil;
end;


procedure TFrmUtilart.FormCreate(Sender: TObject);
var
i:Integer;
nom:string;
begin
           BtnBuscar.Datasource:=DGeneral.DataProv;
           BtnBuscar.Camps.Clear;
           BtnBuscar.Camps.Add('+0 '+Ms(0));
           BtnBuscar.Camps.Add('+1 '+Ms(36));
           BtnBuscar.Camps.Add('+2 '+Ms(2));
           BtnBuscar.Field := DGeneral.Proveed.Fields[1];

caption:=Ms(482);
Taula:=Articulo;
ARTPROV.open;

    FrmGridCamp.FieldsList.Items.clear;
    FrmGridCamp.FieldsCamp.Items.clear;
    FrmGridCamp.Caption:='';
	{ camps }
        FrmGridCamp.FieldsList.Items.Add (Ms(498));
        FrmGridCamp.FieldsCamp.Items.Add ('ART_BAJ');
        FrmGridCamp.FieldsList.Items.Add (Ms(62));
	FrmGridCamp.FieldsCamp.Items.Add ('art_cos');
	FrmGridCamp.FieldsList.Items.Add ('Eq.Prod');
	FrmGridCamp.FieldsCamp.Items.Add ('art_codp');
        FrmGridCamp.FieldsList.Items.Add ('de '+Ms(409));
	FrmGridCamp.FieldsCamp.Items.Add ('ART_TIP');
        FrmGridCamp.FieldsList.Items.Add ('de Compra');
	FrmGridCamp.FieldsCamp.Items.Add ('ART_TIPC');
        FrmGridCamp.FieldsList.Items.Add ('De TPV');
        FrmGridCamp.FieldsCamp.Items.Add ('ART_TIE');
   	FrmGridCamp.FieldsList.Items.Add (Ms(48));
	FrmGridCamp.FieldsCamp.Items.Add ('ART_BAR');
        FrmGridCamp.FieldsCamp.Items.Add ('ART_CA');
        FrmGridCamp.FieldsList.Items.Add ('UME');
        FrmGridCamp.FieldsList.Items.Add (Ms(64));
	FrmGridCamp.FieldsCamp.Items.Add ('GRUPOVENTA');
        FrmGridCamp.FieldsList.Items.Add (Ms(65));
	FrmGridCamp.FieldsCamp.Items.Add ('GRUPOPROD');
        FrmGridCamp.FieldsList.Items.Add ('Cód.Fórmula');
        FrmGridCamp.FieldsCamp.items.Add ('ART_CTAI');
        FrmGridCamp.FieldsList.Items.Add (Ms(316));
        FrmGridCamp.FieldsCamp.Items.Add ('GRUPOCAJA');
        FrmGridCamp.FieldsList.Items.Add ('Eq.Stock');
        FrmGridCamp.FieldsCamp.items.Add ('ART_ENVA');
        FrmGridCamp.FieldsList.Items.Add (Ms(504));
        FrmGridCamp.FieldsCamp.Items.Add ('ART_CODF');
        FrmGridCamp.FieldsList.Items.Add ('Stock');
        FrmGridCamp.FieldsCamp.Items.Add ('ART_pts');
        FrmGridCamp.FieldsList.Items.Add ( Ms(458)+'  ');
        FrmGridCamp.FieldsCamp.Items.Add ('ART_PES');
        FrmGridCamp.FieldsList.Items.Add ('St. '+Ms(359));
        FrmGridCamp.FieldsCamp.Items.Add ('ART_ST');
        FrmGridCamp.FieldsList.Items.Add (Ms(445));
        FrmGridCamp.FieldsCamp.Items.Add ('ART_CDIA');
        FrmGridCamp.FieldsCamp.Items.Add ('IVA');
        FrmGridCamp.FieldsList.Items.Add ('Iva');
        FrmGridCamp.FieldsList.Items.Add (Ms(524));
        FrmGridCamp.FieldsCamp.Items.Add ('TIPOART');
        FrmGridCamp.FieldsList.Items.Add ('Fór.Obrador');
        FrmGridCamp.FieldsCamp.Items.Add ('ART_BLC');
        FrmGridCamp.FieldsList.Items.Add (Ms(94)+' '+Ms(343));
        FrmGridCamp.FieldsCamp.Items.Add ('ART_FAB');


   for i:=0 to Taula.FieldCount-1 do
   begin
   nom:=uppercase(Taula.Fields[i].Fieldname);
      FrmGridCamp.FieldsCamp.Items.Add(Taula.Fields[i].fieldname);
   end;    //for

    checkPor.caption:=MS(101)+' de';
    checkPor.items.Add(Ms(409));
    checkPor.items.Add('Compra');
    checkPor.items.Add(Ms(228));
    checkPor.itemindex:=0;

  Label10.Caption := Ms(64);
	dbgrid1.columns[0].title.caption:=Ms(0);
	dbgrid1.columns[1].title.caption:=Ms(2);
  BtnAnular.Hint := Ms(177)+Ms(0)+' Alt-B';

  dbgrid2.columns[2].title.caption:=Ms(2);
  dbgrid2.columns[4].title.caption:=Ms(498);
  dbgrid2.columns[5].title.caption:=Ms(417);

end;


procedure TFrmUtilart.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=-1;
 key:=#0;
end;


procedure TFrmUtilart.ComboGrupExit(Sender: TObject);
begin
Taula.filter:='';

case Checkpor.ItemIndex of
 2: if ComboGrup.text<>'' then     //TOTS
    Taula.filter:=Taula.fields[3].fieldName+'='+inttostr(Combogrup.Keyvalue);
 0: begin
    if ComboGrup.text<>'' then     //DE VENDA
    Taula.filter:='ART_TIP=True and '+Taula.fields[3].fieldName+'='+inttostr(Combogrup.Keyvalue)
    else
    Taula.filter:='ART_TIP=True';
    end;
 1: begin
    if ComboGrup.text<>'' then    //DE COMPRA
    Taula.filter:='ART_TIPC=True and '+Taula.fields[3].fieldName+'='+inttostr(Combogrup.Keyvalue)
    else
    Taula.filter:='ART_TIPC=True';
    end;
end;
  Taula.open;
end;



procedure TFrmUtilart.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);

if (key = #27) then
close;
end;


procedure TFrmUtilart.DBGrid1Enter(Sender: TObject);
begin
KeyPreview:=False;
end;

procedure TFrmUtilart.ARTICULOPostError(DataSet: TDataSet;
  E: EDatabaseError; var Action: TDataAction);
begin
ARTICULO.cancel;
sysutils.abort;
end;


procedure TFrmUtilart.BtnCentroClick(Sender: TObject);
begin
panel1.Visible:=True;
Edit3.SetFocus;
end;


procedure TFrmUtilart.BtnBajClick(Sender: TObject);
begin
try
Taula.edit;
if Taula.FieldByName('ART_BAJ').asstring='' then
Taula.FieldByName('ART_BAJ').asstring:=datetostr(date)
else
Taula.FieldByName('ART_BAJ').asstring:='';
Taula.Post;
Taula.next;
except
end;
end;


procedure TFrmUtilart.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
  if (ord(key)=113) then
  btnbuscar.SearchBtnClick(Self);
end;

procedure TFrmUtilart.Edit3Exit(Sender: TObject);
begin
ARTPROV.close;
ARTPROV.filter:='';
if edit3.Text<>'' then
ARTPROV.filter:='ART_PROV='+edit3.text;
ARTPROV.open;
Dbgrid2.Visible:=True;
BtnTecla.Visible:=False;
Dbgrid2.SetFocus;
end;

end.



