unit Articulo;

interface

{$WARN UNIT_PLATFORM OFF}

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, utils, Dbnum, Menus, buscar1,
  DBCGrids, ExtDlgs, DBGrids, DBEditConta, DBEdate, EditGrid, FileCtrl;

type
  TFrm_articulo = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Alta: TDBEdit;
    Edit1: TEdit;
    DBEdit2: TDBEdit;
    DBEdit3: TDBEdit;
    Label2: TLabel;
    Label3: TLabel;
    Label5: TLabel;
    Label7: TLabel;
    PageControl1: TPageControl;
    vendes: TTabSheet;
    Coste: TTabSheet;
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    Label24: TLabel;
    Grupo: TDBLookupComboBox;
    Label26: TLabel;
    DBalm: TDBLookupComboBox;
    Label28: TLabel;
    Label30: TLabel;
    DBNum12: TDBNum;
    Label31: TLabel;
    DBControl: TDBCheckBox;
    ComboIva: TDBLookupComboBox;
    ComboGrup: TDBLookupComboBox;
    Label33: TLabel;
    BtnCancel: TSpeedButton;
    Btnsalir: TSpeedButton;
    btnBuscar: Tbuscar1;
    Proveed: TTabSheet;
    Label38: TLabel;
    Panel6: TPanel;
    DBGrid3: TDBGrid;
    Panel7: TPanel;
    Label36: TLabel;
    Label43: TLabel;
    BtnCompra: TSpeedButton;
    BtnVenda: TSpeedButton;
    BtnTodo: TSpeedButton;
    Label45: TLabel;
    Panel5: TPanel;
    btnBorra: TSpeedButton;
    buscar11: Tbuscar1;
    DBGrid1: TDBGrid;
    BtnTools: TSpeedButton;
    BtnFab: TSpeedButton;
    TabTienda: TTabSheet;
    Panel8: TPanel;
    DBGrid2: TDBGrid;
    BtnCli: TSpeedButton;
    BtnBorC: TSpeedButton;
    buscar12: Tbuscar1;
    TabCos: TTabSheet;
    Panel1: TPanel;
    DBventa: TDBCheckBox;
    DBCompra: TDBCheckBox;
    DBEdit24: TDBEdit;
    Label23: TLabel;
    btnbuscar1: Tbuscar1;
    DBEditConta1: TDBEditConta;
    Label40: TLabel;
    btnBuscar2: Tbuscar1;
    DBEditConta5: TDBEditConta;
    Label44: TLabel;
    Panel4: TPanel;
    Label35: TLabel;
    DBEdit26: TDBEdit;
    Cargo: TCheckBox;
    Envasa: TCheckBox;
    Encargo: TCheckBox;
    DBNum14: TDBNum;
    Label37: TLabel;
    Label34: TLabel;
    DBEdit28: TDBEdit;
    BtnAnt: TSpeedButton;
    buscar14: Tbuscar1;
    BtnCop: TSpeedButton;
    Label39: TLabel;
    Panel11: TPanel;
    btnborraGrup: TSpeedButton;
    DBGrid4: TDBGrid;
    Panel10: TPanel;
    Label4: TLabel;
    Label8: TLabel;
    Label25: TLabel;
    Label6: TLabel;
    DBNum13: TDBNum;
    DBNum2: TDBNum;
    DBGrid5: TDBGrid;
    ARTPREU: TTable;
    ARTPREUNOMART: TStringField;
    ARTPREUNOMTARIFA: TStringField;
    DataArtpreu: TDataSource;
    DBNum1: TDBNum;
    DBNum3: TDBNum;
    DBReq: TDBCheckBox;
    tpv1: TTabSheet;
    Panel9: TPanel;
    DBcai: TDBLookupComboBox;
    Label27: TLabel;
    DBEdit25: TDBEdit;
    Label32: TLabel;
    DBEdit1: TDBEdit;
    Label9: TLabel;
    DBDiari: TDBCheckBox;
    Label20: TLabel;
    Btndes: TSpeedButton;
    Label10: TLabel;
    BtnVer: TSpeedButton;
    Label19: TLabel;
    DBst: TDBCheckBox;
    barras: TTabSheet;
    Panel12: TPanel;
    DBGrid6: TDBGrid;
    BtnBarra: TSpeedButton;
    Compost: TTabSheet;
    Panel13: TPanel;
    BtnMul: TSpeedButton;
    DBGrid7: TDBGrid;
    Panel14: TPanel;
    Image2: TImage;
    btnImagen: TSpeedButton;
    DBEdit5: TDBEdit;
    Imagen1: TOpenPictureDialog;
    Panel15: TPanel;
    Label11: TLabel;
    buscar15: Tbuscar1;
    DBEdit4: TDBEdit;
    Label12: TLabel;
    DBTpv: TDBCheckBox;
    DBPes: TDBCheckBox;
    DBlibre: TDBCheckBox;
    DBGfab: TDBLookupComboBox;
    Label13: TLabel;
    DBmod: TDBLookupComboBox;
    Label14: TLabel;
    Panel16: TPanel;
    DBFab: TDBCheckBox;
    buscar13: Tbuscar1;
    DBEdit27: TDBEdit;
    Label41: TLabel;
    DBNum17: TDBNum;
    Label42: TLabel;
    Label15: TLabel;
    DBEditDate1: TDBEditDate;
    ARTPREUART_COD: TIntegerField;
    ARTPREUART_TAR: TIntegerField;
    ARTPREUpv1: TFloatField;
    ARTPREUpv1s: TFloatField;
    ARTPREUdto1: TFloatField;
    ARTPREUben: TFloatField;
    ARTPREUpvi: TFloatField;
    ARTPREUpvis: TFloatField;
    ARTPREUdif: TFloatField;
    ARTPREUBENT: TFloatField;
    ARTPREUpv2: TFloatField;
    ARTPREUpv2s: TFloatField;
    ARTPREUdto2: TFloatField;
    ARTPREUpv3: TFloatField;
    ARTPREUpv3s: TFloatField;
    ARTPREUdto3: TFloatField;
    ARTPREUpv4: TFloatField;
    ARTPREUpv4s: TFloatField;
    ARTPREUdto4: TFloatField;
    ARTPREUpv5: TFloatField;
    ARTPREUpv5s: TFloatField;
    ARTPREUdto5: TFloatField;
    ARTPREUpv6: TFloatField;
    ARTPREUpv6s: TFloatField;
    ARTPREUdto6: TFloatField;
    ARTPREUpv7: TFloatField;
    ARTPREUpv7s: TFloatField;
    ARTPREUdto7: TFloatField;
    ARTPREUpv8: TFloatField;
    ARTPREUpv8s: TFloatField;
    ARTPREUdto8: TFloatField;
    ARTPREUpv9: TFloatField;
    ARTPREUpv9s: TFloatField;
    ARTPREUdto9: TFloatField;
    ARTPREUART_GRU: TIntegerField;
    ARTPREUART_CAI: TIntegerField;
    Traz1: TTabSheet;
    DBEdit6: TDBEdit;
    Label16: TLabel;
    DBEdit7: TDBEdit;
    Label17: TLabel;
    DBEdit8: TDBEdit;
    DBEdit9: TDBEdit;
    DBEdit10: TDBEdit;
    DBNum4: TDBNum;
    Label18: TLabel;
    Label21: TLabel;
    DBNum5: TDBNum;
    Label29: TLabel;
    DBEdit11: TDBEdit;
    BtnCom: TSpeedButton;
    DBEdit13: TDBEdit;
    Label46: TLabel;
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure Edit1Enter(Sender: TObject);
    procedure DBNum5Exit(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure btnOkClick(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure btnborraClick(Sender: TObject);
    procedure DBGrid1Enter(Sender: TObject);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1Exit(Sender: TObject);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBNavigator1Click(Sender: TObject; Button: TNavigateBtn);
    procedure btnBuscarClick(Sender: TObject);
    procedure btnBuscar1Click(Sender: TObject);
    procedure BtnCompraClick(Sender: TObject);
    procedure BtnToolsClick(Sender: TObject);
    procedure DBComboBox2KeyPress(Sender: TObject; var Key: Char);
    procedure DBComboBox2KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnFabClick(Sender: TObject);
    procedure DBGrid2Enter(Sender: TObject);
    procedure DBGrid2KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBGrid2KeyPress(Sender: TObject; var Key: Char);
    procedure BtnCliClick(Sender: TObject);
    procedure BtnBorCClick(Sender: TObject);
    procedure DBEdit28KeyPress(Sender: TObject; var Key: Char);
    procedure buscar13Click(Sender: TObject);
    procedure BtnAntClick(Sender: TObject);
    procedure buscar14Click(Sender: TObject);
    procedure BtnCopClick(Sender: TObject);
    procedure DBGrid1DrawColumnCell(Sender: TObject; const Rect: TRect;
      DataCol: Integer; Column: TColumn; State: TGridDrawState);
    procedure btnborraGrupClick(Sender: TObject);
    procedure DBNum13Exit(Sender: TObject);
    procedure DBGrid4Enter(Sender: TObject);
    procedure DBGrid4Exit(Sender: TObject);
    procedure DBGrid4KeyPress(Sender: TObject; var Key: Char);
    procedure ARTPREUBeforePost(DataSet: TDataSet);
    procedure DBGrid4DrawColumnCell(Sender: TObject; const Rect: TRect;
      DataCol: Integer; Column: TColumn; State: TGridDrawState);
    procedure ARTPREUPostError(DataSet: TDataSet; E: EDatabaseError;
      var Action: TDataAction);
    procedure DBGrid5Enter(Sender: TObject);
    procedure FormShow(Sender: TObject);
    procedure BtndesClick(Sender: TObject);
    procedure BtnBarraClick(Sender: TObject);
    procedure btnImagenClick(Sender: TObject);
    procedure BtnMulClick(Sender: TObject);
    procedure BtnVerClick(Sender: TObject);
    procedure DBGrid7KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBNum4Exit(Sender: TObject);
    procedure BtnComClick(Sender: TObject);
  private
    { Private declarations }
    Taula: TTable;
    Inter:Boolean;
    camp,hay_inci:string;
    pve,pvd:integer;
    procedure Grabar;
     procedure CalcBenefici;
     procedure Recalcula;
   public
    { Public declarations }
  end;

var
  Frm_articulo: TFrm_articulo;
  lock:boolean;	{ var. que hem diu si El client està bloquejat }
  Ini_editar,Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses Idiomas, UCrear, General, Cliente,DataBases, DmArticulo, DmGeneral,
  CtaCon,CtaFab, DmCompra, ArtCopi,ArtTexte, VerTexto;


procedure TFrm_articulo.control(Sender: TObject);
var
totalSt:real;
begin
if Ctrl then
Exit;

btnBuscar.enabled:=False;
Buscar14.enabled:=False;
   Ctrl:=true;
   lock:=false;
   buscar:=false;
TotalSt:=0;
 Tex_Nom:='';

   Taula.refresh;
        if trim(edit1.text)<>'' then
  	buscar:= Taula.locate('ART_COD',edit1.text, []);

   	Cargo.Checked:=False;
   	Encargo.Checked:=False;
   	Envasa.Checked:=False;

	if buscar then
	begin
  	Label33.Caption := EDit1.text;
        if Taula.fieldbyname('art_car').asstring='S' then
    	Cargo.Checked:=True;
        if Taula.fieldbyname('art_enc').asstring='S' then
    	Encargo.Checked:=True;
        if Taula.fieldbyname('art_env').asstring='S' then
    	Envasa.Checked:=True;
        Tex_Nom:=Taula.fieldbyname('ART_TEX').asString;
                try
                Image2.Picture.LoadFromFile (dbedit5.Text);
                except
                end;
            try                  // Carrega Stock Almacen
             Bases.queryCli.close;
             Bases.queryCli.sql.clear;
	     Bases.Querycli.Sql.add('select art_alm,art_st,g_des from artst,almacen');
             Bases.Querycli.Sql.add('where art_alm=almacen.g_cod and art_cod='+Edit1.text);
             Bases.Querycli.Sql.add('order by ART_ALM');
	     Bases.Querycli.open;
              while not Bases.Querycli.eof do
        	  begin
              TotalSt:=TotalSt+Bases.Querycli.fieldbyname('art_st').asfloat;
	      	  Bases.Querycli.next;
	    	  end;
               Label36.caption:=FloatToStr(TotalSt);

                     //Càrrega CODIS DE BARRES
                DArticulo.ARTIBAR.open;
                DArticulo.ARTIBAR.filter:=DArticulo.ARTIBAR.fieldbyname('ART_COD').FieldName+'='+Edit1.Text;

                     //Càrrega COMPOST
                DArticulo.ARTIM.open;
                DArticulo.ARTIM.filter:=DArticulo.ARTIM.fieldbyname('ART_COD').FieldName+'='+Edit1.Text;

                 //Càrrega TARIFES VENDA
                ARTPREU.open;
                ARTPREU.filter:=ARTPREU.fieldbyname('ART_COD').FieldName+'='+Edit1.Text;
                     Recalcula;

              	//Càrrega els proveidors
	       	DArticulo.artProv.open;
  	    	Darticulo.artProv.filter:=Darticulo.artProv.fields[0].FieldName+'='+Edit1.Text;
		Panel5.enabled:=True;
            	{ Càrrega els clients}
	       	DArticulo.artcli.open;
  	    	Darticulo.ARTCLI.filter:=Darticulo.ARTCLI.fields[0].FieldName+'='+Edit1.Text;
		Panel8.enabled:=True;
	     Taula.edit;
           except
           begin
	      Missatge(Ms(94)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
              lock:=True;
           end;
          end;
	end
	else
	begin
   	// nuevo articulo
	  Label33.Caption := '';
	  Panel5.enabled:=False;
	  Panel8.enabled:=False;

	  Taula.Append;
	  Bases.tiva.first;
	  DGeneral.Gart.first;
	  DGeneral.gProd.first;


      Taula.fieldbyname('art_mod').asstring:=Dgeneral.GTIPO.Fields[0].asString;
      Taula.fieldbyname('art_Tpv').asstring:=Dgeneral.Gcaja.Fields[0].asString;
      Taula.fieldbyname('art_gru').asstring:=Dgeneral.Gart.Fields[0].asString;
      Taula.fieldbyname('art_prod').asstring:=Dgeneral.GProd.Fields[0].asString;
      Taula.fieldbyname('art_iva').asstring:=Bases.Tiva.Fields[0].asString;
      Taula.fieldbyname('art_st').asBoolean:=True;
      Taula.fieldbyname('art_std').asBoolean:=True;
      Taula.fieldbyname('art_tip').asBoolean:=True;
      Taula.fieldbyname('art_tipc').asBoolean:=False;
      pagecontrol1.activepage := pagecontrol1.pages[0];
   end;

Label11.Caption:=Tex_nom;

   if hay_inci<>'' then
   begin
   pagecontrol1.activepage := pagecontrol1.pages[4];
   Dbgrid5.setfocus;
   end;
end;


procedure TFrm_articulo.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);

    	if (key = #27) then
	begin
	  if not Ctrl then
    	  close
	  else
    	  Grabar;
	end;
end;


procedure TFrm_articulo.Grabar;
var
num:string;
button:integer;
begin
button:=0;
keypreview:=True;

      if (Ctrl) and not(lock) and (trim(dbedit3.Text)<>'') then
      begin
         if Inter then
         button:=6
         else
         button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion);
      end;

   	if Button= 6 then
        begin
        num:=Edit1.text;
           if (buscar=false) and (num='') then
    	   begin
	   dGeneral.ARTICULO.Refresh;
  	   dGeneral.ARTICULO.last;
    	   num:=inttostr(dGeneral.ARTICULO.FieldByName('art_cod').asinteger+1);
           	if length(num)>6 then
                begin
                missatge('Error '+Ms(0)+' >6',Ms(105),application,mb_ok +mb_iconHand);
	        button:=0;
                end;
           end;

	   if Button= 6 then
           begin
           alta.text:=num;
           Label33.Caption := num;

           Taula.FieldByName('ART_TEX').AsString:=Tex_Nom;

      	    if Taula.FieldByName('ART_CODP').asstring='' then
	    Taula.fieldbyname('art_codp').asstring:=num;

            if Taula.FieldByName('ART_ENVA').asstring='' then {Equiv. Stock}
	    Taula.fieldbyname('ART_ENVA').asstring:=num;

      	    if (Taula.FieldByName('ART_BAR').asstring='') and not (buscar) then
	    Taula.fieldbyname('ART_BAR').asstring:=num;

	    if Cargo.Checked then
    	    Taula.fieldbyname('art_car').asstring:='S'
            else
    	    Taula.fieldbyname('art_car').asstring:='N';

   	    if Encargo.Checked then
    	    Taula.fieldbyname('art_enc').asstring:='S'
            else
    	    Taula.fieldbyname('art_enc').asstring:='N';

            if Envasa.Checked then
    	    Taula.fieldbyname('art_env').asstring:='S'
            else
    	    Taula.fieldbyname('art_env').asstring:='N';

	    if dbAlm.keyvalue=0 then
    	    Taula.fieldbyname('art_alm').asstring:='0';
            if (DbeditConta1.Text='') or  (length(DbeditConta1.Text)<9) then
	    DbeditConta1.Text:='700000000';
            if (DbeditConta5.Text='') or  (length(DbeditConta5.Text)<9) then
	    DbeditConta5.Text:='708000000';

            if Taula.FieldByName('ART_BLC').asstring='' then
	    Taula.fieldbyname('ART_BLC').asstring:='0';

	    Taula.post;
                                 { Crea les Subcomptes }
            Dgeneral.GrabarConta(Taula,Taula.fieldbyname('art_cta').asString);
            Dgeneral.GrabarConta(Taula,Taula.fieldbyname('art_va').asString);

                if (buscar) and (Taula.fieldbyname('art_baj').asString<>'') then
                begin
                DArticulo.artProv.first;
                        while not (DArticulo.artProv.eof) and ( DArticulo.artProv.fieldbyname('ART_COD').asstring=Edit1.text) do
                        begin
                        DArticulo.artProv.EDIT;
                        DArticulo.artProv.fieldbyname('ART_BAJ').asstring:= Taula.fieldbyname('art_baj').asString;
                        DArticulo.artProv.Post;
                        DArticulo.artProv.next;
                        end;
                end;

           end;
        end;

      if button<>6 then
      Taula.cancel;

if (hay_inci<>'') then
begin
if button=6 then
frm_general.incide:='S';
close;
Exit;
end;

Taula.append;
    Ctrl:=False;
btnBuscar.enabled:=True;
Buscar14.enabled:=True;
Edit1.text:='';
Edit1.setfocus;
end;



procedure TFrm_articulo.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ord(key)=116) then
  if missatge('C.blats '+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
  Taula.FieldByName('ART_BL').AsString:='';


 if (ORD(key)=113) then
 begin
	 if (btnBuscar.enabled=True) then
    	 btnBuscarClick(Sender)
	 else
         begin
           if (DbeditConta1.Focused) or (DbeditConta5.Focused) then
    	   btnBuscar1Click(Sender)
           else
              if (DBEdit27.Focused) or (DBEdit13.Focused) then
              Buscar13Click(Sender);
         end;
 end;

if (ORD(key)=115) and  (Buscar14.enabled) then  //TECLA F4  buscar articles per proveïdor
buscar14.SearchBtnClick(Self);

if (Ord(key) = 40) and not (activecontrol is TDBlookupComboBox)
	    and not (activecontrol is TDBNum) then
perform(wm_nextdlgctl,0, 0);

if (Ord(key) = 38) and not (activecontrol is TDBlookupComboBox)
	    and not (activecontrol.name='Edit1')
	    and not (activecontrol is TDBNum) then
perform(wm_nextdlgctl,1,0);
end;




procedure TFrm_articulo.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrm_articulo.BtnAnularClick(Sender: TObject);
var
boton:integer;
begin
if (TRIM(Edit1.text)<>'') and  (buscar) and (Ctrl) then
begin
if Taula.fieldbyname('ART_TIE').asboolean then
Missatge(Ms(603), Ms(100), Application, mb_ok+mb_iconInformation);

boton:=missatge(Ms(94)+' '+edit1.text+' '+DBEdit3.Text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2);
 	     if boton=6  then
    	     begin
              	if (dGeneral.ArtSt.Locate('ART_COD',Edit1.text,[]))     {ESTA ACTIU}
                or (Darticulo.Artprov.Locate('ART_COD',Edit1.text,[]))
                or (Darticulo.ARTCLI.Locate('ART_COD',Edit1.text,[]))
                 or (Darticulo.ARTIBAR.Locate('ART_COD',Edit1.text,[]))
                 or (Darticulo.ARTIM.Locate('ART_COD',Edit1.text,[]))
                 or (Dgeneral.ARTPREU.Locate('ART_COD',Edit1.text,[]))
                 or (Dgeneral.TPVCONF.Locate('TPV_ART',Edit1.text,[])) then
	        Missatge( Ms(491), Ms(113), Application, mb_ok+mb_iconHand)
	        else
                begin
                Taula.delete;
                Taula.append;
                Edit1.text:='';
		Ctrl:=False;
           	btnBuscar.enabled:=True;
              	Buscar14.enabled:=True;
               Edit1.setfocus;
               end;

            end;
	end;
end;


procedure TFrm_articulo.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 dbedit2.setfocus
 else
 begin
  DArticulo.ARTIM.close;
  DArticulo.ARTIBAR.close;
  ARTPREU.close;
  Darticulo.artprov.close;
  darticulo.ARTCLI.close;
 Bases.Querycli.Sql.clear;
 label36.caption:='0';
 Inter:=False;
 Panel5.enabled:=False;
 Panel8.enabled:=False;
 end;
end;


procedure TFrm_articulo.DBNum5Exit(Sender: TObject);
begin
pagecontrol1.activepage :=pagecontrol1.pages[pagecontrol1.activepage.pageindex+1];
pagecontrol1.setfocus;
end;


procedure TFrm_articulo.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrm_articulo.FormCreate(Sender: TObject);
begin
AbreData( TDArticulo,DArticulo);

camp:= BuscaTarAct(datetostr(date));
dbgrid5.Columns[1].fieldname:='PV'+camp;
dbgrid5.Columns[2].fieldname:='PV'+camp+'s';

dbgrid4.Columns[1].fieldname:='PV'+camp;    //preus
dbgrid4.Columns[2].fieldname:='PV'+camp+'s';
dbgrid4.Columns[3].fieldname:='DTO'+camp;

dbgrid6.Columns[0].title.caption:=Ms(48);
dbgrid7.Columns[1].title.caption:=Ms(2);
dbgrid7.Columns[2].title.caption:=Ms(200);

dbgrid4.Columns[2].title.caption:=Ms(85);
dbgrid4.Columns[3].title.caption:=Ms(49);

dbgrid5.Columns[2].title.caption:=Ms(85);
dbgrid5.Columns[3].title.caption:='% Ben.';
dbgrid5.Columns[4].title.caption:=Ms(202)+' Ideal';
dbgrid5.Columns[5].title.caption:='Ideal +IVA';
dbgrid5.Columns[7].title.caption:=Ms(252);

dbgrid2.Columns[0].title.caption:=Ms(78);
dbgrid2.Columns[1].title.caption:=Ms(36);
dbgrid2.Columns[2].title.caption:=Ms(417);

dbgrid1.Columns[1].title.caption:=Ms(36);
dbgrid1.Columns[2].title.caption:=Ms(2)+' '+Ms(94);
dbgrid1.Columns[5].title.caption:=Ms(49);
dbgrid1.Columns[4].title.caption:=Ms(202);
dbgrid1.Columns[6].title.caption:=Ms(496);
dbgrid1.Columns[7].title.caption:=Ms(499);
dbgrid1.Columns[8].title.caption:=Ms(200);
dbgrid1.Columns[9].title.caption:=Ms(62);

dbgrid3.Columns[1].title.caption:=Ms(2);

   Taula := DArticulo.Articulo;
BtnBuscar.Datasource:= DArticulo.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(94));
BtnBuscar.Camps.Add('+1 '+Ms(83));
BtnBuscar.Camps.Add('+2 '+Ms(34));
BtnBuscar.Camps.Add('+46 '+Ms(197)+' '+Ms(498));

BtnBuscar.Field := Taula.Fields[2];


Buscar15.Datasource:= DArticulo.DataArt;
Buscar15.Camps.Add('+0 '+Ms(94));
Buscar15.Camps.Add('+2 '+Ms(34));
Buscar15.Field := Taula.Fields[1];
                                
BtnBuscar1.Datasource:= DGeneral.Datacuenta;
	BtnBuscar1.Camps.Add('+0 '+Ms(380));
   	BtnBuscar1.Camps.Add('+1 '+Ms(36));
   	BtnBuscar1.Camps.Add('+2 '+Ms(2));
BtnBuscar1.Field := DGeneral.cuenta.Fields[1];

Buscar11.Datasource:=DGeneral.DATAProv;
Buscar11.Camps.Add('+0 '+Ms(94));
Buscar11.Camps.Add('+1 '+Ms(36));
Buscar11.Field :=DGeneral.Proveed.Fields[1];

Buscar12.Datasource:=DGeneral.DataCli;
Buscar12.Camps.Add('+0 '+Ms(0));
Buscar12.Camps.Add('+1 '+Ms(36));
Buscar12.Field :=DGeneral.CLIENTES.Fields[1];

Buscar13.Datasource:=Dgeneral.DataFor;
Buscar13.Camps.Clear;
Buscar13.Camps.Add('+0 '+Ms(0));
Buscar13.Camps.Add('+1 '+Ms(2));
Buscar13.Field := Dgeneral.FORCAB.Fields[1];

Buscar14.Datasource:=Dgeneral.DatartProv;
Buscar14.Camps.Clear;
Buscar14.Camps.Add('+0 '+Ms(94));
Buscar14.Camps.Add('+2 '+Ms(284));
Buscar14.Camps.Add('+4 '+Ms(2));
Buscar14.Camps.Add('+3 '+Ms(202));
Buscar14.Field := Dgeneral.ARTPROV.Fields[4];

   	pvd:=bases.empresa.fieldbyname('em_pvd').asinteger;
  	pve:=bases.empresa.fieldbyname('em_pve').asinteger;

Compost.caption:=Ms(511)+' TPV';
label11.Caption:='';
BtnVer.caption:=Ms(367)+#13+Ms(173);
vendes.caption:='Tarifa '+Ms(409);
Traz1.caption:=Ms(617);
label16.caption:=Ms(618);
label18.caption:=Ms(458);
label17.caption:=Ms(34);
label21.caption:=Ms(619);

    Ctrl:=false;
    caption:=Ms(101);
    pagecontrol1.activepage := pagecontrol1.pages[0];
    proveed.caption:=Ms(284);
    Dbventa.caption:=Ms(409);
    BtnTools.Hint:=Ms(373);
    BtnCli.Hint:=Ms(373);

    	edit1.text:='';
        Tabtienda.caption:='CC '+Ms(78);
        Tabcos.caption:=Ms(62)+' '+Ms(94);

Label13.Caption := Ms(523);
Label14.Caption := Ms(524);
Label12.Caption := Ms(514);
DBdiari.Caption :='Stock '+Ms(359);
Label10.Caption := Ms(505);
Label19.Caption := Ms(346);
Tpv1.Caption :=Ms(12)+'TPV';
Label32.Caption := Ms(0)+' Equiv. Stock';
Label27.Caption := Ms(316);
Label42.Caption := Ms(458);
Label39.Caption :=Ms(197)+' '+Ms(498);
Label9.Caption := Ms(504);

	Label25.Caption :=Ms(62)+' Compra';
        Dblibre.caption:=Ms(445);
        DbPes.caption:=Ms(458);
        dbst.caption:=Ms(293);
       	barras.Caption := Ms(48)+' TPV';
	Label35.Caption :=Ms(256);
	Label33.Caption := '';
        Label1.Caption := Ms(0);
        Label2.Caption := Ms(33);
        Label3.Caption := Ms(34);
	Label37.Caption := MS(344)+' General';
        Label5.Caption := Ms(64);
        Label6.Caption := Ms(62)+' '+Ms(409);
       	Label23.Caption := Ms(48);
       	Label26.Caption := Ms(60);
      	Label28.Caption := Ms(72);
       	Label38.Caption := 'Stock Total';
       	Label31.Caption := 'Stock '+Ms(341);
	Label40.Caption := Ms(380)+' '+Ms(409);
	Label44.Caption := Ms(201)+' '+Ms(409);
       	Label43.Caption := Ms(94)+' de';
        DbFab.Caption:=Ms(94)+' de '+ Ms(343);
	label45.caption:=Ms(228);
        Cargo.caption:=Ms(327);
        Encargo.caption:=Ms(329);
        Envasa.caption:=Ms(328);
    	BtnVenda.Hint := Ms(409)+' Alt-V';
        Btntodo.Hint:=Ms(228)+' Alt-T';
      	BtnBorra.Hint:= Ms(177)+Ms(284);
      	BtnBorC.Hint:= Ms(177)+Ms(78);
        BtnAnular.Hint:= Ms(177)+Ms(94)+' Alt-B';
      	BtnCancel.Hint :=Ms(287)+' Alt-C';

if DGeneral.Gart.RecordCount=0 then
begin
DGeneral.Gart.append;
DGeneral.Gart.fieldbyname('G_COD').asstring:='1';
DGeneral.Gart.fieldbyname('G_DES').asstring:='GENERAL';
DGeneral.Gart.Post;
end;

if DGeneral.GProd.RecordCount=0 then
begin
DGeneral.GProd.append;
DGeneral.GProd.fieldbyname('G_COD').asstring:='1';
DGeneral.GProd.fieldbyname('G_DES').asstring:='GENERAL';
DGeneral.GProd.Post;
end;
   Taula.append;
end;


procedure TFrm_articulo.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DArticulo);
Action:=CaFree;
end;


procedure TFrm_articulo.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrm_articulo.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrm_articulo.btnborraClick(Sender: TObject);
begin
if darticulo.ARTPROV.fieldbyname('ART_PROV').asstring='' then
Exit;
  if missatge(Ms(0)+' '+dbgrid1.fields[0].asstring+' '+dbgrid1.fields[1].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
  Darticulo.Artprov.Delete;
end;


procedure TFrm_articulo.DBGrid1Enter(Sender: TObject);
begin
keypreview:=False;
if (Darticulo.Artprov.State<>dsInactive) and (Darticulo.Artprov.RecordCount=0) then
Darticulo.Artprov.append;
end;


procedure TFrm_articulo.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if (key=#13) then
begin
  if (Darticulo.ArTPROV.state=DsEdit) then
  Darticulo.ARTPROV.Post;

  if (Darticulo.ARTPROV.state=dsInsert) then    { Nueva línea proveedor }
  begin
  Darticulo.ARTPROV.Post;
  btntools.click;
  end;

    if dbgrid1.SelectedIndex=dbgrid1.FieldCount-1 then
    begin
    dbgrid1.SelectedIndex:=0;
    dbgrid1.Perform(wm_KeyDown,vk_down,0)
    end
    else
    begin
	if (dbgrid1.SelectedIndex=0) and (Darticulo.ARTPROV.fieldbyname('art_prov').asstring<>'') then
        dbgrid1.SelectedIndex:=2
        else
        dbgrid1.SelectedIndex:=dbgrid1.SelectedIndex+1;
    end;
end;
	if key=#27 then
	begin
	pagecontrol1.activepage :=pagecontrol1.pages[pagecontrol1.activepage.pageindex+1];
	pagecontrol1.setfocus;
	end;
end;


procedure TFrm_articulo.DBGrid1Exit(Sender: TObject);
begin
keypreview:=True;
(Sender as Tdbgrid).refresh;
end;


procedure TFrm_articulo.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 Buscar11.SearchBtnClick(Self);
end;


procedure TFrm_articulo.DBNavigator1Click(Sender: TObject;
  Button: TNavigateBtn);
begin
Taula.append;
end;


procedure TFrm_articulo.btnBuscarClick(Sender: TObject);
begin
    Taula.refresh;
    Taula.append;
    btnbuscar.SearchBtnClick(Self);
end;



procedure TFrm_articulo.btnBuscar1Click(Sender: TObject);
begin
     dgeneral.cuenta.refresh;
     btnbuscar1.SearchBtnClick(Self);
end;


procedure TFrm_articulo.BtnCompraClick(Sender: TObject);
begin
Tag:=(Sender as TSpeedButton).Tag;
label45.caption:=(Sender as TSpeedButton).Hint;
end;


procedure TFrm_articulo.BtnToolsClick(Sender: TObject);
begin
If Darticulo.ARTPROV.fieldbyname('ART_PROV').asstring='' then
Exit;
    if not (lock) then
    Darticulo.ARTPROV.Edit;
	   FrmCtaCon:=TFrmCtaCon.create(self);
	   with FrmCtaCon do
	   try
    	   caption:=Darticulo.ARTPROV.fieldbyname('ART_DES').asstring+
           	    ' - '+ Darticulo.ARTPROV.fieldbyname('RAZON').asstring;
           showmodal;
		if not (lock) then
		Darticulo.ARTPROV.Post;
	   finally
	   free;
	   end;
end;


procedure TFrm_articulo.DBComboBox2KeyPress(Sender: TObject;
  var Key: Char);
begin
key:=#0;
end;

procedure TFrm_articulo.DBComboBox2KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
key:=0;
end;

procedure TFrm_articulo.BtnFabClick(Sender: TObject);
begin
If Darticulo.ARTPROV.fieldbyname('ART_PROV').asstring='' then
Exit;
    if not (lock) then
    Darticulo.ARTPROV.Edit;

FrmCtaFab:=TFrmCtaFab.create(self);
with FrmCtaFab do
try
    caption:=Darticulo.ARTPROV.fieldbyname('ART_DES').asstring;
    showmodal;
        if not (lock) then
        Darticulo.ARTPROV.Post;
finally
free;
end;
end;


procedure TFrm_articulo.DBGrid2Enter(Sender: TObject);
begin
keypreview:=False;
  if (Darticulo.ARTCLI.State<>dsInactive) and (Darticulo.ARTCLI.RecordCount=0) then
  Darticulo.ARTCLI.append;
end;


procedure TFrm_articulo.DBGrid2KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 Buscar12.SearchBtnClick(Self);
end;


procedure TFrm_articulo.DBGrid2KeyPress(Sender: TObject; var Key: Char);
begin
if (key=#13) then
begin
  if (Darticulo.ARTCLI.state=DsEdit) then
  Darticulo.ARTCLI.Post;

 if (Darticulo.ARTCLI.state=dsInsert) then    { Nueva línea TIENDA }
 begin
 Darticulo.ARTCLI.Post;
 BtnCli.click;
 end;

     if dbgrid2.SelectedIndex=dbgrid2.FieldCount-1 then
     begin
     dbgrid2.SelectedIndex:=0;
     dbgrid2.Perform(wm_KeyDown,vk_down,0)
     end
     else
	if (dbgrid2.SelectedIndex=0) and (Darticulo.ARTCLI.fieldbyname('ART_CLI').asstring<>'') then
	dbgrid2.SelectedIndex:=2;
end;

        if key=#27 then
        begin
	pagecontrol1.activepage :=pagecontrol1.pages[pagecontrol1.activepage.pageindex+1];
	pagecontrol1.setfocus;
        end;
end;





procedure TFrm_articulo.BtnCliClick(Sender: TObject);
begin
If Darticulo.ARTCLI.fieldbyname('ART_CLI').asstring='' then
Exit;
    if not (lock) then
    Darticulo.ARTCLI.Edit;
	   FrmCtaCon:=TFrmCtaCon.create(self);
	   with FrmCtaCon do
	   try
           Panel1.Visible:=False;
           DBeditConta2.DataSource:= Darticulo.DataARTCLI;
           DBeditConta5.DataSource:= Darticulo.DataARTCLI;
    	   caption:=Darticulo.ARTICULO.fieldbyname('ART_DES').asstring+
           	    ' - '+ Darticulo.ARTCLI.fieldbyname('RAZON').asstring;
           DBCentro.Visible:=False;
           label57.Visible:=False;
           showmodal;
		if not (lock) then
		Darticulo.ARTCLI.Post;
	   finally
	   free;
	   end;
end;


procedure TFrm_articulo.BtnBorCClick(Sender: TObject);
begin
If darticulo.ARTCLI.fieldbyname('ART_CLI').asstring='' then
Exit;
  if missatge(Ms(0)+' '+dbgrid2.fields[0].asstring+' '+dbgrid2.fields[1].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
  Darticulo.ARTCLI.Delete;
end;



procedure TFrm_articulo.DBEdit28KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',DecimalSeparator, #8]) then
key:=#0;
end;


procedure TFrm_articulo.buscar13Click(Sender: TObject);
begin
buscar13.SearchBtnClick(Self);
end;



procedure TFrm_articulo.BtnAntClick(Sender: TObject);
begin
if not (Ctrl) and (label33.Caption<>'') and (Edit1.Focused) then
begin
Edit1.text:=label33.Caption;
perform(wm_nextdlgctl,0, 0);
end;
end;


procedure TFrm_articulo.buscar14Click(Sender: TObject);
begin
buscar14.SearchBtnClick(Self);
end;



procedure TFrm_articulo.BtnCopClick(Sender: TObject);
begin
if (Ctrl) or (Edit1.text<>'') then Exit;

FrmArtCopi:=TFrmArtCopi.create(self);
	   with FrmArtCopi do
	   try
           showmodal;
           finally
              if creaArt then
              Edit1.Text:= Edit11.text;
	   free;
	   end;
if Edit1.Text<>'' then
perform(wm_nextdlgctl,0, 0);
end;



procedure TFrm_articulo.DBGrid1DrawColumnCell(Sender: TObject;
  const Rect: TRect; DataCol: Integer; Column: TColumn;
  State: TGridDrawState);
begin
  if (DArticulo.ARTPROV.fieldbyname('ART_BAJ').asString<>'') then
  begin
  (Sender as TDBGrid).canvas.font.Color  := $00004EF0;
  (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
   end;
end;



procedure TFrm_articulo.btnborraGrupClick(Sender: TObject);
begin
if (ARTPREU.State=dsInactive) OR (Artpreu.RecordCount=0) then
Exit;
  if missatge(dbgrid1.fields[1].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
  ARTPREU.Delete;
end;


procedure TFrm_articulo.DBNum13Exit(Sender: TObject);
begin
Recalcula;
end;

procedure TFrm_articulo.Recalcula;
begin
if (ARTPREU.State=dsInactive) OR (Artpreu.RecordCount=0) then
Exit;

//Si canvia el preu cost recalcula totes les tarifes
ARTPREU.DisableControls;
ARTPREU.First;
while not ARTPREU.eof do
begin
ARTPREU.edit;
ARTPREU.post;
ARTPREU.next;
end;
 ARTPREU.First;
 ARTPREU.EnableControls;
end;






procedure TFrm_articulo.DBGrid4Enter(Sender: TObject);
begin
keypreview:=False;
end;



procedure TFrm_articulo.DBGrid4Exit(Sender: TObject);
begin
keypreview:=True;
end;


procedure TFrm_articulo.DBGrid4KeyPress(Sender: TObject; var Key: Char);
begin
if (key=#13) then
begin
if ((Sender as TDBGrid).Datasource.dataset.state=DsEdit)
OR ((Sender as TDBGrid).Datasource.dataset.state=dsInsert)  then
(Sender as TDBGrid).Datasource.dataset.post;

          if ((Sender as TDBGrid).SelectedIndex>=3) or ((Sender as TDBGrid).SelectedIndex=(Sender as TDBGrid).FieldCount-1) then
	  begin
          (Sender as TDBGrid).SelectedIndex:=0;
          (Sender as TDBGrid).Perform(wm_KeyDown,vk_down,0)
	  end
          else
         (Sender as TDBGrid).SelectedIndex:=(Sender as TDBGrid).SelectedIndex+1;
end;

if (key=#27) then
begin
pagecontrol1.activepage :=pagecontrol1.pages[pagecontrol1.activepage.pageindex+1];
pagecontrol1.setfocus;
end;

end;



procedure TFrm_articulo.CalcBenefici;
var
PVT,PV1,PvIn,pvdt,ideal:real;
begin
try
ideal:=0;
pvdt:=strtofloat(ARTPREU.fieldbyname('BEN').asstring);        {% Ben.}

              // Fa el càlcul  del % benefici a traves del preu tarifa
if (pvdt=0) and (strtofloat(DBnum13.Text)>0) then    { Beneficio = 0 }
begin
  if strtofloat(ARTPREU.fieldbyname('PV'+camp).asstring)<>0 then
  begin
     if not DbReq.Checked then      // Li suma l'iva al cost
     pvdt:= strtofloat(DBnum13.Text)+ (( strtofloat(DBnum13.Text) * strtofloat(ComboIva.text))/100)
     else
     pvdt:= strtofloat(DBnum13.Text);

  pvdt:= strtofloat( FloattostrF(pvdt,fffixed,10,5));
  pvdt:= 100 - ( ( pvdt *100) / (strtofloat(ARTPREU.fieldbyname('PV'+camp).asstring)) );  //Calcul per extreure el benefici
  pvdt:= strtofloat( FloattostrF(pvdt,fffixed,10,2));

  ARTPREU.fieldbyname('BEN').asFloat:=pvdt;
  end;
end;

if pvdt<>0 then
ideal:= (strtofloat(DBnum13.Text))/(100-pvdt)*100;

ideal:= strtofloat( FloattostrF(ideal,fffixed,12,5));
ideal:= strtofloat( FloattostrF(ideal,fffixed,12,pvd));
   { Preu ideal }
ARTPREU.fieldbyname('pvis').asFloat:=ideal;

   if DbReq.Checked then      { EL PREU IDEAL = PREU AMB IVA }
   PvIn:= ideal
   else
   begin                         { Preu ideal + càlcul d'IVA }
   PvIn:= ideal * (strtofloat(ComboIva.text) /100);
   PvIn:= PvIn + strtofloat( ARTPREU.fieldbyname('pvis').asstring);
   end;
  ARTPREU.fieldbyname('pvi').asstring:=FloattostrF(PvIn,fffixed,12,pvd);

             //Calcul diferencia
pvt:=strtofloat(ARTPREU.fieldbyname('pv'+camp).asstring);
pv1:=strtofloat(ARTPREU.fieldbyname('pvi').asstring);

ARTPREU.FieldByName('DIF').Asstring:= FloattostrF( (pvt-pv1),fffixed,12,pvd);

    pv1:= strtofloat(DBNUM13.text);
if  not DbReq.Checked then      { Si té R.Eq. suma  cost venta + IVA }
pv1:= pv1+ ( pv1 * ( strtofloat(comboIva.text)/100));
    pv1:= strtofloat( FloattostrF( pv1,fffixed,12,pvd));

ARTPREU.FieldByName('BENT').Asstring:= FloattostrF( (pvt-pv1),fffixed,12,pvd);
except
end;


end;




procedure TFrm_articulo.ARTPREUBeforePost(DataSet: TDataSet);
var
tiva:String;
siniva:real;
begin
if (ARTPREU.state=dsInsert) and (ARTPREU.fieldbyname('ART_TAR').asstring='')
or (ARTPREU.state=dsInsert) and (Edit1.text='') then
begin
 ARTPREU.cancel;
 sysutils.abort;
exit;
end;


if (ARTPREU.state=dsInsert) then
ARTPREU.fieldbyname('ART_COD').asstring:=Edit1.text;

ARTPREU.fieldbyname('BEN').asstring:=FormatNum(4,ARTPREU.fieldbyname('BEN').asstring,2,6);
ARTPREU.fieldbyname('PV'+camp).asstring:=FormatNum(4,ARTPREU.fieldbyname('PV'+camp).asstring,pvd,12);
ARTPREU.fieldbyname('PV'+camp+'S').asstring:=FormatNum(4,ARTPREU.fieldbyname('PV'+camp+'S').asstring,pvD,12);

  { calcula el preu sense Iva }
  if (ARTPREU.fieldbyname('PV'+camp).asstring<>'') and (ARTPREU.fieldbyname('PV'+camp).asstring<>'0') then
  begin
    if (ARTPREU.fieldbyname('PV'+camp+'S').asstring='')
       or  (ARTPREU.fieldbyname('PV'+camp+'S').asstring='0') then
    try
    dgeneral.ARTICULO.Locate('ART_COD',ARTPREU.fieldbyname('art_cod').asstring,[]);
     tiva:= dgeneral.ARTICULO.FieldByName('art_iva').asString;
	    if (tiva<>'') and (Bases.TIVA.Locate('G_Cod',tiva,[]) ) then
	    begin
	       tiva:=Bases.TIVA.FieldByName('tpci').asstring;
	       siniva:=(strtofloat(ARTPREU.fieldbyname('PV'+camp).asstring)/(100+strtoint(tiva))*100);
	    ARTPREU.fieldbyname('PV'+camp+'S').asstring:=FloatToStrF( siniva,ffFixed,12,pvd);
	    end;
    except
    end;
  end;

      { calcula el preu AMB Iva }
  if (ARTPREU.fieldbyname('PV'+camp+'S').asstring<>'') and (ARTPREU.fieldbyname('PV'+camp+'S').asstring<>'0') then
  begin
    if (ARTPREU.fieldbyname('PV'+camp).asstring='')
       or  (ARTPREU.fieldbyname('PV'+camp).asstring='0') then
    try
    dgeneral.ARTICULO.Locate('ART_COD',ARTPREU.fieldbyname('art_cod').asstring,[]);
     tiva:= dgeneral.ARTICULO.FieldByName('art_iva').asString;
	    if (tiva<>'') and (Bases.TIVA.Locate('G_Cod',tiva,[]) ) then
	    begin
	       tiva:=Bases.TIVA.FieldByName('tpci').asstring;

               siniva:=(ARTPREU.fieldbyname('PV'+camp+'s').asfloat)*(strtoint(tiva)/100);
               siniva:=ARTPREU.fieldbyname('PV'+camp+'s').asfloat+siniva;
    	    ARTPREU.fieldbyname('PV'+camp).asstring:=FloatToStrF( siniva,ffFixed,12,pvd);
	    end;
    except
    end;
  end;

CalcBenefici;
end;



procedure TFrm_articulo.DBGrid4DrawColumnCell(Sender: TObject;
  const Rect: TRect; DataCol: Integer; Column: TColumn;
  State: TGridDrawState);
begin
try
  if (ARTPREU.fieldbyname('DIF').asfloat<0) then
  begin
  (Sender as TDBGrid).canvas.font.Color  := ClREd;
  (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
   end;
except
end;

end;



procedure TFrm_articulo.ARTPREUPostError(DataSet: TDataSet;
  E: EDatabaseError; var Action: TDataAction);
begin
ARTPREU.cancel;
 sysutils.abort;
end;


procedure TFrm_articulo.DBGrid5Enter(Sender: TObject);
begin
keypreview:=False;
Dbgrid5.SelectedIndex:=3;
end;





procedure TFrm_articulo.FormShow(Sender: TObject);
begin
Edit1.Text:=frm_general.incide;
if edit1.Text<>'' then
begin
hay_inci:=edit1.Text;
control(Sender);
end;
end;



procedure TFrm_articulo.BtndesClick(Sender: TObject);
begin
if (TRIM(Edit1.text)='') or not (Buscar) then
Exit;

MostrarPAnt(TFrmMensa);
Label11.Caption:=Tex_nom;
end;


procedure TFrm_articulo.BtnBarraClick(Sender: TObject);
begin
if (Darticulo.ARTIBAR.State=dsInactive) OR (Darticulo.ARTIBAR.RecordCount=0) then
Exit;
  if missatge(dbgrid6.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
  Darticulo.ARTIBAR.Delete;
end;



procedure TFrm_articulo.btnImagenClick(Sender: TObject);
begin
   if Imagen1.execute then
   begin
   Image2.Picture.LoadFromFile (imagen1.filename);
   Taula.fieldbyname('ART_BMP').Asstring:=imagen1.filename;
   end;
end;



procedure TFrm_articulo.BtnMulClick(Sender: TObject);
begin
if (Darticulo.ARTIM.State=dsInactive) OR (Darticulo.ARTIM.RecordCount=0) then
Exit;
  if missatge(dbgrid7.fields[1].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
  Darticulo.ARTIM.Delete;
end;


procedure TFrm_articulo.BtnVerClick(Sender: TObject);
begin
if (TRIM(Edit1.text)='') or not (Buscar) then
Exit;

   FrmVerM:=TFrmVerM.create(self);
with FrmVerM do
try
BtnN5.Caption:=MS(290);
Panel2.Caption:= Taula.fieldbyname('art_des').Asstring;
        if DBEdit5.Text<>'' then
        tex_bmp:=DBEdit5.Text;
Panel5.visible:=False;
BtnN5.Caption:=uppercase(MS(7));
showmodal;
finally
free;
end;
end;



procedure TFrm_articulo.DBGrid7KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 Buscar15.SearchBtnClick(Self);
end;



procedure TFrm_articulo.DBNum4Exit(Sender: TObject);
begin
grabar;
end;

procedure TFrm_articulo.BtnComClick(Sender: TObject);
begin
Tex_Nom:='';
label11.Caption:='';
end;

end.


