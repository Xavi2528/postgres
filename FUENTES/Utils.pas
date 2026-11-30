unit Utils;


interface

uses Windows, DB, DBTables, BDE, Forms, SysUtils,Dialogs,
     idiomas,RasApi, Databases, StrUtils, ComObj;

procedure PackDbf(const ADatabase, ATable: string);
procedure RegenIndex(const ADatabase, ATable: string);
function Missatge(men1,men2:string;apl:TApplication;flags:Longint):integer;
function CheckcapsLock:string;
function CheckInsert:string;
function ValidaNum(Tecla:Char;desCol:string;Fdecimals,Maxlength:integer):Char;
function MensError( nError : Integer ) : pChar ;
procedure MensajesDeError( e : Exception )  ;
function FormatNum(nCol:Integer;colDes:string;Fdecimals,Maxlength:integer):string;
Function Encript(mystring,pasword:string):string;
Function Decript(mystring,pasword:string):string;
function ValidaConta(Codi,Cuenta:string;tipo:Integer):String;
function Rellenar(Texto: Variant):String;
procedure MostrarPAnt(Aclass: TFormClass);
procedure Colgar;                 {cuelga la conexión internet}
function WeekToDate(AWeek: Integer): TDateTime;
function NumSemana(Fecha:string):integer;
function DiasMes(fecha: TdateTime): integer;
procedure ExportarExcel( DataSet:TDataSet ; cNomArchivo: string);


implementation


function DiasMes(fecha: TdateTime): integer;
var
anno, mes, dia: Word;
begin
Result:=0;
     DecodeDate( fecha, anno, mes, dia );
       case mes of
       2:  if IsLeapYear(anno) then Result:=29 else Result:=28;
       1,3,5,7,8,10,12: Result:=31;
       4,6,9,11:        Result:=30;
    end;
end;



function NumSemana(Fecha:string):integer;
var
    PrimerDia:TDateTime;
    DiaDelPrimerDia:integer;
 begin
     {Calculamos primer dia del año}
     PrimerDia:=StrToDate('01/01/'+RightStr(Fecha,2));

 {Calculamos dia de la semana que empieza por lunes}
     If DayOfWeek(PrimerDia)-1 =0
       then DiaDelPrimerDia:=7
       else DiaDelPrimerDia:=DayOfWeek(PrimerDia)-1;

     {Calculamos el numero de semana del año}
Result:=Trunc( (StrToDate(Fecha)- PrimerDia+ DiaDelPrimerDia-1)  /7 )+1;
end;



function WeekToDate(AWeek: Integer): TDateTime;
var
 FirstWeekDay: Integer;
begin
 FirstWeekDay:=1;
Result := EncodeDate(strtoint(any_act),1 ,  FirstWeekDay);  // 1/1/any_act

while DayOfWeek(Result)<>1 do
begin
inc(FirstWeekDay);
Result := EncodeDate(strtoint(any_act),1 ,  FirstWeekDay);  // 1/1/any_act
end;

Result := Result + (AWeek - 1) * 7 - ((DayOfWeek(Result) + (7 - 1)) mod 7);
end;



procedure Colgar;                 //cuelga la conexión internet
var
     bufsize: Cardinal;        //This part needed changing to Cardinal
     numEntries: Cardinal;     //but was set to LongInt.
     entries: Array[1..10] of TRasConn;
     stat: TRasConnStatus;
     hRas: HRasConn;
     conexion:pRasConn;

begin
   entries[1].dwSize := SizeOf(TRasConn);
   bufsize := SizeOf(TRasConn) * 10;
   FillChar(stat, Sizeof(TRasConnStatus), 0);
   stat.dwSize := Sizeof(TRasConnStatus);
   if RasEnumConnections(@entries[1], bufsize, numEntries) = 0 then
     begin
       if numEntries > 0 then
         with entries[1] do
         begin
           conexion:=Pointer(rasconn);
           hRas := Longint(conexion);
           if RasHangUp(hRas) <> 0 then
             ShowMessage('Fallo al ejecutar RasHangUp');
         end

         else
        // ShowMessage('No hay ninguna conexion que colgar...');
     end;
end;



function ValidaConta(Codi,Cuenta:string;tipo:Integer):String;
begin
case tipo of
	1:  if (copy(Cuenta,1,3)<>'570') and (copy(Cuenta,1,3)<>'430') then
	 Result:=Rellenar('430+'+Codi);
     end;
if Result='' then
Result:=Cuenta;     
end;


function Rellenar(Texto: Variant):String;
var
nCero,Cero:Integer;
Trashtex:string;
begin
  Cero:=9-length(Texto);
  Trashtex:=copy(Texto,1,3);
	        for nCero:=1 to Cero do
    	    Trashtex:=Trashtex+'0';
 Result:=TrashTex+copy(Texto,pos('+',Texto)+1,length(Texto));
end;


procedure MostrarPAnt(Aclass: TFormClass);
begin
with Aclass.Create(Application) do
try
showmodal;
finally
free;
end;
end;



Function Encript(mystring,pasword:string):string;
var
i,j :integer;
begin
j:=1;
   for i:=1 to length(mystring) do
   begin
   mystring[i]:=chr(ord(mystring[i])+ ord(pasword[j]));
   inc(j);
   if j>length(pasword) then
   j:=1;
   end;
   Result:=mystring;
end;


Function Decript(mystring,pasword:string):string;
var
i,j :integer;
begin
j:=1;
   for i:=1 to length(mystring) do
   begin
   mystring[i]:=chr(ord(mystring[i])- ord(pasword[j]));
   inc(j);
   if j>length(pasword) then
   j:=1;
   end;
   Result:=mystring;
end;


function FormatNum(nCol:Integer;colDes:string;Fdecimals,Maxlength:integer):string;
begin
	 {formateja les Dades al sortir de la Celda}
  if coldes='' then
  colDes:='0';
  Result:=FloatToStrF(StrToFloat(colDes),ffFixed, MaxLength, FDecimals);
end;



function Missatge(men1,men2:string;apl:TApplication;flags:Longint):integer;
var
    buffer1:array[0..255] of char;
    buffer2:array[0..255] of char;
    mens1,mens2:PChar;
begin
      mens1:=strPcopy(buffer1,Men1);
      mens2:=strPcopy(buffer2,Men2);
      Beep;
      Result:=apl.MessageBox( mens1, mens2, flags);
end;


function ValidaNum(Tecla:Char;desCol:string;Fdecimals,Maxlength:integer):Char;
begin
Result:=Tecla;
        	 {Controla el Decimal si es correcte i si ja existeix}
    if  (Tecla = DecimalSeparator) and (Fdecimals = 0)
		     or  (pos(DecimalSeparator,desCol)>0)
		     and (Tecla =DecimalSeparator) then
    begin
        Result:=#0;
        Exit;
    end;
        { Controla el negatiu, nomes a la primera posició}
   if (Tecla='-') and (desCol<>'') or (Tecla='-') and (pos('-',desCol)>0) then
   begin
   Result:=#0;
   Exit;
   end;

 		{Controla el màxim numero de caracters ABANS del decimal}
    if  (Tecla<>#8) and (pos(DecimalSeparator,desCol) >0)
	     and (pos(DecimalSeparator,desCol) >= MaxLength-FDecimals)
    	 or  (Tecla in ['0'..'9'])  and (FDecimals <>0)
	     and (Length(desCol)>=MaxLength-FDecimals-1)
    	 and (pos(DecimalSeparator,desCol) = 0) then
     begin

    {Afegeix Decimals automaticament, si es max carac abans del Decimal}
        if (Tecla in ['0'..'9']) and (FDecimals <>0)
	        and (pos(DecimalSeparator,desCol) = 0) then
        begin
        Result:=DecimalSeparator;
        exit
        end;
    end;

	{Controla numero max caracters DESPRES del decimal}
     if  (Tecla<>#8) and (pos(DecimalSeparator,desCol) >0)
        and (Length(desCol)-pos(DecimalSeparator,desCol)>=FDecimals) then
     Result:=#0;

        {Controla el  maxlength abans de posar el decimal}
     if  (Tecla<>#8) and (pos(DecimalSeparator,desCol)=0)
        and (Length(desCol) >= MaxLength) then
     Result:=#0;
end;



function CheckcapsLock:string;
begin
if odd(getKeyState(VK_CAPITAL)) then
    Result:=' MAYUS'
else
    Result:='';
End;

function CheckInsert:string;
begin
if odd(getKeyState(VK_INSERT)) then
    Result:=' INS'
else
    Result:='';
End;



procedure ExportarExcel( DataSet:TDataSet ; cNomArchivo: string);
var
  Excel: variant;      // Aplicación Excel
  Libro: variant;      // Libro de trabajo
  Hoja: variant;       // Hoja de cálculo
  fila, columna, campo: integer;
  marca: string;
begin
 // Application. CreateForm( TfrmAnimacion, frmAnimacion) ;
 // With frmAnimacion do
  //try
    //    Show;
//        Screen.Cursor := crHourGlass;
        // Creamos el objeto de automatizació n OLE
        try
          Excel := CreateOleObject( 'Excel.Application');
          try
            Excel.visible := False;

            // Creamos un nuevo libro de trabajo
            Excel.SheetsInNewWorkbook := 1;
            Libro := Excel.WorkBooks.Add;

            // Obtenemos una referencia a la página del libro
            Hoja := Libro.WorkSheets[ 1];

            with DataSet do begin
              // Recorremos los campos para poner sus nombres como
              // encabezado en la primera fila
              fila := 1;
              columna := 1;
              for campo := 0 to FieldCount - 1 do
                  with Fields[campo] do
                  begin
                     //if Visible then begin // Sólo se incluyen los campos visibles
                       Hoja.Cells[fila, columna] := DisplayName;
                       Inc(columna) ;
                     //end;
                  end;
              Hoja.Rows[fila] .Font.Bold := True;

              //Screen.Cursor := crHourglass;   // cambio a reloj arena
              DisableControls;

              try
                Marca:= Dataset.Bookmark;  // guardo donde estaba el dataset
                First;
                // Recorremos los registros del dataset
                while not Eof do begin
                  Inc(fila);     // Cada registro va en una nueva fila
                  columna := 1;
                  // Recorremos los campos para ir llenando las celdas de la fila
                  for campo := 0 to FieldCount - 1 do
                    with Fields[campo] do begin
                      //if Visible then begin // Sólo se incluyen los campos visibles
                        if not IsNull then  // Si el valor es nulo, no lo asignamos
                          if DataType = ftString then
                            Hoja.Cells[fila, columna] := '''' + AsString
                          else
                            try
                              Hoja.Cells[fila, columna] := Value;
                            except
                              Hoja.Cells[fila, columna] := DisplayText;
                            end;
                        Inc(columna) ;
                      //end;
                    end;
                  Next; // Avanzamos al siguiente registro
                end;

              finally
                Dataset.Bookmark := Marca;  // dejo el dataset donde estaba
                EnableControls;
              end;
            end;

          finally
            try Hoja.Cells.Columns. AutoFit; except end;  // Autoajuste
                    //Excel.Visible :== True; // Mostramos el Excel
                    // Grabamos el archivo
            Libro.saveas( cNomArchivo) ;
            Excel.quit ;
          //Screen.Cursor := crDefault;
          end;

        except
           Application. MessageBox( 'Excel no se encuentra instalado en este equipo, no se puede exportar','Error' ,mb_OK + mb_IconExclamation) ;
        end;

//  finally
  //      Free;
 // end;
end;



procedure PackDbf(const ADatabase, ATable: string);
Var
ADB:Tdatabase;
SaveKc:Boolean;
PdxStruct:Crtbldesc;
begin
with TTable.Create(nil) do
    try
    DataBaseName := ADataBase;
    TableName := ATable;
    Exclusive := True;
    Open;
    ADB:=Database;
    SaveKc:=ADB.KeepConnection;
	ADB.KeepConnection:=True;
    try
    close;
    fillChar(PdxStruct,Sizeof(PdxStruct),0);
    strPcopy(PdxStruct.sztblName,Atable);
    PdxStruct.bPack:=True;
    check(DbiDoRestructure(ADB.handle,1,@PdxStruct,nil,nil,nil,False));
	finally
    ADB.KeepConnection:=SaveKC;
    end;
    finally
    	Free;
    end;
end;


procedure RegenIndex(const ADatabase, ATable: string);
begin
with TTable.Create(nil) do
try
DataBaseName := '';
TableName := ATable;
Exclusive := True;
Open;
Check(DbiRegenIndexes(Handle));
finally
Free;
end;
end;


procedure MensajesDeError( e : Exception ) ;
  var eCodigo : Integer ;
      Mensaje : pChar   ;
begin
    if ( e.ClassName = 'EDBEngineError' ) then  //bde
    begin
      eCodigo := EDBEngineError( e ).errors[0].ErrorCode ;
      Mensaje := MensError( eCodigo ) ;
    end
    else Mensaje := pChar( e.Message ) ;

   missatge( Mensaje,Ms(231),application,mb_ok+ mb_iconHand);
end;


function MensError( nError : Integer ) : pChar ;
begin
  case nError of
       44 : Result := 'Error de la Red';
     8961 : Result  := 'Cabecera Tabla/Index corrupto';
     8965 : Result  := 'Indice corrupto';
     9217 : Result  := 'Read Failure';
     9218 : Result := 'Write Failure';
     9219 : Result :=  'No puede acceder el directorio';
     9473 : Result := 'Memoria insuficiente para esta operación';
     9475 : Result := 'Espacio del disco insuficiente';
     9485 : Result := 'Demasiadas registro bloqueados';
     9486 : Result := 'Demasiados clientes Red';

     9729 : Result := 'Clave primaria duplicada, Revise el contador en las Series' ;
     9988 : Result := 'Archivo Inexistente';
     9992 : Result := 'No puede abrir el archivo';

     10018: Result := 'Directorio inválido';
     10241: Result := 'Registro bloquedado por otro usuario';
     10245: Result := 'Archivo bloqueado';
     10500: Result := 'Directorio de sólo lectura';

     11012: Result := 'Too many open files. You may need to increase MAXFILEHANDLE limit in IDAPI configuration';
     11016: Result := 'Memoria Insuficiente';
     11047: Result := 'Error sistema operativo Desconocido';
     11109: Result := 'Error de red de sistema operativo';
     11265: Result := 'La inicialización de la Red falló, Revise letra de Red en Mi PC o Entorno de Red y reinicie ordenadores';
     11270: Result := 'El Directorio es controlado por otro archivo de NET';
     11271: Result := 'Error de red Desconocido';
     11784: Result := 'Expresión Inválida';
     11816: Result := 'Error de la Sintaxis';
     11854: Result := 'No se puede abrir el Archivo';
     11868: Result := 'Archivo protegido contra Escritura';
     11877: Result := 'Lock failure';
     11882: Result :=  'No hay suficiente memoria para terminar la operación';
     11933: Result :=  'Update of table on the server failed';
     12034: Result := 'Index is out of date';

     13059 : Result := 'Inconsistencia en los datos' ;
     16151 : Result := 'Error del Servidor';
  else
    Result := pChar(nError) ;
  end ;
end ;



end.
