unit EntFac1;

interface

{$WARN UNIT_PLATFORM OFF}

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids,utils,  Archiver, ArchiverRoot, CustExtractor,
  CustArchiver, FileCtrl, Variants, buscar1, EditConta;

type
  TFrmEntFac1 = class(TForm)
    Panel2: TPanel;
    edPath: TEdit;
    TaulaOrigen: TTable;
    DataOrigen: TDataSource;
    Edit3: TEdit;
    Label7: TLabel;
    DataSource1: TDataSource;
    CABECERA: TTable;
    LINEAS: TTable;
    DataSource2: TDataSource;
    Animate1: TAnimate;
    Serie: TDBLookupComboBox;
    Label13: TLabel;
    Label1: TLabel;
    Edit2: TEdit;
    Label2: TLabel;
    Edit1: TEdit;
    Edit4: TEdit;
    FileListBox1: TFileListBox;
    Label3: TLabel;
    BoxM: TCheckBox;
    Panel1: TPanel;
    BtnSAlir: TSpeedButton;
    btnOk: TSpeedButton;
    Edit5: TEdit;
    Label4: TLabel;
    Label5: TLabel;
    QueryCli: TQuery;
    DSCli: TDataSource;
    BtnVer: TSpeedButton;

    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure BtnSAlirClick(Sender: TObject);
    procedure btnOkClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure Edit3KeyPress(Sender: TObject; var Key: Char);
    procedure BtnVerClick(Sender: TObject);
  private
    { Private declarations }
      Tlineas,Taula: TTable;
       codi,camp:string;
   public
    { Public declarations }
 end;

var
   FrmEntFac1: TFrmEntFac1;

implementation

{$R *.DFM}
uses DataBases,Idiomas, DmGeneral,Ucrear, DmCompra, DmAlbara, CodiCen,
  GridProv;



procedure TFrmEntFac1.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);
if (key = #27) then
close;
end;


procedure TFrmEntFac1.FormClose(Sender: TObject; var Action: TCloseAction);
begin
CierraData(DmCompras);
 Action := caFree;
end;



procedure TFrmEntFac1.BtnSAlirClick(Sender: TObject);
begin
close;
end;


procedure TFrmEntFac1.btnOkClick(Sender: TObject);
Var
Cnum,num_lin,num_alb,n,i: integer;
cta1,iva_s,clave,art_Alb,envas:string;
bent,ideal,PVBEN,pv1,unic,univ,iva, total_bru1,total_bru2,total_bru3,calcul:real;
total_iva1, total_iva2, total_iva3,total_req1,total_req2,total_req3,total:real;
Aviso,req:boolean;
begin
if (missatge('Entrar Factura '+edPAth.text,Ms(105),application,mb_yesno +mb_iconquestion)<>6) then
Exit;
         if length(Edit2.text)>6 then
         begin
         missatge('Error '+label2.Caption+' >6',Ms(105),application,mb_ok +mb_iconHand);
         exit;
         end;

if (edit3.text='') or not (Dgeneral.PROVEED.Locate('G_COD',Edit3.text,[])) then
begin
Missatge(Ms(284)+' '+Ms(156),Ms(105),Application, mb_ok+mb_iconExclamation);
Exit;
end;
if (edit5.text='') or (length(trim(edit5.text))<5) then
begin
Missatge(Ms(125)+' CENTRAL '+Ms(156),Ms(105),Application, mb_ok+mb_iconExclamation);
Exit;
end;

aviso:=False;
fileListBox1.directory:=edPath.Text;
fileListBox1.mask:=Edit5.text+'*-CAB.TXT';

if FilelistBox1.Items.Count -1 <0 then  //no hi ha dades
begin
Missatge(Ms(229)+' '+edit5.text,Ms(105),Application, mb_ok+mb_iconExclamation);
Exit;
end;
Animate1.Active:=True;

for i:=0 to FilelistBox1.Items.Count -1 do
begin
try
CABECERA.Close;
CABECERA.TableName:= edPAth.text+'\'+filelistbox1.Items[i];
CABECERA.Open;

LINEAS.Close;
LINEAS.TableName:= edPAth.text+'\'+COPY(filelistbox1.Items[i],1, pos('CAB',filelistbox1.Items[i])-1);
LINEAS.TableName:= LINEAS.TableName+'LIN.TXT';
LINEAS.Open;
except
missatge(mS(231),Ms(105),application,mb_ok+mb_iconinformation );
exit;
end;
     art_alb:=trim( copy(CABECERA.fieldbyname('FIELD1').asstring,1,20));  //nº fra central

if Taula.Locate('ALB_VEH',art_Alb,[]) then
missatge(art_Alb+' '+mS(331),Ms(105),application,mb_ok+mb_iconStop)
else
begin
          total_bru1:=0;
          total_bru2:=0;
          total_bru3:=0;
          total_req1:=0;
          total_req2:=0;
          total_req3:=0;

     Bases.Gserie.Refresh;
    Bases.Gserie.locate( 'G_cod', serie.Text,[]);
    Bases.Gserie.edit;
        num_alb:=Bases.Gserie.Fieldbyname('G_FC').asInteger+1;
    Bases.Gserie.Fieldbyname('G_FC').asInteger:=num_alb;
    Bases.Gserie.Post;

    Clave:= serie.text + inttostr(num_alb);

            Taula.append;
            Taula.FieldByName('ALB_NUM').asInteger:= num_alb;
            Taula.FieldByName('alb_SERIE').asstring:=serie.text;
            Taula.FieldByName('alb_clave').asstring:=clave;
            Taula.FieldByName('alb_cli').AsString := edit3.Text;
            Taula.FieldByName('ALB_VEH').AsString := art_alb; //nº fra central
            Taula.FieldByName('ALB_PAGO').AssTring:= dGeneral.proveed.FieldByName('CLI_FOR').asstring;
            Taula.FieldByName('ALB_FECF').AsString:= copy(CABECERA.fieldbyname('FIELD1').asstring,41,2)+'/'+copy(CABECERA.fieldbyname('FIELD1').asstring,43,2)+'/'+copy(CABECERA.fieldbyname('FIELD1').asstring,45,4);
            Taula.FieldByName('alb_fec').AsString := Taula.FieldByName('ALB_FECF').AsString;
            Taula.FieldByName('ALB_CEN').AsString:=dGeneral.proveed.Fieldbyname('CLI_CEN').asstring;
            Taula.FieldByName('ALB_REF').AsString:=copy(LINEAS.fieldbyname('FIELD1').asstring,161,60);

             envas:=copy(CABECERA.fieldbyname('FIELD1').asstring,129,8)+Decimalseparator+copy(CABECERA.fieldbyname('FIELD1').asstring,137,2);
         Taula.FieldByName('ALB_REQ1').Asstring:= floattostr (strtofloat(envas)); //no tocar

             envas:=copy(CABECERA.fieldbyname('FIELD1').asstring,169,6);
           Taula.FieldByName('ALB_TIVA1').AsString:= floattostr (strtofloat(envas));

            envas:=copy(CABECERA.fieldbyname('FIELD1').asstring,175,6);
           Taula.FieldByName('ALB_TIVA2').AsString:= floattostr (strtofloat(envas));

               envas:=copy(CABECERA.fieldbyname('FIELD1').asstring,181,6);
           Taula.FieldByName('ALB_TIVA3').AsString:= floattostr (strtofloat(envas));
               for n:=1 to 3 do
               try
                 if Bases.TIVA.Locate('TPCI',Taula.FieldByName('ALB_TIVA'+inttostr(n)).AsString,[]) then
                 Taula.FieldByName('ALB_TREQ'+inttostr(n)).AsString :=  Bases.TIVA.fieldbyname('TPCR').asstring;
              except
              end;

              if (Taula.FieldByName('ALB_REQ1').Asfloat<>0) then
              Taula.FieldByName('ALB_RE').Asboolean:=True;

           req:= Taula.FieldByName('ALB_RE').Asboolean;

           envas:=copy(CABECERA.fieldbyname('FIELD1').asstring,199,8)+Decimalseparator+copy(CABECERA.fieldbyname('FIELD1').asstring,207,2);
           if pos('-',envas)<>0 then
           begin
           envas:=copy(envas,pos('-',envas)+1,length(envas));
           Taula.FieldByName('ALB_PTS').AsString:=floattostr(strtofloat(envas)*-1)
           end
           else
           Taula.FieldByName('ALB_PTS').AsString:= floattostr (strtofloat(envas));
          Taula.post;

          Label1.caption:=Taula.FieldByName('ALB_VEH').AsString;
          Repaint;

          Taula.locate( 'ALB_CLAVE',serie.text + inttostr(num_alb),[]);
          Taula.edit;

             num_lin:=1;
    while not LINEAS.eof do
    begin
     if trim(copy(LINEAS.fieldbyname('FIELD1').asstring,21,20))<>'' then
     begin
         Tlineas.append;
         Tlineas.FieldByName('LIN_DOC').Asinteger:= num_alb;
         Tlineas.FieldByName('LIN_SERIE').AsString := serie.text;
         Tlineas.FieldByName('LIN_CLAVE').AsString := clave;
         Tlineas.FieldByName('LIN_NUM').AsInteger := num_lin;
         Tlineas.FieldByName('LIN_FEC').AsString := Taula.FieldByName('alb_fec').AsString;

        art_alb:=floattostr(strtofloat(copy(LINEAS.fieldbyname('FIELD1').asstring,21,20)));

        iva_s:=floattostr(strtofloat(copy(LINEAS.fieldbyname('FIELD1').asstring,331,3)+Decimalseparator+copy(LINEAS.fieldbyname('FIELD1').asstring,334,2)));
         Tlineas.FieldByName('LIN_IVA').AsString:= iva_s; //IVA

     Bases.TIVA.Locate('TPCI',iva_s,[]);

        if not (dGeneral.Artprov.locate('art_cfab'+';'+'art_prov',vararrayof([art_alb,Edit3.Text]),[])) then
        begin
        aviso:=True;
                 if edit2.text='' then       //lo da de alta
                 begin
                 dGeneral.ARTICULO.last;
                 edit2.Text:=inttostr(Dgeneral.ARTICULO.fieldbyname('ART_COD').asInteger+1);
                 end;

            while Dgeneral.ARTICULO.Locate('ART_COD',edit2.text,[]) do
            edit2.Text:=inttostr(strtoint(edit2.text)+1);

               codi:=edit2.text;
          if boxM.Checked then  //da de alta el artículo amb número manual
          begin
            FrmCodiCen.label4.caption:=trim(copy(LINEAS.fieldbyname('FIELD1').asstring,41,60))+'     '+uppercase(Ms(156));
            FrmCodiCen.edit5.text:=codi;

            if (FrmCodiCen.ShowModal = mrOk) and (FrmCodiCen.edit5.text<>'') then
            codi:=FrmCodiCen.edit5.text;
          end;

                 Cnum:=1;      //deixa seleccionar el codi de l'article si en te mes
              if (dGeneral.Artprov.locate('art_cod'+';'+'art_prov',vararrayof([codi,edit3.Text]),[])) then
              begin
                Querycli.Close;
                Querycli.ParamByName('CQArt').asInteger:=Strtoint(Codi);
		Querycli.ParamByName('CQProv').asInteger:=Strtoint(edit3.text);
                Querycli.open;
                   if QueryCli.recordcount>1 then
                   begin
		   FrmGridProv.dbgrid1.datasource:=DSCli;
		   FrmGridProv.caption:= trim(copy(LINEAS.fieldbyname('FIELD1').asstring,41,60));
                   FrmGridProv.ShowModal;
                   end;
                      Cnum:=QueryCli.fieldbyname('art_num').asinteger; //NO TOCAR DE AQUI
              end;

          if not Dgeneral.ARTICULO.Locate('ART_COD',codi,[]) then
          begin
          dGeneral.ARTICULO.append;
          dGeneral.ARTICULO.fieldbyname('ART_COD').asstring:= codi;
          dGeneral.ARTICULO.fieldbyname('ART_CODP').asstring:= codi;
          dGeneral.ARTICULO.fieldbyname('art_bar').asstring:=copy(LINEAS.fieldbyname('FIELD1').asstring,101,40);
          dgeneral.ARTICULO.fieldbyname('ART_DES').asstring:=copy(LINEAS.fieldbyname('FIELD1').asstring,41,60);
          dGeneral.ARTICULO.fieldbyname('art_iva').asstring:=Bases.Tiva.fieldbyname('G_COD').asString;
          dGeneral.ARTICULO.fieldbyname('ART_TIPC').asboolean:= True;
          dGeneral.ARTICULO.fieldbyname('art_gru').asstring:=Dgeneral.Gart.Fields[0].asString;
          dGeneral.ARTICULO.fieldbyname('art_prod').asstring:=Dgeneral.GProd.Fields[0].asString;
          dGeneral.ARTICULO.post;
          end;

          if not (dGeneral.Artprov.locate('art_cod'+';'+'art_prov'+';'+'art_num',vararrayof([codi,Edit3.Text,Cnum]),[])) then
          begin
               //busca numero disponible
               if dGeneral.Artprov.locate('art_cod',Codi,[]) then
               begin
                  while not (dGeneral.Artprov.eof) and (dGeneral.Artprov.FieldByName('art_cod').AsString = Codi) do
                  begin
                   if dGeneral.Artprov.FieldByName('art_cod').AsString = Codi then
                   Cnum:=dGeneral.Artprov.fieldbyname('art_num').asInteger;
                    dGeneral.Artprov.next;
                  end;
                Cnum:=Cnum+1;
               end;

          dgeneral.ALBMI.append;
          dgeneral.ALBMI.FieldByName('LIN_CLAVE').asstring:=clave;
          dgeneral.ALBMI.FieldByName('LIN_FEC').asstring:=datetostr(date);
          dgeneral.ALBMI.FieldByName('LIN_ART').asstring:=codi;
          dgeneral.ALBMI.FieldByName('LIN_IN').asstring:='ART. '+Ms(500);
          dgeneral.ALBMI.Post;

          dGeneral.Artprov.append;
          dGeneral.Artprov.fieldbyname('ART_FEC').asstring:= Taula.FieldByName('ALB_FECF').AsString;
          dgeneral.ARTPROV.fieldbyname('ART_DES').asstring:=copy(LINEAS.fieldbyname('FIELD1').asstring,41,60);
          dGeneral.Artprov.fieldbyname('ART_COD').asstring:=codi;
          dGeneral.Artprov.fieldbyname('art_num').asInteger:=  cnum;
          dGeneral.Artprov.fieldbyname('art_UC').asInteger:=  1;
          dGeneral.Artprov.fieldbyname('ART_UV').asInteger:=  1;
          dGeneral.Artprov.fieldbyname('ART_PROV').asstring:=edit3.text;
          dGeneral.Artprov.fieldbyname('ART_POB').asstring:=edit3.text;
          dGeneral.Artprov.fieldbyname('art_AL').asstring:= datetostr(date);
          dGeneral.Artprov.fieldbyname('art_CEN').asstring:= dGeneral.proveed.FieldByName('CLI_CEN').asstring;
          end
          else
          dGeneral.Artprov.edit;

          dGeneral.Artprov.fieldbyname('ART_CFAB').asstring:=art_alb;
          dGeneral.Artprov.post;
          end;

        Tlineas.FieldByName('LIN_ART').AsString :=dGeneral.Artprov.fieldbyname('ART_COD').asstring;
        Tlineas.Fieldbyname('LIN_NUMC').AsString:=dGeneral.Artprov.Fieldbyname('ART_NUM').asstring;
        Tlineas.FieldByName('LIN_DES').AsString :=dgeneral.ARTPROV.fieldbyname('ART_DES').asstring;
        Tlineas.FieldByName('LIN_NUM').AsInteger:=num_lin;

     envas:=copy(LINEAS.fieldbyname('FIELD1').asstring,241,9)+Decimalseparator+copy(LINEAS.fieldbyname('FIELD1').asstring,250,6);
           if pos('-',envas)<>0 then
           begin
           envas:=copy(envas,pos('-',envas)+1,length(envas));
           Tlineas.FieldByName('LIN_CAN').AsString:=floattostr(strtofloat(envas)*-1)
           end
           else
           Tlineas.FieldByName('LIN_CAN').AsString:=floattostr (strtofloat(envas)); //quantitat

                      // calcula caixa i envas
        Tlineas.FieldByName('LIN_ENV').AsString := dGeneral.Artprov.FieldByName('ART_CENV').AsString;

        if Tlineas.FieldByName('LIN_ENV').Asfloat>0 then
        begin
          if dGeneral.Artprov.FieldByName('ART_MU').Asboolean then
          begin
          Tlineas.FieldByName('LIN_UNI').Asfloat:=Tlineas.FieldByName('LIN_CAN').Asfloat;
          Tlineas.Fieldbyname('LIN_GRU1').Asstring:='1';
          Tlineas.FieldByName('LIN_can').Asfloat:=Tlineas.FieldByName('LIN_UNI').Asfloat*Tlineas.FieldByName('LIN_ENV').Asfloat;
          end
          else
          Tlineas.FieldByName('LIN_UNI').Asfloat:=Tlineas.FieldByName('LIN_CAN').Asfloat/Tlineas.FieldByName('LIN_ENV').Asfloat;
        end;

          envas:=copy(LINEAS.fieldbyname('FIELD1').asstring,256,9)+Decimalseparator+copy(LINEAS.fieldbyname('FIELD1').asstring,265,6);
           if pos('-',envas)<>0 then     //NO TOCAR
           begin
           envas:=copy(envas,pos('-',envas)+1,length(envas));
           Tlineas.FieldByName('LIN_PRE').AsString:=floattostr(strtofloat(envas)*-1)
           end
           else
           Tlineas.FieldByName('LIN_PRE').AsString := floattostr (strtofloat(envas)); //preu

                 //P.verd    
       envas:=copy(LINEAS.fieldbyname('FIELD1').asstring,341,4)+Decimalseparator+copy(LINEAS.fieldbyname('FIELD1').asstring,345,3);
           Tlineas.FieldByName('LIN_PV').AsString := floattostr (strtofloat(envas));

         if (dGeneral.Artprov.FieldByName('ART_MU').Asboolean) and (Tlineas.FieldByName('LIN_UNI').Asfloat<>0) then   { Caixa * p.verd }
         Tlineas.FieldByName('LIN_PVT').Asfloat:=Tlineas.FieldByName('LIN_UNI').Asfloat * Tlineas.FieldByName('LIN_PV').Asfloat
         else
         Tlineas.FieldByName('LIN_PVT').Asfloat:=Tlineas.FieldByName('LIN_CAN').Asfloat * Tlineas.FieldByName('LIN_PV').Asfloat;

          envas:=copy(LINEAS.fieldbyname('FIELD1').asstring,271,8)+Decimalseparator+copy(LINEAS.fieldbyname('FIELD1').asstring,279,2);
        Tlineas.FieldByName('LIN_DTO').AsString := floattostr (strtofloat(envas)); //Dto 1

          envas:=copy(LINEAS.fieldbyname('FIELD1').asstring,321,8)+Decimalseparator+copy(LINEAS.fieldbyname('FIELD1').asstring,329,2);
           if pos('-',envas)<>0 then
           begin
           envas:=copy(envas,pos('-',envas)+1,length(envas));
           Tlineas.FieldByName('LIN_imp').AsString:=floattostr(strtofloat(envas)*-1)
           end
           else
           Tlineas.FieldByName('LIN_IMP').AsString:= floattostr (strtofloat(envas)); //Import

                  //Si hi ha mes d'un descompte 20+3 RECALCULA EL DTO    //DTO 2
          envas:=copy(LINEAS.fieldbyname('FIELD1').asstring,281,8)+Decimalseparator+copy(LINEAS.fieldbyname('FIELD1').asstring,289,2);
           if strtofloat(envas)>0 then
           begin
            if (dGeneral.Artprov.FieldByName('ART_MU').Asboolean) and (Tlineas.FieldByName('LIN_UNI').Asfloat<>0) then
            calcul := Tlineas.FieldByName('LIN_UNI').Asfloat * Tlineas.FieldByName('LIN_PRE').Asfloat
            else
            calcul := Tlineas.FieldByName('LIN_CAN').Asfloat * Tlineas.FieldByName('LIN_PRE').Asfloat; { Cant* PVP }
             calcul:=(100*(calcul-Tlineas.FieldByName('LIN_imp').Asfloat))/calcul;
             Tlineas.FieldByName('LIN_DTO').AsString:= FormatNum(7,Floattostr(calcul),2,8);
           end;
        Tlineas.post;

            if (dGeneral.Artprov.FieldByName('ART_MU').Asboolean) and (Tlineas.FieldByName('LIN_UNI').Asfloat<>0) then
            calcul := Tlineas.FieldByName('LIN_UNI').Asfloat * Tlineas.FieldByName('LIN_PRE').Asfloat
            else
            calcul := Tlineas.FieldByName('LIN_CAN').Asfloat * Tlineas.FieldByName('LIN_PRE').Asfloat; { Cant* PVP }

            calcul := calcul - (calcul * ((Tlineas.FieldByName('LIN_DTO').AsFloat / 100)));  //DTE
            calcul :=strtofloat( FormatNum(7,Floattostr(calcul),totDec,12));

       calcul :=strtofloat( FormatNum(7,Floattostr(calcul+Tlineas.FieldByName('LIN_PVT').Asfloat),totDec,12)); //p.verd

            if iva_s=Taula.FieldByName('ALB_TIVA1').AsString  then
            total_bru1:=total_bru1+ calcul;

            if iva_s=Taula.FieldByName('ALB_TIVA2').AsString  then
            total_bru2:=total_bru2+ calcul;

            if iva_s=Taula.FieldByName('ALB_TIVA3').AsString  then
            total_bru3:=total_bru3+ calcul;

              INC(num_lin);
        end;
          LINEAS.next;
      end;

     //comproba totals que quadrin amb fra. central
    	   total_bru1 :=strtoFloat(FormatNum(7,Floattostr(total_bru1),2,15));
    	   total_bru2 :=strtoFloat(FormatNum(7,Floattostr(total_bru2),2,15));
    	   total_bru3 :=strtoFloat(FormatNum(7,Floattostr(total_bru3),2,15));

       total_iva1 := (total_bru1 * (Taula.FieldByName('ALB_TIVA1').Asfloat /100));
       total_iva1 :=strtoFloat(FormatNum(7,Floattostr(total_iva1),2,15));
       if (Req) then
       total_req1 := (total_bru1 * (Taula.FieldByName('ALB_TREQ1').Asfloat / 100));

       total_iva2 := (total_bru2 * (Taula.FieldByName('ALB_TIVA2').Asfloat /100));
       total_iva2 :=strtoFloat(FormatNum(7,Floattostr(total_iva2),2,15));
       if (Req) then
       total_req2 := (total_bru2 * (Taula.FieldByName('ALB_TREQ2').Asfloat / 100));

       total_iva3 := (total_bru3 * (Taula.FieldByName('ALB_TIVA3').Asfloat /100));
       total_iva3 :=strtoFloat(FormatNum(7,Floattostr(total_iva3),2,15));
       if (Req) then
       total_req3 := (total_bru3 * (Taula.FieldByName('ALB_TREQ3').Asfloat / 100));

     total:= total_bru1 +total_bru2 +total_bru3+total_iva1 +total_iva2+total_iva3+ total_req1+total_req2+total_req3;
     total:= strtoFloat(FormatNum(7,Floattostr(total),2,15));

                    Taula.FieldByName('ALB_BIM1').Asfloat := total_bru1;
           	    Taula.FieldByName('ALB_BIM2').Asfloat := total_bru2;
           	    Taula.FieldByName('ALB_BIM3').Asfloat := total_bru3;
        	    Taula.FieldByName('ALB_BRU1').AsFloat := total_bru1;
           	    Taula.FieldByName('ALB_BRU2').AsFloat := total_bru2;
           	    Taula.FieldByName('ALB_BRU3').AsFloat := total_bru3;
           	    Taula.FieldByName('ALB_IVA1').Asfloat:= total_iva1;
           	    Taula.FieldByName('ALB_IVA2').Asfloat:= total_iva2;
                    Taula.FieldByName('ALB_IVA3').Asfloat := total_iva3;
           	    Taula.FieldByName('ALB_REQ1').Asfloat := total_req1;
           	    Taula.FieldByName('ALB_REQ2').Asfloat := total_req2;
           	    Taula.FieldByName('ALB_REQ3').Asfloat := total_req3;
                    Taula.fieldbyname('ALB_ST').asstring:='S';
                       if Taula.FieldByName('ALB_PTS').Asfloat<>total then
                       Taula.FieldByName('ALB_BLAN').Asfloat:=100*(Taula.FieldByName('ALB_PTS').Asfloat-total);

                             calcul:=Taula.FieldByName('ALB_BLAN').Asfloat;
                   Taula.post;

                            //TOTAL >10 CTS LO AVISA
           if calcul<0 then
           calcul:=calcul*-1;

      if (calcul>10) then
      begin
      missatge('Error total Factura '+ Taula.FieldByName('ALB_VEH').Asstring,Ms(105),application,mb_ok+mb_iconinformation );
         dgeneral.ARTICULO.first;
          dgeneral.ALBMI.append;
          dgeneral.ALBMI.FieldByName('LIN_CLAVE').asstring:=clave;
          dgeneral.ALBMI.FieldByName('LIN_FEC').asstring:=datetostr(date);
          dgeneral.ALBMI.FieldByName('LIN_ART').asstring:= dgeneral.ARTICULO.fieldbyname('ART_COD').asstring;
          dgeneral.ALBMI.FieldByName('LIN_IN').asstring:=Ms(570);
          dgeneral.ALBMI.Post;
      end;

      CreaPAgo(Taula,Dmcompras.Facrem,'','');

          //Control preus
Tlineas.Locate('LIN_CLAVE',Clave,[]);
   while (not(Tlineas.eof)) and (Tlineas.FieldByName('LIN_CLAVE').AsString = Clave) do
   begin
   art_alb:=Tlineas.FieldByName('LIN_ART').AsString;
   iva:=Tlineas.FieldByName('LIN_IVA').AsFloat;

    try
           if (Tlineas.FieldByName('LIN_IMP').AsFloat<>0)
             and (art_alb<>'') and (dGeneral.Artprov.locate('art_cod'+';'+'art_num'+';'+'art_prov',vararrayof([Art_alb,Tlineas.FieldByName('LIN_NUMC').AsString,Edit3.Text ]),[])) then
           begin
           unic:= dGeneral.Artprov.fieldbyname('ART_UC').asFloat;
           univ:= dGeneral.Artprov.fieldbyname('ART_UV').asfloat;

           pv1:= Tlineas.FieldByName('LIN_IMP').AsFloat;

           if req then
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

          dgeneral.ARTICULO.locate('ART_COD',art_Alb,[]);  //Graba cost ANTERIOR
               dgeneral.ARTICULO.edit;
          dgeneral.ARTICULO.fieldbyname('ART_PCOM1').asstring:=dgeneral.ARTICULO.fieldbyname('ART_PCOM').asstring;
          dgeneral.ARTICULO.fieldbyname('ART_COS1').asstring:=dgeneral.ARTICULO.fieldbyname('ART_COS').asstring;
          dgeneral.ARTICULO.fieldbyname('ART_REQ').asboolean:=req;
          dgeneral.ARTICULO.fieldbyname('ART_PCOM').asfloat:=unic;
          dgeneral.ARTICULO.fieldbyname('ART_COS').asfloat:=univ;
          dgeneral.ARTICULO.post;

          if dGeneral.Artprov.locate('art_cod'+';'+'art_num',vararrayof([art_alb,Tlineas.Fieldbyname('LIN_NUMC').AsString]),[]) then
          begin
          dGeneral.Artprov.edit;
          dGeneral.Artprov.fieldbyname('ART_COS').asfloat:=unic;
          dGeneral.Artprov.fieldbyname('ART_EN').asfloat:=Tlineas.FieldByName('LIN_PRE').AsFloat;
          dGeneral.Artprov.fieldbyname('ART_DTO').asfloat:=Tlineas.FieldByName('LIN_DTO').AsFloat;
          dGeneral.Artprov.fieldbyname('ART_CAN').asfloat:=Tlineas.FieldByName('LIN_CAN').AsFloat;
          dGeneral.Artprov.Fieldbyname('ART_FEC').asstring:=Tlineas.FieldByName('LIN_FEC').AsString;
          dGeneral.Artprov.Fieldbyname('ART_PP').asstring:=Tlineas.FieldByName('LIN_PV').AsString;
          dGeneral.Artprov.post;
          end;

            // Fa el recàlcul Formules benefici per a les Tarifes DE VENDA
       if (dgeneral.ARTICULO.fieldbyname('ART_TIP').AsBoolean=True) then
       begin
             Dgeneral.ARTPREU.locate('ART_COD',art_alb,[]);
         while not(Dgeneral.ARTPREU.EOF) and (Dgeneral.ARTPREU.fieldbyname('ART_COD').asstring=art_alb) do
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
            dgeneral.ARTPREU.locate('ART_COD',art_alb,[]);

              while not(Dgeneral.ARTPREU.EOF) and (Dgeneral.ARTPREU.fieldbyname('ART_COD').asstring=art_Alb) do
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
                           if not dgeneral.ALBMI.locate('LIN_ART',art_Alb,[]) then
                           dgeneral.ALBMI.append
                           else
                           dgeneral.ALBMI.edit;
                       dgeneral.ALBMI.FieldByName('LIN_CLAVE').asstring:=clave;
                       dgeneral.ALBMI.FieldByName('LIN_FEC').asstring:=datetostr(date);
                       dgeneral.ALBMI.FieldByName('LIN_ART').asstring:=art_alb;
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
   end;
end;

Animate1.Active:=False;

       if aviso then
       Missatge(Ms(503),Ms(321),Application,mb_iconstop);

Missatge(Ms(115),Ms(105),Application, mb_ok+mb_iconInformation);
end;



procedure TFrmEntFac1.FormCreate(Sender: TObject);
begin
label5.caption:=Ms(100);
Dgeneral.ARTICULO.Last;
Edit2.text:=inttostr(Dgeneral.ARTICULO.Fieldbyname('ART_COD').asinteger+1);

AbreData( TDMcompras,DMCompras);
Tlineas:= Dmcompras.FACML;
TAULA:=Dmcompras.FACMC;

 Bases.Gserie.First;
 Serie.KeyValue := Bases.Gserie.Fields[0].asString;
 camp:=BuscaTarAct(datetostr(date));

 DGeneral.Gart.first;
 DGeneral.gProd.first;
end;



procedure TFrmEntFac1.Edit3KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmEntFac1.BtnVerClick(Sender: TObject);
var
S:string;
begin
S:='';
edPath.Text:='C:\FACWIN\TRASPAS';
        if SelectDirectory('', edPath.Text, S) then
        edPath.Text:= S;
end;



end.
