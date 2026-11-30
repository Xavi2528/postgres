unit AlbOb1;

interface

{$WARN UNIT_PLATFORM OFF}

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Grids, EditGrid, Buttons, ExtCtrls,  StdCtrls, Db, DBTables,
  Printers, Variants, CPort, ImgList, buscar1, FileCtrl, jpeg, Editdate,
  DBCtrls;

type
  TFrmAlbOb1 = class(TForm)
    Panel3: TPanel;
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
    BtnArt24: TSpeedButton;
    BtnArt23: TSpeedButton;
    BtnArt22: TSpeedButton;
    BtnArt21: TSpeedButton;
    BtnArt20: TSpeedButton;
    BtnArt19: TSpeedButton;
    Panel1: TPanel;
    gen1: TSpeedButton;
    gen3: TSpeedButton;
    gen4: TSpeedButton;
    gen5: TSpeedButton;
    gen6: TSpeedButton;
    gen2: TSpeedButton;
    gen7: TSpeedButton;
    gen8: TSpeedButton;
    Panel5: TPanel;
    BtnN7: TSpeedButton;
    BtnN8: TSpeedButton;
    BtnN9: TSpeedButton;
    BtnN4: TSpeedButton;
    BtnN5: TSpeedButton;
    BtnN6: TSpeedButton;
    BtnN1: TSpeedButton;
    BtnN2: TSpeedButton;
    BtnN3: TSpeedButton;
    Panel2: TPanel;
    Gridlin: TEditGrid;
    BtnN0: TSpeedButton;
    BtnNp: TSpeedButton;
    BtnAnula: TSpeedButton;
    Panel4: TPanel;
    BtnSalir: TSpeedButton;
    BtnMas: TSpeedButton;
    gen9: TSpeedButton;
    gen10: TSpeedButton;
    BtnPor1: TSpeedButton;
    Btntotal: TSpeedButton;
    BtnEdit1: TSpeedButton;
    BtnArt1: TSpeedButton;
    ComPort1: TComPort;
    ImageList1: TImageList;
    Timer1: TTimer;
    FileListBox1: TFileListBox;
    Label4: TLabel;
    DBSerie: TDBLookupComboBox;
    Label13: TLabel;
    DbEdit1: TEditDate;
    Label2: TLabel;
    Label1: TLabel;
    btnFlecha: TSpeedButton;
    btnflecha1: TSpeedButton;
    Label3: TLabel;
    Edt_dto: TEdit;
    Edit1: TEdit;
    Edit2: TEdit;
    BtnDat: TSpeedButton;
    BtnCopi: TSpeedButton;
    Label5: TLabel;
    Cviaje: TComboBox;
    lb_req1: TLabel;
    lb_req2: TLabel;
    Lb_req3: TLabel;
    Edit3: TEdit;
    Edit4: TEdit;
    Edit5: TEdit;
    Btnlot: TSpeedButton;
    procedure gen1Click(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure GridlinGetCellAlignment(Sender: TObject; ARow, ACol: Integer;
      var HorAlignment: TAlignment; var VerAlignment: TVerticalAlignment);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnN7Click(Sender: TObject);
    procedure BtnAnulaClick(Sender: TObject);
    procedure GridlinGetCellColor(Sender: TObject; ARow, Acol: Integer;
      AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
    procedure BtntotalClick(Sender: TObject);
    procedure GridlinAfterEdit(Sender: TObject; col, row: Integer);
    procedure GridlinBeforeEdit(Sender: TObject; col, row: Integer);
    procedure BtnEdit1Click(Sender: TObject);
    procedure GridlinSelectCell(Sender: TObject; ACol, ARow: Integer;
      var CanSelect: Boolean);
    procedure BtnPor1Click(Sender: TObject);
    procedure BtnMClick(Sender: TObject);
    procedure BtnCopiClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormActivate(Sender: TObject);
    procedure btnflecha1Click(Sender: TObject);
    procedure btnFlechaClick(Sender: TObject);
    procedure BtnDatClick(Sender: TObject);
    procedure BtnlotClick(Sender: TObject);
  private
    { Private declarations }
   suma_bru1,suma_bru2,suma_bru3,cli_dto,des:real;
   total_pts1,total_pts2,total_pts3:real;
   total_req1,total_req2,total_req3,total_iva1,total_iva2,total_iva3:real;
   port_bal,tipo_bal,clave1,tar_Act,dato_ant,art_alb,cli_esp,cli_tar:string;
   ColAct,RowAct:integer;
   cli_inc,hay_dtot,hay_dtog,cli_req:boolean;
   Taula,TaulaC,Tlineas:Ttable;
   Maxives:TStringList;			{ s´hi guarda el tipus d'iva }
       procedure Rellena(boton: String;tarifa:string);
       procedure BuscaArt(tar:string);
        procedure CalcularTotal;
        function LeeGram(tarifa:string):string;
        function LeeEco(tarifa:string):string;
        function LeePeso(tarifa:string):string;
        function LeeCampesa13(tarifa,modo:string):string;
        procedure CopiarAnt(i:integer);
        procedure IniciaDatos;
        procedure GrabarLinies;
    public
    { Public declarations }
  end;

var
  FrmAlbOb1: TFrmAlbOb1;

implementation

uses Utils,Idiomas, Ucrear, DataBases, DmGeneral,DmAlbara, Ped2En, General;

{$R *.DFM}



procedure TFrmAlbOb1.gen1Click(Sender: TObject);
begin
 if (Sender as TSpeedButton).hint<>'' then
  Rellena((Sender as TSpeedButton).hint,inttostr((Sender as TSpeedButton).Tag));
end;



procedure TFrmAlbOb1.Rellena(boton: String;tarifa:String);
var
boto:TspeedButton;
n:Integer;
nump,tipo,pant:String;
begin
if copy(boton, pos(',',boton)+1,1)='' then   {Entrada d'articles}
begin
art_alb:=copy(boton,1,pos(',',boton)-1);

             DGeneral.ARTICULO.Refresh;
    if DGeneral.ARTICULO.Locate('ART_COD',art_alb,[]) then
    BuscaArt(tarifa);
       Exit;
end;
     tipo:='A';
 if copy(boton,1,1)='C' then
 tipo:='C';

 nump:= '1';
 pant:=copy(boton,pos(',',boton)+1,length(boton));

 If pos(';',boton)<>0 then  {hay más pantallas }
 begin
   pant:=copy(pant,1, pos(';',pant)-1);
   nump:= trim(copy(boton, pos(';',boton)+1,length(boton)));
 end;
         { Orden }
      Taula.Refresh;
   if Taula.Locate('TPV_CAI'+';'+'TPV_TIP'+';'+'TPV_NUMP',Vararrayof([pant,tipo,nump]),[]) then
   begin
   BtnMas.visible:=False;

   Bases.Query3.close;
   Bases.Query3.sql.clear;
   Bases.Query3.sql.add('SELECT * FROM '+ '"'+unitat+'\FACWIN\'+emp_act+'\'+Taula.TableName+'"');
   Bases.Query3.sql.add('WHERE TPV_CAI='+pant);
   Bases.Query3.sql.add('AND (TPV_TIP="'+tipo+'")');
   Bases.Query3.sql.add('AND TPV_NUMP='+nump);
   Bases.Query3.sql.add('ORDER BY TPV_CAI,TPV_TIP,TPV_NUMP');
   Bases.Query3.open;

    for n:=1 to 24 do
    begin
	 boto := (FindComponent( ('BtnArt'+inttostr(n) )) as TSpeedButton);
	 boto.Glyph:=NIL;
         boto.visible:=False;
         boto.Flat:=False;
         boto.font.Color:=clblue;
         boto.font.Style:=[];
         boto.Tag:=0;
    end;

    while not (Bases.Query3.eof) do
    begin
    boto := (FindComponent( ('BtnArt'+Bases.Query3.fieldbyname('TPV_POS').asstring)) as TSpeedButton);

      if boto<>nil then
      begin
      boto.hint:= Bases.Query3.fieldbyname('TPV_ART').asString+','+Bases.Query3.fieldbyname('TPV_PAN').asString;
      boto.Caption:= Bases.Query3.fieldbyname('TPV_DES').asString+#13+ Bases.Query3.fieldbyname('TPV_DES1').asString+
                #13+ Bases.Query3.fieldbyname('TPV_DES2').asString;

         if Bases.Query3.fieldbyname('TPV_FLAT').asString<>'' then
         boto.Flat:=Bases.Query3.fieldbyname('TPV_FLAT').asBoolean;

         if Bases.Query3.fieldbyname('TPV_BOLD').asBoolean=True then
         boto.font.Style:=[fsBold];

         if Bases.Query3.fieldbyname('TPV_COL').asString<> '' then
         try
         boto.font.Color:=StringToColor(Bases.Query3.fieldbyname('TPV_COL').asString);
         except
         end;
         if Bases.Query3.fieldbyname('TPV_BMP').asString<> '' then
         try
	 boto.Glyph.LoadFromFile (Bases.Query3.fieldbyname('TPV_BMP').asString);
	 except
         end;
           boto.visible:=True;
     end;
          Bases.Query3.next;
    end;

       { COMPRUEBA SI TIENE MAS PANTALLAS  }
   Bases.Query3.close;
   Bases.Query3.sql.clear;
   Bases.Query3.sql.add('SELECT * FROM '+ '"'+unitat+'\FACWIN\'+emp_act+'\'+Taula.TableName+'"');
   Bases.Query3.sql.add('WHERE TPV_CAI='+pant);
   Bases.Query3.sql.add('AND (TPV_TIP="'+tipo+'")');
   Bases.Query3.sql.add('ORDER BY TPV_NUMP');
   Bases.Query3.open;
   Bases.Query3.last;
   BtnMas.visible:=False;
          if Bases.Query3.fieldbyname('TPV_NUMP').asinteger>1 then
          begin
          BtnMas.visible:=True;
          BtnMas.hint:=  Bases.Query3.fieldbyname('TPV_TIP').asString+','+Bases.Query3.fieldbyname('TPV_CAI').asString+
          		';'+Bases.Query3.fieldbyname('TPV_NUMP').asString
          end;
   end;

end;


procedure TFrmAlbOb1.BuscaArt(tar:string);
var
linea:Integer;
tiva,Btn_ant:string;
trobat:boolean;
begin
Btn_Ant:='0';

if BtnEdit1.caption<>'' then
Btn_Ant:= BtnEdit1.caption;

    if BtnEdit1.caption='' then
    BtnEdit1.caption:='1';
    if BtnEdit1.caption='-' then
    BtnEdit1.caption:='-1';

try
tar_act:=BuscaTarAct(Dbedit1.Text);

if copy(tar,1,1)='B' then          {entra per codi de barras}
begin
  if copy(tar,2,1)='1' then          { codi de barres secundari }
  begin
  art_alb:= DGeneral.ARTIBAR.fieldbyname('ART_COD').asstring;
     DGeneral.ARTICULO.Locate('ART_COD',art_alb,[])
  end
  else                              { codi de barres simple }
  art_alb:= DGeneral.ARTICULO.fieldbyname('ART_COD').asstring;
tar:='';
end
else
   if Gridlin.Cells[1,Gridlin.RowCount-1]<>'' then	{nueva línea}
   gridlin.RowCount := gridlin.RowCount +1;

        linea:=gridlin.RowCount-1;
strtofloat(BtnEdit1.caption);

gridlin.cells[1,Linea]:=DGeneral.ARTICULO.fieldbyname('ART_DES').asstring;
gridlin.cells[5,Linea]:=DGeneral.ARTICULO.fieldbyname('ART_GRU').asstring;
GridLin.Cells[3,Linea]:='0';
GridLin.Cells[4,Linea]:='0';

    tiva:=DGeneral.ARTICULO.FieldByName('art_iva').asString;

if (tiva<>'') and (Bases.TIVA.Locate('G_Cod',tiva,[])) then
Gridlin.Cells[9,Linea]:=Bases.TIVA.FieldByName('tpci').asstring;

if (gridlin.cells[2,Linea]<>'') and (Gridlin.Cells[0,Linea]='') and (Gridlin.Col=4) then  //tecla por
begin
gridlin.cells[4,Linea]:=BtnEdit1.caption;
gridlin.cells[0,Linea]:=art_alb;
end
else
begin
gridlin.cells[0,Linea]:=art_alb;

  if (port_bal<>'') and (BtnEdit1.caption='1') and (DGeneral.ARTICULO.fieldbyname('ART_PES').asboolean) then
  begin
  gridlin.cells[2,Linea]:=LeePeso('');    // LEE PESO BALANZA
        if gridlin.cells[2,Linea]='' then
        begin
          gridlin.Row :=linea;
          BtnEdit1.caption:='';
          BtnAnula.Click;
          Exit;
        end;
  end
  else
  gridlin.cells[2,Linea]:=BtnEdit1.caption;

  //preu
  trobat:=False;
          if (cli_esp<>'') then     //Especial
          trobat:=DGeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([art_alb,cli_esp]),[]);

          if not trobat then      //Normal
          trobat:=DGeneral.ARTPREU.Locate('ART_COD'+';'+'ART_TAR',vararrayof([art_alb,cli_tar]),[]);

          if trobat then
          begin
                if (not cli_inc) then
    	    	Gridlin.Cells[4,Linea]:=DGeneral.ARTPREU.Fieldbyname('PV'+tar_Act+'S').asstring
                else
    	    	Gridlin.Cells[4,Linea]:=DGeneral.ARTPREU.Fieldbyname('PV'+tar_Act).asstring;

          Gridlin.Cells[4,Linea]:=FormatNum(4,Gridlin.Cells[4,Linea],2,8);
          Gridlin.Cells[8,Linea]:='0';
              if hay_dtot then
              Gridlin.Cells[8,Linea]:=DGeneral.ARTPREU.FieldByname('DTO'+tar_Act).asstring;
          end;

                if (hay_dtog) and (dGeneral.CliGru.locate('G_Gru'+';'+'G_Cli',vararrayof([gridlin.cells[5,Linea],TacProv]),[]))
                   and (dGeneral.Cligru.FieldByname('G_dto').Asstring<>'') then
                 begin
                     if Gridlin.Cells[8,Linea]='' then
                     Gridlin.Cells[8,Linea]:= '0';
                 Gridlin.Cells[8,Linea]:= IntTostr( strtoInt(Gridlin.Cells[8,Linea])+dGeneral.Cligru.FieldByname('G_dto').AsInteger);
                 end;
end;

 Gridlin.cells[3,Linea]:=FloatToStrF(strtofloat(gridlin.cells[3,Linea]),ffnumber, 10, 2);

        BtnEdit1.caption:='';
      CalcularTotal;

gridlin.RowCount := gridlin.RowCount +1;
gridlin.Row := gridlin.RowCount -1;
Gridlin.col:=1;
except
showmessage('Cantidad Incorrecta');
BtnEdit1.caption:='';
end;
end;



procedure TFrmAlbOb1.FormCreate(Sender: TObject);
begin
  Maxives:=TStringList.Create;
  Gridlin.ColWidths[0]:=0;
  Gridlin.ColWidths[5]:=0;
  Gridlin.ColWidths[6]:=0;
  Gridlin.ColWidths[7]:=0;
  Gridlin.ColWidths[8]:=0;
  Gridlin.ColWidths[9]:=0;

  GridLin.Cells[1,0]:=uppercase(Ms(34));
  GridLin.Cells[2,0]:=uppercase(copy(Ms(200),1,4)+'.');
  GridLin.Cells[3,0]:=' DEV.';
  GridLin.Cells[4,0]:=' PVP';

btnDat.caption:=uppercase(Ms(12));
btnsalir.caption:=uppercase(Ms(7));
Label2.Caption:=Ms(197);
Label5.Caption:=Ms(324);
end;



procedure TFrmAlbOb1.IniciaDatos;
var
boto:TspeedButton;
pant:string;
i:integer;
begin
Taula:=dGeneral.TpvConf;
Tlineas:= Dmalbaran.ALBLIN;
TaulaC:= Dmalbaran.ALBCAB;
label1.caption:='';

if (DbSerie.KeyValue='') or (DbSerie.KeyValue=null) then
begin
Bases.GSERIE.First;
DbSerie.KeyValue := Bases.Gserie.Fields[0].asString;
end;

dgeneral.TIENDA.locate('EM_COD',Bases.TERMINAL.fieldbyname('EM_PAN').asstring,[]);
pant:=dgeneral.TIENDA.fieldbyname('EM_PANT').asstring;

port_bal:= Bases.TERMINAL.fieldbyname('EM_PORT').asstring;
tipo_bal:= Bases.TERMINAL.fieldbyname('EM_BAL').asstring;

DGeneral.T15PANT.locate('G_COD',pant,[]);

DGeneral.TpvConf.Close;
DGeneral.GVENTA.Close;
DGeneral.TpvConf.tablename:='T15CP'+pant;
DGeneral.TpvConf.Open;
DGeneral.GVENTA.tablename:='T15GP'+pant;
DGeneral.GVENTA.Open;

    while not (DGeneral.GVENTA.eof) do
    begin
    boto := (FindComponent( ('gen'+DGeneral.GVENTA.fieldbyname('G_POS').asstring)) as TSpeedButton);
      if boto<>nil then
      begin
	 boto.Glyph:=NIL;
         boto.caption:=DGeneral.GVENTA.fieldbyname('G_DES').asstring;
         boto.hint:=  'C,'+DGeneral.GVENTA.fieldbyname('G_COD').asString;

         if DGeneral.GVENTA.fieldbyname('G_BMP').asString<>'' then
         begin
	     try
	      boto.Glyph.LoadFromFile (DGeneral.GVENTA.fieldbyname('G_BMP').asString);
	     except
             end;
          end;
       end;
    DGeneral.GVENTA.Next;
    end;

Gridlin.col:=1;
dGeneral.CLIENTES.Locate('cli_cod',TacProv,[]);
label3.Caption:=  dGeneral.CLIENTES.fieldbyname('CLI_RAZ').asstring;
edt_dto.text := dGeneral.CLIENTES.FieldByName('CLI_DTO').asstring;
cli_req := dGeneral.CLIENTES.FieldByName('CLI_REQ').asBoolean;
cli_inc := dGeneral.CLIENTES.FieldByName('CLI_INC').asBoolean;
cli_tar := dGeneral.CLIENTES.FieldByName('CLI_tar').asstring;
cli_esp := dGeneral.CLIENTES.FieldByName('CLI_ESP').asstring;
hay_dtot := dGeneral.CLIENTES.FieldByName('CLI_DTOT').asBoolean;
hay_dtog := dGeneral.CLIENTES.FieldByName('CLI_DTOG').asBoolean;
Edit3.text:=dGeneral.CLIENTES.FieldByName('CLI_RUT').asString;
Edit4.text:=dGeneral.CLIENTES.FieldByName('CLI_VEH').asString;
Edit5.text:=dGeneral.CLIENTES.FieldByName('CLI_REPR').asString;
Cviaje.text:='1';

if edit1.Text<>'' then                         //Modifica albarà
begin
    TaulaC.Locate('ALB_CLAVE',edit1.Text,[]);
    TaulaC.edit;
    Dbserie.KeyValue:= TaulaC.FieldByName('ALB_SERIE').asstring;
    DBedit1.Text:=TaulaC.FieldByName('ALB_FEC').asstring;
    label1.caption:=Ms(198)+TaulaC.FieldByName('ALB_NUM').asstring;
    Cviaje.text:=TaulaC.FieldByName('ALB_VIA').asstring;
    Edit2.text:=TaulaC.FieldByName('ALB_REF').asString;
    Edit3.text:=TaulaC.FieldByName('ALB_RUTA').asString;
    Edit4.text:=TaulaC.FieldByName('ALB_VEH').asString;
    Edit5.text:=TaulaC.FieldByName('ALB_REP').asString;

    Tlineas.refresh;
    Tlineas.Locate('Lin_clave',edit1.Text,[]);
	    i:=1;
    while not(Tlineas.eof) and (Tlineas.FieldByName('LIN_CLAVE').AsString=edit1.Text) do
    begin
       with GridLin do
       begin
       Cells[0,i]:=Tlineas.FieldByName('LIN_ART').AsString;
       Cells[1,i]:=Tlineas.FieldByname('LIN_DES').asstring;
       Cells[2,i]:=Tlineas.FieldByName('LIN_CAN').AsString;
       Cells[3,i]:=Tlineas.FieldByName('LIN_dev').AsString;
       Cells[4,i]:=Tlineas.FieldByName('LIN_pre').AsString;
       cells[5,i]:=Tlineas.FieldByName('LIN_GRU1').asstring;
       Cells[8,i]:=Tlineas.FieldByName('LIN_DTO').AsString;
       Cells[9,i]:=Tlineas.FieldByName('LIN_IVA').AsString;
       Cells[6,i]:=Tlineas.FieldByName('LIN_IMP').AsString;
       Cells[10,i]:=Tlineas.FieldByName('LIN_LOT').AsString;
          i:=i+1;
          RowCount := RowCount +1;
        end;
       Tlineas.Next;
  end;
    edit1.text:=TaulaC.FieldByName('ALB_NUM').asstring;
         Bases.Gserie.locate( 'G_COD', TaulaC.FieldByName('ALB_serie').asstring,[]);
    CalcularTotal;
end;

if Edit3.text='' then
edit3.text:='0';
if Edit4.text='' then
edit4.text:='0';
if Edit5.text='' then
edit5.text:='0';

gen1.click;
end;




procedure TFrmAlbOb1.GridlinGetCellAlignment(Sender: TObject; ARow,
  ACol: Integer; var HorAlignment: TAlignment;
  var VerAlignment: TVerticalAlignment);
begin
if Arow=0 then
HorAlignment:=taLeftJustify
else
  begin
	 if Acol<2 then
	 HorAlignment:=taLeftJustify
	 else
	 HorAlignment:=taRightJustify;
  end;
end;


procedure TFrmAlbOb1.BtnSalirClick(Sender: TObject);
begin
close;
end;




procedure TFrmAlbOb1.BtnN7Click(Sender: TObject);
begin
BtnEdit1.caption:=BtnEdit1.caption+(Sender as TSpeedButton).caption;
end;


procedure TFrmAlbOb1.BtnAnulaClick(Sender: TObject);
begin
        If BtnEdit1.caption<>'' then
        BtnEdit1.caption:=''
        else
        begin
           if gridlin.focused then
           begin
              if Gridlin.RowCount=2 then
              Gridlin.EmptyAll
              else
              Gridlin.RemoveRow;

                 if Gridlin.Cells[1,Gridlin.RowCount-1]<>'' then  //crea línea
                 gridlin.RowCount := gridlin.RowCount +1;
              Gridlin.Row:=  gridlin.RowCount-1;
           end;
        CalcularTotal;
        end;
 end;


procedure TFrmAlbOb1.CalcularTotal;
var
    I,lm:integer;
    calcul:real;
  total_bru1,total_bru2,total_bru3:real;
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
          if Cells[0,i]<>'' then
          begin
          Cells[8,i]:= FormatNum(6,Cells[8,i],0,2);
          Cells[4,i]:= FormatNum(7,Cells[4,i],2,12);

            calcul := strtofloat(Cells[2,i]) - strtofloat(Cells[3,i]);
            calcul := calcul * strtofloat(Cells[4,i]);
            calcul := calcul - (calcul * ((strtofloat(Cells[8,i]) / 100)));
	    Cells[6,i]:= FormatNum(7,Floattostr(calcul),2,12);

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
	    	     	   	  0:	suma_bru1:= suma_bru1 + strtofloat(Cells[6,i]);
		       	   	  1:	suma_bru2:= suma_bru2 + strtofloat(Cells[6,i]);
		            	  2:	suma_bru3:= suma_bru3 + strtofloat(Cells[6,i]);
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
            total_bru1 :=strtoFloat(FormatNum(7,Floattostr(total_bru1),2,12));
            total_bru2 :=strtoFloat(FormatNum(7,Floattostr(total_bru2),2,12));
            total_bru3 :=strtoFloat(FormatNum(7,Floattostr(total_bru3),2,12));
	    end;

           try
           cli_dto := strtofloat(edt_dto.text);
           except
           cli_dto :=0;
           end;
        total_pts1 := total_bru1 - ( total_bru1 * (cli_dto / 100));
        total_pts2 := total_bru2 - ( total_bru2 * (cli_dto / 100));
        total_pts3 := total_bru3 - ( total_bru3 * (cli_dto / 100));
        total_pts1 :=strtoFloat(FormatNum(7,Floattostr(total_pts1),2,12));
        total_pts2 :=strtoFloat(FormatNum(7,Floattostr(total_pts2),2,12));
        total_pts3 :=strtoFloat(FormatNum(7,Floattostr(total_pts3),2,12));


              if (MaxIves.Count >= 1) then
        begin
   	    Total_iva1 := (total_pts1 * (strtofloat(MaxIves.strings[0]) /100));
	   if Bases.TIVA.Locate('TPCI',MaxIves.strings[0],[]) then
	   lb_req1.Caption:=Bases.TIVA.fieldByName('TPCR').asString;
        end;
        if (MaxIves.Count >= 2) then
        begin
   	    Total_iva2 := (total_pts2 * (strtofloat(MaxIves.strings[1]) /100));
	    if Bases.TIVA.Locate('TPCI',MaxIves.strings[1],[]) then
	    lb_req2.Caption:=Bases.TIVA.fieldByName('TPCR').asString;
        end;
        if (MaxIves.Count = 3) then
        begin
   	    Total_iva3 := (total_pts3 * (strtofloat(MaxIves.strings[2]) /100));
	    if Bases.TIVA.Locate('TPCI',MaxIves.strings[2] ,[]) then
	    lb_req3.Caption:=Bases.TIVA.fieldByName('TPCR').asString;
        end;
    if cli_req  then
    begin
  	total_req1 := total_pts1 * ( strtofloat(lb_req1.Caption)/100);
    total_req1:=strtofloat( FormatNum(7,floattostr(total_req1),2,12));
   	total_req2 := total_pts2 * ( strtofloat( lb_req2.Caption)/ 100);
    total_req2:=strtofloat( FormatNum(7,floattostr(total_req2),2,12));
   	total_req3 := total_pts3 * ( strtofloat( lb_req3.Caption)/ 100);
    total_req3:=strtofloat( FormatNum(7,floattostr(total_req3),2,12));
    end;

        total_iva1:=strtofloat( FormatNum(7,floattostr(total_iva1),2,12));
	total_iva2:=strtofloat( FormatNum(7,floattostr(total_iva2),2,12));
    	total_iva3:=strtofloat( FormatNum(7,floattostr(total_iva3),2,12));

     des := ((total_bru1 + total_bru2 + total_bru3 ) * cli_dto) / 100;
  Btntotal.Caption := FloattostrF( total_pts1 + total_pts2 + total_pts3 + total_iva1 + total_iva2 + total_iva3 +
       total_req1 + total_req2 + total_req3,ffFixed, 12, totDec );
    end;
end;



procedure TFrmAlbOb1.GridlinGetCellColor(Sender: TObject; ARow,
  Acol: Integer; AState: TGridDrawState; ABrush: TBrush; AFont: TFont);
begin
      if (Arow>0) and (gdFocused in AState)  then
      begin
      ABrush.color:=$00D96C00;
      Afont.Color:=Clwhite;
      end;
end;


procedure TFrmAlbOb1.BtntotalClick(Sender: TObject);
var
NL:Integer;
hay_lineas:boolean;
begin
hay_lineas:=false;
    for  nl:=1 to Gridlin.RowCount-1 do
    begin
    if Gridlin.Cells[0,nl]<>'' then
    hay_lineas:=True;
    end;
if not hay_lineas then Exit;
CalcularTotal;
                if edit1.text='' then
                begin
                Bases.Gserie.Refresh;
                Bases.Gserie.locate( 'G_cod', Dbserie.Text,[]);
                Bases.Gserie.edit;
                   Edit1.Text:= trim( inttostr(Bases.Gserie.Fieldbyname('G_ALB').asInteger+1));
                Bases.Gserie.Fieldbyname('G_ALB').asstring:=Edit1.Text;
                Bases.Gserie.Post;

                TaulaC.append;
                TaulaC.FieldByName('ALB_NUM').asString:= Edit1.Text;
            	TaulaC.FieldByName('alb_SERIE').asstring:=dbSerie.Text;
            	TaulaC.FieldByName('alb_clave').asstring:=dbSerie.Text+Edit1.Text;
                end;

                clave1:=TaulaC.FieldByName('alb_clave').asstring;

                TaulaC.FieldByName('alb_ref').AsString := edit2.text;
                TaulaC.FieldByName('alb_ruta').AsString := edit3.text;
                TaulaC.FieldByName('alb_veh').AsString := edit4.text;
                TaulaC.FieldByName('alb_rep').AsString := edit5.text;
      		TaulaC.FieldByName('alb_cli').AsString := TacProv;
		TaulaC.FieldByName('alb_fec').AsString := DBedit1.Text;
    		TaulaC.FieldByName('alb_VIA').AsString := cviaje.Text;
                TaulaC.FieldByName('ALB_TIP').AsBoolean := cli_inc;
           	TaulaC.FieldByName('ALB_PTS').AsString:= Btntotal.caption;
            	TaulaC.FieldByName('ALB_DTO').asstring:= edt_dto.text;
           	TaulaC.FieldByName('ALB_BIM1').Asfloat:= total_pts1;
           	TaulaC.FieldByName('ALB_BIM2').Asfloat:= total_pts2;
           	TaulaC.FieldByName('ALB_BIM3').Asfloat:= total_pts3;
                TaulaC.FieldByName('ALB_BRU1').AsFloat:= suma_bru1;
           	TaulaC.FieldByName('ALB_BRU2').AsFloat:= suma_bru2;
           	TaulaC.FieldByName('ALB_BRU3').AsFloat:= suma_bru3;
           	Taulac.FieldByName('ALB_IVA1').Asfloat:=  Total_iva1;
           	TaulaC.FieldByName('ALB_IVA2').Asfloat:=  Total_iva2;
                TaulaC.FieldByName('ALB_IVA3').Asfloat:=  Total_iva3;
                TaulaC.FieldByName('ALB_TIVA1').AsFloat:=0;
                TaulaC.FieldByName('ALB_TIVA2').AsFloat:=0;
                TaulaC.FieldByName('ALB_TIVA3').AsFloat:=0;
                if (MaxIves.Count >= 1) then
                TaulaC.FieldByName('ALB_TIVA1').AsString := MaxIves.strings[0];
                if (MaxIves.Count >= 2) then
           	TaulaC.FieldByName('ALB_TIVA2').AsString := MaxIves.strings[1];
                if (MaxIves.Count >= 3) then
           	TaulaC.FieldByName('ALB_TIVA3').AsString := MaxIves.strings[2];
           	TaulaC.FieldByName('ALB_REQ1').Asfloat := total_req1;
           	TaulaC.FieldByName('ALB_REQ2').Asfloat := total_req2;
           	TaulaC.FieldByName('ALB_REQ3').Asfloat := total_req3;
                TaulaC.FieldByName('ALB_TREQ1').AsString := lb_req1.caption;
           	TaulaC.FieldByName('ALB_TREQ2').AsString := lb_req2.caption;
           	TaulaC.FieldByName('ALB_TREQ3').AsString := lb_req3.caption;
           	TaulaC.FieldByName('ALB_DES').Asfloat := des;
        	TaulaC.FieldByName('ALB_BLAN').AsString := dGeneral.CLIENTES.FieldByName('cli_Blan').AsString;
                TaulaC.FieldByName('ALB_ABO').AsString :=DBedit1.Text;
                TaulaC.Post;
           GrabarLinies;
      close;
end;


procedure TFrmAlbOb1.GrabarLinies;
var
num_lin,i : integer;
begin

if (hay_st) and (Edit1.Text<>'') then
StLinea(clave1,'',Tlineas);    { MODIFICA , Suma la quantitat anterior }

    with Gridlin do
    begin
    Tlineas.refresh;
    Tlineas.Locate('Lin_clave',clave1,[]);
           	i:=1;
    	        num_lin:=1;
            while i <= RowCount-1 do
            begin
            	if (Cells[0,i]<>'') then
                begin
                DGeneral.ARTICULO.Locate('ART_COD',Cells[0,i],[]);

                    if (Tlineas.FieldByName('LIN_CLAVE').ASString<>Clave1)
	                    or (Tlineas.EOF) or (Edit1.Text='') then
                    begin
          	    Tlineas.append;
                    Tlineas.FieldByName('LIN_DOC').AsString :=Edit1.Text;
	            Tlineas.FieldByName('LIN_CLAVE').AsString := Clave1;
                    end
                    else
                    Tlineas.Edit;

                    Tlineas.FieldByName('LIN_SERIE').AsString := dbserie.Text;
                    Tlineas.FieldByName('LIN_VIA').AsString := cviaje.Text;
    	            Tlineas.FieldByName('LIN_NUM').AsInteger := num_lin;
                    Tlineas.FieldByName('LIN_ART').AsString := Cells[0,i];
            	    Tlineas.FieldByName('LIN_DES').AsString := Cells[1,i];
                    Tlineas.FieldByName('LIN_CAN').AsString := Cells[2,i];
	     	    Tlineas.FieldByName('LIN_DEV').AsString := Cells[3,i];
    	            Tlineas.FieldByName('LIN_PRE').AsString := Cells[4,i];
       		    Tlineas.FieldByName('LIN_IVA').AsString := Cells[9,i];
            	    Tlineas.FieldByName('LIN_DTO').AsString := Cells[8,i];
                    Tlineas.FieldByName('LIN_IMP').AsString := Cells[6,i];
		    Tlineas.FieldByName('LIN_FEC').AsString := DBEDit1.Text;
                    Tlineas.FieldByName('LIN_CLI').AsString := TacProv;
                    Tlineas.Fieldbyname('LIN_RUT').Asstring:=edit3.text;
                    Tlineas.Fieldbyname('LIN_ABO').Asstring:=TaulaC.FieldByName('ALB_ABO').AsString;
                    Tlineas.Fieldbyname('LIN_VEH').Asstring:=edit4.text;
                    Tlineas.Fieldbyname('LIN_GRU1').Asstring:=DGeneral.ARTICULO.Fieldbyname('ART_PROD').asstring;
                    Tlineas.Fieldbyname('lin_ALM').Asstring:=DGeneral.ARTICULO.Fieldbyname('ART_ALM').Asstring;
               	    Tlineas.FieldByName('LIN_ARTP').AsString :=DGeneral.ARTICULO.fieldbyname('art_codp').asstring;
                    Tlineas.FieldByName('LIN_ST').AsBoolean:=DGeneral.ARTICULO.fieldbyname('art_std').asBoolean;
                    Tlineas.FieldByName('LIN_NUMC').AsString:='';
         	    Tlineas.FieldByName('LIN_TEX').AsString :=dGeneral.CLIENTES.FieldByName('cli_Blan').AsString;
                    Tlineas.FieldByName('LIN_LOT').AsString:=Cells[10,i];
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

             if(Cells[0,i]<>'') then         //Si hi han més linies al fitxer dels que s'han grabat eliminen
             begin
	           while (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave1)
              	      and (Tlineas.FieldByName('LIN_NUM').asinteger>=num_lin) do
                   Tlineas.Delete;
             end;
        end;

if hay_st then     //Resta del Stock
StLinea(Clave1,'S',Tlineas);
end;



procedure TFrmAlbOb1.GridlinAfterEdit(Sender: TObject; col, row: Integer);
begin
if (Gridlin.col=2) and (dato_ant='') then
begin
art_alb:= trim(Gridlin.Cells[1,Row]);   {Busca el codi de barres}
     if art_alb<>'' then
     begin
     DGeneral.ARTICULO.Refresh;
       if DGeneral.ARTICULO.Locate('ART_BAR',art_alb,[]) then
       BuscaArt('B')
       else          { Si no hi es a la fitxa principal ho busca a l'arxiu de c.barres }
          if Dgeneral.ARTIBAR.Locate('ART_DES',art_alb,[]) then
          BuscaArt('B1')
          else
          begin
          Gridlin.Col:=1;
          Gridlin.Cells[1,Row]:='';
          end;
     end;
end
else
Gridlin.Cells[Col,Row]:= dato_ant;
end;



procedure TFrmAlbOb1.GridlinBeforeEdit(Sender: TObject; col, row: Integer);
begin
dato_ant:=Gridlin.Cells[Col,Row];
end;



procedure TFrmAlbOb1.BtnEdit1Click(Sender: TObject);
begin
if (btnEdit1.Caption<>'') then
begin
try
strtofloat(BtnEdit1.caption);
except
showmessage('Cantidad Incorrecta');
BtnEdit1.caption:='';
Exit;
end;
    if (ColAct=1) and (Gridlin.Cells[1,RowAct]='') then {entra el codi de barres manual}
    begin
    Gridlin.Cells[1,RowAct]:=Btnedit1.Caption;
       Gridlin.col:=2;
       BtnEdit1.caption:='';
    GridlinAfterEdit(Sender, 2, RowAct);
    Exit;
    end;

   if ColAct=2 then      { Deixa canviar la quantitat }
   Gridlin.Cells[2,RowAct]:=btnEdit1.caption;

   if ColAct=3 then        //devol
   Gridlin.Cells[3,RowAct]:=btnEdit1.caption;

   if ColAct=4 then        //pvp
   Gridlin.Cells[4,RowAct]:=btnEdit1.caption;

CalcularTotal;
BtnEdit1.caption:='';
end;
end;



procedure TFrmAlbOb1.GridlinSelectCell(Sender: TObject; ACol, ARow: Integer;
  var CanSelect: Boolean);
begin
RowAct:=ARow;
ColAct:=Acol;
end;



function TFrmAlbOb1.LeePeso(tarifa:string):string;
var
Peso:String;
intent:Integer;
begin
peso:='';
intent:=0;
Comport1.Port:='COM'+port_bal;

if tipo_bal='1' then
begin
Result:=LeeCampesa13('','');  //Balanza CAMPESA DINA BASIC RK10 con Protocolo 13
Result:=LeeCampesa13(tarifa,'1');  //Balanza CAMPESA DINA BASIC RK10 con Protocolo 13
Exit;
end;

if tipo_bal='2' then
begin
Result:=LeeGram(tarifa);      //Balanza GRAM
Exit;
end;

if tipo_bal='3' then
begin
Result:=LeeEco(tarifa);      //Balanza Epelsa ECO SP30
Exit;
end;


try        //Balanza EPELSA o CAMPESA DINA BASIC RK10 con Protocolo 29 y SERIE
Comport1.open;
   if Comport1.Connected then
   begin                         { Envia el caracter $ }
   Comport1.WriteStr(chr(36));

   while (copy(peso,4,1)<>'.')  and (intent<15000)
            or (length(trim(peso))<7) and (intent<15000) do     //15000
   begin
    ComPort1.ReadStr(peso,8);
    INC(intent);
   end;
ComPort1.close;

        peso:=copy(peso,3,8);
      if pos(chr(13),peso)<>0 then
      peso:=copy(peso,1,pos(chr(13),peso)-1);
   end;
except
Missatge(Ms(174), Ms(105), Application, mb_ok+mb_iconExclamation);
end;
   Result:=peso;
end;





function TFrmAlbOb1.LeeGram(tarifa:string):string;
var
Peso:String;
intent:Integer;
begin
peso:='';
intent:=0;
Comport1.open;
  if Comport1.Connected then
  begin
     while (peso='')  and (intent<45000) do
     begin
     ComPort1.ReadStr(peso,10);
     INC(intent);
     end;
        ComPort1.close;

              if pos('g',peso)<>0 then
              peso:=copy(peso,1,pos('g',peso)-1);
   peso:=floattostr( strtofloat(peso)/1000); //lo divide por 1000 para pasarlo a gramos
   end;
   Result:=peso;
end;




function TFrmAlbOb1.LeeEco(tarifa:string):string;   //SP30
var
Peso:String;
intent:Integer;
begin
peso:='';
intent:=0;
try
Comport1.DataBits:=DbSeven;
Comport1.Parity.Bits:=prEven;

//OJO se le tiene que cambiar la velocidad a la balanza
//Viene por defecto a 1200 y se debe poner a 9600.

Comport1.open;
  if Comport1.Connected then
  begin
     while (copy(peso,1,1)<>chr(2)) and (intent<15000) do
     begin
     ComPort1.ReadStr(peso,10);
       sleep(150);
     INC(intent);
     end;
        ComPort1.close;

         peso:=copy(peso,5,10);

         if copy(peso,1,1)='0'  then   //treu el primer 0 de davant
         peso:=copy(peso,2,length(peso));

         if copy(peso,1,1)='0'  then      //si es 0 son Grams
         begin
               while copy(peso,1,1)='0' do    //treu els 0
               peso:=copy(peso,2,length(peso));
                                                     // 20 /1000 = 0.020 gramos
          peso:=floattostr( strtofloat(peso)/1000); //lo divide por 1000 para pasarlo a gramos
         end
         else
            begin   // son Kg
              if length(peso)=4 then            //1kg
              peso:= copy(peso,1,1)+DecimalSeparator+copy(peso,2,4)
              else
              if length(peso)=5 then            //>9kg
              peso:= copy(peso,1,2)+DecimalSeparator+copy(peso,3,5);
            end;
    peso:= FloatToStrF( strtofloat(peso),ffnumber, 10,3); //formateja a 3 decimals
   end;
except
Missatge(Ms(174), Ms(105), Application, mb_ok+mb_iconExclamation);
end;

Comport1.DataBits:=dbEight;
Comport1.Parity.Bits:=prNone;
   Result:=peso;
end;



function TFrmAlbOb1.LeeCampesa13(tarifa,modo:string):string;
var
Peso:String;
intent:Integer;
begin
peso:='';
intent:=0;
try
Comport1.open;      // CAMPESA DINA BASIC RK10 con Protocolo 13

if Comport1.Connected then
begin

if modo='1' then
missatge('PULSE ACEPTAR PARA VER EL PESO', Ms(105), Application, mb_ok+mb_iconExclamation);

  while (copy(peso,1,1)<>CHR(2)) and (intent<15000) do
  begin
  ComPort1.ReadStr(peso,8);
  INC(intent);
  end;

ComPort1.close;

   if (intent>=15000) then
   Missatge('ERROR BALANZA CAMPESA Protocolo 13', Ms(105), Application, mb_ok+mb_iconExclamation)
   else
   begin                             //Formatea el peso
   peso:=copy(peso,2,5);   //Retorna  CHR(2)+ CHR(3)+ 002353  = 0.235 Grm.

         if copy(peso,1,1)='0'  then   //treu el primer 0 de davant
         peso:=copy(peso,2,length(peso));

         if copy(peso,1,1)='0'  then      //si es 0 son Grams
         begin
               while copy(peso,1,1)='0' do    //treu els 0
               peso:=copy(peso,2,length(peso));
                                                     // 20 /1000 = 0.020 gramos
          peso:=floattostr( strtofloat(peso)/1000); //lo divide por 1000 para pasarlo a gramos
         end
         else
            begin   // son Kg
              if length(peso)=4 then            //1kg
              peso:= copy(peso,1,1)+DecimalSeparator+copy(peso,2,4)
              else
              if length(peso)=5 then            //>9kg
              peso:= copy(peso,1,2)+DecimalSeparator+copy(peso,3,5);
            end;
    peso:= FloatToStrF( strtofloat(peso),ffnumber, 10,3); //formateja a 3 decimals
   end;
end;

except
  if modo='1' then
  Missatge(Ms(174)+' CAMPESA Protocolo 13', Ms(105), Application, mb_ok+mb_iconExclamation);
end;
   Result:=peso;
end;



procedure TFrmAlbOb1.BtnPor1Click(Sender: TObject);
begin
try
strtofloat(BtnEdit1.caption);
except
BtnEdit1.caption:='';
Exit;
end;
   Gridlin.Cells[2,RowAct]:=btnEdit1.caption;
     if Gridlin.Cells[0,RowAct]='' then  //tecla por
     Gridlin.col:=4;
BtnEdit1.caption:='';
end;



procedure TFrmAlbOb1.BtnMClick(Sender: TObject);
begin
Panel1.Visible:=True;
Gen1.Click;
end;


procedure TFrmAlbOb1.BtnCopiClick(Sender: TObject);
var
n,i,tot:integer;
begin
i:= gridlin.RowCount-2;        //copiar de l'anterior
if i<1 then
Exit;

tot:=(gridlin.RowCount-1)-i;

 for n:=1 to tot do
 begin
 CopiarAnt(i);
  INC(i);
 end;
end;


procedure TFrmAlbOb1.CopiarAnt(i: integer);
var
linea:integer;
begin
linea:=gridlin.RowCount-1;
 gridlin.cells[0,Linea]:=gridlin.cells[0,i];
 gridlin.cells[1,Linea]:=gridlin.cells[1,i];
 gridlin.cells[5,Linea]:=gridlin.cells[5,i];
 gridlin.cells[2,Linea]:=gridlin.cells[2,i];
 gridlin.cells[3,Linea]:=gridlin.cells[3,i];
 gridlin.cells[6,Linea]:=gridlin.cells[6,i];
 Gridlin.Cells[4,Linea]:=gridlin.cells[4,i];
 gridlin.cells[7,Linea]:=gridlin.cells[7,i];
 gridlin.cells[8,Linea]:=gridlin.cells[8,i];
 Gridlin.cells[9,Linea]:=gridlin.cells[9,i];
 gridlin.RowCount := gridlin.RowCount +1;
gridlin.Row := gridlin.RowCount-1;
CalcularTotal;
end;


procedure TFrmAlbOb1.FormClose(Sender: TObject; var Action: TCloseAction);
begin
 Maxives.Free;
end;

procedure TFrmAlbOb1.FormActivate(Sender: TObject);
begin
IniciaDatos;
end;

procedure TFrmAlbOb1.btnflecha1Click(Sender: TObject);
begin
 if Gridlin.Row< Gridlin.RowCount-1 then
 Gridlin.Row:= Gridlin.Row+1;
end;


procedure TFrmAlbOb1.btnFlechaClick(Sender: TObject);
begin
if Gridlin.Row>1 then
Gridlin.Row:= Gridlin.Row-1;
end;



procedure TFrmAlbOb1.BtnDatClick(Sender: TObject);
begin
FrmPedEn:=TFrmPedEn.create(self);
   with FrmPedEn do
   try
   Panel3.Visible:=True;
   edit1e.Text:=edit2.text;
   DBRut.KeyValue:=edit3.text;
   DbVeh.KeyValue:=edit4.text;
   DBRep.KeyValue:=Edit5.text;
   panel6.Visible:=False;
   Showmodal;
   finally
   edit2.text:=edit1e.Text;
   edit3.text:=DBRut.KeyValue;
   edit4.text:=DbVeh.KeyValue;
   Edit5.text:=DBRep.KeyValue;
   free;
   end;
end;


procedure TFrmAlbOb1.BtnlotClick(Sender: TObject);
begin
FrmPedEn:=TFrmPedEn.create(self);
   with FrmPedEn do
   try
   Label24.Caption:=Ms(620);
   edit1e.Text:=Gridlin.Cells[10,Gridlin.Row];
   panel6.Visible:=False;
   Showmodal;
   finally
   Gridlin.Cells[10,Gridlin.Row]:=edit1e.Text;
   free;
   end;
end;




end.

