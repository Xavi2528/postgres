unit LibResum;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Grids,utils, Editdate, DBGrids,Variants;

type
  TFrmLibRes = class(TForm)
    Panel2: TPanel;
    Animate1: TAnimate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPant: TSpeedButton;
    Panel7: TPanel;
    DBserie: TComboBox;
    Edit2: TEdit;
    UpDown1: TUpDown;
    Label10: TLabel;
    Label3: TLabel;
    Label2: TLabel;
    Edit1: TEdit;
    UpDown2: TUpDown;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure btnPantClick(Sender: TObject);
    procedure Edit1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DbserieKeyPress(Sender: TObject; var Key: Char);
    procedure DBserieKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);

  private
    { Private declarations }
     num_lin:Integer;
     Taula:TTable;
     debe,haber:real;
     mes,cta:String;
     procedure ExecQueryCli(printar:boolean);
      procedure Grabar(troba:boolean;tipo,clau:String);
  public
    { Public declarations }
 end;

var
     FrmLibRes: TFrmLibRes;

implementation

{$R *.DFM}
uses Idiomas, DmGeneral, DataBases,Ucrear,DmContab,
     RepResum;

procedure TFrmLibRes.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmLibRes.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
	if ((Ord(key) = 40)) or ((Ord(key) = 38)) then
        begin
         if DBserie.focused then
         Exit;
	    if ((Ord(key) = 40)) then
	    perform(wm_nextdlgctl,0, 0);
	    if (Ord(key) = 38)  then
	    perform(wm_nextdlgctl,1,0);
        end;

    if (key=116) then  //f5
    panel7.visible:=not(panel7.visible);
end;


procedure TFrmLibRes.BtnImpClick(Sender: TObject);
begin
   ExecQueryCli(True);
end;


procedure TFrmLibRes.btnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmLibRes.Grabar(troba:boolean;tipo,clau:String);
var
dias,nl:Integer;
num_doc,clave:String;
Data: string;
begin
clave:='A';

if troba then          {apunte apertura/cierre/regul}
begin
cta:=COPY(Taula.fieldbyname('LIN_CTA').asstring,1,3);
   mes:=Taula.fieldbyname('LIN_GRU').asstring;
   debe:=Taula.fieldbyname('LIN_DEB').ASfloat;
   haber:=Taula.fieldbyname('LIN_HAB').ASfloat;
end;

  for nl:=1 to 2 do
  begin
    num_doc:='';

  if (debe<>0) and (nl=1) or (haber<>0) and (nl=2) then
  begin
     if troba then
     begin		{apunte apertura/cierre/regul}
     Bases.query1.close;
     Bases.query1.sql.clear;
     Bases.Query1.sql.add('SELECT * FROM "'+Bases.TRASAPUN.Tablename+'"');
     Bases.Query1.SQL.Add('WHERE (LIN_CTA='''+cta+''')');
     Bases.Query1.SQL.Add('AND (LIN_GRU='''+mes+''')');
     Bases.Query1.sql.add('AND (LIN_SER='''+clave+''')');
     Bases.query1.open;
       while (num_doc='') and not (Bases.Query1.eof) do
       begin
          if (nl=1) and (Bases.Query1.fieldbyname('LIN_HAB').asFloat=0) Then
          num_doc:= Bases.Query1.fieldbyname('LIN_NUM').asString;
          if (nl=2) and (Bases.Query1.fieldbyname('LIN_DEB').asFloat=0) Then
	  num_doc:= Bases.Query1.fieldbyname('LIN_NUM').asString;
	     Bases.Query1.next;
       end;
    end;

      if num_doc='' then
      begin
        Bases.TrasApun.append;
        Bases.TrasApun.fieldbyname('LIN_CTA').asstring:=cta;
           Data:=FormatDateTime('dd/mm/yyyy',strtodate('01/'+mes+'/'+any_act));
       	       dias:= DiasMes(strtodate(Data));
          Data:=FormatDateTime('dd/mm/yyyy',strtodate( inttostr(dias)+'/'+mes+'/'+any_act));
        Bases.TrasApun.fieldbyname('LIN_GRU').asstring:=mes;
             Bases.balance.Locate('bal_cta',cta,[loPartialKey]);
        Bases.TrasApun.fieldbyname('LIN_DES').asstring:=Bases.balance.fieldbyname('bal_nom').asstring;
        Bases.TrasApun.fieldbyname('LIN_NUM').asInteger:=num_lin;
        Bases.TrasApun.fieldbyname('LIN_CLAVE').asstring:=clau;
        Bases.TrasApun.fieldbyname('LIN_TRAS').asstring:=tipo;
       INC(num_lin);
	   if troba then
           begin
	   Bases.TrasApun.fieldbyname('LIN_SER').asstring:='A';
           Bases.TrasApun.fieldbyname('LIN_FEC').asString:=Taula.fieldbyname('LIN_FEC').asstring;
           end
           else
           Bases.TrasApun.fieldbyname('LIN_FEC').asString:=Data;
      end
      else
      begin
	 Bases.TrasApun.locate('LIN_NUM',num_doc,[]);
      Bases.TrasApun.edit;
      end;
            if (nl=1) then
	    Bases.TrasApun.fieldbyname('LIN_DEB').asFloat:=Bases.TrasApun.fieldbyname('LIN_DEB').asFloat+debe
            else
            Bases.TrasApun.fieldbyname('LIN_HAB').asFloat:=Bases.TrasApun.fieldbyname('LIN_HAB').asFloat+haber;
    Bases.TrasApun.post;
   end;
  end;
end;


procedure TFrmLibRes.ExecQueryCli(printar:boolean);
var
aQRepResum:TQRepResum;
num_alb:String;
n:Integer;
begin
num_lin:=1;
    Bases.TrasApun.close;
    Bases.TrasApun.EmptyTable;
    Bases.TrasApun.Open;

Bases.QueryCli.sql.clear;
Bases.QueryCli.sql.add('SELECT LIN_GRU,LIN_CTA,SUM(LIN_DEB) as lin_Deb,SUM(LIN_HAB) as lin_hab FROM DIARIO');
	{sin Apertura, Cierre , Regularización}
Bases.QueryCli.sql.add('WHERE (LIN_GRU>='''+Edit1.text+''')');
Bases.QueryCli.sql.add('AND (LIN_GRU<='''+Edit2.text+''')');
Bases.QueryCli.sql.add('AND (LIN_SER='''+Dbserie.text+''')');
Bases.QueryCli.sql.add('AND LIN_TIP<>9 AND LIN_TIP<>10 AND LIN_TIP<>11');
Bases.QueryCli.sql.add('GROUP BY LIN_GRU,LIN_CTA');
Bases.QueryCli.sql.add('ORDER BY LIN_GRU,LIN_CTA');

    animate1.active:=True;
Bases.QueryCli.OPEN;
	 if (Bases.QueryCli.eof) or (Bases.querycli.fieldbyname('LIN_CTA').asstring='')  then
         begin
         animate1.active:=False;
	 Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
	 Exit;
	 end;
        	 { Suma las subcuentas a 3 digitos y por mes }
	 while not Bases.QueryCli.eof do
	 begin
           cta:=COPY(Bases.QueryCli.fieldbyname('LIN_CTA').asstring,1,3);
	   mes:=Bases.QueryCli.fieldbyname('LIN_GRU').asstring;
	   debe:=0;
	   haber:=0;
	     while not (Bases.QueryCli.eof) and
	     (COPY(Bases.QueryCli.fieldbyname('LIN_CTA').asstring,1,3)=cta)
	     	and (Bases.QueryCli.fieldbyname('LIN_GRU').asstring = mes) do
	     begin
        	  debe:=debe+Bases.Querycli.fieldbyname('LIN_DEB').ASfloat;
	          haber:=haber+Bases.Querycli.fieldbyname('LIN_HAB').ASfloat;
	      Bases.QueryCli.Next;
	     end;
		Grabar(false,'','2');
	 end;
      	     { Apertura va individualmente }
    if Edit1.Text='1'  then
    begin
      if (Dmconta.diario.locate('lin_ser'+';'+'lin_tip',vararrayof([Dbserie.Text,'9']),[])) then
      begin
      num_alb:=Dmconta.diario.fieldbyname('LIN_CLAVE').asstring;

	 while (num_alb=Dmconta.diario.fieldbyname('LIN_CLAVE').asstring)
              and not (Dmconta.diario.eof) do
         begin
	 Grabar(True,MS(97),'1');
	     Dmconta.diario.Next;
         end;
      end;
   end;
           { Regularización y Cierre  van individualmente }
   if Edit2.Text='12' then
   begin
     for n:=10 to 11 do
     begin
      if (Dmconta.diario.locate('lin_ser'+';'+'lin_tip',vararrayof([Dbserie.Text,inttostr(n)]),[])) then
      begin
      num_alb:=Dmconta.diario.fieldbyname('LIN_CLAVE').asstring;

	 while (num_alb=Dmconta.diario.fieldbyname('LIN_CLAVE').asstring)
              and not (Dmconta.diario.eof) do
         begin
          if n=10 then
  	  Grabar(True,Ms(70),'3')
          else
  	  Grabar(True,Ms(74),'4');
	     Dmconta.diario.Next;
         end;
      end;
    end;
  end;
 	{ Ordena }
     Bases.query1.close;
     Bases.query1.sql.clear;
     Bases.Query1.sql.add('SELECT * FROM "'+Bases.TRASAPUN.Tablename+'"');
     Bases.Query1.SQL.Add('ORDER BY LIN_CLAVE,LIN_GRU,LIN_CTA,LIN_DEB');
     Bases.query1.open;
  animate1.active:=False;

    aQRepResum:=TQRepResum.Create(nil);
    aQRepResum.PrinterSettings.PrinterIndex:=ImpLis;
    aQRepResum.ReportTitle:=caption;
    aQRepResum.Dataset:=Bases.Query1;
    aQRepResum.Qrlabel1.caption:=caption;
    aQRepResum.Qrlabel3.caption:=Ms(375);
    aQRepResum.Qrlabel4.caption:=Ms(34);
    aQRepResum.Qrlabel7.caption:=Ms(197);
    aQRepResum.QRLabel18.Caption:=nom_act;
    	    if Dbserie.Text='B' then
            aQRepResum.QRLabel18.Caption:=nom_act+ '- B';
    aQRepResum.qrlabeldes.caption:='Mes de '+Ms(12+strtoint(edit1.text))+' a '+Ms(12+strtoint(edit2.text));
     aQRepResum.lb_debe.caption:=Ms(387);
     aQRepResum.lb_haber.caption:=Ms(388);

                   if printar then    //por impresora
                   begin
 	      	   aQRepResum.Print;
	      	   aQRepResum.free;
                   end
	           else
                   begin
                   aQRepResum.Preview; //per Pantalla
		   aQRepResum.free;
	           application.ProcessMessages;
                   end;
end;



procedure TFrmLibRes.btnPantClick(Sender: TObject);
begin
ExecQueryCli(False);
end;


procedure TFrmLibRes.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconexclamation);
end;


procedure TFrmLibRes.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMconta,DMConta);
Taula:=Dmconta.DIARIO;
  Label3.Caption := Ms(172);
caption:=Ms(438);
end;


procedure TFrmLibRes.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(Dmconta);
Action:=caFree;
end;


procedure TFrmLibRes.DbserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmLibRes.DBserieKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (Ord(key) <> 40) and (Ord(key) <> 38)  then
key:=0;
end;

end.

