unit Tesoreria;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,   ComCtrls, Grids,
  utils,Printers,QuickRPT, buscar1, DBGrids, variants, Editdate;

type
  TFrmLTes = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPantalla: TSpeedButton;
    Animate1: TAnimate;
    Panel7: TPanel;
    BoxSerie: TCheckBox;
    DBserie: TComboBox;
    Panel4: TPanel;
    EditDate2: TEditDate;
    EditDate1: TEditDate;
    Label2: TLabel;
    Label4: TLabel;
    Label13: TLabel;
    Label12: TLabel;
    Panel5: TPanel;
    DBGrid1: TDBGrid;
    CheckPlan: TCheckBox;
    Panel1: TPanel;
    Label3: TLabel;
    Label1: TLabel;
    Edit2: TEdit;
    Edit1: TEdit;
    BtnTecla: TSpeedButton;
    btnBuscar: Tbuscar1;
    btnOk: TSpeedButton;
    Label5: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure btnPantallaClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DBserieKeyPress(Sender: TObject; var Key: Char);
    procedure EditDate2Exit(Sender: TObject);
    procedure EditDate1Exit(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure BtnTeclaClick(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
  private
    { Private declarations }
    tipo:integer;
    marca:String;
    	procedure ExecQuery(imp:bool);
  public
    { Public declarations }
 end;

var
     FrmLTes: TFrmLTes;

implementation

{$R *.DFM}
uses idiomas, RepTes, ImpTic, DataBases, DmGeneral, Ucrear,
  DGenCen, General;



procedure TFrmLTes.ExecQuery(imp:bool);
var
aQRepTes:TQRepTes;
i:Integer;
emp1:String;
hay_dato:boolean;
begin
if dgeneral.TIENDA.RecordCount=0 then
Exit;

hay_dato:=False;
 dgeneral.TIENDA.First;
       while not (dgeneral.TIENDA.eof) do   {hay sel}
       begin
         if dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI'  then
         hay_dato:=True;
       dgeneral.TIENDA.next;
       end;

          if not hay_dato then
          begin
          dgeneral.TIENDA.first;
          dgeneral.TIENDA.edit;
          dgeneral.TIENDA.fieldbyname('EM_SEL').asString:='SI';
          dgeneral.TIENDA.post;
          end;

if tipo=2 then          { Imprimir tiquet }
begin
    FrmVertic:=TFrmVertic.create(self);
	with FrmVertic do
       	try
        Btntot.Visible:=True;
             if not (BoxSerie.Checked) then
             Btntot.hint:=Dbserie.Text;
        num_zt:=Edit1.Text;
        num_zf:=Edit2.Text;
        fec_zt:=EditDate1.Text;
        fec_zf:=EditDate2.Text;
        showmodal;
       	finally
        free;
        end;
Exit;
end;
             // Informe Tesorería
Bases.TMPTES.close;
Bases.TMPTES.EmptyTable;
Bases.TMPTES.Open;
Animate1.Active:=True;

     dgeneral.TIENDA.first;
while not (dgeneral.TIENDA.eof) do   {hay sel}
begin
   if dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI'  then
   begin
   emp1:=dgeneral.TIENDA.fieldbyname('EM_COD').asString;

          Bases.Query3.close;
          Bases.Query3.sql.clear;
          Bases.Query3.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T24CIE.db"');
          Bases.Query3.sql.add('WHERE (NUM_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
          Bases.Query3.sql.add('AND (NUM_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
          Bases.Query3.SQL.Add('Order by NUM_Z');
          Bases.Query3.open;
        while not Bases.Query3.Eof do
        begin
        Bases.TMPTES.append;
              for i:=0 to Bases.Query3.FieldCount-1 do
              Bases.TMPTES.fieldbyname(Bases.Query3.fields[i].fieldname).asstring:=Bases.Query3.fields[i].asstring;
        Bases.TMPTES.fieldbyname('NUM_PEND').asString:= emp1;
        Bases.TMPTES.Post;
        Bases.Query3.next;
        end;
  end;
dgeneral.TIENDA.next;
end;
        Bases.Query3.close;
        Bases.Query3.sql.clear;
        Bases.Query3.sql.add('select * FROM "'+Bases.TMPTES.Tablename+'"'+' Order by NUM_PEND,NUM_Z');
        Bases.Query3.open;
Animate1.Active:=False;

  if  Bases.Query3.eof then      //no tocar peta
  begin
  Missatge(Ms(229), Ms(105), Application, mb_ok+mb_iconHand);
  Exit;
  end;
        aQRepTes:=TQRepTes.Create(nil);
        aQRepTes.PrinterSettings.PrinterIndex:=ImpLis;
        aQRepTes.ReportTitle:=caption;
        aQRepTes.QRLabel10.caption:=uppercase(Ms(569));
        aQRepTes.QRLabel15.caption:=uppercase(Ms(557)+':');
        aQRepTes.QRLabel3.caption:=uppercase(Ms(294));
        aQRepTes.QRLabel4.caption:=Ms(526);
        aQRepTes.QRLabel7.caption:=uppercase(Ms(365));
        aQRepTes.QRLabel19.caption:=Ms(575);
        aQRepTes.QRLabel9.caption:=uppercase(Ms(353));
        aQRepTes.QRLabel22.caption:=Uppercase(Ms(353));
        aQRepTes.QRBand1.HasChild:=CheckPlan.Checked;
                    if imp then
                    begin
                    aQRepTes.Print;
                    aQRepTes.free;
                    end
                    else
                    begin
                    aQRepTes.Preview; //per Pantalla
		    aQRepTes.free;
	            application.ProcessMessages;
                    end;
end;



procedure TFrmLTes.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
    if (key = #27) then
    close;
end;


procedure TFrmLTes.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ORD(key)=113) and (tipo=2) then
 btnBuscarClick(Sender);

if (key=116) and (tipo=2) then        //F5
 begin
 panel7.visible:=not(panel7.visible);
     if Panel7.visible then
     BoxSerie.setfocus;
 end;
end;


procedure TFrmLTes.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmLTes.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmLTes.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmLTes.btnPantallaClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmLTes.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do        //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

dbgrid1.Columns[1].title.Caption:=uppercase(MS(78));

editdate1.Text:=datetostr(date);
editdate2.Text:=datetostr(date);
label2.caption:=Ms(197)+' Inicial';
label4.caption:=Ms(197)+' Final';
Label12.Caption := '';
Label13.Caption := '';
CheckPlan.caption:=Ms(581);
Label5.Caption := '';

tipo:=frm_general.central;
case tipo of

1: begin         // Informe Tesorería
caption:=Ms(569);
panel7.visible:=False;
end;

2: begin                  // Imprimir Tiquets
Dgeneral.TIENDA.locate('EM_COD',tie_act,[]);
caption:='Imprimir Tiquets - '+mS(78)+' '+tie_act+' '+dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;

Panel1.visible:=True;
BtnBuscar.Datasource:= DgeneraC.DataTpvCie;
BtnBuscar.Camps.Add('+0 '+'NUM Z');
BtnBuscar.Camps.Add('+1 '+Ms(197));
BtnBuscar.Camps.Add('+2 '+'HORA');
BtnBuscar.Camps.Add('+6 '+'TIQUET');
BtnBuscar.Camps.Add('+8 '+'TOTAL');
BtnBuscar.Field := DgeneraC.TpvCie.Fields[1];

Btntecla.Visible:=False;
btnImp.visible:=False;
panel5.Visible:=False;
panel1.Visible:=True;
end;

3: begin                 // Revisar g.caja
caption:='Revisar '+Ms(316);
panel7.visible:=False;
CheckPlan.Visible:=False;
BtnImp.Visible:=False;
BtnPantalla.Visible:=False;
Btnok.visible:=True;
end;


end;


end;


procedure TFrmLTes.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
if (tipo=2) then
CierraData(DGeneraC);
Action:=Cafree;
end;


procedure TFrmLTes.DBserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmLTes.EditDate2Exit(Sender: TObject);
begin
label13.caption:=Ms(24+DayofWeek(strTodate(editDate2.text)));
end;


procedure TFrmLTes.EditDate1Exit(Sender: TObject);
begin
label12.caption:=Ms(24+DayofWeek(strTodate(editDate1.text)));
end;


procedure TFrmLTes.DBGrid1DblClick(Sender: TObject);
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



procedure TFrmLTes.BtnTeclaClick(Sender: TObject);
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


procedure TFrmLTes.btnBuscarClick(Sender: TObject);
begin
btnbuscar.SearchBtnClick(Self);
end;



procedure TFrmLTes.btnOkClick(Sender: TObject);
var
caixa,num_alb,num_z,emp1,art_alb:string;
begin
if missatge(caption+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
Exit;
          dgeneral.TIENDA.First;
    while not (dgeneral.TIENDA.eof) do   {hay sel}
    begin
    emp1:=dgeneral.TIENDA.fieldbyname('EM_COD').asString;

      if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI')
           and (FileExists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db')) then
      begin
      Bases.Querycli.close;
      Bases.Querycli.sql.clear;
      Bases.QueryCli.sql.add('SELECT TPV_Z,TPV_DOC,TPV_FEC FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db"');
      Bases.QueryCli.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
      Bases.Querycli.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
      Bases.Querycli.SQL.Add('Order by TPV_Z');
      Bases.Querycli.Open;
               if Bases.Querycli.Eof then
               begin
               Missatge(Ms(229), Ms(105), Application, mb_ok+mb_iconHand);
               Exit;
               end;

      if CreaPathTienda(emp1) then
      begin
       while not (Bases.Querycli.eof) do
       begin
        num_alb:=Bases.Querycli.fieldbyname('TPV_DOC').asString;
        num_z:= Bases.Querycli.fieldbyname('TPV_Z').asString;
           Label5.Caption:=Ms(197)+' '+ Bases.Querycli.fieldbyname('TPV_FEC').asString+' Num.Z '+num_z+' TIQUET '+num_alb;
           Repaint;
        dgenerac.TPVTICL.Locate('TPV_Z'+';'+'TPV_DOC',vararrayof([num_z,num_alb ]),[]);

           while (dgeneraC.TPVTICL.fieldbyname('TPV_Z').asstring=num_z) and
                 (dgeneraC.TPVTICL.fieldbyname('TPV_DOC').asstring=num_alb)
                  and not (dgeneraC.TPVTICL.eof) do
           begin
           art_alb:= dgeneraC.TPVTICL.fieldbyname('TPV_ART').asstring;
              if art_alb<>'' then
              begin
                    if not dgeneral.ARTICULO.locate('ART_COD',art_alb, []) then
                    begin
                    Missatge(art_alb+' '+dgeneraC.TPVTICL.fieldbyname('TPV_DES').asstring+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
                    Exit;
                    end;
                        caixa:= dgeneral.ARTICULO.fieldbyname('ART_TPV').asString;
                  if (caixa='') or not (dgeneral.GCAJA.locate('G_COD',caixa,[])) then
                  begin
                  Missatge(Ms(94)+' '+art_alb+' '+Ms(316)+' '+caixa+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconHand);
                  Exit;
                  end;            { graba el grup de caixa }
              dgenerac.TPVTICL.edit;
              dgenerac.TPVTICL.fieldbyname('TPV_GCAI').asstring:= dgeneral.ARTICULO.fieldbyname('ART_TPV').asString;
              dgenerac.TPVTICL.post;
              end;
                dgenerac.TPVTICL.next;
           end;
         Bases.Querycli.next;
     end;
        CierraData(DGeneraC);
     end;
     end;
    dgeneral.TIENDA.next;
end;
   Missatge(Ms(115), Ms(105), Application, mb_ok+mb_iconHand);
end;



end.
