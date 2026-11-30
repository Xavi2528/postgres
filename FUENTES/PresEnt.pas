unit PresEnt;

interface

uses
  Windows, Messages, StdCtrls, Buttons, Controls, Classes, ExtCtrls, Forms,
  SysUtils, Variants;

  type
  TFrmPres = class(TForm)
    Panel2: TPanel;
    btnaceptar: TBitBtn;
    BtnSalir: TBitBtn;
    Label10: TLabel;
    Label1: TLabel;
    Label2: TLabel;
    Label3: TLabel;
    procedure FormCreate(Sender: TObject);
    procedure FormActivate(Sender: TObject);
    procedure btnaceptarClick(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
    CajPres:String;
  end;

var
  FrmPres: TFrmPres;

implementation

{$R *.DFM}
uses Idiomas, DataBases, ArtTexte, DmGeneral, DGenCen;


procedure TFrmPres.FormCreate(Sender: TObject);
begin
Btnsalir.caption:=Ms(7);
end;



procedure TFrmPres.FormActivate(Sender: TObject);
begin
label2.caption:=Dgeneral.trabajador.fieldbyname('G_DES').asstring;
label1.caption:='HOLA';
label10.Caption:=datetostr(date)+' '+Ms(24+DayofWeek(date));

 if Dgeneral.trabajador.fieldbyname('G_ACT').asBoolean=True then
 begin           {si ya esta activo, es una salida }
 label3.caption:= uppercase(Ms(365));
 label1.caption:=Ms(629);
 end
 else
 label3.caption:='ENTRADA';
end;




procedure TFrmPres.btnaceptarClick(Sender: TObject);
begin
   if (Dgeneral.trabajador.fieldbyname('G_ACT').asBoolean=False) then  // g_act (activo) = False
   begin                                                        // Es una Entrada
   Dgeneral.trabajador.edit;
   Dgeneral.trabajador.fieldbyname('G_FEC').asstring:=datetostr(date);
   Dgeneral.trabajador.fieldbyname('G_HORE').AsDateTime:=Time;
   Dgeneral.trabajador.Post;
   end
   else                // Es una Salida
   begin
      if Dgeneral.trabajador.fieldbyname('G_FEC').asstring<>'' then
      try
      DgeneraC.PRESENCIA.Refresh;               //Lo pasa todo a presencia
      DgeneraC.PRESENCIA.append;
      DgeneraC.PRESENCIA.fieldbyname('G_COD').asstring:=Dgeneral.trabajador.fieldbyname('G_COD').asstring;
      DgeneraC.PRESENCIA.fieldbyname('G_DES').asstring:=Label2.caption;
     DgeneraC.PRESENCIA.fieldbyname('G_FEC').asstring:=Dgeneral.trabajador.fieldbyname('G_FEC').asstring;
     DgeneraC.PRESENCIA.fieldbyname('G_HORE').asstring:=Dgeneral.trabajador.fieldbyname('G_HORE').asstring;
     DgeneraC.PRESENCIA.fieldbyname('G_HORS').AsDateTime:=Time;
     DgeneraC.PRESENCIA.post;
      except
      end;
   end;

         { Activa o desactiva el Cajero }
      Dgeneral.trabajador.edit;
     Dgeneral.trabajador.fieldbyname('G_ACT').asBoolean:= not(Dgeneral.trabajador.fieldbyname('G_ACT').asBoolean);
     Dgeneral.trabajador.FieldByName('G_MEN').AsString:='';
     Dgeneral.trabajador.Post;
        {El caixer actiu ha fet una sortida}
      if (Dgeneral.trabajador.fieldbyname('G_ACT').asBoolean=False) and (cajPres=CajGen) then
      CajGen:='';
end;




end.
