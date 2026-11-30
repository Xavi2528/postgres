unit ArtPreu;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, buscar1, Dbnum,Variants, Editdate;

type
  TFrmPreus = class(TForm)
    Panel2: TPanel;
    Label10: TLabel;
    Label6: TLabel;
    Edit1: TEdit;
    CheckPor: TRadioGroup;
    CheckAug: TRadioGroup;
    Panel1: TPanel;
    BtnSAlir: TSpeedButton;
    ComboGrup: TDBLookupComboBox;
    btnOk: TSpeedButton;
    RecIva: TSpeedButton;
    Edit5: TEdit;
    Panel3: TPanel;
    Label3: TLabel;
    DBTar: TDBLookupComboBox;
    Label1: TLabel;
    comboDia: TComboBox;
    Panel4: TPanel;
    Label4: TLabel;
    ComboDia1: TComboBox;
    Dbtar1: TDBLookupComboBox;
    Label2: TLabel;
    Label5: TLabel;
    CMulti: TComboBox;

    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure CombogrupKeyPress(Sender: TObject; var Key: Char);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure BtnIvaClick(Sender: TObject);
    procedure BtnPReusClick(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnSAlirClick(Sender: TObject);
    procedure ComboBox1KeyPress(Sender: TObject; var Key: Char);
    procedure CheckPorClick(Sender: TObject);
    procedure comboDiaKeyPress(Sender: TObject; var Key: Char);

  private
    { Private declarations }
    Taula: TTable;
    pvd:integer;
   public
    { Public declarations }
 end;

var
   FrmPreus: TFrmPreus;

implementation

{$R *.DFM}
uses DataBases,Ucrear, Idiomas, DmGeneral;



procedure TFrmPreus.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;



procedure TFrmPreus.CombogrupKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;


procedure TFrmPreus.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in [DecimalSeparator,'0'..'9', #8]) then
key:=#0;
end;


procedure TFrmPreus.BtnIvaClick(Sender: TObject);
  { Recalcular Tarifa de Preus }
var
preu_s,preu:real;
camp,pvp:string;
begin

if missatge(Ms(114)+' '+Dbtar.Text+' ?',Ms(105),application,mb_yesno +mb_iconQuestion+mb_defbutton2)<>6 then
Exit;
   if (Combodia.text<>'') then
   camp:=inttostr(combodia.itemindex+1)
   else
   camp:=BuscaTarAct(datetostr(date));

  Taula.first;
  while not(taula.EOF) do
  begin
     if Taula.fieldbyname('ART_TAR').asstring=inttostr(Dbtar.keyvalue) then
     begin
     preu:=Taula.fieldbyname('PV'+camp).asFloat;

         Dgeneral.ARTICULO.Locate('ART_COD',Taula.fieldbyname('ART_COD').asstring,[]);
     pvp:=Dgeneral.ARTICULO.fieldByname('Art_iva').asString;

                if (pvp='') or (not bases.tiva.locate('G_COD',pvp,[])) then
                preu_s:=0
                else
                preu_s:=(preu/(100+bases.tiva.fieldByname('tpci').asinteger)*100);
     Taula.edit;
     Taula.fieldbyname('PV'+camp+'s').asstring:=FloatToStrF(preu_s,ffFixed,12,pvd);
     Taula.post;
     end;
        Taula.next;
  end;
        missatge(Ms(115),Ms(105),application,mb_ok+mb_iconinformation );
end;



procedure TFrmPreus.BtnPReusClick(Sender: TObject);
var
art_Alb,Preu1,Iva,camp:string;
pvp1,pvp,pvt,pv1,preu:real;
resto:Integer;
cli_req,grabar:Boolean;
begin
cli_req:=False;

   if (Combodia1.text<>'') then
   camp:=inttostr(combodia1.itemindex+1)
   else
   camp:=BuscaTarAct(datetostr(date));


if (trim(edit1.text)='') then
edit1.text:='0';

    if missatge('Copiar de '+dBTAR.Text+' a '+DBTAR1.Text+' '+CheckAug.Items[checkAug.ItemIndex]+
      ' '+label6.caption+' '+edit1.text+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
    begin
    try
    pvp:= strtofloat(edit1.text);
    pvp1:= strtofloat(edit1.text);

       Bases.QueryCli.Close;         //Busca tarifa inicial
       Bases.queryCli.sql.clear;
       Bases.QueryCli.sql.add('SELECT * from ARTPREU');
       Bases.QueryCli.sql.add('WHERE (ART_TAR='''+inttostr(dbtar.keyvalue)+''')');
       Bases.QueryCli.sql.add('ORDER BY art_cod');
       Bases.QueryCli.OPEN;
       	 while not (Bases.QueryCli.EOF) do
   	 begin
    	 Grabar:=True;
         art_alb:= Bases.QueryCli.fieldbyname('ART_COD').asstring;
                Dgeneral.ARTICULO.Locate('ART_COD',art_alb,[]);

         if (Combogrup.keyvalue<>'0') and (Combogrup.Keyvalue<>null)
            and (Dgeneral.ARTICULO.fieldbyname('art_gru').asstring<>inttostr(Combogrup.keyvalue)) then
         grabar:=False;

         if grabar then
         begin
            if (Combodia.text<>'') then
            preu:=Bases.QueryCli.fieldbyname('PV'+inttostr(combodia.itemindex+1)).asFloat
            else
            preu:=Bases.QueryCli.fieldbyname('PV'+BuscaTarAct(datetostr(date))).asFloat;

                       iva:=Dgeneral.ARTICULO.fieldByname('Art_iva').asString;
                 if checkPor.ItemIndex=0 then
                 pvp1:=preu*(pvp/100);
                     if checkAug.ItemIndex=0 then
                     preu:=preu+pvp1
    	             else
                     preu:=preu-pvp1;
            Preu1:=FloatToStrF(preu,ffFixed, 12,pvd);

           if (Cmulti.text<>'') then
           begin
            resto:= strtoint( copy( preu1,length(preu1),1));
                while resto mod strtoint(Cmulti.Text)<>0 do
                begin
                  Preu1:=FloatToStrF( strtofloat(preu1)+ strtofloat('0'+decimalseparator+'01'),ffFixed, 12,pvd);
                resto:= strtoint( copy( preu1,length(preu1),1));
                end;
           end;

             if not Taula.Locate('ART_COD'+';'+'ART_TAR',vararrayof([art_alb,inttostr(DbTar1.KeyValue)]),[]) then
             begin
             Taula.append;
             Taula.fieldbyname('ART_COD').Asstring:=art_alb;
             Taula.fieldbyname('ART_TAR').Asstring:=inttostr(DbTar1.KeyValue);
             Taula.fieldbyname('ben').Asstring:= Bases.QueryCli.fieldbyname('ben').asstring;
             end
             else
             Taula.edit;

             Taula.fieldbyname('PV'+camp).Asstring:=Preu1;

	                // Calculo sin Iva
                 if (Preu1='') or (trim(iva)='') or (not bases.tiva.locate('G_COD',iva,[])) then
                 preu:=0
                 else
                 preu:=(strtofloat(Preu1)/(100+bases.tiva.fieldByname('tpci').asinteger)*100);

             Taula.fieldbyname('PV'+camp+'s').asstring:=FloatToStrF(preu,ffFixed,12,pvd);

                              // Recalcul del benefici
             if (Combodia1.Text='') or (inttostr(Combodia1.ItemIndex+1)=BuscaTarAct(datetostr(date)))  then
             try
             pvt:=strtofloat( Taula.fieldbyname('PV'+camp).Asstring);

                pv1:=strtofloat(Taula.fieldbyname('pvi').asstring);
            Taula.FieldByName('DIF').Asstring:= FloattostrF((pvt-pv1),fffixed,12,pvd);

                  pv1:= strtofloat(Dgeneral.ARTICULO.FieldByName('ART_COS').Asstring);

              if  not cli_req then      // Si té R.Eq. suma  cost venta + IVA
              pv1:= pv1+ ( pv1 * ( bases.tiva.fieldByname('tpci').asinteger/100));

                  pv1:= strtofloat( FloattostrF( pv1,fffixed,12,pvd));
              Taula.FieldByName('BENT').Asstring:= FloattostrF( (pvt-pv1),fffixed,12,pvd);
              except
              end;
                    Taula.post;
            end;
         Bases.QueryCli.next;
         end;
 	      missatge(Ms(115),Ms(105),application,mb_ok+mb_iconinformation );
         except
         end;
    end;
end;



procedure TFrmPreus.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmPreus.FormCreate(Sender: TObject);
var
n:Integer;
begin

for n:=1 to 8 do
begin
  if Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(n)).asstring<>'' then
  begin
  comboDia.Items.add(Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(n)).asstring+' al '+Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(n)+'f').asstring);
  comboDia1.Items.add(Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(n)).asstring+' al '+Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(n)+'f').asstring);
  end;
end;

dGeneral.ARTNOMT.first;
DBtar.KeyValue:=dGeneral.ARTNOMT.fieldbyname('G_COD').asstring;
DBtar1.KeyValue:=dGeneral.ARTNOMT.fieldbyname('G_COD').asstring;

         (*** Carrega Por./Lineal ***)
    CheckPor.Items.Add(Ms(87));
    CheckPor.Items.Add('Lineal');
    CheckPor.Itemindex:=0;
	     (*** Carrega el Tipus ***)
    CheckAug.Items.Add(Ms(89));
    CheckAug.Items.Add(Ms(90));
    CheckAug.ItemIndex:=0;
    pvd:=bases.empresa.fieldbyname('em_pvd').asinteger;
    Label10.Caption := Ms(64);
    RecIva.Hint := Ms(114)+' Alt-R';
    Caption:=Ms(80)+' '+Ms(350);

label5.Caption:=Ms(616);
label3.Caption:=Ms(615);
label4.Caption:=Ms(615);
    Taula:=dGeneral.ARTPREU;
end;


procedure TFrmPreus.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=cafree;
end;


procedure TFrmPreus.BtnSAlirClick(Sender: TObject);
begin
close;
end;

procedure TFrmPreus.ComboBox1KeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmPreus.CheckPorClick(Sender: TObject);
begin
if checkpor.itemindex=1 then
   Label6.Caption := Ms(203)
else
  Label6.Caption := '%';
end;

procedure TFrmPreus.comboDiaKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
 (Sender as Tcombobox).itemindex:=-1;
key:=#0;
end;



end.
