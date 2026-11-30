unit Copias;

interface

{$WARN UNIT_PLATFORM OFF}

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils,  Archiver, ArchiverRoot, CustExtractor,
  CustArchiver, FileCtrl;

type
  TFrmCopias = class(TForm)
    Panel2: TPanel;
    Panel1: TPanel;
    BtnSAlir: TSpeedButton;
    btnOk: TSpeedButton;
    ProgressBar1: TProgressBar;
    Archiver1: TArchiver;
    edPath: TEdit;
    OpenDialog1: TOpenDialog;
    Panel4: TPanel;
    DriveComboBox2: TDriveComboBox;
    DirectoryListBox1: TDirectoryListBox;
    BtnVer: TSpeedButton;
    FileListBox1: TFileListBox;
    Label1: TLabel;
    Label2: TLabel;
    Panel3: TPanel;
    Checktic: TCheckBox;
    Checke: TCheckBox;
    CheckPr: TCheckBox;
    CheckC: TCheckBox;
    Checkm: TCheckBox;
    CheckA: TCheckBox;
    CheckTpv: TCheckBox;
    Panel5: TPanel;
    CheckTie: TCheckBox;
    DBDAT1: TCheckBox;
    DBDAT2: TCheckBox;
    DBDAT3: TCheckBox;
    DBDAT4: TCheckBox;
    DBDAT5: TCheckBox;
    DBDAT17: TCheckBox;
    DBDAT7: TCheckBox;
    DBDAT6: TCheckBox;
    DBDAT8: TCheckBox;
    DBDAT9: TCheckBox;
    DBDAT10: TCheckBox;
    DBDAT18: TCheckBox;
    DBDAT19: TCheckBox;
    DBDAT16: TCheckBox;
    DBDAT15: TCheckBox;
    DBDAT14: TCheckBox;
    DBDAT12: TCheckBox;
    DBDAT11: TCheckBox;
    Checkfac: TCheckBox;
    CheckP: TCheckBox;

    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnSAlirClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure Button1Click(Sender: TObject);
    procedure Archiver1ExtractFile(Sender: TObject;
      const FileEntry: TFileEntry; var DestPath: String;
      var Accept: Boolean);
    procedure Archiver1FileProgress(Sender: TObject; Percent: Integer);
    procedure DirectoryListBox1Change(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure FormActivate(Sender: TObject);
    procedure CheckTpvClick(Sender: TObject);
    procedure CheckfacClick(Sender: TObject);

  private
    { Private declarations }
    nom,nom1:String;
    procedure Executa(emp1:string);
   public
    { Public declarations }
   tipo:integer;
 end;

var
   FrmCopias: TFrmCopias;

implementation

{$R *.DFM}
uses DataBases,Idiomas, DmGeneral,Ucrear, General, TienSel;



procedure TFrmCopias.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;



procedure TFrmCopias.FormCreate(Sender: TObject);
begin
Checkfac.Caption:=mS(59)+'/'+mS(60)+'/'+mS(147);
DBDAT3.Caption:=mS(386)+'/Serie';
DBDAT1.Caption:=mS(121)+'Doc./'+mS(139)+'/Agenda';
checkTPV.Caption:=mS(12)+MS(518)+' TPV';
DBDAT4.Caption:=mS(101);
DBDAT5.Caption:=mS(102);
DBDAT6.Caption:=mS(237);
DBDAT7.Caption:=mS(407)+Ms(395);
DBDAT8.Caption:=mS(412)+'/'+mS(43);
DBDAT9.Caption:=mS(284);
DBDAT10.Caption:='Alb. Compra/'+Ms(319);
DBDAT11.Caption:=mS(407)+Ms(396);
DBDAT12.Caption:=mS(372);
DBDAT14.Caption:=Ms(401);
DBDAT15.Caption:=mS(392);
DBDAT17.Caption:=mS(521)+'/'+Ms(516);
DBDAT18.Caption:='Conf. Pantalla/'+Ms(515);
DBDAT19.Caption:=mS(10);
CHECKTIE.Caption:=mS(78)+' TPV';
fileListBox1.directory:=path_treball;
Label1.caption:=Ms(433);
Checkc.Caption:=Ms(516)+'/'+Ms(564);
Checke.Caption:=Ms(413)+'/'+Ms(198);
Checkpr.Caption:=Ms(567);
Checkm.Caption:=Ms(549);
Checkp.Caption:=Ms(515);
end;


procedure TFrmCopias.FormClose(Sender: TObject; var Action: TCloseAction);
begin
if BtnVer.Tag=2 then
begin
  try
    chdir(unitat+'\facwin');
    Bases.BasesCreate(Sender);   // Abre Base de Datos
    except
    end;
end;
Action:=cafree;
end;



procedure TFrmCopias.BtnSAlirClick(Sender: TObject);
begin
close;
end;


procedure TFrmCopias.btnOkClick(Sender: TObject);
Var
button,N,I:integer;
hora:string;
begin
   if tipo=1 then                 { COPIA Seguretat }
   begin
     button:= missatge('Crear '+caption+' '+', '+uppercase(label1.caption)+' '+edpath.Text+' ?',Ms(105),application,mb_yesno +mb_iconquestion);
     if button<>6 then
     Exit;
      Label2.caption:='Copia de :'+ frm_general.caption+ ' a '+edPath.Text;
      edpath.text:= trim(edpath.Text);
          if (edpath.text<>'A:\')
	   and (edpath.text<>'B:\') then
           Archiver1.options:=[oCompress,oConfirmFileDeletion,oRestorePath];

      	 {Nom de l'axiu de Copia}
       if copy(edpath.Text,length(edPath.Text),1)<>'\' then
       edpath.Text:= edPath.Text+'\';

    Archiver1.FileName:=trim(edpath.text)+emp_act+copy(datetostr(date),1,2)+copy(datetostr(date),4,2);

    hora:= timetostr(time);
         if copy(hora,2,1)=':' then
	 hora:= '0'+copy(hora,1,1)+copy(hora,3,2)
         else
	 hora:= copy(hora,1,2)+copy(hora,4,2);

    Archiver1.FileName:=Archiver1.FileName+hora+any_act+'.MMM';

     if CheckFac.Checked then
     try
     Archiver1.open;

           if DBDAT1.Checked then             // Format documents/impresores
           begin
           fileListBox1.directory:=unitat+'\facwin';
           fileListBox1.mask:='G*.DB';
              for i:=0 to FilelistBox1.Items.Count -1 do
              Archiver1.AddFile(unitat+'\facwin\'+filelistbox1.Items[i]);

           fileListBox1.mask:='AV*.DB';        // Avis i telèfons
              for i:=0 to FilelistBox1.Items.Count -1 do
              Archiver1.AddFile(unitat+'\facwin\'+filelistbox1.Items[i]);
           end;

                   fileListBox1.directory:=path_treball;

                   
           if DBDAT2.Checked then
           Archiver1.AddFile(unitat+'\facwin\EMPRESA.DB');

           if DBDAT3.Checked then     // GRUPS
           begin
           fileListBox1.mask:='G*.*';
              for i:=0 to FilelistBox1.Items.Count -1 do
              Archiver1.AddFile(path_treball+'\'+filelistbox1.Items[i]);
           Archiver1.AddFile(path_treball+'\TIVA.DB');
           Archiver1.AddFile(path_treball+'\T32CAI.DB');
           end;

           if DBDAT4.Checked then     // Articles
           begin
           fileListBox1.mask:='ART*.*';
              for i:=0 to FilelistBox1.Items.Count -1 do
              Archiver1.AddFile(path_treball+'\'+filelistbox1.Items[i]);
           Archiver1.AddFile(path_treball+'\ALMACEN.DB');
           Archiver1.AddFile(path_treball+'\CONFREP.DB');

                fileListBox1.mask:='T3*.*';
              for i:=0 to FilelistBox1.Items.Count -1 do
              Archiver1.AddFile(path_treball+'\'+filelistbox1.Items[i]);

                fileListBox1.mask:='T11*.*';
              for i:=0 to FilelistBox1.Items.Count -1 do
              Archiver1.AddFile(path_treball+'\'+filelistbox1.Items[i]);
           end;

           if DBDAT5.Checked then     // Clients
           begin
           fileListBox1.mask:='CLI*.*';
              for i:=0 to FilelistBox1.Items.Count -1 do
              Archiver1.AddFile(path_treball+'\'+filelistbox1.Items[i]);
           Archiver1.AddFile(path_treball+'\VEHICULO.DB');
           Archiver1.AddFile(path_treball+'\REPARTE.DB');
           Archiver1.AddFile(path_treball+'\REPRES.DB');
           Archiver1.AddFile(path_treball+'\FPAGO.DB');
           Archiver1.AddFile(path_treball+'\BANCO.DB');
           Archiver1.AddFile(path_treball+'\PLANALB.DB');

           Archiver1.AddFile(unitat+'\FACWIN\'+emp_act+'\CLITPV.db');
           Archiver1.AddFile(unitat+'\FACWIN\'+emp_act+'\CLITPV.PX');
           end;


          if DBDAT17.Checked then                         {Textes/mov.}
          begin
          Archiver1.AddFile(path_treball+'\T43TEX.db');
          Archiver1.AddFile(path_treball+'\T43TEX.PX');
          Archiver1.AddFile(path_treball+'\T43TEXN.db');
          Archiver1.AddFile(path_treball+'\T41TIP.db');
          end;

          if DBDAT18.Checked then                        {conf.pant}
          begin
          FileListbox1.Mask:=unitat+'\FACWIN\'+emp_act+'\T15*.*';
              for n:=0 to FileListbox1.Items.Count-1 do
              Archiver1.AddFile(unitat+'\FACWIN\'+emp_act+'\'+FileListbox1.items[n]);

         Archiver1.AddFile(path_treball+'\T34MES.DB');
         Archiver1.AddFile(path_treball+'\T34MES.PX');
         end;

          if DBDAT19.Checked then                         {treb.}
          begin
          Archiver1.AddFile(unitat+'\FACWIN\'+emp_act+'\TRABAJO.DB');
          Archiver1.AddFile(unitat+'\FACWIN\'+emp_act+'\TRABAJO.PX');
          Archiver1.AddFile(unitat+'\FACWIN\T50CLAC.DB');
          end;

       if Checktie.Checked then
       begin
       Archiver1.AddFile(unitat+'\FACWIN\'+emp_act+'\T13TEN.DB');
       Archiver1.AddFile(unitat+'\FACWIN\'+emp_act+'\T54INT.DB');

           FileListbox1.Mask:=unitat+'\FACWIN\'+emp_act+'\T4*.*';
              for n:=0 to FileListbox1.Items.Count-1 do
              Archiver1.AddFile(unitat+'\FACWIN\'+emp_act+'\'+FileListbox1.items[n]);
       end;


           if DBDAT6.Checked then     {ALB. VENDA}
           begin
           fileListBox1.mask:='ALB*.*';
              for i:=0 to FilelistBox1.Items.Count -1 do
                if UPPERCASE(copy(filelistbox1.Items[i],1,4))<>'ALBM' then
                Archiver1.AddFile(path_treball+'\'+filelistbox1.Items[i]);
           Archiver1.AddFile(path_treball+'\CARGOS.DB');
           Archiver1.AddFile(path_treball+'\CARGOS.PX');
           end;

           if DBDAT7.Checked then     { FRA.VENDA }
           begin
           fileListBox1.mask:='FAC*.*';
              for i:=0 to FilelistBox1.Items.Count -1 do
                if UPPERCASE(copy(filelistbox1.Items[i],1,4))<>'FACM' then
                Archiver1.AddFile(path_treball+'\'+filelistbox1.Items[i]);
           end;

           if DBDAT8.Checked then     {COBROS/PAGOS}
           begin
           fileListBox1.directory:=unitat+'\facwin\'+emp_act;
           fileListBox1.mask:='FAC*.*';
               for i:=0 to FilelistBox1.Items.Count -1 do
               Archiver1.AddFile(unitat+'\facwin\'+emp_act+'\'+filelistbox1.Items[i]);
           fileListBox1.directory:=path_treball;
           end;

           if DBDAT9.Checked then     {PROVEED}
           begin
           Archiver1.AddFile(path_treball+'\PROVEED.DB');
           Archiver1.AddFile(path_treball+'\PROVEED.PX');
           end;

           if (DBDAT10.Checked)  then  {ALB. COMPRA/PEDIDO}
           begin
           fileListBox1.mask:='ALBM*.*';
              for i:=0 to FilelistBox1.Items.Count -1 do
              Archiver1.AddFile(path_treball+'\'+filelistbox1.Items[i]);
           end;

           if (DBDAT11.Checked) then 	 {FRA. RECIBIDA}
           begin
           fileListBox1.mask:='FACM*.*';
              for i:=0 to FilelistBox1.Items.Count -1 do
              Archiver1.AddFile(path_treball+'\'+filelistbox1.Items[i]);
           end;

           if DBDAT12.Checked then     {P.G.C}
           begin
           Archiver1.AddFile(path_treball+'\SUBCTA.DB');
           Archiver1.AddFile(path_treball+'\SUBCTA.PX');
           Archiver1.AddFile(unitat+'\facwin\BALANCE.DB');
           Archiver1.AddFile(unitat+'\facwin\BTITULO.DB');
           Archiver1.AddFile(unitat+'\facwin\BDIARIO.DB');
           Archiver1.AddFile(path_treball+'\SUBDIARI.DB');
           end;

           if DBDAT14.Checked then     {Apuntes}
           begin
           Archiver1.AddFile(path_treball+'\DIARIO.DB');
           Archiver1.AddFile(path_treball+'\DIARIO.PX');
           Archiver1.AddFile(path_treball+'\SALDOS.DB');
           Archiver1.AddFile(path_treball+'\SALDOS.PX');
           end;

           if DBDAT16.Checked then     {Fórmules}
           begin
           fileListBox1.directory:=unitat+'\facwin\'+emp_act;
           fileListBox1.mask:='FOR*.*';
              for i:=0 to FilelistBox1.Items.Count -1 do
               Archiver1.AddFile(unitat+'\facwin\'+emp_act+'\'+filelistbox1.Items[i]);
           fileListBox1.directory:=path_treball;
           end;

     finally
     Archiver1.Close;
     end;

                Dgeneral.TIENDA.First;
          if CheckTPV.Checked then
            while not(Dgeneral.TIENDA.EOF) do
            begin
            Executa(Dgeneral.TIENDA.fieldbyname('EM_COD').asstring);
              Dgeneral.TIENDA.next;
            end;

  	Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconInformation);
	close;
   end    // Fi copia
   else
   begin                   // RESTAURAR Copia
   Label2.caption:=frm_general.caption;

       if pos('TPV',UPPERCASE(edPath.Text))<>0 then
       begin
          if (FrmTiendaSel.ShowModal<> mrOk) or (tie_act='') then
          exit
          else
          Label2.caption:='TPV '+Ms(78)+' '+tie_act;   //No tocar res d'aquesta linea
       end;

        button:= missatge(caption+' a '+label2.caption +' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2);

     if button<>6 then
     Exit;

          if pos('.MMM',UPPERCASE(edPath.Text))=0 then
          Missatge(Ms(433)+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconInformation)
          else
          begin
            BtnVer.Tag:=2;
	    CierraData(DGeneral);
            Bases.Database1.close;
            Bases.BALANCE.close;
            Bases.BDIARIO.close;
            Bases.BTITULO.close;
            Bases.EMPRESA.close;
            Bases.GIMPRES.close;
            Bases.AVISO.close;
            Bases.AVISOT.close;
            Bases.AVISOG.close;
            Bases.INTERNET.close;

	 	    with Archiver1 do
		    begin
		    FileName := edPath.Text;
		    ExtractPath := trim(path_treball);
		    Open;
		        try
		        ExtractFiles;
		        finally
	        	Close;
		        end;
		    end;
             Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconInformation);
             close;
          end;
  end;	  {Restaura}
end;


procedure TFrmCopias.Button1Click(Sender: TObject);
begin
if tipo=2  then
begin
   with OpenDialog1 do
   begin
        if Execute then
        edPath.Text := FileName;
    end;
end
else
  panel4.visible:=true;
end;


procedure TFrmCopias.Executa(emp1:string);
var
N:Integer;
hora,path_Desti:string;
begin
ProgressBar1.Position:=0;

    path_Desti:= unitat+'\FACWIN\'+emp_act+'\central\'+emp1+'\'+any_act;

      try
           if length(COPY(emp1,1,2))=1 then
           hora:='TPV0'+COPY(emp1,1,1)
           else
           hora:='TPV'+cOPY(emp1,1,2);

       Archiver1.FileName:=trim(edpath.text)+hora+copy(datetostr(date),1,2)+copy(datetostr(date),4,2);

       Hora:=timetostr(Time);
              if copy(hora,2,1)=':' then
              Hora:='0'+copy(hora,1,1)+copy(hora,3,2)
              else
              Hora:=copy(hora,1,2)+copy(hora,4,2);

       label2.caption:='TPV '+Ms(78)+' '+emp1;
       repaint;

       Archiver1.FileName:=Archiver1.FileName+hora+any_act+'.MMM';
       Archiver1.open;

          if Checkp.Checked then
          begin
            if (dgeneral.TIENDA.locate('EM_COD',emp1,[])) and (dgeneral.TIENDA.FieldByName('EM_MES').asboolean) then
            begin
            Archiver1.AddFile(path_desti+'\T34MES.DB');
            Archiver1.AddFile(path_desti+'\T34MES.PX');
            end;
          end;

          if checke.Checked then                      {Encargos/pedido/alm.}
          begin
          FileListbox1.Mask:=path_desti+'\T7*.*';
              for n:=0 to FileListbox1.Items.Count-1 do
              Archiver1.AddFile(path_desti+'\'+FileListbox1.items[n]);
          end;

          if Checkpr.Checked then                       {Presencia}
          begin
          Archiver1.AddFile(path_desti+'\T60PRES.db');
          Archiver1.AddFile(path_desti+'\T60PRES.PX');
          end;

          if Checkc.Checked then                         {Moviment/credit}
          begin
          Archiver1.AddFile(path_desti+'\T42MOV.db');
          Archiver1.AddFile(path_desti+'\T44CRE.DB');
          end;

          if Checkm.Checked then                         {mensajes}
          begin
          Archiver1.AddFile(unitat+'\FACWIN\'+emp_act+'\T90MEN.DB');
          Archiver1.AddFile(path_desti+'\T90MENL.DB');
          end;

          if CHecka.Checked then                         //APPCC
          begin
          Archiver1.AddFile(unitat+'\FACWIN\'+emp_act+'\T61APC1.DB');
          Archiver1.AddFile(path_desti+'\T61APC2.DB');
          Archiver1.AddFile(path_desti+'\T61APC3.DB');
          end;

          if checktic.Checked then
          begin
          FileListbox1.Mask:=path_desti+'\T2*.*';     { tiquets}
              for n:=0 to FileListbox1.Items.Count-1 do
              Archiver1.AddFile(path_desti+'\'+FileListbox1.items[n]);
          end;

    finally
    Archiver1.Close;
    end;
end;


procedure TFrmCopias.Archiver1ExtractFile(Sender: TObject;
  const FileEntry: TFileEntry; var DestPath: String; var Accept: Boolean);
begin
DestPath:=path_treball;
Nom:= uppercase( copy(Archiver1.CurrentFileEntry.Name,1,3));
Nom1:= uppercase( copy(Archiver1.CurrentFileEntry.Name,1,4));

if (copy(Nom,1,2)='G_') or (Nom='GIM') or (copy(Nom,1,2)='AV') Then
begin
if not DBDAT1.Checked then                  // Format documents/Avís/Agenda}
Accept:=False
else
DestPath:=unitat+'\facwin';
end;

if  (Nom='EMP') then  {emp.}
begin
if not DBDAT2.Checked then
Accept:=False
else
DestPath:=unitat+'\facwin';
end;

if (copy(Nom,1,2)='T2') then      //tpv
begin
  if not Checktic.Checked then
  Accept:=False
  else
  DestPath:=unitat+'\facwin\'+emp_act+'\central\'+tie_act+'\'+any_act;
end;

if (copy(Nom,1,2)='T7') then      //tpv
begin
  if not Checke.Checked then
  Accept:=False
  else
  DestPath:=unitat+'\facwin\'+emp_act+'\central\'+tie_act+'\'+any_act;
end;

if (Nom='T44') or  (Nom='T42') then      //tpv   mov./cred.
begin
  if not Checkc.Checked then
  Accept:=False
  else
  DestPath:=unitat+'\facwin\'+emp_act+'\central\'+tie_act+'\'+any_act;
end;

if (Nom='T60') then    //tpv   presencia
begin
  if not Checkpr.checked then
  Accept:=False
  else
  DestPath:=unitat+'\facwin\'+emp_act+'\central\'+tie_act+'\'+any_act;
end;

if (Nom='T90') then    //tpv missatge
begin
  if not Checkm.checked then
  Accept:=False
  else
   begin
     if uppercase(copy(Archiver1.CurrentFileEntry.Name,1,8))='T90MENL' then
     DestPath:=unitat+'\facwin\'+emp_act+'\central\'+tie_act+'\'+any_act
     else
     DestPath:=unitat+'\facwin\'+emp_act;
   end;
end;

if (Nom='T61') then    //tpv apcc
begin
  if not Checka.checked then
  Accept:=False
  else
   begin
     if uppercase(copy(Archiver1.CurrentFileEntry.Name,1,7))='T61APC1' then
     DestPath:=unitat+'\facwin\'+emp_act
     else
     DestPath:=unitat+'\facwin\'+emp_act+'\central\'+tie_act+'\'+any_act
   end;
end;

if (Nom='T49') or (Nom='T13') or (Nom='T54') then      //botigues
begin
  if not Checktie.Checked then
  Accept:=False
  else
  DestPath:=unitat+'\facwin\'+emp_act;
end;

if  (Nom='T34') then   //taules
begin
  if not DBDAT18.Checked then
  Accept:=False
  else
     if copy(label2.caption,1,3)='TPV' then
     DestPath:=unitat+'\facwin\'+emp_act+'\central\'+tie_act+'\'+any_act;
end;

if (Nom='T15') then
begin
  if not DBDAT18.Checked then
  Accept:=False
  else
  DestPath:=unitat+'\facwin\'+emp_act;
end;

if (Nom='TRA') or (Nom='T50') then
begin
  if not DBDAT19.Checked then
  Accept:=False
  else
  DestPath:=unitat+'\facwin\'+emp_act;
end;

  if (Nom='T41') or (Nom='T43') then
  if not DBDAT17.Checked then
  Accept:=False;

if (Nom='TIV') or (Copy(Nom,1,1)='G') and (Copy(Nom,1,2)<>'G_')	 and (Nom1<>'GIMP') then
  if not DBDAT3.Checked then       	{grups/IVA}
  Accept:=False;

if (Nom='ART') or (Nom='ENV') or (Nom='ALM') or (Nom='CON') or (Nom='T11') or (Nom='T32') then  {ARTICLES}
 if not DBDAT4.Checked then
 Accept:=False;

if (Nom='CLI') or (Nom='REP') or (Nom='VEH') or (Nom='FPA')
 or (Nom='BAN') or (Nom='PLA') then        			{CLIENTS}
begin
 if not DBDAT5.Checked then
 Accept:=False
 else
    if (Nom1='CLIT') then
    DestPath:=unitat+'\facwin\'+emp_act;
end;

if (Nom='ALB') and (Nom1<>'ALBM') or (Nom='ELA') or (Nom='CAR') then
  if not DBDAT6.Checked then     		       	       {ALB.VENDA}
  Accept:=False;

if (Nom='FAC') and (Nom1<>'FACM') and (Nom1<>'FACR') then
  if not DBDAT7.Checked then        			      {FACTURA VENDA}
  Accept:=False;


if (Nom1='FACR') then
begin
  if not DBDAT8.Checked then        			      {Cobros/Pagos}
  Accept:=False
  else
  DestPath:=unitat+'\facwin\'+emp_act;
end;

if (Nom='PRO') and not (DBDAT9.Checked)	then {Proveed}
Accept:=False;

if (Nom1='ALBM') and not (DBDAT10.Checked)  then	 {alb.compra}
Accept:=False;

if (Nom1='FACM') and not (DBDAT11.Checked) then	 {FRA. RECIBIDA}
Accept:=False;

if (Nom='SUB') and not (DBDAT12.Checked) then 	{P.G.C}
Accept:=False;

if (Nom='BAL') or (Nom='BTI') or (Nom='BDI')  then  {P.G.C}
begin
if not DBDAT12.Checked then
Accept:=False
else
DestPath:=unitat+'\facwin';
end;

if (Nom='DIA') and not (DBDAT14.Checked) then 	{APUNTE}
Accept:=False;

if (Nom='PRE') and not (DBDAT15.Checked) then 	{PREDE}
Accept:=False;

if (Nom='FOR') then
begin
if not (DBDAT16.Checked) then 	{Fórmula}
Accept:=False
else
DestPath:=unitat+'\facwin\'+emp_act;
end;

end;



procedure TFrmCopias.Archiver1FileProgress(Sender: TObject;
  Percent: Integer);
begin
ProgressBar1.Position:=Percent;
Application.ProcessMessages;
end;


procedure TFrmCopias.DirectoryListBox1Change(Sender: TObject);
begin
  with Sender as TDirectoryListBox do
    edPath.Text := Directory;
end;

procedure TFrmCopias.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (Ord(key) = 40) then
perform(wm_nextdlgctl,0, 0);
if (Ord(key) = 38) then
perform(wm_nextdlgctl,1,0);
end;

procedure TFrmCopias.FormActivate(Sender: TObject);
begin
   if tipo=1 then
   begin
    Caption:=Ms(175);
    Label1.caption:=Ms(302);
    BtnVer.hint := Ms(302);
     if Dgeneral.TIENDA.RecordCount=0 then
     begin
     CheckTpv.Checked:=False;
     CheckTpv.visible:=False;
     PAnel3.visible:=False;
     end;
   end
   else  //restaurar
   begin
   dBDAt1.Checked:=False;
   dBDAt2.Checked:=False;
   panel1.color:=$00FCE9E9;
   panel2.color:=$00FCE9E9;
   end;
end;



procedure TFrmCopias.CheckTpvClick(Sender: TObject);
begin
panel3.Visible:=CheckTpv.Checked;
end;

procedure TFrmCopias.CheckfacClick(Sender: TObject);
begin
panel5.Visible:=Checkfac.Checked;
end;

end.
