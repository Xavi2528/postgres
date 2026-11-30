unit Recibe1;

interface

{$WARN UNIT_PLATFORM OFF}

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, ComCtrls, FileCtrl, ArchiverRoot,
  CustExtractor, CustArchiver, Archiver, DB, DBTables, Variants, Editdate,
  buscar1, Grids, DBGrids;


type
  TFrmRecibe1 = class(TForm)
    Panel2: TPanel;
    ProgressBar1: TProgressBar;
    Archiver1: TArchiver;
    Panel1: TPanel;
    Labeld2: TLabel;
    Panel3: TPanel;
    Labeld: TLabel;
    Labeld1: TLabel;
    DBDAT1: TCheckBox;
    DBDAT9: TCheckBox;
    DBDAT2: TCheckBox;
    DBDAT8: TCheckBox;
    DBDAT3: TCheckBox;
    DBDAT10: TCheckBox;
    DBDAT4: TCheckBox;
    DBDAT11: TCheckBox;
    DBDAT5: TCheckBox;
    DBDAT12: TCheckBox;
    DBDAT6: TCheckBox;
    DBDAT13: TCheckBox;
    DBDAT7: TCheckBox;
    TRASTIC: TTable;
    DataTRASTIC: TDataSource;
    TRASTICL: TTable;
    DataTRASTICL: TDataSource;
    DBDAT14: TCheckBox;
    DBDAT15: TCheckBox;
    DBDAT16: TCheckBox;
    Btnsalir: TSpeedButton;
    BtnAceptar: TSpeedButton;
    Label40: TLabel;
    DBDAT17: TCheckBox;
    DBDAT18: TCheckBox;
    Panel4: TPanel;
    Label1f: TLabel;
    Label3: TLabel;
    Label6: TLabel;
    Label13: TLabel;
    Label12: TLabel;
    Panel5: TPanel;
    Btnsal: TSpeedButton;
    BtnTecla: TSpeedButton;
    BtnOk1: TSpeedButton;
    BtnRecu: TSpeedButton;
    EditDate1: TEditDate;
    EditDate2: TEditDate;
    Panel6: TPanel;
    CheckAlb: TCheckBox;
    CheckDev: TCheckBox;
    CheckFac: TCheckBox;
    CheckC: TCheckBox;
    Panel7: TPanel;
    DBGrid1: TDBGrid;
    Label2: TLabel;
    TIENDA: TTable;
    DataSource1: TDataSource;
    LabelE: TLabel;
    CheckR: TCheckBox;
    CheckRep: TCheckBox;
    Label1m: TLabel;
    procedure FormCreate(Sender: TObject);
    procedure BtnSalirClick(Sender: TObject);
    procedure Archiver1FileProgress(Sender: TObject; Percent: Integer);
    procedure Archiver1ExtractFile(Sender: TObject;
      const FileEntry: TFileEntry; var DestPath: String;
      var Accept: Boolean);
    procedure FormActivate(Sender: TObject);
    procedure BtnAceptarClick(Sender: TObject);
    procedure Archiver1Error(Sender: TObject; E: Exception;
      const FileEntry: TFileEntry; var ErrorAction: TErrorAction);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnTeclaClick(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure BtnOk1Click(Sender: TObject);
    procedure EditDate1Exit(Sender: TObject);
    procedure EditDate2Exit(Sender: TObject);
    procedure BtnRecuClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Cajas;
    procedure CheckRepClick(Sender: TObject);
    procedure CheckAlbClick(Sender: TObject);

  private
    { Private declarations }
    boto:TCheckBox;
    num_lin,modo:Integer;
    art_alb,blan,cli_tar,cli_esp,num_alb,fecha,viaje,clie,serie,marca,emp1:string;
    hay_error,conIva,hay_dtog,hay_dtot,cli_req,incCli,entrat:boolean;
    Maxivas:TStringList;
    dto_cli, can_alb,suma_bru1,suma_bru2,suma_bru3:real;
    procedure Copia;
    procedure CreaAlbClient(numz:string);
    procedure NuevoAlb(ref:string);
    procedure GrabaLin(art_alb,Tenc,modi:string;tipo:Integer);
    procedure GrabarCabecera(Taula:TTable);
    procedure CalcularTotal(Taula:Ttable);
    procedure BuscaCli;
    procedure CreaDev;
    procedure CreaPrev(enc:integer);
    procedure PasaCajas;
    procedure CreaReal;
    procedure CreaAlbCompra;
    procedure CreaAlbVenta;
  public
    { Public declarations }
    tipoF:Integer;
    emp_Ant,any_ant,term1,any1:String;
  end;

var
  FrmRecibe1: TFrmRecibe1;

implementation

{$R *.DFM}
uses  idiomas, Utils, DataBases, DmGeneral, DGenCen, Ucrear, DmTraspas,
  DmAlbara, DmContab, DmCompra, RepOrdre1;



procedure TFrmRecibe1.FormCreate(Sender: TObject);
begin
dbgrid1.Columns[1].title.Caption:=MS(78);
editdate1.Text:=datetostr(date);
editdate2.Text:=datetostr(date);
Label12.Caption := '';
Label13.Caption := '';
label3.caption:=Ms(197)+' Inicial';
label1f.caption:=Ms(197)+' Final';
CheckAlb.Caption:= Ms(413)+'/'+Ms(587);
CheckDev.Caption:=Ms(348);
label1m.Caption:=Ms(631);
CheckFac.Caption:= Ms(102)+' '+Ms(59);
CheckC.Caption:= Ms(460);
CheckRep.Caption:='Generar '+Ms(237);

CheckR.Caption:='- '+ Ms(198)+Ms(200)+' real -';

MaxIvas:=TStringList.Create;
TIENDA.TableName:=unitat+'\FACWIN\'+emp_act+'\T49TEN.DB';
TIENDA.open;

caption:=Ms(547);
   modo:=1;
   hay_error:=False;
dbdat1.Caption:=Ms(101)+'/'+Ms(61);
dbdat2.Caption:= Ms(249)+' Pantalla';
Dbdat3.Caption:=Ms(10);
Dbdat4.Caption:=Ms(125);
dbdat5.Caption:=Ms(521);
dbdat6.Caption:=Ms(515);
dbdat7.Caption:=Ms(227)+' '+Ms(516)+'/Conf. Tiquet';
dbdat8.Caption:=Ms(140);
dbdat10.Caption:=Ms(526);
dbdat11.Caption:=Ms(516);
dbdat13.Caption:=Ms(329);
dbdat14.Caption:=Ms(555);
dbdat15.Caption:=Ms(460);
dbdat17.Caption:=Ms(563);
label40.caption:=Ms(459);
labeld.caption:='';
labeld1.caption:='';
end;



procedure TFrmRecibe1.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmRecibe1.Copia;
var
Apath:string;
begin
Apath:=label2.caption;

 Bases.RECOGE.close;       { RESTAURAR DATOS , LO PONE EN EL DIRECTORIO DATOS }
 Bases.TPVTEMP.close;

       with Archiver1 do
       begin
       	    FileName := APath;
	    ExtractPath := unitat+'\FACWIN\'+emp_act+'\DATOS';
	    Open;
	        try
	        ExtractFiles;
	        finally
	        Close;
                label40.caption:= Ms(459);
                progressbar1.Position:=0;
                       if hay_error then
                       PostMessage(Self.Handle, WM_CLOSE, 0, 0);
	        end;
        end;

try
Bases.RECOGE.open;
except
path_treball:='';
end;
path_treball:=unitat+'\FACWIN\'+emp_act+'\CENTRAL\'+term1+'\'+any_act; //no tocar

labeld.Caption:=mS(557)+': '+Bases.RECOGE.fieldbyname('TPV_DES').asstring;
labelE.Caption:=Bases.RECOGE.fieldbyname('TPV_Z').asstring;
repaint;

  if blats then
  labelE.Caption:=''
  else
  try
  editdate1.Text:=Bases.RECOGE.fieldbyname('TPV_FEC').asstring;
  editdate2.Text:=Bases.RECOGE.Fieldbyname('TPV_DES1').asstring;

  labeld1.Caption:=mS(197)+' del '+Bases.RECOGE.fieldbyname('TPV_FEC').asstring+' '+
    Ms(24+DayofWeek(strtodate(Bases.RECOGE.fieldbyname('TPV_FEC').asstring)))+' al '+
    Bases.RECOGE.fieldbyname('TPV_DES1').asstring+' '+ Ms(24+DayofWeek(strtodate(Bases.RECOGE.fieldbyname('TPV_DES1').asstring)));
  Repaint;
  except
  end;

     if not Panel1.Visible then
     BtnAceptar.Click;
end;



procedure TFrmRecibe1.Archiver1FileProgress(Sender: TObject; Percent: Integer);
begin
ProgressBar1.Position:=Percent;
Application.ProcessMessages;
end;


procedure TFrmRecibe1.Archiver1ExtractFile(Sender: TObject;
  const FileEntry: TFileEntry; var DestPath: String; var Accept: Boolean);
var
nom,nom1:String;
begin
Nom:= uppercase(Archiver1.CurrentFileEntry.Name);
Nom1:= copy(Nom,1,3);

if (Nom1='T32') then  //g_caixa
Accept:=False;

if (Nom1='T11') then  //articles
begin
  if modo=1 then
  DBDAT1.enabled:=True
  else
  if not DBDAT1.Checked then
  Accept:=False;
end;

if (Nom1='T15') or (Nom1='T33')  then   //conf. pantalla
begin
  if modo=1 then
  DBDAT2.Enabled:=True
  else
    if not DBDAT2.Checked then
    Accept:=False;
end;


if (Nom1='T13')  then {Trab.}
begin
  if modo=1 then
  DBDAT3.enabled:=True
  else
  if not DBDAT3.Checked then
  Accept:=False;
end;

if (Nom1='T12') then  {clients}
begin
  if modo=1 then
  DBDAT4.Enabled:=True
  else
  if not DBDAT4.Checked then
  Accept:=False;
end;


if (Nom1='T43')  then  {TEXTES}
begin
  if modo=1 then
  DBDAT5.Enabled:=True
  else
  if not DBDAT5.Checked then
  Accept:=False;
end;

if (Nom1='T34')  then  {Mesas}
begin
  if modo=1 then
  DBDAT6.enabled:=True
  else
  begin
    if not DBDAT6.Checked then
    Accept:=False
    else
    begin
     Bases.Query3.close;
     Bases.Query3.sql.clear;
     Bases.Query3.sql.add('SELECT EM_MES FROM '+  '"'+Unitat+'\FACWIN\'+emp_act+'\T49TEN.db"');
     Bases.Query3.sql.add('WHERE (EM_COD='+term1+')');
     Bases.Query3.open;
          if  Bases.Query3.fieldbyname('EM_MES').asBoolean then
          DestPath:=Unitat+'\FACWIN\'+emp_act+'\CENTRAL\'+term1+'\'+any1;
    end;
  end;
end;

if (Nom1='T41') or (Nom1='T51') then  {Tipos Mov.}
begin
  if modo=1 then
  DBDAT7.enabled:=True
  else
  if not DBDAT7.Checked then
  Accept:=False;
end;

if (Nom1='T60') then  // presencia
begin
  if modo=1 then
  DBDAT9.enabled:=True
  else
  if not DBDAT9.Checked then
  Accept:=False;
end;

if (Nom1='T70') then    //Encarrec plantilla client
begin
  if modo=1 then
  DBDAT13.enabled:=True
  else
   begin
   DestPath:=Unitat+'\FACWIN\'+emp_act+'\CENTRAL\'+term1+'\'+any1;
   if not DBDAT13.Checked then
   Accept:=False;
   end;
end;

if (Nom1='T80') then     //St.Actual
begin
  if modo=1 then
  DBDAT16.enabled:=True
  else
   begin
   DestPath:=Unitat+'\FACWIN\'+emp_act+'\CENTRAL\'+term1+'\'+any1;
   if not DBDAT16.Checked then
   Accept:=False;
   end;
end;

if (Nom1='T61') then     //APPCC respostes
begin
  if modo=1 then
  DBDAT18.enabled:=True
  else
  begin
  DestPath:=Unitat+'\FACWIN\'+emp_act+'\CENTRAL\'+term1+'\'+any1;
  if not DBDAT18.Checked then
  Accept:=False;
  end;
end;

if Nom1='T44' then      {credit}
begin
  if modo=1 then
  DBDAT10.Enabled:=True
  else
   Accept:=False;  {se procesa }
end;

if (Nom1='T42') then    {mov.}
begin
  if modo=1 then
  DBDAT11.ENabled:=True
  else
  Accept:=False;  {se procesa }
end;

if (copy(Nom1,1,2)='T2') then  {tiquets}
begin
  if modo=1 then
  DBDAT12.Enabled:=True
  else
  Accept:=False;  {se procesa }
end;

if (Nom1='T71') then {Encargo}
begin
  if modo=1 then
  DBDAT13.enabled:=True
  else           {se procesa }
  Accept:=False;
end;

if (Nom1='T72') then {Pedido}
begin
  if modo=1 then
  DBDAT14.enabled:=True
  else           {se procesa }
  Accept:=False;
end;

if (Nom1='T73') then  { Albarà }
begin
  if modo=1 then
  DBDAT15.enabled:=True
  else           {se procesa }
  Accept:=False;
end;

if (Nom1='T90') then   {Missatges}
begin
  if modo=1 then
  DBDAT17.enabled:=True
  else           {se procesa }
  Accept:=False;
end;

if (Nom1='TPV') and (modo=1) then
DestPath:=Unitat1;

end;



procedure TFrmRecibe1.FormActivate(Sender: TObject);
begin
if entrat then
Exit;

if not entrat then
entrat:=True;

if tipoF=1 then
Copia
else
begin
Panel4.Visible:=True;
if tipoF=3 then
begin
Panel6.Visible:=False;
BtnRecu.Visible:=False;
end;
   EditDate1.SetFocus;
end;
end;


procedure TFrmRecibe1.BtnAceptarClick(Sender: TObject);
var
CodM,CajM,numz,path,APath:String;
boton,num_lin,l,I:integer;
trobat:boolean;
begin
if panel1.Visible then
boton:=missatge(Ms(547)+' '+Ms(78)+' '+Term1+' '+Ms(216)+' '+any1+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)
else
boton:=6;

if boton=6 then
begin
Apath:=unitat+'\FACWIN\'+emp_act+'\'+any1;    //NO tocar
path:=unitat+'\FACWIN\'+emp_act+'\DATOS\';
modo:=2;

    if not fileexists(unitat+'\FACWIN\'+emp_act+'\'+any1+'\ARTICLES.DB') then
    begin
    Missatge(Ms(78)+' '+Term1+' '+mS(156)+'/'+Ms(230)+' '+any1,Ms(105),Application, mb_ok+mb_iconHand);
    PostMessage(Self.Handle, WM_CLOSE, 0, 0);
    Exit;
    end;

    if (labelE.Caption<>'') and (labelE.Caption<>'0') then    //empresa Facwin
    begin
         if not fileexists(unitat+'\FACWIN\'+labelE.Caption+'\'+any1+'\ARTICLES.DB') then
         begin
         Missatge('Empresa Facwin '+labelE.Caption+' '+Ms(216)+' '+any1+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconHand);
         PostMessage(Self.Handle, WM_CLOSE, 0, 0);
         Exit;
         end;
    end;
                      { Inicia el proceso de recibir }
          CierraData(Dgeneral);   { Cierra los Archivos }

            with Archiver1 do
	    begin
	    FileName := label2.caption;
	    ExtractPath := APath+'\';
	    Open;
	        try
	        ExtractFiles;
	        finally
	        Close;
                   if hay_error then
                   begin
                   path_treball:=unitat+'\FACWIN\'+emp_act+'\'+any_act;
                   AbreData( TDGeneral,DGeneral);
                   PostMessage(Self.Handle, WM_CLOSE, 0, 0);
                   end;
	        end;
	    end;

    emp_ant:=emp_act;

   if (labelE.Caption<>'') and  (labelE.Caption<>'0') then
   begin
   emp_act:=labelE.Caption;
   Apath:=unitat+'\FACWIN\'+labelE.Caption+'\'+any1;    //NO tocar
   end;
        emp1:= term1;
        any_ant:=any_act;

 try
 path_treball:=Apath;
   Bases.CanviAlias(APath);
 Bases.GSERIE.open;        //no tocar
 Bases.TIVA.open;          //no tocar

      AbreData( TDGeneral,DGeneral) ;
      AbreData(TDmTras,DmTras);
      AbreData( TDMalbaran,DMAlbaran);
      AbreData( TDMcompras,DMCompras);

         any_act:=any1;
 CreaPathTienda(term1);        //no tocar

    if (DBDAT1.Checked) and (DBDAT1.Enabled) and  not (blats) then
     begin
     dmTras.T11ART.first;
          while not dmTras.T11ART.Eof do
          begin
          numz:=dmTras.T11ART.FieldByName('ART_COD').Asstring;
            try
              if Dgeneral.ARTICULO.locate('ART_COD',numz,[]) then
              Dgeneral.ARTICULO.edit
              else
              begin
              Dgeneral.ARTICULO.append;
              Dgeneral.ARTICULO.FieldByName('ART_COD').Asstring:=numz;
              Dgeneral.ARTICULO.FieldByName('ART_CODP').Asstring:=numz;
              Dgeneral.ARTICULO.FieldByName('ART_ENVA').Asstring:=dmTras.T11ART.FieldByName('ART_CODP').Asstring;
                      Dgeneral.GPROD.First;
              dgeneral.ARTICULO.FieldByName('ART_GRU').Asstring:=dmTras.T11ART.FieldByName('ART_VEN').Asstring;
              dgeneral.ARTICULO.FieldByName('ART_PROD').Asstring:=Dgeneral.GPROD.FieldByName('G_COD').Asstring
              end;

          dgeneral.ARTICULO.FieldByName('ART_DES').Asstring:=dmTras.T11ART.FieldByName('ART_DES').Asstring;
          dgeneral.ARTICULO.FieldByName('ART_CODF').Asstring:=dmTras.T11ART.FieldByName('ART_GRU').Asstring;
             if dgeneral.ARTICULO.FieldByName('ART_TPV').Asstring='' then
             dgeneral.ARTICULO.FieldByName('ART_TPV').Asstring:=dmTras.T11ART.FieldByName('ART_CAI').Asstring;
          dgeneral.ARTICULO.FieldByName('ART_IVA').Asstring:=dmTras.T11ART.FieldByName('ART_IVA').Asstring;
          dgeneral.ARTICULO.FieldByName('ART_ST').Asstring:=dmTras.T11ART.FieldByName('ART_ST').Asstring;
          dgeneral.ARTICULO.FieldByName('ART_MIN').Asstring:=dmTras.T11ART.FieldByName('ART_MIN').Asstring;
          dgeneral.ARTICULO.FieldByName('ART_COL').Asstring:=dmTras.T11ART.FieldByName('ART_COL').Asstring;
          dgeneral.ARTICULO.FieldByName('ART_PTS').Asstring:=dmTras.T11ART.FieldByName('ART_PTS').Asstring;
          dgeneral.ARTICULO.FieldByName('ART_PES').Asstring:=dmTras.T11ART.FieldByName('ART_PES').Asstring;
          dgeneral.ARTICULO.FieldByName('ART_BAR').Asstring:=dmTras.T11ART.FieldByName('ART_BAR').Asstring;
          dgeneral.ARTICULO.FieldByName('ART_CDIA').Asstring:=dmTras.T11ART.FieldByName('ART_DIA').Asstring;
          dgeneral.ARTICULO.FieldByName('ART_TEX').Asstring:=dmTras.T11ART.FieldByName('ART_TEX').Asstring;
          dgeneral.ARTICULO.FieldByName('ART_BMP').Asstring:=dmTras.T11ART.FieldByName('ART_BMP').Asstring;
          dgeneral.ARTICULO.FieldByName('ART_TIE').Asboolean:=True;
          dgeneral.ARTICULO.post;
          except
          end;
              dmTras.T11ART.next;
          end;
                    dmTras.T11ARTN.First;
               while not (dmTras.T11ARTN.Eof) do     //TARIFA
               begin
               numz:=dmTras.T11ARTN.fieldbyname('G_COD').asstring;
                 if not dgeneral.ARTNOMT.locate('G_COD',numz,[]) then
                 begin
                 dgeneral.ARTNOMT.append;
                 dgeneral.ARTNOMT.fieldbyname('G_COD').asstring:=dmTras.T11ARTN.fieldbyname('G_COD').asstring;
                 dgeneral.ARTNOMT.fieldbyname('G_DES').asstring:=dmTras.T11ARTN.fieldbyname('G_Des').asstring;
                 dgeneral.ARTNOMT.Post;
                 end;
                 dmTras.T11ARTN.Next;
               end;
                      dmTras.T11TAR.First;        //Preus
               while not (dmTras.T11TAR.Eof) do
               begin
               numz:=dmTras.T11TAR.fieldbyname('ART_COD').asstring;
               trobat:=False;
                if (numz<>'') and (dgeneral.ARTPREU.locate('ART_COD'+';'+'ART_TAR',vararrayof([numz,dmTras.T11TAR.fieldbyname('ART_tar').asstring]),[])) then
                trobat:=True;

                 if not (trobat) and (Dgeneral.ARTICULO.locate('ART_COD',numz,[])) then
                 begin
                 dgeneral.ARTPREU.append;
                 dgeneral.ARTPREU.fieldbyname('ART_COD').AsString:=numz;
                 dgeneral.ARTPREU.fieldbyname('ART_TAR').AsString:=dmTras.T11TAR.fieldbyname('ART_tar').asstring;
                 dgeneral.ARTPREU.fieldbyname('PV'+BuscaTarAct(datetostr(date))).AsString:=dmTras.T11TAR.fieldbyname('PV1').asstring;
                 dgeneral.ARTPREU.post;
                 end;

                 if (Trobat) and (dmTras.T11TAR.fieldbyname('PV1').asstring<>dgeneral.ARTPREU.fieldbyname('pv'+BuscaTarAct(datetostr(date))).AsString)
                   and (Dgeneral.ARTICULO.locate('ART_COD',numz,[])) then
                 begin
                 dgeneral.ARTPREU.edit;
                 dgeneral.ARTPREU.fieldbyname('PV'+BuscaTarAct(datetostr(date))).AsString:=dmTras.T11TAR.fieldbyname('PV1').asstring;
                 dgeneral.ARTPREU.post;
                 end;
               dmTras.T11TAR.next;
               end;
          end;
               

        if (DBDAT3.Checked) and (DBDAT3.Enabled) then    //trab.
        begin
        dmTras.T13TRA.first;
           while not (dmTras.T13TRA.Eof) do
           begin
             try
               if Dgeneral.TRABAJADOR.locate('G_COD', dmTras.T13TRA.fieldbyname('g_cod').AsString,[]) then
               Dgeneral.TRABAJADOR.edit
              else
              begin
               Dgeneral.TRABAJADOR.append;
               Dgeneral.TRABAJADOR.FieldByName('G_COD').Asstring:=dmTras.T13TRA.fieldbyname('g_cod').AsString;
               Dgeneral.TRABAJADOR.FieldByName('G_TPV').asboolean:=True;
              end;
                  for I:=0 to dmTras.T13TRA.FieldCount-1 do
                     if (uppercase(dmTras.T13TRA.Fields[I].FieldName)<>'G_COD')
                    and (uppercase(dmTras.T13TRA.Fields[I].FieldName)<>'G_TPV') then
                  Dgeneral.TRABAJADOR.Fieldbyname(dmTras.T13TRA.Fields[I].FieldName).asstring:=dmTras.T13TRA.Fieldbyname(dmTras.T13TRA.Fields[I].FieldName).asstring;
              Dgeneral.TRABAJADOR.post;
             except
             end;
                dmTras.T13TRA.next;
             end;
         end;


        if (DBDAT4.Checked) and (DBDAT4.Enabled) then
        begin
        dmTras.T12CLI.first;
            while not (dmTras.T12CLI.Eof) do
            begin
             try
                if Dgeneral.CLITPV.Locate('CLI_TIE'+';'+'CLI_COD',Vararrayof([term1,dmTras.T12CLI.fieldbyname('CLI_COD').asstring]),[]) then
                Dgeneral.CLITPV.edit
                else
                begin
                Dgeneral.CLITPV.append;
                Dgeneral.CLITPV.Fieldbyname('CLI_COD').asstring:=dmTras.T12CLI.fieldbyname('CLI_COD').asstring;
                Dgeneral.CLITPV.Fieldbyname('CLI_TIE').asString:=term1;
                end;
                   for I:=0 to dmTras.T12CLI.FieldCount-1 do
                     if (uppercase(dmTras.T12CLI.Fields[I].FieldName)<>'CLI_COD')
                         and (uppercase(dmTras.T12CLI.Fields[I].FieldName)<>'CLI_TIE')
                         and (uppercase(dmTras.T12CLI.Fields[I].FieldName)<>'CLI_BAN')
                         and (uppercase(dmTras.T12CLI.Fields[I].FieldName)<>'CLI_SER')
                         and (uppercase(dmTras.T12CLI.Fields[I].FieldName)<>'CLI_PVP') then
                   Dgeneral.CLITPV.Fieldbyname(dmTras.T12CLI.Fields[I].FieldName).asstring:=dmTras.T12CLI.Fieldbyname(dmTras.T12CLI.Fields[I].FieldName).asstring;

               Dgeneral.CLITPV.post;
             except
             end;
                  dmTras.T12CLI.next;
           end;
         end;

              // Recibe los Mensajes
       if (DBDAT17.Checked) and (DBDAT17.Enabled) then
       begin
        Bases.Query1.close;
        Bases.Query1.sql.clear;
        Bases.Query1.sql.add('SELECT * FROM '+ '"'+path+'T90TRASL.DB" ORDER BY G_DOC');
        Bases.Query1.Open;
           while not Bases.Query1.eof do
           begin
           CodM:= Bases.Query1.fieldbyname('G_DOC').asstring;
           CajM:= Bases.Query1.fieldbyname('G_CAJ').asstring;
                   Label40.Caption:=mS(549)+' '+CodM;
                   repaint;
                if not DgeneraC.MENSAJEL.Locate('G_DOC'+';'+'G_CAJ',Vararrayof([CodM,CajM]),[]) then
                begin
                Dgenerac.MENSAJEL.append;
                    for L:=0 to Bases.Query1.FieldCount-1 do
                    DgeneraC.MENSAJEL.fieldbyname(Bases.Query1.fields[L].fieldname).asstring:=Bases.Query1.fields[L].asstring;
                DgeneraC.MENSAJEL.post;
                end;
           Bases.Query1.Next;
           end;
       end;      //fi missatges

             // Recibe el resto de datos entre fechas
         dgeneral.TIENDA.Locate('EM_COD',term1,[]);        //NO tocar

   if (DBDAT2.Checked) and (DBDAT2.Enabled) then    
   begin
      if dgeneral.TIENDA.fieldbyname('EM_PANT').asString<>'' then
      begin
      copyfile(Pchar(path+'\T15CONF.DB'),Pchar(Unitat+'\FACWIN\'+emp_act+'\T15CP'+dgeneral.TIENDA.fieldbyname('EM_PANT').asString+'.DB'),False);
      copyfile(Pchar(path+'\T33PAN.DB'),Pchar(Unitat+'\FACWIN\'+emp_act+'\T15GP'+dgeneral.TIENDA.fieldbyname('EM_PANT').asString+'.DB'),False);
      end;
   end;

      for I:=9 to 15 do
      begin
      boto := (FindComponent( ('DBDAT'+inttostr(I) )) as TCheckBox);

      if (boto.Checked) and (boto.Enabled=True) then
      begin
      clie:=Dgeneral.TIENDA.fieldbyname('EM_CLI').asstring;
      serie:=Dgeneral.TIENDA.fieldbyname('EM_SER').asstring;

         case I of

            9: begin            //Presencia
            Bases.Query1.close;
            Bases.Query1.sql.clear;
            Bases.Query1.sql.add('SELECT * FROM '+ '"'+path+'T60PRES.DB"');
            Bases.Query1.sql.add('WHERE (G_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
            Bases.Query1.sql.add('AND (G_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
                     Bases.Query1.Open;
                while not Bases.Query1.eof do
                begin
                   if (Bases.Query1.fieldbyname('G_HORE').asstring<>'') and (Bases.Query1.fieldbyname('G_COD').asstring<>'')
                        and (Bases.Query1.fieldbyname('G_FEC').asstring<>'') then
                   try
                      if not dgenerac.PRESENCIA.Locate('G_COD'+';'+'G_FEC'+';'+'g_hore',vararrayof([Bases.Query1.FieldByName('G_COD').asstring,Bases.Query1.FieldByName('G_FEC').asstring,Bases.Query1.FieldByName('G_HORE').asstring]),[]) then
                      begin
                      Dgenerac.PRESENCIA.append;
                         for L:=0 to Bases.Query1.FieldCount-1 do
                         Dgenerac.PRESENCIA.fieldbyname(Bases.Query1.fields[L].fieldname).asstring:=Bases.Query1.fields[L].asstring;
                      Dgenerac.PRESENCIA.Post;
                      end;
                   except
                   end;
                Bases.Query1.Next;
                end;
            end;

            10: begin                   { arxiu credit penden }
            copyfile(Pchar(path+'\T44TRAS.DB'),Pchar(Unitat+'\FACWIN\'+emp_act+'\CENTRAL\'+term1+'\'+any1+'\T44CRE.DB'),False);
            end;

            11: begin                       {moviments}
            Bases.Query1.close;
            Bases.Query1.sql.clear;
            Bases.Query1.sql.add('SELECT * FROM '+ '"'+path+'T42TRAS.DB" ORDER BY G_NUMZ');
            Bases.Query1.Open;
               while not Bases.Query1.eof do
               begin
                  numz:=  Bases.Query1.fieldbyname('G_NUMZ').asstring;
                  Label40.Caption:=boto.caption+' Num. Z '+numz+' '+Ms(197)+
                                ' '+Bases.Query1.fieldbyname('G_FEC').asstring;
                  repaint;
                        trobat:= Dgenerac.TOTPAGO.Locate('G_NUMZ',numz,[]);
                    while not (Bases.Query1.eof) and  (Bases.Query1.fieldbyname('G_NUMZ').asstring=numz) do
                    begin
                        if not trobat then
                        begin
                        DgeneraC.TOTPAGO.append;
                                for L:=0 to Bases.Query1.FieldCount-1 do
                                if uppercase(Bases.Query1.fields[L].fieldname)<>'G_ANY' then
                                DgeneraC.TOTPAGO.fieldbyname(Bases.Query1.fields[L].fieldname).asstring:=Bases.Query1.fields[L].asstring;
                        DgeneraC.TOTPAGO.post;
                        end;
                          Bases.Query1.Next;
                    end;
              end;
           end;

            12:  begin                              //TRASPAS TIQUETS
            TRASTIC.TableName:=path+'T21TRAS.DB';
            TRASTICL.TableName:=path+'T21TRASL.DB';
            TRASTIC.open;
            TRASTICL.open;

            Bases.Query1.close;
            Bases.Query1.sql.clear;
            Bases.Query1.sql.add('SELECT * FROM '+ '"'+path+'T24TRAS.DB" ORDER BY NUM_Z');
            Bases.Query1.Open;
               while not Bases.Query1.eof do
               begin
                  numz:=  Bases.Query1.fieldbyname('NUM_Z').asstring;
                  Label40.Caption:=boto.caption+' Num. Z '+numz+' '+Ms(197)+
                                ' '+Bases.Query1.fieldbyname('NUM_FEC').asstring;
                  repaint;
                        trobat:= DgeneraC.TPVCIE.Locate('NUM_Z',numz,[]);

                    while not (Bases.Query1.eof) and  (Bases.Query1.fieldbyname('NUM_Z').asstring=numz) do
                    begin
                       if not trobat then
                       begin
                        Dgenerac.TPVCIE.append;
                                for L:=0 to Bases.Query1.FieldCount-1 do
                                DgeneraC.TPVCIE.fieldbyname(Bases.Query1.fields[L].fieldname).asstring:=Bases.Query1.fields[L].asstring;
                        DgeneraC.TPVCIE.post;
                                { CABECERA Tiquets }
                           if not dGeneraC.TpvTic.Locate('TPV_Z',numz,[]) then
                           begin
                                TRASTIC.Locate('TPV_Z',numz,[]);
                              while not (TRASTIC.eof) and (TRASTIC.fieldbyname('TPV_Z').asstring=numz) do
                              begin
                              dGeneraC.TpvTic.Append;
                                 for L:=0 to TRASTIC.FieldCount-1 do
                                 DgeneraC.TpvTic.fieldbyname(TRASTIC.fields[L].fieldname).asstring:=TRASTIC.fields[L].asstring;
                              dGenerac.TpvTic.Post;
                              TRASTIC.Next;
                              end;
                           end;
                                { LINEAS Tiquets }
                           if not dGeneraC.TpvTicl.Locate('TPV_Z',numz,[]) then
                           begin
                                TRASTICL.Locate('TPV_Z',numz,[]);
                              while not (TRASTICL.eof) and (TRASTICL.fieldbyname('TPV_Z').asstring=numz) do
                              begin
                              dGeneraC.TpvTicl.Append;
                                 for L:=0 to dGeneraC.TpvTicl.FieldCount-1 do
                                 DgeneraC.TpvTicl.fieldbyname(dGeneraC.TpvTicl.fields[L].fieldname).asstring:=TRASTICL.fields[L].asstring;
                              dGeneraC.TpvTicl.Post;
                              TRASTICL.Next;
                              end;
                                  if blats then       //PROGRAMA DE BLATS   reb tiquets i articles
                                  begin
                                  dGeneraC.TpvTicl.Locate('TPV_Z',numz,[]);
                                      while not (dGeneraC.TpvTicl.eof) and (dGeneraC.TpvTicl.fieldbyname('TPV_Z').asstring=numz) do
                                      begin
                                        try
                                        dmTras.T11ART.locate('ART_COD',dGeneraC.TpvTicl.fieldbyname('TPV_ART').asstring,[]);
                                        dGeneraC.TpvTicl.edit;
                                        DgeneraC.TpvTicl.fieldbyname('TPV_ART').Asstring:= dmTras.T11ART.fieldbyname('ART_BL').Asstring;
                                        dgeneral.ARTICULO.locate('ART_COD',dGeneraC.TpvTicl.fieldbyname('TPV_ART').asstring,[]);
                                         DgeneraC.TpvTicl.fieldbyname('TPV_GRU').Asstring:=dgeneral.ARTICULO.fieldbyname('ART_GRU').asstring;
                                         DgeneraC.TpvTicl.fieldbyname('TPV_GCAI').Asstring:=dgeneral.ARTICULO.fieldbyname('ART_tpv').asstring;
                                         DgeneraC.TpvTicl.fieldbyname('TPV_DES').Asstring:=dgeneral.ARTICULO.fieldbyname('ART_DES').asstring;
                                        dGeneraC.TpvTicl.post;
                                        except
                                        end;
                                        dGeneraC.TpvTicl.NEXT;
                                      end;
                                  end;
                           end;
                             //Mira si ha de crear albarans (tiquets) a facturació
                             if Bases.Empresa.fieldbyname('EM_FAC').asboolean then
                             CreaAlbclient(numz);
                       end;
                          Bases.Query1.Next;
                    end;
               end;
            end;    {12}


            13:  begin                   { TRASPAS encarrecs }
            TRASTICL.close;
            TRASTICL.TableName:=path+'T71TRASL.DB';
            TRASTICL.open;

            Bases.Query1.close;
            Bases.Query1.sql.clear;
            Bases.Query1.sql.add('SELECT * FROM '+ '"'+path+'T71TRAS.DB" ORDER BY TPV_DOC');
            Bases.Query1.Open;
             while not Bases.Query1.eof do
             begin
             numz:=  Bases.Query1.fieldbyname('TPV_DOC').asstring;
             Label40.Caption:=boto.caption+' '+numz+' '+Ms(197)+' '+Bases.Query1.fieldbyname('TPV_FEC').asstring;
             repaint;

               if DgeneraC.ENCARGO.Locate('TPV_DOC',numz,[]) then  //si ja hi es el borra
               begin
                 Dgenerac.ENCARGO.Delete;
                     Dgenerac.ENCLIN.Locate('TPV_DOC',numz,[]);
                while not (DgeneraC.ENCLIN.eof) and (DgeneraC.ENCLIN.fieldbyname('TPV_DOC').asstring=numz) do
                dGeneraC.ENCLIN.delete;
               end;

                 if not DgeneraC.ENCARGO.Locate('TPV_DOC',numz,[]) then
                 begin
                 DgeneraC.ENCARGO.append;
                    for L:=0 to Bases.Query1.FieldCount-1 do
                    DgeneraC.ENCARGO.fieldbyname(Bases.Query1.fields[L].fieldname).asstring:=Bases.Query1.fields[L].asstring;
                 DgeneraC.ENCARGO.post;

                                // LINEAS ENCARGO 
                        if not DgeneraC.ENCLIN.Locate('TPV_DOC',numz,[]) then
                        begin
                        TRASTICL.Locate('TPV_DOC',numz,[]);
                            while not (TRASTICL.eof) and (TRASTICL.fieldbyname('TPV_DOC').asstring=numz) do
                            begin
                            dGeneraC.ENCLIN.Append;
                                 for L:=0 to TRASTICL.FieldCount-1 do
                                 DgeneraC.ENCLIN.fieldbyname(TRASTICL.fields[L].fieldname).asstring:=TRASTICL.fields[L].asstring;
                            dGeneraC.ENCLIN.Post;
                              TRASTICL.Next;
                            end;
                         end;
                      end;
                          Bases.Query1.Next;
               end;
                    if Bases.Empresa.fieldbyname('EM_PRE').asboolean then
                        if (clie<>'') and (dgeneral.CLIENTES.locate('CLI_COD',clie,[])) then
                          if not (DBDat14.Checked) or not (DBDat14.Enabled) then
                          CreaPrev(2);
            end;    {13}


        14: begin                      {Pedido}
            Bases.Query1.close;
            Bases.Query1.sql.clear;
            Bases.Query1.sql.add('SELECT distinct LIN_FEC FROM '+ '"'+path+'T72TRAS.DB"');
            Bases.Query1.sql.add('ORDER BY LIN_FEC');

                     Bases.Query1.Open;
               while not Bases.Query1.eof do
               begin
               numz:= Bases.Query1.fieldbyname('LIN_FEC').asstring;    //No borra els passats a albarà
                   if Dgenerac.PEDIDO.Locate('LIN_FEC',numz,[]) then
                   begin
                         while not (Dgenerac.PEDIDO.eof) and (Dgenerac.PEDIDO.FieldByName('LIN_FEC').Asstring = numz) do
                         begin
                         if (Dgenerac.PEDIDO.FieldByName('LIN_WIN').Asstring='') then
                         Dgenerac.PEDIDO.Delete
                         else
                           begin
                           Dgenerac.PEDIDO.edit;
                           DgeneraC.PEDIDO.fieldbyname('LIN_SER').asFloat:=0;
                           DgeneraC.PEDIDO.fieldbyname('LIN_can').asFloat:=0;
                           Dgenerac.PEDIDO.post;
                           Dgenerac.PEDIDO.next;
                           end;
                         end;
                    end;
                 Bases.Query1.next;
               end;

               Bases.Query1.close;
               Bases.Query1.sql.clear;
               Bases.Query1.sql.add('SELECT * FROM '+ '"'+path+'T72TRAS.DB"');
               Bases.Query1.sql.add('WHERE LIN_CAN<>0');
               Bases.Query1.sql.add('ORDER BY LIN_FEC,LIN_VIA,LIN_ART');
               Bases.Query1.open;

               while not Bases.Query1.eof do
               begin
                numz:= Bases.Query1.fieldbyname('LIN_FEC').asstring;
                viaje:= Bases.Query1.fieldbyname('LIN_VIA').asstring;
                Label40.Caption:=boto.caption+' '+numz+' '+Ms(324)+' '+viaje;
                repaint;

                  while not (Bases.Query1.eof) and  (Bases.Query1.fieldbyname('LIN_FEC').asstring=numz)
                          and (Bases.Query1.fieldbyname('LIN_VIA').asstring=viaje) do
                  begin
                  if Bases.Query1.fieldbyname('LIN_ART').asstring<>'' then
                  begin
                  trobat:=DgeneraC.PEDIDO.Locate('LIN_FEC'+';'+'LIN_VIA'+';'+'LIN_ART',Vararrayof([numz,viaje,Bases.Query1.fieldbyname('LIN_ART').asstring]),[]);

                      if (trobat) and (DgeneraC.PEDIDO.fieldbyname('LIN_CAN').asFloat<>0) then
                      begin              //Mira si es article de pes per sumar o no
                        if Dgeneral.ARTICULO.Locate('ART_COD',Dgenerac.PEDIDO.fieldbyname('LIN_ART').asstring, []) then
                          if Dgeneral.ARTICULO.fieldbyname('ART_PES').Asboolean then
                          begin
                          trobat:=False;     //SIGUE BUSCANDO
                               while (trobat=False) and  not (DgeneraC.PEDIDO.eof) and (DgeneraC.PEDIDO.fieldbyname('LIN_FEC').asstring=numz)
                                      and (DgeneraC.PEDIDO.fieldbyname('LIN_VIA').asstring=viaje) do
                               begin
                                 if (DgeneraC.PEDIDO.fieldbyname('LIN_CAN').asFloat=0) and
                                    (DgeneraC.PEDIDO.fieldbyname('LIN_ART').asstring=Bases.Query1.fieldbyname('LIN_ART').asstring) then
                                 trobat:=True
                                 else
                                 DgeneraC.PEDIDO.next;
                              end;
                          end
                          else
                          trobat:=True;
                      end;

                       if not trobat then
                       begin
                       num_lin:=1;
                                   //busca num_lin
                   if (DgeneraC.PEDIDO.locate('LIN_FEC'+';'+'LIN_VIA',vararrayof([numz,Viaje]),[])) then
                       while not (DgeneraC.PEDIDO.eof) and  (DgeneraC.PEDIDO.fieldbyname('LIN_FEC').asstring=numz)
                          and (DgeneraC.PEDIDO.fieldbyname('LIN_VIA').asstring=viaje) do
                       begin
                       num_lin:=DgeneraC.PEDIDO.fieldbyname('LIN_NUM').asinteger+1;
                       DgeneraC.PEDIDO.next;
                       end;

                       Dgenerac.PEDIDO.append;
                            for L:=0 to Bases.Query1.FieldCount-1 do
                            begin
                               if uppercase(Bases.Query1.fields[L].fieldname)='LIN_NUM' then
                               DgeneraC.PEDIDO.fieldbyname('LIN_NUM').asInteger:=num_lin
                               else
                               DgeneraC.PEDIDO.fieldbyname(Bases.Query1.fields[L].fieldname).asstring:=Bases.Query1.fields[L].asstring;
                            end;
                          DgeneraC.PEDIDO.fieldbyname('LIN_ENV').asstring:='';
                          DgeneraC.PEDIDO.post;
                       end
                       else
                       begin
                         DgeneraC.PEDIDO.Edit;
                         DgeneraC.PEDIDO.fieldbyname('LIN_SER').asFloat:=DgeneraC.PEDIDO.fieldbyname('LIN_SER').asFloat+Bases.Query1.fieldByname('LIN_SER').asfloat;
                         DgeneraC.PEDIDO.fieldbyname('LIN_CAN').asFloat:=Dgenerac.PEDIDO.fieldbyname('LIN_CAN').asFloat+Bases.Query1.fieldByname('LIN_SER').asfloat;
                             if DgeneraC.PEDIDO.fieldbyname('LIN_ENV').asstring<>'FW' then
                             DgeneraC.PEDIDO.fieldbyname('LIN_ENV').asstring:='';
                         DgeneraC.PEDIDO.post;
                       end;
                    end;
                           Bases.Query1.Next;
                        end;
                   end;

                     if Bases.Empresa.fieldbyname('EM_PRE').asboolean then
                     begin
                        if (clie<>'') and (dgeneral.CLIENTES.locate('CLI_COD',clie,[])) then
                        begin
                        CreaPrev(0);
                        CreaReal;
                        end;
                     end;
              end;


           15:  begin                   { TRASPAS albarà }
            TRASTICL.close;
            TRASTICL.TableName:=path+'T73TRASL.DB';
            TRASTICL.open;

            Bases.Query1.close;
            Bases.Query1.sql.clear;
            Bases.Query1.sql.add('SELECT * FROM '+ '"'+path+'T73TRAS.DB" ORDER BY TPV_DOC');
            Bases.Query1.Open;
               while not Bases.Query1.eof do
               begin
                  numz:=  Bases.Query1.fieldbyname('TPV_DOC').asstring;
                  Label40.Caption:=boto.caption+' '+numz+' '+Ms(197)+
                                ' '+Bases.Query1.fieldbyname('TPV_FEC').asstring;
                  repaint;

               if not DgeneraC.ALBARA.Locate('TPV_DOC',numz,[]) then
               begin
               DgeneraC.ALBARA.append;
                    for L:=0 to Bases.Query1.FieldCount-1 do
                    DgeneraC.ALBARA.fieldbyname(Bases.Query1.fields[L].fieldname).asstring:=Bases.Query1.fields[L].asstring;
               DgeneraC.ALBARA.post;
                                 { LINEAS ALBARA }
               if not Dgenerac.ALBARAL.Locate('TPV_DOC',numz,[]) then
               begin
                 TRASTICL.Locate('TPV_DOC',numz,[]);
                 while not (TRASTICL.eof) and (TRASTICL.fieldbyname('TPV_DOC').asstring=numz) do
                 begin
                 dGeneraC.ALBARAL.Append;
                           for L:=0 to TRASTICL.FieldCount-1 do
                           begin
                           DgeneraC.ALBARAL.fieldbyname(TRASTICL.fields[L].fieldname).asstring:=TRASTICL.fields[L].asstring;
                            if uppercase(TRASTICL.fields[L].fieldname)='TPV_CLI' then
                            if TRASTICL.fields[L].asstring='' then
                            DgeneraC.ALBARAL.fieldbyname('TPV_CLI').asstring:='0';
                            end;
                              if blats then       //PROGRAMA DE BLATS
                              try
                              dmTras.T11ART.locate('ART_COD',dGeneraC.ALBARAL.fieldbyname('TPV_ART').asstring,[]);
                              DgeneraC.ALBARAL.fieldbyname('TPV_ART').Asstring:= dmTras.T11ART.fieldbyname('ART_BL').Asstring;
                                  dgeneral.ARTICULO.locate('ART_COD',dGeneraC.ALBARAL.fieldbyname('TPV_ART').asstring,[]);
                              DgeneraC.ALBARAL.fieldbyname('TPV_DES').Asstring:=dgeneral.ARTICULO.fieldbyname('ART_DES').asstring;
                              except
                              end;
                  dGeneraC.ALBARAL.Post;
                 TRASTICL.Next;
                 end;
               end;
            end;
                 Bases.Query1.Next;
               end;
                     if Bases.Empresa.fieldbyname('EM_DEV').asboolean then
                       if (clie<>'') and (dgeneral.CLIENTES.locate('CLI_COD',clie,[])) then
                       CreaDev;
                     if Bases.Empresa.fieldbyname('EM_COM').asboolean then
                      CreaAlbCompra;
            end;    {15}

        end;  {case}
      end;{for}
  end;

finally
  if copy(label2.Caption,1,1)<>'A' then
  deletefile(Label2.caption);

      CierraData(DGeneraC);
      CierraData(DmTras);
      CierraData(DmAlbaran);
      CierraData( DMCompras);
      CierraData(Dgeneral);   { Cierra los Archivos }

      any_act:=any_ant;
      emp_act:=emp_ant;
      path_treball:=unitat+'\FACWIN\'+emp_act+'\'+any_act;
  Bases.CanviAlias(path_treball);

    Bases.GSERIE.open;        //no tocar
    Bases.TIVA.open;          //no tocar
    Bases.INTERNET.Open;
  AbreData( TDGeneral,DGeneral);
end;

  if panel1.Visible then
  Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconInformation)
end;
     PostMessage(Self.Handle, WM_CLOSE, 0, 0);
end;


procedure TFrmRecibe1.Archiver1Error(Sender: TObject; E: Exception;
  const FileEntry: TFileEntry; var ErrorAction: TErrorAction);
begin
MensajesDeError( e );
hay_error:=True;
end;


procedure TFrmRecibe1.FormKeyPress(Sender: TObject; var Key: Char);
begin
 if (key = #13) then
 perform(wm_nextdlgctl,0, 0);
 if (key = #27) then
 close;
end;



procedure TFrmRecibe1.CreaAlbVenta;
var
art_alb:string;
begin
Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT TPV_ART,SUM(TPV_CAN) AS TPV_CAN FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21LIN.db"');
Bases.Query3.sql.add('WHERE (TPV_FEC= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
Bases.Query3.SQL.Add('GROUP BY TPV_ART Order by TPV_ART');
Bases.Query3.Open;
 BuscaCli;
         num_lin:=1;
         MaxIvas.clear;
 Label40.Caption:=Ms(125)+' '+clie;
 Repaint;
  fecha:=Editdate2.text;

  if (Bases.Query3.RecordCount=1) then
  begin
  Missatge(Ms(229),Ms(105), Application, mb_ok+mb_iconHand);
  Exit;
  end;
     NuevoAlb(Ms(125)+' TPV '+dgeneraC.TpvTic.FieldByName('tpv_cli').asstring);

    while not (Bases.Query3.eof) do
    begin
    art_alb:=Bases.Query3.FieldByName('TPV_ART').Asstring;  //Crea les línees de l'albarà
    can_alb:=Bases.Query3.FieldByName('TPV_CAN').Asfloat;

    if (art_Alb<>'') and (Dgeneral.ARTICULO.locate('art_cod',art_alb,[])) and (Dgeneral.ARTICULO.FieldByName('ART_FAB').asboolean) then
    GrabaLin(art_alb,'','',1);

       Bases.Query3.next;
    end;
                // Graba el total de l'albarà
    if Dmalbaran.ALBCAB.locate('ALB_CLAVE',serie+num_alb,[]) then
    GrabarCabecera(Dmalbaran.ALBCAB);
end;



procedure TFrmRecibe1.CreaAlbClient(numz:string);
var
art_alb,tic:string;
begin                 //Es client de facturació i crea un albarà per cada tiquet
dGeneraC.TpvTic.Locate('TPV_Z',numz,[]);

while not (dGeneraC.TpvTic.eof) and (dGeneraC.TpvTic.fieldbyname('TPV_Z').asstring=numz) do
begin
Label40.Caption:='Crea Tiquet '+numz+' Doc. '+dGeneraC.TpvTic.fieldbyname('TPV_DOC').asstring;
Repaint;

if (dgeneraC.TpvTic.FieldByName('tpv_cli').asstring<>'') and (dgeneraC.TpvTic.FieldByName('tpv_tra').asstring='')
   and (dgeneraC.TpvTic.FieldByName('tpv_win').asstring='')
   and (dGeneral.CLITPV.locate('CLI_TIE'+';'+'CLI_COD',vararrayof([term1,dgeneraC.TpvTic.FieldByName('tpv_cli').asstring]),[]))
   and (dGeneral.CLITPV.FieldByName('CLI_BAN').asstring<>'')
    and (dGeneral.CLITPV.FieldByName('CLI_BAN').asstring<>'0')  then
 begin
 tic:=dgeneraC.TpvTic.FieldByName('tpv_doc').asstring;
 serie:=dGeneral.CLITPV.fieldbyname('CLI_SER').asstring;
        //Genera l'albarà
 clie:=Dgeneral.CLITPV.Fieldbyname('CLI_BAN').asString;
 BuscaCli;
                 num_lin:=1;
                 MaxIvas.clear;

        Label40.Caption:=Ms(125)+' '+clie+' '+Ms(197)+' '+fecha;
        Repaint;

        fecha:= dGeneraC.TpvTic.fieldbyname('TPV_FEC').asstring;
            NuevoAlb(Ms(125)+' TPV '+dgeneraC.TpvTic.FieldByName('tpv_cli').asstring);
                                         // LINEAS Tiquets
        dGeneraC.TpvTicl.Locate('TPV_Z'+';'+'TPV_DOC',vararrayof([numz,tic]),[]);

            while not (dGeneraC.TpvTicl.eof) and (dGeneraC.TpvTicl.fieldbyname('TPV_Z').asstring=numz)
                 and (dGeneraC.TpvTicl.fieldbyname('TPV_DOC').asstring=tic) do
            begin
            art_alb:=dGeneraC.TpvTicl.FieldByName('TPV_ART').Asstring;  //Crea les línees de l'albarà
            can_alb:=dGeneraC.TpvTicl.FieldByName('TPV_CAN').Asfloat;

            GrabaLin(art_alb,'','',3);
            dGeneraC.TpvTicl.next;
            end;
// Graba el total de l'albarà
              if Dmalbaran.ALBCAB.locate('ALB_CLAVE',serie+num_alb,[]) then
              GrabarCabecera(Dmalbaran.ALBCAB);

dGeneraC.TpvTic.Locate('TPV_Z'+';'+'TPV_DOC',vararrayof([numz,tic]),[]);
dGeneraC.TpvTic.edit;
dGeneraC.TpvTic.fieldbyname('TPV_WIN').AsString:=serie+num_alb;
dGeneraC.TpvTic.post;
end;                               //trobat
     dGeneraC.TpvTic.next;
end;
end;


procedure TFrmRecibe1.BuscaCli;
begin
viaje:='1'; //no tocar
         if (serie='') or not (Bases.GSERIE.locate('G_COD',serie,[])) then
         begin
         Bases.GSERIE.first;
         serie:=Bases.GSERIE.fieldbyname('G_COD').asstring;
         end;
conIva:= Bases.GSERIE.fieldbyname('G_Iva').asBoolean;

Dgeneral.CLIENTES.locate('CLI_COD',clie,[]);

inccli := Dgeneral.CLIENTES.FieldByName('CLI_INC').asBoolean;
dto_cli:= Dgeneral.CLIENTES.FieldByName('CLI_DTO').asfloat;
cli_req:= Dgeneral.CLIENTES.FieldByName('CLI_REQ').asBoolean;
cli_tar:= Dgeneral.CLIENTES.FieldByName('CLI_tar').asstring;
cli_esp:= dGeneral.CLIENTES.FieldByName('CLI_ESP').asstring;
blan:= Dgeneral.CLIENTES.FieldByName('cli_Blan').AsString;
hay_dtog :=Dgeneral.CLIENTES.FieldByName('CLI_DTOG').asBoolean;
hay_dtot :=Dgeneral.CLIENTES.FieldByName('CLI_DTOT').asBoolean;
end;



procedure TFrmRecibe1.GrabarCabecera(Taula:TTable);
var
iva1,iva2,iva3,total,total_bru1,total_bru2,total_bru3,totalB1,totalB2,totalB3:real;
des,total_iva1,total_iva2,total_iva3,total_req1,total_req2,total_req3,req1,req2,req3:real;
I:Integer;
begin
  des:=0;
  totalB1:=0;
  totalB2:=0;
  totalB3:=0;
  total_iva1:=0;
  total_iva2:=0;
  total_iva3:=0;
  total_req1:=0;
  total_req2:=0;
  total_req3:=0;
  iva1:=0;
  iva2:=0;
  iva3:=0;
  req1:=0;
  req2:=0;
  req3:=0;

Taula.Edit;
Taula.FieldByName('ALB_BRU1').AsString:=FloatToStrF(suma_bru1,ffFixed, 11,2);
Taula.FieldByName('ALB_BRU2').AsString:=FloatToStrF(suma_bru2,ffFixed, 11,2);
Taula.FieldByName('ALB_BRU3').AsString:=FloatToStrF(suma_bru3,ffFixed, 11,2);

        if (inccli) then
        begin
	     for I:=0 to MaxIvas.Count-1 do
	     begin
		 case I of
   		 0: totalB1 := ((suma_bru1 / (100 + strtofloat(MaxIvas.strings[I]))*100));
		 1: totalB2 := ((suma_bru2 / (100 + strtofloat(MaxIvas.strings[I]))*100));
                 2: totalB3 := ((suma_bru3 / (100 + strtofloat(MaxIvas.strings[I]))*100));
                 end;
             end;
            totalB1 :=strtoFloat(FormatNum(7,Floattostr(totalB1),2,12));
            totalB2 :=strtoFloat(FormatNum(7,Floattostr(totalB2),2,12));
            totalB3 :=strtoFloat(FormatNum(7,Floattostr(totalB3),2,12));
        end
        else
        begin
        totalB1 := suma_bru1;
        totalB2 := suma_bru2;
        totalB3 := suma_bru3;
        end;

        if dto_cli<>0 then
        begin
        total_bru1 := suma_bru1 - ( suma_bru1 * ( dto_cli / 100));
        total_bru2 := suma_bru2 - ( suma_bru2 * ( dto_cli / 100));
        total_bru3 := suma_bru3 - ( suma_bru3 * ( dto_cli / 100));
        total_bru1 :=strtoFloat(FormatNum(7,Floattostr(total_bru1),2,15));
        total_bru2 :=strtoFloat(FormatNum(7,Floattostr(total_bru2),2,15));
        total_bru3 :=strtoFloat(FormatNum(7,Floattostr(total_bru3),2,15));
           des := ((totalB1 + totalB2 + totalB3 ) * dto_cli) / 100;
           des := strtoFloat(FormatNum(7,Floattostr(des),2,15));
        end
        else
        begin
        total_bru1 := suma_bru1;
        total_bru2 := suma_bru2;
        total_bru3 := suma_bru3;
        end;

        if (inccli) then
        begin
      	    if MaxIvas.Count>=1 then
      	    total_bru1 := ((total_bru1 / (100 + strtofloat(MaxIvas.strings[0]) )*100));
      	    if MaxIvas.Count>1 then
            total_bru2 := ((total_bru2 / (100 + strtofloat(MaxIvas.strings[1]) )*100));
	    if MaxIvas.Count>2 then
	    total_bru3 := ((total_bru3 / (100 + strtofloat(MaxIvas.strings[2]) )*100));

        total_bru1 :=strtoFloat(FormatNum(7,Floattostr(total_bru1),2,15));
        total_bru2 :=strtoFloat(FormatNum(7,Floattostr(total_bru2),2,15));
        total_bru3 :=strtoFloat(FormatNum(7,Floattostr(total_bru3),2,15));
        end;

          { Calcul del dto /Ives  }
       if MaxIvas.Count>=1 then
       begin
       iva1:= strtoFloat(MaxIvas.strings[0]);
       total_iva1 := (total_bru1 * (iva1 /100));
          if cli_req then
          begin
	    Bases.TIVA.Locate('TPCI',MaxIvas.strings[0],[]);
          req1:= Bases.TIVA.fieldByName('TPCR').asfloat;
          total_req1 := total_bru1 * (req1/100);
          end;
       end;

       if MaxIvas.Count>1 then
       begin
       iva2:= strtoFloat(MaxIvas.strings[1]);
       total_iva2:= (total_bru2 * (iva2 /100));
          if cli_req then
          begin
	    Bases.TIVA.Locate('TPCI',MaxIvas.strings[1],[]);
          req2:= Bases.TIVA.fieldByName('TPCR').asfloat;
          total_req2 := total_bru2 * (req2/100);
          end;
     end;

       if MaxIvas.Count>2 then
       begin
       iva3:=strtoFloat(MaxIvas.strings[2]);
       total_iva3 := (total_bru3 * (iva3 /100));
          if cli_req then
          begin
	    Bases.TIVA.Locate('TPCI',MaxIvas.strings[2],[]);
          req3:= Bases.TIVA.fieldByName('TPCR').asfloat;
          total_req3 := total_bru3 * (req3/100);
          end;
       end;

     Taula.FieldByName('ALB_BIM1').AsString := FormatNum(7,Floattostr(total_bru1),2,15);
     Taula.FieldByName('ALB_BIM2').AsString := FormatNum(7,Floattostr(total_bru2),2,15);
     Taula.FieldByName('ALB_BIM3').AsString := FormatNum(7,Floattostr(total_bru3),2,15);
     Taula.FieldByName('ALB_IVA1').AsString := FormatNum(7,Floattostr(total_iva1),2,15);
     Taula.FieldByName('ALB_IVA2').AsString := FormatNum(7,Floattostr(total_iva2),2,15);
     Taula.FieldByName('ALB_IVA3').AsString := FormatNum(7,Floattostr(total_iva3),2,15);
     Taula.FieldByName('ALB_TIVA1').AsFloat:= iva1;
     Taula.FieldByName('ALB_TIVA2').AsFloat := iva2;
     Taula.FieldByName('ALB_TIVA3').AsFloat := iva3;
     Taula.FieldByName('ALB_DES').Asfloat := des;
     Taula.FieldByName('ALB_REQ1').AsString := FormatNum(7,Floattostr(total_req1),2,15);
     Taula.FieldByName('ALB_REQ2').AsString := FormatNum(7,Floattostr(total_req2),2,15);
     Taula.FieldByName('ALB_REQ3').AsString := FormatNum(7,Floattostr(total_req3),2,15);
     Taula.FieldByName('ALB_TREQ1').Asfloat := req1;
     Taula.FieldByName('ALB_TREQ2').Asfloat := req2;
     Taula.FieldByName('ALB_TREQ3').AsFloat := req3;

total:= Taula.FieldByName('ALB_BIM1').Asfloat+Taula.FieldByName('ALB_BIM2').Asfloat+
        Taula.FieldByName('ALB_BIM3').AsFloat+Taula.FieldByName('ALB_IVA1').AsFloat+
        Taula.FieldByName('ALB_IVA2').AsFloat+Taula.FieldByName('ALB_IVA3').AsFloat+
        Taula.FieldByName('ALB_REQ1').AsFloat+Taula.FieldByName('ALB_REQ2').AsFloat+
        Taula.FieldByName('ALB_REQ3').AsFloat;

Taula.FieldByName('ALB_PTS').AsString:= FormatNum(7, Floattostr(total),2,15);
Taula.Post;
end;



procedure TFrmRecibe1.GrabaLin(art_alb,Tenc,modi:string;tipo:Integer);
var
calcul:real;
num_ncar:Integer;
encPreu:boolean;
begin
encPreu:=False;

 if art_alb='' then
 Exit;
        if modi='S' then                {cas devolucions}
        Dmalbaran.ALBLIN.edit
        else
        begin
        Dmalbaran.ALBLIN.append;
        Dmalbaran.ALBLIN.FieldByName('LIN_DOC').AsString:= num_alb;
        Dmalbaran.ALBLIN.FieldByName('LIN_SERIE').AsString := serie;
        Dmalbaran.ALBLIN.FieldByName('LIN_CLAVE').AsString := serie+num_alb;
        Dmalbaran.ALBLIN.FieldByName('LIN_VIA').AsString := Dmalbaran.ALBCAB.FieldByName('ALB_VIA').asstring;
        Dmalbaran.ALBLIN.FieldByName('LIN_FEC').AsString := fecha;
        Dmalbaran.ALBLIN.FieldByName('LIN_CLI').AsString := clie;
        Dmalbaran.ALBLIN.FieldByName('LIN_NUM').AsInteger := num_lin;
        Dmalbaran.ALBLIN.FieldByName('LIN_TEX').AsString :=blan;
        end;

        Dmalbaran.ALBLIN.FieldByName('LIN_ART').AsString := art_alb;

             DGeneral.ARTICULO.locate('ART_COD',art_alb,[]);
        Dmalbaran.ALBLIN.FieldByName('LIN_DES').AsString :=Dgeneral.ARTICULO.Fieldbyname('ART_DES').asstring;

         if tipo=2 then         { Devolucions }
         begin
         Dmalbaran.ALBLIN.FieldByName('LIN_DEV').Asfloat:=can_alb;
         Dmalbaran.ALBLIN.FieldByName('LIN_DEV1').Asfloat:=can_alb;
         end
         else
         begin
         Dmalbaran.ALBLIN.FieldByName('LIN_CAN').Asfloat:=can_alb;
         Dmalbaran.ALBLIN.FieldByName('LIN_CAN1').Asfloat:=can_alb;
         end;
                     // Alb. Clients Facturació
       if (tipo=3) and  not (dGeneral.CLITPV.Fieldbyname('CLI_PVP').asboolean) then
       Dmalbaran.ALBLIN.FieldByName('LIN_PRE').AsString :=DgeneraC.Tpvticl.Fieldbyname('TPV_PRE').asstring
       else
       begin
          if (cli_esp<>'') then     //Especial
          encPreu:=DGeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([art_alb,cli_esp]),[]);

          if not encPreu then      //Normal
          Dgeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([art_alb,cli_tar]),[]);

         if not (inccli) then
         Dmalbaran.ALBLIN.FieldByName('LIN_PRE').AsString := Dgeneral.ARTpreu.Fieldbyname('PV'+BuscaTarAct(fecha)+'S').asstring
         else
         Dmalbaran.ALBLIN.FieldByName('LIN_PRE').AsString := Dgeneral.ARTPREU.Fieldbyname('PV'+BuscaTarAct(fecha)).asstring;
       end;

       Dmalbaran.ALBLIN.FieldByName('LIN_DTO').AsString :='0';

       if hay_dtot then       //Controla el Dto per linea i per Grup 12/12/05
       Dmalbaran.ALBLIN.FieldByName('LIN_DTO').Asstring:=DGeneral.ARTPREU.FieldByname('DTO1').asstring;

       if (hay_dtog) and ( Dgeneral.CliGru.locate('G_Gru'+';'+'G_Cli',vararrayof([ Dgeneral.ARTICULO.FieldByName('art_gru').asstring,clie]),[]))
               		and ( Dgeneral.Cligru.FieldByname('G_dto').Asstring<>'') then
       Dmalbaran.ALBLIN.FieldByName('LIN_DTO').Asfloat:=Dmalbaran.ALBLIN.FieldByName('LIN_DTO').Asfloat+ Dgeneral.Cligru.FieldByname('G_dto').Asfloat;


       Dmalbaran.ALBLIN.FieldByName('LIN_IVA').AsString :='0';

        if (conIva) and (Bases.TIVA.Locate('G_COD', Dgeneral.ARTICULO.Fieldbyname('ART_IVA').asstring,[])) then
        Dmalbaran.ALBLIN.FieldByName('LIN_IVA').AsString :=Bases.TIVA.FieldByName('tpci').asstring;

               try
               calcul :=(Dmalbaran.ALBLIN.FieldByName('LIN_PRE').AsFloat)*((Dmalbaran.ALBLIN.FieldByName('LIN_CAN').Asfloat-Dmalbaran.ALBLIN.FieldByName('LIN_DEV').Asfloat));
                 if (Dmalbaran.ALBLIN.FieldByName('LIN_DTO').AsString<>'0') and (Dmalbaran.ALBLIN.FieldByName('LIN_DTO').AsString<>'') then
                 calcul := calcul - (calcul * ((strtofloat(Dmalbaran.ALBLIN.FieldByName('LIN_DTO').AsString) / 100)));

               Dmalbaran.ALBLIN.FieldByName('LIN_IMP').AsString:= FormatNum(7,Floattostr(calcul),2,12);
               Dmalbaran.ALBLIN.FieldByName('LIN_IMP1').AsString:= FormatNum(7,Floattostr(calcul),2,12);
               except
               end;

       if modi<>'S' then
       begin
        Dmalbaran.ALBLIN.Fieldbyname('LIN_RUT').Asstring:=Dmalbaran.ALBCAB.FieldByName('ALB_RUTA').AsString;
        Dmalbaran.ALBLIN.Fieldbyname('LIN_ABO').Asstring:=fecha;
        Dmalbaran.ALBLIN.Fieldbyname('LIN_VEH').Asstring:=Dmalbaran.ALBCAB.FieldByName('ALB_VEH').AsString;
        Dmalbaran.ALBLIN.FieldByName('LIN_ARTP').AsString := Dgeneral.ARTICULO.fieldbyname('art_codp').asstring;
        Dmalbaran.ALBLIN.FieldByName('LIN_ST').AsBoolean:=True;
        Dmalbaran.ALBLIN.Fieldbyname('lin_ALM').Asstring:= Dgeneral.ARTICULO.Fieldbyname('ART_ALM').Asstring;
        Dmalbaran.ALBLIN.Fieldbyname('LIN_GRU1').Asstring:= Dgeneral.ARTICULO.Fieldbyname('ART_PROD').Asstring;
        Dmalbaran.ALBLIN.Fieldbyname('LIN_ENV').Asstring:= Dgeneral.ARTICULO.Fieldbyname('ART_ENV').Asstring;
        Dmalbaran.ALBLIN.Fieldbyname('LIN_FAB').Asstring:= Dgeneral.ARTICULO.Fieldbyname('ART_FAB').Asstring;

        if (tipo=3) or (tipo=5) then    // Alb. Clients Facturació  son cargo (no suma a prod.)
        Dmalbaran.ALBLIN.Fieldbyname('LIN_CAR').ASstring:='S'
        else
        Dmalbaran.ALBLIN.Fieldbyname('LIN_CAR').ASstring:= Dgeneral.ARTICULO.Fieldbyname('ART_CAR').Asstring;
       end;
             Dmalbaran.ALBLIN.Fieldbyname('LIN_ENC').Asstring:=Tenc;

         if Tenc='S' then      { Descripció encarrec amb text }
           if (bases.Query3.fieldbyname('TPV_DES1').asstring<>'') or (bases.Query3.fieldbyname('TPV_DES2').asstring<>'')
               or (bases.Query3.fieldbyname('TPV_DES3').asstring<>'') or (bases.Query3.fieldbyname('TPV_DES4').asstring<>'') then
           begin
           num_ncar:=1;      { Busca l'ultim nº d'encarrec amb text }
             Dmalbaran.cargos.locate('LIN_CLAVE',serie+num_alb,[]);
                while not (Dmalbaran.cargos.eof) and (Dmalbaran.cargos.fieldbyname('LIN_CLAVE').asstring=serie+num_alb) do
                begin
                num_ncar:=Dmalbaran.cargos.fieldbyname('LIN_NUM').asInteger;
                Dmalbaran.cargos.Next;
                end;
             INC(num_ncar);
           Dmalbaran.Cargos.append;
           Dmalbaran.Cargos.FieldByName('LIN_DOC').AsString := num_alb;
           Dmalbaran.Cargos.FieldByName('LIN_SERIE').AsString := serie;
           Dmalbaran.Cargos.FieldByName('LIN_CLAVE').AsString :=serie+num_alb;
           Dmalbaran.Cargos.FieldByName('LIN_NUM').AsInteger := num_ncar;
           Dmalbaran.Cargos.FieldByName('LIN_ART').AsString := art_alb;
           Dmalbaran.Cargos.FieldByName('LIN_DES').AsString :=Dmalbaran.ALBLIN.FieldByName('LIN_DES').AsString;
           Dmalbaran.Cargos.FieldByName('LIN_CAN').AsFloat := can_alb;
           Dmalbaran.Cargos.FieldByName('LIN_TIT').AsString :='HORA ENTREGA :'+bases.Query3.fieldbyname('TPV_HOR').asstring;
           Dmalbaran.Cargos.FieldByName('LIN_DES1').AsString :=bases.Query3.fieldbyname('TPV_DES1').asstring+' '+bases.Query3.fieldbyname('TPV_DES2').asstring;
           Dmalbaran.Cargos.FieldByName('LIN_DES2').AsString :=bases.Query3.fieldbyname('TPV_DES3').asstring+' '+bases.Query3.fieldbyname('TPV_DES4').asstring;
           Dmalbaran.Cargos.FieldByName('LIN_DES3').AsString :=bases.Query3.fieldbyname('TPV_DES5').asstring;
           Dmalbaran.Cargos.FieldByName('LIN_FEC').AsString :=fecha;
           Dmalbaran.Cargos.FieldByName('LIN_CLI').AsString :=clie;
           Dmalbaran.Cargos.Post;
               Dmalbaran.ALBLIN.Fieldbyname('LIN_NUMC').AsInteger:= num_ncar;
           end;
        Dmalbaran.ALBLIN.post;
              if tipo<>2 then
              CalcularTotal(Dmalbaran.ALBLIN);
  INC(num_lin);
end;



procedure TFrmRecibe1.NuevoAlb(ref:string);
begin
Bases.gserie.edit;
Bases.gserie.fieldbyname('G_ALB').asfloat:=Bases.gserie.fieldbyname('G_ALB').asfloat+1;
Bases.gserie.post;
num_alb:=Bases.gserie.fieldbyname('G_ALB').asstring;

        Dmalbaran.ALBCAB.append;
        Dmalbaran.ALBCAB.fieldbyname('ALB_REF').asstring:= ref;
        Dmalbaran.ALBCAB.fieldbyname('ALB_CLAVE').asstring:=serie+num_alb;
        Dmalbaran.ALBCAB.FieldByName('alb_SERIE').asstring:=serie;
        Dmalbaran.ALBCAB.fieldbyname('ALB_FEC').asstring:=fecha;
        Dmalbaran.ALBCAB.fieldbyname('ALB_CLI').asstring:=clie;
        Dmalbaran.ALBCAB.fieldbyname('ALB_NUM').asstring:=num_alb;
        Dmalbaran.ALBCAB.fieldbyname('ALB_VIA').asstring:=viaje;
        Dmalbaran.ALBCAB.FieldByName('ALB_TIP').AsBoolean := inccli;
        Dmalbaran.ALBCAB.Fieldbyname('ALB_RUTA').Asstring:= Dgeneral.CLIENTES.FieldByName('CLI_RUT').AsString;
        Dmalbaran.ALBCAB.Fieldbyname('ALB_ABO').Asstring:=fecha;
        Dmalbaran.ALBCAB.Fieldbyname('ALB_VEH').Asstring:=Dgeneral.CLIENTES.FieldByName('CLI_VEH').AsString;
        Dmalbaran.ALBCAB.Fieldbyname('ALB_DTO').Asfloat:=dto_cli;
        Dmalbaran.ALBCAB.FieldByName('ALB_BLAN').AsString := blan;
        Dmalbaran.ALBCAB.post;
        Dmalbaran.ALBCAB.refresh;
end;


procedure TFrmRecibe1.CalcularTotal(Taula:TTable);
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



procedure TFrmRecibe1.BtnTeclaClick(Sender: TObject);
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



procedure TFrmRecibe1.DBGrid1DblClick(Sender: TObject);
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



procedure TFrmRecibe1.BtnOk1Click(Sender: TObject);
var
hay_dato:boolean;
begin
if tipoF=2 then
if not (CheckAlb.Checked) and  not (CheckDev.Checked) and not (CheckFac.Checked)
  and  not (CheckC.Checked) and  not (CheckR.Checked) and  not (CheckRep.Checked) then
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
       Missatge(Ms(128)+Ms(78)+' Seleccionada',Ms(105),Application, mb_ok+mb_iconstop);
       Exit;
       end;

if tipoF=3 then
begin
Cajas;
close;
Exit;
end;
       AbreData( TDMcompras,DMCompras);
       AbreData( TDMalbaran,DMAlbaran);

       dgeneral.TIENDA.First;
   while not (dgeneral.TIENDA.eof) do   {hay sel}
   begin
         if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI') then
         begin
         emp1:= dgeneral.TIENDA.fieldbyname('EM_cod').asString;
         clie:=Dgeneral.TIENDA.fieldbyname('EM_CLI').asstring;
         serie:=Dgeneral.TIENDA.fieldbyname('EM_SER').asstring;

          if (CheckAlb.Checked) or (CheckDev.Checked) then
            if (clie='') or not (dgeneral.CLIENTES.locate('CLI_COD',clie,[])) then
            begin
            Missatge(Ms(78)+' '+emp1+' Serie/'+Ms(125)+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
            Exit;
            end;

         CreaPathTienda(emp1);        //no tocar

         if CheckAlb.Checked then
         CreaPrev(0);

         if CheckDev.Checked then
         CreaDev;

         if CheckR.Checked then
         CreaReal;

         if CheckC.Checked then     //Crea Albarans de compra
         begin
         serie:=Dgeneral.TIENDA.fieldbyname('EM_SERC').asstring;
            CreaAlbcompra;
         end;

         if CheckRep.Checked then   //generar albarans de venda
         CreaAlbVenta;


         if CheckFac.Checked then    //Crea Albarans per facturar dels tiquets
         begin
         term1:=emp1;
         Bases.Query3.close;
         Bases.Query3.sql.clear;
         Bases.Query3.sql.add('SELECT NUM_Z FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T24CIE.db"');
         Bases.Query3.sql.add('WHERE (NUM_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
         Bases.Query3.sql.add('AND (NUM_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
         Bases.Query3.SQL.Add('Order by NUM_Z');
         Bases.Query3.open;
               while not (Bases.Query3.eof) do
               begin
               CreaAlbClient(Bases.Query3.fieldbyname('NUM_Z').asstring);
               Bases.Query3.next;
               end;
         end;

       CierraData(DGeneraC);
       end;
                           //Sel
dgeneral.TIENDA.next;
end;

          CierraData(DmCompras);
          CierraData(DmAlbaran);

Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconHand);
end;



procedure TFrmRecibe1.Cajas;
Var
cta,gcaj,numz,totIva,fecha,TipIva:String;
BaseImp,totCai,totCai1,base:real;
trobat:boolean;
begin
     dgeneral.TIENDA.First;
while not (dgeneral.TIENDA.eof) do   {hay sel}
begin
emp1:= dgeneral.TIENDA.fieldbyname('EM_COD').asString;  //No tocar

if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI') then
begin

   if (dgeneral.TIENDA.fieldbyname('EM_EMP').asstring<>'')
     and (dgeneral.TIENDA.fieldbyname('EM_EMP').asstring<>'0') then
       if not fileexists(unitat+'\FACWIN\'+dgeneral.TIENDA.fieldbyname('EM_EMP').asstring+'\'+any_act+'\DIARIO.DB') then
       begin
       Missatge('EMPRESA '+dgeneral.TIENDA.fieldbyname('EM_EMP').asstring+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
       Exit;
       end;

        if length(dgeneral.TIENDA.fieldbyname('EM_CTA').asString)<9 then
        begin
        Missatge('Error '+Ms(380)+' '+Ms(78), Ms(105), Application, mb_ok+mb_iconHand);
        Exit;
        end;

Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT SUM(TPV_IMP) AS TPV_IMP,TPV_Z,TPV_TEN,TPV_CLI,TPV_TRA,TPV_FEC,TPV_GCAI');
Bases.Query3.sql.add('FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21LIN.db"');
Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
Bases.Query3.sql.add('AND TPV_CAN<>0');      // QUANTITAT = 0 SON ELS A ACUENTA
Bases.Query3.sql.add('GROUP BY TPV_Z,TPV_TEN,TPV_CLI,TPV_TRA,TPV_FEC,TPV_GCAI');
Bases.Query3.SQL.Add('Order by TPV_Z,TPV_TEN,TPV_GCAI');
Bases.Query3.Open;

     if (Bases.Query3.recordcount=1) and (Bases.Query3.fieldbyname('TPV_Z').asstring='') then
     begin
     Missatge(Ms(229)+' '+Ms(78)+ ' '+emp1,Ms(105),Application, mb_ok+mb_iconstop);
     Exit;
     end;

   Bases.TPVTEMP.close;
   Bases.TPVTEMP.EmptyTable;
   Bases.TPVTEMP.Open;

        while not (Bases.Query3.eof) do
        begin
         numZ:=Bases.Query3.fieldbyname('TPV_Z').asstring;
         cta:='';
         totCai:=0;
         totCai1:=0;
         Label6.Caption:= Ms(78)+' '+emp1 +' '+Ms(197)+' '+ fecha;
         Repaint;
           while not (Bases.Query3.eof) and (Bases.Query3.fieldbyname('TPV_Z').asstring=numz) do
           begin
           trobat:=False;   //No pasa els tiquets dels clients que son facturació Facwin
           if (Bases.Query3.Fieldbyname('TPV_CLI').asString<>'') and (Bases.Query3.Fieldbyname('TPV_TRA').asString='') then
               if (dGeneral.CLITPV.locate('CLI_TIE'+';'+'CLI_COD',vararrayof([emp1,Bases.Query3.Fieldbyname('TPV_CLI').asString]),[]))
                  and (dGeneral.CLITPV.fieldbyname('CLI_BAN').asstring<>'')
                  and (dGeneral.CLITPV.fieldbyname('CLI_BAN').asstring<>'0') then
               trobat:=True;

              if not trobat then
              begin
              base:=Bases.Query3.fieldbyname('TPV_IMP').asfloat;
              fecha:=Bases.Query3.fieldbyname('TPV_FEC').asstring;
              gcaj:=Bases.Query3.FieldByName('TPV_GCAI').asstring;

              if gcaj='' then    //silvia
              begin
              Missatge(mS(316)+' '+Ms(156)+' - Revisar '+mS(316),Ms(105),Application, mb_ok+mb_iconStop);
              exit;
              end;

              if Dgeneral.SUBCEN.Locate('G_TIE'+';'+'G_COD',Vararrayof([emp1,gcaj]),[]) then
              cta:=Dgeneral.SUBCEN.FieldByName('G_CV').asstring;

              if Bases.TPVTEMP.Locate('TPV_Z'+';'+'TPV_TAR',Vararrayof([numz,cta]),[]) then
              Bases.TPVTEMP.edit
              else
              begin
              Bases.TPVTEMP.append;
              Bases.TPVTEMP.fieldbyname('TPV_Z').asstring:=numz;
              Bases.TPVTEMP.fieldbyname('TPV_FEC').asstring:=fecha;
              Bases.TPVTEMP.fieldbyname('TPV_CAN').asstring:=gcaj;
              Bases.TPVTEMP.fieldbyname('TPV_TAR').asstring:= cta;
              Bases.TPVTEMP.fieldbyname('TPV_DOC').asstring:=emp1;
              Bases.TPVTEMP.fieldbyname('TPV_SER').asstring:=dgeneral.tienda.fieldbyname('EM_CTA').asstring;
              Bases.TPVTEMP.fieldbyname('TPV_TEN').asstring:='H';
              Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat:=0;
              end;

              if Bases.Query3.fieldbyname('TPV_TEN').asstring='A' then
              begin
              Dgeneral.GCAJA.locate('G_COD',gcaj,[]);

              if Dgeneral.GCAJA.fieldbyname('G_IVA').asString<>'' then
              Bases.TIVA.Locate('G_COD',Dgeneral.GCAJA.fieldbyname('G_IVA').asString,[])
              else
              Bases.TIVA.first;
              tipIva:= Bases.TIVA.FieldByName('tpci').asstring;

                 if (tipIva<>'') and (tipIva<>'0') then    { Treu l'iva }
                 begin
                 base:=Base/(100+strtofloat(tipIva))*100;
                 base:= strtofloat( FloattostrF(base,ffFixed,12, 2));
                 end;
                     baseImp:=Base;

              Bases.TPVTEMP.fieldbyname('TPV_PRE').asstring:='0';
              Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat:= Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat+base;
              Bases.TPVTEMP.fieldbyname('TPV_IMP').asString:=FloattostrF(Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat,ffFixed,12,2);
              Bases.TPVTEMP.Post;

               totCai:= totCai+ base;
                               { GRABA LINEA IVA }
              if Bases.TPVTEMP.Locate('TPV_Z'+';'+'TPV_TAR',Vararrayof([numz,Bases.TIVA.FieldByName('G_CV').asstring]),[]) then
              Bases.TPVTEMP.edit
              else
              begin
              Bases.TPVTEMP.append;
              Bases.TPVTEMP.fieldbyname('TPV_Z').asstring:=numz;
              Bases.TPVTEMP.fieldbyname('TPV_FEC').asstring:=fecha;
              Bases.TPVTEMP.fieldbyname('TPV_TAR').asstring:=Bases.TIVA.FieldByName('G_CV').asstring;
              Bases.TPVTEMP.fieldbyname('TPV_CAN1').asstring:=tipIva;
              Bases.TPVTEMP.fieldbyname('TPV_SER').asstring:= dgeneral.tienda.fieldbyname('EM_CTA').asstring;
              Bases.TPVTEMP.fieldbyname('TPV_DOC').asstring:=emp1;
               end;
                   totIva:= floattostrF((Bases.Query3.fieldbyname('TPV_IMP').asfloat-baseImp),ffFixed,12,2);
                   totCai:= totCai+strtofloat(totIva);

                           { cuota Iva linea 477 }
                 if Bases.TPVTEMP.fieldbyname('TPV_IMP').asstring<>'' then
                  totIva:=floattostrF( Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat+ strtofloat(totIva),ffFixed,12,2);

                 Bases.TPVTEMP.fieldbyname('TPV_IMP').asstring:=totIva;

                  if Bases.TPVTEMP.fieldbyname('TPV_IMP1').asstring<>'' then  {base del Iva}
                  baseImp:=baseImp+Bases.TPVTEMP.fieldbyname('TPV_IMP1').asFloat;

                  Bases.TPVTEMP.fieldbyname('TPV_IMP1').asstring:=FloattostrF( baseImp,ffFixed,12, 2);

               Bases.TPVTEMP.fieldbyname('TPV_TEN').asstring:='H';
               Bases.TPVTEMP.Post;
            end
            else    {es B}
                begin
                if Bases.TPVTEMP.fieldbyname('TPV_PRE').asstring<>'' then
                Bases.TPVTEMP.fieldbyname('TPV_PRE').asfloat:=Bases.TPVTEMP.fieldbyname('TPV_PRE').asfloat+ base
                else
                Bases.TPVTEMP.fieldbyname('TPV_PRE').asfloat:= base;

                Bases.TPVTEMP.fieldbyname('TPV_PRE').asstring:=FloattostrF( Bases.TPVTEMP.fieldbyname('TPV_PRE').asfloat,ffFixed,12, 2);
                Bases.TPVTEMP.fieldbyname('TPV_TEN').asstring:='H';
                Bases.TPVTEMP.Post;
                       totCai1:= totCai1+base;
                end;
           end;   // client de facturació no ha de passar la caixa
             Bases.Query3.next;
          end;                   {fi Z}

          if fecha<>'' then
          begin
          Bases.TPVTEMP.append;                  // Graba el total Z
          Bases.TPVTEMP.fieldbyname('TPV_Z').asstring:=numz;
          Bases.TPVTEMP.fieldbyname('TPV_FEC').asstring:=fecha;
          Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat:=totCai;
          Bases.TPVTEMP.fieldbyname('TPV_IMP').asString:=FloattostrF(Bases.TPVTEMP.fieldbyname('TPV_IMP').asfloat,ffFixed,12,2);
          Bases.TPVTEMP.fieldbyname('TPV_PRE').asFloat:=totCai1;
          Bases.TPVTEMP.fieldbyname('TPV_PRE').asString:=FloattostrF( Bases.TPVTEMP.fieldbyname('TPV_PRE').asfloat,ffFixed,12,2);
          Bases.TPVTEMP.fieldbyname('TPV_TAR').asstring:=Dgeneral.tienda.fieldbyname('EM_CTA').asstring;
          Bases.TPVTEMP.fieldbyname('TPV_DOC').asstring:=emp1;
          Bases.TPVTEMP.fieldbyname('TPV_SER').asstring:=Cta;
          Bases.TPVTEMP.fieldbyname('TPV_TEN').asstring:='D';
          Bases.TPVTEMP.Post;
          end;
         end;
            if Bases.TPVTEMP.RecordCount=0 then
            Missatge(Ms(229)+' '+Ms(78)+ ' '+emp1,Ms(105),Application, mb_ok+mb_iconstop)
            else
            PasaCajas;
end; //Sel.
 dgeneral.TIENDA.Locate('EM_COD',emp1,[]);    //no tocar
   dgeneral.TIENDA.next;
end;
Bases.Empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[]);
 Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconstop);
end;


procedure TFrmRecibe1.PasaCajas;
var
I,N,num_lin,num_alb:Integer;
cta,mensa,numz,emp_fact,nom_camp,mes,serie,apunt,fecha:string;
total1:real;
centro,pts,total:string;
begin
Bases.TPVTEMP.first;
   while not (Bases.TPVTEMP.eof) do
   begin
     if Bases.TPVTEMP.fieldbyname('TPV_TAR').asstring='' then
     begin
     label6.Caption:=mS(78)+' '+emp1+' Z: '+Bases.TPVTEMP.fieldbyname('TPV_Z').asstring;
     repaint;
     Missatge(Ms(380)+' '+mS(389),Ms(105),Application, mb_ok+mb_iconstop);
     Exit;
     end;
        Bases.TPVTEMP.Next;
   end;
        mensa:=Dgeneral.TIENDA.fieldbyname('EM_CAI').asstring;
        cta:= dgeneral.TIENDA.fieldbyname('EM_CTA').asstring;

  if (dgeneral.TIENDA.fieldbyname('EM_EMP').asstring='') or (dgeneral.TIENDA.fieldbyname('EM_EMP').asstring='0') then
  emp_fact:=emp_act
  else
  emp_fact:= dgeneral.TIENDA.fieldbyname('EM_EMP').asstring;

if emp_fact<>emp_act then
begin
  CierraData(Dgeneral);
Bases.CanviAlias(unitat+'\FACWIN\'+emp_fact+'\'+any_Act);
 Bases.GSERIE.open;        //no tocar
 Bases.TIVA.open;          //no tocar

  AbreData(TDgeneral,Dgeneral);
end;

  AbreData(TDMConta,DMConta);

Bases.Empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_fact,any_act]),[]);
centro:='';
       Bases.Querycli.close;
       Bases.Querycli.sql.clear;
       Bases.Querycli.sql.add('select * FROM "'+Bases.TPVTEMP.Tablename+'"');
       Bases.Querycli.sql.add('ORDER BY TPV_Z,TPV_TEN,TPV_TAR');
       Bases.Querycli.open;
                if dgeneral.CLIENTES.locate('CLI_CON', cta,[]) then
                centro:=dgeneral.CLIENTES.fieldbyname('CLI_CEN').asstring;

         for n:=1 to 2 do
         Begin
         serie:='A';
	     if n=2 then
             serie:='B';
                  Bases.Querycli.first;
             while not ( Bases.Querycli.eof) do
             begin
             numz:= Bases.Querycli.fieldbyname('TPV_Z').asstring;
		fecha:= Bases.Querycli.fieldbyname('TPV_FEC').asstring;
                total:= Bases.Querycli.fieldbyname('TPV_IMP').asstring;
                        mes:=inttostr(strtoint(copy(fecha,4,2)));
	       total1:= Bases.Querycli.fieldbyname('TPV_IMP').asFloat;
              { caja ya existente }

                if (n=2) and (Total1=0)  {No hay serie B}
                   or (DmConta.Diario.locate('LIN_SER'+';'+'LIN_FEC'+';'+'LIN_CTA'+';'+'LIN_DEB',vararrayof([serie,fecha, Bases.Querycli.fieldbyname('TPV_TAR').asstring,total]),[])) then
                begin
	       	     while not (Bases.Querycli.eof) and (numz= Bases.Querycli.fieldbyname('TPV_Z').asstring) do
                     Bases.Querycli.Next;
                end
                else
                begin
                        Bases.Empresa.edit;
     	        	       num_alb:=Bases.Empresa.Fieldbyname('G_APU'+serie).asInteger+1;
        		       apunt:= serie+ Trim(Inttostr(num_alb));
	 		Bases.Empresa.Fieldbyname('G_APU'+serie).asInteger:=num_alb;
		        Bases.Empresa.Post;
                                num_lin:=1;

	       	  while not ( Bases.Querycli.eof) and (numz=Bases.Querycli.fieldbyname('TPV_Z').asstring) do
                  begin
                  label6.Caption:=mS(78)+' '+emp1+' '+Ms(197)+' '+fecha+' Z: '+numz;
                  Repaint;
                       if n=1 then
                       pts:= Bases.Querycli.fieldbyname('TPV_IMP').asstring
                       else
                       pts:= Bases.Querycli.fieldbyname('TPV_PRE').asstring;

                     if (n=1) or (n=2) and (Pts<>'0') and (Pts<>'')  then
                     begin
                     DmConta.Diario.append;
                     DmConta.Diario.FieldByName('LIN_DOC').AsInteger := Num_alb;
	             DmConta.Diario.FieldByName('LIN_SER').AsString :=serie;
		     DmConta.Diario.FieldByName('LIN_CLAVE').AsString := apunt;
   	             DmConta.DIARIO.FieldByName('LIN_NUM').AsInteger := num_lin;
		     DmConta.Diario.FieldByName('lin_fec').AsString :=fecha;
	             DmConta.Diario.FieldByName('LIN_GRU').AsString :=mes;
        	     DmConta.Diario.fieldByname('LIN_CEN').asstring:=Centro;

                      if (DmConta.Diario.FieldByName('lin_cen').AsString<>'')
                         and (Dgeneral.GCentro.Locate('G_cod',DmConta.Diario.FieldByName('lin_cen').AsString,[])) then
                      begin
                        for I:=2 to 4 do
                        begin
		        nom_camp:='LIN_'+copy(dgeneral.Gcentro.Fields[i].FieldName,pos('_',Dgeneral.Gcentro.Fields[i].FieldName)+1,3);
		       	DmConta.Diario.Fieldbyname(nom_camp).asstring:=Dgeneral.Gcentro.fields[i].asstring;
                        end;
                      end;
                        DmConta.Diario.fieldByname('LIN_CTA').asstring:= Bases.Querycli.fieldbyname('TPV_TAR').asstring;
		        DmConta.Diario.fieldByname('LIN_PAR').asstring:= Bases.Querycli.fieldbyname('TPV_SER').asstring;

                           if Bases.Querycli.fieldbyname('TPV_TEN').asstring='D' then
		           DmConta.Diario.fieldByname('LIN_DEB').asstring:=pts
                           else
		           DmConta.Diario.fieldByname('LIN_HAB').asstring:=pts;

             		DmConta.Diario.fieldByname('LIN_TIP').asstring:='5';

                        if (n=1) and (copy( Bases.Querycli.fieldbyname('TPV_TAR').asstring,1,3)='477') then
                        begin	{datos de iva}
                        DmConta.Diario.fieldByname('LIN_IVA').asstring:= Bases.Querycli.fieldbyname('TPV_CAN1').asstring;
		        DmConta.Diario.fieldByname('LIN_SERF').asstring:='Z';
                        DmConta.Diario.fieldByname('LIN_FRA').asstring:=numz;
		        DmConta.Diario.fieldByname('LIN_IMP').asstring:= Bases.Querycli.fieldbyname('TPV_imp1').asstring;
                        end;
                           if mensa<>'' then {text caixa}
		           DmConta.Diario.fieldByname('LIN_DES').asstring:=mensa+' Z '+NUMZ
                           else
		           DmConta.Diario.fieldByname('LIN_DES').asstring:=uppercase(mS(159))+' Z '+numz;
                       DmConta.Diario.post;

                         if not Dgeneral.cuenta.locate('G_COD',Bases.Querycli.fieldbyname('TPV_TAR').asstring,[]) then
                         begin
                         DGeneral.Cuenta.append;
                         DGeneral.Cuenta.fields[0].asstring:=Bases.Querycli.fieldbyname('TPV_TAR').asstring;
                         DGeneral.Cuenta.fields[1].asstring:='SIN TITULO';
                         DGeneral.Cuenta.Post;
                         end;

		         if not DmConta.saldos.locate('G_Clave',serie+ Bases.Querycli.fieldbyname('TPV_TAR').asstring,[]) then
                         begin
        	       	 DmConta.saldos.append;
	       	         DmConta.saldos.fieldbyname('G_COD').asString:= Bases.Querycli.fieldbyname('TPV_TAR').asstring;
   		         DmConta.saldos.fieldbyname('G_SERIE').asstring:=serie;
	                 DmConta.saldos.fieldbyname('G_CLAVE').asstring:=serie+ Bases.Querycli.fieldbyname('TPV_TAR').asstring;
                	 end
        	         else
		         DmConta.saldos.Edit;
                            if DmConta.saldos.fieldbyname('LIN_DEB'+mes).asstring<>'' then
			    DmConta.saldos.fieldbyname('LIN_DEB'+mes).asFloat:=DmConta.saldos.fieldbyname('LIN_DEB'+mes).asFloat+DmConta.Diario.fieldByname('LIN_DEB').asfloat
                            else
                            DmConta.saldos.fieldbyname('LIN_DEB'+mes).asFloat:=DmConta.Diario.fieldByname('LIN_DEB').asfloat;
                         DmConta.saldos.fieldbyname('LIN_DEB'+mes).asString:= FloattostrF( DmConta.saldos.fieldbyname('LIN_DEB'+mes).asFloat,ffFixed,12, 2);

                             if DmConta.saldos.fieldbyname('LIN_HAB'+mes).asstring<>'' then
			     DmConta.saldos.fieldbyname('LIN_HAB'+mes).asFloat:= DmConta.saldos.fieldbyname('LIN_HAB'+mes).asFloat+DmConta.Diario.fieldByname('LIN_HAB').asfloat
                             else
                             DmConta.saldos.fieldbyname('LIN_HAB'+mes).asFloat:=DmConta.Diario.fieldByname('LIN_HAB').asfloat;
           	        DmConta.saldos.fieldbyname('LIN_HAB'+mes).asString:= FloattostrF( DmConta.saldos.fieldbyname('LIN_HAB'+mes).asFloat,ffFixed,12, 2);
 		   	DmConta.saldos.Post;
                              INC(num_lin);
                          end;
                           Bases.Querycli.next;
                        end;
        	     end;	{while}
             end;
     end;

CierraData(DMConta);

if emp_fact<>emp_act then
begin
CierraData(Dgeneral);
Bases.CanviAlias(unitat+'\FACWIN\'+emp_act+'\'+any_Act);
Bases.GSERIE.open;        //no tocar
Bases.TIVA.open;          //no tocar
  AbreData(TDgeneral,Dgeneral);
end;
end;



procedure TFrmRecibe1.CreaAlbCompra;
var
hay_lis,graba:boolean;
calcul:real;
num_enc,art_alb,fecha:string;
aQRepOrdre1:TQRepOrdre1;
begin
inccli := False;
hay_lis := False;
clie:='';

    	// Fichero Temporal
    Bases.ALBTMP.close;
    Bases.ALBTMP.EmptyTable;
    Bases.ALBTMP.Open;

Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T73ALB.db"');
Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
Bases.Query3.sql.add('AND TPV_CLI<>-1');
Bases.Query3.sql.add('AND TPV_NOM=""');   //NUMUERO ALBARÀ FACWIN HO FA SERVIR PER SABER SI ESTA PASSAT
Bases.Query3.SQL.Add('Order by TPV_DOC');
Bases.Query3.Open;

  while not (Bases.Query3.eof) do
  begin
  graba:=True;
  Dgeneral.GTEXT.Open;
  Dgeneral.GTEXT.locate('G_cod', Bases.Query3.fieldbyname('TPV_CLI').asString, []);
     clie:= Dgeneral.GTEXT.fieldbyname('G_PROV').asString;
  Dgeneral.GTEXT.close;

  num_lin:=1;
  MaxIvas.clear;

         Label6.Caption:='Alb.COMPRA '+Bases.Query3.fieldbyname('TPV_DOC').asString;
         Repaint;

         if clie<>'' then    //té PROVEODOR
         begin
         dgeneral.PROVEED.Locate('G_COD', clie,[]);
         dto_cli:= dgeneral.PROVEED.FieldByName('CLI_DTO').asfloat;

         num_enc:= Bases.Query3.fieldbyname('TPV_DOC').asString;
         fecha:= Bases.Query3.fieldbyname('TPV_FEC').asString;

         Label6.Caption:='Alb. '+num_enc+' '+fecha;
         Repaint;
              Bases.gserie.edit;
              Bases.gserie.fieldbyname('G_ALBC').asfloat:=Bases.gserie.fieldbyname('G_ALBC').asfloat+1;
              Bases.gserie.post;
                 num_alb:=Bases.gserie.fieldbyname('G_ALBC').asstring;

             // Mira si té tots els articles donats d'alta abans de crear-lo al Facwin
                    DgeneraC.ALBARAL.Locate('TPV_DOC',num_enc,[]);
           while not(DgeneraC.ALBARAL.eof) and (DgeneraC.ALBARAL.FieldByName('TPV_DOC').Asstring =num_enc) do
           begin
           art_alb:=DgeneraC.ALBARAL.FieldByName('TPV_ART').Asstring;

                if not (Dgeneral.ARTICULO.Locate('ART_COD',art_alb,[])) or
                  not (Dgeneral.ARTPROV.locate('art_cod'+';'+'art_prov',vararrayof([art_alb,clie]),[])) then
                begin
                  hay_lis:=True;
                  graba:=False;
                Bases.ALBTMP.append;
                Bases.ALBTMP.fieldbyname('LIN_DES').asstring:= 'PROV. '+clie;
                Bases.ALBTMP.fieldbyname('LIN_ART').asstring:=art_alb;
                Bases.ALBTMP.Post;
                end;
                  DgeneraC.ALBARAL.Next;
           end;

           if graba then         // Crea les línees
           begin
           DgeneraC.ALBARAL.Locate('TPV_DOC',num_enc,[]);

           while not(DgeneraC.ALBARAL.eof) and (DgeneraC.Albaral.FieldByName('TPV_DOC').Asstring =num_enc) do
           begin
           art_alb:=DgeneraC.ALBARAL.FieldByName('TPV_ART').Asstring;
           can_alb:=DgeneraC.ALBARAL.FieldByName('TPV_CAN').Asfloat;

               Dgeneral.ARTICULO.Locate('ART_COD',art_alb,[]);
              Dgeneral.Artprov.locate('art_cod'+';'+'art_prov',vararrayof([art_alb,clie]),[]);
                       graba:=True;

               Dmcompras.ALBML.append;
               Dmcompras.Albml.FieldByName('LIN_DOC').AsString:= num_alb;
               Dmcompras.Albml.FieldByName('LIN_SERIE').AsString := serie;
               Dmcompras.Albml.FieldByName('LIN_CLAVE').AsString := serie+num_alb;
               Dmcompras.Albml.FieldByName('LIN_FEC').AsString := fecha;
               Dmcompras.Albml.FieldByName('LIN_CLI').AsString := clie;
               Dmcompras.Albml.FieldByName('LIN_NUM').AsInteger := num_lin;
               Dmcompras.Albml.FieldByName('LIN_ART').AsString:=art_Alb;
               Dmcompras.Albml.FieldByName('LIN_NUMC').AsString:=Dgeneral.ARTPROV.Fieldbyname('ART_NUM').asstring;
               Dmcompras.Albml.FieldByName('LIN_DES').AsString:=Dgeneral.Artprov.FieldByName('ART_DES').AsString;
               Dmcompras.Albml.FieldByName('LIN_CAN').AsFloat:= can_alb;
               Dmcompras.Albml.FieldByName('LIN_PRE').AsString :=Dgeneral.Artprov.Fieldbyname('ART_EN').asstring;
               Dmcompras.Albml.FieldByName('LIN_ten').AsString:= Dgeneral.TIENDA.fieldbyname('EM_CLI').asstring;

                Bases.TIVA.Locate('G_COD',Dgeneral.ARTICULO.Fieldbyname('ART_IVA').asstring,[]);
                Dmcompras.Albml.FieldByName('LIN_IVA').AsString := Bases.TIVA.FieldByName('tpci').asstring;
                    try
                    calcul :=(Dmcompras.ALBML.FieldByName('LIN_PRE').AsFloat)*(can_alb);
                     Dmcompras.ALBML.FieldByName('LIN_IMP').AsString:= FormatNum(7,Floattostr(calcul),2,12);
                    except
                    end;
                 Dmcompras.ALBML.post;
                        CalcularTotal(Dmcompras.ALBML);
                   INC(num_lin);
                  DgeneraC.ALBARAL.Next;
           end;     //While ALBARAL
           end;
                                               // Graba la Cabçalera
                if graba then
                begin
                Dmcompras.ALBMC.append;
                Dmcompras.ALBMC.fieldbyname('ALB_REF').asstring:='Alb. '+num_enc+' '+Dgeneral.TIENDA.fieldbyname('EM_NOM').asstring;
                Dmcompras.ALBMC.fieldbyname('ALB_CLAVE').asstring:=serie+num_alb;
                Dmcompras.ALBMC.FieldByName('alb_SERIE').asstring:=serie;
                Dmcompras.ALBMC.fieldbyname('ALB_FEC').asstring:=fecha;
                Dmcompras.ALBMC.fieldbyname('ALB_FECF').asstring:=fecha;
                Dmcompras.ALBMC.fieldbyname('ALB_CLI').asstring:=clie;
                Dmcompras.ALBMC.fieldbyname('ALB_NUM').asstring:=num_alb;
                Dmcompras.ALBMC.fieldbyname('ALB_VEH').asstring:=num_alb;
                Dmcompras.ALBMC.fieldbyname('ALB_MON').asstring:=Dgeneral.TIENDA.fieldbyname('EM_CLI').asstring;
                Dmcompras.ALBMC.fieldbyname('ALB_RE').asstring:=dgeneral.PROVEED.FieldByName('G_REQ').asstring;
                Dmcompras.ALBMC.fieldbyname('ALB_PAG').asBoolean:=True;  //entrada/sal.
                Dmcompras.ALBMC.fieldbyname('ALB_PAGO').asString:=dgeneral.PROVEED.FieldByName('CLI_FOR').asstring;
                Dmcompras.ALBMC.Fieldbyname('ALB_DTO').Asfloat:=dto_cli;
                Dmcompras.ALBMC.post;
                       if Dmcompras.ALBMC.locate('ALB_CLAVE',serie+num_alb,[]) then
                       GrabarCabecera(Dmcompras.ALBMC);
                Dmcompras.ALBMC.refresh;

                    Dgenerac.ALBARA.Locate('TPV_DOC',num_enc,[]);
                    Dgenerac.ALBARA.edit;
                    Dgenerac.ALBARA.Fieldbyname('TPV_NOM').AsString:=serie+num_alb;
                    Dgenerac.ALBARA.post;
                end;            //graba
            end; //clie<>''

     Bases.Query3.Next;
   end;

    if hay_lis  then   //Cas articles inexistents
      if missatge(Ms(94)+' '+Ms(156)+' Imprimir ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
      begin
      aQRepOrdre1:=TQRepOrdre1.Create(nil);
      aQRepOrdre1.PrinterSettings.PrinterIndex:=ImpLis;
      aQrepOrdre1.QRBand4.Enabled:=False;
      aQrepOrdre1.QRlabeldes.Enabled:=False;
      aQrepOrdre1.QRlabel5.Enabled:=False;
      aQrepOrdre1.QRlabel7.Enabled:=False;
        aQrepOrdre1.QRlabelord.Enabled:=False;
      aQrepOrdre1.QRlabel9.Enabled:=False;
        aQrepOrdre1.QRlabelord1.Enabled:=False;
        aQrepOrdre1.QRlabel10.Enabled:=False;

     aQRepOrdre1.QRLabel1.caption:=Ms(94)+' '+Ms(156);
     aQRepOrdre1.QRLabelOrd.caption:='Del '+editdate1.text+' al '+Editdate2.text;
     aQRepOrdre1.Preview; //per Pantalla
     aQRepOrdre1.free;
      application.ProcessMessages;
     end;
end;
 


procedure TFrmRecibe1.CreaReal;
var
num_alb:string;
trobat:boolean;
begin
BuscaCli;
Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T72PED.db"');
Bases.Query3.sql.add('WHERE (LIN_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
Bases.Query3.sql.add('AND (LIN_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
Bases.Query3.sql.add('AND LIN_WIN<>""');
Bases.Query3.SQL.Add('Order by LIN_WIN');
Bases.Query3.Open;
       while not (Bases.Query3.eof) do
       begin
       num_alb:=Bases.Query3.fieldbyname('LIN_WIN').asString;
                 num_lin:=1;
                 MaxIvas.clear;

          Label6.Caption:=Ms(555)+' '+num_alb;
          Repaint;

       if Dmalbaran.ALBCAB.Locate('alb_clave',num_alb,[]) then
       begin
       fecha:= Dmalbaran.ALBCAB.fieldbyname('ALB_FEC').asstring;
          while not(Bases.Query3.eof) and (Bases.Query3.FieldByName('LIN_WIN').Asstring=num_alb) do
          begin          // Crea les línees de l'albarà
          art_alb:=Bases.Query3.FieldByName('LIN_ART').Asstring;
             if (art_alb<>'') and (Dmalbaran.ALBLIN.locate('LIN_CLAVE'+';'+'LIN_ART',vararrayof([num_alb,art_Alb]),[])) then
             begin
                if Dmalbaran.ALBLIN.fieldbyname('LIN_CAN').asfloat=0 then   //mira si hi ha quantitat a un altre linea de l'albarà per no duplicar
                begin
                 trobat:=false;
                Dmalbaran.ALBLIN.next;
                    while  not (trobat) and  not (Dmalbaran.ALBLIN.eof) and (Dmalbaran.ALBLIN.FieldByName('LIN_CLAVE').Asstring=num_alb) do
                    begin
                       if Dmalbaran.ALBLIN.FieldByName('LIN_ART').Asstring = art_Alb then
                       trobat:=True;
                    Dmalbaran.ALBLIN.next;
                    end;
                       if not trobat then
                       Dmalbaran.ALBLIN.locate('LIN_CLAVE'+';'+'LIN_ART',vararrayof([num_alb,art_Alb]),[]);
                end;
                   can_alb:=Bases.Query3.FieldByName('LIN_SER').Asfloat;
             GrabaLin(art_alb,'','S',1);
             end;
              Bases.Query3.Next;
          end;
            GrabarCabecera(Dmalbaran.ALBCAB);
        end
        else
        Bases.Query3.Next;
      end;
end;



procedure TFrmRecibe1.CreaPrev(enc:integer);
var
hay_dato:boolean;
num_enc:string;
begin
BuscaCli;
hay_dato:=False;

if enc<>2 then
begin
Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T72PED.db"');
Bases.Query3.sql.add('WHERE (LIN_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
Bases.Query3.sql.add('AND (LIN_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
Bases.Query3.SQL.Add('Order by LIN_FEC,LIN_VIA,LIN_NUM');
Bases.Query3.Open;
           while not (Bases.Query3.eof) do
           begin
           if (Bases.Query3.fieldbyname('LIN_WIN').asString<>'') then
           Bases.Query3.next     //comanda ja pasada al Facwin
           else
           begin
               hay_dato:=True;
                 fecha:=Bases.Query3.fieldbyname('LIN_FEC').asString;
                 viaje:=Bases.Query3.fieldbyname('LIN_VIA').asString;
                 num_lin:=1;
                 MaxIvas.clear;

          Label6.Caption:=Ms(555)+' '+Ms(197)+' '+fecha;
          Repaint;

          Label40.Caption:=Ms(555)+' '+Ms(197)+' '+fecha;
          Repaint;

                   NuevoAlb(Ms(413)+' '+Ms(78)+' '+emp1);   // Crea el nou albarà

          while not(Bases.Query3.eof) and (Bases.Query3.FieldByName('LIN_FEC').Asstring =fecha)
                    and (Bases.Query3.FieldByName('LIN_VIA').Asstring = viaje)  do
          begin          // Crea les línees de l'albarà
                    art_alb:=Bases.Query3.FieldByName('LIN_ART').Asstring;
                    can_alb:=Bases.Query3.FieldByName('LIN_CAN').Asfloat;
              GrabaLin(art_alb,'','',1);
          Bases.Query3.Next;
          end;
            Dmalbaran.ALBCAB.locate('ALB_CLAVE',serie+num_alb,[]);
            GrabarCabecera(Dmalbaran.ALBCAB);

            // MARCA les COMANDES com  PASADES al FACWIN amb el nº d'albarà que ha creat
          Label40.Caption:=Ms(555)+' '+Ms(197)+' '+fecha;
          Repaint;

              Bases.Querycli.close;
              Bases.Querycli.sql.clear;
              Bases.Querycli.sql.add('UPDATE '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T72PED.db"');
              Bases.Querycli.sql.add(' SET LIN_WIN="'+serie+num_alb+'"');
              Bases.Querycli.sql.add('WHERE (LIN_FEC="'+FormatDateTime('mm/dd/yyyy',strtodate(fecha))+'")');
              Bases.Querycli.sql.add('AND (LIN_VIA='''+viaje+''')');
              Bases.Querycli.ExecSQL;
           end;
         end;
end; //enc
              // Pasa els encarrecs No diaris  (els que no es fan a traves de la plantilla)
                if (enc<>1) then
                begin
                Bases.Query3.close;
                Bases.Query3.sql.clear;
                Bases.Query3.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T71ENC.db"');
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
                 hay_dato:=True;
                       Label6.Caption:=Ms(329)+' '+Ms(197)+' '+fecha;
                       Repaint;

                       Label40.Caption:=Ms(329)+' '+Ms(197)+' '+fecha;
                       Repaint;


                if not Dmalbaran.ALBCAB.locate('ALB_FEC'+';'+'ALB_CLI'+';'+'ALB_SERIE',vararrayof([fecha,clie,serie]),[]) then
                NuevoAlb(Ms(329)+' '+Ms(78)+' '+emp1)
                else
                begin
                viaje:= Dmalbaran.ALBCAB.fieldbyname('ALB_VIA').asstring;
                num_alb:=Dmalbaran.ALBCAB.fieldbyname('ALB_NUM').asstring;

                   Dmalbaran.ALBLIN.locate('LIN_CLAVE',serie+num_alb,[]);
                         while not (Dmalbaran.ALBLIN.eof) and (Dmalbaran.ALBLIN.fieldbyname('LIN_CLAVE').asstring=serie+num_alb) do
                         begin
                         num_lin:=Dmalbaran.ALBLIN.fieldbyname('LIN_NUM').asInteger;
                           Dmalbaran.ALBLIN.Next;
                         end;
                  INC(num_lin);
                end;
                        dgeneraC.ENCLIN.Locate('TPV_DOC',num_enc,[]);
                      while not(dgeneraC.ENCLIN.eof) and (dgeneraC.ENCLIN.FieldByName('TPV_DOC').Asstring =num_enc) do
                      begin
                      art_alb:=dgeneraC.ENCLIN.FieldByName('TPV_ART').Asstring;
                      can_alb:=dgeneraC.ENCLIN.FieldByName('TPV_CAN').Asfloat;
                           GrabaLin(art_alb,'S','',1);
                       dgeneraC.ENCLIN.Next;
                      end;

                    Dmalbaran.ALBCAB.locate('ALB_CLAVE',serie+num_alb,[]);
                    GrabarCabecera(Dmalbaran.ALBCAB);

                     // MARCA l'encarrec com ha passat al FACWIN amb el nº d'albarà
                       Label40.Caption:='Facwin '+serie+num_alb+' Por favor espere';
                       Repaint;

                    Bases.Querycli.close;
                    Bases.Querycli.sql.clear;
                    Bases.Querycli.sql.add('UPDATE '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T71ENC.db"');
                    Bases.Querycli.sql.add(' SET TPV_WIN="'+serie+num_alb+'"');
                    Bases.Querycli.sql.add('WHERE (TPV_DOC='''+num_enc+''')');
                    Bases.Querycli.ExecSQL;
                end;
                   Bases.Query3.Next;
              end;     //encargos
           end; //enc

    if not hay_dato then
    missatge(Ms(229)+' o '+Ms(285), Ms(555),application,mb_ok +mb_iconHand);
end;



procedure TFrmRecibe1.CreaDev;
begin
BuscaCli;
Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT TPV_ART,TPV_FEC,TPV_DES,sum(TPV_CAN) as TPV_CAN FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T73ALBL.db"');
Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
Bases.Query3.sql.add('AND TPV_CLI=-1');
Bases.Query3.sql.add('AND TPV_CAN>0');     //No passa les devol. negatives
Bases.Query3.SQL.Add('GROUP BY TPV_ART,TPV_FEC,TPV_DES Order by TPV_FEC');
Bases.Query3.Open;
        while not (Bases.Query3.eof) do
        begin
             fecha:=Bases.Query3.fieldbyname('TPV_FEC').asString;
             num_alb:='';
             MaxIvas.clear;
             num_lin:=1;

         if fecha<>'' then   //No tocar
         begin
            if (Dmalbaran.ALBCAB.Locate('ALB_FEC'+';'+'ALB_CLI',Vararrayof([fecha,clie]),[]))
               and (Dmalbaran.ALBCAB.fieldbyname('ALB_FACT').asstring='') then
            begin                                                     //No esta facturat
            num_alb:= Dmalbaran.ALBCAB.fieldbyname('ALB_NUM').asstring;

                if Dmalbaran.ALBLIN.locate('LIN_CLAVE',serie+num_alb,[]) then
                begin
                 while not (Dmalbaran.ALBLIN.eof) and (Dmalbaran.ALBLIN.fieldbyname('LIN_CLAVE').asstring=serie+num_alb) do
                 begin
                 num_lin:=Dmalbaran.ALBLIN.fieldbyname('LIN_NUM').asInteger;
                   Dmalbaran.ALBLIN.Next;
                 end;
                     INC(num_lin);
                end;
            end
            else
            NuevoAlb(Ms(348)+'  '+Ms(78)+' '+clie);

            Label6.Caption:=Ms(348)+' '+Ms(197)+' '+fecha;
            Repaint;
            Label40.Caption:=Ms(348)+' '+Ms(197)+' '+fecha;
            Repaint;

              while not (Bases.Query3.eof) and (fecha=Bases.Query3.fieldbyname('TPV_FEC').asString) do
              begin
              art_alb:=Bases.Query3.FieldByName('TPV_ART').Asstring;
              can_alb:=Bases.Query3.FieldByName('TPV_CAN').Asfloat;

                 //Busca l'article
                   if Dmalbaran.ALBLIN.Locate('LIN_CLAVE'+';'+'LIN_ART',vararrayof([serie+num_alb,art_alb]),[]) then
                   GrabaLin(art_alb,'','S',2)
                   else
                   GrabaLin(art_alb,'','',2);  //tipo

              Label6.Caption:='Alb. '+serie+num_alb+' '+art_Alb;
              Repaint;

                    INC(num_lin);
              Bases.Query3.Next;
              end;
                          //recalcula tot l'albara
                      Label40.Caption:='Recalcula Alb. '+serie+num_Alb;
                     Repaint;

                              num_lin:=1;
                 Dmalbaran.ALBLIN.locate('LIN_CLAVE'+';'+'LIN_NUM',vararrayof([serie+num_alb,num_lin]),[]);
                      while not (Dmalbaran.ALBLIN.eof) and (Dmalbaran.ALBLIN.fieldbyname('LIN_CLAVE').asstring=serie+num_alb) do
                      begin
                      CalcularTotal(Dmalbaran.ALBLIN);
                         Dmalbaran.ALBLIN.Next;
                      end;

                 Dmalbaran.ALBCAB.locate('ALB_CLAVE',serie+num_alb,[]);
                       GrabarCabecera(Dmalbaran.ALBCAB);
           end
           else
           Bases.Query3.Next;
        end;
end;



procedure TFrmRecibe1.EditDate1Exit(Sender: TObject);
begin
 label12.caption:=Ms(24+DayofWeek(strTodate(editDate1.text)));
end;



procedure TFrmRecibe1.EditDate2Exit(Sender: TObject);
begin
label13.caption:=Ms(24+DayofWeek(strTodate(editDate2.text)));
end;



procedure TFrmRecibe1.BtnRecuClick(Sender: TObject);
begin
   if missatge(Ms(589),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)<>6 then
   Exit;
        dgeneral.TIENDA.First;
while not (dgeneral.TIENDA.eof) do   {hay sel}
begin
     if (dgeneral.TIENDA.fieldbyname('EM_SEL').asString='SI') then
     begin
     emp1:= Dgeneral.TIENDA.fieldbyname('EM_COD').asString;
       if (emp1<>'') and (fileexists(unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T72PED.DB')) then
       begin
           if CheckAlb.Checked then
           begin
           Bases.Query3.close;
           Bases.Query3.sql.clear;
           Bases.Query3.sql.add('UPDATE '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T72PED.db"');
           Bases.query3.sql.Add('SET LIN_WIN=""');
           Bases.Query3.sql.add('WHERE (LIN_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
           Bases.Query3.sql.add('AND (LIN_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
           Bases.Query3.ExecSQL;

           Bases.Query3.close;
           Bases.Query3.sql.clear;
           Bases.Query3.sql.add('UPDATE '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T71ENC.db"');
           Bases.query3.sql.Add('SET TPV_WIN=""');
           Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
           Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
           Bases.Query3.ExecSQL;
           end;

           if CheckFac.Checked then
           begin
           Bases.Query3.close;
           Bases.Query3.sql.clear;
           Bases.Query3.sql.add('UPDATE '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T21CAB.db"');
           Bases.query3.sql.Add('SET TPV_WIN=""');
           Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
           Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
           Bases.Query3.ExecSQL;
           end;

           if CheckC.Checked then         //alb. compra
           begin
           Bases.Query3.close;
           Bases.Query3.sql.clear;
           Bases.Query3.sql.add('UPDATE '+'"'+unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_Act+'\T73ALB.db"');
           Bases.query3.sql.Add('SET TPV_NOM=""');
           Bases.Query3.sql.add('WHERE (TPV_FEC>= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
           Bases.Query3.sql.add('AND (TPV_FEC<= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
           Bases.Query3.sql.add('AND TPV_CLI<>-1');
           Bases.Query3.ExecSQL;
           end;

           end;
     end;
     dgeneral.TIENDA.next;
end;
   missatge(Ms(115), Ms(105),application,mb_ok +mb_iconinformation);
end;



procedure TFrmRecibe1.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Bases.RECOGE.close;
TIENDA.close;
end;


procedure TFrmRecibe1.CheckRepClick(Sender: TObject);
begin
label1m.visible:=False;

if CheckREp.Checked then
begin
CheckAlb.Checked :=False;
CheckDev.Checked :=False;
CheckR.Checked :=False;
Checkfac.Checked :=False;
CheckC.Checked :=False;
label1m.visible:=True;
end;
end;

procedure TFrmRecibe1.CheckAlbClick(Sender: TObject);
begin
if CheckREp.Checked then
(Sender as Tcheckbox).checked:=False;
end;

end.

