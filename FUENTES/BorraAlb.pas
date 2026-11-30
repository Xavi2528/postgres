unit BorraAlb;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, Mask, ExtCtrls, ComCtrls, Editdate,DBTables, DBCtrls,
   buscar1;

type
  TFrmBorraAlb = class(TForm)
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
    Edit4: TEdit;
    Edit6: TEdit;
    Label5: TLabel;
    Label6: TLabel;
    Label9: TLabel;
    DBSerie: TDBLookupComboBox;
    Label12: TLabel;
    Label2: TLabel;
    Label4: TLabel;
    BtnBuscar: Tbuscar1;
    Label13: TLabel;
    procedure Button1Click(Sender: TObject);
    procedure AceptarClick(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure SalirClick(Sender: TObject);
    procedure Edit1Error(Sender: TObject);
    procedure Edit3KeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormActivate(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
    Taula,Taula1: TTable;
  public
    { Public declarations }
    factura:string;
  end;

var
  FrmBorraAlb: TFrmBorraAlb;

implementation

uses DataBases,idiomas,Utils, DmAlbara, DmGeneral, Ucrear, Malbaran,
  General, DmCompra ;

{$R *.DFM}


procedure TFrmBorraAlb.Button1Click(Sender: TObject);
begin
close;
end;


procedure TFrmBorraAlb.AceptarClick(Sender: TObject);
var
clave,mensa:string;
Preg:Integer;
borrar:boolean;
begin
  if (edit4.text<>'') and (edit6.text<>'') then    {Por Número}
  mensa:= 'SERIE '+dbserie.Text+' '+label5.caption+' '+Ms(172)+' '+edit4.text+' Al '+edit6.text
  else
  mensa:='SERIE '+dbserie.Text+' '+Ms(172)+' '+edit1.text+' Al '+edit2.text;

   if missatge(caption+' '+mensa+' ?',caption,application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
   begin
      try
   Screen.Cursor := crHourGlass;
       Preg:=0;
       Bases.queryCli.sql.clear;
       Bases.QueryCli.sql.add('SELECT ALB_CLAVE FROM '+Taula.Tablename);
       Bases.QueryCli.sql.add('WHERE ALB_CLAVE=""');
       Bases.QueryCli.sql.add('OR ALB_CLAVE<>""');
       Bases.QueryCli.sql.add(' AND (ALB_SERIE='''+Dbserie.Text+''')');

      	if (edit4.text<>'') and (edit6.text<>'') then
        begin   {Por Número}
	Bases.QueryCli.sql.add(' AND (ALB_NUM>='''+edit4.text+''')');
        Bases.QueryCli.sql.add(' AND (ALB_NUM<='''+edit6.text+''')')
        end
        else    {Por Fecha}
	   begin
	   Bases.QueryCli.sql.add(' AND (ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(Edit1.text))+'")');
	   Bases.QueryCli.sql.add(' AND (ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(Edit2.text))+'")');
           end;

      	if (edit3.text<>'') and (edit5.text<>'') then
        begin
	Bases.QueryCli.sql.add(' AND (ALB_cli>='''+edit3.text+''')');
       	Bases.QueryCli.sql.add(' AND (ALB_cli<='''+edit5.text+''')');
        end;
      	       Bases.QueryCli.Open;
    	    if Bases.QueryCli.recordCount>0 then
	    begin
		while not Bases.QueryCli.Eof do
    	        begin
		Clave:= Bases.QueryCli.fieldbyname('ALB_CLAVE').AsString;
                borrar:=False;
	        Taula.locate('Alb_clave',Clave,[]);

                 if (factura='G_FAC') then
                 begin
                    if not (ComprovaPAgo(Taula1,Clave))
                       and (Taula.fieldbyname('ALB_CONT').asstring='') then
                 borrar:=True;
                 end
                 else                            {albaranes}
                 begin
                 borrar:=True;
                    if (Taula.fieldbyname('ALB_FACT').asstring<>'') then
                    begin
               	        if preg=0 then     {Pregunta}
		        preg:= missatge(Ms(364),Ms(105),application,mb_yesno +mb_iconhand+mb_defbutton2);
	                   if preg<>6 then
        	           borrar:=False;
	            end;
                 end;
		       if borrar then
    	    	       Taula.delete;
            	Bases.QueryCli.Next;
                end;
            end
            else
  	    Missatge(Ms(229),Ms(105), Application, mb_ok+mb_iconHand);
         except
       end;
        Screen.Cursor := crDefault;
       Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconexclamation);
   end;
end;



procedure TFrmBorraAlb.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmBorraAlb.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmBorraAlb.SalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmBorraAlb.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ MB_ICONHAND);
end;

procedure TFrmBorraAlb.Edit3KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmBorraAlb.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
if factura='G_ALBC' then
CierraData(DmCompras)
else
CierraData(DmAlbaran);
end;


procedure TFrmBorraAlb.FormActivate(Sender: TObject);
begin
 BtnBuscar.Camps.Clear;
   if usu_ser<>'' then
   Bases.Gserie.locate('g_cod',usu_ser,[])
   else
   Bases.Gserie.First;
 DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;

  Label13.Caption := Ms(190);
  Label3.Caption := Ms(225);

  Edit1.text:=datetostr(date);
  Edit2.text:=datetostr(date);
  label5.caption:=Ms(154)+Ms(288);

   if factura='G_ALBC' then
   begin
	AbreData( TDMcompras,DMCompras);
    Taula:= DmCompras.albmc;
    caption:=Ms(177)+Ms(362);
    Label10.Caption := Ms(284);
	BtnBuscar.Datasource:=dGeneral.DataProv;
	BtnBuscar.Camps.Add('+0 '+Ms(0));
	BtnBuscar.Camps.Add('+1 '+Ms(36));
   end
     else
     begin
     Label10.Caption := Ms(125);
    	AbreData( TDMalbaran,DMAlbaran);
        caption:=Ms(234);
    	BtnBuscar.Datasource:=dGeneral.DataCli;
        BtnBuscar.Camps.Add('+0 '+Ms(125));
        BtnBuscar.Camps.Add('+1 '+Ms(36));
        BtnBuscar.Camps.Add('+2 '+Ms(2));
		   if factura='G_ALB' then
		   Taula:= Dmalbaran.AlbCab
		   else
		   begin
		   Taula:= Dmalbaran.Faccabc;
		   Taula1:= Dmalbaran.Facrec;
		   caption:=Ms(243);
		   end;
     end;
BtnBuscar.Field := (BtnBuscar.DataSource.DataSet as TTable).Fields[1];
aceptar.hint:= caption;
Dbserie.setfocus;
end;


procedure TFrmBorraAlb.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;

end.
