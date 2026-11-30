unit InformeZ;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,   ComCtrls, Grids,
  utils,Printers,QuickRPT, buscar1, DBGrids, variants, Editdate,DBCGrids,DateUtils;

type
  TFrmListZ = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPant: TSpeedButton;
    Checksub: TCheckBox;
    EditDate1: TEditDate;
    Label3: TLabel;
    Label1: TLabel;
    EditDate2: TEditDate;
    Panel1: TPanel;
    DBGrid1: TDBGrid;
    Panel7: TPanel;
    BoxSerie: TCheckBox;
    DBserie: TComboBox;
    Label13: TLabel;
    Label12: TLabel;
    BtnMes: TSpeedButton;
    BtnTecla: TSpeedButton;
    CheckDia: TCheckBox;
    CheckTerm: TCheckBox;
    Label2: TLabel;
    Panel4: TPanel;
    Edit1: TEdit;
    Edit2: TEdit;
    Label5: TLabel;
    Label4: TLabel;
    DbArt: TDBLookupComboBox;
    Label6: TLabel;
    Panel6: TPanel;
    DBturno: TDBLookupComboBox;
    Label7: TLabel;
    Panel5: TPanel;
    CheckTie: TCheckBox;
    CheckAny: TCheckBox;
    CheckT: TCheckBox;
    Panel8: TPanel;
    CArt: TCheckBox;
    CGart: TCheckBox;
    Ctipo: TCheckBox;
    CheckBt: TCheckBox;
    CheckB1: TCheckBox;
    CheckB2: TCheckBox;
    DBCai: TDBLookupComboBox;
    Label10: TLabel;
    Label8: TLabel;
    DBTip: TDBLookupComboBox;
    Label17: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure BtnPantClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
    procedure DBserieKeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure EditDate1Exit(Sender: TObject);
    procedure EditDate2Exit(Sender: TObject);
    procedure BtnMesClick(Sender: TObject);
    procedure BtnTeclaClick(Sender: TObject);
    procedure DbArtKeyPress(Sender: TObject; var Key: Char);
    procedure CheckTieClick(Sender: TObject);
 private
    { Private declarations }
    tipo:integer;
    hay_mes:boolean;
    marca,emp1:String;
	procedure ExecQuery(imp:bool);
        procedure ListIva(imp:bool);
        procedure BuscaTerm;
        procedure Rellena;
 public
    { Public declarations }
 end;

var
     FrmListZ: TFrmListZ;

implementation

{$R *.DFM}
uses Databases, idiomas, Repz, Repcaja, RepCua, RepTicEst, Repcaixer,
  DmGeneral, General, MesSel, DGenCen, LMes, RepIva, Repfacl,RepAlbc,
  TienSel, CajaDto, Repcom, RepAnual, Ucrear,RepATie, Repcaja1;


procedure TFrmListZ.BuscaTerm;   //Cas PA I MES
var
tic,terminal:string;
numTic,total:real;
begin                            //DINERS DE CADA TERMINAL I TIQUETS
    Bases.TpvTemp.First;
while not Bases.TpvTemp.Eof do
begin
terminal:='';
label2.Caption:='Nº Z: '+ Bases.TpvTemp.FieLdbyname('TPV_Z').asString;
Repaint;
        Bases.Query3.close;
        Bases.Query3.sql.clear;
        Bases.Query3.sql.add('SELECT TPV_IMP,TPV_TERM,TPV_Z,TPV_DOC');
        Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21LIN.db"');
        Bases.Query3.sql.add('WHERE TPV_Z='+Bases.TpvTemp.FieLdbyname('TPV_Z').asString);
        Bases.Query3.sql.add('AND TPV_TERM<>'+'"'+terminal+'"');
        Bases.Query3.SQL.Add('Order by TPV_TERM,TPV_DOC');
        Bases.Query3.Open;
           while not (Bases.Query3.Eof) do
           begin
           terminal:=Bases.Query3.FieLdbyname('TPV_TERM').asString;
           total:=0;
           numTic:=0;
              while not (Bases.Query3.Eof) and (Bases.Query3.FieLdbyname('TPV_TERM').asString=terminal) do
              begin
              tic:= Bases.Query3.FieLdbyname('TPV_DOC').asString;
                 while not (Bases.Query3.Eof) and (Bases.Query3.FieLdbyname('TPV_DOC').asString=tic)
                       and (Bases.Query3.FieLdbyname('TPV_TERM').asString=terminal) do
                 begin
                 total:= total+ Bases.Query3.FieLdbyname('TPV_IMP').asfloat;
                 Bases.Query3.Next;
                 end;
                    numTic:=numTic+1;
              end;
                  if (total<>0) or (NumTic<>0) then   //graba
                  begin
                  Bases.TmpHor.append;
                  Bases.TmpHor.fieldbyname('TPV_DOC').asString:= Terminal;
                  Bases.TmpHor.fieldbyname('TPV_CAN1').asfloat:= numTic;
                  Bases.TmpHor.fieldbyname('TPV_CAN2').asfloat:= total;
                  Bases.TmpHor.fieldbyname('TPV_CAN3').asString:=Bases.TpvTemp.FieLdbyname('TPV_Z').asString;
                  Bases.TmpHor.fieldbyname('TPV_FEC').asString:=Bases.TpvTemp.FieLdbyname('TPV_FEC').asString;
                  Bases.TmpHor.Post;
                  end;
           end;
 Bases.TpvTemp.Next;
 end;
        // Pasa les dades a l'arxiu d'impresió
Bases.TmpHor.First;
   while not Bases.TmpHor.Eof do
   begin
    Bases.TpvTemp.append;
    Bases.TpvTemp.fieldbyname('TPV_Z').asstring:= Bases.TmpHor.fieldbyname('TPV_CAN3').asString;
    Bases.TpvTemp.fieldbyname('TPV_CAN1').asstring:=Bases.TmpHor.fieldbyname('TPV_CAN1').asString;
    Bases.TpvTemp.fieldbyname('TPV_IMP1').asFloat:=Bases.TmpHor.fieldbyname('TPV_CAN2').asfloat;
    Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:=emp1;
    Bases.TpvTemp.fieldbyname('TPV_DES').asstring:= dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
    Bases.TpvTemp.fieldbyname('TPV_CAN').asstring:=Bases.TmpHor.fieldbyname('TPV_DOC').asString;
    Bases.TpvTemp.fieldbyname('TPV_FEC').asstring:=Bases.TmpHor.fieldbyname('TPV_FEC').asString;
    Bases.TpvTemp.fieldbyname('TPV_ANY').asstring:='B';
    Bases.TpvTemp.post;
       Bases.TmpHor.Next;
    end;
end;


procedure TFrmListZ.Rellena;
var
trobat:boolean;
grup,tipoArt:string;
totalC,total:real;
begin
totalC:=0;
total:=0;

if (Ctipo.Checked) then
CGart.Checked:=True;

if (CGart.Checked) or (Cart.Checked) then
begin
Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT SUM(TPV_IMP) as TPV_IMP,SUM(TPV_CAN) as TPV_CAN,TPV_TEN,TPV_GCAI,TPV_ART,TPV_DES,TPV_GRU');
Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21LIN.db"');
Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
               if not (BoxSerie.Checked) then
               Bases.Query3.sql.add('AND (TPV_TEN'+'='''+Dbserie.text+''')');
               if (dbTurno.text<>'')  then
               Bases.Query3.sql.add('AND TPV_TUR='+inttostr(dbTurno.KeyValue));

              if  not (CheckBt.checked) then
              Bases.Query3.sql.add('AND TPV_IMP<>0');

Bases.Query3.sql.add('GROUP BY TPV_GCAI,TPV_TEN,TPV_GRU,TPV_ART,TPV_DES');
Bases.Query3.SQL.Add('Order by TPV_GCAI,TPV_GRU,TPV_ART');
Bases.Query3.open;
end;

if CGart.Checked then     //Grup caixa
begin
        while not Bases.Query3.Eof do
        begin
        grup:=Bases.Query3.fieldbyname('TPV_GRU').asstring;

         if (Bases.Query3.fieldbyname('TPV_GCAI').asstring<>'') and (grup<>'') then
         begin
             if not CheckDia.Checked then  //NO sumar botigues
             trobat:=Bases.TmpHor.locate('TPV_GRU'+';'+'TPV_DOC'+';'+'G_CAJ',vararrayof([Bases.Query3.fieldbyname('tpv_Gcai').asstring,emp1,grup]),[])
             else
             trobat:=Bases.TmpHor.locate('TPV_GRU'+';'+'G_CAJ',vararrayof([Bases.Query3.fieldbyname('tpv_Gcai').asstring,grup]),[]);

                        if trobat then
                        Bases.TmpHor.edit
                        else
                        Bases.TmpHor.append;

                      Bases.TmpHor.fieldbyname('TPV_GRU').asString:= Bases.Query3.fieldbyname('tpv_Gcai').asstring;
                      Bases.TmpHor.fieldbyname('G_CAJ').asString:= grup;

                      if Dgeneral.GART.locate('G_COD',grup,[]) then
                      Bases.TmpHor.fieldbyname('TPV_DES').asString:= Dgeneral.GART.fieldbyname('G_DES').asstring;

                      if not CheckDia.Checked then  //NO sumar botigues
                      Bases.TmpHor.fieldbyname('TPV_doc').asstring:= emp1;

                        Bases.TmpHor.fieldbyname('tpv_TEN').asString:=Bases.Query3.fieldbyname('TPV_TEN').Asstring;
                        Bases.TmpHor.fieldbyname('tpv_can3').asfloat:=Bases.TmpHor.fieldbyname('tpv_can3').asfloat+Bases.Query3.fieldbyname('TPV_IMP').asfloat;
                        Bases.TmpHor.fieldbyname('tpv_can7').asfloat:=Bases.TmpHor.fieldbyname('tpv_can7').asfloat+Bases.Query3.fieldbyname('TPV_CAN').asfloat;
                        Bases.TmpHor.post;
                          totalC:= totalC+Bases.Query3.fieldbyname('TPV_IMP').asfloat;
                          total:= total+Bases.Query3.fieldbyname('TPV_CAN').asfloat;
                       end;
           Bases.Query3.next;
         end;
 end;


if Ctipo.Checked then     //Tipus Articles
begin
Bases.Query3.first;
        while not Bases.Query3.Eof do
        begin
        grup:=Bases.Query3.fieldbyname('TPV_GRU').asstring;

            if (grup<>'') and (Bases.Query3.fieldbyname('TPV_ART').asstring<>'') then
            try
            Dgeneral.ARTICULO.locate('ART_COD',Bases.Query3.fieldbyname('TPV_ART').asstring, []);
            tipoArt:=Dgeneral.ARTICULO.fieldbyname('art_mod').asstring;

             if not CheckDia.Checked then  //NO sumar botigues
             trobat:=Bases.TmpHor.locate('TPV_GRU'+';'+'TPV_DOC'+';'+'G_CAJ'+';'+'G_TIP',vararrayof([Bases.Query3.fieldbyname('tpv_Gcai').asstring,emp1,grup,TipoArt]),[])
             else
             trobat:=Bases.TmpHor.locate('TPV_GRU'+';'+'G_CAJ'+';'+'G_tip',vararrayof([Bases.Query3.fieldbyname('tpv_Gcai').asstring,grup,TipoArt]),[]);

                        if trobat then
                        Bases.TmpHor.edit
                        else
                        Bases.TmpHor.append;

                      Bases.TmpHor.fieldbyname('TPV_GRU').asString:= Bases.Query3.fieldbyname('tpv_Gcai').asstring;
                      Bases.TmpHor.fieldbyname('G_CAJ').asString:= grup;
                      Bases.TmpHor.fieldbyname('G_TIP').asString:=  tipoArt;

                      if Dgeneral.GTIPO.locate('G_COD',tipoArt,[]) then
                      Bases.TmpHor.fieldbyname('TPV_DES').asString:= Dgeneral.GTIPO.fieldbyname('G_DES').asstring;

                      if not CheckDia.Checked then  //NO sumar botigues
                      Bases.TmpHor.fieldbyname('TPV_doc').asstring:= emp1;

                      Bases.TmpHor.fieldbyname('tpv_can3').asfloat:=Bases.TmpHor.fieldbyname('tpv_can3').asfloat+Bases.Query3.fieldbyname('TPV_IMP').asfloat;
                      Bases.TmpHor.fieldbyname('tpv_can7').asfloat:=Bases.TmpHor.fieldbyname('tpv_can7').asfloat+Bases.Query3.fieldbyname('TPV_CAN').asfloat;
                      Bases.TmpHor.post;
            except
            end;
          Bases.Query3.next;
     end;
 end;



if Cart.Checked then     //Articles
begin
Bases.Query3.first;
        while not Bases.Query3.Eof do
        begin
        grup:=Bases.Query3.fieldbyname('TPV_GRU').asstring;

            if (grup<>'') and (Bases.Query3.fieldbyname('TPV_ART').asstring<>'') then
            try
            Dgeneral.ARTICULO.locate('ART_COD',Bases.Query3.fieldbyname('TPV_ART').asstring, []);
            tipoArt:=Dgeneral.ARTICULO.fieldbyname('art_mod').asstring;

             if not CheckDia.Checked then  //NO sumar botigues
             trobat:=Bases.TmpHor.locate('TPV_GRU'+';'+'TPV_DOC'+';'+'G_CAJ'+';'+'G_TIP'+';'+'G_CLI',vararrayof([Bases.Query3.fieldbyname('tpv_Gcai').asstring,emp1,grup,tipoArt,Bases.Query3.fieldbyname('TPV_ART').asstring]),[])
             else
             trobat:=Bases.TmpHor.locate('TPV_GRU'+';'+'G_CAJ'+';'+'G_TIP'+';'+'G_CLI',vararrayof([Bases.Query3.fieldbyname('tpv_Gcai').asstring,grup,TipoArt,Bases.Query3.fieldbyname('TPV_ART').asstring]),[]);

                        if trobat then
                        Bases.TmpHor.edit
                        else
                        Bases.TmpHor.append;

                      Bases.TmpHor.fieldbyname('TPV_GRU').asString:= Bases.Query3.fieldbyname('tpv_Gcai').asstring;
                      Bases.TmpHor.fieldbyname('G_CAJ').asString:= grup;
                      Bases.TmpHor.fieldbyname('G_TIP').asString:= tipoArt;
                      Bases.TmpHor.fieldbyname('G_CLI').asString:= Bases.Query3.fieldbyname('TPV_ART').asstring;
                      Bases.TmpHor.fieldbyname('TPV_DES').asString:= Bases.Query3.fieldbyname('TPV_DES').asstring;

                      if not CheckDia.Checked then  //NO sumar botigues
                      Bases.TmpHor.fieldbyname('TPV_doc').asstring:= emp1;

                      Bases.TmpHor.fieldbyname('tpv_can3').asfloat:=Bases.TmpHor.fieldbyname('tpv_can3').asfloat+Bases.Query3.fieldbyname('TPV_IMP').asfloat;
                      Bases.TmpHor.fieldbyname('tpv_can7').asfloat:=Bases.TmpHor.fieldbyname('tpv_can7').asfloat+Bases.Query3.fieldbyname('TPV_CAN').asfloat;
                      Bases.TmpHor.post;
            except
            end;
        Bases.Query3.next;
     end;
 end;

if (CGart.Checked) or (Cart.Checked) then
begin
if not CheckDia.Checked then  //NO sumar botigues
begin
Bases.TmpHor.append;
Bases.TmpHor.fieldbyname('TPV_doc').asstring:= emp1;
end
else
begin
   if NOT Bases.TmpHor.locate('TPV_GRU'+';'+'G_CAJ',vararrayof(['999999','999999']),[]) then
   Bases.TmpHor.append
   else
   Bases.TmpHor.edit;
end;

Bases.TmpHor.fieldbyname('TPV_DES').asstring:='   TOTAL';
if not CheckDia.Checked then  //NO sumar botigues
begin
Bases.TmpHor.fieldbyname('tpv_can3').asfloat:=totalC;
Bases.TmpHor.fieldbyname('tpv_can7').asfloat:=total;
end
else
begin
Bases.TmpHor.fieldbyname('tpv_can3').asfloat:=Bases.TmpHor.fieldbyname('tpv_can3').asfloat+totalC;
Bases.TmpHor.fieldbyname('tpv_can7').asfloat:=Bases.TmpHor.fieldbyname('tpv_can7').asfloat+total;
end;
Bases.TmpHor.fieldbyname('TPV_GRU').asString:= '999999';
Bases.TmpHor.fieldbyname('G_CAJ').asString:= '999999';
Bases.TmpHor.post;
end;
end;



procedure TFrmListZ.ExecQuery(imp:bool);
var
aQRepAtie:TQRepAtie;
aQRepAnual:TQRepAnual;
aQRepComp:TQRepComp;
aQRepAlbc:TQRepAlbc;
aQRepfacl:TQRepfacl;
aQRepZ:TQRepZ;
aQRepCaja:TQRepCaja;
aQRepCaja1:TQRepCaja1;
aQRepCua:TQRepCua;
aQRepEstTic:TQRepEstTic;
aQRepCaixer:TQRepCaixer;
hay_dato,trobat,grabar:boolean;
empG,numZ,horaC,fecha,hora,camp,totIva,TipIva,art_alb:string;
n,i,tick,any_ant:Integer;
UniCan,uniPes,salida,total,total1,total2,base,venta,num_tic:real;
hora_fin:TdateTime;
Year, Month, Day: Word;
Q:Tquery;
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

Bases.TpvTemp.close;
Bases.TpvTemp.EmptyTable;
Bases.TpvTemp.Open;

Bases.TmpHor.close;
Bases.TmpHor.EmptyTable;
Bases.TmpHor.Open;
total1:=0;
total2:=0;

  Case tipo of
      11: begin                  //informe anual
        Screen.Cursor := crHourGlass;

            dgeneral.TIENDA.First;
       while not (dgeneral.TIENDA.eof) do   {hay sel}
       begin
       emp1:=dgeneral.TIENDA.fieldbyname('EM_COD').asString;

         if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI') then
         begin
          for n:=1 to 12 do
          begin
          label2.caption:=Ms(78)+' '+emp1+' '+ms(12+n);
          repaint;

          if checkany.Checked then    //mira 4 anys enrere
          i:= strtoint(any_act)-3
          else
          i:= strtoint(any_act);

          for any_ant:=i to strtoint((any_Act)) do
          begin
          if FileExists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+inttostr(any_Ant)+'\T21LIN.db') then
          begin
              if n<10 then
              editDate1.text:='01/0'+inttostr(n)+'/'+inttostr(any_ant)
              else
              editDate1.text:='01/'+inttostr(n)+'/'+inttostr(any_ant);

              DecodeDate( strtodate(editDate1.text), Year, Month, Day);   //Ultim dia del mes
          editDate2.text:= datetostr( EncodeDate(Year, Month, MonthDays[IsLeapYear(Year), Month]));

          Bases.Query3.close;
          Bases.Query3.sql.clear;
          Bases.Query3.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+inttostr(any_ant)+'\T21LIN.db"');
          Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
          Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
          Bases.Query3.sql.add('AND TPV_CAN<>0'); //NO TOCAR, ASI NO SUMA EL ACUENTA

               if  not (CheckB1.checked) then
               Bases.Query3.sql.add('AND TPV_IMP<>0');

               if not (BoxSerie.Checked) then
               Bases.Query3.sql.add('AND (TPV_TEN'+'='''+Dbserie.text+''')');
          Bases.Query3.SQL.Add('Order by TPV_Z,TPV_DOC');
               total:=0;
               tick:=1;
               total2:=0;
               UniPes:=0;
               UniCan:=0;

          Bases.Query3.open;
            if Bases.Query3.Eof then
            tick:=0;
              while not Bases.Query3.Eof do
               begin
                empG:=Bases.query3.fieldbyname('TPV_DOC').asString;
                numZ:=Bases.query3.fieldbyname('TPV_Z').asString;
               total1:=0;
                   while not (Bases.Query3.Eof) and (Bases.query3.fieldbyname('TPV_Z').asString=Numz)
                        and (Bases.query3.fieldbyname('TPV_DOC').asString=empg) do
                   begin
                   total:=total+Bases.query3.fieldbyname('TPV_IMP').asFloat;
                   total1:=total1+1;
                           if (Bases.query3.fieldbyname('TPV_ART').asString<>'')
                              and (Dgeneral.ARTICULO.locate('art_cod',Bases.query3.fieldbyname('TPV_ART').asString,[]))
                              and (Dgeneral.ARTICULO.fieldbyname('ART_PES').aSboolean) then
                           UniPes:=UniPes+1
                           else
                           UniCan:=UniCan+Bases.query3.fieldbyname('TPV_CAN').asFloat;
                      Bases.Query3.next;
                   end;
                      if not Bases.Query3.Eof then
                      inc(tick);

                      total2:=total1+total2;    //Nºlinees
               end;
                     //Graba totals
                       if Checkt.Checked then
                       begin
                         if Bases.TPVTEMP.Locate('tpv_any'+';'+'tpv_mes',vararrayof([any_ant,n]),[]) then
                         Bases.TpvTemp.edit
                         else
                         Bases.TpvTemp.append;
                       end
                       else
                       Bases.TpvTemp.append;

                       Bases.TpvTemp.fieldbyname('TPV_IMP').asFloat:= Bases.TpvTemp.fieldbyname('TPV_IMP').asFloat+ total;
                       Bases.TpvTemp.fieldbyname('TPV_doc').asFloat:= Bases.TpvTemp.fieldbyname('TPV_doc').asFloat+tick;
                       Bases.TpvTemp.fieldbyname('TPV_PRE').asFloat:= Bases.TpvTemp.fieldbyname('TPV_PRE').asFloat+total2;
                       Bases.TpvTemp.fieldbyname('TPV_CAN').asFloat:= Bases.TpvTemp.fieldbyname('TPV_CAN').asFloat+UniCan;
                       Bases.TpvTemp.fieldbyname('TPV_CAN1').asFloat:= Bases.TpvTemp.fieldbyname('TPV_CAN1').asFloat+UniPes;
                       Bases.TpvTemp.fieldbyname('TPV_MES').asinteger:=n;

                         if (any_ant=strtoint(any_act)) or (CheckTie.Checked) then
                         Bases.TpvTemp.fieldbyname('TPV_DES1').asString:= ms(12+n);

                       if Checkt.Checked then
                       begin
                        if (any_ant=strtoint(any_act)) then
                        Bases.TpvTemp.fieldbyname('TPV_DES').asstring:= Bases.TpvTemp.fieldbyname('TPV_DES1').asString
                       end
                       else
                       begin
                       Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:=emp1;
                       Bases.TpvTemp.fieldbyname('TPV_DES').asstring:= dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                       end;
                               Bases.TpvTemp.fieldbyname('TPV_ANY').asinteger:=any_ant;
                               Bases.TpvTemp.post;
                 end;
                end; //for anys
             end;  //for  mes
                if (Checkt.Checked) then
                begin
                Bases.TpvTemp.append;
                Bases.TpvTemp.fieldbyname('TPV_MES').asinteger:=99;
                Bases.TpvTemp.Post;
                Bases.TpvTemp.append;
                Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:=emp1;
                Bases.TpvTemp.fieldbyname('TPV_DES').asstring:= dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                Bases.TpvTemp.fieldbyname('TPV_MES').asinteger:=99;
                Bases.TpvTemp.Post;
                end;
          end;
             dgeneral.TIENDA.next;
       end;                 {hay sel}

   Screen.Cursor := crDefault;

        if CheckTie.Checked then
        begin
        Bases.Query3.close;                 // Prepara el llistat
        Bases.Query3.sql.clear;
        Bases.Query3.sql.add('select * FROM "'+Bases.TpvTemp.Tablename+'"');
        Bases.Query3.SQL.Add('Order by TPV_MES,TPV_ANY,TPV_NUM');
        Bases.Query3.open;

         aQRepATie:=TQRepATie.Create(nil);
         aQRepAtie.PrinterSettings.PrinterIndex:=ImpLis;
         aQRepAtie.ReportTitle:=caption;
         aQRepAtie.QRLabel9.caption:=ms(609);
         aQRepAtie.QRLabel11.caption:=ms(360);
         aQRepAtie.QRLabel1.caption:='U. '+ms(458);
         aQRepAtie.QRLabel7.caption:=ms(610);
           if CheckT.Checked then
           begin
           aQRepAtie.QRGroup1.height:=5;
           aQRepAtie.QRExpr3.expression:='';
           end;
                if imp then
                begin
                aQRepAtie.Print;
                aQRepAtie.free;
                end
                else
                begin
                aQRepAtie.Preview; //per Pantalla
		aQRepAtie.free;
                application.ProcessMessages;
                end;
        end
        else
        begin
         aQRepAnual:=TQRepAnual.Create(nil);
         aQRepAnual.PrinterSettings.PrinterIndex:=ImpLis;
         aQRepAnual.ReportTitle:=caption;
         aQRepAnual.QRLabel4.caption:=ms(216);
         aQRepAnual.QRLabel9.caption:=ms(609);
         aQRepAnual.QRLabel11.caption:=ms(360);
         aQRepAnual.QRLabel1.caption:='U. '+ms(458);
         aQRepAnual.QRLabel7.caption:=ms(610);
            if not checkany.Checked then  //any act.
            aQRepAnual.QRgroup2.ForceNewPage:=False;

                if imp then
                begin
                aQRepAnual.Print;
                aQRepAnual.free;
                end
                else
                begin
                aQRepAnual.Preview; //per Pantalla
		aQRepAnual.free;
                application.ProcessMessages;
                end;
         end;
      end;

     9: begin         //Comprovació Z/albarà
        Screen.Cursor := crHourGlass;

              dgeneral.TIENDA.First;
       while not (dgeneral.TIENDA.eof) do   {hay sel}
       begin
         emp1:=dgeneral.TIENDA.fieldbyname('EM_COD').asString;

         if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI')
           and (FileExists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db')) then
         begin
          Bases.Query3.close;
          Bases.Query3.sql.clear;
          Bases.Query3.sql.add('SELECT NUM_Z,NUM_FEC FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T24CIE.db"');
          Bases.Query3.sql.add('WHERE (NUM_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
          Bases.Query3.sql.add('AND (NUM_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
          Bases.Query3.SQL.Add('Order by NUM_FEC,NUM_Z');
          Bases.Query3.open;
          fecha:= editDate1.Text;
               while (strtodate(fecha)<=strtodate(EditDate2.Text)) do
               begin
               Bases.TMPHOR.append;
               Bases.TMPHOR.Fieldbyname('TPV_FEC').asstring:=fecha;
               Bases.TMPHOR.fieldbyname('TPV_DOC').asstring:=emp1;
               Bases.TMPHOR.fieldbyname('TPV_DES').asstring:=dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;

               while not (Bases.Query3.Eof) and (fecha=Bases.Query3.Fieldbyname('NUM_FEC').asstring) do
               begin   { Co.loca els números de Z }
                 if Bases.TMPHOR.fieldbyname('G_NOMC').asstring='' then
                 Bases.TMPHOR.fieldbyname('G_NOMC').asstring:=Bases.Query3.Fieldbyname('NUM_Z').asstring
                 else
                 Bases.TMPHOR.fieldbyname('G_NOMC').asstring:= Bases.TMPHOR.fieldbyname('G_NOMC').asstring+' / '+Bases.Query3.Fieldbyname('NUM_Z').asstring;
                   Bases.Query3.next;
               end;
                if Bases.TMPHOR.fieldbyname('G_NOMC').asstring='' then   //NO HAY Z
                Bases.TMPHOR.fieldbyname('G_NOMC').asstring:='------------';

                  Bases.QueryCli.close;        // Busca la previsió
                  Bases.QueryCli.sql.clear;
                  Bases.QueryCli.sql.add('SELECT LIN_VIA,LIN_WIN FROM'+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T72PED.db"');
                  Bases.QueryCli.sql.add('WHERE (LIN_FEC= "'+FormatDateTime('mm/dd/yyyy',strtodate(fecha))+'")');
                  Bases.QueryCli.sql.add('ORDER BY LIN_VIA');
                  Bases.QueryCli.open;
                       Bases.TMPHOR.fieldbyname('G_nomj').asstring:='0';
                    for I:=1 to 9 do
                    begin
                      if Bases.QueryCli.locate('LIN_VIA',I,[]) then
                      begin
                      Bases.TMPHOR.fieldbyname('G_DES').asstring:=Bases.TMPHOR.fieldbyname('G_DES').asstring+'S';
                      Bases.TMPHOR.fieldbyname('TPV_IMP'+inttostr(I)).asstring:=copy(Bases.QueryCli.fieldbyname('LIN_WIN').asstring,2,length(Bases.QueryCli.fieldbyname('LIN_WIN').asstring));
                      end
                      else
                      Bases.TMPHOR.fieldbyname('G_DES').asstring:=Bases.TMPHOR.fieldbyname('G_DES').asstring+'-';
                   end;

                  Bases.QueryCli.close;        // Busca LES DEV
                  Bases.QueryCli.sql.clear;
                  Bases.QueryCli.sql.add('SELECT TPV_DOC FROM'+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T73ALB.db"');
                  Bases.QueryCli.sql.add('WHERE (TPV_FEC= "'+FormatDateTime('mm/dd/yyyy',strtodate(fecha))+'")');
                  Bases.QueryCli.sql.add('AND TPV_CLI=-1');
                  Bases.QueryCli.open;
                            if not Bases.QueryCli.eof then
                            Bases.TMPHOR.fieldbyname('G_PAG').asString:='S';

                Bases.TMPHOR.post;
                fecha:= datetostr( (strtodate(fecha)+1));
                end;
         end;
             dgeneral.TIENDA.next;
       end;                 {hay sel}

           Bases.Query3.close;                 // Prepara el llistat
           Bases.Query3.sql.clear;
           Bases.Query3.sql.add('select * FROM "'+Bases.TMPHOR.Tablename+'"');
           Bases.Query3.SQL.Add('Order by TPV_DOC,TPV_FEC');
           Bases.Query3.open;

           Screen.Cursor := crDefault;

                aQRepComp:=TQRepComp.Create(nil);
                aQRepComp.ReportTitle:=caption;
                aQRepComp.Qrlabel7.Caption:=caption;
                aQRepComp.QRlabel4.Caption:=Ms(197);
                aQRepComp.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                           ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;
                    if imp then
                    begin
                    aQRepComp.Print;
                    aQRepComp.free;
                    end
                    else
                    begin
                    aQRepComp.Preview; //per Pantalla
		    aQRepComp.free;
	            application.ProcessMessages;
                    end;
        end;

      1:        //INFORME Z     silvia
      begin
      Screen.Cursor := crHourGlass;
        i:=0;
                 dgeneral.TIENDA.First;
       while not (dgeneral.TIENDA.eof) do   {hay sel}
       begin
         emp1:=dgeneral.TIENDA.fieldbyname('EM_COD').asString;

         if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI')
           and (FileExists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db')) then

         if CreaPathTienda(emp1) then        //no tocar
         begin
          Bases.Query3.close;
          Bases.Query3.sql.clear;
          Bases.Query3.sql.add('SELECT SUM(TPV_TOT) as TPV_IMP,SUM(TPV_TMON) as TPV_TMON,COUNT(TPV_DOC) as TPV_DOC,TPV_Z');
               if CheckDia.checked then
               Bases.Query3.sql.add(',TPV_FEC');
          Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db"');
          Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
          Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
               if not (BoxSerie.Checked) then
               Bases.Query3.sql.add('AND (TPV_TEN'+'='''+Dbserie.text+''')');

          if CheckDia.checked then    //Por Fecha
          Bases.Query3.sql.add('GROUP BY TPV_FEC,TPV_Z Order by TPV_FEC,TPV_Z')
          else
          Bases.Query3.sql.add('GROUP BY TPV_Z Order by TPV_Z');
              hay_dato:=False;

                     Bases.Query3.open;
               while not Bases.Query3.Eof do
               begin
                  if (Bases.query3.fieldbyname('TPV_Z').asString<>'')
                     or (Bases.query3.fieldbyname('TPV_TMON').asString<>'') then
                  begin
                    hay_dato:=True;
                        Bases.TpvTemp.append;
                        Bases.TpvTemp.fieldbyname('TPV_Z').asstring:= Bases.query3.fieldbyname('TPV_Z').asString;
                        Bases.TpvTemp.fieldbyname('TPV_DOC').asstring:= Bases.query3.fieldbyname('TPV_DOC').asString;
                        Bases.TpvTemp.fieldbyname('TPV_IMP').asFloat:= Bases.query3.fieldbyname('TPV_IMP').asfloat+Bases.query3.fieldbyname('TPV_TMON').asfloat;
                        Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:=emp1;
                        Bases.TpvTemp.fieldbyname('TPV_DES').asstring:= dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                        Bases.TpvTemp.fieldbyname('TPV_ANY').asstring:='A';

                     if CheckDia.checked then    //Por Fecha
                     Bases.TpvTemp.fieldbyname('TPV_FEC').asstring:= Bases.query3.fieldbyname('TPV_FEC').asString
                     else
                       if (Bases.query3.fieldbyname('TPV_Z').asstring<>'') then
                       begin                    //Busca la data fi Z  i terminal. Ho grava per cada botiga
                         if Dgenerac.TPVCIE.locate('NUM_Z',Bases.query3.fieldbyname('TPV_Z').asstring,[]) then
                         begin
                         Bases.TpvTemp.fieldbyname('TPV_FEC').asstring:=Dgenerac.TPVCIE.fieldbyname('NUM_FEC').asString;
                         Bases.TpvTemp.fieldbyname('TPV_CAN').asstring:=Dgenerac.TPVCIE.fieldbyname('NUM_PEND').asString;
                         end
                         else
                         Bases.TpvTemp.fieldbyname('TPV_FEC').asstring:= Bases.query3.fieldbyname('TPV_FEC').asString
                       end;
                         Bases.TpvTemp.post;
                    end;
                Bases.Query3.next;
               end;
                  INC(i);
                     if not hay_dato then
                     begin
                     Bases.TpvTemp.append;
                     Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:=emp1;
                     Bases.TpvTemp.fieldbyname('TPV_DES').asstring:= dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                     Bases.TpvTemp.post;
                     end
                     else
                     if CheckTerm.Checked then BuscaTerm;
          CierraData(DGeneraC);
          end;
             dgeneral.TIENDA.next;
       end;                 {hay sel}
           Bases.Query3.close;                 // Prepara el llistat
           Bases.Query3.sql.clear;
           Bases.Query3.sql.add('select * FROM "'+Bases.TPVTEMP.Tablename+'"');
           Bases.Query3.SQL.Add('Order by tpv_num,TPV_FEC,TPV_Z,TPV_CAN,TPV_ANY');
           Bases.Query3.open;
   Screen.Cursor := crDefault;

        if hay_mes then
        begin
        hay_mes:=False;
        Exit;
        end;

         aQRepZ:=TQRepZ.Create(nil);
         aQRepZ.PrinterSettings.PrinterIndex:=ImpLis;
         aQRepZ.ReportTitle:=caption;
         aQrepZ.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                 ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;
         aQrepZ.QRLabel4.caption:=ms(197);

          if Boxserie.checked then
          aQRepZ.Qrlabel7.Caption:=aQRepZ.Qrlabel7.Caption+' - Total'
          else
          if Dbserie.Text='B' then
          aQRepZ.Qrlabel7.Caption:=aQRepZ.Qrlabel7.Caption+' - B';

          if Checksub.Checked then
          aQrepZ.QrGroup2.Expression:='TPV_NUM+TPV_FEC';

          if CheckTerm.Checked then
          begin
          aQrepZ.Qrlabel9.Enabled:=True;
          aQrepZ.Qrlabel11.Enabled:=True;
          aQrepZ.QrGroup1.Enabled:=True;
          end;

          if (i>1) or (Checksub.Checked) then //hi ha mes d'una botiga
          aQrepZ.QrBand3.Enabled:=True;        //total final

                    if imp then
                    begin
                    aQrepZ.Print;
                    aQRepZ.free;
                    end
                    else
                    begin
                    aQrepZ.Preview; //per Pantalla
		    aQrepZ.free;
	            application.ProcessMessages;
                    end;
        end;

        2,6:            //INFORME DE CAIXA/IVA CAIXA
        begin
        if (CGart.Checked) or (Cart.Checked) then
        checksub.Checked:=False;

           Screen.Cursor := crHourGlass;

                dgeneral.TIENDA.First;
           while not (dgeneral.TIENDA.eof) do   {hay sel}
           begin
              emp1:= dgeneral.TIENDA.fieldbyname('EM_COD').asString;

              if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI') and (FileExists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db'))  then  { Canvi d'any i Empresa }
              begin
           Bases.Query3.close;
           Bases.Query3.sql.clear;
              if tipo=2 then
              Bases.Query3.sql.add('SELECT SUM(TPV_IMP) as TPV_IMP,SUM(TPV_CAN) as TPV_CAN,TPV_TEN,TPV_GCAI')
              else
              Bases.Query3.sql.add('SELECT SUM(TPV_IMP) as TPV_IMP,TPV_TEN,TPV_GCAI');

               if tipo=6 then                   //IVA
               begin
                  if CheckDia.Checked then
                  Bases.Query3.sql.add(',G_IVA')
                  else
                  Bases.Query3.sql.add(',ART_IVA as G_IVA');
               end
               else
               Bases.Query3.sql.add(',G_DES as TPV_DES');

               if (CheckSub.Checked) then      //Detallat
               Bases.Query3.sql.add(',TPV_FEC');

           Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21LIN.db"');

              if (tipo=6) and (CheckDia.Checked) or (tipo=2) then
              begin
              Bases.Query3.sql.add(',T32CAI.db');
              Bases.Query3.sql.add('WHERE TPV_GCAI=G_COD');
              end
              else
              begin
              Bases.Query3.sql.add(',ARTICLES.db');
              Bases.Query3.sql.add('WHERE TPV_ART=ART_COD');
              end;

              Bases.Query3.sql.add('AND (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
              Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
              Bases.Query3.sql.add('AND TPV_CAN<>0');

              if not (BoxSerie.Checked) then
              Bases.Query3.sql.add('AND (TPV_TEN'+'='''+Dbserie.text+''')');

              if (dbTurno.text<>'')  then
              Bases.Query3.sql.add('AND TPV_TUR='+inttostr(dbTurno.KeyValue));

              if  not (CheckBt.checked) then
              Bases.Query3.sql.add('AND TPV_IMP<>0');

                     if not CheckSub.Checked then
                     begin
                     Bases.Query3.sql.add('GROUP BY TPV_GCAI,TPV_TEN');
                          if tipo=6 then {IVA}
                          Bases.Query3.sql.add(',G_IVA')
                          else
                          Bases.Query3.sql.add(',G_DES');
                     Bases.Query3.SQL.Add('Order by TPV_GCAI');
                     end
                     else
                     begin
                     Bases.Query3.sql.add('GROUP BY TPV_GCAI,TPV_TEN,TPV_FEC');
                          if tipo=6 then {IVA}
                          Bases.Query3.sql.add(',G_IVA')
                          else
                          Bases.Query3.sql.add(',G_DES');
                     Bases.Query3.SQL.Add('Order by TPV_FEC,TPV_GCAI');
                     end;
                Bases.Query3.open;             { PASA LOS DATOS AL TMP }

             if tipo=6 then  { IVAS CAIXA }
             begin
                 while not Bases.Query3.Eof do
                 begin
                   if (Bases.Query3.fieldbyname('TPV_GCAI').asstring<>'')
                     and (Bases.Query3.fieldbyname('G_IVA').asString<>'') then
                   begin
                   fecha:=editdate1.text;
                     if CheckSub.Checked then   //Detallat
                     fecha:= Bases.Query3.FieldByName('TPV_FEC').asstring;

                   Bases.TIVA.Locate('G_COD',Bases.Query3.fieldbyname('G_IVA').asString,[]);
                        tipIva:= Bases.TIVA.FieldByName('tpci').asstring;

                   base:=Bases.Query3.fieldbyname('TPV_IMP').asfloat;
                      if (tipIva<>'') and (tipIva<>'0') then         { Treu l'iva }
                      begin
                      base:=Base/(100+strtofloat(tipIva))*100;
                      base:= strtofloat( FloattostrF(base,ffFixed,12, 2));
                      end;
                 totIva:= floattostrF((Bases.Query3.fieldbyname('TPV_IMP').asfloat-base),ffFixed,12,2);

                 trobat:=Bases.TpvTemp.locate('TPV_FEC'+';'+'TPV_CAN'+';'+'TPV_NUM',vararrayof([fecha,tipIva,emp1]),[]);

                   if trobat then
                   Bases.TpvTemp.edit
                   else
                   begin
                   Bases.TpvTemp.append;
                   Bases.TpvTemp.fieldbyname('TPV_CAN').asString:= tipIva;
                   Bases.TpvTemp.fieldbyname('TPV_DES').asstring:= dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                   Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:= emp1;
                   Bases.TpvTemp.fieldbyname('TPV_FEC').asString:= fecha;
                   end;
                                  // Base Imp. i Quota Iva
                  Bases.TpvTemp.fieldbyname('TPV_IMP').asfloat:=Bases.TpvTemp.fieldbyname('TPV_IMP').asfloat+base;
                  Bases.TpvTemp.fieldbyname('TPV_PRE').asfloat:=Bases.TpvTemp.fieldbyname('TPV_PRE').asfloat+strtofloat(totIva);
                  Bases.TpvTemp.post;
                  end;
                        Bases.Query3.next;
                 end;
                end
                else
                begin                            // INFORME DE CAJA/caixa   2:
                       hay_dato:=False;
                  while not Bases.Query3.Eof do
                  begin
                     if Bases.Query3.fieldbyname('TPV_GCAI').asstring<>'' then
                     begin
                     hay_dato:=True;

                       if not CheckDia.Checked then  //NO sumar botigues
                       begin
                          if not(CheckSub.Checked) then
                          trobat:=Bases.TmpHor.locate('TPV_GRU'+';'+'TPV_DOC',vararrayof([Bases.Query3.fieldbyname('tpv_Gcai').asstring,emp1]),[])
                          else
                          trobat:=Bases.TmpHor.locate('TPV_FEC'+';'+'TPV_DOC'+';'+'TPV_GRU',vararrayof([Bases.Query3.fieldbyname('tpv_Gcai').asstring,emp1, Bases.Query3.fieldbyname('tpv_Gcai').asstring]),[]);
                       end
                       else
                       begin
                          if not(CheckSub.Checked) then
                          trobat:=Bases.TmpHor.locate('TPV_GRU',Bases.Query3.fieldbyname('tpv_Gcai').asstring,[])
                          else
                          trobat:=Bases.TmpHor.locate('TPV_FEC'+';'+'TPV_GRU',vararrayof([Bases.Query3.fieldbyname('TPV_FEC').asstring, Bases.Query3.fieldbyname('tpv_Gcai').asstring]),[]);
                       end;

                        if trobat then
                        Bases.TmpHor.edit
                        else
                        Bases.TmpHor.append;

                      Bases.TmpHor.fieldbyname('TPV_GRU').asString:= Bases.Query3.fieldbyname('tpv_Gcai').asstring;
                      Bases.TmpHor.fieldbyname('TPV_DES').asString:= Bases.Query3.fieldbyname('TPV_DES').asstring;

                      if not CheckDia.Checked then  //NO sumar botigues
                      Bases.TmpHor.fieldbyname('TPV_doc').asstring:= emp1;

                      if CheckSub.Checked then
                      Bases.TmpHor.fieldbyname('TPV_FEC').asString:=Bases.Query3.fieldbyname('tpv_fec').asstring;

                                  if (boxSerie.Checked)  //Separa el A del B total
                                     and (Bases.Query3.fieldbyname('TPV_TEN').Asstring='B') and  not (hay_mes) then
                                  begin
                                  Bases.TmpHor.fieldbyname('tpv_can2').asfloat:=Bases.TmpHor.fieldbyname('tpv_can2').asfloat+Bases.Query3.fieldbyname('TPV_IMP').asfloat;
                                  Bases.TmpHor.fieldbyname('tpv_can2').asString:= FloattostrF( Bases.TmpHor.fieldbyname('tpv_can2').asfloat,ffFixed,12, 2);
                                  Bases.TmpHor.fieldbyname('tpv_TEN').asString:=Bases.Query3.fieldbyname('TPV_TEN').Asstring;
                                          total2:=total2+ Bases.Query3.fieldbyname('TPV_IMP').asfloat;
                                  end
                                  else
                                     begin
                                     Bases.TmpHor.fieldbyname('tpv_can1').asfloat:=Bases.TmpHor.fieldbyname('tpv_can1').asfloat+Bases.Query3.fieldbyname('TPV_IMP').asfloat;
                                     Bases.TmpHor.fieldbyname('tpv_can1').asString:= FloattostrF( Bases.TmpHor.fieldbyname('tpv_can1').asfloat,ffFixed,12, 2);
                                     Bases.TmpHor.fieldbyname('tpv_TEN').asString:=Bases.Query3.fieldbyname('TPV_TEN').Asstring;
                                          total1:=total1+ Bases.Query3.fieldbyname('TPV_IMP').asfloat;
                                     end;  //boxserie
                              if (boxSerie.Checked) then {suma A+B}
                              Bases.TmpHor.fieldbyname('tpv_can3').asfloat:=Bases.TmpHor.fieldbyname('tpv_can1').asfloat+Bases.TmpHor.fieldbyname('tpv_can2').asfloat;

                          if tipo=2 then
                          begin
                              if (Cart.checked) or (Cgart.checked) then
                              begin
                              Bases.TmpHor.fieldbyname('tpv_can3').asfloat:=Bases.TmpHor.fieldbyname('tpv_can1').asfloat+Bases.TmpHor.fieldbyname('tpv_can2').asfloat;
                              Bases.TmpHor.fieldbyname('tpv_can7').asfloat:=Bases.TmpHor.fieldbyname('tpv_can7').asfloat+Bases.Query3.fieldbyname('TPV_CAN').asfloat;
                              end;
                          end;

                        Bases.TmpHor.post;
                        end;
                           Bases.Query3.next;
                    end;

                      if hay_dato then
                      begin
                         if tipo=6 then
                         begin
                         Bases.TpvTemp.append;
                         Bases.TpvTemp.fieldbyname('TPV_DES').asstring:= dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                         Bases.TpvTemp.post;
                         end
                         else
                            if CheckDia.Checked then  //sumar botigues
                            begin
                            Bases.TmpHor.append;
                            Bases.TmpHor.fieldbyname('TPV_DES').asstring:= dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                            Bases.TmpHor.post;
                            end;
                      end;      //hay_dato
                 end;                       //IVAS CAIXA
                     if tipo=2 then
                     Rellena;
              end;
               dgeneral.TIENDA.next;
           end;          {hay sel}

                  Bases.Query3.close;       // Prepara el llistat
                  Bases.Query3.sql.clear;

              if tipo=6 then        // IVAS CAIXA
              Bases.query3.sql.add('select * FROM "'+Bases.TPVTEMP.Tablename+'"'+'Order by TPV_NUM,TPV_FEC,TPV_CAN')
              else
              begin                // INFORME DE CAJA
                    // CALCULA EL %
              if not (Cart.Checked) and not (Cgart.checked) then
              begin
                    Bases.TmpHor.First;
                while not Bases.TmpHor.Eof do
                begin
                  try
                  Bases.TmpHor.Edit;
                  Bases.TmpHor.fieldbyname('TPV_IMP1').asfloat:=(Bases.TmpHor.fieldbyname('TPV_CAN1').asfloat/total1)*100;
                  Bases.TmpHor.fieldbyname('TPV_IMP1').asString:=FloatToStrF(Bases.TmpHor.fieldbyname('TPV_IMP1').asfloat,ffFixed, 10, 2);
                    if Bases.TmpHor.fieldbyname('TPV_CAN2').asfloat>0 then
                    Bases.TmpHor.fieldbyname('TPV_IMP2').asfloat:=(Bases.TmpHor.fieldbyname('TPV_CAN2').asfloat/total2)*100;
                  Bases.TmpHor.fieldbyname('TPV_IMP2').asString:=FloatToStrF(Bases.TmpHor.fieldbyname('TPV_IMP2').asfloat,ffFixed, 10, 2);
                    if Bases.TmpHor.fieldbyname('TPV_CAN3').asfloat>0 then
                    Bases.TmpHor.fieldbyname('TPV_IMP3').asfloat:=(Bases.TmpHor.fieldbyname('TPV_CAN3').asfloat/(total1+total2))*100;
                  Bases.TmpHor.fieldbyname('TPV_IMP3').asString:=FloatToStrF(Bases.TmpHor.fieldbyname('TPV_IMP3').asfloat,ffFixed, 10, 2);
                  Bases.TmpHor.Post;
                  except
                  end;
                Bases.TmpHor.next;
                end;
              end;
                  Bases.TmpHor.append;
                  Bases.TmpHor.post;

                if CheckDia.Checked then  //sumar botigues
                Bases.query3.sql.add('select * FROM "'+Bases.TMPHOR.Tablename+'"'+'Order by TPV_FEC,TPV_GRU,G_CAJ,G_TIP,G_CLI')
                else
                Bases.query3.sql.add('select * FROM "'+Bases.TMPHOR.Tablename+'"'+'Order by TPV_DOC,TPV_FEC,TPV_GRU,G_CAJ,G_TIP,G_CLI');
            end;
             Bases.Query3.open;
           Screen.Cursor := crDefault;

        if hay_mes then
        begin
        hay_mes:=False;
        Exit;
        end;
               if tipo=6 then    // IVAS CAIXA
               begin
               ListIva(imp);
               Exit;
               end;

               if (Cgart.Checked) or (Cart.checked) then
               begin
               aQRepCaja1:=TQRepCaja1.Create(nil);
               aQRepCaja1.PrinterSettings.PrinterIndex:=ImpLis;
               aQRepCaja1.ReportTitle:=caption;
               aQRepCaja1.Qrlabel7.Caption:=caption;
               aQRepCaja1.QRlabel10.Caption:=Ms(34);
               aQrepCaja1.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                              ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;
               if (dbTurno.text<>'')  then
               aQrepCaja1.QRLabel1.caption:=  aQrepCaja1.QRLabel1.caption+' '+dbTurno.Text;

                if imp then
                begin
                aQrepCaja1.Print;
                aQrepCaja1.free;
                end
                else
                begin
                aQrepCaja1.Preview; //per Pantalla
	        aQrepCaja1.free;
	        application.ProcessMessages;
                end;
                    Exit;
              end;

                 aQRepCaja:=TQRepCaja.Create(nil);
                 aQRepCaja.PrinterSettings.PrinterIndex:=ImpLis;
                 aQRepCaja.ReportTitle:=caption;
                 aQRepCaja.Qrlabel7.Caption:=caption;
                 aQRepCaja.QRlabel4.Caption:=Ms(197);
                 aQRepCaja.QRlabel10.Caption:=Ms(316);
                 aQrepCaja.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                              ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;

               if (dbTurno.text<>'')  then
               aQrepCaja.QRLabel1.caption:=  aQrepCaja.QRLabel1.caption+' '+dbTurno.Text;

               if NOT CheckDia.Checked then      //NO sumar botigues
               aQrepCaja.QRBand3.Enabled:=True;

                 if not (BoxSerie.Checked) then
                 begin
                 aQrepCaja.QRLabel2.caption:='';
                 aQrepCaja.QRLabel3.caption:='';
                 aQrepCaja.QRLabel6.caption:='';
                 aQrepCaja.QRLabel9.caption:='';
                 aQrepCaja.QRLabel4.caption:='';
                 end;
                      if Boxserie.checked then
                      aQRepCaja.Qrlabel7.Caption:=aQRepCaja.Qrlabel7.Caption+' - Total'
                      else
                      if Dbserie.Text='B' then
                      aQRepCaja.Qrlabel7.Caption:=aQRepCaja.Qrlabel7.Caption+' - B';

                if imp then
                begin
                aQrepCaja.Print;
                aQrepCaja.free;
                end
                else
                begin
                aQrepCaja.Preview; //per Pantalla
	        aQrepCaja.free;
	        application.ProcessMessages;
                end;
        end;


        3:            //INFORME de Caixers
        begin
       Screen.Cursor := crHourGlass;
                dgeneral.TIENDA.First;
           while not (dgeneral.TIENDA.eof) do   {hay sel}
           begin
               emp1:= dgeneral.TIENDA.fieldbyname('EM_COD').asString;

              if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI') and (FileExists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db')) then
              begin
              Bases.Query3.close;
              Bases.Query3.sql.clear;
              Bases.Query3.sql.add('SELECT TPV_TOT,TPV_TMON,TPV_CAI as TPV_ART,TPV_NOM');
              Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\CENTRAL\'+emp1+'\'+any_Act+'\T21CAB.db"');
              Bases.Query3.sql.add('where (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
              Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
                  if not (BoxSerie.Checked) then
                  Bases.Query3.sql.add('AND (TPV_TEN'+'='''+Dbserie.text+''')');

              Bases.Query3.SQL.Add('Order by TPV_CAI');
              Bases.Query3.open;
                                     { PASA LOS DATOS AL ABTMP }
                  while not Bases.Query3.Eof do
                  begin
                       if Bases.TpvTemp.locate('TPV_ART',Bases.Query3.fieldbyname('TPV_ART').asstring,[]) then
                       Bases.TpvTemp.edit
                       else
                         begin
                         Bases.TpvTemp.append;
                         Bases.TpvTemp.fieldbyname('TPV_DES').asString:= Bases.Query3.fieldbyname('TPV_NOM').asstring;
                         Bases.TpvTemp.fieldbyname('TPV_ART').asString:= Bases.Query3.fieldbyname('TPV_ART').asstring;
                         Bases.TpvTemp.fieldbyname('TPV_CAN').asInteger:=0;
                         Bases.TpvTemp.fieldbyname('tpv_imp').asfloat:=0;
                         end;
                      Bases.TpvTemp.fieldbyname('TPV_IMP').asFloat:= Bases.TpvTemp.fieldbyname('TPV_IMP').asfloat+Bases.query3.fieldbyname('TPV_TOT').asfloat+Bases.query3.fieldbyname('TPV_TMON').asfloat;
                      Bases.TpvTemp.fieldbyname('tpv_imp').asString:= FloattostrF( Bases.TpvTemp.fieldbyname('tpv_imp').asfloat,ffFixed,12, 2);
                      Bases.TpvTemp.fieldbyname('TPV_CAN').asInteger:=Bases.TpvTemp.fieldbyname('TPV_CAN').asInteger+1;
                      Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:= '9999';
                  Bases.Query3.next;
                  end;
                         Bases.TpvTemp.append;
                         Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:= emp1;
                         Bases.TpvTemp.fieldbyname('TPV_DES').asstring:= dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                         Bases.TpvTemp.post;
               end;
                dgeneral.TIENDA.next;
           end;          {hay sel}
                                   { prepara el llistat }
           Bases.TpvTemp.append;
           Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:= '9998';
           Bases.TpvTemp.post;

           Bases.Query3.close;
           Bases.Query3.sql.clear;
           Bases.Query3.sql.add('select * FROM "'+Bases.TPVTEMP.Tablename+'"'+'Order by TPV_NUM,TPV_ART');
           Bases.Query3.open;
       Screen.Cursor := crDefault;

           aQRepCaixer:=TQRepCaixer.Create(nil);
           aQRepCaixer.PrinterSettings.PrinterIndex:=ImpLis;
           aQRepCaixer.qrlabel4.Caption:=Ms(557);
           aQRepCaixer.qrlabel3.Caption:='Tiquets';
           aQRepCaixer.qrlabel7.Caption:=Caption;
           aQRepCaixer.qrlabel5.Caption:='';
           aQRepCaixer.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                     ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));
                if Boxserie.checked then
                aQRepCaixer.Qrlabel7.Caption:=aQRepCaixer.Qrlabel7.Caption+' - Total'
                else
                if Dbserie.Text='B' then
                aQRepCaixer.Qrlabel7.Caption:=aQRepCaixer.Qrlabel7.Caption+' - B';

	        if imp then
                begin
                aQRepCaixer.Print;   //per Impresora
                aQRepCaixer.free;
                end
  	           else
                   begin
                   aQRepCaixer.Preview; //per Pantalla
	 	   aQRepCaixer.free;
                   application.ProcessMessages;
                   end;
            end;

      4:            //INFORME Descuadres
      begin
   Screen.Cursor := crHourGlass;

            dgeneral.TIENDA.First;
       while not (dgeneral.TIENDA.eof) do          //hay sel
       begin
        emp1:= dgeneral.TIENDA.fieldbyname('EM_COD').asString;
         if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI') and (FileExists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db'))  then
         begin
         Bases.Query3.close;
          Bases.Query3.sql.clear;
          Bases.Query3.sql.add('SELECT * FROM');
          Bases.Query3.sql.add('"'+unitat+'\FACWIN\'+emp_act+'\CENTRAL\'+emp1+'\'+any_Act+'\T24CIE.db"');
          Bases.Query3.sql.add('WHERE (NUM_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
          Bases.Query3.sql.add('AND (NUM_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
          Bases.Query3.open;
               while not Bases.Query3.Eof do
               begin
                  Bases.TpvTemp.append;
                  Bases.TpvTemp.fieldbyname('TPV_FEC').asString:= Bases.query3.fieldbyname('NUM_FEC').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_Z').asString:= Bases.query3.fieldbyname('NUM_Z').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_HOR').asString:= Bases.query3.fieldbyname('NUM_HOR').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_CAI').asString:= Bases.query3.fieldbyname('NUM_CAI').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_CLI').asString:= Bases.query3.fieldbyname('NUM_TIC').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_imp').asString:= Bases.query3.fieldbyname('TIC_TOT').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_CAN').asString:= Bases.query3.fieldbyname('TIC_CRE').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_PRE').asString:= Bases.query3.fieldbyname('TOT_CAI').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_IMP1').asString:= Bases.query3.fieldbyname('TIC_SAL').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_CAN1').asString:= Bases.query3.fieldbyname('TIC_CAN').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_PRE1').asString:= Bases.query3.fieldbyname('TIC_CUA').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_DES1').asString:= Bases.query3.fieldbyname('TIC_CUA1').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_DES2').asString:= Bases.query3.fieldbyname('TIC_DES').asstring;

                  Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:=emp1;
                  Bases.TpvTemp.fieldbyname('TPV_DES').asstring:= dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                  Bases.TpvTemp.post;
                Bases.Query3.next;
               end;
          end;
             dgeneral.TIENDA.next;
        end;          {hay sel}

           Bases.Query3.close;
           Bases.Query3.sql.clear;
           Bases.Query3.sql.add('select * FROM "'+Bases.TPVTEMP.Tablename+'"');
               if checkSub.Checked then
               Bases.Query3.SQL.Add('Order by TPV_NUM,TPV_PRE1')
               else
               Bases.Query3.SQL.Add('Order by TPV_NUM,TPV_FEC,TPV_Z');
           Bases.Query3.open;
   Screen.Cursor := crDefault;

         aQRepCua:=TQRepCua.Create(nil);
         aQRepCua.PrinterSettings.PrinterIndex:=ImpLis;
         aQRepCua.ReportTitle:=caption;
         aQrepCua.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                 ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;
         aQrepCua.QRLabel7.caption:=Caption;
         aQrepCua.QRLabel4.caption:=ms(197);
         aQrepCua.QRLabel11.caption:=ms(294);
         aQrepCua.QRLabel3.caption:=ms(564);
         aQrepCua.QRLabel9.caption:='T.'+ms(159);
         aQrepCua.QRLabel14.caption:=ms(365);
         aQrepCua.QRLabel12.caption:=ms(353);
         aQrepCua.QRLabel13.caption:=ms(575);
         aQrepCua.QRLabel16.caption:=copy(ms(557),1,3)+'.';
         aQrepCua.QRLabel6.caption:='C.'+ms(576)+':';
         aQrepCua.QRLabel17.caption:='C.'+ms(577)+':';
                    if imp then
                    begin
                    aQrepCua.Print;
                    aQRepCua.free;
                    end
                    else
                    begin
                    aQrepCua.Preview; //per Pantalla
		    aQrepCua.free;
	            application.ProcessMessages;
                    end;
          end;

        5:                // Estadística / Estadistica tiquets
        begin
        Screen.Cursor := crHourGlass;

              dgeneral.TIENDA.First;
        while not (dgeneral.TIENDA.eof) do   {hay sel}
        begin
        emp1:= dgeneral.TIENDA.fieldbyname('EM_COD').asString;
         if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI') and (FileExists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db')) then  { Canvi d'any i Empresa }
         begin
         num_tic:=0;
         venta:=0;
              Bases.Query3.close;
              Bases.Query3.sql.clear;
              Bases.Query3.sql.add('SELECT TPV_TOT,TPV_TMON,TPV_Z FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\CENTRAL\'+emp1+'\'+any_Act+'\T21CAB.db"');
              Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
              Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
                 if not (CheckSub.checked) then
                 Bases.Query3.sql.add('AND TPV_TOT<>0');
                 if (dbTurno.text<>'')  then
                 Bases.Query3.sql.add('AND TPV_TUR='+inttostr(dbTurno.KeyValue));
              Bases.Query3.SQL.Add('Order by TPV_Z');
              Bases.Query3.open;
           while not Bases.Query3.Eof do       { Total tiquets }
           begin
           venta:=venta+Bases.Query3.fieldbyname('TPV_TOT').asfloat+Bases.query3.fieldbyname('TPV_TMON').asfloat;
           num_tic:=num_tic+1;
              Bases.Query3.Next;
           end;
              Bases.TMPHOR.append;
              Bases.TMPHOR.fieldbyname('TPV_DOC').asstring:= dgeneral.TIENDA.fieldbyname('EM_COD').asstring;
              Bases.TMPHOR.fieldbyname('TPV_DES').asstring:= dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
              Bases.TMPHOR.fieldbyname('TPV_CAN3').asFloat:= num_tic;
              Bases.TMPHOR.fieldbyname('TPV_CAN2').asFloat:= venta;
              Bases.TMPHOR.post;

                 { Busca l'import del Tiquet + petit i el + gran }
              Bases.Query3.close;
              Bases.Query3.sql.clear;
              Bases.Query3.sql.add('SELECT TPV_TOT FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db"');
              Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
              Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
              Bases.Query3.sql.add('AND TPV_TOT>0');
                      if (dbTurno.text<>'')  then
                      Bases.Query3.sql.add('AND TPV_TUR='+inttostr(dbTurno.KeyValue));
              Bases.Query3.SQL.Add('Order by TPV_TOT');
              Bases.Query3.open;
                    num_tic:= Bases.Query3.fieldbyname('TPV_TOT').asfloat;
              Bases.Query3.last;

              Bases.TMPHOR.edit;
              Bases.TMPHOR.fieldbyname('TPV_CAN7').asFloat:= num_tic;
              Bases.TMPHOR.fieldbyname('G_SAL').asFloat:= Bases.Query3.fieldbyname('TPV_TOT').asfloat;
              Bases.TMPHOR.post;

                 { Busca el temps entre tiquets d'una Z }
                 Bases.TpvTemp.close;
                 Bases.TpvTemp.EmptyTable;
                 Bases.TpvTemp.Open;

              Bases.Query3.close;
              Bases.Query3.sql.clear;         //NO TOCAR
              Bases.Query3.sql.add('SELECT TPV_Z,TPV_DOC,TPV_TOT,TPV_HOR,TPV_FEC FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db"');
              Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
              Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
                 if (dbTurno.text<>'')  then
                 Bases.Query3.sql.add('AND TPV_TUR='+inttostr(dbTurno.KeyValue));

              Bases.Query3.sql.add('AND TPV_TOT>0 order BY TPV_Z,TPV_DOC');
              Bases.Query3.open;
                numZ:=Bases.Query3.FieldByName('TPV_Z').asString;

            while not Bases.Query3.Eof do
            begin
              if Bases.Query3.FieldByName('TPV_HOR').asString<>'' then
              begin
              horaC:=Bases.Query3.FieldByName('TPV_HOR').asString;
              fecha:=Bases.Query3.FieldByName('TPV_FEC').asString;

              Bases.Query3.next;
           if Bases.Query3.FieldByName('TPV_Z').asstring=numZ then
           begin
               if strtotime( Bases.Query3.FieldByName('TPV_HOR').asString)>= strtotime('00:00') then
               begin
               Hora_fin:= strtotime( '23:59') - strtotime( horac );
               Hora_fin:= Hora_fin + (  strtotime( Bases.Query3.FieldByName('TPV_HOR').asString) - strtotime( '00:00') );
               Hora_fin:= Hora_fin + strtotime( '00:01');
               camp:= timetostr( Hora_fin );
               end
               else
               camp:= timetostr( strtotime(Bases.Query3.FieldByName('TPV_HOR').asString)-strtotime(horaC));

               camp:= copy(camp,1,pos(':',camp)+2);   //quita el :
               camp:=copy(camp,1,pos(':',camp)-1)+DecimalSeparator+copy(camp,pos(':',camp)+1,2);

                 if (strtofloat(camp)>0) and (strtofloat(camp)<2) then
                   if not Bases.TpvTemp.locate('TPV_IMP',camp,[]) then
                   begin
                     Bases.TPVTEMP.append;
                     Bases.TPVTEMP.fieldbyname('TPV_FEC').asstring:=fecha;
                     Bases.TPVTEMP.fieldbyname('TPV_HOR').asstring:=horaC;    // no tocar
                     Bases.TPVTEMP.fieldbyname('TPV_IMP').asstring:= camp;
                     Bases.TPVTEMP.fieldbyname('TPV_ANY').asstring:=Bases.Query3.FieldByName('TPV_HOR').asString;
                     Bases.TPVTEMP.Post;
                   end;
                 end
                 else           //num_tic
                 numZ:=Bases.Query3.FieldByName('TPV_Z').asString;
              end
              else
              Bases.Query3.Next;
            end;
                { ORDENA i Busca els 3 temps d'espai mes grans }
                      Bases.Query3.close;
                      Bases.Query3.sql.clear;
                      Bases.Query3.sql.add('select * FROM "'+Bases.TPVTEMP.Tablename+'"');
                      Bases.Query3.SQL.Add('Order by TPV_IMP DESC');
                      Bases.Query3.open;

                     Bases.TMPHOR.append;            //1º resultat
                     Bases.TMPHOR.fieldbyname('TPV_DOC').asstring:= dgeneral.TIENDA.fieldbyname('EM_COD').asstring;
                     Bases.TMPHOR.fieldbyname('TPV_DES').asstring:= dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                     Bases.TMPHOR.fieldbyname('G_HOR').asString:= Bases.Query3.fieldbyname('TPV_HOR').asstring;
                     Bases.TMPHOR.fieldbyname('TPV_CAN2').asString:= Bases.Query3.fieldbyname('TPV_IMP').asstring;
                     Bases.TMPHOR.fieldbyname('G_CAJ').asstring:= '2';
                     Bases.TMPHOR.fieldbyname('TPV_FEC').asString:= Bases.Query3.fieldbyname('TPV_FEC').asstring;
                             hora_fin:=0;
                     hora:=FloatToStrF(Bases.TMPHOR.fieldbyname('TPV_CAN2').asfloat,ffFixed,10,2);

                      if pos(DecimalSeparator,hora)=0 then
                      hora:= hora+DecimalSeparator+'00';
                        hora_fin:= hora_fin+ strtotime( copy(hora,1,pos(DecimalSeparator,hora)-1)+':'+copy(hora,pos(DecimalSeparator,hora)+1,2) );

                              Bases.Query3.Next;     //2º resultat
                     if not Bases.Query3.Eof then
                     begin
                     Bases.TMPHOR.fieldbyname('G_HORE').asString:= Bases.Query3.fieldbyname('TPV_HOR').asstring;
                     Bases.TMPHOR.fieldbyname('TPV_CAN3').asString:= Bases.Query3.fieldbyname('TPV_IMP').asstring;
                     Bases.TMPHOR.fieldbyname('G_des').asString:= Bases.Query3.fieldbyname('TPV_FEC').asstring;
                       hora:=FloatToStrF(Bases.TMPHOR.fieldbyname('TPV_CAN3').asfloat,ffFixed,10,2);
                           if pos(DecimalSeparator,hora)=0 then
                           hora:= hora+DecimalSeparator+'00';
                     hora_fin:= hora_fin+ strtotime( copy(hora,1,pos(DecimalSeparator,hora)-1)+':'+copy(hora,pos(DecimalSeparator,hora)+1,2) );
                     end;
                              Bases.Query3.Next;      //3º resultat
                     if not Bases.Query3.Eof then
                     begin
                     Bases.TMPHOR.fieldbyname('G_HORS').asString:= Bases.Query3.fieldbyname('TPV_HOR').asstring;
                     Bases.TMPHOR.fieldbyname('G_SAL').asString:= Bases.Query3.fieldbyname('TPV_IMP').asstring;
                     Bases.TMPHOR.fieldbyname('G_NOMJ').asString:= Bases.Query3.fieldbyname('TPV_FEC').asstring;
                         hora:=FloatToStrF(Bases.TMPHOR.fieldbyname('G_SAL').asfloat,ffFixed,10,2);
                         if pos(DecimalSeparator,hora)=0 then
                         hora:= hora+DecimalSeparator+'00';
                     hora_fin:= hora_fin+ strtotime( copy(hora,1,pos(DecimalSeparator,hora)-1)+':'+copy(hora,pos(DecimalSeparator,hora)+1,2) );
                     end;
                     Bases.TMPHOR.fieldbyname('G_NOMC').asString:= timetostr(hora_fin);
                     Bases.TMPHOR.post;
             end;
                dgeneral.TIENDA.next;
          end;                          {hay sel}
              Bases.Query3.close;
              Bases.Query3.sql.clear;
              Bases.Query3.sql.add('select * FROM "'+Bases.TMPHOR.Tablename+'"'+' Order by G_CAJ,TPV_DOC');
              Bases.Query3.Open;
        Screen.Cursor := crDefault;

         aQRepEstTic:=TQRepEstTic.Create(nil);
         aQRepEstTic.PrinterSettings.PrinterIndex:=ImpLis;
         aQRepEstTic.ReportTitle:=caption;
         aQRepEstTic.QRLabel7.caption:=Caption;
         aQRepEstTic.QRLabel1.caption:='Del '+editdate1.text+' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                 ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;
                    if imp then
                    begin
                    aQRepEstTic.Print;
                    aQRepEstTic.free;
                    end
                    else
                    begin
                    aQRepEstTic.Preview; //per Pantalla
		    aQRepEstTic.free;
	            application.ProcessMessages;
                    end;

        end;  { Fin est. tiquet}

        7: begin                           //albarans venda/devolució
           dgeneral.TIENDA.First;
       while not (dgeneral.TIENDA.eof) do   {hay sel}
       begin
       emp1:=dgeneral.TIENDA.fieldbyname('EM_COD').asString;

         if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI') and (FileExists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db')) then
         begin
         empG:=emp1;

           if (dgeneral.TIENDA.fieldbyname('EM_TEN1').asString<>'')
              and (dgeneral.TIENDA.fieldbyname('EM_TEN1').asString<>'0') then
          begin
           Bases.Query3.close;     //Mira si amb la que te de sumar esta marcada com SI
           Bases.Query3.sql.clear;
           Bases.Query3.sql.add('SELECT EM_SEL FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\T49TEN.db"');
           Bases.Query3.sql.add('WHERE (EM_COD='''+dgeneral.TIENDA.fieldbyname('EM_TEN1').asString+''')');
           Bases.Query3.open;
               if Bases.Query3.fieldbyname('em_sel').asstring='SI' then
               empG:= dgeneral.TIENDA.fieldbyname('EM_TEN1').asString;
          end;

           if dgeneral.TIENDA.fieldbyname('EM_CLI').asString<>'' then
           begin
           Bases.Query3.close;           //Abarans del FACWIN
           Bases.Query3.sql.clear;
           Bases.Query3.sql.add('SELECT LIN_ART,LIN_DES,LIN_ENC,sum(LIN_CAN) as LIN_CAN FROM ALBLIN');
           Bases.Query3.sql.add('WHERE (LIN_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
           Bases.Query3.sql.add('AND (LIN_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
           Bases.Query3.sql.add('AND (LIN_CLI='''+dgeneral.TIENDA.fieldbyname('EM_CLI').asString+''')');

           if (Edit1.text<>'') and (Edit2.Text<>'') then
           begin
           Bases.Query3.sql.add('AND LIN_ART>='+edit1.Text);
           Bases.Query3.sql.add('AND LIN_ART<='+edit2.Text);
           end;

       Bases.Query3.sql.add('GROUP BY LIN_ART,lin_des,LIN_ENC ORDER BY LIN_ART');
       Bases.Query3.Open;
            while not(Bases.Query3.eof) do
            begin
               if (Bases.Query3.Fieldbyname('LIN_ART').asstring<>'')
                 and (Bases.Query3.Fieldbyname('LIN_ENC').asstring<>'S') then
               begin
               grabar:=True;
               Dgeneral.ARTICULO.locate('ART_COD',Bases.Query3.Fieldbyname('LIN_ART').asstring, []);

                  if (dbart.text<>'') then
                  begin
                     if inttostr(Dbart.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_GRU').asstring then
                     grabar:=False;
                  end;
                  if (dbCai.text<>'') then
                  begin
                     if inttostr(Dbcai.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_TPV').asstring then
                     grabar:=False;
                  end;
                  if (dbTip.text<>'') then
                  begin
                     if inttostr(DbTip.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_MOD').asstring then
                     grabar:=False;
                  end;

                 if grabar then
                 begin
                   if Bases.TMPHOR.locate('G_CAJ'+';'+'TPV_DOC',vararrayof([empG,Bases.Query3.Fieldbyname('LIN_ART').asstring]),[]) then
                   Bases.TMPHOR.edit
                   else
                   begin
                   Bases.TMPHOR.append;
                   Bases.TMPHOR.fieldbyname('G_CAJ').asstring:= empG;    //G_COD
                   Bases.TMPHOR.fieldbyname('TPV_DOC').asstring:= Bases.Query3.Fieldbyname('LIN_ART').asstring;
                   Bases.TMPHOR.fieldbyname('G_NOMC').asstring:= Bases.Query3.Fieldbyname('LIN_DES').asstring;
                   end;
                                           // G_NOMJ
                 Bases.TMPHOR.fieldbyname('TPV_CAN1').asfloat:=Bases.TMPHOR.fieldbyname('TPV_CAN1').asfloat+Bases.Query3.Fieldbyname('LIN_CAN').asfloat;
                 Bases.TMPHOR.Post;
                 end;
               end;
                  Bases.Query3.Next;
              end;
             end;  //clie<>''

        Bases.Query3.close;              // Valoració fulla = Real
        Bases.Query3.sql.clear;
        Bases.Query3.sql.add('SELECT LIN_ART,LIN_DES,SUM(LIN_SER) as LIN_SER');
        Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T72PED.db"');
        Bases.Query3.sql.add('WHERE (LIN_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.Query3.sql.add('AND (LIN_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');

                if (Edit1.text<>'') and (Edit2.Text<>'') then
                begin
                Bases.Query3.sql.add('AND LIN_ART>='+edit1.Text);
                Bases.Query3.sql.add('AND LIN_ART<='+edit2.Text);
                end;

        Bases.Query3.sql.add('GROUP BY LIN_ART,LIN_DES ORDER BY LIN_ART');
        Bases.Query3.Open;
            while not(Bases.Query3.eof) do
            begin
              if Bases.Query3.Fieldbyname('LIN_ART').asstring<>'' then
              begin
              grabar:=True;
              Dgeneral.ARTICULO.locate('ART_COD',Bases.Query3.fieldbyname('LIN_ART').asstring, []);

                  if (dbart.text<>'') then
                  begin
                       if inttostr(Dbart.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_GRU').asstring then
                       grabar:=False;
                  end;
                  if (dbCai.text<>'') then
                  begin
                     if inttostr(Dbcai.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_TPV').asstring then
                     grabar:=False;
                  end;
                  if (dbTip.text<>'') then
                  begin
                     if inttostr(DbTip.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_MOD').asstring then
                     grabar:=False;
                  end;


               if grabar then
               begin
                 if Bases.TMPHOR.locate('G_CAJ'+';'+'TPV_DOC',vararrayof([empG,Bases.Query3.fieldbyname('LIN_ART').asstring]),[]) then
                 Bases.TMPHOR.edit
                 else
                    begin
                    Bases.TMPHOR.append;
                    Bases.TMPHOR.fieldbyname('G_CAJ').asstring:= empG;    //G_COD
                    Bases.TMPHOR.fieldbyname('TPV_DOC').asstring:= Bases.Query3.Fieldbyname('LIN_ART').asstring;
                    Bases.TMPHOR.fieldbyname('G_NOMC').asstring:= Bases.Query3.Fieldbyname('LIN_DES').asstring;
                    end;                        //G_IMP
                      Bases.TMPHOR.fieldbyname('TPV_CAN2').asFloat:= Bases.TMPHOR.fieldbyname('TPV_CAN2').asFloat+bases.Query3.Fieldbyname('LIN_ser').asfloat;
                      Bases.TMPHOR.Post;
                 end;
              end;
                 Bases.Query3.Next;
            end;

        Bases.Query3.close;       //Ventas TPV
        Bases.Query3.sql.clear;
        Bases.Query3.sql.add('SELECT TPV_ART,TPV_DES,SUM(TPV_CAN) as TPV_CAN');
        Bases.Query3.sql.add('FROM '+ '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21LIN.db"');
        Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');

                if (Edit1.text<>'') and (Edit2.Text<>'') then
                begin
                Bases.Query3.sql.add('AND TPV_ART>='+edit1.Text);
                Bases.Query3.sql.add('AND TPV_ART<='+edit2.Text);
                end;

        if not (CheckB2.checked) then
        Bases.Query3.sql.add('AND TPV_IMP<>0');

        Bases.Query3.sql.add('GROUP BY TPV_ART,TPV_DES ORDER BY TPV_ART');
        Bases.Query3.Open;
                              { VENTAS TPV  LAS PASA AL ALBTMP }
            while not(Bases.Query3.eof) do
            begin
              if Bases.Query3.Fieldbyname('TPV_ART').asstring<>'' then
              begin
              grabar:=True;
              art_Alb:=Bases.Query3.fieldbyname('TPV_ART').asstring;
                  Dgeneral.ARTICULO.locate('ART_COD',art_alb, []);

                  if (dbart.text<>'') then
                  begin
                       if inttostr(Dbart.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_GRU').asstring then
                       grabar:=False;
                  end;
                  if (dbCai.text<>'') then
                  begin
                     if inttostr(Dbcai.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_TPV').asstring then
                     grabar:=False;
                  end;
                  if (dbTip.text<>'') then
                  begin
                     if inttostr(DbTip.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_MOD').asstring then
                     grabar:=False;
                  end;

               if grabar then
               begin
                 if Bases.TMPHOR.locate('G_Caj'+';'+'TPV_DOC',vararrayof([empG,art_Alb]),[]) then
                 Bases.TMPHOR.edit
                 else
                    begin
                    Bases.TMPHOR.append;
                    Bases.TMPHOR.fieldbyname('G_Caj').asstring:= empG;
                    Bases.TMPHOR.fieldbyname('TPV_DOC').asstring:= Bases.Query3.Fieldbyname('TPV_ART').asstring;
                    Bases.TMPHOR.fieldbyname('G_NOMC').asstring:= Bases.Query3.Fieldbyname('TPV_DES').asstring;
                    end;
                      Bases.TMPHOR.fieldbyname('G_SAL').asFloat:=Bases.TMPHOR.fieldbyname('G_SAL').asFloat+Bases.Query3.Fieldbyname('TPV_CAN').asfloat;
                      Bases.TMPHOR.Post;
                 end;
              end;
                 Bases.Query3.Next;
            end;

     for n:=1 to 2 do             { ALBARANS DEL CENTRAL T73ALB }
     begin
        Bases.Query3.close;
        Bases.Query3.sql.clear;
        Bases.Query3.sql.add('SELECT TPV_ART,TPV_DES,TPV_CAN,TPV_CLI');
        Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T73ALBL.db"');
        Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
          if n=1 then
          Bases.Query3.sql.add('AND TPV_CAN>0')         {Entradas}
          else
          Bases.Query3.sql.add('AND TPV_CAN<0');        {Salidas}

                if (Edit1.text<>'') and (Edit2.Text<>'') then
                begin
                Bases.Query3.sql.add('AND TPV_ART>='+edit1.Text);
                Bases.Query3.sql.add('AND TPV_ART<='+edit2.Text);
                end;
        Bases.Query3.sql.add('ORDER BY TPV_ART');
        Bases.Query3.Open;

            while not(Bases.Query3.eof) do
            begin
              if Bases.Query3.Fieldbyname('TPV_ART').asstring<>'' then
              begin
              art_alb:= Bases.Query3.fieldbyname('TPV_ART').asstring;
              grabar:=True;
                    Dgeneral.ARTICULO.locate('ART_COD',art_alb, []);

                  if (dbart.text<>'') then
                  begin
                       if inttostr(Dbart.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_GRU').asstring then
                       grabar:=False;
                  end;
                  if (dbCai.text<>'') then
                  begin
                     if inttostr(Dbcai.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_TPV').asstring then
                     grabar:=False;
                  end;
                  if (dbTip.text<>'') then
                  begin
                     if inttostr(DbTip.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_MOD').asstring then
                     grabar:=False;
                  end;

               if grabar then
               begin
                   if Bases.TMPHOR.locate('G_CAJ'+';'+'TPV_DOC',vararrayof([empG,art_Alb]),[]) then
                   Bases.TMPHOR.edit
                   else
                   begin
                   Bases.TMPHOR.append;
                   Bases.TMPHOR.fieldbyname('G_CAJ').asstring:= empG;
                   Bases.TMPHOR.fieldbyname('TPV_DOC').asstring:= art_alb;
                   Bases.TMPHOR.fieldbyname('G_NOMC').asstring:= Bases.Query3.Fieldbyname('TPV_DES').asstring;
                   end;
                                                     //G_TOT
                   if Bases.Query3.Fieldbyname('TPV_CLI').asstring='-1' then //DEVOLUCIONS
                   Bases.TMPHOR.fieldbyname('TPV_CAN4').asfloat:= Bases.TMPHOR.fieldbyname('TPV_CAN4').asfloat+Bases.Query3.Fieldbyname('TPV_CAN').asfloat
                   else
                   begin
                       if n=1 then    // Entrada     //G_NUMZ
                       Bases.TMPHOR.fieldbyname('TPV_CAN5').asFloat:=Bases.TMPHOR.fieldbyname('TPV_CAN5').asFloat+Bases.Query3.Fieldbyname('TPV_CAN').asfloat
                       else          // Salida //G_DES
                       Bases.TMPHOR.fieldbyname('TPV_CAN6').asFloat:=Bases.TMPHOR.fieldbyname('TPV_CAN6').asfloat+(-1*Bases.Query3.Fieldbyname('TPV_CAN').asfloat);
                    end;
                Bases.TMPHOR.Post;
                end;
             end;
                 Bases.Query3.Next;
            end;                { Fi Albarans central }
        end;            {for}
            end;
        dgeneral.TIENDA.next;
        end;

                         Bases.TMPHOR.First;
           if Bases.TMPHOR.eof then
           begin
           Missatge(Ms(229), Ms(105), Application, mb_ok+mb_iconHand);
           Exit;
           end;
               Bases.Query3.close;
               Bases.Query3.sql.clear;
               Bases.Query3.sql.add('SELECT * FROM "'+Bases.TMPHOR.Tablename+'"'+' order by G_CAJ,tpv_doc');
               Bases.Query3.Open;

            aQRepFacl:=TQRepFacl.Create(Self);
            aQRepFacl.ReportTitle:=caption;
            aQRepFacl.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
              ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;
            aQRepFacl.QRLabel7.caption:=Caption;
            aQRepFacl.QRLabel4.caption:=UPPERCASE(Ms(34));
            aQRepFacl.QRLabel11.caption:=UPPERCASE(Ms(409));
            aQRepFacl.QRLabel9.caption:=UPPERCASE(Ms(365));
                    if imp then
                    begin
                    aQRepFacl.Print;
                    aQRepFacl.free;
                    end
                    else
                    begin
                    aQRepFacl.Preview;
                    aQRepFacl.free;
                     application.ProcessMessages;
                   end;
            end;    //venda/devol.


        8,10: begin                 //llistat alb. i devol.
               dgeneral.TIENDA.First;
           while not (dgeneral.TIENDA.eof) do   {hay sel}
           begin
           emp1:= dgeneral.TIENDA.fieldbyname('EM_COD').asString;

              if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI')  and (FileExists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db'))  then
              begin
              Bases.Query3.close;
              Bases.Query3.sql.clear;
              Bases.Query3.sql.add('SELECT TPV_DOC,TPV_CLI,TPV_FEC,TPV_ART,TPV_DES,TPV_CAN');
              Bases.Query3.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T73ALBL.db"');
              Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
              Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');

              if tipo=10 then         //Devol.
              Bases.Query3.sql.add('AND TPV_CLI=-1')
              else
              Bases.Query3.sql.add('AND TPV_CLI<>-1');

                if (Edit1.text<>'') and (Edit2.Text<>'') then
                begin
                Bases.Query3.sql.add('AND TPV_ART>='+edit1.Text);
                Bases.Query3.sql.add('AND TPV_ART<='+edit2.Text);
                end;
             Bases.Query3.sql.add('ORDER BY TPV_DOC,TPV_ART,TPV_CLI');
             Bases.Query3.Open;

              Bases.Querycli.close;  //agafa les referencies
              Bases.Querycli.sql.clear;
              Bases.Querycli.sql.add('SELECT TPV_DOC,TPV_REF FROM '+ '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T73ALB.db"');
              Bases.Querycli.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
              Bases.Querycli.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
              Bases.Querycli.Open;

            while not(Bases.Query3.eof) do
            begin
              if Bases.Query3.Fieldbyname('TPV_ART').asstring<>'' then
              begin
              grabar:=True;
              art_alb:= Bases.Query3.fieldbyname('TPV_ART').asstring;
              Dgeneral.ARTICULO.locate('ART_COD',art_alb, []);

                  if (dbart.text<>'') then
                  begin
                    if inttostr(Dbart.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_GRU').asstring then
                    grabar:=False;
                  end;
                  if (dbCai.text<>'') then
                  begin
                    if inttostr(Dbcai.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_TPV').asstring then
                    grabar:=False;
                  end;
                  if (dbTip.text<>'') then
                  begin
                     if inttostr(DbTip.KeyValue)<>Dgeneral.ARTICULO.fieldbyname('ART_MOD').asstring then
                     grabar:=False;
                  end;

                       if grabar then
                       begin
                       Bases.TpvTemp.append;
                       Bases.TpvTemp.fieldbyname('TPV_CLI').asstring:= Bases.query3.fieldbyname('TPV_CLI').asString;
                       Bases.TpvTemp.fieldbyname('TPV_DOC').asstring:= Bases.query3.fieldbyname('TPV_DOC').asString;
                       Bases.TpvTemp.fieldbyname('TPV_FEC').asstring:= Bases.query3.fieldbyname('TPV_FEC').asString;
                       Bases.TpvTemp.fieldbyname('TPV_ART').asstring:= Bases.query3.fieldbyname('TPV_ART').asString;
                       Bases.TpvTemp.fieldbyname('TPV_DES').asstring:= Bases.query3.fieldbyname('TPV_DES').asString;
                       Bases.TpvTemp.fieldbyname('TPV_CAN').asstring:= Bases.query3.fieldbyname('TPV_CAN').asString;
                       Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:=emp1;
                       Bases.TpvTemp.fieldbyname('TPV_DES1').asstring:= dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                         if Bases.QueryCli.Locate('TPV_DOC',Bases.Query3.fieldbyname('TPV_DOC').asstring,[]) then
                         Bases.TpvTemp.fieldbyname('TPV_NOM').asstring:= Bases.queryCli.fieldbyname('TPV_REF').asString;
                       Bases.TpvTemp.post;
                       end;
                end;
            Bases.Query3.next;
           end;
          end;
            dgeneral.TIENDA.next;
          end;

     aQRepAlbc:=TQRepAlbc.Create(Self);
     aQRepAlbc.QRLabel1.caption:=caption;
     aQRepAlbc.ReportTitle:=caption;
     aQRepAlbc.QRLabel3.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                   ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));
     aQRepAlbc.QRLabel8.caption:=Ms(200);
     aQRepAlbc.QRLabel2.caption:=Ms(94);
     aQRepAlbc.QRLabel4.caption:=Ms(34);
            if imp then
            begin
            aQRepAlbc.Print;
            aQRepAlbc.free;
            end
            else
            begin
            aQRepAlbc.Preview;
            aQRepAlbc.free;
            application.ProcessMessages;
            end;
      end;             //albarans

   end;        //Endcase
end;




procedure TFrmListZ.ListIva(imp:bool);
var
aQRepCaja: TQRepIva;
begin
aQRepCaja:=TQRepIva.Create(nil);
aQRepCaja.PrinterSettings.PrinterIndex:=ImpLis;

if not checksub.Checked then
begin
aQRepCaja.QrExpr1.Enabled:= False;
aQRepCaja.QrLabel4.Enabled:= False;
end;

aQRepCaja.ReportTitle:=caption;
aQRepCaja.Qrlabel7.Caption:=caption;
aQRepCaja.QRlabel4.Caption:=Ms(197);
aQrepCaja.QRLabel3.caption:=Ms(260);
aQrepCaja.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
        ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;

if Boxserie.checked then
aQrepCaja.QRLabel1.Caption:=aQrepCaja.QRLabel1.Caption+' - Total'
else
if Dbserie.Text='B' then
aQrepCaja.QRLabel1.Caption:=aQrepCaja.QRLabel1.Caption+' - B';

if (dbTurno.text<>'')  then
aQrepCaja.QRLabel1.caption:=  aQrepCaja.QRLabel1.caption+' '+dbTurno.Text;

   if imp then
   begin
   aQrepCaja.Print;
   aQrepCaja.free;
   end
   else
   begin
   aQrepCaja.Preview; //per Pantalla
   aQrepCaja.free;
   application.ProcessMessages;
   end;
end;
  


procedure TFrmListZ.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
    if (key = #27) then
    close;
end;


procedure TFrmListZ.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (key=116)  and (tipo<>5) and (tipo<>4) and (tipo<7) OR (key=116) and (tipo=11) then    //F5
 begin
 panel7.visible:=not(panel7.visible);
     if Panel7.visible then
     BoxSerie.setfocus;
 end;

 if (key=117) then        //F6  organitzar caixes
  if (FrmTiendaSel.ShowModal = mrOk) and (CreaPathTienda(tie_act)) then
  frm_general.MostrarNoModal(TFrmCajaDto,'FrmCajaDto');
end;


procedure TFrmListZ.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmListZ.btnSalirClick(Sender: TObject);
begin
 close;
end;


procedure TFrmListZ.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmListZ.BtnPantClick(Sender: TObject);
begin
label2.Caption:='';
ExecQuery(False);
end;


procedure TFrmListZ.FormCreate(Sender: TObject);
var
i:Integer;
begin
checkB1.Caption:=Ms(444);
checkBt.Caption:=Ms(444);
checkB2.Caption:=Ms(444);
Ctipo.caption:=Ms(524);
label7.caption:=Ms(612);
label17.caption:=Ms(524);
label4.caption:=Ms(94)+' Inicial';
label5.caption:=Ms(94)+' Final';

Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do        //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

checkTie.Caption:=Ms(154)+Ms(518);
checkAny.Caption:=Ms(621);
FrmMes.edit1.Text:='';
hay_mes:=False;
checkdia.Caption:=Ms(73)+' '+Ms(225)+' Tiquets';
editdate1.Text:=datetostr(date);
editdate2.Text:=datetostr(date);
label3.caption:=Ms(197)+' Inicial';
label1.caption:=Ms(197)+' Final';
Label12.Caption:='';
Label13.Caption:='';
label2.Caption:='';

dbgrid1.Columns[1].title.Caption:=MS(78);
label6.caption:=Ms(64);
Cart.caption:=Ms(101);
Cgart.caption:=Ms(64);
label8.caption:=Ms(316);

tipo:=frm_general.central;

      case tipo of
         1: begin  //Informe Z
            checkdia.Visible:=True;
            CheckTerm.Visible:=True;
            BtnMes.Visible:=True;
            end;
	 2: begin                          //Caja
            caption:='Informe '+Ms(159);
            checkSub.Caption:=Ms(73)+ ' '+Ms(359);
            checkdia.Caption:='Sumar '+Ms(518);
            checkdia.Visible:=True;
            checkdia.Checked:=True;
            BtnMes.Visible:=True;
            panel6.visible:=True;
            panel8.visible:=True;
            end;
	 3: begin                   {cajeros}
            caption:='Informe '+Ms(557);
            checkSub.visible:=False;
            end;
         4: begin                   {descuadres}
            caption:='Informe '+Ms(570);
            checkSub.caption:=Ms(574);
            end;
         5: begin
            caption:='Estadística Tiquets';
            checkSub.Caption:=Ms(444);
            checkSub.Checked:=True;
            panel7.visible:=False;
            panel6.visible:=True;
            end;
         6: begin                   {IVA}
            caption:=Ms(573);
            checkSub.caption:=Ms(73);
            Checkdia.Visible:=True;
            checkdia.caption:=Ms(154)+Ms(316);
             checkdia.checked:=True;
             panel6.visible:=True;
            end;
         7: begin                   //VENDA/DEVOL.
            Caption:='Informe '+Ms(409)+'/'+Ms(348);
            checkSub.visible:=False;
            panel4.Visible:=True;
            end;
          8: begin                   //alb. almacén
            Caption:=Ms(263)+' '+Ms(72);
            panel4.Visible:=True;
            CheckB2.Visible:=False;
            end;
          9: begin                   //comprovació Z/prev.
            Caption:=Ms(550);
            checkSub.visible:=False;
            end;
          10: begin                   //alb. devol.
            Caption:=Ms(282)+Ms(348);
            panel4.Visible:=True;
            CheckB2.Visible:=False;
            end;
          11: begin                   //est.anual
            Caption:=Ms(608);
            panel5.Visible:=True;
            end;
      end;
end;



procedure TFrmListZ.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
  Action:=Cafree;
end;


procedure TFrmListZ.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;


procedure TFrmListZ.DBserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmListZ.DBGrid1DblClick(Sender: TObject);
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




procedure TFrmListZ.EditDate1Exit(Sender: TObject);
begin
 label12.caption:=Ms(24+DayofWeek(strTodate(editDate1.text)));
end;

procedure TFrmListZ.EditDate2Exit(Sender: TObject);
begin
 label13.caption:=Ms(24+DayofWeek(strTodate(editDate2.text)));
end;


procedure TFrmListZ.BtnMesClick(Sender: TObject);
var
titol,mes,sem:String;
begin
if dgeneral.TIENDA.RecordCount=0 then
Exit;

if not(FrmMes.ShowModal=mrOk) then
Exit;

sem:='';
titol:='';
 dgeneral.TIENDA.First;
while not (dgeneral.TIENDA.eof) and (titol='') do
begin
if dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI'  then  {hi ha seleccionats}
titol:= dgeneral.TIENDA.fieldbyname('EM_NOM').asString;
     dgeneral.TIENDA.next;
end;

hay_mes:=True;
mes:= inttostr(FrmMes.ComboMes.itemindex+1);
   if length(mes)=1 then
   mes:='0'+mes;

  EditDate1.Text:='01/'+mes+'/'+any_Act;
  EditDate2.Text:=inttostr(DiasMes(strtodate(Editdate1.text)))+'/'+mes+'/'+any_Act;

  if FrmMes.edit1.Text<>'' then  //per setmanes
  begin
  sem:= FrmMes.edit1.Text;

  EditDate1.Text:=FormatDateTime('dd/mm/yyyy', WeekToDate( NumSemana(sem) ) );
  EditDate2.Text:=FormatDateTime('dd/mm/yyyy', WeekToDate( NumSemana(sem)+5) );

     while DayOfWeek(strtodate(EditDate1.Text) )<>2 do  //busca el dilluns
     EditDate1.Text:=datetostr( strtodate(EditDate1.Text)-1);

     if Copy( EditDate1.Text,7,4)< any_act then  //no agafa dates de l'any passat
     EditDate1.Text:='01/01/'+any_act;

     if Copy( EditDate2.Text,7,4)> any_act then
     EditDate2.Text:='31/12/'+any_act;
  end;

 if tipo<>1 then
 checkSub.checked:=True;

 BtnPant.click;

 FrmLMes:=TFrmLMes.create(self);
        with FrmLMes do
        try
        mesL:=mes;
        fecha:= Editdate1.Text;
        modo:=tipo;

        if sem<>'' then   //per setmanes
        begin
        label1.caption:=titol+' Del '+Editdate1.Text+' al '+Editdate2.Text;
        fecha1:=Editdate2.Text;
        end
        else
        label1.caption:=titol+' '+FrmMes.ComboMes.text;
            if Boxserie.checked then
            label1.caption:=label1.caption+' - Total'
            else
            if Dbserie.Text='B' then
            label1.caption:=label1.caption+' - B';

            if (dbTurno.text<>'')  then
            label1.caption:=label1.caption+' '+dbTurno.Text;

        showmodal;
        finally
        free;
        end;
end;




procedure TFrmListZ.BtnTeclaClick(Sender: TObject);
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


procedure TFrmListZ.DbArtKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;



procedure TFrmListZ.CheckTieClick(Sender: TObject);
begin
CheckT.Visible:=CheckTie.Checked;
CheckT.Checked:=CheckTie.Checked; //no tocar
end;

end.
