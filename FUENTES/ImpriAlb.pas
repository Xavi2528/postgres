unit ImpriAlb;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, DBGrids, buscar1, Editdate,Variants, Printers, qrddlgs;

type
  TFrmImpriAlb = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    Panel1: TPanel;
    Label12: TLabel;
    Label4: TLabel;
    EditDate1: TEditDate;
    Panel4: TPanel;
    BtnBuscar: Tbuscar1;
    Edit1: TEdit;
    Edit2: TEdit;
    Label3: TLabel;
    Label6: TLabel;
    Panel5: TPanel;
    Label9: TLabel;
    Label10: TLabel;
    Label2: TLabel;
    Edit3: TEdit;
    Edit4: TEdit;
    EditDate2: TEditDate;
    Label5: TLabel;
    Animate1: TAnimate;
    Label7: TLabel;
    Label8: TLabel;
    Edit5: TEdit;
    Edit6: TEdit;
    Label11: TLabel;
    Label13: TLabel;
    Label14: TLabel;
    BtnImp: TSpeedButton;
    Label15: TLabel;
    Edit7: TEdit;
    Label16: TLabel;
    Edit8: TEdit;
    Panel6: TPanel;
    Label17: TLabel;
    BoxSerie: TCheckBox;
    DBserie: TDBLookupComboBox;
    Label1: TLabel;
    Label18: TLabel;
    checkdato: TRadioGroup;
    BtnMail: TSpeedButton;
    BtnPantalla: TSpeedButton;
    ReportPrinterDialog1: TReportPrinterDialog;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit3KeyPress(Sender: TObject; var Key: Char);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure EditDate1Exit(Sender: TObject);
    procedure EditDate2Exit(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
    procedure BoxSerieClick(Sender: TObject);
    procedure BoxSerieEnter(Sender: TObject);
    procedure BtnEmailClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnPantallaClick(Sender: TObject);
    procedure ReportPrinterDialog1BeforeOpenDataset(DataSet: TDataSet);
  private
    { Private declarations }
      NomDsource:Tdatasource;
      activat:boolean;
      Taula: TTable;
        Clave,campo:String;
      procedure ExecQuery(tipo:Integer);
  public
    { Public declarations }
      factura:string;
      tipoE:Integer;
      hay_com:boolean;
  end;

var
    FrmImpriAlb: TFrmImpriAlb;

implementation

{$R *.DFM}
uses DataBases,Utils, Ucrear , Idiomas, DmAlbara, DmCompra, DmGeneral,
     ImAlbFac, RepAlbara;


procedure TFrmImpriAlb.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmImpriAlb.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=117) and (Factura='G_ALB') then
 begin     {Tecla F6 impresión fra. albaranes -Roberto Asturias }
 ImpAlbFac:=TImpAlbFac.create(self);
		with ImpAlbFac do
        	try
	        showmodal;
    	    	finally
	        free;
    	        end;
 end;

 if (ord(key)=113) then
 btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmImpriAlb.BtnSalirClick(Sender: TObject);
begin
  close;
end;


procedure TFrmImpriAlb.BtnImpClick(Sender: TObject);
begin
ExecQuery(1);
end;

procedure TFrmImpriAlb.ExecQuery(tipo:Integer);
var
nformat:String;
imp,j:integer;
begin
tipoE:=tipo;
imp:=4;
   if (Edit2.Text='') then
   Edit2.Text:=Edit1.Text;

    Bases.queryCli.sql.clear;
    Bases.QueryCli.sql.add('SELECT ALB_CLAVE,ALB_VIA,ALB_CLI,ALB_RUTA,ALB_SERIE,ALB_NUM');
    Bases.QueryCli.sql.add('FROM '+Taula.Tablename+' WHERE ALB_CLAVE=ALB_CLAVE' );

    if not (BoxSerie.Checked) and (Dbserie.KeyValue<>null) then
    Bases.QueryCli.sql.add('AND (ALB_SERIE='''+Dbserie.Text+''')');

	if (Edit1.Text<>'') and (Edit2.Text<>'') then
    	begin
     	Bases.QueryCli.sql.add('AND (ALB_NUM>='''+edit1.text+''')');
       	Bases.QueryCli.sql.add(' AND (ALB_NUM<='''+edit2.text+''')');
        end
        else
	begin
    	Bases.QueryCli.sql.add('AND (ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(EditDate1.text))+'")');
	Bases.QueryCli.sql.add(' AND (ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(EditDate2.text))+'")');
        end;

   	    if (Edit3.Text<>'') and (Edit4.Text<>'') then
            begin	{ solo en albaranes }
	    Bases.QueryCli.sql.add(' AND (ALB_VIA>='''+edit3.text+''')');
    	    Bases.QueryCli.sql.add(' AND (ALB_VIA<='''+edit4.text+''')');
            end;
       	    if (Edit7.Text<>'') and (Edit8.Text<>'') then
            begin	{ solo en albaranes }
	    Bases.QueryCli.sql.add(' AND (ALB_RUTA>='''+edit7.text+''')');
    	    Bases.QueryCli.sql.add(' AND (ALB_RUTA<='''+edit8.text+''')');
            end;

    	if (edit5.text<>'') or (edit6.text<>'') then   //ENTRE CLIENTS
        begin
    	Bases.QueryCli.sql.add('AND ( ALB_CLI >= '''+edit5.text+''')');
    	Bases.QueryCli.sql.add('AND ( ALB_CLI <= '''+edit6.text+''')');
        end;

	   if factura='G_ALB' then
           begin
           imp:=2;
              case checkdato.Itemindex of
               0: Bases.QueryCli.sql.add('ORDER BY ALB_VIA,ALB_RUTA,ALB_SERIE,ALB_NUM');
               1: Bases.QueryCli.sql.add('ORDER BY ALB_SERIE,ALB_NUM');
               2: Bases.QueryCli.sql.add('ORDER BY ALB_CLI,ALB_SERIE,ALB_NUM');
              end;
           end
           else        //F.Venda, Pedido, Compres
           begin
               if checkdato.Itemindex=0 then
               Bases.QueryCli.sql.add('ORDER BY ALB_SERIE,ALB_NUM')
               else
               Bases.QueryCli.sql.add('ORDER BY ALB_CLI,ALB_SERIE,ALB_NUM');
           end;

	    animate1.active:=True;
        Bases.QueryCli.open;
  	   animate1.active:=False;

        if Bases.QueryCli.Eof then
        Begin
        Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconHand);
        Exit;
        end;

              //Busca l'impresora
    if (Bases.GTIPOIMP.locate('G_COD',Imp,[])) and (Bases.GTIPOIMP.fieldbyname('G_NOM').asString<>'') then
    try
    Printer.Refresh;
        for J:=0 to Printer.Printers.Count-1 do   //Busca L'IMPRESORA per nom
           if copy(trim(Printer.Printers.Strings[J]),1,10) = copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
           ImpLis:=J;
    except
    end;
              Bases.QueryCli.First;
         while not(Bases.QueryCli.EOF) do   //Imprimir albarans/Factures
         begin
         Clave:=Bases.QueryCli.fieldbyname('ALB_CLAVE').asString;
         Taula.locate( 'ALB_CLAVE', Clave,[]);

         E_title:=copy(factura,pos('_',factura)+1,length(factura))+'-'+Clave; //No tocar

            if hay_com then       //Compres/COMANDES
            begin
            Dgeneral.PROVEED.Locate('G_COD',Taula.fieldbyname('ALB_CLI').asString,[]);
              if tipoE=3 then     //Enviar Email
              E_mail:= trim(Dgeneral.PROVEED.fieldbyname('G_MAIL').asString)+';'+mS(150)+' '+Clave+' '+Dgeneral.PROVEED.fieldbyname('G_DES').asString;
                nformat:=Dgeneral.PROVEED.fieldbyname(campo).asString;
            ReportPrinterDialog1.PrinterSettings.PrinterIndex:=ImpLis;

                Bases.Gimpres.Locate('G_COD',nformat,[]);
                nformat:=Bases.Gimpres.fields[2].asString;      //nom de l'arxiu a imprimir

                   if (tipo<>1) then     // PANTALLA
                   begin
                     if pos('QR2',Nformat)=0 then
                     begin
                        if (Factura='G_ALBC') then
                        nformat:='ALBCOMPRA24x11.QR2'
                        else
                        nformat:='PEDIDO24x11.QR2';
                      end;
                    ReportPrinterDialog1.PreviewReport(unitat+'\facwin\'+Nformat);
                   end
                   else                  //IMPRESORA
                   begin
                       if pos('QR2',Nformat)>0 then
                       ReportPrinterDialog1.PrintReport(unitat+'\facwin\'+Nformat)
                       else
                        if (Factura='G_ALBC') or (Factura='G_PED') then   //POR MS-DOS
                        Dmalbaran.ImprimeAlb(Clave,NomDSource,'@','2')
                        else
                        Dmalbaran.ImprimeAlb(Clave,NomDSource,'@1','4');
                   end;
            end;

           if not hay_com then      //Albarà/Factura venda PANTALLA O IMPRESORA
           begin
           Dgeneral.clientes.locate('CLI_COD',Taula.fieldbyname('ALB_CLI').asString ,[]);
               nformat:=Dgeneral.clientes.fieldbyname(campo).asString;
           ReportPrinterDialog1.PrinterSettings.PrinterIndex:=ImpLis;

                 if Dgeneral.clientes.fieldbyname('CLI_NCOP').asString<>'' then
                 ReportPrinterDialog1.PrinterSettings.copies:=Dgeneral.clientes.fieldbyname('CLI_NCOP').asInteger;

                     if (Factura='G_FAC') then
                     begin
                        if Dgeneral.clientes.fieldbyname('CLI_NCOP1').asString<>'' then
                        ReportPrinterDialog1.PrinterSettings.copies:=Dgeneral.clientes.fieldbyname('CLI_NCOP1').asInteger;
                     end;

                    Bases.Gimpres.Locate('G_COD',nformat,[]);
                    nformat:=Bases.Gimpres.fields[2].asString;      //nom de l'arxiu a imprimir

                    if tipoE=3 then     //Enviar Email
                    E_mail:= trim(dGeneral.clientes.fieldbyname('CLI_MAIL').asString)+';'+mS(150)+' '+Clave+' '+dGeneral.clientes.fieldbyname('CLI_RAZ').asString;

                          if (tipo<>1) then     // PANTALLA
                          begin
                              if pos('QR2',Nformat)=0 then
                              begin
                                if (Factura='G_ALB') then
                                nformat:='ALBARAN24x11.QR2'
                                else
                                nformat:='FACTURA24x11.QR2';
                              end;
                            ReportPrinterDialog1.PreviewReport(unitat+'\facwin\'+Nformat);

                               if (Factura='G_FAC') and (Taula.FieldByName('ALB_PTS2').AsString<>'')
                            	  and (Taula.FieldByName('ALB_PTS2').AsString<>'0') then   //Fra. del % parte 2
                               begin
                               Bases.Gimpres.Locate('G_COD',Dgeneral.clientes.fieldbyname('CLI_IA2').asString,[]);
                               ReportPrinterDialog1.PreviewReport(unitat+'\facwin\'+Bases.Gimpres.fields[2].asString);
                               end;
                          end
                          else                  // IMPRESORA
                          begin
                             if (Factura='G_ALB') and (Dgeneral.clientes.fieldbyname('cli_ialb').asboolean=True)
                                   or (Factura='G_ALB') and (Dgeneral.clientes.fieldbyname('cli_ialb').asString='') or (Factura='G_FAC') then
                             begin
                               if pos('QR2',Nformat)>0 then    //POR QR
                               begin
                               ReportPrinterDialog1.PrintReport(unitat+'\facwin\'+Nformat);
                                    if (Factura='G_FAC') and (Taula.FieldByName('ALB_PTS2').AsString<>'')
                                      and (Taula.FieldByName('ALB_PTS2').AsString<>'0') then   //Fra. del % parte 2
                                    begin
                                    Bases.Gimpres.Locate('G_COD',Dgeneral.clientes.fieldbyname('CLI_IA2').asString,[]);
                                    ReportPrinterDialog1.PrintReport(unitat+'\facwin\'+Bases.Gimpres.fields[2].asString);
                                    end;
                               end
                               else
                                 if (Factura='G_ALB') then    //ANTIGUO por MSDOS
                                 Dmalbaran.ImprimeAlb(Clave,NomDSource,'','2')
                                 else
                                 Dmalbaran.ImprimeAlb(Clave,NomDSource,'','4');
                             end;
                      end;
            end;
              Bases.QueryCli.Next;
         end;

if tipo=3 then
Missatge('Enviar E-Mail',Ms(115),Application, mb_ok+mb_iconInformation);
 E_mail:='';
Boxserie.setfocus;
end;


procedure TFrmImpriAlb.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DmAlbaran);
if hay_com then
CierraData( DMCompras);
end;


procedure TFrmImpriAlb.Edit3KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['1'..'9', #8]) then
key:=#0;
end;


procedure TFrmImpriAlb.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmImpriAlb.EditDate1Exit(Sender: TObject);
begin
label12.caption:=Ms(24+DayofWeek(strTodate(editDate1.text)));
end;


procedure TFrmImpriAlb.EditDate2Exit(Sender: TObject);
begin
label5.caption:=Ms(24+DayofWeek(strTodate(editDate2.text)));
end;


procedure TFrmImpriAlb.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmImpriAlb.BoxSerieClick(Sender: TObject);
begin
Dbserie.Visible :=not Boxserie.Checked;
end;

procedure TFrmImpriAlb.BoxSerieEnter(Sender: TObject);
begin
Label1.caption:='';
end;


procedure TFrmImpriAlb.BtnEmailClick(Sender: TObject);
begin
ExecQuery(3);
end;


procedure TFrmImpriAlb.FormActivate(Sender: TObject);
begin
if activat then
Exit;

AbreData( TDMalbaran,DMAlbaran);
activat:=True;

if Factura='G_ALB' then
begin
Label18.caption:='Tecla F6 - Imprimir '+Ms(455);
    checkdato.items.Add(Ms(324)+'+Ruta');
end;
    checkDato.items.Add(Ms(150));   //no tocar de aqui
    checkdato.items.Add(Ms(0));
    checkDato.caption:=Ms(138);

if (Factura='G_ALBC') or (Factura='G_FC') or (Factura='G_PED') then
hay_com:=True;

if hay_com then         //Compras 
begin
AbreData( TDMcompras,DMCompras);
NomDSource:=DmCompras.Datalbmc;
campo:='G_IMPA';

if Factura='G_FC' then
begin
BtnMail.Visible:=False;
BtnPantalla.Visible:=False;
NomDSource:=DmCompras.Datafacmc;
campo:='G_IMPF';
end;

if Factura='G_PED' then
begin
NomDSource:=DmCompras.DatalbmPed;
campo:='G_IMPC';
end;

Panel5.visible:=False;
Label11.caption:=Ms(284);
end
else
begin
campo:='CLI_IMPA';
    if Factura='G_ALB' then
    NomDSource:=Dmalbaran.DataCab
    else
    begin
    NomDSource:=Dmalbaran.DataFac;
    Panel5.visible:=False;
    campo:='CLI_IMPF';
    end;
end;
 Taula:= NomDsource.Dataset as Ttable;

    BtnBuscar.Datasource:=NomDSource;
    BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+1 Docum.');
    BtnBuscar.Camps.Add('+2 Serie');

    if Factura='G_ALB' then
    BtnBuscar.Camps.Add('+8 '+Ms(324));

    BtnBuscar.Camps.Add('+4 '+Ms(197));

    if (Factura='G_ALBC') or (Factura='G_FC') or (Factura='G_PED') then
    BtnBuscar.Camps.Add('+3 '+Ms(284))
    else
    BtnBuscar.Camps.Add('+3 '+Ms(125));

    BtnBuscar.Camps.Add('+5 '+Ms(203));
    BtnBuscar.Field := Taula.Fields[1];

  Label4.caption:=Ms(197);
  Label2.caption:=Ms(288);
  Label9.caption:=Ms(324)+' '+Ms(172);
  Label10.caption:=Ms(324)+' Al';
  Label15.caption:='Ruta '+Ms(172);
  Label12.caption:='';
  Label5.caption:='';
  EditDate1.text:=datetostr(date);
  EditDate2.text:=datetostr(date);
      checkDato.ItemIndex:=0;

caption:='Imprimir '+Ms(288);
Label11.caption:=Ms(125);
end;

procedure TFrmImpriAlb.FormCreate(Sender: TObject);
begin
Bases.Gserie.First;
DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;
end;


procedure TFrmImpriAlb.BtnPantallaClick(Sender: TObject);
begin
ExecQuery(2);
end;


procedure TFrmImpriAlb.ReportPrinterDialog1BeforeOpenDataset(
  DataSet: TDataSet);
begin

If (DataSet is TQuery) then
begin
   if (Dataset.Name='ALBARAN') or (Dataset.Name='FACTURA') or (Dataset.Name='PEDIDO') then
      With TQuery(DataSet) Do
      begin
       SQL.Delete(SQL.Count-1);
       SQL.Add('SELECT * from '+Taula.Tablename+' WHERE ALB_CLAVE="'+clave+'"');
       end;
end;

If (DataSet is TQuery) AND (Dataset.Name='DETALLADA') then
      With TQuery(DataSet) Do
      begin
       SQL.Delete(SQL.Count-1);
       SQL.Add('SELECT * from ALBCAB WHERE ALB_FACT="'+clave+'"'+' ORDER BY ALB_FEC');
       end;

If (DataSet is TQuery) AND (Dataset.Name='EMPRESA') then
      With TQuery(DataSet) Do
      begin
       SQL.Delete(SQL.Count-1);
       SQL.Add('SELECT * from '+'"'+unitat+'\facwin\EMPRESA.db"'+' WHERE EM_COD="'+emp_act+'"'+' AND EM_ANY="'+any_act+'"');
       end;

If (DataSet is TQuery) AND (Dataset.Name='VENCIMIENTO') then
      With TQuery(dataSet) Do
      begin
       SQL.Delete(SQL.Count-1);
       SQL.Add('SELECT * from FACREC WHERE ALB_CLAVEF="'+Clave+'"'+'AND ALB_ANYT="'+any_act+'"'+' ORDER BY ALB_FEC');
       end;

end;

end.

