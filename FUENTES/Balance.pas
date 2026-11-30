unit Balance;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Grids,utils, Editdate, DBGrids, Parser10,Variants;

type
  TFrmBalance = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnImp: TSpeedButton;
    BtnPant: TSpeedButton;
    Panel1: TPanel;
    Label10: TLabel;
    Label2: TLabel;
    Label3: TLabel;
    EditDate1: TEditDate;
    EditDate4: TEditDate;
    UpdateSQL1: TUpdateSQL;
    QueryCli: TQuery;
    DSCli: TDataSource;
    Panel7: TPanel;
    BoxSerie: TCheckBox;
    DBserie: TComboBox;
    Panel4: TPanel;
    Label1: TLabel;
    Label4: TLabel;
    Label5: TLabel;
    EditDate2: TEditDate;
    EditDate3: TEditDate;
    Label6: TLabel;
    Parser1: TParser;
    BtnCentro: TSpeedButton;
    Panel5: TPanel;
    Panel6: TPanel;
    Label11: TLabel;
    Label12: TLabel;
    Label13: TLabel;
    Panel8: TPanel;
    CheckCen: TCheckBox;
    DBProy: TDBLookupComboBox;
    DBDep: TDBLookupComboBox;
    DBSec: TDBLookupComboBox;
    Panel9: TPanel;
    CheckNiv4: TCheckBox;
    CheckNiv5: TCheckBox;
    CheckNiv6: TCheckBox;
    CheckNiv7: TCheckBox;
    CheckNiv8: TCheckBox;
    CheckNiv9: TCheckBox;
    LISTBAL: TTable;
    DataBalList: TDataSource;
    Query1: TQuery;
    DataSource1: TDataSource;
    DBGrid1: TDBGrid;
    FileAny: TListBox;
    Label7: TLabel;
    FieldsList: TListBox;
    BtnTecla: TSpeedButton;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure btnPantClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BoxSerieClick(Sender: TObject);
    procedure Edit2KeyPress(Sender: TObject; var Key: Char);
    procedure BtnCentroClick(Sender: TObject);
    procedure CheckCenClick(Sender: TObject);
    procedure DBProyKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DBProyKeyPress(Sender: TObject; var Key: Char);
    procedure DBserieKeyPress(Sender: TObject; var Key: Char);
    procedure DBserieKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure DataSource1DataChange(Sender: TObject; Field: TField);
    procedure BtnTeclaClick(Sender: TObject);
   private
    { Private declarations }
        N,tipo:integer;
	NomSpeed:TCheckBox;
        anyR:string;
	procedure ExecQueryCli(printar:bool);
        procedure Formula(Buscar,Importe,cta:String);
        procedure Creaquery(n:Integer);
        procedure GrabarSumas(modo:Integer);

   public
    { Public declarations }
 end;

var
     FrmBalance: TFrmBalance;

implementation

{$R *.DFM}
uses Idiomas, DataBases,Ucrear,DmContab, General,RepBal, DmGeneral;


procedure TFrmBalance.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmBalance.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
    if key=116 then  //f5
    begin
    panel7.visible:=not(panel7.visible);
         if Panel7.visible then
         BoxSerie.setfocus;
    end;
end;


procedure TFrmBalance.BtnImpClick(Sender: TObject);
begin
ExecQueryCli(True);
end;


procedure TFrmBalance.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmBalance.ExecQueryCli(printar:bool);
var
aQRepBal: TQRepBal;
tipBal,Cfor,cta:string;
total,total1:real;
I,L:Integer;
hay_niv,hay_ant:boolean;
begin
hay_ant:=False;
Cfor:='2';
            { Busca l'any seleccionat }
    anyR:= any_Act;
      for L:=0 to FileAny.Items.Count-1 do
      begin
       if FileAny.Selected[L] then
       anyR:=trim(FileAny.items[L]);
      end;

  if (any_act<>anyR) or (emp_act<>Query1.fieldbyname('em_cod').asstring) then
  hay_ant:=True;

   Screen.Cursor := crHourGlass;

N:=1;
  While (n<=2) do
  begin
  CreaQuery(n);

          Bases.balance.LOCATE('BAL_LIS',inttostr(tipo),[]);
      while not (Bases.balance.eof) and (Bases.balance.fieldbyname('BAL_LIS').asstring=inttoStr(tipo)) do
      begin
         total:=0;
       If n=1 then
       begin
        Bases.balance.edit;	{ Coloca los totales a 0 }
        Bases.balance.fieldbyname('BAL_IMP1').asFloat:=total;
        Bases.balance.fieldbyname('BAL_IMP2').asFloat:=total;
	Bases.balance.post;
       end;
             if (Bases.balance.fieldbyname('BAL_CTA').asstring<>'')
              and (Bases.balance.fieldbyname('BAL_LIS').asstring=Inttostr(tipo)) then
             begin   {Graba la suma de las cuentas}
	     cta:=Bases.balance.fieldbyname('BAL_CTA').asstring;

                Bases.Query1.locate('lin_cta',cta,[lopartialKey]);
	       while not(Bases.Query1.eof) and (copy(Bases.Query1.fieldbyname('lin_cta').asstring,1,length(cta))=cta) do
               begin
                   if copy(Bases.balance.fieldbyname('BAL_tip').asstring,2,1)='1' then
                   total:=total+(Bases.Query1.fieldbyname('LIN_DEB').asfloat-Bases.Query1.fieldbyname('LIN_HAB').asfloat)
                   else
                   total:=total+(Bases.Query1.fieldbyname('LIN_HAB').asfloat-Bases.Query1.fieldbyname('LIN_DEB').asfloat);
	       Bases.Query1.next;
               end;
                  total:= strtofloat( FloatToStrF(total,ffFixed, 11, totdec));

                   if (total<0) and (tipo=80) then
                   begin
                   tipBal:=Bases.balance.fieldbyname('BAL_TIP').asstring;
                      if tipBal='11' then
                      begin
                        if (Bases.balance.LOCATE('BAL_TIP'+';'+'BAL_CTA',vararrayof(['12',cta]),[])) then
                        total:=0;
                      end
                      else
		      if (Bases.balance.LOCATE('BAL_TIP'+';'+'BAL_CTA',vararrayof(['11',cta]),[])) then
                      total:=0;
		   Bases.balance.LOCATE('BAL_TIP'+';'+'BAL_CTA',vararrayof([tipBal,cta]),[]);
                   end;

                 Bases.balance.edit;
                 Bases.balance.fieldbyname('BAL_IMP'+inttostr(n)).asFloat:=total;
                 Bases.balance.post;
             end;
        Bases.balance.next;
       end;
           { Realiza las sumas por grupo }
	  Bases.balance.LOCATE('BAL_LIS',inttostr(tipo),[]);

      while not (Bases.balance.eof)
            and (Bases.balance.fieldbyname('BAL_LIS').asstring=inttoStr(tipo)) do
      begin
      	  if (pos(',',Bases.balance.fieldbyname('BAL_FOR').asString)=0)
	     and (Bases.balance.fieldbyname('BAL_FOR').asString<>'') then
          begin
            cta:=trim(Bases.balance.fieldbyname('BAL_COD').asString);
            total:=0;
	    Bases.balance.LOCATE('BAL_COD',cta,[loPartialKey]);
	      while (copy(Bases.balance.fieldbyname('BAL_COD').asstring,1,length(cta))=cta)
		  and not(Bases.balance.eof) do
              begin
                total:=total+Bases.balance.fieldbyname('BAL_IMP'+inttostr(n)).asfloat;
              Bases.balance.next;
              end;
  		formula('',FloatToStrF(total,ffFixed, 11, totdec),cta);
           end;
	Bases.balance.next;
      end;
	      { Realiza las formulas }
	  Bases.balance.LOCATE('BAL_LIS',inttostr(tipo),[]);
      while not (Bases.balance.Eof)
           and (Bases.balance.fieldbyname('BAL_LIS').asstring=inttoStr(tipo)) do
      begin
          if (pos(',',Bases.balance.fieldbyname('BAL_FOR').asString)<>0) then
          Formula(Bases.balance.fieldbyname('BAL_FOR').asString,'',Bases.balance.fieldbyname('BAL_COD').asString);
       Bases.balance.next;
      end;
  	 if not hay_ant then
	 n:=2;
  INC(n);
end;	{while}
         { Saca los neg.}
      If tipo=81 then	{perdidas y gan.}
      begin
        for L:=1 to 2 do
        begin
         Bases.Query1.close;
         Bases.Query1.SQL.clear;
         Bases.Query1.SQL.Add('UPDATE '+Bases.BALANCE.TableName+' SET BAL_IMP'+inttostr(L)+'=0');
         Bases.Query1.SQL.Add('WHERE (BAL_MOD='''+CFor+''')');
         Bases.Query1.SQL.Add('AND  BAL_IMP'+inttostr(L)+'<0');
         Bases.Query1.ExecSql;

             { SI D6 (RESULTADOS EJERCICIO DEBE) >0 GANANCIAS H6 PERDIDAD HA DE SER 0 }
		  Bases.balance.LOCATE('BAL_SIT','RED',[]);
                  total:=Bases.balance.FieldByName('BAL_IMP1').asfloat;
                  total1:=Bases.balance.FieldByName('BAL_IMP2').asfloat;
		  Bases.balance.LOCATE('BAL_SIT','REH',[]);   //H6 RESULTADOS EJERCICIO HABER
                  Bases.balance.edit;
                  If total>0 then
                  Bases.balance.fieldbyname('BAL_IMP1').Asfloat:=0;
                  If total1>0 then
                  Bases.balance.fieldbyname('BAL_IMP2').Asfloat:=0;
                  Bases.balance.Post;
        end;
      end
      else
        if tipo=80 then
        begin   { situación 129 }
	  Bases.balance.LOCATE('BAL_SIT','TA',[]);        //TOTAL ACTIVO
          total:=Bases.balance.fieldbyname('BAL_IMP1').asfloat;
          total1:=Bases.balance.fieldbyname('BAL_IMP2').asfloat;
	  Bases.balance.LOCATE('BAL_SIT','TP',[]);      //TOTAL PASIVO
          total:=total-Bases.balance.fieldbyname('BAL_IMP1').asfloat;
          total1:=total1-Bases.balance.fieldbyname('BAL_IMP2').asfloat;
      	        Bases.balance.edit;
	        Bases.balance.fieldbyname('BAL_IMP1').asfloat:=Bases.balance.fieldbyname('BAL_IMP1').asfloat+total;
	        Bases.balance.fieldbyname('BAL_IMP2').asfloat:=Bases.balance.fieldbyname('BAL_IMP2').asfloat+total1;
	        Bases.balance.post;
          // Graba la 129
 	  Bases.balance.LOCATE('BAL_SIT','S129',[]);     //SUMA 129
             while not (Bases.balance.Eof) and (Bases.balance.fieldbyname('BAL_SIT').asstring='S129') do
	     begin
      	        Bases.balance.edit;
	        Bases.balance.fieldbyname('BAL_IMP1').asfloat:=Bases.balance.fieldbyname('BAL_IMP1').asfloat+total;
	        Bases.balance.fieldbyname('BAL_IMP2').asfloat:=Bases.balance.fieldbyname('BAL_IMP2').asfloat+total1;
	        Bases.balance.post;
                   Bases.balance.Next;
             end;
 	  Bases.balance.LOCATE('BAL_SIT','129',[]);     //RELLENA 129
	      while not (Bases.balance.Eof) and (Bases.balance.fieldbyname('BAL_SIT').asstring='129') do
	      begin
	        Bases.balance.edit;
	        Bases.balance.fieldbyname('BAL_IMP1').asfloat:=Bases.balance.fieldbyname('BAL_IMP1').asfloat+total;
	        Bases.balance.fieldbyname('BAL_IMP2').asfloat:=Bases.balance.fieldbyname('BAL_IMP2').asfloat+total1;
	        Bases.balance.post;
                Bases.balance.Next;
	       end;
         end;

            hay_niv:=False;
                 for I:=4 to 9 do
        	 begin
	         NomSpeed :=(FindComponent('CheckNiv'+inttostr(I)) as TCheckBox);
			if NomSpeed.Checked=True then
                        hay_niv:=True;
                 end;

          QueryCli.sql.clear;

          if strtoint(any_act)>2007 then
          QueryCli.sql.add('SELECT * FROM bal2008Abr WHERE (BAL_LIS='''+inttostr(tipo)+''')')
          else
          QueryCli.sql.add('SELECT * FROM balance WHERE (BAL_LIS='''+inttostr(tipo)+''')');

          QueryCli.open;

     while not QueryCli.Eof do
     begin
          if (QueryCli.fieldbyname('bal_imp1').asFloat=0)
	        and (QueryCli.fieldbyname('bal_imp2').asFloat=0)
                and (QueryCli.fieldbyname('bal_niv').asString<>'1')  then
          QueryCli.delete
          else
          begin
            if (hay_niv) and (QueryCli.fieldbyname('bal_cta').asstring<>'') then
            begin
            QueryCli.edit;
            QueryCli.fieldbyname('bal_AC').asstring:='N';
            QueryCli.Post;
            end;
          QueryCli.Next;
          end;
     end;

         if hay_niv then        { Col.loca suma comptes a diferents nivells }
         begin
         deletefile(unitat1+'\LISTBAL.db');
             with LISTBAL do
             begin
             LISTBAL.DatabaseName :=unitat1;
             BatchMove(Querycli,batCopy);
             end;
         LISTBAL.Open;
         GrabarSumas(1);
                   if hay_ant then	{contes any anterior}
		   GrabarSumas(2);
         QueryCli.close;
         QueryCli.sql.clear;
         QueryCli.sql.add('SELECT * FROM LISTBAL ORDER BY BAL_TIP,BAL_COD,BAL_CTA,BAL_LIS');
         QueryCli.open;
         end;
             {contes any anterior, si es <2002 ho traspasa a EUROS}
             if (hay_ant) and (strtoint(anyR)<2002) then
             begin
             QueryCli.first;
             total:=strtofloat('166'+DecimalSeparator+'386');
                   while not QueryCli.Eof do
	           begin
        	    QueryCli.edit;
	            QueryCli.fieldbyname('bal_IMP2').asfloat:= QueryCli.fieldbyname('bal_IMP2').asfloat/total;
               	    QueryCli.fieldbyname('bal_IMP2').asString:=FloatToStrF(QueryCli.fieldbyname('bal_IMP2').asfloat,ffFixed, 11, totdec);
	            QueryCli.Post;
                     QueryCli.next;
                   end;
             QueryCli.first;
             end;

   Screen.Cursor := crDefault;

         	aQRepBal:=TQRepBal.Create(nil);
                aQRepBal.PrinterSettings.PrinterIndex:=ImpLis;
                aQRepBal.ReportTitle:=caption;
		aQRepBal.Qrlabel1.caption:=caption;

          if not Panel5.Visible then
          aQRepBal.Qrlabel2.caption:=''
          else
          begin
     	       if checkCen.Checked then        	  //Por centro
               begin
      	       aQRepBal.Qrlabel2.caption:=Checkcen.Caption;
                    for I:=0 to FieldsList.Items.Count-1 do
                    begin
                      if FieldsList.Selected [I] then
                      aQRepBal.Qrlabel2.caption:= aQRepBal.Qrlabel2.caption+' - '+copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1)
                    end;
               end
  	       else
               aQRepBal.Qrlabel2.caption:=copy(Ms(404),1,3)+'. '+DBProy.Text+
               '   '+copy(Ms(405),1,3)+'. '+DBDep.Text+'   '+copy(Ms(406),1,3)+'. '+DBSec.Text;
          end;
                 aQRepBal.QRLabel5.Caption:=nom_act;
                     if Boxserie.Checked then
	            	aQRepBal.QRLabel5.Caption:=nom_act+ ' - Total'
                     else
			if Dbserie.Text='B' then
	            	aQRepBal.QRLabel5.Caption:=nom_act+ '- B';
                   aQRepBal.qrlabel3.caption:=Ms(172)+editDate1.text+' a '+editDate4.text;
                   aQRepBal.Dataset:=Querycli;
                   aQRepBal.qrlabel6.caption:='';
                   aQRepBal.qrlabel7.caption:='';
                   aQRepBal.qrlabel14.caption:=Ms(34);
                   aQRepBal.qrlabel13.caption:=Ms(116)+' '+any_Act;
                   aQRepBal.qrlabel12.caption:='';
            if hay_ant then
            begin
            aQRepBal.qrlabel7.caption:=Query1.fieldbyname('EM_NOM').asstring;
            aQRepBal.qrlabel6.caption:=Ms(172)+editDate2.text+' a '+editDate3.text;
            aQRepBal.qrlabel12.caption:=Ms(116)+' '+anyR;
            end;
       	          if printar then    //por impresora
                   begin
       		   aQRepBal.Print;
       		   aQRepBal.free;
                   end
	           else
                   begin
                   aQRepBal.Preview; //per Pantalla
	 	   aQRepBal.free;
	           application.ProcessMessages;
                   end;
end;



procedure TFrmBalance.GrabarSumas(modo:Integer);
var
i,n:Integer;
total:real;
NomSpeed :TCheckBox;
tipo,codi,cuenta:string;
begin
 CreaQuery(modo);

 for n:=4 to 9 do
 begin
 	NomSpeed :=(FindComponent('CheckNiv'+inttostr(n)) as TCheckBox);
 if NomSpeed.Checked=True then
 begin
 Bases.Query1.first;

    while not Bases.Query1.eof do
    begin
    cuenta:=copy(Bases.Query1.fieldbyname('LIN_CTA').asstring,1,n);
    total:=0;
    codi:='';              {busca el codigo}
           if LISTBAL.Locate('BAL_CTA',copy(Bases.Query1.fieldbyname('LIN_CTA').asstring,1,4),[]) then
           codi:=LISTBAL.fieldbyname('BAL_COD').asstring
           else
           if LISTBAL.Locate('BAL_CTA',copy(Bases.Query1.fieldbyname('LIN_CTA').asstring,1,3),[]) then
           codi:=LISTBAL.fieldbyname('BAL_COD').asstring;
             tipo:= LISTBAL.fieldbyname('BAL_TIP').asstring;

         if codi='' then
         Bases.Query1.next
         else
         begin
              while not(Bases.Query1.eof) and (copy(Bases.Query1.fieldbyname('lin_cta').asstring,1,n)=cuenta) do
              begin
                   if copy(tipo,2,1)='1' then
                   total:=total+(Bases.Query1.fieldbyname('LIN_DEB').asfloat-Bases.Query1.fieldbyname('LIN_HAB').asfloat)
                   else
                   total:=total+(Bases.Query1.fieldbyname('LIN_HAB').asfloat-Bases.Query1.fieldbyname('LIN_DEB').asfloat);
	      Bases.Query1.next;
              end;
               total:= strtofloat( FloatToStrF(total,ffFixed, 11, totdec));

                    if total<>0.00 then 	{Graba}
                    begin
                    if LISTBAL.Locate('BAL_CTA',cuenta,[]) then
                    LISTBAL.edit	{al comparar con otro año duplicaba }
                    else
                    LISTBAL.append;
             	    LISTBAL.fieldbyname('BAL_COD').asstring:=codi;
		    LISTBAL.fieldbyname('BAL_TIP').asstring:=tipo;
                    LISTBAL.fieldbyname('BAL_LIS').asstring:='90';
                    LISTBAL.fieldbyname('BAL_CTA').asstring:=cuenta;
                    LISTBAL.fieldbyname('BAL_IMP'+inttostr(modo)).asFloat:=total;
                     if n<9 then
                     begin
                         for i:=N to 8 do
			 begin
                         NomSpeed :=(FindComponent('CheckNiv'+inttostr(i+1)) as TCheckBox);
	                       if NomSpeed.Checked=True then
        	               LISTBAL.fieldbyname('BAL_AC').asstring:='N';
                         end;
                     end;

                      if n=9 then
                      begin
		      dgeneral.cuenta.Locate('G_COD',cuenta,[]);
        	      LISTBAL.fieldbyname('BAL_NOM').asstring:=dgeneral.cuenta.fieldbyname('G_DES').asstring;
	              end
        	      else
                      begin
   		       if (Bases.Btitulo.Locate('G_COD',cuenta,[]))
                           and (trim(Bases.btitulo.fieldbyname('g_des').asstring)<>'') then
                       LISTBAL.fieldbyname('BAL_NOM').asstring:=Bases.btitulo.fieldbyname('g_des').asstring
                       else
                       LISTBAL.fieldbyname('BAL_NOM').asstring:='PGC SIN TITULO '+Ms(426);
                      end;
       		    LISTBAL.post;
                    end;
              end;  {codi<>''}
           end;
     end;
end;
end;



procedure TFrmBalance.Creaquery(n:Integer);
var
control,I:integer;
begin
    Bases.Query1.close;
    Bases.Query1.sql.clear;
       if n=1 then
       begin
       Bases.Query1.sql.add('SELECT SUM(LIN_DEB) as lin_deb, SUM(lin_hab) as LIN_hab,LIN_CTA from');
       Bases.Query1.sql.add('"'+unitat+'\facwin\'+emp_act+'\'+any_Act+'\diario.db"');
       Bases.Query1.sql.add('WHERE (LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate1.text))+'")');
       Bases.Query1.sql.add('AND (LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate4.text))+'")');
       end
       else
       Begin            { Empresa a Comparar }
       Bases.Query1.sql.add('SELECT SUM(LIN_DEB) as lin_deb, SUM(lin_hab) as LIN_hab,LIN_CTA from ');
       Bases.Query1.sql.add('"'+unitat+'\facwin\'+Query1.fieldbyname('em_cod').asstring+'\'+anyR+'\diario.db"');
       Bases.Query1.sql.add('WHERE (LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate2.text))+'")');
       Bases.Query1.sql.add('AND (LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(editDate3.text))+'")');
       end;
   	  {sin asiento de cierre/Regul.}
       Bases.Query1.sql.add('AND (LIN_TIP<>10) AND (LIN_TIP<>11)');

       if not (BoxSerie.Checked) then
       Bases.Query1.sql.add('AND (LIN_SER'+'='''+Dbserie.text+''')');

    if Panel5.Visible then   //Por Centro de coste
    begin
      if checkCen.Checked then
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
                            Bases.Query1.sql.add('AND (lin_cen in(' +copy(FieldsList.items[i],1,pos('-',FieldsList.items[i])-1));
                            control:=1;
                          end;
                    end;
               end;
      if control>0 then
      Bases.Query1.sql.add('))');
      end
      else
         begin
         if DBProy.Text<>'' then
         Bases.Query1.sql.add('AND ('+'LIN_PRO'+'='''+inttostr(DBProy.KeyValue)+''')');
         if DBDep.Text<>'' then
         Bases.Query1.sql.add('AND ('+'LIN_DEP'+'='''+inttostr(DBDep.KeyValue)+''')');
         if DBSec.Text<>'' then
         Bases.Query1.sql.add(' AND ('+'LIN_SEC'+'='''+inttostr(DBSec.KeyValue)+''')');
         end;
     end;
         Bases.Query1.sql.add('GROUP BY lin_cta ORDER BY LIN_CTA');
         Bases.Query1.open;
end;



procedure TFrmBalance.Formula(Buscar,Importe,cta:String);
Var
dh,texto,numero,formula:string;
begin
   if importe='' then
   begin
   texto:=buscar;
   dh:=bases.balance.fieldbyname('BAL_TIP').asstring;
      while (pos(',',texto)>0) do
      begin
      numero:=copy(texto,1,pos(',',texto)-1);                  {Busca el Valor }
           if Bases.balance.LOCATE('BAL_COD',numero,[]) then
           begin
	    if (bases.balance.fieldbyname('BAL_IMP'+inttostr(N)).asFloat<0) and (dh='22') and (cta<>'H2') and (cta<>'H6') then
            numero:='(0)'
            else
            numero:='('+Bases.balance.fieldbyname('BAL_IMP'+inttostr(N)).asString+')';

             if pos(',',numero)<>0 then  //Separador decimales la , lo convierte a . sino peta
             numero:= copy(numero,1,pos(',',numero)-1)+'.'+ copy(numero,pos(',',numero)+1,length(numero));

           formula:=formula+numero+copy(texto,pos(',',Texto)+1,1);
           end;
      texto:=copy(texto,pos(',',texto)+2,length(texto));
      end;
           Parser1.expression:=formula;
      try
      importe:=Format('%g', [Parser1.Value]);
		//<0
      except
      importe:='0';
      end;
  end;
      if cta='H6' then
      begin
      Bases.balance.locate('BAL_COD','H5',[]);
       if Bases.balance.fieldbyname('BAL_IMP'+inttostr(N)).asFloat=0 then
       importe:='0';
      end;
     Bases.balance.locate('BAL_COD',cta,[]);
        Bases.balance.edit;
        Bases.balance.fieldbyname('BAL_IMP'+inttostr(N)).asString:=importe;
     Bases.balance.Post;
end;


procedure TFrmBalance.btnPantClick(Sender: TObject);
begin
ExecQueryCli(False);
end;


procedure TFrmBalance.FormCreate(Sender: TObject);
var
i,n:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

AbreData( TDMconta,DMConta);
 Tipo:=frm_general.Produc;
 case tipo of
   80: begin
       caption:=Ms(379)+' '+Ms(378);
       BtnCentro.visible:=False;
       end;
   81: caption:=Ms(379)+' '+Ms(377);
   82: caption:=Ms(379)+' '+Ms(622);
 end;

 Label10.caption:=Ms(197);
 Label1.caption:=Ms(197);
 Label7.Caption:=Ms(116);

    dGeneral.GCENTRO.first;
 while not(dgeneral.GCENTRO.EOF) do
 begin
 FieldsList.Items.Add(dgeneral.GCENTRO.Fields[0].asstring+' - '+dgeneral.GCENTRO.fields[1].asstring);
 dGeneral.GCENTRO.Next;
 end;
                       // Mostra les empreses
    Query1.close;
    Query1.sql.clear;
    Query1.sql.add('select distinct EM_COD,EM_NOM FROM "'+unitat+'\FACWIN\EMPRESA.db" ORDER BY EM_COD');
    Query1.open;
       Query1.Locate('EM_COD',emp_act,[]);

    for n:=4 to 9 do
    begin
    NomSpeed :=(FindComponent('CheckNiv'+inttostr(n)) as TCheckBox);
    NomSpeed.Caption:=Ms(400)+inttostr(n);
    end;

    editDate1.text:=Bases.Empresa.fieldbyname('G_FEI').asstring;
    editDate4.text:=Bases.Empresa.fieldbyname('G_FEF').asstring;

    editDate2.text:='01/01/'+inttostr(strtoint(any_act)-1);
    editDate3.text:='31/12/'+inttostr(strtoint(any_act)-1);

    Label11.Caption:=Ms(404);
    Label12.Caption:=Ms(405);
    Label13.Caption:=Ms(406);
end;


procedure TFrmBalance.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(Dmconta);
LISTBAL.close;
Action:=caFree;
end;


procedure TFrmBalance.BoxSerieClick(Sender: TObject);
begin
dbserie.visible :=not Boxserie.Checked;
end;

procedure TFrmBalance.Edit2KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',#8]) then
key:=#0;
end;


procedure TFrmBalance.BtnCentroClick(Sender: TObject);
begin
Panel5.visible:=not(panel5.visible);
end;


procedure TFrmBalance.CheckCenClick(Sender: TObject);
begin
panel8.visible:=False;
panel6.visible:=False;
if CheckCen.checked then
panel8.visible:=True
else
panel6.visible:=True;
end;


procedure TFrmBalance.DBProyKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
key:=0;
end;

procedure TFrmBalance.DBProyKeyPress(Sender: TObject; var Key: Char);
begin
// Suprimir con tecla Espacio
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=Null;
 key:=#0;
end;



procedure TFrmBalance.DBserieKeyPress(Sender: TObject; var Key: Char);
begin
key:=#0;
end;

procedure TFrmBalance.DBserieKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (Ord(key) <> 40) and (Ord(key) <> 38)  then
key:=0;
end;


procedure TFrmBalance.DataSource1DataChange(Sender: TObject;
  Field: TField);
var
emp1:string;
begin
emp1:=Query1.fieldbyname('EM_COD').asstring;
FileAny.Clear;

    Bases.query1.close;
    Bases.query1.sql.clear;
    Bases.query1.sql.add('select EM_ANY FROM "'+unitat+'\FACWIN\EMPRESA.db"');
    Bases.Query1.sql.add('WHERE (EM_COD'+'='''+Emp1+''') ORDER BY EM_ANY');
    Bases.query1.open;
     while not( bases.query1.EOF) do
     begin
    	FileAny.Items.Add( bases.query1.Fieldbyname('EM_ANY').asstring);
      bases.query1.Next;
    end;
end;


procedure TFrmBalance.BtnTeclaClick(Sender: TObject);
var
I:integer;
begin
     for I:=0 to FieldsList.Items.Count -1 do
     begin
        if FieldsList.Selected [I] then
	FieldsList.Selected [I]:=not FieldsList.Selected [I]
     end;
end;



end.

