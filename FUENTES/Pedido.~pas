unit Pedido;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,  DBGrids, DBCGrids, IniFiles, Utils,
  Editdate, Menus,  buscar1, EditGrid, ImgList, Dbnum,Variants;

type
  TFrmPedido = class(TForm)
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
    BtnInsert: TSpeedButton;
    Edit1: TEdit;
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
    Panel8: TPanel;
    Label17: TLabel;
    cli_req: TDBCheckBox;
    Edit3: TEdit;
    BtnTools: TSpeedButton;
    QueryCli: TQuery;
    DSCli: TDataSource;
    Labelt6: TLabel;
    Edit5: TEdit;
    Editt2: TEdit;
    buscar14: Tbuscar1;
    Labelv: TLabel;
    Label32: TLabel;
    BtnCop: TSpeedButton;
    BtnCop1: TSpeedButton;
    Gridlin: TEditGrid;
    Edit7: TEdit;
    Label33: TLabel;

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
    procedure Edit1KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBEdit3KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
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
    procedure BtnOkClick(Sender: TObject);
    procedure BtnInfClick(Sender: TObject);
    procedure BtnToolsClick(Sender: TObject);
    procedure Edit4KeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure Edit4KeyPress(Sender: TObject; var Key: Char);
    procedure Edit4Change(Sender: TObject);
    procedure DBSerieExit(Sender: TObject);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
    procedure Edit5Enter(Sender: TObject);
    procedure Edit5Exit(Sender: TObject);
    procedure EditDate2Exit(Sender: TObject);
    procedure Edt_dtoKeyPress(Sender: TObject; var Key: Char);
    procedure BtnCopClick(Sender: TObject);
    procedure Edit7Exit(Sender: TObject);
    private
    { Private declarations }
    suma_bru1,suma_bru2,suma_bru3,cli_dto:real;
    num_ant,centro,art_ant:string;
    Maxives:TStringList;  	{ s´hi guarda el tipus d'iva }
    Ini_editar,cap_correcte,Ctrl : boolean;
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
    procedure MostrarTienda;
    procedure MostrarFab;
   public
    { Public declarations }
 end;

var
  FrmPedido: TFrmPedido;

implementation

{$R *.DFM}
uses DataBases, Idiomas, General,BorraAlb,Imprialb, UCrear, DmGeneral,
DmCompra, ConFacm, GridProv, DmContab, RepAlbara, AlbCop;

 
procedure TFrmPedido.MostrarFab;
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


procedure TFrmPedido.SourceCapcalera;
begin
BtnBuscar.Datasource:=NomDSource;
    BtnBuscar.Camps.Clear;
    BtnBuscar.Camps.Add('+1 '+Ms(435));
    BtnBuscar.Camps.Add('+2 Serie');
    BtnBuscar.Camps.Add('+4 '+Ms(197));
    BtnBuscar.Camps.Add('+3 '+Ms(284));
    BtnBuscar.Camps.Add('+5 '+Ms(203));
    BtnBuscar.Camps.Add('+9 '+Ms(330));
    BtnBuscar.Camps.Add('+18 '+Ms(198));
BtnBuscar.Field := Taula.Fields[1];
end;


procedure TFrmPedido.CapcaleraCorrecte;
begin
cap_correcte:=True;
        if (DBEdit3.Text='') or (not(dGeneral.Proveed.Locate('G_COD',DBEdit3.Text,[]))) then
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
            except
            cap_correcte:=False;
            end;
                if not cap_correcte then
                begin
                Missatge(Ms(204)+'/'+Ms(158),Ms(105), Application, mb_ok+ MB_ICONHAND);
   	        dbedit1.SetFocus;
                end;
         end;
end;


procedure TFrmPedido.MostrarDescripcioArticle(Posg:integer;AlbPartida:Boolean);
var
grab,bus_iva: boolean;
tiva,iva_art:string;
i:integer;
begin
 grab:=True;
 Taula1.refresh;

  if pos('/',Gridlin.Cells[0,posg])>0 then
  Gridlin.Cells[0,posg]:=copy(Gridlin.Cells[0,posg],1,pos('/',Gridlin.Cells[0,posg])-1);

      if length(trim(Gridlin.Cells[0,posg]))>6 then  {Cod.Bar.}
      grab:=Taula1.Locate('ART_BAR',GridLin.Cells[0,posg],[])
      else
	if (GridLin.Cells[0,posg]='') or not (Taula1.Locate('ART_COD',copy(GridLin.Cells[0,posg],1,6),[])) then
        grab:=False;

          if not grab then
     	  begin
          Missatge(GridLin.cells[0,posg]+' '+Ms(156),Ms(105), Application, mb_ok+mb_iconexclamation);
             GridLin.Cells[0,posg]:=art_ant;
  	     Gridlin.Col:=0;
	     Gridlin.Row:=posg;
             Exit;
          end;
     Gridlin.Col:=2;
     Gridlin.Cells[0,posg]:=Taula1.FieldByName('art_cod').asString;
     Gridlin.Cells[13,posg]:='0';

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
		Gridlin.Cells[11,posg]:=Taula1.Fieldbyname('ART_ALM').Asstring;
 	        Gridlin.Cells[3,posg]:=Taula1.FieldByName('ART_CENV').AsString;

                { Busca la Tarifa }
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
                Gridlin.Cells[5,posg]:=Querycli.Fieldbyname('ART_EN').asstring;
	        Gridlin.Cells[1,posg]:=Querycli.FieldByName('ART_DES').AsString;
		Gridlin.Cells[0,posg]:=Gridlin.Cells[0,posg]+'/'+QueryCli.fieldbyname('art_num').asstring;
                Gridlin.Cells[6,posg]:=Querycli.FieldByName('ART_DTO').AsString;
                Gridlin.Cells[7,posg]:=Querycli.FieldByName('ART_PP').AsString;

                if Querycli.FieldByName('ART_MU').AsBoolean=True then
                Gridlin.Cells[13,posg]:='1';   { uni*pvp }

		if Querycli.FieldByName('ART_CENV').AsString<>'' then
 	        Gridlin.Cells[3,posg]:=Querycli.FieldByName('ART_CENV').AsString;
                end
                else
                Gridlin.Cells[1,posg]:=Taula1.FieldByName('ART_DES').AsString;

		for i:=2 to 8 do
               	begin
                if Gridlin.Cells[i,posg]='' then
   	        Gridlin.Cells[i,posg]:='0';
       	        end;
Gridlin.Cells[4,posg]:=floattostr(strtofloat(Gridlin.Cells[2,posg])*strtofloat(Gridlin.Cells[3,posg]));

if Edit5.Text<>'' then
Gridlin.Cells[12,posg]:= Edit5.Text;
end;



procedure TFrmPedido.GrabarLinies;
var
num_lin,i : integer;
CodArt,CodProv,clave,cta1,cta2,cta3:string;
begin
   cta1:='600000000';
   cta2:='608000000';
   cta3:='475000000';

Clave:= dbSerie.Text + Trim(Edit1.Text);

    with Gridlin do
    begin
    Tlineas.Locate('LIN_CLAVE',Clave,[]);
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
			    if (CodProv='') or not (dGeneral.Artprov.locate('art_cod'+';'+'art_num',vararrayof([CodArt,CodProv]),[])) then
                            begin        {Alta Artículo de Compra}
                                if dGeneral.Artprov.locate('art_cod',CodArt,[]) then
                                begin
			     	 cta1:=dgeneral.ARTprov.fieldbyname('art_cta').asString;
	                         cta2:=dgeneral.ARTprov.fieldbyname('art_va').asString;
                                 cta3:=dgeneral.ARTprov.fieldbyname('art_IRC').asString;
                                end;
				    dGeneral.Artprov.append;
                     	 	 GrabaArtProv(CodArt,Dgeneral.Artprov);
				 dgeneral.ARTprov.fieldbyname('art_prov').asString:=dbedit3.text;
				 dgeneral.ARTprov.fieldbyname('art_DES').asString:=Cells[1,i];;
                        	 dgeneral.ARTprov.fieldbyname('art_cen').asString:=centro;
			     	 dgeneral.ARTprov.fieldbyname('art_cta').asString:=cta1;
	                         dgeneral.ARTprov.fieldbyname('art_va').asString:=cta2;
                                 dgeneral.ARTprov.fieldbyname('art_IRC').asString:=cta3;
                            end
                            else
		            dGeneral.Artprov.edit;
	  	   	    dGeneral.Artprov.Fieldbyname('ART_EN').asstring:=Gridlin.Cells[5,i];
                            dGeneral.Artprov.Fieldbyname('ART_PP').asstring:=Cells[7,i];
                	    dGeneral.Artprov.Post;
        	         except
	                 end;
		      Tlineas.Fieldbyname('LIN_NUMC').AsString:=dGeneral.Artprov.Fieldbyname('ART_NUM').asstring;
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
		   while ( Tlineas.FieldByName('LIN_CLAVE').AsString = Clave)
              	     and ( Tlineas.FieldByName('LIN_NUM').asinteger>=num_lin) do
	    	   begin
            	   Tlineas.Delete;
  	           end;
               end;
       end;
end;



procedure TFrmPedido.Grabar(buttong:Integer);
var
nl,num_alb:integer;
hay_alb,hay_lineas:boolean;
begin
hay_lineas:=false;
hay_alb:=False;

    for  nl:=1 to Gridlin.RowCount-1 do
    begin
    if Gridlin.Cells[0,nl]<>'' then
    hay_lineas:=true;
    end;

      if not(lock) and (ctrl=True) and (hay_lineas) and (buttong=0) and (btnOk.Enabled) then
      buttong:=missatge(Ms(107),Ms(105),application,mb_yesno +MB_ICONQUESTION);

      num_alb:=0;
        if (buttong = 6) then
        begin
	     if not buscar1 then
             begin
                if edit1.text='' then
                begin
		Bases.Gserie.Refresh;
                Bases.Gserie.locate( 'G_COD', Dbserie.Text,[]);
	        num_alb:=Bases.Gserie.Fieldbyname('G_PED').asInteger+1;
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
                    Taula.FieldByName('ALB_MON').AsString:=Edit5.text; {Cas Albarà Botiga}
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
                    Taula.FieldByName('ALB_CEN').AsString := Edit7.Text;
		    Taula.Post;
	                    if not (buscar1) and not (hay_alb) then
        	            begin
    	        	    Bases.Gserie.locate( 'G_COD', Dbserie.Text,[]);
			    Bases.Gserie.Edit;
    			    Bases.Gserie.Fieldbyname('G_PED').asInteger:=num_alb;
	        	    Bases.Gserie.Post;
	                    end;
      GrabarLinies;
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



procedure TFrmPedido.MostrarLinAlbara(num,Nserie:string;partida,IniLin:boolean);
var
i:integer;
clave:string;
begin
    Clave:= Nserie + Trim(num);
    Tlineas.refresh;
    Tlineas.Locate('LIN_CLAVE',Clave,[]);
    i:=1;

   if (IniLin) and ( Gridlin.RowCount>2) then  //Cas icona copiar
   begin
   Gridlin.RowCount := Gridlin.RowCount +1;
   I:=GridLin.RowCount -1;
   end;

    while (not(Tlineas.eof)) and (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave) do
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
                  Cells[8,i]:=Tlineas.FieldByName('LIN_imp').AsString;
		  Cells[11,i]:=Tlineas.Fieldbyname('lin_ALM').Asstring;
		  Cells[12,i]:=Tlineas.Fieldbyname('LIN_TEN').Asstring;
                  Cells[13,i]:=Tlineas.Fieldbyname('LIN_GRU1').Asstring;
               	  end;
                    i:=i+1;
  	            RowCount := RowCount +1;
              end;
         Tlineas.Next;
         end;
 CalcularTotal;
    if GridLin.RowCount>2 then
    GridLin.RowCount := GridLin.RowCount - 1;
end;


procedure TFrmPedido.BorrarCalculs;
begin
   labelV.caption:='0';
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
procedure TFrmPedido.CalcularTotal;
var
 I,lm:integer;
 calcul,des:real;
 total_bru1,total_bru2,total_bru3,total_pts1,total_pts2,total_pts3:real;
verde,total_req1,total_req2,total_req3,total_iva1,total_iva2,total_iva3:real;
 encon:boolean;
begin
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
           if (Gridlin.Cells[13,i]='1') and (strtofloat(Cells[4,i])<>0) then { Unitat * PVP PERO QUE CANTI SEA <>0 }
           calcul := strtofloat(Cells[2,i]) * strtofloat(Cells[5,i])
           else
           calcul := strtofloat(Cells[4,i]) * strtofloat(Cells[5,i]);  { Cant* PVP }

           calcul := calcul - (calcul * ((strtofloat(Cells[6,i]) / 100)));
 	   Cells[8,i]:= FormatNum(7,Floattostr(calcul),totDec,12);

         if (Cells[7,i]<>'') then    //Punt verde
         begin
           if (Cells[13,i]='1') and (strtofloat(Cells[4,i])<>0) then
           calcul:= strtofloat(Cells[2,i]) * strtofloat(Cells[7,i]) { Caixa * p.verd }
           else
           calcul:= strtofloat(Cells[4,i]) * strtofloat(Cells[7,i]); { Cant* p.verd }

         Cells[8,i]:= FormatNum(7,Floattostr(strtofloat(Cells[8,i])+  calcul),totDec,12);
          verde:=verde + calcul;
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

  lb_total.Caption:=FloattostrF( total_pts1 + total_pts2 + total_pts3 + total_iva1 + total_iva2 + total_iva3 +
      total_req1 + total_req2 + total_req3 ,ffFixed, 12, totDec );
   end;
end;


procedure TFrmPedido.MostrarClient;
begin
  if (DBEdit3.Text<>'') and dGeneral.proveed.Locate('G_COD',DBEdit3.text,[]) then
  begin
  centro:=dGeneral.proveed.Fieldbyname('CLI_CEN').asstring;
  edit3.Text:=dGeneral.proveed.FieldByName('G_DES').asstring;

  if not buscar1 then
  begin
      edt_dto.text := dGeneral.Proveed.FieldByName('CLI_DTO').asString;
  Taula.FieldByName('ALB_PAGO').AssTring:= dGeneral.proveed.FieldByName('CLI_FOR').asstring;
  Taula.FieldByName('ALB_PAG').Asboolean:= True;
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



procedure TFrmPedido.control(Sender: TObject);
begin
Edit1.Enabled:=False;
Dbserie.enabled:=False;
Ctrl:=True;
Lock:=false;
MaxIves.clear;
buscar1:=False;
Label4.Caption := 'Alta '+ Ms(288);
panel8.visible:=False;
num_ant:='';

    if Edit1.text<>'' then
    begin
    btnbuscar.retorna:='';
    Taula.refresh;
    buscar1:= Taula.locate( 'ALB_CLAVE', trim(Dbserie.text) + trim(Edit1.text),[]);

      if buscar1=True then
      begin
            try
           Taula.edit;
           except
           lock:=True;
           end;
 	       if lock then
       	       Missatge(Ms(150)+' '+Ms(157),Ms(105), Application, mb_ok+mb_iconHand);

                if (Taula.fieldbyname('ALB_FACT').asstring<>'') then   {fet l'albarà}
      	        begin
                lock:=True;
                panel8.visible:=True;
                label17.caption:=Ms(198)+' Compra '+Taula.fieldbyname('ALB_FACT').asstring+' No Modificable';
	        end;

	            Label4.Caption := Ms(288)+' '+ EDit1.text;
        	    Dbedit1.text:=taula.fieldbyname('ALB_FEC').asstring;
		    Dbedit3.text:=taula.fieldbyname('ALB_CLI').asstring;
      		    Edt_dto.text:=Taula.fieldbyname('ALB_DTO').asstring;
	            Edit5.text:=Taula.FieldByName('ALB_MON').AsString;
                    Edit7.text:=Taula.FieldByName('ALB_CEN').AsString;
                    num_ant:=Edit1.Text;
                   MostrarTienda;
                   MostrarClient;

	         MostrarLinAlbara(Edit1.Text,Dbserie.Text,False,False);
		 Dbedit3.enabled:=False;
	    end;
	end;

        if buscar1=False then
        Taula.Append;

if not lock then
Btninf.enabled:=False;
end;



procedure TFrmPedido.FormKeyPress(Sender: TObject; var Key: Char);
begin
   	if (key = #13) then
        begin
      	GridLin.Enabled := True;
        perform(wm_nextdlgctl,0, 0);
        key:= #0;
	end;

   	if (key = #27)  then
	begin
        { No ha passat per la funció Control }
           if not(ctrl) then
        	close
 	    else
                begin
        	if buscar1=True then
      		   { ESC a la Capcalera , abans de grabar comprova si es correcta }
                begin
            	CapcaleraCorrecte;
    	           if cap_correcte then
                   Grabar(0);
               end
               else
               begin
               { ESC a la Capcalera i com que es una alta Ctrl:=false }
                ctrl:=false;
       		Grabar(0);
               end;
           end;
     end;
end;



procedure TFrmPedido.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
  if DBserie.Focused then
  Exit;
 	if (Ord(key) = 40)  then
	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38)  then
	perform(wm_nextdlgctl,1,0);
end;



procedure TFrmPedido.FormClose(Sender: TObject; var Action: TCloseAction);
var
car:Char;
begin
tancant:=True;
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




procedure TFrmPedido.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmPedido.BtnAnularClick(Sender: TObject);
begin
if not panel3.enabled then
Exit;
     if (buscar1) and not (lock) then
     begin
	if missatge(Ms(239)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
   	begin
    	DBEdit1.OnExit:=nil;
	Taula.delete;
        dbserie.Enabled:=True;
        dbserie.setfocus;
	end;
     end;
end;



procedure TFrmPedido.GridLinEnter(Sender: TObject);
begin
If (not Ctrl) then
begin
Edit1.setfocus;
Exit;
end;
	  CapcaleraCorrecte;
    if cap_correcte then
    begin
    Panel3.Enabled:=False;
    	GridLin.Col:=0;
        GridLin.Row:=1;
     	KeyPreview:=False;
	BusquedaArt;
    end;
end;


procedure TFrmPedido.GridLinKeyPress(Sender: TObject; var Key: Char);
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

           if Gridlin.col>7 then      {IMPORTE pasa a la siguiente linea}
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
      	if (not (key in ['0'..'9', DecimalSeparator, #8,'-']))
              or (GridLin.Col=0) and (key in [ DecimalSeparator,'-']) then
	 begin
	 key:=#0;
	 Exit;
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
      	   2,8: key:= ValidaNum(key,Gridlin.Cells[Gridlin.Col,Gridlin.Row],2,6);
           end;
       end;
end;



procedure TFrmPedido.GridLinKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    case key of
    119: BtnAnulaLinClick(Self);
     45: BtnInsertClick(Self);
115: begin                  // TECLA F4
	 if (Gridlin.Col=0) then
         begin
	      key:=0;
         Tag:=0;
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

113,114: begin                  {F2/F3}
	 if (Gridlin.Col=0) then
         begin
             if (key=114) then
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
             BusquedaArt;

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


procedure TFrmPedido.DBEdit3Enter(Sender: TObject);
begin
   BtnBuscar.Datasource:=dGeneral.DataProv;
   BtnBuscar.Camps.Clear;
   BtnBuscar.Camps.Add('+0 '+Ms(0));
   BtnBuscar.Camps.Add('+1 '+Ms(34));
   BtnBuscar.Camps.Add('+2 '+Ms(2));
   BtnBuscar.Camps.Add('+7 '+Ms(41));
   BtnBuscar.Field := dGeneral.Proveed.Fields[1];
end;


procedure TFrmPedido.DBEdit3Exit(Sender: TObject);
begin
MostrarClient;
end;


procedure TFrmPedido.Edit1Enter(Sender: TObject);
begin
SourceCapcalera;
end;


procedure TFrmPedido.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',#8]) then
key:=#0;
end;


procedure TFrmPedido.Edt_dtoExit(Sender: TObject);
begin
try
strtoFloat(edt_dto.Text);
except
Edt_dto.text:='0';
end;
 CalcularTotal;
Grabar(0);
end;


procedure TFrmPedido.Edit1KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
   	if key=113 then
    btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmPedido.DBEdit3KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
// Se pulsó la tecla F2 *****
if key=113 then
   btnbuscar.SearchBtnClick(Self);
end;



procedure TFrmPedido.DBEdit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconhand);
cap_correcte:=False;
end;


procedure TFrmPedido.DBEdit1Exit(Sender: TObject);
begin
label11.caption:=Ms(24+DayofWeek(strTodate(dbedit1.text)));
end;


procedure TFrmPedido.FormCreate(Sender: TObject);
begin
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

caption:=Ms(319);

Tlineas:= Dmcompras.ALBMLP;
NomDSource:=Dmcompras.DATALBMPED;

Inicializar;

Label33.Caption := MS(171);
Label32.Caption := MS(496);
Label1.Caption := MS(150);
Labelt6.Caption := MS(78);

BtnTools.Hint:=Ms(333)+' Alt-D';
       Taula:=NomDsource.Dataset as Ttable;
cli_req.DataSource:=NomDSource;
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

 Bases.Gserie.First;
 DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;

    label14.Caption:=Ms(49);
    label16.Caption:=Ms(254);
    Label2.Caption := Ms(197);
    Label3.Caption := Ms(284);
    label22.caption := MS(253);

Buscar14.Datasource:=Dgeneral.DatartProv;
Buscar14.Camps.Clear;
Buscar14.Camps.Add('+0 '+Ms(94));
Buscar14.Camps.Add('+2 '+Ms(284));
Buscar14.Camps.Add('+4 '+Ms(2));
Buscar14.Camps.Add('+3 '+Ms(202));
Buscar14.Field := Dgeneral.ARTPROV.Fields[4];

    BtnAnular.Hint:= Ms(177)+Ms(288)+' Alt-B';
Taula1:=dGeneral.DataArt.dataset as ttable;
end;



procedure TFrmPedido.BtnAnulaLinClick(Sender: TObject);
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
          if gridlin.Cells[0,i]<>'' then
          begin
       		for l:=0 to MaxIves.count-1 do
       		begin
                if MaxIves.strings[l]=gridlin.cells[8,i] then
       		 Bus_iva:=true;
                end;
                if (not bus_iva) and (MaxIves.count<3) then
	         MaxIves.add(gridlin.cells[8,i]);
            end;
            end;
   	CalcularTotal;
    end;
end;



procedure TFrmPedido.BtnInsertClick(Sender: TObject);
begin
If gridlin.enabled=true then
    if Missatge(Ms(206)+' ?',Ms(105), Application,mb_yesno + mb_iconquestion)=6 then
    begin
    Gridlin.InsertRow;
    end;
end;



procedure TFrmPedido.DBSerieEnter(Sender: TObject);
begin
Inicializar;
end;

procedure TFrmPedido.Inicializar;
begin
Edit3.Text:='';
Editt2.Text:='';
Edit5.Text:='';
Edit7.Text:='';
panel8.visible:=False;
DBEdit3.OnExit:=DBEdit3Exit;
DBEdit1.OnExit:=DBEdit1Exit;
 Edit1.OnExit:=control;
 keypreview:=true;
edit1.text:='';
Edit1.Enabled:=True;
label11.caption:='';
   ctrl:=False;
   buscar1:=false;
   DBEdit3.text:='';
   DBEdit3.enabled:=True;
   GridLin.Enabled := False;
   edt_dto.enabled := False;
   edt_dto.Text:='';
     BorrarCalculs;
     Gridlin.EmptyAll;
     GridLin.RowCount := 2;
end;



procedure TFrmPedido.GridlinGetCellAlignment(Sender: TObject; ARow,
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


procedure TFrmPedido.GridlinGetCellColor(Sender: TObject; ARow,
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

    if (Arow>0) and (Gridlin.Cells[13,Arow]='1')  then
    Afont.Color:=clblue;        //uni*pvp

    if (Arow>0) and (gdFocused in AState)   then
    begin
    ABrush.color:=$00D96C00;
    Afont.Color:=Clwhite;
    end;
end;


procedure TFrmPedido.GridlinBeforeEdit(Sender: TObject; col, row: Integer);
begin
art_ant:=Gridlin.Cells[Col,Row];
Ini_Editar:=true;
end;



procedure TFrmPedido.GridlinAfterEdit(Sender: TObject; col, row: Integer);
var
quant:real;
begin
Ini_Editar:=false;
    Case Col of
       0 :MostrarDescripcioArticle(Row,False);
       2 :begin
          Gridlin.Cells[Col,Row]:= FormatNum(2,Gridlin.Cells[Col,Row],2,6);
               quant:= strtofloat(Gridlin.Cells[Col,Row])*strtofloat(Gridlin.Cells[3,Row]);
          Gridlin.Cells[4,Row]:= FormatNum(2,floattostr(quant),3,9);
          end;
       4 : Gridlin.Cells[Col,Row]:= FormatNum(2,Gridlin.Cells[Col,Row],3,9);
       8 : Gridlin.Cells[8,Row]:= art_ant;  { tecla supr.}
       9 : Gridlin.Cells[Col,Row]:= art_ant;  { Iva  }
   end;
CalcularTotal;
end;



procedure TFrmPedido.GridlinSelectCell(Sender: TObject; ACol,
  ARow: Integer; var CanSelect: Boolean);
begin
if (ACol=0) then
BusquedaArt;
end;



procedure TFrmPedido.BusquedaArt;
begin
Tag:=2;
      	Dsource := dGeneral.DataArt;
     	BtnBuscar.Datasource:= Dsource;
        BtnBuscar.Camps.Clear;
     	BtnBuscar.Camps.Add('+0 '+Ms(0));
        BtnBuscar.Camps.Add('+2 '+Ms(34));
        BtnBuscar.Field := dGeneral.Articulo.Fields[2];
end;



procedure TFrmPedido.btnBuscarClick(Sender: TObject);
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




procedure TFrmPedido.BtnOkClick(Sender: TObject);
begin
if not (Edt_dto.focused) then
begin
CapcaleraCorrecte;
      if cap_correcte then
      Grabar(6);
end;
end;



procedure TFrmPedido.BtnInfClick(Sender: TObject);
begin
if (Edit1.text<>'') and not (lock) then
Exit;

FrmImpriAlb:=TfrmImpriAlb.create(self);
FrmImpriAlb.factura:='G_PED';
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


procedure TFrmPedido.BtnToolsClick(Sender: TObject);
begin
if (ctrl) then
begin
FrmConFacm:=TFrmconFacm.create(self);
   with FrmConFacm do
   try
   Dbedit2.DataSource:=DmCompras.DATALBMPED;
   Dbedit9.DataSource:=DmCompras.DATALBMPED;
   DbPago.DataSource:=DmCompras.DATALBMPED;
   panel1.visible:=True;
   Showmodal;
   finally
   free;
   end;
end;
end;


procedure TFrmPedido.Edit4KeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
Key:=0;
end;

procedure TFrmPedido.Edit4KeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmPedido.Edit4Change(Sender: TObject);
begin
CalcularTotal;
end;


procedure TFrmPedido.DBSerieExit(Sender: TObject);
begin
edit1.setfocus;
end;

procedure TFrmPedido.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;

procedure TFrmPedido.Edit5Enter(Sender: TObject);
begin
   BtnBuscar.Camps.Clear;
BtnBuscar.Datasource:=DGeneral.DATACLI;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(36));
BtnBuscar.Field :=DGeneral.CLIENTES.Fields[1];
end;


procedure TFrmPedido.MostrarTienda;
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


procedure TFrmPedido.Edit5Exit(Sender: TObject);
begin
MostrarTienda;
end;


procedure TFrmPedido.EditDate2Exit(Sender: TObject);
begin
Grabar(0);
end;


procedure TFrmPedido.Edt_dtoKeyPress(Sender: TObject; var Key: Char);
begin
    if (key=#13) then
    perform(wm_nextdlgctl,0, 0);
end;


procedure TFrmPedido.BtnCopClick(Sender: TObject);
var
i,modo:integer;
Clave:string;
tipo:boolean;

begin
if (DBedit3.Text='') or (buscar1=True) then
Exit;

modo:=(Sender as TSpeedButton).Tag;

FrmAlbCop:=TFrmAlbCop.create(self);
FrmAlbCop.clieTic:=DBEDit3.Text;
	   with FrmAlbCop do
	   try
           TaulaC:=Taula;
           TaulaCl:=Tlineas;
           Caption:='  '+Edit3.Text;
           showmodal;
	   finally
           Clave:=Bases.Query3.fieldbyname('ALB_CLAVE').asstring;
                if (copiar) and (modo=1) then
                begin
                   for I:=0 to DBGrid1.SelectedRows.Count -1 do
                   begin
                   Bases.Query3.Bookmark:=DBGrid1.SelectedRows.items[I];
                   Clave:=Bases.Query3.fieldbyname('ALB_CLAVE').asstring;
                   MostrarLinAlbara(Clave,'',False,True);
                   end;
                end;
            tipo:=copiar;
	   free;
	   end;

   if (tipo) and (modo=2) then    //Ensenya l'albarà, l'ha trobat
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
    Gridlin.setfocus;
end;




procedure TFrmPedido.Edit7Exit(Sender: TObject);
begin
MostrarFab;
end;


end.

