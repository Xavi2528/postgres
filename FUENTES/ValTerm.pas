unit ValTerm;

interface

uses  Windows, SysUtils, Classes, Graphics, Forms, Controls, Grids,
  DBGrids, StdCtrls, Buttons,Printers, ExtCtrls,DBtables;

type
  TFValTerm = class(TForm)
    Btnexecutar: TSpeedButton;
    DBGrid1: TDBGrid;
    Btnsal: TSpeedButton;
    procedure DBGrid1DrawColumnCell(Sender: TObject; const Rect: TRect;
      DataCol: Integer; Column: TColumn; State: TGridDrawState);
    procedure BtnexecutarClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnsalClick(Sender: TObject);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
  private
    { Private declarations }
    procedure Bloquea(tipo:boolean);
  public
    { Public declarations }
    ValOk:Boolean;
	reint,n:integer;
  end;

var
  FValTerm: TFValTerm;

implementation

{$R *.DFM}

uses Idiomas, Utils, DataBases, General;


procedure TFValTerm.DBGrid1DrawColumnCell(Sender: TObject;
  const Rect: TRect; DataCol: Integer; Column: TColumn;
  State: TGridDrawState);
begin
  if (Bases.TERMINAL.fieldbyname('EM_AC').asBoolean) then
  begin
  (Sender as TDBGrid).canvas.font.Color  := clRed;
  (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
  end;
end;


procedure TFValTerm.BtnexecutarClick(Sender: TObject);
begin
Bloquea(True);

frm_general.Term:= bases.TERMINAL.fieldbyname('EM_TER').asstring;
 any_act:=bases.TERMINAL.fieldbyname('em_any').asstring;
 emp_act:=bases.TERMINAL.fieldbyname('em_emp').asstring;

if (bases.TERMINAL.fieldbyname('EM_PAN').asstring<>'') then
begin
hay_ob:=True;
     if (copy(datetostr(date),7,4)<>any_act) then      //el fa treballar a l'any de la data del sistema
       if (FileExists(unitat+'\FACWIN\'+emp_act+'\'+copy(datetostr(date),7,4)+'\ALBMC.db')) then
       begin
       any_Act:=copy(datetostr(date),7,4);
        Bases.TERMINAL.edit;
        bases.TERMINAL.fieldbyname('em_any').asstring:= any_act;
        Bases.TERMINAL.post;
       end
       else
       begin   //no existe el año nuevo
       Missatge(Ms(216)+ ' '+copy(datetostr(date),7,4)+' '+Ms(156), Ms(115), Application, mb_ok+mb_iconHand);
       halt;
        Exit;
       end;
end;

try                  // Crea arxius Temporals de Treball
Bases.TrasApun.close;
Bases.TrasApun.Tablename:=Unitat1+'\Trasapun'+bases.TERMINAL.fieldbyname('EM_TER').asstring+'.db';
     if not FileExists(Bases.TrasApun.Tablename) then
     Bases.CreaStruc(Bases.Trasapun,Bases.TrasApun.Tablename,False,'trasapun');
Bases.Trasapun.open;

  //comproba que aquesta operació la pugui fer  sino a entrat algú pel seu terminal
  Bases.TrasApun.close;
  Bases.TrasApun.EmptyTable;
  Bases.TrasApun.Open;

except
Missatge( Ms(614), Ms(105), Application, mb_ok+mb_iconHand);
halt;
end;

Bases.Albtmp.Tablename:=Unitat1+'\Albtmp'+bases.TERMINAL.fieldbyname('EM_TER').asstring+'.db';
    if not FileExists(Bases.Albtmp.Tablename) then
    Bases.CreaStruc(Bases.ALBTMP,Bases.Albtmp.Tablename,False,'ALBTMP');

Bases.TPVTEMP.Tablename:=Unitat1+'\TPVTEMP'+bases.TERMINAL.fieldbyname('EM_TER').asstring+'.db';
    if not FileExists(Bases.TPVTEMP.Tablename) then
    Bases.CreaStruc(Bases.TPVTEMP,Bases.TPVTEMP.Tablename,False,'TPVTEMP');

Bases.TMPHOR.Tablename:=Unitat1+'\TMPHOR'+bases.TERMINAL.fieldbyname('EM_TER').asstring+'.db';
    if not FileExists(Bases.TMPHOR.Tablename) then
    Bases.CreaStruc(Bases.TMPHOR,Bases.TMPHOR.Tablename,False,'TMPHOR');

Bases.TMPTES.Tablename:=Unitat1+'\TMPTES'+bases.TERMINAL.fieldbyname('EM_TER').asstring+'.db';
    if not FileExists(Bases.TMPTES.Tablename) then
    Bases.CreaStruc(Bases.TMPTES,Bases.TMPTES.Tablename,False,'TMPTES');

Bases.GTIPOIMP.close;
Bases.GTIPOIMP.Tablename:=Unitat1+'\GTIPOIMP'+bases.TERMINAL.fieldbyname('EM_TER').asstring+'.db';
     if not FileExists(Bases.GTIPOIMP.Tablename) then
     Bases.CreaStruc(Bases.GTIPOIMP,Bases.GTIPOIMP.Tablename,False,'GTIPOIMP');

close;
end;




procedure TFValTerm.FormActivate(Sender: TObject);
begin
Bases.TERMINAL.first;
while not (Bases.TERMINAL.eof) and (Bases.TERMINAL.FieldByName('EM_AC').asboolean) do
Bases.TERMINAL.next;
end;


procedure TFValTerm.FormClose(Sender: TObject; var Action: TCloseAction);
begin
if frm_general.Term='' then
action:=CaNone;
end;

procedure TFValTerm.BtnsalClick(Sender: TObject);
begin
halt;
end;



procedure TFValTerm.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ORD(key)=122) then  //TECLA F11
BLOQUEA(False);
end;


procedure TFValTerm.bloquea(tipo:boolean);
begin
try
Bases.TERMINAL.edit;
Bases.TERMINAL.fieldbyname('EM_AC').asBoolean:=tipo;
Bases.TERMINAL.Post;
Dbgrid1.Refresh;
except
end;
end;



end.

