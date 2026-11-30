unit RepCom;

interface

uses Qrctrls,QuickRpt, Classes, Controls, ExtCtrls, Sysutils;


type
  TQRepComp = class(TQuickRep)
    QRBand2: TQRBand;
    QRLabel7: TQRLabel;
    QRBand1: TQRBand;
    QRSysData1: TQRSysData;
    QRSysData3: TQRSysData;
    QRLabel1: TQRLabel;
    QRBand4: TQRBand;
    QRLabel4: TQRLabel;
    QRShape2: TQRShape;
    QRLabel10: TQRLabel;
    QRExpr2: TQRExpr;
    QRGroup1: TQRGroup;
    QRLabel5: TQRLabel;
    QRExpr4: TQRExpr;
    QRExpr9: TQRExpr;
    QRLabel2: TQRLabel;
    QRLabel3: TQRLabel;
    QRLabel6: TQRLabel;
    QRLabel9: TQRLabel;
    QRLabel11: TQRLabel;
    QRLabel12: TQRLabel;
    QRLabel13: TQRLabel;
    QRExpr1: TQRExpr;
    QRExpr3: TQRExpr;
    QRExpr5: TQRExpr;
    QRExpr6: TQRExpr;
    QRExpr7: TQRExpr;
    QRExpr8: TQRExpr;
    QRExpr10: TQRExpr;
    QRExpr11: TQRExpr;
    QRExpr12: TQRExpr;
    QRExpr13: TQRExpr;
    QRExpr14: TQRExpr;
    QRExpr15: TQRExpr;
    QRExpr16: TQRExpr;
    QRExpr17: TQRExpr;
    QRExpr18: TQRExpr;
    QRExpr19: TQRExpr;
    QRExpr21: TQRExpr;
    QRLabel14: TQRLabel;
    QRLabel15: TQRLabel;
    QRLabel16: TQRLabel;
    QRLabel17: TQRLabel;
    QRLabel18: TQRLabel;
    QRLabel19: TQRLabel;
    QRLabel20: TQRLabel;
    QRLabel21: TQRLabel;
    QRLabel22: TQRLabel;
    QRLabel23: TQRLabel;
    QRLabel24: TQRLabel;
    QRSysData2: TQRSysData;
    QRExpr20: TQRExpr;
    QRExpr22: TQRExpr;
    QRLabel8: TQRLabel;
    procedure QRExpr2Print(sender: TObject; var Value: String);
    procedure QRExpr9Print(sender: TObject; var Value: String);
    procedure QRExpr1Print(sender: TObject; var Value: String);
    procedure QRExpr13Print(sender: TObject; var Value: String);
  private

  public

  end;

var
  QRepComp: TQRepComp;

implementation

uses Idiomas,Utils, DataBases;

{$R *.DFM}




procedure TQRepComp.QRExpr2Print(sender: TObject; var Value: String);
begin
try
Value:=COPY(Value,1,5)+'  '+Ms(24+DayofWeek(strtodate(Value)));
except
end;
end;


procedure TQRepComp.QRExpr9Print(sender: TObject; var Value: String);
begin
value:=value+' - '+Bases.query3.fieldbyname('TPV_DES').asstring;
end;


procedure TQRepComp.QRExpr1Print(sender: TObject; var Value: String);
begin
   value:=copy(value, ((Sender as TQRExpr).Tag),1);
if value='S' then
value:='SI'
else
value:='--';
end;


procedure TQRepComp.QRExpr13Print(sender: TObject; var Value: String);
begin
if (value='') or (value='0') then
value:='------';
end;


end.
