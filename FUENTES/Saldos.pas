unit Saldos;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, Mask, DBCtrls,Variants;

type
  TFrmSaldos = class(TForm)
    Label3: TLabel;
    Label6: TLabel;
    Label7: TLabel;
    Label8: TLabel;
    Label9: TLabel;
    Label13: TLabel;
    Label12: TLabel;
    Label16: TLabel;
    Label15: TLabel;
    Label14: TLabel;
    Label18: TLabel;
    Label17: TLabel;
    Label19: TLabel;
    Salir: TSpeedButton;
    Label21: TLabel;
    Label22: TLabel;
    Label25: TLabel;
    Label28: TLabel;
    Label29: TLabel;
    Label31: TLabel;
    Label32: TLabel;
    Label33: TLabel;
    Label35: TLabel;
    Label36: TLabel;
    Label37: TLabel;
    Label38: TLabel;
    Label39: TLabel;
    Label40: TLabel;
    Label41: TLabel;
    Label27: TLabel;
    Label54: TLabel;
    Label53: TLabel;
    Label52: TLabel;
    Label51: TLabel;
    Label50: TLabel;
    Label49: TLabel;
    Label48: TLabel;
    Label47: TLabel;
    Label46: TLabel;
    Label45: TLabel;
    Label44: TLabel;
    Label43: TLabel;
    Label42: TLabel;
    Label67: TLabel;
    Label66: TLabel;
    Label65: TLabel;
    Label64: TLabel;
    Label63: TLabel;
    Label62: TLabel;
    Label61: TLabel;
    Label60: TLabel;
    Label59: TLabel;
    Label58: TLabel;
    Label57: TLabel;
    Label56: TLabel;
    Label55: TLabel;
    Edit2: TEdit;
    Label2: TLabel;
    Label4: TLabel;
    Label5: TLabel;
    Label10: TLabel;
    Edit1: TEdit;
    procedure FormCreate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure SalirClick(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
  private
    { Private declarations }
  public
    { Public declarations }
  end;

var
  FrmSaldos: TFrmSaldos;

implementation

{$R *.DFM}

uses Idiomas,Databases, DmContab,Ucrear;


procedure TFrmSaldos.FormCreate(Sender: TObject);
begin
	   Label21.Caption := Ms(387);
	   Label22.Caption := Ms(388);
  	   Label3.Caption := Ms(13);
	   Label6.Caption := Ms(14);
	   Label7.Caption := Ms(15);
	   Label8.Caption := Ms(16);
	   Label9.Caption := Ms(17);
	   Label13.Caption := Ms(18);
	   Label12.Caption := Ms(19);
	   Label16.Caption := Ms(20);
	   Label15.Caption := Ms(21);
	   Label14.Caption := Ms(22);
	   Label18.Caption := Ms(23);
	   Label17.Caption := Ms(24);
end;



procedure TFrmSaldos.FormKeyPress(Sender: TObject; var Key: Char);
begin
	if (key = #13) OR (key = #27) then
  	  close;
end;


procedure TFrmSaldos.SalirClick(Sender: TObject);
begin
Close;
end;


procedure TFrmSaldos.FormActivate(Sender: TObject);
var
n,db:integer;
begin
caption:=Ms(390)+' '+Edit2.Text;
AbreData( TDMconta,DMConta);
       { Asien. Apertura  }
       Label4.Caption := '';
       Label5.Caption := '';
       Label10.Caption := '';

       if dmconta.diario.locate('lin_ser'+';'+'lin_tip'+';'+'lin_cta',vararrayof([Edit1.text,'9',Edit2.text]),[]) then
       begin
        try
     	 label4.caption:=dmconta.diario.fieldbyname('lin_deb').asString;
      	 label5.caption:=dmconta.diario.fieldbyname('lin_hab').asString;
      	 label10.caption:=floattostr(dmconta.diario.fieldbyname('lin_deb').asfloat-dmconta.diario.fieldbyname('lin_hab').asfloat);
        except
        end;
       end;

       for db:=1 to componentCount-1 do
	   begin
	   if (components[db] is TLabel) and ((components[db] as TLabel).Tag<>0) then
	   (components[db] as TLabel).Caption:='0';
	   end;
	  Dmconta.saldos.locate('G_Clave',Edit1.text+edit2.text, []);

     for db:=1 to 12 do
     begin
	    for n:=1 to ComponentCount-1 do
	    begin
	     if (components[n] is TLabel) then
             begin
                if ((components[n] as TLabel).Tag=db) then
    		   (components[n] as TLabel).Caption:=DMconta.saldos.fieldbyname('LIN_DEB'+Inttostr(db)).asstring;
                if ((components[n] as TLabel).Tag)=20+db then
    		   (components[n] as TLabel).Caption:=DMconta.saldos.fieldbyname('LIN_HAB'+Inttostr(db)).asString;
                if ((components[n] as TLabel).Tag=-db) then
                begin
    		    (components[n] as TLabel).Caption:=FloattostrF( (DMconta.saldos.fieldbyname('LIN_DEB'+Inttostr(db)).asfloat)-(DMconta.saldos.fieldbyname('LIN_HAB'+Inttostr(db)).asfloat),ffFixed,10,totDec);
                     if strtofloat((components[n] as TLabel).Caption)<0 then
	      	(components[n] as TLabel).font.color:=ClRed;
    		    (components[n] as TLabel).Caption:=floattostrF((DMconta.saldos.fieldbyname('LIN_DEB'+Inttostr(db)).asfloat)-(DMconta.saldos.fieldbyname('LIN_HAB'+Inttostr(db)).asfloat),ffFixed,10,totDec);
                end;
             end;
    	   end;
	end;
       { Asien. Apertura lo saca de enero  }
     try
	if Label4.Caption='' then
        Label4.Caption:='0';
	if Label5.Caption='' then
        Label5.Caption:='0';
     if strTofloat(Label28.caption)<>0 then
     Label28.Caption:=Floattostr(strToFloat(Label28.Caption)-strToFloat(Label4.Caption));
     if strtoFloat(Label42.caption)<>0 then
     Label42.Caption:= Floattostr(strToFloat(Label42.Caption)-strToFloat(Label5.Caption));
     Label67.Caption:= Floattostr(strToFloat(Label28.Caption)-strToFloat(Label42.Caption));
     except
     end;
  Label27.Caption:= FloattostrF(DMconta.saldos.fieldbyname('LIN_DEB').asFloat,ffNumber, 12, totDec);
  Label54.Caption:= FloattostrF(DMconta.saldos.fieldbyname('LIN_HAB').asFloat,ffNumber, 12, totDec);
  Label55.Caption:= FloattostrF(DMconta.saldos.fieldbyname('LIN_SAL').asFloat,ffNumber, 12, totDec);
end;



procedure TFrmSaldos.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(Dmconta);
end;


end.
