unit EstFabricacio;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Grids,utils, Editdate, DBGrids, buscar1, CheckLst,Variants;

type
  TFrmEstFab = class(TForm)
    Panel2: TPanel;
    Edit2: TEdit;
    Edit3: TEdit;
    Label5: TLabel;
    Label6: TLabel;
    Label3: TLabel;
    Label7: TLabel;
    Label8: TLabel;
    Animate1: TAnimate;
    EditDate1: TEditDate;
    EditDate2: TEditDate;
    Panel3: TPanel;
    BtnSAlir: TSpeedButton;
    BtnPantalla: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnImp: TSpeedButton;
    BtnTecla: TSpeedButton;
    Label13: TLabel;
    FieldsList: TListBox;
    Label9: TLabel;
    Edit5: TEdit;
    Edit6: TEdit;
    ComboProd: TDBLookupComboBox;
    DbRuta: TDBLookupComboBox;
    Label12: TLabel;
    Label19: TLabel;
    Panel1: TPanel;
    BoxSerie: TCheckBox;
    DBSerie: TDBLookupComboBox;
    Label20: TLabel;
    ListGru: TListBox;
    RGpor: TCheckBox;
    EditDate3: TEditDate;
    Label2: TLabel;
    Label14: TLabel;
    EditDate4: TEditDate;
    DBGrid1: TDBGrid;
    Panel4: TPanel;
    EditDate5: TEditDate;
    EditDate6: TEditDate;
    Label1: TLabel;
    Label16: TLabel;
    EditDate7: TEditDate;
    EditDate8: TEditDate;
    Label21: TLabel;
    Label22: TLabel;
    vehi1: TDBLookupComboBox;
    Label11: TLabel;
    Edit4: TEdit;
    Edit1: TEdit;
    Label15: TLabel;
    Label17: TLabel;
    CheckEmp: TCheckBox;
    CheckN2: TCheckBox;
    CheckN1: TCheckBox;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure ComboGrupKeyPress(Sender: TObject; var Key: Char);
    procedure btnPantallaClick(Sender: TObject);
    procedure Edit1Error(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure EditDate1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnTeclaClick(Sender: TObject);
    procedure Edit2Enter(Sender: TObject);
    procedure Edit5Enter(Sender: TObject);
    procedure BoxSerieClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure DBSerieKeyPress(Sender: TObject; var Key: Char);
    procedure CheckEmpClick(Sender: TObject);

  private
    { Private declarations }
    procedure ExecQuery(printar:bool);
    function BuscaGrup:boolean;
  public
    { Public declarations }
 end;

var
     FrmEstFab: TFrmEstFab;

implementation

{$R *.DFM}
uses DataBases, Idiomas, RepEst , DmAlbara, DmGeneral, General,Ucrear;


procedure TFrmEstFab.ExecQuery(printar:bool);
var
codEmp,codAny,art_alb:string;
can_alb,dev_alb:real;
fin,N,I,control:integer;
trobat,grabar:boolean;
aQRepEst: TQRepEst;
begin
         { Empresa a Comparar }
codEmp:=Bases.empresa.fieldbyname('em_cod').asstring;
codAny:=Bases.empresa.fieldbyname('em_any').asstring;
    	{ Fichero Temporal  }
 	   Bases.ALBTMP.close;
	   Bases.ALBTMP.EmptyTable;
  	   Bases.ALBTMP.Open;

   animate1.active:=true;

 fin:=4;
    if CheckEmp.Checked then    {comparar empresa}
    fin:=2;


for n:=1 to fin  do
begin
    Bases.Query1.Close;
    Bases.Query1.sql.clear;

if (n<3) or (n=3) and (CheckN1.Checked) or (n=4) and (CheckN2.Checked) then
begin
    if RGpor.Checked then
    Bases.Query1.sql.add('SELECT lin_artp,lin_des,LIN_GRU1,SUM(LIN_CAN) as lin_can,SUM(LIN_DEV) as lin_dev,lin_car,lin_numc FROM')
    else
    Bases.Query1.sql.add('SELECT lin_artp,lin_des,SUM(LIN_CAN) as lin_can,SUM(LIN_DEV) as lin_dev,lin_car,lin_numc  FROM');

    if not (CheckEmp.Checked) or (n=1) then
    Bases.Query1.sql.add('"'+unitat+'\facwin\'+emp_act+'\'+any_Act+'\ALBLIN.db"')
    else
      if n>1 then                       { Empresa }
      Bases.Query1.sql.add('"'+unitat+'\facwin\'+codEmp+'\'+codAny+'\ALBLIN.db"');

     case n of
       1: begin
          Bases.Query1.sql.add('WHERE ( LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
          Bases.Query1.sql.add('AND ( LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
          end;
       2: begin
          Bases.Query1.sql.add('WHERE ( LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate3.text))+'")');
          Bases.Query1.sql.add('AND ( LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate4.text))+'")');
          end;
       3: begin
            if CheckN1.Checked then
            begin
            Bases.Query1.sql.add('WHERE ( LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate5.text))+'")');
            Bases.Query1.sql.add('AND ( LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate6.text))+'")');
            end;
          end;
       4: begin
            if CheckN2.Checked then
            begin
            Bases.Query1.sql.add('WHERE ( LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate7.text))+'")');
            Bases.Query1.sql.add('AND ( LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate8.text))+'")');
            end;
          end;
     end;

      if (edit1.text<>'') or (edit4.text<>'') then
      begin
      Bases.Query1.sql.add('AND (lin_via>='''+edit1.text+''')');
      Bases.Query1.sql.add('AND (lin_via<='''+edit4.text+''')');
      end;

      if  not (BoxSerie.Checked) and (Dbserie.KeyValue<>null) then
      Bases.Query1.sql.add('AND (LIN_SERIE='''+Dbserie.keyvalue+''')');

      if (edit2.text<>'') or (edit3.text<>'') then
      begin
      Bases.Query1.sql.add('AND (lin_cli>='''+edit2.text+''')');
      Bases.Query1.sql.add('AND (lin_cli<='''+edit3.text+''')');
      end;
      if (edit5.text<>'') and (edit6.text<>'') then
      begin
      Bases.Query1.sql.add('AND (lin_art>='''+edit5.text+''')');
      Bases.Query1.sql.add('AND (lin_art<='''+edit6.text+''')');
      end;
      if (ComboProd.KeyValue<>'0') and (ComboProd.KeyValue<>null) then
	  Bases.Query1.sql.add('AND (LIN_gru1= "' +inttostr(ComboProd.KeyValue) +'")' );

      if (DbRuta.KeyValue<>'0') and (DbRuta.KeyValue<>null) then
	  Bases.Query1.sql.add('AND (LIN_RUT= "' +inttostr(DBRuta.KeyValue) +'")' );

      if (Vehi1.KeyValue<>'') and (Vehi1.KeyValue<>null) then
	  Bases.Query1.sql.add('AND (LIN_VEH= "' +Vehi1.KeyValue+'")' );

    if (edit2.text='') and (edit3.text='') then
    begin
      control:=0;
    for I:=0 to FieldsList.Items.Count-1 do
    begin
        if FieldsList.Selected [I] then
        begin
          if control = 1 then
          Bases.Query1.sql.add(','+copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1))
          else
          begin
            Bases.Query1.sql.add('AND (lin_cli in(' +copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1));
            control:=1;
          end;
        end;
    end;
      if control>0 then
      Bases.Query1.sql.add('))');
    end;
             if RGpor.Checked then              { Produccio per g.prod }
             begin
             Bases.Query1.sql.add('GROUP BY lin_artp,LIN_GRU1,lin_des,lin_car,lin_numc');
       	     Bases.Query1.sql.add('ORDER BY LIN_GRU1,lin_artp');
             end
             else
             begin
             Bases.Query1.sql.add('GROUP BY lin_artp,lin_des,lin_car,lin_numc');
             Bases.Query1.sql.add('ORDER BY lin_artp');
             end;

		 Bases.Query1.Open;
	    while not (Bases.Query1.eof) do
	    begin
	    art_alb:=Bases.Query1.fieldbyname('lin_artp').asstring;
            can_alb:=Bases.Query1.fieldbyname('lin_can').asfloat;
            dev_alb:=Bases.Query1.fieldbyname('lin_dev').asfloat;
            grabar:=True;
                if Bases.Query1.fieldbyname('lin_numc').asString<>'' then
                grabar:=False
                else
    	       	if (art_alb<>'') and (Dgeneral.ARTICULO.locate('art_cod',art_alb,[])) then
                grabar:=BuscaGrup;

               if (grabar) and (Bases.Query1.fieldbyname('lin_car').asstring<>'S') then
               begin
               trobat:=False;
                 if (art_alb<>'') then
                 begin
                   if (RGpor.Checked) and (Bases.Query1.fieldbyname('lin_gru1').asstring<>'') then
                   trobat:=Bases.Albtmp.locate('lin_art'+';'+'lin_gru1',vararrayof([art_alb,Bases.Query1.fieldbyname('lin_gru1').asstring]),[])
                   else
                   trobat:=Bases.Albtmp.locate( 'LIN_ART', art_alb,[]);
                 end;

                 if trobat then
	         Bases.Albtmp.Edit
                 else
                 begin
	         Bases.Albtmp.append;
   	         Bases.Albtmp.FieldByName('lin_art').asstring:=art_alb;

                    if RGPor.Checked then  	 {PER G.PROD.}
	            Bases.Albtmp.FieldByName('lin_gru1').asstring:=Bases.Query1.fieldbyname('lin_gru1').asString;

                    if (art_alb<>'') then
	            Bases.Albtmp.FieldByName('lin_des').asstring:=Dgeneral.ARTICULO.fieldbyname('art_DES').asString
                    else
	            Bases.Albtmp.FieldByName('lin_des').asstring:=Bases.Query1.fieldbyname('LIN_DES').asString;
                 end;
                     case n of
		       1: begin
                          Bases.Albtmp.FieldByName('lin_can').asfloat:=Bases.Albtmp.FieldByName('lin_can').asfloat+can_alb;
                             if CheckEmp.Checked then          {devol.}
                             Bases.Albtmp.FieldByName('lin_dev').asfloat:=Bases.Albtmp.FieldByName('lin_dev').asfloat+dev_alb;
                          end;
		       2: begin
                             if CheckEmp.Checked then          {devol.}
                             begin
                             Bases.Albtmp.FieldByName('lin_dev2').asfloat:=Bases.Albtmp.FieldByName('lin_dev2').asfloat+dev_alb;
                             Bases.Albtmp.FieldByName('lin_can2').asfloat:=Bases.Albtmp.FieldByName('lin_can2').asfloat+can_alb;
                             end
                             else
                             Bases.Albtmp.FieldByName('lin_dev').asfloat:=Bases.Albtmp.FieldByName('lin_dev').asfloat+can_alb;
                          end;
		       3: begin
                             if CheckEmp.Checked then
                             Bases.Albtmp.FieldByName('lin_dev').asfloat:=Bases.Albtmp.FieldByName('lin_dev').asfloat+can_alb
                             else
                             Bases.Albtmp.FieldByName('lin_can2').asfloat:=Bases.Albtmp.FieldByName('lin_can2').asfloat+can_alb;
                          end;
		       4: begin
                          Bases.Albtmp.FieldByName('lin_dev2').asfloat:=Bases.Albtmp.FieldByName('lin_dev2').asfloat+can_alb;
                          end;
                      end;		{case}
	  	    Bases.Albtmp.Post;
               end;
                Bases.Query1.Next;
        end;
  end;  //if checked
end;   //for
   animate1.active:=false;

	 { Prepara el Llistat }
	  Bases.Query1.Close;
	  Bases.Query1.sql.clear;
          Bases.Query1.sql.add('SELECT * FROM "'+Bases.ALBTMP.Tablename+'"');

             if RGpor.Checked then              // Produccio per g.prod
       	     Bases.Query1.sql.add('ORDER BY LIN_GRU1,lin_art')
             else
             Bases.Query1.sql.add('ORDER BY lin_art');
          Bases.Query1.Open;

 	   Bases.ALBTMP.close;
	   Bases.ALBTMP.EmptyTable;
  	   Bases.ALBTMP.Open;

	    while not (Bases.Query1.eof) do
	    begin
              if (Bases.Query1.fieldbyname('LIN_CAN').asfloat<>0) or (Bases.Query1.fieldbyname('LIN_DEV').asfloat<>0)
                  or (Bases.Query1.fieldbyname('LIN_CAN2').asfloat<>0) or (Bases.Query1.fieldbyname('LIN_DEV2').asfloat<>0) then
              begin
                Bases.ALBTMP.append;
                   for i:=0 to  Bases.Query1.FieldCount-1 do
                   Bases.ALBTMP.fieldbyname(Bases.Query1.fields[i].fieldname).asstring:=Bases.Query1.fields[i].asstring;
                Bases.ALBTMP.Post;
              end;
                Bases.Query1.next;
            end;

         aQRepEst:=TQRepEst.Create(nil);
         aQRepEst.PrinterSettings.PrinterIndex:=ImpLis;
         aQRepEst.QRLabel12.Caption:='';
         aQRepEst.QRLabel14.Caption:='';
         aQRepEst.QRLabel9.Caption:=emp_act+' - '+COPY(nom_act,1,22)+' '+any_act+   {Emp 1}
                	'  '+Ms(172)+copy(editdate1.text,1,5)+' '+Ms(24+DayofWeek(strtodate(editDate1.text)))+
     		  	' a '+copy(editDate2.text,1,5)+' '+Ms(24+DayofWeek(strtodate(editDate2.text)));

   	   aQRepEst.QRLabeldes.Caption:=CodEmp+' - '+COPY(Bases.empresa.fieldbyname('em_nom').asstring,1,22)+' '+CodAny+   {Emp 2 a comparar}
                	'  '+Ms(172)+copy(editdate3.text,1,5)+' '+Ms(24+DayofWeek(strtodate(editDate3.text)))+
     		  	' a '+copy(editDate4.text,1,5)+' '+Ms(24+DayofWeek(strtodate(editDate4.text)));

          if not CheckEmp.Checked then
          begin
          if CheckN1.checked then
          aQRepEst.QRLabel12.Caption:=emp_act+' - '+COPY(nom_act,1,22)+' '+any_act+
                	'  '+Ms(172)+copy(editdate5.text,1,5)+' '+Ms(24+DayofWeek(strtodate(editDate5.text)))+
     		  	' a '+copy(editDate6.text,1,5)+' '+Ms(24+DayofWeek(strtodate(editDate6.text)));

          if CheckN2.checked then
          aQRepEst.QRLabel14.Caption:=emp_act+' - '+COPY(nom_act,1,22)+' '+any_act+
                	'  '+Ms(172)+copy(editdate7.text,1,5)+' '+Ms(24+DayofWeek(strtodate(editDate7.text)))+
     		  	' a '+copy(editDate8.text,1,5)+' '+Ms(24+DayofWeek(strtodate(editDate8.text)));
          end;
                 aQRepEst.qrlabel1.caption:=caption;
             	 aQRepEst.ReportTitle:=caption;
    	         aQRepEst.qrlabelOrd.caption:=ComboProd.Text;
                 aQRepEst.qrlabel10.caption:='';
  		 aQRepEst.qrlabelOrd1.caption:='';

                       if (RGPor.Checked)  then   {PER G.PROD.}
                       aQRepEst.QrGroup1.Enabled:=True;

	               if (edit2.text<>'') and (Edit3.text<>'') then    {client}
        	       begin
                	   if Edit2.text=Edit3.Text then
	                   begin
       		           dGeneral.CLIENTES.Locate('cli_cod',edit2.Text,[]);
                	   aQRepEst.qrlabelOrd1.caption:=Edit2.text+' - '+dGeneral.CLIENTES.fieldbyname('CLI_RAZ').asstring;
	                   end
        	           else
	                   aQRepEst.qrlabelOrd1.caption:=Ms(125)+' del '+Edit2.text+' al '+Edit3.Text;
        	       end;

                if DbRuta.Text<>'' then
   	        aQRepEst.qrlabelOrd.caption:=aQRepEst.qrlabelOrd.caption+'  Ruta: '+Dbruta.text;

                if vehi1.Text<>'' then
   	        aQRepEst.qrlabel10.caption:=vehi1.Text;

                if (edit1.text<>'') and (Edit4.text<>'') then
   	        aQRepEst.qrlabel10.caption:= aQRepEst.qrlabel10.caption+'  '+uppercase(Ms(324))+' del '+Edit1.Text+' al '+Edit4.Text;

	         aQRepEst.qrlabel4.caption:=Ms(0);
	    	 aQRepEst.qrlabel6.caption:=Ms(34);
               	 aQRepEst.qrlabel13.caption:=copy(Ms(200),1,5)+'1';
	  	 aQRepEst.qrlabel7.caption:=copy(Ms(200),1,5)+'2';

                 if CheckN1.checked then
                 aQRepEst.qrlabel8.caption:=copy(Ms(200),1,5)+'3'
                 else
                 aQRepEst.qrlabel8.caption:='';

                 if CheckN2.checked then
                 aQRepEst.qrlabel5.caption:=copy(Ms(200),1,5)+'4'
                 else
                 aQRepEst.qrlabel5.caption:='';

		  if CheckEmp.checked then   {per empresa}
                  begin
                  aQRepEst.qrlabel7.caption:=Ms(201);
		  aQRepEst.qrlabel5.caption:=Ms(201);
		  aQRepEst.Qrexpr7.expression:='lin_can-lin_can2';
		  aQRepEst.Qrexpr9.expression:='';
                  aQRepEst.qrlabel13.caption:='   '+any_act;
                  aQRepEst.qrlabel8.caption:='   '+CodAny;
                  end
                  else
                  aQRepEst.Qrlabel11.caption:='';

             BAses.empresa.Locate('em_cod'+';'+'em_any',vararrayof([emp_act,any_act]),[loCaseInsensitive]);

        	          if printar then    //por impresora
	      	          aQRepEst.Print
			  else
			  aQRepEst.preview; //por Pantalla
             aQRepEst.Free;
if not printar then
application.ProcessMessages;
end;



function TFrmEstFab.BuscaGrup:boolean;
var
I:integer;
hay_sel:boolean;
begin
Result:=False;
hay_sel:=False;
    for I:=0 to ListGru.Items.Count-1 do
    begin
          if ListGru.Selected[I] then
          begin
          hay_sel:=True;
	    if Dgeneral.ARTICULO.fieldbyname('art_gru').asString=trim(copy(ListGru.items[I],1,pos('-',ListGru.items[I])-1)) then
	    Result:=True;
	  end;
    end;
    if not hay_sel then
    Result:=True;
end;



procedure TFrmEstFab.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmEstFab.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    if (ord(key)=113) then
    Btnbuscar.SearchBtnClick(Self);
    if (Ord(key) = 40) and  not ((activeControl is TDBLookupComboBox)) then
    perform(wm_nextdlgctl,0, 0);
    if (Ord(key) = 38) and  not ((activeControl is TDBLookupComboBox)) then
    perform(wm_nextdlgctl,1,0);
end;



procedure TFrmEstFab.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;




procedure TFrmEstFab.btnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmEstFab.ComboGrupKeyPress(Sender: TObject; var Key: Char);
begin
// Suprimir con tecla Espacio
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=Null;
 key:=#0;
end;


procedure TFrmEstFab.btnPantallaClick(Sender: TObject);
begin
 ExecQuery(False);
end;


procedure TFrmEstFab.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconHand);
end;


procedure TFrmEstFab.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmEstFab.EditDate1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconHand);
end;


procedure TFrmEstFab.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMalbaran,DMAlbaran);
Dbserie.KeyValue:=Bases.Gserie.fields[0].asstring;
boxSerie.caption:=Ms(141);

	dGeneral.Clientes.first;
	     while not(dgeneral.clientes.EOF) do
	  	 begin
	     FieldsList.Items.Add(dgeneral.clientes.Fieldbyname('cli_cod').asstring+' - '+
	         dgeneral.clientes.fieldbyname('cli_raz').asstring);
		 dGeneral.Clientes.Next;
		 end;
	dGeneral.Gart.first;
	     while not(dgeneral.Gart.EOF) do
	  	 begin
	     ListGru.Items.Add(dgeneral.Gart.Fields[0].asstring+' - '+
	         dgeneral.Gart.fields[1].asstring);
		 dGeneral.Gart.Next;
		 end;
   	Bases.GSerie.first;

caption:=Ms(93);
Edit2Enter(Sender);
          Label15.caption:=Ms(324)+' '+Ms(172);
          label12.caption:=Ms(94)+' '+Ms(172);
          label3.caption:=Ms(197)+' '+Ms(172);
	  label2.caption:=Ms(197)+' '+Ms(172);
	  label21.caption:=Ms(197)+' '+Ms(172);
          label22.caption:=Ms(197)+' '+Ms(172);
	  Label7.Caption := Ms(125)+' '+Ms(172);
          Label9.caption:=MS(65);
          label11.caption:=Ms(337);

   editDate1.text:=DateToStr(date);
   editDate2.text:=DateToStr(date);
   editDate3.text:=DateToStr(date);
   editDate4.text:=DateToStr(date);
   editDate5.text:=DateToStr(date);
   editDate6.text:=DateToStr(date);
   editDate7.text:=DateToStr(date);
   editDate8.text:=DateToStr(date);

   RGPor.caption:=Ms(73)+' '+Ms(65);
end;



procedure TFrmEstFab.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DmAlbaran);
Action:=cafree;
end;



procedure TFrmEstFab.BtnTeclaClick(Sender: TObject);
var
I:integer;
begin
IF fieldsList.visible then
begin
   for I:=0 to FieldsList.Items.Count -1 do
     begin
      if FieldsList.Selected [I] then
        begin
	FieldsList.Selected [I]:=not FieldsList.Selected [I]
        end;
     end;
end;
     FieldsList.Visible:=not(FieldsList.Visible);

IF listGru.visible then
begin
   for I:=0 to ListGru.Items.Count -1 do
     begin
      if ListGru.Selected [I] then
        begin
	ListGru.Selected [I]:=not ListGru.Selected [I]
        end;
     end;
end;
     ListGru.Visible:=not(ListGru.Visible);
end;


procedure TFrmEstFab.Edit2Enter(Sender: TObject);
begin
   BtnBuscar.Datasource:=dGeneral.DataCli;
   BtnBuscar.Camps.Clear;
   BtnBuscar.Camps.Add('+0 '+Ms(125));
   BtnBuscar.Camps.Add('+1 '+Ms(36));
   BtnBuscar.Camps.Add('+2 '+Ms(2));
   BtnBuscar.Field := dGeneral.clientes.Fields[1];
end;


procedure TFrmEstFab.Edit5Enter(Sender: TObject);
begin
    BtnBuscar.Camps.Clear;
    BtnBuscar.Datasource:=dGeneral.DataArt;
    BtnBuscar.Camps.Add('+0 '+Ms(0));
    BtnBuscar.Camps.Add('+2 '+Ms(34));
    BtnBuscar.Field := dgeneral.articulo.Fields[2];
end;

procedure TFrmEstFab.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked;
end;


procedure TFrmEstFab.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['1'..'9', #8]) then
key:=#0;
end;


procedure TFrmEstFab.DBSerieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmEstFab.CheckEmpClick(Sender: TObject);
begin
panel4.visible :=not CheckEmp.Checked;
dbgrid1.Visible:=CheckEmp.Checked;
end;



end.
