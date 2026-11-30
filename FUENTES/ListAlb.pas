unit ListAlb;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, Editdate, buscar1,Variants,Printers;

type
  TFrmListAlb = class(TForm)
    Panel2: TPanel;
    Label10: TLabel;
    Edit2: TEdit;
    Edit3: TEdit;
    Label4: TLabel;
    Label5: TLabel;
    Label6: TLabel;
    checkdato: TRadioGroup;
    Label3: TLabel;
    Label7: TLabel;
    Label12: TLabel;
    Label13: TLabel;
    Animate1: TAnimate;
    Edit1: TEditDate;
    Edit4: TEditDate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnPant: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnImp: TSpeedButton;
    BtnTecla: TSpeedButton;
    FieldsList: TListBox;
    Bevel1: TBevel;
    Alta: TDBEdit;
    Panel1: TPanel;
    CheckBox1: TCheckBox;
    Radio1: TRadioGroup;
    tarifas: TRadioGroup;
    DBEdit1: TDBEdit;
    Panel4: TPanel;
    Label20: TLabel;
    BoxSerie: TCheckBox;
    DBSerie: TDBLookupComboBox;
    Edit5: TEdit;
    Edit6: TEdit;
    Label8: TLabel;
    Label9: TLabel;
    Label1: TLabel;
    Radiofecf: TRadioGroup;
    Panel5: TPanel;
    Edit7: TEdit;
    Edit8: TEdit;
    Label11: TLabel;
    Label14: TLabel;
    Label15: TLabel;
    BtnBuscar1: Tbuscar1;
    Label2: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1Exit(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure edit4Exit(Sender: TObject);
    procedure btnPantClick(Sender: TObject);
    procedure Edit1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnTeclaClick(Sender: TObject);
    procedure BoxSerieClick(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
    procedure checkdatoClick(Sender: TObject);
    procedure Radio1Click(Sender: TObject);

  private
    { Private declarations }
    hay_fra:boolean;
    Taula,Taula3:Ttable;
	procedure ExecQuery(printar:bool);
  public
    { Public declarations }
 end;

var
     FrmListAlb: TFrmListAlb;

implementation

{$R *.DFM}
uses Idiomas, RepListAlb,Ucrear, DmGeneral, DmAlbara, DataBases, General,
  DmCompra;


procedure TFrmListAlb.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmListAlb.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    if (ord(key)=116) and (uppercase(Dbedit1.DataField)='CLI_COD') then {Vendes}
    begin
        if (hay_fra) then
    	tarifas.visible:=not(tarifas.visible)   {1/2/tot}
       	else
        Label2.Visible :=not(Label2.visible);   {%client}
    end;


       if (ord(key)=113) then
       begin
          if (Edit7.Focused) or (Edit8.Focused) then
          btnbuscar1.SearchBtnClick(Self)
          else
          btnbuscar.SearchBtnClick(Self);
       end;

	if (Ord(key) = 40) then
	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38)  then
	perform(wm_nextdlgctl,1,0);
end;


procedure TFrmListAlb.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmListAlb.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmListAlb.Edit1Exit(Sender: TObject);
begin
 label12.caption:=Ms(24+DayofWeek(strTodate(edit1.text)));
end;


procedure TFrmListAlb.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmListAlb.edit4Exit(Sender: TObject);
begin
 label13.caption:=Ms(24+DayofWeek(strTodate(edit4.text)));
end;


procedure TFRmListAlb.ExecQuery(printar:bool);
var
 Control,i:Integer;
 aQRepListAlb: TQRepListAlb;
CampFec,Camp:String;
begin
Camp:=Taula3.fields[0].Fieldname;
campFec:='ALB_FEC';
Control:=0;
 if (Uppercase(Taula.Tablename)='FACMC.DB') and (RadioFecf.itemindex=1) then
 campFec:='ALB_FECF';

    Animate1.active:=true;

    Bases.queryCli.sql.clear;

    if (checkdato.itemindex>1) and (Radio1.itemindex=1) then  	{Total Suma}
    begin
   	   if (uppercase(Dbedit1.DataField)<>'CLI_COD') then  {Alb/fra.Compra}
	   Bases.QueryCli.sql.add('SELECT alb_cli,g_des as cli_raz,SUM(ALB_PTS) as ALB_PTS')
	   else
	   Bases.QueryCli.sql.add('SELECT alb_cli,cli_raz,SUM(ALB_PTS) as ALB_PTS,SUM(ALB_PTS2) as ALB_PTS2');
    end
    else
        begin
   	   if (uppercase(Dbedit1.DataField)<>'CLI_COD') then  {Alb/fra.Compra}
	   Bases.QueryCli.sql.add('SELECT alb_fec,ALB_FACT,ALB_FECF,alb_num,alb_serie,alb_clave,alb_cli,ALB_VEH,g_des as cli_raz,alb_dto,alb_pts,alb_blan,alb_st,ALB_CONT,ALB_MON')
	   else
	   Bases.QueryCli.sql.add('SELECT alb_fec,ALB_FACT,alb_cont,alb_num,alb_serie,alb_clave,alb_cli,cli_raz,alb_via,ALB_ST,alb_dto,alb_pts,alb_pts2,alb_blan');
        end;

    Bases.QueryCli.sql.add('FROM '+Taula.Tablename+','+Taula3.Tablename);
    Bases.QueryCli.sql.add('WHERE (alb_cli='+Camp+')');

    if not (BoxSerie.Checked) and (Dbserie.KeyValue<>null) then
    Bases.QueryCli.sql.add('AND (ALB_SERIE='''+Dbserie.keyvalue+''')');

      if (hay_fra) and (tarifas.itemindex=1)  then
      Bases.QueryCli.sql.add('AND (ALB_PTS2>0)');

   if (Edit5.Text<>'') and  (Edit6.text<>'') then
   begin   		   {Per Document}
   Bases.QueryCli.sql.add('AND ( ALB_NUM >= '''+edit5.text+''')');
   Bases.QueryCli.sql.add('AND ( ALB_NUM <=  '''+edit6.text+''')');
   end
   else
   begin	   { Per Data }
      Bases.QueryCli.sql.add('AND ('+Campfec+'>= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit1.text))+'")');
      Bases.QueryCli.sql.add('AND ('+CampFec+'<= "'+FormatDateTime('mm/dd/yyyy',strtodate(edit4.text))+'")');
   end;

    if (edit2.text<>'') or (edit3.text<>'') then   //ENTRE CLIENTS
    begin
    Bases.QueryCli.sql.add('AND ('+Camp+'>= '''+edit2.text+''')');
    Bases.QueryCli.sql.add('AND ('+Camp+'<= '''+edit3.text+''')');
    end
    else
    begin
         for I:=0 to FieldsList.Items.Count-1 do
    	 begin
           if FieldsList.Selected [I] then
    	    begin
              if control = 1 then
	      Bases.QueryCli.sql.add(','+copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1))
    	      else
              begin
	      Bases.QueryCli.sql.add('AND ('+camp+' in(' +copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1) );
      	      control:=1;
              end;
         end;
    	 end;
	  if FieldsList.Selcount<>0 then
    	  Bases.QueryCli.sql.add('))');
     end;

      if (Edit7.Text<>'') and (Edit8.text<>'') then   {Alb. Compra per botiga }
      begin
      Bases.QueryCli.sql.add('AND ( ALB_MON >= '''+edit7.text+''')');
      Bases.QueryCli.sql.add('AND ( ALB_MON <=  '''+edit8.text+''')');
      end;

    if (checkdato.itemindex>1) and (Radio1.itemindex=1) then
    begin	{Total lo suma}
    Bases.QueryCli.sql.add('GROUP BY alb_cli,cli_raz');
	case CheckDato.itemindex of
        2: Bases.QueryCli.SQL.Add('Order by alb_cli');
        3: Bases.QueryCli.SQL.Add('Order by cli_raz');
        end;
    end
    else
    begin	    { Ordenat per  }
	case CheckDato.itemindex of
    	0: Bases.QueryCli.SQL.Add('Order by '+CampFec+',ALB_SERIE,ALB_NUM');
    	1: Bases.QueryCli.SQL.Add('Order by ALB_SERIE,ALB_NUM');
        2: Bases.QueryCli.SQL.Add('Order by alb_cli,'+Campfec+',ALB_NUM');
        3: Bases.QueryCli.SQL.Add('Order by cli_raz,'+Campfec+',ALB_NUM');
	end;
    end;
    Bases.QueryCli.open;
    animate1.active:=false;

    if Bases.QueryCli.eof then // no hay datos
    begin
    Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
    animate1.active:=false;
    end
    else
	begin
   	aQRepListAlb:=TQRepListAlb.Create(nil);
        aQRepListAlb.PrinterSettings.PrinterIndex:=ImpLis;
        aQRepListAlb.QrdbText1.Datafield:=CampFec;
   	aQRepListAlb.Qrexpr6.Expression:='';
	aQRepListAlb.Qrexpr7.Expression:='';
	aQRepListAlb.Qrexpr4.Expression:='';
	aQRepListalb.QRLabel5.Caption:=nom_act;
	aQRepListAlb.qrlabeldes.caption:=Ms(172)+edit1.text+' a '+edit4.text;
	aQRepListAlb.ReportTitle:=caption;
	    case CheckDato.itemindex of
  	  	0:  aQRepListAlb.qrlabelord.caption:=Ms(154)+Ms(197);
        	1:  aQRepListAlb.qrlabelord.caption:=Ms(154)+Ms(239);
	        2:  aQRepListAlb.qrlabelord.caption:=Ms(154)+Ms(0);
        	3:  aQRepListAlb.qrlabelord.caption:=Ms(154)+Ms(136);
    	    end;
    if tarifas.itemindex<>0 then
    aQRepListAlb.qrlabelOrd.caption:= aQRepListAlb.qrlabelOrd.caption+' - '+inttostr(tarifas.itemIndex+1);
    aQRepListAlb.qrlabel1.caption:=caption;

    if not (hay_fra) and (uppercase(Dbedit1.DataField)='CLI_COD') then
    aQRepListAlb.qrlabel9.caption:=Ms(198)
    else
    aQRepListAlb.qrlabel9.caption:=Ms(150);

   	    If RadioFecf.itemindex=1 then
  	    aQRepListAlb.qrlabel8.caption:=Ms(197)+' Fra.'
            else
  	    aQRepListAlb.qrlabel8.caption:=Ms(197);
	    aQRepListAlb.qrlabel10.caption:=Ms(79);
	    aQRepListAlb.qrlabel13.caption:=Ms(36);
	    aQRepListAlb.qrlabel12.caption:=Ms(49);
	    aQRepListAlb.qrlabel11.caption:=Ms(203);

     	if (Radio1.itemIndex<>2)  then
        begin
        aQRepListAlb.QrGroup1.Expression:='';
     	aQRepListAlb.QrBand4.Enabled:=False;
        end;

        if (hay_fra) or (uppercase(Dbedit1.DataField)<>'CLI_COD') then  {Alb/fra.Compra}
        begin
        aQRepListAlb.QrdbText6.Datafield:='';    {NO ENSEÑA VIAJE}
        aQRepListAlb.QrLabel6.caption:='';
        end;

        if (hay_fra) and (tarifas.itemindex<>0)  then
        begin
	    if tarifas.itemindex=2 then
            begin
    	    aQRepListAlb.Qrexpr3.Expression:='(alb_pts+alb_pts2)';
	    aQRepListAlb.Qrexpr2.Expression:='sum(alb_pts+alb_pts2)';
	    aQRepListAlb.Qrexpr1.Expression:='sum(alb_pts+alb_pts2)';
            end
            else
            begin
            aQRepListAlb.Qrexpr3.Expression:='alb_pts2';
	    aQRepListAlb.Qrexpr2.Expression:='sum(alb_pts2)';
	    aQRepListAlb.Qrexpr1.Expression:='sum(alb_pts2)';
            end;
        end;

	  if not (Label2.visible) then    {Alb/Fra.Compra}
	  aQRepListAlb.QrdbText7.Datafield:=alta.Datafield;

           if (Uppercase(Taula.Tablename)='FACMC.DB') and (Radio1.itemIndex<>1) then
           aQRepListAlb.Qrexpr5.Expression:='ALB_VEH';

           if (Radio1.itemindex<>1) then
            if (Uppercase(Taula.Tablename)='ALBMC.DB') or (Uppercase(Taula.Tablename)='ALBMPED.DB') then
            begin
            aQRepListAlb.QrLabel14.Caption:=Ms(78);
            aQRepListAlb.Qrexpr5.Expression:='ALB_MON';
            end;

	        if checkBox1.checked then
		aQRepListAlb.QrGroup1.ForceNewPage:=True;

	if printar then    //por impresora
    	begin
   	aQRepListAlb.Print;
        aQRepListAlb.free;
   	end
       	else
        begin
       	aQRepListAlb.preview; //por Pantalla
	aQRepListAlb.Free;
        application.ProcessMessages;
   	end;
    end;
end;


procedure TFrmListAlb.btnPantClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmListAlb.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconexclamation);
end;


procedure TFrmListAlb.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

Taula3:=Dbedit1.datasource.Dataset as TTable;

if (uppercase(Dbedit1.DataField)='CLI_COD') then
AbreData( TDMalbaran,DMAlbaran)
else
AbreData( TDMcompras,DMCompras);


Taula:=  Alta.Datasource.Dataset as TTable;
Taula3.first;
	     while not(Taula3.EOF) do
	     begin
	     FieldsList.Items.Add(Taula3.Fields[0].asstring+' - '+
	     Taula3.fields[1].asstring);
	     Taula3.Next;
	     end;

if uppercase(alta.DataSource.Name)='DATAFAC' then
hay_fra:=True;

    Label2.caption:='% '+Ms(125);
    tarifas.caption:=Ms(227);
    edit1.text:=DateToStr(date);
    edit4.text:=DateToStr(date);
        {  Busqueda F2 Clientes}
	 Bases.Gserie.First;
	 DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;
	BtnBuscar.Datasource:=Dbedit1.datasource;
	BtnBuscar.Camps.Clear;

    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := Taula3.Fields[1];
    label1.caption:=Ms(150);
    label3.caption:=Ms(197);
    Label7.Caption := Ms(125);
    Label12.Caption := '';
    Label13.Caption := '';
     caption:=Ms(263);
   Radio1.caption:=  Ms(134);
   Radio1.items.add('General');
   Radio1.items.add('Total');
   Radio1.items.add(Ms(73));
   Radio1.ItemIndex:=0;
   Radiofecf.caption:=  Ms(154);
   RadioFecf.items.add(Ms(197));
   RadioFecf.items.add(Ms(197)+' Fra.');
   RadioFecf.ItemIndex:=0;
    checkDato.items.Add(Ms(197));
    checkDato.items.Add(Ms(150));
    checkdato.items.Add(Ms(0));
    checkdato.items.Add(Ms(136));
    checkDato.ItemIndex:=0;
    checkDato.caption:=Ms(138);
    checkBox1.caption:=Ms(137);
    label15.Caption:=Ms(78);

BtnBuscar1.Datasource:= DGeneral.DataCLI;
BtnBuscar1.Camps.Add('+0 '+Ms(0));
BtnBuscar1.Camps.Add('+1 '+Ms(36));
BtnBuscar1.Field := Dgeneral.CLIENTES.Fields[1];
end;


procedure TFrmListAlb.FormClose(Sender: TObject; var Action: TCloseAction);
begin
if (uppercase(Dbedit1.DataField)='CLI_COD') then  {Alb/fra.Venda}
CierraData(DmAlbaran)
else
CierraData(DmCompras);
Action:=caFree;
end;

procedure TFrmListAlb.BtnTeclaClick(Sender: TObject);
var
I:integer;
begin
IF fieldsList.visible then
begin
   for I:=0 to FieldsList.Items.Count -1 do
     begin
      if FieldsList.Selected [I] then
      FieldsList.Selected [I]:=not FieldsList.Selected [I]
     end;
end;
     FieldsList.Visible:=not(FieldsList.Visible);
end;


procedure TFrmListAlb.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked;
end;

procedure TFrmListAlb.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmListAlb.checkdatoClick(Sender: TObject);
begin
if checkdato.Itemindex<2 then
begin
Radio1.enabled := False;
radio1.itemindex:=0;
end
else
Radio1.enabled := True;
end;



procedure TFrmListAlb.Radio1Click(Sender: TObject);
begin
if Radio1.itemIndex=2 then
CheckBox1.Enabled:=True
else
CheckBox1.Enabled:=false;
end;

end.

