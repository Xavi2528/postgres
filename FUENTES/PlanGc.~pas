unit PlanGc;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, DBGrids, buscar1,Printers;

  type
  TFrmPgc = class(TForm)
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnSaldo: TSpeedButton;
    DBGrid1: TDBGrid;
    Panel1: TPanel;
    BtnAnular: TSpeedButton;
    BtnNueva: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnBuscar: Tbuscar1;
    Ctipo: TComboBox;
    ComboBox1: TComboBox;
    Panel7: TPanel;
    BtnDes: TSpeedButton;
    CTipo2: TComboBox;
    ComboBox2: TComboBox;
    procedure btnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure TreeView1DblClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure DBGrid1DrawColumnCell(Sender: TObject; const Rect: TRect;
      DataCol: Integer; Column: TColumn; State: TGridDrawState);
    procedure BtnNuevaClick(Sender: TObject);
    procedure BtnSaldoClick(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
    procedure CtipoKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure CtipoKeyPress(Sender: TObject; var Key: Char);
    procedure CtipoExit(Sender: TObject);
    procedure BtnDesClick(Sender: TObject);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure CTipo2Exit(Sender: TObject);
  private
    { Private declarations }
    nueva:Boolean;
    Taula:Ttable;
    camp:String;
    procedure VerDatos;
  public
    { Public declarations }
 end;

var
     FrmPgc: TFrmPgc;

implementation

{$R *.DFM}
uses Idiomas,DMcontab, Ucrear,DataBases,VerPgc,Saldos,
	 Subctas, Repgrup, General, DmGeneral, titulos, Reppgc;


procedure TFrmPgc.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmPgc.FormCreate(Sender: TObject);
var
 col:tcolumn;
i,n:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMConta,DMConta);

if frm_general.Produc = 61 then {subcuentas}
begin
Taula:=DGeneral.Cuenta;
    camp:='G_COD';
    caption:=Ms(373);
panel1.visible:=True;
       for n := 0 to 2 do
       begin
       col:=dbgrid1.columns.add;
       col.fieldname:=Taula.fields[n].fieldname;
         If n>0 then
         col.width:=235;
       end;
dbgrid1.Columns[0].title.Caption:=Ms(380);
dbgrid1.Columns[1].title.caption:=Ms(36);
dbgrid1.Columns[2].title.Caption:=Ms(2);
 	BtnBuscar.Datasource:= DGeneral.DataCuenta;
	BtnBuscar.Camps.Add('+0 '+Ms(0));
	BtnBuscar.Camps.Add('+1 '+Ms(36));
   	BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field :=Taula.Fields[1];
end
else
begin
Taula:=Bases.Balance;
camp:='bal_cta';
    caption:=Ms(372);
Ctipo2.visible:=True;

dbgrid1.DataSource:=Bases.DataBal;
       for n :=2 to 3 do
       begin
       col:=dbgrid1.columns.add;
       col.fieldname:=Taula.fields[n].fieldname;
       end;
dbgrid1.Columns[1].title.Caption:=Ms(34);
dbgrid1.Columns[0].title.caption:=Ms(227)+' '+Ms(379);

BtnSaldo.visible:=False;
 	BtnBuscar.Datasource:= Bases.DataBal;
	BtnBuscar.Camps.Add('+0 '+Ms(375));
	BtnBuscar.Camps.Add('+1 '+Ms(2));
        BtnBuscar.Field :=Taula.Fields[1];

Ctipo.items.Add(Ms(375));
Ctipo.items.Add(Ms(378)+' '+uppercase(Ms(339)));
Ctipo.items.Add(Ms(378)+' '+Ms(307));
Ctipo.items.Add(Ms(377)+' '+Ms(387));
Ctipo.items.Add(Ms(377)+' '+Ms(388));
Ctipo.items.Add(Ms(622)+' '+Ms(387));  //PATRIMONIO
Ctipo.items.Add(Ms(622)+' '+Ms(388));  
Ctipo.itemIndex:=0;

Ctipo2.items.Add(Ms(372));
Ctipo2.items.Add(Ms(378));
Ctipo2.items.Add(Ms(377));
Ctipo2.items.Add(Ms(622));  //PATRIMONIO
Ctipo2.itemIndex:=0;
end;
BtnAnular.Hint:= Ms(177)+Ms(380)+' Alt-B';
Btnsaldo.Hint:=Ms(390)+' Alt-S';
BtnNueva.Hint:=Ms(280)+Ms(380)+' Alt-N';
BtnDes.Hint:=Ms(426);
Taula.first;
end;


procedure TFrmPgc.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Bases.BALANCE.Filter:='';
CierraData(DMConta);
Action:=caFree;
end;



procedure TFrmPgc.TreeView1DblClick(Sender: TObject);
begin
VerDatos;
end;


procedure TFrmPgc.VerDatos;
var
BokMark:String;
begin
BokMark:=Taula.Bookmark;

If panel1.visible then
begin     		   { subcuentas }
 FrmSubctas:=TFrmSubctas.create(self);
 if panel7.visible then
 FrmSubctas.dbserie.text :='A'
 else
 FrmSubctas.dbserie.text :='B';
 if not Nueva then
 FrmSubctas.Editc.text :=Taula.fieldbyname('G_Cod').asstring
 else
 FrmSubctas.Editc.text :='';
		try
		FrmSubctas.showmodal;
		finally
		FrmSubctas.free;
		end;
Nueva:=False;
end
else        	 { Plan General Contable }
begin
   try
   Taula.edit;
   except
   Missatge(Ms(0)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
   Exit;
   end;
FrmVerpgc:=TFrmVerPgc.create(self);
FrmVerPgc.Edit1.text :=Taula.fieldbyname('BAL_Cod').asstring;
FrmVerPgc.caption:=Ms(12)+Ms(372)+' - '+Taula.fieldbyname('SITUACIO').asstring;
		try
		FrmVerpgc.showmodal;
		finally
		FrmVerpgc.free;
		end;
end;
Taula.Bookmark:=BokMark;
end;



procedure TFrmPgc.BtnAnularClick(Sender: TObject);
Var
trobat:Boolean;
conta:string;
I:Integer;
begin
    if (Taula.recordCount=0) then
    Exit;

 if missatge(Ms(380)+' '+dbgrid1.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
 begin
 conta:=dbgrid1.fields[0].asstring;
 Trobat:=False;
	Dmconta.saldos.Refresh;

     	Bases.Gserie.First;		{busca saldos<>0}
     while not (Bases.Gserie.eof) and  not (Trobat) do
     begin
          if DMconta.Saldos.locate('G_CLAVE',Bases.Gserie.fields[0].asstring+conta,[]) then
          begin
             for I:=1 to 12 do
             begin
                if (dMConta.SALDOS.FieldByName('lin_deb'+inttostr(i)).asfloat<>0)
    		 or (dMConta.SALDOS.FieldByName('lin_hab'+inttostr(i)).asFloat<>0) then
             Trobat:=True;
             end;
           end;
        Bases.Gserie.Next;
      end;
	     if Trobat then
	      missatge(Ms(391),Ms(105),application,mb_ok+mb_iconhand)
             else
	        try
	     	Bases.Gserie.First;		{borra saldos}
		     while not (Bases.Gserie.eof)  do
		     begin
        	        if DMconta.Saldos.locate('G_CLAVE',Bases.Gserie.fields[0].asstring+conta,[]) then
                        DMconta.Saldos.delete;
		     Bases.Gserie.Next;
                     end;
	       	Taula.Delete;
       	     	except
	       	end;
     end;
end;



procedure TFrmPgc.DBGrid1DrawColumnCell(Sender: TObject; const Rect: TRect;
  DataCol: Integer; Column: TColumn; State: TGridDrawState);
begin
  if (gdSelected in State) and ((Sender as TDBGrid).tag=1) then
  begin
  (Sender as TDBGrid).Canvas.brush.color:=$00D96C00;
  (Sender as TDBGrid).Canvas.Font.color:=clwhite;
  (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
  end;
 	  if (Uppercase(Column.FieldName) = 'NOM') and
         (Taula.fieldbyname('bal_CTA').asstring='') then begin
	  (Sender as TDBGrid).canvas.font.Style  := [fsBold];
	  (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
	  end;
end;


procedure TFrmPgc.BtnNuevaClick(Sender: TObject);
begin
Nueva:=True;
VerDatos;
end;


procedure TFrmPgc.BtnSaldoClick(Sender: TObject);
var
Clave:String;
begin
clave:='B';
	if panel7.visible then
	clave :='A';
 if not Dmconta.saldos.locate('G_Clave',TRIM(Clave+Taula.fieldbyname(camp).asstring),[]) then
 begin
 missatge(' No'+Ms(391),Ms(105),application,mb_ok+mb_iconexclamation);
 Exit;
 end;
	 FrmSaldos:=TFrmSaldos.create(Self);
	 FrmSaldos.Edit1.text :=Clave;
	 FrmSaldos.Edit2.text :=Taula.fieldbyname(camp).asstring;
		try
		FrmSaldos.showmodal;
		finally
		FrmSaldos.free;
		end;
end;



procedure TFrmPgc.BtnImpClick(Sender: TObject);
begin
Ctipo.visible:=True;
Ctipo.setfocus;
end;



procedure TFrmPgc.CtipoKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
Key:=0;
end;


procedure TFrmPgc.CtipoKeyPress(Sender: TObject; var Key: Char);
begin
If key=#13 then
perform(wm_nextdlgctl,0, 0);

key:=#0;
end;



procedure TFrmPgc.CtipoExit(Sender: TObject);
var
button:integer;
tipo:string;
aQRepPgc: TQRepPgc;
begin
button:=missatge(Ms(221)+'?',Ms(105),application,mb_yesnocancel +mb_iconquestion);
Ctipo.visible:=False;
	if button=2 then
	Exit;
	Tipo:=ComboBox1.items[Ctipo.Itemindex];
        Bases.Query1.close;
       	Bases.Query1.sql.clear;

        if strtoint(any_Act)>2007  then
        bases.query1.sql.add('select bal_cta,BAL_TIP,BAl_nom,bal_cod,bal_pgc from bal2008Abr')
        else
        bases.query1.sql.add('select bal_cta,BAL_TIP,BAl_nom,bal_cod from balance');

    	if Ctipo.ItemIndex=0 then    //COMPTES
        begin
        bases.query1.sql.add('WHERE bal_cta<>""');
        bases.query1.sql.add('ORDER BY bal_cta');
        end
        else
        bases.query1.sql.add('WHERE bal_tip= "'+ComboBox1.items[Ctipo.Itemindex]+'"');

        Bases.Query1.Open;
      		     {  Crea LListat Grups }
        aQRepPgc:=TQRepPgc.Create(nil);
        aQRepPgc.PrinterSettings.PrinterIndex:=ImpLis;
        aQRepPgc.QRLabel5.Caption:=nom_act;
        aQRepPgc.QRLabel1.Caption:=Ms(282)+Ctipo.text;
        aQRepPgc.ReportTitle:= aQRepPgc.QRLabel1.Caption;
        aQRepPgc.QRLabel9.Caption:=Ms(375);
        aQRepPgc.QRLabel13.Caption:=Ms(2);

            if strtoint(any_Act)>2007 then
            begin
            aQRepPgc.QRexpr1.Enabled:=True;
            aQRepPgc.QRlabel3.Enabled:=True;
            end;
         	  if button=7 then
                  begin
       		  aQRepPgc.Print;
       		  aQRepPgc.free;
                  end
	          else
                  begin
                  aQRepPgc.Preview; //per Pantalla
	 	  aQRepPgc.free;
	          application.ProcessMessages;
                  end;
end;



procedure TFrmPgc.BtnDesClick(Sender: TObject);
begin
try
Screen.Cursor := crHourGlass;
dgeneral.cuenta.DisableControls;
    FrmbTitulo:=TFrmbTitulo.create(self);
    with Frmbtitulo do
        try
        showmodal;
        finally
        free;
        end;
finally
dgeneral.cuenta.EnableControls;
Screen.Cursor := crDefault;
end;
end;

procedure TFrmPgc.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if (key = #27) then
close;
	If key=#13 then
	VerDatos;
end;


procedure TFrmPgc.DBGrid1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
   if (panel1.visible) and (ord(key)=113) then
    btnbuscar.SearchBtnClick(Self);
    if key=116 then  //f5
    begin
    panel7.visible:=not(panel7.visible);
 	if Panel7.visible then
	panel3.color:=clBtnFace
        else
	panel3.color:=$00719FFF;
    end;
end;



procedure TFrmPgc.CTipo2Exit(Sender: TObject);
begin
Bases.BALANCE.close;
Bases.BALANCE.Filter:='';
if Ctipo2.Itemindex>0 then
Bases.BALANCE.Filter:='BAL_LIS='+ComboBox2.items[Ctipo2.Itemindex];
Bases.BALANCE.open;
end;




end.

