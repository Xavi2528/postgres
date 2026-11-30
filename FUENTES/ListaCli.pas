unit ListaCli;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils,Printers,QuickRPT, DBGrids, buscar1;

type
  TFrmListaCli = class(TForm)
    Panel2: TPanel;
    Label10: TLabel;
    CheckPor: TRadioGroup;
    Al: TLabel;
    Edit1: TEdit;
    Edit5: TEdit;
    checkdato: TRadioGroup;
    Label7: TLabel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPantalla: TSpeedButton;
    BtnBuscar: Tbuscar1;
    ListBox1: TListBox;
    ComboGFact: TDBLookupComboBox;
    Label2: TLabel;
    ComboGpag: TDBLookupComboBox;
    Label8: TLabel;
    ComboRepre: TDBLookupComboBox;
    Label1: TLabel;
    ComboGRuta: TDBLookupComboBox;
    Label3: TLabel;
    Panel1: TPanel;
    condi: TRadioGroup;
    ListBox2: TListBox;
    ListBox3: TListBox;
    CheckInc: TCheckBox;
    Label4: TLabel;
    DBGCliVen: TDBLookupComboBox;
    Panel8: TPanel;
    Calta: TCheckBox;
    CBaja: TCheckBox;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure btnPantallaClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnBuscarClick(Sender: TObject);
    procedure ComboGFactKeyPress(Sender: TObject; var Key: Char);

  private
    { Private declarations }
    Taula: TTable;
 	procedure ExecQuery(printar:bool);
  public
    { Public declarations }
 end;

var
     FrmListaCli: TFrmListaCli;

implementation

{$R *.DFM}
uses DataBases, Idiomas, RepCli1, Repcli3, RepCliTel, DmGeneral;


procedure TFrmListaCli.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
      if (key = #27) then
      close;
end;


procedure TFrmListaCli.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ord(key)=113) then
BtnBuscarClick(Sender);
end;


      
procedure TFrmListaCli.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmListaCli.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmListaCli.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;

procedure TFrmListaCli.btnPantallaClick(Sender: TObject);
begin
ExecQuery(False);
end;



procedure TFRmListaCli.ExecQuery(printar:bool);
var
aQRepCliTel:TQRepCliTel;
aQRepCliGeneral:TQRepCliGeneral;
aQRepCliDatos:TQRepCliDatos;
begin
aQRepCliGeneral:=nil;
aQRepCliDatos:=nil;
aQRepCliTel:=nil;

     Bases.queryCli.sql.clear;
     Bases.QueryCli.sql.add('SELECT * FROM Clients');

            if (condi.itemindex>0) then        //Condicions
            begin
            Bases.QueryCli.sql.add(', '+ListBox3.Items[condi.itemindex]);
            Bases.QueryCli.sql.add('WHERE '+ListBox2.Items[condi.itemindex]+'=g_cod');
            end
            else                              // Condición Ninguna
            Bases.QueryCli.sql.add('WHERE CLI_COD=CLI_COD');


   	case CheckDato.itemindex of                   {  Listado General }
           0: begin
           aQRepcliGeneral:=TQRepcliGeneral.Create(nil);
           aQRepcliGeneral.PrinterSettings.PrinterIndex:=ImpLis;

           with aQRepCliGeneral do
           begin
                Qrlabel4.caption:=Ms(38);
	        Qrlabel1.caption:=Ms(170);
	        Qrlabel9.caption:=Ms(36)+'/'+Ms(2);
	        Qrlabel13.caption:=Ms(37)+'/'+Ms(145);
	        Qrlabel5.caption:=nom_act;
           end;
           end;

          1: begin            { Listado Datos }
             aQRepCliDatos:=TQRepCliDatos.Create(nil);
                with aQRepCliDatos do
                begin
                PrinterSettings.PrinterIndex:=ImpLis;
                Qrlabel3.caption:=Ms(43);
	            if CheckPor.itemindex=2 then
                    begin
		      Qrlabel9.caption:=Ms(2);
		      QRDBText3.DataField:='cli_nom';
                    end
                    else
		    Qrlabel9.caption:=Ms(36);
                    Qrlabel1.caption:=Ms(170);
                    Qrlabel4.caption:=Ms(49);
		    Qrlabel10.caption:=Ms(417);
                    Qrlabeldes.caption:=Ms(169);
		    Qrlabel6.caption:=nom_act;
                end;
             end;

           2: begin             //Telefons
           aQRepCliTel:=TQRepcliTel.Create(nil);
           aQRepCliTel.PrinterSettings.PrinterIndex:=ImpLis;
                   with aQRepCliTel do
                   begin
                   Qrlabel6.caption:=Ms(2);
                   Qrlabel7.caption:=Ms(145);
                   Qrlabel1.caption:=Ms(170);
                   Qrlabel9.caption:=Ms(36);
	           Qrlabel5.caption:=nom_act;
                   end;
             end;

    end;

    if( edit1.text<>'') and (edit5.text<>'') then
    begin
    Bases.QueryCli.sql.add('AND (cli_cod>='''+edit1.text+''')');
    Bases.QueryCli.sql.add('AND (cli_cod<='''+edit5.text+''')');
    end;

    if ComboGFact.text<>'' then
    Bases.QueryCli.sql.add('AND (cli_gru='''+inttostr(ComboGFact.keyvalue)+''')');
    if ComboGPag.text<>'' then
    Bases.QueryCli.sql.add('AND (cli_for='''+inttostr(ComboGPag.keyvalue)+''')');
    if ComboGRuta.text<>'' then
    Bases.QueryCli.sql.add('AND (cli_rut='''+inttostr(ComboGRuta.keyvalue)+''')');
    if ComboRepre.text<>'' then
    Bases.QueryCli.sql.add('AND (cli_rep='''+inttostr(ComboRepre.keyvalue)+''')');

    if (DBGCliVen.text<>'') then
    Bases.QueryCli.sql.add('AND (CLI_VEN= "' +inttostr(DBGCliVen.KeyValue) +'")' );

    if not (Cbaja.Checked) and (Calta.Checked) then   //baja
    Bases.Querycli.sql.add('AND CLI_BAJ IS NULL')
    else
    if (Cbaja.Checked) and not (Calta.Checked) then
    Bases.Querycli.sql.add('AND not CLI_BAJ IS NULL');


    if (Condi.ItemIndex>0) then
    begin
  	Bases.QueryCli.sql.add('ORDER BY '+ListBox2.Items[Condi.itemindex]);
  	Bases.QueryCli.sql.add(','+ListBox1.Items[checkpor.itemindex]);
	end
    else
  	Bases.QueryCli.sql.add('ORDER BY '+ListBox1.Items[checkpor.itemindex]);
    Bases.QueryCli.open;

    case CheckDato.itemindex of
    		0: begin
                   if (CheckInc.Checked=True) and (Condi.ItemIndex>0) then
                   begin
                   aQRepcliGeneral.Qrgroup1.Expression:=ListBox2.Items[condi.itemindex];
                   aQRepcliGeneral.Qrgroup1.ForceNewPAge:=True;
                   end
                   else
                   aQRepcliGeneral.qrExpr1.Expression:='';

        	     if printar then
                     begin
                     aQRepcliGeneral.Print;
                     aQRepcliGeneral.free;
                     end
                     else
                       begin
                       aQRepCliGeneral.Preview; //per Pantalla
                       aQRepCliGeneral.free;
                       application.ProcessMessages;
            	       end;
                   end;

    		  1: begin
                   if (CheckInc.Checked=True) and (Condi.ItemIndex>0) then
                   begin
                   aQRepCliDatos.Qrgroup1.Expression:=ListBox2.Items[condi.itemindex];
                   aQRepCliDatos.Qrgroup1.ForceNewPAge:=True;
                   end
                   else
                   aQRepCliDatos.qrExpr1.Expression:='';
        	     if printar then
                     begin
		        aQRepCliDatos.Print;
		        aQRepCliDatos.free;
                     end
                     else
                       begin
	                   aQRepCliDatos.Preview; //per Pantalla
		  	   aQRepCliDatos.free;
        	           application.ProcessMessages;
            	       end;
                end;

    		2: begin        //Telefonos
                   if (CheckInc.Checked=True) and (Condi.ItemIndex>0) then
                   begin
                   aQRepCliTel.Qrgroup1.Expression:=ListBox2.Items[condi.itemindex];
                   aQRepCliTel.Qrgroup1.ForceNewPAge:=True;
                   end
                   else
                   aQRepCliTel.qrExpr1.Expression:='';

        	     if printar then
                     begin
                     aQRepCliTel.Print;
                     aQRepCliTel.free;
                     end
                     else
                       begin
                       aQRepCliTel.Preview; //per Pantalla
                       aQRepCliTel.free;
                       application.ProcessMessages;
            	       end;
                   end;
        end;
end;


procedure TFrmListaCli.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

label3.Caption:=ms(154)+'Ruta';
label2.caption:=Ms(66);
label8.caption:=Ms(223);
label1.caption:=Ms(335);
label4.caption:=Ms(212);

	Taula :=dGeneral.Clientes;
    checkInc.caption:=Ms(137);

 	BtnBuscar.Datasource:=dGeneral.Datacli;
	BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := Taula.Fields[1];
      Label7.Caption := Ms(125);
    caption:=Ms(170);
      condi.caption:=Ms(352);
      condi.items.Add(Ms(111));
      condi.items.Add('G.'+Ms(59));
      condi.items.Add(Ms(43));
      condi.items.Add('Ruta');
      condi.items.Add(Ms(335));
      condi.itemindex:=0;

      checkPor.items.Add(Ms(135));
      checkPor.items.Add(Ms(36));
      checkPor.items.Add(Ms(2));
      checkPor.itemindex:=0;

      checkDato.items.Add('General');
      checkDato.items.Add(Ms(169));
      checkDato.items.Add(Ms(42));
      checkDato.itemindex:=0;
end;


procedure TFrmListaCli.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
action:=cafree;
end;


procedure TFrmListaCli.BtnBuscarClick(Sender: TObject);
begin
Btnbuscar.SearchBtnClick(Self);
end;

procedure TFrmListaCli.ComboGFactKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;


end.
