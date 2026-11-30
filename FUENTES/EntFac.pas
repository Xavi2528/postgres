unit EntFac;

interface

{$WARN UNIT_PLATFORM OFF}

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils,  Archiver, ArchiverRoot, CustExtractor,
  CustArchiver, FileCtrl, Variants;

type
  TFrmEntFac = class(TForm)
    Panel2: TPanel;
    Panel1: TPanel;
    BtnSAlir: TSpeedButton;
    btnOk: TSpeedButton;
    edPath: TEdit;
    OpenDialog1: TOpenDialog;
    BtnVer: TSpeedButton;
    TaulaOrigen: TTable;
    DataOrigen: TDataSource;
    Edit3: TEdit;
    Label7: TLabel;
    DataSource1: TDataSource;
    ARTMOD: TTable;
    EANMOD: TTable;
    DataSource2: TDataSource;
    Animate1: TAnimate;
    ComboGrup: TDBLookupComboBox;
    DBcai: TDBLookupComboBox;
    Label1: TLabel;
    Label2: TLabel;
    Label3: TLabel;
    Edit1: TEdit;
    BtnBarras: TSpeedButton;

    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnSAlirClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure BtnVerClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure Edit3KeyPress(Sender: TObject; var Key: Char);
    procedure BtnBarrasClick(Sender: TObject);
  private
    { Private declarations }
      Tlineas,Taula: TTable;
      camp:string;
   public
    { Public declarations }
 end;

var
   FrmEntFac: TFrmEntFac;

implementation

{$R *.DFM}
uses DataBases,Idiomas, DmGeneral,Ucrear, DmCompra, DmAlbara;



procedure TFrmEntFac.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmEntFac.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmAlbaran);
CierraData(DmCompras);
 Action := caFree;
end;



procedure TFrmEntFac.BtnSAlirClick(Sender: TObject);
begin
close;
end;


procedure TFrmEntFac.btnOkClick(Sender: TObject);
Var
num_lin,num_alb: integer;
pes,cta1,CodArt,iva_s,clave,art_Alb,serie:string;
bent,ideal,PVBEN,pv1,unic,univ,iva,quant:real;
Aviso,trobat,req:boolean;
begin
if (edpath.text='') or (missatge('Entrar Factura '+edPAth.text,Ms(105),application,mb_yesno +mb_iconquestion)<>6) then
Exit;

try
ARTMOD.Open;
EANMOD.Open;
except
missatge('No se puede abrir artículos/EAN',Ms(105),application,mb_ok+mb_iconinformation );
exit;
end;
Animate1.Active:=True;
num_lin:=1;
serie:='A';

     TaulaOrigen.Close;
     TaulaOrigen.TableName:= edPAth.text;
     Taulaorigen.Open;

             Dmalbaran.MaxIvas.clear;
      		Bases.Gserie.Refresh;
                Bases.Gserie.locate( 'G_cod', serie,[]);
                Bases.Gserie.edit;
	            num_alb:=Bases.Gserie.Fieldbyname('G_FC').asInteger+1;
                Bases.Gserie.Fieldbyname('G_FC').asInteger:=num_alb;
                Bases.Gserie.Post;

        Clave:= serie + inttostr(num_alb);

             Taula.append;
             Taula.FieldByName('ALB_NUM').asInteger:= num_alb;
             Taula.FieldByName('alb_SERIE').asstring:=serie;
             Taula.FieldByName('alb_clave').asstring:=clave;
             Taula.FieldByName('alb_cli').AsString := edit3.Text;
             Taula.FieldByName('alb_fec').AsString := datetostr(date);
             Taula.FieldByName('ALB_VEH').AsString := floattostr(strtofloat(copy(Taulaorigen.fieldbyname('FIELD1').asstring,7,10)));
             Taula.FieldByName('ALB_PAGO').AssTring:= dGeneral.proveed.FieldByName('CLI_FOR').asstring;

                  Dgeneral.PROVEED.Locate('G_COD',Edit3.text,[]);
              req:=dGeneral.proveed.FieldByName('G_REQ').asboolean;

             Taula.FieldByName('ALB_RE').Asboolean:=req;
             Taula.FieldByName('ALB_CEN').AsString:=dGeneral.proveed.Fieldbyname('CLI_CEN').asstring;
                                           //F.fra
                art_alb:=copy(Taulaorigen.fieldbyname('FIELD1').asstring,17,6);
            Taula.FieldByName('ALB_FECF').AsString :=copy(art_alb,5,2)+'/'+copy(art_alb,3,2)+'/'+copy(art_alb,1,2);

            Taula.post;

      while not Taulaorigen.eof do
      begin
                Tlineas.append;
                Tlineas.FieldByName('LIN_DOC').Asinteger:= num_alb;
                Tlineas.FieldByName('LIN_SERIE').AsString := serie;
                Tlineas.FieldByName('LIN_CLAVE').AsString := clave;
                Tlineas.FieldByName('LIN_NUM').AsInteger := num_lin;
                Tlineas.FieldByName('LIN_FEC').AsString := datetostr(date);

      art_alb:=floattostr(strtofloat(copy(Taulaorigen.fieldbyname('FIELD1').asstring,23,8)));
      iva_s:=floattostr(strtofloat(copy(Taulaorigen.fieldbyname('FIELD1').asstring,70,2)));

          if not (dGeneral.Artprov.locate('art_cfab'+';'+'art_prov',vararrayof([art_alb,Edit3.Text]),[])) then
          begin             //lo da de alta
          trobat:=False;
                ARTMOD.first;
           while not (ARTMOD.eof) and not (trobat) do
           begin
             if floattostr(strtofloat(copy(ARTMOD.fieldbyname('FIELD1').asstring,1,8)))=art_alb then
             trobat:=True
             else
             ARTMOD.Next;
           end;
                 dGeneral.ARTICULO.last;
                 art_alb:=INTTOSTR(dGeneral.ARTICULO.fieldbyname('ART_COD').asinteger+1);

          dGeneral.ARTICULO.append;
          dGeneral.ARTICULO.fieldbyname('ART_COD').asstring:= art_Alb;
          dGeneral.ARTICULO.fieldbyname('ART_CODP').asstring:= art_Alb;
          dGeneral.ARTICULO.fieldbyname('art_enva').asstring:=art_alb;

            if trobat then
            dgeneral.ARTICULO.fieldbyname('ART_DES').asstring:= copy(ARTMOD.fieldbyname('FIELD1').asstring,9,40)
            else
            dgeneral.ARTICULO.fieldbyname('ART_DES').asstring:='INEXISTENTE';

          dGeneral.ARTICULO.fieldbyname('ART_TIP').asBoolean:= True;
          dGeneral.ARTICULO.fieldbyname('ART_TIPC').asBoolean:= True;
          dGeneral.ARTICULO.fieldbyname('ART_TIE').asBoolean:= True;
          dGeneral.ARTICULO.fieldbyname('art_gru').asstring:=ComboGrup.KeyValue;
          dGeneral.ARTICULO.fieldbyname('art_prod').asstring:=Dgeneral.GProd.Fields[0].asString;
          dGeneral.ARTICULO.fieldbyname('art_tpv').asstring:=DbCai.KeyValue;

           pes:= copy(Taulaorigen.fieldbyname('FIELD1').asstring,40,7);
                   pes:=copy(pes,1,4)+Decimalseparator+copy(pes,5,2);
                  pes:= floattostr (strtofloat(pes));
        if (pes<>'0') and (pes<>'') then
        dGeneral.ARTICULO.fieldbyname('art_pes').asboolean:=True;

                Bases.TIVA.Locate('TPCI',iva_s,[]);
          dGeneral.ARTICULO.fieldbyname('art_iva').asstring:=Bases.Tiva.fieldbyname('G_COD').asString;
          dGeneral.ARTICULO.post;

          dGeneral.Artprov.append;
          dGeneral.Artprov.fieldbyname('ART_FEC').asstring:= Taula.FieldByName('ALB_FECF').AsString;
          dGeneral.Artprov.fieldbyname('ART_COD').asstring:=art_alb;
          dGeneral.Artprov.fieldbyname('art_num').asInteger:=  1;
          dGeneral.Artprov.fieldbyname('art_UC').asInteger:=  1;
          dGeneral.Artprov.fieldbyname('ART_UV').asInteger:=  1;
          dGeneral.Artprov.fieldbyname('ART_PROV').asstring:=edit3.text;
          dGeneral.Artprov.fieldbyname('ART_CFAB').asstring:=floattostr(strtofloat(copy(Taulaorigen.fieldbyname('FIELD1').asstring,23,8)));
          dGeneral.Artprov.fieldbyname('ART_POB').asstring:=edit3.text;
          dGeneral.Artprov.fieldbyname('ART_CENV').asstring:=floattostr(strtofloat(copy(Taulaorigen.fieldbyname('FIELD1').asstring,35,4)));
          dGeneral.Artprov.fieldbyname('art_AL').asstring:= datetostr(date);
          dGeneral.Artprov.post;

              dGeneral.ARTNOMT.First;
          dGeneral.ARTPREU.append;
          dGeneral.ARTPREU.fieldbyname('ART_COD').asstring:=art_alb;
          dGeneral.ARTPREU.fieldbyname('ART_TAR').asstring:= dGeneral.ARTNOMT.fieldbyname('G_COD').AsString;
          dgeneral.ARTPREU.fieldbyname('BEN').asstring:=edit1.text;
          dGeneral.ARTPREU.post;
          end;

          Tlineas.FieldByName('LIN_ART').AsString :=dGeneral.Artprov.fieldbyname('ART_COD').asstring;
          Tlineas.Fieldbyname('LIN_NUMC').AsString:=dGeneral.Artprov.Fieldbyname('ART_NUM').asstring;
          Tlineas.FieldByName('LIN_UNI').AsString := floattostr(strtofloat(copy(Taulaorigen.fieldbyname('FIELD1').asstring,31,4)));
          Tlineas.FieldByName('LIN_ENV').AsString := floattostr(strtofloat(copy(Taulaorigen.fieldbyname('FIELD1').asstring,35,4)));

                // hi ha PES
                    art_Alb:= copy(Taulaorigen.fieldbyname('FIELD1').asstring,40,7);
                   art_alb:=copy(art_Alb,1,4)+Decimalseparator+copy(art_alb,5,2);
                  art_alb:= floattostr (strtofloat(art_alb));
          Tlineas.FieldByName('LIN_CAN').AsString := art_alb;

          if (Tlineas.FieldByName('LIN_CAN').AsString='0') then
          begin
                quant:= Tlineas.FieldByName('LIN_UNI').Asfloat*Tlineas.FieldByName('LIN_ENV').Asfloat;
          Tlineas.FieldByName('LIN_CAN').AsString :=FormatNum(2,floattostr(quant),3,9);
          end;

            art_Alb:= copy(Taulaorigen.fieldbyname('FIELD1').asstring,47,8);  //Preu
                   art_alb:=copy(art_Alb,1,5)+Decimalseparator+copy(art_alb,6,2);
                  art_alb:= floattostr (strtofloat(art_alb));

          Tlineas.FieldByName('LIN_PRE').AsString := art_alb;

      quant:=Tlineas.FieldByName('LIN_CAN').AsFloat* Tlineas.FieldByName('LIN_PRE').Asfloat; { Cant* PVP }
          Tlineas.FieldByName('LIN_IMP').AsString:=FormatNum(7,Floattostr(quant),2,12);

          Tlineas.FieldByName('LIN_IVA').AsString :=iva_s;
          Tlineas.post;
             INC(num_lin);
               Dmalbaran.calcularTotal(Tlineas);
       Taulaorigen.next;
      end;

     Taula.Locate('ALB_NUM',num_alb,[]);
  Dmalbaran.GrabarCabecera(0,Taula,False,Req);

          //Control preus
 aviso:=False;

Tlineas.Locate('LIN_CLAVE',Clave,[]);
   while (not(Tlineas.eof)) and (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave) do
   begin
   CodArt:=Tlineas.FieldByName('LIN_ART').AsString;
   iva:=Tlineas.FieldByName('LIN_IVA').AsFloat;

    try
       { Càlculs cost Compra i Beneficis }
           if (Tlineas.FieldByName('LIN_IMP').AsFloat<>0)
             and (CodArt<>'') and (dGeneral.Artprov.locate('art_cod'+';'+'art_num'+';'+'art_prov',vararrayof([CodArt,Tlineas.FieldByName('LIN_NUMC').AsString,Edit3.Text ]),[])) then
           begin
           unic:= dGeneral.Artprov.fieldbyname('ART_UC').asFloat;
           univ:= dGeneral.Artprov.fieldbyname('ART_UV').asfloat;

           pv1:= Tlineas.FieldByName('LIN_IMP').AsFloat;

           if req then      { Si té R.Eq. suma IVA+ R.EQ }
           begin
      	   pv1:=  pv1+ (pv1 * ( Tlineas.FieldByName('LIN_IVA').AsFloat/100));
               Bases.TIVA.Locate('TPCI',iva,[]);
           pv1:= pv1+ (pv1 * ( Bases.TIVA.fieldByName('TPCR').asfloat/100));
           end;

         unic:= unic* (pv1/Tlineas.FieldByName('LIN_CAN').AsFloat);
            unic:=  strtofloat( FloattostrF(unic,fffixed,12,5));
         univ:= univ* (pv1/Tlineas.FieldByName('LIN_CAN').AsFloat);
            univ:=  strtofloat( FloattostrF(univ,fffixed,12,5));

            //SUMA EL PUNT VERD
          unic:= unic+ Tlineas.FieldByName('LIN_PV').AsFloat;
          univ:= univ+ Tlineas.FieldByName('LIN_PV').AsFloat;

          dgeneral.ARTICULO.locate('ART_COD',CodArt,[]);  //Graba cost ANTERIOR
               dgeneral.ARTICULO.edit;
          dgeneral.ARTICULO.fieldbyname('ART_PCOM1').asstring:=dgeneral.ARTICULO.fieldbyname('ART_PCOM').asstring;
          dgeneral.ARTICULO.fieldbyname('ART_COS1').asstring:=dgeneral.ARTICULO.fieldbyname('ART_COS').asstring;
          dgeneral.ARTICULO.fieldbyname('ART_REQ').asboolean:=req;

                           { Graba cost ACTUAL A L'ARTICLE }
          dgeneral.ARTICULO.fieldbyname('ART_PCOM').asfloat:=unic;
          dgeneral.ARTICULO.fieldbyname('ART_COS').asfloat:=univ;
          dgeneral.ARTICULO.post;


          if dGeneral.Artprov.locate('art_cod'+';'+'art_num',vararrayof([CodArt,Tlineas.Fieldbyname('LIN_NUMC').AsString]),[]) then
          begin
          dGeneral.Artprov.edit;
          dGeneral.Artprov.fieldbyname('ART_COS').asfloat:=unic;
          dGeneral.Artprov.fieldbyname('ART_EN').asfloat:=Tlineas.FieldByName('LIN_PRE').AsFloat;
          dGeneral.Artprov.fieldbyname('ART_CAN').asfloat:=Tlineas.FieldByName('LIN_CAN').AsFloat;
          dGeneral.Artprov.post;
          end;

            // Fa el recàlcul Formules benefici per a les Tarifes DE VENDA
       if (dgeneral.ARTICULO.fieldbyname('ART_TIP').AsBoolean=True) then
       begin
             Dgeneral.ARTPREU.locate('ART_COD',codArt,[]);
         while not(Dgeneral.ARTPREU.EOF) and (Dgeneral.ARTPREU.fieldbyname('ART_COD').asstring=codArt) do
         begin
         Dgeneral.ARTPREU.edit;

                              // Calcul per extreure el benefici quan BENEFICIO =0
                if (Dgeneral.ARTPREU.fieldbyname('PV'+camp).asfloat<>0)
                   and (dgeneral.ARTPREU.fieldbyname('BEN').asfloat=0) then
                begin
                     if not req then   { PREU AMB IVA }
                     PVBEN:=  univ + (univ * ( Tlineas.FieldByName('LIN_IVA').AsFloat/100))
                     else
                     PVBEN:= univ;

                PVBEN:= strtofloat( FloattostrF(PVBEN,fffixed,10,5));
                PVBEN:= 100 - (( PVBEN *100) / (dgeneral.ARTPREU.fieldbyname('PV'+camp).asfloat));
                dgeneral.ARTPREU.fieldbyname('BEN').asString:= FloattostrF(PVBEN,fffixed,10,2);
                end;

                ideal:=0;             // Calcul Preu ideal
                    if dgeneral.ARTPREU.fieldbyname('BEN').asfloat<>0 then
                    ideal:= ( (univ) /(100-dgeneral.ARTPREU.fieldbyname('BEN').asfloat)*100); {Ben.}
                ideal:= strtofloat( FloattostrF(ideal,fffixed,12,5));

                  dgeneral.ARTPREU.FieldByName('PVis').Asfloat:=ideal;

                         // Si te tarifa sin iva=0 col.loca el PVP ideal al PVP SENSE IVA
                  if (dgeneral.ARTPREU.fieldbyname('PV'+camp+'s').asfloat=0)
                     and (dgeneral.ARTPREU.fieldbyname('BEN').asfloat<>0) then
                  begin
                      if req then    // Treu l'iva per rellenar la tar.
                      begin
                        pv1:= ((ideal)/(100+iva))*100;
                      dgeneral.ARTPREU.fieldbyname('PV'+camp+'s').asString:=FloattostrF(pv1,fffixed,12,2);
                      end
                      else
                      dgeneral.ARTPREU.fieldbyname('PV'+camp+'s').asFloat:=ideal;
                  end;

                       if not req then      { PREU AMB IVA }
                       ideal:=  ideal+ (ideal * ( Tlineas.FieldByName('LIN_IVA').AsFloat/100));
                   ideal:=  strtofloat( FloattostrF(ideal,fffixed,12,2));

                  dgeneral.ARTPREU.FieldByName('PVi').AsFloat:=ideal;

                  // Si te % i tarifa =0 col.loca el PVP ideal A LA TARIFA AMB IVA
                  if (dgeneral.ARTPREU.fieldbyname('PV'+camp).asFloat=0)
                     and (dgeneral.ARTPREU.fieldbyname('BEN').asfloat<>0) then
                  dgeneral.ARTPREU.fieldbyname('PV'+camp).asFloat:= ideal;

                Dgeneral.ARTPREU.FieldByName('DIF').AsString:= FloattostrF( ( dgeneral.ARTPREU.fieldbyname('PV'+camp).asFloat -ideal),fffixed,12,2);

                      bent:= univ;
                if  not Req then      { Si no té R.Eq. suma  cost venta + IVA }
                bent:= bent+ ( bent * ( Tlineas.FieldByName('LIN_IVA').AsFloat/100));
                    bent:= strtofloat( FloattostrF( bent,fffixed,12,2));

                Dgeneral.ARTPREU.FieldByName('BENT').Asstring:= FloattostrF( (dgeneral.ARTPREU.fieldbyname('PV'+camp).asFloat-bent),fffixed,12,2);
                Dgeneral.ARTPREU.post;

          Dgeneral.ARTPREU.next;
         end;
      end;
                                     //INCIDENCIES   AVISOS
            if (dgeneral.ARTICULO.fieldbyname('ART_TIP').AsBoolean=True) then //Articles Venda
            begin
            num_lin:=0;
            cta1:='NORMAL';
            dgeneral.ARTPREU.locate('ART_COD',CodArt,[]);

              while not(Dgeneral.ARTPREU.EOF) and (Dgeneral.ARTPREU.fieldbyname('ART_COD').asstring=codArt) do
              begin
                 if (dgeneral.ARTPREU.FieldByName('DIF').Asfloat<0)
                     or (dgeneral.ARTPREU.fieldbyname('BEN').asfloat<0) then
                 begin
                 INC(num_lin);
                 aviso:=True;
                 end;

                  if (dgeneral.ARTPREU.FieldByName('PV'+camp).Asfloat<>0)
                     and (dgeneral.ARTPREU.FieldByName('PV'+camp).Asfloat<dgeneral.ARTICULO.FieldByName('ART_COS').Asfloat) then
                  cta1:='ALTA';

                dgeneral.ARTPREU.next;
              end;
                       if num_lin>0 then
                       begin
                           if not dgeneral.ALBMI.locate('LIN_ART',CodArt,[]) then
                           dgeneral.ALBMI.append
                           else
                           dgeneral.ALBMI.edit;
                       dgeneral.ALBMI.FieldByName('LIN_CLAVE').asstring:=clave;
                       dgeneral.ALBMI.FieldByName('LIN_FEC').asstring:=datetostr(date);
                       dgeneral.ALBMI.FieldByName('LIN_ART').asstring:=CodArt;
                       dgeneral.ALBMI.FieldByName('LIN_CAN').asfloat:=num_lin;
                       dgeneral.ALBMI.FieldByName('LIN_IN').asString:=Cta1;
                       dgeneral.ALBMI.Post;
                       end;    // hay incidencia
             end;  //ART_TIP

        end;

      except
      end;
       Tlineas.Next;
   end;

Animate1.Active:=False;

       if aviso then
       Missatge(Ms(503),Ms(321),Application,mb_iconstop);

Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconInformation);
end;


procedure TFrmEntFac.BtnVerClick(Sender: TObject);
begin
 if OpenDialog1.Execute then
 edpath.text:= OpenDialog1.FileName
end;

procedure TFrmEntFac.FormCreate(Sender: TObject);
begin
AbreData( TDMalbaran,DMAlbaran);  {No tocar}
AbreData( TDMcompras,DMCompras);
Tlineas:= Dmcompras.ALBML;
TAULA:=Dmcompras.ALBMC;
ComboGrup.KeyValue:= Dgeneral.GART.fieldbyname('G_COD').AsInteger;
DBCai.KeyValue:= Dgeneral.GCAJA.fieldbyname('G_COD').AsInteger;
 camp:=BuscaTarAct(datetostr(date));
end;


procedure TFrmEntFac.Edit3KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmEntFac.BtnBarrasClick(Sender: TObject);
var
barras,art_alb:string;
begin
if missatge('Revisar C.Barras ?',Ms(105),application,mb_yesno +mb_iconquestion)<>6 then
Exit;
     Dgeneral.ARTIBAR.open;
     TaulaOrigen.Close;
     TaulaOrigen.TableName:= EANMOD.TableName;
     Taulaorigen.Open;

          Taulaorigen.First;
       while not Taulaorigen.eof do
       begin
       art_alb:=floattostr(strtofloat(copy(Taulaorigen.fieldbyname('FIELD1').asstring,1,8)));

          if (art_Alb<>'') and (Dgeneral.ARTICULO.Locate('ART_COD',art_alb,[])) then
          begin
          barras:=copy(Taulaorigen.fieldbyname('FIELD1').asstring,9,13);

                    if (Dgeneral.ARTICULO.fieldbyname('ART_BAR').asstring <> barras)
                          and (Dgeneral.ARTICULO.fieldbyname('ART_BAR').asstring<>'') then
                    begin
                      if not Dgeneral.ARTIBAR.locate('ART_COD'+';'+'ART_DES',Vararrayof([art_Alb,Barras]),[]) then
                      begin
                      Dgeneral.ARTIBAR.append;
                      Dgeneral.ARTIBAR.fieldbyname('ART_COD').asstring:=art_Alb;
                      Dgeneral.ARTIBAR.fieldbyname('ART_DES').asstring:=barras;
                      Dgeneral.ARTIBAR.fieldbyname('ART_Can').asstring:='1';
                      Dgeneral.ARTIBAR.post;
                      end;
                    end
                    else
                    begin
                    Dgeneral.ARTICULO.edit;
                    Dgeneral.ARTICULO.fieldbyname('ART_BAR').asstring:=barras;
                    Dgeneral.ARTICULO.post;
                    end;
           end;
        Taulaorigen.next;
       end;
Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconInformation);
end;





end.
