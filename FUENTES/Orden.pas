unit Orden;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, Editdate,Quickrpt, DBGrids, buscar1,CheckLst,
  Variants, TxtRpt, Printers;

type
  TFrmOrden = class(TForm)
    Panel2: TPanel;
    Edit2: TEdit;
    Edit3: TEdit;
    Label4: TLabel;
    Label5: TLabel;
    Label7: TLabel;
    Label2: TLabel;
    Label8: TLabel;
    Animate1: TAnimate;
    Panel3: TPanel;
    BtnSAlir: TSpeedButton;
    BtnBuscar: Tbuscar1;
    Label9: TLabel;
    ComboGrup: TDBLookupComboBox;
    ComboProd: TDBLookupComboBox;
    Panel5: TPanel;
    Label15: TLabel;
    Label17: TLabel;
    Edit1: TEdit;
    Edit4: TEdit;
    Panel4: TPanel;
    Label11: TLabel;
    Label14: TLabel;
    Label21: TLabel;
    Edit7: TEdit;
    Edit8: TEdit;
    Panel1: TPanel;
    Label22: TLabel;
    Label23: TLabel;
    Label24: TLabel;
    Label25: TLabel;
    Label26: TLabel;
    EditDate3: TEditDate;
    EditDate4: TEditDate;
    Edit5: TEdit;
    Label3: TLabel;
    Label16: TLabel;
    Edit6: TEdit;
    BtnOk: TSpeedButton;
    Panel6: TPanel;
    Label20: TLabel;
    BoxSerie: TCheckBox;
    Dbserie: TDBLookupComboBox;
    TextReport: TTextReport;
    DBGCliVen: TDBLookupComboBox;
    Label19: TLabel;
    Panel8: TPanel;
    Panel7: TPanel;
    Checkr: TCheckBox;
    CheckVal: TCheckBox;
    checkdato: TRadioGroup;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnSalirClick(Sender: TObject);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
    procedure Edit1Error(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure EditDate1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure EditDate1Exit(Sender: TObject);
    procedure Edit2Enter(Sender: TObject);
    procedure EditDate4Exit(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
    procedure BoxSerieClick(Sender: TObject);
    procedure CheckValClick(Sender: TObject);

  private
    { Private declarations }
   impl:Boolean;
    Tlineas:Ttable;
    procedure ImpViaje;
  public
    { Public declarations }
 end;

var
     FrmOrden: TFrmOrden;

implementation

{$R *.DFM}
uses DataBases, Idiomas, DmAlbara, DmGeneral, General,Ucrear,RepViaje;



procedure TFrmOrden.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmOrden.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 Btnbuscar.SearchBtnClick(Self);
    if (Ord(key) = 40) and  not ((activeControl is TDBLookupComboBox)) then
    perform(wm_nextdlgctl,0, 0);
    if (Ord(key) = 38) and  not ((activeControl is TDBLookupComboBox)) then
    perform(wm_nextdlgctl,1,0);
end;


procedure TFrmOrden.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmOrden.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
// Suprimir con tecla Espacio
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=Null;
 key:=#0;
end;


procedure TFrmOrden.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconHand);
end;


procedure TFrmOrden.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmOrden.EditDate1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconHand);
end;


procedure TFrmOrden.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMalbaran,DMAlbaran);
 	Bases.GSerie.first;
	DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;
 	Dgeneral.Gart.first;
   	ComboGrup.KeyValue := Dgeneral.Gart.Fields[0].asString;
Edit2Enter(Sender);
        Label15.caption:=Ms(324)+' Inicial';
	Label17.caption:=Ms(324)+' Final';
        label22.caption:='';
        label24.caption:='';
        label2.caption:=Ms(64);
 Label7.Caption := Ms(125);
 Label9.caption:=MS(65);

BtnBuscar.Hint := 'Buscar '+Ms(125);
   editDate3.text:=DateToStr(date);
   editDate4.text:=DateToStr(date);
       caption:=Ms(347);
  Label21.caption:=MS(154)+Ms(288);
  Label23.caption:=Ms(225);
  Label19.caption:=Ms(212);
checkr.caption:=Ms(276);
checkVal.caption:=Ms(52);

checkdato.items.Add(Ms(0));
checkDato.items.Add(Ms(150));
checkDato.caption:=Ms(138);
checkdato.ItemIndex:=0;

impl:=Bases.EMPRESA.fieldbyname('EM_IMPL').asBoolean;  // Imprimir o no les linees amb Quan=0 i Dev=0
end;



procedure TFrmOrden.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DmAlbaran);
Action:=cafree;
end;

   
procedure TFrmOrden.EditDate1Exit(Sender: TObject);
begin
 label22.caption:=Ms(24+DayofWeek(strTodate(editDate3.text)));
end;


procedure TFrmOrden.Edit2Enter(Sender: TObject);
begin
 	BtnBuscar.Datasource:=dGeneral.DataCli;
	BtnBuscar.Camps.Clear;
	BtnBuscar.Camps.Add('+0 '+Ms(0));
        BtnBuscar.Camps.Add('+1 '+Ms(36));
        BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := dGeneral.clientes.fields[1];
end;


procedure TFrmOrden.EditDate4Exit(Sender: TObject);
begin
 label24.caption:=Ms(24+DayofWeek(strTodate(editDate4.text)));
end;

procedure TFrmOrden.btnOkClick(Sender: TObject);
var
mensa,donde,art_alb,Clave:string;
hay_grup,grabar:Boolean;
begin
  if (Edit8.Text='') then
  Edit8.Text:=Edit7.Text;

    if CheckR.Checked then
    mensa:='Imprimir '+ Checkr.Caption
    else
    mensa:='Imprimir '+ Caption;

 if missatge(mensa+'?',Ms(105),application,mb_yesno +MB_ICONQUESTION)<>6 then
 Exit;
 	   donde:='WHERE';
    Tlineas:= Dmalbaran.Alblin;
   try
  	   Bases.ALBTMP.close;
	   Bases.ALBTMP.EmptyTable;
	   Bases.ALBTMP.Open;

    Bases.queryCli.sql.clear;
    Bases.QueryCli.sql.add('SELECT alb_clave,alb_via,alb_serie,Alb_ruta,alb_num,ALB_CLI FROM albcab');
    {Serie}
    if not (BoxSerie.Checked) and (Dbserie.KeyValue<>null) then
    begin
	donde:='AND';
    Bases.QueryCli.sql.add('WHERE (ALB_SERIE='''+Dbserie.keyvalue+''')');
    end;
  	if (Edit7.Text<>'') and (Edit8.Text<>'') then
    	begin		{por numero}
     	Bases.QueryCli.sql.add(donde+' (ALB_NUM>='''+edit7.text+''')');
       	Bases.QueryCli.sql.add(' AND (ALB_NUM<='''+edit8.text+''')');
        end
        else
	begin           {por Fecha}
    	Bases.QueryCli.sql.add(donde+' (ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(EditDate3.text))+'")');
	Bases.QueryCli.sql.add(' AND (ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(EditDate4.text))+'")');
        end;

       	    if (Edit1.Text<>'') and (Edit4.Text<>'') then
            begin
	    Bases.QueryCli.sql.add(' AND (ALB_VIA>='''+edit1.text+''')');
    	    Bases.QueryCli.sql.add(' AND (ALB_VIA<='''+edit4.text+''')');
            end;
       	    if (Edit5.Text<>'') and (Edit6.Text<>'') then
            begin
	    Bases.QueryCli.sql.add(' AND (ALB_RUTA>='''+edit5.text+''')');
    	    Bases.QueryCli.sql.add(' AND (ALB_RUTA<='''+edit6.text+''')');
            end;

    	if (edit2.text<>'') or (edit3.text<>'') then   //ENTRE CLIENTS
	begin
    	Bases.QueryCli.sql.add('AND ( ALB_CLI >= '''+edit2.text+''')');
    	Bases.QueryCli.sql.add('AND ( ALB_CLI <= '''+edit3.text+''')');
        end;

    if Checkr.checked then              //Reparto Viajes
    Bases.QueryCli.sql.add('ORDER BY ALB_CLI,ALB_VIA')
    else
    Bases.QueryCli.sql.add('ORDER BY ALB_VIA,ALB_RUTA,ALB_SERIE,ALB_NUM');

	animate1.active:=True;
    Bases.QueryCli.open;
	animate1.active:=False;

          if Bases.QueryCli.Eof then
          begin
          Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconHand);
          Boxserie.setfocus;
          exit;
          end;

         if (CheckR.Checked) then
         begin
         ImpViaje;
         Exit;
         end;

        while not(Bases.QueryCli.EOF) do
        begin                           { Imprimir Orden Entrega }
	   Clave:=Bases.QueryCli.fieldbyname('ALB_CLAVE').asString;
           hay_grup:=False;
           art_alb:=Bases.QueryCli.fieldbyname('ALB_CLI').asString;

              DGENERAL.clientes.Locate('cli_cod',art_alb,[]);

          if (DBGCliVen.Text='') or (DBGCliVen.Text<>'') and (DGENERAL.clientes.fieldbyname('CLI_VEN').asString<>'')
                and (DGENERAL.clientes.fieldbyname('CLI_VEN').asString=DBGCliVen.keyvalue) then
          begin
                Tlineas.Locate('LIN_CLAVE',Clave,[]);

            while (Tlineas.FieldByName('LIN_CLAVE').ASString=Clave) and not(Tlineas.EOF) do
            begin
                grabar:=True;
            art_alb:=Tlineas.fieldbyname('lin_art').asstring;

            try
            if (Tlineas.Fieldbyname('LIN_CAN').AsFloat=0)    //No imprimir lineasa 0
            and (Tlineas.Fieldbyname('LIN_DEV').AsFloat=0) and not (impl) then
            Grabar:=False;

          	 if (ComboGrup.Text<>'') then
                    if (art_alb='') or not (Dgeneral.ARTICULO.locate('art_cod',art_alb,[]))
                      or (Dgeneral.ARTICULO.fieldbyname('art_gru').asString<>ComboGrup.KeyValue) then
                 Grabar:=False;

                 if (ComboProd.Text<>'') then
                    if (art_alb='') or (Tlineas.fieldbyname('lin_gru1').asString<>ComboProd.KeyValue) then
	         Grabar:=False;
            except
            end;
                     If grabar then
                     begin
	             hay_grup:=True;
        	     Bases.Albtmp.append;
                     Bases.Albtmp.FieldByName('lin_art').asstring:=art_alb;
                     Bases.Albtmp.FieldByName('lin_des').asstring:=Tlineas.fieldbyname('lin_des').asstring;
                     Bases.Albtmp.FieldByName('lin_clave').asstring:=Clave;
                     Bases.Albtmp.FieldByName('lin_can').asstring:=Tlineas.FieldByName('lin_can').asString;
                     Bases.Albtmp.FieldByName('lin_dev').asString:=Tlineas.FieldByName('lin_DEV').asString;
                     Bases.Albtmp.FieldByName('lin_gru1').asString:=Tlineas.FieldByName('lin_gru1').asString;
                     Bases.Albtmp.FieldByName('lin_pre').asString:=Tlineas.FieldByName('lin_pre').asString;
                     Bases.Albtmp.FieldByName('lin_car').asstring:=Tlineas.fieldbyname('lin_car').asstring;
                     end;
             Tlineas.Next;
             end;
            end;        // DBGCliVen

                 if hay_grup then
        	 begin
 	         Dmalbaran.ALBCAB.locate( 'Alb_clave', Clave,[]);
                     if ComboProd.Text<>'' then
 		     Dmalbaran.ImprimeAlb(Clave,Dmalbaran.DataCab,'Prod. '+ComboProd.Text,'3')
                     else
                     if ComboGrup.Text<>'' then
 		     Dmalbaran.ImprimeAlb(Clave,Dmalbaran.DataCab,ComboGrup.Text,'3')
                     else
 		     Dmalbaran.ImprimeAlb(Clave,Dmalbaran.DataCab,'ORD_ENT','3');
		 end;
         Bases.QueryCli.Next;
         end;
   except
   Missatge(Ms(231),Ms(105), Application, mb_ok+mb_iconhand);
   end;
Boxserie.setfocus;
end;




procedure TFrmOrden.ImpViaje;
var                           //Repartiment Viatges
total,canti:real;
serie,art_alb,clie,clave:string;
viaje:Integer;
Grabar:boolean;
aQRepViaje:TQRRepViaje;
begin
   while not(Bases.QueryCli.EOF) do
   begin
   Bases.ALBTMP.close;
   Bases.ALBTMP.EmptyTable;
   Bases.ALBTMP.Open;

	clie:=Bases.QueryCli.fieldbyname('ALB_CLI').asstring;
        total:=0;
	        DGENERAL.clientes.Locate('cli_cod',clie,[]);

      while not(Bases.QueryCli.EOF) and (clie=Bases.QueryCli.fieldbyname('ALB_CLI').asstring) do
      begin	        {mira albarán por albarán}
        if (DBGCliVen.Text='') or (DBGCliVen.Text<>'') and (DGENERAL.clientes.fieldbyname('CLI_VEN').asString<>'')
                and (DGENERAL.clientes.fieldbyname('CLI_VEN').asString=DBGCliVen.keyvalue) then
        begin
            Clave:=Bases.QueryCli.fieldbyname('ALB_CLAVE').asString;
            viaje:=Bases.QueryCli.fieldbyname('ALB_VIA').asInteger;
            serie:=Bases.QueryCli.fieldbyname('ALB_SERIE').asstring;

            Dmalbaran.ALBCAB.locate( 'Alb_clave', Clave,[]);
            total:=total+ Dmalbaran.ALBCAB.fieldbyname('ALB_PTS').asfloat;

	   Tlineas.locate( 'lin_clave', Clave,[]);

            while not(Tlineas.EOF) and (Clave=Tlineas.fields[0].asstring) do
            begin
            art_alb:=Tlineas.fieldbyname('LIN_ART').asString;
            Grabar:=True;

            try
            if (Tlineas.Fieldbyname('LIN_CAN').AsFloat=0)    //No imprimir lineas a 0
            and (Tlineas.Fieldbyname('LIN_DEV').AsFloat=0) and not (impl) then
            Grabar:=False;

	       if (ComboGrup.Text<>'') then
                 if (art_alb='') or not (Dgeneral.ARTICULO.locate('art_cod',art_alb,[]))
                      or (Dgeneral.ARTICULO.fieldbyname('art_gru').asString<>ComboGrup.KeyValue) then
               Grabar:=False;

               if (ComboProd.Text<>'') then
                 if (art_alb='') or (Tlineas.fieldbyname('lin_gru1').asString<>ComboProd.KeyValue) then
	       Grabar:=False;
            except
            end;


            if Grabar then
            begin
	       canti:=Tlineas.fieldbyname('LIN_can').asfloat;
     	     if  Bases.Albtmp.locate( 'lin_art',Tlineas.fieldbyname('LIN_ART').asstring,[]) then
             Bases.albtmp.edit
             else
             begin
             Bases.albtmp.append;
             Bases.Albtmp.fieldbyname('LIN_ART').asString:=Tlineas.fieldbyname('LIN_ART').asstring;
             Bases.Albtmp.fieldbyname('Lin_des').asString:=Tlineas.fieldbyname('LIN_DES').asstring;
             Bases.Albtmp.fieldbyname('Lin_FEC').asString:=EditDate3.text;
             Bases.Albtmp.fieldbyname('LIN_DOC').asString:= Tlineas.fieldbyname('LIN_NUM').asString;
             Bases.Albtmp.fieldbyname('ALB_VIA').asInteger:=viaje;
             end;

                case viaje of
           	 1:Bases.Albtmp.fieldbyname('LIN_CAN').asfloat:=Bases.Albtmp.fieldbyname('LIN_CAN').asFloat+canti;
                 2:Bases.Albtmp.fieldbyname('LIN_CAN2').asFloat:=Bases.Albtmp.fieldbyname('LIN_CAN2').asFloat+canti;
           	 3:Bases.Albtmp.fieldbyname('LIN_DEV2').asFloat:=Bases.Albtmp.fieldbyname('LIN_DEV2').asFloat+canti;
           	 4:Bases.Albtmp.fieldbyname('LIN_TOT1').asFloat:=Bases.Albtmp.fieldbyname('LIN_TOT1').asFloat+canti;
           	 5:Bases.Albtmp.fieldbyname('LIN_TOT2').asFloat:=Bases.Albtmp.fieldbyname('LIN_TOT2').asFloat+canti;
           	 6:Bases.Albtmp.fieldbyname('LIN_TOT3').asfloat:=Bases.Albtmp.fieldbyname('LIN_TOT3').asfloat+canti;
           	 7:Bases.Albtmp.fieldbyname('LIN_PRE').asFloat:=Bases.Albtmp.fieldbyname('LIN_PRE').asFloat+canti;
           	 8:Bases.Albtmp.fieldbyname('LIN_IVA').asFloat:=Bases.Albtmp.fieldbyname('LIN_IVA').asFloat+canti;
           	 9:Bases.Albtmp.fieldbyname('LIN_IMP').asFloat:=Bases.Albtmp.fieldbyname('LIN_IMP').asFloat+canti;
                 end;
	   	 Bases.Albtmp.fieldbyname('LIN_DEV').asfloat:=Bases.Albtmp.fieldbyname('LIN_DEV').asfloat+Tlineas.fieldbyname('LIN_DEV').asFloat;
                 Bases.albtmp.Post;
              end;
              Tlineas.Next
            end;
          end;     //DBGCliVen
       	     Bases.QueryCli.next;
        end;

          if not Bases.albtmp.eof then
          begin
	   Bases.query1.close;
	   Bases.query1.sql.clear;
           Bases.Query1.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');
                 if checkDato.ItemIndex=0 then
                 Bases.Query1.sql.add('ORDER BY LIN_ART')
                 else
                 Bases.Query1.sql.add('ORDER BY ALB_VIA,LIN_DOC');
	   Bases.query1.open;

            // IMPRESIO 24*11 NORNAL
                Bases.Gserie.locate('G_COD',serie,[]);

        	  aQRepViaje:=TQRRepViaje.Create(Self);
	    with aQRepViaje do
	    begin
               if (Bases.GSERIE.fieldbyname('G_IVA').asboolean=False) then
	       begin
                    	QRLabel10.Caption:='';
                     	QrDbtext9.Enabled:=False;
  			QRDbtext1.Enabled:=False;
                     	QRDbtext11.Enabled:=False;
			QRDbtext4.Enabled:=False;
			QRDbtext6.Enabled:=False;
			QRDbtext13.Enabled:=False;
			QRDbtext14.Enabled:=False;
			QRDbtext15.Enabled:=False;
			QRDbtext16.Enabled:=False;
			QRDbtext17.Enabled:=False;
			QRDbtext18.Enabled:=False;
    			QRDbtext19.Enabled:=False;
			QRDbtext21.Enabled:=False;
	         QRLabel15.Caption:=uppercase(caption);
	       end;
                        QRband4.Enabled:=checkVal.Checked;
                    QRLabel20.Caption:=uppercase(Ms(203))+' TOTAL:';
                    QRLabel21.Caption:=FloattostrF(Total,ffNumber,12,totDec);
		    QRLabel17.Caption:=UPPERCASE(MS(197))+' '+EditDate3.TEXT+' '+Ms(24+DayofWeek(strtodate(EditDate3.text)))+
                	' a '+EditDate4.TEXT+' '+Ms(24+DayofWeek(strtodate(EditDate4.text)));
		    QRLabel1.Caption:=UPPERCASE(Ms(34));
                 Print;
		 Free;
           end;
         end;
    end;
end;



procedure TFrmOrden.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['1'..'9', #8]) then
key:=#0;
end;


procedure TFrmOrden.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;

procedure TFrmOrden.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked; 
end;


procedure TFrmOrden.CheckValClick(Sender: TObject);
begin
ComboGrup.KeyValue:=Null;
ComboProd.KeyValue:=Null;
end;


end.
