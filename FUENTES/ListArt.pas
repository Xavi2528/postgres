unit ListArt;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils,Printers, buscar1, DBGrids;

type
  TFrmListaArt = class(TForm)
    Panel2: TPanel;
    CheckPor: TRadioGroup;
    checkdato: TRadioGroup;
    Panel1: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPantalla: TSpeedButton;
    ComboGrup: TDBLookupComboBox;
    Label2: TLabel;
    ComboProd: TDBLookupComboBox;
    Label8: TLabel;
    CheckInc: TCheckBox;
    ListBox1: TListBox;
    Fabrica: TRadioGroup;
    Bevel1: TBevel;
    FieldsList: TListBox;
    BtnTecla: TSpeedButton;
    BtnBarras: TSpeedButton;
    RTarifa: TRadioGroup;
    Edit2: TEdit;
    Label3: TLabel;
    Label4: TLabel;
    Edit5: TEdit;
    Edit6: TEdit;
    Label19: TLabel;
    Label18: TLabel;
    Label12: TLabel;
    BtnBuscar: Tbuscar1;
    Panel8: TPanel;
    Calta: TCheckBox;
    CBaja: TCheckBox;
    DBTar: TDBLookupComboBox;
    Label5: TLabel;
    comboDia: TComboBox;
    Label1: TLabel;
    CheckArt: TCheckBox;
    Panel4: TPanel;
    ComboCai: TDBLookupComboBox;
    Label6: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure btnPantallaClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
    procedure checkdatoClick(Sender: TObject);
    procedure BtnTeclaClick(Sender: TObject);
    procedure BtnBarrasClick(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure comboDiaKeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
    Taula: TTable;
    hay_bar:boolean;
    procedure ExecQuery(printar:bool);
  public
    { Public declarations }
 end;

var
     FrmListaArt: TFrmListaArt;

implementation

{$R *.DFM}
uses DataBases, Idiomas, RepArt3, DmGeneral,  RepEti, RepBarra,
     RepArtVen,Ucrear;


procedure TFRmListaArt.ExecQuery(printar:bool);
var
copias,n,I,Control:Integer;
   cero,camp:string;
   aQRepArtVen:TQRepArtBen;
   aQRepArtPag:TQRepArtPag;
   aQRepEti:TQRepEti;
   aQRepBar:TQRepBar;
begin
cero:='0';
camp:=BuscaTarAct(datetostr(date));

  if (Combodia.text<>'') and (checkdato.itemindex<>3) then
  camp:=inttostr(combodia.itemindex+1);

        Bases.Query3.close;
	Bases.Query3.sql.clear;

    if (checkdato.itemindex<>0) or (hay_bar) then
    begin
      if checkdato.itemindex<>3 then
      begin
      Bases.Query3.sql.add('SELECT art_cod,art_codp,art_des,ART_BAR,art_gru,art_prod,art_bl');
      Bases.Query3.sql.add(',artpreu.pv'+camp+',artpreu.pv'+camp+'s'+',artpreu.dto'+camp);
      end;
    end
    else
    if checkdato.itemindex=0 then
    Bases.Query3.sql.add('SELECT art_cod,art_codp,art_des,tpci,art_cos,g_des,art_gru,art_prod,art_cta,art_va,ART_BAR,art_bl');


    if checkdato.itemindex=3 then   //Beneficio
    begin
    Bases.Query3.sql.add('SELECT art_gru,art_prod,art_cod,art_des,art_Tar,ART_COS');
    Bases.Query3.sql.add(',artpreu.pv'+camp+',artpreu.pv'+camp+'s'+',artpreu.dto'+camp+',pvi,pvis,ben,dif,bent');
    Bases.Query3.sql.add('FROM ARTICLES,artpreu ');
    Bases.Query3.sql.add('WHERE art_cod=ARTPREU.ART_COD');
    Bases.Query3.sql.add('AND artpreu.ben<>0');
    end
    else
        if checkdato.itemindex=0 then   //General
        begin
    	Bases.Query3.sql.add('FROM Gart,ARTICLES left outer join Tiva');
      	Bases.Query3.sql.add('ON art_iva=tiva.g_cod');
        Bases.Query3.sql.add('WHERE art_gru=gart.g_COD');
        end;

         if (checkdato.itemindex=1) or (checkdato.itemindex=2) then   //tarifas
         begin
         Bases.Query3.sql.add('FROM ARTICLES,artpreu ');
         Bases.Query3.sql.add('WHERE art_cod=ARTPREU.ART_COD');
         Bases.Query3.sql.add('AND (ART_TAR='''+inttostr(dbtar.keyvalue)+''')');
            if NOT CheckArt.Checked then
            begin
              if Rtarifa.ItemIndex<>2 then
              Bases.Query3.sql.add('AND artpreu.pv'+camp+'<>0')
              else
              Bases.Query3.sql.add('AND artpreu.pv'+camp+'s<>0');
            end;
         end;

          if panel4.Visible then            //F9 C.BLATS
          Bases.Query3.sql.add('AND ART_BL<>""');


       	if Fabrica.itemindex<>2 then
        begin
           if Fabrica.itemindex=0 then
	   Bases.Query3.sql.add('AND art_fab=True')
           else
	   Bases.Query3.sql.add('AND art_fab<>True');
        end;

      if (edit5.text<>'') and (edit6.text<>'') then
      begin
      Bases.Query3.sql.add('AND (art_cod>='''+edit5.text+''')');
      Bases.Query3.sql.add('AND (art_cod<='''+edit6.text+''')');
      end;

      if not (Cbaja.Checked) and (Calta.Checked) then   //baja
      Bases.Query3.sql.add('AND ART_BAJ IS NULL')
      else
      if (Cbaja.Checked) and not (Calta.Checked) then
      Bases.Query3.sql.add('AND not ART_BAJ IS NULL');


   if (edit5.text='') and (edit6.text='') then
   begin
       control:=0;
     for I:=0 to FieldsList.Items.Count-1 do
     begin
      if FieldsList.Selected [I] then
        begin
          if control = 1 then
          Bases.Query3.sql.add(','+copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1))
          else
          begin
            Bases.Query3.sql.add('AND (ART_COD in(' +copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1));
            control:=1;
          end;
        end;
     end;
      if control>0 then
      Bases.Query3.sql.add('))');
   end;

   	if ComboGrup.Text<>'' then
    	Bases.Query3.sql.add('AND (art_gru='''+inttostr(ComboGrup.keyvalue)+''')');

   	if ComboProd.Text<>'' then
    	Bases.Query3.sql.add('AND (art_prod='''+inttostr(ComboProd.keyvalue)+''')');

   	if ComboCai.Text<>'' then
    	Bases.Query3.sql.add('AND (art_tpv='''+inttostr(ComboCai.keyvalue)+''')');


    Bases.Query3.sql.add('AND ART_TIP=True');    {Venda}

    if hay_bar then
    Bases.Query3.sql.add('AND ART_BAR<>""');

    if checkdato.itemindex=3 then    //Beneficio
    begin
        if Checkpor.ItemIndex<2 then
        Bases.Query3.sql.add('ORDER BY '+ListBox1.Items[checkpor.itemindex]+',ART_TAR')
        else
        Bases.Query3.sql.add('ORDER BY ART_COD,ART_TAR');
    end
    else
    begin
          if Checkpor.ItemIndex>1 then
          Bases.Query3.sql.add('ORDER BY '+ListBox1.Items[checkpor.itemindex]+',ART_COD')
          else
          Bases.Query3.sql.add('ORDER BY '+ListBox1.Items[checkpor.itemindex]);
    end;

 Bases.Query3.open;

      if (hay_bar) then          { Codi de Barres }
      begin
       if Bases.Query3.eof then
       begin
       Missatge( Ms(128)+Ms(48),Ms(105),Application, mb_ok+mb_iconInformation);
       exit;
       end;
           Bases.ALBTMP.close;
	   Bases.ALBTMP.EmptyTable;
  	   Bases.ALBTMP.Open;
            try
            copias:=strtoInt(edit2.Text);
            except
            copias:=1;
            end;

          while not (Bases.Query3.eof) do
	  begin
             for n:=1 to copias do      { Genera el nombre de copies de cada codi }
             begin
             Bases.ALBTMP.append;
             Bases.ALBTMP.fieldbyname('LIN_ART').asstring:=Bases.Query3.fieldbyname('ART_COD').asstring;
	     Bases.ALBTMP.fieldbyname('LIN_DES').asstring:=Bases.Query3.fieldbyname('ART_DES').asstring;
             Bases.ALBTMP.fieldbyname('LIN_DES2').asstring:=Bases.Query3.fieldbyname('ART_BAR').asstring;
             Bases.ALBTMP.fieldbyname('LIN_PRE').asstring:=Bases.Query3.fieldbyname('pv'+camp).asstring;
             Bases.ALBTMP.Post;
             end;
                Bases.Query3.next;
          end;
              aQRepBar:=TQRepBar.Create(nil);
              aQRepBar.PrinterSettings.PrinterIndex:=ImpLis;
              aQRepBar.Print;                  // Per Impresora
              aQRepBar.free;
          hay_bar:=False;
      Exit;
      end;

        if (checkdato.itemindex=2) then             {Etiquetes}
        begin
        aQRepEti:=TQRepEti.Create(nil);
        aQRepEti.PrinterSettings.PrinterIndex:=ImpLis;
        aQRepEti.QrExpr1.Expression:='pv'+camp;
                if printar then
                begin
                aQRepEti.Print;   //per Impresora
                aQRepEti.free;
                end
                else
                   begin
                   aQRepEti.Preview; //per Pantalla
	 	   aQRepEti.free;
                   application.ProcessMessages;
                   end;
          Exit;
        end;


        if (checkdato.itemindex=3) then        {Llistat Benefici}
        begin
            aQRepArtVen:=TQRepArtBen.Create(nil);
            aQRepArtVen.PrinterSettings.PrinterIndex:=ImpLis;
            aQRepArtVen.QRLabel5.Caption:=nom_act;
            aQRepArtVen.qrlabel1.Caption:=Ms(95)+' '+Ms(183);
            aQRepArtVen.qrlabel12.Caption:=Ms(62)+':';
            aQRepArtVen.qrlabel4.Caption:=Ms(34);
            aQRepArtVen.qrlabel3.Caption:=Ms(502);
            aQRepArtVen.QRDBTEXT3.DataField:='pv'+camp;
            aQRepArtVen.QRDBTEXT1.DataField:='pv'+camp+'s';
                if printar then
                begin
                aQRepArtVen.Print;   //per Impresora
                aQRepArtVen.free;
                end
                else
                   begin
                   aQRepArtVen.Preview; //per Pantalla
	 	   aQRepArtVen.free;
                   application.ProcessMessages;
                   end;
          Exit;
        end;

               // LLISTAT TARIFES I GENERAL
            aQRepArtPag:=TQRepArtPag.Create(nil);
            aQRepArtPag.PrinterSettings.PrinterIndex:=ImpLis;
            aQRepArtPag.QRLabel5.Caption:=nom_act;
            aQRepArtPag.pvd:= Bases.empresa.fieldbyname('em_pvd').asinteger;
            aQRepArtPag.Qrgroup1.ForceNewPage:=true;
 	    aQRepArtPAg.qrExpr1.enabled:=true;

            if Checkpor.itemIndex=3 then {por g.prod}
            begin
 	    aQRepArtPAg.qrExpr1.Expression:='ART_PROD';
            aQRepArtPag.Qrgroup1.Expression:='art_prod';
            end;

                if (Checkpor.itemIndex<2) or (CheckInc.Checked=false) then
    	        begin              { ******* Pagina Entera ********}
	        aQRepArtPag.QRGroup1.enabled:=false;
                aQRepArtPag.Qrgroup1.ForceNewPage:=false;
 	       	aQRepArtPAg.qrExpr1.enabled:=false;
                end;
                
            aQRepArtPAg.qrlabel4.Caption:=Ms(34);
            aQRepArtPAg.qrlabel7.Caption:=Ms(61);

            if panel4.Visible then
            begin
            aQRepArtPAg.qrlabel3.caption:='Blats';
            aQRepArtPAg.qrdbtext3.datafield:='ART_BL';  //tecla F9 CODI BLATS
            end;

            if checkdato.itemindex=1 then
            begin
            aQRepArtPAg.qrExpr3.Expression:='dto'+camp;
            aQRepArtPAg.qrExpr4.Expression:='';
            aQRepArtPAg.qrlabel9.caption:=Ms(49);
            aQRepArtPAg.qrLabel10.Caption:='';
            aQRepArtPAg.qrlabel13.Caption:='';
            aQRepArtPAg.qrlabel12.Caption:='';

           if (Rtarifa.itemindex=0)  then
           begin
           aQRepArtPAg.qrlabel12.Caption:='PVP';
           aQRepArtPAg.lb_dto.Caption:='S.IVA';
           end
           else
           aQRepArtPAg.lb_dto.Caption:='   PVP';

           	aQRepArtPAg.lb_dto.left:=500;
		aQRepArtPAg.Qrlabel12.left:=390;
           	aQRepArtPAg.qrlabel7.Caption:=' ';
        	aQRepArtPAg.qrdbtext4.datafield:='';
        	aQRepArtPAg.qrdb_dto.left:=500;

                if (Rtarifa.itemindex=0)  then
    		aQRepArtPag.qrdbtext5.datafield:='pv'+camp;

                if (Rtarifa.itemindex=1) then
    		aQRepArtPag.qrdb_dto.datafield:='pv'+camp;

                if (Rtarifa.itemindex=0) or (Rtarifa.itemindex=2) then
		aQRepArtPag.qrdb_dto.datafield:='pv'+camp+'s';

		aQRepArtPag.qrdbText6.enabled:=false;

            aQRepArtPAg.qrlabel1.Caption:='Tarifa ' +dbtar.text+' '+Combodia.Text;
            end
	        else
	        begin
           	aQRepArtPAg.qrlabel13.Caption:='IVA';
           	aQRepArtPAg.qrlabel12.Caption:=Ms(62);
        	aQRepArtPag.qrdbtext4.datafield:='tpci';
    		aQRepArtPag.qrdbtext5.datafield:='art_cos';
		aQRepArtPag.qrdb_dto.datafield:='art_prod';
                aQRepArtPAg.qrlabel1.Caption:=Ms(95)+' General';
                end;
	        if printar then
                begin
                aQRepArtPag.Print;   //per Impresora
                aQRepArtPag.free;
                end
  	           else
                   begin
                   aQRepArtPag.Preview;   //per Pantalla
	 	   aQRepArtPag.free;
                   application.ProcessMessages;
                   end;
end;





procedure TFrmListaArt.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
    if (key = #27) then
    close;
end;


procedure TFrmListaArt.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmListaArt.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmListaArt.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TFrmListaArt.btnPantallaClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmListaArt.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

for i:=1 to 8 do
if Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(i)).asstring<>'' then
comboDia.Items.add(Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(i)).asstring+' al '+Dgeneral.ARTCONF.FieldByName('ART_FEC'+inttostr(i)+'f').asstring);

dGeneral.ARTNOMT.first;
DBtar.KeyValue:=dGeneral.ARTNOMT.fieldbyname('G_COD').asstring;

BtnBuscar.Camps.Clear;
BtnBuscar.Datasource:=dGeneral.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+2 '+Ms(34));
BtnBuscar.Field := dgeneral.articulo.Fields[2];

Cbaja.Caption:=Ms(498);
label12.caption:=Ms(94);
Label2.Caption := Ms(64);
Label8.Caption := Ms(65);
Label3.Caption := Ms(286);
label1.Caption:=Ms(615);
label6.Caption:=Ms(316);

    caption:=Ms(95);
    checkInc.caption:=Ms(137)+' '+Ms(154)+Ms(61);
    btnbarras.hint:=Ms(48)+' Alt-B';

    Rtarifa.items.Add('Total');
    Rtarifa.items.Add('Iva Inc.');
    rtarifa.items.Add('No Iva Incl.');
    rtarifa.itemindex:=0;

    checkPor.items.Add(Ms(135));
    checkPor.items.Add(Ms(136));
    checkPor.items.Add(Ms(64));
    checkPor.items.Add(Ms(65));
    checkPor.itemindex:=0;
    checkDato.items.Add('General');
    checkDato.items.Add(Ms(140));
    checkDato.items.Add('Etiqueta Impresora');
    checkDato.items.Add(mS(183));
    checkDato.itemindex:=0;

     Fabrica.caption:=Ms(227)+' '+Ms(94);
     Fabrica.items.Add('De '+Ms(343));
     Fabrica.items.Add('No '+Ms(343));
     Fabrica.items.Add(Ms(228));
     Fabrica.itemindex:=2;

    Taula:=dGeneral.Articulo;

	dGeneral.articulo.first;
     while not(dgeneral.articulo.EOF) do
     begin
       if dgeneral.articulo.fieldbyname('ART_TIP').asboolean=True then
     	FieldsList.Items.Add(dgeneral.articulo.Fieldbyname('art_cod').asstring+' - '+
        dgeneral.articulo.fieldbyname('art_des').asstring);
	        dgeneral.articulo.Next;
     end;
end;



procedure TFrmListaArt.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
Action:=Cafree;
end;


procedure TFrmListaArt.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;


procedure TFrmListaArt.checkdatoClick(Sender: TObject);
begin
if checkdato.itemindex=1 then
Fabrica.setfocus;
end;


procedure TFrmListaArt.BtnTeclaClick(Sender: TObject);
var
I:integer;
begin
IF fieldsList.visible then
begin
   for I:=0 to FieldsList.Items.Count -1 do
     begin
      if FieldsList.Selected [I] then
	FieldsList.Selected [I]:=not FieldsList.Selected [I]
     end;
end;
     FieldsList.Visible:=not(FieldsList.Visible);
end;



procedure TFrmListaArt.BtnBarrasClick(Sender: TObject);
begin
    { Cuando se conozca la normativa se pondrá }

{ FrmBarras:=TFrmBarras.create(self);
   with FrmBarras do
   try			{
   Showmodal;
     case  checkb.itemindex of
       0:  mensa:= uppercase(Ms(328))+':  '+Editdate1.Text;
       1:  mensa:= uppercase(Ms())+':  '+Editdate1.Text;
       2: mensa:='';
     end;
        try
   	canti:=strtoint(Editb1.text);
        except
        canti:=1;
        end;
   finally
   free;
   end;
}

if missatge('Imprimir '+Ms(48)+'?',Ms(105),application,mb_yesno +MB_ICONQUESTION+mb_defbutton2)<>6 then
Exit;

hay_bar:=True;
ExecQuery(True);
end;



procedure TFrmListaArt.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ord(key)=113) then
 Btnbuscar.SearchBtnClick(Self);

 if (ord(key)=120) then    //Tecla F9
 Panel4.visible:=not(panel4.visible);
end;


procedure TFrmListaArt.comboDiaKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
 comboDia.itemindex:=-1;
key:=#0;
end;


end.
