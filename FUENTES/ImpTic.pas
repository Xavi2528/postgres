unit ImpTic;

interface


uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Grids, DBGrids, Db, DBTables,Variants,Printers;

type
  TFrmVertic = class(TForm)
    Panel1: TPanel;
    QueryCli: TQuery;
    DSCli: TDataSource;
    DBGrid1: TDBGrid;
    DBGrid2: TDBGrid;
    Label1: TLabel;
    Label2: TLabel;
    Btntot: TSpeedButton;
    btnaceptar: TBitBtn;
    BtnSalir: TBitBtn;
    BtnSuma: TBitBtn;
    BtnModi: TSpeedButton;
    BtnList: TBitBtn;
    procedure FormCreate(Sender: TObject);
    procedure DBGrid2DblClick(Sender: TObject);
    procedure DSCliDataChange(Sender: TObject; Field: TField);
    procedure btnaceptarClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure BtntotClick(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1TitleClick(Column: TColumn);
    procedure BtnSumaClick(Sender: TObject);
    procedure BtnModiClick(Sender: TObject);
    procedure BtnListClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
  private
    { Private declarations }
    orden,camp:string;
    procedure CreaQuery;
    procedure OrdenTic;
    procedure ImprimeTic(Zimp,num_alb: String);
  public
   num_zf,num_zt,fec_zf,fec_zt:string;
    { Public declarations }
  end;

var
  FrmVertic: TFrmVertic;

implementation

uses  MTic, RepLtic, DataBases,Utils,Ucrear, DmGeneral, General,idiomas, DGenCen, Reptic;

{$R *.DFM}

procedure TFrmVertic.FormCreate(Sender: TObject);
var
i:Integer;
begin
Dgeneral.TpvMov.OPEN;

Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do        //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

Btntot.Caption:='IMPRIMIR'+#13+UPPERCASE(Ms(228));
dbgrid2.Columns[1].title.Caption:=Ms(94);
dbgrid2.Columns[2].title.Caption:=Ms(200);

dbgrid1.Columns[2].title.Caption:=Ms(557);
dbgrid1.Columns[6].title.Caption:=uppercase(Ms(197));
dbgrid1.Columns[5].title.Caption:=Ms(583);
end;



procedure TFrmVertic.DBGrid2DblClick(Sender: TObject);
begin
BtnAceptar.click;
end;


procedure TFrmVertic.CreaQuery;
var
campZ,nom_camp:string;
I:Integer;
begin
    { Busca les linees del tiquet sel.leccionat }
camp:=Querycli.FieldByName('TPV_DOC').asstring;
campZ:=Querycli.FieldByName('TPV_Z').asstring;
label1.caption:='';

 Bases.TpvTemp.close;
 Bases.TpvTemp.EmptyTable;
 Bases.TpvTemp.Open;

   dgenerac.TpvTicl.refresh;

     if (camp<>'') and (Dgenerac.TpvTicl.Locate('TPV_Z'+';'+'TPV_DOC',vararrayof([campZ,Camp]),[])) then
     begin
     label2.caption:=DgeneraC.TpvTicl.FieldByName('TPV_CLI').AsString;
                 { ENSENYA EL CLIENT }
     if (label2.caption<>'') then
     begin
        if  DgeneraC.TpvTicl.FieldByName('TPV_TRA').AsString='T' then
        begin
        dgeneral.TRABAJADOR.Locate('G_COD',label2.caption,[]);
        label1.caption:=dgeneral.TRABAJADOR.fieldbyname('g_des').asstring;
        end
        else
        begin

      if (label2.Caption='1') then //si es varis el busca a credit per ensenyar-lo}
      begin
       if (Dgenerac.CREDITO.Locate('G_NUMZ'+';'+'G_DOC'+';'+'G_FEC',vararrayof([campZ,Camp,dgenerac.TpvTicl.fieldbyname('TPV_FEC').asstring]),[])) then
       label1.caption:=Dgenerac.CREDITO.fieldbyname('G_NOMC').asstring
       else
       if (Dgenerac.TOTPAGO.locate('G_NUMZ'+';'+'G_DOC'+';'+'G_FEC',Vararrayof([campZ,Camp,dgenerac.TpvTicl.fieldbyname('TPV_FEC').asstring]),[])) then
       label1.caption:=Dgenerac.TOTPAGO.fieldbyname('G_NOMC').asstring;
      end
      else
        if dGeneral.CLITPV.locate('CLI_TIE'+';'+'CLI_COD',vararrayof([tie_Act,label2.caption]),[]) then
        label1.caption:=Dgeneral.CLITPV.fieldbyname('CLI_NOM').asstring;
     end;
     end;
      	   while (DgeneraC.TpvTicL.FieldByName('TPV_DOC').AsString = Camp)
                   and (DgeneraC.TpvTicl.FieldByName('TPV_Z').AsString = CampZ)
              	   and not (DgeneraC.TpvTicl.eof) do
           begin
           Bases.TpvTemp.append;
             for i:=0 to DgeneraC.TpvTicL.FieldCount-1 do
             begin
              	 nom_camp:=uppercase(DgeneraC.TpvTicl.Fields[I].FieldName);
	     Bases.TpvTemp.Fieldbyname(nom_camp).asstring:=DgeneraC.TpvTicl.Fields[I].asstring;
             end;
           Bases.TpvTemp.Post;
	   DgeneraC.TpvTicl.Next;
           end;
     end;
end;



procedure TFrmVertic.DSCliDataChange(Sender: TObject; Field: TField);
begin
  CreaQuery;
end;


procedure TFrmVertic.btnaceptarClick(Sender: TObject);
begin
if Querycli.RecordCount>0 then
ImprimeTic(Querycli.Fieldbyname('TPV_Z').asstring,Querycli.Fieldbyname('TPV_DOC').asstring);
end;



procedure TFrmVertic.ImprimeTic(Zimp,num_alb: String);
begin
     Bases.Query3.close;
     Bases.Query3.sql.clear;
if Zimp<>'0' then
begin
Bases.Query3.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\CENTRAL\'+tie_act+'\'+any_Act+'\T21LIN.db"'+' WHERE (TPV_Z='+Zimp+')');
Bases.Query3.sql.add('AND (TPV_DOC='+num_alb+')');
end
else
begin
   if (num_Zt<>'') and (num_zf<>'') then
   begin
   Bases.Query3.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\CENTRAL\'+tie_act+'\'+any_Act+'\T21LIN.db"'+' WHERE (TPV_Z>='+num_Zt+')');
   Bases.Query3.sql.add('AND (TPV_Z<='+num_zf+')');
   end
   else
   begin
   Bases.Query3.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\CENTRAL\'+tie_act+'\'+any_Act+'\T21LIN.db"'+' WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(fec_zt))+'")');
   Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(fec_zf))+'")');
   end;
end;

   if Btntot.Hint<>'' then
  Bases.Query3.sql.add('AND (TPV_TEN'+'='''+Btntot.Hint+''')');

  Bases.Query3.sql.add('ORDER BY TPV_Z,TPV_DOC');
  Bases.Query3.open;
                  { Imprime el Tiquet }
     DgeneraL.CONFTIC.Locate('EM_COD', tie_act,[]);

        QRepTic:=TQRepTic.Create(Self);
        QReptic.PrinterSettings.PrinterIndex:=ImpLis;
        QrepTic.QRLabel15.caption:=UPPERCASE(Ms(557))+':';
        QrepTic.QRLabel18.caption:=COPY(UPPERCASE(Ms(200)),1,5);
        QrepTic.QRLabel7.caption:=UPPERCASE(Ms(34));
        QrepTic.QRLabel5.caption:=Ms(583);
        QrepTic.QRLabel4.caption:=UPPERCASE(Ms(353));
  	QRepTic.preview;
	QRepTic.free;
end;




procedure TFrmVertic.FormActivate(Sender: TObject);
begin
  orden:='';
  OrdenTic;
end;


procedure TFrmVertic.OrdenTic;
begin
DgeneraC.TpvTic.refresh;
Querycli.close;
Querycli.sql.clear;

if (num_Zt<>'') and (num_zf<>'') or (fec_zf<>'') and (fec_zt<>'')  then
begin
  if (num_Zt<>'') and (num_zf<>'') then          { viene del listado }
  begin
  Querycli.sql.add('SELECT * FROM  T21CAB WHERE (TPV_Z>='+num_zt+')');  
  Querycli.sql.add('AND (TPV_Z<='+num_zf+')');
  end
  else
  begin
  Querycli.sql.add('SELECT * FROM  T21CAB WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(fec_zt))+'")');
  Querycli.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(fec_zf))+'")');
  end;
   if Btntot.Hint<>'' then
   QueryCli.sql.add('AND (TPV_TEN'+'='''+Btntot.Hint+''')');
end
else
Querycli.sql.add('SELECT * FROM  T21CAB WHERE (TPV_Z='+num_zt+')');

if orden<>'' then
Querycli.sql.add('ORDER BY '+orden);

Querycli.open;
Querycli.Last;
  Creaquery;
end;


procedure TFrmVertic.BtntotClick(Sender: TObject);
begin
ImprimeTic('0','0');
end;



procedure TFrmVertic.FormKeyPress(Sender: TObject; var Key: Char);
begin
if key=#27 then
close;
end;


procedure TFrmVertic.DBGrid1TitleClick(Column: TColumn);
begin
 orden:=column.FieldName;
if uppercase(orden)='TPV_HOR' then
orden:=''
else
OrdenTic;
end;


procedure TFrmVertic.BtnSumaClick(Sender: TObject);
var
total:real;
begin
total:=0;
QueryCli.disableControls;
QueryCli.First;
  while not QueryCli.Eof do
  begin
    total:=total+QueryCli.fieldbyname('TPV_TOT').asfloat;
  QueryCli.Next;
  end;
QueryCli.EnableControls;
missatge('TOTAL '+ FloattostrF( total,ffFixed,12, 2),'SUMA',application,mb_ok +mb_iconInformation);
end;


procedure TFrmVertic.BtnModiClick(Sender: TObject);
begin
FrmMTic:=TFrmMTic.create(self);
           with FrmMTic do
           try
           Edit2.text:=Querycli.Fieldbyname('TPV_Z').asString;
           Edit1.text:=Querycli.Fieldbyname('TPV_DOC').asString;
           showmodal;
           finally
           free;
           end;
OrdenTic;
end;


procedure TFrmVertic.BtnListClick(Sender: TObject);
var
aQRepLtic:TQRepLtic;
begin
 aQRepLtic:=TQRepLtic.Create(Self);
 aQRepltic.PrinterSettings.PrinterIndex:=ImpLis;
 aQRepLtic.reportTitle:=caption;
 aQRepLtic.QRLabel1.caption:=frm_general.Caption;
 aQRepLtic.QRlabel12.Caption:=uppercase(Ms(557));
 aQRepLtic.QRlabel3.Caption:=uppercase(Ms(197));
 aQRepLtic.QRlabel6.Caption:=Ms(583);
 aQRepLtic.QRlabel7.Caption:=Ms(282)+'Tiquets';
 aQRepLtic.QRlabel9.Caption:=uppercase(Ms(353));
 aQRepLtic.Dataset:=QueryCli;
  if Btntot.Hint='A' then
  begin
  aQRepLtic.QRlabel5.Caption:='';
  aQRepLtic.QRExpr3.Expression:='';
  end;
 aQRepLtic.Preview;
 aQRepLtic.free;
 application.ProcessMessages;
end;




procedure TFrmVertic.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Dgeneral.TpvMov.close;
 Action:=Cafree;
end;

end.
