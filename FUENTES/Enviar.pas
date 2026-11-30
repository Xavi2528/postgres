unit Enviar;

interface

{$WARN UNIT_PLATFORM OFF}

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, ComCtrls, FileCtrl, ArchiverRoot,
  CustExtractor, CustArchiver, Archiver, DB, DBTables, Psock, NMFtp,WinInet,
  Editdate, Grids, DBGrids;


type
  TFrmEnvia = class(TForm)
    Panel2: TPanel;
    Archiver1: TArchiver;
    Panel1: TPanel;
    DBDAT1: TCheckBox;
    DBDAT2: TCheckBox;
    DBDAT8: TCheckBox;
    DBDAT3: TCheckBox;
    DBDAT4: TCheckBox;
    DBDAT5: TCheckBox;
    DBDAT6: TCheckBox;
    DBDAT7: TCheckBox;
    FileListBox1: TFileListBox;
    ProgressBar1: TProgressBar;
    NMFTP1: TNMFTP;
    StatusBar1: TStatusBar;
    Panel3: TPanel;
    BtnSel: TSpeedButton;
    BtnInternet: TSpeedButton;
    BtnSalir: TSpeedButton;
    DBDAT9: TCheckBox;
    Panel4: TPanel;
    FieldsList: TListBox;
    Label1: TLabel;
    BtnSel1: TSpeedButton;
    BtnUni: TSpeedButton;
    BtnTecla: TSpeedButton;
    Panel6: TPanel;
    Label13: TLabel;
    EditDate2: TEditDate;
    Label2: TLabel;
    Label12: TLabel;
    EditDate1: TEditDate;
    Label3: TLabel;
    DBGrid1: TDBGrid;
    Label4: TLabel;
    Panel5: TPanel;
    DBDAT10: TCheckBox;
    DBDAT11: TCheckBox;
    DBDAT12: TCheckBox;
    DBDAT13: TCheckBox;
    btnOk: TSpeedButton;
    Panel7: TPanel;
    comboDia: TComboBox;
    Label5: TLabel;
    Panel8: TPanel;
    procedure FormCreate(Sender: TObject);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnInternetClick(Sender: TObject);
    procedure BtnSelClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure NMFTP1Error(Sender: TComponent; Errno: Word; Errmsg: String);
    procedure NMFTP1Failure(var Handled: Boolean; Trans_Type: TCmdType);
    procedure NMFTP1PacketSent(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSel1Click(Sender: TObject);
    procedure DBDAT11Click(Sender: TObject);
    procedure EditDate1Exit(Sender: TObject);
    procedure EditDate2Exit(Sender: TObject);
    procedure BtnTeclaClick(Sender: TObject);
    procedure DBDAT13Click(Sender: TObject);
    procedure DBDAT12Click(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure comboDiaKeyPress(Sender: TObject; var Key: Char);
    procedure DBDAT9Click(Sender: TObject);
   private
    { Private declarations }
    boto:TCheckBox;
    emp1:string;
    conecta,hay_dato,hay_sel:boolean;
    procedure Envia(tipo:Integer);
    procedure EnvInternet;
    procedure VerAlb;
    procedure IniciaDatos;
  public
    { Public declarations }
    tipo:Integer;
    e_alb:boolean;
    desti,nomCopia,Term1,any1:String;
  end;

var
  FrmEnvia: TFrmEnvia;

implementation

{$R *.DFM}
uses  idiomas, Utils, Variants, General, DataBases, DmGeneral, SelMensa,
  DGenCen, DmTraspas, Ucrear;



procedure TFrmEnvia.FormCreate(Sender: TObject);
var
n:integer;
begin
dbgrid1.columns[0].title.caption:=Uppercase(Ms(78));
dbgrid1.columns[1].title.caption:=Uppercase(Ms(125));
dbgrid1.columns[2].title.caption:=Uppercase(Ms(197));
dbgrid1.columns[4].title.caption:=Uppercase(Ms(324));

for n:=1 to 8 do
begin
if Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(n)).asstring<>'' then
comboDia.Items.add(Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(n)).asstring+' al '+Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(n)+'f').asstring);
end;

Label5.Caption:= Ms(615);
BtnUni.Caption:=Ms(554);
BtnSel1.Caption:='Seleccionar '+#13+Ms(549);
BtnsEL.Caption:=Ms(360);
label4.Caption:= Ms(592);
dbdat13.Caption:= Ms(346);
dbdat12.Caption:= Ms(555);
dbdat9.Caption:=Ms(140);
dbdat11.Caption:= Ms(549);
dbdat1.Caption:=Ms(101);
dbdat2.Caption:= Ms(249)+' Pantalla';
Dbdat3.Caption:=Ms(10);
Dbdat4.Caption:=Ms(102);
dbdat5.Caption:=Ms(521)+'/'+mS(612);
dbdat6.Caption:=Ms(515);
dbdat7.Caption:=Ms(227)+' '+Ms(516);
dbdat8.Caption:=Ms(249)+' Tiquet';
label1.Caption:='Selecciona '+Ms(518);
Label12.Caption := '';
Label13.Caption := '';
label3.caption:=Ms(197)+' Inicial';
label2.caption:=Ms(197)+' Final';
editdate1.Text:=datetostr(date+1);
editdate2.Text:=datetostr(date+1);
hay_sel:=False;

dgeneral.TIENDA.first;
    while not(dgeneral.TIENDA.EOF) do
    begin
     	FieldsList.Items.Add(dgeneral.TIENDA.Fieldbyname('em_cod').asstring+' - '+
                            dgeneral.TIENDA.fieldbyname('em_nom').asstring);
    dgeneral.TIENDA.Next;
    end;

  try    //no tocar
  FrmMSel.FieldsLM.Clear;  // missatges
    bases.query3.close;
    bases.query3.sql.clear;
    bases.query3.sql.add('select * FROM "'+unitat+'\FACWIN\'+emp_act+'\T90MEN.db"');
    Bases.Query3.sql.add('WHERE G_ENV="FALSE"');
    Bases.Query3.sql.add('ORDER BY G_DOC');
    bases.query3.open;
     while not(bases.query3.EOF) do
     begin
     FrmMSel.FieldsLM.Items.Add(bases.query3.Fieldbyname('G_DOC').asstring+' - '+
                             bases.query3.fieldbyname('G_NOM').asstring);
     bases.query3.Next;
     end;
  except
  end;
end;


procedure TFrmEnvia.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmEnvia.Envia(tipo: Integer);
var
FECHA,serie,codi,Apath,hora,camp,art_Alb:String;
NUM,button,I,M,L,BM:integer;
trobat:boolean;
begin
hay_dato:=False;
button:=6;

  if (Combodia.text<>'') then
  camp:=inttostr(combodia.itemindex+1)
  else
  camp:=BuscaTarAct(datetostr(date));


if DBDAT11.Checked then    //Seleccionar missatge no hi ha res
begin
  for L:=0 to FrmMSel.FieldsLM.Items.Count-1 do
  begin
     if (FrmMSel.FieldsLM.Selected [L]) then
     hay_dato:=True;
  end;
     if not hay_dato then
     DBDAT11.Checked :=False;
end;


if DBDAT13.Checked then      //Bmps
begin
filelistbox1.directory:=Unitat1+'\BMP';
if filelistbox1.Items.count=0 then
DBDAT13.Checked :=False;
end;

hay_dato:=False;
for I:=1 to 13 do
begin
boto := (FindComponent( ('DBDAT'+inttostr(I) )) as TCheckBox);
    if boto.Checked then
    hay_dato:=True;
end;

     if not hay_dato then
     begin
     Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconInformation);
     Exit;
     end;

APath:=path_treball;

   if (tipo<>2) and (tipo<>3) then               {<>Internet}
   begin
   button:=missatge('ENVIAR a '+Desti+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2);
            for I:=0 to FieldsList.Items.Count-1 do    //Selecciona les botigues
              if (FieldsList.Selected [I]) then
              emp1:=trim(copy(FieldsList.items[I],1,pos('-',FieldsList.items[I])-1));
   end;

if button=6 then
begin
    try
       if (desti<>'A:\') and (desti<>'B:\') then
       Archiver1.options:=[oCompress,oConfirmFileDeletion,oRestorePath];

           if length(COPY(emp1,1,2))=1 then
           hora:='0'+COPY(emp1,1,1)
           else
           hora:=COPY(emp1,1,2);

        if blats then
        nomcopia:='B'+hora+copy(datetostr(date),1,2)+copy(datetostr(date),4,2)
        else
        nomcopia:='R'+hora+copy(datetostr(date),1,2)+copy(datetostr(date),4,2);

        Hora:=timetostr(Time);
              if copy(hora,2,1)=':' then
              Hora:='0'+copy(hora,1,1)+copy(hora,3,2)
              else
              Hora:=copy(hora,1,2)+copy(hora,4,2);

        nomCopia:=nomCopia+hora+any_act+'.MMM';

       Archiver1.FileName:= Desti+nomCopia;
       Archiver1.open;

for I:=1 to 13 do
begin
boto := (FindComponent( ('DBDAT'+inttostr(I) )) as TCheckBox);

    if boto.Checked then
    begin
       case I of
         1: begin                        //Articles
            Bases.Query3.close;
            Bases.Query3.sql.clear;
            Bases.Query3.sql.add('SELECT * FROM ARTICLES WHERE ART_TIE=True');

          if not blats then
          begin
             if dgeneral.CONFTIC.locate('EM_COD',emp1,[]) then
               if (dgeneral.CONFTIC.fieldbyname('EM_BL').asstring<>'') then  //ES botiga de BLATS
               Bases.Query3.sql.add('AND ART_BL<>0');    // } //Nomès envia articles codificats amb codi BLATS a les botigues
          end
          else
          begin     //Nomès envia els articles de la tarifa de la botiga que no es 99999
          codi:='';
                 dgeneral.ARTNOMT.FIRST;
               while not (dgeneral.ARTNOMT.Eof) and (codi='') do
               begin
                  if dgeneral.ARTNOMT.fieldbyname('g_cod').asstring<>'99999' then
                    if dgeneral.TARCEN.locate('G_COD'+';'+'G_TIE',vararrayof([dgeneral.ARTNOMT.fieldbyname('g_cod').asstring,emp1]),[]) then
                    codi:=dgeneral.ARTNOMT.fieldbyname('g_cod').asstring;
               dgeneral.ARTNOMT.next;
               end;
          end;
               Bases.Query3.Open;
          while not (Bases.Query3.Eof) do
          begin
          art_alb:=Bases.Query3.FieldByName('ART_COD').Asstring;
          trobat:=True;

            if (blats) then   //Nomès envia els articles que estan a la segona linea de tarifa a la botiga
            begin
               if codi='' then
               trobat:=False
               else
               trobat:=DGeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([art_alb,codi]),[]);
            end;

           if trobat then
           begin
           dmTras.T11ART.append;
           dmTras.T11ART.FieldByName('ART_COD').Asstring:=art_alb;
           dmTras.T11ART.FieldByName('ART_CODP').Asstring:=Bases.Query3.FieldByName('ART_ENVA').Asstring;
           dmTras.T11ART.FieldByName('ART_DES').Asstring:=Bases.Query3.FieldByName('ART_DES').Asstring;
           dmTras.T11ART.FieldByName('ART_GRU').Asstring:=Bases.Query3.FieldByName('ART_CODF').Asstring;
           dmTras.T11ART.FieldByName('ART_VEN').Asstring:=Bases.Query3.FieldByName('ART_GRU').Asstring;
           dmTras.T11ART.FieldByName('ART_CAI').Asstring:=Bases.Query3.FieldByName('ART_TPV').Asstring;
           dmTras.T11ART.FieldByName('ART_IVA').Asstring:=Bases.Query3.FieldByName('ART_IVA').Asstring;
           dmTras.T11ART.FieldByName('ART_ST').Asstring:=Bases.Query3.FieldByName('ART_ST').Asstring;
           dmTras.T11ART.FieldByName('ART_MIN').Asstring:=Bases.Query3.FieldByName('ART_MIN').Asstring;
           dmTras.T11ART.FieldByName('ART_COL').Asstring:=Bases.Query3.FieldByName('ART_COL').Asstring;
           dmTras.T11ART.FieldByName('ART_PTS').Asstring:=Bases.Query3.FieldByName('ART_PTS').Asstring;
           dmTras.T11ART.FieldByName('ART_PES').Asstring:=Bases.Query3.FieldByName('ART_PES').Asstring;
           dmTras.T11ART.FieldByName('ART_BAR').Asstring:=Bases.Query3.FieldByName('ART_BAR').Asstring;
           dmTras.T11ART.FieldByName('ART_DIA').Asstring:=Bases.Query3.FieldByName('ART_CDIA').Asstring;
           dmTras.T11ART.FieldByName('ART_TEX').Asstring:=Bases.Query3.FieldByName('ART_TEX').Asstring;
           dmTras.T11ART.FieldByName('ART_BMP').Asstring:=Bases.Query3.FieldByName('ART_BMP').Asstring;
           dmTras.T11ART.FieldByName('ART_IMAG').Asstring:=Bases.Query3.FieldByName('ART_BAJ').Asstring;
           dmTras.T11ART.FieldByName('ART_BL').Asstring:=Bases.Query3.FieldByName('ART_BL').Asstring;  //C.BLATS
           dmTras.T11ART.post;
                if (Bases.Query3.fieldbyname('art_tex').asstring<>'') then  //Comentari article
                begin
                Archiver1.AddFile( unitat+'\FACWIN\TEXTO\'+Bases.Query3.fieldbyname('ART_TEX').asString);
                Archiver1.AddFile( Bases.Query3.fieldbyname('ART_BMP').asString);
                end;
           end;  //trobat
                 Bases.Query3.next;
          end;
              dmTras.T11ART.close;

              dGeneral.GART.first;
           while not (dGeneral.GART.Eof) do
           begin
           dmTras.T31VEN.append;
           dmTras.T31VEN.fieldbyname('G_COD').asstring:=dGeneral.GART.FieldByName('G_COD').asstring;
           dmTras.T31VEN.fieldbyname('G_DES').asstring:=dGeneral.GART.FieldByName('G_DES').asstring;
           dmTras.T31VEN.Post;
              dGeneral.GART.Next;
           end;

           Archiver1.AddFile(Apath+'\T11ART.db');
           Archiver1.AddFile(Apath+'\T11ART.PX');
             if not blats then
             begin
             Archiver1.AddFile(Apath+'\T11ARTM.db');
             Archiver1.AddFile(Apath+'\T11ARTB.db');
             Archiver1.AddFile(Apath+'\T31VEN.DB');
             Archiver1.AddFile(Apath+'\T32CAI.DB');
             end;                                        // }
         end;

         2: begin          //CONF. PANTALLA
                  dgeneral.TIENDA.locate('EM_COD',emp1,[]);
             if (dgeneral.TIENDA.fieldbyname('EM_PANT').asString<>'') and (dgeneral.TIENDA.fieldbyname('EM_PANT').asString<>'0') then
             begin
             copyfile(Pchar(unitat+'\facwin\'+emp_act+'\T15CP'+dgeneral.TIENDA.fieldbyname('EM_PANT').asString+'.db'),Pchar(unitat+'\facwin\'+emp_act+'\T15CONF.db'),false);
             copyfile(Pchar(unitat+'\facwin\'+emp_act+'\T15GP'+dgeneral.TIENDA.fieldbyname('EM_PANT').asString+'.db'),Pchar(unitat+'\facwin\'+emp_act+'\T33PAN.db'),false);
             Archiver1.AddFile(unitat+'\facwin\'+emp_act+'\T15CONF.db');
             Archiver1.AddFile(unitat+'\facwin\'+emp_act+'\T33PAN.DB');
             end;
         end;

          9: begin                        //tarifa t11tar
             dgeneral.ARTNOMT.first;
             trobat:=False;
               while not (dgeneral.ARTNOMT.Eof) do
               begin
               codi:=dgeneral.ARTNOMT.fieldbyname('G_COD').asstring;
                 if (dgeneral.TARCEN.locate('G_COD'+';'+'G_TIE',vararrayof([codi,emp1]),[])) and not (blats)
                    or (blats) and (codi='99999') and (dgeneral.TARCEN.locate('G_COD'+';'+'G_TIE',vararrayof([codi,emp1]),[])) then
                 begin
                   trobat:=True;
                 dmTras.T11ARTN.append;
                 dmTras.T11ARTN.fieldbyname('G_COD').asstring:=dgeneral.ARTNOMT.fieldbyname('G_COD').asstring;
                 dmTras.T11ARTN.fieldbyname('G_Des').asstring:=dgeneral.ARTNOMT.fieldbyname('G_Des').asstring;
                 dmTras.T11ARTN.fieldbyname('G_CLI').asstring:= dgeneral.TARCEN.fieldbyname('G_CLI').asstring;
                 dmTras.T11ARTN.fieldbyname('G_TRA').asstring:= dgeneral.TARCEN.fieldbyname('G_TRA').asstring;
                 dmTras.T11ARTN.Post;

                       //pasa les tarifes
                 Bases.Query3.close;
                 Bases.Query3.sql.clear;
                 Bases.Query3.sql.add('SELECT * FROM ARTPREU WHERE (ART_TAR='''+codi+''')');
                 Bases.Query3.Open;
                         while not (Bases.Query3.Eof) do
                         begin
                         dmTras.T11TAR.append;        //PV1 NO TOCAR ES TARIFA TPV
                         dmTras.T11TAR.fieldbyname('ART_COD').asstring:=Bases.Query3.fieldbyname('ART_COD').asstring;
                         dmTras.T11TAR.fieldbyname('ART_TAR').asstring:=Bases.Query3.fieldbyname('ART_TAR').asstring;
                         dmTras.T11TAR.fieldbyname('PV1').asstring:=Bases.Query3.fieldbyname('PV'+camp).asstring;
                         dmTras.T11TAR.fieldbyname('DTO1').asstring:=Bases.Query3.fieldbyname('DTO'+camp).asstring;
                         dmTras.T11TAR.post;
                             Bases.Query3.next;
                         end;
                 end;
               dgeneral.ARTNOMT.next;
               end;
                   if trobat then
                   begin
                   if not blats then
                   Archiver1.AddFile(Apath+'\T11ARTN.db');  
                   Archiver1.AddFile(Apath+'\T11TAR.db');
                   Archiver1.AddFile(Apath+'\T11TAR.PX');
                   end;
             end;

         8: begin                         //Conf. tiquet
               if Dgeneral.CONFTIC.locate('EM_COD',emp1,[]) then
               begin
               dmTras.T51EMP.append;
                  for num:=0 to Dgeneral.CONFTIC.FieldCount-1 do
                  dmTras.T51EMP.Fieldbyname(Dgeneral.CONFTIC.Fields[num].FieldName).asstring:=Dgeneral.CONFTIC.fieldbyname(Dgeneral.CONFTIC.Fields[num].FieldName).asstring;
               dmTras.T51EMP.Fieldbyname('EM_TERM').asstring:=emp1;
               dmTras.T51EMP.post;
               dmTras.T51EMP.close;
               Archiver1.AddFile(Apath+'\T51EMP.DB');
               end;
            end;

         3: begin                       //Treballadors
             Bases.Query3.close;
             Bases.Query3.sql.clear;
             Bases.Query3.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\TRABAJO.db"');
             Bases.Query3.sql.add('WHERE G_TPV=True');
             Bases.Query3.Open;
                      while not (Bases.Query3.Eof) do
                      begin
                      dmTras.T13TRA.append;
                        for num:=0 to dmTras.T13TRA.FieldCount-1 do
                        dmTras.T13TRA.Fieldbyname(dmTras.T13TRA.Fields[num].FieldName).asstring:=Bases.Query3.Fieldbyname(dmTras.T13TRA.Fields[num].FieldName).asstring;

                      dmTras.T13TRA.FieldByName('G_TIE').asboolean:=False;  //No tocar
                      dmTras.T13TRA.post;
                      Bases.Query3.next;
                      end;

                dmTras.T13TRA.First;
            while not (dmTras.T13TRA.Eof) do
            begin
              if Dgeneral.TRABCEN.locate('G_COD'+';'+'G_TIE',vararrayof([dmTras.T13TRA.FieldByName('G_COD').asstring,emp1]),[]) then
              begin
              dmTras.T13TRA.edit;
              dmTras.T13TRA.FieldByName('G_TIE').asboolean:=True;
              dmTras.T13TRA.post;
              end;
               dmTras.T13TRA.next;
            end;

            Archiver1.AddFile(Apath+'\T13TRA.db');
            Archiver1.AddFile(Apath+'\T13TRA.px');
            end;


         4: begin                              //clients TPV
             Bases.Query3.close;
             Bases.Query3.sql.clear;
             Bases.Query3.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\CLITPV.db"');
             Bases.Query3.sql.add('WHERE (CLI_TIE='''+emp1+''')');
             Bases.Query3.Open;
                      while not (Bases.Query3.Eof) do
                      begin
                      dmTras.T12TRAS.append;
                        for num:=0 to dmTras.T12TRAS.FieldCount-1 do
                        dmTras.T12TRAS.Fieldbyname(dmTras.T12TRAS.Fields[num].FieldName).asstring:=Bases.Query3.Fieldbyname(dmTras.T12TRAS.Fields[num].FieldName).asstring;
                      dmTras.T12TRAS.post;
                      Bases.Query3.next;
                      end;
             Archiver1.AddFile(Apath+'\T12TRAS.db');
            end;

         5:                                        //Textes /TORN
         begin
         Archiver1.AddFile(Apath+'\T43TEX.db');
         Archiver1.AddFile(Apath+'\T43TEX.PX');
         Archiver1.AddFile(Apath+'\T43TEXN.db');
         Archiver1.AddFile(unitat+'\FACWIN\'+emp_act+'\T49TURNO.db');
         end;

         6: begin                                       //Taules
            dgeneral.TIENDA.locate('EM_COD',emp1,[]);
                   if not dgeneral.TIENDA.fieldbyname('EM_MES').asboolean then
                   begin
                   Archiver1.AddFile(Apath+'\T34MES.DB');
                   Archiver1.AddFile(Apath+'\T34MES.PX');
                   end
                   else
                   begin
                   Archiver1.AddFile(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T34MES.db');
                   Archiver1.AddFile(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T34MES.PX');
                   end;
         end;

         7: Archiver1.AddFile(Apath+'\T41TIP.db');

         13: begin         //Bmps
           filelistbox1.directory:=Unitat+'\FACWIN\BMP';
                for BM:=0 to filelistbox1.Items.count-1 do
                Archiver1.AddFile(Unitat+'\FACWIN\BMP\'+filelistbox1.Items[BM]);
         end;

         10: begin                //APPCC   enviar    silvia
               Dgeneral.CONFAPC.first;
          while not Dgeneral.CONFAPC.eof do  //si hi ha arxiu de text l'envia
          begin
            if (Dgeneral.CONFAPC.fieldbyname('G_TIE').asstring=emp1)
                and (Dgeneral.APC1.locate('G_COD',Dgeneral.CONFAPC.Fieldbyname('G_COD').AsString,[])) then
            begin
            dmTras.APC2.append;
                for num:=0 to dmTras.APC2.FieldCount-1 do
                dmTras.APC2.Fieldbyname(dmTras.APC2.Fields[num].FieldName).asstring:=Dgeneral.CONFAPC.Fieldbyname(dmTras.APC2.Fields[num].FieldName).asstring;
            dmTras.APC2.fieldbyname('G_TEX').asString:=Dgeneral.APC1.fieldbyname('G_TEX').asString;
            dmTras.APC2.post;

               if Dgeneral.APC1.fieldbyname('G_TEX').asString<>'' then
               Archiver1.AddFile(unitat+'\FACWIN\TEXTO\'+Dgeneral.APC1.fieldbyname('G_TEX').asString);
            end;
                Dgeneral.CONFAPC.next;
           end; //while
              Archiver1.AddFile(Apath+'\T61APC2.DB');
         end;


         12: begin       //Albaranes Facwin
           dgeneral.TIENDA.locate('EM_COD',emp1,[]);

          codi:=dgeneral.TIENDA.fieldbyname('EM_CLI').asstring;
          serie:=dgeneral.TIENDA.fieldbyname('EM_SER').asstring;

          Bases.Query3.close;
          Bases.Query3.sql.clear;
          Bases.Query3.sql.add('SELECT ALB_FEC,ALB_VIA FROM ALBCAB.db');
          Bases.Query3.sql.add('WHERE (ALB_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
          Bases.Query3.sql.add('AND (ALB_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
          Bases.Query3.sql.add('AND (ALB_SERIE='''+serie+''')');
          Bases.Query3.sql.add('AND (ALB_CLI='''+codi+''')');
          Bases.Query3.SQL.Add('Order by ALB_FEC,ALB_VIA');
          Bases.Query3.open;
            if bases.query3.EOF then
            begin
            Missatge(Ms(229),Ms(105)+' '+Ms(555),Application, mb_ok+mb_iconInformation);
            Exit;
            end;
                // No es poden enviar albarans del mateix viatge ja que al TPV surt
               // clave primaria duplicada
                    num:=0;
            while not (bases.query3.EOF) and (num<2) do
            begin
            fecha:=bases.query3.Fieldbyname('ALB_FEC').asstring;
            codi:= bases.query3.Fieldbyname('ALB_VIA').asstring;
            num:=0;
               while not(bases.query3.EOF) and (fecha=bases.query3.Fieldbyname('ALB_FEC').asstring)
                      and (codi= bases.query3.Fieldbyname('ALB_VIA').asstring) do
               begin
                       inc(num);
                bases.query3.next;
               end;
            end;
                  if num>1 then
                  begin
                  Missatge(Ms(600),Ms(105)+' - Enviar '+Ms(591),Application, mb_ok+mb_iconStop);
                  Exit;
                  end;

                  codi:=dgeneral.TIENDA.fieldbyname('EM_CLI').asstring;
          Bases.Query3.close;
          Bases.Query3.sql.clear;
          Bases.Query3.sql.add('SELECT LIN_CLAVE,LIN_FEC,LIN_NUM,LIN_ART,LIN_DES,LIN_VIA,LIN_CAN FROM ALBLIN.db');
          Bases.Query3.sql.add('WHERE (LIN_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
          Bases.Query3.sql.add('AND (LIN_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
          Bases.Query3.sql.add('AND (LIN_SERIE='''+serie+''')');
          Bases.Query3.sql.add('AND (LIN_CLI='''+codi+''')');
          Bases.Query3.sql.add('AND LIN_CAN>0');
          Bases.Query3.SQL.Add('Order by LIN_CLAVE,LIN_NUM');
          Bases.Query3.open;
                  while not(bases.query3.EOF) do
                  begin
                  fecha:=bases.query3.Fieldbyname('LIN_FEC').asstring;
                  codi:= bases.query3.Fieldbyname('LIN_CLAVE').asstring;
                  num:=1;
                       while (codi=bases.query3.Fieldbyname('LIN_CLAVE').asstring) and not(bases.query3.EOF) do
                       begin
                       Dmtras.TRASPED.append;
                       Dmtras.TRASPED.Fieldbyname('LIN_FEC').asstring:=fecha;
                       Dmtras.TRASPED.Fieldbyname('LIN_VIA').asstring:=bases.query3.Fieldbyname('LIN_VIA').asstring;
                       Dmtras.TRASPED.Fieldbyname('LIN_NUM').asInteger:=num;
                       Dmtras.TRASPED.Fieldbyname('LIN_ART').asstring:=bases.query3.Fieldbyname('LIN_ART').asstring;
                       Dmtras.TRASPED.Fieldbyname('LIN_DES').asstring:=bases.query3.Fieldbyname('LIN_DES').asstring;
                       Dmtras.TRASPED.Fieldbyname('LIN_CAN').asstring:=bases.query3.Fieldbyname('LIN_CAN').asstring;
                       Dmtras.TRASPED.Fieldbyname('LIN_SER').asstring:=bases.query3.Fieldbyname('LIN_CAN').asstring;
                       Dmtras.TRASPED.Fieldbyname('LIN_WIN').asstring:=bases.query3.Fieldbyname('LIN_CLAVE').asstring;
                       Dmtras.TRASPED.post;
                          INC(num);
                       bases.query3.Next;
                       end;
                  end;
          Dmtras.TRASPED.close;
          Archiver1.AddFile(Apath+'\T72TRAS.DB');
         end;


       11: begin                //missatge
              for L:=0 to FrmMSel.FieldsLM.Items.Count-1 do
              begin
                   if (FrmMSel.FieldsLM.Selected [L]) then
                   begin
                   codi:=trim(copy(FrmMSel.FieldsLM.items[L],1,pos('-',FrmMSel.FieldsLM.items[L])-1));
                      Dgeneral.MENSAJE.locate('G_DOC',codi, []);
                      dmTras.TRASMEN.append;
                          for M:=0 to Dgeneral.MENSAJE.FieldCount-1 do
                          dmTras.TRASMEN.fieldbyname(Dgeneral.MENSAJE.fields[M].fieldname).asstring:=Dgeneral.MENSAJE.fields[M].asstring;
                      dmTras.TRASMEN.Post;

                         if (Dgeneral.MENSAJE.fieldbyname('G_BMP').asString<>'')
                             and (Dgeneral.MENSAJE.fieldbyname('G_BMPE').asBoolean=True) then
                         Archiver1.AddFile(unitat+'\FACWIN\MENSAJE\'+Dgeneral.MENSAJE.fieldbyname('G_BMP').asString);

                         if (Dgeneral.MENSAJE.fieldbyname('G_SON').asString<>'')
                             and (Dgeneral.MENSAJE.fieldbyname('G_SONE').asBoolean=True) then
                         Archiver1.AddFile(unitat+'\FACWIN\MENSAJE\'+Dgeneral.MENSAJE.fieldbyname('G_SON').asString);

                         if Dgeneral.MENSAJE.fieldbyname('G_TEX').asString<>'' then
                         Archiver1.AddFile(unitat+'\FACWIN\MENSAJE\'+Dgeneral.MENSAJE.fieldbyname('G_TEX').asString);
                                // el marca com a enviat
                      Dgeneral.MENSAJE.edit;
                      Dgeneral.MENSAJE.fieldbyname('G_ENV').asBoolean:=True;
                      Dgeneral.MENSAJE.Post;
                   end;
              end;
                 dmTras.TRASMEN.close;
                 Archiver1.AddFile(Apath+'\T90TRAS.DB');
         end;  //fi


      end;
    end;
 end;
finally
Archiver1.Close;
end;
      if tipo=1 then   //Diskette
      begin
      Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconInformation);
      close;
      end
      else
         if tipo=2 then
         EnvInternet;

{ if DBDAT13.Checked then      //Bmps  ANTES LOS BORRABA DESPUES DE ENVIAR, ES UN ROLLO
  begin
    for BM:=0 to filelistbox1.Items.count-1 do
    deletefile( filelistbox1.directory+'\'+filelistbox1.Items[BM]);
  end;     }

 end;  //button
end;



procedure TFrmEnvia.BtnInternetClick(Sender: TObject);
var
modo,I:Integer;
begin
modo:=(Sender as TSpeedButton).Tag;

if modo=2 then           //Internet
begin
BtnUni.visible:=False;
BtnInternet.caption:='ENVIAR';
end
else                     //Red
begin
BtnInternet.visible:=False;
BtnUni.caption:='ENVIAR';
end;

  if missatge(Ms(548)+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
  begin
  desti:=Unitat+'\FACWIN\'+emp_act+'\ENVIAR\';
  conecta:=False;

     for I:=0 to FieldsList.Items.Count-1 do    //Selecciona les botigues
     begin
         if (FieldsList.Selected [I]) then
         begin
         emp1:=trim(copy(FieldsList.items[I],1,pos('-',FieldsList.items[I])-1));

        try
        IniciaDatos;

               if modo=3 then //Red
               begin
               dgeneral.TIENDA.locate('EM_COD',emp1, []);
                     desti:=dgeneral.TIENDA.FieldByName('EM_ENV').AsString;  //Red
                    if (desti<>'') and (copy(desti,length(desti),1)<>'\') then
                    desti:=desti+'\';
                try
                chdir(desti);
                except
                Missatge(Ms(231)+' '+desti+ ' No Preparada', Ms(105), Application, mb_ok+mb_iconHand);
                Exit;
                end;
                  desti:=desti+'TPVWIN\RECIBIR\';
                        try
                        chdir(desti);
                        except
                        Missatge('Antes crea en '+dgeneral.TIENDA.FieldByName('EM_ENV').AsString+' la Carpeta TPVWIN y dentro la carpeta RECIBIR', Ms(105), Application, mb_ok+mb_iconHand);
                        Exit;
                        end;
                  Envia(3);
               end
               else
               Envia(2);

          finally
          CierraData(DmTras);
          end;

            if not hay_dato then Exit;      {no hi ha res marcat}
         end;
     end;

         if modo=2 then
         begin
             if (conecta) then
             begin
                NMFTP1.Disconnect;
                Colgar;
                panel2.Enabled:=True;
             Missatge(ms(115), Ms(105), Application, mb_ok+mb_iconExclamation);
             end;
         end
         else   //Red
         Missatge(ms(115), Ms(105), Application, mb_ok+mb_iconExclamation);
  end;
close;
end;


procedure TFrmEnvia.IniciaDatos;
begin
      deletefile(Path_treball+'\T31VEN.DB');
      deletefile(Path_treball+'\T11ART.DB');
      deletefile(Path_treball+'\T11ART.PX');
      deletefile(Path_treball+'\T11ARTN.DB');
      deletefile(Path_treball+'\T11TAR.DB');
      deletefile(Path_treball+'\T11TAR.PX');
      deletefile(Path_treball+'\T51EMP.DB');
      deletefile(Path_treball+'\T12TRAS.DB');
      deletefile(Path_treball+'\T90TRAS.DB');
      deletefile(Path_treball+'\T72TRAS.DB');
      deletefile(Path_treball+'\T13TRA.DB');
      deletefile(Path_treball+'\T13TRA.PX');
      deletefile(Path_treball+'\T61APC2.DB');
AbreData(TDmTras,DmTras);
end;



procedure TFrmEnvia.EnvInternet;
begin                   { Configuració Internet }
panel2.Enabled:=False;
btninternet.visible:=False;
ProgressBar1.Position:=0;

if not conecta then   { Fa la conexió }
begin
Bases.INTERNET.first;
  if Bases.INTERNET.fieldbyname('EM_XY').Asboolean=True then
  begin
  NMFTP1.Proxy :=  Bases.INTERNET.fieldbyname('EM_SXY').asstring;
  NMFTP1.ProxyPort := Bases.INTERNET.fieldbyname('EM_PXY').asInteger;
  end;
          NMFTP1.Host := Bases.INTERNET.fieldbyname('EM_FTP').Asstring;
          NMFTP1.Port := Bases.INTERNET.fieldbyname('EM_PORT').asInteger;
          NMFTP1.Timeout := 500000;
          NMFTP1.UseriD := Bases.INTERNET.fieldbyname('EM_US').Asstring;
          NMFTP1.Password := Bases.INTERNET.fieldbyname('EM_PAS').Asstring;
          Progressbar1.position:=0;
  try
      StatusBar1.SimpleText := '  CONECTANDO CON FTP '+Ms(78)+' '+emp1;

             //Para marcar la conexión a Internet por defecto en XP o  WIN98
 InternetAutodial (INTERNET_AUTODIAL_FORCE_ONLINE or
 INTERNET_AUTODIAL_FORCE_UNATTENDED, 0);

  NMFTP1.Connect;
  except
  On E:Exception do
      Missatge(E.message, Ms(105), Application, mb_ok+mb_iconExclamation);
  end;
end;

    if NMFTP1.Connected then
    try
      conecta:=True;
       NMFTP1.Upload(Archiver1.FileName,'\TPVWIN\'+nomcopia); { Envia al ftpv carpeta TPVWIN }
    except
      On E:Exception do
      begin
      Missatge(E.message, Ms(105), Application, mb_ok+mb_iconExclamation);
         NMFTP1.Delete(Desti+'\'+nomcopia);       { Borra l'arxiu del FTP si no ha pogut acabar }
           deletefile(Archiver1.FileName);
      end;
    end;
end;



procedure TFrmEnvia.BtnSelClick(Sender: TObject);
var
S:string;
begin
S:='';
desti:='A:\';

if missatge('Copiar a DISKETTE ?',Ms(105),application,mb_yesno +mb_iconquestion)<>6 then
begin
        if SelectDirectory('', '', S) then
        begin
        desti := S;
          if copy(desti,length(desti),1)<>'\' then
          desti:=desti+'\';
        end;
end;   //missatge

if missatge(mS(548)+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
begin
close;
Exit;
end;
    emp1:=emp_act;
try
IniciaDatos;
Envia(1);
finally
CierraData(DmTras);
end;

end;



procedure TFrmEnvia.FormActivate(Sender: TObject);
var
I:Integer;
begin
Panel8.Visible:=blats;

if blats then
begin
BtnUni.Visible:=False;
//BtnSel.Visible:=False;
end;

conecta:=False;
     filelistbox1.directory:=Unitat+'\FACWIN\'+emp_Act+'\ENVIAR';
for I:=0 to filelistbox1.Items.count-1 do
deletefile( filelistbox1.directory+'\'+filelistbox1.Items[i]);

        if e_alb then   //Enviar Albaranes Facwin automático por internet
        begin
        caption:='Enviar '+Ms(555)+' '+frm_general.caption;
        BtnUni.visible:=False;
       BtnInternet.caption:='ENVIAR';
        BtnSel.visible:=False;
              BtnTecla.Click;
        Panel6.Visible:=True;
        VerAlb;
        EditDate1.SetFocus;
        end;
end;





procedure TFrmEnvia.NMFTP1Error(Sender: TComponent; Errno: Word;
  Errmsg: String);
begin
Missatge('Error '+IntToStr(Errno)+': '+Errmsg, Ms(105), Application, mb_ok+mb_iconExclamation);
end;


procedure TFrmEnvia.NMFTP1Failure(var Handled: Boolean;
  Trans_Type: TCmdType);
begin
 Case Trans_Type of
    cmdDelete: StatusBar1.SimpleText := 'Delete failure';
    cmdDownload: StatusBar1.SimpleText := 'Download failure';
    cmdUpload: StatusBar1.SimpleText := 'Upload failure';
  end;
end;



procedure TFrmEnvia.NMFTP1PacketSent(Sender: TObject);
begin
  StatusBar1.SimpleText := '  ENVIANDO '+FloattostrF( NMFTP1.BytesSent,ffNumber,10,0)+
        ' bytes de '+FloattostrF(NMFTP1.BytesTotal,ffNumber,10,0)+' TOTALES';
  ProgressBar1.Position:= NMFTP1.BytesSent;
  ProgressBar1.Max:=  NMFTP1.BytesTotal;
end;
            

procedure TFrmEnvia.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
begin
perform(wm_nextdlgctl,0, 0);
key:= #0;
end;
    if (key = #27) then
    close;
end;


procedure TFrmEnvia.BtnSel1Click(Sender: TObject);
begin
FrmMSel.showmodal;
end;


procedure TFrmEnvia.DBDAT11Click(Sender: TObject);
begin
BtnSel1.Visible:=DBDAT11.Checked;
end;


procedure TFrmEnvia.EditDate1Exit(Sender: TObject);
begin
label12.caption:=Ms(24+DayofWeek(strTodate(editDate1.text)));
end;


procedure TFrmEnvia.EditDate2Exit(Sender: TObject);
begin
label13.caption:=Ms(24+DayofWeek(strTodate(editDate2.text)));
VerAlb;
end;


procedure TFrmEnvia.VerAlb;
var
i:integer;
codi,serie:string;
begin
Bases.TpvTemp.close;
Bases.TpvTemp.EmptyTable;
Bases.TpvTemp.Open;

 for I:=0 to FieldsList.Items.Count-1 do
 begin
         if (FieldsList.Selected [I]) then
         begin
         emp1:=trim(copy(FieldsList.items[I],1,pos('-',FieldsList.items[I])-1));

        dgeneral.TIENDA.Locate('EM_COD',emp1,[]);

          codi:=dgeneral.TIENDA.fieldbyname('EM_CLI').asstring;
          serie:=dgeneral.TIENDA.fieldbyname('EM_SER').asstring;

          if (codi<>'') and (codi<>'0') and (serie<>'') then
          begin
          Bases.Query3.close;
          Bases.Query3.sql.clear;
          Bases.Query3.sql.add('SELECT ALB_CLI,ALB_FEC,ALB_CLAVE,ALB_VIA,ALB_PTS,ALB_REF FROM ALBCAB.db');
          Bases.Query3.sql.add('WHERE (ALB_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
          Bases.Query3.sql.add('AND (ALB_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
          Bases.Query3.sql.add('AND (ALB_SERIE='''+serie+''')');
          Bases.Query3.sql.add('AND (ALB_CLI='''+codi+''')');
          Bases.Query3.SQL.Add('Order by ALB_FEC,ALB_CLAVE,ALB_VIA');
          Bases.Query3.open;
            if bases.query3.EOF then
            begin
            Missatge(Ms(229)+' '+Ms(78)+' '+codi,Ms(105)+' '+Ms(555),Application, mb_ok+mb_iconInformation);
            Exit;
            end;
                  while not(bases.query3.EOF) do
                  begin
                  Bases.TpvTemp.append;
                  Bases.TpvTemp.fieldbyname('TPV_DOC').asString:=emp1;
                  Bases.TpvTemp.fieldbyname('TPV_CLI').asString:=bases.query3.Fieldbyname('ALB_CLI').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_FEC').asString:=bases.query3.fieldbyname('alb_FEC').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_DES1').asString:=bases.query3.Fieldbyname('ALB_CLAVE').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_HOR').asString:=bases.query3.Fieldbyname('ALB_VIA').asstring;
                  Bases.TpvTemp.fieldbyname('TPV_IMP').asString:=bases.query3.Fieldbyname('ALB_PTS').asstring;
                  Bases.TpvTemp.post;
                       bases.query3.Next;
                  end;
            end;
         end;  //SELECTED
     end; //for
end;



procedure TFrmEnvia.BtnTeclaClick(Sender: TObject);
var
i:integer;
begin
hay_sel:=not(hay_sel);
  for I:=0 to FieldsList.Items.Count-1 do    //Selecciona les botigues
  FieldsList.Selected [I]:=hay_sel;
end;


procedure TFrmEnvia.DBDAT13Click(Sender: TObject);
begin
label4.Visible:=DBDAT13.Checked;
end;


procedure TFrmEnvia.DBDAT12Click(Sender: TObject);
begin
panel6.Visible:=DBDAT12.Checked;
VerAlb;
end;


procedure TFrmEnvia.btnOkClick(Sender: TObject);
begin
VerAlb;
Dbgrid1.SetFocus;
end;

procedure TFrmEnvia.comboDiaKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
 comboDia.itemindex:=-1;
key:=#0;
end;


procedure TFrmEnvia.DBDAT9Click(Sender: TObject);
begin
Panel7.Visible:=DBDAT9.Checked;
end;

end.

