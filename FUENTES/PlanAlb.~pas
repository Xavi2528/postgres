unit PlanAlb;

interface

uses
  Windows, Classes, Controls, Buttons, Forms, SysUtils;

type
  TFPlanAlb = class(TForm)
    viaje1: TSpeedButton;
    viaje2: TSpeedButton;
    viaje3: TSpeedButton;
    viaje4: TSpeedButton;
    viaje5: TSpeedButton;
    viaje9: TSpeedButton;
    viaje8: TSpeedButton;
    viaje7: TSpeedButton;
    viaje6: TSpeedButton;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure viaje1Click(Sender: TObject);
    procedure FormDeactivate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
     NumPart:integer;
  end;

var
  FPlanAlb: TFPlanAlb;

implementation

uses Idiomas, DmGeneral ;

{$R *.DFM}

procedure TFPlanAlb.FormActivate(Sender: TObject);
var
n:integer;
NomSpeed:TspeedButton;
serie:string;
begin
 NumPart := 0;
if fPlanAlb.Tag=1  then		{ Tag = Nº Plantilla de 1 a 9
Displaya los viajes de las Plantillas }
begin
    for n:=1 to 9 do
    begin
	NomSpeed := (FindComponent('viaje'+inttostr(n)) as TSpeedButton);
        NomSpeed.Tag:=0;
	 if (dGeneral.CliPlan.fieldbyname('ALB'+Inttostr(n)).asInteger<>0) then
         begin
		 NomSpeed.Visible:=true;
		 serie:=dGeneral.CliPlan.fieldbyname('SERIE').asString;
		 NomSpeed.caption:='Serie '+serie+'  Alb '+dGeneral.CliPlan.fieldbyname('ALB'+Inttostr(n)).asString+#13+Ms(324)+' &'+inttostr(n);
     	 NomSpeed.hint:=FplanAlb.caption+' '+Ms(324)+' '+inttostr(n);
         NomSpeed.Tag:=n;
         end;
    end;
end;

end;



procedure TFPlanAlb.FormKeyPress(Sender: TObject; var Key: Char);
begin
if key=#27 then
close;
end;


procedure TFPlanAlb.viaje1Click(Sender: TObject);
begin
  NumPart := (Sender As TSpeedButton).Tag;
  close;
end;



procedure TFPlanAlb.FormDeactivate(Sender: TObject);
var
n:Integer;
NomSpeed:TspeedButton;
begin
FPlanAlb.Tag:=0;
    for n:=1 to 9 do
    begin
    NomSpeed := (FindComponent('viaje'+inttostr(n)) as TSpeedButton);
    NomSpeed.Visible:=False;
    NomSpeed.Hint:='';
    end;
end;


end.
