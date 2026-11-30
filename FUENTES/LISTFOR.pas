unit ListFor;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB, Printers,
  ComCtrls,  buscar1, Editdate, Grids, DBGrids,Variants;

type
  TFrmLisFor = class(TForm)
    Panel2: TPanel;
    Panel3: TPanel;
    Salir: TSpeedButton;
    BtnBuscar: Tbuscar1;
    BtnImp: TSpeedButton;
    BtnPant: TSpeedButton;
    Panel1: TPanel;
    Panel4: TPanel;
    Label6: TLabel;
    Label1: TLabel;
    Label2: TLabel;
    Label3: TLabel;
    Label4: TLabel;
    Label5: TLabel;
    Label7: TLabel;
    Label8: TLabel;
    Label9: TLabel;
    Edit7: TEdit;
    Edit1: TEdit;
    Edit3: TEdit;
    Edit4: TEdit;
    Edit5: TEdit;
    Edit6: TEdit;
    Partida: TDBLookupComboBox;
    CheckBase: TCheckBox;
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnImpClick(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure btnPantClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure PartidaKeyPress(Sender: TObject; var Key: Char);
    procedure Edit3KeyPress(Sender: TObject; var Key: Char);

  private
    { Private declarations }
     procedure ExecQuery(printar:bool);
  public
    { Public declarations }
 end;

var
     FrmLisFor: TFrmLisFor;

implementation

{$R *.DFM}
uses  Utils, Idiomas, DataBases,  DmGeneral, QrPantalla, RepFor, RepBaseF;


procedure TFrmLisFor.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13)  then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmLisFor.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
     if (ord(key)=113) then
     btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmLisFor.BtnImpClick(Sender: TObject);
begin
ExecQuery(True);
end;


procedure TFrmLisFor.btnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmLisFor.ExecQuery(printar:bool);
var
aQRepFor:TQRepFor;
aQRepBase:TQRepBase;

Camp,art_alb,gasto,ant:string;
graba:boolean;
canti:real;
begin
camp:='G_COD';

Bases.ALBTMP.close;
Bases.ALBTMP.EmptyTable;
Bases.ALBTMP.Open;

Bases.query1.close;
Bases.query1.sql.clear;
Bases.Query1.sql.add('SELECT * FROM ":FACEMP:'+'FORLIN'+'",":FACWIN:'+'GART'+'"'+' WHERE (LIN_GRU='+camp+')');

    if (partida.KeyValue<>'0') and (partida.KeyValue<>null) then
    Bases.Query1.sql.add('AND (LIN_gru= "' +inttostr(partida.KeyValue) +'")' );

      if (Edit7.text<>'') and (Edit1.text<>'') then
      begin
      Bases.Query1.sql.add('AND (LIN_FOR>='''+edit7.text+''')');
      Bases.Query1.sql.add('AND (LIN_FOR<='''+edit1.text+''')');
      end;

 Bases.Query1.sql.add('ORDER BY LIN_FOR,LIN_NUM');
 Bases.Query1.Open;

     	if CheckBase.Checked then	 {Fórmula Base}
        begin
        ant:='';
	    while not Bases.Query1.eof do
            begin
            art_alb:=Bases.Query1.fieldbyname('LIN_ART').asstring;
	    canti:=Bases.Query1.fieldbyname('LIN_CAN').asfloat;
            gasto:=Bases.Query1.fieldbyname('LIN_CAR').asstring;
            graba:=True;
                     if (art_alb='') and (ant='G') then
                     graba:=False;

                 if (graba) and (gasto='') then
                 begin
          	  Bases.Albtmp.append;
   	          Bases.Albtmp.FieldByName('lin_art').asstring:=art_alb;
   	          Bases.Albtmp.FieldByName('lin_des').asstring:=Bases.Query1.fieldbyname('LIN_DES').asstring;
   	          Bases.Albtmp.FieldByName('Lin_des1').asstring:=Bases.Query1.fieldbyname('G_DES').asstring;
   	          Bases.Albtmp.FieldByName('lin_doc').asstring:=Bases.Query1.fieldbyname('LIN_FOR').asstring;
               	       try
	   	          Bases.Albtmp.FieldByName('lin_can').asstring:=FormatNum(2,floattostr(canti*strtofloat(edit3.text)),3 ,12);
   		          Bases.Albtmp.FieldByName('lin_can2').asstring:=FormatNum(2,floattostr(canti*strtofloat(edit4.text)),3,12);
   	        	  Bases.Albtmp.FieldByName('lin_dev').asstring:=FormatNum(2,floattostr(canti*strtofloat(edit5.text)),3 ,12);
	   	          Bases.Albtmp.FieldByName('lin_dev2').asstring:=FormatNum(2,floattostr(canti*strtofloat(edit6.text)),3 ,12);
                       except
                       end;
      	          Bases.Albtmp.Post;
                end;
		ant:=gasto;
		Bases.Query1.next;
	    end;
        end;

       if not Checkbase.Checked then       {IMPRESIO FORMULA}
       begin
	    aQRepFor:=TQRepFor.Create(nil);
            aQRepFor.PrinterSettings.PrinterIndex:=ImpLis;
            aQRepFor.QRLabel5.Caption:=nom_act;
            aQRepFor.Qrlabel29.caption:=Ms(282)+'Fórmula';
	    aQRepFor.Qrlabel3.caption:=Ms(61)+':';
            aQRepfor.Qrlabel4.caption:=Ms(197)+':';
	    aQRepFor.Qrlabel6.caption:= Ms(200)+' a Fabricar:';
	    aQRepFor.Qrlabel14.caption:=Ms(34);
            aQRepfor.Qrlabel1.caption:=Ms(49);
            aQRepfor.Qrlabel16.caption:=Ms(202);
            aQRepfor.Qrlabel11.caption:=Ms(465);
	    aQRepFor.Qrlabel17.caption:=Ms(200);
            aQRepFor.Qrlabel18.caption:=Ms(62);
     	    aQRepFor.Qrlabel19.caption:='% '+copy(Ms(200),1,4);
            aQRepfor.Qrlabel9.caption:=Ms(466);
            aQRepfor.Qrlabel10.caption:=Ms(290);
            aQRepfor.Qrlabel12.caption:='TOTAL '+Ms(200);
                   if printar then
                   begin
        	   aQRepfor.Print;
                   aQRepFor.free;
                   end
                   else
                   begin
                   aQRepFor.Preview;
	 	   aQRepFor.free;
                   application.ProcessMessages;
                   end;
         end
         else
         begin
	    aQRepBase:=TQRepBase.Create(nil);
	    aQRepBase.ReportTitle:=caption;
      	    aQRepBase.Qrlabel5.caption:=nom_act;
	    aQRepBase.Qrlabel3.caption:=uppercase(Ms(61))+':';
            aQRepBase.Qrlabel4.caption:=uppercase(Ms(197))+':';
	    aQRepBase.Qrlabel17.caption:=Edit3.Text;
	    aQRepBase.Qrlabel1.caption:=Edit4.Text;
	    aQRepBase.Qrlabel14.caption:=Ms(34);
	    aQRepBase.Qrlabel6.caption:=uppercase(Ms(200))+' A FABRICAR:';
	    aQRepBase.Qrlabel18.caption:=Edit5.Text;
      	    aQRepBase.Qrlabel19.caption:=Edit6.Text;
                   if printar then
                   begin
        	   aQRepBase.Print;
                   aQRepBase.free;
                   end
                   else
                   begin
                   aQRepBase.Preview;
	 	   aQRepBase.free;
                   application.ProcessMessages;
                   end;
         end;
end;



procedure TFrmLisFor.btnPantClick(Sender: TObject);
begin
ExecQuery(False);
end;


procedure TFrmLisFor.FormCreate(Sender: TObject);
var
i:Integer;
begin
Printer.Refresh;
  Bases.GTIPOIMP.first;
 for i:=0 to Printer.Printers.Count-1 do //Busca per nom
  if copy(trim(Printer.Printers.Strings[i]),1,10)=copy(trim(Bases.GTIPOIMP.fieldbyname('G_NOM').asString),1,10) then
  ImpLis:=i;

Label6.Caption :=Ms(61);
Label4.Caption :=Ms(200);

BtnBuscar.Datasource:= Dgeneral.DATAFOR;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(34));
BtnBuscar.Field := Dgeneral.FORCAB.Fields[1];
end;



procedure TFrmLisFor.FormClose(Sender: TObject; var Action: TCloseAction);
begin
Action:=caFree;
end;


procedure TFrmLisFor.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',#8]) then
key:=#0;
end;


procedure TFrmLisFor.PartidaKeyPress(Sender: TObject; var Key: Char);
begin
 if ord(key)=32 then
(Sender as TDBLookupComboBox).KeyValue:=0;
 key:=#0;
end;



procedure TFrmLisFor.Edit3KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9',DecimalSeparator,#8]) then
key:=#0;
end;


end.

