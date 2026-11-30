unit BorraZ;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, utils,Printers,QuickRPT, buscar1, DBGrids, variants, Editdate;

type
  TFrmBorra = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    EditDate1: TEditDate;
    Label3: TLabel;
    Label1: TLabel;
    EditDate2: TEditDate;
    btnOk: TSpeedButton;
    btnBuscar: Tbuscar1;
    Label40: TLabel;
    Labeld2: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure btnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure btnOkClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure Grabalin;
  private
    { Private declarations }
    tipo:integer;
  public
    { Public declarations }
 end;

var
     FrmBorra: TFrmBorra;

implementation

{$R *.DFM}
uses idiomas, General, DmGeneral, DataBases, DGenCen, Ucrear,Repz;



procedure TFrmBorra.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
    if (key = #27) then
    close;
end;


procedure TFrmBorra.btnSalirClick(Sender: TObject);
begin
 close;
end;


procedure TFrmBorra.FormCreate(Sender: TObject);
begin
editdate1.Text:=datetostr(date);
editdate2.Text:=datetostr(date);

label1.caption:=Ms(197)+' Final';
label3.caption:=Ms(197)+' Inicial';
label40.caption:='';

BtnBuscar.Datasource:= DgeneraC.DataTpvCie;
BtnBuscar.Camps.Add('+1 '+Ms(197));
BtnBuscar.Camps.Add('+0 '+'NUM Z');
BtnBuscar.Camps.Add('+2 '+'HORA');
BtnBuscar.Camps.Add('+6 '+'TIQUET');
BtnBuscar.Camps.Add('+8 '+'TOTAL');
BtnBuscar.Field := DgeneraC.TpvCie.Fields[1];
end;



procedure TFrmBorra.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DGeneraC);
Action:=Cafree;
end;



procedure TFrmBorra.btnOkClick(Sender: TObject);
var
numz:string;
aQRepZ:TQRepZ;
total:real;
begin
Bases.Querycli.close;
Bases.Querycli.sql.clear;

if missatge(caption+ ' '+mS(322),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
begin
     case tipo of
        1:            //tiquets
        begin
        Bases.Querycli.sql.add('SELECT NUM_Z,NUM_FEC FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T24CIE.db"');
        Bases.Querycli.sql.add('WHERE (NUM_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.Querycli.sql.add('AND (NUM_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
        Bases.Querycli.sql.add('ORDER BY NUM_Z');
        Bases.Querycli.Open;
        if Bases.Querycli.eof then
        begin
        missatge( Ms(229), Ms(105),application,mb_ok +mb_iconinformation);
        exit;
        end;
            while not Bases.Querycli.eof do
            begin
            numz:= Bases.Querycli.fieldbyname('NUM_Z').asstring;
            Label40.Caption:='Z Num. '+numz+' '+Ms(197)+' '+ Bases.Querycli.fieldbyname('NUM_FEC').asstring;
            Repaint;

                Bases.Query3.close;
                Bases.Query3.sql.clear;
                Bases.Query3.sql.add('DELETE FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T21CAB.db"');
                Bases.Query3.Sql.Add('where (TPV_Z='+numz+')');
                Bases.Query3.ExecSql;

                Bases.Query3.close;
                Bases.Query3.sql.clear;
                Bases.Query3.sql.add('DELETE FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T21LIN.db"');
                Bases.Query3.Sql.Add('where (TPV_Z='+numz+')');
                Bases.Query3.ExecSql;

              Bases.Query3.close;
              Bases.Query3.sql.clear;
              Bases.Query3.sql.add('DELETE FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T24CIE.db"');
              Bases.Query3.Sql.Add('where (NUM_Z='+numz+')');
              Bases.Query3.ExecSql;

              Bases.Querycli.next;
              end;
        end;

        2:              {Moviments}
        begin
        Bases.Querycli.sql.add('DELETE FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T42MOV.db"');
        Bases.Querycli.sql.add('WHERE (G_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.Querycli.sql.add('AND (G_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
        Bases.Querycli.ExecSql;
       end;

       4:              {Pedido}
        begin
        Bases.Querycli.sql.add('DELETE FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T72PED.db"');
        Bases.Querycli.sql.add('WHERE (LIN_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.Querycli.sql.add('AND (LIN_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
        Bases.Querycli.ExecSql;
       end;

        3:                        {Encarrecs}
        begin
        Bases.Querycli.sql.add('DELETE FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T71ENC.db"');
        Bases.Querycli.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.Querycli.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
        Bases.Querycli.ExecSql;

        Bases.QueryCli.close;
        Bases.QueryCli.sql.clear;
        Bases.Querycli.sql.add('DELETE FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T71ENCL.db"');
        Bases.Querycli.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.Querycli.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
        Bases.Querycli.ExecSql;
        end;


        5:                        {albarans/dev.}
        begin
        Bases.Querycli.sql.add('DELETE FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T73ALB.db"');
        Bases.QueryCli.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.QueryCli.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
        Bases.Querycli.ExecSql;

        Bases.QueryCli.close;
        Bases.QueryCli.sql.clear;
        Bases.Querycli.sql.add('DELETE FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T73ALBL.db"');
        Bases.QueryCli.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.QueryCli.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
        Bases.Querycli.ExecSql;
        end;

        6:              // Mensajes
        begin
        Bases.Querycli.sql.add('DELETE FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T90MENL.db"');
        Bases.Querycli.sql.add('WHERE (G_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.Querycli.sql.add('AND (G_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
        Bases.Querycli.ExecSql;
        end;

        7:            //Revisar Z   COMPROBA CABÇALERA
        begin
        Bases.Querycli.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T21CAB.db"');
        Bases.Querycli.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.Querycli.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
        Bases.Querycli.sql.add('ORDER BY TPV_Z,TPV_DOC');
        Bases.Querycli.Open;

        Bases.TpvTemp.close;
        Bases.TpvTemp.EmptyTable;
        Bases.TpvTemp.Open;

           while not Bases.Querycli.eof do
           begin
            total:=0;
            numz:= Bases.Querycli.fieldbyname('TPV_Z').asstring;
            Label40.Caption:='Z Num. '+numz+'   '+Bases.Querycli.fieldbyname('TPV_FEC').asstring;
            Repaint;
               if not dGeneraC.TPVTICL.locate('TPV_Z'+';'+'TPV_DOC',vararrayof([numZ,Bases.Querycli.fieldbyname('TPV_DOC').asString]),[]) then
               Grabalin
               else
               begin
                 while not (dGeneraC.TPVTICL.eof) and (dGeneraC.TPVTICL.FieldByName('TPV_Z').asstring=numz)
                    and (dGeneraC.TPVTICL.FieldByName('TPV_DOC').asstring=Bases.Querycli.fieldbyname('TPV_DOC').asstring) do
                 begin
                    total:=total+ dGeneraC.TPVTICL.FieldByName('TPV_IMP').asFloat;
                 dGeneraC.TPVTICL.next;
                 end;
                   if floattostrF((total),ffFixed,12,2)<> floattostrF((Bases.Querycli.fieldbyname('TPV_TOT').asfloat),ffFixed,12,2) then
                   Grabalin;
               end;
           Bases.Querycli.next;
           end;
                    //COMPROBA LINEES
        Bases.Querycli.close;
        Bases.Querycli.sql.clear;
        Bases.Querycli.sql.add('SELECT TPV_Z,TPV_DOC,TPV_FEC FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T21LIN.db"');
        Bases.Querycli.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.Querycli.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
        Bases.Querycli.sql.add('ORDER BY TPV_Z,TPV_DOC');
        Bases.Querycli.Open;
           while not Bases.Querycli.eof do
           begin
            numz:= Bases.Querycli.fieldbyname('TPV_Z').asstring;
            Label40.Caption:='Z Num. '+numz+'   '+Bases.Querycli.fieldbyname('TPV_FEC').asstring;
            Repaint;
               if not dGeneraC.TPVTIC.locate('TPV_Z'+';'+'TPV_DOC',vararrayof([numZ,Bases.Querycli.fieldbyname('TPV_DOC').asString]),[]) then
               Grabalin;
           Bases.Querycli.next;
           end;
                        Bases.TpvTemp.First;
         if not Bases.TpvTemp.eof then
         begin
         aQRepZ:=TQRepZ.Create(nil);
         aQRepZ.PrinterSettings.PrinterIndex:=ImpLis;
         aQRepZ.Dataset:=Bases.TPVTEMP;
         aQRepZ.ReportTitle:=caption;
          aQrepZ.QRGroup2.Enabled:=False;
         aQrepZ.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                 ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;
         aQrepZ.QRLabel4.caption:=ms(197);
         aQrepZ.QRLabel7.caption:='Revisar Z '+Ms(78)+' '+tie_Act;
         aQrepZ.QRLabel3.caption:='';
         aQrepZ.QRBand5.Enabled:=False;
         aQrepZ.Preview;                //per Pantalla
         aQrepZ.free;
         application.ProcessMessages;
         end;
        end;

   end;
    Missatge(Ms(115), Ms(105), Application, mb_ok+mb_iconExclamation);
    close;
end;
end;


procedure TFrmBorra.Grabalin;
begin
Bases.TpvTemp.append;
Bases.TpvTemp.fieldbyname('TPV_FEC').asstring:=Bases.Querycli.fieldbyname('TPV_FEC').asString;
Bases.TpvTemp.fieldbyname('TPV_DOC').asstring:=Bases.Querycli.fieldbyname('TPV_DOC').asString;
Bases.TpvTemp.fieldbyname('TPV_Z').asstring:=Bases.Querycli.fieldbyname('TPV_Z').asString;
Bases.TpvTemp.Post;
end;


procedure TFrmBorra.FormActivate(Sender: TObject);
begin
tipo:=frm_general.central;
      case tipo of
         1: caption:=Ms(177)+'Z Tiquets';
	 2: caption:=Ms(177)+Ms(516);  {Mov.}
         3: caption:=Ms(177)+Ms(587);
         4: caption:=Ms(177)+Ms(319);   //pedido
         5: caption:=Ms(177)+Ms(460)+'/Dev.'; //albarà
         6: caption:=Ms(177)+Ms(549);   //Mensajes
         7: Editdate1.Text:= '01/01/'+any_Act;
      end;
Dgeneral.TIENDA.locate('EM_COD',tie_act,[]);
labeld2.Caption:=caption+#13+mS(78)+' '+tie_act+' - '+Dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
end;

end.
