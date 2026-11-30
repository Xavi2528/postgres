unit Trabajador;

interface

uses
  Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Mask, DBCtrls, DBTables, DB,
  ComCtrls, Grids, Utils, Dbnum, Menus, buscar1,
  DBCGrids, ExtDlgs, DBGrids, DBEdate,Variants, ImgList;

type
  TFrmTrab = class(TForm)
    Panel2: TPanel;
    Label1: TLabel;
    Edit1: TEdit;
    Panel3: TPanel;
    BtnAnular: TSpeedButton;
    btnOk: TSpeedButton;
    Label33: TLabel;
    BtnCancel: TSpeedButton;
    Btnsalir: TSpeedButton;
    btnBuscar: Tbuscar1;
    Alta: TDBEdit;
    PageDatos: TPageControl;
    TRABAJO: TTable;
    DataTrabajo: TDataSource;
    btnImagen: TSpeedButton;
    DBEdit1: TDBEdit;
    DBEdit4: TDBEdit;
    Label3: TLabel;
    Label14: TLabel;
    Datos: TTabSheet;
    DBventa: TDBCheckBox;
    DBEdit2: TDBEdit;
    DBEdit3: TDBEdit;
    DBEdit8: TDBEdit;
    DBEdit5: TDBEdit;
    DBEdit6: TDBEdit;
    DBEdit7: TDBEdit;
    Label44: TLabel;
    Label8: TLabel;
    Label6: TLabel;
    Label7: TLabel;
    Label2: TLabel;
    tpv: TTabSheet;
    orden1: TDBRadioGroup;
    Panel1: TPanel;
    DBGrid1: TDBGrid;
    Imagen1: TOpenPictureDialog;
    DBEditDate1: TDBEditDate;
    DBEditDate3: TDBEditDate;
    Label4: TLabel;
    Label5: TLabel;
    Panel4: TPanel;
    Image2: TImage;
    DBCAJ: TDBCheckBox;
    btnTools: TSpeedButton;
    DBNum1: TDBNum;
    Label10: TLabel;
    Panel5: TPanel;
    Label9: TLabel;
    Label11: TLabel;
    DBNum17: TDBNum;
    DBNum2: TDBNum;
    Label12: TLabel;
    Label13: TLabel;
    DBNum3: TDBNum;
    DBNum4: TDBNum;
    Label16: TLabel;
    Label17: TLabel;
    DBNum5: TDBNum;
    DBNum6: TDBNum;
    Label18: TLabel;
    Label19: TLabel;
    DBNum7: TDBNum;
    DBOb: TDBCheckBox;
    DBOfi: TDBCheckBox;
    TabUsu: TTabSheet;
    Panel6: TPanel;
    Label22: TLabel;
    Label23: TLabel;
    Label24: TLabel;
    Label26: TLabel;
    Label27: TLabel;
    DBEdit9: TDBEdit;
    DBEdit12: TDBEdit;
    DBEdit13: TDBEdit;
    DBEdit14: TDBEdit;
    DBSerie: TDBLookupComboBox;
    TreeView1: TTreeView;
    Panel7: TPanel;
    BtnSi: TSpeedButton;
    BtnNo: TSpeedButton;
    DBEdit16: TDBEdit;
    DBAu: TDBCheckBox;
    DBcon: TDBCheckBox;
    DBEdit11: TDBEdit;
    Label15: TLabel;
    ImageList2: TImageList;
    procedure control(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormKeyDown(Sender: TObject; var Key: Word;
      Shift: TShiftState);
    procedure BtnSalirClick(Sender: TObject);
    procedure BtnAnularClick(Sender: TObject);
    procedure Edit1Enter(Sender: TObject);
    procedure Edit1KeyPress(Sender: TObject; var Key: Char);
    procedure FormCreate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure btnOkClick(Sender: TObject);
    procedure BtnCancelClick(Sender: TObject);
    procedure btnBuscarClick(Sender: TObject);
    procedure DBEdit11Exit(Sender: TObject);
    procedure DBEdit7Exit(Sender: TObject);
    procedure btnImagenClick(Sender: TObject);
    procedure DBGrid1DblClick(Sender: TObject);
    procedure orden1Click(Sender: TObject);
    procedure DBGrid1KeyPress(Sender: TObject; var Key: Char);
    procedure DBGrid1Enter(Sender: TObject);
    procedure btnToolsClick(Sender: TObject);
    procedure BtnNoClick(Sender: TObject);
    procedure BtnSiClick(Sender: TObject);
  private
    { Private declarations }
    Taula: TTable;
    Inter:Boolean;
    claves:string;
    procedure Grabar;
    procedure CreaNode;
    procedure PonImage;
   public
    { Public declarations }
  end;

var
  FrmTrab: TFrmTrab;
  lock:boolean;	{ var. que hem diu si El client està bloquejat }
  Ctrl,buscar: Boolean;

implementation

{$R *.DFM}
uses idiomas, DmGeneral, DataBases, LisTrab, General;


procedure TFrmTrab.control(Sender: TObject);
var
claveT:String;
n:Integer;
begin
if Ctrl then
Exit;
   btnBuscar.enabled:=False;
   Ctrl:=true;
   lock:=false;
   buscar:=false;
claves:='';

  Taula.refresh;
     if trim(edit1.text)<>'' then
     buscar:= Taula.Locate('G_COD',Edit1.text,[]);

    if buscar then
    begin
    Label33.Caption := Ms(10)+' '+ EDit1.text;
        try
        Image2.Picture.LoadFromFile(dbedit4.Text);
        except
        end;

        try
        Taula.edit;
                if Taula.FieldByName('G_TRA').asInteger=3 then
                begin
                 panel1.Visible:=True;
                   N:=1;
                   claveT:=Taula.FieldByName('G_ACC').AsString;
                Bases.CLAVEC.First;
                      while not Bases.CLAVEC.eof do
                      begin
                      Bases.CLAVEC.edit;
                       if (copy(claveT,n,1)='S') and (claveT<>'') then
                        Bases.CLAVEC.FieldByName('G_ACC').asstring:='SI'
                        else
                        Bases.CLAVEC.FieldByName('G_ACC').asstring:='';
                          Bases.CLAVEC.post;
                          Bases.CLAVEC.Next;
                          inc(N);
                      end;
                Bases.CLAVEC.First;
                end;
        except
        begin
        Missatge(Ms(10)+' '+Ms(157),Ms(105),Application, mb_ok+mb_iconstop);
        lock:=True;
        end;
    end;
    end
    else
    begin
    Label33.Caption := 'Alta';
    Taula.last;
    Taula.Append;
    Taula.fieldbyname('g_alta').asstring:= datetostr(date);
    Taula.fieldbyname('G_tpv').Asboolean:=True;
    Taula.fieldbyname('G_CAJ').Asboolean:=True;
    Taula.FieldByName('G_TRA').asInteger:=1;
    Taula.fieldbyname('G_ACC').AsString:='NNSSSSNNNNNSNNNNNNNNNNNNNNNNNNNSSSSNN';
    PageDatos.activepage := pageDatos.pages[0];
    end;

Treeview1.Visible:=True;
Panel7.Visible:=True;
CreaNode;
end;


procedure TFrmTrab.FormKeyPress(Sender: TObject; var Key: Char);
begin
if (key = #13) then
perform(wm_nextdlgctl,0, 0);

    	if (key = #27) then
	begin
	  if not Ctrl then
    	  close
	  else
    	  Grabar;
	end;
end;


procedure TFrmTrab.Grabar;
var
Text1,Claves,num:string;
N,button:integer;
begin
 button:=0;
      if (Ctrl) and not(lock)  and (trim(dbedit1.text)<>'')  then
      begin
         if Inter then
         button:=6
         else
         button:=missatge(Ms(107),Ms(105),application,mb_yesno +mb_iconquestion);
      end;

   	if Button= 6 then
        begin
        num:=Edit1.text;
           if (buscar=false) and (num='') then
    	   begin
           dGeneral.TRABAJADOR.last;
           num:=inttostr(dGeneral.TRABAJADOR.FieldByName('G_COD').asinteger+1);
           end;
         end;
                if Button= 6 then
                begin
                alta.Text:=num;
                label33.caption:=Ms(10)+' '+num;
                       if orden1.ItemIndex=0 then   //Caixer/a
                       Taula.fieldbyname('G_ACC').AsString:='NNSSSSNNNNNSNNNNNNNNNNNNNNNNNNNSSSSNN';

                       if orden1.ItemIndex=1 then   //Supervisor
                       Taula.FieldByName('G_ACC').asString:='SSSSSSSSSSSSSSSSSSSSSSSSSSSSSSSSSSSSSS';

                  if orden1.ItemIndex+1=3 then
                  begin
                        Bases.CLAVEC.First;
                        while not Bases.CLAVEC.eof do
                        begin
                        if Bases.CLAVEC.fields[1].asstring='SI' then
                        claves:=claves+'S'
                        else
                        claves:=claves+'N';
                                Bases.CLAVEC.Next;
                        end;
                 Taula.fieldbyname('G_ACC').AsString:=  claves;
                end;
                      if trim(Taula.fieldbyname('G_AC').asstring)='' then   //oficina
                         for n:=0 to 200 do
                         Taula.fieldbyname('G_AC').asstring:=Taula.fieldbyname('G_AC').asstring+'0';

                       try
                       for n:=1 to TreeView1.Items.Count-1 do
                       text1:=text1+ inttostr(TreeView1.Items[n].ImageIndex);
                         Taula.fieldbyname('G_AC').asstring:=text1;
                       except
                       end;
                   Taula.Post;
                end
                else
                Taula.cancel;

    Taula.append;
    Ctrl:=false;
    btnBuscar.enabled:=True;
    Panel1.Visible:=False;
    Panel7.Visible:=False;
TreeView1.Items.Clear;
TreeView1.visible:=False;
    Image2.Picture:=nil;
    edit1.text:='';
    Edit1.setfocus;
end;


procedure TFrmTrab.FormKeyDown(Sender: TObject; var Key: Word;
  Shift: TShiftState);
begin
 if (ORD(key)=113) then
	 if btnBuscar.enabled then
    	 btnBuscarClick(Sender);
end;



procedure TFrmTrab.BtnSalirClick(Sender: TObject);
begin
close;
end;

 
procedure TFrmTrab.BtnAnularClick(Sender: TObject);
begin
if (TRIM(Edit1.text)<>'') and  (buscar)  and (Ctrl) and  not (lock) then
begin
Missatge(Ms(603), Ms(100), Application, mb_ok+mb_iconInformation);

 if missatge(Ms(10)+' '+edit1.text+Ms(217),Ms(105),application,mb_yesno +mb_iconquestion+mb_defbutton2)=6 then
 begin
 Taula.delete;
 Taula.append;
 Edit1.text:='';
 Ctrl:=False;
 btnBuscar.enabled:=True;
 Edit1.setfocus;
 end;
end;
end;




procedure TFrmTrab.Edit1Enter(Sender: TObject);
begin
 if Ctrl then   //ha passat per la funció Control
 dbedit1.setfocus
 else
 begin
 Inter:=False;
 end;
end;


procedure TFrmTrab.Edit1KeyPress(Sender: TObject; var Key: Char);
begin
if not(key in ['0'..'9', #8]) then
key:=#0;
end;


procedure TFrmTrab.FormCreate(Sender: TObject);
begin
Taula:=TRABAJO;
Bases.CLAVEC.open;

Bases.GSERIE.First;

Label24.caption:=Ms(375);
DBAu.caption:=Ms(493);
DBCon.caption:=Ms(494);
Label11.caption := Ms(26);
Label12.caption := Ms(27);
Label13.caption := Ms(28);
Label16.caption := Ms(29);
Label17.caption := Ms(30);
Label18.caption := Ms(31);
Label19.caption := Ms(25);
Label9.caption := Ms(605);
Label10.caption := Ms(202)+' hora extra';
DBcaj.caption := Ms(557);
Label5.caption := Ms(497);
Label4.caption := Ms(197)+' '+Ms(498);
orden1.caption:=Ms(227);
orden1.Items.add(Ms(557));
orden1.Items.add('Supervisor');
orden1.Items.add(Ms(558));
orden1.Items.add(Ms(559));
orden1.itemindex:=0;
Label15.Caption := Ms(32);
Label14.Caption := Ms(346);
label2.caption:=Ms(37);
label1.caption:=Ms(0);
Label7.caption:=Ms(38);
Label6.caption:=Ms(556);
Datos.caption:=Ms(12);
Label3.Caption := Ms(2);
Label44.Caption := Ms(42);
   Ctrl:=false;
caption:=Ms(10);

   edit1.text:='';
   Label33.Caption := '';

TRABAJO.Open;
Taula.append;

BtnBuscar.Datasource:=DataTrabajo;
BtnBuscar.Camps.Add('+0 '+Ms(0));
BtnBuscar.Camps.Add('+1 '+Ms(2));
BtnBuscar.Camps.Add('+20 '+Ms(498));
BtnBuscar.Field := Trabajo.Fields[1];
end;


procedure TFrmTrab.FormClose(Sender: TObject;
  var Action: TCloseAction);
begin
TRABAJO.close;
Bases.CLAVEC.close;
Action:=CaFree;
end;


procedure TFrmTrab.btnOkClick(Sender: TObject);
begin
Inter:=true;
grabar;
end;


procedure TFrmTrab.BtnCancelClick(Sender: TObject);
begin
Lock:=true;
grabar;
end;


procedure TFrmTrab.btnBuscarClick(Sender: TObject);
begin
    Taula.refresh;
    Taula.append;
    btnbuscar.SearchBtnClick(Self);
end;


procedure TFrmTrab.DBEdit11Exit(Sender: TObject);
begin
grabar;
end;

procedure TFrmTrab.DBEdit7Exit(Sender: TObject);
begin
if Dbventa.Checked then
begin
PageDatos.activepage :=PageDatos.pages[PageDatos.activepage.pageindex+1];
dbedit11.SetFocus;
end
else
grabar;
end;



procedure TFrmTrab.btnImagenClick(Sender: TObject);
begin
   if Imagen1.execute then
   begin
   Image2.Picture.LoadFromFile (imagen1.filename);
   Taula.fieldbyname('g_bmp').Asstring:=imagen1.filename;
   end;
end;





procedure TFrmTrab.DBGrid1DblClick(Sender: TObject);
begin
Bases.CLAVEC.Edit;
  if Bases.CLAVEC.fields[1].asstring='SI' then          { Desmarca }
  Bases.CLAVEC.fields[1].asstring:=''
  else
  Bases.CLAVEC.fields[1].asstring:='SI';
Bases.CLAVEC.Post;
end;



procedure TFrmTrab.orden1Click(Sender: TObject);
begin
if orden1.ItemIndex+1<>3 then
panel1.visible:=False
else
panel1.visible:=True;
end;



procedure TFrmTrab.DBGrid1KeyPress(Sender: TObject; var Key: Char);
begin
if key=#27 then
grabar;
end;


procedure TFrmTrab.DBGrid1Enter(Sender: TObject);
begin
Bases.CLAVEC.First;
end;


procedure TFrmTrab.btnToolsClick(Sender: TObject);
begin
MostrarPAnt(TFrmLisTrab);
end;



procedure TFrmTrab.CreaNode;
var
l,n:integer;
Node: TTreeNode;
text:string;
begin
       	TreeView1.Items.add(nil,'');
       	TreeView1.Items[TreeView1.Items.Count-1].ImageIndex:=2;
      	TreeView1.Items[TreeView1.Items.Count-1].SelectedIndex:=2;

with frm_general do
begin
    for n:=0 to MainMenu1.items.count-3 do
    begin
        if copy( MainMenu1.Items[n].caption,1,1)='&' then
        text:=copy(MainMenu1.Items[n].caption,2,30)
        else
        begin
        text:=copy(MainMenu1.Items[n].caption,1, pos('&',MainMenu1.Items[n].caption)-1);
        text:=text+ copy(MainMenu1.Items[n].caption,pos('&',MainMenu1.Items[n].caption)+1,30);
        end;
   		Node:=TreeView1.Items.add(nil,text);
		PonImage;
            {submenus}
              for l:=0 to MainMenu1.items[n].count-1 do
	      begin
	       	if MainMenu1.Items[n].Items[l].caption<>'-' then
                begin
	       	TreeView1.Items.addchild(Node,MainMenu1.Items[n].Items[l].caption);
	       	PonImage;
                end;
              end;
      end;
   end;
end;


procedure TFrmTrab.PonImage;
var
masc:Integer;
begin
if copy(Taula.fieldbyname('G_AC').asstring,TreeView1.items.Count-1,1)='' then
masc:=0
else
masc:=strtoint(copy(Taula.fieldbyname('G_AC').asstring,TreeView1.Items.Count-1,1));

TreeView1.Items[TreeView1.Items.Count-1].ImageIndex:=masc;
TreeView1.Items[TreeView1.Items.Count-1].SelectedIndex:=masc;
end;


procedure TFrmTrab.BtnNoClick(Sender: TObject);
var
tri:TTreeNode;
begin
tri:=TreeView1.Selected;
if (tri=nil) or (tri.ImageIndex=2) then Exit;
Tri.ImageIndex:=1;
Tri.SelectedIndex:=1;
TreeView1.refresh;
end;

procedure TFrmTrab.BtnSiClick(Sender: TObject);
var
tri:TTreeNode;
begin
tri:=TreeView1.Selected;
if (tri=nil) or (tri.ImageIndex=2) then Exit;
Tri.ImageIndex:=0;
Tri.SelectedIndex:=0;
TreeView1.refresh;
end;

end.
