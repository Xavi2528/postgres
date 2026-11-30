unit General;

interface

{$WARN UNIT_PLATFORM OFF}

uses
Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
Menus, ExtCtrls, Buttons, ComCtrls,utils, DB, ImgList, StdCtrls, EditGrid,
DBCtrls, ToolWin,DBGrids,qrprntr, quickrpt, qrextra, imMDIBkg, DBTables,
ShellApi,Variants, FileCtrl,Printers, qrpDatasetInterface,
qrdDatasetInterface_BDE, qrddlgs;

//, qrddlgs, qrexpr, qrpexpr;

const
 { clau per encriptar }
  Clave = 'silvia';
  l : integer = 0 ;
  t : integer = 106 ;

type
       TQRMDIPreviewInterface = class(TQRPreviewInterface)
  public
    function Show(AQRPrinter : TQRPrinter) : TWinControl; override;
//    function ShowModal(AQRPrinter : TQRPrinter): TWinControl; override;
  end;

  TFrm_General = class(TForm)
    MainMenu1: TMainMenu;
    Empresa: TMenuItem;
    Empresa1: TMenuItem;
    N1: TMenuItem;
    Salir: TMenuItem;
    miGeneral: TMenuItem;
    Clientes1: TMenuItem;
    miVentana: TMenuItem;
    miCascada: TMenuItem;
    miMosaicoVertical: TMenuItem;
    miMosaicoHorizontal: TMenuItem;
    miAyuda: TMenuItem;
    miAcercaDe: TMenuItem;
    miProd: TMenuItem;
    ToolBar1: TToolBar;
    Albaran: TSpeedButton;
    MantAlb: TSpeedButton;
    BtnFrasVenta: TSpeedButton;
    BtnArticle: TSpeedButton;
    BtnSubcta: TSpeedButton;
    BarraHint: TStatusBar;
    Series1: TMenuItem;
    miVenta: TMenuItem;
    Albaran1: TMenuItem;
    Albaran2: TMenuItem;
    N2: TMenuItem;
    Factura1: TMenuItem;
    miCompra: TMenuItem;
    miConta: TMenuItem;
    miUtil: TMenuItem;
    Albaran3: TMenuItem;
    albaran4: TMenuItem;
    Albaran5: TMenuItem;
    Articulo: TMenuItem;
    Articulo2: TMenuItem;
    N3: TMenuItem;
    Factura2: TMenuItem;
    Factura3: TMenuItem;
    Grupos1: TMenuItem;
    GFactu: TMenuItem;
    GProdu: TMenuItem;
    GArti1: TMenuItem;
    Gplantilla: TMenuItem;
    GCliente: TMenuItem;
    Fondo: TMenuItem;
    Ruta1: TMenuItem;
    Alm3: TMenuItem;
    N5: TMenuItem;
    N6: TMenuItem;
    Repres: TMenuItem;
    Repartidor1: TMenuItem;
    Vehiculo1: TMenuItem;
    Factu1: TMenuItem;
    Factu2: TMenuItem;
    Factu3: TMenuItem;
    Proveed: TMenuItem;
    Reparar1: TMenuItem;
    Formato1: TMenuItem;
    N7: TMenuItem;
    RegUsu: TMenuItem;
    Nformato: TMenuItem;
    NFormato1: TMenuItem;
    FormasP1: TMenuItem;
    Bancos1: TMenuItem;
    ivas1: TMenuItem;
    Produ1: TMenuItem;
    Produ2: TMenuItem;
    Produ3: TMenuItem;
    Costes1: TMenuItem;
    costes2: TMenuItem;
    Produ4: TMenuItem;
    Produ5: TMenuItem;
    Entrega1: TMenuItem;
    preus1: TMenuItem;
    Preus2: TMenuItem;
    articulo3: TMenuItem;
    cliente3: TMenuItem;
    Cobro1: TMenuItem;
    Repartidor: TMenuItem;
    Comision1: TMenuItem;
    Carga: TMenuItem;
    Compra2: TMenuItem;
    N9: TMenuItem;
    Compra3: TMenuItem;
    Alm1: TMenuItem;
    alm4: TMenuItem;
    alm5: TMenuItem;
    REbut2: TMenuItem;
    pgc: TMenuItem;
    pgc1: TMenuItem;
    pgc2: TMenuItem;
    pgc3: TMenuItem;
    Pgc4: TMenuItem;
    Pgc6: TMenuItem;
    Pgc7: TMenuItem;
    Pgc8: TMenuItem;
    Pgc9: TMenuItem;
    pgc5: TMenuItem;
    N10: TMenuItem;
    N11: TMenuItem;
    Bal1: TMenuItem;
    Bal2: TMenuItem;
    Bal3: TMenuItem;
    LisIva1: TMenuItem;
    LisIva3: TMenuItem;
    LisIva4: TMenuItem;
    LisIVa5: TMenuItem;
    diari1: TMenuItem;
    N14: TMenuItem;
    Analitica1: TMenuItem;
    Proy1: TMenuItem;
    Proy2: TMenuItem;
    Proy3: TMenuItem;
    Btnclien: TSpeedButton;
    N12: TMenuItem;
    btnPrede: TSpeedButton;
    N15: TMenuItem;
    Utils1: TMenuItem;
    utils2: TMenuItem;
    N16: TMenuItem;
    FraAlm2: TMenuItem;
    FraAlm4: TMenuItem;
    Btncompra: TSpeedButton;
    ListProv1: TMenuItem;
    Btnpago: TSpeedButton;
    Timer1: TTimer;
    Btnprov: TSpeedButton;
    PgcTras: TMenuItem;
    Proy0: TMenuItem;
    util1: TMenuItem;
    N4: TMenuItem;
    pgcs: TMenuItem;
    imMDIBkg1: TimMDIBkg;
    N13: TMenuItem;
    util2: TMenuItem;
    ListProv2: TMenuItem;
    FraAlm1: TMenuItem;
    fraAlm3: TMenuItem;
    ListIvad: TMenuItem;
    General1: TMenuItem;
    util3: TMenuItem;
    N17: TMenuItem;
    BtnConta: TSpeedButton;
    Mayor1: TMenuItem;
    BatchMove1: TBatchMove;
    Emp1: TMenuItem;
    N19: TMenuItem;
    pgc12: TMenuItem;
    Inf1: TMenuItem;
    Inf2: TMenuItem;
    inf3: TMenuItem;
    inf4: TMenuItem;
    Copias: TMenuItem;
    Resta: TMenuItem;
    cierre1: TMenuItem;
    Cierre2: TMenuItem;
    Label1: TLabel;
    N18: TMenuItem;
    Ayuda1: TMenuItem;
    ListEn: TMenuItem;
    N20: TMenuItem;
    librores: TMenuItem;
    ListIva5: TMenuItem;
    Prede: TMenuItem;
    ListPrede: TMenuItem;
    LisProv: TMenuItem;
    N22: TMenuItem;
    N23: TMenuItem;
    ConfRep: TMenuItem;
    EstFab: TMenuItem;
    N24: TMenuItem;
    N25: TMenuItem;
    BalPrev1: TMenuItem;
    N26: TMenuItem;
    aviso1: TMenuItem;
    TipoD: TMenuItem;
    N27: TMenuItem;
    Compra4: TMenuItem;
    N8: TMenuItem;
    N28: TMenuItem;
    Impresora1: TMenuItem;
    CliVen: TMenuItem;
    N29: TMenuItem;
    Form1: TMenuItem;
    Form2: TMenuItem;
    Form3: TMenuItem;
    N31: TMenuItem;
    Form6: TMenuItem;
    N30: TMenuItem;
    Pedido1: TMenuItem;
    Pedido2: TMenuItem;
    N32: TMenuItem;
    PlanCli1: TMenuItem;
    VerArt: TMenuItem;
    FArt: TMenuItem;
    FileListBox1: TFileListBox;
    Tel1: TMenuItem;
    Tel2: TMenuItem;
    N33: TMenuItem;
    GNomT: TMenuItem;
    Term1: TMenuItem;
    VerArt1: TMenuItem;
    Articulo4: TMenuItem;
    ArtSub: TMenuItem;
    Preus3: TMenuItem;
    N34: TMenuItem;
    Grupos2: TMenuItem;
    Mesas1: TMenuItem;
    Mov1: TMenuItem;
    Tienda: TMenuItem;
    Tienda1: TMenuItem;
    texte1: TMenuItem;
    Texte2: TMenuItem;
    Gfab1: TMenuItem;
    Gtipo: TMenuItem;
    N35: TMenuItem;
    GrupCai1: TMenuItem;
    Conf1: TMenuItem;
    Clie2: TMenuItem;
    ConfFtp: TMenuItem;
    Rec1: TMenuItem;
    Est1: TMenuItem;
    env1: TMenuItem;
    Mensa1: TMenuItem;
    tes1: TMenuItem;
    N36: TMenuItem;
    Comp1: TMenuItem;
    APPCC1: TMenuItem;
    tasca1: TMenuItem;
    Conft1: TMenuItem;
    Conf2: TMenuItem;
    N37: TMenuItem;
    infart1: TMenuItem;
    trab1: TMenuItem;
    Tes2: TMenuItem;
    desc: TMenuItem;
    hor1: TMenuItem;
    hors: TMenuItem;
    caixa1: TMenuItem;
    Mov2: TMenuItem;
    Caix1: TMenuItem;
    pres: TMenuItem;
    Presm: TMenuItem;
    cred: TMenuItem;
    Cli21: TMenuItem;
    N38: TMenuItem;
    men1: TMenuItem;
    N39: TMenuItem;
    clie1: TMenuItem;
    tic1: TMenuItem;
    Est2: TMenuItem;
    N40: TMenuItem;
    iva1: TMenuItem;
    util: TMenuItem;
    BorraZ: TMenuItem;
    env2: TMenuItem;
    EnviaF: TMenuItem;
    Mov: TMenuItem;
    Enc1: TMenuItem;
    ped1: TMenuItem;
    Alb1: TMenuItem;
    mensa: TMenuItem;
    N41: TMenuItem;
    BorraTar: TMenuItem;
    est3: TMenuItem;
    Alm11: TMenuItem;
    Pantalla1: TMenuItem;
    CajC: TMenuItem;
    N42: TMenuItem;
    RevC: TMenuItem;
    Dev1: TMenuItem;
    devol1: TMenuItem;
    Enc: TMenuItem;
    Abc: TMenuItem;
    Lst: TMenuItem;
    Baja1: TMenuItem;
    Entf: TMenuItem;
    Anual1: TMenuItem;
    Turno: TMenuItem;
    MZ1: TMenuItem;
    ConfT: TMenuItem;
    Ent2: TMenuItem;
    Bal4: TMenuItem;
    BtnSalir: TSpeedButton;
    BtnOAlb: TSpeedButton;
    BtnOPed: TSpeedButton;
    BtnPres: TSpeedButton;
    EntBlats: TMenuItem;
    BtnAlbv: TSpeedButton;
    BtnApc: TSpeedButton;
    LisLote: TMenuItem;
    BtnFab: TSpeedButton;
    BtnEti: TMenuItem;
    BtnAlm: TSpeedButton;
    LIsFac21: TMenuItem;
    ListTe: TMenuItem;
    LTraz1: TMenuItem;
    Btnlot: TSpeedButton;
    Presup1: TMenuItem;
    CrearQR2: TMenuItem;
    ReportDesignerDialog1: TReportDesignerDialog;
    QRDesignBDETableInterface1: TQRDesignBDETableInterface;
    QRDesignBDEQueryInterface1: TQRDesignBDEQueryInterface;

    procedure articlesClick(Sender: TObject);
    procedure clientsClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure EmpresaClick(Sender: TObject);
    procedure BtnSalirClick(Sender: TObject);
    procedure ProveedClick(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Timer1Timer(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure AlbaraClick(Sender: TObject);
    procedure facturasClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormDestroy(Sender: TObject);
    procedure BtnAyudaClick(Sender: TObject);
    procedure ConfiguraClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure miCascadaClick(Sender: TObject);
    procedure miMosaicoVerticalClick(Sender: TObject);
    procedure miMosaicoHorizontalClick(Sender: TObject);
    procedure BtnFrasVentaClick(Sender: TObject);
    procedure Albaran2Click(Sender: TObject);
    procedure GArti1Click(Sender: TObject);
    procedure GProduClick(Sender: TObject);
    procedure GFactuClick(Sender: TObject);
    procedure GplantillaClick(Sender: TObject);
    procedure GClienteClick(Sender: TObject);
    procedure FondoClick(Sender: TObject);
    procedure Series1Click(Sender: TObject);
    procedure Ruta1Click(Sender: TObject);
    procedure Vehiculo1Click(Sender: TObject);
    procedure albaran4Click(Sender: TObject);
    procedure ivas1Click(Sender: TObject);
    procedure Formato1Click(Sender: TObject);
    procedure NformatoClick(Sender: TObject);
    procedure Factura3Click(Sender: TObject);
    procedure Empresa1Click(Sender: TObject);
    procedure RepresClick(Sender: TObject);
    procedure Repartidor1Click(Sender: TObject);
    procedure Bancos1Click(Sender: TObject);
    procedure FormasP1Click(Sender: TObject);
    procedure Factu1Click(Sender: TObject);
    procedure Produ1Click(Sender: TObject);
    procedure Reparar1Click(Sender: TObject);
    procedure Entrega1Click(Sender: TObject);
    procedure preus1Click(Sender: TObject);
    procedure articulo3Click(Sender: TObject);
    procedure cliente3Click(Sender: TObject);
    procedure Albaran5Click(Sender: TObject);
    procedure Cobro1Click(Sender: TObject);
    procedure Rebut1Click(Sender: TObject);
    procedure Comision1Click(Sender: TObject);
    procedure RepartidorClick(Sender: TObject);
    procedure Compra2Click(Sender: TObject);
    procedure Compra3Click(Sender: TObject);
    procedure alm1Click(Sender: TObject);
    procedure alm5Click(Sender: TObject);
    procedure REbut2Click(Sender: TObject);
    procedure pgc1Click(Sender: TObject);
    procedure pgc5Click(Sender: TObject);
    procedure pgcsClick(Sender: TObject);
    procedure diari1Click(Sender: TObject);
    procedure Proy1Click(Sender: TObject);
    procedure Utils1Click(Sender: TObject);
    procedure RegUsuClick(Sender: TObject);
    procedure fraAlm1Click(Sender: TObject);
    procedure FraAlm3Click(Sender: TObject);
    procedure BtnpagoClick(Sender: TObject);
    procedure PgcTrasClick(Sender: TObject);
    procedure util1Click(Sender: TObject);
    procedure LisIva1Click(Sender: TObject);
    procedure Pgc4Click(Sender: TObject);
    procedure ListProv1Click(Sender: TObject);
    procedure Bal2Click(Sender: TObject);
    procedure util2Click(Sender: TObject);
    procedure util3Click(Sender: TObject);
    procedure BtnSubctaClick(Sender: TObject);
    procedure Emp1Click(Sender: TObject);
    procedure CopiasClick(Sender: TObject);
    procedure inf4Click(Sender: TObject);
    procedure miAcercaDeClick(Sender: TObject);
    procedure Ayuda1Click(Sender: TObject);
    procedure ListEnClick(Sender: TObject);
    procedure LisP1Click(Sender: TObject);
    procedure libroresClick(Sender: TObject);
    procedure LisProvClick(Sender: TObject);
    procedure ConfRepClick(Sender: TObject);
    procedure EstFabClick(Sender: TObject);
    procedure aviso1Click(Sender: TObject);
    procedure TipoDClick(Sender: TObject);
    procedure Compra4Click(Sender: TObject);
    procedure alm4Click(Sender: TObject);
    procedure Impresora1Click(Sender: TObject);
    procedure CliVenClick(Sender: TObject);
    procedure Form6Click(Sender: TObject);
    procedure Form2Click(Sender: TObject);
    procedure Form3Click(Sender: TObject);
    procedure Pedido1Click(Sender: TObject);
    procedure Pedido2Click(Sender: TObject);
    procedure PlanCli1Click(Sender: TObject);
    procedure Tel1Click(Sender: TObject);
    procedure Tel2Click(Sender: TObject);
    procedure GNomTClick(Sender: TObject);
    procedure Term1Click(Sender: TObject);
    procedure ArtSubClick(Sender: TObject);
    procedure preus3Click(Sender: TObject);
    procedure BtnAceptarClick(Sender: TObject);
    procedure Preus2Click(Sender: TObject);
    procedure Mesas1Click(Sender: TObject);
    procedure Mov1Click(Sender: TObject);
    procedure Tienda1Click(Sender: TObject);
    procedure Gfab1Click(Sender: TObject);
    procedure GtipoClick(Sender: TObject);
    procedure GrupCai1Click(Sender: TObject);
    procedure texte1Click(Sender: TObject);
    procedure Texte2Click(Sender: TObject);
    procedure Conf1Click(Sender: TObject);
    procedure ConfFtpClick(Sender: TObject);
    procedure Clie2Click(Sender: TObject);
    procedure env1Click(Sender: TObject);
    procedure trab1Click(Sender: TObject);
    procedure Mensa1Click(Sender: TObject);
    procedure Est1Click(Sender: TObject);
    procedure PresmClick(Sender: TObject);
    procedure Tes2Click(Sender: TObject);
    procedure tic1Click(Sender: TObject);
    procedure infart1Click(Sender: TObject);
    procedure Mov2Click(Sender: TObject);
    procedure env2Click(Sender: TObject);
    procedure Rec1Click(Sender: TObject);
    procedure BorraZClick(Sender: TObject);
    procedure EnviaFClick(Sender: TObject);
    procedure BorraTarClick(Sender: TObject);
    procedure Pantalla1Click(Sender: TObject);
    procedure tasca1Click(Sender: TObject);
    procedure Cli21Click(Sender: TObject);
    procedure Conft1Click(Sender: TObject);
    procedure Dev1Click(Sender: TObject);
    procedure AbcClick(Sender: TObject);
    procedure LstClick(Sender: TObject);
    procedure Baja1Click(Sender: TObject);
    procedure EntfClick(Sender: TObject);
    procedure TurnoClick(Sender: TObject);
    procedure MZ1Click(Sender: TObject);
    procedure ConfTClick(Sender: TObject);
    procedure Ent2Click(Sender: TObject);
    procedure BtnPresClick(Sender: TObject);
    procedure EntBlatsClick(Sender: TObject);
    procedure BtnAlbvClick(Sender: TObject);
    procedure BtnOPedClick(Sender: TObject);
    procedure BtnApcClick(Sender: TObject);
    procedure LisLoteClick(Sender: TObject);
    procedure BtnEtiClick(Sender: TObject);
    procedure BtnAlmClick(Sender: TObject);
    procedure LIsFac21Click(Sender: TObject);
    procedure LTraz1Click(Sender: TObject);
    procedure BtnlotClick(Sender: TObject);
    procedure CrearQR2Click(Sender: TObject);
  private
    { Private declarations }
       Mini,Entrat   : Boolean ;
       Altura  : Integer;
   procedure CapturaErrores( Sender: TObject ; e : Exception );
   procedure ValidaSesion;
   procedure ConfMenu(tip:Integer);
   procedure AppMessage( var Msg: TMsg; var Handled:Boolean);
   procedure VerAviso;
  public
    { Public declarations }
    TipPrev,Term,incide:string;
    Produc,Central:Integer;
    Pant_alb,hay_via,actual:boolean;
   procedure MostrarNoModal(Aclass:TformClass; Referencia:String);
   function VerCierre:Boolean;
   procedure BloqueaTerm;
  end;

var
  Frm_General: TFrm_General;


implementation

{$R *.DFM}
uses Articulo,idiomas, Cliente, GridEmp,Gimpreso,DataBases,DmContab,
     Fabricacio,Revisa, DmAlbara,Formato,TipoIva, Impres, Gfact,Gprod,
     Gart,GPlan,GClien,GSerie,Gruta,Galm, Fpago, Instalacio, ArtPreu, Orden,
     ALBARAN, AlbInci, ListAlb,UtilAlb, ListFacv, Grepres, Greparte , GBanco,
     MAlbaran, Gproveed, RepetirDia,Vehiculo,Dmgeneral,Ucrear,UtilArt,ListArt,
     ListaCli,QrPantalla, FactAlb, Repcobro, ImpriAlb,ListComi,ListVeh, Albcompra,
     ListAlbc,ListFacC,ActAlm,ActRec, ListAlm,Plangc, GConce, ListCta,
     Apuntes, Gproy,Prede,TrasCon,LisImpos,ListCompra, Balance, CanviaSub,
     Mayor, RepStock, copias,Copiard,InfAnu, EmpSiac,LisEnc, ListPago,
     LibResum, ListProv, TarEsp1, ConfRep, EstFabricacio, Telefono2, GTel,
     Avisos, TipDiario,DmCompra, GCliVen, ForGasto, Formula, ListFor,
     Pedido, ListAlbP,AlbPag, ListCobro, RepArtCompra, ConfPlan, GTarN,
     GTerm, SubArt, SelProv, AlbCop, Gcaixa, Mesas, TipoMov, Tienda, LisAlmV,
     TienSel, Gfab, Gtipo, TexSel, ArtConfPAnt,ConFtp,ClieCen, Turno, AccpOb,
     Enviar, Trabajador, Mensaje,InformeZ, PresModi, Tesoreria, ListVenta,
     ListMov,Recibe, BorraZ, Recibe1, BorraTar, Gpant, TextN, PanTsel, Alm2,
     ConsCli, Accp1, Accp2, BorraDev, ListAbc, RepArtc1, Baja,LisLote,
     ModiDes, ConfTar,PedVer,ListEti,EntFac1, Presencia,ValUsuari,BlatsCli,AlbOb,
     DgenCen, ListIrpf, LisTraz, LoteVenta, qrexpr, qrpexpr;


 //   , TrabSel, PedVer,   Moneda                            , EntFac
 // AlbPlan, AlbElab  { Hoja elaboración UNION PANADERA }
              {    UNION PANADERA

          AlbPlan in 'AlbPlan.pas'      // FrmAlbPlan,
          AlbElab in 'AlbElab.pas'      // FrmElab,
          ImpElab in 'ImpElab.pas'      // FrmImpEla,
          RepElab in 'RepElab.pas'      // QRepElab: TQuickRep,
          TrasElab in 'TrasElab.pas'    // FrmTrasElab,         }


function TQRMDIPreviewInterface.Show(AQRPrinter : TQRPrinter) : TWinControl;
begin
 Result := TFrmQrPant.CreatePreview(Application, AQRPrinter);
 TfrmQrPant(Result).Show;
end;


{
function TQRMDIPreviewInterface.ShowModal(AQRPrinter : TQRPrinter) : TWinControl;
begin
  Result := TFrmQrPant.CreatePreview(Application, AQRPrinter);
  TFrmQrPant(Result).ShowModal;
end;
 }


procedure TFrm_General.MostrarNoModal(Aclass: TFormClass; Referencia: String);
var
 I: Integer;
 F:Tform;
begin
LockWindowUpdate(Application.Handle);
try
   for I := Screen.FormCount - 1 downto 0 do
   if (Screen.Forms[I] is Aclass) and ((Screen.Forms[I]).Name=Referencia) then
   begin
       F:= Screen.Forms[I];
       F.windowState := wsNormal;
       F.BringToFront;
	   Exit;
   end;
       if Mini then
	   FondoClick(Self);
       F:=Aclass.Create(Application);
       F.name:=Referencia;
	      	if F.Height >290 then
	       	F.Top:=0;
	        if F.Width >530 then
	        F.Left:=0;
       F.Show;
finally
LockWindowUpdate(0);
end;
end;



procedure TFrm_General.ValidaSesion;
var
NumComp,NumAct:String;
Numcomp1,Numen:real;
f,l,cont,n:Integer;
begin
Entrat:=True;
        if not Bases.ComprovarCodi then  	 {Archivo Seguridad}
        begin
        NumAct:=Bases.Code.Fieldbyname('Em_con').asstring;
        NumComp:=Bases.Monitor.Fieldbyname('M_CO').asstring;

        if NumAct='' then
        NumAct:='0'
        else
        NumAct:=Decript(NumAct,Clave);

        if NumComp='' then
	NumComp:='0'
        else
        NumComp:=Decript(NumComp,Clave);

  	        // Activa el contador
	        try
	        Numen:=strtofloat(NumAct);
	        except
	        Numen:=10;
	        end;
               	    try
        	    NumComp1:=strtofloat(NumComp);
		    except
	            NumComp1:=20;
		    end;

     if Numen<>NumComp1 then
     Numen:=30;
                 if (30-Numen>0) then
                 begin
	              Missatge('Programa de DEMOSTRACION, Le quedan '+Floattostr(30-Numen),'SIAC - Tel. 93 844 25 28  E-Mail:siac@facpawin.com',Application, mb_ok+mb_iconInformation);
	          if (30-Numen<10) then
        	  Missatge('Está llegando al final de esta DEMOSTRACION, Le quedan '+Floattostr(30-Numen),'SIAC - Teléfono PEDIDOS 93 844 25 28',Application, mb_ok+mb_iconHand);
                 end;

	        if 30-Numen=0 then
	        begin       //fin de la demo
                    for n:=0 to MainMenu1.items.count-3 do
                    MainMenu1.Items[n].enabled:=False;
        	  Missatge('PARA MAS INFORMACION LLAME A SIAC Teléfono (93) 844.25.28 E_MAIL :siac@facpawin.com', 'LA DEMOSTRACION DEL PROGRAMA FACWIN A FINALIZADO !',Application, mb_ok+mb_iconExclamation);
                ToolBar1.enabled:=False;
                Exit;
                end
                else
                begin
	 	Bases.Code.Edit;
		Bases.Code.fieldbyname('EM_dni').asstring:='';
  		Bases.Code.fieldbyname('EM_COD').asstring:='';
                     Numen:=Numen+1;
		Bases.Code.Fieldbyname('Em_con').asString:=Encript( floattostr(Numen),CLave);
	   	Bases.Code.Post;
                   Bases.Monitor.Edit;
		   Bases.Monitor.Fieldbyname('M_CO').asString:=Encript( floattostr(Numen),CLave);
		   Bases.Monitor.Post;
                end;
        end
        else      {Hay codigo de seguridad}
            begin

            try   //Fecha caducidad
              if (Bases.Monitor.fieldbyname('M_NU').asstring<>'') and (date>strtodate(Bases.Monitor.fieldbyname('M_NU').asstring)) then
              begin
              Bases.Monitor.Edit;
              Bases.Monitor.fieldbyname('M_NU').asstring:='';
              Bases.Monitor.Fieldbyname('M_CO').asString:=Encript('20',CLave);
              Bases.Monitor.Post;
              Bases.Code.Edit;
              Bases.Code.fieldbyname('EM_COD').asstring:='';
              Bases.Code.fieldbyname('EM_Con').asstring:=Encript('20',CLave);
              Bases.Code.post;
                  Exit;
              end;
            except
            end;
                     NumAct:= Decript( Trim(Bases.Code.fieldbyname('EM_COD').asstring),Clave);
                for n:=4 to 6 do
                begin
	          if Strtoint(Copy(NumAct,N,1))>5 then //Factura,
                   ConfMenu(N);
                end;
	          if Strtoint(Copy(NumAct,10,1))>5 then //Formul.
                   ConfMenu(7);
      	          if Strtoint(Copy(NumAct,11,1))>5 then //viajes y plant.
                  begin
                   Albaran3.enabled:=False;
		   Albaran3.Hint:='1';
                   Albaran.enabled:=False;
	          end;
      	          if Strtoint(Copy(NumAct,12,1))>5 then //solo 1 viaje
                  hay_via:=False;
            end;

if hay_ob then      //programa obrador
begin
Btnlot.Visible:=True;
Toolbar1.Visible:=False;
BtnOped.Visible:=True;
BtnOalb.Visible:=True;
BtnPres.Visible:=True;
BtnSalir.Visible:=True;
BtnAlbv.Visible:=True;
BtnAPC.Visible:=True;
BtnFab.Visible:=True;
BtnAlm.Visible:=True;
 for n:=0 to frm_general.MainMenu1.items.count-2 DO   //NO TOCAR PETA
 MainMenu1.Items[n].Visible:=False;
end
else
begin
if (Dgeneral.TRABAJADOR.RecordCount>0)
  and (Dgeneral.TRABAJADOR.Locate('G_OFI',True,[])) then
begin
MostrarPAnt(tFValUsuari);
      if (CajGen='') then
      begin
      CierraData(DGeneral);
      BloqueaTerm;
      Application.Terminate;
      end;
 end;
end;

     if (CajGen<>'') and not (hay_ob) and (Dgeneral.TRABAJADOR.fieldbyname('G_AC').asstring<>'')  then
     begin

     for n:=0 to length(Dgeneral.TRABAJADOR.fieldbyname('G_ac').asstring) do  //configura les icones
     begin
       	if (copy(Dgeneral.TRABAJADOR.fieldbyname('G_ac').asstring,n,1)='1') then
        begin
                   for f:=0 to frm_general.componentCount-1 do  //a les icones
	           begin
                      if (frm_general.components[f] is TspeedButton)
                      	and ((frm_general.components[f] as TspeedButton).Tag=n) then
                      (frm_general.components[f] as TspeedButton).enabled:=False;
                   end;
        end;
     end;
             cont:=1;                         //Configura Menus
     for n:=0 to frm_general.MainMenu1.items.count-3 do
     begin
       	if (copy(Dgeneral.TRABAJADOR.fieldbyname('G_ac').asstring,cont,1)='0')
	   and (frm_general.MainMenu1.Items[n].Hint<>'1') then
        frm_general.MainMenu1.Items[n].enabled:=True
        else
       	frm_general.MainMenu1.Items[n].enabled:=False;

        cont:=cont+1;

            for l:=0 to frm_general.MainMenu1.items[n].count-1 do   //Configura SubMenus
	    begin
	     If frm_general.MainMenu1.Items[n].Items[l].caption<>'-' then
             begin
	      	if (copy(Dgeneral.TRABAJADOR.fieldbyname('G_ac').asstring,cont,1)='0')
		   and (frm_general.MainMenu1.Items[n].Items[l].Hint<>'1') then
              	frm_general.MainMenu1.Items[n].Items[l].enabled:=True
	        else
              	frm_general.MainMenu1.Items[n].Items[l].enabled:=False;
		       	INC(cont);
             end;
           end;
    end;
           VerAviso;
     end;
end;




procedure TFrm_General.ConfMenu(tip:Integer);
var
btn:string;
f,L,n:Integer;
begin
    for n:=0 to frm_general.MainMenu1.items.count-3 do
    begin
    	if (frm_general.MainMenu1.Items[n].GroupIndex=2)
	   and	(frm_general.MainMenu1.Items[n].Tag=tip) then
        begin
	MainMenu1.Items[n].enabled:=False;
	MainMenu1.Items[n].Hint:='1';

            for l:=0 to MainMenu1.items[n].count-1 do
	    begin
	      If MainMenu1.Items[n].Items[l].caption<>'-' then
              begin
              	MainMenu1.Items[n].Items[l].enabled:=False;
		MainMenu1.Items[n].Hint:='1';

              	               btn:=inttostr(l);
    	           If n<>0 then
        	       btn:=inttostr(n)+inttostr(l);
    	           for f:=0 to componentCount-1 do
	           begin
                     if (frm_general.components[f] is TspeedButton)
                      	and  (inttostr((frm_general.components[f] as TspeedButton).Tag)=btn) then
	       	     (components[f] as TspeedButton).enabled:=False;
                   end;
              end;

         end;
    end;
  end;
end;




procedure TFrm_General.articlesClick(Sender: TObject);
begin
incide:='';
MostrarNoModal(TFrm_articulo,'Frm_articulo');
end;


procedure TFrm_General.clientsClick(Sender: TObject);
begin
MostrarNoModal(TFrmCliente,'FrmCliente');
end;


procedure TFrm_General.FormActivate(Sender: TObject);
begin
hay_via:=True;
EntBlats.visible:=not(blats);

LTraz1.caption:=Ms(282)+Ms(617);
Lisfac21.caption:=Ms(264)+' B.Imp';
Lislote.caption:=Ms(282)+Ms(620);
Trab1.caption:=Ms(10);
ConfT.caption:=Ms(615);
MZ1.caption:='Modificar '+Ms(570)+' Z';
Tes1.caption:='Informes '+Ms(294);
borraZ.caption:=Ms(177)+'Z';
Turno.caption:=Ms(612);
Anual1.caption:=Ms(608);
preus3.caption:=Ms(482);
baja1.caption:=Ms(604);
enc.caption:=Ms(602);
abc.caption:='Informe '+Ms(101)+' '+Ms(601);
enc.Caption:=Ms(282)+' '+Ms(587);
Alm11.Caption:=Ms(282)+Ms(460);
devol1.Caption:=Ms(282)+Ms(348);
dev1.Caption:=ms(591)+' '+Ms(184);
revc.caption:='Revisar '+Ms(316);
cajC.Caption:=Ms(597);
est3.Caption:='Informe '+Ms(409)+'/'+Ms(348);
tes2.Caption:=Ms(428);
mov.Caption:=Ms(177)+Ms(516);
enc1.Caption:=Ms(177)+Ms(587);
ped1.caption:=Ms(177)+Ms(319);   //pedido
alb1.caption:=Ms(177)+Ms(460)+'/Dev.'; //albarà
mensa.caption:=Ms(177)+Ms(549);   //Mensajes
alm1.caption:=Ms(263)+' '+Ms(72);  
EnviaF.caption:='Enviar '+Ms(12)+Ms(59);
env2.caption:='Enviar '+Ms(555);
util.caption:=Ms(131);
tasca1.caption:=Ms(551);
conft1.caption:=Ms(249)+' '+Ms(551);
conf2.caption:=Ms(282)+Ms(551);
comp1.Caption:=Ms(550);
rec1.Caption:=Ms(547)+' FTP';
env1.caption:=Ms(548);
clie1.Caption:=Ms(102);
clie2.Caption:=Ms(102);
iva1.Caption:=Ms(573);
cred.Caption:='Informe '+Ms(564);
cli21.Caption:=Ms(566);
pres.Caption:='Informe '+Ms(567);
presm.Caption:='Modificar '+Ms(567);
caix1.Caption:='Informe '+Ms(557);
mov2.Caption:=Ms(568);
tes2.Caption:=Ms(569);
desc.Caption:='Informe '+Ms(570);
infart1.Caption:='Informe '+Ms(101);
hor1.Caption:='Informe '+Ms(571);
hors.Caption:=Ms(572);
caixa1.Caption:='Informe '+Ms(159);
mensa1.Caption:=Ms(549)+' '+Ms(557);
Grupos2.Caption:=Ms(386)+' TPV';
Conf1.Caption:=Ms(249)+' Pantalla';
Gtipo.Caption:=Ms(524);
Texte1.Caption:=Ms(521);
Texte2.Caption:=Ms(522);
GrupCai1.Caption:=Ms(316);
Mesas1.Caption:=Ms(515);
Mov1.Caption:=ms(227)+' '+Ms(516);
ArtSub.Caption:=Ms(489);
Fart.caption:='Imprimir '+Ms(467)+' '+Ms(94);
VerArt.Caption:=Ms(92);
VerArt1.Caption:=Ms(478)+' '+Ms(0)+' '+Ms(94);
PlanCli1.Caption:='Entrada Plantilla '+Ms(125);
Pedido1.caption:=Ms(319);
Pedido2.caption:=mS(282)+Ms(319);
Form1.caption:=Ms(317);
Form6.caption:=Ms(290)+' Fórmula';
CliVen.Caption:=Ms(212);
TipoD.Caption:=Ms(240);
aviso1.Caption:=Ms(139)+' Oficina';
BtnProv.hint:=Ms(284);
BalPrev1.caption:=Ms(57);
LibroRes.caption:=Ms(438);
ListIvad.caption:=Ms(440);
ListEn.caption:=Ms(436);
confRep.caption:=Ms(452);
Mayor1.Caption:='Modificar el '+Ms(383);
BtnSubcta.Hint:=Mayor1.Caption;
BtnCompra.hint:=Ms(407)+Ms(396);
ListIva5.caption:=Ms(103);
general1.caption:=Ms(77);
copias.caption:=Ms(175);
ListProv1.Caption:=Ms(95)+' Compra';
ListProv2.Caption:=Ms(315);
carga.caption:=Ms(361);
formasp1.caption:=Ms(318);
articulo.caption:=Ms(101);
miVenta.Caption:=Ms(149);
miProd.Caption:=Ms(142);
miConta.Caption:=Ms(146);
miUtil.Caption:=Ms(112);
bancos1.caption:=Ms(54);
albaran1.caption:=Ms(237);
albaran2.caption:=Ms(199);
albaran3.caption:=Ms(326);
albaran4.caption:=Ms(263);
albaran5.caption:=Ms(91);
grupos1.caption:=Ms(386);
pgcTRas.caption:=Ms(416);
btnPago.hint:=Ms(408);
Garti1.caption:=Ms(64);
Gprodu.caption:=Ms(65);
GFactu.caption:=Ms(66);
GCliente.caption:=Ms(187);
GPlantilla.caption:=Ms(47);
Factura1.caption:=Ms(407)+Ms(395);
Factura2.caption:=Ms(245);
Factura3.caption:=Ms(264);
micompra.caption:=Ms(363);
compra2.caption:=Ms(362);
fraAlm1.caption:=Ms(407)+Ms(396);
fraAlm2.caption:=Ms(245)+' Compra';
fraAlm3.caption:=Ms(264);
fraAlm4.caption:=Ms(408);
alm1.caption:=Ms(72);
alm3.caption:=Ms(166);
alm4.caption:=Ms(165);
alm5.caption:=Ms(6);
proy0.caption:=Ms(417);
Ivas1.caption:=Ms(63);
vehiculo1.caption:=Ms(337);
proveed.caption:=Ms(284);
repres.caption:=Ms(335);
Factu1.caption:=Ms(154)+Ms(66);
Factu2.caption:=Ms(154)+Ms(187);;
Factu3.caption:=Ms(45);
reparar1.caption:=Ms(235);
Formato1.caption:=Ms(298);
NFormato.caption:=Ms(162);
NFormato1.caption:=Ms(441);
articulo2.caption:=Ms(80);
clientes1.caption:=Ms(102);
albaran.Hint:=Ms(326);
mantAlb.Hint:=Ms(237);
salir.caption:=Ms(7);
fondo.caption:=Ms(265);
cierre1.caption:=Ms(5);
cierre2.caption:=Ms(55);
empresa1.caption:=Ms(305);
BtnFrasVenta.Hint:=Ms(407)+' '+MS(395);
BtnArticle.Hint:=Ms(101);
BtnConta.Hint:=Ms(274);
BtnClien.Hint:=Ms(102);
Produ1.caption:=Ms(191);
Produ2.caption:=Ms(320);
Produ3.caption:=Ms(193);
Produ4.caption:=Ms(195);
Produ5.caption:=Ms(282)+Ms(348);
entrega1.caption:=Ms(347);
costes1.caption:=Ms(258);
costes2.caption:=Ms(267);
preus1.caption:=Ms(351);
preus2.caption:=Ms(350);
articulo3.caption:=Ms(95)+' '+Ms(409);
cliente3.caption:=Ms(170);
cobro1.caption:=Ms(355);
Rebut2.caption:=Ms(357);
repartidor.caption:=Ms(282)+' Repartidor';
comision1.caption:=Ms(282)+Ms(336);
compra3.caption:=Ms(263);
pgc.Caption:=Ms(372);
pgc12.Caption:=Ms(427);
inf1.Caption:=Ms(428);
inf2.Caption:=Ms(375);
inf3.Caption:=Ms(430);
inf4.Caption:=Ms(431);
pgcs.Caption:=Ms(282)+Ms(373);
utils1.Caption:=Ms(155);
utils2.Caption:=Ms(242);
util1.Caption:=Ms(213);
util2.Caption:=Ms(76);
util3.Caption:=Ms(422);
pgc1.Caption:=Ms(372);
pgc2.Caption:=Ms(373);
pgc3.Caption:=Ms(282)+Ms(167);
mayor1.Hint:= Ms(167);
Prede.caption:=Ms(402);
ListPrede.caption:=Ms(282)+Ms(392);
pgc4.Caption:=Ms(392);
pgc5.Caption:=Ms(323);
pgc6.Caption:=Ms(379);
pgc7.Caption:=Ms(275);
pgc8.Caption:=Ms(120);
pgc9.Caption:=Ms(393);
bal1.Caption:=Ms(394);
bal2.Caption:=Ms(377);
bal3.Caption:=Ms(378);
bal4.Caption:=Ms(622);
LisIva1.Caption:=Ms(301);
LisIva3.Caption:=Ms(397);
LisIva4.Caption:=Ms(398);
LisIva5.Caption:=Ms(399);
diari1.caption:=Ms(274);
BtnPrede.hint:=Ms(392);
proy1.caption:=Ms(404);
proy2.caption:=Ms(405);
proy3.caption:=Ms(406);
lisProv.caption:=Ms(450);
estfab.caption:=Ms(93);
compra4.caption:=Ms(262);
Tel1.caption:=Ms(471);
Tel2.caption:=Ms(61)+' de '+Ms(42);
GnomT.caption:=Ms(2)+' Tarifa';
articulo4.caption:=Ms(482);
Tienda.caption:=Ms(518)+' TPV';
Tienda1.caption:=Ms(518);
Gfab1.caption:=Ms(523);
men1.caption:=Ms(282)+' '+Ms(563);


     if not entrat then
     ValidaSesion;

BarraHint.Panels[6].Text:=' '+Ms(180)+' '+CajGen;
BarraHint.Panels[5].Text:=' TERMINAL '+Term;
end;



procedure TFrm_General.VerAviso;
var
todo:string;
begin
if dgeneral.ALBMI.recordcount>0 then      // Mira si té incidencies de compra
Missatge(Ms(321),Ms(262),Application,mb_ok+mb_iconstop);

if Bases.Aviso.recordcount=0 Then
Exit;

todo:='';              //Mira si té Avisos
Bases.Query1.close;
Bases.Query1.sql.clear;
Bases.query1.sql.add('select LIN_NUM,LIN_FECA,LIN_FIN,LIN_US From '+'"'+unitat+'\facwin\AVISO.db"');
Bases.Query1.sql.add('WHERE (LIN_FECA <"'+FormatDateTime('mm/dd/yyyy',date)+'")');
Bases.QueryCli.sql.add('AND (lin_us='''+CajGen+''')');
Bases.QueryCli.sql.add('or (lin_us='''+todo+''')');
Bases.Query1.sql.add('order by LIN_FECA');
Bases.Query1.open;
   while not Bases.Query1.eof do
   begin
     if (Bases.query1.fieldbyname('LIN_FIN').asBoolean=False) then
       if(Bases.query1.fieldbyname('LIN_US').asString=CajGen)
           or (Bases.query1.fieldbyname('LIN_US').asString='') then
       begin
       FrmAviso:=TFrmAviso.create(self);
       FrmAviso.edit1.text:= Bases.query1.fieldbyname('LIN_NUM').asstring;
       	        with FrmAviso do
	        try
	        showmodal;
	        finally
	        free;
	        end;
       end;
   Bases.Query1.Next;
   end;
end;




procedure TFrm_General.EmpresaClick(Sender: TObject);
begin
     if bases.empresa.recordcount>0 then
     MostrarPAnt(TfrmGridEmp)
     else       { ** La primera Empresa se Creará desde el Inicio Programa}
     missatge(Ms(209),Ms(105),application,mb_ok+mb_iconexclamation);
end;


procedure TFrm_General.ProveedClick(Sender: TObject);
begin
MostrarNoModal(TFrmGprov,'FrmGprov');
end;


procedure TFrm_General.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
barraHint.Panels[1].text:=  CheckcapsLock;
barraHint.Panels[2].text:=  CheckInsert;
end;



procedure TFrm_General.Timer1Timer(Sender: TObject);
begin
    	BarraHint.Panels[4].Text := TimeToStr(Time);
 	barraHint.Panels[1].text:=  CheckcapsLock;
   	barraHint.Panels[2].text:=  CheckInsert;
    	BarraHint.Panels[3].Text := DateToStr(Date);
end;


procedure TFrm_General.FormKeyPress(Sender: TObject; var Key: Char);
begin
    if key=#121 then  { F10 Instal.lació Programa }
    begin
   	try
   	 Bases.Code.Edit;
	except
	end;
    end;

if (key = #27) then
btnSalirClick(sender);
        
end;


procedure TFrm_General.btnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrm_General.AlbaraClick(Sender: TObject);
begin
if Pant_alb then    //esta oberta la pantalla d'albarans, no es pot entrar a plant. viatges
missatge(Ms(611),Ms(105),application,mb_ok+mb_iconStop)
else
begin
    if not (bases.empresa.fieldbyname('EM_ENV').asboolean) then       //and not (hay_st)
    begin
    Pant_alb:=True;
    MostrarNoModal(TFrmalbara,'Frmalbara')
    end
    else
    missatge(Ms(160)+' o Control Stock',Ms(105),application,mb_ok+mb_iconHand);
end;    
end;



procedure TFrm_General.facturasClick(Sender: TObject);
begin
if Pant_alb then    //esta oberta la pantalla d'albarans, no es pot entrar a plant. viatges
missatge(Ms(611),Ms(105),application,mb_ok+mb_iconStop)
else
begin
Pant_alb:=True;
actual:=True;
MostrarNoModal(TMFAlbaran,'Albaran1');
end;
end;


procedure TFrm_General.FormCreate(Sender: TObject);
begin
caption:=''; {Por si no hay nombre de Empresa}
  Application.OnException := CapturaErrores  ;
  Application.onMessage:= AppMessage;

  RegisterPreviewClass(TQRMDIPreviewInterface);
end;


procedure TFrm_General.CapturaErrores( Sender: TObject ; e : Exception );
begin
MensajesDeError( e ) ;
end;


{ No tocar Está función}
procedure TFrm_General.AppMessage( var Msg: TMsg; var Handled:Boolean);
var
actual:TwinControl;
begin

if Msg.message = WM_KeyDown then
if Msg.Wparam = VK_RETURN then
begin
    actual:=Screen.ActiveControl;
//    or (actual is tDBGrid) Si lo pongo no va el Buscar
if (actual is TEditGrid) Then
Msg.WParam:= VK_TAB;
end;
end;


procedure TFrm_General.FormDestroy(Sender: TObject);
begin
Application.HelpCommand(HELP_QUIT,0);
end;


procedure TFrm_General.BtnAyudaClick(Sender: TObject);
begin
Application.HelpCommand(HELP_CONTENTS, 0);
end;


procedure TFrm_General.ConfiguraClick(Sender: TObject);
begin
MostrarPAnt( TFrmFormato);
end;


procedure TFrm_General.FormClose(Sender: TObject;
  var Action: TCloseAction);
var
I:integer;
begin

if MdiChildCount>0 then
begin
Showmessage(Ms(371));
Action:=caNone;
Exit;
end;
             if CajGen<>'' then       //NO TOCAR DE AQUI
             try
                if Dgeneral.TRABAJADOR.Locate('G_cod',CajGen,[]) then
                begin
        	Dgeneral.TRABAJADOR.edit;
        	Dgeneral.TRABAJADOR.fieldbyname('G_EN').asBoolean:=False;
        	Dgeneral.TRABAJADOR.Post;
                end;
             except
             end;
CierraData(DGeneral);
BloqueaTerm;

   try             { BORRA LOS _QSQ DEL directorio FACWIN }
   filelistbox1.mask:=unitat1+'\_QSQ*.db';
     for I:=0 to filelistbox1.Items.count-1 do
     deletefile(unitat1+'\'+filelistbox1.Items[I]);
   except
   end;
end;


procedure TFrm_General.BloqueaTerm;
begin
    if term<>'' then
    try
      if Bases.TERMINAL.Locate('EM_TER',term,[]) then
      begin
      Bases.TERMINAL.edit;
      Bases.TERMINAL.fieldbyname('EM_AC').asBoolean:=False;
      Bases.TERMINAL.Post;
      end;
    except
    end;
end;


procedure TFrm_General.miCascadaClick(Sender: TObject);
begin
  Cascade;
end;




procedure TFrm_General.miMosaicoVerticalClick(Sender: TObject);
begin
  TileMode := tbVertical;
  Tile;
end;


procedure TFrm_General.miMosaicoHorizontalClick(Sender: TObject);
begin
  TileMode := tbHorizontal;
  Tile;
end;


procedure TFrm_General.BtnFrasVentaClick(Sender: TObject);
begin
actual:=False;
MostrarNoModal(TMFAlbaran,'Factura1');
end;

procedure TFrm_General.Albaran2Click(Sender: TObject);
begin
MostrarPAnt(TfrmrepetirDia);
end;


procedure TFrm_General.GArti1Click(Sender: TObject);
begin
MostrarNoModal(TFrmGart,'FrmGArt');
end;

procedure TFrm_General.GProduClick(Sender: TObject);
begin
MostrarNoModal(TFrmGProd,'FrmGProd');
end;

procedure TFrm_General.GFactuClick(Sender: TObject);
begin
MostrarNoModal(TFrmGFact,'FrmGfact');
end;

procedure TFrm_General.GplantillaClick(Sender: TObject);
begin
MostrarNoModal(TFrmGPlan,'FrmGPlan');
end;


procedure TFrm_General.GClienteClick(Sender: TObject);
begin
MostrarNoModal(TFrmGClien,'FrmGClien');
end;


procedure TFrm_General.FondoClick(Sender: TObject);
begin
  if not Mini then
    begin
      Altura                 := ClientHeight ;
      ClientHeight           := ToolBar1.Height + BarraHint.Height ;
      BarraHint.Align      := alTop ;
  		//    DMMain.ILMain_Ac.GetBitmap(22,TButtReduce.Glyph);
      	// MIFondo.ImageIndex     := MIFondo.ImageIndex + 1;
      Mini := True ;
    end
  else
    begin
      ClientHeight           := Altura ;
      BarraHint.Align        := alBottom ;
	//      DMMain.ILMain_Ac.GetBitmap(23,TButtReduce.Glyph);
    //  MIFondo.ImageIndex     := MIFondo.ImageIndex - 1;
      Mini:= False ;
    end;
end;


procedure TFrm_General.Series1Click(Sender: TObject);
begin
MostrarNoModal(TFrmGSerie,'FrmGSerie');
end;


procedure TFrm_General.Ruta1Click(Sender: TObject);
begin
MostrarNoModal(TFrmGRuta,'FrmGRuta');
end;


procedure TFrm_General.Vehiculo1Click(Sender: TObject);
begin
MostrarNoModal(TFrmGvehi,'FrmGVehi');
end;

procedure TFrm_General.albaran4Click(Sender: TObject);
begin
MostrarNoModal(TFrmListAlb,'FrmListalb');
end;


procedure TFrm_General.ivas1Click(Sender: TObject);
begin
MostrarNoModal(TFrmTivas,'FrmTivas');
end;

procedure TFrm_General.Formato1Click(Sender: TObject);
begin
MostrarNoModal(TFrmFormato,'Frmformato')
end;


procedure TFrm_General.NformatoClick(Sender: TObject);
begin
MostrarNoModal(TFrmGimpres,'FrmGimpres')
end;


procedure TFrm_General.Factura3Click(Sender: TObject);
begin
MostrarNoModal(TFrmListFacv,'FrmListFacv')
end;


procedure TFrm_General.Empresa1Click(Sender: TObject);
begin
if MdiChildCount>0 then
Showmessage(Ms(371))
else
MostrarNoModal(TFrmgridEmp,'FrmgridEmp');
end;


procedure TFrm_General.RepresClick(Sender: TObject);
begin
MostrarNoModal(TFrmGrepres,'FrmGrepres');
end;


procedure TFrm_General.Repartidor1Click(Sender: TObject);
begin
MostrarNoModal(TFrmGreparte,'FrmGreparte')
end;


procedure TFrm_General.Bancos1Click(Sender: TObject);
begin
MostrarNoModal(TFrmGbanco,'FrmGbanco')
end;

procedure TFrm_General.FormasP1Click(Sender: TObject);
begin
MostrarNoModal(TFrmFPago,'FrmFFago')
end;

procedure TFrm_General.Factu1Click(Sender: TObject);
begin
if not VerCierre then
Exit;
FrmFactAlb:=TFrmFactAlb.create(self);
FrmFactAlb.Tag:= (Sender As TMenuItem).Tag;
FrmFactAlb.caption:=(Sender As TMenuItem).Caption;
        with FrmFactAlb do
        try
        showmodal;
        finally
        free;
        end;
end;


procedure TFrm_General.Produ1Click(Sender: TObject);
begin
Produc:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmFabricacio,'FrmFabricacio'+inttostr(Produc));
end;


procedure TFrm_General.Reparar1Click(Sender: TObject);
begin
if not Bases.Acceso.fieldbyname('EM_SER').asboolean then
begin
missatge(Ms(71),Ms(105),application,mb_ok+mb_iconexclamation);
Exit;
end;

if MdiChildCount>0 then
Showmessage(Ms(371))
else
MostrarPAnt(TFrmRevisa);
end;


procedure TFrm_General.Entrega1Click(Sender: TObject);
begin
MostrarNoModal(TFrmOrden,'FrmOrden');
end;

procedure TFrm_General.preus1Click(Sender: TObject);
begin
MostrarNoModal(TFrmTarEsp1,'FrmTarEsp1');
end;

procedure TFrm_General.articulo3Click(Sender: TObject);
begin
MostrarNoModal(TFrmListaArt,'FrmListaArt');
end;

procedure TFrm_General.cliente3Click(Sender: TObject);
begin
MostrarNoModal(TFrmListaCli,'FrmListaCli');
end;


procedure TFrm_General.Albaran5Click(Sender: TObject);
begin
MostrarNoModal(TFrmAlbPAg,'FrmAlbPag');
end;

procedure TFrm_General.Cobro1Click(Sender: TObject);
begin
MostrarNoModal(TFrmListCobro,'FrmListCobro');
end;

procedure TFrm_General.Rebut1Click(Sender: TObject);
begin
FrmImpriAlb:=TfrmImpriAlb.create(self);
FrmImpriAlb.factura:='G_REC';
   with FrmImpriAlb do
        try
        showmodal;
        finally
        free;
        end;
end;


procedure TFrm_General.Comision1Click(Sender: TObject);
begin
MostrarNoModal(TFrmListComi,'FrmListComi');
end;


procedure TFrm_General.RepartidorClick(Sender: TObject);
begin
MostrarNoModal(TFrmListVeh,'FrmListVeh');
end;


procedure TFrm_General.Compra2Click(Sender: TObject);
begin
actual:=True;
MostrarNoModal(TfrmAlbcompra,'frmAlbcompra');
end;


procedure TFrm_General.Compra3Click(Sender: TObject);
begin
MostrarNoModal(TfrmListAlbc,'frmListAlbc');
end;


procedure TFrm_General.alm1Click(Sender: TObject);
begin
MostrarNoModal(TFrmGAlm,'FrmGAlm');
end;


procedure TFrm_General.alm5Click(Sender: TObject);
begin
Produc:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmListAlm,'FrmListAlm'+inttostr(Produc));
end;


procedure TFrm_General.REbut2Click(Sender: TObject);
begin
TipPrev:='Venda';
MostrarPAnt(TFrmActRec);
end;


procedure TFrm_General.pgc1Click(Sender: TObject);
begin
Produc:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmPgc,'FrmPgc'+inttostr(Produc));
end;


procedure TFrm_General.pgc5Click(Sender: TObject);
begin
MostrarNoModal(TFrmGConce,'FrmGConce');
end;


procedure TFrm_General.pgcsClick(Sender: TObject);
begin
Produc:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmListCta,'FrmListCta'+inttostr(Produc));
end;


procedure TFrm_General.diari1Click(Sender: TObject);
begin
MostrarPAnt(TFrmApuntes);
end;


procedure TFrm_General.Proy1Click(Sender: TObject);
begin
Produc:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmGproy,'FrmGproy'+inttostr(Produc));
end;


procedure TFrm_General.Utils1Click(Sender: TObject);
begin
frm_general.MostrarNoModal(TFrmUtilAlb,'FrmUtilAlb');
end;



procedure TFrm_General.RegUsuClick(Sender: TObject);
begin
MostrarPAnt(TfrmInstalar);
close;
end;


procedure TFrm_General.fraAlm1Click(Sender: TObject);
begin
actual:=False;
MostrarNoModal(TfrmAlbcompra,'frmAlbcompra1');
end;


procedure TFrm_General.FraAlm3Click(Sender: TObject);
begin
MostrarNoModal(TfrmListFacC,'frmListFacC');
end;


procedure TFrm_General.BtnpagoClick(Sender: TObject);
begin
TipPrev:='';
MostrarPAnt(TFrmActRec);
end;


procedure TFrm_General.PgcTrasClick(Sender: TObject);
begin
if VerCierre then
MostrarNoModal(TFrmTrasCon,'FrmTrasCon');
end;



procedure TFrm_General.util1Click(Sender: TObject);
begin
if VerCierre then
begin
  if missatge(Ms(213)+'?',Ms(105),application,mb_yesno +mb_iconQuestion+mb_defbutton2)=6 then
  begin
  AbreData( TDMConta,DMConta);
   Screen.Cursor := crHourGlass;
   	  RecalSaldo(Dmconta.Saldos,Dmconta.DIARIO);
   Screen.Cursor := crDefault;
  CierraData(DMConta);
    Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconInformation);
  end;
end;
end;



procedure TFrm_General.LisIva1Click(Sender: TObject);
begin
Produc:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmLisImpos,'FrmLisImpos'+inttostr(Produc));
end;



procedure TFrm_General.Pgc4Click(Sender: TObject);
begin
MostrarNoModal(TFrmPrede,'FrmPrede');
end;


procedure TFrm_General.ListProv1Click(Sender: TObject);
begin
Produc:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmListCompra,'FrmListCompra'+inttostr(Produc));
end;



procedure TFrm_General.Bal2Click(Sender: TObject);
begin
Produc:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmBalance,'FrmBalance'+inttostr(Produc));
end;


procedure TFrm_General.util2Click(Sender: TObject);
var
num1,num:Integer;
Table1:TTable;
Clave:String;
hay_ser:boolean;
begin
missatge(Ms(100),Ms(132),application,mb_ok+ mb_iconExclamation);

 if missatge(Ms(76)+' '+ Ms(322),Ms(105),application,mb_yesno + mb_iconQuestion+mb_defbutton2)=6 then
 begin
 num:=1;
 num1:=0;
 hay_Ser:=False;
 Screen.Cursor := crHourGlass;
      try
     Bases.Querycli.sql.clear;
     Bases.Querycli.sql.add('SELECT * FROM diario');
     Bases.Querycli.sql.add('ORDER BY LIN_SER,LIN_FEC,LIN_DOC,LIN_NUM');
           Table1:= Ttable.Create(nil);
           with Table1 do
           try
             DatabaseName:='Facwin';
             Tablename:='DiaSeg';
	     BatchMove(Bases.Querycli,batCopy);
		{Renumerar Apuntes}
                Table1.open;
                Clave:=Table1.FieldByName('LIN_CLAVE').AsString;

            while not(Table1.eof) do
            begin
               if (Table1.Fieldbyname('LIN_SER').Asstring='B')
                   and  not(hay_ser) then
               begin
               num1:=num;
               num:=1;
               hay_ser:=True;
               end;
                 if Table1.FieldByName('LIN_CLAVE').AsString <> Clave then
                 begin
                   INC(num);
                  Clave:=Table1.FieldByName('LIN_CLAVE').AsString;
                  BarraHint.Panels[0].Text:='  '+Ms(401)+' '+Ms(197)+ ' '+Table1.FieldByName('LIN_FEC').AsString;
                  Repaint;
                 end;
                    Table1.Edit;
                    Table1.FieldByName('LIN_DOC').AsInteger:= num;
                    Table1.Post;
            Table1.Next;
            end;
                  BarraHint.Panels[0].Text:='  '+Ms(86);
                  Repaint;

    	        Table1.First;
                while not(Table1.eof) do
                begin
                    Table1.Edit;
                    Table1.FieldByName('LIN_CLAVE').AsString:=Table1.FieldByName('LIN_SER').AsString+Trim(Table1.FieldByName('LIN_DOC').AsString);
                    Table1.Post;
                 Table1.Next;
               end;
                Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[]);
                Bases.empresa.Edit;
                    if not hay_ser then  {no hay B}
                    num1:=num
                    else
               	    Bases.empresa.Fieldbyname('G_APUB').asInteger:=num;
               	Bases.empresa.Fieldbyname('G_APUA').asInteger:=num1;
                Bases.empresa.Post;

                deletefile(path_treball+'\diario.db');
                Table1.close;
                Table1.renametable(path_treball+'\diario.db');
                Table1.AddIndex('LIN_CLAVE','LIN_CLAVE;LIN_NUM',[ixPrimary]);
           finally
           free;
           end;
     except
     Missatge(Ms(231),Ms(105), Application, mb_ok+mb_iconiNFORMATION);
     end;
 Screen.Cursor := crDefault;
 Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconiNFORMATION);
  end;
end;




procedure TFrm_General.util3Click(Sender: TObject);
begin
FrmCanviaSub:=TfrmCanviaSub.create(self);
FrmCanviaSub.tipo:=(Sender As TMenuItem).Tag;
   with FrmCanviaSub do
        try
        showmodal;
        finally
        free;
        end;
end;


function TFrm_General.VerCierre:Boolean;
begin
Result:=True;
    if label1.caption<>'' then
    begin
        Missatge(uppercase(Ms(116)+' '+Ms(222)+' '+Ms(376)),caption, Application, mb_ok+mb_iconHand);
        Result:=False;
    end;
end;


procedure TFrm_General.BtnSubctaClick(Sender: TObject);
begin
 FrmMayor:=TFrmMayor.create(self);
 FrmMayor.Label7.caption := '';
   with FrmMayor do
   try
   showmodal;
   finally
   free;
   end;
end;



procedure TFrm_General.Emp1Click(Sender: TObject);
begin
{   if not Bases.Acceso.fieldbyname('EM_SER').asboolean then
   begin
   missatge(Ms(71),Ms(105),application,mb_ok+mb_iconexclamation);
   Exit;
   end;
 }
 MostrarNoModal(TFrmcopiar,'FrmCopiar');
end;


procedure TFrm_General.CopiasClick(Sender: TObject);
begin
if MdiChildCount>0 then
Showmessage(Ms(371))
else
begin
         FrmCopias:=TFrmCopias.create(self);
     with FrmCopias do
     try
     tipo:=(Sender as TMenuItem).Tag;
     showmodal;
     finally
     free;
     end;
end;
end;


procedure TFrm_General.inf4Click(Sender: TObject);
begin
 MostrarNoModal(TFrmInfAnu,'FrmInfAnu');
end;


procedure TFrm_General.miAcercaDeClick(Sender: TObject);
begin
FrmEmpSiac:=TFrmEmpSiac.create(self);
FrmEmpSiac.Tag:= (Sender As TMenuItem).Tag;
        with FrmEmpSiac do
        try
        showmodal;
        finally
        free;
        end;
end;


procedure TFrm_General.Ayuda1Click(Sender: TObject);
begin
Application.HelpCommand(help_context,HelpContext);
end;


procedure TFrm_General.ListEnClick(Sender: TObject);
begin
Produc:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmLisEnc,'FrmLisEnc'+inttostr(Produc));
end;


procedure TFrm_General.LisP1Click(Sender: TObject);
var
i,button,tipoLis:integer;
totL:boolean;
aQRepPrede:TQRepArtCompra;
begin
  FrmListPAgo:=TFrmListPago.create(self);
  FrmListPAgo.caption:=Ms(282)+Ms(392);
  FrmListPAgo.CheckBox2.Caption:='Total';
  FrmListPAgo.tipo:=2;
       	   with FrmListPAgo do
	   try
	   showmodal;
	   finally
           tipoLis:=Radio1.ItemIndex;
           totL:= CheckBox2.Checked;
           button:=opcion;
	   free;
	   end;
                if button=3 then
                Exit;

   Bases.Querycli.close;          { Listado Predefinido }
   Bases.QueryCli.sql.clear;
          if not totL then   { DETALLAT }
          begin
          Bases.queryCli.sql.add('select * From PREDE,PREDELIN WHERE G_COD=LIN_DOC');
        	 if tipoLis=0 then
	         Bases.queryCli.sql.add('order by LIN_DOC,LIN_NUM')
        	 else
	         Bases.queryCli.sql.add('order by G_DES,LIN_DOC,LIN_NUM');
          end
          else              { TOTAL }
          begin
                 if tipoLis=0 then
                 Bases.queryCli.sql.add('select * FROM PREDE ORDER BY G_COD')
                 else
                 Bases.queryCli.sql.add('select * FROM PREDE ORDER BY G_DES');
          end;
   Bases.Querycli.Open;

     Printer.Refresh;

      aQRepPrede:=TQRepArtCompra.Create(nil);

       Bases.GTIPOIMP.first;
       for i:=0 to Printer.Printers.Count-1 do //Busca per nom
    if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
    ImpLis:=i;

    aQRepPrede.PrinterSettings.PrinterIndex:=ImpLis;

           if totL then   { total }
           begin
           aQRepPrede.QRband6.enabled:=False;
           aQRepPrede.QRGroup1.Height:=21;
           end;

           aQRepPrede.ReportTitle:=caption;
           aQRepPrede.QRLabel5.Caption:=nom_act;
           aQRepPrede.QRLabel1.Caption:=Ms(282)+Ms(392);
           aQRepPrede.QRLabel7.left:=520;
           aQRepPrede.QRLabel2.Caption:=Ms(0);
   	   aQRepPrede.QRLabel4.Caption:=Ms(2);
	   aQRepPrede.QRLabel8.Caption:='D/H';
	   aQRepPrede.QRLabel2.Caption:=Ms(380);
	   aQRepPrede.QRLabel4.Caption:='';
	   aQRepPrede.QRLabel12.Caption:='';
	   aQRepPrede.QRLabel3.Caption:='        Formula';
       	   aQRepPrede.QRGroup1.Expression:='G_COD';
       	   aQRepPrede.QRExpr2.Expression:='G_COD+'' - ''+G_DES';
       	   aQRepPrede.QRExpr1.Expression:='lin_cta';
           aQRepPrede.QRExpr11.Expression:='';
       	   aQRepPrede.QRExpr14.Expression:='lin_des';
           aQRepPrede.QRExpr14.left:=90;
 	   aQRepPrede.QRExpr5.Expression:='lin_for';
	   aQRepPrede.QRExpr3.Expression:='lin_par';
	   aQRepPrede.QRExpr6.Expression:='lin_ser';
    		   if button=1 then
                   begin
		   aQRepPrede.Print;
		   aQRepPrede.free;
                   end
  	           else
                   begin
                   aQRepPrede.Preview; //per Pantalla
		   aQRepPrede.free;
	           application.ProcessMessages;
                   end;

end;



procedure TFrm_General.libroresClick(Sender: TObject);
begin
MostrarNoModal(TFrmLibRes,'FrmLibRes');
end;


procedure TFrm_General.LisProvClick(Sender: TObject);
begin
Produc:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmLisProv,'FrmLisProv'+inttostr(Produc));
end;



procedure TFrm_General.ConfRepClick(Sender: TObject);
begin
MostrarNoModal(TFrmConfRep,'FrmConfRep');
end;


procedure TFrm_General.EstFabClick(Sender: TObject);
begin
MostrarNoModal(TFrmEstFab,'FrmEstFab');
end;


procedure TFrm_General.aviso1Click(Sender: TObject);
begin
MostrarPAnt(TFrmAviso);
end;


procedure TFrm_General.TipoDClick(Sender: TObject);
begin
MostrarNoModal(TfrmTDiario,'FrmTDiario');
end;

procedure TFrm_General.Compra4Click(Sender: TObject);
begin
MostrarNoModal(TFrmAlbIn,'FrmAlbIn');
end;


procedure TFrm_General.alm4Click(Sender: TObject);
var
art_alb:string;
aQRepSt:TQRepSt;
begin
if not hay_st then { A l'empresa no té Ctrl. Stock }
Exit;
   if not Bases.Acceso.fieldbyname('EM_SER').asboolean then
   begin
   missatge(Ms(71),Ms(105),application,mb_ok+mb_iconexclamation);
   Exit;
   end;
   Missatge( Ms(100),Ms(105),Application, mb_ok+mb_iconHand);

  if missatge(Ms(165)+'?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
  begin
   Screen.Cursor := crHourGlass;

  {Guarda l'stock Anterior per comparar }
  Dgeneral.ARTST.refresh;
  Dgeneral.ARTST.First;
         while not (Dgeneral.ARTST.eof) do
         begin
         Dgeneral.ARTST.edit;
            Dgeneral.ARTST.fieldbyname('ART_MOV').asstring:=Dgeneral.ARTST.fieldbyname('ART_ST').asstring;
            Dgeneral.ARTST.fieldbyname('ART_ST').asfloat:=0;
         Dgeneral.ARTST.post;
            Dgeneral.ARTST.next;
         end;

  AbreData( TDMalbaran,DMAlbaran);
  AbreData( TDMcompras,DMCompras);

      { Albarans de COMPRA }
   DmCompras.ALBMC.First;
        while not (DmCompras.ALBMC.eof) do
       	begin                { Suma l'ALBARÀ del Stock}
        StLinea(DmCompras.ALBMC.fieldbyname('ALB_CLAVE').asstring,'',DmCompras.ALBML);
        DmCompras.ALBMC.next;
        end;

     { Albarans de Venda }
      Dmalbaran.ALBCAB.First;
        while not (Dmalbaran.ALBCAB.eof) do
       	begin                {Resta L'ALBARÀ del Stock}
        StLinea(Dmalbaran.ALBCAB.fieldbyname('ALB_CLAVE').asstring,'S',Dmalbaran.ALBLIN);
        Dmalbaran.ALBCAB.next;
        end;

   {Treu els que estan a 0 }
   Bases.Querycli.close;
   Bases.Querycli.Sql.clear;
   Bases.Querycli.Sql.Add('DELETE from ARTST where ART_ST="0"');
   Bases.QueryCli.ExecSql;

  CierraData(DmAlbaran);
  CierraData(DmCompras);
       Screen.Cursor := crDefault;

     {Compara i avisa els que son diferents }
   Bases.ALBTMP.close;
   Bases.ALBTMP.EmptyTable;
   Bases.ALBTMP.Open;

  Dgeneral.ARTST.First;
         while not (Dgeneral.ARTST.eof) do
         begin
            if Dgeneral.ARTST.fieldbyname('ART_MOV').asstring<>Dgeneral.ARTST.fieldbyname('ART_ST').asstring then
            begin
               art_alb:= Dgeneral.ARTST.fieldbyname('ART_COD').asstring;
            Bases.ALBTMP.Append;
            Bases.ALBTMP.fieldbyname('LIN_ART').asstring:=art_alb;
              Dgeneral.ARTICULO.locate('art_cod',art_alb,[]);
            Bases.ALBTMP.fieldbyname('LIN_DES').asstring:=  Dgeneral.ARTICULO.fieldbyname('ART_DES').asstring;
            Bases.ALBTMP.fieldbyname('LIN_CAN').asFloat:=dgeneral.ARTST.fieldbyname('ART_ST').asfloat;
            Bases.ALBTMP.fieldbyname('LIN_CAN2').asFloat:=dgeneral.ARTST.fieldbyname('ART_MOV').asfloat;
            Bases.ALBTMP.fieldbyname('LIN_DES1').asString:= dgeneral.ARTST.fieldbyname('nomalb').asstring;
            Bases.ALBTMP.Post;
            end;
          Dgeneral.ARTST.next;
         end;

            if not Bases.ALBTMP.eof then  {fa el llistat}
            begin
            aQRepSt:=TQRepSt.Create(nil);
            aQRepSt.PrinterSettings.PrinterIndex:=ImpLis;

            aQRepSt.QRLabel5.Caption:=nom_act;
            aQRepSt.QRLabel4.Caption:=Ms(34);
            aQRepSt.QRLabel12.Caption:='Anterior';
            aQRepSt.QRLabel3.Caption:=Ms(72);
            aQRepSt.Preview; //per Pantalla
            aQRepSt.free;
            application.ProcessMessages;
            end
            else
            Missatge( Ms(115),Ms(105),Application, mb_ok+mb_iconHand);
   end;
end;


procedure TFrm_General.Impresora1Click(Sender: TObject);
begin
MostrarNoModal(TFrmImpres,'FrmImpres');
end;


procedure TFrm_General.CliVenClick(Sender: TObject);
begin
MostrarNoModal(TFrmGCliVen,'FrmGCliVen');
end;


procedure TFrm_General.Form6Click(Sender: TObject);
begin
MostrarNoModal(TFrmGasto,'FrmGasto');
end;


procedure TFrm_General.Form2Click(Sender: TObject);
begin
MostrarNoModal(TFrmForAlb,'FrmForAlb');
end;


procedure TFrm_General.Form3Click(Sender: TObject);
begin
MostrarNoModal(TFrmLisFor,'FrmLisFor');
end;


procedure TFrm_General.Pedido1Click(Sender: TObject);
begin
MostrarNoModal(TFrmPedido,'FrmPedido');
end;


procedure TFrm_General.Pedido2Click(Sender: TObject);
begin
MostrarNoModal(TFrmListAlbP,'frmListAlbP');
end;


procedure TFrm_General.PlanCli1Click(Sender: TObject);
begin
MostrarNoModal(TFrmConfPlan,'FrmConfPlan');
end;


procedure TFrm_General.Tel1Click(Sender: TObject);
begin
MostrarNoModal(TFrmTel2,'FrmTel2');
end;


procedure TFrm_General.Tel2Click(Sender: TObject);
begin
MostrarNoModal(TFrmGTel,'FrmGTel');
end;


procedure TFrm_General.GNomTClick(Sender: TObject);
begin
MostrarNoModal(TFrmGtarN,'FrmGtarN');
end;


procedure TFrm_General.Term1Click(Sender: TObject);
begin
MostrarNoModal(TFrmGTerm,'FrmGTerm');
end;


procedure TFrm_General.ArtSubClick(Sender: TObject);
begin
MostrarNoModal(TFrmSubArt,'FrmSubArt');
end;


procedure TFrm_General.preus3Click(Sender: TObject);
begin
MostrarPant(TFrmUtilArt);
end;



procedure TFrm_General.BtnAceptarClick(Sender: TObject);
begin
{MostrarPAnt(TFrmTrabSel);
FrmPedVer:=TFrmPedVer.create(self);
FrmPedVer.tipo:=(Sender as TSpeedButton).Tag;

	   with FrmPedVer do
	   try
           showmodal;
	   finally
	   free;
	   end;       }
end;



procedure TFrm_General.Preus2Click(Sender: TObject);
begin
MostrarNoModal(TFrmPreus,'FrmPreus');
end;
 

procedure TFrm_General.Mesas1Click(Sender: TObject);
begin
while (FrmTiendaSel.ShowModal = mrOk) do
if (tie_act<>'') and CreaPathTienda(tie_act) then
MostrarPAnt(TFrmMesa);
end;


procedure TFrm_General.Mov1Click(Sender: TObject);
begin
MostrarNoModal(TFrmTipoM,'FrmTipoM');
end;

procedure TFrm_General.Tienda1Click(Sender: TObject);
begin
MostrarNoModal(TFrmTienda,'TFrmTienda');
end;

procedure TFrm_General.Gfab1Click(Sender: TObject);
begin
MostrarNoModal(TFrmGfab,'FrmGfab');
end;


procedure TFrm_General.GtipoClick(Sender: TObject);
begin
MostrarNoModal(TFrmGtipo,'FrmGTipo');
end;


procedure TFrm_General.GrupCai1Click(Sender: TObject);
begin
MostrarNoModal(TFrmGCai,'FrmGCai');
end;


procedure TFrm_General.texte1Click(Sender: TObject);
begin
MostrarNoModal(TFrmTexSel,'FrmTexSel');
end;

procedure TFrm_General.Texte2Click(Sender: TObject);
begin
MostrarNoModal(TFrmTextN,'FrmTextN');
end;


procedure TFrm_General.Conf1Click(Sender: TObject);
var
pant:string;
begin
FrmPantSel:=TFrmPantSel.create(self);
          with FrmPantSel do
          try
          showmodal;
          finally
          pant:=format;
          free;
          end;

if Pant<>'' then
begin
DGeneral.T15PANT.locate('G_COD',Pant,[]);

DGeneral.TpvConf.Close;
DGeneral.GVENTA.Close;

     if not fileexists(unitat+'\facwin\'+emp_act+'\T15CP'+pant+'.db') then
     begin
     copyfile(Pchar(unitat+'\facwin\'+emp_act+'\T15CP.db'),Pchar(unitat+'\facwin\'+emp_act+'\T15CP'+pant+'.db'),false);
     copyfile(Pchar(unitat+'\facwin\'+emp_act+'\T15GP.db'),Pchar(unitat+'\facwin\'+emp_act+'\T15GP'+pant+'.db'),false);
     end;

DGeneral.TpvConf.tablename:='T15CP'+pant;
DGeneral.TpvConf.Open;

DGeneral.GVENTA.tablename:='T15GP'+pant;
DGeneral.GVENTA.Open;

MostrarPAnt(TFrmConfArt);
end;
end;



procedure TFrm_General.ConfFtpClick(Sender: TObject);
begin
MostrarNoModal(TFrmConfInt,'FrmConfInt');
end;


procedure TFrm_General.Clie2Click(Sender: TObject);
begin
if (FrmTiendaSel.ShowModal = mrOk) and (tie_act<>'') then
MostrarNoModal(TFrmclie,'Frmclie');
end;



procedure TFrm_General.env1Click(Sender: TObject);
begin
MostrarPant(TFrmEnvia);
end;


procedure TFrm_General.trab1Click(Sender: TObject);
begin
MostrarNoModal(TFrmTrab,'FrmTrab');
end;


procedure TFrm_General.Mensa1Click(Sender: TObject);
begin
MostrarNoModal(TFrmMenC,'FrmMenC');
end;


procedure TFrm_General.Est1Click(Sender: TObject);
begin
if  (Sender is TMenuItem) then
central:=(Sender As TMenuItem).Tag;
  MostrarNoModal(TFrmListz,'FrmListz'+inttostr(central));
end;


procedure TFrm_General.PresmClick(Sender: TObject);
begin
if (FrmTiendaSel.ShowModal = mrOk) and CreaPathTienda(tie_act) then
MostrarPant(TFrmPresModi);
end;




procedure TFrm_General.Tes2Click(Sender: TObject);
begin
central:=(Sender As TMenuItem).Tag;
  MostrarNoModal(TFrmLTes,'FrmLTes'+inttostr(central));
end;



procedure TFrm_General.tic1Click(Sender: TObject);
begin
central:=(Sender As TMenuItem).Tag;
if (FrmTiendaSel.ShowModal = mrOk) and (tie_act<>'') and CreaPathTienda(tie_act) then
MostrarNoModal(TFrmLTes,'FrmLTes'+inttostr(central));
end;

procedure TFrm_General.infart1Click(Sender: TObject);
begin
central:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmListVenta,'FrmListVenta'+inttostr(central));
end;


procedure TFrm_General.Mov2Click(Sender: TObject);
begin
central:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmListmov,'FrmListMov'+inttostr(central));
end;



procedure TFrm_General.env2Click(Sender: TObject);
begin
FrmEnvia:=TFrmEnvia.create(self);
           with FrmEnvia do
           try
           e_alb:=True;
           DBdat12.Checked:=True;
           showmodal;
           finally
           free;
           end;
end;




procedure TFrm_General.Rec1Click(Sender: TObject);
begin
if MdiChildCount>0 then
Showmessage(Ms(371))
else
MostrarPant(TFrmRecibe);
end;



procedure TFrm_General.BorraZClick(Sender: TObject);
begin
if (FrmTiendaSel.ShowModal = mrOk) and (tie_act<>'') and CreaPathTienda(tie_act) then
begin
central:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmBorra,'FrmBorra'+inttostr(central));
end;
end;



procedure TFrm_General.EnviaFClick(Sender: TObject);
begin
if MdiChildCount>0 then
begin
Showmessage(Ms(371));
Exit;
end;
     FrmRecibe1:=TFrmRecibe1.create(self);
          with FrmRecibe1 do
          try
          FrmRecibe1.tipoF:=(Sender As TMenuItem).Tag;
          FrmRecibe1.caption:=copy((Sender As TMenuItem).caption,2,length((Sender As TMenuItem).caption));
          showmodal;
          finally
          free;
          end;
end;


procedure TFrm_General.BorraTarClick(Sender: TObject);
begin
MostrarNoModal(TFrmBorraTar,'FrmBorraTar');
end;

procedure TFrm_General.Pantalla1Click(Sender: TObject);
begin
MostrarNoModal(TFrmGpant,'FrmGpant');
end;


procedure TFrm_General.tasca1Click(Sender: TObject);
begin
MostrarNoModal(TFrmAPPCC1,'FrmAPPCC1');
end;


procedure TFrm_General.Cli21Click(Sender: TObject);
begin
central:=(Sender As TMenuItem).Tag;
MostrarNoModal(TFrmConsCli,'FrmConsCli'+inttostr(central));
end;

procedure TFrm_General.Conft1Click(Sender: TObject);
begin
while (FrmTiendaSel.ShowModal = mrOk) do
if (tie_act<>'') then
MostrarPAnt(TFrmApc2);
end;

procedure TFrm_General.Dev1Click(Sender: TObject);
begin
MostrarNoModal(TFrmBorraDev,'FrmBorraDev');
end;

procedure TFrm_General.AbcClick(Sender: TObject);
begin
MostrarNoModal(TFrmLABC,'FrmLABC');
end;


procedure TFrm_General.LstClick(Sender: TObject);
begin
MostrarNoModal(TFrmLAlmv,'FrmLAlmv');
end;


procedure TFrm_General.Baja1Click(Sender: TObject);
begin
MostrarNoModal(TFrmBaja,'FrmBaja');
end;

procedure TFrm_General.EntfClick(Sender: TObject);
begin
//MostrarNoModal(TFrmEntFac,'FrmEntFac');
end;

procedure TFrm_General.TurnoClick(Sender: TObject);
begin
MostrarNoModal(TFrmTurno,'FrmTurno');
end;

procedure TFrm_General.MZ1Click(Sender: TObject);
begin
if FrmTiendaSel.ShowModal = mrOk then
if (tie_act<>'') and  CreaPathTienda(tie_act) then
MostrarNoModal(TFrmModiDes,'FrmModiDes');
end;

procedure TFrm_General.ConfTClick(Sender: TObject);
begin
MostrarNoModal(TFrmConfTar,'FrmConfTar');
end;


procedure TFrm_General.Ent2Click(Sender: TObject);
begin
MostrarNoModal(TFrmEntFac1,'FrmEntFac1');
end;


procedure TFrm_General.BtnPresClick(Sender: TObject);
begin
CreaPathTienda(Bases.TERMINAL.fieldbyname('EM_PAN').asstring);
MostrarPAnt(TFrmPresencia);
CierraData(DGeneraC);
end;


procedure TFrm_General.EntBlatsClick(Sender: TObject);
var
trobat:boolean;
begin
trobat:=False;
 Dgeneral.CONFTIC.First;
while not (Dgeneral.CONFTIC.eof) do
begin
if Dgeneral.CONFTIC.FieldByName('EM_BL').asstring<>'' then
trobat:=True;
   dgeneral.CONFTIC.next;
end;

if not trobat then
Missatge(Ms(128)+Ms(518)+ ' Blats',Ms(105),Application, mb_ok+mb_iconInformation)
else
  if MdiChildCount>0 then
  Showmessage(Ms(371))
  else
  MostrarPant(TFrmBlatsCli);
end;


procedure TFrm_General.BtnAlbvClick(Sender: TObject);
begin
Bases.TERMINAL.locate('EM_TER',Term,[]);
if (Bases.TERMINAL.fieldbyname('EM_PAN').asstring<>'') and (DGeneral.Tienda.locate('EM_COD',Bases.TERMINAL.fieldbyname('EM_PAN').asstring,[])) then
MostrarNoModal(TFrmAlbOb,'FrmAlbOb')
else
Missatge('Pantalla '+Ms(156),Ms(105),Application,mb_ok+mb_iconstop);
end;

 
procedure TFrm_General.BtnOPedClick(Sender: TObject);
begin
central:=(Sender As TSpeedButton).Tag;
MostrarNoModal(TFrmPedVer ,'FrmPedVer'+inttostr(central));
end;

           
procedure TFrm_General.BtnApcClick(Sender: TObject);
begin
MostrarPAnt(TFrmAppcc);
end;


procedure TFrm_General.LisLoteClick(Sender: TObject);
begin
MostrarNoModal(TFrmLisLote,'FrmLisLote');
end;


procedure TFrm_General.BtnEtiClick(Sender: TObject);
begin
MostrarNoModal(TFrmLEti,'FrmLEti');
end;


procedure TFrm_General.BtnAlmClick(Sender: TObject);
begin
MostrarPAnt(TFrmAlm2);
end;


procedure TFrm_General.LIsFac21Click(Sender: TObject);
begin
MostrarNoModal(TFrmLisIrpf,'FrmLisIrpf');
end;


procedure TFrm_General.LTraz1Click(Sender: TObject);
begin
MostrarNoModal(TFrmLisTraz,'FrmLisTRaz');
end;


procedure TFrm_General.BtnlotClick(Sender: TObject);
begin
MostrarNoModal(TFrmLoteV,'FrmLoteV');
end;



procedure TFrm_General.CrearQR2Click(Sender: TObject);
begin
ReportDesignerDialog1.EditReport('');
end;

end.


