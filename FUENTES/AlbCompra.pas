unit AlbCompra;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,  DBGrids, DBCGrids, IniFiles, Utils,ShellApi, EditConta,
  EditGrid, Editdate, buscar1,  Menus ,   Variants;

type
  TFrmAlbCompra = class(TForm)
    BtnSalir: TSpeedButton;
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
    BtnPdf: TSpeedButton;
    btnBuscar: Tbuscar1;
    BtnOk: TSpeedButton;
    Panel3: TPanel;
    DBSerie: TDBLookupComboBox;
    Label1: TLabel;
    Label13: TLabel;
    DbEdit1: TEditDate;
    Label2: TLabel;
    Label11: TLabel;
    BtnAnulaLin: TSpeedButton;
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
    Dbedit3: TEdit;
    Label3: TLabel;
    cli_req: TDBCheckBox;
    Edit3: TEdit;
    BtnTools: TSpeedButton;
    BtnRebut: TSpeedButton;
    Panel5: TPanel;
    Label15: TLabel;
    Label23: TLabel;
    Label24: TLabel;
    Label25: TLabel;
    QueryCli: TQuery;
    DSCli: TDataSource;
    Panel7: TPanel;
    Edit4: TEdit;
    UpDown2: TUpDown;
    Panel9: TPanel;
    Label26: TLabel;
    EditDate2: TEditDate;
    EditConta1: TEditConta;
    Label27: TLabel;
    BtnBuscar2: Tbuscar1;
    Label28: TLabel;
    Label29: TLabel;
    Labelt6: TLabel;
    Edit5: TEdit;
    Editt2: TEdit;
    CheckFac: TCheckBox;
    Edit6: TEdit;
    Panel8: TPanel;
    Label17: TLabel;
    buscar14: Tbuscar1;
    Panel10: TPanel;
    Label30: TLabel;
    Label31: TLabel;
    Label32: TLabel;
    Labelv: TLabel;
    BtnCop: TSpeedButton;
    BtnPed: TSpeedButton;
    BtnCop1: TSpeedButton;
    BtnInsert: TSpeedButton;
    Panel11: TPanel;
    Panel12: TPanel;
    BtnFab: TSpeedButton;
    Edit7: TEdit;
    Label33: TLabel;
    Panel6: TPanel;
    Label6: TLabel;
    Label12: TLabel;
    EditDate1: TEditDate;
    Edit2: TEdit;
    Checkcont: TCheckBox;
    DBtotal: TDBCheckBox;
    btnUtils: TSpeedButton;
    Btnlote: TSpeedButton;

    procedure MostrarLinAlbara(num,Nserie:string;partida,IniLin:boolean);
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
    procedure Edt_dtoExit(Sender: TObject);
    procedure Edt_dtoKeyPress(Sender: TObject; var Key: Char);
    procedure Edit1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBEdit3KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBEdit1Error(Sender: TObject);
    procedure BtnHelpClick(Sender: TObject);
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
    procedure BtnOkClick(Sender: TObject);
    procedure BtnInfClick(Sender: TObject);
    procedure BtnToolsClick(Sender: TObject);
    procedure BtnRebutClick(Sender: TObject);
    procedure DBtotalExit(Sender: TObject);
    procedure DBtotalEnter(Sender: TObject);
    procedure Edit4KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Edit4KeyPress(Sender: TObject; var Key: Char);
    procedure Edit4Change(Sender: TObject);
    procedure BtnCuadreClick(Sender: TObject);
    procedure DBSerieExit(Sender: TObject);
    procedure EditConta1Enter(Sender: TObject);
    procedure EditConta1Exit(Sender: TObject);
    procedure Edit2Exit(Sender: TObject);
    procedure Panel9Enter(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
    procedure Edit5Enter(Sender: TObject);
    procedure Edit5Exit(Sender: TObject);
    procedure EditDate2Exit(Sender: TObject);
    procedure BtncopClick(Sender: TObject);
    procedure BtnFabClick(Sender: TObject);
    procedure BtnPdfClick(Sender: TObject);
    procedure DBtotalClick(Sender: TObject);
    procedure Edit7Exit(Sender: TObject);
    procedure btnUtilsClick(Sender: TObject);
    procedure BtnloteClick(Sender: TObject);
    private
    { Private declarations }
    dto_irpf,suma_bru1,suma_bru2,suma_bru3,cli_dto:real;
    tar_act,num_ant,factura,centro,verFac,art_ant:string;
    Maxives:TStringList;  	{ s´hi guarda el tipus d'iva }
    fabrica,Ver_reb,Ini_editar,cap_correcte,Ctrl,Edit_imp : boolean;
    buscar1,lock,tancant:boolean;
    DSource: TDatasource;
    NomDSource: TDatasource;
    Tlineas,Taula1,Taula: TTable;
   canDec,canMax,pvDec,pvMax:integer;

    procedure Grabar(buttong:Integer);
    procedure GrabarLinies;
    procedure SourceCapcalera;
    procedure CalcularTotal;
    procedure BusquedaArt;
    procedure MostrarClient;
    procedure BorrarCalculs;
    procedure CapcaleraCorrecte;
    procedure Inicializar;
    procedure MostrarDescripcioArticle(Posg:integer;AlbPartida:Boolean);
    procedure PorTotales;
    procedure VerTotal;
    procedure VerContado;
    procedure VerTitul(Posg:Integer);
    procedure MostrarTienda;
    procedure CreaFac;
     procedure MostrarFab;
   public
    { Public declarations }
 end;

var
  FrmAlbCompra: TFrmAlbCompra;

implementation

{$R *.DFM}
uses DataBases, Idiomas, General,BorraAlb,Imprialb,
  UCrear, DmGeneral, DmCompra, ActAlm, ConFacm, FacTotal,
  GridProv, DmContab, RepAlbara, ActRec, AlbInci, QrPantalla, AlbCop,
  AlbLote;


{ Activa la taula de les capcaleres i col·loca els camps de busqueda }
procedure TFrmAlbCompra.SourceCapcalera;
begin
{ Canvia Taula i camps del F2 Albara/fra }
BtnBuscar.Datasource:=NomDSource;
    BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+1 Docum.');
    BtnBuscar.Camps.Add('+2 Serie');
    BtnBuscar.Camps.Add('+4 '+Ms(197));
        if (factura <>'G_ALBC') Then
        begin
        BtnBuscar.Camps.Add('+15 '+Ms(241));
        BtnBuscar.Camps.Add('+47 '+Ms(197)+' Fra.');
        end;
    BtnBuscar.Camps.Add('+3 '+Ms(284));
    BtnBuscar.Camps.Add('+5 '+Ms(203));
    BtnBuscar.Camps.Add('+9 '+Ms(330));
        if (factura ='G_ALBC') Then
	BtnBuscar.Camps.Add('+18 '+Ms(241));
BtnBuscar.Field := Taula.Fields[1];
end;


  { Hem diu si la capçalera és correcte o no.
    Actualitza la var. cap_correcte }
procedure TFrmAlbCompra.CapcaleraCorrecte;
begin
 cap_correcte:=True;
        if (DBEdit3.Text='') or (not(dGeneral.Proveed.Locate('g_cod',DBEdit3.Text,[]))) then
        begin
        cap_correcte:=False;
        Missatge(Ms(284)+' '+ dbedit3.text+' '+ Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
          if dbedit3.enabled then
          dbedit3.SetFocus;
        end
        else
        begin
            try
            strtodate(DBEdit1.Text);
               if factura<>'G_ALBC' then     { fecha Acceso contable }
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


procedure TFrmAlbCompra.MostrarDescripcioArticle(Posg:integer;AlbPartida:Boolean);
var
grab,bus_iva: boolean;
tiva,iva_art:string;
i:integer;
begin
 grab:=True;
 Taula1.refresh;

  if pos('/',Gridlin.Cells[0,posg])>0 then
  Gridlin.Cells[0,posg]:=copy(Gridlin.Cells[0,posg],1,pos('/',Gridlin.Cells[0,posg])-1);

  if fabrica then
  begin
   if not (dGeneral.Artprov.locate('art_cfab'+';'+'art_prov',vararrayof([GridLin.Cells[0,posg],DBEdit3.Text]),[]))
      or (dGeneral.Artprov.FieldByName('art_baj').asString<>'') then
   begin
      if (dGeneral.Artprov.FieldByName('art_baj').asString<>'') then
      Missatge(Ms(94)+' de '+Ms(498),Ms(105), Application, mb_ok+mb_iconexclamation)
      else
      Missatge(Ms(0)+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconexclamation);
   GridLin.Cells[0,posg]:=art_ant;
   Exit;
   end;

  Gridlin.Cells[0,posg]:=dGeneral.Artprov.fieldbyname('ART_COD').asstring+'/'+dGeneral.Artprov.fieldbyname('art_num').asstring;
  Gridlin.Cells[5,posg]:=dGeneral.Artprov.Fieldbyname('ART_EN').asstring;
  Gridlin.Cells[1,posg]:=dGeneral.Artprov.FieldByName('ART_DES').AsString;
  Gridlin.Cells[6,posg]:=dGeneral.Artprov.FieldByName('ART_DTO').AsString;
  Gridlin.Cells[7,posg]:=dGeneral.Artprov.FieldByName('ART_PP').AsString;

  if dGeneral.Artprov.FieldByName('ART_MU').AsBoolean=True then
  Gridlin.Cells[13,posg]:='1';   { uni*pvp }

  if dGeneral.Artprov.FieldByName('ART_CENV').AsString<>'' then
  Gridlin.Cells[3,posg]:=dGeneral.Artprov.FieldByName('ART_CENV').AsString;

     if (btnRebut.visible) and (dGeneral.Artprov.Fieldbyname('ART_IR').Asfloat<>0) then
     begin 		{IRPF}
        if (dto_irpf<>0) then
        Gridlin.Cells[10,posg]:=floattostr(dto_irpf)
        else
         Gridlin.Cells[10,posg]:=dGeneral.Artprov.Fieldbyname('ART_IR').Asstring;
     end;
  Taula1.Locate('ART_COD',dGeneral.Artprov.FieldByName('art_cod').asString,[]);
  end
  else
  begin
      if length(trim(Gridlin.Cells[0,posg]))>6 then  {Cod.Bar.}
      grab:=Taula1.Locate('ART_BAR',GridLin.Cells[0,posg],[])
      else
	if (GridLin.Cells[0,posg]='') or not (Taula1.Locate('ART_COD',copy(GridLin.Cells[0,posg],1,6),[])) then
        grab:=False;

        if grab then
         if (Taula1.FieldByName('art_baj').asString<>'') then
         grab:=False;

          if not grab then
     	  begin
           if (Taula1.FieldByName('art_baj').asString<>'') then
           Missatge(Ms(94)+' de '+Ms(498),Ms(105), Application, mb_ok+mb_iconexclamation)
           else
           Missatge(GridLin.cells[0,posg]+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconexclamation);

             GridLin.Cells[0,posg]:=art_ant;
  	     Gridlin.Col:=0;
	     Gridlin.Row:=posg;
             Exit;
          end;
   Gridlin.Cells[0,posg]:=Taula1.FieldByName('art_cod').asString;
   end;

         if not fabrica then
         Gridlin.Cells[13,posg]:='0';

     Gridlin.Col:=2;

        	   tiva:=Taula1.FieldByName('art_iva').asString;
           if (tiva<>'') and (Bases.TIVA.Locate('G_Cod',tiva,[]) ) and (Bases.Gserie.fieldbyname('G_Iva').asBoolean) then
       	   iva_Art:= Bases.TIVA.FieldByName('tpci').asstring
           else
           iva_Art:= '0';
           bus_iva:=False;
               if MaxIves.Count=0 then
               MaxIves.add(iva_art)
               else
               begin
               	  for i:=0 to MaxIves.count-1 do
	          begin
                    if MaxIves.strings[i]=iva_art then
                    Bus_iva:=true;
                    end;
                    if (not bus_iva) and (MaxIves.count=3) then
                    begin
		    Missatge(Ms(123),Ms(105), Application, mb_ok+mb_iconHand);
        	    Gridlin.Cells[0,posg]:=art_ant;
                    exit;
                    end
                    else
	            if (not bus_iva) and (MaxIves.count<3) then
        	    MaxIves.add(iva_art);
               end;
           	Gridlin.Cells[9,posg]:= iva_art;

                if not btnRebut.visible then
		Gridlin.Cells[10,posg]:=Taula1.Fieldbyname('ART_FAB').Asstring;

      Gridlin.Cells[11,posg]:=Taula1.Fieldbyname('ART_ALM').Asstring;

      if not fabrica then
      begin
      Gridlin.Cells[3,posg]:=Taula1.FieldByName('ART_CENV').AsString;

      DGeneral.Artprov.refresh;
                if (dGeneral.Artprov.locate('art_cod'+';'+'art_prov',vararrayof([GridLin.Cells[0,posg],DBEdit3.Text]),[])) then
                begin
                Querycli.Close;
                Querycli.ParamByName('CQArt').asInteger:=strtoint(GridLin.Cells[0,posg]);
		Querycli.ParamByName('CQProv').asInteger:=Strtoint(Dbedit3.text);
                Querycli.open;
                   if QueryCli.recordcount>1 then
                   begin
		   FrmGridProv.dbgrid1.datasource:=DSCli;
		   FrmGridProv.caption:=Taula1.FieldByName('ART_DES').AsString;
                   FrmGridProv.ShowModal;
                   end;

                Gridlin.Cells[0,posg]:=Gridlin.Cells[0,posg]+'/'+QueryCli.fieldbyname('art_num').asstring;
                Gridlin.Cells[5,posg]:=Querycli.Fieldbyname('ART_EN').asstring;
	        Gridlin.Cells[1,posg]:=Querycli.FieldByName('ART_DES').AsString;
                Gridlin.Cells[6,posg]:=Querycli.FieldByName('ART_DTO').AsString;
                Gridlin.Cells[7,posg]:=Querycli.FieldByName('ART_PP').AsString;

                if Querycli.FieldByName('ART_MU').AsBoolean=True then
                Gridlin.Cells[13,posg]:='1';   { uni*pvp }

		if Querycli.FieldByName('ART_CENV').AsString<>'' then
 	        Gridlin.Cells[3,posg]:=Querycli.FieldByName('ART_CENV').AsString;

 	           if (btnRebut.visible) and (Querycli.Fieldbyname('ART_IR').Asfloat<>0) then
                   begin 		{IRPF}
                     if (dto_irpf<>0) then
		     Gridlin.Cells[10,posg]:=floattostr(dto_irpf)
                     else
		     Gridlin.Cells[10,posg]:=Querycli.Fieldbyname('ART_IR').Asstring;
		   end;
                end
                else
                Gridlin.Cells[1,posg]:=Taula1.FieldByName('ART_DES').AsString;
       end;

		for i:=2 to 8 do
               	begin
                if Gridlin.Cells[i,posg]='' then
   	        Gridlin.Cells[i,posg]:='0';
       	        end;


if (Gridlin.Cells[2,posg]<>'') and  (Gridlin.Cells[2,posg]<>'0') then              
Gridlin.Cells[4,posg]:=floattostr(strtofloat(Gridlin.Cells[2,posg])*strtofloat(Gridlin.Cells[3,posg]));

if Edit5.Text<>'' then
Gridlin.Cells[12,posg]:= Edit5.Text;

   VerTitul(posg);
end;



procedure TFrmAlbCompra.GrabarLinies;
var
num_lin,i : integer;
CodArt,CodProv,clave,cta1,cta2,cta3:string;
iva,ideal,PVBEN,bent,pv1,unic,univ:real;
aviso,trobat:boolean;
begin
   cta1:='600000000';
   cta2:='608000000';
   cta3:='475000000';

Clave:= dbSerie.Text + Trim(Edit1.Text);

if (hay_st) and (buscar1)  then   { Control Stock 09/05/2003 }
StLinea(Clave,'S',Tlineas);       { MODIFICA , resta la quantitat anterior }

    with Gridlin do
    begin
    Tlineas.Locate('Lin_clave',Clave,[]);
           	i:=1;
    	        num_lin:=1;
            while i <= RowCount-1 do
            begin
              if Cells[0,i] <> '' then
              begin
              CodArt:=Trim(Cells[0,i]);
                  if pos('/',Gridlin.Cells[0,i])>0 then
		  begin
	          CodArt:=Trim(copy(Cells[0,i],1,pos('/',Gridlin.Cells[0,i])-1));
        	  CodProv:=Trim(copy(Cells[0,i],pos('/',Gridlin.Cells[0,i])+1,length(Cells[0,i])));
                  end
	          else
		  CodProv:='';
                    if (Tlineas.FieldByName('LIN_CLAVE').ASString<>Clave)
	                    or (Tlineas.EOF) or (Buscar1=False) then
                    begin
		    Tlineas.append;
                    Tlineas.FieldByName('LIN_DOC').AsString := Edit1.Text;
                    Tlineas.FieldByName('LIN_SERIE').AsString := dbserie.Text;
	            Tlineas.FieldByName('LIN_CLAVE').AsString := clave;
                    end
                    else
          	    Tlineas.Edit;
    	            Tlineas.FieldByName('LIN_NUM').AsInteger := num_lin;
		       if CodArt<>'' then
                       Tlineas.FieldByName('LIN_ART').AsString :=CodArt
                       else
                       Tlineas.FieldByName('LIN_ART').AsString := Cells[0,i];
            	    Tlineas.FieldByName('LIN_DES').AsString := Cells[1,i];
                    Tlineas.FieldByName('LIN_CAN').AsString := Cells[4,i];
		    Tlineas.FieldByName('LIN_UNI').AsString := Cells[2,i];
      		    Tlineas.FieldByName('LIN_ENV').AsString := Cells[3,i];
    	            Tlineas.FieldByName('LIN_PRE').AsString := Cells[5,i];
       		    Tlineas.FieldByName('LIN_IVA').AsString := Cells[9,i];
            	    Tlineas.FieldByName('LIN_DTO').AsString := Cells[6,i];
                    Tlineas.FieldByName('LIN_PV').AsString := Cells[7,i];
                    Tlineas.FieldByName('LIN_IMP').AsString := Cells[8,i];
		    Tlineas.FieldByName('LIN_FEC').AsString := DBEDit1.Text;
                    Tlineas.FieldByName('LIN_CLI').AsString := dbedit3.Text;
                    Tlineas.Fieldbyname('lin_ALM').Asstring:=Cells[11,i];
                      if factura='G_ALBC' then
                      Tlineas.FieldByName('lin_ten').AsString:=Edit5.text; {Cas Albarà Botiga}
                    Tlineas.Fieldbyname('LIN_GRU1').Asstring:=Cells[13,i];

                           //Grava el total del P.verde
                   if (Cells[7,i]<>'') then
                   begin
                       if (Cells[13,i]='1') and (strtofloat(Cells[4,i])<>0) then
                       Tlineas.FieldByName('LIN_PVT').Asfloat:=strtofloat(Cells[2,i]) * strtofloat(Cells[7,i]) { Caixa * p.verd }
                       else
                       Tlineas.FieldByName('LIN_PVT').Asfloat:=strtofloat(Cells[4,i]) * strtofloat(Cells[7,i]);
                   end
                   else
                   Tlineas.FieldByName('LIN_PVT').Asfloat := 0;

                        try
                        trobat:=False;
			    if (CodProv='') then
                            begin
                              if dGeneral.Artprov.locate('art_cod'+';'+'art_prov',vararrayof([CodArt,dbedit3.text]),[]) then
                              trobat:=True;
                            end
                            else
                            trobat:=dGeneral.Artprov.locate('art_cod'+';'+'art_num',vararrayof([CodArt,CodProv]),[]);
                            
                                if not trobat then
                                  if dGeneral.Artprov.locate('art_cod',CodArt,[]) then   //Alta Artículo de Compra
                                  begin
     			     	  cta1:=dgeneral.ARTprov.fieldbyname('art_cta').asString;
	                          cta2:=dgeneral.ARTprov.fieldbyname('art_va').asString;
                                  cta3:=dgeneral.ARTprov.fieldbyname('art_IRC').asString;
                                  end;

                            if not trobat then
                            begin
				    dGeneral.Artprov.append;
                            GrabaArtProv(CodArt,Dgeneral.Artprov);
                            dgeneral.ARTprov.fieldbyname('art_prov').asString:=dbedit3.text;
                            dgeneral.ARTprov.fieldbyname('art_DES').asString:=Cells[1,i];;
                            dgeneral.ARTprov.fieldbyname('art_cen').asString:=centro;
                            dgeneral.ARTprov.fieldbyname('art_cta').asString:=cta1;
                            dgeneral.ARTprov.fieldbyname('art_va').asString:=cta2;
                            dgeneral.ARTprov.fieldbyname('art_IRC').asString:=cta3;
                                dGeneral.Artprov.Post;
                            end
                            else
                            begin
                                 dGeneral.Artprov.edit;
                                 dGeneral.Artprov.Fieldbyname('ART_EN').asstring:=Gridlin.Cells[5,i];
                                 dGeneral.Artprov.Fieldbyname('ART_FEC').asstring:=DBEdit1.text;
                                 dGeneral.Artprov.Fieldbyname('ART_CAN').asstring:=Cells[4,i];
                                 dGeneral.Artprov.Fieldbyname('ART_PP').asstring:=Cells[7,i];
                                 dGeneral.Artprov.Post;
                            end;
            	        except
	                end;

		      Tlineas.Fieldbyname('LIN_NUMC').AsString:=dGeneral.Artprov.Fieldbyname('ART_NUM').asstring;
                      Tlineas.Fieldbyname('LIN_FB').AsString:=dGeneral.Artprov.Fieldbyname('ART_POB').asstring;

	              if btnRebut.visible then
		      Tlineas.Fieldbyname('LIN_IMP2').AsString:=Cells[10,i];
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
		     // Si hi han més linies al fitxer dels que s'han grabat les borra
               if buscar1 = True then
               begin
		   while ( Tlineas.FieldByName('LIN_CLAVE').AsString = Clave)
              	     and ( Tlineas.FieldByName('LIN_NUM').asinteger>=num_lin) do
            	   Tlineas.Delete;
               end;
       end;

if hay_st then    { Control Stock 09/05/2003 }
StLinea(Clave,'',Tlineas);    {SUMA Stock}

                {  01/04/2003 PREUS DE COST  }
aviso:=False;

Tlineas.Locate('LIN_CLAVE',Clave,[]);
   while (not(Tlineas.eof)) and (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave) do
   begin
   CodArt:=Tlineas.FieldByName('LIN_ART').AsString;
   iva:=Tlineas.FieldByName('LIN_IVA').AsFloat;

    try
       { Càlculs cost Compra i Beneficis }
           if (Tlineas.FieldByName('LIN_IMP').AsFloat<>0)
             and (CodArt<>'') and (dGeneral.Artprov.locate('art_cod'+';'+'art_num'+';'+'art_prov',vararrayof([CodArt,Tlineas.FieldByName('LIN_NUMC').AsString,DBEdit3.Text ]),[])) then
           begin
           unic:= dGeneral.Artprov.fieldbyname('ART_UC').asFloat;
           univ:= dGeneral.Artprov.fieldbyname('ART_UV').asfloat;

           if unic=0 then
           unic:=1;

           if univ=0 then
           univ:=1;

                        { fa els càlculs, dto }
           if (EDT_DTO.Text<>'') and  (EDT_DTO.Text<>'0') then
           pv1:= Tlineas.FieldByName('LIN_IMP').AsFloat - (Tlineas.FieldByName('LIN_IMP').AsFloat* ( strtofloat(EDT_DTO.Text)/100))
           else
           pv1:= Tlineas.FieldByName('LIN_IMP').AsFloat;

           if cli_req.Checked then      { Si té R.Eq. suma IVA+ R.EQ }
           begin
      	   pv1:=  pv1+ (pv1 * ( Tlineas.FieldByName('LIN_IVA').AsFloat/100));
               Bases.TIVA.Locate('TPCI',iva,[]);
           pv1:= pv1+ (pv1 * ( Bases.TIVA.fieldByName('TPCR').asfloat/100));
           end;

         unic:= unic* (pv1/Tlineas.FieldByName('LIN_CAN').AsFloat);
            unic:=  strtofloat( FloattostrF(unic,fffixed,12,5));
         univ:= univ* (pv1/Tlineas.FieldByName('LIN_CAN').AsFloat);
            univ:=  strtofloat( FloattostrF(univ,fffixed,12,5));

            //SUMA EL PUNT VERD
          unic:= unic+ Tlineas.FieldByName('LIN_PV').AsFloat;
          univ:= univ+ Tlineas.FieldByName('LIN_PV').AsFloat;

          dgeneral.ARTICULO.locate('ART_COD',CodArt,[]);  //Graba cost ANTERIOR

          dgeneral.ARTICULO.edit;
          dgeneral.ARTICULO.fieldbyname('ART_PCOM1').asstring:=dgeneral.ARTICULO.fieldbyname('ART_PCOM').asstring;
          dgeneral.ARTICULO.fieldbyname('ART_COS1').asstring:=dgeneral.ARTICULO.fieldbyname('ART_COS').asstring;
          dgeneral.ARTICULO.fieldbyname('ART_REQ').asboolean:=cli_req.Checked;

                           { Graba cost ACTUAL A L'ARTICLE }
          dgeneral.ARTICULO.fieldbyname('ART_PCOM').asfloat:=unic;
          dgeneral.ARTICULO.fieldbyname('ART_COS').asfloat:=univ;
          dgeneral.ARTICULO.post;


          if dGeneral.Artprov.locate('art_cod'+';'+'art_num',vararrayof([CodArt,Tlineas.Fieldbyname('LIN_NUMC').AsString]),[]) then
          begin
          dGeneral.Artprov.edit;
          dGeneral.Artprov.fieldbyname('ART_COS').asfloat:=unic;
          dGeneral.Artprov.post;
          end;

            // Fa el recàlcul Formules benefici per a les Tarifes DE VENDA
       if (dgeneral.ARTICULO.fieldbyname('ART_TIP').AsBoolean=True) then
       begin
             Dgeneral.ARTPREU.locate('ART_COD',codArt,[]);
         while not(Dgeneral.ARTPREU.EOF) and (Dgeneral.ARTPREU.fieldbyname('ART_COD').asstring=codArt) do
         begin
         Dgeneral.ARTPREU.edit;

                              // Calcul per extreure el benefici quan BENEFICIO =0
                if (Dgeneral.ARTPREU.fieldbyname('PV'+tar_Act).asfloat<>0)
                   and (dgeneral.ARTPREU.fieldbyname('BEN').asfloat=0) then
                begin
                     if not cli_req.Checked then      { PREU AMB IVA }
                     PVBEN:=  univ + (univ * ( Tlineas.FieldByName('LIN_IVA').AsFloat/100))
                     else
                     PVBEN:= univ;

                PVBEN:= strtofloat( FloattostrF(PVBEN,fffixed,10,5));
                PVBEN:= 100 - (( PVBEN *100) / (dgeneral.ARTPREU.fieldbyname('PV'+tar_Act).asfloat));
                dgeneral.ARTPREU.fieldbyname('BEN').asString:= FloattostrF(PVBEN,fffixed,10,2);
                end;

                ideal:=0;             // Calcul Preu ideal
                    if dgeneral.ARTPREU.fieldbyname('BEN').asfloat<>0 then
                    ideal:= ( (univ) /(100-dgeneral.ARTPREU.fieldbyname('BEN').asfloat)*100); {Ben.}
                ideal:= strtofloat( FloattostrF(ideal,fffixed,12,2));    //abans 5 decimals

                  dgeneral.ARTPREU.FieldByName('PVis').Asfloat:=ideal;

                         // Si te tarifa sin iva=0 col.loca el PVP ideal al PVP SENSE IVA
                  if (dgeneral.ARTPREU.fieldbyname('PV'+tar_Act+'s').asfloat=0)
                     and (dgeneral.ARTPREU.fieldbyname('BEN').asfloat<>0) then
                  begin
                      if cli_req.Checked then      { treu l'iva per rellenar la tar.}
                      begin
                        pv1:= ((ideal)/(100+iva))*100;
                      dgeneral.ARTPREU.fieldbyname('PV'+tar_Act+'s').asString:=FloattostrF(pv1,fffixed,12,2);
                      end
                      else
                      dgeneral.ARTPREU.fieldbyname('PV'+tar_Act+'s').asFloat:=ideal;
                  end;

                       if not cli_req.Checked then      { PREU AMB IVA }
                       ideal:=  ideal+ (ideal * ( Tlineas.FieldByName('LIN_IVA').AsFloat/100));
                   ideal:=  strtofloat( FloattostrF(ideal,fffixed,12,2));

                  dgeneral.ARTPREU.FieldByName('PVi').AsFloat:=ideal;

                  // Si te % i tarifa =0 col.loca el PVP ideal A LA TARIFA AMB IVA
                  if (dgeneral.ARTPREU.fieldbyname('PV'+tar_Act).asFloat=0)
                     and (dgeneral.ARTPREU.fieldbyname('BEN').asfloat<>0) then
                  dgeneral.ARTPREU.fieldbyname('PV'+tar_Act).asFloat:= ideal;

                Dgeneral.ARTPREU.FieldByName('DIF').AsString:= FloattostrF( ( dgeneral.ARTPREU.fieldbyname('PV'+tar_Act).asFloat -ideal),fffixed,12,2);

                      bent:= univ;
                if  not cli_Req.Checked then      { Si no té R.Eq. suma  cost venta + IVA }
                bent:= bent+ ( bent * ( Tlineas.FieldByName('LIN_IVA').AsFloat/100));
                    bent:= strtofloat( FloattostrF( bent,fffixed,12,2));

                Dgeneral.ARTPREU.FieldByName('BENT').Asstring:= FloattostrF( (dgeneral.ARTPREU.fieldbyname('PV'+tar_Act).asFloat-bent),fffixed,12,2);
                Dgeneral.ARTPREU.post;

          Dgeneral.ARTPREU.next;
         end;
      end;
                                     //INCIDENCIES   AVISOS
            if (dgeneral.ARTICULO.fieldbyname('ART_TIP').AsBoolean=True) then //Articles Venda
            begin
            num_lin:=0;
            cta1:='NORMAL';
            dgeneral.ARTPREU.locate('ART_COD',CodArt,[]);

              while not(Dgeneral.ARTPREU.EOF) and (Dgeneral.ARTPREU.fieldbyname('ART_COD').asstring=codArt) do
              begin
                 if (dgeneral.ARTPREU.FieldByName('DIF').Asfloat<0)
                     or (dgeneral.ARTPREU.fieldbyname('BEN').asfloat<0) then
                 begin
                 INC(num_lin);
                 aviso:=True;
                 end;

                  if (dgeneral.ARTPREU.FieldByName('PV'+tar_Act).Asfloat<>0)
                     and (dgeneral.ARTPREU.FieldByName('PV'+tar_Act).Asfloat<dgeneral.ARTICULO.FieldByName('ART_COS').Asfloat) then
                  cta1:='ALTA';

                dgeneral.ARTPREU.next;
              end;
                       if num_lin>0 then
                       begin
                           if not dgeneral.ALBMI.locate('LIN_ART',CodArt,[]) then
                           dgeneral.ALBMI.append
                           else
                           dgeneral.ALBMI.edit;
                       dgeneral.ALBMI.FieldByName('LIN_CLAVE').asstring:=clave;
                       dgeneral.ALBMI.FieldByName('LIN_FEC').asstring:=DBEDit1.Text;
                       dgeneral.ALBMI.FieldByName('LIN_ART').asstring:=CodArt;
                       dgeneral.ALBMI.FieldByName('LIN_CAN').asfloat:=num_lin;
                       dgeneral.ALBMI.FieldByName('LIN_IN').asString:=Cta1;
                       dgeneral.ALBMI.Post;
                       end;    // hay incidencia
             end;  //ART_TIP

        end;

      except
      end;
       Tlineas.Next;
   end;

       if aviso then
       Missatge(Ms(503),Ms(321),Application,mb_iconstop);
end;



procedure TFrmAlbCompra.Grabar(buttong:Integer);
var
nl,num_alb:integer;
b_fac,hay_alb,hay_lineas:boolean;
begin
hay_alb:=False;

if (DbTotal.Checked=False) or (factura='G_ALBC') then  //hay_lineas por artículos
begin
hay_lineas:=false;
    for  nl:=1 to Gridlin.RowCount-1 do
    begin
    if Gridlin.Cells[0,nl]<>'' then
    hay_lineas:=true;
    end;
end
else
hay_lineas:=True;

          // Busca FACTURA con los mismos datos, REPETIDA
    b_fac:=False;
  if not (buscar1) and (lb_total.caption<>'') then
  if (factura<>'G_ALBC') or (factura='G_ALBC') and (CheckFac.Checked) then
  begin
   try
    Dmcompras.Busfac.refresh;
     Bases.queryCli.sql.clear;
     Bases.Querycli.SQL.Add('SELECT ALB_CLAVE,ALB_PTS from '+Dmcompras.Busfac.Tablename);
     Bases.QueryCli.sql.add('WHERE (ALB_SERIE'+'='''+Dbserie.text+''')');
     Bases.Querycli.sql.add('AND (ALB_FECF= "'+FormatDateTime('mm/dd/yyyy',strtodate(EditDate1.text))+'")');
     Bases.Querycli.open;
     while not(Bases.Querycli.eof) and (B_fac=False) do
     begin
      	if FloattostrF(Bases.Querycli.fieldbyname('ALB_PTS').asFloat,ffFixed, 12, totDec) =lb_total.caption then
	b_Fac:=True
        else
        Bases.Querycli.Next;
     end;
    except
    end;
        if b_Fac then
        missatge('FACTURA '+Bases.Querycli.fieldbyname('ALB_CLAVE').asstring+' '+Ms(306),Ms(105),application,mb_OK+MB_ICONEXCLAMATION);
  end;

  { Si no está bloqueado o Ctrl=true o hay lineas, realiza la pregunta}
      if not(lock) and (ctrl=True) and (hay_lineas) and (buttong=0)
		and (btnOk.Enabled) then
      buttong:=missatge(Ms(107),Ms(105),application,mb_yesno +MB_ICONQUESTION);

      num_alb:=0;
        if (buttong = 6) then
        begin
             if not buscar1 then
             begin
                if edit1.text='' then
                begin
		Bases.Gserie.Refresh;
                Bases.Gserie.locate( 'G_cod', Dbserie.Text,[]);
	        num_alb:=Bases.Gserie.Fieldbyname(factura).asInteger+1;
	        Edit1.Text:= trim( inttostr(num_alb));
                end
                else
                hay_alb:=True;	//que no grabe el nº en la serie

                  num_ant:= Edit1.text;
                  Label4.Caption := Ms(288)+' '+ EDit1.text;
             Taula.FieldByName('ALB_NUM').asString:= Edit1.Text;
             Taula.FieldByName('alb_SERIE').asstring:=dbSerie.Text;
             Taula.FieldByName('alb_clave').asstring:=dbSerie.Text+Edit1.Text;
             end;
		    Taula.FieldByName('alb_cli').AsString := dbedit3.Text;
		    Taula.FieldByName('alb_fec').AsString := DBEdit1.text;
	                    if Edit2.text='' then
        	            Edit2.text:=Edit1.text;
               	    Taula.FieldByName('ALB_VEH').AsString := Edit2.text;
               	    Taula.FieldByName('ALB_BLAN').AsString := Edit4.text;
               	    Taula.FieldByName('ALB_FECF').AsString :=EditDate1.Text;

                    if factura='G_ALBC' then
                    Taula.FieldByName('ALB_MON').AsString:=Edit5.text; {Cas Albarà Botiga}

		    if (DbTotal.Checked=False) or (factura='G_ALBC') then
                    begin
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
                    end;

	            if (btnRebut.Visible) then
        	    begin
           	    Taula.FieldByName('ALB_DES2').AsString := label23.caption;
           	    Taula.FieldByName('ALB_PTS2').AsString := label25.caption;
           	    Taula.FieldByName('ALB_CEN').AsString := centro;
                    end
                    else
           	    Taula.FieldByName('ALB_CEN').AsString := Edit7.Text;

		    Taula.Post;
	                    if not (buscar1) and not(hay_alb) then
        	            begin
    	        	    Bases.Gserie.locate( 'G_cod', Dbserie.Text,[]);
			    Bases.Gserie.Edit;
    			    Bases.Gserie.Fieldbyname(factura).asInteger:=num_alb;
	        	    Bases.Gserie.Post;
	                    end;

         if (btnRebut.Visible) then
         CreaPAgo(Taula,Dmcompras.Facrem,EditDate2.Text,Editconta1.text);

         if (DbTotal.Checked=False) or (factura='G_ALBC') then
         GrabarLinies;

           {Crear Factura Marcado}
	 if (factura='G_ALBC') and ( buscar1=False) and (CheckFac.Checked) then
         CreaFac;

           {Pedido a Albarán}
         if (factura='G_ALBC') and (Edit6.Text<>'') then
         begin
         Dmcompras.ALBMPED.locate( 'ALB_CLAVE', Edit6.Text,[]);
             Dmcompras.ALBMPED.edit;
             Dmcompras.ALBMPED.fieldbyname('ALB_FACT').asstring:=dbserie.Text+Edit1.Text;
             Dmcompras.ALBMPED.post;
         end;

         if (btnRebut.Visible) and (ver_Reb) and  not (CheckCont.Checked) then
         begin { Ensenya la previsió quan se li diu al proveïdor i no es pagada al comptat }
          frm_general.TipPrev:=dbSerie.Text+Edit1.Text;
          MostrarPAnt(TFrmActRec);
         end;

     end;
	    if buttong<>6 then
	    Taula.Cancel;

    DBEdit3.OnExit:=nil;
    DBEdit1.OnExit:=nil;
    Btninf.enabled:=True;
    Panel3.enabled:=true;
    Dbserie.Enabled:=True;
    Dbserie.setfocus;
end;



procedure TFrmAlbCompra.CreaFac;
var
clave,nom_camp:string;
num_alb,I:Integer;
begin
try                                {Busca el número de Fra.}
Bases.Gserie.Refresh;
Bases.Gserie.locate( 'G_COD', Dbserie.Text,[]);
        num_alb:=Bases.Gserie.Fieldbyname('G_FC').asInteger+1;
Bases.Gserie.Edit;
Bases.Gserie.Fieldbyname('G_FC').asInteger:=num_alb;
Bases.Gserie.Post;


{ Graba la cabecera }
Dmcompras.FACMC.append;
Dmcompras.FACMC.Fieldbyname('ALB_NUM').asString:=inttostr(num_alb);
Dmcompras.FACMC.Fieldbyname('ALB_CLAVE').asString:=dbserie.Text+inttostr(num_alb);

clave:=trim(Dbserie.text) + trim(Edit1.text);
Taula.locate( 'ALB_CLAVE', clave ,[]);

 for I:=0 to Taula.FieldCount-1 do
 begin
 nom_camp:=uppercase(Taula.Fields[I].FieldName);
   if (nom_camp<>'ALB_NUM') and (nom_camp<>'ALB_CLAVE') and (nom_camp<>'ALB_EN') and (nom_camp<>'ALB_MON') then
   Dmcompras.FACMC.Fieldbyname(nom_camp).asstring:=Taula.Fields[I].asstring;
 end;

Dmcompras.FACMC.Fieldbyname('ALB_VEH').asString:=inttostr(num_alb);
Dmcompras.FACMC.Fieldbyname('ALB_FECF').asString:=Taula.fieldbyname('ALB_FEC').AsString;
Dmcompras.FACMC.FieldByName('ALB_PAG').Asboolean:=False;
Dmcompras.FACMC.FieldByName('ALB_ST').AsString :='S';
Dmcompras.FACMC.fieldbyname('ALB_FACT').asstring:='1';
Dmcompras.FACMC.post;

{ Graba las líneas }
Tlineas.Locate('LIN_CLAVE',clave,[]);
while (not(Tlineas.eof)) and (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave) do
begin
Dmcompras.FACML.append;
Dmcompras.FACML.Fieldbyname('LIN_DOC').asString:=inttostr(num_alb);
Dmcompras.FACML.Fieldbyname('LIN_CLAVE').asString:=dbserie.Text+inttostr(num_alb);

         for I:=0 to Tlineas.FieldCount-1 do
         begin
         nom_camp:=uppercase(Tlineas.Fields[I].FieldName);
           if (nom_camp<>'LIN_DOC') and (nom_camp<>'LIN_CLAVE') then
           Dmcompras.FACML.Fieldbyname(nom_camp).asstring:=Tlineas.Fields[I].asstring;
         end;
Dmcompras.FACML.post;
Tlineas.next;
end;
    { Genera la previsión}
   CreaPAgo(Dmcompras.FACMC,Dmcompras.Facrem,'','');

     { Graba en el albarán el nº de Fra.}
Taula.edit;
Taula.fieldbyname('ALB_FACT').asstring:=dbserie.Text+inttostr(num_alb);
Taula.post;
   Missatge('Creada Factura '+dbserie.Text+inttostr(num_alb), Ms(105), Application, mb_ok+mb_iconInformation);
except
   Missatge('Crear Factura '+Ms(332), Ms(231), Application, mb_ok+mb_iconHand);
end;
end;




procedure TFrmAlbCompra.MostrarLinAlbara(num,Nserie:string;partida,IniLin:boolean);
var
i:integer;
clave:string;
begin
    if partida then             {Pedido}
    begin
    Dmcompras.ALBMPED.Locate('ALB_CLAVE',Clave,[]);
      edt_dto.Text:= Dmcompras.ALBMPED.fieldbyname('ALB_DTO').AsString;
    Tlineas:= Dmcompras.Albmlp;
    Clave:= num;
    end
    else
    Clave:= Nserie + Trim(num);

    Tlineas.refresh;
    Tlineas.Locate('LIN_CLAVE',Clave,[]);
   I:=1;

   if (IniLin) and ( Gridlin.RowCount>2) then  //Cas icona copiar
   begin
   Gridlin.RowCount := Gridlin.RowCount +1;
    I:=GridLin.RowCount -1;
   end;

if partida then             {Pedido}
Edit5.Text:= Tlineas.Fieldbyname('LIN_TEN').Asstring;

    while (not(Tlineas.eof))and (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave) do
    begin
           with GridLin do
           begin
                  if (Tlineas.FieldByName('LIN_ART').AsString<>'') then
		  begin
		  Cells[0,i]:=Tlineas.FieldByName('LIN_ART').AsString+'/'+Tlineas.FieldByname('LIN_NUMC').asstring;
		  Cells[1,i]:=Tlineas.FieldByname('LIN_DES').asstring;
              	  Cells[4,i]:=Tlineas.FieldByName('LIN_CAN').AsString;
         	  Cells[2,i]:=Tlineas.FieldByName('LIN_UNI').AsString;
               	  Cells[3,i]:=Tlineas.FieldByName('LIN_ENV').AsString;
                  Cells[5,i]:=Tlineas.FieldByName('LIN_pre').AsString;
                  Cells[6,i]:=Tlineas.FieldByName('LIN_DTO').AsString;
                  Cells[7,i]:=Tlineas.FieldByName('LIN_PV').AsString;
                  Cells[9,i]:=Tlineas.FieldByName('LIN_IVA').AsString;
	   	      if btnRebut.visible then
                      Cells[10,i]:=Tlineas.FieldByName('LIN_IMP2').AsString;

                  Cells[8,i]:=Tlineas.FieldByName('LIN_IMP').AsString;
		  Cells[11,i]:=Tlineas.Fieldbyname('lin_ALM').Asstring;
		  Cells[12,i]:=Tlineas.Fieldbyname('LIN_TEN').Asstring;
                  Cells[13,i]:=Tlineas.Fieldbyname('LIN_GRU1').Asstring;
               	  end;
                    i:=i+1;
  	            RowCount := RowCount +1;
              end;
         Tlineas.Next;
         end;

if partida then             {Pedido}
Tlineas:= Dmcompras.Albml;

 CalcularTotal;
    if GridLin.RowCount>2 then
    GridLin.RowCount := GridLin.RowCount - 1;
end;



procedure TFrmAlbCompra.PorTotales;
begin
FrmFacTotal:=TFrmFacTotal.create(self);
   with FrmFacTotal do
   try
   PorFra:=Buscar1;
   hay_req:=cli_req.Checked;
   bloquea:=lock;
  	 if not buscar1 then
         Dbcentro.keyvalue:=centro;
   Showmodal;
	 if Dbcentro.keyvalue<>null then
	 centro:=Dbcentro.keyvalue;
    Edit4.text:=Edit_Rec.text;

    lb_total.caption:=Taula.FieldByName('ALB_PTS').AsString;

    	 if (lb_total.caption='') or (lb_total.caption='0') then
         lock:=True
         else
         lb_total.caption:=FloattostrF( Taula.FieldByName('ALB_PTS').Asfloat,ffFixed, 12, totDec);

   VerContado;
   finally
   free;
   end;
end;


procedure TFrmAlbCompra.VerTotal;
var
NomLab:Tlabel;
n:Integer;
begin
lb_total.caption:=FloattostrF( Taula.FieldByName('ALB_PTS').Asfloat,ffFixed, 12, totDec);
lb_des.caption:= Taula.FieldByName('ALB_DES').AsString;
lb_total1.caption:= Taula.FieldByName('ALB_BIM1').AsString;
label21.caption:=Taula.FieldByName('ALB_BIM2').AsString;
lb_total2.caption:=Taula.FieldByName('ALB_BIM3').AsString;
label19.caption:=Taula.FieldByName('ALB_BRU1').AsSTring;
label18.caption:=Taula.FieldByName('ALB_BRU2').AsString;
label20.caption:=Taula.FieldByName('ALB_BRU3').AsString;
for n:=1 to 3 do
begin
	NomLab := (FindComponent('lb_tiva'+inttostr(n)) as TLabel);
NomLab.caption:= Taula.FieldByName('ALB_TIVA'+inttostr(n)).AsString;
	NomLab := (FindComponent('lb_req'+inttostr(n)) as TLabel);
NomLab.caption:= Taula.FieldByName('ALB_TREQ'+inttostr(n)).AsString;
	NomLab := (FindComponent('lb_total_req'+inttostr(n)) as TLabel);
NomLab.caption:= Taula.FieldByName('ALB_REQ'+inttostr(n)).AsString;
	NomLab := (FindComponent('lb_iva'+inttostr(n)) as TLabel);
NomLab.caption:= Taula.FieldByName('ALB_IVA'+inttostr(n)).AsString;
end;
end;



{ Posa tots els càlculs del albrà a 0 }
procedure TFrmAlbCompra.BorrarCalculs;
begin
	Panel5.visible:=False;
        dto_irpf:=0;
        labelV.caption:='0';
        label23.caption:='0';
        label25.caption:='0';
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
   	Lb_des.Caption:='0';
      	lb_total.Caption := '0';
end;


{ Fa i mostra tots els càlculs del albarà. (Iva, Dto, Total ) }
procedure TFrmAlbCompra.CalcularTotal;
var
 I,lm:integer;
 calcul,des:real;
redondeo,imp_irpf,total_bru1,total_bru2,total_bru3:real;
verde,total_pts1,total_pts2,total_pts3:real;
    total_req1,total_req2,total_req3,total_iva1,total_iva2,total_iva3:real;
    encon:boolean;
begin
redondeo:=0;
imp_irpf:=0;
verde:=0;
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
       for i:=1 to RowCount-1 do
       begin
          if Cells[8,i]<>'' then
          begin
          Cells[4,i]:= FormatNum(4,Cells[4,i],canDec,CanMax);
          Cells[5,i]:= FormatNum(4,Cells[5,i],pvDec,pvMax);
          Cells[6,i]:= FormatNum(6,Cells[6,i],2,6);

                        { 31/03/2003 }
     if (Cells[13,i]='1') and (strtofloat(Cells[4,i])<>0) then { Unitat * PVP PERO QUE CANTI SEA <>0 }
     calcul := strtofloat(Cells[2,i]) * strtofloat(Cells[5,i])
     else
     calcul := strtofloat(Cells[4,i]) * strtofloat(Cells[5,i]); { Cant* PVP }
     
     calcul := calcul - (calcul * ((strtofloat(Cells[6,i]) / 100)));  //DTE
     calcul :=strtofloat( FormatNum(7,Floattostr(calcul),totDec,12));

     Cells[8,i]:= FormatNum(7,Floattostr(calcul),totDec,12);

         if (Cells[7,i]<>'') then    //Punt verde
         begin
           if (Cells[13,i]='1') and (strtofloat(Cells[4,i])<>0) then
           calcul:= strtofloat(Cells[2,i]) * strtofloat(Cells[7,i]) { Caixa * p.verd }
           else
           calcul:= strtofloat(Cells[4,i]) * strtofloat(Cells[7,i]); { Cant * p.verd }

           Cells[8,i]:= FormatNum(7,Floattostr(strtofloat(Cells[8,i])+ calcul),totDec,12);
          verde:=verde + calcul;
         end;

          if (btnRebut.visible) and (Cells[10,i]<>'') and (copy(Cells[10,i],1,1)<>'0') then
          begin
          dto_irpf:=strtofloat(Cells[10,i]);    { Fra amb IRPF }
          Panel5.visible:=True;
          imp_irpf:=imp_irpf+strtofloat(Cells[8,i]);
          end;
	             encon:=false;
		     Lm:=0;
		     while (Lm<=MaxIves.Count-1) and not (encon)  do
		     begin
	   	  	   if (Gridlin.Cells[9,i]=MaxIves.strings[Lm]) then
			   encon:=true
			   else
			   INC(Lm);
		     end;
            	   	if (not encon) and  (MaxIves.Count<3)  then
			        begin
			        MaxIves.Add(Gridlin.Cells[9,i]);
			        Lm:=MaxIves.Count-1;
		                end;
		       		  case Lm of
	    	       	   	  0:	suma_bru1:= suma_bru1 + strtofloat(Cells[8,i]);
		              	  1:	suma_bru2:= suma_bru2 + strtofloat(Cells[8,i]);
			     	  2:	suma_bru3:= suma_bru3 + strtofloat(Cells[8,i]);
        		        end;
                  end;
 	     end;					//For
		        total_bru1 :=Suma_bru1;
		        total_bru2 :=suma_bru2;
        		total_bru3 :=suma_bru3;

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
    if cli_req.checked  then
    begin
  	total_req1 := total_pts1 * ( strtofloat(lb_req1.Caption)/100);
    total_req1:=strtofloat( FormatNum(7,floattostr(total_req1),totDec,12));
   	total_req2 := total_pts2 * ( strtofloat( lb_req2.Caption)/ 100);
    total_req2:=strtofloat( FormatNum(7,floattostr(total_req2),totDec,12));
   	total_req3 := total_pts3 * ( strtofloat( lb_req3.Caption)/ 100);
    total_req3:=strtofloat( FormatNum(7,floattostr(total_req3),totDec,12));
    end;
        total_pts1:=strtofloat( FormatNum(7,floattostr(total_pts1),totDec,12));
	    total_pts2:=strtofloat( FormatNum(7,floattostr(total_pts2),totDec,12));
    	total_pts3:=strtofloat( FormatNum(7,floattostr(total_pts3),totDec,12));
        total_iva1:=strtofloat( FormatNum(7,floattostr(total_iva1),totDec,12));
	    total_iva2:=strtofloat( FormatNum(7,floattostr(total_iva2),totDec,12));
    	total_iva3:=strtofloat( FormatNum(7,floattostr(total_iva3),totDec,12));

 		    { Displaya los Calculos }

    LabelV.Caption:= FloattostrF( verde,ffFixed, 12, totDec);
     Label19.Caption:= FloattostrF( Suma_bru1,ffFixed, 12, totDec);
    Label18.Caption:= FloattostrF( suma_bru2,ffFixed, 12, totDec);
    Label20.Caption:= FloattostrF( suma_bru3,ffFixed, 12, totDec);
  des := ((total_bru1 + total_bru2 + total_bru3 ) * cli_dto) / 100;
    lb_des.Caption := FloattostrF(des,ffFixed, 12, totDec);
    lb_total1.caption:=FloattostrF(total_pts1,ffFixed, 12, totDec);
    Label21.caption:=FloattostrF(total_pts2,ffFixed, 12, totDec);
    lb_total2.caption:=FloattostrF(total_pts3,ffFixed, 12, totDec);
    lb_des.caption:=FormatNum(7,Floattostr(des),totDec,12);
    lb_iva1.caption:= FloattostrF(total_iva1,ffFixed, 12, totDec);
    lb_iva2.caption:=FloattostrF(total_iva2,ffFixed, 12, totDec);
    lb_iva3.caption:=FloattostrF(total_iva3,ffFixed, 12, totDec);
    lb_total_req1.caption:= FloattostrF(total_req1,ffFixed, 12, totDec);
    lb_total_req2.caption:=FloattostrF(total_req2,ffFixed, 12, totDec);
    lb_total_req3.caption:=FloattostrF(total_req3,ffFixed, 12, totDec);

    if Edit4.text<>'0' then
    try
      if strtofloat(Edit4.Text)<0 then
      redondeo:=strtofloat('-0'+Decimalseparator+'0'+floattostr(-1*strtofloat(Edit4.Text)) )
      else
      redondeo:=strtofloat('0'+Decimalseparator+'0'+Edit4.Text);
    except
    redondeo:=0;
    end;

  lb_total.Caption:=FloattostrF( total_pts1 + total_pts2 + total_pts3 + total_iva1 + total_iva2 + total_iva3 +
		      total_req1 + total_req2 + total_req3 +redondeo ,ffFixed, 12, totDec );

        if (dto_irpf>0) then         { Calculo irpf }
        begin
	calcul := ((imp_irpf*dto_irpf)/100);
         Label15.caption:='IRPF '+floattostr(dto_irpf)+'%';
         Label23.caption:=FloattostrF(calcul,ffFixed, 12, totDec);
	 Label25.caption:=FloattostrF(strtofloat(lb_total.caption)-Strtofloat(label23.caption),ffFixed, 12, totDec);
     	end;	{Irpf}

    end;
end;


procedure TFrmAlbCompra.MostrarClient;
begin
  if (DBEdit3.Text<>'') and dGeneral.proveed.Locate('G_COD',DBEdit3.text,[]) then
  begin
  centro:=dGeneral.proveed.Fieldbyname('CLI_CEN').asstring;
  ver_reb:= dGeneral.proveed.fieldbyname('G_VER').asBoolean;
  edit3.Text:=dGeneral.proveed.FieldByName('G_DES').asstring;

          if not buscar1 then
          begin
            edt_dto.text := dGeneral.Proveed.FieldByName('CLI_DTO').asString;
              if BtnRebut.visible then
              Taula.fieldbyname('ALB_PAG').asboolean:=dGeneral.proveed.FieldByName('G_mat').asboolean;
          end;

               if not (btnRebut.visible) and not (buscar1) then
               begin                {Alb.compra}
       	       Taula.FieldByName('ALB_PAGO').AssTring:= dGeneral.proveed.FieldByName('CLI_FOR').asstring;
       	       Taula.FieldByName('ALB_PAG').Asboolean:= True;
               end
               else
               begin   	{ Factura Compra}
                   if (dGeneral.proveed.fieldbyname('cli_reb').asBoolean=True)
                      	 and (BtnRebut.visible) then
                   begin
        	        if not (buscar1) then
                        begin
	       	        Taula.FieldByName('ALB_PAGO').AssTring:= dGeneral.proveed.FieldByName('CLI_FOR').asstring;
                          if Taula.FieldByName('ALB_PAGO').Asstring='1' then
                          CheckCont.checked:=True;
                        end;
		   Taula.fieldbyname('ALB_ST').asstring:='S';
                   end;
               end;

          if (lock) then
          Exit;

    if not Buscar1 then
    Taula.FieldByName('ALB_RE').AssTring:= dGeneral.proveed.FieldByName('G_REQ').asstring;
    end
    else
    begin
      	Missatge(Ms(284)+' '+ dbedit3.text+' '+ Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
          if dbedit3.enabled then
          dbedit3.setfocus;
    end;
end;



procedure TFrmAlbCompra.control(Sender: TObject);
begin
Edit1.Enabled:=False;
Dbserie.enabled:=False;
Ctrl:=True;
Lock:=false;
MaxIves.clear;
buscar1:=False;
Label4.Caption := 'Alta '+ Ms(288);
num_ant:='';
panel8.visible:=False;
label17.caption:='No Modificable';  //No tocar
VerFac:='';

    if Edit1.text<>'' then
    begin
    btnbuscar.retorna:='';
    Taula.refresh;
    buscar1:= Taula.locate( 'ALB_CLAVE', trim(Dbserie.text) + trim(Edit1.text),[]);
      if buscar1=True then
      begin
      checkcont.visible:=False;
      CheckFac.Visible:=False;
           try
           Taula.edit;
           except
           lock:=True;
           end;
 	       if lock then
       	       Missatge(Ms(150)+' '+Ms(157),Ms(105), Application, mb_ok+mb_iconHand);

                if (Taula.fieldbyname('ALB_FACT').asstring<>'')    {facturat}
                   or (Taula.fieldbyname('ALB_CONT').asstring<>'') then
      	        begin
                Missatge(Ms(613),ms(105)+' ! '+UPPERCASE(mS(150))+' NO MODIFICABLE', Application, mb_ok+mb_iconHand);

	          lock:=True;
                  panel8.visible:=True;

                     if Taula.fieldbyname('ALB_FACT').asstring<>'' then
                     label17.caption:=Ms(300)+' No Modificable';

                         if (Taula.fieldbyname('ALB_CONT').asstring='S') then
                	 begin
               		 AbreData( TDMConta,DMConta);
                          if not DmConta.Diario.Locate('Lin_tras','0/'+Dbserie.text+trim(Edit1.text),[]) then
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
                          label17.caption:=Ms(147)+' '+Ms(401)+' '+DmConta.Diario.fields[0].asstring+'   No Modificable';
                         CierraData(DMConta);
                         end;
	       end;

                if (not lock) and (BtnRebut.visible) then
		   if ComprovaPAgo(Dmcompras.Facrem,trim(Dbserie.text) + trim(Edit1.text)) then
		   begin
                   lock:=True;
                   panel8.visible:=True;
                   Btninf.enabled:=False;
                   end;
                  DBtotal.ReadOnly:=True;
	            Label4.Caption := Ms(288)+' '+ EDit1.text;
        	    Dbedit1.text:=taula.fieldbyname('ALB_FEC').asstring;
		    Dbedit3.text:=taula.fieldbyname('ALB_CLI').asstring;
        	    editDate1.text:=taula.fieldbyname('ALB_FECF').asstring;
	            Edit2.text:=Taula.FieldByName('ALB_VEH').AsString;
      		    Edt_dto.text:=Taula.fieldbyname('ALB_DTO').asstring;
                    if Taula.FieldByName('ALB_BLAN').AsString<>'' then
		    Edit4.text:=Taula.FieldByName('ALB_BLAN').AsString;
	            Edit5.text:=Taula.FieldByName('ALB_MON').AsString;
                    Edit7.text:=Taula.FieldByName('ALB_CEN').AsString;
                    num_ant:=Edit1.Text;
                   MostrarTienda;
                   MostrarClient;

                 if (DBtotal.Checked=True) and (factura<>'G_ALBC') then
	         VerTotal	              {Factura por totales}
                 else
                 begin
	         MostrarLinAlbara(Edit1.Text,Dbserie.Text,False,False);
		 Dbedit3.enabled:=False;
                 end;
	    end;
	end;

        if buscar1=False then
        Taula.Append;

   if not lock then
   Btninf.enabled:=False;
end;



procedure TFrmAlbCompra.FormKeyPress(Sender: TObject; var Key: Char);
begin
       if (key = #13) then
       begin
       GridLin.Enabled := True;
       perform(wm_nextdlgctl,0, 0);
       key:= #0;
       end;

       if (key = #27) and  not (Dbtotal.focused) then         
       begin                       { No ha passat per la funció Control }
           if not(ctrl) then
           close
 	   else
           begin
               if buscar1=True then      { ESC a la Capcalera , abans de grabar comprova si es correcta }
               begin
               CapcaleraCorrecte;
    	           if cap_correcte then
                   Grabar(0);
               end
               else
               begin                      { ESC a la Capcalera i com que es una alta Ctrl:=false }
                ctrl:=false;
       		Grabar(0);
               end;
           end;
       end;
end;



procedure TFrmAlbCompra.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
  if DBserie.Focused then
  Exit;
 	if (Ord(key) = 40)  then
	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38)  then
	perform(wm_nextdlgctl,1,0);

	if (ord(Key)=113) and (EditConta1.focused) then
        BtnBuscar2.SearchBtnClick(Self);
end;



procedure TFrmAlbCompra.FormClose(Sender: TObject; var Action: TCloseAction);
var
car:Char;
begin
tancant:=True;

if (Dbtotal.focused) then
DBtotal.OnExit:=nil;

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
 CierraData(DmCompras);
 Action := caFree;
end;




procedure TFrmAlbCompra.BtnSalirClick(Sender: TObject);
begin
	close;
end;


procedure TFrmAlbCompra.BtnAnularClick(Sender: TObject);
begin
if not panel3.enabled then
Exit;
   if (edit1.text='') and (ctrl=false) and (factura<>'G_FC') then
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
     if (buscar1) then
     begin
        if (lock) and  not (btnRebut.visible)
           or (btnrebut.visible) and (Taula.fieldbyname('ALB_CONT').ASstring='S') then
        Exit;
	if missatge(Ms(239)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
   	begin
    	DBEdit1.OnExit:=nil;
	Taula.delete;
        dbserie.Enabled:=True;
        dbserie.setfocus;
	end;
     end;
end;
end;



procedure TFrmAlbCompra.GridLinEnter(Sender: TObject);
begin
If (not Ctrl) then
begin
Edit1.setfocus;
Exit;
end;
   if Panel9.visible=True then
   begin
   EditDate2.setfocus;
   Exit;
   end;
	  CapcaleraCorrecte;
    if cap_correcte then
    begin
    if factura='G_ALBC' then
    BtnLote.Visible:=True;

    Panel3.Enabled:=False;
    Panel10.visible:=True;
    GridLin.Col:=0;
    GridLin.Row:=1;
    KeyPreview:=False;
    BusquedaArt;
    end;
end;


procedure TFrmAlbCompra.GridLinKeyPress(Sender: TObject; var Key: Char);
begin
        if (key = #27) then
	begin
        Key := #0;
        GridLin.Col:=0;
        GridLin.Row:=1;
            	if  not(tancant) then
                begin
               	edt_dto.enabled:=True;
            	edt_dto.SetFocus;
                end
                else
    	   	Grabar(0);
       	end;

        if (Gridlin.Col=1) then
        begin
        if (key = #9) Then
        Gridlin.Col:=2;
      	key:=#0;
        Exit;
        end;

        if (Gridlin.Col=3) then  //envase
        begin
        Gridlin.Col:=4;
      	key:=#0;
        Exit;
        end;
       
            //Importe a 0  deixa teclejar l'importi calcula el preu  // silvia
       if (Gridlin.col=8) and (Gridlin.Cells[8,Gridlin.Row]='0'+DecimalSeparator+'00') then
       Edit_imp:=True;


           if (Gridlin.col>7) and not (Edit_imp) then   {IMPORTE pasa a la siguiente linea}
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


        if (key<>#9) and (Gridlin.Cells[0,Gridlin.Row]='') and (Gridlin.Col>0) then
        begin
        key:=#0;
        Gridlin.Col:=0;
        Exit;
        End;
              { Controla que s´entrin numeros,decimal,Supr o el - }
         if  not (fabrica) then
         begin
            if (not (key in ['0'..'9', DecimalSeparator, #8,'-']))
                or (GridLin.Col=0) and (key in [ DecimalSeparator,'-']) then
            begin
  	    key:=#0;
  	    Exit;
   	    end;
         end;

       if Ini_editar=True then         { Inicio de la Edición }
       begin
        Ini_editar:=false;
        Gridlin.Cells[Gridlin.Col,Gridlin.Row]:=key;
       end
       else
       begin
           case Gridlin.Col of
           3 : key:= #0;
	   4: key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],canDec,canMax);
           5 : key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],pvDec,pvMax);
      	   2,6: key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],2,6);
	   8: key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],2,12);
           end;
       end;
end;



procedure TFrmAlbCompra.GridLinKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    case key of
    119: BtnAnulaLinClick(Self);
     45: BtnInsertClick(Self);
    115: begin                  // TECLA F4
	 if (Gridlin.Col=0) then
         begin
	      key:=0;
         Tag:=-1;
         Buscar14.SearchBtnClick(Self);
            if Buscar14.retorna <> '' then
            begin
            Buscar14.retorna:='';
                if Gridlin.Col=0 then
                MostrarDescripcioArticle(GridLin.Row,False)
                else
                key:=9;
            end;
    	 end;
     end;

113,114: begin                  {F2/F3 }
	 if (Gridlin.Col=0)  or (Gridlin.col=11) then
         begin
	 if (Gridlin.Col=0) then
         begin
             if (key=114) then   // TECLA F3
             begin
             Tag:=strtoint(Dbedit3.text);
               BtnBuscar.Datasource:= Dgeneral.DATARTPROV;
     	       BtnBuscar.Camps.Clear;
   	       BtnBuscar.Camps.Add('+0 '+Ms(94));
	       BtnBuscar.Camps.Add('+4 '+Ms(34));
               BtnBuscar.Camps.Add('+3 '+Ms(202));
	       BtnBuscar.Field := Dgeneral.ArtProv.fields[4];
             end
             else
             BusquedaArt;        // TECLA F2
          end;
	      key:=0;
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


procedure TFrmAlbCompra.DBEdit3Enter(Sender: TObject);
begin
   BtnBuscar.Datasource:=dGeneral.DataProv;
   BtnBuscar.Camps.Clear;
   BtnBuscar.Camps.Add('+0 '+Ms(0));
   BtnBuscar.Camps.Add('+1 '+Ms(34));
   BtnBuscar.Camps.Add('+2 '+Ms(2));
   BtnBuscar.Camps.Add('+7 '+Ms(41));
   BtnBuscar.Field := dGeneral.Proveed.Fields[1];
end;


procedure TFrmAlbCompra.DBEdit3Exit(Sender: TObject);
begin
MostrarClient;
end;


procedure TFrmAlbCompra.Edit1Enter(Sender: TObject);
begin
SourceCapcalera;
end;


procedure TFrmAlbCompra.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',#8]) then
key:=#0;
end;


procedure TFrmAlbCompra.Edt_dtoExit(Sender: TObject);
begin
try
strtoFloat(edt_dto.Text);
except
Edt_dto.text:='0';
end;
 CalcularTotal;
 VerContado;
end;


procedure TFrmAlbCompra.VerContado;
begin
	if (checkCont.Checked=True) and not (lock) then
        begin            { pago al contado}
	Panel9.visible:=True;
             try
             if DGENERAL.FPAGO.Locate('G_COD',Taula.fieldbyname('ALB_PAGO').asstring,[]) then
             EditConta1.Text:=DGENERAL.Fpago.fieldbyname('G_BAN').asstring;
             except
             end;
    	EditDate2.text:= DbEdit1.Text;
	EditConta1.setfocus;
        end
        else
        Grabar(0);
end;


procedure TFrmAlbCompra.Edt_dtoKeyPress(Sender: TObject; var Key: Char);
begin
if (key=#13) then
perform(wm_nextdlgctl,0, 0);
end;


procedure TFrmAlbCompra.Edit1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if key=113 then
btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmAlbCompra.DBEdit3KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if key=113 then         // Se pulsó la tecla F2 
btnbuscar.SearchBtnClick(Self);
end;



procedure TFrmAlbCompra.DBEdit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconhand);
cap_correcte:=False;
end;


procedure TFrmAlbCompra.DBEdit1Exit(Sender: TObject);
begin
DBedit1.color:=clwhite;
label11.caption:=Ms(24+DayofWeek(strTodate(dbedit1.text)));
end;


procedure TFrmAlbCompra.BtnHelpClick(Sender: TObject);
begin
Application.HelpCommand(help_context,HelpContext);
end;


procedure TFrmAlbCompra.FormCreate(Sender: TObject);
Begin
AbreData( TDMcompras,DMCompras);
  {**** Nº decimals i enter per la Quantitat****}
  canDec:=bases.empresa.fieldbyname('em_cand').AsInteger;
  canMax:=canDec+bases.empresa.fieldbyname('em_cane').asinteger;
  if (canDec>0) then
  canMax:=canMax+1;
   {**** Nº decimals i enter per al Preu Compra ****}
  pvDec:=Bases.empresa.fieldbyname('EM_FCD').AsInteger;
  pvMax:=pvDec+bases.empresa.fieldbyname('EM_FCE').asinteger;
    if (pvDec>0) then
    pvMax:=pvMax+1;

    Label12.Caption := Ms(197)+' Fra';

Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[]);

if frm_General.Actual then
begin                           { Albaranes }
 caption:=Ms(362);
factura:='G_ALBC';
Label12.Caption:=Ms(197)+' Alb.';
Label6.Caption:=Ms(198);
Tlineas:= Dmcompras.Albml;
NomDSource:=Dmcompras.DATALBMC;
BtnRebut.visible:=False;
dbTotal.visible:=False;
checkcont.visible:=False;
Helpcontext:=801;
Dbtotal.Visible:=False;
end
else
begin
     if frm_General.Label1.caption<>'' then  {Ejercicio Cerrado}
     Btnok.Enabled:=False;

BtnPed.visible:=False;     { Facturas }
caption:=Ms(407)+Ms(396);
factura:='G_FC';
Edit5.Visible:=False;
Edit7.Visible:=False;
panel3.color:=$0089B6F8;
Tlineas:= Dmcompras.Facml;
NomDSource:=Dmcompras.DATAFACMC;
CheckFac.TabStop:=False;
panel6.width:= 570;
panel6.left:=199;
panel6.Top:=23;
end;

Inicializar;

Label33.Caption := MS(171);
Label32.Caption := MS(496);
Label1.Caption := MS(150);
Labelt6.Caption := MS(78);
BtnTools.Hint:=Ms(333)+' Alt-D';
BtnPed.Hint:=Ms(319)+' Alt-P';

       Taula:=NomDsource.Dataset as Ttable;
cli_req.DataSource:=NomDSource;
DBtotal.DataSource:=NomDSource;
checkcont.caption:=Ms(75);
    tancant:=false;
    Maxives:=TStringList.Create;
    cap_correcte:=True;
    Label4.Caption:=Ms(288);
    GridLin.Cells[0,0]:='Art. Compra';
    GridLin.Cells[1,0]:=Ms(34);
    GridLin.Cells[2,0]:=Ms(159);
    GridLin.Cells[3,0]:='Env.';
    GridLin.Cells[4,0]:=Ms(200);
    GridLin.Cells[5,0]:=Ms(202);
    GridLin.Cells[6,0]:=Ms(49);  {dte}
    GridLin.Cells[7,0]:=Ms(496);  {P.V}
    GridLin.Cells[8,0]:=Ms(203);
    GridLin.Cells[9,0]:='Iva';
    Gridlin.ColWidths[10]:=0;     {Fab.}
    GridLin.Cells[11,0]:='Alm';
    GridLin.Cells[12,0]:=mS(78);
    Gridlin.ColWidths[13]:=0;   {Multiplicar pvp*canti o pvp*uni}

     DBedit1.Text:=datetostr(date);
     EditDate1.Text:=datetostr(date);

 if usu_ser<>'' then
 Bases.Gserie.locate('g_cod',usu_ser,[])
 else
 Bases.Gserie.First;

    DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;
    label14.Caption:=Ms(49);
    label16.Caption:=Ms(254);
    Label2.Caption := Ms(197);
    Label3.Caption := Ms(284);
    label22.caption := MS(253);
    label26.caption := MS(197);
    label27.caption := MS(380);
    label30.caption :='F3 - Buscar '+ MS(101)+' '+Ms(284);
    label31.caption :='F4 - Buscar '+MS(228);

    BtnRebut.Hint := 'Regenerar '+Ms(43);
    BtnAnular.Hint:= Ms(177)+Ms(288)+' Alt-B';

Buscar14.Datasource:=Dgeneral.DatartProv;
Buscar14.Camps.Clear;
Buscar14.Camps.Add('+0 '+Ms(94));
Buscar14.Camps.Add('+2 '+Ms(284));
Buscar14.Camps.Add('+4 '+Ms(2));
Buscar14.Camps.Add('+3 '+Ms(202));
Buscar14.Field := Dgeneral.ARTPROV.Fields[4];
Taula1:=dGeneral.DataArt.dataset as ttable;

 tar_act:=BuscaTarAct(datetostr(date));
end;



procedure TFrmAlbCompra.BtnAnulaLinClick(Sender: TObject);
var
l,i:integer;
Bus_iva:boolean;
begin
If not (gridlin.enabled) or (Btnlote.Visible) and (dgeneral.LOTE.Locate('LIN_CLAVE',trim(Dbserie.text) + trim(Edit1.text),[])) then
Exit;
	if Missatge(Ms(205),Ms(105), Application,mb_yesno +mb_iconquestion+ mb_DefButton2)=6 then
	begin
    MaxIves.clear;
  	Gridlin.RemoveRow;
       	  for i:=1 to gridlin.RowCount-1 do
          begin
          Bus_iva:=False;
          if gridlin.Cells[0,i]<>'' then
          begin
       		for l:=0 to MaxIves.count-1 do
       		begin
                if MaxIves.strings[l]=gridlin.cells[9,i] then
       		 Bus_iva:=true;
                end;
                if (not bus_iva) and (MaxIves.count<3) then
	         MaxIves.add(gridlin.cells[9,i]);
            end;
            end;
   	CalcularTotal;
    end;
end;



procedure TFrmAlbCompra.BtnInsertClick(Sender: TObject);
begin
If gridlin.enabled then
begin
 if (Btnlote.Visible) and (dgeneral.LOTE.Locate('LIN_CLAVE',trim(Dbserie.text) + trim(Edit1.text),[])) then
 Exit;
    if Missatge(Ms(206)+' ?',Ms(105), Application,mb_yesno + mb_iconquestion)=6 then
    Gridlin.InsertRow;
end;
end;



procedure TFrmAlbCompra.DBSerieEnter(Sender: TObject);
begin
Inicializar;
end;


procedure TFrmAlbCompra.Inicializar;
begin
if factura<>'G_ALBC' then
checkcont.visible:=True;
Label29.caption:='';
Panel9.visible:=False;
CheckCont.Checked:=False;
DBtotal.ReadOnly:=False;
EditConta1.Text:='';
Edit3.Text:='';
Editt2.Text:='';
Edit5.Text:='';
Edit7.Text:='';
Edit4.Text:='0';
panel8.visible:=False;
DBEdit3.OnExit:=DBEdit3Exit;
DBEdit1.OnExit:=DBEdit1Exit;
 Edit1.OnExit:=control;
 keypreview:=true;
edit1.text:='';
edit2.text:='';
Edit1.Enabled:=True;
label11.caption:='';
   ctrl:=False;
   buscar1:=false;
   DBEdit3.text:='';
   DBEdit3.enabled:=True;
   GridLin.Enabled := False;
   edt_dto.enabled := False;
   edt_dto.Text:='';
   CheckFac.Visible:=True;
   CheckFac.Checked:=False;
Panel10.visible:=False;
Btnlote.Visible:=False;
   BorrarCalculs;
Gridlin.EmptyAll;
GridLin.RowCount := 2;
end;



procedure TFrmAlbCompra.GridlinGetCellAlignment(Sender: TObject; ARow,
  ACol: Integer; var HorAlignment: TAlignment;
  var VerAlignment: TVerticalAlignment);
begin
if Arow=0 then
HorAlignment:=taCenter
else
  begin
	 if Acol<=1 then
	 HorAlignment:=taLeftJustify
	 else
	 HorAlignment:=taRightJustify;
  end;
end;


procedure TFrmAlbCompra.GridlinGetCellColor(Sender: TObject; ARow,
  Acol: Integer; AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
begin
  if (Arow=0) then
  Afont.Color:=CLwhite
  else
  begin
        if (Acol=8) then
        begin
        Afont.Color:=$00000095;
        Afont.Style:=[fsbold];
        end
        else
        Afont.Color:=ClBlack;
  end;

    if (Arow>0) and (factura='G_ALBC') then    //TE LOTE
    begin
      if Dgeneral.LOTE.locate('LIN_CLAVE'+';'+'LIN_NL',vararrayof([trim(Dbserie.text)+trim(Edit1.text),Arow]),[]) then
      Afont.Color:=clGreen;
    end;


    if (Arow>0) and (Gridlin.Cells[13,Arow]='1')  then
    Afont.Color:=clblue;        //uni*pvp

    if (Arow>0) and (gdFocused in AState)   then
    begin
    ABrush.color:=$00D96C00;
    Afont.Color:=Clwhite;
    end;
end;


procedure TFrmAlbCompra.GridlinBeforeEdit(Sender: TObject; col, row: Integer);
begin
art_ant:=Gridlin.Cells[Col,Row];
Ini_Editar:=True;
Edit_imp:=False;
end;



procedure TFrmAlbCompra.GridlinAfterEdit(Sender: TObject; col, row: Integer);
var
quant:real;
begin
Ini_Editar:=False;
    Case Col of
       0 :MostrarDescripcioArticle(Row,False);
       2 :begin
          if (Gridlin.Cells[3,Row]='0') or (Gridlin.Cells[3,Row]='') then
          Gridlin.Cells[4,Row]:= Gridlin.Cells[2,Row]
          else
             begin
             Gridlin.Cells[Col,Row]:= FormatNum(2,Gridlin.Cells[Col,Row],2,6);
               quant:= strtofloat(Gridlin.Cells[Col,Row])*strtofloat(Gridlin.Cells[3,Row]);
             Gridlin.Cells[4,Row]:= FormatNum(2,floattostr(quant),3,9);
             end;
          end;
       4 : Gridlin.Cells[Col,Row]:= FormatNum(2,Gridlin.Cells[Col,Row],3,9);
       8 : begin
            if Edit_imp then   //Import teclejat, fa el calcul
             try
             Edit_imp:=False;
             Gridlin.Cells[5,Row] :=floattostr(strtofloat(Gridlin.Cells[8,Row])/strtofloat(Gridlin.Cells[4,Row]))  ; // Total/Cant.
             Gridlin.Cells[5,Row]:= FormatNum(7,Gridlin.Cells[5,Row],pvDec,12);
             except
             end
             else
             Gridlin.Cells[8,Row]:= art_ant;  { tecla supr.}
           end;
       9 : Gridlin.Cells[Col,Row]:= art_ant;  { Iva  }
   end;
CalcularTotal;
end;



procedure TFrmAlbCompra.GridlinSelectCell(Sender: TObject; ACol,
  ARow: Integer; var CanSelect: Boolean);
begin
   if (ACol=0)  or (Acol=11) then
   begin
      Case ACol of
        0 : BusquedaArt;
       11 : begin
       	    Dsource := dGeneral.DataAlm;
	    BtnBuscar.Datasource:= Dsource;
    	    BtnBuscar.Camps.Clear;
   	    BtnBuscar.Camps.Add('+0 '+Ms(0));
	    BtnBuscar.Camps.Add('+1 '+Ms(34));
	    BtnBuscar.Field := (BtnBuscar.DataSource.DataSet as TTable).Fields[1];
            end;
        end;
   end;
	if ACol<3 then
        begin
              Label29.caption:='';
 	        if (Gridlin.Cells[0,Arow]<>'')
	          and (pos('/',Gridlin.Cells[0,Arow])<>0) then
                VerTitul(Arow);
         end;
end;



procedure TFrmAlbCompra.VerTitul(Posg:Integer);
var
art_alb:string;
begin
if Gridlin.Cells[0,Posg]='' then
Exit;
    art_alb:=copy(Gridlin.Cells[0,Posg],1,pos('/',Gridlin.Cells[0,Posg])-1);
    Label29.caption:='';

try             	{ Ensenya el títul de la Subcompta }
   if (Gridlin.Cells[12,posg]<>'') then
   begin
    if Dgeneral.ARTCLI.locate('ART_COD'+';'+'ART_CLI',vararrayof([art_alb,Gridlin.Cells[12,posg]]),[])
                and (Dgeneral.ARTCLI.fieldbyname('ART_CTA').asstring<>'') then
     begin
     DGeneral.Cuenta.locate('G_COD',dGeneral.ARTCLI.fieldbyname('ART_CTA').asstring,[]);
         Label29.caption:=Dgeneral.ARTCLI.fieldbyname('ART_CTA').asstring+' - '+DGeneral.Cuenta.fields[1].asstring;
     DGeneral.Gcentro.locate('G_COD',dGeneral.ARTCLI.fieldbyname('art_cen').asstring, []);
            Label29.caption:=Label29.caption+'       '+dGeneral.Gcentro.fields[0].asstring+' - '+dGeneral.Gcentro.fields[1].asstring;
     end;
   end;

    if Label29.caption='' then
    begin
      if (dGeneral.Artprov.locate('art_cod'+';'+'art_num',vararrayof([art_alb,Trim(copy(Gridlin.Cells[0,Posg],pos('/',Gridlin.Cells[0,Posg])+1,6))]),[])) then
      begin
      DGeneral.Cuenta.locate('G_COD',dGeneral.Artprov.fieldbyname('art_cta').asstring, []);
           Label29.caption:=dGeneral.Artprov.fieldbyname('art_cta').asstring+' - '+DGeneral.Cuenta.fields[1].asstring;
      DGeneral.Gcentro.locate('G_COD',dGeneral.Artprov.fieldbyname('art_cen').asstring, []);
            Label29.caption:=Label29.caption+'       '+dGeneral.Gcentro.fields[0].asstring+' - '+dGeneral.Gcentro.fields[1].asstring;
      end;
    end;

except
end;
end;


procedure TFrmAlbCompra.BusquedaArt;
begin
Tag:=2;
      	Dsource := dGeneral.DataArt;
     	BtnBuscar.Datasource:= Dsource;
        BtnBuscar.Camps.Clear;
     	BtnBuscar.Camps.Add('+0 '+Ms(94));
        BtnBuscar.Camps.Add('+2 '+Ms(34));
        BtnBuscar.Field := dGeneral.Articulo.Fields[2];
end;



procedure TFrmAlbCompra.btnBuscarClick(Sender: TObject);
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




procedure TFrmAlbCompra.BtnOkClick(Sender: TObject);
begin
if not (Edt_dto.focused) and not (Panel9.visible) then
begin
CapcaleraCorrecte;
     if cap_correcte then
     begin
        if (checkCont.Checked=True) and not (lock) then
        VerContado
        else
        Grabar(6);
     end;
end;
end;



procedure TFrmAlbCompra.BtnInfClick(Sender: TObject);
begin
FrmImpriAlb:=TfrmImpriAlb.create(self);
FrmImpriAlb.factura:=factura;
if (num_ant<>'') then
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


procedure TFrmAlbCompra.BtnToolsClick(Sender: TObject);
begin
if (ctrl) then
begin
FrmConFacm:=TFrmconFacm.create(self);
   with FrmConFacm do
   try
      If factura='G_ALBC' then
      begin
      Dbedit9.DataSource:=DmCompras.DATALBMC;
      DbPago.DataSource:=DmCompras.DATALBMC;
      panel1.visible:=True;
      panel3.visible:=True;
      end;
   Showmodal;
   finally
   free;
   end;
end;
end;


procedure TFrmAlbCompra.BtnRebutClick(Sender: TObject);
begin
if (Ctrl) and (buscar1=True) then
begin
if missatge(BtnRebut.Hint+' ?',Ms(105),application,mb_yesno +mb_iconquestion)<>6 then
Exit;
   if ComprovaPAgo(Dmcompras.Facrem,trim(Dbserie.text) + trim(Edit1.text)) then
   Exit;
      CreaPAgo(Taula,Dmcompras.Facrem,'','');
      Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconInformation);
      Lock:=True;
      Grabar(0);
end;
end;


procedure TFrmAlbCompra.DBtotalExit(Sender: TObject);
begin
if not cap_correcte then
Dbedit1.SetFocus
else
 if (DbTotal.Checked=True) and (Ctrl) then
 PorTotales;
end;


procedure TFrmAlbCompra.DBtotalEnter(Sender: TObject);
begin
if not Ctrl then
Edit1.setfocus
else
CapcaleraCorrecte;
end;


procedure TFrmAlbCompra.Edit4KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
Key:=0;
end;

procedure TFrmAlbCompra.Edit4KeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmAlbCompra.Edit4Change(Sender: TObject);
begin
CalcularTotal;
end;


procedure TFrmAlbCompra.BtnCuadreClick(Sender: TObject);
begin
if not dbtotal.Checked then
panel7.visible:=True;
end;



procedure TFrmAlbCompra.DBSerieExit(Sender: TObject);
begin
edit1.setfocus;
end;

procedure TFrmAlbCompra.EditConta1Enter(Sender: TObject);
begin
KeyPreview:=True;
    BtnBuscar2.Camps.clear;
    BtnBuscar2.Datasource:= DGeneral.DataCuenta;
    BtnBuscar2.Camps.Add('+0 '+Ms(0));
    BtnBuscar2.Camps.Add('+1 '+Ms(36));
    BtnBuscar2.Camps.Add('+2 '+Ms(2));
    BtnBuscar2.Field := DGeneral.Cuenta.Fields[1];
end;


procedure TFrmAlbCompra.EditConta1Exit(Sender: TObject);
begin
   if not(DGeneral.Cuenta.locate('G_COD',editConta1.text, [])) then
   begin
   Missatge(editconta1.text+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconstop);
   editConta1.setfocus;
   end
   else
   label28.caption:=DGeneral.Cuenta.fields[1].asstring;
end;


procedure TFrmAlbCompra.Edit2Exit(Sender: TObject);
begin
if not buscar1 then
Editdate1.text:=Dbedit1.text;
end;


procedure TFrmAlbCompra.Panel9Enter(Sender: TObject);
begin
Label28.caption:='';
end;


procedure TFrmAlbCompra.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmAlbCompra.Edit5Enter(Sender: TObject);
begin
   BtnBuscar.Camps.Clear;
BtnBuscar.Datasource:=DGeneral.DATACLI;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(36));
BtnBuscar.Field :=DGeneral.CLIENTES.Fields[1];
end;


procedure TFrmAlbCompra.MostrarTienda;
var
troba:boolean;
begin
if (Edit5.Text='') then
Exit;
     troba:= dGeneral.CLIENTES.Locate('CLI_COD',Edit5.text,[]);
 if troba then
 editt2.Text:=dGeneral.CLIENTES.FieldByName('CLI_RAZ').asstring;
          if (lock) then
          Exit;

  if not troba then
  begin
  Missatge(Ms(78)+' '+ edit5.text+' '+ Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
  Edit5.Text:='';
    if Edit5.enabled then
    Edit5.setfocus;
  end;
end;



procedure TFrmAlbCompra.MostrarFab;
begin
if (Edit7.Text='') then
Exit;
  if not dGeneral.PROVEED.Locate('G_COD',Edit7.text,[]) then
  begin
  Missatge(Ms(171)+' '+ edit7.text+' '+ Ms(156), Ms(105), Application, mb_ok+mb_iconHand);
  Edit7.Text:='';
    if Edit7.enabled then
    Edit7.setfocus;
  end;
end;


procedure TFrmAlbCompra.Edit5Exit(Sender: TObject);
begin
MostrarTienda;
end;


procedure TFrmAlbCompra.EditDate2Exit(Sender: TObject);
begin
Grabar(0);
end;


procedure TFrmAlbCompra.BtncopClick(Sender: TObject);
var
i,modo:integer;
Clave:string;
tipo:boolean;
begin
if (DBedit3.Text='') or (buscar1=True) then
Exit;

modo:=(Sender as TSpeedButton).tag;

tipo:=False;

if modo=2 then    //pasa les comandes a albarà
tipo:=True;

FrmAlbCop:=TFrmAlbCop.create(self);
FrmAlbCop.clieTic:=DBEDit3.Text;

case modo of
1: FrmAlbCop.label1.Caption:='COPIAR del';
3: FrmAlbCop.label1.Caption:='MODIFICAR';
end;

	   with FrmAlbCop do
	   try
           TaulaC:=Taula;
           TaulaCl:=Tlineas;
           pedi:=tipo;

           if tipo then   //pasa les comandes a albarà
           begin
           TaulaC:=DmCompras.ALBMPED;
           TaulaCl:= Dmcompras.Albmlp;
           end;

           Caption:='  '+Edit3.Text;
           showmodal;
	   finally
           Clave:=Bases.Query3.fieldbyname('ALB_CLAVE').asstring;
                if (copiar) and (modo<>3) then
                begin
                   for I:=0 to DBGrid1.SelectedRows.Count -1 do
                   begin
                   Bases.Query3.Bookmark:=DBGrid1.SelectedRows.items[I];
                   Clave:=Bases.Query3.fieldbyname('ALB_CLAVE').asstring;
                   if tipo then //pasa les comandes a albarà
                   edit6.text:=Clave;
                   MostrarLinAlbara(Clave,'',tipo,True);
                   end;
                end;
           tipo:=copiar;
	   free;
	   end;

   if (tipo) and (modo=3) then    //Ensenya l'albarà, l'ha trobat
   begin
     if Ctrl then
     Taula.Cancel;
   Taula.locate( 'Alb_clave', Clave,[]);
       Edit1.Text:=Taula.fieldbyname('ALB_NUM').asstring;
       Dbserie.keyvalue:=Taula.fieldbyname('ALB_serie').asstring;
       DBEDit3.Text:=Taula.fieldbyname('ALB_CLI').asString;
       Dbedit1.Text:=Taula.fieldbyname('ALB_FEC').asString;
    Edit1.OnExit:=nil;
       Control(Sender);
   end;

    if tipo then
    begin
     if (DBtotal.Checked) and (DBtotal.visible) then
     DBtotal.setfocus
     else
     Gridlin.setfocus;
    end;
end;



procedure TFrmAlbCompra.BtnFabClick(Sender: TObject);
begin
if Missatge(Ms(0)+' '+Ms(171)+' Continuar ?',Ms(105),Application,mb_yesno +mb_iconQuestion+mb_defbutton2)=6 then
begin
fabrica:=True;
panel12.color:=Clgreen;
end
else
begin
panel12.color:=ClRed;
fabrica:=False;
end;
end;



procedure TFrmAlbCompra.BtnPdfClick(Sender: TObject);
var
  i:HWND;
 Ruta_Pdf: string;
begin
Ruta_Pdf:= Bases.Empresa.fieldbyname('EM_PDF').asstring;

if factura='G_FC' then
Ruta_Pdf:= Ruta_Pdf+'\'+Dbserie.text+edit1.Text+'.PDF'
else
Ruta_Pdf:= Ruta_Pdf+'\ALB'+Dbserie.text+edit1.Text+'.PDF';

i := ShellExecute(Handle,'open',
             Pchar(Ruta_Pdf),
             nil,
             nil,
             SW_SHOW);

  if (i < 32) and (factura='G_FC') then  //no ho troba per DOCUMENT i ho busca per FACTURA
  begin
  Ruta_Pdf:= Bases.Empresa.fieldbyname('EM_PDF').asstring+'\Factura '+Edit2.text+'.PDF';
  i := ShellExecute(Handle,'open', Pchar(Ruta_Pdf),  nil,nil,SW_SHOW);
  end;

  if (i < 32) then
  Missatge(Ruta_Pdf+' '+Ms(156), Ms(105), Application, mb_ok+mb_iconExclamation);
end;



procedure TFrmAlbCompra.DBtotalClick(Sender: TObject);
begin
if factura='G_FC' then //no tocar
BtnCop.Visible:=not(DBtotal.Checked);
end;


procedure TFrmAlbCompra.Edit7Exit(Sender: TObject);
begin
MostrarFab;
end;


procedure TFrmAlbCompra.btnUtilsClick(Sender: TObject);
var
i:integer;
numC,Codi:string;
begin
  if missatge('Revisar '+Ms(344)+' ?',Ms(105),application,mb_yesno +MB_ICONQUESTION)<>6 then
  Exit;

   for i:=1 to gridlin.RowCount-1 do
   begin
   Codi:=copy(Gridlin.Cells[0,i],1,pos('/',Gridlin.Cells[0,i])-1);
   numC:=copy(Gridlin.Cells[0,i],pos('/',Gridlin.Cells[0,i])+1,6);

     if (dGeneral.Artprov.locate('art_cod'+';'+'art_num'+';'+'art_prov',vararrayof([codi,numC,DBEdit3.Text ]),[])) then
     try
          if dGeneral.Artprov.FieldByName('ART_CENV').AsString<>'' then
          begin
          Gridlin.Cells[3,i]:=dGeneral.Artprov.FieldByName('ART_CENV').AsString;

           if dGeneral.Artprov.FieldByName('ART_MU').AsBoolean=True then
           begin
           Gridlin.Cells[13,i]:='1';   { uni*pvp }
           Gridlin.Cells[2,i]:=Gridlin.Cells[4,i];
           Gridlin.Cells[4,i]:=FormatNum(2,floattostr( strtofloat(Gridlin.Cells[2,i])*strtofloat(Gridlin.Cells[3,i])),3,9);
           end
           else
           Gridlin.Cells[2,i]:=FormatNum(2,floattostr( strtofloat(Gridlin.Cells[4,i])/strtofloat(Gridlin.Cells[3,i])),2,6);
          end;
      except
      end;
   end;
          CalcularTotal;
Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconInformation);
end;




procedure TFrmAlbCompra.BtnloteClick(Sender: TObject);
var
codart:string;
begin
if (buscar1) and (Gridlin.Cells[0,Gridlin.Row]<>'') then    //modificar alb.
begin
CodArt:=Trim(Gridlin.Cells[0,Gridlin.Row]);
  if pos('/',Gridlin.Cells[0,Gridlin.Row])>0 then
  CodArt:=Trim(copy(Gridlin.Cells[0,Gridlin.Row],1,pos('/',Gridlin.Cells[0,Gridlin.Row])-1));

FrmAlbLote:=TFrmAlbLote.create(self);
   with FrmAlbLote do
   try
   if strtofloat(Gridlin.Cells[2,Gridlin.Row])=0 then
   canti:=strtofloat(Gridlin.Cells[4,Gridlin.Row])
   else
   canti:=strtofloat(Gridlin.Cells[2,Gridlin.Row]);    //CAJAS O QUANTITAT

   if canti<0 then
   canti:=canti*-1;

   caption:=CodArt+' - '+Gridlin.Cells[1,Gridlin.Row];
   claveA:= trim(Dbserie.text) + trim(Edit1.text);
   Tag:= Gridlin.Row;
   Showmodal;
   finally
   free;
   end;
 Gridlin.col:=1; //no tocar
 if Gridlin.Row< Gridlin.RowCount-1 then
 Gridlin.Row:= Gridlin.Row+1;
 Gridlin.col:=0;
end;

end;

end.

