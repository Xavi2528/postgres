unit ListMov;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils,Printers,QuickRPT, buscar1, DBGrids, variants, Editdate;

type
  TFrmListMov = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPantalla: TSpeedButton;
    Checksub: TCheckBox;
    EditDate1: TEditDate;
    Label3: TLabel;
    Label1: TLabel;
    EditDate2: TEditDate;
    btnBuscar: Tbuscar1;
    Panel1: TPanel;
    DBGrid1: TDBGrid;
    Label4: TLabel;
    Edit1: TEdit;
    Edit2: TEdit;
    Label5: TLabel;
    Label2: TLabel;
    Label12: TLabel;
    Label13: TLabel;
    BtnTecla: TSpeedButton;
    Panel4: TPanel;
    orden1: TRadioGroup;
    CheckTex: TCheckBox;
    Panel5: TPanel;
    BtnBuscar1: Tbuscar1;
    Label6: TLabel;
    Label7: TLabel;
    Label15: TLabel;
    Edit3: TEdit;
    Edit4: TEdit;
    Orden2: TRadioGroup;
    Btnbuscar11: Tbuscar1;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure btnPantallaClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure EditDate1Exit(Sender: TObject);
    procedure EditDate2Exit(Sender: TObject);
    procedure BtnTeclaClick(Sender: TObject);
    procedure BtnBuscar1Click(Sender: TObject);
    procedure Btnbuscar11Click(Sender: TObject);
  private
    { Private declarations }
   marca:String;
     tipo:integer;
        procedure ExecQuery(imp:bool);
        procedure CreaPRes;
  public
    { Public declarations }
 end;

var
     FrmListMov: TFrmListMov;

implementation

{$R *.DFM}
uses DataBases,idiomas,RepMov, DmGeneral, General, RepPres, Repmen, Repmen1,RepApc,RepPex;


procedure TFrmListMov.ExecQuery(imp:bool);
var
aQRepPEx:TQRepPEx;
aQRepMov:TQRepMov;
aQRepPres:TQRepPres;
aQRepMen1:TQRepMen1;
aQRepAppcc:TQRepAppcc;
aQRepMen:TQRepMen;
emp1:string;
hay_dato:boolean;
intTMinute,intTHour:Integer;
cajer,camp:string;
dia:integer;
begin
Bases.TPVTEMP.close;
Bases.TPVTEMP.EmptyTable;
Bases.TPVTEMP.Open;

Bases.TMPHOR.close;
Bases.TMPHOR.EmptyTable;
Bases.TMPHOR.Open;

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

Screen.Cursor := crHourGlass;

dgeneral.TIENDA.First;
while not (dgeneral.TIENDA.eof) do   {hay sel}
begin
emp1:=dgeneral.TIENDA.fieldbyname('EM_COD').asString;
if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI') and (FileExists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db'))  then
begin
    Bases.Query3.close;
    Bases.Query3.sql.clear;

if tipo=4 then       //tasques
begin
Bases.Query3.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T61APC3.db"');
Bases.Query3.sql.add('WHERE (G_FECI>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
Bases.Query3.sql.add('AND (G_FECF<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
Bases.Query3.sql.add('AND G_SN<>"C"');

        if  (Edit1.text<>'') and (Edit2.Text<>'') then { Per Caixer }
        begin
        Bases.Query3.sql.add('AND G_CAI>='+edit1.Text);
        Bases.Query3.sql.add('AND G_CAI<='+edit2.Text);
        end;
Bases.Query3.open;
                while not Bases.Query3.Eof do
                begin
                Bases.TMPHOR.append;
                Bases.TMPHOR.fieldbyname('TPV_FEC').asstring:=Bases.Query3.fieldbyname('G_FEC').asstring;
                Bases.TMPHOR.fieldbyname('TPV_DOC').asstring:=Bases.Query3.fieldbyname('G_DOC').asstring;
                   Bases.TMPHOR.fieldbyname('G_CLI').asstring:=Bases.Query3.fieldbyname('G_COD').asstring;
                   Bases.TMPHOR.fieldbyname('TPV_DES').asstring:=Bases.Query3.fieldbyname('G_DES').asstring;
                   Bases.TMPHOR.fieldbyname('G_CAJ').asstring:=Bases.Query3.fieldbyname('G_CAJ').asstring;
                   Bases.TMPHOR.fieldbyname('G_NOMJ').asstring:=Bases.Query3.fieldbyname('G_NOMJ').asstring;
                   Bases.TMPHOR.fieldbyname('G_NOMC').asstring:=Bases.Query3.fieldbyname('G_COM').asstring;
                   Bases.TMPHOR.fieldbyname('G_HOR').asstring:=Bases.Query3.fieldbyname('G_HOR').asstring;
                   Bases.TMPHOR.fieldbyname('G_SAL').asstring:=Bases.Query3.fieldbyname('G_NTEM').asstring;
                   Bases.TMPHOR.fieldbyname('TPV_CAN1').asstring:=emp1;
                   Bases.TMPHOR.post;
                Bases.Query3.next;
                end;
end;

if tipo<>4 then       //tasques
begin
if tipo=3 then       //missatges
begin
Bases.Query3.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T90MENL.db"');
Bases.Query3.sql.add('WHERE (G_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
Bases.Query3.sql.add('AND (G_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');

        if (Edit1.text<>'') and (Edit2.Text<>'') then
        begin
        Bases.Query3.sql.add('AND G_CAJ>='+edit1.Text);
        Bases.Query3.sql.add('AND G_CAJ<='+edit2.Text);
        end;
           if checksub.Checked then    //amb resposta
           Bases.Query3.sql.add('AND G_RES<>False');

  Bases.Query3.SQL.Add('Order by G_DOC');
  Bases.Query3.open;
                while not Bases.Query3.Eof do
                begin
                Bases.TMPHOR.append;
                Bases.TMPHOR.fieldbyname('TPV_DOC').aSString:=Bases.Query3.fieldbyname('G_DOC').asstring;
                Bases.TMPHOR.fieldbyname('G_NOMC').asString:=Bases.Query3.fieldbyname('G_NOM').asstring;
                Bases.TMPHOR.fieldbyname('TPV_FEC').asString:=Bases.Query3.fieldbyname('G_FEC').asstring;
                Bases.TMPHOR.fieldbyname('G_CAJ').asString:=Bases.Query3.fieldbyname('G_CAJ').asstring;
                Bases.TMPHOR.fieldbyname('G_NOMJ').asString:=Bases.Query3.fieldbyname('G_NOMJ').asstring;
                          // col.loca un 1 a la resposta segons be, malamanent ,etc
                if Bases.Query3.fieldbyname('G_TIP').asstring<>'' then
                Bases.TMPHOR.fieldbyname('TPV_CAN'+Bases.Query3.fieldbyname('G_TIP').asstring).asInteger:=1;

                Bases.TMPHOR.fieldbyname('tpv_des').asString:=dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                Bases.TMPHOR.post;
                Bases.Query3.next;
                end;
end
else
begin
if tipo=1 then
begin
   if (CheckSub.Checked)  then
   Bases.Query3.sql.add('SELECT G_COD,G_TIP,G_DES, SUM(G_IMP) as G_IMP')
   else
   Bases.Query3.sql.add('SELECT *');
Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T42MOV.db"');
end
else
Bases.Query3.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T60PRES.db"');

Bases.Query3.sql.add('WHERE (G_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
Bases.Query3.sql.add('AND (G_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');

        if (Edit1.text<>'') and (Edit2.Text<>'') then
        begin
        Bases.Query3.sql.add('AND G_COD>='+edit1.Text);
        Bases.Query3.sql.add('AND G_COD<='+edit2.Text);
        end;

     if tipo=1 then
     begin
        if (Edit3.text<>'') and (Edit4.Text<>'') then
        begin
        Bases.Query3.sql.add('AND G_CLI>='+edit3.Text);
        Bases.Query3.sql.add('AND G_CLI<='+edit4.Text);
        end;
        
      if orden2.ItemIndex>0 then
      begin
        if orden2.ItemIndex=1 then
        Bases.Query3.sql.add('AND G_TRA=""')
        else
        Bases.Query3.sql.add('AND G_TRA="T"');
      end;

        if checksub.Checked then
        Bases.Query3.SQL.Add('GROUP BY G_COD,G_TIP,G_DES order by G_COD')
        else
        begin
           if orden1.ItemIndex=0 then
           Bases.Query3.SQL.Add('Order by G_COD,G_FEC')
           else
           begin
             if orden1.ItemIndex=1 then
             Bases.Query3.SQL.Add('Order by G_COD,G_FEC,G_DES,G_NOM')
             else
             Bases.Query3.SQL.Add('Order by G_COD,G_FEC,G_DES,G_NOMC');
           end;
        end;
    end
    else
    Bases.Query3.SQL.Add('Order by G_COD,G_FEC,G_HORE');

  Bases.Query3.open;
                       { PASA LOS DATOS AL ABTMP }
            if tipo=2 then
            CreaPres
            else
            begin
                     while not Bases.Query3.Eof do
                     begin
                      if (Bases.Query3.fieldbyname('G_DES').asstring<>'') then
                      begin
                        if (checksub.Checked) and (Bases.TPVTEMP.locate('TPV_DOC',Bases.Query3.fieldbyname('G_COD').asstring,[])) then
                        Bases.TPVTEMP.edit
                        else
                        Bases.TPVTEMP.append;
                        Bases.TPVTEMP.fieldbyname('TPV_gru').asstring:='2';
                        Bases.TPVTEMP.fieldbyname('TPV_DOC').asstring:=Bases.Query3.fieldbyname('G_COD').asstring;

                        if not CheckSub.Checked then
                        begin
                        Bases.TPVTEMP.fieldbyname('TPV_HOR').asstring:=Bases.Query3.fieldbyname('G_HOR').asstring;
                        Bases.TPVTEMP.fieldbyname('TPV_fec').asstring:=Bases.Query3.fieldbyname('G_FEC').asstring;
                        Bases.TPVTEMP.fieldbyname('TPV_NOM').asstring:=Bases.Query3.fieldbyname('G_NOM').asstring;
                        Bases.TPVTEMP.fieldbyname('TPV_CAI').asstring:=Bases.Query3.fieldbyname('G_CAJ').asstring;
                        Bases.TPVTEMP.fieldbyname('TPV_DES1').asstring:=Bases.Query3.fieldbyname('G_DES').asstring;
                        Bases.TPVTEMP.fieldbyname('TPV_DES').asstring:=Bases.Query3.fieldbyname('G_NOMC').asstring;
                        end
                        else
                        Bases.TPVTEMP.fieldbyname('TPV_NOM').asstring:=Bases.Query3.fieldbyname('G_des').asstring;

                        Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat:=Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat+Bases.Query3.fieldbyname('G_IMP').asfloat;
                        Bases.TPVTEMP.fieldbyname('TPV_IMP').asString:= FloattostrF( Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat,ffFixed,12, 2);
                        Bases.TPVTEMP.post;
                      end;
                           Bases.Query3.next;
                     end;
                Bases.TPVTEMP.append;   {graba la tienda }
                Bases.TPVTEMP.fieldbyname('TPV_gru').asstring:='1';
                Bases.TPVTEMP.fieldbyname('TPV_nom').asstring:=dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                Bases.TPVTEMP.post;
            end;
      end;
     end;
  end;     //tipo<>4
      dgeneral.TIENDA.next;
end;          {hay sel}

 Screen.Cursor := crDefault;

 if tipo=4 then
 begin
 Bases.Query3.close;
 Bases.Query3.sql.clear;
 Bases.Query3.sql.add('select * FROM "'+Bases.TMPHOR.Tablename+'"');

        Case orden1.ItemIndex of
      0: Bases.query3.sql.add('order by TPV_CAN1,TPV_FEC,G_CLI');
      2: Bases.query3.sql.add('order by TPV_CAN1,G_CAJ,TPV_FEC');
      1: Bases.query3.sql.add('order by TPV_CAN1,G_CLI,TPV_FEC');
       end;
 Bases.Query3.open;

   aQRepAppcc:=TQRepAppcc.Create(nil);
   aQRepAppcc.ReportTitle:=caption;
   aQRepAppcc.Qrlabel7.Caption:=caption;
   aQRepAppcc.QRlabel3.Caption:=Ms(197);
   aQRepAppcc.QRlabel6.Caption:=Ms(557);
   aQRepAppcc.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                  ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));
   if imp then
   begin
   aQRepAppcc.Print;
   aQRepAppcc.free;
   end
   else
   begin
   aQRepAppcc.Preview; //per Pantalla
   aQRepAppcc.free;
   application.ProcessMessages;
   end;
      Exit;
 end;

 if tipo=3 then
 begin
           Bases.Query3.close;
           Bases.Query3.sql.clear;
           Bases.Query3.sql.add('select * FROM "'+Bases.TMPHOR.Tablename+'"');
           Bases.Query3.SQL.Add('order by TPV_DOC,tpv_des,G_CAJ,TPV_FEC');
           Bases.Query3.open;

if Checksub.checked then           //amb resposta
begin
        aQRepMen:=TQRepMen.Create(nil);
        aQRepMen.ReportTitle:=caption;
        aQRepMen.Qrlabel7.Caption:=caption;
        aQRepMen.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                    ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;
        aQRepMen.QRlabel4.Caption:=Ms(512);
        aQRepMen.QRlabel10.Caption:=Ms(513);
        aQRepMen.QRlabel6.Caption:=Ms(562);

        if imp then
        begin
        aQRepMen.Print;
        aQRepMen.free;
        end
        else
        begin
        aQRepMen.Preview;    //per Pantalla
        aQRepMen.free;
        application.ProcessMessages;
        end;
end
else
begin
aQRepMen1:=TQRepMen1.Create(nil);
aQRepMen1.PrinterSettings.PrinterIndex:=ImpLis;
aQRepMen1.ReportTitle:=caption;
aQRepMen1.Qrlabel7.Caption:=caption;
aQRepMen1.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                    ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;
aQRepMen1.QRlabel4.Caption:=Ms(78);
aQRepMen1.QRlabel3.Caption:=Ms(197);
aQRepMen1.QRlabel10.Caption:=Ms(557);

        if imp then
        begin
        aQRepMen1.Print;
        aQRepMen1.free;
        end
        else
        begin
        aQRepMen1.Preview;    //per Pantalla
        aQRepMen1.free;
        application.ProcessMessages;
        end;
end;
        Exit;
end;


 if tipo=2 then       //Presencia
 begin
  if (CheckTex.Checked) then
  Checksub.Checked:=True;

           if (Checksub.Checked) then  //total
           begin
           Bases.Query3.close;
           Bases.Query3.sql.clear;
           Bases.Query3.Sql.Add('Select G_CAJ,TPV_DES,TPV_FEC, Sum( Extract( HOUR FROM  Cast( G_HOR As Time) )) As THour,');
           Bases.Query3.Sql.Add('Sum( Extract( MINUTE FROM Cast( G_HOR As Time) )) As TMinute');
           Bases.Query3.sql.add('FROM "'+Bases.TMPHOR.Tablename+'"');
           Bases.Query3.sql.add('GROUP BY G_CAJ,TPV_DES,TPV_FEC ORDER BY G_CAJ,TPV_FEC');
           Bases.Query3.open;

                Bases.TMPHOR.close;
                Bases.TMPHOR.EmptyTable;
                Bases.TMPHOR.Open;

               while not Bases.Query3.Eof do
               begin
               try
               Bases.TMPHOR.append;
               Bases.TMPHOR.fieldbyname('G_CAJ').asstring:=Bases.Query3.FieldByName('G_Caj').asString;
               Bases.TMPHOR.fieldbyname('TPV_FEC').asstring:=Bases.Query3.FieldByName('tpv_fec').asString;
               Bases.TMPHOR.fieldbyname('TPV_DES').asstring:=Bases.Query3.FieldByName('TPV_DES').asString;

                dia:= DayofWeek(Bases.Query3.FieldByName('tpv_fec').asdatetime);
                  if dia=1 then
                  dia:= 7
                  else
                  dia:= dia-1;

                intTHour := Bases.Query3.FieldByName('TMinute').AsInteger Div 60;
                intTMinute := Bases.Query3.FieldByName('TMinute').AsInteger Mod 60;
                intTHour := intTHour + Bases.Query3.FieldByName('THour').AsInteger;
                camp:=Format( '%d:%d',[intTHour,intTMinute]);

                   cajer:=copy(camp,pos(':',camp)+1,2);
                      if (strtoint(cajer)>=0) and (strtoint(cajer)<10) then
                      camp:=copy(camp,1,pos(':',camp))+'0'+cajer;

                 Bases.TMPHOR.fieldbyname('G_HOR').asString:=camp;

                dgeneral.TRABAJADOR.Locate('G_COD',Bases.TMPHOR.fieldbyname('G_CAJ').Asstring,[]);

                        if (CheckTex.Checked)  and (dgeneral.TRABAJADOR.fieldbyname('G_HOR'+inttostr(dia)).asstring<>'') then   //silvia
                        begin
                        Bases.TMPHOR.fieldbyname('TPV_CAN2').asString:=copy(camp,1,pos(':',camp)-1)+DecimalSeparator+copy(camp,pos(':',camp)+1,2);
                         //jornada
                   camp:= dgeneral.TRABAJADOR.fieldbyname('G_HOR'+inttostr(dia)).asstring;
                         if pos(DecimalSeparator, camp)<>0 then
                         begin
                         Bases.TMPHOR.fieldbyname('TPV_HORF').asString:= copy(camp,1,pos(DecimalSeparator,camp)-1)+':'+copy(camp,pos(DecimalSeparator,camp)+1,2);
                           if length(Bases.TMPHOR.fieldbyname('TPV_HORF').asString)=3 then
                           Bases.TMPHOR.fieldbyname('TPV_HORF').asString:=Bases.TMPHOR.fieldbyname('TPV_HORF').asString+'0';
                         end
                         else
                         Bases.TMPHOR.fieldbyname('TPV_HORF').asString:=camp+':00';

                         Bases.TMPHOR.fieldbyname('G_HORE').asdatetime:=Bases.TMPHOR.fieldbyname('G_HOR').asdatetime-Bases.TMPHOR.fieldbyname('TPV_HORF').asDatetime;

                     camp:=Bases.TMPHOR.fieldbyname('G_HORE').asstring;
                             //HORES i minuts
                        Bases.TMPHOR.fieldbyname('TPV_CAN3').asString:=copy(camp,1,pos(':',camp)-1);
                        Bases.TMPHOR.fieldbyname('TPV_CAN3').asfloat:= Bases.TMPHOR.fieldbyname('TPV_CAN3').asfloat*60;
                        Bases.TMPHOR.fieldbyname('TPV_CAN4').asString:=copy(camp,pos(':',camp)+1,2);
                        Bases.TMPHOR.fieldbyname('TPV_IMP1').asString:= dgeneral.TRABAJADOR.fieldbyname('G_PREU').asstring;
                        Bases.TMPHOR.fieldbyname('TPV_IMP2').asfloat:= (dgeneral.TRABAJADOR.fieldbyname('G_PREU').asfloat*Bases.TMPHOR.fieldbyname('TPV_CAN3').asfloat)/60;
                        Bases.TMPHOR.fieldbyname('TPV_IMP2').asfloat:= Bases.TMPHOR.fieldbyname('TPV_IMP2').asfloat+((dgeneral.TRABAJADOR.fieldbyname('G_PREU').asfloat*Bases.TMPHOR.fieldbyname('TPV_CAN4').asfloat)/60);
                           if Bases.TMPHOR.fieldbyname('G_HOR').asdatetime<Bases.TMPHOR.fieldbyname('TPV_HORF').asDatetime then
                           Bases.TMPHOR.fieldbyname('TPV_IMP2').asfloat:=Bases.TMPHOR.fieldbyname('TPV_IMP2').asfloat*-1;
                         end;

               Bases.TMPHOR.Post;
               except
               end;
                  Bases.Query3.Next;
               end;
          end;   //total

          {Calcula els totals finals d'hores per cada caixer/a}
        if  not (Checksub.Checked) then
        begin
           Bases.Query3.close;
           Bases.Query3.sql.clear;
           Bases.Query3.Sql.Add('Select G_CAJ, Sum( Extract( HOUR FROM   Cast( G_HOR As Time) )) As THour,');
           Bases.Query3.Sql.Add('Sum( Extract( MINUTE FROM Cast( G_HOR As Time) )) As TMinute');
           Bases.Query3.sql.add('FROM "'+Bases.TMPHOR.Tablename+'"');
           Bases.Query3.sql.add('GROUP BY G_CAJ');
           Bases.Query3.open;
               while not Bases.Query3.Eof do
               begin
               Bases.TMPHOR.append;
               Bases.TMPHOR.fieldbyname('G_CAJ').Asstring:=Bases.Query3.fieldByname('G_CAJ').asstring;
               Bases.TMPHOR.fieldbyname('G_TIP').Asstring:='1';

                intTHour := Bases.Query3.FieldByName('TMinute').AsInteger Div 60;
                intTMinute := Bases.Query3.FieldByName('TMinute').AsInteger Mod 60;
                intTHour := intTHour + Bases.Query3.FieldByName('THour').AsInteger;
                camp:=Format( '%d:%d',[intTHour,intTMinute]);

                   cajer:=copy(camp,pos(':',camp)+1,2);
                      if (strtoint(cajer)>=0) and (strtoint(cajer)<10) then
                      camp:=copy(camp,1,pos(':',camp))+'0'+cajer;

               Bases.TMPHOR.fieldbyname('G_HOR').asString:=camp;
               Bases.TMPHOR.Post;
                        Bases.Query3.Next;
               end;
         end;
                     { Ordena el llistat }
               Bases.Query3.close;
               Bases.Query3.sql.clear;
               Bases.Query3.sql.add('select * FROM "'+Bases.TMPHOR.Tablename+'"');
               Bases.query3.sql.add('order by G_CAJ,G_TIP,TPV_FEC,G_HORE');
               Bases.Query3.open;

  if (CheckTex.Checked) then   //calcul hora extra
  begin
    aQRepPEx:=TQRepPEx.Create(Self);
    aQRepPEx.PrinterSettings.PrinterIndex:=ImpLis;
    aQRepPEx.QRLabel7.caption:=caption;
    aQRepPEx.ReportTitle:=caption;
    aQRepPEx.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
              ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));
    aQRepPEx.QRLabel3.caption:=uppercase(Ms(571));
    aQRepPEx.QRLabel4.caption:=uppercase(Ms(197));
    aQRepPEx.QRLabel6.caption:=uppercase(Ms(203));
            if imp then
            begin
            aQRepPEx.Print;
            aQRepPEx.free;
            end
            else
            begin
            aQRepPEx.Preview;
            aQRepPEx.free;
            application.ProcessMessages;
            end;
  end
  else
  begin
    aQRepPres:=TQRepPres.Create(Self);
    aQRepPres.PrinterSettings.PrinterIndex:=ImpLis;
    aQRepPres.QRLabel7.caption:=caption;
    aQRepPres.ReportTitle:=caption;
    aQRepPres.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));
    aQRepPres.QRLabel10.caption:=Uppercase(Ms(78));
    aQRepPres.QRLabel4.caption:=uppercase(Ms(197));
    aQRepPres.QRLabel5.caption:=uppercase(Ms(365));

            if CheckSub.Checked then    { Total = suma Hores }
            aQRepPres.QRExpr6.left:=201;

            if imp then
            begin
            aQRepPres.Print;
            aQRepPres.free;
            end
            else
            begin
            aQRepPres.Preview;
           aQRepPres.free;
            application.ProcessMessages;
            end;
     end;
   Exit;
end;
                             { prepara el llistat }
           Bases.Query3.close;
           Bases.Query3.sql.clear;
           Bases.query3.sql.add('select * FROM "'+Bases.TPVTEMP.Tablename+'"'+'order by TPV_GRU,TPV_DOC');

                  if orden1.ItemIndex=0 then
                   Bases.Query3.SQL.Add(',TPV_FEC,TPV_HOR')
                   else
                     begin
                     if orden1.ItemIndex=1 then
                     Bases.Query3.SQL.Add(',TPV_DES1,TPV_NOM,TPV_FEC,TPV_HOR')
                     else
                     Bases.Query3.SQL.Add(',TPV_DES1,TPV_DES,TPV_FEC,TPV_HOR');
                     end;

           Bases.Query3.open;

                 aQRepMov:=TQRepMov.Create(nil);
                 aQRepMov.PrinterSettings.PrinterIndex:=ImpLis;
                 aQRepMov.Qrlabel7.Caption:=caption;
                 aQRepMov.QRlabel4.Caption:=Ms(197);
                 aQRepMov.QRlabel10.Caption:=Ms(34);
                 aQRepMov.QRlabel6.Caption:=Ms(557);
                 aQRepMov.QRlabel11.Caption:=Ms(125);
                 aQRepMov.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                           ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;

                 if not (checksub.Checked) then
                 begin
                    if checktex.Checked then
                    begin
                        if orden1.ItemIndex=0 then
                        aQRepMov.QRgroup1.Expression:='TPV_DES1'
                        else
                         begin
                            if orden1.ItemIndex=1 then
                            aQRepMov.QRgroup1.Expression:='TPV_NOM'
                            else
                            aQRepMov.QRgroup1.Expression:='TPV_DES';
                        end;
                    end;
                 end
                 else
                 begin
                 aQRepMov.QRBand5.enabled:=False;
                 aQRepMov.QRlabel10.Caption:='';
                 end;

                    if imp then
                    begin
                    aQRepMov.Print;
                    aQRepMov.free;
                    end
                    else
                    begin
                    aQRepMov.Preview; //per Pantalla
		    aQRepMov.free;
	            application.ProcessMessages;
                    end;
end;


procedure TFrmListMov.CreaPRes;
var
horaF,tothora:TDateTime;
begin
 Bases.Query3.open;
         while not Bases.Query3.Eof do
         begin
         Bases.TMPHOR.append;
         Bases.TMPHOR.fieldbyname('G_CLI').asstring:=DGENERAL.TIENDA.fieldbyname('EM_COD').asString;
         Bases.TMPHOR.fieldbyname('G_NOMC').asstring:=DGENERAL.TIENDA.fieldbyname('EM_NOM').asString;
         Bases.TMPHOR.fieldbyname('G_CAJ').asstring:=Bases.Query3.FieldByName('G_COD').asString;
         Bases.TMPHOR.fieldbyname('TPV_FEC').asstring:=Bases.Query3.FieldByName('G_FEC').asString;
         Bases.TMPHOR.fieldbyname('G_HORE').asstring:=Bases.Query3.FieldByName('G_HORE').asString;
         Bases.TMPHOR.fieldbyname('G_HORS').asstring:=Bases.Query3.FieldByName('G_HORS').asString;
         Bases.TMPHOR.fieldbyname('TPV_DES').asstring:=Bases.Query3.FieldByName('G_DES').asString;

             if Bases.Query3.FieldByName('G_HORS').asString<>'' then
             begin
             horaF:= strtotime( Bases.Query3.FieldByName('G_HORS').asString);

             totHora:=  (strtotime( Bases.Query3.FieldByName('G_HORS').asString) - strtotime(Bases.Query3.FieldByName('G_HORE').asString));

               if horaF >= strtotime( '00:00') then
               begin
               totHora:= strtotime( '23:59') - strtotime( Bases.Query3.FieldByName('G_HORE').asString);
               totHora:= totHora+ (  strtotime( Bases.Query3.FieldByName('G_HORS').asString) - strtotime( '00:00') );
               totHora:= totHora+ strtotime( '00:01');
               end;

             Bases.TMPHOR.fieldbyname('G_HOR').asstring:=timetostr(totHora);

                 if copy(Bases.TMPHOR.fieldbyname('G_HOR').asstring,5,1)=':' then
                 Bases.TMPHOR.fieldbyname('G_HOR').asstring:=  copy(Bases.TMPHOR.fieldbyname('G_HOR').asstring,1,4);
             end;

          Bases.TMPHOR.Post;
       Bases.Query3.next;
       end;
end;


procedure TFrmListMov.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
begin
perform(wm_nextdlgctl,0, 0);
key:= #0;
end;
    if (key = #27) then
    close;
end;


procedure TFrmListMov.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnBuscarClick(Sender);

if (Ord(key) = 40) then
perform(wm_nextdlgctl,0, 0);
if (Ord(key) = 38) then
perform(wm_nextdlgctl,1,0);
end;


procedure TFrmListMov.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmListMov.btnSalirClick(Sender: TObject);
begin
 close;
end;


procedure TFrmListMov.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmListMov.btnPantallaClick(Sender: TObject);
begin
 ExecQuery(False);
end;


procedure TFrmListMov.FormCreate(Sender: TObject);
var
i:Integer;
begin
BtnBuscar11.Datasource:=Dgeneral.DataTrab;
BtnBuscar11.Camps.Add('+0 '+Ms(0));
BtnBuscar11.Camps.Add('+1 '+Ms(2));
BtnBuscar11.Camps.Add('+20 '+Ms(498));
BtnBuscar11.Field := Dgeneral.TRABAJADOR.Fields[1];

BtnBuscar1.Datasource:= Dgeneral.DataClitpv;
BtnBuscar1.Camps.Add('+1 '+Ms(0));
BtnBuscar1.Camps.Add('+2 '+Ms(2));
BtnBuscar1.Camps.Add('+0 '+Ms(78));
BtnBuscar1.Field := Dgeneral.CLITPV.Fields[2];
label7.caption:=Ms(0);

Btnbuscar1.caption:=Ms(102);
Btnbuscar11.caption:=Ms(10);

Dgeneral.TpvMov.OPEN;
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do        //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

editdate1.Text:=datetostr(date);
editdate2.Text:=datetostr(date);
Label12.Caption := '';
Label13.Caption := '';

label3.caption:=Ms(197)+' Inicial';
label1.caption:=Ms(197)+' Final';
label4.Caption:=Ms(557);
dbgrid1.Columns[1].title.Caption:=MS(78);

tipo:=frm_general.central;

Case tipo of

1:begin                    //Informe mov.
orden2.Items.add(Ms(228));
orden2.Items.add(Ms(125));
orden2.Items.add(Ms(10));
orden2.ItemIndex:=0;
orden2.Visible:=True;
orden1.Items.add(Ms(197));
orden1.Items.add(Ms(521));
orden1.Items.add(Ms(0));
orden1.ItemIndex:=0;
 label4.caption:=Ms(516);
caption:=Ms(568);
panel5.Visible:=True;
BtnBuscar.Datasource:= Dgeneral.DataTpvMov;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(34));
BtnBuscar.Field := Dgeneral.TPVMOV.Fields[1];
end;

2,4:begin                  //Informe presencia   /tasques

if tipo=2 then           //presencia
begin
CheckTex.caption:='Calcular hora extra';
panel4.Visible:=False;
end
else
begin
orden1.Items.add(Ms(197));
orden1.Items.add(Ms(551));
orden1.Items.add(Ms(557));
orden1.ItemIndex:=0;
caption:=Ms(282)+Ms(551);
Checksub.Visible:=False;
CheckTex.Visible:=False;
end;
end;

3: begin        //Informe missatges
orden1.Visible:=False;
Checksub.Caption:=Ms(561);
CheckTex.Visible:=False;
caption:=Ms(563);
end;

end;

    if tipo<>1 then
    begin
     BtnBuscar.Datasource:= Dgeneral.DataTrab;
     BtnBuscar.Camps.Add('+0 '+Ms(0));
     BtnBuscar.Camps.Add('+1 '+Ms(34));
     BtnBuscar.Field := Dgeneral.TRABAJADOR.Fields[1];
    end;
end;


procedure TFrmListMov.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
Dgeneral.TpvMov.close;
  Action:=Cafree;
end;


procedure TFrmListMov.DBGrid1DblClick(Sender: TObject);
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



procedure TFrmListMov.btnBuscarClick(Sender: TObject);
begin
btnbuscar.SearchBtnClick(Self);
end;

procedure TFrmListMov.EditDate1Exit(Sender: TObject);
begin
label12.caption:=Ms(24+DayofWeek(strTodate(editDate1.text)));
end;

procedure TFrmListMov.EditDate2Exit(Sender: TObject);
begin
label13.caption:=Ms(24+DayofWeek(strTodate(editDate2.text)));
end;

procedure TFrmListMov.BtnTeclaClick(Sender: TObject);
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


procedure TFrmListMov.BtnBuscar1Click(Sender: TObject);
begin
btnbuscar1.SearchBtnClick(Self);
end;

procedure TFrmListMov.Btnbuscar11Click(Sender: TObject);
begin
btnbuscar11.SearchBtnClick(Self);
end;



end.
