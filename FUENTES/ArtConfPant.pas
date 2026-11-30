unit ArtConfPant;

interface


uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Db, DBTables, Variants,
  DBGrids, Grids;


type
  TFrmConfArt = class(TForm)
    Panel2: TPanel;
    Panel1: TPanel;
    gen1: TSpeedButton;
    gen3: TSpeedButton;
    gen4: TSpeedButton;
    gen5: TSpeedButton;
    gen6: TSpeedButton;
    gen2: TSpeedButton;
    gen7: TSpeedButton;
    gen8: TSpeedButton;
    gen9: TSpeedButton;
    gen10: TSpeedButton;
    Panel3: TPanel;
    BtnArt2: TSpeedButton;
    BtnArt3: TSpeedButton;
    BtnArt4: TSpeedButton;
    BtnArt5: TSpeedButton;
    BtnArt6: TSpeedButton;
    BtnArt7: TSpeedButton;
    btnArt8: TSpeedButton;
    BtnArt9: TSpeedButton;
    BtnArt10: TSpeedButton;
    BtnArt11: TSpeedButton;
    BtnArt12: TSpeedButton;
    BtnArt13: TSpeedButton;
    BtnArt14: TSpeedButton;
    BtnArt15: TSpeedButton;
    BtnArt16: TSpeedButton;
    BtnArt17: TSpeedButton;
    BtnArt18: TSpeedButton;
    BtnArt24: TSpeedButton;
    BtnArt23: TSpeedButton;
    BtnArt22: TSpeedButton;
    BtnArt21: TSpeedButton;
    BtnArt20: TSpeedButton;
    BtnArt19: TSpeedButton;
    btnFlecha: TSpeedButton;
    BtnArt1: TSpeedButton;
    DBGrid1: TDBGrid;
    Panel4: TPanel;
    btnSalir: TSpeedButton;
    GrupPant: TLabel;
    Btnsel: TSpeedButton;
    Check1: TCheckBox;
    BtnImp: TSpeedButton;
    procedure FormActivate(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure FormCreate(Sender: TObject);
    procedure btnSalirClick(Sender: TObject);
    procedure gen1Click(Sender: TObject);
    procedure BtnselClick(Sender: TObject);
    procedure BtnImpClick(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1TitleClick(Column: TColumn);
    procedure BtnPdaClick(Sender: TObject);
    procedure DBGrid1DrawColumnCell(Sender: TObject; const Rect: TRect;
      DataCol: Integer; Column: TColumn; State: TGridDrawState);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
  private
    { Private declarations }
     Taula,Taula1:TTable;
     orden,art_alb:String;
     verBlats:boolean;
        procedure Rellena(boton,posicio: String;Modi:boolean);
        procedure PonGrupos;
        procedure VerDatos(arti:String);
        procedure CreaQuery;
  public
    { Public declarations }
  end;

var
  FrmConfArt: TFrmConfArt;

implementation

uses DataBases,Idiomas,Utils, DmGeneral,Ucrear, ArtSel, DGenCen, ArtConf1;


{$R *.DFM}



procedure TFrmConfArt.FormActivate(Sender: TObject);
var
n:Integer;
begin
      { grups pantalla si no hi son no es pot entrar a configuració}
 Taula1.first;
n:=1;
    while (n<=10) and not (Taula1.eof) do
    begin
      	 If Taula1.fieldbyname('G_POS').asstring='' then
         begin
         Taula1.edit;
         Taula1.fieldbyname('G_POS').asInteger:=n;
         Taula1.Post;
         end;
    Taula1.Next;
      INC(n);
    end;

        if n<=10 then
        begin
            while (n<=10)  do
            begin
            Taula1.append;
            Taula1.fieldbyname('G_POS').asInteger:=n;
            Taula1.fieldbyname('G_COD').asInteger:=n;
            Taula1.Post;
              INC(n);
            end;
        end;
PonGrupos;
gen1.click;
end;



procedure TFrmConfArt.PonGrupos;
var
boto:TspeedButton;
begin
{ Coloca los grupos Pantalla }
Taula1.first;
    while not (Taula1.eof) do
    begin
    boto := (FindComponent( ('gen'+Taula1.fieldbyname('G_POS').asstring)) as TSpeedButton);
      if boto<>nil then
      begin
	 boto.Glyph:=NIL;
         boto.caption:=Taula1.fieldbyname('G_DES').asstring;
         boto.hint:=  'C,'+Taula1.fieldbyname('G_COD').asString;

         if Taula1.fieldbyname('G_BMP').asString<> '' then
         begin
	     try
	      boto.Glyph.LoadFromFile (Taula1.fieldbyname('G_BMP').asString);
	     except
             end;
          end;
       end;
    Taula1.Next;
    end;
end;



procedure TFrmConfArt.Rellena(boton,posicio: String;modi:boolean);
var
boto:TspeedButton;
n:Integer;
nump,tipo,pant:String;
begin
    { Modificar }
  If (copy(boton, 1,1)<>'C') then
  begin                         { Modifica artículo directo/submenu }
  tipo:=copy(GrupPant.caption,1,1);
  pant:= trim(copy(GrupPant.caption,3,length(GrupPant.caption)));

    if (copy(boton, pos(',',boton)+1,1)='') then   { Modifica artículo directo }
    begin
     art_alb:=copy(boton,1,pos(',',boton)-1);
     nump:= inttostr(BtnFlecha.Tag);     { nº pantalla actual }
     posicio:= copy(posicio,7,2);      { BtnArt2 lloc on es troba dins la pantalla }

          if Taula.Locate('TPV_CAI'+';'+'TPV_TIP'+';'+'TPV_ART'+';'+'TPV_PAN'+';'+'TPV_NUMP'+';'+'TPV_POS',Vararrayof([pant,tipo,Art_alb,'',nump,posicio]),[]) then
          begin
          VerDatos(art_alb);
          Exit;
          end;
    end
    else
    begin       { Modifica Submenu }
        if (check1.checked=True) and (modi) then
        begin
        art_alb:=copy(boton,pos(',',boton)+1,length(boton));
        Taula.Locate('TPV_CAI'+';'+'TPV_TIP'+';'+'TPV_PAN',Vararrayof([pant,tipo,Art_alb]),[]);
        VerDatos(art_alb);
        Exit;
        end;
    end;
  end;
       tipo:='A';
       pant:=copy(boton,pos(',',boton)+1,length(boton));

 if copy(boton,1,1)='C' then
 begin
 tipo:='C';
     if (Check1.Checked=True) and (modi) and (pos(';',boton)=0) then {Modifica los grupos Pantalla}
     begin
     Taula1.Locate('G_COD',pant,[]);
     VerDatos(boton);
     Exit;
     end;
 end;
         nump:= '1';

 If pos(';',boton)<>0 then  {hay más pantallas FLECHA }
 begin
   pant:=copy(pant,1, pos(';',pant)-1);
   nump:= trim(copy(boton, pos(';',boton)+1,length(boton)));
 end;

     BtnFlecha.visible:=False;
     BtnFlecha.Tag:=strtoint(nump);       //num. pantalla actual

    for n:=1 to 24 do
    begin
	 boto := (FindComponent( ('BtnArt'+inttostr(n) )) as TSpeedButton);
	 boto.Glyph:=NIL;
         boto.Flat:=False;
         boto.caption:='';
         boto.hint:='';
         boto.font.Color:=clblue;
         boto.font.Style:=[];
    end;

   GrupPant.caption:=tipo+','+pant;

         { Orden }
   if Taula.Locate('TPV_CAI'+';'+'TPV_TIP'+';'+'TPV_NUMP',Vararrayof([pant,tipo,nump]),[]) then
   begin
   BtnFlecha.visible:=True;

   Bases.Query3.close;
   Bases.Query3.sql.clear;
   Bases.Query3.sql.add('SELECT * FROM '+ '"'+unitat+'\FACWIN\'+emp_act+'\'+Taula.TableName+'"');
   Bases.Query3.sql.add('WHERE TPV_CAI='+pant);
   Bases.Query3.sql.add('AND (TPV_TIP="'+tipo+'")');
   Bases.Query3.sql.add('AND TPV_NUMP='+nump);
   Bases.Query3.sql.add('ORDER BY TPV_CAI,TPV_TIP,TPV_NUMP');
   Bases.Query3.open;

    while not (Bases.Query3.eof) do
    begin
    boto := (FindComponent( ('BtnArt'+Bases.Query3.fieldbyname('TPV_POS').asstring)) as TSpeedButton);

      if boto<>nil then
      begin
      boto.hint:= Bases.Query3.fieldbyname('TPV_ART').asString+','+Bases.Query3.fieldbyname('TPV_PAN').asString;
      boto.Caption:= Bases.Query3.fieldbyname('TPV_DES').asString+#13+ Bases.Query3.fieldbyname('TPV_DES1').asString+
                #13+ Bases.Query3.fieldbyname('TPV_DES2').asString;

         if Bases.Query3.fieldbyname('TPV_FLAT').asString<>'' then
         boto.Flat:=Bases.Query3.fieldbyname('TPV_FLAT').asBoolean;

         if Bases.Query3.fieldbyname('TPV_BOLD').asBoolean=True then
         boto.font.Style:=[fsBold];

         if Bases.Query3.fieldbyname('TPV_COL').asString<> '' then
         try
         boto.font.Color:=StringToColor(Bases.Query3.fieldbyname('TPV_COL').asString);
         except
         end;
         if Bases.Query3.fieldbyname('TPV_BMP').asString<> '' then
         try
	 boto.Glyph.LoadFromFile (Bases.Query3.fieldbyname('TPV_BMP').asString);
	 except
         end;
           boto.visible:=True;
     end;
          Bases.Query3.next;
    end;

       { COMPRUEBA SI TIENE MAS PANTALLAS    }
   Bases.Query3.close;
   Bases.Query3.sql.clear;
   Bases.Query3.sql.add('SELECT * FROM '+ '"'+unitat+'\FACWIN\'+emp_act+'\'+Taula.TableName+'"');
   Bases.Query3.sql.add('WHERE TPV_CAI='+pant);
   Bases.Query3.sql.add('AND (TPV_TIP="'+tipo+'")');
   Bases.Query3.sql.add('ORDER BY TPV_NUMP');
   Bases.Query3.open;
   Bases.Query3.last;
          if Bases.Query3.fieldbyname('TPV_NUMP').asinteger>1 then
          BtnFlecha.hint:=  Bases.Query3.fieldbyname('TPV_TIP').asString+','+Bases.Query3.fieldbyname('TPV_CAI').asString+
          		';'+Bases.Query3.fieldbyname('TPV_NUMP').asString
         else
         BtnFlecha.hint:=GrupPant.caption+';'+inttostr(BtnFlecha.Tag+1);
   end;
end;



procedure TFrmConfArt.BtnCancelClick(Sender: TObject);
begin
  close;
end;



procedure TFrmConfArt.FormCreate(Sender: TObject);
begin
BtnSalir.caption:=Ms(7);
dbgrid1.Columns[0].title.Caption:=Ms(0);
dbgrid1.Columns[1].title.Caption:=Ms(34);
orden:='ART_COD';

Taula:=DGeneral.TpvConf;
Taula1:=DGeneral.GVENTA;

caption:=Ms(249)+' Pantalla '+DGeneral.T15PANT.fieldbyname('G_DES').asstring;
CreaQuery;
end;


procedure TFrmConfArt.CreaQuery;
begin
Bases.QueryCli.close;
Bases.QueryCli.sql.clear;
Bases.QueryCli.sql.add('SELECT ART_COD,ART_DES FROM ARTICLES');
Bases.QueryCli.sql.add('WHERE ART_TIE=True');

if verBlats then
Bases.QueryCli.sql.add('AND ART_BL<>0');

if (ConfSel.dbart.text<>'') then
Bases.QueryCli.sql.add('AND (ART_GRU='''+inttostr(ConfSel.DBart.keyvalue)+''')');

if (ConfSel.Edit1.Text<>'') and (ConfSel.Edit2.Text<>'') then
begin
Bases.QueryCli.sql.add('AND (ART_COD>='''+ConfSel.Edit1.Text+''')');
Bases.QueryCli.sql.add('AND (ART_COD<='''+ConfSel.Edit2.Text+''')');
end;
    Bases.QueryCli.sql.add('ORDER BY '+orden);
    Bases.QueryCli.Open;

    if (art_Alb<>'')  then
    begin
    Bases.QueryCli.Locate('ART_COD',art_alb,[]);
    Bases.QueryCli.next;
    end;
end;




procedure TFrmConfArt.btnSalirClick(Sender: TObject);
begin
close;
end;



procedure TFrmConfArt.gen1Click(Sender: TObject);
var
entra:Integer;
begin
if (Sender as TSpeedButton).hint<>'' then
Rellena((Sender as TSpeedButton).hint,(Sender as TSpeedButton).name,True)
else
   begin        // Nuevo Artículo
   art_alb:=Bases.QueryCli.fieldbyname('ART_COD').asString;
   entra:=6;
      if Taula.Locate('TPV_ART',art_alb,[]) then
      entra:=missatge(art_alb+' '+Ms(331)+' Continuar ?',Ms(105),application,mb_yesno +mb_iconquestion);

       if entra=6 then
       begin
       Taula.Append;
            DGeneral.ARTICULO.locate('ART_COD',art_alb, []);
       Taula.fieldbyname('TPV_DES').asstring:=DGeneral.ARTICULO.Fieldbyname('art_des').asstring;
       Taula.fieldbyname('TPV_DES1').asstring:=copy(DGeneral.ARTICULO.Fieldbyname('art_des').asstring,16,27);
       Taula.fieldbyname('TPV_ART').asstring:=art_alb;
       Taula.fieldbyname('TPV_CAI').asstring:=copy(GrupPant.caption,3,length(GrupPant.caption));
       Taula.fieldbyname('TPV_TIP').asstring:=copy(GrupPant.caption,1,1);
       Taula.fieldbyname('TPV_POS').asstring:=copy((Sender as TSpeedButton).Name,7,2);
       Taula.fieldbyname('TPV_NUMP').asInteger:=btnflecha.Tag;
       Taula.Post;
       VerDatos(art_alb);
       end;
   end;
end;



procedure TFrmConfArt.verDatos(arti:String);
begin
FrmConf1:=TFrmConf1.create(self);  {Manteniment}
FrmConf1.Edit1.Text:=arti;
        with FrmConf1 do
        try
        showmodal;
        finally
        free;
        end;

CreaQuery;

   if copy(arti,1,1)='C' then
   PonGrupos
   else
   Rellena(grupPant.caption+';'+inttostr(Btnflecha.Tag),'',False);
end;




procedure TFrmConfArt.BtnselClick(Sender: TObject);
begin
if ConfSel.ShowModal = mrOk then
CreaQuery;
end;




procedure TFrmConfArt.BtnImpClick(Sender: TObject);
begin
ConfSel.Panel4.Visible:=True;
ConfSel.showmodal;
ConfSel.Panel4.Visible:=False;
end;



procedure TFrmConfArt.FormKeyPress(Sender: TObject; var Key: Char);
begin
   if (key = #27) then
   close;
end;

procedure TFrmConfArt.DBGrid1TitleClick(Column: TColumn);
begin
orden:=column.FieldName;
    CreaQuery;
end;


procedure TFrmConfArt.BtnPdaClick(Sender: TObject);
begin
ConfSel.Tag:=1;
ConfSel.showmodal;
ConfSel.Tag:=0;
end;


procedure TFrmConfArt.DBGrid1DrawColumnCell(Sender: TObject;
  const Rect: TRect; DataCol: Integer; Column: TColumn;
  State: TGridDrawState);
begin
if (Bases.Querycli.fieldbyname('ART_COD').asString<>'') then
    if Taula.locate('TPV_ART',Bases.Querycli.fieldbyname('ART_COD').asString,[]) then
    begin
    (Sender as TDBGrid).canvas.font.Color  := $005555FF;
    (Sender as TDBGrid).DefaultDrawColumnCell(rect,datacol,column,state);
    end;
end;



procedure TFrmConfArt.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
if (ord(key)=120) then    //Tecla F9
begin
verBlats:=not(verBlats);
CreaQuery;
end;
end;




end.
