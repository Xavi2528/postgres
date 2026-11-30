unit Malbaran;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,  DBGrids, DBCGrids, IniFiles, Utils, Printers,
  Editdate, Menus, buscar1, EditGrid, Planalb, Dbnum, ImgList,Variants;

type
  TMFALBARAN = class(TForm)
    BtnSalir: TSpeedButton;
    BtnTools: TSpeedButton;
    BtnInf: TSpeedButton;
    BtnAnular: TSpeedButton;
    Panel1: TPanel;
    Panel2: TPanel;
    Label5: TLabel;
    Panel4: TPanel;
    Bevel1: TBevel;
    Bevel2: TBevel;
    Bevel3: TBevel;
    Bevel4: TBevel;
    Label7: TLabel;
    Label9: TLabel;
    Label10: TLabel;
    Bevel6: TBevel;
    lb_total1: TLabel;
    lb_total2: TLabel;
    lb_iva1: TLabel;
    lb_iva2: TLabel;
    lb_req2: TLabel;
    lb_total_req1: TLabel;
    lb_total_req2: TLabel;
    lb_total: TLabel;
    lb_tiva1: TLabel;
    lb_tiva2: TLabel;
    lb_des: TLabel;
    Edt_dto: TEdit;
    Image1: TImage;
    Label14: TLabel;
    Label8: TLabel;
    Label16: TLabel;
    MenuLinea: TPopupMenu;
    btnBuscar: Tbuscar1;
    BtnOk: TSpeedButton;
    Panel3: TPanel;
    DBSerie: TDBLookupComboBox;
    Label1: TLabel;
    Label13: TLabel;
    DbEdit1: TEditDate;
    Label2: TLabel;
    Label11: TLabel;
    Panel6: TPanel;
    Label6: TLabel;
    Edit1: TEdit;
    Gridlin: TEditGrid;
    Label4: TLabel;
    Bevel5: TBevel;
    Label18: TLabel;
    Label19: TLabel;
    Label20: TLabel;
    Label21: TLabel;
    Lb_tiva3: TLabel;
    Lb_req3: TLabel;
    lb_req1: TLabel;
    Lb_total_req3: TLabel;
    Lb_iva3: TLabel;
    Label22: TLabel;
    CargoM: TMenuItem;
    EnvasatM: TMenuItem;
    EncargoM: TMenuItem;
    Partida: TDBLookupComboBox;
    Edit2: TEdit;
    Label15: TLabel;
    DbPartida: TDBLookupComboBox;
    Dbedit3: TEdit;
    Label3: TLabel;
    btnUtils: TSpeedButton;
    Panel7: TPanel;
    Label12: TLabel;
    Cviaje: TComboBox;
    Panel8: TPanel;
    Label17: TLabel;
    Label23: TLabel;
    Label24: TLabel;
    Label25: TLabel;
    BtnRebut: TSpeedButton;
    BtnCargo: TSpeedButton;
    BtnInsert: TSpeedButton;
    BtnAnulaLin: TSpeedButton;
    BtnAlb: TSpeedButton;
    Panel5: TPanel;
    Edit3: TEdit;
    Edit4: TEdit;
    Edit5: TEdit;
    Edit6: TEdit;
    btnimp: TSpeedButton;
    ImageList2: TImageList;
    Panel9: TPanel;
    BtnCop: TSpeedButton;
    BtnCop1: TSpeedButton;

    procedure MostrarLinAlbara(num,Nserie:string;partida:boolean);
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure GridLinEnter(Sender: TObject);
    procedure GridLinKeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure DBEdit3Enter(Sender: TObject);
    procedure DBEdit3Exit(Sender: TObject);
    procedure GridLinKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Edit1Enter(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure dbedit1Exit(Sender: TObject);
    procedure dbedit1Enter(Sender: TObject);
    procedure partidaExit(Sender: TObject);
    procedure Edt_dtoExit(Sender: TObject);
    procedure Edt_dtoKeyPress(Sender: TObject; var Key: Char);
    procedure Edit1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBEdit3KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnInfClick(Sender: TObject);
    procedure BtnToolsClick(Sender: TObject);
    procedure DBEdit1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnAnulaLinClick(Sender: TObject);
    procedure BtnInsertClick(Sender: TObject);
    procedure DBSerieEnter(Sender: TObject);
    procedure GridlinGetCellAlignment(Sender: TObject; ARow, ACol: Integer;
      var HorAlignment: TAlignment; var VerAlignment: TVerticalAlignment);
    procedure GridlinGetCellColor(Sender: TObject; ARow, Acol: Integer;
      AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
    procedure GridlinBeforeEdit(Sender: TObject; col, row: Integer);
    procedure GridlinAfterEdit(Sender: TObject; col, row: Integer);
    procedure GridlinSelectCell(Sender: TObject; ACol, ARow: Integer;
      var CanSelect: Boolean);
    procedure btnBuscarClick(Sender: TObject);
    procedure CargoMClick(Sender: TObject);
    procedure MenuLineaChange(Sender: TObject; Source: TMenuItem;
      Rebuild: Boolean);
    procedure CViajeExit(Sender: TObject);
    procedure CViajeKeyPress(Sender: TObject; var Key: Char);
    procedure CViajeEnter(Sender: TObject);
    procedure BtnOkClick(Sender: TObject);
    procedure Edit2Exit(Sender: TObject);
    procedure FormShow(Sender: TObject);
    procedure btnimpClick(Sender: TObject);
    procedure btnUtilsClick(Sender: TObject);
    procedure BtnRebutClick(Sender: TObject);
    procedure DBSerieExit(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
    procedure BtnCargoClick(Sender: TObject);
    procedure BtnAlbClick(Sender: TObject);
    procedure BtnCopClick(Sender: TObject);
   private
    { Private declarations }
   suma_bru1,suma_bru2,suma_bru3,cli_dto:real;
   tar_Act,num_ant,factura,verFac,blan,art_ant,cli_tar,cli_esp:string;
    buttong:Integer;
    Maxives:TStringList;			{ s´hi guarda el tipus d'iva }
    hay_env,hay_dtot,hay_dtog,cli_req,Ini_editar,cap_correcte,Ctrl : boolean;
    rebut,buscar1,lock,cli_inc,tancant:boolean;
    DSource: TDatasource;
    NomDSource: TDatasource;
    Tlineas,Taula1,Taula:TTable;
    procedure Grabar;
    procedure GrabarLinies;
    procedure SourceCapcalera;
    procedure CalcularTotal;
    procedure GrabaMenu( ItemM : Integer);
    procedure BusquedaArt;
    procedure MostrarClient;
    procedure BorrarCalculs;
    procedure CapcaleraCorrecte;
    procedure Inicializar;
    procedure MostrarDescripcioArticle(pos:integer;AlbPartida:Boolean);
    procedure PonBmp(Grabo:Boolean);
    procedure VerFra;
    function ComprovaIva(pos:Integer):boolean;
   public
    { Public declarations }
    canDec,canMax,pvDec,pvMax,totMax:integer;
 end;

var
	MFALBARAN: TMFALBARAN;

implementation

{$R *.DFM}
uses DataBases, Idiomas, General,BorraAlb,Imprialb,
ListAlb, DmAlbara, Conalb, UtilAlba, UCrear, DmGeneral, DmContab,
EncTexto, RepStock, AlbCop, AlbCopV;

{ Activa la taula de les capcaleres i col·loca els camps de busqueda }
procedure TMFALBARAN.SourceCapcalera;
begin
{ Canvia Taula i camps del F2 Albara/fra }
BtnBuscar.Datasource:=NomDSource;
BtnBuscar.Camps.Clear;
BtnBuscar.Camps.Add('+1 Docum.');
BtnBuscar.Camps.Add('+2 Serie');
    if factura='G_ALB' then
    BtnBuscar.Camps.Add('+8 '+Ms(324));
BtnBuscar.Camps.Add('+4 '+Ms(197));
BtnBuscar.Camps.Add('+3 '+Ms(125));
BtnBuscar.Camps.Add('+5 '+Ms(203));
     if factura='G_ALB' then
     BtnBuscar.Camps.Add('+18 '+Ms(241));
BtnBuscar.Camps.Add('+9 '+Ms(330));
BtnBuscar.Field := Taula.Fields[1];
end;


  { Hem diu si la capçalera és correcte o no.
    Actualitza la var. cap_correcte }
procedure tMFALBARAN.CapcaleraCorrecte;
begin
  	cap_correcte:=True;
       if (DBEdit3.Text='') or (not(dGeneral.CLIENTES.Locate('cli_cod',DBEdit3.Text,[]))) then
       begin
            cap_correcte:=False;
        	Missatge(Ms(125)+' '+ dbedit3.text+' '+ Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
            dbedit3.SetFocus;
        end
        else
        begin
            try
                strtodate(DBEdit1.Text);
              if factura<>'G_ALB' then     { fecha Acceso contable }
	         if (Bases.Empresa.fieldbyname('G_FEI').asstring<>'') and (strtodate(Dbedit1.text)<strtodate(Bases.Empresa.fieldbyname('G_FEI').asstring))
       		    or (Bases.Empresa.fieldbyname('G_FEF').asstring<>'')
                    and (strtodate(Dbedit1.text)>strtodate(Bases.Empresa.fieldbyname('G_FEF').asstring)) then
                cap_correcte:=False;
            except
                cap_correcte:=False;
            end;
                If not cap_correcte then
                begin
                Missatge(Ms(204)+'/'+Ms(158),Ms(105), Application, mb_ok+ MB_ICONHAND);
   	        dbedit1.SetFocus;
                end;
        end;
end;


procedure TMFALBARAN.MostrarDescripcioArticle(pos:integer;AlbPartida:Boolean);
var
tiva,grupo:string;
i:integer;
trobat:boolean;
begin
Taula1.refresh;
  if (GridLin.Cells[0,pos]='') then     { Texto Libre }
  Exit;

      if length(trim(Gridlin.Cells[0,pos]))>6 then {Cod.Bar.}
      trobat:=Taula1.Locate('ART_BAR',GridLin.Cells[0,pos],[])
      else
      trobat:=Taula1.Locate('ART_COD',copy(GridLin.Cells[0,pos],1,6),[]);

         if not (trobat) or (trobat) and (Taula1.FieldByName('art_baj').asString<>'') then
     	 begin
           if not (trobat) then
           Missatge(GridLin.cells[0,pos]+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconexclamation)
           else
           Missatge(Ms(94)+' de '+Ms(498),Ms(105), Application, mb_ok+mb_iconexclamation);

           GridLin.Cells[0,pos]:=art_ant;
           Gridlin.Col:=0;
	   Gridlin.Row:=pos;
         Exit;
         end;

       Gridlin.Cells[0,pos]:=Taula1.FieldByName('art_cod').asString;
           tiva:=Taula1.FieldByName('art_iva').asString;
           Grupo:=Taula1.FieldByName('art_gru').asstring;

        if (tiva<>'') and (Bases.TIVA.Locate('G_Cod',tiva,[]) ) then
        Gridlin.Cells[7,pos]:=Bases.TIVA.FieldByName('tpci').asstring;

	if not ComprovaIva(pos) then
        Exit;

          if (Gridlin.Cells[3,pos]<>'') and (Gridlin.Cells[3,pos]<>'0') and (hay_env) then
          Gridlin.Col:=2
          else
          Gridlin.Col:=4;

          trobat:=False;

          if (cli_esp<>'') then     //Especial
          trobat:=DGeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([GridLin.Cells[0,pos],cli_esp]),[]);

          if not trobat then      //Normal
          trobat:=DGeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([GridLin.Cells[0,pos],cli_tar]),[]);

          if trobat then
          begin
                if (not cli_inc) then
    	    	Gridlin.Cells[6,pos]:=DGeneral.ARTPREU.Fieldbyname('PV'+tar_Act+'S').asstring
                else
    	    	Gridlin.Cells[6,pos]:=DGeneral.ARTPREU.Fieldbyname('PV'+tar_Act).asstring;

          Gridlin.Cells[6,pos]:=FormatNum(4,Gridlin.Cells[6,pos],pvDec,pvMax);
          Gridlin.Cells[8,pos]:='0';
              if hay_dtot then
              Gridlin.Cells[8,pos]:=DGeneral.ARTPREU.FieldByname('DTO'+tar_Act).asstring;
          end
          else
          begin
            if cli_esp=cli_tar then     //No es poden possar articles que no siguin d'aquest client
            begin
            Missatge(GridLin.cells[0,pos]+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconexclamation);
            GridLin.Cells[0,pos]:=art_ant;
            Gridlin.Col:=0;
            Exit;
            end;
          end;

          Gridlin.Cells[1,pos]:=Taula1.FieldByName('ART_DES').AsString;
          Gridlin.Cells[3,pos]:=Taula1.FieldByName('ART_CENV').AsString;

                if (hay_dtog) and (dGeneral.CliGru.locate('G_Gru'+';'+'G_Cli',vararrayof([Grupo,DBEdit3.Text]),[]))
                   and (dGeneral.Cligru.FieldByname('G_dto').Asstring<>'') then
                 begin
                     if Gridlin.Cells[8,pos]='' then
                     Gridlin.Cells[8,pos]:= '0';
                 Gridlin.Cells[8,pos]:= IntTostr( strtoInt(Gridlin.Cells[8,pos])+dGeneral.Cligru.FieldByname('G_dto').AsInteger);
                 end;

                if not (ALbPartida)
                 and (factura='G_ALB') then { sólo cuando se añaden lineas nuevas }
                begin
                Gridlin.Cells[10,pos]:=Taula1.Fieldbyname('ART_CAR').Asstring+Taula1.Fieldbyname('ART_ENV').Asstring+
       		   	Taula1.Fieldbyname('ART_ENC').Asstring;
   		Gridlin.Cells[11,pos]:=Taula1.Fieldbyname('ART_PROD').Asstring;
   		Gridlin.Cells[12,pos]:=Taula1.Fieldbyname('ART_ALM').Asstring;
                end;
                    for I:=2 to 9 do
                    begin
	            if Gridlin.Cells[i,pos]='' then
    	            Gridlin.Cells[i,pos]:='0';
        	    end;
end;


function TMFALBARAN.ComprovaIva(pos:Integer):Boolean;
Var
bus_iva:boolean;
I:Integer;
begin
     if (Gridlin.Cells[7,pos]<>'')
          and (Bases.TIVA.Locate('TPCI',Gridlin.Cells[7,pos],[]) )
          and (Bases.Gserie.fieldbyname('G_Iva').asBoolean) then
       	   Gridlin.Cells[7,pos]:= Bases.TIVA.FieldByName('tpci').asstring
           else
	   Gridlin.Cells[7,pos]:= '0';
		           Result:=True;
                           bus_iva:=False;
               if MaxIves.Count=0 then
               MaxIves.add(Gridlin.Cells[7,pos])
               else
               begin
            	for i:=0 to MaxIves.count-1 do
	        begin
                    if MaxIves.strings[i]=Gridlin.Cells[7,pos] then
                    bus_iva:=True;
                    end;
                        if not(Bus_iva) and (MaxIves.count=3) then
                        begin
	               	Missatge(Ms(123),Ms(105), Application, mb_ok+mb_iconHand);
          	        Gridlin.Cells[0,pos]:='';
			Gridlin.Cells[1,pos]:='';
			Gridlin.Cells[7,pos]:='';
           		Gridlin.Cells[9,pos]:='';
                        Gridlin.col:=0;
                        Result:=False;
                        exit;
                        end
                        else
	                if not(bus_iva) and (MaxIves.count<3) then
        	        MaxIves.add(Gridlin.Cells[7,pos]);
               end;
end;


procedure TMFALBARAN.GrabarLinies;
var
numc,num_lin,i : integer;
art_alb,clave:string;
aQRepSt:TQRepSt;
begin
  Clave:= dbSerie.Text + Trim(Edit1.Text);

if (hay_st) and (buscar1) then   { Control Stock 09/05/2003 }
StLinea(Clave,'',Tlineas);    { MODIFICA , Suma la quantitat anterior }

    with Gridlin do
    begin
    numc:=1;
	      if factura='G_ALB' then
              begin
              Dmalbaran.Cargos.refresh;
              Dmalbaran.Cargos.Locate('Lin_clave',Clave,[]);
	      Taula.locate( 'Alb_clave', Clave,[]);
              end;
        Tlineas.refresh;
  	Tlineas.Locate('Lin_clave',Clave,[]);
           	i:=1;
    	        num_lin:=1;
            while i <= RowCount-1 do
            begin
            	if (Cells[1,i]<>'') then   {mira la descripcion}
                begin
                    if (Tlineas.FieldByName('LIN_CLAVE').ASString<>Clave)
	                    or (Tlineas.EOF) then
                    begin
          	    Tlineas.append;
                    Tlineas.FieldByName('LIN_DOC').AsString := Edit1.Text;
	            Tlineas.FieldByName('LIN_CLAVE').AsString := clave;
                    end
                    else
          	        Tlineas.Edit;
                    Tlineas.FieldByName('LIN_SERIE').AsString := dbserie.Text;
                    Tlineas.FieldByName('LIN_VIA').AsString := cviaje.Text;
    	            Tlineas.FieldByName('LIN_NUM').AsInteger := num_lin;
                    Tlineas.FieldByName('LIN_ART').AsString := Cells[0,i];
            	    Tlineas.FieldByName('LIN_DES').AsString := Cells[1,i];
                    Tlineas.FieldByName('LIN_EN1').AsString := Cells[3,i];
	     	    Tlineas.FieldByName('LIN_UNI').AsString := Cells[2,i];
                    Tlineas.FieldByName('LIN_CAN').AsString := Cells[4,i];
	     	    Tlineas.FieldByName('LIN_DEV').AsString := Cells[5,i];
    	            Tlineas.FieldByName('LIN_PRE').AsString := Cells[6,i];
       		    Tlineas.FieldByName('LIN_IVA').AsString := Cells[7,i];
            	    Tlineas.FieldByName('LIN_DTO').AsString := Cells[8,i];
                    Tlineas.FieldByName('LIN_IMP').AsString := Cells[9,i];
		    Tlineas.FieldByName('LIN_FEC').AsString := DBEDit1.Text;
                    Tlineas.FieldByName('LIN_CLI').AsString := dbedit3.Text;
                    Tlineas.FieldByName('LIN_LOT').AsString:=Cells[20,i];


	       	   if factura='G_ALB' then  {Albarans}
                   begin
                    Tlineas.Fieldbyname('LIN_GRU1').Asstring:=Cells[11,i];
                    Tlineas.Fieldbyname('LIN_RUT').Asstring:=Taula.FieldByName('ALB_RUTA').AsString;
                    Tlineas.Fieldbyname('LIN_ABO').Asstring:=Taula.FieldByName('ALB_ABO').AsString;
                    Tlineas.Fieldbyname('LIN_VEH').Asstring:=Taula.FieldByName('ALB_VEH').AsString;
                    Tlineas.Fieldbyname('lin_ALM').Asstring:=Cells[12,i];
                    Tlineas.Fieldbyname('LIN_CAR').Asstring:=Copy(Cells[10,i],1,1);
                    Tlineas.Fieldbyname('LIN_ENV').Asstring:=Copy(Cells[10,i],2,1);
                    Tlineas.Fieldbyname('LIN_ENC').Asstring:=Copy(Cells[10,i],3,1);
		    Tlineas.FieldByName('LIN_ARTP').AsString :='';
                    Tlineas.FieldByName('LIN_ST').AsBoolean:=False;
                    Tlineas.Fieldbyname('lin_cfab').Asstring:=Cells[17,i];
		    Tlineas.Fieldbyname('lin_mod').Asstring:=Cells[18,i];

	      	     if (Cells[0,i]<>'') and  (Taula1.Locate('ART_COD',Cells[0,i],[])) then
                     begin
		     Tlineas.FieldByName('LIN_ARTP').AsString := Taula1.fieldbyname('art_codp').asstring;
                     Tlineas.FieldByName('LIN_ST').AsBoolean:=Taula1.fieldbyname('art_std').asBoolean;
                     end;
	            	if (Cells[13,i]<>'') then  {Encarrec amb Texte}
                        begin
                	    if (Dmalbaran.Cargos.FieldByName('LIN_CLAVE').ASString<>Clave)
		               or (Dmalbaran.Cargos.EOF) or (Buscar1=False) then
	                    begin
                            Dmalbaran.Cargos.append;
        	            Dmalbaran.Cargos.FieldByName('LIN_DOC').AsString := Edit1.Text;
	                    Dmalbaran.Cargos.FieldByName('LIN_SERIE').AsString := dbserie.Text;
                            Dmalbaran.Cargos.FieldByName('LIN_CLAVE').AsString := clave;
                	    end
        	            else
	          	      Dmalbaran.Cargos.Edit;
                        Dmalbaran.Cargos.FieldByName('LIN_NUM').AsInteger := numc;
                    	Dmalbaran.Cargos.FieldByName('LIN_ART').AsString := Cells[0,i];
            	    	Dmalbaran.Cargos.FieldByName('LIN_DES').AsString := Cells[1,i];
                    	Dmalbaran.Cargos.FieldByName('LIN_CAN').AsString := Cells[4,i];
           	    	Dmalbaran.Cargos.FieldByName('LIN_TIT').AsString := Cells[13,i];
           	    	Dmalbaran.Cargos.FieldByName('LIN_DES1').AsString := Cells[14,i];
            	    	Dmalbaran.Cargos.FieldByName('LIN_DES2').AsString := Cells[15,i];
            	    	Dmalbaran.Cargos.FieldByName('LIN_DES3').AsString := Cells[16,i];
			Dmalbaran.Cargos.FieldByName('LIN_FEC').AsString := DBEDit1.Text;
	                Dmalbaran.Cargos.FieldByName('LIN_CLI').AsString := dbedit3.Text;
                        Dmalbaran.Cargos.Post;
                        Dmalbaran.Cargos.Next;
                        Tlineas.Fieldbyname('LIN_ENC').Asstring:='S';
                        Tlineas.FieldByName('LIN_NUMC').AsInteger := numc;
		        	    numc:=numc+1;
	                end	//FI Encarrecs
                        else
                        Tlineas.FieldByName('LIN_NUMC').AsString:='';
               	   end;		//FI Albarans
	    	Tlineas.FieldByName('LIN_TEX').AsString :=blan;
 	                try
		    	Tlineas.post;
        	        except
                       	Missatge(Ms(53), Ms(105), Application, mb_ok+mb_iconHand);
		    	Tlineas.post;
            	        end;
        	    num_lin:=num_lin+1;
	           Tlineas.Next;
            	end;
			i:=i+1;
         	end;
	     (* Si hi han més linies al fitxer dels que s'han grabat eliminen *)
             if buscar1 = True then
             begin
	           while (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave)
              	      and (Tlineas.FieldByName('LIN_NUM').asinteger>=num_lin) do
	    	   begin
                   Tlineas.Delete;
    	           end;

	       	   if factura='G_ALB' then  {Encarrec amb Texte}
                   begin
		         while (Dmalbaran.Cargos.FieldByName('LIN_CLAVE').AsString = Clave)
        	      	   and (Dmalbaran.Cargos.FieldByName('LIN_NUM').asinteger>=numc) do
	            	 Dmalbaran.Cargos.Delete;
                   end;
             end;
        end;

if hay_st then    { Control Stock 09/05/2003 }
begin
StLinea(Clave,'S',Tlineas);    {Resta del Stock}

   Bases.ALBTMP.close;     { Avisa dels articles Mínim i amb negatiu }
   Bases.ALBTMP.EmptyTable;
   Bases.ALBTMP.Open;
  	Tlineas.Locate('Lin_clave',Clave,[]);
      while (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave) and not (Tlineas.eof) do
      begin
      art_alb:=Tlineas.fieldbyname('LIN_ART').asstring;
         if (art_alb<>'') and (Tlineas.fieldbyname('LIN_ALM').asstring<>'')
             and (dgeneral.ArtSt.locate('art_cod'+';'+'art_alm',vararrayof([art_alb,Tlineas.fieldbyname('LIN_ALM').asstring]),[])) then
         begin
            	Dgeneral.ARTICULO.locate('ART_COD',art_Alb,[]);
            if (dgeneral.ArtSt.fieldbyname('ART_ST').asfloat<0)
               or (dgeneral.ArtSt.fieldbyname('ART_ST').asfloat<dgeneral.ARTICULO.fieldbyname('ART_MIN').asfloat) Then
            begin
             Bases.ALBTMP.Append;
             Bases.ALBTMP.fieldbyname('LIN_ART').asstring:=art_alb;
             Bases.ALBTMP.fieldbyname('LIN_DES').asstring:=Tlineas.fieldbyname('LIN_DES').asstring;
             Bases.ALBTMP.fieldbyname('LIN_CAN').asFloat:=dgeneral.ARTST.fieldbyname('ART_ST').asfloat;
             Bases.ALBTMP.fieldbyname('LIN_CAN2').asFloat:=dgeneral.ARTICULO.fieldbyname('ART_MIN').asfloat;
             Bases.ALBTMP.fieldbyname('LIN_DES1').asString:= dgeneral.ARTST.fieldbyname('nomalb').asstring;
             Bases.ALBTMP.Post;
            end;
         end;
             Tlineas.next;
      end;
          Bases.ALBTMP.First;
            if not Bases.ALBTMP.eof then  {fa el llistat}
            begin
            aQRepSt:=TQRepSt.Create(nil);
            aQRepSt.QRLabel5.Caption:=nom_act;
            aQRepSt.QRLabel4.Caption:=Ms(34);
            aQRepSt.QRLabel12.Caption:=Ms(341);
            aQRepSt.QRLabel3.Caption:=Ms(72);
            aQRepSt.Preview; //per Pantalla
            aQRepSt.free;
            application.ProcessMessages;
            end;
end;    {Fi stock}

end;



procedure TMFALBARAN.Grabar;
var
nl,num_alb:integer;
Hay_alb,hay_lineas:boolean;
begin
buttong:=0;
hay_lineas:=false;
        hay_alb:=False;
    for  nl:=1 to Gridlin.RowCount-1 do
    begin
    if Gridlin.Cells[1,nl]<>'' then
    hay_lineas:=true;
    end;

  // Si no está bloqueado o Ctrl=true o hay lineas, realiza la pregunta
      if not(lock) and (ctrl=true) and (hay_lineas) and (btnOk.Enabled) then
      buttong:=missatge(Ms(107),Ms(105),application,mb_yesno +MB_ICONQUESTION);

 num_alb:=0;
CalcularTotal;
        if (buttong = 6) then
        begin
	    if not buscar1 then
            begin
                if (edit1.text='') or  (copy(edit1.text,1,1)='0') then
                begin
	               Bases.Gserie.Refresh;
        	       Bases.Gserie.locate( 'G_cod', Dbserie.Text,[]);
		       num_alb:=Bases.Gserie.Fieldbyname(factura).asInteger+1;
        	       Edit1.Text:= trim( inttostr(num_alb));
                end
                else
                hay_alb:=True;	//que no grabe el nº en la serie

    	        Label4.Caption := Ms(288)+' '+ Edit1.text;
                num_ant:= Edit1.text;
               	Taula.FieldByName('ALB_NUM').asString:= Edit1.Text;
            	Taula.FieldByName('alb_SERIE').asstring:=dbSerie.Text;
            	Taula.FieldByName('alb_clave').asstring:=dbSerie.Text+Edit1.Text;
            end;
      		Taula.FieldByName('alb_cli').AsString := dbedit3.Text;
		Taula.FieldByName('alb_fec').AsString := DBedit1.Text;
    		Taula.FieldByName('alb_VIA').AsString := cviaje.Text;
                Taula.FieldByName('ALB_TIP').AsBoolean := cli_inc;
           	Taula.FieldByName('ALB_PTS').AsString := lb_total.caption;
            	Taula.FieldByName('ALB_DTO').asstring := edt_dto.text;
           	Taula.FieldByName('ALB_BIM1').AsString := lb_total1.Caption ;
           	Taula.FieldByName('ALB_BIM2').AsString := label21.caption;
           	Taula.FieldByName('ALB_BIM3').AsString := lb_total2.caption;
                Taula.FieldByName('ALB_BRU1').AsFloat := suma_bru1;
           	Taula.FieldByName('ALB_BRU2').AsFloat := suma_bru2;
           	Taula.FieldByName('ALB_BRU3').AsFloat := suma_bru3;
           	Taula.FieldByName('ALB_IVA1').AsString := lb_iva1.caption;
           	Taula.FieldByName('ALB_IVA2').AsString := lb_iva2.caption;
                Taula.FieldByName('ALB_IVA3').AsString := lb_iva3.caption;
                Taula.FieldByName('ALB_TIVA1').AsString := lb_tiva1.caption;
           	Taula.FieldByName('ALB_TIVA2').AsString := lb_tiva2.caption;
           	Taula.FieldByName('ALB_TIVA3').AsString := lb_tiva3.caption;
           	Taula.FieldByName('ALB_REQ1').AsString := lb_total_req1.caption;
           	Taula.FieldByName('ALB_REQ2').AsString := lb_total_req2.caption;
           	Taula.FieldByName('ALB_REQ3').AsString := lb_total_req3.caption;
                Taula.FieldByName('ALB_TREQ1').AsString := lb_req1.caption;
           	Taula.FieldByName('ALB_TREQ2').AsString := lb_req2.caption;
           	Taula.FieldByName('ALB_TREQ3').AsString := lb_req3.caption;
           	Taula.FieldByName('ALB_DES').AsString := lb_des.caption;

                if (factura='G_ALB') then
                begin
        	Taula.FieldByName('ALB_BLAN').AsString := blan;
    	          if Taula.FieldByName('ALB_ABO').AsString ='' then
        	  Taula.FieldByName('ALB_ABO').AsString :=DBedit1.Text;
            	end
                else
                begin		{Factura, crear o no el recibo}
	            if rebut then
		    Taula.fieldbyname('ALB_ST').asstring:='S'
                    else
		    Taula.fieldbyname('ALB_ST').asstring:='';
                end;
                Taula.Post;

             	    if not (buscar1) and not (hay_alb) then
                    begin
    	            Bases.Gserie.locate( 'G_cod', Dbserie.Text,[]);
	    	    Bases.Gserie.Edit;
    	   	    Bases.Gserie.Fieldbyname(factura).asInteger:=num_alb;
	            Bases.Gserie.Post;
                    end;

	              if (factura='G_FAC') then
	              CreaPAgo(Taula,DMalbaran.Facrec,'','');

                      if (factura='G_ALB') then   // si el client te S crea cobrament
                      CreaAlbC(Taula,Dmalbaran.AlbPag,buscar1);

            GrabarLinies;
               if Bases.Acceso.fieldbyname('Em_imp').asBoolean then
               try	//IMPRIME alb/fac.
                 if (factura='G_FAC') then
                 Dmalbaran.ImprimeAlb(Taula.FieldByName('alb_clave').asstring,NomDSource,'','4')
                 else
                 Dmalbaran.ImprimeAlb(Taula.FieldByName('alb_clave').asstring,NomDSource,'','2');
               except
	       Missatge( 'Imprimir '+Caption,Ms(231),Application, mb_ok+mb_iconHand);
               end;
        end;
          if buttong<>6 then
          Taula.Cancel;

    DBEdit3.OnExit:=nil;
    DBEdit1.OnExit:=nil;
    Panel3.enabled:=true;
    Btninf.enabled:=True;
    Dbserie.Enabled:=True;
    Dbserie.setfocus;
end;


procedure TMFALBARAN.MostrarLinAlbara(num,Nserie:string;partida:boolean);
var
i:integer;
clave:string;
hay_lin:boolean;
begin
Clave:= Nserie + Trim(num);

    Tlineas.refresh;
    Tlineas.Locate('Lin_clave',Clave,[]);
	    i:=1;
    while not(Tlineas.eof) and (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave) do
    begin
       with GridLin do
       begin
       hay_lin:=True;

           if (partida) then
           begin
             if (Tlineas.FieldByName('lin_car').asString='S')
                or (Tlineas.FieldByName('lin_enc').asstring='S')
	        or (Tlineas.FieldByName('LIN_ART').AsString='') then
           hay_lin:=False; {No copia ni el cargo ni encargo}
           end;

         if (Tlineas.FieldByName('LIN_DES').AsString<>'')
	 	and (hay_lin) then
         begin
	      Cells[0,i]:=Tlineas.FieldByName('LIN_ART').AsString;
	      Cells[1,i]:=Tlineas.FieldByName('LIN_DES').AsString;

                  if factura='G_ALB' Then
                  begin
                  Cells[10,i]:=Tlineas.Fieldbyname('LIN_CAR').Asstring+Tlineas.Fieldbyname('LIN_ENV').Asstring+
	       	 	Tlineas.Fieldbyname('LIN_ENC').Asstring;
		   Cells[11,i]:=Tlineas.Fieldbyname('LIN_GRU1').Asstring;
		   Cells[12,i]:=Tlineas.Fieldbyname('lin_ALM').Asstring;
		   Cells[17,i]:=Tlineas.Fieldbyname('lin_cfab').Asstring;
		   Cells[18,i]:=Tlineas.Fieldbyname('lin_mod').Asstring;

                   	{ Encarrecs amb Texte }
		         if (Tlineas.FieldByName('LIN_NUMC').AsString<>'')
                             and (Dmalbaran.Cargos.locate('LIN_CLAVE'+';'+'LIN_NUM',vararrayof([Clave,Tlineas.FieldByName('LIN_NUMC').AsString]),[])) then
                        begin
                        Cells[13,i]:=Dmalbaran.Cargos.FieldByName('LIN_TIT').AsString;
                        Cells[14,i]:=Dmalbaran.Cargos.FieldByName('LIN_DES1').AsString;
                        Cells[15,i]:=Dmalbaran.Cargos.FieldByName('LIN_DES2').AsString;
                        Cells[16,i]:=Dmalbaran.Cargos.FieldByName('LIN_DES3').AsString;
                        end;
                  end;

                  if (Tlineas.FieldByName('LIN_ART').AsString<>'') then
                  begin
	              Taula1.Locate('art_cod',Cells[0,i],[]);
		  Cells[1,i]:=Taula1.FieldByname('ART_DES').asstring;
                  end;
              	  Cells[4,i]:=Tlineas.FieldByName('LIN_CAN').AsString;
             	  Cells[3,i]:=Tlineas.FieldByName('LIN_EN1').AsString;
   	          Cells[2,i]:=Tlineas.FieldByName('LIN_UNI').AsString;
           	       if not(partida) then
                       begin
             	    	Cells[5,i]:=Tlineas.FieldByName('LIN_DEV').AsString;
   	               	Cells[6,i]:=Tlineas.FieldByName('LIN_PRE').AsString;
                    	Cells[8,i]:=Tlineas.FieldByName('LIN_DTO').AsString;
                    	Cells[7,i]:=Tlineas.FieldByName('LIN_IVA').AsString;
                    	Cells[9,i]:=Tlineas.FieldByName('LIN_imp').AsString;
                    	Cells[20,i]:=Tlineas.FieldByName('LIN_LOT').AsString;
                  	end
                   	else
                       begin       { Albarà  de Partida }
                       Cells[5,i]:='0';
  	                MostrarDescripcioArticle(i,True);
                       end;
			 i:=i+1;
    	                RowCount := RowCount +1;
               	  end;
          end;
              Tlineas.Next;
         end;
   	CalcularTotal;
    if GridLin.RowCount>2 then
    GridLin.RowCount := GridLin.RowCount - 1;
end;


{ Posa tots els càlculs del albrà a 0 }
procedure TMFALBARAN.BorrarCalculs;
begin
        label19.caption:='0';
        label18.caption:='0';
        label20.caption:='0';
        label21.caption:='0';
    	lb_total1.caption:='0';
      lb_total2.caption:='0';
      lb_iva1.caption:='0';
      lb_iva2.caption:='0';
      lb_iva3.caption:='0';
      lb_req1.caption:='0';
      lb_req2.caption:='0';
      lb_req3.caption:='0';
      lb_total_req1.caption:='0';
      lb_total_req2.caption:='0';
      lb_des.Caption:='0';
      lb_total.Caption := '0';
end;


{ Fa i mostra tots els càlculs del albarà. (Iva, Dto, Total ) }
procedure TMFALBARAN.CalcularTotal;
var
    I,lm:integer;
    calcul,des:real;
    total_bru1,total_bru2,total_bru3:real;
    total_pts1,total_pts2,total_pts3:real;
    total_req1,total_req2,total_req3,total_iva1,total_iva2,total_iva3:real;
    encon:boolean;
begin
    suma_bru1:=0;
    suma_bru2:=0;
    suma_bru3:=0;
    total_req1:=0;
    total_req2:=0;
    total_req3:=0;
    total_iva1:=0;
    total_iva2:=0;
    total_iva3:=0;
   with GridLin do
   begin
     	 for I:=1 to RowCount-1 do
         begin
          if Cells[9,i]<>'' then
          begin
            Cells[4,i]:= FormatNum(2,Cells[4,i],canDec,canMax);
            Cells[5,i]:= FormatNum(3,Cells[5,i],canDec,canMax);
            Cells[6,i]:= FormatNum(4,Cells[6,i],pvDec,pvMax);
            Cells[8,i]:= FormatNum(6,Cells[8,i],0,2);

            calcul := strtofloat(Cells[4,i]) - strtofloat(Cells[5,i]);
            calcul := calcul * strtofloat(Cells[6,i]);
            calcul := calcul - (calcul * ((strtofloat(Cells[8,i]) / 100)));
	    Cells[9,i]:= FormatNum(7,Floattostr(calcul),totDec,totMax);

               encon:=false;
	       Lm:=0;
		     while (Lm<=MaxIves.Count-1) and not (encon)  do
		     begin
	 	  	   if (Gridlin.Cells[7,i]=MaxIves.strings[Lm]) then
	 		   encon:=true
	 		   else
			   INC(Lm);
		     end;

            	   	if (not encon) and  (MaxIves.Count<3)  then
                        begin
                        MaxIves.Add(Gridlin.Cells[7,i]);
                        Lm:=MaxIves.Count-1;
                        end;

		     	    case Lm of
	    	     	   	  0:	suma_bru1:= suma_bru1 + strtofloat(Cells[9,i]);
		       	   	  1:	suma_bru2:= suma_bru2 + strtofloat(Cells[9,i]);
		            	  2:	suma_bru3:= suma_bru3 + strtofloat(Cells[9,i]);
        		    end;
	           end;
 	     end;					//For
	        total_bru1 :=Suma_bru1;
	        total_bru2 :=suma_bru2;
        	total_bru3 :=suma_bru3;

            if (cli_inc) then
	    begin
	       for I:=0 to MaxIves.Count-1 do
	       begin
		 case I of
   		 0: total_bru1 := ((total_bru1 / (100 + strtofloat(MaxIves.strings[I]))*100));
		 1: total_bru2 := ((total_bru2 / (100 + strtofloat(MaxIves.strings[I]))*100));
                 2: total_bru3 := ((total_bru3 / (100 + strtofloat(MaxIves.strings[I]))*100));
                 end;
               end;
            total_bru1 :=strtoFloat(FormatNum(7,Floattostr(total_bru1),totDec,totMax));
            total_bru2 :=strtoFloat(FormatNum(7,Floattostr(total_bru2),totDec,totMax));
            total_bru3 :=strtoFloat(FormatNum(7,Floattostr(total_bru3),totDec,totMax));
	    end;

      	if edt_dto.text <> '0.0' then
        begin
           if edt_dto.text='' then
           cli_dto:=0.0
           else
           cli_dto := strtofloat(edt_dto.text);
        end;
        edt_dto.text:= floattostr(cli_dto);
        total_pts1 := total_bru1 - ( total_bru1 * (cli_dto / 100));
        total_pts2 := total_bru2 - ( total_bru2 * (cli_dto / 100));
        total_pts3 := total_bru3 - ( total_bru3 * (cli_dto / 100));
        total_pts1 :=strtoFloat(FormatNum(7,Floattostr(total_pts1),totDec,totMax));
        total_pts2 :=strtoFloat(FormatNum(7,Floattostr(total_pts2),totDec,totMax));
        total_pts3 :=strtoFloat(FormatNum(7,Floattostr(total_pts3),totDec,totMax));

        if (MaxIves.Count >= 1) then
        begin
   	    Total_iva1 := (total_pts1 * (strtofloat(MaxIves.strings[0]) /100));
		lb_tiva1.Caption:= MaxIves.strings[0];
	   if Bases.TIVA.Locate('TPCI',MaxIves.strings[0],[]) then
	   lb_req1.Caption:=Bases.TIVA.fieldByName('TPCR').asString;
        end;
        if (MaxIves.Count >= 2) then
        begin
   	    Total_iva2 := (total_pts2 * (strtofloat(MaxIves.strings[1]) /100));
		lb_tiva2.Caption:= MaxIves.strings[1];
	    if Bases.TIVA.Locate('TPCI',MaxIves.strings[1],[]) then
	    lb_req2.Caption:=Bases.TIVA.fieldByName('TPCR').asString;
        end;
        if (MaxIves.Count = 3) then
        begin
   	    Total_iva3 := (total_pts3 * (strtofloat(MaxIves.strings[2]) /100));
		lb_tiva3.Caption:= MaxIves.strings[2];
	    if Bases.TIVA.Locate('TPCI',MaxIves.strings[2] ,[]) then
	    lb_req3.Caption:=Bases.TIVA.fieldByName('TPCR').asString;
        end;
    if cli_req  then
    begin
  	total_req1 := total_pts1 * ( strtofloat(lb_req1.Caption)/100);
    total_req1:=strtofloat( FormatNum(7,floattostr(total_req1),totDec,totMax));
   	total_req2 := total_pts2 * ( strtofloat( lb_req2.Caption)/ 100);
    total_req2:=strtofloat( FormatNum(7,floattostr(total_req2),totDec,totMax));
   	total_req3 := total_pts3 * ( strtofloat( lb_req3.Caption)/ 100);
    total_req3:=strtofloat( FormatNum(7,floattostr(total_req3),totDec,totMax));
    end;
        total_iva1:=strtofloat( FormatNum(7,floattostr(total_iva1),totDec,totMax));
	total_iva2:=strtofloat( FormatNum(7,floattostr(total_iva2),totDec,totMax));
    	total_iva3:=strtofloat( FormatNum(7,floattostr(total_iva3),totDec,totMax));

            { Displaya los Calculos }
    Label19.Caption:= FloattostrF( Suma_bru1,ffFixed, 12, totDec);
    Label18.Caption:= FloattostrF( suma_bru2,ffFixed, 12, totDec);
    Label20.Caption:= FloattostrF( suma_bru3,ffFixed, 12, totDec);
  des := ((total_bru1 + total_bru2 + total_bru3 ) * cli_dto) / 100;
    lb_des.Caption := FloattostrF(des,ffFixed, 12, totDec);

    lb_total1.caption:=FloattostrF(total_pts1,ffFixed, 12, totDec);
    Label21.caption:=FloattostrF(total_pts2,ffFixed, 12, totDec);
    lb_total2.caption:=FloattostrF(total_pts3,ffFixed, 12, totDec);
    lb_des.caption:=FormatNum(7,Floattostr(des),totDec,totMax);

    lb_iva1.caption:= FloattostrF(total_iva1,ffFixed, 12, totDec);
    lb_iva2.caption:=FloattostrF(total_iva2,ffFixed, 12, totDec);
    lb_iva3.caption:=FloattostrF(total_iva3,ffFixed, 12, totDec);

    lb_total_req1.caption:= FloattostrF(total_req1,ffFixed, 12, totDec);
    lb_total_req2.caption:=FloattostrF(total_req2,ffFixed, 12, totDec);
    lb_total_req3.caption:=FloattostrF(total_req3,ffFixed, 12, totDec);

    lb_total.Caption :=  FloattostrF( total_pts1 + total_pts2 + total_pts3 + total_iva1 + total_iva2 + total_iva3 +
    total_req1 + total_req2 + total_req3,ffFixed, 12, totDec );
    end;
end;


procedure TMFALBARAN.MostrarClient;
var
peri1,peri2:variant;
enc:boolean;
begin
       if (DBEdit3.Text<>'') and dGeneral.CLIENTES.Locate('CLI_COD',DBEdit3.text,[]) then
        begin
        enc:=False;
            Edit3.Text:=dGeneral.CLIENTES.FieldByName('CLI_RAZ').asstring;
            Edit4.Text:=dGeneral.CLIENTES.FieldByName('CLI_DOM').asstring;
            Edit5.Text:=dGeneral.CLIENTES.FieldByName('CLI_DNI').asstring;
            Edit6.Text:=dGeneral.CLIENTES.FieldByName('CLI_TE1').asstring;

            if not buscar1 then
            Begin
           edt_dto.text := dGeneral.CLIENTES.FieldByName('CLI_DTO').asSTRING;
            Taula.FieldByName('ALB_RUTA').AssTring:= dGeneral.CLIENTES.FieldByName('CLI_RUT').asstring;
	    Taula.FieldByName('ALB_PAGO').AssTring:= dGeneral.CLIENTES.FieldByName('CLI_FOR').asstring;
            Taula.FieldByName('ALB_VEH').AssTring:= dGeneral.CLIENTES.FieldByName('CLI_VEH').asstring;
    	    Taula.FieldByName('ALB_COM').AssTring:= dGeneral.CLIENTES.FieldByName('CLI_REP').asstring;
	    Taula.FieldByName('ALB_REP').AssTring:= dGeneral.CLIENTES.FieldByName('CLI_REPR').asstring;
            end;
            cli_req := dGeneral.CLIENTES.FieldByName('CLI_REQ').asBoolean;
            cli_inc := dGeneral.CLIENTES.FieldByName('CLI_INC').asBoolean;
            cli_tar := dGeneral.CLIENTES.FieldByName('CLI_tar').asstring;
            cli_esp := dGeneral.CLIENTES.FieldByName('CLI_ESP').asstring;
	    blan:=dGeneral.CLIENTES.FieldByName('cli_Blan').AsString;
            hay_dtot := dGeneral.CLIENTES.FieldByName('CLI_DTOT').asBoolean;
            hay_dtog := dGeneral.CLIENTES.FieldByName('CLI_DTOG').asBoolean;
	    rebut:=dGeneral.Clientes.fieldbyname('cli_reb').asBoolean;

            if (buscar1=False) and (factura='G_ALB') then
            begin
            Partida.KeyValue:=DayofWeek(strTodate(dbedit1.text)-1);

	      if dGeneral.CLIENTES.FieldByName('CLI_FES').asString=inttostr(dayofweek(strtodate(DbEdit1.text)-1)) then
              begin
	        if Missatge(Edit3.text+' '+Ms(232)+' Continuar ?',Label11.caption ,Application,mb_yesno +mb_iconHand+mb_defbutton2)<>6 then
                enc:=True;      	// Dia Festiu
	      end;

              try
                if (dGeneral.CLIENTES.FieldByName('CLI_ANY').asString<>'')
                   and (dGeneral.CLIENTES.FieldByName('CLI_ANY').asString<>'0') then
                peri1:=strtodate(dGeneral.CLIENTES.FieldByName('CLI_VAI').asString+'/'+dGeneral.CLIENTES.FieldByName('CLI_ANY').asString)
                else
       	       	peri1:=strtodate(dGeneral.CLIENTES.FieldByName('CLI_VAI').asString+'/'+copy(dbedit1.text,7,4));

                if (dGeneral.CLIENTES.FieldByName('CLI_ANY1').asString<>'')
                   and (dGeneral.CLIENTES.FieldByName('CLI_ANY1').asString<>'0') then
 	       	peri2:=strtoDate(dGeneral.CLIENTES.FieldByName('CLI_VAF').asString+'/'+dGeneral.CLIENTES.FieldByName('CLI_ANY1').asString)
                else
                peri2:=strtoDate(dGeneral.CLIENTES.FieldByName('CLI_VAF').asString+'/'+copy(dbedit1.text,7,4));

                 if (strtodate(dbedit1.text)>=peri1) and (strtodate(dbedit1.text)<=peri2) then
                  begin
	             if Missatge(Edit3.text+' '+Ms(299)+' Continuar ?',Label11.caption,Application,mb_yesno +mb_iconHand+mb_defbutton2)<>6 then
                     enc:=True;       // Periode de Vacances
                  end;
              except
              end;

            If enc then
            begin
	    dbedit3.setfocus;
            Exit;
            end;
	        Panel6.Enabled:=true;
	       	Partida.Setfocus;
            end;
        end
        else
        begin
      	Missatge(Ms(125)+' '+ dbedit3.text+' '+ Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
        dbedit3.setfocus;
        end;
end;


procedure TMFALBARAN.control(Sender: TObject);
begin
Dbserie.enabled:=False;
Edit1.Enabled:=False;
Ctrl:=True;

BtnImp.Visible:=True;
Lock:=false;
MaxIves.clear;
buscar1:=False;
Label4.Caption := 'Alta '+ Ms(288);
num_ant:='';
panel8.visible:=False;
VerFac:='';

    	label23.caption:='';
        label17.caption:='';
        label24.caption:='';
 Bases.Gserie.locate( 'G_COD', Dbserie.Text,[]);

    if Edit1.text<>'' then
    begin
    btnbuscar.retorna:='';
    Taula.refresh;
    buscar1:= Taula.locate( 'Alb_clave', trim(Dbserie.text) + trim(Edit1.text),[]);

		if buscar1 then
		begin   		// modificar albaran/Fra.
        	        try
	                Taula.edit;
   	                except
                	lock:=True;
                        panel8.visible:=True;
                        end;

                if lock then
          	Missatge(Ms(150)+' '+Ms(157),Ms(105), Application, mb_ok+mb_iconHand);

                  if (Taula.fieldbyname('ALB_FACT').asstring<>'')
  		     or (Taula.fieldbyname('ALB_CONT').asstring='S') then
      	          begin
	       	  lock:=True;
                  panel8.visible:=True;
                  BtnImp.Visible:=False;
    	               if factura='G_ALB' then
                       Begin
            	       if (Taula.fieldbyname('ALB_FACT').asstring<>'') then
		       label17.caption:=Ms(207);     {albara facturat}
        	       end
	    	       else
                       begin    {Fra. Contabilitzada }
	  		   if (Taula.fieldbyname('ALB_CONT').asstring='S') then
                           begin
			   AbreData( TDMConta,DMConta);
                               if not DmConta.Diario.Locate('Lin_tras','3/'+Dbserie.text+trim(Edit1.text),[]) then
                               begin
    				     try
				     Taula.fieldbyname('ALB_CONT').asString:='';
        	                     Taula.post;
                	             Taula.edit;
                        	     lock:=False;
			             panel8.visible:=False;
        	        	     except
                	             end;
	                       end
                               else
                               label17.caption:=Ms(147)+' '+Ms(401)+' '+DmConta.Diario.fields[0].asstring;
                           CierraData(DMConta);
                           end
                           else
	                   label17.caption:=Ms(300); {Facturació d'albara}
                       end;
   		  end;

                if (not lock) and (factura<>'G_ALB') then
		   if ComprovaPAgo(Dmalbaran.Facrec,trim(Dbserie.text) + trim(Edit1.text)) then
		   begin
                   lock:=True;
                   panel8.visible:=True;
                   end;

            Label4.Caption := Ms(288)+' '+ EDit1.text;
            Dbedit1.text:=taula.fieldbyname('ALB_FEC').asstring;
	    Dbedit3.text:=taula.fieldbyname('ALB_CLI').asstring;
	    Cviaje.Text:= Taula.FieldByName('alb_VIA').AsString;
            num_ant:=Edit1.Text;
            MostrarClient;
       	  	edt_dto.text:=Taula.fieldbyname('ALB_DTO').asstring;
		end;
        MostrarLinAlbara(Edit1.Text,Dbserie.Text,False);
	end;


 tar_act:=BuscaTarAct(Dbedit1.Text);   //Agafa la tarifa

  if not buscar1 then
  Taula.append;

   if not lock then
   Btninf.enabled:=False;
end;



procedure TMFALBARAN.FormKeyPress(Sender: TObject; var Key: Char);
begin
    if (key = #13) then
    begin
    GridLin.Enabled := True;
    perform(wm_nextdlgctl,0, 0);
    key:= #0;
    end;

   	if (key = #27) then
	begin
        { No ha passat per la funció Control }
           if not(ctrl) then
           close
           else
                begin
        	if buscar1 then    // ESC a la Capcalera , abans de grabar comprova si es correcta }
                begin
            	CapcaleraCorrecte;
    	           if cap_correcte then
                   begin
                   Grabar;
                   end;
               end
               else
               begin    // ESC a la Capcalera i com que es una alta Ctrl:=false
               ctrl:=false;
               Grabar;
               end;
           end;
     end;
end;


procedure TMFALBARAN.VerFra;
var
Clave:string;
I:Integer;
begin
if (Buscar1) and (Taula.FieldByName('ALB_FACT').asString='2') then
begin
    if verFac='' then
    begin
    VerFac:='2';
    label23.caption:='(2)';
    end
    else
    begin
    VerFac:='';
    label23.caption:='';
	end;
    Clave:= dbSerie.Text + Trim(Edit1.Text);
    Tlineas.refresh;
    Tlineas.locate( 'lin_clave', trim(Dbserie.text) + trim(Edit1.text),[]);
    I:=1;
    MaxIves.clear;
   while (not(Tlineas.eof)) and (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave) do
    begin
	       with GridLin do
    	       begin
                  if (Tlineas.FieldByName('LIN_DES').AsString<>'') then
	 	  begin
              	  Cells[2,i]:=Tlineas.FieldByName('LIN_UNI'+verFac).AsString;
              	  Cells[4,i]:=Tlineas.FieldByName('LIN_CAN'+verFac).AsString;
         	  Cells[5,i]:=Tlineas.FieldByName('LIN_DEV'+verFac).AsString;
                  if verFac='2' then
                  Cells[7,i]:='0'
                  else
                  Cells[7,i]:=Tlineas.FieldByName('LIN_IVA').AsString;
                  i:=i+1;
               	  end;
              end;
           Tlineas.Next;
     end;
   	CalcularTotal;
 end;
end;


procedure TMFALBARAN.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    if DBserie.focused then
    Exit;
        	{ Tecla F5 ,caso fra.}
     if (Ord(key) = 116) and (factura='G_FAC') then
     VerFra;

     if (Ord(key) = 117) and (factura='G_FAC') and (Edit1.text<>'') then  //F6
        if (Taula.fieldbyname('ALB_CONT').asstring<>'S') then  //no esta contabilizada
        begin
             if not ComprovaPAgo(Dmalbaran.Facrec,trim(Dbserie.text) + trim(Edit1.text)) then
             begin
             panel9.visible:=True;
             lock:=False;
             Btninf.enabled:=False;
             end;
        end
        else
        Missatge(Ms(488)+' !',Ms(415), Application, mb_ok+mb_iconHand);

      	if (Ord(key) = 40)  then
	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38)  then
	perform(wm_nextdlgctl,1,0);
end;



procedure TMFALBARAN.FormClose(Sender: TObject; var Action: TCloseAction);
var
car:Char;
begin
tancant:=True;       {*** ha passat per la funció Control***** }
    if ctrl then
    begin
    CapcaleraCorrecte;
            if cap_correcte then
            begin
     	    car:=#27;
            GridLinKeyPress(Self,car);
            end
            else
            begin
            	tancant:=False;
            	action:=CaNone;
                exit;
            end;
    end;
 Maxives.Free;
 CierraData(DmAlbaran);
  Action := caFree;

  if factura='G_ALB' then
  frm_general.pant_alb:=False;
end;




procedure TMFALBARAN.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TMFALBARAN.BtnAnularClick(Sender: TObject);
begin
if not panel3.enabled then
Exit;
   if (edit1.text='') and (ctrl=False)   then
   Begin
	FrmBorraAlb:=TFrmBorraAlb.create(self);
	FrmBorraAlb.factura:=factura;
	   with FrmBorraAlb do
           try
	   showmodal;
    	   finally
           free;
	   end;
   end
   else
   begin
      if not (buscar1) or (Taula.fieldbyname('ALB_FACT').asstring<>'') and (factura='G_ALB')
        or (Taula.fieldbyname('ALB_CONT').asstring='S') then
      exit;
	if  missatge(Ms(239)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
    	begin
    	DBEdit1.OnExit:=nil;
    	Taula.delete;
        dbserie.Enabled:=True;
        dbserie.setfocus;
	end;
end;
end;



procedure TMFALBARAN.GridLinEnter(Sender: TObject);
begin
If (not Ctrl) then
begin
Edit1.setfocus;
Exit;
end;
CapcaleraCorrecte;
    if cap_correcte then
    begin
    tar_act:=BuscaTarAct(Dbedit1.Text);
    Panel3.Enabled:=False;
    GridLin.Col:=0;
    GridLin.Row:=1;
    KeyPreview:=False;
    BusquedaArt;
    end;
end;


procedure TMFALBARAN.GridLinKeyPress(Sender: TObject; var Key: Char);
begin
        if (key = #27) then
      	begin
        Key := #0;
        GridLin.Col:=0;
        GridLin.Row:=1;
             	if  not(tancant)  then
                begin
               	edt_dto.enabled:=True;
               	edt_dto.SetFocus;
                end
                else
       		Grabar;
      	end;


        if (Gridlin.Col=2) and not( hay_env) then
	Gridlin.Col:=4;

        if (Gridlin.Col=1) and (Gridlin.Cells[0,Gridlin.Row]<>'') then
        begin
           if (key = #9) Then
           begin
              if not (hay_env) or (Gridlin.Cells[3,Gridlin.Row]='0') then
	      Gridlin.Col:=4
              else
	      Gridlin.Col:=2;
           end;
      	key:=#0;
        Exit;
        end;

        if (Gridlin.Col=9) then  //Importe
        begin
      	if Gridlin.ColCount>10 then
         Gridlin.Col:=11;
       	key:=#0;
        Exit;
        end;


        if (Gridlin.Col=13) OR  (Gridlin.Col=19) then  //fab.
        begin
            if (Gridlin.Col=19) then
            Gridlin.Col:=20
            else
            Gridlin.Col:=17;
 	key:=#0;
        Exit;
        end;

           if (Gridlin.col>20) then      { >18 pasa a la siguiente linea}
	   begin
		     if (Gridlin.Row =  Gridlin.RowCount -1) then
		     begin
		     Gridlin.RowCount := Gridlin.RowCount +1;
		     Gridlin.Row:=Gridlin.Rowcount-1;
		     end
		     else
	   	     Gridlin.Row:= gridlin.Row+1;
	     gridlin.Col:=0;
	     key:=#0;
	     Exit;
	   end;

              { Controla que s´entrin numeros,decimal,Supr o el - }
    if (GridLin.Col<>1) and (GridLin.Col<>20) then
    begin
 	if (not (key in ['0'..'9', DecimalSeparator, #8,'-']))
             or (GridLin.Col=0) and (key in [ DecimalSeparator,'-']) then
       	begin
       	key:=#0;
        Exit;
       	end;
    end;

       if Ini_editar=True then           { Inicio de la Edición }
       begin
       Ini_editar:=false;
       Gridlin.Cells[Gridlin.Col,Gridlin.Row]:=key;
       end
       else
       begin
           case Gridlin.Col of
            	 2 : key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],0,4);
	         1: if length(Gridlin.Cells[1,Gridlin.Row])>27 then
                   key:=#0;
                 6:  key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],pvDec,pvMax);
		 4,5: key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],canDec,canMax);
		 7,8: key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],1,4);
		 11,12,17,18: key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],0,6);
           end;
       end;
end;



procedure TMFALBARAN.GridLinKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    case key of
    116: if (factura='G_FAC') then VerFra;
    117: BtnCargoClick(Self); 	{F6 Encargo con Texto}
    119: BtnAnulaLinClick(Self);
    45:	 BtnInsertClick(Self);

    113: begin
         key:=0;
	 if (Gridlin.Col=0)  or (Gridlin.col=11) or (Gridlin.col=12)
                or (Gridlin.col=17) or (Gridlin.col=18) then
         begin
         (Dsource.Dataset).refresh;
    	 BtnBuscar.SearchBtnClick(Self);
             if btnBuscar.retorna <> '' then
             begin
             btnbuscar.retorna:='';
                if Gridlin.Col=0 then
        	    MostrarDescripcioArticle(GridLin.Row,False)
                else
                key:=9;
             end;
    	end;
    end;

    end;
end;



procedure TMFALBARAN.DBEdit3Enter(Sender: TObject);
begin
    DBedit3.color:=$00C7F8F7;
   	BtnBuscar.Datasource:=dGeneral.Datacli;
	BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+1 '+Ms(36));
    BtnBuscar.Camps.Add('+2 '+Ms(2));
    BtnBuscar.Field := dGeneral.clientes.Fields[1];
end;


procedure TMFALBARAN.DBEdit3Exit(Sender: TObject);
begin
DBEdit3.color:=clwhite;
DBEdit3.font.color:=clBlack;
MostrarClient;
end;


procedure TMFALBARAN.Edit1Enter(Sender: TObject);
begin
SourceCapcalera;
end;


procedure TMFALBARAN.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',#8]) then
key:=#0;
end;


procedure TMFALBARAN.partidaExit(Sender: TObject);
var
L:integer;
hay_dato:boolean;
begin
  if partida.text<>'' then
  begin
  hay_dato:=False;
     if dGeneral.CliPlan.locate('Cliente'+';'+'Plantilla'+';'+'Serie',vararrayof([Dbedit3.text,Partida.KeyValue,Dbserie.text]),[]) then
     begin
        try
          for l:=1 to 9 do
            if (dGeneral.CliPlan.fieldbyname('ALB'+Inttostr(L)).asString<>'')
            and (dGeneral.CliPlan.fieldbyname('ALB'+Inttostr(L)).asInteger<>0) then
            hay_dato:=True;
        except
        end;
           if not hay_dato then
           Exit;
   	   	FPlanAlb.caption:='Plantilla '+dGeneral.PlanAlb.fieldbyname('G_COD').asstring+' - '+Partida.text;
		FPlanAlb.Tag:=1;
		FPlanAlb.ShowModal;
		if (FPlanAlb.NumPart <>0) then
               	begin
                      for l:=1 to 9 do
                      if  (FPlanAlb.NumPArt=l) then
                      begin
                      Edit2.Text:=dGeneral.CliPlan.fieldbyname('ALB'+Inttostr(L)).asString;
                      Cviaje.Text:=inttostr(l);
                      DbPartida.KeyValue:= Dbserie.Text;
			  Edit2Exit(Sender);
                      Cviaje.setfocus;
	              end;
                end;
           end;
     end;
end;


procedure TMFALBARAN.Edt_dtoExit(Sender: TObject);
begin
try
strtoFloat(edt_dto.Text);
except
Edt_dto.text:='0';
end;
  CalcularTotal;
  Grabar;
end;


procedure TMFALBARAN.Edt_dtoKeyPress(Sender: TObject; var Key: Char);
begin
    if (key=#13) then
    perform(wm_nextdlgctl,0, 0);
end;


procedure TMFALBARAN.Edit1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    if key=113 then
    btnBuscarClick(Sender);
end;


procedure TMFALBARAN.DBEdit3KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
// Se pulsó la tecla F2 *****
if key=113 then
   btnbuscar.SearchBtnClick(Self);
end;



procedure TMFALBARAN.BtnInfClick(Sender: TObject);
begin
FrmImpriAlb:=TfrmImpriAlb.create(self);
FrmImpriAlb.factura:=factura;
if (num_ant<>'')  then
begin
FrmImpriAlb.Boxserie.checked:=False;
FrmImpriAlb.DBSerie.KeyValue:=DBserie.KeyValue;
FrmImpriAlb.Edit1.text:=num_ant;  //Edit1.text;
FrmImpriAlb.Edit2.text:=num_ant;  //Edit1.text;
end;
   with FrmImpriAlb do
        try
        showmodal;
        finally
        free;
        end;
end;




procedure TMFALBARAN.BtnToolsClick(Sender: TObject);
begin
if (ctrl) then
begin
FconAlb:=TFconAlb.create(self);

  if factura='G_FAC' Then
  begin
  FconAlb.DBEditDate1.Visible:=False;
  FconAlb.DBEditDate1.Datasource:=NomDsource;
  FconAlb.Label9.visible:=false;
  end
  else
  if Taula.FieldByName('ALB_ABO').AsString ='' then
  Taula.FieldByName('ALB_ABO').AsString :=DBedit1.Text;

   if hay_st then   {Ensenya l'stock}
   try
      if (Gridlin.Cells[0,Gridlin.Row]<>'') and (Gridlin.Cells[12,Gridlin.Row]<>'')
          and (dgeneral.ArtSt.locate('art_cod'+';'+'art_alm',vararrayof([Gridlin.Cells[0,Gridlin.Row],Gridlin.Cells[12,Gridlin.Row]]),[])) then
      FconAlb.Panel3.Visible:=True;
   except
   end;
            with FconAlb do
            try
	    showmodal;
    	    finally
	    free;
    	    end;

   if lock then
   begin
      try
      Taula.post;
      except
      end;
   end;

end;
end;


procedure TMFALBARAN.DBEdit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconhand);
cap_correcte:=False;
end;


procedure TMFALBARAN.DBEdit1Enter(Sender: TObject);
begin
DBedit1.color:=$00C7F8F7;
end;


procedure TMFALBARAN.DBEdit1Exit(Sender: TObject);
begin
DBedit1.color:=clwhite;
label11.caption:=Ms(24+DayofWeek(strTodate(dbedit1.text)));
end;


procedure TMFALBARAN.FormCreate(Sender: TObject);
var
 n:integer;
Begin
AbreData( TDMalbaran,DMAlbaran);
  {**** Nº decimals i enter per la Quantitat/Devol.****}
  canDec:=bases.empresa.fieldbyname('em_cand').value;
  canMax:=canDec+bases.empresa.fieldbyname('em_cane').asinteger;
  if (canDec>0) then
  canMax:=canMax+1;
   {**** Nº decimals i enter per al Preu ****}
  pvDec:=bases.empresa.fieldbyname('em_pvd').value;
  pvMax:=pvDec+bases.empresa.fieldbyname('em_pve').asinteger;
	    if (pvDec>0) then
	    pvMax:=pvMax+1;
  totMax:=15;
  hay_env:=bases.empresa.fieldbyname('em_env').asboolean;

    tancant:=false;
    cviaje.text:='1';
    Maxives:=TStringList.Create;
    cap_correcte:=True;
    Label4.Caption:='';
 	GridLin.Cells[0,0]:=Ms(0);
    	GridLin.Cells[1,0]:=Ms(34);
	GridLin.Cells[2,0]:=Ms(159);
	GridLin.Cells[3,0]:='Env.';
	GridLin.Cells[4,0]:=Ms(200);
	GridLin.Cells[5,0]:=Ms(201);
	GridLin.Cells[6,0]:=Ms(202);
	GridLin.Cells[7,0]:='Iva';
	GridLin.Cells[8,0]:=Ms(49);
   	GridLin.Cells[9,0]:=Ms(203);
   	GridLin.Cells[11,0]:='Prod';
   	GridLin.Cells[12,0]:='Alm';
        { Cargo/Envasado/Encargo }
        Gridlin.ColWidths[10]:=-1;
        { Encargos con texto }
        Gridlin.ColWidths[13]:=-1;
        Gridlin.ColWidths[14]:=-1;
        Gridlin.ColWidths[15]:=-1;
 	Gridlin.ColWidths[16]:=-1;
        GridLin.Cells[17,0]:='Fab';
        GridLin.Cells[18,0]:='T.Art';
       	Gridlin.ColWidths[19]:=-1;

        GridLin.Cells[20,0]:='Lote';

            if not hay_env then     {sin envases}
            begin
            Gridlin.ColWidths[2]:=-1;
            Gridlin.ColWidths[3]:=-1;
            end;

    DBedit1.Text:=datetostr(date);

 Bases.Gserie.First;

 if usu_ser<>'' then
 Bases.Gserie.locate('g_cod',usu_ser,[]);

 DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;
 DbPartida.KeyValue := Bases.Gserie.Fields[0].asString;

    label14.Caption:=Ms(49);
    label16.Caption:=Ms(254);
    Label2.Caption := Ms(197);
    Label3.Caption :=  Ms(125);
    label22.caption := MS(253);

    Btncop.Hint:='Buscar un '+Ms(288);
    BtnAlb.Hint:='Buscar un '+Ms(288)+ ' Alt-L';
    BtnRebut.Hint := 'Regenerar '+Ms(412);
    BtnTools.Hint:=Ms(333)+ ' Alt-D';
    BtnAnular.Hint:= Ms(177)+Ms(288)+ ' Alt-B';
    BtnAnulaLin.Hint:= Ms(205)+' F8';
    BtnInsert.Hint:= Ms(206)+' INS';
    BtnUtils.Hint:=Ms(236)+ ' Alt-M';
    BtnCargo.hint:=Ms(329)+' '+Ms(424)+' F6';
label12.Caption:=Ms(324);
 	Taula1:=dGeneral.DataArt.dataset as ttable;
    CargoM.Caption:=Ms(327);
    EnvasatM.Caption:=Ms(328);
    EncargoM.Caption:=Ms(329);

     Cviaje.items.add('1');
   if frm_general.hay_via then
   begin
      for n:=1 to 8 do
      Cviaje.items.add( inttostr(n+1));
   end;
end;



procedure TMFALBARAN.BtnAnulaLinClick(Sender: TObject);
var
l,i:integer;
Bus_iva:boolean;
begin
If not gridlin.enabled then
Exit;
   if Missatge(Ms(205),Ms(105), Application,mb_yesno +mb_iconquestion+ mb_DefButton2)=6 then
   begin
    MaxIves.clear;
  	Gridlin.RemoveRow;
       	   for i:=1 to gridlin.RowCount-1 do
           begin
                    Bus_iva:=False;
                    if gridlin.Cells[1,i]<>'' then
                    begin
       	            	for l:=0 to MaxIves.count-1 do
	            	begin
		            if MaxIves.strings[l]=gridlin.cells[7,i] then
        	             Bus_iva:=true;
                        end;
	                  if (not bus_iva) and (MaxIves.count<3) then
        	          MaxIves.add(gridlin.cells[7,i]);
                    end;
                  end;
   	CalcularTotal;
    end;
end;


procedure TMFALBARAN.BtnInsertClick(Sender: TObject);
begin
If gridlin.enabled=true then
    if Missatge(Ms(206)+' ?',Ms(105), Application,mb_yesno + mb_iconquestion)=6 then
    begin
    Gridlin.InsertRow;
    end;
end;


procedure TMFALBARAN.DBSerieEnter(Sender: TObject);
begin
Inicializar;
end;



procedure TMFALBARAN.Inicializar;
begin
panel9.visible:=False;
PonBmp(False);
	Edit3.Text:='';
	Edit4.Text:='';
	Edit5.Text:='';
	Edit6.Text:='';

    panel8.visible:=false;
    DBEdit3.OnExit:=DBEdit3Exit;
    DBEdit1.OnExit:=DBEdit1Exit;
        Edit1.OnExit:=control;
    keypreview:=true;
    edit1.text:='';
    Edit2.text:='';
    Edit1.Enabled:=True;
    label11.caption:='';
    ctrl:=False;
    buscar1:=false;
    DBEdit3.text:='';
    Panel6.Enabled:=False;
    GridLin.Enabled := False;
    edt_dto.enabled := False;
    edt_dto.Text:='';
     BorrarCalculs;
     Gridlin.EmptyAll;
     GridLin.RowCount := 2;
end;


procedure TMFALBARAN.GridlinGetCellAlignment(Sender: TObject; ARow,
  ACol: Integer; var HorAlignment: TAlignment;
  var VerAlignment: TVerticalAlignment);
begin
if Arow=0 then
HorAlignment:=taCenter
else
  begin
	 if (Acol=1) or (Acol=20) then
	 HorAlignment:=taLeftJustify
	 else
	 HorAlignment:=taRightJustify;
  end;
end;


procedure TMFALBARAN.GridlinGetCellColor(Sender: TObject; ARow,
  Acol: Integer; AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
begin
    if (Arow=0) then
    Afont.Color:=CLwhite
    else
    begin
    	 case Acol of
            9:	begin
	        Afont.Color:=$00000095;
	        Afont.Style:=[fsbold];
	       end;
	    5: Afont.Color:=$000000E8;
           else
	      Afont.Color:=ClBlack;
	 end;
    end;

    if (Arow>0) and (Gridlin.Cells[13,Arow]<>'') then
    Afont.Color:=clGreen;        //Encargo con texto

    if (Arow>0) and (copy(Gridlin.Cells[10,Arow],3,1)='S')
	and (Gridlin.Cells[13,Arow]='')  then
    Afont.Color:=clblue;        //Encargo Normal

    if (Arow>0) and (copy(Gridlin.Cells[10,Arow],1,1)='S')
	and (Gridlin.Cells[13,Arow]='')  then
    Afont.Color:=clred;        //Cargo

    if (Arow>0) and (gdFocused in AState) then
	begin
	ABrush.color:=$00D96C00;
	Afont.Color:=Clwhite;
    end;
end;


procedure TMFALBARAN.GridlinBeforeEdit(Sender: TObject; col, row: Integer);
begin
art_ant:=Gridlin.Cells[Col,Row];
Ini_Editar:=true;
end;



procedure TMFALBARAN.GridlinAfterEdit(Sender: TObject; col, row: Integer);
var
I:Integer;
Quant:real;
Gtaula:Ttable;
begin
Ini_Editar:=false;
GTaula:=nil;

    Case Col of
       0: MostrarDescripcioArticle(Row,False);

       2: if hay_env then
          try
          quant:= strtofloat(Gridlin.Cells[2,Row])*strtofloat(Gridlin.Cells[3,Row]);
          Gridlin.Cells[4,Row]:= FormatNum(2,floattostr(quant),3,11);
          except
          end;

       1: begin
	    if (Gridlin.Cells[7,Row]='') and (Gridlin.Row>1) then
	    Gridlin.Cells[7,Row]:=Gridlin.Cells[7,Row-1];  {Iva línea anterior}
	        for I:=2 to 9 do		{Texto libre}
                begin
	          if (Gridlin.Cells[i,Row]='') or (UPPERCASE(Gridlin.Cells[i,Row])='IVA') then
                  begin
                     if (I=7) then    {Col.loca el primer IVA}
                     begin
                     Bases.TIVA.First;
                        if (Gridlin.Cells[7,Row]='') then
                        Gridlin.Cells[7,Row]:=Bases.TIVA.FieldByName('tpci').asstring;
                     end
                     else
   	             Gridlin.Cells[i,Row]:='0';
                  end;
           	end;
          end;

       7:begin {iva}
           if Gridlin.Cells[0,Row]<>'' then
           Gridlin.Cells[Col,Row]:= art_ant  { Iva Article, no es pot tocar }
           else
           ComprovaIva(Row);      { Iva Texte lliure }
          end;

      3,9 : Gridlin.Cells[Col,Row]:= art_ant;  { tecla supr.}

      11,12,17,18: begin
                case col of
                    11: Gtaula:= dGeneral.Gprod;
                    12: Gtaula:= dGeneral.Almacen;
                    17: Gtaula:= dGeneral.GFAB;
                    18: Gtaula:= dGeneral.GTIPO;
                end;
                     Gridlin.Cells[Col,Row]:= copy(Gridlin.Cells[Col,Row],1,6);
             if (Gridlin.Cells[Col,Row]='') or (not(Gtaula.Locate('G_COD',Gridlin.Cells[Col,Row],[]))) then
             begin
        	 Missatge( Gridlin.Cells[Col,Row]+'  '+Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
             Gridlin.Cells[Col,Row]:= art_ant;
             end;
         end;

     4,5: Gridlin.Cells[Col,Row]:= FormatNum(2,Gridlin.Cells[Col,Row],canDec,canMax);
      6 : Gridlin.Cells[Col,Row]:= FormatNum(2,Gridlin.Cells[Col,Row],pvDec,pvMax);
    end;
CalcularTotal;
end;


procedure TMFALBARAN.GridlinSelectCell(Sender: TObject; ACol,
  ARow: Integer; var CanSelect: Boolean);
begin
   if (ACol=0) or (Acol=11) or (Acol=12) or (Acol=17) or (Acol=18) then
   begin
        Case ACol of
              0 :  BusquedaArt;
          11,12,17,18 : begin
              case Acol of
                11: Dsource :=dGeneral.DataGProd;
                12: Dsource:=dGeneral.DataAlm;
                17: Dsource:= dGeneral.DataGfab;
                18: Dsource:= dGeneral.DataGtipo;
               end;
	    BtnBuscar.Datasource:= Dsource;
    	    BtnBuscar.Camps.Clear;
   	    BtnBuscar.Camps.Add('+0 '+Ms(0));
	    BtnBuscar.Camps.Add('+1 '+Ms(34));
	    BtnBuscar.Field := (BtnBuscar.DataSource.DataSet as TTable).Fields[1];
            end;
        end;
   end;
end;


procedure TMFALBARAN.BusquedaArt;
begin
   	Dsource := dGeneral.DataArt;
BtnBuscar.Datasource:= Dsource;
BtnBuscar.Camps.Clear;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+2 '+Ms(34));
BtnBuscar.Field := dGeneral.Articulo.Fields[2];
end;


procedure TMFALBARAN.btnBuscarClick(Sender: TObject);
var
car:Word;
begin
    if Gridlin.Focused then
    begin
    car:=113;
    GridLinKeyDown(Self,car,[]);
    end
    else
     if not dbserie.Focused then
     begin
         if Edit1.Focused then  {F2 de las fras.}
    	 Taula.refresh;
     btnbuscar.SearchBtnClick(Self);
     end;
end;



procedure TMFALBARAN.GrabaMenu( ItemM : Integer);
var
nl:Integer;
nText:string;
begin
MenuLinea.Items[ItemM-1].Checked:=not(MenuLinea.Items[ItemM-1].Checked);
nText:='';
    for itemM := 0 to MenuLinea.Items.Count-1 do begin
	   if MenuLinea.Items[itemM].Checked then
	   nText:=nText+'S'
	   else
	   nText:=nText+'N';
    end;
Gridlin.Cells[10,Gridlin.Row]:=nText;
     for  nl:=1 to Gridlin.ColCount-1 do
    Gridlin.Cells[nl,Gridlin.Row]:=Gridlin.Cells[nl,Gridlin.Row];
end;



procedure TMFALBARAN.CargoMClick(Sender: TObject);
begin
GrabaMenu((Sender As TMenuItem).Tag);
end;


procedure TMFALBARAN.MenuLineaChange(Sender: TObject; Source: TMenuItem;
  Rebuild: Boolean);
var
i: Integer;
p: String;
begin
    for i := 0 to MenuLinea.Items.Count-1 do begin
    	p:= copy( Gridlin.Cells[10,Gridlin.Row],I+1,1);
		MenuLinea.Items[i].Checked := True;
        if p<>'S' then
	MenuLinea.Items[i].Checked := False;
    end;
end;



procedure TMFALBARAN.CViajeExit(Sender: TObject);
begin
keypreview:=true;
end;


procedure TMFALBARAN.CViajeKeyPress(Sender: TObject; var Key: Char);
var
n:Integer;
enc:boolean;
begin
if key=#13 then
perform(wm_nextdlgctl,0, 0);
   enc:=False;
      for n:=0 to Cviaje.items.Count-1 do
      begin
         if key=Cviaje.items[n] then
         enc:=True;
     end;
             if not enc then
              key:=#0;
end;


procedure TMFALBARAN.CViajeEnter(Sender: TObject);
begin
keypreview:=False;
end;


procedure TMFALBARAN.BtnOkClick(Sender: TObject);
begin
if (cap_correcte) and not (edt_dto.focused) then
Grabar;
end;


procedure TMFALBARAN.Edit2Exit(Sender: TObject);
begin
   if  (Edit2.text<>'') and (dbPartida.Text<>'')
   	 and (Gridlin.Cells[0,1]='') then
   MostrarLinAlbara( Edit2.Text,DbPartida.KeyValue,True);
end;



procedure TMFALBARAN.FormShow(Sender: TObject);
begin
if factura='' then
begin
Inicializar;

if frm_General.Actual then            // Albarà Venda
begin
factura:='G_ALB';
Tlineas:= Dmalbaran.Datalin.dataset as ttable;
NomDSource:=Dmalbaran.DataCab;
caption:=Ms(237);
Label1.Caption := Ms(198);
BtnRebut.visible:=False;
end
else
    begin                           { Factura Emessa }
    Helpcontext:=511;
	  if frm_General.Label1.caption<>'' then  {Ejercicio Cerrado}
	  Btnok.Enabled:=False;
    Panel3.Color:=$00B3D7FF;
    factura:='G_FAC';
    Tlineas:= Dmalbaran.DataFLin.dataset as ttable;
    NomDSource:=Dmalbaran.DataFac;
    caption:=Ms(407)+Ms(395);
    Panel6.visible:=False;
    Panel7.visible:=False;
    BtnCargo.visible:=False;
    Gridlin.ColWidths[9]:=75;
    Gridlin.Colcount:=10;
    Gridlin.ColWidths[1]:=300;
    end;
    Taula:=NomDsource.Dataset as Ttable;
    Taula.append;
end;
end;


procedure TMFALBARAN.btnimpClick(Sender: TObject);
begin
PonBmp(True);
end;

procedure TMFALBARAN.PonBmp(Grabo:Boolean);
begin
   BtnImp.Glyph:=nil;
 if grabo then
 begin
 Bases.Acceso.Edit;
 Bases.Acceso.fieldbyname('Em_imp').asBoolean:=not(Bases.Acceso.fieldbyname('Em_imp').asBoolean);
 Bases.acceso.Post;
 end;
   if Bases.Acceso.fieldbyname('Em_imp').asBoolean then
   begin
   imageList2.getbitmap(1,btnImp.Glyph);
   btnImp.Hint:='Imprimir';
   end
   else
   begin
   imageList2.getbitmap(0,btnImp.Glyph);
   btnImp.Hint:='NO Imprimir';
   end;
end;



procedure TMFALBARAN.btnUtilsClick(Sender: TObject);
var
opcio,iva_art:string;
opcio1,l,i:integer;
Bus_iva:boolean;
begin
if Lock then
Exit;

FrmOpcion:=TFrmOpcion.create(self);
    with FrmOpcion do
    try
    Hint:=factura;
    showmodal;
    finally
     opcio:=FrmOpcion.NumOpci;
    free;
    end;

  if (copy(Opcio,2,1) ='') then
  Exit;

  if missatge(copy(Opcio,3,length(opcio))+' '+Ms(322),Ms(105),application,mb_yesno +MB_ICONQUESTION)<>6 then
  Exit;
  	opcio1:=strtoint(copy(Opcio,2,1));

       	case Opcio1 of
         1: begin               { Revisa Ives }
             Maxives.clear;
                for i:=1  to gridlin.RowCount-1 do
        	begin
	        Bus_iva:=False;
		   if (GridLin.Cells[0,i]<>'') then
    	           begin
        	       Taula1.Locate('art_cod',GridLin.Cells[0,i],[]);
	                   if (Bases.TIVA.Locate('G_Cod',Taula1.FieldByName('art_iva').asString,[])) then
	       		   iva_Art:= Bases.TIVA.FieldByName('tpci').asstring
		           else
        		   iva_Art:= '0';

                       if MaxIves.Count=0 then
                       begin
		       MaxIves.add(iva_art);
                       Bus_iva:=True;
                       end
        	       else
		       begin
        	      	      for l:=0 to MaxIves.count-1 do
	              	      begin
		              if MaxIves.strings[l]=iva_art then
        		      Bus_iva:=true;
                	      end;
	                        if (not bus_iva) and (MaxIves.count=3) then
		             	Missatge(Ms(123),Ms(105), Application, mb_ok+mb_iconHand)
    	                    else
	                        if (not bus_iva) and (MaxIves.count<3) then
                                begin
        	                MaxIves.add(iva_art);
                                Bus_iva:=true;
                	        end;
		         end;

                       if bus_iva then
           	       Gridlin.Cells[7,i]:= iva_art;
		   end;
             	end;
            end;


       2: begin	       // Revisa Precios
              for i:=1 to gridlin.RowCount-1 do
              begin
  	        if (GridLin.Cells[0,i]<>'') then
    	        begin
                Bus_iva:=False;
                tar_act:=BuscaTarAct(Dbedit1.Text);

                  if (cli_esp<>'') then     //Especial
                  Bus_iva:=DGeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([GridLin.Cells[0,i],cli_esp]),[]);

                  if not Bus_iva then      //Normal
                  Bus_iva:=DGeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([GridLin.Cells[0,i],cli_tar]),[]);

                  if Bus_iva then
                  begin
                    if (not cli_inc) then
		    Gridlin.Cells[6,i]:=DGeneral.ARTPREU.Fieldbyname('PV'+tar_Act+'s').asstring
           	    else
		    Gridlin.Cells[6,i]:=DGeneral.ARTPREU.Fieldbyname('PV'+tar_Act).asstring;
              	  end;
                end;

              end;
          end;

            3: begin       { Iva al 0 }
             Maxives.clear;
             Bus_iva:=False;
              for i:=1  to gridlin.RowCount-1 do
              begin
	       	    if (GridLin.Cells[1,i]<>'') then
                    begin
                        bus_iva:=True;
       	     	        gridlin.Cells[7,i]:='0';
                    end;
	     end;
                if bus_iva then
             	Maxives.add('0');
	       end;

            4 :begin      { Devolucions a 0 }
           	    for i:=1  to gridlin.RowCount-1 do
                    begin
    		    if (GridLin.Cells[1,I]<>'') then
	    	    gridlin.Cells[5,I]:='0';
                    end;
	       end;

            5 :begin 	  { Marca Encarrecs }
           	    for i:=1  to Gridlin.RowCount-1 do
                    begin
    		      if (GridLin.Cells[1,I]<>'') then
	               if trim(Gridlin.Cells[10,I])<>'' then
                       Gridlin.Cells[10,I]:=copy(Gridlin.Cells[10,I],1,2)+'S'
                       else
                       Gridlin.Cells[10,I]:='NNS'
                    end;
	       end;


           6: begin		{ Revisa producció}
              for I:=1  to gridlin.RowCount-1 do
              begin
  	         if (GridLin.Cells[11,I]<>'') then
    	         begin
        	  Taula1.Locate('ART_COD',GridLin.Cells[0,I],[]);
		  Gridlin.Cells[11,I]:=Taula1.Fieldbyname('ART_PROD').asstring;
              	 end;
              end;
           end;
      end;

  CalcularTotal;
  Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconInformation);
end;


procedure TMFALBARAN.BtnRebutClick(Sender: TObject);
begin
if (Ctrl) and (buscar1=True) then
begin
if missatge(BtnRebut.Hint+' ?',Ms(105),application,mb_yesno +mb_iconquestion)<>6 then
Exit;
  if ComprovaPAgo(Dmalbaran.Facrec,trim(Dbserie.text) + trim(Edit1.text)) then
  Exit;
       Taula.edit;
       Taula.fieldbyname('ALB_ST').asstring:='S';
       Taula.post;
     CreaPAgo(Taula,Dmalbaran.Facrec,'','');
      Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconInformation);
      Lock:=True;
      Grabar;
end;
end;


procedure TMFALBARAN.DBSerieExit(Sender: TObject);
begin
edit1.setfocus;
end;

procedure TMFALBARAN.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TMFALBARAN.BtnCargoClick(Sender: TObject);
begin
if  not(ctrl) or (Gridlin.Cells[0,Gridlin.Row]='')
       or(factura<>'G_ALB') then
Exit;
     FenTexto:=TFenTexto.create(self);
     FenTexto.caption:=Gridlin.Cells[1,Gridlin.Row];
	FenTexto.Editc4.Text:=Gridlin.Cells[13,Gridlin.Row];

	FenTexto.Editc1.Text:=Gridlin.Cells[14,Gridlin.Row];
	FenTexto.Editc2.Text:=Gridlin.Cells[15,Gridlin.Row];
	FenTexto.Editc3.Text:=Gridlin.Cells[16,Gridlin.Row];

	with FenTexto do
       	try
        showmodal;
        finally
	Gridlin.Cells[13,Gridlin.Row]:=Editc4.Text;
        Gridlin.Cells[14,Gridlin.Row]:=Editc1.Text;
	Gridlin.Cells[15,Gridlin.Row]:=Editc2.Text;
	Gridlin.Cells[16,Gridlin.Row]:=Editc3.Text;
        free;
    	end;
end;



procedure TMFALBARAN.BtnAlbClick(Sender: TObject);
begin
if not (panel3.enabled) or (Edit1.Text<>'') then
Exit;

FrmOpcion:=TFrmOpcion.create(self);
    with FrmOpcion do
    try
    Hint:=factura;
    Editdate1D.text:=Dbedit1.text;
    EditS.Text:=DBSerie.KeyValue;
    panel1.Visible:=True;
    showmodal;
    finally
       if FrmOpcion.NumOpci<>'' then
       Edit1.Text:=NumOPci;
     free;
    end;

   if Edit1.Text<>'' then    //Ensenya l'albarà, l'ha trobat
   begin
     if Ctrl then
     Taula.Cancel;
   Taula.locate( 'Alb_clave', trim(Dbserie.text) + trim(Edit1.text),[]);
       DBEDit3.Text:=Taula.fieldbyname('ALB_CLI').asString;
       Dbedit1.Text:=Taula.fieldbyname('ALB_FEC').asString;
     Edit1.OnExit:=nil;
       Control(Sender);
   GridLin.Enabled := True;
   Gridlin.setfocus;
   end;
end;



procedure TMFALBARAN.BtnCopClick(Sender: TObject);
Var
tipo:integer;
begin
if (DBedit3.Text='') or (buscar1=True) then
Exit;

tipo:=(Sender as TSpeedButton).Tag;

FrmAlbCopV:=TFrmAlbCopV.create(self);
FrmAlbCopV.factura:=factura;
FrmAlbCopV.clieTic:=DBEDit3.Text;
if tipo=1 then
FrmAlbCopV.label1.Caption:='COPIAR del';

       with FrmAlbCopV do
       try
       Caption:=Edit3.Text;
       showmodal;
       finally
       free;
          if copiar then
          begin
          Edit1.Text:=Bases.Query3.fieldbyname('ALB_NUM').asstring;
          Dbserie.keyvalue:=Bases.Query3.fieldbyname('ALB_serie').asstring;
          end;
       end;

   if (Edit1.Text<>'') and (tipo=2) then    //Ensenya l'albarà, l'ha trobat
   begin
     if Ctrl then
     Taula.Cancel;
   Taula.locate( 'Alb_clave', Edit1.Text,[]);
       DBEDit3.Text:=Taula.fieldbyname('ALB_CLI').asString;
       Dbedit1.Text:=Taula.fieldbyname('ALB_FEC').asString;
     Edit1.OnExit:=nil;
       Control(Sender);
   GridLin.Enabled := True;
   Gridlin.setfocus;
   end;

    if (Edit1.Text<>'') and (tipo=1) then    //Fa un albarà nou
    begin
    Edit1.Text:='';
    MostrarLinAlbara(Bases.Query3.fieldbyname('ALB_NUM').asstring,Bases.Query3.fieldbyname('ALB_SERIE').asstring,True);
    GridLin.Enabled := True;
    Gridlin.setfocus;
    end;

end;



end.

