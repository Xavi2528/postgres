unit ConfTar;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, buscar1, Dbnum,Variants, Editdate;

type
  TFrmConfTar = class(TForm)
    Panel1: TPanel;
    BtnSAlir: TSpeedButton;
    Panel2: TPanel;
    Panel3: TPanel;
    EditDate2: TEditDate;
    Panel4: TPanel;
    BtnFec1: TSpeedButton;
    BtnFec2: TSpeedButton;
    BtnFec4: TSpeedButton;
    BtnFec3: TSpeedButton;
    BtnFec5: TSpeedButton;
    BtnFec6: TSpeedButton;
    BtnFec7: TSpeedButton;
    BtnFec8: TSpeedButton;
    btnOk: TSpeedButton;
    Label2: TLabel;
    BtnTar: TSpeedButton;
    BtnAnular: TSpeedButton;

    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure CombogrupKeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnSAlirClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure BtnTarClick(Sender: TObject);
    procedure EditDate2KeyPress(Sender: TObject; var Key: Char);
    procedure BtnAnularClick(Sender: TObject);

  private
    { Private declarations }
    Taula: TTable;
     total:integer;
     l:string;
    procedure VerTarifa;
    procedure Grabar;
   public
    { Public declarations }
 end;

var
   FrmConfTar: TFrmConfTar;

implementation

{$R *.DFM}
uses DataBases, Idiomas, DmGeneral;



procedure TFrmConfTar.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;



procedure TFrmConfTar.CombogrupKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;


procedure TFrmConfTar.FormCreate(Sender: TObject);
begin
caption:=Ms(615);
label2.Caption:=Ms(615);

Taula:=dGeneral.ARTCONF;
    if Taula.fieldbyname('ART_FEC1').AsString='' then  //no hi ha res
    begin
    Taula.edit;
    Taula.fieldbyname('ART_FEC1').AsString:='01/01/'+any_act;
    Taula.post;
    end;
VerTarifa;    
end;



procedure TFrmConfTar.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[]);
Action:=cafree;
end;


procedure TFrmConfTar.BtnSAlirClick(Sender: TObject);
begin
close;
end;

procedure TFrmConfTar.VerTarifa;
var
n:integer;
NomSpeed:TspeedButton;
begin
total:=0;

    for n:=1 to 8 do
    begin
    	NomSpeed := (FindComponent('BtnFec'+inttostr(n)) as TSpeedButton);
        NomSpeed.visible:=False;
        NomSpeed.font.color:=ClGreen;
	 if (Taula.fieldbyname('ART_FEC'+Inttostr(n)).asString<>'') then
         begin
		 NomSpeed.visible:=true;
          INC(total);
		 NomSpeed.caption:='Del '+Taula.fieldbyname('ART_FEC'+Inttostr(n)).asString+#13+'  al '+
                 Taula.fieldbyname('ART_FEC'+Inttostr(n)+'f').asString;
         NomSpeed.Tag:=n;
             	 if (Taula.fieldbyname('ART_FEC'+Inttostr(n)+'f').asString<>'') then
                 NomSpeed.font.color:=ClRed;
         end;
    end;
end;


procedure TFrmConfTar.btnOkClick(Sender: TObject);
begin
if editdate2.text='' then
Exit;
l:= inttostr((total+1));

if missatge(label2.Caption+' '+Ms(322),Ms(105),application,mb_yesno +mb_iconQuestion+mb_defbutton2)=6 then
Grabar;
       panel3.Visible:=False;
       VerTarifa;
end;



procedure TFrmConfTar.Grabar;
begin
if l='9' then         //Màxim 8 tarifes
begin
missatge('Máximo 8',Ms(105),application,mb_ok+mb_iconinformation);
Exit;
end;

if strtodate(editdate2.text)<=strtodate(Taula.fieldbyname('ART_FEC'+inttostr(strtoint(l)-1)).asstring) then
Begin
missatge(Ms(204),Ms(105),application,mb_ok+mb_iconinformation);
Exit;
end;

Taula.Edit;
Taula.fieldbyname('ART_FEC'+inttostr(strtoint(l)-1)+'f').asDateTime:=strtodate(editdate2.text)-1;
Taula.fieldbyname('ART_FEC'+l).asString:=editdate2.text;
Taula.post;
            if (strtoint(l)>1) then
            begin
            dgeneral.ARTPREU.first;
                  while not (dgeneral.ARTPREU.eof) do
        	  begin
                  dgeneral.ARTPREU.edit;
                  dgeneral.ARTPREU.fieldbyname('PV'+l).asstring:=dgeneral.ARTPREU.fieldbyname('PV'+inttostr(strtoint(l)-1)).asstring;
                  dgeneral.ARTPREU.fieldbyname('PV'+l+'s').asstring:=dgeneral.ARTPREU.fieldbyname('PV'+inttostr(strtoint(l)-1)+'s').asstring;
                  dgeneral.ARTPREU.fieldbyname('DTO'+l).asstring:=dgeneral.ARTPREU.fieldbyname('DTO'+inttostr(strtoint(l)-1)).asstring;
                  dgeneral.ARTPREU.post;
                  dgeneral.ARTPREU.next;
                  end;
           end;
   missatge(Ms(115),Ms(105),application,mb_ok+mb_iconinformation);
end;



procedure TFrmConfTar.BtnTarClick(Sender: TObject);
begin
if Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,inttostr(strtoint(any_act)+1)]),[]) then 
begin
missatge(Ms(216)+' '+inttostr(strtoint(any_act)+1)+' '+Ms(331),Ms(105),application,mb_ok+mb_iconStop);
exit;
end;
Panel3.Visible:=True;
Editdate2.setfocus;
end;



procedure TFrmConfTar.EditDate2KeyPress(Sender: TObject; var Key: Char);
begin
  if key=#13 then
  btnok.Click;
end;


procedure TFrmConfTar.BtnAnularClick(Sender: TObject);
var
total,n:integer;
begin
if Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,inttostr(strtoint(any_act)+1)]),[]) then 
begin
missatge(Ms(216)+' '+inttostr(strtoint(any_act)+1)+' '+Ms(331),Ms(105),application,mb_ok+mb_iconStop);
exit;
end;

missatge(Ms(100),Ms(177)+'Tarifa ?',application,mb_ok+mb_iconinformation);

if missatge(Ms(177)+'Tarifa ?',Ms(105),application,mb_yesno +mb_iconQuestion+mb_defbutton2)=6 then
begin
  total:=0;
          for n:=1 to 8 do
          begin
     	    if (Taula.fieldbyname('ART_FEC'+Inttostr(n)).asString<>'') then
            INC(total);
          end;

if total=1 then    //No es pot borrar el primer
Exit;

Taula.Edit;
Taula.fieldbyname('ART_FEC'+inttostr(total)).asString:='';

           if Taula.fieldbyname('ART_FEC'+inttostr(total)+'f').asString='' then
           Taula.fieldbyname('ART_FEC'+inttostr(total-1)+'f').asstring:=''
           else
           Taula.fieldbyname('ART_FEC'+Inttostr(total)+'f').asstring:='';
Taula.post;
            Bases.Query3.close;
            Bases.Query3.sql.clear;
            Bases.Query3.sql.add('UPDATE '+'"'+unitat+'\FACWIN\'+emp_act+'\'+any_Act+'\ARTPREU.DB"');
            Bases.Query3.sql.add('SET PV'+inttostr(total)+'=""');
            Bases.Query3.sql.add(',PV'+inttostr(total)+'s=""');
            Bases.Query3.sql.add(',DTO'+inttostr(total)+'=""');
            Bases.Query3.ExecSql;

missatge(Ms(115),Ms(177)+'Tarifa',application,mb_ok+mb_iconinformation);
end;
    VerTarifa;
end;



end.

