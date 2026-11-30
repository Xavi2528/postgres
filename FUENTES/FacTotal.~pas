unit FacTotal;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, Mask, ExtCtrls, ComCtrls, DBCtrls, Dbnum,	DBTables,
  buscar1, DBEditConta;

type
  TFrmFacTotal = class(TForm)
    Panel2: TPanel;
    Label6: TLabel;
    Label7: TLabel;
    BtnSalir: TSpeedButton;
    Label22: TLabel;
    Label1: TLabel;
    Label16: TLabel;
    Label9: TLabel;
    Label10: TLabel;
    Label5: TLabel;
    Bevel1: TBevel;
    Bevel5: TBevel;
    Bevel2: TBevel;
    Bevel3: TBevel;
    Bevel4: TBevel;
    Bevel6: TBevel;
    DBNum19: TDBNum;
    DBNum20: TDBNum;
    DBNum21: TDBNum;
    DBNum3: TDBNum;
    DBNum4: TDBNum;
    DBNum5: TDBNum;
    DBNum6: TDBNum;
    DBNum7: TDBNum;
    DBNum8: TDBNum;
    Bevel7: TBevel;
    Label2: TLabel;
    ComboIva1: TDBLookupComboBox;
    Comboiva2: TDBLookupComboBox;
    Comboiva3: TDBLookupComboBox;
    DBNum9: TDBNum;
    DBNum10: TDBNum;
    DBNum11: TDBNum;
    DBNum13: TDBNum;
    DBNum14: TDBNum;
    Label17: TLabel;
    DBEditConta2: TDBEditConta;
    Btnbuscar: Tbuscar1;
    Edit3: TEdit;
    DBNum15: TDBNum;
    DBNum16: TDBNum;
    DBNum17: TDBNum;
    DBNum1: TDBNum;
    Label3: TLabel;
    Label34: TLabel;
    Dbcentro: TDBLookupComboBox;
    Panel7: TPanel;
    Edit_Rec: TEdit;
    UpDown2: TUpDown;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure DBNum19Exit(Sender: TObject);
    procedure ComboIva1KeyPress(Sender: TObject; var Key: Char);
    procedure ComboIva1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure FormCreate(Sender: TObject);
    procedure DBNum6Enter(Sender: TObject);
    procedure DBEditConta2Enter(Sender: TObject);
    procedure DBEditConta2Exit(Sender: TObject);
    procedure FormKeyUp(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure ComboIva1Click(Sender: TObject);
    procedure DBNum14Enter(Sender: TObject);
    procedure DBNum14Exit(Sender: TObject);
    procedure DBNum9Enter(Sender: TObject);
    procedure DBNum6Exit(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit_RecChange(Sender: TObject);
    procedure BtnNuevaClick(Sender: TObject);
    procedure Edit3Exit(Sender: TObject);
  private
    { Private declarations }
    Taula : TTable;
    hay_tot:Boolean;
    totalFac,importe,tot_iva,tot_ant:real;
    cta_Ant:String;
    procedure ComprobaCta;
  public
    { Public declarations }
    bloquea,hay_req,PorFra:boolean;
  end;

var
  FrmFacTotal: TFrmFacTotal;

implementation

uses idiomas,Utils, DmCompra, DataBases, DmGeneral, Subctas;

{$R *.DFM}


procedure TFrmFacTotal.FormActivate(Sender: TObject);
var
DB,n:Integer;
begin
       Bases.TIVA.First;
   if PorFra=False then
   begin
	for n:=1 to 3 do
        begin
          if (Bases.Gserie.fieldbyname('G_Iva').asBoolean) then
          begin
 	   Taula.fieldbyname('ALB_TIVA'+inttostr(n)).asstring:=Bases.Tiva.Fieldbyname('tpci').asString;
 	   Taula.fieldbyname('ALB_TREQ'+inttostr(n)).asstring:=Bases.Tiva.Fields[3].asString;
          end
              else
              begin
 	      Taula.fieldbyname('ALB_TIVA'+inttostr(n)).asstring:='0';
  	      Taula.fieldbyname('ALB_TREQ'+inttostr(n)).asstring:='0';
              end;
	   Bases.TIVA.Next;
        end;
 	Taula.fieldbyname('ALB_CTA').asstring:= Dgeneral.PROVEED.Fieldbyname('G_PAR').asString;
   end
   else
   begin
   Edit_Rec.text:=Taula.fieldbyname('ALB_BLAN').asstring;
   end;

      if (DBEDitConta2.text<>'') and (Dgeneral.Cuenta.locate('G_COD',DBEDitConta2.text,[])) then
      Edit3.text:=Dgeneral.Cuenta.fieldbyname('G_DES').asstring;

	cta_Ant:=trim(DbeditConta2.Text);

      if bloquea then
      Panel2.enabled:=False;

     for db:=1 to componentCount-1 do
     begin
        if (components[db] is Tdbnum) then
        begin
            if ((components[db] as Tdbnum).Tag=0) then
            (components[db] as Tdbnum).Decimals:=totDec;
        end;
     end;
end;


procedure TFrmFacTotal.FormKeyPress(Sender: TObject; var Key: Char);
begin
   if (key = #13) then
    perform(wm_nextdlgctl,0, 0);
  if (key = #27) then
  close;
end;


procedure TFrmFacTotal.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmFacTotal.DBNum19Exit(Sender: TObject);
var
redondeo,des,total_req1,total_iva1,total_pts1,total:real;
nomc:String;
begin

try
 redondeo:=0;

    total:=strtofloat((Sender as TDBnum).Text);
    total_pts1 :=(total- ( (total*strtofloat(dbnum9.Text)) /100) );
    total_pts1:=strtofloat( FormatNum(7,floattostr(total_pts1),totDec,12));

  	    nomc:=copy((Sender as TDBnum).datafield,8,1);
	    total_iva1:=0;

    Taula.fieldbyname('ALB_BIM'+nomc).Asfloat :=total_pts1;

     case strtoint(nomc) of
        1: Total_iva1 := (total_pts1 * (strtofloat(Comboiva1.text)) /100);
        2: Total_iva1 := (total_pts1 * (strtofloat(Comboiva2.text)) /100);
        3: Total_iva1 := (total_pts1 * (strtofloat(Comboiva3.text)) /100);
     end;
       total_iva1:=strtofloat( FormatNum(7,floattostr(total_iva1),totDec,10));
           Total_req1 := (total_pts1 * (Taula.fieldbyname('ALB_TREQ'+nomc).AsFloat) /100);
           Total_req1:=strtofloat( FormatNum(7,floattostr(total_req1),totDec,10));

    Taula.fieldbyname('ALB_IVA'+nomc).asFloat := total_iva1;
       if hay_req then
       Taula.fieldbyname('ALB_REQ'+nomc).asFloat := total_req1;

	if (hay_tot) and  (tot_iva=0) then
        tot_iva:=total_iva1;

    if Edit_Rec.text<>'0' then  {càlcul redondeig}
    try
      if strtofloat(Edit_Rec.Text)<0 then
      redondeo:=strtofloat('-0'+Decimalseparator+'0'+floattostr(-1*strtofloat(Edit_Rec.Text)) )
      else
      redondeo:=strtofloat('0'+Decimalseparator+'0'+Edit_Rec.Text);
    except
    redondeo:=0;
    end;

      with Taula do
      begin
      FieldByName('ALB_PTS').Asfloat:= FieldByName('ALB_BIM1').Asfloat+ FieldByName('ALB_BIM2').Asfloat+
			FieldByName('ALB_BIM3').AsFloat+FieldByName('ALB_IVA1').AsFloat+
			FieldByName('ALB_IVA2').AsFloat+FieldByName('ALB_IVA3').AsFloat+
			FieldByName('ALB_REQ1').AsFloat+FieldByName('ALB_REQ2').AsFloat+
 			FieldByName('ALB_REQ3').AsFloat+ redondeo;
              {Calcul descompte}
    	 des := ((FieldByName('ALB_BRU1').AsFloat+FieldByName('ALB_BRU2').AsFloat+FieldByName('ALB_BRU3').AsFloat) * strtofloat(DBNum9.text) ) / 100;
       FieldByName('ALB_DES').AsString:=FloattostrF(des,ffFixed, 12, totDec);
      end;
except
end;

end;


procedure TFrmFacTotal.ComboIva1KeyPress(Sender: TObject; var Key: Char);
begin
Key:=#0;
end;


procedure TFrmFacTotal.ComboIva1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
Key:=0;
end;


procedure TFrmFacTotal.FormCreate(Sender: TObject);
begin
Label16.caption:=Ms(253);
Label22.caption:=Ms(254);
caption:=Ms(411);
tot_Iva:=0;
Taula:=DmCompras.facmc;
   BtnBuscar.Camps.clear;
   BtnBuscar.Datasource:= DGeneral.DataCuenta;
   BtnBuscar.Camps.Add('+0 '+Ms(0));
   BtnBuscar.Camps.Add('+1 '+Ms(36));
   BtnBuscar.Camps.Add('+2 '+Ms(2));
   BtnBuscar.Field := DGeneral.Cuenta.Fields[1];
end;



procedure TFrmFacTotal.DBNum6Enter(Sender: TObject);
begin
If not hay_tot then
   DbeditConta2.setfocus
else
Tot_ant:=Strtofloat((sender as TDBnum).Text);
end;


procedure TFrmFacTotal.DBEditConta2Enter(Sender: TObject);
begin
BtnBuscar.enabled:=True;
end;


procedure TFrmFacTotal.DBEditConta2Exit(Sender: TObject);
begin
BtnBuscar.enabled:=False;
ComprobaCta;
end;


procedure TFrmFacTotal.ComprobaCta;
begin
  if (trim(DBEDitConta2.text)='') or
  	not (Dgeneral.Cuenta.locate('G_COD',DBEDitConta2.text,[])) then
  begin
   Missatge(Ms(380)+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconstop);
      if missatge(Ms(98),Ms(105),application,mb_yesno +mb_iconquestion)=6 then
      begin
        Edit3.color:=ClWhite;
	Edit3.ReadOnly:=False;
        Edit3.setfocus;
      end
      else
      DBEditConta2.setfocus;
  end
    else 
    Edit3.text:=Dgeneral.Cuenta.fieldbyname('G_DES').asstring;
end;



procedure TFrmFacTotal.FormKeyUp(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) and (btnBuscar.enabled=True) then
	 BtnBuscar.SearchBtnClick(Self);
end;


procedure TFrmFacTotal.ComboIva1Click(Sender: TObject);
begin
Bases.TIVA.Locate('tpci',(Sender as TDBLooKupComboBox).Text,[]);
 Taula.fieldbyname('ALB_TREQ'+inttostr((Sender as TDBLooKupComboBox).Tag)).asString:= Bases.TIVA.fields[3].asstring;

    case (Sender as TDBLooKupComboBox).Tag of
    1:	DBNUM19Exit(DBNum19);
    2:	DBNUM19Exit(DBNUM20);
    3:	DBNUM19Exit(DBNUM21);
    end;
    
end;


procedure TFrmFacTotal.DBNum14Enter(Sender: TObject);
begin
hay_tot:=False;
If (strtofloat(DBnum9.Text)<>0) or (Taula.fieldbyname('ALB_BIM1').asfloat<>0)
      or (Taula.fieldbyname('ALB_BIM2').asfloat<>0)
      or (Taula.fieldbyname('ALB_BIM3').asfloat<>0) then
DBeditConta2.Setfocus
else
hay_tot:=True;
end;


procedure TFrmFacTotal.DBNum14Exit(Sender: TObject);
var
Total_imp:real;
begin
if not hay_tot then
Exit;
    importe:=strtofloat(Dbnum14.text);
    importe:=strtofloat( FloattostrF(  importe,ffFixed, 12, totDec));

 if hay_req then
 Total_imp := (strtofloat(DBNum14.Text)/(100+strtofloat(Comboiva1.text)+ strtofloat(DBNum15.Text) ) *100)
 else
 Total_imp := (strtofloat(DBNum14.Text)/(100+strtofloat(Comboiva1.text)) *100);


 Taula.fieldbyname('ALB_BRU1').Asstring:=FormatNum(7,floattostr(total_imp),totDec,10);
 DBNUM19Exit(DBNum19);
end;



procedure TFrmFacTotal.DBNum9Enter(Sender: TObject);
begin
if hay_tot then
DbeditConta2.Setfocus;
end;


procedure TFrmFacTotal.DBNum6Exit(Sender: TObject);
var
tot_ant1,tot_act,saldo,total_imp:real;
Numc:String;
NomSpeed:TDBLooKupComboBox;
NomRe,Bruto:TDBNum;
begin
If not hay_tot then
Exit;
    tot_Ant1:=tot_Ant;
    tot_act:=strtofloat((Sender as TDBnum).Text);

    if tot_ant<0 then	{total negativo}
    tot_Ant1:=tot_Ant*- (strtofloat( '0'+DecimalSeparator+'01'));
    if tot_act<0 then
    tot_act:=tot_act*- (strtofloat('0'+DecimalSeparator+'01'));


if (tot_act>tot_ant1) then
begin
Taula.fieldbyname((Sender as TDBnum).Datafield).asfloat:=Tot_ant;
(Sender as TDBnum).setfocus;
end
else
  begin
  numc:=copy((Sender as TDBnum).hint,5,1);

   if (numc='3') or (tot_act=tot_ant1) then
   Exit;
     NomSpeed := (FindComponent('ComboIva'+numc) as TDBLooKupComboBox);

     Total_imp := (strtofloat((Sender as TDBnum).Text)*100)/(strtofloat(NomSpeed.Text));

     Bruto:= (FindComponent('DBNum'+inttostr(18+strtoint(numc))) as TDBNum);

     Taula.fieldbyname(Bruto.Datafield).Asstring:=FloattostrF(Total_imp,ffFixed, 12, totDec);

     DBNUM19Exit(Bruto);

	     {resto del iva}
     Saldo:=importe-strtofloat(Dbnum14.text);
     Saldo:=strtofloat( FloattostrF(saldo,ffFixed, 12, totDec));
     numc:=inttostr(strtoint(numc)+1);

      NomSpeed := (FindComponent('ComboIva'+numc) as TDBLooKupComboBox);
      NomRe := (FindComponent('DBNum'+inttostr(14+strtoint(numc))) as TDBNum);
	 if hay_req then
	 Total_imp := (Saldo/(100+strtofloat(NomSpeed.text)+ strtofloat(NomRe.Text) )*100)
	 else
	 Total_imp := (saldo/(100+strtofloat(NomSpeed.text)) *100);

         Total_imp:=strtofloat( FloattostrF(total_imp,ffFixed, 12, totDec));

        Bruto:= (FindComponent('DBNum'+inttostr(18+strtoint(numc))) as TDBNum);

    Taula.fieldbyname(Bruto.Datafield).Asfloat:=total_imp;

	    DBNUM19Exit(Bruto);

      saldo:= importe-strtofloat(Dbnum14.text);
      saldo:=strtofloat( FloattostrF(saldo,ffFixed, 12, totDec));

	If (saldo<>0) then {Comprova totals}
        begin
            if Saldo>0 then
       	    Taula.fieldbyname(Bruto.Datafield).Asfloat:=total_imp+(saldo)
            else
       	    Taula.fieldbyname(Bruto.Datafield).Asfloat:=total_imp-(saldo);
       	    Taula.fieldbyname('ALB_PTS').Asfloat:=importe;
              DBnum14.Text:=Taula.fieldbyname('ALB_PTS').AsString;
        end;
    end;
end;


procedure TFrmFacTotal.FormClose(Sender: TObject;
  var Action: TCloseAction);
  var
  redondeo:real;
begin
redondeo:=0;

ComprobaCta;
    if (trim(DBEDitConta2.text)<>Cta_Ant) then
    begin
      if Missatge(Ms(273),'Anterior '+cta_ant,Application, mb_yesno+mb_iconstop)<>6 then
      DBEDitConta2.text:=Cta_Ant;
    end;
        Taula.fieldbyname('ALB_CTA').Asstring:=DBEDitConta2.text;

    if Edit_Rec.text<>'0' then  {càlcul redondeig}
    try
      if strtofloat(Edit_Rec.Text)<0 then
      redondeo:=strtofloat('-0'+Decimalseparator+'0'+floattostr(-1*strtofloat(Edit_Rec.Text)) )
      else
      redondeo:=strtofloat('0'+Decimalseparator+'0'+Edit_Rec.Text);
    except
    redondeo:=0;
    end;

	{Comproba Totals}
    TotalFac:= Taula.FieldByName('ALB_BIM1').Asfloat+ Taula.FieldByName('ALB_BIM2').Asfloat+
	   Taula.FieldByName('ALB_BIM3').AsFloat+Taula.FieldByName('ALB_IVA1').AsFloat+
	   Taula.FieldByName('ALB_IVA2').AsFloat+Taula.FieldByName('ALB_IVA3').AsFloat+
	   Taula.FieldByName('ALB_REQ1').AsFloat+Taula.FieldByName('ALB_REQ2').AsFloat+
	   Taula.FieldByName('ALB_REQ3').AsFloat+ redondeo;

    if floattostrF(TotalFac,ffFixed, 12,totDec)<>Dbnum14.text then
    begin
    Missatge(Ms(385)+' '+floattostr(TotalFac),Ms(105),Application, mb_ok+mb_iconExclamation);
    Action:=CaNone;
    end;
end;



procedure TFrmFacTotal.Edit_RecChange(Sender: TObject);
begin
DBNum19Exit(DBNum19);
end;


procedure TFrmFacTotal.BtnNuevaClick(Sender: TObject);
begin
 FrmSubctas:=TFrmSubctas.create(self);
 FrmSubctas.dbserie.text :='A';  //dbserie;
    	try
    	FrmSubctas.showmodal;
    	finally
    	FrmSubctas.free;
    	end;
end;


procedure TFrmFacTotal.Edit3Exit(Sender: TObject);
begin
  if (trim(DBEDitConta2.text)<>'') and
     not (Dgeneral.Cuenta.locate('G_COD',DBEDitConta2.text,[])) then
  begin
  	Dgeneral.Cuenta.append;
	Dgeneral.Cuenta.Fieldbyname('G_COD').asstring:=DBEDitConta2.text;
	Dgeneral.Cuenta.Fieldbyname('G_DES').asstring:=Edit3.text;
	Dgeneral.Cuenta.Fieldbyname('G_NOM').asstring:=Edit3.text;
  	Dgeneral.Cuenta.Post;
  end;
end;

end.

