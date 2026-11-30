unit LisAlmV;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, DateUtils,
  ComCtrls, Grids,utils,Printers,QuickRPT, buscar1, DBGrids, variants, Editdate;

type
  TFrmLAlmv = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPantalla: TSpeedButton;
    btnBuscar: Tbuscar1;
    Panel1: TPanel;
    DBGrid1: TDBGrid;
    BtnTecla: TSpeedButton;
    Panel6: TPanel;
    Edit1: TEdit;
    Edit2: TEdit;
    Label5: TLabel;
    Label4: TLabel;
    orden1: TRadioGroup;
    DBCai: TDBLookupComboBox;
    ComboGrup: TDBLookupComboBox;
    Label2: TLabel;
    Label10: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure btnPantallaClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure BtnTeclaClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
  private
    { Private declarations }
    emp1,marca:String;
        procedure ExecQuery(imp:bool);
  public
    { Public declarations }
  end;

var
     FrmLAlmv: TFrmLAlmv;

implementation

{$R *.DFM}
uses idiomas, QrPantalla, DataBases, DmGeneral, Repartc1;



procedure TFrmLAlmv.ExecQuery(imp:bool);
var
aQRepArtC1: TQRepArtC1;
art_alb:string;
grabar:boolean;
begin
if dgeneral.TIENDA.RecordCount=0 then
Exit;

 Bases.TpvTemp.close;
 Bases.TpvTemp.EmptyTable;
 Bases.TpvTemp.Open;

Screen.Cursor := crHourGlass;

   dgeneral.TIENDA.First;
while not (dgeneral.TIENDA.eof) do   {hay sel}
begin
emp1:=dgeneral.TIENDA.fieldbyname('EM_COD').asString;

  if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI') then
  begin
         Bases.Query3.close;
         Bases.Query3.sql.clear;
         Bases.Query3.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T80ALM.db"');
            if (edit1.text<>'') and (edit2.text<>'') then
            begin
            Bases.Query3.sql.add('WHERE TPV_ART>='+edit1.Text);
            Bases.Query3.sql.add('AND TPV_ART<='+edit2.Text);
            end;
           if orden1.itemindex=0 then
           Bases.Query3.sql.add('ORDER BY TPV_ART')
           else
           Bases.Query3.sql.add('ORDER BY TPV_DES');
            Bases.Query3.open;
        while not Bases.Query3.Eof do
        begin
        art_Alb:= Bases.Query3.fieldbyname('TPV_ART').asString;

          if (art_alb<>'') then
          begin
          Dgeneral.ARTICULO.locate('ART_COD',art_alb,[]);
          grabar:=True;

           if (Combogrup.keyvalue<>'0') and (Combogrup.Keyvalue<>null)
            and (Dgeneral.ARTICULO.fieldbyname('art_gru').asstring<>inttostr(Combogrup.keyvalue)) then
           grabar:=False;

           if (DBCai.keyvalue<>'0') and (DBCai.Keyvalue<>null)
            and (Dgeneral.ARTICULO.fieldbyname('art_tpv').asstring<>inttostr(DBCai.keyvalue)) then
           grabar:=False;

              if grabar then
              begin
              Bases.TpvTemp.append;
              Bases.TpvTemp.fieldbyname('TPV_ART').asstring:=art_alb;
              Bases.TpvTemp.fieldbyname('TPV_DES').asstring:=Dgeneral.ARTICULO.fieldbyname('art_des').asstring;
              Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:=emp1;
              Bases.TpvTemp.fieldbyname('TPV_DES1').asstring:=dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
              Bases.TpvTemp.fieldbyname('TPV_CAN').asstring:=Bases.Query3.fieldbyname('tpv_can').asString;
              Bases.TpvTemp.FieldByName('TPV_imp').asString:=Dgeneral.ARTICULO.fieldbyname('art_min').asstring;
              Bases.TpvTemp.post;
              end;
          end;
            Bases.Query3.next;
        end;
   end;
     dgeneral.TIENDA.next;
end;                      //while
 Screen.Cursor := crDefault;
 
     aQRepArtC1:=TQRepArtC1.Create(Self);
     aQRepArtc1.PrinterSettings.PrinterIndex:=ImpLis;
     aQRepArtC1.QRGroup2.Enabled:=TRue;
     aQRepArtC1.Dataset:= Bases.TpvTemp;
     aQRepArtC1.QRGroup2.Expression:='TPV_NUM';
     aQRepArtC1.QRGroup2.ForceNewpage:=True;
     aQRepArtC1.QRBand3.enabled:=False;
      aQRepArtC1.QRExpr8.Enabled:=False;
     aQRepArtC1.QRExpr4.Enabled:=False;
     aQRepArtC1.QRExpr15.Enabled:=False;
     aQRepArtC1.QRlabel6.Enabled:=False;
     aQRepArtC1.QRlabel9.Enabled:=False;
     aQRepArtC1.QRlabel10.Enabled:=False;
     aQRepArtC1.QRlabel1.Enabled:=False;
     aQRepArtC1.QRlabel5.Enabled:=False;
     aQRepArtC1.QRlabel7.caption:=caption;
     aQRepArtC1.QRlabel11.caption:=Ms(341);
     aQRepArtC1.QRlabel3.caption:=Ms(200);
          if imp then
            begin
            aQRepArtC1.Print;
            aQRepArtC1.free;
            end
            else
            begin
            aQRepArtC1.Preview;
            aQRepArtC1.free;
            application.ProcessMessages;
            end;
end;



procedure TFrmLAlmv.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
    if (key = #27) then
    close;
end;


procedure TFrmLAlmv.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ORD(key)=113) then
  btnBuscarClick(Sender);
end;


procedure TFrmLAlmv.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmLAlmv.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmLAlmv.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmLAlmv.btnPantallaClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmLAlmv.FormCreate(Sender: TObject);
var
n:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for n:=0 to Printer.Printers.Count-1 do        //Busca per nom
  if copy(trim(Printer.Printers.Strings[n]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=n;

dbgrid1.Columns[1].title.Caption:=Ms(78);

BtnBuscar.Datasource:= Dgeneral.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+2 '+Ms(2));
BtnBuscar.Field := Dgeneral.Articulo.Fields[2];

label4.caption:=Ms(94)+' Inicial';
label5.caption:=Ms(94)+' Final';
label2.caption:=Ms(64);
label10.caption:=Ms(316);

orden1.Items.add(Ms(0));
orden1.Items.add(Ms(136));
caption:=Ms(6);
orden1.ItemIndex:=0;
end;



procedure TFrmLAlmv.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
  Action:=Cafree;
end;

procedure TFrmLAlmv.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;


procedure TFrmLAlmv.DBGrid1DblClick(Sender: TObject);
begin
if dgeneral.TIENDA.RecordCount=0 then
Exit;
dgeneral.TIENDA.Edit;
   if dgeneral.TIENDA.fieldbyname('EM_SEL').asstring='SI' then
   dgeneral.TIENDA.fieldbyname('EM_SEL').asstring:=''
   else         { Marca }
   dgeneral.TIENDA.fieldbyname('EM_SEL').asstring:='SI';
dgeneral.TIENDA.Post;

dbgrid1.Refresh;
end;


procedure TFrmLAlmv.btnBuscarClick(Sender: TObject);
begin
 btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmLAlmv.BtnTeclaClick(Sender: TObject);
begin
if marca='' then
marca:='SI'
else
marca:='';
          dgeneral.TIENDA.First;
    while not (dgeneral.TIENDA.eof) do
    begin
    dgeneral.TIENDA.Edit;
    dgeneral.TIENDA.fieldbyname('EM_SEL').asstring:=marca;
    dgeneral.TIENDA.post;
         dgeneral.TIENDA.next;
    end;
dgeneral.TIENDA.refresh;
end;


procedure TFrmLAlmv.FormActivate(Sender: TObject);
begin
edit1.SetFocus;
end;




end.



