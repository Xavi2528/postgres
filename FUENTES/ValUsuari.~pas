unit ValUsuari;

interface

uses  Windows, SysUtils, Classes, Graphics, Forms, Controls, Grids,
  DBGrids, StdCtrls, Buttons, Dialogs;

type
  TFValUsuari = class(TForm)
    Label1: TLabel;
    Edit1: TEdit;
    Btnexecutar: TSpeedButton;
    BtnSalir: TSpeedButton;
    DBGrid1: TDBGrid;
    procedure FormActivate(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure BtnSalirClick(Sender: TObject);
    procedure DBGrid1DrawColumnCell(Sender: TObject; const Rect: TRect;
      DataCol: Integer; Column: TColumn; State: TGridDrawState);
    procedure BtnexecutarClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
  private
    { Private declarations }
  public
    { Public declarations }
    ValOk:Boolean;
    n:integer;
  end;

var
  FValUsuari: TFValUsuari;

implementation

{$R *.DFM}

uses Idiomas, Utils, DataBases, DmGeneral;


procedure TFValUsuari.FormActivate(Sender: TObject);
begin
label1.caption:=Ms(32);
caption:=Ms(10);
   Dgeneral.trabajador.refresh;
Bases.Querycli.close;
Bases.Querycli.sql.clear;
Bases.Querycli.sql.add('SELECT * FROM '+'"'+unitat+'\FACWIN\'+emp_act+'\TRABAJO.db"');
Bases.Querycli.sql.add('WHERE G_BAJA IS NULL');
Bases.QueryCli.sql.add('AND G_OFI=True');
Bases.Querycli.sql.add('ORDER BY G_COD');
Bases.Querycli.open;

Dbgrid1.columns[1].title.caption:=Ms(2);
end;


procedure TFValUsuari.DBGrid1DblClick(Sender: TObject);
begin
Edit1.setfocus;
end;

procedure TFValUsuari.BtnSalirClick(Sender: TObject);
begin
Close;
end;


procedure TFValUsuari.DBGrid1DrawColumnCell(Sender: TObject;
  const Rect: TRect; DataCol: Integer; Column: TColumn;
  State: TGridDrawState);
begin
 if (gdSelected in State) then
 begin
 dbgrid1.Canvas.brush.color:=$00D96C00;
 dbgrid1.Canvas.Font.color:=clwhite;
 dbgrid1.DefaultDrawColumnCell(rect,datacol,column,state);
 end;
end;


procedure TFValUsuari.BtnexecutarClick(Sender: TObject);
begin
Dgeneral.TRABAJADOR.Locate('G_COD',Bases.Querycli.fieldbyname('G_COD').asstring,[]);
      if Dgeneral.TRABAJADOR.fieldbyname('G_EN').asBoolean=True then
      begin
         if missatge(Ms(434),Ms(157),application,mb_yesno +mb_iconquestion)=6 then
         begin	        	//Lo desbloquea
      	 Dgeneral.TRABAJADOR.edit;
      	 Dgeneral.TRABAJADOR.fieldbyname('G_EN').asBoolean:=False;
      	 Dgeneral.TRABAJADOR.Post;
         end
         else
         Exit;
      end;

if Dgeneral.TRABAJADOR.fieldbyname('G_CLA').asstring=Edit1.text then
Begin
Cajgen:=Dgeneral.TRABAJADOR.fieldbyname('G_COD').asstring;
usu_ser:= Dgeneral.TRABAJADOR.fieldbyname('G_SER').asstring;

Dgeneral.TRABAJADOR.refresh;
Dgeneral.TRABAJADOR.edit;
Dgeneral.TRABAJADOR.fieldbyname('G_EN').asBoolean:=True;
Dgeneral.TRABAJADOR.Post;
end;

Edit1.text:='';
       if (Cajgen='') then
       Missatge(Ms(32)+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconHand)
       else
       close;
end;




procedure TFValUsuari.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#13 then
BtnExecutar.Click;
end;


procedure TFValUsuari.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#13 then
Edit1.setfocus;
end;

end.

