unit Grepres;

interface

uses  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, DBTables, DB, DBEditConta, Dbnum,
  Mask, DBCtrls, buscar1, utils,Printers;

  type
  TFrmGRepres = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Label3: TLabel;
    Panel3: TPanel;
    btnTools: TSpeedButton;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    btnSalir: TSpeedButton;
    BtnCancel: TSpeedButton;
    Edit1: TEdit;
    DBEdit2: TDBEdit;
    DBEdit3: TDBEdit;
    DBEdit1: TDBEdit;
    Taula: TTable;
    DataTaula: TDataSource;
    Label4: TLabel;
    DBEdit4: TDBEdit;
    Label2: TLabel;
    Label5: TLabel;
    DBEdit5: TDBEdit;
    Label6: TLabel;
    DBEdit6: TDBEdit;
    Label7: TLabel;
    Label8: TLabel;
    Label9: TLabel;
    DBEdit8: TDBEdit;
    DBEdit9: TDBEdit;
    Label10: TLabel;
    DBEdit10: TDBEdit;
    DBEdit12: TDBEdit;
    Label16: TLabel;
    Label11: TLabel;
    DBNum1: TDBNum;
    DBEdit11: TDBEdit;
    Label12: TLabel;
    DBEdit7: TDBEdit;
    btnBuscar: Tbuscar1;
    DBEditConta1: TDBEditConta;
    btnBuscar1: Tbuscar1;
    Label19: TLabel;
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit1Enter(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure btnToolsClick(Sender: TObject);
    procedure Edit7Exit(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnBuscarClick(Sender: TObject);
    procedure btnBuscar1Click(Sender: TObject);
    procedure TaulaAfterPost(DataSet: TDataSet);
  private
    { Private declarations }
    Camp:string;
    lock,Inter:Boolean;
    Ctrl,buscar: Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmGRepres: TFrmGRepres;

implementation

{$R *.DFM}
uses idiomas,DataBases,DmGeneral,RepCli1,RepGrup, DmContab,Ucrear, ListPago;


procedure TFrmGRepres.control(Sender: TObject);
begin
if Ctrl then
Exit;
   Ctrl:=true;
   lock:=false;
   buscar:=false;
   btnBuscar.enabled:=False;
  Taula.refresh;
   if trim(edit1.text)<>'' then
   buscar:= Taula.locate(camp,edit1.text,[]);
      if buscar then
       begin
	       try
	       Taula.edit;
	       except
	          begin
	          Missatge(Ms(0)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
	          lock:=True;
	          end;
	       end;
       end
       else
       Taula.append;
end;



procedure TFrmGRepres.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmGRepres.Grabar;
var
num:string;
button:integer;
Taula1: TTable;
begin
   button:=0;
   Taula1:=nil;
	if (Ctrl=true) and not(lock) and (trim(Dbedit3.Text)<>'') then
	begin
           if Inter then
   	   button:=6
           else
	   button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconexclamation);
   	end;

   	 if Button = 6 then
   	 begin
	    case Taula.Tag of
     	        0: Taula1:=dGeneral.Repres;
                2: Taula1:=dGeneral.Banco;
	        3: Taula1:=dGeneral.reparte;
      	    end;

	        if not buscar then
	        begin
		Taula1.Refresh;
                    if Edit1.text='' then
                    begin
                    Bases.QueryCli.Close;
                    Bases.queryCli.sql.clear;
                    Bases.QueryCli.sql.add('SELECT * FROM '+Taula1.TableName+' ORDER BY G_COD desc');
                    Bases.QueryCli.Open;
                     num:=inttostr(Bases.QueryCli.FieldByName(camp).asinteger+1);
	                Edit1.text:=num;
                    end
                    else
                    begin
       	                if Taula1.locate(camp,edit1.text,[]) then
    	                begin
	                Button:=0;
                	Missatge('Clave Primaria Existente',Ms(105),Application, mb_ok+mb_iconstop);
                    	end;
                    end;
                end;

                if button=6 then
                begin
                Taula.fieldbyname(camp).asstring:=edit1.text;
                     if (DbeditConta1.Text='') or (length(trim(DbeditConta1.Text))<9)
                         or (length(DbeditConta1.Text)<9) then
                     begin
                     if Taula.Tag=2 then
                     DbeditConta1.Text:=DbeditConta1.NumeroConta('572+'+Edit1.text);
                     end;
		Taula.post;
                end;
	 end;

	 if button<>6 then
    	 Taula.Cancel;
Ctrl:=false;
Edit1.text:='';
btnBuscar.enabled:=True;
Edit1.setfocus;
end;



procedure TFrmGRepres.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmGRepres.BtnAnularClick(Sender: TObject);
begin
  if (TRIM(Edit1.text)<>'') and (Ctrl) and (not lock) and (Taula.recordCount>0) then
  begin
	 if missatge(Ms(0)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
         Taula.Delete;
         Ctrl:=False;
         Edit1.text:='';
         btnBuscar.enabled:=True;
         Edit1.setfocus;
         end;
   end;
end;


procedure TFrmGRepres.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmGRepres.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
Taula.close;
Action:=CaFree;
end;



procedure TFrmGRepres.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 dbedit3.setfocus
 else
 begin
 Inter:=False;
 Taula.append;
 end;
end;


procedure TFrmGRepres.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

Ctrl:=false;
Label1.Caption := Ms(0);
Label3.Caption := Ms(2);
Label4.Caption := Ms(145);
caption:=Ms(335);
Label12.caption:=Ms(145);
Label4.caption:=Ms(37);
Label2.caption:=Ms(38);
Label8.Caption:=Ms(39);
Label5.caption:=Ms(40);
Label9.caption:=Ms(42);
Label11.caption:=Ms(336);
Label6.caption:=Ms(41);
  BtnTools.Hint := Ms(282)+' Alt-L';
  edit1.text:='';
  camp:='G_COD';
    Taula.open;
   BtnBuscar.Datasource:= DataTaula;
   BtnBuscar.Camps.Add('+0 '+Ms(0));
   BtnBuscar.Camps.Add('+1 '+Ms(2));
      if (Taula.Tag=2) then              //banc
      begin
      BtnBuscar.Camps.Add('+25 '+'Nº '+Ms(54));
      BtnBuscar.Camps.Add('+14 '+Ms(380));
      end;
   BtnBuscar.Field := Taula.Fields[1];

   BtnBuscar1.Datasource:= DGeneral.Datacuenta;
   BtnBuscar1.Camps.Add('+0 '+Ms(380));
   BtnBuscar1.Camps.Add('+1 '+Ms(36));
   BtnBuscar1.Camps.Add('+2 '+Ms(2));
   BtnBuscar1.Field := DGeneral.cuenta.Fields[1];
end;


procedure TFrmGRepres.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmGRepres.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;



procedure TFrmGRepres.btnToolsClick(Sender: TObject);
var
button:integer;
camp1:string;
aQRepCliGeneral:TQRepCliGeneral;
begin
  FrmListPAgo:=TFrmListPago.create(self);
  FrmListPAgo.caption:=caption;
  FrmListPAgo.tipo:=2;
       	   with FrmListPAgo do
	   try
           checkBox2.visible:=false;
	   showmodal;
	   finally
           button:=opcion;
           camp1:=Taula.fields[Radio1.ItemIndex].fieldname;
	   free;
	   end;
if button=3 then
Exit;
   Bases.Querycli.close;
   Bases.QueryCli.sql.clear;
   Bases.queryCli.sql.add('select G_COD As cli_cod,G_DES as cli_raz,G_PER as CLI_PER,G_PRO as CLI_PRO,g_nom as cli_nom,g_dom as cli_dom, G_dni As cli_dni,g_te1 as cli_te1,G_CPO as cli_cpo,g_pob as cli_pob FROM '+ Taula.tablename+' order by '+camp1);
   Bases.Querycli.Open;
           aQRepcliGeneral:=TQRepcliGeneral.Create(nil);
           aQRepcliGeneral.PrinterSettings.PrinterIndex:=ImpLis;
           aQRepcliGeneral.Qrlabel1.caption:=Ms(282)+caption;

        	with aQRepCliGeneral do
	        begin
                ReportTitle:=caption;
                QrExpr1.Expression:='';
                Qrlabel4.caption:=Ms(38);
	        Qrlabel8.caption:=Ms(79);
	        Qrlabel9.caption:=Ms(36);
	        Qrlabel13.caption:=Ms(37);
	        Qrlabel5.caption:=nom_act;
	           if button=1 then
                   begin
     		   Print;
     		   free;
                   end
       	           else
                   begin
                   Preview; //per Pantalla
	     	   free;
	           application.ProcessMessages;
                   end;
               end;
end;


procedure TFrmGRepres.Edit7Exit(Sender: TObject);
begin
Grabar;
end;


procedure TFrmGRepres.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 begin
 	if (btnBuscar.enabled=True) then
	 btnBuscarClick(Sender)
        else
        begin
	 if (btnBuscar1.enabled=True) then
	 btnBuscar1Click(Sender);
        end;
 end;
end;


procedure TFrmGRepres.btnBuscarClick(Sender: TObject);
begin
Taula.refresh;
Taula.append;
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmGRepres.btnBuscar1Click(Sender: TObject);
begin
dgeneral.cuenta.refresh;
btnbuscar1.SearchBtnClick(Self);
end;


procedure TFrmGRepres.TaulaAfterPost(DataSet: TDataSet);
begin
if (Taula.Tag=2) and (Taula.fieldbyname('CLI_REB').asBoolean) then
Dgeneral.GrabarConta(Taula,taula.fieldbyname('CLI_CON').asString);
end;


end.
