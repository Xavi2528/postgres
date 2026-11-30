unit ImpAlb1;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, DBGrids, buscar1, Editdate,Variants, Printers, Keyboard,
  qrddlgs;

type
  TFrmImpAlb1 = class(TForm)
    Panel2: TPanel;
    Panel6: TPanel;
    Label17: TLabel;
    BoxSerie: TCheckBox;
    Label18: TLabel;
    BtnSalir: TSpeedButton;
    Panel4: TPanel;
    Label3: TLabel;
    Label6: TLabel;
    Label2: TLabel;
    Edit1: TEdit;
    Edit2: TEdit;
    DBSerie: TDBLookupComboBox;
    Panel1: TPanel;
    Label4: TLabel;
    Label7: TLabel;
    Label8: TLabel;
    EditDate1: TEditDate;
    EditDate2: TEditDate;
    Keyboard1: TKeyboard;
    BtnImp: TSpeedButton;
    BtnMail: TSpeedButton;
    BtnPantalla: TSpeedButton;
    ReportPrinterDialog1: TReportPrinterDialog;
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
    procedure BoxSerieClick(Sender: TObject);
    procedure BtnEmailClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnPantallaClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure ReportPrinterDialog1BeforeOpenDataset(DataSet: TDataSet);
  private
    { Private declarations }
       Taula: TTable;
      Clave,campo:String;
      imp:Integer;
      procedure ExecQuery(tipo:Integer);
  public
    { Public declarations }
      factura:string;
      tipoE:Integer;
  end;

var
    FrmImpAlb1: TFrmImpAlb1;

implementation

{$R *.DFM}
uses DataBases,Utils, Ucrear , Idiomas, DmAlbara, DmCompra, DmGeneral,
     ImAlbFac, Repalb1, RepAlbara;


procedure TFrmImpAlb1.BtnSalirClick(Sender: TObject);
begin
  close;
end;


procedure TFrmImpAlb1.BtnImpClick(Sender: TObject);
begin
ExecQuery(1);
end;



procedure TFrmImpAlb1.ExecQuery(tipo:Integer);
var
j:integer;
nformat:String;
begin
tipoE:=tipo;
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
    Bases.QueryCli.sql.add('ORDER BY ALB_SERIE,ALB_NUM');

       Bases.QueryCli.open;
            if Bases.QueryCli.Eof then
            begin
            Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconHand);
            Exit;
            end;

    if (Bases.GTIPOIMP.locate('G_COD',Imp,[])) and (Bases.GTIPOIMP.fieldbyname('G_NOM').asString<>'') then
    try
    Printer.Refresh;
        for J:=0 to Printer.Printers.Count-1 do   //Busca L'IMPRESORA per nom
           if copy(trim(Printer.Printers.Strings[J]),1,10) = copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
           ImpLis:=J;
    except
    end;

         while not(Bases.QueryCli.EOF) do   //Imprimir albarans/Factures
         begin
         Clave:=Bases.QueryCli.fieldbyname('ALB_CLAVE').asString;
         Taula.locate( 'ALB_CLAVE', Clave,[]);

                  E_title:=copy(factura,pos('_',factura)+1,length(factura))+'-'+Clave; //No tocar

          if (Factura='G_ALB') then   // ALBARANS VENDA
          begin
          Dgeneral.clientes.locate('CLI_COD',Taula.fieldbyname('ALB_CLI').asString ,[]);
               nformat:=Dgeneral.clientes.fieldbyname(campo).asString;
           ReportPrinterDialog1.PrinterSettings.PrinterIndex:=ImpLis;
           if Dgeneral.clientes.fieldbyname('CLI_NCOP').asString<>'' then
           ReportPrinterDialog1.PrinterSettings.copies:=Dgeneral.clientes.fieldbyname('CLI_NCOP').asInteger;
           Bases.Gimpres.Locate('G_COD',nformat,[]);
           nformat:=Bases.Gimpres.fields[2].asString;      //nom de l'arxiu a imprimir

           if tipoE=3 then     //Enviar Email
           E_mail:= trim(dGeneral.clientes.fieldbyname('CLI_MAIL').asString)+';'+mS(150)+' '+Clave+' '+dGeneral.clientes.fieldbyname('CLI_RAZ').asString;

                         if (tipo<>1) then     // PANTALLA
                         begin
                           if pos('QR2',Nformat)=0  then
                           nformat:='ALBARAN24x11.QR2';
                         ReportPrinterDialog1.PreviewReport(unitat+'\facwin\'+Nformat);
                         end
                         else
                         begin
                            if pos('QR2',Nformat)>0 then    //POR QR
                            ReportPrinterDialog1.PrintReport(unitat+'\facwin\'+Nformat)
                            else
                            Dmalbaran.ImprimeAlb(Clave,Dmalbaran.DataCab,'','2')
                         end;
          end
          else     //COMPRES COMANDES / ALBARANS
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
                        if (Factura='G_ALBC') then   //POR MS-DOS
                        Dmalbaran.ImprimeAlb(Clave,DmCompras.Datalbmc,'@','2')
                        else
                        Dmalbaran.ImprimeAlb(Clave,DmCompras.DatalbmPed,'@','2');
                   end;
          end;   //fin
       Bases.QueryCli.Next;
   end;

if tipo=3 then
Missatge('Enviar E-Mail',Ms(115),Application, mb_ok+mb_iconInformation);
 E_mail:='';
Boxserie.setfocus;
end;



procedure TFrmImpAlb1.BoxSerieClick(Sender: TObject);
begin
Dbserie.Visible :=not Boxserie.Checked;
end;

procedure TFrmImpAlb1.BtnEmailClick(Sender: TObject);
begin
ExecQuery(3);
end;


procedure TFrmImpAlb1.FormActivate(Sender: TObject);
begin
campo:='G_IMPA';
imp:=4;
    if Factura='G_ALB' then
    begin
    Taula:=Dmalbaran.AlbCab;
    campo:='CLI_IMPA';
    imp:=2;
    end
    else
    begin
     if (Factura='G_PED') then
     begin
     Taula:=Dmcompras.ALBMPED;
     campo:='G_IMPC';
     end
     else
     Taula:=Dmcompras.Albmc;
    end;

  Label4.caption:=Ms(197);
  Label2.caption:=Ms(288);
  EditDate1.text:=datetostr(date);
  EditDate2.text:=datetostr(date);

 AbreData( TDMalbaran,DMAlbaran); //no tocar
end;



procedure TFrmImpAlb1.FormCreate(Sender: TObject);
begin
Bases.Gserie.First;
DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;
end;


procedure TFrmImpAlb1.BtnPantallaClick(Sender: TObject);
begin
ExecQuery(2);
end;


procedure TFrmImpAlb1.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);    //NO TOCAR
end;


procedure TFrmImpAlb1.ReportPrinterDialog1BeforeOpenDataset(
  DataSet: TDataSet);
begin

If (DataSet is TQuery) then
begin
   if (Dataset.Name='ALBARAN')  or (Dataset.Name='PEDIDO') then
      With TQuery(DataSet) Do
      begin
       SQL.Delete(SQL.Count-1);
       SQL.Add('SELECT * from '+Taula.Tablename+' WHERE ALB_CLAVE="'+clave+'"');
       end;
end;

If (DataSet is TQuery) AND (Dataset.Name='EMPRESA') then
      With TQuery(DataSet) Do
      begin
       SQL.Delete(SQL.Count-1);
       SQL.Add('SELECT * from '+'"'+unitat+'\facwin\EMPRESA.db"'+' WHERE EM_COD="'+emp_act+'"'+' AND EM_ANY="'+any_act+'"');
       end;
end;



end.

