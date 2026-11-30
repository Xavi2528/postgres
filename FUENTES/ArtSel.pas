unit ArtSel;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, DBCtrls, DBTables, DB,
  ComCtrls, Keyboard, buscar1, Variants;


type
  TConfSel = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Edit1: TEdit;
    Label3: TLabel;
    dbArt: TDBLookupComboBox;
    Label2: TLabel;
    Edit2: TEdit;
    Label4: TLabel;
    btnBuscar: Tbuscar1;
    QueryCli: TQuery;
    DSCli: TDataSource;
    btnaceptar: TBitBtn;
    btnCancel: TBitBtn;
    Panel4: TPanel;
    BtnImp: TSpeedButton;
    BtnPantalla: TSpeedButton;
    Orden: TRadioGroup;
    Label5: TLabel;
    procedure FormCreate(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormActivate(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure btnBuscarClick(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
    procedure BtnPantallaClick(Sender: TObject);
    procedure dbArtKeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
    procedure ExecQuery(imp:bool);
  public
    { Public declarations }
  end;

var
  ConfSel: TConfSel;

implementation

{$R *.DFM}
uses Idiomas, Utils, DmGeneral, DataBases, General, RepCpant;



procedure TConfSel.FormCreate(Sender: TObject);
begin
Label4.Caption := Ms(94);
Label2.Caption := Ms(64);
orden.Items.add(Ms(0));
orden.Items.add(Ms(2));
orden.itemindex:=0;
end;



procedure TConfSel.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;



procedure TConfSel.FormActivate(Sender: TObject);
begin
Label5.Caption:='';

BtnBuscar.Camps.clear;
BtnBuscar.Datasource:= Dgeneral.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+2 '+Ms(34));
BtnBuscar.Field := Dgeneral.ARTICULO.Fields[2];

Edit1.Text:='';
Edit2.Text:='';
Dbart.KeyValue:=-1;

if panel4.Visible then
caption:='Imprimir'
else
caption:='Seleccionar';
Edit1.setfocus;
end;



procedure TConfSel.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnBuscarClick(Sender);
end;



procedure TConfSel.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
   if (key = #27) then
   close;
end;

  

procedure TConfSel.btnBuscarClick(Sender: TObject);
begin
btnbuscar.SearchBtnClick(Self);
end;


procedure TConfSel.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TConfSel.BtnPantallaClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TConfSel.ExecQuery(imp:bool);
var
encon:boolean;
des1,nump,art_alb,art_alb1,des_alb,donde:String;
aQRepPant:TQRepPant;
begin
 Bases.TpvTemp.close;
 Bases.TpvTemp.EmptyTable;
 Bases.TpvTemp.Open;

Bases.Query3.close;
Bases.Query3.sql.clear;
Bases.Query3.sql.add('SELECT ART_COD,ART_DES FROM ARTICLES');

donde:='WHERE';
if (dbart.text<>'') then
begin
Bases.Query3.sql.add(donde+' (ART_GRU='''+inttostr(DBart.keyvalue)+''')');
donde:='AND';
end;

if (Edit1.Text<>'') and (Edit2.Text<>'') then
begin
Bases.Query3.sql.add(donde+' (ART_COD>='''+Edit1.Text+''')');
Bases.Query3.sql.add('AND (ART_COD<='''+Edit2.Text+''')');
end;

           if orden.ItemIndex=0 then
           Bases.Query3.sql.add('ORDER BY ART_COD')
           else
           Bases.Query3.sql.add('ORDER BY ART_DES');

        Bases.Query3.Open;
    while not Bases.Query3.Eof do
    begin
    art_alb:=Bases.Query3.fieldbyname('ART_COD').asstring;
    Label5.Caption:=art_alb+' - '+Bases.Query3.fieldbyname('ART_DES').asstring;
    Repaint;
            Querycli.close;
            Querycli.sql.clear;
            Querycli.sql.add('SELECT * FROM '+ '"'+unitat+'\FACWIN\'+emp_act+'\'+Dgeneral.TPVCONF.TableName+'"');
            Querycli.sql.add('WHERE (TPV_ART='''+art_alb+''')');
            Querycli.Open;

                  while not Querycli.Eof do
                  begin
                  des_alb:='';
                  art_alb1:='';
                  nump:='';

            des1:= Querycli.fieldbyname('TPV_DES').asstring+' '+Querycli.fieldbyname('TPV_DES1').asstring+' '+Querycli.fieldbyname('TPV_DES2').asstring;

                      if (QueryCli.fieldbyname('TPV_TIP').asstring='A') then
                      begin
                      encon:= DGeneral.TPVCONF.Locate('TPV_PAN',QueryCli.fieldbyname('TPV_CAI').asstring,[]);
                        if encon then
                        begin
                        art_alb1:= DGeneral.TPVCONF.fieldbyname('TPV_ART').asstring;
                        nump:=DGeneral.TPVCONF.fieldbyname('TPV_NUMP').asstring;
                          if DGeneral.TPVCONF.fieldbyname('TPV_DES').asstring='' then
                          des_alb:= DGeneral.TPVCONF.fieldbyname('TPV_DES1').asstring
                          else
                          des_alb:= DGeneral.TPVCONF.fieldbyname('TPV_DES').asstring;
                        end
                        else
                        des_alb:=QueryCli.fieldbyname('TPV_CAI').asstring+' INEXISTENTE';

                           if DGeneral.TPVCONF.fieldbyname('TPV_CAI').asstring<>'' then    //altre submenú
                           begin
                             if (DGeneral.TPVCONF.fieldbyname('TPV_TIP').asstring='A') then
                             begin
                             DGeneral.TPVCONF.Locate('TPV_PAN',DGeneral.TPVCONF.fieldbyname('TPV_CAI').asstring,[]);
                             des_alb:=DGeneral.TPVCONF.fieldbyname('TPV_DES').asstring+' '+DGeneral.TPVCONF.fieldbyname('TPV_DES1').asstring+' - '+des_alb
                             end
                             else
                             begin
                             DGeneral.GVENTA.Locate('G_COD',DGeneral.TPVCONF.fieldbyname('TPV_CAI').asstring,[]);
                             des_alb:=DGeneral.GVENTA.fieldbyname('G_DES').AsString+' - '+des_alb;
                             end;
                           end;
                      end
                      else
                      begin
                      DGeneral.GVENTA.Locate('G_COD',QueryCli.fieldbyname('TPV_CAI').asstring,[]);
                      des_alb:=DGeneral.GVENTA.fieldbyname('G_DES').AsString;
                      end;

                  Bases.TpvTemp.append;
                  Bases.TpvTemp.fieldbyname('TPV_ART').asstring:=art_alb;
                  Bases.TpvTemp.fieldbyname('TPV_DES').asstring:=des_alb;
                  Bases.TpvTemp.fieldbyname('TPV_DOC').asstring:=art_alb1;
                  Bases.TpvTemp.fieldbyname('TPV_NUM').asstring:=NUMP;
                  Bases.TpvTemp.fieldbyname('TPV_NOM').asstring:=des1;
                  Bases.TpvTemp.Post;
                      Querycli.next;
                  end;

    Bases.Query3.next;
    end;
        aQRepPant:=TQRepPant.Create(Self);
        aQRepPant.QRLabel1.caption:=Ms(249)+' Pantalla';
        aQRepPant.QRLabel13.caption:=Ms(34);

            if imp then
            begin
            aQRepPant.Print;
            aQRepPant.free;
            end
            else
            begin
            aQRepPant.Preview;
            aQRepPant.free;
            application.ProcessMessages;
            end;
end;


procedure TConfSel.dbArtKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;


end.
