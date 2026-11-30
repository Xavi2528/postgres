unit ImAlbFac;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, DBGrids, buscar1, Editdate,Variants;

type
  TImpAlbFac = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    Panel1: TPanel;
    Label12: TLabel;
    Label4: TLabel;
    EditDate1: TEditDate;
    BtnBuscar: Tbuscar1;
    Animate1: TAnimate;
    Label7: TLabel;
    Edit2: TEdit;
    Edit3: TEdit;
    Label11: TLabel;
    Label13: TLabel;
    Label14: TLabel;
    BtnaAcepta: TSpeedButton;
    ALBCAB: TTable;
    DATACAB: TDataSource;
    EditDate2: TEditDate;
    Label1: TLabel;
    Label2: TLabel;
    DBGCliVen: TDBLookupComboBox;
    Label3: TLabel;
    DBserie: TDBLookupComboBox;
    Label17: TLabel;
    checkdato: TRadioGroup;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnaAceptaClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure EditDate1Exit(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
    procedure EditDate2Exit(Sender: TObject);
    procedure DBGCliVenKeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
      Taulal: TTable;
  public
    { Public declarations }
  end;

var
    ImpAlbFac: TImpAlbFac;

implementation

{$R *.DFM}
uses DataBases,Utils, Ucrear , Idiomas, DmAlbara, DmGeneral;


procedure TImpAlbFac.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TImpAlbFac.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 btnbuscar.SearchBtnClick(Self);
end;


procedure TImpAlbFac.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TImpAlbFac.BtnaAceptaClick(Sender: TObject);
var
Clave:String;
L,num_alb:integer;
ref,clie,des_alb,iva_alb,dto_lin,art_alb:string;
hay_dto,pre_alb,calcul,can_alb,dev_alb:real;
hay_alb,Req,Buscar,iva_inc:Boolean;
begin
animate1.active:=True;
 Bases.queryCli.sql.clear;
 Bases.QueryCli.sql.add('SELECT alb_clave,alb_serie,alb_num,ALB_CLI,ALB_DTO FROM ALBCAB');
 Bases.QueryCli.sql.add('WHERE (ALB_SERIE='''+Dbserie.keyvalue+''')');
 Bases.QueryCli.sql.add('AND (ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(EditDate1.text))+'")');
 Bases.QueryCli.sql.add('AND (ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(EditDate2.text))+'")');

    	if (edit2.text<>'') or (edit3.text<>'') then   //ENTRE CLIENTS
	begin
       	Bases.QueryCli.sql.add('AND ( ALB_CLI >= '''+edit2.text+''')');
    	Bases.QueryCli.sql.add('AND ( ALB_CLI <= '''+edit3.text+''')');
        end;

  Bases.QueryCli.sql.add('ORDER BY ALB_CLI,ALB_CLAVE');
  Bases.QueryCli.open;
animate1.active:=False;
hay_alb :=False;

 while not(Bases.QueryCli.EOF) do
 begin
 clie:=Bases.QueryCli.fieldbyname('ALB_CLI').asstring;
 Dgeneral.clientes.Locate('cli_cod',clie,[]);

    if (DBGCliVen.Text='') or (DBGCliVen.Text<>'') and (DGENERAL.clientes.fieldbyname('CLI_VEN').asString<>'')
              and (DGENERAL.clientes.fieldbyname('CLI_VEN').asString=DBGCliVen.keyvalue) then
    begin
    Dmalbaran.MaxIvas.clear;
    hay_dto:=0;
    hay_alb:=True;

        try
        Bases.ALBTMP.close;
        Bases.ALBTMP.EmptyTable;
        Bases.ALBTMP.Open;
	except
	Missatge(Ms(231),Ms(105), Application, mb_ok+mb_iconhand);
	exit;
	end;
        ref:='';
        	Bases.Gserie.locate( 'G_cod', Dbserie.Text,[]);
  	   	num_alb:=Bases.Gserie.Fieldbyname('G_ALB').asInteger+1;

           iva_inc:=DGENERAL.clientes.fieldbyname('cli_inc').asBoolean;
	   req:=DGENERAL.clientes.FieldByName('CLI_REQ').asboolean;

       	       {  Albarán Factura por cada cliente }
     	while not(Bases.QueryCli.EOF)
          and (clie=Bases.QueryCli.fieldbyname('ALB_CLI').asstring) do
        begin
        hay_dto:=Bases.QueryCli.fieldbyname('ALB_DTO').asFloat;
        Clave:=Bases.QueryCli.fieldbyname('ALB_CLAVE').asString;

            if ref='' then
            ref:=clave
            else
    	    ref:=ref+'/'+clave;

                Taulal.Locate('Lin_clave', Clave,[]);

             while not (Taulal.eof)
       		  and (Taulal.FieldByName('LIN_CLAVE').AsString = Clave) do
    	     begin                 {Suma las Lineas del albarán}
                 Buscar:=True;
	        can_alb:=Taulal.fieldbyname('LIN_CAN').asFloat;
                dev_alb:=Taulal.fieldbyname('LIN_DEV').asFloat;
                pre_alb:=0;
                iva_alb:='0';
                dto_lin:='0';
           	art_alb:=Taulal.fieldbyname('LIN_ART').asstring;
           	des_alb:=Taulal.fieldbyname('LIN_DES').asstring;

                if Taulal.fieldbyname('LIN_PRE').asString<>'' then
	        pre_alb:=Taulal.fieldbyname('LIN_PRE').asFloat;
                if Taulal.fieldbyname('LIN_IVA').asString<>'' then
	        iva_alb:=Taulal.fieldbyname('LIN_IVA').asString;
                if Taulal.fieldbyname('LIN_DTO').asString<>'' then
      		dto_lin:=Taulal.fieldbyname('LIN_DTO').asString;

                if (art_alb<>'') then
                  if (bases.albtmp.locate('LIN_ART'+';'+'LIN_DES'+';'+'LIN_PRE'+';'+'LIN_IVA'+';'+'LIN_DTO',vararrayof([art_alb,des_alb,pre_alb,iva_alb,dto_lin]),[])) then
                  Buscar:=false;

             if buscar then
    	     begin
             Bases.Albtmp.append;
	     Bases.Albtmp.FieldByName('lin_art').asstring:=art_alb;
             Bases.Albtmp.FieldByName('LIN_DES').AsString :=des_alb;
             Bases.Albtmp.FieldByName('LIN_clave').asstring:=dbSerie.Text+trim(inttostr(num_alb));
             end
             else
             Bases.Albtmp.Edit;

	     	 Bases.Albtmp.FieldByName('LIN_CAN').ASFloat := Bases.Albtmp.FieldByName('LIN_CAN').ASFloat+can_alb;
	         Bases.Albtmp.FieldByName('LIN_DEV').asFloat := Bases.Albtmp.FieldByName('LIN_DEV').asFloat+dev_alb;
                 Bases.Albtmp.FieldByName('LIN_PRE').asFloat:= pre_alb;
                 Bases.Albtmp.FieldByName('LIN_IVA').AsString := iva_alb;
	     	 Bases.Albtmp.FieldByName('LIN_DTO').Asstring := dto_lin;
             Bases.Albtmp.Post;
             Taulal.Next;
	    end;
		Bases.QueryCli.Next;
          end;
       	{ Realiza los calculos }
                Bases.albtmp.First;
           	while not (Bases.albtmp.Eof) do
		begin
	        can_alb:=Bases.Albtmp.fieldbyname('LIN_CAN').asFloat;
                dev_alb:=Bases.Albtmp.fieldbyname('LIN_DEV').asFloat;
                       calcul :=(can_alb-dev_alb)*(Bases.Albtmp.FieldByName('LIN_PRE').AsFloat);
	  	       calcul := calcul - (calcul * (Bases.Albtmp.FieldByName('LIN_DTO').AsFloat)/100);
		Bases.Albtmp.Edit;
                Bases.Albtmp.FieldByName('LIN_IMP').AsString:= FormatNum(7,Floattostr(calcul),totDec,12);
                Bases.Albtmp.post;
                    Dmalbaran.calcularTotal(Bases.Albtmp);
                Bases.Albtmp.next;
                end;

             ALBCAB.append;
             ALBCAB.FieldByName('ALB_NUM').asInteger:=num_alb;
             ALBCAB.FieldByName('ALB_SERIE').asstring:=dbSerie.Text;
             ALBCAB.FieldByName('alb_clave').asstring:=dbSerie.Text+trim(inttostr(num_alb));
             ALBCAB.FieldByName('alb_cli').asstring:=clie;
             ALBCAB.FieldByName('alb_REF').asstring:=ref;
             ALBCAB.FieldByName('alb_veh').asstring:=EditDate1.text;
	     ALBCAB.FieldByName('alb_fec').asstring:=EditDate2.text;

             if (hay_dto<>0) then      //agafa el Dto de l'albarà i no del client
             ALBCAB.FieldByName('ALB_DTO').asfloat:= hay_dto;

	     ALBCAB.FieldByName('ALB_PAGO').AssTring:= dGeneral.CLIENTES.FieldByName('CLI_FOR').asstring;
	     ALBCAB.Post;
                	Dmalbaran.GrabarCabecera(hay_dto,ALBCAB,Iva_Inc,Req);

                // Ordena les línees d'albarà per codi d'article 28/07/04
     Bases.query1.close;
     Bases.query1.sql.clear;
     Bases.Query1.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');
     Bases.Query1.sql.add('ORDER BY LIN_ART');
     Bases.query1.open;

       try
       Bases.ALBTMP.close;
       Bases.ALBTMP.EmptyTable;
       Bases.ALBTMP.Open;

             while not (Bases.Query1.eof) do    //volca les dades al temporal
             begin
                Bases.ALBTMP.append;
             for L:=0 to Bases.Query1.FieldCount-1 do
             Bases.ALBTMP.fieldbyname(Bases.Query1.fields[L].fieldname).asstring:=Bases.Query1.fields[L].asstring;
                Bases.ALBTMP.Post;
            Bases.query1.next;
            end;
       except
       end;
                  // Imprime
        try
           if CheckDato.ItemIndex=0 then
           Dmalbaran.ImprimeAlb(Clave,DATACAB,'AS','2')    //Resum Albarans formato albarán
           else
           Dmalbaran.ImprimeAlb(Clave,DATACAB,'ASR','2');  //Resum Albarans formato Resumen
        except
	Missatge('Imprimir '+Ms(231),Ms(105), Application, mb_ok+mb_iconhand);
        end;

       if ALBCAB.locate( 'Alb_clave', trim(Dbserie.text) + trim(inttostr(num_alb)),[]) then
       ALBCAB.Delete;
   end
   else
   Bases.QueryCli.Next;   //DBGCliVen
   end;

   if not hay_alb then
   begin
   Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconHand);
   exit;
   end;
end;



procedure TImpAlbFac.FormCreate(Sender: TObject);
begin
caption:='Imprimir '+Ms(455);
label3.caption:=Ms(212);
Label11.caption:=Ms(125);
DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;

   checkdato.items.Add(Ms(198));
   checkdato.items.Add(Ms(455));
   checkDato.caption:='Imprimir '+Ms(121)+Ms(150);
   checkDato.itemindex:=0;

AbreData( TDMalbaran,DMAlbaran);
    Taulal:=Dmalbaran.Alblin;
ALBcab.open;
end;



procedure TImpAlbFac.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DmAlbaran);
Albcab.close;
end;


procedure TImpAlbFac.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TImpAlbFac.EditDate1Exit(Sender: TObject);
begin
label12.caption:=Ms(24+DayofWeek(strTodate(editDate1.text)));
end;


procedure TImpAlbFac.FormActivate(Sender: TObject);
begin
BtnBuscar.Datasource:= dgeneral.DataCli;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(36));
BtnBuscar.Camps.Add('+2 '+Ms(2));
BtnBuscar.Field := Dgeneral.clientes.Fields[1];
  Label4.caption:=Ms(197);
  Label12.caption:='';
  Label2.caption:='';
  EditDate1.text:=datetostr(date);
  EditDate2.text:=datetostr(date);
end;


procedure TImpAlbFac.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TImpAlbFac.EditDate2Exit(Sender: TObject);
begin
label2.caption:=Ms(24+DayofWeek(strTodate(editDate2.text)));
end;

procedure TImpAlbFac.DBGCliVenKeyPress(Sender: TObject; var Key: Char);
begin
// Suprimir con tecla Espacio
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=Null;
 key:=#0;
end;


end.

