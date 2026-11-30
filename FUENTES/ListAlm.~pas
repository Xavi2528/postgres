unit ListAlm;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Grids,utils, Editdate,Quickrpt, DBGrids, CheckLst,Variants;

type
  TFrmListAlm = class(TForm)
    Panel2: TPanel;
    Label10: TLabel;
    Label6: TLabel;
    Label3: TLabel;
    EditDate1: TEditDate;
    EditDate2: TEditDate;
    Panel3: TPanel;
    BtnSAlir: TSpeedButton;
    BtnPantalla: TSpeedButton;
    BtnImp: TSpeedButton;
    ComboGrup: TDBLookupComboBox;
    Label2: TLabel;
    Label12: TLabel;
    Label18: TLabel;
    Edit5: TEdit;
    Edit6: TEdit;
    Label19: TLabel;
    ListBox2: TListBox;
    CheckPor: TRadioGroup;
    CheckMin: TCheckBox;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
    procedure btnPantallaClick(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);

  private
    { Private declarations }
    checkdato:integer;
    Tlineas:TTable;
    procedure ExecQuery(printar:bool);
  public
    { Public declarations }
 end;

var
     FrmListAlm: TFrmListAlm;

implementation

{$R *.DFM}
uses DataBases, Idiomas,RepAlm, RepStock,
	 DmAlbara, DmGeneral, General,Ucrear, DmCompra ;


procedure TFrmListAlm.ExecQuery(printar:bool);
var
Clave,mensa,art_alb:string;
n:integer;
encon,grabar:boolean;
aQRepAlm: TQRepAlm;
aQRepSt:TQRepSt;
begin
mensa:= Ms(172)+copy(editdate1.text,1,5)+' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
       	' a '+copy(editDate2.text,1,5)+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));

       Bases.Query3.Close;
       Bases.query3.sql.clear;

         If checkdato= 50 then    {Listado de Stock }
    	 begin
	 Bases.Query3.sql.add('SELECT ART_ALM,art_cod as LIN_ART,art_min AS LIN_CAN2,art_St as LIN_CAN,art_des as LIN_DES,g_des as LIN_DES1 FROM ARTST,ALMACEN left outer join articles');
	 Bases.Query3.sql.add('ON art_cod=articles.art_cod');
	 Bases.Query3.sql.add('WHERE art_alm=g_cod');

  	        if (CheckMin.Checked) then
  	        Bases.Query3.sql.add('AND articles.art_min>art_st');

                if (edit5.text<>'') or (edit6.text<>'') then
	        begin
	        Bases.Query3.sql.add('AND (art_cod>='''+edit5.text+''')');
	        Bases.Query3.sql.add('AND (art_cod<='''+edit6.text+''')');
	        end;

       	      if (ComboGrup.KeyValue<>'0') and (ComboGrup.KeyValue<>null) then
	      Bases.Query3.sql.add('AND (articles.art_gru= "' +inttostr(ComboGrup.KeyValue) +'")' );

              if (checkPor.ItemIndex=0) and not(CheckMin.Checked) then
	      Bases.Query3.sql.add('ORDER BY ART_ALM,ART_COD')
              else
  	      Bases.Query3.sql.add('ORDER BY ART_COD');
       Bases.Query3.Open;
       end
       else
       begin                      //Listado Movimientos Almacén
      	   Bases.ALBTMP.close;
           Bases.ALBTMP.EmptyTable;
           Bases.ALBTMP.Open;
           Tlineas:=Dmcompras.ALBML;

           for n:=1 to 2 do
           begin
            Bases.QueryCli.Close;
            Bases.queryCli.sql.clear;
              if n=1 then                        { Albarans de COMPRA }
              Bases.QueryCli.sql.add('SELECT ALB_CLAVE FROM ALBMC')
              else
              Bases.QueryCli.sql.add('SELECT ALB_CLAVE FROM ALBCAB');

              Bases.QueryCli.sql.add('WHERE ( ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
              Bases.QueryCli.sql.add('AND ( ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
              Bases.Querycli.sql.add('ORDER BY ALB_CLAVE');
              Bases.QueryCli.open;

              if n=2 then
              Tlineas:=Dmalbaran.ALBLIN;

             while not (Bases.QueryCli.eof) do        { Suma l'ALBARÀ del Stock}
             begin
             Clave:= Bases.Querycli.fieldbyname('ALB_CLAVE').asstring;
                     	Tlineas.Locate('LIN_CLAVE',Clave,[]);

                 while (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave) and not (Tlineas.eof) do
                 begin
                 encon:=False;
                 art_alb:=Tlineas.fieldbyname('LIN_ART').asstring;

                 if (art_alb<>'') and (Tlineas.fieldbyname('LIN_CAN').asfloat<>0)
                     and (Tlineas.fieldbyname('LIN_ALM').asstring<>'') then
                 begin
                 grabar:=True;
                      if (edit5.text<>'') and (edit6.text<>'') then
	              begin
		        if (art_alb<edit5.text) or (art_alb>edit6.text) then
        	        grabar:=False;
	              end;
                              Dgeneral.ARTICULO.locate('ART_COD',art_Alb,[]);
                      if dgeneral.articulo.FieldByName('ART_ST').asBoolean=False then
                      grabar:=False;

                      if (ComboGrup.KeyValue<>'0') and (ComboGrup.KeyValue<>null)
			  and (Dgeneral.ARTICULO.fieldbyname('art_gru').asString<>ComboGrup.KeyValue) then
                      grabar:=False;

                         if grabar then
                         begin
                           if CheckMin.Checked then   //Fa el total
                           encon:=Bases.Albtmp.locate('lin_art'+';'+'lin_dto',vararrayof([art_alb,Tlineas.fieldbyname('lin_alm').asstring]),[]);

                             if not encon then
                             Bases.Albtmp.append
                             else
                             Bases.Albtmp.edit;

		           Bases.Albtmp.FieldByName('lin_art').asstring:=art_alb;
                	   Bases.Albtmp.FieldByName('lin_des').asstring:=Tlineas.fieldbyname('lin_des').asstring;
                              if n=1 then
         		      Bases.Albtmp.FieldByName('lin_DEV2').asfloat:=Bases.Albtmp.FieldByName('lin_DEV2').asfloat+Tlineas.fieldbyname('lin_can').asfloat
                              else
         		      Bases.Albtmp.FieldByName('lin_dev').asFloat:=Bases.Albtmp.FieldByName('lin_dev').asFloat+Tlineas.fieldbyname('lin_can').asfloat;

                           Bases.Albtmp.FieldByName('LIN_CAN').asFloat:=Bases.Albtmp.FieldByName('LIN_DEV2').asFloat-Bases.Albtmp.FieldByName('lin_dev').asFloat;
 		           Bases.Albtmp.FieldByName('lin_CLAVE').asstring:=Clave;
  			   Bases.Albtmp.FieldByName('lin_dto').asString:=Tlineas.fieldbyname('lin_alm').asstring;
			   Bases.Albtmp.FieldByName('lin_fec').asString:=Tlineas.fieldbyname('lin_fec').asstring;
			   Bases.Albtmp.FieldByName('lin_cli').asString:=Tlineas.fieldbyname('lin_cli').asstring;
                           Bases.Albtmp.FieldByName('lin_can2').asString:=dgeneral.articulo.FieldByName('ART_min').asString;

                              if (Dgeneral.Almacen.locate('G_COD',Tlineas.fieldbyname('lin_alm').asstring,[])) then
  			      Bases.Albtmp.FieldByName('lin_des1').asString:=dgeneral.almacen.fieldbyname('g_des').asstring;
                         Bases.Albtmp.post;
                         end;
                    end;
                       Tlineas.next;
                 end;
            Bases.QueryCli.next;
            end;
          end;     {for}

       end;

     	     { Prepara el Llistat }
    case checkdato of
         51:begin                      {Listado movimientos}
	     Bases.query1.close;
	     Bases.query1.sql.clear;
             Bases.Query1.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');
	     Bases.Query1.SQL.Add('ORDER BY '+ListBox2.items[CheckPor.itemIndex]);
	     Bases.query1.open;

            if CheckMin.Checked then      //Total
            begin
            aQRepSt:=TQRepSt.Create(nil);
            aQRepSt.PrinterSettings.PrinterIndex:=ImpLis;
            aQRepSt.Dataset:=Bases.Query1;
            aQRepSt.QRLabel5.Caption:=nom_act;
            aQRepSt.QRLabel4.Caption:=Ms(34);
            aQRepSt.QRLabel12.Caption:=Ms(341);
            aQRepSt.QRLabel3.Caption:=Ms(72);
            aQRepSt.QRLabel1.Caption:=caption;
            aQRepSt.QRLabel7.Caption:='Del '+editdate1.text+' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
                       	' a '+editDate2.text+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));;

                if printar then
                begin
                aQRepSt.Print;   //per Impresora
                aQRepSt.free;
                end
  	           else
                   begin
                    aQRepSt.Preview; //per Pantalla
                    aQRepSt.free;
                   end;
            end
            else                         //Detallat
            begin
            aQRepAlm:=TQRepAlm.Create(nil);
            aQRepAlm.PrinterSettings.PrinterIndex:=ImpLis;
            aQRepAlm.QRLabel5.Caption:=nom_act;
	    aQRepAlm.QRLabel1.Caption:=caption;
	    aQRepAlm.QrLabel9.Caption:=Ms(197);
	    aQRepAlm.QrLabel7.Caption:=copy(Ms(152),1,3)+'.';
            aQRepAlm.QrLabel12.Caption:=Ms(365);
            aQRepAlm.QrLabel4.Caption:=Ms(34);
            aQRepAlm.Lb_Dto.Caption:=Ms(198);

     		   if printar then
            	   begin
	           aQRepAlm.Print;   //per Impresora
    	           aQRepAlm.free;
        	   end
  	           else
                   begin
                   aQRepAlm.Preview; //per Pantalla
		   aQRepAlm.free;
                   application.ProcessMessages;
                   end;
              end;

         end;

         50:begin               {Listado stock}
            aQRepSt:=TQRepSt.Create(nil);
            aQRepSt.PrinterSettings.PrinterIndex:=ImpLis;
            aQRepSt.QRLabel5.Caption:=nom_act;
            aQRepSt.DataSet:=Bases.Query3;
            aQRepSt.QRLabel4.Caption:=Ms(34);
            aQRepSt.QRLabel12.Caption:=Ms(341);
            aQRepSt.QRLabel3.Caption:=Ms(72);
            aQRepSt.QRLabel7.Caption:='';
                if printar then
                begin
                aQRepSt.Print;   //per Impresora
                aQRepSt.free;
                end
  	           else
                   begin
                    aQRepSt.Preview; //per Pantalla
                    aQRepSt.free;
                   end;
           end;
    end;

end;



procedure TFrmListAlm.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmListAlm.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;



procedure TFrmListAlm.btnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmListAlm.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
// Suprimir con tecla Espacio
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=Null;
 key:=#0;
end;


procedure TFrmListAlm.btnPantallaClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmListAlm.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmListAlm.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMalbaran,DMAlbaran);
AbreData( TDMcompras,DMCompras);

label2.caption:=Ms(64);
label12.caption:=Ms(94);
label3.caption:=Ms(197);

caption:=Ms(6);
checkPor.caption:=Ms(138);
checkPor.items.Add(Ms(72));
checkPor.items.Add(Ms(94));
checkPor.itemindex:=1;
CheckDato:=frm_general.Produc;

      if CheckDato=51 then
      begin
      caption:=Ms(166);
      panel2.visible:=True;
      end
      else
      CheckMin.caption:= 'Stock '+Ms(341);

editDate1.text:=DateToStr(date);
editDate2.text:=DateToStr(date);
end;



procedure TFrmListAlm.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DmAlbaran);
CierraData(DmCompras);
Action:=cafree;
end;



end.
