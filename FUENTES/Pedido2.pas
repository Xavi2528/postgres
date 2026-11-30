unit Pedido2;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,  DBGrids, DBCGrids, IniFiles, Utils,
  Editdate, Menus,  buscar1, EditGrid, ImgList, Dbnum, EditConta,Variants,
  DBEdate;

type
  TFrmPedido2 = class(TForm)
    Panel2: TPanel;
    Gridlin: TEditGrid;
    QueryCli: TQuery;
    DSCli: TDataSource;
    Panel10: TPanel;
    BtnArt2: TSpeedButton;
    BtnArt3: TSpeedButton;
    BtnArt4: TSpeedButton;
    BtnArt5: TSpeedButton;
    BtnArt6: TSpeedButton;
    BtnArt7: TSpeedButton;
    btnArt8: TSpeedButton;
    BtnArt9: TSpeedButton;
    BtnArt10: TSpeedButton;
    BtnArt11: TSpeedButton;
    BtnArt12: TSpeedButton;
    BtnArt13: TSpeedButton;
    BtnArt14: TSpeedButton;
    BtnArt15: TSpeedButton;
    BtnArt16: TSpeedButton;
    BtnArt17: TSpeedButton;
    BtnArt18: TSpeedButton;
    BtnArt1: TSpeedButton;
    BtnArt19: TSpeedButton;
    BtnArt20: TSpeedButton;
    BtnArt21: TSpeedButton;
    Panel1: TPanel;
    BtnN7: TSpeedButton;
    BtnN8: TSpeedButton;
    BtnN9: TSpeedButton;
    BtnN4: TSpeedButton;
    BtnN5: TSpeedButton;
    BtnN6: TSpeedButton;
    BtnN1: TSpeedButton;
    BtnN2: TSpeedButton;
    BtnN3: TSpeedButton;
    BtnN0: TSpeedButton;
    BtnNp: TSpeedButton;
    BtnAnula: TSpeedButton;
    BtnMenos: TSpeedButton;
    BtnPMen: TSpeedButton;
    BtnPMas: TSpeedButton;
    BtnEdit1: TSpeedButton;
    BtnArt22: TSpeedButton;
    BtnArt23: TSpeedButton;
    Panel3: TPanel;
    Edit1: TEdit;
    Edt_dto: TEdit;
    Panel4: TPanel;
    lb_total1: TLabel;
    lb_total2: TLabel;
    lb_iva1: TLabel;
    lb_iva2: TLabel;
    lb_req1: TLabel;
    lb_req2: TLabel;
    lb_total_req1: TLabel;
    lb_total_req2: TLabel;
    lb_total: TLabel;
    lb_tiva1: TLabel;
    lb_tiva2: TLabel;
    lb_des: TLabel;
    Label18: TLabel;
    Label19: TLabel;
    Label20: TLabel;
    Label21: TLabel;
    Lb_tiva3: TLabel;
    Lb_req3: TLabel;
    Lb_total_req3: TLabel;
    Lb_iva3: TLabel;
    Labelv: TLabel;
    Edit2: TEdit;
    BtnSalir: TSpeedButton;
    BtnArt24: TSpeedButton;
    btnMen: TSpeedButton;
    BtnMas: TSpeedButton;
    BtnArt25: TSpeedButton;
    BtnArt26: TSpeedButton;
    BtnArt28: TSpeedButton;
    BtnArt27: TSpeedButton;
    BtnTools: TSpeedButton;
    Edit3: TEdit;
    Label2: TLabel;
    DbEdit1: TEditDate;
    DBSerie: TDBLookupComboBox;
    Label13: TLabel;
    BtnAlb: TSpeedButton;
    Btnlot: TSpeedButton;
    BtnCancel: TSpeedButton;
    EditDate1: TEditDate;
    Label1: TLabel;

    procedure MostrarLinAlbara(num,Nserie:string;partida,IniLin:boolean);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormCreate(Sender: TObject);
    procedure GridlinGetCellAlignment(Sender: TObject; ARow, ACol: Integer;
      var HorAlignment: TAlignment; var VerAlignment: TVerticalAlignment);
    procedure GridlinGetCellColor(Sender: TObject; ARow, Acol: Integer;
      AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
    procedure GridlinBeforeEdit(Sender: TObject; col, row: Integer);
    procedure BtnToolsClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure btnMenClick(Sender: TObject);
    procedure BtnMasClick(Sender: TObject);
    procedure BtnN7Click(Sender: TObject);
    procedure BtnAnulaClick(Sender: TObject);
    procedure BtnEdit1Click(Sender: TObject);
    procedure BtnArt1Click(Sender: TObject);
    procedure GridlinSelectCell(Sender: TObject; ACol, ARow: Integer;
      var CanSelect: Boolean);
    procedure BtnPMenClick(Sender: TObject);
    procedure BtnPMasClick(Sender: TObject);
    procedure BtnlotClick(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    private
    { Private declarations }
    suma_bru1,suma_bru2,suma_bru3,cli_dto:real;
    num_ant,factura,art_ant:string;
    Maxives:TStringList;  	{ s´hi guarda el tipus d'iva }
    Ini_editar,cap_correcte,Ctrl,Edit_imp: boolean;
    cli_req,buscar1,lock,tancant:boolean;
     ColAct,RowAct,canDec,canMax,pvDec,pvMax:integer;

    procedure control;
    procedure Grabar(buttong:Integer);
    procedure GrabarLinies;
    procedure CalcularTotal;
    procedure MostrarClient;
     procedure RellenaText(inicio:String);
   public
    { Public declarations }
       Tlineas,Taula1,Taula: TTable;
 end;

var
  FrmPedido2: TFrmPedido2;

implementation

{$R *.DFM}
uses DataBases, Idiomas, General,BorraAlb,Imprialb,
  UCrear, DmGeneral, DmCompra, ActAlm,  GridProv, DmContab, RepAlbara,
  ActRec, AlbInci, QrPantalla, ConFacm, Ped2En;


procedure TFrmPedido2.GrabarLinies;
var
num_lin,i : integer;
CodArt,CodProv,clave,formula,num_alb,clave1,tiva:string;
pesTot,peso,total_iva1,total_iva2,total_iva3:real;
encon:boolean;
begin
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
                    Tlineas.FieldByName('LIN_CLI').AsString := TacProv;
                    Tlineas.Fieldbyname('lin_ALM').Asstring:=Cells[11,i];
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

			    DGeneral.Artprov.locate('art_cod'+';'+'art_num',vararrayof([CodArt,CodProv]),[]);
          	            dGeneral.Artprov.edit;
	  	   	    dGeneral.Artprov.Fieldbyname('ART_EN').asstring:=Gridlin.Cells[5,i];
                            dGeneral.Artprov.Fieldbyname('ART_FEC').asstring:=DBEdit1.text;
                            dGeneral.Artprov.Fieldbyname('ART_CAN').asstring:=Cells[4,i];
                            dGeneral.Artprov.Fieldbyname('ART_PP').asstring:=Cells[7,i];
			    dGeneral.Artprov.Post;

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

               if buscar1 then
               begin
		   while ( Tlineas.FieldByName('LIN_CLAVE').AsString = Clave)
              	     and ( Tlineas.FieldByName('LIN_NUM').asinteger>=num_lin) do
            	   Tlineas.Delete;
               end;
       end;
               if hay_st then
               StLinea(Clave,'',Tlineas);    {SUMA Stock}

   if not Dbserie.Enabled then    //Es fabricació i passa per la fórmula
   begin
   Bases.ALBTMP.close;
   Bases.ALBTMP.EmptyTable;
   Bases.ALBTMP.Open;

         Tlineas.Locate('Lin_clave',Clave,[]);
   while (Tlineas.FieldByName('LIN_CLAVE').AsString =Clave) and not (Tlineas.eof) do
   begin
   CodArt:= Tlineas.FieldByName('LIN_ART').AsString;

        Dgeneral.ARTICULO.Locate('ART_COD',CodArt,[]);
       formula:= Dgeneral.ARTICULO.FieldByName('ART_CTAI').AsString;
   if (formula<>'0') and (formula<>'') then
   begin
   pesTot:= Dgeneral.ARTICULO.FieldByName('ART_PF').AsFloat*Tlineas.fieldbyname('LIN_CAN').asFloat;

               Dgeneral.FORLIN.Locate('LIN_FOR',formula,[]);
       while (Dgeneral.FORLIN.FieldByName('LIN_FOR').AsString =formula) and not (Dgeneral.FORLIN.eof) do
       begin
       CodArt:= Dgeneral.FORLIN.FieldByName('LIN_ART').AsString;
         if (CodArt<>'') and (Dgeneral.FORLIN.fieldbyname('LIN_CAR').asstring<>'G') then
         begin
             Peso:=Dgeneral.FORLIN.FieldByName('LIN_CAN').AsFloat;    {%cant }
       	   if (CodArt<>'') and (pesTot<>0) then
           try
      	     Peso := (pesTot*Dgeneral.FORLIN.fieldbyname('LIN_CAN2').asfloat)/100;  //calcul Quantitat i Cost
	     Peso:=  strtofloat( FloatToStrF(Peso,ffFixed, 12,2));
           except
             Peso:=0;
           end;
               if Bases.ALBTMP.locate( 'LIN_ART',CodArt,[]) then
               Bases.ALBTMP.edit
               else
               Bases.ALBTMP.append;

	     Bases.ALBTMP.fieldbyname('LIN_ART').asString:=CodArt;
	     Bases.ALBTMP.fieldbyname('LIN_DES').asString:=Dgeneral.FORLIN.fieldbyname('LIN_DES').asstring;
	     Bases.ALBTMP.fieldbyname('LIN_CAN').asFloat:=Bases.ALBTMP.fieldbyname('LIN_CAN').asFloat+peso;
             Bases.ALBTMP.FieldByName('LIN_PRE').AsString:=Dgeneral.FORLIN.fieldbyname('LIN_PRE').asstring;
                dgeneral.ARTICULO.locate( 'ART_COD',CodArt,[]);
             Bases.ALBTMP.FieldByName('LIN_GRU1').AsString:=Dgeneral.ARTICULO.FieldByName('ART_alm').AsString;
             Bases.ALBTMP.Post;
         end;
            Dgeneral.FORLIN.next;
       end;
     end;
        Tlineas.next;
   end;
        suma_bru1:=0;
        suma_bru2:=0;
        suma_bru3:=0;
        Total_iva1:=0;
        Total_iva2:=0;
        Total_iva3:=0;

         MaxIves.Clear;

              Bases.ALBTMP.first;        //ho passa a alb.compra serie A
         if not Bases.ALBTMP.eof then
         begin
                  Taula.locate( 'ALB_CLAVE',Clave,[]);
            clave1:=Taula.FieldByName('ALB_VEH').AsString;
             num_alb:= copy(clave1,2,length(Clave1));

           if (Taula.FieldByName('ALB_VEH').AsString='') or
             (Taula.FieldByName('ALB_VEH').AsString<>'') and not (Tlineas.Locate('Lin_clave',Taula.FieldByName('ALB_VEH').AsString,[])) then
           begin
           Bases.Gserie.First;
           Bases.Gserie.edit;
              num_alb:=inttostr( Bases.Gserie.fieldbyname(factura).asinteger+1);
           Bases.Gserie.Fieldbyname(factura).asInteger:=Bases.Gserie.Fieldbyname(factura).asInteger+1;
           Bases.Gserie.Post;
            Clave1:= Bases.Gserie.fieldbyname('G_COD').asstring+num_alb;

             Taula.edit;                //GRABA A L'ALBARÀ DE FABRICACIO L'ALBARA DE LES MATERIES
             Taula.FieldByName('ALB_VEH').AsString := Clave1;
             Taula.post;
           end;

             if Taula.locate( 'ALB_CLAVE',Clave1,[]) then
             Taula.Edit
             else
             Taula.append;

             Taula.FieldByName('ALB_NUM').asString:=num_alb;
             Taula.FieldByName('alb_SERIE').asstring:=copy(Clave1,1,1);
             Taula.FieldByName('alb_clave').asstring:=Clave1;
             Taula.FieldByName('alb_cli').AsString := TacProv;
             Taula.FieldByName('alb_cen').AsString := TacProv;      //fabricant, no tocar
             Taula.FieldByName('alb_fec').AsString := DBEdit1.text;
             Taula.Post;
                      num_lin:=1;;
                      Tlineas.Locate('Lin_clave',Clave1,[]);
             while not (Bases.ALBTMP.eof) do
             begin
                   if (Tlineas.FieldByName('LIN_CLAVE').ASString<>Clave1) or (Tlineas.EOF) then
                    begin
		    Tlineas.append;
                    Tlineas.FieldByName('LIN_DOC').AsString :=num_alb;
                    Tlineas.FieldByName('LIN_SERIE').AsString := copy(Clave1,1,1);
	            Tlineas.FieldByName('LIN_CLAVE').AsString := Clave1;
                    end
                    else
          	    Tlineas.Edit;
    	            Tlineas.FieldByName('LIN_NUM').AsInteger := num_lin;
                    Tlineas.FieldByName('LIN_CLI').AsString := TacProv;
                    Tlineas.FieldByName('LIN_FEC').AsString := DBEdit1.text;

                    Tlineas.FieldByName('LIN_ART').AsString := Bases.ALBTMP.fieldbyname('LIN_ART').asString;
            	    Tlineas.FieldByName('LIN_DES').AsString := Bases.ALBTMP.fieldbyname('LIN_DES').asString;
                    Tlineas.FieldByName('LIN_UNI').AsString :='0';
                    Tlineas.FieldByName('LIN_CAN').Asfloat := -1*Bases.ALBTMP.fieldbyname('LIN_CAN').asfloat;
                         dGeneral.Artprov.locate('art_cod'+';'+'art_prov',vararrayof([Bases.ALBTMP.fieldbyname('LIN_ART').asString,TacProv]),[]);
                    Tlineas.FieldByName('LIN_ENV').AsString := dGeneral.Artprov.Fieldbyname('ART_CENV').asstring;
                    Tlineas.Fieldbyname('LIN_NUMC').AsString:=dGeneral.Artprov.Fieldbyname('ART_NUM').asstring;
                    Tlineas.Fieldbyname('LIN_FB').AsString:=dGeneral.Artprov.Fieldbyname('ART_POB').asstring;
                    Tlineas.Fieldbyname('lin_ALM').Asstring:= Bases.ALBTMP.FieldByName('LIN_GRU1').AsString;
                    Tlineas.FieldByName('LIN_PRE').AsString := dGeneral.Artprov.Fieldbyname('ART_EN').asstring;
                    Tlineas.FieldByName('LIN_IVA').AsString :='0';
                         tiva:=Taula1.FieldByName('art_iva').asString;
                     if (tiva<>'') and (Bases.TIVA.Locate('G_Cod',tiva,[]) ) and (Bases.Gserie.fieldbyname('G_Iva').asBoolean) then
       		     Tlineas.FieldByName('LIN_IVA').AsString :=Bases.TIVA.FieldByName('tpci').asstring;

            	    Tlineas.FieldByName('LIN_DTO').AsString := dGeneral.Artprov.FieldByName('ART_DTO').AsString;
                    Tlineas.FieldByName('LIN_PV').AsString := dGeneral.Artprov.FieldByName('ART_PP').AsString;
                    Tlineas.FieldByName('LIN_IMP').AsString :=FormatNum(7,Floattostr(Tlineas.FieldByName('LIN_CAN').Asfloat * Tlineas.FieldByName('LIN_PRE').Asfloat),totDec,12);
                    Tlineas.Post;

                          encon:=false;
		          i:=0;
		     while (i<=MaxIves.Count-1) and not (encon)  do
		     begin
	   	  	   if (Tlineas.FieldByName('LIN_IVA').AsString=MaxIves.strings[i]) then
			   encon:=true
			   else
			   INC(i);
		     end;
            	   	        if (not encon) and  (MaxIves.Count<3)  then
			        begin
			        MaxIves.Add(Tlineas.FieldByName('LIN_IVA').AsString);
			        i:=MaxIves.Count-1;
		                end;

                        case i of
                        0:  suma_bru1:= suma_bru1 + strtofloat(Tlineas.FieldByName('LIN_IMP').AsString);
                        1:  suma_bru2:= suma_bru2 + strtofloat(Tlineas.FieldByName('LIN_IMP').AsString);
                        2:  suma_bru3:= suma_bru3 + strtofloat(Tlineas.FieldByName('LIN_IMP').AsString);
                        end;

             Bases.ALBTMP.next;
                   INC(num_lin);
                   Tlineas.Next;
             end;
                  while ( Tlineas.FieldByName('LIN_CLAVE').AsString = Clave1)
              	     and ( Tlineas.FieldByName('LIN_NUM').asinteger>=num_lin) do
            	   Tlineas.Delete;

        if (MaxIves.Count >= 1) then            //graba els totals
        begin
   	Total_iva1 := (suma_bru1* (strtofloat(MaxIves.strings[0]) /100));
	lb_tiva1.Caption:= MaxIves.strings[0];
        end;
        if (MaxIves.Count >= 2) then
        begin
   	Total_iva2 := (suma_bru2 * (strtofloat(MaxIves.strings[1]) /100));
	lb_tiva2.Caption:= MaxIves.strings[1];
        end;
        if (MaxIves.Count = 3) then
        begin
   	Total_iva3 := (suma_bru3 * (strtofloat(MaxIves.strings[2]) /100));
	lb_tiva3.Caption:= MaxIves.strings[2];
        end;

                    Taula.locate( 'ALB_CLAVE',Clave1,[]);
                    Taula.edit;
                    Taula.FieldByName('ALB_BIM1').Asfloat := suma_bru1;
           	    Taula.FieldByName('ALB_BIM2').Asfloat := suma_bru2;
           	    Taula.FieldByName('ALB_BIM3').Asfloat := suma_bru3;
        	    Taula.FieldByName('ALB_BRU1').AsFloat := suma_bru1;
           	    Taula.FieldByName('ALB_BRU2').AsFloat := suma_bru2;
           	    Taula.FieldByName('ALB_BRU3').AsFloat := suma_bru3;
           	    Taula.FieldByName('ALB_IVA1').Asfloat := total_iva1;
           	    Taula.FieldByName('ALB_IVA2').Asfloat := total_iva2;
                    Taula.FieldByName('ALB_IVA3').Asfloat := total_iva3;
	            Taula.FieldByName('ALB_TIVA1').AsString := lb_tiva1.caption;
           	    Taula.FieldByName('ALB_TIVA2').AsString := lb_tiva2.caption;
           	    Taula.FieldByName('ALB_TIVA3').AsString := lb_tiva3.caption;
                    Taula.FieldByName('ALB_PTS').AsString := FloattostrF( suma_bru1 + suma_bru2 + suma_bru3+ total_iva1 + total_iva2 + total_iva3,ffFixed, 12, 2);
                    Taula.post;

               if hay_st then
               StLinea(Clave1,'',Tlineas);    {SUMA Stock}
         end;
   end;

end;



procedure TFrmPedido2.Grabar(buttong:Integer);
var
nl,num_alb:integer;
hay_alb,hay_lineas:boolean;
Clave:string;
begin
hay_alb:=False;
hay_lineas:=False;
    for  nl:=1 to Gridlin.RowCount-1 do
    begin
    if Gridlin.Cells[0,nl]<>'' then
    hay_lineas:=True;
    end;
         if not (hay_lineas) and  not (buscar1) then
         buttong:= 0;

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
             Taula.FieldByName('ALB_NUM').asString:= Edit1.Text;
             Taula.FieldByName('alb_SERIE').asstring:=dbSerie.Text;
             Taula.FieldByName('alb_clave').asstring:=dbSerie.Text+Edit1.Text;
             end;

		    Taula.FieldByName('alb_cli').AsString := TacProv;
		    Taula.FieldByName('alb_fec').AsString := DBEdit1.text;
               	    Taula.FieldByName('ALB_FECF').AsString := Editdate1.Text;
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
                    Taula.FieldByName('ALB_RE').Asboolean:=cli_req;
                    Taula.FieldByName('ALB_CEN').AsString := Edit3.Text;
     		    Taula.Post;
	                    if not (buscar1) and not(hay_alb) then
        	            begin
    	        	    Bases.Gserie.locate( 'G_cod', Dbserie.Text,[]);
			    Bases.Gserie.Edit;
    			    Bases.Gserie.Fieldbyname(factura).asInteger:=num_alb;
	        	    Bases.Gserie.Post;
	                    end;
         GrabarLinies;

           if btnlot.Visible then      // GRABA ELS LOTS DE TOTS ELS ARTICLES
           try
               Bases.TPVTEMP.filter:='';
               Bases.TPVTEMP.first;
              Clave:= dbSerie.Text+Edit1.Text;

                Dgeneral.LOTE.refresh;
                Dgeneral.LOTE.Locate('Lin_clave',Clave,[]);
    	        nL:=1;
              while not Bases.TPVTEMP.eof do
              begin
                  if ( Dgeneral.LOTE.FieldByName('LIN_CLAVE').ASString<>Clave)
	          or (Dgeneral.LOTE.EOF) or (Buscar1=False) then
                  begin
                  Dgeneral.LOTE.append;
	          Dgeneral.LOTE.FieldByName('LIN_CLAVE').AsString := clave;
                  end
                  else
           	  Dgeneral.LOTE.Edit;
  	            Dgeneral.LOTE.FieldByName('LIN_NL').AsString:=Bases.TPVTEMP.fieldbyname('TPV_NUM').asstring;
    	            Dgeneral.LOTE.FieldByName('LIN_NUM').AsInteger:= nl;
  	            Dgeneral.LOTE.FieldByName('LIN_ART').AsString:=Bases.TPVTEMP.fieldbyname('TPV_ART').asstring;
  	            Dgeneral.LOTE.FieldByName('LIN_DES').AsString:=Gridlin.Cells[1,Bases.TPVTEMP.fieldbyname('TPV_NUM').asinteger];
  	            Dgeneral.LOTE.FieldByName('LIN_UNI').AsString:=Bases.TPVTEMP.fieldbyname('TPV_PRE').asstring;
  	            Dgeneral.LOTE.FieldByName('LIN_FEC').AsString:=Bases.TPVTEMP.fieldbyname('TPV_FEC').asstring;
                    Dgeneral.LOTE.FieldByName('LIN_LOT').AsString:=Bases.TPVTEMP.fieldbyname('TPV_DES2').asstring;
                    Dgeneral.LOTE.FieldByName('LIN_TEM').AsString:=Bases.TPVTEMP.fieldbyname('TPV_CAN1').asstring;
                    Dgeneral.LOTE.FieldByName('LIN_VER').AsString:=Bases.TPVTEMP.fieldbyname('TPV_DES1').asstring;
  	            Dgeneral.LOTE.FieldByName('LIN_ENV').AsString:=Gridlin.Cells[3,Bases.TPVTEMP.fieldbyname('TPV_NUM').asinteger];
                    Dgeneral.LOTE.post;
               INC(nl);
                  Bases.TPVTEMP.Next;
                    Dgeneral.LOTE.Next;
              end;

              if buscar1 then
               begin
		   while (Dgeneral.LOTE.FieldByName('LIN_CLAVE').AsString = Clave)
              	     and (Dgeneral.LOTE.FieldByName('LIN_NUM').asinteger>=nl) do
            	  Dgeneral.LOTE.Delete;
               end;
           except
           end;
      end;

   if buttong<>6 then
   Taula.Cancel;
end;




procedure TFrmPedido2.MostrarLinAlbara(num,Nserie:string;partida,IniLin:boolean);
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


{ Fa i mostra tots els càlculs del albarà. (Iva, Dto, Total ) }
procedure TFrmPedido2.CalcularTotal;
var
 I,lm:integer;
 calcul,des:real;
redondeo,total_bru1,total_bru2,total_bru3:real;
verde,total_pts1,total_pts2,total_pts3:real;
    total_req1,total_req2,total_req3,total_iva1,total_iva2,total_iva3:real;
    encon:boolean;
begin
redondeo:=0;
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
    if cli_req then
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
		      total_req1 + total_req2 + total_req3 +redondeo ,ffFixed, 12, totDec );
    end;
end;


procedure TFrmPedido2.MostrarClient;
begin
dGeneral.proveed.Locate('G_COD',TacProv,[]);
caption:=Ms(284)+': '+dGeneral.proveed.FieldByName('G_DES').asstring;

          if not buscar1 then
          begin
          edt_dto.text := dGeneral.Proveed.FieldByName('CLI_DTO').asString;
          cli_req:= dGeneral.proveed.FieldByName('G_REQ').asboolean;
      	  Taula.FieldByName('ALB_PAGO').AssTring:= dGeneral.proveed.FieldByName('CLI_FOR').asstring;
       	  Taula.FieldByName('ALB_PAG').Asboolean:= True;
          end;

    dGeneral.proveed.Locate('G_COD',edit3.text,[]);    //frabricant no tocar
       if not dGeneral.proveed.FieldByName('G_OB').asBoolean then
       begin
       dGeneral.proveed.edit;
       dGeneral.proveed.FieldByName('G_OB').asBoolean:=True;
       dGeneral.proveed.post;
       end;
    caption:=caption+'   '+Ms(171)+': '+dGeneral.proveed.FieldByName('G_DES').asstring;

          if (lock) then
          Exit;
RellenaText('');
end;


procedure TFrmPedido2.RellenaText(inicio:String);
var
boto:TspeedButton;
num:integer;
begin
BtnMas.visible:=False;

Bases.queryCli.close;             //busca els articles dek proveïdor i els ensenya
Bases.queryCli.sql.clear;

if panel2.tag<>0 then   //Fabricació
begin
Bases.QueryCli.sql.add('SELECT ART_COD,ART_DES,ART_NUM,ARTICLES.ART_CTAI FROM ARTPROV,ARTICLES');
Bases.QueryCli.sql.add('WHERE ART_COD=ARTICLES.ART_COD');
Bases.QueryCli.sql.add('AND (ART_PROV= '''+TacProv+''')');
Bases.QueryCli.sql.add('AND (ARTICLES.ART_BLC= '''+inttostr(panel2.tag)+''')');
end
else
begin
Bases.QueryCli.sql.add('SELECT * FROM ARTPROV');
Bases.QueryCli.sql.add('WHERE (ART_PROV= '''+TacProv+''')');
Bases.QueryCli.sql.add('AND (ART_POB= '''+edit3.text+''')');
Bases.QueryCli.sql.add('AND ART_OB=True');
end;

  Bases.QueryCli.sql.add('ORDER BY ART_DES');
  Bases.QueryCli.open;

BtnMas.visible:=False;

if inicio<>'' then      {1ª pantalla}
Bases.QueryCli.Locate('ART_COD',inicio,[])
else
inicio:=Bases.QueryCli.fieldbyname('ART_COD').asstring;

     for num:=1 to 28 do
     begin
     boto := (FindComponent( ('BtnArt'+inttostr(num) )) as TSpeedButton);
     boto.caption:='';
     boto.Hint:='';
     boto.visible:=False;
     end;

        num:=1;
           while not(Bases.QueryCli.EOF) and (num<=28) do
           begin
           boto := (FindComponent( ('BtnArt'+inttostr(num) )) as TSpeedButton);
           boto.caption:=Bases.QueryCli.fieldbyname('ART_DES').asstring;

           if length(Bases.QueryCli.fieldbyname('ART_DES').asstring)>30 then
           boto.caption:=copy(Bases.QueryCli.fieldbyname('ART_DES').asstring,1,20)+#13+copy(Bases.QueryCli.fieldbyname('ART_DES').asstring,21,40);

           boto.hint:= Bases.QueryCli.fieldbyname('ART_COD').asString;
           boto.tag:= Bases.QueryCli.fieldbyname('ART_NUM').asInteger;
           boto.visible:=True;
           Bases.QueryCli.next;
               inc(num);
           end;

           if not (Bases.Querycli.eof) then
           begin
           BtnMas.visible:=True;
           BtnMas.Hint:=Bases.Querycli.fieldbyname('ART_COD').asString;
           BtnMen.Hint:=inicio;
           end;
end;



procedure TFrmPedido2.control;
begin
Ctrl:=True;
Lock:=false;
MaxIves.clear;
buscar1:=False;
num_ant:='';
GridLin.row:=1;
GridLin.col:=2;

    if Edit1.text<>'' then
    begin
    Taula.refresh;
    buscar1:= Taula.locate( 'ALB_CLAVE', trim(Dbserie.text) + trim(Edit1.text),[]);

      if buscar1=True then
      begin
           try
           Taula.edit;
           except
           lock:=True;
           end;
        	    Dbedit1.text:=taula.fieldbyname('ALB_FEC').asstring;
      		    Edt_dto.text:=Taula.fieldbyname('ALB_DTO').asstring;
                    num_ant:=Edit1.Text;
                   MostrarLinAlbara(Edit1.Text,Dbserie.Text,False,False);

         if btnlot.visible then
         begin
            if Dgeneral.LOTE.locate('LIN_CLAVE', trim(Dbserie.text) + trim(Edit1.text),[]) then
            begin
                while (Dgeneral.LOTE.fieldbyname('LIN_CLAVE').asstring= trim(Dbserie.text) + trim(Edit1.text))
                        and not (Dgeneral.LOTE.eof) do
                begin
                Bases.TPVTEMP.append;
                   Bases.TPVTEMP.fieldbyname('TPV_NUM').asstring:=Dgeneral.LOTE.FieldByName('LIN_NL').AsString;
     	           Bases.TPVTEMP.fieldbyname('TPV_ART').asstring:=Dgeneral.LOTE.FieldByName('LIN_ART').AsString;
                   Bases.TPVTEMP.fieldbyname('TPV_PRE').asstring:=Dgeneral.LOTE.FieldByName('LIN_UNI').AsString;
  	           Bases.TPVTEMP.fieldbyname('TPV_FEC').asstring:=dgeneral.LOTE.FieldByName('LIN_FEC').AsString;
                   Bases.TPVTEMP.fieldbyname('TPV_DES2').asstring:=Dgeneral.LOTE.FieldByName('LIN_LOT').AsString;
                   Bases.TPVTEMP.fieldbyname('TPV_CAN1').asstring:=Dgeneral.LOTE.FieldByName('LIN_TEM').AsString;
                   Bases.TPVTEMP.fieldbyname('TPV_DES1').asstring:=Dgeneral.LOTE.FieldByName('LIN_VER').AsString;
                Bases.TPVTEMP.post;
                   Dgeneral.LOTE.next;
                end;
            end;
         end;
      end;
   end;
        if buscar1=False then
        Taula.Append;

    MostrarClient;
if buscar1 then
caption:=caption+'     '+MS(150)+': '+taula.fieldbyname('ALB_CLAVE').asstring;
end;



procedure TFrmPedido2.FormClose(Sender: TObject; var Action: TCloseAction);
begin
 Maxives.Free;
 Action := caFree;
end;




procedure TFrmPedido2.BtnSalirClick(Sender: TObject);
begin
Grabar(6);
close;
end;



procedure TFrmPedido2.FormCreate(Sender: TObject);
Begin
Bases.Gserie.first;
    DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;

factura:='G_PED';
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

BtnCancel.Caption :=uppercase(MS(287));

Label1.caption:=Ms(197)+' Alb.';

    tancant:=false;
    Maxives:=TStringList.Create;
    cap_correcte:=True;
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
    Gridlin.ColWidths[10]:=0;  //Fab.
    GridLin.Cells[11,0]:='Alm';
    GridLin.Cells[12,0]:=mS(78);
    Gridlin.ColWidths[13]:=0;   {Multiplicar pvp*canti o pvp*uni}

     DBedit1.Text:=datetostr(date);
     EditDate1.Text:=datetostr(date);

    Label2.Caption := Ms(197);
    Btnlot.Caption :=uppercase(Ms(620));
Taula1:=dGeneral.DataArt.dataset as ttable;
end;



procedure TFrmPedido2.GridlinGetCellAlignment(Sender: TObject; ARow,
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


procedure TFrmPedido2.GridlinGetCellColor(Sender: TObject; ARow,
  Acol: Integer; AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
begin
  if (Arow=0) then
  Afont.Color:=CLwhite
  else
  Afont.Color:=ClBlack;

    if (Arow>0) and (gdFocused in AState) then
    begin
    ABrush.color:=$00D96C00;
    Afont.Color:=Clwhite;
    end;

    if  (Btnlot.Visible) and (Arow>0) and (Gridlin.Cells[0,Arow]<>'') then    //TE LOTE
    begin
      if Bases.TPVTEMP.locate('TPV_NUM',Arow,[]) then
      Afont.Color:=$006BD700;
    end;

end;


procedure TFrmPedido2.GridlinBeforeEdit(Sender: TObject; col, row: Integer);
begin
art_ant:=Gridlin.Cells[Col,Row];
Ini_Editar:=True;
Edit_imp:=False;
end;



procedure TFrmPedido2.BtnToolsClick(Sender: TObject);
begin
if (ctrl) then
begin
FrmPedEn:=TFrmPedEn.create(self);
   with FrmPedEn do
   try
   edit1e.Text:=Taula.FieldByName('ALB_REF').asString;
     edit5e.Text:=Taula.FieldByName('ALB_VEH').asString;  //Document
   edit4e.Text:=Taula.FieldByName('ALB_EN').asString;
   edit2e.Text:=Taula.FieldByName('ALB_CTA').asString;  //MATRICULA
   CTrans.Text:=Taula.FieldByName('ALB_TIP').asString;  //Estado
      if uppercase(Taula.Tablename)='ALBMC.DB' then
      panel1.Visible:=True;
   Showmodal;
   finally
    Taula.FieldByName('AlB_REF').asString:=edit1e.Text;
    Taula.FieldByName('ALB_EN').asString:=edit4e.Text;
       Taula.FieldByName('ALB_VEH').asString:=edit5e.Text;
       Taula.FieldByName('ALB_CTA').asString:=edit2e.Text;
   Taula.FieldByName('ALB_TIP').asString:=CTrans.Text;  //Estado
   free;
   end;
end;
end;



procedure TFrmPedido2.FormActivate(Sender: TObject);
begin
if uppercase(Taula.Tablename)='ALBMC.DB' then
factura:='G_ALBC';

Control;
end;




procedure TFrmPedido2.btnMenClick(Sender: TObject);
begin
RellenaText(btnMen.Hint);
         {se guarda 48 registros menos }
        Bases.querycli.Locate('ART_COD',btnMen.Hint,[]);
        Bases.Querycli.MoveBy(-28);
        if Bases.QueryCli.Bof then
        bases.QueryCli.First;
BtnMen.Hint:=Bases.Querycli.fieldbyname('ART_COD').asString;
end;


procedure TFrmPedido2.BtnMasClick(Sender: TObject);
begin
BtnMen.visible:=True;
RellenaText(btnMas.Hint);
end;


procedure TFrmPedido2.BtnN7Click(Sender: TObject);
begin
BtnEdit1.caption:=BtnEdit1.caption+(Sender as TSpeedButton).caption;
end;

procedure TFrmPedido2.BtnAnulaClick(Sender: TObject);
begin

        If BtnEdit1.caption<>'' then
        BtnEdit1.caption:=''
        else
        begin
           if gridlin.focused then
           begin
            if (btnlot.visible) and (Gridlin.Cells[0,Gridlin.row]<>'') and (Bases.TPVTEMP.locate('TPV_NUM',Gridlin.row,[])) then
            begin
            Missatge(Ms(620)+MS(331), Ms(105), Application, mb_ok+mb_iconHand);
            Exit;
            end;

            if Bases.TPVTEMP.recordcount>0 then    //te lots no pot borrar linees
            begin
            Gridlin.Cells[2,Gridlin.Row]:='0';
            Gridlin.Cells[4,Gridlin.row]:='0';
                  CalcularTotal;
            Exit;
            end;
              if Gridlin.RowCount=2 then
              Gridlin.EmptyAll
              else
              begin
              Gridlin.RemoveRow;
                 if Gridlin.Cells[1,Gridlin.RowCount-1]<>'' then  //crea línea
                 gridlin.RowCount := gridlin.RowCount +1;
              Gridlin.Row:=  gridlin.RowCount-1;
              end;
           end;
      CalcularTotal;
      end;
end;


procedure TFrmPedido2.BtnEdit1Click(Sender: TObject);
begin
if Gridlin.Cells[0,RowAct]='' then
Exit;

if (btnEdit1.Caption<>'') then
begin
try
strtofloat(BtnEdit1.caption);
except
showmessage('Cantidad Incorrecta');
BtnEdit1.caption:='';
Exit;
end;

  if BtnMenos.Flat then
  BtnEdit1.caption:= floattostr(-1*strtofloat(BtnEdit1.caption));

case ColAct of
     2: Gridlin.Cells[2,RowAct]:=btnEdit1.caption;     { Deixa canviar les caixes }
     4: Gridlin.Cells[4,RowAct]:=btnEdit1.caption;
end;
   if (Gridlin.Cells[3,RowAct]<>'0') and (Gridlin.Cells[2,RowAct]<>'0') then  //hay envase
   Gridlin.Cells[4,RowAct]:=floattostr(strtofloat(Gridlin.Cells[2,RowAct])*strtofloat(Gridlin.Cells[3,RowAct]));

CalcularTotal;
BtnEdit1.caption:='';
end;
end;



procedure TFrmPedido2.BtnArt1Click(Sender: TObject);
var
iva_Art,tiva,numA,art_alb:string;
i,posg:integer;
bus_iva:boolean;
begin
    if (Dbserie.Enabled) and (Dbserie.keyvalue=Bases.Terminal.fieldbyname('EM_SER').asstring)  then
    begin
    Missatge('Serie '+Dbserie.keyvalue+' es de '+Ms(343)+ ' !!',Ms(105),Application, mb_ok+mb_iconstop);
    Exit;
    end;

    if BtnEdit1.caption='' then
    BtnEdit1.caption:='1';
    if BtnEdit1.caption='-' then
    BtnEdit1.caption:='-1';

try
strtofloat(BtnEdit1.caption);
except
showmessage('Cantidad Incorrecta');
BtnEdit1.caption:='';
Exit;
end;

  if BtnMenos.Flat then
  BtnEdit1.caption:= floattostr(-1*strtofloat(BtnEdit1.caption));

 art_alb:=(Sender as TSpeedButton).hint;
 numA:= inttostr((Sender as TSpeedButton).Tag);

dGeneral.Artprov.locate('art_cod'+';'+'art_num'+';'+'art_prov',vararrayof([Art_alb,numA,TacProv ]),[]);

  if Gridlin.Cells[0,Gridlin.RowCount-1]<>'' then	{nueva línea}
  Gridlin.RowCount :=Gridlin.RowCount +1;

posg:=gridlin.RowCount-1;

Gridlin.Cells[13,posg]:='0';
Gridlin.Cells[1,posg]:=dGeneral.Artprov.FieldByName('ART_DES').AsString;
Gridlin.Cells[0,posg]:=art_alb+'/'+numA;
Gridlin.Cells[5,posg]:=dGeneral.Artprov.Fieldbyname('ART_EN').asstring;
Gridlin.Cells[6,posg]:=dGeneral.Artprov.FieldByName('ART_DTO').AsString;
Gridlin.Cells[7,posg]:=dGeneral.Artprov.FieldByName('ART_PP').AsString;

if dGeneral.Artprov.FieldByName('ART_CENV').AsString<>'' then    //caixa
Gridlin.Cells[3,posg]:=dGeneral.Artprov.FieldByName('ART_CENV').AsString;

if dGeneral.Artprov.FieldByName('ART_MU').AsBoolean=True then
Gridlin.Cells[13,posg]:='1';   { uni*pvp }

  Taula1.Locate('ART_COD',art_alb,[]);
  Gridlin.Cells[10,posg]:=Taula1.Fieldbyname('ART_FAB').Asstring;
  Gridlin.Cells[11,posg]:=Taula1.Fieldbyname('ART_ALM').Asstring;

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

         	for i:=2 to 8 do
               	begin
                if Gridlin.Cells[i,posg]='' then
   	        Gridlin.Cells[i,posg]:='0';
       	        end;

                if Gridlin.Cells[3,posg]<>'0' then    //hay envase
                begin
                Gridlin.Cells[2,posg]:=BtnEdit1.caption;
                Gridlin.Cells[4,posg]:=floattostr(strtofloat(Gridlin.Cells[2,posg])*strtofloat(Gridlin.Cells[3,posg]));
                end
                else
                Gridlin.Cells[4,posg]:=BtnEdit1.caption;

CalcularTotal;

BtnEdit1.caption:='';
gridlin.RowCount := gridlin.RowCount +1;
gridlin.Row := gridlin.RowCount -1;
Gridlin.col:=1;
end;


procedure TFrmPedido2.GridlinSelectCell(Sender: TObject; ACol,
  ARow: Integer; var CanSelect: Boolean);
begin
RowAct:=ARow;
ColAct:=Acol;
end;


procedure TFrmPedido2.BtnPMenClick(Sender: TObject);
begin
 if Gridlin.Row>1 then
 Gridlin.Row:= Gridlin.Row-1;
end;


procedure TFrmPedido2.BtnPMasClick(Sender: TObject);
begin
 if Gridlin.Row< Gridlin.RowCount-1 then
 Gridlin.Row:= Gridlin.Row+1;
end;



procedure TFrmPedido2.BtnlotClick(Sender: TObject);
var
CodArt:string;
begin
if (ctrl) and (Gridlin.Cells[0,Gridlin.Row]<>'') then
begin
CodArt:=Trim(Gridlin.Cells[0,Gridlin.Row]);
  if pos('/',Gridlin.Cells[0,Gridlin.Row])>0 then
  CodArt:=Trim(copy(Gridlin.Cells[0,Gridlin.Row],1,pos('/',Gridlin.Cells[0,Gridlin.Row])-1));

Bases.TPVTEMP.filter:= Bases.TPVTEMP.fieldbyname('TPV_NUM').FieldName+'='+inttostr(gridlin.Row);

  if not Bases.TPVTEMP.locate('TPV_ART'+';'+'TPV_NUM',vararrayof([CodArt,Gridlin.Row]),[]) then
  begin
  Bases.TPVTEMP.append;                                    //Crea la primera linea
  Bases.TPVTEMP.fieldbyname('TPV_ART').asstring:=CodArt;
  Bases.TPVTEMP.fieldbyname('TPV_num').asinteger:=Gridlin.Row;
  Bases.TPVTEMP.fieldbyname('TPV_pre').asstring:= Gridlin.Cells[2,Gridlin.Row];
      if Bases.TPVTEMP.fieldbyname('TPV_PRE').asFloat=0 then
      Bases.TPVTEMP.fieldbyname('TPV_PRE').asstring:= Gridlin.Cells[4,Gridlin.Row];

      if Bases.TPVTEMP.fieldbyname('TPV_PRE').asfloat<0 then
      Bases.TPVTEMP.fieldbyname('TPV_PRE').asfloat:=Bases.TPVTEMP.fieldbyname('TPV_PRE').asfloat*-1;
  Bases.TPVTEMP.post;
  end;

FrmPedEn:=TFrmPedEn.create(self);
   with FrmPedEn do
   try
   if strtofloat(Gridlin.Cells[2,Gridlin.Row])=0 then
   canti:=strtofloat(Gridlin.Cells[4,Gridlin.Row])
   else
   canti:=strtofloat(Gridlin.Cells[2,Gridlin.Row]);    //CAJAS O QUANTITAT

   if canti<0 then
   canti:=canti*-1;

   panel4.Visible:=True;
   label9.caption:=Gridlin.Cells[1,Gridlin.Row];
   Showmodal;
   finally
   free;
   end;
Bases.TPVTEMP.filter:='';       //NO TOCAR DE AQUI
 if Gridlin.Row< Gridlin.RowCount-1 then
 Gridlin.Row:= Gridlin.Row+1;
Gridlin.col:=0;
end;
end;


procedure TFrmPedido2.BtnCancelClick(Sender: TObject);
begin
Taula.cancel;
close;
end;

end.

