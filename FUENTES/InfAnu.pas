unit InfAnu;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, StdCtrls, ExtCtrls, ComCtrls, DBTables, Printers, DB;

type
  TFrmInfAnu = class(TForm)
    Panel2: TPanel;
    Animate1: TAnimate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPant: TSpeedButton;
    Panel7: TPanel;
    BoxSerie: TCheckBox;
    Panel4: TPanel;
    DBserie: TComboBox;
    CheckPor: TRadioGroup;
    CheckNiv: TRadioGroup;
    BtnCentro: TSpeedButton;
    Panel8: TPanel;
    BtnTecla: TSpeedButton;
    FieldsList: TListBox;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure btnPantClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BoxSerieClick(Sender: TObject);
    procedure DbserieKeyPress(Sender: TObject; var Key: Char);
    procedure checkPorClick(Sender: TObject);
    procedure BtnCentroClick(Sender: TObject);
    procedure BtnTeclaClick(Sender: TObject);

  private
    { Private declarations }
       Taula: TTable;
  procedure ExecQuery(printar:bool);
  public
    { Public declarations }
 end;

var
     FrmInfAnu: TFrmInfAnu;

implementation

{$R *.DFM}
uses Idiomas,Utils, DmGeneral, DataBases,Ucrear,DmContab,RepCuenta;

procedure TFrmInfAnu.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmInfAnu.FormKeyDown(Sender: TObject; var Key: Word;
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

 if key=116 then  //f5
 begin
 panel7.visible:=not(panel7.visible);
     if Panel7.visible then
     BoxSerie.setfocus;
 end;
end;


procedure TFrmInfAnu.BtnImpClick(Sender: TObject);
begin
   ExecQuery(True);
end;


procedure TFrmInfAnu.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmInfAnu.ExecQuery(printar:bool);
var
aQRepCuenta:TQRepCuenta;
mes,ini,control:Integer;
cuenta:string;
total:real;
begin
    animate1.active:=true;       	{ Fichero Temporal  }
 	   Bases.ALBTMP.close;
	   Bases.ALBTMP.EmptyTable;
  	   Bases.ALBTMP.Open;

  Bases.Querycli.sql.clear;
  Bases.Querycli.sql.add('SELECT LIN_GRU,LIN_CTA,SUM(LIN_DEB) as lin_Deb,SUM(LIN_HAB) as lin_hab FROM '+Taula.Tablename);
  Bases.Querycli.sql.add('WHERE (LIN_TIP<>10)');
  Bases.Querycli.sql.add('AND LIN_CTA>="600000000"');
  Bases.Querycli.sql.add('AND LIN_CTA<="799999999"');
   if not(BoxSerie.Checked) then
   Bases.Querycli.sql.add('AND (LIN_SER'+'='''+Dbserie.text+''')');

    if Panel8.Visible then   //Por Centro de coste
    begin
    control:=0;
               for ini:=0 to FieldsList.Items.Count-1 do
               begin
                    if FieldsList.Selected [ini] then
                    begin
                          if control = 1 then
                          Bases.Querycli.sql.add(','+copy(FieldsList.items[ini],1,pos('-',FieldsList.items[ini])-1))
                          else
                          begin
                          Bases.Querycli.sql.add('AND (lin_cen in(' +copy(FieldsList.items[ini],1,pos('-',FieldsList.items[ini])-1));
                            control:=1;
                          end;
                    end;
               end;
      if control>0 then
     Bases.Querycli.sql.add('))');
     end;

  Bases.Querycli.sql.add('GROUP BY LIN_GRU,lin_CTA');
  Bases.Querycli.open;

	 if Bases.Querycli.eof then // no hay datos
	 begin
	    animate1.active:=false;
	 Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
	 Exit;
	 end;
ini:=9;
  if CheckNiv.itemindex=0 then
  ini:=3;
     while not Bases.Querycli.eof do
     begin
     cuenta:=copy(Bases.Querycli.fieldbyname('LIN_CTA').asstring,1,ini);
     mes:=1;
 	  case  Bases.Querycli.fieldbyname('LIN_GRU').asInteger of
	       4,5,6:   mes:=2;
	       7,8,9:   mes:=3;
	       10,11,12: mes:=4;
          end;
      total:= Bases.Querycli.fieldbyname('LIN_DEB').asfloat-Bases.Querycli.fieldbyname('LIN_HAB').asfloat;
   	 if not bases.Albtmp.Locate('LIN_Clave',cuenta,[]) then
         begin
         Bases.Albtmp.append;
                if ini=3 then
                begin
		   Bases.balance.Locate('bal_cta',cuenta,[lopartialkey]);
                bases.Albtmp.fieldbyname('LIN_DES2').asstring:=Bases.balance.fieldbyname('bal_nom').asstring;
                end
                else
                 begin
		dgeneral.cuenta.Locate('G_COD',cuenta,[]);
                Bases.albtmp.fieldbyname('LIN_DES2').asstring:=dgeneral.cuenta.fields[1].asstring;
                 end;
	 Bases.Albtmp.fieldbyname('lin_clave').asString:=cuenta;
         end
         else
         Bases.Albtmp.edit;
	     if copy(cuenta,1,1)='7' then
             begin
	     total:=total*(-1);
    	     Bases.Albtmp.fieldbyname('lin_doc').asInteger:=1;
    	     Bases.Albtmp.fieldbyname('lin_des').asString:=Ms(294);
             end;
	  case mes of
    	       1:Bases.Albtmp.fieldbyname('lin_can').asfloat:=Bases.Albtmp.fieldbyname('lin_can').asfloat+total;
	       2:Bases.Albtmp.fieldbyname('lin_dev').asfloat:=Bases.Albtmp.fieldbyname('lin_dev').asfloat+total;
	       3: Bases.Albtmp.fieldbyname('lin_can2').asfloat:=Bases.Albtmp.fieldbyname('lin_can2').asfloat+total;
	       4: Bases.Albtmp.fieldbyname('lin_dev2').asfloat:=Bases.Albtmp.fieldbyname('lin_dev2').asfloat+total;
          end;
	     if (copy(cuenta,1,3)>='600') and (copy(cuenta,1,3)<='612') then
             begin
    	     Bases.Albtmp.fieldbyname('lin_doc').asInteger:=2;
             Bases.Albtmp.fieldbyname('lin_des').asString:='COMPRA';
             end;
	     if (copy(cuenta,1,3)>='640') and (copy(cuenta,1,3)<='649') then
             begin
    	     Bases.Albtmp.fieldbyname('lin_doc').asInteger:=3;
             Bases.Albtmp.fieldbyname('lin_des').asString:='PERSONAL';
             end;
	     if (copy(cuenta,1,3)>='620') and (copy(cuenta,1,3)<='639')
	        or (copy(cuenta,1,3)>='650') and (copy(cuenta,1,3)<='699') then
             begin
    	     Bases.Albtmp.fieldbyname('lin_doc').asInteger:=4;
             Bases.Albtmp.fieldbyname('lin_des').asString:=uppercase(Ms(290));
             end;
	Bases.Albtmp.fieldbyname('lin_tot1').asfloat:=Bases.Albtmp.fieldbyname('lin_can').asfloat+Bases.Albtmp.fieldbyname('lin_dev').asfloat+
   	          +Bases.Albtmp.fieldbyname('lin_can2').asfloat+Bases.Albtmp.fieldbyname('lin_dev2').asfloat;
	Bases.Albtmp.post;
        Bases.Querycli.next;
     end;
     Bases.Query1.sql.clear;
     Bases.Query1.sql.add('SELECT LIN_DOC,LIN_CLAVE,lin_des,LIN_DES2 as lin_for,LIN_CAN as lin_deb,LIN_DEV as lin_hab');
     Bases.Query1.sql.add(',LIN_CAN2,LIN_DEV2 as lin_totr,LIN_TOT1 as lin_sal');
     Bases.Query1.sql.add('FROM "'+Bases.ALBTMP.Tablename+'"');
     Bases.Query1.sql.add('ORDER BY LIN_DOC,LIN_CLAVE');
     Bases.Query1.open;
   animate1.active:=false;

	       aQRepCuenta:=TQRepcuenta.Create(nil);
               aQRepCuenta.PrinterSettings.PrinterIndex:=ImpLis;
	       aQRepCuenta.ReportTitle:=caption;

               if Checkpor.ItemIndex=1 then            //no tocar
               aQRepCuenta.Qrlabel1.caption:='% '+caption+' '+any_act+' '+COPY(nom_Act,1,20)
               else
               aQRepCuenta.Qrlabel1.caption:=caption+' '+any_act+' '+COPY(nom_Act,1,20);

                     if Boxserie.Checked then
	             aQRepCuenta.QRLabel1.Caption:=aQRepCuenta.QRLabel1.Caption+' - Total'
                     else
		     if Dbserie.Text='B' then
	             aQRepCuenta.QRLabel1.Caption:=aQRepCuenta.QRLabel1.Caption+'- B';

               aQRepCuenta.Qrlabel18.caption:='';

     	       if panel8.visible then        	  //Por centro
               begin
      	       aQRepCuenta.Qrlabel18.caption:=Ms(417);

                    for Ini:=0 to FieldsList.Items.Count-1 do
                    begin
                      if FieldsList.Selected [Ini] then
                      aQRepCuenta.Qrlabel18.caption:= aQRepCuenta.Qrlabel18.caption+' - '+copy(FieldsList.items[ini],1,pos('-',FieldsList.items[ini])-1)
                    end;
               end;

               aQRepCuenta.Qrband3.Enabled:=False;
               aQRepcuenta.Dataset:=Bases.Query1;
       	       aQRepCuenta.QrGroup2.Expression:='lin_doc';
               aQRepCuenta.QrExpr1.Expression:='lin_DES';
	       aQRepCuenta.QRLabel10.Caption:='Trim. 3';
               aQRepCuenta.QrLabel12.Caption:='         Trim. 4';

               aQRepCuenta.Qrlabel5.Left:=720;
	       aQRepCuenta.Qrlabel5.enabled:=False;

               	 if CheckPor.Itemindex=1 then {por %}
                 begin
                 aQRepCuenta.QrExpr11.Expression:='(lin_deb*100)/lin_sal';
                 aQRepCuenta.QrExpr3.Expression:='(lin_hab*100)/lin_sal';
                 aQRepCuenta.QrExpr18.Expression:='(LIN_CAN2*100)/lin_sal';
	         aQRepCuenta.QrExpr4.Expression:='(LIN_TOTR*100)/lin_sal';
                 aQRepCuenta.QrExpr10.Expression:='(sum(lin_deb)*100)/sum(lin_sal)';
                 aQRepCuenta.QrExpr12.Expression:='(sum(lin_hab)*100)/sum(lin_sal)';
                 aQRepCuenta.QrExpr13.Expression:='(sum(lin_can2)*100)/sum(lin_sal)';
                 aQRepCuenta.QrExpr5.Expression:='(sum(lin_totr)*100)/sum(lin_sal)';
                 end
                 else
                 begin
                 aQRepCuenta.QrExpr18.Expression:='LIN_CAN2';
                 aQRepCuenta.QrExpr13.Expression:='sum(LIN_CAN2)';
  	         aQRepCuenta.QrExpr4.Expression:='LIN_TOTR';
                 end;
  	           if printar then    //por impresora
 	      	   aQRepCuenta.Print
	           else
                   begin
                   aQRepCuenta.Preview; //per Pantalla
	           application.ProcessMessages;
                   end;
  aQRepCuenta.free;
end;



procedure TFrmInfAnu.btnPantClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmInfAnu.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMconta,DMConta);
Taula:= dmconta.diario;
    checkniv.items.Add(Ms(400)+'3');
    checkNiv.items.Add(Ms(400)+'9');
    caption:=Ms(431);
    checkPor.items.Add(Ms(88));
    checkPor.items.Add(Ms(87));
	 checkPor.caption:=Ms(134);
    checkPor.itemindex:=0;
    checknIV.ItemIndex:=0;

      dGeneral.GCENTRO.first;
  while not(dgeneral.GCENTRO.EOF) do
  begin
  FieldsList.Items.Add(dgeneral.GCENTRO.Fields[0].asstring+' - '+dgeneral.GCENTRO.fields[1].asstring);
  dGeneral.GCENTRO.Next;
  end;
end;


procedure TFrmInfAnu.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(Dmconta);
Action:=caFree;
end;


procedure TFrmInfAnu.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked;
end;

procedure TFrmInfAnu.DbserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmInfAnu.checkPorClick(Sender: TObject);
begin
 If checkPor.itemindex=0 then
 panel7.visible:=False;
end;

procedure TFrmInfAnu.BtnCentroClick(Sender: TObject);
begin
Panel8.visible:=not(panel8.visible);
end;

procedure TFrmInfAnu.BtnTeclaClick(Sender: TObject);
var
I:integer;
begin
     for I:=0 to FieldsList.Items.Count -1 do
     begin
        if FieldsList.Selected [I] then
	FieldsList.Selected [I]:=not FieldsList.Selected [I]
     end;
end;



end.

