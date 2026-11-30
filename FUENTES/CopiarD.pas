unit CopiarD;

interface

{$WARN UNIT_PLATFORM OFF}

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, StdCtrls, Grids, DBGrids, ExtCtrls, Db, DBTables,Variants,
  DBCtrls, FileCtrl;

type
  TFrmCopiar = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    Panel4: TPanel;
    Label6: TLabel;
    Panel5: TPanel;
    CheckArt: TCheckBox;
    btnSelecciona: TSpeedButton;
    Label1: TLabel;
    Label2: TLabel;
    Checkcli: TCheckBox;
    CheckBan: TCheckBox;
    Checkpro: TCheckBox;
    CheckRepre: TCheckBox;
    CheckRep: TCheckBox;
    Checkveh: TCheckBox;
    CheckPre: TCheckBox;
    Checkcon: TCheckBox;
    CheckSer: TCheckBox;
    DataGserie: TDataSource;
    GSERIE: TTable;
    DBGrid1: TDBGrid;
    Query1: TQuery;
    DataSource1: TDataSource;
    FileAny: TListBox;
    checksub: TCheckBox;
    Label3: TLabel;
    BtnSalir: TSpeedButton;
    Panel1: TPanel;
    CheckSt: TCheckBox;
    Label4: TLabel;
    Edit5: TEdit;
    DBSerie: TDBLookupComboBox;
    Label5: TLabel;
    FileListBox1: TFileListBox;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure btnSeleccionaClick(Sender: TObject);
    procedure DataSource1DataChange(Sender: TObject; Field: TField);
    procedure BtnSalirClick(Sender: TObject);
    procedure Edit5KeyPress(Sender: TObject; var Key: Char);
   private
    { Private declarations }
   public
    { Public declarations }
 end;

var
     FrmCopiar: TFrmCopiar;

implementation

{$R *.DFM}
uses Idiomas,utils, DataBases, DmGeneral;


procedure TFrmCopiar.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmCopiar.FormCreate(Sender: TObject);
begin
if Bases.EMPRESA.fieldbyname('EM_ST').asboolean then
Panel1.Visible:=True;

fileListBox1.directory:=path_treball;

Query1.close;              { Mostra les empreses }
Query1.sql.clear;
Query1.sql.add('select distinct EM_COD,EM_NOM FROM "'+unitat+'\FACWIN\EMPRESA.db" ORDER BY EM_COD');
Query1.open;
       Query1.Locate('EM_COD',emp_act,[]);
Label2.Caption := Query1.fieldbyname('em_cod').asstring+' - '+Query1.fieldbyname('em_nom').asstring+'  '+Ms(216)+' '+any_act;

 CheckArt.caption:=Ms(101)+'/'+Ms(140);
 CheckCli.caption:=Ms(102);
 CheckBan.caption:=Ms(54);
 Checkrepre.caption:=Ms(335);
 Checkpro.caption:=Ms(284);
 Checkveh.caption:=Ms(337);
 CheckSub.caption:=Ms(380)+'/'+Ms(240);
 CheckCon.caption:=Ms(143);
 CheckPre.caption:=Ms(392);

Label3.Caption := mS(100);

Bases.Gserie.First;
DBserie.KeyValue:=Bases.Gserie.fieldbyname('G_COD').asString;
end;


procedure TFrmCopiar.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=caFree;
end;


procedure TFrmCopiar.btnSeleccionaClick(Sender: TObject);
var
nom_db,path,anyR:string;
num_lin,num_alb,L,I:Integer;
begin
            { Busca l'any seleccionat }
    anyR:= any_Act;
      for i:=0 to FileAny.Items.Count-1 do
      begin
       if FileAny.Selected[i] then
       anyR:=trim(FileAny.items[i]);
      end;

if (emp_act=Query1.fields[0].asstring) and (any_act=anyR) then {mateixa empresa i any}
begin
close;
Exit;
end;

if (Checkst.Checked) and (Edit5.Text='') then
begin
missatge(Ms(284)+' '+Ms(156),Ms(105),application,mb_ok+ mb_iconExclamation);
Exit;
end;
      missatge(Ms(133),Ms(105),application,mb_ok+ mb_iconExclamation);

   if missatge('Copiar a '+query1.fields[0].asstring+' - '+Query1.fields[1].asstring+' '+Ms(216)+' '+anyR+' ?',Ms(105),application,mb_yesno + mb_iconQuestion+mb_defbutton2)=6 then
   begin
   path:=unitat+'\facwin\'+Query1.fields[0].asstring+'\'+anyR;
      try
	    for i:=1 to componentCount-1 do
	    begin
   	       if (components[i] is TCheckBox) then
	       begin
        	 if ((components[i] as TCheckBox).checked=True) then
	         begin
                 nom_db:=(components[i] as TCheckBox).hint;
                     case (components[i] as TCheckBox).Tag of
                         1: begin                                { Articles }
                            copyfile(Pchar(Path_treball+'\Gart.db'),Pchar(path+'\Gart.db'),false);
                            copyfile(Pchar(Path_treball+'\Gprod.db'),Pchar(path+'\GProd.db'),false);
                            copyfile(Pchar(Path_treball+'\Tiva.db'),Pchar(path+'\Tiva.db'),false);
                            copyfile(Pchar(Path_treball+'\almacen.db'),Pchar(path+'\almacen.db'),false);
                                   fileListBox1.mask:='ART*.*';
                              for L:=0 to FilelistBox1.Items.Count -1 do
                              copyfile(Pchar(Path_treball+'\'+filelistbox1.Items[L]),Pchar(path+'\'+filelistbox1.Items[L]),false);

                                fileListBox1.mask:='T3*.*';
                              for L:=0 to FilelistBox1.Items.Count -1 do
                              copyfile(Pchar(Path_treball+'\'+filelistbox1.Items[L]),Pchar(path+'\'+filelistbox1.Items[L]),false);

                                fileListBox1.mask:='T11*.*';
                              for L:=0 to FilelistBox1.Items.Count -1 do
                              copyfile(Pchar(Path_treball+'\'+filelistbox1.Items[L]),Pchar(path+'\'+filelistbox1.Items[L]),false);
                            end;


                         2: begin
                            copyfile(Pchar(Path_treball+'\'+nom_db),Pchar(path+'\'+nom_db),false);
                            copyfile(Pchar(Path_treball+'\GFact.db'),Pchar(path+'\gfact.db'),false);
                            copyfile(Pchar(Path_treball+'\Gclien.db'),Pchar(path+'\gclien.db'),false);
                            copyfile(Pchar(Path_treball+'\fpago.db'),Pchar(path+'\fpago.db'),false);
                            copyfile(Pchar(Path_treball+'\repres.db'),Pchar(path+'\repres.db'),false);
                            copyfile(Pchar(Path_treball+'\Gruta.db'),Pchar(path+'\Gruta.db'),false);
                            copyfile(Pchar(Path_treball+'\vehiculo.db'),Pchar(path+'\vehiculo.db'),false);
                            copyfile(Pchar(Path_treball+'\reparte.db'),Pchar(path+'\reparte.db'),false);
                            copyfile(Pchar(Path_treball+'\planalb.db'),Pchar(path+'\planalb.db'),false);
                            copyfile(Pchar(Path_treball+'\cligru.db'),Pchar(path+'\cligru.db'),false);
                            copyfile(Pchar(Path_treball+'\cliplan.db'),Pchar(path+'\cliplan.db'),false);
                            copyfile(Pchar(Path_treball+'\banco.db'),Pchar(path+'\banco.db'),false);
                            copyfile(Pchar(Path_treball+'\GCLIVEN.db'),Pchar(path+'\GCLIVEN.db'),false);
                            copyfile(Pchar(Path_treball+'\CONFREP.db'),Pchar(path+'\CONFREP.db'),false);
                            end;
                         3,5,6,7,10,12: copyfile(Pchar(Path_treball+'\'+nom_db),Pchar(path+'\'+nom_db),false);

                         9: begin
                            copyfile(Pchar(Path_treball+'\SUBCTA.DB'),Pchar(path+'\SUBCTA.DB'),false);
                            copyfile(Pchar(Path_treball+'\SUBDIARI.DB'),Pchar(path+'\SUBDIARI.DB'),false);
                            end;

                         4: begin
                            copyfile(Pchar(Path_treball+'\proveed.db'),Pchar(path+'\proveed.db'),false);
                            copyfile(Pchar(Path_treball+'\fpago.db'),Pchar(path+'\fpago.db'),false);
                            end;
                         11: begin
                            copyfile(Pchar(Path_treball+'\prede.db'),Pchar(path+'\prede.db'),false);
                            copyfile(Pchar(Path_treball+'\predelin.db'),Pchar(path+'\predelin.db'),false);
                             end;

		      end;   //case

                         if (checkPro.Checked) or ((checkCli.Checked)) then
                          begin         {centre cost}
                            copyfile(Pchar(Path_treball+'\Gcentro.db'),Pchar(path+'\Gcentro.db'),false);
                            copyfile(Pchar(Path_treball+'\GPROYE.db'),Pchar(path+'\GPROYE.db'),false);
                            copyfile(Pchar(Path_treball+'\GDEPAR.db'),Pchar(path+'\GDEPAR.db'),false);
                            copyfile(Pchar(Path_treball+'\GSECCIO.db'),Pchar(path+'\GSECCIO.db'),false);
                         end;
                 end;
	       end;
	    end;

             if Checkser.checked then  	{Contador Series a 0}
             begin
             Gserie.DatabaseName:=path;
             Gserie.open;
                	While not Gserie.eof do
                        begin
                           Gserie.Edit;
                        Gserie.fieldbyname('G_ALB').asstring:='0';
                        Gserie.fieldbyname('G_ALBC').asstring:='0';
                        Gserie.fieldbyname('G_FAC').asstring:='0';
                        Gserie.fieldbyname('G_FC').asstring:='0';
                        Gserie.fieldbyname('G_PED').asstring:='0';
                           Gserie.post;
                           Gserie.Next;
                        end;
                 Gserie.Close;
             end;

             if checksub.checked then  	{ Subcta/Subdiari }
             begin
               {Comptabilitat - Tipus Diari  Contador a 0 }
             Gserie.DatabaseName:=path;
             Gserie.TableName:='SUBDIARI.DB';
             Gserie.open;
                	While not Gserie.eof do
                        begin
                           Gserie.Edit;
                        Gserie.fieldbyname('G_NUM').asstring:='0';
                           Gserie.post;
                           Gserie.Next;
                        end;
             Gserie.Close;
             end;

             if checkst.checked then       // crea albarà compra - Stock
             begin
             Gserie.DatabaseName:=path;

             Gserie.TableName:='GSERIE.DB';   //col.loca el nº corresponent a la serie
             Gserie.open;
                Gserie.locate('G_COD',DBSerie.Text,[]);
                num_alb:= Gserie.fieldbyname('G_ALBC').asInteger+1;
              Gserie.Close;

             Gserie.TableName:='ALBMC.DB';
             Gserie.open;
             Gserie.Append;
             Gserie.FieldByName('ALB_NUM').asInteger:= num_Alb;
             Gserie.FieldByName('alb_SERIE').asstring:=dbSerie.Text;
             Gserie.FieldByName('alb_clave').asstring:=dbSerie.Text+inttostr(num_alb);
	     Gserie.FieldByName('alb_cli').AsString := Edit5.Text;
             Gserie.FieldByName('alb_fec').AsString := '01/01/'+anyR;
             Gserie.FieldByName('ALB_REF').AsString := 'REGULARIZACION POR CAMBIO AÑO';
             Gserie.post;
             Gserie.Close;

                num_lin:=1;
             Gserie.TableName:='ALBML.DB';    //Línees albarà
             Gserie.open;
                      dgeneral.ArtSt.First;
               while not Dgeneral.ArtSt.eof do
               begin
               Gserie.Append;
               Gserie.FieldByName('LIN_NUM').asInteger:= num_lin;
               Gserie.FieldByName('LIN_DOC').AsInteger := num_Alb;
               Gserie.FieldByName('LIN_SERIE').AsString := Dbserie.Text;
   	       Gserie.FieldByName('LIN_CLI').AsString := Edit5.Text;
               Gserie.FieldByName('LIN_FEC').AsString := '01/01/'+anyR;
               Gserie.FieldByName('LIN_CLAVE').AsString :=dbSerie.Text+inttostr(num_alb);
       	       Gserie.FieldByName('LIN_IVA').AsString := '0';
               Gserie.FieldByName('LIN_ALM').AsString:=dgeneral.ArtSt.fieldbyname('ART_ALM').AsString;
               Gserie.FieldByName('LIN_ART').AsString:=dgeneral.ArtSt.fieldbyname('ART_COD').AsString;
                     Dgeneral.ARTICULO.locate('ART_COD',dgeneral.ArtSt.fieldbyname('ART_COD').AsString,[]);
               Gserie.FieldByName('LIN_DES').AsString:=dgeneral.ARTICULO.fieldbyname('ART_DES').AsString;
               Gserie.FieldByName('LIN_CAN').AsString:=dgeneral.ArtSt.fieldbyname('ART_ST').AsString;
               Gserie.post;
                      num_lin:=num_lin+1;
               dgeneral.ArtSt.Next;
               end;
                  Gserie.Close;

              Gserie.TableName:='GSERIE.DB';   //col.loca el nº corresponent a la serie
              Gserie.open;
                  Gserie.locate('G_COD',DBSerie.Text,[]);
              Gserie.Edit;
              Gserie.fieldbyname('G_ALBC').asInteger:=num_Alb+1;
              Gserie.post;
              Gserie.Close;

               Missatge(Ms(468)+Ms(165)+' '+Ms(216)+' '+anyR,Ms(105),Application, mb_ok+mb_iconExclamation);
            end;
     except
     Missatge(Ms(230),Ms(105),Application, mb_ok+mb_iconExclamation);
     end;
        Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconExclamation);
   end;
end;



procedure TFrmCopiar.DataSource1DataChange(Sender: TObject; Field: TField);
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


procedure TFrmCopiar.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmCopiar.Edit5KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



end.

