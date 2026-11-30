unit ConAlb;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, Mask, ExtCtrls, ComCtrls, DBCtrls, Dbnum,
  DBEdate;

type
  TFConAlb = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Label4: TLabel;
    Label6: TLabel;
    Label7: TLabel;
    BtnSalir: TSpeedButton;
    Label9: TLabel;
    DBLookupComboBox2: TDBLookupComboBox;
    DBEdit5: TDBEdit;
    DBEdit6: TDBEdit;
    DBLookupComboBox3: TDBLookupComboBox;
    DBEditDate1: TDBEditDate;
    DBEdit9: TDBEdit;
    Label24: TLabel;
    Panel1: TPanel;
    Label3: TLabel;
    DBLookupComboBox5: TDBLookupComboBox;
    DBEdit1: TDBEdit;
    Label8: TLabel;
    DBLookupComboBox6: TDBLookupComboBox;
    DBEdit8: TDBEdit;
    DBEdit2: TDBEdit;
    DBLookupComboBox1: TDBLookupComboBox;
    Label10: TLabel;
    DBEdit4: TDBEdit;
    Label11: TLabel;
    Panel3: TPanel;
    DBNum1: TDBNum;
    DBEdit3: TDBEdit;
    Label2: TLabel;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
    displaya:Boolean;
  end;

var
  FConAlb: TFConAlb;

implementation

uses idiomas,Utils,DmGeneral;

{$R *.DFM}


procedure TFConAlb.FormActivate(Sender: TObject);
var
Doc,serie:string;
db:Integer;
begin
  Serie:=DbeditDate1.DataSource.Dataset.fieldbyname('ALB_SERIE').asstring;
  Doc:=DbeditDate1.DataSource.Dataset.fieldbyname('ALB_NUM').asstring;
   for db:=1 to componentCount-1 do
   begin
      If (components[db].Tag=2)	 then
      begin
      if (components[db] is Tdbnum) then (components[db] as Tdbnum).DataSource:=DbeditDate1.DataSource;
      if (components[db] is TDBLookupComboBox) then (components[db] as TDBLookupComboBox).DataSource:=DbeditDate1.DataSource;
      if (components[db] is TDBedit) then (components[db] as TDBedit).DataSource:=DbeditDate1.DataSource;
      end;
   end;
  Label1.Caption := Ms(335);
  Label4.Caption := Ms(270);
  if Label9.visible then
  Label9.Caption:=Ms(334);
  Label8.Caption := Ms(337);
  caption:='Serie '+serie+' '+Ms(333)+' '+doc;
 end;


procedure TFConAlb.FormKeyPress(Sender: TObject; var Key: Char);
begin
 if (key = #13) then
 perform(wm_nextdlgctl,0, 0);
  if (key = #27) then
  close;
end;


procedure TFConAlb.BtnSalirClick(Sender: TObject);
begin
close;
end;


end.
