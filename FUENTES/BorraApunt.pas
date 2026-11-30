unit BorraApunt;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  StdCtrls, Buttons, Mask, ExtCtrls, ComCtrls, Editdate,DBTables, DBCtrls,
   buscar1, EditConta;

type
  TFrmBorApun = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Label3: TLabel;
    Label11: TLabel;
    Edit2: TEditDate;
    Edit1: TEditDate;
    Panel3: TPanel;
    Salir: TSpeedButton;
    Aceptar: TSpeedButton;
    Edit4: TEdit;
    Edit6: TEdit;
    Label5: TLabel;
    Label6: TLabel;
    Label9: TLabel;
    Label2: TLabel;
    Label4: TLabel;
    DbTipo: TDBLookupComboBox;
    Label7: TLabel;
    EditConta1: TEditConta;
    Label8: TLabel;
    EditConta2: TEditConta;
    Label12: TLabel;
    Bevel1: TBevel;
    label10: TLabel;
    procedure AceptarClick(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure SalirClick(Sender: TObject);
    procedure Edit1Error(Sender: TObject);
    procedure Edit3KeyPress(Sender: TObject; var Key: Char);
    procedure FormActivate(Sender: TObject);
    procedure EditConta2Exit(Sender: TObject);
  private
    { Private declarations }
    Taula: TTable;
  public
     { Public declarations }
    serie:String;
  end;

var
  FrmBorApun: TFrmBorApun;

implementation

uses idiomas,Utils, Ucrear, Apuntes, DmContab, DataBases ;

{$R *.DFM}


procedure TFrmBorApun.AceptarClick(Sender: TObject);
var
clave,mensa:string;
begin
    if (edit4.text<>'') and (edit6.text<>'') then
    mensa:= Ms(239)+' '+edit4.text+' Al '+edit6.text
    else
    mensa:=Ms(172)+' '+edit1.text+' Al '+edit2.text;

 if missatge(caption+' '+mensa+' ?',caption,application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
 begin
      try
        Screen.Cursor := crHourGlass;
       Bases.queryCli.sql.clear;
       Bases.QueryCli.sql.add('SELECT distinct LIN_CLAVE FROM '+Taula.Tablename);
       Bases.QueryCli.sql.add('WHERE (LIN_TIP='''+inttostr(dbtipo.keyvalue)+''')');
       Bases.QueryCli.sql.add('AND (LIN_SER='''+serie+''')');

     	if (edit4.text<>'') and (edit6.text<>'') then
        begin
	Bases.QueryCli.sql.add(' AND (LIN_DOC>='''+edit4.text+''')');
        Bases.QueryCli.sql.add(' AND (LIN_DOC<='''+edit6.text+''')')
        end
        else
           begin
	   Bases.QueryCli.sql.add(' AND (LIN_FEC >= "'+FormatDateTime('mm/dd/yyyy',strtodate(Edit1.text))+'")');
	   Bases.QueryCli.sql.add(' AND (LIN_FEC <= "'+FormatDateTime('mm/dd/yyyy',strtodate(Edit2.text))+'")');
           end;

	     if (EditConta1.Text<>'') and (EditConta2.Text<>'') then
	     begin
	     Bases.QueryCli.sql.add('AND ( LIN_CTA >= '''+EditConta1.text+''')');
	     Bases.QueryCli.sql.add('AND ( LIN_CTA <=  '''+EditConta2.text+''')');
	     end;
        Bases.QueryCli.sql.add('ORDER BY LIN_CLAVE');

        Bases.QueryCli.Open;
   	while not Bases.QueryCli.Eof do
        begin
	  Clave:= Bases.QueryCli.fieldbyname('LIN_CLAVE').AsString;
          Taula.locate('LIN_CLAVE',Clave,[]);
            if FrmApuntes.DesmarcaFra(Clave) then
	    begin
              while (Taula.FieldByName('LIN_CLAVE').AsString =Clave) do
	      Taula.Delete;
            end;
        Bases.QueryCli.Next;
        end;
      except
      Missatge(Ms(231),Ms(105), Application, mb_ok+mb_iconexclamation);
      end;
       Screen.Cursor := crDefault;
       Missatge(Ms(115),Ms(105), Application, mb_ok+mb_iconexclamation);
  end;
end;



procedure TFrmBorApun.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmBorApun.SalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmBorApun.Edit1Error(Sender: TObject);
begin
missatge(Ms(204),Ms(105),application,mb_ok+ MB_ICONHAND);
end;


procedure TFrmBorApun.Edit3KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmBorApun.FormActivate(Sender: TObject);
begin
 Taula:=Dmconta.diario;
bases.Bdiario.First;
dBtipo.keyvalue:=bases.bdiario.FieldByName('G_cod').asstring;

 Label7.Caption := Ms(227)+' '+Ms(401);
  Label8.Caption := Ms(380);
  Label3.Caption := Ms(225);
  Edit1.text:=datetostr(date);
  Edit2.text:=datetostr(date);
  label5.caption:=Ms(154)+' '+Ms(401);
    caption:=Ms(177)+Ms(401);
aceptar.hint:= caption;
end;



procedure TFrmBorApun.EditConta2Exit(Sender: TObject);
begin
If EditConta2.text='' then
EditConta2.text:=Editconta1.text;
end;


end.
