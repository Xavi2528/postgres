unit AccpOb;

interface


uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Db, DBTables, Variants, ImgList;


type
  TFrmAppcc = class(TForm)
    Panel2: TPanel;
    gen1: TSpeedButton;
    gen2: TSpeedButton;
    gen3: TSpeedButton;
    gen4: TSpeedButton;
    gen7: TSpeedButton;
    gen5: TSpeedButton;
    gen6: TSpeedButton;
    gen8: TSpeedButton;
    gen9: TSpeedButton;
    gen10: TSpeedButton;
    gen11: TSpeedButton;
    btnMen: TSpeedButton;
    BtnMas: TSpeedButton;
    BtnCancel: TSpeedButton;
    Label11: TLabel;
    gen12: TSpeedButton;
    gen14: TSpeedButton;
    gen13: TSpeedButton;
    gen15: TSpeedButton;
    gen20: TSpeedButton;
    gen19: TSpeedButton;
    gen18: TSpeedButton;
    gen17: TSpeedButton;
    gen16: TSpeedButton;
    gen21: TSpeedButton;
    gen22: TSpeedButton;
    gen23: TSpeedButton;
    gen24: TSpeedButton;
    gen28: TSpeedButton;
    gen27: TSpeedButton;
    gen26: TSpeedButton;
    gen25: TSpeedButton;
    gen31: TSpeedButton;
    gen30: TSpeedButton;
    gen29: TSpeedButton;
    Query1: TQuery;
    DataSource1: TDataSource;
    Panel1: TPanel;
    gen32: TSpeedButton;
    Panel3: TPanel;
    Panel4: TPanel;
    Panel5: TPanel;
    BtnTot: TSpeedButton;
    procedure gen1Click(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnMasClick(Sender: TObject);
    procedure btnMenClick(Sender: TObject);
    procedure Panel5Click(Sender: TObject);
    procedure BtnTotClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
  private
    { Private declarations }
     EMP1,orden:string;
     Taula:Ttable;
    procedure RellenaText(inicio:String);
    procedure CreaLinApc;
    procedure CreaQuery;
  public
    { Public declarations }
  end;

var
  FrmAppcc: TFrmAppcc;

implementation

uses Idiomas,Utils,Databases, DGenCen, Ucrear, General, DmGeneral, AccpOb1;

{$R *.DFM}


procedure TFrmAppcc.gen1Click(Sender: TObject);
begin

FrmApcOb1:=TFrmApcOb1 .create(self);              //Manteniment
FrmApcOb1.labelm.caption:=(Sender as TSpeedButton).Hint;
        with FrmApcOb1  do
       	try
        showmodal;
       	finally
        free;
        end;
CreaQuery;
end;



procedure TFrmAppcc.FormActivate(Sender: TObject);
begin
CreaQuery;
end;


procedure TFrmAppcc.CreaQuery;
var
vacio,mt,sn:string;
begin
mt:='M';
sn:='C';   //si no es fa quedarà com a C = caducat
vacio:='S';

if time>=strtotime('15:00:00') then   //les 3 de la tarda
mt:='T';

Query1.close;
Query1.sql.clear;
Query1.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T61APC3.db"');
Query1.sql.add('WHERE G_SN ='+'"'+sn+'"');

sn:='S';        //ho ensenya tot el dia  +   damati o tarda
Query1.sql.add('AND (G_MT in('+'"'+mt+'"'+','+'"'+vacio+'"'+'))');

if orden<>'' then
begin
if orden<>'-1' then
Query1.sql.add('AND G_EST ='+'"'+orden+'"');
end
else
begin
Query1.sql.add('AND G_EST <>'+'"'+'3'+'"');
Query1.sql.add('AND G_EST <>'+'"'+'4'+'"');
end;

Query1.sql.add('AND (G_FECF>= "'+FormatDateTime('mm/dd/yyyy',date)+'")');
Query1.sql.add('ORDER BY G_Z,G_EST,G_FECF');
Query1.open;

RellenaText('');
end;



procedure TFrmAppcc.RellenaText(inicio:String);
var
boto:TspeedButton;
num:integer;
dias:string;
begin
BtnMas.visible:=False;

if inicio<>'' then               {1ª pantalla}
Query1.Locate('G_DOC',inicio,[])
else
inicio:=Query1.fieldbyname('G_DOC').asstring;

     for num:=1 to 32 do
     begin
     boto := (FindComponent( ('gen'+inttostr(num) )) as TSpeedButton);
     boto.caption:='';
     boto.hint:= '';
     BOTO.Font.Color:=ClGreen;
     boto.visible:=False;
     end;
                num:=1;
     while not (Query1.eof) and (num<=32) do
     begin
     boto := (FindComponent( ('gen'+inttostr(num) )) as TSpeedButton);
          dias:=floattostr( (Query1.fieldbyname('G_FECF').AsDateTime-date));

     if (strtofloat(dias)>0) and (Query1.fieldbyname('G_T1').asInteger>0) then
     boto.caption:=Query1.fieldbyname('G_DES').asstring+#13+'Falta '+dias+' '+Ms(186)
     else
     boto.caption:=Query1.fieldbyname('G_DES').asstring;

     boto.hint:= Query1.fieldbyname('G_DOC').asString;

     case Query1.fieldbyname('G_EST').asInteger  of
         1: Boto.Font.Color:=ClRed;
         2: Boto.Font.Color:=ClBlue;
         3: Boto.Font.Color:=$004A85FF;     //taronja
     end;

        boto.visible:=True;
     Query1.Next;
        INC(num);
     end;

      if not Query1.eof then
      begin
      BtnMas.visible:=True;
      BtnMas.Hint:=Query1.fieldbyname('G_DOC').asString;
      BtnMen.Hint:=inicio;
      end;
end;



procedure TFrmAppcc.BtnCancelClick(Sender: TObject);
begin
close;
end;


procedure TFrmAppcc.FormCreate(Sender: TObject);
Var
Medio:real;
begin
Btntot.Caption:=Ms(228);
Bases.Terminal.locate('EM_TER',frm_general.term,[]);
emp1:=Bases.TERMINAL.fieldbyname('EM_PAN').asstring;
CreaPathTienda(emp1);

        //Monta l'arxiu APPCC
Taula:=Dgeneral.CONFAPC;
Taula.Filtered:=True;
Taula.open;
Taula.filter:=Taula.fieldbyname('G_TIE').FieldName+'='+emp1;
Taula.First;   //no tocar
   while not Taula.eof do
   begin
   Bases.Query1.close;   //FA UN QUERY PER CADA TASCA tasca penden
   Bases.Query1.sql.clear;
   Bases.Query1.sql.add('SELECT G_DOC,G_SN,G_EST  FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T61APC3.db"');
   Bases.Query1.sql.add('WHERE G_COD='+Taula.fieldbyname('G_COD').asString);
   Bases.Query1.sql.add('AND (G_FECF>= "'+FormatDateTime('mm/dd/yyyy',date)+'")');
   Bases.Query1.open;

     if Bases.Query1.eof then
     CreaLinApc
     else
        while not Bases.Query1.eof do       //Mira la prioritat de la tasca
        begin
           if (Bases.Query1.fieldbyname('G_SN').AsString='C') and (Bases.Query1.fieldbyname('G_EST').AsString<>'2') then
            begin
            Dgenerac.APC3.Locate('G_DOC', Bases.Query1.fields[0].AsString,[]);  //Revisa les condicions

             if (Dgenerac.APC3.fieldbyname('G_T2').asInteger>0)  then  //temps avis
               if (Dgenerac.APC3.fieldbyname('G_FECF').AsDateTime-date)<=Dgenerac.APC3.fieldbyname('G_T2').asInteger then
                begin
                Dgenerac.APC3.Edit;
                medio:= strtofloat( FloatToStrF( (Dgenerac.APC3.fieldbyname('G_T2').asfloat/2),ffnumber, 10,0));

                 if (Dgenerac.APC3.fieldbyname('G_FECF').AsDateTime-date)<=medio then
                 Dgenerac.APC3.fieldbyname('G_EST').asString:='1'  //vermell
                 else
                 Dgenerac.APC3.fieldbyname('G_EST').asString:='3';  //GROC

               DgeneraC.APC3.Post;
               end;       // te temps>0
            end;
               Bases.Query1.Next;
        end;     //while
    Taula.Next;
    end;

panel3.Caption:=Ms(584);
panel1.Caption:=UPPERCASE(Ms(359));
panel4.Caption:=UPPERCASE(Ms(189));
btntot.Caption:=Ms(228);
btncancel.Caption:=UPPERCASE(Ms(7));
orden:='';
end;


procedure TFrmAppcc.CreaLinApc;
var
m,numAppcc,numDia:Integer;
hay_sem:boolean;
begin
//G_EST  1 = URGENT  Vermell   2 = DIARI  blau   3 = PENDENT taronja   4 = INFORMATIU verd

        //Mira dies setmana
hay_sem:=False;
    for m:=1 to 7 do
      if Taula.FieldByName('G_DIA'+inttostr(m)).AsString='S' then
      hay_sem:=True;

if hay_sem then    //Mira si ha de crear el dia de la setmana
begin
numDia:=dayofweek(date);
     if numDia=1 then  //Domingo
     numDia:=7
     else
     numDia:=numDia-1;
 if Taula.FieldByName('G_DIA'+inttostr(numDia)).AsString <>'S' then
 Exit;
end;

DgeneraC.APC3.last;                    //Busca l'ùltim número
numAppcc:=DgeneraC.APC3.fieldbyname('G_DOC').asInteger+1;

DgeneraC.APC3.append;
DgeneraC.APC3.fieldbyname('G_DOC').asInteger:=numAppcc;
DgeneraC.APC3.fieldbyname('G_COD').asString:=Taula.fieldbyname('G_COD').asString;
DgeneraC.APC3.fieldbyname('G_DES').asString:=Taula.fieldbyname('G_DES').asString;
DgeneraC.APC3.fieldbyname('G_FECI').asString:=dateTostr(date);

if hay_sem then
begin
DgeneraC.APC3.fieldbyname('G_FECF').asString:=dateTostr(date);
DgeneraC.APC3.fieldbyname('G_Z').asString:='1';      //es l'ordre per ensenyar-ho
end
else
begin
DgeneraC.APC3.fieldbyname('G_Z').asString:='2';
DgeneraC.APC3.fieldbyname('G_FECF').asString:=dateTostr(date+Taula.fieldbyname('G_T1').asInteger-1)
end;

DgeneraC.APC3.fieldbyname('G_T1').asString:=Taula.fieldbyname('G_T1').asString;
DgeneraC.APC3.fieldbyname('G_T2').asString:=Taula.fieldbyname('G_T2').asString;
DgeneraC.APC3.fieldbyname('G_MT').asString:=Taula.fieldbyname('G_MT').asString;
DgeneraC.APC3.fieldbyname('G_EST').asString:='4';
DgeneraC.APC3.fieldbyname('G_SN').asString:='C';   //si no es fa quedarà com a caducat

if Taula.fieldbyname('G_T1').asInteger =1 then
DgeneraC.APC3.fieldbyname('G_EST').asString:='2';  //es DIARI=1

if hay_sem then
DgeneraC.APC3.fieldbyname('G_EST').asString:='2';

if DgeneraC.APC3.fieldbyname('G_MT').asString='' then
DgeneraC.APC3.fieldbyname('G_MT').asString:='S'      //Verlo durante todo el día
else
if (Taula.fieldbyname('G_T1').asInteger<=1)  then // es M/T i DIARI=1 temporal =0
DgeneraC.APC3.fieldbyname('G_EST').asString:='1';  //urgent

DgeneraC.APC3.Post;
end;


procedure TFrmAppcc.BtnMasClick(Sender: TObject);
begin
BtnMen.visible:=True;
RellenaText(btnMas.Hint);
end;



procedure TFrmAppcc.btnMenClick(Sender: TObject);
begin
RellenaText(btnMen.Hint);
         // Se guarda 32 registros menos
Query1.Locate('G_DOC',btnMen.Hint,[]);
Query1.MoveBy(-32);

   if Query1.Bof then
   Query1.First;

BtnMen.Hint:=Query1.fieldbyname('G_DOC').asString;
end;



procedure TFrmAppcc.Panel5Click(Sender: TObject);
begin
orden:=(Sender as Tpanel).hint;
CreaQuery;
end;



procedure TFrmAppcc.BtnTotClick(Sender: TObject);
begin
orden:='-1';
CreaQuery;
end;


procedure TFrmAppcc.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DGeneraC);
end;



end.
