unit Gserie;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, Mask, Dbnum, Grids, DBGrids, StdCtrls, ExtCtrls, DBTables, DB;


type
  TFrmGSerie = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Label10: TLabel;
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    btnSalir: TSpeedButton;
    BtnCancel: TSpeedButton;
    Edit2: TEdit;
    Edit1: TEdit;
    CheckB1: TCheckBox;
    Panel4: TPanel;
    DBGrid1: TDBGrid;
    BtnConta: TSpeedButton;
    Panel1: TPanel;
    Label2: TLabel;
    Label3: TLabel;
    Label4: TLabel;
    Label7: TLabel;
    DBNum2: TDBNum;
    DBNum3: TDBNum;
    DBNum4: TDBNum;
    DBNum5: TDBNum;
    DBNum1: TDBNum;
    Edit3: TEdit;
    Label5: TLabel;
    Label6: TLabel;
    DBNum6: TDBNum;
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit1Enter(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure BtnContaClick(Sender: TObject);
    procedure DBNum1Enter(Sender: TObject);
  private
    { Private declarations }
    Camp: string;
    Taula: TTable;
    Inter:Boolean;
    procedure Grabar;
  public
    { Public declarations }
  end;

var
    FrmGSerie: TFrmGSerie;
    lock:boolean;
    Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses DataBases,Ucrear, Utils, Idiomas;


procedure TFrmGSerie.control(Sender: TObject);
begin
if Ctrl then
Exit;
   Ctrl:=true;
   lock:=false;
   buscar:=false;

   if trim(edit1.text)<>'' then
   begin
   edit1.text:=uppercaSE(edit1.text);
   buscar:= Taula.locate(camp,edit1.text,[]);
   Panel4.Enabled:=False;
   end;

if buscar then
begin
 Edit2.text:=Taula.fields[1].asstring;
 Edit3.text:=Taula.fieldbyname('G_NOMF').asstring;
 checkB1.checked:=Taula.fieldbyname('G_iva').asboolean;
       try
       Taula.edit;
       except
          begin
  	      Missatge(Ms(0)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
          lock:=True;
          end;
       end;
end;
end;



procedure TFrmGSerie.FormKeyPress(Sender: TObject; var Key: Char);
begin
 if (key = #13) and not (activeControl.name='DBGrid1')  then
 perform(wm_nextdlgctl,0, 0);
 	if (key = #27) then
	begin
	   IF not Ctrl then
   	   close
	   else
   	  Grabar;
	end;
end;


procedure TFrmGSerie.Grabar;
var
button:integer;
begin
   button:=0;
	if (Ctrl) and not(lock) and (trim(edit2.text)<>'') then
	begin
      	   if Inter then
   	   button:=6
	   else
	   button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconexclamation);
   	end;
   	    Ctrl:=false;

   	 if Button = 6 then
   	 begin
   	    if Edit1.Text<>'' then
	    buscar:=Taula.locate(camp,edit1.text,[]);

		 if not buscar then
		 begin
           	 if Edit1.Text='' then
		 missatge(Ms(164),Ms(105),application,mb_ok+mb_iconHand)
	         else
                 begin
                 Taula.append;
		 Taula.fieldbyname(camp).asstring:=Edit1.Text;
		 end;
              end
              else
              Taula.Edit;

   	 if Edit1.Text<>'' then
         begin
    	 Taula.fields[1].asstring:=Edit2.text;
    	 Taula.fieldbyname('G_IVA').asBoolean:=CheckB1.checked;
	 Taula.fieldbyname('G_NOMF').asstring:=Edit3.text;
	 Taula.post;
         end;
     end;
     Edit1.text:='';
     Panel1.visible:=False;
     Edit1.setfocus;
end;


procedure TFrmGSerie.BtnSalirClick(Sender: TObject);
begin
 close;
end;



procedure TFrmGSerie.BtnAnularClick(Sender: TObject);
begin
	if (TRIM(Edit1.text)<>'') and  (Ctrl=true) and (not lock)
   	or (dbgrid1.Focused) and  (Taula.recordCount>0) then
    begin
	 if missatge(Ms(0)+' '+dbgrid1.fields[0].asstring+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
         begin
              TAULA.Delete;
 	    Ctrl:=false;
              Edit1.text:='';
              Edit1.setfocus;
          end;
      end;
end;

procedure TFrmGSerie.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if (key in ['0'..'9']) then
key:=#0;
end;


procedure TFrmGSerie.FormClose(Sender: TObject; var Action: TCloseAction);
begin
grabar;
Action:=CaFree;
end;



procedure TFrmGSerie.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 Edit2.setfocus
 else
  begin
  Inter:=False;
  Edit2.text:='';
  Edit3.text:='';
  Panel4.Enabled:=True;
  end;
end;



procedure TFrmGSerie.FormCreate(Sender: TObject);
begin
Ctrl:=false;
Label6.Caption := Ms(319);
Label10.Caption := Ms(2);
checkB1.caption:=Ms(266);

  dbgrid1.Columns[1].title.caption:=Ms(2);
  BtnConta.Hint :=Ms(425)+' Alt-O';

 Taula := (DBgrid1.Datasource.Dataset as TTable);
  Camp := Taula.Fields[0].fieldname;
  Label2.caption:=Ms(237);
  Label3.caption:=Ms(407)+' '+MS(395);
  Label4.caption:= Ms(362);
  Label5.caption:= Ms(457);
  Label7.caption:=Ms(407)+Ms(396);
  edit1.text:='';
end;



procedure TFrmGSerie.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmGSerie.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmGSerie.DBGrid1DblClick(Sender: TObject);
begin
if trim(Edit1.text)='' then
begin
grabar;
Edit1.Text:= DBGrid1.Fields[0].AsString;
perform(wm_nextdlgctl,0, 0);
end;

end;

procedure TFrmGSerie.BtnContaClick(Sender: TObject);
begin
  if (buscar) and (Ctrl) then
  begin
  Panel1.visible:=True;
  Dbnum5.setfocus;
  end;
end;

procedure TFrmGSerie.DBNum1Enter(Sender: TObject);
begin
grabar;
end;

end.
