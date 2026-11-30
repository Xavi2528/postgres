
unit ArtCopi;

interface

uses
  Windows, Messages, SysUtils, Classes, buscar1, Buttons, Dbnum, StdCtrls,
  Mask, DBCtrls, DBEditConta, Controls, ExtCtrls, Forms,variants;

type
  TFrmArtCopi = class(TForm)
    Panel2: TPanel;
    Label6: TLabel;
    Label7: TLabel;
    Panel3: TPanel;
    BtnSalir: TSpeedButton;
    btnBuscar: Tbuscar1;
    Label1: TLabel;
    DBEditConta1: TDBEditConta;
    btnOk: TSpeedButton;
    Edit3: TEdit;
    Edit4: TEdit;
    Panel1: TPanel;
    Edit2: TEdit;
    Edit11: TEdit;
    Label40: TLabel;
    Label2: TLabel;
    procedure FormActivate(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure BtnSalirClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure btnBuscarClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure Edit11KeyPress(Sender: TObject; var Key: Char);
    procedure Edit3Exit(Sender: TObject);
    procedure Edit11Exit(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
   creaArt:boolean;
  end;

var
  FrmArtCopi: TFrmArtCopi;

implementation

uses Idiomas,Utils,DmGeneral, DmArticulo, DataBases, Ucrear;

{$R *.DFM}


procedure TFrmArtCopi.FormActivate(Sender: TObject);
begin
Label40.Caption := Ms(0);
caption:='Copiar '+Ms(101);
end;


procedure TFrmArtCopi.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
  if (key = #27) then
  close;
end;


procedure TFrmArtCopi.BtnSalirClick(Sender: TObject);
begin
close;
end;


procedure TFrmArtCopi.FormCreate(Sender: TObject);
begin
Label2.caption:='';
BtnBuscar.Camps.Clear;
BtnBuscar.Datasource:=dGeneral.DataArt;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+2 '+Ms(34));
BtnBuscar.Field := dgeneral.articulo.Fields[2];
end;


procedure TFrmArtCopi.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
 btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmArtCopi.btnBuscarClick(Sender: TObject);
begin
 btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmArtCopi.btnOkClick(Sender: TObject);
Var
I:integer;
tiva,nom_camp:string;
modi:boolean;
Pvin,ideal:real;
begin
modi:=False;

 if (Edit11.Text='') OR (Edit2.text='') then
 Exit;

 if (Darticulo.ARTICULO.Locate('ART_COD',Edit11.Text,[])) then  //ya existe, modifica
 begin
  if missatge( Edit2.text+' Modificar ?',Ms(105),application,mb_yesno +mb_iconquestion)<>6 then
  Exit;
 modi:=True;
 end;

 if (Edit3.Text='') or not (Dgeneral.ARTICULO.Locate('ART_COD',Edit3.Text,[])) then //Copiar del
 begin
 Missatge(Edit3.text+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconstop);
 Exit;
 end;
       creaArt:=True;
 if modi then
 DArticulo.ARTICULO.edit
 else
 DArticulo.ARTICULO.append;

    for I:=0 to Dgeneral.ARTICULO.FieldCount-1 do
     begin
        nom_camp:=uppercase(Dgeneral.ARTICULO.Fields[I].FieldName);
        if nom_camp='ART_COD' then
        DArticulo.ARTICULO.Fieldbyname('ART_COD').asstring:= edit11.Text
        else
        if (uppercase(nom_camp)<>'ART_PCOM') and (uppercase(nom_camp)<>'ART_COS')
          and (uppercase(nom_camp)<>'ART_BAR') and (uppercase(nom_camp)<>'ART_ENVA')
          and (uppercase(nom_camp)<>'ART_PCOM1') and (uppercase(nom_camp)<>'ART_COS1')
           and (uppercase(nom_camp)<>'ART_REQ') then
        DArticulo.ARTICULO.fieldbyname(nom_camp).asstring:=Dgeneral.ARTICULO.Fields[I].asstring;
     end;

 DArticulo.ARTICULO.Fieldbyname('ART_ENVA').asstring:= edit11.Text;
 DArticulo.ARTICULO.Fieldbyname('ART_CODP').asstring:= edit11.Text;
 DArticulo.ARTICULO.Fieldbyname('ART_DES').asstring:= edit2.Text;
 DArticulo.ARTICULO.Post;

 if modi then
 begin
   while dgeneral.ARTPREU.Locate('ART_COD',Edit11.text,[]) do
   dgeneral.ARTPREU.delete;
 end;

 Bases.queryCli.close;               //Tarifes
 Bases.queryCli.sql.clear;
 Bases.QueryCli.sql.add('SELECT * FROM ARTPREU');
 Bases.QueryCli.sql.add('WHERE (ART_COD= '''+edit3.text+''')');
 Bases.QueryCli.open;
 while not Bases.QueryCli.eof do
 begin
 Dgeneral.ARTPREU.append;
    for I:=0 to Dgeneral.ARTPREU.FieldCount-1 do
    begin
     nom_camp:=uppercase(Dgeneral.ARTPREU.Fields[I].FieldName);
        if nom_camp='ART_COD' then
        Dgeneral.ARTPREU.Fieldbyname('ART_COD').asstring:= edit11.Text
        else
        Dgeneral.ARTPREU.fieldbyname(nom_camp).asstring:=Bases.QueryCli.Fields[I].asstring;
    end;

     Dgeneral.ARTICULO.Locate('ART_COD',Edit11.Text,[]);    // Calcul Preu ideal
     PvIn:=0;
     if (dgeneral.ARTPREU.fieldbyname('BEN').asfloat<>0)
           and (dgeneral.ARTICULO.fieldbyname('ART_COS').asfloat<>0) then
     try
     ideal:= ( (dgeneral.ARTICULO.fieldbyname('ART_COS').asfloat) /(100-dgeneral.ARTPREU.fieldbyname('BEN').asfloat)*100);
     ideal:= strtofloat( FloattostrF(ideal,fffixed,12,5));

     dgeneral.ARTPREU.FieldByName('PV'+BuscaTarAct(datetostr(date))+'S').Asfloat:=ideal;

     tiva:= dgeneral.ARTICULO.fieldbyname('ART_IVA').asstring;

         if  Dgeneral.ARTICULO.fieldbyname('ART_REQ').asboolean then      { EL PREU IDEAL = PREU AMB IVA }
         PvIn:= ideal
         else
       	    if (tiva<>'') and (Bases.TIVA.Locate('G_Cod',tiva,[]) ) then    { Preu ideal + càlcul d'IVA }
	    begin
            PvIn:= ideal * (Bases.TIVA.fieldbyname('tpci').asfloat /100);
            PvIn:= PvIn + dgeneral.ARTPREU.FieldByName('PV'+BuscaTarAct(datetostr(date))+'S').Asfloat;
            end;
     Dgeneral.ARTPREU.fieldbyname('pvi').asstring:=FloattostrF(PvIn,fffixed,12,2);
     Dgeneral.ARTPREU.fieldbyname('pv'+BuscaTarAct(datetostr(date))).asstring:=FloattostrF(Pvin,fffixed,12,2);
     except
     end;

 Dgeneral.ARTPREU.post;
  Bases.QueryCli.next;
 end;

 Bases.queryCli.close;               //COPIA EL PRIMER PROVEIDOR
 Bases.queryCli.sql.clear;
 Bases.QueryCli.sql.add('SELECT * FROM ARTPROV WHERE (ART_COD= '''+edit3.text+''')');
 Bases.QueryCli.sql.add('ORDER BY ART_NUM');
 Bases.QueryCli.open;
if not Bases.QueryCli.eof then
begin
 if not dgeneral.ARTPROV.Locate('ART_COD',Edit11.text,[]) then
 begin
 dgeneral.ARTPROV.Append;
    for I:=0 to dgeneral.ARTPROV.FieldCount-1 do
    begin
     nom_camp:=uppercase(dgeneral.ARTPROV.Fields[I].FieldName);
        if nom_camp='ART_COD' then
        dgeneral.ARTPROV.Fieldbyname('ART_COD').asstring:= edit11.Text
        else
        if (nom_camp<>'ART_FEC') and (nom_camp<>'ART_CAN') and (nom_camp<>'ART_COS')
          and (nom_camp<>'ART_DTO') and (nom_camp<>'ART_PP') and (nom_camp<>'ART_EN') then
        dgeneral.ARTPROV.fieldbyname(nom_camp).asstring:=Bases.QueryCli.Fields[I].asstring;
    end;
 dgeneral.ARTPROV.Fieldbyname('ART_al').asstring:=datetostr(date);
 dgeneral.ARTPROV.Fieldbyname('ART_CFAB').asstring:='';
 dgeneral.ARTPROV.Fieldbyname('ART_DES').asstring:= edit2.Text;
 dgeneral.ARTprov.post;
 end
 else
 begin
 dgeneral.ARTPROV.Locate('ART_COD',Edit11.text,[]);
 nom_camp:=dgeneral.ARTprov.fieldbyname('art_prov').asString;

    if (nom_camp<>'') and (Bases.QueryCli.locate('ART_PROV'+';'+'ART_COD',vararrayof([nom_camp,Edit3.Text]),[])) then
    begin
    dgeneral.ARTPROV.edit;
    dgeneral.ARTprov.fieldbyname('art_cta').asString:=Bases.QueryCli.fieldbyname('ART_CTA').asstring;
    dgeneral.ARTprov.fieldbyname('art_va').asString:=Bases.QueryCli.fieldbyname('ART_VA').asstring;
    dgeneral.ARTprov.fieldbyname('art_UC').asString:=Bases.QueryCli.fieldbyname('ART_UC').asstring;
    dgeneral.ARTprov.fieldbyname('art_UV').asString:=Bases.QueryCli.fieldbyname('ART_UV').asstring;
    dgeneral.ARTprov.fieldbyname('ART_MU').asString:=Bases.QueryCli.fieldbyname('ART_MU').asstring;
    dgeneral.ARTprov.post;
    end;
 end;
end;

 Bases.queryCli.close;               //CC CLIENTE
 Bases.queryCli.sql.clear;
 Bases.QueryCli.sql.add('SELECT * FROM ARTCLI');
 Bases.QueryCli.sql.add('WHERE (ART_COD= '''+edit3.text+''')');
 Bases.QueryCli.open;
 while not(Bases.QueryCli.EOF) do
 begin
 Dgeneral.ARTCLI.append;
    for I:=0 to Dgeneral.ARTCLI.FieldCount-1 do
    begin
     nom_camp:=uppercase(Dgeneral.ARTCLI.Fields[I].FieldName);
        if nom_camp='ART_COD' then
        Dgeneral.ARTCLI.Fieldbyname('ART_COD').asstring:= edit11.Text
        else
        Dgeneral.ARTCLI.fieldbyname(nom_camp).asstring:=Bases.QueryCli.Fields[I].asstring;
    end;
 Dgeneral.ARTCLI.post;
 Bases.QueryCli.next;
 end;
        close;
end;


procedure TFrmArtCopi.Edit11KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmArtCopi.Edit3Exit(Sender: TObject);
begin
 if (Edit3.Text<>'') and (Dgeneral.ARTICULO.Locate('ART_COD',Edit3.Text,[])) then
 Edit4.Text:=Dgeneral.ARTICULO.Fieldbyname('ART_des').asstring;
end;


procedure TFrmArtCopi.Edit11Exit(Sender: TObject);
begin
Edit2.Text:='';
Label2.caption:='ALTA '+' '+ms(500)+' '+MS(94);
 if (Edit11.Text<>'') and (Dgeneral.ARTICULO.Locate('ART_COD',Edit11.Text,[])) then
 Begin
 Edit2.Text:=Dgeneral.ARTICULO.Fieldbyname('ART_des').asstring;
 Label2.caption:='MODIFICAR '+MS(94);
 end;
end;


end.
