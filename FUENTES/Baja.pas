unit Baja;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls, Grids,utils, Editdate, buscar1, DBGrids,Variants;

type
  TFrmBaja = class(TForm)
    Panel2: TPanel;
    checkdato: TRadioGroup;
    Panel3: TPanel;
    Salir: TSpeedButton;
    Panel4: TPanel;
    Label2: TLabel;
    Label8: TLabel;
    Label3: TLabel;
    Edit4: TEditDate;
    Edit1: TEditDate;
    btnOk: TSpeedButton;
    Animate1: TAnimate;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure btnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure btnOkClick(Sender: TObject);

  private
    { Private declarations }
   art_alb:String;
    procedure BorraArt(Taula: Ttable;Camp:string);
  public
    { Public declarations }
 end;

var
     FrmBaja: TFrmBaja;

implementation

{$R *.DFM}
uses Idiomas,Ucrear, DmGeneral, DataBases, DmAlbara, DmCompra;


procedure TFrmBaja.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmBaja.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmBaja.FormCreate(Sender: TObject);
begin
    edit1.text:=DateToStr(date);
    edit4.text:=DateToStr(date);
label3.caption:=Ms(197)+' '+Ms(498);
caption:=Ms(604);

    checkDato.items.Add(Ms(101));
    checkDato.items.Add(Ms(102));
    checkDato.items.Add(Ms(10));
    checkDato.items.Add(Ms(102)+' TPV');
   checkDato.items.Add(Ms(284));
    checkDato.ItemIndex:=0;
    checkDato.caption:=Ms(106);
end;



procedure TFrmBaja.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=caFree;
end;


procedure TFrmBaja.btnOkClick(Sender: TObject);
var
trobat:boolean;
begin
 if (missatge(Caption+ '?',Ms(100),application,mb_yesno +mb_iconquestion)<>6) then
 exit;

 if missatge('Continuar ?',Ms(105),application,mb_yesno +mb_iconQuestion+mb_defbutton2)<>6 then
 exit;
 Animate1.active:=True;

     case checkdato.ItemIndex of
     0: begin
        dgeneral.ARTICULO.first;
           while not (dgeneral.ARTICULO.Eof) do    //articles
           begin
             if (dgeneral.ARTICULO.fieldbyname('ART_BAJ').asstring<>'')
                and (dgeneral.ARTICULO.fieldbyname('ART_BAJ').asdatetime>=strtodate(edit1.text))
                and (dgeneral.ARTICULO.fieldbyname('ART_BAJ').asdatetime<=strtodate(edit4.text)) then
             begin
             art_alb:= dgeneral.ARTICULO.fieldbyname('ART_COD').asString;
             trobat:=False;

                   DGeneral.T15PANT.First;    //si te submenu a conf.pantalla no es pot donar de baixa
             while not (DGeneral.T15PANT.Eof) and not (trobat) do
             begin
             DGeneral.TpvConf.Close;
             DGeneral.TpvConf.tablename:='T15CP'+DGeneral.T15PANT.fieldbyname('G_COD').asstring;
             DGeneral.TpvConf.Open;

             trobat:= DGeneral.TpvConf.Locate('TPV_TIP'+';'+'TPV_CAI',Vararrayof(['A',art_alb]),[]);
               DGeneral.T15PANT.Next;
             end;
                 if trobat then
                 begin
                 Missatge(art_alb+' '+Ms(623),Ms(113),Application,mb_ok+mb_iconstop);
                  dgeneral.ARTICULO.next;
                 end
                 else
                 begin
                 BorraArt(Dgeneral.ARTST,'ART_COD');
                 BorraArt(Dgeneral.ARTPROV,'ART_COD');
                 BorraArt(Dgeneral.ARTCLI,'ART_COD');
                 BorraArt(Dgeneral.ARTPREU,'ART_COD');
                 BorraArt(Dgeneral.ARTIBAR,'ART_COD');
                 BorraArt(Dgeneral.ARTIM,'ART_COD');

                        DGeneral.T15PANT.First;         //BORRA L'ARTICLE DE TOTES LES PANTALLES
                     while not (DGeneral.T15PANT.Eof) do
                     begin
                      Bases.Query3.close;
                      Bases.Query3.sql.clear;
                      Bases.Query3.sql.add('Delete from FROM '+ '"'+unitat+'\FACWIN\'+emp_act+'\T15CP'+DGeneral.T15PANT.fieldbyname('G_COD').asstring+'"');
                      Bases.Query3.sql.add('WHERE TPV_ART='+art_alb);   //TPV_CAI
                     DGeneral.T15PANT.Next;
                     end;
                 dgeneral.ARTICULO.delete;
                 end;
              end
              else
              dgeneral.ARTICULO.next;
           end;
        end;

     1: begin
        AbreData( TDMalbaran,DMAlbaran);
                dgeneral.CLIENTES.first;             //clients
           while not (dgeneral.CLIENTES.Eof) do
           begin
              if (dgeneral.CLIENTES.fieldbyname('CLI_BAJ').asstring<>'')
                and (dgeneral.CLIENTES.fieldbyname('CLI_BAJ').asdatetime>=strtodate(edit1.text))
                and (dgeneral.CLIENTES.fieldbyname('CLI_BAJ').asdatetime<=strtodate(edit4.text)) then
              begin
              art_alb:= dgeneral.CLIENTES.fieldbyname('CLI_COD').asString;
                  if (Dmalbaran.ALBCAB.locate( 'ALB_CLI', art_alb,[])) or (Dmalbaran.FACCABC.locate( 'ALB_CLI', art_alb,[])) then
                  begin
                  Missatge(art_alb+' '+Ms(113),Ms(105),Application,mb_ok+mb_iconstop);
                  dgeneral.CLIENTES.next;
                  end
                  else
                  begin
                  BorraArt(Dgeneral.CLIGRU,'G_CLI');
                  dgeneral.CLIENTES.delete;
                 end;
              end
              else
              dgeneral.CLIENTES.next;
             end;
         CierraData(DmAlbaran);
       end;

      2: begin    //trab.
                dgeneral.TRABAJADOR.first;
           while not (dgeneral.TRABAJADOR.Eof) do
           begin
              if (dgeneral.TRABAJADOR.fieldbyname('G_BAJA').asstring<>'')
                and (dgeneral.TRABAJADOR.fieldbyname('G_BAJA').asdatetime>=strtodate(edit1.text))
                and (dgeneral.TRABAJADOR.fieldbyname('G_BAJA').asdatetime<=strtodate(edit4.text)) then
                 dgeneral.TRABAJADOR.delete
              else
              dgeneral.TRABAJADOR.next;
           end;
      end;

     3: begin   //clients tpv
                dgeneral.CLITPV.first;
           while not (dgeneral.CLITPV.Eof) do
           begin
              if (dgeneral.CLITPV.fieldbyname('CLI_FECB').asstring<>'')
                and (dgeneral.CLITPV.fieldbyname('CLI_FECB').asdatetime>=strtodate(edit1.text))
                and (dgeneral.CLITPV.fieldbyname('CLI_FECB').asdatetime<=strtodate(edit4.text)) then
                 dgeneral.CLITPV.delete
              else
              dgeneral.CLITPV.next;
           end;
        end;


      4: begin   //PROVEED
        AbreData( TDMcompras,DMCompras);
              dgeneral.PROVEED.first;
           while not (dgeneral.PROVEED.Eof) do
           begin
              if (dgeneral.PROVEED.fieldbyname('G_BAJ').asstring<>'')
                and (dgeneral.PROVEED.fieldbyname('G_BAJ').asdatetime>=strtodate(edit1.text))
                and (dgeneral.PROVEED.fieldbyname('G_BAJ').asdatetime<=strtodate(edit4.text)) then
              begin
              art_alb:= dgeneral.PROVEED.fieldbyname('G_COD').asString;
                 if (Dmcompras.FACMC.locate( 'ALB_CLI', art_alb,[])) or (Dmcompras.ALBMC.locate( 'ALB_CLI', art_alb,[])) then
                 begin
                 Missatge(art_alb+' '+Ms(113),Ms(105),Application,mb_ok+mb_iconstop);
                 dgeneral.PROVEED.next;
                 end
                 else
                 dgeneral.PROVEED.delete;
              end
              else
              dgeneral.PROVEED.next;
           end;
         CierraData(DmCompras);
        end;

     end;
Animate1.active:=False;
Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconExclamation);
end;



procedure TFrmBaja.BorraArt(Taula: Ttable;Camp:string);
begin
   Bases.Query3.close;
   Bases.Query3.Sql.clear;
   Bases.Query3.Sql.Add('DELETE from '+Taula.Tablename+' where '+camp+'='+art_alb);
   Bases.Query3.ExecSql;
end;



end.

