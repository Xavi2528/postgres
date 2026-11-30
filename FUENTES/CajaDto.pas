unit CajaDto;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, utils,Printers,QuickRPT, Variants, DBGrids, buscar1,
  Editdate;

type
  TFrmCajaDto = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    DBGrid2: TDBGrid;
    btnBuscar: Tbuscar1;
    btnOk: TSpeedButton;
    BtnRecu: TSpeedButton;
    Label4: TLabel;
    Label5: TLabel;
    Panel1: TPanel;
    EditDate2: TEditDate;
    EditDate1: TEditDate;
    Label2: TLabel;
    Label1: TLabel;
    Label3: TLabel;
    Edit3: TEdit;
    Label12: TLabel;
    Label13: TLabel;
    Label6: TLabel;
    Panel8: TPanel;
    BtnTecla: TSpeedButton;
    FieldsList: TListBox;
    Label7: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure btnOkClick(Sender: TObject);
    procedure BtnRecuClick(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure EditDate1Enter(Sender: TObject);
    procedure Edit3KeyPress(Sender: TObject; var Key: Char);
    procedure EditDate1Exit(Sender: TObject);
    procedure EditDate2Exit(Sender: TObject);
    procedure BtnTeclaClick(Sender: TObject);
  private
    { Private declarations }
    calculat:boolean;
    procedure inicializa;
  public
    { Public declarations }
 end;

var
     FrmCajaDto: TFrmCajaDto;

implementation

{$R *.DFM}
uses DataBases, idiomas, Ucrear, DmGeneral, DGenCen;


procedure TFrmCajaDto.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
   if (key = #27) then
   begin
      if not (calculat) then
      close
      else
      begin
      panel1.Enabled:=True;
      Editdate1.SetFocus;
      end;
   end;
end;


procedure TFrmCajaDto.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnBuscarClick(Sender);
end;



procedure TFrmCajaDto.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmCajaDto.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmCajaDto.FormCreate(Sender: TObject);
begin
editdate1.Text:=datetostr(date);
editdate2.Text:=datetostr(date);
Label12.Caption := '';
Label13.Caption := '';

label7.Caption:=Ms(625);
 label1.Caption:=Ms(197)+' Inicial';
 label2.Caption:=Ms(197)+' Final';
 label4.Caption:='';
 caption:=Ms(194);

           Bases.Querycli.close;
           Bases.Querycli.SQL.clear;
           Bases.Querycli.sql.add('SELECT G_COD,G_DES FROM T41TIP ORDER BY G_COD');
           Bases.Querycli.Open;
 while not(Bases.Querycli.EOF) do
 begin
 FieldsList.Items.Add(Bases.Querycli.Fields[0].asstring+' - '+Bases.Querycli.fields[1].asstring);
 Bases.Querycli.Next;
 end;

Dgeneral.TIENDA.locate('EM_COD',tie_act,[]);
Label6.caption:=mS(78)+': '+tie_act+' - '+dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;

Panel1.visible:=True;
BtnBuscar.Datasource:= DgeneraC.DataTpvCie;
BtnBuscar.Camps.Add('+0 '+'NUM Z');
BtnBuscar.Camps.Add('+1 '+Ms(197));
BtnBuscar.Camps.Add('+2 '+'HORA');
BtnBuscar.Camps.Add('+6 '+'TIQUET');
BtnBuscar.Camps.Add('+8 '+'TOTAL');
BtnBuscar.Field := DgeneraC.TpvCie.Fields[1];

dbgrid2.Columns[1].title.Caption:=Ms(197);
dbgrid2.Columns[2].title.Caption:=Uppercase(Ms(294));
dbgrid2.Columns[3].title.Caption:=Ms(598);

try
dGeneraC.TpvCie.first;
except
Missatge( Ms(371), Ms(105), Application, mb_ok+mb_iconStop);
close;
end;
end;



procedure TFrmCajaDto.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DGeneraC);
Action:=Cafree;
end;


procedure TFrmCajaDto.btnOkClick(Sender: TObject);
var
I:integer;
euros,total,Totpts:real;
num_alb,numz,total1:string;
finz,trobat:boolean;
begin
      try
      strtodate(EditDate1.Text);
      strtodate(Editdate2.Text);
      strtofloat(Edit3.Text);
      except
      Exit;
      end;
          euros:=0;
          totpts:=0;
        Bases.Querycli.close;
        Bases.Querycli.sql.clear;
        Bases.QueryCLI.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T24CIE.db"');
        Bases.Querycli.sql.add('WHERE (NUM_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.Querycli.sql.add('AND (NUM_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
        Bases.Querycli.sql.add('ORDER BY NUM_Z');
        Bases.Querycli.open;

           if Bases.Querycli.eof then
           begin
           Missatge(Ms(229), Ms(105), Application, mb_ok+mb_iconHand);
           EditDate1.setfocus;
           Exit;
           end;
               finZ:=False;

           Bases.TpvTemp.close;
           Bases.TpvTemp.EmptyTable;
           Bases.TpvTemp.Open;
                while not Bases.QueryCli.Eof do
                begin
                   if (Bases.QueryCli.fieldbyname('TIC_POR').asstring<>'')
                       and (Bases.QueryCli.fieldbyname('TIC_POR').asstring<>'0') then
                   finZ:=True;          {ya se le aplico un %}

                  Bases.TpvTemp.append;
                  Bases.TpvTemp.fieldbyname('TPV_Z').asstring:=Bases.QueryCli.fieldbyname('NUM_Z').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_FEC').asstring:=Bases.QueryCli.fieldbyname('NUM_FEC').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_PRE').asstring:=Bases.QueryCli.fieldbyname('TIC_POR').asstring;;
                      total:=(Bases.QueryCli.fieldbyname('TIC_TOT').asFloat*strtofloat(Edit3.text))/100;
                      euros:=euros+total;
                      totPts:=totPts+Bases.QueryCli.fieldbyname('TIC_TOT').asFloat;
                     total1:=FloattostrF( total,ffFixed,12, 2);
                  Bases.TpvTemp.fieldbyname('TPV_IMP').asstring:=Bases.QueryCli.fieldbyname('TIC_TOT').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_CAN').asstring:=total1;
                  Bases.TpvTemp.post;
                    Bases.QueryCli.Next;
                end;
 if finz then
 Missatge( Ms(624), Ms(105), Application, mb_ok+mb_iconHand);

                panel1.enabled:=False;
 if not calculat then
 begin
  label5.caption:= 'TOTAL '+Ms(159)+' '+FloattostrF(TotPts,ffNumber,12, 2)+'  TOTAL A APLICAR APROX. '+
        FloattostrF(euros,ffNumber,12, 2);
  calculat:=True;
 Exit;
 end;

 if missatge('TOTAL A APLICAR '+FloattostrF(euros,ffNumber,12, 2)+' '+Ms(99),mS(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
 begin
            Bases.TpvTemp.First;
      euros:=0;

      while not Bases.tpvTemp.Eof do
      begin
      total:= Bases.TpvTemp.fieldbyname('TPV_CAN').asfloat; {diners a treure}
      numz:= Bases.TpvTemp.fieldbyname('TPV_Z').asString;
      finZ:=False;

      dGeneraC.TpvCie.Locate('NUM_Z',numz,[]);   //no tocar

            dGeneraC.TpvTic.Locate('TPV_Z',numz,[]);        // Va al último tiquet
          while (dGenerac.TpvTic.fieldbyname('TPV_Z').asstring=numz) and  not (dGenerac.TpvTic.eof) do
         dGeneraC.TpvTic.Next;

         if dGenerac.TpvTic.fieldbyname('TPV_Z').asstring<>numz then
         dGeneraC.TpvTic.Prior;

        while (dGeneraC.TpvTic.fieldbyname('TPV_Z').asstring=numz)
                and  not (dGeneraC.TpvTic.bof) and not (finZ) do
        begin
        trobat:=False;
             for I:=0 to FieldsList.Items.Count-1 do     //hay movimentos cuyos tiquets no debe quitar
             begin
                  if (FieldsList.Selected [I])
                     and (dGeneraC.TpvTic.fieldbyname('TPV_COB').asstring=TRIM(copy(FieldsList.items[I],1,pos('-',FieldsList.items[I])-1))) then
                  trobat:=True;
             end;
              if trobat then
              finZ:=True
              else
                if (dGeneraC.TpvTic.fieldbyname('TPV_TEN').asstring='A')
                   or (dGeneraC.TpvTic.fieldbyname('TPV_TEN').asstring='') then
                begin
                   if total-dGeneraC.TpvTic.fieldbyname('TPV_TOT').asfloat<=0 then
                   finZ:=True
                   else                         { lo realiza }
                   begin
                      if (dGeneraC.TpvCie.fieldbyname('TIC_POR').asFloat=0) then
                      begin
                      dGeneraC.TpvCie.Edit;
                      dGeneraC.TpvCie.fieldbyname('TIC_POR').asFloat:= dGeneraC.TpvCie.fieldbyname('TIC_POR').asFloat+strtofloat(Edit3.Text);
                      dGeneraC.TpvCie.Post;
                      end;

                   num_alb:=dGeneraC.TpvTic.fieldbyname('TPV_DOC').asstring;
                          dGeneraC.TpvTic.Edit;
                          dGeneraC.TpvTic.fieldbyname('TPV_TEN').asstring:='B';
                               total:=total- dGeneraC.TpvTic.fieldbyname('TPV_TOT').asfloat;
                               euros:=euros+dGeneraC.TpvTic.fieldbyname('TPV_TOT').asfloat;
                         dGeneraC.TpvTic.Post;
                            {graba en las líneas}
                         dGeneraC.TpvTicl.Locate('TPV_Z'+';'+'TPV_DOC',vararrayof([numz,num_alb]),[]);

                        while (dGeneraC.TpvTicl.FieldByName('TPV_DOC').AsString = num_alb)
                           and (dGeneraC.TpvTicl.FieldByName('TPV_Z').AsString = numz)
                      	   and not (dGeneraC.TpvTicl.eof) do
                        begin
                        dGeneraC.TpvTicl.edit;
                        dGeneraC.TpvTicl.fieldbyname('TPV_TEN').asString:='B';
                        dGeneraC.TpvTicl.Post;
                        dGeneraC.TpvTicl.Next;
                        end;
                     end;
                 end;
            dGeneraC.TpvTic.Prior;
        end;
      Bases.TpvTemp.Next;
      end;

      try
      total1:=FloattostrF( euros,ffFixed,12, 2);
      except
      end;
 Missatge(Ms(115), Ms(105), Application, mb_ok+mb_iconHand);
end;
 close;
end;



procedure TFrmCajaDto.BtnRecuClick(Sender: TObject);
var
numz,num_alb,num:string;
begin
if missatge('Recuperar el % de '+ Ms(159)+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
  if missatge('Recuperar del '+editdate1.text+' al '+editdate2.text+' '+Ms(99),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
  begin
  Screen.Cursor := crHourGlass;

     { Cab. tiquets}
     Bases.Querycli.close;
     Bases.Querycli.sql.clear;
     Bases.QueryCli.sql.add(' SELECT TPV_FEC,TPV_Z,TPV_DOC FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T21CAB.db"');
     Bases.Querycli.sql.add('WHERE TPV_TEN="B"');
     Bases.Querycli.sql.add('AND (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
     Bases.Querycli.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
     Bases.Querycli.open;
       while not Bases.Querycli.eof do
       begin
       numz:= Bases.Querycli.fieldbyname('TPV_Z').asstring;
       num_alb:= Bases.Querycli.fieldbyname('TPV_DOC').asstring;
       Label4.Caption:='CABECERA Z Num. '+numz+' '+Ms(197)+' '+ Bases.Querycli.fieldbyname('TPV_FEC').asstring +
                  ' Tiquet '+num_alb;
       Repaint;
           dGeneraC.TpvTic.Locate('TPV_Z'+';'+'TPV_DOC',vararrayof([numz,num_alb]),[]);
           dGeneraC.TpvTic.edit;
           dGeneraC.TpvTic.fieldbyname('TPV_TEN').asstring:='A';
           dGeneraC.TpvTic.post;

       Bases.Querycli.next;
       end;

     { Lineas Tiquets }
     Bases.Querycli.close;
     Bases.Querycli.sql.clear;
     Bases.QueryCli.sql.add('SELECT TPV_FEC,TPV_Z,TPV_DOC,TPV_NUM FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T21LIN.db"');
     Bases.Querycli.sql.add('WHERE TPV_TEN="B"');
     Bases.Querycli.sql.add('AND (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
     Bases.Querycli.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');

         Bases.Querycli.open;
      while not Bases.Querycli.eof do
      begin
       numz:= Bases.Querycli.fieldbyname('TPV_Z').asstring;
       num_alb:= Bases.Querycli.fieldbyname('TPV_DOC').asstring;
       num:=Bases.Querycli.fieldbyname('TPV_NUM').asstring;
       label4.Caption:='LINEAS Z Num. '+numz+' '+Ms(197)+' '+Bases.Querycli.fieldbyname('TPV_FEC').asstring+
                  ' Tiquet '+num_alb;
       Repaint;
           dGeneraC.TpvTicl.Locate('TPV_Z'+';'+'TPV_DOC'+';'+'TPV_NUM',vararrayof([numz,num_alb,num]),[]);
           dGeneraC.TpvTicl.edit;
           dGeneraC.TpvTicl.fieldbyname('TPV_TEN').asstring:='A';
           dGeneraC.TpvTicl.post;
       Bases.Querycli.next;
      end;

  label4.Caption:='% a 0';
  Repaint;
     Bases.Querycli.close;
     Bases.Querycli.sql.clear;
     Bases.QueryCLI.sql.add('UPDATE '+ '"'+unitat+'\FACWIN\'+emp_act+'\central\'+tie_act+'\'+any_Act+'\T24CIE.db"');
     Bases.Querycli.sql.add('SET TIC_POR=""');
     Bases.Querycli.sql.add('WHERE (NUM_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
     Bases.Querycli.sql.add('AND (NUM_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
     Bases.Querycli.ExecSQL;

  Screen.Cursor := crDefault;
  label4.Caption:='';
  repaint;
  Missatge( Ms(115), Ms(105), Application, mb_ok+mb_iconHand);
  end;
close;
end;



procedure TFrmCajaDto.btnBuscarClick(Sender: TObject);
begin
 btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmCajaDto.EditDate1Enter(Sender: TObject);
begin
inicializa;
end;


procedure TFrmCajaDto.inicializa;
begin
Bases.TpvTemp.close;
Bases.TpvTemp.EmptyTable;
Bases.TpvTemp.Open;
calculat:=False;
label5.caption:='';
end;


procedure TFrmCajaDto.Edit3KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmCajaDto.EditDate1Exit(Sender: TObject);
begin
 label12.caption:=Ms(24+DayofWeek(strTodate(editDate1.text)));
end;


procedure TFrmCajaDto.EditDate2Exit(Sender: TObject);
begin
 label13.caption:=Ms(24+DayofWeek(strTodate(editDate2.text)));
end;


procedure TFrmCajaDto.BtnTeclaClick(Sender: TObject);
var
I:integer;
begin
     for I:=0 to FieldsList.Items.Count -1 do
     begin
        if FieldsList.Selected [I] then
	FieldsList.Selected [I]:=not FieldsList.Selected [I]
     end;
end;


end.
