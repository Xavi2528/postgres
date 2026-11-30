unit ListProv;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Grids,utils, Editdate, buscar1, DBGrids;

type
  TFrmLisProv = class(TForm)
    Panel2: TPanel;
    checkdato: TRadioGroup;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnPant: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnImp: TSpeedButton;
    Panel1: TPanel;
    Edit3: TEdit;
    Edit2: TEdit;
    Label7: TLabel;
    Label4: TLabel;
    Label5: TLabel;
    Panel7: TPanel;
    BoxSerie: TCheckBox;
    DBserie: TComboBox;
    QueryCli: TQuery;
    DSCli: TDataSource;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure btnPantClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BoxSerieClick(Sender: TObject);
    procedure DBserieKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBserieKeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
    tipo:Integer;
    procedure ExecQuery(printar:bool);
    procedure CompBal(imp: boolean);
    procedure FichaArt(imp: boolean);
  public
    { Public declarations }
  end;

var
     FrmLisProv: TFrmLisProv;

implementation

{$R *.DFM}
uses Idiomas, Ucrear, DmGeneral, DataBases,ReplProv, General, DmContab,
  DmCompra, DmAlbara,RepArtFicha;


procedure TFrmLisProv.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
    if (key = #27) then
    close;
end;


procedure TFrmLisProv.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
  if (ord(key)=113) then
  btnbuscar.SearchBtnClick(Self);

    if (key=116) and (Tipo=1) then  //f5
    begin
    panel7.visible:=not(panel7.visible);
         if Panel7.visible then
         BoxSerie.setfocus;
    end;
end;


procedure TFrmLisProv.BtnImpClick(Sender: TObject);
begin
   ExecQuery(True);
end;


procedure TFrmLisProv.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmLisProv.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmLisProv.ExecQuery(printar:bool);
var
aQReplProv: TQReplProv;
begin
    Bases.queryCli.close;
    Bases.queryCli.sql.clear;

 if tipo=1 then		{ Comparar B.S.S }
 CompBal(printar)
 else
 if tipo=2 then		{ Fitxa article }
 begin
 FichaArt(printar);
 Exit;
 end
 else
 begin
    Bases.QueryCli.sql.add('SELECT G_COD,G_DES,G_PAR,CLI_CEN,G_CTD,CLI_CON,subcta.G_DES as g_des1 FROM PROVEED,SUBCTA');
    Bases.QueryCli.sql.add('WHERE G_PAR=Subcta.G_COD');

    if (edit2.text<>'') and (edit3.text<>'') then
    begin
    Bases.QueryCli.sql.add('AND (G_COD>= '''+edit2.text+''')');
    Bases.QueryCli.sql.add('AND (G_COD<= '''+edit3.text+''')');
    end;
  	case CheckDato.itemindex of
    	0: Bases.QueryCli.SQL.Add('Order by G_COD');
        1: Bases.QueryCli.SQL.Add('Order by G_DES');
        2: Bases.QueryCli.SQL.Add('Order by G_PAR');
	end;
    Bases.QueryCli.open;
end;
    	aQReplProv:=TQReplProv.Create(nil);
        aQReplProv.PrinterSettings.PrinterIndex:=ImpLis;
	aQReplProv.QRLabel5.Caption:=nom_act;
	aQReplProv.ReportTitle:=caption;
        aQReplProv.qrlabel1.caption:=caption;
	aQReplProv.qrlabel4.caption:=Ms(36);
        aQReplProv.qrlabel3.caption:='C.'+Ms(62);
        aQReplProv.qrlabel9.caption:='';

	 if tipo=1 then		{comparar B.S.S}
         begin
         aQReplProv.Dataset:=Bases.Query1;
          if boxserie.checked then
          aQReplProv.qrlabel1.caption:=aQReplProv.qrlabel1.caption+' Total'
          else
          aQReplProv.qrlabel1.caption:=aQReplProv.qrlabel1.caption+' - '+dbserie.text;

 	 aQReplProv.qrExpr3.enabled:=false;
	 aQReplProv.qrdbtext5.enabled:=false;
	 aQReplProv.qrdbtext6.enabled:=false;
	 aQReplProv.qrExpr2.enabled:=True;
	 aQReplProv.qrExpr4.enabled:=True;
	 aQReplProv.qrExpr5.enabled:=True;
	 aQReplProv.qrExpr6.enabled:=True;
	 aQReplProv.Qrlabel4.Left:=100;
	 aQReplProv.Qrlabel7.caption:='';
	 aQReplProv.Qrlabel2.caption:=ms(380);
	 aQReplProv.Qrlabel3.caption:='DIFERENCIA';
         aQReplProv.qrlabel9.caption:='PREV.';
         end
         else
	 aQReplProv.Qrlabel8.caption:='';

	if printar then    //por impresora
    	begin
   	aQReplProv.Print;
        aQReplProv.free;
   	end
       	else
        begin
       	aQReplProv.preview; //por Pantalla
	aQReplProv.Free;
        application.ProcessMessages;
   	end;
end;



procedure TFrmLisProv.FichaArt(imp: boolean);
var
   aQRArtFicha:TQRArtFicha;
begin
Bases.ALBTMP.close;
Bases.ALBTMP.EmptyTable;
Bases.ALBTMP.Open;

Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT * FROM Articles left outer join Tiva');
Bases.Query3.sql.add('ON art_iva=tiva.g_cod');
Bases.Query3.sql.add('WHERE art_cod=art_cod');

            if( edit2.text<>'') and (edit3.text<>'') then
            begin
            Bases.Query3.sql.add('AND (ART_COD>='''+edit2.text+''')');
            Bases.Query3.sql.add('AND (ART_COD<='''+edit3.text+''')');
            end;

        if checkdato.ItemIndex=0 then
        Bases.Query3.sql.add('ORDER BY ART_COD')
        else
        Bases.Query3.sql.add('ORDER BY ART_DES');
    Bases.Query3.open;

           aQRArtFicha:=TQRArtFicha.Create(nil);
           aQRArtFicha.PrinterSettings.PrinterIndex:=ImpLis;
   	   aQRArtFicha.QRLabel5.Caption:=nom_act;
           aQRArtFicha.QRLabel2.Caption:=Ms(33)+':';
           aQRArtFicha.QRLabel4.Caption:=Ms(94)+' de:';
           aQRArtFicha.QRLabel7.Caption:=Ms(64)+':';
           aQRArtFicha.QRLabel9.Caption:=Ms(65)+':';
           aQRArtFicha.QRLabel11.Caption:=Ms(380)+' '+Ms(409)+':';
           aQRArtFicha.QRLabel13.Caption:=Ms(327)+':';
           aQRArtFicha.QRLabel15.Caption:=Ms(328)+':';
           aQRArtFicha.QRLabel14.Caption:=Ms(329)+':';
           aQRArtFicha.QRLabel16.Caption:=Ms(458)+':';
           aQRArtFicha.QRLabel17.Caption:='Art. de '+Ms(343)+':';
           aQRArtFicha.QRLabel18.caption:=Ms(256)+':';
           aQRArtFicha.QRLabel19.caption:=Ms(344)+':';
           aQRArtFicha.QRLabel20.caption:=Ms(465)+':';
           aQRArtFicha.QRLabel23.caption:='Stock '+Ms(341)+':';
           aQRArtFicha.QRLabel24.caption:=Ms(72)+':';
           aQRArtFicha.QRLabel37.Caption:=Ms(409);
           aQRArtFicha.QRLabel26.caption:=Ms(316)+':';
           aQRArtFicha.QRLabel27.caption:='De '+Ms(458)+':';
           aQRArtFicha.QRLabel63.caption:=uppercase(Ms(78));
           aQRArtFicha.QRLabel28.caption:=Ms(445)+':';
           aQRArtFicha.QRLabel51.caption:=Ms(417);
           aQRArtFicha.QRLabel53.caption:=Ms(380);
           aQRArtFicha.QRLabel57.caption:=Ms(202)+':';
           aQRArtFicha.QRLabel62.caption:=Ms(84)+':';
           aQRArtFicha.QRLabel52.caption:=Ms(417)+':';
           aQRArtFicha.QRLabel55.caption:=Ms(380)+':';
           aQRArtFicha.QRLabel64.caption:=uppercase(Ms(284));
           aQRArtFicha.QRLabel8.caption:=Ms(62)+' '+Ms(409)+':';
           aQRArtFicha.QRLabel44.caption:=Ms(94)+':';

                if imp then
                begin
                aQRArtFicha.Print;   //per Impresora
                aQRArtFicha.free;
                end
                else
                   begin
                   aQRArtFicha.Preview; //per Pantalla
	 	   aQRArtFicha.free;
                   application.ProcessMessages;
                   end;
end;





procedure TFrmLisProv.CompBal(imp: boolean);
var
 Taula,Taula1:TTable;
 cue_ini,cue_fin:String;
 grabar:boolean;
 fin,n:Integer;
begin
    Bases.TrasApun.close;
    Bases.TrasApun.EmptyTable;
    Bases.TrasApun.Open;

if checkdato.itemindex=0 then
Taula:=dGeneral.CLIENTES
else
Taula:=dGeneral.PROVEED;

cue_ini:='430';
cue_fin:='435';
fin:=1;
    if checkdato.itemindex=1 then     {prov.}
    begin
    cue_ini:='400';
    cue_fin:='419';
    fin:=2;
    end;


for n:=1 to fin do
begin
    Bases.query3.close;
    Bases.query3.sql.clear;
    Bases.Query3.sql.add('SELECT LIN_CTA,SUM(LIN_DEB) as lin_Deb,SUM(LIN_HAB) as lin_hab FROM DIARIO');
    Bases.Query3.sql.add('WHERE SUBSTRING(LIN_CTA FROM 1 FOR 3)>="'+cue_ini+'"');
    Bases.Query3.sql.add('AND (SUBSTRING(LIN_CTA FROM 1 FOR 3)<="'+cue_fin+'")');

   	if not(BoxSerie.Checked) then
        Bases.Query3.sql.add('AND ( LIN_SER='''+Dbserie.text+''')');
    Bases.Query3.sql.add('GROUP BY LIN_CTA');

   { Comparar diario }
	    Bases.Query3.open;
    while not Bases.Query3.eof do
    begin
    Bases.TrasApun.append;
    Bases.TrasApun.fieldbyname('LIN_CTA').asstring:=Bases.Query3.fieldbyname('LIN_CTA').asstring;
        if checkdato.itemindex=0 then
        Bases.TrasApun.fieldbyname('LIN_DEB').asFloat:=Bases.Query3.fieldbyname('LIN_DEB').asFloat-Bases.Query3.fieldbyname('LIN_HAB').asFloat
        else
        Bases.TrasApun.fieldbyname('LIN_DEB').asFloat:=Bases.Query3.fieldbyname('LIN_HAB').asFloat-Bases.Query3.fieldbyname('LIN_DEB').asFloat;
    Bases.TrasApun.fieldbyname('LIN_DEB').asstring:=FloatToStrF( Bases.TrasApun.fieldbyname('LIN_DEB').asfloat,ffFixed, 12, 2);
    Bases.TrasApun.post;
         Bases.Query3.next;
    end;
cue_ini:='523';
cue_fin:='523';
end;
    	 { Comparar Previsió }
     if checkdato.itemindex=0 then
     Taula1:=Dmalbaran.Facrec
     else
     Taula1:=DmCompras.Facrem;

    QueryCli.sql.clear;
    QueryCli.sql.add('SELECT SUM(ALB_PTS) as ALB_PTS, ALB_CLI,ALB_SERIE');
    QueryCli.sql.add('FROM '+  '"'+unitat+'\FACWIN\'+emp_act+'\'+Taula1.Tablename+'"');
    Querycli.sql.add('WHERE ALB_ANYT<='+any_act);
    Querycli.sql.add('AND ALB_CTA=""');
    QueryCli.sql.add('GROUP BY ALB_CLI,ALB_SERIE ORDER BY ALB_CLI');

  	  QueryCli.open;
      while not QueryCli.eof do
      begin
      grabar:=False;
          if not(BoxSerie.Checked) then     {serie A o B}
  	  begin
          Bases.Gserie.locate('G_COD',QueryCli.fieldbyname('ALB_SERIE').asstring,[]);
            if (Bases.Gserie.fieldbyname('G_IVA').asBoolean=False) and (Dbserie.text='B')
               or (Bases.Gserie.fieldbyname('G_IVA').asBoolean=True) and (Dbserie.text='A') then
            grabar:=True;
	  end;

           if (grabar) and (QueryCli.fieldbyname('ALB_CLI').asstring<>'') then
           begin
             if checkdato.itemindex=0 then     {cas client inexistent}
	     grabar:=Taula.Locate('CLI_COD',QueryCli.fieldbyname('ALB_CLI').asstring,[])
             else
             grabar:=Taula.Locate('G_COD',QueryCli.fieldbyname('ALB_CLI').asstring,[]);
              if not grabar then
              missatge('Error '+Ms(408)+' '+Ms(0)+' '+QueryCli.fieldbyname('ALB_CLI').asstring+' '+Ms(156),Ms(105),application,mb_ok+mb_iconinformation );
           end;

         if grabar then
         begin
              if Bases.TrasApun.locate('LIN_CTA', Taula.Fieldbyname('CLI_CON').asstring,[]) then
  	      Bases.TrasApun.Edit
              else
              begin
              Bases.TrasApun.append;
              Bases.TrasApun.fieldbyname('LIN_CTA').asstring:= Taula.Fieldbyname('CLI_CON').asstring;
              end;
               Bases.TrasApun.fieldbyname('LIN_HAB').asFloat:=Bases.TrasApun.fieldbyname('LIN_HAB').asFloat+QueryCli.fieldbyname('ALB_PTS').asFloat;
               Bases.TrasApun.fieldbyname('LIN_HAB').asstring:=FloatToStrF( Bases.TrasApun.fieldbyname('LIN_HAB').asfloat,ffFixed, 12, 2);
              Bases.TrasApun.post;
         end;
           QueryCli.next;
      end;
           { Compara els que son iguals }
              Bases.TrasApun.first;
          while not Bases.TrasApun.eof do
	  begin
             if Bases.TrasApun.fieldbyname('LIN_HAB').asFloat=Bases.TrasApun.fieldbyname('LIN_DEB').asfloat then
             Bases.TrasApun.delete
             else
             begin
	        try
                Bases.TrasApun.edit;
	        dgeneral.cuenta.Locate('G_COD', Bases.TrasApun.fieldbyname('LIN_CTA').asstring,[]);
	           Bases.TrasApun.fieldbyname('LIN_DES').asstring:=dgeneral.cuenta.fieldbyname('G_DES').asstring;
                Bases.TrasApun.Post;
	        except
	        end;
             Bases.TrasApun.next;
             end;
          end;

     Bases.query1.close;
     Bases.query1.sql.clear;
     Bases.Query1.sql.add('SELECT LIN_CTA as G_COD, LIN_DES as G_DES, LIN_DEB,LIN_HAB FROM');
     Bases.Query1.sql.add('"'+Bases.TRASAPUN.Tablename+'"');
     Bases.Query1.sql.add('ORDER BY LIN_CTA');
     Bases.query1.open;
end;



procedure TFrmLisProv.btnPantClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmLisProv.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMalbaran,DMAlbaran);
AbreData( TDMconta,DMConta);
AbreData( TDMcompras,DMCompras);

Tipo:=frm_general.Produc;

          if tipo=2  then //ficha artículo
          begin
   	    BtnBuscar.Datasource:=DGeneral.DataArt;
	    BtnBuscar.Camps.Clear;
	    BtnBuscar.Camps.Add('+0 '+Ms(0));
	    BtnBuscar.Camps.Add('+2 '+Ms(34));
	    BtnBuscar.Field := DGeneral.Articulo.Fields[2];
          end
          else
          begin
   	    BtnBuscar.Datasource:=DGeneral.DataProv;
	    BtnBuscar.Camps.Clear;
	    BtnBuscar.Camps.Add('+0 '+Ms(0));
	    BtnBuscar.Camps.Add('+1 '+Ms(36));
	    BtnBuscar.Camps.Add('+2 '+Ms(2));
	    BtnBuscar.Field := DGeneral.Proveed.Fields[1];
          end;

    Label7.Caption := Ms(284);
caption:= Ms(284)+' - '+ Ms(450);

     case tipo of
       1: begin        { Compara Prev.}
          caption:=Ms(57);
	  BtnBuscar.visible:=False;
          Panel1.visible:=False;
          checkDato.items.Add(Ms(102));
          checkDato.items.Add(Ms(284));
	end;
       0: begin       {List. Prov.}
          checkDato.items.Add(Ms(0));
          checkDato.items.Add(Ms(36));
          checkdato.items.Add('Contrapartida');
          end;
       2: begin       // List. Ficha Artículo
          caption:=Ms(467)+' '+Ms(94);
          label7.Caption:=Ms(94);
          checkDato.items.Add(Ms(0));
          checkDato.items.Add(Ms(136));
          end;
       end;
 checkDato.ItemIndex:=0;
end;


procedure TFrmLisProv.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);
CierraData(Dmconta);
CierraData(DmCompras);
Action:=caFree;
end;


procedure TFrmLisProv.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked;
end;


procedure TFrmLisProv.DBserieKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (Ord(key) <> 40) and (Ord(key) <> 38)  then
key:=0;
end;


procedure TFrmLisProv.DBserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;



end.

