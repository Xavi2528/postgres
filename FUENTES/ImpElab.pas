unit ImpElab;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, DBGrids, Editdate;

type
  TFrmImpEla = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    btnSalir: TSpeedButton;
    Panel1: TPanel;
    Label12: TLabel;
    Label4: TLabel;
    EditDate1: TEditDate;
    Panel4: TPanel;
    Edit1: TEdit;
    Edit2: TEdit;
    Label3: TLabel;
    Label6: TLabel;
    Label2: TLabel;
    EditDate2: TEditDate;
    Label5: TLabel;
    Label7: TLabel;
    Label8: TLabel;
    BtnaAcepta: TSpeedButton;
    Label1: TLabel;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnaAceptaClick(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure EditDate1Exit(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure EditDate2Exit(Sender: TObject);
  private
    { Private declarations }
      Tlineas,Taula: TTable;
  public
    { Public declarations }
      factura:string;
  end;

var
    FrmImpEla: TFrmImpEla;

implementation

{$R *.DFM}
uses DataBases,Utils, Ucrear , Idiomas, DmAlbara, RepElab;


procedure TFrmImpEla.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmImpEla.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
   	if (Ord(key) = 40)  then
	perform(wm_nextdlgctl,0, 0);
	if (Ord(key) = 38)  then
	perform(wm_nextdlgctl,1,0);
end;


procedure TFrmImpEla.BtnSalirClick(Sender: TObject);
begin
  close;
end;



procedure TFrmImpEla.BtnaAceptaClick(Sender: TObject);
var
num_alb:String;
I:Integer;
aQRepElab:TQRepElab;
begin
 if missatge('Imprimir ?',Ms(105),application,mb_yesno +MB_ICONQUESTION)=6 then
 begin
  try
    Bases.queryCli.sql.clear;
    Bases.QueryCli.sql.add('SELECT * FROM '+Taula.Tablename);

	if (Edit1.Text<>'') and (Edit2.Text<>'') then
    	begin
     	Bases.QueryCli.sql.add('WHERE (LIN_DOC>='''+edit1.text+''')');
       	Bases.QueryCli.sql.add(' AND (LIN_DOC<='''+edit2.text+''')');
            Bases.QueryCli.sql.add('ORDER BY LIN_DOC');
        end
        else
	begin
    	Bases.QueryCli.sql.add('WHERE (ALB_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(EditDate1.text))+'")');
	Bases.QueryCli.sql.add(' AND (ALB_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(EditDate2.text))+'")');
            Bases.QueryCli.sql.add('ORDER BY ALB_FEC');
        end;
        Bases.QueryCli.open;

        if Bases.QueryCli.Eof then
        Begin
        Missatge(Ms(229),Ms(105),Application, mb_ok+mb_iconHand);
        Exit;
        end;
            Bases.QueryCli.First;

     while not(Bases.QueryCli.EOF) do
     begin
        try
	Bases.TMPELAB.close;
	Bases.TMPELAB.EmptyTable;
	Bases.TMPELAB.Open;
        except
        Missatge('No se puede borrar TMPELAB',Ms(105),Application, mb_ok+mb_iconExclamation);
        Exit;
        end;
        num_alb:=Bases.QueryCli.fieldbyname('LIN_DOC').asString;

          Tlineas.locate( 'LIN_DOC', num_alb,[]);
        while not(Tlineas.EOF) and (Tlineas.fieldbyname('LIN_DOC').asstring=num_alb) do
        begin
 	   Bases.TMPELAB.Append;
           	 for I:=0 to Tlineas.FieldCount-1 do
		 Bases.TMPELAB.Fields[I].asstring:=Tlineas.Fields[I].asstring;
           Bases.TMPELAB.Post;
         Tlineas.Next;
        end;
            { Imprime }
       DmAlbaran.ALBPLAN.locate('LIN_DOC',Bases.queryCli.fieldbyname('ALB_PLAN').asstring,[]);

              aQRepelab:=TQRepelab.Create(nil);
	      aQRepelab.ReportTitle:=caption;
              aQRepElab.QRLabel7.Caption:=caption+' '+Ms(239)+': '+Bases.QueryCli.fieldbyname('LIN_DOC').asstring;
		if factura='E' then
		aQRepElab.QRLabel7.Caption:=aQRepElab.QRLabel7.Caption+
              	     '              '+UPPERCASE(MS(197))+': '+Bases.QueryCli.fieldbyname('ALB_FEC').asstring+
                     ' '+Ms(24+DayofWeek(strtodate(Bases.QueryCli.fieldbyname('ALB_FEC').asstring)));
              aQRepelab.Print;
	      aQRepelab.Free;

         Bases.QueryCli.Next;
       end;
  except
   Missatge(Caption,Ms(231),Application, mb_ok+mb_iconHand);
  end;
end;
    Edit1.setfocus;
end;


procedure TFrmImpEla.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
CierraData(DmAlbaran);
Action:=cafree;
end;


procedure TFrmImpEla.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmImpEla.EditDate1Exit(Sender: TObject);
begin
label12.caption:=Ms(24+DayofWeek(strTodate(editDate1.text)));
end;



procedure TFrmImpEla.FormActivate(Sender: TObject);
begin
AbreData( TDMalbaran,DMAlbaran);
if factura='P' then
begin
panel1.visible:=False;
caption:=Ms(441)+' Plantilla';
Taula:=Dmalbaran.ALBPLAN;
Tlineas:=Dmalbaran.Albplanl;
end
else
begin
caption:=Ms(444);
Taula:=Dmalbaran.ELABCAB;
Tlineas:=Dmalbaran.ELABORA;
end;
  Label4.caption:=Ms(154)+Ms(197);
  Label2.caption:=Ms(154)+Ms(239);
  Label12.caption:='';
  Label5.caption:='';
  EditDate1.text:=datetostr(date);
  EditDate2.text:=datetostr(date);
end;


procedure TFrmImpEla.EditDate2Exit(Sender: TObject);
begin
label5.caption:=Ms(24+DayofWeek(strTodate(editDate2.text)));
end;


end.

