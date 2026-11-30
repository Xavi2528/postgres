unit BorraTar;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils, buscar1, Dbnum,Variants;

type
  TFrmBorraTar = class(TForm)
    Panel1: TPanel;
    BtnSAlir: TSpeedButton;
    btnOk: TSpeedButton;
    Dbtar1: TDBLookupComboBox;
    Label2: TLabel;
    Label1: TLabel;
    CheckTar: TRadioGroup;

    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnPReusClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnSAlirClick(Sender: TObject);
  private
    { Private declarations }
    Taula: TTable;
   public
    { Public declarations }
 end;

var
   FrmBorraTar: TFrmBorraTar;

implementation

{$R *.DFM}
uses DataBases, Idiomas, DmGeneral;



procedure TFrmBorraTar.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;



procedure TFrmBorraTar.BtnPReusClick(Sender: TObject);
var
art_Alb:string;
trobat:boolean;
begin
Missatge(label1.caption,Ms(105),Application, mb_ok+mb_iconstop);

 if (CheckTar.itemindex=1) then
   if (dgeneral.TARCEN.locate('G_COD',DbTar1.KeyValue, [])) or
     (dgeneral.CLIENTES.locate('cli_tar',DbTar1.KeyValue, [])) or
     (dgeneral.CLIENTES.locate('cli_esp',DbTar1.KeyValue, [])) then
   begin
   Missatge(Ms(113)+' '+Ms(102)+' o '+mS(518)+' !',Ms(105), Application, mb_ok+mb_iconHand);
   Exit;
   end;

    if missatge('Borrar Tarifa '+DBTAR1.Text+' ?',Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
    begin
       Bases.QueryCli.Close;         //Busca tarifa inicial
       Bases.queryCli.sql.clear;
       Bases.QueryCli.sql.add('SELECT * from ARTPREU');
       Bases.QueryCli.sql.add('WHERE (ART_TAR='''+inttostr(dbtar1.keyvalue)+''')');
       Bases.QueryCli.sql.add('ORDER BY art_cod');
       Bases.QueryCli.OPEN;

       	 while not (Bases.QueryCli.EOF) do
   	 begin
         trobat:=True;
         art_alb:=Bases.QueryCli.fieldbyname('ART_COD').asstring;

             if Taula.Locate('ART_COD'+';'+'ART_TAR',vararrayof([art_alb,inttostr(DbTar1.KeyValue)]),[]) then
             begin
                  if (CheckTar.itemindex=0) then
                  try
                   if (Taula.fieldbyname('PV1').asfloat<>0) or (Taula.fieldbyname('PV1s').asfloat<>0)
                       or (Taula.fieldbyname('PV2').asfloat<>0) or (Taula.fieldbyname('PV2s').asfloat<>0)
                       or (Taula.fieldbyname('PV3').asfloat<>0) or (Taula.fieldbyname('PV3s').asfloat<>0)
                       or (Taula.fieldbyname('PV4').asfloat<>0) or (Taula.fieldbyname('PV4s').asfloat<>0)
                       or (Taula.fieldbyname('PV5').asfloat<>0) or (Taula.fieldbyname('PV5s').asfloat<>0)
                       or (Taula.fieldbyname('PV6').asfloat<>0) or (Taula.fieldbyname('PV6s').asfloat<>0)
                       or (Taula.fieldbyname('PV7').asfloat<>0) or (Taula.fieldbyname('PV7s').asfloat<>0) 
                       or (Taula.fieldbyname('PV8').asfloat<>0) or (Taula.fieldbyname('PV8s').asfloat<>0) then
                   trobat:=False;
                  except
                  end;

             if trobat then
             Taula.delete;
             end;
         Bases.QueryCli.next;
         end;

         if CheckTar.itemindex=1 then
          if dgeneral.ARTNOMT.locate('G_COD',DbTar1.KeyValue, []) then
          dgeneral.ARTNOMT.delete;

     missatge(Ms(115),Ms(105),application,mb_ok+mb_iconinformation);
     close;
    end;
end;



procedure TFrmBorraTar.FormCreate(Sender: TObject);
begin
   CheckTar.Items.Add(Ms(202)+' a 0');
   CheckTar.Items.Add(Ms(228));
   CheckTar.ItemIndex:=0;
   CheckTar.caption:=' '+Ms(177)+' ';

label1.Caption:=Ms(100);
dGeneral.ARTNOMT.first;
DBtar1.KeyValue:=dGeneral.ARTNOMT.fieldbyname('G_COD').asstring;
    Taula:=dGeneral.ARTPREU;
end;


procedure TFrmBorraTar.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=cafree;
end;


procedure TFrmBorraTar.BtnSAlirClick(Sender: TObject);
begin
close;
end;

end.
