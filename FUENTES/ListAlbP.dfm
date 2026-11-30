inherited FrmListAlbP: TFrmListAlbP
  HelpContext = 802
  Caption = 'FrmListAlbP'
  PixelsPerInch = 96
  TextHeight = 13
  inherited Panel2: TPanel
    inherited Alta: TDBEdit
      DataSource = DmCompras.DATALBMPED
    end
    inherited DBEdit1: TDBEdit
      DataField = ''
      DataSource = DGeneral.DATAPROV
    end
    inherited Panel5: TPanel
      Visible = True
    end
  end
end
