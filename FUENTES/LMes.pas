unit LMes;

interface


uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, dbTables,StrUtils,Printers;

type
  TFrmLMes = class(TForm)
    Panel1: TPanel;
    Panel2: TPanel;
    Panel3: TPanel;
    Panel4: TPanel;
    Panel5: TPanel;
    Panel6: TPanel;
    Panel7: TPanel;
    Label1: TLabel;
    gen7: TSpeedButton;
    gen14: TSpeedButton;
    gen21: TSpeedButton;
    gen28: TSpeedButton;
    gen35: TSpeedButton;
    gen42: TSpeedButton;
    gen41: TSpeedButton;
    gen34: TSpeedButton;
    gen27: TSpeedButton;
    gen20: TSpeedButton;
    gen13: TSpeedButton;
    gen6: TSpeedButton;
    gen5: TSpeedButton;
    gen12: TSpeedButton;
    gen19: TSpeedButton;
    gen26: TSpeedButton;
    gen33: TSpeedButton;
    gen40: TSpeedButton;
    gen39: TSpeedButton;
    gen32: TSpeedButton;
    gen25: TSpeedButton;
    gen18: TSpeedButton;
    gen11: TSpeedButton;
    gen4: TSpeedButton;
    gen3: TSpeedButton;
    gen10: TSpeedButton;
    gen17: TSpeedButton;
    gen24: TSpeedButton;
    gen31: TSpeedButton;
    gen38: TSpeedButton;
    gen37: TSpeedButton;
    gen30: TSpeedButton;
    gen23: TSpeedButton;
    gen16: TSpeedButton;
    gen9: TSpeedButton;
    gen2: TSpeedButton;
    gen1: TSpeedButton;
    gen8: TSpeedButton;
    gen15: TSpeedButton;
    gen22: TSpeedButton;
    gen29: TSpeedButton;
    gen36: TSpeedButton;
    Tots1: TSpeedButton;
    Tots2: TSpeedButton;
    Tots3: TSpeedButton;
    Tots4: TSpeedButton;
    Tots5: TSpeedButton;
    Tots6: TSpeedButton;
    Panel8: TPanel;
    Pan8: TPanel;
    Pan7: TPanel;
    Pan6: TPanel;
    Pan5: TPanel;
    Pan4: TPanel;
    Pan3: TPanel;
    Pan2: TPanel;
    Pan1: TPanel;
    BtnImp: TSpeedButton;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnImpClick(Sender: TObject);
    procedure gen1Click(Sender: TObject);
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
    Taula:Ttable;
    procedure Inicializa;
  public
    { Public declarations }
    mesL,fecha,fecha1: String;
    modo:integer;
    entrat:boolean;
  end;

var
  FrmLMes: TFrmLMes;

implementation

uses Idiomas,Utils, DataBases,RepCaja, Repz;

{$R *.DFM}


procedure TFrmLMes.Inicializa;
var
l,n,diaTot,diaIni:Integer;
boto:TSpeedButton;
boto1:Tpanel;
suma:real;
inicio,fec_fin,mensa:string;
begin
boto:=nil;
Caption:='';
panel1.Caption:=uppercase(Ms(26));
panel2.Caption:=uppercase(Ms(27));
panel3.Caption:=uppercase(Ms(28));
panel4.Caption:=uppercase(Ms(29));
panel5.Caption:=uppercase(Ms(30));
panel6.Caption:=uppercase(Ms(31));
panel7.Caption:=uppercase(Ms(25));
diaTot:=42;
diaIni:=1;

if (fecha1='') or (copy(fecha,4,2)='01') then   //Per mes
diaIni:= DayofWeek(strtodate(fecha)-1);  { Dia de la setmana on ha de començar }

if (fecha1='') then  //Per mes
diaTot:=DiasMes(strtodate(fecha));   {Dies que te el mes}

for n:=1 to diaTot do    // Col.loca els dies del mes
begin
if Copy(fecha,7,4)= any_act then
begin
suma:=0;
mensa:='';
   if Taula.locate('TPV_FEC',fecha,[]) then   {Busca les caixes del dia }
       while not (Taula.eof) and (Taula.fieldbyname('TPV_FEC').asstring=fecha) do
       begin
          if modo=1 then //INFORME Z
          begin
          suma:=suma+Taula.fieldbyname('TPV_IMP').asfloat;
            if length(Taula.fieldbyname('TPV_DOC').asstring)>2 then
            mensa:=mensa+Taula.fieldbyname('TPV_DOC').asstring
            else
            mensa:=mensa+' '+Taula.fieldbyname('TPV_DOC').asstring;
          mensa:=mensa+'  '+FloattostrF(Taula.fieldbyname('TPV_IMP').asfloat,ffFixed,12,2)+#13
          end
          else
          suma:=suma+Taula.fieldbyname('TPV_CAN1').asfloat;
       Taula.next;
       end;

if diaIni<43 then
boto :=(FindComponent( ('gen'+inttostr(DiaIni) )) as TSpeedButton);    //diaini

boto.Tag:=n;

if fecha1='' then   //Per mes
boto.Caption:= '        '+inttostr(n)
else         //per Setmanes
begin
boto.Caption:= '    '+copy(fecha,1,5);
boto.Tag:=-1;
end;
      if modo=1 then //INFORME Z
      boto.Caption:=boto.Caption+#13+mensa
      else
        if suma<>0 then
        boto.Caption:=boto.Caption+#13+#13+FloattostrF(suma,ffFixed,12,2);

       boto.Hint:=FloattostrF(suma,ffFixed,12,2);
end;
   fecha:=datetostr(strtodate(fecha)+1);
   INC(diaIni);
end;

      for n:= diaIni to 42 do    //deixa visible= False els que no es fan servir
      begin
        boto := (FindComponent( ('gen'+inttostr(n) )) as TSpeedButton);
        boto.visible:= False;
      end;

      { Calcul total de la Setmana Tots }
           diaIni:=1;
        for L:=1 to 6 do      //setmanes totals
        begin
        suma:=0;
        inicio:='';
           for n:=1 to 7 do  //dies
           begin
           boto :=(FindComponent( ('gen'+inttostr(diaIni) )) as TSpeedButton);
              if boto.Hint<>'' then  // hi ha dades
              begin
                if inicio='' then   //agafa el primer dia a sumar
                begin
                  if boto.Tag=-1 then ////per setmanes pot contenir 2 mesos diferents
                  inicio:=copy(trim( boto.caption),1,5)+'/'+any_act
                  else
                  begin
                  inicio:=inttostr(boto.tag);
                     if length(inicio)=1 then
                     inicio:='0'+inicio;
                  inicio:=inicio+'/'+mesL+'/'+any_Act;
                  end;
                end;

                  if boto.Tag=-1 then ////per setmanes pot contenir 2 mesos diferents
                  fec_fin:=copy(trim( boto.caption),1,5)+'/'+any_act
                  else
                  begin
                  fec_fin:= inttostr(boto.Tag);
                     if length(fec_fin)=1 then
                     fec_fin:='0'+fec_fin;
                  fec_fin:=fec_fin+'/'+mesL+'/'+any_Act;
                  end;

                  suma:=suma+strtofloat(boto.Hint);
              end;
                    INC(diaIni);
           end;   //for dies

        boto := (FindComponent( ('Tots'+inttostr(L) )) as TSpeedButton);
               if suma<>0 then
               begin
               boto.Caption:=#13+#13+FloattostrF(suma,ffFixed,12,2);
               boto.Hint:=inicio+'*'+fec_fin;
               end;
        end;

       {Calcul Suma  dies Setmana, tots els dilluns, tots els dimarts...  }
       for L:=1 to 7 do
       begin
       suma:=0;
       diaIni:=L;
            for n:=1 to 6 do
            begin
             boto := (FindComponent( ('gen'+inttostr(diaIni) )) as TSpeedButton);
             if boto.Hint<>'' then
             suma:=suma+strtofloat(boto.Hint);
                diaIni:=diaIni+7;
            end;
               boto1 := (FindComponent( ('Pan'+inttostr(L) )) as TPAnel);
           if suma<>0 then
           boto1.Caption:=FloattostrF(suma,ffFixed,12,2);
       end;

       { Calcul final Totals  }
           suma:=0;
             for L:=1 to 6 do
             begin
             boto := (FindComponent( ('Tots'+inttostr(L) )) as TSpeedButton);
             if boto.caption<>'' then
             suma:=suma+strtofloat(trim(boto.caption));
             end;
Pan8.Caption:=FloattostrF(suma,ffFixed,12,2);
end;



procedure TFrmLMes.FormActivate(Sender: TObject);
begin
Taula:=Bases.tmphor;

if modo=1 then
Taula:=Bases.TPVTEMP;

if not entrat then
Inicializa;
        entrat:=True;
end;



procedure TFrmLMes.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;
end;


procedure TFrmLMes.BtnImpClick(Sender: TObject);
begin
BtnImp.Visible:=False;
Print;
BtnImp.Visible:=True;
end;


procedure TFrmLMes.gen1Click(Sender: TObject);
var
fec2,fec1:String;
aQRepCaja:TQRepCaja;
aQRepZ:TQRepZ;
begin
if ((Sender as TSpeedButton).Hint='') and (copy((Sender as TSpeedButton).Name,1,3)='gen')
   or ((Sender as TSpeedButton).caption='') and (copy((Sender as TSpeedButton).Name,1,3)<>'gen') then
Exit;              { No hi ha dades}

if copy((Sender as TSpeedButton).Name,1,3)='Tot' then  {Totals setmana}
begin
fec1:=copy( (Sender as TSpeedButton).hint, 1, pos( '*', (Sender as TSpeedButton).hint)-1);
fec2:=copy( (Sender as TSpeedButton).hint, pos( '*', (Sender as TSpeedButton).hint)+1 ,10);
end
else
begin
fec1:=Inttostr((Sender as TSpeedButton).Tag);

if fec1='-1' then        //per setmanes pot contenir 2 mesos diferents
fec1:=copy(trim( (Sender as TSpeedButton).caption),1,5)+'/'+any_act
else
begin
    if length(fec1)=1 then
    fec1:='0'+fec1;
fec1:=fec1+'/'+mesL+'/'+any_Act;
end;
  fec2:=fec1;
end;

if modo=1 then   //Informe Z
begin
Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('select * FROM "'+Bases.TPVTEMP.Tablename+'"');
Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(Fec1))+'")');
Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(Fec2))+'")');
Bases.Query3.SQL.Add('Order by tpv_num,TPV_FEC,TPV_Z,TPV_CAN,TPV_ANY');
Bases.Query3.open;
         aQRepZ:=TQRepZ.Create(nil);
         aQRepZ.PrinterSettings.PrinterIndex:=ImpLis;
         aQRepZ.ReportTitle:=caption;
         aQrepZ.QRLabel1.caption:='Del '+fec1+' '+Ms(24+DayofWeek(strtodate(fec1)))+
                            ' al '+fec2+' '+Ms(24+DayofWeek(strtodate(fec2)));;
         aQrepZ.QRLabel4.caption:=ms(197);
         aQRepZ.Qrlabel7.Caption:=aQRepZ.Qrlabel7.Caption;

         aQrepZ.Preview; //per Pantalla
         aQrepZ.free;
         application.ProcessMessages;
Exit;
end;

Bases.Query1.close;
Bases.Query1.sql.clear;
Bases.Query1.sql.add('select * FROM "'+Bases.TMPHOR.Tablename+'"');
Bases.Query1.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(Fec1))+'")');
Bases.Query1.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(Fec2))+'")');
Bases.Query1.SQL.Add('Order by TPV_FEC,TPV_GRU');
Bases.Query1.open;

aQRepCaja:=TQRepCaja.Create(nil);
aQRepCaja.DataSet:=Bases.Query1;
aQRepCaja.PrinterSettings.PrinterIndex:=ImpLis;
aQRepCaja.Qrlabel7.Caption:='Informe '+MS(159);
aQRepCaja.QRlabel4.Caption:=Ms(197);
aQRepCaja.QRlabel10.Caption:=Ms(316);
aQrepCaja.QRLabel1.caption:='Del '+fec1+' '+Ms(24+DayofWeek(strtodate(fec1)))+
                            ' al '+fec2+' '+Ms(24+DayofWeek(strtodate(fec2)));;
aQrepCaja.QRLabel5.caption:='';
aQrepCaja.QRLabel2.caption:='';
aQrepCaja.QRLabel3.caption:='';
aQrepCaja.QRLabel9.caption:='';
aQrepCaja.QRLabel6.caption:='';
aQrepCaja.QRExpr7.Expression:='';
aQrepCaja.QRExpr9.Expression:='';
aQrepCaja.QRExpr10.Expression:='';
aQrepCaja.QRExpr11.Expression:='';
aQrepCaja.QRExpr12.Expression:='';
aQrepCaja.Preview;                 //per Pantalla
aQrepCaja.free;
application.ProcessMessages;
end;




procedure TFrmLMes.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do        //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;
end;



end.
