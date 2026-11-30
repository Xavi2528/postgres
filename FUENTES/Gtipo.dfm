inherited FrmGTipo: TFrmGTipo
  Caption = 'FrmGTipo'
  PixelsPerInch = 96
  TextHeight = 13
  inherited Panel2: TPanel
    inherited Panel4: TPanel
      inherited DBGrid1: TDBGrid
        DataSource = DGeneral.DataGtipo
      end
    end
  end
  inherited Taula1: TTable
    TableName = 'GTIPO'
  end
end
