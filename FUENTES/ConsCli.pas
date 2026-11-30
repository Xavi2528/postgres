unit ConsCli;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, DateUtils,
  ComCtrls, Grids,utils,Printers,QuickRPT, buscar1, DBGrids, variants, Editdate;

type
  TFrmConsCli = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPantalla: TSpeedButton;
    EditDate1: TEditDate;
    Label3: TLabel;
    Label1: TLabel;
    EditDate2: TEditDate;
    Panel1: TPanel;
    DBGrid1: TDBGrid;
    Label12: TLabel;
    Label13: TLabel;
    Panel4: TPanel;
    Label2: TLabel;
    DbArt: TDBLookupComboBox;
    BtnTecla: TSpeedButton;
    Panel5: TPanel;
    BtnBuscar1: Tbuscar1;
    Label6: TLabel;
    Label7: TLabel;
    Label15: TLabel;
    Edit3: TEdit;
    Edit4: TEdit;
    Checktot: TCheckBox;
    Edit1: TEdit;
    Edit2: TEdit;
    Label5: TLabel;
    Label4: TLabel;
    btnBuscar: Tbuscar1;
    orden1: TRadioGroup;
    Panel6: TPanel;
    Label14: TLabel;
    Label10: TLabel;
    CheckSuma: TCheckBox;
    Tarifas: TDBLookupComboBox;
    DBCai: TDBLookupComboBox;
    Panel7: TPanel;
    CheckH: TCheckBox;
    RpOR: TRadioGroup;
    CheckOb: TCheckBox;
    Label8: TLabel;
    Edit5: TEdit;
    Edit6: TEdit;
    Label9: TLabel;
    Label11: TLabel;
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
    procedure DbArtKeyPress(Sender: TObject; var Key: Char);
    procedure DBserieKeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure EditDate1Exit(Sender: TObject);
    procedure EditDate2Exit(Sender: TObject);
    procedure BtnBuscar1Click(Sender: TObject);
    procedure BtnTeclaClick(Sender: TObject);
  private
    { Private declarations }
      marca,emp1:String;
      tipo:integer;
        procedure ExecQuery(imp:bool);
        procedure PasaDatos;
        procedure PasaCred;
        procedure PasaEnc;
        procedure ImprimeEnc(num:String;imp:bool);
  public
    { Public declarations }
  end;

var
     FrmConsCli: TFrmConsCli;

implementation

{$R *.DFM}
uses idiomas, QrPantalla, DataBases, DmGeneral,RepECli, RepCre, General, RepEnc,
  DGenCen, RepEnc2, Ucrear;



procedure TFrmConsCli.ExecQuery(imp:bool);
var
aQRepEnc:TQRepEnc;
aQRepCre:TQRepCre;
aQRepEstCli:TQRepEstCli;
trab,cero:string;
hay_dato:boolean;
begin
cero:='0';
trab:='T';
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

    Screen.Cursor := crHourGlass;

    dgeneral.TIENDA.First;
while not (dgeneral.TIENDA.eof) do   {hay sel}
begin
if dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI'  then
begin
emp1:=dgeneral.TIENDA.fieldbyname('EM_COD').asString;

Bases.QueryCli.close;
Bases.QueryCli.sql.clear;

  if tipo=3 then  //Llistat encarrecs
  begin
   if Rpor.ItemIndex=0 then
   checktot.Checked:=True;

   Bases.Querycli.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T71ENCL.db"');
        if (Edit5.text<>'') and (Edit6.Text<>'') then
        begin
        Bases.QueryCli.sql.add('WHERE TPV_DOC>='+edit5.Text);
        Bases.QueryCli.sql.add('AND TPV_DOC<='+edit6.Text);
        end
        else
        begin
        Bases.QueryCli.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
        Bases.QueryCli.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
        end;

   if orden1.ItemIndex=1 then
   Bases.QueryCli.sql.add('AND TPV_TRA=""')
   else
   Bases.QueryCli.sql.add('AND TPV_TRA="T"');

   if (dbart.Text<>'') then
   Bases.QueryCli.sql.add('AND TPV_GRU='+inttostr(dbart.KeyValue));

        if (Edit1.text<>'') and (Edit2.Text<>'') then
        begin
        Bases.QueryCli.sql.add('AND TPV_ART>='+edit1.Text);
        Bases.QueryCli.sql.add('AND TPV_ART<='+edit2.Text);
        end;

        if (Edit3.text<>'') and (Edit4.Text<>'') then
        begin
        Bases.QueryCli.sql.add('AND TPV_CLI>='+edit3.Text);
        Bases.QueryCli.sql.add('AND TPV_CLI<='+edit4.Text);
        end;

    if Checkob.Checked then
    Bases.QueryCli.SQL.Add('Order by TPV_DOC')
    else
    Bases.QueryCli.SQL.Add('Order by TPV_CLI,TPV_FEC');
    Bases.Querycli.open;

         if Checkob.Checked then
         begin
           if CreaPathTienda(emp1) then
           begin
               while not (Bases.QueryCli.eof) do
               begin
               cero:= Bases.QueryCli.fieldbyname('TPV_DOC').asstring;
               ImprimeEnc(cero,imp);
                 while not (Bases.QueryCli.eof) and (cero=Bases.QueryCli.fieldbyname('TPV_DOC').asstring) do
                 Bases.QueryCli.Next;
              end;
           CierraData(DGeneraC);
           end;
         end
         else
         PasaEnc;
  end;

  if tipo=2 then  //crèdit
  begin
  Bases.Querycli.sql.add('SELECT * FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T44CRE.db"');
  Bases.Querycli.sql.add('WHERE (G_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
  Bases.Querycli.sql.add('AND (G_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');

    if (edit3.text<>'') and (edit4.text<>'') then
    begin
    Bases.Querycli.sql.add('AND G_CLI>='+edit3.text);
    Bases.Querycli.sql.add('AND G_CLI<='+edit4.text);
    end;
    Bases.Querycli.sql.add('ORDER BY G_CLI,G_TRA');
    Bases.Querycli.open;
               PasaCred;
  end
  else         //consum
  if tipo=1 then
  begin
   if checktot.checked then
   Bases.QueryCli.sql.add('SELECT TPV_ART,TPV_DES,TPV_CLI,TPV_PRE,SUM(TPV_CAN) as TPV_CAN,SUM(TPV_IMP) as TPV_IMP')
   else
   Bases.querycli.sql.add('SELECT *');

   Bases.Querycli.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21LIN.db"');
   Bases.QueryCli.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
   Bases.QueryCli.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
   Bases.QueryCli.sql.add('AND TPV_CAN<>0');

   if orden1.ItemIndex=1 then
   Bases.QueryCli.sql.add('AND TPV_TRA=""')
   else
   Bases.QueryCli.sql.add('AND TPV_TRA="T"');

   if (dbart.Text<>'') then
   Bases.QueryCli.sql.add('AND TPV_GRU='+inttostr(dbart.KeyValue));

   if (dbCai.Text<>'') then
   Bases.QueryCli.sql.add('AND TPV_GCAI='+inttostr(dbCai.KeyValue));

        if (Edit1.text<>'') and (Edit2.Text<>'') then
        begin
        Bases.QueryCli.sql.add('AND TPV_ART>='+edit1.Text);
        Bases.QueryCli.sql.add('AND TPV_ART<='+edit2.Text);
        end;

        if (Edit3.text<>'') and (Edit4.Text<>'') then
        begin
        Bases.QueryCli.sql.add('AND TPV_CLI>='+edit3.Text);
        Bases.QueryCli.sql.add('AND TPV_CLI<='+edit4.Text);
        end
        else
        Bases.QueryCli.sql.add('AND TPV_CLI>='+cero);

     if (tarifas.KeyValue<>'0') and (tarifas.KeyValue<>null) then
     Bases.Querycli.sql.add('AND (TPV_SER'+'='''+ inttostr(tarifas.KeyValue)+''')');

         if checktot.checked then
         begin
         Bases.QueryCli.sql.add('GROUP BY TPV_ART,TPV_DES,TPV_CLI,TPV_PRE');
         Bases.QueryCli.sql.add('ORDER BY TPV_CLI,TPV_ART');
         end
         else
         Bases.QueryCli.SQL.Add('Order by TPV_CLI,TPV_FEC,TPV_Z,TPV_DOC');

     Bases.QueryCli.open;
           if (Bases.QueryCli.recordcount>1) and (Bases.Querycli.fieldbyname('TPV_CLI').asstring<>'') then
           PasaDatos;
     end;  //consum
end;
    dgeneral.TIENDA.next;
end;                      //whil
  Screen.Cursor := crDefault;

   if tipo=2 then     //crèdit
   begin
      Bases.Query3.close;
      Bases.Query3.sql.clear;
      Bases.Query3.sql.add('select * FROM "'+Bases.TPVTEMP.Tablename+'"');
      Bases.Query3.SQL.Add('Order by TPV_NUM,TPV_NOM,TPV_FEC');
      Bases.Query3.open;

     aQRepCre:=TQRepCre.Create(Self);
     aQRepCre.QRLabel7.caption:=Caption;
     aQRepCre.PrinterSettings.PrinterIndex:=ImpLis;
     aQRepCre.ReportTitle:=caption;
     aQRepCre.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                               ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;

     aQRepCre.QRLabel3.caption:=Ms(557);

     if not checkTot.Checked then
     begin
     aQRepCre.QRGroup2.Expression:='TPV_NOM';
     aQRepCre.QRLabel4.caption:=mS(197);
     end
     else        //Total
        begin
        aQRepCre.QRExpr2.Expression:='';
        aQRepCre.QRExpr1.Expression:='';
        aQRepCre.QRExpr7.Expression:='';
        aQRepCre.QRLabel4.caption:='';
        aQRepCre.QRLabel5.caption:='';
        aQRepCre.QRLabel3.caption:='';
        end;
              aQRepCre.QRLabel10.caption:=Ms(78);
              aQRepCre.QRLabel2.caption:=Ms(125);
              aQRepCre.QRLabel11.caption:=Ms(526);

       if imp then
       begin
       aQRepCre.Print;
       aQRepCre.free;
       end
       else
       begin
       aQRepCre.Preview;
       aQRepCre.free;
       application.ProcessMessages;
       end;
   Exit;
   end;

     if (tipo=3) then     //ENCARGO
     begin
       if Checkob.Checked then
       Exit;
            Bases.Query3.close;                 // Prepara el llistat
            Bases.Query3.sql.clear;
            Bases.Query3.sql.add('select * FROM "'+Bases.TPVTEMP.Tablename+'"');

     if checkOb.Checked then
     Bases.Query3.SQL.Add('Order by TPV_CAN1,TPV_DOC')
     else
         if Rpor.ItemIndex=0 then
         begin
             if not CheckH.Checked  then
             Bases.Query3.SQL.Add('Order by TPV_ART')
             else
             Bases.Query3.SQL.Add('Order by TPV_HOR1,TPV_ART');
         end
         else
         if not CheckH.Checked  then
         Bases.Query3.SQL.Add('Order by TPV_NUM,TPV_NOM,TPV_FEC,TPV_ART')
         else
         Bases.Query3.SQL.Add('Order by TPV_NUM,TPV_HOR1,TPV_NOM,TPV_FEC,TPV_ART');

           Bases.Query3.open;

            aQRepEnc:=TQRepEnc.Create(nil);
            aQRepEnc.PrinterSettings.PrinterIndex:=ImpLis;
            aQRepEnc.QRLabel7.Caption:=caption;
            aQRepEnc.QRLabel1.caption:=nom_act+'  Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                        ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;
            aQRepEnc.QRLabel5.Caption:=Ms(34);
            aQRepEnc.QRLabel6.Caption:=Ms(200);
            aQRepEnc.QRLabel9.Caption:=Ms(197);

            if Rpor.ItemIndex=0 then   //Per articles
            begin
              if CheckH.Checked then
              begin
              aQRepEnc.QRGroup1.Expression:='tpv_hor1';
              aQRepEnc.QRExpr10.Expression:='TPV_HOR1';
              end
              else
              begin
              aQRepEnc.QRGroup1.Enabled:=False;
              aQRepEnc.QRBand5.Enabled:=False;
              end;
            end;

              if (Rpor.ItemIndex=1) and (CheckH.Checked)
                 and (checktot.checked) then      //Per client hora i total
              aQRepEnc.QrExpr13.enabled:=True;

                if not (checktot.checked) then
                begin
                aQRepEnc.QrExpr11.enabled:=True;
                aQRepEnc.QrExpr12.enabled:=True;
                aQRepEnc.QrExpr14.enabled:=True;
                aQRepEnc.QRgroup2.enabled:=True;
                end
                else
                begin
                 aQRepEnc.QRLabel3.Caption:='';
                 aQRepEnc.QRLabel2.Caption:='';
                 aQRepEnc.QRLabel9.Caption:='';
                 aQRepEnc.QRLabel11.Caption:='';
                end;


                if imp then
                begin
                aQRepEnc.Print;   //per Impresora
                aQRepEnc.free;
                end
                else
                begin
                aQRepEnc.Preview; //per Pantalla
                aQRepEnc.free;
                application.ProcessMessages;
                end;
     Exit;
     end;

           Bases.Query3.close;                 // Prepara el llistat
           Bases.Query3.sql.clear;
           Bases.Query3.sql.add('select * FROM "'+Bases.TPVTEMP.Tablename+'"');
           Bases.Query3.SQL.Add('Order by TPV_CLI,TPV_FEC,TPV_Z,TPV_DOC,TPV_ART');
           Bases.Query3.open;

            aQRepEstCli:=TQRepEstCli.Create(nil);
            aQRepEstCli.PrinterSettings.PrinterIndex:=ImpLis;
            aQRepEstCli.QRLabel7.Caption:=caption;
            aQRepEstCli.QRLabel1.caption:=nom_act+'   Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                        ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;
            aQRepEstCli.QRLabel5.Caption:=Ms(34);
            aQRepEstCli.QRLabel6.Caption:=Ms(200);
            aQRepEstCli.QRLabel11.Caption:=Ms(203);

                if not checktot.checked then
                begin
                aQRepEstCli.QRGroup2.enabled:=True;
                aQRepEstCli.QRGroup2.Expression:='TPV_FEC+''  ''+TPV_Z+''  ''+TPV_DOC';
                end;

                if imp then
                begin
                aQRepEstCli.Print;   //per Impresora
                aQRepEstCli.free;
                end
                else
                begin
                aQRepEstCli.Preview; //per Pantalla
                aQRepEstCli.free;
                application.ProcessMessages;
                end;
end;




procedure TFrmConsCli.ImprimeEnc(num:String;imp:bool);
var
I:Integer;
begin
 Bases.TpvTemp.close;
 Bases.TpvTemp.EmptyTable;
 Bases.TpvTemp.Open;

    DGeneraC.ENCLIN.Locate('TPV_DOC',num,[]);
 while (DGeneraC.ENCLIN.FieldByName('TPV_DOC').AsString = num) and not (DGeneraC.ENCLIN.eof) do
 begin
 Bases.TpvTemp.append;
         for i:=0 to DGeneraC.ENCLIN.FieldCount-1 do
         if uppercase(DGeneraC.ENCLIN.Fields[I].FieldName)<>'TPV_TIC' then
         Bases.TpvTemp.Fieldbyname(uppercase(DGeneraC.ENCLIN.Fields[I].FieldName)).asstring:=DGeneraC.ENCLIN.Fields[I].asstring;
 DGeneraC.ENCLIN.next;
 end;

DGeneraC.Encargo.Locate('TPV_DOC',num,[]);

    if DGeneraC.Encargo.fieldbyname('TPV_OB').asboolean then
    begin
    QRepEnc2:=TQRepEnc2.Create(Self);
    QRepEnc2.SvQRBarcode1.Text:='000000'+DGeneraC.Encargo.fieldbyname('TPV_DOC').asstring;
    QrepEnc2.QRLabel10.caption:=uppercase(Ms(329));
    QrepEnc2.clie:= DGeneraC.Encargo.fieldbyname('TPV_CLI').asInteger;
    QrepEnc2.QRLabel15.caption:=Ms(557);
    QrepEnc2.QRLabel6.caption:=Ms(606);
    QrepEnc2.QRLabel5.caption:=Ms(607);
    if imp then
    begin
    QRepEnc2.Print;
    QRepEnc2.free;
    end
    else
    begin
    QrepEnc2.Preview; //per Pantalla
    QrepEnc2.free;
    application.ProcessMessages;
    end;
  end;
end;


procedure TFrmConsCli.PasaCred;
Var
nom,cli_alb:string;
trobat:boolean;
begin
while not Bases.Querycli.Eof do
begin
cli_alb:=Bases.Querycli.fieldbyname('G_CLI').asstring;
nom:=Bases.Querycli.fieldbyname('G_NOMC').asstring;

trobat:=False;
        if (Checktot.Checked) then   { lo busca por tienda/cliente }
        trobat:= Bases.TPVTEMP.locate('TPV_NUM'+';'+'TPV_CLI'+';'+'TPV_NOM',vararrayof([emp1,cli_alb,nom]),[]);

        if trobat then
        Bases.TPVTEMP.edit
        else
        begin
        Bases.TPVTEMP.append;
        Bases.TPVTEMP.fieldbyname('TPV_NOM').asString:=nom;
        Bases.TPVTEMP.fieldbyname('TPV_CLI').asString:=cli_alb;
        end;

        Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat:=Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat+Bases.QueryCli.fieldbyname('G_SAL').asfloat;
        Bases.TPVTEMP.fieldbyname('TPV_IMP').asString:= FloattostrF( Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat,ffFixed,12, 2);
        Bases.TPVTEMP.fieldbyname('TPV_FEC').asString:=Bases.Querycli.fieldbyname('G_FEC').asstring;
        Bases.TPVTEMP.fieldbyname('TPV_DES').asString:=Bases.Querycli.fieldbyname('G_NOM').asstring;
        Bases.TPVTEMP.fieldbyname('TPV_NUM').asstring:=emp1;
        Bases.TPVTEMP.fieldbyname('TPV_DES1').asString:=Bases.Querycli.fieldbyname('G_NOMJ').asstring;

        Bases.TPVTEMP.post;
                Bases.Querycli.next;
        end;
end;


procedure TFrmConsCli.PasaDatos;
var
fecha,art_alb,cli_alb:string;
trobat:boolean;
begin
        while not Bases.Querycli.Eof do
        begin
        trobat:=True;
           if (CheckSuma.Checked) and (orden1.ItemIndex=1) then
           begin
           trobat:=False;
                 if dGeneral.CLITPV.locate('CLI_TIE'+';'+'CLI_COD',vararrayof([emp1,Bases.Querycli.fieldbyname('TPV_CLI').asString]),[]) then
                   if (Dgeneral.CLITPV.Fieldbyname('CLI_BAN').asString<>'')
                    and (Dgeneral.CLITPV.Fieldbyname('CLI_BAN').asString<>'0') then
            trobat:=True;
            end;

            if trobat then
            begin
            cli_alb:=Bases.QueryCli.fieldbyname('TPV_CLI').asstring;
            art_alb:=Bases.Querycli.fieldbyname('TPV_ART').asstring;
            if checktot.Checked then
            fecha:=datetostr(date)
            else
            fecha:=Bases.Querycli.fieldbyname('TPV_FEC').asstring;

               if (checktot.Checked) and (Bases.TpvTemp.locate('TPV_CAN1'+';'+'TPV_CLI'+';'+'TPV_FEC'+';'+'TPV_ART',vararrayof([emp1,cli_alb,fecha,art_alb]),[])) then
               Bases.TpvTemp.edit
               else
               Bases.TpvTemp.Append;

               Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat:=Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat+Bases.QueryCli.fieldbyname('TPV_IMP').asfloat;
               Bases.TPVTEMP.fieldbyname('TPV_CAN').asfloat:=Bases.TPVTEMP.fieldbyname('TPV_CAN').asfloat+Bases.QueryCli.fieldbyname('TPV_CAN').asfloat;
               Bases.TPVTEMP.fieldbyname('TPV_IMP').asString:= FloattostrF( Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat,ffFixed,12, 2);
               Bases.TPVTEMP.fieldbyname('TPV_ART').asString:=art_Alb;
               Bases.TPVTEMP.fieldbyname('TPV_DES').asString:=Bases.QueryCli.fieldbyname('TPV_DES').asString;
               Bases.TPVTEMP.fieldbyname('TPV_CLI').asString:=cli_Alb;
               Bases.TPVTEMP.fieldbyname('TPV_PRE').asString:=Bases.QueryCli.fieldbyname('TPV_PRE').asString;

               if orden1.ItemIndex=1 then
               begin
               DGeneral.CLITPV.locate('CLI_TIE'+';'+'CLI_COD',vararrayof([emp1,cli_alb]),[]);
               Bases.TpvTemp.fieldbyname('TPV_NOM').asstring:=Dgeneral.CLITPV.fieldbyname('cli_nom').asstring;
               end
               else
               begin
               dgeneral.TRABAJADOR.Locate('G_COD',cli_alb,[]);
               Bases.TpvTemp.fieldbyname('TPV_NOM').asstring:=dgeneral.TRABAJADOR.fieldbyname('g_des').asstring;
               end;

             Bases.TpvTemp.fieldbyname('TPV_FEC').asstring:=fecha;

              if not checktot.Checked then
              begin
              Bases.TPVTEMP.fieldbyname('TPV_Z').asString:=Bases.QueryCli.fieldbyname('TPV_Z').asString;
              Bases.TPVTEMP.fieldbyname('TPV_DOC').asString:=Bases.QueryCli.fieldbyname('TPV_DOC').asString;

                 if CheckSuma.Checked then
                 begin
                 Bases.Query3.close;
                 Bases.Query3.sql.clear;
                 Bases.Query3.sql.add('SELECT TPV_WIN FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db"');
                 Bases.Query3.sql.add('WHERE TPV_Z='+Bases.QueryCli.fieldbyname('TPV_Z').asString);
                 Bases.Query3.sql.add('AND TPV_DOC='+Bases.QueryCli.fieldbyname('TPV_DOC').asString);
                 Bases.Query3.open;
                   if Bases.Query3.fieldbyname('TPV_WIN').asString<>'' then
                   Bases.TPVTEMP.fieldbyname('TPV_TAR').asString:='Alb '+Bases.Query3.fieldbyname('TPV_WIN').asString;
                 end;
              end;

               Bases.TPVTEMP.fieldbyname('TPV_CAN1').asString:=emp1;
               Bases.TpvTemp.fieldbyname('TPV_des1').asstring:=dgeneral.TIENDA.fieldbyname('EM_NOM').asString;
               Bases.TpvTemp.Post;
            end;
       Bases.Querycli.next;
     end;
end;


procedure TFrmConsCli.PasaEnc;
var
hora,fecha,art_alb,cli_alb,des_alb:string;
trobat:boolean;
begin
   if (Rpor.ItemIndex=1) then  //per clients
   begin
   Bases.TpvTemp.Append;
   Bases.TPVTEMP.fieldbyname('TPV_NUM').asString:=emp1;
   Bases.TpvTemp.fieldbyname('TPV_DES').asstring:=dgeneral.TIENDA.fieldbyname('EM_NOM').asString;
   Bases.TpvTemp.post;
   end;

        while not Bases.Querycli.Eof do
        begin
        art_alb:=Bases.Querycli.fieldbyname('TPV_ART').asstring;
        hora:=Bases.Querycli.fieldbyname('TPV_HOR').asstring;
        trobat:=False;
            if (art_alb<>'') and  not (ChecKH.Checked) or
               (art_alb<>'') and (ChecKH.Checked) and (hora<>'') then
            begin
            cli_alb:=Bases.QueryCli.fieldbyname('TPV_CLI').asString;
            des_alb:='';

               if (Rpor.ItemIndex=1) and (Bases.QueryCli.fieldbyname('TPV_DOC').asString<>'') then
               begin                    //busca els noms i del varis també
               Bases.Query3.close;
               Bases.Query3.sql.clear;
               Bases.Query3.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T71ENC.db"');
               Bases.Query3.sql.add('WHERE TPV_DOC='+Bases.QueryCli.fieldbyname('TPV_DOC').asString);
               Bases.Query3.open;
                    des_alb:=Bases.Query3.fieldbyname('TPV_NOMC').asString;
               end;

            if checktot.Checked then
            fecha:=datetostr(date)
            else
            fecha:=Bases.Querycli.fieldbyname('TPV_FEC').asstring;

             if Rpor.ItemIndex=0 then   //per articles
             begin
               if Checkh.Checked then
               trobat:=Bases.TpvTemp.locate('TPV_HOR'+';'+'TPV_ART',vararrayof([hora,art_alb]),[])
               else
               trobat:=Bases.TpvTemp.Locate('TPV_ART',art_alb,[])
             end;

             if (Rpor.ItemIndex=1) and (Checktot.Checked) then  //per clients
             begin
               if Checkh.Checked then
               trobat:=Bases.TpvTemp.locate('TPV_CAN1'+';'+'TPV_HOR'+';'+'TPV_NOM'+';'+'TPV_FEC'+';'+'TPV_ART',vararrayof([emp1,hora,des_alb,fecha,art_alb]),[])
               else
               trobat:=Bases.TpvTemp.locate('TPV_CAN1'+';'+'TPV_NOM'+';'+'TPV_FEC'+';'+'TPV_ART',vararrayof([emp1,des_alb,fecha,art_alb]),[]);
             end;

               if trobat then
               Bases.TpvTemp.edit
               else
               Bases.TpvTemp.Append;

               Bases.TPVTEMP.fieldbyname('TPV_CAN').asfloat:=Bases.TPVTEMP.fieldbyname('TPV_CAN').asfloat+Bases.QueryCli.fieldbyname('TPV_CAN').asfloat;
               Bases.TPVTEMP.fieldbyname('TPV_ART').asString:=art_Alb;
               Bases.TPVTEMP.fieldbyname('TPV_NOM').asString:=des_Alb;
               Bases.TPVTEMP.fieldbyname('TPV_CLI').asString:=cli_alb;
               Bases.TPVTEMP.fieldbyname('TPV_DES').asString:=Bases.QueryCli.fieldbyname('TPV_DES').asString;

              if not checktot.Checked then
              begin
               Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat:=Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat+Bases.QueryCli.fieldbyname('TPV_IMP').asfloat;
               Bases.TPVTEMP.fieldbyname('TPV_IMP').asString:= FloattostrF( Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat,ffFixed,12, 2);
               Bases.TPVTEMP.fieldbyname('TPV_PRE').asString:=Bases.QueryCli.fieldbyname('TPV_PRE').asString;
              end;

              if (Rpor.ItemIndex=1) and (not checktot.Checked) and (Bases.QueryCli.fieldbyname('TPV_DOC').asString<>'') then
              begin
              Bases.TPVTEMP.fieldbyname('TPV_gru').asString:=Bases.Query3.fieldbyname('TPV_per').asString;
              Bases.TPVTEMP.fieldbyname('TPV_SER').asString:=Bases.Query3.fieldbyname('TPV_TEL').asString;
              Bases.TPVTEMP.fieldbyname('TPV_DES2').asString:=Bases.Query3.fieldbyname('TPV_DES1').asString+' '+Bases.Query3.fieldbyname('TPV_DES2').asString;
              Bases.TPVTEMP.fieldbyname('TPV_DES3').asString:=Bases.Query3.fieldbyname('TPV_DES3').asString+' '+Bases.Query3.fieldbyname('TPV_DES4').asString;
              Bases.TPVTEMP.fieldbyname('TPV_DES4').asString:=Bases.Query3.fieldbyname('TPV_DES5').asString;
              End;

               Bases.TPVTEMP.fieldbyname('TPV_DOC').asString:=Bases.QueryCli.fieldbyname('TPV_DOC').asString;
               Bases.TPVTEMP.fieldbyname('TPV_HOR').asString:=hora;

               if Bases.TPVTEMP.fieldbyname('TPV_HOR').asString<>'' then
               try
               Bases.TPVTEMP.fieldbyname('TPV_HOR1').asDateTime:=strtotime(Bases.QueryCli.fieldbyname('TPV_HOR').asString);
               except
               end;

             Bases.TpvTemp.fieldbyname('TPV_FEC').asstring:=fecha;
             Bases.TPVTEMP.fieldbyname('TPV_CAN1').asString:=emp1;
             Bases.TPVTEMP.fieldbyname('TPV_NUM').asString:=emp1;

             if (Rpor.ItemIndex=1) then
             Bases.TpvTemp.fieldbyname('TPV_des1').asstring:=dgeneral.TIENDA.fieldbyname('EM_NOM').asString;

               Bases.TpvTemp.Post;
            end;
       Bases.Querycli.next;
     end;
end;




procedure TFrmConsCli.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
    if (key = #27) then
    close;
end;


procedure TFrmConsCli.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ORD(key)=113) then
begin
  if(Edit1.Focused) or (Edit2.Focused) then
  btnBuscarClick(Sender);

   if(Edit3.Focused) or (Edit4.Focused) then
   btnBuscar1Click(Sender);
end;

end;


procedure TFrmConsCli.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmConsCli.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmConsCli.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmConsCli.btnPantallaClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmConsCli.FormCreate(Sender: TObject);
var
n:Integer;
begin
Btnbuscar1.caption:=Ms(102);
Btnbuscar11.caption:=Ms(10);

BtnBuscar11.Datasource:=Dgeneral.DataTrab;
BtnBuscar11.Camps.Add('+0 '+Ms(0));
BtnBuscar11.Camps.Add('+1 '+Ms(2));
BtnBuscar11.Camps.Add('+20 '+Ms(498));
BtnBuscar11.Field := Dgeneral.TRABAJADOR.Fields[1];

Printer.Refresh;
  Bases.GTIPOIMP.first;
 for n:=0 to Printer.Printers.Count-1 do        //Busca per nom
  if copy(trim(Printer.Printers.Strings[n]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=n;

tipo:=frm_general.central;
editdate1.Text:=datetostr(date);
editdate2.Text:=datetostr(date);
caption:=Ms(566);

       if tipo=2 then    //Credit
       begin
       editdate1.Text:='01/01/'+inttostr(strtoint(any_act)-1);
       caption:='Informe '+Ms(564);
       panel4.Visible:=False;
       end;

       if tipo=3 then  //Llistat encarrecs
       begin
       panel7.visible:=true;
       caption:=Ms(602);
       end;

orden1.Items.add(Ms(10));
orden1.Items.add(Ms(125));
orden1.ItemIndex:=1;
Rpor.Items.add(Ms(101));
Rpor.Items.add(Ms(102));
Rpor.ItemIndex:=0;
label8.caption:=Ms(329);
Label12.Caption := '';
Label13.Caption := '';
label7.caption:=Ms(0);
label3.caption:=Ms(197)+' Inicial';
label1.caption:=Ms(197)+' Final';
dbgrid1.Columns[1].title.Caption:=Ms(78);

BtnBuscar.Datasource:= Dgeneral.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+2 '+Ms(2));
BtnBuscar.Field := Dgeneral.Articulo.Fields[2];

BtnBuscar1.Datasource:= Dgeneral.DataClitpv;
BtnBuscar1.Camps.Add('+1 '+Ms(0));
BtnBuscar1.Camps.Add('+2 '+Ms(2));
BtnBuscar1.Camps.Add('+0 '+Ms(78));
BtnBuscar1.Field := Dgeneral.CLITPV.Fields[2];

label4.caption:=Ms(94)+' Inicial';
label5.caption:=Ms(94)+' Final';
label2.caption:=Ms(64);
label10.caption:=Ms(316);

checkSuma.Caption:=Ms(102)+' '+Ms(59);
end;



procedure TFrmConsCli.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
Action:=Cafree;
end;

procedure TFrmConsCli.DbArtKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;



procedure TFrmConsCli.DBserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;



procedure TFrmConsCli.DBGrid1DblClick(Sender: TObject);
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




procedure TFrmConsCli.btnBuscarClick(Sender: TObject);
begin
 btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmConsCli.EditDate1Exit(Sender: TObject);
begin
 label12.caption:=Ms(24+DayofWeek(strTodate(editDate1.text)));
end;


procedure TFrmConsCli.EditDate2Exit(Sender: TObject);
begin
 label13.caption:=Ms(24+DayofWeek(strTodate(editDate2.text)));
end;


procedure TFrmConsCli.BtnBuscar1Click(Sender: TObject);
begin
btnbuscar1.SearchBtnClick(Self);
end;



procedure TFrmConsCli.BtnTeclaClick(Sender: TObject);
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


end.

