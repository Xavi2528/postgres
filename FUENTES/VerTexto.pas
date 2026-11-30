unit VerTexto;

interface


uses Windows, Messages, SysUtils, Classes, Graphics, Controls, Forms, Dialogs,
  Buttons, ExtCtrls, StdCtrls, Db, DBTables, Variants,
  DBGrids, Grids, ComCtrls, MPlayer;


type
  TFrmVerM = class(TForm)
    Panel4: TPanel;
    BtnN5: TSpeedButton;
    Editor: TRichEdit;
    MediaPlayer1: TMediaPlayer;
    Panel3: TPanel;
    Panel2: TPanel;
    Panel5: TPanel;
    BtnN1: TSpeedButton;
    BtnN2: TSpeedButton;
    BtnN3: TSpeedButton;
    BtnN4: TSpeedButton;
    Image2: TImage;
    procedure BtnN5Click(Sender: TObject);
    procedure FormKeyPress(Sender: TObject; var Key: Char);
    procedure FormActivate(Sender: TObject);
    procedure FormClose(Sender: TObject; var Action: TCloseAction);
    procedure FormCreate(Sender: TObject);
  private
    { Private declarations }
  public
    { Public declarations }
      Tex_bmp,Tex_son:string;
  end;

var
  FrmVerM: TFrmVerM;

implementation

uses Idiomas,Utils,Databases;


{$R *.DFM}



procedure TFrmVerM.BtnN5Click(Sender: TObject);
begin
close;
end;




procedure TFrmVerM.FormKeyPress(Sender: TObject; var Key: Char);
begin
   if (key = #27) then
   close;
end;


procedure TFrmVerM.FormActivate(Sender: TObject);
begin
    try
    if FrmVerM.tag=2 then
    Editor.Lines.LoadFromFile( unitat+'\FACWIN\MENSAJE\'+Tex_nom)
    else
    Editor.Lines.LoadFromFile( unitat+'\FACWIN\TEXTO\'+Tex_nom);

    Image2.Picture.LoadFromFile ( Tex_bmp );
    except
    end;

    if Tex_son<>'' then
    begin
    Panel2.caption:='';
       try
       MediaPlayer1.Filename := tex_son;
       MediaPlayer1.Open;
       MediaPlayer1.Play;
       except
       end;
    end;
end;



procedure TFrmVerM.FormClose(Sender: TObject; var Action: TCloseAction);
begin
   MediaPlayer1.Close;
end;


procedure TFrmVerM.FormCreate(Sender: TObject);
begin
BtnN1.Caption:=MS(512);
BtnN4.Caption:=MS(513);
BtnN5.Caption:=MS(562);
end;




end.
