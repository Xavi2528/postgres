unit RepAlbara;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls,  SysUtils,DataBases,DmCompra,Variants,
  jpeg;


type
  TQRAlbara = class(TQuickRep)
    QRBand1: TQRBand;
    QRDBText4: TQRDBText;
    QRBand3: TQRBand;
    QRLabel17: TQRLabel;
    QRSysData2: TQRSysData;
    QRLabel16: TQRLabel;
    QRLabel21: TQRLabel;
    QRDBText8: TQRDBText;
    QRLabelFax: TQRLabel;
    QRDBText14: TQRDBText;
    QRDBText15: TQRDBText;
    QRDBText16: TQRDBText;
    QRDBText17: TQRDBText;
    QRDBText18: TQRDBText;
    QRExpr1: TQRExpr;
    QRLabel2: TQRLabel;
    QRLabel1: TQRLabel;
    QRLabel4: TQRLabel;
    QRLabel5: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel6: TQRLabel;
    QRExpr3: TQRExpr;
    QRExpr5: TQRExpr;
    QRExpr7: TQRExpr;
    QRDBText13: TQRDBText;
    QRDBText19: TQRDBText;
    QRDBText20: TQRDBText;
    QRDBText21: TQRDBText;
    QRLabel9: TQRLabel;
    QRDBText5: TQRDBText;
    QRLabel10: TQRLabel;
    QRLabel13: TQRLabel;
    QRLabel14: TQRLabel;
    QRLabel15: TQRLabel;
    QRExpr2: TQRExpr;
    QRLabel7: TQRLabel;
    QRDBText2: TQRDBText;
    QRLabel11: TQRLabel;
    QRLabel8: TQRLabel;
    QRDBText6: TQRDBText;
    QRLabel12: TQRLabel;
    QRShape1: TQRShape;
    QRLabel18: TQRLabel;
    QRDBText7: TQRDBText;
    QRDBText1: TQRDBText;
    QRShape5: TQRShape;
    QRShape6: TQRShape;
    QRDBText3: TQRDBText;
    QRDBText9: TQRDBText;
    QRDBText10: TQRDBText;
    QRDBText11: TQRDBText;
    QRLabel19: TQRLabel;
    QRDBText12: TQRDBText;
    procedure QRDBText6Print(sender: TObject; var Value: String);
    procedure QRLabel9Print(sender: TObject; var Value: String);
    procedure QuickRepBeforePrint(Sender: TCustomQuickRep;
      var PrintReport: Boolean);
  private
  public

  end;

var
  QRAlbara: TQRAlbara;

implementation

uses DmGeneral;

{$R *.DFM}

 

procedure TQRAlbara.QRDBText6Print(sender: TObject; var Value: String);
begin
  try
   if (DGENERAL.Fpago.Locate('G_cod',Value,[])) then
   Value:=DGENERAL.fpago.fields[1].asstring;
  except
  end;
end;


procedure TQRAlbara.QRLabel9Print(sender: TObject; var Value: String);
begin
Value:='';
Qrlabel13.caption:='';
  try
  dGeneral.Artprov.locate('art_cod'+';'+'art_num'+';'+'art_prov',vararrayof([Bases.query3.fieldbyname('lin_art').asstring,Bases.query3.fieldbyname('lin_numc').asstring,Bases.query3.fieldbyname('lin_cli').asstring]),[]);
  dGeneral.PROVEED.Locate('G_COD', dGeneral.Artprov.Fieldbyname('ART_POB').asstring,[]);
  Value:=dGeneral.PROVEED.fieldbyname('G_DES').asstring;
  Qrlabel13.caption:=Dgeneral.ArtProv.fieldbyname('art_cfab').asstring;
 except
  end;
end;


procedure TQRAlbara.QuickRepBeforePrint(Sender: TCustomQuickRep;
  var PrintReport: Boolean);
begin
  dGeneral.PROVEED.Locate('G_COD',Bases.query3.fieldbyname('lin_cli').asstring,[]);
end;

end.
