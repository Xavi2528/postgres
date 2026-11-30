unit ListCta;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Grids,utils, Editdate, buscar1, EditConta, DBGrids,Variants;

type
  TFrmListCta = class(TForm)
    Panel2: TPanel;
    checkPor: TRadioGroup;
    Animate1: TAnimate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnBuscar: Tbuscar1;
    checkdato: TRadioGroup;
    BtnImp: TSpeedButton;
    BtnPant: TSpeedButton;
    Panel7: TPanel;
    Panel1: TPanel;
    Label10: TLabel;
    Label2: TLabel;
    Label3: TLabel;
    EditDate1: TEditDate;
    EditDate4: TEditDate;
    BoxSerie: TCheckBox;
    UpdateSQL1: TUpdateSQL;
    QueryCli: TQuery;
    DSCli: TDataSource;
    Panel4: TPanel;
    CheckNiv1: TCheckBox;
    CheckNiv2: TCheckBox;
    CheckNiv3: TCheckBox;
    CheckNiv4: TCheckBox;
    CheckNiv5: TCheckBox;
    CheckNiv6: TCheckBox;
    CheckNiv7: TCheckBox;
    CheckNiv8: TCheckBox;
    CheckNiv9: TCheckBox;
    CheckSal: TCheckBox;
    Label1: TLabel;
    DBserie: TComboBox;
    CheckBox1: TCheckBox;
    Panel6: TPanel;
    Label7: TLabel;
    Label5: TLabel;
    Label4: TLabel;
    Edit2: TEditConta;
    Edit3: TEditConta;
    Dbtipo: TCheckBox;
    BtnCentro: TSpeedButton;
    Btnxls: TSpeedButton;
    Label6: TLabel;
    Panel8: TPanel;
    Edit1: TEdit;
    Label8: TLabel;
    Panel5: TPanel;
    Panel9: TPanel;
    BtnTecla: TSpeedButton;
    FieldsList: TListBox;
    btnok: TSpeedButton;
    Label9: TLabel;
    TSALDO: TTable;
    DataTsaldo: TDataSource;
    TDIARIO: TTable;
    DataTDiario: TDataSource;
    BtnPres: TSpeedButton;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure btnPantClick(Sender: TObject);
    procedure Edit1Error(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BoxSerieClick(Sender: TObject);
    procedure Edit3Exit(Sender: TObject);
    procedure DbserieKeyPress(Sender: TObject; var Key: Char);
    procedure checkPorClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure DBserieKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnCentroClick(Sender: TObject);
    procedure CheckCenClick(Sender: TObject);
    procedure DBCentroKeyPress(Sender: TObject; var Key: Char);
    procedure BtnxlsClick(Sender: TObject);
    procedure BtnTeclaClick(Sender: TObject);
    procedure btnokClick(Sender: TObject);
    procedure BtnPresClick(Sender: TObject);

  private
    { Private declarations }
       Taula: TTable;
        tipo:integer;
       camp,camp1, fecIni:string;
       hay_xls:boolean;
	procedure ExecQueryCli(printar:bool);
        procedure CrearQuery(modo:boolean);
        procedure GrabarSumas(modo:boolean);
        procedure GrabaDes(n:Integer;cuenta:String);
        procedure GrabaMes(cuenta:String);
	procedure Qexplotacio(cue1,cue2,camp:String);
  public
    { Public declarations }
 end;

var
     FrmListCta: TFrmListCta;

implementation

{$R *.DFM}
uses Idiomas, DmGeneral, DataBases,Ucrear,DmContab,RepCta,
     Repmayor, General,RepCuenta,RepPresu;

procedure TFrmListCta.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
   close;
end;


procedure TFrmListCta.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    if (ord(key)=113) then
    btnbuscar.SearchBtnClick(Self);

    if (key=116) and (Tipo<>69) then  //f5
    begin
    panel7.visible:=not(panel7.visible);
         if Panel7.visible then
         BoxSerie.setfocus;
    end;
end;


procedure TFrmListCta.BtnImpClick(Sender: TObject);
begin
ExecQueryCli(True);
end;


procedure TFrmListCta.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmListCta.ExecQueryCli(printar:bool);
var
aQRepPresu:TQRepPresu;
aQRepCta:TQRepCta;
aQRepCuenta:TQRepCuenta;
aQRepMayor:TQRepMayor;
NomSpeed :TCheckBox;
ApSerie,cuenta,por:string;
ini,L,n:Integer;
saldo_ant,saldo_ini:real;
troba,hay_niv:boolean;
begin
por:='WHERE';
ini:=1;
	   if (tipo=68) or (tipo=70) or (tipo=72) then   {solo un nivel marcado}
           begin
           hay_niv:=False;
		 for n:=1 to 9 do
        	 begin
	         NomSpeed :=(FindComponent('CheckNiv'+inttostr(n)) as TCheckBox);
			if NomSpeed.Checked=True then
                	 if hay_niv then
			 NomSpeed.Checked :=False
                         else
                         hay_niv:=True;
                 end;
           end;
    animate1.active:=true;
    	{ Fichero Temporal}
  if (Tipo=67) or (Tipo=68) or (Tipo>=70) then  {Balance Sumas y saldos,cuenta}
  begin
    Bases.TrasApun.close;
    Bases.TrasApun.EmptyTable;
    Bases.TrasApun.Open;
  end;
 CrearQuery(True);
	 if QueryCli.eof then // no hay datos
	 begin
         animate1.active:=false;
	 Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconExclamation);
	 Exit;
	 end;

case Tipo of
     72:begin                    //Presupost mensual
         GrabarSumas(False);
              Bases.TrasApun.first;
         while not Bases.TrasApun.eof do
         begin
         ApSerie:=Bases.TrasApun.fieldbyname('LIN_CTA').asstring;
         Label6.caption:=Ms(380)+' '+Apserie;
         Repaint;

         for n:=1 to 9 do         //Suma el presupost al nivell demanat
         begin
         NomSpeed :=(FindComponent('CheckNiv'+inttostr(n)) as TCheckBox);
	 	if NomSpeed.Checked=True then
                begin
                Bases.TRASAPUN.locate('lin_cta',cuenta, []);
                   cuenta:=copy(ApSerie,1,n);
                Bases.Query3.close;
                Bases.Query3.sql.clear;
                Bases.Query3.sql.add('SELECT SUM(LIN_PRE1),SUM(LIN_PRE2),SUM(LIN_PRE3),SUM(LIN_PRE4),SUM(LIN_PRE5),SUM(LIN_PRE6),SUM(LIN_PRE7),SUM(LIN_PRE8),SUM(LIN_PRE9),SUM(LIN_PRE10),SUM(LIN_PRE11),SUM(LIN_PRE12) FROM SALDOS');
                Bases.Query3.sql.add('WHERE SUBSTRING(G_COD FROM 1 FOR '+inttostr(n)+')="'+cuenta+'"');
                    if not (BoxSerie.Checked) then
                    Bases.Query3.sql.add('AND (G_SERIE'+'='''+Dbserie.text+''')');
                Bases.Query3.Open;

                        for L:=1 to 12 do      //GRABA PRESUPOST
                        begin
                        Bases.TrasApun.locate('lin_cta'+';'+'lin_gru',vararrayof([cuenta,L]),[]);
                        Bases.TrasApun.edit;
                        Bases.TrasApun.fieldbyname('LIN_SAL').asstring:=FloattostrF(Bases.Query3.fieldbyname('SUM OF LIN_PRE'+inttostr(L)).Asfloat,fffixed,9,2);

                               por:='LIN_HAB';
                       if (copy(cuenta,1,2)='43') or (copy(cuenta,1,2)='44') or (copy(cuenta,1,2)='57') or (copy(cuenta,1,1)='6')
                           or (copy(cuenta,1,3)='472') or (copy(cuenta,1,1)='2') or (copy(cuenta,1,1)='3')
                           or (copy(cuenta,1,2)='54') or (copy(cuenta,1,2)='58')
                           or (copy(cuenta,1,3)='471') or (copy(cuenta,1,3)='473') then
                       por:='LIN_DEB';

                        Bases.TrasApun.fieldbyname('LIN_TOTR').asstring:=FloattostrF(Bases.TrasApun.fieldbyname(por).asfloat,fffixed,9,2);
                        Bases.TrasApun.fieldbyname('LIN_IVA').asFloat:=Bases.TrasApun.fieldbyname('LIN_totr').asFloat-Bases.TrasApun.fieldbyname('LIN_SAL').asFloat;

                        saldo_ini:= Bases.TrasApun.fieldbyname('LIN_IVA').asFloat;
                          try
                            if saldo_ini<0 then
                            Bases.TrasApun.fieldbyname('LIN_TOTF').asString:=FloattostrF(( (saldo_ini)*100) /(Bases.TrasApun.fieldbyname('LIN_sal').asFloat),fffixed,7,2)
                            else
                            Bases.TrasApun.fieldbyname('LIN_TOTF').asstring:=FloattostrF(( (saldo_ini)*100) /(Bases.TrasApun.fieldbyname('LIN_TOTR').asfloat),fffixed,7,2);
                          except
                          end;
                           Bases.TrasApun.post;
                        end;
                 end;
            end;
                  Bases.TrasApun.locate('LIN_CTA',ApSerie,[]);
                     saldo_ini:= Bases.TrasApun.fieldbyname('LIN_SAL').asFloat; //Acumulat presupost
                     saldo_ant:=Bases.TrasApun.fieldbyname('LIN_TOTR').asFloat;  //Acumulat ACTUAL
              while not (Bases.TrasApun.eof) and (Bases.TrasApun.fieldbyname('LIN_CTA').asstring=ApSerie) do
              begin
                Bases.TrasApun.edit;
                  if Bases.TrasApun.fieldbyname('LIN_TOTR').asFloat<>0 then
                  begin
                  Bases.TrasApun.fieldbyname('LIN_HAB').asString:=FloattostrF(saldo_ant,fffixed,8,2);
                  Bases.TrasApun.fieldbyname('LIN_DEB').asString:=FloattostrF(saldo_ini,fffixed,8,2);
                  end;
                Bases.TrasApun.fieldbyname('LIN_IMP').asString:=FloattostrF((Saldo_Ant-saldo_ini),fffixed,8,2);
                Bases.TrasApun.post;
                Bases.TrasApun.next;
                     if Bases.TrasApun.fieldbyname('LIN_CTA').asstring=ApSerie then
                     begin
                     saldo_ini:=saldo_ini+ Bases.TrasApun.fieldbyname('LIN_SAL').asFloat;
                     saldo_ant:=saldo_ant+ Bases.TrasApun.fieldbyname('LIN_TOTR').asFloat;
                     end;
              end;
         end;
                        animate1.active:=false;
         aQRepPresu:=TQRepPresu.Create(nil);
         aQRepPresu.PrinterSettings.PrinterIndex:=ImpLis;
         aQRepPresu.ReportTitle:=caption;
         aQRepPresu.QRLabel18.Caption:=nom_act;
         aQRepPresu.QRLabel5.Caption:='Del '+editdate1.text +' al '+Editdate4.text;
         aQRepPresu.Qrlabel1.caption:=caption+' '+Ms(116)+' '+any_act;;
                     if Boxserie.Checked then
                     aQRepPresu.QRLabel1.Caption:=aQRepPresu.QRLabel1.Caption+' - TOTAL'
                     else
		     if Dbserie.Text='B' then
	             aQRepPresu.QRLabel1.Caption:=aQRepPresu.QRLabel1.Caption+'- B';
 	           if printar then    //por impresora
 	      	   aQRepPresu.Print
	           else
                   begin
                   aQRepPresu.Preview; //per Pantalla
	           application.ProcessMessages;
                   end;
         aQRepPresu.free;
    end;


    63,67,68,70: begin
       if (tipo<>63) then  {Balance sumas y saldos,cuenta }
       begin
     	       if (tipo=67) then
	       begin
	       GrabarSumas(True);
 		     if (strtodate(EditDate1.text)>strtodate(fecIni)) then
		     CrearQuery(False);	{Acumulados}
	       end;

         if Tipo=70 then
         begin
            while not QueryCli.eof do
            begin
              if copy(QueryCli.fieldbyname('LIN_PAR').asstring,1,2)='57' then
              QueryCli.delete
              else
              Querycli.Next;
            end;
         end;

        GrabarSumas(False);
           { Apunte de apertura }
            apSerie:='A';
            if Boxserie.checked then
            ini:=2
            else
            apSerie:=Dbserie.Text;

         for L:=1 to ini do
         begin
             if L=2 then
              apSerie:='B'; 	{asiento apertura}
              if (Taula.locate('lin_ser'+';'+'lin_tip',vararrayof([ApSerie,'9']),[])) then
              begin
                  cuenta:=Taula.FieldByName('LIN_CLAVE').AsString;
                  Taula.Locate('Lin_clave',cuenta,[]);

	        while (Taula.FieldByName('LIN_CLAVE').AsString =cuenta)
            	       and not (Taula.Eof) do
	         begin
                   if (Edit2.text='') or (Edit3.text='')
                       or (Taula.fieldbyname('LIN_CTA').asstring>=Edit2.Text)
                      and (Taula.fieldbyname('LIN_CTA').asstring<=Edit3.Text) then
                   begin
                     for n:=1 to 9 do
	             begin
		     NomSpeed :=(FindComponent('CheckNiv'+inttostr(n)) as TCheckBox);
		      if NomSpeed.Checked=True then
        	      begin
                      troba:=Bases.TrasApun.Locate('LIN_CTA',copy(Taula.fieldbyname('LIN_CTA').asstring,1,n),[]);
                        if not (troba) and (tipo=68) then
                        begin
                        GrabaMes(copy(Taula.FieldByName('LIN_CTA').AsString,1,n));
                        troba:=Bases.TrasApun.Locate('LIN_CTA'+';'+'LIN_GRU',vararrayof([copy(Taula.fieldbyname('LIN_CTA').asstring,1,n),'0']),[]);
                        end;
        		     if (troba) then
    		     	     Bases.TrasApun.edit
                	     else
                             begin
          		     Bases.TrasApun.append;
               	             Bases.TrasApun.fieldbyname('LIN_CTA').asString:=copy(Taula.FieldByName('LIN_CTA').AsString,1,n);
			       GrabaDes(n,copy(Taula.FieldByName('LIN_CTA').AsString,1,n));
                             end;
                        if tipo<>67 then
                        begin
                   	Bases.TrasApun.fieldbyname('LIN_DEB').asFloat:=Bases.TrasApun.fieldbyname('LIN_DEB').asFloat+Taula.fieldbyname('LIN_DEB').asFloat;
                   	Bases.TrasApun.fieldbyname('LIN_HAB').asFloat:=Bases.TrasApun.fieldbyname('LIN_HAB').asFloat+Taula.fieldbyname('LIN_HAB').asFloat;
                        end
                        else
               	        Bases.TrasApun.fieldbyname('LIN_IVA').asFloat:=Bases.TrasApun.fieldbyname('LIN_IVA').asFloat+(Taula.fieldbyname('LIN_DEB').asFloat-Taula.FieldByName('LIN_HAB').asfloat);
                        Bases.TrasApun.Post;
                      end;
                     end;
                   end;
                       Taula.next;
                end;
           end;
       end;
             {calculo del saldo final}
            if Tipo=67 then
            begin
       		  Bases.TrasApun.first;
                 while not (Bases.TrasApun.eof) do
	         begin
        	  Bases.TrasApun.edit;
               	  Bases.TrasApun.fieldbyname('LIN_SAL').asFloat:=Bases.TrasApun.fieldbyname('LIN_IVA').asFloat+(Bases.TrasApun.fieldbyname('LIN_DEB').asFloat-Bases.TrasApun.FieldByName('LIN_HAB').asfloat);
                  Bases.TrasApun.fieldbyname('LIN_SAL').asString:= FloattostrF( Bases.TrasApun.fieldbyname('LIN_SAL').asFloat,ffFixed, 12, totDec);
               	  Bases.TrasApun.fieldbyname('LIN_IVA').asString:=FloattostrF( Bases.TrasApun.fieldbyname('LIN_IVA').asFloat,ffFixed, 12, totDec);
                  Bases.TrasApun.Post;
		  Bases.TrasApun.next;
                 end;
            end;
       		Bases.Query1.sql.clear;
                Bases.Query1.sql.add('SELECT * FROM "'+Bases.TRASAPUN.Tablename+'"');
	  	if (Tipo<>67) then
        	Bases.Query1.sql.add('ORDER BY LIN_CTA,LIN_GRU')
                else
                  begin	       {Saldos a 0}
		      if not (CheckSal.checked)  then
                      Bases.Query1.sql.add('WHERE LIN_SAL<>0');
        	  Bases.Query1.sql.add('ORDER BY LIN_CTA');
		  end;
 	      	Bases.Query1.open;
    end
    else                     { Libro Mayor }
    begin
          while not QueryCli.eof do
          begin
          cuenta:=QueryCli.fieldbyname('LIN_CTA').asstring;
          label6.caption:=cuenta;
          Repaint;
          Saldo_ini:=0;	    { Saldo Inicial }
	      if (strtodate(EditDate1.Text)>strtodate(fecIni)) then
              begin
                 if BoxSerie.Checked then
        	 Saldo_ini:=CrearSAldo(Taula,'',Cuenta,EditDate1.text,'')
	         else {una serie }
        	 Saldo_ini:=CrearSAldo(Taula,DBserie.Text,Cuenta,EditDate1.text,'');
              end;
                  Saldo_ant:=saldo_ini;
            while not (QueryCli.eof) and (cuenta=QueryCli.fieldbyname('LIN_CTA').asstring) do
	    begin
            QueryCli.edit;                 {graba el nº del tipo diario }
            QueryCli.fieldbyname('lin_cen').asString:= QueryCli.fieldbyname('lin_sal').asString;
                QueryCli.fieldbyname('lin_totf').asfloat:=saldo_ant;
	    QueryCli.fieldbyname('lin_sal').asfloat:=saldo_ini+(QueryCli.fieldbyname('lin_deb').asFloat-QueryCli.fieldbyname('lin_hab').asfloat);
            QueryCli.fieldbyname('lin_sal').asString:=FloattostrF( QueryCli.fieldbyname('lin_sal').asfloat,ffFixed, 12, totDec);
  		saldo_ini:=QueryCli.fieldbyname('lin_sal').asfloat;
 	    QueryCli.post;
	    QueryCli.next;
            end;
        end;
     end;
             QueryCli.first;
         animate1.active:=false;

         if (Tipo=68) or (tipo=70) then      { Balance Cuenta }
         begin
               aQRepCuenta:=TQRepcuenta.Create(nil);
               aQRepCuenta.PrinterSettings.PrinterIndex:=ImpLis;
	       aQRepCuenta.ReportTitle:=caption;
               aQRepCuenta.QRLabel18.Caption:=nom_act+' '+Ms(116)+' '+any_act;
                     if Boxserie.Checked then
	             aQRepCuenta.QRLabel18.Caption:=aQRepCuenta.QRLabel18.Caption+' - Total'
                     else
		     if Dbserie.Text='B' then
	             aQRepCuenta.QRLabel18.Caption:=aQRepCuenta.QRLabel18.Caption+'- B';
               aQRepcuenta.Dataset:=Bases.Query1;
	       aQRepCuenta.Qrlabel1.caption:=caption;
	       aQRepCuenta.QrExpr5.Expression:='';
	       aQRepCuenta.Qrlabel3.caption:='';
		       aQRepCuenta.QrExpr4.Left:=720;
              if tipo=70 then      { Tesorería}
              begin
               aQRepCuenta.QrGroup2.enabled:=False;
               aQRepCuenta.Qrlabel4.caption:=Ms(429);
               aQRepCuenta.Qrlabel11.caption:=uppercase(copy(Ms(43),1,5)+'.');
              end
              else
              begin                {68 balance cuentas}
	       aQRepCuenta.Qrlabel13.caption:='';
               aQRepCuenta.Qrlabel7.caption:=Ms(387);
               aQRepCuenta.Qrlabel9.caption:=Ms(388);
               aQRepCuenta.Qrband3.Enabled:=False;
              end;
	          if printar then    //por impresora
 	      	   aQRepCuenta.Print
	           else
                   begin
                   aQRepCuenta.Preview; //per Pantalla
	           application.ProcessMessages;
                   end;
		   aQRepCuenta.free;
         Exit;
         end;

              if hay_xls then          // silvia
              begin
                Screen.Cursor := crHourGlass;
              ExportarExcel( QueryCli, 'CONTABLE');
                 Screen.Cursor := crDefault;
              Exit;
              end;

      	       aQRepMayor:=TQRepMayor.Create(nil);
               aQRepMayor.PrinterSettings.PrinterIndex:=ImpLis;
	       aQRepMayor.ReportTitle:=caption;
	       aQRepMayor.Qrlabel1.caption:=caption;
               aQRepMayor.Qrlabel4.caption:=Ms(143);
               aQRepMayor.Qrlabel7.caption:=Ms(197);
               aQRepMayor.Qrlabel5.caption:=Ms(401);
            	aQRepMayor.QRLabel18.Caption:=nom_act;
                    if Boxserie.Checked then
	            aQRepMayor.QRLabel18.Caption:=nom_act+ ' - Total'
                    else
		    if Dbserie.Text='B' then
	            aQRepMayor.QRLabel18.Caption:=nom_act+ '- B';

                aQRepMayor.QRlabel9.caption:='';
                aQRepMayor.Qrlabel11.caption:='';
               aQRepMayor.qrlabeldes.caption:=Ms(172)+editDate1.text+' a '+editDate4.text;

                    if Panel5.Visible then
                     begin
                     aQRepMayor.Qrlabel19.enabled:=True;
                     aQRepMayor.Qrlabel19.caption:=MS(417)+' ';
                            for L:=0 to FieldsList.Items.Count-1 do
                            begin
                              if FieldsList.Selected [l] then
                              aQRepMayor.Qrlabel19.caption:= aQRepMayor.Qrlabel19.Caption+' - '+copy(FieldsList.items[L],1,pos('-',FieldsList.items[l])-1)
                            end;
                     end;

                if tipo= 67 then      //Balance S.Saldos
                begin
                aQRepMayor.QRlabel9.caption:=Ms(387);
                aQRepMayor.Qrlabel11.caption:=Ms(388);
                aQRepMayor.Dataset:=Bases.Query1;
                aQRepMayor.QrExpr5.expression:='';
                aQRepMayor.QrGroup2.FooterBand:=aQRepMayor.QrBand4;
                aQRepMayor.QrGroup2.expression:='';
                aQRepMayor.QrGroup2.Enabled:=False;
                aQRepMayor.Qrlabel4.caption:='Saldo A.A.';
                aQRepMayor.QrExpr4.expression:='LIN_IVA';
                aQRepMayor.QrExpr4.alignment:=taRightJustify;
                aQRepMayor.Qrlabel3.caption:='';
                aQRepMayor.Qrlabel7.caption:='';
                aQRepMayor.Qrlabel5.caption:=Ms(380);
                aQRepMayor.QrExpr2.expression:='lin_cta';
                aQRepMayor.QrExpr11.expression:='LIN_IMP';
                aQRepMayor.QrExpr14.expression:='lin_des';
                aQRepMayor.QrExpr3.expression:='LIN_TOTR';
                aQRepMayor.QrBand5.Enabled:=False;
                aQRepMayor.QrBand4.Enabled:=True;
                end
                else		//Libro Mayor
                begin
           	aQRepMayor.QrBand4.Enabled:=False;
                aQRepMayor.lb_debe.caption:=Ms(387);
                aQRepMayor.lb_haber.caption:=Ms(388);
                aQRepMayor.QrExpr11.autosize:=True;
                aQRepMayor.QrExpr3.autosize:=True;
                aQRepMayor.QrExpr18.expression:='';
 	        aQRepMayor.QRlabel8.caption:='';
                aQRepMayor.Dataset:=QueryCli;
                    if CheckBox1.Checked then
        	    aQRepMayor.QrGroup2.ForceNewPage:=True;
                    if (tipo=63) and (dbTipo.Checked) then     {doc. i nº diari}
                    begin
                    aQRepMayor.QrExpr6.expression:='LIN_CEN+'' / ''+LIN_FULL';
                    aQRepMayor.QrLabel3.Caption:='NºDoc';
                    end;
                end;

      	           if printar then    //por impresora
                   begin
 	      	   aQRepMayor.Print;
	      	   aQRepMayor.free;
                   end
	           else
                   begin
                   aQRepMayor.Preview; //per Pantalla
		   aQRepMayor.free;
	           application.ProcessMessages;
                   end;
    end;

    71:begin       	//Informe Explotació
       GrabarSumas(False);   { INGRESOS }
       QExplotacio('600','612','lin_hab');
       QExplotacio('640','649','lin_imp');
       QExplotacio('620','639','lin_totr');
       QExplotacio('650','699','lin_totr');
	 animate1.active:=false;
	       Bases.TrasApun.First;      { CALCULA EL SALDO TOTAL }
        while not Bases.TrasApun.eof do
        begin
	    Bases.TrasApun.edit;
          try
	  Bases.TrasApun.fieldbyname('lin_sal').asfloat:=Bases.TrasApun.fieldbyname('lin_deb').asfloat-Bases.TrasApun.fieldbyname('lin_hab').asfloat-
	       Bases.TrasApun.fieldbyname('lin_imp').asfloat-Bases.TrasApun.fieldbyname('lin_totr').asfloat;
          except
          end;
	      Bases.TrasApun.Post;
	      Bases.TrasApun.Next;
        end;
	    aQRepCuenta:=TQRepcuenta.Create(nil);
            aQRepCuenta.PrinterSettings.PrinterIndex:=ImpLis;
            aQRepCuenta.ReportTitle:=caption;
            aQRepCuenta.Qrlabel18.enabled:=False;
            aQRepCuenta.QRLabel1.Caption:=caption+' '+COPY(nom_act,1,20)+' '+any_act;

                     if Boxserie.Checked then
	             aQRepCuenta.QRLabel1.Caption:=aQRepCuenta.QRLabel1.Caption+' - Total'
                     else
		     if Dbserie.Text='B' then
	             aQRepCuenta.QRLabel1.Caption:=aQRepCuenta.QRLabel1.Caption+'- B';

                     if Panel5.Visible then
                     begin
                     aQRepCuenta.Qrlabel18.enabled:=True;
                     aQRepCuenta.Qrlabel18.caption:=MS(417)+' ';
                            for L:=0 to FieldsList.Items.Count-1 do
                            begin
                              if FieldsList.Selected [l] then
                              aQRepCuenta.Qrlabel18.caption:=aQRepCuenta.Qrlabel18.Caption+' - '+copy(FieldsList.items[L],1,pos('-',FieldsList.items[l])-1)
                            end;
                     end;

          aQRepcuenta.Dataset:=Bases.TrasApun;
	  aQRepCuenta.QrExpr13.Expression:='lin_totr';
          aQRepCuenta.Qrlabel4.caption:=Ms(429);
          aQRepCuenta.Qrlabel11.caption:='COMPRA';
	  aQRepCuenta.QRExpr18.Expression:='LIN_IMP';
          aQRepCuenta.Qrlabel8.caption:='PERSONAL';
	  aQRepCuenta.lb_haber.caption:=uppercase(MS(290));
	  aQRepCuenta.QRExpr4.Expression:='LIN_TOTR';
          aQRepCuenta.Qrlabel5.enabled:=False;
          aQRepCuenta.Qrlabel5.left:=750;

	  aQRepCuenta.QRExpr13.Expression:='sum(LIN_IMP)';
	  aQRepCuenta.QRGroup2.Enabled:=False;
	          if printar then    //por impresora
 	      	   aQRepCuenta.Print
	           else
                   begin
                   aQRepCuenta.Preview; //per Pantalla
	           application.ProcessMessages;
                   end;
	   aQRepCuenta.free;
       end;


    69: begin           	{Listado Subcuentas}
       animate1.active:=false;
               aQRepCta:=TQRepCta.Create(nil);
               aQRepCta.PrinterSettings.PrinterIndex:=ImpLis;
	       aQRepCta.ReportTitle:=caption;
	       aQRepCta.QRLabel5.Caption:=nom_act;
	       aQRepCta.Dataset:=QueryCli;
               aQRepCta.QRExpr5.left:=720;
               aQRepCta.QRExpr4.enabled:=False;
               aQRepCta.QRExpr3.left:=640;
               aQRepCta.QRlabel4.caption:='';
               aQRepCta.QRLabel9.Caption:=Ms(380);
               aQRepCta.QRLabel13.Caption:=Ms(36);
               aQRepCta.QRLabel12.Caption:=Ms(2);
               aQRepCta.Qrlabel1.caption:=Ms(282)+Ms(373);    {Llistat Subcomptes}
                   if printar then    //por impresora
                   begin
 	      	   aQRepCta.Print;
	      	   aQRepCta.free;
                   end
	           else
                   begin
                   aQRepCta.Preview; //per Pantalla
		   aQRepCta.free;
	           application.ProcessMessages;
                   end;
      end;
   end; //case
end;



procedure TFrmListCta.Qexplotacio(cue1,cue2,camp:String);
var
saldo:real;
control,ini:integer;
begin
     QueryCli.sql.clear;
     QueryCli.sql.add('SELECT LIN_GRU,SUM(LIN_DEB) as lin_Deb,SUM(LIN_HAB) as lin_hab FROM '+Taula.Tablename);
     QueryCli.sql.add('WHERE SUBSTRING(LIN_CTA FROM 1 FOR 3)>="'+cue1+'"');
     QueryCli.sql.add('AND (SUBSTRING(LIN_CTA FROM 1 FOR 3)<="'+cue2+'")');
     QueryCli.sql.add('AND (LIN_TIP<>10)');
     if not(BoxSerie.Checked) then
     QueryCli.sql.add('AND ('+camp1+'='''+Dbserie.text+''')');

           if Panel5.Visible then     //     Por Centro de Coste
           begin
                  control:=0;
               for ini:=0 to FieldsList.Items.Count-1 do
               begin
                    if FieldsList.Selected [ini] then
                    begin
                          if control = 1 then
                          Querycli.sql.add(','+copy(FieldsList.items[ini],1,pos('-',FieldsList.items[ini])-1))
                          else
                          begin
                         Querycli.sql.add('AND (lin_cen in(' +copy(FieldsList.items[ini],1,pos('-',FieldsList.items[ini])-1));
                            control:=1;
                          end;
                    end;
               end;
                if control>0 then
                Querycli.sql.add('))');
           end;   {fin panel5}

       QueryCli.sql.add('GROUP by LIN_GRU');
       QueryCli.open;
    while not QueryCli.eof do
    begin
        if (QueryCli.fieldbyname('LIN_DEB').asString<>'')
          or (QueryCli.fieldbyname('LIN_HAB').asString<>'') then
        begin
        saldo:=QueryCli.fieldbyname('LIN_DEB').asfloat-QueryCli.fieldbyname('LIN_HAB').asfloat;

   	 Bases.TrasApun.Locate('LIN_GRU',QueryCli.fieldbyname('LIN_GRU').asstring,[]);
         Bases.TrasApun.edit;
	 Bases.TrasApun.fieldbyname(camp).asfloat:=Bases.TrasApun.fieldbyname(camp).asfloat+saldo;
         Bases.TrasApun.Post;
        end;
     QueryCli.Next;
    end;
end;



procedure TFrmListCta.GrabarSumas(modo:boolean);
var
n:Integer;
tot_deb,tot_hab:real;
NomSpeed :TCheckBox;
cuenta:string;
troba:boolean;
begin
	 for n:=1 to 9 do
         begin
           NomSpeed :=(FindComponent('CheckNiv'+inttostr(n)) as TCheckBox);
		if NomSpeed.Checked=True then
                begin
                QueryCli.First;
		    while not QueryCli.eof do
		    begin
                    if (Tipo>=70) and (tipo<>72) then
                    begin
                     if (QueryCli.fieldbyname('LIN_DEB').asString<>'')
                        or (QueryCli.fieldbyname('LIN_HAB').asString<>'') then
                     begin
                         if tipo=70 then
		         cuenta:='57'
                         else
		         cuenta:='7';
                     end
                     else
		     cuenta:='';
                    end
                    else
		    cuenta:=copy(QueryCli.fieldbyname('LIN_CTA').asstring,1,n);

                    If cuenta<>'' then
                    begin
        	    tot_Deb:=QueryCli.fieldbyname('LIN_DEB').asfloat;
                    tot_hab:=QueryCli.fieldbyname('LIN_HAB').asfloat;
                    troba:=Bases.TrasApun.Locate('LIN_CTA',cuenta,[]);

		   if (tipo=68) or (tipo>=70) then
                   begin        {Balance Cuentas,le pone los meses a la cuenta}
		       if not (troba) then
                       GrabaMes(cuenta);
                    troba:=Bases.TrasApun.Locate('LIN_CTA'+';'+'LIN_GRU',vararrayof([cuenta,QueryCli.fieldbyname('LIN_GRU').asstring]),[]);
		   end;

                   if troba then
        	    Bases.TrasApun.edit
                   else
                    begin
                    Bases.TrasApun.append;
                    Bases.TrasApun.fieldbyname('LIN_CTA').asstring:=cuenta;
               		GrabaDes(n,cuenta);
                    end;
                        if modo then
                        begin
                   	Bases.TrasApun.fieldbyname('LIN_IMP').asFloat:=Bases.TrasApun.fieldbyname('LIN_imp').asFloat+tot_Deb;
                   	Bases.TrasApun.fieldbyname('LIN_TOTR').asFloat:=Bases.TrasApun.fieldbyname('LIN_TOTR').asFloat+tot_hab;
                    	Bases.TrasApun.fieldbyname('LIN_REQ').asFloat:=Bases.TrasApun.fieldbyname('LIN_IMP').asFloat-Bases.TrasApun.fieldbyname('LIN_TOTR').asFloat;
                        end
                        else
                        begin
                           if tipo=71 then
                             Bases.TrasApun.fieldbyname('LIN_DEB').asFloat:=tot_hab-tot_deb
                           else
                              begin
        	              Bases.TrasApun.fieldbyname('LIN_DEB').asFloat:=Bases.TrasApun.fieldbyname('LIN_DEB').asFloat+tot_Deb;
	                      Bases.TrasApun.fieldbyname('LIN_HAB').asFloat:=Bases.TrasApun.fieldbyname('LIN_HAB').asFloat+tot_hab;
                              end;
                        end;
 		    Bases.TrasApun.post;
                    end;
                        QueryCli.Next;
                    end;
                end;
          end;
end;



procedure TFrmListCta.GrabaMes(cuenta:String);
var
M,L:integer;
begin
M:=0;
 if (tipo=71) or (tipo=72) then
 M:=1;
      for L:=M to 12 do
      begin
       Bases.TrasApun.append;
       Bases.TrasApun.fieldbyname('LIN_CTA').asstring:=cuenta;
       Bases.TrasApun.fieldbyname('LIN_GRU').asstring:=inttostr(L);
			GrabaDes(length(cuenta),cuenta);
               if L=0 then
               Bases.TrasApun.fieldbyname('LIN_for').asstring:='SALDO ANT.'
	       else
               Bases.TrasApun.fieldbyname('LIN_for').asstring:=UPPERCASE(Ms(12+L));
       Bases.TrasApun.post;
      end;
end;



procedure TFrmListCta.GrabaDes(n:Integer;cuenta:String);
begin
           Case n of
                3:  begin
		   if Bases.balance.Locate('bal_cta',cuenta,[loPartialKey]) then
                   Bases.TrasApun.fieldbyname('LIN_DES').asstring:=Bases.balance.fieldbyname('bal_nom').asstring
                   else
                   Bases.TrasApun.fieldbyname('LIN_DES').asstring:=' ** '+Ms(156)+' **';
                   end;

                9: begin
	            if dgeneral.cuenta.Locate('G_COD',cuenta,[]) then
                    Bases.TrasApun.fieldbyname('LIN_DES').asstring:=dgeneral.cuenta.fieldbyname('G_DES').asstring
                    else
                    Bases.TrasApun.fieldbyname('LIN_DES').asstring:=' ** '+Ms(156)+' **';
                   end;
            else
                  begin
		  if Bases.Btitulo.Locate('G_COD',cuenta,[]) then
                  Bases.TrasApun.fieldbyname('LIN_DES').asstring:=Bases.btitulo.fieldbyname('g_des').asstring;
                  end;
            end;
end;


procedure TFrmListCta.CrearQuery(modo:boolean);
var
control,ini:integer;
begin
QueryCli.sql.clear;

 case Tipo of
  63,67: begin
         if (Tipo=67) then 	{Sumas y saldos}
         QueryCli.sql.add('SELECT LIN_CTA,SUM(LIN_DEB) as lin_Deb,SUM(LIN_HAB) as lin_hab FROM '+Taula.Tablename)
         else
	 QueryCli.sql.add('SELECT * from '+Taula.Tablename);

        	 if not modo then
	         QueryCli.sql.add('WHERE (LIN_FEC <="'+FormatDateTime('mm/dd/yyyy',strtodate(editDate4.text))+'")')
	         else
	         begin
	         QueryCli.sql.add('WHERE (LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
	         QueryCli.sql.add('AND (LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate4.text))+'")');
	         end;

             if (Tipo=67) then    {Sin apertura, cierre, ni regul. }
             QueryCli.sql.add('AND (LIN_TIP<>9 AND LIN_TIP<>10 AND LIN_TIP<>11)');
       end;

    68,72:begin
       QueryCli.sql.add('SELECT LIN_GRU,LIN_CTA,SUM(LIN_DEB) as lin_Deb,SUM(LIN_HAB) as lin_hab FROM '+Taula.Tablename);
       QueryCli.sql.add('where (LIN_TIP<>10) AND (LIN_TIP<>11) and (LIN_TIP<>9)');
          if (Tipo=72) then  //presupost Mensual
          begin
          QueryCli.sql.add('AND (LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
          QueryCli.sql.add('AND (LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate4.text))+'")');
          end;
    end;

     70:begin //Tesoreria
       QueryCli.sql.add('SELECT LIN_GRU,LIN_PAR,SUM(LIN_DEB) as lin_Deb,SUM(LIN_HAB) as lin_hab FROM '+Taula.Tablename);
       QueryCli.sql.add('WHERE SUBSTRING(LIN_CTA FROM 1 FOR 2)="57"');
       QueryCli.sql.add('AND (LIN_TIP<>10) AND (LIN_TIP<>11) and (LIN_TIP<>9)');
    end;
     71:begin
       QueryCli.sql.add('SELECT LIN_GRU,SUM(LIN_DEB) as lin_Deb,SUM(LIN_HAB) as lin_hab FROM '+Taula.Tablename);
       QueryCli.sql.add('WHERE SUBSTRING(LIN_CTA FROM 1 FOR 1)="7"');
       QueryCli.sql.add('AND (LIN_TIP<>10)');
       end;
    69: QueryCli.sql.add('SELECT G_COD,G_des,g_nom,G_DNI  from '+Taula.Tablename+' WHERE G_COD=g_cod')
   end;
          {Por suBcuenta}
        if (Edit2.text<>'') and (Edit3.text<>'') then
        begin
	     QueryCli.sql.add('AND ('+Camp+'>= '''+edit2.text+''')');
	     QueryCli.sql.add('AND ('+Camp+'<= '''+edit3.text+''')');
        end;
            {Por serie}
 	if (Tipo<>69) and not(BoxSerie.Checked) then
        QueryCli.sql.add('AND ('+camp1+'='''+Dbserie.text+''')');


  case Tipo of

    63,67,71: begin    { Mayor/Balance Sumas y Saldos/Explotació }
           if Panel5.Visible then     //     Por Centro de Coste
           begin
               control:=0;
               for ini:=0 to FieldsList.Items.Count-1 do
               begin
                    if FieldsList.Selected [ini] then
                    begin
                          if control = 1 then
                          Querycli.sql.add(','+copy(FieldsList.items[ini],1,pos('-',FieldsList.items[ini])-1))
                          else
                          begin
                         Querycli.sql.add('AND (lin_cen in(' +copy(FieldsList.items[ini],1,pos('-',FieldsList.items[ini])-1));
                            control:=1;
                          end;
                    end;
               end;
                 if control>0 then
                Querycli.sql.add('))');
           end;   {fin panel5}

            if (Tipo=63) then     //Mayor
            begin
   	    QueryCli.SQL.Add('ORDER BY ');
 	        case CheckDato.itemindex of
	      	0: QueryCli.SQL.Add('LIN_CTA,LIN_FEC,LIN_DOC');
  	        1: QueryCli.SQL.Add('LIN_CTA,LIN_DOC');
                end;
            end
            else
            if (Tipo=67) then
            QueryCli.sql.add('GROUP BY lin_CTA')
            else
            QueryCli.sql.add('GROUP BY LIN_GRU ORDER BY LIN_GRU');
        end;

    68,72: QueryCli.sql.add('GROUP BY LIN_GRU,lin_CTA ORDER BY lin_cta,LIN_GRU');
    70: QueryCli.sql.add('GROUP BY LIN_GRU,LIN_PAR ORDER BY LIN_GRU');
    69: begin
    	    case CheckDato.itemindex of
		0: QueryCli.SQL.Add('Order by g_COD');
	        1: QueryCli.SQL.Add('Order by g_DES');
	        2: QueryCli.SQL.Add('Order by G_NOM');
	    end;
        end;
  end;
      Querycli.open;
end;



procedure TFrmListCta.btnPantClick(Sender: TObject);
begin
ExecQueryCli(False);
end;


procedure TFrmListCta.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ mb_iconexclamation);
end;


procedure TFrmListCta.FormCreate(Sender: TObject);
var
i,n:Integer;
NomSpeed:TCheckBox;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMconta,DMConta);

Tipo:=frm_general.Produc;
Taula:= dmconta.diario;

     dGeneral.GCENTRO.first;
 while not(dgeneral.GCENTRO.EOF) do
 begin
 FieldsList.Items.Add(dgeneral.GCENTRO.Fields[0].asstring+' - '+dgeneral.GCENTRO.fields[1].asstring);
 dGeneral.GCENTRO.Next;
 end;

Label10.caption:=Ms(197);
checkDato.caption:=Ms(138);

  Bases.empresa.locate('EM_COD'+';'+'EM_ANY',vararrayof([emp_act,any_act]),[]);
  editDate1.text:=Bases.Empresa.fieldbyname('G_FEI').asstring;
  	  fecIni:=editDate1.text;
  editDate4.text:=Bases.Empresa.fieldbyname('G_FEF').asstring;

    camp:='LIN_CTA';
    camp1:='LIN_SER';

label8.caption:=Ms(437);

case tipo of
 69:begin                  //Listado Subcuentas
    Panel1.visible:=False;
   checkdato.items.Add(Ms(0));
    checkdato.items.Add(Ms(36));
    checkdato.items.Add(Ms(2));
    panel6.top:=70;
   caption:=Ms(282)+Ms(373);
    HelpContext:=906;
	    camp:='G_COD';
	    camp1:='G_SERIE';
	Taula:=  dgeneral.cuenta;
    end;
 63:begin                             //Libro Mayor
    checkdato.items.Add(Ms(154)+Ms(197));
    checkdato.items.Add(Ms(154)+Ms(401));
    checkbox1.caption:=Ms(137)+' '+Ms(380);
    HelpContext:=907;
    caption:=Ms(167);
    dbtipo.visible:=True;
    Btnxls.Visible:=True;
    BtnCentro.visible:=True;
    end;

  67:begin                       //Balance Sumas Saldos
     caption:=Ms(379)+' '+Ms(394);
     checkbox1.caption:=Ms(244);
     panel4.visible:=True;
       BtnCentro.visible:=True;
     checkSal.visible:=True;
     checkSal.caption:=Ms(439);
     checkBox1.visible:=False;
      Btnxls.Visible:=True;
     end;

  68:begin                   	//Balance cuenta
     caption:=Ms(379)+' '+Ms(375);
     panel1.visible:=False;
     panel4.visible:=True;
     panel6.top:=70;
     end;

  70,71:begin          //Tesoreria/Explotació
     caption:=Ms(428);
     panel1.visible:=False;
     panel4.visible:=False;
     panel6.visible:=False;
     checkdato.visible:=False;
    HelpContext:=913;
            if tipo=71 then    //Explotació
            begin
            caption:=Ms(430);
            BtnCentro.visible:=True;
            end
            else
            begin
	    CheckNiv2.Checked:=True;
	    edit2.text:='570000000';
	    Edit3.text:='579999999'
            end;
     end;

  72:begin                //presupost mensual
     caption:=Ms(382);
     panel4.visible:=True;
     checkBox1.visible:=False;
     checkNiv1.visible:=False;
     BtnPres.Visible:=True;
     BtnPres.hint:=Ms(437);
     end;
end;

label1.caption:=Ms(400);
    for n:=1 to 9 do
    begin
    NomSpeed :=(FindComponent('CheckNiv'+inttostr(n)) as TCheckBox);
    NomSpeed.Caption:=Ms(400)+inttostr(n);
    end;
	BtnBuscar.Datasource:= DGeneral.DataCuenta;
	BtnBuscar.Camps.Add('+0 '+Ms(380));
   	BtnBuscar.Camps.Add('+1 '+Ms(36));
   	BtnBuscar.Camps.Add('+2 '+Ms(2));
        BtnBuscar.Field :=DGeneral.Cuenta.Fields[1];

    Label4.Caption := Ms(380);
    checkPor.items.Add(Ms(381));
    checkPor.items.Add('Saldos');
    checkPor.itemindex:=0;
    checkDato.ItemIndex:=0;
end;



procedure TFrmListCta.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(Dmconta);
Action:=caFree;
end;


procedure TFrmListCta.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked;
end;

procedure TFrmListCta.Edit3Exit(Sender: TObject);
begin
If Edit3.text='' then
Edit3.text:=Edit2.text;
end;


procedure TFrmListCta.DbserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;


procedure TFrmListCta.checkPorClick(Sender: TObject);
begin
 If checkPor.itemindex=0 then
 panel7.visible:=False;
end;

procedure TFrmListCta.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',#8]) then
key:=#0;
end;


procedure TFrmListCta.DBserieKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (Ord(key) <> 40) and (Ord(key) <> 38)  then
key:=0;
end;

procedure TFrmListCta.BtnCentroClick(Sender: TObject);
begin
Panel5.visible:=not(panel5.visible);
end;



procedure TFrmListCta.CheckCenClick(Sender: TObject);
begin
Panel5.visible:=not(panel5.visible);
end;




procedure TFrmListCta.DBCentroKeyPress(Sender: TObject; var Key: Char);
begin
// Suprimir con tecla Espacio
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=Null;
 key:=#0;
end;

procedure TFrmListCta.BtnxlsClick(Sender: TObject);
begin
hay_xls:=True;
 ExecQueryCli(True);
hay_xls:=False;
end;



procedure TFrmListCta.BtnTeclaClick(Sender: TObject);
var
I:integer;
begin
     for I:=0 to FieldsList.Items.Count-1 do
     begin
        if FieldsList.Selected [I] then
	FieldsList.Selected [I]:=not FieldsList.Selected [I];
     end;
end;



procedure TFrmListCta.btnokClick(Sender: TObject);
var
camp,pres_cta,direc:String;
nL:integer;
calcul:real;
trobat:boolean;
begin
   if Missatge(Ms(437)+'?',Ms(105), Application,mb_yesno +mb_iconquestion+ mb_DefButton2)=6 then
   begin
   direc:=unitat+'\facwin\'+emp_act+'\'+inttostr(strtoint(any_act)-1);
   Tsaldo.Tablename:=direc+'\saldos.db';
   TDiario.Tablename:=direc+'\diario.db';
	    try
            Tsaldo.open;
            TDiario.open;
            except
            Missatge(Ms(231)+' '+direc,Ms(105), Application, mb_ok+mb_iconexclamation);
            Exit;
            end;

       Tsaldo.First;
   while not (Tsaldo.Eof) do
   begin
   trobat:=True;
   pres_cta:=Tsaldo.fieldbyname('G_COD').asstring;

    if not (BoxSerie.Checked) then
       if Tsaldo.fieldbyname('G_SERIE').asstring<>Dbserie.Text then
       trobat:=False;

      if (edit2.Text<>'') and (edit3.Text<>'') and (trobat )then
      begin
      trobat:=False;
         if (pres_cta>=Edit2.Text) and (pres_cta<=Edit3.Text) then
         trobat:=True;
      end;

      if trobat then
      begin
      camp:='LIN_HAB';
      Label6.Caption:=Ms(380)+' '+Pres_cta;
      Repaint;

       if (copy(pres_cta,1,2)='43') or (copy(pres_cta,1,2)='57') or (copy(pres_cta,1,1)='6') or (copy(pres_cta,1,3)='472')
        or (copy(pres_cta,1,1)='2') or (copy(pres_cta,1,1)='3') or (copy(pres_cta,1,2)='54') or (copy(pres_cta,1,2)='58')
        or (copy(pres_cta,1,3)='471') or (copy(pres_cta,1,3)='473') then
       camp:='LIN_DEB';

          if Dgeneral.cuenta.locate('G_COD',pres_cta, []) then
	  begin
            if Dmconta.saldos.locate('G_Clave',Tsaldo.fieldbyname('G_CLAVE').asstring,[]) then
    	    Dmconta.saldos.edit
            else
            begin
	    DMconta.saldos.append;
            Dmconta.Saldos.fieldbyname('G_SERIE').asstring:=Tsaldo.fieldbyname('G_serie').asstring;
	    Dmconta.Saldos.fieldbyname('G_CLAVE').asstring:=Tsaldo.fieldbyname('G_CLAVE').asstring;
            Dmconta.Saldos.fieldbyname('G_COD').asstring:=pres_cta;
            end;

              for nL:=1 to 12 do
  	      begin
              calcul:= Tsaldo.fieldbyname(camp+inttostr(nL)).asfloat;

                 if (copy(pres_cta,1,1)='7') or (copy(pres_cta,1,1)='6') then   //Sin Regul.
                 begin
                   if (NL=12) and (Tdiario.locate('lin_ser'+';'+'lin_tip'+';'+'lin_cta',vararrayof([Tsaldo.fieldbyname('G_SERIE').asstring,'10',pres_cta]),[])) then
		   calcul:=calcul-Tdiario.fieldbyname('LIN_HAB').asfloat
                 end
                 else
                 begin   { sin Asien. Apertura }
                    if (NL=1) and (Tdiario.locate('lin_ser'+';'+'lin_tip'+';'+'lin_cta',vararrayof([Tsaldo.fieldbyname('G_SERIE').asstring,'9',pres_cta]),[])) then
	            calcul:=calcul-Tdiario.fieldbyname(camp).asfloat;
			 { Sin Apunte de CIERRE}
		    if (nl=12) and (dmconta.diario.locate('lin_ser'+';'+'lin_tip'+';'+'lin_cta',vararrayof([Tsaldo.fieldbyname('G_SERIE').asstring,'11',pres_cta]),[])) then
	            calcul:=calcul-Tdiario.fieldbyname(camp).asfloat;
                 end;
                       if (edit1.text<>'') and (edit1.text<>'0') then
                       try
                       calcul:=calcul+(calcul*(strtofloat(edit1.text)/100));
                       except
                       end;
              Dmconta.saldos.fieldbyname('LIN_PRE'+inttostr(nL)).asfloat:=calcul;
              end;  //for nl
            Dmconta.saldos.Post;
           end;
         end;
       Tsaldo.next;
    end;
            Tsaldo.close;
            TDiario.close;
   Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconexclamation);
   end;
end;


procedure TFrmListCta.BtnPresClick(Sender: TObject);
begin
panel8.Visible:=not(panel8.Visible);
if panel8.Visible then
edit1.SetFocus;
end;



end.

