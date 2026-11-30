unit Empresas;

interface

uses Windows, Messages, Buttons, DBCtrls, StdCtrls, ComCtrls, ExtCtrls, Mask, Controls,
  Classes,Forms, DBTables, DB,SysUtils, DBEdate, Dbnum, Dialogs, ExtDlgs,
  DBEditConta ,Variants;

type
  TFrmEmpresa = class(TForm)
    Panel2: TPanel;
    Alta: TDBEdit;
    Edit1: TEdit;
    Label1: TLabel;
    DBEdit1: TDBEdit;
    DBEdit2: TDBEdit;
    DBEdit3: TDBEdit;
    DBEdit4: TDBEdit;
    DBEdit5: TDBEdit;
    DBEdit6: TDBEdit;
    DBEdit7: TDBEdit;
    DBEdit8: TDBEdit;
    DBEdit9: TDBEdit;
    Label2: TLabel;
    Label3: TLabel;
    Label4: TLabel;
    Label5: TLabel;
    Label6: TLabel;
    Label7: TLabel;
    DBEdit31: TDBEdit;
    Label10: TLabel;
    Label11: TLabel;
    Label8: TLabel;
    DBEdit10: TDBEdit;
    idioma: TRadioGroup;
    Label13: TLabel;
    UpDown1: TUpDown;
    Edit2: TEdit;
    Label17: TLabel;
    Label18: TLabel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    DBEdit11: TDBEdit;
    Label22: TLabel;
    PageControl1: TPageControl;
    TabDecimal: TTabSheet;
    Label16: TLabel;
    Label9: TLabel;
    Label14: TLabel;
    Label15: TLabel;
    DBComboBox3: TDBComboBox;
    DBComboBox2: TDBComboBox;
    DBComboBox5: TDBComboBox;
    TabConta: TTabSheet;
    Label28: TLabel;
    Label29: TLabel;
    Label30: TLabel;
    Label31: TLabel;
    Label32: TLabel;
    Bevel1: TBevel;
    DBNum1: TDBNum;
    DBEditDate1: TDBEditDate;
    DBEditDate2: TDBEditDate;
    DBEditDate3: TDBEditDate;
    DBEdit12: TDBEdit;
    Label33: TLabel;
    Panel1: TPanel;
    DBNum3: TDBNum;
    Dialog1: TOpenPictureDialog;
    BtnImagen: TSpeedButton;
    CheckNiv8: TCheckBox;
    Label27: TLabel;
    DBEditConta1: TDBEditConta;
    CheckCen: TDBCheckBox;
    CheckEnv: TDBCheckBox;
    DBComboBox4: TDBComboBox;
    Label34: TLabel;
    DBComboBox6: TDBComboBox;
    DBCheckBox1: TDBCheckBox;
    DBImpAlb: TDBCheckBox;
    DBComboBox7: TDBComboBox;
    Label19: TLabel;
    DBComboBox1: TDBComboBox;
    tpv: TTabSheet;
    DBPre: TDBCheckBox;
    Dbdev: TDBCheckBox;
    DBFac: TDBCheckBox;
    DBcom: TDBCheckBox;
    Label21: TLabel;
    DBReb: TDBCheckBox;
    Recibo: TDBLookupComboBox;
    Label23: TLabel;
    DBREAL: TDBCheckBox;
    DBEdit13: TDBEdit;
    Label12: TLabel;
    DBCL: TDBCheckBox;

    procedure control(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure Edit2Change(Sender: TObject);
    procedure Edit1Exit(Sender: TObject);
    procedure BtnHelpClick(Sender: TObject);
    procedure DBComboBox8Exit(Sender: TObject);
    procedure DBEdit10Enter(Sender: TObject);
    procedure BtnImagenClick(Sender: TObject);
    procedure DBNum2KeyPress(Sender: TObject; var Key: Char);

  private
    { Private declarations }
    pdf,stoc,tit_emp,any,pob_emp,dir_emp,cta,nom_emp,NomDSource,Real: string;
    cen,cpo_emp,pro_emp,cif_emp,te1_emp,te2_emp,te3_emp,sep,rebf,prev,dev,fac,com: string;
    env_v,impl,mail,imag,rebut,cand,cane,pve,pvd,fc_en,fc_de,copil: string;
    DSource: TDatasource;
    Camp: string;
    Taula: TTable;
    Lock,Ctrl,buscar1: Boolean;
    procedure Grabar;
   public
    { Public declarations }
  end;

var
    FrmEmpresa: TFrmEmpresa;

implementation

{$R *.DFM}
uses DataBases,Utils, Idiomas, GridEmp;


procedure TFrmEmpresa.control(Sender: TObject);
var
  repite:boolean;
begin
     if buscar1 then
     begin
     Ctrl:=true;
   	 edit2.enabled:=false;
     repite:=taula.locate(camp+';'+'em_any',vararrayof([edit1.text,edit2.text]),[locaseInsensitive]);
         if repite then
         begin
	     try
    	     taula.edit;
             except
  	     Missatge('Empresa '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
             lock:=true;
             end;
         end
         else
         {*********** Crear nuevo año ********}
         if missatge(Ms(219),Ms(105)+' '+edit2.text,application,mb_yesno +mb_iconexclamation)=mryes then
         begin
         todas:= missatge(Ms(469),Ms(105),application,mb_yesno +mb_iconexclamation);
         anyNou:= edit2.text;

    	 Taula.append;
         taula.FieldByName('em_PDF').asstring:=pdf;
	 Taula.fieldbyname('em_cta').asstring:=cta;
         taula.FieldByName('em_nom').asstring:=nom_emp;
         taula.FieldByName('em_tit').asstring:=tit_emp;
         taula.FieldByName('em_dir').asstring:=dir_emp;
         taula.FieldByName('em_pob').asstring:=pob_emp;
         taula.FieldByName('em_pro').asstring:=pro_emp;
         taula.FieldByName('em_pos').asstring:=cpo_emp;
         taula.FieldByName('em_dni').asstring:=cif_emp;
         taula.FieldByName('em_te1').asstring:=te1_emp;
         taula.FieldByName('em_te2').asstring:=te2_emp;
  	 taula.FieldByName('em_fax').asstring:=te3_emp;
	 taula.fieldbyname('em_idi').asInteger:=idioma.ItemIndex+1;
         taula.FieldByName('em_cane').asstring:=cane;
  	 taula.FieldByName('em_cand').asstring:=cand;
	 taula.FieldByName('em_pve').asstring:=pve;
  	 taula.FieldByName('em_pvd').asstring:=pvd;
  	 taula.FieldByName('em_Fcop').asstring:=rebut;
      	 taula.FieldByName('G_IMAG').asstring:=imag;
	 Taula.fieldbyname('EM_MAIL').Asstring:=mail;
	 Taula.fieldbyname('EM_ENV').Asstring:=env_v;
         Taula.FieldByName('EM_FCE').asstring:=fc_en;
  	 Taula.FieldByName('EM_FCD').asstring:=fc_de;
         Taula.fieldbyname('EM_ST').asstring:=stoc;
         Taula.fieldbyname('EM_IMPL').asstring:=impl;
         Taula.fieldbyname('EM_RL').asstring:=copil;
         Taula.fieldbyname('EM_CEN').asstring:=cen;
	 Taula.fieldbyname('EM_SEP').Asstring:=sep;
         Taula.fieldbyname('EM_REB').asstring:=rebf;
         Taula.fieldbyname('EM_PRE').asstring:=prev;
         Taula.fieldbyname('EM_DEV').asstring:=dev;
         Taula.fieldbyname('EM_FAC').asstring:=fac;
         Taula.fieldbyname('EM_COM').asstring:=com;
         Taula.fieldbyname('EM_REAL').asstring:=real;

             	if DBeditDate2.text='' then
		Taula.FieldByName('g_fei').asstring:='01/01/'+copy(Edit2.text,1,4);
		if DBeditDate3.text='' then
		Taula.FieldByName('g_fef').asstring:='31/12/'+copy(Edit2.text,1,4);
        perform(wm_nextdlgctl,0,0);
        end
        else
        begin
        taula.Locate(camp+';'+'em_any',vararrayof([edit1.text,any]),[locaseInsensitive]);
        edit2.text:=any;
          try
          Taula.edit;
          except
  	  Missatge(Ms(125)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
          lock:=True;
	  end;
   	 perform(wm_nextdlgctl,0,0);
        end;
   end;
end;



procedure TFrmEmpresa.FormActivate(Sender: TObject);
begin
NomDSource:='DataEmp';
DSource := (Bases.FindComponent(NomDSource) as TDataSource);
Taula := (DSource.DataSet as TTable);
Camp := (DSource.Dataset as TTable).Fields[0].FieldName;
Label27.caption:=Ms(380)+' '+Ms(424);
CheckEnv.Caption:=Ms(104);
Tabconta.Caption:=Ms(147);
Label32.caption:=Ms(172);
Label30.caption:=Ms(418);
Label28.caption:=Ms(401)+' '+Ms(239);
Label29.caption:=Ms(410);
Label33.caption:=Ms(419);
Label23.caption:=Ms(357)+' '+mS(407);
Label19.caption:=Ms(476);
Label21.caption:=Ms(588);
Dbcl.caption:='Generar '+Ms(609)+' a 0';


   Alta.DataSource := DSource;
   Alta.DataField := Camp;
    TabDecimal.caption:=Ms(249);
        Label1.Caption := Ms(0);
        Label2.Caption := 'Titular';
        Label3.Caption := Ms(37);
        Label4.Caption := Ms(39);
        Label5.Caption := Ms(40);
        Label6.Caption := Ms(41);
        Label7.Caption := Ms(42);
        Label10.Caption := Ms(119);
        Label11.Caption := Ms(38);
        Label13.Caption := Ms(216);
        Label9.Caption := Ms(200);
        Label15.Caption := Ms(278);
        Label16.Caption := Ms(202)+' '+uppercase(Ms(409));
	Label34.Caption := Ms(202)+' COMPRA';
        Label14.Caption := Ms(277);
	    caption:=Ms(119);
       checkNiv8.caption:=Ms(420);
       checkcen.caption:=Ms(11);
       DBImpAlb.caption:='Imprimir Linea '+Ms(200)+'/Dev. a 0';
       DBReb.caption:=Ms(477);
       DBPre.caption:=Ms(413)+'/'+Ms(587);
       DBdev.caption:=Ms(348);
       DBFac.caption:='Tiquet '+Ms(125)+' '+Ms(59);
       DBcom.caption:=Ms(460);
       DBReal.caption:='Revisar '+Ms(198)+' '+Ms(200)+' real';

   { El grid de GridEmp le envia el código, si es vacio Empresa Nueva}
	 edit1.text:=EmpNueva;
	 Ctrl:=False;        // caso encima el codigo poner un Nº y ESc
	 any:=formatDateTime('yyyy',date);

if edit1.text<>'' then
    begin
    buscar1:=true;
    edit1.enabled:=false;
    any:=AnyZoom;

    bases.empresa.Locate('em_cod'+';'+'em_any',vararrayof([edit1.text,any]),[locaseInsensitive]);

    idioma.Itemindex:=taula.FieldByName('em_idi').asinteger-1;
    edit2.text:=any;
       if Taula.fieldbyname('G_asia').Asstring='1' then
       checkNiv8.Checked:=False;

        pdf:=dbedit13.text;
	cta:=dbeditConta1.text;
	nom_emp:=dbedit31.text;
  	dir_emp:=dbedit2.text;
	pob_emp:=dbedit3.text;
  	tit_emp:=dbedit1.text;
 	cpo_emp:=dbedit4.text;
  	pro_emp:=dbedit5.text;
	cif_emp:=dbedit6.text;
 	te1_emp:=dbedit7.text;
   	te2_emp:=dbedit8.text;
	te3_emp:=dbedit9.text;
	cane:=dbcombobox5.text;
	cand:=dbcombobox1.text;
	pve:=dbcombobox2.text;
	pvd:=dbcombobox3.text;
	fc_en:=dbcombobox4.text;
  	fc_de:=dbcombobox6.text;
        stoc:=Taula.fieldbyname('EM_ST').asstring;
	rebut:=Taula.fieldbyname('em_fcop').Asstring;
	imag:=Taula.fieldbyname('G_IMAG').Asstring;
	mail:=Taula.fieldbyname('EM_MAIL').Asstring;
	sep:= Taula.fieldbyname('EM_SEP').Asstring;
	env_v:= Taula.fieldbyname('EM_ENV').Asstring;
        impl:= Taula.fieldbyname('EM_IMPL').Asstring;
        copil:=Taula.fieldbyname('EM_RL').asstring;
        cen:=Taula.fieldbyname('EM_CEN').asstring;
        rebf:=Taula.fieldbyname('EM_REB').asstring;
        prev:=Taula.fieldbyname('EM_PRE').asstring;
        dev:=Taula.fieldbyname('EM_DEV').asstring;
        fac:=Taula.fieldbyname('EM_FAC').asstring;
        com:=Taula.fieldbyname('EM_COM').asstring;
        real:=Taula.fieldbyname('EM_REAL').asstring;

    Edit2.setfocus;
    end
else
    begin
    edit1.enabled:=true;
    buscar1:=false;
   	Taula.Append;
    edit1.setfocus;
    end;
end;



procedure TFrmEmpresa.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);

if (key = #27) then
begin
key:=#0;
close;
end;
  if (key=#32) and (activeControl.name='Edit1')  then
  key:=#0;
end;



procedure TFrmEmpresa.Grabar;
var
button:integer;
begin
button:=0;
 if (trim(edit1.text)<>'') and (Ctrl=true) and (not lock) then
 button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconexclamation);
       if Button = 6 then
	   begin
   	   alta.text:=edit1.text;
       	   Taula.fieldbyname('em_idi').value:=idioma.ItemIndex+1;
           Taula.fieldbyname('em_any').Asstring:=edit2.text;
	if checkNiv8.Checked=False then
	 Taula.fieldbyname('G_asia').Asstring:='1'
        else
	 Taula.fieldbyname('G_asia').Asstring:='0';
       Taula.post;
      end
      else
      Taula.cancel;
end;



procedure TFrmEmpresa.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (Ord(key) =116 ) then
Panel1.visible:=not(Panel1.Visible);
end;


procedure TFrmEmpresa.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmEmpresa.FormClose(Sender: TObject; var Action: TCloseAction);
begin
    grabar;
        if taula.recordcount=0 then
        begin
	     action:=CaNone;
  		 missatge(Ms(209),Ms(105),application,mb_ok+mb_iconexclamation);
	     edit1.setfocus;
    	 end;
end;


procedure TFrmEmpresa.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #13 , #8]) then
key:=#0;
end;



procedure TFrmEmpresa.Edit2Change(Sender: TObject);
begin
if trim(edit2.text)='' then
edit2.text:=any;
end;



procedure TFrmEmpresa.Edit1Exit(Sender: TObject);
var
  repite:boolean;
begin
	if trim(Edit1.text)=''  then
        edit1.setfocus
	else
        if buscar1=false then   	{***** nova empresa *******}
        begin
	repite:= Taula.locate(camp,edit1.text,[locaseInsensitive]);
        Taula.append;
             if not repite then            //nueva Empresa
             begin
             idioma.Itemindex:=0;
             alta.text:=edit1.text;
             edit2.text:=formatDateTime('yyyy',date);
             Taula.FieldByName('em_cane').value:='7';
  	     Taula.FieldByName('em_cand').value:='2';
             Taula.FieldByName('EM_FCE').value:='7';
  	     Taula.FieldByName('EM_FCD').value:='4';
             Taula.FieldByName('em_pve').value:='7';
  	     Taula.FieldByName('em_pvd').value:='2';
  	     Taula.FieldByName('em_fcop').value:='6';
	     Ctrl:=true;
      		if DBeditDate2.text='' then
		Taula.FieldByName('g_fei').asstring:='01/01/'+copy(Edit2.text,1,4);
		if DBeditDate3.text='' then
		Taula.FieldByName('g_fef').asstring:='31/12/'+copy(Edit2.text,1,4);
      	     end
	     else
             begin
              missatge(Ms(127),Ms(105),application,mb_ok+mb_iconexclamation);
	      edit1.text:='';
              edit1.setfocus;
             end;
      end;
end;


procedure TFrmEmpresa.BtnHelpClick(Sender: TObject);
begin
Application.HelpCommand(help_context,HelpContext);
end;


procedure TFrmEmpresa.DBComboBox8Exit(Sender: TObject);
begin
pagecontrol1.activepage :=pagecontrol1.pages[pagecontrol1.activepage.pageindex+1];
pagecontrol1.setfocus;
end;


procedure TFrmEmpresa.DBEdit10Enter(Sender: TObject);
begin
close;
end;


procedure TFrmEmpresa.BtnImagenClick(Sender: TObject);
begin
   if Dialog1.execute then DbEdit12.Text:=dialog1.filename;
end;


procedure TFrmEmpresa.DBNum2KeyPress(Sender: TObject; var Key: Char);
begin
if (key<>'0') and (key<>'2') and (key<>#8) then
key:=#0;
end;



end.
