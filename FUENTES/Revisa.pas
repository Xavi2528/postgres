unit Revisa;

interface

uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Buttons,
  StdCtrls, ComCtrls, ExtCtrls, Forms, DBTables, Dialogs;

type
  TFRMREVISA = class(TForm)
    Panel2: TPanel;
    Radio3: TCheckBox;
    Radio7: TCheckBox;
    Label1: TLabel;
    Panel3: TPanel;
    BtnSalir: TSpeedButton;
    Btnexecutar: TSpeedButton;
    Radio1: TCheckBox;
    ProgressBar1: TProgressBar;
    Label2: TLabel;
    Memo1: TMemo;
    Radio8: TCheckBox;
    CheckCen: TCheckBox;
    Label3: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
   procedure BtnExecutarClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure CheckCenClick(Sender: TObject);
  private
    { Private declarations }
  procedure Repara(num: Integer);
  procedure ReparaTablas( Clase : Tdatamodule ) ;
   public
    { Public declarations }
    num:integer;
    Taula:Ttable;
  end;

var
  FRMREVISA: TFRMREVISA;

implementation

{$R *.DFM}
uses dMGeneral, Idiomas,Utils, DmAlbara ,databases,Ucrear, DmCompra,dmcontab,
  TienSel, DGenCen;


procedure TFRMREVISA.FormKeyPress(Sender: TObject; var Key: Char);
begin
   if key=#27 then
   close;
end;



procedure TFRMREVISA.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFRMREVISA.BtnExecutarClick(Sender: TObject);
var
 i:integer;
begin
missatge(Ms(67),Ms(105),application,mb_ok+mb_iconHand);

 if missatge(Ms(99),Ms(105),application,mb_yesno+ mb_iconexclamation)=6 then
 begin
     Screen.Cursor := crHourGlass;
      for i:=1 to componentCount-1 do
      begin
    	if (components[i] is TCheckBox) and ((components[i] as TCheckBox).checked=true) then
        Repara((components[i] as TCheckBox).tag);
      end;
    Screen.Cursor := crDefault;
     Missatge(Ms(115),Ms(105), Application ,mb_ok+ mb_iconexclamation) ;
  close;
end;
end;



Procedure TfrmRevisa.Repara;
begin
	case num of
	    1: begin		{Repara los Ficheros del DMGeneral}
    	   ReparaTablas(DGeneral);
           ReparaTablas(Bases);
           end;
	    2: begin		{ ventas Dmalbara}
		  AbreData(TDMalbaran,DMAlbaran);
   		  ReparaTablas(DmAlbaran);
		  CierraData(DmAlbaran);
 	      end;
	    3: begin		{ DmCompra}
          AbreData( TDMcompras,DMCompras);
 		  ReparaTablas(DmCompras);
         CierraData(DmCompras);
 	      end;
	    4: begin		{ contab.}
		 AbreData( TDMConta,DMConta);
 		  ReparaTablas(DmConta);
	         CierraData(DmConta);
 	      end;

             5: begin	//central tpv
                CreaPathTienda(tie_Act);
 		  ReparaTablas(DGeneraC);
                CierraData(DGeneraC);
 	      end;

	end;
end;



procedure TFRMREVISA.FormCreate(Sender: TObject);
begin
Label3.Caption:='';
radio1.caption:=Ms(124);
radio3.caption:=Ms(294);
radio7.caption:=Ms(362);
radio8.caption:=Ms(147);
if dgeneral.TIENDA.RecordCount>0 then
Checkcen.caption:=Ms(12)+Ms(518)+' TPV';
label1.caption:='';
caption:=Ms(235);
end;


procedure TFRMREVISA.FormClose(Sender: TObject; var Action: TCloseAction);
begin
FrmRevisa:=nil;
Action := caFree;
end;



procedure TFRMREVISA.ReparaTablas( Clase : Tdatamodule ) ;
var
Db:integer;
path:string;
begin

  for db:=0 to Clase.componentCount-1 do
  begin
    if (Clase.components[db] is TTable) and ((Clase.components[db] as TTable).Tag=1)
		and ((Clase.components[db] as TTable).Tablename<>'') then
  (Clase.components[db] as TTable).close;
  end;
  
      for db:=0 to Clase.componentCount-1 do
      begin
	    if (Clase.components[db] is TTable)
             	and ((Clase.components[db] as TTable).Tag=0) then
             begin
             Taula:=(Clase.components[db] as TTable);
             	 path:=path_treball;

	     if uppercase(Taula.DatabaseName)='FACEMP' then
	     path:=unitat+'\facwin\'+emp_act;

             if uppercase(Taula.DatabaseName)='CENTRAL' then
	     path:=unitat+'\facwin\'+emp_act+'\central\'+tie_act+'\'+any_Act;

             Label1.caption:= uppercase(Taula.Tablename)+ ' Pack';  //no tocar
             Repaint;         //no tocar

             Taula.close;

	      PackDbf(Taula.DatabaseName,(Clase.components[db] as TTable).TableName);
              Label1.caption:= uppercase(Taula.Tablename);
              Repaint;
        	 Taula.close;
                 if Taula.IndexfieldNames<>'' then
                 RegenIndex('',path+'\'+(Clase.components[db] as TTable).TableName);

             Taula.Open;
             Label2.caption:= 'Total :'+inttostr(Taula.recordcount);
             Repaint;
            end;
      end;

  //Fin del Proeso
  for db:=0 to Clase.componentCount-1 do  
  begin
      if (Clase.components[db] is TTable) and ((Clase.components[db] as TTable).Tag=1)
   	and ((Clase.components[db] as TTable).Tablename<>'') then
  (Clase.components[db] as TTable).open;
  end;

end;


procedure TFRMREVISA.CheckCenClick(Sender: TObject);
begin
Label3.Caption:='';
if CheckCen.Checked then
begin
if FrmTiendaSel.ShowModal = mrOk then
Label3.Caption:=Ms(78)+': '+tie_act
else
Label3.Caption:='';
end;
   if label3.Caption='' then
   CheckCen.Checked:=False;

end;



end.
