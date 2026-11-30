unit BorraDev;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, Mask, ExtCtrls, ComCtrls, Editdate,DBTables, DBCtrls,
   buscar1;

type
  TFrmBorraDev = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Label3: TLabel;
    Label11: TLabel;
    Edit2: TEditDate;
    Edit1: TEditDate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    Aceptar: TSpeedButton;
    Bevel1: TBevel;
    Edit5: TEdit;
    Edit3: TEdit;
    Label8: TLabel;
    Label7: TLabel;
    Label10: TLabel;
    DBSerie: TDBLookupComboBox;
    Label12: TLabel;
    Label2: TLabel;
    Label4: TLabel;
    BtnBuscar: Tbuscar1;
    Animate1: TAnimate;
    Label13: TLabel;
    procedure Button1Click(Sender: TObject);
    procedure AceptarClick(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure SalirClick(Sender: TObject);
    procedure Edit3KeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormActivate(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
    Taula: TTable;
  public
    { Public declarations }
    factura:string;
  end;

var
  FrmBorraDev: TFrmBorraDev;

implementation

uses DataBases,idiomas,Utils, DmAlbara, DmGeneral, Ucrear, Malbaran,
  General, DmCompra ;

{$R *.DFM}


procedure TFrmBorraDev.Button1Click(Sender: TObject);
begin
close;
end;


procedure TFrmBorraDev.AceptarClick(Sender: TObject);
var
calcul,cli_dto:real;
clave:string;
req,inccli:boolean;
begin
   if missatge(caption+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
   begin
   Animate1.active:=true;

       Bases.queryCli.sql.clear;
       Bases.QueryCli.sql.add('SELECT ALB_CLAVE FROM '+Taula.Tablename);
       Bases.QueryCli.sql.add('where (ALB_SERIE='''+Dbserie.Text+''')');
       Bases.QueryCli.sql.add(' AND (ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(Edit1.text))+'")');
       Bases.QueryCli.sql.add(' AND (ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(Edit2.text))+'")');

      	if (edit3.text<>'') and (edit5.text<>'') then
        begin
	Bases.QueryCli.sql.add(' AND (ALB_cli>='''+edit3.text+''')');
       	Bases.QueryCli.sql.add(' AND (ALB_cli<='''+edit5.text+''')');
        end;
                    Bases.QueryCli.Open;
    		while not Bases.QueryCli.Eof do
    	        begin
		Clave:= Bases.QueryCli.fieldbyname('ALB_CLAVE').AsString;

                     Dmalbaran.Albcab.Locate('ALB_CLAVE',Clave,[]);
          dGeneral.CLIENTES.Locate('cli_cod',Dmalbaran.Albcab.fieldbyname('ALB_CLI').AsString,[]);
                  cli_dto:= dGeneral.CLIENTES.FieldByName('CLI_DTO').asfloat;
                  req := dGeneral.CLIENTES.FieldByName('CLI_REQ').asBoolean;
                  inccli := dGeneral.CLIENTES.FieldByName('CLI_INC').asBoolean;

                    if Dmalbaran.Alblin.Locate('Lin_clave',Clave,[]) then
                    begin
                    Dmalbaran.MaxIvas.clear;
                   	while not (Dmalbaran.Alblin.Eof)
                          and (Dmalbaran.Alblin.FieldByName('LIN_CLAVE').asstring=Clave) do
            	        begin
                            Dmalbaran.Alblin.edit;
                            Dmalbaran.Alblin.FieldByName('LIN_DEV').asstring:='0';
                            Dmalbaran.Alblin.FieldByName('LIN_DEV1').asstring:='0';

                      calcul :=(Dmalbaran.Alblin.FieldByName('LIN_PRE').AsFloat)*(Dmalbaran.Alblin.FieldByName('LIN_CAN').Asfloat);
                      calcul := calcul - (calcul * (Dmalbaran.Alblin.FieldByName('LIN_DTO').AsFloat)/100);
                         Dmalbaran.Alblin.FieldByName('LIN_IMP').AsString:= FormatNum(7,Floattostr(calcul),totDec,12);

                            Dmalbaran.Alblin.Post;
                        Dmalbaran.calcularTotal(Dmalbaran.Alblin);
                        Dmalbaran.Alblin.next;
                        end;
                              //Recalcula
                    Dmalbaran.GrabarCabecera(cli_dto,Dmalbaran.Albcab,IncCli,Req);
                    end;
                	Bases.QueryCli.Next;
                end;

       Animate1.Active:=false;
       Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconexclamation);
   end;
end;



procedure TFrmBorraDev.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmBorraDev.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmBorraDev.SalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmBorraDev.Edit3KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmBorraDev.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DmAlbaran);
end;


procedure TFrmBorraDev.FormActivate(Sender: TObject);
begin
AbreData( TDMalbaran,DMAlbaran);

 Bases.Gserie.First;
 DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;

  Label13.Caption := Ms(100);
  Label3.Caption := Ms(225);
  Edit1.text:=datetostr(date);
  Edit2.text:=datetostr(date);
  Label10.Caption := Ms(125);
caption:=ms(591)+' '+Ms(184);

        BtnBuscar.Camps.Clear;
    	BtnBuscar.Datasource:=dGeneral.DataCli;
        BtnBuscar.Camps.Add('+0 '+Ms(125));
        BtnBuscar.Camps.Add('+1 '+Ms(36));
        BtnBuscar.Camps.Add('+2 '+Ms(2));

Taula:= Dmalbaran.AlbCab;
BtnBuscar.Field := (BtnBuscar.DataSource.DataSet as TTable).Fields[1];
aceptar.hint:= caption;
Dbserie.setfocus;
end;



procedure TFrmBorraDev.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;

end.
