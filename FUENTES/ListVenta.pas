unit ListVenta;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, DateUtils,
  ComCtrls, Grids,utils,Printers,QuickRPT, buscar1, DBGrids, variants, Editdate;

type
  TFrmListVenta = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPantalla: TSpeedButton;
    EditDate1: TEditDate;
    Label3: TLabel;
    Label1: TLabel;
    EditDate2: TEditDate;
    btnBuscar: Tbuscar1;
    Panel1: TPanel;
    DBGrid1: TDBGrid;
    Panel7: TPanel;
    BoxSerie: TCheckBox;
    DBserie: TComboBox;
    Label12: TLabel;
    Label13: TLabel;
    CheckCai: TCheckBox;
    Panel4: TPanel;
    Label2: TLabel;
    DbArt: TDBLookupComboBox;
    Checktot: TCheckBox;
    BtnTecla: TSpeedButton;
    CheckSuma: TCheckBox;
    Panel6: TPanel;
    Edit1: TEdit;
    Edit2: TEdit;
    Label5: TLabel;
    Label4: TLabel;
    CheckTie: TCheckBox;
    Checkdia: TCheckBox;
    CheckSal: TCheckBox;
    Panel8: TPanel;
    Label8: TLabel;
    Label9: TLabel;
    Edit5: TEdit;
    Edit6: TEdit;
    Label10: TLabel;
    DBCai: TDBLookupComboBox;
    CheckTic: TCheckBox;
    Edit7: TEdit;
    Label11: TLabel;
    Tarifas: TDBLookupComboBox;
    Label14: TLabel;
    Panel5: TPanel;
    BtnBuscar1: Tbuscar1;
    Label6: TLabel;
    Label7: TLabel;
    Edit3: TEdit;
    Edit4: TEdit;
    Orden: TRadioGroup;
    orden1: TRadioGroup;
    Label15: TLabel;
    Panel9: TPanel;
    BtnAny: TSpeedButton;
    Panel10: TPanel;
    Label16: TLabel;
    DBturno: TDBLookupComboBox;
    CheckBt: TCheckBox;
    DBTip: TDBLookupComboBox;
    Label17: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure btnPantallaClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DbArtKeyPress(Sender: TObject; var Key: Char);
    procedure DBserieKeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure EditDate1Exit(Sender: TObject);
    procedure EditDate2Exit(Sender: TObject);
    procedure Edit1Change(Sender: TObject);
    procedure BtnBuscar1Click(Sender: TObject);
    procedure BtnTeclaClick(Sender: TObject);
    procedure CheckSumaClick(Sender: TObject);
    procedure orden1Click(Sender: TObject);
    procedure OrdenClick(Sender: TObject);
    procedure BtnAnyClick(Sender: TObject);
  private
    { Private declarations }
    tipo:Integer;
    totTi,TotT,tick,total:real;
    anyR,emp1,hora,marca,fecha:String;
    hora_fin,hora_ini:TdateTime;
        procedure ExecQuery(imp:bool);
        procedure CreaHorari;
        procedure GrabaHor;
  public
    { Public declarations }
  end;

var
     FrmListVenta: TFrmListVenta;

implementation

{$R *.DFM}
uses idiomas, QrPantalla, RepHor,
     RepHorS, ArtAny, RepartC, DataBases, DmGeneral, General,RepArtc1;


procedure TFrmListVenta.CreaHorari;
var
hora1,art_alb:String;
total1:real;
trobat,enc:boolean;
begin
while not Bases.Query3.Eof do
begin
   hora:=copy(Bases.Query3.FieldByName('TPV_HOR').asString,1,pos(':',Bases.Query3.FieldByName('TPV_HOR').asString)-1);
if hora<>'' then
begin
hora1:=hora+':00';
hora_ini:=strtotime(hora1);

     if hora='23' then    { no puede sumar ya que sería las 24 h }
     hora_fin:=strtotime('23:59')
     else
     hora_fin:=strtotime( inttostr( strtoint(hora)+1)+':00');

  if (edit1.text<>'') and (edit2.text<>'') or ( CheckCai.Checked)  then
  art_alb:=Bases.Query3.FieldByName('TPV_ART').asString;

  if tipo=3 then
  fecha:=Bases.Query3.FieldByName('TPV_FEC').asString;

  total:=0;
  total1:=0;
  tick:=0;
           enc:=False;
   while (strtotime(Bases.Query3.FieldByName('TPV_HOR').asstring)>=hora_ini)
             and (strtotime(Bases.Query3.FieldByName('TPV_HOR').asstring)<=hora_fin)
             and not (Bases.Query3.Eof) and not (enc) do
    begin
    tick:=tick+1;
    total:=total+ Bases.Query3.FieldByName('TPV_IMP').asFloat;

     if (edit1.text='') and (edit2.text='') then
     total:=total+ Bases.Query3.FieldByName('TPV_TMON').asFloat;

     if (edit1.text<>'') and (edit2.text<>'') then
     total1:=total1+ Bases.Query3.FieldByName('TPV_CAN').asFloat;

                  Bases.Query3.next;

        if (edit1.text<>'') and (edit2.text<>'') or (CheckCai.Checked) then
          if Bases.Query3.FieldByName('TPV_ART').asstring<>art_alb then
          enc:=True;

          if tipo=3 then
           if Bases.Query3.FieldByName('TPV_FEC').asString<>fecha then
           enc:=True;
    end;

         if tipo=3 then
         GrabaHor
         else
         begin
             if not CheckTie.Checked then    //detall botigues
             emp1:='0';

             if (edit1.text<>'') and (edit2.text<>'') or (checkCai.Checked) then
             trobat:= Bases.TpvTemp.locate('TPV_TERM'+';'+'TPV_ART'+';'+'TPV_GRU',vararrayof([emp1,art_alb,hora]),[])
             else
             trobat:= Bases.TpvTemp.locate('TPV_TERM'+';'+'TPV_GRU',vararrayof([emp1,hora]),[]);

               if trobat then
                Bases.TpvTemp.edit
                else
                begin
                Bases.TpvTemp.append;
                Bases.TpvTemp.fieldbyname('TPV_IMP').asfloat:=0;
                Bases.TpvTemp.FieldByName('TPV_CAN').asfloat:=0;
                Bases.TpvTemp.FieldByName('TPV_PRE').asfloat:=0;
                Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:='2';
                end;
          Bases.TpvTemp.FieldByName('TPV_GRU').asString:=COPY(timetostr(hora_ini),1,pos(':',timetostr(hora_ini))-1);

                if hora_fin=strtotime('23:59') then
                Bases.TpvTemp.FieldByName('TPV_DOC').asString:='00'
                else
                Bases.TpvTemp.FieldByName('TPV_DOC').asString:=COPY(timetostr(hora_fin),1,pos(':',timetostr(hora_fin))-1);;

                Bases.TpvTemp.FieldByName('TPV_HOR').asstring:=Bases.TpvTemp.FieldByName('TPV_GRU').asString;
                Bases.TpvTemp.FieldByName('TPV_ANY').asstring:=Bases.TpvTemp.FieldByName('TPV_DOC').asString;
                Bases.TpvTemp.FieldByName('TPV_CAN').asfloat:= Bases.TpvTemp.FieldByName('TPV_CAN').asfloat+tick;
                      Bases.TpvTemp.fieldbyname('TPV_CAN').asString:= FloattostrF( Bases.TpvTemp.fieldbyname('TPV_CAN').asfloat,ffFixed,12, 2);
                Bases.TpvTemp.FieldByName('TPV_IMP').asfloat:=Bases.TpvTemp.FieldByName('TPV_IMP').asfloat+total;
                      Bases.TpvTemp.fieldbyname('TPV_IMP').asString:= FloattostrF( Bases.TpvTemp.fieldbyname('TPV_IMP').asfloat,ffFixed,12, 2);
                Bases.TpvTemp.FieldByName('TPV_ART').asstring:=art_alb;

                Bases.TpvTemp.FieldByName('TPV_PRE').asfloat:=Bases.TpvTemp.FieldByName('TPV_PRE').asfloat+total1;
                Bases.TpvTemp.fieldbyname('TPV_PRE').asString:= FloattostrF( Bases.TpvTemp.fieldbyname('TPV_PRE').asfloat,ffFixed,12, 2);
                Bases.TpvTemp.fieldbyname('TPV_TERM').asString:=emp1;
                Bases.TpvTemp.fieldbyname('TPV_NOM').asString:=dgeneral.TIENDA.fieldbyname('EM_NOM').asString;
                Bases.TpvTemp.post;

           totT:=totT+total;
           totTi:=totTi+ticK;
        end;
    end
    else
    Bases.Query3.Next;   //hora<>''
  end;
                           //horari
    if (tipo=2) and  not (CheckCai.Checked)  and (edit1.text='') and (edit2.text='') then
    begin                       // Calcula el %
        Bases.TpvTemp.First;
         while not Bases.TpvTemp.Eof do
         begin
             try
             Bases.TpvTemp.Edit;
             Bases.TpvTemp.fieldbyname('TPV_IMP1').asString:= FloatToStrF( ((Bases.TpvTemp.fieldbyname('TPV_IMP').asfloat/totT)*100),ffFixed, 10,2);
             Bases.TpvTemp.fieldbyname('TPV_PRE').asString:=FloatToStrF( ((Bases.TpvTemp.fieldbyname('TPV_CAN').asfloat/(totTi))*100),ffFixed,10,2);
             Bases.TpvTemp.Post;
             except
             end;
        Bases.TpvTemp.next;
        end;
    end;
end;



procedure TFrmListVenta.GrabaHor;
var
dia:string;
begin
dia:= inttostr( DayofWeek(strtodate(fecha)) );
if dia='1' then
dia:='7'
else
dia:=inttostr(strtoint(dia)-1);

if not CheckTie.Checked then    //detall botigues
emp1:='0';

if not Bases.TMPHOR.locate('TPV_TEN'+';'+'TPV_GRU',vararrayof([emp1,hora]),[]) then
Bases.TMPHOR.append
else
Bases.TMPHOR.edit;

Bases.TMPHOR.FieldByName('TPV_TEN').asString:=emp1;
Bases.TMPHOR.FieldByName('TPV_DES').asString:=dgeneral.TIENDA.fieldbyname('EM_NOM').asString;

Bases.TMPHOR.FieldByName('TPV_GRU').asString:=COPY(timetostr(hora_ini),1,pos(':',timetostr(hora_ini))-1);
Bases.TMPHOR.FieldByName('TPV_HOR').asstring:=Bases.TMPHOR.FieldByName('TPV_GRU').asString;
                if hora_fin=strtotime('23:59') then
                Bases.TMPHOR.FieldByName('TPV_DOC').asString:='00'
                else
                Bases.TMPHOR.FieldByName('TPV_DOC').asString:=COPY(timetostr(hora_fin),1,pos(':',timetostr(hora_fin))-1);
Bases.TMPHOR.FieldByName('TPV_HORF').asstring:=Bases.TMPHOR.FieldByName('TPV_DOC').asString;

Bases.TMPHOR.FieldByName('TPV_CAN'+dia).asfloat:=Bases.TMPHOR.FieldByName('TPV_CAN'+dia).asfloat+tick;
Bases.TMPHOR.FieldByName('TPV_IMP'+dia).asfloat:=Bases.TMPHOR.FieldByName('TPV_IMP'+dia).asfloat+total;
Bases.TMPHOR.fieldbyname('TPV_IMP'+dia).asString:= FloattostrF( Bases.TMPHOR.fieldbyname('TPV_IMP'+dia).asfloat,ffFixed,12, 2);
Bases.TMPHOR.post;
end;


procedure TFrmListVenta.ExecQuery(imp:bool);
var
aQRepArtC1:TQRepArtC1;
aQRepArt:TQRepArt;
aQRepHor:TQRepHor;
aQRepHorS:TQRepHorS;
tienda,art_alb,fecha,camp:string;
 Year, Month, Day: Word;
 Present: TDateTime;
dias,l:Integer;
hay_dato,trobat:boolean;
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
totT:=0;
totTi:=0;

if tipo=3 then
begin
Bases.TMPHOR.close;
Bases.TMPHOR.EmptyTable;
Bases.TMPHOR.Open;

    if (strtodate(Editdate2.Text)-strtodate(Editdate1.Text) >7)
       or (DayofWeek(strtodate(EditDate1.Text))<>2) then
    begin
    Missatge(Ms(572)+ ' de '+Ms(26)+' a '+Ms(25), Ms(105), Application, mb_ok+mb_iconHand);
    Exit;
    end;
end;

 Bases.TpvTemp.close;
 Bases.TpvTemp.EmptyTable;
 Bases.TpvTemp.Open;

   Screen.Cursor := crHourGlass;

for L:=1 to BtnAny.Tag do
begin
     dgeneral.TIENDA.First;
while not (dgeneral.TIENDA.eof) do   {hay sel}
begin
emp1:=dgeneral.TIENDA.fieldbyname('EM_COD').asString;
if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI') and (FileExists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db'))  then
begin
Bases.Query3.close;
Bases.Query3.sql.clear;

if tipo=1 then           // Informe Articles
begin
   if orden1.ItemIndex<>0 then          //Per Article/Abono
   begin
     if (checktot.Checked) and not (CheckSuma.Checked) then
     Bases.Query3.sql.add('SELECT TPV_ART,TPV_DES,SUM(TPV_CAN) as TPV_CAN,SUM(TPV_IMP) as TPV_IMP')
     else
      if checkSuma.Checked then
      Bases.Query3.sql.add('SELECT TPV_ART,TPV_DES,TPV_PRE,TPV_CAN,TPV_IMP')
      else
      Bases.Query3.sql.add('SELECT TPV_ART,TPV_DES,TPV_PRE,SUM(TPV_CAN) as TPV_CAN,SUM(TPV_IMP) as TPV_IMP')
   end
   else                                 { Per Grup Venda }
   Bases.Query3.sql.add('SELECT TPV_GRU as TPV_ART,SUM(TPV_CAN) as TPV_CAN,SUM(TPV_IMP) as TPV_IMP');

     if (orden1.ItemIndex=3) then  // Informe Articles  PER g.CAIXA
     Bases.Query3.sql.add(',TPV_GCAI');;

       if orden.ItemIndex=4  then        // Per Caixer
       Bases.Query3.sql.add(',TPV_CAI');

       if Checkdia.checked then                // Per DIES
       Bases.Query3.sql.add(',TPV_FEC');

       if CheckTic.checked then               // Per Nº tiquets
       Bases.Query3.sql.add(',TPV_Z,TPV_DOC');

       if (L=2) then   //Comparar
       Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+anyR+'\T21LIN.db"')
       else
       Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21LIN.db"');
end
else                     // Informe Horari
   begin
        if (edit1.text<>'') and (edit2.text<>'') then  //Per Article
        begin
        Bases.Query3.sql.add('SELECT SUM(TPV_IMP) as TPV_imp, SUM(TPV_CAN) as TPV_CAN,tpv_art,TPV_DES,TPV_HOR');
        Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21LIN.db"');
        end
        else                                           //Per hores
        begin
        Bases.Query3.sql.add('SELECT TPV_TOT as TPV_IMP,TPV_TMON,TPV_HOR');
           if tipo=3 then   //no suma
           Bases.Query3.sql.add(',TPV_FEC');

           if checkCai.checked then
           Bases.Query3.sql.add(',TPV_CAI as TPV_ART');
        Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db"');
        end;
   end;

if (L=2) then   //Comparar
begin
    if (FrmArtAny.edit7.text<>'') and (FrmArtAny.edit8.text<>'') then  //Informe Articles
    begin
    Bases.Query3.sql.add('WHERE TPV_Z>='+FrmArtAny.edit7.Text);
    Bases.Query3.sql.add('AND TPV_Z<='+FrmArtAny.edit8.Text);
    end
    else
    begin
    Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(FrmArtAny.editDate5.text))+'")');
    Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(FrmArtAny.editDate6.text))+'")');
    end;
        if (FrmArtAny.edit1.text<>'') then
        Bases.Query3.sql.add('AND TPV_TERM='+FrmArtAny.edit1.Text);
end
else
begin
    if (edit5.text<>'') and (edit6.text<>'') then    //Informe Articles
    begin
    Bases.Query3.sql.add('WHERE TPV_Z>='+edit5.Text);
    Bases.Query3.sql.add('AND TPV_Z<='+edit6.Text);
    end
    else
    begin
    Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
    Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
    end;
        if (Edit7.text<>'') then
        Bases.Query3.sql.add('AND TPV_TERM='+edit7.Text);
end;

if (tipo=1) or (tipo=2) and (edit1.text<>'') and (edit2.text<>'') then
Bases.Query3.sql.add('AND TPV_CAN<>0');

if (tipo=1) and not (CheckBt.checked) then
Bases.Query3.sql.add('AND TPV_IMP<>0');

        if not (BoxSerie.Checked) then
        Bases.Query3.sql.add('AND (TPV_TEN'+'='''+Dbserie.text+''')');

        if (tipo=1) and (dbart.text<>'') and (orden1.ItemIndex=1) then
        Bases.Query3.sql.add('AND TPV_GRU='+inttostr(dbart.KeyValue));

        if (tipo=1) and (dbCai.text<>'') and (orden1.ItemIndex=1) then
        Bases.Query3.sql.add('AND TPV_GCAI='+inttostr(dbCai.KeyValue));

        if (dbTurno.text<>'') then
        Bases.Query3.sql.add('AND TPV_TUR='+inttostr(dbTurno.KeyValue));

        if (Edit1.text<>'') and (Edit2.Text<>'') then
        begin
        Bases.Query3.sql.add('AND TPV_ART>='+edit1.Text);
        Bases.Query3.sql.add('AND TPV_ART<='+edit2.Text);
        end;

        if (Orden.ItemIndex=4) and (Edit3.text<>'') and (Edit4.Text<>'') then { Per Caixer }
        begin
        Bases.Query3.sql.add('AND TPV_CAI>='+edit3.Text);
        Bases.Query3.sql.add('AND TPV_CAI<='+edit4.Text);
        end;


if (tipo=2) or (tipo=3) then          // Informe horario
begin
    if (edit1.text<>'') and (edit2.text<>'') then
    begin
       if not (CheckSal.checked) then
       Bases.Query3.sql.add('AND TPV_IMP<>0');
    Bases.Query3.SQL.Add('GROUP BY tpv_art,TPV_DES,TPV_HOR');
    Bases.Query3.SQL.Add('Order by TPV_ART,TPV_HOR')
    end
    else
    begin
       if not (CheckSal.checked) then
       Bases.Query3.sql.add('AND TPV_TOT<>0');
       if CheckCai.Checked then
       Bases.Query3.SQL.Add('Order by TPV_CAI,TPV_HOR')
       else
       Bases.Query3.SQL.Add('Order by TPV_HOR');
    end;
end
else                                      // Informe Artículos
  begin
     if orden1.ItemIndex=2 then          // Abonaments
     Bases.Query3.sql.add('AND TPV_CAN<0');

     if (tarifas.KeyValue<>'0') and (tarifas.KeyValue<>null) then
     Bases.Query3.sql.add('AND (TPV_SER'+'='''+ inttostr(tarifas.KeyValue)+''')');

      if orden1.ItemIndex<>0 then  {Por ARTICULO}
      begin
              if not checkSuma.Checked then
              begin
                 if checktot.Checked then
                 Bases.Query3.sql.add('GROUP BY TPV_ART,TPV_DES')
                 else
                 Bases.Query3.sql.add('GROUP BY TPV_ART,TPV_DES,TPV_PRE');
              end;
      end
      else
      Bases.Query3.SQL.Add('GROUP BY TPV_GRU');     //Por Grupo

         if (orden1.ItemIndex=3) then  // Informe Articles PER g.CAIXA
         Bases.Query3.sql.add(',TPV_GCAI');

          if orden.ItemIndex=4 then
          Bases.Query3.sql.add(',TPV_CAI');

          if (CheckTic.checked) and not (checkSuma.Checked)then  // Per Nº tiquets
          Bases.Query3.sql.add(',TPV_Z,TPV_DOC');

          if (checkdia.Checked) and not (CheckSuma.Checked) then
          Bases.Query3.sql.add(',TPV_FEC');
  end;

    Bases.Query3.open;         // PASA LOS DATOS AL ALBTMP

    if (tipo=2) or (tipo=3) then   // Horari
    CreaHorari
    else
    begin                    // Informe Articles
    tienda:='9999';
    fecha:=datetostr(date);
         while not Bases.Query3.Eof do
         begin
         art_Alb:= Bases.Query3.fieldbyname('TPV_ART').asString;

          if (art_alb<>'') then
          Dgeneral.ARTICULO.locate('ART_COD',art_alb,[]);

          if (art_alb<>'') and (DBtip.KeyValue='0') or (art_alb<>'') and (DBtip.KeyValue=null)
             or (art_alb<>'') and (DBtip.KeyValue<>'0') and (DBtip.KeyValue<>null) and (Dgeneral.ARTICULO.fieldbyname('ART_MOD').asstring=DBtip.KeyValue) then
          begin
                                                               // detall articles pes
           if (checksuma.checked) and (Dgeneral.ARTICULO.fieldbyname('ART_PES').AsBoolean)
                or not (checksuma.checked) then
           begin
           trobat:=False;

                if Checktie.checked then
                tienda:=emp1;
                if Checkdia.checked then
                fecha:=Bases.Query3.fieldbyname('TPV_FEC').asString;

            if not (CheckSuma.Checked) and not (Checktic.Checked) then  // detalle Artículos Peso
            begin
                if (orden.ItemIndex<>4) then    // Per article
                begin
                   if (checktot.Checked) or (orden1.ItemIndex=0) or (orden1.ItemIndex=3) then   //Suma Articles Preus Diferents
                   trobat:= Bases.TpvTemp.locate('TPV_NUM'+';'+'TPV_ART'+';'+'TPV_FEC',vararrayof([tienda,Bases.Query3.fieldbyname('TPV_ART').asstring,fecha]),[])
                   else
                   trobat:= Bases.TpvTemp.locate('TPV_NUM'+';'+'TPV_ART'+';'+'TPV_PRE'+';'+'TPV_FEC',vararrayof([tienda,Bases.Query3.fieldbyname('TPV_ART').asstring,Bases.Query3.fieldbyname('TPV_PRE').asfloat,fecha]),[])
                end
                else
                begin                             //Per CAIXER
                   if orden.ItemIndex=4 then
                   trobat:= Bases.TpvTemp.locate('TPV_NUM'+';'+'TPV_ART'+';'+'TPV_CAI'+';'+'TPV_FEC',vararrayof([tienda,Bases.Query3.fieldbyname('TPV_ART').asstring,Bases.Query3.fieldbyname('TPV_CAI').asString,fecha]),[])
                   else
                   trobat:= Bases.TpvTemp.locate('TPV_NUM'+';'+'TPV_ART'+';'+'TPV_FEC',vararrayof([tienda,Bases.Query3.fieldbyname('TPV_ART').asstring,fecha]),[]);
                end;
             end;

              if trobat then
              Bases.TpvTemp.edit
              else
              Bases.TpvTemp.append;

              Bases.TpvTemp.fieldbyname('TPV_ART').asstring:=Bases.Query3.fieldbyname('TPV_ART').asstring;

              if (orden1.ItemIndex=3) then  // Informe Articles
              Bases.TpvTemp.FieldByName('TPV_GCAI').asString:=Bases.Query3.fieldbyname('TPV_GCAI').asstring;

              if (orden.ItemIndex=4) then      //Per Caixer
              Bases.TpvTemp.FieldByName('TPV_CAI').asString:=Bases.Query3.fieldbyname('TPV_CAI').asstring;

              if (orden1.ItemIndex=0) then     // Per Grup Venda, Graba el nom del grup
              begin
              DGeneral.GART.Locate('G_COD',Bases.TpvTemp.fieldbyname('TPV_ART').asstring,[]);
              Bases.TpvTemp.fieldbyname('TPV_des').asstring:=DGeneral.GART.fieldbyname('G_DES').asstring;
              end
              else
              Bases.TpvTemp.fieldbyname('TPV_DES').asstring:=Bases.Query3.fieldbyname('TPV_DES').asstring;

                if L=1 then
                begin
                  if not (checktot.Checked) and (orden1.ItemIndex<>0) then
                  Bases.TpvTemp.fieldbyname('tpv_pre').asfloat:=Bases.Query3.fieldbyname('TPV_PRE').asfloat;
                Bases.TpvTemp.fieldbyname('tpv_imp').asfloat:=Bases.TpvTemp.fieldbyname('tpv_imp').asfloat+Bases.Query3.fieldbyname('TPV_IMP').asfloat;
                Bases.TpvTemp.fieldbyname('tpv_can').asfloat:=Bases.TpvTemp.fieldbyname('TPV_CAN').asfloat+Bases.Query3.fieldbyname('TPV_CAN').asfloat;
                end
                else
                begin                //Comparar
                   if not (checktot.Checked) and (orden1.ItemIndex<>0) then
                   Bases.TpvTemp.fieldbyname('tpv_pre1').asfloat:=Bases.Query3.fieldbyname('TPV_PRE').asfloat;
                Bases.TpvTemp.fieldbyname('tpv_imp1').asfloat:=Bases.TpvTemp.fieldbyname('tpv_imp1').asfloat+Bases.Query3.fieldbyname('TPV_IMP').asfloat;
                Bases.TpvTemp.fieldbyname('tpv_can1').asfloat:=Bases.TpvTemp.fieldbyname('TPV_CAN1').asfloat+Bases.Query3.fieldbyname('TPV_CAN').asfloat;
                end;

              Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:=tienda;
              Bases.TpvTemp.FieldByName('TPV_TEN').asString:=emp1;
              Bases.TpvTemp.fieldbyname('TPV_DES1').asstring:=dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
              Bases.TpvTemp.fieldbyname('TPV_FEC').asstring:=fecha;

                if (Checktic.Checked) then
                begin
                Bases.TpvTemp.fieldbyname('TPV_Z').asstring:=Bases.Query3.fieldbyname('TPV_Z').asstring;
                Bases.TpvTemp.fieldbyname('TPV_DOC').asstring:=Bases.Query3.fieldbyname('TPV_DOC').asstring;
                end;

                  if (orden1.ItemIndex=0) then    // Per Grup Venda, Graba el nom del grup
                  begin
                  DGeneral.Gart.Locate('G_COD',Bases.TpvTemp.fieldbyname('TPV_ART').asstring,[]);
                  Bases.TpvTemp.fieldbyname('TPV_DES').asstring:= DGeneral.GART.fieldbyname('G_DES').asstring;
                  end;
                     Bases.TpvTemp.post;
             end;
           end;          //art_alb <> ''
            Bases.Query3.next;
       end;
     end;

        if not (Checktie.checked) and (L<>2) then   //L Comparar
        begin
        Bases.TpvTemp.append;
        Bases.TpvTemp.fieldbyname('TPV_DES').asstring:=dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
             if tipo=1  then  //Informe Articles
             Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:=emp1
             else
             Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:='1';
        Bases.TpvTemp.post;
        end;

 end;
    dgeneral.TIENDA.next;
end;                      //while

end;   //For Comparar

          if (tipo=1) and not (Checktie.checked) then
          begin
          Bases.TpvTemp.append;
          Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:='9998';
          Bases.TpvTemp.post;
          end;

       Bases.Query3.close;
       Bases.Query3.sql.clear;

       if tipo=3 then
       Bases.Query3.sql.add('select * FROM "'+Bases.TMPHOR.Tablename+'"'+'order by TPV_TEN,TPV_GRU')
       else
       begin
       Bases.Query3.sql.add('select * FROM "'+Bases.TPVTEMP.Tablename+'"'+'order by TPV_TERM,TPV_NUM,');

       if (orden1.ItemIndex=3) then
       Bases.Query3.sql.add('TPV_GCAI,');

         if (tipo=1) and (checkdia.Checked) then     //Detalle fecha
         Bases.Query3.sql.add('TPV_FEC,');

                case Orden.itemindex of
            	0: Bases.Query3.SQL.Add('TPV_ART');
            	1: Bases.Query3.SQL.Add('TPV_DES');
                2: Bases.Query3.SQL.Add('TPV_CAN desc');
                3: Bases.Query3.SQL.Add('TPV_IMP desc');
            	4: Bases.Query3.SQL.Add('TPV_CAI,TPV_ART');
        	end;

           if (tipo=2)  then            // Informe horario - ORDENAS POR HORA
           Bases.Query3.sql.add(',TPV_GRU');
        end;

    Bases.Query3.open;
 Screen.Cursor := crDefault;
 
if tipo=3 then                 // Informe horario semanal
begin
aQRepHorS:=TQRepHorS.Create(Self);
aQRepHorS.PrinterSettings.PrinterIndex:=ImpLis;

aQRepHorS.QRLabel2.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                     ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));
aQRepHorS.QRLabel1.caption:=mS(572);

if Boxserie.checked then
aQRepHorS.Qrlabel1.Caption:=aQRepHorS.Qrlabel1.Caption+' - Total'
else
if Dbserie.Text='B' then
aQRepHorS.Qrlabel1.Caption:=aQRepHorS.Qrlabel1.Caption+' - B';

if checktie.Checked then
aQRepHorS.QrDBtext9.Enabled:=True;

Present:=strtodate(EditDate1.Text);

        DecodeDate(Present, Year, Month, Day);
aQRepHorS.QRLabel11.caption:=mS(26)+'  '+(IntToStr(Day));
        DecodeDate(Present+1, Year, Month, Day);
aQRepHorS.QRLabel12.caption:=mS(27)+'  '+(IntToStr(Day));
        DecodeDate(Present+2, Year, Month, Day);
aQRepHorS.QRLabel7.caption:=mS(28)+'  '+(IntToStr(Day));
        DecodeDate(Present+3, Year, Month, Day);
aQRepHorS.QRLabel10.caption:=mS(29)+'  '+(IntToStr(Day));
        DecodeDate(Present+4, Year, Month, Day);
aQRepHorS.QRLabel4.caption:=mS(30)+'  '+(IntToStr(Day));
        DecodeDate(Present+5, Year, Month, Day);
aQRepHorS.QRLabel5.caption:=mS(31)+'  '+(IntToStr(Day));
        DecodeDate(Present+6, Year, Month, Day);
aQRepHorS.QRLabel6.caption:=mS(25)+'  '+(IntToStr(Day));

            if imp then
            begin
            aQRepHorS.Print;
            aQRepHorS.free;
            end
            else
            begin
            aQRepHorS.Preview;
            aQRepHorS.free;
            application.ProcessMessages;
            end;
Exit;
end;

 if tipo=2 then                 { Informe horario }
 begin
   aQRepHor:=TQRepHor.Create(Self);
   aQRepHor.PrinterSettings.PrinterIndex:=ImpLis;
   aQRepHor.QRLabel1.caption:='Informe '+Ms(571);
   aQRepHor.ReportTitle:=Ms(571);
   aQRepHor.QRLabel2.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                     ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));
   aQRepHor.QRLabel10.caption:=Ms(203);
          if Boxserie.checked then
          aQRepHor.Qrlabel2.Caption:=aQRepHor.Qrlabel2.Caption+' - Total'
          else
          if Dbserie.Text='B' then
          aQRepHor.Qrlabel2.Caption:=aQRepHor.Qrlabel2.Caption+' - B';
   aQRepHor.QRLabel3.caption:=mS(571);

        if Checktie.Checked then
          aQRepHor.QRgroup2.Enabled:=True;

        if (edit1.text<>'') and (edit2.text<>'') or (CheckCai.Checked) then
        begin
        aQRepHor.QRLabel12.caption:='';
        aQRepHor.QRgroup1.Enabled:=True;
        aQRepHor.QRExpr4.Enabled:=True;
              if (edit1.text='') and (edit2.text='') then
              aQRepHor.QRDBtext4.Tag:=1
              else
              begin
                aQRepHor.QRLabel12.caption:=mS(200);
                aQRepHor.QRLabel11.caption:='';
                aQRepHor.QRExpr3.Expression:='';
                aQRepHor.QRExpr7.Expression:='';
              end;
        end;
            if imp then
            begin
            aQRepHor.Print;
            aQRepHor.free;
            end
            else
            begin
            aQRepHor.Preview;
            aQRepHor.free;
            application.ProcessMessages;
            end;
 Exit;
 end;

     if BtnAny.Tag=1 then               // Informe d'Articles
     begin
     aQRepArt:=TQRepArt.Create(Self);
     aQRepArt.PrinterSettings.PrinterIndex:=ImpLis;
     aQRepArt.QRLabel1.caption:=Ms(124);
     aQRepArt.QRLabel7.caption:=caption;
     aQRepArt.ReportTitle:=caption;

     if CheckTic.checked then
     begin
     aQRepArt.QRLabel6.enabled:=True;
     aQRepArt.QRLabel9.enabled:=True;
     aQRepArt.QRExpr8.enabled:=True;
     end;

    if (edit5.text<>'') and (edit6.text<>'') then    //Informe Articles Per Z
    aQRepArt.QRLabel1.caption:='De Z '+edit5.text +' a  Z '+edit6.text
    else
    aQRepArt.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
              ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));

     aQRepArt.QRLabel10.caption:= '';
    if orden1.itemindex=1 then
    aQRepArt.QRLabel10.caption:= Dbart.text+' '+DbCai.Text+' '+DbTip.Text;

        if Boxserie.checked then
        aQRepArt.Qrlabel7.Caption:=aQRepArt.Qrlabel7.Caption+' - Total'
        else
        if Dbserie.Text='B' then
        aQRepArt.Qrlabel7.Caption:=aQRepArt.Qrlabel7.Caption+' - B';

     if (tarifas.KeyValue<>'0') and (tarifas.KeyValue<>null) then   //per tarifa
     aQRepArt.QRLabel7.caption:=aQRepArt.QRLabel7.caption+' Tarifa '+inttostr(tarifas.KeyValue);

     if (dbTurno.text<>'')  then
     aQRepArt.QRLabel7.caption:=aQRepArt.QRLabel7.caption+' '+dbTurno.Text;
 
     aQRepArt.QRLabel4.caption:=mS(94);
     aQRepArt.QRLabel3.caption:=mS(200);

       if orden1.ItemIndex=0 then       // Per Grup
       begin
       aQRepArt.QRExpr4.Expression:='';
       aQRepArt.QRLabel4.caption:=mS(64);
       aQRepArt.QRLabel5.caption:='';
       end;

          if (orden.ItemIndex=4) or  (orden1.ItemIndex=3) then
          begin
          aQRepArt.QRGroup1.Enabled:=True;
          aQRepArt.QRGroup1.FooterBand:=aQRepArt.QrBand3;  //No tocar

               if (orden1.ItemIndex=3) then  //Per G.caixa
               begin
               aQRepArt.QRGroup1.Expression:='TPV_GCAI';
               aQRepArt.QRdbText1.DataField:='TPV_GCAI';
               end;
          end;

          if CheckSuma.checked then    // Per pes
          begin
          aQRepArt.QRGroup3.Enabled:=True;
          aQRepArt.QRBand6.Enabled:=True;
          end;

          if Checktie.checked then    //No tocar
          begin
          aQRepArt.QRGroup2.Expression:='TPV_NUM';
          aQRepArt.QRGroup2.Enabled:=True;
          aQRepArt.QRBand5.Enabled:=True;
          end;

          if Checkdia.Checked  then   // Detall Data
          aQRepArt.QRExpr8.Enabled:=True;

          if Checksal.Checked  then   // Salt Pàgina
          aQRepArt.QRGroup2.ForceNewPage:=True;

            if imp then
            begin
            aQRepArt.Print;
            aQRepArt.free;
            end
            else
            begin
            aQRepArt.Preview;
            aQRepArt.free;
            application.ProcessMessages;
            end;
     end
     else                         //Comparativa Artículos
     begin
     aQRepArtC1:=TQRepArtC1.Create(Self);
     aQRepArtc1.PrinterSettings.PrinterIndex:=ImpLis;
     aQRepArtC1.QRLabel1.caption:=Ms(124);
     aQRepArtC1.QRLabel7.caption:=caption;
     aQRepArtC1.ReportTitle:=caption;

        if Boxserie.checked then
        aQRepArtC1.Qrlabel7.Caption:=aQRepArtC1.Qrlabel7.Caption+' - Total'
        else
        if Dbserie.Text='B' then
        aQRepArtC1.Qrlabel7.Caption:=aQRepArtC1.Qrlabel7.Caption+' - B';

     if (edit5.text<>'') and (edit6.text<>'') then                //Informe Articles Per Z
     begin
     aQRepArtC1.QRLabel1.caption:='De Z '+edit5.text+' a  Z '+edit6.text;
     aQRepArtC1.QRLabel5.caption:='De Z '+FrmArtAny.edit7.text+' a  Z '+FrmArtAny.edit8.text;
     end
     else
     begin
     aQRepArtC1.QRLabel1.caption:=editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                     ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;
     aQRepArtC1.QRLabel5.caption:=FrmArtAny.editDate5.text+'  al '+FrmArtAny.editDate6.text;
     end;

      if orden1.itemindex=1 then
      aQRepArtC1.QRLabel5.caption:= aQRepArtC1.QRLabel5.caption+' '+Dbart.text+' '+DbCai.Text+' '+DbTip.Text;

      if (tarifas.KeyValue<>'0') and (tarifas.KeyValue<>null) then
      aQRepArtC1.QRLabel7.caption:=aQRepArtC1.QRLabel7.caption+' Tarifa '+inttostr(tarifas.KeyValue);

     aQRepArtC1.QRLabel4.caption:=mS(94);
     aQRepArtC1.QRLabel3.caption:=copy(MS(200),1,4)+'. '+any_Act;
     aQRepArtC1.QRLabel6.caption:=copy(MS(200),1,4)+'. '+anyR;

       if orden1.ItemIndex=0 then       // Per Grup
       aQRepArtC1.QRLabel4.caption:=mS(61);

          if orden.ItemIndex=4 then    // Per CAIXER
          begin
          aQRepArtC1.QRGroup1.Enabled:=True;
          aQRepArtC1.QRGroup1.FooterBand:=aQRepArtC1.QrBand3;  //No tocar
          end;

          if CheckSuma.checked then    // Per pes
          begin
          aQRepArtC1.QRGroup3.Enabled:=True;
          aQRepArtC1.QRBand6.Enabled:=True;
          end;

          if Checktie.checked then    //No tocar
          begin
          aQRepArtC1.QRGroup2.Expression:='TPV_NUM';
          aQRepArtC1.QRGroup2.Enabled:=True;
          aQRepArtC1.QRBand5.Enabled:=True;
          end;

          if Checkdia.Checked  then   // Detall Data
          aQRepArtC1.QRExpr8.Enabled:=True;

          if Checksal.Checked  then   // Salt Pàgina
          aQRepArtC1.QRGroup2.ForceNewPage:=True;

       if (orden1.ItemIndex=3) then  // Informe Articles
       begin
       aQRepArtC1.QRGroup1.Enabled:=True;
       aQRepArtC1.QRGroup1.Expression:='TPV_GCAI';
       aQRepArtC1.QRdbText1.DataField:='TPV_GCAI';
       end;

            if imp then
            begin
            aQRepArtC1.Print;
            aQRepArtC1.free;
            end
            else
            begin
            aQRepArtC1.Preview;
            aQRepArtC1.free;
            application.ProcessMessages;
            end;

     end;
BtnAny.Tag:= 1;
panel9.Color:=clBtnFace;
end;


procedure TFrmListVenta.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
    if (key = #27) then
    close;
end;


procedure TFrmListVenta.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ORD(key)=113) then
begin
  if(Edit1.Focused) or (Edit2.Focused) then
  btnBuscarClick(Sender);

   if(Edit3.Focused) or (Edit4.Focused) then
   btnBuscar1Click(Sender);
end;


 if key=116 then  //f5
 begin
 panel7.visible:=not(panel7.visible);
     if Panel7.visible then
     BoxSerie.setfocus;
 end;
end;


procedure TFrmListVenta.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmListVenta.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmListVenta.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmListVenta.btnPantallaClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmListVenta.FormCreate(Sender: TObject);
var
n:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for n:=0 to Printer.Printers.Count-1 do        //Busca per nom
  if copy(trim(Printer.Printers.Strings[n]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=n;

editdate1.Text:=datetostr(date);
editdate2.Text:=datetostr(date);
Label12.Caption := '';
Label13.Caption := '';
label7.caption:=Ms(557);
label3.caption:=Ms(197)+' Inicial';
label1.caption:=Ms(197)+' Final';
dbgrid1.Columns[1].title.Caption:=Ms(78);
label17.caption:=Ms(524);

BtnBuscar.Datasource:= Dgeneral.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+2 '+Ms(2));
BtnBuscar.Field := Dgeneral.Articulo.Fields[2];

BtnBuscar1.Datasource:= Dgeneral.DataTRAB;
BtnBuscar1.Camps.Add('+0 '+Ms(0));
BtnBuscar1.Camps.Add('+1 '+Ms(34));
BtnBuscar1.Field := Dgeneral.TRABAJADOR.Fields[1];

label4.caption:=Ms(94)+' Inicial';
label5.caption:=Ms(94)+' Final';
label2.caption:=Ms(64);
label10.caption:=Ms(316);
label16.caption:=Ms(612);
checktie.Caption:=Ms(518)+' '+Ms(73);
checktot.Caption:=Ms(585);
checkCai.Caption:=Ms(557);
checkSuma.Caption:=Ms(458)+' '+Ms(73);
checkdia.Caption:=Ms(186)+' '+Ms(73);
checksal.Caption:=Ms(137);
checkTIC.Caption:=Ms(154)+' Nº Tiquet';
checkBt.Caption:=Ms(444);
orden.Items.add(Ms(0));
orden.Items.add(Ms(136));
orden.Items.add(Ms(200));
orden.Items.add(Ms(203));
orden.Items.add(Ms(557));
orden1.caption:=Ms(134);
orden1.Items.add(Ms(64));
orden1.Items.add(Ms(101));
orden1.Items.add(Ms(203)+' '+Ms(576));
orden1.Items.add(Ms(316));
orden1.ItemIndex:=1;

caption:='Informe '+Ms(101);                //tipo=1  Informe Artículos
tipo:=frm_general.central;

if tipo=1 then
Panel10.visible:=True;

	    if (tipo=2) or (tipo=3) then   //Informe Horari /Setmanal
            begin
            caption:=Ms(571);
            BtnAny.visible:=False;
            checkCai.Visible:=True;
            orden1.visible:=False;
            panel4.Visible:=False;
            panel5.Visible:=False;
            Edit7.Visible:=False;
            Label11.Visible:=False;
            checkSal.Caption:=Ms(444);
            checkSal.checked:=True;
            end;
                if tipo=3 then          //Informe Horari Setmanal
                begin
                caption:=Ms(572);
                checkCai.Visible:=False;
                panel8.Visible:=False;
                Edit7.Visible:=False;
                Label11.Visible:=False;
                Label4.Visible:=False;
                Label5.Visible:=False;
                 Edit1.Visible:=False;
                 Edit2.Visible:=False;
                end;
orden.ItemIndex:=0;
end;



procedure TFrmListVenta.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
  Action:=Cafree;
end;

procedure TFrmListVenta.DbArtKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;


procedure TFrmListVenta.DBserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmListVenta.DBGrid1DblClick(Sender: TObject);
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




procedure TFrmListVenta.btnBuscarClick(Sender: TObject);
begin
 btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmListVenta.EditDate1Exit(Sender: TObject);
begin
 label12.caption:=Ms(24+DayofWeek(strTodate(editDate1.text)));
end;


procedure TFrmListVenta.EditDate2Exit(Sender: TObject);
begin
 label13.caption:=Ms(24+DayofWeek(strTodate(editDate2.text)));
end;


procedure TFrmListVenta.Edit1Change(Sender: TObject);
begin
if not (panel4.Visible) then
begin
 if (edit1.Text<>'') or (Edit2.Text<>'') then
 CheckCai.Enabled:=False
 else
 CheckCai.Enabled:=True;
end;
end;


procedure TFrmListVenta.BtnBuscar1Click(Sender: TObject);
begin
btnbuscar1.SearchBtnClick(Self);
end;



procedure TFrmListVenta.BtnTeclaClick(Sender: TObject);
begin
if marca='' then
marca:='SI'
else
marca:='';
        dgeneral.TIENDA.First;
    while not (dgeneral.TIENDA.eof) do
    begin
//       if Bases.TERMINAL.locate('EM_',dgeneral.TIENDA.fieldbyname('EM_COD').asstring,[]);
       dgeneral.TIENDA.Edit;
       dgeneral.TIENDA.fieldbyname('EM_SEL').asstring:=marca;
       dgeneral.TIENDA.post;
         dgeneral.TIENDA.next;
    end;
dgeneral.TIENDA.refresh;
end;


procedure TFrmListVenta.CheckSumaClick(Sender: TObject);
begin
orden.visible:=not(checksuma.Checked);
orden.itemindex:=0;
end;


procedure TFrmListVenta.orden1Click(Sender: TObject);
begin
if orden1.ItemIndex=0 then
begin
CheckSuma.Visible:=False;
CheckSuma.Checked:=False;
checktic.Checked:=False;
Checktic.Visible:=False;
end
else
begin
CheckSuma.Visible:=True;
Checktic.Visible:=True;
end;
end;



procedure TFrmListVenta.OrdenClick(Sender: TObject);
begin
if orden.ItemIndex=4 then
Panel5.Visible:=True
else
Panel5.Visible:=False;
end;



procedure TFrmListVenta.BtnAnyClick(Sender: TObject);
var
L:integer;
begin
Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('select EM_ANY FROM "'+unitat+'\FACWIN\EMPRESA.db"');
Bases.Query3.sql.add('WHERE (EM_COD'+'='''+emp_act+''')');
Bases.Query3.sql.add('ORDER BY EM_ANY');
Bases.Query3.open;

FrmArtAny.FileAny.Clear;     // Ensenya els Anys Comparar Botiga

while not(Bases.Query3.EOF) do
begin
FrmArtAny.FileAny.Items.Add(Bases.Query3.Fieldbyname('EM_ANY').asstring);
  if Bases.Query3.Fieldbyname('EM_ANY').asInteger=strtoint(any_Act)-1 then
  FrmArtAny.FileAny.Selected [ FrmArtAny.FileAny.Items.Count-1]:=not FrmArtAny.FileAny.Selected [FrmArtAny.FileAny.Items.Count-1];
Bases.Query3.next;
end;

FrmArtAny.showmodal;
BtnAny.Tag:= FrmArtAny.acepta;

if BtnAny.Tag=2 then
begin
  for L:=0 to FrmArtAny.FileAny.Items.Count-1 do   //Busca l'any seleccionat
    if FrmArtAny.FileAny.Selected[L] then
    anyR:=trim(FrmArtAny.FileAny.items[L]);
  if anyR='' then
  anyR:=copy(FrmArtAny.editDate5.Text,7,4);
panel9.Color:=ClGreen;
end;


end;




end.



