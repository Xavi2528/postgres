unit Subctas;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, utils, Dbnum, Menus, buscar1,
   EditGrid, ExtDlgs, EditConta,Variants;

type
  TFrmSubctas = class(TForm)
    Panel2: TPanel;
    Labels: TLabel;
    Editc: TEditConta;
    Alta: TDBEdit;
    PageControl1: TPageControl;
    TabFiscal: TTabSheet;
    Labcif: TLabel;
    Label23: TLabel;
    Labelp: TLabel;
    Label26: TLabel;
    Label55: TLabel;
    Labpos: TLabel;
    TabPresu: TTabSheet;
    Label68: TLabel;
    DBEdit3: TDBEdit;
    DBEdit6: TDBEdit;
    DBEdit8: TDBEdit;
    DBEdit9: TDBEdit;
    DBEdit10: TDBEdit;
    DBEdit11: TDBEdit;
    DBEdit1: TDBEdit;
    Label20: TLabel;
    DBEdit2: TDBEdit;
    dbserie: TEdit;
    Panel1: TPanel;
    BtnSalir: TSpeedButton;
    BtnBuscar: Tbuscar1;
    btnok: TSpeedButton;
    BtnCancel: TSpeedButton;
    Panel3: TPanel;
    btnRec: TSpeedButton;
    LabEn: TLabel;
    Martes: TLabel;
    Mierc: TLabel;
    Abril: TLabel;
    Mayo: TLabel;
    Label13: TLabel;
    Label12m: TLabel;
    Label16: TLabel;
    Label15: TLabel;
    Label14: TLabel;
    Label18: TLabel;
    Label17: TLabel;
    Label19: TLabel;
    DBNUM42: TDBNum;
    DBNUM41: TDBNum;
    DBNUM40: TDBNum;
    DBNUM39: TDBNum;
    DBNUM38: TDBNum;
    DBNUM37: TDBNum;
    DBNUM36: TDBNum;
    DBNUM35: TDBNum;
    DBNUM34: TDBNum;
    DBNUM33: TDBNum;
    DBNUM32: TDBNum;
    DBNUM31: TDBNum;
    Label21: TLabel;
    Label22: TLabel;
    Label27: TLabel;
    Label54: TLabel;
    Panel4: TPanel;
    Label31: TLabel;
    Panel5: TPanel;
    Label32: TLabel;
    Panel6: TPanel;
    Label33: TLabel;
    Panel7: TPanel;
    Label36: TLabel;
    Panel8: TPanel;
    Label35: TLabel;
    Panel9: TPanel;
    Label34: TLabel;
    Panel10: TPanel;
    Label42: TLabel;
    Panel11: TPanel;
    Label41: TLabel;
    Panel12: TPanel;
    Panel13: TPanel;
    Panel14: TPanel;
    Label38: TLabel;
    Panel15: TPanel;
    Label37: TLabel;
    Label40: TLabel;
    Label39: TLabel;
    Panel16: TPanel;
    LabPres: TLabel;
    Panel17: TPanel;
    LabCta: TLabel;
    Panel18: TPanel;
    LabDif: TLabel;
    Panel19: TPanel;
    Label1: TLabel;
    Panel20: TPanel;
    Label2: TLabel;
    Panel21: TPanel;
    Label3: TLabel;
    Panel22: TPanel;
    Label4: TLabel;
    Panel23: TPanel;
    Label5: TLabel;
    Panel24: TPanel;
    Label6: TLabel;
    Panel25: TPanel;
    Label7: TLabel;
    Panel26: TPanel;
    Label8: TLabel;
    Panel27: TPanel;
    Label9: TLabel;
    Panel28: TPanel;
    Label10: TLabel;
    Panel29: TPanel;
    Label11: TLabel;
    Panel30: TPanel;
    Label12: TLabel;
    Panel31: TPanel;
    tanto1: TLabel;
    Panel32: TPanel;
    tanto2: TLabel;
    Panel33: TPanel;
    tanto3: TLabel;
    Panel34: TPanel;
    tanto4: TLabel;
    Panel35: TPanel;
    tanto5: TLabel;
    Panel36: TPanel;
    tanto6: TLabel;
    Panel37: TPanel;
    tanto7: TLabel;
    Panel38: TPanel;
    tanto8: TLabel;
    Panel39: TPanel;
    tanto9: TLabel;
    Panel40: TPanel;
    tanto10: TLabel;
    Panel41: TPanel;
    tanto11: TLabel;
    Panel42: TPanel;
    tanto12: TLabel;
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure EditcEnter(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure btnOkClick(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure btnRecClick(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure DBEdit10Exit(Sender: TObject);
  private
    { Private declarations }
    Taula1: TTable;
    Inter:Boolean;
    procedure Grabar;
    procedure MostrarDada;
   public
    { Public declarations }
  end;

var
  FrmSubctas: TFrmSubctas;
  lock:boolean;	{ var. que hem diu si El client està bloquejat }
  Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses Idiomas, UCrear, DataBases, DmContab, DmGeneral, Mayor;


procedure TFrmSubctas.control(Sender: TObject);
begin
if Ctrl then
Exit;
  Taula1.refresh;
  Dmconta.saldos.Refresh;

    if editc.text='' then
    begin
    Missatge(Ms(380)+' '+Ms(389),'Error',Application, mb_ok+mb_iconstop);
    Editc.setfocus;
    Exit;
    end;
	BtnBuscar.enabled:=False;
	label68.caption:='';
        Ctrl:=true;
  	lock:=false;
		buscar:= Taula1.locate('G_COD',editc.text, []);
        if buscar then
        begin
	        try
        	Taula1.edit;
	        except
        	   begin
	  	   Missatge(Ms(0)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
        	   lock:=True;
	           end;
	        end;
	end
	else
	begin
	 label68.caption:='Alta';
	 pagecontrol1.activepage := pagecontrol1.pages[0];
         Taula1.append;
       end;

       	if Dmconta.saldos.locate('G_Clave',trim(dbserie.text+Editc.text),[]) then
    	Dmconta.saldos.edit
        else
	begin
        DMconta.saldos.append;
        Dmconta.Saldos.fieldbyname('G_SERIE').asstring:=Dbserie.Text;
        Dmconta.Saldos.fieldbyname('G_CLAVE').asstring:=Dbserie.Text+Editc.text;
        Dmconta.Saldos.fieldbyname('G_COD').asstring:=Editc.text;
        end;

	if not (Bases.Balance.locate('BAL_CTA',copy(editc.text,1,3), []))
          and not (Bases.Balance.locate('BAL_CTA',copy(editc.text,1,4), [])) then
        begin
        Missatge(Ms(375)+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconExclamation);
	BtnCancel.Click;
        end;
     	MostrarDada;     //PRESUPOST
end;



procedure TFrmSubctas.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmSubctas.Grabar;
var
button:integer;
begin
 button:=0;
      if (Ctrl) and not(lock) and (trim(dbedit3.Text)<>'') then
      begin
      if Inter then
      button:=6
      else
      button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion);
      end;

 	if Button= 6 then
        begin
             	If not buscar then
    		Taula1.FieldByName('G_cod').asstring:=Editc.text;
	         try
 		 Taula1.post;
		 Dmconta.Saldos.Post;
	         except
    	     end;
        end;
          if button<>6 then
          begin
  	  Taula1.cancel;
  	  DmConta.Saldos.Cancel;
          end;
Taula1.append;
DmConta.Saldos.Append;
Ctrl:=false;
editc.text:='';
btnBuscar.enabled:=True;
Editc.setfocus;
end;



procedure TFrmSubctas.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) and (btnBuscar.enabled=True) then
 btnBuscarClick(Sender);
	if (Ord(key) = 40) and not (activecontrol is TDBNum) then
      	perform(wm_nextdlgctl,0, 0);
  	if (Ord(key) = 38) and not (activecontrol is TDBNum)
         	and not (activecontrol.name='Editc') then
	perform(wm_nextdlgctl,1,0);
end;



procedure TFrmSubctas.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmSubctas.MostrarDada;
var
n:integer;
CAMP,pres_cta:String;
NomAct:TDBNUM;
NomSpeed,NomDif:TlABEL;
totpres,Totact,saldo:real;
t_reg:boolean;
begin
pres_cta:=copy(Editc.text,1,3);
t_reg:=False;

 with FrmSubctas do
 begin
  saldo:=0;
 labPres.Caption:='0';
 labCta.Caption:='0';
 labDif.Caption:='0';
 camp:='LIN_HAB';

 if (copy(pres_cta,1,2)='43') or (copy(pres_cta,1,2)='44') or (copy(pres_cta,1,2)='57') or (copy(pres_cta,1,1)='6')
    or (copy(pres_cta,1,3)='472') or (copy(pres_cta,1,1)='2') or (copy(pres_cta,1,1)='3')
    or (copy(pres_cta,1,2)='54') or (copy(pres_cta,1,2)='58')
    or (copy(pres_cta,1,3)='471') or (copy(pres_cta,1,3)='473') then
  camp:='LIN_DEB';

    for n:=1 to 12 do        // Col.loca el camp corresponent al camp actual
    begin
    NomSpeed :=(FindComponent('LABEL'+inttostr(n)) as TLABEL);  { Actual }

	if (copy(pres_cta,1,1)='6') or (copy(pres_cta,1,1)='7') then
        begin	    { Cuentas de 6 y 7 }
           if (n=12) and (buscar) then { Sin Apunte de REGULARIZACION }
     	   t_reg:= dmconta.diario.locate('lin_ser'+';'+'lin_tip'+';'+'lin_cta',vararrayof([dbserie.text,'10',Editc.text]),[]);

           if copy(pres_cta,1,1)='7' then
           begin
               if t_reg=True then
               Saldo:=dmconta.diario.fieldbyname('LIN_HAB').asfloat;
           end
           else
           begin
           NomSpeed.caption:= Floattostr(DmConta.Saldos.fieldbyname('LIN_DEB'+inttostr(n)).asfloat);
               if t_reg=True then
               Saldo:=dmconta.diario.fieldbyname('LIN_DEB').asfloat;
           end;
        end
        else
        begin
        NomSpeed.caption:= floattostr(DmConta.Saldos.fieldbyname(camp+inttostr(n)).asfloat);  // Demes subcomptes
            	    	{ sin Asien. Apertura }
	    if (buscar) and (dmconta.diario.locate('lin_ser'+';'+'lin_tip'+';'+'lin_cta',vararrayof([dbserie.text,'9',Editc.text]),[])) then
	    saldo:=dmconta.diario.fieldbyname(camp).asfloat;
        end;

		if (n=1) or (n=12) then
                begin
                TotAct:=strtofloat(NomSpeed.caption)-saldo;
	        NomSpeed.caption:=FloattostrF(TotAct,fffixed,12,totdec);
                   saldo:=0;
                end
                else
	        TotAct:=strtofloat(NomSpeed.caption);

      { Presupuesto }
      NomAct :=(FindComponent('DBNUM'+inttostr(30+n)) as TDBNUM);
      TotPres:=strtofloat(NomAct.Text);
	{ DIFERENCIA }
    NomDif :=(FindComponent('LABEL'+inttostr(30+n)) as TLABEL);
       if totAct-totPres<0 then
       NomDif.font.color:=clred
       else
       NomDif.font.color:=clblack;
    NomDif.Caption:=FloattostrF( totAct-totPres,fffixed,7,2);

	  { Calcul % }
          try
	   NomDif :=(FindComponent('tanto'+inttostr(n)) as TLABEL);
	   if totPres-totAct<0 then
           NomDif.Caption:=FloattostrF(  ( (totAct-totPres)*100) /(TotAct),fffixed,7,2)
           else
           NomDif.Caption:=FloattostrF(  ( (totAct-totPres)*100) /(TotPres),fffixed,7,2);
		  if strtofloat(NomDif.Caption)<0 then
		  NomDif.font.color:=clred
		  else
		  NomDif.font.color:=clblack;
          except
	   NomDif.Caption:='0';
          end;
         { Totales }
       labPres.Caption:=FloattostrF(strtofloat(labPres.caption)+TotPres,fffixed,12,totdec);
       labCta.Caption:=FloattostrF(strtofloat(labCta.caption)+TotAct,fffixed,12,totdec);
       labDif.Caption:=FloattostrF(strtofloat(labDif.caption)+(totAct-totPres),fffixed,12,totdec);
    end;

  end;
end;



procedure TFrmSubctas.EditcEnter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 pagecontrol1.activepage.SetFocus
 else
 begin
 Inter:=False;
 MostrarDada;
 end;
end;



procedure TFrmSubctas.FormCreate(Sender: TObject);
begin
   Taula1 := Dgeneral.cuenta;
   caption:=Ms(380);
   label68.caption:='';
    Tabfiscal.caption:=Ms(381);
    TabPresu.caption:=Ms(382);

        Labels.Caption := Ms(380);
        Label20.Caption := Ms(2);
        Label23.Caption := Ms(36);
        Label26.Caption := Ms(38);
    	Label55.Caption := Ms(37);
        Labelp.Caption := Ms(40);
       	LabPos.Caption := Ms(39);
        LabEn.Caption := Ms(13);
        Martes.Caption := Ms(14);
	   Mierc.Caption := Ms(15);
	   Abril.Caption := Ms(16);
	   Mayo.Caption := Ms(17);
	   Label13.Caption := Ms(18);
	   Label12m.Caption := Ms(19);
	   Label16.Caption := Ms(20);
	   Label15.Caption := Ms(21);
	   Label14.Caption := Ms(22);
	   Label18.Caption := Ms(23);
	   Label17.Caption := Ms(24);
	   Label21.Caption := uppercase(Ms(271));
    BtnCancel.Hint :=Ms(287)+' Alt-C';
    BtnBuscar.Camps.clear;
	BtnBuscar.Datasource:= DGeneral.DataCuenta;
	BtnBuscar.Camps.Add('+0 '+Ms(0));
   	BtnBuscar.Camps.Add('+1 '+Ms(36));
   	BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := Taula1.Fields[1];
end;



procedure TFrmSubctas.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
grabar;
Action:=CaFree;
FrmSubctas:=nil;
end;


procedure TFrmSubctas.btnOkClick(Sender: TObject);
begin
Inter:=True;
grabar;
end;



procedure TFrmSubctas.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmSubctas.FormActivate(Sender: TObject);
begin
Inter:=False;
Ctrl:=false;
	if dbserie.text='B' then
	panel1.color:=$00719FFF;

	if Editc.text='' then
 	begin
        Taula1.Append;
	DMconta.saldos.append;
	Editc.setfocus;
   	end
	else
        begin
	Control(Sender);
    	 pagecontrol1.activepage := pagecontrol1.pages[0];
	   dbedit3.setfocus;
        end;
end;



procedure TFrmSubctas.btnRecClick(Sender: TObject);
begin
MostrarDada;
end;


procedure TFrmSubctas.btnBuscarClick(Sender: TObject);
begin
  Taula1.refresh;
  Taula1.append;
  btnbuscar.SearchBtnClick(Self);
end;



procedure TFrmSubctas.DBEdit10Exit(Sender: TObject);
begin
Pagecontrol1.ActivePage:= pagecontrol1.pages[1]
end;


end.
