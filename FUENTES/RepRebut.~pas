unit RepRebut;


interface

uses Qrctrls, QuickRpt, Classes, Controls, ExtCtrls, Graphics, jpeg,
  ArpeNumeroLetra, SysUtils;

type
  TQRepRebut = class(TQuickRep)
    QRBand2: TQRBand;
    QRImage1: TQRImage;
    QRDBText7: TQRDBText;
    QRDBText1: TQRDBText;
    QRDBText2: TQRDBText;
    QRDBText3: TQRDBText;
    QRDBText4: TQRDBText;
    QRDBText5: TQRDBText;
    QRDBText6: TQRDBText;
    QRDBText8: TQRDBText;
    QRDBText9: TQRDBText;
    QRDBText11: TQRDBText;
    QRDBText12: TQRDBText;
    QRDBText13: TQRDBText;
    QRDBText14: TQRDBText;
    QRDBText15: TQRDBText;
    QRDBText16: TQRDBText;
    QRDBText17: TQRDBText;
    QRDBText18: TQRDBText;
    QRDBText19: TQRDBText;
    QRDBText20: TQRDBText;
    QRLabel2: TQRLabel;
    NumeroLetra: TArpeNumeroLetra;
    QRLabel1: TQRLabel;
    procedure QRLabel2Print(sender: TObject; var Value: String);
    procedure QRLabel1Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepRebut: TQRepRebut;

implementation

uses DmAlbara,DmGeneral,DataBases;

{$R *.DFM}


procedure TQRepRebut.QRLabel2Print(sender: TObject; var Value: String);
begin
NumeroLetra.Numero:= strtofloat(Qrlabel1.caption);
Value:=uppercase(NumeroLetra.Texto);
end;



procedure TQRepRebut.QRLabel1Print(sender: TObject; var Value: String);
begin
 try
 Value:=FloatToStrF(strTofloat(Value),ffNumber, 10, 2)
 except
 Value:='';
 end;
end;


end.
