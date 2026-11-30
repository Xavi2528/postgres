unit AlbPlan;

interface

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, Mask, Dbnum, Grids, DBGrids, StdCtrls, ExtCtrls, DBTables, DB,
  buscar1, DBCtrls;


type
  TFrmAlbPlan = class(TForm)
    Panel2: TPanel;
    Alta: TDBEdit;
    Edit1: TEdit;
    Label1: TLabel;
    DBEdit31: TDBEdit;
    Label10: TLabel;
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    btnSalir: TSpeedButton;
    Label13: TLabel;
    btnBuscar: Tbuscar1;
    BtnCancel: TSpeedButton;
    DBEdit2: TDBEdit;
    DBEdit1: TDBEdit;
    DBEdit3: TDBEdit;
    DBEdit4: TDBEdit;
    Bevel1: TBevel;
    Label4: TLabel;
    Label6: TLabel;
    Label7: TLabel;
    Label8: TLabel;
    Label9: TLabel;
    DBEdit21: TDBEdit;
    DBEdit22: TDBEdit;
    DBEdit23: TDBEdit;
    DBEdit24: TDBEdit;
    Label11: TLabel;
    Label12: TLabel;
    Label14: TLabel;
    Label5: TLabel;
    Label15: TLabel;
    DBDES1: TDBEdit;
    DBDES2: TDBEdit;
    DBDES3: TDBEdit;
    DBDES4: TDBEdit;
    DBDES5: TDBEdit;
    DBDES6: TDBEdit;
    DBDES7: TDBEdit;
    DBDES8: TDBEdit;
    Label16: TLabel;
    DBEdit13: TDBEdit;
    DBDES9: TDBEdit;
    Label17: TLabel;
    DBEdit15: TDBEdit;
    DBDES10: TDBEdit;
    Label18: TLabel;
    DBEdit17: TDBEdit;
    DBDES11: TDBEdit;
    Label19: TLabel;
    DBEdit19: TDBEdit;
    DBDES12: TDBEdit;
    Label21: TLabel;
    Label22: TLabel;
    Label23: TLabel;
    Label24: TLabel;
    Label25: TLabel;
    Label26: TLabel;
    Label27: TLabel;
    Label28: TLabel;
    Label29: TLabel;
    Label30: TLabel;
    Label32: TLabel;
    DBEdit25: TDBEdit;
    DBEdit26: TDBEdit;
    DBEdit27: TDBEdit;
    DBEdit28: TDBEdit;
    DBEdit29: TDBEdit;
    DBEdit30: TDBEdit;
    DBEdit32: TDBEdit;
    DBEdit33: TDBEdit;
    DBEdit34: TDBEdit;
    DBEdit35: TDBEdit;
    DBEdit36: TDBEdit;
    DBEdit37: TDBEdit;
    Label33: TLabel;
    Label34: TLabel;
    DBDES13: TDBEdit;
    DBDES14: TDBEdit;
    DBDES15: TDBEdit;
    DBDES16: TDBEdit;
    DBDES17: TDBEdit;
    DBDES18: TDBEdit;
    DBDES19: TDBEdit;
    DBDES20: TDBEdit;
    DBDES21: TDBEdit;
    DBDES22: TDBEdit;
    DBDES23: TDBEdit;
    DBDES24: TDBEdit;
    Label20: TLabel;
    Label35: TLabel;
    DBEdit50: TDBEdit;
    DBDES25: TDBEdit;
    Label36: TLabel;
    Label37: TLabel;
    Label38: TLabel;
    Label39: TLabel;
    Label40: TLabel;
    Label41: TLabel;
    Label42: TLabel;
    Label43: TLabel;
    Label44: TLabel;
    Label45: TLabel;
    Label46: TLabel;
    Label47: TLabel;
    Label48: TLabel;
    DBEdit52: TDBEdit;
    DBEdit53: TDBEdit;
    DBEdit54: TDBEdit;
    DBEdit55: TDBEdit;
    DBEdit56: TDBEdit;
    DBEdit57: TDBEdit;
    DBEdit58: TDBEdit;
    DBEdit59: TDBEdit;
    DBEdit60: TDBEdit;
    DBEdit61: TDBEdit;
    DBEdit62: TDBEdit;
    DBDES26: TDBEdit;
    DBDES27: TDBEdit;
    DBDES28: TDBEdit;
    DBDES29: TDBEdit;
    DBDES30: TDBEdit;
    DBDES31: TDBEdit;
    DBDES32: TDBEdit;
    DBDES33: TDBEdit;
    DBDES34: TDBEdit;
    DBDES35: TDBEdit;
    DBDES36: TDBEdit;
    btnbuscar1: Tbuscar1;
    ALBPLAN1: TTable;
    DataAlbPlan1: TDataSource;
    DBEdit5: TDBEdit;
    BtnCopia: TSpeedButton;
    Panel8: TPanel;
    Label2: TLabel;
    Edit6: TEdit;
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit1Enter(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure DBHojaKeyPress(Sender: TObject; var Key: Char);
    procedure btnBuscarClick(Sender: TObject);
    procedure DBEdit2Exit(Sender: TObject);
    procedure btnbuscar1Click(Sender: TObject);
    procedure DBDES36Exit(Sender: TObject);
    procedure BtnCopiaClick(Sender: TObject);
    procedure Edit6Exit(Sender: TObject);
  private
    { Private declarations }
    anterior: string;
    Taula: TTable;
    Inter:Boolean;
    procedure Grabar;
   public
    { Public declarations }
  end;

var
   FrmAlbPlan: TFrmAlbPlan;
   Ctrl,buscar,lock:boolean;	{ var. que hem diu si El client està bloquejat }

implementation

{$R *.DFM}
uses  Idiomas, DataBases,Ucrear,DmAlbara, DmGeneral, Utils;


procedure TFrmAlbPlan.control(Sender: TObject);
begin
if Ctrl then
Exit;
anterior:='0';
   Ctrl:=true;
   lock:=false;
   btnBuscar.enabled:=False;
   buscar:=false;
   Taula.refresh;

   if trim(edit1.text)<>'' then
   buscar:= Taula.locate('LIN_DOC',edit1.text,[]);

   if buscar then
   begin
   Label13.Caption := 'Modificar';
        try
         Taula.edit;
     	 Panel8.visible:=False;
         except
         begin
  	 Missatge('Plantilla '+Ms(444)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
         lock:=True;
         end;
    end;
    end
	else
	begin
	 Label13.Caption := 'Alta';
	Taula.append;
	end;
end;



procedure TFrmAlbPlan.FormKeyPress(Sender: TObject; var Key: Char);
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


procedure TFrmAlbPlan.Grabar;
var
button:integer;
num:string;
begin
   button:=0;
      if (Ctrl=true) and not(lock) then
      begin
           if Inter then
   	   button:=6
           else
	   button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconexclamation);
      end;

 if Button = 6 then
 begin
    num:=Edit1.text;
           if (buscar=false) and (num='') then
    	   begin
	   AlbPlan1.Refresh;
  	   AlbPlan1.last;
    	   num:=inttostr(AlbPlan1.FieldByName('LIN_DOC').asinteger+1);
           	if length(num)>6 then
                begin
                missatge('Error '+Ms(0)+' >6',Ms(105),application,mb_ok +mb_iconHand);
	        button:=0;
                end;
           end;

        if Button= 6 then
        begin
	Label13.Caption := Ms(0)+' '+ num;
	   Alta.text:=num;
         Taula.fieldbyname('ALB_PLAN').asstring:=num;
         Taula.fieldbyname('ALB_FEC').asstring:=datetostr(date);
         Taula.post;
        end;
  end;
       if button<>6 then
       Taula.cancel;

  Taula.append;
  Ctrl:=false;
  btnBuscar.enabled:=True;
     Panel8.visible:=false;
  Edit1.text:='';
  Edit1.setfocus;
end;


procedure TFrmAlbPlan.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin

 if (ORD(key)=113) and not (Edit6.Focused) then
 begin
 	if (btnBuscar.enabled=True) then
	 btnBuscarClick(Sender)
        else
	 btnBuscar1Click(Sender);
 end;
   if ((Ord(key) = 40)) and  not ((activeControl is TDBLookupComboBox))
		and  not ((activeControl is TComboBox)) then
   perform(wm_nextdlgctl,0, 0);
   if (Ord(key) = 38) and  not ((activeControl is TDBLookupComboBox)) 
		and  not ((activeControl is TComboBox)) then
   perform(wm_nextdlgctl,1,0);
end;


procedure TFrmAlbPlan.BtnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmAlbPlan.BtnAnularClick(Sender: TObject);
begin
    if (TRIM(Edit1.text)<>'') and  (Ctrl=true)  and (buscar) then
    begin
	 if missatge('Plantilla '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
            Dmalbaran.ElabCab.refresh;
	    if Dmalbaran.ElabCab.locate('ALB_PLAN',Edit1.text,[]) then
            Missatge( Ms(113), Ms(105), Application, mb_ok+mb_iconHand)
            else
  	    Taula.Delete;
       	        Ctrl:=False;
                Edit1.text:='';
	        btnBuscar.enabled:=True;
	        Taula.append;
	 Edit1.setfocus;
         end;
    end;
end;



procedure TFrmAlbPlan.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmAlbPlan.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
ALBPLAN1.close;
 CierraData(DmAlbaran);
Action:=CaFree;
end;


procedure TFrmAlbPlan.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
  dbedit31.setfocus
 else
  Inter:=False;
end;



procedure TFrmAlbPlan.FormCreate(Sender: TObject);
begin
AbreData( TDMalbaran,DMAlbaran);
ALBPLAN1.open;
  Ctrl:=false;
     Label13.Caption := '';
     Label4.Caption :=Ms(94);
     Label33.Caption :=Ms(94);
     Label37.Caption :=Ms(94);
     Label15.Caption :=Ms(2);
     Label34.Caption :=Ms(2);
     Label36.Caption :=Ms(2);
     Label1.Caption :=Ms(0);
     Label10.Caption :=Ms(34);

  Taula :=  Dmalbaran.AlbPlan;

 BtnBuscar.Datasource:= Dmalbaran.DataAlbPlan;
 BtnBuscar.Camps.Add('+0 '+Ms(0));
 BtnBuscar.Camps.Add('+1 '+Ms(34));
 BtnBuscar.Field := Taula.Fields[2];

BtnBuscar1.Datasource:= Dgeneral.DataArt;
BtnBuscar1.Camps.Add('+0 '+Ms(0));
BtnBuscar1.Camps.Add('+1 '+Ms(83));
BtnBuscar1.Camps.Add('+2 '+Ms(34));
BtnBuscar1.Field := Dgeneral.Articulo.Fields[2];

Taula.append;
edit1.text:='';
caption:='Plantilla '+Ms(444);
end;


procedure TFrmAlbPlan.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmAlbPlan.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmAlbPlan.DBHojaKeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['1'..'2', #8]) then
key:=#0;
end;


procedure TFrmAlbPlan.btnBuscarClick(Sender: TObject);
begin
	 Taula.refresh;
	 Taula.append;
     btnbuscar.SearchBtnClick(Self);
end;



procedure TFrmAlbPlan.DBEdit2Exit(Sender: TObject);
Var
art_alb:string;
NomSpeed:TDBEDIT;
begin
          art_alb:= (Sender As TDBEDIT).Text;
  if (art_alb<>'') then
  begin
      if (not(dGeneral.articulo.Locate('ART_COD',Art_alb,[]))) then
      begin
       	Missatge(Ms(94)+' '+ art_alb+' '+ Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
	 Taula.fieldbyname( (Sender As TDBEDIT).datafield ).Asstring:='';
      	 NomSpeed := (FindComponent('DBDES'+Inttostr((Sender As TDBEDIT).tag)) as TDBEDIT);
	 Taula.fieldbyname( NomSpeed.datafield ).Asstring:='';
		(Sender As TDBEDIT).SetFocus;
        end
        else
        begin
      	 NomSpeed := (FindComponent('DBDES'+Inttostr((Sender As TDBEDIT).tag)) as TDBEDIT);
	  if Taula.fieldbyname( NomSpeed.datafield ).Asstring='' then
	  Taula.fieldbyname( NomSpeed.datafield ).Asstring:=dGeneral.articulo.fieldbyname('ART_DES').asstring;
        end;
  end;
end;



procedure TFrmAlbPlan.btnbuscar1Click(Sender: TObject);
begin
dgeneral.articulo.refresh;
  btnbuscar1.SearchBtnClick(Self);
end;


procedure TFrmAlbPlan.DBDES36Exit(Sender: TObject);
begin
grabar;
end;


procedure TFrmAlbPlan.BtnCopiaClick(Sender: TObject);
begin
if not (buscar) and (Ctrl) then
begin
panel8.visible:=True;
Edit6.setfocus;
end;
end;



procedure TFrmAlbPlan.Edit6Exit(Sender: TObject);
var
i:Integer;
begin
     if missatge('Copiar de '+caption+' '+edit6.text+'?',Ms(105),application,mb_yesno +mb_iconexclamation)=6 then
     begin
        if (Edit6.text<>'') and (Albplan1.locate('LIN_DOC',edit6.text,[])) then
        begin   {Copia la cabecera}
         dBEdit31.text:=Albplan1.fieldbyname('ALB_TIT').asstring;
      	    for i:=1 to 36 do
            begin
	    Taula.FieldByName('ALB_A'+inttostr(I)).asstring:=AlbPlan1.FieldByName('ALB_A'+inttostr(I)).asstring;
	    Taula.FieldByName('ALB_D'+inttostr(I)).asstring:=AlbPlan1.FieldByName('ALB_D'+inttostr(I)).asstring;
            end;
        	   AlbPlan1.last;
      	   Taula.FieldByName('LIN_DOC').asstring:=inttostr(AlbPlan1.FieldByName('LIN_DOC').asinteger+1);
	           edit1.text:=  Taula.FieldByName('LIN_DOC').asstring;
           Taula.post;
           Taula.Edit;
         	{Copia las líneas}
           Bases.Querycli.close;
	   Bases.QueryCli.sql.clear;
	   Bases.queryCli.sql.add('select * FROM albplanl WHERE LIN_DOC='+edit6.Text);
	   Bases.Querycli.Open;
          while  not (Bases.Querycli.eof) do
    	  begin
		 Dmalbaran.Albplanl.append;
	       for I:=0 to Bases.QueryCli.FieldCount-1 do
    	       begin
	        if uppercase(Bases.Querycli.Fields[I].FieldName)='LIN_DOC' then
	        Dmalbaran.Albplanl.Fieldbyname('LIN_DOC').asstring:=Edit1.Text
                else
	        Dmalbaran.Albplanl.Fieldbyname(Bases.Querycli.Fields[I].FieldName).asstring:=Bases.Querycli.Fields[I].asstring;
               end;
                Dmalbaran.Albplanl.post;
	        Bases.Querycli.Next;
    	  end;
             buscar:=True;
             dbedit31.setfocus;
          end;
     end;
end;


end.
