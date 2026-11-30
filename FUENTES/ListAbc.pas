unit ListAbc;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, DateUtils,
  ComCtrls, Grids,utils,Printers,QuickRPT, buscar1, DBGrids, variants, Editdate;

type
  TFrmLABC = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPantalla: TSpeedButton;
    EditDate2: TEditDate;
    btnBuscar: Tbuscar1;
    Panel1: TPanel;
    DBGrid1: TDBGrid;
    Panel7: TPanel;
    BoxSerie: TCheckBox;
    DBserie: TComboBox;
    Animate1: TAnimate;
    Panel4: TPanel;
    Label2: TLabel;
    DbArt: TDBLookupComboBox;
    BtnTecla: TSpeedButton;
    Panel6: TPanel;
    Edit1: TEdit;
    Edit2: TEdit;
    Label5: TLabel;
    Label4: TLabel;
    Label10: TLabel;
    DBCai: TDBLookupComboBox;
    ComboMes: TComboBox;
    Label8: TLabel;
    EditDate1: TEditDate;
    ComboDia: TComboBox;
    Label1: TLabel;
    Orden: TRadioGroup;
    Panel5: TPanel;
    Label7: TLabel;
    DBturno: TDBLookupComboBox;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure btnPantallaClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DbArtKeyPress(Sender: TObject; var Key: Char);
    procedure DBserieKeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure BtnTeclaClick(Sender: TObject);
    procedure ComboMesKeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
    emp1,marca:String;
        procedure ExecQuery(imp:bool);
  public
    { Public declarations }
  end;

var
     FrmLABC: TFrmLABC;

implementation

{$R *.DFM}
uses idiomas, QrPantalla, DataBases, DmGeneral,RepAbc;


procedure TFrmLABC.ExecQuery(imp:bool);
var
aQRepAbc:TQRepAbc;
mes,art_alb,fecha:string;
dias,l:Integer;
begin
if dgeneral.TIENDA.RecordCount=0 then
Exit;

mes:= inttostr(ComboMes.itemindex+1);
   if length(mes)=1 then
   mes:='0'+mes;

  EditDate1.Text:='01/'+mes+'/'+any_Act;
  EditDate2.Text:=inttostr(DiasMes(strtodate(Editdate1.text)))+'/'+mes+'/'+any_Act;

Bases.TMPHOR.close;
Bases.TMPHOR.EmptyTable;
Bases.TMPHOR.Open;

Animate1.active:=true;

    dgeneral.TIENDA.First;
while not (dgeneral.TIENDA.eof) do   {hay sel}
begin
emp1:=dgeneral.TIENDA.fieldbyname('EM_COD').asString;
if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI') and (FileExists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db'))  then
begin
Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT TPV_FEC,TPV_ART,TPV_DES,SUM(TPV_CAN) as TPV_CAN');
Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21LIN.db"');
Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');

if not (BoxSerie.Checked) then
Bases.Query3.sql.add('AND (TPV_TEN'+'='''+Dbserie.text+''')');

if (dbart.text<>'') then
Bases.Query3.sql.add('AND TPV_GRU='+inttostr(dbart.KeyValue));

if (dbCai.text<>'') then
Bases.Query3.sql.add('AND TPV_GCAI='+inttostr(dbCai.KeyValue));

        if (Edit1.text<>'') and (Edit2.Text<>'') then
        begin
        Bases.Query3.sql.add('AND TPV_ART>='+edit1.Text);
        Bases.Query3.sql.add('AND TPV_ART<='+edit2.Text);
        end;

if (dbTurno.text<>'') then
Bases.Query3.sql.add('AND TPV_TUR='+inttostr(dbTurno.KeyValue));

Bases.Query3.sql.add('GROUP BY TPV_FEC,TPV_ART,TPV_DES ORDER BY TPV_FEC');
Bases.Query3.open;

    fecha:=datetostr(strtodate(EditDate1.Text)-1);

    Bases.TMPHOR.append;
    Bases.TMPHOR.FieldByName('TPV_TEN').asString:=emp1;
    Bases.TMPHOR.fieldbyname('TPV_DES').asstring:=dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
    Bases.TMPHOR.post;

for L:=1 to 5 do
begin
dias:=10;
 while dias <> Combodia.itemindex+1 do
 begin
 fecha:=datetostr( strtodate(fecha)+1);
   dias:=DayOfWeek(strtodate(fecha));
                if dias=1 then
                dias:= 7
                else
                dias:= dias-1;
 end;

Bases.Query3.locate('TPV_FEC',fecha,[]);
         while not (Bases.Query3.Eof) and (Bases.Query3.fieldbyname('TPV_FEC').asString=fecha) do        // PASA LOS DATOS AL ALBTMP
         begin
         art_Alb:= Bases.Query3.fieldbyname('TPV_ART').asString;

          if art_alb<>'' then
          begin
              if Bases.TMPHOR.locate('TPV_GRU',art_alb, []) then
              Bases.TMPHOR.edit
              else
              Bases.TMPHOR.append;

             Bases.Tmphor.fieldbyname('TPV_GRU').asstring:=Bases.Query3.fieldbyname('TPV_ART').asstring;
             Bases.Tmphor.fieldbyname('TPV_DES').asstring:=Bases.Query3.fieldbyname('TPV_DES').asstring;
             Bases.Tmphor.fieldbyname('tpv_can'+inttostr(l)).asfloat:=Bases.Tmphor.fieldbyname('TPV_CAN'+inttostr(l)).asfloat+Bases.Query3.fieldbyname('TPV_CAN').asfloat;
             Bases.Tmphor.fieldbyname('tpv_IMP1').asfloat:=Bases.Tmphor.fieldbyname('TPV_IMP1').asfloat+Bases.Query3.fieldbyname('TPV_CAN').asfloat;
             Bases.Tmphor.fieldbyname('tpv_DOC').asInteger:=2;
             Bases.TMPHOR.post;
          end;   
               Bases.Query3.next;
       end;
    fecha:=datetostr( strtodate(fecha)+1);
    end    // for
  end;
    dgeneral.TIENDA.next;
end;                      //while

    Bases.TMPHOR.append;
    Bases.Tmphor.fieldbyname('tpv_DOC').asInteger:=1;
    Bases.TMPHOR.post;

         Bases.Query3.close;
       Bases.Query3.sql.clear;
       Bases.Query3.sql.add('select * FROM "'+Bases.TMPHOR.Tablename+'"');

       case Orden.itemindex  of
       0:   Bases.Query3.SQL.Add('Order by TPV_DOC,TPV_GRU');
       1:   Bases.Query3.SQL.Add('Order by TPV_DOC,TPV_DES');
       2:   Bases.Query3.SQL.Add('Order by TPV_DOC,TPV_IMP1 desc');
       end;

       Bases.Query3.open;
     animate1.active:=false;

     aQRepAbc:=TQRepAbc.Create(nil);
     aQRepAbc.PrinterSettings.PrinterIndex:=ImpLis;
     aQRepAbc.ReportTitle:=caption;
     aQRepAbc.QRLabel7.caption:=caption;
     aQRepAbc.QRLabel1.caption:=ComboMes.Text+' - '+ComboDia.Text;

     if (dbTurno.text<>'')  then
     aQRepAbc.QRLabel1.caption:=  aQRepAbc.QRLabel1.caption+' '+dbTurno.Text;

     aQRepAbc.QRLabel2.caption:='';
              fecha:=datetostr(strtodate(EditDate1.Text)-1);
        for L:=1 to 5 do
        begin
        dias:=10;
                 while dias <> Combodia.itemindex+1 do
                 begin
                 fecha:=datetostr( strtodate(fecha)+1);
                   dias:=DayOfWeek(strtodate(fecha));
                        if dias=1 then
                        dias:= 7
                        else
                        dias:= dias-1;
                 end;

         if (strtodate(fecha)<=strtodate(editdate2.text)) then
         begin
           case L of
            1: aQRepAbc.QRLabel3.caption:=copy(fecha,1,5);
            2: aQRepAbc.QRLabel5.caption:=copy(fecha,1,5);
            3: aQRepAbc.QRLabel11.caption:=copy(fecha,1,5);
            4: aQRepAbc.QRLabel6.caption:=copy(fecha,1,5);
            5: aQRepAbc.QRLabel2.caption:=copy(fecha,1,5);
           end;
         end;
                fecha:=datetostr( strtodate(fecha)+1);
        end;

                    if imp then
                    begin
                    aQRepAbc.Print;
                    aQRepAbc.free;
                    end
                    else
                    begin
                    aQRepAbc.Preview; //per Pantalla
		    aQRepAbc.free;
	            application.ProcessMessages;
                    end;
end;


procedure TFrmLABC.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
    if (key = #27) then
    close;
end;


procedure TFrmLABC.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ORD(key)=113) then
begin
  if(Edit1.Focused) or (Edit2.Focused) then
  btnBuscarClick(Sender);
end;


 if key=116 then  //f5
 begin
 panel7.visible:=not(panel7.visible);
     if Panel7.visible then
     BoxSerie.setfocus;
 end;
end;


procedure TFrmLABC.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmLABC.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmLABC.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmLABC.btnPantallaClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmLABC.FormCreate(Sender: TObject);
var
n:Integer;
begin
for n:=1 to 12 do
ComboMes.Items.Add(Ms(12+n));
ComboMes.itemindex:=0;

for n:=1 to 6 do
comboDia.Items.add(Ms(25+n));

comboDia.Items.add(Ms(25));

comboDia.itemindex:=0;

Printer.Refresh;
  Bases.GTIPOIMP.first;
 for n:=0 to Printer.Printers.Count-1 do        //Busca per nom
  if copy(trim(Printer.Printers.Strings[n]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=n;

editdate1.Text:=datetostr(date);
editdate2.Text:=datetostr(date);
dbgrid1.Columns[1].title.Caption:=Ms(78);

BtnBuscar.Datasource:= Dgeneral.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+2 '+Ms(2));
BtnBuscar.Field := Dgeneral.Articulo.Fields[2];

label7.caption:=Ms(612);
label4.caption:=Ms(94)+' Inicial';
label5.caption:=Ms(94)+' Final';
label2.caption:=Ms(64);
label10.caption:=Ms(316);
label1.caption:=Ms(601);
caption:='Informe '+Ms(101)+' '+Ms(601);

orden.Items.add(Ms(0));
orden.Items.add(Ms(136));
orden.Items.add(Ms(200));
orden.ItemIndex:=0;
end;



procedure TFrmLABC.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
  Action:=Cafree;
end;

procedure TFrmLABC.DbArtKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;


procedure TFrmLABC.DBserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmLABC.DBGrid1DblClick(Sender: TObject);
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




procedure TFrmLABC.btnBuscarClick(Sender: TObject);
begin
 btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmLABC.BtnTeclaClick(Sender: TObject);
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


procedure TFrmLABC.ComboMesKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;

end.



