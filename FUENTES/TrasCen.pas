unit TrasCen;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils,Printers,QuickRPT, Variants, DBGrids, buscar1,
  Editdate;

type
  TFrmTrascai = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    btnBuscar: Tbuscar1;
    EditDate1: TEditDate;
    EditDate2: TEditDate;
    Label1: TLabel;
    Label3: TLabel;
    FieldsList: TListBox;
    BtnTecla: TSpeedButton;
    Label2: TLabel;
    Label4: TLabel;
    Label5: TLabel;
    QueryCli: TQuery;
    DataSource2: TDataSource;
    Query1: TQuery;
    DataSource1: TDataSource;
    Label13: TLabel;
    Label12: TLabel;
    QueryPed: TQuery;
    DataQueryPed: TDataSource;
    Panel1: TPanel;
    CheckAlb: TCheckBox;
    CheckDev: TCheckBox;
    BtnOk1: TSpeedButton;
    CheckFac: TCheckBox;
    Bevel1: TBevel;
    CheckC: TCheckBox;
    BtnRecu: TSpeedButton;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnTeclaClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure FormDestroy(Sender: TObject);
    procedure EditDate1Exit(Sender: TObject);
    procedure EditDate2Exit(Sender: TObject);
    procedure BtnOk1Click(Sender: TObject);
    procedure BtnRecuClick(Sender: TObject);
    procedure CheckCClick(Sender: TObject);
  private
       { Private declarations }
    blan,cli_tar,num_alb,fecha,viaje,clie,serie,emp1:string;
    num_lin,modo,control:Integer;
    conIva,hay_dtog,hay_dtot,cli_req,incCli,hay_act:boolean;
    Maxivas:TStringList;
    dto_cli, can_alb,suma_bru1,suma_bru2,suma_bru3:real;

    procedure Cajas;
    procedure CreaAlb(tipo:Integer);
    procedure CalcularTotal(Taula:Ttable);
    procedure NuevoAlb(ref:string);
    procedure Acepta(tipo:Integer);
//  procedure AlbCli;
    function BuscaCli:boolean;
//    procedure AlbCompra;
  public
    { Public declarations }
 end;

var
     FrmTrascai: TFrmTrascai;

implementation

{$R *.DFM}
uses DataBases, idiomas, General, DmGeneral, DGenCen, DmAlbara, Ucrear;


procedure TFrmTrascai.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
    if (key = #27) then
    close;
end;


procedure TFrmTrascai.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ORD(key)=113) then
btnBuscarClick(Sender);

if (Ord(key) = 40) then
perform(wm_nextdlgctl,0, 0);
if (Ord(key) = 38) then
perform(wm_nextdlgctl,1,0);
end;



procedure TFrmTrascai.btnSalirClick(Sender: TObject);
begin
 close;
end;


procedure TFrmTrascai.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmTrascai.FormCreate(Sender: TObject);
begin
AbreData( TDMalbaran,DMAlbaran);
 MaxIvas:=TStringList.Create;
 label5.caption:='';
 label2.caption:= frm_general.caption;

editdate1.Text:=datetostr(date);
editdate2.Text:=datetostr(date);
Label12.Caption := '';
Label13.Caption := '';
label3.caption:=Ms(126);
label1.caption:=Ms(127);

CheckAlb.Caption:= Ms(252)+'/'+mS(109);
CheckDev.Caption:=Ms(262);
CheckFac.Caption:= Ms(298);
CheckC.Caption:= Ms(170);

dgeneral.tienda.first;
     while not(dgeneral.tienda.EOF) do
     begin
     	FieldsList.Items.Add(dgeneral.tienda.Fieldbyname('em_cod').asstring+' - '+
                             dgeneral.tienda.fieldbyname('em_nom').asstring);
     dgeneral.tienda.Next;
     end;

BtnBuscar.Datasource:= DgeneraC.DataTpvCie;

BtnBuscar.Camps.Add('+1 '+Ms(117));
BtnBuscar.Camps.Add('+0 '+'NUM Z');
BtnBuscar.Camps.Add('+2 '+'HORA');
BtnBuscar.Camps.Add('+6 '+'TIQUET');
BtnBuscar.Camps.Add('+8 '+Ms(55));
BtnBuscar.Field := DgeneraC.TpvCie.Fields[1];
end;



procedure TFrmTrascai.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DmAlbaran);
Action:=Cafree;
end;


procedure TFrmTrascai.Acepta(tipo:Integer);
var
totIva,CtaTot,fecha,TipIva:String;
BaseImp,totCai,totCai1,base:real;
trobat,hay_Caj:boolean;
I:Integer;
begin
hay_act:=False;

      { Mira si hay tiendas seleccionadas }
       for I:=0 to FieldsList.Items.Count-1 do
       begin
          if FieldsList.Selected [I] then
          hay_act:=True;
       end;

      if hay_act then   { hay alguna tienda seleccionada }
      control:=FieldsList.Items.Count-1
      else
      Missatge(Ms(94)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);

      control:=0;

case tipo of
 1,2:  CreaAlb(tipo);       // Comandes/devol.
//3: AlbCli;
// 4: AlbCompra;           // Alb. Magatzem

0:begin         // Traspas de caixes al Facwin
 {
  for I:=0 to control do
  begin
  emp1:='';
         if hay_act then
         begin
            if FieldsList.Selected [I] then
            emp1:= trim(copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1));
         end
         else
         emp1:= dgeneral.tienda.fieldbyname('EM_COD').asString;

        hay_Caj:=False;

      if (emp1<>'') and (fileexists(unitat+'\central\'+emp1+'\'+any_Act+'\T21LIN.DB')) then
      begin
      Bases.Query3.close;
      Bases.Query3.sql.clear;
      Bases.Query3.sql.add('SELECT SUM(TPV_IMP) AS TPV_IMP,TPV_TEN,TPV_CLI,TPV_FEC,G_CV,G_IVA,G_COD');
      Bases.Query3.sql.add('FROM '+  '"'+unitat+'\central\'+emp1+'\'+any_Act+'\T21LIN.db"');
      Bases.Query3.sql.add('LEFT OUTER JOIN');
      Bases.Query3.sql.add('"'+unitat+'\central\'+emp1+'\'+any_Act+'\T32CAI.db"');
      Bases.Query3.sql.add('ON TPV_GCAI=G_COD');
      Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
      Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
      Bases.Query3.sql.add('AND TPV_CAN<>0');      // QUANTITAT A 0 SON ELS A ACUENTA
      Bases.Query3.sql.add('GROUP BY TPV_TEN,TPV_CLI,TPV_FEC,G_CV,G_IVA,G_COD');
      Bases.Query3.SQL.Add('Order by TPV_FEC,G_CV,TPV_TEN');
      Bases.Query3.Open;
                if Bases.Query3.eof then
                Missatge(Ms(51)+' '+emp1 +' '+Ms(229), Ms(105), Application, mb_ok+mb_iconHand)
                else
                hay_Caj:=True;

      Querycli.close;      //ho fa per saber després si es client de facturació
      Querycli.sql.clear;
      Querycli.sql.add('SELECT CLI_COD FROM '+'"'+unitat+'\central\'+emp1+'\'+any_Act+'\T12CLI.db"');
      Querycli.sql.add('WHERE CLI_BAN>0');
      Querycli.open;
      end;

        if hay_Caj then
        begin                      
         try
         Dgeneral.TIENDA.locate('EM_COD',emp1,[]);

         if length(trim(Dgeneral.TIENDA.fieldbyname('EM_CTA').asstring))<9 then
         begin
          Missatge(Ms(188)+' '+ Ms(51)+' < 9', Ms(105), Application, mb_ok+mb_iconHand);
          Exit;
         end;
         {
         Bases.Trascai.close;
         Bases.Trascai.EmptyTable;
         Bases.Trascai.Open;

         while not (Bases.Query3.eof) do
         begin
         fecha:=Bases.Query3.fieldbyname('TPV_FEC').asstring;
         ctaTot:=Bases.Query3.fieldbyname('G_CV').asstring;
         totCai:=0;
         totCai1:=0;
              Label5.Caption:= Ms(51)+' '+emp1 +' '+Ms(197)+' '+ fecha;
              Repaint;

          while not (Bases.Query3.eof) and (Bases.Query3.fieldbyname('TPV_FEC').asstring=fecha) do
          begin   

          if (Bases.Query3.fieldbyname('G_CV').asstring='') then
          begin
               if Bases.Query3.fieldbyname('G_Cod').asstring='' then
               Missatge(Ms(250)+#13+Ms(333),Ms(105), Application, mb_ok+mb_iconHand)
               else
               Missatge(Ms(85)+' '+Bases.Query3.fieldbyname('G_Cod').asstring+' '+Ms(188)+' '+ Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
          Exit;
          end;

          if length(trim(Bases.Query3.fieldbyname('G_CV').asstring))<9 then
          begin
          Missatge(Bases.Query3.fieldbyname('G_CV').asstring+' < 9', Ms(105), Application, mb_ok+mb_iconHand);
          Exit;
          end;
               trobat:=False;   //No pasa els tiquets dels clients que son facturació Facwin
          if (Bases.Query3.Fieldbyname('TPV_CLI').asString<>'')
                  and (Bases.Query3.Fieldbyname('TPV_CLI').asString<>'0') then
            if (QueryCli.locate('CLI_COD',Bases.Query3.fieldbyname('TPV_CLI').asString,[])) then
            trobat:=True;

          if not trobat then
          begin
          base:=Bases.Query3.fieldbyname('TPV_IMP').asfloat;
              {
              if Bases.Trascai.Locate('CAI_DIA'+';'+'CAI_CTA',Vararrayof([fecha,Bases.Query3.FieldByName('G_CV').asstring]),[]) then
              Bases.Trascai.edit
              else
              begin
              Bases.Trascai.append;
              Bases.Trascai.fieldbyname('CAI_DIA').asstring:=fecha;
              Bases.Trascai.fieldbyname('CAI_GRUP').asstring:=Bases.Query3.fieldbyname('G_COD').asstring;
              Bases.Trascai.fieldbyname('CAI_CTA').asstring:= Bases.Query3.fieldbyname('G_CV').asstring;
              Bases.Trascai.fieldbyname('CAI_TEN').asstring:=emp1;
              Bases.Trascai.fieldbyname('CAI_PAR').asstring:=bases.tienda.fieldbyname('EM_CTA').asstring;
              Bases.Trascai.fieldbyname('CAI_DH').asstring:='H';
              Bases.Trascai.fieldbyname('CAI_PTS').asfloat:=0;
              end;

              if Bases.Query3.fieldbyname('TPV_TEN').asstring='A' then
              begin
                if (Bases.Query3.fieldbyname('G_IVA').asString='') or not
                   (Bases.TIVA.Locate('G_COD',Bases.Query3.fieldbyname('G_IVA').asString,[])) or
                   (Bases.TIVA.FieldByName('G_CV').asstring='') then
                begin
                 Missatge(Ms(188)+' '+Ms(187)+' '+Ms(156)+' '+mS(85)+' '+Bases.Query3.fieldbyname('G_COD').asString, Ms(105), Application, mb_ok+mb_iconHand);
                 CierraData(BasesCont);
                 exit;
                end;
                    if length(trim(Bases.TIVA.FieldByName('G_CV').asstring))<9 then
                    begin
                    Missatge(Bases.TIVA.FieldByName('G_CV').asstring+' < 9', Ms(105), Application, mb_ok+mb_iconHand);
                    CierraData(BasesCont);
                    Exit;
                    end;

                  tipIva:= Bases.TIVA.FieldByName('tpci').asstring;

                 if (tipIva<>'') and (tipIva<>'0') then
                 begin
                 base:=Base/(100+strtofloat(tipIva))*100;
                 base:= strtofloat( FloattostrF(base,ffFixed,12, 2));
                 end;
                     baseImp:=Base;

              Bases.Trascai.fieldbyname('CAI_TOT').asstring:='0';
              Bases.Trascai.fieldbyname('CAI_PTS').asfloat:= Bases.Trascai.fieldbyname('CAI_PTS').asfloat+base;
              Bases.Trascai.fieldbyname('CAI_PTS').asString:=FloattostrF(Bases.Trascai.fieldbyname('CAI_PTS').asfloat,ffFixed,12,2);
              Bases.Trascai.Post;
                    totCai:= totCai+ base;

              if Bases.Trascai.Locate('CAI_DIA'+';'+'CAI_CTA',Vararrayof([fecha,Bases.TIVA.FieldByName('G_CV').asstring]),[]) then
              Bases.Trascai.edit
              else
              begin
              Bases.Trascai.append;
                 Bases.Trascai.fieldbyname('CAI_DIA').asstring:=fecha;
                 Bases.Trascai.fieldbyname('CAI_CTA').asstring:=Bases.TIVA.FieldByName('G_CV').asstring;
                 Bases.Trascai.fieldbyname('CAI_IVA').asstring:=tipIva;
                 Bases.Trascai.fieldbyname('CAI_PAR').asstring:= bases.tienda.fieldbyname('EM_CTA').asstring;
                 Bases.Trascai.fieldbyname('CAI_TEN').asstring:=emp1;
               end;
                   totIva:= floattostrF((Bases.Query3.fieldbyname('TPV_IMP').asfloat-baseImp),ffFixed,12,2);
                   totCai:= totCai+strtofloat(totIva);


                 if Bases.Trascai.fieldbyname('CAI_PTS').asstring<>'' then
                  totIva:=floattostrF(  Bases.Trascai.fieldbyname('CAI_PTS').asfloat+ strtofloat(totIva),ffFixed,12,2);

                 Bases.Trascai.fieldbyname('CAI_PTS').asstring:=totIva;
                 Bases.Trascai.fieldbyname('CAI_PTS').asString:=FloattostrF(Bases.Trascai.fieldbyname('CAI_PTS').asfloat,ffFixed,12,2);

                  if Bases.Trascai.fieldbyname('CAI_IMP').asstring<>'' then
                  baseImp:=baseImp+Bases.Trascai.fieldbyname('CAI_IMP').asFloat;
                  Bases.Trascai.fieldbyname('CAI_IMP').asstring:=FloattostrF( baseImp,ffFixed,12, 2);

                      Bases.Trascai.fieldbyname('CAI_DH').asstring:='H';
                Bases.Trascai.Post;
            end
            else
                begin
                if Bases.Trascai.fieldbyname('CAI_TOT').asstring<>'' then
                Bases.Trascai.fieldbyname('CAI_TOT').asfloat:=Bases.Trascai.fieldbyname('CAI_TOT').asfloat+ base
                else
                Bases.Trascai.fieldbyname('CAI_TOT').asfloat:= base;

                Bases.Trascai.fieldbyname('CAI_TOT').asstring:=FloattostrF( Bases.Trascai.fieldbyname('CAI_TOT').asfloat,ffFixed,12, 2);
                Bases.Trascai.fieldbyname('CAI_DH').asstring:='H';
                Bases.Trascai.Post;
                       totCai1:= totCai1+base;
                end;
           end;   // client de facturació no ha de passar la caixa
             Bases.Query3.next;
          end;

          Bases.Trascai.append;                  // Graba el total del dia
          Bases.Trascai.fieldbyname('CAI_DIA').asstring:=fecha;
          Bases.Trascai.fieldbyname('CAI_PTS').asfloat:=totCai;
          Bases.Trascai.fieldbyname('CAI_PTS').asString:=FloattostrF(Bases.Trascai.fieldbyname('CAI_PTS').asfloat,ffFixed,12,2);
          Bases.Trascai.fieldbyname('CAI_TOT').asFloat:=totCai1;
          Bases.Trascai.fieldbyname('CAI_TOT').asString:=FloattostrF(Bases.Trascai.fieldbyname('CAI_TOT').asfloat,ffFixed,12,2);
          Bases.Trascai.fieldbyname('CAI_CTA').asstring:=bases.tienda.fieldbyname('EM_CTA').asstring;
          Bases.Trascai.fieldbyname('CAI_TEN').asstring:=emp1;
          Bases.Trascai.fieldbyname('CAI_PAR').asstring:=CtaTot;
          Bases.Trascai.fieldbyname('CAI_DH').asstring:='D';
          Bases.Trascai.Post;
          end;

          except
              Missatge(Ms(231), Ms(105), Application, mb_ok+mb_iconHand);
                CierraData(BasesCont);
              exit;
          end;


             Cajas;
          end;

      end;
         }
    end;

 end;
end;


function TFrmTrascai.BuscaCli:boolean;
begin{
Result:=False;
if Bases.Query3.fieldbyname('TPV_CLI').asString='' then
exit;
  if (Dgeneral.CLIENTES.locate('CLI_COD',Bases.Query3.fieldbyname('TPV_CLI').asString,[])) and (Dgeneral.CLIENTES.Fieldbyname('CLI_BAN').asString<>'')
    and (Dgeneral.CLIENTES.Fieldbyname('CLI_BAN').asString<>'0') then
  begin
     if BasesCont.CLIENTES.locate('CLI_COD',Dgeneral.CLIENTES.Fieldbyname('CLI_BAN').asString,[]) then
     Result:= True;
  end;
  }
end;


procedure TFrmTrascai.AlbCli;
var
fin,L,I:Integer;               //Pasa a Facturació els albarans dels clients
encon,graba:boolean;
CTpv,art_alb,pedM,serieT:string;
begin
 graba:=False;
 fin:=2;
  for I:=0 to control do
  begin
  emp1:='';
         if hay_act then
         begin
            if FieldsList.Selected [I] then
            emp1:= trim(copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1));
         end
         else
         emp1:= Dgeneral.TIENDA.fieldbyname('EM_COD').asString;

  if (emp1<>'') and (fileexists(unitat+'\central\'+emp1+'\'+any_Act+'\T21LIN.DB')) then
  begin
  BASES.TIENDA.Locate('em_cod'+';'+'em_any',vararrayof([emp1,any_act]),[]);
  serieT:=BASES.TIENDA.fieldbyname('EM_SER').asstring;

  if (BASES.TIENDA.fieldbyname('EM_CLI').asstring='') or (BASES.TIENDA.fieldbyname('EM_CLI').asstring='0') then
  fin:=1;

// Serie per fer l'albarà d'abonament de la botiga o per defecte per fer els albarans clients
     if (serieT='') or not (BasesCont.GSERIE.locate('G_COD',serieT,[])) then
     begin
     Missatge(Ms(51)+' '+emp1+' Serie '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
     Exit;
     end;

   Bases.Query3.close;
   Bases.Query3.sql.clear;

     if BASES.TIENDA.Fieldbyname('EM_SUM').asBoolean then  //Sumar
     Bases.Query3.sql.add('SELECT TPV_CLI,TPV_ART,TPV_DES,SUM(TPV_CAN) as TPV_CAN,SUM(TPV_IMP) as TPV_IMP,TPV_PRE FROM '+'"'+unitat+'\central\'+emp1+'\'+any_Act+'\T21LIN.db"')
     else
     Bases.Query3.sql.add('SELECT * FROM '+'"'+unitat+'\central\'+emp1+'\'+any_Act+'\T21LIN.db"');

   Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
   Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
   Bases.Query3.sql.add('AND TPV_CLI>0');

     if BASES.TIENDA.Fieldbyname('EM_SUM').asBoolean then  //Sumar
     Bases.Query3.sql.add('GROUP BY TPV_CLI,TPV_ART,TPV_DES,TPV_PRE ORDER BY TPV_CLI,TPV_ART')
     else
     Bases.Query3.SQL.Add('Order by TPV_FEC,TPV_CLI,TPV_ART');
   Bases.Query3.open;

   for L:=1 to fin do
   begin
        Bases.Query3.First;
       while not (Bases.Query3.eof) do
       begin
            if not BuscaCli then
            Bases.Query3.next
            else
            begin
            CTpv:=Bases.Query3.fieldbyname('TPV_CLI').asString;
            serie:=Dgeneral.CLIENTES.Fieldbyname('CLI_SER').asString;

            if (serie='') or not (BasesCont.GSERIE.locate('G_COD',serie,[])) then
            serie:=serieT;

            conIva:= BasesCont.GSERIE.fieldbyname('G_Iva').asBoolean;

            if L= 2 then   //botiga alb. en neg. de carrec
            clie:=BASES.TIENDA.fieldbyname('EM_CLI').asstring
            else
            clie:=BasesCont.CLIENTES.Fieldbyname('CLI_COD').asString;

            inccli := BasesCont.CLIENTES.FieldByName('CLI_INC').asBoolean;
            dto_cli:= BasesCont.CLIENTES.FieldByName('CLI_DTO').asfloat;
            cli_req:= BasesCont.CLIENTES.FieldByName('CLI_REQ').asBoolean;
            cli_tar:= BasesCont.CLIENTES.FieldByName('CLI_tar').asstring;
            blan:= BasesCont.CLIENTES.FieldByName('cli_Blan').AsString;
            hay_dtog := BasesCont.CLIENTES.FieldByName('CLI_DTOG').asBoolean;
            hay_dtot := BasesCont.CLIENTES.FieldByName('CLI_DTOT').asBoolean;

    	          if cli_tar='11' then
        	  cli_tar := 'E'+clie;

            if (BASES.TIENDA.Fieldbyname('EM_SUM').asBoolean) then
            fecha:=EditDate2.Text
            else
            fecha:=Bases.Query3.fieldbyname('TPV_FEC').asString;

                 num_lin:=1;
                 viaje:='1';
                 MaxIvas.clear;
                 graba:=True;

        Label5.Caption:=Ms(125)+' '+clie+' '+Ms(197)+' '+fecha+' '+Ms(253)+' '+viaje;
        Repaint;
        encon:=False;

        NuevoAlb(Ms(125)+'  '+Bases.Query3.fieldbyname('TPV_CLI').asString);

         while not (Bases.Query3.eof) and  not (encon)
               and (Bases.Query3.FieldByName('TPV_CLI').Asstring=CTpv) do
         begin
         art_alb:=Bases.Query3.FieldByName('TPV_ART').Asstring;  //Crea les línees de l'albarà
         can_alb:=Bases.Query3.FieldByName('TPV_CAN').Asfloat;
           if (L=2) then   //botiga alb. en neg. de carrec
           can_alb:= -1*(can_alb);

             GrabaLin(art_alb,'','',3);
         Bases.Query3.Next;

            if not (BASES.TIENDA.Fieldbyname('EM_SUM').asBoolean)
               and (Bases.Query3.FieldByName('TPV_FEC').Asstring<>fecha) then  //no sumar
            encon:=True;
         end;
                      // Graba el total de l'albarà
                 pedM:= serie+num_alb;
              if BasesCont.ALBCAB.locate('ALB_CLAVE',pedM,[]) then
              GrabarCabecera(BasesCont.ALBCAB);
          end;
       end;
      end;   //for L

     end;
  end;

    if not graba then
    Missatge(Ms(229), Ms(105), Application, mb_ok+mb_iconHand);
end;
     }
    


procedure TFrmTrascai.CreaAlb(tipo:Integer);
var
I:Integer;
encon,graba:boolean;
Alb_fw,num_enc,art_alb,pedM:string;
begin
 graba:=False;

  for I:=0 to control do
  begin
  emp1:='';
         if hay_act then
         begin
            if FieldsList.Selected [I] then
            emp1:= trim(copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1));
         end;

  if (emp1<>'') and (fileexists(unitat+'\facwin\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T72PED.DB')) then
  begin
  Dgeneral.TIENDA.locate('EM_COD',emp1,[]);
          clie:=Dgeneral.TIENDA.fieldbyname('EM_CLI').asstring;
          serie:=Dgeneral.TIENDA.fieldbyname('EM_SER').asstring;

     if (clie='') or not (dgeneral.CLIENTES.locate('CLI_COD',clie,[]))
            or  not (Bases.GSERIE.locate('G_COD',serie,[])) then
     begin
     Missatge(Ms(51)+' '+emp1+' Serie/'+Ms(125)+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
     Exit;
     end;
         conIva:= Bases.GSERIE.fieldbyname('G_Iva').asBoolean;

    	  cli_tar:= dgeneral.CLIENTES.FieldByName('CLI_tar').asstring;
          inccli := dgeneral.CLIENTES.FieldByName('CLI_INC').asBoolean;
          dto_cli:= dgeneral.CLIENTES.FieldByName('CLI_DTO').asfloat;
          cli_req:= dgeneral.CLIENTES.FieldByName('CLI_REQ').asBoolean;
          blan:= dgeneral.CLIENTES.FieldByName('cli_Blan').AsString;
          hay_dtog := dgeneral.CLIENTES.FieldByName('CLI_DTOG').asBoolean;
          hay_dtot := dgeneral.CLIENTES.FieldByName('CLI_DTOT').asBoolean;

          Bases.Query3.close;
          Bases.Query3.sql.clear;

            if tipo=2 then  // Crea nomes les devolucions
            begin
            Bases.Query3.sql.add('SELECT TPV_ART,TPV_FEC,TPV_DES,sum(TPV_CAN) as TPV_CAN FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T73ALBL.db"');
            Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
            Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
            Bases.Query3.sql.add('AND TPV_CLI=-1');
            Bases.Query3.sql.add('AND TPV_CAN>0');
            Bases.Query3.SQL.Add('GROUP BY TPV_ART,TPV_FEC,TPV_DES Order by TPV_FEC');
            end
            else           //Traspas comandes a Albarà
            begin
            Bases.Query3.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T72PED.db"');
            Bases.Query3.sql.add('WHERE (LIN_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
            Bases.Query3.sql.add('AND (LIN_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
            Bases.Query3.SQL.Add('Order by LIN_FEC,LIN_VIA,LIN_NUM');
            end;
        Bases.Query3.Open;

      if tipo=1 then         //Pasa la Previsió
      begin
           while not (Bases.Query3.eof) do
           begin
           if (Bases.Query3.fieldbyname('LIN_WIN').asString<>'') then
           Bases.Query3.next     //comanda ja pasada al Facwin
           else
           begin
                 fecha:=Bases.Query3.fieldbyname('LIN_FEC').asString;
                 viaje:=Bases.Query3.fieldbyname('LIN_VIA').asString;
                 num_lin:=1;
                 MaxIvas.clear;
                 graba:=True;

          Label5.Caption:=Ms(125)+' '+clie+' '+Ms(197)+' '+fecha+' '+Ms(253)+' '+viaje;
          Repaint;
                   NuevoAlb(Ms(252)+'/'+Ms(109));   // Crea el nou albarà

              while not(Bases.Query3.eof) and (Bases.Query3.FieldByName('LIN_FEC').Asstring =fecha)
                    and (Bases.Query3.FieldByName('LIN_VIA').Asstring = viaje)  do
              begin          // Crea les línees de l'albarà
                    art_alb:=Bases.Query3.FieldByName('LIN_ART').Asstring;
                    can_alb:=Bases.Query3.FieldByName('LIN_CAN').Asfloat;
              GrabaLin(art_alb,'','',tipo);
                   Bases.Query3.Next;
              end;
            //Graba el totals de l'albarà
            pedM:= serie+num_alb;
                  if BasesCont.ALBCAB.locate('ALB_CLAVE',pedM,[]) then
                   GrabarCabecera(BasesCont.ALBCAB);

            // MARCA les COMANDES com  PASADES al FACWIN amb el nº d'albarà que ha creat
               QueryPed.close;
               QueryPed.sql.clear;
               QueryPed.sql.add('UPDATE '+'"'+unitat+'\central\'+emp1+'\'+any_Act+'\T72PED.db"');
               QueryPed.sql.add(' SET LIN_WIN="'+pedM+'"');
               QueryPed.sql.add('WHERE (LIN_FEC="'+FormatDateTime('mm/dd/yyyy',strtodate(fecha))+'")');
               QueryPed.sql.add('AND (LIN_VIA='''+viaje+''')');
               QueryPed.ExecSQL;
            end;
         end;
                       //Pasa els encarrecs no diaris al Facwin
                Bases.Query3.close;
                Bases.Query3.sql.clear;
                Bases.Query3.sql.add('SELECT * FROM '+'"'+unitat+'\central\'+emp1+'\'+any_Act+'\T71ENC.db"');
                Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
                Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
                Bases.Query3.sql.add('ORDER BY TPV_FEC');
                Bases.Query3.open;
              while not (Bases.Query3.eof) do
              begin
                if (Bases.Query3.fieldbyname('TPV_DIA').asstring<>'SI')
                   and (Bases.Query3.fieldbyname('TPV_WIN').asstring='') then
                begin
                 MaxIvas.clear;
                 num_enc:=Bases.Query3.fieldbyname('TPV_DOC').asString;
                 fecha:=Bases.Query3.fieldbyname('TPV_FEC').asString;
                  viaje:='1';
                 num_lin:=1;
                       Label5.Caption:=Ms(109)+' '+Ms(197)+' '+fecha;
                       Repaint;

                if not BasesCont.ALBCAB.locate('ALB_FEC'+';'+'ALB_CLI'+';'+'ALB_SERIE',vararrayof([fecha,clie,serie]),[]) then
                NuevoAlb(Ms(252)+'/'+Ms(109))
                else
                   begin
                   viaje:= BasesCont.ALBCAB.fieldbyname('ALB_VIA').asstring;
                   num_alb:= BasesCont.ALBCAB.fieldbyname('ALB_NUM').asstring;
                           //Si l'albarà existeix busca la última línea
                   BasesCont.ALBLIN.locate('LIN_CLAVE',serie+num_alb,[]);
                      while not (BasesCont.ALBLIN.eof) and (BasesCont.ALBLIN.fieldbyname('LIN_CLAVE').asstring=serie+num_alb) do
                      begin
                      CalcularTotal(BasesCont.ALBLIN);
                      num_lin:=BasesCont.ALBLIN.fieldbyname('LIN_NUM').asInteger;
                         BasesCont.ALBLIN.Next;
                      end;
                   end;
                        INC(num_lin);               //Graba líneas
                        graba:=True;
                        dgeneral.ENCLIN.Locate('TPV_DOC',num_enc,[]);
                      while not(dgeneral.ENCLIN.eof) and (dgeneral.ENCLIN.FieldByName('TPV_DOC').Asstring =num_enc) do
                      begin
                      art_alb:=dgeneral.ENCLIN.FieldByName('TPV_ART').Asstring;
                      can_alb:=dgeneral.ENCLIN.FieldByName('TPV_CAN').Asfloat;
                           GrabaLin(art_alb,'S','',tipo);
                       dgeneral.ENCLIN.Next;
                      end;
                          if BasesCont.ALBCAB.locate('ALB_CLAVE',serie+num_alb,[]) then
                          GrabarCabecera(BasesCont.ALBCAB);
                                   pedM:=serie+num_alb;

                     // MARCA l'encarrec com ha passat al FACWIN amb el nº d'albarà
                       QueryPed.close;
                       QueryPed.sql.clear;
                       QueryPed.sql.add('UPDATE '+'"'+unitat+'\central\'+emp1+'\'+any_Act+'\T71ENC.db"');
                       QueryPed.sql.add('SET TPV_WIN="'+pedM+'"');
                       QueryPed.sql.add('WHERE (TPV_DOC='''+num_enc+''')');
                       QueryPed.ExecSQL;
                end;
                   Bases.Query3.Next;
              end;     //encargos
          end;          //tipo=1


          if tipo=2 then  //Devol. Crea les DEVOLUCIONS al Facwin
          begin
             while not (Bases.Query3.eof)  do
             begin
             fecha:=Bases.Query3.fieldbyname('TPV_FEC').asString;
             num_alb:='';

              if fecha<>'' then
              begin
                 //Busca l'albarà directament al FACWIN
                  begin
                  Dmalbaran.ALBCAB.Locate('ALB_FEC'+';'+'ALB_CLI',Vararrayof([fecha,clie]),[]);
                     num_alb:= BasesCont.ALBCAB.fieldbyname('ALB_CLAVE').asstring;
                  end;
              end;
                     MaxIvas.clear;
                     num_lin:=1;

               if (num_alb<>'') and (BasesCont.ALBCAB.locate('ALB_CLAVE',num_alb,[])) then
               begin
               serie:= BasesCont.ALBCAB.fieldbyname('ALB_SERIE').asString;
               num_alb:=BasesCont.ALBCAB.fieldbyname('ALB_NUM').asString;

                    Label5.Caption:=Ms(262)+' '+Ms(197)+' '+fecha;
                    Repaint;
                                 //busca la última línea
               BasesCont.ALBLIN.locate('LIN_CLAVE',serie+num_alb,[]);

                 while not (BasesCont.ALBLIN.eof) and (BasesCont.ALBLIN.fieldbyname('LIN_CLAVE').asstring=serie+num_alb) do
                 begin
                 num_lin:=BasesCont.ALBLIN.fieldbyname('LIN_NUM').asInteger;
                   BasesCont.ALBLIN.Next;
                 end;
                     INC(num_lin);
                                   // Graba les devolucions
                  while not (Bases.Query3.eof) and (fecha=Bases.Query3.fieldbyname('TPV_FEC').asString) do
                  begin
                   art_alb:=Bases.Query3.FieldByName('TPV_ART').Asstring;
                   can_alb:=Bases.Query3.FieldByName('TPV_CAN').Asfloat;
                   graba:=True;

                   Label5.Caption:=Ms(262)+' '+Ms(94)+' '+art_alb+' '+Bases.Query3.FieldByName('TPV_DES').Asstring;;
                   Repaint;
                                //Busca l'article
                       BasesCont.ALBLIN.locate('LIN_CLAVE',serie+num_alb,[]);
                           encon:=False;
                     while not (encon) and not (BasesCont.ALBLIN.eof)
                        and (BasesCont.ALBLIN.fieldbyname('LIN_CLAVE').asstring=serie+num_alb) do
                     begin
                        if BasesCont.ALBLIN.FieldByName('LIN_ART').asString=art_alb then
                        encon:=True
                        else
                        BasesCont.ALBLIN.next;
                     end;
                               if encon then
                               GrabaLin(art_alb,'','S',tipo)
                               else
                               begin
                                 GrabaLin(art_alb,'','',tipo);
                               INC(num_lin);
                               end;
                      Bases.Query3.Next;
                 end;
                          //recalcula tot l'albara
                              num_lin:=1;
                      BasesCont.ALBLIN.locate('LIN_CLAVE'+';'+'LIN_NUM',vararrayof([serie+num_alb,num_lin]),[]);
                      while not (BasesCont.ALBLIN.eof) and (BasesCont.ALBLIN.fieldbyname('LIN_CLAVE').asstring=serie+num_alb) do
                      begin
                      CalcularTotal(BasesCont.ALBLIN);
                         BasesCont.ALBLIN.Next;
                      end;
                       if BasesCont.ALBCAB.locate('ALB_CLAVE',serie+num_alb,[]) then
                       GrabarCabecera(BasesCont.ALBCAB);
                  end
                  else
                  Bases.Query3.Next;
                end;

            end;
     end;       //fileexist
  end;  //control
 }
    if not (graba) and (tipo<>5) then
    Missatge(Ms(229)+', '+Ms(252)+' Enviada ! o Devol. '+Ms(118)+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
end;



procedure TFrmTrascai.NuevoAlb(ref:string);
begin
{
BasesCont.gserie.edit;
BasesCont.gserie.fieldbyname('G_ALB').asfloat:=BasesCont.gserie.fieldbyname('G_ALB').asfloat+1;
BasesCont.gserie.post;
num_alb:=BasesCont.gserie.fieldbyname('G_ALB').asstring;

        BasesCont.ALBCAB.append;
        BasesCont.ALBCAB.fieldbyname('ALB_REF').asstring:= ref;
        BasesCont.ALBCAB.fieldbyname('ALB_CLAVE').asstring:=serie+num_alb;
        BasesCont.ALBCAB.FieldByName('alb_SERIE').asstring:=serie;
        BasesCont.ALBCAB.fieldbyname('ALB_FEC').asstring:=fecha;
        BasesCont.ALBCAB.fieldbyname('ALB_CLI').asstring:=clie;
        BasesCont.ALBCAB.fieldbyname('ALB_NUM').asstring:=num_alb;
        BasesCont.ALBCAB.fieldbyname('ALB_VIA').asstring:=viaje;
        BasesCont.ALBCAB.FieldByName('ALB_TIP').AsBoolean := inccli;
        BasesCont.ALBCAB.Fieldbyname('ALB_RUTA').Asstring:= BasesCont.CLIENTES.FieldByName('CLI_RUT').AsString;
        BasesCont.ALBCAB.Fieldbyname('ALB_ABO').Asstring:=fecha;
        BasesCont.ALBCAB.Fieldbyname('ALB_VEH').Asstring:=BasesCont.CLIENTES.FieldByName('CLI_VEH').AsString;
        BasesCont.ALBCAB.Fieldbyname('ALB_DTO').Asfloat:=dto_cli;
        BasesCont.ALBCAB.FieldByName('ALB_BLAN').AsString := blan;
        BasesCont.ALBCAB.post;
        BasesCont.ALBCAB.refresh;
        }
end;


{
procedure TFrmTrascai.AlbCompra;
var
aQRepAlbC:TQRepAlbC;
I:Integer;
hay_lis,graba:boolean;
calcul:real;
ref,num_enc,art_alb:string;
begin
inccli := False;
hay_lis := False;
graba := False;
clie:='';

Bases.ALBTMP.close;
Bases.ALBTMP.EmptyTable;
Bases.ALBTMP.Open;

  for I:=0 to control do
  begin
  emp1:='';
         if hay_act then
         begin
            if FieldsList.Selected [I] then
            emp1:= trim(copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1));
         end
         else
         emp1:= Bases.TIENDA.fieldbyname('EM_COD').asString;

  if (emp1<>'') and (fileexists(unitat+'\central\'+emp1+'\'+any_Act+'\T73ALB.DB')) then
  begin
  BASES.TIENDA.Locate('em_cod'+';'+'em_any',vararrayof([emp1,any_act]),[]);
  serie:=BASES.TIENDA.fieldbyname('EM_SERC').asstring;

     if (serie='') or not (BasesCont.GSERIE.locate('G_COD',serie,[])) then
     begin
     Missatge(Ms(51)+' '+emp1+' Serie '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
     Exit;
     end;
          Bases.Query3.close;
          Bases.Query3.sql.clear;
          Bases.Query3.sql.add('SELECT TPV_DOC,TPV_REF,TPV_FEC,TPV_CLI,G_PROV FROM '+'"'+unitat+'\central\'+emp1+'\'+any_Act+'\T73ALB.db"');
          Bases.Query3.sql.add('LEFT OUTER JOIN');
          Bases.Query3.sql.add('"'+unitat+'\central\'+emp1+'\'+any_Act+'\T43TEX.db"');
          Bases.Query3.sql.add('ON TPV_CLI=G_COD');
          Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
          Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
          Bases.Query3.sql.add('AND G_PROV<>"'+clie+'"');
          Bases.Query3.sql.add('AND TPV_NOM="'+clie+'"');   //NO té fets els albarans
          Bases.Query3.SQL.Add('Order by TPV_DOC');

               Bases.Query3.Open;
         while not (Bases.Query3.eof) do
         begin
         graba:=True;
        serie:=BASES.TIENDA.fieldbyname('EM_SERC').asstring;
         ref:=Bases.Query3.fieldbyname('TPV_REF').asString;
         clie:=Bases.Query3.fieldbyname('G_PROV').asString;
         num_enc:=Bases.Query3.fieldbyname('TPV_DOC').asString;
         fecha:=Bases.Query3.fieldbyname('TPV_FEC').asString;
         num_lin:=1;
             MaxIvas.clear;

         if clie<>'' then    //té equiv. prov.
         begin
             BasesCont.PROVEED.Locate('G_COD', clie,[]);
               dto_cli:= BasesCont.PROVEED.FieldByName('CLI_DTO').asfloat;
               cli_req:= BasesCont.PROVEED.Fieldbyname('G_REQ').asBoolean;

         Label5.Caption:='Alb. '+Bases.Query3.fieldbyname('TPV_DOC').asString+' Prov. '+clie+' '+Ms(197)+' '+fecha;
         Repaint;
              BasesCont.gserie.edit;
              BasesCont.gserie.fieldbyname('G_ALBC').asfloat:=BasesCont.gserie.fieldbyname('G_ALBC').asfloat+1;
              BasesCont.gserie.post;
                 num_alb:=BasesCont.gserie.fieldbyname('G_ALBC').asstring;

             // Mira si té tots els articles donats d'alta abans de crear-lo al Facwin
                    Dgeneral.ALBARAL.Locate('TPV_DOC',num_enc,[]);
           while not(Dgeneral.ALBARAL.eof) and (Dgeneral.ALBARAL.FieldByName('TPV_DOC').Asstring =num_enc) do
           begin
           art_alb:=Dgeneral.ALBARAL.FieldByName('TPV_ART').Asstring;

                if not (BasesCont.ARTICULO.Locate('ART_COD',art_alb,[])) or
                  not (BasesCont.Artprov.locate('art_cod'+';'+'art_prov',vararrayof([art_alb,clie]),[])) then
                begin
                  hay_lis:=True;
                  graba:=False;
                Bases.ALBTMP.append;
                Bases.ALBTMP.Fieldbyname('G_FEC').asstring:=Bases.Query3.Fieldbyname('TPV_FEC').asstring;
                Bases.ALBTMP.fieldbyname('G_COD').asstring:= emp1;
                Bases.ALBTMP.fieldbyname('G_DOC').asstring:= num_enc;
                Bases.ALBTMP.fieldbyname('G_NOM').asstring:= Bases.TIENDA.fieldbyname('EM_NOM').asstring;
                Bases.ALBTMP.fieldbyname('G_NOMC').asstring:=BasesCont.ARTICULO.Fieldbyname('ART_DES').asstring;
                Bases.ALBTMP.fieldbyname('G_CLI').asstring:=art_alb;
                Bases.ALBTMP.fieldbyname('G_des').asstring:=clie;
                Bases.ALBTMP.Post;
                end;
           Dgeneral.ALBARAL.Next;
           end;

           if graba then         // Crea les línees
           begin
           Dgeneral.ALBARAL.Locate('TPV_DOC',num_enc,[]);

           while not(Dgeneral.ALBARAL.eof) and (Dgeneral.ALBARAL.FieldByName('TPV_DOC').Asstring =num_enc) do
           begin
           art_alb:=Dgeneral.ALBARAL.FieldByName('TPV_ART').Asstring;
           can_alb:=Dgeneral.ALBARAL.FieldByName('TPV_CAN').Asfloat;

                BasesCont.ARTICULO.Locate('ART_COD',art_alb,[]);
                BasesCont.Artprov.locate('art_cod'+';'+'art_prov',vararrayof([art_alb,clie]),[]);
                       graba:=True;
                BasesCont.ALBML.append;
                BasesCont.ALBML.FieldByName('LIN_DOC').AsString:= num_alb;
                BasesCont.ALBML.FieldByName('LIN_SERIE').AsString := serie;
                BasesCont.ALBML.FieldByName('LIN_CLAVE').AsString := serie+num_alb;
                BasesCont.ALBML.FieldByName('LIN_FEC').AsString := fecha;
                BasesCont.ALBML.FieldByName('LIN_CLI').AsString := clie;
                BasesCont.ALBML.FieldByName('LIN_NUM').AsInteger := num_lin;
                BasesCont.ALBML.FieldByName('LIN_ART').AsString:=art_Alb;
                BasesCont.ALBML.FieldByName('LIN_NUMC').AsString:=BasesCont.Artprov.Fieldbyname('ART_NUM').asstring;
                BasesCont.ALBML.FieldByName('LIN_DES').AsString:=BasesCont.Artprov.FieldByName('ART_DES').AsString;
                BasesCont.ALBML.FieldByName('LIN_CAN').AsFloat:= can_alb;
                BasesCont.ALBML.FieldByName('LIN_PRE').AsString :=BasesCont.Artprov.Fieldbyname('ART_EN').asstring;
                BasesCont.ALBML.FieldByName('LIN_ten').AsString:= BASES.TIENDA.fieldbyname('EM_CLI').asstring;

                BasesCont.TIVA.Locate('G_COD',BasesCont.ARTICULO.Fieldbyname('ART_IVA').asstring,[]);
                BasesCont.ALBML.FieldByName('LIN_IVA').AsString := BasesCont.TIVA.FieldByName('tpci').asstring;
                    try
                    calcul :=(BasesCont.ALBML.FieldByName('LIN_PRE').AsFloat)*(can_alb);
                    BasesCont.ALBML.FieldByName('LIN_IMP').AsString:= FormatNum(7,Floattostr(calcul),2,12);
                    except
                    end;
                BasesCont.ALBML.post;
                        CalcularTotal(BasesCont.ALBML);
                   INC(num_lin);
                  Dgeneral.ALBARAL.Next;
           end;     //While ALBARAL
           end;
                                               // Graba la Cabçalera
                if graba then
                begin
                BasesCont.ALBMC.append;
                BasesCont.ALBMC.fieldbyname('ALB_REF').asstring:= mS(118)+' '+num_enc+' '+Bases.TIENDA.fieldbyname('EM_NOM').asstring;
                BasesCont.ALBMC.fieldbyname('ALB_CLAVE').asstring:=serie+num_alb;
                BasesCont.ALBMC.FieldByName('alb_SERIE').asstring:=serie;
                BasesCont.ALBMC.fieldbyname('ALB_FEC').asstring:=fecha;
                BasesCont.ALBMC.fieldbyname('ALB_FECF').asstring:=fecha;
                BasesCont.ALBMC.fieldbyname('ALB_CLI').asstring:=clie;
                BasesCont.ALBMC.fieldbyname('ALB_NUM').asstring:=num_alb;
                BasesCont.ALBMC.fieldbyname('ALB_VEH').asstring:=num_alb;
                BasesCont.ALBMC.fieldbyname('ALB_MON').asstring:=BASES.TIENDA.fieldbyname('EM_CLI').asstring;
                BasesCont.ALBMC.fieldbyname('ALB_RE').asstring:=BasesCont.PROVEED.FieldByName('G_REQ').asstring;
                BasesCont.ALBMC.fieldbyname('ALB_PAG').asBoolean:=True;  //entrada/sal.
                BasesCont.ALBMC.fieldbyname('ALB_PAGO').asString:=BasesCont.PROVEED.FieldByName('CLI_FOR').asstring;
                BasesCont.ALBMC.Fieldbyname('ALB_DTO').Asfloat:=dto_cli;
                BasesCont.ALBMC.post;
                       if BasesCont.ALBMC.locate('ALB_CLAVE',serie+num_alb,[]) then
                       GrabarCabecera(BasesCont.ALBMC);
                BasesCont.ALBMC.refresh;

                    Dgeneral.ALBARA.Locate('TPV_DOC',num_enc,[]);
                    Dgeneral.ALBARA.edit;
                    Dgeneral.ALBARA.Fieldbyname('TPV_NOM').AsString:=serie+num_alb;
                    Dgeneral.ALBARA.post;
                end;            //graba
            end; //clie<>''

                              //Fa l'albarà de Venda
                  clie:=BASES.TIENDA.fieldbyname('EM_CLI').asstring;
                  serie:=BASES.TIENDA.fieldbyname('EM_SER').asstring;

             if (clie='') or not (BasesCont.CLIENTES.locate('CLI_COD',clie,[]))
                    or  not (BasesCont.GSERIE.locate('G_COD',serie,[])) then
             begin
             Missatge(Ms(51)+' '+emp1+' Serie/'+Ms(125)+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
             Exit;
             end;
              conIva:= BasesCont.GSERIE.fieldbyname('G_Iva').asBoolean;
            	  cli_tar:= BasesCont.CLIENTES.FieldByName('CLI_tar').asstring;
                  inccli := BasesCont.CLIENTES.FieldByName('CLI_INC').asBoolean;
                  dto_cli:= BasesCont.CLIENTES.FieldByName('CLI_DTO').asfloat;
                  cli_req:= BasesCont.CLIENTES.FieldByName('CLI_REQ').asBoolean;
                  blan:= BasesCont.CLIENTES.FieldByName('cli_Blan').AsString;
                  hay_dtog := BasesCont.CLIENTES.FieldByName('CLI_DTOG').asBoolean;
                  hay_dtot := BasesCont.CLIENTES.FieldByName('CLI_DTOT').asBoolean;
               viaje:='9';

    	          if cli_tar='11' then
        	  cli_tar := 'E'+clie;

                  Dgeneral.ALBARAL.Locate('TPV_DOC',num_enc,[]);
              NuevoAlb(ref); //Crea el nou albarà

           while not(Dgeneral.ALBARAL.eof) and (Dgeneral.ALBARAL.FieldByName('TPV_DOC').Asstring =num_enc) do
           begin
           art_alb:=Dgeneral.ALBARAL.FieldByName('TPV_ART').Asstring;
           can_alb:=Dgeneral.ALBARAL.FieldByName('TPV_CAN').Asfloat;
                  GrabaLin(art_alb,'','',5);
             Dgeneral.ALBARAL.Next;
           end;
                //Graba el totals de l'albarà de venda
                if BasesCont.ALBCAB.locate('ALB_CLAVE',serie+num_alb,[]) then
                GrabarCabecera(BasesCont.ALBCAB);

              Dgeneral.ALBARA.Locate('TPV_DOC',num_enc,[]);
                    Dgeneral.ALBARA.edit;
                    Dgeneral.ALBARA.Fieldbyname('TPV_NOM').AsString:=Dgeneral.ALBARA.Fieldbyname('TPV_NOM').AsString+' '+ MS(64)+' '+serie+num_alb;
                    Dgeneral.ALBARA.post;

              Bases.Query3.next;
        end;

     end;       //fileexist
  end;      //control


    if hay_lis  then   //Cas articles inexistents
    begin
      if missatge(Ms(207),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
      begin
      aQRepAlbC:=TQRepAlbC.Create(nil);
      aQRepAlbC.DataSet:=Bases.ALBTMP;
      aQRepAlbC.ReportTitle:=caption;
      aQRepAlbC.Qrlabel7.Caption:=caption;
      aQRepAlbC.QRlabel4.Caption:=Ms(117);
      aQRepAlbC.QRlabel2.Caption:=Ms(94);
      aQRepAlbC.QRlabel6.Caption:='Prov.';
      aQRepAlbC.QRLabel1.caption:='Del '+editdate1.text +' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                           ' al '+Editdate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;
      aQRepAlbC.Preview; //per Pantalla
      aQRepAlbC.free;
      application.ProcessMessages;
      end;
    end
    else
    if not graba then
    Missatge(Ms(229)+' '+Ms(140), Ms(105), Application, mb_ok+mb_iconHand);

end;
    }



procedure TFrmTrascai.CalcularTotal(Taula:TTable);
var
encon:boolean;
I:integer;
begin
encon:=false;
I:=0;
        if MaxIvas.Count=0 then
        begin
        suma_bru1:=0;
        suma_bru2:=0;
        suma_bru3:=0;
        end;

   while (I<=MaxIvas.Count-1) and not (encon)  do
   begin
   if (Taula.FieldByName('Lin_iva').asstring=MaxIvas.strings[I]) then
   encon:=true
   else
   INC(i);
   end;
       	if not encon then
        begin
        MaxIvas.Add(Taula.FieldByName('Lin_iva').asstring);
        I:=MaxIvas.Count-1;
        end;

   case I of
     0: suma_bru1:= suma_bru1 + Taula.FieldByName('Lin_imp').asFloat;
     1: suma_bru2:= suma_bru2 + Taula.FieldByName('Lin_imp').asFloat;
     2: suma_bru3:= suma_bru3 + Taula.FieldByName('Lin_imp').asFloat;
   end;
end;




procedure TFrmTrascai.BtnTeclaClick(Sender: TObject);
var
I:integer;
begin
if fieldsList.visible then
begin
   for I:=0 to FieldsList.Items.Count -1 do
     begin
      if FieldsList.Selected [I] then
	FieldsList.Selected [I]:=not FieldsList.Selected [I]
     end;
end;
     FieldsList.Visible:=not(FieldsList.Visible);
end;



procedure TFrmTrascai.Cajas;
var
I,N,num_lin,num_alb:Integer;
cta,nom_camp,mes,serie,apunt,fecha:string;
total1:real;
centro,pts,total:string;
acces:boolean;
begin
Bases.Empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([Query1.fieldbyname('em_cod').asstring,Query1.fieldbyname('em_any').asstring]),[]);
{
acces:=false;
centro:='';
       Querycli.close;
       Querycli.sql.clear;
       Querycli.sql.add('SELECT CAI_DIA,CAI_CTA,CAI_PAR,CAI_PTS,CAI_TOT,CAI_IVA,CAI_IMP,CAI_DH');
       Querycli.sql.add('FROM '+  '"'+unitat+'\central\Trascai.dbf"');
       Querycli.sql.add('ORDER BY CAI_DIA,CAI_DH,CAI_CTA');
      Querycli.open;
           fecha:=Querycli.fields[0].asstring;
	   cta:=Querycli.fieldbyname('cai_cta').asString;
       Querycli.Last;

  	  fecha:='';
       Querycli.First;
       	     if	copy(Querycli.fieldbyname('cai_cta').asString,1,3)='570' then
             begin
                if Dgeneral.CLIENTES.locate('CLI_CON',Querycli.fieldbyname('cai_cta').asString,[]) then
                centro:=Dgeneral.CLIENTES.fieldbyname('CLI_CEN').asstring;
             end;

         for n:=1 to 2 do
         Begin
         serie:='A';
	     if n=2 then
             serie:='B';
                    Querycli.first;

       	     while not (QueryCli.eof) do
             begin
		fecha:=QueryCli.fields[0].asstring;
	        try
	         if (strtodate(fecha)<strtodate(Bases.Empresa.fieldbyname('G_FEI').asstring))
        	    or (strtodate(fecha)>strtodate(Bases.Empresa.fieldbyname('G_FEF').asstring)) then
		   acces:=True;
		 if (Bases.Empresa.fieldbyname('G_FEC').asstring<>'')
	            and (strtodate(fecha)<strtodate(Bases.Empresa.fieldbyname('G_FEC').asstring)) then
		   acces:=True;
        	except
	        end;
                  if acces then
	            begin
		    Showmessage('Fuera del Acceso Contable '+fecha);
        	    Exit;
	            end;
                total:=QueryCli.fieldbyname('CAI_PTS').asstring;
                        mes:=inttostr(strtoint(copy(fecha,4,2)));
	       total1:=QueryCli.fieldbyname('CAI_TOT').asFloat;

                if (n=2) and (Total1=0)
                   or (BasesCont.Diario.locate('LIN_SER'+';'+'LIN_FEC'+';'+'LIN_CTA'+';'+'LIN_DEB',vararrayof([serie,fecha,QueryCli.fieldbyname('cai_cta').asstring,total]),[])) then
                begin
	       	     while not (QueryCli.eof) and (fecha=QueryCli.fields[0].asstring) do
                     QueryCli.Next;
                end
                else
                begin
                        Bases.Empresa.edit;
     	        	       num_alb:=Bases.Empresa.Fieldbyname('G_APU'+serie).asInteger+1;
        		       apunt:= serie+ Trim(Inttostr(num_alb));
	 		Bases.Empresa.Fieldbyname('G_APU'+serie).asInteger:=num_alb;
		        Bases.Empresa.Post;
                                num_lin:=1;
	       	  while not (QueryCli.eof) and (fecha=QueryCli.fields[0].asstring) do
                  begin
                  label5.Caption:=Ms(51)+' '+emp1+' '+caption+' '+Ms(197)+' '+fecha;
                  Repaint;
                       if n=1 then
                       pts:=QueryCli.fieldbyname('cai_PTS').asstring
                       else
                       pts:=QueryCli.fieldbyname('cai_tot').asstring;

                     if (n=1) or (n=2) and (Pts<>'0') and (Pts<>'')  then
                     begin
                     BasesCont.Diario.append;
                     BasesCont.Diario.FieldByName('LIN_DOC').AsInteger := Num_alb;
	             BasesCont.Diario.FieldByName('LIN_SER').AsString :=serie;
		     BasesCont.Diario.FieldByName('LIN_CLAVE').AsString := apunt;
   	             BasesCont.Diario.FieldByName('LIN_NUM').AsInteger := num_lin;
		     BasesCont.Diario.FieldByName('lin_fec').AsString :=fecha;
	             BasesCont.Diario.FieldByName('LIN_GRU').AsString :=mes;
        	     BasesCont.Diario.fieldByname('LIN_CEN').asstring:=Centro;

                      if (BasesCont.Diario.FieldByName('lin_cen').AsString<>'')
                         and (BasesCont.GCentro.Locate('G_cod',BasesCont.Diario.FieldByName('lin_cen').AsString,[])) then
                      begin
                        for I:=2 to 4 do
                        begin
		        nom_camp:='LIN_'+copy(BasesCont.Gcentro.Fields[i].FieldName,pos('_',BasesCont.Gcentro.Fields[i].FieldName)+1,3);
		       	BasesCont.Diario.Fieldbyname(nom_camp).asstring:=BasesCont.Gcentro.fields[i].asstring;
                        end;
                      end;
		         BasesCont.Diario.fieldByname('LIN_CTA').asstring:=QueryCli.fieldbyname('cai_cta').asstring;
		         BasesCont.Diario.fieldByname('LIN_PAR').asstring:=QueryCli.fieldbyname('cai_PAR').asstring;

                           if QueryCli.fieldbyname('cai_DH').asstring='D' then
		           BasesCont.Diario.fieldByname('LIN_DEB').asstring:=pts
                           else
		           BasesCont.Diario.fieldByname('LIN_HAB').asstring:=pts;

             		 BasesCont.Diario.fieldByname('LIN_TIP').asstring:='5';

                        if (n=1) and (copy(querycli.fieldbyname('cai_cta').asstring,1,3)='477') then
                        begin
                         BasesCont.Diario.fieldByname('LIN_IVA').asstring:=querycli.fieldbyname('cai_iva').asstring;
		         BasesCont.Diario.fieldByname('LIN_SERF').asstring:='A';
		         BasesCont.Diario.fieldByname('LIN_IMP').asstring:=querycli.fieldbyname('cai_imp').asstring;
                        end;
                           if BASES.TIENDA.fieldbyname('EM_CAI').asstring<>'' then
		           BasesCont.Diario.fieldByname('LIN_DES').asstring:=BASES.TIENDA.fieldbyname('EM_CAI').asstring
                           else
		           BasesCont.Diario.fieldByname('LIN_DES').asstring:='ENTRADA DE CAJA '+fecha;
                       BasesCont.Diario.post;

                          if not BasesCont.Cuenta.locate('G_COD',QueryCli.fieldbyname('cai_cta').asstring, []) then
		          begin
		          BasesCont.Cuenta.append;
		          BasesCont.Cuenta.fields[0].asstring:=QueryCli.fieldbyname('cai_cta').asstring;
		          BasesCont.Cuenta.fields[1].asstring:='TRASPASO DE CAJAS';
		          BasesCont.Cuenta.Post;
		          end;
		         if not BasesCont.saldos.locate('G_Clave',serie+QueryCli.fieldbyname('cai_cta').asstring,[]) then
                         begin
        	       	 BasesCont.saldos.append;
	       	         BasesCont.saldos.fieldbyname('G_COD').asString:=QueryCli.fieldbyname('cai_cta').asstring;
   		         BasesCont.saldos.fieldbyname('G_SERIE').asstring:=serie;
	                 BasesCont.saldos.fieldbyname('G_CLAVE').asstring:=serie+QueryCli.fieldbyname('cai_cta').asstring;
                	 end
        	         else
		         BasesCont.saldos.Edit;
                            if BasesCont.saldos.fieldbyname('LIN_DEB'+mes).asstring<>'' then
			    BasesCont.saldos.fieldbyname('LIN_DEB'+mes).asFloat:= BasesCont.saldos.fieldbyname('LIN_DEB'+mes).asFloat+BasesCont.Diario.fieldByname('LIN_DEB').asfloat
                            else
                            BasesCont.saldos.fieldbyname('LIN_DEB'+mes).asFloat:=BasesCont.Diario.fieldByname('LIN_DEB').asfloat;
                         BasesCont.saldos.fieldbyname('LIN_DEB'+mes).asString:= FloattostrF( BasesCont.saldos.fieldbyname('LIN_DEB'+mes).asFloat,ffFixed,12, 2);

                             if BasesCont.saldos.fieldbyname('LIN_HAB'+mes).asstring<>'' then
			     BasesCont.saldos.fieldbyname('LIN_HAB'+mes).asFloat:= BasesCont.saldos.fieldbyname('LIN_HAB'+mes).asFloat+BasesCont.Diario.fieldByname('LIN_HAB').asfloat
                             else
                             BasesCont.saldos.fieldbyname('LIN_HAB'+mes).asFloat:= BasesCont.Diario.fieldByname('LIN_HAB').asfloat;
           	        BasesCont.saldos.fieldbyname('LIN_HAB'+mes).asString:= FloattostrF( BasesCont.saldos.fieldbyname('LIN_HAB'+mes).asFloat,ffFixed,12, 2);
 		   	BasesCont.saldos.Post;
                        	INC(num_lin);
                          end;
                          QueryCli.next;
                        end;
        	     end;	//   while
             end;
     end;
     }
end;



procedure TFrmTrascai.FormActivate(Sender: TObject);
begin
   modo:=frm_general.Produc;
 case modo of
  0: caption:=Ms(247);   { caja }
  1: begin
     caption:=Ms(271);   { Pedido/Devol.}
     Panel2.color:= $00B6EBFC;
     PAnel1.Visible:=True;
     end;
        //  3: caption:=Ms(170);   { Alb.Compra }
 end;
end;



procedure TFrmTrascai.btnBuscarClick(Sender: TObject);
begin
btnbuscar.SearchBtnClick(Self);
end;

procedure TFrmTrascai.FormDestroy(Sender: TObject);
begin
 Maxivas.Free;
end;


procedure TFrmTrascai.EditDate1Exit(Sender: TObject);
begin
 label12.caption:=Ms(24+DayofWeek(strTodate(editDate1.text)));
end;

procedure TFrmTrascai.EditDate2Exit(Sender: TObject);
begin
 label13.caption:=Ms(24+DayofWeek(strTodate(editDate2.text)));
end;



procedure TFrmTrascai.BtnOk1Click(Sender: TObject);
begin
try
strtodate(Editdate1.Text);
strtoDate(EditDate2.Text);
except
Exit;
end;
   if modo=0 then
   missatge(Ms(215)+' '+editdate1.text+' - '+editdate2.text+' '+Ms(214), Ms(105),application,mb_ok +mb_iconinformation);

   if (modo=1) and (CheckFac.Checked) then
   missatge(Ms(299)+' '+Ms(298)+' '+editdate1.text+' - '+editdate2.text+' '+Ms(214), Ms(105),application,mb_ok +mb_iconinformation);

 if missatge(caption+'. '+Ms(148),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
 Exit;

    
     if modo=1 then {Albara/Devol.}
     begin
       if CheckAlb.Checked then   //Albarans de Venda
       Acepta(1);
       if CheckDev.Checked then  //Devol.
       Acepta(2);
       if CheckFac.Checked then  // Alb.Client
       Acepta(3);
       if CheckC.Checked then  // Alb.Compra
       Acepta(4);
     end
     else
     Acepta(modo);

        Missatge(Ms(115), Ms(105), Application, mb_ok+mb_iconInformation);
     //   CierraData(BasesCont);
end;



procedure TFrmTrascai.BtnRecuClick(Sender: TObject);
var
I:Integer;
num_alb:string;
begin
   if missatge('Recuperar '+Checkc.Caption+' '+Ms(191),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
   Exit;

  for I:=0 to control do
  begin
  emp1:='';
         if hay_act then
         begin
            if FieldsList.Selected [I] then
            emp1:= trim(copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1));
         end
         else
         emp1:= Dgeneral.TIENDA.fieldbyname('EM_COD').asString;

  if (emp1<>'') and (fileexists(unitat+'\central\'+emp1+'\'+any_Act+'\T73ALB.DB')) then
  begin
        num_alb:='';
   Bases.Query3.close;
   Bases.Query3.sql.clear;
   Bases.Query3.sql.add('SELECT TPV_DOC FROM '+'"'+unitat+'\central\'+emp1+'\'+any_Act+'\T73ALB.db"');
   Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
   Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
   Bases.Query3.sql.add('AND TPV_NOM<>"'+num_alb+'"');
   Bases.Query3.SQL.Add('Order by TPV_DOC');
   Bases.Query3.Open;

         while not (Bases.Query3.eof) do
         begin
         num_alb:= Bases.Query3.fieldbyname('TPV_DOC').asstring;
                if dgeneraC.ALBARA.Locate('TPV_DOC',num_alb,[]) then
                begin
                dgeneraC.ALBARA.Edit;
                dgeneraC.ALBARA.fieldbyname('TPV_NOM').asstring:='';
                dgeneraC.ALBARA.Post;
                end;
         Bases.Query3.next;
         end;
     missatge(Ms(115), Ms(105),application,mb_ok +mb_iconinformation);
     close;
    end;
end;      //for    
end;



procedure TFrmTrascai.CheckCClick(Sender: TObject);
begin
btnRecu.Visible:=Checkc.checked;
end;

end.
